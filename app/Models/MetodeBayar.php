<?php

namespace App\Models;

use App\Models\Concerns\MemilikiPembuat;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class MetodeBayar extends Model
{
    use MemilikiPembuat, SoftDeletes;

    public const KANAL_DIGITAL = 'digital';

    public const KANAL_NON_DIGITAL = 'non_digital';

    /** @var list<string> */
    public const KODE_PENCAIRAN = ['TUNAI', 'TRANSFER'];

    protected $table = 'metode_bayar';

    protected $fillable = [
        'kode',
        'nama',
        'butuh_rekening',
        'kategori_kanal',
        'aktif',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'butuh_rekening' => 'boolean',
            'aktif' => 'boolean',
        ];
    }
}
