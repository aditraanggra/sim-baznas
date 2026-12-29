<?php

namespace App\Actions\Keuangan\Bku;

use App\Actions\Action;
use App\Models\BkuCashOpname;
use App\Models\BkuDebit;
use App\Models\BkuKredit;
use App\Models\Concerns\MencatatAudit;
use App\Services\Keuangan\AksesKeuanganService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class SimpanBkuCashOpname extends Action
{
    use MencatatAudit;

    public function __construct(
        private readonly AksesKeuanganService $akses,
    ) {}

    public function jalankan(array $data): BkuCashOpname
    {
        $this->akses->pastikanBolehKelola(Auth::user());

        $id = ! empty($data['id']) ? (int) $data['id'] : null;
        $eksisting = $id ? BkuCashOpname::findOrFail($id) : null;

        $tervalidasi = validator($data, [
            'tanggal' => ['required', 'date'],
            'kertas_100000' => ['nullable', 'integer', 'min:0'],
            'kertas_50000' => ['nullable', 'integer', 'min:0'],
            'kertas_20000' => ['nullable', 'integer', 'min:0'],
            'kertas_10000' => ['nullable', 'integer', 'min:0'],
            'kertas_5000' => ['nullable', 'integer', 'min:0'],
            'kertas_2000' => ['nullable', 'integer', 'min:0'],
            'kertas_1000' => ['nullable', 'integer', 'min:0'],
            'logam_1000' => ['nullable', 'integer', 'min:0'],
            'logam_500' => ['nullable', 'integer', 'min:0'],
            'logam_200' => ['nullable', 'integer', 'min:0'],
            'logam_100' => ['nullable', 'integer', 'min:0'],
            'logam_50' => ['nullable', 'integer', 'min:0'],
            'keterangan' => ['nullable', 'string', 'max:5000'],
        ])->validate();

        $k100 = (int) ($tervalidasi['kertas_100000'] ?? 0);
        $k50 = (int) ($tervalidasi['kertas_50000'] ?? 0);
        $k20 = (int) ($tervalidasi['kertas_20000'] ?? 0);
        $k10 = (int) ($tervalidasi['kertas_10000'] ?? 0);
        $k5 = (int) ($tervalidasi['kertas_5000'] ?? 0);
        $k2 = (int) ($tervalidasi['kertas_2000'] ?? 0);
        $k1 = (int) ($tervalidasi['kertas_1000'] ?? 0);

        $l1000 = (int) ($tervalidasi['logam_1000'] ?? 0);
        $l500 = (int) ($tervalidasi['logam_500'] ?? 0);
        $l200 = (int) ($tervalidasi['logam_200'] ?? 0);
        $l100 = (int) ($tervalidasi['logam_100'] ?? 0);
        $l50 = (int) ($tervalidasi['logam_50'] ?? 0);

        $totalKertas = ($k100 * 100000) + ($k50 * 50000) + ($k20 * 20000) + ($k10 * 10000) + ($k5 * 5000) + ($k2 * 2000) + ($k1 * 1000);
        $totalLogam = ($l1000 * 1000) + ($l500 * 500) + ($l200 * 200) + ($l100 * 100) + ($l50 * 50);
        $totalTunai = $totalKertas + $totalLogam;

        // Sesuai bkubaznas_amil/cashopname.php: saldo accounting dihitung dari SUM(debit) - SUM(kredit) saat simpan/ubah
        $totalDebit = (int) BkuDebit::query()->sum('debit');
        $totalKredit = (int) BkuKredit::query()->sum('kredit');
        $saldoAccounting = $totalDebit - $totalKredit;
        $selisih = $totalTunai - $saldoAccounting;

        $atribut = [
            'tanggal' => $tervalidasi['tanggal'],
            'kertas_100000' => $k100,
            'kertas_50000' => $k50,
            'kertas_20000' => $k20,
            'kertas_10000' => $k10,
            'kertas_5000' => $k5,
            'kertas_2000' => $k2,
            'kertas_1000' => $k1,
            'logam_1000' => $l1000,
            'logam_500' => $l500,
            'logam_200' => $l200,
            'logam_100' => $l100,
            'logam_50' => $l50,
            'total_kertas' => $totalKertas,
            'total_logam' => $totalLogam,
            'total_tunai' => $totalTunai,
            'saldo_accounting' => $saldoAccounting,
            'selisih' => $selisih,
            'keterangan' => isset($tervalidasi['keterangan']) && trim((string) $tervalidasi['keterangan']) !== ''
                ? trim((string) $tervalidasi['keterangan'])
                : null,
        ];

        return DB::transaction(function () use ($eksisting, $atribut): BkuCashOpname {
            if ($eksisting) {
                $lama = $eksisting->only(['tanggal', 'total_kertas', 'total_logam', 'total_tunai', 'saldo_accounting', 'selisih']);
                $lama['tanggal'] = $eksisting->tanggal?->toDateString();

                $eksisting->update($atribut);
                $this->catatAudit('ubah', BkuCashOpname::class, $eksisting->id, $lama, $atribut);

                return $eksisting->fresh();
            }

            $baru = BkuCashOpname::create($this->denganPembuat($atribut));
            $this->catatAudit('buat', BkuCashOpname::class, $baru->id, null, $atribut);

            return $baru;
        });
    }
}
