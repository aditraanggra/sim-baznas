<?php

use App\Actions\Distribusi\BatalkanPenyaluran;
use App\Actions\Distribusi\CairkanPenyaluran;
use App\Actions\Keuangan\BatalkanJurnal;
use App\Actions\Keuangan\BatalkanPengeluaranKas;
use App\Actions\Keuangan\BuatJurnalBalik;
use App\Actions\Keuangan\BuatJurnalSelisihOpname;
use App\Actions\Keuangan\BukaKembaliPeriodeAkuntansiKeuangan;
use App\Actions\Keuangan\FinalkanCashOpname;
use App\Actions\Keuangan\PostingJurnal;
use App\Actions\Keuangan\SetujuiPengeluaranKas;
use App\Actions\Keuangan\SimpanCashOpname;
use App\Actions\Keuangan\SimpanJurnalManual;
use App\Actions\Keuangan\SimpanJurnalSaldoAwal;
use App\Actions\Keuangan\SimpanPengaturanKeuangan;
use App\Actions\Keuangan\SimpanPengeluaranKas;
use App\Actions\Keuangan\SinkronkanJurnalCutover;
use App\Actions\Keuangan\TutupPeriodeAkuntansiKeuangan;
use App\Actions\Pengumpulan\FinalkanPenerimaan;
use App\Actions\Pengumpulan\SetujuiPembatalanPenerimaan;
use App\Actions\Umum\JalankanPenyusutanPeriode;
use App\Models\Aset;
use App\Models\Asnaf;
use App\Models\BentukBantuan;
use App\Models\Coa;
use App\Models\DanaKelompok;
use App\Models\JenisDana;
use App\Models\Jurnal;
use App\Models\KategoriAset;
use App\Models\KeuanganPengaturan;
use App\Models\KondisiAset;
use App\Models\MetodeBayar;
use App\Models\Mustahik;
use App\Models\Muzakki;
use App\Models\Penerimaan;
use App\Models\PenerimaanItem;
use App\Models\Penyaluran;
use App\Models\PenyaluranItem;
use App\Models\PeriodeAkuntansi;
use App\Models\Program;
use App\Models\RekeningBank;
use App\Models\SaldoDanaPengaturan;
use App\Models\SumberDana;
use App\Models\TemplateJurnal;
use App\Models\User;
use App\Services\Keuangan\BukuBesarService;
use Database\Seeders\AsetMasterSeeder;
use Database\Seeders\BidangSeeder;
use Database\Seeders\CoaPsak109Seeder;
use Database\Seeders\MasterDanaSeeder;
use Database\Seeders\MasterOperasionalSeeder;
use Database\Seeders\PeranSeeder;
use Database\Seeders\TemplateJurnalSeeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    config()->set('sisfozis.fitur.akuntansi_psak109', true);
    config()->set('sisfozis.fitur.penyusutan_aset', true);

    $this->seed([
        PeranSeeder::class,
        BidangSeeder::class,
        MasterDanaSeeder::class,
        MasterOperasionalSeeder::class,
        AsetMasterSeeder::class,
        CoaPsak109Seeder::class,
        TemplateJurnalSeeder::class,
    ]);
});

