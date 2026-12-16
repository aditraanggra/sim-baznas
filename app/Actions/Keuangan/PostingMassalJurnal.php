<?php

namespace App\Actions\Keuangan;

use App\Actions\Action;
use Illuminate\Support\Facades\DB;

class PostingMassalJurnal extends Action
{
    public function __construct(private readonly PostingJurnal $postingTunggal) {}

    /**
     * Mem-posting banyak jurnal secara atomik dengan pemeriksaan Maker-Checker per baris.
     *
     * @return int Jumlah jurnal yang berhasil di-posting
     */
    public function jalankan(array $data): int
    {
        $tervalidasi = validator($data, [
            'jurnal_ids' => ['required', 'array', 'min:1'],
            'jurnal_ids.*' => ['required', 'integer', 'distinct', 'exists:jurnal,id'],
        ])->validate();

        return DB::transaction(function () use ($tervalidasi): int {
            $jumlah = 0;
            foreach ($tervalidasi['jurnal_ids'] as $jurnalId) {
                $this->postingTunggal->jalankan(['id' => (int) $jurnalId]);
                $jumlah++;
            }

            return $jumlah;
        });
    }
}
