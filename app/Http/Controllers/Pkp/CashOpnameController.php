<?php

namespace App\Http\Controllers\Pkp;

use App\Actions\Keuangan\BatalkanCashOpname;
use App\Actions\Keuangan\FinalkanCashOpname;
use App\Actions\Keuangan\SimpanCashOpname;
use App\Http\Controllers\Controller;
use App\Models\CashOpname;
use App\Models\Coa;
use App\Models\KeuanganPengaturan;
use App\Models\User;
use App\Services\FiturService;
use App\Services\Keuangan\AksesKeuanganService;
use App\Services\Keuangan\BkuService;
use App\Services\Pdf\DokumenPdfService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\Response as HttpResponse;

class CashOpnameController extends Controller
{
    public function index(Request $request, AksesKeuanganService $akses, BkuService $bku): Response
    {
        $user = $request->user();
        $akses->pastikanBolehLihat($user);

        $daftar = CashOpname::query()
            ->with(['coaKas:id,kode,nama', 'petugas:id,name', 'saksi:id,name', 'finalOleh:id,name'])
            ->orderByDesc('tanggal')
            ->orderByDesc('id')
            ->limit(200)
            ->get()
            ->map(fn (CashOpname $o) => [
                'id' => $o->id,
                'nomor' => $o->nomor,
                'tanggal' => $o->tanggal?->toDateString(),
                'tanggal_label' => $o->tanggal?->format('d/m/Y'),
                'jenis_kas' => $o->jenis_kas,
                'coa_kas' => $o->coaKas ? "{$o->coaKas->kode} - {$o->coaKas->nama}" : '-',
                'saldo_buku' => (int) $o->saldo_buku,
                'saldo_fisik' => (int) $o->saldo_fisik,
                'selisih' => (int) $o->selisih,
                'status' => $o->status,
                'petugas' => $o->petugas?->name ?? '-',
                'saksi' => $o->saksi?->name ?? '-',
            ])
            ->values()
            ->all();

        $pengaturan = KeuanganPengaturan::aktif();
        $coaKasDefaultId = $pengaturan?->coa_kas_tunai_id
            ?? Coa::where('aktif', true)->where('bisa_diposting', true)->where('sub_tipe', 'kas')->value('id');

        $coaKasList = Coa::query()
            ->where('aktif', true)
            ->where('bisa_diposting', true)
            ->whereIn('sub_tipe', ['kas', 'bank'])
            ->orderBy('kode')
            ->get(['id', 'kode', 'nama', 'sub_tipe']);

        $penggunaList = User::query()
            ->where('status', 'aktif')
            ->whereHas('roles', fn ($q) => $q->where('name', '!=', 'upz'))
            ->orderBy('name')
            ->get(['id', 'name'])
            ->map(fn (User $u) => ['id' => $u->id, 'nama' => $u->name])
            ->values()
            ->all();

        $tanggalHariIni = now()->timezone('Asia/Jakarta')->toDateString();
        $saldoBukuDefault = $coaKasDefaultId
            ? $bku->hitungSaldoBukuKas((int) $coaKasDefaultId, $tanggalHariIni)
            : 0;

        return Inertia::render('pkp/keuangan/cash-opname/index', [
            'opname_list' => $daftar,
            'coa_kas_list' => $coaKasList,
            'coa_kas_default_id' => $coaKasDefaultId,
            'saldo_buku_default' => $saldoBukuDefault,
            'pengguna_list' => $penggunaList,
            'pecahan_standar' => CashOpname::PECAHAN_STANDAR,
            'akses' => [
                'boleh_kelola' => $akses->bolehKelola($user),
            ],
        ]);
    }

    public function pratinjauSaldoBuku(Request $request, AksesKeuanganService $akses, BkuService $bku): JsonResponse
    {
        $akses->pastikanBolehLihat($request->user());

        $akuntansiAktif = FiturService::akuntansiAktif();

        $validated = $request->validate([
            'coa_kas_id' => [Rule::requiredIf($akuntansiAktif), 'nullable', 'integer', 'exists:coa,id'],
            'tanggal' => ['required', 'date'],
        ]);

        $coaKasId = ! empty($validated['coa_kas_id'])
            ? (int) $validated['coa_kas_id']
            : (int) (KeuanganPengaturan::aktif()?->coa_kas_tunai_id
                ?? Coa::where('aktif', true)->where('bisa_diposting', true)->where('sub_tipe', 'kas')->value('id')
                ?? 0);

        return response()->json([
            'saldo_buku' => $coaKasId > 0 ? $bku->hitungSaldoBukuKas($coaKasId, $validated['tanggal']) : 0,
        ]);
    }

    public function store(Request $request, SimpanCashOpname $action): RedirectResponse
    {
        $opname = $action->jalankan($request->all());

        return redirect()
            ->route('pkp.keuangan.cash-opname.show', $opname->id)
            ->with('sukses', "Cash opname {$opname->nomor} berhasil disimpan sebagai draft.");
    }