it('KEU-BR-03: jurnal manual dan saldo awal mewajibkan seimbang debit sama dengan kredit serta hanya akun COA detail bisa diposting', function () {
    $keuangan = User::factory()->create()->assignRole(['keuangan', 'amil']);
    $this->actingAs($keuangan);

    $coaHeader = Coa::where('bisa_diposting', false)->firstOrFail();
    $coaKas = Coa::where('kode', '1101.01')->firstOrFail();
    $coaSaldoAwal = Coa::where('kode', '3101')->firstOrFail();
    $kelompokZakat = DanaKelompok::where('kode', 'ZAKAT')->firstOrFail();

    // Ditolak jika total debit != total kredit
    expect(fn () => app(SimpanJurnalManual::class)->jalankan([
        'tanggal' => '2026-12-01',
        'keterangan' => 'Jurnal tidak seimbang',
        'detail' => [
            ['coa_id' => $coaKas->id, 'dana_kelompok_id' => $kelompokZakat->id, 'debit' => 1000000, 'kredit' => 0],
            ['coa_id' => $coaSaldoAwal->id, 'dana_kelompok_id' => $kelompokZakat->id, 'debit' => 0, 'kredit' => 900000],
        ],
    ]))->toThrow(ValidationException::class);

    // Ditolak jika memakai COA header (bisa_diposting = false)
    expect(fn () => app(SimpanJurnalManual::class)->jalankan([
        'tanggal' => '2026-12-01',
        'keterangan' => 'Jurnal memakai COA header',
        'detail' => [
            ['coa_id' => $coaHeader->id, 'dana_kelompok_id' => $kelompokZakat->id, 'debit' => 500000, 'kredit' => 0],
            ['coa_id' => $coaSaldoAwal->id, 'dana_kelompok_id' => $kelompokZakat->id, 'debit' => 0, 'kredit' => 500000],
        ],
    ]))->toThrow(ValidationException::class);

    // Ditolak jika satu baris mengisi debit sekaligus kredit > 0
    expect(fn () => app(SimpanJurnalManual::class)->jalankan([
        'tanggal' => '2026-12-01',
        'keterangan' => 'Baris ganda',
        'detail' => [
            ['coa_id' => $coaKas->id, 'dana_kelompok_id' => $kelompokZakat->id, 'debit' => 500000, 'kredit' => 100000],
            ['coa_id' => $coaSaldoAwal->id, 'dana_kelompok_id' => $kelompokZakat->id, 'debit' => 0, 'kredit' => 400000],
        ],
    ]))->toThrow(ValidationException::class);

    // Berhasil menyimpan jurnal saldo awal yang seimbang
    $jsa = app(SimpanJurnalSaldoAwal::class)->jalankan([
        'tanggal' => '2026-12-01',
        'keterangan' => 'Saldo awal kas zakat per cutover',
        'detail' => [
            ['coa_id' => $coaKas->id, 'dana_kelompok_id' => $kelompokZakat->id, 'uraian' => 'Saldo kas tunai', 'debit' => 15000000, 'kredit' => 0],
            ['coa_id' => $coaSaldoAwal->id, 'dana_kelompok_id' => $kelompokZakat->id, 'uraian' => 'Saldo awal dana zakat', 'debit' => 0, 'kredit' => 15000000],
        ],
    ]);

    expect($jsa->sumber)->toBe(Jurnal::SUMBER_SALDO_AWAL)
        ->and($jsa->status)->toBe(Jurnal::STATUS_DRAFT)
        ->and($jsa->total_debit)->toBe(15000000)
        ->and($jsa->total_kredit)->toBe(15000000)
        ->and($jsa->nomor)->toStartWith('JSA/')
        ->and(fn () => $jsa->delete())->toThrow(LogicException::class);
});

it('KEU-BR-04: Maker-Checker berlaku untuk posting tunggal maupun posting massal jurnal', function () {
    $pembuat = User::factory()->create()->assignRole(['keuangan', 'amil']);
    $penyetuju = User::factory()->create()->assignRole(['kabag_pkp', 'amil']);
    $stafKeuLain = User::factory()->create()->assignRole(['keuangan', 'amil']);

    $coaKas = Coa::where('kode', '1101.01')->firstOrFail();
    $coaBeban = Coa::where('kode', '5501.02')->firstOrFail();
    $kelompokAmil = DanaKelompok::where('kode', 'AMIL')->firstOrFail();

    $this->actingAs($pembuat);
    $j1 = app(SimpanJurnalManual::class)->jalankan([
        'tanggal' => '2026-12-05',
        'keterangan' => 'Koreksi biaya ATK 1',
        'detail' => [
            ['coa_id' => $coaBeban->id, 'dana_kelompok_id' => $kelompokAmil->id, 'debit' => 250000, 'kredit' => 0],
            ['coa_id' => $coaKas->id, 'dana_kelompok_id' => $kelompokAmil->id, 'debit' => 0, 'kredit' => 250000],
        ],
    ]);

    // Pembuat mem-posting jurnal buatannya sendiri -> 403
    $this->actingAs($pembuat)
        ->post(route('pkp.keuangan.jurnal.posting', $j1->id))
        ->assertForbidden();

    // User dengan peran keuangan lain boleh mem-posting jurnal buatan pembuat berbeda
    $this->actingAs($stafKeuLain)
        ->post(route('pkp.keuangan.jurnal.posting', $j1->id))
        ->assertRedirect();
    expect($j1->fresh()->status)->toBe(Jurnal::STATUS_POSTED)
        ->and($j1->fresh()->diposting_oleh)->toBe($stafKeuLain->id);

    // Uji posting massal: jika salah satu dibuat oleh user yang mem-posting, seluruh transaksi rollback
    $this->actingAs($penyetuju);
    $jDariPenyetuju = app(SimpanJurnalManual::class)->jalankan([
        'tanggal' => '2026-12-06',
        'keterangan' => 'Draft oleh Kabag PKP sendiri',
        'detail' => [
            ['coa_id' => $coaBeban->id, 'dana_kelompok_id' => $kelompokAmil->id, 'debit' => 100000, 'kredit' => 0],
            ['coa_id' => $coaKas->id, 'dana_kelompok_id' => $kelompokAmil->id, 'debit' => 0, 'kredit' => 100000],
        ],
    ]);
    $this->actingAs($pembuat);
    $jDariPembuat = app(SimpanJurnalManual::class)->jalankan([
        'tanggal' => '2026-12-06',
        'keterangan' => 'Draft oleh Staf Keuangan',
        'detail' => [
            ['coa_id' => $coaBeban->id, 'dana_kelompok_id' => $kelompokAmil->id, 'debit' => 150000, 'kredit' => 0],
            ['coa_id' => $coaKas->id, 'dana_kelompok_id' => $kelompokAmil->id, 'debit' => 0, 'kredit' => 150000],
        ],
    ]);

    $this->actingAs($penyetuju)
        ->post(route('pkp.keuangan.jurnal.posting-massal'), [
            'jurnal_ids' => [$jDariPembuat->id, $jDariPenyetuju->id],
        ])
        ->assertForbidden();

    // Atomik: $jDariPembuat harus tetap draft karena batch gagal
    expect($jDariPembuat->fresh()->status)->toBe(Jurnal::STATUS_DRAFT)
        ->and($jDariPenyetuju->fresh()->status)->toBe(Jurnal::STATUS_DRAFT);

    // Posting massal hanya jurnal buatan pembuat berbeda -> berhasil
    $jumlahPosted = $this->actingAs($penyetuju)
        ->post(route('pkp.keuangan.jurnal.posting-massal'), [
            'jurnal_ids' => [$jDariPembuat->id],
        ]);
    $jumlahPosted->assertRedirect();
    expect($jDariPembuat->fresh()->status)->toBe(Jurnal::STATUS_POSTED);
});

