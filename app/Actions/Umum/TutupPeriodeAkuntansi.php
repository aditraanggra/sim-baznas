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

class TutupPeriodeAkuntansi extends Action
{
    use MencatatAudit;

    public function __construct(private readonly AksesAsetService $akses) {}

    public function jalankan(array $data): PeriodeAkuntansi
    {
        $user = Auth::user();
        if (! $user || ! $this->akses->bolehTutupPeriode($user)) {
            throw new AuthorizationException('Anda tidak memiliki wewenang menutup periode akuntansi.');
        }

        $tervalidasi = validator($data, [
            'periode_id' => ['required', 'integer', 'exists:periode_akuntansi,id'],
        ])->validate();

        return DB::transaction(function () use ($tervalidasi, $user): PeriodeAkuntansi {
            $periode = PeriodeAkuntansi::lockForUpdate()->findOrFail((int) $tervalidasi['periode_id']);

            if ($periode->status !== PeriodeAkuntansi::STATUS_TERBUKA) {
                throw ValidationException::withMessages([
                    'status' => 'Periode akuntansi sudah berada dalam status tutup.',
                ]);
            }

            $lama = ['status' => $periode->status];
            $periode->update([
                'status' => PeriodeAkuntansi::STATUS_TUTUP,
                'ditutup_oleh' => $user->id,
                'ditutup_at' => now(),
            ]);

            $this->catatAudit(
                'tutup_periode',
                PeriodeAkuntansi::class,
                $periode->id,
                $lama,
                ['status' => PeriodeAkuntansi::STATUS_TUTUP, 'ditutup_oleh' => $user->id],
            );

            return $periode->fresh();
        });
    }
}
