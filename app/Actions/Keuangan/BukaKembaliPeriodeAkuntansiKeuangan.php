<?php

namespace App\Actions\Keuangan;

use App\Actions\Action;
use App\Models\Concerns\MencatatAudit;
use App\Models\PeriodeAkuntansi;
use App\Services\Keuangan\AksesKeuanganService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class BukaKembaliPeriodeAkuntansiKeuangan extends Action
{
    use MencatatAudit;

    public function __construct(private readonly AksesKeuanganService $akses) {}

    public function jalankan(array $data): PeriodeAkuntansi
    {
        $user = Auth::user();
        $this->akses->pastikanBolehSetujui($user);

        $tervalidasi = validator($data, [
            'periode_id' => ['required', 'integer', 'exists:periode_akuntansi,id'],
            'alasan' => ['required', 'string', 'min:5', 'max:1000'],
        ])->validate();

        return DB::transaction(function () use ($tervalidasi, $user): PeriodeAkuntansi {
            $periode = PeriodeAkuntansi::lockForUpdate()->findOrFail((int) $tervalidasi['periode_id']);

            if ($periode->status === PeriodeAkuntansi::STATUS_TERBUKA) {
                throw ValidationException::withMessages([
                    'status' => 'Periode akuntansi sudah berada dalam status terbuka.',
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

            $this->catatAudit('buka_periode_keuangan', PeriodeAkuntansi::class, $periode->id, $lama, [
                'status' => PeriodeAkuntansi::STATUS_TERBUKA,
                'dibuka_kembali_oleh' => $user->id,
            ], $alasan);

            return $periode->fresh();
        });
    }
}
