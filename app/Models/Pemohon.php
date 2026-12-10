<?php

namespace App\Models;

use App\Models\Concerns\MemilikiPembuat;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Pemohon extends Model
{
    use MemilikiPembuat, SoftDeletes;

    protected $table = 'pemohon';

    protected $fillable = [
        'kode',
        'jenis',
        'nama',
        'nik_encrypted',
        'nik_hash',
        'nik_masked',
        'telepon',
        'telepon_norm',
        'hubungan',
        'alamat',
        'kecamatan_id',
        'desa_id',
        'user_id',
        'penanggung_jawab',
        'nik_pj_encrypted',
        'nik_pj_hash',
        'nik_pj_masked',
        'jenis_kelamin_pj',
        'alamat_pj',
        'kecamatan_pj_id',
        'desa_pj_id',
        'aktif',
        'created_by',
    ];

    protected $hidden = [
        'nik_encrypted',
        'nik_hash',
        'nik_pj_encrypted',
        'nik_pj_hash',
    ];

    protected function casts(): array
    {
        return [
            'kecamatan_id' => 'integer',
            'desa_id' => 'integer',
            'user_id' => 'integer',
            'kecamatan_pj_id' => 'integer',
            'desa_pj_id' => 'integer',
            'aktif' => 'boolean',
        ];
    }

    public function kecamatan(): BelongsTo
    {
        return $this->belongsTo(Kecamatan::class, 'kecamatan_id');
    }

    public function desa(): BelongsTo
    {
        return $this->belongsTo(Desa::class, 'desa_id');
    }

    public function kecamatanPj(): BelongsTo
    {
        return $this->belongsTo(Kecamatan::class, 'kecamatan_pj_id');
    }

    public function desaPj(): BelongsTo
    {
        return $this->belongsTo(Desa::class, 'desa_pj_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function permohonan(): HasMany
    {
        return $this->hasMany(Permohonan::class, 'pemohon_id');
    }
}
