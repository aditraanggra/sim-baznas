<?php

namespace App\Models;

use App\Models\Concerns\MemilikiPembuat;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;
use LogicException;

class CashOpname extends Model
{
    use MemilikiPembuat;

    public const JENIS_KAS = [
        'kas_tunai',
        'kas_kecil',
    ];

    public const STATUS_DRAFT = 'draft';

    public const STATUS_FINAL = 'final';

    public const STATUS_BATAL = 'batal';

    public const PECAHAN_STANDAR = [
        ['pecahan' => 100000, 'jenis_uang' => 'kertas'],
        ['pecahan' => 50000, 'jenis_uang' => 'kertas'],
        ['pecahan' => 20000, 'jenis_uang' => 'kertas'],
        ['pecahan' => 10000, 'jenis_uang' => 'kertas'],
        ['pecahan' => 5000, 'jenis_uang' => 'kertas'],
        ['pecahan' => 2000, 'jenis_uang' => 'kertas'],
        ['pecahan' => 1000, 'jenis_uang' => 'kertas'],
        ['pecahan' => 1000, 'jenis_uang' => 'logam'],
        ['pecahan' => 500, 'jenis_uang' => 'logam'],
        ['pecahan' => 200, 'jenis_uang' => 'logam'],
        ['pecahan' => 100, 'jenis_uang' => 'logam'],
    ];

    protected $table = 'cash_opname';

    protected $fillable = [
        'uuid',
        'nomor',
        'tanggal',
        'jenis_kas',
        'coa_kas_id',
        'saldo_buku',
        'saldo_fisik',
        'selisih',
        'status',
        'catatan',
        'petugas_id',
        'saksi_id',
        'final_oleh',
        'final_at',
        'dibatalkan_oleh',
        'dibatalkan_at',
        'alasan_batal',
        'jurnal_penyesuaian_id',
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
            'tanggal' => 'date',
            'coa_kas_id' => 'integer',
            'saldo_buku' => 'integer',
            'saldo_fisik' => 'integer',
            'selisih' => 'integer',
            'petugas_id' => 'integer',
            'saksi_id' => 'integer',
            'final_oleh' => 'integer',
            'final_at' => 'datetime',
            'dibatalkan_oleh' => 'integer',
            'dibatalkan_at' => 'datetime',
            'jurnal_penyesuaian_id' => 'integer',
            'created_by' => 'integer',
        ];
    }

    public function delete(): ?bool
    {
        throw new LogicException('Data cash opname tidak boleh dihapus permanen; gunakan status batal.');
    }

    public function forceDelete(): ?bool
    {
        throw new LogicException('Data cash opname tidak boleh dihapus permanen; gunakan status batal.');
    }

    public function details(): HasMany
    {
        return $this->hasMany(CashOpnameDetail::class, 'cash_opname_id')
            ->orderByDesc('pecahan')
            ->orderBy('jenis_uang');
    }

    public function coaKas(): BelongsTo
    {
        return $this->belongsTo(Coa::class, 'coa_kas_id');
    }

    public function petugas(): BelongsTo
    {
        return $this->belongsTo(User::class, 'petugas_id');
    }

    public function saksi(): BelongsTo
    {
        return $this->belongsTo(User::class, 'saksi_id');
    }

    public function finalOleh(): BelongsTo
    {
        return $this->belongsTo(User::class, 'final_oleh');
    }

    public function dibatalkanOleh(): BelongsTo
    {
        return $this->belongsTo(User::class, 'dibatalkan_oleh');
    }

    public function jurnalPenyesuaian(): BelongsTo
    {
        return $this->belongsTo(Jurnal::class, 'jurnal_penyesuaian_id');
    }
}
