<?php

namespace App\Exports;

use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\Exportable;
use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\WithColumnWidths;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithTitle;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class BkuKasMasukExport implements FromArray, WithColumnWidths, WithStyles, WithTitle
{
    use Exportable;

    /**
     * @param  Collection<int, object>  $rows
     */
    public function __construct(
        private readonly Collection $rows,
        private readonly string $periodeLabel,
    ) {}

    public function title(): string
    {
        return 'BKU Kas Masuk';
    }

    public function array(): array
    {
        $data = [
            ['BUKU KAS UMUM - KAS MASUK BAZNAS KABUPATEN CIANJUR', '', '', '', '', '', '', '', ''],
            ['Periode: '.$this->periodeLabel, '', '', '', '', '', '', '', ''],
            ['No', 'Tanggal', 'Nomor Transaksi', 'Nomor Kwitansi', 'Muzakki / Penyetor', 'Kelompok Dana', 'Sumber Dana', 'Kas / Rekening', 'Keterangan', 'Jumlah (Rp)'],
        ];

        $total = 0;
        foreach ($this->rows as $idx => $r) {
            $jumlah = (int) $r->jumlah;
            $total += $jumlah;
            $data[] = [
                $idx + 1,
                $r->tanggal,
                $r->nomor_transaksi ?? '-',
                $r->nomor_kwitansi ?? '-',
                $r->nama_muzakki,
                $r->nama_kelompok,
                $r->nama_sumber_dana,
                $r->nama_rekening,
                $r->keterangan,
                $jumlah,
            ];
        }

        $data[] = ['', '', '', '', '', '', '', '', 'TOTAL', $total];

        return $data;
    }

    public function columnWidths(): array
    {
        return [
            'A' => 6,
            'B' => 14,
            'C' => 24,
            'D' => 24,
            'E' => 26,
            'F' => 18,
            'G' => 22,
            'H' => 24,
            'I' => 34,
            'J' => 18,
        ];
    }

    public function styles(Worksheet $sheet): ?array
    {
        $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(12);
        $sheet->getStyle('A3:J3')->getFont()->setBold(true);
        $sheet->getStyle('A3:J3')->getFill()
            ->setFillType(Fill::FILL_SOLID)
            ->getStartColor()->setARGB('FFEAF0FF');

        $lastRow = count($this->rows) + 4;
        $sheet->getStyle("I{$lastRow}:J{$lastRow}")->getFont()->setBold(true);

        return null;
    }
}
