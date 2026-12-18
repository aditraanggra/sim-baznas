<?php

use App\Actions\Distribusi\BuatPermohonan;
use App\Actions\Distribusi\PerbaruiPermohonan;
use App\Actions\Distribusi\ProsesLangkahPermohonan;
use App\Actions\Distribusi\RollbackPermohonan;
use App\Actions\Keuangan\SimpanPengeluaranKas;
use App\Models\Asnaf;
use App\Models\Desa;
use App\Models\PengeluaranKas;
use App\Models\Permohonan;
use App\Models\Program;
use App\Models\SumberDana;
use App\Models\User;
use App\Services\PenomoranService;
use Database\Seeders\BidangSeeder;
use Database\Seeders\CoaPsak109Seeder;
use Database\Seeders\MasterDanaSeeder;
use Database\Seeders\MasterOperasionalSeeder;
use Database\Seeders\PeranSeeder;
use Database\Seeders\PosAnggaranAlurBaruSeeder;
use Database\Seeders\PosAnggaranSeeder;
use Database\Seeders\WilayahSeeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function (): void {
    $this->seed([
        PeranSeeder::class,
        BidangSeeder::class,
        WilayahSeeder::class,
        MasterDanaSeeder::class,
        MasterOperasionalSeeder::class,
        PosAnggaranSeeder::class,
        PosAnggaranAlurBaruSeeder::class,
        CoaPsak109Seeder::class,
    ]);
});

function buatUserPeran(string|array $peran): User
{
    $user = User::factory()->create(['status' => 'aktif']);
    $user->assignRole($peran);

    return $user;
}

