<?php

namespace App\Models;

use App\Models\Concerns\MemilikiPembuat;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class UserProfile extends Model
{
    use MemilikiPembuat;

    public const STATUS_KEPEGAWAIAN = [
        'pimpinan' => 'Pimpinan / Komisioner',
        'tetap' => 'Pelaksana Tetap',
        'kontrak' => 'Pelaksana Kontrak',
        'honorer_magang' => 'Honorer / Magang',
    ];

    public const PENDIDIKAN_OPSI = [
        'SD',
        'SMP',
        'SMA/SMK',
        'D1',
        'D2',
        'D3',
        'D4/S1',
        'S2',
        'S3',
    ];

    public const JENIS_KELAMIN = [
        'L' => 'Laki-laki',
        'P' => 'Perempuan',
    ];

    protected $table = 'user_profiles';

    protected $fillable = [
        'user_id',
        'foto_berkas_id',
        'nik_encrypted',
        'nik_hash',
        'nik_masked',
        'tempat_lahir',
        'tanggal_lahir',
        'jenis_kelamin',
        'telepon',
        'alamat',
        'pendidikan_terakhir',
        'nip',
        'jabatan',
        'bidang_id',
        'status_kepegawaian',
        'tanggal_masuk',
        'nomor_sk',
        'created_by',
    ];

    protected $hidden = [
        'nik_encrypted',
        'nik_hash',
    ];

    protected function casts(): array
    {
        return [
            'user_id' => 'integer',
            'foto_berkas_id' => 'integer',
            'bidang_id' => 'integer',
            'tanggal_lahir' => 'date',
            'tanggal_masuk' => 'date',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function bidang(): BelongsTo
    {
        return $this->belongsTo(Bidang::class, 'bidang_id');
    }

    public function fotoBerkas(): BelongsTo
    {
        return $this->belongsTo(BerkasPrivat::class, 'foto_berkas_id');
    }

    public function labelStatusKepegawaian(): ?string
    {
        if (! $this->status_kepegawaian) {
            return null;
        }

        return self::STATUS_KEPEGAWAIAN[$this->status_kepegawaian] ?? $this->status_kepegawaian;
    }

    public function labelJenisKelamin(): ?string
    {
        if (! $this->jenis_kelamin) {
            return null;
        }

        return self::JENIS_KELAMIN[$this->jenis_kelamin] ?? $this->jenis_kelamin;
    }
}
