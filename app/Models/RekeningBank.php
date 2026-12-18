<?php

namespace App\Models;

use App\Models\Concerns\MemilikiPembuat;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

class RekeningBank extends Model
{
    use MemilikiPembuat, SoftDeletes;

    protected $table = 'rekening_bank';

    protected $fillable = [
        'bank',
        'no_rekening',
        'atas_nama',
        'jenis_dana_id',
        'coa_id',
        'aktif',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'jenis_dana_id' => 'integer',
            'coa_id' => 'integer',
            'aktif' => 'boolean',
        ];
    }

    public function jenisDana(): BelongsTo
    {
        return $this->belongsTo(JenisDana::class, 'jenis_dana_id');
    }

    public function coa(): BelongsTo
    {
        return $this->belongsTo(Coa::class, 'coa_id');
    }

    public function saldoAwalRecord(): HasOne
    {
        return $this->hasOne(RekeningBankSaldoAwal::class, 'rekening_bank_id');
    }

    public function transaksiRekening(): HasMany
    {
        return $this->hasMany(RekeningTransaksi::class, 'rekening_bank_id');
    }
}
