<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PosisiKeuanganRekening extends Model
{
    protected $table = 'posisi_keuangan_rekening';

    protected $fillable = [
        'laporan_id',
        'rekening_bank_id',
        'nama_bank',
        'no_rekening',
        'atas_nama',
        'urutan',
        'saldo',
        'catatan',
    ];

    protected function casts(): array
    {
        return [
            'laporan_id' => 'integer',
            'rekening_bank_id' => 'integer',
            'urutan' => 'integer',
            'saldo' => 'integer',
        ];
    }

    public function laporan(): BelongsTo
    {
        return $this->belongsTo(PosisiKeuanganLaporan::class, 'laporan_id');
    }

    public function rekeningBank(): BelongsTo
    {
        return $this->belongsTo(RekeningBank::class, 'rekening_bank_id');
    }
}
