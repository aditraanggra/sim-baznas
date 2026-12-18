<?php

use App\Actions\Distribusi\BuatPermohonan;
use App\Actions\Distribusi\PerbaruiPermohonan;
use App\Actions\Distribusi\ProsesLangkahPermohonan;
use App\Actions\Distribusi\RollbackPermohonan;
use App\Actions\Distribusi\TolakPermohonan;
use App\Actions\Keuangan\BatalkanPengeluaranKas;
use App\Actions\Keuangan\SimpanPengeluaranKas;
use App\Models\Asnaf;
use App\Models\AuditLog;
use App\Models\Desa;
use App\Models\Disposisi;
use App\Models\PengeluaranKas;
use App\Models\Permohonan;
use App\Models\Program;
use App\Models\SumberDana;
use App\Models\User;
use Database\Seeders\BidangSeeder;
use Database\Seeders\CoaPsak109Seeder;
use Database\Seeders\MasterDanaSeeder;
use Database\Seeders\MasterOperasionalSeeder;
use Database\Seeders\PeranSeeder;
use Database\Seeders\WilayahSeeder;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\UploadedFile;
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
        CoaPsak109Seeder::class,
    ]);
});

/**
 * Menyiapkan aktor peran permohonan beserta data permohonan pada tahap tertentu.
 *
 * @return array{
 *     permohonan: Permohonan,
 *     pelayanan: User,
 *     kabag: User,
 *     staf: User,
 *     waka2: User,
 *     waka1: User,
 *     ketua: User,
 *     keuangan: User,
 *     admin: User,
 *     program: Program,
 *     zf: SumberDana,
 *     fakir: Asnaf,
 * }
 */
