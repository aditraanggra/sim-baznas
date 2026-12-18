<?php

use App\Actions\Keuangan\BatalkanRekeningTransaksi;
use App\Actions\Keuangan\FinalkanRekeningTransaksi;
use App\Actions\Keuangan\SimpanRekeningKeluarBatch;
use App\Actions\Keuangan\SimpanRekeningMasuk;
use App\Actions\Keuangan\SimpanSaldoAwalRekening;
use App\Actions\Pengumpulan\AjukanPembatalanPenerimaan;
use App\Actions\Pengumpulan\BatalkanBeritaAcaraPenerimaan;
use App\Actions\Pengumpulan\BuatBeritaAcaraPenerimaan;
use App\Actions\Pengumpulan\FinalkanBeritaAcaraPenerimaan;
use App\Actions\Pengumpulan\FinalkanPenerimaan;
use App\Actions\Pengumpulan\SetujuiPembatalanPenerimaan;
use App\Actions\Pengumpulan\SimpanMuzakki;
use App\Models\AuditLog;
use App\Models\BeritaAcaraPenerimaan;
use App\Models\Jurnal;
use App\Models\MetodeBayar;
use App\Models\Notifikasi;
use App\Models\PeriodeAkuntansi;
use App\Models\RekeningBank;
use App\Models\RekeningTransaksi;
use App\Models\SumberDana;
use App\Models\User;
use App\Services\Keuangan\RekapRekeningService;
use Database\Seeders\BidangSeeder;
use Database\Seeders\MasterDanaSeeder;
use Database\Seeders\MasterOperasionalSeeder;
use Database\Seeders\PeranSeeder;
use Database\Seeders\WilayahSeeder;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

beforeEach(function () {
    $this->seed([
        PeranSeeder::class,
        BidangSeeder::class,
        WilayahSeeder::class,
        MasterDanaSeeder::class,
        MasterOperasionalSeeder::class,
    ]);
});

function buatBaFinalContoh(User $petugas, string $tanggal, int $nominalTunai, int $nominalTransfer = 0): BeritaAcaraPenerimaan
{
    test()->actingAs($petugas);

    $muzakki = app(SimpanMuzakki::class)->jalankan([
        'jenis' => 'perorangan',
        'nama' => 'Muzakki Uji '.uniqid(),
    ]);

    $tunai = MetodeBayar::where('kode', 'TUNAI')->firstOrFail();
    $transfer = MetodeBayar::where('kode', 'TRANSFER')->firstOrFail();
    $zf = SumberDana::where('kode', 'ZF')->firstOrFail();
    $iftt = SumberDana::where('kode', 'IFTT')->firstOrFail();
    $rekening = RekeningBank::orderBy('id')->firstOrFail();

    if ($nominalTunai > 0) {
        app(FinalkanPenerimaan::class)->jalankan([
            'tanggal' => $tanggal,
            'muzakki_id' => $muzakki->id,
            'metode_bayar_id' => $tunai->id,
            'items' => [['sumber_dana_id' => $zf->id, 'jumlah' => $nominalTunai]],
        ]);
    }

    if ($nominalTransfer > 0) {
        app(FinalkanPenerimaan::class)->jalankan([
            'tanggal' => $tanggal,
            'muzakki_id' => $muzakki->id,
            'metode_bayar_id' => $transfer->id,
            'rekening_id' => $rekening->id,
            'items' => [['sumber_dana_id' => $iftt->id, 'jumlah' => $nominalTransfer]],
        ]);
    }

    $baDraft = app(BuatBeritaAcaraPenerimaan::class)->jalankan(['tanggal' => $tanggal]);

    return app(FinalkanBeritaAcaraPenerimaan::class)->jalankan(['id' => $baDraft->id]);
}

