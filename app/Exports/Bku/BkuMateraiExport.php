<?php

namespace App\Exports\Bku;

use App\Models\BkuMateraiKeluar;
use App\Models\BkuMateraiMasuk;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\WithColumnWidths;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Concerns\WithTitle;
use Maatwebsite\Excel\Events\AfterSheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Fill;

class BkuMateraiExport implements FromArray, WithColumnWidths, WithEvents, WithTitle
{
    /**
     * @param  Collection<int, BkuMateraiMasuk|BkuMateraiKeluar>  $rows
     */
    public function __construct(
        private readonly string $tipe,
        private readonly Collection $rows,
        private readonly string $subjudul = 'Semua Data',
    ) {}

    public function title(): string
    {
        return $this->tipe === 'kredit' ? 'Kredit Materai' : 'Debit Materai';
    }

    public function array(): array
    {
        $judul = $this->tipe === 'kredit'
            ? 'LAPORAN KREDIT MATERAI — BKU BAZNAS'
            : 'LAPORAN DEBIT MATERAI — BKU BAZNAS';
        $kolomPihak = $this->tipe === 'kredit' ? 'Pemohon' : 'Sumber';

        $out = [
            [$judul],
            [$this->subjudul],
            [],
            ['No', 'Tanggal', 'Uraian', $kolomPihak, 'Lembar', 'Harga Satuan (Rp)', 'Total (Rp)'],
        ];

        $totalLembar = 0;
        $totalRp = 0;
        foreach ($this->rows as $idx => $r) {
            $lembar = (int) $r->jumlah_lembar;
            $harga = (int) $r->harga_satuan;
            $total = (int) $r->total;
            $totalLembar += $lembar;
            $totalRp += $total;

            $pihak = $this->tipe === 'kredit' ? ($r->pemohon ?? '') : ($r->sumber ?? '');

            $out[] = [
                $idx + 1,
                $r->tanggal?->format('d/m/Y') ?? '—',
                $r->uraian,
                $pihak !== '' ? $pihak : '-',
                $lembar,
                $harga,
                $total,
            ];
        }

        $out[] = [];
        $out[] = ['', '', '', 'TOTAL', $totalLembar, '', $totalRp];

        return $out;
    }

    public function columnWidths(): array
    {
        return [
            'A' => 6,
            'B' => 13,
            'C' => 38,
            'D' => 22,
            'E' => 10,
            'F' => 18,
            'G' => 18,
        ];
    }

    public function registerEvents(): array
    {
        return [
            AfterSheet::class => function (AfterSheet $event): void {
                $sheet = $event->sheet->getDelegate();
                $sheet->mergeCells('A1:G1');
                $sheet->mergeCells('A2:G2');
                $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(12);
                $sheet->getStyle('A1:G2')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

                $sheet->getStyle('A4:G4')->applyFromArray([
                    'font' => ['bold' => true],
                    'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'E6F2ED']],
                ]);

                $lastRow = $this->rows->count() + 6;
                $sheet->getStyle("F5:G{$lastRow}")->getNumberFormat()->setFormatCode('#,##0');
                $sheet->getStyle("A{$lastRow}:G{$lastRow}")->getFont()->setBold(true);
            },
        ];
    }
}
