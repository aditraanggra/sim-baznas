<?php

use App\Actions\Distribusi\BuatPermohonan;
use App\Actions\Distribusi\ProsesLangkahPermohonan;
use App\Actions\Keuangan\SimpanPengeluaranKas;
use App\Models\Asnaf;
use App\Models\MetodeBayar;
use App\Models\PengeluaranKas;
use App\Models\Penyaluran;
use App\Models\Permohonan;
use App\Models\PermohonanDokumen;
use App\Models\PermohonanStatusLog;
use App\Models\Program;
use App\Models\SumberDana;
use App\Models\User;
use Database\Seeders\BidangSeeder;
use Database\Seeders\CoaPsak109Seeder;
use Database\Seeders\MasterDanaSeeder;
use Database\Seeders\MasterOperasionalSeeder;
use Database\Seeders\PeranSeeder;
use Database\Seeders\WilayahSeeder;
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

it('menyembunyikan data saldo dana di form permohonan dan detail dari peran non-pimpinan/non-kabag termasuk tim asesmen', function () {
    $pelayanan = User::factory()->create()->assignRole(['pelayanan_mustahik', 'amil']);
    $staf = User::factory()->create()->assignRole(['staf_pendistribusian', 'amil']);
    $kabag = User::factory()->create()->assignRole(['kabag_pendis_pendag', 'amil']);

    $program = Program::where('sub_bidang', 'pendistribusian')->firstOrFail();
    $zm = SumberDana::where('kode', 'ZM')->firstOrFail();
    $fakir = Asnaf::where('kode', 'ilike', 'fakir')->firstOrFail();

    $this->actingAs($pelayanan);
    $permohonan = app(BuatPermohonan::class)->jalankan([
        'no_agenda' => 'AGD-SALDO-001',
        'tanggal' => now()->toDateString(),
        'jenis_pemohon' => 'perorangan',
        'pemohon_sama_mustahik' => true,
        'penerima_manfaat' => [['nama' => 'Ibu Siti Aminah', 'alamat' => 'Cianjur']],
        'jumlah_pm' => 1,
        'program_id' => $program->id,
        'perihal' => 'Bantuan biaya hidup',
    ]);

    $this->actingAs($pelayanan)
        ->get(route('distribusi.permohonan.create'))
        ->assertOk()
        ->assertInertia(fn (Assert $p) => $p
            ->where('bisa_lihat_saldo_dana', false)
            ->where('sumber_dana_list.0.saldo_tersedia', null)
            ->where('sumber_dana_list.0.sisa_saldo', null));

    $this->actingAs($pelayanan)
        ->get(route('distribusi.permohonan.show', $permohonan))
        ->assertOk()
        ->assertInertia(fn (Assert $p) => $p
            ->where('bisa_lihat_saldo_dana', false)
            ->where('sumber_dana_list.0.saldo_tersedia', null)
            ->where('sumber_dana_list.0.sisa_saldo', null));

    $this->actingAs($kabag);
    app(ProsesLangkahPermohonan::class)->jalankan([
        'permohonan_id' => $permohonan->id,
        'sumber_dana_id' => $zm->id,
        'asnaf_id' => $fakir->id,
        'waka_tujuan_peran' => 'waka_2',
        'petugas_lapangan_id' => $staf->id,
    ]);

    $this->actingAs($staf)
        ->get(route('distribusi.permohonan.show', $permohonan))
        ->assertOk()
        ->assertInertia(fn (Assert $p) => $p
            ->where('bisa_lihat_saldo_dana', false)
            ->where('sumber_dana_list.0.saldo_tersedia', null)
            ->where('sumber_dana_list.0.sisa_saldo', null));

    $this->actingAs($kabag)
        ->get(route('distribusi.permohonan.show', $permohonan))
        ->assertOk()
        ->assertInertia(fn (Assert $p) => $p
            ->where('bisa_lihat_saldo_dana', true)
            ->where('sumber_dana_list.0.saldo_tersedia', fn ($v) => is_int($v))
            ->where('sumber_dana_list.0.sisa_saldo', fn ($v) => is_int($v)));
});

