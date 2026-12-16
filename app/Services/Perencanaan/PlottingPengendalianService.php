<?php

namespace App\Services\Perencanaan;

use App\Models\PlottingPengendalian;
use App\Models\PlottingPengendalianPeriode;
use App\Models\PosAnggaran;
use App\Models\TahunAnggaran;
use App\Services\Rkat\HitungRkat;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class PlottingPengendalianService
{
    public const PERAN_KELOLA = ['perencanaan', 'kabag_pkp', 'admin'];

    public const PERAN_KUNCI = ['kabag_pkp', 'waka_3', 'ketua', 'admin'];

    /**
     * Mengambil matriks plotting bulanan (Jan-Des), rekap triwulan (TW I-IV), dan total tahun
     * pada struktur pohon pos L2-L7 (independen dari RKAT).
     *
     * @return array<string, mixed>
     */
    public function hitungMatriks(int $tahun, ?string $lampiran = null): array
    {
        $tahunAnggaran = TahunAnggaran::where('tahun', $tahun)->first();
        $statusTahun = $tahunAnggaran?->status ?? 'draft';

        $semuaPos = $this->ambilPosAktif();
        $barisPlotting = PlottingPengendalian::query()
            ->where('tahun', $tahun)
            ->get();

        $daunPerBulan = [];
        $catatanPerPosBulan = [];
        for ($b = 1; $b <= 12; $b++) {
            $daunPerBulan[$b] = [];
        }

        foreach ($barisPlotting as $row) {
            $bulan = (int) $row->bulan;
            $posId = (int) $row->pos_anggaran_id;
            $daunPerBulan[$bulan][$posId] = (int) $row->nilai;
            if ($row->catatan !== null && $row->catatan !== '') {
                $catatanPerPosBulan[$posId][$bulan] = $row->catatan;
            }
        }

        $agregatPerBulan = [];
        for ($b = 1; $b <= 12; $b++) {
            $agregatPerBulan[$b] = HitungRkat::agregat($semuaPos, $daunPerBulan[$b]);
        }

        $statusKunciBulan = $this->statusKunciBulan($tahun);

        $ringkasanLampiran = [];
        foreach (['L2', 'L2/LN', 'L3', 'L4', 'L5', 'L6', 'L7'] as $grupKode) {
            $akarDihitung = $this->ambilAkarGrup($semuaPos, $grupKode);
            $punyaRupiah = $akarDihitung->contains(fn (PosAnggaran $p) => $p->tipe_nilai === 'rupiah');

            $perBulan = [];
            $totalGrup = 0;
            for ($b = 1; $b <= 12; $b++) {
                $nilaiBulan = (int) $akarDihitung->sum(fn (PosAnggaran $p) => $agregatPerBulan[$b][$p->id] ?? 0);
                $perBulan[$b] = $nilaiBulan;
                $totalGrup += $nilaiBulan;
            }

            $ringkasanLampiran[$grupKode] = [
                'bulanan' => $perBulan,
                'tw1' => $perBulan[1] + $perBulan[2] + $perBulan[3],
                'tw2' => $perBulan[4] + $perBulan[5] + $perBulan[6],
                'tw3' => $perBulan[7] + $perBulan[8] + $perBulan[9],
                'tw4' => $perBulan[10] + $perBulan[11] + $perBulan[12],
                'total_tahun' => $totalGrup,
                'tipe_nilai' => $punyaRupiah ? 'rupiah' : 'orang',
            ];
        }

        $posTampil = $this->filterLampiran($semuaPos, $lampiran);

        $baris = [];
        foreach ($posTampil as $pos) {
            $bulanan = [];
            $totalPos = 0;
            for ($b = 1; $b <= 12; $b++) {
                $nilai = (int) ($agregatPerBulan[$b][$pos->id] ?? 0);
                $bulanan[$b] = $nilai;
                $totalPos += $nilai;
            }

            $baris[] = [
                'id' => $pos->id,
                'kode' => $pos->kode,
                'nama' => $pos->nama,
                'lampiran' => $pos->lampiran,
                'grup' => HitungRkat::grup($pos),
                'tingkat' => $pos->tingkat,
                'induk_id' => $pos->induk_id,
                'path' => $pos->path,
                'tipe_nilai' => $pos->tipe_nilai,
                'agregasi' => $pos->agregasi,
                'boleh_input' => $pos->agregasi === 'input_langsung',
                'bulanan' => $bulanan,
                'catatan_bulanan' => $catatanPerPosBulan[$pos->id] ?? [],
                'triwulan' => [
                    'tw1' => $bulanan[1] + $bulanan[2] + $bulanan[3],
                    'tw2' => $bulanan[4] + $bulanan[5] + $bulanan[6],
                    'tw3' => $bulanan[7] + $bulanan[8] + $bulanan[9],
                    'tw4' => $bulanan[10] + $bulanan[11] + $bulanan[12],
                ],
                'total_tahun' => $totalPos,
            ];
        }

        $penerimaanAktual = $this->referensiPenerimaanAktual($tahun);

        return [
            'tahun' => $tahun,
            'status_tahun' => $statusTahun,
            'kunci_bulan' => $statusKunciBulan,
            'jumlah_bulan_terkunci' => count(array_filter($statusKunciBulan, fn (array $item) => $item['terkunci'])),
            'total_plotting_l2' => $ringkasanLampiran['L2']['total_tahun'],
            'referensi_penerimaan_aktual' => $penerimaanAktual,
            'ringkasan_lampiran' => $ringkasanLampiran,
            'baris' => $baris,
        ];
    }

    /**
     * Menghitung evaluasi pengendalian (Plotting vs Realisasi transaksi aktual dari v_realisasi_rkat)
     * tanpa menyentuh target RKAT.
     *
     * @return array<string, mixed>
     */
    public function hitungEvaluasi(int $tahun, ?int $bulan = null, string $modePeriode = 'kumulatif', ?string $lampiran = null): array
    {
        $tahunAnggaran = TahunAnggaran::where('tahun', $tahun)->first();
        $statusTahun = $tahunAnggaran?->status ?? 'draft';
        $modeEfektif = $bulan !== null && $modePeriode === 'bulanan' ? 'bulanan' : 'kumulatif';

        $semuaPos = $this->ambilPosAktif();

        $plottingRows = PlottingPengendalian::query()
            ->selectRaw('pos_anggaran_id, COALESCE(SUM(nilai), 0)::bigint AS total_plotting')
            ->where('tahun', $tahun)
            ->when($bulan !== null, function ($q) use ($bulan, $modeEfektif): void {
                if ($modeEfektif === 'bulanan') {
                    $q->where('bulan', $bulan);
                } else {
                    $q->where('bulan', '<=', $bulan);
                }
            })
            ->groupBy('pos_anggaran_id')
            ->get()
            ->keyBy('pos_anggaran_id');

        $daunPlotting = $plottingRows
            ->mapWithKeys(fn ($r) => [(int) $r->pos_anggaran_id => (int) $r->total_plotting])
            ->all();

        $plottingFinal = HitungRkat::agregat($semuaPos, $daunPlotting);

        $realisasiRows = DB::table('v_realisasi_rkat')
            ->selectRaw('pos_anggaran_id, COALESCE(SUM(nilai_otomatis), 0)::bigint AS nilai_otomatis, COALESCE(SUM(nilai_manual), 0)::bigint AS nilai_manual, COALESCE(SUM(nilai_realisasi), 0)::bigint AS nilai_realisasi')
            ->where('tahun', $tahun)
            ->when($bulan !== null, function ($q) use ($bulan, $modeEfektif): void {
                if ($modeEfektif === 'bulanan') {
                    $q->where('bulan', $bulan);
                } else {
                    $q->where('bulan', '<=', $bulan);
                }
            })
            ->groupBy('pos_anggaran_id')
            ->get()
            ->keyBy('pos_anggaran_id');

        $daunRealisasi = $realisasiRows
            ->mapWithKeys(fn ($r) => [(int) $r->pos_anggaran_id => (int) $r->nilai_realisasi])
            ->all();

        $realisasiFinal = HitungRkat::agregat($semuaPos, $daunRealisasi);

        $ringkasanLampiran = [];
        foreach (['L2', 'L2/LN', 'L3', 'L4', 'L5', 'L6', 'L7'] as $grupKode) {
            $akarDihitung = $this->ambilAkarGrup($semuaPos, $grupKode);
            $punyaRupiah = $akarDihitung->contains(fn (PosAnggaran $p) => $p->tipe_nilai === 'rupiah');

            $pGrup = (int) $akarDihitung->sum(fn (PosAnggaran $p) => $plottingFinal[$p->id] ?? 0);
            $rGrup = (int) $akarDihitung->sum(fn (PosAnggaran $p) => $realisasiFinal[$p->id] ?? 0);
            $persenGrup = HitungRkat::persen($rGrup, $pGrup);

            $ringkasanLampiran[$grupKode] = [
                'plotting' => $pGrup,
                'realisasi' => $rGrup,
                'selisih' => $pGrup - $rGrup,
                'persen' => $persenGrup,
                'persen_label' => HitungRkat::tampil($persenGrup),
                'tipe_nilai' => $punyaRupiah ? 'rupiah' : 'orang',
            ];
        }

        $posTampil = $this->filterLampiran($semuaPos, $lampiran);

        $baris = [];
        foreach ($posTampil as $pos) {
            $plotting = (int) ($plottingFinal[$pos->id] ?? 0);
            $realisasi = (int) ($realisasiFinal[$pos->id] ?? 0);
            $selisih = $plotting - $realisasi;
            $persen = HitungRkat::persen($realisasi, $plotting);
            $realRow = $realisasiRows->get($pos->id);

            $baris[] = [
                'id' => $pos->id,
                'kode' => $pos->kode,
                'nama' => $pos->nama,
                'lampiran' => $pos->lampiran,
                'grup' => HitungRkat::grup($pos),
                'tingkat' => $pos->tingkat,
                'induk_id' => $pos->induk_id,
                'path' => $pos->path,
                'tipe_nilai' => $pos->tipe_nilai,
                'agregasi' => $pos->agregasi,
                'sumber' => $pos->pemetaan?->sumber_transaksi ?? 'manual',
                'nilai_otomatis' => (int) ($realRow->nilai_otomatis ?? 0),
                'nilai_manual' => (int) ($realRow->nilai_manual ?? 0),
                'plotting' => $plotting,
                'realisasi' => $realisasi,
                'selisih' => $selisih,
                'persen' => $persen,
                'persen_label' => HitungRkat::tampil($persen),
            ];
        }

        $totalPlottingL2 = $ringkasanLampiran['L2']['plotting'];
        $totalRealisasiL2 = $ringkasanLampiran['L2']['realisasi'];
        $persenTotal = HitungRkat::persen($totalRealisasiL2, $totalPlottingL2);

        return [
            'tahun' => $tahun,
            'bulan' => $bulan,
            'mode_periode' => $modeEfektif,
            'status_tahun' => $statusTahun,
            'total_plotting' => $totalPlottingL2,
            'total_realisasi' => $totalRealisasiL2,
            'selisih_total' => $totalPlottingL2 - $totalRealisasiL2,
            'persen_total' => $persenTotal,
            'persen_total_label' => HitungRkat::tampil($persenTotal),
            'ringkasan_lampiran' => $ringkasanLampiran,
            'baris' => $baris,
        ];
    }

    /**
     * @return Collection<int, PosAnggaran>
     */
    private function ambilPosAktif(): Collection
    {
        return PosAnggaran::query()
            ->with(['pemetaan'])
            ->where('aktif', true)
            ->get()
            ->sortBy(fn (PosAnggaran $p) => [$p->lampiran, HitungRkat::grup($p) === 'L2/LN' ? 1 : 0, $p->urutan, $p->id])
            ->values();
    }

    /**
     * @param  Collection<int, PosAnggaran>  $semuaPos
     * @return Collection<int, PosAnggaran>
     */
    private function ambilAkarGrup(Collection $semuaPos, string $grupKode): Collection
    {
        $akarGrup = $semuaPos->filter(fn (PosAnggaran $p) => $p->induk_id === null && HitungRkat::grup($p) === $grupKode);
        $punyaRupiah = $akarGrup->contains(fn (PosAnggaran $p) => $p->tipe_nilai === 'rupiah');

        return $punyaRupiah ? $akarGrup->where('tipe_nilai', 'rupiah') : $akarGrup;
    }

    /**
     * @param  Collection<int, PosAnggaran>  $semuaPos
     * @return Collection<int, PosAnggaran>
     */
    private function filterLampiran(Collection $semuaPos, ?string $lampiran): Collection
    {
        return $semuaPos->when($lampiran, function ($koleksi) use ($lampiran) {
            if ($lampiran === 'L2/LN') {
                return $koleksi->filter(fn (PosAnggaran $p) => HitungRkat::grup($p) === 'L2/LN')->values();
            }

            return $koleksi->where('lampiran', $lampiran)->values();
        });
    }

    /**
     * @return array<int, array{bulan: int, terkunci: bool, dikunci_oleh: ?string, dikunci_at: ?string, alasan_terakhir: ?string}>
     */
    private function statusKunciBulan(int $tahun): array
    {
        $periodeRows = PlottingPengendalianPeriode::query()
            ->with('dikunciOleh:id,name')
            ->where('tahun', $tahun)
            ->get()
            ->keyBy('bulan');

        $hasil = [];
        for ($b = 1; $b <= 12; $b++) {
            $row = $periodeRows->get($b);
            $hasil[$b] = [
                'bulan' => $b,
                'terkunci' => (bool) ($row?->terkunci ?? false),
                'dikunci_oleh' => $row?->dikunciOleh?->name,
                'dikunci_at' => $row?->dikunci_at?->timezone('Asia/Jakarta')->format('d/m/Y H:i'),
                'alasan_terakhir' => $row?->alasan_terakhir,
            ];
        }

        return $hasil;
    }

    /**
     * @return array{total_tahun: int, bulanan: array<int, int>}
     */
    private function referensiPenerimaanAktual(int $tahun): array
    {
        $rows = DB::table('penerimaan_item as pi')
            ->join('penerimaan as p', 'p.id', '=', 'pi.penerimaan_id')
            ->where('p.status', 'final')
            ->whereYear('p.tanggal', $tahun)
            ->selectRaw('EXTRACT(MONTH FROM p.tanggal)::int AS bulan, COALESCE(SUM(pi.jumlah), 0)::bigint AS total')
            ->groupByRaw('EXTRACT(MONTH FROM p.tanggal)')
            ->pluck('total', 'bulan')
            ->all();

        $bulanan = [];
        $total = 0;
        for ($b = 1; $b <= 12; $b++) {
            $nilai = (int) ($rows[$b] ?? 0);
            $bulanan[$b] = $nilai;
            $total += $nilai;
        }

        return [
            'total_tahun' => $total,
            'bulanan' => $bulanan,
        ];
    }
}
