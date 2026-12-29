<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BkuPencairanBank extends Model
{
    protected $table = 'bku_pencairan_bank';

    protected $fillable = [
        'pencairan_id',
        'nama_bank',
        'nominal',
    ];

    protected function casts(): array
    {
        return [
            'pencairan_id' => 'integer',
            'nominal' => 'integer',
        ];
    }

    public function pencairan(): BelongsTo
    {
        return $this->belongsTo(BkuPencairan::class, 'pencairan_id');
    }
}
