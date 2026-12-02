<?php

namespace App\Actions\Distribusi;

use App\Actions\Action;
use App\Models\Concerns\MencatatAudit;
use App\Models\SaldoDanaPenyesuaian;
use App\Models\SumberDana;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class CatatPenyesuaianSaldoDana extends Action
{
    use MencatatAudit;

    public function jalankan(array $data): SaldoDanaPenyesuaian
    {
        $user = Auth::user();
        if (! $user instanceof User || ! $user->hasAnyRole(['kabag_pendis_pendag', 'admin'])) {
            throw new AuthorizationException('Hanya Kepala Bagian Pendistribusian atau Admin yang dapat mencatat penyesuaian saldo dana.');
        }

        $tervalidasi = validator($data, [
            'sumber_dana_id' => ['required', 'integer', 'exists:sumber_dana,id'],
            'tanggal' => ['nullable', 'date'],
            'jenis' => ['required', Rule::in(['saldo_awal', 'tambah_alokasi', 'kurang_alokasi', 'koreksi'])],
            'nominal' => ['required', 'integer'],
            'keterangan' => ['required', 'string', 'min:5', 'max:500'],
        ])->validate();

        $nominal = (int) $tervalidasi['nominal'];
        if ($nominal === 0) {
            throw ValidationException::withMessages([
                'nominal' => 'Nominal penyesuaian tidak boleh Rp 0.',
            ]);
        }

        if ($tervalidasi['jenis'] === 'kurang_alokasi') {
            $nominal = -abs($nominal);
        } elseif (in_array($tervalidasi['jenis'], ['saldo_awal', 'tambah_alokasi'], true)) {
            $nominal = abs($nominal);
        }

        $tanggal = ! empty($tervalidasi['tanggal']) ? Carbon::parse($tervalidasi['tanggal'])->toDateString() : Carbon::today()->toDateString();

        return DB::transaction(function () use ($tervalidasi, $nominal, $tanggal, $user): SaldoDanaPenyesuaian {
            $sumber = SumberDana::findOrFail($tervalidasi['sumber_dana_id']);

            $penyesuaian = SaldoDanaPenyesuaian::create([
                'sumber_dana_id' => $sumber->id,
                'tanggal' => $tanggal,
                'jenis' => $tervalidasi['jenis'],
                'nominal' => $nominal,
                'keterangan' => trim($tervalidasi['keterangan']),
                'created_by' => $user->id,
            ]);

            $this->catatAudit(
                'penyesuaian_saldo_dana',
                SaldoDanaPenyesuaian::class,
                $penyesuaian->id,
                null,
                $penyesuaian->only(['sumber_dana_id', 'tanggal', 'jenis', 'nominal', 'keterangan']),
                "Penyesuaian saldo {$sumber->nama}",
            );

            return $penyesuaian;
        });
    }
}