it('RKB-BR-01: Rekening Masuk menerima multi-BA sekaligus, menolak BA draf, dan mendukung pemecahan 1 BA ke beberapa bank', function () {
    $stafPengumpulan = User::factory()->create()->assignRole(['pelayanan_muzakki', 'amil']);
    $keuangan = User::factory()->create()->assignRole(['keuangan', 'amil']);

    $ba1 = buatBaFinalContoh($stafPengumpulan, '2026-12-01', 2_000_000, 1_000_000); // 3.000.000
    $ba2 = buatBaFinalContoh($stafPengumpulan, '2026-12-02', 1_500_000, 0);         // 1.500.000

    // Buat BA ke-3 yang masih draf -> harus ditolak jika disetor
    $this->actingAs($stafPengumpulan);
    $muzakki = app(SimpanMuzakki::class)->jalankan(['jenis' => 'perorangan', 'nama' => 'Ahmad']);
    $tunai = MetodeBayar::where('kode', 'TUNAI')->firstOrFail();
    $zf = SumberDana::where('kode', 'ZF')->firstOrFail();
    app(FinalkanPenerimaan::class)->jalankan([
        'tanggal' => '2026-12-03',
        'muzakki_id' => $muzakki->id,
        'metode_bayar_id' => $tunai->id,
        'items' => [['sumber_dana_id' => $zf->id, 'jumlah' => 500_000]],
    ]);
    $ba3Draft = app(BuatBeritaAcaraPenerimaan::class)->jalankan(['tanggal' => '2026-12-03']);

    $daftarBank = RekeningBank::orderBy('id')->get();
    $bank1 = $daftarBank[0];
    $bank2 = $daftarBank[1];

    $this->actingAs($keuangan);

    expect(fn () => app(SimpanRekeningMasuk::class)->jalankan([
        'tanggal' => '2026-12-04',
        'rekening_bank_id' => $bank1->id,
        'sumber_masuk' => 'berita_acara',
        'alokasi_ba' => [['berita_acara_penerimaan_id' => $ba3Draft->id, 'nominal_alokasi' => 500_000]],
    ]))->toThrow(ValidationException::class);

    // Setor gabungan BA1 (parsial 2.000.000) + BA2 (penuh 1.500.000) ke Bank 1
    $trxBank1 = app(SimpanRekeningMasuk::class)->jalankan([
        'tanggal' => '2026-12-04',
        'rekening_bank_id' => $bank1->id,
        'sumber_masuk' => 'berita_acara',
        'alokasi_ba' => [
            ['berita_acara_penerimaan_id' => $ba1->id, 'nominal_alokasi' => 2_000_000],
            ['berita_acara_penerimaan_id' => $ba2->id, 'nominal_alokasi' => 1_500_000],
        ],
        'langsung_final' => true,
    ]);

    expect($trxBank1->status)->toBe(RekeningTransaksi::STATUS_FINAL)
        ->and($trxBank1->nomor)->toStartWith('RKM/')
        ->and($trxBank1->nominal)->toBe(3_500_000);

    // Sisa BA1 (1.000.000) disetor ke Bank 2
    $trxBank2 = app(SimpanRekeningMasuk::class)->jalankan([
        'tanggal' => '2026-12-04',
        'rekening_bank_id' => $bank2->id,
        'sumber_masuk' => 'berita_acara',
        'alokasi_ba' => [
            ['berita_acara_penerimaan_id' => $ba1->id, 'nominal_alokasi' => 1_000_000],
        ],
        'langsung_final' => true,
    ]);

    expect($trxBank2->nominal)->toBe(1_000_000)
        ->and(app(RekapRekeningService::class)->daftarBaTersediaUntukSetor())->toBeEmpty()
        ->and(Jurnal::count())->toBe(0); // Tidak menerbitkan jurnal PSAK ganda
});

