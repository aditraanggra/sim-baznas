<?php

use App\Models\AuditLog;
use App\Models\BkuCashOpname;
use App\Models\BkuDebit;
use App\Models\BkuKredit;
use App\Models\BkuMateraiKeluar;
use App\Models\BkuMateraiMasuk;
use App\Models\BkuPencairan;
use App\Models\User;
use Database\Seeders\BidangSeeder;
use Database\Seeders\BkuAmilSeeder;
use Database\Seeders\PeranSeeder;
use Illuminate\Http\UploadedFile;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->seed([
        PeranSeeder::class,
        BidangSeeder::class,
        BkuAmilSeeder::class,
    ]);
});

it('BKU-01: dasbor keuangan memuat KPI, transaksi gabungan terbaru, mode_akuntansi, dan menolak peran eksternal UPZ', function () {
    $keuangan = User::factory()->create()->assignRole(['keuangan', 'amil']);
    $ketua = User::factory()->create()->assignRole(['ketua', 'amil']);
    $upz = User::factory()->create()->assignRole(['upz']);

    BkuDebit::create([
        'tanggal' => '2026-11-10',
        'nama' => 'Penarikan Cek',
        'nama_bank' => 'BJB - 14 00 01 0006393',
        'uraian' => 'Penarikan operasional',
        'debit' => 10_000_000,
        'jenis_dana' => 'Dana Infaq',
        'created_by' => $keuangan->id,
    ]);

    BkuKredit::create([
        'tanggal' => '2026-11-11',
        'pemohon' => 'Siti',
        'penerima' => 'Toko ATK',
        'uraian' => 'Beli kertas HVS',
        'kredit' => 1_500_000,
        'akun_keuangan' => 'Beban ATK',
        'jenis_dana' => 'Amil',
        'program' => 'ADMINISTRASI UMUM',
        'bidang' => 'PKP',
        'created_by' => $keuangan->id,
    ]);

    $this->actingAs($keuangan)
        ->get(route('pkp.keuangan'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('pkp/keuangan/dasbor')
            ->where('ringkasan.total_debit', 10_000_000)
            ->where('ringkasan.total_kredit', 1_500_000)
            ->where('ringkasan.saldo_akhir', 8_500_000)
            ->where('ringkasan.mode_akuntansi', false)
            ->has('transaksi_terbaru', 2)
        );

    $this->actingAs($ketua)
        ->get(route('pkp.keuangan'))
        ->assertOk();

    $this->actingAs($upz)
        ->get(route('pkp.keuangan'))
        ->assertForbidden();
});

it('BKU-02: CRUD Debit, impor CSV, ekspor Excel, cetak laporan 7 kolom tanpa kolom Bank, audit log dan soft delete', function () {
    $keuangan = User::factory()->create()->assignRole(['keuangan', 'amil']);
    $perencanaan = User::factory()->create()->assignRole(['perencanaan', 'amil']);

    // Tambah Debit
    $this->actingAs($keuangan)
        ->post(route('pkp.keuangan.debit.store'), [
            'tanggal' => '2026-11-05',
            'nama' => 'Setoran Bank BJB',
            'nama_bank' => 'BJB - 14 00 01 0006393',
            'uraian' => 'Pemasukan dana zakat',
            'debit' => 5_000_000,
            'jenis_dana' => 'Dana Zakat',
            'keterangan' => 'Catatan awal',
        ])
        ->assertRedirect();

    $debit = BkuDebit::firstOrFail();
    expect((int) $debit->debit)->toBe(5_000_000)
        ->and($debit->created_by)->toBe($keuangan->id)
        ->and(AuditLog::where('entitas_tipe', BkuDebit::class)->where('entitas_id', $debit->id)->where('aksi', 'buat')->exists())->toBeTrue();

    // Ubah Debit
    $this->actingAs($keuangan)
        ->post(route('pkp.keuangan.debit.store'), [
            'id' => $debit->id,
            'tanggal' => '2026-11-06',
            'nama' => 'Setoran Bank BJB Revisi',
            'nama_bank' => 'BJB - 14 00 01 0006393',
            'uraian' => 'Pemasukan dana zakat revisi',
            'debit' => 5_500_000,
            'jenis_dana' => 'Dana Zakat',
        ])
        ->assertRedirect();

    expect((int) $debit->fresh()->debit)->toBe(5_500_000);

    // Impor CSV
    $csvContent = "Tanggal,Nama,Uraian,Debit,Jenis Dana,Keterangan\n2026-11-07,Donatur CSV,Infaq bulanan,250000,Dana Infaq,Via transfer\n";
    $csvFile = UploadedFile::fake()->createWithContent('debit.csv', $csvContent);

    $this->actingAs($keuangan)
        ->post(route('pkp.keuangan.debit.impor'), ['file' => $csvFile])
        ->assertRedirect();

    expect(BkuDebit::count())->toBe(2);

    // Cetak & Excel
    $cetak = $this->actingAs($perencanaan)->get(route('pkp.keuangan.debit.cetak'));
    $cetak->assertOk()
        ->assertSee('Laporan Transaksi Debit')
        ->assertSee('Setoran Bank BJB Revisi')
        ->assertDontSee('Nama Bank');

    $this->actingAs($perencanaan)
        ->get(route('pkp.keuangan.debit.excel'))
        ->assertOk();

    // Perencanaan (view-only) ditolak saat mencoba menulis/menghapus
    $this->actingAs($perencanaan)
        ->post(route('pkp.keuangan.debit.store'), ['tanggal' => '2026-11-08', 'nama' => 'X', 'uraian' => 'Y', 'debit' => 1000, 'jenis_dana' => 'Dana Infaq'])
        ->assertForbidden();

    // Soft delete massal
    $this->actingAs($keuangan)
        ->delete(route('pkp.keuangan.debit.hapus-massal'), ['ids' => [$debit->id]])
        ->assertRedirect();

    expect(BkuDebit::find($debit->id))->toBeNull()
        ->and(BkuDebit::withTrashed()->find($debit->id))->not->toBeNull();
});

it('BKU-03: CRUD Kredit mencakup Pindah Buku, Perjalanan Dinas auto-sum, kwitansi multi-halaman, dan cetak laporan', function () {
    $keuangan = User::factory()->create()->assignRole(['keuangan', 'amil']);

    // 1. Pindah Buku
    $this->actingAs($keuangan)
        ->post(route('pkp.keuangan.kredit.store'), [
            'tanggal' => '2026-11-10',
            'pemohon' => 'Bendahara',
            'penerima' => 'Rekening BSM',
            'uraian' => 'Pindah buku ke BSM',
            'kredit' => 3_000_000,
            'program' => 'PINDAH BUKU',
            'nama_bank' => 'BSM 1 - 7006720727',
        ])
        ->assertRedirect();

    $pindah = BkuKredit::firstOrFail();
    expect($pindah->program)->toBe('PINDAH BUKU')
        ->and($pindah->nama_bank)->toBe('BSM 1 - 7006720727')
        ->and($pindah->akun_keuangan)->toBe('');

    // 2. Perjalanan Dinas (nominal dihitung otomatis dari rincian_dinas)
    $this->actingAs($keuangan)
        ->post(route('pkp.keuangan.kredit.store'), [
            'tanggal' => '2026-11-12',
            'pemohon' => 'Andi',
            'penerima' => 'Tim Monev',
            'uraian' => 'Monitoring UPZ Kecamatan',
            'kredit' => 1, // akan ditimpa otomatis menjadi 650.000
            'akun_keuangan' => 'Beban Perjalanan Dinas dalam Kota',
            'jenis_dana' => 'Amil',
            'program' => 'PERJALANAN DINAS',
            'bidang' => 'PKP',
            'rincian_dinas' => [
                'items' => [
                    ['nama' => 'Budi', 'jenis' => 'Uang Saku', 'nominal' => 400_000],
                    ['nama' => 'Citra', 'jenis' => 'Akomodasi', 'nominal' => 250_000],
                ],
            ],
        ])
        ->assertRedirect();

    $dinas = BkuKredit::where('pemohon', 'Andi')->firstOrFail();
    expect((int) $dinas->kredit)->toBe(650_000)
        ->and($dinas->rincian_dinas['items'])->toHaveCount(2);

    // Detail page
    $this->actingAs($keuangan)
        ->get(route('pkp.keuangan.kredit.show', $dinas->id))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('pkp/keuangan/kredit/show')
            ->where('item.kredit', 650_000)
        );

    // Kwitansi multi-halaman (2 halaman untuk 2 peserta perjalanan dinas)
    $this->actingAs($keuangan)
        ->get(route('pkp.keuangan.kredit.kwitansi', ['ids' => $dinas->id]))
        ->assertOk()
        ->assertSee('KWITANSI')
        ->assertSee('Budi')
        ->assertSee('Citra')
        ->assertSee('400.000')
        ->assertSee('250.000');

    // Excel, template, dan cetak laporan
    $this->actingAs($keuangan)->get(route('pkp.keuangan.kredit.excel'))->assertOk();
    $this->actingAs($keuangan)->get(route('pkp.keuangan.kredit.template-impor'))->assertOk();
    $this->actingAs($keuangan)
        ->get(route('pkp.keuangan.kredit.cetak'))
        ->assertOk()
        ->assertSee('LAPORAN TRANSAKSI KREDIT')
        ->assertSee('TOTAL KREDIT');

    // Soft delete massal
    $this->actingAs($keuangan)
        ->delete(route('pkp.keuangan.kredit.hapus-massal'), ['ids' => [$pindah->id]])
        ->assertRedirect();

    expect(BkuKredit::withTrashed()->find($pindah->id)->trashed())->toBeTrue();
});

