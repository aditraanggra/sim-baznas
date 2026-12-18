<?php

namespace App\Services\Sdm;

use App\Models\Amil;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;

class AksesSdmService
{
    public const PERAN_LIHAT_SDM = [
        'admin',
        'ketua',
        'waka_1',
        'waka_2',
        'waka_3',
        'waka_4',
        'kabag_sau',
        'kabag_pengumpulan',
        'kabag_pendis_pendag',
        'kabag_pkp',
        'admin_arsip',
        'keuangan',
    ];

    public const PERAN_KELOLA_SDM = [
        'kabag_sau',
        'admin_arsip',
        'admin',
    ];

    public const PERAN_LIHAT_SENSITIF = [
        'kabag_sau',
        'admin_arsip',
        'waka_4',
        'ketua',
        'admin',
    ];

    public function bolehLihatDirektori(User $user): bool
    {
        return ! $user->adalahUpzEksternal() && $user->hasAnyRole(self::PERAN_LIHAT_SDM);
    }

    public function bolehKelola(User $user): bool
    {
        return ! $user->adalahUpzEksternal() && $user->hasAnyRole(self::PERAN_KELOLA_SDM);
    }

    public function bolehLihatSensitif(User $user): bool
    {
        return ! $user->adalahUpzEksternal() && $user->hasAnyRole(self::PERAN_LIHAT_SENSITIF);
    }

    public function bolehEkspor(User $user): bool
    {
        return $this->bolehLihatSensitif($user);
    }

    public function bolehUnduhDokumenAmil(User $user, ?Amil $amil): bool
    {
        if ($user->adalahUpzEksternal() || ! $amil instanceof Amil) {
            return false;
        }

        if ($this->bolehLihatSensitif($user)) {
            return true;
        }

        return $user->amil_id !== null && (int) $user->amil_id === (int) $amil->id;
    }

    public function pastikanBolehLihatDirektori(User $user): void
    {
        if (! $this->bolehLihatDirektori($user)) {
            throw new AuthorizationException('Anda tidak memiliki akses ke direktori SDM dan data amil.');
        }
    }

    public function pastikanBolehKelola(User $user): void
    {
        if (! $this->bolehKelola($user)) {
            throw new AuthorizationException('Hanya Bidang SAU dan Administrator yang dapat mengelola data kepegawaian amil.');
        }
    }

    public function pastikanBolehLihatSensitif(User $user): void
    {
        if (! $this->bolehLihatSensitif($user)) {
            throw new AuthorizationException('Anda tidak memiliki akses untuk melihat dokumen atau identitas sensitif amil.');
        }
    }

    public function pastikanBolehEkspor(User $user): void
    {
        if (! $this->bolehEkspor($user)) {
            throw new AuthorizationException('Anda tidak memiliki akses untuk mengekspor daftar data amil.');
        }
    }
}
