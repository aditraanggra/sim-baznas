<?php

namespace App\Models;

use App\Models\Concerns\MemilikiPembuat;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class BkuKredit extends Model
{
    use MemilikiPembuat, SoftDeletes;

    protected $table = 'bku_kredit';

    protected $fillable = [
        'tanggal',
        'pemohon',
        'penerima',
        'uraian',
        'kredit',
        'akun_keuangan',
        'jenis_dana',
        'program',
        'nama_bank',
        'asnaf',
        'rincian_dinas',
        'bidang',
        'pm_orang',
        'pm_lembaga',
        'histori_nominal',
        'verifikasi',
        'keterangan',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'tanggal' => 'date',
            'kredit' => 'integer',
            'rincian_dinas' => 'array',
            'pm_orang' => 'integer',
            'histori_nominal' => 'integer',
            'created_by' => 'integer',
        ];
    }
}
