<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('mustahik', function (Blueprint $table) {
            $table->string('mata_pencaharian', 64)->nullable()->after('penanggung_jawab');
            $table->string('mata_pencaharian_lainnya', 120)->nullable()->after('mata_pencaharian');
        });

        Schema::table('permohonan', function (Blueprint $table) {
            $table->date('tanggal_permohonan')->nullable()->after('tanggal');
            $table->string('rekomendasi', 255)->nullable()->after('pemohon_alamat');
            $table->boolean('via_upz')->default(false)->after('sumber_dana_id');
            $table->string('mata_pencaharian', 64)->nullable()->after('uraian');
            $table->string('mata_pencaharian_lainnya', 120)->nullable()->after('mata_pencaharian');
        });
    }

    public function down(): void
    {
        Schema::table('permohonan', function (Blueprint $table) {
            $table->dropColumn([
                'tanggal_permohonan',
                'rekomendasi',
                'via_upz',
                'mata_pencaharian',
                'mata_pencaharian_lainnya',
            ]);
        });

        Schema::table('mustahik', function (Blueprint $table) {
            $table->dropColumn([
                'mata_pencaharian',
                'mata_pencaharian_lainnya',
            ]);
        });
    }
};