it('BKU-04: Cash Opname menghitung total fisik & selisih, hitung ulang saldo saat edit, dan cetak memuat baris 75000.0 tanpa logam 50', function () {
    $keuangan = User::factory()->create()->assignRole(['keuangan', 'amil']);

    BkuDebit::create([
        'tanggal' => '2026-11-01',
        'nama' => 'Kas Awal',
        'uraian' => 'Saldo kas',
        'debit' => 500_000,
        'jenis_dana' => 'Dana Infaq',
        'created_by' => $keuangan->id,
    ]);

    $this->actingAs($keuangan)
        ->post(route('pkp.keuangan.kas-opname.store'), [
            'tanggal' => '2026-11-15',
            'kertas_100000' => 4,
            'kertas_50000' => 2,
            'logam_500' => 4,
            'logam_50' => 2,
            'keterangan' => 'Opname rutin',
        ])
        ->assertRedirect();

    $opname = BkuCashOpname::firstOrFail();
    // 4*100k + 2*50k = 500.000; 4*500 + 2*50 = 2.100 => total 502.100, selisih +2.100
    expect((int) $opname->total_kertas)->toBe(500_000)
        ->and((int) $opname->total_logam)->toBe(2_100)
        ->and((int) $opname->total_tunai)->toBe(502_100)
        ->and((int) $opname->saldo_accounting)->toBe(500_000)
        ->and((int) $opname->selisih)->toBe(2_100);

    // Tambah transaksi debit baru lalu ubah opname -> saldo_accounting harus terhitung ulang
    BkuDebit::create([
        'tanggal' => '2026-11-15',
        'nama' => 'Kas Tambahan',
        'uraian' => 'Tambahan',
        'debit' => 100_000,
        'jenis_dana' => 'Dana Infaq',
        'created_by' => $keuangan->id,
    ]);

    $this->actingAs($keuangan)
        ->post(route('pkp.keuangan.kas-opname.store'), [
            'id' => $opname->id,
            'tanggal' => '2026-11-15',
            'kertas_100000' => 6,
            'keterangan' => 'Opname revisi',
        ])
        ->assertRedirect();

    $opname->refresh();
    expect((int) $opname->saldo_accounting)->toBe(600_000)
        ->and((int) $opname->total_tunai)->toBe(600_000)
        ->and((int) $opname->selisih)->toBe(0);

    // Halaman detail & cetak berita acara (cek quirk 75000.0 dan 3 TTD bku_settings)
    $this->actingAs($keuangan)
        ->get(route('pkp.keuangan.kas-opname.show', $opname->id))
        ->assertOk();

    $this->actingAs($keuangan)
        ->get(route('pkp.keuangan.kas-opname.cetak', $opname->id))
        ->assertOk()
        ->assertSee('75000.0')
        ->assertSee('Deri Choliludin')
        ->assertSee('Nadya Hardiyanti')
        ->assertSee('H. Muhammad Ichsan')
        ->assertDontSee('<td>50</td>', false);
});

