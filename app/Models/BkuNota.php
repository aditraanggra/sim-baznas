<?php

namespace App\Models;

use App\Models\Concerns\MemilikiPembuat;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class BkuNota extends Model
{
    use MemilikiPembuat, SoftDeletes;

    public const JENIS_GAJI = 'gaji';

    public const JENIS_MAMIN = 'mamin';

    public const JENIS_PENDAMPING = 'pendamping';

    public const JENIS_VALID = [
        self::JENIS_GAJI,
        self::JENIS_MAMIN,
        self::JENIS_PENDAMPING,
    ];

    protected $table = 'bku_nota';

    protected $fillable = [
        'jenis',
        'no_resi',
        'tanggal',
        'nama',
        'jabatan',
        'divisi',
        'asnaf',
        'kegiatan',
        'waktu',
        'sumber_dana',
        'total',
        'diperiksa_nama',
        'diperiksa_jabatan',
        'mengetahui1_nama',
        'mengetahui1_jabatan',
        'mengetahui2_nama',
        'mengetahui2_jabatan',
        'disetujui_nama',
        'disetujui_jabatan',
        'pengaju_nama',
        'pengaju_jabatan',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'tanggal' => 'date',
            'total' => 'float',
            'created_by' => 'integer',
        ];
    }

    public function items(): HasMany
    {
        return $this->hasMany(BkuNotaItem::class, 'nota_id')->orderBy('urut')->orderBy('id');
    }
}
