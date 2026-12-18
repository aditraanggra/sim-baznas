<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('user_profiles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained('users')->cascadeOnDelete();
            $table->foreignId('foto_berkas_id')->nullable()->constrained('berkas_privat')->nullOnDelete();
            $table->text('nik_encrypted')->nullable();
            $table->string('nik_hash', 64)->nullable()->index();
            $table->string('nik_masked', 32)->nullable();
            $table->string('tempat_lahir', 120)->nullable();
            $table->date('tanggal_lahir')->nullable();
            $table->string('jenis_kelamin', 1)->nullable();
            $table->string('telepon', 32)->nullable();
            $table->text('alamat')->nullable();
            $table->string('pendidikan_terakhir', 32)->nullable();
            $table->string('nip', 64)->nullable()->index();
            $table->string('jabatan', 120)->nullable();
            $table->foreignId('bidang_id')->nullable()->constrained('bidang')->nullOnDelete();
            $table->string('status_kepegawaian', 32)->nullable();
            $table->date('tanggal_masuk')->nullable();
            $table->string('nomor_sk', 120)->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('user_profiles');
    }
};
