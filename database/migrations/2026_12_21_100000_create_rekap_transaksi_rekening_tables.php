<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('rekening_bank_saldo_awal', function (Blueprint $table) {
            $table->id();
            $table->foreignId('rekening_bank_id')
                ->unique()
                ->constrained('rekening_bank')
                ->restrictOnDelete();
            $table->date('tanggal_mulai');
            $table->bigInteger('saldo_awal')->default(0);
            $table->text('catatan')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('rekening_transaksi', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->string('nomor', 64)->nullable()->unique();
            $table->date('tanggal')->index();
            $table->foreignId('rekening_bank_id')
                ->constrained('rekening_bank')
                ->restrictOnDelete();
            $table->string('arah', 16)->index(); // masuk | keluar
            $table->string('sumber_masuk', 24)->nullable(); // berita_acara | non_ba | pindah_buku
            $table->string('kategori', 48)->index();
            $table->bigInteger('nominal');
            $table->string('no_referensi', 100)->nullable();
            $table->text('keterangan');
            $table->foreignId('berkas_bukti_id')->nullable()->constrained('berkas_privat')->nullOnDelete();
            $table->foreignId('pasangan_transaksi_id')
                ->nullable()
                ->constrained('rekening_transaksi')
                ->nullOnDelete();
            $table->boolean('perlu_penyesuaian_ba')->default(false);
            $table->text('catatan_penyesuaian_ba')->nullable();
            $table->string('status', 16)->default('draft')->index(); // draft | final | batal
            $table->foreignId('difinalkan_oleh')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('difinalkan_at')->nullable();
            $table->foreignId('dibatalkan_oleh')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('dibatalkan_at')->nullable();
            $table->text('alasan_batal')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['rekening_bank_id', 'status', 'tanggal'], 'rekening_trx_bank_status_tgl_idx');
        });

        Schema::create('rekening_transaksi_ba', function (Blueprint $table) {
            $table->id();
            $table->foreignId('rekening_transaksi_id')
                ->constrained('rekening_transaksi')
                ->cascadeOnDelete();
            $table->foreignId('berita_acara_penerimaan_id')
                ->constrained('berita_acara_penerimaan')
                ->restrictOnDelete();
            $table->bigInteger('nominal_alokasi');
            $table->string('catatan', 255)->nullable();
            $table->timestamps();

            $table->unique(['rekening_transaksi_id', 'berita_acara_penerimaan_id'], 'rekening_trx_ba_unik');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('rekening_transaksi_ba');
        Schema::dropIfExists('rekening_transaksi');
        Schema::dropIfExists('rekening_bank_saldo_awal');
    }
};
