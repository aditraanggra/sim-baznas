<?php

namespace App\Models;

use App\Models\Concerns\MemilikiPembuat;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Jabatan extends Model
{
    use MemilikiPembuat;

    public const KELOMPOK = [
        'pimpinan' => 'Pimpinan / Komisioner',
        'struktural' => 'Struktural / Kepala Bagian',
        'pelaksana' => 'Staf Pelaksana',
        'pendukung' => 'Staf Pendukung',
    ];

    protected $table = 'jabatan';

    protected $fillable = [
        'kode',
        'nama',
        'kelompok',
        'bidang_id',
        'urutan',
        'aktif',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'bidang_id' => 'integer',
            'urutan' => 'integer',
            'aktif' => 'boolean',
        ];
    }

    public function bidang(): BelongsTo
    {
        return $this->belongsTo(Bidang::class, 'bidang_id');
    }

    public function amil(): HasMany
    {
        return $this->hasMany(Amil::class, 'jabatan_id');
    }

    public function labelKelompok(): string
    {
        return self::KELOMPOK[$this->kelompok] ?? $this->kelompok;
    }
}
