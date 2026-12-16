<?php

namespace App\Actions\Keuangan;

use App\Actions\Action;
use App\Models\CashOpname;
use App\Models\Concerns\MencatatAudit;
use App\Models\Jurnal;
use App\Services\Keuangan\AksesKeuanganService;
use App\Services\Keuangan\GeneratorJurnalService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

class BuatJurnalSelisihOpname extends Action
{
    use MencatatAudit;

    public function __construct(
        private readonly AksesKeuanganService $akses,
        private readonly GeneratorJurnalService $generator,
    ) {}

    public function jalankan(array $data): Jurnal
    {
        $this->akses->pastikanBolehKelola(Auth::user());

        $tervalidasi = validator($data, [
            'cash_opname_id' => ['required', 'integer', 'exists:cash_opname,id'],
        ])->validate();

        $opname = CashOpname::findOrFail((int) $tervalidasi['cash_opname_id']);

        if ($opname->status !== CashOpname::STATUS_FINAL) {
            throw ValidationException::withMessages([
                'status' => 'Jurnal penyesuaian hanya dapat dibuat untuk cash opname berstatus final.',
            ]);
        }

        if ($opname->selisih === 0) {
            throw ValidationException::withMessages([
                'selisih' => 'Cash opname tidak memiliki selisih kas.',
            ]);
        }

        $jurnal = $this->generator->buatUntukSelisihCashOpname($opname);
        if (! $jurnal) {
            throw ValidationException::withMessages([
                'coa' => 'Akun COA selisih kas lebih/kurang belum dikonfigurasi pada Pengaturan Keuangan.',
            ]);
        }

        $this->catatAudit('buat_jurnal_opname', CashOpname::class, $opname->id, null, [
            'jurnal_id' => $jurnal->id,
            'jurnal_nomor' => $jurnal->nomor,
        ]);

        return $jurnal;
    }
}
