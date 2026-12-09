<?php

namespace App\Models;

use App\Models\Concerns\MemilikiPembuat;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class KondisiAset extends Model
{
    use MemilikiPembuat;

    protected $table = 'kondisi_aset';

    protected $fillable = [
        'kode',
        'nama',
        'urutan',
        'aktif',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'urutan' => 'integer',
            'aktif' => 'boolean',
            'created_by' => 'integer',
        ];
    }

    public function aset(): HasMany
    {
        return $this->hasMany(Aset::class, 'kondisi_id');
    }
}
