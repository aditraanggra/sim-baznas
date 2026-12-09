<?php

namespace App\Models;

use App\Models\Concerns\MemilikiPembuat;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class KategoriAset extends Model
{
    use MemilikiPembuat;

    protected $table = 'kategori_aset';

    protected $fillable = [
        'kode',
        'nama',
        'umur_ekonomis_bulan',
        'nilai_residu_persen',
        'coa_id',
        'aktif',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'umur_ekonomis_bulan' => 'integer',
            'nilai_residu_persen' => 'integer',
            'coa_id' => 'integer',
            'aktif' => 'boolean',
            'created_by' => 'integer',
        ];
    }

    public function aset(): HasMany
    {
        return $this->hasMany(Aset::class, 'kategori_aset_id');
    }
}
