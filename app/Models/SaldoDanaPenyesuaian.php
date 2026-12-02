<?php

namespace App\Models;

use App\Models\Concerns\MemilikiPembuat;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SaldoDanaPenyesuaian extends Model
{
    use MemilikiPembuat;

    protected $table = 'saldo_dana_penyesuaian';

    protected $fillable = [
        'sumber_dana_id',
        'tanggal',
        'jenis',
        'nominal',
        'keterangan',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'sumber_dana_id' => 'integer',
            'tanggal' => 'date',
            'nominal' => 'integer',
        ];
    }

    public function sumberDana(): BelongsTo
    {
        return $this->belongsTo(SumberDana::class, 'sumber_dana_id');
    }
}
