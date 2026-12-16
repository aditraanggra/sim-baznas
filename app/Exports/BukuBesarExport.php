<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\Exportable;
use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\WithColumnWidths;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithTitle;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class BukuBesarExport implements FromArray, WithColumnWidths, WithStyles, WithTitle
{
    use Exportable;

    /**
     * @param  array<string, mixed>  $bukuBesar
     */
    public function __construct(
        private readonly array $bukuBesar,
        private readonly string $tanggalAwal,
        private readonly string $tanggalAkhir,
    ) {}

    public function title(): string
    {
        return 'Buku Besar';
    }

    public function array(): array
    {
        $coa = $this->bukuBesar['coa'];
        $data = [
            ["BUKU BESAR AKUN {$coa->kode} - {$coa->nama}", '', '', '', '', '', ''],
            ["Periode: {$this->tanggalAwal} s.d. {$this->tanggalAkhir} | Saldo Awal: Rp ".number_format((int) $this->bukuBesar['saldo_awal'], 0, ',', '.'), '', '', '', '', '', ''],
            ['Tanggal', 'Nomor Jurnal', 'Sumber', 'Kelompok Dana', 'Uraian', 'Debit (Rp)', 'Kredit (Rp)', 'Saldo Berjalan (Rp)'],
        ];

        foreach ($this->bukuBesar['mutasi'] as $m) {
            $data[] = [
                $m['tanggal'],
                $m['nomor_jurnal'],
                $m['sumber'],
                $m['nama_kelompok'],
                $m['uraian'],
                (int) $m['debit'],
                (int) $m['kredit'],
                (int) $m['saldo_berjalan'],
            ];
        }

        $data[] = [
            '',
            '',
            '',
            '',
            'TOTAL MUTASI & SALDO AKHIR',
            (int) $this->bukuBesar['total_debit'],
            (int) $this->bukuBesar['total_kredit'],
            (int) $this->bukuBesar['saldo_akhir'],
        ];

        return $data;
    }

    public function columnWidths(): array
    {
        return [
            'A' => 14,
            'B' => 24,
            'C' => 14,
            'D' => 18,
            'E' => 38,
            'F' => 18,
            'G' => 18,
            'H' => 20,
        ];
    }

    public function styles(Worksheet $sheet): ?array
    {
        $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(12);
        $sheet->getStyle('A3:H3')->getFont()->setBold(true);
        $sheet->getStyle('A3:H3')->getFill()
            ->setFillType(Fill::FILL_SOLID)
            ->getStartColor()->setARGB('FFEAF0FF');

        $lastRow = count($this->bukuBesar['mutasi']) + 4;
        $sheet->getStyle("E{$lastRow}:H{$lastRow}")->getFont()->setBold(true);

        return null;
    }
}