it('BKU-05: Materai Debit dan Kredit menjaga saldo stok global, ekspor Excel, dan cetak PDF', function () {
    $keuangan = User::factory()->create()->assignRole(['keuangan', 'amil']);

    $this->actingAs($keuangan)
        ->post(route('pkp.keuangan.materai.store', ['tipe' => 'debit']), [
            'tanggal' => '2026-11-05',
            'sumber' => 'Pembelian Kantor Pos',
            'uraian' => 'Stok materai 10000',
            'jumlah_lembar' => 25,
            'harga_satuan' => 10_000,
        ])
        ->assertRedirect();

    $this->actingAs($keuangan)
        ->post(route('pkp.keuangan.materai.store', ['tipe' => 'kredit']), [
            'tanggal' => '2026-11-06',
            'pemohon' => 'Kwitansi Penyaluran',
            'uraian' => 'Pemakaian materai',
            'jumlah_lembar' => 7,
            'harga_satuan' => 10_000,
        ])
        ->assertRedirect();

    $this->actingAs($keuangan)
        ->get(route('pkp.keuangan.materai.index', ['tipe' => 'kredit']))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('pkp/keuangan/materai/index')
            ->where('ringkasan.total_lembar', 7)
            ->where('ringkasan.saldo_lembar', 18)
            ->where('ringkasan.saldo_rp', 180_000)
        );

    $this->actingAs($keuangan)->get(route('pkp.keuangan.materai.excel', ['tipe' => 'debit']))->assertOk();
    $this->actingAs($keuangan)
        ->get(route('pkp.keuangan.materai.cetak', ['tipe' => 'kredit']))
        ->assertOk()
        ->assertSee('TOTAL KREDIT MATERAI');

    $masuk = BkuMateraiMasuk::firstOrFail();
    $keluar = BkuMateraiKeluar::firstOrFail();
    $this->actingAs($keuangan)
        ->delete(route('pkp.keuangan.materai.hapus-massal', ['tipe' => 'debit']), ['ids' => [$masuk->id]])
        ->assertRedirect();
    expect(BkuMateraiMasuk::withTrashed()->find($masuk->id)->trashed())->toBeTrue()
        ->and(BkuMateraiKeluar::find($keluar->id))->not->toBeNull();
});