function siapkanPermohonanPadaTahap(string $targetStatus): array
{
    Storage::fake('private');

    $pelayanan = User::factory()->create()->assignRole(['pelayanan_mustahik', 'amil']);
    $kabag = User::factory()->create()->assignRole(['kabag_pendis_pendag', 'amil']);
    $staf = User::factory()->create()->assignRole(['staf_pendistribusian', 'amil']);
    $waka2 = User::factory()->create()->assignRole(['waka_2', 'amil']);
    $waka1 = User::factory()->create()->assignRole(['waka_1', 'amil']);
    $ketua = User::factory()->create()->assignRole(['ketua', 'amil']);
    $keuangan = User::factory()->create()->assignRole(['keuangan', 'amil']);
    $admin = User::factory()->create()->assignRole(['admin', 'amil']);

    $desa = Desa::with('kecamatan')->firstOrFail();
    $program = Program::where('sub_bidang', 'pendistribusian')->firstOrFail();
    $zf = SumberDana::where('kode', 'ZF')->firstOrFail();
    $fakir = Asnaf::where('kode', 'ilike', 'fakir')->firstOrFail();

    test()->actingAs($pelayanan);
    $permohonan = app(BuatPermohonan::class)->jalankan([
        'jenis_pemohon' => 'perorangan',
        'pemohon_sama_mustahik' => true,
        'penerima_manfaat' => [[
            'nama' => 'Pak Hendra',
            'nik' => '3203011212120001',
            'telepon' => '081233334444',
            'alamat' => 'Kp. Babakan',
            'desa_id' => $desa->id,
            'kecamatan_id' => $desa->kecamatan_id,
        ]],
        'program_id' => $program->id,
        'perihal' => 'Bantuan biaya pengobatan awal',
        'nominal_diajukan' => 1_500_000,
        'berkas' => [UploadedFile::fake()->create('proposal-awal.pdf', 100, 'application/pdf')],
    ]);

    if ($targetStatus === 'diajukan') {
        return compact('permohonan', 'pelayanan', 'kabag', 'staf', 'waka2', 'waka1', 'ketua', 'keuangan', 'admin', 'program', 'zf', 'fakir');
    }

    test()->actingAs($kabag);
    $permohonan = app(ProsesLangkahPermohonan::class)->jalankan([
        'permohonan_id' => $permohonan->id,
        'sumber_dana_id' => $zf->id,
        'asnaf_id' => $fakir->id,
        'waka_tujuan_peran' => 'waka_2',
        'petugas_lapangan_id' => $staf->id,
    ]);
    if ($targetStatus === 'asesmen') {
        return compact('permohonan', 'pelayanan', 'kabag', 'staf', 'waka2', 'waka1', 'ketua', 'keuangan', 'admin', 'program', 'zf', 'fakir');
    }

    test()->actingAs($staf);
    $permohonan = app(ProsesLangkahPermohonan::class)->jalankan([
        'permohonan_id' => $permohonan->id,
        'catatan_asesmen' => 'Hasil survei awal menyatakan layak.',
        'nominal_usulan' => 1_500_000,
        'berkas_asesmen' => [UploadedFile::fake()->create('foto-survei.jpg', 120, 'image/jpeg')],
    ]);
    if ($targetStatus === 'disposisi_waka') {
        return compact('permohonan', 'pelayanan', 'kabag', 'staf', 'waka2', 'waka1', 'ketua', 'keuangan', 'admin', 'program', 'zf', 'fakir');
    }

    test()->actingAs($waka2);
    $permohonan = app(ProsesLangkahPermohonan::class)->jalankan([
        'permohonan_id' => $permohonan->id,
        'nominal_usulan' => 1_500_000,
    ]);
    if ($targetStatus === 'acc_ketua') {
        return compact('permohonan', 'pelayanan', 'kabag', 'staf', 'waka2', 'waka1', 'ketua', 'keuangan', 'admin', 'program', 'zf', 'fakir');
    }

    test()->actingAs($ketua);
    $permohonan = app(ProsesLangkahPermohonan::class)->jalankan([
        'permohonan_id' => $permohonan->id,
        'nominal_disetujui' => 1_500_000,
    ]);
    if ($targetStatus === 'proses_staf') {
        return compact('permohonan', 'pelayanan', 'kabag', 'staf', 'waka2', 'waka1', 'ketua', 'keuangan', 'admin', 'program', 'zf', 'fakir');
    }

    test()->actingAs($keuangan);
    $pengeluaran = app(SimpanPengeluaranKas::class)->jalankan([
        'tanggal' => now()->toDateString(),
        'jenis' => PengeluaranKas::JENIS_PENYALURAN_BANTUAN,
        'permohonan_id' => $permohonan->id,
        'penerima' => $staf->name,
        'uraian' => "Penyerahan dana {$permohonan->nomor}",
        'langsung_final' => true,
    ]);
    $permohonan = $permohonan->fresh();
    if ($targetStatus === 'dana_tersedia') {
        return compact('permohonan', 'pengeluaran', 'pelayanan', 'kabag', 'staf', 'waka2', 'waka1', 'ketua', 'keuangan', 'admin', 'program', 'zf', 'fakir');
    }

    test()->actingAs($pelayanan);
    $permohonan = app(ProsesLangkahPermohonan::class)->jalankan([
        'permohonan_id' => $permohonan->id,
        'nominal_realisasi' => 1_500_000,
        'tanggal_realisasi' => now()->toDateString(),
        'penerima_bantuan_tipe' => 'penerima_manfaat',
    ]);

    return compact('permohonan', 'pelayanan', 'kabag', 'staf', 'waka2', 'waka1', 'ketua', 'keuangan', 'admin', 'program', 'zf', 'fakir');
}

