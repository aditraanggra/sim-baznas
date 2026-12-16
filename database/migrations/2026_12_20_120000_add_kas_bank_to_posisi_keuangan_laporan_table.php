<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('posisi_keuangan_laporan', function (Blueprint $table): void {
            $table->bigInteger('kas_bank')->default(0)->after('saldo_awal');
        });

        DB::statement('
            UPDATE posisi_keuangan_laporan l
            SET kas_bank = COALESCE((
                SELECT SUM(r.saldo) FROM posisi_keuangan_rekening r WHERE r.laporan_id = l.id
            ), 0)
        ');
    }

    public function down(): void
    {
        Schema::table('posisi_keuangan_laporan', function (Blueprint $table): void {
            $table->dropColumn('kas_bank');
        });
    }
};
