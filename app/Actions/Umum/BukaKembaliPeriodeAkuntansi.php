<?php

namespace App\Actions\Umum;

use App\Actions\Action;
use App\Models\Concerns\MencatatAudit;
use App\Models\PeriodeAkuntansi;
use App\Services\Umum\AksesAsetService;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class BukaKembaliPeriodeAkuntansi extends Action
{
    use MencatatAudit;

    public function __construct(private readonly AksesAsetService $akses) {}

    public function jalankan(array $data): PeriodeAkuntansi
    {
        $user = Auth::user();
        if (! $user || ! $this->akses->bolehBukaPeriode($user)) {
            throw new AuthorizationException('Anda tidak memiliki wewenang membuka kembali periode akuntansi.');
        }

        $tervalidasi = validator($data, [
            'periode_id' => ['required', 'integer', 'exists:periode_akuntansi,id'],
            'alasan' => ['required', 'string', 'min:5', 'max:500'],
        ])->validate();

        return DB::transaction(function () use ($tervalidasi, $user): PeriodeAkuntansi {
            $periode = PeriodeAkuntansi::lockForUpdate()->findOrFail((int) $tervalidasi['periode_id']);

            if ($periode->status !== PeriodeAkuntansi::STATUS_TUTUP) {
                throw ValidationException::withMessages([
                    'status' => 'Hanya periode berstatus tutup yang dapat dibuka kembali.',
                ]);
            }

            $lama = ['status' => $periode->status];
            $alasan = trim((string) $tervalidasi['alasan']);

            $periode->update([
                'status' => PeriodeAkuntansi::STATUS_TERBUKA,
                'dibuka_kembali_oleh' => $user->id,
                'dibuka_kembali_at' => now(),
                'alasan_buka_kembali' => $alasan,
            ]);

            $this->catatAudit(
                'buka_kembali_periode',
                PeriodeAkuntansi::class,
                $periode->id,
                $lama,
                [
                    'status' => PeriodeAkuntansi::STATUS_TERBUKA,
                    'dibuka_kembali_oleh' => $user->id,
                    'alasan_buka_kembali' => $alasan,
                ],
                $alasan,
            );

            return $periode->fresh();
        });
    }
}
