<?php

namespace App\Models;

use App\Models\Concerns\MemilikiPembuat;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PenyusutanAset extends Model
{
    use MemilikiPembuat;

    protected $table = 'penyusutan_aset';

    protected $fillable = [
        'aset_id',
        'periode_id',
        'bulan_ke',
        'jumlah_susut',
        'akumulasi_setelah',
        'nilai_buku_setelah',
        'dihitung_oleh',
        'dihitung_at',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'aset_id' => 'integer',
            'periode_id' => 'integer',
            'bulan_ke' => 'integer',
            'jumlah_susut' => 'integer',
            'akumulasi_setelah' => 'integer',
            'nilai_buku_setelah' => 'integer',
            'dihitung_oleh' => 'integer',
            'dihitung_at' => 'datetime',
            'created_by' => 'integer',
        ];
    }

    protected static function booted(): void
    {
        static::deleting(fn () => throw new \LogicException('Tanpa hard delete pada histori penyusutan aset.'));
    }

    public function aset(): BelongsTo
    {
        return $this->belongsTo(Aset::class, 'aset_id');
    }

    public function periode(): BelongsTo
    {
        return $this->belongsTo(PeriodeAkuntansi::class, 'periode_id');
    }

    public function penghitung(): BelongsTo
    {
        return $this->belongsTo(User::class, 'dihitung_oleh');
    }
}
