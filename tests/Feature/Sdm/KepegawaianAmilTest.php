<?php

namespace Tests\Feature\Sdm;

use App\Actions\Sdm\SimpanAmil;
use App\Actions\Sdm\SimpanDokumenAmil;
use App\Models\Amil;
use App\Models\AmilDokumen;
use App\Models\AuditLog;
use App\Models\Bidang;
use App\Models\Jabatan;
use App\Models\User;
use App\Models\UserProfile;
use App\Services\IdentitasPribadiService;
use Database\Seeders\BidangSeeder;
use Database\Seeders\JabatanSeeder;
use Database\Seeders\PeranSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class KepegawaianAmilTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('private');
        $this->seed([PeranSeeder::class, BidangSeeder::class, JabatanSeeder::class]);
    }

    public function test_rbac_direktori_kelola_sensitif_dan_ekspor_sdm_amil(): void
    {
        $kabagSau = User::factory()->create()->assignRole(['kabag_sau', 'amil']);
        $adminArsip = User::factory()->create()->assignRole(['admin_arsip', 'amil']);
        $waka4 = User::factory()->create()->assignRole(['waka_4', 'amil']);
        $kabagPengumpulan = User::factory()->create()->assignRole(['kabag_pengumpulan', 'amil']);
        $stafNonSau = User::factory()->create()->assignRole(['pelayanan_muzakki', 'amil']);
        $akunUpz = User::factory()->create()->assignRole('upz');

        $this->actingAs($kabagSau);
        $jabatan = Jabatan::where('kode', 'STAF_ARSIP_UMUM')->firstOrFail();
        $bidangUmum = Bidang::where('kode', 'umum')->firstOrFail();

        $amil = app(SimpanAmil::class)->jalankan([
            'nip' => 'NIA-2026-101',
            'nama' => 'Siti Aminah',
            'nik' => '3203014102900002',
            'jabatan_id' => $jabatan->id,
            'bidang_id' => $bidangUmum->id,
            'status_kepegawaian' => 'tetap',
            'status_aktif' => 'aktif',
        ]);

        app(SimpanDokumenAmil::class)->jalankan([
            'amil_id' => $amil->id,
            'jenis' => 'sk_pengangkatan',
            'judul' => 'SK Pengangkatan 2026',
            'nomor_dokumen' => 'SK/101/2026',
            'adalah_sk_aktif' => true,
            'berkas' => UploadedFile::fake()->create('sk-101.pdf', 100, 'application/pdf'),
        ]);

        // Staf non-SAU & UPZ eksternal ditolak di SDM
        $this->actingAs($stafNonSau)->get(route('umum.sdm.amil.index'))->assertForbidden();
        $this->actingAs($stafNonSau)->get(route('umum.sdm.amil.show', $amil->id))->assertForbidden();
        $this->actingAs($stafNonSau)->get(route('umum.sdm.jabatan.index'))->assertForbidden();
        $this->actingAs($akunUpz)->get(route('umum.sdm.amil.index'))->assertForbidden();

        // Kabag bidang lain (pengumpulan) hanya melihat direktori non-sensitif (NIK & dokumen null/kosong) dan ditolak kelola/ekspor
        $this->actingAs($kabagPengumpulan)
            ->get(route('umum.sdm.amil.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('akses.boleh_kelola', false)
                ->where('akses.boleh_lihat_sensitif', false)
                ->where('akses.boleh_ekspor', false)
                ->where('daftar_amil.0.nik_masked', null));

        $this->actingAs($kabagPengumpulan)
            ->get(route('umum.sdm.amil.show', $amil->id))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('amil.nik_masked', null)
                ->has('dokumen', 0));

        $this->actingAs($kabagPengumpulan)->get(route('umum.sdm.amil.ekspor-excel'))->assertForbidden();
        $this->actingAs($kabagPengumpulan)->post(route('umum.sdm.amil.store'), ['nama' => 'Ditolak'])->assertForbidden();

        // Waka IV melihat detail sensitif + dokumen & boleh ekspor, tetapi tidak boleh mutasi
        $this->actingAs($waka4)
            ->get(route('umum.sdm.amil.show', $amil->id))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('akses.boleh_kelola', false)
                ->where('akses.boleh_lihat_sensitif', true)
                ->where('amil.nik_masked', '3203**********02')
                ->has('dokumen', 1));

        $this->actingAs($waka4)->get(route('umum.sdm.amil.ekspor-excel'))->assertOk();
        $this->actingAs($waka4)->post(route('umum.sdm.amil.store'), ['nama' => 'Ditolak'])->assertForbidden();

        // Admin Arsip & Kabag SAU bisa kelola penuh
        $this->actingAs($adminArsip)
            ->get(route('umum.sdm.amil.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->where('akses.boleh_kelola', true));
    }

    public function test_crud_master_jabatan_dan_toggle_aktif_mencatat_audit_log(): void
    {
        $kabagSau = User::factory()->create()->assignRole(['kabag_sau', 'amil']);
        $bidangUmum = Bidang::where('kode', 'umum')->firstOrFail();

        $this->actingAs($kabagSau)
            ->post(route('umum.sdm.jabatan.simpan'), [
                'kode' => 'staf_it',
                'nama' => 'Staf Teknologi Informasi',
                'kelompok' => 'pendukung',
                'bidang_id' => $bidangUmum->id,
                'urutan' => 190,
            ])
            ->assertSessionHasNoErrors()
            ->assertRedirect();

        $jabatan = Jabatan::where('kode', 'STAF_IT')->firstOrFail();
        $this->assertTrue($jabatan->aktif);

        $this->actingAs($kabagSau)
            ->post(route('umum.sdm.jabatan.toggle'), ['id' => $jabatan->id])
            ->assertRedirect();

        $this->assertFalse($jabatan->fresh()->aktif);
        $this->assertTrue(
            AuditLog::where('entitas_tipe', Jabatan::class)
                ->where('entitas_id', $jabatan->id)
                ->where('aksi', 'toggle_jabatan')
                ->exists(),
        );
    }

    public function test_crud_amil_tanpa_akun_dan_penautan_akun_dari_sdm_serta_manajemen_pengguna(): void
    {
        $admin = User::factory()->create([
            'two_factor_secret' => 'JBSWY3DPEHPK3PXP',
            'two_factor_confirmed_at' => now(),
        ])->assignRole(['admin', 'amil']);
        $kabagSau = User::factory()->create()->assignRole(['kabag_sau', 'amil']);

        $jabatan = Jabatan::where('kode', 'STAF_PENDISTRIBUSIAN')->firstOrFail();
        $bidangDistribusi = Bidang::where('kode', 'distribusi')->firstOrFail();

        // 1. Tambah amil tanpa akun login
        $this->actingAs($kabagSau)
            ->post(route('umum.sdm.amil.store'), [
                'nip' => 'NIA-2026-202',
                'nama' => 'Dedi Kurniawan',
                'jabatan_id' => $jabatan->id,
                'bidang_id' => $bidangDistribusi->id,
                'status_kepegawaian' => 'kontrak',
                'status_aktif' => 'aktif',
                'tanggal_masuk' => '2026-02-01',
                'telepon' => '081299887766',
            ])
            ->assertSessionHasNoErrors()
            ->assertRedirect();

        $amil = Amil::where('nip', 'NIA-2026-202')->firstOrFail();
        $this->assertNull($amil->user);

        // 2. Tolak menautkan amil ke akun eksternal UPZ
        $akunUpz = User::factory()->create()->assignRole('upz');
        $this->actingAs($kabagSau)
            ->put(route('umum.sdm.amil.update', $amil->id), [
                'nip' => $amil->nip,
                'nama' => $amil->nama,
                'jabatan_id' => $jabatan->id,
                'bidang_id' => $bidangDistribusi->id,
                'status_kepegawaian' => 'kontrak',
                'status_aktif' => 'aktif',
                'user_id' => $akunUpz->id,
            ])
            ->assertSessionHasErrors('user_id');

        // 3. Tautkan dari Manajemen Pengguna saat membuat user baru
        $this->actingAs($admin)
            ->post(route('pengaturan.pengguna.simpan'), [
                'name' => 'Dedi Kurniawan',
                'email' => 'dedi@baznas.local',
                'password' => 'Rahasia123',
                'password_confirmation' => 'Rahasia123',
                'peran' => ['staf_pendistribusian'],
                'amil_id' => $amil->id,
            ])
            ->assertSessionHasNoErrors()
            ->assertRedirect();

        $userDedi = User::where('email', 'dedi@baznas.local')->firstOrFail();
        $this->assertSame($amil->id, $userDedi->amil_id);
        $this->assertSame('NIA-2026-202', $userDedi->profile?->nip);
        $this->assertSame($jabatan->nama, $userDedi->profile?->jabatan);

        // 4. User lain tidak boleh ditautkan ke amil yang sama
        $userLain = User::factory()->create()->assignRole(['perencanaan', 'amil']);
        $this->actingAs($admin)
            ->post(route('pengaturan.pengguna.simpan'), [
                'id' => $userLain->id,
                'name' => $userLain->name,
                'email' => $userLain->email,
                'peran' => ['perencanaan'],
                'amil_id' => $amil->id,
            ])
            ->assertSessionHasErrors('amil_id');
    }

    public function test_perlindungan_nik_unik_lintas_amil_dan_audit_bebas_nik_mentah(): void
    {
        $kabagSau = User::factory()->create()->assignRole(['kabag_sau', 'amil']);
        $userLain = User::factory()->create()->assignRole(['pelayanan_muzakki', 'amil']);
        $identitas = app(IdentitasPribadiService::class);

        UserProfile::create([
            'user_id' => $userLain->id,
            'nik_encrypted' => $identitas->enkripsi('3203011001900009'),
            'nik_hash' => $identitas->hashPencarian('3203011001900009'),
            'nik_masked' => '3203**********09',
        ]);

        // Ditolak jika NIK sudah dipakai user_profiles lain
        $this->actingAs($kabagSau)
            ->post(route('umum.sdm.amil.store'), [
                'nama' => 'Amil Duplikat NIK',
                'nik' => '3203011001900009',
                'status_kepegawaian' => 'tetap',
                'status_aktif' => 'aktif',
            ])
            ->assertSessionHasErrors('nik');

        // Berhasil dengan NIK unik dan audit log hanya menyimpan versi tersamarkan
        $this->actingAs($kabagSau)
            ->post(route('umum.sdm.amil.store'), [
                'nama' => 'Amil NIK Sah',
                'nik' => '3203011001900088',
                'status_kepegawaian' => 'tetap',
                'status_aktif' => 'aktif',
            ])
            ->assertSessionHasNoErrors();

        $amil = Amil::where('nama', 'Amil NIK Sah')->firstOrFail();
        $audit = AuditLog::where('entitas_tipe', Amil::class)
            ->where('entitas_id', $amil->id)
            ->where('aksi', 'buat_amil')
            ->firstOrFail();

        $this->assertSame('3203**********88', $audit->nilai_baru['nik_masked'] ?? null);
        $this->assertArrayNotHasKey('nik', $audit->nilai_baru ?? []);
        $this->assertArrayNotHasKey('nik_encrypted', $audit->nilai_baru ?? []);
    }

    public function test_riwayat_sk_masa_berlaku_pengaktifan_ulang_dan_arsip_lunak(): void
    {
        $kabagSau = User::factory()->create()->assignRole(['kabag_sau', 'amil']);
        $staf = User::factory()->create()->assignRole(['pelayanan_muzakki', 'amil']);

        $this->actingAs($kabagSau);
        $amil = app(SimpanAmil::class)->jalankan([
            'nama' => 'Rudi Hartono',
            'status_kepegawaian' => 'kontrak',
            'status_aktif' => 'aktif',
            'user_id' => $staf->id,
        ]);

        // Unggah SK pertama (kedaluwarsa) sebagai SK aktif
        $sk1 = app(SimpanDokumenAmil::class)->jalankan([
            'amil_id' => $amil->id,
            'jenis' => 'sk_kontrak',
            'judul' => 'SK Kontrak 2025',
            'nomor_dokumen' => 'SK-K/01/2025',
            'berlaku_mulai' => now()->subYear()->toDateString(),
            'berlaku_sampai' => now()->subDay()->toDateString(),
            'adalah_sk_aktif' => true,
            'berkas' => UploadedFile::fake()->create('sk-2025.pdf', 80, 'application/pdf'),
        ]);
        $this->assertSame('kedaluwarsa', $sk1->statusMasaBerlaku()['kode']);

        // Unggah SK kedua (segera habis dalam 30 hari) sebagai SK aktif -> SK pertama nonaktif
        $this->actingAs($kabagSau)
            ->post(route('umum.sdm.amil.dokumen.store', $amil->id), [
                'jenis' => 'sk_kontrak',
                'judul' => 'SK Kontrak 2026',
                'nomor_dokumen' => 'SK-K/02/2026',
                'berlaku_mulai' => now()->subMonths(11)->toDateString(),
                'berlaku_sampai' => now()->addDays(30)->toDateString(),
                'adalah_sk_aktif' => true,
                'berkas' => UploadedFile::fake()->create('sk-2026.pdf', 80, 'application/pdf'),
            ])
            ->assertSessionHasNoErrors()
            ->assertRedirect();

        $sk2 = AmilDokumen::where('nomor_dokumen', 'SK-K/02/2026')->firstOrFail();
        $this->assertFalse((bool) $sk1->fresh()->adalah_sk_aktif);
        $this->assertTrue((bool) $sk2->adalah_sk_aktif);
        $this->assertSame('SK-K/02/2026', $amil->fresh()->nomor_sk_terakhir);
        $this->assertSame('SK-K/02/2026', $staf->fresh()->profile?->nomor_sk);
        $this->assertSame('segera_habis', $amil->fresh('skAktif')->statusSkAktif()['kode']);

        // Arsipkan SK aktif tanpa hard delete
        $this->actingAs($kabagSau)
            ->post(route('umum.sdm.amil.dokumen.arsipkan', ['amil' => $amil->id, 'dokumen' => $sk2->id]))
            ->assertRedirect();

        $this->assertNotNull($sk2->fresh()->diarsipkan_at);
        $this->assertFalse((bool) $sk2->fresh()->adalah_sk_aktif);
        $this->assertNull($amil->fresh()->nomor_sk_terakhir);
        $this->assertNull($staf->fresh()->profile?->nomor_sk);
    }

    public function test_otorisasi_unduh_dokumen_kepegawaian_dan_akses_mandiri_di_profil(): void
    {
        $kabagSau = User::factory()->create()->assignRole(['kabag_sau', 'amil']);
        $kabagPengumpulan = User::factory()->create()->assignRole(['kabag_pengumpulan', 'amil']);
        $waka4 = User::factory()->create()->assignRole(['waka_4', 'amil']);
        $stafPemilik = User::factory()->create()->assignRole(['pelayanan_muzakki', 'amil']);
        $stafLain = User::factory()->create()->assignRole(['pelayanan_mustahik', 'amil']);
        $akunUpz = User::factory()->create()->assignRole('upz');

        $this->actingAs($kabagSau);
        $amil = app(SimpanAmil::class)->jalankan([
            'nama' => 'Nurul Hidayah',
            'status_kepegawaian' => 'tetap',
            'status_aktif' => 'aktif',
            'user_id' => $stafPemilik->id,
        ]);

        app(SimpanDokumenAmil::class)->jalankan([
            'amil_id' => $amil->id,
            'jenis' => 'sk_pengangkatan',
            'judul' => 'SK Tetap Nurul',
            'nomor_dokumen' => 'SK/NURUL/2026',
            'adalah_sk_aktif' => true,
            'berkas' => UploadedFile::fake()->create('sk-nurul.pdf', 80, 'application/pdf'),
        ]);

        $stafPemilik->refresh();

        // Staf pemilik tetap diblokir dari modul Umum/SDM, tetapi melihat & mengunduh SK pribadinya lewat /profil
        $this->actingAs($stafPemilik)->get('/umum')->assertForbidden();

        $responProfil = $this->actingAs($stafPemilik)
            ->get('/profil')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('profil/index')
                ->where('profil.tertaut_sdm', true)
                ->where('profil.nomor_sk', 'SK/NURUL/2026')
                ->has('dokumen_amil', 1));

        $unduhUrl = $responProfil->original->getData()['page']['props']['dokumen_amil'][0]['berkas_unduh_url'];
        $this->assertNotNull($unduhUrl);

        $this->actingAs($stafPemilik)->get($unduhUrl)->assertOk();
        $this->actingAs($waka4)->get($unduhUrl)->assertOk();
        $this->actingAs($kabagSau)->get($unduhUrl)->assertOk();

        // Staf lain, kabag bidang lain (bukan SAU), dan UPZ eksternal ditolak 403
        $this->actingAs($stafLain)->get($unduhUrl)->assertForbidden();
        $this->actingAs($kabagPengumpulan)->get($unduhUrl)->assertForbidden();
        $this->actingAs($akunUpz)->get($unduhUrl)->assertForbidden();
    }

    public function test_sinkronisasi_dua_arah_biodata_dan_foto_antara_profil_dan_amil(): void
    {
        $kabagSau = User::factory()->create()->assignRole(['kabag_sau', 'amil']);
        $staf = User::factory()->create(['name' => 'Nama Awal'])->assignRole(['pelayanan_muzakki', 'amil']);

        $this->actingAs($kabagSau);
        $amil = app(SimpanAmil::class)->jalankan([
            'nip' => 'NIA-SYNC-01',
            'nama' => 'Nama Awal',
            'status_kepegawaian' => 'tetap',
            'status_aktif' => 'aktif',
            'user_id' => $staf->id,
        ]);

        // Staf ubah biodata pribadi & unggah foto dari /profil
        $this->actingAs($staf)
            ->patch('/profil', [
                'name' => 'Nama Diperbarui Mandiri',
                'email' => $staf->email,
                'telepon' => '081355667788',
                'nik' => '3203011203940005',
                'tempat_lahir' => 'Cianjur',
                'tanggal_lahir' => '1994-03-12',
                'jenis_kelamin' => 'L',
                'pendidikan_terakhir' => 'S2',
                'alamat' => 'Jl. Siliwangi Cianjur',
                // Field kepegawaian tidak boleh berubah oleh staf
                'nip' => 'NIA-PALSU',
            ])
            ->assertSessionHasNoErrors();

        $this->actingAs($staf)
            ->post('/profil/foto', [
                'foto' => UploadedFile::fake()->image('mandiri.jpg', 300, 300),
            ])
            ->assertSessionHasNoErrors();

        $amil->refresh();
        $this->assertSame('Nama Diperbarui Mandiri', $amil->nama);
        $this->assertSame('081355667788', $amil->telepon);
        $this->assertSame('3203**********05', $amil->nik_masked);
        $this->assertSame('Cianjur', $amil->tempat_lahir);
        $this->assertSame('S2', $amil->pendidikan_terakhir);
        $this->assertSame('NIA-SYNC-01', $amil->nip);
        $this->assertNotNull($amil->foto_berkas_id);

        // Bidang SAU mengubah jabatan & NIP amil -> otomatis tersinkron ke profil staf
        $jabatanBaru = Jabatan::where('kode', 'STAF_LAYANAN_MUZAKKI')->firstOrFail();
        $bidangPengumpulan = Bidang::where('kode', 'pengumpulan')->firstOrFail();

        $this->actingAs($kabagSau)
            ->put(route('umum.sdm.amil.update', $amil->id), [
                'nip' => 'NIA-BARU-99',
                'nama' => $amil->nama,
                'jabatan_id' => $jabatanBaru->id,
                'bidang_id' => $bidangPengumpulan->id,
                'status_kepegawaian' => 'pimpinan',
                'status_aktif' => 'aktif',
            ])
            ->assertSessionHasNoErrors();

        $staf->refresh()->load('profile');
        $this->assertSame('NIA-BARU-99', $staf->profile?->nip);
        $this->assertSame($jabatanBaru->nama, $staf->profile?->jabatan);
        $this->assertSame($bidangPengumpulan->id, $staf->profile?->bidang_id);
        $this->assertSame('pimpinan', $staf->profile?->status_kepegawaian);
    }

    public function test_ekspor_excel_daftar_amil_berhasil_diunduh(): void
    {
        $kabagSau = User::factory()->create()->assignRole(['kabag_sau', 'amil']);

        $this->actingAs($kabagSau);
        app(SimpanAmil::class)->jalankan([
            'nip' => 'NIA-XLS-01',
            'nama' => 'Amil Ekspor',
            'nik' => '3203011505920007',
            'status_kepegawaian' => 'tetap',
            'status_aktif' => 'aktif',
        ]);

        $response = $this->actingAs($kabagSau)->get(route('umum.sdm.amil.ekspor-excel'));
        $response->assertOk();
        $this->assertStringContainsString(
            'spreadsheetml.sheet',
            (string) $response->headers->get('content-type'),
        );
    }
}
