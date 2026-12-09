<?php

namespace App\Actions\Umum;

use App\Actions\Action;
use App\Models\Aset;
use App\Models\Concerns\MencatatAudit;
use App\Services\NotifikasiService;
use App\Services\Umum\AksesAsetService;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class AjukanHapusBukuAset extends Action
{
    use MencatatAudit;

    public function __construct(
        private readonly AksesAsetService $akses,
        private readonly NotifikasiService $notifikasi,
    ) {}

    public function jalankan(array $data): Aset
    {
        $user = Auth::user();
        if (! $user || ! $this->akses->bolehKelolaAset($user)) {
            throw new AuthorizationException('Anda tidak memiliki wewenang mengajukan hapus buku aset.');
        }

        $tervalidasi = validator($data, [
            'aset_id' => ['required', 'integer', 'exists:aset,id'],
            'alasan' => ['required', 'string', 'min:5', 'max:1000'],
        ])->validate();

        return DB::transaction(function () use ($tervalidasi, $user): Aset {
            $aset = Aset::lockForUpdate()->findOrFail((int) $tervalidasi['aset_id']);

            if ($aset->status !== Aset::STATUS_AKTIF) {
                throw ValidationException::withMessages([
                    'status' => 'Aset yang sudah dihapusbukukan tidak dapat diajukan lagi.',
                ]);
            }

            if ($aset->hapus_buku_status === Aset::HAPUS_BUKU_MENUNGGU) {
                throw ValidationException::withMessages([
                    'hapus_buku_status' => 'Pengajuan hapus buku aset ini sedang menunggu persetujuan.',
                ]);
            }

            $lama = $aset->only(['status', 'hapus_buku_status', 'hapus_buku_alasan']);
            $alasan = trim((string) $tervalidasi['alasan']);

            $aset->update([
                'hapus_buku_status' => Aset::HAPUS_BUKU_MENUNGGU,
                'hapus_buku_alasan' => $alasan,
                'hapus_buku_diminta_oleh' => $user->id,
                'hapus_buku_diminta_at' => now(),
                'hapus_buku_diputuskan_oleh' => null,
                'hapus_buku_diputuskan_at' => null,
                'hapus_buku_catatan' => null,
            ]);

            $this->notifikasi->kirimKePeran(
                ['kabag_sau', 'waka_4', 'ketua'],
                'aset_ajuan_hapus_buku',
                'Ajuan Hapus Buku Aset',
                "Aset {$aset->nomor_aset} ({$aset->nama}) diajukan hapus buku oleh {$user->name}.",
                route('umum.aset.show', $aset->id, false),
                Aset::class,
                $aset->id,
                $user->id,
            );

            $this->catatAudit(
                'ajukan_hapus_buku',
                Aset::class,
                $aset->id,
                $lama,
                [
                    'hapus_buku_status' => Aset::HAPUS_BUKU_MENUNGGU,
                    'hapus_buku_alasan' => $alasan,
                    'hapus_buku_diminta_oleh' => $user->id,
                ],
                $alasan,
            );

            return $aset->fresh();
        });
    }
}
