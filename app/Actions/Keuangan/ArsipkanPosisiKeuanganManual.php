<?php

namespace App\Actions\Keuangan;

use App\Actions\Action;
use App\Models\Concerns\MencatatAudit;
use App\Models\PosisiKeuanganLaporan;
use App\Services\Keuangan\AksesKeuanganService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

class ArsipkanPosisiKeuanganManual extends Action
{
    use MencatatAudit;

    public function __construct(private readonly AksesKeuanganService $akses) {}

    public function jalankan(array $data): PosisiKeuanganLaporan
    {
        $user = Auth::user();
        $this->akses->pastikanBolehKelola($user);

        $tervalidasi = validator($data, [
            'id' => ['required', 'integer', 'exists:posisi_keuangan_laporan,id'],
            'alasan' => ['nullable', 'string', 'max:500'],
        ])->validate();

        $laporan = PosisiKeuanganLaporan::findOrFail((int) $tervalidasi['id']);
        if ($laporan->status === PosisiKeuanganLaporan::STATUS_ARSIP) {
            throw ValidationException::withMessages([
                'status' => 'Dokumen posisi keuangan sudah berstatus arsip.',
            ]);
        }

        $lama = ['status' => $laporan->status];
        $alasan = trim((string) ($tervalidasi['alasan'] ?? '')) ?: null;

        $laporan->update([
            'status' => PosisiKeuanganLaporan::STATUS_ARSIP,
        ]);

        $this->catatAudit(
            'arsip_posisi_keu',
            PosisiKeuanganLaporan::class,
            $laporan->id,
            $lama,
            ['status' => PosisiKeuanganLaporan::STATUS_ARSIP],
            $alasan,
        );

        return $laporan->fresh();
    }
}
