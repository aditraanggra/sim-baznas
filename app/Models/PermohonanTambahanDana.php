<?php

namespace App\Models;

use App\Models\Concerns\MemilikiPembuat;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use LogicException;

class PermohonanTambahanDana extends Model
{
    use MemilikiPembuat;

    public const STATUS_MENUNGGU_ACC_KETUA = 'menunggu_acc_ketua';

    public const STATUS_MENUNGGU_KEUANGAN = 'menunggu_keuangan';

    public const STATUS_DICAIRKAN = 'dicairkan';

    public const STATUS_DITOLAK = 'ditolak';

    public const STATUS_DIBATALKAN = 'dibatalkan';

    /** @var list<string> */
    public const STATUS_AKTIF = [
        self::STATUS_MENUNGGU_ACC_KETUA,
        self::STATUS_MENUNGGU_KEUANGAN,
    ];

    protected $table = 'permohonan_tambahan_dana';

    protected $fillable = [
        'permohonan_id',
        'urutan',
        'nominal_usulan',
        'nominal_disetujui',
        'alasan',
        'berkas_pendukung_id',
        'status',
        'diajukan_oleh',
        'diajukan_at',
        'diproses_ketua_oleh',
        'diproses_ketua_at',
        'catatan_ketua',
        'dicairkan_at',
        'dibatalkan_oleh',
        'dibatalkan_at',
        'alasan_batal',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'permohonan_id' => 'integer',
            'urutan' => 'integer',
            'nominal_usulan' => 'integer',
            'nominal_disetujui' => 'integer',
            'berkas_pendukung_id' => 'integer',
            'diajukan_oleh' => 'integer',
            'diajukan_at' => 'datetime',
            'diproses_ketua_oleh' => 'integer',
            'diproses_ketua_at' => 'datetime',
            'dicairkan_at' => 'datetime',
            'dibatalkan_oleh' => 'integer',
            'dibatalkan_at' => 'datetime',
            'created_by' => 'integer',
        ];
    }

    public function delete(): ?bool
    {
        throw new LogicException('Pengajuan tambahan dana tidak boleh dihapus permanen; gunakan status dibatalkan.');
    }

    public function forceDelete(): ?bool
    {
        throw new LogicException('Pengajuan tambahan dana tidak boleh dihapus permanen; gunakan status dibatalkan.');
    }

    public function permohonan(): BelongsTo
    {
        return $this->belongsTo(Permohonan::class, 'permohonan_id');
    }

    public function berkasPendukung(): BelongsTo
    {
        return $this->belongsTo(BerkasPrivat::class, 'berkas_pendukung_id');
    }

    public function diajukanOleh(): BelongsTo
    {
        return $this->belongsTo(User::class, 'diajukan_oleh');
    }

    public function diprosesKetuaOleh(): BelongsTo
    {
        return $this->belongsTo(User::class, 'diproses_ketua_oleh');
    }

    public function dibatalkanOleh(): BelongsTo
    {
        return $this->belongsTo(User::class, 'dibatalkan_oleh');
    }

    public function pengeluaranKas(): HasMany
    {
        return $this->hasMany(PengeluaranKas::class, 'permohonan_tambahan_dana_id');
    }

    public function pengeluaranKasAktif(): HasOne
    {
        return $this->hasOne(PengeluaranKas::class, 'permohonan_tambahan_dana_id')
            ->where('status', '!=', PengeluaranKas::STATUS_BATAL)
            ->orderByDesc('id');
    }

    public function nominalEfektif(): int
    {
        return (int) ($this->nominal_disetujui ?? $this->nominal_usulan);
    }

    public function adalahAktif(): bool
    {
        return in_array($this->status, self::STATUS_AKTIF, true);
    }

    public static function labelStatusUntuk(string $status): string
    {
        return match ($status) {
            self::STATUS_MENUNGGU_ACC_KETUA => 'Menunggu ACC Ketua',
            self::STATUS_MENUNGGU_KEUANGAN => 'Menunggu Penyerahan Keuangan',
            self::STATUS_DICAIRKAN => 'Dana Tambahan Diserahkan',
            self::STATUS_DITOLAK => 'Ditolak Ketua',
            self::STATUS_DIBATALKAN => 'Dibatalkan',
            default => str_replace('_', ' ', $status),
        };
    }
}
