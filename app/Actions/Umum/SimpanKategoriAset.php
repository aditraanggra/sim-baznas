<?php

namespace App\Actions\Umum;

use App\Actions\Action;
use App\Models\Concerns\MencatatAudit;
use App\Models\KategoriAset;
use App\Services\FiturService;
use App\Services\Umum\AksesAsetService;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class SimpanKategoriAset extends Action
{
    use MencatatAudit;

    public function __construct(private readonly AksesAsetService $akses) {}

    public function jalankan(array $data): KategoriAset
    {
        $user = Auth::user();
        if (! $user || ! $this->akses->bolehKelolaAset($user)) {
            throw new AuthorizationException('Anda tidak memiliki wewenang mengelola kategori aset.');
        }

        $id = ! empty($data['id']) ? (int) $data['id'] : null;
        $data['kode'] = strtoupper(trim((string) ($data['kode'] ?? '')));
        $penyusutanAktif = FiturService::penyusutanAsetAktif();

        $tervalidasi = validator($data, [
            'kode' => ['required', 'string', 'max:24', Rule::unique('kategori_aset', 'kode')->ignore($id)],
            'nama' => ['required', 'string', 'max:128', Rule::unique('kategori_aset', 'nama')->ignore($id)],
            'umur_ekonomis_bulan' => [Rule::requiredIf($penyusutanAktif), 'nullable', 'integer', 'min:0', 'max:600'],
            'nilai_residu_persen' => [Rule::requiredIf($penyusutanAktif), 'nullable', 'integer', 'min:0', 'max:100'],
        ])->validate();

        return DB::transaction(function () use ($id, $tervalidasi): KategoriAset {
            $kategoriEksisting = $id ? KategoriAset::findOrFail($id) : null;

            $atribut = [
                'kode' => strtoupper(trim((string) $tervalidasi['kode'])),
                'nama' => trim((string) $tervalidasi['nama']),
                'umur_ekonomis_bulan' => isset($tervalidasi['umur_ekonomis_bulan']) && $tervalidasi['umur_ekonomis_bulan'] !== ''
                    ? (int) $tervalidasi['umur_ekonomis_bulan']
                    : (int) ($kategoriEksisting?->umur_ekonomis_bulan ?? 0),
                'nilai_residu_persen' => isset($tervalidasi['nilai_residu_persen']) && $tervalidasi['nilai_residu_persen'] !== ''
                    ? (int) $tervalidasi['nilai_residu_persen']
                    : (int) ($kategoriEksisting?->nilai_residu_persen ?? 0),
            ];

            if ($kategoriEksisting) {
                $lama = $kategoriEksisting->only(['kode', 'nama', 'umur_ekonomis_bulan', 'nilai_residu_persen']);
                $kategoriEksisting->update($atribut);
                $this->catatAudit('ubah', KategoriAset::class, $kategoriEksisting->id, $lama, $atribut);

                return $kategoriEksisting->fresh();
            }

            $kategori = KategoriAset::create($this->denganPembuat([...$atribut, 'aktif' => true]));
            $this->catatAudit('buat', KategoriAset::class, $kategori->id, null, $atribut);

            return $kategori;
        });
    }
}
