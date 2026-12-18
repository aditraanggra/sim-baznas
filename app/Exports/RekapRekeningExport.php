<?php

namespace App\Exports;

use App\Exports\Sheets\LaporanPsakSheet;
use App\Models\RekeningTransaksi;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\Export;
use Maatwebsite\Excel\Concerns\Exportable;
use Maatwebsite\Excel\Concerns\WithMultipleSheets;

class RekapRekeningExport implements Export, WithMultipleSheets
{
    use Exportable;

    /**
     * @param  array<string, mixed>|null  $ringkasan
     * @param  Collection<int, RekeningTransaksi>|null  $transaksi
     * @param  array<string, mixed>|null  $buku
     */
    public function __construct(
        private readonly string $mode,
        private readonly ?array $ringkasan = null,
        private readonly ?Collection $transaksi = null,
        private readonly ?array $buku = null,
    ) {}

    /**
     * @return list<LaporanPsakSheet>
     */
    public function sheets(): array
    {
        if ($this->mode === 'mutasi_bank' && $this->buku !== null) {
            return [$this->sheetMutasiBank($this->buku)];
        }

        return [
            $this->sheetRingkasanBank($this->ringkasan ?? []),
            $this->sheetTransaksi($this->ringkasan ?? [], $this->transaksi ?? collect()),
        ];
    }

    /**
     * @param  array<string, mixed>  $ringkasan
     */
    private function sheetRingkasanBank(array $ringkasan): LaporanPsakSheet
    {
        $periode = Carbon::parse($ringkasan['tanggal_awal'])->format('d/m/Y')
            .' s.d. '.Carbon::parse($ringkasan['tanggal_akhir'])->format('d/m/Y');

        $rows = [
            ['REKAP SALDO AKHIR TIAP REKENING BANK - BAZNAS KABUPATEN CIANJUR', '', '', '', '', '', '', ''],
            ["Periode: {$periode}", '', '', '', '', '', '', ''],
            ['No', 'Bank', 'No. Rekening', 'Jenis Dana', 'Saldo Awal (Rp)', 'Rekening Masuk (Rp)', 'Rekening Keluar (Rp)', 'Saldo Akhir (Rp)'],
        ];

        foreach ($ringkasan['daftar_bank'] ?? [] as $idx => $bank) {
            $rows[] = [
                $idx + 1,
                $bank['bank'],
                $bank['no_rekening'],
                $bank['jenis_dana'] ?? 'Umum',
                (int) $bank['saldo_awal'],
                (int) $bank['total_masuk'],
                (int) $bank['total_keluar'],
                (int) $bank['saldo_akhir'],
            ];
        }

        $gt = $ringkasan['grand_total'] ?? ['saldo_awal' => 0, 'total_masuk' => 0, 'total_keluar' => 0, 'saldo_akhir' => 0];
        $rows[] = [
            '',
            'TOTAL SELURUH BANK',
            '',
            '',
            (int) $gt['saldo_awal'],
            (int) $gt['total_masuk'],
            (int) $gt['total_keluar'],
            (int) $gt['saldo_akhir'],
        ];

        return new LaporanPsakSheet(
            'Ringkasan Saldo Bank',
            $rows,
            ['A' => 6, 'B' => 24, 'C' => 20, 'D' => 16, 'E' => 18, 'F' => 18, 'G' => 18, 'H' => 20],
            3,
        );
    }

    /**
     * @param  array<string, mixed>  $ringkasan
     * @param  Collection<int, RekeningTransaksi>  $transaksi
     */
    private function sheetTransaksi(array $ringkasan, Collection $transaksi): LaporanPsakSheet
    {
        $periode = Carbon::parse($ringkasan['tanggal_awal'])->format('d/m/Y')
            .' s.d. '.Carbon::parse($ringkasan['tanggal_akhir'])->format('d/m/Y');

        $rows = [
            ['DAFTAR TRANSAKSI REKENING FINAL', '', '', '', '', '', '', '', ''],
            ["Periode: {$periode}", '', '', '', '', '', '', '', ''],
            ['No', 'Tanggal', 'Nomor Transaksi', 'Bank', 'No. Rekening', 'Arah', 'Kategori', 'Keterangan / Berita Acara', 'Nominal (Rp)'],
        ];

        foreach ($transaksi as $idx => $trx) {
            $baList = $trx->alokasiBa->map(fn ($a) => $a->beritaAcara?->nomor)->filter()->implode(', ');
            $ket = $trx->keterangan.($baList !== '' ? " [BA: {$baList}]" : '');

            $rows[] = [
                $idx + 1,
                $trx->tanggal?->format('d/m/Y') ?? '-',
                $trx->nomor ?? '-',
                $trx->rekeningBank?->bank ?? '-',
                $trx->rekeningBank?->no_rekening ?? '-',
                $trx->arah === RekeningTransaksi::ARAH_MASUK ? 'Rekening Masuk' : 'Rekening Keluar',
                $trx->labelKategori(),
                $ket,
                (int) $trx->nominal,
            ];
        }

        return new LaporanPsakSheet(
            'Transaksi Rekening',
            $rows,
            ['A' => 6, 'B' => 14, 'C' => 24, 'D' => 20, 'E' => 18, 'F' => 16, 'G' => 26, 'H' => 42, 'I' => 18],
            3,
        );
    }

    /**
     * @param  array<string, mixed>  $buku
     */
    private function sheetMutasiBank(array $buku): LaporanPsakSheet
    {
        $rek = $buku['rekening'];
        $periode = Carbon::parse($buku['tanggal_awal'])->format('d/m/Y')
            .' s.d. '.Carbon::parse($buku['tanggal_akhir'])->format('d/m/Y');

        $rows = [
            ["BUKU MUTASI REKENING - {$rek['bank']} ({$rek['no_rekening']})", '', '', '', '', '', '', ''],
            ["Periode: {$periode} | Atas Nama: {$rek['atas_nama']}", '', '', '', '', '', '', ''],
            ['No', 'Tanggal', 'Nomor Transaksi', 'Kategori', 'Keterangan / Berita Acara', 'Rekening Masuk (Rp)', 'Rekening Keluar (Rp)', 'Saldo Berjalan (Rp)'],
            ['-', Carbon::parse($buku['tanggal_awal'])->format('d/m/Y'), '-', 'Saldo Awal Periode', 'Saldo terbawa sebelum periode', 0, 0, (int) $buku['saldo_awal']],
        ];

        foreach ($buku['mutasi'] ?? [] as $idx => $row) {
            $baList = collect($row['daftar_ba'] ?? [])->pluck('nomor')->filter()->implode(', ');
            $ket = $row['keterangan'].($baList !== '' ? " [BA: {$baList}]" : '');

            $rows[] = [
                $idx + 1,
                $row['tanggal_tampil'],
                $row['nomor'] ?? '-',
                $row['kategori_label'],
                $ket,
                (int) $row['masuk'],
                (int) $row['keluar'],
                (int) ($row['saldo_berjalan'] ?? 0),
            ];
        }

        $rows[] = [
            '',
            '',
            '',
            'TOTAL & SALDO AKHIR',
            '',
            (int) $buku['total_masuk'],
            (int) $buku['total_keluar'],
            (int) $buku['saldo_akhir'],
        ];

        return new LaporanPsakSheet(
            'Buku Mutasi Bank',
            $rows,
            ['A' => 6, 'B' => 14, 'C' => 24, 'D' => 26, 'E' => 42, 'F' => 18, 'G' => 18, 'H' => 20],
            3,
        );
    }
}
