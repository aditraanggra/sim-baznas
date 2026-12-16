<?php

namespace App\Actions\Keuangan;

use App\Actions\Action;
use App\Models\Concerns\MencatatAudit;
use App\Models\PosisiKeuanganLaporan;
use App\Services\Keuangan\AksesKeuanganService;
use App\Services\Keuangan\PosisiKeuanganManualService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

class FinalkanPosisiKeuanganManual extends Action
{
    use MencatatAudit;

    public function __construct(
        private readonly AksesKeuanganService $akses,
        private readonly PosisiKeuanganManualService $service,
    ) {}

    public function jalankan(array $data): PosisiKeuanganLaporan
    {
        $user = Auth::user();
        $this->akses->pastikanBolehKelola($user);

        $tervalidasi = validator($data, [
            'id' => ['required', 'integer', 'exists:posisi_keuangan_laporan,id'],
        ])->validate();

        $laporan = PosisiKeuanganLaporan::with(['items'])->findOrFail((int) $tervalidasi['id']);

        if ($laporan->status !== PosisiKeuanganLaporan::STATUS_DRAFT) {
            throw ValidationException::withMessages([
                'status' => "Hanya dokumen berstatus draft yang dapat difinalkan (status saat ini: {$laporan->status}).",
            ]);
        }

        $ringkasan = $this->service->hitungRingkasan($laporan);
        if ((int) $ringkasan['selisih'] !== 0) {
            $selisihFormat = 'Rp '.number_format((int) $ringkasan['selisih'], 0, ',', '.');
            throw ValidationException::withMessages([
                'selisih' => "PKM-VAL-1: Posisi keuangan belum seimbang (selisih {$selisihFormat}). Pastikan (A + B − C) sama dengan (Kas Bank + Kas Tunai) sebelum finalisasi.",
            ]);
        }

        $lama = ['status' => $laporan->status];
        $laporan->update([
            'status' => PosisiKeuanganLaporan::STATUS_FINAL,
            'difinalkan_oleh' => $user->id,
            'difinalkan_at' => now(),
        ]);

        $this->catatAudit(
            'final_posisi_keu',
            PosisiKeuanganLaporan::class,
            $laporan->id,
            $lama,
            [
                'status' => PosisiKeuanganLaporan::STATUS_FINAL,
                'jumlah_saldo_dana' => $ringkasan['jumlah_saldo_dana'],
            ],
        );

        return $laporan->fresh();
    }
}
