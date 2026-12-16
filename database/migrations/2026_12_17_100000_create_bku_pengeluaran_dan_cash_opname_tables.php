<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pengeluaran_kas', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->string('nomor', 64)->nullable()->unique();
            $table->date('tanggal')->index();
            $table->string('jenis', 32)->index();
            $table->string('status', 24)->default('draft')->index();
            $table->text('uraian');
            $table->string('penerima', 160);
            $table->foreignId('dana_kelompok_id')->constrained('dana_kelompok')->restrictOnDelete();
            $table->foreignId('sumber_dana_id')->nullable()->constrained('sumber_dana')->nullOnDelete();
            $table->foreignId('metode_bayar_id')->constrained('metode_bayar')->restrictOnDelete();
            $table->foreignId('rekening_id')->nullable()->constrained('rekening_bank')->nullOnDelete();
            $table->foreignId('rekening_tujuan_id')->nullable()->constrained('rekening_bank')->nullOnDelete();
            $table->foreignId('coa_kas_id')->constrained('coa')->restrictOnDelete();
            $table->foreignId('coa_lawan_id')->constrained('coa')->restrictOnDelete();
            $table->foreignId('pos_anggaran_id')->nullable()->constrained('pos_anggaran')->nullOnDelete();
            $table->foreignId('aset_id')->nullable()->constrained('aset')->nullOnDelete();
            $table->bigInteger('jumlah');
            $table->foreignId('berkas_bukti_id')->nullable()->constrained('berkas_privat')->nullOnDelete();
            $table->foreignId('diajukan_oleh')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('diajukan_at')->nullable();
            $table->foreignId('disetujui_oleh')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('disetujui_at')->nullable();
            $table->foreignId('dibatalkan_oleh')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('dibatalkan_at')->nullable();
            $table->text('alasan_batal')->nullable();
            $table->text('catatan')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['tanggal', 'status']);
            $table->index(['jenis', 'status']);
        });

        Schema::create('pengeluaran_kas_cetak_log', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pengeluaran_kas_id')->constrained('pengeluaran_kas')->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->smallInteger('cetak_ke');
            $table->string('ip_address', 45)->nullable();
            $table->timestamp('waktu')->useCurrent();
        });

        Schema::create('cash_opname', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->string('nomor', 64)->unique();
            $table->date('tanggal')->index();
            $table->string('jenis_kas', 32)->default('kas_tunai');
            $table->foreignId('coa_kas_id')->constrained('coa')->restrictOnDelete();
            $table->bigInteger('saldo_buku');
            $table->bigInteger('saldo_fisik');
            $table->bigInteger('selisih');
            $table->string('status', 24)->default('draft')->index();
            $table->text('catatan')->nullable();
            $table->foreignId('petugas_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('saksi_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('final_oleh')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('final_at')->nullable();
            $table->foreignId('dibatalkan_oleh')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('dibatalkan_at')->nullable();
            $table->text('alasan_batal')->nullable();
            $table->unsignedBigInteger('jurnal_penyesuaian_id')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['tanggal', 'status']);
        });

        Schema::create('cash_opname_detail', function (Blueprint $table) {
            $table->id();
            $table->foreignId('cash_opname_id')->constrained('cash_opname')->cascadeOnDelete();
            $table->bigInteger('pecahan');
            $table->string('jenis_uang', 16);
            $table->integer('jumlah_lembar')->default(0);
            $table->bigInteger('subtotal')->default(0);
            $table->timestamps();

            $table->unique(['cash_opname_id', 'pecahan', 'jenis_uang']);
        });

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

        DB::statement(<<<'SQL'
            CREATE OR REPLACE VIEW v_bku_kas_keluar AS
            SELECT
                'penyaluran_item'::varchar(32) AS sumber_tabel,
                pyi.id AS sumber_id,
                py.id AS transaksi_id,
                py.tanggal,
                py.nomor AS nomor_transaksi,
                'penyaluran'::varchar(32) AS jenis_keluar,
                false AS adalah_mutasi,
                mu.nama AS pihak_terkait,
                COALESCE(NULLIF(pyi.uraian_barang, ''), NULLIF(pyi.keterangan, ''), pr.nama) AS uraian,
                pyi.sumber_dana_id,
                sd.nama AS nama_sumber_dana,
                sd.dana_kelompok_id,
                dk.kode AS kode_kelompok,
                dk.nama AS nama_kelompok,
                py.metode_bayar_id,
                mb.nama AS nama_metode_bayar,
                py.rekening_id,
                COALESCE(rb.bank || ' - ' || rb.no_rekening, 'Kas Tunai') AS nama_rekening,
                NULL::bigint AS rekening_tujuan_id,
                COALESCE(rb.coa_id, (SELECT coa_kas_tunai_id FROM keuangan_pengaturan ORDER BY id LIMIT 1)) AS coa_kas_id,
                sd.coa_penyaluran_id AS coa_lawan_id,
                NULL::bigint AS pos_anggaran_id,
                pyi.jumlah::bigint AS jumlah
            FROM penyaluran_item pyi
            JOIN penyaluran py ON py.id = pyi.penyaluran_id
            JOIN mustahik mu ON mu.id = py.mustahik_id
            JOIN program pr ON pr.id = py.program_id
            JOIN sumber_dana sd ON sd.id = pyi.sumber_dana_id
            JOIN dana_kelompok dk ON dk.id = sd.dana_kelompok_id
            JOIN metode_bayar mb ON mb.id = py.metode_bayar_id
            LEFT JOIN rekening_bank rb ON rb.id = py.rekening_id
            WHERE py.status = 'dicairkan'

            UNION ALL

            SELECT
                'pengeluaran_kas'::varchar(32) AS sumber_tabel,
                pk.id AS sumber_id,
                pk.id AS transaksi_id,
                pk.tanggal,
                pk.nomor AS nomor_transaksi,
                pk.jenis::varchar(32) AS jenis_keluar,
                (pk.jenis = 'mutasi_kas_bank') AS adalah_mutasi,
                pk.penerima AS pihak_terkait,
                pk.uraian,
                pk.sumber_dana_id,
                sd.nama AS nama_sumber_dana,
                pk.dana_kelompok_id,
                dk.kode AS kode_kelompok,
                dk.nama AS nama_kelompok,
                pk.metode_bayar_id,
                mb.nama AS nama_metode_bayar,
                pk.rekening_id,
                COALESCE(rb.bank || ' - ' || rb.no_rekening, 'Kas Tunai') AS nama_rekening,
                pk.rekening_tujuan_id,
                pk.coa_kas_id,
                pk.coa_lawan_id,
                pk.pos_anggaran_id,
                pk.jumlah::bigint AS jumlah
            FROM pengeluaran_kas pk
            JOIN dana_kelompok dk ON dk.id = pk.dana_kelompok_id
            JOIN metode_bayar mb ON mb.id = pk.metode_bayar_id
            LEFT JOIN sumber_dana sd ON sd.id = pk.sumber_dana_id
            LEFT JOIN rekening_bank rb ON rb.id = pk.rekening_id
            WHERE pk.status = 'final'
        SQL);

        DB::statement(<<<'SQL'
            CREATE OR REPLACE VIEW v_realisasi_rkat AS
            WITH penerimaan_nom AS (
                SELECT
                    EXTRACT(YEAR FROM p.tanggal)::int AS tahun,
                    EXTRACT(MONTH FROM p.tanggal)::int AS bulan,
                    pm.pos_anggaran_id,
                    COALESCE(SUM(pi.jumlah), 0)::bigint AS nilai_otomatis
                FROM pos_anggaran_pemetaan pm
                JOIN penerimaan p ON p.status = 'final'
                JOIN penerimaan_item pi ON pi.penerimaan_id = p.id
                JOIN sumber_dana sd ON sd.id = pi.sumber_dana_id
                JOIN muzakki m ON m.id = p.muzakki_id
                WHERE pm.aktif = true
                  AND pm.sumber_transaksi = 'penerimaan'
                  AND (
                      (pm.sumber_dana_id IS NOT NULL AND pi.sumber_dana_id = pm.sumber_dana_id)
                      OR (pm.sumber_dana_id IS NULL AND pm.jenis_dana_id IS NOT NULL AND sd.jenis_dana_id = pm.jenis_dana_id)
                      OR (pm.sumber_dana_id IS NULL AND pm.jenis_dana_id IS NULL)
                  )
                  AND (
                      pm.filter_via_upz IS NULL
                      OR (pm.filter_via_upz = true AND p.upz_id IS NOT NULL)
                      OR (pm.filter_via_upz = false AND p.upz_id IS NULL)
                  )
                  AND (pm.filter_jenis_muzakki IS NULL OR m.jenis = pm.filter_jenis_muzakki)
                GROUP BY EXTRACT(YEAR FROM p.tanggal)::int, EXTRACT(MONTH FROM p.tanggal)::int, pm.pos_anggaran_id
            ),
            penyaluran_nom AS (
                SELECT
                    EXTRACT(YEAR FROM py.tanggal)::int AS tahun,
                    EXTRACT(MONTH FROM py.tanggal)::int AS bulan,
                    pm.pos_anggaran_id,
                    COALESCE(SUM(pyi.jumlah), 0)::bigint AS nilai_otomatis
                FROM pos_anggaran_pemetaan pm
                JOIN penyaluran py ON py.status = 'dicairkan'
                JOIN penyaluran_item pyi ON pyi.penyaluran_id = py.id
                JOIN sumber_dana sd ON sd.id = pyi.sumber_dana_id
                WHERE pm.aktif = true
                  AND pm.sumber_transaksi = 'penyaluran'
                  AND (pm.program_id IS NULL OR py.program_id = pm.program_id)
                  AND (
                      (pm.sumber_dana_id IS NOT NULL AND pyi.sumber_dana_id = pm.sumber_dana_id)
                      OR (pm.sumber_dana_id IS NULL AND pm.jenis_dana_id IS NOT NULL AND sd.jenis_dana_id = pm.jenis_dana_id)
                      OR (pm.sumber_dana_id IS NULL AND pm.jenis_dana_id IS NULL)
                  )
                  AND (pm.asnaf_id IS NULL OR pyi.asnaf_id = pm.asnaf_id)
                GROUP BY EXTRACT(YEAR FROM py.tanggal)::int, EXTRACT(MONTH FROM py.tanggal)::int, pm.pos_anggaran_id
            ),
            penerimaan_org AS (
                SELECT
                    EXTRACT(YEAR FROM p.tanggal)::int AS tahun,
                    EXTRACT(MONTH FROM p.tanggal)::int AS bulan,
                    pm.pos_anggaran_id,
                    COUNT(DISTINCT p.muzakki_id)::bigint AS nilai_otomatis
                FROM pos_anggaran_pemetaan pm
                JOIN penerimaan p ON p.status = 'final'
                JOIN penerimaan_item pi ON pi.penerimaan_id = p.id
                JOIN sumber_dana sd ON sd.id = pi.sumber_dana_id
                JOIN muzakki m ON m.id = p.muzakki_id
                WHERE pm.aktif = true
                  AND pm.sumber_transaksi = 'penerimaan_orang'
                  AND (
                      (pm.sumber_dana_id IS NOT NULL AND pi.sumber_dana_id = pm.sumber_dana_id)
                      OR (pm.sumber_dana_id IS NULL AND pm.jenis_dana_id IS NOT NULL AND sd.jenis_dana_id = pm.jenis_dana_id)
                      OR (pm.sumber_dana_id IS NULL AND pm.jenis_dana_id IS NULL)
                  )
                  AND (
                      pm.filter_via_upz IS NULL
                      OR (pm.filter_via_upz = true AND p.upz_id IS NOT NULL)
                      OR (pm.filter_via_upz = false AND p.upz_id IS NULL)
                  )
                  AND (pm.filter_jenis_muzakki IS NULL OR m.jenis = pm.filter_jenis_muzakki)
                GROUP BY EXTRACT(YEAR FROM p.tanggal)::int, EXTRACT(MONTH FROM p.tanggal)::int, pm.pos_anggaran_id
            ),
            penyaluran_org AS (
                SELECT
                    EXTRACT(YEAR FROM py.tanggal)::int AS tahun,
                    EXTRACT(MONTH FROM py.tanggal)::int AS bulan,
                    pm.pos_anggaran_id,
                    COUNT(DISTINCT py.mustahik_id)::bigint AS nilai_otomatis
                FROM pos_anggaran_pemetaan pm
                JOIN penyaluran py ON py.status = 'dicairkan'
                JOIN penyaluran_item pyi ON pyi.penyaluran_id = py.id
                JOIN sumber_dana sd ON sd.id = pyi.sumber_dana_id
                WHERE pm.aktif = true
                  AND pm.sumber_transaksi = 'penyaluran_orang'
                  AND (pm.program_id IS NULL OR py.program_id = pm.program_id)
                  AND (
                      (pm.sumber_dana_id IS NOT NULL AND pyi.sumber_dana_id = pm.sumber_dana_id)
                      OR (pm.sumber_dana_id IS NULL AND pm.jenis_dana_id IS NOT NULL AND sd.jenis_dana_id = pm.jenis_dana_id)
                      OR (pm.sumber_dana_id IS NULL AND pm.jenis_dana_id IS NULL)
                  )
                  AND (pm.asnaf_id IS NULL OR pyi.asnaf_id = pm.asnaf_id)
                GROUP BY EXTRACT(YEAR FROM py.tanggal)::int, EXTRACT(MONTH FROM py.tanggal)::int, pm.pos_anggaran_id
            ),
            pengeluaran_nom AS (
                SELECT
                    EXTRACT(YEAR FROM pk.tanggal)::int AS tahun,
                    EXTRACT(MONTH FROM pk.tanggal)::int AS bulan,
                    pk.pos_anggaran_id,
                    COALESCE(SUM(pk.jumlah), 0)::bigint AS nilai_otomatis
                FROM pengeluaran_kas pk
                WHERE pk.status = 'final'
                  AND pk.pos_anggaran_id IS NOT NULL
                  AND pk.jenis <> 'mutasi_kas_bank'
                GROUP BY EXTRACT(YEAR FROM pk.tanggal)::int, EXTRACT(MONTH FROM pk.tanggal)::int, pk.pos_anggaran_id
            ),
            otomatis_mentah AS (
                SELECT * FROM penerimaan_nom
                UNION ALL
                SELECT * FROM penyaluran_nom
                UNION ALL
                SELECT * FROM penerimaan_org
                UNION ALL
                SELECT * FROM penyaluran_org
                UNION ALL
                SELECT * FROM pengeluaran_nom
            ),
            otomatis AS (
                SELECT
                    tahun,
                    bulan,
                    pos_anggaran_id,
                    COALESCE(SUM(nilai_otomatis), 0)::bigint AS nilai_otomatis
                FROM otomatis_mentah
                GROUP BY tahun, bulan, pos_anggaran_id
            ),
            manual AS (
                SELECT
                    tahun::int AS tahun,
                    bulan::int AS bulan,
                    pos_anggaran_id,
                    SUM(nilai)::bigint AS nilai_manual
                FROM realisasi_manual
                GROUP BY tahun, bulan, pos_anggaran_id
            )
            SELECT
                COALESCE(o.tahun, m.tahun) AS tahun,
                COALESCE(o.bulan, m.bulan) AS bulan,
                COALESCE(o.pos_anggaran_id, m.pos_anggaran_id) AS pos_anggaran_id,
                pm.bidang_id,
                COALESCE(pm.sumber_transaksi, CASE WHEN pg.pos_anggaran_id IS NOT NULL THEN 'pengeluaran_kas' ELSE 'manual' END)::varchar(32) AS sumber_transaksi,
                COALESCE(o.nilai_otomatis, 0)::bigint AS nilai_otomatis,
                COALESCE(m.nilai_manual, 0)::bigint AS nilai_manual,
                (COALESCE(o.nilai_otomatis, 0) + COALESCE(m.nilai_manual, 0))::bigint AS nilai_realisasi
            FROM otomatis o
            FULL OUTER JOIN manual m
                ON m.tahun = o.tahun
               AND m.bulan = o.bulan
               AND m.pos_anggaran_id = o.pos_anggaran_id
            LEFT JOIN pos_anggaran_pemetaan pm
                ON pm.pos_anggaran_id = COALESCE(o.pos_anggaran_id, m.pos_anggaran_id)
            LEFT JOIN pengeluaran_nom pg
                ON pg.tahun = COALESCE(o.tahun, m.tahun)
               AND pg.bulan = COALESCE(o.bulan, m.bulan)
               AND pg.pos_anggaran_id = COALESCE(o.pos_anggaran_id, m.pos_anggaran_id)
        SQL);
    }

    public function down(): void
    {
        DB::statement('DROP VIEW IF EXISTS v_bku_kas_keluar');
        DB::statement('DROP VIEW IF EXISTS v_bku_kas_masuk');

        DB::statement(<<<'SQL'
            CREATE OR REPLACE VIEW v_realisasi_rkat AS
            WITH penerimaan_nom AS (
                SELECT
                    EXTRACT(YEAR FROM p.tanggal)::int AS tahun,
                    EXTRACT(MONTH FROM p.tanggal)::int AS bulan,
                    pm.pos_anggaran_id,
                    COALESCE(SUM(pi.jumlah), 0)::bigint AS nilai_otomatis
                FROM pos_anggaran_pemetaan pm
                JOIN penerimaan p ON p.status = 'final'
                JOIN penerimaan_item pi ON pi.penerimaan_id = p.id
                JOIN sumber_dana sd ON sd.id = pi.sumber_dana_id
                JOIN muzakki m ON m.id = p.muzakki_id
                WHERE pm.aktif = true
                  AND pm.sumber_transaksi = 'penerimaan'
                  AND (
                      (pm.sumber_dana_id IS NOT NULL AND pi.sumber_dana_id = pm.sumber_dana_id)
                      OR (pm.sumber_dana_id IS NULL AND pm.jenis_dana_id IS NOT NULL AND sd.jenis_dana_id = pm.jenis_dana_id)
                      OR (pm.sumber_dana_id IS NULL AND pm.jenis_dana_id IS NULL)
                  )
                  AND (
                      pm.filter_via_upz IS NULL
                      OR (pm.filter_via_upz = true AND p.upz_id IS NOT NULL)
                      OR (pm.filter_via_upz = false AND p.upz_id IS NULL)
                  )
                  AND (pm.filter_jenis_muzakki IS NULL OR m.jenis = pm.filter_jenis_muzakki)
                GROUP BY EXTRACT(YEAR FROM p.tanggal)::int, EXTRACT(MONTH FROM p.tanggal)::int, pm.pos_anggaran_id
            ),
            penyaluran_nom AS (
                SELECT
                    EXTRACT(YEAR FROM py.tanggal)::int AS tahun,
                    EXTRACT(MONTH FROM py.tanggal)::int AS bulan,
                    pm.pos_anggaran_id,
                    COALESCE(SUM(pyi.jumlah), 0)::bigint AS nilai_otomatis
                FROM pos_anggaran_pemetaan pm
                JOIN penyaluran py ON py.status = 'dicairkan'
                JOIN penyaluran_item pyi ON pyi.penyaluran_id = py.id
                JOIN sumber_dana sd ON sd.id = pyi.sumber_dana_id
                WHERE pm.aktif = true
                  AND pm.sumber_transaksi = 'penyaluran'
                  AND (pm.program_id IS NULL OR py.program_id = pm.program_id)
                  AND (
                      (pm.sumber_dana_id IS NOT NULL AND pyi.sumber_dana_id = pm.sumber_dana_id)
                      OR (pm.sumber_dana_id IS NULL AND pm.jenis_dana_id IS NOT NULL AND sd.jenis_dana_id = pm.jenis_dana_id)
                      OR (pm.sumber_dana_id IS NULL AND pm.jenis_dana_id IS NULL)
                  )
                  AND (pm.asnaf_id IS NULL OR pyi.asnaf_id = pm.asnaf_id)
                GROUP BY EXTRACT(YEAR FROM py.tanggal)::int, EXTRACT(MONTH FROM py.tanggal)::int, pm.pos_anggaran_id
            ),
            penerimaan_org AS (
                SELECT
                    EXTRACT(YEAR FROM p.tanggal)::int AS tahun,
                    EXTRACT(MONTH FROM p.tanggal)::int AS bulan,
                    pm.pos_anggaran_id,
                    COUNT(DISTINCT p.muzakki_id)::bigint AS nilai_otomatis
                FROM pos_anggaran_pemetaan pm
                JOIN penerimaan p ON p.status = 'final'
                JOIN penerimaan_item pi ON pi.penerimaan_id = p.id
                JOIN sumber_dana sd ON sd.id = pi.sumber_dana_id
                JOIN muzakki m ON m.id = p.muzakki_id
                WHERE pm.aktif = true
                  AND pm.sumber_transaksi = 'penerimaan_orang'
                  AND (
                      (pm.sumber_dana_id IS NOT NULL AND pi.sumber_dana_id = pm.sumber_dana_id)
                      OR (pm.sumber_dana_id IS NULL AND pm.jenis_dana_id IS NOT NULL AND sd.jenis_dana_id = pm.jenis_dana_id)
                      OR (pm.sumber_dana_id IS NULL AND pm.jenis_dana_id IS NULL)
                  )
                  AND (
                      pm.filter_via_upz IS NULL
                      OR (pm.filter_via_upz = true AND p.upz_id IS NOT NULL)
                      OR (pm.filter_via_upz = false AND p.upz_id IS NULL)
                  )
                  AND (pm.filter_jenis_muzakki IS NULL OR m.jenis = pm.filter_jenis_muzakki)
                GROUP BY EXTRACT(YEAR FROM p.tanggal)::int, EXTRACT(MONTH FROM p.tanggal)::int, pm.pos_anggaran_id
            ),
            penyaluran_org AS (
                SELECT
                    EXTRACT(YEAR FROM py.tanggal)::int AS tahun,
                    EXTRACT(MONTH FROM py.tanggal)::int AS bulan,
                    pm.pos_anggaran_id,
                    COUNT(DISTINCT py.mustahik_id)::bigint AS nilai_otomatis
                FROM pos_anggaran_pemetaan pm
                JOIN penyaluran py ON py.status = 'dicairkan'
                JOIN penyaluran_item pyi ON pyi.penyaluran_id = py.id
                JOIN sumber_dana sd ON sd.id = pyi.sumber_dana_id
                WHERE pm.aktif = true
                  AND pm.sumber_transaksi = 'penyaluran_orang'
                  AND (pm.program_id IS NULL OR py.program_id = pm.program_id)
                  AND (
                      (pm.sumber_dana_id IS NOT NULL AND pyi.sumber_dana_id = pm.sumber_dana_id)
                      OR (pm.sumber_dana_id IS NULL AND pm.jenis_dana_id IS NOT NULL AND sd.jenis_dana_id = pm.jenis_dana_id)
                      OR (pm.sumber_dana_id IS NULL AND pm.jenis_dana_id IS NULL)
                  )
                  AND (pm.asnaf_id IS NULL OR pyi.asnaf_id = pm.asnaf_id)
                GROUP BY EXTRACT(YEAR FROM py.tanggal)::int, EXTRACT(MONTH FROM py.tanggal)::int, pm.pos_anggaran_id
            ),
            otomatis AS (
                SELECT * FROM penerimaan_nom
                UNION ALL
                SELECT * FROM penyaluran_nom
                UNION ALL
                SELECT * FROM penerimaan_org
                UNION ALL
                SELECT * FROM penyaluran_org
            ),
            manual AS (
                SELECT
                    tahun::int AS tahun,
                    bulan::int AS bulan,
                    pos_anggaran_id,
                    SUM(nilai)::bigint AS nilai_manual
                FROM realisasi_manual
                GROUP BY tahun, bulan, pos_anggaran_id
            )
            SELECT
                COALESCE(o.tahun, m.tahun) AS tahun,
                COALESCE(o.bulan, m.bulan) AS bulan,
                COALESCE(o.pos_anggaran_id, m.pos_anggaran_id) AS pos_anggaran_id,
                pm.bidang_id,
                COALESCE(pm.sumber_transaksi, 'manual')::varchar(32) AS sumber_transaksi,
                COALESCE(o.nilai_otomatis, 0)::bigint AS nilai_otomatis,
                COALESCE(m.nilai_manual, 0)::bigint AS nilai_manual,
                (COALESCE(o.nilai_otomatis, 0) + COALESCE(m.nilai_manual, 0))::bigint AS nilai_realisasi
            FROM otomatis o
            FULL OUTER JOIN manual m
                ON m.tahun = o.tahun
               AND m.bulan = o.bulan
               AND m.pos_anggaran_id = o.pos_anggaran_id
            LEFT JOIN pos_anggaran_pemetaan pm
                ON pm.pos_anggaran_id = COALESCE(o.pos_anggaran_id, m.pos_anggaran_id)
        SQL);

        Schema::dropIfExists('cash_opname_detail');
        Schema::dropIfExists('cash_opname');
        Schema::dropIfExists('pengeluaran_kas_cetak_log');
        Schema::dropIfExists('pengeluaran_kas');
    }
};
