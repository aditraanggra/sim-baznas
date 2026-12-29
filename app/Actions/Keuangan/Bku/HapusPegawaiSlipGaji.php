<?php

namespace App\Actions\Keuangan\Bku;

use App\Actions\Action;
use App\Models\BkuSlipGajiPegawai;
use App\Models\Concerns\MencatatAudit;
use App\Services\Keuangan\AksesKeuanganService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class HapusPegawaiSlipGaji extends Action
{
    use MencatatAudit;

    public function __construct(
        private readonly AksesKeuanganService $akses,
    ) {}

    public function jalankan(array $data): bool
    {
        $this->akses->pastikanBolehKelola(Auth::user());

        $pegawai = BkuSlipGajiPegawai::findOrFail((int) ($data['id'] ?? 0));

        return DB::transaction(function () use ($pegawai): bool {
            $lama = $pegawai->only(['periode', 'urut', 'nama', 'jabatan', 'divisi', 'gaji_pokok', 'koperasi']);
            $pegawai->delete();
            $this->catatAudit('hapus', BkuSlipGajiPegawai::class, $pegawai->id, $lama, ['deleted_at' => now()->toDateTimeString()]);

            return true;
        });
    }
}
