<?php

namespace App\Actions\Keuangan;

use App\Actions\Action;
use App\Models\Concerns\MencatatAudit;
use App\Models\PengeluaranKas;
use App\Services\Keuangan\AksesKeuanganService;
use App\Services\Keuangan\BkuService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class AjukanPengeluaranKas extends Action
{
    use MencatatAudit;

    public function __construct(
        private readonly AksesKeuanganService $akses,
        private readonly BkuService $bku,
    ) {}

    public function jalankan(array $data): PengeluaranKas
    {
        $user = Auth::user();
        $this->akses->pastikanBolehKelola($user);

        $tervalidasi = validator($data, [
            'id' => ['required', 'integer', 'exists:pengeluaran_kas,id'],
        ])->validate();

        $pengeluaran = PengeluaranKas::findOrFail((int) $tervalidasi['id']);

        if ($pengeluaran->status !== PengeluaranKas::STATUS_DRAFT) {
            throw ValidationException::withMessages([
                'status' => 'Hanya pengeluaran kas berstatus draft yang dapat diajukan untuk persetujuan.',
            ]);
        }

        $this->bku->pastikanPeriodeTerbuka($pengeluaran->tanggal->toDateString());

        return DB::transaction(function () use ($pengeluaran, $user): PengeluaranKas {
            $lama = ['status' => $pengeluaran->status];
            $pengeluaran->update([
                'status' => PengeluaranKas::STATUS_MENUNGGU_PERSETUJUAN,
                'diajukan_oleh' => $user->id,
                'diajukan_at' => now(),
            ]);

            $this->catatAudit('ajukan', PengeluaranKas::class, $pengeluaran->id, $lama, [
                'status' => PengeluaranKas::STATUS_MENUNGGU_PERSETUJUAN,
                'diajukan_oleh' => $user->id,
            ]);

            return $pengeluaran->fresh();
        });
    }
}
