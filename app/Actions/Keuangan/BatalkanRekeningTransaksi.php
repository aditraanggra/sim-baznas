<?php

namespace App\Actions\Keuangan;

use App\Actions\Action;
use App\Models\Concerns\MencatatAudit;
use App\Models\RekeningTransaksi;
use App\Services\Keuangan\AksesKeuanganService;
use App\Services\Keuangan\BkuService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class BatalkanRekeningTransaksi extends Action
{
    use MencatatAudit;

    public function __construct(
        private readonly AksesKeuanganService $akses,
        private readonly BkuService $bku,
    ) {}

    public function jalankan(array $data): RekeningTransaksi
    {
        $tervalidasi = validator($data, [
            'id' => ['required', 'integer', 'exists:rekening_transaksi,id'],
            'alasan_batal' => ['required', 'string', 'min:5', 'max:500'],
        ], [
            'alasan_batal.required' => 'Alasan pembatalan wajib diisi.',
            'alasan_batal.min' => 'Alasan pembatalan minimal 5 karakter.',
        ])->validate();

        return DB::transaction(function () use ($tervalidasi): RekeningTransaksi {
            $trx = RekeningTransaksi::lockForUpdate()->findOrFail((int) $tervalidasi['id']);

            if ($trx->status === RekeningTransaksi::STATUS_BATAL) {
                throw ValidationException::withMessages([
                    'status' => 'Transaksi rekening ini sudah berstatus batal.',
                ]);
            }

            $user = Auth::user();
            if ($trx->status === RekeningTransaksi::STATUS_FINAL) {
                $this->akses->pastikanBolehSetujui($user);
            } else {
                $this->akses->pastikanBolehKelola($user);
            }

            $this->bku->pastikanPeriodeTerbuka($trx->tanggal->toDateString());

            $alasan = trim((string) $tervalidasi['alasan_batal']);
            $this->batalkanSatu($trx, $alasan);

            if ($trx->pasangan_transaksi_id !== null) {
                $pasangan = RekeningTransaksi::lockForUpdate()->find($trx->pasangan_transaksi_id);
                if ($pasangan && $pasangan->status !== RekeningTransaksi::STATUS_BATAL) {
                    $this->bku->pastikanPeriodeTerbuka($pasangan->tanggal->toDateString());
                    $this->batalkanSatu($pasangan, $alasan);
                }
            }

            return $trx->fresh(['rekeningBank', 'pasanganTransaksi.rekeningBank']);
        });
    }

    private function batalkanSatu(RekeningTransaksi $trx, string $alasan): void
    {
        $lama = $trx->only(['status', 'dibatalkan_oleh', 'dibatalkan_at', 'alasan_batal', 'perlu_penyesuaian_ba']);

        $trx->forceFill([
            'status' => RekeningTransaksi::STATUS_BATAL,
            'dibatalkan_oleh' => Auth::id(),
            'dibatalkan_at' => now(),
            'alasan_batal' => $alasan,
            'perlu_penyesuaian_ba' => false,
        ])->save();

        $this->catatAudit(
            'batalkan_rekening_transaksi',
            RekeningTransaksi::class,
            $trx->id,
            $lama,
            [
                'status' => $trx->status,
                'alasan_batal' => $alasan,
            ],
            $alasan,
        );
    }
}
