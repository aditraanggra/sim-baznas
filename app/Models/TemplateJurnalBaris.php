<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TemplateJurnalBaris extends Model
{
    protected $table = 'template_jurnal_baris';

    protected $fillable = [
        'template_jurnal_id',
        'urutan',
        'posisi',
        'coa_id',
        'sumber_akun',
        'keterangan_baris',
    ];

    protected function casts(): array
    {
        return [
            'template_jurnal_id' => 'integer',
            'urutan' => 'integer',
            'coa_id' => 'integer',
        ];
    }

    public function template(): BelongsTo
    {
        return $this->belongsTo(TemplateJurnal::class, 'template_jurnal_id');
    }

    public function coa(): BelongsTo
    {
        return $this->belongsTo(Coa::class, 'coa_id');
    }
}
