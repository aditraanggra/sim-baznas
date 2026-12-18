<?php

namespace App\Models;

use App\Models\Concerns\MemilikiPembuat;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RekeningBankSaldoAwal extends Model
{
    use MemilikiPembuat;

    protected $table = 'rekening_bank_saldo_awal';

    protected $fillable = [
        'rekening_bank_id',
        'tanggal_mulai',
        'saldo_awal',
        'catatan',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'rekening_bank_id' => 'integer',
            'tanggal_mulai' => 'date',
            'saldo_awal' => 'integer',
            'created_by' => 'integer',
        ];
    }

    public function rekeningBank(): BelongsTo
    {
        return $this->belongsTo(RekeningBank::class, 'rekening_bank_id');
    }
}
