<?php

namespace App\Actions\Keuangan;

use App\Actions\Action;
use App\Models\Concerns\MencatatAudit;
use App\Models\Jurnal;
use App\Models\PeriodeAkuntansi;
use App\Services\Keuangan\AksesKeuanganService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class BatalkanJurnal extends Action
{
    use MencatatAudit;

    public function __construct(private readonly AksesKeuanganService $akses) {}

    public function jalankan(array $data): Jurnal
    {
        $user = Auth::user();
        $this->akses->pastikanBolehKelola($user);

        $tervalidasi = validator($data, [
            'id' => ['required', 'integer', 'exists:jurnal,id'],
            'alasan_batal' => ['required', 'string', 'min:5', 'max:1000'],
        ])->validate();

        return DB::transaction(function () use ($tervalidasi, $user): Jurnal {
            $jurnal = Jurnal::with('periode')->lockForUpdate()->findOrFail((int) $tervalidasi['id']);

            if ($jurnal->status === Jurnal::STATUS_POSTED) {
                throw ValidationException::withMessages([
                    'status' => 'KEU-BR-05: Jurnal yang sudah di-posting tidak dapat dibatalkan. Terbitkan Jurnal Balik untuk melakukan koreksi.',
                ]);
            }

            if ($jurnal->status === Jurnal::STATUS_BATAL) {
                throw ValidationException::withMessages([
                    'status' => 'Jurnal sudah berstatus batal.',
                ]);
            }

            if ($jurnal->periode?->status === PeriodeAkuntansi::STATUS_TUTUP) {
                throw ValidationException::withMessages([
                    'periode' => "KEU-BR-05: Periode {$jurnal->periode->labelPeriode()} sudah tutup.",
                ]);
            }

            $lama = ['status' => $jurnal->status];
            $alasan = trim((string) $tervalidasi['alasan_batal']);

            $jurnal->update([
                'status' => Jurnal::STATUS_BATAL,
                'dibatalkan_oleh' => $user->id,
                'dibatalkan_at' => now(),
                'alasan_batal' => $alasan,
            ]);

            $this->catatAudit('batal', Jurnal::class, $jurnal->id, $lama, [
                'status' => Jurnal::STATUS_BATAL,
                'dibatalkan_oleh' => $user->id,
            ], $alasan);

            return $jurnal->fresh();
        });
    }
}
