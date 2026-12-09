<?php

namespace App\Actions\Umum;

use App\Actions\Action;
use App\Models\Concerns\MencatatAudit;
use App\Models\KondisiAset;
use App\Services\Umum\AksesAsetService;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\Auth;

class ToggleAktifKondisiAset extends Action
{
    use MencatatAudit;

    public function __construct(private readonly AksesAsetService $akses) {}

    public function jalankan(array $data): KondisiAset
    {
        $user = Auth::user();
        if (! $user || ! $this->akses->bolehKelolaAset($user)) {
            throw new AuthorizationException('Anda tidak memiliki wewenang mengubah status kondisi aset.');
        }

        $tervalidasi = validator($data, [
            'id' => ['required', 'integer', 'exists:kondisi_aset,id'],
            'alasan' => ['nullable', 'string', 'max:255'],
        ])->validate();

        $kondisi = KondisiAset::findOrFail((int) $tervalidasi['id']);
        $lama = ['aktif' => $kondisi->aktif];
        $kondisi->update(['aktif' => ! $kondisi->aktif]);

        $this->catatAudit(
            $kondisi->aktif ? 'aktifkan' : 'nonaktifkan',
            KondisiAset::class,
            $kondisi->id,
            $lama,
            ['aktif' => $kondisi->aktif],
            $tervalidasi['alasan'] ?? null,
        );

        return $kondisi->fresh();
    }
}
