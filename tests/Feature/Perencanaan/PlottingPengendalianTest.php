<?php

use App\Actions\Pengumpulan\FinalkanPenerimaan;
use App\Actions\Pengumpulan\SimpanDraftPenerimaan;
use App\Actions\Pengumpulan\SimpanMuzakki;
use App\Actions\Perencanaan\KunciPeriodePlotting;
use App\Actions\Perencanaan\SimpanPlottingPengendalian;
use App\Actions\Perencanaan\UbahStatusTahunAnggaran;
use App\Models\AuditLog;
use App\Models\MetodeBayar;
use App\Models\PlottingPengendalian;
use App\Models\PlottingPengendalianPeriode;
use App\Models\PosAnggaran;
use App\Models\SumberDana;
use App\Models\TahunAnggaran;
use App\Models\User;
use App\Services\Perencanaan\PlottingPengendalianService;
use Database\Seeders\BidangSeeder;
use Database\Seeders\MasterDanaSeeder;
use Database\Seeders\MasterOperasionalSeeder;
use Database\Seeders\PeranSeeder;
use Database\Seeders\PerencanaanJembatanSeeder;
use Database\Seeders\PosAnggaranSeeder;
use Database\Seeders\WilayahSeeder;
use Illuminate\Validation\ValidationException;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->seed([
        PeranSeeder::class,
        BidangSeeder::class,
        WilayahSeeder::class,
        MasterDanaSeeder::class,
        MasterOperasionalSeeder::class,
        PosAnggaranSeeder::class,
        PerencanaanJembatanSeeder::class,
    ]);
});

it('PLT-BR-01: simpan nilai per sel dan batch 12 bulan rollup ke induk dan triwulan secara independen dari RKAT', function () {
    $perencanaan = User::factory()->create()->assignRole(['perencanaan', 'amil']);
    $this->actingAs($perencanaan);

    $posDaun = PosAnggaran::where('kode', 'L2/1.2')->firstOrFail();
    $posInduk = PosAnggaran::findOrFail($posDaun->induk_id);

    // Simpan 1 sel bulan 1
    app(SimpanPlottingPengendalian::class)->jalankan([
        'tahun' => 2026,
        'bulan' => 1,
        'pos_anggaran_id' => $posDaun->id,
        'nilai' => 15_000_000,
        'catatan' => 'Alokasi Januari',
    ]);

    // Simpan batch untuk bulan 2, 3, 4
    app(SimpanPlottingPengendalian::class)->jalankan([
        'tahun' => 2026,
        'pos_anggaran_id' => $posDaun->id,
        'bulanan' => [
            ['bulan' => 2, 'nilai' => 20_000_000, 'catatan' => 'Alokasi Februari'],
            ['bulan' => 3, 'nilai' => 25_000_000, 'catatan' => 'Ramadan'],
            ['bulan' => 4, 'nilai' => 10_000_000, 'catatan' => null],
        ],
    ]);

    $matriks = app(PlottingPengendalianService::class)->hitungMatriks(2026);
    $barisDaun = collect($matriks['baris'])->firstWhere('id', $posDaun->id);
    $barisInduk = collect($matriks['baris'])->firstWhere('id', $posInduk->id);

    expect($barisDaun['bulanan'][1])->toBe(15_000_000)
        ->and($barisDaun['bulanan'][2])->toBe(20_000_000)
        ->and($barisDaun['bulanan'][3])->toBe(25_000_000)
        ->and($barisDaun['bulanan'][4])->toBe(10_000_000)
        ->and($barisDaun['triwulan']['tw1'])->toBe(60_000_000)
        ->and($barisDaun['triwulan']['tw2'])->toBe(10_000_000)
        ->and($barisDaun['total_tahun'])->toBe(70_000_000)
        ->and($barisInduk['triwulan']['tw1'])->toBe(60_000_000)
        ->and($barisInduk['total_tahun'])->toBe(70_000_000)
        ->and($matriks['total_plotting_l2'])->toBe(70_000_000)
        ->and(AuditLog::where('entitas_tipe', PlottingPengendalian::class)->count())->toBe(4);
});

