<?php

namespace App\Services\Keuangan\Bku;

use App\Models\BkuKredit;
use Illuminate\Support\Facades\DB;

class BkuLaporanBulananService
{
    public const FILTER_JENIS = [
        'semua' => 'Semua Jenis Dana',
        'zakat' => 'Zakat',
        'infak' => 'Infak / Sedekah',
        'amil' => 'Amil / Operasional',
    ];

    /**
     * @return array<string, mixed>
     */
    public function susun(int $tahun, string $bulanFilter, string $jenisDana): array
    {
        $jenisDana = array_key_exists($jenisDana, self::FILTER_JENIS) ? $jenisDana : 'semua';
        $singleMode = $bulanFilter !== 'semua' && (int) $bulanFilter >= 1 && (int) $bulanFilter <= 12;
        $bulanList = $singleMode ? [(int) $bulanFilter] : range(1, 12);

        $perAsnaf = $this->hitungPerAsnaf($tahun, $jenisDana, $bulanList);
        $perProgram = $this->hitungPerProgram($tahun, $jenisDana, $bulanList);

        $totalAsnafPerBulan = [];
        foreach ($bulanList as $b) {
            $m = 0;
            $d = 0;
            foreach ($perAsnaf as $row) {
                $m += $row['bulan'][$b]['mustahik'];
                $d += $row['bulan'][$b]['dana'];
            }
            $totalAsnafPerBulan[$b] = ['mustahik' => $m, 'dana' => $d];
        }

        $kpiMustahik = array_sum(array_column($perAsnaf, 'total_mustahik'));
        $kpiDana = array_sum(array_column($perAsnaf, 'total_dana'));

        $bulanPuncak = null;
        $maxDana = 0;
        if (! $singleMode) {
            foreach ($bulanList as $b) {
                $d = $totalAsnafPerBulan[$b]['dana'];
                if ($d > $maxDana) {
                    $maxDana = $d;
                    $bulanPuncak = BkuKwitansiService::BULAN_INDO[$b];
                }
            }
        }

        $totalProgramPerBulan = [];
        foreach ($bulanList as $b) {
            $m = 0;
            $d = 0;
            foreach ($perProgram as $row) {
                $m += $row['bulan'][$b]['mustahik'];
                $d += $row['bulan'][$b]['dana'];
            }
            $totalProgramPerBulan[$b] = ['mustahik' => $m, 'dana' => $d];
        }

        $tahunMin = min(2022, (int) (BkuKredit::query()->selectRaw('MIN(EXTRACT(YEAR FROM tanggal)::int) AS min_y')->value('min_y') ?? 2022));
        $tahunMax = max((int) date('Y'), $tahun);
        $tahunOpsi = range($tahunMax, $tahunMin);

        return [
            'filter' => [
                'tahun' => $tahun,
                'bulan' => $singleMode ? (string) ((int) $bulanFilter) : 'semua',
                'jenis_dana' => $jenisDana,
            ],
            'single_mode' => $singleMode,
            'bulan_list' => $bulanList,
            'bulan_nama' => BkuKwitansiService::BULAN_INDO,
            'periode_label' => $singleMode
                ? BkuKwitansiService::BULAN_INDO[(int) $bulanFilter].' '.$tahun
                : 'Januari – Desember '.$tahun,
            'jenis_label' => self::FILTER_JENIS[$jenisDana],
            'tahun_opsi' => $tahunOpsi,
            'kpi' => [
                'total_mustahik' => $kpiMustahik,
                'total_dana' => $kpiDana,
                'bulan_puncak' => $bulanPuncak,
                'max_dana' => $maxDana,
            ],
            'per_asnaf' => $perAsnaf,
            'total_asnaf_per_bulan' => $totalAsnafPerBulan,
            'grand_asnaf' => [
                'mustahik' => $kpiMustahik,
                'dana' => $kpiDana,
            ],
            'per_program' => $perProgram,
            'total_program_per_bulan' => $totalProgramPerBulan,
            'grand_program' => [
                'mustahik' => array_sum(array_column($perProgram, 'total_mustahik')),
                'dana' => array_sum(array_column($perProgram, 'total_dana')),
            ],
        ];
    }

