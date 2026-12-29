<?php

namespace App\Models;

use App\Models\Concerns\MemilikiPembuat;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class BkuPencairan extends Model
{
    use MemilikiPembuat, SoftDeletes;

    protected $table = 'bku_pencairan';

    protected $fillable = [
        'tanggal',
        'nota',
        'untuk',
        'dari',
        'lampiran',
        'perihal',
        'nama_bank',
        'nominal',
        'catatan',
        'diajukan_oleh',
        'diperiksa',
        'diketahui',
        'disetujui',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'tanggal' => 'date',
            'nominal' => 'integer',
            'created_by' => 'integer',
        ];
    }

    public function items(): HasMany
    {
        return $this->hasMany(BkuPencairanItem::class, 'pencairan_id')->orderBy('id');
    }

    public function banks(): HasMany
    {
        return $this->hasMany(BkuPencairanBank::class, 'pencairan_id')->orderBy('id');
    }

    public function debits(): HasMany
    {
        return $this->hasMany(BkuDebit::class, 'pencairan_id');
    }
}
