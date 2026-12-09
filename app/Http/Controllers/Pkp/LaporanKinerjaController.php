<?php

namespace App\Http\Controllers\Pkp;

use App\Actions\Perencanaan\ArsipkanLaporanKinerja;
use App\Actions\Perencanaan\BuatRevisiLaporanKinerja;
use App\Actions\Perencanaan\SahkanLaporanKinerja;
use App\Actions\Perencanaan\SimpanLaporanKinerja;
use App\Http\Controllers\Controller;
use App\Models\LaporanKinerja;
use App\Services\Pdf\DokumenPdfService;
use App\Services\Perencanaan\LaporanKinerjaService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\Response as HttpResponse;

class LaporanKinerjaController extends Controller
{
    public function index(Request $request, LaporanKinerjaService $service): Response
    {
        $user = $request->user();
        $q = trim((string) $request->query('q', ''));
        $jenis = (string) $request->query('jenis', 'semua');
        $status = (string) $request->query('status', 'semua');

        $daftarLaporan = LaporanKinerja::query()
            ->with(['pembuat:id,name', 'pengesah:id,name'])
            ->when($q !== '', function ($query) use ($q): void {
                $query->where(function ($sub) use ($q): void {
                    $sub->where('judul', 'ilike', "%{$q}%")
                        ->orWhere('nomor', 'ilike', "%{$q}%");
                    if (ctype_digit($q)) {
                        $tahunCari = (int) $q;
                        $sub->orWhere('tahun_mulai', $tahunCari)
                            ->orWhere('tahun_selesai', $tahunCari);
                    }
                });
            })
            ->when(
                in_array($jenis, [LaporanKinerja::JENIS_TAHUNAN, LaporanKinerja::JENIS_LIMA_TAHUNAN], true),
                fn ($query) => $query->where('jenis', $jenis),
            )
            ->when(
                in_array($status, [
                    LaporanKinerja::STATUS_DRAFT,
                    LaporanKinerja::STATUS_DISAHKAN,
                    LaporanKinerja::STATUS_DIGANTIKAN,
                    LaporanKinerja::STATUS_DIARSIPKAN,
                ], true),
                fn ($query) => $query->where('status', $status),
            )
            ->orderByDesc('tahun_selesai')
            ->orderByDesc('versi')
            ->orderByDesc('id')
            ->get()
            ->map(fn (LaporanKinerja $l) => [
                'id' => $l->id,
                'uuid' => $l->uuid,
                'nomor' => $l->nomor,
                'jenis' => $l->jenis,
                'jenis_label' => $l->jenisLabel(),
                'tahun_mulai' => $l->tahun_mulai,
                'tahun_selesai' => $l->tahun_selesai,
                'periode_label' => $l->periodeLabel(),
                'judul' => $l->judul,
                'versi' => $l->versi,
                'status' => $l->status,
                'tanggal_pengesahan_label' => $l->tanggal_pengesahan?->format('d/m/Y'),
                'pembuat' => $l->pembuat?->name,
                'pengesah' => $l->pengesah?->name,
                'disahkan_at' => $l->disahkan_at?->timezone('Asia/Jakarta')->format('d/m/Y H:i'),
                'dokumen_arsip_id' => $l->dokumen_arsip_id,
                'url_detail' => route('pkp.kinerja.show', $l),
                'url_pdf' => route('pkp.kinerja.cetak-pdf', $l),
            ])
            ->all();

        $ringkasan = [
            'total' => LaporanKinerja::count(),
            'disahkan' => LaporanKinerja::where('status', LaporanKinerja::STATUS_DISAHKAN)->count(),
            'draft' => LaporanKinerja::where('status', LaporanKinerja::STATUS_DRAFT)->count(),
            'lima_tahunan' => LaporanKinerja::where('jenis', LaporanKinerja::JENIS_LIMA_TAHUNAN)->count(),
        ];

        return Inertia::render('pkp/kinerja/index', [
            'bidang' => config('sisfozis.bidang.pkp'),
            'filter' => [
                'q' => $q,
                'jenis' => $jenis,
                'status' => $status,
            ],
            'ringkasan' => $ringkasan,
            'daftar_tahun' => $service->daftarTahunTersedia(),
            'laporan' => $daftarLaporan,
            'akses' => [
                'boleh_tulis' => $user?->bolehAksiBidang('pkp', 'create') ?? false,
                'boleh_sah' => $user?->bolehAksiBidang('pkp', 'approve') ?? false,
                'boleh_cetak' => $user?->bolehAksiBidang('pkp', 'print') ?? false,
            ],
        ]);
    }

