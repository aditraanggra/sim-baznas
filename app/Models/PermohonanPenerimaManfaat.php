<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PermohonanPenerimaManfaat extends Model
{
    protected $table = 'permohonan_penerima_manfaat';

    protected $fillable = [
        'permohonan_id',
        'mustahik_id',
        'jenis',
        'nama',
        'nik_masked',
        'alamat',
        'alamat_domisili',
        'alamat_usaha',
        'desa_id',
        'kecamatan_id',
        'urutan',
    ];

    protected function casts(): array
    {
        return [
            'permohonan_id' => 'integer',
            'mustahik_id' => 'integer',
            'desa_id' => 'integer',
            'kecamatan_id' => 'integer',
            'urutan' => 'integer',
        ];
    }

    public function permohonan(): BelongsTo
    {
        return $this->belongsTo(Permohonan::class, 'permohonan_id');
    }

    public function mustahik(): BelongsTo
    {
        return $this->belongsTo(Mustahik::class, 'mustahik_id');
    }

    public function desa(): BelongsTo
    {
        return $this->belongsTo(Desa::class, 'desa_id');
    }

    public function kecamatan(): BelongsTo
    {
        return $this->belongsTo(Kecamatan::class, 'kecamatan_id');
    }
}
