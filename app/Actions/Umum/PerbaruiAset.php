<?php

namespace App\Actions\Umum;

use App\Actions\Action;
use App\Models\Aset;
use App\Models\Concerns\MencatatAudit;
use App\Models\KategoriAset;
use App\Models\User;
use App\Services\BerkasPrivatService;
use App\Services\Umum\AksesAsetService;
use Carbon\Carbon;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class PerbaruiAset extends Action
{
    use MencatatAudit;

    public function __construct(
        private readonly AksesAsetService $akses,
        private readonly BerkasPrivatService $berkasService,
    ) {}

    public function jalankan(array $data): Aset
    {
        $user = Auth::user();
        if (! $user || ! $this->akses->bolehKelolaAset($user)) {
            throw new AuthorizationException('Anda tidak memiliki wewenang memperbarui data aset.');
        }

        $tervalidasi = validator($data, [
            'aset_id' => ['required', 'integer', 'exists:aset,id'],
            'kategori_aset_id' => ['required', 'integer', 'exists:kategori_aset,id'],
            'kondisi_id' => ['required', 'integer', Rule::exists('kondisi_aset', 'id')->where('aktif', true)],
            'bidang_id' => ['nullable', 'integer', 'exists:bidang,id'],
            'penanggung_jawab_id' => ['nullable', 'integer', 'exists:users,id'],
            'penanggung_jawab_nama' => ['nullable', 'string', 'max:128'],
            'nama' => ['required', 'string', 'max:160'],
            'merk_tipe' => ['nullable', 'string', 'max:128'],
            'nomor_seri' => ['nullable', 'string', 'max:128'],
            'sumber_perolehan' => ['nullable', 'string', 'max:64'],
            'tanggal_perolehan' => ['required', 'date'],
            'nilai_perolehan' => ['required', 'integer', 'min:0'],
            'lokasi' => ['required', 'string', 'max:160'],
            'keterangan' => ['nullable', 'string', 'max:2000'],
            'foto' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'bukti' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png,webp', 'max:10240'],
        ])->validate();

        return DB::transaction(function () use ($tervalidasi, $data): Aset {
            $aset = Aset::lockForUpdate()->findOrFail((int) $tervalidasi['aset_id']);

            if ($aset->status !== Aset::STATUS_AKTIF) {
                throw ValidationException::withMessages([
                    'status' => 'Aset yang sudah dihapusbukukan tidak dapat diubah lagi.',
                ]);
            }

            $sudahDisusutkan = $aset->penyusutan()->exists();
            $tanggalBaru = Carbon::parse($tervalidasi['tanggal_perolehan'])->toDateString();
            $kategoriBaruId = (int) $tervalidasi['kategori_aset_id'];
            $nilaiBaru = (int) $tervalidasi['nilai_perolehan'];

            if ($sudahDisusutkan) {
                $galat = [];
                if ($kategoriBaruId !== (int) $aset->kategori_aset_id) {
                    $galat['kategori_aset_id'] = 'Kategori aset terkunci karena aset sudah memiliki riwayat penyusutan.';
                }
                if ($tanggalBaru !== $aset->tanggal_perolehan?->toDateString()) {
                    $galat['tanggal_perolehan'] = 'Tanggal perolehan terkunci karena aset sudah memiliki riwayat penyusutan.';
                }
                if ($nilaiBaru !== (int) $aset->nilai_perolehan) {
                    $galat['nilai_perolehan'] = 'Nilai perolehan terkunci karena aset sudah memiliki riwayat penyusutan.';
                }

                if ($galat !== []) {
                    throw ValidationException::withMessages($galat);
                }
            }

            $lama = $aset->only([
                'kategori_aset_id',
                'kondisi_id',
                'bidang_id',
                'penanggung_jawab_id',
                'penanggung_jawab_nama',
                'nama',
                'merk_tipe',
                'nomor_seri',
                'sumber_perolehan',
                'tanggal_perolehan',
                'nilai_perolehan',
                'umur_ekonomis_bulan',
                'nilai_residu_persen',
                'lokasi',
                'keterangan',
                'berkas_foto_id',
                'berkas_bukti_id',
            ]);
            if ($lama['tanggal_perolehan'] instanceof Carbon) {
                $lama['tanggal_perolehan'] = $lama['tanggal_perolehan']->toDateString();
            }

            $pjId = ! empty($tervalidasi['penanggung_jawab_id']) ? (int) $tervalidasi['penanggung_jawab_id'] : null;
            $pjNama = isset($tervalidasi['penanggung_jawab_nama']) && trim((string) $tervalidasi['penanggung_jawab_nama']) !== ''
                ? trim((string) $tervalidasi['penanggung_jawab_nama'])
                : null;

            if ($pjId !== null && $pjNama === null) {
                $pjNama = User::find($pjId)?->name;
            }

            $update = [
                'kondisi_id' => (int) $tervalidasi['kondisi_id'],
                'bidang_id' => ! empty($tervalidasi['bidang_id']) ? (int) $tervalidasi['bidang_id'] : null,
                'penanggung_jawab_id' => $pjId,
                'penanggung_jawab_nama' => $pjNama,
                'nama' => trim((string) $tervalidasi['nama']),
                'merk_tipe' => isset($tervalidasi['merk_tipe']) && trim((string) $tervalidasi['merk_tipe']) !== ''
                    ? trim((string) $tervalidasi['merk_tipe'])
                    : null,
                'nomor_seri' => isset($tervalidasi['nomor_seri']) && trim((string) $tervalidasi['nomor_seri']) !== ''
                    ? trim((string) $tervalidasi['nomor_seri'])
                    : null,
                'sumber_perolehan' => isset($tervalidasi['sumber_perolehan']) && trim((string) $tervalidasi['sumber_perolehan']) !== ''
                    ? trim((string) $tervalidasi['sumber_perolehan'])
                    : null,
                'lokasi' => trim((string) $tervalidasi['lokasi']),
                'keterangan' => isset($tervalidasi['keterangan']) && trim((string) $tervalidasi['keterangan']) !== ''
                    ? trim((string) $tervalidasi['keterangan'])
                    : null,
            ];

            if (! $sudahDisusutkan) {
                $update['tanggal_perolehan'] = $tanggalBaru;
                $update['nilai_perolehan'] = $nilaiBaru;

                if ($kategoriBaruId !== (int) $aset->kategori_aset_id) {
                    $kategoriBaru = KategoriAset::where('aktif', true)->find($kategoriBaruId);
                    if (! $kategoriBaru) {
                        throw ValidationException::withMessages([
                            'kategori_aset_id' => 'Kategori aset yang dipilih sudah tidak aktif.',
                        ]);
                    }
                    $update['kategori_aset_id'] = $kategoriBaru->id;
                    $update['umur_ekonomis_bulan'] = (int) $kategoriBaru->umur_ekonomis_bulan;
                    $update['nilai_residu_persen'] = (int) $kategoriBaru->nilai_residu_persen;
                }
            }

            if (($data['foto'] ?? null) instanceof UploadedFile) {
                $berkasFoto = $this->berkasService->unggah($data['foto'], 'aset', [
                    'entitas_tipe' => Aset::class,
                    'entitas_id' => $aset->id,
                    'bidang_kode' => 'umum',
                    'izinkan_publik_bertanda_tangan' => false,
                ]);
                $update['berkas_foto_id'] = $berkasFoto->id;
            }

            if (($data['bukti'] ?? null) instanceof UploadedFile) {
                $berkasBukti = $this->berkasService->unggah($data['bukti'], 'aset', [
                    'entitas_tipe' => Aset::class,
                    'entitas_id' => $aset->id,
                    'bidang_kode' => 'umum',
                    'izinkan_publik_bertanda_tangan' => false,
                ]);
                $update['berkas_bukti_id'] = $berkasBukti->id;
            }

            $aset->update($update);
            $segar = $aset->fresh(['kategori', 'kondisi', 'bidang', 'penanggungJawab', 'berkasFoto', 'berkasBukti']);

            $baru = $segar->only(array_keys($lama));
            if ($baru['tanggal_perolehan'] instanceof Carbon) {
                $baru['tanggal_perolehan'] = $baru['tanggal_perolehan']->toDateString();
            }

            $this->catatAudit('ubah', Aset::class, $aset->id, $lama, $baru);

            return $segar;
        });
    }
}
