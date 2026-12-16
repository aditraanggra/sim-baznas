<?php

namespace App\Actions\Perencanaan;

use App\Models\PlottingPengendalian;
use App\Models\PlottingPengendalianPeriode;
use App\Models\PosAnggaran;
use App\Models\TahunAnggaran;
use App\Services\Perencanaan\PlottingPengendalianService;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class SimpanPlottingPengendalian extends PerencanaanAction
{
    /**
     * Menyimpan plotting 1 sel (tahun, bulan, pos_anggaran_id) atau batch 12 bulan untuk 1 pos.
     *
     * @return list<PlottingPengendalian>
     */
    public function jalankan(array $data): array
    {
        $user = Auth::user();
        if (! $user || ! $user->hasAnyRole(PlottingPengendalianService::PERAN_KELOLA)) {
            throw new AuthorizationException('Hanya Staff Perencanaan, Kabag PKP, atau Admin yang berwenang mengisi atau mengubah Plotting (Pengendalian).');
        }

        $modeBatch = is_array($data['bulanan'] ?? null);

        $aturan = [
            'tahun' => ['required', 'integer', 'min:2000', 'max:2100'],
            'pos_anggaran_id' => ['required', 'integer', 'exists:pos_anggaran,id'],
        ];

        if ($modeBatch) {
            $aturan['bulanan'] = ['required', 'array', 'min:1', 'max:12'];
            $aturan['bulanan.*.bulan'] = ['required', 'integer', 'min:1', 'max:12', 'distinct'];
            $aturan['bulanan.*.nilai'] = ['required', 'integer'];
            $aturan['bulanan.*.catatan'] = ['nullable', 'string', 'max:1000'];
        } else {
            $aturan['bulan'] = ['required', 'integer', 'min:1', 'max:12'];
            $aturan['nilai'] = ['required', 'integer'];
            $aturan['catatan'] = ['nullable', 'string', 'max:1000'];
        }

        $tervalidasi = validator($data, $aturan)->validate();
        $tahun = (int) $tervalidasi['tahun'];
        $posId = (int) $tervalidasi['pos_anggaran_id'];

        $tahunAnggaran = TahunAnggaran::where('tahun', $tahun)->first();
        if ($tahunAnggaran && $tahunAnggaran->isTutup()) {
            throw ValidationException::withMessages([
                'tahun' => "Tahun anggaran {$tahun} telah ditutup. Nilai plotting tidak dapat diubah.",
            ]);
        }

        $pos = PosAnggaran::findOrFail($posId);
        if (! $pos->aktif) {
            throw ValidationException::withMessages([
                'pos_anggaran_id' => 'Pos anggaran yang dipilih sudah tidak aktif.',
            ]);
        }
        if ($pos->agregasi !== 'input_langsung') {
            throw ValidationException::withMessages([
                'pos_anggaran_id' => 'Pos induk (jumlah subpos) dihitung otomatis dan tidak dapat diisi langsung.',
            ]);
        }

        $daftarInput = $modeBatch
            ? $tervalidasi['bulanan']
            : [[
                'bulan' => (int) $tervalidasi['bulan'],
                'nilai' => (int) $tervalidasi['nilai'],
                'catatan' => $tervalidasi['catatan'] ?? null,
            ]];

        $bulanTerkunci = PlottingPengendalianPeriode::query()
            ->where('tahun', $tahun)
            ->whereIn('bulan', collect($daftarInput)->pluck('bulan')->all())
            ->where('terkunci', true)
            ->pluck('bulan')
            ->map(fn ($b) => (int) $b)
            ->all();

        $eksistingMap = PlottingPengendalian::query()
            ->where('tahun', $tahun)
            ->where('pos_anggaran_id', $posId)
            ->whereIn('bulan', collect($daftarInput)->pluck('bulan')->all())
            ->get()
            ->keyBy('bulan');

        foreach ($daftarInput as $idx => $item) {
            $bulan = (int) $item['bulan'];
            $nilai = (int) $item['nilai'];
            $catatan = trim((string) ($item['catatan'] ?? ''));
            $eksisting = $eksistingMap->get($bulan);

            if (in_array($bulan, $bulanTerkunci, true)) {
                $nilaiLama = $eksisting ? (int) $eksisting->nilai : 0;
                $catatanLama = trim((string) ($eksisting?->catatan ?? ''));
                if ($modeBatch && $eksisting && $nilai === $nilaiLama && $catatan === $catatanLama) {
                    continue;
                }
                if ($modeBatch && ! $eksisting && $nilai === 0 && $catatan === '') {
                    continue;
                }

                throw ValidationException::withMessages([
                    'bulan' => "Periode plotting bulan {$bulan} tahun {$tahun} sudah terkunci dan tidak dapat diubah.",
                ]);
            }

            if ($nilai < 0 && $catatan === '') {
                $field = $modeBatch ? "bulanan.{$idx}.catatan" : 'catatan';
                throw ValidationException::withMessages([
                    $field => 'Nilai plotting negatif wajib menyertakan catatan penjelasan.',
                ]);
            }
        }

        return DB::transaction(function () use ($daftarInput, $bulanTerkunci, $eksistingMap, $tahun, $posId): array {
            $hasil = [];

            foreach ($daftarInput as $item) {
                $bulan = (int) $item['bulan'];
                $nilai = (int) $item['nilai'];
                $catatan = trim((string) ($item['catatan'] ?? ''));
                $catatanSimpan = $catatan !== '' ? $catatan : null;
                $eksisting = $eksistingMap->get($bulan);

                if (in_array($bulan, $bulanTerkunci, true)) {
                    if ($eksisting) {
                        $hasil[] = $eksisting;
                    }

                    continue;
                }

                $sebelumnya = $eksisting ? $eksisting->toArray() : null;
                $model = $eksisting ?? new PlottingPengendalian([
                    'tahun' => $tahun,
                    'bulan' => $bulan,
                    'pos_anggaran_id' => $posId,
                ]);

                if (! $model->exists) {
                    $model->fill($this->denganPembuat([]));
                }

                $nilaiLama = $model->exists ? (int) $model->nilai : null;
                $catatanLama = $model->exists ? $model->catatan : null;

                if ($model->exists && $nilaiLama === $nilai && $catatanLama === $catatanSimpan) {
                    $hasil[] = $model;

                    continue;
                }

                $model->nilai = $nilai;
                $model->catatan = $catatanSimpan;
                $model->save();

                $this->catatAudit(
                    $sebelumnya ? 'ubah_plotting' : 'tambah_plotting',
                    PlottingPengendalian::class,
                    $model->id,
                    $sebelumnya,
                    $model->fresh()->toArray(),
                    $catatanSimpan
                );

                $hasil[] = $model;
            }

            return $hasil;
        });
    }
}
