<?php

namespace App\Services\Pkp;

use App\Models\LaporanKeuangan;
use App\Models\Mustahik;
use App\Models\Muzakki;
use App\Models\Permohonan;
use App\Models\PosAnggaran;
use App\Models\PosisiKeuanganLaporan;
use App\Services\Keuangan\LaporanPsak109Service;
use App\Services\Keuangan\PosisiKeuanganManualService;
use App\Services\Keuangan\RekapRekeningService;
use App\Services\Perencanaan\RealisasiRkatService;
use App\Services\Rkat\HitungRkat;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class LaporanPimpinanService
{
    public const MENU_POSISI_KEUANGAN = 'posisi-keuangan';

    public const MENU_KINERJA_PENGUMPULAN = 'kinerja-pengumpulan';

    public const MENU_KINERJA_PENYALURAN = 'kinerja-penyaluran';

    public const MENU_KINERJA_OPERASIONAL = 'kinerja-operasional';

    public const MENU_KINERJA_UPZ = 'kinerja-upz';

    public const MENU_VALID = [
        self::MENU_POSISI_KEUANGAN,
        self::MENU_KINERJA_PENGUMPULAN,
        self::MENU_KINERJA_PENYALURAN,
        self::MENU_KINERJA_OPERASIONAL,
        self::MENU_KINERJA_UPZ,
    ];

    private const WARNA_JENIS_DANA = [
        'ZAKAT' => ['label' => 'Zakat', 'warna' => '#0A7A3C'],
        'INFAK' => ['label' => 'Infak', 'warna' => '#E0A100'],
        'DSKL' => ['label' => 'DSKL', 'warna' => '#2563EB'],
        'CSR' => ['label' => 'CSR', 'warna' => '#6B7480'],
    ];

    public function __construct(
        private readonly LaporanKinerjaZisService $kinerjaZisService,
        private readonly RealisasiRkatService $realisasiService,
        private readonly PosisiKeuanganManualService $posisiKeuanganService,
        private readonly RekapRekeningService $rekapRekeningService,
        private readonly LaporanPsak109Service $psak109Service,
    ) {}

    public static function normalisasiMenu(?string $menu): string
    {
        $kandidat = trim((string) $menu);

        return in_array($kandidat, self::MENU_VALID, true)
            ? $kandidat
            : self::MENU_POSISI_KEUANGAN;
    }

    public function tentukanTahunDefault(?int $tahunInput = null): int
    {
        return $this->kinerjaZisService->tentukanTahunDefault($tahunInput);
    }

    /**
     * Menghitung ringkasan agregat 5 sub-menu Portal Pimpinan tanpa membocorkan data pribadi.
     *
     * @return array<string, mixed>
     */
    public function ringkasan(int $tahun, ?int $bulan = null, string $modeBulan = 'bulanan'): array
    {
        $periode = $this->tentukanPeriode($tahun, $bulan, $modeBulan);
        $tanggalAwal = $periode['tanggal_awal'];
        $tanggalAkhir = $periode['tanggal_akhir'];
        $bulanAkhir = $periode['bulan_akhir'];

        $bulanFilterRkat = $periode['bulan'];
        $modeFilterRkat = $periode['mode_bulan'] === 'bulanan' ? 'bulanan' : 'ytd';
        $realisasi = $this->realisasiService->hitung($tahun, $bulanFilterRkat, null, $modeFilterRkat);

        $posisiKeuangan = $this->hitungPosisiKeuangan($tahun, $bulanAkhir, $tanggalAkhir);
        $laporanFinal = $posisiKeuangan['laporan_final'];

        $kinerjaPengumpulan = $this->hitungKinerjaPengumpulan(
            $tahun,
            $tanggalAwal,
            $tanggalAkhir,
            $realisasi,
            $laporanFinal,
        );
        $kinerjaDistribusi = $this->hitungKinerjaDistribusi(
            $tahun,
            $tanggalAwal,
            $tanggalAkhir,
            $realisasi,
            $kinerjaPengumpulan['total_penerimaan'],
        );
        $kinerjaOperasional = $this->hitungKinerjaOperasional(
            $tahun,
            $tanggalAwal,
            $tanggalAkhir,
            $periode['mode_bulan'],
            $realisasi,
            $kinerjaPengumpulan['total_penerimaan'],
            $laporanFinal,
        );
        $kinerjaUpz = $this->hitungKinerjaUpz(
            $tanggalAwal,
            $tanggalAkhir,
            $kinerjaPengumpulan['total_penerimaan'],
        );

        $rekapBulanan = $this->susunRekapBulanan(
            $kinerjaPengumpulan['per_bulan_rinci'],
            $kinerjaDistribusi['per_bulan_rinci'],
        );

        return [
            'tahun_terpilih' => $tahun,
            'daftar_tahun' => $this->kinerjaZisService->daftarTahunTersedia(),
            'status_tahun' => $realisasi['status_tahun'],
            'versi_rkat' => $realisasi['versi_rkat'],
            'diperbarui_pada' => now('Asia/Jakarta')->translatedFormat('d M Y, H:i').' WIB',
            'periode' => [
                'tahun' => $periode['tahun'],
                'bulan' => $periode['bulan'],
                'mode_bulan' => $periode['mode_bulan'],
                'tanggal_awal' => $tanggalAwal,
                'tanggal_akhir' => $tanggalAkhir,
                'label_periode' => $periode['label_periode'],
            ],
            'ringkasan' => [
                'total_rkat' => $realisasi['total_rkat'],
                'total_realisasi' => $realisasi['total_realisasi'],
                'persen_serapan' => $realisasi['persen_total'],
                'persen_serapan_label' => $realisasi['persen_total_label'],
                'total_pos' => PosAnggaran::where('aktif', true)->count(),
            ],
            'ringkasan_lampiran' => $realisasi['ringkasan_lampiran'] ?? [],
            'posisi_keuangan' => $posisiKeuangan,
            'kinerja_pengumpulan' => collect($kinerjaPengumpulan)->except('per_bulan_rinci')->all(),
            'kinerja_distribusi' => collect($kinerjaDistribusi)->except('per_bulan_rinci')->all(),
            'kinerja_operasional' => $kinerjaOperasional,
            'kinerja_upz' => $kinerjaUpz,
            'rekap_bulanan' => $rekapBulanan,
        ];
    }

    /**
     * @return array{tahun: int, bulan: int|null, mode_bulan: string, bulan_akhir: int, tanggal_awal: string, tanggal_akhir: string, label_periode: string}
     */
    private function tentukanPeriode(int $tahun, ?int $bulan, string $modeBulan): array
    {
        if ($bulan === null || $bulan < 1 || $bulan > 12) {
            return [
                'tahun' => $tahun,
                'bulan' => null,
                'mode_bulan' => 'tahunan',
                'bulan_akhir' => 12,
                'tanggal_awal' => "{$tahun}-01-01",
                'tanggal_akhir' => "{$tahun}-12-31",
                'label_periode' => "Tahun {$tahun} (Setahun Penuh)",
            ];
        }

        $namaBulan = LaporanKinerjaZisService::NAMA_BULAN_PANJANG[$bulan] ?? (string) $bulan;

        if ($modeBulan === 'ytd') {
            return [
                'tahun' => $tahun,
                'bulan' => $bulan,
                'mode_bulan' => 'ytd',
                'bulan_akhir' => $bulan,
                'tanggal_awal' => "{$tahun}-01-01",
                'tanggal_akhir' => Carbon::create($tahun, $bulan, 1)->endOfMonth()->toDateString(),
                'label_periode' => "Januari – {$namaBulan} {$tahun}",
            ];
        }

        $tanggal = Carbon::create($tahun, $bulan, 1);

        return [
            'tahun' => $tahun,
            'bulan' => $bulan,
            'mode_bulan' => 'bulanan',
            'bulan_akhir' => $bulan,
            'tanggal_awal' => $tanggal->copy()->startOfMonth()->toDateString(),
            'tanggal_akhir' => $tanggal->copy()->endOfMonth()->toDateString(),
            'label_periode' => "{$namaBulan} {$tahun}",
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function hitungPosisiKeuangan(int $tahun, int $bulanAkhir, string $tanggalAkhir): array
    {
        $modelFinal = PosisiKeuanganLaporan::query()
            ->with('items')
            ->where('status', PosisiKeuanganLaporan::STATUS_FINAL)
            ->whereYear('tanggal_periode', $tahun)
            ->whereDate('tanggal_periode', '<=', $tanggalAkhir)
            ->orderByDesc('tanggal_periode')
            ->orderByDesc('id')
            ->first();

        $laporanFinal = null;
        if ($modelFinal) {
            $ringkasan = $this->posisiKeuanganService->hitungRingkasan($modelFinal);
            $laporanFinal = [
                'tanggal_periode' => $ringkasan['tanggal_periode'],
                'tanggal_cutoff' => $ringkasan['tanggal_cutoff'],
                'periode_label' => $ringkasan['periode_label'],
                'cutoff_label_upper' => $ringkasan['cutoff_label_upper'],
                'saldo_awal' => $ringkasan['saldo_awal'],
                'penerimaan_items' => $ringkasan['penerimaan_items'],
                'jumlah_penerimaan' => $ringkasan['jumlah_penerimaan'],
                'jumlah_posisi_keuangan' => $ringkasan['jumlah_posisi_keuangan'],
                'pengeluaran_items' => $ringkasan['pengeluaran_items'],
                'jumlah_pengeluaran' => $ringkasan['jumlah_pengeluaran'],
                'saldo_seharusnya' => $ringkasan['saldo_seharusnya'],
                'kas_bank' => $ringkasan['kas_bank'],
                'kas_tunai' => $ringkasan['kas_tunai'],
                'jumlah_saldo_dana' => $ringkasan['jumlah_saldo_dana'],
                'selisih' => $ringkasan['selisih'],
                'seimbang' => $ringkasan['seimbang'],
                'catatan' => $ringkasan['catatan'],
            ];
        }

        $tanggalCutoffRekening = $laporanFinal['tanggal_cutoff'] ?? $tanggalAkhir;
        $rekapRekening = $this->rekapRekeningService->saldoSampaiTanggal($tanggalCutoffRekening);

        $saldoDanaKelompok = $this->ambilSaldoDanaKelompok($tahun, $bulanAkhir);

        return [
            'laporan_final' => $laporanFinal,
            'rekap_rekening' => $rekapRekening,
            'saldo_dana_kelompok' => $saldoDanaKelompok,
        ];
    }

    /**
     * @return list<array{kode: string, nama: string, penerimaan: int, penyaluran_beban: int, saldo_akhir: int}>
     */
    private function ambilSaldoDanaKelompok(int $tahun, int $bulanAkhir): array
    {
        try {
            $hasil = $this->psak109Service->hitung($tahun, 1, $bulanAkhir, LaporanKeuangan::MODE_LENGKAP_6);
            $kolom6 = $hasil['perubahan_dana']['kolom_6_lengkap'] ?? [];

            $baris = [];
            foreach (LaporanPsak109Service::KELOMPOK_6 as $kode) {
                $baris[] = [
                    'kode' => $kode,
                    'nama' => LaporanPsak109Service::LABEL_KELOMPOK[$kode] ?? $kode,
                    'penerimaan' => (int) ($kolom6[$kode]['penerimaan'] ?? 0),
                    'penyaluran_beban' => (int) ($kolom6[$kode]['penyaluran_beban'] ?? 0),
                    'saldo_akhir' => (int) ($kolom6[$kode]['saldo_akhir'] ?? 0),
                ];
            }

            return $baris;
        } catch (\Throwable) {
            return array_map(fn (string $kode) => [
                'kode' => $kode,
                'nama' => LaporanPsak109Service::LABEL_KELOMPOK[$kode] ?? $kode,
                'penerimaan' => 0,
                'penyaluran_beban' => 0,
                'saldo_akhir' => 0,
            ], LaporanPsak109Service::KELOMPOK_6);
        }
    }

    /**
     * @param  array<string, mixed>  $realisasi
     * @param  array<string, mixed>|null  $laporanFinal
     * @return array<string, mixed>
     */
    private function hitungKinerjaPengumpulan(
        int $tahun,
        string $tanggalAwal,
        string $tanggalAkhir,
        array $realisasi,
        ?array $laporanFinal,
    ): array {
        $ringkasPenerimaan = DB::table('penerimaan as p')
            ->leftJoin('penerimaan_item as pi', 'pi.penerimaan_id', '=', 'p.id')
            ->leftJoin('muzakki as m', 'm.id', '=', 'p.muzakki_id')
            ->where('p.status', 'final')
            ->whereBetween('p.tanggal', [$tanggalAwal, $tanggalAkhir])
            ->selectRaw("
                COALESCE(SUM(pi.jumlah), 0)::bigint as total_penerimaan,
                COUNT(DISTINCT p.id) as jumlah_transaksi,
                COUNT(DISTINCT p.muzakki_id) as muzakki_menyetor,
                COUNT(DISTINCT CASE WHEN m.jenis = 'perorangan' THEN p.muzakki_id END) as muzakki_perorangan_menyetor,
                COUNT(DISTINCT CASE WHEN m.jenis = 'lembaga' THEN p.muzakki_id END) as muzakki_lembaga_menyetor,
                COALESCE(SUM(CASE WHEN p.upz_id IS NULL THEN pi.jumlah ELSE 0 END), 0)::bigint as total_langsung,
                COALESCE(SUM(CASE WHEN p.upz_id IS NOT NULL THEN pi.jumlah ELSE 0 END), 0)::bigint as total_upz,
                COUNT(DISTINCT p.upz_id) as upz_menyetor
            ")
            ->first();

        $perBulan = DB::table('penerimaan as p')
            ->join('penerimaan_item as pi', 'pi.penerimaan_id', '=', 'p.id')
            ->where('p.status', 'final')
            ->whereBetween('p.tanggal', ["{$tahun}-01-01", "{$tahun}-12-31"])
            ->groupByRaw('EXTRACT(MONTH FROM p.tanggal)::int')
            ->selectRaw('
                EXTRACT(MONTH FROM p.tanggal)::int as bulan,
                COALESCE(SUM(pi.jumlah), 0)::bigint as total,
                COUNT(DISTINCT p.id) as jumlah_transaksi
            ')
            ->get()
            ->keyBy('bulan');

        $trenBulanan = [];
        $perBulanRinci = [];
        foreach (LaporanKinerjaZisService::NAMA_BULAN as $angka => $label) {
            $baris = $perBulan->get($angka);
            $total = (int) ($baris->total ?? 0);
            $trenBulanan[] = [
                'label' => $label,
                'nilai' => $total,
            ];
            $perBulanRinci[$angka] = [
                'total' => $total,
                'transaksi' => (int) ($baris->jumlah_transaksi ?? 0),
            ];
        }

        $perJenisDana = DB::table('penerimaan_item as pi')
            ->join('penerimaan as p', 'p.id', '=', 'pi.penerimaan_id')
            ->join('sumber_dana as sd', 'sd.id', '=', 'pi.sumber_dana_id')
            ->join('jenis_dana as jd', 'jd.id', '=', 'sd.jenis_dana_id')
            ->where('p.status', 'final')
            ->whereBetween('p.tanggal', [$tanggalAwal, $tanggalAkhir])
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
            ->leftJoin('penerimaan as p', function ($join) use ($tanggalAwal, $tanggalAkhir): void {
                $join->on('p.id', '=', 'pi.penerimaan_id')
                    ->where('p.status', '=', 'final')
                    ->whereBetween('p.tanggal', [$tanggalAwal, $tanggalAkhir]);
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

        $perKecamatan = DB::table('penerimaan_item as pi')
            ->join('penerimaan as p', 'p.id', '=', 'pi.penerimaan_id')
            ->leftJoin('muzakki as m', 'm.id', '=', 'p.muzakki_id')
            ->leftJoin('desa as dm', 'dm.id', '=', 'm.desa_id')
            ->leftJoin('upz as u', 'u.id', '=', 'p.upz_id')
            ->leftJoin('desa as du', 'du.id', '=', 'u.desa_id')
            ->leftJoin('kecamatan as k', function ($join): void {
                $join->on('k.id', '=', DB::raw('COALESCE(m.kecamatan_id, dm.kecamatan_id, du.kecamatan_id)'));
            })
            ->where('p.status', 'final')
            ->whereBetween('p.tanggal', [$tanggalAwal, $tanggalAkhir])
            ->groupBy(DB::raw("COALESCE(k.nama, 'Belum Tercatat Wilayah')"))
            ->selectRaw("
                COALESCE(k.nama, 'Belum Tercatat Wilayah') as kecamatan,
                COUNT(DISTINCT p.id) as jumlah_transaksi,
                COUNT(DISTINCT p.muzakki_id) as jumlah_muzakki,
                COALESCE(SUM(pi.jumlah), 0)::bigint as nilai
            ")
            ->orderByDesc('nilai')
            ->orderBy('kecamatan')
            ->get()
            ->map(fn ($r) => [
                'kecamatan' => $r->kecamatan,
                'jumlah_transaksi' => (int) $r->jumlah_transaksi,
                'jumlah_muzakki' => (int) $r->jumlah_muzakki,
                'nilai' => (int) $r->nilai,
            ])
            ->all();

        $penerimaanPosisiKeuangan = $laporanFinal !== null ? [
            'periode_label' => $laporanFinal['periode_label'],
            'tanggal_cutoff' => $laporanFinal['tanggal_cutoff'],
            'items' => $laporanFinal['penerimaan_items'],
            'jumlah_penerimaan' => $laporanFinal['jumlah_penerimaan'],
        ] : null;

        $rkatL2 = collect($realisasi['baris'] ?? [])
            ->filter(fn (array $b) => $b['grup'] === 'L2')
            ->map(fn (array $b) => [
                'id' => $b['id'],
                'kode' => $b['kode'],
                'nama' => $b['nama'],
                'tingkat' => $b['tingkat'],
                'induk_id' => $b['induk_id'],
                'target_rkat' => (int) ($b['target_rkat'] ?? 0),
                'realisasi' => (int) ($b['realisasi'] ?? 0),
                'selisih' => (int) ($b['selisih'] ?? 0),
                'persen' => $b['persen'] ?? null,
                'persen_label' => $b['persen_label'] ?? '-',
            ])
            ->values()
            ->all();

        $totalPenerimaan = (int) ($ringkasPenerimaan->total_penerimaan ?? 0);

        $muzakkiMunfikRow = DB::table('penerimaan as p')
            ->join('penerimaan_item as pi', 'pi.penerimaan_id', '=', 'p.id')
            ->join('sumber_dana as sd', 'sd.id', '=', 'pi.sumber_dana_id')
            ->join('jenis_dana as jd', 'jd.id', '=', 'sd.jenis_dana_id')
            ->leftJoin('muzakki as m', 'm.id', '=', 'p.muzakki_id')
            ->where('p.status', 'final')
            ->whereBetween('p.tanggal', [$tanggalAwal, $tanggalAkhir])
            ->selectRaw("
                COUNT(DISTINCT p.muzakki_id) as total_unik,
                COUNT(DISTINCT CASE WHEN jd.kode = 'ZAKAT' THEN p.muzakki_id END) as muzakki,
                COUNT(DISTINCT CASE WHEN jd.kode = 'ZAKAT' AND m.jenis = 'perorangan' THEN p.muzakki_id END) as muzakki_perorangan,
                COUNT(DISTINCT CASE WHEN jd.kode = 'ZAKAT' AND m.jenis = 'lembaga' THEN p.muzakki_id END) as muzakki_lembaga,
                COUNT(DISTINCT CASE WHEN jd.kode <> 'ZAKAT' THEN p.muzakki_id END) as munfik,
                COUNT(DISTINCT CASE WHEN jd.kode <> 'ZAKAT' AND m.jenis = 'perorangan' THEN p.muzakki_id END) as munfik_perorangan,
                COUNT(DISTINCT CASE WHEN jd.kode <> 'ZAKAT' AND m.jenis = 'lembaga' THEN p.muzakki_id END) as munfik_lembaga
            ")
            ->first();

        $muzakkiMunfik = [
            'total_unik' => (int) ($muzakkiMunfikRow->total_unik ?? 0),
            'muzakki' => (int) ($muzakkiMunfikRow->muzakki ?? 0),
            'muzakki_perorangan' => (int) ($muzakkiMunfikRow->muzakki_perorangan ?? 0),
            'muzakki_lembaga' => (int) ($muzakkiMunfikRow->muzakki_lembaga ?? 0),
            'munfik' => (int) ($muzakkiMunfikRow->munfik ?? 0),
            'munfik_perorangan' => (int) ($muzakkiMunfikRow->munfik_perorangan ?? 0),
            'munfik_lembaga' => (int) ($muzakkiMunfikRow->munfik_lembaga ?? 0),
        ];

        $kanalRows = DB::table('penerimaan as p')
            ->join('penerimaan_item as pi', 'pi.penerimaan_id', '=', 'p.id')
            ->join('metode_bayar as mb', 'mb.id', '=', 'p.metode_bayar_id')
            ->where('p.status', 'final')
            ->whereBetween('p.tanggal', [$tanggalAwal, $tanggalAkhir])
            ->groupBy('mb.id', 'mb.kode', 'mb.nama', 'mb.kategori_kanal')
            ->selectRaw("
                mb.id,
                mb.kode,
                mb.nama,
                COALESCE(mb.kategori_kanal, 'non_digital') as kategori_kanal,
                COUNT(DISTINCT p.id) as jumlah_transaksi,
                COALESCE(SUM(pi.jumlah), 0)::bigint as nilai
            ")
            ->orderByDesc('nilai')
            ->get();

        $totalDigital = 0;
        $transaksiDigital = 0;
        $totalNonDigital = 0;
        $transaksiNonDigital = 0;
        $rincianMetode = [];

        foreach ($kanalRows as $kr) {
            $nilai = (int) $kr->nilai;
            $trx = (int) $kr->jumlah_transaksi;
            $kanal = $kr->kategori_kanal === 'digital' ? 'digital' : 'non_digital';
            if ($kanal === 'digital') {
                $totalDigital += $nilai;
                $transaksiDigital += $trx;
            } else {
                $totalNonDigital += $nilai;
                $transaksiNonDigital += $trx;
            }
            $rincianMetode[] = [
                'kode' => $kr->kode,
                'nama' => $kr->nama,
                'kategori_kanal' => $kanal,
                'jumlah_transaksi' => $trx,
                'nilai' => $nilai,
                'porsi_label' => HitungRkat::tampil(HitungRkat::persen($nilai, $totalPenerimaan)),
            ];
        }

        $digitalVsNonDigital = [
            'digital' => [
                'label' => 'Digital',
                'nilai' => $totalDigital,
                'jumlah_transaksi' => $transaksiDigital,
                'porsi_label' => HitungRkat::tampil(HitungRkat::persen($totalDigital, $totalPenerimaan)),
            ],
            'non_digital' => [
                'label' => 'Non-Digital',
                'nilai' => $totalNonDigital,
                'jumlah_transaksi' => $transaksiNonDigital,
                'porsi_label' => HitungRkat::tampil(HitungRkat::persen($totalNonDigital, $totalPenerimaan)),
            ],
            'rincian_metode' => $rincianMetode,
        ];

        $rekapUpzKhusus = $this->hitungRekapUpzKhusus($tanggalAwal, $tanggalAkhir, $totalPenerimaan);

        return [
            'total_penerimaan' => $totalPenerimaan,
            'jumlah_transaksi' => (int) ($ringkasPenerimaan->jumlah_transaksi ?? 0),
            'muzakki_menyetor' => (int) ($ringkasPenerimaan->muzakki_menyetor ?? 0),
            'muzakki_perorangan_menyetor' => (int) ($ringkasPenerimaan->muzakki_perorangan_menyetor ?? 0),
            'muzakki_lembaga_menyetor' => (int) ($ringkasPenerimaan->muzakki_lembaga_menyetor ?? 0),
            'total_muzakki_aktif' => Muzakki::where('aktif', true)->count(),
            'total_muzakki_perorangan_aktif' => Muzakki::where('aktif', true)->where('jenis', 'perorangan')->count(),
            'total_muzakki_lembaga_aktif' => Muzakki::where('aktif', true)->where('jenis', 'lembaga')->count(),
            'total_langsung' => (int) ($ringkasPenerimaan->total_langsung ?? 0),
            'total_upz' => (int) ($ringkasPenerimaan->total_upz ?? 0),
            'upz_menyetor' => (int) ($ringkasPenerimaan->upz_menyetor ?? 0),
            'total_upz_aktif' => DB::table('upz')->whereNull('deleted_at')->where('aktif', true)->count(),
            'rkat_l2' => $rkatL2,
            'muzakki_munfik' => $muzakkiMunfik,
            'digital_vs_nondigital' => $digitalVsNonDigital,
            'rekap_upz_khusus' => $rekapUpzKhusus,
            'tren_bulanan' => $trenBulanan,
            'komposisi_dana' => $komposisiDana,
            'per_sumber_dana' => $perSumberDana,
            'per_kecamatan' => $perKecamatan,
            'penerimaan_posisi_keuangan' => $penerimaanPosisiKeuangan,
            'per_bulan_rinci' => $perBulanRinci,
        ];
    }

    /**
     * Rekap penerimaan UPZ khusus terpisah: DIBALEKA, Kemenag, Kantor Kecamatan, dan BUMD.
     *
     * @return list<array{
     *     kode: string,
     *     label: string,
     *     total_upz_aktif: int,
     *     upz_menyetor: int,
     *     jumlah_transaksi: int,
     *     total_setoran: int,
     *     porsi_label: string,
     *     rincian_upz: list<array{id: int, kode: string, nama: string, jumlah_transaksi: int, total_setoran: int}>
     * }>
     */
    private function hitungRekapUpzKhusus(string $tanggalAwal, string $tanggalAkhir, int $totalPenerimaan): array
    {
        $daftarUpz = DB::table('upz as u')
            ->leftJoin('jenis_upz as ju', 'ju.id', '=', 'u.jenis_upz_id')
            ->whereNull('u.deleted_at')
            ->where('u.aktif', true)
            ->orderBy('u.nama')
            ->get(['u.id', 'u.kode', 'u.nama', 'ju.kode as jenis_kode']);

        $setoranPerUpz = DB::table('penerimaan as p')
            ->join('penerimaan_item as pi', 'pi.penerimaan_id', '=', 'p.id')
            ->where('p.status', 'final')
            ->whereNotNull('p.upz_id')
            ->whereBetween('p.tanggal', [$tanggalAwal, $tanggalAkhir])
            ->groupBy('p.upz_id')
            ->selectRaw('
                p.upz_id,
                COUNT(DISTINCT p.id) as jumlah_transaksi,
                COALESCE(SUM(pi.jumlah), 0)::bigint as total_setoran
            ')
            ->get()
            ->keyBy('upz_id');

        $kelompok = [
            'dibaleka' => ['kode' => 'dibaleka', 'label' => 'UPZ DIBALEKA', 'upz' => []],
            'kemenag' => ['kode' => 'kemenag', 'label' => 'UPZ Kemenag', 'upz' => []],
            'kantor_kecamatan' => ['kode' => 'kantor_kecamatan', 'label' => 'UPZ Kantor Kecamatan', 'upz' => []],
            'bumd' => ['kode' => 'bumd', 'label' => 'UPZ BUMD', 'upz' => []],
        ];

        foreach ($daftarUpz as $u) {
            $jenisKode = mb_strtoupper((string) ($u->jenis_kode ?? ''), 'UTF-8');
            $kodeUpz = mb_strtoupper((string) ($u->kode ?? ''), 'UTF-8');
            $namaLower = mb_strtolower((string) $u->nama, 'UTF-8');

            $targetKey = null;
            if ($jenisKode === 'DIBALEKA' || str_contains($namaLower, 'dibaleka')) {
                $targetKey = 'dibaleka';
            } elseif (str_contains($namaLower, 'kemenag') || str_contains($namaLower, 'kementerian agama') || str_contains($kodeUpz, 'KEMENAG')) {
                $targetKey = 'kemenag';
            } elseif ($jenisKode === 'KECAMATAN' || str_contains($namaLower, 'kecamatan')) {
                $targetKey = 'kantor_kecamatan';
            } elseif (
                $jenisKode === 'PERUSAHAAN'
                || $jenisKode === 'BUMD'
                || str_contains($namaLower, 'bumd')
                || str_contains($namaLower, 'perumda')
                || str_contains($namaLower, 'pdam')
                || str_contains($namaLower, 'bpr')
            ) {
                $targetKey = 'bumd';
            }

            if ($targetKey !== null) {
                $stat = $setoranPerUpz->get($u->id);
                $kelompok[$targetKey]['upz'][] = [
                    'id' => (int) $u->id,
                    'kode' => (string) $u->kode,
                    'nama' => (string) $u->nama,
                    'jumlah_transaksi' => (int) ($stat->jumlah_transaksi ?? 0),
                    'total_setoran' => (int) ($stat->total_setoran ?? 0),
                ];
            }
        }

        return array_values(array_map(function (array $item) use ($totalPenerimaan): array {
            $rincian = $item['upz'];
            usort($rincian, fn (array $a, array $b) => [$b['total_setoran'], $a['nama']] <=> [$a['total_setoran'], $b['nama']]);

            $totalSetoran = array_sum(array_column($rincian, 'total_setoran'));
            $jumlahTrx = array_sum(array_column($rincian, 'jumlah_transaksi'));
            $upzMenyetor = count(array_filter($rincian, fn (array $r) => $r['total_setoran'] > 0));
            $porsi = HitungRkat::persen($totalSetoran, $totalPenerimaan);

            return [
                'kode' => $item['kode'],
                'label' => $item['label'],
                'total_upz_aktif' => count($rincian),
                'upz_menyetor' => $upzMenyetor,
                'jumlah_transaksi' => $jumlahTrx,
                'total_setoran' => $totalSetoran,
                'porsi_label' => HitungRkat::tampil($porsi),
                'rincian_upz' => $rincian,
            ];
        }, $kelompok));
    }

    /**
     * @param  array<string, mixed>  $realisasi
     * @return array<string, mixed>
     */
    private function hitungKinerjaDistribusi(
        int $tahun,
        string $tanggalAwal,
        string $tanggalAkhir,
        array $realisasi,
        int $totalPenerimaan,
    ): array {
        $ringkasPenyaluran = DB::table('penyaluran as py')
            ->leftJoin('penyaluran_item as pyi', 'pyi.penyaluran_id', '=', 'py.id')
            ->whereIn('py.status', ['disetujui', 'dicairkan'])
            ->whereBetween('py.tanggal', [$tanggalAwal, $tanggalAkhir])
            ->selectRaw("
                COALESCE(SUM(CASE WHEN py.status = 'dicairkan' THEN pyi.jumlah ELSE 0 END), 0)::bigint as total_penyaluran,
                COALESCE(SUM(pyi.jumlah), 0)::bigint as total_komitmen,
                COUNT(DISTINCT CASE WHEN py.status = 'dicairkan' THEN py.id END) as jumlah_transaksi,
                COUNT(DISTINCT CASE WHEN py.status = 'dicairkan' THEN py.mustahik_id END) as mustahik_terbantu,
                COALESCE(SUM(CASE WHEN py.status = 'dicairkan' AND py.sub_bidang = 'pendistribusian' THEN pyi.jumlah ELSE 0 END), 0)::bigint as total_pendistribusian,
                COALESCE(SUM(CASE WHEN py.status = 'dicairkan' AND py.sub_bidang = 'pendayagunaan' THEN pyi.jumlah ELSE 0 END), 0)::bigint as total_pendayagunaan
            ")
            ->first();

        $perBulan = DB::table('penyaluran as py')
            ->join('penyaluran_item as pyi', 'pyi.penyaluran_id', '=', 'py.id')
            ->where('py.status', 'dicairkan')
            ->whereBetween('py.tanggal', ["{$tahun}-01-01", "{$tahun}-12-31"])
            ->groupByRaw('EXTRACT(MONTH FROM py.tanggal)::int')
            ->selectRaw('
                EXTRACT(MONTH FROM py.tanggal)::int as bulan,
                COALESCE(SUM(pyi.jumlah), 0)::bigint as total,
                COUNT(DISTINCT py.id) as jumlah_transaksi
            ')
            ->get()
            ->keyBy('bulan');

        $trenBulanan = [];
        $perBulanRinci = [];
        foreach (LaporanKinerjaZisService::NAMA_BULAN as $angka => $label) {
            $baris = $perBulan->get($angka);
            $total = (int) ($baris->total ?? 0);
            $trenBulanan[] = [
                'label' => $label,
                'nilai' => $total,
            ];
            $perBulanRinci[$angka] = [
                'total' => $total,
                'transaksi' => (int) ($baris->jumlah_transaksi ?? 0),
            ];
        }

        $perProgram = DB::table('penyaluran_item as pyi')
            ->join('penyaluran as py', 'py.id', '=', 'pyi.penyaluran_id')
            ->join('program as pr', 'pr.id', '=', 'py.program_id')
            ->where('py.status', 'dicairkan')
            ->whereBetween('py.tanggal', [$tanggalAwal, $tanggalAkhir])
            ->groupBy('pr.nama')
            ->selectRaw('pr.nama as label, COALESCE(SUM(pyi.jumlah), 0)::bigint as nilai')
            ->orderByDesc('nilai')
            ->limit(10)
            ->get()
            ->map(fn ($r) => ['label' => $r->label, 'nilai' => (int) $r->nilai])
            ->all();

        $perAsnaf = DB::table('penyaluran_item as pyi')
            ->join('penyaluran as py', 'py.id', '=', 'pyi.penyaluran_id')
            ->leftJoin('asnaf as a', 'a.id', '=', 'pyi.asnaf_id')
            ->where('py.status', 'dicairkan')
            ->whereBetween('py.tanggal', [$tanggalAwal, $tanggalAkhir])
            ->groupBy(DB::raw("COALESCE(a.nama, 'Non-Zakat')"))
            ->selectRaw("COALESCE(a.nama, 'Non-Zakat') as label, COALESCE(SUM(pyi.jumlah), 0)::bigint as nilai")
            ->orderByDesc('nilai')
            ->get()
            ->map(fn ($r) => ['label' => $r->label, 'nilai' => (int) $r->nilai])
            ->all();

        $perKecamatan = DB::table('penyaluran_item as pyi')
            ->join('penyaluran as py', 'py.id', '=', 'pyi.penyaluran_id')
            ->leftJoin('mustahik as m', 'm.id', '=', 'py.mustahik_id')
            ->leftJoin('desa as d', 'd.id', '=', 'm.desa_id')
            ->leftJoin('kecamatan as k', function ($join): void {
                $join->on('k.id', '=', DB::raw('COALESCE(m.kecamatan_id, d.kecamatan_id)'));
            })
            ->where('py.status', 'dicairkan')
            ->whereBetween('py.tanggal', [$tanggalAwal, $tanggalAkhir])
            ->groupBy(DB::raw("COALESCE(k.nama, 'Belum Tercatat Wilayah')"))
            ->selectRaw("
                COALESCE(k.nama, 'Belum Tercatat Wilayah') as kecamatan,
                COUNT(DISTINCT py.id) as jumlah_transaksi,
                COUNT(DISTINCT py.mustahik_id) as mustahik_terbantu,
                COALESCE(SUM(pyi.jumlah), 0)::bigint as nilai
            ")
            ->orderByDesc('nilai')
            ->orderBy('kecamatan')
            ->get()
            ->map(fn ($r) => [
                'kecamatan' => $r->kecamatan,
                'jumlah_transaksi' => (int) $r->jumlah_transaksi,
                'mustahik_terbantu' => (int) $r->mustahik_terbantu,
                'nilai' => (int) $r->nilai,
            ])
            ->all();

        $permohonanAktif = Permohonan::query()
            ->whereBetween('tanggal', [$tanggalAwal, $tanggalAkhir])
            ->whereNotIn('status_kode', ['dicairkan', 'diterima_mustahik', 'ditolak'])
            ->count();
        $permohonanSelesai = Permohonan::query()
            ->whereBetween('tanggal', [$tanggalAwal, $tanggalAkhir])
            ->whereIn('status_kode', ['dicairkan', 'diterima_mustahik'])
            ->count();
        $permohonanDitolak = Permohonan::query()
            ->whereBetween('tanggal', [$tanggalAwal, $tanggalAkhir])
            ->where('status_kode', 'ditolak')
            ->count();

        $totalPenyaluran = (int) ($ringkasPenyaluran->total_penyaluran ?? 0);
        $rasioPenyaluran = HitungRkat::persen($totalPenyaluran, $totalPenerimaan);

        $formatPosRkat = fn (string $grup): array => collect($realisasi['baris'] ?? [])
            ->filter(fn (array $b) => $b['grup'] === $grup)
            ->map(fn (array $b) => [
                'id' => $b['id'],
                'kode' => $b['kode'],
                'nama' => $b['nama'],
                'tingkat' => $b['tingkat'],
                'induk_id' => $b['induk_id'],
                'target_rkat' => (int) ($b['target_rkat'] ?? 0),
                'realisasi' => (int) ($b['realisasi'] ?? 0),
                'selisih' => (int) ($b['selisih'] ?? 0),
                'persen' => $b['persen'] ?? null,
                'persen_label' => $b['persen_label'] ?? '-',
            ])
            ->values()
            ->all();

        $perPosL3 = $formatPosRkat('L3');
        $perPosL4 = $formatPosRkat('L4');

        return [
            'total_penyaluran' => $totalPenyaluran,
            'total_komitmen' => (int) ($ringkasPenyaluran->total_komitmen ?? 0),
            'jumlah_transaksi' => (int) ($ringkasPenyaluran->jumlah_transaksi ?? 0),
            'mustahik_terbantu' => (int) ($ringkasPenyaluran->mustahik_terbantu ?? 0),
            'total_mustahik_terverifikasi' => Mustahik::where('aktif', true)->where('status_verifikasi', 'terverifikasi')->count(),
            'total_pendistribusian' => (int) ($ringkasPenyaluran->total_pendistribusian ?? 0),
            'total_pendayagunaan' => (int) ($ringkasPenyaluran->total_pendayagunaan ?? 0),
            'permohonan_aktif' => $permohonanAktif,
            'permohonan_selesai' => $permohonanSelesai,
            'permohonan_ditolak' => $permohonanDitolak,
            'rasio_penyaluran' => $rasioPenyaluran,
            'rasio_penyaluran_label' => HitungRkat::tampil($rasioPenyaluran),
            'ringkasan_l3' => $realisasi['ringkasan_lampiran']['L3'] ?? ['target_rkat' => 0, 'realisasi' => 0, 'selisih' => 0, 'persen' => null, 'persen_label' => '-'],
            'ringkasan_l4' => $realisasi['ringkasan_lampiran']['L4'] ?? ['target_rkat' => 0, 'realisasi' => 0, 'selisih' => 0, 'persen' => null, 'persen_label' => '-'],
            'per_pos_l3' => $perPosL3,
            'per_pos_l4' => $perPosL4,
            'tren_bulanan' => $trenBulanan,
            'penyaluran_per_program' => $perProgram,
            'penyaluran_per_asnaf' => $perAsnaf,
            'penyaluran_per_kecamatan' => $perKecamatan,
            'per_bulan_rinci' => $perBulanRinci,
        ];
    }

    /**
     * @param  array<string, mixed>  $realisasi
     * @param  array<string, mixed>|null  $laporanFinal
     * @return array<string, mixed>
     */
    private function hitungKinerjaOperasional(
        int $tahun,
        string $tanggalAwal,
        string $tanggalAkhir,
        string $modeBulan,
        array $realisasi,
        int $totalPenerimaan,
        ?array $laporanFinal,
    ): array {
        $ringkasKas = DB::table('pengeluaran_kas')
            ->where('status', 'final')
            ->where('jenis', 'operasional')
            ->whereBetween('tanggal', [$tanggalAwal, $tanggalAkhir])
            ->selectRaw('COALESCE(SUM(jumlah), 0)::bigint as total, COUNT(*) as jumlah_transaksi')
            ->first();

        $realisasiKasOperasional = (int) ($ringkasKas->total ?? 0);
        $jumlahTransaksiOperasional = (int) ($ringkasKas->jumlah_transaksi ?? 0);

        $ringkasanL7 = $realisasi['ringkasan_lampiran']['L7'] ?? ['target_rkat' => 0, 'realisasi' => 0];
        $targetRkatL7 = (int) ($ringkasanL7['target_rkat'] ?? 0);
        $realisasiViewL7 = (int) ($ringkasanL7['realisasi'] ?? 0);

        $realisasiL7 = ($modeBulan !== 'bulanan' && $realisasiViewL7 > $realisasiKasOperasional)
            ? $realisasiViewL7
            : $realisasiKasOperasional;

        $persenSerapan = HitungRkat::persen($realisasiL7, $targetRkatL7);

        $hakAmilRow = DB::table('penerimaan_item as pi')
            ->join('penerimaan as p', 'p.id', '=', 'pi.penerimaan_id')
            ->join('sumber_dana as sd', 'sd.id', '=', 'pi.sumber_dana_id')
            ->join('jenis_dana as jd', 'jd.id', '=', 'sd.jenis_dana_id')
            ->leftJoin('saldo_dana_pengaturan as sdp', 'sdp.sumber_dana_id', '=', 'sd.id')
            ->where('p.status', 'final')
            ->whereBetween('p.tanggal', [$tanggalAwal, $tanggalAkhir])
            ->selectRaw("
                COALESCE(
                    ROUND(SUM(
                        pi.jumlah * COALESCE(
                            sdp.persen_amil_bp,
                            CASE
                                WHEN jd.kode = 'ZAKAT' THEN 1250
                                WHEN jd.kode IN ('INFAK', 'DSKL', 'CSR') THEN 2000
                                ELSE 0
                            END
                        )
                    ) / 10000.0),
                    0
                )::bigint as estimasi_hak_amil
            ")
            ->first();

        $estimasiHakAmil = (int) ($hakAmilRow->estimasi_hak_amil ?? 0);
        $rasioHakAmil = HitungRkat::persen($realisasiL7, $estimasiHakAmil);
        $rasioPenerimaan = HitungRkat::persen($realisasiL7, $totalPenerimaan);

        $kasPerPosBulanan = [];
        if ($modeBulan === 'bulanan') {
            $kasPerPosBulanan = DB::table('pengeluaran_kas')
                ->where('status', 'final')
                ->where('jenis', 'operasional')
                ->whereNotNull('pos_anggaran_id')
                ->whereBetween('tanggal', [$tanggalAwal, $tanggalAkhir])
                ->groupBy('pos_anggaran_id')
                ->selectRaw('pos_anggaran_id, COALESCE(SUM(jumlah), 0)::bigint as total')
                ->pluck('total', 'pos_anggaran_id')
                ->all();
        }

        $barisL7Semua = collect($realisasi['baris'] ?? [])
            ->filter(fn (array $b) => $b['grup'] === 'L7')
            ->values();

        if ($modeBulan === 'bulanan') {
            $posL7Models = PosAnggaran::where('lampiran', 'L7')->where('aktif', true)->get();
            $daunL7 = [];
            foreach ($posL7Models as $p) {
                $daunL7[$p->id] = (int) ($kasPerPosBulanan[$p->id] ?? 0);
            }
            $realisasiPosBulanan = HitungRkat::agregat($posL7Models, $daunL7);
        } else {
            $realisasiPosBulanan = null;
        }

        $perPosL7 = $barisL7Semua
            ->map(function (array $b) use ($realisasiPosBulanan): array {
                $target = (int) ($b['target_rkat'] ?? 0);
                $realisasiPos = $realisasiPosBulanan !== null
                    ? (int) ($realisasiPosBulanan[$b['id']] ?? 0)
                    : (int) ($b['realisasi'] ?? 0);
                $persen = HitungRkat::persen($realisasiPos, $target);

                return [
                    'id' => $b['id'],
                    'kode' => $b['kode'],
                    'nama' => $b['nama'],
                    'tingkat' => $b['tingkat'],
                    'induk_id' => $b['induk_id'],
                    'target_rkat' => $target,
                    'realisasi' => $realisasiPos,
                    'selisih' => $target - $realisasiPos,
                    'persen_label' => HitungRkat::tampil($persen),
                ];
            })
            ->filter(fn (array $b) => $b['target_rkat'] > 0 || $b['realisasi'] > 0)
            ->values()
            ->all();

        $perBulanKas = DB::table('pengeluaran_kas')
            ->where('status', 'final')
            ->where('jenis', 'operasional')
            ->whereBetween('tanggal', ["{$tahun}-01-01", "{$tahun}-12-31"])
            ->groupByRaw('EXTRACT(MONTH FROM tanggal)::int')
            ->selectRaw('
                EXTRACT(MONTH FROM tanggal)::int as bulan,
                COALESCE(SUM(jumlah), 0)::bigint as total
            ')
            ->pluck('total', 'bulan');

        $trenBulanan = [];
        foreach (LaporanKinerjaZisService::NAMA_BULAN as $angka => $label) {
            $trenBulanan[] = [
                'label' => $label,
                'nilai' => (int) ($perBulanKas[$angka] ?? 0),
            ];
        }

        $pengeluaranPosisiKeuangan = null;
        if ($laporanFinal !== null) {
            $itemsOperasional = [];
            $totalOperasionalPosisi = 0;
            foreach ($laporanFinal['pengeluaran_items'] as $item) {
                $uraianLower = mb_strtolower((string) ($item['uraian'] ?? ''), 'UTF-8');
                $adalahPenyaluranProgram = in_array($uraianLower, ['pendistribusian', 'pendayagunaan'], true);
                if (! $adalahPenyaluranProgram) {
                    $itemsOperasional[] = [
                        'id' => $item['id'],
                        'urutan' => $item['urutan'],
                        'uraian' => $item['uraian'],
                        'nominal' => (int) $item['nominal'],
                    ];
                    $totalOperasionalPosisi += (int) $item['nominal'];
                }
            }

            $pengeluaranPosisiKeuangan = [
                'periode_label' => $laporanFinal['periode_label'],
                'tanggal_cutoff' => $laporanFinal['tanggal_cutoff'],
                'items' => $itemsOperasional,
                'total_operasional_posisi' => $totalOperasionalPosisi,
                'total_pengeluaran_posisi' => (int) $laporanFinal['jumlah_pengeluaran'],
            ];
        }

        $ringkasanL6 = $realisasi['ringkasan_lampiran']['L6'] ?? ['target_rkat' => 0, 'realisasi' => 0, 'persen' => null, 'persen_label' => '-'];
        $targetRkatL6 = (int) ($ringkasanL6['target_rkat'] ?? 0);
        $realisasiL6 = (int) ($ringkasanL6['realisasi'] ?? 0);
        $persenSerapanL6 = HitungRkat::persen($realisasiL6, $targetRkatL6);

        $perPosL6 = collect($realisasi['baris'] ?? [])
            ->filter(fn (array $b) => $b['grup'] === 'L6')
            ->map(function (array $b): array {
                $target = (int) ($b['target_rkat'] ?? 0);
                $realisasiPos = (int) ($b['realisasi'] ?? 0);
                $persen = HitungRkat::persen($realisasiPos, $target);

                return [
                    'id' => $b['id'],
                    'kode' => $b['kode'],
                    'nama' => $b['nama'],
                    'tingkat' => $b['tingkat'],
                    'induk_id' => $b['induk_id'],
                    'target_rkat' => $target,
                    'realisasi' => $realisasiPos,
                    'selisih' => $target - $realisasiPos,
                    'persen_label' => HitungRkat::tampil($persen),
                ];
            })
            ->filter(fn (array $b) => $b['target_rkat'] > 0 || $b['realisasi'] > 0 || $b['induk_id'] === null)
            ->values()
            ->all();

        $penerimaanAmilEfektif = $realisasiL6 > 0 ? $realisasiL6 : $estimasiHakAmil;
        $surplusDefisitAmil = $penerimaanAmilEfektif - $realisasiL7;

        return [
            'target_rkat_l6' => $targetRkatL6,
            'realisasi_l6' => $realisasiL6,
            'persen_serapan_l6' => $persenSerapanL6,
            'persen_serapan_l6_label' => HitungRkat::tampil($persenSerapanL6),
            'per_pos_l6' => $perPosL6,
            'surplus_defisit_amil' => $surplusDefisitAmil,
            'target_rkat_l7' => $targetRkatL7,
            'realisasi_l7' => $realisasiL7,
            'realisasi_kas_operasional' => $realisasiKasOperasional,
            'jumlah_transaksi_operasional' => $jumlahTransaksiOperasional,
            'persen_serapan_l7' => $persenSerapan,
            'persen_serapan_l7_label' => HitungRkat::tampil($persenSerapan),
            'estimasi_hak_amil' => $estimasiHakAmil,
            'rasio_terhadap_hak_amil' => $rasioHakAmil,
            'rasio_terhadap_hak_amil_label' => HitungRkat::tampil($rasioHakAmil),
            'rasio_terhadap_penerimaan' => $rasioPenerimaan,
            'rasio_terhadap_penerimaan_label' => HitungRkat::tampil($rasioPenerimaan),
            'per_pos_l7' => $perPosL7,
            'tren_bulanan' => $trenBulanan,
            'pengeluaran_posisi_keuangan' => $pengeluaranPosisiKeuangan,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function hitungKinerjaUpz(
        string $tanggalAwal,
        string $tanggalAkhir,
        int $totalPenerimaan,
    ): array {
        $totalUpzAktif = (int) DB::table('upz')
            ->whereNull('deleted_at')
            ->where('aktif', true)
            ->count();

        $ringkasUpz = DB::table('penerimaan as p')
            ->join('penerimaan_item as pi', 'pi.penerimaan_id', '=', 'p.id')
            ->where('p.status', 'final')
            ->whereNotNull('p.upz_id')
            ->whereBetween('p.tanggal', [$tanggalAwal, $tanggalAkhir])
            ->selectRaw('
                COUNT(DISTINCT p.upz_id) as upz_menyetor,
                COUNT(DISTINCT p.id) as jumlah_transaksi_upz,
                COALESCE(SUM(pi.jumlah), 0)::bigint as total_setoran_upz
            ')
            ->first();

        $upzMenyetor = (int) ($ringkasUpz->upz_menyetor ?? 0);
        $totalSetoranUpz = (int) ($ringkasUpz->total_setoran_upz ?? 0);
        $jumlahTransaksiUpz = (int) ($ringkasUpz->jumlah_transaksi_upz ?? 0);
        $persenPartisipasi = HitungRkat::persen($upzMenyetor, $totalUpzAktif);
        $porsiPengumpulan = HitungRkat::persen($totalSetoranUpz, $totalPenerimaan);

        $upzAktifPerJenis = DB::table('upz')
            ->whereNull('deleted_at')
            ->where('aktif', true)
            ->groupBy('jenis_upz_id')
            ->selectRaw('jenis_upz_id, COUNT(*) as total_aktif')
            ->pluck('total_aktif', 'jenis_upz_id');

        $setoranPerJenis = DB::table('penerimaan_item as pi')
            ->join('penerimaan as p', 'p.id', '=', 'pi.penerimaan_id')
            ->join('upz as u', 'u.id', '=', 'p.upz_id')
            ->where('p.status', 'final')
            ->whereBetween('p.tanggal', [$tanggalAwal, $tanggalAkhir])
            ->groupBy('u.jenis_upz_id')
            ->selectRaw('
                u.jenis_upz_id,
                COUNT(DISTINCT p.upz_id) as upz_menyetor,
                COUNT(DISTINCT p.id) as jumlah_transaksi,
                COALESCE(SUM(pi.jumlah), 0)::bigint as total_setoran
            ')
            ->get()
            ->keyBy('jenis_upz_id');

        $perJenisUpz = DB::table('jenis_upz')
            ->whereNull('deleted_at')
            ->where('aktif', true)
            ->orderBy('nama')
            ->get(['id', 'kode', 'nama'])
            ->map(function ($j) use ($upzAktifPerJenis, $setoranPerJenis, $totalSetoranUpz): array {
                $stat = $setoranPerJenis->get($j->id);
                $nominal = (int) ($stat->total_setoran ?? 0);
                $porsi = HitungRkat::persen($nominal, $totalSetoranUpz);

                return [
                    'kode' => $j->kode,
                    'nama' => $j->nama,
                    'total_upz_aktif' => (int) ($upzAktifPerJenis[$j->id] ?? 0),
                    'upz_menyetor' => (int) ($stat->upz_menyetor ?? 0),
                    'jumlah_transaksi' => (int) ($stat->jumlah_transaksi ?? 0),
                    'total_setoran' => $nominal,
                    'porsi_label' => HitungRkat::tampil($porsi),
                ];
            })
            ->sortBy([
                ['total_setoran', 'desc'],
                ['nama', 'asc'],
            ])
            ->values()
            ->all();

        $upzAktifPerKecamatan = DB::table('upz as u')
            ->leftJoin('desa as d', 'd.id', '=', 'u.desa_id')
            ->leftJoin('kecamatan as k', 'k.id', '=', 'd.kecamatan_id')
            ->whereNull('u.deleted_at')
            ->where('u.aktif', true)
            ->groupBy(DB::raw("COALESCE(k.nama, 'Belum Tercatat Wilayah')"))
            ->selectRaw("COALESCE(k.nama, 'Belum Tercatat Wilayah') as kecamatan, COUNT(*) as total_aktif")
            ->pluck('total_aktif', 'kecamatan');

        $setoranUpzPerKecamatan = DB::table('penerimaan_item as pi')
            ->join('penerimaan as p', 'p.id', '=', 'pi.penerimaan_id')
            ->join('upz as u', 'u.id', '=', 'p.upz_id')
            ->leftJoin('desa as d', 'd.id', '=', 'u.desa_id')
            ->leftJoin('kecamatan as k', 'k.id', '=', 'd.kecamatan_id')
            ->where('p.status', 'final')
            ->whereBetween('p.tanggal', [$tanggalAwal, $tanggalAkhir])
            ->groupBy(DB::raw("COALESCE(k.nama, 'Belum Tercatat Wilayah')"))
            ->selectRaw("
                COALESCE(k.nama, 'Belum Tercatat Wilayah') as kecamatan,
                COUNT(DISTINCT p.upz_id) as upz_menyetor,
                COUNT(DISTINCT p.id) as jumlah_transaksi,
                COALESCE(SUM(pi.jumlah), 0)::bigint as total_setoran
            ")
            ->get()
            ->keyBy('kecamatan');

        $semuaKecamatanUpz = $upzAktifPerKecamatan->keys()
            ->merge($setoranUpzPerKecamatan->keys())
            ->unique()
            ->values();

        $perKecamatan = $semuaKecamatanUpz
            ->map(function (string $kecamatan) use ($upzAktifPerKecamatan, $setoranUpzPerKecamatan): array {
                $stat = $setoranUpzPerKecamatan->get($kecamatan);

                return [
                    'kecamatan' => $kecamatan,
                    'total_upz_aktif' => (int) ($upzAktifPerKecamatan[$kecamatan] ?? 0),
                    'upz_menyetor' => (int) ($stat->upz_menyetor ?? 0),
                    'jumlah_transaksi' => (int) ($stat->jumlah_transaksi ?? 0),
                    'total_setoran' => (int) ($stat->total_setoran ?? 0),
                ];
            })
            ->sortBy([
                ['total_setoran', 'desc'],
                ['kecamatan', 'asc'],
            ])
            ->values()
            ->all();

        return [
            'ringkasan' => [
                'total_upz_aktif' => $totalUpzAktif,
                'upz_menyetor' => $upzMenyetor,
                'upz_belum_menyetor' => max(0, $totalUpzAktif - $upzMenyetor),
                'persen_partisipasi_label' => HitungRkat::tampil($persenPartisipasi),
                'total_setoran_upz' => $totalSetoranUpz,
                'jumlah_transaksi_upz' => $jumlahTransaksiUpz,
                'porsi_terhadap_pengumpulan_label' => HitungRkat::tampil($porsiPengumpulan),
            ],
            'per_jenis_upz' => $perJenisUpz,
            'per_kecamatan' => $perKecamatan,
        ];
    }

    /**
     * @param  array<int, array{total: int, transaksi: int}>  $terima
     * @param  array<int, array{total: int, transaksi: int}>  $salur
     * @return list<array<string, mixed>>
     */
    private function susunRekapBulanan(array $terima, array $salur): array
    {
        $baris = [];
        foreach (LaporanKinerjaZisService::NAMA_BULAN_PANJANG as $bulan => $nama) {
            $penerimaan = (int) ($terima[$bulan]['total'] ?? 0);
            $penyaluran = (int) ($salur[$bulan]['total'] ?? 0);

            $baris[] = [
                'bulan' => $bulan,
                'label' => $nama,
                'label_singkat' => LaporanKinerjaZisService::NAMA_BULAN[$bulan],
                'penerimaan' => $penerimaan,
                'penyaluran' => $penyaluran,
                'selisih' => $penerimaan - $penyaluran,
                'transaksi_terima' => (int) ($terima[$bulan]['transaksi'] ?? 0),
                'transaksi_salur' => (int) ($salur[$bulan]['transaksi'] ?? 0),
            ];
        }

        return $baris;
    }
}