it('tahap asesmen tidak menuliskan peringatan saldo atau angka saldo ke linimasa status log', function () {
    $pelayanan = User::factory()->create()->assignRole(['pelayanan_mustahik', 'amil']);
    $kabag = User::factory()->create()->assignRole(['kabag_pendis_pendag', 'amil']);
    $staf = User::factory()->create()->assignRole(['staf_pendistribusian', 'amil']);

    $program = Program::where('sub_bidang', 'pendistribusian')->firstOrFail();
    $zm = SumberDana::where('kode', 'ZM')->firstOrFail();
    $fakir = Asnaf::where('kode', 'ilike', 'fakir')->firstOrFail();

    $this->actingAs($pelayanan);
    $permohonan = app(BuatPermohonan::class)->jalankan([
        'no_agenda' => 'AGD-SALDO-002',
        'tanggal' => now()->toDateString(),
        'jenis_pemohon' => 'perorangan',
        'pemohon_sama_mustahik' => true,
        'penerima_manfaat' => [['nama' => 'Pak Hendra', 'alamat' => 'Cilaku']],
        'jumlah_pm' => 1,
        'program_id' => $program->id,
        'perihal' => 'Bantuan modal usaha',
    ]);

    $this->actingAs($kabag);
    app(ProsesLangkahPermohonan::class)->jalankan([
        'permohonan_id' => $permohonan->id,
        'sumber_dana_id' => $zm->id,
        'asnaf_id' => $fakir->id,
        'waka_tujuan_peran' => 'waka_2',
        'petugas_lapangan_id' => $staf->id,
    ]);

    // Saldo ZM kosong (0), nominal usulan jauh melampaui saldo -> tidak boleh menulis peringatan saldo.
    $this->actingAs($staf);
    $sesudahAsesmen = app(ProsesLangkahPermohonan::class)->jalankan([
        'permohonan_id' => $permohonan->id,
        'catatan_asesmen' => 'Layak dibantu sesuai hasil survei rumah.',
        'nominal_usulan' => 5_000_000,
    ]);

    $log = PermohonanStatusLog::where('permohonan_id', $sesudahAsesmen->id)
        ->where('status_kode', 'disposisi_waka')
        ->latest('id')
        ->firstOrFail();

    expect($log->keterangan_internal)->toBe('Layak dibantu sesuai hasil survei rumah.')
        ->and($log->keterangan_internal)->not->toContain('Peringatan Saldo');
});

