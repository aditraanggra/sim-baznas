<?php

namespace App\Actions\Sdm;

use App\Actions\Action;
use App\Models\Concerns\MencatatAudit;
use App\Models\Jabatan;
use App\Services\Sdm\AksesSdmService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class ToggleAktifJabatan extends Action
{
    use MencatatAudit;

    public function __construct(
        private readonly AksesSdmService $aksesSdm,
    ) {}

    public function jalankan(array $data): Jabatan
    {
        if (Auth::user()) {
            $this->aksesSdm->pastikanBolehKelola(Auth::user());
        }

        $tervalidasi = validator($data, [
            'id' => ['required', 'integer', 'exists:jabatan,id'],
        ])->validate();

        return DB::transaction(function () use ($tervalidasi): Jabatan {
            $jabatan = Jabatan::findOrFail((int) $tervalidasi['id']);
            $lama = ['aktif' => $jabatan->aktif];

            $jabatan->aktif = ! $jabatan->aktif;
            $jabatan->save();

            $this->catatAudit(
                'toggle_jabatan',
                Jabatan::class,
                $jabatan->id,
                $lama,
                ['aktif' => $jabatan->aktif],
            );

            return $jabatan;
        });
    }
}
