<?php

namespace App\Http\Controllers\Pkp;

use App\Actions\Keuangan\AjukanPengeluaranKas;
use App\Actions\Keuangan\BatalkanPengeluaranKas;
use App\Actions\Keuangan\CetakKwitansiPengeluaran;
use App\Actions\Keuangan\SetujuiPengeluaranKas;
use App\Actions\Keuangan\SimpanPengeluaranKas;
use App\Http\Controllers\Controller;
use App\Models\Aset;
use App\Models\Coa;
use App\Models\DanaKelompok;
use App\Models\KeuanganPengaturan;
use App\Models\MetodeBayar;
use App\Models\PengeluaranKas;
use App\Models\PosAnggaran;
use App\Models\RekeningBank;
use App\Models\SumberDana;
use App\Services\Keuangan\AksesKeuanganService;
use App\Services\Pdf\DokumenPdfService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\Response as HttpResponse;

class PengeluaranKasController extends Controller
{
    public function index(Request $request, AksesKeuanganService $akses): Response
    {
        $user = $request->user();
        $akses->pastikanBolehLihat($user);

        $status = $request->string('status')->toString();
        $jenis = $request->string('jenis')->toString();
        $tanggalAwal = $request->string('tanggal_awal')->toString();
        $tanggalAkhir = $request->string('tanggal_akhir')->toString();
        $cari = trim($request->string('cari')->toString());

        $daftar = PengeluaranKas::query()
            ->with([
                'danaKelompok:id,kode,nama',
                'metodeBayar:id,nama',
                'coaKas:id,kode,nama',
                'coaLawan:id,kode,nama',
                'posAnggaran:id,kode,nama',
                'pembuat:id,name',
                'disetujuiOleh:id,name',
            ])
            ->when($status !== '' && $status !== 'semua', fn ($q) => $q->where('status', $status))
            ->when($jenis !== '' && $jenis !== 'semua', fn ($q) => $q->where('jenis', $jenis))
            ->when($tanggalAwal !== '', fn ($q) => $q->whereDate('tanggal', '>=', $tanggalAwal))
            ->when($tanggalAkhir !== '', fn ($q) => $q->whereDate('tanggal', '<=', $tanggalAkhir))
            ->when($cari !== '', function ($q) use ($cari): void {
                $q->where(function ($sub) use ($cari): void {
                    $sub->where('nomor', 'ilike', "%{$cari}%")
                        ->orWhere('penerima', 'ilike', "%{$cari}%")
                        ->orWhere('uraian', 'ilike', "%{$cari}%");
                });
            })
            ->orderByDesc('tanggal')
            ->orderByDesc('id')
            ->limit(300)
            ->get()
            ->map(fn (PengeluaranKas $p) => $this->ringkasanBaris($p))
            ->values()
            ->all();

        $ringkasanDb = PengeluaranKas::query()
            ->selectRaw("COUNT(*) FILTER (WHERE status = 'draft') AS total_draft")
            ->selectRaw("COUNT(*) FILTER (WHERE status = 'menunggu_persetujuan') AS total_menunggu")
            ->selectRaw("COUNT(*) FILTER (WHERE status = 'final') AS total_final")
            ->selectRaw("COALESCE(SUM(jumlah) FILTER (WHERE status = 'final' AND jenis <> 'mutasi_kas_bank'), 0)::bigint AS nominal_final")
            ->first();

        return Inertia::render('pkp/keuangan/pengeluaran/index', [
            'pengeluaran_list' => $daftar,
            'ringkasan' => [
                'total_draft' => (int) ($ringkasanDb->total_draft ?? 0),
                'total_menunggu' => (int) ($ringkasanDb->total_menunggu ?? 0),
                'total_final' => (int) ($ringkasanDb->total_final ?? 0),
                'nominal_final' => (int) ($ringkasanDb->nominal_final ?? 0),
            ],
            'filter' => [
                'status' => $status,
                'jenis' => $jenis,
                'tanggal_awal' => $tanggalAwal,
                'tanggal_akhir' => $tanggalAkhir,
                'cari' => $cari,
            ],
            'akses' => [
                'boleh_kelola' => $akses->bolehKelola($user),
                'boleh_setujui' => $akses->bolehSetujui($user),
            ],
        ]);
    }

