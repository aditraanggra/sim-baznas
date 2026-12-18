<?php

use App\Actions\Distribusi\BuatPermohonan;
use App\Actions\Distribusi\ProsesLangkahPermohonan;
use App\Actions\Distribusi\RollbackPermohonan;
use App\Actions\Distribusi\TolakPermohonan;
use App\Actions\Keuangan\BatalkanPengeluaranKas;
use App\Actions\Keuangan\FinalkanPengeluaranPenyaluran;
use App\Actions\Keuangan\SimpanPengeluaranKas;
use App\Models\Asnaf;
use App\Models\Coa;
use App\Models\Desa;
use App\Models\Jurnal;
use App\Models\KeuanganPengaturan;
use App\Models\MetodeBayar;
use App\Models\Notifikasi;
use App\Models\PengeluaranKas;
use App\Models\Permohonan;
use App\Models\Program;
use App\Models\SumberDana;
use App\Models\User;
use App\Services\Distribusi\AntreanDisposisiService;
use Database\Seeders\BidangSeeder;
use Database\Seeders\CoaPsak109Seeder;
use Database\Seeders\MasterDanaSeeder;
use Database\Seeders\MasterOperasionalSeeder;
use Database\Seeders\PeranSeeder;
use Database\Seeders\WilayahSeeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function (): void {
    config()->set('sisfozis.fitur.akuntansi_psak109', true);

    $this->seed([
        PeranSeeder::class,
        BidangSeeder::class,
        WilayahSeeder::class,
        MasterDanaSeeder::class,
        MasterOperasionalSeeder::class,
        CoaPsak109Seeder::class,
    ]);

    KeuanganPengaturan::query()->update([
        'tanggal_cutover' => now()->startOfYear()->toDateString(),
    ]);
});

/**
 * @return array{
 *     permohonan: Permohonan,
 *     pelayanan: User,
 *     kabag: User,
 *     staf: User,
 *     waka2: User,
 *     ketua: User,
 *     keuangan: User,
 *     kabagPkp: User
 * }
 */
function siapkanPermohonanTahap6(): array
{
    $pelayanan = User::factory()->create(['status' => 'aktif'])->assignRole(['pelayanan_mustahik', 'amil']);
    $kabag = User::factory()->create(['status' => 'aktif'])->assignRole(['kabag_pendis_pendag', 'amil']);
    $staf = User::factory()->create(['status' => 'aktif'])->assignRole(['staf_pendistribusian', 'amil']);
    $waka2 = User::factory()->create(['status' => 'aktif'])->assignRole(['waka_2', 'amil']);
    $ketua = User::factory()->create(['status' => 'aktif'])->assignRole(['ketua', 'amil']);
    $keuangan = User::factory()->create(['status' => 'aktif'])->assignRole(['keuangan', 'amil']);
    $kabagPkp = User::factory()->create(['status' => 'aktif'])->assignRole(['kabag_pkp', 'amil']);

    $desa = Desa::firstOrFail();
    $program = Program::where('sub_bidang', 'pendistribusian')->firstOrFail();
    $zm = SumberDana::where('kode', 'ZM')->firstOrFail();
    $fakir = Asnaf::where('kode', 'ilike', 'fakir')->firstOrFail();

    test()->actingAs($pelayanan);
    $permohonan = app(BuatPermohonan::class)->jalankan([
        'tanggal' => now()->toDateString(),
        'jenis_pemohon' => 'perorangan',
        'pemohon_sama_mustahik' => true,
        'penerima_manfaat' => [[
            'nama' => 'Pak Rahmat',
            'telepon' => '081211112222',
            'alamat' => 'Cianjur Kota',
            'desa_id' => $desa->id,
            'kecamatan_id' => $desa->kecamatan_id,
        ]],
        'program_id' => $program->id,
        'perihal' => 'Bantuan modal usaha kecil',
        'nominal_diajukan' => 2_500_000,
    ]);

    test()->actingAs($kabag);
    app(ProsesLangkahPermohonan::class)->jalankan([
        'permohonan_id' => $permohonan->id,
        'sumber_dana_id' => $zm->id,
        'asnaf_id' => $fakir->id,
        'waka_tujuan_peran' => 'waka_2',
        'petugas_lapangan_id' => $staf->id,
    ]);

    test()->actingAs($staf);
    app(ProsesLangkahPermohonan::class)->jalankan([
        'permohonan_id' => $permohonan->id,
        'catatan_asesmen' => 'Layak dibantu sesuai hasil survei lapangan.',
        'nominal_usulan' => 2_000_000,
    ]);

    test()->actingAs($waka2);
    app(ProsesLangkahPermohonan::class)->jalankan([
        'permohonan_id' => $permohonan->id,
        'nominal_usulan' => 2_000_000,
    ]);

    test()->actingAs($ketua);
    $permohonan = app(ProsesLangkahPermohonan::class)->jalankan([
        'permohonan_id' => $permohonan->id,
        'nominal_disetujui' => 2_000_000,
    ]);

    return compact('permohonan', 'pelayanan', 'kabag', 'staf', 'waka2', 'ketua', 'keuangan', 'kabagPkp');
}