    public function show(Request $request, LaporanKinerja $laporanKinerja, LaporanKinerjaService $service): Response
    {
        $user = $request->user();
        $laporanKinerja->load([
            'pembuat:id,name',
            'pengesah:id,name',
            'pengarsip:id,name',
            'dokumenArsip:id,uuid,nomor,status,berkas_privat_id',
            'dokumenArsip.berkas:id,uuid,nama_asli,ukuran',
        ]);

        $akarId = $laporanKinerja->induk_versi_id ?? $laporanKinerja->id;
        $riwayatVersi = LaporanKinerja::query()
            ->with(['pembuat:id,name', 'pengesah:id,name'])
            ->where(function ($q) use ($akarId): void {
                $q->where('id', $akarId)
                    ->orWhere('induk_versi_id', $akarId);
            })
            ->orderByDesc('versi')
            ->get()
            ->map(fn (LaporanKinerja $v) => [
                'id' => $v->id,
                'versi' => $v->versi,
                'nomor' => $v->nomor,
                'status' => $v->status,
                'tanggal_pengesahan_label' => $v->tanggal_pengesahan?->format('d/m/Y'),
                'pembuat' => $v->pembuat?->name,
                'pengesah' => $v->pengesah?->name,
                'aktif_sekarang' => $v->id === $laporanKinerja->id,
                'url_detail' => route('pkp.kinerja.show', $v),
            ])
            ->all();

        $dataKinerja = $service->dataUntukLaporan($laporanKinerja);

        return Inertia::render('pkp/kinerja/show', [
            'bidang' => config('sisfozis.bidang.pkp'),
            'laporan' => [
                'id' => $laporanKinerja->id,
                'uuid' => $laporanKinerja->uuid,
                'nomor' => $laporanKinerja->nomor,
                'jenis' => $laporanKinerja->jenis,
                'jenis_label' => $laporanKinerja->jenisLabel(),
                'tahun_mulai' => $laporanKinerja->tahun_mulai,
                'tahun_selesai' => $laporanKinerja->tahun_selesai,
                'periode_label' => $laporanKinerja->periodeLabel(),
                'judul' => $laporanKinerja->judul,
                'versi' => $laporanKinerja->versi,
                'induk_versi_id' => $laporanKinerja->induk_versi_id,
                'status' => $laporanKinerja->status,
                'ringkasan_eksekutif' => $laporanKinerja->ringkasan_eksekutif ?? '',
                'analisis_capaian' => $laporanKinerja->analisis_capaian ?? '',
                'kendala_tindak_lanjut' => $laporanKinerja->kendala_tindak_lanjut ?? '',
                'catatan_pengesahan' => $laporanKinerja->catatan_pengesahan,
                'tanggal_pengesahan' => $laporanKinerja->tanggal_pengesahan?->format('Y-m-d'),
                'tanggal_pengesahan_label' => $laporanKinerja->tanggal_pengesahan?->format('d/m/Y'),
                'pembuat' => $laporanKinerja->pembuat?->name,
                'pengesah' => $laporanKinerja->pengesah?->name,
                'disahkan_at' => $laporanKinerja->disahkan_at?->timezone('Asia/Jakarta')->format('d/m/Y H:i'),
                'pengarsip' => $laporanKinerja->pengarsip?->name,
                'diarsipkan_at' => $laporanKinerja->diarsipkan_at?->timezone('Asia/Jakarta')->format('d/m/Y H:i'),
                'alasan_arsip' => $laporanKinerja->alasan_arsip,
                'dokumen_arsip' => $laporanKinerja->dokumenArsip ? [
                    'id' => $laporanKinerja->dokumenArsip->id,
                    'nomor' => $laporanKinerja->dokumenArsip->nomor,
                    'status' => $laporanKinerja->dokumenArsip->status,
                    'nama_berkas' => $laporanKinerja->dokumenArsip->berkas?->nama_asli,
                    'url_lihat' => route('pkp.arsip.berkas', ['dokumen' => $laporanKinerja->dokumenArsip->id, 'aksi' => 'lihat']),
                ] : null,
                'url_pdf' => route('pkp.kinerja.cetak-pdf', $laporanKinerja),
                'url_verifikasi' => $laporanKinerja->status !== LaporanKinerja::STATUS_DRAFT
                    ? route('publik.verifikasi-kinerja', ['uuid' => $laporanKinerja->uuid])
                    : null,
            ],
            'data_kinerja' => $dataKinerja,
            'riwayat_versi' => $riwayatVersi,
            'akses' => [
                'boleh_tulis' => $user?->bolehAksiBidang('pkp', 'update') ?? false,
                'boleh_buat' => $user?->bolehAksiBidang('pkp', 'create') ?? false,
                'boleh_sah' => $user?->bolehAksiBidang('pkp', 'approve') ?? false,
                'boleh_cetak' => $user?->bolehAksiBidang('pkp', 'print') ?? false,
                'adalah_pembuat' => $user !== null && (int) $user->id === (int) $laporanKinerja->dibuat_oleh,
            ],
        ]);
    }

