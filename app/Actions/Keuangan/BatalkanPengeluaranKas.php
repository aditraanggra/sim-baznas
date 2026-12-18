<?php

namespace App\Actions\Keuangan;

use App\Actions\Action;
use App\Models\Concerns\MencatatAudit;
use App\Models\PengeluaranKas;
use App\Models\Permohonan;
use App\Models\User;
use App\Services\Distribusi\TransisiDanaKeuanganService;
use App\Services\Keuangan\AksesKeuanganService;
use App\Services\Keuangan\BkuService;
use App\Services\Keuangan\GeneratorJurnalService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class BatalkanPengeluaranKas extends Action
{
    use MencatatAudit;

    public function __construct(
        private readonly AksesKeuanganService $akses,
        private readonly BkuService $bku,
        private readonly TransisiDanaKeuanganService $transisiDana,
    ) {}

    public function jalankan(array $data): PengeluaranKas
    {
        $user = Auth::user();
        $tervalidasi = validator($data, [
            'id' => ['required', 'integer', 'exists:pengeluaran_kas,id'],
            'alasan_batal' => ['required', 'string', 'min:5', 'max:1000'],
        ])->validate();

        $pengeluaran = PengeluaranKas::findOrFail((int) $tervalidasi['id']);

        if ($pengeluaran->status === PengeluaranKas::STATUS_FINAL) {
            $this->akses->pastikanBolehSetujui($user);
        } else {
            $this->akses->pastikanBolehKelola($user);
        }

        if ($pengeluaran->status === PengeluaranKas::STATUS_BATAL) {
            throw ValidationException::withMessages([
                'status' => 'Pengeluaran kas sudah dibatalkan.',
            ]);
        }

        $this->bku->pastikanPeriodeTerbuka($pengeluaran->tanggal->toDateString());

        return DB::transaction(function () use ($pengeluaran, $user, $tervalidasi): PengeluaranKas {
            $locked = PengeluaranKas::whereKey($pengeluaran->id)->lockForUpdate()->firstOrFail();

            if ($locked->status === PengeluaranKas::STATUS_BATAL) {
                throw ValidationException::withMessages([
                    'status' => 'Pengeluaran kas sudah dibatalkan.',
                ]);
            }

            $permohonan = $locked->permohonan_id
                ? Permohonan::lockForUpdate()->find($locked->permohonan_id)
                : null;

            if ($permohonan && $permohonan->adalahDicairkan()) {
                throw ValidationException::withMessages([
                    'status' => "Pengeluaran kas ini tidak dapat dibatalkan karena bantuan pada permohonan {$permohonan->nomor} sudah dicairkan ke penerima manfaat.",
                ]);
            }

            if ($permohonan && $locked->permohonan_tambahan_dana_id === null) {
                $punyaTambahanPengeluaran = PengeluaranKas::query()
                    ->where('permohonan_id', $permohonan->id)
                    ->whereNotNull('permohonan_tambahan_dana_id')
                    ->where('status', '!=', PengeluaranKas::STATUS_BATAL)
                    ->exists();

                if ($punyaTambahanPengeluaran) {
                    throw ValidationException::withMessages([
                        'status' => 'Pengeluaran kas awal tidak dapat dibatalkan karena masih ada Pengeluaran Kas Tambahan Dana yang aktif. Batalkan pengeluaran tambahan terlebih dahulu.',
                    ]);
                }

                if ($permohonan->punyaTambahanDanaAktif()) {
                    throw ValidationException::withMessages([
                        'status' => 'Pengeluaran kas awal tidak dapat dibatalkan selama masih ada pengajuan Tambahan Dana yang aktif. Batalkan pengajuan tambahan dana terlebih dahulu.',
                    ]);
                }
            }

            $statusSebelumnya = $locked->status;
            $lama = ['status' => $locked->status, 'alasan_batal' => $locked->alasan_batal];
            $alasan = trim((string) $tervalidasi['alasan_batal']);

            $locked->update([
                'status' => PengeluaranKas::STATUS_BATAL,
                'dibatalkan_oleh' => $user->id,
                'dibatalkan_at' => now(),
                'alasan_batal' => $alasan,
            ]);

            $this->catatAudit('batal', PengeluaranKas::class, $locked->id, $lama, [
                'status' => PengeluaranKas::STATUS_BATAL,
                'dibatalkan_oleh' => $user->id,
            ], $alasan);

            app(GeneratorJurnalService::class)->tanganiPembatalanSumber('pengeluaran_kas', $locked->id, $alasan);

            if ($statusSebelumnya === PengeluaranKas::STATUS_FINAL && $user instanceof User) {
                if ($locked->adalahTambahanDana() && $locked->tambahanDana) {
                    $this->transisiDana->kembalikanTambahanDanaDariPembatalan($locked->tambahanDana, $locked, $user, $alasan);
                } elseif ($permohonan && $permohonan->status_kode === 'dana_tersedia') {
                    $this->transisiDana->kembalikanKeProsesStafDariPembatalan($permohonan, $locked, $user, $alasan);
                }
            }

            return $locked->fresh(['permohonan', 'tambahanDana']);
        });
    }
}
