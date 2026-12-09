<?php

namespace App\Services\Perencanaan;

use App\Models\LaporanKinerja;
use App\Services\Pkp\LaporanKinerjaZisService;
use App\Services\Rkat\HitungRkat;
use Illuminate\Support\Facades\DB;

class LaporanKinerjaService
{
    private const WARNA_JENIS_DANA = [
        'ZAKAT' => ['label' => 'Zakat', 'warna' => '#0A7A3C'],
        'INFAK' => ['label' => 'Infak', 'warna' => '#E0A100'],
        'DSKL' => ['label' => 'DSKL', 'warna' => '#2563EB'],
        'CSR' => ['label' => 'CSR', 'warna' => '#6B7480'],
    ];

    public function __construct(
        private readonly LaporanKinerjaZisService $kinerjaZisService,
        private readonly RealisasiRkatService $realisasiRkatService,
    ) {}

    /**
     * @return list<array{id: int|null, tahun: int, status: string}>
     */
    public function daftarTahunTersedia(): array
    {
        return $this->kinerjaZisService->daftarTahunTersedia();
    }

    /**
     * Menghitung ringkasan kinerja agregat (zero PII) untuk mode tahunan maupun 5 tahunan.
     *
     * @return array<string, mixed>
     */
    public function hitungData(string $jenis, int $tahunMulai, int $tahunSelesai): array
    {
        if ($jenis === LaporanKinerja::JENIS_TAHUNAN) {
            $ringkas = $this->kinerjaZisService->ringkasanTahunan($tahunMulai);
            $realisasi = $this->realisasiRkatService->hitung($tahunMulai);

            return [
                'mode' => LaporanKinerja::JENIS_TAHUNAN,
                'tahun_mulai' => $tahunMulai,
                'tahun_selesai' => $tahunMulai,
                'status_tahun' => $realisasi['status_tahun'],
                'versi_rkat' => $realisasi['versi_rkat'],
                'diperbarui_pada' => $ringkas['diperbarui_pada'],
                'ringkasan' => $ringkas['ringkasan'],
                'ringkasan_lampiran' => $realisasi['ringkasan_lampiran'],
                'cuplikan_pos' => $ringkas['cuplikan_pos'],
                'cuplikan_pos_l3' => $ringkas['cuplikan_pos_l3'],
                'kinerja_pengumpulan' => $ringkas['kinerja_pengumpulan'],
                'kinerja_distribusi' => $ringkas['kinerja_distribusi'],
                'rekap_bulanan' => $ringkas['rekap_bulanan'],
            ];
        }

        $awalRentang = "{$tahunMulai}-01-01";
        $akhirRentang = "{$tahunSelesai}-12-31";

        $perTahun = [];
        $totalPenerimaan = 0;
        $totalPenyaluran = 0;
        $totalTransaksiTerima = 0;
        $totalTransaksiSalur = 0;
        $totalTargetL2 = 0;
        $totalRealisasiL2 = 0;
        $totalTargetL3 = 0;
        $totalRealisasiL3 = 0;

        for ($tahun = $tahunMulai; $tahun <= $tahunSelesai; $tahun++) {
            $ringkasTahun = $this->kinerjaZisService->ringkasanTahunan($tahun);
            $lampiran = $ringkasTahun['ringkasan_lampiran'] ?? [];
            $kp = $ringkasTahun['kinerja_pengumpulan'] ?? [];
            $kd = $ringkasTahun['kinerja_distribusi'] ?? [];

            $targetL2 = (int) ($lampiran['L2']['target_rkat'] ?? 0);
            $realisasiL2 = (int) ($lampiran['L2']['realisasi'] ?? 0);
            $persenL2 = HitungRkat::persen($realisasiL2, $targetL2);

            $targetL3 = (int) ($lampiran['L3']['target_rkat'] ?? 0);
            $realisasiL3 = (int) ($lampiran['L3']['realisasi'] ?? 0);
            $persenL3 = HitungRkat::persen($realisasiL3, $targetL3);

            $penerimaan = (int) ($kp['total_penerimaan'] ?? 0);
            $penyaluran = (int) ($kd['total_penyaluran'] ?? 0);
            $trxTerima = (int) ($kp['jumlah_transaksi'] ?? 0);
            $trxSalur = (int) ($kd['jumlah_transaksi'] ?? 0);
            $rasio = HitungRkat::persen($penyaluran, $penerimaan);

            $perTahun[] = [
                'tahun' => $tahun,
                'versi_rkat' => $ringkasTahun['versi_rkat'] ?? null,
                'target_rkat_l2' => $targetL2,
                'realisasi_rkat_l2' => $realisasiL2,
                'persen_l2' => $persenL2,
                'persen_l2_label' => HitungRkat::tampil($persenL2),
                'target_rkat_l3' => $targetL3,
                'realisasi_rkat_l3' => $realisasiL3,
                'persen_l3' => $persenL3,
                'persen_l3_label' => HitungRkat::tampil($persenL3),
                'total_penerimaan' => $penerimaan,
                'jumlah_transaksi_terima' => $trxTerima,
                'total_penyaluran' => $penyaluran,
                'jumlah_transaksi_salur' => $trxSalur,
                'rasio_penyaluran' => $rasio,
                'rasio_penyaluran_label' => HitungRkat::tampil($rasio),
                'muzakki_menyetor' => (int) ($kp['muzakki_menyetor'] ?? 0),
                'mustahik_terbantu' => (int) ($kd['mustahik_terbantu'] ?? 0),
                'upz_menyetor' => (int) ($kp['upz_menyetor'] ?? 0),
            ];

            $totalPenerimaan += $penerimaan;
            $totalPenyaluran += $penyaluran;
            $totalTransaksiTerima += $trxTerima;
            $totalTransaksiSalur += $trxSalur;
            $totalTargetL2 += $targetL2;
            $totalRealisasiL2 += $realisasiL2;
            $totalTargetL3 += $targetL3;
            $totalRealisasiL3 += $realisasiL3;
        }

        $persenL2Akumulasi = HitungRkat::persen($totalRealisasiL2, $totalTargetL2);
        $persenL3Akumulasi = HitungRkat::persen($totalRealisasiL3, $totalTargetL3);
        $rasioAkumulasi = HitungRkat::persen($totalPenyaluran, $totalPenerimaan);

        $tahunBerdata = array_values(array_filter(
            $perTahun,
            fn (array $baris) => $baris['total_penerimaan'] > 0,
        ));
        $pertumbuhanLabel = '-';
        if (count($tahunBerdata) >= 2) {
            $awal = $tahunBerdata[0]['total_penerimaan'];
            $akhir = $tahunBerdata[count($tahunBerdata) - 1]['total_penerimaan'];
            $persenTumbuh = (($akhir - $awal) / $awal) * 100;
            $tanda = $persenTumbuh > 0 ? '+' : '';
            $pertumbuhanLabel = $tanda.number_format($persenTumbuh, 1, ',', '.').'%';
        }

        $muzakkiUnik = (int) DB::table('penerimaan')
            ->where('status', 'final')
            ->whereBetween('tanggal', [$awalRentang, $akhirRentang])
            ->distinct('muzakki_id')
            ->count('muzakki_id');

        $mustahikUnik = (int) DB::table('penyaluran')
            ->where('status', 'dicairkan')
            ->whereBetween('tanggal', [$awalRentang, $akhirRentang])
            ->distinct('mustahik_id')
            ->count('mustahik_id');

        $komposisi = $this->agregasiRentang($awalRentang, $akhirRentang);

        return [
            'mode' => LaporanKinerja::JENIS_LIMA_TAHUNAN,
            'tahun_mulai' => $tahunMulai,
            'tahun_selesai' => $tahunSelesai,
            'diperbarui_pada' => now('Asia/Jakarta')->translatedFormat('d M Y, H:i').' WIB',
            'per_tahun' => $perTahun,
            'akumulasi' => [
                'total_penerimaan' => $totalPenerimaan,
                'total_penyaluran' => $totalPenyaluran,
                'total_transaksi_terima' => $totalTransaksiTerima,
                'total_transaksi_salur' => $totalTransaksiSalur,
                'total_target_l2' => $totalTargetL2,
                'total_realisasi_l2' => $totalRealisasiL2,
                'persen_l2_label' => HitungRkat::tampil($persenL2Akumulasi),
                'total_target_l3' => $totalTargetL3,
                'total_realisasi_l3' => $totalRealisasiL3,
                'persen_l3_label' => HitungRkat::tampil($persenL3Akumulasi),
                'rasio_penyaluran_label' => HitungRkat::tampil($rasioAkumulasi),
                'pertumbuhan_penerimaan_persen_label' => $pertumbuhanLabel,
                'muzakki_unik_5_tahun' => $muzakkiUnik,
                'mustahik_unik_5_tahun' => $mustahikUnik,
            ],
            'komposisi_dana' => $komposisi['komposisi_dana'],
            'per_sumber_dana' => $komposisi['per_sumber_dana'],
            'penyaluran_per_asnaf' => $komposisi['penyaluran_per_asnaf'],
            'penyaluran_per_program' => $komposisi['penyaluran_per_program'],
        ];
    }

