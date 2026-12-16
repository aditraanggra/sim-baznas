<?php

namespace App\Models;

use App\Models\Concerns\MemilikiPembuat;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;
use LogicException;

class LaporanKeuangan extends Model
{
    use MemilikiPembuat;

    public const JENIS_BULANAN = 'bulanan';

    public const JENIS_TRIWULAN = 'triwulan';

    public const JENIS_SEMESTER = 'semester';

    public const JENIS_TAHUNAN = 'tahunan';

    public const JENIS_PERIODE_LIST = [
        self::JENIS_BULANAN,
        self::JENIS_TRIWULAN,
        self::JENIS_SEMESTER,
        self::JENIS_TAHUNAN,
    ];

    public const AUDIT_UNAUDITED = 'unaudited';

    public const AUDIT_AUDITED = 'audited';

    public const MODE_LENGKAP_6 = 'lengkap_6';

    public const MODE_RINGKAS_PSAK_4 = 'ringkas_psak_4';

    public const STATUS_DRAFT = 'draft';

    public const STATUS_DISAHKAN = 'disahkan';

    public const STATUS_DIGANTIKAN = 'digantikan';

    public const STATUS_ARSIP = 'arsip';

    protected $table = 'laporan_keuangan';

    protected $fillable = [
        'uuid',
        'nomor',
        'judul',
        'tahun',
        'jenis_periode',
        'bulan_awal',
        'bulan_akhir',
        'periode_label',
        'status_audit',
        'mode_kelompok',
        'status',
        'versi',
        'induk_versi_id',
        'narasi_calk',
        'snapshot_data',
        'dokumen_arsip_id',
        'berkas_pdf_id',
        'berkas_audit_eksternal_id',
        'disahkan_oleh',
        'disahkan_at',
        'catatan_pengesahan',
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
            'tahun' => 'integer',
            'bulan_awal' => 'integer',
            'bulan_akhir' => 'integer',
            'versi' => 'integer',
            'induk_versi_id' => 'integer',
            'narasi_calk' => 'array',
            'snapshot_data' => 'array',
            'dokumen_arsip_id' => 'integer',
            'berkas_pdf_id' => 'integer',
            'berkas_audit_eksternal_id' => 'integer',
            'disahkan_oleh' => 'integer',
            'disahkan_at' => 'datetime',
            'created_by' => 'integer',
        ];
    }

    public function delete(): ?bool
    {
        throw new LogicException('Laporan keuangan tidak boleh dihapus permanen; gunakan status arsip.');
    }

    public function forceDelete(): ?bool
    {
        throw new LogicException('Laporan keuangan tidak boleh dihapus permanen; gunakan status arsip.');
    }

    public function indukVersi(): BelongsTo
    {
        return $this->belongsTo(self::class, 'induk_versi_id');
    }

    public function revisiTurunan(): HasMany
    {
        return $this->hasMany(self::class, 'induk_versi_id');
    }

    public function dokumenArsip(): BelongsTo
    {
        return $this->belongsTo(DokumenArsip::class, 'dokumen_arsip_id');
    }

    public function berkasPdf(): BelongsTo
    {
        return $this->belongsTo(BerkasPrivat::class, 'berkas_pdf_id');
    }

    public function berkasAuditEksternal(): BelongsTo
    {
        return $this->belongsTo(BerkasPrivat::class, 'berkas_audit_eksternal_id');
    }

    public function disahkanOleh(): BelongsTo
    {
        return $this->belongsTo(User::class, 'disahkan_oleh');
    }
}
