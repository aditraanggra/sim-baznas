<?php

namespace App\Models;

use App\Models\Concerns\MemilikiPembuat;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;
use LogicException;

class PengembalianSisaDana extends Model
{
    use MemilikiPembuat;

    public const STATUS_FINAL = 'final';

    public const STATUS_BATAL = 'batal';

    protected $table = 'pengembalian_sisa_dana';

    protected $fillable = [
        'uuid',
        'nomor',
        'permohonan_id',
        'tanggal',
        'jumlah',
        'dana_kelompok_id',
        'sumber_dana_id',
        'metode_bayar_id',
        'coa_kas_id',
        'penyetor',
        'keterangan',
        'berkas_bukti_id',
        'status',
        'diterima_oleh',
        'diterima_at',
        'dibatalkan_oleh',
        'dibatalkan_at',
        'alasan_batal',
        'catatan',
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
            'permohonan_id' => 'integer',
            'tanggal' => 'date',
            'jumlah' => 'integer',
            'dana_kelompok_id' => 'integer',
            'sumber_dana_id' => 'integer',
            'metode_bayar_id' => 'integer',
            'coa_kas_id' => 'integer',
            'berkas_bukti_id' => 'integer',
            'diterima_oleh' => 'integer',
            'diterima_at' => 'datetime',
            'dibatalkan_oleh' => 'integer',
            'dibatalkan_at' => 'datetime',
            'created_by' => 'integer',
        ];
    }

    public function delete(): ?bool
    {
        throw new LogicException('Pengembalian sisa dana tidak boleh dihapus permanen; gunakan status batal.');
    }

    public function forceDelete(): ?bool
    {
        throw new LogicException('Pengembalian sisa dana tidak boleh dihapus permanen; gunakan status batal.');
    }

    public function permohonan(): BelongsTo
    {
        return $this->belongsTo(Permohonan::class, 'permohonan_id');
    }

    public function danaKelompok(): BelongsTo
    {
        return $this->belongsTo(DanaKelompok::class, 'dana_kelompok_id');
    }

    public function sumberDana(): BelongsTo
    {
        return $this->belongsTo(SumberDana::class, 'sumber_dana_id');
    }

    public function metodeBayar(): BelongsTo
    {
        return $this->belongsTo(MetodeBayar::class, 'metode_bayar_id');
    }

    public function coaKas(): BelongsTo
    {
        return $this->belongsTo(Coa::class, 'coa_kas_id');
    }

    public function berkasBukti(): BelongsTo
    {
        return $this->belongsTo(BerkasPrivat::class, 'berkas_bukti_id');
    }

    public function diterimaOleh(): BelongsTo
    {
        return $this->belongsTo(User::class, 'diterima_oleh');
    }

    public function dibatalkanOleh(): BelongsTo
    {
        return $this->belongsTo(User::class, 'dibatalkan_oleh');
    }
}
