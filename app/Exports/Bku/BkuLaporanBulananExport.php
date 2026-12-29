<?php

namespace App\Exports\Bku;

use Maatwebsite\Excel\Concerns\Export;
use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithMultipleSheets;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithTitle;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class BkuLaporanBulananExport implements Export, WithMultipleSheets
{
    /**
     * @param  array<string, mixed>  $data
     */
    public function __construct(
        private readonly array $data,
    ) {}

    public function sheets(): array
    {
        return [
            new BkuLaporanBulananSheet(
                'Per Asnaf',
                'Asnaf',
                $this->data['per_asnaf'],
                $this->data['total_asnaf_per_bulan'],
                $this->data['grand_asnaf'],
                $this->data['bulan_list'],
                $this->data['bulan_nama'],
                $this->data['single_mode'],
            ),
            new BkuLaporanBulananSheet(
                'Per Program',
                'Program',
                $this->data['per_program'],
                $this->data['total_program_per_bulan'],
                $this->data['grand_program'],
                $this->data['bulan_list'],
                $this->data['bulan_nama'],
                $this->data['single_mode'],
            ),
        ];
    }
}

class BkuLaporanBulananSheet implements FromArray, ShouldAutoSize, WithStyles, WithTitle
{
    /**
     * @param  list<array<string, mixed>>  $rows
     * @param  array<int, array{mustahik: int, dana: int}>  $totalPerBulan
     * @param  array{mustahik: int, dana: int}  $grand
     * @param  list<int>  $bulanList
     * @param  array<int, string>  $bulanNama
     */
    public function __construct(
        private readonly string $sheetTitle,
        private readonly string $labelKolom,
        private readonly array $rows,
        private readonly array $totalPerBulan,
        private readonly array $grand,
        private readonly array $bulanList,
        private readonly array $bulanNama,
        private readonly bool $singleMode,
    ) {}

    public function title(): string
    {
        return $this->sheetTitle;
    }

    public function array(): array
    {
        $h1 = ['No', $this->labelKolom];
        $h2 = ['', ''];

        foreach ($this->bulanList as $b) {
            $h1[] = $this->bulanNama[$b];
            $h1[] = '';
            $h2[] = 'Mustahik';
            $h2[] = 'Dana (Rp)';
        }

        if (! $this->singleMode) {
            $h1[] = 'TOTAL';
            $h1[] = '';
            $h2[] = 'Mustahik';
            $h2[] = 'Dana (Rp)';
        }

        $out = [$h1, $h2];

        foreach ($this->rows as $idx => $r) {
            $baris = [$idx + 1, $r['label']];
            foreach ($this->bulanList as $b) {
                $baris[] = $r['bulan'][$b]['mustahik'];
                $baris[] = $r['bulan'][$b]['dana'];
            }
            if (! $this->singleMode) {
                $baris[] = $r['total_mustahik'];
                $baris[] = $r['total_dana'];
            }
            $out[] = $baris;
        }

        $tot = ['', 'JUMLAH'];
        foreach ($this->bulanList as $b) {
            $tot[] = $this->totalPerBulan[$b]['mustahik'];
            $tot[] = $this->totalPerBulan[$b]['dana'];
        }
        if (! $this->singleMode) {
            $tot[] = $this->grand['mustahik'];
            $tot[] = $this->grand['dana'];
        }
        $out[] = $tot;

        return $out;
    }

    public function styles(Worksheet $sheet): array
    {
        $lastRow = count($this->rows) + 3;

        return [
            1 => [
                'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
                'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '3B5573']],
            ],
            2 => [
                'font' => ['bold' => true],
                'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'EAF0F6']],
            ],
            $lastRow => [
                'font' => ['bold' => true],
                'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'DCE6F0']],
            ],
        ];
    }
}
