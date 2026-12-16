<?php

namespace App\Models;

use App\Models\Concerns\MemilikiPembuat;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;
use LogicException;

class PosisiKeuanganLaporan extends Model
{
    use MemilikiPembuat;

    public const STATUS_DRAFT = 'draft';

    public const STATUS_FINAL = 'final';

    public const STATUS_ARSIP = 'arsip';

    protected $table = 'posisi_keuangan_laporan';

    protected $fillable = [
        'uuid',
        'tanggal_periode',
        'tanggal_cutoff',
        'saldo_awal',
        'kas_bank',
        'kas_tunai',
        'status',
        'catatan',
        'difinalkan_oleh',
        'difinalkan_at',
        'dibuka_kembali_oleh',
        'dibuka_kembali_at',
        'alasan_buka_kunci',
        'created_by',
    ];

    protected static function booted(): void
    {
        static::creating(function (self $model): void {
            $model->uuid ??= (string) Str::uuid();
        });
    }

    protected function casts(): array
    {
        return [
            'tanggal_periode' => 'date',
            'tanggal_cutoff' => 'date',
            'saldo_awal' => 'integer',
            'kas_bank' => 'integer',
            'kas_tunai' => 'integer',
            'difinalkan_oleh' => 'integer',
            'difinalkan_at' => 'datetime',
            'dibuka_kembali_oleh' => 'integer',
            'dibuka_kembali_at' => 'datetime',
            'created_by' => 'integer',
        ];
    }

    public function delete(): ?bool
    {
        throw new LogicException('Laporan posisi keuangan tidak boleh dihapus permanen; gunakan status arsip.');
    }

    public function forceDelete(): ?bool
    {
        throw new LogicException('Laporan posisi keuangan tidak boleh dihapus permanen; gunakan status arsip.');
    }

    public function items(): HasMany
    {
        return $this->hasMany(PosisiKeuanganItem::class, 'laporan_id')->orderBy('urutan')->orderBy('id');
    }

    public function rekeningList(): HasMany
    {
        return $this->hasMany(PosisiKeuanganRekening::class, 'laporan_id')->orderBy('urutan')->orderBy('id');
    }

    public function difinalkanOleh(): BelongsTo
    {
        return $this->belongsTo(User::class, 'difinalkan_oleh');
    }

    public function dibukaKembaliOleh(): BelongsTo
    {
        return $this->belongsTo(User::class, 'dibuka_kembali_oleh');
    }
}
