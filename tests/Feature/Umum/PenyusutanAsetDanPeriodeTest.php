<?php

use App\Actions\Umum\BuatPeriodeAkuntansi;
use App\Actions\Umum\BukaKembaliPeriodeAkuntansi;
use App\Actions\Umum\CatatAset;
use App\Actions\Umum\JalankanPenyusutanPeriode;
use App\Actions\Umum\SimpanKategoriAset;
use App\Actions\Umum\TutupPeriodeAkuntansi;
use App\Models\Aset;
use App\Models\AuditLog;
use App\Models\KategoriAset;
use App\Models\KondisiAset;
use App\Models\PenyusutanAset;
use App\Models\PeriodeAkuntansi;
use App\Models\User;
use Database\Seeders\AsetMasterSeeder;
use Database\Seeders\PeranSeeder;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

beforeEach(function () {
    config()->set('sisfozis.fitur.penyusutan_aset', true);

    $this->seed([PeranSeeder::class, AsetMasterSeeder::class]);
});

it('UMM-T03: penyusutan garis lurus dimulai bulan berikutnya dan bulan terakhir menyerap sisa pembulatan rupiah ke nilai residu', function () {
    $kabagSau = User::factory()->create()->assignRole(['kabag_sau', 'amil']);
    $kondisi = KondisiAset::where('kode', 'BAIK')->firstOrFail();

    $this->actingAs($kabagSau);
    $kategoriUji = app(SimpanKategoriAset::class)->jalankan([
        'kode' => 'UJI3',
        'nama' => 'Peralatan Uji 3 Bulan',
        'umur_ekonomis_bulan' => 3,
        'nilai_residu_persen' => 10,
    ]);

    // Nilai perolehan = 1.000.000, residu 10% = 100.000, dasar = 900.000?
    // Gunakan 1.000.005: residu 10% = 100.001 (ROUND(100000.5)), dasar = 900.004 -> intdiv(900004, 3) = 300.001, bulan 3 serap +1 = 300.002!
    $aset = app(CatatAset::class)->jalankan([
        'kategori_aset_id' => $kategoriUji->id,
        'kondisi_id' => $kondisi->id,
        'nama' => 'Scanner Uji Pembulatan',
        'tanggal_perolehan' => '2026-01-18',
        'nilai_perolehan' => 1_000_005,
        'lokasi' => 'Ruang Keuangan',
    ]);

    // Bulan perolehan (Januari 2026): belum boleh disusutkan sesuai Q-18.
    $jan = app(BuatPeriodeAkuntansi::class)->jalankan(['tahun' => 2026, 'bulan' => 1]);
    $hasilJan = app(JalankanPenyusutanPeriode::class)->jalankan(['periode_id' => $jan->id]);
    expect($hasilJan['jumlah_aset'])->toBe(0);

    // Bulan ke-1 s.d. ke-3 (Feb, Mar, Apr 2026).
    $feb = app(BuatPeriodeAkuntansi::class)->jalankan(['tahun' => 2026, 'bulan' => 2]);
    $hasilFeb = app(JalankanPenyusutanPeriode::class)->jalankan(['periode_id' => $feb->id]);
    expect($hasilFeb['total_susut'])->toBe(300_001);

    $mar = app(BuatPeriodeAkuntansi::class)->jalankan(['tahun' => 2026, 'bulan' => 3]);
    $hasilMar = app(JalankanPenyusutanPeriode::class)->jalankan(['periode_id' => $mar->id]);
    expect($hasilMar['total_susut'])->toBe(300_001);

    $apr = app(BuatPeriodeAkuntansi::class)->jalankan(['tahun' => 2026, 'bulan' => 4]);
    $hasilApr = app(JalankanPenyusutanPeriode::class)->jalankan(['periode_id' => $apr->id]);
    expect($hasilApr['total_susut'])->toBe(300_002);

    // Bulan ke-4 (Mei 2026): sudah selesai umur ekonomis, tidak disusutkan lagi.
    $mei = app(BuatPeriodeAkuntansi::class)->jalankan(['tahun' => 2026, 'bulan' => 5]);
    $hasilMei = app(JalankanPenyusutanPeriode::class)->jalankan(['periode_id' => $mei->id]);
    expect($hasilMei['jumlah_aset'])->toBe(0);

    $viewRow = DB::table('v_nilai_buku_aset')->where('aset_id', $aset->id)->first();
    expect((int) $viewRow->nilai_residu)->toBe(100_001)
        ->and((int) $viewRow->akumulasi_penyusutan)->toBe(900_004)
        ->and((int) $viewRow->nilai_buku)->toBe(100_001);
});

