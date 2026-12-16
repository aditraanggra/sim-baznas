<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('kategori_dokumen', function (Blueprint $table) {
            $table->string('kelompok', 32)->default('regulasi')->after('nama')->index();
        });

        DB::table('kategori_dokumen')->where('kode', 'RENSTRA')->update(['kelompok' => 'renstra']);
        DB::table('kategori_dokumen')->where('kode', 'RKAT')->update(['kelompok' => 'rkat']);
        DB::table('kategori_dokumen')->where('kode', 'LAP_KINERJA')->update(['kelompok' => 'laporan_kinerja']);
        DB::table('kategori_dokumen')
            ->whereIn('kode', ['LAP_KEU_AUDITED', 'LAP_KEU_UNAUDITED'])
            ->update(['kelompok' => 'laporan_keuangan']);
        DB::table('kategori_dokumen')->where('kode', 'SOP')->update(['kelompok' => 'regulasi']);
        DB::table('kategori_dokumen')->where('kode', 'RENJA')->update([
            'kelompok' => 'rkat',
            'aktif' => false,
        ]);
        DB::table('kategori_dokumen')->where('kode', 'LAINNYA')->update([
            'kelompok' => 'regulasi',
            'aktif' => false,
        ]);
    }

    public function down(): void
    {
        Schema::table('kategori_dokumen', function (Blueprint $table) {
            $table->dropIndex(['kelompok']);
            $table->dropColumn('kelompok');
        });
    }
};
