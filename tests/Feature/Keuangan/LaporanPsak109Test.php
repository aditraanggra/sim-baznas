<?php

use App\Actions\Distribusi\CairkanPenyaluran;
use App\Actions\Keuangan\ArsipkanLaporanKeuangan;
use App\Actions\Keuangan\BuatJurnalSelisihOpname;
use App\Actions\Keuangan\BuatRevisiLaporanKeuangan;
use App\Actions\Keuangan\FinalkanCashOpname;
use App\Actions\Keuangan\PostingJurnal;
use App\Actions\Keuangan\PostingMassalJurnal;
use App\Actions\Keuangan\SahkanLaporanKeuangan;
use App\Actions\Keuangan\SetujuiPengeluaranKas;
use App\Actions\Keuangan\SimpanCashOpname;
use App\Actions\Keuangan\SimpanJurnalSaldoAwal;
use App\Actions\Keuangan\SimpanLaporanKeuangan;
use App\Actions\Keuangan\SimpanPengaturanKeuangan;
use App\Actions\Keuangan\SimpanPengeluaranKas;
use App\Actions\Pengumpulan\FinalkanPenerimaan;
use App\Actions\Umum\JalankanPenyusutanPeriode;
use App\Models\Aset;
use App\Models\Asnaf;
use App\Models\BentukBantuan;
use App\Models\Coa;
use App\Models\DanaKelompok;
use App\Models\DokumenArsip;
use App\Models\JenisDana;
use App\Models\Jurnal;
use App\Models\KategoriAset;
use App\Models\KondisiAset;
use App\Models\LaporanKeuangan;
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
use App\Models\User;
use App\Services\Keuangan\LaporanPsak109Service;
use Database\Seeders\AsetMasterSeeder;
use Database\Seeders\BidangSeeder;
use Database\Seeders\CoaPsak109Seeder;
use Database\Seeders\KategoriDokumenSeeder;
use Database\Seeders\MasterDanaSeeder;
use Database\Seeders\MasterOperasionalSeeder;
use Database\Seeders\PeranSeeder;
use Database\Seeders\TemplateJurnalSeeder;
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
        KategoriDokumenSeeder::class,
        CoaPsak109Seeder::class,
        TemplateJurnalSeeder::class,
    ]);
});

/**
 * Helper menyusun transaksi lengkap dalam periode 2026:
 * Saldo Awal + Penerimaan (Zakat/Infak/DSKL/CSR/Nonhalal) + Penyaluran + Pengeluaran Kas + Penyusutan Aset + Selisih Cash Opname.
 *
 * @return array{keuangan: User, kabag: User, ketua: User, muzakki: Muzakki, kas_id: int}
 */
