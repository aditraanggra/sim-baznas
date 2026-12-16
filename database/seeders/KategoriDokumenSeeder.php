<?php

namespace Database\Seeders;

use App\Models\KategoriDokumen;
use Illuminate\Database\Seeder;

class KategoriDokumenSeeder extends Seeder
{
    public function run(): void
    {
        $daftar = [
            ['kode' => 'RENSTRA', 'nama' => 'RENSTRA', 'kelompok' => KategoriDokumen::KELOMPOK_RENSTRA, 'urutan' => 1],
            ['kode' => 'RKAT', 'nama' => 'RKAT', 'kelompok' => KategoriDokumen::KELOMPOK_RKAT, 'urutan' => 2],
            ['kode' => 'LAP_KINERJA', 'nama' => 'Laporan Kinerja', 'kelompok' => KategoriDokumen::KELOMPOK_LAPORAN_KINERJA, 'urutan' => 3],
            ['kode' => 'LAP_KEU_AUDITED', 'nama' => 'Laporan Keuangan Audited', 'kelompok' => KategoriDokumen::KELOMPOK_LAPORAN_KEUANGAN, 'urutan' => 4],
            ['kode' => 'LAP_KEU_UNAUDITED', 'nama' => 'Laporan Keuangan Unaudited', 'kelompok' => KategoriDokumen::KELOMPOK_LAPORAN_KEUANGAN, 'urutan' => 5],
            ['kode' => 'SOP', 'nama' => 'SOP', 'kelompok' => KategoriDokumen::KELOMPOK_REGULASI, 'urutan' => 6],
            ['kode' => 'PERATURAN', 'nama' => 'Peraturan', 'kelompok' => KategoriDokumen::KELOMPOK_REGULASI, 'urutan' => 7],
            ['kode' => 'JUKLAK_JUKNIS', 'nama' => 'Juklak & Juknis', 'kelompok' => KategoriDokumen::KELOMPOK_REGULASI, 'urutan' => 8],
            ['kode' => 'SK_KEPUTUSAN', 'nama' => 'SK / Keputusan', 'kelompok' => KategoriDokumen::KELOMPOK_REGULASI, 'urutan' => 9],
            ['kode' => 'PEDOMAN', 'nama' => 'Pedoman', 'kelompok' => KategoriDokumen::KELOMPOK_REGULASI, 'urutan' => 10],
        ];

        foreach ($daftar as $item) {
            KategoriDokumen::updateOrCreate(
                ['kode' => $item['kode']],
                [
                    'nama' => $item['nama'],
                    'kelompok' => $item['kelompok'],
                    'urutan' => $item['urutan'],
                    'aktif' => true,
                ],
            );
        }

        // Nonaktifkan kategori lama tanpa menghapus data arsip yang sudah ada.
        KategoriDokumen::where('kode', 'RENJA')->update([
            'kelompok' => KategoriDokumen::KELOMPOK_RKAT,
            'aktif' => false,
        ]);

        KategoriDokumen::where('kode', 'LAINNYA')->update([
            'kelompok' => KategoriDokumen::KELOMPOK_REGULASI,
            'aktif' => false,
        ]);
    }
}
