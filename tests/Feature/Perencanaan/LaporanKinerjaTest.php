<?php

use App\Actions\Distribusi\CairkanPenyaluran;
use App\Actions\Distribusi\SetujuiPenyaluran;
use App\Actions\Distribusi\SimpanMustahik;
use App\Actions\Distribusi\SimpanPenyaluran;
use App\Actions\Pengaturan\BuatTautanAkses;
use App\Actions\Pengumpulan\FinalkanPenerimaan;
use App\Actions\Pengumpulan\SimpanDraftPenerimaan;
use App\Actions\Pengumpulan\SimpanMuzakki;
use App\Actions\Perencanaan\ArsipkanLaporanKinerja;
use App\Actions\Perencanaan\BuatRevisiLaporanKinerja;
use App\Actions\Perencanaan\SahkanLaporanKinerja;
use App\Actions\Perencanaan\SimpanLaporanKinerja;
use App\Actions\Perencanaan\SimpanTahunAnggaran;
use App\Models\Asnaf;
use App\Models\AuditLog;
use App\Models\BentukBantuan;
use App\Models\DokumenArsip;
use App\Models\LaporanKinerja;
use App\Models\MetodeBayar;
use App\Models\PosAnggaran;
use App\Models\Program;
use App\Models\RkatValue;
use App\Models\RkatVersion;
use App\Models\SumberDana;
use App\Models\TahunAnggaran;
use App\Models\TautanAkses;
use App\Models\User;
use App\Services\Pdf\DokumenPdfService;
use App\Services\Perencanaan\LaporanKinerjaService;
use App\Services\Pkp\LaporanKinerjaZisService;
use Database\Seeders\BidangSeeder;
use Database\Seeders\KategoriDokumenSeeder;
use Database\Seeders\MasterDanaSeeder;
use Database\Seeders\MasterOperasionalSeeder;
use Database\Seeders\PeranSeeder;
use Database\Seeders\PerencanaanJembatanSeeder;
use Database\Seeders\PosAnggaranSeeder;
use Database\Seeders\WilayahSeeder;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->seed([
        PeranSeeder::class,
        BidangSeeder::class,
        WilayahSeeder::class,
        MasterDanaSeeder::class,
        MasterOperasionalSeeder::class,
        PosAnggaranSeeder::class,
        PerencanaanJembatanSeeder::class,
        KategoriDokumenSeeder::class,
    ]);
});

function buatTransaksiKinerja(int $tahun, int $nominalTerima, int $nominalSalur, User $pengumpul, User $stafDist, User $kabagDist, string $suffix = '1'): void
{
    $tunai = MetodeBayar::where('kode', 'TUNAI')->firstOrFail();
    $zm = SumberDana::where('kode', 'ZM')->firstOrFail();
    $fakir = Asnaf::where('kode', 'FAKIR')->firstOrFail();
    $uang = BentukBantuan::where('kode', 'UANG')->firstOrFail();
    $program = Program::where('sub_bidang', 'pendistribusian')->firstOrFail();
    $kodeAngka = str_pad((string) (abs(crc32($tahun.$suffix)) % 9999), 4, '0', STR_PAD_LEFT);

    test()->actingAs($pengumpul);
    $muzakki = app(SimpanMuzakki::class)->jalankan([
        'jenis' => 'perorangan',
        'nama' => "Muzakki Rahasia {$tahun}-{$suffix}",
        'telepon' => "0812{$tahun}{$kodeAngka}",
    ]);
    $penerimaan = app(SimpanDraftPenerimaan::class)->jalankan([
        'tanggal' => "{$tahun}-04-12",
        'muzakki_id' => $muzakki->id,
        'metode_bayar_id' => $tunai->id,
        'items' => [['sumber_dana_id' => $zm->id, 'jumlah' => $nominalTerima]],
    ]);
    app(FinalkanPenerimaan::class)->jalankan(['id' => $penerimaan->id]);

    if ($nominalSalur > 0) {
        test()->actingAs($stafDist);
        $mustahik = app(SimpanMustahik::class)->jalankan([
            'jenis' => 'perorangan',
            'nama' => "Mustahik Rahasia {$tahun}-{$suffix}",
            'telepon' => "0813{$tahun}{$kodeAngka}",
        ]);
        $penyaluran = app(SimpanPenyaluran::class)->jalankan([
            'tanggal' => "{$tahun}-05-18",
            'mustahik_id' => $mustahik->id,
            'program_id' => $program->id,
            'metode_bayar_id' => $tunai->id,
            'items' => [[
                'sumber_dana_id' => $zm->id,
                'asnaf_id' => $fakir->id,
                'bentuk_bantuan_id' => $uang->id,
                'jumlah' => $nominalSalur,
            ]],
        ]);

        test()->actingAs($kabagDist);
        $penyaluran = app(SetujuiPenyaluran::class)->jalankan(['id' => $penyaluran->id]);
        app(CairkanPenyaluran::class)->jalankan(['id' => $penyaluran->id]);
    }
}

