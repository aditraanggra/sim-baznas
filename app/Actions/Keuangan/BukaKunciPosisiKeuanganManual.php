<?php

namespace App\Actions\Keuangan;

use App\Actions\Action;
use App\Models\Concerns\MencatatAudit;
use App\Models\PosisiKeuanganLaporan;
use App\Services\Keuangan\AksesKeuanganService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

class BukaKunciPosisiKeuanganManual extends Action
{
    use MencatatAudit;

    public function __construct(private readonly AksesKeuanganService $akses) {}

    public function jalankan(array $data): PosisiKeuanganLaporan
    {
        $user = Auth::user();
        $this->akses->pastikanBolehSetujui($user);

        $tervalidasi = validator($data, [
            'id' => ['required', 'integer', 'exists:posisi_keuangan_laporan,id'],
            'alasan' => ['required', 'string', 'min:5', 'max:500'],
        ], [
            'alasan.required' => 'Alasan wajib diisi saat membuka kunci dokumen posisi keuangan.',
            'alasan.min' => 'Alasan membuka kunci minimal 5 karakter.',
        ])->validate();

        $laporan = PosisiKeuanganLaporan::findOrFail((int) $tervalidasi['id']);
        if ($laporan->status !== PosisiKeuanganLaporan::STATUS_FINAL) {
            throw ValidationException::withMessages([
                'status' => 'Hanya dokumen berstatus final yang dapat dibuka kuncinya.',
            ]);
        }

        $lama = ['status' => $laporan->status];
        $alasan = trim((string) $tervalidasi['alasan']);

        $laporan->update([
            'status' => PosisiKeuanganLaporan::STATUS_DRAFT,
            'dibuka_kembali_oleh' => $user->id,
            'dibuka_kembali_at' => now(),
            'alasan_buka_kunci' => $alasan,
        ]);

        $this->catatAudit(
            'buka_kunci_posisi_keu',
            PosisiKeuanganLaporan::class,
            $laporan->id,
            $lama,
            ['status' => PosisiKeuanganLaporan::STATUS_DRAFT],
            $alasan,
        );

        return $laporan->fresh();
    }
}
