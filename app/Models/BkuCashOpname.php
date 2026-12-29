<?php

namespace App\Models;

use App\Models\Concerns\MemilikiPembuat;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class BkuCashOpname extends Model
{
    use MemilikiPembuat, SoftDeletes;

    protected $table = 'bku_cash_opname';

    protected $fillable = [
        'tanggal',
        'kertas_100000',
        'kertas_50000',
        'kertas_20000',
        'kertas_10000',
        'kertas_5000',
        'kertas_2000',
        'kertas_1000',
        'logam_1000',
        'logam_500',
        'logam_200',
        'logam_100',
        'logam_50',
        'total_kertas',
        'total_logam',
        'total_tunai',
        'saldo_accounting',
        'selisih',
        'keterangan',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'tanggal' => 'date',
            'kertas_100000' => 'integer',
            'kertas_50000' => 'integer',
            'kertas_20000' => 'integer',
            'kertas_10000' => 'integer',
            'kertas_5000' => 'integer',
            'kertas_2000' => 'integer',
            'kertas_1000' => 'integer',
            'logam_1000' => 'integer',
            'logam_500' => 'integer',
            'logam_200' => 'integer',
            'logam_100' => 'integer',
            'logam_50' => 'integer',
            'total_kertas' => 'integer',
            'total_logam' => 'integer',
            'total_tunai' => 'integer',
            'saldo_accounting' => 'integer',
            'selisih' => 'integer',
            'created_by' => 'integer',
        ];
    }
}
