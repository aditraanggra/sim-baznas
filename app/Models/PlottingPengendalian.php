<?php

namespace App\Models;

use App\Models\Concerns\MemilikiPembuat;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PlottingPengendalian extends Model
{
    use MemilikiPembuat;

    protected $table = 'plotting_pengendalian';

    protected $fillable = [
        'tahun',
        'bulan',
        'pos_anggaran_id',
        'nilai',
        'catatan',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'tahun' => 'integer',
            'bulan' => 'integer',
            'pos_anggaran_id' => 'integer',
            'nilai' => 'integer',
            'created_by' => 'integer',
        ];
    }

    public function posAnggaran(): BelongsTo
    {
        return $this->belongsTo(PosAnggaran::class, 'pos_anggaran_id');
    }
}
