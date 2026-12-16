<?php

namespace App\Actions\Keuangan;

use App\Actions\Action;
use App\Models\Coa;
use App\Models\Concerns\MencatatAudit;
use App\Models\ImportJob;
use App\Models\ImportRow;
use App\Services\Keuangan\AksesKeuanganService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class TerapkanImporCoa extends Action
{
    use MencatatAudit;

    public function __construct(private readonly AksesKeuanganService $akses) {}

    public function jalankan(array $data): ImportJob
    {
        $this->akses->pastikanBolehKelola(Auth::user());

        $tervalidasi = validator($data, [
            'token' => ['required', 'string'],
        ])->validate();

        $payload = Cache::get("impor_coa:{$tervalidasi['token']}");
        if (! is_array($payload) || (int) ($payload['user_id'] ?? 0) !== (int) Auth::id()) {
            throw ValidationException::withMessages([
                'token' => 'Sesi pratinjau impor COA sudah kedaluwarsa. Unggah ulang berkas Excel.',
            ]);
        }

        $semuaBaris = $payload['baris'] ?? [];
        if ($semuaBaris === []) {
            throw ValidationException::withMessages([
                'token' => 'Tidak ada baris data pada sesi pratinjau impor.',
            ]);
        }

        $job = DB::transaction(function () use ($payload, $semuaBaris): ImportJob {
            $job = ImportJob::create([
                'user_id' => Auth::id(),
                'jenis' => 'coa',
                'nama_berkas' => $payload['nama_berkas'],
                'path' => $payload['path'],
                'status' => 'proses',
                'total_baris' => count($semuaBaris),
                'mulai_pada' => now(),
            ]);

            $barisValid = [];
            $barisGalat = [];
            foreach ($semuaBaris as $b) {
                if (($b['aksi'] ?? 'galat') === 'galat' || ! empty($b['galat'])) {
                    $barisGalat[] = $b;
                } else {
                    $barisValid[] = $b;
                }
            }

            // Urutkan agar akun induk selalu dibuat lebih dulu sebelum anaknya
            $terurut = $this->urutkanTopologis($barisValid);
            $sukses = 0;

            foreach ($terurut as $b) {
                $row = $b['data'];
                $galatSimpan = [];

                $parentId = null;
                $level = 1;
                if (! empty($row['kode_induk'])) {
                    $induk = Coa::withTrashed()->where('kode', $row['kode_induk'])->first();
                    if (! $induk || $induk->bisa_diposting || $induk->level >= 4) {
                        $galatSimpan = ["Akun induk '{$row['kode_induk']}' tidak valid atau bukan akun induk."];
                    } else {
                        $parentId = $induk->id;
                        $level = $induk->level + 1;
                    }
                }

                if ($galatSimpan === []) {
                    $eksisting = Coa::withTrashed()->where('kode', $row['kode'])->first();

                    Coa::withTrashed()->updateOrCreate(
                        ['kode' => $row['kode']],
                        [
                            'nama' => $row['nama'],
                            'parent_id' => $parentId,
                            'level' => $level,
                            'tipe' => $eksisting && $eksisting->is_sistem ? $eksisting->tipe : $row['tipe'],
                            'sub_tipe' => $row['sub_tipe'],
                            'posisi_normal' => $row['posisi_normal'],
                            'dana_kelompok_id' => $row['dana_kelompok_id'],
                            'kelompok_psak' => $row['kelompok_psak'],
                            'kategori_arus_kas' => $row['kategori_arus_kas'],
                            'bisa_diposting' => (bool) $row['bisa_diposting'],
                            'is_sistem' => $eksisting?->is_sistem ?? false,
                            'urutan' => (int) ($row['urutan'] ?? 0),
                            'keterangan' => $row['keterangan'],
                            'aktif' => true,
                            'deleted_at' => null,
                            'created_by' => $eksisting?->created_by ?? Auth::id(),
                        ],
                    );

                    $sukses++;
                }

                ImportRow::updateOrCreate(
                    ['jenis' => 'coa', 'kunci' => $b['kunci']],
                    [
                        'jenis' => 'coa',
                        'import_job_id' => $job->id,
                        'nomor_baris' => $b['nomor'],
                        'status' => $galatSimpan === [] ? 'valid' : 'galat',
                        'galat' => $galatSimpan ?: null,
                        'data' => $row,
                    ],
                );
            }

            foreach ($barisGalat as $b) {
                ImportRow::updateOrCreate(
                    ['jenis' => 'coa', 'kunci' => $b['kunci']],
                    [
                        'jenis' => 'coa',
                        'import_job_id' => $job->id,
                        'nomor_baris' => $b['nomor'],
                        'status' => 'galat',
                        'galat' => $b['galat'],
                        'data' => $b['data'],
                    ],
                );
            }

            $job->update([
                'status' => 'selesai',
                'baris_sukses' => $sukses,
                'baris_gagal' => count($semuaBaris) - $sukses,
                'ringkasan' => ['jenis' => 'coa', 'total' => count($semuaBaris), 'sukses' => $sukses],
                'selesai_pada' => now(),
            ]);

            $this->catatAudit('impor_coa', ImportJob::class, $job->id, null, [
                'nama_berkas' => $job->nama_berkas,
                'total_baris' => $job->total_baris,
                'baris_sukses' => $sukses,
                'baris_gagal' => count($semuaBaris) - $sukses,
            ]);

            return $job->fresh('rows');
        });

        Cache::forget("impor_coa:{$tervalidasi['token']}");

        return $job;
    }

    /**
     * @param  list<array<string, mixed>>  $baris
     * @return list<array<string, mixed>>
     */
    private function urutkanTopologis(array $baris): array
    {
        $tersisa = $baris;
        $terurut = [];
        $sudahAda = [];

        $maksPass = count($baris) + 1;
        for ($pass = 0; $pass < $maksPass && $tersisa !== []; $pass++) {
            $sisaBerikut = [];
            foreach ($tersisa as $b) {
                $induk = $b['data']['kode_induk'] ?? null;
                if ($induk === null || isset($sudahAda[$induk]) || Coa::where('kode', $induk)->exists()) {
                    $terurut[] = $b;
                    $sudahAda[$b['data']['kode']] = true;
                } else {
                    $sisaBerikut[] = $b;
                }
            }
            if (count($sisaBerikut) === count($tersisa)) {
                $terurut = [...$terurut, ...$sisaBerikut];
                break;
            }
            $tersisa = $sisaBerikut;
        }

        return $terurut;
    }
}