it('UMM-T03: aset kategori Tanah (umur ekonomis 0) dan aset dihapusbukukan dilewati saat penyusutan', function () {
    $kabagSau = User::factory()->create()->assignRole(['kabag_sau', 'amil']);
    $kategoriTanah = KategoriAset::where('kode', 'TNH')->firstOrFail();
    $kategoriElk = KategoriAset::where('kode', 'ELK')->firstOrFail();
    $kondisi = KondisiAset::where('kode', 'BAIK')->firstOrFail();

    $this->actingAs($kabagSau);
    $tanah = app(CatatAset::class)->jalankan([
        'kategori_aset_id' => $kategoriTanah->id,
        'kondisi_id' => $kondisi->id,
        'nama' => 'Tanah Kantor BAZNAS',
        'tanggal_perolehan' => '2025-12-01',
        'nilai_perolehan' => 1_500_000_000,
        'lokasi' => 'Jl. Raya Bandung',
    ]);

    $asetHapus = app(CatatAset::class)->jalankan([
        'kategori_aset_id' => $kategoriElk->id,
        'kondisi_id' => $kondisi->id,
        'nama' => 'Monitor Rusak',
        'tanggal_perolehan' => '2025-12-01',
        'nilai_perolehan' => 2_400_000,
        'lokasi' => 'Gudang',
    ]);
    $asetHapus->update(['status' => Aset::STATUS_DIHAPUSBUKUKAN]);

    $periode = app(BuatPeriodeAkuntansi::class)->jalankan(['tahun' => 2026, 'bulan' => 1]);
    $hasil = app(JalankanPenyusutanPeriode::class)->jalankan(['periode_id' => $periode->id]);

    expect($hasil['jumlah_aset'])->toBe(0)
        ->and(PenyusutanAset::where('aset_id', $tanah->id)->exists())->toBeFalse()
        ->and(PenyusutanAset::where('aset_id', $asetHapus->id)->exists())->toBeFalse();
});

it('UMM-T03: jalankan penyusutan ulang pada periode terbuka bersifat idempoten tanpa duplikasi dan konsisten dengan view v_nilai_buku_aset', function () {
    $keuangan = User::factory()->create()->assignRole(['keuangan', 'amil']);
    $kabagSau = User::factory()->create()->assignRole(['kabag_sau', 'amil']);
    $kategoriElk = KategoriAset::where('kode', 'ELK')->firstOrFail();
    $kondisi = KondisiAset::where('kode', 'BAIK')->firstOrFail();

    $this->actingAs($kabagSau);
    $aset = app(CatatAset::class)->jalankan([
        'kategori_aset_id' => $kategoriElk->id,
        'kondisi_id' => $kondisi->id,
        'nama' => 'PC Administrasi',
        'tanggal_perolehan' => '2026-01-05',
        'nilai_perolehan' => 9_600_000,
        'lokasi' => 'Ruang SAU',
    ]);

    $this->actingAs($keuangan);
    $periode = app(BuatPeriodeAkuntansi::class)->jalankan(['tahun' => 2026, 'bulan' => 2]);

    $run1 = app(JalankanPenyusutanPeriode::class)->jalankan(['periode_id' => $periode->id]);
    $run2 = app(JalankanPenyusutanPeriode::class)->jalankan(['periode_id' => $periode->id]);

    expect($run1['total_susut'])->toBe(200_000)
        ->and($run2['total_susut'])->toBe(200_000)
        ->and(PenyusutanAset::where('aset_id', $aset->id)->where('periode_id', $periode->id)->count())->toBe(1);

    $viewRow = DB::table('v_nilai_buku_aset')->where('aset_id', $aset->id)->first();
    expect((int) $viewRow->akumulasi_penyusutan)->toBe(200_000)
        ->and((int) $viewRow->nilai_buku)->toBe(9_400_000);
});

