<?php

namespace App\Models;

use App\Models\Concerns\MemilikiPembuat;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Kegiatan extends Model
{
    use MemilikiPembuat, SoftDeletes;

    protected $table = 'kegiatan';

    protected $fillable = [
        'program_id',
        'kode',
        'nama',
        'standar_nominal_min',
        'standar_nominal_maks',
        'keterangan_standar_bantuan',
        'aktif',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'program_id' => 'integer',
            'standar_nominal_min' => 'integer',
            'standar_nominal_maks' => 'integer',
            'aktif' => 'boolean',
        ];
    }

    public function program(): BelongsTo
    {
        return $this->belongsTo(Program::class, 'program_id');
    }

    public function permohonan(): HasMany
    {
        return $this->hasMany(Permohonan::class, 'kegiatan_id');
    }
}
