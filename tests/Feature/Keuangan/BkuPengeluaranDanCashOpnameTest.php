<?php

use App\Actions\Keuangan\AjukanPengeluaranKas;
use App\Actions\Keuangan\BatalkanPengeluaranKas;
use App\Actions\Keuangan\FinalkanCashOpname;
use App\Actions\Keuangan\SetujuiPengeluaranKas;
use App\Actions\Keuangan\SimpanCashOpname;
use App\Actions\Keuangan\SimpanPengeluaranKas;
use App\Models\AuditLog;
use App\Models\BentukBantuan;
use App\Models\CashOpname;
use App\Models\Coa;
use App\Models\DanaKelompok;
use App\Models\MetodeBayar;
use App\Models\Mustahik;
use App\Models\Muzakki;
use App\Models\Penerimaan;
use App\Models\PenerimaanItem;
use App\Models\PengeluaranKas;
use App\Models\PengeluaranKasCetakLog;
use App\Models\Penyaluran;
use App\Models\PenyaluranItem;
use App\Models\PeriodeAkuntansi;
use App\Models\PosAnggaran;
use App\Models\Program;
use App\Models\RealisasiManual;
use App\Models\RekeningBank;
use App\Models\SumberDana;
use App\Models\User;
use Database\Seeders\AsetMasterSeeder;
use Database\Seeders\BidangSeeder;
use Database\Seeders\CoaPsak109Seeder;
use Database\Seeders\MasterDanaSeeder;
use Database\Seeders\MasterOperasionalSeeder;
use Database\Seeders\PeranSeeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->seed([
        PeranSeeder::class,
        BidangSeeder::class,
        MasterDanaSeeder::class,
        MasterOperasionalSeeder::class,
        AsetMasterSeeder::class,
        CoaPsak109Seeder::class,
    ]);
});

it('KEU-BR-01: Maker-Checker persetujuan pengeluaran kas menolak pembuat dan mengizinkan penyetuju berbeda hingga final', function () {
    $stafKeuangan = User::factory()->create()->assignRole(['keuangan', 'amil']);
    $kabagPkp = User::factory()->create()->assignRole(['kabag_pkp', 'amil']);

    $kelompokAmil = DanaKelompok::where('kode', 'AMIL')->firstOrFail();
    $tunai = MetodeBayar::where('kode', 'TUNAI')->firstOrFail();
    $coaKas = Coa::where('kode', '1101.01')->firstOrFail();
    $coaBeban = Coa::where('kode', '5501.02')->firstOrFail();

    $this->actingAs($stafKeuangan);
    $draft = app(SimpanPengeluaranKas::class)->jalankan([
        'tanggal' => '2026-12-10',
        'jenis' => 'operasional',
        'uraian' => 'Pembelian ATK dan kertas kantor Desember',
        'penerima' => 'Toko Alat Tulis Cianjur',
        'dana_kelompok_id' => $kelompokAmil->id,
        'metode_bayar_id' => $tunai->id,
        'coa_kas_id' => $coaKas->id,
        'coa_lawan_id' => $coaBeban->id,
        'jumlah' => 750000,
    ]);

    expect($draft->status)->toBe('draft')
        ->and($draft->nomor)->toBeNull();

    $diajukan = app(AjukanPengeluaranKas::class)->jalankan(['id' => $draft->id]);
    expect($diajukan->status)->toBe('menunggu_persetujuan');

    // Staf keuangan tidak punya izin setujui -> 403
    $this->actingAs($stafKeuangan)
        ->post(route('pkp.keuangan.pengeluaran.setujui', $draft->id))
        ->assertForbidden();

    // Meskipun seorang Kabag PKP adalah pembuatnya sendiri, tetap ditolak Maker-Checker
    $this->actingAs($kabagPkp);
    $draftKabag = app(SimpanPengeluaranKas::class)->jalankan([
        'tanggal' => '2026-12-10',
        'jenis' => 'operasional',
        'uraian' => 'Pengeluaran dibuat sendiri oleh Kabag',
        'penerima' => 'Vendor X',
        'dana_kelompok_id' => $kelompokAmil->id,
        'metode_bayar_id' => $tunai->id,
        'coa_kas_id' => $coaKas->id,
        'coa_lawan_id' => $coaBeban->id,
        'jumlah' => 250000,
    ]);
    $this->actingAs($kabagPkp)
        ->post(route('pkp.keuangan.pengeluaran.setujui', $draftKabag->id))
        ->assertForbidden();

    // Penyetuju berbeda menyetujui pengeluaran staf keuangan -> status final + nomor terbit
    $this->actingAs($kabagPkp)
        ->post(route('pkp.keuangan.pengeluaran.setujui', $draft->id))
        ->assertRedirect();

    $final = $draft->fresh();
    expect($final->status)->toBe('final')
        ->and($final->nomor)->toStartWith('KKL/')
        ->and($final->disetujui_oleh)->toBe($kabagPkp->id)
        ->and(AuditLog::where('entitas_tipe', PengeluaranKas::class)->where('entitas_id', $final->id)->where('aksi', 'setujui')->exists())->toBeTrue();
});

