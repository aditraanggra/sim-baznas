<?php

namespace App\Services\Distribusi;

use App\Models\Permohonan;
use App\Models\User;
use Illuminate\Support\Collection;

class AntreanDisposisiService
{
    /**
     * Mengambil daftar permohonan aktif yang menunggu tindak lanjut untuk pengguna tertentu.
     *
     * @return Collection<int, Permohonan>
     */
    public function antreanUntuk(User $user): Collection
    {
        $daftar = Permohonan::query()
            ->with(['mustahik:id,kode,nama', 'program:id,nama', 'sumberDana:id,nama', 'disposisi' => fn ($q) => $q->where('status', 'aktif')])
            ->whereNotIn('status_kode', ['dicairkan', 'diterima_mustahik', 'ditolak'])
            ->orderBy('tanggal')
            ->orderBy('id')
            ->get();

        return $this->saringUntukUser($daftar, $user);
    }

    /**
     * Menghitung jumlah antrean disposisi aktif yang belum diselesaikan untuk pengguna tertentu.
     */
    public function hitungUntuk(User $user): int
    {
        $daftar = Permohonan::query()
            ->select(['id', 'status_kode', 'petugas_lapangan_id', 'waka_tujuan_peran'])
            ->with(['disposisi' => fn ($q) => $q->select(['id', 'permohonan_id', 'ke_user_id', 'ke_peran', 'status'])->where('status', 'aktif')])
            ->whereNotIn('status_kode', ['dicairkan', 'diterima_mustahik', 'ditolak'])
            ->get();

        return $this->saringUntukUser($daftar, $user)->count();
    }

    /**
     * @param  Collection<int, Permohonan>  $daftar
     * @return Collection<int, Permohonan>
     */
    private function saringUntukUser(Collection $daftar, User $user): Collection
    {
        $peranUser = $user->getRoleNames()->all();

        return $daftar
            ->filter(function (Permohonan $p) use ($user, $peranUser): bool {
                $aktif = $p->disposisi->first();
                if (! $aktif) {
                    return false;
                }
                if ($aktif->ke_user_id === $user->id) {
                    return true;
                }
                if ($aktif->ke_peran && in_array($aktif->ke_peran, $peranUser, true)) {
                    return true;
                }
                if ($p->status_kode === 'revisi_pelayanan' && $user->hasRole('pelayanan_mustahik')) {
                    return true;
                }
                if ($p->status_kode === 'asesmen' && ($p->petugas_lapangan_id === $user->id || $user->hasAnyRole(['staf_pendistribusian', 'staf_pendayagunaan', 'kabag_pendis_pendag']))) {
                    return true;
                }
                if ($p->status_kode === 'disposisi_waka' && in_array($p->waka_tujuan_peran ?: 'waka_2', $peranUser, true)) {
                    return true;
                }
                if ($p->status_kode === 'proses_staf' && $user->hasAnyRole(['staf_pendistribusian', 'staf_pendayagunaan', 'kabag_pendis_pendag'])) {
                    return true;
                }
                if ($p->status_kode === 'dana_tersedia' && $user->hasRole('pelayanan_mustahik')) {
                    return true;
                }

                return $user->hasRole('admin');
            })
            ->values();
    }
}
