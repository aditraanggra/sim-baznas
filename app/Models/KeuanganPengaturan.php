<?php

namespace App\Models;

use App\Models\Concerns\MemilikiPembuat;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class KeuanganPengaturan extends Model
{
    use MemilikiPembuat;

    protected $table = 'keuangan_pengaturan';

    protected $fillable = [
        'tanggal_cutover',
        'tahun_buku_aktif',
        'coa_kas_tunai_id',
        'coa_piutang_default_id',
        'coa_hak_amil_terima_id',
        'coa_selisih_kas_lebih_id',
        'coa_selisih_kas_kurang_id',
        'catatan',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'tanggal_cutover' => 'date',
            'tahun_buku_aktif' => 'integer',
            'coa_kas_tunai_id' => 'integer',
            'coa_piutang_default_id' => 'integer',
            'coa_hak_amil_terima_id' => 'integer',
            'coa_selisih_kas_lebih_id' => 'integer',
            'coa_selisih_kas_kurang_id' => 'integer',
            'created_by' => 'integer',
        ];
    }

    public static function aktif(): ?self
    {
        return self::query()->orderBy('id')->first();
    }

    public function coaKasTunai(): BelongsTo
    {
        return $this->belongsTo(Coa::class, 'coa_kas_tunai_id');
    }

    public function coaPiutangDefault(): BelongsTo
    {
        return $this->belongsTo(Coa::class, 'coa_piutang_default_id');
    }

    public function coaHakAmilTerima(): BelongsTo
    {
        return $this->belongsTo(Coa::class, 'coa_hak_amil_terima_id');
    }

    public function coaSelisihKasLebih(): BelongsTo
    {
        return $this->belongsTo(Coa::class, 'coa_selisih_kas_lebih_id');
    }

    public function coaSelisihKasKurang(): BelongsTo
    {
        return $this->belongsTo(Coa::class, 'coa_selisih_kas_kurang_id');
    }
}
