<?php

namespace App\Actions\Keuangan;

use App\Actions\Action;
use App\Models\Concerns\MencatatAudit;
use App\Models\KeuanganPengaturan;
use App\Models\Penerimaan;
use App\Models\PengeluaranKas;
use App\Models\Penyaluran;
use App\Models\PenyusutanAset;
use App\Models\PeriodeAkuntansi;
use App\Services\Keuangan\AksesKeuanganService;
use App\Services\Keuangan\GeneratorJurnalService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

class SinkronkanJurnalCutover extends Action
{
    use MencatatAudit;

    public function __construct(
        private readonly AksesKeuanganService $akses,
        private readonly GeneratorJurnalService $generator,
    ) {}

    /**
     * @return array{penerimaan: int, penyaluran: int, pengeluaran: int, penyusutan: int, total: int}
     */
    public function jalankan(array $data = []): array
    {
        $this->akses->pastikanBolehKelola(Auth::user());

        $pengaturan = KeuanganPengaturan::aktif();
        if (! $pengaturan || ! $pengaturan->tanggal_cutover) {
            throw ValidationException::withMessages([
                'tanggal_cutover' => 'Tetapkan tanggal cutover di Pengaturan Keuangan terlebih dahulu sebelum menyinkronkan jurnal transaksi.',
            ]);
        }

        $tanggalCutover = $pengaturan->tanggal_cutover->toDateString();

        $hitung = [
            'penerimaan' => 0,
            'penyaluran' => 0,
            'pengeluaran' => 0,
            'penyusutan' => 0,
        ];

        Penerimaan::query()
            ->where('status', 'final')
            ->whereDate('tanggal', '>=', $tanggalCutover)
            ->orderBy('tanggal')
            ->orderBy('id')
            ->each(function (Penerimaan $p) use (&$hitung): void {
                if ($this->generator->buatUntukPenerimaan($p) !== null) {
                    $hitung['penerimaan']++;
                }
            });

        Penyaluran::query()
            ->where('status', 'dicairkan')
            ->whereDate('tanggal', '>=', $tanggalCutover)
            ->orderBy('tanggal')
            ->orderBy('id')
            ->each(function (Penyaluran $py) use (&$hitung): void {
                if ($this->generator->buatUntukPenyaluran($py) !== null) {
                    $hitung['penyaluran']++;
                }
            });

        PengeluaranKas::query()
            ->where('status', PengeluaranKas::STATUS_FINAL)
            ->whereDate('tanggal', '>=', $tanggalCutover)
            ->orderBy('tanggal')
            ->orderBy('id')
            ->each(function (PengeluaranKas $pk) use (&$hitung): void {
                if ($this->generator->buatUntukPengeluaranKas($pk) !== null) {
                    $hitung['pengeluaran']++;
                }
            });

        $periodeIds = PenyusutanAset::query()->distinct()->pluck('periode_id');
        PeriodeAkuntansi::query()
            ->whereIn('id', $periodeIds)
            ->where('status', PeriodeAkuntansi::STATUS_TERBUKA)
            ->orderBy('tahun')
            ->orderBy('bulan')
            ->each(function (PeriodeAkuntansi $pa) use (&$hitung): void {
                if ($this->generator->buatUntukPenyusutanPeriode($pa) !== null) {
                    $hitung['penyusutan']++;
                }
            });

        $hitung['total'] = $hitung['penerimaan'] + $hitung['penyaluran'] + $hitung['pengeluaran'] + $hitung['penyusutan'];

        $this->catatAudit('sinkron_cutover', KeuanganPengaturan::class, $pengaturan->id, null, [
            'tanggal_cutover' => $tanggalCutover,
            ...$hitung,
        ]);

        return $hitung;
    }
}
