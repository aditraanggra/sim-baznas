<?php

namespace App\Services\Keuangan\Bku;

use App\Models\BkuDebit;
use App\Models\BkuKredit;
use App\Services\FiturService;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class BkuDasborService
{
    /**
     * @return array<string, mixed>
     */
    public function dataDasbor(): array
    {
        $now = Carbon::now('Asia/Jakarta');
        $tahun = $now->year;

        $totalDebit = (int) BkuDebit::query()->sum('debit');
        $totalKredit = (int) BkuKredit::query()->sum('kredit');
        $saldoAkhir = $totalDebit - $totalKredit;
        $rasioKeluar = $totalDebit > 0 ? (int) round(($totalKredit / $totalDebit) * 100) : 0;

        $jumlahDebit = (int) BkuDebit::query()->count();
        $jumlahKredit = (int) BkuKredit::query()->count();
        $totalTransaksi = $jumlahDebit + $jumlahKredit;

        $recent = DB::query()
            ->fromSub(function ($q): void {
                $debit = DB::table('bku_debit')
                    ->whereNull('deleted_at')
                    ->selectRaw("id, tanggal, uraian AS keterangan, 'Masuk' AS tipe, debit AS nominal");

                $kredit = DB::table('bku_kredit')
                    ->whereNull('deleted_at')
                    ->selectRaw("id, tanggal, uraian AS keterangan, 'Keluar' AS tipe, kredit AS nominal");

                $q->fromSub($debit->unionAll($kredit), 'gabungan');
            }, 't')
            ->orderByDesc('tanggal')
            ->orderByDesc('id')
            ->limit(100)
            ->get()
            ->map(fn ($r) => [
                'id' => (int) $r->id,
                'tanggal' => (string) $r->tanggal,
                'keterangan' => (string) $r->keterangan,
                'tipe' => (string) $r->tipe,
                'nominal' => (int) $r->nominal,
            ])
            ->values()
            ->all();

        $allocs = BkuDebit::query()
            ->selectRaw("COALESCE(NULLIF(TRIM(jenis_dana), ''), 'Lainnya') AS jenis_dana, COALESCE(SUM(debit), 0) AS total")
            ->groupByRaw("COALESCE(NULLIF(TRIM(jenis_dana), ''), 'Lainnya')")
            ->orderByDesc('total')
            ->get()
            ->map(function ($row) use ($totalDebit): array {
                $total = (int) $row->total;
                $pct = $totalDebit > 0 ? round(($total / $totalDebit) * 100, 1) : 0.0;

                return [
                    'jenis_dana' => (string) $row->jenis_dana,
                    'total' => $total,
                    'persen' => $pct,
                ];
            })
            ->values()
            ->all();

        // Pemasukan 5 minggu terakhir (per minggu ISO, ekuivalen YEARWEEK(tanggal, 1))
        $limaMingguLalu = $now->copy()->subWeeks(5)->toDateString();
        $miniRows = BkuDebit::query()
            ->whereDate('tanggal', '>=', $limaMingguLalu)
            ->selectRaw("TO_CHAR(MIN(tanggal), 'DD/MM') AS label, COALESCE(SUM(debit), 0) AS total, MIN(tanggal) AS tgl_min")
            ->groupByRaw("TO_CHAR(tanggal, 'IYYY-IW')")
            ->orderBy('tgl_min')
            ->limit(5)
            ->get()
            ->map(fn ($r) => [
                'label' => (string) $r->label,
                'total' => (int) $r->total,
            ])
            ->all();

        while (count($miniRows) < 5) {
            array_unshift($miniRows, ['label' => '-', 'total' => 0]);
        }

        $miniHasData = array_sum(array_column($miniRows, 'total')) > 0;

        // Grafik bulanan tahun berjalan
        $monthlyDebit = array_fill(0, 12, 0);
        $monthlyKredit = array_fill(0, 12, 0);

        $rowsDebit = BkuDebit::query()
            ->whereYear('tanggal', $tahun)
            ->selectRaw('EXTRACT(MONTH FROM tanggal)::int AS bln, COALESCE(SUM(debit), 0) AS total')
            ->groupByRaw('EXTRACT(MONTH FROM tanggal)::int')
            ->get();
        foreach ($rowsDebit as $row) {
            $idx = ((int) $row->bln) - 1;
            if ($idx >= 0 && $idx < 12) {
                $monthlyDebit[$idx] = (int) $row->total;
            }
        }

        $rowsKredit = BkuKredit::query()
            ->whereYear('tanggal', $tahun)
            ->selectRaw('EXTRACT(MONTH FROM tanggal)::int AS bln, COALESCE(SUM(kredit), 0) AS total')
            ->groupByRaw('EXTRACT(MONTH FROM tanggal)::int')
            ->get();
        foreach ($rowsKredit as $row) {
            $idx = ((int) $row->bln) - 1;
            if ($idx >= 0 && $idx < 12) {
                $monthlyKredit[$idx] = (int) $row->total;
            }
        }

        $jam = $now->hour;
        $sapa = $jam < 11 ? 'Selamat pagi' : ($jam < 15 ? 'Selamat siang' : ($jam < 18 ? 'Selamat sore' : 'Selamat malam'));

        return [
            'ringkasan' => [
                'total_debit' => $totalDebit,
                'total_kredit' => $totalKredit,
                'saldo_akhir' => $saldoAkhir,
                'rasio_keluar' => $rasioKeluar,
                'total_transaksi' => $totalTransaksi,
                'jumlah_debit' => $jumlahDebit,
                'jumlah_kredit' => $jumlahKredit,
                'mode_akuntansi' => FiturService::akuntansiAktif(),
            ],
            'sapa' => $sapa,
            'tanggal_teks' => BkuKwitansiService::tanggalPanjangIndo($now),
            'tahun' => $tahun,
            'grafik_bulanan' => [
                'labels' => array_values(BkuKwitansiService::BULAN_SINGKAT),
                'debit' => $monthlyDebit,
                'kredit' => $monthlyKredit,
            ],
            'transaksi_terbaru' => $recent,
            'komposisi_pemasukan' => $allocs,
            'mini_mingguan' => [
                'ada_data' => $miniHasData,
                'items' => $miniRows,
            ],
        ];
    }
}
