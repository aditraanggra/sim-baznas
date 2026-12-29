<?php

namespace App\Exports\Bku;

use App\Services\Keuangan\Bku\BkuReferensi;
use PhpOffice\PhpSpreadsheet\Cell\DataValidation;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\StreamedResponse;

class TemplateVerifikasiExport
{
    public static function downloadResponse(): StreamedResponse
    {
        $spreadsheet = new Spreadsheet;

        // Sheet 1: Transaksi Kredit (persis verifikasi.php?aksi=template)
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Transaksi Kredit');

        $sheet->setCellValue('A1', 'LAPORAN TRANSAKSI KREDIT — BKU BAZNAS');
        $sheet->getStyle('A1')->getFont()->setBold(true);
        $sheet->setCellValue('A2', 'Semua Data');

        $headers = [
            'A' => ['No', 5],
            'B' => ['Tanggal', 12],
            'C' => ['Pemohon', 22],
            'D' => ['Penerima', 22],
            'E' => ['Uraian', 40],
            'F' => ['Kredit (Rp)', 16],
            'G' => ['Jenis Dana', 16],
            'H' => ['Program', 18],
            'I' => ['Akun Keuangan', 40],
            'J' => ['PM Org', 8],
            'K' => ['PM Lbg', 8],
        ];

        foreach ($headers as $col => [$label, $width]) {
            $sheet->setCellValue("{$col}4", $label);
            $sheet->getColumnDimension($col)->setWidth($width);
        }

        $sheet->getStyle('A4:K4')->applyFromArray([
            'font' => ['bold' => true],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'E6F2ED']],
        ]);

        // Baris contoh (persis verifikasi.php)
        $contoh = [1, '01/10/2026', 'PKP', 'Nama Penerima', 'Bantuan biaya pengobatan', 500000, 'Zakat', 'Kesehatan', 'Penyaluran Zakat - Miskin', 1, '-'];
        $cols = array_keys($headers);
        foreach ($contoh as $idx => $val) {
            $sheet->setCellValue($cols[$idx].'5', $val);
        }

        // Sheet 2 tersembunyi: _pilihan
        $pilihan = $spreadsheet->createSheet();
        $pilihan->setTitle('_pilihan');
        foreach (BkuReferensi::JENIS_DANA_FILTER as $i => $v) {
            $pilihan->setCellValue('A'.($i + 1), $v);
        }
        foreach (BkuReferensi::PROGRAM_VERIFIKASI as $i => $v) {
            $pilihan->setCellValue('B'.($i + 1), $v);
        }
        foreach (BkuReferensi::AKUN_VERIFIKASI_LIST as $i => $v) {
            $pilihan->setCellValue('C'.($i + 1), $v);
        }
        $pilihan->setSheetState(Worksheet::SHEETSTATE_HIDDEN);

        $nJenis = count(BkuReferensi::JENIS_DANA_FILTER);
        $nProgram = count(BkuReferensi::PROGRAM_VERIFIKASI);
        $nAkun = count(BkuReferensi::AKUN_VERIFIKASI_LIST);

        $pasangDropdown = function (string $kolom, string $formula) use ($sheet): void {
            $dv = new DataValidation;
            $dv->setType(DataValidation::TYPE_LIST);
            $dv->setErrorStyle(DataValidation::STYLE_WARNING);
            $dv->setAllowBlank(true);
            $dv->setShowDropDown(true);
            $dv->setFormula1($formula);
            $sheet->setDataValidation("{$kolom}5:{$kolom}2004", $dv);
        };

        $pasangDropdown('G', "'_pilihan'!\$A\$1:\$A\${$nJenis}");
        $pasangDropdown('H', "'_pilihan'!\$B\$1:\$B\${$nProgram}");
        $pasangDropdown('I', "'_pilihan'!\$C\$1:\$C\${$nAkun}");

        $spreadsheet->setActiveSheetIndex(0);

        return response()->streamDownload(function () use ($spreadsheet): void {
            $writer = new Xlsx($spreadsheet);
            $writer->save('php://output');
        }, 'template_verifikasi.xlsx', [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }
}
