<?php

namespace App\Exports\Bku;

use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithTitle;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class TemplateImporBkuKreditExport implements FromArray, ShouldAutoSize, WithStyles, WithTitle
{
    public function title(): string
    {
        return 'Template Kredit';
    }

    public function array(): array
    {
        return [
            [
                'tanggal (YYYY-MM-DD)',
                'pemohon',
                'penerima',
                'uraian',
                'kredit (angka)',
                'akun_keuangan',
                'jenis_dana',
                'program',
                'bidang',
                'pm_orang',
                'pm_lembaga',
                'histori_nominal',
                'verifikasi',
                'keterangan',
            ],
            [
                now('Asia/Jakarta')->toDateString(),
                'PKP',
                'Toko Alat Tulis',
                'Pembelian ATK bulanan kantor',
                500000,
                'Beban ATK',
                'Amil',
                'ADMINISTRASI UMUM',
                'PKP',
                0,
                '0',
                0,
                'Belum Diverifikasi',
                '',
            ],
        ];
    }

    public function styles(Worksheet $sheet): array
    {
        return [
            1 => [
                'font' => ['bold' => true],
                'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'E6F2ED']],
            ],
        ];
    }
}
