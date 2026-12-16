<?php

namespace App\Http\Controllers\Pkp;

use App\Actions\Keuangan\BatalkanJurnal;
use App\Actions\Keuangan\BuatJurnalBalik;
use App\Actions\Keuangan\BuatJurnalSelisihOpname;
use App\Actions\Keuangan\BukaKembaliPeriodeAkuntansiKeuangan;
use App\Actions\Keuangan\PostingJurnal;
use App\Actions\Keuangan\PostingMassalJurnal;
use App\Actions\Keuangan\SimpanJurnalManual;
use App\Actions\Keuangan\SimpanTemplateJurnal;
use App\Actions\Keuangan\SinkronkanJurnalCutover;
use App\Actions\Keuangan\TutupPeriodeAkuntansiKeuangan;
use App\Http\Controllers\Controller;
use App\Models\CashOpname;
use App\Models\Coa;
use App\Models\DanaKelompok;
use App\Models\Jurnal;
use App\Models\KeuanganPengaturan;
use App\Models\PeriodeAkuntansi;
use App\Models\TemplateJurnal;
use App\Services\Keuangan\AksesKeuanganService;
use App\Services\Pdf\DokumenPdfService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\Response as HttpResponse;

class JurnalController extends Controller
{
    public function index(Request $request, AksesKeuanganService $akses): Response
    {
        $user = $request->user();
        $akses->pastikanBolehLihat($user);

        $status = $request->string('status')->toString();
        $sumber = $request->string('sumber')->toString();
        $periodeId = $request->integer('periode_id');
        $cari = trim($request->string('cari')->toString());

        $jurnalList = Jurnal::query()
            ->with(['periode:id,tahun,bulan,status', 'dibuatOleh:id,name', 'dipostingOleh:id,name'])
            ->when($status !== '' && $status !== 'semua', fn ($q) => $q->where('status', $status))
            ->when($sumber !== '' && $sumber !== 'semua', fn ($q) => $q->where('sumber', $sumber))
            ->when($periodeId > 0, fn ($q) => $q->where('periode_id', $periodeId))
            ->when($cari !== '', function ($q) use ($cari): void {
                $q->where(function ($sub) use ($cari): void {
                    $sub->where('nomor', 'ilike', "%{$cari}%")
                        ->orWhere('keterangan', 'ilike', "%{$cari}%")
                        ->orWhere('ref_tabel', 'ilike', "%{$cari}%");
                });
            })
            ->orderByDesc('tanggal')
            ->orderByDesc('id')
            ->limit(300)
            ->get()
            ->map(fn (Jurnal $j) => [
                'id' => $j->id,
                'nomor' => $j->nomor,
                'tanggal' => $j->tanggal?->toDateString(),
                'tanggal_label' => $j->tanggal?->format('d/m/Y'),
                'periode_label' => $j->periode?->labelPeriode() ?? '-',
                'periode_status' => $j->periode?->status ?? 'terbuka',
                'sumber' => $j->sumber,
                'ref_tabel' => $j->ref_tabel,
                'ref_id' => $j->ref_id,
                'keterangan' => $j->keterangan,
                'total_debit' => (int) $j->total_debit,
                'total_kredit' => (int) $j->total_kredit,
                'status' => $j->status,
                'dibuat_oleh_id' => $j->dibuat_oleh ?? $j->created_by,
                'dibuat_oleh' => $j->dibuatOleh?->name ?? '-',
                'diposting_oleh' => $j->dipostingOleh?->name,
                'boleh_diposting_user_ini' => $j->status === Jurnal::STATUS_DRAFT
                    && $j->periode?->status !== PeriodeAkuntansi::STATUS_TUTUP
                    && $akses->bolehPostingJurnal($user, $j->dibuat_oleh ?? $j->created_by),
            ])
            ->values()
            ->all();

        $ringkasanDb = Jurnal::query()
            ->selectRaw("COUNT(*) FILTER (WHERE status = 'draft') AS total_draft")
            ->selectRaw("COUNT(*) FILTER (WHERE status = 'posted') AS total_posted")
            ->selectRaw("COUNT(*) FILTER (WHERE status = 'batal') AS total_batal")
            ->selectRaw("COALESCE(SUM(total_debit) FILTER (WHERE status = 'posted'), 0)::bigint AS nominal_posted")
            ->first();

        $periodeList = PeriodeAkuntansi::query()
            ->with(['penutup:id,name', 'pembukaKembali:id,name'])
            ->orderByDesc('tahun')
            ->orderByDesc('bulan')
            ->limit(36)
            ->get()
            ->map(fn (PeriodeAkuntansi $p) => [
                'id' => $p->id,
                'tahun' => (int) $p->tahun,
                'bulan' => (int) $p->bulan,
                'label' => $p->labelPeriode(),
                'status' => $p->status,
                'penutup' => $p->penutup?->name,
                'ditutup_at' => $p->ditutup_at?->timezone('Asia/Jakarta')->format('d/m/Y H:i'),
                'alasan_buka_kembali' => $p->alasan_buka_kembali,
            ])
            ->values()
            ->all();

        $pengaturan = KeuanganPengaturan::aktif();

        return Inertia::render('pkp/keuangan/jurnal/index', [
            'jurnal_list' => $jurnalList,
            'ringkasan' => [
                'total_draft' => (int) ($ringkasanDb->total_draft ?? 0),
                'total_posted' => (int) ($ringkasanDb->total_posted ?? 0),
                'total_batal' => (int) ($ringkasanDb->total_batal ?? 0),
                'nominal_posted' => (int) ($ringkasanDb->nominal_posted ?? 0),
            ],
            'periode_list' => $periodeList,
            'tanggal_cutover' => $pengaturan?->tanggal_cutover?->toDateString(),
            'filter' => [
                'status' => $status,
                'sumber' => $sumber,
                'periode_id' => $periodeId ?: '',
                'cari' => $cari,
            ],
            'akses' => [
                'boleh_kelola' => $akses->bolehKelola($user),
                'boleh_posting' => $akses->bolehPostingJurnal($user),
                'boleh_setujui' => $akses->bolehSetujui($user),
            ],
        ]);
    }

