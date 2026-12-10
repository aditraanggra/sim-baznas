<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pemohon', function (Blueprint $table) {
            $table->id();
            $table->string('kode', 32)->unique();
            $table->string('jenis', 24)->default('perorangan')->index();
            $table->string('nama', 160)->index();
            $table->text('nik_encrypted')->nullable();
            $table->string('nik_hash', 64)->nullable()->index();
            $table->string('nik_masked', 32)->nullable();
            $table->string('telepon', 32)->nullable();
            $table->string('telepon_norm', 32)->nullable()->index();
            $table->string('hubungan', 100)->nullable();
            $table->text('alamat')->nullable();
            $table->foreignId('kecamatan_id')->nullable()->constrained('kecamatan')->nullOnDelete();
            $table->foreignId('desa_id')->nullable()->constrained('desa')->nullOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('penanggung_jawab', 160)->nullable();
            $table->text('nik_pj_encrypted')->nullable();
            $table->string('nik_pj_hash', 64)->nullable()->index();
            $table->string('nik_pj_masked', 32)->nullable();
            $table->string('jenis_kelamin_pj', 16)->nullable();
            $table->text('alamat_pj')->nullable();
            $table->foreignId('kecamatan_pj_id')->nullable()->constrained('kecamatan')->nullOnDelete();
            $table->foreignId('desa_pj_id')->nullable()->constrained('desa')->nullOnDelete();
            $table->boolean('aktif')->default(true);
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::table('mustahik', function (Blueprint $table) {
            $table->text('alamat_domisili')->nullable()->after('alamat');
            $table->text('alamat_usaha')->nullable()->after('alamat_domisili');
            $table->text('nik_pj_encrypted')->nullable()->after('penanggung_jawab');
            $table->string('nik_pj_hash', 64)->nullable()->index()->after('nik_pj_encrypted');
            $table->string('nik_pj_masked', 32)->nullable()->after('nik_pj_hash');
            $table->string('jenis_kelamin_pj', 16)->nullable()->after('nik_pj_masked');
            $table->text('alamat_pj')->nullable()->after('jenis_kelamin_pj');
            $table->foreignId('kecamatan_pj_id')->nullable()->after('alamat_pj')->constrained('kecamatan')->nullOnDelete();
            $table->foreignId('desa_pj_id')->nullable()->after('kecamatan_pj_id')->constrained('desa')->nullOnDelete();
        });

        Schema::table('permohonan', function (Blueprint $table) {
            $table->foreignId('pemohon_id')->nullable()->after('mustahik_id')->constrained('pemohon')->nullOnDelete();
            $table->foreignId('pemohon_user_id')->nullable()->after('pemohon_id')->constrained('users')->nullOnDelete();
            $table->foreignId('pemohon_kecamatan_id')->nullable()->after('pemohon_alamat')->constrained('kecamatan')->nullOnDelete();
            $table->foreignId('pemohon_desa_id')->nullable()->after('pemohon_kecamatan_id')->constrained('desa')->nullOnDelete();
        });

        Schema::table('permohonan_penerima_manfaat', function (Blueprint $table) {
            $table->string('jenis', 24)->nullable()->after('mustahik_id');
            $table->text('alamat_domisili')->nullable()->after('alamat');
            $table->text('alamat_usaha')->nullable()->after('alamat_domisili');
        });

        Schema::table('kegiatan', function (Blueprint $table) {
            $table->bigInteger('standar_nominal_min')->nullable()->after('nama');
            $table->bigInteger('standar_nominal_maks')->nullable()->after('standar_nominal_min');
            $table->text('keterangan_standar_bantuan')->nullable()->after('standar_nominal_maks');
        });
    }

    public function down(): void
    {
        Schema::table('kegiatan', function (Blueprint $table) {
            $table->dropColumn([
                'standar_nominal_min',
                'standar_nominal_maks',
                'keterangan_standar_bantuan',
            ]);
        });

        Schema::table('permohonan_penerima_manfaat', function (Blueprint $table) {
            $table->dropColumn([
                'jenis',
                'alamat_domisili',
                'alamat_usaha',
            ]);
        });

        Schema::table('permohonan', function (Blueprint $table) {
            $table->dropConstrainedForeignId('pemohon_desa_id');
            $table->dropConstrainedForeignId('pemohon_kecamatan_id');
            $table->dropConstrainedForeignId('pemohon_user_id');
            $table->dropConstrainedForeignId('pemohon_id');
        });

        Schema::table('mustahik', function (Blueprint $table) {
            $table->dropConstrainedForeignId('desa_pj_id');
            $table->dropConstrainedForeignId('kecamatan_pj_id');
            $table->dropColumn([
                'alamat_domisili',
                'alamat_usaha',
                'nik_pj_encrypted',
                'nik_pj_hash',
                'nik_pj_masked',
                'jenis_kelamin_pj',
                'alamat_pj',
            ]);
        });

        Schema::dropIfExists('pemohon');
    }
};