it('PRC-T07: staf perencanaan dapat membuat dan menyunting draft laporan kinerja tahunan dengan data transaksi & RKAT otomatis', function () {
    $perencanaan = User::factory()->create()->assignRole(['perencanaan', 'amil']);
    $pengumpul = User::factory()->create()->assignRole(['pelayanan_muzakki', 'amil']);
    $stafDist = User::factory()->create()->assignRole(['staf_pendistribusian', 'amil']);
    $kabagDist = User::factory()->create()->assignRole(['kabag_pendis_pendag', 'amil']);

    $this->actingAs($perencanaan);
    $ta = TahunAnggaran::where('tahun', 2026)->first();
    $ta = app(SimpanTahunAnggaran::class)->jalankan([
        'id' => $ta?->id,
        'tahun' => 2026,
        'status' => 'berjalan',
    ]);
    $posZm = PosAnggaran::where('kode', 'L2/1.2')->firstOrFail();
    $rkat = RkatVersion::create([
        'tahun' => 2026,
        'tahun_anggaran_id' => $ta->id,
        'jenis' => 'awal',
        'nomor_perubahan' => 0,
        'status' => 'disahkan',
        'sumber' => 'manual',
        'dibuat_oleh' => $perencanaan->id,
    ]);
    RkatValue::create([
        'rkat_version_id' => $rkat->id,
        'pos_anggaran_id' => $posZm->id,
        'kode_asal' => $posZm->kode,
        'tipe_nilai' => $posZm->tipe_nilai,
        'nilai' => 10_000_000,
    ]);

    buatTransaksiKinerja(2026, 4_000_000, 2_000_000, $pengumpul, $stafDist, $kabagDist);

    $this->actingAs($perencanaan);
    $this->post(route('pkp.kinerja.store'), [
        'jenis' => 'tahunan',
        'tahun_mulai' => 2026,
        'judul' => 'Laporan Kinerja Pengelolaan ZIS Tahun 2026',
        'ringkasan_eksekutif' => 'Ringkasan awal 2026.',
    ])->assertRedirect();

    $laporan = LaporanKinerja::firstOrFail();
    expect($laporan->tahun_anggaran_id)->toBe($ta->id)
        ->and($laporan->status)->toBe(LaporanKinerja::STATUS_DRAFT);

    $this->put(route('pkp.kinerja.update', $laporan), [
        'jenis' => 'tahunan',
        'tahun_mulai' => 2026,
        'judul' => 'Laporan Kinerja Resmi Tahun 2026',
        'ringkasan_eksekutif' => 'Ringkasan diperbarui.',
        'analisis_capaian' => 'Capaian sesuai rencana.',
        'kendala_tindak_lanjut' => 'Optimalisasi UPZ desa.',
    ])->assertRedirect();

    $this->get(route('pkp.kinerja'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('pkp/kinerja/index')
            ->has('laporan', 1));

    $detail = $this->get(route('pkp.kinerja.show', $laporan))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('pkp/kinerja/show')
            ->where('laporan.judul', 'Laporan Kinerja Resmi Tahun 2026')
            ->where('data_kinerja.sumber_data', 'dinamis')
            ->where('data_kinerja.ringkasan_lampiran.L2.target_rkat', 10_000_000)
            ->where('data_kinerja.kinerja_pengumpulan.total_penerimaan', 4_000_000)
            ->where('data_kinerja.kinerja_distribusi.total_penyaluran', 2_000_000));

    expect($detail->getContent())->not->toContain('Muzakki Rahasia 2026-A')
        ->and($detail->getContent())->not->toContain('Mustahik Rahasia 2026-A');
});