function siapkanSkenarioTransaksiLengkap(): array
{
    $keuangan = User::factory()->create()->assignRole(['keuangan', 'amil']);
    $kabag = User::factory()->create()->assignRole(['kabag_pkp', 'amil']);
    $ketua = User::factory()->create()->assignRole(['ketua', 'amil']);
    $pengumpul = User::factory()->create()->assignRole(['pelayanan_muzakki', 'amil']);
    $penyalur = User::factory()->create()->assignRole(['staf_pendistribusian', 'amil']);

    $coaKasTunai = Coa::where('kode', '1101.01')->firstOrFail();
    $coaBankZakat = Coa::where('kode', '1101.02')->firstOrFail();
    $coaAsetElk = Coa::where('kode', '1201.02')->firstOrFail();
    $coaSaldoZakat = Coa::where('kode', '3101')->firstOrFail();
    $coaSaldoAmil = Coa::where('kode', '3501')->firstOrFail();
    $coaBebanAtk = Coa::where('kode', '5501.02')->firstOrFail();

    $kelompokZakat = DanaKelompok::where('kode', 'ZAKAT')->firstOrFail();
    $kelompokAmil = DanaKelompok::where('kode', 'AMIL')->firstOrFail();
    $kelompokNonhalal = DanaKelompok::where('kode', 'NONHALAL')->firstOrFail();
    $jenisInfak = JenisDana::where('kode', 'INFAK')->firstOrFail();

    $sdZm = SumberDana::where('kode', 'ZM')->firstOrFail();
    $sdInfak = SumberDana::where('kode', 'IFTT')->firstOrFail();
    $sdFdy = SumberDana::where('kode', 'FDY')->firstOrFail();
    $sdCsr = SumberDana::where('kode', 'CSR')->firstOrFail();
    $sdNonhalal = SumberDana::updateOrCreate(
        ['kode' => 'NONHALAL'],
        [
            'nama' => 'Jasa Giro Nonhalal',
            'jenis_dana_id' => $jenisInfak->id,
            'dana_kelompok_id' => $kelompokNonhalal->id,
            'terikat' => false,
            'aktif' => true,
            'coa_penerimaan_id' => Coa::where('kode', '4601.01')->value('id'),
            'coa_penyaluran_id' => Coa::where('kode', '5601.01')->value('id'),
        ],
    );
    SaldoDanaPengaturan::updateOrCreate(
        ['sumber_dana_id' => $sdNonhalal->id],
        ['persen_amil_bp' => 2000, 'saldo_awal' => 0],
    );

    $tunai = MetodeBayar::where('kode', 'TUNAI')->firstOrFail();
    $transfer = MetodeBayar::where('kode', 'TRANSFER')->firstOrFail();
    $rekZakat = RekeningBank::where('no_rekening', '0000000001')->firstOrFail();
    $asnafFakir = Asnaf::where('kode', 'FAKIR')->firstOrFail();
    $bentukUang = BentukBantuan::where('kode', 'UANG')->firstOrFail();
    $program = Program::firstOrFail();

    $muzakki = Muzakki::create(['kode' => 'MZK-PSAK-1', 'jenis' => 'perorangan', 'nama' => 'H. Sulaiman', 'created_by' => $keuangan->id]);
    $mustahik = Mustahik::create(['kode' => 'MST-PSAK-1', 'jenis' => 'perorangan', 'nama' => 'Bapak Hasan', 'created_by' => $keuangan->id]);

    // Aktifkan cutover = 2026-12-01
    test()->actingAs($kabag);
    app(SimpanPengaturanKeuangan::class)->jalankan([
        'tanggal_cutover' => '2026-12-01',
        'tahun_buku_aktif' => 2026,
        'coa_kas_tunai_id' => $coaKasTunai->id,
        'coa_piutang_default_id' => Coa::where('kode', '1102.01')->value('id'),
        'coa_hak_amil_terima_id' => Coa::where('kode', '4501.01')->value('id'),
        'coa_selisih_kas_lebih_id' => Coa::where('kode', '4501.09')->value('id'),
        'coa_selisih_kas_kurang_id' => Coa::where('kode', '5501.09')->value('id'),
    ]);

    // 1. Jurnal Saldo Awal 2026-12-01 (Kas Bank Zakat + Aset Elektronik vs Saldo Dana Zakat + Saldo Dana Amil)
    test()->actingAs($keuangan);
    $jsa = app(SimpanJurnalSaldoAwal::class)->jalankan([
        'tanggal' => '2026-12-01',
        'keterangan' => 'Saldo awal cutover Desember 2026',
        'detail' => [
            ['coa_id' => $coaBankZakat->id, 'dana_kelompok_id' => $kelompokZakat->id, 'debit' => 5000000, 'kredit' => 0],
            ['coa_id' => $coaAsetElk->id, 'dana_kelompok_id' => $kelompokAmil->id, 'debit' => 12000000, 'kredit' => 0],
            ['coa_id' => $coaSaldoZakat->id, 'dana_kelompok_id' => $kelompokZakat->id, 'debit' => 0, 'kredit' => 5000000],
            ['coa_id' => $coaSaldoAmil->id, 'dana_kelompok_id' => $kelompokAmil->id, 'debit' => 0, 'kredit' => 12000000],
        ],
    ]);

    // 2. Penerimaan Zakat 10.000.000, Infak 2.000.000, DSKL Fidyah 1.000.000, CSR 3.000.000, Nonhalal 400.000
    test()->actingAs($pengumpul);
    $pnr = Penerimaan::create([
        'tanggal' => '2026-12-05',
        'status' => 'draft',
        'muzakki_id' => $muzakki->id,
        'metode_bayar_id' => $transfer->id,
        'rekening_id' => $rekZakat->id,
        'petugas_id' => $pengumpul->id,
        'created_by' => $pengumpul->id,
    ]);
    PenerimaanItem::create(['penerimaan_id' => $pnr->id, 'sumber_dana_id' => $sdZm->id, 'jumlah' => 10000000]);
    PenerimaanItem::create(['penerimaan_id' => $pnr->id, 'sumber_dana_id' => $sdInfak->id, 'jumlah' => 2000000]);
    PenerimaanItem::create(['penerimaan_id' => $pnr->id, 'sumber_dana_id' => $sdFdy->id, 'jumlah' => 1000000]);
    PenerimaanItem::create(['penerimaan_id' => $pnr->id, 'sumber_dana_id' => $sdCsr->id, 'jumlah' => 3000000]);
    PenerimaanItem::create(['penerimaan_id' => $pnr->id, 'sumber_dana_id' => $sdNonhalal->id, 'jumlah' => 400000]);
    app(FinalkanPenerimaan::class)->jalankan(['id' => $pnr->id]);

    // 3. Penyaluran Zakat 2.500.000
    test()->actingAs($penyalur);
    $pny = Penyaluran::create([
        'nomor' => 'PNY/BAZNAS-CJR/2026/XII/0123',
        'tanggal' => '2026-12-08',
        'status' => 'disetujui',
        'mustahik_id' => $mustahik->id,
        'program_id' => $program->id,
        'sub_bidang' => 'pendistribusian',
        'metode_bayar_id' => $transfer->id,
        'rekening_id' => $rekZakat->id,
        'petugas_id' => $penyalur->id,
        'created_by' => $penyalur->id,
    ]);
    PenyaluranItem::create([
        'penyaluran_id' => $pny->id,
        'sumber_dana_id' => $sdZm->id,
        'asnaf_id' => $asnafFakir->id,
        'bentuk_bantuan_id' => $bentukUang->id,
        'jumlah' => 2500000,
    ]);
    app(CairkanPenyaluran::class)->jalankan(['id' => $pny->id]);

    // 4. Pengeluaran Kas Operasional Amil 600.000
    test()->actingAs($keuangan);
    $pg = app(SimpanPengeluaranKas::class)->jalankan([
        'tanggal' => '2026-12-10',
        'jenis' => 'operasional',
        'uraian' => 'Belanja operasional kantor Desember',
        'penerima' => 'Toko ATK Cianjur',
        'dana_kelompok_id' => $kelompokAmil->id,
        'metode_bayar_id' => $tunai->id,
        'coa_kas_id' => $coaKasTunai->id,
        'coa_lawan_id' => $coaBebanAtk->id,
        'jumlah' => 600000,
    ]);
    test()->actingAs($kabag);
    app(SetujuiPengeluaranKas::class)->jalankan(['id' => $pg->id]);

    // 5. Penyusutan Aset Desember = 250.000
    $kategori = KategoriAset::where('kode', 'ELK')->firstOrFail();
    $kondisiBaik = KondisiAset::where('kode', 'BAIK')->firstOrFail();
    Aset::create([
        'nomor_aset' => 'AST-PSAK-01',
        'nama' => 'Server Kantor BAZNAS',
        'kategori_aset_id' => $kategori->id,
        'kondisi_id' => $kondisiBaik->id,
        'lokasi' => 'Ruang IT',
        'tanggal_perolehan' => '2026-01-01',
        'nilai_perolehan' => 12000000,
        'umur_ekonomis_bulan' => 48,
        'nilai_residu_persen' => 0,
        'status' => 'aktif',
        'created_by' => $keuangan->id,
    ]);
    test()->actingAs($keuangan);
    $periodeDes = PeriodeAkuntansi::firstOrCreate(
        ['tahun' => 2026, 'bulan' => 12],
        ['status' => PeriodeAkuntansi::STATUS_TERBUKA, 'created_by' => $keuangan->id],
    );
    app(JalankanPenyusutanPeriode::class)->jalankan(['periode_id' => $periodeDes->id]);

    // 6. Cash Opname menghasilkan selisih lebih Rp 100.000 (fisik -500.000? Tidak, fisik Rp 0 setelah kas keluar -600.000 -> fisik 100.000, saldo buku -600.000 -> selisih +700.000)
    $opname = app(SimpanCashOpname::class)->jalankan([
        'tanggal' => '2026-12-15',
        'jenis_kas' => 'kas_tunai',
        'coa_kas_id' => $coaKasTunai->id,
        'petugas_id' => $keuangan->id,
        'saksi_id' => $kabag->id,
        'pecahan' => [
            ['pecahan' => 100000, 'jenis_uang' => 'kertas', 'jumlah_lembar' => 1],
        ],
        'catatan' => 'Selisih kas akhir Desember',
    ]);
    app(FinalkanCashOpname::class)->jalankan(['id' => $opname->id]);
    app(BuatJurnalSelisihOpname::class)->jalankan(['cash_opname_id' => $opname->id]);

    // Posting seluruh draft melalui Ketua (berbeda dari pembuat semua draft)
    $draftIds = Jurnal::where('status', Jurnal::STATUS_DRAFT)->pluck('id')->all();
    test()->actingAs($ketua);
    app(PostingMassalJurnal::class)->jalankan(['jurnal_ids' => $draftIds]);

    expect(Jurnal::where('status', Jurnal::STATUS_DRAFT)->count())->toBe(0);

    return [
        'keuangan' => $keuangan,
        'kabag' => $kabag,
        'ketua' => $ketua,
        'muzakki' => $muzakki,
        'kas_id' => $coaKasTunai->id,
    ];
}

