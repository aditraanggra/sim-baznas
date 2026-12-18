<?php

namespace App\Actions\Sdm;

use App\Actions\Action;
use App\Models\Concerns\MencatatAudit;
use App\Models\Jabatan;
use App\Services\Sdm\AksesSdmService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class SimpanJabatan extends Action
{
    use MencatatAudit;

    public function __construct(
        private readonly AksesSdmService $aksesSdm,
    ) {}

    public function jalankan(array $data): Jabatan
    {
        if (Auth::user()) {
            $this->aksesSdm->pastikanBolehKelola(Auth::user());
        }

        $id = isset($data['id']) && $data['id'] !== '' ? (int) $data['id'] : null;

        $siap = [
            'id' => $id,
            'kode' => strtoupper(trim((string) ($data['kode'] ?? ''))),
            'nama' => trim((string) ($data['nama'] ?? '')),
            'kelompok' => $data['kelompok'] ?? 'pelaksana',
            'bidang_id' => ! empty($data['bidang_id']) ? (int) $data['bidang_id'] : null,
            'urutan' => isset($data['urutan']) && $data['urutan'] !== '' ? (int) $data['urutan'] : 100,
            'aktif' => array_key_exists('aktif', $data) ? (bool) $data['aktif'] : true,
        ];

        $tervalidasi = validator($siap, [
            'id' => ['nullable', 'integer', 'exists:jabatan,id'],
            'kode' => [
                'required',
                'string',
                'max:40',
                'regex:/^[A-Z0-9_]+$/',
                Rule::unique('jabatan', 'kode')->ignore($id),
            ],
            'nama' => ['required', 'string', 'max:120'],
            'kelompok' => ['required', Rule::in(array_keys(Jabatan::KELOMPOK))],
            'bidang_id' => ['nullable', 'integer', 'exists:bidang,id'],
            'urutan' => ['required', 'integer', 'min:1', 'max:9999'],
            'aktif' => ['boolean'],
        ])->validate();

        return DB::transaction(function () use ($tervalidasi, $id): Jabatan {
            $jabatan = $id ? Jabatan::findOrFail($id) : new Jabatan;
            $lama = $jabatan->exists
                ? $jabatan->only(['kode', 'nama', 'kelompok', 'bidang_id', 'urutan', 'aktif'])
                : null;

            $jabatan->fill([
                'kode' => $tervalidasi['kode'],
                'nama' => $tervalidasi['nama'],
                'kelompok' => $tervalidasi['kelompok'],
                'bidang_id' => $tervalidasi['bidang_id'],
                'urutan' => $tervalidasi['urutan'],
                'aktif' => $tervalidasi['aktif'],
            ]);

            if (! $jabatan->exists) {
                $jabatan->created_by = Auth::id();
            }

            $jabatan->save();

            $this->catatAudit(
                $jabatan->wasRecentlyCreated ? 'buat_jabatan' : 'ubah_jabatan',
                Jabatan::class,
                $jabatan->id,
                $lama,
                $jabatan->only(['kode', 'nama', 'kelompok', 'bidang_id', 'urutan', 'aktif']),
            );

            return $jabatan->fresh('bidang');
        });
    }
}
