<?php

namespace App\Actions\Distribusi;

use App\Actions\Action;
use App\Models\Concerns\MencatatAudit;
use App\Models\Desa;
use App\Models\Pemohon;
use App\Models\User;
use App\Services\IdentitasPribadiService;
use App\Services\PenomoranService;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class SimpanPemohon extends Action
{
    use MencatatAudit;

    public function __construct(
        private readonly IdentitasPribadiService $identitas,
        private readonly PenomoranService $penomoran,
    ) {}

    /**
     * @return list<array{id: int, kode: string, nama: string, nik_masked: string|null, telepon: string|null, alasan: string}>
     */
    public function cekKemungkinanDuplikat(?string $nik, ?string $telepon, ?int $ignoreId = null): array
    {
        $nikHash = $this->identitas->hashPencarian($nik);
        $telpNorm = $this->identitas->normalisasiTelepon($telepon);

        if ($nikHash === null && $telpNorm === null) {
            return [];
        }

        return Pemohon::query()
            ->when($ignoreId !== null, fn ($q) => $q->where('id', '!=', $ignoreId))
            ->where(function ($q) use ($nikHash, $telpNorm): void {
                if ($nikHash !== null) {
                    $q->orWhere('nik_hash', $nikHash);
                }
                if ($telpNorm !== null) {
                    $q->orWhere('telepon_norm', $telpNorm);
                }
            })
            ->limit(5)
            ->get()
            ->map(function (Pemohon $p) use ($nikHash, $telpNorm): array {
                $alasan = [];
                if ($nikHash !== null && $p->nik_hash === $nikHash) {
                    $alasan[] = 'NIK sama';
                }
                if ($telpNorm !== null && $p->telepon_norm === $telpNorm) {
                    $alasan[] = 'Telepon sama';
                }

                return [
                    'id' => $p->id,
                    'kode' => $p->kode,
                    'nama' => $p->nama,
                    'nik_masked' => $p->nik_masked,
                    'telepon' => $p->telepon,
                    'alasan' => implode(' & ', $alasan),
                ];
            })
            ->all();
    }

    public function jalankan(array $data): Pemohon
    {
        $id = isset($data['id']) && $data['id'] !== '' ? (int) $data['id'] : null;

        foreach (['telepon', 'nik', 'nik_pj', 'nama', 'hubungan', 'alamat', 'penanggung_jawab', 'jenis_kelamin_pj', 'alamat_pj'] as $k) {
            if (array_key_exists($k, $data) && is_string($data[$k]) && trim($data[$k]) === '') {
                $data[$k] = null;
            }
        }

        $tervalidasi = validator($data, [
            'id' => ['nullable', 'integer', 'exists:pemohon,id'],
            'kode' => ['nullable', 'string', 'max:32', Rule::unique('pemohon', 'kode')->ignore($id)],
            'jenis' => ['required', Rule::in(['perorangan', 'lembaga', 'kegiatan_baznas'])],
            'nama' => ['required_unless:jenis,kegiatan_baznas', 'nullable', 'string', 'max:160'],
            'nik' => ['nullable', 'digits:16'],
            'telepon' => ['nullable', 'string', 'max:32', 'regex:/^[0-9]+$/'],
            'hubungan' => ['nullable', 'string', 'max:100'],
            'alamat' => ['nullable', 'string', 'max:500'],
            'kecamatan_id' => ['nullable', 'integer', 'exists:kecamatan,id'],
            'desa_id' => ['nullable', 'integer', 'exists:desa,id'],
            'user_id' => ['required_if:jenis,kegiatan_baznas', 'nullable', 'integer', 'exists:users,id'],
            'penanggung_jawab' => ['nullable', 'string', 'max:160'],
            'nik_pj' => ['nullable', 'digits:16'],
            'jenis_kelamin_pj' => ['nullable', Rule::in(['L', 'P'])],
            'alamat_pj' => ['nullable', 'string', 'max:500'],
            'kecamatan_pj_id' => ['nullable', 'integer', 'exists:kecamatan,id'],
            'desa_pj_id' => ['nullable', 'integer', 'exists:desa,id'],
            'aktif' => ['nullable', 'boolean'],
        ])->validate();

        $nikBaru = $this->identitas->bersihkanDigit($tervalidasi['nik'] ?? null);
        $nikHash = $nikBaru !== '' ? $this->identitas->hashPencarian($nikBaru) : null;

        if ($nikHash !== null) {
            $duplikatNik = Pemohon::query()
                ->when($id !== null, fn ($q) => $q->where('id', '!=', $id))
                ->where('nik_hash', $nikHash)
                ->first();

            if ($duplikatNik) {
                throw ValidationException::withMessages([
                    'nik' => "NIK sudah terdaftar atas nama pemohon {$duplikatNik->nama} ({$duplikatNik->kode}).",
                ]);
            }
        }

        $nikPjBaru = $this->identitas->bersihkanDigit($tervalidasi['nik_pj'] ?? null);
        $nikPjHash = $nikPjBaru !== '' ? $this->identitas->hashPencarian($nikPjBaru) : null;

        return DB::transaction(function () use ($id, $tervalidasi, $nikBaru, $nikHash, $nikPjBaru, $nikPjHash): Pemohon {
            $pemohon = $id ? Pemohon::lockForUpdate()->findOrFail($id) : new Pemohon;
            $lama = $id ? $pemohon->only([
                'kode', 'jenis', 'nama', 'nik_masked', 'telepon', 'hubungan', 'alamat', 'kecamatan_id', 'desa_id',
                'user_id', 'penanggung_jawab', 'nik_pj_masked', 'jenis_kelamin_pj', 'alamat_pj', 'kecamatan_pj_id', 'desa_pj_id', 'aktif',
            ]) : null;

            $jenis = $tervalidasi['jenis'];
            $userId = $jenis === 'kegiatan_baznas' && ! empty($tervalidasi['user_id']) ? (int) $tervalidasi['user_id'] : null;
            $nama = trim((string) ($tervalidasi['nama'] ?? ''));

            if ($jenis === 'kegiatan_baznas' && $userId !== null && $nama === '') {
                $nama = User::findOrFail($userId)->name;
            }

            $desaId = ! empty($tervalidasi['desa_id']) ? (int) $tervalidasi['desa_id'] : null;
            $kecamatanId = ! empty($tervalidasi['kecamatan_id']) ? (int) $tervalidasi['kecamatan_id'] : null;
            if ($desaId && ! $kecamatanId) {
                $kecamatanId = Desa::find($desaId)?->kecamatan_id;
            }

            $desaPjId = ! empty($tervalidasi['desa_pj_id']) ? (int) $tervalidasi['desa_pj_id'] : null;
            $kecamatanPjId = ! empty($tervalidasi['kecamatan_pj_id']) ? (int) $tervalidasi['kecamatan_pj_id'] : null;
            if ($desaPjId && ! $kecamatanPjId) {
                $kecamatanPjId = Desa::find($desaPjId)?->kecamatan_id;
            }

            $kode = ! empty($tervalidasi['kode'])
                ? strtoupper(trim((string) $tervalidasi['kode']))
                : ($pemohon->kode ?: $this->penomoran->berikutnya('pemohon'));

            $payload = [
                'kode' => $kode,
                'jenis' => $jenis,
                'nama' => $nama,
                'telepon' => $jenis === 'kegiatan_baznas' ? null : ($tervalidasi['telepon'] ?? null),
                'telepon_norm' => $jenis === 'kegiatan_baznas' ? null : $this->identitas->normalisasiTelepon($tervalidasi['telepon'] ?? null),
                'hubungan' => $tervalidasi['hubungan'] ?? null,
                'alamat' => $jenis === 'kegiatan_baznas' ? null : ($tervalidasi['alamat'] ?? null),
                'kecamatan_id' => $jenis === 'kegiatan_baznas' ? null : $kecamatanId,
                'desa_id' => $jenis === 'kegiatan_baznas' ? null : $desaId,
                'user_id' => $userId,
                'penanggung_jawab' => $jenis === 'lembaga' ? ($tervalidasi['penanggung_jawab'] ?? null) : null,
                'jenis_kelamin_pj' => $jenis === 'lembaga' ? ($tervalidasi['jenis_kelamin_pj'] ?? null) : null,
                'alamat_pj' => $jenis === 'lembaga' ? ($tervalidasi['alamat_pj'] ?? null) : null,
                'kecamatan_pj_id' => $jenis === 'lembaga' ? $kecamatanPjId : null,
                'desa_pj_id' => $jenis === 'lembaga' ? $desaPjId : null,
                'aktif' => $tervalidasi['aktif'] ?? ($pemohon->exists ? $pemohon->aktif : true),
            ];

            if ($nikBaru !== '') {
                $payload['nik_encrypted'] = $this->identitas->enkripsi($nikBaru);
                $payload['nik_hash'] = $nikHash;
                $payload['nik_masked'] = $this->identitas->maskNik($nikBaru);
            }

            if ($jenis === 'lembaga' && $nikPjBaru !== '') {
                $payload['nik_pj_encrypted'] = $this->identitas->enkripsi($nikPjBaru);
                $payload['nik_pj_hash'] = $nikPjHash;
                $payload['nik_pj_masked'] = $this->identitas->maskNik($nikPjBaru);
            }

            if (! $pemohon->exists) {
                $payload = $this->denganPembuat($payload);
            }

            $pemohon->fill($payload);
            $pemohon->save();

            $this->catatAudit(
                $id ? 'ubah' : 'buat',
                Pemohon::class,
                $pemohon->id,
                $lama,
                $pemohon->only([
                    'kode', 'jenis', 'nama', 'nik_masked', 'telepon', 'hubungan', 'alamat', 'kecamatan_id', 'desa_id',
                    'user_id', 'penanggung_jawab', 'nik_pj_masked', 'jenis_kelamin_pj', 'alamat_pj', 'kecamatan_pj_id', 'desa_pj_id', 'aktif',
                ]),
            );

            return $pemohon->fresh(['kecamatan', 'desa', 'kecamatanPj', 'desaPj', 'user']);
        });
    }
}