it('Rollback loncat langsung pasca pembatalan Pengeluaran Kas dari Dana Tersedia ke Revisi Pelayanan Mustahik mereset keputusan namun menjaga berkas & log', function () {
    $ctx = siapkanPermohonanPadaTahap('dana_tersedia');
    $permohonan = $ctx['permohonan'];

    expect($permohonan->nominal_disetujui)->toBe(1_500_000)
        ->and($permohonan->kesiapan_keuangan)->toBe('siap')
        ->and($permohonan->keuangan_siap_at)->not->toBeNull();

    // Selama Pengeluaran Kas final aktif, rollback dari Dana Tersedia ditolak.
    $this->actingAs($ctx['pelayanan']);
    expect(fn () => app(RollbackPermohonan::class)->jalankan([
        'permohonan_id' => $permohonan->id,
        'status_tujuan' => 'revisi_pelayanan',
        'alasan_rollback' => 'NIK dan proposal lampiran awal perlu diperbaiki pemohon.',
    ]))->toThrow(ValidationException::class);

    // Setelah Kabag PKP membatalkan Pengeluaran Kas di modul Keuangan, permohonan otomatis mundur ke Tahap 6 (proses_staf).
    $kabagPkp = User::factory()->create()->assignRole(['kabag_pkp', 'amil']);
    $this->actingAs($kabagPkp);
    app(BatalkanPengeluaranKas::class)->jalankan([
        'id' => $ctx['pengeluaran']->id,
        'alasan_batal' => 'Data proposal permohonan perlu direvisi oleh Pelayanan Mustahik.',
    ]);

    // Kabag Pendis melakukan rollback ke Revisi Pelayanan Mustahik (Tahap 1).
    $this->actingAs($ctx['kabag'])
        ->post(route('distribusi.permohonan.rollback', $permohonan), [
            'status_tujuan' => 'revisi_pelayanan',
            'alasan_rollback' => 'NIK dan proposal lampiran awal perlu diperbaiki pemohon.',
        ])
        ->assertRedirect();

    $hasil = $permohonan->fresh(['disposisi', 'statusLog', 'berkas', 'berkasAsesmen']);

    expect($hasil->status_kode)->toBe('revisi_pelayanan')
        ->and($hasil->langkah_sekarang)->toBe(1)
        ->and($hasil->nominal_disetujui)->toBeNull()
        ->and($hasil->kesiapan_keuangan)->toBe('belum')
        ->and($hasil->keuangan_diproses_oleh)->toBeNull()
        ->and($hasil->keuangan_siap_at)->toBeNull()
        ->and($hasil->catatan_asesmen)->toBe('Hasil survei awal menyatakan layak.')
        ->and($hasil->berkas)->toHaveCount(1)
        ->and($hasil->berkasAsesmen)->toHaveCount(1)
        ->and(Disposisi::where('permohonan_id', $hasil->id)->where('status', 'dikembalikan')->exists())->toBeTrue()
        ->and(Disposisi::where('permohonan_id', $hasil->id)->where('status', 'aktif')->where('ke_peran', 'pelayanan_mustahik')->exists())->toBeTrue()
        ->and(AuditLog::where('entitas_tipe', Permohonan::class)->where('entitas_id', $hasil->id)->where('aksi', 'rollback')->exists())->toBeTrue();
});