    /**
     * Mengambil data kinerja untuk tampilan atau PDF (dinamis saat Draft, snapshot saat sudah Disahkan).
     *
     * @return array<string, mixed>
     */
    public function dataUntukLaporan(LaporanKinerja $laporan): array
    {
        if ($laporan->status !== LaporanKinerja::STATUS_DRAFT && ! empty($laporan->snapshot_data)) {
            return [
                ...$laporan->snapshot_data,
                'sumber_data' => 'snapshot',
            ];
        }

        return [
            ...$this->hitungData($laporan->jenis, $laporan->tahun_mulai, $laporan->tahun_selesai),
            'sumber_data' => 'dinamis',
        ];
    }

    /**
     * @return array{
     *     komposisi_dana: list<array{kode: string, label: string, nilai: int, warna: string}>,
     *     per_sumber_dana: list<array{kode: string, label: string, jenis_dana: string, nilai: int}>,
     *     penyaluran_per_asnaf: list<array{label: string, nilai: int}>,
     *     penyaluran_per_program: list<array{label: string, nilai: int}>
     * }
     */
    private function agregasiRentang(string $awalRentang, string $akhirRentang): array
    {
        $perJenisDana = DB::table('penerimaan_item as pi')
            ->join('penerimaan as p', 'p.id', '=', 'pi.penerimaan_id')
            ->join('sumber_dana as sd', 'sd.id', '=', 'pi.sumber_dana_id')
            ->join('jenis_dana as jd', 'jd.id', '=', 'sd.jenis_dana_id')
            ->where('p.status', 'final')
            ->whereBetween('p.tanggal', [$awalRentang, $akhirRentang])
            ->groupBy('jd.kode')
            ->selectRaw('jd.kode, COALESCE(SUM(pi.jumlah), 0)::bigint as total')
            ->pluck('total', 'kode');

        $komposisiDana = [];
        foreach (self::WARNA_JENIS_DANA as $kode => $meta) {
            $komposisiDana[] = [
                'kode' => $kode,
                'label' => $meta['label'],
                'nilai' => (int) ($perJenisDana[$kode] ?? 0),
                'warna' => $meta['warna'],
            ];
        }

        $perSumberDana = DB::table('sumber_dana as sd')
            ->join('jenis_dana as jd', 'jd.id', '=', 'sd.jenis_dana_id')
            ->leftJoin('penerimaan_item as pi', 'pi.sumber_dana_id', '=', 'sd.id')
            ->leftJoin('penerimaan as p', function ($join) use ($awalRentang, $akhirRentang): void {
                $join->on('p.id', '=', 'pi.penerimaan_id')
                    ->where('p.status', '=', 'final')
                    ->whereBetween('p.tanggal', [$awalRentang, $akhirRentang]);
            })
            ->where('sd.aktif', true)
            ->groupBy('sd.id', 'sd.kode', 'sd.nama', 'jd.nama')
            ->orderBy('sd.id')
            ->selectRaw('
                sd.kode,
                sd.nama,
                jd.nama as jenis_dana,
                COALESCE(SUM(CASE WHEN p.id IS NOT NULL THEN pi.jumlah ELSE 0 END), 0)::bigint as nilai
            ')
            ->get()
            ->map(fn ($r) => [
                'kode' => $r->kode,
                'label' => $r->nama,
                'jenis_dana' => $r->jenis_dana,
                'nilai' => (int) $r->nilai,
            ])
            ->all();

        $perAsnaf = DB::table('penyaluran_item as pyi')
            ->join('penyaluran as py', 'py.id', '=', 'pyi.penyaluran_id')
            ->leftJoin('asnaf as a', 'a.id', '=', 'pyi.asnaf_id')
            ->where('py.status', 'dicairkan')
            ->whereBetween('py.tanggal', [$awalRentang, $akhirRentang])
            ->groupBy(DB::raw("COALESCE(a.nama, 'Non-Zakat')"))
            ->selectRaw("COALESCE(a.nama, 'Non-Zakat') as label, COALESCE(SUM(pyi.jumlah), 0)::bigint as nilai")
            ->orderByDesc('nilai')
            ->get()
            ->map(fn ($r) => ['label' => $r->label, 'nilai' => (int) $r->nilai])
            ->all();

        $perProgram = DB::table('penyaluran_item as pyi')
            ->join('penyaluran as py', 'py.id', '=', 'pyi.penyaluran_id')
            ->join('program as pr', 'pr.id', '=', 'py.program_id')
            ->where('py.status', 'dicairkan')
            ->whereBetween('py.tanggal', [$awalRentang, $akhirRentang])
            ->groupBy('pr.nama')
            ->selectRaw('pr.nama as label, COALESCE(SUM(pyi.jumlah), 0)::bigint as nilai')
            ->orderByDesc('nilai')
            ->get()
            ->map(fn ($r) => ['label' => $r->label, 'nilai' => (int) $r->nilai])
            ->all();

        return [
            'komposisi_dana' => $komposisiDana,
            'per_sumber_dana' => $perSumberDana,
            'penyaluran_per_asnaf' => $perAsnaf,
            'penyaluran_per_program' => $perProgram,
        ];
    }
}