    /**
     * @param  list<int>  $bulanList
     * @return list<array<string, mixed>>
     */
    private function hitungPerAsnaf(int $tahun, string $jenisDana, array $bulanList): array
    {
        $progOps = "('PEGAWAI','SOSIALIASI-EDUKASI','SOSIALISASI-EDUKASI','TALI','PEMELIHARAAN AKTIVA','PERJALANAN DINAS','ADMINISTRASI UMUM','PENGADAAN')";
        $infakAsnaf = fn (string $asnaf): string => "((LOWER(TRIM(jenis_dana)) IN ('infak terikat','infak/sedekah') OR akun_keuangan LIKE 'Penyaluran Infak%') AND akun_keuangan NOT LIKE 'Penyaluran Zakat%' AND asnaf = '{$asnaf}')";

        $definisi = [
            'Fakir' => [
                'zakat' => "akun_keuangan = 'Penyaluran Zakat - Fakir'",
                'infak' => $infakAsnaf('Fakir'),
                'only_orang' => false,
            ],
            'Miskin' => [
                'zakat' => "akun_keuangan = 'Penyaluran Zakat - Miskin'",
                'infak' => "((akun_keuangan = 'Penyaluran Infak Terikat - Khusus' AND COALESCE(asnaf,'') = '') OR {$infakAsnaf('Miskin')})",
                'only_orang' => false,
            ],
            'Fisabilillah' => [
                'zakat' => "akun_keuangan = 'Penyaluran Zakat - Fisabilillah'",
                'infak' => "((akun_keuangan = 'Penyaluran Infak Tidak Terikat - Dakwah-Advokasi' AND COALESCE(asnaf,'') = '') OR {$infakAsnaf('Fisabilillah')})",
                'only_orang' => false,
            ],
            'Muallaf' => [
                'zakat' => "akun_keuangan = 'Penyaluran Zakat - Muallaf'",
                'infak' => $infakAsnaf('Muallaf'),
                'only_orang' => false,
            ],
            'Ghorimin' => [
                'zakat' => "akun_keuangan = 'Penyaluran Zakat - Gharimin'",
                'infak' => $infakAsnaf('Ghorimin'),
                'only_orang' => false,
            ],
            'Ibnusabil' => [
                'zakat' => "akun_keuangan = 'Penyaluran Zakat - Ibnu Sabil'",
                'infak' => $infakAsnaf('Ibnusabil'),
                'only_orang' => true,
            ],
        ];

        $hasil = [];

        foreach ($definisi as $label => $cfg) {
            $cond = match ($jenisDana) {
                'amil' => null,
                'zakat' => $cfg['zakat'],
                'infak' => $cfg['infak'],
                default => "({$cfg['zakat']} OR {$cfg['infak']})",
            };

            $hasil[] = $this->agregasiBaris($label, $tahun, $bulanList, $cond, $cond, $cfg['only_orang']);
        }

        // 7. Riqob
        $condRiqob = match ($jenisDana) {
            'amil' => null,
            'zakat' => "akun_keuangan ILIKE '%Riqob%'",
            default => "(akun_keuangan ILIKE '%Riqob%' OR {$infakAsnaf('Riqob')})",
        };
        $hasil[] = $this->agregasiBaris('Riqob', $tahun, $bulanList, $condRiqob, $condRiqob, false);

        // 8. Via UPZ
        $condUpz = in_array($jenisDana, ['semua', 'amil'], true)
            ? "UPPER(TRIM(program)) = 'HAK AMIL UPZ'"
            : null;
        $hasil[] = $this->agregasiBaris('Via UPZ', $tahun, $bulanList, $condUpz, $condUpz, false);

        // 9. Amil
        $condAmil = match ($jenisDana) {
            'zakat' => null,
            'amil' => "UPPER(TRIM(program)) IN {$progOps}",
            'infak' => $infakAsnaf('Amil'),
            default => "(UPPER(TRIM(program)) IN {$progOps} OR {$infakAsnaf('Amil')})",
        };
        $hasil[] = $this->agregasiBaris('Amil', $tahun, $bulanList, $condAmil, $condAmil, false);

        // 10. Piutang
        if (in_array($jenisDana, ['semua', 'amil'], true)) {
            $condPiutangM = "akun_keuangan IN ('Piutang Qardul Hasan Amil','Piutang Qardul Hasan Non Amil')";
            $condPiutangD = "jenis_dana = 'Amil' AND akun_keuangan IN ('Piutang Qardul Hasan Amil','Piutang Qardul Hasan Non Amil')";
        } else {
            $condPiutangM = null;
            $condPiutangD = null;
        }
        $hasil[] = $this->agregasiBaris('Piutang', $tahun, $bulanList, $condPiutangM, $condPiutangD, false);

        return $hasil;
    }

