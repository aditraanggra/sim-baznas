<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SaldoDanaPengaturan extends Model
{
    protected $table = 'saldo_dana_pengaturan';

    protected $fillable = [
        'sumber_dana_id',
        'persen_amil_bp',
        'saldo_awal',
        'catatan',
        'updated_by',
    ];

    protected function casts(): array
    {
        return [
            'sumber_dana_id' => 'integer',
            'persen_amil_bp' => 'integer',
            'saldo_awal' => 'integer',
            'updated_by' => 'integer',
        ];
    }

    public function sumberDana(): BelongsTo
    {
        return $this->belongsTo(SumberDana::class, 'sumber_dana_id');
    }

    public function updatedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }
}
