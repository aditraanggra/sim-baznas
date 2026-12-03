<?php

use App\Actions\Distribusi\BuatPermohonan;
use App\Actions\Distribusi\PerbaruiPermohonan;
use App\Actions\Distribusi\ProsesLangkahPermohonan;
use App\Actions\Distribusi\RollbackPermohonan;
use App\Actions\Distribusi\SimpanMustahik;
use App\Actions\Pengumpulan\CetakKwitansi;
use App\Actions\Pengumpulan\FinalkanPenerimaan;
use App\Actions\Pengumpulan\SimpanDraftPenerimaan;
use App\Actions\Pengumpulan\SimpanMuzakki;
use App\Models\Asnaf;
use App\Models\Desa;
use App\Models\MetodeBayar;
use App\Models\Program;
use App\Models\RekeningBank;
use App\Models\SumberDana;
use App\Models\User;
use App\Services\Pdf\DokumenPdfService;
use Database\Seeders\BidangSeeder;
use Database\Seeders\MasterDanaSeeder;
use Database\Seeders\MasterOperasionalSeeder;
use Database\Seeders\PeranSeeder;
use Database\Seeders\WilayahSeeder;

beforeEach(function () {
    $this->seed([
        PeranSeeder::class,
        BidangSeeder::class,
        WilayahSeeder::class,
        MasterDanaSeeder::class,
        MasterOperasionalSeeder::class,
    ]);
});

