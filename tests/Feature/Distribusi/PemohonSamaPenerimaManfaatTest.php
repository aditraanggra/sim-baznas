<?php

use App\Actions\Distribusi\BuatPermohonan;
use App\Actions\Distribusi\PerbaruiPermohonan;
use App\Actions\Distribusi\RollbackPermohonan;
use App\Actions\Distribusi\SimpanMustahik;
use App\Actions\Distribusi\SimpanPemohon;
use App\Actions\Distribusi\UbahDetailPermohonan;
use App\Models\AuditLog;
use App\Models\Desa;
use App\Models\Pemohon;
use App\Models\Permohonan;
use App\Models\Program;
use App\Models\User;
use Database\Seeders\BidangSeeder;
use Database\Seeders\MasterDanaSeeder;
use Database\Seeders\MasterOperasionalSeeder;
use Database\Seeders\PeranSeeder;
use Database\Seeders\WilayahSeeder;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function (): void {
    $this->seed([
        PeranSeeder::class,
        BidangSeeder::class,
        WilayahSeeder::class,
        MasterDanaSeeder::class,
        MasterOperasionalSeeder::class,
    ]);
});

function buatUserDistribusiSama(string|array $peran): User
{
    $user = User::factory()->create(['status' => 'aktif']);
    $user->assignRole($peran);

    return $user;
}

it('menyimpan perorangan tunggal dengan pemohon_sama_mustahik true tanpa duplikasi ke master pemohon', function (): void {
    $pelayanan = buatUserDistribusiSama(['pelayanan_mustahik', 'amil']);
    $this->actingAs($pelayanan);

    $program = Program::where('sub_bidang', 'pendistribusian')->firstOrFail();
    $desa = Desa::firstOrFail();

    $jumlahPemohonAwal = Pemohon::count();

    $this->post(route('distribusi.permohonan.store'), [
        'jenis_pemohon' => 'perorangan',
        'pemohon_sama_mustahik' => true,
        'program_id' => $program->id,
        'perihal' => 'Bantuan biaya hidup lansia',
        'penerima_manfaat' => [[
            'jenis' => 'perorangan',
            'nama' => 'Nenek Aminah',
            'nik' => '3203011205550001',
            'telepon' => '081234561111',
            'alamat' => 'Kp. Bojong RT 01/02',
            'desa_id' => $desa->id,
            'kecamatan_id' => $desa->kecamatan_id,
        ]],
    ])->assertRedirect();

    $permohonan = Permohonan::latest('id')->firstOrFail();

    expect($permohonan->pemohon_sama_mustahik)->toBeTrue()
        ->and($permohonan->pemohon_id)->toBeNull()
        ->and($permohonan->jenis_pemohon)->toBe('perorangan')
        ->and($permohonan->pemohon_nama)->toBe('Nenek Aminah')
        ->and($permohonan->pemohon_telepon)->toBe('081234561111')
        ->and($permohonan->pemohon_hubungan)->toBe('Diri Sendiri')
        ->and($permohonan->pemohon_alamat)->toBe('Kp. Bojong RT 01/02')
        ->and($permohonan->pemohon_desa_id)->toBe($desa->id)
        ->and($permohonan->pemohon_kecamatan_id)->toBe($desa->kecamatan_id)
        ->and(Pemohon::count())->toBe($jumlahPemohonAwal);

    $audit = AuditLog::where('entitas_tipe', Permohonan::class)
        ->where('entitas_id', $permohonan->id)
        ->where('aksi', 'buat')
        ->firstOrFail();

    expect($audit->nilai_baru['pemohon_sama_mustahik'] ?? null)->toBeTrue();
});

it('mendukung lembaga dengan pemohon_sama_mustahik true dan menampilkan Ketua/PJ di halaman show tanpa membuat master pemohon', function (): void {
    $pelayanan = buatUserDistribusiSama(['pelayanan_mustahik', 'amil']);
    $this->actingAs($pelayanan);

    $program = Program::where('sub_bidang', 'pendistribusian')->firstOrFail();
    $desa = Desa::firstOrFail();

    $jumlahPemohonAwal = Pemohon::count();

    $this->post(route('distribusi.permohonan.store'), [
        'jenis_pemohon' => 'lembaga',
        'pemohon_sama_mustahik' => true,
        'program_id' => $program->id,
        'perihal' => 'Renovasi ruang belajar DKM',
        'penerima_manfaat' => [[
            'jenis' => 'lembaga',
            'nama' => 'DKM Al-Mubarok',
            'telepon' => '085211223344',
            'alamat' => 'Jl. Raya Cipanas No. 45',
            'desa_id' => $desa->id,
            'kecamatan_id' => $desa->kecamatan_id,
            'penanggung_jawab' => 'Ustadz Yusuf',
            'nik_pj' => '3203010101750004',
            'jenis_kelamin_pj' => 'L',
            'alamat_pj' => 'Kp. Cipanas RT 02/03',
            'desa_id_pj' => null,
            'kecamatan_pj_id' => $desa->kecamatan_id,
            'desa_pj_id' => $desa->id,
        ]],
    ])->assertRedirect();

    $permohonan = Permohonan::latest('id')->firstOrFail();

    expect($permohonan->pemohon_sama_mustahik)->toBeTrue()
        ->and($permohonan->pemohon_id)->toBeNull()
        ->and($permohonan->jenis_pemohon)->toBe('lembaga')
        ->and($permohonan->pemohon_nama)->toBe('DKM Al-Mubarok')
        ->and($permohonan->pemohon_hubungan)->toBe('Lembaga Penerima')
        ->and(Pemohon::count())->toBe($jumlahPemohonAwal);

    $this->get(route('distribusi.permohonan.show', $permohonan))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('permohonan.pemohon_sama_mustahik', true)
            ->where('permohonan.pemohon_penanggung_jawab', 'Ustadz Yusuf')
            ->where('permohonan.pemohon_jenis_kelamin_pj', 'L'));
});

