<?php

namespace Database\Seeders;

use App\Models\Coa;
use App\Models\DanaKelompok;
use App\Models\TemplateJurnal;
use App\Models\TemplateJurnalBaris;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class TemplateJurnalSeeder extends Seeder
{
    public function run(): void
    {
        if (Coa::count() === 0) {
            $this->call(CoaPsak109Seeder::class);
        }

        DB::transaction(function (): void {
            $coaMap = Coa::query()->pluck('id', 'kode')->all();
            $kelompokAmilId = DanaKelompok::where('kode', 'AMIL')->value('id');

            $templates = [
                [
                    'kode' => 'TMPL-PENERIMAAN-ZIS',
                    'nama' => 'Penerimaan Dana ZIS / DSKL / CSR / Nonhalal',
                    'jenis_transaksi' => 'penerimaan',
                    'dana_kelompok_id' => null,
                    'keterangan' => 'Debit Kas/Bank sesuai rekening atau kas tunai, Kredit akun penerimaan sumber dana.',
                    'baris' => [
                        ['urutan' => 1, 'posisi' => 'debit', 'coa' => '1101.01', 'sumber_akun' => 'rekening_kas', 'keterangan_baris' => 'Penerimaan kas/bank sebesar nominal bruto'],
                        ['urutan' => 2, 'posisi' => 'kredit', 'coa' => '4101.02', 'sumber_akun' => 'sumber_dana_terima', 'keterangan_baris' => 'Akun penerimaan sesuai sumber dana'],
                    ],
                ],
                [
                    'kode' => 'TMPL-HAK-AMIL',
                    'nama' => 'Pengakuan Otomatis Bagian Amil',
                    'jenis_transaksi' => 'hak_amil',
                    'dana_kelompok_id' => $kelompokAmilId,
                    'keterangan' => 'Memindahkan hak amil dari dana ZIS/DSKL/CSR ke Dana Amil sesuai rasio SaldoDanaPengaturan (Nonhalal = 0%).',
                    'baris' => [
                        ['urutan' => 1, 'posisi' => 'debit', 'coa' => '5101.99', 'sumber_akun' => 'sumber_dana_amil', 'keterangan_baris' => 'Bagian amil dari dana asal'],
                        ['urutan' => 2, 'posisi' => 'kredit', 'coa' => '4501.01', 'sumber_akun' => 'penerimaan_amil', 'keterangan_baris' => 'Penerimaan bagian amil pada Dana Amil'],
                    ],
                ],
                [
                    'kode' => 'TMPL-PENYALURAN',
                    'nama' => 'Penyaluran Dana ke Penerima Manfaat',
                    'jenis_transaksi' => 'penyaluran',
                    'dana_kelompok_id' => null,
                    'keterangan' => 'Debit akun penyaluran per Asnaf (Zakat) atau program sumber dana, Kredit Kas/Bank.',
                    'baris' => [
                        ['urutan' => 1, 'posisi' => 'debit', 'coa' => '5101.01', 'sumber_akun' => 'asnaf_atau_salur', 'keterangan_baris' => 'Penyaluran asnaf/program'],
                        ['urutan' => 2, 'posisi' => 'kredit', 'coa' => '1101.02', 'sumber_akun' => 'rekening_kas', 'keterangan_baris' => 'Kas/bank keluar'],
                    ],
                ],
                [
                    'kode' => 'TMPL-BELANJA-OPERASIONAL',
                    'nama' => 'Pengeluaran Operasional Amil',
                    'jenis_transaksi' => 'pengeluaran_operasional',
                    'dana_kelompok_id' => $kelompokAmilId,
                    'keterangan' => 'Debit akun beban operasional amil, Kredit kas/bank operasional.',
                    'baris' => [
                        ['urutan' => 1, 'posisi' => 'debit', 'coa' => '5501.02', 'sumber_akun' => 'coa_lawan', 'keterangan_baris' => 'Beban operasional amil'],
                        ['urutan' => 2, 'posisi' => 'kredit', 'coa' => '1101.01', 'sumber_akun' => 'coa_kas', 'keterangan_baris' => 'Kas/bank keluar'],
                    ],
                ],
                [
                    'kode' => 'TMPL-BELANJA-ASET',
                    'nama' => 'Perolehan / Belanja Aset Tetap dan Kelolaan',
                    'jenis_transaksi' => 'pengeluaran_aset',
                    'dana_kelompok_id' => $kelompokAmilId,
                    'keterangan' => 'Debit akun aset tetap/kelolaan, Kredit kas/bank.',
                    'baris' => [
                        ['urutan' => 1, 'posisi' => 'debit', 'coa' => '1201.01', 'sumber_akun' => 'coa_lawan', 'keterangan_baris' => 'Penambahan aset tetap'],
                        ['urutan' => 2, 'posisi' => 'kredit', 'coa' => '1101.05', 'sumber_akun' => 'coa_kas', 'keterangan_baris' => 'Kas/bank keluar'],
                    ],
                ],
                [
                    'kode' => 'TMPL-MUTASI-KAS-BANK',
                    'nama' => 'Mutasi Antar Kas dan Rekening Bank',
                    'jenis_transaksi' => 'mutasi_kas_bank',
                    'dana_kelompok_id' => null,
                    'keterangan' => 'Debit kas/bank tujuan, Kredit kas/bank sumber.',
                    'baris' => [
                        ['urutan' => 1, 'posisi' => 'debit', 'coa' => '1101.05', 'sumber_akun' => 'coa_lawan', 'keterangan_baris' => 'Kas/bank tujuan'],
                        ['urutan' => 2, 'posisi' => 'kredit', 'coa' => '1101.01', 'sumber_akun' => 'coa_kas', 'keterangan_baris' => 'Kas/bank sumber'],
                    ],
                ],
                [
                    'kode' => 'TMPL-PENYUSUTAN-ASET',
                    'nama' => 'Penyusutan Bulanan Aset Tetap',
                    'jenis_transaksi' => 'penyusutan',
                    'dana_kelompok_id' => $kelompokAmilId,
                    'keterangan' => 'Debit beban penyusutan aset amil, Kredit akumulasi penyusutan kategori aset terkait.',
                    'baris' => [
                        ['urutan' => 1, 'posisi' => 'debit', 'coa' => '5501.06', 'sumber_akun' => 'kategori_beban_susut', 'keterangan_baris' => 'Beban penyusutan periode berjalan'],
                        ['urutan' => 2, 'posisi' => 'kredit', 'coa' => '1202.01', 'sumber_akun' => 'kategori_akum_susut', 'keterangan_baris' => 'Akumulasi penyusutan aset'],
                    ],
                ],
                [
                    'kode' => 'TMPL-SELISIH-OPNAME',
                    'nama' => 'Penyesuaian Selisih Cash Opname',
                    'jenis_transaksi' => 'selisih_opname',
                    'dana_kelompok_id' => $kelompokAmilId,
                    'keterangan' => 'Selisih lebih masuk ke 4501.09, selisih kurang dibebankan ke 5501.09.',
                    'baris' => [
                        ['urutan' => 1, 'posisi' => 'debit', 'coa' => '5501.09', 'sumber_akun' => 'opname_selisih_debit', 'keterangan_baris' => 'Kas tunai (jika lebih) atau selisih kurang'],
                        ['urutan' => 2, 'posisi' => 'kredit', 'coa' => '4501.09', 'sumber_akun' => 'opname_selisih_kredit', 'keterangan_baris' => 'Selisih lebih atau kas tunai (jika kurang)'],
                    ],
                ],
            ];

            foreach ($templates as $tpl) {
                $record = TemplateJurnal::updateOrCreate(
                    ['kode' => $tpl['kode']],
                    [
                        'nama' => $tpl['nama'],
                        'jenis_transaksi' => $tpl['jenis_transaksi'],
                        'dana_kelompok_id' => $tpl['dana_kelompok_id'],
                        'keterangan' => $tpl['keterangan'],
                        'aktif' => true,
                    ],
                );

                $record->baris()->delete();
                foreach ($tpl['baris'] as $b) {
                    TemplateJurnalBaris::create([
                        'template_jurnal_id' => $record->id,
                        'urutan' => $b['urutan'],
                        'posisi' => $b['posisi'],
                        'coa_id' => $coaMap[$b['coa']] ?? null,
                        'sumber_akun' => $b['sumber_akun'],
                        'keterangan_baris' => $b['keterangan_baris'],
                    ]);
                }
            }
        });
    }
}
