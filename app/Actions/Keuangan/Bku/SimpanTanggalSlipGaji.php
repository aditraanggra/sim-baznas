<?php

namespace App\Actions\Keuangan\Bku;

use App\Actions\Action;
use App\Models\BkuSlipGajiSetting;
use App\Models\Concerns\MencatatAudit;
use App\Services\Keuangan\AksesKeuanganService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class SimpanTanggalSlipGaji extends Action
{
    use MencatatAudit;

    public function __construct(
        private readonly AksesKeuanganService $akses,
    ) {}

    public function jalankan(array $data): string
    {
        $this->akses->pastikanBolehKelola(Auth::user());

        $tervalidasi = validator($data, [
            'periode' => ['required', 'regex:/^\d{4}-(0[1-9]|1[0-2])$/'],
            'tanggal' => ['required', 'date'],
        ])->validate();

        $kunci = 'tanggal_'.$tervalidasi['periode'];

        return DB::transaction(function () use ($kunci, $tervalidasi): string {
            $lama = BkuSlipGajiSetting::query()->where('k', $kunci)->value('v');

            BkuSlipGajiSetting::updateOrCreate(
                ['k' => $kunci],
                ['v' => $tervalidasi['tanggal']],
            );

            $this->catatAudit('ubah_tanggal', BkuSlipGajiSetting::class, 0, ['k' => $kunci, 'v' => $lama], [
                'k' => $kunci,
                'v' => $tervalidasi['tanggal'],
            ]);

            return $tervalidasi['tanggal'];
        });
    }
}
