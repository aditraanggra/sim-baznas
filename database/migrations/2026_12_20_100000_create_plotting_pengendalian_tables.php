<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('plotting_pengendalian', function (Blueprint $table): void {
            $table->id();
            $table->smallInteger('tahun');
            $table->smallInteger('bulan');
            $table->foreignId('pos_anggaran_id')->constrained('pos_anggaran')->restrictOnDelete();
            $table->bigInteger('nilai')->default(0);
            $table->text('catatan')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['tahun', 'bulan', 'pos_anggaran_id'], 'plotting_pengendalian_unik');
            $table->index(['tahun', 'bulan'], 'plotting_pengendalian_periode_idx');
        });

        Schema::create('plotting_pengendalian_periode', function (Blueprint $table): void {
            $table->id();
            $table->smallInteger('tahun');
            $table->smallInteger('bulan');
            $table->boolean('terkunci')->default(false);
            $table->foreignId('dikunci_oleh')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('dikunci_at')->nullable();
            $table->text('alasan_terakhir')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['tahun', 'bulan'], 'plotting_periode_unik');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('plotting_pengendalian_periode');
        Schema::dropIfExists('plotting_pengendalian');
    }
};