it('KEU-BR-02: pengeluaran final tidak dapat diedit, wajib alasan saat dibatalkan, dan cetak kwitansi serta verifikasi publik berfungsi', function () {
    $keuangan = User::factory()->create()->assignRole(['keuangan', 'amil']);
    $waka3 = User::factory()->create()->assignRole(['waka_3', 'amil']);

    $kelompokAmil = DanaKelompok::where('kode', 'AMIL')->firstOrFail();
    $tunai = MetodeBayar::where('kode', 'TUNAI')->firstOrFail();
    $coaKas = Coa::where('kode', '1101.01')->firstOrFail();
    $coaBeban = Coa::where('kode', '5501.02')->firstOrFail();

    $this->actingAs($keuangan);
    $pg = app(SimpanPengeluaranKas::class)->jalankan([
        'tanggal' => '2026-12-11',
        'jenis' => 'operasional',
        'uraian' => 'Biaya listrik dan internet kantor',
        'penerima' => 'PT PLN Persero',
        'dana_kelompok_id' => $kelompokAmil->id,
        'metode_bayar_id' => $tunai->id,
        'coa_kas_id' => $coaKas->id,
        'coa_lawan_id' => $coaBeban->id,
        'jumlah' => 1250000,
    ]);

    $this->actingAs($waka3);
    $pgFinal = app(SetujuiPengeluaranKas::class)->jalankan(['id' => $pg->id]);

    // KEU-BR-02: tidak dapat diedit setelah final, dan menolak hard delete
    $this->actingAs($keuangan);
    expect(fn () => app(SimpanPengeluaranKas::class)->jalankan([
        'id' => $pgFinal->id,
        'tanggal' => '2026-12-11',
        'jenis' => 'operasional',
        'uraian' => 'Diubah ilegal',
        'penerima' => 'Pihak Lain',
        'dana_kelompok_id' => $kelompokAmil->id,
        'metode_bayar_id' => $tunai->id,
        'coa_kas_id' => $coaKas->id,
        'coa_lawan_id' => $coaBeban->id,
        'jumlah' => 999999,
    ]))->toThrow(ValidationException::class);

    expect(fn () => $pgFinal->delete())->toThrow(LogicException::class);

    // Cetak kwitansi PDF 2x menambah log cetak
    $resPdf1 = $this->actingAs($keuangan)->get(route('pkp.keuangan.pengeluaran.kwitansi', $pgFinal->id))->assertOk();
    expect($resPdf1->headers->get('content-type'))->toContain('application/pdf');

    $this->actingAs($keuangan)->get(route('pkp.keuangan.pengeluaran.kwitansi', $pgFinal->id))->assertOk();
    expect(PengeluaranKasCetakLog::where('pengeluaran_kas_id', $pgFinal->id)->count())->toBe(2)
        ->and(PengeluaranKasCetakLog::where('pengeluaran_kas_id', $pgFinal->id)->max('cetak_ke'))->toBe(2);

    // Halaman verifikasi QR publik
    $this->get(route('publik.verifikasi-pengeluaran', $pgFinal->uuid))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('publik/verifikasi-pengeluaran')
            ->where('ditemukan', true)
            ->where('data.nomor', $pgFinal->nomor)
            ->where('data.jumlah', 1250000)
            ->where('data.status', 'final'));

    // Pembatalan transaksi final oleh Waka III wajib alasan
    $this->actingAs($waka3);
    expect(fn () => app(BatalkanPengeluaranKas::class)->jalankan([
        'id' => $pgFinal->id,
        'alasan_batal' => '',
    ]))->toThrow(ValidationException::class);

    $batal = app(BatalkanPengeluaranKas::class)->jalankan([
        'id' => $pgFinal->id,
        'alasan_batal' => 'Salah input nominal tagihan bulan Desember.',
    ]);
    expect($batal->status)->toBe('batal');
});

