<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('laporan_kinerja', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->string('nomor', 120)->nullable()->unique();
            $table->string('jenis', 24)->index(); // tahunan | lima_tahunan
            $table->foreignId('tahun_anggaran_id')->nullable()->constrained('tahun_anggaran')->nullOnDelete();
            $table->unsignedSmallInteger('tahun_mulai')->index();
            $table->unsignedSmallInteger('tahun_selesai')->index();
            $table->string('judul', 255);
            $table->unsignedSmallInteger('versi')->default(1);
            $table->foreignId('induk_versi_id')->nullable()->constrained('laporan_kinerja')->nullOnDelete();
            $table->string('status', 24)->default('draft')->index(); // draft | disahkan | digantikan | diarsipkan
            $table->text('ringkasan_eksekutif')->nullable();
            $table->text('analisis_capaian')->nullable();
            $table->text('kendala_tindak_lanjut')->nullable();
            $table->text('catatan_pengesahan')->nullable();
            $table->jsonb('snapshot_data')->nullable();
            $table->date('tanggal_pengesahan')->nullable();
            $table->foreignId('dokumen_arsip_id')->nullable()->constrained('dokumen_arsip')->nullOnDelete();
            $table->foreignId('dibuat_oleh')->constrained('users');
            $table->foreignId('disahkan_oleh')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('disahkan_at')->nullable();
            $table->foreignId('diarsipkan_oleh')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('diarsipkan_at')->nullable();
            $table->text('alasan_arsip')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['jenis', 'tahun_mulai', 'tahun_selesai', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('laporan_kinerja');
    }
};