    public function create(Request $request, AksesKeuanganService $akses): Response
    {
        $akses->pastikanBolehKelola($request->user());

        $sumberAwal = $request->string('sumber')->toString() === Jurnal::SUMBER_SALDO_AWAL
            ? Jurnal::SUMBER_SALDO_AWAL
            : Jurnal::SUMBER_MANUAL;

        return Inertia::render('pkp/keuangan/jurnal/form', [
            'jurnal' => null,
            'sumber_awal' => $sumberAwal,
            ...$this->opsiForm(),
        ]);
    }

    public function edit(Request $request, Jurnal $jurnal, AksesKeuanganService $akses): Response
    {
        $akses->pastikanBolehKelola($request->user());

        abort_if($jurnal->status !== Jurnal::STATUS_DRAFT, 422, 'Hanya jurnal draft yang dapat diubah.');
        abort_if($jurnal->sumber === Jurnal::SUMBER_OTOMATIS, 422, 'Jurnal otomatis tidak dapat diubah manual.');

        $jurnal->load('details');

        return Inertia::render('pkp/keuangan/jurnal/form', [
            'jurnal' => [
                'id' => $jurnal->id,
                'nomor' => $jurnal->nomor,
                'tanggal' => $jurnal->tanggal?->toDateString() ?? '',
                'sumber' => $jurnal->sumber,
                'keterangan' => $jurnal->keterangan,
                'detail' => $jurnal->details->map(fn ($d) => [
                    'coa_id' => $d->coa_id,
                    'dana_kelompok_id' => $d->dana_kelompok_id,
                    'uraian' => $d->uraian ?? '',
                    'debit' => (int) $d->debit,
                    'kredit' => (int) $d->kredit,
                ])->values()->all(),
            ],
            'sumber_awal' => $jurnal->sumber,
            ...$this->opsiForm(),
        ]);
    }

