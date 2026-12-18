<?php

namespace App\Actions\Sdm;

use App\Actions\Action;
use App\Models\Amil;
use App\Models\Concerns\MencatatAudit;
use App\Models\UserProfile;
use App\Services\Sdm\AksesSdmService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class HapusFotoAmil extends Action
{
    use MencatatAudit;

    public function __construct(
        private readonly AksesSdmService $aksesSdm,
    ) {}

    public function jalankan(array $data): Amil
    {
        if (Auth::user()) {
            $this->aksesSdm->pastikanBolehKelola(Auth::user());
        }

        $tervalidasi = validator($data, [
            'amil_id' => ['required', 'integer', 'exists:amil,id'],
        ])->validate();

        return DB::transaction(function () use ($tervalidasi): Amil {
            $amil = Amil::with('user')->findOrFail((int) $tervalidasi['amil_id']);
            $fotoLamaId = $amil->foto_berkas_id;

            if ($fotoLamaId === null) {
                return $amil;
            }

            $amil->foto_berkas_id = null;
            $amil->save();

            if ($amil->user && Schema::hasTable('user_profiles')) {
                $profile = UserProfile::where('user_id', $amil->user->id)->first();
                if ($profile && (int) $profile->foto_berkas_id === (int) $fotoLamaId) {
                    $profile->foto_berkas_id = null;
                    $profile->save();
                }
            }

            $this->catatAudit(
                'hapus_foto_amil',
                Amil::class,
                $amil->id,
                ['foto_berkas_id' => $fotoLamaId],
                ['foto_berkas_id' => null],
            );

            return $amil->fresh();
        });
    }
}
