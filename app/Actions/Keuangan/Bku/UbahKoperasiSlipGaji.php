<?php

namespace App\Actions\Keuangan\Bku;

use App\Actions\Action;
use App\Models\BkuSlipGajiPegawai;
use App\Models\Concerns\MencatatAudit;
use App\Services\Keuangan\AksesKeuanganService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class UbahKoperasiSlipGaji extends Action
{
    use MencatatAudit;

    public function __construct(
        private readonly AksesKeuanganService $akses,
    ) {}

    public function jalankan(array $data): BkuSlipGajiPegawai
    {
        $this->akses->pastikanBolehKelola(Auth::user());

        $koperasi = max(0.0, round((float) str_replace(',', '.', preg_replace('/[^0-9,.]/', '', (string) ($data['koperasi'] ?? '0')) ?? '0'), 6));
        if (is_string($data['koperasi'] ?? null) && preg_match('/^\d{1,3}(\.\d{3})+$/', trim((string) $data['koperasi']))) {
            $koperasi = (float) str_replace('.', '', trim((string) $data['koperasi']));
        }

        $pegawai = BkuSlipGajiPegawai::findOrFail((int) ($data['id'] ?? 0));

        return DB::transaction(function () use ($pegawai, $koperasi): BkuSlipGajiPegawai {
            $lama = ['koperasi' => $pegawai->koperasi];
            $pegawai->update(['koperasi' => $koperasi]);
            $this->catatAudit('ubah_koperasi', BkuSlipGajiPegawai::class, $pegawai->id, $lama, ['koperasi' => $koperasi]);

            return $pegawai->fresh();
        });
    }
}
