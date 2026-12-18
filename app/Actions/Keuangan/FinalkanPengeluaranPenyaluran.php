<?php

namespace App\Actions\Keuangan;

use App\Actions\Action;
use App\Models\Concerns\MencatatAudit;
use App\Models\PengeluaranKas;
use App\Models\User;
use App\Services\Distribusi\TransisiDanaKeuanganService;
use App\Services\Keuangan\AksesKeuanganService;
use App\Services\Keuangan\BkuService;
use App\Services\Keuangan\GeneratorJurnalService;
use App\Services\PenomoranService;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class FinalkanPengeluaranPenyaluran extends Action
{
    use MencatatAudit;

    public function __construct(
        private readonly AksesKeuanganService $akses,
        private readonly BkuService $bku,
        private readonly PenomoranService $penomoran,
        private readonly TransisiDanaKeuanganService $transisiDana,
    ) {}

    public function jalankan(array $data): PengeluaranKas
    {
        $user = Auth::user();
        $this->akses->pastikanBolehKelola($user);

        if (! $user instanceof User) {
            throw new AuthorizationException('Pengguna harus login terlebih dahulu.');
        }

        $tervalidasi = validator($data, [
            'id' => ['required', 'integer', 'exists:pengeluaran_kas,id'],
            'catatan' => ['nullable', 'string', 'max:500'],
        ])->validate();

        return DB::transaction(function () use ($tervalidasi, $user): PengeluaranKas {
            $locked = PengeluaranKas::with(['permohonan', 'tambahanDana'])
                ->whereKey((int) $tervalidasi['id'])
                ->lockForUpdate()
                ->firstOrFail();

            if (! $locked->adalahPenyaluranBantuan()) {
                throw ValidationException::withMessages([
                    'jenis' => 'Finalisasi langsung hanya berlaku untuk pengeluaran kas jenis Penyaluran Bantuan yang tertaut ke permohonan.',
                ]);
            }

            if (! in_array($locked->status, [PengeluaranKas::STATUS_DRAFT, PengeluaranKas::STATUS_MENUNGGU_PERSETUJUAN], true)) {
                throw ValidationException::withMessages([
                    'status' => "Pengeluaran kas berstatus {$locked->status} tidak dapat difinalkan lagi.",
                ]);
            }

            $this->bku->pastikanPeriodeTerbuka($locked->tanggal->toDateString());

            $lama = $locked->only(['status', 'nomor', 'disetujui_oleh', 'disetujui_at']);

            $nomor = $locked->nomor ?: $this->penomoran->berikutnyaTersedia(
                'pengeluaran_kas',
                fn (string $kandidat) => PengeluaranKas::where('nomor', $kandidat)->exists(),
                $locked->tanggal,
            );

            $locked->update([
                'nomor' => $nomor,
                'status' => PengeluaranKas::STATUS_FINAL,
                'disetujui_oleh' => $user->id,
                'disetujui_at' => now(),
                'catatan' => ! empty($tervalidasi['catatan'])
                    ? trim((string) $tervalidasi['catatan'])
                    : $locked->catatan,
            ]);

            $this->catatAudit('finalkan_penyaluran', PengeluaranKas::class, $locked->id, $lama, [
                'status' => PengeluaranKas::STATUS_FINAL,
                'nomor' => $nomor,
                'permohonan_id' => $locked->permohonan_id,
                'disetujui_oleh' => $user->id,
            ]);

            app(GeneratorJurnalService::class)->buatUntukPengeluaranKas($locked);

            if ($locked->adalahTambahanDana() && $locked->tambahanDana) {
                $this->transisiDana->tandaiTambahanDanaCairDariPengeluaran($locked->tambahanDana, $locked, $user);
            } elseif ($locked->permohonan) {
                $this->transisiDana->tandaiDanaTersediaDariPengeluaran($locked->permohonan, $locked, $user);
            }

            return $locked->fresh(['permohonan', 'tambahanDana']);
        });
    }
}
