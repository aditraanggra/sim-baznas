<?php

use App\Actions\Distribusi\AjukanTambahanDana;
use App\Actions\Distribusi\BatalkanTambahanDana;
use App\Actions\Distribusi\BuatPermohonan;
use App\Actions\Distribusi\ProsesLangkahPermohonan;
use App\Actions\Distribusi\ProsesTambahanDanaKetua;
use App\Actions\Distribusi\RollbackPermohonan;
use App\Actions\Keuangan\BatalkanPengeluaranKas;
use App\Actions\Keuangan\BatalkanPengembalianSisaDana;
use App\Actions\Keuangan\CatatPengembalianSisaDana;
use App\Actions\Keuangan\SimpanPengeluaranKas;
use App\Models\Asnaf;
use App\Models\Coa;
use App\Models\Desa;
use App\Models\MetodeBayar;
use App\Models\Notifikasi;
use App\Models\Penerimaan;
use App\Models\PengeluaranKas;
use App\Models\PengembalianSisaDana;
use App\Models\Permohonan;
use App\Models\PermohonanTambahanDana;
use App\Models\Program;
use App\Models\SumberDana;
use App\Models\User;
use App\Services\Distribusi\AntreanDisposisiService;
use App\Services\Keuangan\BkuService;
use Database\Seeders\BidangSeeder;
use Database\Seeders\CoaPsak109Seeder;
use Database\Seeders\MasterDanaSeeder;
use Database\Seeders\MasterOperasionalSeeder;
use Database\Seeders\PeranSeeder;
use Database\Seeders\WilayahSeeder;
use Illuminate\Auth\Access\AuthorizationException;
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
        CoaPsak109Seeder::class,
    ]);
});

/**
 * @return array{
 *     permohonan: Permohonan,
 *     pengeluaranAwal: PengeluaranKas,
 *     pelayanan: User,
 *     kabag: User,
 *     staf: User,
 *     waka2: User,
 *     ketua: User,
 *     keuangan: User,
 *     kabagPkp: User
 * }
 */
function siapkanPermohonanTahap7Selisih(): array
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
            'nama' => 'Ibu Siti Aminah',
            'telepon' => '081233334444',
            'alamat' => 'Cianjur Selatan',
            'desa_id' => $desa->id,
            'kecamatan_id' => $desa->kecamatan_id,
        ]],
        'program_id' => $program->id,
        'perihal' => 'Bantuan biaya pengobatan lanjutan',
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
        'catatan_asesmen' => 'Layak mendapat bantuan medis sesuai hasil survei.',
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

    test()->actingAs($keuangan);
    $pengeluaranAwal = app(SimpanPengeluaranKas::class)->jalankan([
        'tanggal' => now()->toDateString(),
        'jenis' => PengeluaranKas::JENIS_PENYALURAN_BANTUAN,
        'permohonan_id' => $permohonan->id,
        'penerima' => $staf->name,
        'uraian' => "Penyerahan uang tunai bantuan awal {$permohonan->nomor}",
        'langsung_final' => true,
    ]);

    $permohonan = $permohonan->fresh();

    return compact('permohonan', 'pengeluaranAwal', 'pelayanan', 'kabag', 'staf', 'waka2', 'ketua', 'keuangan', 'kabagPkp');
}

