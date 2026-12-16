<?php

namespace App\Actions\Keuangan;

use App\Actions\Action;
use App\Models\Concerns\MencatatAudit;
use App\Models\LaporanKeuangan;
use App\Services\Keuangan\AksesKeuanganService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ArsipkanLaporanKeuangan extends Action
{
    use MencatatAudit;

    public function __construct(private readonly AksesKeuanganService $akses) {}

    public function jalankan(array $data): LaporanKeuangan
    {
        $user = Auth::user();
        $this->akses->pastikanBolehKelola($user);

        $tervalidasi = validator($data, [
            'id' => ['required', 'integer', 'exists:laporan_keuangan,id'],
            'alasan' => ['required', 'string', 'min:5', 'max:1000'],
        ])->validate();

        return DB::transaction(function () use ($tervalidasi): LaporanKeuangan {
            $laporan = LaporanKeuangan::lockForUpdate()->findOrFail((int) $tervalidasi['id']);

            if ($laporan->status === LaporanKeuangan::STATUS_DISAHKAN) {
                throw ValidationException::withMessages([
                    'status' => 'Laporan berstatus disahkan tidak dapat langsung diarsipkan. Terbitkan revisi atau pertahankan sebagai arsip aktif.',
                ]);
            }

            if ($laporan->status === LaporanKeuangan::STATUS_ARSIP) {
                throw ValidationException::withMessages([
                    'status' => 'Laporan keuangan sudah berstatus arsip.',
                ]);
            }

            $lama = ['status' => $laporan->status];
            $laporan->update(['status' => LaporanKeuangan::STATUS_ARSIP]);

            $this->catatAudit('arsipkan_laporan_keuangan', LaporanKeuangan::class, $laporan->id, $lama, [
                'status' => LaporanKeuangan::STATUS_ARSIP,
            ], trim((string) $tervalidasi['alasan']));

            return $laporan->fresh();
        });
    }
}
