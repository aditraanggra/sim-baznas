<?php

namespace App\Models;

use App\Models\Concerns\MemilikiPembuat;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class TemplateJurnal extends Model
{
    use MemilikiPembuat;

    public const JENIS_TRANSAKSI = [
        'penerimaan',
        'hak_amil',
        'penyaluran',
        'pengeluaran_operasional',
        'pengeluaran_aset',
        'mutasi_kas_bank',
        'penyusutan',
        'selisih_opname',
    ];

    protected $table = 'template_jurnal';

    protected $fillable = [
        'kode',
        'nama',
        'jenis_transaksi',
        'dana_kelompok_id',
        'keterangan',
        'aktif',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'dana_kelompok_id' => 'integer',
            'aktif' => 'boolean',
            'created_by' => 'integer',
        ];
    }

    public function danaKelompok(): BelongsTo
    {
        return $this->belongsTo(DanaKelompok::class, 'dana_kelompok_id');
    }

    public function baris(): HasMany
    {
        return $this->hasMany(TemplateJurnalBaris::class, 'template_jurnal_id')->orderBy('urutan');
    }
}