it('KEU-BR-05: jurnal posted tidak bisa diubah atau dibatalkan, koreksi wajib jurnal balik, dan periode tutup menolak jurnal baru', function () {
    $pembuat = User::factory()->create()->assignRole(['keuangan', 'amil']);
    $kabag = User::factory()->create()->assignRole(['kabag_pkp', 'amil']);

    $coaKas = Coa::where('kode', '1101.01')->firstOrFail();
    $coaBeban = Coa::where('kode', '5501.02')->firstOrFail();
    $kelompokAmil = DanaKelompok::where('kode', 'AMIL')->firstOrFail();

    $this->actingAs($pembuat);
    $jurnal = app(SimpanJurnalManual::class)->jalankan([
        'tanggal' => '2026-11-15',
        'keterangan' => 'Jurnal operasional November',
        'detail' => [
            ['coa_id' => $coaBeban->id, 'dana_kelompok_id' => $kelompokAmil->id, 'debit' => 500000, 'kredit' => 0],
            ['coa_id' => $coaKas->id, 'dana_kelompok_id' => $kelompokAmil->id, 'debit' => 0, 'kredit' => 500000],
        ],
    ]);
    $draftMasihAda = app(SimpanJurnalManual::class)->jalankan([
        'tanggal' => '2026-11-16',
        'keterangan' => 'Draft belum diposting November',
        'detail' => [
            ['coa_id' => $coaBeban->id, 'dana_kelompok_id' => $kelompokAmil->id, 'debit' => 200000, 'kredit' => 0],
            ['coa_id' => $coaKas->id, 'dana_kelompok_id' => $kelompokAmil->id, 'debit' => 0, 'kredit' => 200000],
        ],
    ]);

    $this->actingAs($kabag);
    app(PostingJurnal::class)->jalankan(['id' => $jurnal->id]);

    // Edit & batalkan jurnal posted harus ditolak
    $this->actingAs($pembuat);
    expect(fn () => app(SimpanJurnalManual::class)->jalankan([
        'id' => $jurnal->id,
        'tanggal' => '2026-11-15',
        'keterangan' => 'Coba ubah posted',
        'detail' => [
            ['coa_id' => $coaBeban->id, 'dana_kelompok_id' => $kelompokAmil->id, 'debit' => 500000, 'kredit' => 0],
            ['coa_id' => $coaKas->id, 'dana_kelompok_id' => $kelompokAmil->id, 'debit' => 0, 'kredit' => 500000],
        ],
    ]))->toThrow(ValidationException::class);

    expect(fn () => app(BatalkanJurnal::class)->jalankan([
        'id' => $jurnal->id,
        'alasan_batal' => 'Coba batal jurnal posted',
    ]))->toThrow(ValidationException::class);

    // Tutup periode ditolak jika masih ada draft pada periode November 2026
    $periodeNov = PeriodeAkuntansi::where('tahun', 2026)->where('bulan', 11)->firstOrFail();
    $this->actingAs($kabag);
    expect(fn () => app(TutupPeriodeAkuntansiKeuangan::class)->jalankan([
        'periode_id' => $periodeNov->id,
    ]))->toThrow(ValidationException::class);

    // Batalkan draft terlebih dahulu, lalu tutup periode November
    $this->actingAs($pembuat);
    app(BatalkanJurnal::class)->jalankan([
        'id' => $draftMasihAda->id,
        'alasan_batal' => 'Dibatalkan sebelum tutup buku November',
    ]);

    $this->actingAs($kabag);
    $periodeTutup = app(TutupPeriodeAkuntansiKeuangan::class)->jalankan([
        'periode_id' => $periodeNov->id,
    ]);
    expect($periodeTutup->status)->toBe(PeriodeAkuntansi::STATUS_TUTUP);

    // Jurnal baru di November ditolak saat periode tutup
    $this->actingAs($pembuat);
    expect(fn () => app(SimpanJurnalManual::class)->jalankan([
        'tanggal' => '2026-11-20',
        'keterangan' => 'Jurnal saat periode tutup',
        'detail' => [
            ['coa_id' => $coaBeban->id, 'dana_kelompok_id' => $kelompokAmil->id, 'debit' => 100000, 'kredit' => 0],
            ['coa_id' => $coaKas->id, 'dana_kelompok_id' => $kelompokAmil->id, 'debit' => 0, 'kredit' => 100000],
        ],
    ]))->toThrow(ValidationException::class);

    // Jurnal balik di periode terbuka Desember atas jurnal posted November berhasil
    $this->actingAs($kabag);
    $jurnalBalik = app(BuatJurnalBalik::class)->jalankan([
        'id' => $jurnal->id,
        'tanggal' => '2026-12-02',
        'alasan' => 'Koreksi salah klasifikasi beban November',
    ]);
    expect($jurnalBalik->sumber)->toBe(Jurnal::SUMBER_JURNAL_BALIK)
        ->and($jurnalBalik->status)->toBe(Jurnal::STATUS_DRAFT)
        ->and($jurnalBalik->jurnal_asal_id)->toBe($jurnal->id)
        ->and($jurnalBalik->details->sum('debit'))->toBe(500000)
        ->and($jurnalBalik->details->where('coa_id', $coaKas->id)->first()->debit)->toBe(500000);

    // Checker lain mem-posting jurnal balik tersebut
    $this->actingAs($pembuat);
    app(PostingJurnal::class)->jalankan(['id' => $jurnalBalik->id]);
    expect($jurnalBalik->fresh()->status)->toBe(Jurnal::STATUS_POSTED);
    $this->actingAs($kabag);

    // Buka kembali periode November dengan alasan oleh Kabag
    $periodeBuka = app(BukaKembaliPeriodeAkuntansiKeuangan::class)->jalankan([
        'periode_id' => $periodeNov->id,
        'alasan' => 'Penyesuaian audit akhir bulan November',
    ]);
    expect($periodeBuka->status)->toBe(PeriodeAkuntansi::STATUS_TERBUKA)
        ->and($periodeBuka->alasan_buka_kembali)->toBe('Penyesuaian audit akhir bulan November');
});

