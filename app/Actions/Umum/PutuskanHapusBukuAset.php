<?php

namespace App\Actions\Umum;

use App\Actions\Action;
use App\Models\Aset;
use App\Models\Concerns\MencatatAudit;
use App\Services\MakerChecker;
use App\Services\NotifikasiService;
use App\Services\Umum\AksesAsetService;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PutuskanHapusBukuAset extends Action
{
    use MencatatAudit;

    public function __construct(
        private readonly AksesAsetService $akses,
        private readonly MakerChecker $makerChecker,
        private readonly NotifikasiService $notifikasi,
    ) {}

    public function jalankan(array $data): Aset
    {
        $user = Auth::user();
        if (! $user || ! $this->akses->bolehSetujuiHapusBuku($user)) {
            throw new AuthorizationException('Anda tidak memiliki wewenang memutuskan pengajuan hapus buku aset.');
        }

        $tervalidasi = validator($data, [
            'aset_id' => ['required', 'integer', 'exists:aset,id'],
            'keputusan' => ['required', 'string', 'in:setujui,tolak'],
            'catatan' => ['required_if:keputusan,tolak', 'nullable', 'string', 'max:1000'],
        ])->validate();

        return DB::transaction(function () use ($tervalidasi, $user): Aset {
            $aset = Aset::lockForUpdate()->findOrFail((int) $tervalidasi['aset_id']);

            if ($aset->status !== Aset::STATUS_AKTIF || $aset->hapus_buku_status !== Aset::HAPUS_BUKU_MENUNGGU) {
                throw ValidationException::withMessages([
                    'hapus_buku_status' => 'Hanya pengajuan hapus buku berstatus menunggu yang dapat diputuskan.',
                ]);
            }

            // Pembuat pengajuan hapus buku dilarang menyetujui/memutuskan pengajuannya sendiri.
            $pemintaId = $aset->hapus_buku_diminta_oleh !== null ? (int) $aset->hapus_buku_diminta_oleh : null;
            $this->makerChecker->pastikanBukanPembuat($pemintaId, $user, 'pengajuan hapus buku aset', izinkanAdmin: false);

            $lama = $aset->only(['status', 'hapus_buku_status', 'tanggal_hapus_buku']);
            $catatan = isset($tervalidasi['catatan']) && trim((string) $tervalidasi['catatan']) !== ''
                ? trim((string) $tervalidasi['catatan'])
                : null;
            $disetujui = $tervalidasi['keputusan'] === 'setujui';

            $aset->update([
                'status' => $disetujui ? Aset::STATUS_DIHAPUSBUKUKAN : Aset::STATUS_AKTIF,
                'hapus_buku_status' => $disetujui ? Aset::HAPUS_BUKU_DISETUJUI : Aset::HAPUS_BUKU_DITOLAK,
                'hapus_buku_diputuskan_oleh' => $user->id,
                'hapus_buku_diputuskan_at' => now(),
                'hapus_buku_catatan' => $catatan,
                'tanggal_hapus_buku' => $disetujui ? now()->toDateString() : null,
            ]);

            if ($pemintaId !== null) {
                $this->notifikasi->kirimKeUser(
                    $pemintaId,
                    $disetujui ? 'aset_hapus_buku_disetujui' : 'aset_hapus_buku_ditolak',
                    $disetujui ? 'Hapus Buku Aset Disetujui' : 'Hapus Buku Aset Ditolak',
                    $disetujui
                        ? "Ajuan hapus buku aset {$aset->nomor_aset} ({$aset->nama}) telah disetujui oleh {$user->name}."
                        : "Ajuan hapus buku aset {$aset->nomor_aset} ({$aset->nama}) ditolak oleh {$user->name}.",
                    route('umum.aset.show', $aset->id, false),
                    Aset::class,
                    $aset->id,
                );
            }

            $this->catatAudit(
                $disetujui ? 'setujui_hapus_buku' : 'tolak_hapus_buku',
                Aset::class,
                $aset->id,
                $lama,
                [
                    'status' => $aset->status,
                    'hapus_buku_status' => $aset->hapus_buku_status,
                    'hapus_buku_diputuskan_oleh' => $user->id,
                    'hapus_buku_catatan' => $catatan,
                    'tanggal_hapus_buku' => $aset->tanggal_hapus_buku?->toDateString(),
                ],
                $catatan ?? $aset->hapus_buku_alasan,
            );

            return $aset->fresh();
        });
    }
}