it('PLT-BR-02: nilai negatif wajib catatan dan input langsung ke pos induk ditolak', function () {
    $perencanaan = User::factory()->create()->assignRole(['perencanaan', 'amil']);
    $this->actingAs($perencanaan);

    $posDaun = PosAnggaran::where('kode', 'L2/1.2')->firstOrFail();
    $posInduk = PosAnggaran::where('agregasi', 'jumlah_anak')->firstOrFail();

    expect(fn () => app(SimpanPlottingPengendalian::class)->jalankan([
        'tahun' => 2026,
        'bulan' => 5,
        'pos_anggaran_id' => $posDaun->id,
        'nilai' => -500_000,
    ]))->toThrow(ValidationException::class);

    expect(fn () => app(SimpanPlottingPengendalian::class)->jalankan([
        'tahun' => 2026,
        'bulan' => 5,
        'pos_anggaran_id' => $posInduk->id,
        'nilai' => 1_000_000,
    ]))->toThrow(ValidationException::class);

    $hasil = app(SimpanPlottingPengendalian::class)->jalankan([
        'tahun' => 2026,
        'bulan' => 5,
        'pos_anggaran_id' => $posDaun->id,
        'nilai' => -500_000,
        'catatan' => 'Koreksi penyesuaian proyeksi penerimaan',
    ]);

    expect((int) $hasil[0]->nilai)->toBe(-500_000);
});

it('PLT-BR-03: evaluasi Plotting vs Realisasi menghitung rollup, selisih, persen BR-12, dan membaca v_realisasi_rkat', function () {
    $stafPgm = User::factory()->create()->assignRole(['pelayanan_muzakki', 'amil']);
    $perencanaan = User::factory()->create()->assignRole(['perencanaan', 'amil']);

    $this->actingAs($stafPgm);
    $muzakki = app(SimpanMuzakki::class)->jalankan(['jenis' => 'perorangan', 'nama' => 'Muzakki Uji Plotting']);
    $tunai = MetodeBayar::where('kode', 'TUNAI')->firstOrFail();
    $zm = SumberDana::where('kode', 'ZM')->firstOrFail();

    $penerimaan = app(SimpanDraftPenerimaan::class)->jalankan([
        'tanggal' => '2026-03-10',
        'muzakki_id' => $muzakki->id,
        'metode_bayar_id' => $tunai->id,
        'items' => [['sumber_dana_id' => $zm->id, 'jumlah' => 12_000_000]],
    ]);
    app(FinalkanPenerimaan::class)->jalankan(['id' => $penerimaan->id]);

    $this->actingAs($perencanaan);
    $posL2 = PosAnggaran::where('kode', 'L2/1.2')->firstOrFail();
    $posKosong = PosAnggaran::where('kode', 'L2/1.1')->firstOrFail();

    app(SimpanPlottingPengendalian::class)->jalankan([
        'tahun' => 2026,
        'bulan' => 3,
        'pos_anggaran_id' => $posL2->id,
        'nilai' => 15_000_000,
    ]);

    $evaluasiKumulatif = app(PlottingPengendalianService::class)->hitungEvaluasi(2026, 3, 'kumulatif');
    $barisL2 = collect($evaluasiKumulatif['baris'])->firstWhere('id', $posL2->id);
    $barisKosong = collect($evaluasiKumulatif['baris'])->firstWhere('id', $posKosong->id);

    expect($barisL2['plotting'])->toBe(15_000_000)
        ->and($barisL2['realisasi'])->toBe(12_000_000)
        ->and($barisL2['selisih'])->toBe(3_000_000)
        ->and($barisL2['persen'])->toBe(80.0)
        ->and($barisL2['persen_label'])->toBe('80,0%')
        ->and($barisKosong['persen'])->toBeNull()
        ->and($barisKosong['persen_label'])->toBe('n/a');
});