    public function show(Request $request, CashOpname $cashOpname, AksesKeuanganService $akses): Response
    {
        $user = $request->user();
        $akses->pastikanBolehLihat($user);

        $cashOpname->load(['details', 'coaKas:id,kode,nama', 'petugas:id,name', 'saksi:id,name', 'finalOleh:id,name', 'dibatalkanOleh:id,name', 'jurnalPenyesuaian:id,nomor,status']);

        return Inertia::render('pkp/keuangan/cash-opname/show', [
            'opname' => [
                'id' => $cashOpname->id,
                'uuid' => $cashOpname->uuid,
                'nomor' => $cashOpname->nomor,
                'tanggal' => $cashOpname->tanggal?->toDateString(),
                'tanggal_label' => $cashOpname->tanggal?->locale('id')->translatedFormat('d F Y'),
                'jenis_kas' => $cashOpname->jenis_kas,
                'coa_kas' => $cashOpname->coaKas ? "{$cashOpname->coaKas->kode} - {$cashOpname->coaKas->nama}" : '-',
                'saldo_buku' => (int) $cashOpname->saldo_buku,
                'saldo_fisik' => (int) $cashOpname->saldo_fisik,
                'selisih' => (int) $cashOpname->selisih,
                'status' => $cashOpname->status,
                'catatan' => $cashOpname->catatan,
                'petugas' => $cashOpname->petugas?->name ?? '-',
                'saksi' => $cashOpname->saksi?->name ?? '-',
                'final_oleh' => $cashOpname->finalOleh?->name,
                'final_at' => $cashOpname->final_at?->timezone('Asia/Jakarta')->format('d/m/Y H:i'),
                'dibatalkan_oleh' => $cashOpname->dibatalkanOleh?->name,
                'alasan_batal' => $cashOpname->alasan_batal,
                'jurnal_penyesuaian' => FiturService::akuntansiAktif() && $cashOpname->jurnalPenyesuaian ? [
                    'id' => $cashOpname->jurnalPenyesuaian->id,
                    'nomor' => $cashOpname->jurnalPenyesuaian->nomor,
                    'status' => $cashOpname->jurnalPenyesuaian->status,
                ] : null,
                'details' => $cashOpname->details->map(fn ($d) => [
                    'id' => $d->id,
                    'pecahan' => (int) $d->pecahan,
                    'jenis_uang' => $d->jenis_uang,
                    'jumlah_lembar' => (int) $d->jumlah_lembar,
                    'subtotal' => (int) $d->subtotal,
                ])->values()->all(),
            ],
            'akses' => [
                'boleh_kelola' => $akses->bolehKelola($user),
                'boleh_batal' => $cashOpname->status === CashOpname::STATUS_FINAL
                    ? $akses->bolehSetujui($user)
                    : $akses->bolehKelola($user),
            ],
        ]);
    }

    public function finalkan(Request $request, CashOpname $cashOpname, FinalkanCashOpname $action): RedirectResponse
    {
        $hasil = $action->jalankan([
            'id' => $cashOpname->id,
            'catatan' => $request->input('catatan'),
        ]);

        return back()->with('sukses', "Cash opname {$hasil->nomor} telah difinalkan.");
    }

    public function batalkan(Request $request, CashOpname $cashOpname, BatalkanCashOpname $action): RedirectResponse
    {
        $action->jalankan([
            'id' => $cashOpname->id,
            'alasan_batal' => $request->input('alasan_batal'),
        ]);

        return back()->with('sukses', 'Cash opname telah dibatalkan.');
    }

    public function cetakBeritaAcara(Request $request, CashOpname $cashOpname, AksesKeuanganService $akses, DokumenPdfService $pdf): HttpResponse
    {
        $akses->pastikanBolehLihat($request->user());

        $cashOpname->load(['details', 'coaKas:id,kode,nama', 'petugas:id,name', 'saksi:id,name']);

        $opsi = [
            'kertas' => 'a4',
            'orientasi' => 'portrait',
            'draft' => $cashOpname->status !== CashOpname::STATUS_FINAL,
            'qr_payload' => route('pkp.keuangan.cash-opname.show', $cashOpname->id),
            'qr_label' => "Berita Acara Cash Opname {$cashOpname->nomor}",
        ];

        $namaBerkas = str_replace(['/', '\\'], '-', $cashOpname->nomor).'.pdf';

        if ($request->boolean('unduh')) {
            return $pdf->unduh('pdf.berita-acara-cash-opname', $namaBerkas, [
                'judul' => 'Berita Acara Cash Opname',
                'nomor' => $cashOpname->nomor,
                'opname' => $cashOpname,
            ], $opsi);
        }

        return $pdf->stream('pdf.berita-acara-cash-opname', $namaBerkas, [
            'judul' => 'Berita Acara Cash Opname',
            'nomor' => $cashOpname->nomor,
            'opname' => $cashOpname,
        ], $opsi);
    }
}
