<?php

namespace App\Services\Keuangan\Bku;

use App\Models\BkuNota;
use App\Models\BkuSetting;

class BkuReferensi
{
    public const BANK_OPTIONS = [
        'BJB - 14 00 01 0006393',
        'BRI - 0105 01 000270 30 8',
        'BPR - 201001000069658',
        'BSM 1 - 7006720727',
        'BMI 1 - 1410033475',
        'BRIS 1 - 1000296585',
        'BMI 2 - 1410033478',
        'BSM 3 - 8318318318',
        'BJBS 1 - 5030102000111',
        'BNIS 1 - 9255349100',
        'BJBS 3 - 5030102000262',
        'BNIS 2 - 7154944723',
        'BSM 2 - 7121554358',
        'BJBS 2 - 5030206017406',
    ];

    public const JENIS_DANA_DEBIT = [
        'Dana Zakat',
        'Dana Infaq',
        'Dana Sedekah',
        'Dana Fidyah',
    ];

    public const JENIS_DANA_KREDIT_FORM = [
        'Amil',
    ];

    public const JENIS_DANA_FILTER = [
        'Zakat',
        'Infak Terikat',
        'Infak/Sedekah',
        'Amil',
        'DSKL',
    ];

    public const PROGRAM_KREDIT = [
        'PEGAWAI',
        'HAK AMIL UPZ',
        'SOSIALIASI-EDUKASI',
        'TALI',
        'PEMELIHARAAN AKTIVA',
        'PERJALANAN DINAS',
        'ADMINISTRASI UMUM',
        'PENGADAAN',
        'PINDAH BUKU',
    ];

    public const PROGRAM_VERIFIKASI = [
        'Kemanusiaan',
        'Kesehatan',
        'Pendidikan',
        'Ekonomi',
        'Dakwah-Advokasi',
        'Pegawai',
        'Hak Amil UPZ',
        'Sosialisasi-Edukasi',
        'TALI',
        'Pemeliharaan Aktiva',
        'Perjalanan Dinas',
        'Administrasi Umum',
        'Pengadaan',
    ];

    public const BIDANG_KREDIT = [
        'PENGUMPULAN UPZ',
        'PENGUMPULAN RITEL',
        'PENDISTRIBUSIAN',
        'PENDAYAGUNAAN',
        'PKP',
        'SDM DAN UMUM',
    ];

    public const ASNAF_LIST = [
        'Fakir',
        'Miskin',
        'Amil',
        'Muallaf',
        'Riqob',
        'Ghorimin',
        'Fisabilillah',
        'Ibnusabil',
    ];