it('PRC-T07: laporan kinerja 5 tahunan memvalidasi rentang tepat 5 tahun dan mengakumulasi penerimaan serta penyaluran lintas tahun', function () {
    $perencanaan = User::factory()->create()->assignRole(['perencanaan', 'amil']);
    $pengumpul = User::factory()->create()->assignRole(['pelayanan_muzakki', 'amil']);
    $stafDist = User::factory()->create()->assignRole(['staf_pendistribusian', 'amil']);
    $kabagDist = User::factory()->create()->assignRole(['kabag_pendis_pendag', 'amil']);

    buatTransaksiKinerja(2022, 1_000_000, 500_000, $pengumpul, $stafDist, $kabagDist, '1');
    buatTransaksiKinerja(2024, 2_000_000, 1_000_000, $pengumpul, $stafDist, $kabagDist, '2');
    buatTransaksiKinerja(2026, 3_000_000, 1_500_000, $pengumpul, $stafDist, $kabagDist, '3');

    $this->actingAs($perencanaan);

    expect(fn () => app(SimpanLaporanKinerja::class)->jalankan([
        'jenis' => 'lima_tahunan',
        'tahun_mulai' => 2022,
        'tahun_selesai' => 2025,
        'judul' => 'Rentang Salah 4 Tahun',
    ]))->toThrow(ValidationException::class);

    $laporan5Thn = app(SimpanLaporanKinerja::class)->jalankan([
        'jenis' => 'lima_tahunan',
        'tahun_mulai' => 2022,
        'tahun_selesai' => 2026,
        'judul' => 'Laporan Kinerja 5 Tahunan 2022–2026',
    ]);

    $data = app(LaporanKinerjaService::class)->dataUntukLaporan($laporan5Thn);

    expect($laporan5Thn->tahun_mulai)->toBe(2022)
        ->and($laporan5Thn->tahun_selesai)->toBe(2026)
        ->and($data['mode'])->toBe('lima_tahunan')
        ->and(count($data['per_tahun']))->toBe(5)
        ->and($data['akumulasi']['total_penerimaan'])->toBe(6_000_000)
        ->and($data['akumulasi']['total_penyaluran'])->toBe(3_000_000)
        ->and($data['akumulasi']['rasio_penyaluran_label'])->toBe('50,0%')
        ->and($data['akumulasi']['pertumbuhan_penerimaan_persen_label'])->toBe('+200,0%')
        ->and($data['akumulasi']['muzakki_unik_5_tahun'])->toBe(3)
        ->and($data['akumulasi']['mustahik_unik_5_tahun'])->toBe(3);
});

it('PRC-T07: maker-checker menolak pembuat mengesahkan laporannya sendiri dan menolak peran tanpa izin approve', function () {
    $perencanaan = User::factory()->create()->assignRole(['perencanaan', 'amil']);
    $kabagPkp = User::factory()->create()->assignRole(['kabag_pkp', 'amil']);
    $nonPkp = User::factory()->create()->assignRole(['pelayanan_muzakki', 'amil']);

    $this->actingAs($kabagPkp);
    $laporan = app(SimpanLaporanKinerja::class)->jalankan([
        'jenis' => 'tahunan',
        'tahun_mulai' => 2026,
        'judul' => 'Laporan Uji Maker-Checker',
    ]);

    // Pembuat sendiri ditolak walau punya izin approve (kabag_pkp).
    expect(fn () => app(SahkanLaporanKinerja::class)->jalankan(['id' => $laporan->id]))
        ->toThrow(ValidationException::class);

    // Staf perencanaan (tidak punya izin approve) ditolak.
    $this->actingAs($perencanaan);
    $this->post(route('pkp.kinerja.sahkan', $laporan))->assertForbidden();

    expect(fn () => app(SahkanLaporanKinerja::class)->jalankan(['id' => $laporan->id]))
        ->toThrow(AuthorizationException::class);

    // Peran non-PKP ditolak mengakses seluruh modul kinerja.
    $this->actingAs($nonPkp);
    $this->get(route('pkp.kinerja'))->assertForbidden();
});