it('KEU-T02: v_bku_kas_masuk dan v_bku_kas_keluar akurat menggabungkan penerimaan final, penyaluran dicairkan, dan pengeluaran kas serta ekspor PDF/Excel valid', function () {
    $keuangan = User::factory()->create()->assignRole(['keuangan', 'amil']);
    $ketua = User::factory()->create()->assignRole(['ketua', 'amil']);

    $sdZakat = SumberDana::where('kode', 'ZM')->firstOrFail();
    $sdInfak = SumberDana::where('kode', 'IFTT')->firstOrFail();
    $kelompokAmil = DanaKelompok::where('kode', 'AMIL')->firstOrFail();
    $tunai = MetodeBayar::where('kode', 'TUNAI')->firstOrFail();
    $transfer = MetodeBayar::where('kode', 'TRANSFER')->firstOrFail();
    $rekZakat = RekeningBank::where('no_rekening', '0000000001')->firstOrFail();
    $bentukUang = BentukBantuan::where('kode', 'UANG')->firstOrFail();
    $program = Program::firstOrFail();

    $muzakki = Muzakki::create(['kode' => 'MZK-UJI-1', 'jenis' => 'perorangan', 'nama' => 'H. Abdullah', 'created_by' => $keuangan->id]);
    $mustahik = Mustahik::create(['kode' => 'MST-UJI-1', 'jenis' => 'perorangan', 'nama' => 'Ibu Aminah', 'created_by' => $keuangan->id]);

    // Penerimaan final vs draft
    $pnrFinal = Penerimaan::create([
        'nomor' => 'PNR/BAZNAS-CJR/2026/XII/00001',
        'tanggal' => '2026-12-05',
        'status' => 'final',
        'muzakki_id' => $muzakki->id,
        'metode_bayar_id' => $transfer->id,
        'rekening_id' => $rekZakat->id,
        'petugas_id' => $keuangan->id,
        'created_by' => $keuangan->id,
    ]);
    PenerimaanItem::create(['penerimaan_id' => $pnrFinal->id, 'sumber_dana_id' => $sdZakat->id, 'jumlah' => 5000000]);

    $pnrDraft = Penerimaan::create([
        'tanggal' => '2026-12-05',
        'status' => 'draft',
        'muzakki_id' => $muzakki->id,
        'metode_bayar_id' => $tunai->id,
        'petugas_id' => $keuangan->id,
        'created_by' => $keuangan->id,
    ]);
    PenerimaanItem::create(['penerimaan_id' => $pnrDraft->id, 'sumber_dana_id' => $sdInfak->id, 'jumlah' => 900000]);

    // Penyaluran dicairkan
    $pyCair = Penyaluran::create([
        'nomor' => 'PNY/BAZNAS-CJR/2026/XII/0001',
        'tanggal' => '2026-12-06',
        'status' => 'dicairkan',
        'mustahik_id' => $mustahik->id,
        'program_id' => $program->id,
        'sub_bidang' => 'pendistribusian',
        'metode_bayar_id' => $transfer->id,
        'rekening_id' => $rekZakat->id,
        'petugas_id' => $keuangan->id,
        'created_by' => $keuangan->id,
    ]);
    PenyaluranItem::create([
        'penyaluran_id' => $pyCair->id,
        'sumber_dana_id' => $sdZakat->id,
        'bentuk_bantuan_id' => $bentukUang->id,
        'jumlah' => 1500000,
    ]);

    // Pengeluaran kas operasional final + mutasi kas/bank final
    $coaKasTunai = Coa::where('kode', '1101.01')->firstOrFail();
    $coaBeban = Coa::where('kode', '5501.02')->firstOrFail();
    $coaBankAmil = Coa::where('kode', '1101.05')->firstOrFail();

    $this->actingAs($keuangan);
    $pgOps = app(SimpanPengeluaranKas::class)->jalankan([
        'tanggal' => '2026-12-07',
        'jenis' => 'operasional',
        'uraian' => 'Belanja fotokopi laporan',
        'penerima' => 'Percetakan Sejahtera',
        'dana_kelompok_id' => $kelompokAmil->id,
        'metode_bayar_id' => $tunai->id,
        'coa_kas_id' => $coaKasTunai->id,
        'coa_lawan_id' => $coaBeban->id,
        'jumlah' => 400000,
    ]);
    $pgMutasi = app(SimpanPengeluaranKas::class)->jalankan([
        'tanggal' => '2026-12-08',
        'jenis' => 'mutasi_kas_bank',
        'uraian' => 'Setor tunai ke Bank Operasional Amil',
        'penerima' => 'Bank Operasional Amil',
        'dana_kelompok_id' => $kelompokAmil->id,
        'metode_bayar_id' => $transfer->id,
        'coa_kas_id' => $coaKasTunai->id,
        'coa_lawan_id' => $coaBankAmil->id,
        'jumlah' => 1000000,
    ]);

    $this->actingAs($ketua);
    app(SetujuiPengeluaranKas::class)->jalankan(['id' => $pgOps->id]);
    app(SetujuiPengeluaranKas::class)->jalankan(['id' => $pgMutasi->id]);

    expect((int) DB::table('v_bku_kas_masuk')->sum('jumlah'))->toBe(5000000)
        ->and((int) DB::table('v_bku_kas_keluar')->where('adalah_mutasi', false)->sum('jumlah'))->toBe(1900000)
        ->and((int) DB::table('v_bku_kas_keluar')->where('adalah_mutasi', true)->sum('jumlah'))->toBe(1000000);

    $this->actingAs($keuangan)
        ->get(route('pkp.keuangan.bku.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('pkp/keuangan/bku/index')
            ->where('ringkasan.total_masuk', 5000000)
            ->where('ringkasan.total_keluar', 1900000)
            ->where('ringkasan.total_mutasi', 1000000));

    $resPdf = $this->actingAs($keuangan)->get(route('pkp.keuangan.bku.pdf', ['tab' => 'keluar']))->assertOk();
    expect($resPdf->headers->get('content-type'))->toContain('application/pdf');

    $this->actingAs($keuangan)->get(route('pkp.keuangan.bku.excel', ['tab' => 'masuk']))->assertOk();
});

it('KEU-T03: pengeluaran kas final ber-pos_anggaran_id otomatis masuk v_realisasi_rkat tanpa menggandakan realisasi_manual', function () {
    $keuangan = User::factory()->create()->assignRole(['keuangan', 'amil']);
    $kabagPkp = User::factory()->create()->assignRole(['kabag_pkp', 'amil']);

    $posL7 = PosAnggaran::create([
        'kode' => 'L7/4.1.1',
        'path' => 'L7/4.1.1',
        'tipe_nilai' => 'rupiah',
        'nama' => 'Belanja Operasional Alat Tulis Kantor',
        'lampiran' => 'L7',
        'tingkat' => 4,
        'agregasi' => 'input_langsung',
        'sifat_waktu' => 'aliran',
        'berlaku_dari_tahun' => 2026,
        'aktif' => true,
        'urutan' => 999,
    ]);

    RealisasiManual::create([
        'tahun' => 2026,
        'bulan' => 12,
        'pos_anggaran_id' => $posL7->id,
        'nilai' => 300000,
        'sumber' => 'manual',
        'catatan' => 'Saldo awal manual Desember',
    ]);

    $kelompokAmil = DanaKelompok::where('kode', 'AMIL')->firstOrFail();
    $tunai = MetodeBayar::where('kode', 'TUNAI')->firstOrFail();
    $coaKas = Coa::where('kode', '1101.01')->firstOrFail();
    $coaBeban = Coa::where('kode', '5501.02')->firstOrFail();

    $this->actingAs($keuangan);
    $pg = app(SimpanPengeluaranKas::class)->jalankan([
        'tanggal' => '2026-12-12',
        'jenis' => 'operasional',
        'uraian' => 'Beli kertas HVS 10 rim',
        'penerima' => 'Toko Kertas',
        'dana_kelompok_id' => $kelompokAmil->id,
        'metode_bayar_id' => $tunai->id,
        'coa_kas_id' => $coaKas->id,
        'coa_lawan_id' => $coaBeban->id,
        'pos_anggaran_id' => $posL7->id,
        'jumlah' => 450000,
    ]);

    // Saat masih draft belum boleh masuk realisasi
    $sebelumFinal = DB::table('v_realisasi_rkat')
        ->where('tahun', 2026)
        ->where('bulan', 12)
        ->where('pos_anggaran_id', $posL7->id)
        ->first();
    expect((int) $sebelumFinal->nilai_otomatis)->toBe(0)
        ->and((int) $sebelumFinal->nilai_manual)->toBe(300000);

    $this->actingAs($kabagPkp);
    app(SetujuiPengeluaranKas::class)->jalankan(['id' => $pg->id]);

    $sesudahFinal = DB::table('v_realisasi_rkat')
        ->where('tahun', 2026)
        ->where('bulan', 12)
        ->where('pos_anggaran_id', $posL7->id)
        ->first();

    expect((int) $sesudahFinal->nilai_otomatis)->toBe(450000)
        ->and((int) $sesudahFinal->nilai_manual)->toBe(300000)
        ->and((int) $sesudahFinal->nilai_realisasi)->toBe(750000);
});

it('KEU-T04: cash opname menghitung pecahan BIGINT terhadap snapshot saldo buku, cetak berita acara, dan menghormati periode tertutup', function () {
    $keuangan = User::factory()->create()->assignRole(['keuangan', 'amil']);
    $saksi = User::factory()->create()->assignRole(['kabag_pkp', 'amil']);

    $sdInfak = SumberDana::where('kode', 'IFTT')->firstOrFail();
    $kelompokAmil = DanaKelompok::where('kode', 'AMIL')->firstOrFail();
    $tunai = MetodeBayar::where('kode', 'TUNAI')->firstOrFail();
    $coaKasTunai = Coa::where('kode', '1101.01')->firstOrFail();
    $coaBeban = Coa::where('kode', '5501.02')->firstOrFail();

    $muzakki = Muzakki::create(['kode' => 'MZK-OPN-1', 'jenis' => 'perorangan', 'nama' => 'Hamba Allah', 'created_by' => $keuangan->id]);
    $pnr = Penerimaan::create([
        'nomor' => 'PNR/BAZNAS-CJR/2026/XII/00099',
        'tanggal' => '2026-12-10',
        'status' => 'final',
        'muzakki_id' => $muzakki->id,
        'metode_bayar_id' => $tunai->id,
        'petugas_id' => $keuangan->id,
        'created_by' => $keuangan->id,
    ]);
    PenerimaanItem::create(['penerimaan_id' => $pnr->id, 'sumber_dana_id' => $sdInfak->id, 'jumlah' => 2000000]);

    // Sisa buku kas tunai per 2026-12-10 harus Rp 2.000.000; kita hitung fisik Rp 1.950.000 -> selisih -50.000
    $this->actingAs($keuangan);
    $opname = app(SimpanCashOpname::class)->jalankan([
        'tanggal' => '2026-12-10',
        'jenis_kas' => 'kas_tunai',
        'coa_kas_id' => $coaKasTunai->id,
        'petugas_id' => $keuangan->id,
        'saksi_id' => $saksi->id,
        'catatan' => 'Pemeriksaan rutin kas harian.',
        'pecahan' => [
            ['pecahan' => 100000, 'jenis_uang' => 'kertas', 'jumlah_lembar' => 19],
            ['pecahan' => 50000, 'jenis_uang' => 'kertas', 'jumlah_lembar' => 1],
        ],
    ]);

    expect($opname->nomor)->toStartWith('OPN/')
        ->and($opname->saldo_buku)->toBe(2000000)
        ->and($opname->saldo_fisik)->toBe(1950000)
        ->and($opname->selisih)->toBe(-50000)
        ->and($opname->details->count())->toBe(count(CashOpname::PECAHAN_STANDAR));

    $final = app(FinalkanCashOpname::class)->jalankan(['id' => $opname->id]);
    expect($final->status)->toBe('final');

    $resPdf = $this->actingAs($keuangan)->get(route('pkp.keuangan.cash-opname.berita-acara', $final->id))->assertOk();
    expect($resPdf->headers->get('content-type'))->toContain('application/pdf');

    // Tutup periode Desember 2026 -> transaksi pengeluaran dan opname baru di Desember 2026 ditolak
    config()->set('sisfozis.fitur.akuntansi_psak109', true);
    PeriodeAkuntansi::create([
        'tahun' => 2026,
        'bulan' => 12,
        'status' => PeriodeAkuntansi::STATUS_TUTUP,
        'ditutup_oleh' => $saksi->id,
        'ditutup_at' => now(),
    ]);

    expect(fn () => app(SimpanPengeluaranKas::class)->jalankan([
        'tanggal' => '2026-12-15',
        'jenis' => 'operasional',
        'uraian' => 'Transaksi di periode tutup',
        'penerima' => 'Vendor',
        'dana_kelompok_id' => $kelompokAmil->id,
        'metode_bayar_id' => $tunai->id,
        'coa_kas_id' => $coaKasTunai->id,
        'coa_lawan_id' => $coaBeban->id,
        'jumlah' => 100000,
    ]))->toThrow(ValidationException::class);

    expect(fn () => app(SimpanCashOpname::class)->jalankan([
        'tanggal' => '2026-12-15',
        'jenis_kas' => 'kas_tunai',
        'coa_kas_id' => $coaKasTunai->id,
        'petugas_id' => $keuangan->id,
        'saksi_id' => $saksi->id,
        'pecahan' => [['pecahan' => 100000, 'jenis_uang' => 'kertas', 'jumlah_lembar' => 1]],
    ]))->toThrow(ValidationException::class);
});

it('KEU-T02..T04 RBAC: perencanaan hanya boleh lihat (403 saat ubah) dan staf keuangan ditolak setujui', function () {
    $perencanaan = User::factory()->create()->assignRole(['perencanaan', 'amil']);
    $keuangan = User::factory()->create()->assignRole(['keuangan', 'amil']);
    $upz = User::factory()->create()->assignRole('upz');

    $this->actingAs($perencanaan)->get(route('pkp.keuangan.bku.index'))->assertOk();
    $this->actingAs($perencanaan)->get(route('pkp.keuangan.pengeluaran.index'))->assertOk();
    $this->actingAs($perencanaan)->get(route('pkp.keuangan.cash-opname.index'))->assertOk();

    $this->actingAs($perencanaan)->get(route('pkp.keuangan.pengeluaran.create'))->assertForbidden();
    $this->actingAs($perencanaan)->post(route('pkp.keuangan.pengeluaran.store'), [])->assertForbidden();
    $this->actingAs($perencanaan)->post(route('pkp.keuangan.cash-opname.store'), [])->assertForbidden();

    $this->actingAs($upz)->get(route('pkp.keuangan.bku.index'))->assertForbidden();

    // Cek juga endpoint JSON saldo buku boleh dilihat peran keuangan
    $coaKas = Coa::where('kode', '1101.01')->firstOrFail();
    $this->actingAs($keuangan)
        ->getJson(route('pkp.keuangan.cash-opname.saldo-buku', ['coa_kas_id' => $coaKas->id, 'tanggal' => '2026-12-16']))
        ->assertOk()
        ->assertJsonStructure(['saldo_buku']);
});