    public const AKUN_KREDIT_GRUP = [
        '4A. PEGAWAI' => [
            ['value' => 'Beban Gaji/Ujroh', 'label' => 'Beban Gaji/Ujroh'],
            ['value' => 'Beban Tunjangan Makan dan Minum', 'label' => 'Beban Tunjangan Makan dan Minum'],
            ['value' => 'Beban Tunjangan Kinerja', 'label' => 'Beban Tunjangan Kinerja'],
            ['value' => 'Beban Tunjangan Hari Raya', 'label' => 'Beban Tunjangan Hari Raya'],
            ['value' => 'Beban Insentif Lembur', 'label' => 'Beban Insentif Lembur'],
            ['value' => 'Beban Bantuan Sukacita', 'label' => 'Beban Bantuan Sukacita'],
            ['value' => 'Beban Bantuan Dukacita', 'label' => 'Beban Bantuan Dukacita'],
            ['value' => 'Beban Pelatihan Amil', 'label' => 'Beban Pelatihan Amil'],
            ['value' => 'Beban Pembinaan/Ghatering', 'label' => 'Beban Pembinaan/Ghatering'],
        ],
        '4B. HAK AMIL UPZ' => [
            ['value' => 'Beban Penyaluran Zakat Melalui Mitra', 'label' => 'Beban Penyaluran Zakat Melalui Mitra'],
            ['value' => 'Beban Penyaluran Infak Terikat Melalui Mitra', 'label' => 'Beban Penyaluran Infak Terikat Melalui Mitra'],
            ['value' => 'Beban Penyaluran Infak Tidak Terikat Melalui Mitra', 'label' => 'Beban Penyaluran Infak Tidak Terikat Melalui Mitra'],
        ],
        '4C. SOSIALISASI-EDUKASI' => [
            ['value' => 'Beban Kegiatan Pengumpulan Ritel', 'label' => 'Beban Kegiatan Pengumpulan Ritel'],
            ['value' => 'Beban Kegiatan Pengumpulan UPZ', 'label' => 'Beban Kegiatan Pengumpulan UPZ'],
            ['value' => 'Beban Layanan Muzaki', 'label' => 'Beban Layanan Muzaki'],
            ['value' => 'Beban Iklan dan Publikasi Media', 'label' => 'Beban Iklan dan Publikasi Media'],
        ],
        '4D. TALI' => [
            ['value' => 'Beban Telpon/Pulsa/Komunikasi', 'label' => 'Beban Telpon/Pulsa/Komunikasi'],
            ['value' => 'Beban Air', 'label' => 'Beban Air'],
            ['value' => 'Beban Listrik', 'label' => 'Beban Listrik'],
            ['value' => 'Beban Internet', 'label' => 'Beban Internet'],
        ],
        '4E. PEMELIHARAAN AKTIVA' => [
            ['value' => 'Beban Pemeliharaan Kendaraan', 'label' => 'Beban Pemeliharaan Kendaraan'],
            ['value' => 'Beban Pemeliharaan Gedung', 'label' => 'Beban Pemeliharaan Gedung'],
            ['value' => 'Beban Pemeliharaan Peralatan', 'label' => 'Beban Pemeliharaan Peralatan'],
            ['value' => 'Beban Pemeliharaan Server (Lisensi)', 'label' => 'Beban Pemeliharaan Server (Lisensi)'],
        ],
        '4F. PERJALANAN DINAS' => [
            ['value' => 'Beban Perjalanan Dinas dalam Kota', 'label' => 'Beban Perjalanan Dinas dalam Kota'],
            ['value' => 'Beban Perjalanan Dinas Luar Kota', 'label' => 'Beban Perjalanan Dinas Luar Kota'],
        ],
        '4G. ADMINISTRASI DAN UMUM' => [
            ['value' => 'Beban Konsumsi', 'label' => 'Beban Konsumsi'],
            ['value' => 'Beban BBM/Parkir', 'label' => 'Beban BBM/Parkir'],
            ['value' => 'Beban Perlengkapan Kantor', 'label' => 'Beban Perlengkapan Kantor'],
            ['value' => 'Beban Rumah Tangga', 'label' => 'Beban Rumah Tangga'],
            ['value' => 'Beban Publikasi dan Langganan', 'label' => 'Beban Publikasi dan Langganan'],
            ['value' => 'Beban Cetak dan Penggandaan', 'label' => 'Beban Cetak dan Penggandaan'],
            ['value' => 'Beban Audit', 'label' => 'Beban Audit'],
            ['value' => 'Beban Seragam', 'label' => 'Beban Seragam'],
            ['value' => 'Beban ATK', 'label' => 'Beban ATK'],
            ['value' => 'Beban Rapat', 'label' => 'Beban Rapat'],
            ['value' => 'Beban Administrasi Bank', 'label' => 'Beban Administrasi Bank'],
            ['value' => 'Beban Kegiatan dan Kordinasi', 'label' => 'Beban Kegiatan dan Kordinasi'],
            ['value' => 'Beban Sewa', 'label' => 'Beban Sewa'],
        ],
        '4H. PENGADAAN' => [
            ['value' => 'Pengadaan Bangunan', 'label' => 'Bangunan'],
            ['value' => 'Pengadaan Kendaraan', 'label' => 'Kendaraan'],
            ['value' => 'Pengadaan Peralatan', 'label' => 'Peralatan'],
        ],
        '5A. PIUTANG' => [
            ['value' => 'Piutang Qardul Hasan Amil', 'label' => 'Piutang Qardul Hasan Amil'],
            ['value' => 'Piutang Qardul Hasan Non Amil', 'label' => 'Piutang Qardul Hasan Non Amil'],
        ],
    ];

