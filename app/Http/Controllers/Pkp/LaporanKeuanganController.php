<?php

namespace App\Http\Controllers\Pkp;

use App\Actions\Keuangan\ArsipkanLaporanKeuangan;
use App\Actions\Keuangan\BuatRevisiLaporanKeuangan;
use App\Actions\Keuangan\SahkanLaporanKeuangan;
use App\Actions\Keuangan\SimpanLaporanKeuangan;
use App\Exports\LaporanKeuanganPsak109Export;
use App\Http\Controllers\Controller;
use App\Models\Jurnal;
use App\Models\LaporanKeuangan;
use App\Services\BerkasPrivatService;
use App\Services\Keuangan\AksesKeuanganService;
use App\Services\Keuangan\LaporanPsak109Service;
use App\Services\Pdf\DokumenPdfService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\Response as HttpResponse;

class LaporanKeuanganController extends Controller
{
    public function index(Request $request, AksesKeuanganService $akses): Response
    {
        $user = $request->user();
        $akses->pastikanBolehLihat($user);

        $tahun = $request->integer('tahun');
        $status = $request->string('status')->toString();
        $statusAudit = $request->string('status_audit')->toString();

        $daftar = LaporanKeuangan::query()
            ->with(['pembuat:id,name', 'disahkanOleh:id,name'])
            ->when($tahun > 0, fn ($q) => $q->where('tahun', $tahun))
            ->when($status !== '' && $status !== 'semua', fn ($q) => $q->where('status', $status))
            ->when($statusAudit !== '' && $statusAudit !== 'semua', fn ($q) => $q->where('status_audit', $statusAudit))
            ->orderByDesc('tahun')
            ->orderByDesc('bulan_akhir')
            ->orderByDesc('versi')
            ->orderByDesc('id')
            ->get()
            ->map(fn (LaporanKeuangan $l) => [
                'id' => $l->id,
                'uuid' => $l->uuid,
                'nomor' => $l->nomor,
                'judul' => $l->judul,
                'tahun' => $l->tahun,
                'jenis_periode' => $l->jenis_periode,
                'bulan_awal' => $l->bulan_awal,
                'bulan_akhir' => $l->bulan_akhir,
                'periode_label' => $l->periode_label,
                'status_audit' => $l->status_audit,
                'mode_kelompok' => $l->mode_kelompok,
                'status' => $l->status,
                'versi' => $l->versi,
                'dokumen_arsip_id' => $l->dokumen_arsip_id,
                'pembuat' => $l->pembuat?->name ?? '-',
                'disahkan_oleh' => $l->disahkanOleh?->name,
                'disahkan_at' => $l->disahkan_at?->timezone('Asia/Jakarta')->format('d/m/Y H:i'),
            ])
            ->values()
            ->all();

        $daftarTahun = LaporanKeuangan::query()
            ->distinct()
            ->orderByDesc('tahun')
            ->pluck('tahun')
            ->push((int) now()->timezone('Asia/Jakarta')->year)
            ->unique()
            ->values()
            ->all();

        return Inertia::render('pkp/keuangan/laporan/index', [
            'laporan_list' => $daftar,
            'daftar_tahun' => $daftarTahun,
            'filter' => [
                'tahun' => $tahun > 0 ? (string) $tahun : 'semua',
                'status' => $status ?: 'semua',
                'status_audit' => $statusAudit ?: 'semua',
            ],
            'hak_akses' => [
                'kelola' => $akses->bolehKelola($user),
                'setujui' => $akses->bolehSetujui($user),
            ],
            'narasi_default' => LaporanPsak109Service::narasiCalkDefault(),
        ]);
    }

    public function store(Request $request, SimpanLaporanKeuangan $aksi): RedirectResponse
    {
        $laporan = $aksi->jalankan([
            ...$request->all(),
            'berkas_audit' => $request->file('berkas_audit'),
        ]);

        $pesan = $request->filled('id')
            ? "Draft laporan {$laporan->nomor} berhasil diperbarui."
            : "Draft laporan {$laporan->nomor} berhasil dibuat.";

        return redirect()
            ->route('pkp.keuangan.laporan.show', $laporan->id)
            ->with('success', $pesan);
    }

