<?php

namespace App\Models;

use App\Models\Concerns\MemilikiPembuat;
use App\Services\BerkasPrivatService;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Facades\Schema;

class Amil extends Model
{
    use MemilikiPembuat;

    public const STATUS_KEPEGAWAIAN = UserProfile::STATUS_KEPEGAWAIAN;

    public const STATUS_AKTIF = [
        'aktif' => 'Aktif',
        'cuti' => 'Cuti',
        'nonaktif' => 'Nonaktif Sementara',
        'berhenti' => 'Berhenti / Purna Tugas',
    ];

    public const JENIS_KELAMIN = UserProfile::JENIS_KELAMIN;

    public const PENDIDIKAN_OPSI = UserProfile::PENDIDIKAN_OPSI;

    protected $table = 'amil';

    protected $fillable = [
        'nip',
        'nama',
        'foto_berkas_id',
        'nik_encrypted',
        'nik_hash',
        'nik_masked',
        'tempat_lahir',
        'tanggal_lahir',
        'jenis_kelamin',
        'telepon',
        'email',
        'alamat',
        'pendidikan_terakhir',
        'jabatan_id',
        'jabatan_catatan',
        'bidang_id',
        'status_kepegawaian',
        'status_aktif',
        'tanggal_masuk',
        'tanggal_berhenti',
        'nomor_sk_terakhir',
        'catatan',
        'created_by',
    ];

    protected $hidden = [
        'nik_encrypted',
        'nik_hash',
    ];

    protected function casts(): array
    {
        return [
            'foto_berkas_id' => 'integer',
            'jabatan_id' => 'integer',
            'bidang_id' => 'integer',
            'tanggal_lahir' => 'date',
            'tanggal_masuk' => 'date',
            'tanggal_berhenti' => 'date',
            'created_by' => 'integer',
        ];
    }

    public function jabatan(): BelongsTo
    {
        return $this->belongsTo(Jabatan::class, 'jabatan_id');
    }

    public function bidang(): BelongsTo
    {
        return $this->belongsTo(Bidang::class, 'bidang_id');
    }

    public function fotoBerkas(): BelongsTo
    {
        return $this->belongsTo(BerkasPrivat::class, 'foto_berkas_id');
    }

    public function user(): HasOne
    {
        return $this->hasOne(User::class, 'amil_id');
    }

    public function dokumen(): HasMany
    {
        return $this->hasMany(AmilDokumen::class, 'amil_id');
    }

    public function dokumenAktif(): HasMany
    {
        return $this->hasMany(AmilDokumen::class, 'amil_id')
            ->whereNull('diarsipkan_at')
            ->orderByDesc('adalah_sk_aktif')
            ->orderByDesc('tanggal_terbit')
            ->orderByDesc('id');
    }

    public function skAktif(): HasOne
    {
        return $this->hasOne(AmilDokumen::class, 'amil_id')
            ->whereNull('diarsipkan_at')
            ->where('adalah_sk_aktif', true)
            ->latestOfMany('id');
    }

    public function namaJabatan(): ?string
    {
        return $this->jabatan?->nama ?: $this->jabatan_catatan;
    }

    public function nomorSkAktif(): ?string
    {
        return $this->skAktif?->nomor_dokumen ?: $this->nomor_sk_terakhir;
    }

    public function labelStatusKepegawaian(): ?string
    {
        if (! $this->status_kepegawaian) {
            return null;
        }

        return self::STATUS_KEPEGAWAIAN[$this->status_kepegawaian] ?? $this->status_kepegawaian;
    }

    public function labelStatusAktif(): string
    {
        return self::STATUS_AKTIF[$this->status_aktif] ?? $this->status_aktif;
    }

    public function labelJenisKelamin(): ?string
    {
        if (! $this->jenis_kelamin) {
            return null;
        }

        return self::JENIS_KELAMIN[$this->jenis_kelamin] ?? $this->jenis_kelamin;
    }

    public function avatarUrl(int $menitBerlaku = 60): ?string
    {
        $berkas = $this->relationLoaded('fotoBerkas')
            ? $this->fotoBerkas
            : $this->fotoBerkas()->first();

        if (! $berkas && Schema::hasTable('user_profiles')) {
            $user = $this->relationLoaded('user') ? $this->user : $this->user()->with('profile.fotoBerkas')->first();
            $berkas = $user?->profile?->fotoBerkas;
        }

        if (! $berkas) {
            return null;
        }

        return app(BerkasPrivatService::class)->urlBertandaTangan($berkas, $menitBerlaku, 'lihat');
    }

    /**
     * @return array{kode: string, label: string, sisa_hari: int|null, berlaku_sampai: string|null, berlaku_sampai_iso: string|null, nomor: string|null}
     */
    public function statusSkAktif(): array
    {
        $sk = $this->relationLoaded('skAktif') ? $this->skAktif : $this->skAktif()->first();

        if ($sk) {
            return $sk->statusMasaBerlaku();
        }

        if (! empty($this->nomor_sk_terakhir)) {
            return [
                'kode' => 'tanpa_batas',
                'label' => 'Berlaku Tetap',
                'sisa_hari' => null,
                'berlaku_sampai' => null,
                'berlaku_sampai_iso' => null,
                'nomor' => $this->nomor_sk_terakhir,
            ];
        }

        return [
            'kode' => 'belum_ada',
            'label' => 'Belum Ada SK',
            'sisa_hari' => null,
            'berlaku_sampai' => null,
            'berlaku_sampai_iso' => null,
            'nomor' => null,
        ];
    }
}