    public const AKUN_VERIFIKASI_LIST = [
        'Penyaluran Zakat - Fakir',
        'Penyaluran Zakat - Miskin',
        'Penyaluran Zakat - Muallaf',
        'Penyaluran Zakat - Gharimin',
        'Penyaluran Zakat - Fisabilillah',
        'Penyaluran Zakat - Ibnu Sabil',
        'Penyaluran Infak Terikat - Kemanusiaan',
        'Penyaluran Infak Terikat - Ekonomi',
        'Penyaluran Infak Terikat - Khusus',
        'Penyaluran Infak Tidak Terikat - Kemanusiaan',
        'Penyaluran Infak Tidak Terikat - Kesehatan',
        'Penyaluran Infak Tidak Terikat - Pendidikan',
        'Penyaluran Infak Tidak Terikat - Ekonomi',
        'Penyaluran Infak Tidak Terikat - Dakwah-Advokasi',
        'Beban Gaji/Ujroh',
        'Beban Tunjangan Makan dan Minum',
        'Beban Tunjangan Kinerja',
        'Beban Tunjangan Hari Raya',
        'Beban Insentif Lembur',
        'Beban Bantuan Sukacita',
        'Beban Bantuan Dukacita',
        'Beban Pelatihan Amil',
        'Beban Pembinaan/Ghatering',
        'Beban Penyaluran Zakat Melalui Mitra',
        'Beban Penyaluran Infak Terikat Melalui Mitra',
        'Beban Penyaluran Infak Tidak Terikat Melalui Mitra',
        'Beban Kegiatan Pengumpulan Ritel',
        'Beban Kegiatan Pengumpulan UPZ',
        'Beban Layanan Muzaki',
        'Beban Iklan dan Publikasi Media',
        'Beban Telpon/Pulsa/Komunikasi',
        'Beban Air',
        'Beban Listrik',
        'Beban Internet',
        'Beban Pemeliharaan Kendaraan',
        'Beban Pemeliharaan Gedung',
        'Beban Pemeliharaan Peralatan',
        'Beban Pemeliharaan Server (Lisensi)',
        'Beban Perjalanan Dinas dalam Kota',
        'Beban Perjalanan Dinas Luar Kota',
        'Beban Konsumsi',
        'Beban BBM/Parkir',
        'Beban Perlengkapan Kantor',
        'Beban Rumah Tangga',
        'Beban Publikasi dan Langganan',
        'Beban Cetak dan Penggandaan',
        'Beban Audit',
        'Beban Seragam',
        'Beban ATK',
        'Beban Rapat',
        'Beban Administrasi Bank',
        'Beban Kegiatan dan Kordinasi',
        'Beban Sewa',
        'Pengadaan Bangunan',
        'Pengadaan Kendaraan',
        'Pengadaan Peralatan',
        'Piutang Qardul Hasan Amil',
        'Piutang Qardul Hasan Non Amil',
    ];

    public const PECAHAN_KERTAS = [
        ['kolom' => 'kertas_100000', 'nominal' => 100000, 'label' => 'Rp 100.000'],
        ['kolom' => 'kertas_50000', 'nominal' => 50000, 'label' => 'Rp 50.000'],
        ['kolom' => 'kertas_20000', 'nominal' => 20000, 'label' => 'Rp 20.000'],
        ['kolom' => 'kertas_10000', 'nominal' => 10000, 'label' => 'Rp 10.000'],
        ['kolom' => 'kertas_5000', 'nominal' => 5000, 'label' => 'Rp 5.000'],
        ['kolom' => 'kertas_2000', 'nominal' => 2000, 'label' => 'Rp 2.000'],
        ['kolom' => 'kertas_1000', 'nominal' => 1000, 'label' => 'Rp 1.000'],
    ];

    public const PECAHAN_LOGAM = [
        ['kolom' => 'logam_1000', 'nominal' => 1000, 'label' => 'Rp 1.000'],
        ['kolom' => 'logam_500', 'nominal' => 500, 'label' => 'Rp 500'],
        ['kolom' => 'logam_200', 'nominal' => 200, 'label' => 'Rp 200'],
        ['kolom' => 'logam_100', 'nominal' => 100, 'label' => 'Rp 100'],
        ['kolom' => 'logam_50', 'nominal' => 50, 'label' => 'Rp 50'],
    ];

