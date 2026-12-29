<?php

namespace App\Models;

use App\Models\Concerns\MemilikiPembuat;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class BkuVerifikasiData extends Model
{
    use MemilikiPembuat, SoftDeletes;

    protected $table = 'bku_verifikasi_data';

    protected $fillable = [
        'tanggal',
        'pemohon',
        'penerima',
        'uraian',
        'kredit',
        'akun_keuangan',
        'jenis_dana',
        'program',
        'bidang',
        'pm_orang',
        'pm_lembaga',
        'histori_nominal',
        'keterangan',
        'file_asal',
        'diunggah_oleh',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'tanggal' => 'date',
            'kredit' => 'float',
            'pm_orang' => 'integer',
            'histori_nominal' => 'float',
            'created_by' => 'integer',
        ];
    }
}
