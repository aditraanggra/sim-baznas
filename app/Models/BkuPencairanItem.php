<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BkuPencairanItem extends Model
{
    protected $table = 'bku_pencairan_item';

    protected $fillable = [
        'pencairan_id',
        'keterangan',
        'nominal',
        'sumber_dana',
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
