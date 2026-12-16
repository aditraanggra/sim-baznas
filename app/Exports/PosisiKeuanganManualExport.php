<?php

namespace App\Exports;

use App\Exports\Sheets\LaporanPsakSheet;
use Maatwebsite\Excel\Concerns\Export;
use Maatwebsite\Excel\Concerns\Exportable;
use Maatwebsite\Excel\Concerns\WithMultipleSheets;

class PosisiKeuanganManualExport implements Export, WithMultipleSheets
{
    use Exportable;

    /**
     * @param  array<string, mixed>  $data
     */
    public function __construct(private readonly array $data) {}

    /**
     * @return list<LaporanPsakSheet>
     */
    public function sheets(): array
    {
        return [
            $this->sheetFormatLaporan(),
        ];
    }

    private function sheetFormatLaporan(): LaporanPsakSheet
    {
        $rows = [
            ['BAZNAS KABUPATEN CIANJUR', '', ''],
            ['LAPORAN PENGELOLAAN DAN SALDO DANA (POSISI KEUANGAN)', '', ''],
            [$this->data['periode_label'], '', ''],
            ['No', 'Uraian', 'Jumlah (Rp)'],
            ['', 'A. SALDO AWAL', ''],
            ['1', 'Saldo Awal', (int) $this->data['saldo_awal']],
            ['', 'B. PENERIMAAN PER '.$this->data['cutoff_label_upper'], ''],
        ];

        foreach ($this->data['penerimaan_items'] as $idx => $item) {
            $rows[] = [$idx + 1, $item['uraian'], (int) $item['nominal']];
        }
        $rows[] = ['', 'JUMLAH PENERIMAAN', (int) $this->data['jumlah_penerimaan']];
        $rows[] = ['', 'JUMLAH POSISI KEUANGAN (A+B)', (int) $this->data['jumlah_posisi_keuangan']];
        $rows[] = ['', 'C. PENGELUARAN PER '.$this->data['cutoff_label_upper'], ''];

        foreach ($this->data['pengeluaran_items'] as $idx => $item) {
            $rows[] = [$idx + 1, $item['uraian'], (int) $item['nominal']];
        }
        $rows[] = ['', 'JUMLAH PENGELUARAN', (int) $this->data['jumlah_pengeluaran']];
        $rows[] = ['', 'D. SALDO DANA (POSISI KEUANGAN)', ''];
        $rows[] = ['1', 'Kas Bank', (int) $this->data['kas_bank']];
        $rows[] = ['2', 'Kas Tunai', (int) $this->data['kas_tunai']];
        $rows[] = ['', 'JUMLAH SALDO DANA (POSISI KEUANGAN)', (int) $this->data['jumlah_saldo_dana']];

        return new LaporanPsakSheet(
            'Posisi Keuangan',
            $rows,
            ['A' => 8, 'B' => 64, 'C' => 24],
            4,
        );
    }
}
