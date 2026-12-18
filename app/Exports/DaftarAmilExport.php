<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\WithColumnWidths;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithTitle;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class DaftarAmilExport implements FromArray, WithColumnWidths, WithStyles, WithTitle
{
    /**
     * @param  list<array<string, mixed>>  $items
     */
    public function __construct(
        private readonly array $items,
    ) {}

    public function title(): string
    {
        return 'Data Amil';
    }

    public function array(): array
    {
        $rows = [
            ['BAZNAS KABUPATEN CIANJUR'],
            ['DAFTAR DATA KEPEGAWAIAN AMIL'],
            ['Dicetak: '.now()->format('d/m/Y H:i').' WIB · Total: '.count($this->items).' amil'],
            [''],
            [
                'No',
                'NIP / NIA',
                'Nama Lengkap',
                'NIK (Tersamarkan)',
                'Jabatan',
                'Bidang / Unit Kerja',
                'Status Kepegawaian',
                'Status Aktif',
                'Tanggal Masuk',
                'Nomor SK Aktif',
                'Masa Berlaku SK',
                'Status SK',
                'Telepon',
                'Surel',
                'Akun Login',
            ],
        ];

        foreach ($this->items as $idx => $item) {
            $rows[] = [
                $idx + 1,
                $item['nip'] ?? '-',
                $item['nama'],
                $item['nik_masked'] ?? '-',
                $item['jabatan_nama'] ?? '-',
                $item['bidang_nama'] ?? '-',
                $item['status_kepegawaian_label'] ?? '-',
                $item['status_aktif_label'] ?? '-',
                $item['tanggal_masuk'] ?? '-',
                $item['nomor_sk_aktif'] ?? '-',
                $item['berlaku_sampai_sk'] ?? '-',
                $item['status_sk_label'] ?? '-',
                $item['telepon'] ?? '-',
                $item['email'] ?? '-',
                $item['akun_username'] ?? '-',
            ];
        }

        return $rows;
    }

    public function columnWidths(): array
    {
        return [
            'A' => 6,
            'B' => 18,
            'C' => 28,
            'D' => 20,
            'E' => 28,
            'F' => 28,
            'G' => 22,
            'H' => 16,
            'I' => 15,
            'J' => 22,
            'K' => 18,
            'L' => 20,
            'M' => 18,
            'N' => 26,
            'O' => 20,
        ];
    }

    public function styles(Worksheet $sheet): ?array
    {
        $sheet->getStyle('A1:A2')->getFont()->setBold(true)->setSize(12);
        $sheet->getStyle('A5:O5')->getFont()->setBold(true);

        return null;
    }
}
