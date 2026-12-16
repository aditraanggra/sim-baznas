<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('coa', function (Blueprint $table) {
            $table->id();
            $table->string('kode', 32)->unique();
            $table->string('nama', 160);
            $table->foreignId('parent_id')->nullable()->constrained('coa')->restrictOnDelete();
            $table->smallInteger('level')->default(1);
            $table->string('tipe', 24)->index();
            $table->string('sub_tipe', 48)->nullable();
            $table->string('posisi_normal', 8);
            $table->foreignId('dana_kelompok_id')->nullable()->constrained('dana_kelompok')->nullOnDelete();
            $table->string('kelompok_psak', 16)->default('umum');
            $table->string('kategori_arus_kas', 24)->nullable();
            $table->boolean('bisa_diposting')->default(true);
            $table->boolean('is_sistem')->default(false);
            $table->integer('urutan')->default(0);
            $table->text('keterangan')->nullable();
            $table->boolean('aktif')->default(true);
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['parent_id', 'urutan']);
        });

        Schema::create('keuangan_pengaturan', function (Blueprint $table) {
            $table->id();
            $table->date('tanggal_cutover')->nullable();
            $table->smallInteger('tahun_buku_aktif')->nullable();
            $table->foreignId('coa_kas_tunai_id')->nullable()->constrained('coa')->nullOnDelete();
            $table->foreignId('coa_piutang_default_id')->nullable()->constrained('coa')->nullOnDelete();
            $table->foreignId('coa_hak_amil_terima_id')->nullable()->constrained('coa')->nullOnDelete();
            $table->foreignId('coa_selisih_kas_lebih_id')->nullable()->constrained('coa')->nullOnDelete();
            $table->foreignId('coa_selisih_kas_kurang_id')->nullable()->constrained('coa')->nullOnDelete();
            $table->text('catatan')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::table('rekening_bank', function (Blueprint $table) {
            $table->foreign('coa_id')->references('id')->on('coa')->nullOnDelete();
        });

        Schema::table('kategori_aset', function (Blueprint $table) {
            $table->foreign('coa_id')->references('id')->on('coa')->nullOnDelete();
            $table->foreignId('coa_beban_penyusutan_id')->nullable()->after('coa_id')->constrained('coa')->nullOnDelete();
            $table->foreignId('coa_akumulasi_penyusutan_id')->nullable()->after('coa_beban_penyusutan_id')->constrained('coa')->nullOnDelete();
        });

        Schema::table('sumber_dana', function (Blueprint $table) {
            $table->foreignId('coa_penerimaan_id')->nullable()->after('terikat')->constrained('coa')->nullOnDelete();
            $table->foreignId('coa_penyaluran_id')->nullable()->after('coa_penerimaan_id')->constrained('coa')->nullOnDelete();
            $table->foreignId('coa_hak_amil_id')->nullable()->after('coa_penyaluran_id')->constrained('coa')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('sumber_dana', function (Blueprint $table) {
            $table->dropConstrainedForeignId('coa_hak_amil_id');
            $table->dropConstrainedForeignId('coa_penyaluran_id');
            $table->dropConstrainedForeignId('coa_penerimaan_id');
        });

        Schema::table('kategori_aset', function (Blueprint $table) {
            $table->dropConstrainedForeignId('coa_akumulasi_penyusutan_id');
            $table->dropConstrainedForeignId('coa_beban_penyusutan_id');
            $table->dropForeign(['coa_id']);
        });

        Schema::table('rekening_bank', function (Blueprint $table) {
            $table->dropForeign(['coa_id']);
        });

        Schema::dropIfExists('keuangan_pengaturan');
        Schema::dropIfExists('coa');
    }
};
