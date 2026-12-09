<?php

use App\Actions\Umum\AjukanHapusBukuAset;
use App\Actions\Umum\CatatAset;
use App\Actions\Umum\JalankanPenyusutanPeriode;
use App\Actions\Umum\PerbaruiAset;
use App\Actions\Umum\PutuskanHapusBukuAset;
use App\Models\Aset;
use App\Models\AuditLog;
use App\Models\Bidang;
use App\Models\KategoriAset;
use App\Models\KondisiAset;
use App\Models\PeriodeAkuntansi;
use App\Models\User;
use App\Services\MasterDataRegistry;
use Database\Seeders\AsetMasterSeeder;
use Database\Seeders\BidangSeeder;
use Database\Seeders\PeranSeeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->seed([PeranSeeder::class, BidangSeeder::class, AsetMasterSeeder::class]);
});

it('UMM-T01: seed kategori dan kondisi aset idempoten dan tersedia di MasterDataRegistry', function () {
    $this->seed(AsetMasterSeeder::class);

    expect(KondisiAset::count())->toBe(3)
        ->and(KategoriAset::count())->toBe(7)
        ->and(KategoriAset::where('kode', 'TNH')->value('umur_ekonomis_bulan'))->toBe(0);

    $definisi = MasterDataRegistry::definisi();
    expect($definisi)->toHaveKeys(['kategori_aset', 'kondisi_aset']);

    $admin = User::factory()->create()->assignRole(['admin', 'amil']);
    $this->actingAs($admin)
        ->get('/pengaturan/master-data?jenis=kategori_aset')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('jenis_aktif', 'kategori_aset')
            ->has('data', 7));
});

it('UMM-T01: mencatat aset menghasilkan nomor otomatis unik, snapshot umur ekonomis, unggah berkas privat, dan audit log', function () {
    Storage::fake('private');

    $adminArsip = User::factory()->create()->assignRole(['admin_arsip', 'amil']);
    $pj = User::factory()->create(['name' => 'Ahmad Penanggung'])->assignRole(['staf_pendistribusian', 'amil']);
    $kategori = KategoriAset::where('kode', 'ELK')->firstOrFail();
    $kondisi = KondisiAset::where('kode', 'BAIK')->firstOrFail();
    $bidang = Bidang::where('kode', 'umum')->firstOrFail();

    $this->actingAs($adminArsip);

    $foto = UploadedFile::fake()->image('laptop.jpg', 300, 200);
    $bukti = UploadedFile::fake()->create('nota.pdf', 120, 'application/pdf');

    $respon = $this->post(route('umum.aset.store'), [
        'kategori_aset_id' => $kategori->id,
        'kondisi_id' => $kondisi->id,
        'bidang_id' => $bidang->id,
        'penanggung_jawab_id' => $pj->id,
        'nama' => 'Laptop Operasional Pelayanan',
        'merk_tipe' => 'ThinkPad T14',
        'nomor_seri' => 'SN-T14-001',
        'sumber_perolehan' => 'Hak Amil',
        'tanggal_perolehan' => '2026-02-10',
        'nilai_perolehan' => 14_500_000,
        'lokasi' => 'Ruang Layanan Lt. 1',
        'foto' => $foto,
        'bukti' => $bukti,
    ]);

    $aset = Aset::latest('id')->firstOrFail();
    $respon->assertRedirect(route('umum.aset.show', $aset->id));

    expect($aset->nomor_aset)->toBe('AST/ELK/2026/0001')
        ->and($aset->nilai_perolehan)->toBe(14_500_000)
        ->and($aset->umur_ekonomis_bulan)->toBe(48)
        ->and($aset->nilai_residu_persen)->toBe(0)
        ->and($aset->penanggung_jawab_nama)->toBe('Ahmad Penanggung')
        ->and($aset->berkasFoto)->not->toBeNull()
        ->and($aset->berkasFoto->izinkan_publik_bertanda_tangan)->toBeFalse()
        ->and($aset->berkasBukti)->not->toBeNull();

    Storage::disk('private')->assertExists($aset->berkasFoto->path);
    Storage::disk('private')->assertExists($aset->berkasBukti->path);

    // Nomor aset berikutnya tetap unik walau kategori sama dan tahun sama.
    $asetKedua = app(CatatAset::class)->jalankan([
        'kategori_aset_id' => $kategori->id,
        'kondisi_id' => $kondisi->id,
        'nama' => 'Printer Laser',
        'tanggal_perolehan' => '2026-02-15',
        'nilai_perolehan' => 3_200_000,
        'lokasi' => 'Ruang Arsip',
    ]);

    expect($asetKedua->nomor_aset)->toBe('AST/ELK/2026/0002')
        ->and(AuditLog::where('entitas_tipe', Aset::class)->where('entitas_id', $aset->id)->where('aksi', 'buat')->exists())->toBeTrue();
});

