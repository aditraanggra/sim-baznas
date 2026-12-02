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
        'aktif',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'program_id' => 'integer',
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
