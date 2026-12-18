<?php

namespace App\Actions\Distribusi;

use App\Actions\Action;
use App\Models\Concerns\MencatatAudit;
use App\Models\Permohonan;
use App\Models\PermohonanStatusLog;
use App\Models\PermohonanTambahanDana;
use App\Models\User;
use App\Services\NotifikasiService;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class BatalkanTambahanDana extends Action
{
    use MencatatAudit;

    public function __construct(private readonly NotifikasiService $notifikasi) {}

    public function jalankan(array $data): PermohonanTambahanDana
    {
        $user = Auth::user();
        if (! $user instanceof User) {
            throw new AuthorizationException('Pengguna harus login terlebih dahulu.');
        }

        $tervalidasi = validator($data, [
            'tambahan_dana_id' => ['required', 'integer', 'exists:permohonan_tambahan_dana,id'],
            'alasan_batal' => ['required', 'string', 'min:5', 'max:1000'],
        ], [
            'alasan_batal.required' => 'Alasan pembatalan tambahan dana wajib diisi.',
            'alasan_batal.min' => 'Alasan pembatalan minimal 5 karakter.',
        ])->validate();

        $alasan = trim((string) $tervalidasi['alasan_batal']);

        return DB::transaction(function () use ($tervalidasi, $user, $alasan): PermohonanTambahanDana {
            $tambahan = PermohonanTambahanDana::lockForUpdate()->findOrFail((int) $tervalidasi['tambahan_dana_id']);
            $permohonan = Permohonan::lockForUpdate()->findOrFail($tambahan->permohonan_id);

            if (! $tambahan->adalahAktif()) {
                throw ValidationException::withMessages([
                    'status' => 'Hanya pengajuan tambahan dana yang masih aktif yang dapat dibatalkan.',
                ]);
            }

            if ($tambahan->status === PermohonanTambahanDana::STATUS_MENUNGGU_ACC_KETUA) {
                $boleh = (int) $tambahan->diajukan_oleh === (int) $user->id
                    || $user->hasAnyRole(['kabag_pendis_pendag', 'ketua', 'admin']);
                if (! $boleh) {
                    throw new AuthorizationException('Hanya pengaju, Kepala Bagian Pendis/Pendag, Ketua, atau Admin yang dapat membatalkan pengajuan ini.');
                }
            } elseif (! $user->hasAnyRole(['kabag_pendis_pendag', 'ketua', 'admin'])) {
                throw new AuthorizationException('Tambahan dana yang sudah di-ACC Ketua hanya dapat dibatalkan oleh Kepala Bagian Pendis/Pendag, Ketua, atau Admin.');
            }

            $pengeluaranAktif = $tambahan->pengeluaranKasAktif()->first();
            if ($pengeluaranAktif !== null) {
                $ref = $pengeluaranAktif->nomor ?: "Draft #{$pengeluaranAktif->id}";
                throw ValidationException::withMessages([
                    'status' => "Pengajuan tambahan dana ini sudah memiliki transaksi Pengeluaran Kas aktif ({$ref}). Batalkan transaksi tersebut di Keuangan terlebih dahulu.",
                ]);
            }

            $statusSebelumnya = $tambahan->status;
            $lama = $tambahan->only(['status', 'alasan_batal']);

            $tambahan->forceFill([
                'status' => PermohonanTambahanDana::STATUS_DIBATALKAN,
                'dibatalkan_oleh' => $user->id,
                'dibatalkan_at' => now(),
                'alasan_batal' => $alasan,
            ])->save();

            if ($statusSebelumnya === PermohonanTambahanDana::STATUS_MENUNGGU_KEUANGAN) {
                $totalTambahanDisetujui = (int) $permohonan->tambahanDana()
                    ->reorder()
                    ->whereIn('status', [
                        PermohonanTambahanDana::STATUS_MENUNGGU_KEUANGAN,
                        PermohonanTambahanDana::STATUS_DICAIRKAN,
                    ])
                    ->selectRaw('COALESCE(SUM(COALESCE(nominal_disetujui, nominal_usulan)), 0)::bigint AS total')
                    ->value('total');

                $nominalAwal = (int) ($permohonan->nominalDisetujuiAwalEfektif() ?? 0);
                $permohonan->forceFill([
                    'nominal_disetujui' => $nominalAwal + $totalTambahanDisetujui,
                ])->save();
            }

            PermohonanStatusLog::create([
                'permohonan_id' => $permohonan->id,
                'status_kode' => $permohonan->status_kode,
                'status_publik' => Permohonan::statusPublikUntuk($permohonan->status_kode),
                'judul_publik' => 'Pembatalan Pengajuan Tambahan Dana',
                'keterangan_internal' => "Pengajuan tambahan dana (Adendum ke-{$tambahan->urutan}) dibatalkan oleh {$user->name}. Alasan: {$alasan}",
                'keterangan_publik' => null,
                'user_id' => $user->id,
                'waktu' => now(),
            ]);

            $this->catatAudit(
                'batal_tambahan_dana',
                PermohonanTambahanDana::class,
                $tambahan->id,
                $lama,
                ['status' => $tambahan->status, 'alasan_batal' => $alasan],
                $alasan,
            );

            if ($tambahan->diajukan_oleh && (int) $tambahan->diajukan_oleh !== $user->id) {
                $this->notifikasi->kirimKeUser(
                    $tambahan->diajukan_oleh,
                    'adendum_dibatalkan',
                    "Tambahan Dana {$permohonan->nomor} Dibatalkan",
                    "Pengajuan tambahan dana Adendum ke-{$tambahan->urutan} dibatalkan ({$alasan}).",
                    "/distribusi/permohonan/{$permohonan->id}",
                    Permohonan::class,
                    $permohonan->id,
                );
            }

            if ($statusSebelumnya === PermohonanTambahanDana::STATUS_MENUNGGU_KEUANGAN) {
                $this->notifikasi->kirimKePeran(
                    ['keuangan', 'kabag_pkp'],
                    'adendum_dibatalkan',
                    "Tambahan Dana {$permohonan->nomor} Dibatalkan",
                    "Pengajuan tambahan dana Adendum ke-{$tambahan->urutan} dibatalkan sebelum penyerahan kas ({$alasan}).",
                    "/distribusi/permohonan/{$permohonan->id}",
                    Permohonan::class,
                    $permohonan->id,
                    $user->id,
                );
            }

            return $tambahan->fresh(['permohonan', 'dibatalkanOleh']);
        });
    }
}