    public function create(Request $request, AksesKeuanganService $akses): Response
    {
        $akses->pastikanBolehKelola($request->user());

        return Inertia::render('pkp/keuangan/pengeluaran/form', [
            'pengeluaran' => null,
            ...$this->opsiForm(),
        ]);
    }

    public function edit(Request $request, PengeluaranKas $pengeluaran, AksesKeuanganService $akses): Response
    {
        $akses->pastikanBolehKelola($request->user());

        abort_if($pengeluaran->status !== PengeluaranKas::STATUS_DRAFT, 422, 'Hanya pengeluaran kas berstatus draft yang dapat diubah.');

        return Inertia::render('pkp/keuangan/pengeluaran/form', [
            'pengeluaran' => [
                'id' => $pengeluaran->id,
                'tanggal' => $pengeluaran->tanggal?->toDateString() ?? '',
                'jenis' => $pengeluaran->jenis,
                'uraian' => $pengeluaran->uraian,
                'penerima' => $pengeluaran->penerima,
                'dana_kelompok_id' => $pengeluaran->dana_kelompok_id,
                'sumber_dana_id' => $pengeluaran->sumber_dana_id,
                'metode_bayar_id' => $pengeluaran->metode_bayar_id,
                'rekening_id' => $pengeluaran->rekening_id,
                'rekening_tujuan_id' => $pengeluaran->rekening_tujuan_id,
                'coa_kas_id' => $pengeluaran->coa_kas_id,
                'coa_lawan_id' => $pengeluaran->coa_lawan_id,
                'pos_anggaran_id' => $pengeluaran->pos_anggaran_id,
                'aset_id' => $pengeluaran->aset_id,
                'jumlah' => (int) $pengeluaran->jumlah,
                'catatan' => $pengeluaran->catatan ?? '',
            ],
            ...$this->opsiForm(),
        ]);
    }

    public function store(Request $request, SimpanPengeluaranKas $action): RedirectResponse
    {
        $pengeluaran = $action->jalankan($request->all());

        return redirect()
            ->route('pkp.keuangan.pengeluaran.show', $pengeluaran->id)
            ->with('sukses', 'Draft pengeluaran kas berhasil disimpan.');
    }

