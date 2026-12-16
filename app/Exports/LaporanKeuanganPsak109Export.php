<?php

namespace App\Exports;

use App\Exports\Sheets\LaporanPsakSheet;
use App\Models\LaporanKeuangan;
use Maatwebsite\Excel\Concerns\Export;
use Maatwebsite\Excel\Concerns\Exportable;
use Maatwebsite\Excel\Concerns\WithMultipleSheets;

class LaporanKeuanganPsak109Export implements Export, WithMultipleSheets
{
    use Exportable;

    /**
     * @param  array<string, mixed>  $data
     */
    public function __construct(
        private readonly LaporanKeuangan $laporan,
        private readonly array $data,
    ) {}

    /**
     * @return list<LaporanPsakSheet>
     */
    public function sheets(): array
    {
        return [
            $this->sheetPosisiKeuangan(),
            $this->sheetPerubahanDana(),
            $this->sheetAsetKelolaan(),
            $this->sheetArusKas(),
            $this->sheetCalk(),
        ];
    }

    private function sheetPosisiKeuangan(): LaporanPsakSheet
    {
        $pk = $this->data['posisi_keuangan'];
        $rows = [
            ["LAPORAN POSISI KEUANGAN (NERACA) - {$this->laporan->judul}", '', '', ''],
            ["Nomor: {$this->laporan->nomor} | Periode: {$this->laporan->periode_label} | Status: ".strtoupper($this->laporan->status_audit), '', '', ''],
            ['Kode COA', 'Uraian Pos', 'Periode Berjalan (Rp)', "Pembanding {$this->data['meta']['tahun_pembanding']} (Rp)"],
            ['', 'ASET LANCAR', '', ''],
        ];

        foreach ($pk['aset_lancar']['kas_setara_kas'] as $b) {
            $rows[] = [$b['kode'], $b['nama'], (int) $b['berjalan'], (int) $b['pembanding']];
        }
        foreach ($pk['aset_lancar']['piutang_dan_uang_muka'] as $b) {
            $rows[] = [$b['kode'], $b['nama'], (int) $b['berjalan'], (int) $b['pembanding']];
        }
        $rows[] = ['', 'Jumlah Aset Lancar', (int) $pk['aset_lancar']['total'], (int) $pk['aset_lancar']['total_pembanding']];
        $rows[] = ['', 'ASET TIDAK LANCAR / ASET KELOLAAN', '', ''];
        foreach ($pk['aset_tidak_lancar']['aset_tetap_bruto'] as $b) {
            $rows[] = [$b['kode'], $b['nama'], (int) $b['berjalan'], (int) $b['pembanding']];
        }
        foreach ($pk['aset_tidak_lancar']['akumulasi_penyusutan'] as $b) {
            $rows[] = [$b['kode'], "({$b['nama']})", -(int) $b['berjalan'], -(int) $b['pembanding']];
        }
        $rows[] = ['', 'Nilai Buku Aset Tetap Neto', (int) $pk['aset_tidak_lancar']['total_neto'], (int) $pk['aset_tidak_lancar']['total_neto_pembanding']];
        $rows[] = ['', 'TOTAL ASET', (int) $pk['total_aset'], (int) $pk['total_aset_pembanding']];
        $rows[] = ['', 'LIABILITAS', '', ''];
        foreach ($pk['liabilitas']['baris'] as $b) {
            $rows[] = [$b['kode'], $b['nama'], (int) $b['berjalan'], (int) $b['pembanding']];
        }
        $rows[] = ['', 'Jumlah Liabilitas', (int) $pk['liabilitas']['total'], (int) $pk['liabilitas']['total_pembanding']];
        $rows[] = ['', 'SALDO DANA', '', ''];
        foreach ($pk['saldo_dana']['baris'] as $b) {
            $rows[] = [$b['kode'], $b['nama'], (int) $b['berjalan'], (int) $b['pembanding']];
        }
        $rows[] = ['', 'TOTAL LIABILITAS DAN SALDO DANA', (int) $pk['total_liabilitas_dan_saldo_dana'], (int) $pk['total_liabilitas_dan_saldo_dana_pembanding']];

        return new LaporanPsakSheet('Posisi Keuangan', $rows);
    }

    private function sheetPerubahanDana(): LaporanPsakSheet
    {
        $pd = $this->data['perubahan_dana'];
        $kolom = $pd['kolom'];
        $header = ['Komponen Perubahan Dana'];
        foreach ($kolom as $kol) {
            $header[] = $kol['nama'];
        }
        $header[] = 'Total (Rp)';

        $baris = [
            ["LAPORAN PERUBAHAN DANA - {$this->laporan->judul}"],
            ["Periode: {$this->laporan->periode_label} | Mode: {$this->laporan->mode_kelompok}"],
            $header,
        ];

        $posMap = [
            'Saldo Awal Dana' => 'saldo_awal',
            'Penerimaan Dana' => 'penerimaan',
            'Bagian Amil Masuk' => 'bagian_amil_masuk',
            'Bagian Amil Dipindahkan' => 'bagian_amil_keluar',
            'Penyaluran dan Beban' => 'penyaluran_beban',
            'Surplus / (Defisit) Periode' => 'surplus_defisit',
            'Saldo Akhir Dana' => 'saldo_akhir',
        ];

        foreach ($posMap as $label => $key) {
            $row = [$label];
            foreach ($kolom as $kol) {
                $row[] = (int) $kol[$key];
            }
            $row[] = (int) $pd['total'][$key];
            $baris[] = $row;
        }

        return new LaporanPsakSheet('Perubahan Dana', $baris, [
            'A' => 30,
            'B' => 20,
            'C' => 20,
            'D' => 20,
            'E' => 20,
            'F' => 20,
            'G' => 20,
            'H' => 22,
        ]);
    }

