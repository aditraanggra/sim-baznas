<?php

namespace App\Services\Keuangan;

use App\Models\Coa;
use App\Models\DanaKelompok;
use App\Models\Jurnal;
use App\Models\LaporanKeuangan;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class LaporanPsak109Service
{
    public const KELOMPOK_6 = ['ZAKAT', 'INFAK', 'DSKL', 'CSR', 'AMIL', 'NONHALAL'];

    public const KELOMPOK_4 = ['ZAKAT', 'INFAK', 'AMIL', 'NONHALAL'];

    public const LABEL_KELOMPOK = [
        'ZAKAT' => 'Dana Zakat',
        'INFAK' => 'Dana Infak / Sedekah',
        'DSKL' => 'Dana Sosial Keagamaan Lainnya (DSKL)',
        'CSR' => 'Dana CSR',
        'AMIL' => 'Dana Amil',
        'NONHALAL' => 'Dana Nonhalal',
    ];

    public const LABEL_KELOMPOK_4 = [
        'ZAKAT' => 'Dana Zakat',
        'INFAK' => 'Dana Infak / Sedekah (termasuk DSKL & CSR)',
        'AMIL' => 'Dana Amil',
        'NONHALAL' => 'Dana Nonhalal',
    ];

    /**
     * Narasi default Catatan atas Laporan Keuangan (CaLK) sesuai PSAK 109 (409).
     *
     * @return array<string, string>
     */
    public static function narasiCalkDefault(): array
    {
        return [
            'gambaran_umum' => 'BAZNAS Kabupaten Cianjur mengelola dana Zakat, Infak/Sedekah, DSKL, CSR, serta Dana Amil sesuai Undang-Undang Nomor 23 Tahun 2011 tentang Pengelolaan Zakat dan standar akuntansi syariah PSAK 109 (PSAK 409).',
            'dasar_penyusunan' => 'Laporan keuangan disusun berdasarkan basis akrual untuk akun posisi keuangan dan perubahan dana serta basis kas untuk laporan arus kas, dengan satuan mata uang Rupiah penuh (tanpa desimal).',
            'kebijakan_akuntansi' => 'Pengakuan penerimaan dana diakui saat kas/bank diterima dan kwitansi difinalkan. Bagian Amil dipindahkan dari dana zakat, infak/sedekah, DSKL, dan CSR ke Dana Amil sesuai tarif RKAT yang berlaku. Aset tetap dan aset kelolaan dicatat sebesar harga perolehan dan disusutkan menggunakan metode garis lurus mulai bulan berikutnya.',
            'pengungkapan_nonhalal' => 'Dana nonhalal (antara lain bunga atau jasa giro rekening non-syariah apabila ada) dipisahkan dari kelompok dana halal lainnya, tidak diambil bagian amil (0%), dan disalurkan hanya untuk kepentingan sosial non-ibadah atau darurat. Apabila saldo bernilai Rp 0, berarti seluruh penempatan dana berada pada rekening syariah.',
            'catatan_tambahan' => 'Seluruh transaksi pasca tanggal cutover akuntansi bersumber dari jurnal yang telah diperiksa (Maker-Checker) dan berstatus posted.',
        ];
    }

    public function labelPeriode(int $tahun, string $jenisPeriode, int $bulanAwal, int $bulanAkhir): string
    {
        if ($jenisPeriode === LaporanKeuangan::JENIS_TAHUNAN || ($bulanAwal === 1 && $bulanAkhir === 12)) {
            return "Tahun Buku {$tahun}";
        }

        if ($bulanAwal === $bulanAkhir) {
            return Carbon::create($tahun, $bulanAwal, 1)->locale('id')->translatedFormat('F Y');
        }

        $awal = Carbon::create($tahun, $bulanAwal, 1)->locale('id')->translatedFormat('F');
        $akhir = Carbon::create($tahun, $bulanAkhir, 1)->locale('id')->translatedFormat('F Y');

        return "{$awal} s.d. {$akhir}";
    }

    /**
     * Menghitung seluruh 5 komponen PSAK 109/409 hanya dari jurnal berstatus posted.
     *
     * @param  array<string, string>|null  $narasiCalk
     * @return array<string, mixed>
     */
    public function hitung(
        int $tahun,
        int $bulanAwal,
        int $bulanAkhir,
        string $modeKelompok = LaporanKeuangan::MODE_LENGKAP_6,
        ?array $narasiCalk = null,
    ): array {
        $modeKelompok = $modeKelompok === LaporanKeuangan::MODE_RINGKAS_PSAK_4
            ? LaporanKeuangan::MODE_RINGKAS_PSAK_4
            : LaporanKeuangan::MODE_LENGKAP_6;

        $tanggalAwal = Carbon::create($tahun, $bulanAwal, 1)->startOfMonth()->toDateString();
        $tanggalAkhir = Carbon::create($tahun, $bulanAkhir, 1)->endOfMonth()->toDateString();

        $tahunPembanding = $tahun - 1;
        $tanggalAwalPembanding = Carbon::create($tahunPembanding, $bulanAwal, 1)->startOfMonth()->toDateString();
        $tanggalAkhirPembanding = Carbon::create($tahunPembanding, $bulanAkhir, 1)->endOfMonth()->toDateString();

        $kelompokKodeById = DanaKelompok::query()->pluck('kode', 'id')->map(fn ($k) => strtoupper((string) $k))->all();
        $coaList = Coa::query()->orderBy('urutan')->orderBy('kode')->get()->keyBy('id');

        $ringkasanBerjalan = $this->agregatHinggaTanggal($tanggalAwal, $tanggalAkhir, $coaList, $kelompokKodeById);
        $ringkasanPembanding = $this->agregatHinggaTanggal($tanggalAwalPembanding, $tanggalAkhirPembanding, $coaList, $kelompokKodeById);

        $perubahanDana = $this->susunPerubahanDana($ringkasanBerjalan, $ringkasanPembanding, $modeKelompok, $coaList);
        $posisiKeuangan = $this->susunPosisiKeuangan($ringkasanBerjalan, $ringkasanPembanding, $perubahanDana, $modeKelompok, $coaList);
        $asetKelolaan = $this->susunPerubahanAsetKelolaan($ringkasanBerjalan, $coaList);
        $arusKas = $this->susunArusKas($tanggalAwal, $tanggalAkhir, $coaList);
        $calk = $this->susunCalk($ringkasanBerjalan, $ringkasanPembanding, $narasiCalk, $coaList);

        $kelompokKeys = $modeKelompok === LaporanKeuangan::MODE_RINGKAS_PSAK_4 ? self::KELOMPOK_4 : self::KELOMPOK_6;
        $selisihVal2 = [];
        $lulusVal2 = true;
        foreach ($kelompokKeys as $kode) {
            $pdSaldo = (int) ($perubahanDana['kolom'][$kode]['saldo_akhir'] ?? 0);
            $neracaSaldo = (int) ($posisiKeuangan['saldo_dana_per_kelompok'][$kode] ?? 0);
            $diff = $pdSaldo - $neracaSaldo;
            $selisihVal2[$kode] = $diff;
            if ($diff !== 0) {
                $lulusVal2 = false;
            }
        }

        $selisihVal1 = $posisiKeuangan['total_aset'] - $posisiKeuangan['total_liabilitas_dan_saldo_dana'];
        $selisihVal3 = $arusKas['kas_akhir'] - $posisiKeuangan['total_kas_dan_setara_kas'];

        return [
            'meta' => [
                'tahun' => $tahun,
                'bulan_awal' => $bulanAwal,
                'bulan_akhir' => $bulanAkhir,
                'tanggal_awal' => $tanggalAwal,
                'tanggal_akhir' => $tanggalAkhir,
                'tahun_pembanding' => $tahunPembanding,
                'tanggal_awal_pembanding' => $tanggalAwalPembanding,
                'tanggal_akhir_pembanding' => $tanggalAkhirPembanding,
                'mode_kelompok' => $modeKelompok,
                'jumlah_jurnal_posted' => $ringkasanBerjalan['jumlah_jurnal_posted'],
            ],
            'posisi_keuangan' => $posisiKeuangan,
            'perubahan_dana' => $perubahanDana,
            'aset_kelolaan' => $asetKelolaan,
            'arus_kas' => $arusKas,
            'calk' => $calk,
            'validasi' => [
                [
                    'id' => 'KEU-VAL-1',
                    'judul' => 'Keseimbangan Neraca (Total Aset = Liabilitas + Saldo Dana)',
                    'nilai_kiri' => $posisiKeuangan['total_aset'],
                    'nilai_kanan' => $posisiKeuangan['total_liabilitas_dan_saldo_dana'],
                    'selisih' => $selisihVal1,
                    'lulus' => $selisihVal1 === 0,
                ],
                [
                    'id' => 'KEU-VAL-2',
                    'judul' => 'Konsistensi Saldo Dana Akhir vs Posisi Keuangan per Kelompok',
                    'nilai_kiri' => $perubahanDana['total']['saldo_akhir'],
                    'nilai_kanan' => $posisiKeuangan['total_saldo_dana'],
                    'selisih' => $perubahanDana['total']['saldo_akhir'] - $posisiKeuangan['total_saldo_dana'],
                    'rincian_kelompok' => $selisihVal2,
                    'lulus' => $lulusVal2 && ($perubahanDana['total']['saldo_akhir'] === $posisiKeuangan['total_saldo_dana']),
                ],
                [
                    'id' => 'KEU-VAL-3',
                    'judul' => 'Rekonsiliasi Kas Akhir Arus Kas vs Kas & Bank Posisi Keuangan',
                    'nilai_kiri' => $arusKas['kas_akhir'],
                    'nilai_kanan' => $posisiKeuangan['total_kas_dan_setara_kas'],
                    'selisih' => $selisihVal3,
                    'lulus' => $selisihVal3 === 0,
                ],
            ],
        ];
    }

    /**
     * @param  Collection<int, Coa>  $coaList
     * @param  array<int, string>  $kelompokKodeById
     * @return array<string, mixed>
     */
    private function agregatHinggaTanggal(
        string $tanggalAwal,
        string $tanggalAkhir,
        Collection $coaList,
        array $kelompokKodeById,
    ): array {
        $baris = DB::table('jurnal_detail as jd')
            ->join('jurnal as j', 'j.id', '=', 'jd.jurnal_id')
            ->where('j.status', Jurnal::STATUS_POSTED)
            ->whereDate('j.tanggal', '<=', $tanggalAkhir)
            ->select([
                'j.tanggal',
                'j.sumber',
                'jd.coa_id',
                'jd.dana_kelompok_id',
                'jd.debit',
                'jd.kredit',
            ])
            ->get();

        $jumlahJurnal = (int) DB::table('jurnal')
            ->where('status', Jurnal::STATUS_POSTED)
            ->whereDate('tanggal', '>=', $tanggalAwal)
            ->whereDate('tanggal', '<=', $tanggalAkhir)
            ->count();

        $netAkunSdAkhir = [];
        $netAkunSebelumAwal = [];
        $mutasiAkunPeriode = [];
        $saldoAwalDanaKelompok = array_fill_keys(self::KELOMPOK_6, 0);
        $penerimaanKelompok = array_fill_keys(self::KELOMPOK_6, 0);
        $bagianAmilMasukKelompok = array_fill_keys(self::KELOMPOK_6, 0);
        $penyaluranKelompok = array_fill_keys(self::KELOMPOK_6, 0);
        $bagianAmilKeluarKelompok = array_fill_keys(self::KELOMPOK_6, 0);
        $perAkunKelompokPeriode = [];

        foreach ($baris as $row) {
            $coaId = (int) $row->coa_id;
            /** @var Coa|null $coa */
            $coa = $coaList->get($coaId);
            if (! $coa) {
                continue;
            }

            $debit = (int) $row->debit;
            $kredit = (int) $row->kredit;
            $tanggal = substr((string) $row->tanggal, 0, 10);
            $dalamPeriode = $tanggal >= $tanggalAwal;

            $netDk = $debit - $kredit;
            $netKd = $kredit - $debit;
            $saldoNormalNet = $coa->posisi_normal === 'debit' ? $netDk : $netKd;

            $netAkunSdAkhir[$coaId] = ($netAkunSdAkhir[$coaId] ?? 0) + $saldoNormalNet;

            if (! $dalamPeriode) {
                $netAkunSebelumAwal[$coaId] = ($netAkunSebelumAwal[$coaId] ?? 0) + $saldoNormalNet;
            } else {
                $mutasiAkunPeriode[$coaId]['debit'] = ($mutasiAkunPeriode[$coaId]['debit'] ?? 0) + $debit;
                $mutasiAkunPeriode[$coaId]['kredit'] = ($mutasiAkunPeriode[$coaId]['kredit'] ?? 0) + $kredit;
                $mutasiAkunPeriode[$coaId]['net'] = ($mutasiAkunPeriode[$coaId]['net'] ?? 0) + $saldoNormalNet;
            }

            $kodeKelompok = $this->selesaikanKodeKelompok($row->dana_kelompok_id, $coa, $kelompokKodeById);

            if ($coa->tipe === 'saldo_dana') {
                $saldoAwalDanaKelompok[$kodeKelompok] += $netKd;
            } elseif ($coa->tipe === 'penerimaan') {
                if (! $dalamPeriode) {
                    $saldoAwalDanaKelompok[$kodeKelompok] += $netKd;
                } else {
                    if ($coa->sub_tipe === 'bagian_amil_masuk') {
                        $bagianAmilMasukKelompok[$kodeKelompok] += $netKd;
                    } else {
                        $penerimaanKelompok[$kodeKelompok] += $netKd;
                    }
                    $perAkunKelompokPeriode[$coaId][$kodeKelompok] = ($perAkunKelompokPeriode[$coaId][$kodeKelompok] ?? 0) + $netKd;
                }
            } elseif ($coa->tipe === 'penyaluran_beban') {
                if (! $dalamPeriode) {
                    $saldoAwalDanaKelompok[$kodeKelompok] -= $netDk;
                } else {
                    if ($coa->sub_tipe === 'bagian_amil') {
                        $bagianAmilKeluarKelompok[$kodeKelompok] += $netDk;
                    } else {
                        $penyaluranKelompok[$kodeKelompok] += $netDk;
                    }
                    $perAkunKelompokPeriode[$coaId][$kodeKelompok] = ($perAkunKelompokPeriode[$coaId][$kodeKelompok] ?? 0) + $netDk;
                }
            }
        }

        return [
            'jumlah_jurnal_posted' => $jumlahJurnal,
            'net_akun_sd_akhir' => $netAkunSdAkhir,
            'net_akun_sebelum_awal' => $netAkunSebelumAwal,
            'mutasi_akun_periode' => $mutasiAkunPeriode,
            'saldo_awal_dana' => $saldoAwalDanaKelompok,
            'penerimaan' => $penerimaanKelompok,
            'bagian_amil_masuk' => $bagianAmilMasukKelompok,
            'penyaluran' => $penyaluranKelompok,
            'bagian_amil_keluar' => $bagianAmilKeluarKelompok,
            'per_akun_kelompok_periode' => $perAkunKelompokPeriode,
        ];
    }

    /**
     * @param  array<string, mixed>  $berjalan
     * @param  array<string, mixed>  $pembanding
     * @param  Collection<int, Coa>  $coaList
     * @return array<string, mixed>
     */
    private function susunPerubahanDana(
        array $berjalan,
        array $pembanding,
        string $modeKelompok,
        Collection $coaList,
    ): array {
        $kolom6 = [];
        foreach (self::KELOMPOK_6 as $kode) {
            $saldoAwal = (int) ($berjalan['saldo_awal_dana'][$kode] ?? 0);
            $penerimaan = (int) ($berjalan['penerimaan'][$kode] ?? 0);
            $bagianAmilMasuk = (int) ($berjalan['bagian_amil_masuk'][$kode] ?? 0);
            $bagianAmilKeluar = (int) ($berjalan['bagian_amil_keluar'][$kode] ?? 0);
            $penyaluran = (int) ($berjalan['penyaluran'][$kode] ?? 0);

            $surplusDefisit = ($penerimaan + $bagianAmilMasuk) - ($penyaluran + $bagianAmilKeluar);
            $saldoAkhir = $saldoAwal + $surplusDefisit;

            $saldoAwalLalu = (int) ($pembanding['saldo_awal_dana'][$kode] ?? 0);
            $surplusLalu = ((int) ($pembanding['penerimaan'][$kode] ?? 0) + (int) ($pembanding['bagian_amil_masuk'][$kode] ?? 0))
                - ((int) ($pembanding['penyaluran'][$kode] ?? 0) + (int) ($pembanding['bagian_amil_keluar'][$kode] ?? 0));

            $kolom6[$kode] = [
                'kode' => $kode,
                'nama' => self::LABEL_KELOMPOK[$kode],
                'saldo_awal' => $saldoAwal,
                'penerimaan' => $penerimaan,
                'bagian_amil_masuk' => $bagianAmilMasuk,
                'bagian_amil_keluar' => $bagianAmilKeluar,
                'penyaluran_beban' => $penyaluran,
                'surplus_defisit' => $surplusDefisit,
                'saldo_akhir' => $saldoAkhir,
                'saldo_akhir_pembanding' => $saldoAwalLalu + $surplusLalu,
            ];
        }

        $kolomAktif = $modeKelompok === LaporanKeuangan::MODE_RINGKAS_PSAK_4
            ? $this->ringkasKe4Kelompok($kolom6)
            : $kolom6;

        $total = [
            'saldo_awal' => 0,
            'penerimaan' => 0,
            'bagian_amil_masuk' => 0,
            'bagian_amil_keluar' => 0,
            'penyaluran_beban' => 0,
            'surplus_defisit' => 0,
            'saldo_akhir' => 0,
            'saldo_akhir_pembanding' => 0,
        ];
        foreach ($kolomAktif as $kol) {
            foreach (array_keys($total) as $k) {
                $total[$k] += (int) $kol[$k];
            }
        }

        $rincianAkun = ['penerimaan' => [], 'penyaluran_beban' => []];
        $kelompokKeys = array_keys($kolomAktif);

        foreach ($coaList as $coa) {
            if (! $coa->bisa_diposting || ! in_array($coa->tipe, ['penerimaan', 'penyaluran_beban'], true)) {
                continue;
            }

            $perKelompok6 = $berjalan['per_akun_kelompok_periode'][$coa->id] ?? [];
            $nilaiPerKolom = array_fill_keys($kelompokKeys, 0);
            $jumlahBaris = 0;

            foreach ($perKelompok6 as $kode6 => $nilai) {
                $targetKode = $modeKelompok === LaporanKeuangan::MODE_RINGKAS_PSAK_4
                    && in_array($kode6, ['INFAK', 'DSKL', 'CSR'], true)
                        ? 'INFAK'
                        : $kode6;
                if (isset($nilaiPerKolom[$targetKode])) {
                    $nilaiPerKolom[$targetKode] += (int) $nilai;
                }
                $jumlahBaris += (int) $nilai;
            }

            if ($jumlahBaris === 0) {
                continue;
            }

            $bucket = $coa->tipe === 'penerimaan' ? 'penerimaan' : 'penyaluran_beban';
            $rincianAkun[$bucket][] = [
                'coa_id' => $coa->id,
                'kode' => $coa->kode,
                'nama' => $coa->nama,
                'sub_tipe' => $coa->sub_tipe,
                'per_kelompok' => $nilaiPerKolom,
                'total' => $jumlahBaris,
            ];
        }

        return [
            'mode_kelompok' => $modeKelompok,
            'kolom' => $kolomAktif,
            'kolom_6_lengkap' => $kolom6,
            'total' => $total,
            'rincian_akun' => $rincianAkun,
        ];
    }

    /**
     * @param  array<string, array<string, mixed>>  $kolom6
     * @return array<string, array<string, mixed>>
     */
    private function ringkasKe4Kelompok(array $kolom6): array
    {
        $gabungInfak = ['INFAK', 'DSKL', 'CSR'];
        $hasil = [];

        foreach (self::KELOMPOK_4 as $kode) {
            $sumberList = $kode === 'INFAK' ? $gabungInfak : [$kode];
            $item = [
                'kode' => $kode,
                'nama' => self::LABEL_KELOMPOK_4[$kode],
                'saldo_awal' => 0,
                'penerimaan' => 0,
                'bagian_amil_masuk' => 0,
                'bagian_amil_keluar' => 0,
                'penyaluran_beban' => 0,
                'surplus_defisit' => 0,
                'saldo_akhir' => 0,
                'saldo_akhir_pembanding' => 0,
            ];

            foreach ($sumberList as $sumberKode) {
                $src = $kolom6[$sumberKode] ?? null;
                if (! $src) {
                    continue;
                }
                foreach (['saldo_awal', 'penerimaan', 'bagian_amil_masuk', 'bagian_amil_keluar', 'penyaluran_beban', 'surplus_defisit', 'saldo_akhir', 'saldo_akhir_pembanding'] as $field) {
                    $item[$field] += (int) $src[$field];
                }
            }

            $hasil[$kode] = $item;
        }

        return $hasil;
    }

    /**
     * @param  array<string, mixed>  $berjalan
     * @param  array<string, mixed>  $pembanding
     * @param  array<string, mixed>  $perubahanDana
     * @param  Collection<int, Coa>  $coaList
     * @return array<string, mixed>
     */
    private function susunPosisiKeuangan(
        array $berjalan,
        array $pembanding,
        array $perubahanDana,
        string $modeKelompok,
        Collection $coaList,
    ): array {
        $asetLancarKas = [];
        $asetLancarPiutang = [];
        $asetTetapBruto = [];
        $asetTetapAkumulasi = [];
        $liabilitas = [];

        $totalKas = 0;
        $totalKasPembanding = 0;
        $totalPiutang = 0;
        $totalPiutangPembanding = 0;
        $totalTetapBruto = 0;
        $totalTetapBrutoPembanding = 0;
        $totalAkumulasi = 0;
        $totalAkumulasiPembanding = 0;
        $totalLiabilitas = 0;
        $totalLiabilitasPembanding = 0;

        foreach ($coaList as $coa) {
            if (! $coa->bisa_diposting) {
                continue;
            }

            $nilai = (int) ($berjalan['net_akun_sd_akhir'][$coa->id] ?? 0);
            $nilaiLalu = (int) ($pembanding['net_akun_sd_akhir'][$coa->id] ?? 0);

            if ($coa->tipe === 'aset') {
                $baris = [
                    'coa_id' => $coa->id,
                    'kode' => $coa->kode,
                    'nama' => $coa->nama,
                    'berjalan' => $nilai,
                    'pembanding' => $nilaiLalu,
                ];

                if ($coa->klasifikasi_arus_kas === 'kas_setara_kas' || in_array($coa->sub_tipe, ['kas', 'bank', 'kas_bank'], true)) {
                    if ($nilai !== 0 || $nilaiLalu !== 0) {
                        $asetLancarKas[] = $baris;
                    }
                    $totalKas += $nilai;
                    $totalKasPembanding += $nilaiLalu;
                } elseif ($coa->sub_tipe === 'akumulasi_penyusutan' || $coa->posisi_normal === 'kredit') {
                    // Akumulasi penyusutan bersaldo normal kredit -> mengurangi nilai aset neto
                    if ($nilai !== 0 || $nilaiLalu !== 0) {
                        $asetTetapAkumulasi[] = $baris;
                    }
                    $totalAkumulasi += $nilai;
                    $totalAkumulasiPembanding += $nilaiLalu;
                } elseif ($coa->sub_tipe === 'aset_tetap_kelolaan') {
                    if ($nilai !== 0 || $nilaiLalu !== 0) {
                        $asetTetapBruto[] = $baris;
                    }
                    $totalTetapBruto += $nilai;
                    $totalTetapBrutoPembanding += $nilaiLalu;
                } else {
                    if ($nilai !== 0 || $nilaiLalu !== 0) {
                        $asetLancarPiutang[] = $baris;
                    }
                    $totalPiutang += $nilai;
                    $totalPiutangPembanding += $nilaiLalu;
                }
            } elseif ($coa->tipe === 'liabilitas') {
                if ($nilai !== 0 || $nilaiLalu !== 0) {
                    $liabilitas[] = [
                        'coa_id' => $coa->id,
                        'kode' => $coa->kode,
                        'nama' => $coa->nama,
                        'berjalan' => $nilai,
                        'pembanding' => $nilaiLalu,
                    ];
                }
                $totalLiabilitas += $nilai;
                $totalLiabilitasPembanding += $nilaiLalu;
            }
        }

        $totalAsetLancar = $totalKas + $totalPiutang;
        $totalAsetLancarPembanding = $totalKasPembanding + $totalPiutangPembanding;
        $totalAsetTetapNeto = $totalTetapBruto - $totalAkumulasi;
        $totalAsetTetapNetoPembanding = $totalTetapBrutoPembanding - $totalAkumulasiPembanding;
        $totalAset = $totalAsetLancar + $totalAsetTetapNeto;
        $totalAsetPembanding = $totalAsetLancarPembanding + $totalAsetTetapNetoPembanding;

        $saldoDanaBaris = [];
        $saldoDanaPerKelompok = [];
        $totalSaldoDana = 0;
        $totalSaldoDanaPembanding = 0;

        foreach ($perubahanDana['kolom'] as $kode => $kol) {
            $saldo = (int) $kol['saldo_akhir'];
            $saldoLalu = (int) $kol['saldo_akhir_pembanding'];
            $saldoDanaBaris[] = [
                'kode' => $kode,
                'nama' => $kol['nama'],
                'berjalan' => $saldo,
                'pembanding' => $saldoLalu,
            ];
            $saldoDanaPerKelompok[$kode] = $saldo;
            $totalSaldoDana += $saldo;
            $totalSaldoDanaPembanding += $saldoLalu;
        }

        return [
            'mode_kelompok' => $modeKelompok,
            'aset_lancar' => [
                'kas_setara_kas' => $asetLancarKas,
                'piutang_dan_uang_muka' => $asetLancarPiutang,
                'total_kas_dan_setara_kas' => $totalKas,
                'total_piutang' => $totalPiutang,
                'total' => $totalAsetLancar,
                'total_pembanding' => $totalAsetLancarPembanding,
            ],
            'aset_tidak_lancar' => [
                'aset_tetap_bruto' => $asetTetapBruto,
                'akumulasi_penyusutan' => $asetTetapAkumulasi,
                'total_bruto' => $totalTetapBruto,
                'total_akumulasi' => $totalAkumulasi,
                'total_neto' => $totalAsetTetapNeto,
                'total_neto_pembanding' => $totalAsetTetapNetoPembanding,
            ],
            'total_kas_dan_setara_kas' => $totalKas,
            'total_aset' => $totalAset,
            'total_aset_pembanding' => $totalAsetPembanding,
            'liabilitas' => [
                'baris' => $liabilitas,
                'total' => $totalLiabilitas,
                'total_pembanding' => $totalLiabilitasPembanding,
            ],
            'saldo_dana' => [
                'baris' => $saldoDanaBaris,
                'total' => $totalSaldoDana,
                'total_pembanding' => $totalSaldoDanaPembanding,
            ],
            'saldo_dana_per_kelompok' => $saldoDanaPerKelompok,
            'total_saldo_dana' => $totalSaldoDana,
            'total_liabilitas_dan_saldo_dana' => $totalLiabilitas + $totalSaldoDana,
            'total_liabilitas_dan_saldo_dana_pembanding' => $totalLiabilitasPembanding + $totalSaldoDanaPembanding,
        ];
    }

    /**
     * @param  array<string, mixed>  $berjalan
     * @param  Collection<int, Coa>  $coaList
     * @return array<string, mixed>
     */
    private function susunPerubahanAsetKelolaan(array $berjalan, Collection $coaList): array
    {
        $akumulasiBySuffix = [];
        foreach ($coaList as $coa) {
            if ($coa->bisa_diposting && $coa->sub_tipe === 'akumulasi_penyusutan') {
                $bagian = explode('.', $coa->kode);
                $akumulasiBySuffix[$bagian[1] ?? $coa->kode] = $coa;
            }
        }

        $baris = [];
        $total = [
            'perolehan_awal' => 0,
            'penambahan' => 0,
            'pengurangan' => 0,
            'perolehan_akhir' => 0,
            'akumulasi_awal' => 0,
            'penyusutan_periode' => 0,
            'akumulasi_akhir' => 0,
            'nilai_buku_akhir' => 0,
        ];

        foreach ($coaList as $coa) {
            if (! $coa->bisa_diposting || $coa->sub_tipe !== 'aset_tetap_kelolaan') {
                continue;
            }

            $bagian = explode('.', $coa->kode);
            $suffix = $bagian[1] ?? null;
            /** @var Coa|null $coaAkum */
            $coaAkum = $suffix ? ($akumulasiBySuffix[$suffix] ?? null) : null;

            $perolehanAwal = (int) ($berjalan['net_akun_sebelum_awal'][$coa->id] ?? 0);
            $penambahan = (int) ($berjalan['mutasi_akun_periode'][$coa->id]['debit'] ?? 0);
            $pengurangan = (int) ($berjalan['mutasi_akun_periode'][$coa->id]['kredit'] ?? 0);
            $perolehanAkhir = $perolehanAwal + $penambahan - $pengurangan;

            $akumAwal = $coaAkum ? (int) ($berjalan['net_akun_sebelum_awal'][$coaAkum->id] ?? 0) : 0;
            $penyusutanPeriode = $coaAkum ? (int) ($berjalan['mutasi_akun_periode'][$coaAkum->id]['net'] ?? 0) : 0;
            $akumAkhir = $akumAwal + $penyusutanPeriode;
            $nilaiBuku = $perolehanAkhir - $akumAkhir;

            if ($perolehanAwal === 0 && $penambahan === 0 && $pengurangan === 0 && $akumAkhir === 0) {
                continue;
            }

            $baris[] = [
                'kode' => $coa->kode,
                'nama' => $coa->nama,
                'perolehan_awal' => $perolehanAwal,
                'penambahan' => $penambahan,
                'pengurangan' => $pengurangan,
                'perolehan_akhir' => $perolehanAkhir,
                'akumulasi_awal' => $akumAwal,
                'penyusutan_periode' => $penyusutanPeriode,
                'akumulasi_akhir' => $akumAkhir,
                'nilai_buku_akhir' => $nilaiBuku,
            ];

            $total['perolehan_awal'] += $perolehanAwal;
            $total['penambahan'] += $penambahan;
            $total['pengurangan'] += $pengurangan;
            $total['perolehan_akhir'] += $perolehanAkhir;
            $total['akumulasi_awal'] += $akumAwal;
            $total['penyusutan_periode'] += $penyusutanPeriode;
            $total['akumulasi_akhir'] += $akumAkhir;
            $total['nilai_buku_akhir'] += $nilaiBuku;
        }

        return [
            'baris' => $baris,
            'total' => $total,
        ];
    }

    /**
     * Laporan Arus Kas Metode Langsung hanya dari jurnal berstatus posted.
     * Menjamin rekonsiliasi Kas Awal + Perubahan Bersih === Total Kas & Bank di Posisi Keuangan (KEU-VAL-3).
     *
     * @param  Collection<int, Coa>  $coaList
     * @return array<string, mixed>
     */
    private function susunArusKas(string $tanggalAwal, string $tanggalAkhir, Collection $coaList): array
    {
        $kasCoaIds = $coaList
            ->filter(fn (Coa $c) => $c->bisa_diposting && ($c->klasifikasi_arus_kas === 'kas_setara_kas' || in_array($c->sub_tipe, ['kas', 'bank', 'kas_bank'], true)))
            ->pluck('id')
            ->flip()
            ->all();

        $sebelumPeriode = DB::table('jurnal_detail as jd')
            ->join('jurnal as j', 'j.id', '=', 'jd.jurnal_id')
            ->where('j.status', Jurnal::STATUS_POSTED)
            ->whereIn('jd.coa_id', array_keys($kasCoaIds))
            ->whereDate('j.tanggal', '<', $tanggalAwal)
            ->selectRaw('COALESCE(SUM(jd.debit - jd.kredit), 0)::bigint AS net')
            ->value('net');

        $saldoAwalDalamPeriode = DB::table('jurnal_detail as jd')
            ->join('jurnal as j', 'j.id', '=', 'jd.jurnal_id')
            ->where('j.status', Jurnal::STATUS_POSTED)
            ->where('j.sumber', Jurnal::SUMBER_SALDO_AWAL)
            ->whereIn('jd.coa_id', array_keys($kasCoaIds))
            ->whereDate('j.tanggal', '>=', $tanggalAwal)
            ->whereDate('j.tanggal', '<=', $tanggalAkhir)
            ->selectRaw('COALESCE(SUM(jd.debit - jd.kredit), 0)::bigint AS net')
            ->value('net');

        $kasAwal = (int) $sebelumPeriode + (int) $saldoAwalDalamPeriode;

        $detailPeriode = DB::table('jurnal_detail as jd')
            ->join('jurnal as j', 'j.id', '=', 'jd.jurnal_id')
            ->where('j.status', Jurnal::STATUS_POSTED)
            ->where('j.sumber', '!=', Jurnal::SUMBER_SALDO_AWAL)
            ->whereDate('j.tanggal', '>=', $tanggalAwal)
            ->whereDate('j.tanggal', '<=', $tanggalAkhir)
            ->orderBy('j.id')
            ->orderBy('jd.urutan')
            ->select(['jd.jurnal_id', 'jd.coa_id', 'jd.debit', 'jd.kredit'])
            ->get()
            ->groupBy('jurnal_id');

        $posOperasi = [];
        $posInvestasi = [];
        $posPendanaan = [];

        foreach ($detailPeriode as $barisJurnal) {
            $deltaKas = 0;
            $nonKasBaris = [];

            foreach ($barisJurnal as $row) {
                $coaId = (int) $row->coa_id;
                $debit = (int) $row->debit;
                $kredit = (int) $row->kredit;

                if (isset($kasCoaIds[$coaId])) {
                    $deltaKas += ($debit - $kredit);
                } else {
                    $nonKasBaris[] = [
                        'coa_id' => $coaId,
                        'efek_kas' => $kredit - $debit,
                    ];
                }
            }

            // Abaikan jurnal non-kas (seperti penyusutan) maupun transfer kas-bank internal murni (delta kas = 0)
            if ($deltaKas === 0 || $nonKasBaris === []) {
                continue;
            }

            foreach ($nonKasBaris as $item) {
                if ($item['efek_kas'] === 0) {
                    continue;
                }
                /** @var Coa|null $coa */
                $coa = $coaList->get($item['coa_id']);
                if (! $coa) {
                    continue;
                }

                $klasifikasi = $coa->klasifikasi_arus_kas;
                if ($klasifikasi === 'investasi') {
                    $posInvestasi[$coa->id] = [
                        'kode' => $coa->kode,
                        'nama' => $coa->nama,
                        'jumlah' => ($posInvestasi[$coa->id]['jumlah'] ?? 0) + $item['efek_kas'],
                    ];
                } elseif ($klasifikasi === 'pendanaan') {
                    $posPendanaan[$coa->id] = [
                        'kode' => $coa->kode,
                        'nama' => $coa->nama,
                        'jumlah' => ($posPendanaan[$coa->id]['jumlah'] ?? 0) + $item['efek_kas'],
                    ];
                } else {
                    $posOperasi[$coa->id] = [
                        'kode' => $coa->kode,
                        'nama' => $coa->nama,
                        'jumlah' => ($posOperasi[$coa->id]['jumlah'] ?? 0) + $item['efek_kas'],
                    ];
                }
            }
        }

        $barisOperasi = array_values(array_filter($posOperasi, fn ($r) => $r['jumlah'] !== 0));
        $barisInvestasi = array_values(array_filter($posInvestasi, fn ($r) => $r['jumlah'] !== 0));
        $barisPendanaan = array_values(array_filter($posPendanaan, fn ($r) => $r['jumlah'] !== 0));

        usort($barisOperasi, fn ($a, $b) => strcmp($a['kode'], $b['kode']));
        usort($barisInvestasi, fn ($a, $b) => strcmp($a['kode'], $b['kode']));
        usort($barisPendanaan, fn ($a, $b) => strcmp($a['kode'], $b['kode']));

        $arusOperasi = (int) array_sum(array_column($barisOperasi, 'jumlah'));
        $arusInvestasi = (int) array_sum(array_column($barisInvestasi, 'jumlah'));
        $arusPendanaan = (int) array_sum(array_column($barisPendanaan, 'jumlah'));
        $kenaikanKas = $arusOperasi + $arusInvestasi + $arusPendanaan;

        return [
            'kas_awal' => $kasAwal,
            'aktivitas_operasi' => [
                'baris' => $barisOperasi,
                'total' => $arusOperasi,
            ],
            'aktivitas_investasi' => [
                'baris' => $barisInvestasi,
                'total' => $arusInvestasi,
            ],
            'aktivitas_pendanaan' => [
                'baris' => $barisPendanaan,
                'total' => $arusPendanaan,
            ],
            'kenaikan_penurunan_kas' => $kenaikanKas,
            'kas_akhir' => $kasAwal + $kenaikanKas,
        ];
    }

    /**
     * @param  array<string, mixed>  $berjalan
     * @param  array<string, mixed>  $pembanding
     * @param  array<string, string>|null  $narasiCustom
     * @param  Collection<int, Coa>  $coaList
     * @return array<string, mixed>
     */
    private function susunCalk(
        array $berjalan,
        array $pembanding,
        ?array $narasiCustom,
        Collection $coaList,
    ): array {
        $narasi = array_merge(self::narasiCalkDefault(), array_filter($narasiCustom ?? [], fn ($v) => is_string($v) && trim($v) !== ''));

        $rincianAkun = [];
        foreach ($coaList as $coa) {
            if (! $coa->bisa_diposting) {
                continue;
            }

            $berjalanVal = in_array($coa->tipe, ['penerimaan', 'penyaluran_beban'], true)
                ? (int) ($berjalan['mutasi_akun_periode'][$coa->id]['net'] ?? 0)
                : (int) ($berjalan['net_akun_sd_akhir'][$coa->id] ?? 0);

            $pembandingVal = in_array($coa->tipe, ['penerimaan', 'penyaluran_beban'], true)
                ? (int) ($pembanding['mutasi_akun_periode'][$coa->id]['net'] ?? 0)
                : (int) ($pembanding['net_akun_sd_akhir'][$coa->id] ?? 0);

            if ($berjalanVal === 0 && $pembandingVal === 0) {
                continue;
            }

            $rincianAkun[] = [
                'kode' => $coa->kode,
                'nama' => $coa->nama,
                'tipe' => $coa->tipe,
                'berjalan' => $berjalanVal,
                'pembanding' => $pembandingVal,
                'selisih' => $berjalanVal - $pembandingVal,
            ];
        }

        return [
            'narasi' => $narasi,
            'rincian_akun' => $rincianAkun,
        ];
    }

    /**
     * @param  array<int, string>  $kelompokKodeById
     */
    private function selesaikanKodeKelompok(?int $danaKelompokId, Coa $coa, array $kelompokKodeById): string
    {
        $kode = null;
        if ($danaKelompokId !== null && isset($kelompokKodeById[$danaKelompokId])) {
            $kode = $kelompokKodeById[$danaKelompokId];
        } elseif ($coa->dana_kelompok_id !== null && isset($kelompokKodeById[$coa->dana_kelompok_id])) {
            $kode = $kelompokKodeById[$coa->dana_kelompok_id];
        }

        if ($kode !== null && in_array($kode, self::KELOMPOK_6, true)) {
            return $kode;
        }

        return 'AMIL';
    }
}
