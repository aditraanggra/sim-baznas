<?php

namespace App\Services\Keuangan;

use App\Models\CashOpname;
use App\Models\Coa;
use App\Models\DanaKelompok;
use App\Models\Jurnal;
use App\Models\JurnalDetail;
use App\Models\KategoriAset;
use App\Models\KeuanganPengaturan;
use App\Models\Penerimaan;
use App\Models\PengeluaranKas;
use App\Models\Penyaluran;
use App\Models\PeriodeAkuntansi;
use App\Models\SaldoDanaPengaturan;
use App\Services\FiturService;
use App\Services\PenomoranService;
use Carbon\Carbon;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class GeneratorJurnalService
{
    public function __construct(private readonly PenomoranService $penomoran) {}

    public function cutoverAktifUntuk(CarbonInterface|string $tanggal): bool
    {
        $pengaturan = KeuanganPengaturan::aktif();
        if (! $pengaturan || ! $pengaturan->tanggal_cutover) {
            return false;
        }

        $tgl = $tanggal instanceof CarbonInterface
            ? $tanggal->toDateString()
            : Carbon::parse($tanggal)->toDateString();

        return $tgl >= $pengaturan->tanggal_cutover->toDateString();
    }

    public function pastikanPeriodeTerbukaUntukTanggal(CarbonInterface|string $tanggal): PeriodeAkuntansi
    {
        $dt = $tanggal instanceof CarbonInterface ? Carbon::instance($tanggal) : Carbon::parse($tanggal);

        $periode = PeriodeAkuntansi::firstOrCreate(
            ['tahun' => $dt->year, 'bulan' => $dt->month],
            [
                'status' => PeriodeAkuntansi::STATUS_TERBUKA,
                'created_by' => Auth::id(),
            ],
        );

        if ($periode->status === PeriodeAkuntansi::STATUS_TUTUP) {
            throw ValidationException::withMessages([
                'tanggal' => "Periode akuntansi {$dt->locale('id')->translatedFormat('F Y')} sudah berstatus tutup dan menolak pencatatan jurnal.",
            ]);
        }

        return $periode;
    }

    public function buatUntukPenerimaan(Penerimaan $penerimaan, bool $abaikanCekCutover = false): ?Jurnal
    {
        if (! FiturService::akuntansiAktif()) {
            return null;
        }

        if ($penerimaan->status !== 'final') {
            return null;
        }

        if (! $abaikanCekCutover && ! $this->cutoverAktifUntuk($penerimaan->tanggal)) {
            return null;
        }

        $sudahAda = Jurnal::query()
            ->where('sumber', Jurnal::SUMBER_OTOMATIS)
            ->where('ref_tabel', 'penerimaan')
            ->where('ref_id', $penerimaan->id)
            ->where('status', '!=', Jurnal::STATUS_BATAL)
            ->first();

        if ($sudahAda) {
            return null;
        }

        $penerimaan->loadMissing(['rekening', 'items.sumberDana.danaKelompok', 'muzakki']);
        $pengaturan = KeuanganPengaturan::aktif();
        $coaKasTunaiId = $pengaturan?->coa_kas_tunai_id ?? $this->cariCoaKode('1101.01');
        $coaKasId = $penerimaan->rekening?->coa_id ?? $coaKasTunaiId;
        $kelompokAmilId = DanaKelompok::where('kode', 'AMIL')->value('id');

        if (! $coaKasId) {
            return null;
        }

        $baris = [];
        $urutan = 1;
        $totalDebit = 0;
        $totalKredit = 0;

        foreach ($penerimaan->items as $item) {
            $sd = $item->sumberDana;
            $jumlah = (int) $item->jumlah;
            if (! $sd || $jumlah <= 0) {
                continue;
            }

            $coaTerimaId = $sd->coa_penerimaan_id;
            if (! $coaTerimaId) {
                continue;
            }

            $kelompokId = $sd->dana_kelompok_id;
            $kodeKelompok = strtoupper((string) ($sd->danaKelompok?->kode ?? ''));

            // 1. Penerimaan bruto
            $baris[] = [
                'coa_id' => $coaKasId,
                'dana_kelompok_id' => $kelompokId,
                'uraian' => "Penerimaan {$sd->nama} ({$penerimaan->nomor})",
                'debit' => $jumlah,
                'kredit' => 0,
                'urutan' => $urutan++,
            ];
            $totalDebit += $jumlah;

            $baris[] = [
                'coa_id' => $coaTerimaId,
                'dana_kelompok_id' => $kelompokId,
                'uraian' => "Penerimaan {$sd->nama} - {$penerimaan->muzakki?->nama}",
                'debit' => 0,
                'kredit' => $jumlah,
                'urutan' => $urutan++,
            ];
            $totalKredit += $jumlah;

            // 2. Pengakuan otomatis Hak Amil (Nonhalal wajib 0%)
            if ($kodeKelompok !== 'NONHALAL') {
                $persenBp = (int) (SaldoDanaPengaturan::where('sumber_dana_id', $sd->id)->value('persen_amil_bp') ?? 0);
                if ($persenBp > 0) {
                    $hakAmil = (int) round(($jumlah * $persenBp) / 10000);
                    $coaBagianAmilAsal = $sd->coa_hak_amil_id;
                    $coaTerimaAmil = $this->coaPenerimaanAmilUntukKelompok($kodeKelompok, $pengaturan?->coa_hak_amil_terima_id);

                    if ($hakAmil > 0 && $coaBagianAmilAsal && $coaTerimaAmil) {
                        $baris[] = [
                            'coa_id' => $coaBagianAmilAsal,
                            'dana_kelompok_id' => $kelompokId,
                            'uraian' => "Bagian amil atas {$sd->nama}",
                            'debit' => $hakAmil,
                            'kredit' => 0,
                            'urutan' => $urutan++,
                        ];
                        $totalDebit += $hakAmil;

                        $baris[] = [
                            'coa_id' => $coaTerimaAmil,
                            'dana_kelompok_id' => $kelompokAmilId,
                            'uraian' => "Hak amil diterima dari {$sd->nama}",
                            'debit' => 0,
                            'kredit' => $hakAmil,
                            'urutan' => $urutan++,
                        ];
                        $totalKredit += $hakAmil;
                    }
                }
            }
        }

        if ($baris === [] || $totalDebit !== $totalKredit) {
            return null;
        }

        return $this->simpanDraftOtomatis(
            tanggal: $penerimaan->tanggal,
            refTabel: 'penerimaan',
            refId: $penerimaan->id,
            keterangan: "Jurnal otomatis penerimaan {$penerimaan->nomor} ({$penerimaan->muzakki?->nama})",
            baris: $baris,
            totalDebit: $totalDebit,
            totalKredit: $totalKredit,
            dibuatOleh: $penerimaan->petugas_id ?? $penerimaan->created_by ?? Auth::id(),
        );
    }

    public function buatUntukPenyaluran(Penyaluran $penyaluran, bool $abaikanCekCutover = false): ?Jurnal
    {
        if (! FiturService::akuntansiAktif()) {
            return null;
        }

        if ($penyaluran->status !== 'dicairkan') {
            return null;
        }

        if (! $abaikanCekCutover && ! $this->cutoverAktifUntuk($penyaluran->tanggal)) {
            return null;
        }

        $sudahAda = Jurnal::query()
            ->where('sumber', Jurnal::SUMBER_OTOMATIS)
            ->where('ref_tabel', 'penyaluran')
            ->where('ref_id', $penyaluran->id)
            ->where('status', '!=', Jurnal::STATUS_BATAL)
            ->first();

        if ($sudahAda) {
            return null;
        }

        $penyaluran->loadMissing(['rekening', 'mustahik', 'program', 'items.sumberDana.danaKelompok', 'items.asnaf']);
        $pengaturan = KeuanganPengaturan::aktif();
        $coaKasTunaiId = $pengaturan?->coa_kas_tunai_id ?? $this->cariCoaKode('1101.01');
        $coaKasId = $penyaluran->rekening?->coa_id ?? $coaKasTunaiId;

        $pengeluaranTerkait = $penyaluran->permohonan_id
            ? PengeluaranKas::query()
                ->where('permohonan_id', $penyaluran->permohonan_id)
                ->where('jenis', PengeluaranKas::JENIS_PENYALURAN_BANTUAN)
                ->where('status', PengeluaranKas::STATUS_FINAL)
                ->latest('id')
                ->first()
            : null;

        $coaKreditId = $pengeluaranTerkait
            ? ($pengeluaranTerkait->coa_lawan_id ?: $this->cariCoaKode('1102.03'))
            : $coaKasId;

        if (! $coaKreditId) {
            return null;
        }

        $baris = [];
        $urutan = 1;
        $total = 0;

        foreach ($penyaluran->items as $item) {
            $sd = $item->sumberDana;
            $jumlah = (int) $item->jumlah;
            if (! $sd || $jumlah <= 0) {
                continue;
            }

            $coaSalurId = $this->coaPenyaluranUntukItem($sd->coa_penyaluran_id, $sd->danaKelompok?->kode, $item->asnaf?->kode);
            if (! $coaSalurId) {
                continue;
            }

            $baris[] = [
                'coa_id' => $coaSalurId,
                'dana_kelompok_id' => $sd->dana_kelompok_id,
                'uraian' => "Penyaluran {$sd->nama}".($item->asnaf ? " ({$item->asnaf->nama})" : ''),
                'debit' => $jumlah,
                'kredit' => 0,
                'urutan' => $urutan++,
            ];

            $baris[] = [
                'coa_id' => $coaKreditId,
                'dana_kelompok_id' => $sd->dana_kelompok_id,
                'uraian' => $pengeluaranTerkait
                    ? "Pertanggungjawaban uang muka penyaluran {$penyaluran->nomor} ({$pengeluaranTerkait->nomor})"
                    : "Kas keluar penyaluran {$penyaluran->nomor}",
                'debit' => 0,
                'kredit' => $jumlah,
                'urutan' => $urutan++,
            ];

            $total += $jumlah;
        }

        if ($baris === [] || $total <= 0) {
            return null;
        }

        $keteranganJurnal = $pengeluaranTerkait
            ? "Jurnal pertanggungjawaban penyaluran {$penyaluran->nomor} ({$penyaluran->mustahik?->nama}) atas {$pengeluaranTerkait->nomor}"
            : "Jurnal otomatis penyaluran {$penyaluran->nomor} ({$penyaluran->mustahik?->nama})";

        return $this->simpanDraftOtomatis(
            tanggal: $penyaluran->tanggal,
            refTabel: 'penyaluran',
            refId: $penyaluran->id,
            keterangan: $keteranganJurnal,
            baris: $baris,
            totalDebit: $total,
            totalKredit: $total,
            dibuatOleh: $penyaluran->dicairkan_oleh ?? $penyaluran->petugas_id ?? $penyaluran->created_by ?? Auth::id(),
        );
    }

    public function buatUntukPengeluaranKas(PengeluaranKas $pengeluaran, bool $abaikanCekCutover = false): ?Jurnal
    {
        if (! FiturService::akuntansiAktif()) {
            return null;
        }

        if ($pengeluaran->status !== PengeluaranKas::STATUS_FINAL) {
            return null;
        }

        if (! $abaikanCekCutover && ! $this->cutoverAktifUntuk($pengeluaran->tanggal)) {
            return null;
        }

        $sudahAda = Jurnal::query()
            ->where('sumber', Jurnal::SUMBER_OTOMATIS)
            ->where('ref_tabel', 'pengeluaran_kas')
            ->where('ref_id', $pengeluaran->id)
            ->where('status', '!=', Jurnal::STATUS_BATAL)
            ->first();

        if ($sudahAda) {
            return null;
        }

        $jumlah = (int) $pengeluaran->jumlah;
        if ($jumlah <= 0) {
            return null;
        }

        $baris = [
            [
                'coa_id' => $pengeluaran->coa_lawan_id,
                'dana_kelompok_id' => $pengeluaran->dana_kelompok_id,
                'uraian' => $pengeluaran->uraian,
                'debit' => $jumlah,
                'kredit' => 0,
                'urutan' => 1,
            ],
            [
                'coa_id' => $pengeluaran->coa_kas_id,
                'dana_kelompok_id' => $pengeluaran->dana_kelompok_id,
                'uraian' => "Pembayaran ke {$pengeluaran->penerima} ({$pengeluaran->nomor})",
                'debit' => 0,
                'kredit' => $jumlah,
                'urutan' => 2,
            ],
        ];

        return $this->simpanDraftOtomatis(
            tanggal: $pengeluaran->tanggal,
            refTabel: 'pengeluaran_kas',
            refId: $pengeluaran->id,
            keterangan: "Jurnal otomatis pengeluaran kas {$pengeluaran->nomor}: {$pengeluaran->uraian}",
            baris: $baris,
            totalDebit: $jumlah,
            totalKredit: $jumlah,
            dibuatOleh: $pengeluaran->created_by ?? Auth::id(),
        );
    }

    public function buatUntukPenyusutanPeriode(PeriodeAkuntansi $periode, bool $abaikanCekCutover = false): ?Jurnal
    {
        if (! FiturService::akuntansiAktif() || ! FiturService::penyusutanAsetAktif()) {
            return null;
        }

        $tanggalAkhir = Carbon::create($periode->tahun, $periode->bulan, 1)->endOfMonth();

        if (! $abaikanCekCutover && ! $this->cutoverAktifUntuk($tanggalAkhir)) {
            return null;
        }

        $sudahAda = Jurnal::query()
            ->where('sumber', Jurnal::SUMBER_OTOMATIS)
            ->where('ref_tabel', 'periode_penyusutan')
            ->where('ref_id', $periode->id)
            ->where('status', '!=', Jurnal::STATUS_BATAL)
            ->first();

        if ($sudahAda) {
            return null;
        }

        $rekap = DB::table('penyusutan_aset as ps')
            ->join('aset as a', 'a.id', '=', 'ps.aset_id')
            ->where('ps.periode_id', $periode->id)
            ->groupBy('a.kategori_aset_id')
            ->selectRaw('a.kategori_aset_id, COALESCE(SUM(ps.jumlah_susut), 0)::bigint AS total_susut')
            ->get();

        if ($rekap->isEmpty()) {
            return null;
        }

        $kategoriMap = KategoriAset::whereIn('id', $rekap->pluck('kategori_aset_id'))->get()->keyBy('id');
        $kelompokAmilId = DanaKelompok::where('kode', 'AMIL')->value('id');

        $baris = [];
        $urutan = 1;
        $total = 0;

        foreach ($rekap as $row) {
            $jumlah = (int) $row->total_susut;
            /** @var KategoriAset|null $kat */
            $kat = $kategoriMap->get((int) $row->kategori_aset_id);
            if (! $kat || $jumlah <= 0 || ! $kat->coa_beban_penyusutan_id || ! $kat->coa_akumulasi_penyusutan_id) {
                continue;
            }

            $baris[] = [
                'coa_id' => $kat->coa_beban_penyusutan_id,
                'dana_kelompok_id' => $kelompokAmilId,
                'uraian' => "Beban penyusutan {$kat->nama} ({$periode->labelPeriode()})",
                'debit' => $jumlah,
                'kredit' => 0,
                'urutan' => $urutan++,
            ];

            $baris[] = [
                'coa_id' => $kat->coa_akumulasi_penyusutan_id,
                'dana_kelompok_id' => $kelompokAmilId,
                'uraian' => "Akumulasi penyusutan {$kat->nama}",
                'debit' => 0,
                'kredit' => $jumlah,
                'urutan' => $urutan++,
            ];

            $total += $jumlah;
        }

        if ($baris === [] || $total <= 0) {
            return null;
        }

        return $this->simpanDraftOtomatis(
            tanggal: $tanggalAkhir,
            refTabel: 'periode_penyusutan',
            refId: $periode->id,
            keterangan: "Jurnal penyusutan aset periode {$periode->labelPeriode()}",
            baris: $baris,
            totalDebit: $total,
            totalKredit: $total,
            dibuatOleh: Auth::id(),
        );
    }

    public function buatUntukSelisihCashOpname(CashOpname $opname): ?Jurnal
    {
        if (! FiturService::akuntansiAktif()) {
            return null;
        }

        if ($opname->status !== CashOpname::STATUS_FINAL || $opname->selisih === 0) {
            return null;
        }

        if ($opname->jurnal_penyesuaian_id !== null) {
            $jurnalTersambung = Jurnal::find($opname->jurnal_penyesuaian_id);
            if ($jurnalTersambung && $jurnalTersambung->status !== Jurnal::STATUS_BATAL) {
                return $jurnalTersambung;
            }
        }

        $pengaturan = KeuanganPengaturan::aktif();
        $kelompokAmilId = DanaKelompok::where('kode', 'AMIL')->value('id');
        $selisihAbs = abs((int) $opname->selisih);

        if ($opname->selisih > 0) {
            $coaSelisihLebih = $pengaturan?->coa_selisih_kas_lebih_id ?? $this->cariCoaKode('4501.09');
            if (! $coaSelisihLebih) {
                return null;
            }

            $baris = [
                [
                    'coa_id' => $opname->coa_kas_id,
                    'dana_kelompok_id' => $kelompokAmilId,
                    'uraian' => "Penyesuaian selisih lebih cash opname {$opname->nomor}",
                    'debit' => $selisihAbs,
                    'kredit' => 0,
                    'urutan' => 1,
                ],
                [
                    'coa_id' => $coaSelisihLebih,
                    'dana_kelompok_id' => $kelompokAmilId,
                    'uraian' => "Selisih lebih kas opname {$opname->nomor}",
                    'debit' => 0,
                    'kredit' => $selisihAbs,
                    'urutan' => 2,
                ],
            ];
        } else {
            $coaSelisihKurang = $pengaturan?->coa_selisih_kas_kurang_id ?? $this->cariCoaKode('5501.09');
            if (! $coaSelisihKurang) {
                return null;
            }

            $baris = [
                [
                    'coa_id' => $coaSelisihKurang,
                    'dana_kelompok_id' => $kelompokAmilId,
                    'uraian' => "Selisih kurang kas opname {$opname->nomor}",
                    'debit' => $selisihAbs,
                    'kredit' => 0,
                    'urutan' => 1,
                ],
                [
                    'coa_id' => $opname->coa_kas_id,
                    'dana_kelompok_id' => $kelompokAmilId,
                    'uraian' => "Penyesuaian selisih kurang cash opname {$opname->nomor}",
                    'debit' => 0,
                    'kredit' => $selisihAbs,
                    'urutan' => 2,
                ],
            ];
        }

        $jurnal = $this->simpanDraftOtomatis(
            tanggal: $opname->tanggal,
            refTabel: 'cash_opname',
            refId: $opname->id,
            keterangan: "Penyesuaian selisih cash opname {$opname->nomor}",
            baris: $baris,
            totalDebit: $selisihAbs,
            totalKredit: $selisihAbs,
            dibuatOleh: $opname->created_by ?? Auth::id(),
        );

        $opname->update(['jurnal_penyesuaian_id' => $jurnal->id]);

        return $jurnal;
    }

    public function tanganiPembatalanSumber(string $refTabel, int $refId, string $alasan): void
    {
        if (! FiturService::akuntansiAktif()) {
            return;
        }

        $jurnal = Jurnal::query()
            ->with('details')
            ->where('sumber', Jurnal::SUMBER_OTOMATIS)
            ->where('ref_tabel', $refTabel)
            ->where('ref_id', $refId)
            ->where('status', '!=', Jurnal::STATUS_BATAL)
            ->first();

        if (! $jurnal) {
            return;
        }

        if ($jurnal->status === Jurnal::STATUS_DRAFT) {
            $jurnal->update([
                'status' => Jurnal::STATUS_BATAL,
                'dibatalkan_oleh' => Auth::id(),
                'dibatalkan_at' => now(),
                'alasan_batal' => $alasan,
            ]);

            return;
        }

        if ($jurnal->status === Jurnal::STATUS_POSTED) {
            if (Jurnal::where('jurnal_asal_id', $jurnal->id)->where('status', '!=', Jurnal::STATUS_BATAL)->exists()) {
                return;
            }

            $tanggalBalik = $jurnal->periode?->status === PeriodeAkuntansi::STATUS_TERBUKA
                ? $jurnal->tanggal
                : now()->timezone('Asia/Jakarta')->toDateString();

            $periode = $this->pastikanPeriodeTerbukaUntukTanggal($tanggalBalik);
            $nomor = $this->penomoran->berikutnyaTersedia(
                'jurnal_balik',
                fn (string $k) => Jurnal::where('nomor', $k)->exists(),
                Carbon::parse($tanggalBalik),
            );

            $balik = Jurnal::create([
                'nomor' => $nomor,
                'tanggal' => $tanggalBalik,
                'periode_id' => $periode->id,
                'sumber' => Jurnal::SUMBER_JURNAL_BALIK,
                'ref_tabel' => $refTabel,
                'ref_id' => $refId,
                'jurnal_asal_id' => $jurnal->id,
                'keterangan' => "Jurnal balik otomatis atas pembatalan {$jurnal->nomor}: {$alasan}",
                'total_debit' => $jurnal->total_kredit,
                'total_kredit' => $jurnal->total_debit,
                'status' => Jurnal::STATUS_DRAFT,
                'dibuat_oleh' => Auth::id() ?? $jurnal->dibuat_oleh,
                'created_by' => Auth::id() ?? $jurnal->created_by,
            ]);

            $urutan = 1;
            foreach ($jurnal->details as $d) {
                JurnalDetail::create([
                    'jurnal_id' => $balik->id,
                    'coa_id' => $d->coa_id,
                    'dana_kelompok_id' => $d->dana_kelompok_id,
                    'uraian' => 'Balik: '.($d->uraian ?? $jurnal->nomor),
                    'debit' => $d->kredit,
                    'kredit' => $d->debit,
                    'urutan' => $urutan++,
                ]);
            }
        }
    }

    /**
     * @param  list<array<string, mixed>>  $baris
     */
    private function simpanDraftOtomatis(
        CarbonInterface|string $tanggal,
        string $refTabel,
        int $refId,
        string $keterangan,
        array $baris,
        int $totalDebit,
        int $totalKredit,
        ?int $dibuatOleh,
    ): Jurnal {
        return DB::transaction(function () use ($tanggal, $refTabel, $refId, $keterangan, $baris, $totalDebit, $totalKredit, $dibuatOleh): Jurnal {
            $periode = $this->pastikanPeriodeTerbukaUntukTanggal($tanggal);
            $tglCarbon = $tanggal instanceof CarbonInterface ? $tanggal : Carbon::parse($tanggal);

            $nomor = $this->penomoran->berikutnyaTersedia(
                'jurnal',
                fn (string $k) => Jurnal::where('nomor', $k)->exists(),
                $tglCarbon,
            );

            $jurnal = Jurnal::create([
                'nomor' => $nomor,
                'tanggal' => $tglCarbon->toDateString(),
                'periode_id' => $periode->id,
                'sumber' => Jurnal::SUMBER_OTOMATIS,
                'ref_tabel' => $refTabel,
                'ref_id' => $refId,
                'keterangan' => $keterangan,
                'total_debit' => $totalDebit,
                'total_kredit' => $totalKredit,
                'status' => Jurnal::STATUS_DRAFT,
                'dibuat_oleh' => $dibuatOleh,
                'created_by' => $dibuatOleh,
            ]);

            foreach ($baris as $b) {
                JurnalDetail::create([
                    'jurnal_id' => $jurnal->id,
                    ...$b,
                ]);
            }

            return $jurnal->fresh('details');
        });
    }

    private function coaPenerimaanAmilUntukKelompok(string $kodeKelompok, ?int $fallbackId): ?int
    {
        $kode = match ($kodeKelompok) {
            'ZAKAT' => '4501.01',
            'INFAK' => '4501.02',
            'DSKL' => '4501.03',
            'CSR' => '4501.04',
            default => null,
        };

        if ($kode) {
            $id = $this->cariCoaKode($kode);
            if ($id) {
                return $id;
            }
        }

        return $fallbackId ?? $this->cariCoaKode('4501.01');
    }

    private function coaPenyaluranUntukItem(?int $defaultCoaId, ?string $kodeKelompok, ?string $kodeAsnaf): ?int
    {
        if (strtoupper((string) $kodeKelompok) === 'ZAKAT' && $kodeAsnaf) {
            $kodeCoaAsnaf = match (strtoupper($kodeAsnaf)) {
                'FAKIR' => '5101.01',
                'MISKIN' => '5101.02',
                'AMIL' => '5101.03',
                'MUALAF' => '5101.04',
                'RIQOB' => '5101.05',
                'IBNU_SABIL' => '5101.06',
                'GHARIMIN' => '5101.07',
                'FISABILILLAH' => '5101.08',
                default => null,
            };

            if ($kodeCoaAsnaf) {
                $id = $this->cariCoaKode($kodeCoaAsnaf);
                if ($id) {
                    return $id;
                }
            }
        }

        return $defaultCoaId;
    }

    private function cariCoaKode(string $kode): ?int
    {
        $id = Coa::where('kode', $kode)->where('aktif', true)->value('id');

        return $id ? (int) $id : null;
    }
}