    public function store(Request $request, SimpanJurnalManual $action): RedirectResponse
    {
        $jurnal = $action->jalankan($request->all());

        return redirect()
            ->route('pkp.keuangan.jurnal.show', $jurnal->id)
            ->with('sukses', "Jurnal {$jurnal->nomor} berhasil disimpan sebagai draft.");
    }

    public function show(Request $request, Jurnal $jurnal, AksesKeuanganService $akses): Response
    {
        $user = $request->user();
        $akses->pastikanBolehLihat($user);

        $jurnal->load([
            'details.coa:id,kode,nama,tipe',
            'details.danaKelompok:id,kode,nama',
            'periode:id,tahun,bulan,status',
            'jurnalAsal:id,nomor',
            'jurnalBalik:id,nomor,status',
            'dibuatOleh:id,name',
            'dipostingOleh:id,name',
            'dibatalkanOleh:id,name',
        ]);

        $refUrl = match ($jurnal->ref_tabel) {
            'penerimaan' => $jurnal->ref_id ? "/pengumpulan/penerimaan/{$jurnal->ref_id}" : null,
            'penyaluran' => $jurnal->ref_id ? "/distribusi/penyaluran/{$jurnal->ref_id}" : null,
            'pengeluaran_kas' => $jurnal->ref_id ? "/pkp/keuangan/pengeluaran/{$jurnal->ref_id}" : null,
            'cash_opname' => $jurnal->ref_id ? "/pkp/keuangan/cash-opname/{$jurnal->ref_id}" : null,
            default => null,
        };

        $pembuatId = $jurnal->dibuat_oleh ?? $jurnal->created_by;

        return Inertia::render('pkp/keuangan/jurnal/show', [
            'jurnal' => [
                'id' => $jurnal->id,
                'uuid' => $jurnal->uuid,
                'nomor' => $jurnal->nomor,
                'tanggal' => $jurnal->tanggal?->toDateString(),
                'tanggal_label' => $jurnal->tanggal?->locale('id')->translatedFormat('d F Y'),
                'periode_label' => $jurnal->periode?->labelPeriode() ?? '-',
                'periode_status' => $jurnal->periode?->status ?? 'terbuka',
                'sumber' => $jurnal->sumber,
                'ref_tabel' => $jurnal->ref_tabel,
                'ref_id' => $jurnal->ref_id,
                'ref_url' => $refUrl,
                'jurnal_asal' => $jurnal->jurnalAsal ? ['id' => $jurnal->jurnalAsal->id, 'nomor' => $jurnal->jurnalAsal->nomor] : null,
                'jurnal_balik' => $jurnal->jurnalBalik ? ['id' => $jurnal->jurnalBalik->id, 'nomor' => $jurnal->jurnalBalik->nomor, 'status' => $jurnal->jurnalBalik->status] : null,
                'keterangan' => $jurnal->keterangan,
                'total_debit' => (int) $jurnal->total_debit,
                'total_kredit' => (int) $jurnal->total_kredit,
                'status' => $jurnal->status,
                'dibuat_oleh' => $jurnal->dibuatOleh?->name ?? '-',
                'diposting_oleh' => $jurnal->dipostingOleh?->name,
                'diposting_at' => $jurnal->diposting_at?->timezone('Asia/Jakarta')->format('d/m/Y H:i'),
                'dibatalkan_oleh' => $jurnal->dibatalkanOleh?->name,
                'dibatalkan_at' => $jurnal->dibatalkan_at?->timezone('Asia/Jakarta')->format('d/m/Y H:i'),
                'alasan_batal' => $jurnal->alasan_batal,
                'details' => $jurnal->details->map(fn ($d) => [
                    'id' => $d->id,
                    'coa_id' => $d->coa_id,
                    'coa_kode' => $d->coa?->kode ?? '-',
                    'coa_nama' => $d->coa?->nama ?? '-',
                    'kelompok' => $d->danaKelompok?->nama ?? 'Umum',
                    'uraian' => $d->uraian ?? '-',
                    'debit' => (int) $d->debit,
                    'kredit' => (int) $d->kredit,
                ])->values()->all(),
            ],
            'akses' => [
                'boleh_kelola' => $akses->bolehKelola($user),
                'boleh_posting' => $akses->bolehPostingJurnal($user, $pembuatId),
                'boleh_jurnal_balik' => $akses->bolehPostingJurnal($user),
            ],
        ]);
    }