it('UMM-T01: pembaruan kondisi dan lokasi dicatat audit, sedangkan kolom akuntansi dikunci setelah disusutkan', function () {
    $adminArsip = User::factory()->create()->assignRole(['admin_arsip', 'amil']);
    $kategoriElk = KategoriAset::where('kode', 'ELK')->firstOrFail();
    $kategoriMbl = KategoriAset::where('kode', 'MBL')->firstOrFail();
    $kondisiBaik = KondisiAset::where('kode', 'BAIK')->firstOrFail();
    $kondisiRingan = KondisiAset::where('kode', 'RUSAK_RINGAN')->firstOrFail();

    $this->actingAs($adminArsip);
    $aset = app(CatatAset::class)->jalankan([
        'kategori_aset_id' => $kategoriElk->id,
        'kondisi_id' => $kondisiBaik->id,
        'nama' => 'Proyektor Aula',
        'tanggal_perolehan' => '2026-01-10',
        'nilai_perolehan' => 9_600_000,
        'lokasi' => 'Aula Lt. 2',
    ]);

    // Ubah kondisi & lokasi sebelum susut berjalan lancar.
    $aset = app(PerbaruiAset::class)->jalankan([
        'aset_id' => $aset->id,
        'kategori_aset_id' => $kategoriElk->id,
        'kondisi_id' => $kondisiRingan->id,
        'nama' => 'Proyektor Aula',
        'tanggal_perolehan' => '2026-01-10',
        'nilai_perolehan' => 9_600_000,
        'lokasi' => 'Ruang Rapat Kecil',
    ]);
    expect($aset->kondisi_id)->toBe($kondisiRingan->id)
        ->and($aset->lokasi)->toBe('Ruang Rapat Kecil');

    // Jalankan penyusutan Feb 2026 agar aset memiliki histori penyusutan.
    $periode = PeriodeAkuntansi::create(['tahun' => 2026, 'bulan' => 2, 'status' => 'terbuka', 'created_by' => $adminArsip->id]);
    app(JalankanPenyusutanPeriode::class)->jalankan(['periode_id' => $periode->id]);

    // Perubahan nilai/tanggal/kategori setelah disusutkan wajib ditolak di server.
    expect(fn () => app(PerbaruiAset::class)->jalankan([
        'aset_id' => $aset->id,
        'kategori_aset_id' => $kategoriMbl->id,
        'kondisi_id' => $kondisiRingan->id,
        'nama' => 'Proyektor Aula',
        'tanggal_perolehan' => '2026-01-12',
        'nilai_perolehan' => 10_000_000,
        'lokasi' => 'Ruang Rapat Kecil',
    ]))->toThrow(ValidationException::class);

    // Pembaruan lokasi non-akuntansi tetap diizinkan dan tercatat di audit log.
    $asetDiubah = app(PerbaruiAset::class)->jalankan([
        'aset_id' => $aset->id,
        'kategori_aset_id' => $kategoriElk->id,
        'kondisi_id' => $kondisiRingan->id,
        'nama' => 'Proyektor Aula',
        'tanggal_perolehan' => '2026-01-10',
        'nilai_perolehan' => 9_600_000,
        'lokasi' => 'Gudang Belakang',
    ]);
    expect($asetDiubah->lokasi)->toBe('Gudang Belakang')
        ->and(AuditLog::where('entitas_tipe', Aset::class)->where('entitas_id', $aset->id)->where('aksi', 'ubah')->count())->toBe(2);
});