it('dropdown pencairan hanya memuat tunai dan transfer bank serta menolak qris atau jemput zakat di server', function () {
    $pelayanan = User::factory()->create()->assignRole(['pelayanan_mustahik', 'amil']);
    $kabag = User::factory()->create()->assignRole(['kabag_pendis_pendag', 'amil']);
    $staf = User::factory()->create()->assignRole(['staf_pendistribusian', 'amil']);
    $waka2 = User::factory()->create()->assignRole(['waka_2', 'amil']);
    $ketua = User::factory()->create()->assignRole(['ketua', 'amil']);
    $keuangan = User::factory()->create()->assignRole(['keuangan', 'amil']);

    $program = Program::where('sub_bidang', 'pendistribusian')->firstOrFail();
    $zm = SumberDana::where('kode', 'ZM')->firstOrFail();
    $fakir = Asnaf::where('kode', 'ilike', 'fakir')->firstOrFail();
    $qris = MetodeBayar::where('kode', 'QRIS')->firstOrFail();
    $jemput = MetodeBayar::where('kode', 'JEMPUT')->firstOrFail();

    $this->actingAs($pelayanan);
    $permohonan = app(BuatPermohonan::class)->jalankan([
        'no_agenda' => 'AGD-MTD-001',
        'tanggal' => now()->toDateString(),
        'jenis_pemohon' => 'perorangan',
        'pemohon_sama_mustahik' => true,
        'penerima_manfaat' => [['nama' => 'Pak Yusuf', 'alamat' => 'Cianjur']],
        'jumlah_pm' => 1,
        'program_id' => $program->id,
        'perihal' => 'Bantuan kesehatan',
    ]);

    $this->actingAs($pelayanan)
        ->get(route('distribusi.permohonan.show', $permohonan))
        ->assertOk()
        ->assertInertia(fn (Assert $p) => $p
            ->where('metode_bayar_list', function ($items) {
                $daftar = collect($items)->pluck('kode')->all();

                return $daftar === ['TUNAI', 'TRANSFER'];
            }));

    $this->actingAs($kabag);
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
        'catatan_asesmen' => 'Layak dibantu.',
        'nominal_usulan' => 1_000_000,
    ]);
    $this->actingAs($waka2);
    app(ProsesLangkahPermohonan::class)->jalankan(['permohonan_id' => $permohonan->id, 'nominal_usulan' => 1_000_000]);
    $this->actingAs($ketua);
    app(ProsesLangkahPermohonan::class)->jalankan(['permohonan_id' => $permohonan->id, 'nominal_disetujui' => 1_000_000]);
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
    foreach ([$qris, $jemput] as $metodeDitolak) {
        try {
            app(ProsesLangkahPermohonan::class)->jalankan([
                'permohonan_id' => $permohonan->id,
                'nominal_realisasi' => 1_000_000,
                'tanggal_realisasi' => now()->toDateString(),
                'metode_bayar_id' => $metodeDitolak->id,
            ]);
            test()->fail("Metode {$metodeDitolak->kode} seharusnya ditolak saat pencairan.");
        } catch (ValidationException $e) {
            expect($e->errors())->toHaveKey('metode_bayar_id');
        }
    }
});