    public function store(Request $request, SimpanLaporanKinerja $action): RedirectResponse
    {
        $laporan = $action->jalankan($request->all());

        return redirect()
            ->route('pkp.kinerja.show', $laporan)
            ->with('sukses', 'Draft Laporan Kinerja berhasil dibuat.');
    }

    public function update(Request $request, LaporanKinerja $laporanKinerja, SimpanLaporanKinerja $action): RedirectResponse
    {
        $action->jalankan([
            ...$request->all(),
            'id' => $laporanKinerja->id,
        ]);

        return back()->with('sukses', 'Perubahan Draft Laporan Kinerja berhasil disimpan.');
    }

    public function sahkan(Request $request, LaporanKinerja $laporanKinerja, SahkanLaporanKinerja $action): RedirectResponse
    {
        $action->jalankan([
            ...$request->all(),
            'id' => $laporanKinerja->id,
        ]);

        return back()->with('sukses', 'Laporan Kinerja resmi disahkan, dibekukan, dan diterbitkan ke Arsip PKP.');
    }

    public function revisi(LaporanKinerja $laporanKinerja, BuatRevisiLaporanKinerja $action): RedirectResponse
    {
        $revisi = $action->jalankan(['id' => $laporanKinerja->id]);

        return redirect()
            ->route('pkp.kinerja.show', $revisi)
            ->with('sukses', "Draft revisi versi {$revisi->versi} berhasil dibuat.");
    }

    public function arsipkan(Request $request, LaporanKinerja $laporanKinerja, ArsipkanLaporanKinerja $action): RedirectResponse
    {
        $action->jalankan([
            ...$request->all(),
            'id' => $laporanKinerja->id,
        ]);

        return back()->with('sukses', 'Laporan Kinerja berhasil diarsipkan.');
    }

    public function cetakPdf(
        LaporanKinerja $laporanKinerja,
        LaporanKinerjaService $service,
        DokumenPdfService $pdfService,
    ): HttpResponse {
        $laporanKinerja->loadMissing(['pembuat:id,name', 'pengesah:id,name', 'dokumenArsip.berkas']);

        $arsipBerkas = $laporanKinerja->dokumenArsip?->berkas;
        if (
            $laporanKinerja->status === LaporanKinerja::STATUS_DISAHKAN
            && $arsipBerkas
            && Storage::disk($arsipBerkas->disk)->exists($arsipBerkas->path)
        ) {
            return response()->file(
                Storage::disk($arsipBerkas->disk)->path($arsipBerkas->path),
                [
                    'Content-Type' => 'application/pdf',
                    'Content-Disposition' => 'inline; filename="'.$arsipBerkas->nama_asli.'"',
                ],
            );
        }

        $dataKinerja = $service->dataUntukLaporan($laporanKinerja);
        $isDraft = $laporanKinerja->status === LaporanKinerja::STATUS_DRAFT;
        $ketuaNama = (string) config('sisfozis.pejabat_disposisi.ketua_nama', 'Ketua BAZNAS Kabupaten Cianjur');
        $namaBerkas = str_replace(['/', ' '], ['-', '_'], $laporanKinerja->nomor ?? "DRAFT-LKP-{$laporanKinerja->tahun_mulai}-{$laporanKinerja->tahun_selesai}")."-v{$laporanKinerja->versi}.pdf";

        return $pdfService->stream('pdf.laporan-kinerja', $namaBerkas, [
            'judul' => $laporanKinerja->judul,
            'nomor' => $laporanKinerja->nomor,
            'laporan' => $laporanKinerja,
            'data_kinerja' => $dataKinerja,
            'tanggal_cetak' => ($laporanKinerja->tanggal_pengesahan ?? now('Asia/Jakarta'))->translatedFormat('d F Y'),
            'penandatangan' => [
                [
                    'jabatan' => 'Penyusun / Bidang PKP',
                    'nama' => $laporanKinerja->pembuat?->name ?? 'Staf Perencanaan',
                ],
                [
                    'jabatan' => 'Mengesahkan, Ketua BAZNAS Kab. Cianjur',
                    'nama' => $ketuaNama,
                ],
            ],
        ], [
            'kertas' => 'a4',
            'orientasi' => 'portrait',
            'draft' => $isDraft,
            'qr_payload' => ! $isDraft ? route('publik.verifikasi-kinerja', ['uuid' => $laporanKinerja->uuid]) : null,
            'qr_label' => 'Pindai QR untuk memverifikasi keaslian Laporan Kinerja BAZNAS Kabupaten Cianjur',
        ]);
    }
}