it('RKB-BR-02: menolak setor melebihi sisa nominal BA dan mengembalikan sisa BA saat transaksi dibatalkan', function () {
    $stafPengumpulan = User::factory()->create()->assignRole(['pelayanan_muzakki', 'amil']);
    $keuangan = User::factory()->create()->assignRole(['keuangan', 'amil']);
    $kabagPkp = User::factory()->create()->assignRole(['kabag_pkp', 'amil']);

    $ba = buatBaFinalContoh($stafPengumpulan, '2026-12-05', 1_200_000);
    $bank = RekeningBank::orderBy('id')->firstOrFail();

    $this->actingAs($keuangan);
    $trx = app(SimpanRekeningMasuk::class)->jalankan([
        'tanggal' => '2026-12-05',
        'rekening_bank_id' => $bank->id,
        'sumber_masuk' => 'berita_acara',
        'alokasi_ba' => [['berita_acara_penerimaan_id' => $ba->id, 'nominal_alokasi' => 800_000]],
        'langsung_final' => true,
    ]);

    // Sisa hanya 400.000 -> minta 500.000 harus ditolak
    expect(fn () => app(SimpanRekeningMasuk::class)->jalankan([
        'tanggal' => '2026-12-06',
        'rekening_bank_id' => $bank->id,
        'sumber_masuk' => 'berita_acara',
        'alokasi_ba' => [['berita_acara_penerimaan_id' => $ba->id, 'nominal_alokasi' => 500_000]],
    ]))->toThrow(ValidationException::class);

    // Batalkan transaksi oleh Kabag PKP -> sisa BA kembali 1.200.000
    $this->actingAs($kabagPkp);
    app(BatalkanRekeningTransaksi::class)->jalankan([
        'id' => $trx->id,
        'alasan_batal' => 'Salah input rekening bank tujuan setor.',
    ]);

    $tersedia = app(RekapRekeningService::class)->daftarBaTersediaUntukSetor();
    expect($tersedia)->toHaveCount(1)
        ->and($tersedia[0]['sisa_belum_disetor'])->toBe(1_200_000);
});

it('RKB-BR-03: mendukung Rekening Masuk Non-BA, Rekening Keluar batch multi-baris, dan Pindah Buku Antar-Bank atomik', function () {
    $keuangan = User::factory()->create()->assignRole(['keuangan', 'amil']);
    $kabagPkp = User::factory()->create()->assignRole(['kabag_pkp', 'amil']);
    $daftarBank = RekeningBank::orderBy('id')->get();
    $bank1 = $daftarBank[0];
    $bank2 = $daftarBank[1];

    $this->actingAs($keuangan);

    // Rekening Masuk Non-BA
    app(SimpanRekeningMasuk::class)->jalankan([
        'tanggal' => '2026-12-01',
        'rekening_bank_id' => $bank1->id,
        'sumber_masuk' => 'non_ba',
        'kategori' => 'hibah',
        'nominal' => 5_000_000,
        'keterangan' => 'Hibah operasional awal bulan',
        'langsung_final' => true,
    ]);

    // Rekening Keluar batch: biaya admin + pindah buku ke bank2
    $batch = app(SimpanRekeningKeluarBatch::class)->jalankan([
        'items' => [
            [
                'tanggal' => '2026-12-02',
                'rekening_bank_id' => $bank1->id,
                'kategori' => 'biaya_admin_bank',
                'nominal' => 25_000,
                'keterangan' => 'Biaya admin rekening koran',
            ],
            [
                'tanggal' => '2026-12-02',
                'rekening_bank_id' => $bank1->id,
                'kategori' => 'pindah_buku_keluar',
                'rekening_tujuan_id' => $bank2->id,
                'nominal' => 1_000_000,
                'keterangan' => 'Pemindahan dana infak ke rekening infak',
            ],
        ],
        'langsung_final' => false,
    ]);

    expect($batch['transaksi'])->toHaveCount(2);
    $trxPindahKeluar = $batch['transaksi'][1];
    $trxPindahMasuk = $trxPindahKeluar->pasanganTransaksi;

    expect($trxPindahMasuk)->not->toBeNull()
        ->and($trxPindahMasuk->arah)->toBe(RekeningTransaksi::ARAH_MASUK)
        ->and($trxPindahMasuk->sumber_masuk)->toBe(RekeningTransaksi::SUMBER_PINDAH_BUKU)
        ->and($trxPindahMasuk->status)->toBe(RekeningTransaksi::STATUS_DRAFT);

    // Finalkan keluar -> pasangan masuk ikut final atomik
    app(FinalkanRekeningTransaksi::class)->jalankan(['ids' => [$batch['transaksi'][0]->id, $trxPindahKeluar->id]]);

    expect($trxPindahKeluar->fresh()->status)->toBe(RekeningTransaksi::STATUS_FINAL)
        ->and($trxPindahMasuk->fresh()->status)->toBe(RekeningTransaksi::STATUS_FINAL);

    $ringkasan = app(RekapRekeningService::class)->ringkasanSaldoPerBank('2026-12-01', '2026-12-31');
    $b1 = collect($ringkasan['daftar_bank'])->firstWhere('rekening_bank_id', $bank1->id);
    $b2 = collect($ringkasan['daftar_bank'])->firstWhere('rekening_bank_id', $bank2->id);

    expect($b1['saldo_akhir'])->toBe(3_975_000)
        ->and($b2['saldo_akhir'])->toBe(1_000_000);

    // Batalkan pindah buku -> pasangan ikut batal atomik
    $this->actingAs($kabagPkp);
    app(BatalkanRekeningTransaksi::class)->jalankan([
        'id' => $trxPindahKeluar->id,
        'alasan_batal' => 'Salah nominal pemindahan antar bank.',
    ]);

    expect($trxPindahKeluar->fresh()->status)->toBe(RekeningTransaksi::STATUS_BATAL)
        ->and($trxPindahMasuk->fresh()->status)->toBe(RekeningTransaksi::STATUS_BATAL);
});

