<?php

namespace App\Actions\Sdm;

use App\Actions\Action;
use App\Models\Amil;
use App\Models\AmilDokumen;
use App\Models\Concerns\MencatatAudit;
use App\Models\UserProfile;
use App\Services\Sdm\AksesSdmService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class ArsipkanDokumenAmil extends Action
{
    use MencatatAudit;

    public function __construct(
        private readonly AksesSdmService $aksesSdm,
    ) {}

    public function jalankan(array $data): AmilDokumen
    {
        if (Auth::user()) {
            $this->aksesSdm->pastikanBolehKelola(Auth::user());
        }

        $tervalidasi = validator($data, [
            'id' => ['required', 'integer', 'exists:amil_dokumen,id'],
            'amil_id' => ['required', 'integer', 'exists:amil,id'],
        ])->validate();

        return DB::transaction(function () use ($tervalidasi): AmilDokumen {
            $dokumen = AmilDokumen::where('amil_id', (int) $tervalidasi['amil_id'])
                ->findOrFail((int) $tervalidasi['id']);

            if ($dokumen->diarsipkan_at !== null) {
                return $dokumen;
            }

            $lama = [
                'diarsipkan_at' => null,
                'adalah_sk_aktif' => $dokumen->adalah_sk_aktif,
            ];

            $sebelumnyaSkAktif = $dokumen->adalah_sk_aktif;
            $dokumen->diarsipkan_at = now();
            $dokumen->diarsipkan_oleh = Auth::id();
            $dokumen->adalah_sk_aktif = false;
            $dokumen->save();

            if ($sebelumnyaSkAktif) {
                $amil = Amil::with(['user', 'skAktif'])->findOrFail($dokumen->amil_id);
                $nomorPengganti = $amil->skAktif?->nomor_dokumen;
                $amil->nomor_sk_terakhir = $nomorPengganti;
                $amil->save();

                if ($amil->user && Schema::hasTable('user_profiles')) {
                    UserProfile::where('user_id', $amil->user->id)
                        ->update(['nomor_sk' => $nomorPengganti]);
                }
            }

            $this->catatAudit(
                'arsipkan_dokumen_amil',
                AmilDokumen::class,
                $dokumen->id,
                $lama,
                [
                    'diarsipkan_at' => $dokumen->diarsipkan_at?->toIso8601String(),
                    'diarsipkan_oleh' => $dokumen->diarsipkan_oleh,
                    'adalah_sk_aktif' => false,
                ],
            );

            return $dokumen;
        });
    }
}
