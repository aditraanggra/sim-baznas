<?php

namespace App\Services\Distribusi;

use App\Models\Concerns\MencatatAudit;
use App\Models\Disposisi;
use App\Models\PengeluaranKas;
use App\Models\Permohonan;
use App\Models\PermohonanStatusLog;
use App\Models\PermohonanTambahanDana;
use App\Models\User;
use App\Services\NotifikasiService;
use App\Services\PenomoranService;
use Illuminate\Validation\ValidationException;

class TransisiDanaKeuanganService
{
    use MencatatAudit;

    public function __construct(
        private readonly PenomoranService $penomoran,
        private readonly NotifikasiService $notifikasi,
    ) {}

    public function tandaiDanaTersediaDariPengeluaran(
        Permohonan $permohonan,
        PengeluaranKas $pengeluaran,
        User $user,
    ): Permohonan {
        $locked = Permohonan::lockForUpdate()->findOrFail($permohonan->id);

        if ($locked->status_kode !== 'proses_staf') {
            throw ValidationException::withMessages([
                'permohonan_id' => "Permohonan {$locked->nomor} tidak berada pada Tahap 6 (Proses Staff & Keuangan), status saat ini: {$locked->status_kode}.",
            ]);
        }

        $lama = $locked->only([
            'status_kode',
            'status_publik',
            'langkah_sekarang',
            'kesiapan_keuangan',
            'keuangan_diproses_oleh',
            'keuangan_siap_at',
        ]);

        Disposisi::query()
            ->where('permohonan_id', $locked->id)
            ->where('status', 'aktif')
            ->update([
                'status' => 'selesai',
                'catatan' => "Dana bantuan diserahkan melalui Pengeluaran Kas {$pengeluaran->nomor} kepada {$pengeluaran->penerima}.",
                'waktu_tindak_lanjut' => now(),
            ]);

        $locked->forceFill([
            'status_kode' => 'dana_tersedia',
            'status_publik' => Permohonan::statusPublikUntuk('dana_tersedia'),
            'langkah_sekarang' => 7,
            'kesiapan_keuangan' => 'siap',
            'keuangan_diproses_oleh' => $user->id,
            'keuangan_siap_at' => now(),
        ])->save();

        $nominalFormatted = number_format((int) $pengeluaran->jumlah, 0, ',', '.');

        Disposisi::create([
            'nomor' => $this->penomoran->berikutnya('disposisi', now()),
            'permohonan_id' => $locked->id,
            'langkah' => 7,
            'status_dari' => 'proses_staf',
            'status_ke' => 'dana_tersedia',
            'dari_user_id' => $user->id,
            'ke_peran' => 'pelayanan_mustahik',
            'status' => 'aktif',
            'nominal_usulan' => (int) $pengeluaran->jumlah,
            'instruksi' => "Dana bantuan sebesar Rp {$nominalFormatted} telah diserahkan Bagian Keuangan (No. {$pengeluaran->nomor}). Silakan proses realisasi bantuan ke penerima manfaat.",
            'created_by' => $user->id,
        ]);

        PermohonanStatusLog::create([
            'permohonan_id' => $locked->id,
            'status_kode' => 'dana_tersedia',
            'status_publik' => 'disetujui',
            'judul_publik' => 'Dana Tersedia untuk Pencairan',
            'keterangan_internal' => "Bagian Keuangan memfinalkan Pengeluaran Kas {$pengeluaran->nomor} sebesar Rp {$nominalFormatted} kepada {$pengeluaran->penerima}. Permohonan otomatis masuk Tahap 7 (Realisasi Bantuan).",
            'keterangan_publik' => 'Dana bantuan sudah disiapkan oleh Bagian Keuangan dan siap diserahkan kepada penerima manfaat.',
            'user_id' => $user->id,
            'waktu' => now(),
        ]);

        $this->catatAudit(
            'dana_tersedia_keuangan',
            Permohonan::class,
            $locked->id,
            $lama,
            [
                ...$locked->only(['status_kode', 'langkah_sekarang', 'kesiapan_keuangan', 'keuangan_diproses_oleh']),
                'pengeluaran_kas_id' => $pengeluaran->id,
                'pengeluaran_kas_nomor' => $pengeluaran->nomor,
            ],
        );

        $this->notifikasi->kirimKePeran(
            ['pelayanan_mustahik'],
            'dana_tersedia',
            "Dana Tersedia {$locked->nomor}",
            "Dana Rp {$nominalFormatted} ({$pengeluaran->nomor}) sudah tersedia. Silakan proses realisasi bantuan.",
            "/distribusi/permohonan/{$locked->id}",
            Permohonan::class,
            $locked->id,
            $user->id,
        );

        $this->kirimNotifikasiStafPendisPendag(
            $locked,
            'dana_tersedia',
            "Dana Diserahkan {$locked->nomor}",
            "Pengeluaran Kas {$pengeluaran->nomor} (Rp {$nominalFormatted}) telah difinalkan Keuangan dan berpindah ke Realisasi Bantuan.",
            $user->id,
        );

        return $locked->fresh(['disposisi', 'statusLog']);
    }