it('RKB-BR-04: transaksi final terkunci dari edit, pembatalan final hanya atasan, tolak hard delete, dan audit tercatat', function () {
    $keuangan = User::factory()->create()->assignRole(['keuangan', 'amil']);
    $kabagPkp = User::factory()->create()->assignRole(['kabag_pkp', 'amil']);
    $bank = RekeningBank::orderBy('id')->firstOrFail();

    $this->actingAs($keuangan);
    $trx = app(SimpanRekeningMasuk::class)->jalankan([
        'tanggal' => '2026-12-10',
        'rekening_bank_id' => $bank->id,
        'sumber_masuk' => 'non_ba',
        'kategori' => 'bagi_hasil',
        'nominal' => 150_000,
        'keterangan' => 'Bagi hasil bank syariah',
        'langsung_final' => true,
    ]);

    // Hard delete dilarang
    expect(fn () => $trx->delete())->toThrow(LogicException::class)
        ->and(fn () => $trx->forceDelete())->toThrow(LogicException::class);

    // Edit transaksi final ditolak
    expect(fn () => app(SimpanRekeningMasuk::class)->jalankan([
        'id' => $trx->id,
        'tanggal' => '2026-12-10',
        'rekening_bank_id' => $bank->id,
        'sumber_masuk' => 'non_ba',
        'kategori' => 'bagi_hasil',
        'nominal' => 200_000,
        'keterangan' => 'Coba ubah',
    ]))->toThrow(ValidationException::class);

    // Staf keuangan biasa ditolak membatalkan transaksi final
    expect(fn () => app(BatalkanRekeningTransaksi::class)->jalankan([
        'id' => $trx->id,
        'alasan_batal' => 'Salah nominal bagi hasil.',
    ]))->toThrow(AuthorizationException::class);

    // Kabag PKP boleh membatalkan transaksi final
    $this->actingAs($kabagPkp);
    $batal = app(BatalkanRekeningTransaksi::class)->jalankan([
        'id' => $trx->id,
        'alasan_batal' => 'Koreksi slip bagi hasil dari bank.',
    ]);

    expect($batal->status)->toBe(RekeningTransaksi::STATUS_BATAL)
        ->and(AuditLog::where('entitas_tipe', RekeningTransaksi::class)->where('entitas_id', $trx->id)->count())->toBeGreaterThanOrEqual(3);
});