it('Pelayanan Mustahik mengedit permohonan revisi lalu mengajukan ulang hingga ACC Ketua berjalan mulus', function () {
    $ctx = siapkanPermohonanPadaTahap('proses_staf');
    $permohonan = $ctx['permohonan'];

    // Ketua me-rollback langsung dari Proses Staff ke Revisi Pelayanan Mustahik.
    $this->actingAs($ctx['ketua']);
    app(RollbackPermohonan::class)->jalankan([
        'permohonan_id' => $permohonan->id,
        'status_tujuan' => 'revisi_pelayanan',
        'alasan_rollback' => 'Perihal dan berkas pengajuan kurang lengkap.',
    ]);

    // Masuk ke Disposisi Saya milik Pelayanan Mustahik.
    $this->actingAs($ctx['pelayanan'])
        ->get(route('distribusi.disposisi-saya'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->has('antrean', 1)
            ->where('antrean.0.status_kode', 'revisi_pelayanan'));

    // Buka halaman edit revisi (hanya boleh Pelayanan Mustahik / Admin saat status revisi_pelayanan).
    $this->actingAs($ctx['kabag'])
        ->get(route('distribusi.permohonan.edit', $permohonan))
        ->assertForbidden();

    $this->actingAs($ctx['pelayanan'])
        ->get(route('distribusi.permohonan.edit', $permohonan))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('distribusi/permohonan/edit')
            ->where('permohonan_edit.id', $permohonan->id)
            ->where('permohonan_edit.berkas_lama.0.nama_file', 'proposal-awal.pdf'));

    $berkasLamaId = $permohonan->berkas()->value('id');
    $desa = Desa::firstOrFail();

    // Simpan perubahan via controller /perbarui: ubah perihal, nominal, hapus berkas lama, unggah berkas baru, dan ajukan ulang.
    $this->actingAs($ctx['pelayanan'])
        ->post(route('distribusi.permohonan.perbarui', $permohonan), [
            'no_agenda' => $permohonan->nomor,
            'jenis_pemohon' => 'perorangan',
            'pemohon_sama_mustahik' => true,
            'penerima_manfaat' => [[
                'mustahik_id' => $permohonan->mustahik_id,
                'nama' => 'Pak Hendra',
                'desa_id' => $desa->id,
                'kecamatan_id' => $desa->kecamatan_id,
            ]],
            'program_id' => $ctx['program']->id,
            'perihal' => 'Bantuan biaya operasi mata lanjutan',
            'nominal_diajukan' => 2_250_000,
            'hapus_dokumen_ids' => [$berkasLamaId],
            'berkas' => [UploadedFile::fake()->create('proposal-revisi.pdf', 150, 'application/pdf')],
            'catatan_perbaikan' => 'Proposal telah diperbarui dan dilengkapi surat rujukan.',
            'ajukan_ulang' => true,
        ])
        ->assertRedirect(route('distribusi.permohonan.show', $permohonan));

    $setelahRevisi = $permohonan->fresh(['berkas.berkasPrivat']);
    expect($setelahRevisi->status_kode)->toBe('diajukan')
        ->and($setelahRevisi->langkah_sekarang)->toBe(2)
        ->and($setelahRevisi->perihal)->toBe('Bantuan biaya operasi mata lanjutan')
        ->and($setelahRevisi->nominal_diajukan)->toBe(2_250_000)
        ->and($setelahRevisi->berkas)->toHaveCount(1)
        ->and($setelahRevisi->berkas->first()->berkasPrivat->nama_asli)->toBe('proposal-revisi.pdf');

    // Jalan ulang sampai ACC Ketua — Maker-Checker tetap lulus walau Ketua yang tadi melakukan rollback!
    $this->actingAs($ctx['kabag']);
    app(ProsesLangkahPermohonan::class)->jalankan([
        'permohonan_id' => $permohonan->id,
        'sumber_dana_id' => $ctx['zf']->id,
        'asnaf_id' => $ctx['fakir']->id,
        'waka_tujuan_peran' => 'waka_2',
    ]);

    $this->actingAs($ctx['staf']);
    app(ProsesLangkahPermohonan::class)->jalankan([
        'permohonan_id' => $permohonan->id,
        'catatan_asesmen' => 'Verifikasi ulang berkas revisi dinyatakan lengkap.',
        'nominal_usulan' => 2_250_000,
    ]);

    $this->actingAs($ctx['waka2']);
    app(ProsesLangkahPermohonan::class)->jalankan([
        'permohonan_id' => $permohonan->id,
        'nominal_usulan' => 2_250_000,
    ]);

    $this->actingAs($ctx['ketua']);
    $setelahAcc = app(ProsesLangkahPermohonan::class)->jalankan([
        'permohonan_id' => $permohonan->id,
        'nominal_disetujui' => 2_250_000,
    ]);

    expect($setelahAcc->status_kode)->toBe('proses_staf')
        ->and($setelahAcc->nominal_disetujui)->toBe(2_250_000);
});

it('Rollback dari Proses Staff ke ACC Ketua maupun ke Asesmen mereset nominal ACC dan Ketua bisa ACC ulang', function () {
    $ctx = siapkanPermohonanPadaTahap('proses_staf');
    $permohonan = $ctx['permohonan'];

    // Rollback ke Tahap 5 (ACC Ketua) oleh Ketua.
    $this->actingAs($ctx['ketua']);
    $kembaliAcc = app(RollbackPermohonan::class)->jalankan([
        'permohonan_id' => $permohonan->id,
        'status_tujuan' => 'acc_ketua',
        'alasan_rollback' => 'Nominal ACC Ketua akan disesuaikan ulang.',
    ]);

    expect($kembaliAcc->status_kode)->toBe('acc_ketua')
        ->and($kembaliAcc->langkah_sekarang)->toBe(5)
        ->and($kembaliAcc->nominal_disetujui)->toBeNull()
        ->and($kembaliAcc->kesiapan_keuangan)->toBe('belum');

    // Ketua ACC ulang dengan nominal baru (mengambil fallback usulan Waka asli, bukan diblokir oleh disposisi rollback milik Ketua).
    $setelahAccUlang = app(ProsesLangkahPermohonan::class)->jalankan([
        'permohonan_id' => $permohonan->id,
        'nominal_disetujui' => 1_250_000,
    ]);

    expect($setelahAccUlang->status_kode)->toBe('proses_staf')
        ->and($setelahAccUlang->nominal_disetujui)->toBe(1_250_000);

    // Rollback lagi dari Proses Staff ke Proses Asesmen (Tahap 3) oleh Kabag.
    $this->actingAs($ctx['kabag']);
    $kembaliAsesmen = app(RollbackPermohonan::class)->jalankan([
        'permohonan_id' => $permohonan->id,
        'status_tujuan' => 'asesmen',
        'alasan_rollback' => 'Perlu verifikasi tambahan kondisi rumah pemohon.',
    ]);

    expect($kembaliAsesmen->status_kode)->toBe('asesmen')
        ->and($kembaliAsesmen->langkah_sekarang)->toBe(3)
        ->and($kembaliAsesmen->nominal_disetujui)->toBeNull()
        ->and($kembaliAsesmen->kesiapan_keuangan)->toBe('belum');
});