it('KEU-BR-06: transaksi sebelum cutover tidak membuat jurnal otomatis, transaksi sesudah cutover menghasilkan jurnal otomatis idempoten termasuk Hak Amil Zakat/Infak/Nonhalal, penyaluran, pengeluaran, penyusutan, selisih opname, dan penanganan pembatalan', function () {
    $stafPengumpulan = User::factory()->create()->assignRole(['pelayanan_muzakki', 'amil']);
    $stafDistribusi = User::factory()->create()->assignRole(['staf_pendistribusian', 'amil']);
    $stafKeuangan = User::factory()->create()->assignRole(['keuangan', 'amil']);
    $kabag = User::factory()->create()->assignRole(['kabag_pkp', 'amil']);
    $ketua = User::factory()->create()->assignRole(['ketua', 'amil']);

    $sdZm = SumberDana::where('kode', 'ZM')->firstOrFail();
    $sdInfak = SumberDana::where('kode', 'IFTT')->firstOrFail();
    $kelompokNonhalal = DanaKelompok::where('kode', 'NONHALAL')->firstOrFail();
    $jenisInfak = JenisDana::where('kode', 'INFAK')->firstOrFail();
    $sdNonhalal = SumberDana::updateOrCreate(
        ['kode' => 'NONHALAL'],
        [
            'nama' => 'Bunga Bank Konvensional / Nonhalal',
            'jenis_dana_id' => $jenisInfak->id,
            'dana_kelompok_id' => $kelompokNonhalal->id,
            'terikat' => false,
            'aktif' => true,
            'coa_penerimaan_id' => Coa::where('kode', '4601.01')->value('id'),
            'coa_penyaluran_id' => Coa::where('kode', '5601.01')->value('id'),
        ],
    );
    // Sengaja isi persen_amil_bp > 0 untuk menguji aturan Nonhalal wajib 0% hak amil
    SaldoDanaPengaturan::updateOrCreate(
        ['sumber_dana_id' => $sdNonhalal->id],
        ['persen_amil_bp' => 2000, 'saldo_awal' => 0],
    );
    $asnafFakir = Asnaf::where('kode', 'FAKIR')->firstOrFail();
    $tunai = MetodeBayar::where('kode', 'TUNAI')->firstOrFail();
    $transfer = MetodeBayar::where('kode', 'TRANSFER')->firstOrFail();
    $rekZakat = RekeningBank::where('no_rekening', '0000000001')->firstOrFail();
    $bentukUang = BentukBantuan::where('kode', 'UANG')->firstOrFail();
    $program = Program::firstOrFail();
    $muzakki = Muzakki::create(['kode' => 'MZK-JRN-1', 'jenis' => 'perorangan', 'nama' => 'H. Ahmad Cutover', 'created_by' => $stafKeuangan->id]);
    $mustahik = Mustahik::create(['kode' => 'MST-JRN-1', 'jenis' => 'perorangan', 'nama' => 'Ibu Siti Mustahik', 'created_by' => $stafKeuangan->id]);

    // Pastikan awalnya tanggal_cutover null -> transaksi final tidak membuat jurnal otomatis
    KeuanganPengaturan::aktif()?->update(['tanggal_cutover' => null]);

    $this->actingAs($stafPengumpulan);
    $pnrPraCutover = Penerimaan::create([
        'tanggal' => '2026-11-30',
        'status' => 'draft',
        'muzakki_id' => $muzakki->id,
        'metode_bayar_id' => $transfer->id,
        'rekening_id' => $rekZakat->id,
        'petugas_id' => $stafPengumpulan->id,
        'created_by' => $stafPengumpulan->id,
    ]);
    PenerimaanItem::create(['penerimaan_id' => $pnrPraCutover->id, 'sumber_dana_id' => $sdZm->id, 'jumlah' => 4000000]);
    app(FinalkanPenerimaan::class)->jalankan(['id' => $pnrPraCutover->id]);

    expect(Jurnal::where('ref_tabel', 'penerimaan')->where('ref_id', $pnrPraCutover->id)->exists())->toBeFalse();

    // Aktifkan cutover = 2026-12-01
    $this->actingAs($kabag);
    app(SimpanPengaturanKeuangan::class)->jalankan([
        'tanggal_cutover' => '2026-12-01',
        'tahun_buku_aktif' => 2026,
        'coa_kas_tunai_id' => Coa::where('kode', '1101.01')->value('id'),
        'coa_piutang_default_id' => Coa::where('kode', '1102.01')->value('id'),
        'coa_hak_amil_terima_id' => Coa::where('kode', '4501.01')->value('id'),
        'coa_selisih_kas_lebih_id' => Coa::where('kode', '4501.09')->value('id'),
        'coa_selisih_kas_kurang_id' => Coa::where('kode', '5501.09')->value('id'),
    ]);

    // 1. Penerimaan pasca-cutover: Zakat 10.000.000 (Hak Amil 12,5% = 1.250.000), Infak 1.000.000 (20% = 200.000), Nonhalal 500.000 (0%)
    $this->actingAs($stafPengumpulan);
    $pnrPasca = Penerimaan::create([
        'tanggal' => '2026-12-10',
        'status' => 'draft',
        'muzakki_id' => $muzakki->id,
        'metode_bayar_id' => $transfer->id,
        'rekening_id' => $rekZakat->id,
        'petugas_id' => $stafPengumpulan->id,
        'created_by' => $stafPengumpulan->id,
    ]);
    PenerimaanItem::create(['penerimaan_id' => $pnrPasca->id, 'sumber_dana_id' => $sdZm->id, 'jumlah' => 10000000]);
    PenerimaanItem::create(['penerimaan_id' => $pnrPasca->id, 'sumber_dana_id' => $sdInfak->id, 'jumlah' => 1000000]);
    PenerimaanItem::create(['penerimaan_id' => $pnrPasca->id, 'sumber_dana_id' => $sdNonhalal->id, 'jumlah' => 500000]);
    app(FinalkanPenerimaan::class)->jalankan(['id' => $pnrPasca->id]);

    $jurnalPnr = Jurnal::with('details')->where('ref_tabel', 'penerimaan')->where('ref_id', $pnrPasca->id)->first();
    expect($jurnalPnr)->not->toBeNull()
        ->and($jurnalPnr->status)->toBe(Jurnal::STATUS_DRAFT)
        ->and($jurnalPnr->total_debit)->toBe(10000000 + 1250000 + 1000000 + 200000 + 500000)
        ->and($jurnalPnr->total_kredit)->toBe($jurnalPnr->total_debit);

    $kelompokNonhalalId = DanaKelompok::where('kode', 'NONHALAL')->value('id');
    $kelompokAmilId = DanaKelompok::where('kode', 'AMIL')->value('id');
    // Nonhalal 0% hak amil: hanya ada 1 baris debit kas dan 1 baris kredit penerimaan nonhalal
    expect($jurnalPnr->details->where('dana_kelompok_id', $kelompokNonhalalId)->sum('debit'))->toBe(500000)
        ->and($jurnalPnr->details->where('dana_kelompok_id', $kelompokAmilId)->sum('kredit'))->toBe(1250000 + 200000);

    // Sinkronkan cutover bersifat idempoten dan tidak memproses transaksi pra-cutover
    $this->actingAs($stafKeuangan);
    $hasilSinkron = app(SinkronkanJurnalCutover::class)->jalankan();
    expect($hasilSinkron['total'])->toBe(0);

    // 2. Penyaluran dicairkan pasca-cutover membuat jurnal otomatis
    $this->actingAs($stafDistribusi);
    $pny = Penyaluran::create([
        'nomor' => 'PNY/BAZNAS-CJR/2026/XII/0099',
        'tanggal' => '2026-12-11',
        'status' => 'disetujui',
        'mustahik_id' => $mustahik->id,
        'program_id' => $program->id,
        'sub_bidang' => 'pendistribusian',
        'metode_bayar_id' => $transfer->id,
        'rekening_id' => $rekZakat->id,
        'petugas_id' => $stafDistribusi->id,
        'created_by' => $stafDistribusi->id,
    ]);
    PenyaluranItem::create([
        'penyaluran_id' => $pny->id,
        'sumber_dana_id' => $sdZm->id,
        'asnaf_id' => $asnafFakir->id,
        'bentuk_bantuan_id' => $bentukUang->id,
        'jumlah' => 2000000,
    ]);
    app(CairkanPenyaluran::class)->jalankan(['id' => $pny->id]);

    $jurnalPny = Jurnal::where('ref_tabel', 'penyaluran')->where('ref_id', $pny->id)->first();
    expect($jurnalPny)->not->toBeNull()
        ->and($jurnalPny->status)->toBe(Jurnal::STATUS_DRAFT)
        ->and($jurnalPny->total_debit)->toBe(2000000);

    // 3. Pengeluaran kas final membuat jurnal otomatis; jika dibatalkan saat masih draft -> jurnal menjadi batal; jika sudah posted -> membuat jurnal balik
    $this->actingAs($stafKeuangan);
    $pgDraftJurnal = app(SimpanPengeluaranKas::class)->jalankan([
        'tanggal' => '2026-12-12',
        'jenis' => 'operasional',
        'uraian' => 'Beli perlengkapan kantor Desember',
        'penerima' => 'Toko Jaya',
        'dana_kelompok_id' => $kelompokAmilId,
        'metode_bayar_id' => $tunai->id,
        'coa_kas_id' => Coa::where('kode', '1101.01')->value('id'),
        'coa_lawan_id' => Coa::where('kode', '5501.02')->value('id'),
        'jumlah' => 350000,
    ]);
    $this->actingAs($kabag);
    app(SetujuiPengeluaranKas::class)->jalankan(['id' => $pgDraftJurnal->id]);
    $jurnalPg1 = Jurnal::where('ref_tabel', 'pengeluaran_kas')->where('ref_id', $pgDraftJurnal->id)->first();
    expect($jurnalPg1)->not->toBeNull()->and($jurnalPg1->status)->toBe(Jurnal::STATUS_DRAFT);

    // Pembatalan pengeluaran yang jurnalnya masih draft -> jurnal ikut batal
    app(BatalkanPengeluaranKas::class)->jalankan(['id' => $pgDraftJurnal->id, 'alasan_batal' => 'Batal pembelian']);
    expect($jurnalPg1->fresh()->status)->toBe(Jurnal::STATUS_BATAL);

    // Penerimaan yang jurnalnya sudah posted -> pembatalan penerimaan otomatis menerbitkan jurnal balik
    $this->actingAs($kabag);
    app(PostingJurnal::class)->jalankan(['id' => $jurnalPnr->id]);
    $this->actingAs($ketua);
    DB::table('pembatalan_penerimaan')->insert([
        'penerimaan_id' => $pnrPasca->id,
        'diminta_oleh' => $stafPengumpulan->id,
        'alasan' => 'Duplikasi input setoran',
        'status' => 'menunggu',
        'created_at' => now(),
        'updated_at' => now(),
    ]);
    $pembatalanId = (int) DB::table('pembatalan_penerimaan')->where('penerimaan_id', $pnrPasca->id)->value('id');
    app(SetujuiPembatalanPenerimaan::class)->jalankan([
        'pembatalan_id' => $pembatalanId,
        'keputusan' => 'disetujui',
        'catatan_penyetuju' => 'Disetujui pembatalan karena duplikasi input.',
    ]);

    $jurnalBalikPnr = Jurnal::where('jurnal_asal_id', $jurnalPnr->id)->first();
    expect($jurnalBalikPnr)->not->toBeNull()
        ->and($jurnalBalikPnr->sumber)->toBe(Jurnal::SUMBER_JURNAL_BALIK)
        ->and($jurnalBalikPnr->status)->toBe(Jurnal::STATUS_DRAFT);

    // Pembatalan penyaluran yang jurnalnya masih draft -> jurnal otomatis batal
    app(BatalkanPenyaluran::class)->jalankan(['id' => $pny->id, 'alasan' => 'Salah mustahik']);
    expect($jurnalPny->fresh()->status)->toBe(Jurnal::STATUS_BATAL);

    // 4. Penyusutan aset periode Desember menghasilkan jurnal otomatis
    $kategori = KategoriAset::whereNotNull('coa_beban_penyusutan_id')->firstOrFail();
    $kondisiBaik = KondisiAset::where('kode', 'BAIK')->firstOrFail();
    Aset::create([
        'nomor_aset' => 'AST-JRN-01',
        'nama' => 'Laptop Operasional BAZNAS',
        'kategori_aset_id' => $kategori->id,
        'kondisi_id' => $kondisiBaik->id,
        'lokasi' => 'Kantor BAZNAS Cianjur',
        'tanggal_perolehan' => '2026-01-01',
        'nilai_perolehan' => 12000000,
        'umur_ekonomis_bulan' => 48,
        'nilai_residu_persen' => 0,
        'status' => 'aktif',
        'created_by' => $stafKeuangan->id,
    ]);
    $this->actingAs($stafKeuangan);
    $periodeDes = PeriodeAkuntansi::firstOrCreate(
        ['tahun' => 2026, 'bulan' => 12],
        ['status' => PeriodeAkuntansi::STATUS_TERBUKA, 'created_by' => $stafKeuangan->id],
    );
    app(JalankanPenyusutanPeriode::class)->jalankan(['periode_id' => $periodeDes->id]);
    $jurnalSusut = Jurnal::where('ref_tabel', 'periode_penyusutan')->where('ref_id', $periodeDes->id)->first();
    expect($jurnalSusut)->not->toBeNull()
        ->and($jurnalSusut->total_debit)->toBe(250000);

    // 5. Selisih cash opname menghasilkan jurnal penyesuaian dan terhubung ke cash_opname.jurnal_penyesuaian_id
    $opname = app(SimpanCashOpname::class)->jalankan([
        'tanggal' => '2026-12-15',
        'jenis_kas' => 'kas_tunai',
        'coa_kas_id' => Coa::where('kode', '1101.01')->value('id'),
        'petugas_id' => $stafKeuangan->id,
        'saksi_id' => $kabag->id,
        'pecahan' => [
            ['pecahan' => 100000, 'jenis_uang' => 'kertas', 'jumlah_lembar' => 2],
        ],
        'catatan' => 'Selisih kas desember',
    ]);
    app(FinalkanCashOpname::class)->jalankan(['id' => $opname->id]);
    expect($opname->fresh()->selisih)->not->toBe(0);
    $jurnalOpname = app(BuatJurnalSelisihOpname::class)->jalankan(['cash_opname_id' => $opname->id]);
    expect($opname->fresh()->jurnal_penyesuaian_id)->toBe($jurnalOpname->id)
        ->and($jurnalOpname->ref_tabel)->toBe('cash_opname');
});

