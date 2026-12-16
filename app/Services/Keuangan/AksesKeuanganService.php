<?php

namespace App\Services\Keuangan;

use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;

class AksesKeuanganService
{
    public const PERAN_LIHAT = [
        'keuangan',
        'kabag_pkp',
        'perencanaan',
        'waka_3',
        'ketua',
        'admin',
        'waka_1',
        'waka_2',
        'waka_4',
        'kabag_pengumpulan',
        'kabag_pendis_pendag',
        'kabag_sau',
    ];

    public const PERAN_KELOLA = [
        'keuangan',
        'kabag_pkp',
        'admin',
    ];

    public const PERAN_POSTING_JURNAL = [
        'keuangan',
        'kabag_pkp',
        'waka_3',
        'ketua',
        'admin',
    ];

    public const PERAN_SETUJUI = [
        'kabag_pkp',
        'waka_3',
        'ketua',
        'admin',
    ];

    /**
     * @param  list<string>  $peran
     */
    public static function middlewarePeran(array $peran): string
    {
        return 'peran:'.implode(',', $peran);
    }

    public function bolehLihat(User $user): bool
    {
        return ! $user->adalahUpzEksternal() && $user->hasAnyRole(self::PERAN_LIHAT);
    }

    public function pastikanBolehLihat(?User $user): void
    {
        if (! $user || ! $this->bolehLihat($user)) {
            throw new AuthorizationException('Anda tidak memiliki akses ke modul keuangan.');
        }
    }

    public function bolehKelola(User $user): bool
    {
        return ! $user->adalahUpzEksternal() && $user->hasAnyRole(self::PERAN_KELOLA);
    }

    public function pastikanBolehKelola(?User $user): void
    {
        if (! $user || ! $this->bolehKelola($user)) {
            throw new AuthorizationException('Anda tidak memiliki wewenang mengelola data keuangan.');
        }
    }

    public function bolehPostingJurnal(User $user, ?int $pembuatId = null): bool
    {
        if ($user->adalahUpzEksternal() || ! $user->hasAnyRole(self::PERAN_POSTING_JURNAL)) {
            return false;
        }

        if ($pembuatId !== null && (int) $user->id === $pembuatId) {
            return false;
        }

        return true;
    }

    public function pastikanBolehPostingJurnal(?User $user, ?int $pembuatId = null): void
    {
        if (! $user || $user->adalahUpzEksternal() || ! $user->hasAnyRole(self::PERAN_POSTING_JURNAL)) {
            throw new AuthorizationException('Anda tidak memiliki wewenang mem-posting jurnal.');
        }

        if ($pembuatId !== null && (int) $user->id === $pembuatId) {
            throw new AuthorizationException('Prinsip Maker-Checker: pembuat jurnal atau transaksi sumber tidak dapat mem-posting sendiri.');
        }
    }

    public function bolehSetujui(User $user, ?int $pembuatId = null): bool
    {
        if ($user->adalahUpzEksternal() || ! $user->hasAnyRole(self::PERAN_SETUJUI)) {
            return false;
        }

        if ($pembuatId !== null && (int) $user->id === $pembuatId) {
            return false;
        }

        return true;
    }

    public function pastikanBolehSetujui(?User $user, ?int $pembuatId = null): void
    {
        if (! $user || $user->adalahUpzEksternal() || ! $user->hasAnyRole(self::PERAN_SETUJUI)) {
            throw new AuthorizationException('Anda tidak memiliki wewenang persetujuan keuangan.');
        }

        if ($pembuatId !== null && (int) $user->id === $pembuatId) {
            throw new AuthorizationException('Prinsip Maker-Checker: pembuat pengajuan tidak dapat menyetujui sendiri.');
        }
    }
}
