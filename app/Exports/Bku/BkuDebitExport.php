<?php

namespace App\Exports\Bku;

use App\Models\BkuDebit;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithTitle;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class BkuDebitExport implements FromArray, ShouldAutoSize, WithStyles, WithTitle
{
    /**
     * @param  Collection<int, BkuDebit>  $rows
     */
    public function __construct(
        private readonly Collection $rows,
    ) {}

    public function title(): string
    {
        return 'Transaksi Debit';
    }

    public function array(): array
    {
        $out = [
            ['No', 'Tanggal', 'Nama', 'Uraian', 'Debit (Rp)', 'Jenis Dana', 'Keterangan'],
        ];

        $total = 0;
        foreach ($this->rows as $idx => $r) {
            $nominal = (int) $r->debit;
            $total += $nominal;
            $out[] = [
                $idx + 1,
                $r->tanggal?->format('Y-m-d') ?? '',
                $r->nama,
                $r->uraian,
                $nominal,
                $r->jenis_dana,
                $r->keterangan ?: '-',
            ];
        }

        $out[] = ['', '', '', 'TOTAL', $total, '', ''];

        return $out;
    }

    public function styles(Worksheet $sheet): array
    {
        $lastRow = $this->rows->count() + 2;
        $sheet->getStyle("E2:E{$lastRow}")->getNumberFormat()->setFormatCode('#,##0');

        return [
            1 => [
                'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
                'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '14513F']],
            ],
            $lastRow => [
                'font' => ['bold' => true],
                'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'F0FDF4']],
            ],
        ];
    }
}
