<?php

namespace App\Exports;

use App\Models\DanaKelompok;
use Maatwebsite\Excel\Concerns\Export;
use Maatwebsite\Excel\Concerns\Exportable;
use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\WithColumnFormatting;
use Maatwebsite\Excel\Concerns\WithColumnWidths;
use Maatwebsite\Excel\Concerns\WithMultipleSheets;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithTitle;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Style\NumberFormat;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class TemplateImporCoaExport implements Export, WithMultipleSheets
{
    use Exportable;

    /**
     * @return list<object>
     */
    public function sheets(): array
    {
        return [
            new class implements FromArray, WithColumnFormatting, WithColumnWidths, WithStyles, WithTitle
            {
                public function title(): string
                {
                    return 'Template COA';
                }

                public function array(): array
                {
                    return [
                        ['kode', 'nama', 'kode_induk', 'tipe', 'sub_tipe', 'posisi_normal', 'kelompok_dana', 'kelompok_psak', 'kategori_arus_kas', 'bisa_diposting', 'urutan', 'keterangan'],
                        ['1101.10', 'Bank Syariah Indonesia Zakat', '1101', 'aset', 'bank', 'debit', 'ZAKAT', 'zakat', 'kas_setara_kas', 'ya', '65', 'Contoh akun kas/bank tambahan'],
                        ['5501.10', 'Beban Pelatihan Amil dan SDM', '5501', 'penyaluran_beban', 'beban_operasional_amil', 'debit', 'AMIL', 'amil', 'operasi', 'ya', '750', 'Contoh akun beban amil tambahan'],
                    ];
                }

                public function columnFormats(): array
                {
                    return [
                        'A' => NumberFormat::FORMAT_TEXT,
                        'C' => NumberFormat::FORMAT_TEXT,
                    ];
                }

                public function columnWidths(): array
                {
                    return [
                        'A' => 16,
                        'B' => 36,
                        'C' => 14,
                        'D' => 20,
                        'E' => 24,
                        'F' => 16,
                        'G' => 18,
                        'H' => 16,
                        'I' => 20,
                        'J' => 16,
                        'K' => 10,
                        'L' => 36,
                    ];
                }

                public function styles(Worksheet $sheet): ?array
                {
                    $sheet->getStyle('A1:L1')->getFont()->setBold(true);
                    $sheet->getStyle('A1:L1')->getFill()
                        ->setFillType(Fill::FILL_SOLID)
                        ->getStartColor()->setARGB('FFEAF0FF');

                    return null;
                }
            },
            new class implements FromArray, WithColumnWidths, WithStyles, WithTitle
            {
                public function title(): string
                {
                    return 'Panduan & Referensi';
                }

                public function array(): array
                {
                    $baris = [
                        ['PANDUAN IMPOR BAGAN AKUN (COA PSAK 109/409)', '', ''],
                        ['Kolom', 'Wajib / Opsional', 'Keterangan dan Format Nilai'],
                        ['kode', 'WAJIB', 'Kode akun unik (maks. 32 karakter, teks), misal 1101.10. Dipakai sebagai kunci pembaruan idempoten.'],
                        ['nama', 'WAJIB', 'Nama akun (maks. 160 karakter).'],
                        ['kode_induk', 'Opsional', 'Kode akun induk yang bukan akun detail (bisa_diposting = tidak). Kosongkan untuk akun level 1.'],
                        ['tipe', 'WAJIB', 'Pilih salah satu: aset, liabilitas, saldo_dana, penerimaan, penyaluran_beban.'],
                        ['sub_tipe', 'Opsional', 'Penanda klasifikasi laporan (kas, bank, piutang, beban_operasional_amil, dll).'],
                        ['posisi_normal', 'WAJIB', 'Pilih salah satu: debit atau kredit.'],
                        ['kelompok_dana', 'Opsional', 'Kode atau nama kelompok dana: ZAKAT, INFAK, DSKL, CSR, AMIL, NONHALAL.'],
                        ['kelompok_psak', 'Opsional', 'zakat, infak, amil, nonhalal, atau umum. Kosongkan untuk mengikuti kelompok_dana otomatis.'],
                        ['kategori_arus_kas', 'Opsional', 'operasi, investasi, pendanaan, atau kas_setara_kas.'],
                        ['bisa_diposting', 'Opsional', 'ya / tidak (default: ya). Akun induk yang memiliki anak harus diisi tidak.'],
                        ['urutan', 'Opsional', 'Bilangan bulat pengurutan tampil.'],
                        ['keterangan', 'Opsional', 'Catatan tambahan akun.'],
                        ['', '', ''],
                        ['DAFTAR KELOMPOK DANA TERSEDIA', '', ''],
                        ['Kode', 'Nama', 'Pemetaan PSAK 4 Kelompok'],
                    ];

                    foreach (DanaKelompok::where('aktif', true)->orderBy('id')->get() as $dk) {
                        $psak = match ($dk->kode) {
                            'ZAKAT' => 'zakat',
                            'INFAK', 'DSKL', 'CSR' => 'infak',
                            'AMIL' => 'amil',
                            'NONHALAL' => 'nonhalal',
                            default => 'umum',
                        };
                        $baris[] = [$dk->kode, $dk->nama, $psak];
                    }

                    return $baris;
                }

                public function columnWidths(): array
                {
                    return [
                        'A' => 24,
                        'B' => 24,
                        'C' => 76,
                    ];
                }

                public function styles(Worksheet $sheet): ?array
                {
                    $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(12);
                    $sheet->getStyle('A2:C2')->getFont()->setBold(true);
                    $sheet->getStyle('A16')->getFont()->setBold(true);
                    $sheet->getStyle('A17:C17')->getFont()->setBold(true);

                    return null;
                }
            },
        ];
    }
}
