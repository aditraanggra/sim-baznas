<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BkuNotaItem extends Model
{
    protected $table = 'bku_nota_item';

    protected $fillable = [
        'nota_id',
        'urut',
        'nama_perkiraan',
        'harga_satuan',
        'jumlah',
        'satuan',
    ];

    protected function casts(): array
    {
        return [
            'nota_id' => 'integer',
            'urut' => 'integer',
            'harga_satuan' => 'float',
            'jumlah' => 'float',
        ];
    }

    public function nota(): BelongsTo
    {
        return $this->belongsTo(BkuNota::class, 'nota_id');
    }
}
