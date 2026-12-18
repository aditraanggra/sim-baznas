<?php

namespace App\Actions\Keuangan;

use App\Actions\Action;
use App\Models\Concerns\MencatatAudit;
use App\Models\PengeluaranKas;
use App\Services\Distribusi\TransisiDanaKeuanganService;
use App\Services\Keuangan\AksesKeuanganService;
use App\Services\Keuangan\BkuService;
use App\Services\Keuangan\GeneratorJurnalService;
use App\Services\PenomoranService;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class SetujuiPengeluaranKas extends Action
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
        $tervalidasi = validator($data, [
            'id' => ['required', 'integer', 'exists:pengeluaran_kas,id'],
            'catatan' => ['nullable', 'string', 'max:500'],
        ])->validate();

        $pengeluaran = PengeluaranKas::findOrFail((int) $tervalidasi['id']);
        $this->akses->pastikanBolehSetujui($user, $pengeluaran->created_by);

        if ($pengeluaran->diajukan_oleh !== null && (int) $pengeluaran->diajukan_oleh === (int) $user->id) {
            throw new AuthorizationException('Prinsip Maker-Checker: pengaju pengeluaran tidak dapat menyetujui sendiri.');
        }

        if (! in_array($pengeluaran->status, [PengeluaranKas::STATUS_DRAFT, PengeluaranKas::STATUS_MENUNGGU_PERSETUJUAN], true)) {
            throw ValidationException::withMessages([
                'status' => "Pengeluaran kas berstatus {$pengeluaran->status} tidak dapat disetujui.",
            ]);
        }

        $this->bku->pastikanPeriodeTerbuka($pengeluaran->tanggal->toDateString());

        return DB::transaction(function () use ($pengeluaran, $user, $tervalidasi): PengeluaranKas {
            $locked = PengeluaranKas::whereKey($pengeluaran->id)->lockForUpdate()->firstOrFail();
            $lama = ['status' => $locked->status, 'nomor' => $locked->nomor];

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

            $this->catatAudit('setujui', PengeluaranKas::class, $locked->id, $lama, [
                'status' => PengeluaranKas::STATUS_FINAL,
                'nomor' => $nomor,
                'disetujui_oleh' => $user->id,
            ]);

            app(GeneratorJurnalService::class)->buatUntukPengeluaranKas($locked);

            if ($locked->adalahTambahanDana() && $locked->tambahanDana) {
                $this->transisiDana->tandaiTambahanDanaCairDariPengeluaran($locked->tambahanDana, $locked, $user);
            } elseif ($locked->adalahPenyaluranBantuan() && $locked->permohonan) {
                $this->transisiDana->tandaiDanaTersediaDariPengeluaran($locked->permohonan, $locked, $user);
            }

            return $locked->fresh(['permohonan', 'tambahanDana']);
        });
    }
}
