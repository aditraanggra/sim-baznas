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

class TutupPeriodeAkuntansiKeuangan extends Action
{
    use MencatatAudit;

    public function __construct(private readonly AksesKeuanganService $akses) {}

    public function jalankan(array $data): PeriodeAkuntansi
    {
        $user = Auth::user();
        $this->akses->pastikanBolehSetujui($user);

        $tervalidasi = validator($data, [
            'periode_id' => ['required', 'integer', 'exists:periode_akuntansi,id'],
        ])->validate();

        return DB::transaction(function () use ($tervalidasi, $user): PeriodeAkuntansi {
            $periode = PeriodeAkuntansi::lockForUpdate()->findOrFail((int) $tervalidasi['periode_id']);

            if ($periode->status === PeriodeAkuntansi::STATUS_TUTUP) {
                throw ValidationException::withMessages([
                    'status' => 'Periode akuntansi sudah ditutup.',
                ]);
            }

            $masihDraft = Jurnal::query()
                ->where('periode_id', $periode->id)
                ->where('status', Jurnal::STATUS_DRAFT)
                ->exists();

            if ($masihDraft) {
                throw ValidationException::withMessages([
                    'jurnal' => "Masih terdapat jurnal berstatus draft pada periode {$periode->labelPeriode()}. Posting atau batalkan semua draft sebelum menutup periode.",
                ]);
            }

            $lama = ['status' => $periode->status];
            $periode->update([
                'status' => PeriodeAkuntansi::STATUS_TUTUP,
                'ditutup_oleh' => $user->id,
                'ditutup_at' => now(),
            ]);

            $this->catatAudit('tutup_periode_keuangan', PeriodeAkuntansi::class, $periode->id, $lama, [
                'status' => PeriodeAkuntansi::STATUS_TUTUP,
                'ditutup_oleh' => $user->id,
            ]);

            return $periode->fresh();
        });
    }
}
