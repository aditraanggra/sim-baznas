<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('posisi_keuangan_laporan', function (Blueprint $table): void {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->date('tanggal_periode');
            $table->date('tanggal_cutoff');
            $table->bigInteger('saldo_awal')->default(0);
            $table->bigInteger('kas_tunai')->default(0);
            $table->string('status', 24)->default('draft');
            $table->text('catatan')->nullable();
            $table->foreignId('difinalkan_oleh')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('difinalkan_at')->nullable();
            $table->foreignId('dibuka_kembali_oleh')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('dibuka_kembali_at')->nullable();
            $table->text('alasan_buka_kunci')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index('tanggal_periode', 'pk_laporan_tanggal_idx');
            $table->index('status', 'pk_laporan_status_idx');
        });

        Schema::create('posisi_keuangan_item', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('laporan_id')->constrained('posisi_keuangan_laporan')->cascadeOnDelete();
            $table->string('bagian', 24);
            $table->smallInteger('urutan')->default(1);
            $table->string('uraian', 200);
            $table->bigInteger('nominal')->default(0);
            $table->timestamps();

            $table->index(['laporan_id', 'bagian', 'urutan'], 'pk_item_laporan_bagian_idx');
        });

        Schema::create('posisi_keuangan_rekening', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('laporan_id')->constrained('posisi_keuangan_laporan')->cascadeOnDelete();
            $table->foreignId('rekening_bank_id')->nullable()->constrained('rekening_bank')->nullOnDelete();
            $table->string('nama_bank', 120);
            $table->string('no_rekening', 64)->nullable();
            $table->string('atas_nama', 160)->nullable();
            $table->smallInteger('urutan')->default(1);
            $table->bigInteger('saldo')->default(0);
            $table->string('catatan', 255)->nullable();
            $table->timestamps();

            $table->index(['laporan_id', 'urutan'], 'pk_rekening_laporan_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('posisi_keuangan_rekening');
        Schema::dropIfExists('posisi_keuangan_item');
        Schema::dropIfExists('posisi_keuangan_laporan');
    }
};
