<?php

namespace App\Actions\Keuangan;

use App\Actions\Action;
use App\Models\Coa;
use App\Models\Concerns\MencatatAudit;
use App\Models\DanaKelompok;
use App\Services\Keuangan\AksesKeuanganService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class SimpanCoa extends Action
{
    use MencatatAudit;

    public function __construct(private readonly AksesKeuanganService $akses) {}

    public function jalankan(array $data): Coa
    {
        $this->akses->pastikanBolehKelola(Auth::user());

        $id = ! empty($data['id']) ? (int) $data['id'] : null;
        $data['kode'] = strtoupper(trim((string) ($data['kode'] ?? '')));

        $tervalidasi = validator($data, [
            'kode' => ['required', 'string', 'max:32', Rule::unique('coa', 'kode')->ignore($id)],
            'nama' => ['required', 'string', 'max:160'],
            'parent_id' => ['nullable', 'integer', 'exists:coa,id'],
            'tipe' => ['required', Rule::in(Coa::TIPE)],
            'sub_tipe' => ['nullable', 'string', 'max:48'],
            'posisi_normal' => ['required', Rule::in(Coa::POSISI_NORMAL)],
            'dana_kelompok_id' => ['nullable', 'integer', 'exists:dana_kelompok,id'],
            'kelompok_psak' => ['nullable', Rule::in(Coa::KELOMPOK_PSAK)],
            'kategori_arus_kas' => ['nullable', Rule::in(Coa::KATEGORI_ARUS_KAS)],
            'bisa_diposting' => ['required', 'boolean'],
            'urutan' => ['nullable', 'integer', 'min:0', 'max:999999'],
            'keterangan' => ['nullable', 'string', 'max:1000'],
        ])->validate();

        $eksisting = $id ? Coa::findOrFail($id) : null;

        if ($eksisting && $eksisting->is_sistem) {
            if ($tervalidasi['kode'] !== $eksisting->kode) {
                throw ValidationException::withMessages([
                    'kode' => 'Kode akun bawaan sistem tidak dapat diubah.',
                ]);
            }

            if ($tervalidasi['tipe'] !== $eksisting->tipe) {
                throw ValidationException::withMessages([
                    'tipe' => 'Tipe akun bawaan sistem tidak dapat diubah.',
                ]);
            }
        }

        $level = 1;
        $parentId = ! empty($tervalidasi['parent_id']) ? (int) $tervalidasi['parent_id'] : null;

        if ($parentId !== null) {
            if ($eksisting && $parentId === $eksisting->id) {
                throw ValidationException::withMessages([
                    'parent_id' => 'Akun tidak dapat menjadi induk bagi dirinya sendiri.',
                ]);
            }

            $parent = Coa::findOrFail($parentId);

            if ($parent->bisa_diposting) {
                throw ValidationException::withMessages([
                    'parent_id' => 'Akun detail (bisa diposting) tidak dapat dipilih sebagai induk.',
                ]);
            }

            if ($parent->level >= 4) {
                throw ValidationException::withMessages([
                    'parent_id' => 'Kedalaman hierarki COA dibatasi maksimal 4 tingkat.',
                ]);
            }

            if ($eksisting && $this->adalahKeturunan($eksisting->id, $parent->id)) {
                throw ValidationException::withMessages([
                    'parent_id' => 'Induk yang dipilih merupakan sub-akun dari akun ini.',
                ]);
            }

            $level = $parent->level + 1;
        }

        if ($eksisting && (bool) $tervalidasi['bisa_diposting']) {
            $punyaAnakAktif = $eksisting->children()->where('aktif', true)->exists();
            if ($punyaAnakAktif) {
                throw ValidationException::withMessages([
                    'bisa_diposting' => 'Akun yang masih memiliki sub-akun aktif tidak dapat ditandai sebagai akun detail.',
                ]);
            }
        }

        $kelompokPsak = $tervalidasi['kelompok_psak'] ?? null;
        if (! $kelompokPsak) {
            $kelompokPsak = self::turunkanKelompokPsak(
                ! empty($tervalidasi['dana_kelompok_id']) ? (int) $tervalidasi['dana_kelompok_id'] : null
            );
        }

        $atribut = [
            'kode' => $tervalidasi['kode'],
            'nama' => trim((string) $tervalidasi['nama']),
            'parent_id' => $parentId,
            'level' => $level,
            'tipe' => $tervalidasi['tipe'],
            'sub_tipe' => ! empty($tervalidasi['sub_tipe']) ? trim((string) $tervalidasi['sub_tipe']) : null,
            'posisi_normal' => $tervalidasi['posisi_normal'],
            'dana_kelompok_id' => ! empty($tervalidasi['dana_kelompok_id']) ? (int) $tervalidasi['dana_kelompok_id'] : null,
            'kelompok_psak' => $kelompokPsak,
            'kategori_arus_kas' => ! empty($tervalidasi['kategori_arus_kas']) ? $tervalidasi['kategori_arus_kas'] : null,
            'bisa_diposting' => (bool) $tervalidasi['bisa_diposting'],
            'urutan' => isset($tervalidasi['urutan']) ? (int) $tervalidasi['urutan'] : (($eksisting?->urutan) ?? 0),
            'keterangan' => ! empty($tervalidasi['keterangan']) ? trim((string) $tervalidasi['keterangan']) : null,
        ];

        return DB::transaction(function () use ($eksisting, $atribut): Coa {
            if ($eksisting) {
                $lama = $eksisting->only(array_keys($atribut));
                $eksisting->update($atribut);
                $this->catatAudit('ubah', Coa::class, $eksisting->id, $lama, $atribut);

                return $eksisting->fresh();
            }

            $baru = Coa::create($this->denganPembuat([
                ...$atribut,
                'is_sistem' => false,
                'aktif' => true,
            ]));
            $this->catatAudit('buat', Coa::class, $baru->id, null, $atribut);

            return $baru;
        });
    }

    public static function turunkanKelompokPsak(?int $danaKelompokId): string
    {
        if (! $danaKelompokId) {
            return 'umum';
        }

        $kode = DanaKelompok::whereKey($danaKelompokId)->value('kode');

        return match (strtoupper((string) $kode)) {
            'ZAKAT' => 'zakat',
            'INFAK', 'DSKL', 'CSR' => 'infak',
            'AMIL' => 'amil',
            'NONHALAL' => 'nonhalal',
            default => 'umum',
        };
    }

    private function adalahKeturunan(int $calonIndukId, int $nodeId): bool
    {
        $saatIni = Coa::select(['id', 'parent_id'])->find($nodeId);
        $kunjungan = 0;

        while ($saatIni && $saatIni->parent_id !== null && $kunjungan < 10) {
            if ((int) $saatIni->parent_id === $calonIndukId) {
                return true;
            }
            $saatIni = Coa::select(['id', 'parent_id'])->find($saatIni->parent_id);
            $kunjungan++;
        }

        return false;
    }
}
