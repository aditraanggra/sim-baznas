<?php

namespace App\Models;

use App\Models\Concerns\MemilikiPembuat;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use LogicException;

class Coa extends Model
{
    use MemilikiPembuat, SoftDeletes;

    protected $table = 'coa';

    public const TIPE = [
        'aset',
        'liabilitas',
        'saldo_dana',
        'penerimaan',
        'penyaluran_beban',
    ];

    public const POSISI_NORMAL = [
        'debit',
        'kredit',
    ];

    public const KELOMPOK_PSAK = [
        'zakat',
        'infak',
        'amil',
        'nonhalal',
        'umum',
    ];

    public const KATEGORI_ARUS_KAS = [
        'operasi',
        'investasi',
        'pendanaan',
        'kas_setara_kas',
    ];

    protected $fillable = [
        'kode',
        'nama',
        'parent_id',
        'level',
        'tipe',
        'sub_tipe',
        'posisi_normal',
        'dana_kelompok_id',
        'kelompok_psak',
        'kategori_arus_kas',
        'bisa_diposting',
        'is_sistem',
        'urutan',
        'keterangan',
        'aktif',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'parent_id' => 'integer',
            'level' => 'integer',
            'dana_kelompok_id' => 'integer',
            'bisa_diposting' => 'boolean',
            'is_sistem' => 'boolean',
            'urutan' => 'integer',
            'aktif' => 'boolean',
            'created_by' => 'integer',
        ];
    }

    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    public function children(): HasMany
    {
        return $this->hasMany(self::class, 'parent_id')->orderBy('urutan')->orderBy('kode');
    }

    public function danaKelompok(): BelongsTo
    {
        return $this->belongsTo(DanaKelompok::class, 'dana_kelompok_id');
    }

    public function forceDelete(): ?bool
    {
        throw new LogicException('Data COA tidak boleh dihapus permanen; gunakan status nonaktif.');
    }
}
