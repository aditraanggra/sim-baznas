<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CashOpnameDetail extends Model
{
    protected $table = 'cash_opname_detail';

    protected $fillable = [
        'cash_opname_id',
        'pecahan',
        'jenis_uang',
        'jumlah_lembar',
        'subtotal',
    ];

    protected function casts(): array
    {
        return [
            'cash_opname_id' => 'integer',
            'pecahan' => 'integer',
            'jumlah_lembar' => 'integer',
            'subtotal' => 'integer',
        ];
    }

    public function cashOpname(): BelongsTo
    {
        return $this->belongsTo(CashOpname::class, 'cash_opname_id');
    }
}
