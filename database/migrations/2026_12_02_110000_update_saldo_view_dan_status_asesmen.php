<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::statement('DROP VIEW IF EXISTS v_saldo_sumber_dana');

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
            keluar_penyaluran AS (
                SELECT pyi.sumber_dana_id,
                       COALESCE(SUM(CASE WHEN py.status = 'dicairkan' THEN pyi.jumlah ELSE 0 END), 0)::bigint AS total_keluar
                FROM penyaluran_item pyi
                JOIN penyaluran py ON py.id = pyi.penyaluran_id AND py.status = 'dicairkan'
                GROUP BY pyi.sumber_dana_id
            ),
            basis AS (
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
                       COALESCE(sp.saldo_awal, 0)::bigint AS saldo_awal,
                       COALESCE(pen.total_penyesuaian, 0)::bigint AS total_penyesuaian,
                       COALESCE(kl.total_keluar, 0)::bigint AS total_keluar
                FROM sumber_dana sd
                JOIN jenis_dana jd ON jd.id = sd.jenis_dana_id
                LEFT JOIN saldo_dana_pengaturan sp ON sp.sumber_dana_id = sd.id
                LEFT JOIN masuk m ON m.sumber_dana_id = sd.id
                LEFT JOIN penyesuaian pen ON pen.sumber_dana_id = sd.id
                LEFT JOIN keluar_penyaluran kl ON kl.sumber_dana_id = sd.id
                WHERE sd.deleted_at IS NULL
                  AND sd.kode NOT IN ('KRB', 'KA', 'KFT')
            )
            SELECT sumber_dana_id,
                   kode,
                   nama,
                   jenis_dana_id,
                   jenis_dana_kode,
                   jenis_dana_nama,
                   wajib_asnaf,
                   dana_kelompok_id,
                   terikat,
                   total_masuk,
                   persen_amil_bp,
                   potongan_amil,
                   (total_masuk - potongan_amil)::bigint AS netto_penerimaan,
                   saldo_awal,
                   total_penyesuaian,
                   0::bigint AS total_komitmen,
                   ((total_masuk - potongan_amil) + saldo_awal + total_penyesuaian)::bigint AS dana_siap_salur,
                   total_keluar,
                   ((total_masuk - potongan_amil) + saldo_awal + total_penyesuaian - total_keluar)::bigint AS sisa_saldo,
                   ((total_masuk - potongan_amil) + saldo_awal + total_penyesuaian - total_keluar)::bigint AS saldo_tersedia
            FROM basis
        SQL);
    }

    public function down(): void
    {
        DB::statement('DROP VIEW IF EXISTS v_saldo_sumber_dana');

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
};
