<?php

use App\Actions\Distribusi\BuatPermohonan;
use App\Actions\Distribusi\ProsesLangkahPermohonan;
use App\Actions\Keuangan\SetujuiPengeluaranKas;
use App\Actions\Keuangan\SimpanCashOpname;
use App\Actions\Keuangan\SimpanPengeluaranKas;
use App\Actions\Pengumpulan\FinalkanPenerimaan;
use App\Actions\Umum\CatatAset;
use App\Actions\Umum\SimpanKategoriAset;
use App\Models\Aset;
use App\Models\Asnaf;
use App\Models\Coa;
use App\Models\DanaKelompok;
use App\Models\Desa;
use App\Models\Jurnal;
use App\Models\KeuanganPengaturan;
use App\Models\KondisiAset;
use App\Models\LaporanKeuangan;
use App\Models\MetodeBayar;
use App\Models\Muzakki;
use App\Models\Penerimaan;
use App\Models\PenerimaanItem;
use App\Models\PengeluaranKas;
use App\Models\PeriodeAkuntansi;
use App\Models\Program;
use App\Models\RekeningBank;
use App\Models\SumberDana;
use App\Models\User;
use App\Services\FiturService;
use Database\Seeders\AsetMasterSeeder;
use Database\Seeders\BidangSeeder;
use Database\Seeders\CoaPsak109Seeder;
use Database\Seeders\MasterDanaSeeder;
use Database\Seeders\MasterOperasionalSeeder;
use Database\Seeders\PeranSeeder;
use Database\Seeders\WilayahSeeder;
use Illuminate\Validation\ValidationException;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function (): void {
    $this->seed([
        PeranSeeder::class,
        BidangSeeder::class,
        WilayahSeeder::class,
        MasterDanaSeeder::class,
        MasterOperasionalSeeder::class,
        AsetMasterSeeder::class,
        CoaPsak109Seeder::class,
    ]);
});

it('default feature flag akuntansi_psak109 dan penyusutan_aset bernilai false', function (): void {
    expect(FiturService::akuntansiAktif())->toBeFalse()
        ->and(FiturService::penyusutanAsetAktif())->toBeFalse()
        ->and(FiturService::semua())->toBe([
            'akuntansi_psak109' => false,
            'penyusutan_aset' => false,
        ]);
});

it('memblokir rute COA, Jurnal, Buku Besar, Laporan PSAK 109, dan Penyusutan Aset dengan 404 untuk semua peran berwenang', function (): void {
    $admin = User::factory()->create(['status' => 'aktif'])->assignRole(['admin', 'amil']);
    $keuangan = User::factory()->create(['status' => 'aktif'])->assignRole(['keuangan', 'amil']);
    $kabagSau = User::factory()->create(['status' => 'aktif'])->assignRole(['kabag_sau', 'amil']);

    $coaKasTunai = Coa::where('kode', '1101.01')->firstOrFail();

    $this->actingAs($keuangan);
    $opname = app(SimpanCashOpname::class)->jalankan([
        'tanggal' => '2026-12-10',
        'jenis_kas' => 'kas_tunai',
        'petugas_id' => $keuangan->id,
        'saksi_id' => $admin->id,
        'pecahan' => [['pecahan' => 100000, 'jenis_uang' => 'kertas', 'jumlah_lembar' => 1]],
    ]);

    foreach ([$admin, $keuangan] as $aktor) {
        $this->actingAs($aktor)->get(route('pkp.keuangan.coa.index'))->assertNotFound();
        $this->actingAs($aktor)->get(route('pkp.keuangan.coa.template-impor'))->assertNotFound();
        $this->actingAs($aktor)->get(route('pkp.keuangan.jurnal.index'))->assertNotFound();
        $this->actingAs($aktor)->get(route('pkp.keuangan.jurnal.template'))->assertNotFound();
        $this->actingAs($aktor)->get(route('pkp.keuangan.jurnal.create'))->assertNotFound();
        $this->actingAs($aktor)->get(route('pkp.keuangan.buku-besar.index'))->assertNotFound();
        $this->actingAs($aktor)->get(route('pkp.keuangan.laporan.index'))->assertNotFound();
        $this->actingAs($aktor)->post(route('pkp.keuangan.cash-opname.jurnal-selisih', $opname->id))->assertNotFound();
    }

    foreach ([$admin, $kabagSau] as $aktor) {
        $this->actingAs($aktor)->get(route('umum.aset.penyusutan.index'))->assertNotFound();
        $this->actingAs($aktor)->post(route('umum.aset.penyusutan.periode.store'), ['tahun' => 2026, 'bulan' => 12])->assertNotFound();
    }

    expect($opname->coa_kas_id)->toBe($coaKasTunai->id);
});