it('KEU-VAL-1, KEU-VAL-2 & KEU-VAL-3: laporan 5 komponen PSAK 109 seimbang persis hingga satuan rupiah pada mode 6 kelompok dan 4 kelompok ringkas', function () {
    siapkanSkenarioTransaksiLengkap();

    $service = app(LaporanPsak109Service::class);
    $hasil6 = $service->hitung(2026, 1, 12, LaporanKeuangan::MODE_LENGKAP_6);

    $val1 = collect($hasil6['validasi'])->firstWhere('id', 'KEU-VAL-1');
    $val2 = collect($hasil6['validasi'])->firstWhere('id', 'KEU-VAL-2');
    $val3 = collect($hasil6['validasi'])->firstWhere('id', 'KEU-VAL-3');

    // KEU-VAL-1: Total Aset === Liabilitas + Saldo Dana
    expect($val1['lulus'])->toBeTrue()
        ->and($val1['selisih'])->toBe(0)
        ->and($hasil6['posisi_keuangan']['total_aset'])->toBe($hasil6['posisi_keuangan']['total_liabilitas_dan_saldo_dana']);

    // KEU-VAL-2: Saldo Akhir tiap kelompok di Perubahan Dana === Saldo Dana di Posisi Keuangan
    expect($val2['lulus'])->toBeTrue()
        ->and($val2['selisih'])->toBe(0);
    foreach (['ZAKAT', 'INFAK', 'DSKL', 'CSR', 'AMIL', 'NONHALAL'] as $kode) {
        expect($hasil6['perubahan_dana']['kolom'][$kode]['saldo_akhir'])
            ->toBe($hasil6['posisi_keuangan']['saldo_dana_per_kelompok'][$kode]);
    }

    // KEU-VAL-3: Kas Akhir di Laporan Arus Kas === Total Kas & Bank di Posisi Keuangan
    expect($val3['lulus'])->toBeTrue()
        ->and($val3['selisih'])->toBe(0)
        ->and($hasil6['arus_kas']['kas_akhir'])->toBe($hasil6['posisi_keuangan']['total_kas_dan_setara_kas']);

    // Penyusutan aset tercatat di komponen Aset Kelolaan & mengurangi nilai buku neto (12.000.000 - 250.000 = 11.750.000)
    expect($hasil6['posisi_keuangan']['aset_tidak_lancar']['total_neto'])->toBe(11750000);

    // Toggle 4 kelompok ringkas PSAK 109: DSKL + CSR teragregasi ke INFAK; Nonhalal tetap terpisah dengan Hak Amil = 0
    $hasil4 = $service->hitung(2026, 1, 12, LaporanKeuangan::MODE_RINGKAS_PSAK_4);
    expect(array_keys($hasil4['perubahan_dana']['kolom']))->toBe(['ZAKAT', 'INFAK', 'AMIL', 'NONHALAL']);

    $infakGabungExpected = $hasil6['perubahan_dana']['kolom']['INFAK']['saldo_akhir']
        + $hasil6['perubahan_dana']['kolom']['DSKL']['saldo_akhir']
        + $hasil6['perubahan_dana']['kolom']['CSR']['saldo_akhir'];

    expect($hasil4['perubahan_dana']['kolom']['INFAK']['saldo_akhir'])->toBe($infakGabungExpected)
        ->and($hasil4['perubahan_dana']['kolom']['NONHALAL']['penerimaan'])->toBe(400000)
        ->and($hasil4['perubahan_dana']['kolom']['NONHALAL']['bagian_amil_keluar'])->toBe(0)
        ->and(collect($hasil4['validasi'])->every('lulus', true))->toBeTrue();
});

