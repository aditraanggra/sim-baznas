<?php

namespace App\Actions\Sdm;

use App\Actions\Action;
use App\Models\Amil;
use App\Models\AmilDokumen;
use App\Models\Concerns\MencatatAudit;
use App\Models\UserProfile;
use App\Services\BerkasPrivatService;
use App\Services\Sdm\AksesSdmService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;

class SimpanDokumenAmil extends Action
{
    use MencatatAudit;

    public function __construct(
        private readonly AksesSdmService $aksesSdm,
        private readonly BerkasPrivatService $berkasService,
    ) {}

    public function jalankan(array $data): AmilDokumen
    {
        if (Auth::user()) {
            $this->aksesSdm->pastikanBolehKelola(Auth::user());
        }

        $id = isset($data['id']) && $data['id'] !== '' ? (int) $data['id'] : null;

        $siap = [
            'id' => $id,
            'amil_id' => (int) ($data['amil_id'] ?? 0),
            'jenis' => $data['jenis'] ?? 'lainnya',
            'judul' => trim((string) ($data['judul'] ?? '')),
            'nomor_dokumen' => isset($data['nomor_dokumen']) && trim((string) $data['nomor_dokumen']) !== '' ? trim((string) $data['nomor_dokumen']) : null,
            'tanggal_terbit' => ! empty($data['tanggal_terbit']) ? $data['tanggal_terbit'] : null,
            'berlaku_mulai' => ! empty($data['berlaku_mulai']) ? $data['berlaku_mulai'] : null,
            'berlaku_sampai' => ! empty($data['berlaku_sampai']) ? $data['berlaku_sampai'] : null,
            'adalah_sk_aktif' => (bool) ($data['adalah_sk_aktif'] ?? false),
            'keterangan' => isset($data['keterangan']) && trim((string) $data['keterangan']) !== '' ? trim((string) $data['keterangan']) : null,
            'berkas' => $data['berkas'] ?? null,
        ];

        $tervalidasi = validator($siap, [
            'id' => ['nullable', 'integer', 'exists:amil_dokumen,id'],
            'amil_id' => ['required', 'integer', 'exists:amil,id'],
            'jenis' => ['required', Rule::in(array_keys(AmilDokumen::JENIS))],
            'judul' => ['required', 'string', 'max:180'],
            'nomor_dokumen' => ['nullable', 'string', 'max:120'],
            'tanggal_terbit' => ['nullable', 'date'],
            'berlaku_mulai' => ['nullable', 'date'],
            'berlaku_sampai' => ['nullable', 'date', ...($siap['berlaku_mulai'] ? ['after_or_equal:berlaku_mulai'] : [])],
            'adalah_sk_aktif' => ['boolean'],
            'keterangan' => ['nullable', 'string', 'max:1000'],
            'berkas' => [empty($id) ? 'required' : 'nullable', 'file', 'mimes:pdf,jpg,jpeg,png,webp', 'max:5120'],
        ])->validate();

        return DB::transaction(function () use ($tervalidasi, $id): AmilDokumen {
            $amil = Amil::with('user')->findOrFail((int) $tervalidasi['amil_id']);
            $dokumen = $id
                ? AmilDokumen::where('amil_id', $amil->id)->findOrFail($id)
                : new AmilDokumen;

            $lama = $dokumen->exists ? [
                'jenis' => $dokumen->jenis,
                'judul' => $dokumen->judul,
                'nomor_dokumen' => $dokumen->nomor_dokumen,
                'tanggal_terbit' => $dokumen->tanggal_terbit?->toDateString(),
                'berlaku_mulai' => $dokumen->berlaku_mulai?->toDateString(),
                'berlaku_sampai' => $dokumen->berlaku_sampai?->toDateString(),
                'adalah_sk_aktif' => $dokumen->adalah_sk_aktif,
                'berkas_privat_id' => $dokumen->berkas_privat_id,
            ] : null;

            $adalahJenisSk = in_array($tervalidasi['jenis'], AmilDokumen::JENIS_SK, true);
            $skAktif = $adalahJenisSk && (bool) $tervalidasi['adalah_sk_aktif'];

            $dokumen->fill([
                'amil_id' => $amil->id,
                'jenis' => $tervalidasi['jenis'],
                'judul' => $tervalidasi['judul'],
                'nomor_dokumen' => $tervalidasi['nomor_dokumen'],
                'tanggal_terbit' => $tervalidasi['tanggal_terbit'],
                'berlaku_mulai' => $tervalidasi['berlaku_mulai'],
                'berlaku_sampai' => $tervalidasi['berlaku_sampai'],
                'adalah_sk_aktif' => $skAktif,
                'keterangan' => $tervalidasi['keterangan'],
            ]);

            if (! $dokumen->exists) {
                $dokumen->created_by = Auth::id();
            }

            $dokumen->save();

            if (! empty($tervalidasi['berkas'])) {
                $berkas = $this->berkasService->unggah($tervalidasi['berkas'], 'amil_dokumen', [
                    'entitas_tipe' => AmilDokumen::class,
                    'entitas_id' => $dokumen->id,
                    'bidang_kode' => 'umum',
                ]);
                $dokumen->berkas_privat_id = $berkas->id;
                $dokumen->save();
            }

            if ($skAktif) {
                AmilDokumen::query()
                    ->where('amil_id', $amil->id)
                    ->where('id', '!=', $dokumen->id)
                    ->where('adalah_sk_aktif', true)
                    ->update(['adalah_sk_aktif' => false]);

                if (! empty($dokumen->nomor_dokumen)) {
                    $amil->nomor_sk_terakhir = $dokumen->nomor_dokumen;
                    $amil->save();

                    if ($amil->user && Schema::hasTable('user_profiles')) {
                        UserProfile::where('user_id', $amil->user->id)
                            ->update(['nomor_sk' => $dokumen->nomor_dokumen]);
                    }
                }
            }

            $this->catatAudit(
                'simpan_dokumen_amil',
                AmilDokumen::class,
                $dokumen->id,
                $lama,
                [
                    'amil_id' => $amil->id,
                    'jenis' => $dokumen->jenis,
                    'judul' => $dokumen->judul,
                    'nomor_dokumen' => $dokumen->nomor_dokumen,
                    'tanggal_terbit' => $dokumen->tanggal_terbit?->toDateString(),
                    'berlaku_mulai' => $dokumen->berlaku_mulai?->toDateString(),
                    'berlaku_sampai' => $dokumen->berlaku_sampai?->toDateString(),
                    'adalah_sk_aktif' => $dokumen->adalah_sk_aktif,
                    'berkas_privat_id' => $dokumen->berkas_privat_id,
                ],
            );

            return $dokumen->fresh('berkas');
        });
    }
}
