<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('permohonan_tambahan_dana', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('permohonan_id')->constrained('permohonan')->cascadeOnDelete();
            $table->unsignedSmallInteger('urutan')->default(1);
            $table->bigInteger('nominal_usulan');
            $table->bigInteger('nominal_disetujui')->nullable();
            $table->text('alasan');
            $table->foreignId('berkas_pendukung_id')->nullable()->constrained('berkas_privat')->nullOnDelete();
            $table->string('status', 32)->default('menunggu_acc_ketua')->index();
            $table->foreignId('diajukan_oleh')->constrained('users')->restrictOnDelete();
            $table->timestamp('diajukan_at');
            $table->foreignId('diproses_ketua_oleh')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('diproses_ketua_at')->nullable();
            $table->text('catatan_ketua')->nullable();
            $table->timestamp('dicairkan_at')->nullable();
            $table->foreignId('dibatalkan_oleh')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('dibatalkan_at')->nullable();
            $table->text('alasan_batal')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['permohonan_id', 'status']);
        });

        DB::statement(<<<'SQL'
            CREATE UNIQUE INDEX permohonan_tambahan_dana_aktif_unique
            ON permohonan_tambahan_dana (permohonan_id)
            WHERE status IN ('menunggu_acc_ketua', 'menunggu_keuangan')
        SQL);

        Schema::create('pengembalian_sisa_dana', function (Blueprint $table): void {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->string('nomor', 64)->nullable()->unique();
            $table->foreignId('permohonan_id')->constrained('permohonan')->cascadeOnDelete();
            $table->date('tanggal')->index();
            $table->bigInteger('jumlah');
            $table->foreignId('dana_kelompok_id')->constrained('dana_kelompok')->restrictOnDelete();
            $table->foreignId('sumber_dana_id')->nullable()->constrained('sumber_dana')->nullOnDelete();
            $table->foreignId('metode_bayar_id')->constrained('metode_bayar')->restrictOnDelete();
            $table->foreignId('coa_kas_id')->nullable()->constrained('coa')->nullOnDelete();
            $table->string('penyetor', 160);
            $table->text('keterangan');
            $table->foreignId('berkas_bukti_id')->nullable()->constrained('berkas_privat')->nullOnDelete();
            $table->string('status', 24)->default('final')->index();
            $table->foreignId('diterima_oleh')->constrained('users')->restrictOnDelete();
            $table->timestamp('diterima_at');
            $table->foreignId('dibatalkan_oleh')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('dibatalkan_at')->nullable();
            $table->text('alasan_batal')->nullable();
            $table->text('catatan')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['tanggal', 'status']);
        });

        DB::statement(<<<'SQL'
            CREATE UNIQUE INDEX pengembalian_sisa_dana_permohonan_final_unique
            ON pengembalian_sisa_dana (permohonan_id)
            WHERE status = 'final'
        SQL);

        Schema::table('permohonan', function (Blueprint $table): void {
            $table->bigInteger('nominal_disetujui_awal')->nullable()->after('nominal_disetujui');
            $table->bigInteger('sisa_dana_nominal')->default(0)->after('nominal_realisasi');
            $table->string('sisa_dana_status', 32)->default('tidak_ada')->index()->after('sisa_dana_nominal');
        });

        Schema::table('pengeluaran_kas', function (Blueprint $table): void {
            $table->foreignId('permohonan_tambahan_dana_id')
                ->nullable()
                ->after('permohonan_id')
                ->constrained('permohonan_tambahan_dana')
                ->nullOnDelete();
        });

        DB::statement('DROP INDEX IF EXISTS pengeluaran_kas_permohonan_aktif_unique');

        DB::statement(<<<'SQL'
            CREATE UNIQUE INDEX pengeluaran_kas_permohonan_awal_aktif_unique
            ON pengeluaran_kas (permohonan_id)
            WHERE permohonan_id IS NOT NULL AND permohonan_tambahan_dana_id IS NULL AND status <> 'batal'
        SQL);

        DB::statement(<<<'SQL'
            CREATE UNIQUE INDEX pengeluaran_kas_tambahan_dana_aktif_unique
            ON pengeluaran_kas (permohonan_tambahan_dana_id)
            WHERE permohonan_tambahan_dana_id IS NOT NULL AND status <> 'batal'
        SQL);

        DB::statement('DROP VIEW IF EXISTS v_bku_kas_masuk');

        DB::statement(<<<'SQL'
            CREATE OR REPLACE VIEW v_bku_kas_masuk AS
            SELECT
                pi.id AS penerimaan_item_id,
                p.id AS penerimaan_id,
                p.tanggal,
                p.nomor AS nomor_transaksi,
                kw.nomor AS nomor_kwitansi,
                p.muzakki_id,
                m.nama AS nama_muzakki,
                p.upz_id,
                pi.sumber_dana_id,
                sd.kode AS kode_sumber_dana,
                sd.nama AS nama_sumber_dana,
                sd.dana_kelompok_id,
                dk.kode AS kode_kelompok,
                dk.nama AS nama_kelompok,
                p.metode_bayar_id,
                mb.nama AS nama_metode_bayar,
                p.rekening_id,
                COALESCE(rb.bank || ' - ' || rb.no_rekening, 'Kas Tunai') AS nama_rekening,
                COALESCE(rb.coa_id, (SELECT coa_kas_tunai_id FROM keuangan_pengaturan ORDER BY id LIMIT 1)) AS coa_kas_id,
                COALESCE(NULLIF(pi.keterangan, ''), p.catatan, 'Penerimaan ' || sd.nama) AS keterangan,
                pi.jumlah::bigint AS jumlah,
                'penerimaan_item'::varchar(32) AS sumber_tabel,
                'penerimaan'::varchar(32) AS jenis_masuk
            FROM penerimaan_item pi
            JOIN penerimaan p ON p.id = pi.penerimaan_id
            JOIN muzakki m ON m.id = p.muzakki_id
            JOIN sumber_dana sd ON sd.id = pi.sumber_dana_id
            JOIN dana_kelompok dk ON dk.id = sd.dana_kelompok_id
            JOIN metode_bayar mb ON mb.id = p.metode_bayar_id
            LEFT JOIN rekening_bank rb ON rb.id = p.rekening_id
            LEFT JOIN kwitansi kw ON kw.penerimaan_id = p.id
            WHERE p.status = 'final'

            UNION ALL

            SELECT
                psd.id AS penerimaan_item_id,
                NULL::bigint AS penerimaan_id,
                psd.tanggal,
                psd.nomor AS nomor_transaksi,
                psd.nomor AS nomor_kwitansi,
                NULL::bigint AS muzakki_id,
                psd.penyetor AS nama_muzakki,
                NULL::bigint AS upz_id,
                psd.sumber_dana_id,
                COALESCE(sd.kode, 'UMK') AS kode_sumber_dana,
                COALESCE(sd.nama, 'Uang Muka Penyaluran') AS nama_sumber_dana,
                psd.dana_kelompok_id,
                dk.kode AS kode_kelompok,
                dk.nama AS nama_kelompok,
                psd.metode_bayar_id,
                mb.nama AS nama_metode_bayar,
                NULL::bigint AS rekening_id,
                'Kas Tunai'::text AS nama_rekening,
                COALESCE(psd.coa_kas_id, (SELECT coa_kas_tunai_id FROM keuangan_pengaturan ORDER BY id LIMIT 1)) AS coa_kas_id,
                psd.keterangan,
                psd.jumlah::bigint AS jumlah,
                'pengembalian_sisa_dana'::varchar(32) AS sumber_tabel,
                'pengembalian_uang_muka'::varchar(32) AS jenis_masuk
            FROM pengembalian_sisa_dana psd
            JOIN dana_kelompok dk ON dk.id = psd.dana_kelompok_id
            JOIN metode_bayar mb ON mb.id = psd.metode_bayar_id
            LEFT JOIN sumber_dana sd ON sd.id = psd.sumber_dana_id
            WHERE psd.status = 'final'
        SQL);
    }

    public function down(): void
    {
        DB::statement('DROP VIEW IF EXISTS v_bku_kas_masuk');

        DB::statement(<<<'SQL'
            CREATE VIEW v_bku_kas_masuk AS
            SELECT
                pi.id AS penerimaan_item_id,
                p.id AS penerimaan_id,
                p.tanggal,
                p.nomor AS nomor_transaksi,
                kw.nomor AS nomor_kwitansi,
                p.muzakki_id,
                m.nama AS nama_muzakki,
                p.upz_id,
                pi.sumber_dana_id,
                sd.kode AS kode_sumber_dana,
                sd.nama AS nama_sumber_dana,
                sd.dana_kelompok_id,
                dk.kode AS kode_kelompok,
                dk.nama AS nama_kelompok,
                p.metode_bayar_id,
                mb.nama AS nama_metode_bayar,
                p.rekening_id,
                COALESCE(rb.bank || ' - ' || rb.no_rekening, 'Kas Tunai') AS nama_rekening,
                COALESCE(rb.coa_id, (SELECT coa_kas_tunai_id FROM keuangan_pengaturan ORDER BY id LIMIT 1)) AS coa_kas_id,
                COALESCE(NULLIF(pi.keterangan, ''), p.catatan, 'Penerimaan ' || sd.nama) AS keterangan,
                pi.jumlah::bigint AS jumlah
            FROM penerimaan_item pi
            JOIN penerimaan p ON p.id = pi.penerimaan_id
            JOIN muzakki m ON m.id = p.muzakki_id
            JOIN sumber_dana sd ON sd.id = pi.sumber_dana_id
            JOIN dana_kelompok dk ON dk.id = sd.dana_kelompok_id
            JOIN metode_bayar mb ON mb.id = p.metode_bayar_id
            LEFT JOIN rekening_bank rb ON rb.id = p.rekening_id
            LEFT JOIN kwitansi kw ON kw.penerimaan_id = p.id
            WHERE p.status = 'final'
        SQL);

        DB::statement('DROP INDEX IF EXISTS pengeluaran_kas_tambahan_dana_aktif_unique');
        DB::statement('DROP INDEX IF EXISTS pengeluaran_kas_permohonan_awal_aktif_unique');

        Schema::table('pengeluaran_kas', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('permohonan_tambahan_dana_id');
        });

        DB::statement(<<<'SQL'
            CREATE UNIQUE INDEX pengeluaran_kas_permohonan_aktif_unique
            ON pengeluaran_kas (permohonan_id)
            WHERE permohonan_id IS NOT NULL AND status <> 'batal'
        SQL);

        Schema::table('permohonan', function (Blueprint $table): void {
            $table->dropColumn([
                'nominal_disetujui_awal',
                'sisa_dana_nominal',
                'sisa_dana_status',
            ]);
        });

        DB::statement('DROP INDEX IF EXISTS pengembalian_sisa_dana_permohonan_final_unique');
        Schema::dropIfExists('pengembalian_sisa_dana');

        DB::statement('DROP INDEX IF EXISTS permohonan_tambahan_dana_aktif_unique');
        Schema::dropIfExists('permohonan_tambahan_dana');
    }
};
