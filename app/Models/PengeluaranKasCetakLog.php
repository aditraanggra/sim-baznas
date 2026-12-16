<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PengeluaranKasCetakLog extends Model
{
    public $timestamps = false;

    protected $table = 'pengeluaran_kas_cetak_log';

    protected $fillable = [
        'pengeluaran_kas_id',
        'user_id',
        'cetak_ke',
        'ip_address',
        'waktu',
    ];

    protected function casts(): array
    {
        return [
            'pengeluaran_kas_id' => 'integer',
            'user_id' => 'integer',
            'cetak_ke' => 'integer',
            'waktu' => 'datetime',
        ];
    }

    public function pengeluaran(): BelongsTo
    {
        return $this->belongsTo(PengeluaranKas::class, 'pengeluaran_kas_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
