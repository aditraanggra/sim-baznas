<?php

namespace App\Actions\Keuangan\Bku;

use App\Actions\Action;
use App\Models\BkuSlipGajiPegawai;
use App\Models\BkuSlipGajiSetting;
use App\Models\Concerns\MencatatAudit;
use App\Services\Keuangan\AksesKeuanganService;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class BuatPeriodeSlipGaji extends Action
{
    use MencatatAudit;

    public function __construct(
        private readonly AksesKeuanganService $akses,
    ) {}

    public function jalankan(array $data): string
    {
        $this->akses->pastikanBolehKelola(Auth::user());

        $tervalidasi = validator($data, [
            'periode' => ['required', 'regex:/^\d{4}-(0[1-9]|1[0-2])$/'],
            'sumber' => ['required', 'regex:/^\d{4}-(0[1-9]|1[0-2])$/'],
            'salin_koperasi' => ['nullable', 'boolean'],
        ])->validate();

        $periode = $tervalidasi['periode'];
        $sumber = $tervalidasi['sumber'];
        $salinKoperasi = (bool) ($tervalidasi['salin_koperasi'] ?? false);

        if (BkuSlipGajiPegawai::query()->where('periode', $periode)->exists()) {
            throw ValidationException::withMessages([
                'periode' => "Periode {$periode} sudah ada.",
            ]);
        }

        $pegawaiSumber = BkuSlipGajiPegawai::query()
            ->where('periode', $sumber)
            ->orderBy('urut')
            ->orderBy('id')
            ->get();

        if ($pegawaiSumber->isEmpty()) {
            throw ValidationException::withMessages([
                'sumber' => "Data pegawai pada periode sumber {$sumber} tidak ditemukan.",
            ]);
        }

        return DB::transaction(function () use ($periode, $sumber, $salinKoperasi, $pegawaiSumber): string {
            foreach ($pegawaiSumber as $p) {
                BkuSlipGajiPegawai::create($this->denganPembuat([
                    'periode' => $periode,
                    'urut' => $p->urut,
                    'nama' => $p->nama,
                    'jabatan' => $p->jabatan,
                    'divisi' => $p->divisi,
                    'gaji_pokok' => $p->gaji_pokok,
                    'tunj_pensiun' => $p->tunj_pensiun,
                    'tunj_kes' => $p->tunj_kes,
                    'tunj_tkn' => $p->tunj_tkn,
                    'bpjs_kes' => $p->bpjs_kes,
                    'bpjs_tkn' => $p->bpjs_tkn,
                    'zakat' => $p->zakat,
                    'koperasi' => $salinKoperasi ? $p->koperasi : 0,
                    'pensiun' => $p->pensiun,
                    'pembiayaan_bjbs' => $p->pembiayaan_bjbs,
                ]));
            }

            $akhirBulan = Carbon::createFromFormat('Y-m-d', "{$periode}-01")->endOfMonth()->toDateString();
            BkuSlipGajiSetting::updateOrCreate(
                ['k' => "tanggal_{$periode}"],
                ['v' => $akhirBulan],
            );

            $this->catatAudit('buat_periode', BkuSlipGajiPegawai::class, 0, null, [
                'periode' => $periode,
                'sumber' => $sumber,
                'salin_koperasi' => $salinKoperasi,
                'jumlah_pegawai' => $pegawaiSumber->count(),
            ]);

            return $periode;
        });
    }
}
