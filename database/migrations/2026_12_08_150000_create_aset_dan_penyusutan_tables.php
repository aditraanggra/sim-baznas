<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('kondisi_aset', function (Blueprint $table) {
            $table->id();
            $table->string('kode', 24)->unique();
            $table->string('nama', 64)->unique();
            $table->smallInteger('urutan')->default(0);
            $table->boolean('aktif')->default(true);
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('kategori_aset', function (Blueprint $table) {
            $table->id();
            $table->string('kode', 24)->unique();
            $table->string('nama', 128)->unique();
            $table->integer('umur_ekonomis_bulan')->default(48);
            $table->smallInteger('nilai_residu_persen')->default(0);
            $table->unsignedBigInteger('coa_id')->nullable();
            $table->boolean('aktif')->default(true);
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('aset', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->string('nomor_aset', 64)->unique();
            $table->foreignId('kategori_aset_id')->constrained('kategori_aset')->restrictOnDelete();
            $table->foreignId('kondisi_id')->constrained('kondisi_aset')->restrictOnDelete();
            $table->foreignId('bidang_id')->nullable()->constrained('bidang')->nullOnDelete();
            $table->foreignId('penanggung_jawab_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('penanggung_jawab_nama', 128)->nullable();
            $table->string('nama', 160);
            $table->string('merk_tipe', 128)->nullable();
            $table->string('nomor_seri', 128)->nullable();
            $table->string('sumber_perolehan', 64)->nullable();
            $table->date('tanggal_perolehan');
            $table->bigInteger('nilai_perolehan');
            $table->integer('umur_ekonomis_bulan');
            $table->smallInteger('nilai_residu_persen')->default(0);
            $table->string('lokasi', 160);
            $table->text('keterangan')->nullable();
            $table->foreignId('berkas_foto_id')->nullable()->constrained('berkas_privat')->nullOnDelete();
            $table->foreignId('berkas_bukti_id')->nullable()->constrained('berkas_privat')->nullOnDelete();
            $table->string('status', 24)->default('aktif');
            $table->string('hapus_buku_status', 24)->nullable();
            $table->text('hapus_buku_alasan')->nullable();
            $table->foreignId('hapus_buku_diminta_oleh')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('hapus_buku_diminta_at')->nullable();
            $table->foreignId('hapus_buku_diputuskan_oleh')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('hapus_buku_diputuskan_at')->nullable();
            $table->text('hapus_buku_catatan')->nullable();
            $table->date('tanggal_hapus_buku')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['status', 'kategori_aset_id']);
            $table->index(['bidang_id']);
            $table->index(['hapus_buku_status']);
            $table->index(['tanggal_perolehan']);
        });

        Schema::create('periode_akuntansi', function (Blueprint $table) {
            $table->id();
            $table->smallInteger('tahun');
            $table->smallInteger('bulan');
            $table->string('status', 16)->default('terbuka');
            $table->foreignId('ditutup_oleh')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('ditutup_at')->nullable();
            $table->foreignId('dibuka_kembali_oleh')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('dibuka_kembali_at')->nullable();
            $table->text('alasan_buka_kembali')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['tahun', 'bulan']);
        });

        Schema::create('penyusutan_aset', function (Blueprint $table) {
            $table->id();
            $table->foreignId('aset_id')->constrained('aset')->restrictOnDelete();
            $table->foreignId('periode_id')->constrained('periode_akuntansi')->restrictOnDelete();
            $table->integer('bulan_ke');
            $table->bigInteger('jumlah_susut');
            $table->bigInteger('akumulasi_setelah');
            $table->bigInteger('nilai_buku_setelah');
            $table->foreignId('dihitung_oleh')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('dihitung_at');
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['aset_id', 'periode_id']);
        });

        DB::statement(<<<'SQL'
CREATE OR REPLACE VIEW v_nilai_buku_aset AS
SELECT
    a.id AS aset_id,
    a.uuid,
    a.nomor_aset,
    a.nama,
    a.kategori_aset_id,
    a.kondisi_id,
    a.bidang_id,
    a.penanggung_jawab_id,
    a.penanggung_jawab_nama,
    a.lokasi,
    a.tanggal_perolehan,
    a.nilai_perolehan,
    a.umur_ekonomis_bulan,
    a.nilai_residu_persen,
    ROUND((a.nilai_perolehan::numeric * a.nilai_residu_persen::numeric) / 100.0)::bigint AS nilai_residu,
    a.status,
    a.hapus_buku_status,
    COALESCE(p.akumulasi_penyusutan, 0)::bigint AS akumulasi_penyusutan,
    COALESCE(p.jumlah_periode_susut, 0)::integer AS jumlah_periode_susut,
    GREATEST(0::bigint, a.nilai_perolehan - COALESCE(p.akumulasi_penyusutan, 0)::bigint) AS nilai_buku
FROM aset a
LEFT JOIN (
    SELECT
        aset_id,
        SUM(jumlah_susut)::bigint AS akumulasi_penyusutan,
        COUNT(*)::integer AS jumlah_periode_susut
    FROM penyusutan_aset
    GROUP BY aset_id
) p ON p.aset_id = a.id
SQL);
    }

    public function down(): void
    {
        DB::statement('DROP VIEW IF EXISTS v_nilai_buku_aset');
        Schema::dropIfExists('penyusutan_aset');
        Schema::dropIfExists('periode_akuntansi');
        Schema::dropIfExists('aset');
        Schema::dropIfExists('kategori_aset');
        Schema::dropIfExists('kondisi_aset');
    }
};
