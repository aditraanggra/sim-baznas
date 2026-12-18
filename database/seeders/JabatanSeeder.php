<?php

namespace Database\Seeders;

use App\Models\Bidang;
use App\Models\Jabatan;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class JabatanSeeder extends Seeder
{
    public function run(): void
    {
        DB::transaction(function (): void {
            $bidangMap = Bidang::query()->pluck('id', 'kode');

            $daftar = [
                ['kode' => 'KETUA', 'nama' => 'Ketua BAZNAS', 'kelompok' => 'pimpinan', 'bidang' => null, 'urutan' => 10],
                ['kode' => 'WAKA_1', 'nama' => 'Wakil Ketua I (Bidang Pengumpulan)', 'kelompok' => 'pimpinan', 'bidang' => 'pengumpulan', 'urutan' => 20],
                ['kode' => 'WAKA_2', 'nama' => 'Wakil Ketua II (Bidang Pendistribusian & Pendayagunaan)', 'kelompok' => 'pimpinan', 'bidang' => 'distribusi', 'urutan' => 30],
                ['kode' => 'WAKA_3', 'nama' => 'Wakil Ketua III (Bidang Perencanaan, Keuangan & Pelaporan)', 'kelompok' => 'pimpinan', 'bidang' => 'pkp', 'urutan' => 40],
                ['kode' => 'WAKA_4', 'nama' => 'Wakil Ketua IV (Bidang SDM, Administrasi & Umum)', 'kelompok' => 'pimpinan', 'bidang' => 'umum', 'urutan' => 50],
                ['kode' => 'KABAG_PENGUMPULAN', 'nama' => 'Kepala Bagian Pengumpulan', 'kelompok' => 'struktural', 'bidang' => 'pengumpulan', 'urutan' => 60],
                ['kode' => 'KABAG_PENDIS_PENDAG', 'nama' => 'Kepala Bagian Pendistribusian & Pendayagunaan', 'kelompok' => 'struktural', 'bidang' => 'distribusi', 'urutan' => 70],
                ['kode' => 'KABAG_PKP', 'nama' => 'Kepala Bagian Perencanaan, Keuangan & Pelaporan', 'kelompok' => 'struktural', 'bidang' => 'pkp', 'urutan' => 80],
                ['kode' => 'KABAG_SAU', 'nama' => 'Kepala Bagian SDM, Administrasi & Umum', 'kelompok' => 'struktural', 'bidang' => 'umum', 'urutan' => 90],
                ['kode' => 'STAF_LAYANAN_MUZAKKI', 'nama' => 'Staf Pelayanan Muzakki', 'kelompok' => 'pelaksana', 'bidang' => 'pengumpulan', 'urutan' => 100],
                ['kode' => 'STAF_PENGUMPULAN_UPZ', 'nama' => 'Staf Pengelolaan UPZ & Penghimpunan', 'kelompok' => 'pelaksana', 'bidang' => 'pengumpulan', 'urutan' => 110],
                ['kode' => 'STAF_LAYANAN_MUSTAHIK', 'nama' => 'Staf Pelayanan Mustahik', 'kelompok' => 'pelaksana', 'bidang' => 'distribusi', 'urutan' => 120],
                ['kode' => 'STAF_PENDISTRIBUSIAN', 'nama' => 'Staf Pendistribusian', 'kelompok' => 'pelaksana', 'bidang' => 'distribusi', 'urutan' => 130],
                ['kode' => 'STAF_PENDAYAGUNAAN', 'nama' => 'Staf Pendayagunaan', 'kelompok' => 'pelaksana', 'bidang' => 'distribusi', 'urutan' => 140],
                ['kode' => 'STAF_PERENCANAAN', 'nama' => 'Staf Perencanaan & Pelaporan', 'kelompok' => 'pelaksana', 'bidang' => 'pkp', 'urutan' => 150],
                ['kode' => 'STAF_KEUANGAN', 'nama' => 'Staf Keuangan & Akuntansi', 'kelompok' => 'pelaksana', 'bidang' => 'pkp', 'urutan' => 160],
                ['kode' => 'STAF_ARSIP_UMUM', 'nama' => 'Staf Administrasi, Arsip & Umum', 'kelompok' => 'pelaksana', 'bidang' => 'umum', 'urutan' => 170],
                ['kode' => 'STAF_PENDUKUNG', 'nama' => 'Staf Pendukung Operasional', 'kelompok' => 'pendukung', 'bidang' => 'umum', 'urutan' => 180],
            ];

            foreach ($daftar as $item) {
                Jabatan::updateOrCreate(
                    ['kode' => $item['kode']],
                    [
                        'nama' => $item['nama'],
                        'kelompok' => $item['kelompok'],
                        'bidang_id' => $item['bidang'] ? ($bidangMap[$item['bidang']] ?? null) : null,
                        'urutan' => $item['urutan'],
                        'aktif' => true,
                    ],
                );
            }
        });
    }
}
