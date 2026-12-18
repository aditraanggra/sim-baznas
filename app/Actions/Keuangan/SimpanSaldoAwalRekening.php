<?php

namespace App\Actions\Keuangan;

use App\Actions\Action;
use App\Models\Concerns\MencatatAudit;
use App\Models\RekeningBank;
use App\Models\RekeningBankSaldoAwal;
use App\Models\RekeningTransaksi;
use App\Services\Keuangan\AksesKeuanganService;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class SimpanSaldoAwalRekening extends Action
{
    use MencatatAudit;

    public function __construct(private readonly AksesKeuanganService $akses) {}

    public function jalankan(array $data): RekeningBankSaldoAwal
    {
        $this->akses->pastikanBolehKelola(Auth::user());

        $tervalidasi = validator($data, [
            'rekening_bank_id' => ['required', 'integer', 'exists:rekening_bank,id'],
            'tanggal_mulai' => ['required', 'date'],
            'saldo_awal' => ['required', 'integer'],
            'catatan' => ['nullable', 'string', 'max:500'],
        ], [
            'rekening_bank_id.required' => 'Rekening bank wajib dipilih.',
            'tanggal_mulai.required' => 'Tanggal mulai (cut-off) wajib diisi.',
            'saldo_awal.required' => 'Saldo awal wajib diisi.',
        ])->validate();

        $rekening = RekeningBank::findOrFail((int) $tervalidasi['rekening_bank_id']);
        $tanggalMulai = Carbon::parse($tervalidasi['tanggal_mulai'])->toDateString();

        $transaksiSebelum = RekeningTransaksi::query()
            ->where('rekening_bank_id', $rekening->id)
            ->whereIn('status', [RekeningTransaksi::STATUS_DRAFT, RekeningTransaksi::STATUS_FINAL])
            ->whereDate('tanggal', '<', $tanggalMulai)
            ->exists();

        if ($transaksiSebelum) {
            throw ValidationException::withMessages([
                'tanggal_mulai' => 'Sudah ada transaksi draf atau final pada rekening ini sebelum tanggal mulai tersebut. Batalkan transaksi terkait terlebih dahulu atau pilih tanggal mulai yang lebih awal.',
            ]);
        }

        return DB::transaction(function () use ($rekening, $tervalidasi, $tanggalMulai): RekeningBankSaldoAwal {
            $lamaRecord = RekeningBankSaldoAwal::where('rekening_bank_id', $rekening->id)->first();
            $lama = $lamaRecord?->only(['rekening_bank_id', 'tanggal_mulai', 'saldo_awal', 'catatan']);
            if ($lama && $lama['tanggal_mulai'] instanceof \DateTimeInterface) {
                $lama['tanggal_mulai'] = $lama['tanggal_mulai']->format('Y-m-d');
            }

            $baru = RekeningBankSaldoAwal::updateOrCreate(
                ['rekening_bank_id' => $rekening->id],
                $this->denganPembuat([
                    'tanggal_mulai' => $tanggalMulai,
                    'saldo_awal' => (int) $tervalidasi['saldo_awal'],
                    'catatan' => trim((string) ($tervalidasi['catatan'] ?? '')) ?: null,
                ]),
            );

            $this->catatAudit(
                'simpan_saldo_awal_rekening',
                RekeningBankSaldoAwal::class,
                $baru->id,
                $lama,
                [
                    'rekening_bank_id' => $rekening->id,
                    'tanggal_mulai' => $tanggalMulai,
                    'saldo_awal' => (int) $baru->saldo_awal,
                    'catatan' => $baru->catatan,
                ],
                $baru->catatan,
            );

            return $baru->fresh('rekeningBank');
        });
    }
}