it('UMM-T03: periode tertutup menolak hitung penyusutan dan pembukaan kembali wajib alasan serta tercatat audit', function () {
    $keuangan = User::factory()->create()->assignRole(['keuangan', 'amil']);
    $kabagPkp = User::factory()->create()->assignRole(['kabag_pkp', 'amil']);
    $kabagSau = User::factory()->create()->assignRole(['kabag_sau', 'amil']);
    $kategoriElk = KategoriAset::where('kode', 'ELK')->firstOrFail();
    $kondisi = KondisiAset::where('kode', 'BAIK')->firstOrFail();

    $this->actingAs($kabagSau);
    app(CatatAset::class)->jalankan([
        'kategori_aset_id' => $kategoriElk->id,
        'kondisi_id' => $kondisi->id,
        'nama' => 'Printer Warna',
        'tanggal_perolehan' => '2026-01-05',
        'nilai_perolehan' => 4_800_000,
        'lokasi' => 'Ruang PKP',
    ]);

    $this->actingAs($keuangan);
    $periode = app(BuatPeriodeAkuntansi::class)->jalankan(['tahun' => 2026, 'bulan' => 2]);
    app(JalankanPenyusutanPeriode::class)->jalankan(['periode_id' => $periode->id]);
    app(TutupPeriodeAkuntansi::class)->jalankan(['periode_id' => $periode->id]);

    // Periode tutup menolak hitung penyusutan ulang.
    expect(fn () => app(JalankanPenyusutanPeriode::class)->jalankan(['periode_id' => $periode->id]))
        ->toThrow(ValidationException::class);

    // Staf keuangan tidak berhak membuka kembali periode tertutup.
    expect(fn () => app(BukaKembaliPeriodeAkuntansi::class)->jalankan([
        'periode_id' => $periode->id,
        'alasan' => 'Ingin koreksi cepat',
    ]))->toThrow(AuthorizationException::class);

    // Kabag PKP berhak membuka kembali periode tertutup dengan alasan wajib.
    $this->actingAs($kabagPkp);
    expect(fn () => app(BukaKembaliPeriodeAkuntansi::class)->jalankan([
        'periode_id' => $periode->id,
        'alasan' => '',
    ]))->toThrow(ValidationException::class);

    $dibuka = app(BukaKembaliPeriodeAkuntansi::class)->jalankan([
        'periode_id' => $periode->id,
        'alasan' => 'Koreksi pencatatan aset tambahan bulan berjalan',
    ]);

    expect($dibuka->status)->toBe(PeriodeAkuntansi::STATUS_TERBUKA)
        ->and($dibuka->alasan_buka_kembali)->toBe('Koreksi pencatatan aset tambahan bulan berjalan')
        ->and(AuditLog::where('entitas_tipe', PeriodeAkuntansi::class)
            ->where('entitas_id', $periode->id)
            ->where('aksi', 'buka_kembali_periode')
            ->exists())->toBeTrue();
});

it('UMM-T03: RBAC periode dan ekspor penyusutan Excel serta PDF berjalan sesuai wewenang', function () {
    $stafPengumpulan = User::factory()->create()->assignRole(['pelayanan_muzakki', 'amil']);
    $keuangan = User::factory()->create()->assignRole(['keuangan', 'amil']);
    $kabagSau = User::factory()->create()->assignRole(['kabag_sau', 'amil']);
    $kategoriElk = KategoriAset::where('kode', 'ELK')->firstOrFail();
    $kondisi = KondisiAset::where('kode', 'BAIK')->firstOrFail();

    $this->actingAs($kabagSau);
    app(CatatAset::class)->jalankan([
        'kategori_aset_id' => $kategoriElk->id,
        'kondisi_id' => $kondisi->id,
        'nama' => 'Kamera Dokumentasi',
        'tanggal_perolehan' => '2026-01-10',
        'nilai_perolehan' => 9_600_000,
        'lokasi' => 'Ruang Media',
    ]);

    $this->actingAs($keuangan);
    $periode = app(BuatPeriodeAkuntansi::class)->jalankan(['tahun' => 2026, 'bulan' => 2]);
    app(JalankanPenyusutanPeriode::class)->jalankan(['periode_id' => $periode->id]);

    // Staf bidang lain tanpa hak Umum ditolak 403.
    $this->actingAs($stafPengumpulan)->get(route('umum.aset.penyusutan.index'))->assertForbidden();
    $this->actingAs($stafPengumpulan)->post(route('umum.aset.penyusutan.jalankan', $periode->id))->assertForbidden();

    // Ekspor Excel & PDF oleh keuangan berhasil.
    $excel = $this->actingAs($keuangan)->get(route('umum.aset.penyusutan.ekspor-excel', $periode->id));
    $excel->assertOk();
    expect($excel->headers->get('content-disposition'))->toContain('penyusutan-aset-2026-02.xlsx');

    $pdf = $this->actingAs($keuangan)->get(route('umum.aset.penyusutan.ekspor-pdf', $periode->id));
    $pdf->assertOk();
    expect($pdf->headers->get('content-type'))->toContain('application/pdf')
        ->and($pdf->getContent())->toStartWith('%PDF');
});
