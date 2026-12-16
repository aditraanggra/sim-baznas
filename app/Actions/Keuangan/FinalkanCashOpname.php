<?php

namespace App\Actions\Keuangan;

use App\Actions\Action;
use App\Models\CashOpname;
use App\Models\Concerns\MencatatAudit;
use App\Services\Keuangan\AksesKeuanganService;
use App\Services\Keuangan\BkuService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class FinalkanCashOpname extends Action
{
    use MencatatAudit;

    public function __construct(
        private readonly AksesKeuanganService $akses,
        private readonly BkuService $bku,
    ) {}

    public function jalankan(array $data): CashOpname
    {
        $user = Auth::user();
        $this->akses->pastikanBolehKelola($user);

        $tervalidasi = validator($data, [
            'id' => ['required', 'integer', 'exists:cash_opname,id'],
            'catatan' => ['nullable', 'string', 'max:2000'],
        ])->validate();

        $opname = CashOpname::findOrFail((int) $tervalidasi['id']);

        if ($opname->status !== CashOpname::STATUS_DRAFT) {
            throw ValidationException::withMessages([
                'status' => "Cash opname berstatus {$opname->status} tidak dapat difinalkan.",
            ]);
        }

        $this->bku->pastikanPeriodeTerbuka($opname->tanggal->toDateString());

        $saldoBuku = $this->bku->hitungSaldoBukuKas($opname->coa_kas_id, $opname->tanggal->toDateString());
        $selisih = $opname->saldo_fisik - $saldoBuku;

        return DB::transaction(function () use ($opname, $user, $saldoBuku, $selisih, $tervalidasi): CashOpname {
            $lama = [
                'status' => $opname->status,
                'saldo_buku' => $opname->saldo_buku,
                'selisih' => $opname->selisih,
            ];

            $opname->update([
                'saldo_buku' => $saldoBuku,
                'selisih' => $selisih,
                'status' => CashOpname::STATUS_FINAL,
                'final_oleh' => $user->id,
                'final_at' => now(),
                'catatan' => ! empty($tervalidasi['catatan'])
                    ? trim((string) $tervalidasi['catatan'])
                    : $opname->catatan,
            ]);

            $this->catatAudit('final', CashOpname::class, $opname->id, $lama, [
                'status' => CashOpname::STATUS_FINAL,
                'saldo_buku' => $saldoBuku,
                'saldo_fisik' => $opname->saldo_fisik,
                'selisih' => $selisih,
            ]);

            return $opname->fresh('details');
        });
    }
}
