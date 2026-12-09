<?php

namespace App\Actions\Perencanaan;

use App\Models\LaporanKinerja;
use App\Models\TahunAnggaran;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class SimpanLaporanKinerja extends PerencanaanAction
{
    public function jalankan(array $data): LaporanKinerja
    {
        $id = isset($data['id']) && $data['id'] !== '' ? (int) $data['id'] : null;
        $this->pastikanAksi(
            $id ? 'update' : 'create',
            $id ? 'Anda tidak memiliki izin untuk mengubah Laporan Kinerja.' : 'Anda tidak memiliki izin untuk membuat Laporan Kinerja.',
        );

        $tervalidasi = validator($data, [
            'id' => ['nullable', 'integer', 'exists:laporan_kinerja,id'],
            'jenis' => ['required', 'string', 'in:tahunan,lima_tahunan'],
            'tahun_mulai' => ['required', 'integer', 'min:2000', 'max:2100'],
            'tahun_selesai' => ['nullable', 'integer', 'min:2000', 'max:2100'],
            'judul' => ['required', 'string', 'max:255'],
            'ringkasan_eksekutif' => ['nullable', 'string', 'max:20000'],
            'analisis_capaian' => ['nullable', 'string', 'max:20000'],
            'kendala_tindak_lanjut' => ['nullable', 'string', 'max:20000'],
        ], [
            'jenis.in' => 'Jenis laporan harus Tahunan atau Lima Tahunan.',
            'judul.required' => 'Judul Laporan Kinerja wajib diisi.',
        ])->validate();

        $jenis = $tervalidasi['jenis'];
        $tahunMulai = (int) $tervalidasi['tahun_mulai'];

        if ($jenis === LaporanKinerja::JENIS_TAHUNAN) {
            $tahunSelesai = $tahunMulai;
        } else {
            $tahunSelesai = ! empty($tervalidasi['tahun_selesai'])
                ? (int) $tervalidasi['tahun_selesai']
                : $tahunMulai + 4;

            if ($tahunSelesai !== $tahunMulai + 4) {
                throw ValidationException::withMessages([
                    'tahun_selesai' => 'Laporan 5 tahunan wajib mencakup rentang tepat 5 tahun, mis. '.$tahunMulai.'–'.($tahunMulai + 4).'.',
                ]);
            }
        }

        return DB::transaction(function () use ($tervalidasi, $id, $jenis, $tahunMulai, $tahunSelesai): LaporanKinerja {
            if ($id !== null) {
                $laporan = LaporanKinerja::lockForUpdate()->findOrFail($id);

                if ($laporan->status !== LaporanKinerja::STATUS_DRAFT) {
                    throw ValidationException::withMessages([
                        'status' => 'Laporan Kinerja yang sudah disahkan atau diarsipkan terkunci. Buat versi revisi untuk perubahan baru.',
                    ]);
                }

                $nilaiLama = $laporan->only([
                    'jenis',
                    'tahun_mulai',
                    'tahun_selesai',
                    'judul',
                    'ringkasan_eksekutif',
                    'analisis_capaian',
                    'kendala_tindak_lanjut',
                ]);

                $atributUpdate = [
                    'judul' => trim($tervalidasi['judul']),
                    'ringkasan_eksekutif' => $tervalidasi['ringkasan_eksekutif'] ?? null,
                    'analisis_capaian' => $tervalidasi['analisis_capaian'] ?? null,
                    'kendala_tindak_lanjut' => $tervalidasi['kendala_tindak_lanjut'] ?? null,
                ];

                if ($laporan->versi === 1) {
                    $atributUpdate['jenis'] = $jenis;
                    $atributUpdate['tahun_mulai'] = $tahunMulai;
                    $atributUpdate['tahun_selesai'] = $tahunSelesai;
                    $atributUpdate['tahun_anggaran_id'] = $jenis === LaporanKinerja::JENIS_TAHUNAN
                        ? TahunAnggaran::where('tahun', $tahunMulai)->value('id')
                        : null;
                }

                $laporan->update($atributUpdate);

                $this->catatAudit(
                    'ubah',
                    LaporanKinerja::class,
                    $laporan->id,
                    $nilaiLama,
                    $laporan->fresh()->only([
                        'jenis',
                        'tahun_mulai',
                        'tahun_selesai',
                        'judul',
                        'ringkasan_eksekutif',
                        'analisis_capaian',
                        'kendala_tindak_lanjut',
                    ]),
                );

                return $laporan->fresh();
            }

            $tahunAnggaranId = $jenis === LaporanKinerja::JENIS_TAHUNAN
                ? TahunAnggaran::where('tahun', $tahunMulai)->value('id')
                : null;

            $laporan = LaporanKinerja::create([
                'jenis' => $jenis,
                'tahun_anggaran_id' => $tahunAnggaranId,
                'tahun_mulai' => $tahunMulai,
                'tahun_selesai' => $tahunSelesai,
                'judul' => trim($tervalidasi['judul']),
                'versi' => 1,
                'status' => LaporanKinerja::STATUS_DRAFT,
                'ringkasan_eksekutif' => $tervalidasi['ringkasan_eksekutif'] ?? null,
                'analisis_capaian' => $tervalidasi['analisis_capaian'] ?? null,
                'kendala_tindak_lanjut' => $tervalidasi['kendala_tindak_lanjut'] ?? null,
                'dibuat_oleh' => Auth::id(),
            ]);

            $this->catatAudit(
                'buat',
                LaporanKinerja::class,
                $laporan->id,
                null,
                $laporan->only([
                    'uuid',
                    'jenis',
                    'tahun_mulai',
                    'tahun_selesai',
                    'judul',
                    'versi',
                    'status',
                ]),
            );

            return $laporan;
        });
    }
}
