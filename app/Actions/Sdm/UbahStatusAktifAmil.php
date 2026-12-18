<?php

namespace App\Actions\Sdm;

use App\Actions\Action;
use App\Models\Amil;
use App\Models\Concerns\MencatatAudit;
use App\Services\Sdm\AksesSdmService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class UbahStatusAktifAmil extends Action
{
    use MencatatAudit;

    public function __construct(
        private readonly AksesSdmService $aksesSdm,
    ) {}

    public function jalankan(array $data): Amil
    {
        if (Auth::user()) {
            $this->aksesSdm->pastikanBolehKelola(Auth::user());
        }

        $tervalidasi = validator($data, [
            'id' => ['required', 'integer', 'exists:amil,id'],
            'status_aktif' => ['required', Rule::in(array_keys(Amil::STATUS_AKTIF))],
            'tanggal_berhenti' => ['nullable', 'date'],
            'catatan' => ['nullable', 'string', 'max:1000'],
        ])->validate();

        return DB::transaction(function () use ($tervalidasi): Amil {
            $amil = Amil::findOrFail((int) $tervalidasi['id']);
            $lama = $amil->only(['status_aktif', 'tanggal_berhenti', 'catatan']);
            $lama['tanggal_berhenti'] = $amil->tanggal_berhenti?->toDateString();

            $amil->status_aktif = $tervalidasi['status_aktif'];
            $amil->tanggal_berhenti = $tervalidasi['status_aktif'] === 'berhenti'
                ? ($tervalidasi['tanggal_berhenti'] ?: now()->toDateString())
                : ($tervalidasi['tanggal_berhenti'] ?: null);

            if (array_key_exists('catatan', $tervalidasi)) {
                $catatan = trim((string) ($tervalidasi['catatan'] ?? ''));
                $amil->catatan = $catatan !== '' ? $catatan : null;
            }

            $amil->save();

            $baru = [
                'status_aktif' => $amil->status_aktif,
                'tanggal_berhenti' => $amil->tanggal_berhenti?->toDateString(),
                'catatan' => $amil->catatan,
            ];

            $this->catatAudit(
                'ubah_status_amil',
                Amil::class,
                $amil->id,
                $lama,
                $baru,
            );

            return $amil->fresh();
        });
    }
}