it('KEU-BR-07: pengesahan ditolak bila masih ada jurnal draft di periode laporan, berhasil dengan Maker-Checker mengunci snapshot, terbit ke dokumen_arsip, revisi versi, dan verifikasi QR publik', function () {
    $ctx = siapkanSkenarioTransaksiLengkap();

    $this->actingAs($ctx['keuangan']);
    $laporan = app(SimpanLaporanKeuangan::class)->jalankan([
        'judul' => 'Laporan Keuangan Tahunan PSAK 109 2026',
        'tahun' => 2026,
        'jenis_periode' => 'tahunan',
        'bulan_awal' => 1,
        'bulan_akhir' => 12,
        'status_audit' => 'unaudited',
        'mode_kelompok' => 'lengkap_6',
        'narasi_calk' => [
            'catatan_tambahan' => 'Catatan audit internal BAZNAS Cianjur 2026.',
        ],
    ]);

    expect($laporan->status)->toBe(LaporanKeuangan::STATUS_DRAFT)
        ->and($laporan->snapshot_data)->toBeNull()
        ->and(fn () => $laporan->delete())->toThrow(LogicException::class);

    // QR publik menolak laporan yang masih berstatus draft
    $this->get(route('publik.verifikasi-laporan-keuangan', $laporan->uuid))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('publik/verifikasi-laporan-keuangan')
            ->where('ditemukan', false));

    // Munculkan 1 jurnal draft di Desember -> KEU-BR-07 wajib menolak pengesahan
    $pnrDraft = Penerimaan::create([
        'tanggal' => '2026-12-20',
        'status' => 'draft',
        'muzakki_id' => $ctx['muzakki']->id,
        'metode_bayar_id' => MetodeBayar::where('kode', 'TUNAI')->value('id'),
        'petugas_id' => $ctx['keuangan']->id,
        'created_by' => $ctx['keuangan']->id,
    ]);
    PenerimaanItem::create([
        'penerimaan_id' => $pnrDraft->id,
        'sumber_dana_id' => SumberDana::where('kode', 'ZM')->value('id'),
        'jumlah' => 500000,
    ]);
    app(FinalkanPenerimaan::class)->jalankan(['id' => $pnrDraft->id]);

    expect(Jurnal::where('status', Jurnal::STATUS_DRAFT)->count())->toBe(1);

    $this->actingAs($ctx['kabag']);
    expect(fn () => app(SahkanLaporanKeuangan::class)->jalankan([
        'id' => $laporan->id,
        'catatan_pengesahan' => 'Coba sahkan saat masih ada draft.',
    ]))->toThrow(ValidationException::class);

    // Posting jurnal draft tersebut oleh Ketua -> lalu sahkan oleh Kabag (berbeda dari pembuat draft laporan: keuangan)
    $jurnalSisa = Jurnal::where('status', Jurnal::STATUS_DRAFT)->firstOrFail();
    $this->actingAs($ctx['ketua']);
    app(PostingJurnal::class)->jalankan(['id' => $jurnalSisa->id]);

    // Pembuat laporan mencoba mengesahkan sendiri (sekalipun berwenang jika role kabag) -> Maker-Checker tolak
    $this->actingAs($ctx['keuangan'])
        ->post(route('pkp.keuangan.laporan.sahkan', $laporan->id))
        ->assertForbidden();

    $this->actingAs($ctx['kabag']);
    $disahkan = app(SahkanLaporanKeuangan::class)->jalankan([
        'id' => $laporan->id,
        'catatan_pengesahan' => 'Disahkan lengkap setelah seluruh jurnal posted.',
    ]);

    expect($disahkan->status)->toBe(LaporanKeuangan::STATUS_DISAHKAN)
        ->and($disahkan->snapshot_data)->not->toBeNull()
        ->and($disahkan->berkas_pdf_id)->not->toBeNull()
        ->and($disahkan->dokumen_arsip_id)->not->toBeNull();

    $arsip = DokumenArsip::with('kategori')->findOrFail($disahkan->dokumen_arsip_id);
    expect($arsip->status)->toBe(DokumenArsip::STATUS_DISAHKAN)
        ->and($arsip->kategori->kode)->toBe('LAP_KEU_UNAUDITED');

    // QR publik sekarang menampilkan verifikasi sah
    $this->get(route('publik.verifikasi-laporan-keuangan', $disahkan->uuid))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('publik/verifikasi-laporan-keuangan')
            ->where('ditemukan', true)
            ->where('data.nomor', $disahkan->nomor)
            ->where('data.status', 'disahkan'));

    // Revisi versi 2 -> saat versi 2 disahkan, versi 1 otomatis digantikan
    $this->actingAs($ctx['keuangan']);
    $v2 = app(BuatRevisiLaporanKeuangan::class)->jalankan([
        'id' => $disahkan->id,
        'alasan' => 'Pembaruan opini audit eksternal',
    ]);
    expect($v2->versi)->toBe(2)
        ->and($v2->induk_versi_id)->toBe($disahkan->id)
        ->and($v2->status)->toBe(LaporanKeuangan::STATUS_DRAFT);

    $this->actingAs($ctx['ketua']);
    $v2Sah = app(SahkanLaporanKeuangan::class)->jalankan([
        'id' => $v2->id,
        'catatan_pengesahan' => 'Pengesahan revisi versi 2',
    ]);
    expect($v2Sah->status)->toBe(LaporanKeuangan::STATUS_DISAHKAN)
        ->and($disahkan->fresh()->status)->toBe(LaporanKeuangan::STATUS_DIGANTIKAN);

    // Versi lama berstatus digantikan dapat diarsipkan
    $this->actingAs($ctx['keuangan']);
    $v1Arsip = app(ArsipkanLaporanKeuangan::class)->jalankan([
        'id' => $disahkan->id,
        'alasan' => 'Telah digantikan oleh versi 2 yang sudah disahkan.',
    ]);
    expect($v1Arsip->status)->toBe(LaporanKeuangan::STATUS_ARSIP);
});

