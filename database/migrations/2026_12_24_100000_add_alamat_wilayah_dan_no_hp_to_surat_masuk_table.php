<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('surat_masuk', function (Blueprint $table): void {
            $table->string('alamat', 500)->nullable()->after('pengirim');
            $table->foreignId('kecamatan_id')->nullable()->after('alamat')->constrained('kecamatan')->nullOnDelete();
            $table->foreignId('desa_id')->nullable()->after('kecamatan_id')->constrained('desa')->nullOnDelete();
            $table->string('no_hp', 20)->nullable()->after('desa_id');
        });
    }

    public function down(): void
    {
        Schema::table('surat_masuk', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('desa_id');
            $table->dropConstrainedForeignId('kecamatan_id');
            $table->dropColumn(['alamat', 'no_hp']);
        });
    }
};
