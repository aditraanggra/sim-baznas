<?php

namespace App\Models;

use App\Models\Concerns\MemilikiPembuat;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AmilDokumen extends Model
{
    use MemilikiPembuat;

    public const JENIS = [
        'sk_pengangkatan' => 'SK Pengangkatan',
        'sk_kontrak' => 'SK Kontrak / Perpanjangan',
        'sk_mutasi' => 'SK Penugasan / Mutasi',
        'ktp' => 'KTP / Identitas',
        'kk' => 'Kartu Keluarga',
        'ijazah' => 'Ijazah Terakhir',
        'sertifikat' => 'Sertifikat Kompetensi / Pelatihan',
        'npwp_bpjs' => 'NPWP / BPJS',
        'lainnya' => 'Dokumen Kepegawaian Lainnya',
    ];

    public const JENIS_SK = [
        'sk_pengangkatan',
        'sk_kontrak',
        'sk_mutasi',
    ];

    protected $table = 'amil_dokumen';

    protected $fillable = [
        'amil_id',
        'jenis',
        'judul',
        'nomor_dokumen',
        'tanggal_terbit',
        'berlaku_mulai',
        'berlaku_sampai',
        'adalah_sk_aktif',
        'berkas_privat_id',
        'keterangan',
        'diarsipkan_at',
        'diarsipkan_oleh',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'amil_id' => 'integer',
            'tanggal_terbit' => 'date',
            'berlaku_mulai' => 'date',
            'berlaku_sampai' => 'date',
            'adalah_sk_aktif' => 'boolean',
            'berkas_privat_id' => 'integer',
            'diarsipkan_at' => 'datetime',
            'diarsipkan_oleh' => 'integer',
            'created_by' => 'integer',
        ];
    }

    public function amil(): BelongsTo
    {
        return $this->belongsTo(Amil::class, 'amil_id');
    }

    public function berkas(): BelongsTo
    {
        return $this->belongsTo(BerkasPrivat::class, 'berkas_privat_id');
    }

    public function pengarsip(): BelongsTo
    {
        return $this->belongsTo(User::class, 'diarsipkan_oleh');
    }

    public function adalahJenisSk(): bool
    {
        return in_array($this->jenis, self::JENIS_SK, true);
    }

    public function labelJenis(): string
    {
        return self::JENIS[$this->jenis] ?? $this->jenis;
    }

    /**
     * @return array{kode: string, label: string, sisa_hari: int|null, berlaku_sampai: string|null, berlaku_sampai_iso: string|null, nomor: string|null}
     */
    public function statusMasaBerlaku(): array
    {
        if ($this->berlaku_sampai === null) {
            return [
                'kode' => 'tanpa_batas',
                'label' => 'Berlaku Tetap',
                'sisa_hari' => null,
                'berlaku_sampai' => null,
                'berlaku_sampai_iso' => null,
                'nomor' => $this->nomor_dokumen,
            ];
        }

        $sisaHari = (int) now()->startOfDay()->diffInDays($this->berlaku_sampai->copy()->startOfDay(), false);

        if ($sisaHari < 0) {
            $kode = 'kedaluwarsa';
            $label = 'Kedaluwarsa';
        } elseif ($sisaHari <= 60) {
            $kode = 'segera_habis';
            $label = $sisaHari === 0 ? 'Habis Hari Ini' : "Segera Habis ({$sisaHari} hari)";
        } else {
            $kode = 'aktif';
            $label = "Aktif ({$sisaHari} hari)";
        }

        return [
            'kode' => $kode,
            'label' => $label,
            'sisa_hari' => $sisaHari,
            'berlaku_sampai' => $this->berlaku_sampai->format('d/m/Y'),
            'berlaku_sampai_iso' => $this->berlaku_sampai->toDateString(),
            'nomor' => $this->nomor_dokumen,
        ];
    }
}
