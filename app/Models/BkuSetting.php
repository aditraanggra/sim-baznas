<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class BkuSetting extends Model
{
    protected $table = 'bku_settings';

    protected $primaryKey = 'skey';

    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = [
        'skey',
        'svalue',
    ];

    public static function nilai(string $kunci, string $default = ''): string
    {
        $row = static::query()->where('skey', $kunci)->first();

        return $row ? (string) $row->svalue : $default;
    }
}