    /**
     * @return array<string, mixed>
     */
    public static function pencairanDefaults(): array
    {
        return [
            'nota' => 'Khusus',
            'untuk' => 'Yth. Bapak Ketua BAZNAS Kabupaten Cianjur',
            'dari' => 'Bagian Keuangan PKP BAZNAS Kab. Cianjur',
            'lampiran' => "1. Rekap Saldo\n2. Rekap Pengeluaran",
            'perihal' => 'Permohonan Pencairan dan Penandatanganan Cek',
            'catatan' => '',
            'diajukan_oleh' => 'Nadya Hardiyanti',
            'diperiksa' => 'Deri Choliludin',
            'diketahui' => 'H.M.Ichsan SE',
            'disetujui' => 'KH. Deny Saeful Rohman',
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public static function notaConfig(string $jenis): array
    {
        return match ($jenis) {
            BkuNota::JENIS_MAMIN => [
                'jenis' => BkuNota::JENIS_MAMIN,
                'judul' => 'Nota Mamin',
                'subjudul' => 'Form pengajuan permohonan dana (tunjangan makan minum). Klik Salin pada nota bulan lalu untuk membuat nota bulan ini.',
                'daftar_judul' => 'Daftar Nota Mamin',
                'placeholder_perkiraan' => 'Nama perkiraan, mis. Tunjangan Mamin',
                'kegiatan_prefix' => 'Tunjangan Kinerja dan tunjangan Makan dan Minum Amil Pelaksana bulan ',
                'pakai_bulan_lalu' => false,
                'klik_baris' => 'edit',
                'defaults' => [
                    'nama' => 'Nadya Hardiyanti',
                    'jabatan' => 'Pelaksana',
                    'divisi' => 'PKP',
                    'asnaf' => 'Amil',
                    'sumber_dana' => 'Amil',
                    'diperiksa_nama' => 'Deri Choliludin',
                    'diperiksa_jabatan' => 'Kabag PKP',
                    'mengetahui1_nama' => 'H.Ayi Mamduh S.Ag.,M.Pd',
                    'mengetahui1_jabatan' => 'Waka SAU',
                    'mengetahui2_nama' => 'H. Muh. Ichsan, SE',
                    'mengetahui2_jabatan' => 'Waka PKP',
                    'disetujui_nama' => 'H. Deny Saeful Rohman',
                    'disetujui_jabatan' => 'Ketua',
                    'pengaju_nama' => 'Nadya Hardiyanti',
                    'pengaju_jabatan' => 'Pelaksana',
                    'items' => [
                        ['nama_perkiraan' => 'Tunjangan Kinerja', 'harga_satuan' => '', 'jumlah' => 1, 'satuan' => 'Paket'],
                        ['nama_perkiraan' => 'Tunjangan Mamin', 'harga_satuan' => '', 'jumlah' => 1, 'satuan' => 'Paket'],
                    ],
                ],
            ],
            BkuNota::JENIS_PENDAMPING => [
                'jenis' => BkuNota::JENIS_PENDAMPING,
                'judul' => 'Nota Pendamping',
                'subjudul' => 'Form pengajuan permohonan dana (operasional pendampingan program). Klik baris untuk mencetak, atau centang untuk Ubah/Salin.',
                'daftar_judul' => 'Daftar Nota Pendamping',
                'placeholder_perkiraan' => 'Nama perkiraan, mis. Pendamping',
                'kegiatan_prefix' => 'Operasional Pendampingan Program BAZNAS bulan ',
                'pakai_bulan_lalu' => true,
                'klik_baris' => 'cetak',
                'defaults' => [
                    'nama' => 'Nadya Hardiyanti',
                    'jabatan' => 'Pelaksana',
                    'divisi' => 'PKP',
                    'asnaf' => 'Fisabilillah',
                    'sumber_dana' => 'Zakat',
                    'diperiksa_nama' => 'Deri Choliluddin',
                    'diperiksa_jabatan' => 'Kabag PKP',
                    'mengetahui1_nama' => 'H. Muhammad Toha, S.Ag.,M.Pd.I',
                    'mengetahui1_jabatan' => 'Waka Pendis & Pendag',
                    'mengetahui2_nama' => 'H. Muh. Ichsan, SE',
                    'mengetahui2_jabatan' => 'Waka PKP',
                    'disetujui_nama' => 'H. Deny Saeful Rohman',
                    'disetujui_jabatan' => 'Ketua',
                    'pengaju_nama' => 'Nadya Hardiyanti',
                    'pengaju_jabatan' => 'Pelaksana',
                    'items' => [
                        ['nama_perkiraan' => 'Pendamping', 'harga_satuan' => '', 'jumlah' => 1, 'satuan' => 'Paket'],
                    ],
                ],
            ],
            default => [
                'jenis' => BkuNota::JENIS_GAJI,
                'judul' => 'Nota Gaji',
                'subjudul' => 'Form pengajuan permohonan dana (honorarium / gaji). Klik Salin pada nota bulan lalu untuk membuat nota bulan ini.',
                'daftar_judul' => 'Daftar Nota Gaji',
                'placeholder_perkiraan' => 'Nama perkiraan, mis. Pimpinan / Pelaksana',
                'kegiatan_prefix' => 'Honorarium Pimpinan dan Amil Pelaksana bulan ',
                'pakai_bulan_lalu' => false,
                'klik_baris' => 'edit',
                'defaults' => [
                    'nama' => 'Nadya Hardiyanti',
                    'jabatan' => 'Pelaksana',
                    'divisi' => 'PKP',
                    'asnaf' => 'Amil',
                    'sumber_dana' => 'Amil',
                    'diperiksa_nama' => 'Deri Choliludin',
                    'diperiksa_jabatan' => 'Kabag PKP',
                    'mengetahui1_nama' => 'H.Ayi Mamduh S.Ag.,M.Pd',
                    'mengetahui1_jabatan' => 'Waka SAU',
                    'mengetahui2_nama' => 'H. Muh. Ichsan, SE',
                    'mengetahui2_jabatan' => 'Waka PKP',
                    'disetujui_nama' => 'H. Deny Saeful Rohman',
                    'disetujui_jabatan' => 'Ketua',
                    'pengaju_nama' => 'Nadya Hardiyanti',
                    'pengaju_jabatan' => 'Pelaksana',
                    'items' => [
                        ['nama_perkiraan' => 'Pimpinan', 'harga_satuan' => '', 'jumlah' => 1, 'satuan' => 'Paket'],
                        ['nama_perkiraan' => 'Pelaksana', 'harga_satuan' => '', 'jumlah' => 1, 'satuan' => 'Paket'],
                    ],
                ],
            ],
        };
    }

    /**
     * @return array<string, string>
     */
    public static function penandatanganCashOpname(): array
    {
        return [
            'diperiksa_nama' => BkuSetting::nilai('ttd_diperiksa_nama', 'Deri Choliludin'),
            'diperiksa_jabatan' => BkuSetting::nilai('ttd_diperiksa_jabatan', 'Kabag KP'),
            'dibuat_nama' => BkuSetting::nilai('ttd_dibuat_nama', 'Nadya Hardiyanti'),
            'dibuat_jabatan' => BkuSetting::nilai('ttd_dibuat_jabatan', 'Staf Pelaksana Bag. Keuangan'),
            'mengetahui_nama' => BkuSetting::nilai('ttd_mengetahui_nama', 'H. Muhammad Ichsan'),
            'mengetahui_jabatan' => BkuSetting::nilai('ttd_mengetahui_jabatan', 'Waka III'),
        ];
    }

    public static function petugasKwitansi(): string
    {
        return BkuSetting::nilai('kwitansi_petugas', 'Nadya Hardiyanti');
    }

    public static function kabagSlipGaji(): string
    {
        return BkuSetting::nilai('slip_gaji_kabag_nama', 'Deri Choliludin');
    }
}
