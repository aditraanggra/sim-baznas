<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('kegiatan', function (Blueprint $table) {
            $table->id();
            $table->foreignId('program_id')->constrained('program')->restrictOnDelete();
            $table->string('kode', 32)->unique();
            $table->string('nama', 160);
            $table->boolean('aktif')->default(true);
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['program_id', 'aktif']);
        });

        Schema::create('saldo_dana_pengaturan', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sumber_dana_id')->unique()->constrained('sumber_dana')->restrictOnDelete();
            $table->integer('persen_amil_bp')->default(0);
            $table->bigInteger('saldo_awal')->default(0);
            $table->text('catatan')->nullable();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('saldo_dana_penyesuaian', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sumber_dana_id')->constrained('sumber_dana')->restrictOnDelete();
            $table->date('tanggal')->index();
            $table->string('jenis', 32)->index();
            $table->bigInteger('nominal');
            $table->text('keterangan');
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['sumber_dana_id', 'tanggal']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('saldo_dana_penyesuaian');
        Schema::dropIfExists('saldo_dana_pengaturan');
        Schema::dropIfExists('kegiatan');
    }
};
