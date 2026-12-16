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

class BatalkanCashOpname extends Action
{
    use MencatatAudit;

    public function __construct(
        private readonly AksesKeuanganService $akses,
        private readonly BkuService $bku,
    ) {}

    public function jalankan(array $data): CashOpname
    {
        $user = Auth::user();
        $tervalidasi = validator($data, [
            'id' => ['required', 'integer', 'exists:cash_opname,id'],
            'alasan_batal' => ['required', 'string', 'min:5', 'max:1000'],
        ])->validate();

        $opname = CashOpname::findOrFail((int) $tervalidasi['id']);

        if ($opname->status === CashOpname::STATUS_FINAL) {
            $this->akses->pastikanBolehSetujui($user);
        } else {
            $this->akses->pastikanBolehKelola($user);
        }

        if ($opname->status === CashOpname::STATUS_BATAL) {
            throw ValidationException::withMessages([
                'status' => 'Cash opname sudah dibatalkan.',
            ]);
        }

        $this->bku->pastikanPeriodeTerbuka($opname->tanggal->toDateString());

        return DB::transaction(function () use ($opname, $user, $tervalidasi): CashOpname {
            $lama = ['status' => $opname->status];
            $alasan = trim((string) $tervalidasi['alasan_batal']);

            $opname->update([
                'status' => CashOpname::STATUS_BATAL,
                'dibatalkan_oleh' => $user->id,
                'dibatalkan_at' => now(),
                'alasan_batal' => $alasan,
            ]);

            $this->catatAudit('batal', CashOpname::class, $opname->id, $lama, [
                'status' => CashOpname::STATUS_BATAL,
                'dibatalkan_oleh' => $user->id,
            ], $alasan);

            return $opname->fresh('details');
        });
    }
}
