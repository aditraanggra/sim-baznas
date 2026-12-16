<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PosisiKeuanganItem extends Model
{
    public const BAGIAN_PENERIMAAN = 'penerimaan';

    public const BAGIAN_PENGELUARAN = 'pengeluaran';

    protected $table = 'posisi_keuangan_item';

    protected $fillable = [
        'laporan_id',
        'bagian',
        'urutan',
        'uraian',
        'nominal',
    ];

    protected function casts(): array
    {
        return [
            'laporan_id' => 'integer',
            'urutan' => 'integer',
            'nominal' => 'integer',
        ];
    }

    public function laporan(): BelongsTo
    {
        return $this->belongsTo(PosisiKeuanganLaporan::class, 'laporan_id');
    }
}