it('KEU-T05: Buku Besar dan Neraca Saldo hanya menghitung jurnal posted, ekspor PDF/Excel valid, dan RBAC + template jurnal berfungsi', function () {
    $pelayananMuzakki = User::factory()->create()->assignRole(['pelayanan_muzakki', 'amil']);
    $keuangan = User::factory()->create()->assignRole(['keuangan', 'amil']);
    $kabag = User::factory()->create()->assignRole(['kabag_pkp', 'amil']);
    $ketua = User::factory()->create()->assignRole(['ketua', 'amil']);

    // Peran luar keuangan ditolak
    $this->actingAs($pelayananMuzakki)
        ->get(route('pkp.keuangan.jurnal.index'))
        ->assertForbidden();

    // Template jurnal ter-seed (8 template) & bisa disimpan ulang oleh keuangan
    expect(TemplateJurnal::count())->toBeGreaterThanOrEqual(8);
    $template = TemplateJurnal::where('kode', 'TMPL-PENERIMAAN-ZIS')->firstOrFail();
    $this->actingAs($keuangan)
        ->post(route('pkp.keuangan.jurnal.template.simpan'), [
            'id' => $template->id,
            'kode' => $template->kode,
            'nama' => $template->nama,
            'jenis_transaksi' => $template->jenis_transaksi,
            'dana_kelompok_id' => $template->dana_kelompok_id,
            'keterangan' => $template->keterangan,
            'aktif' => true,
            'baris' => $template->baris->map(fn ($b) => [
                'posisi' => $b->posisi,
                'coa_id' => $b->coa_id,
                'sumber_akun' => $b->sumber_akun,
                'keterangan_baris' => $b->keterangan_baris,
            ])->all(),
        ])
        ->assertRedirect();

    // Buat 1 jurnal posted + 1 jurnal draft -> Buku Besar & Neraca Saldo hanya menghitung yang posted
    $coaKas = Coa::where('kode', '1101.01')->firstOrFail();
    $coaModal = Coa::where('kode', '3101')->firstOrFail();
    $kelompokZakat = DanaKelompok::where('kode', 'ZAKAT')->firstOrFail();

    $this->actingAs($keuangan);
    $jPosted = app(SimpanJurnalManual::class)->jalankan([
        'tanggal' => '2026-12-10',
        'keterangan' => 'Setoran kas awal posted',
        'detail' => [
            ['coa_id' => $coaKas->id, 'dana_kelompok_id' => $kelompokZakat->id, 'debit' => 3000000, 'kredit' => 0],
            ['coa_id' => $coaModal->id, 'dana_kelompok_id' => $kelompokZakat->id, 'debit' => 0, 'kredit' => 3000000],
        ],
    ]);
    $jDraft = app(SimpanJurnalManual::class)->jalankan([
        'tanggal' => '2026-12-11',
        'keterangan' => 'Setoran draft belum diposting',
        'detail' => [
            ['coa_id' => $coaKas->id, 'dana_kelompok_id' => $kelompokZakat->id, 'debit' => 9000000, 'kredit' => 0],
            ['coa_id' => $coaModal->id, 'dana_kelompok_id' => $kelompokZakat->id, 'debit' => 0, 'kredit' => 9000000],
        ],
    ]);

    $this->actingAs($kabag);
    app(PostingJurnal::class)->jalankan(['id' => $jPosted->id]);

    $service = app(BukuBesarService::class);
    $bb = $service->ambilBukuBesar($coaKas->id, '2026-12-01', '2026-12-31');
    expect($bb['saldo_akhir'])->toBe(3000000)
        ->and($bb['total_debit'])->toBe(3000000)
        ->and(count($bb['mutasi']))->toBe(1)
        ->and($jDraft->status)->toBe(Jurnal::STATUS_DRAFT);

    $ns = $service->ambilNeracaSaldo('2026-12-01', '2026-12-31');
    expect($ns['total']['saldo_akhir_debit'])->toBe($ns['total']['saldo_akhir_kredit'])
        ->and($ns['total']['saldo_akhir_debit'])->toBe(3000000);

    // Halaman Inertia & ekspor PDF / Excel
    $this->actingAs($ketua)
        ->get(route('pkp.keuangan.jurnal.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->component('pkp/keuangan/jurnal/index'));

    $this->actingAs($ketua)
        ->get(route('pkp.keuangan.buku-besar.index', [
            'coa_id' => $coaKas->id,
            'tanggal_awal' => '2026-12-01',
            'tanggal_akhir' => '2026-12-31',
        ]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('pkp/keuangan/buku-besar/index')
            ->where('buku_besar.saldo_akhir', 3000000));

    $pdfJurnal = $this->actingAs($ketua)->get(route('pkp.keuangan.jurnal.pdf', $jPosted->id))->assertOk();
    expect($pdfJurnal->headers->get('content-type'))->toContain('application/pdf');

    $pdfBb = $this->actingAs($ketua)->get(route('pkp.keuangan.buku-besar.pdf', [
        'tab' => 'neraca_saldo',
        'tanggal_awal' => '2026-12-01',
        'tanggal_akhir' => '2026-12-31',
    ]))->assertOk();
    expect($pdfBb->headers->get('content-type'))->toContain('application/pdf');

    $excelBb = $this->actingAs($ketua)->get(route('pkp.keuangan.buku-besar.excel', [
        'tab' => 'buku_besar',
        'coa_id' => $coaKas->id,
        'tanggal_awal' => '2026-12-01',
        'tanggal_akhir' => '2026-12-31',
    ]))->assertOk();
    expect($excelBb->headers->get('content-type'))->toContain('spreadsheetml');
});
