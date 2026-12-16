<?php

namespace App\Services\Keuangan;

use App\Models\Jurnal;
use App\Models\KeuanganPengaturan;
use App\Models\LaporanKeuangan;
use App\Models\PengeluaranKas;
use App\Models\PeriodeAkuntansi;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class DasborKeuanganService
{
    public function __construct(private readonly LaporanPsak109Service $psak109) {}

    /**
     * @return array<string, mixed>
     */
    public function ringkasan(int $tahun): array
    {
        $laporanTerakhir = $this->psak109->hitung($tahun, 1, 12, LaporanKeuangan::MODE_LENGKAP_6);

        $totalKasBank = (int) ($laporanTerakhir['posisi_keuangan']['total_kas_dan_setara_kas'] ?? 0);

        $kolom6 = $laporanTerakhir['perubahan_dana']['kolom_6_lengkap'] ?? [];
        $danaSiapSalur = 0;
        $komposisiSaldoDana = [];

        foreach (LaporanPsak109Service::KELOMPOK_6 as $kode) {
            $saldo = (int) ($kolom6[$kode]['saldo_akhir'] ?? 0);
            if ($kode !== 'AMIL') {
                $danaSiapSalur += $saldo;
            }
            $komposisiSaldoDana[] = [
                'kode' => $kode,
                'nama' => LaporanPsak109Service::LABEL_KELOMPOK[$kode],
                'saldo_akhir' => $saldo,
                'penerimaan' => (int) ($kolom6[$kode]['penerimaan'] ?? 0),
                'penyaluran_beban' => (int) ($kolom6[$kode]['penyaluran_beban'] ?? 0),
            ];
        }

        $realisasiBelanjaAmil = (int) ($kolom6['AMIL']['penyaluran_beban'] ?? 0);
        $jurnalDraftCount = (int) Jurnal::where('status', Jurnal::STATUS_DRAFT)->count();
        $pengeluaranMenungguCount = (int) PengeluaranKas::where('status', PengeluaranKas::STATUS_MENUNGGU_PERSETUJUAN)->count();
        $periodeTerbukaCount = (int) PeriodeAkuntansi::where('tahun', $tahun)->where('status', PeriodeAkuntansi::STATUS_TERBUKA)->count();
        $laporanDraftCount = (int) LaporanKeuangan::where('tahun', $tahun)->where('status', LaporanKeuangan::STATUS_DRAFT)->count();

        $masukBulanan = DB::table('v_bku_kas_masuk')
            ->whereYear('tanggal', $tahun)
            ->selectRaw('EXTRACT(MONTH FROM tanggal)::int AS bulan, COALESCE(SUM(jumlah), 0)::bigint AS total')
            ->groupByRaw('EXTRACT(MONTH FROM tanggal)')
            ->pluck('total', 'bulan')
            ->all();

        $keluarBulanan = DB::table('v_bku_kas_keluar')
            ->whereYear('tanggal', $tahun)
            ->selectRaw('EXTRACT(MONTH FROM tanggal)::int AS bulan, COALESCE(SUM(jumlah), 0)::bigint AS total')
            ->groupByRaw('EXTRACT(MONTH FROM tanggal)')
            ->pluck('total', 'bulan')
            ->all();

        $trenBulanan = [];
        for ($bulan = 1; $bulan <= 12; $bulan++) {
            $trenBulanan[] = [
                'bulan' => $bulan,
                'label' => Carbon::create($tahun, $bulan, 1)->locale('id')->translatedFormat('M'),
                'kas_masuk' => (int) ($masukBulanan[$bulan] ?? 0),
                'kas_keluar' => (int) ($keluarBulanan[$bulan] ?? 0),
            ];
        }

        $pengeluaranPerluPersetujuan = PengeluaranKas::query()
            ->with(['pembuat:id,name', 'danaKelompok:id,kode,nama'])
            ->where('status', PengeluaranKas::STATUS_MENUNGGU_PERSETUJUAN)
            ->orderByDesc('tanggal')
            ->orderByDesc('id')
            ->limit(5)
            ->get()
            ->map(fn (PengeluaranKas $p) => [
                'id' => $p->id,
                'nomor' => $p->nomor ?? 'DRAFT',
                'tanggal' => $p->tanggal?->format('d/m/Y') ?? '-',
                'uraian' => $p->uraian,
                'kelompok' => $p->danaKelompok?->nama ?? '-',
                'jumlah' => (int) $p->jumlah,
                'pembuat' => $p->pembuat?->name ?? '-',
            ])
            ->values()
            ->all();

        $jurnalDraftTerbaru = Jurnal::query()
            ->where('status', Jurnal::STATUS_DRAFT)
            ->orderByDesc('tanggal')
            ->orderByDesc('id')
            ->limit(5)
            ->get(['id', 'nomor', 'tanggal', 'sumber', 'keterangan', 'total_debit'])
            ->map(fn (Jurnal $j) => [
                'id' => $j->id,
                'nomor' => $j->nomor,
                'tanggal' => $j->tanggal?->format('d/m/Y') ?? '-',
                'sumber' => $j->sumber,
                'keterangan' => $j->keterangan,
                'total_debit' => (int) $j->total_debit,
            ])
            ->values()
            ->all();

        $pengaturan = KeuanganPengaturan::aktif();

        return [
            'tahun' => $tahun,
            'tanggal_cutover' => $pengaturan?->tanggal_cutover?->toDateString(),
            'kpi' => [
                'total_kas_bank' => $totalKasBank,
                'dana_siap_salur' => $danaSiapSalur,
                'realisasi_belanja_amil' => $realisasiBelanjaAmil,
                'jurnal_draft_menunggu' => $jurnalDraftCount,
            ],
            'tren_bulanan' => $trenBulanan,
            'komposisi_saldo_dana' => $komposisiSaldoDana,
            'validasi_psak' => $laporanTerakhir['validasi'],
            'tindakan' => [
                'pengeluaran_menunggu_jumlah' => $pengeluaranMenungguCount,
                'jurnal_draft_jumlah' => $jurnalDraftCount,
                'periode_terbuka_jumlah' => $periodeTerbukaCount,
                'laporan_draft_jumlah' => $laporanDraftCount,
                'pengeluaran_daftar' => $pengeluaranPerluPersetujuan,
                'jurnal_daftar' => $jurnalDraftTerbaru,
            ],
        ];
    }
}