    public function kembalikanKeProsesStafDariPembatalan(
        Permohonan $permohonan,
        PengeluaranKas $pengeluaran,
        User $user,
        string $alasan,
    ): Permohonan {
        $locked = Permohonan::lockForUpdate()->findOrFail($permohonan->id);

        if ($locked->status_kode !== 'dana_tersedia') {
            return $locked;
        }

        $lama = $locked->only([
            'status_kode',
            'status_publik',
            'langkah_sekarang',
            'kesiapan_keuangan',
            'keuangan_diproses_oleh',
            'keuangan_siap_at',
        ]);

        Disposisi::query()
            ->where('permohonan_id', $locked->id)
            ->where('status', 'aktif')
            ->update([
                'status' => 'dikembalikan',
                'catatan' => "Pengeluaran Kas {$pengeluaran->nomor} dibatalkan: {$alasan}",
                'waktu_tindak_lanjut' => now(),
            ]);

        $locked->forceFill([
            'status_kode' => 'proses_staf',
            'status_publik' => Permohonan::statusPublikUntuk('proses_staf'),
            'langkah_sekarang' => 6,
            'kesiapan_keuangan' => 'diminta',
            'keuangan_diproses_oleh' => null,
            'keuangan_siap_at' => null,
        ])->save();

        $roleStaf = $locked->sub_bidang === 'pendayagunaan' ? 'staf_pendayagunaan' : 'staf_pendistribusian';

        Disposisi::create([
            'nomor' => $this->penomoran->berikutnya('disposisi', now()),
            'permohonan_id' => $locked->id,
            'langkah' => 6,
            'status_dari' => 'dana_tersedia',
            'status_ke' => 'proses_staf',
            'dari_user_id' => $user->id,
            'ke_user_id' => $locked->petugas_lapangan_id,
            'ke_peran' => $roleStaf,
            'status' => 'aktif',
            'nominal_usulan' => $locked->nominal_disetujui,
            'instruksi' => "Pengeluaran Kas {$pengeluaran->nomor} dibatalkan oleh Keuangan ({$alasan}). Menunggu penerbitan ulang Pengeluaran Kas.",
            'created_by' => $user->id,
        ]);

        PermohonanStatusLog::create([
            'permohonan_id' => $locked->id,
            'status_kode' => 'proses_staf',
            'status_publik' => Permohonan::statusPublikUntuk('proses_staf'),
            'judul_publik' => Permohonan::judulPublikUntuk(Permohonan::statusPublikUntuk('proses_staf')),
            'keterangan_internal' => "Pengeluaran Kas {$pengeluaran->nomor} dibatalkan ({$alasan}). Permohonan otomatis dikembalikan ke Tahap 6 (Proses Staff & Keuangan).",
            'keterangan_publik' => 'Penyiapan pencairan dana sedang ditinjau ulang oleh Bagian Keuangan.',
            'user_id' => $user->id,
            'waktu' => now(),
        ]);

        $this->catatAudit(
            'batal_pengeluaran_tahap_6',
            Permohonan::class,
            $locked->id,
            $lama,
            [
                ...$locked->only(['status_kode', 'langkah_sekarang', 'kesiapan_keuangan']),
                'pengeluaran_kas_id' => $pengeluaran->id,
                'pengeluaran_kas_nomor' => $pengeluaran->nomor,
            ],
            $alasan,
        );

        $this->notifikasi->kirimKePeran(
            ['pelayanan_mustahik'],
            'pembatalan_dana_tersedia',
            "Pencairan {$locked->nomor} Ditunda",
            "Pengeluaran Kas {$pengeluaran->nomor} dibatalkan ({$alasan}). Permohonan kembali ke Tahap 6.",
            "/distribusi/permohonan/{$locked->id}",
            Permohonan::class,
            $locked->id,
            $user->id,
        );

        $this->kirimNotifikasiStafPendisPendag(
            $locked,
            'pembatalan_dana_tersedia',
            "Pengeluaran Kas {$locked->nomor} Dibatalkan",
            "Pengeluaran Kas {$pengeluaran->nomor} dibatalkan ({$alasan}). Permohonan kembali ke Tahap 6.",
            $user->id,
        );

        return $locked->fresh(['disposisi', 'statusLog']);
    }

