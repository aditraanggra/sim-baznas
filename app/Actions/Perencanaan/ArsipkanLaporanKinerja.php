<?php

namespace App\Actions\Perencanaan;

use App\Models\DokumenArsip;
use App\Models\LaporanKinerja;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ArsipkanLaporanKinerja extends PerencanaanAction
{
    public function jalankan(array $data): LaporanKinerja
    {
        $tervalidasi = validator($data, [
            'id' => ['required', 'integer', 'exists:laporan_kinerja,id'],
            'alasan' => ['required', 'string', 'min:5', 'max:1000'],
        ], [
            'alasan.required' => 'Alasan pengarsipan wajib diisi.',
            'alasan.min' => 'Alasan pengarsipan minimal 5 karakter.',
        ])->validate();

        return DB::transaction(function () use ($tervalidasi): LaporanKinerja {
            $laporan = LaporanKinerja::lockForUpdate()->findOrFail((int) $tervalidasi['id']);

            if ($laporan->status === LaporanKinerja::STATUS_DIARSIPKAN) {
                throw ValidationException::withMessages([
                    'status' => 'Laporan Kinerja ini sudah berada pada status diarsipkan.',
                ]);
            }

            if ($laporan->status === LaporanKinerja::STATUS_DRAFT) {
                $this->pastikanAksi('update', 'Anda tidak memiliki izin untuk mengarsipkan draf Laporan Kinerja.');
            } else {
                $this->pastikanAksi('approve', 'Anda tidak memiliki izin untuk mengarsipkan Laporan Kinerja yang telah disahkan.');
            }

            $nilaiLama = $laporan->only(['status', 'diarsipkan_oleh', 'diarsipkan_at', 'alasan_arsip']);

            $laporan->update([
                'status' => LaporanKinerja::STATUS_DIARSIPKAN,
                'diarsipkan_oleh' => Auth::id(),
                'diarsipkan_at' => now(),
                'alasan_arsip' => trim($tervalidasi['alasan']),
            ]);

            if ($laporan->dokumen_arsip_id !== null) {
                $arsip = DokumenArsip::lockForUpdate()->find($laporan->dokumen_arsip_id);
                if ($arsip && $arsip->status === DokumenArsip::STATUS_DISAHKAN) {
                    $arsipLama = $arsip->only(['status', 'dicabut_oleh', 'dicabut_at', 'alasan_cabut']);
                    $arsip->update([
                        'status' => DokumenArsip::STATUS_DICABUT,
                        'dicabut_oleh' => Auth::id(),
                        'dicabut_at' => now(),
                        'alasan_cabut' => trim($tervalidasi['alasan']),
                    ]);
                    $this->catatAudit(
                        'cabut',
                        DokumenArsip::class,
                        $arsip->id,
                        $arsipLama,
                        $arsip->fresh()->only(['status', 'dicabut_oleh', 'dicabut_at', 'alasan_cabut']),
                        trim($tervalidasi['alasan']),
                    );
                }
            }

            $this->catatAudit(
                'arsipkan',
                LaporanKinerja::class,
                $laporan->id,
                $nilaiLama,
                $laporan->fresh()->only(['status', 'diarsipkan_oleh', 'diarsipkan_at', 'alasan_arsip']),
                trim($tervalidasi['alasan']),
            );

            return $laporan->fresh();
        });
    }
}