it('PLT-BR-04: kunci bulan memblokir edit sel kosong, buka kunci wajib alasan, dan tahun tutup memblokir perubahan', function () {
    $perencanaan = User::factory()->create()->assignRole(['perencanaan', 'amil']);
    $kabagPkp = User::factory()->create()->assignRole(['kabag_pkp', 'amil']);
    $posDaun = PosAnggaran::where('kode', 'L2/1.2')->firstOrFail();

    $this->actingAs($kabagPkp);
    TahunAnggaran::where('tahun', 2026)->update(['status' => TahunAnggaran::STATUS_BERJALAN]);

    app(KunciPeriodePlotting::class)->jalankan([
        'tahun' => 2026,
        'bulan' => 6,
        'terkunci' => true,
    ]);

    // Staff perencanaan mencoba mengisi sel kosong di bulan yang sudah dikunci -> ditolak
    $this->actingAs($perencanaan);
    expect(fn () => app(SimpanPlottingPengendalian::class)->jalankan([
        'tahun' => 2026,
        'bulan' => 6,
        'pos_anggaran_id' => $posDaun->id,
        'nilai' => 5_000_000,
    ]))->toThrow(ValidationException::class);

    // Buka kunci tanpa alasan -> ditolak
    $this->actingAs($kabagPkp);
    expect(fn () => app(KunciPeriodePlotting::class)->jalankan([
        'tahun' => 2026,
        'bulan' => 6,
        'terkunci' => false,
        'alasan' => '',
    ]))->toThrow(ValidationException::class);

    // Buka kunci dengan alasan -> berhasil & tercatat di audit log
    app(KunciPeriodePlotting::class)->jalankan([
        'tahun' => 2026,
        'bulan' => 6,
        'terkunci' => false,
        'alasan' => 'Revisi alokasi pertengahan tahun',
    ]);

    expect(AuditLog::where('entitas_tipe', PlottingPengendalianPeriode::class)->where('aksi', 'buka_kunci_plotting')->exists())->toBeTrue();

    // Setelah dibuka kunci, perencanaan bisa mengisi
    $this->actingAs($perencanaan);
    $tersimpan = app(SimpanPlottingPengendalian::class)->jalankan([
        'tahun' => 2026,
        'bulan' => 6,
        'pos_anggaran_id' => $posDaun->id,
        'nilai' => 5_000_000,
    ]);
    expect((int) $tersimpan[0]->nilai)->toBe(5_000_000);

    // Tutup tahun anggaran -> menolak edit & buka kunci
    $this->actingAs($kabagPkp);
    $ta2026 = TahunAnggaran::where('tahun', 2026)->firstOrFail();
    app(UbahStatusTahunAnggaran::class)->jalankan([
        'id' => $ta2026->id,
        'status' => TahunAnggaran::STATUS_TUTUP,
    ]);

    expect(fn () => app(SimpanPlottingPengendalian::class)->jalankan([
        'tahun' => 2026,
        'bulan' => 7,
        'pos_anggaran_id' => $posDaun->id,
        'nilai' => 1_000_000,
    ]))->toThrow(ValidationException::class);
});

it('PLT-RBAC: hak akses Plotting membatasi tulis khusus perencanaan dan kabag_pkp serta mendukung halaman dan ekspor', function () {
    $perencanaan = User::factory()->create()->assignRole(['perencanaan', 'amil']);
    $keuangan = User::factory()->create()->assignRole(['keuangan', 'amil']);
    $kabagPkp = User::factory()->create()->assignRole(['kabag_pkp', 'amil']);
    $posDaun = PosAnggaran::where('kode', 'L2/1.2')->firstOrFail();

    // Keuangan boleh melihat halaman
    $this->actingAs($keuangan)
        ->get(route('pkp.plotting'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('pkp/plotting/index')
            ->where('akses.boleh_tulis', false)
            ->where('akses.boleh_kunci', false)
        );

    // Keuangan ditolak 403 saat mencoba menyimpan atau mengunci plotting
    $this->actingAs($keuangan)
        ->post(route('pkp.plotting.simpan'), [
            'tahun' => 2026,
            'bulan' => 1,
            'pos_anggaran_id' => $posDaun->id,
            'nilai' => 1_000_000,
        ])
        ->assertForbidden();

    $this->actingAs($keuangan)
        ->post(route('pkp.plotting.kunci'), [
            'tahun' => 2026,
            'bulan' => 1,
            'terkunci' => true,
        ])
        ->assertForbidden();

    // Perencanaan boleh simpan tetapi ditolak saat mengunci
    $this->actingAs($perencanaan)
        ->post(route('pkp.plotting.simpan'), [
            'tahun' => 2026,
            'bulan' => 1,
            'pos_anggaran_id' => $posDaun->id,
            'nilai' => 2_500_000,
        ])
        ->assertRedirect();

    $this->actingAs($perencanaan)
        ->post(route('pkp.plotting.kunci'), [
            'tahun' => 2026,
            'bulan' => 1,
            'terkunci' => true,
        ])
        ->assertForbidden();

    // Kabag PKP boleh simpan & kunci, serta ekspor PDF/Excel
    $this->actingAs($kabagPkp)
        ->post(route('pkp.plotting.kunci'), [
            'tahun' => 2026,
            'bulan' => 1,
            'terkunci' => true,
        ])
        ->assertRedirect();

    $this->actingAs($perencanaan)
        ->get(route('pkp.plotting.pdf', ['tahun' => 2026, 'mode' => 'matriks']))
        ->assertOk();

    $this->actingAs($perencanaan)
        ->get(route('pkp.plotting.pdf', ['tahun' => 2026, 'mode' => 'evaluasi']))
        ->assertOk();

    $this->actingAs($perencanaan)
        ->get(route('pkp.plotting.excel', ['tahun' => 2026, 'mode' => 'matriks']))
        ->assertOk();

    $this->actingAs($perencanaan)
        ->get(route('pkp.plotting.excel', ['tahun' => 2026, 'mode' => 'evaluasi']))
        ->assertOk();
});
