<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class BkuSlipGajiSetting extends Model
{
    protected $table = 'bku_slip_gaji_setting';

    protected $primaryKey = 'k';

    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = [
        'k',
        'v',
    ];
}