it('pencairan transfer bank wajib upload bukti transfer tanpa mewajibkan rekening pengirim sedangkan tunai tetap bisa tanpa bukti', function () {
    Storage::fake('private');

    $pelayanan = User::factory()->create()->assignRole(['pelayanan_mustahik', 'amil']);
    $kabag = User::factory()->create()->assignRole(['kabag_pendis_pendag', 'amil']);
    $staf = User::factory()->create()->assignRole(['staf_pendistribusian', 'amil']);
    $waka2 = User::factory()->create()->assignRole(['waka_2', 'amil']);
    $ketua = User::factory()->create()->assignRole(['ketua', 'amil']);
    $keuangan = User::factory()->create()->assignRole(['keuangan', 'amil']);

    $program = Program::where('sub_bidang', 'pendistribusian')->firstOrFail();
    $zm = SumberDana::where('kode', 'ZM')->firstOrFail();
    $fakir = Asnaf::where('kode', 'ilike', 'fakir')->firstOrFail();
    $transfer = MetodeBayar::where('kode', 'TRANSFER')->firstOrFail();
    $tunai = MetodeBayar::where('kode', 'TUNAI')->firstOrFail();

    $siapkanKeDanaTersedia = function (string $agenda, string $namaPm) use ($pelayanan, $kabag, $staf, $waka2, $ketua, $keuangan, $program, $zm, $fakir): Permohonan {
        $this->actingAs($pelayanan);
        $p = app(BuatPermohonan::class)->jalankan([
            'no_agenda' => $agenda,
            'tanggal' => now()->toDateString(),
            'jenis_pemohon' => 'perorangan',
            'pemohon_sama_mustahik' => true,
            'penerima_manfaat' => [['nama' => $namaPm, 'alamat' => 'Cianjur']],
            'jumlah_pm' => 1,
            'program_id' => $program->id,
            'perihal' => 'Bantuan pendidikan',
        ]);

        $this->actingAs($kabag);
        app(ProsesLangkahPermohonan::class)->jalankan([
            'permohonan_id' => $p->id,
            'sumber_dana_id' => $zm->id,
            'asnaf_id' => $fakir->id,
            'waka_tujuan_peran' => 'waka_2',
            'petugas_lapangan_id' => $staf->id,
        ]);
        $this->actingAs($staf);
        app(ProsesLangkahPermohonan::class)->jalankan([
            'permohonan_id' => $p->id,
            'catatan_asesmen' => 'Terverifikasi layak.',
            'nominal_usulan' => 1_500_000,
        ]);
        $this->actingAs($waka2);
        app(ProsesLangkahPermohonan::class)->jalankan(['permohonan_id' => $p->id, 'nominal_usulan' => 1_500_000]);
        $this->actingAs($ketua);
        app(ProsesLangkahPermohonan::class)->jalankan(['permohonan_id' => $p->id, 'nominal_disetujui' => 1_500_000]);
        $this->actingAs($keuangan);
        app(SimpanPengeluaranKas::class)->jalankan([
            'tanggal' => now()->toDateString(),
            'jenis' => PengeluaranKas::JENIS_PENYALURAN_BANTUAN,
            'permohonan_id' => $p->id,
            'penerima' => $staf->name,
            'uraian' => "Penyerahan dana {$p->nomor}",
            'langsung_final' => true,
        ]);

        return $p->fresh();
    };

    $permohonanTransfer = $siapkanKeDanaTersedia('AGD-TRF-001', 'Ibu Mariam');

    // Transfer tanpa bukti transfer wajib ditolak dengan error pada 'dokumentasi'.
    $this->actingAs($pelayanan);
    try {
        app(ProsesLangkahPermohonan::class)->jalankan([
            'permohonan_id' => $permohonanTransfer->id,
            'nominal_realisasi' => 1_500_000,
            'tanggal_realisasi' => now()->toDateString(),
            'metode_bayar_id' => $transfer->id,
        ]);
        test()->fail('Transfer bank tanpa bukti transfer seharusnya ditolak.');
    } catch (ValidationException $e) {
        expect($e->errors())->toHaveKey('dokumentasi');
    }

    // Transfer dengan bukti transfer TANPA rekening_id berhasil diproses.
    $selesaiTransfer = app(ProsesLangkahPermohonan::class)->jalankan([
        'permohonan_id' => $permohonanTransfer->id,
        'nominal_realisasi' => 1_500_000,
        'tanggal_realisasi' => now()->toDateString(),
        'metode_bayar_id' => $transfer->id,
        'dokumentasi' => [UploadedFile::fake()->create('bukti-transfer.pdf', 150, 'application/pdf')],
    ]);

    $penyaluranTransfer = Penyaluran::where('permohonan_id', $selesaiTransfer->id)->firstOrFail();
    $dokTransfer = PermohonanDokumen::where('permohonan_id', $selesaiTransfer->id)
        ->where('kategori', 'dokumentasi')
        ->get();

    expect($selesaiTransfer->status_kode)->toBe('dicairkan')
        ->and($penyaluranTransfer->metode_bayar_id)->toBe($transfer->id)
        ->and($penyaluranTransfer->rekening_id)->toBeNull()
        ->and($dokTransfer)->toHaveCount(1)
        ->and($dokTransfer->first()->keterangan)->toContain('Bukti transfer');

    // Tunai tanpa file dokumentasi & tanpa rekening tetap berhasil.
    $permohonanTunai = $siapkanKeDanaTersedia('AGD-TNI-001', 'Pak Dede');
    $this->actingAs($pelayanan);
    $selesaiTunai = app(ProsesLangkahPermohonan::class)->jalankan([
        'permohonan_id' => $permohonanTunai->id,
        'nominal_realisasi' => 1_500_000,
        'tanggal_realisasi' => now()->toDateString(),
        'metode_bayar_id' => $tunai->id,
    ]);

    $penyaluranTunai = Penyaluran::where('permohonan_id', $selesaiTunai->id)->firstOrFail();
    expect($selesaiTunai->status_kode)->toBe('dicairkan')
        ->and($penyaluranTunai->metode_bayar_id)->toBe($tunai->id)
        ->and($penyaluranTunai->rekening_id)->toBeNull();
});
