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

class BuatPeriodeAkuntansi extends Action
{
    use MencatatAudit;

    public function __construct(private readonly AksesAsetService $akses) {}

    public function jalankan(array $data): PeriodeAkuntansi
    {
        $user = Auth::user();
        if (! $user || ! $this->akses->bolehJalankanPenyusutan($user)) {
            throw new AuthorizationException('Anda tidak memiliki wewenang membuat periode akuntansi.');
        }

        $tervalidasi = validator($data, [
            'tahun' => ['required', 'integer', 'min:2020', 'max:2100'],
            'bulan' => ['required', 'integer', 'min:1', 'max:12'],
        ])->validate();

        $tahun = (int) $tervalidasi['tahun'];
        $bulan = (int) $tervalidasi['bulan'];

        return DB::transaction(function () use ($tahun, $bulan): PeriodeAkuntansi {
            $sudahAda = PeriodeAkuntansi::where('tahun', $tahun)->where('bulan', $bulan)->exists();
            if ($sudahAda) {
                throw ValidationException::withMessages([
                    'bulan' => 'Periode akuntansi untuk bulan dan tahun tersebut sudah terdaftar.',
                ]);
            }

            $periode = PeriodeAkuntansi::create($this->denganPembuat([
                'tahun' => $tahun,
                'bulan' => $bulan,
                'status' => PeriodeAkuntansi::STATUS_TERBUKA,
            ]));

            $this->catatAudit('buat', PeriodeAkuntansi::class, $periode->id, null, [
                'tahun' => $tahun,
                'bulan' => $bulan,
                'status' => PeriodeAkuntansi::STATUS_TERBUKA,
            ]);

            return $periode;
        });
    }
}
