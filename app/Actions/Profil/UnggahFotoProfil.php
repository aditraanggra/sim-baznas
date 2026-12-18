<?php

namespace App\Actions\Profil;

use App\Actions\Action;
use App\Models\Amil;
use App\Models\Concerns\MencatatAudit;
use App\Models\User;
use App\Models\UserProfile;
use App\Services\BerkasPrivatService;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class UnggahFotoProfil extends Action
{
    use MencatatAudit;

    public function __construct(
        private readonly BerkasPrivatService $berkasService,
    ) {}

    public function jalankan(array $data): UserProfile
    {
        $user = isset($data['user_id'])
            ? User::findOrFail((int) $data['user_id'])
            : Auth::user();

        if (! $user instanceof User) {
            throw new AuthorizationException('Pengguna harus login untuk memperbarui foto profil.');
        }

        if (Auth::id() !== null && (int) Auth::id() !== (int) $user->id) {
            throw new AuthorizationException('Anda hanya dapat mengubah foto profil Anda sendiri.');
        }

        $tervalidasi = validator($data, [
            'foto' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ])->validate();

        return DB::transaction(function () use ($user, $tervalidasi): UserProfile {
            $profile = UserProfile::firstOrNew(['user_id' => $user->id]);
            $fotoLamaId = $profile->foto_berkas_id;

            $berkas = $this->berkasService->unggah($tervalidasi['foto'], 'profil_foto', [
                'entitas_tipe' => User::class,
                'entitas_id' => $user->id,
                'bidang_kode' => null,
                'upz_id' => $user->upz_id,
            ]);

            if (! $profile->exists) {
                $profile->created_by = Auth::id() ?? $user->id;
            }

            $profile->foto_berkas_id = $berkas->id;
            $profile->save();

            if ($user->amil_id !== null && Schema::hasTable('amil')) {
                Amil::where('id', $user->amil_id)->update(['foto_berkas_id' => $berkas->id]);
            }

            $this->catatAudit(
                'unggah_foto_profil',
                User::class,
                $user->id,
                ['foto_berkas_id' => $fotoLamaId],
                ['foto_berkas_id' => $berkas->id],
            );

            return $profile->fresh('fotoBerkas');
        });
    }
}
