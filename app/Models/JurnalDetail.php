<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class JurnalDetail extends Model
{
    protected $table = 'jurnal_detail';

    protected $fillable = [
        'jurnal_id',
        'coa_id',
        'dana_kelompok_id',
        'uraian',
        'debit',
        'kredit',
        'urutan',
    ];

    protected function casts(): array
    {
        return [
            'jurnal_id' => 'integer',
            'coa_id' => 'integer',
            'dana_kelompok_id' => 'integer',
            'debit' => 'integer',
            'kredit' => 'integer',
            'urutan' => 'integer',
        ];
    }

    public function jurnal(): BelongsTo
    {
        return $this->belongsTo(Jurnal::class, 'jurnal_id');
    }

    public function coa(): BelongsTo
    {
        return $this->belongsTo(Coa::class, 'coa_id');
    }

    public function danaKelompok(): BelongsTo
    {
        return $this->belongsTo(DanaKelompok::class, 'dana_kelompok_id');
    }
}
