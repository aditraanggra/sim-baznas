<?php

namespace App\Exports;

use App\Models\Desa;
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

class TemplateImporMuzakkiExport implements Export, WithMultipleSheets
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
                    return 'Template Muzakki';
                }

                public function array(): array
                {
                    return [
                        ['kode', 'npwz', 'jenis', 'nama', 'jenis_kelamin', 'nik', 'npwp', 'telepon', 'email', 'kecamatan', 'desa', 'alamat'],
                        ['', '320300010001', 'perorangan', 'H. Ahmad Subhan', 'L', '3203011205800001', '', '081234567890', 'ahmad@contoh.id', 'Cilaku', 'Sirnagalih', 'Kp. Pasir Hayam RT 01/02'],
                        ['', '320300010002', 'lembaga', 'PT Berkah Cianjur Mandiri', '', '', '0123456789012000', '0263261234', 'keuangan@berkah.id', 'Cianjur', 'Pamoyanan', 'Jl. Siti Jenab No. 15'],
                    ];
                }

                public function columnFormats(): array
                {
                    return [
                        'A' => NumberFormat::FORMAT_TEXT,
                        'B' => NumberFormat::FORMAT_TEXT,
                        'F' => NumberFormat::FORMAT_TEXT,
                        'G' => NumberFormat::FORMAT_TEXT,
                        'H' => NumberFormat::FORMAT_TEXT,
                    ];
                }

                public function columnWidths(): array
                {
                    return [
                        'A' => 16,
                        'B' => 18,
                        'C' => 14,
                        'D' => 28,
                        'E' => 14,
                        'F' => 20,
                        'G' => 20,
                        'H' => 18,
                        'I' => 24,
                        'J' => 18,
                        'K' => 20,
                        'L' => 34,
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
                        ['PANDUAN PENGISIAN TEMPLATE DATA MUZAKKI', '', ''],
                        ['Kolom', 'Wajib / Opsional', 'Keterangan & Format'],
                        ['kode', 'Opsional', 'Kosongkan untuk kode otomatis (MZK-TAHUN-XXXXX). Jika diisi, dipakai sebagai kunci pembaruan idempoten.'],
                        ['npwz', 'Opsional', 'Nomor Pokok Wajib Zakat (teks). Dipakai juga untuk mencocokkan data saat impor ulang.'],
                        ['jenis', 'Opsional', 'Isi "perorangan" atau "lembaga" (default: perorangan).'],
                        ['nama', 'WAJIB', 'Nama lengkap muzakki atau nama lembaga/instansi (maks. 160 karakter).'],
                        ['jenis_kelamin', 'Opsional', 'Khusus perorangan: "L" (Laki-laki) atau "P" (Perempuan). Kosongkan untuk lembaga.'],
                        ['nik', 'Opsional', 'Tepat 16 digit angka (format kolom teks agar tidak berubah menjadi notasi ilmiah).'],
                        ['npwp', 'Opsional', 'Nomor NPWP muzakki atau lembaga.'],
                        ['telepon', 'Opsional', 'Nomor HP / WhatsApp / Telepon kantor.'],
                        ['email', 'Opsional', 'Alamat surel valid.'],
                        ['kecamatan', 'Disarankan', 'Nama kecamatan di Kabupaten Cianjur (wajib diisi bila nama desa sama dengan kecamatan lain).'],
                        ['desa', 'Opsional', 'Nama desa/kelurahan sesuai daftar referensi di bawah.'],
                        ['alamat', 'Opsional', 'Alamat lengkap jalan, kampung, RT/RW.'],
                        ['', '', ''],
                        ['REFERENSI WILAYAH KABUPATEN CIANJUR', '', ''],
                        ['Kecamatan', 'Desa / Kelurahan', ''],
                    ];

                    $desaList = Desa::with('kecamatan:id,nama')
                        ->where('aktif', true)
                        ->orderBy('kecamatan_id')
                        ->orderBy('nama')
                        ->get();

                    foreach ($desaList as $desa) {
                        $baris[] = [$desa->kecamatan?->nama ?? '-', $desa->nama, ''];
                    }

                    return $baris;
                }

                public function columnWidths(): array
                {
                    return [
                        'A' => 24,
                        'B' => 26,
                        'C' => 76,
                    ];
                }

                public function styles(Worksheet $sheet): ?array
                {
                    $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(12);
                    $sheet->getStyle('A2:C2')->getFont()->setBold(true);
                    $sheet->getStyle('A16')->getFont()->setBold(true);
                    $sheet->getStyle('A17:B17')->getFont()->setBold(true);

                    return null;
                }
            },
        ];
    }
}