    private function sheetAsetKelolaan(): LaporanPsakSheet
    {
        $rows = [
            ["LAPORAN PERUBAHAN ASET KELOLAAN - {$this->laporan->judul}"],
            ["Periode: {$this->laporan->periode_label}"],
            ['Kode', 'Nama Akun Aset', 'Perolehan Awal', 'Penambahan', 'Pengurangan', 'Akumulasi Awal', 'Susut Periode', 'Nilai Buku Akhir'],
        ];

        foreach ($this->data['aset_kelolaan']['baris'] as $b) {
            $rows[] = [
                $b['kode'],
                $b['nama'],
                (int) $b['perolehan_awal'],
                (int) $b['penambahan'],
                (int) $b['pengurangan'],
                (int) $b['akumulasi_awal'],
                (int) $b['penyusutan_periode'],
                (int) $b['nilai_buku_akhir'],
            ];
        }

        $t = $this->data['aset_kelolaan']['total'];
        $rows[] = [
            '',
            'TOTAL ASET KELOLAAN',
            (int) $t['perolehan_awal'],
            (int) $t['penambahan'],
            (int) $t['pengurangan'],
            (int) $t['akumulasi_awal'],
            (int) $t['penyusutan_periode'],
            (int) $t['nilai_buku_akhir'],
        ];

        return new LaporanPsakSheet('Aset Kelolaan', $rows, [
            'A' => 12,
            'B' => 34,
            'C' => 18,
            'D' => 18,
            'E' => 18,
            'F' => 18,
            'G' => 18,
            'H' => 20,
        ]);
    }

    private function sheetArusKas(): LaporanPsakSheet
    {
        $ak = $this->data['arus_kas'];
        $rows = [
            ["LAPORAN ARUS KAS (METODE LANGSUNG) - {$this->laporan->judul}"],
            ["Periode: {$this->laporan->periode_label}"],
            ['Kode COA', 'Uraian Arus Kas', 'Jumlah (Rp)'],
            ['', 'Kas dan Setara Kas Awal Periode', (int) $ak['kas_awal']],
            ['', 'AKTIVITAS OPERASI', ''],
        ];

        foreach ($ak['aktivitas_operasi']['baris'] as $b) {
            $rows[] = [$b['kode'], $b['nama'], (int) $b['jumlah']];
        }
        $rows[] = ['', 'Arus Kas Bersih Aktivitas Operasi', (int) $ak['aktivitas_operasi']['total']];
        $rows[] = ['', 'AKTIVITAS INVESTASI', ''];
        foreach ($ak['aktivitas_investasi']['baris'] as $b) {
            $rows[] = [$b['kode'], $b['nama'], (int) $b['jumlah']];
        }
        $rows[] = ['', 'Arus Kas Bersih Aktivitas Investasi', (int) $ak['aktivitas_investasi']['total']];
        $rows[] = ['', 'AKTIVITAS PENDANAAN', ''];
        foreach ($ak['aktivitas_pendanaan']['baris'] as $b) {
            $rows[] = [$b['kode'], $b['nama'], (int) $b['jumlah']];
        }
        $rows[] = ['', 'Arus Kas Bersih Aktivitas Pendanaan', (int) $ak['aktivitas_pendanaan']['total']];
        $rows[] = ['', 'Kenaikan / (Penurunan) Kas Bersih', (int) $ak['kenaikan_penurunan_kas']];
        $rows[] = ['', 'KAS DAN SETARA KAS AKHIR PERIODE', (int) $ak['kas_akhir']];

        return new LaporanPsakSheet('Arus Kas', $rows, ['A' => 14, 'B' => 48, 'C' => 24]);
    }

    private function sheetCalk(): LaporanPsakSheet
    {
        $calk = $this->data['calk'];
        $rows = [
            ["CATATAN ATAS LAPORAN KEUANGAN (CaLK) - {$this->laporan->judul}"],
            ["Periode: {$this->laporan->periode_label}"],
            ['Bagian / Kode', 'Uraian / Nama Akun', 'Periode Berjalan', 'Pembanding'],
        ];

        $labelNarasi = [
            'gambaran_umum' => 'Gambaran Umum Lembaga',
            'dasar_penyusunan' => 'Dasar Penyusunan',
            'kebijakan_akuntansi' => 'Kebijakan Akuntansi',
            'pengungkapan_nonhalal' => 'Pengungkapan Dana Nonhalal',
            'catatan_tambahan' => 'Catatan Tambahan',
        ];
        foreach ($labelNarasi as $key => $label) {
            $rows[] = [$label, $calk['narasi'][$key] ?? '-', '', ''];
        }

        $rows[] = ['', 'RINCIAN SALDO PER AKUN', '', ''];
        foreach ($calk['rincian_akun'] as $akun) {
            $rows[] = [
                $akun['kode'],
                $akun['nama'],
                (int) $akun['berjalan'],
                (int) $akun['pembanding'],
            ];
        }

        return new LaporanPsakSheet('CaLK', $rows, ['A' => 24, 'B' => 54, 'C' => 20, 'D' => 20]);
    }
}
