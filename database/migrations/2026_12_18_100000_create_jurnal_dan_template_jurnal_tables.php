<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('template_jurnal', function (Blueprint $table) {
            $table->id();
            $table->string('kode', 48)->unique();
            $table->string('nama', 160);
            $table->string('jenis_transaksi', 32)->index();
            $table->foreignId('dana_kelompok_id')->nullable()->constrained('dana_kelompok')->nullOnDelete();
            $table->text('keterangan')->nullable();
            $table->boolean('aktif')->default(true);
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('template_jurnal_baris', function (Blueprint $table) {
            $table->id();
            $table->foreignId('template_jurnal_id')->constrained('template_jurnal')->cascadeOnDelete();
            $table->smallInteger('urutan')->default(1);
            $table->string('posisi', 8);
            $table->foreignId('coa_id')->nullable()->constrained('coa')->nullOnDelete();
            $table->string('sumber_akun', 32)->default('tetap');
            $table->string('keterangan_baris', 255)->nullable();
            $table->timestamps();
        });

        Schema::create('jurnal', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->string('nomor', 64)->unique();
            $table->date('tanggal')->index();
            $table->foreignId('periode_id')->constrained('periode_akuntansi')->restrictOnDelete();
            $table->string('sumber', 24)->index();
            $table->string('ref_tabel', 64)->nullable();
            $table->unsignedBigInteger('ref_id')->nullable();
            $table->foreignId('jurnal_asal_id')->nullable()->constrained('jurnal')->nullOnDelete();
            $table->text('keterangan');
            $table->bigInteger('total_debit');
            $table->bigInteger('total_kredit');
            $table->string('status', 24)->default('draft')->index();
            $table->foreignId('dibuat_oleh')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('diposting_oleh')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('diposting_at')->nullable();
            $table->foreignId('dibatalkan_oleh')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('dibatalkan_at')->nullable();
            $table->text('alasan_batal')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['periode_id', 'status']);
            $table->index(['ref_tabel', 'ref_id']);
        });

        DB::statement(<<<'SQL'
            CREATE UNIQUE INDEX jurnal_otomatis_ref_unik
            ON jurnal (ref_tabel, ref_id)
            WHERE sumber = 'otomatis'
              AND status <> 'batal'
              AND ref_tabel IS NOT NULL
              AND ref_id IS NOT NULL
        SQL);

        Schema::create('jurnal_detail', function (Blueprint $table) {
            $table->id();
            $table->foreignId('jurnal_id')->constrained('jurnal')->cascadeOnDelete();
            $table->foreignId('coa_id')->constrained('coa')->restrictOnDelete();
            $table->foreignId('dana_kelompok_id')->nullable()->constrained('dana_kelompok')->nullOnDelete();
            $table->string('uraian', 255)->nullable();
            $table->bigInteger('debit')->default(0);
            $table->bigInteger('kredit')->default(0);
            $table->smallInteger('urutan')->default(0);
            $table->timestamps();

            $table->index(['coa_id', 'jurnal_id']);
            $table->index(['dana_kelompok_id', 'coa_id']);
        });

        Schema::table('cash_opname', function (Blueprint $table) {
            $table->foreign('jurnal_penyesuaian_id')->references('id')->on('jurnal')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('cash_opname', function (Blueprint $table) {
            $table->dropForeign(['jurnal_penyesuaian_id']);
        });

        Schema::dropIfExists('jurnal_detail');
        DB::statement('DROP INDEX IF EXISTS jurnal_otomatis_ref_unik');
        Schema::dropIfExists('jurnal');
        Schema::dropIfExists('template_jurnal_baris');
        Schema::dropIfExists('template_jurnal');
    }
};