it('KEU-T06: dasbor keuangan dan ekspor PDF/Excel laporan PSAK 109 berfungsi sesuai RBAC termasuk kompatibilitas pimpinan legacy', function () {
    $ctx = siapkanSkenarioTransaksiLengkap();
    $pimpinanLegacy = User::factory()->create()->assignRole('pimpinan');
    $pelayananMuzakki = User::factory()->create()->assignRole(['pelayanan_muzakki', 'amil']);

    $this->actingAs($ctx['keuangan'])
        ->get(route('pkp.keuangan'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->component('pkp/keuangan/dasbor'));

    $this->actingAs($pimpinanLegacy)
        ->get(route('pkp.keuangan'))
        ->assertOk();

    $this->actingAs($pelayananMuzakki)
        ->get(route('pkp.keuangan'))
        ->assertForbidden();

    $this->actingAs($ctx['keuangan']);
    $laporan = app(SimpanLaporanKeuangan::class)->jalankan([
        'judul' => 'Laporan Ekspor PDF dan Excel 2026',
        'tahun' => 2026,
        'jenis_periode' => 'tahunan',
        'bulan_awal' => 1,
        'bulan_akhir' => 12,
        'status_audit' => 'audited',
        'mode_kelompok' => 'lengkap_6',
    ]);

    $this->actingAs($ctx['ketua'])
        ->get(route('pkp.keuangan.laporan.show', $laporan->id))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('pkp/keuangan/laporan/show')
            ->where('laporan.status_audit', 'audited'));

    $pdf = $this->actingAs($ctx['ketua'])->get(route('pkp.keuangan.laporan.pdf', $laporan->id))->assertOk();
    expect($pdf->headers->get('content-type'))->toContain('application/pdf');

    $excel = $this->actingAs($ctx['ketua'])->get(route('pkp.keuangan.laporan.excel', [
        'laporan' => $laporan->id,
        'mode_kelompok' => 'ringkas_psak_4',
    ]))->assertOk();
    expect($excel->headers->get('content-type'))->toContain('spreadsheetml');
});
