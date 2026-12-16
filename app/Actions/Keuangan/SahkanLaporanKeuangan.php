<?php

namespace App\Actions\Keuangan;

use App\Actions\Action;
use App\Models\Bidang;
use App\Models\Concerns\MencatatAudit;
use App\Models\DokumenArsip;
use App\Models\Jurnal;
use App\Models\KategoriDokumen;
use App\Models\LaporanKeuangan;
use App\Services\BerkasPrivatService;
use App\Services\Keuangan\AksesKeuanganService;
use App\Services\Keuangan\LaporanPsak109Service;
use App\Services\Pdf\DokumenPdfService;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class SahkanLaporanKeuangan extends Action
{
    use MencatatAudit;

    public function __construct(
        private readonly AksesKeuanganService $akses,
        private readonly LaporanPsak109Service $service,
        private readonly DokumenPdfService $pdfService,
        private readonly BerkasPrivatService $berkasService,
    ) {}

    public function jalankan(array $data): LaporanKeuangan
    {
        $user = Auth::user();
        $tervalidasi = validator($data, [
            'id' => ['required', 'integer', 'exists:laporan_keuangan,id'],
            'catatan_pengesahan' => ['nullable', 'string', 'max:2000'],
        ])->validate();

        return DB::transaction(function () use ($tervalidasi, $user): LaporanKeuangan {
            $laporan = LaporanKeuangan::with(['pembuat', 'indukVersi'])->lockForUpdate()->findOrFail((int) $tervalidasi['id']);

            $this->akses->pastikanBolehSetujui($user, $laporan->created_by);

            if ($laporan->status !== LaporanKeuangan::STATUS_DRAFT) {
                throw ValidationException::withMessages([
                    'status' => "Laporan keuangan berstatus {$laporan->status} dan tidak dapat disahkan.",
                ]);
            }

            $tanggalAwal = Carbon::create($laporan->tahun, $laporan->bulan_awal, 1)->startOfMonth()->toDateString();
            $tanggalAkhir = Carbon::create($laporan->tahun, $laporan->bulan_akhir, 1)->endOfMonth()->toDateString();

            // KEU-BR-07: Tolak pengesahan jika masih terdapat jurnal berstatus draft pada periode laporan
            $jumlahDraft = (int) Jurnal::query()
                ->where('status', Jurnal::STATUS_DRAFT)
                ->whereDate('tanggal', '>=', $tanggalAwal)
                ->whereDate('tanggal', '<=', $tanggalAkhir)
                ->count();

            if ($jumlahDraft > 0) {
                throw ValidationException::withMessages([
                    'jurnal' => "KEU-BR-07: Masih terdapat {$jumlahDraft} jurnal berstatus draft pada rentang periode {$laporan->periode_label}. Posting atau batalkan semua draft sebelum pengesahan.",
                ]);
            }

            $snapshot = $this->service->hitung(
                $laporan->tahun,
                $laporan->bulan_awal,
                $laporan->bulan_akhir,
                $laporan->mode_kelompok,
                $laporan->narasi_calk ?? [],
            );

            $gagalVal = collect($snapshot['validasi'] ?? [])->firstWhere('lulus', false);
            if ($gagalVal !== null) {
                throw ValidationException::withMessages([
                    'validasi' => "{$gagalVal['id']}: Pemeriksaan keseimbangan laporan gagal ({$gagalVal['judul']}). Periksa kembali jurnal periode terkait.",
                ]);
            }

            $lama = ['status' => $laporan->status];
            $waktuSah = now();

            $laporan->disahkan_oleh = $user->id;
            $laporan->disahkan_at = $waktuSah;
            $laporan->status = LaporanKeuangan::STATUS_DISAHKAN;
            $laporan->catatan_pengesahan = ! empty($tervalidasi['catatan_pengesahan'])
                ? trim((string) $tervalidasi['catatan_pengesahan'])
                : null;
            $laporan->snapshot_data = $snapshot;
            $laporan->setRelation('disahkanOleh', $user);

            $pdfBinary = $this->pdfService->buat('pdf.laporan-keuangan-psak109', [
                'judul' => $laporan->judul,
                'judul_dokumen' => 'LAPORAN KEUANGAN PSAK 109 (409)',
                'laporan' => $laporan,
                'data' => $snapshot,
            ], [
                'kertas' => 'a4',
                'orientasi' => 'portrait',
                'draft' => false,
                'qr_payload' => route('publik.verifikasi-laporan-keuangan', $laporan->uuid),
                'qr_label' => 'Pindai QR untuk verifikasi pengesahan laporan keuangan',
            ])->output();

            $namaBerkasPdf = "laporan-keuangan-{$laporan->tahun}-v{$laporan->versi}-".str_replace(['/', ' '], '-', $laporan->nomor).'.pdf';
            $berkasPdf = $this->berkasService->simpanDariKonten($pdfBinary, $namaBerkasPdf, 'application/pdf', 'laporan-keuangan', [
                'entitas_tipe' => 'laporan_keuangan',
                'entitas_id' => $laporan->id,
                'bidang_kode' => 'pkp',
                'izinkan_publik_bertanda_tangan' => false,
            ]);

            $kodeKategori = $laporan->status_audit === LaporanKeuangan::AUDIT_AUDITED
                ? 'LAP_KEU_AUDITED'
                : 'LAP_KEU_UNAUDITED';
            $kategori = KategoriDokumen::firstOrCreate(
                ['kode' => $kodeKategori],
                [
                    'nama' => $kodeKategori === 'LAP_KEU_AUDITED' ? 'Laporan Keuangan Audited' : 'Laporan Keuangan Unaudited',
                    'kelompok' => KategoriDokumen::KELOMPOK_LAPORAN_KEUANGAN,
                    'urutan' => $kodeKategori === 'LAP_KEU_AUDITED' ? 4 : 5,
                    'aktif' => true,
                ],
            );
            $bidangPkpId = Bidang::where('kode', 'pkp')->value('id');
            $indukArsipId = $laporan->indukVersi?->dokumen_arsip_id;

            $dokumenArsip = DokumenArsip::create([
                'kategori_dokumen_id' => $kategori->id,
                'bidang_id' => $bidangPkpId,
                'tahun' => $laporan->tahun,
                'nomor' => $laporan->nomor,
                'judul' => "{$laporan->judul} ({$laporan->periode_label})",
                'versi' => $laporan->versi,
                'induk_versi_id' => $indukArsipId,
                'tanggal_pengesahan' => $waktuSah->toDateString(),
                'ringkasan' => "Terbit otomatis dari pengesahan Laporan Keuangan PSAK 109/409 status {$laporan->status_audit}.",
                'berkas_privat_id' => $berkasPdf->id,
                'status' => DokumenArsip::STATUS_DISAHKAN,
                'diunggah_oleh' => $laporan->created_by ?? $user->id,
                'disahkan_oleh' => $user->id,
                'disahkan_at' => $waktuSah,
            ]);

            $laporan->berkas_pdf_id = $berkasPdf->id;
            $laporan->dokumen_arsip_id = $dokumenArsip->id;
            $laporan->save();

            if ($laporan->indukVersi && $laporan->indukVersi->status === LaporanKeuangan::STATUS_DISAHKAN) {
                $laporan->indukVersi->update(['status' => LaporanKeuangan::STATUS_DIGANTIKAN]);
            }

            $this->catatAudit('sahkan_laporan_keuangan', LaporanKeuangan::class, $laporan->id, $lama, [
                'status' => LaporanKeuangan::STATUS_DISAHKAN,
                'dokumen_arsip_id' => $dokumenArsip->id,
                'berkas_pdf_id' => $berkasPdf->id,
                'disahkan_oleh' => $user->id,
            ], $laporan->catatan_pengesahan);

            return $laporan->fresh(['indukVersi', 'dokumenArsip', 'berkasPdf', 'berkasAuditEksternal', 'disahkanOleh', 'pembuat']);
        });
    }
}
