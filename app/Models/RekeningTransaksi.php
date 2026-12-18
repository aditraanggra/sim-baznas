<?php

namespace App\Models;

use App\Models\Concerns\MemilikiPembuat;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;
use LogicException;

class RekeningTransaksi extends Model
{
    use MemilikiPembuat;

    public const ARAH_MASUK = 'masuk';

    public const ARAH_KELUAR = 'keluar';

    public const SUMBER_BERITA_ACARA = 'berita_acara';

    public const SUMBER_NON_BA = 'non_ba';

    public const SUMBER_PINDAH_BUKU = 'pindah_buku';

    public const STATUS_DRAFT = 'draft';

    public const STATUS_FINAL = 'final';

    public const STATUS_BATAL = 'batal';

    public const KATEGORI_MASUK = [
        'setor_ba',
        'bagi_hasil',
        'hibah',
        'pengembalian_dana',
        'pindah_buku_masuk',
        'lainnya_masuk',
    ];

    public const KATEGORI_MASUK_NON_BA = [
        'bagi_hasil',
        'hibah',
        'pengembalian_dana',
        'lainnya_masuk',
    ];

    public const KATEGORI_KELUAR = [
        'penyaluran',
        'belanja_operasional',
        'tarik_tunai',
        'biaya_admin_bank',
        'pindah_buku_keluar',
        'lainnya_keluar',
    ];

    /** @var array<string, string> */
    public const LABEL_KATEGORI = [
        'setor_ba' => 'Setoran Berita Acara Pengumpulan',
        'bagi_hasil' => 'Bagi Hasil / Jasa Giro',
        'hibah' => 'Hibah / Bantuan',
        'pengembalian_dana' => 'Pengembalian Dana',
        'pindah_buku_masuk' => 'Pindah Buku Masuk Antar-Bank',
        'lainnya_masuk' => 'Penerimaan Rekening Lainnya',
        'penyaluran' => 'Penyaluran ZIS',
        'belanja_operasional' => 'Belanja Operasional',
        'tarik_tunai' => 'Tarik Tunai ke Kas',
        'biaya_admin_bank' => 'Biaya Administrasi Bank',
        'pindah_buku_keluar' => 'Pindah Buku Antar-Bank',
        'lainnya_keluar' => 'Pengeluaran Rekening Lainnya',
    ];

    protected $table = 'rekening_transaksi';

    protected $fillable = [
        'uuid',
        'nomor',
        'tanggal',
        'rekening_bank_id',
        'arah',
        'sumber_masuk',
        'kategori',
        'nominal',
        'no_referensi',
        'keterangan',
        'berkas_bukti_id',
        'pasangan_transaksi_id',
        'perlu_penyesuaian_ba',
        'catatan_penyesuaian_ba',
        'status',
        'difinalkan_oleh',
        'difinalkan_at',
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
            'rekening_bank_id' => 'integer',
            'nominal' => 'integer',
            'berkas_bukti_id' => 'integer',
            'pasangan_transaksi_id' => 'integer',
            'perlu_penyesuaian_ba' => 'boolean',
            'difinalkan_oleh' => 'integer',
            'difinalkan_at' => 'datetime',
            'dibatalkan_oleh' => 'integer',
            'dibatalkan_at' => 'datetime',
            'created_by' => 'integer',
        ];
    }

    public function delete(): ?bool
    {
        throw new LogicException('Transaksi rekening tidak boleh dihapus permanen; gunakan status batal.');
    }

    public function forceDelete(): ?bool
    {
        throw new LogicException('Transaksi rekening tidak boleh dihapus permanen; gunakan status batal.');
    }

    public function labelKategori(): string
    {
        return self::LABEL_KATEGORI[$this->kategori] ?? $this->kategori;
    }

    public function rekeningBank(): BelongsTo
    {
        return $this->belongsTo(RekeningBank::class, 'rekening_bank_id');
    }

    public function berkasBukti(): BelongsTo
    {
        return $this->belongsTo(BerkasPrivat::class, 'berkas_bukti_id');
    }

    public function pasanganTransaksi(): BelongsTo
    {
        return $this->belongsTo(self::class, 'pasangan_transaksi_id');
    }

    public function alokasiBa(): HasMany
    {
        return $this->hasMany(RekeningTransaksiBa::class, 'rekening_transaksi_id')->orderBy('id');
    }

    public function beritaAcara(): BelongsToMany
    {
        return $this->belongsToMany(
            BeritaAcaraPenerimaan::class,
            'rekening_transaksi_ba',
            'rekening_transaksi_id',
            'berita_acara_penerimaan_id'
        )->withPivot(['nominal_alokasi', 'catatan'])->withTimestamps();
    }

    public function difinalkanOleh(): BelongsTo
    {
        return $this->belongsTo(User::class, 'difinalkan_oleh');
    }

    public function dibatalkanOleh(): BelongsTo
    {
        return $this->belongsTo(User::class, 'dibatalkan_oleh');
    }
}