    /**
     * @param  list<int>  $bulanList
     * @return list<array<string, mixed>>
     */
    private function hitungPerProgram(int $tahun, string $jenisDana, array $bulanList): array
    {
        $progOps = "('PEGAWAI','SOSIALIASI-EDUKASI','SOSIALISASI-EDUKASI','TALI','PEMELIHARAAN AKTIVA','PERJALANAN DINAS','ADMINISTRASI UMUM','PENGADAAN')";
        $boleh = in_array($jenisDana, ['semua', 'amil'], true);

        $condUpz = $boleh ? "UPPER(TRIM(program)) = 'HAK AMIL UPZ'" : null;
        $condOps = $boleh ? "UPPER(TRIM(program)) IN {$progOps}" : null;

        return [
            $this->agregasiBaris('Via UPZ', $tahun, $bulanList, $condUpz, $condUpz, false),
            $this->agregasiBaris('Operasional', $tahun, $bulanList, $condOps, $condOps, false),
        ];
    }

    /**
     * @param  list<int>  $bulanList
     * @return array{label: string, bulan: array<int, array{mustahik: int, dana: int}>, total_mustahik: int, total_dana: int}
     */
    private function agregasiBaris(
        string $label,
        int $tahun,
        array $bulanList,
        ?string $whereMustahik,
        ?string $whereDana,
        bool $onlyOrang,
    ): array {
        $dataBulan = [];
        foreach ($bulanList as $b) {
            $dataBulan[$b] = ['mustahik' => 0, 'dana' => 0];
        }

        if ($whereMustahik !== null) {
            $exprM = $onlyOrang
                ? 'COALESCE(SUM(COALESCE(pm_orang, 0)), 0)'
                : "COALESCE(SUM(COALESCE(pm_orang, 0) + CASE WHEN pm_lembaga IS NULL OR TRIM(pm_lembaga) = '' THEN 0 WHEN TRIM(pm_lembaga) ~ '^[0-9]+$' THEN CAST(TRIM(pm_lembaga) AS BIGINT) ELSE 0 END), 0)";

            $rowsM = DB::table('bku_kredit')
                ->whereNull('deleted_at')
                ->whereRaw('EXTRACT(YEAR FROM tanggal)::int = ?', [$tahun])
                ->whereRaw("({$whereMustahik})")
                ->selectRaw("EXTRACT(MONTH FROM tanggal)::int AS bln, {$exprM} AS total_m")
                ->groupByRaw('EXTRACT(MONTH FROM tanggal)::int')
                ->get();

            foreach ($rowsM as $r) {
                $b = (int) $r->bln;
                if (isset($dataBulan[$b])) {
                    $dataBulan[$b]['mustahik'] = (int) $r->total_m;
                }
            }
        }

        if ($whereDana !== null) {
            $rowsD = DB::table('bku_kredit')
                ->whereNull('deleted_at')
                ->whereRaw('EXTRACT(YEAR FROM tanggal)::int = ?', [$tahun])
                ->whereRaw("({$whereDana})")
                ->selectRaw('EXTRACT(MONTH FROM tanggal)::int AS bln, COALESCE(SUM(kredit), 0) AS total_d')
                ->groupByRaw('EXTRACT(MONTH FROM tanggal)::int')
                ->get();

            foreach ($rowsD as $r) {
                $b = (int) $r->bln;
                if (isset($dataBulan[$b])) {
                    $dataBulan[$b]['dana'] = (int) $r->total_d;
                }
            }
        }

        $totalM = 0;
        $totalD = 0;
        foreach ($dataBulan as $val) {
            $totalM += $val['mustahik'];
            $totalD += $val['dana'];
        }

        return [
            'label' => $label,
            'bulan' => $dataBulan,
            'total_mustahik' => $totalM,
            'total_dana' => $totalD,
        ];
    }
}
