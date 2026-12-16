<?php

namespace App\Actions\Keuangan;

use App\Actions\Action;
use App\Models\Jurnal;

class SimpanJurnalSaldoAwal extends Action
{
    public function __construct(private readonly SimpanJurnalManual $simpanManual) {}

    public function jalankan(array $data): Jurnal
    {
        return $this->simpanManual->jalankan([
            ...$data,
            'sumber' => Jurnal::SUMBER_SALDO_AWAL,
        ]);
    }
}
