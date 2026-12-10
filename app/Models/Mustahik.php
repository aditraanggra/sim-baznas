<?php

namespace App\Models;

use App\Models\Concerns\MemilikiPembuat;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Mustahik extends Model
{
    use MemilikiPembuat, SoftDeletes;

    public const OPSI_MATA_PENCAHARIAN = [
        'Karyawan',
        'Petani',
        'Nelayan',
        'Penyedia Jasa',
        'Pedagang',
        'Peternak',
        'Buruh Harian Lepas',
        'Lainnya',
    ];

    protected $table = 'mustahik';

    protected $fillable = [
        'kode',
        'jenis',
        'nama',
        'nik_encrypted',
        'nik_hash',
        'nik_masked',
        'telepon',
        'telepon_norm',
        'alamat',
        'alamat_domisili',
        'alamat_usaha',
        'kecamatan_id',
        'desa_id',
        'penanggung_jawab',
        'nik_pj_encrypted',
        'nik_pj_hash',
        'nik_pj_masked',
        'jenis_kelamin_pj',
        'alamat_pj',
        'kecamatan_pj_id',
        'desa_pj_id',
        'mata_pencaharian',
        'mata_pencaharian_lainnya',
        'status_verifikasi',
        'diverifikasi_oleh',
        'waktu_verifikasi',
        'catatan_verifikasi',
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
            'waktu_verifikasi' => 'datetime',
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

    public function diverifikasiOleh(): BelongsTo
    {
        return $this->belongsTo(User::class, 'diverifikasi_oleh');
    }

    public function asnaf(): BelongsToMany
    {
        return $this->belongsToMany(Asnaf::class, 'mustahik_asnaf', 'mustahik_id', 'asnaf_id')
            ->withPivot('utama')
            ->withTimestamps();
    }

    public function asnafLinks(): HasMany
    {
        return $this->hasMany(MustahikAsnaf::class, 'mustahik_id');
    }

    public function dokumen(): HasMany
    {
        return $this->hasMany(MustahikDokumen::class, 'mustahik_id');
    }

    public function permohonan(): HasMany
    {
        return $this->hasMany(Permohonan::class, 'mustahik_id');
    }

    public function penyaluran(): HasMany
    {
        return $this->hasMany(Penyaluran::class, 'mustahik_id');
    }
}
