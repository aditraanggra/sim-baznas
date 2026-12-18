<?php

namespace App\Actions\Distribusi;

use App\Actions\Action;
use App\Models\Concerns\MencatatAudit;
use App\Models\Disposisi;
use App\Models\Permohonan;
use App\Models\PermohonanStatusLog;
use App\Models\User;
use App\Services\NotifikasiService;
use App\Services\PenomoranService;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class RollbackPermohonan extends Action
{
    use MencatatAudit;

    public function __construct(
        private readonly PenomoranService $penomoran,
        private readonly NotifikasiService $notifikasi,
    ) {}

    public function jalankan(array $data): Permohonan
    {
        $tervalidasi = validator($data, [
            'permohonan_id' => ['required', 'integer', 'exists:permohonan,id'],
            'status_tujuan' => ['required', 'string', Rule::in([
                'revisi_pelayanan',
                'diajukan',
                'asesmen',
                'disposisi_waka',
                'acc_ketua',
                'proses_staf',
            ])],
            'alasan_rollback' => ['required', 'string', 'min:5', 'max:1000'],
        ], [
            'status_tujuan.required' => 'Tahap tujuan pengembalian wajib dipilih.',
            'alasan_rollback.required' => 'Alasan pengembalian tahap wajib diisi.',
            'alasan_rollback.min' => 'Alasan pengembalian tahap minimal 5 karakter.',
        ])->validate();

        $user = Auth::user();
        if (! $user instanceof User) {
            throw new AuthorizationException('Pengguna harus login terlebih dahulu.');
        }

        $alasan = trim((string) $tervalidasi['alasan_rollback']);

        return DB::transaction(function () use ($tervalidasi, $user, $alasan): Permohonan {
            $permohonan = Permohonan::lockForUpdate()->findOrFail($tervalidasi['permohonan_id']);

            if ($permohonan->adalahDicairkan()) {
                throw ValidationException::withMessages([
                    'status_kode' => 'Permohonan yang sudah dicairkan tidak dapat di-rollback.',
                ]);
            }

            $pengeluaranAktif = $permohonan->pengeluaranKasAktif()->first();
            if ($pengeluaranAktif !== null) {
                $refPengeluaran = $pengeluaranAktif->nomor ?: "Draf #{$pengeluaranAktif->id}";
                throw ValidationException::withMessages([
                    'status_kode' => "Permohonan ini memiliki Pengeluaran Kas aktif ({$refPengeluaran} · status {$pengeluaranAktif->status}). Batalkan transaksi tersebut di modul Keuangan terlebih dahulu sebelum mengembalikan tahap.",
                ]);
            }

            if ($permohonan->punyaTambahanDanaAktif()) {
                throw ValidationException::withMessages([
                    'status_kode' => 'Permohonan ini masih memiliki pengajuan Tambahan Dana aktif. Batalkan atau selesaikan terlebih dahulu sebelum mengembalikan tahap.',
                ]);
            }

            if (! $permohonan->bolehRollbackOleh($user)) {
                throw new AuthorizationException('Anda tidak berwenang mengembalikan tahap permohonan ini.');
            }

            $opsi = collect($permohonan->opsiRollback());
            $target = $opsi->firstWhere('status_kode', $tervalidasi['status_tujuan']);
            if (! $target) {
                throw ValidationException::withMessages([
                    'status_tujuan' => 'Tahap tujuan rollback tidak valid untuk status permohonan saat ini.',
                ]);
            }

            $statusLama = $permohonan->status_kode;
            $statusTujuan = (string) $target['status_kode'];
            $langkahTujuan = (int) $target['langkah'];
            $labelLama = Permohonan::labelStatusUntuk($statusLama);
            $labelTujuan = Permohonan::labelStatusUntuk($statusTujuan);

            $lama = $permohonan->only([
                'status_kode',
                'status_publik',
                'langkah_sekarang',
                'nominal_disetujui',
                'nominal_disetujui_awal',
                'kesiapan_keuangan',
                'keuangan_diproses_oleh',
                'keuangan_siap_at',
                'alasan_tolak',
            ]);

            Disposisi::query()
                ->where('permohonan_id', $permohonan->id)
                ->where('status', 'aktif')
                ->update([
                    'status' => 'dikembalikan',
                    'catatan' => "Dikembalikan ke {$labelTujuan}: {$alasan}",
                    'waktu_tindak_lanjut' => now(),
                ]);

            $statusPublikBaru = Permohonan::statusPublikUntuk($statusTujuan);
            $pembaruan = [
                'status_kode' => $statusTujuan,
                'status_publik' => $statusPublikBaru,
                'langkah_sekarang' => $langkahTujuan,
                'alasan_tolak' => null,
            ];

            if ($langkahTujuan <= 5) {
                $pembaruan['nominal_disetujui'] = null;
                $pembaruan['nominal_disetujui_awal'] = null;
                $pembaruan['kesiapan_keuangan'] = 'belum';
                $pembaruan['keuangan_diproses_oleh'] = null;
                $pembaruan['keuangan_siap_at'] = null;
            } elseif ($langkahTujuan === 6) {
                $pembaruan['kesiapan_keuangan'] = 'diminta';
                $pembaruan['keuangan_diproses_oleh'] = null;
                $pembaruan['keuangan_siap_at'] = null;
            }

            $permohonan->forceFill($pembaruan)->save();

            $roleStaf = $permohonan->sub_bidang === 'pendayagunaan' ? 'staf_pendayagunaan' : 'staf_pendistribusian';
            [$kePeran, $keUserId] = match ($statusTujuan) {
                'revisi_pelayanan' => ['pelayanan_mustahik', $permohonan->created_by],
                'diajukan' => ['kabag_pendis_pendag', null],
                'asesmen', 'proses_staf' => [$roleStaf, $permohonan->petugas_lapangan_id],
                'disposisi_waka' => [$permohonan->waka_tujuan_peran ?: 'waka_2', null],
                'acc_ketua' => ['ketua', null],
            };

            Disposisi::create([
                'nomor' => $this->penomoran->berikutnya('disposisi', now()),
                'permohonan_id' => $permohonan->id,
                'langkah' => $langkahTujuan,
                'status_dari' => $statusLama,
                'status_ke' => $statusTujuan,
                'dari_user_id' => $user->id,
                'ke_user_id' => $keUserId,
                'ke_peran' => $kePeran,
                'status' => 'aktif',
                'nominal_usulan' => $permohonan->nominal_disetujui ?? $permohonan->nominal_diajukan,
                'instruksi' => "Rollback dari {$labelLama}: {$alasan}",
                'created_by' => $user->id,
            ]);

            PermohonanStatusLog::create([
                'permohonan_id' => $permohonan->id,
                'status_kode' => $statusTujuan,
                'status_publik' => $statusPublikBaru,
                'judul_publik' => Permohonan::judulPublikUntuk($statusPublikBaru),
                'keterangan_internal' => "Rollback dari {$labelLama} ke {$labelTujuan}. Alasan: {$alasan}",
                'keterangan_publik' => "Permohonan dikembalikan untuk peninjauan ulang pada tahap {$labelTujuan}.",
                'user_id' => $user->id,
                'waktu' => now(),
            ]);

            $this->catatAudit(
                'rollback',
                Permohonan::class,
                $permohonan->id,
                $lama,
                $permohonan->only([
                    'status_kode',
                    'status_publik',
                    'langkah_sekarang',
                    'nominal_disetujui',
                    'kesiapan_keuangan',
                    'alasan_tolak',
                ]),
                $alasan,
            );

            $this->notifikasi->kirimKePeran(
                [$kePeran],
                'rollback_permohonan',
                "Rollback {$permohonan->nomor}",
                "Permohonan dikembalikan ke {$labelTujuan}. Alasan: {$alasan}",
                "/distribusi/permohonan/{$permohonan->id}",
                Permohonan::class,
                $permohonan->id,
            );

            return $permohonan->fresh(['disposisi', 'statusLog', 'sumberDana', 'kegiatan']);
        });
    }
}
