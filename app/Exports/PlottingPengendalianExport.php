<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\WithColumnFormatting;
use Maatwebsite\Excel\Concerns\WithColumnWidths;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithTitle;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class PlottingPengendalianExport implements FromArray, WithColumnFormatting, WithColumnWidths, WithStyles, WithTitle
{
    /**
     * @param  array<string, mixed>  $data
     */
    public function __construct(
        private readonly array $data,
        private readonly string $mode,
        private readonly string $periodeLabel,
    ) {}

    public function title(): string
    {
        return $this->mode === 'evaluasi' ? 'Evaluasi Plotting' : 'Matriks Plotting';
    }

    public function array(): array
    {
        if ($this->mode === 'evaluasi') {
            $rows = [
                ['BAZNAS KABUPATEN CIANJUR'],
                ['LAPORAN EVALUASI PLOTTING (PENGENDALIAN) VS REALISASI'],
                ['Periode: '.$this->periodeLabel],
                ['Status Tahun: '.strtoupper((string) ($this->data['status_tahun'] ?? 'draft'))],
                [''],
                ['Kode Pos', 'Bagian', 'Uraian Pos', 'Tipe Nilai', 'Plotting', 'Realisasi Aktual', 'Selisih', 'Capaian'],
            ];

            foreach ($this->data['baris'] ?? [] as $b) {
                $indent = str_repeat('  ', max(0, ((int) $b['tingkat']) - 1));
                $rows[] = [
                    $b['kode'],
                    $b['grup'],
                    $indent.$b['nama'],
                    $b['tipe_nilai'],
                    (int) $b['plotting'],
                    (int) $b['realisasi'],
                    (int) $b['selisih'],
                    $b['persen_label'],
                ];
            }

            return $rows;
        }

        $rows = [
            ['BAZNAS KABUPATEN CIANJUR'],
            ['MATRIKS PLOTTING (PENGENDALIAN) BULANAN'],
            ['Periode: '.$this->periodeLabel],
            ['Status Tahun: '.strtoupper((string) ($this->data['status_tahun'] ?? 'draft'))],
            [''],
            [
                'Kode Pos',
                'Bagian',
                'Uraian Pos',
                'Tipe',
                'Jan',
                'Feb',
                'Mar',
                'TW I',
                'Apr',
                'Mei',
                'Jun',
                'TW II',
                'Jul',
                'Agu',
                'Sep',
                'TW III',
                'Okt',
                'Nov',
                'Des',
                'TW IV',
                'Total Tahun',
            ],
        ];

        foreach ($this->data['baris'] ?? [] as $b) {
            $indent = str_repeat('  ', max(0, ((int) $b['tingkat']) - 1));
            $bulanan = $b['bulanan'] ?? [];
            $tw = $b['triwulan'] ?? [];
            $rows[] = [
                $b['kode'],
                $b['grup'],
                $indent.$b['nama'],
                $b['tipe_nilai'],
                (int) ($bulanan[1] ?? 0),
                (int) ($bulanan[2] ?? 0),
                (int) ($bulanan[3] ?? 0),
                (int) ($tw['tw1'] ?? 0),
                (int) ($bulanan[4] ?? 0),
                (int) ($bulanan[5] ?? 0),
                (int) ($bulanan[6] ?? 0),
                (int) ($tw['tw2'] ?? 0),
                (int) ($bulanan[7] ?? 0),
                (int) ($bulanan[8] ?? 0),
                (int) ($bulanan[9] ?? 0),
                (int) ($tw['tw3'] ?? 0),
                (int) ($bulanan[10] ?? 0),
                (int) ($bulanan[11] ?? 0),
                (int) ($bulanan[12] ?? 0),
                (int) ($tw['tw4'] ?? 0),
                (int) ($b['total_tahun'] ?? 0),
            ];
        }

        return $rows;
    }

    public function columnFormats(): array
    {
        if ($this->mode === 'evaluasi') {
            return [
                'E' => '#,##0',
                'F' => '#,##0',
                'G' => '#,##0',
            ];
        }

        $formats = [];
        foreach (range('E', 'U') as $kol) {
            $formats[$kol] = '#,##0';
        }

        return $formats;
    }

    public function columnWidths(): array
    {
        if ($this->mode === 'evaluasi') {
            return [
                'A' => 14,
                'B' => 10,
                'C' => 44,
                'D' => 12,
                'E' => 20,
                'F' => 20,
                'G' => 20,
                'H' => 12,
            ];
        }

        $widths = [
            'A' => 14,
            'B' => 10,
            'C' => 40,
            'D' => 10,
        ];
        foreach (range('E', 'U') as $kol) {
            $widths[$kol] = 16;
        }

        return $widths;
    }

    public function styles(Worksheet $sheet): ?array
    {
        $sheet->getStyle('A1:A2')->getFont()->setBold(true)->setSize(12);
        $lastCol = $this->mode === 'evaluasi' ? 'H' : 'U';
        $sheet->getStyle("A6:{$lastCol}6")->getFont()->setBold(true);

        return null;
    }
}