it('merender lembar disposisi permohonan bantuan 100% sesuai format asli termasuk field opsional baru tanpa QR dan tabel riwayat', function () {
    $pelayanan = User::factory()->create()->assignRole(['pelayanan_mustahik', 'amil']);
    $kabag = User::factory()->create()->assignRole(['kabag_pendis_pendag', 'amil']);
    $staf = User::factory()->create()->assignRole(['staf_pendistribusian', 'amil']);
    $waka2 = User::factory()->create()->assignRole(['waka_2', 'amil']);
    $ketua = User::factory()->create()->assignRole(['ketua', 'amil']);

    $desa = Desa::firstOrFail();
    $program = Program::where('kode', 'PDS-KEMANUSIAAN')->firstOrFail();
    $zm = SumberDana::where('kode', 'ZM')->firstOrFail();
    $fakir = Asnaf::where('kode', 'FAKIR')->firstOrFail();

    $this->actingAs($pelayanan);
    $mustahik = app(SimpanMustahik::class)->jalankan([
        'jenis' => 'perorangan',
        'nama' => 'Pak Suryadi',
        'telepon' => '081234567891',
        'desa_id' => $desa->id,
        'alamat' => 'Kp. Cipanas RT 01/02',
        'mata_pencaharian' => 'Lainnya',
        'mata_pencaharian_lainnya' => 'Penjahit Keliling',
    ]);

    $permohonan = app(BuatPermohonan::class)->jalankan([
        'tanggal' => '2026-12-03',
        'tanggal_permohonan' => '2026-12-01',
        'mustahik_id' => $mustahik->id,
        'rekomendasi' => 'UPZ Kecamatan Cilaku',
        'program_id' => $program->id,
        'sumber_dana_id' => $zm->id,
        'via_upz' => true,
        'asnaf_id' => $fakir->id,
        'perihal' => 'Bantuan Biaya Hidup & Modal Jahit',
        'nominal_diajukan' => 2_000_000,
    ]);

    expect($permohonan->rekomendasi)->toBe('UPZ Kecamatan Cilaku')
        ->and($permohonan->via_upz)->toBeTrue()
        ->and($permohonan->mata_pencaharian)->toBe('Lainnya')
        ->and($permohonan->mata_pencaharian_lainnya)->toBe('Penjahit Keliling');

    $pdfService = app(DokumenPdfService::class);
    $htmlAwal = $pdfService->html('pdf.lembar-disposisi', [
        'judul' => 'LEMBAR REGISTRASI PERMOHONAN BANTUAN',
        'permohonan' => $permohonan->fresh(['mustahik.desa', 'mustahik.kecamatan', 'program', 'sumberDana.jenisDana', 'jenisDana', 'asnaf', 'disposisi.dariUser', 'disposisi.keUser']),
        'disposisi' => $permohonan->disposisi,
        'tampilkan_kop' => false,
    ], ['kertas' => 'a4', 'orientasi' => 'portrait', 'tipografi' => 'serif']);

    // Saat baru masuk (langkah 2): 3 kotak disposisi kosong (belum terisi hasil proses), tanpa QR, tanpa tabel riwayat.
    expect($htmlAwal)->toContain('LEMBAR REGISTRASI PERMOHONAN BANTUAN')
        ->and($htmlAwal)->toContain('UPZ Kecamatan Cilaku')
        ->and($htmlAwal)->toContain('01/12/2026')
        ->and($htmlAwal)->toContain('Penjahit Keliling')
        ->and($htmlAwal)->toContain('H. Muhammad Toha, S. Ag., M. Pd. I')
        ->and($htmlAwal)->toContain('KH. Deny Saeful Rohman')
        ->and($htmlAwal)->toContain('BADAN AMIL ZAKAT NASIONAL (BAZNAS) KABUPATEN CIANJUR')
        ->and($htmlAwal)->not->toContain('data:image/svg+xml')
        ->and($htmlAwal)->not->toContain('No. Disposisi')
        ->and($htmlAwal)->not->toContain('Usulan Besaran Bantuan:')
        ->and($htmlAwal)->not->toContain('ACC Besaran Bantuan:');

    // Uji rollback & PerbaruiPermohonan mempertahankan dan memperbarui field opsional.
    $this->actingAs($kabag);
    app(RollbackPermohonan::class)->jalankan([
        'permohonan_id' => $permohonan->id,
        'status_tujuan' => 'revisi_pelayanan',
        'alasan_rollback' => 'Sesuaikan mata pencaharian.',
    ]);

    $this->actingAs($pelayanan);
    $permohonan = app(PerbaruiPermohonan::class)->jalankan([
        'permohonan_id' => $permohonan->id,
        'mustahik_id' => $mustahik->id,
        'program_id' => $program->id,
        'sumber_dana_id' => $zm->id,
        'via_upz' => true,
        'asnaf_id' => $fakir->id,
        'rekomendasi' => 'Ketua DKM Al-Falah',
        'mata_pencaharian' => 'Pedagang',
        'perihal' => 'Bantuan Usaha Dagang',
    ]);

    // Proses langkah 2 -> 3 -> 4 -> 5 -> 6 sehingga 3 kotak otomatis terisi.
    $this->actingAs($kabag);
    app(ProsesLangkahPermohonan::class)->jalankan([
        'permohonan_id' => $permohonan->id,
        'sumber_dana_id' => $zm->id,
        'via_upz' => true,
        'asnaf_id' => $fakir->id,
        'petugas_lapangan_id' => $staf->id,
        'waka_tujuan_peran' => 'waka_2',
        'catatan' => 'Layak disurvei segera.',
    ]);

    $this->actingAs($staf);
    app(ProsesLangkahPermohonan::class)->jalankan([
        'permohonan_id' => $permohonan->id,
        'catatan_asesmen' => 'Kondisi rumah sederhana, butuh modal usaha.',
        'nominal_usulan' => 1_500_000,
    ]);

    $this->actingAs($waka2);
    app(ProsesLangkahPermohonan::class)->jalankan([
        'permohonan_id' => $permohonan->id,
        'nominal_usulan' => 1_500_000,
        'catatan' => 'Setuju dibantu Rp 1,5 jt.',
    ]);

    $this->actingAs($ketua);
    app(ProsesLangkahPermohonan::class)->jalankan([
        'permohonan_id' => $permohonan->id,
        'nominal_disetujui' => 1_500_000,
        'catatan' => 'ACC segera salurkan.',
    ]);

    $permFresh = $permohonan->fresh(['mustahik.desa', 'mustahik.kecamatan', 'program', 'sumberDana.jenisDana', 'jenisDana', 'asnaf', 'disposisi.dariUser', 'disposisi.keUser']);
    $htmlTerproses = $pdfService->html('pdf.lembar-disposisi', [
        'judul' => 'LEMBAR REGISTRASI PERMOHONAN BANTUAN',
        'permohonan' => $permFresh,
        'disposisi' => $permFresh->disposisi,
        'tampilkan_kop' => false,
    ], ['kertas' => 'a4', 'orientasi' => 'portrait', 'tipografi' => 'serif']);

    expect($htmlTerproses)->toContain('Ketua DKM Al-Falah')
        ->and($htmlTerproses)->toContain('Layak disurvei segera.')
        ->and($htmlTerproses)->toContain('Kondisi rumah sederhana, butuh modal usaha.')
        ->and($htmlTerproses)->toContain('Usulan Besaran Bantuan:')
        ->and($htmlTerproses)->toContain('ACC Besaran Bantuan:')
        ->and($htmlTerproses)->toContain('Rp 1.500.000');

    $pdfRes = $this->actingAs($kabag)
        ->get(route('distribusi.permohonan.lembar-disposisi', $permohonan))
        ->assertOk()
        ->assertHeader('content-type', 'application/pdf');
    expect($pdfRes->getContent())->toStartWith('%PDF-');
});

