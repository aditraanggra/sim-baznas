<?php

namespace App\Models;

use App\Models\Concerns\MemilikiPembuat;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class Aset extends Model
{
    use MemilikiPembuat;

    public const STATUS_AKTIF = 'aktif';

    public const STATUS_DIHAPUSBUKUKAN = 'dihapusbukukan';

    public const HAPUS_BUKU_MENUNGGU = 'menunggu';

    public const HAPUS_BUKU_DISETUJUI = 'disetujui';

    public const HAPUS_BUKU_DITOLAK = 'ditolak';

    public const SUMBER_PEROLEHAN = [
        'Hak Amil',
        'APBD / Hibah Pemerintah',
        'Hibah / Wakaf',
        'CSR / Mitra',
        'Lainnya',
    ];

    protected $table = 'aset';

    protected $fillable = [
        'uuid',
        'nomor_aset',
        'kategori_aset_id',
        'kondisi_id',
        'bidang_id',
        'penanggung_jawab_id',
        'penanggung_jawab_nama',
        'nama',
        'merk_tipe',
        'nomor_seri',
        'sumber_perolehan',
        'tanggal_perolehan',
        'nilai_perolehan',
        'umur_ekonomis_bulan',
        'nilai_residu_persen',
        'lokasi',
        'keterangan',
        'berkas_foto_id',
        'berkas_bukti_id',
        'status',
        'hapus_buku_status',
        'hapus_buku_alasan',
        'hapus_buku_diminta_oleh',
        'hapus_buku_diminta_at',
        'hapus_buku_diputuskan_oleh',
        'hapus_buku_diputuskan_at',
        'hapus_buku_catatan',
        'tanggal_hapus_buku',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'kategori_aset_id' => 'integer',
            'kondisi_id' => 'integer',
            'bidang_id' => 'integer',
            'penanggung_jawab_id' => 'integer',
            'tanggal_perolehan' => 'date',
            'nilai_perolehan' => 'integer',
            'umur_ekonomis_bulan' => 'integer',
            'nilai_residu_persen' => 'integer',
            'berkas_foto_id' => 'integer',
            'berkas_bukti_id' => 'integer',
            'hapus_buku_diminta_oleh' => 'integer',
            'hapus_buku_diminta_at' => 'datetime',
            'hapus_buku_diputuskan_oleh' => 'integer',
            'hapus_buku_diputuskan_at' => 'datetime',
            'tanggal_hapus_buku' => 'date',
            'created_by' => 'integer',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (self $aset): void {
            if (empty($aset->uuid)) {
                $aset->uuid = (string) Str::uuid();
            }
        });

        static::deleting(fn () => throw new \LogicException('Tanpa hard delete pada data aset; gunakan alur Hapus Buku.'));
    }

    public function kategori(): BelongsTo
    {
        return $this->belongsTo(KategoriAset::class, 'kategori_aset_id');
    }

    public function kondisi(): BelongsTo
    {
        return $this->belongsTo(KondisiAset::class, 'kondisi_id');
    }

    public function bidang(): BelongsTo
    {
        return $this->belongsTo(Bidang::class, 'bidang_id');
    }

    public function penanggungJawab(): BelongsTo
    {
        return $this->belongsTo(User::class, 'penanggung_jawab_id');
    }

    public function berkasFoto(): BelongsTo
    {
        return $this->belongsTo(BerkasPrivat::class, 'berkas_foto_id');
    }

    public function berkasBukti(): BelongsTo
    {
        return $this->belongsTo(BerkasPrivat::class, 'berkas_bukti_id');
    }

    public function pemintaHapusBuku(): BelongsTo
    {
        return $this->belongsTo(User::class, 'hapus_buku_diminta_oleh');
    }

    public function pemutusHapusBuku(): BelongsTo
    {
        return $this->belongsTo(User::class, 'hapus_buku_diputuskan_oleh');
    }

    public function penyusutan(): HasMany
    {
        return $this->hasMany(PenyusutanAset::class, 'aset_id')->orderBy('bulan_ke');
    }
}
