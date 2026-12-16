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

class PostingJurnal extends Action
{
    use MencatatAudit;

    public function __construct(private readonly AksesKeuanganService $akses) {}

    public function jalankan(array $data): Jurnal
    {
        $user = Auth::user();
        $tervalidasi = validator($data, [
            'id' => ['required', 'integer', 'exists:jurnal,id'],
        ])->validate();

        return DB::transaction(function () use ($tervalidasi, $user): Jurnal {
            $jurnal = Jurnal::with('periode')->lockForUpdate()->findOrFail((int) $tervalidasi['id']);
            $pembuatId = $jurnal->dibuat_oleh ?? $jurnal->created_by;

            $this->akses->pastikanBolehPostingJurnal($user, $pembuatId);

            if ($jurnal->status !== Jurnal::STATUS_DRAFT) {
                throw ValidationException::withMessages([
                    'status' => "Jurnal {$jurnal->nomor} berstatus {$jurnal->status} dan tidak dapat di-posting.",
                ]);
            }

            if ($jurnal->periode?->status === PeriodeAkuntansi::STATUS_TUTUP) {
                throw ValidationException::withMessages([
                    'periode' => "KEU-BR-05: Periode {$jurnal->periode->labelPeriode()} sudah tutup dan tidak dapat mem-posting jurnal.",
                ]);
            }

            if ($jurnal->total_debit <= 0 || $jurnal->total_debit !== $jurnal->total_kredit) {
                throw ValidationException::withMessages([
                    'total' => 'KEU-BR-03: Jurnal tidak seimbang atau bernilai nol.',
                ]);
            }

            $lama = ['status' => $jurnal->status];
            $jurnal->update([
                'status' => Jurnal::STATUS_POSTED,
                'diposting_oleh' => $user->id,
                'diposting_at' => now(),
            ]);

            $this->catatAudit('posting', Jurnal::class, $jurnal->id, $lama, [
                'status' => Jurnal::STATUS_POSTED,
                'nomor' => $jurnal->nomor,
                'diposting_oleh' => $user->id,
            ]);

            return $jurnal->fresh();
        });
    }
}
