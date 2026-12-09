<?php

namespace App\Models;

use App\Models\Concerns\MemilikiPembuat;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class LaporanKinerja extends Model
{
    use MemilikiPembuat;

    public const JENIS_TAHUNAN = 'tahunan';

    public const JENIS_LIMA_TAHUNAN = 'lima_tahunan';

    public const STATUS_DRAFT = 'draft';

    public const STATUS_DISAHKAN = 'disahkan';

    public const STATUS_DIGANTIKAN = 'digantikan';

    public const STATUS_DIARSIPKAN = 'diarsipkan';

    protected $table = 'laporan_kinerja';

    protected $fillable = [
        'uuid',
        'nomor',
        'jenis',
        'tahun_anggaran_id',
        'tahun_mulai',
        'tahun_selesai',
        'judul',
        'versi',
        'induk_versi_id',
        'status',
        'ringkasan_eksekutif',
        'analisis_capaian',
        'kendala_tindak_lanjut',
        'catatan_pengesahan',
        'snapshot_data',
        'tanggal_pengesahan',
        'dokumen_arsip_id',
        'dibuat_oleh',
        'disahkan_oleh',
        'disahkan_at',
        'diarsipkan_oleh',
        'diarsipkan_at',
        'alasan_arsip',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'tahun_anggaran_id' => 'integer',
            'tahun_mulai' => 'integer',
            'tahun_selesai' => 'integer',
            'versi' => 'integer',
            'induk_versi_id' => 'integer',
            'snapshot_data' => 'array',
            'tanggal_pengesahan' => 'date',
            'dokumen_arsip_id' => 'integer',
            'dibuat_oleh' => 'integer',
            'disahkan_oleh' => 'integer',
            'disahkan_at' => 'datetime',
            'diarsipkan_oleh' => 'integer',
            'diarsipkan_at' => 'datetime',
            'created_by' => 'integer',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (self $laporan): void {
            if (empty($laporan->uuid)) {
                $laporan->uuid = (string) Str::uuid();
            }
        });

        static::deleting(fn () => throw new \LogicException('Tanpa hard delete pada Laporan Kinerja; gunakan status arsip.'));
    }

    public function tahunAnggaran(): BelongsTo
    {
        return $this->belongsTo(TahunAnggaran::class, 'tahun_anggaran_id');
    }

    public function indukVersi(): BelongsTo
    {
        return $this->belongsTo(self::class, 'induk_versi_id');
    }

    public function versiTurunan(): HasMany
    {
        return $this->hasMany(self::class, 'induk_versi_id');
    }

    public function dokumenArsip(): BelongsTo
    {
        return $this->belongsTo(DokumenArsip::class, 'dokumen_arsip_id');
    }

    public function pembuat(): BelongsTo
    {
        return $this->belongsTo(User::class, 'dibuat_oleh');
    }

    public function pengesah(): BelongsTo
    {
        return $this->belongsTo(User::class, 'disahkan_oleh');
    }

    public function pengarsip(): BelongsTo
    {
        return $this->belongsTo(User::class, 'diarsipkan_oleh');
    }

    public function periodeLabel(): string
    {
        return $this->jenis === self::JENIS_LIMA_TAHUNAN || $this->tahun_mulai !== $this->tahun_selesai
            ? "Periode {$this->tahun_mulai}–{$this->tahun_selesai}"
            : "Tahun {$this->tahun_mulai}";
    }

    public function jenisLabel(): string
    {
        return $this->jenis === self::JENIS_LIMA_TAHUNAN ? 'Lima Tahunan' : 'Tahunan';
    }
}
