<?php

namespace App\Models;

use App\Models\Concerns\MemilikiPembuat;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class BkuDebit extends Model
{
    use MemilikiPembuat, SoftDeletes;

    protected $table = 'bku_debit';

    protected $fillable = [
        'tanggal',
        'nama',
        'nama_bank',
        'uraian',
        'debit',
        'jenis_dana',
        'keterangan',
        'pencairan_id',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'tanggal' => 'date',
            'debit' => 'integer',
            'pencairan_id' => 'integer',
            'created_by' => 'integer',
        ];
    }

    public function pencairan(): BelongsTo
    {
        return $this->belongsTo(BkuPencairan::class, 'pencairan_id');
    }
}
