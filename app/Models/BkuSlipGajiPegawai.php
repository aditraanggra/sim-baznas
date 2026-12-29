<?php

namespace App\Models;

use App\Models\Concerns\MemilikiPembuat;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class BkuSlipGajiPegawai extends Model
{
    use MemilikiPembuat, SoftDeletes;

    protected $table = 'bku_slip_gaji_pegawai';

    protected $fillable = [
        'periode',
        'urut',
        'nama',
        'jabatan',
        'divisi',
        'gaji_pokok',
        'tunj_pensiun',
        'tunj_kes',
        'tunj_tkn',
        'bpjs_kes',
        'bpjs_tkn',
        'zakat',
        'koperasi',
        'pensiun',
        'pembiayaan_bjbs',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'urut' => 'integer',
            'gaji_pokok' => 'float',
            'tunj_pensiun' => 'float',
            'tunj_kes' => 'float',
            'tunj_tkn' => 'float',
            'bpjs_kes' => 'float',
            'bpjs_tkn' => 'float',
            'zakat' => 'float',
            'koperasi' => 'float',
            'pensiun' => 'float',
            'pembiayaan_bjbs' => 'float',
            'created_by' => 'integer',
        ];
    }

    /**
     * @return array{jumlah_kotor: float, potongan_tetap: float, diterima: float}
     */
    public function hitungRingkasan(): array
    {
        $kotor = (float) $this->gaji_pokok
            + (float) $this->tunj_pensiun
            + (float) $this->tunj_kes
            + (float) $this->tunj_tkn;

        $potonganTetap = (float) $this->bpjs_kes
            + (float) $this->bpjs_tkn
            + (float) $this->zakat
            + (float) $this->pensiun
            + (float) $this->pembiayaan_bjbs;

        $diterima = $kotor - $potonganTetap - (float) $this->koperasi;

        return [
            'jumlah_kotor' => $kotor,
            'potongan_tetap' => $potonganTetap,
            'diterima' => $diterima,
        ];
    }
}