it('Adendum tambahan dana mengunci realisasi Tahap 7, menegakkan Maker-Checker Ketua, menerbitkan Pengeluaran Kas Tambahan di Keuangan, dan menjaga anti-dobel BKU', function (): void {
    $ctx = siapkanPermohonanTahap7Selisih();
    $permohonan = $ctx['permohonan'];

    expect($permohonan->status_kode)->toBe('dana_tersedia')
        ->and($permohonan->nominal_disetujui)->toBe(2_000_000)
        ->and($permohonan->nominal_disetujui_awal)->toBe(2_000_000);

    // 1. Pelayanan Mustahik mengajukan tambahan dana Rp 600.000
    $this->actingAs($ctx['pelayanan'])
        ->post(route('distribusi.permohonan.tambahan-dana.ajukan', $permohonan->id), [
            'nominal_usulan' => 600_000,
            'alasan' => 'Biaya tindakan rumah sakit meningkat setelah pemeriksaan dokter.',
        ])
        ->assertRedirect();

    $adendum1 = PermohonanTambahanDana::where('permohonan_id', $permohonan->id)->firstOrFail();
    expect($adendum1->urutan)->toBe(1)
        ->and($adendum1->status)->toBe(PermohonanTambahanDana::STATUS_MENUNGGU_ACC_KETUA)
        ->and($adendum1->nominal_usulan)->toBe(600_000)
        ->and($permohonan->fresh()->nominal_disetujui_awal)->toBe(2_000_000);

    // Notifikasi ke Ketua + antrean disposisi berpindah ke Ketua (dan hilang sementara dari Pelayanan)
    expect(Notifikasi::where('user_id', $ctx['ketua']->id)->where('jenis', 'adendum_tambahan_dana')->where('ref_id', $permohonan->id)->exists())->toBeTrue();
    $antreanService = app(AntreanDisposisiService::class);
    expect($antreanService->hitungUntuk($ctx['ketua']))->toBe(1)
        ->and($antreanService->hitungUntuk($ctx['pelayanan']))->toBe(0);

    // Realisasi Tahap 7, pengajuan adendum kedua, dan rollback dikunci selama adendum aktif
    $this->actingAs($ctx['pelayanan']);
    expect(fn () => app(ProsesLangkahPermohonan::class)->jalankan([
        'permohonan_id' => $permohonan->id,
        'nominal_realisasi' => 2_000_000,
        'tanggal_realisasi' => now()->toDateString(),
        'penerima_bantuan_tipe' => 'penerima_manfaat',
    ]))->toThrow(ValidationException::class);

    expect(fn () => app(AjukanTambahanDana::class)->jalankan([
        'permohonan_id' => $permohonan->id,
        'nominal_usulan' => 100_000,
        'alasan' => 'Mencoba membuat adendum ganda sekaligus.',
    ]))->toThrow(ValidationException::class);

    $this->actingAs($ctx['kabag']);
    expect(fn () => app(RollbackPermohonan::class)->jalankan([
        'permohonan_id' => $permohonan->id,
        'status_tujuan' => 'acc_ketua',
        'alasan_rollback' => 'Mencoba rollback saat adendum aktif.',
    ]))->toThrow(ValidationException::class);

    // Otorisasi ACC adendum: Waka II ditolak 403
    $this->actingAs($ctx['waka2'])
        ->post(route('distribusi.permohonan.tambahan-dana.proses-ketua', [$permohonan->id, $adendum1->id]), [
            'keputusan' => 'setujui',
            'nominal_disetujui' => 600_000,
        ])
        ->assertForbidden();

    // Ketua menolak tanpa alasan valid -> ValidationException
    $this->actingAs($ctx['ketua']);
    expect(fn () => app(ProsesTambahanDanaKetua::class)->jalankan([
        'tambahan_dana_id' => $adendum1->id,
        'keputusan' => 'tolak',
        'catatan_ketua' => 'No',
    ]))->toThrow(ValidationException::class);

    // Ketua menolak dengan alasan valid -> Tahap 7 terbuka kembali dengan plafon awal 2.000.000
    $adendumDitolak = app(ProsesTambahanDanaKetua::class)->jalankan([
        'tambahan_dana_id' => $adendum1->id,
        'keputusan' => 'tolak',
        'catatan_ketua' => 'Rincian tagihan rumah sakit belum dilampirkan.',
    ]);

    expect($adendumDitolak->status)->toBe(PermohonanTambahanDana::STATUS_DITOLAK)
        ->and($antreanService->hitungUntuk($ctx['ketua']))->toBe(0)
        ->and($antreanService->hitungUntuk($ctx['pelayanan']))->toBe(1)
        ->and(Notifikasi::where('user_id', $ctx['pelayanan']->id)->where('jenis', 'adendum_ditolak')->where('ref_id', $permohonan->id)->exists())->toBeTrue();

    // Maker-Checker test: Ketua yang mengajukan sendiri (punya peran ganda) ditolak memproses sendiri
    $ketuaGanda = User::factory()->create(['status' => 'aktif'])->assignRole(['ketua', 'kabag_pendis_pendag', 'amil']);
    $this->actingAs($ketuaGanda);
    $adendumMaker = app(AjukanTambahanDana::class)->jalankan([
        'permohonan_id' => $permohonan->id,
        'nominal_usulan' => 300_000,
        'alasan' => 'Pengajuan langsung oleh user berperan ganda.',
    ]);
    expect(fn () => app(ProsesTambahanDanaKetua::class)->jalankan([
        'tambahan_dana_id' => $adendumMaker->id,
        'keputusan' => 'setujui',
        'nominal_disetujui' => 300_000,
    ]))->toThrow(ValidationException::class);

    // Batalkan adendumMaker dulu oleh kabag agar antrean bersih kembali
    $this->actingAs($ctx['kabag']);
    app(BatalkanTambahanDana::class)->jalankan([
        'tambahan_dana_id' => $adendumMaker->id,
        'alasan_batal' => 'Pengajuan uji Maker-Checker dibatalkan.',
    ]);

    // 2. Staf Pendistribusian mengajukan adendum baru Rp 700.000 -> Ketua ACC Rp 500.000
    $this->actingAs($ctx['staf']);
    $adendum2 = app(AjukanTambahanDana::class)->jalankan([
        'permohonan_id' => $permohonan->id,
        'nominal_usulan' => 700_000,
        'alasan' => 'Kwitansi resmi apotek dan lab RS sudah lengkap terverifikasi.',
    ]);

    $this->actingAs($ctx['ketua']);
    $adendumAcc = app(ProsesTambahanDanaKetua::class)->jalankan([
        'tambahan_dana_id' => $adendum2->id,
        'keputusan' => 'setujui',
        'nominal_disetujui' => 500_000,
        'catatan_ketua' => 'Disetujui sesuai pagu kesehatan maksimal.',
    ]);

    $permohonanSetelahAcc = $permohonan->fresh();
    expect($adendumAcc->status)->toBe(PermohonanTambahanDana::STATUS_MENUNGGU_KEUANGAN)
        ->and($adendumAcc->nominal_disetujui)->toBe(500_000)
        ->and($permohonanSetelahAcc->nominal_disetujui)->toBe(2_500_000)
        ->and($permohonanSetelahAcc->nominal_disetujui_awal)->toBe(2_000_000)
        ->and(Notifikasi::where('user_id', $ctx['keuangan']->id)->where('jenis', 'keuangan_tambahan_dana')->where('ref_id', $permohonan->id)->exists())->toBeTrue()
        ->and(Notifikasi::where('user_id', $ctx['kabagPkp']->id)->where('jenis', 'keuangan_tambahan_dana')->where('ref_id', $permohonan->id)->exists())->toBeTrue()
        ->and($antreanService->hitungUntuk($ctx['keuangan']))->toBe(1);

    // Muncul di Disposisi Saya Keuangan dan tab antrean Pengeluaran Kas
    $this->actingAs($ctx['keuangan'])
        ->get(route('distribusi.disposisi-saya'))
        ->assertOk()
        ->assertInertia(fn (Assert $p) => $p
            ->has('antrean', 1)
            ->where('antrean.0.jenis_antrean', 'tambahan_dana')
            ->where('antrean.0.nominal_antrean', 500_000));

    $this->actingAs($ctx['keuangan'])
        ->get(route('pkp.keuangan.pengeluaran.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $p) => $p
            ->has('antrean_permohonan', 1)
            ->where('antrean_permohonan.0.tambahan_dana_id', $adendumAcc->id)
            ->where('antrean_permohonan.0.adalah_tambahan', true)
            ->where('antrean_permohonan.0.nominal_disetujui', 500_000));

    // 3. Keuangan mencairkan Pengeluaran Kas Tambahan (nominal terkunci ACC Ketua tambahan 500.000, metode Tunai)
    $this->actingAs($ctx['keuangan']);
    $metodeTunai = MetodeBayar::where('kode', 'TUNAI')->firstOrFail();
    $kasTambahan = app(SimpanPengeluaranKas::class)->jalankan([
        'tanggal' => now()->toDateString(),
        'jenis' => PengeluaranKas::JENIS_PENYALURAN_BANTUAN,
        'permohonan_id' => $permohonan->id,
        'permohonan_tambahan_dana_id' => $adendumAcc->id,
        'penerima' => $ctx['staf']->name,
        'uraian' => "Penyerahan tambahan dana Adendum ke-{$adendumAcc->urutan} {$permohonan->nomor}",
        'jumlah' => 999_999, // harus terkunci 500.000
        'langsung_final' => true,
    ]);

    expect($kasTambahan->status)->toBe(PengeluaranKas::STATUS_FINAL)
        ->and($kasTambahan->jumlah)->toBe(500_000)
        ->and($kasTambahan->metode_bayar_id)->toBe($metodeTunai->id)
        ->and($kasTambahan->rekening_id)->toBeNull()
        ->and($adendumAcc->fresh()->status)->toBe(PermohonanTambahanDana::STATUS_DICAIRKAN)
        ->and(DB::table('v_bku_kas_keluar')->count())->toBe(2)
        ->and((int) DB::table('v_bku_kas_keluar')->sum('jumlah'))->toBe(2_500_000)
        ->and($antreanService->hitungUntuk($ctx['keuangan']))->toBe(0)
        ->and($antreanService->hitungUntuk($ctx['pelayanan']))->toBe(1);

    // 4. Pelayanan Mustahik menyelesaikan realisasi penuh Rp 2.500.000 -> v_bku_kas_keluar tetap 2 baris (anti-dobel)
    $this->actingAs($ctx['pelayanan']);
    $selesai = app(ProsesLangkahPermohonan::class)->jalankan([
        'permohonan_id' => $permohonan->id,
        'nominal_realisasi' => 2_500_000,
        'tanggal_realisasi' => now()->toDateString(),
        'penerima_bantuan_tipe' => 'penerima_manfaat',
        'catatan' => 'Seluruh dana awal dan tambahan sudah diserahkan ke penerima manfaat.',
    ]);

    expect($selesai->status_kode)->toBe('dicairkan')
        ->and($selesai->nominal_realisasi)->toBe(2_500_000)
        ->and($selesai->sisa_dana_nominal)->toBe(0)
        ->and($selesai->sisa_dana_status)->toBe('tidak_ada')
        ->and(DB::table('v_bku_kas_keluar')->count())->toBe(2)
        ->and((int) DB::table('v_bku_kas_keluar')->sum('jumlah'))->toBe(2_500_000);
});

it('Pembatalan adendum dan urutan pembatalan Pengeluaran Kas Tambahan vs Awal ditegakkan ketat', function (): void {
    $ctx = siapkanPermohonanTahap7Selisih();
    $permohonan = $ctx['permohonan'];

    // Ajukan adendum 1 lalu batalkan sendiri oleh pengaju saat masih menunggu_acc_ketua
    $this->actingAs($ctx['pelayanan']);
    $td1 = app(AjukanTambahanDana::class)->jalankan([
        'permohonan_id' => $permohonan->id,
        'nominal_usulan' => 400_000,
        'alasan' => 'Salah input estimasi awal, perlu dibatalkan.',
    ]);

    app(BatalkanTambahanDana::class)->jalankan([
        'tambahan_dana_id' => $td1->id,
        'alasan_batal' => 'Ternyata biaya obat ditanggung BPJS.',
    ]);
    expect($td1->fresh()->status)->toBe(PermohonanTambahanDana::STATUS_DIBATALKAN);

    // Ajukan adendum 2 -> ACC Ketua -> Pelayanan dilarang batalkan, Kabag Pendis bisa batalkan dan nominal_disetujui kembali ke awal
    $td2 = app(AjukanTambahanDana::class)->jalankan([
        'permohonan_id' => $permohonan->id,
        'nominal_usulan' => 500_000,
        'alasan' => 'Tambahan transport pasien rujukan.',
    ]);

    $this->actingAs($ctx['ketua']);
    app(ProsesTambahanDanaKetua::class)->jalankan([
        'tambahan_dana_id' => $td2->id,
        'keputusan' => 'setujui',
        'nominal_disetujui' => 450_000,
    ]);
    expect($permohonan->fresh()->nominal_disetujui)->toBe(2_450_000);

    $this->actingAs($ctx['pelayanan']);
    expect(fn () => app(BatalkanTambahanDana::class)->jalankan([
        'tambahan_dana_id' => $td2->id,
        'alasan_batal' => 'Mencoba membatalkan adendum yang sudah ACC.',
    ]))->toThrow(AuthorizationException::class);

    $this->actingAs($ctx['kabag']);
    app(BatalkanTambahanDana::class)->jalankan([
        'tambahan_dana_id' => $td2->id,
        'alasan_batal' => 'Bantuan transport sudah difasilitasi ambulans desa.',
    ]);
    expect($td2->fresh()->status)->toBe(PermohonanTambahanDana::STATUS_DIBATALKAN)
        ->and($permohonan->fresh()->nominal_disetujui)->toBe(2_000_000);

    // Ajukan adendum 3 -> ACC Ketua -> Keuangan terbitkan Pengeluaran Kas Tambahan Final
    $this->actingAs($ctx['staf']);
    $td3 = app(AjukanTambahanDana::class)->jalankan([
        'permohonan_id' => $permohonan->id,
        'nominal_usulan' => 350_000,
        'alasan' => 'Tambahan pembelian alat bantu jalan.',
    ]);

    $this->actingAs($ctx['ketua']);
    app(ProsesTambahanDanaKetua::class)->jalankan([
        'tambahan_dana_id' => $td3->id,
        'keputusan' => 'setujui',
        'nominal_disetujui' => 350_000,
    ]);

    $this->actingAs($ctx['keuangan']);
    $kasTambahan = app(SimpanPengeluaranKas::class)->jalankan([
        'tanggal' => now()->toDateString(),
        'jenis' => PengeluaranKas::JENIS_PENYALURAN_BANTUAN,
        'permohonan_id' => $permohonan->id,
        'permohonan_tambahan_dana_id' => $td3->id,
        'penerima' => $ctx['staf']->name,
        'uraian' => "Penyerahan tambahan {$permohonan->nomor}",
        'langsung_final' => true,
    ]);

    // Pengeluaran Kas Awal tidak boleh dibatalkan selama Pengeluaran Kas Tambahan aktif
    $this->actingAs($ctx['kabagPkp']);
    expect(fn () => app(BatalkanPengeluaranKas::class)->jalankan([
        'id' => $ctx['pengeluaranAwal']->id,
        'alasan_batal' => 'Mencoba batalkan kas awal lebih dulu.',
    ]))->toThrow(ValidationException::class);

    // Membatalkan Pengeluaran Kas Tambahan mengembalikan status adendum ke menunggu_keuangan, permohonan tetap di Tahap 7
    app(BatalkanPengeluaranKas::class)->jalankan([
        'id' => $kasTambahan->id,
        'alasan_batal' => 'Tanggal penyerahan kas tambahan perlu diganti.',
    ]);

    expect($kasTambahan->fresh()->status)->toBe(PengeluaranKas::STATUS_BATAL)
        ->and($td3->fresh()->status)->toBe(PermohonanTambahanDana::STATUS_MENUNGGU_KEUANGAN)
        ->and($permohonan->fresh()->status_kode)->toBe('dana_tersedia')
        ->and($permohonan->fresh()->langkah_sekarang)->toBe(7);

    // Keuangan dapat menerbitkan ulang Pengeluaran Kas Tambahan untuk adendum yang sama
    $this->actingAs($ctx['keuangan']);
    $kasTambahanUlang = app(SimpanPengeluaranKas::class)->jalankan([
        'tanggal' => now()->toDateString(),
        'jenis' => PengeluaranKas::JENIS_PENYALURAN_BANTUAN,
        'permohonan_id' => $permohonan->id,
        'permohonan_tambahan_dana_id' => $td3->id,
        'penerima' => $ctx['staf']->name,
        'uraian' => "Penyerahan ulang tambahan {$permohonan->nomor}",
        'langsung_final' => true,
    ]);

    expect($kasTambahanUlang->status)->toBe(PengeluaranKas::STATUS_FINAL)
        ->and($td3->fresh()->status)->toBe(PermohonanTambahanDana::STATUS_DICAIRKAN);
});

it('Realisasi kurang wajib alasan, memicu pengembalian sisa tunai 1-langkah di Keuangan ke v_bku_kas_masuk non-ZIS dan saldo Cash Opname, serta mendukung pembatalan soft', function (): void {
    $ctx = siapkanPermohonanTahap7Selisih();
    $permohonan = $ctx['permohonan'];

    $this->actingAs($ctx['pelayanan']);

    // Realisasi < 2.000.000 tanpa catatan atau < 5 karakter wajib ditolak
    expect(fn () => app(ProsesLangkahPermohonan::class)->jalankan([
        'permohonan_id' => $permohonan->id,
        'nominal_realisasi' => 1_750_000,
        'tanggal_realisasi' => now()->toDateString(),
        'penerima_bantuan_tipe' => 'penerima_manfaat',
        'catatan' => 'Sisa',
    ]))->toThrow(ValidationException::class);

    // Realisasi Rp 1.750.000 dengan alasan valid -> langsung dicairkan + sisa Rp 250.000 menunggu pengembalian
    $selesai = app(ProsesLangkahPermohonan::class)->jalankan([
        'permohonan_id' => $permohonan->id,
        'nominal_realisasi' => 1_750_000,
        'tanggal_realisasi' => now()->toDateString(),
        'penerima_bantuan_tipe' => 'penerima_manfaat',
        'catatan' => 'Biaya pembelian obat di apotek lebih murah dari rincian awal.',
    ]);

    expect($selesai->status_kode)->toBe('dicairkan')
        ->and($selesai->status_publik)->toBe('dicairkan')
        ->and($selesai->nominal_realisasi)->toBe(1_750_000)
        ->and($selesai->sisa_dana_nominal)->toBe(250_000)
        ->and($selesai->sisa_dana_status)->toBe('menunggu_pengembalian')
        ->and(Notifikasi::where('user_id', $ctx['keuangan']->id)->where('jenis', 'pengembalian_sisa_dana')->where('ref_id', $permohonan->id)->exists())->toBeTrue()
        ->and(Notifikasi::where('user_id', $ctx['kabagPkp']->id)->where('jenis', 'pengembalian_sisa_dana')->where('ref_id', $permohonan->id)->exists())->toBeTrue();

    // Muncul di Disposisi Saya Keuangan dan tab Pengembalian Sisa Dana pada Pengeluaran Kas
    $this->actingAs($ctx['keuangan'])
        ->get(route('distribusi.disposisi-saya'))
        ->assertOk()
        ->assertInertia(fn (Assert $p) => $p
            ->has('antrean', 1)
            ->where('antrean.0.jenis_antrean', 'pengembalian_sisa')
            ->where('antrean.0.nominal_antrean', 250_000));

    $this->actingAs($ctx['keuangan'])
        ->get(route('pkp.keuangan.pengeluaran.index', ['tab' => 'pengembalian']))
        ->assertOk()
        ->assertInertia(fn (Assert $p) => $p
            ->where('tab', 'pengembalian')
            ->has('antrean_pengembalian', 1)
            ->where('antrean_pengembalian.0.permohonan_id', $permohonan->id)
            ->where('antrean_pengembalian.0.sisa_dana_nominal', 250_000));

    $coaKasTunaiId = (int) Coa::where('kode', '1101.01')->value('id');
    $bkuService = app(BkuService::class);
    $saldoSebelum = $bkuService->hitungSaldoBukuKas($coaKasTunaiId, now()->toDateString());
    expect($saldoSebelum)->toBe(-2_000_000);

    // 1-step catat pengembalian sisa dana oleh Staff Keuangan via endpoint HTTP
    $this->actingAs($ctx['keuangan'])
        ->post(route('pkp.keuangan.pengeluaran.pengembalian-sisa.store'), [
            'permohonan_id' => $permohonan->id,
            'tanggal' => now()->toDateString(),
            'penyetor' => $ctx['staf']->name,
            'keterangan' => "Setoran kembali sisa dana bantuan {$permohonan->nomor}",
        ])
        ->assertRedirect(route('pkp.keuangan.pengeluaran.index', ['tab' => 'pengembalian']));

    $pengembalian = PengembalianSisaDana::where('permohonan_id', $permohonan->id)->firstOrFail();
    expect($pengembalian->nomor)->toStartWith('PGB/')
        ->and($pengembalian->status)->toBe(PengembalianSisaDana::STATUS_FINAL)
        ->and($pengembalian->jumlah)->toBe(250_000)
        ->and($permohonan->fresh()->sisa_dana_status)->toBe('selesai')
        ->and(Penerimaan::count())->toBe(0); // non-ZIS: tidak menyentuh tabel penerimaan

    // Masuk v_bku_kas_masuk dan menambah saldo buku kas tunai (untuk Cash Opname)
    $barisMasuk = DB::table('v_bku_kas_masuk')->where('sumber_tabel', 'pengembalian_sisa_dana')->first();
    expect($barisMasuk)->not->toBeNull()
        ->and($barisMasuk->jenis_masuk)->toBe('pengembalian_uang_muka')
        ->and((int) $barisMasuk->jumlah)->toBe(250_000)
        ->and($barisMasuk->nomor_transaksi)->toBe($pengembalian->nomor)
        ->and($bkuService->hitungSaldoBukuKas($coaKasTunaiId, now()->toDateString()))->toBe(-1_750_000);

    // Cetak Tanda Terima PDF berjalan
    $resPdf = $this->actingAs($ctx['keuangan'])
        ->get(route('pkp.keuangan.pengeluaran.pengembalian-sisa.tanda-terima', $pengembalian->id))
        ->assertOk();
    expect($resPdf->headers->get('content-type'))->toContain('application/pdf');

    // Hard delete dilarang; Staff Keuangan dilarang membatalkan pengembalian final (403)
    expect(fn () => $pengembalian->delete())->toThrow(LogicException::class);

    $this->actingAs($ctx['keuangan'])
        ->post(route('pkp.keuangan.pengeluaran.pengembalian-sisa.batalkan', $pengembalian->id), [
            'alasan_batal' => 'Mencoba membatalkan tanpa kewenangan penyetuju.',
        ])
        ->assertForbidden();

    // Kabag PKP membatalkan pengembalian final -> soft batal, keluar dari v_bku_kas_masuk, status permohonan kembali menunggu_pengembalian
    $this->actingAs($ctx['kabagPkp']);
    app(BatalkanPengembalianSisaDana::class)->jalankan([
        'id' => $pengembalian->id,
        'alasan_batal' => 'Nominal setoran belum diserahkan secara fisik ke brankas.',
    ]);

    expect($pengembalian->fresh()->status)->toBe(PengembalianSisaDana::STATUS_BATAL)
        ->and($permohonan->fresh()->sisa_dana_status)->toBe('menunggu_pengembalian')
        ->and(DB::table('v_bku_kas_masuk')->where('sumber_tabel', 'pengembalian_sisa_dana')->count())->toBe(0)
        ->and($bkuService->hitungSaldoBukuKas($coaKasTunaiId, now()->toDateString()))->toBe(-2_000_000);

    // Keuangan dapat mencatat ulang pengembalian sisa dana
    $this->actingAs($ctx['keuangan']);
    $pengembalianUlang = app(CatatPengembalianSisaDana::class)->jalankan([
        'permohonan_id' => $permohonan->id,
        'tanggal' => now()->toDateString(),
        'penyetor' => $ctx['staf']->name,
    ]);

    expect($pengembalianUlang->status)->toBe(PengembalianSisaDana::STATUS_FINAL)
        ->and($permohonan->fresh()->sisa_dana_status)->toBe('selesai')
        ->and($bkuService->hitungSaldoBukuKas($coaKasTunaiId, now()->toDateString()))->toBe(-1_750_000);
});

it('Skenario gabungan: Adendum ACC lalu realisasi aktual lebih kecil dari total tetap akurat menghitung sisa dan saldo Cash Opname', function (): void {
    $ctx = siapkanPermohonanTahap7Selisih();
    $permohonan = $ctx['permohonan'];

    $this->actingAs($ctx['pelayanan']);
    $adendum = app(AjukanTambahanDana::class)->jalankan([
        'permohonan_id' => $permohonan->id,
        'nominal_usulan' => 500_000,
        'alasan' => 'Cadangan biaya perawatan lanjutan di rumah sakit.',
    ]);

    $this->actingAs($ctx['ketua']);
    app(ProsesTambahanDanaKetua::class)->jalankan([
        'tambahan_dana_id' => $adendum->id,
        'keputusan' => 'setujui',
        'nominal_disetujui' => 500_000,
    ]);

    $this->actingAs($ctx['keuangan']);
    app(SimpanPengeluaranKas::class)->jalankan([
        'tanggal' => now()->toDateString(),
        'jenis' => PengeluaranKas::JENIS_PENYALURAN_BANTUAN,
        'permohonan_id' => $permohonan->id,
        'permohonan_tambahan_dana_id' => $adendum->id,
        'penerima' => $ctx['staf']->name,
        'uraian' => "Penyerahan tambahan cadangan {$permohonan->nomor}",
        'langsung_final' => true,
    ]);

    // Total diserahkan = 2.000.000 + 500.000 = 2.500.000, realisasi aktual = 2.300.000 -> sisa 200.000
    $this->actingAs($ctx['pelayanan']);
    $dicairkan = app(ProsesLangkahPermohonan::class)->jalankan([
        'permohonan_id' => $permohonan->id,
        'nominal_realisasi' => 2_300_000,
        'tanggal_realisasi' => now()->toDateString(),
        'penerima_bantuan_tipe' => 'penerima_manfaat',
        'catatan' => 'Pasien diperbolehkan pulang lebih cepat sehingga ada sisa Rp 200.000.',
    ]);

    expect($dicairkan->sisa_dana_nominal)->toBe(200_000)
        ->and($dicairkan->sisa_dana_status)->toBe('menunggu_pengembalian');

    $this->actingAs($ctx['keuangan']);
    app(CatatPengembalianSisaDana::class)->jalankan([
        'permohonan_id' => $permohonan->id,
        'tanggal' => now()->toDateString(),
        'penyetor' => $ctx['staf']->name,
    ]);

    $coaKasTunaiId = (int) Coa::where('kode', '1101.01')->value('id');
    expect(app(BkuService::class)->hitungSaldoBukuKas($coaKasTunaiId, now()->toDateString()))->toBe(-2_300_000);
});
