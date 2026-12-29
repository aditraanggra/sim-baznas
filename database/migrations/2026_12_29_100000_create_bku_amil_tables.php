<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('bku_settings', function (Blueprint $table): void {
            $table->string('skey', 100)->primary();
            $table->text('svalue');
            $table->timestamps();
        });

        Schema::create('bku_pencairan', function (Blueprint $table): void {
            $table->id();
            $table->date('tanggal')->index();
            $table->string('nota', 100)->default('Khusus');
            $table->string('untuk', 255)->default('');
            $table->string('dari', 255)->default('');
            $table->text('lampiran')->nullable();
            $table->string('perihal', 255)->default('');
            $table->string('nama_bank', 150)->default('');
            $table->bigInteger('nominal')->default(0);
            $table->text('catatan')->nullable();
            $table->string('diajukan_oleh', 150)->default('');
            $table->string('diperiksa', 150)->default('');
            $table->string('diketahui', 150)->default('');
            $table->string('disetujui', 150)->default('');
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->softDeletes();
            $table->timestamps();
        });

        Schema::create('bku_pencairan_item', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('pencairan_id')->constrained('bku_pencairan')->cascadeOnDelete();
            $table->string('keterangan', 255)->default('');
            $table->bigInteger('nominal')->default(0);
            $table->string('sumber_dana', 100)->default('');
            $table->timestamps();
        });

        Schema::create('bku_pencairan_bank', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('pencairan_id')->constrained('bku_pencairan')->cascadeOnDelete();
            $table->string('nama_bank', 150)->default('');
            $table->bigInteger('nominal')->default(0);
            $table->timestamps();
        });

        Schema::create('bku_debit', function (Blueprint $table): void {
            $table->id();
            $table->date('tanggal')->index();
            $table->string('nama', 150);
            $table->string('nama_bank', 150)->nullable();
            $table->text('uraian');
            $table->bigInteger('debit')->default(0);
            $table->string('jenis_dana', 100)->default('Dana Infaq');
            $table->text('keterangan')->nullable();
            $table->foreignId('pencairan_id')->nullable()->constrained('bku_pencairan')->nullOnDelete();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->softDeletes();
            $table->timestamps();

            $table->index('pencairan_id');
        });

        Schema::create('bku_kredit', function (Blueprint $table): void {
            $table->id();
            $table->date('tanggal')->index();
            $table->string('pemohon', 150);
            $table->string('penerima', 150);
            $table->text('uraian');
            $table->bigInteger('kredit')->default(0);
            $table->string('akun_keuangan', 150)->default('');
            $table->string('jenis_dana', 50)->default('Amil');
            $table->string('program', 100)->default('');
            $table->string('nama_bank', 150)->default('');
            $table->string('asnaf', 30)->default('');
            $table->jsonb('rincian_dinas')->nullable();
            $table->string('bidang', 100)->default('');
            $table->integer('pm_orang')->default(0);
            $table->string('pm_lembaga', 50)->default('0');
            $table->bigInteger('histori_nominal')->default(0);
            $table->string('verifikasi', 50)->default('Belum Diverifikasi');
            $table->text('keterangan')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->softDeletes();
            $table->timestamps();

            $table->index('jenis_dana');
            $table->index('program');
            $table->index('akun_keuangan');
        });

        Schema::create('bku_cash_opname', function (Blueprint $table): void {
            $table->id();
            $table->date('tanggal')->index();
            $table->integer('kertas_100000')->default(0);
            $table->integer('kertas_50000')->default(0);
            $table->integer('kertas_20000')->default(0);
            $table->integer('kertas_10000')->default(0);
            $table->integer('kertas_5000')->default(0);
            $table->integer('kertas_2000')->default(0);
            $table->integer('kertas_1000')->default(0);
            $table->integer('logam_1000')->default(0);
            $table->integer('logam_500')->default(0);
            $table->integer('logam_200')->default(0);
            $table->integer('logam_100')->default(0);
            $table->integer('logam_50')->default(0);
            $table->bigInteger('total_kertas')->default(0);
            $table->bigInteger('total_logam')->default(0);
            $table->bigInteger('total_tunai')->default(0);
            $table->bigInteger('saldo_accounting')->default(0);
            $table->bigInteger('selisih')->default(0);
            $table->text('keterangan')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->softDeletes();
            $table->timestamps();
        });

        Schema::create('bku_materai_masuk', function (Blueprint $table): void {
            $table->id();
            $table->date('tanggal')->index();
            $table->string('uraian', 255)->default('');
            $table->string('sumber', 150)->default('');
            $table->integer('jumlah_lembar')->default(0);
            $table->bigInteger('harga_satuan')->default(10000);
            $table->bigInteger('total')->default(0);
            $table->text('keterangan')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->softDeletes();
            $table->timestamps();
        });

        Schema::create('bku_materai_keluar', function (Blueprint $table): void {
            $table->id();
            $table->date('tanggal')->index();
            $table->string('uraian', 255)->default('');
            $table->string('pemohon', 150)->default('');
            $table->integer('jumlah_lembar')->default(0);
            $table->bigInteger('harga_satuan')->default(10000);
            $table->bigInteger('total')->default(0);
            $table->text('keterangan')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->softDeletes();
            $table->timestamps();
        });

        Schema::create('bku_verifikasi_data', function (Blueprint $table): void {
            $table->id();
            $table->date('tanggal')->index();
            $table->string('pemohon', 255)->default('');
            $table->string('penerima', 255)->default('');
            $table->text('uraian')->nullable();
            $table->decimal('kredit', 18, 2)->default(0);
            $table->string('akun_keuangan', 150)->default('');
            $table->string('jenis_dana', 50)->default('');
            $table->string('program', 100)->default('');
            $table->string('bidang', 100)->default('');
            $table->integer('pm_orang')->default(0);
            $table->string('pm_lembaga', 50)->default('');
            $table->decimal('histori_nominal', 18, 2)->default(0);
            $table->text('keterangan')->nullable();
            $table->string('file_asal', 255)->default('');
            $table->string('diunggah_oleh', 100)->default('');
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->softDeletes();
            $table->timestamps();
        });

        Schema::create('bku_slip_gaji_pegawai', function (Blueprint $table): void {
            $table->id();
            $table->string('periode', 7)->default('')->index();
            $table->integer('urut')->default(0);
            $table->string('nama', 150)->default('');
            $table->string('jabatan', 150)->default('');
            $table->string('divisi', 100)->default('');
            $table->decimal('gaji_pokok', 18, 6)->default(0);
            $table->decimal('tunj_pensiun', 18, 6)->default(0);
            $table->decimal('tunj_kes', 18, 6)->default(0);
            $table->decimal('tunj_tkn', 18, 6)->default(0);
            $table->decimal('bpjs_kes', 18, 6)->default(0);
            $table->decimal('bpjs_tkn', 18, 6)->default(0);
            $table->decimal('zakat', 18, 6)->default(0);
            $table->decimal('koperasi', 18, 6)->default(0);
            $table->decimal('pensiun', 18, 6)->default(0);
            $table->decimal('pembiayaan_bjbs', 18, 6)->default(0);
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->softDeletes();
            $table->timestamps();
        });

        Schema::create('bku_slip_gaji_setting', function (Blueprint $table): void {
            $table->string('k', 50)->primary();
            $table->string('v', 255)->default('');
            $table->timestamps();
        });

        Schema::create('bku_nota', function (Blueprint $table): void {
            $table->id();
            $table->string('jenis', 20)->index(); // gaji, mamin, pendamping
            $table->string('no_resi', 100)->default('');
            $table->date('tanggal')->nullable()->index();
            $table->string('nama', 150)->default('');
            $table->string('jabatan', 150)->default('');
            $table->string('divisi', 150)->default('');
            $table->string('asnaf', 100)->default('');
            $table->string('kegiatan', 255)->default('');
            $table->string('waktu', 150)->default('');
            $table->string('sumber_dana', 100)->default('');
            $table->decimal('total', 18, 2)->default(0);
            $table->string('diperiksa_nama', 150)->default('');
            $table->string('diperiksa_jabatan', 100)->default('');
            $table->string('mengetahui1_nama', 150)->default('');
            $table->string('mengetahui1_jabatan', 100)->default('');
            $table->string('mengetahui2_nama', 150)->default('');
            $table->string('mengetahui2_jabatan', 100)->default('');
            $table->string('disetujui_nama', 150)->default('');
            $table->string('disetujui_jabatan', 100)->default('');
            $table->string('pengaju_nama', 150)->default('');
            $table->string('pengaju_jabatan', 100)->default('');
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->softDeletes();
            $table->timestamps();
        });

        Schema::create('bku_nota_item', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('nota_id')->constrained('bku_nota')->cascadeOnDelete();
            $table->integer('urut')->default(0);
            $table->string('nama_perkiraan', 200)->default('');
            $table->decimal('harga_satuan', 18, 2)->default(0);
            $table->decimal('jumlah', 12, 2)->default(1);
            $table->string('satuan', 50)->default('');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('bku_nota_item');
        Schema::dropIfExists('bku_nota');
        Schema::dropIfExists('bku_slip_gaji_setting');
        Schema::dropIfExists('bku_slip_gaji_pegawai');
        Schema::dropIfExists('bku_verifikasi_data');
        Schema::dropIfExists('bku_materai_keluar');
        Schema::dropIfExists('bku_materai_masuk');
        Schema::dropIfExists('bku_cash_opname');
        Schema::dropIfExists('bku_kredit');
        Schema::dropIfExists('bku_debit');
        Schema::dropIfExists('bku_pencairan_bank');
        Schema::dropIfExists('bku_pencairan_item');
        Schema::dropIfExists('bku_pencairan');
        Schema::dropIfExists('bku_settings');
    }
};
