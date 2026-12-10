<?php

namespace App\Exports;

use App\Models\Asnaf;
use App\Models\Desa;
use App\Models\Mustahik;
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

class TemplateImporMustahikExport implements Export, WithMultipleSheets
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
                    return 'Template Penerima Manfaat';
                }

                public function array(): array
                {
                    return [
                        [
                            'kode', 'jenis', 'nama', 'nik', 'telepon', 'kecamatan', 'desa', 'alamat',
                            'alamat_domisili', 'alamat_usaha',
                            'penanggung_jawab', 'nik_pj', 'jenis_kelamin_pj', 'kecamatan_pj', 'desa_pj', 'alamat_pj',
                            'mata_pencaharian', 'asnaf',
                        ],
                        [
                            '', 'perorangan', 'Siti Aminah', '3203014405850005', '081398765432', 'Cilaku', 'Sirnagalih',
                            'Kp. Pasir Hayam RT 02/03', 'Kp. Pasir Hayam RT 02/03', 'Pasar Induk Cianjur Blok B',
                            '', '', '', '', '', '',
                            'Pedagang', 'FAKIR,MISKIN',
                        ],
                        [
                            '', 'lembaga', 'DKM Masjid Al-Ikhlas', '', '085211223344', 'Cianjur', 'Solokpandan',
                            'Jl. KH Abdullah Bin Nuh No. 7', 'Jl. KH Abdullah Bin Nuh No. 7', '',
                            'Ust. Mansyur', '3203011505750001', 'L', 'Cianjur', 'Solokpandan', 'Kp. Solokpandan RT 01/01',
                            '', 'FISABILILLAH',
                        ],
                    ];
                }

                public function columnFormats(): array
                {
                    return [
                        'A' => NumberFormat::FORMAT_TEXT,
                        'D' => NumberFormat::FORMAT_TEXT,
                        'E' => NumberFormat::FORMAT_TEXT,
                        'L' => NumberFormat::FORMAT_TEXT,
                    ];
                }

                public function columnWidths(): array
                {
                    return [
                        'A' => 16,
                        'B' => 14,
                        'C' => 28,
                        'D' => 20,
                        'E' => 18,
                        'F' => 18,
                        'G' => 20,
                        'H' => 30,
                        'I' => 30,
                        'J' => 30,
                        'K' => 24,
                        'L' => 20,
                        'M' => 16,
                        'N' => 18,
                        'O' => 20,
                        'P' => 30,
                        'Q' => 22,
                        'R' => 24,
                    ];
                }

                public function styles(Worksheet $sheet): ?array
                {
                    $sheet->getStyle('A1:R1')->getFont()->setBold(true);
                    $sheet->getStyle('A1:R1')->getFill()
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
                    $asnafList = Asnaf::where('aktif', true)->orderBy('urutan')->get(['kode', 'nama']);
                    $baris = [
                        ['PANDUAN PENGISIAN TEMPLATE DATA PENERIMA MANFAAT', '', ''],
                        ['Kolom', 'Wajib / Opsional', 'Keterangan & Format'],
                        ['kode', 'Opsional', 'Kosongkan untuk kode otomatis (MST-TAHUN-XXXXX). Jika diisi, dipakai sebagai kunci pembaruan idempoten.'],
                        ['jenis', 'Opsional', 'Isi "perorangan" atau "lembaga" (default: perorangan).'],
                        ['nama', 'WAJIB', 'Nama lengkap penerima manfaat atau nama lembaga/yayasan (maks. 160 karakter).'],
                        ['nik', 'Opsional', 'Tepat 16 digit angka (format kolom teks agar tidak berubah menjadi notasi ilmiah).'],
                        ['telepon', 'Opsional', 'Nomor HP / WhatsApp / Telepon (hanya angka).'],
                        ['kecamatan', 'Disarankan', 'Nama kecamatan di Kabupaten Cianjur (wajib diisi bila nama desa sama dengan kecamatan lain).'],
                        ['desa', 'Opsional', 'Nama desa/kelurahan sesuai daftar referensi di bawah.'],
                        ['alamat', 'Opsional', 'Alamat KTP / Alamat lembaga (nama jalan, kampung, gang, RT/RW).'],
                        ['alamat_domisili', 'Opsional', 'Alamat domisili saat ini.'],
                        ['alamat_usaha', 'Opsional', 'Alamat usaha (khusus untuk penerima manfaat bidang Ekonomi).'],
                        ['penanggung_jawab', 'Opsional', 'Nama Ketua / Penanggung Jawab (khusus jenis lembaga).'],
                        ['nik_pj', 'Opsional', 'NIK Ketua / Penanggung Jawab lembaga (tepat 16 digit angka).'],
                        ['jenis_kelamin_pj', 'Opsional', 'Jenis kelamin Ketua / Penanggung Jawab lembaga ("L" atau "P").'],
                        ['kecamatan_pj', 'Opsional', 'Kecamatan tempat tinggal Ketua / Penanggung Jawab lembaga.'],
                        ['desa_pj', 'Opsional', 'Desa/kelurahan tempat tinggal Ketua / Penanggung Jawab lembaga.'],
                        ['alamat_pj', 'Opsional', 'Alamat jalan/kampung/gang Ketua / Penanggung Jawab lembaga.'],
                        ['mata_pencaharian', 'Opsional', 'Pilihan baku: '.implode(', ', Mustahik::OPSI_MATA_PENCAHARIAN).'. Nilai lain otomatis dicatat sebagai Lainnya.'],
                        ['asnaf', 'Opsional', 'Kode atau nama asnaf dipisah koma (misal: FAKIR,MISKIN).'],
                        ['', '', ''],
                        ['REFERENSI ASNAF', '', ''],
                        ['Kode Asnaf', 'Nama Asnaf', ''],
                    ];

                    foreach ($asnafList as $asnaf) {
                        $baris[] = [$asnaf->kode, $asnaf->nama, ''];
                    }

                    $baris[] = ['', '', ''];
                    $baris[] = ['REFERENSI MATA PENCAHARIAN', '', ''];
                    foreach (Mustahik::OPSI_MATA_PENCAHARIAN as $mp) {
                        $baris[] = [$mp, '', ''];
                    }

                    $baris[] = ['', '', ''];
                    $baris[] = ['REFERENSI WILAYAH KABUPATEN CIANJUR', '', ''];
                    $baris[] = ['Kecamatan', 'Desa / Kelurahan', ''];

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
                        'C' => 78,
                    ];
                }

                public function styles(Worksheet $sheet): ?array
                {
                    $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(12);
                    $sheet->getStyle('A2:C2')->getFont()->setBold(true);
                    $sheet->getStyle('A22:B23')->getFont()->setBold(true);

                    return null;
                }
            },
        ];
    }
}
