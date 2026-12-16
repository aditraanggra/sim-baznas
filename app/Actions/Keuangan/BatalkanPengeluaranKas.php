<?php

namespace App\Actions\Keuangan;

use App\Actions\Action;
use App\Models\Concerns\MencatatAudit;
use App\Models\PengeluaranKas;
use App\Services\Keuangan\AksesKeuanganService;
use App\Services\Keuangan\BkuService;
use App\Services\Keuangan\GeneratorJurnalService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class BatalkanPengeluaranKas extends Action
{
    use MencatatAudit;

    public function __construct(
        private readonly AksesKeuanganService $akses,
        private readonly BkuService $bku,
    ) {}

    public function jalankan(array $data): PengeluaranKas
    {
        $user = Auth::user();
        $tervalidasi = validator($data, [
            'id' => ['required', 'integer', 'exists:pengeluaran_kas,id'],
            'alasan_batal' => ['required', 'string', 'min:5', 'max:1000'],
        ])->validate();

        $pengeluaran = PengeluaranKas::findOrFail((int) $tervalidasi['id']);

        if ($pengeluaran->status === PengeluaranKas::STATUS_FINAL) {
            $this->akses->pastikanBolehSetujui($user);
        } else {
            $this->akses->pastikanBolehKelola($user);
        }

        if ($pengeluaran->status === PengeluaranKas::STATUS_BATAL) {
            throw ValidationException::withMessages([
                'status' => 'Pengeluaran kas sudah dibatalkan.',
            ]);
        }

        $this->bku->pastikanPeriodeTerbuka($pengeluaran->tanggal->toDateString());

        return DB::transaction(function () use ($pengeluaran, $user, $tervalidasi): PengeluaranKas {
            $lama = ['status' => $pengeluaran->status, 'alasan_batal' => $pengeluaran->alasan_batal];
            $alasan = trim((string) $tervalidasi['alasan_batal']);

            $pengeluaran->update([
                'status' => PengeluaranKas::STATUS_BATAL,
                'dibatalkan_oleh' => $user->id,
                'dibatalkan_at' => now(),
                'alasan_batal' => $alasan,
            ]);

            $this->catatAudit('batal', PengeluaranKas::class, $pengeluaran->id, $lama, [
                'status' => PengeluaranKas::STATUS_BATAL,
                'dibatalkan_oleh' => $user->id,
            ], $alasan);

            app(GeneratorJurnalService::class)->tanganiPembatalanSumber('pengeluaran_kas', $pengeluaran->id, $alasan);

            return $pengeluaran->fresh();
        });
    }
}
