<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('jabatan', function (Blueprint $table) {
            $table->id();
            $table->string('kode', 40)->unique();
            $table->string('nama', 120);
            $table->string('kelompok', 32)->default('pelaksana');
            $table->foreignId('bidang_id')->nullable()->constrained('bidang')->nullOnDelete();
            $table->unsignedSmallInteger('urutan')->default(100);
            $table->boolean('aktif')->default(true);
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('amil', function (Blueprint $table) {
            $table->id();
            $table->string('nip', 64)->nullable()->unique();
            $table->string('nama', 255);
            $table->foreignId('foto_berkas_id')->nullable()->constrained('berkas_privat')->nullOnDelete();
            $table->text('nik_encrypted')->nullable();
            $table->string('nik_hash', 64)->nullable()->unique();
            $table->string('nik_masked', 32)->nullable();
            $table->string('tempat_lahir', 120)->nullable();
            $table->date('tanggal_lahir')->nullable();
            $table->string('jenis_kelamin', 1)->nullable();
            $table->string('telepon', 32)->nullable();
            $table->string('email', 255)->nullable()->index();
            $table->text('alamat')->nullable();
            $table->string('pendidikan_terakhir', 32)->nullable();
            $table->foreignId('jabatan_id')->nullable()->constrained('jabatan')->nullOnDelete();
            $table->string('jabatan_catatan', 120)->nullable();
            $table->foreignId('bidang_id')->nullable()->constrained('bidang')->nullOnDelete();
            $table->string('status_kepegawaian', 32)->default('tetap');
            $table->string('status_aktif', 24)->default('aktif')->index();
            $table->date('tanggal_masuk')->nullable();
            $table->date('tanggal_berhenti')->nullable();
            $table->string('nomor_sk_terakhir', 120)->nullable();
            $table->text('catatan')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('amil_dokumen', function (Blueprint $table) {
            $table->id();
            $table->foreignId('amil_id')->constrained('amil')->cascadeOnDelete();
            $table->string('jenis', 40)->index();
            $table->string('judul', 180);
            $table->string('nomor_dokumen', 120)->nullable();
            $table->date('tanggal_terbit')->nullable();
            $table->date('berlaku_mulai')->nullable();
            $table->date('berlaku_sampai')->nullable()->index();
            $table->boolean('adalah_sk_aktif')->default(false);
            $table->foreignId('berkas_privat_id')->nullable()->constrained('berkas_privat')->nullOnDelete();
            $table->text('keterangan')->nullable();
            $table->timestamp('diarsipkan_at')->nullable()->index();
            $table->foreignId('diarsipkan_oleh')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::table('users', function (Blueprint $table) {
            $table->foreignId('amil_id')->nullable()->unique()->after('upz_id')->constrained('amil')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropConstrainedForeignId('amil_id');
        });

        Schema::dropIfExists('amil_dokumen');
        Schema::dropIfExists('amil');
        Schema::dropIfExists('jabatan');
    }
};
