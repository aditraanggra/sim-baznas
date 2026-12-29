<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('metode_bayar', function (Blueprint $table): void {
            $table->string('kategori_kanal', 20)->default('non_digital')->after('butuh_rekening');
        });

        DB::table('metode_bayar')
            ->where(function ($query): void {
                $query->whereIn(DB::raw('UPPER(kode)'), ['TRANSFER', 'QRIS', 'VA', 'EWALLET'])
                    ->orWhere('butuh_rekening', true);
            })
            ->update(['kategori_kanal' => 'digital']);
    }

    public function down(): void
    {
        Schema::table('metode_bayar', function (Blueprint $table): void {
            $table->dropColumn('kategori_kanal');
        });
    }
};
