<?php

namespace App\Actions\Umum;

use App\Actions\Action;
use App\Models\Concerns\MencatatAudit;
use App\Models\KondisiAset;
use App\Services\Umum\AksesAsetService;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class SimpanKondisiAset extends Action
{
    use MencatatAudit;

    public function __construct(private readonly AksesAsetService $akses) {}

    public function jalankan(array $data): KondisiAset
    {
        $user = Auth::user();
        if (! $user || ! $this->akses->bolehKelolaAset($user)) {
            throw new AuthorizationException('Anda tidak memiliki wewenang mengelola kondisi aset.');
        }

        $id = ! empty($data['id']) ? (int) $data['id'] : null;
        $data['kode'] = strtoupper(trim((string) ($data['kode'] ?? '')));

        $tervalidasi = validator($data, [
            'kode' => ['required', 'string', 'max:24', Rule::unique('kondisi_aset', 'kode')->ignore($id)],
            'nama' => ['required', 'string', 'max:64', Rule::unique('kondisi_aset', 'nama')->ignore($id)],
            'urutan' => ['required', 'integer', 'min:0', 'max:999'],
        ])->validate();

        return DB::transaction(function () use ($id, $tervalidasi): KondisiAset {
            $atribut = [
                'kode' => strtoupper(trim((string) $tervalidasi['kode'])),
                'nama' => trim((string) $tervalidasi['nama']),
                'urutan' => (int) $tervalidasi['urutan'],
            ];

            if ($id) {
                $kondisi = KondisiAset::findOrFail($id);
                $lama = $kondisi->only(['kode', 'nama', 'urutan']);
                $kondisi->update($atribut);
                $this->catatAudit('ubah', KondisiAset::class, $kondisi->id, $lama, $atribut);

                return $kondisi->fresh();
            }

            $kondisi = KondisiAset::create($this->denganPembuat([...$atribut, 'aktif' => true]));
            $this->catatAudit('buat', KondisiAset::class, $kondisi->id, null, $atribut);

            return $kondisi;
        });
    }
}
