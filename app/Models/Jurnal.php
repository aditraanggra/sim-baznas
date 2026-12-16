<?php

namespace App\Models;

use App\Models\Concerns\MemilikiPembuat;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Str;
use LogicException;

class Jurnal extends Model
{
    use MemilikiPembuat;

    public const SUMBER_OTOMATIS = 'otomatis';

    public const SUMBER_MANUAL = 'manual';

    public const SUMBER_SALDO_AWAL = 'saldo_awal';

    public const SUMBER_JURNAL_BALIK = 'jurnal_balik';

    public const SUMBER_LIST = [
        self::SUMBER_OTOMATIS,
        self::SUMBER_MANUAL,
        self::SUMBER_SALDO_AWAL,
        self::SUMBER_JURNAL_BALIK,
    ];

    public const STATUS_DRAFT = 'draft';

    public const STATUS_POSTED = 'posted';

    public const STATUS_BATAL = 'batal';

    protected $table = 'jurnal';

    protected $fillable = [
        'uuid',
        'nomor',
        'tanggal',
        'periode_id',
        'sumber',
        'ref_tabel',
        'ref_id',
        'jurnal_asal_id',
        'keterangan',
        'total_debit',
        'total_kredit',
        'status',
        'dibuat_oleh',
        'diposting_oleh',
        'diposting_at',
        'dibatalkan_oleh',
        'dibatalkan_at',
        'alasan_batal',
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
            'periode_id' => 'integer',
            'ref_id' => 'integer',
            'jurnal_asal_id' => 'integer',
            'total_debit' => 'integer',
            'total_kredit' => 'integer',
            'dibuat_oleh' => 'integer',
            'diposting_oleh' => 'integer',
            'diposting_at' => 'datetime',
            'dibatalkan_oleh' => 'integer',
            'dibatalkan_at' => 'datetime',
            'created_by' => 'integer',
        ];
    }

    public function delete(): ?bool
    {
        throw new LogicException('Data jurnal tidak boleh dihapus permanen; gunakan status batal atau jurnal balik.');
    }

    public function forceDelete(): ?bool
    {
        throw new LogicException('Data jurnal tidak boleh dihapus permanen; gunakan status batal atau jurnal balik.');
    }

    public function details(): HasMany
    {
        return $this->hasMany(JurnalDetail::class, 'jurnal_id')->orderBy('urutan')->orderBy('id');
    }

    public function periode(): BelongsTo
    {
        return $this->belongsTo(PeriodeAkuntansi::class, 'periode_id');
    }

    public function jurnalAsal(): BelongsTo
    {
        return $this->belongsTo(self::class, 'jurnal_asal_id');
    }

    public function jurnalBalik(): HasOne
    {
        return $this->hasOne(self::class, 'jurnal_asal_id');
    }

    public function dibuatOleh(): BelongsTo
    {
        return $this->belongsTo(User::class, 'dibuat_oleh');
    }

    public function dipostingOleh(): BelongsTo
    {
        return $this->belongsTo(User::class, 'diposting_oleh');
    }

    public function dibatalkanOleh(): BelongsTo
    {
        return $this->belongsTo(User::class, 'dibatalkan_oleh');
    }
}
