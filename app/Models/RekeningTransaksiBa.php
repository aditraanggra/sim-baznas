<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RekeningTransaksiBa extends Model
{
    protected $table = 'rekening_transaksi_ba';

    protected $fillable = [
        'rekening_transaksi_id',
        'berita_acara_penerimaan_id',
        'nominal_alokasi',
        'catatan',
    ];

    protected function casts(): array
    {
        return [
            'rekening_transaksi_id' => 'integer',
            'berita_acara_penerimaan_id' => 'integer',
            'nominal_alokasi' => 'integer',
        ];
    }

    public function transaksi(): BelongsTo
    {
        return $this->belongsTo(RekeningTransaksi::class, 'rekening_transaksi_id');
    }

    public function beritaAcara(): BelongsTo
    {
        return $this->belongsTo(BeritaAcaraPenerimaan::class, 'berita_acara_penerimaan_id');
    }
}
