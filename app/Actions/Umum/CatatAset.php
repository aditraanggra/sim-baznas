<?php

namespace App\Actions\Umum;

use App\Actions\Action;
use App\Models\Aset;
use App\Models\Concerns\MencatatAudit;
use App\Models\KategoriAset;
use App\Models\User;
use App\Services\BerkasPrivatService;
use App\Services\PenomoranService;
use App\Services\Umum\AksesAsetService;
use Carbon\Carbon;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class CatatAset extends Action
{
    use MencatatAudit;

    public function __construct(
        private readonly AksesAsetService $akses,
        private readonly PenomoranService $penomoran,
        private readonly BerkasPrivatService $berkasService,
    ) {}

    public function jalankan(array $data): Aset
    {
        $user = Auth::user();
        if (! $user || ! $this->akses->bolehKelolaAset($user)) {
            throw new AuthorizationException('Anda tidak memiliki wewenang mencatat data aset.');
        }

        $tervalidasi = validator($data, [
            'kategori_aset_id' => ['required', 'integer', Rule::exists('kategori_aset', 'id')->where('aktif', true)],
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
            $kategori = KategoriAset::findOrFail((int) $tervalidasi['kategori_aset_id']);
            $tanggalPerolehan = Carbon::parse($tervalidasi['tanggal_perolehan']);

            $pjId = ! empty($tervalidasi['penanggung_jawab_id']) ? (int) $tervalidasi['penanggung_jawab_id'] : null;
            $pjNama = isset($tervalidasi['penanggung_jawab_nama']) && trim((string) $tervalidasi['penanggung_jawab_nama']) !== ''
                ? trim((string) $tervalidasi['penanggung_jawab_nama'])
                : null;

            if ($pjId !== null && $pjNama === null) {
                $pjNama = User::find($pjId)?->name;
            }

            $nomorAset = $this->penomoran->berikutnyaTersedia(
                'aset',
                fn (string $nomor) => Aset::where('nomor_aset', $nomor)->exists(),
                $tanggalPerolehan,
                ['kode' => strtoupper($kategori->kode)],
            );

            $atribut = $this->denganPembuat([
                'nomor_aset' => $nomorAset,
                'kategori_aset_id' => $kategori->id,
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
                'tanggal_perolehan' => $tanggalPerolehan->toDateString(),
                'nilai_perolehan' => (int) $tervalidasi['nilai_perolehan'],
                'umur_ekonomis_bulan' => (int) $kategori->umur_ekonomis_bulan,
                'nilai_residu_persen' => (int) $kategori->nilai_residu_persen,
                'lokasi' => trim((string) $tervalidasi['lokasi']),
                'keterangan' => isset($tervalidasi['keterangan']) && trim((string) $tervalidasi['keterangan']) !== ''
                    ? trim((string) $tervalidasi['keterangan'])
                    : null,
                'status' => Aset::STATUS_AKTIF,
            ]);

            $aset = Aset::create($atribut);

            $berkasUpdate = [];
            if (($data['foto'] ?? null) instanceof UploadedFile) {
                $berkasFoto = $this->berkasService->unggah($data['foto'], 'aset', [
                    'entitas_tipe' => Aset::class,
                    'entitas_id' => $aset->id,
                    'bidang_kode' => 'umum',
                    'izinkan_publik_bertanda_tangan' => false,
                ]);
                $berkasUpdate['berkas_foto_id'] = $berkasFoto->id;
            }

            if (($data['bukti'] ?? null) instanceof UploadedFile) {
                $berkasBukti = $this->berkasService->unggah($data['bukti'], 'aset', [
                    'entitas_tipe' => Aset::class,
                    'entitas_id' => $aset->id,
                    'bidang_kode' => 'umum',
                    'izinkan_publik_bertanda_tangan' => false,
                ]);
                $berkasUpdate['berkas_bukti_id'] = $berkasBukti->id;
            }

            if ($berkasUpdate !== []) {
                $aset->update($berkasUpdate);
            }

            $segar = $aset->fresh(['kategori', 'kondisi', 'bidang', 'penanggungJawab', 'berkasFoto', 'berkasBukti']);

            $this->catatAudit(
                'buat',
                Aset::class,
                $aset->id,
                null,
                $segar->only([
                    'nomor_aset',
                    'kategori_aset_id',
                    'kondisi_id',
                    'bidang_id',
                    'penanggung_jawab_id',
                    'penanggung_jawab_nama',
                    'nama',
                    'tanggal_perolehan',
                    'nilai_perolehan',
                    'umur_ekonomis_bulan',
                    'nilai_residu_persen',
                    'lokasi',
                    'berkas_foto_id',
                    'berkas_bukti_id',
                    'status',
                ]),
            );

            return $segar;
        });
    }
}