it('BKU-06: Pencairan Dana multi-bank tersinkronisasi atomik ke bku_debit dan penghapusan menghapus Debit terkait', function () {
    $keuangan = User::factory()->create()->assignRole(['keuangan', 'amil']);

    // Pembagian bank tidak seimbang harus ditolak validasi
    $this->actingAs($keuangan)
        ->post(route('pkp.keuangan.pencairan.store'), [
            'tanggal' => '2026-11-20',
            'nota' => 'Khusus',
            'perihal' => 'Pencairan Uji',
            'items' => [
                ['keterangan' => 'Gaji Amil', 'nominal' => 10_000_000, 'sumber_dana' => 'Dana Infaq'],
            ],
            'banks' => [
                ['nama_bank' => 'BJB - 14 00 01 0006393', 'nominal' => 4_000_000],
                ['nama_bank' => 'BRI - 0105 01 000270 30 8', 'nominal' => 5_000_000],
            ],
        ])
        ->assertSessionHasErrors('banks');

    // Pembagian 2 bank seimbang (6jt + 4jt = 10jt) -> buat 2 baris bku_debit otomatis
    $this->actingAs($keuangan)
        ->post(route('pkp.keuangan.pencairan.store'), [
            'tanggal' => '2026-11-20',
            'nota' => 'Khusus',
            'untuk' => 'Yth. Ketua',
            'dari' => 'Bagian Keuangan',
            'perihal' => 'Pencairan Operasional November',
            'items' => [
                ['keterangan' => 'Gaji Amil', 'nominal' => 6_000_000, 'sumber_dana' => 'Dana Infaq'],
                ['keterangan' => 'Bantuan Mustahik', 'nominal' => 4_000_000, 'sumber_dana' => 'Dana Zakat'],
            ],
            'banks' => [
                ['nama_bank' => 'BJB - 14 00 01 0006393', 'nominal' => 6_000_000],
                ['nama_bank' => 'BRI - 0105 01 000270 30 8', 'nominal' => 4_000_000],
            ],
            'diajukan_oleh' => 'Nadya Hardiyanti',
            'diperiksa' => 'Deri Choliludin',
            'diketahui' => 'H.M.Ichsan SE',
            'disetujui' => 'KH. Deny Saeful Rohman',
        ])
        ->assertRedirect();

    $pencairan = BkuPencairan::with(['items', 'banks'])->firstOrFail();
    $debitsTerkait = BkuDebit::where('pencairan_id', $pencairan->id)->orderByDesc('debit')->get();

    expect((int) $pencairan->nominal)->toBe(10_000_000)
        ->and($pencairan->items)->toHaveCount(2)
        ->and($pencairan->banks)->toHaveCount(2)
        ->and($debitsTerkait)->toHaveCount(2)
        ->and((int) $debitsTerkait->sum('debit'))->toBe(10_000_000);

    // Detail & Cetak
    $this->actingAs($keuangan)->get(route('pkp.keuangan.pencairan.show', $pencairan->id))->assertOk();
    $this->actingAs($keuangan)
        ->get(route('pkp.keuangan.pencairan.cetak', $pencairan->id))
        ->assertOk()
        ->assertSee('Khusus')
        ->assertSee('Pencairan Operasional November');

    // Hapus pencairan -> soft delete pencairan & bku_debit terkait
    $this->actingAs($keuangan)
        ->delete(route('pkp.keuangan.pencairan.hapus-massal'), ['ids' => [$pencairan->id]])
        ->assertRedirect();

    expect(BkuPencairan::find($pencairan->id))->toBeNull()
        ->and(BkuDebit::where('pencairan_id', $pencairan->id)->count())->toBe(0)
        ->and(BkuDebit::withTrashed()->where('pencairan_id', $pencairan->id)->count())->toBe(2);
});

