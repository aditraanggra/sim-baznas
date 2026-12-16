<?php

namespace App\Actions\Keuangan;

use App\Actions\Action;
use App\Models\Concerns\MencatatAudit;
use App\Models\LaporanKeuangan;
use App\Services\Keuangan\AksesKeuanganService;
use App\Services\Keuangan\LaporanPsak109Service;
use App\Services\PenomoranService;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class BuatRevisiLaporanKeuangan extends Action
{
    use MencatatAudit;

    public function __construct(
        private readonly AksesKeuanganService $akses,
        private readonly LaporanPsak109Service $service,
        private readonly PenomoranService $penomoran,
    ) {}

    public function jalankan(array $data): LaporanKeuangan
    {
        $user = Auth::user();
        $this->akses->pastikanBolehKelola($user);

        $tervalidasi = validator($data, [
            'id' => ['required', 'integer', 'exists:laporan_keuangan,id'],
            'alasan' => ['required', 'string', 'min:5', 'max:1000'],
        ])->validate();

        $asal = LaporanKeuangan::findOrFail((int) $tervalidasi['id']);

        if ($asal->status !== LaporanKeuangan::STATUS_DISAHKAN) {
            throw ValidationException::withMessages([
                'status' => 'Revisi versi baru hanya dapat dibuat dari laporan keuangan berstatus disahkan.',
            ]);
        }

        $masihAdaDraftRevisi = LaporanKeuangan::query()
            ->where('induk_versi_id', $asal->id)
            ->where('status', LaporanKeuangan::STATUS_DRAFT)
            ->exists();

        if ($masihAdaDraftRevisi) {
            throw ValidationException::withMessages([
                'versi' => 'Sudah ada draft revisi yang belum disahkan untuk laporan ini.',
            ]);
        }

        return DB::transaction(function () use ($asal, $tervalidasi, $user): LaporanKeuangan {
            $tanggalAcuan = Carbon::create($asal->tahun, $asal->bulan_akhir, 1)->endOfMonth();
            $nomor = $this->penomoran->berikutnyaTersedia(
                'laporan_keuangan',
                fn (string $k) => LaporanKeuangan::where('nomor', $k)->exists(),
                $tanggalAcuan,
            );

            $revisi = LaporanKeuangan::create($this->denganPembuat([
                'nomor' => $nomor,
                'judul' => $asal->judul,
                'tahun' => $asal->tahun,
                'jenis_periode' => $asal->jenis_periode,
                'bulan_awal' => $asal->bulan_awal,
                'bulan_akhir' => $asal->bulan_akhir,
                'periode_label' => $asal->periode_label ?: $this->service->labelPeriode($asal->tahun, $asal->jenis_periode, $asal->bulan_awal, $asal->bulan_akhir),
                'status_audit' => $asal->status_audit,
                'mode_kelompok' => $asal->mode_kelompok,
                'status' => LaporanKeuangan::STATUS_DRAFT,
                'versi' => $asal->versi + 1,
                'induk_versi_id' => $asal->id,
                'narasi_calk' => $asal->narasi_calk,
                'created_by' => $user->id,
            ]));

            $this->catatAudit('buat_revisi_laporan_keuangan', LaporanKeuangan::class, $revisi->id, null, [
                'induk_versi_id' => $asal->id,
                'versi' => $revisi->versi,
                'nomor' => $revisi->nomor,
            ], trim((string) $tervalidasi['alasan']));

            return $revisi;
        });
    }
}