it('PRC-T07: pengesahan membekukan snapshot angka, menerbitkan nomor & PDF ber-QR ISO 18004, dan otomatis menerbitkan ke Arsip PKP untuk Portal Pimpinan', function () {
    Storage::fake('private');

    $admin = User::factory()->create()->assignRole(['admin', 'amil']);
    $perencanaan = User::factory()->create()->assignRole(['perencanaan', 'amil']);
    $kabagPkp = User::factory()->create()->assignRole(['kabag_pkp', 'amil']);
    $pengumpul = User::factory()->create()->assignRole(['pelayanan_muzakki', 'amil']);
    $stafDist = User::factory()->create()->assignRole(['staf_pendistribusian', 'amil']);
    $kabagDist = User::factory()->create()->assignRole(['kabag_pendis_pendag', 'amil']);

    buatTransaksiKinerja(2026, 5_000_000, 2_500_000, $pengumpul, $stafDist, $kabagDist, '1');

    $this->actingAs($perencanaan);
    $laporan = app(SimpanLaporanKinerja::class)->jalankan([
        'jenis' => 'tahunan',
        'tahun_mulai' => 2026,
        'judul' => 'Laporan Kinerja Pengelolaan ZIS 2026',
        'ringkasan_eksekutif' => 'Kinerja berjalan optimal.',
    ]);

    $this->actingAs($kabagPkp);
    $disahkan = app(SahkanLaporanKinerja::class)->jalankan([
        'id' => $laporan->id,
        'tanggal_pengesahan' => '2026-12-08',
        'catatan_pengesahan' => 'Disetujui rapat pimpinan.',
    ]);

    expect($disahkan->status)->toBe(LaporanKinerja::STATUS_DISAHKAN)
        ->and($disahkan->nomor)->toStartWith('LKP/BAZNAS-CJR/2026/')
        ->and($disahkan->snapshot_data)->toBeArray()
        ->and($disahkan->snapshot_data['kinerja_pengumpulan']['total_penerimaan'])->toBe(5_000_000)
        ->and($disahkan->dokumen_arsip_id)->not->toBeNull();

    // Tambah transaksi baru setelah pengesahan: snapshot pada laporan disahkan harus tetap Rp 5.000.000!
    buatTransaksiKinerja(2026, 9_000_000, 0, $pengumpul, $stafDist, $kabagDist, '2');

    $this->actingAs($perencanaan);
    $dataTersimpan = app(LaporanKinerjaService::class)->dataUntukLaporan($disahkan->fresh());
    expect($dataTersimpan['sumber_data'])->toBe('snapshot')
        ->and($dataTersimpan['kinerja_pengumpulan']['total_penerimaan'])->toBe(5_000_000);

    // Cek dokumen arsip & PDF tersimpan
    $arsip = DokumenArsip::with('berkas', 'kategori')->findOrFail($disahkan->dokumen_arsip_id);
    expect($arsip->status)->toBe(DokumenArsip::STATUS_DISAHKAN)
        ->and($arsip->kategori->kode)->toBe('LAP_KINERJA')
        ->and($arsip->nomor)->toBe($disahkan->nomor);

    Storage::disk('private')->assertExists($arsip->berkas->path);

    // Pastikan PDF dapat diunduh dari endpoint Laporan Kinerja maupun tampil di Portal Pimpinan
    $pdfResp = $this->get(route('pkp.kinerja.cetak-pdf', $disahkan));
    $pdfResp->assertOk();
    expect($pdfResp->headers->get('content-type'))->toContain('application/pdf');

    $this->actingAs($admin);
    $tautan = app(BuatTautanAkses::class)->jalankan([
        'label' => 'Portal Pimpinan Arsip',
        'jenis' => TautanAkses::JENIS_ARSIP,
    ]);
    auth()->logout();

    $this->get(route('akses.portal', ['token' => $tautan['token_mentah']]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('publik/portal-pimpinan')
            ->where('arsip.dokumen.0.nomor', $disahkan->nomor)
            ->where('arsip.dokumen.0.judul', 'Laporan Kinerja Pengelolaan ZIS 2026'));
});

it('PRC-T07: laporan disahkan terkunci di server, menolak hard delete, serta revisi membuat versi baru dan menggantikan versi & arsip lama', function () {
    Storage::fake('private');

    $perencanaan = User::factory()->create()->assignRole(['perencanaan', 'amil']);
    $kabagPkp = User::factory()->create()->assignRole(['kabag_pkp', 'amil']);

    $this->actingAs($perencanaan);
    $v1 = app(SimpanLaporanKinerja::class)->jalankan([
        'jenis' => 'tahunan',
        'tahun_mulai' => 2026,
        'judul' => 'Laporan Kinerja Revisi Uji',
    ]);

    $this->actingAs($kabagPkp);
    $v1 = app(SahkanLaporanKinerja::class)->jalankan(['id' => $v1->id]);
    $arsipV1Id = $v1->dokumen_arsip_id;

    // Tidak boleh edit laporan disahkan & tanpa hard delete
    $this->actingAs($perencanaan);
    expect(fn () => app(SimpanLaporanKinerja::class)->jalankan([
        'id' => $v1->id,
        'jenis' => 'tahunan',
        'tahun_mulai' => 2026,
        'judul' => 'Ubah Paksa',
    ]))->toThrow(ValidationException::class);

    expect(fn () => $v1->delete())->toThrow(LogicException::class);

    // Buat revisi v2
    $v2 = app(BuatRevisiLaporanKinerja::class)->jalankan(['id' => $v1->id]);
    expect($v2->versi)->toBe(2)
        ->and($v2->induk_versi_id)->toBe($v1->id)
        ->and($v2->status)->toBe(LaporanKinerja::STATUS_DRAFT);

    // Tidak boleh membuat draft revisi ganda sebelum draft v2 selesai
    expect(fn () => app(BuatRevisiLaporanKinerja::class)->jalankan(['id' => $v1->id]))
        ->toThrow(ValidationException::class);

    $this->actingAs($kabagPkp);
    $v2 = app(SahkanLaporanKinerja::class)->jalankan(['id' => $v2->id]);

    expect($v1->fresh()->status)->toBe(LaporanKinerja::STATUS_DIGANTIKAN)
        ->and($v2->status)->toBe(LaporanKinerja::STATUS_DISAHKAN)
        ->and(DokumenArsip::findOrFail($arsipV1Id)->status)->toBe(DokumenArsip::STATUS_DICABUT)
        ->and(DokumenArsip::findOrFail($v2->dokumen_arsip_id)->induk_versi_id)->toBe($arsipV1Id);
});

it('PRC-T07: halaman publik verifikasi kinerja hanya menampilkan metadata non-sensitif untuk laporan disahkan dan menyembunyikan draft', function () {
    Storage::fake('private');

    $perencanaan = User::factory()->create()->assignRole(['perencanaan', 'amil']);
    $kabagPkp = User::factory()->create()->assignRole(['kabag_pkp', 'amil']);

    $this->actingAs($perencanaan);
    $draft = app(SimpanLaporanKinerja::class)->jalankan([
        'jenis' => 'tahunan',
        'tahun_mulai' => 2026,
        'judul' => 'Laporan Masih Draft',
    ]);

    auth()->logout();

    // Draft tidak muncul di halaman verifikasi publik
    $this->get(route('publik.verifikasi-kinerja', ['uuid' => $draft->uuid]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('publik/verifikasi-kinerja')
            ->where('ditemukan', false));

    // UUID tidak valid tidak menyebabkan error 500 di Postgres
    $this->get(route('publik.verifikasi-kinerja', ['uuid' => 'bukan-uuid-valid']))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('publik/verifikasi-kinerja')
            ->where('ditemukan', false));

    // Setelah disahkan, tampil di halaman verifikasi publik tanpa PII
    $this->actingAs($kabagPkp);
    $sah = app(SahkanLaporanKinerja::class)->jalankan(['id' => $draft->id]);
    auth()->logout();

    $this->get(route('publik.verifikasi-kinerja', ['uuid' => $sah->uuid]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('publik/verifikasi-kinerja')
            ->where('ditemukan', true)
            ->where('data.nomor', $sah->nomor)
            ->where('data.status', 'disahkan')
            ->where('data.judul', 'Laporan Masih Draft'));
});

it('PRC-T07: pengarsipan laporan memerlukan alasan, mencatat audit log, dan mencabut arsip terkait', function () {
    Storage::fake('private');

    $perencanaan = User::factory()->create()->assignRole(['perencanaan', 'amil']);
    $kabagPkp = User::factory()->create()->assignRole(['kabag_pkp', 'amil']);

    $this->actingAs($perencanaan);
    $laporan = app(SimpanLaporanKinerja::class)->jalankan([
        'jenis' => 'tahunan',
        'tahun_mulai' => 2026,
        'judul' => 'Laporan Untuk Diarsipkan',
    ]);

    $this->actingAs($kabagPkp);
    $laporan = app(SahkanLaporanKinerja::class)->jalankan(['id' => $laporan->id]);

    // Alasan terlalu pendek ditolak
    expect(fn () => app(ArsipkanLaporanKinerja::class)->jalankan([
        'id' => $laporan->id,
        'alasan' => 'abc',
    ]))->toThrow(ValidationException::class);

    $diarsipkan = app(ArsipkanLaporanKinerja::class)->jalankan([
        'id' => $laporan->id,
        'alasan' => 'Digantikan laporan konsolidasi akhir tahun',
    ]);

    expect($diarsipkan->status)->toBe(LaporanKinerja::STATUS_DIARSIPKAN)
        ->and($diarsipkan->alasan_arsip)->toBe('Digantikan laporan konsolidasi akhir tahun')
        ->and(DokumenArsip::findOrFail($diarsipkan->dokumen_arsip_id)->status)->toBe(DokumenArsip::STATUS_DICABUT)
        ->and(AuditLog::where('entitas_tipe', LaporanKinerja::class)
            ->where('entitas_id', $laporan->id)
            ->where('aksi', 'arsipkan')
            ->exists())->toBeTrue();
});

it('PRC-T07: PDF laporan kinerja dan ringkasan kinerja ZIS menampilkan lampiran L5 serta mustahik terbantu dalam satuan orang bukan Rp', function () {
    $perencanaan = User::factory()->create()->assignRole(['perencanaan', 'amil']);
    $pengumpul = User::factory()->create()->assignRole(['pelayanan_muzakki', 'amil']);
    $stafDist = User::factory()->create()->assignRole(['staf_pendistribusian', 'amil']);
    $kabagDist = User::factory()->create()->assignRole(['kabag_pendis_pendag', 'amil']);

    buatTransaksiKinerja(2026, 5_000_000, 2_000_000, $pengumpul, $stafDist, $kabagDist, '9');

    $this->actingAs($perencanaan);
    $posL5 = PosAnggaran::where('kode', 'L5/2.1')->firstOrFail();
    $rkat = RkatVersion::create([
        'tahun' => 2026,
        'tahun_anggaran_id' => TahunAnggaran::where('tahun', 2026)->value('id'),
        'jenis' => 'awal',
        'nomor_perubahan' => 0,
        'status' => 'disahkan',
        'sumber' => 'manual',
        'dibuat_oleh' => $perencanaan->id,
    ]);
    RkatValue::create([
        'rkat_version_id' => $rkat->id,
        'pos_anggaran_id' => $posL5->id,
        'kode_asal' => $posL5->kode,
        'tipe_nilai' => $posL5->tipe_nilai,
        'nilai' => 450,
    ]);

    $laporan = app(SimpanLaporanKinerja::class)->jalankan([
        'jenis' => 'tahunan',
        'tahun_mulai' => 2026,
        'judul' => 'Uji Satuan Orang PDF Kinerja 2026',
    ]);

    $dataLaporan = app(LaporanKinerjaService::class)->dataUntukLaporan($laporan);
    $htmlLaporan = app(DokumenPdfService::class)->html('pdf.laporan-kinerja', [
        'judul' => $laporan->judul,
        'laporan' => $laporan,
        'data_kinerja' => $dataLaporan,
    ]);

    $kinerjaZis = app(LaporanKinerjaZisService::class)->ringkasanTahunan(2026);
    $htmlRingkasan = app(DokumenPdfService::class)->html('pdf.ringkasan-kinerja-zis', [
        'judul' => 'RINGKASAN KINERJA ZIS',
        'tahun' => 2026,
        'kinerja' => $kinerjaZis,
    ]);

    expect($htmlLaporan)->toContain('450 orang')
        ->and($htmlLaporan)->toContain('1 orang')
        ->and($htmlLaporan)->not->toContain('Rp 450')
        ->and($htmlLaporan)->not->toContain('1 mustahik')
        ->and($htmlRingkasan)->toContain('450 orang')
        ->and($htmlRingkasan)->toContain('(1 orang)')
        ->and($htmlRingkasan)->not->toContain('Rp 450')
        ->and($htmlRingkasan)->not->toContain('(1 mustahik)');
});