it('no_agenda otomatis bertambah berurutan meski dikirim dari pratinjau form atau diubah ke urutan lebih tinggi', function (): void {
    $pelayanan = buatUserPeran(['pelayanan_mustahik', 'amil']);
    $this->actingAs($pelayanan);

    $program = Program::where('sub_bidang', 'pendistribusian')->firstOrFail();
    $desa = Desa::firstOrFail();

    // 1. Pratinjau awal bernomor urut 0001.
    $nomor1 = null;
    $this->get(route('distribusi.permohonan.create'))
        ->assertOk()
        ->assertInertia(function (Assert $page) use (&$nomor1): void {
            $props = $page->toArray()['props'];
            $nomor1 = $props['no_agenda_berikutnya'];
            expect($nomor1)->toBe('0001');
        });

    // 2. Simpan permohonan memakai nilai prefill no_agenda dari form -> sequence tersinkron ke 1.
    app(BuatPermohonan::class)->jalankan([
        'no_agenda' => $nomor1,
        'jenis_pemohon' => 'perorangan',
        'pemohon_sama_mustahik' => true,
        'penerima_manfaat' => [[
            'nama' => 'Ibu Siti Pertama',
            'desa_id' => $desa->id,
            'kecamatan_id' => $desa->kecamatan_id,
        ]],
        'program_id' => $program->id,
        'perihal' => 'Bantuan pangan pertama',
    ]);

    // 3. Halaman create berikutnya langsung mempratinjau 0002.
    $this->get(route('distribusi.permohonan.create'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('no_agenda_berikutnya', '0002'));

    // 4. Petugas mengubah manual ke 0005 -> berikutnya harus melompat ke 0006.
    $nomor5 = preg_replace('/^\d{4}/', '0005', (string) $nomor1);
    app(BuatPermohonan::class)->jalankan([
        'no_agenda' => $nomor5,
        'jenis_pemohon' => 'perorangan',
        'pemohon_sama_mustahik' => true,
        'penerima_manfaat' => [[
            'nama' => 'Bapak Ahmad Kelima',
            'desa_id' => $desa->id,
            'kecamatan_id' => $desa->kecamatan_id,
        ]],
        'program_id' => $program->id,
        'perihal' => 'Bantuan usaha kelima',
    ]);

    $this->get(route('distribusi.permohonan.create'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('no_agenda_berikutnya', '0006'));

    // 5. Jika sequence tertinggal di DB sementara 0006 sudah terpakai di tabel permohonan, pratinjau melewati ke 0007.
    $nomor6 = preg_replace('/^\d{4}/', '0006', (string) $nomor1);
    $penomoran = app(PenomoranService::class);
    app(BuatPermohonan::class)->jalankan([
        'no_agenda' => $nomor6,
        'jenis_pemohon' => 'perorangan',
        'pemohon_sama_mustahik' => true,
        'penerima_manfaat' => [[
            'nama' => 'Ibu Rahma Keenam',
            'desa_id' => $desa->id,
            'kecamatan_id' => $desa->kecamatan_id,
        ]],
        'program_id' => $program->id,
        'perihal' => 'Bantuan kesehatan keenam',
    ]);
    DB::table('nomor_sequence')
        ->where('jenis_nomor', 'permohonan')
        ->where('tahun', (int) now()->year)
        ->update(['nilai_terakhir' => 5]);

    $pratinjau = $penomoran->pratinjauBerikutnyaTersedia(
        'permohonan',
        fn (string $k): bool => Permohonan::cariDuplikatNomor($k) !== null,
        now(),
    );
    expect($pratinjau)->toBe('0007');
});

it('validasi duplikat no_agenda real-time dan saat simpan (buat & perbarui)', function (): void {
    $pelayanan = buatUserPeran(['pelayanan_mustahik', 'amil']);
    $kabag = buatUserPeran(['kabag_pendis_pendag', 'amil']);
    $program = Program::where('sub_bidang', 'pendistribusian')->firstOrFail();
    $desa = Desa::firstOrFail();

    $this->actingAs($pelayanan);
    $permohonan1 = app(BuatPermohonan::class)->jalankan([
        'no_agenda' => 'AGD-UNIK-001',
        'tanggal' => '2026-12-01',
        'jenis_pemohon' => 'perorangan',
        'pemohon_sama_mustahik' => true,
        'penerima_manfaat' => [[
            'nama' => 'Pak Hasan',
            'desa_id' => $desa->id,
            'kecamatan_id' => $desa->kecamatan_id,
        ]],
        'program_id' => $program->id,
        'perihal' => 'Permohonan pertama',
    ]);

    $permohonan2 = app(BuatPermohonan::class)->jalankan([
        'no_agenda' => 'AGD-UNIK-002',
        'tanggal' => '2026-12-01',
        'jenis_pemohon' => 'perorangan',
        'pemohon_sama_mustahik' => true,
        'penerima_manfaat' => [[
            'nama' => 'Ibu Fatimah',
            'desa_id' => $desa->id,
            'kecamatan_id' => $desa->kecamatan_id,
        ]],
        'program_id' => $program->id,
        'perihal' => 'Permohonan kedua',
    ]);

    // Endpoint real-time mendeteksi duplikat (termasuk beda huruf besar/kecil & spasi).
    $this->getJson(route('distribusi.permohonan.cek-no-agenda', ['no_agenda' => ' agd-unik-001 ']))
        ->assertOk()
        ->assertJson([
            'duplikat' => true,
            'permohonan' => [
                'id' => $permohonan1->id,
                'nomor' => 'AGD-UNIK-001',
                'pemohon_nama' => 'Pak Hasan',
                'tanggal' => '01/12/2026',
            ],
        ]);

    // Kecualikan ID sendiri pada mode edit tidak dianggap duplikat.
    $this->getJson(route('distribusi.permohonan.cek-no-agenda', [
        'no_agenda' => 'AGD-UNIK-001',
        'kecualikan_id' => $permohonan1->id,
    ]))
        ->assertOk()
        ->assertJson(['duplikat' => false, 'permohonan' => null]);

    // Nomor unik aman digunakan.
    $this->getJson(route('distribusi.permohonan.cek-no-agenda', ['no_agenda' => 'AGD-BARU-999']))
        ->assertOk()
        ->assertJson(['duplikat' => false, 'permohonan' => null]);

    // BuatPermohonan menolak duplikat dengan pesan informatif pada no_agenda.
    expect(fn () => app(BuatPermohonan::class)->jalankan([
        'no_agenda' => 'agd-unik-001',
        'jenis_pemohon' => 'perorangan',
        'pemohon_sama_mustahik' => true,
        'penerima_manfaat' => [[
            'nama' => 'Pemohon Lain',
            'desa_id' => $desa->id,
            'kecamatan_id' => $desa->kecamatan_id,
        ]],
        'program_id' => $program->id,
        'perihal' => 'Duplikat',
    ]))->toThrow(ValidationException::class, 'Pak Hasan');

    // Rollback permohonan2 ke revisi_pelayanan lalu uji PerbaruiPermohonan menolak no_agenda milik permohonan1, tetapi mengizinkan no_agenda sendiri.
    $this->actingAs($kabag);
    app(RollbackPermohonan::class)->jalankan([
        'permohonan_id' => $permohonan2->id,
        'status_tujuan' => 'revisi_pelayanan',
        'alasan_rollback' => 'Perlu perbaikan nomor agenda dan berkas.',
    ]);

    $this->actingAs($pelayanan);
    expect(fn () => app(PerbaruiPermohonan::class)->jalankan([
        'permohonan_id' => $permohonan2->id,
        'no_agenda' => 'AGD-UNIK-001',
        'jenis_pemohon' => 'perorangan',
        'pemohon_sama_mustahik' => true,
        'penerima_manfaat' => [[
            'mustahik_id' => $permohonan2->mustahik_id,
            'nama' => 'Ibu Fatimah',
            'desa_id' => $desa->id,
            'kecamatan_id' => $desa->kecamatan_id,
        ]],
        'program_id' => $program->id,
    ]))->toThrow(ValidationException::class, 'Pak Hasan');

    $hasil = app(PerbaruiPermohonan::class)->jalankan([
        'permohonan_id' => $permohonan2->id,
        'no_agenda' => 'AGD-UNIK-002',
        'jenis_pemohon' => 'perorangan',
        'pemohon_sama_mustahik' => true,
        'penerima_manfaat' => [[
            'mustahik_id' => $permohonan2->mustahik_id,
            'nama' => 'Ibu Fatimah',
            'desa_id' => $desa->id,
            'kecamatan_id' => $desa->kecamatan_id,
        ]],
        'program_id' => $program->id,
    ]);
    expect($hasil->nomor)->toBe('AGD-UNIK-002');
});

it('shared prop disposisi_saya_count mencerminkan antrean disposisi aktif per peran dan kembali 0 saat selesai', function (): void {
    $pelayanan = buatUserPeran(['pelayanan_mustahik', 'amil']);
    $kabag = buatUserPeran(['kabag_pendis_pendag', 'amil']);
    $staf = buatUserPeran(['staf_pendistribusian', 'amil']);
    $waka2 = buatUserPeran(['waka_2', 'amil']);
    $ketua = buatUserPeran(['ketua', 'amil']);
    $admin = buatUserPeran('admin');

    $program = Program::where('sub_bidang', 'pendistribusian')->firstOrFail();
    $zm = SumberDana::where('kode', 'ZM')->firstOrFail();
    $fakir = Asnaf::where('kode', 'ilike', 'fakir')->firstOrFail();
    $desa = Desa::firstOrFail();

    // Awal kosong -> semua 0.
    $this->actingAs($kabag)
        ->get(route('distribusi.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $p) => $p->where('disposisi_saya_count', 0));

    // Buat permohonan -> masuk ke antrean Kabag (dan Admin).
    $this->actingAs($pelayanan);
    $permohonan = app(BuatPermohonan::class)->jalankan([
        'jenis_pemohon' => 'perorangan',
        'pemohon_sama_mustahik' => true,
        'penerima_manfaat' => [[
            'nama' => 'Pak Suryana',
            'desa_id' => $desa->id,
            'kecamatan_id' => $desa->kecamatan_id,
        ]],
        'program_id' => $program->id,
        'nominal_diajukan' => 1_000_000,
    ]);

    $this->actingAs($kabag)
        ->get(route('distribusi.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $p) => $p->where('disposisi_saya_count', 1));

    $this->actingAs($admin)
        ->get(route('distribusi.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $p) => $p->where('disposisi_saya_count', 1));

    $this->actingAs($staf)
        ->get(route('distribusi.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $p) => $p->where('disposisi_saya_count', 0));

    // Kabag meneruskan ke asesmen -> berpindah ke Staf (Kabag & Staf keduanya bisa lihat tahap asesmen, Admin tetap 1).
    $this->actingAs($kabag);
    app(ProsesLangkahPermohonan::class)->jalankan([
        'permohonan_id' => $permohonan->id,
        'sumber_dana_id' => $zm->id,
        'asnaf_id' => $fakir->id,
        'waka_tujuan_peran' => 'waka_2',
        'petugas_lapangan_id' => $staf->id,
    ]);

    $this->actingAs($staf)
        ->get(route('distribusi.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $p) => $p->where('disposisi_saya_count', 1));

    // Selesaikan seluruh langkah hingga dicairkan -> semua counter kembali 0.
    app(ProsesLangkahPermohonan::class)->jalankan([
        'permohonan_id' => $permohonan->id,
        'catatan_asesmen' => 'Layak dibantu sesuai hasil survei.',
        'nominal_usulan' => 1_000_000,
    ]);
    $this->actingAs($waka2);
    app(ProsesLangkahPermohonan::class)->jalankan(['permohonan_id' => $permohonan->id, 'nominal_usulan' => 1_000_000]);
    $this->actingAs($ketua);
    app(ProsesLangkahPermohonan::class)->jalankan(['permohonan_id' => $permohonan->id, 'nominal_disetujui' => 1_000_000]);
    $keuangan = buatUserPeran(['keuangan', 'amil']);
    $this->actingAs($keuangan);
    app(SimpanPengeluaranKas::class)->jalankan([
        'tanggal' => now()->toDateString(),
        'jenis' => PengeluaranKas::JENIS_PENYALURAN_BANTUAN,
        'permohonan_id' => $permohonan->id,
        'penerima' => $staf->name,
        'uraian' => "Penyerahan dana {$permohonan->nomor}",
        'langsung_final' => true,
    ]);
    $this->actingAs($pelayanan);
    app(ProsesLangkahPermohonan::class)->jalankan([
        'permohonan_id' => $permohonan->id,
        'nominal_realisasi' => 1_000_000,
        'tanggal_realisasi' => now()->toDateString(),
        'penerima_bantuan_tipe' => 'penerima_manfaat',
    ]);

    foreach ([$kabag, $staf, $waka2, $ketua, $pelayanan, $admin] as $user) {
        $this->actingAs($user)
            ->get(route('distribusi.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $p) => $p->where('disposisi_saya_count', 0));
    }
});

it('RBAC Perencanaan RKAT (semua bidang) & Saldo Dana: penuh untuk Kabag bidang/Admin, read-only untuk Pimpinan & Kabag lain, 403 untuk Staf', function (): void {
    $admin = buatUserPeran('admin');
    $kabagDist = buatUserPeran(['kabag_pendis_pendag', 'amil']);
    $kabagPengumpulan = buatUserPeran(['kabag_pengumpulan', 'amil']);
    $kabagPkp = buatUserPeran(['kabag_pkp', 'amil']);
    $kabagSau = buatUserPeran(['kabag_sau', 'amil']);
    $ketua = buatUserPeran(['ketua', 'amil']);
    $waka1 = buatUserPeran(['waka_1', 'amil']);
    $waka2 = buatUserPeran(['waka_2', 'amil']);
    $waka3 = buatUserPeran(['waka_3', 'amil']);
    $waka4 = buatUserPeran(['waka_4', 'amil']);

    $pelayananMustahik = buatUserPeran(['pelayanan_mustahik', 'amil']);
    $stafDist = buatUserPeran(['staf_pendistribusian', 'amil']);
    $stafPendag = buatUserPeran(['staf_pendayagunaan', 'amil']);
    $pelayananMuzakki = buatUserPeran(['pelayanan_muzakki', 'amil']);
    $adminArsip = buatUserPeran(['admin_arsip', 'amil']);
    $perencanaan = buatUserPeran(['perencanaan', 'amil']);
    $keuangan = buatUserPeran(['keuangan', 'amil']);
    $amil = buatUserPeran('amil');
    $upz = buatUserPeran('upz');

    // Kabag Pendis & Admin: penuh pada distribusi RKAT, Saldo Dana, dan Dasbor menampilkan saldo.
    foreach ([$kabagDist, $admin] as $pengelola) {
        $this->actingAs($pengelola)
            ->get(route('distribusi.rkat.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $p) => $p->where('dapat_kelola', true));

        $this->actingAs($pengelola)
            ->get(route('distribusi.saldo-dana.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $p) => $p->where('bisa_kelola_saldo', true));

        $this->actingAs($pengelola)
            ->get(route('distribusi.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $p) => $p
                ->where('bisa_lihat_saldo_dana', true)
                ->has('saldo_sumber_dana')
                ->has('ringkasan_saldo.dana_siap_salur'));
    }

    // Ketua, Waka I-IV, & Kabag bidang lain: read-only pada RKAT distribusi & Saldo Dana, Dasbor tetap menampilkan saldo.
    foreach ([$ketua, $waka1, $waka2, $waka3, $waka4, $kabagPengumpulan, $kabagPkp, $kabagSau] as $pembaca) {
        $this->actingAs($pembaca)
            ->get(route('distribusi.rkat.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $p) => $p->where('dapat_kelola', false));

        $this->actingAs($pembaca)
            ->get(route('distribusi.saldo-dana.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $p) => $p->where('bisa_kelola_saldo', false));

        $this->actingAs($pembaca)
            ->post(route('distribusi.saldo-dana.pengaturan'), [])
            ->assertForbidden();

        $this->actingAs($pembaca)
            ->post(route('distribusi.rkat.jenis-kegiatan'), [])
            ->assertForbidden();

        $this->actingAs($pembaca)
            ->get(route('distribusi.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $p) => $p->where('bisa_lihat_saldo_dana', true));
    }

    // Staf bidang distribusi, perencanaan, keuangan: 403 pada RKAT & Saldo Dana, serta Dasbor menyembunyikan data saldo.
    foreach ([$pelayananMustahik, $stafDist, $stafPendag, $perencanaan, $keuangan] as $stafDistribusiView) {
        $this->actingAs($stafDistribusiView)
            ->get(route('distribusi.rkat.index'))
            ->assertForbidden();

        $this->actingAs($stafDistribusiView)
            ->get(route('distribusi.saldo-dana.index'))
            ->assertForbidden();

        $this->actingAs($stafDistribusiView)
            ->get(route('distribusi.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $p) => $p
                ->where('bisa_lihat_saldo_dana', false)
                ->where('saldo_sumber_dana', [])
                ->where('ringkasan_saldo', null));
    }

    // Konsistensi pada Pengumpulan RKAT & Umum RKAT.
    foreach ([$pelayananMuzakki, $perencanaan, $keuangan] as $stafPengumpulanView) {
        $this->actingAs($stafPengumpulanView)
            ->get(route('pengumpulan.rkat.index'))
            ->assertForbidden();
    }

    foreach ([$adminArsip, $keuangan, $amil, $upz] as $stafUmumView) {
        $this->actingAs($stafUmumView)
            ->get(route('umum.rkat.index'))
            ->assertForbidden();
    }

    $this->actingAs($waka2)
        ->get(route('pengumpulan.rkat.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $p) => $p->where('dapat_kelola', false));

    $this->actingAs($kabagDist)
        ->get(route('umum.rkat.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $p) => $p->where('dapat_kelola', false));

    $this->actingAs($ketua)
        ->get(route('umum.rkat.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $p) => $p->where('dapat_kelola', false));
});
