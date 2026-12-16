<?php

namespace App\Models;

use App\Models\Concerns\MemilikiPembuat;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

class SumberDana extends Model
{
    use MemilikiPembuat, SoftDeletes;

    protected $table = 'sumber_dana';

    protected $fillable = [
        'kode',
        'nama',
        'jenis_dana_id',
        'dana_kelompok_id',
        'terikat',
        'coa_penerimaan_id',
        'coa_penyaluran_id',
        'coa_hak_amil_id',
        'aktif',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'jenis_dana_id' => 'integer',
            'dana_kelompok_id' => 'integer',
            'terikat' => 'boolean',
            'coa_penerimaan_id' => 'integer',
            'coa_penyaluran_id' => 'integer',
            'coa_hak_amil_id' => 'integer',
            'aktif' => 'boolean',
        ];
    }

    public function jenisDana(): BelongsTo
    {
        return $this->belongsTo(JenisDana::class, 'jenis_dana_id');
    }

    public function danaKelompok(): BelongsTo
    {
        return $this->belongsTo(DanaKelompok::class, 'dana_kelompok_id');
    }

    public function coaPenerimaan(): BelongsTo
    {
        return $this->belongsTo(Coa::class, 'coa_penerimaan_id');
    }

    public function coaPenyaluran(): BelongsTo
    {
        return $this->belongsTo(Coa::class, 'coa_penyaluran_id');
    }

    public function coaHakAmil(): BelongsTo
    {
        return $this->belongsTo(Coa::class, 'coa_hak_amil_id');
    }

    public function pengaturanSaldo(): HasOne
    {
        return $this->hasOne(SaldoDanaPengaturan::class, 'sumber_dana_id');
    }

    public function penyesuaianSaldo(): HasMany
    {
        return $this->hasMany(SaldoDanaPenyesuaian::class, 'sumber_dana_id');
    }
}
