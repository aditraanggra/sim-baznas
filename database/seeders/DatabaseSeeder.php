<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            PeranSeeder::class,
            BidangSeeder::class,
            JabatanSeeder::class,
            WilayahSeeder::class,
            MasterDanaSeeder::class,
            MasterOperasionalSeeder::class,
            JenisUpzSeeder::class,
            PosAnggaranSeeder::class,
            PosAnggaranAlurBaruSeeder::class,
            RkatSeeder::class,
            PerencanaanJembatanSeeder::class,
            AdministrasiSeeder::class,
            AsetMasterSeeder::class,
            KategoriDokumenSeeder::class,
            CoaPsak109Seeder::class,
            TemplateJurnalSeeder::class,
            BkuAmilSeeder::class,
        ]);
    }
}
