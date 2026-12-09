<?php

namespace App\Actions\Umum;

use App\Actions\Action;
use App\Models\Concerns\MencatatAudit;
use App\Models\KategoriAset;
use App\Services\Umum\AksesAsetService;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\Auth;

class ToggleAktifKategoriAset extends Action
{
    use MencatatAudit;

    public function __construct(private readonly AksesAsetService $akses) {}

    public function jalankan(array $data): KategoriAset
    {
        $user = Auth::user();
        if (! $user || ! $this->akses->bolehKelolaAset($user)) {
            throw new AuthorizationException('Anda tidak memiliki wewenang mengubah status kategori aset.');
        }

        $tervalidasi = validator($data, [
            'id' => ['required', 'integer', 'exists:kategori_aset,id'],
            'alasan' => ['nullable', 'string', 'max:255'],
        ])->validate();

        $kategori = KategoriAset::findOrFail((int) $tervalidasi['id']);
        $lama = ['aktif' => $kategori->aktif];
        $kategori->update(['aktif' => ! $kategori->aktif]);

        $this->catatAudit(
            $kategori->aktif ? 'aktifkan' : 'nonaktifkan',
            KategoriAset::class,
            $kategori->id,
            $lama,
            ['aktif' => $kategori->aktif],
            $tervalidasi['alasan'] ?? null,
        );

        return $kategori->fresh();
    }
}
