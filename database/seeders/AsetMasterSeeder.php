<?php

namespace Database\Seeders;

use App\Models\KategoriAset;
use App\Models\KondisiAset;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class AsetMasterSeeder extends Seeder
{
    public function run(): void
    {
        DB::transaction(function (): void {
            $kondisi = [
                ['kode' => 'BAIK', 'nama' => 'Baik', 'urutan' => 1],
                ['kode' => 'RUSAK_RINGAN', 'nama' => 'Rusak Ringan', 'urutan' => 2],
                ['kode' => 'RUSAK_BERAT', 'nama' => 'Rusak Berat', 'urutan' => 3],
            ];

            foreach ($kondisi as $item) {
                KondisiAset::updateOrCreate(
                    ['kode' => $item['kode']],
                    [
                        'nama' => $item['nama'],
                        'urutan' => $item['urutan'],
                        'aktif' => true,
                    ],
                );
            }

            $kategori = [
                ['kode' => 'PRK', 'nama' => 'Peralatan Kantor', 'umur_ekonomis_bulan' => 48, 'nilai_residu_persen' => 0],
                ['kode' => 'ELK', 'nama' => 'Elektronik & TI', 'umur_ekonomis_bulan' => 48, 'nilai_residu_persen' => 0],
                ['kode' => 'MBL', 'nama' => 'Mebel & Furnitur', 'umur_ekonomis_bulan' => 60, 'nilai_residu_persen' => 0],
                ['kode' => 'KND', 'nama' => 'Kendaraan Operasional', 'umur_ekonomis_bulan' => 96, 'nilai_residu_persen' => 0],
                ['kode' => 'GDG', 'nama' => 'Gedung & Bangunan', 'umur_ekonomis_bulan' => 240, 'nilai_residu_persen' => 0],
                ['kode' => 'INV', 'nama' => 'Inventaris Lainnya', 'umur_ekonomis_bulan' => 48, 'nilai_residu_persen' => 0],
                ['kode' => 'TNH', 'nama' => 'Tanah', 'umur_ekonomis_bulan' => 0, 'nilai_residu_persen' => 0],
            ];

            foreach ($kategori as $item) {
                KategoriAset::updateOrCreate(
                    ['kode' => $item['kode']],
                    [
                        'nama' => $item['nama'],
                        'umur_ekonomis_bulan' => $item['umur_ekonomis_bulan'],
                        'nilai_residu_persen' => $item['nilai_residu_persen'],
                        'aktif' => true,
                    ],
                );
            }
        });
    }
}
