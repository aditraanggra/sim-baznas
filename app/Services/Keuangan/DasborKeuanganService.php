<?php

namespace App\Services\Keuangan;

use App\Models\Jurnal;
use App\Models\KeuanganPengaturan;
use App\Models\LaporanKeuangan;
use App\Models\PengeluaranKas;
use App\Models\PeriodeAkuntansi;
use App\Models\Permohonan;
use App\Services\FiturService;
use App\Services\SaldoDanaService;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class DasborKeuanganService
{
    public function __construct(
        private readonly LaporanPsak109Service $psak109,
        private readonly SaldoDanaService $saldoDana,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function ringkasan(int $tahun): array
    {
        $akuntansiAktif = FiturService::akuntansiAktif();
        $pengeluaranMenungguCount = (int) PengeluaranKas::where('status', PengeluaranKas::STATUS_MENUNGGU_PERSETUJUAN)->count();

        $masukBulanan = DB::table('v_bku_kas_masuk')
            ->whereYear('tanggal', $tahun)
            ->selectRaw('EXTRACT(MONTH FROM tanggal)::int AS bulan, COALESCE(SUM(jumlah), 0)::bigint AS total')
            ->groupByRaw('EXTRACT(MONTH FROM tanggal)')
            ->pluck('total', 'bulan')
            ->all();

        $keluarBulanan = DB::table('v_bku_kas_keluar')
            ->when(! $akuntansiAktif, fn ($q) => $q->where('adalah_mutasi', false))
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

        if (! $akuntansiAktif) {
            $totalKasMasukTahun = (int) collect($trenBulanan)->sum('kas_masuk');
            $totalKasKeluarTahun = (int) collect($trenBulanan)->sum('kas_keluar');
            $realisasiBelanjaAmil = (int) PengeluaranKas::query()
                ->where('status', PengeluaranKas::STATUS_FINAL)
                ->where('jenis', 'operasional')
                ->whereYear('tanggal', $tahun)
                ->sum('jumlah');

            $komposisiSaldoDana = $this->saldoDana->semuaSaldo()
                ->map(fn (array $s) => [
                    'kode' => $s['kode'],
                    'nama' => $s['nama'],
                    'saldo_akhir' => (int) $s['saldo_tersedia'],
                    'penerimaan' => (int) $s['total_masuk'],
                    'penyaluran_beban' => (int) $s['total_keluar'],
                ])
                ->values()
                ->all();

            $permohonanMenungguQuery = Permohonan::query()
                ->with(['mustahik:id,nama', 'program:id,nama', 'sumberDana:id,nama'])
                ->where('status_kode', 'proses_staf')
                ->whereDoesntHave('pengeluaranKas', fn ($q) => $q->where('status', '!=', PengeluaranKas::STATUS_BATAL));

            $permohonanMenungguCount = (clone $permohonanMenungguQuery)->count();
            $permohonanMenungguDaftar = (clone $permohonanMenungguQuery)
                ->orderBy('tanggal')
                ->orderBy('id')
                ->limit(5)
                ->get()
                ->map(fn (Permohonan $p) => [
                    'id' => $p->id,
                    'nomor' => $p->nomor,
                    'tanggal' => $p->tanggal?->format('d/m/Y') ?? '-',
                    'mustahik' => $p->mustahik?->nama ?? '-',
                    'program' => $p->program?->nama ?? '-',
                    'sumber_dana' => $p->sumberDana?->nama ?? '-',
                    'nominal_disetujui' => (int) ($p->nominal_disetujui ?? 0),
                ])
                ->values()
                ->all();

            return [
                'mode_akuntansi' => false,
                'tahun' => $tahun,
                'tanggal_cutover' => null,
                'kpi' => [
                    'total_kas_bank' => $totalKasMasukTahun - $totalKasKeluarTahun,
                    'total_kas_masuk_tahun' => $totalKasMasukTahun,
                    'total_kas_keluar_tahun' => $totalKasKeluarTahun,
                    'dana_siap_salur' => (int) collect($komposisiSaldoDana)
                        ->where('kode', '!=', 'AMIL')
                        ->sum('saldo_akhir'),
                    'realisasi_belanja_amil' => $realisasiBelanjaAmil,
                    'jurnal_draft_menunggu' => 0,
                    'antrean_tindakan_jumlah' => $pengeluaranMenungguCount + $permohonanMenungguCount,
                ],
                'tren_bulanan' => $trenBulanan,
                'komposisi_saldo_dana' => $komposisiSaldoDana,
                'validasi_psak' => [],
                'tindakan' => [
                    'pengeluaran_menunggu_jumlah' => $pengeluaranMenungguCount,
                    'permohonan_menunggu_jumlah' => $permohonanMenungguCount,
                    'jurnal_draft_jumlah' => 0,
                    'periode_terbuka_jumlah' => 0,
                    'laporan_draft_jumlah' => 0,
                    'pengeluaran_daftar' => $pengeluaranPerluPersetujuan,
                    'permohonan_daftar' => $permohonanMenungguDaftar,
                    'jurnal_daftar' => [],
                ],
            ];
        }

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
        $periodeTerbukaCount = (int) PeriodeAkuntansi::where('tahun', $tahun)->where('status', PeriodeAkuntansi::STATUS_TERBUKA)->count();
        $laporanDraftCount = (int) LaporanKeuangan::where('tahun', $tahun)->where('status', LaporanKeuangan::STATUS_DRAFT)->count();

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
            'mode_akuntansi' => true,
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
                'permohonan_menunggu_jumlah' => 0,
                'jurnal_draft_jumlah' => $jurnalDraftCount,
                'periode_terbuka_jumlah' => $periodeTerbukaCount,
                'laporan_draft_jumlah' => $laporanDraftCount,
                'pengeluaran_daftar' => $pengeluaranPerluPersetujuan,
                'permohonan_daftar' => [],
                'jurnal_daftar' => $jurnalDraftTerbaru,
            ],
        ];
    }
}