it('tetap membuka rute operasional keuangan, posisi keuangan, aset, dan verifikasi publik laporan keuangan', function (): void {
    $keuangan = User::factory()->create(['status' => 'aktif'])->assignRole(['keuangan', 'amil']);
    $kabagSau = User::factory()->create(['status' => 'aktif'])->assignRole(['kabag_sau', 'amil']);

    $this->actingAs($keuangan)
        ->get(route('pkp.keuangan'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('fitur.akuntansi_psak109', false)
            ->where('fitur.penyusutan_aset', false)
            ->where('ringkasan.mode_akuntansi', false));

    $this->actingAs($keuangan)->get(route('pkp.keuangan.bku.index'))->assertOk();
    $this->actingAs($keuangan)->get(route('pkp.keuangan.pengeluaran.index'))->assertOk();
    $this->actingAs($keuangan)->get(route('pkp.keuangan.cash-opname.index'))->assertOk();
    $this->actingAs($keuangan)->get(route('pkp.keuangan.rekap-rekening.index'))->assertOk();
    $this->actingAs($keuangan)->get(route('pkp.keuangan.posisi.format-cetak'))->assertOk();
    $this->actingAs($keuangan)->get(route('pkp.keuangan.posisi.saldo-rekening'))->assertOk();

    $this->actingAs($kabagSau)
        ->get(route('umum.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('fitur.penyusutan_aset', false)
            ->where('ringkasan_aset.periode_terakhir', null));

    $this->actingAs($kabagSau)->get(route('umum.aset.index'))->assertOk();

    $laporanLama = LaporanKeuangan::create([
        'nomor' => 'LPK/TEST/2026/001',
        'judul' => 'Laporan Keuangan Historis',
        'tahun' => 2026,
        'jenis_periode' => LaporanKeuangan::JENIS_TAHUNAN,
        'bulan_awal' => 1,
        'bulan_akhir' => 12,
        'periode_label' => 'Tahun 2026',
        'status_audit' => LaporanKeuangan::AUDIT_UNAUDITED,
        'mode_kelompok' => LaporanKeuangan::MODE_LENGKAP_6,
        'status' => LaporanKeuangan::STATUS_DISAHKAN,
        'versi' => 1,
        'disahkan_oleh' => $keuangan->id,
        'disahkan_at' => now(),
        'snapshot_data' => ['posisi_keuangan' => ['total_aset' => 1000000, 'total_saldo_dana' => 1000000]],
        'created_by' => $keuangan->id,
    ]);

    $this->get(route('publik.verifikasi-laporan-keuangan', $laporanLama->uuid))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('publik/verifikasi-laporan-keuangan')
            ->where('ditemukan', true));
});

it('mengisi COA otomatis untuk semua jenis pengeluaran kas, cash opname, dan menyimpan kategori aset tanpa umur ekonomis', function (): void {
    $keuangan = User::factory()->create(['status' => 'aktif'])->assignRole(['keuangan', 'amil']);
    $kabagPkp = User::factory()->create(['status' => 'aktif'])->assignRole(['kabag_pkp', 'amil']);
    $kabagSau = User::factory()->create(['status' => 'aktif'])->assignRole(['kabag_sau', 'amil']);

    $kelompokAmil = DanaKelompok::where('kode', 'AMIL')->firstOrFail();
    $kelompokZakat = DanaKelompok::where('kode', 'ZAKAT')->firstOrFail();
    $tunai = MetodeBayar::where('kode', 'TUNAI')->firstOrFail();
    $transfer = MetodeBayar::where('kode', 'TRANSFER')->firstOrFail();
    $rekeningList = RekeningBank::orderBy('id')->take(2)->get();
    $rek1 = $rekeningList->firstOrFail();
    $sumberZakat = SumberDana::where('kode', 'ZM')->firstOrFail();
    $kondisiBaik = KondisiAset::where('kode', 'BAIK')->firstOrFail();

    $this->actingAs($kabagSau);
    $kategoriBaru = app(SimpanKategoriAset::class)->jalankan([
        'kode' => 'KBR',
        'nama' => 'Kategori Non Penyusutan',
    ]);
    expect($kategoriBaru->umur_ekonomis_bulan)->toBe(0)
        ->and($kategoriBaru->nilai_residu_persen)->toBe(0);

    $aset = app(CatatAset::class)->jalankan([
        'kategori_aset_id' => $kategoriBaru->id,
        'kondisi_id' => $kondisiBaik->id,
        'nama' => 'Lemari Arsip Besi',
        'tanggal_perolehan' => '2026-12-01',
        'nilai_perolehan' => 3_500_000,
        'lokasi' => 'Ruang Arsip',
    ]);

    $this->actingAs($keuangan);

    $ops = app(SimpanPengeluaranKas::class)->jalankan([
        'tanggal' => '2026-12-10',
        'jenis' => 'operasional',
        'uraian' => 'Belanja operasional tanpa input COA',
        'penerima' => 'Toko ATK',
        'dana_kelompok_id' => $kelompokAmil->id,
        'metode_bayar_id' => $tunai->id,
        'jumlah' => 250_000,
    ]);
    expect($ops->coa_kas_id)->not->toBeNull()
        ->and($ops->coa_lawan_id)->not->toBeNull()
        ->and($ops->coa_kas_id)->not->toBe($ops->coa_lawan_id);

    $pgAset = app(SimpanPengeluaranKas::class)->jalankan([
        'tanggal' => '2026-12-10',
        'jenis' => 'aset',
        'uraian' => 'Pengadaan lemari arsip',
        'penerima' => 'CV Meubel',
        'dana_kelompok_id' => $kelompokAmil->id,
        'metode_bayar_id' => $transfer->id,
        'rekening_id' => $rek1->id,
        'aset_id' => $aset->id,
        'jumlah' => 3_500_000,
    ]);
    expect($pgAset->coa_kas_id)->not->toBeNull()
        ->and($pgAset->coa_lawan_id)->not->toBeNull();

    $nonPerm = app(SimpanPengeluaranKas::class)->jalankan([
        'tanggal' => '2026-12-10',
        'jenis' => 'non_permohonan',
        'uraian' => 'Penyaluran darurat bencana',
        'penerima' => 'Posko Bencana',
        'dana_kelompok_id' => $kelompokZakat->id,
        'sumber_dana_id' => $sumberZakat->id,
        'metode_bayar_id' => $tunai->id,
        'jumlah' => 1_000_000,
    ]);
    expect($nonPerm->coa_kas_id)->not->toBeNull()
        ->and($nonPerm->coa_lawan_id)->not->toBeNull();

    // Mutasi kas tunai ke kas tunai ditolak
    expect(fn () => app(SimpanPengeluaranKas::class)->jalankan([
        'tanggal' => '2026-12-10',
        'jenis' => 'mutasi_kas_bank',
        'uraian' => 'Mutasi invalid tunai ke tunai',
        'penerima' => 'Bendahara',
        'dana_kelompok_id' => $kelompokAmil->id,
        'metode_bayar_id' => $tunai->id,
        'jumlah' => 100_000,
    ]))->toThrow(ValidationException::class);

    // Mutasi kas tunai ke rekening bank
    $mutasi = app(SimpanPengeluaranKas::class)->jalankan([
        'tanggal' => '2026-12-10',
        'jenis' => 'mutasi_kas_bank',
        'uraian' => 'Setor kas tunai ke rekening bank',
        'penerima' => 'Rekening Bank',
        'dana_kelompok_id' => $kelompokAmil->id,
        'metode_bayar_id' => $transfer->id,
        'rekening_tujuan_id' => $rek1->id,
        'jumlah' => 500_000,
    ]);
    expect($mutasi->coa_kas_id)->not->toBeNull()
        ->and($mutasi->coa_lawan_id)->not->toBe($mutasi->coa_kas_id);

    // Ekspor daftar aset tanpa kolom penyusutan tetap sukses
    $this->actingAs($kabagSau)->get(route('umum.aset.ekspor-excel'))->assertOk();
    $resPdfAset = $this->actingAs($kabagSau)->get(route('umum.aset.ekspor-pdf'))->assertOk();
    expect($resPdfAset->headers->get('content-type'))->toContain('application/pdf');

    // Kwitansi & Berita Acara PDF tetap sukses saat akuntansi nonaktif
    $this->actingAs($kabagPkp);
    app(SetujuiPengeluaranKas::class)->jalankan(['id' => $ops->id]);
    $resKwitansi = $this->actingAs($keuangan)->get(route('pkp.keuangan.pengeluaran.kwitansi', $ops->id))->assertOk();
    expect($resKwitansi->headers->get('content-type'))->toContain('application/pdf');
});

it('tidak membuat jurnal otomatis dan tidak memblokir transaksi oleh periode tertutup saat fitur akuntansi nonaktif', function (): void {
    KeuanganPengaturan::query()->update([
        'tanggal_cutover' => '2026-01-01',
    ]);

    $stafPengumpulan = User::factory()->create(['status' => 'aktif'])->assignRole(['pelayanan_muzakki', 'amil']);
    $keuangan = User::factory()->create(['status' => 'aktif'])->assignRole(['keuangan', 'amil']);
    $kabagPkp = User::factory()->create(['status' => 'aktif'])->assignRole(['kabag_pkp', 'amil']);

    // Tutup periode Desember 2026
    PeriodeAkuntansi::create([
        'tahun' => 2026,
        'bulan' => 12,
        'status' => PeriodeAkuntansi::STATUS_TUTUP,
        'ditutup_oleh' => $kabagPkp->id,
        'ditutup_at' => now(),
    ]);

    $muzakki = Muzakki::create([
        'kode' => 'MZK-NONAKTIF-1',
        'jenis' => 'perorangan',
        'nama' => 'Muzakki Uji',
        'created_by' => $stafPengumpulan->id,
    ]);
    $tunai = MetodeBayar::where('kode', 'TUNAI')->firstOrFail();
    $zm = SumberDana::where('kode', 'ZM')->firstOrFail();
    $kelompokAmil = DanaKelompok::where('kode', 'AMIL')->firstOrFail();

    $this->actingAs($stafPengumpulan);
    $pnr = Penerimaan::create([
        'tanggal' => '2026-12-15',
        'status' => 'draft',
        'muzakki_id' => $muzakki->id,
        'metode_bayar_id' => $tunai->id,
        'petugas_id' => $stafPengumpulan->id,
        'created_by' => $stafPengumpulan->id,
    ]);
    PenerimaanItem::create(['penerimaan_id' => $pnr->id, 'sumber_dana_id' => $zm->id, 'jumlah' => 2_000_000]);
    app(FinalkanPenerimaan::class)->jalankan(['id' => $pnr->id]);

    $this->actingAs($keuangan);
    $pg = app(SimpanPengeluaranKas::class)->jalankan([
        'tanggal' => '2026-12-15',
        'jenis' => 'operasional',
        'uraian' => 'Transaksi tetap berjalan saat periode tutup ketika akuntansi nonaktif',
        'penerima' => 'Vendor Uji',
        'dana_kelompok_id' => $kelompokAmil->id,
        'metode_bayar_id' => $tunai->id,
        'jumlah' => 150_000,
    ]);

    $this->actingAs($kabagPkp);
    app(SetujuiPengeluaranKas::class)->jalankan(['id' => $pg->id]);

    // Penyaluran Tahap 6 -> 7 tidak menerbitkan jurnal
    $pelayanan = User::factory()->create(['status' => 'aktif'])->assignRole(['pelayanan_mustahik', 'amil']);
    $kabagPendis = User::factory()->create(['status' => 'aktif'])->assignRole(['kabag_pendis_pendag', 'amil']);
    $staf = User::factory()->create(['status' => 'aktif'])->assignRole(['staf_pendistribusian', 'amil']);
    $waka2 = User::factory()->create(['status' => 'aktif'])->assignRole(['waka_2', 'amil']);
    $ketua = User::factory()->create(['status' => 'aktif'])->assignRole(['ketua', 'amil']);
    $desa = Desa::firstOrFail();
    $program = Program::where('sub_bidang', 'pendistribusian')->firstOrFail();
    $fakir = Asnaf::where('kode', 'ilike', 'fakir')->firstOrFail();

    $this->actingAs($pelayanan);
    $permohonan = app(BuatPermohonan::class)->jalankan([
        'tanggal' => '2026-12-15',
        'jenis_pemohon' => 'perorangan',
        'pemohon_sama_mustahik' => true,
        'penerima_manfaat' => [[
            'nama' => 'Mustahik Uji',
            'telepon' => '081233334444',
            'alamat' => 'Cianjur',
            'desa_id' => $desa->id,
            'kecamatan_id' => $desa->kecamatan_id,
        ]],
        'program_id' => $program->id,
        'perihal' => 'Bantuan Uji',
        'nominal_diajukan' => 500_000,
    ]);
    $this->actingAs($kabagPendis);
    app(ProsesLangkahPermohonan::class)->jalankan([
        'permohonan_id' => $permohonan->id,
        'sumber_dana_id' => $zm->id,
        'asnaf_id' => $fakir->id,
        'waka_tujuan_peran' => 'waka_2',
        'petugas_lapangan_id' => $staf->id,
    ]);
    $this->actingAs($staf);
    app(ProsesLangkahPermohonan::class)->jalankan([
        'permohonan_id' => $permohonan->id,
        'catatan_asesmen' => 'Layak.',
        'nominal_usulan' => 500_000,
    ]);
    $this->actingAs($waka2);
    app(ProsesLangkahPermohonan::class)->jalankan([
        'permohonan_id' => $permohonan->id,
        'nominal_usulan' => 500_000,
    ]);
    $this->actingAs($ketua);
    app(ProsesLangkahPermohonan::class)->jalankan([
        'permohonan_id' => $permohonan->id,
        'nominal_disetujui' => 500_000,
    ]);
    $this->actingAs($keuangan);
    app(SimpanPengeluaranKas::class)->jalankan([
        'tanggal' => '2026-12-15',
        'jenis' => PengeluaranKas::JENIS_PENYALURAN_BANTUAN,
        'permohonan_id' => $permohonan->id,
        'penerima' => $staf->name,
        'uraian' => "Penyerahan dana {$permohonan->nomor}",
        'langsung_final' => true,
    ]);
    $this->actingAs($pelayanan);
    app(ProsesLangkahPermohonan::class)->jalankan([
        'permohonan_id' => $permohonan->id,
        'nominal_realisasi' => 500_000,
        'tanggal_realisasi' => '2026-12-15',
        'penerima_bantuan_tipe' => 'penerima_manfaat',
    ]);

    expect(Jurnal::count())->toBe(0);
});

it('mengaktifkan kembali rute COA, Jurnal, Buku Besar, PSAK 109, dan Penyusutan Aset saat flag diset true', function (): void {
    config()->set('sisfozis.fitur.akuntansi_psak109', true);
    config()->set('sisfozis.fitur.penyusutan_aset', true);

    $keuangan = User::factory()->create(['status' => 'aktif'])->assignRole(['keuangan', 'amil']);
    $kabagSau = User::factory()->create(['status' => 'aktif'])->assignRole(['kabag_sau', 'amil']);

    $this->actingAs($keuangan)->get(route('pkp.keuangan.coa.index'))->assertOk();
    $this->actingAs($keuangan)->get(route('pkp.keuangan.jurnal.index'))->assertOk();
    $this->actingAs($keuangan)->get(route('pkp.keuangan.buku-besar.index'))->assertOk();
    $this->actingAs($keuangan)->get(route('pkp.keuangan.laporan.index'))->assertOk();
    $this->actingAs($kabagSau)->get(route('umum.aset.penyusutan.index'))->assertOk();
});