it('merender kwitansi bukti setoran ZIS 100% format asli SIMBA tanpa QR dan membedakan 1 item vs multi-item serta cetak ulang', function () {
    $staf = User::factory()->create(['name' => 'Amil Uji'])->assignRole(['pelayanan_muzakki', 'amil']);
    $this->actingAs($staf);

    $muzakki = app(SimpanMuzakki::class)->jalankan([
        'jenis' => 'perorangan',
        'nama' => 'Junjun Arista',
        'npwz' => '320330010018243',
        'nik' => '3203011205800001',
    ]);

    $transfer = MetodeBayar::where('kode', 'TRANSFER')->firstOrFail();
    $rekening = RekeningBank::firstOrFail();
    $iftt = SumberDana::where('kode', 'IFTT')->firstOrFail();
    $zm = SumberDana::where('kode', 'ZM')->firstOrFail();

    // 1. Transaksi 1 item Infak -> judul "Bukti Setoran Infak/Sedekah", tanpa baris Total, tanpa QR, tanpa CETAK ULANG di cetak ke-1.
    $draft1 = app(SimpanDraftPenerimaan::class)->jalankan([
        'tanggal' => '2026-11-22',
        'muzakki_id' => $muzakki->id,
        'metode_bayar_id' => $transfer->id,
        'rekening_id' => $rekening->id,
        'items' => [['sumber_dana_id' => $iftt->id, 'jumlah' => 10_000, 'keterangan' => 'Kas']],
    ]);
    $final1 = app(FinalkanPenerimaan::class)->jalankan(['id' => $draft1->id]);

    $cetak1 = app(CetakKwitansi::class)->jalankan(['penerimaan_id' => $final1->id]);
    $html1 = app(DokumenPdfService::class)->html('pdf.kwitansi-penerimaan', [
        'judul' => 'BUKTI SETORAN ZIS',
        'nomor' => $final1->kwitansi->nomor,
        'kwitansi' => $final1->kwitansi,
        'penerimaan' => $final1->fresh(['muzakki', 'upz', 'metodeBayar', 'rekening', 'items.sumberDana.jenisDana']),
        'nominal' => 10_000,
    ], ['kertas' => 'a5', 'orientasi' => 'portrait', 'tipografi' => 'sans']);

    expect($cetak1['pdf']->output())->toStartWith('%PDF-')
        ->and($html1)->toContain('Untuk Arsip Wajib Zakat')
        ->and($html1)->toContain('Untuk Arsip BAZNAS')
        ->and($html1)->toContain('Bukti Setoran Infak/Sedekah')
        ->and($html1)->toContain('Penerimaan | Infak dan Sedekah |')
        ->and($html1)->toContain('BAZNAS Kab. Cianjur')
        ->and($html1)->toContain('3203**********01')
        ->and($html1)->not->toContain('3203011205800001')
        ->and($html1)->not->toContain('data:image/svg+xml')
        ->and($html1)->not->toContain('CETAK ULANG')
        ->and($html1)->not->toContain('Amil Uji')
        ->and($html1)->not->toContain('<tfoot>');

    // Cetak ke-2 via HTTP memunculkan cetak_ke = 2 (log cetak ulang).
    $this->get(route('pengumpulan.penerimaan.kwitansi', $final1->id))->assertOk();
    $htmlCetakUlang = app(DokumenPdfService::class)->html('pdf.kwitansi-penerimaan', [
        'judul' => 'BUKTI SETORAN ZIS',
        'nomor' => $final1->kwitansi->nomor,
        'kwitansi' => $final1->kwitansi,
        'penerimaan' => $final1->fresh(['muzakki', 'upz', 'metodeBayar', 'rekening', 'items.sumberDana.jenisDana']),
        'nominal' => 10_000,
    ], ['kertas' => 'a5', 'orientasi' => 'portrait', 'tipografi' => 'sans', 'cetak_ulang_ke' => 2]);
    expect($htmlCetakUlang)->toContain('CETAK ULANG KE-2');

    // 2. Transaksi multi-item (Zakat + Infak) -> judul "Bukti Setoran ZIS" dan memunculkan baris Total.
    $draft2 = app(SimpanDraftPenerimaan::class)->jalankan([
        'tanggal' => '2026-11-23',
        'muzakki_id' => $muzakki->id,
        'metode_bayar_id' => $transfer->id,
        'rekening_id' => $rekening->id,
        'items' => [
            ['sumber_dana_id' => $zm->id, 'jumlah' => 500_000],
            ['sumber_dana_id' => $iftt->id, 'jumlah' => 100_000],
        ],
    ]);
    $final2 = app(FinalkanPenerimaan::class)->jalankan(['id' => $draft2->id]);
    $htmlMulti = app(DokumenPdfService::class)->html('pdf.kwitansi-penerimaan', [
        'judul' => 'BUKTI SETORAN ZIS',
        'nomor' => $final2->kwitansi->nomor,
        'kwitansi' => $final2->kwitansi,
        'penerimaan' => $final2->fresh(['muzakki', 'upz', 'metodeBayar', 'rekening', 'items.sumberDana.jenisDana']),
        'nominal' => 600_000,
    ], ['kertas' => 'a5', 'orientasi' => 'portrait', 'tipografi' => 'sans']);

    expect($htmlMulti)->toContain('Bukti Setoran ZIS')
        ->and($htmlMulti)->toContain('<tfoot>')
        ->and($htmlMulti)->toContain('600.000');
});
