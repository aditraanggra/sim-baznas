<?php

namespace App\Actions\Sdm;

use App\Actions\Action;
use App\Models\Amil;
use App\Models\Concerns\MencatatAudit;
use App\Models\UserProfile;
use App\Services\BerkasPrivatService;
use App\Services\Sdm\AksesSdmService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class UnggahFotoAmil extends Action
{
    use MencatatAudit;

    public function __construct(
        private readonly AksesSdmService $aksesSdm,
        private readonly BerkasPrivatService $berkasService,
    ) {}

    public function jalankan(array $data): Amil
    {
        if (Auth::user()) {
            $this->aksesSdm->pastikanBolehKelola(Auth::user());
        }

        $tervalidasi = validator($data, [
            'amil_id' => ['required', 'integer', 'exists:amil,id'],
            'foto' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ])->validate();

        return DB::transaction(function () use ($tervalidasi): Amil {
            $amil = Amil::with('user')->findOrFail((int) $tervalidasi['amil_id']);
            $fotoLamaId = $amil->foto_berkas_id;

            $berkas = $this->berkasService->unggah($tervalidasi['foto'], 'amil_foto', [
                'entitas_tipe' => Amil::class,
                'entitas_id' => $amil->id,
                'bidang_kode' => 'umum',
            ]);

            $amil->foto_berkas_id = $berkas->id;
            $amil->save();

            if ($amil->user && Schema::hasTable('user_profiles')) {
                $profile = UserProfile::firstOrNew(['user_id' => $amil->user->id]);
                if (! $profile->exists) {
                    $profile->created_by = Auth::id() ?? $amil->user->id;
                }
                $profile->foto_berkas_id = $berkas->id;
                $profile->save();
            }

            $this->catatAudit(
                'unggah_foto_amil',
                Amil::class,
                $amil->id,
                ['foto_berkas_id' => $fotoLamaId],
                ['foto_berkas_id' => $berkas->id],
            );

            return $amil->fresh('fotoBerkas');
        });
    }
}
