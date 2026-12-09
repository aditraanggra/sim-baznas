<?php

namespace App\Models;

use App\Models\Concerns\MemilikiPembuat;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PeriodeAkuntansi extends Model
{
    use MemilikiPembuat;

    public const STATUS_TERBUKA = 'terbuka';

    public const STATUS_TUTUP = 'tutup';

    protected $table = 'periode_akuntansi';

    protected $fillable = [
        'tahun',
        'bulan',
        'status',
        'ditutup_oleh',
        'ditutup_at',
        'dibuka_kembali_oleh',
        'dibuka_kembali_at',
        'alasan_buka_kembali',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'tahun' => 'integer',
            'bulan' => 'integer',
            'ditutup_oleh' => 'integer',
            'ditutup_at' => 'datetime',
            'dibuka_kembali_oleh' => 'integer',
            'dibuka_kembali_at' => 'datetime',
            'created_by' => 'integer',
        ];
    }

    public function penyusutan(): HasMany
    {
        return $this->hasMany(PenyusutanAset::class, 'periode_id');
    }

    public function penutup(): BelongsTo
    {
        return $this->belongsTo(User::class, 'ditutup_oleh');
    }

    public function pembukaKembali(): BelongsTo
    {
        return $this->belongsTo(User::class, 'dibuka_kembali_oleh');
    }

    public function labelPeriode(): string
    {
        return Carbon::create($this->tahun, $this->bulan, 1)
            ->locale('id')
            ->translatedFormat('F Y');
    }
}
