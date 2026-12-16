<?php

namespace App\Models;

use App\Models\Concerns\MemilikiPembuat;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PlottingPengendalianPeriode extends Model
{
    use MemilikiPembuat;

    protected $table = 'plotting_pengendalian_periode';

    protected $fillable = [
        'tahun',
        'bulan',
        'terkunci',
        'dikunci_oleh',
        'dikunci_at',
        'alasan_terakhir',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'tahun' => 'integer',
            'bulan' => 'integer',
            'terkunci' => 'boolean',
            'dikunci_oleh' => 'integer',
            'dikunci_at' => 'datetime',
            'created_by' => 'integer',
        ];
    }

    public function dikunciOleh(): BelongsTo
    {
        return $this->belongsTo(User::class, 'dikunci_oleh');
    }
}
