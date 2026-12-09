<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\WithColumnFormatting;
use Maatwebsite\Excel\Concerns\WithColumnWidths;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithTitle;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class PenyusutanAsetExport implements FromArray, WithColumnFormatting, WithColumnWidths, WithStyles, WithTitle
{
    /**
     * @param  list<array<string, mixed>>  $baris
     */
    public function __construct(
        private readonly string $periodeLabel,
        private readonly string $statusLabel,
        private readonly array $baris,
        private readonly int $totalSusut,
    ) {}

    public function title(): string
    {
        return 'Penyusutan Aset';
    }

    public function array(): array
    {
        $rows = [
            ['BAZNAS KABUPATEN CIANJUR'],
            ['REKAP PENYUSUTAN ASET BULANAN'],
            ["Periode: {$this->periodeLabel} ({$this->statusLabel})"],
            ['Total Beban Penyusutan (Rp)', $this->totalSusut],
            [''],
            [
                'No',
                'Nomor Aset',
                'Nama Aset',
                'Kategori',
                'Bulan Ke',
                'Umur Ekonomis (Bln)',
                'Nilai Perolehan (Rp)',
                'Beban Penyusutan (Rp)',
                'Akumulasi Setelah (Rp)',
                'Nilai Buku Setelah (Rp)',
            ],
        ];

        foreach ($this->baris as $idx => $item) {
            $rows[] = [
                $idx + 1,
                $item['nomor_aset'],
                $item['nama_aset'],
                $item['kategori'],
                (int) $item['bulan_ke'],
                (int) $item['umur_ekonomis_bulan'],
                (int) $item['nilai_perolehan'],
                (int) $item['jumlah_susut'],
                (int) $item['akumulasi_setelah'],
                (int) $item['nilai_buku_setelah'],
            ];
        }

        return $rows;
    }

    public function columnFormats(): array
    {
        return [
            'B4' => '#,##0',
            'G' => '#,##0',
            'H' => '#,##0',
            'I' => '#,##0',
            'J' => '#,##0',
        ];
    }

    public function columnWidths(): array
    {
        return [
            'A' => 6,
            'B' => 24,
            'C' => 30,
            'D' => 22,
            'E' => 10,
            'F' => 18,
            'G' => 20,
            'H' => 20,
            'I' => 22,
            'J' => 22,
        ];
    }

    public function styles(Worksheet $sheet): ?array
    {
        $sheet->getStyle('A1:A2')->getFont()->setBold(true)->setSize(12);
        $sheet->getStyle('A6:J6')->getFont()->setBold(true);

        return null;
    }
}