it('RKB-BR-05: saldo awal cut-off carry-forward akurat, running balance cocok, dan periode tertutup menolak transaksi', function () {
    $keuangan = User::factory()->create()->assignRole(['keuangan', 'amil']);
    $bank = RekeningBank::orderBy('id')->firstOrFail();

    $this->actingAs($keuangan);

    app(SimpanSaldoAwalRekening::class)->jalankan([
        'rekening_bank_id' => $bank->id,
        'tanggal_mulai' => '2026-11-01',
        'saldo_awal' => 10_000_000,
        'catatan' => 'Cut-off awal November 2026',
    ]);

    // Tolak transaksi sebelum tanggal_mulai
    expect(fn () => app(SimpanRekeningMasuk::class)->jalankan([
        'tanggal' => '2026-10-31',
        'rekening_bank_id' => $bank->id,
        'sumber_masuk' => 'non_ba',
        'kategori' => 'hibah',
        'nominal' => 100_000,
        'keterangan' => 'Sebelum cut-off',
    ]))->toThrow(ValidationException::class);

    // Mutasi November: +2.000.000, -500.000 -> Saldo akhir Nov = 11.500.000
    app(SimpanRekeningMasuk::class)->jalankan([
        'tanggal' => '2026-11-10',
        'rekening_bank_id' => $bank->id,
        'sumber_masuk' => 'non_ba',
        'kategori' => 'hibah',
        'nominal' => 2_000_000,
        'keterangan' => 'Masuk November',
        'langsung_final' => true,
    ]);
    app(SimpanRekeningKeluarBatch::class)->jalankan([
        'items' => [[
            'tanggal' => '2026-11-15',
            'rekening_bank_id' => $bank->id,
            'kategori' => 'belanja_operasional',
            'nominal' => 500_000,
            'keterangan' => 'Keluar November',
        ]],
        'langsung_final' => true,
    ]);

    // Mutasi Desember: +3.000.000, -1.200.000 -> Saldo akhir Des = 13.300.000
    app(SimpanRekeningMasuk::class)->jalankan([
        'tanggal' => '2026-12-05',
        'rekening_bank_id' => $bank->id,
        'sumber_masuk' => 'non_ba',
        'kategori' => 'hibah',
        'nominal' => 3_000_000,
        'keterangan' => 'Masuk Desember',
        'langsung_final' => true,
    ]);
    app(SimpanRekeningKeluarBatch::class)->jalankan([
        'items' => [[
            'tanggal' => '2026-12-10',
            'rekening_bank_id' => $bank->id,
            'kategori' => 'penyaluran',
            'nominal' => 1_200_000,
            'keterangan' => 'Keluar Desember',
        ]],
        'langsung_final' => true,
    ]);

    $bukuDes = app(RekapRekeningService::class)->bukuMutasiBank($bank, '2026-12-01', '2026-12-31');

    expect($bukuDes['saldo_awal'])->toBe(11_500_000)
        ->and($bukuDes['total_masuk'])->toBe(3_000_000)
        ->and($bukuDes['total_keluar'])->toBe(1_200_000)
        ->and($bukuDes['saldo_akhir'])->toBe(13_300_000)
        ->and($bukuDes['mutasi'][0]['saldo_berjalan'])->toBe(14_500_000)
        ->and($bukuDes['mutasi'][1]['saldo_berjalan'])->toBe(13_300_000);

    // Periode tertutup menolak transaksi
    config()->set('sisfozis.fitur.akuntansi_psak109', true);
    PeriodeAkuntansi::create([
        'tahun' => 2026,
        'bulan' => 12,
        'status' => PeriodeAkuntansi::STATUS_TUTUP,
        'ditutup_oleh' => $keuangan->id,
        'ditutup_at' => now(),
    ]);

    expect(fn () => app(SimpanRekeningMasuk::class)->jalankan([
        'tanggal' => '2026-12-20',
        'rekening_bank_id' => $bank->id,
        'sumber_masuk' => 'non_ba',
        'kategori' => 'hibah',
        'nominal' => 100_000,
        'keterangan' => 'Di periode tertutup',
    ]))->toThrow(ValidationException::class);
});

