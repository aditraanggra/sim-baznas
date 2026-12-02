<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\WithColumnFormatting;
use Maatwebsite\Excel\Concerns\WithColumnWidths;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithTitle;
use PhpOffice\PhpSpreadsheet\Style\NumberFormat;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class TemplatePenerimaManfaatExport implements FromArray, WithColumnFormatting, WithColumnWidths, WithStyles, WithTitle
{
    public function title(): string
    {
        return 'Data Penerima Manfaat';
    }

    public function array(): array
    {
        return [
            ['Nama', 'NIK', 'Alamat', 'Desa', 'Kecamatan'],
            ['Siti Aminah', '3203014405850005', 'Kp. Pasir Hayam RT 02/03', 'Sirnagalih', 'Cilaku'],
        ];
    }

    public function columnFormats(): array
    {
        return [
            'B' => NumberFormat::FORMAT_TEXT,
        ];
    }

    public function columnWidths(): array
    {
        return [
            'A' => 28,
            'B' => 22,
            'C' => 36,
            'D' => 22,
            'E' => 22,
        ];
    }

    public function styles(Worksheet $sheet): ?array
    {
        $sheet->getStyle('A1:E1')->getFont()->setBold(true);

        return null;
    }
}
