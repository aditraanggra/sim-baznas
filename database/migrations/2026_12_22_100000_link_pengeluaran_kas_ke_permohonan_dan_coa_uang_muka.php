<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pengeluaran_kas', function (Blueprint $table): void {
            $table->foreignId('permohonan_id')
                ->nullable()
                ->after('aset_id')
                ->constrained('permohonan')
                ->nullOnDelete();
        });

        DB::statement(<<<'SQL'
            CREATE UNIQUE INDEX pengeluaran_kas_permohonan_aktif_unique
            ON pengeluaran_kas (permohonan_id)
            WHERE permohonan_id IS NOT NULL AND status <> 'batal'
        SQL);

        $parent1102 = DB::table('coa')->where('kode', '1102')->first();
        if ($parent1102) {
            $sudahAda = DB::table('coa')->where('kode', '1102.03')->first();
            $payloadCoa = [
                'nama' => 'Uang Muka Penyaluran Dana ZIS',
                'parent_id' => $parent1102->id,
                'level' => 3,
                'tipe' => 'aset',
                'sub_tipe' => 'piutang',
                'posisi_normal' => 'debit',
                'dana_kelompok_id' => null,
                'kelompok_psak' => 'umum',
                'kategori_arus_kas' => 'operasi',
                'bisa_diposting' => true,
                'is_sistem' => true,
                'urutan' => 113,
                'aktif' => true,
                'deleted_at' => null,
                'updated_at' => now(),
            ];

            if ($sudahAda) {
                DB::table('coa')->where('id', $sudahAda->id)->update($payloadCoa);
            } else {
                DB::table('coa')->insert([
                    ...$payloadCoa,
                    'kode' => '1102.03',
                    'created_at' => now(),
                ]);
            }
        }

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
              AND NOT EXISTS (
                  SELECT 1
                  FROM pengeluaran_kas pk_ref
                  WHERE pk_ref.permohonan_id = py.permohonan_id
                    AND pk_ref.jenis = 'penyaluran_bantuan'
                    AND pk_ref.status = 'final'
              )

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
    }

    public function down(): void
    {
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

        DB::statement('DROP INDEX IF EXISTS pengeluaran_kas_permohonan_aktif_unique');

        Schema::table('pengeluaran_kas', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('permohonan_id');
        });

        $coa110203 = DB::table('coa')->where('kode', '1102.03')->first();
        if ($coa110203) {
            $dipakaiJurnal = DB::table('jurnal_detail')->where('coa_id', $coa110203->id)->exists();
            $dipakaiPengeluaran = DB::table('pengeluaran_kas')
                ->where('coa_kas_id', $coa110203->id)
                ->orWhere('coa_lawan_id', $coa110203->id)
                ->exists();

            if (! $dipakaiJurnal && ! $dipakaiPengeluaran) {
                DB::table('coa')->where('id', $coa110203->id)->delete();
            }
        }
    }
};