it('RKB-BR-06: saldo bank negatif tetap mengizinkan simpan dan finalisasi dengan peringatan', function () {
    $keuangan = User::factory()->create()->assignRole(['keuangan', 'amil']);
    $bank = RekeningBank::orderBy('id')->firstOrFail();

    $this->actingAs($keuangan);

    $hasil = app(SimpanRekeningKeluarBatch::class)->jalankan([
        'items' => [[
            'tanggal' => '2026-12-12',
            'rekening_bank_id' => $bank->id,
            'kategori' => 'penyaluran',
            'nominal' => 750_000,
            'keterangan' => 'Penyaluran sebelum setoran BA masuk',
        ]],
        'langsung_final' => true,
    ]);

    expect($hasil['transaksi'][0]->status)->toBe(RekeningTransaksi::STATUS_FINAL)
        ->and($hasil['peringatan'])->not->toBeEmpty()
        ->and($hasil['peringatan'][0])->toContain('minus');
});

it('RKB-BR-07: integritas BA Pengumpulan memblokir pembatalan BA final terpakai dan menandai revisi BA dengan notifikasi', function () {
    $stafPengumpulan = User::factory()->create()->assignRole(['pelayanan_muzakki', 'amil']);
    $kabagPengumpulan = User::factory()->create()->assignRole(['kabag_pengumpulan', 'amil']);
    $keuangan = User::factory()->create()->assignRole(['keuangan', 'amil']);
    $kabagPkp = User::factory()->create()->assignRole(['kabag_pkp', 'amil']);
    $bank = RekeningBank::orderBy('id')->firstOrFail();

    // Buat BA dengan 2 transaksi penerimaan agar saat 1 dibatalkan terbit BA Revisi
    $this->actingAs($stafPengumpulan);
    $muzakki = app(SimpanMuzakki::class)->jalankan(['jenis' => 'perorangan', 'nama' => 'H. Rahman']);
    $tunai = MetodeBayar::where('kode', 'TUNAI')->firstOrFail();
    $zf = SumberDana::where('kode', 'ZF')->firstOrFail();

    $p1 = app(FinalkanPenerimaan::class)->jalankan([
        'tanggal' => '2026-12-14',
        'muzakki_id' => $muzakki->id,
        'metode_bayar_id' => $tunai->id,
        'items' => [['sumber_dana_id' => $zf->id, 'jumlah' => 1_000_000]],
    ]);
    app(FinalkanPenerimaan::class)->jalankan([
        'tanggal' => '2026-12-14',
        'muzakki_id' => $muzakki->id,
        'metode_bayar_id' => $tunai->id,
        'items' => [['sumber_dana_id' => $zf->id, 'jumlah' => 500_000]],
    ]);

    $baDraft = app(BuatBeritaAcaraPenerimaan::class)->jalankan(['tanggal' => '2026-12-14']);
    $baFinal = app(FinalkanBeritaAcaraPenerimaan::class)->jalankan(['id' => $baDraft->id]);

    $this->actingAs($keuangan);
    $trxMasuk = app(SimpanRekeningMasuk::class)->jalankan([
        'tanggal' => '2026-12-14',
        'rekening_bank_id' => $bank->id,
        'sumber_masuk' => 'berita_acara',
        'alokasi_ba' => [['berita_acara_penerimaan_id' => $baFinal->id, 'nominal_alokasi' => 1_500_000]],
        'langsung_final' => true,
    ]);

    // Kabag Pengumpulan mencoba batalkan BA langsung -> ditolak karena dipakai Rekening Masuk final
    $this->actingAs($kabagPengumpulan);
    expect(fn () => app(BatalkanBeritaAcaraPenerimaan::class)->jalankan([
        'id' => $baFinal->id,
        'alasan' => 'Ingin membatalkan berita acara harian.',
    ]))->toThrow(ValidationException::class);

    // Pembatalan salah satu transaksi penerimaan menerbitkan BA Revisi otomatis -> Rekening Masuk ditandai + notifikasi dikirim
    $this->actingAs($stafPengumpulan);
    $pembatalan = app(AjukanPembatalanPenerimaan::class)->jalankan([
        'penerimaan_id' => $p1->id,
        'alasan' => 'Nominal setoran keliru dicatat.',
    ]);

    $this->actingAs($kabagPengumpulan);
    app(SetujuiPembatalanPenerimaan::class)->jalankan([
        'pembatalan_id' => $pembatalan->id,
        'keputusan' => 'disetujui',
    ]);

    expect($trxMasuk->fresh()->perlu_penyesuaian_ba)->toBeTrue()
        ->and(Notifikasi::where('user_id', $keuangan->id)->where('jenis', 'rekening_ba_direvisi')->exists())->toBeTrue()
        ->and(Notifikasi::where('user_id', $kabagPkp->id)->where('jenis', 'rekening_ba_direvisi')->exists())->toBeTrue();
});

