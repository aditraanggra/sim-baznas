<?php

namespace App\Models;

use App\Models\Concerns\MemilikiPembuat;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;
use LogicException;

class PengeluaranKas extends Model
{
    use MemilikiPembuat;

    public const JENIS_PENYALURAN_BANTUAN = 'penyaluran_bantuan';

    public const JENIS = [
        self::JENIS_PENYALURAN_BANTUAN,
        'operasional',
        'aset',
        'non_permohonan',
        'mutasi_kas_bank',
    ];

    public const STATUS_DRAFT = 'draft';

    public const STATUS_MENUNGGU_PERSETUJUAN = 'menunggu_persetujuan';

    public const STATUS_FINAL = 'final';

    public const STATUS_BATAL = 'batal';

    protected $table = 'pengeluaran_kas';

    protected $fillable = [
        'uuid',
        'nomor',
        'tanggal',
        'jenis',
        'status',
        'uraian',
        'penerima',
        'dana_kelompok_id',
        'sumber_dana_id',
        'metode_bayar_id',
        'rekening_id',
        'rekening_tujuan_id',
        'coa_kas_id',
        'coa_lawan_id',
        'pos_anggaran_id',
        'aset_id',
        'permohonan_id',
        'permohonan_tambahan_dana_id',
        'jumlah',
        'berkas_bukti_id',
        'diajukan_oleh',
        'diajukan_at',
        'disetujui_oleh',
        'disetujui_at',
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
            'tanggal' => 'date',
            'dana_kelompok_id' => 'integer',
            'sumber_dana_id' => 'integer',
            'metode_bayar_id' => 'integer',
            'rekening_id' => 'integer',
            'rekening_tujuan_id' => 'integer',
            'coa_kas_id' => 'integer',
            'coa_lawan_id' => 'integer',
            'pos_anggaran_id' => 'integer',
            'aset_id' => 'integer',
            'permohonan_id' => 'integer',
            'permohonan_tambahan_dana_id' => 'integer',
            'jumlah' => 'integer',
            'berkas_bukti_id' => 'integer',
            'diajukan_oleh' => 'integer',
            'diajukan_at' => 'datetime',
            'disetujui_oleh' => 'integer',
            'disetujui_at' => 'datetime',
            'dibatalkan_oleh' => 'integer',
            'dibatalkan_at' => 'datetime',
            'created_by' => 'integer',
        ];
    }

    public function delete(): ?bool
    {
        throw new LogicException('Transaksi pengeluaran kas tidak boleh dihapus permanen; gunakan status batal.');
    }

    public function forceDelete(): ?bool
    {
        throw new LogicException('Transaksi pengeluaran kas tidak boleh dihapus permanen; gunakan status batal.');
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

    public function rekening(): BelongsTo
    {
        return $this->belongsTo(RekeningBank::class, 'rekening_id');
    }

    public function rekeningTujuan(): BelongsTo
    {
        return $this->belongsTo(RekeningBank::class, 'rekening_tujuan_id');
    }

    public function coaKas(): BelongsTo
    {
        return $this->belongsTo(Coa::class, 'coa_kas_id');
    }

    public function coaLawan(): BelongsTo
    {
        return $this->belongsTo(Coa::class, 'coa_lawan_id');
    }

    public function posAnggaran(): BelongsTo
    {
        return $this->belongsTo(PosAnggaran::class, 'pos_anggaran_id');
    }

    public function aset(): BelongsTo
    {
        return $this->belongsTo(Aset::class, 'aset_id');
    }

    public function permohonan(): BelongsTo
    {
        return $this->belongsTo(Permohonan::class, 'permohonan_id');
    }

    public function tambahanDana(): BelongsTo
    {
        return $this->belongsTo(PermohonanTambahanDana::class, 'permohonan_tambahan_dana_id');
    }

    public function adalahPenyaluranBantuan(): bool
    {
        return $this->jenis === self::JENIS_PENYALURAN_BANTUAN && $this->permohonan_id !== null;
    }

    public function adalahTambahanDana(): bool
    {
        return $this->adalahPenyaluranBantuan() && $this->permohonan_tambahan_dana_id !== null;
    }

    public function berkasBukti(): BelongsTo
    {
        return $this->belongsTo(BerkasPrivat::class, 'berkas_bukti_id');
    }

    public function diajukanOleh(): BelongsTo
    {
        return $this->belongsTo(User::class, 'diajukan_oleh');
    }

    public function disetujuiOleh(): BelongsTo
    {
        return $this->belongsTo(User::class, 'disetujui_oleh');
    }

    public function dibatalkanOleh(): BelongsTo
    {
        return $this->belongsTo(User::class, 'dibatalkan_oleh');
    }

    public function cetakLogs(): HasMany
    {
        return $this->hasMany(PengeluaranKasCetakLog::class, 'pengeluaran_kas_id')->orderByDesc('cetak_ke');
    }
}
