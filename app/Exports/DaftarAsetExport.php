<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\WithColumnFormatting;
use Maatwebsite\Excel\Concerns\WithColumnWidths;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithTitle;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class DaftarAsetExport implements FromArray, WithColumnFormatting, WithColumnWidths, WithStyles, WithTitle
{
    /**
     * @param  list<array<string, mixed>>  $items
     * @param  array<string, int>  $ringkasan
     */
    public function __construct(
        private readonly array $items,
        private readonly array $ringkasan = [],
        private readonly bool $sertakanPenyusutan = true,
    ) {}

    public function title(): string
    {
        return 'Inventaris Aset';
    }

    public function array(): array
    {
        if (! $this->sertakanPenyusutan) {
            $rows = [
                ['BAZNAS KABUPATEN CIANJUR'],
                ['DAFTAR INVENTARIS ASET LEMBAGA'],
                ['Dicetak: '.now()->format('d/m/Y H:i').' WIB'],
                ['Total Nilai Perolehan (Rp)', (int) ($this->ringkasan['total_perolehan'] ?? 0)],
                [''],
                [
                    'No',
                    'Nomor Aset',
                    'Nama Aset',
                    'Merk / Tipe',
                    'Kategori',
                    'Kondisi',
                    'Bidang',
                    'Lokasi',
                    'Penanggung Jawab',
                    'Tanggal Perolehan',
                    'Nilai Perolehan (Rp)',
                    'Status',
                ],
            ];

            foreach ($this->items as $idx => $item) {
                $rows[] = [
                    $idx + 1,
                    $item['nomor_aset'],
                    $item['nama'],
                    $item['merk_tipe'] ?? '-',
                    $item['kategori'],
                    $item['kondisi'],
                    $item['bidang'] ?? '-',
                    $item['lokasi'],
                    $item['penanggung_jawab'] ?? '-',
                    $item['tanggal_perolehan_label'],
                    (int) $item['nilai_perolehan'],
                    ucfirst((string) $item['status']),
                ];
            }

            return $rows;
        }

        $rows = [
            ['BAZNAS KABUPATEN CIANJUR'],
            ['DAFTAR INVENTARIS DAN NILAI BUKU ASET'],
            ['Dicetak: '.now()->format('d/m/Y H:i').' WIB'],
            ['Total Nilai Perolehan (Rp)', (int) ($this->ringkasan['total_perolehan'] ?? 0), 'Total Nilai Buku (Rp)', (int) ($this->ringkasan['total_nilai_buku'] ?? 0)],
            [''],
            [
                'No',
                'Nomor Aset',
                'Nama Aset',
                'Merk / Tipe',
                'Kategori',
                'Kondisi',
                'Bidang',
                'Lokasi',
                'Penanggung Jawab',
                'Tanggal Perolehan',
                'Nilai Perolehan (Rp)',
                'Nilai Residu (Rp)',
                'Akumulasi Penyusutan (Rp)',
                'Nilai Buku (Rp)',
                'Status',
            ],
        ];

        foreach ($this->items as $idx => $item) {
            $rows[] = [
                $idx + 1,
                $item['nomor_aset'],
                $item['nama'],
                $item['merk_tipe'] ?? '-',
                $item['kategori'],
                $item['kondisi'],
                $item['bidang'] ?? '-',
                $item['lokasi'],
                $item['penanggung_jawab'] ?? '-',
                $item['tanggal_perolehan_label'],
                (int) $item['nilai_perolehan'],
                (int) $item['nilai_residu'],
                (int) $item['akumulasi_penyusutan'],
                (int) $item['nilai_buku'],
                ucfirst((string) $item['status']),
            ];
        }

        return $rows;
    }

    public function columnFormats(): array
    {
        if (! $this->sertakanPenyusutan) {
            return [
                'B4' => '#,##0',
                'K' => '#,##0',
            ];
        }

        return [
            'B4' => '#,##0',
            'D4' => '#,##0',
            'K' => '#,##0',
            'L' => '#,##0',
            'M' => '#,##0',
            'N' => '#,##0',
        ];
    }

    public function columnWidths(): array
    {
        if (! $this->sertakanPenyusutan) {
            return [
                'A' => 6,
                'B' => 24,
                'C' => 30,
                'D' => 20,
                'E' => 22,
                'F' => 16,
                'G' => 26,
                'H' => 24,
                'I' => 22,
                'J' => 16,
                'K' => 20,
                'L' => 16,
            ];
        }

        return [
            'A' => 6,
            'B' => 24,
            'C' => 30,
            'D' => 20,
            'E' => 22,
            'F' => 16,
            'G' => 26,
            'H' => 24,
            'I' => 22,
            'J' => 16,
            'K' => 20,
            'L' => 18,
            'M' => 22,
            'N' => 20,
            'O' => 16,
        ];
    }

    public function styles(Worksheet $sheet): ?array
    {
        $sheet->getStyle('A1:A2')->getFont()->setBold(true)->setSize(12);
        $sheet->getStyle($this->sertakanPenyusutan ? 'A6:O6' : 'A6:L6')->getFont()->setBold(true);

        return null;
    }
}