    public function show(Request $request, PengeluaranKas $pengeluaran, AksesKeuanganService $akses): Response
    {
        $user = $request->user();
        $akses->pastikanBolehLihat($user);

        $pengeluaran->load([
            'danaKelompok:id,kode,nama',
            'sumberDana:id,kode,nama',
            'metodeBayar:id,nama',
            'rekening:id,bank,no_rekening,atas_nama',
            'rekeningTujuan:id,bank,no_rekening,atas_nama',
            'coaKas:id,kode,nama',
            'coaLawan:id,kode,nama',
            'posAnggaran:id,kode,nama',
            'aset:id,nomor_aset,nama',
            'berkasBukti:id,uuid,nama_asli,ukuran',
            'diajukanOleh:id,name',
            'disetujuiOleh:id,name',
            'dibatalkanOleh:id,name',
            'pembuat:id,name',
            'cetakLogs.user:id,name',
        ]);

        return Inertia::render('pkp/keuangan/pengeluaran/show', [
            'pengeluaran' => [
                'id' => $pengeluaran->id,
                'uuid' => $pengeluaran->uuid,
                'nomor' => $pengeluaran->nomor,
                'tanggal' => $pengeluaran->tanggal?->toDateString(),
                'tanggal_label' => $pengeluaran->tanggal?->locale('id')->translatedFormat('d F Y'),
                'jenis' => $pengeluaran->jenis,
                'status' => $pengeluaran->status,
                'uraian' => $pengeluaran->uraian,
                'penerima' => $pengeluaran->penerima,
                'dana_kelompok' => $pengeluaran->danaKelompok?->nama ?? '-',
                'sumber_dana' => $pengeluaran->sumberDana?->nama,
                'metode_bayar' => $pengeluaran->metodeBayar?->nama ?? '-',
                'rekening' => $pengeluaran->rekening
                    ? "{$pengeluaran->rekening->bank} - {$pengeluaran->rekening->no_rekening}"
                    : 'Kas Tunai',
                'rekening_tujuan' => $pengeluaran->rekeningTujuan
                    ? "{$pengeluaran->rekeningTujuan->bank} - {$pengeluaran->rekeningTujuan->no_rekening}"
                    : null,
                'coa_kas' => $pengeluaran->coaKas ? "{$pengeluaran->coaKas->kode} - {$pengeluaran->coaKas->nama}" : '-',
                'coa_lawan' => $pengeluaran->coaLawan ? "{$pengeluaran->coaLawan->kode} - {$pengeluaran->coaLawan->nama}" : '-',
                'pos_anggaran' => $pengeluaran->posAnggaran ? "{$pengeluaran->posAnggaran->kode} - {$pengeluaran->posAnggaran->nama}" : null,
                'aset' => $pengeluaran->aset ? "{$pengeluaran->aset->nomor_aset} - {$pengeluaran->aset->nama}" : null,
                'jumlah' => (int) $pengeluaran->jumlah,
                'catatan' => $pengeluaran->catatan,
                'berkas_bukti' => $pengeluaran->berkasBukti ? [
                    'nama' => $pengeluaran->berkasBukti->nama_asli,
                    'url' => route('pkp.keuangan.pengeluaran.bukti', $pengeluaran->id),
                ] : null,
                'pembuat' => $pengeluaran->pembuat?->name ?? '-',
                'diajukan_oleh' => $pengeluaran->diajukanOleh?->name,
                'diajukan_at' => $pengeluaran->diajukan_at?->timezone('Asia/Jakarta')->format('d/m/Y H:i'),
                'disetujui_oleh' => $pengeluaran->disetujuiOleh?->name,
                'disetujui_at' => $pengeluaran->disetujui_at?->timezone('Asia/Jakarta')->format('d/m/Y H:i'),
                'dibatalkan_oleh' => $pengeluaran->dibatalkanOleh?->name,
                'dibatalkan_at' => $pengeluaran->dibatalkan_at?->timezone('Asia/Jakarta')->format('d/m/Y H:i'),
                'alasan_batal' => $pengeluaran->alasan_batal,
                'cetak_logs' => $pengeluaran->cetakLogs->map(fn ($l) => [
                    'cetak_ke' => (int) $l->cetak_ke,
                    'pengguna' => $l->user?->name ?? '-',
                    'waktu' => $l->waktu?->timezone('Asia/Jakarta')->format('d/m/Y H:i'),
                ])->values()->all(),
            ],
            'akses' => [
                'boleh_kelola' => $akses->bolehKelola($user),
                'boleh_setujui' => $akses->bolehSetujui($user, $pengeluaran->created_by)
                    && ($pengeluaran->diajukan_oleh === null || (int) $pengeluaran->diajukan_oleh !== (int) $user->id),
                'boleh_batal' => $pengeluaran->status === PengeluaranKas::STATUS_FINAL
                    ? $akses->bolehSetujui($user)
                    : $akses->bolehKelola($user),
            ],
        ]);
    }

    public function ajukan(PengeluaranKas $pengeluaran, AjukanPengeluaranKas $action): RedirectResponse
    {
        $action->jalankan(['id' => $pengeluaran->id]);

        return back()->with('sukses', 'Pengeluaran kas telah diajukan untuk persetujuan.');
    }

    public function setujui(Request $request, PengeluaranKas $pengeluaran, SetujuiPengeluaranKas $action): RedirectResponse
    {
        $hasil = $action->jalankan([
            'id' => $pengeluaran->id,
            'catatan' => $request->input('catatan'),
        ]);

        return back()->with('sukses', "Pengeluaran kas {$hasil->nomor} disetujui dan berstatus Final.");
    }

    public function batalkan(Request $request, PengeluaranKas $pengeluaran, BatalkanPengeluaranKas $action): RedirectResponse
    {
        $action->jalankan([
            'id' => $pengeluaran->id,
            'alasan_batal' => $request->input('alasan_batal'),
        ]);

        return back()->with('sukses', 'Pengeluaran kas telah dibatalkan.');
    }