it('UMM-T01: hapus buku aset menegakkan Maker-Checker, tolak self-approval, dan mendukung setujui serta tolak', function () {
    $kabagSau = User::factory()->create()->assignRole(['kabag_sau', 'amil']);
    $waka4 = User::factory()->create()->assignRole(['waka_4', 'amil']);
    $kategori = KategoriAset::where('kode', 'PRK')->firstOrFail();
    $kondisi = KondisiAset::where('kode', 'RUSAK_BERAT')->firstOrFail();

    $this->actingAs($kabagSau);
    $aset1 = app(CatatAset::class)->jalankan([
        'kategori_aset_id' => $kategori->id,
        'kondisi_id' => $kondisi->id,
        'nama' => 'Mesin Penghancur Kertas',
        'tanggal_perolehan' => '2024-03-01',
        'nilai_perolehan' => 2_400_000,
        'lokasi' => 'Gudang',
    ]);

    app(AjukanHapusBukuAset::class)->jalankan([
        'aset_id' => $aset1->id,
        'alasan' => 'Motor terbakar dan biaya perbaikan melebihi harga baru',
    ]);

    // Pengaju tidak boleh menyetujui pengajuannya sendiri.
    expect(fn () => app(PutuskanHapusBukuAset::class)->jalankan([
        'aset_id' => $aset1->id,
        'keputusan' => 'setujui',
    ]))->toThrow(ValidationException::class);

    // Pejabat berwenang lain (Waka IV) menyetujui hapus buku.
    $this->actingAs($waka4);
    $aset1Final = app(PutuskanHapusBukuAset::class)->jalankan([
        'aset_id' => $aset1->id,
        'keputusan' => 'setujui',
        'catatan' => 'Disetujui sesuai BA pemeriksaan fisik.',
    ]);
    expect($aset1Final->status)->toBe(Aset::STATUS_DIHAPUSBUKUKAN)
        ->and($aset1Final->hapus_buku_status)->toBe(Aset::HAPUS_BUKU_DISETUJUI)
        ->and($aset1Final->tanggal_hapus_buku)->not->toBeNull();

    // Uji alur penolakan pada aset kedua.
    $this->actingAs($kabagSau);
    $aset2 = app(CatatAset::class)->jalankan([
        'kategori_aset_id' => $kategori->id,
        'kondisi_id' => $kondisi->id,
        'nama' => 'Meja Rapat',
        'tanggal_perolehan' => '2025-01-05',
        'nilai_perolehan' => 1_800_000,
        'lokasi' => 'Ruang Rapat',
    ]);
    app(AjukanHapusBukuAset::class)->jalankan([
        'aset_id' => $aset2->id,
        'alasan' => 'Kaki meja patah',
    ]);

    $this->actingAs($waka4);
    $aset2Ditolak = app(PutuskanHapusBukuAset::class)->jalankan([
        'aset_id' => $aset2->id,
        'keputusan' => 'tolak',
        'catatan' => 'Masih layak diperbaiki oleh tukang kayu.',
    ]);
    expect($aset2Ditolak->status)->toBe(Aset::STATUS_AKTIF)
        ->and($aset2Ditolak->hapus_buku_status)->toBe(Aset::HAPUS_BUKU_DITOLAK);
});

it('UMM-T01: peran upz dan staf tanpa akses ditolak 403, keuangan boleh melihat, serta Ctrl+K mengikuti peran', function () {
    $adminArsip = User::factory()->create()->assignRole(['admin_arsip', 'amil']);
    $keuangan = User::factory()->create()->assignRole(['keuangan', 'amil']);
    $stafPengumpulan = User::factory()->create()->assignRole(['pelayanan_muzakki', 'amil']);
    $upz = User::factory()->create()->assignRole('upz');
    $kategori = KategoriAset::where('kode', 'KND')->firstOrFail();
    $kondisi = KondisiAset::where('kode', 'BAIK')->firstOrFail();

    $this->actingAs($adminArsip);
    $aset = app(CatatAset::class)->jalankan([
        'kategori_aset_id' => $kategori->id,
        'kondisi_id' => $kondisi->id,
        'nama' => 'Ambulans Layanan Umat',
        'tanggal_perolehan' => '2026-04-01',
        'nilai_perolehan' => 280_000_000,
        'lokasi' => 'Garasi Kantor BAZNAS',
    ]);

    $this->actingAs($upz)->get(route('umum.aset.index'))->assertForbidden();
    $this->actingAs($upz)->get(route('umum.aset.show', $aset->id))->assertForbidden();
    $this->actingAs($upz)->get(route('umum.aset.penyusutan.index'))->assertForbidden();
    $this->actingAs($upz)->get(route('umum.aset.stiker-pdf', $aset->id))->assertForbidden();
    $this->actingAs($upz)->getJson(route('pencarian-global', ['q' => 'Ambulans']))->assertExactJson(['hasil' => []]);

    $this->actingAs($stafPengumpulan)->get(route('umum.aset.index'))->assertForbidden();
    $this->actingAs($stafPengumpulan)->getJson(route('pencarian-global', ['q' => 'Ambulans']))->assertExactJson(['hasil' => []]);

    $this->actingAs($keuangan)->get(route('umum.aset.index'))->assertOk();
    $this->actingAs($keuangan)
        ->getJson(route('pencarian-global', ['q' => 'Ambulans']))
        ->assertOk()
        ->assertJsonFragment(['kategori' => 'Aset', 'judul' => "{$aset->nomor_aset} - Ambulans Layanan Umat"]);

    $this->actingAs($adminArsip)
        ->getJson(route('pencarian-global', ['q' => 'Ambulans']))
        ->assertOk()
        ->assertJsonFragment(['kategori' => 'Aset', 'judul' => "{$aset->nomor_aset} - Ambulans Layanan Umat"]);
});