it('mempertahankan pemohon_sama_mustahik true untuk multi penerima manfaat dan mengambil identitas dari PM #1', function (): void {
    $pelayanan = buatUserDistribusiSama(['pelayanan_mustahik', 'amil']);
    $this->actingAs($pelayanan);

    $program = Program::where('sub_bidang', 'pendistribusian')->firstOrFail();
    $desa = Desa::firstOrFail();

    $this->post(route('distribusi.permohonan.store'), [
        'jenis_pemohon' => 'perorangan',
        'pemohon_sama_mustahik' => true,
        'program_id' => $program->id,
        'perihal' => 'Bantuan usaha kelompok tani',
        'penerima_manfaat' => [
            [
                'jenis' => 'perorangan',
                'nama' => 'Pak Rahman (Ketua)',
                'telepon' => '081399998888',
                'alamat' => 'Kp. Sukamaju RT 03',
                'desa_id' => $desa->id,
                'kecamatan_id' => $desa->kecamatan_id,
            ],
            [
                'jenis' => 'perorangan',
                'nama' => 'Pak Dedi (Anggota)',
                'telepon' => '081377776666',
                'alamat' => 'Kp. Sukamaju RT 04',
                'desa_id' => $desa->id,
                'kecamatan_id' => $desa->kecamatan_id,
            ],
        ],
    ])->assertRedirect();

    $permohonan = Permohonan::with('penerimaManfaat')->latest('id')->firstOrFail();

    expect($permohonan->pemohon_sama_mustahik)->toBeTrue()
        ->and($permohonan->jumlah_pm)->toBe(2)
        ->and($permohonan->pemohon_id)->toBeNull()
        ->and($permohonan->pemohon_nama)->toBe('Pak Rahman (Ketua)')
        ->and($permohonan->pemohon_hubungan)->toBe('Diri Sendiri & Perwakilan')
        ->and($permohonan->penerimaManfaat)->toHaveCount(2);
});

