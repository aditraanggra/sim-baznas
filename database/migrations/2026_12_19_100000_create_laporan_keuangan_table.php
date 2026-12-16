<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('laporan_keuangan', function (Blueprint $table): void {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->string('nomor', 64)->unique();
            $table->string('judul', 200);
            $table->smallInteger('tahun');
            $table->string('jenis_periode', 24);
            $table->smallInteger('bulan_awal');
            $table->smallInteger('bulan_akhir');
            $table->string('periode_label', 64);
            $table->string('status_audit', 16)->default('unaudited');
            $table->string('mode_kelompok', 16)->default('lengkap_6');
            $table->string('status', 24)->default('draft');
            $table->smallInteger('versi')->default(1);
            $table->foreignId('induk_versi_id')->nullable()->constrained('laporan_keuangan')->nullOnDelete();
            $table->jsonb('narasi_calk')->nullable();
            $table->jsonb('snapshot_data')->nullable();
            $table->foreignId('dokumen_arsip_id')->nullable()->constrained('dokumen_arsip')->nullOnDelete();
            $table->foreignId('berkas_pdf_id')->nullable()->constrained('berkas_privat')->nullOnDelete();
            $table->foreignId('berkas_audit_eksternal_id')->nullable()->constrained('berkas_privat')->nullOnDelete();
            $table->foreignId('disahkan_oleh')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('disahkan_at')->nullable();
            $table->text('catatan_pengesahan')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['tahun', 'jenis_periode', 'bulan_awal', 'bulan_akhir'], 'laporan_keuangan_periode_idx');
            $table->index('status', 'laporan_keuangan_status_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('laporan_keuangan');
    }
};