it('RKB-BR-08: endpoint saldo-cutoff, ekspor PDF & Excel, unduh bukti, dan RBAC read-only perencanaan berjalan tepat', function () {
    Storage::fake('private');

    $keuangan = User::factory()->create()->assignRole(['keuangan', 'amil']);
    $perencanaan = User::factory()->create()->assignRole(['perencanaan', 'amil']);
    $bank = RekeningBank::orderBy('id')->firstOrFail();

    $this->actingAs($keuangan);
    $trx = app(SimpanRekeningMasuk::class)->jalankan([
        'tanggal' => '2026-12-15',
        'rekening_bank_id' => $bank->id,
        'sumber_masuk' => 'non_ba',
        'kategori' => 'hibah',
        'nominal' => 2_500_000,
        'keterangan' => 'Setoran dengan bukti',
        'berkas_bukti' => UploadedFile::fake()->create('slip-setor.pdf', 120, 'application/pdf'),
        'langsung_final' => true,
    ]);

    // Perencanaan boleh melihat halaman & ekspor & saldo-cutoff
    $this->actingAs($perencanaan);
    $this->get(route('pkp.keuangan.rekap-rekening.index'))->assertOk();
    $this->get(route('pkp.keuangan.rekap-rekening.buku-mutasi', $bank->id))->assertOk();
    $this->getJson(route('pkp.keuangan.rekap-rekening.saldo-cutoff', ['tanggal' => '2026-12-15']))
        ->assertOk()
        ->assertJsonPath('total_kas_bank', 2_500_000);
    $this->get(route('pkp.keuangan.rekap-rekening.pdf', ['tanggal_awal' => '2026-12-01', 'tanggal_akhir' => '2026-12-31']))->assertOk();
    $this->get(route('pkp.keuangan.rekap-rekening.excel', ['tanggal_awal' => '2026-12-01', 'tanggal_akhir' => '2026-12-31']))->assertOk();
    $this->get(route('pkp.keuangan.rekap-rekening.bukti', $trx->id))->assertOk();

    // Perencanaan ditolak menulis (403)
    $this->post(route('pkp.keuangan.rekap-rekening.masuk'), [
        'tanggal' => '2026-12-15',
        'rekening_bank_id' => $bank->id,
        'sumber_masuk' => 'non_ba',
        'kategori' => 'hibah',
        'nominal' => 100_000,
        'keterangan' => 'Coba tulis',
    ])->assertForbidden();
});
