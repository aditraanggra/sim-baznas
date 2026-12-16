<?php

namespace App\Actions\Perencanaan;

use App\Models\Bidang;
use App\Models\DokumenArsip;
use App\Models\KategoriDokumen;
use App\Models\LaporanKinerja;
use App\Services\BerkasPrivatService;
use App\Services\MakerChecker;
use App\Services\Pdf\DokumenPdfService;
use App\Services\PenomoranService;
use App\Services\Perencanaan\LaporanKinerjaService;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class SahkanLaporanKinerja extends PerencanaanAction
{
    public function __construct(
        private readonly MakerChecker $makerChecker,
        private readonly LaporanKinerjaService $kinerjaService,
        private readonly PenomoranService $penomoran,
        private readonly DokumenPdfService $pdfService,
        private readonly BerkasPrivatService $berkasService,
    ) {}

    public function jalankan(array $data): LaporanKinerja
    {
        $this->pastikanAksi('approve', 'Anda tidak memiliki izin untuk mengesahkan Laporan Kinerja.');

        $tervalidasi = validator($data, [
            'id' => ['required', 'integer', 'exists:laporan_kinerja,id'],
            'tanggal_pengesahan' => ['nullable', 'date'],
            'catatan_pengesahan' => ['nullable', 'string', 'max:2000'],
        ])->validate();

        return DB::transaction(function () use ($tervalidasi): LaporanKinerja {
            $laporan = LaporanKinerja::lockForUpdate()->findOrFail((int) $tervalidasi['id']);

            if ($laporan->status !== LaporanKinerja::STATUS_DRAFT) {
                throw ValidationException::withMessages([
                    'status' => 'Hanya Laporan Kinerja berstatus Draf yang dapat disahkan.',
                ]);
            }

            $this->makerChecker->pastikanBerhakMenyetujui('pkp', $laporan, Auth::user(), 'Laporan Kinerja');

            $nilaiLama = $laporan->only(['nomor', 'status', 'tanggal_pengesahan', 'disahkan_oleh', 'disahkan_at', 'dokumen_arsip_id']);

            $snapshot = $this->kinerjaService->hitungData($laporan->jenis, $laporan->tahun_mulai, $laporan->tahun_selesai);
            $nomor = $this->penomoran->berikutnyaTersedia(
                'laporan_kinerja',
                fn (string $kandidat) => LaporanKinerja::where('nomor', $kandidat)->exists(),
                now(),
                ['tahun' => $laporan->tahun_selesai],
            );

            $tanggalPengesahan = ! empty($tervalidasi['tanggal_pengesahan'])
                ? Carbon::parse($tervalidasi['tanggal_pengesahan'])->toDateString()
                : now('Asia/Jakarta')->toDateString();

            $laporan->update([
                'nomor' => $nomor,
                'status' => LaporanKinerja::STATUS_DISAHKAN,
                'snapshot_data' => $snapshot,
                'tanggal_pengesahan' => $tanggalPengesahan,
                'catatan_pengesahan' => $tervalidasi['catatan_pengesahan'] ?? null,
                'disahkan_oleh' => Auth::id(),
                'disahkan_at' => now(),
            ]);

            $indukArsipId = null;
            if ($laporan->induk_versi_id !== null) {
                $keluargaId = $laporan->induk_versi_id;
                $versiSebelumnya = LaporanKinerja::query()
                    ->where(function ($q) use ($keluargaId): void {
                        $q->where('id', $keluargaId)
                            ->orWhere('induk_versi_id', $keluargaId);
                    })
                    ->where('id', '!=', $laporan->id)
                    ->where('status', LaporanKinerja::STATUS_DISAHKAN)
                    ->orderByDesc('versi')
                    ->lockForUpdate()
                    ->get();

                foreach ($versiSebelumnya as $lama) {
                    $lamaState = $lama->only(['status']);
                    $lama->update(['status' => LaporanKinerja::STATUS_DIGANTIKAN]);
                    $this->catatAudit(
                        'gantikan',
                        LaporanKinerja::class,
                        $lama->id,
                        $lamaState,
                        ['status' => LaporanKinerja::STATUS_DIGANTIKAN, 'digantikan_oleh_id' => $laporan->id],
                    );

                    if ($lama->dokumen_arsip_id !== null) {
                        $indukArsipId ??= $lama->dokumen_arsip_id;
                        $arsipLama = DokumenArsip::lockForUpdate()->find($lama->dokumen_arsip_id);
                        if ($arsipLama && $arsipLama->status === DokumenArsip::STATUS_DISAHKAN) {
                            $arsipState = $arsipLama->only(['status', 'dicabut_oleh', 'dicabut_at', 'alasan_cabut']);
                            $alasanCabut = "Digantikan oleh {$laporan->judul} versi {$laporan->versi} ({$nomor})";
                            $arsipLama->update([
                                'status' => DokumenArsip::STATUS_DICABUT,
                                'dicabut_oleh' => Auth::id(),
                                'dicabut_at' => now(),
                                'alasan_cabut' => $alasanCabut,
                            ]);
                            $this->catatAudit(
                                'cabut',
                                DokumenArsip::class,
                                $arsipLama->id,
                                $arsipState,
                                $arsipLama->fresh()->only(['status', 'dicabut_oleh', 'dicabut_at', 'alasan_cabut']),
                                $alasanCabut,
                            );
                        }
                    }
                }
            }

            $laporan->loadMissing(['pembuat:id,name', 'pengesah:id,name']);
            $ketuaNama = (string) config('sisfozis.pejabat_disposisi.ketua_nama', 'Ketua BAZNAS Kabupaten Cianjur');

            $pdfBytes = $this->pdfService->buat('pdf.laporan-kinerja', [
                'judul' => $laporan->judul,
                'nomor' => $laporan->nomor,
                'laporan' => $laporan,
                'data_kinerja' => $snapshot,
                'tanggal_cetak' => Carbon::parse($tanggalPengesahan)->translatedFormat('d F Y'),
                'penandatangan' => [
                    [
                        'jabatan' => 'Penyusun / Bagian Perencanaan, Keuangan & Pelaporan',
                        'nama' => $laporan->pembuat?->name ?? 'Staf Perencanaan',
                    ],
                    [
                        'jabatan' => 'Mengesahkan, Ketua BAZNAS Kab. Cianjur',
                        'nama' => $ketuaNama,
                    ],
                ],
            ], [
                'kertas' => 'a4',
                'orientasi' => 'portrait',
                'draft' => false,
                'qr_payload' => route('publik.verifikasi-kinerja', ['uuid' => $laporan->uuid]),
                'qr_label' => 'Pindai QR untuk memverifikasi keaslian Laporan Kinerja BAZNAS Kabupaten Cianjur',
            ])->output();

            $namaBerkas = str_replace(['/', ' '], ['-', '_'], $nomor)."-v{$laporan->versi}.pdf";
            $berkas = $this->berkasService->simpanDariKonten($pdfBytes, $namaBerkas, 'application/pdf', 'arsip-pkp', [
                'entitas_tipe' => DokumenArsip::class,
                'bidang_kode' => 'pkp',
            ]);

            $kategori = KategoriDokumen::firstOrCreate(
                ['kode' => 'LAP_KINERJA'],
                [
                    'nama' => 'Laporan Kinerja',
                    'kelompok' => KategoriDokumen::KELOMPOK_LAPORAN_KINERJA,
                    'urutan' => 3,
                    'aktif' => true,
                ],
            );
            $bidangPkpId = Bidang::where('kode', 'pkp')->value('id');

            $dokumenArsip = DokumenArsip::create([
                'kategori_dokumen_id' => $kategori->id,
                'bidang_id' => $bidangPkpId,
                'tahun' => $laporan->tahun_selesai,
                'nomor' => $laporan->nomor,
                'judul' => $laporan->judul,
                'versi' => $laporan->versi,
                'induk_versi_id' => $indukArsipId,
                'tanggal_pengesahan' => $tanggalPengesahan,
                'ringkasan' => $laporan->ringkasan_eksekutif ?: "Laporan Kinerja {$laporan->jenisLabel()} {$laporan->periodeLabel()}",
                'berkas_privat_id' => $berkas->id,
                'status' => DokumenArsip::STATUS_DISAHKAN,
                'diunggah_oleh' => $laporan->dibuat_oleh,
                'disahkan_oleh' => Auth::id(),
                'disahkan_at' => now(),
            ]);

            $berkas->update(['entitas_id' => $dokumenArsip->id]);
            $laporan->update(['dokumen_arsip_id' => $dokumenArsip->id]);

            $this->catatAudit(
                'sahkan',
                LaporanKinerja::class,
                $laporan->id,
                $nilaiLama,
                $laporan->fresh()->only(['nomor', 'status', 'tanggal_pengesahan', 'disahkan_oleh', 'disahkan_at', 'dokumen_arsip_id']),
            );

            $this->catatAudit(
                'buat_otomatis',
                DokumenArsip::class,
                $dokumenArsip->id,
                null,
                $dokumenArsip->only(['uuid', 'nomor', 'judul', 'versi', 'tahun', 'status']),
                'Penerbitan otomatis dari pengesahan Laporan Kinerja',
            );

            return $laporan->fresh();
        });
    }
}