    public function tandaiTambahanDanaCairDariPengeluaran(
        PermohonanTambahanDana $tambahan,
        PengeluaranKas $pengeluaran,
        User $user,
    ): PermohonanTambahanDana {
        $lockedTambahan = PermohonanTambahanDana::lockForUpdate()->findOrFail($tambahan->id);
        $lockedPermohonan = Permohonan::lockForUpdate()->findOrFail($lockedTambahan->permohonan_id);

        if ($lockedPermohonan->status_kode !== 'dana_tersedia') {
            throw ValidationException::withMessages([
                'permohonan_id' => "Permohonan {$lockedPermohonan->nomor} tidak berada pada Tahap 7 (Dana Tersedia).",
            ]);
        }

        if ($lockedTambahan->status !== PermohonanTambahanDana::STATUS_MENUNGGU_KEUANGAN) {
            throw ValidationException::withMessages([
                'permohonan_tambahan_dana_id' => "Pengajuan tambahan dana Adendum ke-{$lockedTambahan->urutan} tidak berstatus menunggu penyerahan Keuangan.",
            ]);
        }

        $lama = $lockedTambahan->only(['status', 'dicairkan_at']);

        $lockedTambahan->forceFill([
            'status' => PermohonanTambahanDana::STATUS_DICAIRKAN,
            'dicairkan_at' => now(),
        ])->save();

        $totalDanaDiserahkan = $lockedPermohonan->totalDanaDiserahkanKeuangan();

        Disposisi::query()
            ->where('permohonan_id', $lockedPermohonan->id)
            ->where('status', 'aktif')
            ->where('langkah', 7)
            ->update([
                'nominal_usulan' => $totalDanaDiserahkan,
            ]);

        $nominalTambahanFormatted = number_format((int) $pengeluaran->jumlah, 0, ',', '.');
        $totalFormatted = number_format($totalDanaDiserahkan, 0, ',', '.');

        PermohonanStatusLog::create([
            'permohonan_id' => $lockedPermohonan->id,
            'status_kode' => 'dana_tersedia',
            'status_publik' => Permohonan::statusPublikUntuk('dana_tersedia'),
            'judul_publik' => 'Dana Tambahan Tersedia untuk Pencairan',
            'keterangan_internal' => "Bagian Keuangan memfinalkan Pengeluaran Kas Tambahan {$pengeluaran->nomor} (Adendum ke-{$lockedTambahan->urutan}) sebesar Rp {$nominalTambahanFormatted} kepada {$pengeluaran->penerima}. Total dana siap realisasi kini Rp {$totalFormatted}.",
            'keterangan_publik' => 'Dana tambahan bantuan telah disiapkan oleh Bagian Keuangan dan siap disalurkan.',
            'user_id' => $user->id,
            'waktu' => now(),
        ]);

        $this->catatAudit(
            'tambahan_dana_cair',
            PermohonanTambahanDana::class,
            $lockedTambahan->id,
            $lama,
            [
                'status' => PermohonanTambahanDana::STATUS_DICAIRKAN,
                'pengeluaran_kas_id' => $pengeluaran->id,
                'pengeluaran_kas_nomor' => $pengeluaran->nomor,
                'total_dana_diserahkan' => $totalDanaDiserahkan,
            ],
        );

        $this->notifikasi->kirimKePeran(
            ['pelayanan_mustahik'],
            'dana_tersedia',
            "Dana Tambahan Tersedia {$lockedPermohonan->nomor}",
            "Tambahan dana Rp {$nominalTambahanFormatted} ({$pengeluaran->nomor}) telah diserahkan Keuangan. Total plafon realisasi kini Rp {$totalFormatted}.",
            "/distribusi/permohonan/{$lockedPermohonan->id}",
            Permohonan::class,
            $lockedPermohonan->id,
            $user->id,
        );

        $this->kirimNotifikasiStafPendisPendag(
            $lockedPermohonan,
            'dana_tersedia',
            "Dana Tambahan Diserahkan {$lockedPermohonan->nomor}",
            "Pengeluaran Kas Tambahan {$pengeluaran->nomor} (Rp {$nominalTambahanFormatted}) telah difinalkan Keuangan. Total plafon realisasi Rp {$totalFormatted}.",
            $user->id,
        );

        return $lockedTambahan->fresh(['permohonan']);
    }

