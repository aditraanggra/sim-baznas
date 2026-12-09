<?php

namespace App\Actions\Perencanaan;

use App\Models\LaporanKinerja;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class BuatRevisiLaporanKinerja extends PerencanaanAction
{
    public function jalankan(array $data): LaporanKinerja
    {
        $this->pastikanAksi('create', 'Anda tidak memiliki izin untuk membuat revisi Laporan Kinerja.');

        $tervalidasi = validator($data, [
            'id' => ['required', 'integer', 'exists:laporan_kinerja,id'],
        ])->validate();

        return DB::transaction(function () use ($tervalidasi): LaporanKinerja {
            $sumber = LaporanKinerja::lockForUpdate()->findOrFail((int) $tervalidasi['id']);

            if ($sumber->status !== LaporanKinerja::STATUS_DISAHKAN) {
                throw ValidationException::withMessages([
                    'status' => 'Versi revisi hanya dapat dibuat dari Laporan Kinerja yang sudah disahkan.',
                ]);
            }

            $akarId = $sumber->induk_versi_id ?? $sumber->id;

            $draftTerbuka = LaporanKinerja::query()
                ->where(function ($q) use ($akarId): void {
                    $q->where('id', $akarId)
                        ->orWhere('induk_versi_id', $akarId);
                })
                ->where('status', LaporanKinerja::STATUS_DRAFT)
                ->exists();

            if ($draftTerbuka) {
                throw ValidationException::withMessages([
                    'status' => 'Sudah ada draf revisi yang sedang dibuka untuk laporan ini. Selesaikan atau arsipkan draf tersebut lebih dulu.',
                ]);
            }

            $maksVersi = (int) LaporanKinerja::query()
                ->where(function ($q) use ($akarId): void {
                    $q->where('id', $akarId)
                        ->orWhere('induk_versi_id', $akarId);
                })
                ->max('versi');

            $versiBaru = max($sumber->versi, $maksVersi) + 1;

            $revisi = LaporanKinerja::create([
                'jenis' => $sumber->jenis,
                'tahun_anggaran_id' => $sumber->tahun_anggaran_id,
                'tahun_mulai' => $sumber->tahun_mulai,
                'tahun_selesai' => $sumber->tahun_selesai,
                'judul' => $sumber->judul,
                'versi' => $versiBaru,
                'induk_versi_id' => $akarId,
                'status' => LaporanKinerja::STATUS_DRAFT,
                'ringkasan_eksekutif' => $sumber->ringkasan_eksekutif,
                'analisis_capaian' => $sumber->analisis_capaian,
                'kendala_tindak_lanjut' => $sumber->kendala_tindak_lanjut,
                'dibuat_oleh' => Auth::id(),
            ]);

            $this->catatAudit(
                'revisi',
                LaporanKinerja::class,
                $revisi->id,
                ['sumber_id' => $sumber->id, 'sumber_versi' => $sumber->versi],
                $revisi->only(['uuid', 'jenis', 'tahun_mulai', 'tahun_selesai', 'judul', 'versi', 'induk_versi_id', 'status']),
            );

            return $revisi;
        });
    }
}
