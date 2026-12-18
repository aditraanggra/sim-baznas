<?php

use App\Actions\Distribusi\AturPengaturanSaldoDana;
use App\Actions\Distribusi\BuatPermohonan;
use App\Actions\Distribusi\CatatPenyesuaianSaldoDana;
use App\Actions\Distribusi\ProsesLangkahPermohonan;
use App\Actions\Keuangan\SimpanPengeluaranKas;
use App\Actions\Master\SimpanMasterGenerik;
use App\Actions\Pengumpulan\FinalkanPenerimaan;
use App\Actions\Pengumpulan\SimpanDraftPenerimaan;
use App\Actions\Pengumpulan\SimpanMuzakki;
use App\Models\Asnaf;
use App\Models\AuditLog;
use App\Models\Desa;
use App\Models\Kegiatan;
use App\Models\MetodeBayar;
use App\Models\Mustahik;
use App\Models\PengeluaranKas;
use App\Models\Permohonan;
use App\Models\Program;
use App\Models\SumberDana;
use App\Models\User;
use App\Services\SaldoDanaService;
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
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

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

it('Saldo Dana 6 sumber tersinkronisasi dari penerimaan tanpa KRB/KA/KFT dan melacak saldo tersedia, dicairkan, serta sisa saldo', function () {
    Storage::fake('private');
    $pengumpul = User::factory()->create()->assignRole(['pelayanan_muzakki', 'amil']);
    $pelayanan = User::factory()->create()->assignRole(['pelayanan_mustahik', 'amil']);
    $kabag = User::factory()->create()->assignRole(['kabag_pendis_pendag', 'amil']);
    $waka1 = User::factory()->create()->assignRole(['waka_1', 'amil']);
    $ketua = User::factory()->create()->assignRole(['ketua', 'amil']);
    $staf = User::factory()->create()->assignRole(['staf_pendistribusian', 'amil']);

    $tunai = MetodeBayar::where('kode', 'TUNAI')->firstOrFail();
    $zm = SumberDana::where('kode', 'ZM')->firstOrFail();
    $iftt = SumberDana::where('kode', 'IFTT')->firstOrFail();
    $fakir = Asnaf::where('kode', 'ilike', 'fakir')->firstOrFail();
    $program = Program::where('sub_bidang', 'pendistribusian')->firstOrFail();

    // Penerimaan final: ZM Rp 10.000.000 (amil 12,5% -> siap salur Rp 8.750.000), IFTT Rp 5.000.000 (amil 20% -> siap salur Rp 4.000.000).
    $this->actingAs($pengumpul);
    $muzakki = app(SimpanMuzakki::class)->jalankan(['jenis' => 'perorangan', 'nama' => 'H. Abdullah']);
    $penerimaan = app(SimpanDraftPenerimaan::class)->jalankan([
        'tanggal' => now()->toDateString(),
        'muzakki_id' => $muzakki->id,
        'metode_bayar_id' => $tunai->id,
        'items' => [
            ['sumber_dana_id' => $zm->id, 'jumlah' => 10_000_000],
            ['sumber_dana_id' => $iftt->id, 'jumlah' => 5_000_000],
        ],
    ]);
    app(FinalkanPenerimaan::class)->jalankan(['id' => $penerimaan->id]);

    $saldoService = app(SaldoDanaService::class);
    $daftarSaldo = $saldoService->semuaSaldoSumberDana();
    $kodeSumber = $daftarSaldo->pluck('sumber_kode')->all();

    expect($daftarSaldo)->toHaveCount(6)
        ->and($kodeSumber)->not->toContain('KRB')
        ->and($kodeSumber)->not->toContain('KA')
        ->and($kodeSumber)->not->toContain('KFT');

    $saldoZm = $daftarSaldo->firstWhere('sumber_dana_id', $zm->id);
    $saldoIftt = $daftarSaldo->firstWhere('sumber_dana_id', $iftt->id);

    expect($saldoZm['dana_siap_salur'])->toBe(8_750_000)
        ->and($saldoZm['total_keluar'])->toBe(0)
        ->and($saldoZm['sisa_saldo'])->toBe(8_750_000)
        ->and($saldoIftt['dana_siap_salur'])->toBe(4_000_000)
        ->and($saldoIftt['sisa_saldo'])->toBe(4_000_000);

    // Peran non-Kabag ditolak mengatur atau menyesuaikan saldo.
    $this->actingAs($pelayanan);
    expect(fn () => app(AturPengaturanSaldoDana::class)->jalankan([
        'sumber_dana_id' => $zm->id,
        'persen_amil_bp' => 1000,
        'saldo_awal' => 0,
    ]))->toThrow(AuthorizationException::class);

    // Kabag menambah saldo awal Rp 1.000.000 + penyesuaian +Rp 250.000 -> total ZM tersedia Rp 10.000.000.
    $this->actingAs($kabag);
    app(AturPengaturanSaldoDana::class)->jalankan([
        'sumber_dana_id' => $zm->id,
        'persen_amil_bp' => 1250,
        'saldo_awal' => 1_000_000,
        'catatan' => 'Saldo awal tahun lalu',
    ]);
    app(CatatPenyesuaianSaldoDana::class)->jalankan([
        'sumber_dana_id' => $zm->id,
        'tanggal' => now()->toDateString(),
        'jenis' => 'tambah_alokasi',
        'nominal' => 250_000,
        'keterangan' => 'Penambahan alokasi dana zakat mal.',
    ]);

    expect($saldoService->semuaSaldoSumberDana()->firstWhere('sumber_dana_id', $zm->id)['sisa_saldo'])->toBe(10_000_000)
        ->and(AuditLog::where('aksi', 'atur_saldo_dana')->exists())->toBeTrue()
        ->and(AuditLog::where('aksi', 'penyesuaian_saldo_dana')->exists())->toBeTrue();

    // Ajukan permohonan dengan sumber dana belum dipilih saat awal, Kabag tentukan ZM lalu teruskan ke tahap Asesmen.
    $this->actingAs($pelayanan);
    $permohonan = app(BuatPermohonan::class)->jalankan([
        'no_agenda' => 'AGD-TEST-2026-001',
        'jenis_pemohon' => 'lembaga',
        'pemohon_nama' => 'DKM Nurul Huda',
        'pemohon_telepon' => '081299990001',
        'penerima_manfaat' => [
            ['nama' => 'Jamaah DKM Nurul Huda', 'alamat' => 'Cianjur Kota'],
            ['nama' => 'Jamaah DKM Nurul Huda 2', 'alamat' => 'Cianjur Kota'],
            ['nama' => 'Jamaah DKM Nurul Huda 3', 'alamat' => 'Cianjur Kota'],
            ['nama' => 'Jamaah DKM Nurul Huda 4', 'alamat' => 'Cianjur Kota'],
            ['nama' => 'Jamaah DKM Nurul Huda 5', 'alamat' => 'Cianjur Kota'],
        ],
        'jumlah_pm' => 5,
        'program_id' => $program->id,
        'perihal' => 'Bantuan operasional santri yatim',
    ]);
    expect($permohonan->nomor)->toBe('AGD-TEST-2026-001')
        ->and($permohonan->nominal_diajukan)->toBeNull();

    $this->actingAs($kabag);
    $setelahKabag = app(ProsesLangkahPermohonan::class)->jalankan([
        'permohonan_id' => $permohonan->id,
        'sumber_dana_id' => $zm->id,
        'asnaf_id' => $fakir->id,
        'waka_tujuan_peran' => 'waka_1',
        'petugas_lapangan_id' => $staf->id,
    ]);
    expect($setelahKabag->status_kode)->toBe('asesmen')
        ->and($setelahKabag->langkah_sekarang)->toBe(3);

    // Tahap Asesmen oleh Staf Pendis/Pendag sebelum masuk ke Wakil Ketua I.
    $this->actingAs($staf);
    $setelahAsesmen = app(ProsesLangkahPermohonan::class)->jalankan([
        'permohonan_id' => $permohonan->id,
        'catatan_asesmen' => 'Hasil survei lapangan menyatakan lembaga layak menerima bantuan.',
        'nominal_usulan' => 2_000_000,
        'berkas_asesmen' => [UploadedFile::fake()->create('asesmen-dkm.pdf', 120, 'application/pdf')],
    ]);
    expect($setelahAsesmen->status_kode)->toBe('disposisi_waka')
        ->and($setelahAsesmen->langkah_sekarang)->toBe(4)
        ->and($setelahAsesmen->berkasAsesmen)->toHaveCount(1);

    // Waka I mengusulkan besaran, lalu Ketua ACC -> sisa saldo tetap Rp 10.000.000 (belum dicairkan).
    $this->actingAs($waka1);
    app(ProsesLangkahPermohonan::class)->jalankan(['permohonan_id' => $permohonan->id, 'nominal_usulan' => 2_000_000]);

    $this->actingAs($ketua);
    app(ProsesLangkahPermohonan::class)->jalankan(['permohonan_id' => $permohonan->id, 'nominal_disetujui' => 2_000_000]);

    $setelahAcc = $saldoService->semuaSaldoSumberDana()->firstWhere('sumber_dana_id', $zm->id);
    expect($setelahAcc)->not->toHaveKey('total_komitmen')
        ->and($setelahAcc['total_keluar'])->toBe(0)
        ->and($setelahAcc['sisa_saldo'])->toBe(10_000_000);

    // Bagian Keuangan menyerahkan dana melalui Pengeluaran Kas -> otomatis Dana Tersedia, lalu Pelayanan mencairkan Rp 1.900.000 kepada Orang Lain (Kuasa).
    $keuangan = User::factory()->create()->assignRole(['keuangan', 'amil']);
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
    $dicairkan = app(ProsesLangkahPermohonan::class)->jalankan([
        'permohonan_id' => $permohonan->id,
        'nominal_realisasi' => 1_900_000,
        'tanggal_realisasi' => now()->toDateString(),
        'penerima_bantuan_tipe' => 'orang_lain',
        'penerima_bantuan_nama' => 'Ustadz Ridwan',
        'penerima_bantuan_hubungan' => 'Sekretaris DKM (Kuasa)',
        'catatan' => 'Penyesuaian kebutuhan aktual santri yatim di lapangan.',
    ]);

    expect($dicairkan->nominal_realisasi)->toBe(1_900_000)
        ->and($dicairkan->penerima_bantuan_nama)->toBe('Ustadz Ridwan');

    $setelahCair = $saldoService->semuaSaldoSumberDana()->firstWhere('sumber_dana_id', $zm->id);
    expect($setelahCair['total_keluar'])->toBe(1_900_000)
        ->and($setelahCair['sisa_saldo'])->toBe(8_100_000);

    // Soft warning jika melebihi saldo (tanpa memblokir).
    $cekKurang = $saldoService->periksaKecukupanSumberDana($zm->id, 99_000_000);
    expect($cekKurang['cukup'])->toBeFalse()
        ->and($cekKurang['peringatan'])->toContain('kurang dari kebutuhan');

    // Dashboard membaca total nominal_realisasi dan jumlah_pm tahun berjalan.
    $this->actingAs($kabag)
        ->get(route('distribusi.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('tahun_aktif', (int) now()->format('Y'))
            ->where('ringkasan.total_dicairkan_tahun', 1_900_000)
            ->where('ringkasan.jumlah_pm_tahun', 5));

    // Halaman Saldo Dana menampilkan tepat 6 sumber dana.
    $this->get(route('distribusi.saldo-dana.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('distribusi/saldo-dana')
            ->has('saldo_sumber_dana', 6)
            ->where('bisa_kelola_saldo', true));
});

it('Multi Penerima Manfaat via upload Excel, unduh template, sinkronisasi master berdasar NIK, dan pengecekan riwayat bantuan', function () {
    Storage::fake('private');
    $pelayanan = User::factory()->create()->assignRole(['pelayanan_mustahik', 'amil']);
    $this->actingAs($pelayanan);

    // 1. Unduh template Excel resmi.
    $this->get(route('distribusi.permohonan.template-penerima'))->assertOk();

    $desa = Desa::with('kecamatan')->firstOrFail();
    $program = Program::where('sub_bidang', 'pendistribusian')->firstOrFail();
    $iftt = SumberDana::where('kode', 'IFTT')->firstOrFail();

    // Buat permohonan awal untuk NIK 3203011122334455 agar tercatat di riwayat bantuan.
    app(BuatPermohonan::class)->jalankan([
        'jenis_pemohon' => 'perorangan',
        'pemohon_nama' => 'Siti Rohmah',
        'penerima_manfaat' => [[
            'nama' => 'Siti Rohmah',
            'nik' => '3203011122334455',
            'alamat' => 'Kp. Baru',
            'desa_id' => $desa->id,
            'kecamatan_id' => $desa->kecamatan_id,
        ]],
        'program_id' => $program->id,
        'sumber_dana_id' => $iftt->id,
        'perihal' => 'Bantuan Sembako Tahap 1',
        'nominal_diajukan' => 500_000,
    ]);

    // 2. Uji endpoint riwayat penerima berdasarkan NIK.
    $this->getJson(route('distribusi.permohonan.riwayat-penerima', ['nik' => '3203011122334455']))
        ->assertOk()
        ->assertJsonPath('ditemukan', true)
        ->assertJsonPath('jumlah_riwayat', 1);

    // 3. Buat file Excel berisi 2 penerima manfaat (1 sudah punya riwayat, 1 baru) lalu uji endpoint pratinjau Excel.
    $spreadsheet = new Spreadsheet;
    $sheet = $spreadsheet->getActiveSheet();
    $sheet->fromArray([
        ['Nama', 'NIK', 'Alamat', 'Desa', 'Kecamatan'],
        ['Siti Rohmah', '3203011122334455', 'Kp. Baru RT 01', $desa->nama, $desa->kecamatan->nama],
        ['Asep Saepudin', '3203019988776655', 'Kp. Mekar RT 02', $desa->nama, $desa->kecamatan->nama],
    ]);

    $tmpPath = storage_path('app/test-pm-upload.xlsx');
    (new Xlsx($spreadsheet))->save($tmpPath);
    $uploaded = new UploadedFile($tmpPath, 'penerima.xlsx', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', null, true);

    $resExcel = $this->post(route('distribusi.permohonan.pratinjau-excel'), ['file' => $uploaded])
        ->assertOk()
        ->json();

    @unlink($tmpPath);

    expect($resExcel['ringkasan']['total_baris'])->toBe(2)
        ->and($resExcel['ringkasan']['valid'])->toBe(2)
        ->and($resExcel['ringkasan']['pernah_dibantu'])->toBe(1)
        ->and($resExcel['baris'][0]['jumlah_riwayat'])->toBe(1)
        ->and($resExcel['baris'][1]['jumlah_riwayat'])->toBe(0);

    // 4. Simpan permohonan baru dengan 2 penerima manfaat sekaligus -> Siti Rohmah dipakai ulang dari master, Asep dibuatkan profil baru.
    $jumlahSebelum = Mustahik::count();
    $permohonanMassal = app(BuatPermohonan::class)->jalankan([
        'jenis_pemohon' => 'lembaga',
        'pemohon_nama' => 'Posko Peduli Warga',
        'penerima_manfaat' => collect($resExcel['baris'])->map(fn ($b) => [
            'mustahik_id' => $b['mustahik_id'],
            'nama' => $b['nama'],
            'nik' => $b['nik'],
            'alamat' => $b['alamat'],
            'desa_id' => $b['desa_id'],
            'kecamatan_id' => $b['kecamatan_id'],
        ])->all(),
        'program_id' => $program->id,
        'perihal' => 'Penyaluran Paket Beras Kolektif',
        'berkas' => [UploadedFile::fake()->create('proposal-kolektif.pdf', 100, 'application/pdf')],
    ]);

    expect($permohonanMassal->jumlah_pm)->toBe(2)
        ->and($permohonanMassal->penerimaManfaat()->count())->toBe(2)
        ->and($permohonanMassal->berkas()->count())->toBe(1)
        ->and(Mustahik::count())->toBe($jumlahSebelum + 1);
});

it('Master Data Kegiatan dapat dikelola di bawah Program dan divalidasi keterkaitannya saat buat permohonan', function () {
    $admin = User::factory()->create()->assignRole('admin');
    $this->actingAs($admin);

    $program = Program::where('kode', 'PDS-KEMANUSIAAN')->firstOrFail();
    $programLain = Program::where('kode', 'PDS-PENDIDIKAN')->firstOrFail();

    $kegiatanBaru = app(SimpanMasterGenerik::class)->jalankan([
        'jenis' => 'kegiatan',
        'program_id' => $program->id,
        'kode' => 'PDS-KEM-UJI',
        'nama' => 'Bantuan Paket Pangan Lansia',
    ]);

    expect($kegiatanBaru)->toBeInstanceOf(Kegiatan::class)
        ->and((int) $kegiatanBaru->program_id)->toBe($program->id);

    $mustahik = Mustahik::create([
        'kode' => 'MST-UJI-KEG',
        'jenis' => 'perorangan',
        'nama' => 'Warga Uji Kegiatan',
        'aktif' => true,
    ]);

    // Kegiatan milik PDS-KEMANUSIAAN ditolak bila program yang dipilih adalah PDS-PENDIDIKAN.
    expect(fn () => app(BuatPermohonan::class)->jalankan([
        'mustahik_id' => $mustahik->id,
        'program_id' => $programLain->id,
        'kegiatan_id' => $kegiatanBaru->id,
        'perihal' => 'Uji kecocokan program dan kegiatan',
    ]))->toThrow(ValidationException::class);

    // Rute form input penyaluran manual sudah dihapus.
    $this->get('/distribusi/penyaluran/buat')->assertNotFound();
    $this->get('/distribusi/penyaluran')->assertRedirect(route('distribusi.permohonan.index', ['status' => 'dicairkan']));
});

it('Pemohon otomatis terisi dari penerima manfaat utama, format nomor pakai tahun Hijriah, serta dashboard menampilkan rekap wilayah dan filter tahun', function () {
    $admin = User::factory()->create()->assignRole('admin');
    $this->actingAs($admin);

    $desa = Desa::with('kecamatan')->firstOrFail();
    $program = Program::where('sub_bidang', 'pendistribusian')->firstOrFail();
    $iftt = SumberDana::where('kode', 'IFTT')->firstOrFail();

    // Permohonan 2026: pemohon sama dengan penerima manfaat, tanpa mengisi field pemohon dan tanpa no_agenda manual.
    $permohonan2026 = app(BuatPermohonan::class)->jalankan([
        'tanggal' => '2026-11-22',
        'jenis_pemohon' => 'perorangan',
        'pemohon_sama_mustahik' => true,
        'penerima_manfaat' => [[
            'nama' => 'Ibu Aminah',
            'nik' => '3203014455667788',
            'telepon' => '081277776666',
            'alamat' => 'Kp. Cipanas RT 03',
            'desa_id' => $desa->id,
            'kecamatan_id' => $desa->kecamatan_id,
        ]],
        'program_id' => $program->id,
        'perihal' => 'Bantuan pangan warga rentan',
    ]);

    expect($permohonan2026->nomor)->toBe('0001')
        ->and($permohonan2026->pemohon_sama_mustahik)->toBeTrue()
        ->and($permohonan2026->pemohon_nama)->toBe('Ibu Aminah')
        ->and($permohonan2026->pemohon_telepon)->toBe('081277776666');

    $cairkan = function (Permohonan $p, int $nominal, string $tanggalCair) use ($iftt): void {
        $proses = fn (array $data) => app(ProsesLangkahPermohonan::class)->jalankan(['permohonan_id' => $p->id, ...$data]);
        $proses(['sumber_dana_id' => $iftt->id]);
        $proses(['catatan_asesmen' => 'Layak dibantu sesuai hasil verifikasi.', 'nominal_usulan' => $nominal]);
        $proses(['nominal_usulan' => $nominal]);
        $proses(['nominal_disetujui' => $nominal]);
        app(SimpanPengeluaranKas::class)->jalankan([
            'tanggal' => $tanggalCair,
            'jenis' => PengeluaranKas::JENIS_PENYALURAN_BANTUAN,
            'permohonan_id' => $p->id,
            'penerima' => 'Bidang Pendistribusian',
            'uraian' => "Penyerahan dana {$p->nomor}",
            'langsung_final' => true,
        ]);
        $proses([
            'nominal_realisasi' => $nominal,
            'tanggal_realisasi' => $tanggalCair,
            'penerima_bantuan_tipe' => 'penerima_manfaat',
        ]);
    };

    $cairkan($permohonan2026, 1_200_000, '2026-11-22');

    // Permohonan 2025 untuk menguji filter tahun kinerja sebelumnya pada dashboard.
    $permohonan2025 = app(BuatPermohonan::class)->jalankan([
        'tanggal' => '2025-05-10',
        'jenis_pemohon' => 'perorangan',
        'pemohon_sama_mustahik' => true,
        'penerima_manfaat' => [[
            'nama' => 'Bapak Ujang',
            'nik' => '3203015566778899',
            'alamat' => 'Kp. Warungkondang',
            'desa_id' => $desa->id,
            'kecamatan_id' => $desa->kecamatan_id,
        ]],
        'jumlah_pm' => 2,
        'program_id' => $program->id,
        'perihal' => 'Bantuan usaha tahun sebelumnya',
    ]);
    $cairkan($permohonan2025, 800_000, '2025-05-15');

    $this->get(route('distribusi.index', ['tahun' => 2026]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('tahun_aktif', 2026)
            ->where('ringkasan.total_dicairkan_tahun', 1_200_000)
            ->where('ringkasan.jumlah_penyaluran_tahun', 1)
            ->where('ringkasan.jumlah_pm_tahun', 1)
            ->where('rekap_kecamatan.0.nama', $desa->kecamatan->nama)
            ->where('rekap_kecamatan.0.jumlah_penyaluran', 1)
            ->where('rekap_kecamatan.0.total_nominal', 1_200_000)
            ->where('rekap_desa.0.nama_desa', $desa->nama)
            ->where('rekap_desa.0.total_nominal', 1_200_000));

    $this->get(route('distribusi.index', ['tahun' => 2025]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('tahun_aktif', 2025)
            ->where('ringkasan.total_dicairkan_tahun', 800_000)
            ->where('ringkasan.jumlah_penyaluran_tahun', 1)
            ->where('ringkasan.jumlah_pm_tahun', 1));
});
