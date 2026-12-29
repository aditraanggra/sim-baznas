<?php

namespace App\Actions\Keuangan\Bku;

use App\Actions\Action;
use App\Models\BkuSlipGajiPegawai;
use App\Models\BkuSlipGajiSetting;
use App\Models\Concerns\MencatatAudit;
use App\Services\Keuangan\AksesKeuanganService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class HapusPeriodeSlipGaji extends Action
{
    use MencatatAudit;

    public function __construct(
        private readonly AksesKeuanganService $akses,
    ) {}

    public function jalankan(array $data): int
    {
        $this->akses->pastikanBolehKelola(Auth::user());

        $tervalidasi = validator($data, [
            'periode' => ['required', 'regex:/^\d{4}-(0[1-9]|1[0-2])$/'],
        ])->validate();

        $periode = $tervalidasi['periode'];
        $daftarPeriode = BkuSlipGajiPegawai::query()
            ->select('periode')
            ->distinct()
            ->pluck('periode')
            ->all();

        if (count($daftarPeriode) <= 1) {
            throw ValidationException::withMessages([
                'periode' => 'Tidak dapat menghapus periode terakhir yang tersisa.',
            ]);
        }

        return DB::transaction(function () use ($periode): int {
            $jumlah = BkuSlipGajiPegawai::query()->where('periode', $periode)->count();
            BkuSlipGajiPegawai::query()->where('periode', $periode)->delete();
            BkuSlipGajiSetting::query()->where('k', "tanggal_{$periode}")->delete();

            $this->catatAudit('hapus_periode', BkuSlipGajiPegawai::class, 0, [
                'periode' => $periode,
                'jumlah_pegawai' => $jumlah,
            ], ['deleted_at' => now()->toDateTimeString()]);

            return $jumlah;
        });
    }
}