    public function kembalikanTambahanDanaDariPembatalan(
        PermohonanTambahanDana $tambahan,
        PengeluaranKas $pengeluaran,
        User $user,
        string $alasan,
    ): PermohonanTambahanDana {
        $lockedTambahan = PermohonanTambahanDana::lockForUpdate()->findOrFail($tambahan->id);
        $lockedPermohonan = Permohonan::lockForUpdate()->findOrFail($lockedTambahan->permohonan_id);

        if ($lockedTambahan->status !== PermohonanTambahanDana::STATUS_DICAIRKAN) {
            return $lockedTambahan;
        }

        $lama = $lockedTambahan->only(['status', 'dicairkan_at']);

        $lockedTambahan->forceFill([
            'status' => PermohonanTambahanDana::STATUS_MENUNGGU_KEUANGAN,
            'dicairkan_at' => null,
        ])->save();

        $totalDanaDiserahkan = $lockedPermohonan->totalDanaDiserahkanKeuangan();

        Disposisi::query()
            ->where('permohonan_id', $lockedPermohonan->id)
            ->where('status', 'aktif')
            ->where('langkah', 7)
            ->update([
                'nominal_usulan' => $totalDanaDiserahkan,
            ]);

        PermohonanStatusLog::create([
            'permohonan_id' => $lockedPermohonan->id,
            'status_kode' => 'dana_tersedia',
            'status_publik' => Permohonan::statusPublikUntuk('dana_tersedia'),
            'judul_publik' => 'Pembatalan Penyerahan Dana Tambahan',
            'keterangan_internal' => "Pengeluaran Kas Tambahan {$pengeluaran->nomor} (Adendum ke-{$lockedTambahan->urutan}) dibatalkan oleh Keuangan ({$alasan}). Pengajuan tambahan dana kembali menunggu penyerahan ulang Keuangan.",
            'keterangan_publik' => null,
            'user_id' => $user->id,
            'waktu' => now(),
        ]);

        $this->catatAudit(
            'batal_kas_tambahan',
            PermohonanTambahanDana::class,
            $lockedTambahan->id,
            $lama,
            [
                'status' => PermohonanTambahanDana::STATUS_MENUNGGU_KEUANGAN,
                'pengeluaran_kas_id' => $pengeluaran->id,
                'pengeluaran_kas_nomor' => $pengeluaran->nomor,
            ],
            $alasan,
        );

        $this->notifikasi->kirimKePeran(
            ['pelayanan_mustahik'],
            'pembatalan_dana_tersedia',
            "Dana Tambahan {$lockedPermohonan->nomor} Dibatalkan",
            "Pengeluaran Kas Tambahan {$pengeluaran->nomor} dibatalkan ({$alasan}). Menunggu penerbitan ulang dari Keuangan.",
            "/distribusi/permohonan/{$lockedPermohonan->id}",
            Permohonan::class,
            $lockedPermohonan->id,
            $user->id,
        );

        $this->kirimNotifikasiStafPendisPendag(
            $lockedPermohonan,
            'pembatalan_dana_tersedia',
            "Dana Tambahan {$lockedPermohonan->nomor} Dibatalkan",
            "Pengeluaran Kas Tambahan {$pengeluaran->nomor} dibatalkan ({$alasan}).",
            $user->id,
        );

        return $lockedTambahan->fresh(['permohonan']);
    }

    private function kirimNotifikasiStafPendisPendag(
        Permohonan $permohonan,
        string $jenis,
        string $judul,
        string $pesan,
        int $kecualikanUserId,
    ): void {
        if ($permohonan->petugas_lapangan_id) {
            if ((int) $permohonan->petugas_lapangan_id !== $kecualikanUserId) {
                $this->notifikasi->kirimKeUser(
                    $permohonan->petugas_lapangan_id,
                    $jenis,
                    $judul,
                    $pesan,
                    "/distribusi/permohonan/{$permohonan->id}",
                    Permohonan::class,
                    $permohonan->id,
                );
            }

            return;
        }

        $roleStaf = $permohonan->sub_bidang === 'pendayagunaan' ? 'staf_pendayagunaan' : 'staf_pendistribusian';

        $this->notifikasi->kirimKePeran(
            [$roleStaf],
            $jenis,
            $judul,
            $pesan,
            "/distribusi/permohonan/{$permohonan->id}",
            Permohonan::class,
            $permohonan->id,
            $kecualikanUserId,
        );
    }
}