it('melengkapi telepon mustahik terdaftar saat pemohon_sama_mustahik true dan mendukung tanda terima PDF serta lacak publik', function (): void {
    $pelayanan = buatUserDistribusiSama(['pelayanan_mustahik', 'amil']);
    $this->actingAs($pelayanan);

    $desa = Desa::firstOrFail();
    $program = Program::where('sub_bidang', 'pendistribusian')->firstOrFail();

    $mustahik = app(SimpanMustahik::class)->jalankan([
        'jenis' => 'perorangan',
        'nama' => 'Ibu Tati',
        'telepon' => null,
        'desa_id' => $desa->id,
        'kecamatan_id' => $desa->kecamatan_id,
        'alamat' => 'Kp. Cikaret RT 01',
    ]);

    expect($mustahik->telepon)->toBeNull();

    $permohonan = app(BuatPermohonan::class)->jalankan([
        'jenis_pemohon' => 'perorangan',
        'pemohon_sama_mustahik' => true,
        'pemohon_telepon' => '085812345678',
        'program_id' => $program->id,
        'perihal' => 'Bantuan kesehatan',
        'penerima_manfaat' => [[
            'mustahik_id' => $mustahik->id,
            'jenis' => 'perorangan',
            'nama' => $mustahik->nama,
            'telepon' => '085812345678',
        ]],
    ]);

    $mustahik->refresh();

    expect($permohonan->pemohon_sama_mustahik)->toBeTrue()
        ->and($permohonan->pemohon_telepon)->toBe('085812345678')
        ->and($permohonan->teleponPemohonEfektif())->toBe('085812345678')
        ->and($mustahik->telepon)->toBe('085812345678');

    $pdf = $this->get(route('distribusi.permohonan.tanda-terima', $permohonan));
    $pdf->assertOk()->assertHeader('content-type', 'application/pdf');
    expect($pdf->getContent())->toStartWith('%PDF-');

    $this->get(route('publik.lacak-permohonan', [
        'kode_tracking' => $permohonan->kode_tracking,
        'telepon_4' => '5678',
        'cari' => 1,
    ]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('hasil.kode_tracking', $permohonan->kode_tracking)
            ->where('hasil.pemohon_sama_mustahik', true));
});

it('mengirim state pemohon_sama_mustahik pada edit dan mengizinkan toggle pada revisi maupun ubah detail', function (): void {
    $pelayanan = buatUserDistribusiSama(['pelayanan_mustahik', 'amil']);
    $kabag = buatUserDistribusiSama(['kabag_pendis_pendag', 'amil']);
    $desa = Desa::firstOrFail();
    $program = Program::where('sub_bidang', 'pendistribusian')->firstOrFail();

    $this->actingAs($pelayanan);

    $pemohonLama = app(SimpanPemohon::class)->jalankan([
        'jenis' => 'perorangan',
        'nama' => 'Pak Perwakilan',
        'telepon' => '081122334455',
    ]);

    $permohonan = app(BuatPermohonan::class)->jalankan([
        'jenis_pemohon' => 'perorangan',
        'pemohon_sama_mustahik' => false,
        'pemohon_id' => $pemohonLama->id,
        'program_id' => $program->id,
        'perihal' => 'Bantuan awal',
        'penerima_manfaat' => [[
            'nama' => 'Bu Siti',
            'telepon' => '081200009999',
            'desa_id' => $desa->id,
            'kecamatan_id' => $desa->kecamatan_id,
        ]],
    ]);

    expect($permohonan->pemohon_sama_mustahik)->toBeFalse()
        ->and($permohonan->pemohon_id)->toBe($pemohonLama->id);

    // Ubah Detail: ubah menjadi pemohon_sama_mustahik = true meski pemohon_id lama sempat terbawa di payload.
    $hasilUbah = app(UbahDetailPermohonan::class)->jalankan([
        'permohonan_id' => $permohonan->id,
        'jenis_pemohon' => 'perorangan',
        'pemohon_sama_mustahik' => true,
        'pemohon_id' => $pemohonLama->id,
        'program_id' => $program->id,
        'perihal' => 'Bantuan diperbarui',
        'alasan_perubahan' => 'Pemohon ternyata penerima manfaat sendiri.',
        'penerima_manfaat' => [[
            'mustahik_id' => $permohonan->mustahik_id,
            'nama' => 'Bu Siti',
            'desa_id' => $desa->id,
            'kecamatan_id' => $desa->kecamatan_id,
        ]],
    ]);

    expect($hasilUbah->pemohon_sama_mustahik)->toBeTrue()
        ->and($hasilUbah->pemohon_id)->toBeNull()
        ->and($hasilUbah->pemohon_nama)->toBe('Bu Siti');

    $this->get(route('distribusi.permohonan.edit', $hasilUbah))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('permohonan_edit.pemohon_sama_mustahik', true));

    // Rollback ke revisi_pelayanan lalu toggle kembali ke false.
    $this->actingAs($kabag);
    app(RollbackPermohonan::class)->jalankan([
        'permohonan_id' => $hasilUbah->id,
        'status_tujuan' => 'revisi_pelayanan',
        'alasan_rollback' => 'Perlu dilengkapi data perwakilan.',
    ]);

    $this->actingAs($pelayanan);
    $hasilRevisi = app(PerbaruiPermohonan::class)->jalankan([
        'permohonan_id' => $hasilUbah->id,
        'jenis_pemohon' => 'perorangan',
        'pemohon_sama_mustahik' => false,
        'pemohon_id' => $pemohonLama->id,
        'program_id' => $program->id,
        'perihal' => 'Bantuan revisi dengan perwakilan',
        'penerima_manfaat' => [[
            'mustahik_id' => $hasilUbah->mustahik_id,
            'nama' => 'Bu Siti',
            'desa_id' => $desa->id,
            'kecamatan_id' => $desa->kecamatan_id,
        ]],
    ]);

    expect($hasilRevisi->pemohon_sama_mustahik)->toBeFalse()
        ->and($hasilRevisi->pemohon_id)->toBe($pemohonLama->id)
        ->and($hasilRevisi->pemohon_nama)->toBe('Pak Perwakilan');
});

it('memaksa pemohon_sama_mustahik false untuk jenis_pemohon kegiatan_baznas', function (): void {
    $pelayanan = buatUserDistribusiSama(['pelayanan_mustahik', 'amil']);
    $amil = buatUserDistribusiSama(['staf_pendistribusian', 'amil']);
    $this->actingAs($pelayanan);

    $program = Program::where('sub_bidang', 'pendistribusian')->firstOrFail();
    $desa = Desa::firstOrFail();

    $permohonan = app(BuatPermohonan::class)->jalankan([
        'jenis_pemohon' => 'kegiatan_baznas',
        'pemohon_user_id' => $amil->id,
        'pemohon_sama_mustahik' => true,
        'program_id' => $program->id,
        'perihal' => 'Kegiatan santunan internal',
        'penerima_manfaat' => [[
            'nama' => 'Bapak Ahmad',
            'desa_id' => $desa->id,
            'kecamatan_id' => $desa->kecamatan_id,
        ]],
    ]);

    expect($permohonan->jenis_pemohon)->toBe('kegiatan_baznas')
        ->and($permohonan->pemohon_sama_mustahik)->toBeFalse()
        ->and($permohonan->pemohon_user_id)->toBe($amil->id);
});
