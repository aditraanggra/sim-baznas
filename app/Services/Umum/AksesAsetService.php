<?php

namespace App\Services\Umum;

use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;

class AksesAsetService
{
    public const PERAN_LIHAT_ASET = [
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

    public const PERAN_KELOLA_ASET = [
        'admin_arsip',
        'kabag_sau',
        'admin',
    ];

    public const PERAN_SETUJUI_HAPUS_BUKU = [
        'kabag_sau',
        'waka_4',
        'ketua',
        'admin',
    ];

    public const PERAN_JALANKAN_PENYUSUTAN = [
        'admin_arsip',
        'kabag_sau',
        'keuangan',
        'kabag_pkp',
        'admin',
    ];

    public const PERAN_TUTUP_PERIODE = [
        'kabag_sau',
        'keuangan',
        'kabag_pkp',
        'waka_3',
        'waka_4',
        'ketua',
        'admin',
    ];

    public const PERAN_BUKA_PERIODE = [
        'kabag_sau',
        'kabag_pkp',
        'waka_3',
        'waka_4',
        'ketua',
        'admin',
    ];

    public function pastikanBukanUpz(User $user): void
    {
        if ($user->adalahUpzEksternal()) {
            throw new AuthorizationException('Pengurus UPZ tidak memiliki akses ke modul aset.');
        }
    }

    public function pastikanBolehLihat(User $user): void
    {
        if (! $this->bolehLihat($user)) {
            throw new AuthorizationException('Anda tidak memiliki akses ke modul inventaris dan penyusutan aset.');
        }
    }

    public function bolehLihat(User $user): bool
    {
        return ! $user->adalahUpzEksternal() && $user->hasAnyRole(self::PERAN_LIHAT_ASET);
    }

    public function bolehKelolaAset(User $user): bool
    {
        return ! $user->adalahUpzEksternal() && $user->hasAnyRole(self::PERAN_KELOLA_ASET);
    }

    public function bolehSetujuiHapusBuku(User $user): bool
    {
        return ! $user->adalahUpzEksternal() && $user->hasAnyRole(self::PERAN_SETUJUI_HAPUS_BUKU);
    }

    public function bolehJalankanPenyusutan(User $user): bool
    {
        return ! $user->adalahUpzEksternal() && $user->hasAnyRole(self::PERAN_JALANKAN_PENYUSUTAN);
    }

    public function bolehTutupPeriode(User $user): bool
    {
        return ! $user->adalahUpzEksternal() && $user->hasAnyRole(self::PERAN_TUTUP_PERIODE);
    }

    public function bolehBukaPeriode(User $user): bool
    {
        return ! $user->adalahUpzEksternal() && $user->hasAnyRole(self::PERAN_BUKA_PERIODE);
    }
}