    public function cetakKwitansi(
        Request $request,
        PengeluaranKas $pengeluaran,
        CetakKwitansiPengeluaran $action,
        DokumenPdfService $pdf,
    ): HttpResponse {
        $hasil = $action->jalankan(['id' => $pengeluaran->id]);
        $item = $hasil['pengeluaran'];

        $opsi = [
            'kertas' => 'a5',
            'orientasi' => 'landscape',
            'draft' => $item->status !== PengeluaranKas::STATUS_FINAL,
            'cetak_ulang_ke' => $hasil['cetak_ke'] > 1 ? $hasil['cetak_ke'] : null,
            'qr_payload' => route('publik.verifikasi-pengeluaran', $item->uuid),
            'qr_label' => 'Pindai QR untuk memverifikasi kwitansi pengeluaran BAZNAS Kab. Cianjur',
        ];

        $namaBerkas = ($item->nomor ? str_replace(['/', '\\'], '-', $item->nomor) : 'draft-pengeluaran').'.pdf';
        $data = [
            'judul' => 'Kwitansi Pengeluaran Kas',
            'nomor' => $item->nomor ?? 'DRAFT',
            'nominal' => (int) $item->jumlah,
            'pengeluaran' => $item,
        ];

        if ($request->boolean('unduh')) {
            return $pdf->unduh('pdf.kwitansi-pengeluaran', $namaBerkas, $data, $opsi);
        }

        return $pdf->stream('pdf.kwitansi-pengeluaran', $namaBerkas, $data, $opsi);
    }

    public function unduhBukti(Request $request, PengeluaranKas $pengeluaran, AksesKeuanganService $akses): HttpResponse
    {
        $akses->pastikanBolehLihat($request->user());

        $berkas = $pengeluaran->berkasBukti;
        abort_if(! $berkas || ! Storage::disk($berkas->disk)->exists($berkas->path), 404, 'Berkas bukti tidak ditemukan.');

        return Storage::disk($berkas->disk)->download($berkas->path, $berkas->nama_asli);
    }

    /**
     * @return array<string, mixed>
     */
    private function ringkasanBaris(PengeluaranKas $p): array
    {
        return [
            'id' => $p->id,
            'nomor' => $p->nomor,
            'tanggal' => $p->tanggal?->toDateString(),
            'tanggal_label' => $p->tanggal?->format('d/m/Y'),
            'jenis' => $p->jenis,
            'status' => $p->status,
            'penerima' => $p->penerima,
            'uraian' => $p->uraian,
            'dana_kelompok' => $p->danaKelompok?->nama ?? '-',
            'metode_bayar' => $p->metodeBayar?->nama ?? '-',
            'coa_kas' => $p->coaKas ? "{$p->coaKas->kode} - {$p->coaKas->nama}" : '-',
            'coa_lawan' => $p->coaLawan ? "{$p->coaLawan->kode} - {$p->coaLawan->nama}" : '-',
            'pos_anggaran' => $p->posAnggaran?->kode,
            'jumlah' => (int) $p->jumlah,
            'pembuat' => $p->pembuat?->name ?? '-',
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function opsiForm(): array
    {
        $pengaturan = KeuanganPengaturan::aktif();
        $coaDetail = Coa::where('aktif', true)->where('bisa_diposting', true)->orderBy('kode')->get(['id', 'kode', 'nama', 'sub_tipe', 'tipe', 'dana_kelompok_id']);

        return [
            'default_coa_kas_id' => $pengaturan?->coa_kas_tunai_id,
            'opsi' => [
                'jenis' => PengeluaranKas::JENIS,
                'dana_kelompok' => DanaKelompok::where('aktif', true)->orderBy('id')->get(['id', 'kode', 'nama']),
                'sumber_dana' => SumberDana::where('aktif', true)->orderBy('id')->get(['id', 'kode', 'nama', 'dana_kelompok_id', 'coa_penyaluran_id']),
                'metode_bayar' => MetodeBayar::where('aktif', true)->orderBy('id')->get(['id', 'kode', 'nama', 'butuh_rekening']),
                'rekening' => RekeningBank::where('aktif', true)->orderBy('id')->get(['id', 'bank', 'no_rekening', 'atas_nama', 'coa_id']),
                'coa_kas' => $coaDetail->filter(fn (Coa $c) => in_array($c->sub_tipe, ['kas', 'bank'], true))->values(),
                'coa_detail' => $coaDetail->values(),
                'pos_anggaran_l7' => PosAnggaran::query()
                    ->where('aktif', true)
                    ->where('lampiran', 'L7')
                    ->where('agregasi', 'input_langsung')
                    ->orderBy('urutan')
                    ->orderBy('kode')
                    ->get(['id', 'kode', 'nama']),
                'aset' => Aset::where('status', 'aktif')->orderBy('nomor_aset')->get(['id', 'nomor_aset', 'nama']),
            ],
        ];
    }
}