    public function posting(Jurnal $jurnal, PostingJurnal $action): RedirectResponse
    {
        $hasil = $action->jalankan(['id' => $jurnal->id]);

        return back()->with('sukses', "Jurnal {$hasil->nomor} berhasil di-posting.");
    }

    public function postingMassal(Request $request, PostingMassalJurnal $action): RedirectResponse
    {
        $jumlah = $action->jalankan($request->only('jurnal_ids'));

        return back()->with('sukses', "{$jumlah} jurnal berhasil di-posting secara massal.");
    }

    public function batalkan(Request $request, Jurnal $jurnal, BatalkanJurnal $action): RedirectResponse
    {
        $hasil = $action->jalankan([
            'id' => $jurnal->id,
            'alasan_batal' => $request->input('alasan_batal'),
        ]);

        return back()->with('sukses', "Jurnal {$hasil->nomor} berhasil dibatalkan.");
    }

    public function jurnalBalik(Request $request, Jurnal $jurnal, BuatJurnalBalik $action): RedirectResponse
    {
        $balik = $action->jalankan([
            'id' => $jurnal->id,
            'tanggal' => $request->input('tanggal'),
            'alasan' => $request->input('alasan'),
        ]);

        return redirect()
            ->route('pkp.keuangan.jurnal.show', $balik->id)
            ->with('sukses', "Draft jurnal balik {$balik->nomor} berhasil diterbitkan.");
    }

    public function sinkronCutover(SinkronkanJurnalCutover $action): RedirectResponse
    {
        $hasil = $action->jalankan();

        return back()->with(
            'sukses',
            "Sinkronisasi cutover selesai: {$hasil['total']} jurnal baru dibuat (Penerimaan {$hasil['penerimaan']}, Penyaluran {$hasil['penyaluran']}, Pengeluaran {$hasil['pengeluaran']}, Penyusutan {$hasil['penyusutan']})."
        );
    }

    public function cetakPdf(Request $request, Jurnal $jurnal, AksesKeuanganService $akses, DokumenPdfService $pdf): HttpResponse
    {
        $akses->pastikanBolehLihat($request->user());

        $jurnal->load(['details.coa:id,kode,nama', 'details.danaKelompok:id,nama', 'periode', 'dibuatOleh:id,name', 'dipostingOleh:id,name']);

        $opsi = [
            'kertas' => 'a4',
            'orientasi' => 'portrait',
            'draft' => $jurnal->status !== Jurnal::STATUS_POSTED,
            'qr_payload' => route('pkp.keuangan.jurnal.show', $jurnal->id),
            'qr_label' => "Bukti Memorial {$jurnal->nomor}",
        ];

        $namaBerkas = str_replace(['/', '\\'], '-', $jurnal->nomor).'.pdf';

        if ($request->boolean('unduh')) {
            return $pdf->unduh('pdf.bukti-memorial-jurnal', $namaBerkas, [
                'judul' => 'Bukti Memorial Jurnal',
                'nomor' => $jurnal->nomor,
                'jurnal' => $jurnal,
            ], $opsi);
        }

        return $pdf->stream('pdf.bukti-memorial-jurnal', $namaBerkas, [
            'judul' => 'Bukti Memorial Jurnal',
            'nomor' => $jurnal->nomor,
            'jurnal' => $jurnal,
        ], $opsi);
    }

