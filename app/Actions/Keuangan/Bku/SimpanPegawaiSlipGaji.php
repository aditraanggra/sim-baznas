<?php

namespace App\Actions\Keuangan\Bku;

use App\Actions\Action;
use App\Models\BkuSlipGajiPegawai;
use App\Models\Concerns\MencatatAudit;
use App\Services\Keuangan\AksesKeuanganService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class SimpanPegawaiSlipGaji extends Action
{
    use MencatatAudit;

    public function __construct(
        private readonly AksesKeuanganService $akses,
    ) {}

    public function jalankan(array $data): BkuSlipGajiPegawai
    {
        $this->akses->pastikanBolehKelola(Auth::user());

        foreach (['gaji_pokok', 'tunj_pensiun', 'tunj_kes', 'tunj_tkn', 'bpjs_kes', 'bpjs_tkn', 'zakat', 'pensiun', 'pembiayaan_bjbs'] as $kol) {
            if (isset($data[$kol]) && $data[$kol] !== '') {
                $data[$kol] = round((float) str_replace(',', '.', (string) $data[$kol]), 6);
            } else {
                $data[$kol] = 0.0;
            }
        }

        $tervalidasi = validator($data, [
            'id' => ['nullable', 'integer', 'min:1'],
            'periode' => ['required', 'regex:/^\d{4}-(0[1-9]|1[0-2])$/'],
            'urut' => ['nullable', 'integer', 'min:0'],
            'nama' => ['required', 'string', 'max:150'],
            'jabatan' => ['nullable', 'string', 'max:150'],
            'divisi' => ['nullable', 'string', 'max:100'],
            'gaji_pokok' => ['required', 'numeric', 'min:0'],
            'tunj_pensiun' => ['required', 'numeric', 'min:0'],
            'tunj_kes' => ['required', 'numeric', 'min:0'],
            'tunj_tkn' => ['required', 'numeric', 'min:0'],
            'bpjs_kes' => ['required', 'numeric', 'min:0'],
            'bpjs_tkn' => ['required', 'numeric', 'min:0'],
            'zakat' => ['required', 'numeric', 'min:0'],
            'pensiun' => ['required', 'numeric', 'min:0'],
            'pembiayaan_bjbs' => ['required', 'numeric', 'min:0'],
        ])->validate();

        $id = ! empty($tervalidasi['id']) ? (int) $tervalidasi['id'] : null;
        $eksisting = $id ? BkuSlipGajiPegawai::findOrFail($id) : null;

        $atribut = [
            'nama' => trim($tervalidasi['nama']),
            'jabatan' => trim((string) ($tervalidasi['jabatan'] ?? '')),
            'divisi' => trim((string) ($tervalidasi['divisi'] ?? '')),
            'gaji_pokok' => round((float) $tervalidasi['gaji_pokok'], 6),
            'tunj_pensiun' => round((float) $tervalidasi['tunj_pensiun'], 6),
            'tunj_kes' => round((float) $tervalidasi['tunj_kes'], 6),
            'tunj_tkn' => round((float) $tervalidasi['tunj_tkn'], 6),
            'bpjs_kes' => round((float) $tervalidasi['bpjs_kes'], 6),
            'bpjs_tkn' => round((float) $tervalidasi['bpjs_tkn'], 6),
            'zakat' => round((float) $tervalidasi['zakat'], 6),
            'pensiun' => round((float) $tervalidasi['pensiun'], 6),
            'pembiayaan_bjbs' => round((float) $tervalidasi['pembiayaan_bjbs'], 6),
        ];

        return DB::transaction(function () use ($eksisting, $tervalidasi, $atribut): BkuSlipGajiPegawai {
            if ($eksisting) {
                $lama = $eksisting->only(array_keys($atribut));
                $urut = isset($tervalidasi['urut']) && (int) $tervalidasi['urut'] > 0
                    ? (int) $tervalidasi['urut']
                    : $eksisting->urut;

                // Sengaja tidak menyentuh kolom koperasi saat edit data tetap (persis slip_gaji.php)
                $eksisting->update([...$atribut, 'urut' => $urut]);
                $this->catatAudit('ubah', BkuSlipGajiPegawai::class, $eksisting->id, $lama, [...$atribut, 'urut' => $urut]);

                return $eksisting->fresh();
            }

            $urut = ! empty($tervalidasi['urut'])
                ? (int) $tervalidasi['urut']
                : ((int) BkuSlipGajiPegawai::query()->where('periode', $tervalidasi['periode'])->max('urut')) + 1;

            $baru = BkuSlipGajiPegawai::create($this->denganPembuat([
                ...$atribut,
                'periode' => $tervalidasi['periode'],
                'urut' => $urut,
                'koperasi' => 0,
            ]));
            $this->catatAudit('buat', BkuSlipGajiPegawai::class, $baru->id, null, [
                ...$atribut,
                'periode' => $tervalidasi['periode'],
                'urut' => $urut,
            ]);

            return $baru;
        });
    }
}
