<?php

namespace Tests\Feature\Settings;

use App\Actions\Administrasi\CatatSuratMasuk;
use App\Actions\Administrasi\DisposisiSuratMasuk;
use App\Actions\Sdm\SimpanAmil;
use App\Models\AuditLog;
use App\Models\Bidang;
use App\Models\Desa;
use App\Models\DisposisiSurat;
use App\Models\Jabatan;
use App\Models\JenisUpz;
use App\Models\LoginHistory;
use App\Models\Notifikasi;
use App\Models\Upz;
use App\Models\User;
use App\Models\UserProfile;
use App\Services\IdentitasPribadiService;
use Database\Seeders\BidangSeeder;
use Database\Seeders\JabatanSeeder;
use Database\Seeders\JenisUpzSeeder;
use Database\Seeders\MasterOperasionalSeeder;
use Database\Seeders\PeranSeeder;
use Database\Seeders\WilayahSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class ProfileUpdateTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('private');
        $this->seed([PeranSeeder::class, BidangSeeder::class, JabatanSeeder::class]);
    }

    public function test_halaman_profil_terpisah_ditampilkan_dan_settings_profile_diarahkan(): void
    {
        $user = User::factory()->create()->assignRole(['pelayanan_muzakki', 'amil']);

        LoginHistory::create([
            'user_id' => $user->id,
            'identitas' => $user->email,
            'ip_address' => '127.0.0.1',
            'user_agent' => 'PestTestBrowser',
            'hasil' => 'berhasil',
            'waktu' => now(),
        ]);

        $this->actingAs($user)
            ->get('/settings/profile')
            ->assertRedirect('/profil');

        $this->actingAs($user)
            ->get('/profil')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('profil/index')
                ->where('akun.email', $user->email)
                ->where('akun.adalah_upz', false)
                ->has('riwayat_login', 1)
                ->has('profil')
                ->has('disposisi_surat'));
    }

    public function test_pengguna_dapat_memperbarui_biodata_pribadi_dan_field_kepegawaian_tetap_terlindungi(): void
    {
        $bidangPengumpulan = Bidang::where('kode', 'pengumpulan')->firstOrFail();
        $user = User::factory()->create()->assignRole(['pelayanan_muzakki', 'amil']);

        UserProfile::create([
            'user_id' => $user->id,
            'nip' => 'NIA-2026-001',
            'jabatan' => 'Staf Penghimpunan',
            'bidang_id' => $bidangPengumpulan->id,
            'status_kepegawaian' => 'tetap',
            'nomor_sk' => 'SK/001/2026',
        ]);

        $response = $this->actingAs($user)
            ->patch('/profil', [
                'name' => 'Ahmad Fauzi',
                'email' => 'ahmad.fauzi@example.com',
                'telepon' => '081234567890',
                'nik' => '3203011508950001',
                'tempat_lahir' => 'Cianjur',
                'tanggal_lahir' => '1995-08-15',
                'jenis_kelamin' => 'L',
                'pendidikan_terakhir' => 'D4/S1',
                'alamat' => 'Jl. Raya Bandung No. 10, Cianjur',
                // Coba sisipkan field kepegawaian yang seharusnya read-only bagi pengguna
                'nip' => 'NIA-PALSU-999',
                'jabatan' => 'Ketua Palsu',
                'status_kepegawaian' => 'pimpinan',
                'nomor_sk' => 'SK-PALSU',
            ]);

        $response->assertSessionHasNoErrors()
            ->assertRedirect('/profil');

        $user->refresh();
        $user->load('profile');

        $this->assertSame('Ahmad Fauzi', $user->name);
        $this->assertSame('ahmad.fauzi@example.com', $user->email);
        $this->assertNull($user->email_verified_at);

        $identitas = app(IdentitasPribadiService::class);
        $this->assertSame('081234567890', $user->profile->telepon);
        $this->assertSame('3203011508950001', $identitas->dekripsi($user->profile->nik_encrypted));
        $this->assertSame($identitas->hashPencarian('3203011508950001'), $user->profile->nik_hash);
        $this->assertSame('3203**********01', $user->profile->nik_masked);
        $this->assertSame('Cianjur', $user->profile->tempat_lahir);
        $this->assertSame('1995-08-15', $user->profile->tanggal_lahir?->toDateString());
        $this->assertSame('L', $user->profile->jenis_kelamin);
        $this->assertSame('D4/S1', $user->profile->pendidikan_terakhir);

        // Field kepegawaian tidak berubah
        $this->assertSame('NIA-2026-001', $user->profile->nip);
        $this->assertSame('Staf Penghimpunan', $user->profile->jabatan);
        $this->assertSame('tetap', $user->profile->status_kepegawaian);
        $this->assertSame('SK/001/2026', $user->profile->nomor_sk);

        // Audit log mencatat perubahan dengan NIK tersamarkan tanpa NIK mentah
        $audit = AuditLog::where('entitas_tipe', User::class)
            ->where('entitas_id', $user->id)
            ->where('aksi', 'ubah_profil_mandiri')
            ->first();

        $this->assertNotNull($audit);
        $this->assertSame('3203**********01', $audit->nilai_baru['nik_masked'] ?? null);
        $this->assertArrayNotHasKey('nik', $audit->nilai_baru ?? []);
        $this->assertArrayNotHasKey('nik_encrypted', $audit->nilai_baru ?? []);
    }

    public function test_email_verification_status_is_unchanged_when_the_email_address_is_unchanged(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)
            ->patch('/profil', [
                'name' => 'Nama Diperbarui',
                'email' => $user->email,
            ]);

        $response->assertSessionHasNoErrors()
            ->assertRedirect('/profil');

        $this->assertNotNull($user->refresh()->email_verified_at);
    }

    public function test_unggah_dan_hapus_foto_profil_serta_otorisasi_upz(): void
    {
        $this->seed([WilayahSeeder::class, JenisUpzSeeder::class]);

        $jenis = JenisUpz::firstOrFail();
        $desa = Desa::firstOrFail();
        $upz1 = Upz::create([
            'kode' => 'UPZ-PRF-1',
            'nama' => 'UPZ Profil Satu',
            'jenis_upz_id' => $jenis->id,
            'desa_id' => $desa->id,
            'ketua' => 'Ketua Satu',
            'alamat' => 'Cianjur',
            'pic_nama' => 'PIC Satu',
            'pic_telepon' => '081111111111',
            'aktif' => true,
        ]);
        $upz2 = Upz::create([
            'kode' => 'UPZ-PRF-2',
            'nama' => 'UPZ Profil Dua',
            'jenis_upz_id' => $jenis->id,
            'desa_id' => $desa->id,
            'ketua' => 'Ketua Dua',
            'alamat' => 'Cianjur',
            'pic_nama' => 'PIC Dua',
            'pic_telepon' => '081222222222',
            'aktif' => true,
        ]);

        $akunUpz1 = User::factory()->create(['upz_id' => $upz1->id])->assignRole('upz');
        $akunUpz2 = User::factory()->create(['upz_id' => $upz2->id])->assignRole('upz');

        $this->actingAs($akunUpz1)
            ->post('/profil/foto', [
                'foto' => UploadedFile::fake()->image('avatar.jpg', 200, 200),
            ])
            ->assertSessionHasNoErrors()
            ->assertRedirect('/profil');

        $akunUpz1->refresh()->load('profile.fotoBerkas');
        $this->assertNotNull($akunUpz1->profile?->foto_berkas_id);

        $avatarUrl = $akunUpz1->avatarUrl();
        $this->assertNotNull($avatarUrl);

        // Pemilik akun UPZ boleh mengakses foto profilnya sendiri
        $this->actingAs($akunUpz1)->get($avatarUrl)->assertOk();
        // Akun UPZ lain tidak boleh mengakses foto milik UPZ1
        $this->actingAs($akunUpz2)->get($avatarUrl)->assertForbidden();

        // Hapus foto profil
        $this->actingAs($akunUpz1)
            ->delete('/profil/foto')
            ->assertRedirect('/profil');

        $this->assertNull($akunUpz1->fresh()->profile?->foto_berkas_id);
        $this->assertTrue(AuditLog::where('entitas_tipe', User::class)->where('entitas_id', $akunUpz1->id)->where('aksi', 'unggah_foto_profil')->exists());
        $this->assertTrue(AuditLog::where('entitas_tipe', User::class)->where('entitas_id', $akunUpz1->id)->where('aksi', 'hapus_foto_profil')->exists());
    }

    public function test_endpoint_hapus_akun_mandiri_dinonaktifkan(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->delete('/settings/profile', [
                'password' => 'password',
            ])
            ->assertStatus(405);

        $this->actingAs($user)
            ->delete('/profil', [
                'password' => 'password',
            ])
            ->assertStatus(405);

        $this->assertNotNull($user->fresh());
    }

    public function test_admin_dapat_mengelola_data_kepegawaian_amil_di_manajemen_pengguna(): void
    {
        $admin = User::factory()->create([
            'two_factor_secret' => 'JBSWY3DPEHPK3PXP',
            'two_factor_confirmed_at' => now(),
        ])->assignRole(['admin', 'amil']);

        $bidangDistribusi = Bidang::where('kode', 'distribusi')->firstOrFail();
        $jabatanDistribusi = Jabatan::where('kode', 'STAF_PENDISTRIBUSIAN')->firstOrFail();

        $this->actingAs($admin);
        $amil = app(SimpanAmil::class)->jalankan([
            'nip' => 'NIA-DIST-007',
            'nama' => 'Staf Penyaluran Baru',
            'jabatan_id' => $jabatanDistribusi->id,
            'bidang_id' => $bidangDistribusi->id,
            'status_kepegawaian' => 'kontrak',
            'status_aktif' => 'aktif',
            'tanggal_masuk' => '2026-01-15',
            'nomor_sk_terakhir' => 'SK-AMIL/007/2026',
            'telepon' => '081344556677',
        ]);

        $this->actingAs($admin)
            ->post(route('pengaturan.pengguna.simpan'), [
                'name' => 'Staf Penyaluran Baru',
                'email' => 'staf.penyaluran@baznas.local',
                'password' => 'Rahasia123',
                'password_confirmation' => 'Rahasia123',
                'peran' => ['staf_pendistribusian'],
                'amil_id' => $amil->id,
            ])
            ->assertRedirect();

        $staf = User::where('email', 'staf.penyaluran@baznas.local')->firstOrFail();
        $this->assertSame($amil->id, $staf->amil_id);
        $this->assertSame('NIA-DIST-007', $staf->profile?->nip);
        $this->assertSame($jabatanDistribusi->nama, $staf->profile?->jabatan);
        $this->assertSame($bidangDistribusi->id, $staf->profile?->bidang_id);
        $this->assertSame('kontrak', $staf->profile?->status_kepegawaian);

        $this->actingAs($staf)
            ->get('/profil')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('profil/index')
                ->where('profil.tertaut_sdm', true)
                ->where('profil.nip', 'NIA-DIST-007')
                ->where('profil.jabatan', $jabatanDistribusi->nama)
                ->where('profil.bidang_nama', $bidangDistribusi->nama)
                ->where('profil.status_kepegawaian_label', 'Pelaksana Kontrak'));
    }

    public function test_akun_upz_melihat_info_upz_di_profil_dan_ditolak_di_disposisi_surat(): void
    {
        $this->seed([WilayahSeeder::class, JenisUpzSeeder::class]);

        $jenis = JenisUpz::firstOrFail();
        $desa = Desa::firstOrFail();
        $upz = Upz::create([
            'kode' => 'UPZ-INFO-1',
            'nama' => 'UPZ Masjid Agung',
            'jenis_upz_id' => $jenis->id,
            'desa_id' => $desa->id,
            'ketua' => 'H. Ahmad',
            'alamat' => 'Alun-alun Cianjur',
            'pic_nama' => 'Budi',
            'pic_telepon' => '081900001111',
            'aktif' => true,
        ]);

        $akunUpz = User::factory()->create(['upz_id' => $upz->id])->assignRole('upz');

        $this->actingAs($akunUpz)
            ->get('/profil')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('profil/index')
                ->where('akun.adalah_upz', true)
                ->where('info_upz.nama', 'UPZ Masjid Agung'));

        $this->actingAs($akunUpz)
            ->get(route('disposisi-surat.index'))
            ->assertForbidden();
    }

    public function test_staf_non_sau_diblokir_dari_modul_umum_tetapi_dapat_menindaklanjuti_disposisi_surat_miliknya(): void
    {
        $this->seed(MasterOperasionalSeeder::class);

        $adminArsip = User::factory()->create()->assignRole(['admin_arsip', 'amil']);
        $ketua = User::factory()->create()->assignRole(['ketua', 'amil']);
        $stafPengumpulan = User::factory()->create()->assignRole(['pelayanan_muzakki', 'amil']);
        $stafLain = User::factory()->create()->assignRole(['pelayanan_mustahik', 'amil']);

        $this->actingAs($adminArsip);
        $suratDenganDisposisi = app(CatatSuratMasuk::class)->jalankan([
            'nomor_surat' => '010/UND/2026',
            'tanggal_surat' => '2026-12-17',
            'tanggal_terima' => '2026-12-17',
            'pengirim' => 'Pemkab Cianjur',
            'perihal' => 'Rakor Pengumpulan Zakat ASN',
            'sifat' => 'penting',
            'langsung_teruskan_ketua' => true,
            'berkas' => UploadedFile::fake()->create('lampiran.pdf', 50, 'application/pdf'),
        ]);

        $suratTanpaDisposisi = app(CatatSuratMasuk::class)->jalankan([
            'nomor_surat' => '011/UND/2026',
            'tanggal_surat' => '2026-12-17',
            'tanggal_terima' => '2026-12-17',
            'pengirim' => 'Kemenag',
            'perihal' => 'Surat Internal SAU',
            'sifat' => 'biasa',
            'langsung_teruskan_ketua' => false,
        ]);

        $this->actingAs($ketua);
        app(DisposisiSuratMasuk::class)->jalankan([
            'surat_masuk_id' => $suratDenganDisposisi->id,
            'kepada_user_ids' => [$stafPengumpulan->id],
            'instruksi' => 'Siapkan data muzakki ASN untuk rakor.',
        ]);

        // Notifikasi untuk staf non-SAU langsung mengarah ke /disposisi-surat/{id}
        $notif = Notifikasi::where('user_id', $stafPengumpulan->id)
            ->where('ref_id', $suratDenganDisposisi->id)
            ->firstOrFail();
        $this->assertSame("/disposisi-surat/{$suratDenganDisposisi->id}", $notif->tautan);

        // Notifikasi lama bertautan /umum/surat/masuk/{id} otomatis dialihkan ke /disposisi-surat/{id}
        $notifLama = Notifikasi::create([
            'user_id' => $stafPengumpulan->id,
            'jenis' => 'disposisi_surat_masuk',
            'judul' => 'Disposisi Lama',
            'pesan' => 'Tautan lama',
            'tautan' => "/umum/surat/masuk/{$suratDenganDisposisi->id}",
        ]);
        $this->actingAs($stafPengumpulan)
            ->post(route('notifikasi.baca', $notifLama->id))
            ->assertRedirect(route('disposisi-surat.show', $suratDenganDisposisi->id));

        // Staf non-SAU diblokir dari seluruh rute /umum/* meskipun memiliki peran amil
        $this->actingAs($stafPengumpulan)->get('/umum')->assertForbidden();
        $this->actingAs($stafPengumpulan)->get(route('umum.upz.index'))->assertForbidden();
        $this->actingAs($stafPengumpulan)->get(route('umum.surat.masuk.index'))->assertForbidden();
        $this->actingAs($stafPengumpulan)->get(route('umum.surat.masuk.show', $suratDenganDisposisi->id))->assertForbidden();
        $this->actingAs($stafPengumpulan)->get(route('umum.arsip.index'))->assertForbidden();

        // Staf non-SAU dapat mengakses halaman mandiri /disposisi-surat & surat yang didisposisikan kepadanya
        $this->actingAs($stafPengumpulan)
            ->get(route('disposisi-surat.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('disposisi-surat/index')
                ->where('ringkasan.menunggu', 1));

        $responShow = $this->actingAs($stafPengumpulan)
            ->get(route('disposisi-surat.show', $suratDenganDisposisi->id))
            ->assertOk();

        $berkasUrl = $responShow->original->getData()['page']['props']['surat']['berkas_unduh_url'];
        $this->assertNotNull($berkasUrl);
        $this->actingAs($stafPengumpulan)->get($berkasUrl)->assertOk();

        // Staf non-SAU tetap ditolak melihat surat yang TIDAK didisposisikan kepadanya
        $this->actingAs($stafPengumpulan)->get(route('disposisi-surat.show', $suratTanpaDisposisi->id))->assertForbidden();
        $this->actingAs($stafLain)->get(route('disposisi-surat.show', $suratDenganDisposisi->id))->assertForbidden();

        // Staf non-SAU dapat menyelesaikan disposisinya lewat rute mandiri
        $disposisiId = DisposisiSurat::where('surat_masuk_id', $suratDenganDisposisi->id)
            ->where('kepada_user_id', $stafPengumpulan->id)
            ->value('id');

        $this->actingAs($stafPengumpulan)
            ->post(route('disposisi-surat.selesai', ['suratMasuk' => $suratDenganDisposisi->id, 'disposisiSurat' => $disposisiId]), [
                'catatan_tindak_lanjut' => 'Data muzakki ASN sudah disiapkan.',
            ])
            ->assertRedirect();

        $this->assertSame('selesai', $suratDenganDisposisi->fresh()->status_kode);
    }

    public function test_halaman_pengaturan_akun_dapat_diakses_oleh_pengguna_non_pkp(): void
    {
        $user = User::factory()->create()->assignRole(['pelayanan_muzakki', 'amil']);

        $this->actingAs($user)->get('/settings/password')->assertOk();
        $this->actingAs($user)->get('/settings/two-factor')->assertOk();
        $this->actingAs($user)->get('/settings/appearance')->assertOk();
    }
}
