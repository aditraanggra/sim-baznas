<?php

namespace Database\Seeders;

use App\Models\BkuSetting;
use App\Models\BkuSlipGajiPegawai;
use App\Models\BkuSlipGajiSetting;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class BkuAmilSeeder extends Seeder
{
    public function run(): void
    {
        DB::transaction(function (): void {
            $settings = [
                'ttd_diperiksa_nama' => 'Deri Choliludin',
                'ttd_diperiksa_jabatan' => 'Kabag KP',
                'ttd_dibuat_nama' => 'Nadya Hardiyanti',
                'ttd_dibuat_jabatan' => 'Staf Pelaksana Bag. Keuangan',
                'ttd_mengetahui_nama' => 'H. Muhammad Ichsan',
                'ttd_mengetahui_jabatan' => 'Waka III',
                'kwitansi_petugas' => 'Nadya Hardiyanti',
                'slip_gaji_kabag_nama' => 'Deri Choliludin',
                'slip_gaji_kabag_jabatan' => 'Kabag PKP',
            ];

            foreach ($settings as $key => $val) {
                BkuSetting::firstOrCreate(
                    ['skey' => $key],
                    ['svalue' => $val],
                );
            }

            // Seed 23 pegawai tetap periode 2026-11 persis bkubaznas_amil/slip_gaji.php (idempoten)
            $periode = '2026-11';
            $sudahAda = BkuSlipGajiPegawai::withTrashed()
                ->where('periode', $periode)
                ->exists();

            if (! $sudahAda) {
                $pegawai = [
                    ['Aris Munandar', 'Kepala Bagian', 'Pendistribusian dan Pendayagunaan', 4897109.779842, 100000, 165810, 145766.72, 165810, 145766.72, 132717.162496, 457000, 100000, 0],
                    ['Budi Muhammad', 'Kepala Bagian', 'Pengumpulan', 4826578.215531, 100000, 165810, 145766.72, 165810, 145766.72, 130953.873388, 50000, 100000, 0],
                    ['Irvan Iskandar', 'Kepala Bagian', 'SAU', 4173325, 100000, 165810, 145766.72, 165810, 145766.72, 114622.543, 415500, 100000, 2018070.3],
                    ['Alwan P Munthe', 'Koor. Media Digital & Humas', 'SAU', 3897043.75, 100000, 165810, 145766.72, 165810, 145766.72, 107715.51175, 488500, 100000, 0],
                    ['Deri Choliludin', 'Pelaksana', 'PKP', 3884951, 100000, 165810, 145766.72, 165810, 145766.72, 104623.793, 50000, 100000, 0],
                    ['Dasep Ahmad Zaini', 'Pelaksana', 'Pengumpulan', 3526408.904492, 100000, 165810, 145766.72, 0, 145766.72, 98449.640612, 800000, 100000, 0],
                    ['Shanti Pratiwi', 'Pelaksana', 'PKP', 3397043.75, 100000, 165810, 145766.72, 0, 145766.72, 95215.51175, 600000, 100000, 0],
                    ['Nitia Maulina Ahmad', 'Pelaksana', 'Pengumpulan', 3147043.75, 100000, 165810, 145766.72, 165810, 145766.72, 88965.51175, 400000, 100000, 0],
                    ['Melisa Satya Pratiwi', 'Pelaksana', 'Pendistribusian dan Pendayagunaan', 2912500, 100000, 165810, 145766.72, 0, 145766.72, 83101.918, 400000, 100000, 0],
                    ['Nadya Hardiyanti', 'Pelaksana', 'PKP', 3162500, 100000, 165810, 145766.72, 165810, 145766.72, 89351.918, 433000, 100000, 0],
                    ['Anggra Aditra', 'Pelaksana', 'PKP', 3162500, 100000, 165810, 145766.72, 165810, 145766.72, 89351.918, 250000, 100000, 1148360],
                    ['Bunyamin', 'Pelaksana', 'Pengumpulan', 2848660, 100000, 165810, 145766.72, 165810, 145766.72, 81505.918, 557500, 100000, 0],
                    ['Dody Surya Sugiarto', 'Pelaksana', 'SAU', 3148660, 100000, 165810, 145766.72, 0, 145766.72, 89005.918, 364000, 100000, 0],
                    ['Nana Diana', 'Pelaksana', 'Pendistribusian dan Pendayagunaan', 2450000, 100000, 165810, 145766.72, 0, 145766.72, 71539.418, 407000, 100000, 0],
                    ['Dadang Heri Sofyan Assaory', 'Pelaksana', 'SAU', 2800000, 100000, 165810, 145766.72, 165810, 145766.72, 80289.418, 325000, 100000, 0],
                    ['Kurniawan', 'Pelaksana', 'SAU', 2550000, 100000, 165810, 145766.72, 165810, 145766.72, 66539.418, 270500, 100000, 0],
                    ['Sandi Sopiandi', 'Pelaksana', 'SAU', 2050000, 100000, 165810, 145766.72, 165810, 145766.72, 61539.418, 549000, 100000, 0],
                    ['Canra Rahmat', 'Pelaksana', 'SAU', 2050000, 100000, 165810, 145766.72, 0, 145766.72, 61539.418, 50000, 100000, 0],
                    ['Edgar Soryo Prakoso, ST', 'Pelaksana', 'Pendistribusian dan Pendayagunaan', 2050000, 100000, 165810, 145766.72, 165810, 145766.72, 61539.418, 50000, 100000, 0],
                    ['Son Haj Muhammad Yazid', 'Pelaksana', 'Pendistribusian dan Pendayagunaan', 2000000, 0, 0, 0, 165810, 145766.72, 0, 0, 0, 0],
                    ['Muhamad Abdulah', 'Pelaksana', 'SAU', 2000000, 0, 0, 0, 165810, 145766.72, 0, 0, 0, 0],
                    ['M Aldi Fachrur Rozy', 'Pelaksana', 'Pendistribusian dan Pendayagunaan', 2000000, 0, 0, 0, 165810, 145766.72, 0, 0, 0, 0],
                    ['Kahla Fathia Salsabila', 'Pelaksana', 'Pengumpulan', 2000000, 0, 0, 0, 165810, 145766.72, 0, 0, 0, 0],
                ];

                foreach ($pegawai as $idx => $r) {
                    BkuSlipGajiPegawai::create([
                        'periode' => $periode,
                        'urut' => $idx + 1,
                        'nama' => $r[0],
                        'jabatan' => $r[1],
                        'divisi' => $r[2],
                        'gaji_pokok' => $r[3],
                        'tunj_pensiun' => $r[4],
                        'tunj_kes' => $r[5],
                        'tunj_tkn' => $r[6],
                        'bpjs_kes' => $r[7],
                        'bpjs_tkn' => $r[8],
                        'zakat' => $r[9],
                        'koperasi' => $r[10],
                        'pensiun' => $r[11],
                        'pembiayaan_bjbs' => $r[12],
                    ]);
                }
            }

            BkuSlipGajiSetting::firstOrCreate(['k' => 'tanggal'], ['v' => '2026-11-30']);
            BkuSlipGajiSetting::firstOrCreate(['k' => 'tanggal_2026-11'], ['v' => '2026-11-30']);
            BkuSlipGajiSetting::firstOrCreate(['k' => 'seed_versi'], ['v' => '2']);
        });
    }
}
