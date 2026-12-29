<?php

namespace App\Exports\Bku;

use App\Models\BkuKredit;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\WithColumnWidths;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Concerns\WithTitle;
use Maatwebsite\Excel\Events\AfterSheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Fill;

class BkuKreditExport implements FromArray, WithColumnWidths, WithEvents, WithTitle
{
    /**
     * @param  Collection<int, BkuKredit>  $rows
     */
    public function __construct(
        private readonly Collection $rows,
        private readonly string $subjudul = 'Semua Data',
    ) {}

    public function title(): string
    {
        return 'Transaksi Kredit';
    }

    public function array(): array
    {
        $out = [
            ['LAPORAN TRANSAKSI KREDIT — BKU BAZNAS'],
            [$this->subjudul],
            [],
            ['No', 'Tanggal', 'Pemohon', 'Penerima', 'Uraian', 'Kredit (Rp)', 'Jenis Dana', 'Program', 'Akun Keuangan', 'PM Org', 'PM Lbg'],
        ];

        $total = 0;
        foreach ($this->rows as $idx => $r) {
            $nom = (int) $r->kredit;
            $total += $nom;
            $isPindah = strtoupper(trim((string) $r->program)) === 'PINDAH BUKU';
            $akun = $isPindah ? ('Bank: '.$r->nama_bank) : $r->akun_keuangan;

            $out[] = [
                $idx + 1,
                $r->tanggal?->format('d/m/Y') ?? '—',
                $r->pemohon,
                $r->penerima,
                $r->uraian,
                $nom,
                $isPindah ? 'Pindah Buku' : $r->jenis_dana,
                $r->program,
                $akun,
                $r->pm_orang > 0 ? $r->pm_orang : '-',
                ($r->pm_lembaga !== '' && $r->pm_lembaga !== '0') ? $r->pm_lembaga : '-',
            ];
        }

        $out[] = [];
        $out[] = ['', '', '', '', 'TOTAL KREDIT', $total, '', '', '', '', ''];

        return $out;
    }

    public function columnWidths(): array
    {
        return [
            'A' => 5,
            'B' => 12,
            'C' => 18,
            'D' => 18,
            'E' => 35,
            'F' => 16,
            'G' => 14,
            'H' => 16,
            'I' => 36,
            'J' => 8,
            'K' => 8,
        ];
    }

    public function registerEvents(): array
    {
        return [
            AfterSheet::class => function (AfterSheet $event): void {
                $sheet = $event->sheet->getDelegate();
                $sheet->mergeCells('A1:K1');
                $sheet->mergeCells('A2:K2');
                $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(12);
                $sheet->getStyle('A1:K2')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

                $sheet->getStyle('A4:K4')->applyFromArray([
                    'font' => ['bold' => true],
                    'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'E6F2ED']],
                ]);

                $lastRow = $this->rows->count() + 6;
                $sheet->getStyle("F5:F{$lastRow}")->getNumberFormat()->setFormatCode('#,##0');
                $sheet->getStyle("A{$lastRow}:K{$lastRow}")->getFont()->setBold(true);
            },
        ];
    }
}
