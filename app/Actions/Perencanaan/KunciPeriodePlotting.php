<?php

namespace App\Actions\Perencanaan;

use App\Models\PlottingPengendalianPeriode;
use App\Models\TahunAnggaran;
use App\Services\Perencanaan\PlottingPengendalianService;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

class KunciPeriodePlotting extends PerencanaanAction
{
    public function jalankan(array $data): PlottingPengendalianPeriode
    {
        $user = Auth::user();
        if (! $user || ! $user->hasAnyRole(PlottingPengendalianService::PERAN_KUNCI)) {
            throw new AuthorizationException('Anda tidak memiliki izin untuk mengunci atau membuka kunci periode plotting.');
        }

        $tervalidasi = validator($data, [
            'tahun' => ['required', 'integer', 'min:2000', 'max:2100'],
            'bulan' => ['required', 'integer', 'min:1', 'max:12'],
            'terkunci' => ['required', 'boolean'],
            'alasan' => ['required_if:terkunci,false', 'nullable', 'string', 'max:500'],
        ], [
            'alasan.required_if' => 'Alasan wajib diisi saat membuka kunci periode plotting.',
        ])->validate();

        $tahun = (int) $tervalidasi['tahun'];
        $bulan = (int) $tervalidasi['bulan'];
        $terkunci = (bool) $tervalidasi['terkunci'];

        $tahunAnggaran = TahunAnggaran::where('tahun', $tahun)->first();
        if (! $terkunci && $tahunAnggaran && $tahunAnggaran->isTutup()) {
            throw ValidationException::withMessages([
                'tahun' => "Tahun anggaran {$tahun} telah ditutup. Periode plotting tidak dapat dibuka kuncinya.",
            ]);
        }

        $periode = PlottingPengendalianPeriode::firstOrNew([
            'tahun' => $tahun,
            'bulan' => $bulan,
        ]);

        $sebelumnya = $periode->exists ? $periode->toArray() : null;
        if (! $periode->exists) {
            $periode->fill($this->denganPembuat([]));
        }

        $periode->terkunci = $terkunci;
        $periode->dikunci_oleh = $user->id;
        $periode->dikunci_at = now();
        $periode->alasan_terakhir = trim((string) ($tervalidasi['alasan'] ?? '')) ?: ($terkunci ? 'Penguncian periode plotting bulanan' : null);
        $periode->save();

        $this->catatAudit(
            $terkunci ? 'kunci_plotting' : 'buka_kunci_plotting',
            PlottingPengendalianPeriode::class,
            $periode->id,
            $sebelumnya,
            $periode->fresh()->toArray(),
            $periode->alasan_terakhir
        );

        return $periode;
    }
}
