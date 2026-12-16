<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\Exportable;
use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\WithColumnWidths;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithTitle;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class NeracaSaldoExport implements FromArray, WithColumnWidths, WithStyles, WithTitle
{
    use Exportable;

    /**
     * @param  array<string, mixed>  $neracaSaldo
     */
    public function __construct(
        private readonly array $neracaSaldo,
        private readonly string $tanggalAwal,
        private readonly string $tanggalAkhir,
    ) {}

    public function title(): string
    {
        return 'Neraca Saldo';
    }

    public function array(): array
    {
        $data = [
            ['NERACA SALDO BAZNAS KABUPATEN CIANJUR', '', '', '', '', '', '', ''],
            ["Periode: {$this->tanggalAwal} s.d. {$this->tanggalAkhir}", '', '', '', '', '', '', ''],
            ['Kode COA', 'Nama Akun', 'Saldo Awal Debit', 'Saldo Awal Kredit', 'Mutasi Debit', 'Mutasi Kredit', 'Saldo Akhir Debit', 'Saldo Akhir Kredit'],
        ];

        foreach ($this->neracaSaldo['baris'] as $b) {
            $data[] = [
                $b['kode'],
                $b['nama'],
                (int) $b['saldo_awal_debit'],
                (int) $b['saldo_awal_kredit'],
                (int) $b['mutasi_debit'],
                (int) $b['mutasi_kredit'],
                (int) $b['saldo_akhir_debit'],
                (int) $b['saldo_akhir_kredit'],
            ];
        }

        $t = $this->neracaSaldo['total'];
        $data[] = [
            '',
            'TOTAL',
            (int) $t['saldo_awal_debit'],
            (int) $t['saldo_awal_kredit'],
            (int) $t['mutasi_debit'],
            (int) $t['mutasi_kredit'],
            (int) $t['saldo_akhir_debit'],
            (int) $t['saldo_akhir_kredit'],
        ];

        return $data;
    }

    public function columnWidths(): array
    {
        return [
            'A' => 14,
            'B' => 36,
            'C' => 18,
            'D' => 18,
            'E' => 18,
            'F' => 18,
            'G' => 18,
            'H' => 18,
        ];
    }

    public function styles(Worksheet $sheet): ?array
    {
        $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(12);
        $sheet->getStyle('A3:H3')->getFont()->setBold(true);
        $sheet->getStyle('A3:H3')->getFill()
            ->setFillType(Fill::FILL_SOLID)
            ->getStartColor()->setARGB('FFEAF0FF');

        $lastRow = count($this->neracaSaldo['baris']) + 4;
        $sheet->getStyle("B{$lastRow}:H{$lastRow}")->getFont()->setBold(true);

        return null;
    }
}
