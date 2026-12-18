<?php

namespace Database\Seeders;

use App\Models\Coa;
use App\Models\DanaKelompok;
use App\Models\KategoriAset;
use App\Models\KeuanganPengaturan;
use App\Models\RekeningBank;
use App\Models\SumberDana;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class CoaPsak109Seeder extends Seeder
{
    public function run(): void
    {
        if (DanaKelompok::count() === 0) {
            $this->call(MasterDanaSeeder::class);
        }

        if (RekeningBank::count() === 0) {
            $this->call(MasterOperasionalSeeder::class);
        }

        if (KategoriAset::count() === 0) {
            $this->call(AsetMasterSeeder::class);
        }

        DB::transaction(function (): void {
            $kelompokIds = DanaKelompok::query()->pluck('id', 'kode')->all();

            $daftarCoa = [
                // 1 - ASET
                ['kode' => '1', 'nama' => 'Aset', 'parent' => null, 'level' => 1, 'tipe' => 'aset', 'sub_tipe' => null, 'posisi' => 'debit', 'kelompok' => null, 'psak' => 'umum', 'arus_kas' => null, 'posting' => false],
                ['kode' => '1101', 'nama' => 'Kas dan Setara Kas', 'parent' => '1', 'level' => 2, 'tipe' => 'aset', 'sub_tipe' => 'kas_bank', 'posisi' => 'debit', 'kelompok' => null, 'psak' => 'umum', 'arus_kas' => 'kas_setara_kas', 'posting' => false],
                ['kode' => '1101.01', 'nama' => 'Kas Tunai Bendahara', 'parent' => '1101', 'level' => 3, 'tipe' => 'aset', 'sub_tipe' => 'kas', 'posisi' => 'debit', 'kelompok' => null, 'psak' => 'umum', 'arus_kas' => 'kas_setara_kas', 'posting' => true],
                ['kode' => '1101.02', 'nama' => 'Bank Syariah Zakat', 'parent' => '1101', 'level' => 3, 'tipe' => 'aset', 'sub_tipe' => 'bank', 'posisi' => 'debit', 'kelompok' => 'ZAKAT', 'psak' => 'zakat', 'arus_kas' => 'kas_setara_kas', 'posting' => true],
                ['kode' => '1101.03', 'nama' => 'Bank Syariah Infak/Sedekah', 'parent' => '1101', 'level' => 3, 'tipe' => 'aset', 'sub_tipe' => 'bank', 'posisi' => 'debit', 'kelompok' => 'INFAK', 'psak' => 'infak', 'arus_kas' => 'kas_setara_kas', 'posting' => true],
                ['kode' => '1101.04', 'nama' => 'Bank Syariah DSKL/CSR', 'parent' => '1101', 'level' => 3, 'tipe' => 'aset', 'sub_tipe' => 'bank', 'posisi' => 'debit', 'kelompok' => 'DSKL', 'psak' => 'infak', 'arus_kas' => 'kas_setara_kas', 'posting' => true],
                ['kode' => '1101.05', 'nama' => 'Bank Operasional Amil', 'parent' => '1101', 'level' => 3, 'tipe' => 'aset', 'sub_tipe' => 'bank', 'posisi' => 'debit', 'kelompok' => 'AMIL', 'psak' => 'amil', 'arus_kas' => 'kas_setara_kas', 'posting' => true],
                ['kode' => '1101.09', 'nama' => 'Rekening Penampung Dana Nonhalal', 'parent' => '1101', 'level' => 3, 'tipe' => 'aset', 'sub_tipe' => 'bank', 'posisi' => 'debit', 'kelompok' => 'NONHALAL', 'psak' => 'nonhalal', 'arus_kas' => 'kas_setara_kas', 'posting' => true],

                ['kode' => '1102', 'nama' => 'Piutang dan Uang Muka', 'parent' => '1', 'level' => 2, 'tipe' => 'aset', 'sub_tipe' => 'piutang', 'posisi' => 'debit', 'kelompok' => null, 'psak' => 'umum', 'arus_kas' => 'operasi', 'posting' => false],
                ['kode' => '1102.01', 'nama' => 'Piutang Penyaluran Bergulir', 'parent' => '1102', 'level' => 3, 'tipe' => 'aset', 'sub_tipe' => 'piutang', 'posisi' => 'debit', 'kelompok' => 'INFAK', 'psak' => 'infak', 'arus_kas' => 'operasi', 'posting' => true],
                ['kode' => '1102.02', 'nama' => 'Uang Muka Kegiatan Amil', 'parent' => '1102', 'level' => 3, 'tipe' => 'aset', 'sub_tipe' => 'piutang', 'posisi' => 'debit', 'kelompok' => 'AMIL', 'psak' => 'amil', 'arus_kas' => 'operasi', 'posting' => true],
                ['kode' => '1102.03', 'nama' => 'Uang Muka Penyaluran Dana ZIS', 'parent' => '1102', 'level' => 3, 'tipe' => 'aset', 'sub_tipe' => 'piutang', 'posisi' => 'debit', 'kelompok' => null, 'psak' => 'umum', 'arus_kas' => 'operasi', 'posting' => true],

                ['kode' => '1201', 'nama' => 'Aset Tetap dan Aset Kelolaan', 'parent' => '1', 'level' => 2, 'tipe' => 'aset', 'sub_tipe' => 'aset_tetap_kelolaan', 'posisi' => 'debit', 'kelompok' => 'AMIL', 'psak' => 'amil', 'arus_kas' => 'investasi', 'posting' => false],
                ['kode' => '1201.01', 'nama' => 'Aset Peralatan Kantor', 'parent' => '1201', 'level' => 3, 'tipe' => 'aset', 'sub_tipe' => 'aset_tetap_kelolaan', 'posisi' => 'debit', 'kelompok' => 'AMIL', 'psak' => 'amil', 'arus_kas' => 'investasi', 'posting' => true],
                ['kode' => '1201.02', 'nama' => 'Aset Elektronik dan TI', 'parent' => '1201', 'level' => 3, 'tipe' => 'aset', 'sub_tipe' => 'aset_tetap_kelolaan', 'posisi' => 'debit', 'kelompok' => 'AMIL', 'psak' => 'amil', 'arus_kas' => 'investasi', 'posting' => true],
                ['kode' => '1201.03', 'nama' => 'Aset Mebel dan Furnitur', 'parent' => '1201', 'level' => 3, 'tipe' => 'aset', 'sub_tipe' => 'aset_tetap_kelolaan', 'posisi' => 'debit', 'kelompok' => 'AMIL', 'psak' => 'amil', 'arus_kas' => 'investasi', 'posting' => true],
                ['kode' => '1201.04', 'nama' => 'Aset Kendaraan Operasional', 'parent' => '1201', 'level' => 3, 'tipe' => 'aset', 'sub_tipe' => 'aset_tetap_kelolaan', 'posisi' => 'debit', 'kelompok' => 'AMIL', 'psak' => 'amil', 'arus_kas' => 'investasi', 'posting' => true],
                ['kode' => '1201.05', 'nama' => 'Aset Gedung dan Bangunan', 'parent' => '1201', 'level' => 3, 'tipe' => 'aset', 'sub_tipe' => 'aset_tetap_kelolaan', 'posisi' => 'debit', 'kelompok' => 'AMIL', 'psak' => 'amil', 'arus_kas' => 'investasi', 'posting' => true],
                ['kode' => '1201.06', 'nama' => 'Aset Inventaris Lainnya', 'parent' => '1201', 'level' => 3, 'tipe' => 'aset', 'sub_tipe' => 'aset_tetap_kelolaan', 'posisi' => 'debit', 'kelompok' => 'AMIL', 'psak' => 'amil', 'arus_kas' => 'investasi', 'posting' => true],
                ['kode' => '1201.07', 'nama' => 'Aset Tanah', 'parent' => '1201', 'level' => 3, 'tipe' => 'aset', 'sub_tipe' => 'aset_tetap_kelolaan', 'posisi' => 'debit', 'kelompok' => 'AMIL', 'psak' => 'amil', 'arus_kas' => 'investasi', 'posting' => true],

                ['kode' => '1202', 'nama' => 'Akumulasi Penyusutan Aset', 'parent' => '1', 'level' => 2, 'tipe' => 'aset', 'sub_tipe' => 'akumulasi_penyusutan', 'posisi' => 'kredit', 'kelompok' => 'AMIL', 'psak' => 'amil', 'arus_kas' => null, 'posting' => false],
                ['kode' => '1202.01', 'nama' => 'Akumulasi Penyusutan Peralatan Kantor', 'parent' => '1202', 'level' => 3, 'tipe' => 'aset', 'sub_tipe' => 'akumulasi_penyusutan', 'posisi' => 'kredit', 'kelompok' => 'AMIL', 'psak' => 'amil', 'arus_kas' => null, 'posting' => true],
                ['kode' => '1202.02', 'nama' => 'Akumulasi Penyusutan Elektronik dan TI', 'parent' => '1202', 'level' => 3, 'tipe' => 'aset', 'sub_tipe' => 'akumulasi_penyusutan', 'posisi' => 'kredit', 'kelompok' => 'AMIL', 'psak' => 'amil', 'arus_kas' => null, 'posting' => true],
                ['kode' => '1202.03', 'nama' => 'Akumulasi Penyusutan Mebel dan Furnitur', 'parent' => '1202', 'level' => 3, 'tipe' => 'aset', 'sub_tipe' => 'akumulasi_penyusutan', 'posisi' => 'kredit', 'kelompok' => 'AMIL', 'psak' => 'amil', 'arus_kas' => null, 'posting' => true],
                ['kode' => '1202.04', 'nama' => 'Akumulasi Penyusutan Kendaraan Operasional', 'parent' => '1202', 'level' => 3, 'tipe' => 'aset', 'sub_tipe' => 'akumulasi_penyusutan', 'posisi' => 'kredit', 'kelompok' => 'AMIL', 'psak' => 'amil', 'arus_kas' => null, 'posting' => true],
                ['kode' => '1202.05', 'nama' => 'Akumulasi Penyusutan Gedung dan Bangunan', 'parent' => '1202', 'level' => 3, 'tipe' => 'aset', 'sub_tipe' => 'akumulasi_penyusutan', 'posisi' => 'kredit', 'kelompok' => 'AMIL', 'psak' => 'amil', 'arus_kas' => null, 'posting' => true],
                ['kode' => '1202.06', 'nama' => 'Akumulasi Penyusutan Inventaris Lainnya', 'parent' => '1202', 'level' => 3, 'tipe' => 'aset', 'sub_tipe' => 'akumulasi_penyusutan', 'posisi' => 'kredit', 'kelompok' => 'AMIL', 'psak' => 'amil', 'arus_kas' => null, 'posting' => true],

                // 2 - LIABILITAS
                ['kode' => '2', 'nama' => 'Liabilitas', 'parent' => null, 'level' => 1, 'tipe' => 'liabilitas', 'sub_tipe' => null, 'posisi' => 'kredit', 'kelompok' => null, 'psak' => 'umum', 'arus_kas' => null, 'posting' => false],
                ['kode' => '2101', 'nama' => 'Utang Penyaluran dan Titipan', 'parent' => '2', 'level' => 2, 'tipe' => 'liabilitas', 'sub_tipe' => 'utang_penyaluran', 'posisi' => 'kredit', 'kelompok' => null, 'psak' => 'umum', 'arus_kas' => 'operasi', 'posting' => false],
                ['kode' => '2101.01', 'nama' => 'Utang Penyaluran Dana Zakat', 'parent' => '2101', 'level' => 3, 'tipe' => 'liabilitas', 'sub_tipe' => 'utang_penyaluran', 'posisi' => 'kredit', 'kelompok' => 'ZAKAT', 'psak' => 'zakat', 'arus_kas' => 'operasi', 'posting' => true],
                ['kode' => '2101.02', 'nama' => 'Utang Penyaluran Dana Infak/DSKL', 'parent' => '2101', 'level' => 3, 'tipe' => 'liabilitas', 'sub_tipe' => 'utang_penyaluran', 'posisi' => 'kredit', 'kelompok' => 'INFAK', 'psak' => 'infak', 'arus_kas' => 'operasi', 'posting' => true],
                ['kode' => '2101.03', 'nama' => 'Utang Operasional dan Pihak Ketiga Amil', 'parent' => '2101', 'level' => 3, 'tipe' => 'liabilitas', 'sub_tipe' => 'utang_operasional', 'posisi' => 'kredit', 'kelompok' => 'AMIL', 'psak' => 'amil', 'arus_kas' => 'operasi', 'posting' => true],

                // 3 - SALDO DANA (6 Kelompok)
                ['kode' => '3', 'nama' => 'Saldo Dana', 'parent' => null, 'level' => 1, 'tipe' => 'saldo_dana', 'sub_tipe' => null, 'posisi' => 'kredit', 'kelompok' => null, 'psak' => 'umum', 'arus_kas' => null, 'posting' => false],
                ['kode' => '3101', 'nama' => 'Saldo Dana Zakat', 'parent' => '3', 'level' => 2, 'tipe' => 'saldo_dana', 'sub_tipe' => 'saldo_zakat', 'posisi' => 'kredit', 'kelompok' => 'ZAKAT', 'psak' => 'zakat', 'arus_kas' => null, 'posting' => true],
                ['kode' => '3201', 'nama' => 'Saldo Dana Infak dan Sedekah', 'parent' => '3', 'level' => 2, 'tipe' => 'saldo_dana', 'sub_tipe' => 'saldo_infak', 'posisi' => 'kredit', 'kelompok' => 'INFAK', 'psak' => 'infak', 'arus_kas' => null, 'posting' => true],
                ['kode' => '3301', 'nama' => 'Saldo Dana DSKL', 'parent' => '3', 'level' => 2, 'tipe' => 'saldo_dana', 'sub_tipe' => 'saldo_dskl', 'posisi' => 'kredit', 'kelompok' => 'DSKL', 'psak' => 'infak', 'arus_kas' => null, 'posting' => true],
                ['kode' => '3401', 'nama' => 'Saldo Dana CSR', 'parent' => '3', 'level' => 2, 'tipe' => 'saldo_dana', 'sub_tipe' => 'saldo_csr', 'posisi' => 'kredit', 'kelompok' => 'CSR', 'psak' => 'infak', 'arus_kas' => null, 'posting' => true],
                ['kode' => '3501', 'nama' => 'Saldo Dana Amil', 'parent' => '3', 'level' => 2, 'tipe' => 'saldo_dana', 'sub_tipe' => 'saldo_amil', 'posisi' => 'kredit', 'kelompok' => 'AMIL', 'psak' => 'amil', 'arus_kas' => null, 'posting' => true],
                ['kode' => '3601', 'nama' => 'Saldo Dana Nonhalal', 'parent' => '3', 'level' => 2, 'tipe' => 'saldo_dana', 'sub_tipe' => 'saldo_nonhalal', 'posisi' => 'kredit', 'kelompok' => 'NONHALAL', 'psak' => 'nonhalal', 'arus_kas' => null, 'posting' => true],

                // 4 - PENERIMAAN DANA
                ['kode' => '4', 'nama' => 'Penerimaan Dana', 'parent' => null, 'level' => 1, 'tipe' => 'penerimaan', 'sub_tipe' => null, 'posisi' => 'kredit', 'kelompok' => null, 'psak' => 'umum', 'arus_kas' => 'operasi', 'posting' => false],
                ['kode' => '4101', 'nama' => 'Penerimaan Dana Zakat', 'parent' => '4', 'level' => 2, 'tipe' => 'penerimaan', 'sub_tipe' => 'penerimaan_zakat', 'posisi' => 'kredit', 'kelompok' => 'ZAKAT', 'psak' => 'zakat', 'arus_kas' => 'operasi', 'posting' => false],
                ['kode' => '4101.01', 'nama' => 'Penerimaan Zakat Fitrah', 'parent' => '4101', 'level' => 3, 'tipe' => 'penerimaan', 'sub_tipe' => 'penerimaan_zakat', 'posisi' => 'kredit', 'kelompok' => 'ZAKAT', 'psak' => 'zakat', 'arus_kas' => 'operasi', 'posting' => true],
                ['kode' => '4101.02', 'nama' => 'Penerimaan Zakat Mal', 'parent' => '4101', 'level' => 3, 'tipe' => 'penerimaan', 'sub_tipe' => 'penerimaan_zakat', 'posisi' => 'kredit', 'kelompok' => 'ZAKAT', 'psak' => 'zakat', 'arus_kas' => 'operasi', 'posting' => true],

                ['kode' => '4201', 'nama' => 'Penerimaan Infak dan Sedekah', 'parent' => '4', 'level' => 2, 'tipe' => 'penerimaan', 'sub_tipe' => 'penerimaan_infak', 'posisi' => 'kredit', 'kelompok' => 'INFAK', 'psak' => 'infak', 'arus_kas' => 'operasi', 'posting' => false],
                ['kode' => '4201.01', 'nama' => 'Penerimaan Infak/Sedekah Tidak Terikat', 'parent' => '4201', 'level' => 3, 'tipe' => 'penerimaan', 'sub_tipe' => 'penerimaan_infak', 'posisi' => 'kredit', 'kelompok' => 'INFAK', 'psak' => 'infak', 'arus_kas' => 'operasi', 'posting' => true],
                ['kode' => '4201.02', 'nama' => 'Penerimaan Infak/Sedekah Terikat', 'parent' => '4201', 'level' => 3, 'tipe' => 'penerimaan', 'sub_tipe' => 'penerimaan_infak', 'posisi' => 'kredit', 'kelompok' => 'INFAK', 'psak' => 'infak', 'arus_kas' => 'operasi', 'posting' => true],

                ['kode' => '4301', 'nama' => 'Penerimaan Dana Sosial Keagamaan Lainnya (DSKL)', 'parent' => '4', 'level' => 2, 'tipe' => 'penerimaan', 'sub_tipe' => 'penerimaan_dskl', 'posisi' => 'kredit', 'kelompok' => 'DSKL', 'psak' => 'infak', 'arus_kas' => 'operasi', 'posting' => false],
                ['kode' => '4301.01', 'nama' => 'Penerimaan Fidyah', 'parent' => '4301', 'level' => 3, 'tipe' => 'penerimaan', 'sub_tipe' => 'penerimaan_dskl', 'posisi' => 'kredit', 'kelompok' => 'DSKL', 'psak' => 'infak', 'arus_kas' => 'operasi', 'posting' => true],
                ['kode' => '4301.02', 'nama' => 'Penerimaan Kurban', 'parent' => '4301', 'level' => 3, 'tipe' => 'penerimaan', 'sub_tipe' => 'penerimaan_dskl', 'posisi' => 'kredit', 'kelompok' => 'DSKL', 'psak' => 'infak', 'arus_kas' => 'operasi', 'posting' => true],
                ['kode' => '4301.03', 'nama' => 'Penerimaan Kotak Amal', 'parent' => '4301', 'level' => 3, 'tipe' => 'penerimaan', 'sub_tipe' => 'penerimaan_dskl', 'posisi' => 'kredit', 'kelompok' => 'DSKL', 'psak' => 'infak', 'arus_kas' => 'operasi', 'posting' => true],
                ['kode' => '4301.04', 'nama' => 'Penerimaan Kafarat', 'parent' => '4301', 'level' => 3, 'tipe' => 'penerimaan', 'sub_tipe' => 'penerimaan_dskl', 'posisi' => 'kredit', 'kelompok' => 'DSKL', 'psak' => 'infak', 'arus_kas' => 'operasi', 'posting' => true],

                ['kode' => '4401', 'nama' => 'Penerimaan Dana CSR', 'parent' => '4', 'level' => 2, 'tipe' => 'penerimaan', 'sub_tipe' => 'penerimaan_csr', 'posisi' => 'kredit', 'kelompok' => 'CSR', 'psak' => 'infak', 'arus_kas' => 'operasi', 'posting' => false],
                ['kode' => '4401.01', 'nama' => 'Penerimaan Dana CSR Kemitraan', 'parent' => '4401', 'level' => 3, 'tipe' => 'penerimaan', 'sub_tipe' => 'penerimaan_csr', 'posisi' => 'kredit', 'kelompok' => 'CSR', 'psak' => 'infak', 'arus_kas' => 'operasi', 'posting' => true],

                ['kode' => '4501', 'nama' => 'Penerimaan Dana Amil', 'parent' => '4', 'level' => 2, 'tipe' => 'penerimaan', 'sub_tipe' => 'penerimaan_amil', 'posisi' => 'kredit', 'kelompok' => 'AMIL', 'psak' => 'amil', 'arus_kas' => 'operasi', 'posting' => false],
                ['kode' => '4501.01', 'nama' => 'Bagian Amil dari Dana Zakat', 'parent' => '4501', 'level' => 3, 'tipe' => 'penerimaan', 'sub_tipe' => 'bagian_amil_masuk', 'posisi' => 'kredit', 'kelompok' => 'AMIL', 'psak' => 'amil', 'arus_kas' => null, 'posting' => true],
                ['kode' => '4501.02', 'nama' => 'Bagian Amil dari Dana Infak/Sedekah', 'parent' => '4501', 'level' => 3, 'tipe' => 'penerimaan', 'sub_tipe' => 'bagian_amil_masuk', 'posisi' => 'kredit', 'kelompok' => 'AMIL', 'psak' => 'amil', 'arus_kas' => null, 'posting' => true],
                ['kode' => '4501.03', 'nama' => 'Bagian Amil dari Dana DSKL', 'parent' => '4501', 'level' => 3, 'tipe' => 'penerimaan', 'sub_tipe' => 'bagian_amil_masuk', 'posisi' => 'kredit', 'kelompok' => 'AMIL', 'psak' => 'amil', 'arus_kas' => null, 'posting' => true],
                ['kode' => '4501.04', 'nama' => 'Bagian Amil dari Dana CSR', 'parent' => '4501', 'level' => 3, 'tipe' => 'penerimaan', 'sub_tipe' => 'bagian_amil_masuk', 'posisi' => 'kredit', 'kelompok' => 'AMIL', 'psak' => 'amil', 'arus_kas' => null, 'posting' => true],
                ['kode' => '4501.05', 'nama' => 'Hibah APBN/APBD dan Penerimaan Amil Lainnya', 'parent' => '4501', 'level' => 3, 'tipe' => 'penerimaan', 'sub_tipe' => 'penerimaan_amil', 'posisi' => 'kredit', 'kelompok' => 'AMIL', 'psak' => 'amil', 'arus_kas' => 'operasi', 'posting' => true],
                ['kode' => '4501.09', 'nama' => 'Selisih Lebih Kas Opname', 'parent' => '4501', 'level' => 3, 'tipe' => 'penerimaan', 'sub_tipe' => 'penerimaan_amil', 'posisi' => 'kredit', 'kelompok' => 'AMIL', 'psak' => 'amil', 'arus_kas' => null, 'posting' => true],

                ['kode' => '4601', 'nama' => 'Penerimaan Dana Nonhalal', 'parent' => '4', 'level' => 2, 'tipe' => 'penerimaan', 'sub_tipe' => 'penerimaan_nonhalal', 'posisi' => 'kredit', 'kelompok' => 'NONHALAL', 'psak' => 'nonhalal', 'arus_kas' => 'operasi', 'posting' => false],
                ['kode' => '4601.01', 'nama' => 'Jasa Giro dan Bunga Bank Konvensional', 'parent' => '4601', 'level' => 3, 'tipe' => 'penerimaan', 'sub_tipe' => 'penerimaan_nonhalal', 'posisi' => 'kredit', 'kelompok' => 'NONHALAL', 'psak' => 'nonhalal', 'arus_kas' => 'operasi', 'posting' => true],
                ['kode' => '4601.02', 'nama' => 'Penerimaan Dana Nonhalal Lainnya', 'parent' => '4601', 'level' => 3, 'tipe' => 'penerimaan', 'sub_tipe' => 'penerimaan_nonhalal', 'posisi' => 'kredit', 'kelompok' => 'NONHALAL', 'psak' => 'nonhalal', 'arus_kas' => 'operasi', 'posting' => true],

                // 5 - PENYALURAN & BEBAN
                ['kode' => '5', 'nama' => 'Penyaluran dan Beban', 'parent' => null, 'level' => 1, 'tipe' => 'penyaluran_beban', 'sub_tipe' => null, 'posisi' => 'debit', 'kelompok' => null, 'psak' => 'umum', 'arus_kas' => 'operasi', 'posting' => false],
                ['kode' => '5101', 'nama' => 'Penyaluran Dana Zakat (8 Asnaf)', 'parent' => '5', 'level' => 2, 'tipe' => 'penyaluran_beban', 'sub_tipe' => 'penyaluran_asnaf', 'posisi' => 'debit', 'kelompok' => 'ZAKAT', 'psak' => 'zakat', 'arus_kas' => 'operasi', 'posting' => false],
                ['kode' => '5101.01', 'nama' => 'Penyaluran Zakat Asnaf Fakir', 'parent' => '5101', 'level' => 3, 'tipe' => 'penyaluran_beban', 'sub_tipe' => 'penyaluran_asnaf', 'posisi' => 'debit', 'kelompok' => 'ZAKAT', 'psak' => 'zakat', 'arus_kas' => 'operasi', 'posting' => true],
                ['kode' => '5101.02', 'nama' => 'Penyaluran Zakat Asnaf Miskin', 'parent' => '5101', 'level' => 3, 'tipe' => 'penyaluran_beban', 'sub_tipe' => 'penyaluran_asnaf', 'posisi' => 'debit', 'kelompok' => 'ZAKAT', 'psak' => 'zakat', 'arus_kas' => 'operasi', 'posting' => true],
                ['kode' => '5101.03', 'nama' => 'Penyaluran Zakat Asnaf Amil', 'parent' => '5101', 'level' => 3, 'tipe' => 'penyaluran_beban', 'sub_tipe' => 'penyaluran_asnaf', 'posisi' => 'debit', 'kelompok' => 'ZAKAT', 'psak' => 'zakat', 'arus_kas' => 'operasi', 'posting' => true],
                ['kode' => '5101.04', 'nama' => 'Penyaluran Zakat Asnaf Mualaf', 'parent' => '5101', 'level' => 3, 'tipe' => 'penyaluran_beban', 'sub_tipe' => 'penyaluran_asnaf', 'posisi' => 'debit', 'kelompok' => 'ZAKAT', 'psak' => 'zakat', 'arus_kas' => 'operasi', 'posting' => true],
                ['kode' => '5101.05', 'nama' => 'Penyaluran Zakat Asnaf Riqob', 'parent' => '5101', 'level' => 3, 'tipe' => 'penyaluran_beban', 'sub_tipe' => 'penyaluran_asnaf', 'posisi' => 'debit', 'kelompok' => 'ZAKAT', 'psak' => 'zakat', 'arus_kas' => 'operasi', 'posting' => true],
                ['kode' => '5101.06', 'nama' => 'Penyaluran Zakat Asnaf Ibnu Sabil', 'parent' => '5101', 'level' => 3, 'tipe' => 'penyaluran_beban', 'sub_tipe' => 'penyaluran_asnaf', 'posisi' => 'debit', 'kelompok' => 'ZAKAT', 'psak' => 'zakat', 'arus_kas' => 'operasi', 'posting' => true],
                ['kode' => '5101.07', 'nama' => 'Penyaluran Zakat Asnaf Gharimin', 'parent' => '5101', 'level' => 3, 'tipe' => 'penyaluran_beban', 'sub_tipe' => 'penyaluran_asnaf', 'posisi' => 'debit', 'kelompok' => 'ZAKAT', 'psak' => 'zakat', 'arus_kas' => 'operasi', 'posting' => true],
                ['kode' => '5101.08', 'nama' => 'Penyaluran Zakat Asnaf Fisabilillah', 'parent' => '5101', 'level' => 3, 'tipe' => 'penyaluran_beban', 'sub_tipe' => 'penyaluran_asnaf', 'posisi' => 'debit', 'kelompok' => 'ZAKAT', 'psak' => 'zakat', 'arus_kas' => 'operasi', 'posting' => true],
                ['kode' => '5101.99', 'nama' => 'Bagian Amil atas Penerimaan Zakat', 'parent' => '5101', 'level' => 3, 'tipe' => 'penyaluran_beban', 'sub_tipe' => 'bagian_amil', 'posisi' => 'debit', 'kelompok' => 'ZAKAT', 'psak' => 'zakat', 'arus_kas' => null, 'posting' => true],

                ['kode' => '5201', 'nama' => 'Penyaluran Dana Infak dan Sedekah', 'parent' => '5', 'level' => 2, 'tipe' => 'penyaluran_beban', 'sub_tipe' => 'penyaluran_program', 'posisi' => 'debit', 'kelompok' => 'INFAK', 'psak' => 'infak', 'arus_kas' => 'operasi', 'posting' => false],
                ['kode' => '5201.01', 'nama' => 'Penyaluran Infak Bidang Kemanusiaan', 'parent' => '5201', 'level' => 3, 'tipe' => 'penyaluran_beban', 'sub_tipe' => 'penyaluran_program', 'posisi' => 'debit', 'kelompok' => 'INFAK', 'psak' => 'infak', 'arus_kas' => 'operasi', 'posting' => true],
                ['kode' => '5201.02', 'nama' => 'Penyaluran Infak Bidang Kesehatan', 'parent' => '5201', 'level' => 3, 'tipe' => 'penyaluran_beban', 'sub_tipe' => 'penyaluran_program', 'posisi' => 'debit', 'kelompok' => 'INFAK', 'psak' => 'infak', 'arus_kas' => 'operasi', 'posting' => true],
                ['kode' => '5201.03', 'nama' => 'Penyaluran Infak Bidang Pendidikan', 'parent' => '5201', 'level' => 3, 'tipe' => 'penyaluran_beban', 'sub_tipe' => 'penyaluran_program', 'posisi' => 'debit', 'kelompok' => 'INFAK', 'psak' => 'infak', 'arus_kas' => 'operasi', 'posting' => true],
                ['kode' => '5201.04', 'nama' => 'Penyaluran Infak Bidang Dakwah dan Advokasi', 'parent' => '5201', 'level' => 3, 'tipe' => 'penyaluran_beban', 'sub_tipe' => 'penyaluran_program', 'posisi' => 'debit', 'kelompok' => 'INFAK', 'psak' => 'infak', 'arus_kas' => 'operasi', 'posting' => true],
                ['kode' => '5201.05', 'nama' => 'Penyaluran Infak Bidang Ekonomi Produktif', 'parent' => '5201', 'level' => 3, 'tipe' => 'penyaluran_beban', 'sub_tipe' => 'penyaluran_program', 'posisi' => 'debit', 'kelompok' => 'INFAK', 'psak' => 'infak', 'arus_kas' => 'operasi', 'posting' => true],
                ['kode' => '5201.99', 'nama' => 'Bagian Amil atas Penerimaan Infak/Sedekah', 'parent' => '5201', 'level' => 3, 'tipe' => 'penyaluran_beban', 'sub_tipe' => 'bagian_amil', 'posisi' => 'debit', 'kelompok' => 'INFAK', 'psak' => 'infak', 'arus_kas' => null, 'posting' => true],

                ['kode' => '5301', 'nama' => 'Penyaluran Dana DSKL', 'parent' => '5', 'level' => 2, 'tipe' => 'penyaluran_beban', 'sub_tipe' => 'penyaluran_program', 'posisi' => 'debit', 'kelompok' => 'DSKL', 'psak' => 'infak', 'arus_kas' => 'operasi', 'posting' => false],
                ['kode' => '5301.01', 'nama' => 'Penyaluran DSKL (Fidyah, Kurban, Kotak Amal, Kafarat)', 'parent' => '5301', 'level' => 3, 'tipe' => 'penyaluran_beban', 'sub_tipe' => 'penyaluran_program', 'posisi' => 'debit', 'kelompok' => 'DSKL', 'psak' => 'infak', 'arus_kas' => 'operasi', 'posting' => true],
                ['kode' => '5301.99', 'nama' => 'Bagian Amil atas Penerimaan DSKL', 'parent' => '5301', 'level' => 3, 'tipe' => 'penyaluran_beban', 'sub_tipe' => 'bagian_amil', 'posisi' => 'debit', 'kelompok' => 'DSKL', 'psak' => 'infak', 'arus_kas' => null, 'posting' => true],

                ['kode' => '5401', 'nama' => 'Penyaluran Dana CSR', 'parent' => '5', 'level' => 2, 'tipe' => 'penyaluran_beban', 'sub_tipe' => 'penyaluran_program', 'posisi' => 'debit', 'kelompok' => 'CSR', 'psak' => 'infak', 'arus_kas' => 'operasi', 'posting' => false],
                ['kode' => '5401.01', 'nama' => 'Penyaluran Program Kemitraan CSR', 'parent' => '5401', 'level' => 3, 'tipe' => 'penyaluran_beban', 'sub_tipe' => 'penyaluran_program', 'posisi' => 'debit', 'kelompok' => 'CSR', 'psak' => 'infak', 'arus_kas' => 'operasi', 'posting' => true],
                ['kode' => '5401.99', 'nama' => 'Bagian Amil atas Penerimaan CSR', 'parent' => '5401', 'level' => 3, 'tipe' => 'penyaluran_beban', 'sub_tipe' => 'bagian_amil', 'posisi' => 'debit', 'kelompok' => 'CSR', 'psak' => 'infak', 'arus_kas' => null, 'posting' => true],

                ['kode' => '5501', 'nama' => 'Beban Operasional dan Pengelolaan Amil', 'parent' => '5', 'level' => 2, 'tipe' => 'penyaluran_beban', 'sub_tipe' => 'beban_operasional_amil', 'posisi' => 'debit', 'kelompok' => 'AMIL', 'psak' => 'amil', 'arus_kas' => 'operasi', 'posting' => false],
                ['kode' => '5501.01', 'nama' => 'Beban Gaji, Tunjangan dan Kesejahteraan Amil', 'parent' => '5501', 'level' => 3, 'tipe' => 'penyaluran_beban', 'sub_tipe' => 'beban_operasional_amil', 'posisi' => 'debit', 'kelompok' => 'AMIL', 'psak' => 'amil', 'arus_kas' => 'operasi', 'posting' => true],
                ['kode' => '5501.02', 'nama' => 'Beban Operasional Kantor dan Administrasi', 'parent' => '5501', 'level' => 3, 'tipe' => 'penyaluran_beban', 'sub_tipe' => 'beban_operasional_amil', 'posisi' => 'debit', 'kelompok' => 'AMIL', 'psak' => 'amil', 'arus_kas' => 'operasi', 'posting' => true],
                ['kode' => '5501.03', 'nama' => 'Beban Sosialisasi, Publikasi dan Penghimpunan', 'parent' => '5501', 'level' => 3, 'tipe' => 'penyaluran_beban', 'sub_tipe' => 'beban_operasional_amil', 'posisi' => 'debit', 'kelompok' => 'AMIL', 'psak' => 'amil', 'arus_kas' => 'operasi', 'posting' => true],
                ['kode' => '5501.04', 'nama' => 'Beban Perjalanan Dinas, Rapat dan Pembinaan UPZ', 'parent' => '5501', 'level' => 3, 'tipe' => 'penyaluran_beban', 'sub_tipe' => 'beban_operasional_amil', 'posisi' => 'debit', 'kelompok' => 'AMIL', 'psak' => 'amil', 'arus_kas' => 'operasi', 'posting' => true],
                ['kode' => '5501.05', 'nama' => 'Beban Pemeliharaan dan Operasional Lainnya', 'parent' => '5501', 'level' => 3, 'tipe' => 'penyaluran_beban', 'sub_tipe' => 'beban_operasional_amil', 'posisi' => 'debit', 'kelompok' => 'AMIL', 'psak' => 'amil', 'arus_kas' => 'operasi', 'posting' => true],
                ['kode' => '5501.06', 'nama' => 'Beban Penyusutan Aset Tetap dan Kelolaan', 'parent' => '5501', 'level' => 3, 'tipe' => 'penyaluran_beban', 'sub_tipe' => 'beban_penyusutan', 'posisi' => 'debit', 'kelompok' => 'AMIL', 'psak' => 'amil', 'arus_kas' => null, 'posting' => true],
                ['kode' => '5501.09', 'nama' => 'Selisih Kurang Kas Opname', 'parent' => '5501', 'level' => 3, 'tipe' => 'penyaluran_beban', 'sub_tipe' => 'beban_operasional_amil', 'posisi' => 'debit', 'kelompok' => 'AMIL', 'psak' => 'amil', 'arus_kas' => null, 'posting' => true],

                ['kode' => '5601', 'nama' => 'Penyaluran Dana Nonhalal', 'parent' => '5', 'level' => 2, 'tipe' => 'penyaluran_beban', 'sub_tipe' => 'penyaluran_nonhalal', 'posisi' => 'debit', 'kelompok' => 'NONHALAL', 'psak' => 'nonhalal', 'arus_kas' => 'operasi', 'posting' => false],
                ['kode' => '5601.01', 'nama' => 'Penyaluran Sosial Non-Ibadah / Darurat Dana Nonhalal', 'parent' => '5601', 'level' => 3, 'tipe' => 'penyaluran_beban', 'sub_tipe' => 'penyaluran_nonhalal', 'posisi' => 'debit', 'kelompok' => 'NONHALAL', 'psak' => 'nonhalal', 'arus_kas' => 'operasi', 'posting' => true],
            ];

            $coaIdMap = [];
            foreach ($daftarCoa as $urutan => $item) {
                $parentId = $item['parent'] !== null ? ($coaIdMap[$item['parent']] ?? null) : null;
                $kelompokId = $item['kelompok'] !== null ? ($kelompokIds[$item['kelompok']] ?? null) : null;

                $coa = Coa::withTrashed()->updateOrCreate(
                    ['kode' => $item['kode']],
                    [
                        'nama' => $item['nama'],
                        'parent_id' => $parentId,
                        'level' => $item['level'],
                        'tipe' => $item['tipe'],
                        'sub_tipe' => $item['sub_tipe'],
                        'posisi_normal' => $item['posisi'],
                        'dana_kelompok_id' => $kelompokId,
                        'kelompok_psak' => $item['psak'],
                        'kategori_arus_kas' => $item['arus_kas'],
                        'bisa_diposting' => $item['posting'],
                        'is_sistem' => true,
                        'urutan' => ($urutan + 1) * 10,
                        'aktif' => true,
                        'deleted_at' => null,
                    ],
                );

                $coaIdMap[$item['kode']] = $coa->id;
            }

            $pengaturan = KeuanganPengaturan::query()->orderBy('id')->first();
            if (! $pengaturan) {
                KeuanganPengaturan::create([
                    'tanggal_cutover' => null,
                    'tahun_buku_aktif' => (int) now()->year,
                    'coa_kas_tunai_id' => $coaIdMap['1101.01'] ?? null,
                    'coa_piutang_default_id' => $coaIdMap['1102.01'] ?? null,
                    'coa_hak_amil_terima_id' => $coaIdMap['4501.01'] ?? null,
                    'coa_selisih_kas_lebih_id' => $coaIdMap['4501.09'] ?? null,
                    'coa_selisih_kas_kurang_id' => $coaIdMap['5501.09'] ?? null,
                    'catatan' => 'Pengaturan awal COA PSAK 109/409. Tanggal cutover dibiarkan kosong sampai siap aktivasi jurnal otomatis.',
                ]);
            } else {
                $pembaruanPengaturan = array_filter([
                    'coa_kas_tunai_id' => $pengaturan->coa_kas_tunai_id ? null : ($coaIdMap['1101.01'] ?? null),
                    'coa_piutang_default_id' => $pengaturan->coa_piutang_default_id ? null : ($coaIdMap['1102.01'] ?? null),
                    'coa_hak_amil_terima_id' => $pengaturan->coa_hak_amil_terima_id ? null : ($coaIdMap['4501.01'] ?? null),
                    'coa_selisih_kas_lebih_id' => $pengaturan->coa_selisih_kas_lebih_id ? null : ($coaIdMap['4501.09'] ?? null),
                    'coa_selisih_kas_kurang_id' => $pengaturan->coa_selisih_kas_kurang_id ? null : ($coaIdMap['5501.09'] ?? null),
                ], fn ($v) => $v !== null);

                if ($pembaruanPengaturan !== []) {
                    $pengaturan->update($pembaruanPengaturan);
                }
            }

            // Auto-link Rekening Bank (hanya jika coa_id masih kosong)
            RekeningBank::with('jenisDana:id,kode')
                ->whereNull('coa_id')
                ->get()
                ->each(function (RekeningBank $rek) use ($coaIdMap): void {
                    $kodeCoa = match ($rek->no_rekening) {
                        '0000000001' => '1101.02',
                        '0000000002' => '1101.03',
                        default => match ($rek->jenisDana?->kode) {
                            'ZAKAT' => '1101.02',
                            'INFAK' => '1101.03',
                            'DSKL', 'CSR' => '1101.04',
                            default => '1101.05',
                        },
                    };

                    if (isset($coaIdMap[$kodeCoa])) {
                        $rek->update(['coa_id' => $coaIdMap[$kodeCoa]]);
                    }
                });

            // Auto-link Kategori Aset (hanya kolom yang masih kosong)
            $petaKategoriAset = [
                'PRK' => ['aset' => '1201.01', 'beban' => '5501.06', 'akumulasi' => '1202.01'],
                'ELK' => ['aset' => '1201.02', 'beban' => '5501.06', 'akumulasi' => '1202.02'],
                'MBL' => ['aset' => '1201.03', 'beban' => '5501.06', 'akumulasi' => '1202.03'],
                'KND' => ['aset' => '1201.04', 'beban' => '5501.06', 'akumulasi' => '1202.04'],
                'GDG' => ['aset' => '1201.05', 'beban' => '5501.06', 'akumulasi' => '1202.05'],
                'INV' => ['aset' => '1201.06', 'beban' => '5501.06', 'akumulasi' => '1202.06'],
                'TNH' => ['aset' => '1201.07', 'beban' => null, 'akumulasi' => null],
            ];

            KategoriAset::query()->get()->each(function (KategoriAset $kat) use ($petaKategoriAset, $coaIdMap): void {
                $target = $petaKategoriAset[$kat->kode] ?? null;
                if (! $target) {
                    return;
                }

                $update = [];
                if ($kat->coa_id === null && isset($coaIdMap[$target['aset']])) {
                    $update['coa_id'] = $coaIdMap[$target['aset']];
                }
                if ($kat->coa_beban_penyusutan_id === null && $target['beban'] !== null && isset($coaIdMap[$target['beban']])) {
                    $update['coa_beban_penyusutan_id'] = $coaIdMap[$target['beban']];
                }
                if ($kat->coa_akumulasi_penyusutan_id === null && $target['akumulasi'] !== null && isset($coaIdMap[$target['akumulasi']])) {
                    $update['coa_akumulasi_penyusutan_id'] = $coaIdMap[$target['akumulasi']];
                }

                if ($update !== []) {
                    $kat->update($update);
                }
            });

            // Auto-link Sumber Dana (hanya kolom yang masih kosong)
            $petaSumberDana = [
                'ZF' => ['terima' => '4101.01', 'salur' => '5101.01', 'amil' => '5101.99'],
                'ZM' => ['terima' => '4101.02', 'salur' => '5101.01', 'amil' => '5101.99'],
                'IFTT' => ['terima' => '4201.01', 'salur' => '5201.01', 'amil' => '5201.99'],
                'IFT' => ['terima' => '4201.02', 'salur' => '5201.01', 'amil' => '5201.99'],
                'FDY' => ['terima' => '4301.01', 'salur' => '5301.01', 'amil' => '5301.99'],
                'KRB' => ['terima' => '4301.02', 'salur' => '5301.01', 'amil' => '5301.99'],
                'KA' => ['terima' => '4301.03', 'salur' => '5301.01', 'amil' => '5301.99'],
                'KFT' => ['terima' => '4301.04', 'salur' => '5301.01', 'amil' => '5301.99'],
                'CSR' => ['terima' => '4401.01', 'salur' => '5401.01', 'amil' => '5401.99'],
            ];

            SumberDana::query()->get()->each(function (SumberDana $sd) use ($petaSumberDana, $coaIdMap): void {
                $target = $petaSumberDana[$sd->kode] ?? null;
                if (! $target) {
                    return;
                }

                $update = [];
                if ($sd->coa_penerimaan_id === null && isset($coaIdMap[$target['terima']])) {
                    $update['coa_penerimaan_id'] = $coaIdMap[$target['terima']];
                }
                if ($sd->coa_penyaluran_id === null && isset($coaIdMap[$target['salur']])) {
                    $update['coa_penyaluran_id'] = $coaIdMap[$target['salur']];
                }
                if ($sd->coa_hak_amil_id === null && isset($coaIdMap[$target['amil']])) {
                    $update['coa_hak_amil_id'] = $coaIdMap[$target['amil']];
                }

                if ($update !== []) {
                    $sd->update($update);
                }
            });
        });
    }
}