    public function show(
        Request $request,
        LaporanKeuangan $laporan,
        AksesKeuanganService $akses,
        LaporanPsak109Service $service,
        BerkasPrivatService $berkasService,
    ): Response {
        $user = $request->user();
        $akses->pastikanBolehLihat($user);

        $laporan->load(['pembuat:id,name', 'disahkanOleh:id,name', 'indukVersi:id,nomor,versi', 'berkasAuditEksternal:id,uuid,nama_asli']);

        $modeDiminta = $request->string('mode_kelompok')->toString();
        $modeEfektif = in_array($modeDiminta, [LaporanKeuangan::MODE_LENGKAP_6, LaporanKeuangan::MODE_RINGKAS_PSAK_4], true)
            ? $modeDiminta
            : $laporan->mode_kelompok;

        $pakaiSnapshot = $laporan->snapshot_data !== null
            && in_array($laporan->status, [LaporanKeuangan::STATUS_DISAHKAN, LaporanKeuangan::STATUS_DIGANTIKAN], true)
            && $modeEfektif === $laporan->mode_kelompok;

        $dataPsak = $pakaiSnapshot
            ? $laporan->snapshot_data
            : $service->hitung(
                $laporan->tahun,
                $laporan->bulan_awal,
                $laporan->bulan_akhir,
                $modeEfektif,
                $laporan->narasi_calk ?? [],
            );

        return Inertia::render('pkp/keuangan/laporan/show', [
            'laporan' => [
                'id' => $laporan->id,
                'uuid' => $laporan->uuid,
                'nomor' => $laporan->nomor,
                'judul' => $laporan->judul,
                'tahun' => $laporan->tahun,
                'jenis_periode' => $laporan->jenis_periode,
                'bulan_awal' => $laporan->bulan_awal,
                'bulan_akhir' => $laporan->bulan_akhir,
                'periode_label' => $laporan->periode_label,
                'status_audit' => $laporan->status_audit,
                'mode_kelompok' => $laporan->mode_kelompok,
                'mode_tampil' => $modeEfektif,
                'status' => $laporan->status,
                'versi' => $laporan->versi,
                'induk_versi' => $laporan->indukVersi ? [
                    'id' => $laporan->indukVersi->id,
                    'nomor' => $laporan->indukVersi->nomor,
                    'versi' => $laporan->indukVersi->versi,
                ] : null,
                'narasi_calk' => array_merge(LaporanPsak109Service::narasiCalkDefault(), $laporan->narasi_calk ?? []),
                'dokumen_arsip_id' => $laporan->dokumen_arsip_id,
                'url_opini_audit' => $laporan->berkasAuditEksternal
                    ? $berkasService->urlBertandaTangan($laporan->berkasAuditEksternal, 30, 'lihat')
                    : null,
                'nama_opini_audit' => $laporan->berkasAuditEksternal?->nama_asli,
                'pembuat' => $laporan->pembuat?->name ?? '-',
                'disahkan_oleh' => $laporan->disahkanOleh?->name,
                'disahkan_at' => $laporan->disahkan_at?->timezone('Asia/Jakarta')->format('d/m/Y H:i').($laporan->disahkan_at ? ' WIB' : ''),
                'catatan_pengesahan' => $laporan->catatan_pengesahan,
            ],
            'data_psak' => $dataPsak,
            'hak_akses' => [
                'kelola' => $akses->bolehKelola($user),
                'setujui' => $akses->bolehSetujui($user, $laporan->created_by),
                'ada_draft_di_periode' => (bool) (Jurnal::query()
                    ->where('status', Jurnal::STATUS_DRAFT)
                    ->whereDate('tanggal', '>=', $dataPsak['meta']['tanggal_awal'])
                    ->whereDate('tanggal', '<=', $dataPsak['meta']['tanggal_akhir'])
                    ->exists()),
            ],
        ]);
    }

    public function sahkan(Request $request, LaporanKeuangan $laporan, SahkanLaporanKeuangan $aksi): RedirectResponse
    {
        $aksi->jalankan([
            'id' => $laporan->id,
            'catatan_pengesahan' => $request->input('catatan_pengesahan'),
        ]);

        return redirect()
            ->route('pkp.keuangan.laporan.show', $laporan->id)
            ->with('success', "Laporan {$laporan->nomor} disahkan dan diterbitkan otomatis ke Arsip Dokumen PKP.");
    }

    public function revisi(Request $request, LaporanKeuangan $laporan, BuatRevisiLaporanKeuangan $aksi): RedirectResponse
    {
        $baru = $aksi->jalankan([
            'id' => $laporan->id,
            'alasan' => $request->input('alasan'),
        ]);

        return redirect()
            ->route('pkp.keuangan.laporan.show', $baru->id)
            ->with('success', "Revisi versi {$baru->versi} ({$baru->nomor}) berhasil dibuat.");
    }

