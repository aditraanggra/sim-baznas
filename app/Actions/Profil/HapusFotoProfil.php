<?php

namespace App\Actions\Profil;

use App\Actions\Action;
use App\Models\Amil;
use App\Models\Concerns\MencatatAudit;
use App\Models\User;
use App\Models\UserProfile;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class HapusFotoProfil extends Action
{
    use MencatatAudit;

    public function jalankan(array $data = []): ?UserProfile
    {
        $user = isset($data['user_id'])
            ? User::findOrFail((int) $data['user_id'])
            : Auth::user();

        if (! $user instanceof User) {
            throw new AuthorizationException('Pengguna harus login untuk menghapus foto profil.');
        }

        if (Auth::id() !== null && (int) Auth::id() !== (int) $user->id) {
            throw new AuthorizationException('Anda hanya dapat menghapus foto profil Anda sendiri.');
        }

        return DB::transaction(function () use ($user): ?UserProfile {
            $profile = UserProfile::where('user_id', $user->id)->first();
            if (! $profile || $profile->foto_berkas_id === null) {
                return $profile;
            }

            $fotoLamaId = $profile->foto_berkas_id;
            $profile->foto_berkas_id = null;
            $profile->save();

            if ($user->amil_id !== null && Schema::hasTable('amil')) {
                Amil::where('id', $user->amil_id)
                    ->where('foto_berkas_id', $fotoLamaId)
                    ->update(['foto_berkas_id' => null]);
            }

            $this->catatAudit(
                'hapus_foto_profil',
                User::class,
                $user->id,
                ['foto_berkas_id' => $fotoLamaId],
                ['foto_berkas_id' => null],
            );

            return $profile;
        });
    }
}