it('UMM-T02: cetak stiker QR satuan dan batch A4 menghasilkan PDF valid serta ekspor Excel dan PDF berhasil', function () {
    $adminArsip = User::factory()->create()->assignRole(['admin_arsip', 'amil']);
    $kategori = KategoriAset::where('kode', 'ELK')->firstOrFail();
    $kondisi = KondisiAset::where('kode', 'BAIK')->firstOrFail();

    $this->actingAs($adminArsip);
    $aset1 = app(CatatAset::class)->jalankan([
        'kategori_aset_id' => $kategori->id,
        'kondisi_id' => $kondisi->id,
        'nama' => 'Komputer Pelayanan 1',
        'tanggal_perolehan' => '2026-05-02',
        'nilai_perolehan' => 8_500_000,
        'lokasi' => 'Loket 1',
    ]);
    $aset2 = app(CatatAset::class)->jalankan([
        'kategori_aset_id' => $kategori->id,
        'kondisi_id' => $kondisi->id,
        'nama' => 'Komputer Pelayanan 2',
        'tanggal_perolehan' => '2026-05-03',
        'nilai_perolehan' => 8_500_000,
        'lokasi' => 'Loket 2',
    ]);

    $stikerSatuan = $this->get(route('umum.aset.stiker-pdf', $aset1->id));
    $stikerSatuan->assertOk();
    expect($stikerSatuan->headers->get('content-type'))->toContain('application/pdf')
        ->and($stikerSatuan->getContent())->toStartWith('%PDF');

    $stikerBatch = $this->get(route('umum.aset.stiker-batch-pdf', ['ids' => "{$aset1->id},{$aset2->id}"]));
    $stikerBatch->assertOk();
    expect($stikerBatch->headers->get('content-type'))->toContain('application/pdf')
        ->and($stikerBatch->getContent())->toStartWith('%PDF');

    $excel = $this->get(route('umum.aset.ekspor-excel'));
    $excel->assertOk();
    expect($excel->headers->get('content-disposition'))->toContain('daftar-inventaris-aset.xlsx');

    $pdfDaftar = $this->get(route('umum.aset.ekspor-pdf'));
    $pdfDaftar->assertOk();
    expect($pdfDaftar->headers->get('content-type'))->toContain('application/pdf')
        ->and($pdfDaftar->getContent())->toStartWith('%PDF');
});

it('UMM-T02: halaman verifikasi publik aset menampilkan metadata non-sensitif tanpa nominal atau PII dan menangani UUID tidak valid', function () {
    $adminArsip = User::factory()->create()->assignRole(['admin_arsip', 'amil']);
    $pj = User::factory()->create(['name' => 'Rahasia Pengelola Aset'])->assignRole(['admin_arsip', 'amil']);
    $kategori = KategoriAset::where('kode', 'ELK')->firstOrFail();
    $kondisi = KondisiAset::where('kode', 'BAIK')->firstOrFail();

    $this->actingAs($adminArsip);
    $aset = app(CatatAset::class)->jalankan([
        'kategori_aset_id' => $kategori->id,
        'kondisi_id' => $kondisi->id,
        'penanggung_jawab_id' => $pj->id,
        'nama' => 'Server Aplikasi SISFOZIS',
        'tanggal_perolehan' => '2026-06-01',
        'nilai_perolehan' => 47_500_000,
        'lokasi' => 'Ruang Server',
    ]);

    auth()->logout();

    $respon = $this->get(route('publik.verifikasi-aset', $aset->uuid));
    $respon->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('publik/verifikasi-aset')
            ->where('ditemukan', true)
            ->where('data.nomor_aset', $aset->nomor_aset)
            ->where('data.nama', 'Server Aplikasi SISFOZIS')
            ->where('data.tahun_perolehan', 2026)
            ->missing('data.nilai_perolehan')
            ->missing('data.nilai_buku')
            ->missing('data.penanggung_jawab_nama'));

    expect($respon->getContent())
        ->not->toContain('47500000')
        ->not->toContain('47.500.000')
        ->not->toContain('Rahasia Pengelola Aset');

    $this->get(route('publik.verifikasi-aset', 'bukan-uuid-valid'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('publik/verifikasi-aset')
            ->where('ditemukan', false));
});