it('Pembatalan Pengeluaran Kas dari Dana Tersedia otomatis mengembalikan ke Proses Staff sambil mempertahankan nominal ACC Ketua dan mereset kesiapan keuangan ke diminta', function () {
    $ctx = siapkanPermohonanPadaTahap('dana_tersedia');
    $permohonan = $ctx['permohonan'];

    $kabagPkp = User::factory()->create()->assignRole(['kabag_pkp', 'amil']);
    $this->actingAs($kabagPkp);
    app(BatalkanPengeluaranKas::class)->jalankan([
        'id' => $ctx['pengeluaran']->id,
        'alasan_batal' => 'Nominal atau tanggal penyerahan kas di Keuangan perlu diterbitkan ulang.',
    ]);

    $hasil = $permohonan->fresh();

    expect($hasil->status_kode)->toBe('proses_staf')
        ->and($hasil->langkah_sekarang)->toBe(6)
        ->and($hasil->nominal_disetujui)->toBe(1_500_000)
        ->and($hasil->kesiapan_keuangan)->toBe('diminta')
        ->and($hasil->keuangan_diproses_oleh)->toBeNull()
        ->and($hasil->keuangan_siap_at)->toBeNull();
});

it('Permohonan berstatus Ditolak dapat di-rollback ke tahap sebelumnya dan alasan tolak dibersihkan', function () {
    $ctx = siapkanPermohonanPadaTahap('acc_ketua');
    $permohonan = $ctx['permohonan'];

    $this->actingAs($ctx['ketua']);
    $ditolak = app(TolakPermohonan::class)->jalankan([
        'permohonan_id' => $permohonan->id,
        'alasan_tolak' => 'Dokumen pendukung pada pengajuan awal dinilai belum mencukupi.',
    ]);

    expect($ditolak->status_kode)->toBe('ditolak')
        ->and($ditolak->alasan_tolak)->not->toBeNull();

    // Kepala Bagian membuka kembali permohonan yang ditolak langsung ke Tahap Asesmen.
    $this->actingAs($ctx['kabag']);
    $dibukaKembali = app(RollbackPermohonan::class)->jalankan([
        'permohonan_id' => $permohonan->id,
        'status_tujuan' => 'asesmen',
        'alasan_rollback' => 'Pemohon menyerahkan berkas baru sehingga perlu asesmen ulang.',
    ]);

    expect($dibukaKembali->status_kode)->toBe('asesmen')
        ->and($dibukaKembali->langkah_sekarang)->toBe(3)
        ->and($dibukaKembali->alasan_tolak)->toBeNull();
});

it('Permohonan yang sudah Dicairkan terkunci dan tidak dapat di-rollback oleh siapa pun termasuk Admin maupun Ketua', function () {
    $ctx = siapkanPermohonanPadaTahap('dicairkan');
    $permohonan = $ctx['permohonan'];

    $this->actingAs($ctx['admin']);
    expect(fn () => app(RollbackPermohonan::class)->jalankan([
        'permohonan_id' => $permohonan->id,
        'status_tujuan' => 'dana_tersedia',
        'alasan_rollback' => 'Mencoba mengembalikan data yang sudah cair.',
    ]))->toThrow(ValidationException::class);

    $this->actingAs($ctx['ketua']);
    expect(fn () => app(RollbackPermohonan::class)->jalankan([
        'permohonan_id' => $permohonan->id,
        'status_tujuan' => 'revisi_pelayanan',
        'alasan_rollback' => 'Mencoba mengembalikan data yang sudah cair.',
    ]))->toThrow(ValidationException::class);

    // Halaman detail tidak mengekspos opsi rollback setelah dicairkan.
    $this->get(route('distribusi.permohonan.show', $permohonan))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('bisa_rollback', false)
            ->where('opsi_rollback', []));
});

