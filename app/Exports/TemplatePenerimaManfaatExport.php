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
            ['Nama', 'NIK', 'Alamat', 'Desa', 'Kecamatan', 'Alamat Domisili', 'Alamat Usaha'],
            ['Siti Aminah', '3203014405850005', 'Kp. Pasir Hayam RT 02/03', 'Sirnagalih', 'Cilaku', 'Kp. Pasir Hayam RT 02/03', 'Pasar Induk Cianjur Blok B'],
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
            'C' => 34,
            'D' => 20,
            'E' => 20,
            'F' => 34,
            'G' => 34,
        ];
    }

    public function styles(Worksheet $sheet): ?array
    {
        $sheet->getStyle('A1:G1')->getFont()->setBold(true);

        return null;
    }
}
