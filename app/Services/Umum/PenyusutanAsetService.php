<?php

namespace App\Services\Umum;

use App\Models\Aset;
use Carbon\Carbon;
use Carbon\CarbonInterface;

class PenyusutanAsetService
{
    public function nilaiResiduRupiah(int $nilaiPerolehan, int $nilaiResiduPersen): int
    {
        $residu = (int) round(($nilaiPerolehan * $nilaiResiduPersen) / 100);

        return min($nilaiPerolehan, max(0, $residu));
    }

    public function dasarPenyusutan(int $nilaiPerolehan, int $nilaiResiduPersen): int
    {
        return max(0, $nilaiPerolehan - $this->nilaiResiduRupiah($nilaiPerolehan, $nilaiResiduPersen));
    }

    public function indeksBulan(int $tahun, int $bulan): int
    {
        return ($tahun * 12) + ($bulan - 1);
    }

    public function bulanKeUntukPeriode(CarbonInterface $tanggalPerolehan, int $tahun, int $bulan): int
    {
        // Sesuai Q-18: penyusutan dimulai pada bulan berikutnya setelah tanggal perolehan.
        $mulaiIndeks = $this->indeksBulan($tanggalPerolehan->year, $tanggalPerolehan->month) + 1;

        return $this->indeksBulan($tahun, $bulan) - $mulaiIndeks + 1;
    }

    /**
     * @return array{
     *     bulan_ke: int,
     *     jumlah_susut: int,
     *     akumulasi_setelah: int,
     *     nilai_buku_setelah: int
     * }|null
     */
    public function hitungUntukAsetPadaPeriode(
        Aset $aset,
        int $tahun,
        int $bulan,
        int $akumulasiSebelumnya,
    ): ?array {
        if ($aset->status !== Aset::STATUS_AKTIF) {
            return null;
        }

        $umur = (int) $aset->umur_ekonomis_bulan;
        $nilaiPerolehan = (int) $aset->nilai_perolehan;

        if ($umur <= 0 || $nilaiPerolehan <= 0 || ! $aset->tanggal_perolehan) {
            return null;
        }

        $dasar = $this->dasarPenyusutan($nilaiPerolehan, (int) $aset->nilai_residu_persen);
        if ($dasar <= 0) {
            return null;
        }

        $bulanKe = $this->bulanKeUntukPeriode($aset->tanggal_perolehan, $tahun, $bulan);
        if ($bulanKe < 1 || $bulanKe > $umur) {
            return null;
        }

        $sisa = max(0, $dasar - $akumulasiSebelumnya);
        if ($sisa <= 0) {
            return null;
        }

        $bebanReguler = intdiv($dasar, $umur);

        // Sesuai K19: bulan terakhir umur ekonomis menyerap seluruh sisa pembulatan rupiah.
        $jumlahSusut = ($bulanKe === $umur)
            ? $sisa
            : min($bebanReguler, $sisa);

        $akumulasiSetelah = $akumulasiSebelumnya + $jumlahSusut;
        $nilaiBukuSetelah = max(0, $nilaiPerolehan - $akumulasiSetelah);

        return [
            'bulan_ke' => $bulanKe,
            'jumlah_susut' => $jumlahSusut,
            'akumulasi_setelah' => $akumulasiSetelah,
            'nilai_buku_setelah' => $nilaiBukuSetelah,
        ];
    }

    /**
     * @return list<array{
     *     bulan_ke: int,
     *     tahun: int,
     *     bulan: int,
     *     periode_label: string,
     *     jumlah_susut: int,
     *     akumulasi_setelah: int,
     *     nilai_buku_setelah: int
     * }>
     */
    public function proyeksiJadwal(Aset $aset, int $maksBaris = 120): array
    {
        $umur = (int) $aset->umur_ekonomis_bulan;
        $nilaiPerolehan = (int) $aset->nilai_perolehan;

        if ($umur <= 0 || $nilaiPerolehan <= 0 || ! $aset->tanggal_perolehan) {
            return [];
        }

        $dasar = $this->dasarPenyusutan($nilaiPerolehan, (int) $aset->nilai_residu_persen);
        if ($dasar <= 0) {
            return [];
        }

        $jadwal = [];
        $akumulasi = 0;
        $bebanReguler = intdiv($dasar, $umur);
        $mulai = Carbon::create($aset->tanggal_perolehan->year, $aset->tanggal_perolehan->month, 1)->addMonth();
        $batas = min($umur, $maksBaris);

        for ($bulanKe = 1; $bulanKe <= $umur; $bulanKe++) {
            $sisa = max(0, $dasar - $akumulasi);
            $jumlahSusut = ($bulanKe === $umur) ? $sisa : min($bebanReguler, $sisa);
            $akumulasi += $jumlahSusut;
            $nilaiBuku = max(0, $nilaiPerolehan - $akumulasi);

            if ($bulanKe <= $batas) {
                $tanggalBulan = $mulai->copy()->addMonths($bulanKe - 1);
                $jadwal[] = [
                    'bulan_ke' => $bulanKe,
                    'tahun' => $tanggalBulan->year,
                    'bulan' => $tanggalBulan->month,
                    'periode_label' => $tanggalBulan->locale('id')->translatedFormat('M Y'),
                    'jumlah_susut' => $jumlahSusut,
                    'akumulasi_setelah' => $akumulasi,
                    'nilai_buku_setelah' => $nilaiBuku,
                ];
            }
        }

        return $jadwal;
    }
}
