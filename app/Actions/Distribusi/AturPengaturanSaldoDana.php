<?php

namespace App\Actions\Distribusi;

use App\Actions\Action;
use App\Models\Concerns\MencatatAudit;
use App\Models\SaldoDanaPengaturan;
use App\Models\SumberDana;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class AturPengaturanSaldoDana extends Action
{
    use MencatatAudit;

    public function jalankan(array $data): SaldoDanaPengaturan
    {
        $user = Auth::user();
        if (! $user instanceof User || ! $user->hasAnyRole(['kabag_pendis_pendag', 'admin'])) {
            throw new AuthorizationException('Hanya Kepala Bagian Pendistribusian atau Admin yang dapat mengatur saldo sumber dana.');
        }

        $tervalidasi = validator($data, [
            'sumber_dana_id' => ['required', 'integer', 'exists:sumber_dana,id'],
            'persen_amil_bp' => ['required', 'integer', 'min:0', 'max:5000'],
            'saldo_awal' => ['required', 'integer', 'min:0'],
            'catatan' => ['nullable', 'string', 'max:500'],
        ])->validate();

        return DB::transaction(function () use ($tervalidasi, $user): SaldoDanaPengaturan {
            $sumber = SumberDana::findOrFail($tervalidasi['sumber_dana_id']);
            $ada = SaldoDanaPengaturan::where('sumber_dana_id', $sumber->id)->first();
            $lama = $ada?->only(['persen_amil_bp', 'saldo_awal', 'catatan']);

            $pengaturan = SaldoDanaPengaturan::updateOrCreate(
                ['sumber_dana_id' => $sumber->id],
                [
                    'persen_amil_bp' => (int) $tervalidasi['persen_amil_bp'],
                    'saldo_awal' => (int) $tervalidasi['saldo_awal'],
                    'catatan' => $tervalidasi['catatan'] ?? null,
                    'updated_by' => $user->id,
                ],
            );

            $this->catatAudit(
                'atur_saldo_dana',
                SaldoDanaPengaturan::class,
                $pengaturan->id,
                $lama,
                $pengaturan->only(['sumber_dana_id', 'persen_amil_bp', 'saldo_awal', 'catatan']),
                "Pengaturan saldo sumber dana {$sumber->nama}",
            );

            return $pengaturan;
        });
    }
}
