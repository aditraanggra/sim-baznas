<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('permohonan', function (Blueprint $table) {
            $table->string('jenis_pemohon', 24)->default('perorangan')->after('mustahik_id')->index();
            $table->foreignId('sumber_dana_id')->nullable()->after('jenis_dana_id')->constrained('sumber_dana')->nullOnDelete();
            $table->foreignId('kegiatan_id')->nullable()->after('program_id')->constrained('kegiatan')->nullOnDelete();
            $table->string('perihal', 255)->nullable()->after('asnaf_id');
            $table->integer('jumlah_pm')->default(1)->after('perihal');
            $table->bigInteger('nominal_realisasi')->nullable()->after('nominal_disetujui');
            $table->date('tanggal_realisasi')->nullable()->after('nominal_realisasi')->index();
            $table->string('penerima_bantuan_tipe', 32)->nullable()->after('tanggal_realisasi');
            $table->string('penerima_bantuan_nama', 160)->nullable()->after('penerima_bantuan_tipe');
            $table->string('penerima_bantuan_hubungan', 100)->nullable()->after('penerima_bantuan_nama');
            $table->string('waka_tujuan_peran', 32)->nullable()->default('waka_2')->after('penerima_bantuan_hubungan');

            $table->bigInteger('nominal_diajukan')->nullable()->change();
        });

        Schema::table('permohonan_dokumen', function (Blueprint $table) {
            $table->string('kategori', 24)->default('berkas')->after('permohonan_id')->index();
            $table->unsignedBigInteger('jenis_dokumen_id')->nullable()->change();
        });

        Schema::create('permohonan_penerima_manfaat', function (Blueprint $table) {
            $table->id();
            $table->foreignId('permohonan_id')->constrained('permohonan')->cascadeOnDelete();
            $table->foreignId('mustahik_id')->constrained('mustahik')->restrictOnDelete();
            $table->string('nama', 160);
            $table->string('nik_masked', 32)->nullable();
            $table->text('alamat')->nullable();
            $table->foreignId('desa_id')->nullable()->constrained('desa')->nullOnDelete();
            $table->foreignId('kecamatan_id')->nullable()->constrained('kecamatan')->nullOnDelete();
            $table->integer('urutan')->default(1);
            $table->timestamps();

            $table->unique(['permohonan_id', 'mustahik_id']);
        });

        // Backfill permohonan_penerima_manfaat dari data mustahik_id yang sudah ada.
        DB::statement(<<<'SQL'
            INSERT INTO permohonan_penerima_manfaat (permohonan_id, mustahik_id, nama, nik_masked, alamat, desa_id, kecamatan_id, urutan, created_at, updated_at)
            SELECT p.id, m.id, m.nama, m.nik_masked, m.alamat, m.desa_id, m.kecamatan_id, 1, COALESCE(p.created_at, NOW()), COALESCE(p.updated_at, NOW())
            FROM permohonan p
            JOIN mustahik m ON m.id = p.mustahik_id
            WHERE p.mustahik_id IS NOT NULL
            ON CONFLICT (permohonan_id, mustahik_id) DO NOTHING
        SQL);

        // Petakan status lama ke alur 6 langkah baru.
        DB::table('permohonan')->whereIn('status_kode', ['disposisi_ketua', 'asesmen_kabag'])->update([
            'status_kode' => 'diajukan',
            'langkah_sekarang' => 2,
        ]);
        DB::table('permohonan')->where('status_kode', 'diajukan')->update([
            'langkah_sekarang' => 2,
        ]);
        DB::table('permohonan')->where('status_kode', 'ajuan_waka_2')->update([
            'status_kode' => 'disposisi_waka',
            'langkah_sekarang' => 3,
            'waka_tujuan_peran' => 'waka_2',
        ]);
        DB::table('permohonan')->where('status_kode', 'acc_ketua')->update([
            'langkah_sekarang' => 4,
        ]);
        DB::table('permohonan')->where('status_kode', 'minta_keuangan')->where('kesiapan_keuangan', 'siap')->update([
            'status_kode' => 'dana_tersedia',
            'langkah_sekarang' => 6,
        ]);
        DB::table('permohonan')->where('status_kode', 'minta_keuangan')->update([
            'status_kode' => 'proses_staf',
            'langkah_sekarang' => 5,
        ]);
        DB::table('permohonan')->where('status_kode', 'diterima_mustahik')->update([
            'status_kode' => 'dicairkan',
            'status_publik' => 'dicairkan',
            'langkah_sekarang' => 6,
        ]);
        DB::statement(<<<'SQL'
            UPDATE permohonan
            SET nominal_realisasi = COALESCE(nominal_realisasi, nominal_disetujui, nominal_diajukan),
                tanggal_realisasi = COALESCE(tanggal_realisasi, tanggal)
            WHERE status_kode = 'dicairkan'
        SQL);

        DB::statement(<<<'SQL'
            CREATE OR REPLACE VIEW v_saldo_sumber_dana AS
            WITH masuk AS (
                SELECT pi.sumber_dana_id, COALESCE(SUM(pi.jumlah), 0)::bigint AS total_masuk
                FROM penerimaan_item pi
                JOIN penerimaan p ON p.id = pi.penerimaan_id AND p.status = 'final'
                GROUP BY pi.sumber_dana_id
            ),
            penyesuaian AS (
                SELECT sumber_dana_id, COALESCE(SUM(nominal), 0)::bigint AS total_penyesuaian
                FROM saldo_dana_penyesuaian
                GROUP BY sumber_dana_id
            ),
            komitmen_permohonan AS (
                SELECT sumber_dana_id, COALESCE(SUM(COALESCE(nominal_disetujui, nominal_diajukan, 0)), 0)::bigint AS total_komitmen
                FROM permohonan
                WHERE status_kode IN ('proses_staf', 'dana_tersedia')
                  AND sumber_dana_id IS NOT NULL
                GROUP BY sumber_dana_id
            ),
            keluar_penyaluran AS (
                SELECT pyi.sumber_dana_id,
                       COALESCE(SUM(CASE WHEN py.status = 'dicairkan' THEN pyi.jumlah ELSE 0 END), 0)::bigint AS total_keluar,
                       COALESCE(SUM(CASE WHEN py.status = 'disetujui' AND py.permohonan_id IS NULL THEN pyi.jumlah ELSE 0 END), 0)::bigint AS total_komitmen_legacy
                FROM penyaluran_item pyi
                JOIN penyaluran py ON py.id = pyi.penyaluran_id AND py.status IN ('disetujui', 'dicairkan')
                GROUP BY pyi.sumber_dana_id
            )
            SELECT sd.id AS sumber_dana_id,
                   sd.kode,
                   sd.nama,
                   sd.jenis_dana_id,
                   jd.kode AS jenis_dana_kode,
                   jd.nama AS jenis_dana_nama,
                   jd.wajib_asnaf,
                   sd.dana_kelompok_id,
                   sd.terikat,
                   COALESCE(m.total_masuk, 0)::bigint AS total_masuk,
                   COALESCE(sp.persen_amil_bp, CASE WHEN jd.kode = 'ZAKAT' THEN 1250 ELSE 2000 END)::integer AS persen_amil_bp,
                   ROUND((COALESCE(m.total_masuk, 0)::numeric * COALESCE(sp.persen_amil_bp, CASE WHEN jd.kode = 'ZAKAT' THEN 1250 ELSE 2000 END)) / 10000)::bigint AS potongan_amil,
                   (COALESCE(m.total_masuk, 0) - ROUND((COALESCE(m.total_masuk, 0)::numeric * COALESCE(sp.persen_amil_bp, CASE WHEN jd.kode = 'ZAKAT' THEN 1250 ELSE 2000 END)) / 10000)::bigint)::bigint AS netto_penerimaan,
                   COALESCE(sp.saldo_awal, 0)::bigint AS saldo_awal,
                   COALESCE(pen.total_penyesuaian, 0)::bigint AS total_penyesuaian,
                   (COALESCE(kp.total_komitmen, 0) + COALESCE(kl.total_komitmen_legacy, 0))::bigint AS total_komitmen,
                   COALESCE(kl.total_keluar, 0)::bigint AS total_keluar,
                   (
                       (COALESCE(m.total_masuk, 0) - ROUND((COALESCE(m.total_masuk, 0)::numeric * COALESCE(sp.persen_amil_bp, CASE WHEN jd.kode = 'ZAKAT' THEN 1250 ELSE 2000 END)) / 10000)::bigint)
                       + COALESCE(sp.saldo_awal, 0)
                       + COALESCE(pen.total_penyesuaian, 0)
                       - (COALESCE(kp.total_komitmen, 0) + COALESCE(kl.total_komitmen_legacy, 0))
                       - COALESCE(kl.total_keluar, 0)
                   )::bigint AS saldo_tersedia
            FROM sumber_dana sd
            JOIN jenis_dana jd ON jd.id = sd.jenis_dana_id
            LEFT JOIN saldo_dana_pengaturan sp ON sp.sumber_dana_id = sd.id
            LEFT JOIN masuk m ON m.sumber_dana_id = sd.id
            LEFT JOIN penyesuaian pen ON pen.sumber_dana_id = sd.id
            LEFT JOIN komitmen_permohonan kp ON kp.sumber_dana_id = sd.id
            LEFT JOIN keluar_penyaluran kl ON kl.sumber_dana_id = sd.id
            WHERE sd.deleted_at IS NULL
        SQL);
    }

    public function down(): void
    {
        DB::statement('DROP VIEW IF EXISTS v_saldo_sumber_dana');

        Schema::dropIfExists('permohonan_penerima_manfaat');

        Schema::table('permohonan_dokumen', function (Blueprint $table) {
            $table->dropColumn('kategori');
        });

        Schema::table('permohonan', function (Blueprint $table) {
            $table->dropConstrainedForeignId('sumber_dana_id');
            $table->dropConstrainedForeignId('kegiatan_id');
            $table->dropColumn([
                'jenis_pemohon',
                'perihal',
                'jumlah_pm',
                'nominal_realisasi',
                'tanggal_realisasi',
                'penerima_bantuan_tipe',
                'penerima_bantuan_nama',
                'penerima_bantuan_hubungan',
                'waka_tujuan_peran',
            ]);
        });
    }
};