    public function templateIndex(Request $request, AksesKeuanganService $akses): Response
    {
        $user = $request->user();
        $akses->pastikanBolehLihat($user);

        $templates = TemplateJurnal::query()
            ->with(['danaKelompok:id,kode,nama', 'baris.coa:id,kode,nama'])
            ->orderBy('id')
            ->get()
            ->map(fn (TemplateJurnal $t) => [
                'id' => $t->id,
                'kode' => $t->kode,
                'nama' => $t->nama,
                'jenis_transaksi' => $t->jenis_transaksi,
                'dana_kelompok_id' => $t->dana_kelompok_id,
                'dana_kelompok' => $t->danaKelompok?->nama ?? 'Semua Kelompok',
                'keterangan' => $t->keterangan ?? '',
                'aktif' => (bool) $t->aktif,
                'baris' => $t->baris->map(fn ($b) => [
                    'urutan' => (int) $b->urutan,
                    'posisi' => $b->posisi,
                    'coa_id' => $b->coa_id,
                    'coa_label' => $b->coa ? "{$b->coa->kode} - {$b->coa->nama}" : 'Dinamis dari transaksi',
                    'sumber_akun' => $b->sumber_akun,
                    'keterangan_baris' => $b->keterangan_baris ?? '',
                ])->values()->all(),
            ])
            ->values()
            ->all();

        return Inertia::render('pkp/keuangan/jurnal/template', [
            'templates' => $templates,
            ...$this->opsiForm(),
            'jenis_transaksi_opsi' => TemplateJurnal::JENIS_TRANSAKSI,
            'akses' => [
                'boleh_kelola' => $akses->bolehKelola($user),
            ],
        ]);
    }

    public function simpanTemplate(Request $request, SimpanTemplateJurnal $action): RedirectResponse
    {
        $template = $action->jalankan($request->all());

        return back()->with('sukses', "Template jurnal {$template->kode} berhasil diperbarui.");
    }

    public function tutupPeriode(PeriodeAkuntansi $periode, TutupPeriodeAkuntansiKeuangan $action): RedirectResponse
    {
        $hasil = $action->jalankan(['periode_id' => $periode->id]);

        return back()->with('sukses', "Periode {$hasil->labelPeriode()} berhasil ditutup.");
    }

    public function bukaPeriode(Request $request, PeriodeAkuntansi $periode, BukaKembaliPeriodeAkuntansiKeuangan $action): RedirectResponse
    {
        $hasil = $action->jalankan([
            'periode_id' => $periode->id,
            'alasan' => $request->input('alasan'),
        ]);

        return back()->with('sukses', "Periode {$hasil->labelPeriode()} dibuka kembali.");
    }

    public function buatJurnalSelisihOpname(CashOpname $cashOpname, BuatJurnalSelisihOpname $action): RedirectResponse
    {
        $jurnal = $action->jalankan(['cash_opname_id' => $cashOpname->id]);

        return redirect()
            ->route('pkp.keuangan.jurnal.show', $jurnal->id)
            ->with('sukses', "Jurnal penyesuaian opname {$jurnal->nomor} berhasil diterbitkan sebagai draft.");
    }

    /**
     * @return array<string, mixed>
     */
    private function opsiForm(): array
    {
        return [
            'coa_list' => Coa::query()
                ->where('aktif', true)
                ->where('bisa_diposting', true)
                ->orderBy('kode')
                ->get(['id', 'kode', 'nama', 'tipe', 'posisi_normal', 'dana_kelompok_id']),
            'dana_kelompok_list' => DanaKelompok::query()
                ->where('aktif', true)
                ->orderBy('id')
                ->get(['id', 'kode', 'nama']),
        ];
    }
}