it('BKU-07: Laporan Bulanan menerapkan rumus Per-Asnaf (termasuk Ibnusabil pm_orang saja) dan Per-Program serta ekspor PDF/Excel', function () {
    $keuangan = User::factory()->create()->assignRole(['keuangan', 'amil']);

    // Fakir (orang + lembaga dihitung)
    BkuKredit::create([
        'tanggal' => '2026-03-10',
        'pemohon' => 'A',
        'penerima' => 'B',
        'uraian' => 'Bantuan fakir',
        'kredit' => 2_000_000,
        'akun_keuangan' => 'Penyaluran Zakat - Fakir',
        'jenis_dana' => 'Zakat',
        'program' => 'KEMANUSIAAN',
        'bidang' => 'PENDISTRIBUSIAN',
        'pm_orang' => 5,
        'pm_lembaga' => '2',
        'created_by' => $keuangan->id,
    ]);

    // Ibnu Sabil (HANYA pm_orang, pm_lembaga tidak dijumlahkan)
    BkuKredit::create([
        'tanggal' => '2026-03-12',
        'pemohon' => 'C',
        'penerima' => 'D',
        'uraian' => 'Bantuan ibnu sabil',
        'kredit' => 750_000,
        'akun_keuangan' => 'Penyaluran Zakat - Ibnu Sabil',
        'jenis_dana' => 'Zakat',
        'program' => 'KEMANUSIAAN',
        'bidang' => 'PENDISTRIBUSIAN',
        'pm_orang' => 3,
        'pm_lembaga' => '9',
        'created_by' => $keuangan->id,
    ]);

    // Operasional Amil
    BkuKredit::create([
        'tanggal' => '2026-03-15',
        'pemohon' => 'E',
        'penerima' => 'F',
        'uraian' => 'Beban ATK',
        'kredit' => 500_000,
        'akun_keuangan' => 'Beban ATK',
        'jenis_dana' => 'Amil',
        'program' => 'ADMINISTRASI UMUM',
        'bidang' => 'PKP',
        'pm_orang' => 1,
        'pm_lembaga' => '0',
        'created_by' => $keuangan->id,
    ]);

    $this->actingAs($keuangan)
        ->get(route('pkp.keuangan.laporan-bulanan.index', ['tahun' => 2026, 'bulan' => '3', 'jenis_dana' => 'semua']))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('pkp/keuangan/laporan-bulanan/index')
            ->where('single_mode', true)
            ->where('per_asnaf.0.label', 'Fakir')
            ->where('per_asnaf.0.total_mustahik', 7) // 5 + 2
            ->where('per_asnaf.0.total_dana', 2_000_000)
            ->where('per_asnaf.5.label', 'Ibnusabil')
            ->where('per_asnaf.5.total_mustahik', 3) // hanya pm_orang!
            ->where('per_asnaf.5.total_dana', 750_000)
            ->where('per_asnaf.8.label', 'Amil')
            ->where('per_asnaf.8.total_dana', 500_000)
            ->where('per_program.1.label', 'Operasional')
            ->where('per_program.1.total_dana', 500_000)
        );

    $this->actingAs($keuangan)
        ->get(route('pkp.keuangan.laporan-bulanan.excel', ['tahun' => 2026, 'bulan' => '3', 'jenis_dana' => 'semua']))
        ->assertOk();

    $this->actingAs($keuangan)
        ->get(route('pkp.keuangan.laporan-bulanan.cetak', ['tahun' => 2026, 'bulan' => 'semua', 'jenis_dana' => 'zakat']))
        ->assertOk()
        ->assertSee('Laporan Penyaluran Per-Asnaf')
        ->assertSee('Laporan Penyaluran Per-Program');
});