it('ACC Ketua mengirim notifikasi ke Keuangan dan Kabag PKP, masuk Disposisi Saya, dan tampil di antrean Pengeluaran Kas', function (): void {
    $ctx = siapkanPermohonanTahap6();
    $permohonan = $ctx['permohonan'];

    expect($permohonan->status_kode)->toBe('proses_staf')
        ->and($permohonan->langkah_sekarang)->toBe(6);

    // Notifikasi permintaan dana terkirim ke keuangan, kabag_pkp, dan staf pendis.
    expect(Notifikasi::where('user_id', $ctx['keuangan']->id)->where('jenis', 'keuangan_permintaan_dana')->where('ref_id', $permohonan->id)->exists())->toBeTrue()
        ->and(Notifikasi::where('user_id', $ctx['kabagPkp']->id)->where('jenis', 'keuangan_permintaan_dana')->where('ref_id', $permohonan->id)->exists())->toBeTrue()
        ->and(Notifikasi::where('user_id', $ctx['staf']->id)->where('jenis', 'proses_staf')->where('ref_id', $permohonan->id)->exists())->toBeTrue();

    // Muncul di Antrean Disposisi Saya dan badge sidebar untuk Keuangan & Kabag PKP.
    $antreanService = app(AntreanDisposisiService::class);
    expect($antreanService->hitungUntuk($ctx['keuangan']))->toBe(1)
        ->and($antreanService->hitungUntuk($ctx['kabagPkp']))->toBe(1);

    $this->actingAs($ctx['keuangan'])
        ->get(route('distribusi.disposisi-saya'))
        ->assertOk()
        ->assertInertia(fn (Assert $p) => $p->has('antrean', 1)->where('antrean.0.id', $permohonan->id));

    // Muncul di panel Antrean Permohonan Menunggu Dana pada halaman Pengeluaran Kas.
    $this->actingAs($ctx['keuangan'])
        ->get(route('pkp.keuangan.pengeluaran.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $p) => $p
            ->has('antrean_permohonan', 1)
            ->where('antrean_permohonan.0.id', $permohonan->id)
            ->where('antrean_permohonan.0.nominal_disetujui', 2_000_000));

    // Halaman detail permohonan Tahap 6 tidak mengirim prop tombol Buat Pengeluaran Kas (staf hanya mengajukan ke Keuangan).
    $admin = User::factory()->create(['status' => 'aktif'])->assignRole(['admin', 'amil']);
    foreach ([$ctx['staf'], $ctx['keuangan'], $admin] as $aktor) {
        $this->actingAs($aktor)
            ->get(route('distribusi.permohonan.show', $permohonan))
            ->assertOk()
            ->assertInertia(fn (Assert $p) => $p
                ->component('distribusi/permohonan/show')
                ->where('permohonan.status_kode', 'proses_staf')
                ->missing('bisa_buat_pengeluaran_kas'));
    }

    // Staf mengirim pengingat/pengajuan ke Keuangan -> notifikasi pengingat terkirim ke keuangan & kabag_pkp.
    $this->actingAs($ctx['staf']);
    app(ProsesLangkahPermohonan::class)->jalankan([
        'permohonan_id' => $permohonan->id,
        'aksi' => 'catat_permintaan',
        'catatan' => 'Mohon disiapkan dana tunai hari ini.',
    ]);

    expect(Notifikasi::where('user_id', $ctx['keuangan']->id)->where('jenis', 'keuangan_pengingat_dana')->where('ref_id', $permohonan->id)->exists())->toBeTrue()
        ->and(Notifikasi::where('user_id', $ctx['kabagPkp']->id)->where('jenis', 'keuangan_pengingat_dana')->where('ref_id', $permohonan->id)->exists())->toBeTrue();
});

it('Aksi manual dana_tersedia ditolak dan finalisasi Pengeluaran Kas Keuangan otomatis memindahkan permohonan ke Tahap 7 dengan pembukuan 2-tahap anti-dobel', function (): void {
    $ctx = siapkanPermohonanTahap6();
    $permohonan = $ctx['permohonan'];

    // Tombol/aksi manual dana_tersedia dan teruskan di proses_staf ditolak di server.
    foreach ([$ctx['staf'], $ctx['kabag'], $ctx['keuangan']] as $aktor) {
        $this->actingAs($aktor);
        expect(fn () => app(ProsesLangkahPermohonan::class)->jalankan([
            'permohonan_id' => $permohonan->id,
            'aksi' => 'dana_tersedia',
        ]))->toThrow(ValidationException::class);

        expect(fn () => app(ProsesLangkahPermohonan::class)->jalankan([
            'permohonan_id' => $permohonan->id,
            'aksi' => 'teruskan',
        ]))->toThrow(ValidationException::class);
    }

    // Keuangan menyimpan draf Pengeluaran Kas -> nominal dikunci ACC Ketua, COA lawan 1102.03, metode TUNAI, tanpa rekening bank.
    $this->actingAs($ctx['keuangan']);
    $draft = app(SimpanPengeluaranKas::class)->jalankan([
        'tanggal' => now()->toDateString(),
        'jenis' => PengeluaranKas::JENIS_PENYALURAN_BANTUAN,
        'permohonan_id' => $permohonan->id,
        'penerima' => $ctx['staf']->name,
        'uraian' => "Penyerahan uang tunai bantuan {$permohonan->nomor}",
        'jumlah' => 999_999, // harus di-override ke 2.000.000 (ACC Ketua)
    ]);

    $coaUangMuka = Coa::where('kode', '1102.03')->firstOrFail();
    $coaKasTunai = Coa::where('kode', '1101.01')->firstOrFail();
    $metodeTunai = MetodeBayar::where('kode', 'TUNAI')->firstOrFail();

    expect($draft->status)->toBe(PengeluaranKas::STATUS_DRAFT)
        ->and($draft->jumlah)->toBe(2_000_000)
        ->and($draft->coa_lawan_id)->toBe($coaUangMuka->id)
        ->and($draft->coa_kas_id)->toBe($coaKasTunai->id)
        ->and($draft->metode_bayar_id)->toBe($metodeTunai->id)
        ->and($draft->rekening_id)->toBeNull()
        ->and($permohonan->fresh()->status_kode)->toBe('proses_staf');

    // Duplikasi Pengeluaran Kas aktif untuk permohonan yang sama ditolak.
    expect(fn () => app(SimpanPengeluaranKas::class)->jalankan([
        'tanggal' => now()->toDateString(),
        'jenis' => PengeluaranKas::JENIS_PENYALURAN_BANTUAN,
        'permohonan_id' => $permohonan->id,
        'penerima' => $ctx['staf']->name,
        'uraian' => 'Duplikasi pengeluaran',
    ]))->toThrow(ValidationException::class);

    // Staff Keuangan memfinalkan sendiri Pengeluaran Kas Penyaluran tanpa perlu Maker-Checker ulang.
    $final = app(FinalkanPengeluaranPenyaluran::class)->jalankan(['id' => $draft->id]);

    $permohonanTahap7 = $permohonan->fresh();
    expect($final->status)->toBe(PengeluaranKas::STATUS_FINAL)
        ->and($final->nomor)->not->toBeNull()
        ->and($permohonanTahap7->status_kode)->toBe('dana_tersedia')
        ->and($permohonanTahap7->langkah_sekarang)->toBe(7)
        ->and($permohonanTahap7->kesiapan_keuangan)->toBe('siap')
        ->and($permohonanTahap7->keuangan_diproses_oleh)->toBe($ctx['keuangan']->id);

    // Notifikasi dana tersedia terkirim ke pelayanan_mustahik dan staf pendis.
    expect(Notifikasi::where('user_id', $ctx['pelayanan']->id)->where('jenis', 'dana_tersedia')->where('ref_id', $permohonan->id)->exists())->toBeTrue()
        ->and(Notifikasi::where('user_id', $ctx['staf']->id)->where('jenis', 'dana_tersedia')->where('ref_id', $permohonan->id)->exists())->toBeTrue();

    // Tahap 6 BKU & Jurnal: tercatat 1x di v_bku_kas_keluar dan jurnal Debit 1102.03 / Kredit 1101.01.
    expect(DB::table('v_bku_kas_keluar')->count())->toBe(1)
        ->and(DB::table('v_bku_kas_keluar')->first()->sumber_tabel)->toBe('pengeluaran_kas');

    $jurnalTahap6 = Jurnal::with('details.coa')
        ->where('ref_tabel', 'pengeluaran_kas')
        ->where('ref_id', $final->id)
        ->firstOrFail();

    expect($jurnalTahap6->details->firstWhere('debit', '>', 0)->coa->kode)->toBe('1102.03')
        ->and($jurnalTahap6->details->firstWhere('kredit', '>', 0)->coa->kode)->toBe('1101.01');

    // Tahap 7 Realisasi penuh oleh Pelayanan Mustahik -> tidak mendobelkan v_bku_kas_keluar dan jurnal pertanggungjawaban Kredit 1102.03.
    $this->actingAs($ctx['pelayanan']);
    $dicairkan = app(ProsesLangkahPermohonan::class)->jalankan([
        'permohonan_id' => $permohonan->id,
        'nominal_realisasi' => 2_000_000,
        'tanggal_realisasi' => now()->toDateString(),
        'penerima_bantuan_tipe' => 'penerima_manfaat',
        'catatan' => 'Diserahkan tunai ke penerima manfaat.',
    ]);

    expect($dicairkan->status_kode)->toBe('dicairkan')
        ->and(DB::table('v_bku_kas_keluar')->count())->toBe(1)
        ->and((int) DB::table('v_bku_kas_keluar')->sum('jumlah'))->toBe(2_000_000);

    $jurnalTahap7 = Jurnal::with('details.coa')
        ->where('ref_tabel', 'penyaluran')
        ->firstOrFail();

    expect($jurnalTahap7->details->firstWhere('debit', '>', 0)->coa->kode)->toStartWith('5101.')
        ->and($jurnalTahap7->details->firstWhere('kredit', '>', 0)->coa->kode)->toBe('1102.03')
        ->and($jurnalTahap7->total_debit)->toBe(2_000_000);
});

it('Realisasi Tahap 7 menolak nominal melebihi Pengeluaran Kas dan mengirim notifikasi pengembalian sisa dana jika lebih kecil', function (): void {
    $ctx = siapkanPermohonanTahap6();
    $permohonan = $ctx['permohonan'];

    $this->actingAs($ctx['keuangan']);
    $pengeluaran = app(SimpanPengeluaranKas::class)->jalankan([
        'tanggal' => now()->toDateString(),
        'jenis' => PengeluaranKas::JENIS_PENYALURAN_BANTUAN,
        'permohonan_id' => $permohonan->id,
        'penerima' => $ctx['staf']->name,
        'uraian' => "Penyerahan uang tunai bantuan {$permohonan->nomor}",
        'langsung_final' => true,
    ]);

    $this->actingAs($ctx['pelayanan']);

    // Nominal melebihi dana yang diserahkan (2.000.000) wajib ditolak.
    expect(fn () => app(ProsesLangkahPermohonan::class)->jalankan([
        'permohonan_id' => $permohonan->id,
        'nominal_realisasi' => 2_250_000,
        'tanggal_realisasi' => now()->toDateString(),
        'penerima_bantuan_tipe' => 'penerima_manfaat',
    ]))->toThrow(ValidationException::class);

    // Nominal lebih kecil (1.750.000) diizinkan dengan alasan selisih, menyisakan 250.000 di 1102.03 dan memicu notifikasi ke Keuangan.
    $selesai = app(ProsesLangkahPermohonan::class)->jalankan([
        'permohonan_id' => $permohonan->id,
        'nominal_realisasi' => 1_750_000,
        'tanggal_realisasi' => now()->toDateString(),
        'penerima_bantuan_tipe' => 'penerima_manfaat',
        'catatan' => 'Kebutuhan biaya aktual lebih rendah dari estimasi awal.',
    ]);

    expect($selesai->status_kode)->toBe('dicairkan')
        ->and($selesai->nominal_realisasi)->toBe(1_750_000)
        ->and(Notifikasi::where('user_id', $ctx['keuangan']->id)->where('jenis', 'pengembalian_sisa_dana')->where('ref_id', $permohonan->id)->exists())->toBeTrue()
        ->and(Notifikasi::where('user_id', $ctx['kabagPkp']->id)->where('jenis', 'pengembalian_sisa_dana')->where('ref_id', $permohonan->id)->exists())->toBeTrue();

    // Pembatalan Pengeluaran Kas ditolak jika permohonan sudah dicairkan.
    $this->actingAs($ctx['kabagPkp']);
    expect(fn () => app(BatalkanPengeluaranKas::class)->jalankan([
        'id' => $pengeluaran->id,
        'alasan_batal' => 'Mencoba membatalkan pengeluaran yang sudah dicairkan.',
    ]))->toThrow(ValidationException::class);
});

it('Sinkronisasi pembatalan Pengeluaran Kas mengembalikan permohonan dari Tahap 7 ke Tahap 6 dan memblokir rollback atau tolak saat aktif', function (): void {
    $ctx = siapkanPermohonanTahap6();
    $permohonan = $ctx['permohonan'];

    $this->actingAs($ctx['keuangan']);
    $pengeluaran = app(SimpanPengeluaranKas::class)->jalankan([
        'tanggal' => now()->toDateString(),
        'jenis' => PengeluaranKas::JENIS_PENYALURAN_BANTUAN,
        'permohonan_id' => $permohonan->id,
        'penerima' => $ctx['staf']->name,
        'uraian' => "Penyerahan uang tunai bantuan {$permohonan->nomor}",
        'langsung_final' => true,
    ]);

    // Selama Pengeluaran Kas aktif, Rollback dan Tolak permohonan diblokir.
    $this->actingAs($ctx['kabag']);
    expect(fn () => app(RollbackPermohonan::class)->jalankan([
        'permohonan_id' => $permohonan->id,
        'status_tujuan' => 'acc_ketua',
        'alasan_rollback' => 'Mencoba rollback saat Pengeluaran Kas aktif.',
    ]))->toThrow(ValidationException::class);

    expect(fn () => app(TolakPermohonan::class)->jalankan([
        'permohonan_id' => $permohonan->id,
        'alasan_tolak' => 'Mencoba menolak permohonan saat Pengeluaran Kas masih aktif.',
    ]))->toThrow(ValidationException::class);

    // Kabag PKP membatalkan Pengeluaran Kas sebelum dicairkan -> Jurnal batal, permohonan otomatis mundur ke Tahap 6.
    $this->actingAs($ctx['kabagPkp']);
    app(BatalkanPengeluaranKas::class)->jalankan([
        'id' => $pengeluaran->id,
        'alasan_batal' => 'Nominal atau tanggal penyerahan kas perlu diperbaiki.',
    ]);

    $mundur = $permohonan->fresh();
    expect($mundur->status_kode)->toBe('proses_staf')
        ->and($mundur->langkah_sekarang)->toBe(6)
        ->and($mundur->kesiapan_keuangan)->toBe('diminta')
        ->and(Jurnal::where('ref_tabel', 'pengeluaran_kas')->where('ref_id', $pengeluaran->id)->where('status', Jurnal::STATUS_BATAL)->exists())->toBeTrue()
        ->and(Notifikasi::where('user_id', $ctx['pelayanan']->id)->where('jenis', 'pembatalan_dana_tersedia')->where('ref_id', $permohonan->id)->exists())->toBeTrue()
        ->and(Notifikasi::where('user_id', $ctx['staf']->id)->where('jenis', 'pembatalan_dana_tersedia')->where('ref_id', $permohonan->id)->exists())->toBeTrue();

    // Setelah Pengeluaran Kas dibatalkan, Keuangan dapat membuat ulang Pengeluaran Kas baru untuk permohonan yang sama.
    $this->actingAs($ctx['keuangan']);
    $pengeluaranBaru = app(SimpanPengeluaranKas::class)->jalankan([
        'tanggal' => now()->toDateString(),
        'jenis' => PengeluaranKas::JENIS_PENYALURAN_BANTUAN,
        'permohonan_id' => $permohonan->id,
        'penerima' => $ctx['staf']->name,
        'uraian' => "Penyerahan ulang dana bantuan {$permohonan->nomor}",
        'langsung_final' => true,
    ]);

    expect($pengeluaranBaru->status)->toBe(PengeluaranKas::STATUS_FINAL)
        ->and($permohonan->fresh()->status_kode)->toBe('dana_tersedia');
});