it('Otorisasi rollback ditegakkan di server untuk pemegang tahap aktif, Kabag, Ketua, Admin, dan menolak peran lain', function () {
    $ctx = siapkanPermohonanPadaTahap('disposisi_waka');
    $permohonan = $ctx['permohonan'];

    // Keuangan dan Waka I (bukan Waka II tujuan) ditolak (403).
    $this->actingAs($ctx['keuangan'])
        ->post(route('distribusi.permohonan.rollback', $permohonan), [
            'status_tujuan' => 'asesmen',
            'alasan_rollback' => 'Uji otorisasi bagian keuangan.',
        ])
        ->assertForbidden();

    $this->actingAs($ctx['waka1'])
        ->post(route('distribusi.permohonan.rollback', $permohonan), [
            'status_tujuan' => 'asesmen',
            'alasan_rollback' => 'Uji otorisasi waka lain.',
        ])
        ->assertForbidden();

    // Pelayanan Mustahik saat posisi ada di ACC Ketua ditolak.
    $ctxAcc = siapkanPermohonanPadaTahap('acc_ketua');
    $this->actingAs($ctxAcc['pelayanan']);
    expect(fn () => app(RollbackPermohonan::class)->jalankan([
        'permohonan_id' => $ctxAcc['permohonan']->id,
        'status_tujuan' => 'diajukan',
        'alasan_rollback' => 'Pelayanan mencoba rollback saat antrean di Ketua.',
    ]))->toThrow(AuthorizationException::class);

    // Waka II sebagai pemegang tahap aktif disposisi_waka diizinkan mengembalikan ke Asesmen.
    $this->actingAs($ctx['waka2']);
    $hasil = app(RollbackPermohonan::class)->jalankan([
        'permohonan_id' => $permohonan->id,
        'status_tujuan' => 'asesmen',
        'alasan_rollback' => 'Mohon lengkapi dokumentasi survei rumah penerima.',
    ]);

    expect($hasil->status_kode)->toBe('asesmen');

    // Staf Pendis saat memegang tahap proses_staf diizinkan mengembalikan ke tahap sebelumnya.
    $ctxStaf = siapkanPermohonanPadaTahap('proses_staf');
    $this->actingAs($ctxStaf['staf']);
    $hasilStaf = app(RollbackPermohonan::class)->jalankan([
        'permohonan_id' => $ctxStaf['permohonan']->id,
        'status_tujuan' => 'acc_ketua',
        'alasan_rollback' => 'Nilai ACC perlu disesuaikan karena perubahan rekening tujuan.',
    ]);

    expect($hasilStaf->status_kode)->toBe('acc_ketua');
});

it('Alasan rollback wajib diisi minimal 5 karakter', function () {
    $ctx = siapkanPermohonanPadaTahap('asesmen');

    $this->actingAs($ctx['kabag']);
    expect(fn () => app(RollbackPermohonan::class)->jalankan([
        'permohonan_id' => $ctx['permohonan']->id,
        'status_tujuan' => 'diajukan',
        'alasan_rollback' => 'abc',
    ]))->toThrow(ValidationException::class);
});

it('Tidak boleh mengubah permohonan via PerbaruiPermohonan apabila status bukan revisi_pelayanan', function () {
    $ctx = siapkanPermohonanPadaTahap('diajukan');

    $this->actingAs($ctx['pelayanan']);
    expect(fn () => app(PerbaruiPermohonan::class)->jalankan([
        'permohonan_id' => $ctx['permohonan']->id,
        'mustahik_id' => $ctx['permohonan']->mustahik_id,
        'program_id' => $ctx['program']->id,
        'perihal' => 'Mengubah diam-diam tanpa status revisi',
    ]))->toThrow(ValidationException::class);
});