    public function arsipkan(Request $request, LaporanKeuangan $laporan, ArsipkanLaporanKeuangan $aksi): RedirectResponse
    {
        $aksi->jalankan([
            'id' => $laporan->id,
            'alasan' => $request->input('alasan'),
        ]);

        return redirect()
            ->route('pkp.keuangan.laporan.index')
            ->with('success', "Laporan {$laporan->nomor} telah dipindahkan ke status arsip.");
    }

    public function eksporPdf(
        Request $request,
        LaporanKeuangan $laporan,
        AksesKeuanganService $akses,
        LaporanPsak109Service $service,
        DokumenPdfService $pdf,
    ): HttpResponse {
        $akses->pastikanBolehLihat($request->user());

        $laporan->load(['pembuat:id,name', 'disahkanOleh:id,name', 'berkasPdf']);

        if (
            in_array($laporan->status, [LaporanKeuangan::STATUS_DISAHKAN, LaporanKeuangan::STATUS_DIGANTIKAN], true)
            && $laporan->berkasPdf
            && Storage::disk($laporan->berkasPdf->disk)->exists($laporan->berkasPdf->path)
        ) {
            $konten = Storage::disk($laporan->berkasPdf->disk)->get($laporan->berkasPdf->path);
            $disposisi = $request->boolean('pratinjau') ? 'inline' : 'attachment';

            return response($konten, 200, [
                'Content-Type' => 'application/pdf',
                'Content-Disposition' => "{$disposisi}; filename=\"{$laporan->berkasPdf->nama_asli}\"",
            ]);
        }

        $data = $laporan->snapshot_data ?? $service->hitung(
            $laporan->tahun,
            $laporan->bulan_awal,
            $laporan->bulan_akhir,
            $laporan->mode_kelompok,
            $laporan->narasi_calk ?? [],
        );

        $opsi = [
            'kertas' => 'a4',
            'orientasi' => 'portrait',
            'draft' => $laporan->status === LaporanKeuangan::STATUS_DRAFT,
            'qr_payload' => route('publik.verifikasi-laporan-keuangan', $laporan->uuid),
            'qr_label' => 'Pindai QR untuk verifikasi laporan keuangan',
        ];
        $namaBerkas = 'laporan-keuangan-'.str_replace(['/', ' '], '-', $laporan->nomor).'.pdf';

        if ($request->boolean('pratinjau')) {
            return $pdf->stream('pdf.laporan-keuangan-psak109', $namaBerkas, [
                'judul' => $laporan->judul,
                'judul_dokumen' => 'LAPORAN KEUANGAN PSAK 109 (409)',
                'laporan' => $laporan,
                'data' => $data,
            ], $opsi);
        }

        return $pdf->unduh('pdf.laporan-keuangan-psak109', $namaBerkas, [
            'judul' => $laporan->judul,
            'judul_dokumen' => 'LAPORAN KEUANGAN PSAK 109 (409)',
            'laporan' => $laporan,
            'data' => $data,
        ], $opsi);
    }

    public function eksporExcel(
        Request $request,
        LaporanKeuangan $laporan,
        AksesKeuanganService $akses,
        LaporanPsak109Service $service,
    ): HttpResponse {
        $akses->pastikanBolehLihat($request->user());

        $modeDiminta = $request->string('mode_kelompok')->toString();
        $modeEfektif = in_array($modeDiminta, [LaporanKeuangan::MODE_LENGKAP_6, LaporanKeuangan::MODE_RINGKAS_PSAK_4], true)
            ? $modeDiminta
            : $laporan->mode_kelompok;

        $pakaiSnapshot = $laporan->snapshot_data !== null
            && in_array($laporan->status, [LaporanKeuangan::STATUS_DISAHKAN, LaporanKeuangan::STATUS_DIGANTIKAN], true)
            && $modeEfektif === $laporan->mode_kelompok;

        $data = $pakaiSnapshot
            ? $laporan->snapshot_data
            : $service->hitung(
                $laporan->tahun,
                $laporan->bulan_awal,
                $laporan->bulan_akhir,
                $modeEfektif,
                $laporan->narasi_calk ?? [],
            );

        $namaBerkas = 'laporan-psak109-'.str_replace(['/', ' '], '-', $laporan->nomor).'.xlsx';

        return Excel::download(new LaporanKeuanganPsak109Export($laporan, $data), $namaBerkas);
    }
}
