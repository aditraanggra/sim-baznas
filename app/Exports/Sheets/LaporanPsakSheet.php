<?php

namespace App\Exports\Sheets;

use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\WithColumnWidths;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithTitle;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class LaporanPsakSheet implements FromArray, WithColumnWidths, WithStyles, WithTitle
{
    /**
     * @param  list<list<mixed>>  $rows
     * @param  array<string, int>  $widths
     */
    public function __construct(
        private readonly string $judulSheet,
        private readonly array $rows,
        private readonly array $widths = ['A' => 16, 'B' => 42, 'C' => 22, 'D' => 22],
        private readonly int $barisHeaderTabel = 3,
    ) {}

    public function title(): string
    {
        return substr($this->judulSheet, 0, 31);
    }

    public function array(): array
    {
        return $this->rows;
    }

    public function columnWidths(): array
    {
        return $this->widths;
    }

    public function styles(Worksheet $sheet): array
    {
        return [
            1 => ['font' => ['bold' => true, 'size' => 13]],
            2 => ['font' => ['italic' => true, 'size' => 10]],
            $this->barisHeaderTabel => [
                'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
                'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '0F4C81']],
            ],
        ];
    }
}
