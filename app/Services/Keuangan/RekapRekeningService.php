<?php

namespace App\Services\Keuangan;

use App\Models\BeritaAcaraPenerimaan;
use App\Models\RekeningBank;
use App\Models\RekeningTransaksi;
use App\Models\RekeningTransaksiBa;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class RekapRekeningService
{
    /**
     * Hitung ringkasan Saldo Awal, Rekening Masuk, Rekening Keluar, dan Saldo Akhir tiap Bank.
     *
     * @return array{
     *   tanggal_awal: string,
     *   tanggal_akhir: string,
     *   daftar_bank: list<array<string, mixed>>,
     *   grand_total: array{saldo_awal: int, total_masuk: int, total_keluar: int, saldo_akhir: int},
     *   jumlah_draft_menunggu: int,
     *   jumlah_perlu_penyesuaian_ba: int
     * }
     */
    public function ringkasanSaldoPerBank(string $tanggalAwal, string $tanggalAkhir, bool $hanyaAktif = true): array
    {
        $awal = Carbon::parse($tanggalAwal)->toDateString();
        $akhir = Carbon::parse($tanggalAkhir)->toDateString();

        $daftarRekening = RekeningBank::query()
            ->with(['jenisDana:id,nama', 'saldoAwalRecord'])
            ->when($hanyaAktif, fn ($q) => $q->where('aktif', true))
            ->orderBy('bank')
            ->orderBy('no_rekening')
            ->get();

        $rekeningIds = $daftarRekening->pluck('id')->all();

        $mutasiFinal = collect();
        $draftPerBank = collect();

        if ($rekeningIds !== []) {
            $mutasiFinal = RekeningTransaksi::query()
                ->select([
                    'rekening_bank_id',
                    'arah',
                    'tanggal',
                    DB::raw('SUM(nominal) as total_nominal'),
                ])
                ->whereIn('rekening_bank_id', $rekeningIds)
                ->where('status', RekeningTransaksi::STATUS_FINAL)
                ->whereDate('tanggal', '<=', $akhir)
                ->groupBy('rekening_bank_id', 'arah', 'tanggal')
                ->get()
                ->groupBy('rekening_bank_id');

            $draftPerBank = RekeningTransaksi::query()
                ->select(['rekening_bank_id', DB::raw('COUNT(*) as jumlah')])
                ->whereIn('rekening_bank_id', $rekeningIds)
                ->where('status', RekeningTransaksi::STATUS_DRAFT)
                ->groupBy('rekening_bank_id')
                ->pluck('jumlah', 'rekening_bank_id');
        }

        $daftarBank = [];
        $grandSaldoAwal = 0;
        $grandMasuk = 0;
        $grandKeluar = 0;
        $grandSaldoAkhir = 0;

        foreach ($daftarRekening as $rek) {
            $saldoRecord = $rek->saldoAwalRecord;
            $tanggalMulai = $saldoRecord?->tanggal_mulai?->toDateString();
            $saldoAwalCutoff = $saldoRecord ? (int) $saldoRecord->saldo_awal : 0;

            $barisMutasi = $mutasiFinal->get($rek->id, collect());
            $belumMulai = $tanggalMulai !== null && $akhir < $tanggalMulai;

            $saldoAwalPeriode = 0;
            $totalMasuk = 0;
            $totalKeluar = 0;

            if (! $belumMulai) {
                $masukSebelum = 0;
                $keluarSebelum = 0;

                foreach ($barisMutasi as $m) {
                    $tgl = Carbon::parse($m->tanggal)->toDateString();
                    $nominal = (int) $m->total_nominal;

                    if ($tanggalMulai !== null && $tgl < $tanggalMulai) {
                        continue;
                    }

                    if ($tgl < $awal) {
                        if ($m->arah === RekeningTransaksi::ARAH_MASUK) {
                            $masukSebelum += $nominal;
                        } else {
                            $keluarSebelum += $nominal;
                        }
                    } elseif ($tgl <= $akhir) {
                        if ($m->arah === RekeningTransaksi::ARAH_MASUK) {
                            $totalMasuk += $nominal;
                        } else {
                            $totalKeluar += $nominal;
                        }
                    }
                }

                $saldoAwalPeriode = $saldoAwalCutoff + $masukSebelum - $keluarSebelum;
            }

            $saldoAkhir = $saldoAwalPeriode + $totalMasuk - $totalKeluar;

            $grandSaldoAwal += $saldoAwalPeriode;
            $grandMasuk += $totalMasuk;
            $grandKeluar += $totalKeluar;
            $grandSaldoAkhir += $saldoAkhir;

            $daftarBank[] = [
                'rekening_bank_id' => $rek->id,
                'bank' => $rek->bank,
                'no_rekening' => $rek->no_rekening,
                'atas_nama' => $rek->atas_nama,
                'jenis_dana' => $rek->jenisDana?->nama,
                'aktif' => (bool) $rek->aktif,
                'sudah_atur_saldo_awal' => $saldoRecord !== null,
                'tanggal_mulai' => $tanggalMulai,
                'saldo_awal_cutoff' => $saldoAwalCutoff,
                'catatan_saldo_awal' => $saldoRecord?->catatan,
                'belum_mulai' => $belumMulai,
                'saldo_awal' => $saldoAwalPeriode,
                'total_masuk' => $totalMasuk,
                'total_keluar' => $totalKeluar,
                'saldo_akhir' => $saldoAkhir,
                'jumlah_draft' => (int) ($draftPerBank->get($rek->id) ?? 0),
            ];
        }

        $jumlahDraftMenunggu = (int) RekeningTransaksi::query()
            ->where('status', RekeningTransaksi::STATUS_DRAFT)
            ->count();

        $jumlahPerluPenyesuaianBa = (int) RekeningTransaksi::query()
            ->whereIn('status', [RekeningTransaksi::STATUS_DRAFT, RekeningTransaksi::STATUS_FINAL])
            ->where('perlu_penyesuaian_ba', true)
            ->count();

        return [
            'tanggal_awal' => $awal,
            'tanggal_akhir' => $akhir,
            'daftar_bank' => $daftarBank,
            'grand_total' => [
                'saldo_awal' => $grandSaldoAwal,
                'total_masuk' => $grandMasuk,
                'total_keluar' => $grandKeluar,
                'saldo_akhir' => $grandSaldoAkhir,
            ],
            'jumlah_draft_menunggu' => $jumlahDraftMenunggu,
            'jumlah_perlu_penyesuaian_ba' => $jumlahPerluPenyesuaianBa,
        ];
    }

    /**
     * Hitung saldo akhir tiap bank aktif sampai tanggal cut-off tertentu (untuk Posisi Keuangan).
     *
     * @return array{
     *   tanggal_cutoff: string,
     *   total_kas_bank: int,
     *   rincian_bank: list<array{rekening_bank_id: int, bank: string, no_rekening: string, atas_nama: string, jenis_dana: string|null, saldo_akhir: int, belum_mulai: bool}>
     * }
     */
    public function saldoSampaiTanggal(string $sampaiTanggal, bool $hanyaAktif = true): array
    {
        $cutoff = Carbon::parse($sampaiTanggal)->toDateString();

        $daftarRekening = RekeningBank::query()
            ->with(['jenisDana:id,nama', 'saldoAwalRecord'])
            ->when($hanyaAktif, fn ($q) => $q->where('aktif', true))
            ->orderBy('bank')
            ->orderBy('no_rekening')
            ->get();

        $rekeningIds = $daftarRekening->pluck('id')->all();

        $mutasi = $rekeningIds === []
            ? collect()
            : RekeningTransaksi::query()
                ->select([
                    'rekening_bank_id',
                    'arah',
                    'tanggal',
                    DB::raw('SUM(nominal) as total_nominal'),
                ])
                ->whereIn('rekening_bank_id', $rekeningIds)
                ->where('status', RekeningTransaksi::STATUS_FINAL)
                ->whereDate('tanggal', '<=', $cutoff)
                ->groupBy('rekening_bank_id', 'arah', 'tanggal')
                ->get()
                ->groupBy('rekening_bank_id');

        $rincian = [];
        $totalKasBank = 0;

        foreach ($daftarRekening as $rek) {
            $saldoRecord = $rek->saldoAwalRecord;
            $tanggalMulai = $saldoRecord?->tanggal_mulai?->toDateString();
            $saldoAwalCutoff = $saldoRecord ? (int) $saldoRecord->saldo_awal : 0;
            $belumMulai = $tanggalMulai !== null && $cutoff < $tanggalMulai;

            $saldoAkhir = 0;
            if (! $belumMulai) {
                $masuk = 0;
                $keluar = 0;
                foreach ($mutasi->get($rek->id, collect()) as $m) {
                    $tgl = Carbon::parse($m->tanggal)->toDateString();
                    if ($tanggalMulai !== null && $tgl < $tanggalMulai) {
                        continue;
                    }
                    if ($m->arah === RekeningTransaksi::ARAH_MASUK) {
                        $masuk += (int) $m->total_nominal;
                    } else {
                        $keluar += (int) $m->total_nominal;
                    }
                }
                $saldoAkhir = $saldoAwalCutoff + $masuk - $keluar;
            }

            $totalKasBank += $saldoAkhir;

            $rincian[] = [
                'rekening_bank_id' => $rek->id,
                'bank' => $rek->bank,
                'no_rekening' => $rek->no_rekening,
                'atas_nama' => $rek->atas_nama,
                'jenis_dana' => $rek->jenisDana?->nama,
                'saldo_akhir' => $saldoAkhir,
                'belum_mulai' => $belumMulai,
            ];
        }

        return [
            'tanggal_cutoff' => $cutoff,
            'total_kas_bank' => $totalKasBank,
            'rincian_bank' => $rincian,
        ];
    }

    /**
     * Susun Buku Mutasi lengkap untuk satu rekening bank dengan saldo berjalan.
     *
     * @return array{
     *   rekening: array<string, mixed>,
     *   tanggal_awal: string,
     *   tanggal_akhir: string,
     *   saldo_awal: int,
     *   total_masuk: int,
     *   total_keluar: int,
     *   saldo_akhir: int,
     *   mutasi: list<array<string, mixed>>
     * }
     */
    public function bukuMutasiBank(
        RekeningBank $rekening,
        string $tanggalAwal,
        string $tanggalAkhir,
        bool $sertakanDraft = false,
    ): array {
        $rekening->loadMissing(['jenisDana:id,nama', 'saldoAwalRecord']);
        $awal = Carbon::parse($tanggalAwal)->toDateString();
        $akhir = Carbon::parse($tanggalAkhir)->toDateString();

        $saldoRecord = $rekening->saldoAwalRecord;
        $tanggalMulai = $saldoRecord?->tanggal_mulai?->toDateString();
        $saldoAwalCutoff = $saldoRecord ? (int) $saldoRecord->saldo_awal : 0;
        $belumMulai = $tanggalMulai !== null && $akhir < $tanggalMulai;

        $saldoAwalPeriode = 0;
        if (! $belumMulai) {
            $querySebelum = RekeningTransaksi::query()
                ->where('rekening_bank_id', $rekening->id)
                ->where('status', RekeningTransaksi::STATUS_FINAL)
                ->whereDate('tanggal', '<', $awal);

            if ($tanggalMulai !== null) {
                $querySebelum->whereDate('tanggal', '>=', $tanggalMulai);
            }

            $sebelum = $querySebelum
                ->select(['arah', DB::raw('SUM(nominal) as total_nominal')])
                ->groupBy('arah')
                ->pluck('total_nominal', 'arah');

            $saldoAwalPeriode = $saldoAwalCutoff
                + (int) ($sebelum->get(RekeningTransaksi::ARAH_MASUK) ?? 0)
                - (int) ($sebelum->get(RekeningTransaksi::ARAH_KELUAR) ?? 0);
        }

        $statusDiambil = $sertakanDraft
            ? [RekeningTransaksi::STATUS_FINAL, RekeningTransaksi::STATUS_DRAFT]
            : [RekeningTransaksi::STATUS_FINAL];

        $transaksi = $belumMulai
            ? collect()
            : RekeningTransaksi::query()
                ->with([
                    'alokasiBa.beritaAcara:id,nomor,tanggal,status,total_rupiah',
                    'pasanganTransaksi.rekeningBank:id,bank,no_rekening',
                    'berkasBukti:id,uuid,nama_asli',
                    'pembuat:id,name',
                    'difinalkanOleh:id,name',
                    'dibatalkanOleh:id,name',
                ])
                ->where('rekening_bank_id', $rekening->id)
                ->whereIn('status', $statusDiambil)
                ->when($tanggalMulai !== null, fn ($q) => $q->whereDate('tanggal', '>=', max($awal, $tanggalMulai)))
                ->when($tanggalMulai === null, fn ($q) => $q->whereDate('tanggal', '>=', $awal))
                ->whereDate('tanggal', '<=', $akhir)
                ->orderBy('tanggal')
                ->orderBy('id')
                ->get();

        $saldoBerjalan = $saldoAwalPeriode;
        $totalMasuk = 0;
        $totalKeluar = 0;
        $daftarMutasi = [];

        foreach ($transaksi as $trx) {
            $masuk = $trx->arah === RekeningTransaksi::ARAH_MASUK ? (int) $trx->nominal : 0;
            $keluar = $trx->arah === RekeningTransaksi::ARAH_KELUAR ? (int) $trx->nominal : 0;

            $saldoRow = null;
            if ($trx->status === RekeningTransaksi::STATUS_FINAL) {
                $totalMasuk += $masuk;
                $totalKeluar += $keluar;
                $saldoBerjalan = $saldoBerjalan + $masuk - $keluar;
                $saldoRow = $saldoBerjalan;
            }

            $daftarMutasi[] = [
                'id' => $trx->id,
                'uuid' => $trx->uuid,
                'nomor' => $trx->nomor,
                'tanggal' => $trx->tanggal?->toDateString(),
                'tanggal_tampil' => $trx->tanggal?->format('d/m/Y'),
                'arah' => $trx->arah,
                'sumber_masuk' => $trx->sumber_masuk,
                'kategori' => $trx->kategori,
                'kategori_label' => $trx->labelKategori(),
                'nominal' => (int) $trx->nominal,
                'masuk' => $masuk,
                'keluar' => $keluar,
                'saldo_berjalan' => $saldoRow,
                'no_referensi' => $trx->no_referensi,
                'keterangan' => $trx->keterangan,
                'status' => $trx->status,
                'perlu_penyesuaian_ba' => (bool) $trx->perlu_penyesuaian_ba,
                'catatan_penyesuaian_ba' => $trx->catatan_penyesuaian_ba,
                'pasangan_bank' => $trx->pasanganTransaksi?->rekeningBank
                    ? "{$trx->pasanganTransaksi->rekeningBank->bank} ({$trx->pasanganTransaksi->rekeningBank->no_rekening})"
                    : null,
                'berkas_bukti' => $trx->berkasBukti ? [
                    'id' => $trx->berkasBukti->id,
                    'nama_asli' => $trx->berkasBukti->nama_asli,
                ] : null,
                'daftar_ba' => $trx->alokasiBa->map(fn (RekeningTransaksiBa $a) => [
                    'berita_acara_penerimaan_id' => $a->berita_acara_penerimaan_id,
                    'nomor' => $a->beritaAcara?->nomor ?? '-',
                    'tanggal_tampil' => $a->beritaAcara?->tanggal?->format('d/m/Y') ?? '-',
                    'status_ba' => $a->beritaAcara?->status ?? '-',
                    'nominal_alokasi' => (int) $a->nominal_alokasi,
                ])->values()->all(),
                'pembuat' => $trx->pembuat?->name,
                'difinalkan_oleh' => $trx->difinalkanOleh?->name,
                'difinalkan_at' => $trx->difinalkan_at?->timezone('Asia/Jakarta')->format('d/m/Y H:i'),
            ];
        }

        $saldoAkhir = $saldoAwalPeriode + $totalMasuk - $totalKeluar;

        return [
            'rekening' => [
                'id' => $rekening->id,
                'bank' => $rekening->bank,
                'no_rekening' => $rekening->no_rekening,
                'atas_nama' => $rekening->atas_nama,
                'jenis_dana' => $rekening->jenisDana?->nama,
                'aktif' => (bool) $rekening->aktif,
                'sudah_atur_saldo_awal' => $saldoRecord !== null,
                'tanggal_mulai' => $tanggalMulai,
                'saldo_awal_cutoff' => $saldoAwalCutoff,
                'belum_mulai' => $belumMulai,
            ],
            'tanggal_awal' => $awal,
            'tanggal_akhir' => $akhir,
            'saldo_awal' => $saldoAwalPeriode,
            'total_masuk' => $totalMasuk,
            'total_keluar' => $totalKeluar,
            'saldo_akhir' => $saldoAkhir,
            'mutasi' => $daftarMutasi,
        ];
    }

    /**
     * Daftar Berita Acara Pengumpulan berstatus final beserta rincian Tunai/Transfer & sisa belum disetor.
     *
     * @return list<array<string, mixed>>
     */
    public function daftarBaTersediaUntukSetor(?int $kecualikanTransaksiId = null): array
    {
        $baSudahTerikatDiEdit = $kecualikanTransaksiId !== null
            ? RekeningTransaksiBa::query()
                ->where('rekening_transaksi_id', $kecualikanTransaksiId)
                ->pluck('berita_acara_penerimaan_id')
                ->all()
            : [];

        $daftarBa = BeritaAcaraPenerimaan::query()
            ->with([
                'penerimaan' => fn ($q) => $q->where('status', 'final')->with(['metodeBayar:id,nama,butuh_rekening', 'items.sumberDana.jenisDana:id,nama']),
            ])
            ->where(function ($q) use ($baSudahTerikatDiEdit): void {
                $q->where('status', 'final');
                if ($baSudahTerikatDiEdit !== []) {
                    $q->orWhereIn('id', $baSudahTerikatDiEdit);
                }
            })
            ->orderByDesc('tanggal')
            ->orderByDesc('id')
            ->limit(200)
            ->get();

        if ($daftarBa->isEmpty()) {
            return [];
        }

        $baIds = $daftarBa->pluck('id')->all();

        $alokasiAgregat = RekeningTransaksiBa::query()
            ->join('rekening_transaksi', 'rekening_transaksi.id', '=', 'rekening_transaksi_ba.rekening_transaksi_id')
            ->whereIn('rekening_transaksi_ba.berita_acara_penerimaan_id', $baIds)
            ->whereIn('rekening_transaksi.status', [RekeningTransaksi::STATUS_DRAFT, RekeningTransaksi::STATUS_FINAL])
            ->when($kecualikanTransaksiId !== null, fn ($q) => $q->where('rekening_transaksi.id', '!=', $kecualikanTransaksiId))
            ->select([
                'rekening_transaksi_ba.berita_acara_penerimaan_id',
                'rekening_transaksi.status',
                DB::raw('SUM(rekening_transaksi_ba.nominal_alokasi) as total_alokasi'),
            ])
            ->groupBy('rekening_transaksi_ba.berita_acara_penerimaan_id', 'rekening_transaksi.status')
            ->get()
            ->groupBy('berita_acara_penerimaan_id');

        $hasil = [];

        foreach ($daftarBa as $ba) {
            $agregatBa = $alokasiAgregat->get($ba->id, collect());
            $sudahFinal = (int) ($agregatBa->firstWhere('status', RekeningTransaksi::STATUS_FINAL)?->total_alokasi ?? 0);
            $masihDraft = (int) ($agregatBa->firstWhere('status', RekeningTransaksi::STATUS_DRAFT)?->total_alokasi ?? 0);

            $totalBa = (int) $ba->total_rupiah;
            $sisa = max(0, $totalBa - ($sudahFinal + $masihDraft));

            $masukSaatEdit = in_array($ba->id, $baSudahTerikatDiEdit, true);
            if ($sisa <= 0 && ! $masukSaatEdit) {
                continue;
            }

            $totalTunai = 0;
            $totalTransfer = 0;
            $perJenisDana = [];

            foreach ($ba->penerimaan as $p) {
                $butuhRekening = (bool) ($p->metodeBayar?->butuh_rekening ?? false);
                foreach ($p->items as $item) {
                    $jumlah = (int) $item->jumlah;
                    if ($butuhRekening) {
                        $totalTransfer += $jumlah;
                    } else {
                        $totalTunai += $jumlah;
                    }

                    $namaJenis = $item->sumberDana?->jenisDana?->nama ?? 'Lainnya';
                    $perJenisDana[$namaJenis] = ($perJenisDana[$namaJenis] ?? 0) + $jumlah;
                }
            }

            $rincianJenisDana = [];
            foreach ($perJenisDana as $nama => $nominal) {
                $rincianJenisDana[] = [
                    'jenis_dana' => $nama,
                    'nominal' => $nominal,
                ];
            }

            $hasil[] = [
                'id' => $ba->id,
                'nomor' => $ba->nomor,
                'tanggal' => $ba->tanggal?->toDateString(),
                'tanggal_tampil' => $ba->tanggal?->format('d/m/Y'),
                'status' => $ba->status,
                'revisi_ke' => (int) $ba->revisi_ke,
                'jumlah_transaksi' => (int) $ba->jumlah_transaksi,
                'total_rupiah' => $totalBa,
                'total_tunai' => $totalTunai,
                'total_transfer' => $totalTransfer,
                'rincian_jenis_dana' => $rincianJenisDana,
                'sudah_final' => $sudahFinal,
                'masih_draft' => $masihDraft,
                'sisa_belum_disetor' => $sisa,
            ];
        }

        return $hasil;
    }

    /**
     * Hitung peringatan bila pengeluaran membuat proyeksi saldo bank menjadi negatif (tidak memblokir).
     */
    public function hitungPeringatanSaldoNegatif(
        int $rekeningBankId,
        string $tanggal,
        int $nominalKeluar,
        ?int $kecualikanTransaksiId = null,
    ): ?string {
        $rekening = RekeningBank::with('saldoAwalRecord')->find($rekeningBankId);
        if (! $rekening) {
            return null;
        }

        $tgl = Carbon::parse($tanggal)->toDateString();
        $saldoRecord = $rekening->saldoAwalRecord;
        $tanggalMulai = $saldoRecord?->tanggal_mulai?->toDateString();
        $saldoAwalCutoff = $saldoRecord ? (int) $saldoRecord->saldo_awal : 0;

        $mutasi = RekeningTransaksi::query()
            ->where('rekening_bank_id', $rekeningBankId)
            ->where('status', RekeningTransaksi::STATUS_FINAL)
            ->when($kecualikanTransaksiId !== null, fn ($q) => $q->where('id', '!=', $kecualikanTransaksiId))
            ->when($tanggalMulai !== null, fn ($q) => $q->whereDate('tanggal', '>=', $tanggalMulai))
            ->whereDate('tanggal', '<=', $tgl)
            ->select(['arah', DB::raw('SUM(nominal) as total_nominal')])
            ->groupBy('arah')
            ->pluck('total_nominal', 'arah');

        $saldoSaatIni = $saldoAwalCutoff
            + (int) ($mutasi->get(RekeningTransaksi::ARAH_MASUK) ?? 0)
            - (int) ($mutasi->get(RekeningTransaksi::ARAH_KELUAR) ?? 0);

        $proyeksi = $saldoSaatIni - $nominalKeluar;

        if ($proyeksi >= 0) {
            return null;
        }

        $formatNominal = 'Rp '.number_format(abs($proyeksi), 0, ',', '.');
        $tglTampil = Carbon::parse($tgl)->format('d/m/Y');

        return "Peringatan: Saldo {$rekening->bank} ({$rekening->no_rekening}) per {$tglTampil} menjadi minus ({$formatNominal}). Pastikan Rekening Masuk terkait segera dicatat/difinalkan.";
    }

    /**
     * Ambil daftar alokasi BA yang sudah terpakai untuk suatu BA (mengecualikan transaksi tertentu).
     */
    public function totalAlokasiBaTerpakai(int $baId, ?int $kecualikanTransaksiId = null): int
    {
        return (int) RekeningTransaksiBa::query()
            ->join('rekening_transaksi', 'rekening_transaksi.id', '=', 'rekening_transaksi_ba.rekening_transaksi_id')
            ->where('rekening_transaksi_ba.berita_acara_penerimaan_id', $baId)
            ->whereIn('rekening_transaksi.status', [RekeningTransaksi::STATUS_DRAFT, RekeningTransaksi::STATUS_FINAL])
            ->when($kecualikanTransaksiId !== null, fn ($q) => $q->where('rekening_transaksi.id', '!=', $kecualikanTransaksiId))
            ->sum('rekening_transaksi_ba.nominal_alokasi');
    }
}
