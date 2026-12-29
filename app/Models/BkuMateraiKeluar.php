<?php

namespace App\Models;

use App\Models\Concerns\MemilikiPembuat;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class BkuMateraiKeluar extends Model
{
    use MemilikiPembuat, SoftDeletes;

    protected $table = 'bku_materai_keluar';

    protected $fillable = [
        'tanggal',
        'uraian',
        'pemohon',
        'jumlah_lembar',
        'harga_satuan',
        'total',
        'keterangan',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'tanggal' => 'date',
            'jumlah_lembar' => 'integer',
            'harga_satuan' => 'integer',
            'total' => 'integer',
            'created_by' => 'integer',
        ];
    }
}
