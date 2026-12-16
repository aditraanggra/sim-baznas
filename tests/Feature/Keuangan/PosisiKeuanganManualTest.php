<?php

use App\Actions\Keuangan\ArsipkanPosisiKeuanganManual;
use App\Actions\Keuangan\BukaKunciPosisiKeuanganManual;
use App\Actions\Keuangan\FinalkanPosisiKeuanganManual;
use App\Actions\Keuangan\SimpanPosisiKeuanganManual;
use App\Models\AuditLog;
use App\Models\PosisiKeuanganLaporan;
use App\Models\User;
use App\Services\Keuangan\PosisiKeuanganManualService;
use Database\Seeders\BidangSeeder;
use Database\Seeders\MasterDanaSeeder;
use Database\Seeders\MasterOperasionalSeeder;
use Database\Seeders\PeranSeeder;
use Illuminate\Validation\ValidationException;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->seed([
        PeranSeeder::class,
        BidangSeeder::class,
        MasterDanaSeeder::class,
        MasterOperasionalSeeder::class,
    ]);
});

function payloadPosisiKeuanganContoh(bool $seimbang = true): array
{
    // Contoh mengikuti docs/Cetak laporan Saldo Dana Desember.pdf:
    // A (326.183.567) + B (247.967.481) - C (253.093.169) = 321.057.879
    $kasBank = $seimbang ? 317_468_788 : 300_000_000;
    $kasTunai = 3_589_091;

    return [
        'tanggal_periode' => '2026-12-03',
        'tanggal_cutoff' => '2026-11-30',
        'saldo_awal' => 326_183_567,
        'kas_bank' => $kasBank,
        'kas_tunai' => $kasTunai,
        'catatan' => 'Laporan posisi keuangan manual awal Desember',
        'penerimaan' => [
            ['uraian' => 'ZIS OPD', 'nominal' => 184_211_966],
            ['uraian' => 'ZIS BUMD', 'nominal' => 32_952_518],
            ['uraian' => 'ZIS Kantor Kecamatan', 'nominal' => 25_184_982],
            ['uraian' => 'ZIS Kementerian Agama', 'nominal' => 0],
            ['uraian' => 'ZIS UPZ Kecamatan', 'nominal' => 0],
            ['uraian' => 'ZIS Retail Perorangan/Badan', 'nominal' => 5_618_015],
            ['uraian' => 'Hibah APBD/Hibah Peny/Bagi hasil/Lainnya', 'nominal' => 0],
        ],
        'pengeluaran' => [
            ['uraian' => 'Pendistribusian', 'nominal' => 189_505_000],
            ['uraian' => 'Pendayagunaan', 'nominal' => 8_250_000],
            ['uraian' => 'Belanja Pegawai (Gaji, Tunjangan, Lembur)', 'nominal' => 15_291_000],
            ['uraian' => 'Belanja Operasional (Kegiatan, Perjalanan Dinas, Administrasi Umum, Pengadaan, Hak Amil UPZ)', 'nominal' => 40_047_169],
        ],
    ];
}

it('PKM-BR-01: simpan laporan posisi keuangan manual menghitung A+B, C, Kas Bank, dan audit log dengan tepat', function () {
    $keuangan = User::factory()->create()->assignRole(['keuangan', 'amil']);
    $this->actingAs($keuangan);

    $laporan = app(SimpanPosisiKeuanganManual::class)->jalankan(payloadPosisiKeuanganContoh(true));
    $ringkasan = app(PosisiKeuanganManualService::class)->hitungRingkasan($laporan);

    expect($ringkasan['periode_label'])->toBe('Periode 03 Desember 2026')
        ->and($ringkasan['cutoff_label_upper'])->toBe('30 NOVEMBER 2026')
        ->and($ringkasan['jumlah_penerimaan'])->toBe(247_967_481)
        ->and($ringkasan['jumlah_posisi_keuangan'])->toBe(574_151_048)
        ->and($ringkasan['jumlah_pengeluaran'])->toBe(253_093_169)
        ->and($ringkasan['saldo_seharusnya'])->toBe(321_057_879)
        ->and($ringkasan['kas_bank'])->toBe(317_468_788)
        ->and($ringkasan['kas_tunai'])->toBe(3_589_091)
        ->and($ringkasan['jumlah_saldo_dana'])->toBe(321_057_879)
        ->and($ringkasan['selisih'])->toBe(0)
        ->and($ringkasan['seimbang'])->toBeTrue()
        ->and(AuditLog::where('entitas_tipe', PosisiKeuanganLaporan::class)->where('entitas_id', $laporan->id)->exists())->toBeTrue();
});

it('PKM-VAL-1: draf boleh disimpan saat selisih tidak nol tetapi finalisasi ditolak bila belum seimbang', function () {
    $keuangan = User::factory()->create()->assignRole(['keuangan', 'amil']);
    $this->actingAs($keuangan);

    $laporan = app(SimpanPosisiKeuanganManual::class)->jalankan(payloadPosisiKeuanganContoh(false));

    expect($laporan->status)->toBe(PosisiKeuanganLaporan::STATUS_DRAFT);

    expect(fn () => app(FinalkanPosisiKeuanganManual::class)->jalankan(['id' => $laporan->id]))
        ->toThrow(ValidationException::class);

    // Perbaiki saldo rekening hingga seimbang lalu finalkan
    $payloadSeimbang = payloadPosisiKeuanganContoh(true);
    $payloadSeimbang['id'] = $laporan->id;
    app(SimpanPosisiKeuanganManual::class)->jalankan($payloadSeimbang);

    $final = app(FinalkanPosisiKeuanganManual::class)->jalankan(['id' => $laporan->id]);
    expect($final->status)->toBe(PosisiKeuanganLaporan::STATUS_FINAL);
});

it('PKM-BR-02: dokumen final terkunci dari edit, buka kunci wajib alasan, dan arsip tanpa hard delete', function () {
    $keuangan = User::factory()->create()->assignRole(['keuangan', 'amil']);
    $kabagPkp = User::factory()->create()->assignRole(['kabag_pkp', 'amil']);

    $this->actingAs($keuangan);
    $laporan = app(SimpanPosisiKeuanganManual::class)->jalankan(payloadPosisiKeuanganContoh(true));
    app(FinalkanPosisiKeuanganManual::class)->jalankan(['id' => $laporan->id]);

    $payloadUbah = payloadPosisiKeuanganContoh(true);
    $payloadUbah['id'] = $laporan->id;
    $payloadUbah['saldo_awal'] = 999;

    expect(fn () => app(SimpanPosisiKeuanganManual::class)->jalankan($payloadUbah))
        ->toThrow(ValidationException::class);

    $this->actingAs($kabagPkp);
    expect(fn () => app(BukaKunciPosisiKeuanganManual::class)->jalankan([
        'id' => $laporan->id,
        'alasan' => 'abc',
    ]))->toThrow(ValidationException::class);

    $terbuka = app(BukaKunciPosisiKeuanganManual::class)->jalankan([
        'id' => $laporan->id,
        'alasan' => 'Koreksi saldo rekening BJB Syariah per rekening koran',
    ]);
    expect($terbuka->status)->toBe(PosisiKeuanganLaporan::STATUS_DRAFT)
        ->and($terbuka->alasan_buka_kunci)->toBe('Koreksi saldo rekening BJB Syariah per rekening koran');

    $arsip = app(ArsipkanPosisiKeuanganManual::class)->jalankan([
        'id' => $laporan->id,
        'alasan' => 'Diganti versi perbaikan',
    ]);
    expect($arsip->status)->toBe(PosisiKeuanganLaporan::STATUS_ARSIP)
        ->and(fn () => $arsip->delete())->toThrow(LogicException::class);
});

it('PKM-PDF: cetak PDF dan ekspor Excel berjalan pada status draft maupun final', function () {
    $keuangan = User::factory()->create()->assignRole(['keuangan', 'amil']);
    $this->actingAs($keuangan);

    $laporan = app(SimpanPosisiKeuanganManual::class)->jalankan(payloadPosisiKeuanganContoh(true));

    $resDraft = $this->get(route('pkp.keuangan.posisi.pdf', ['laporan' => $laporan->id, 'pratinjau' => 1]));
    $resDraft->assertOk();
    expect($resDraft->headers->get('content-type'))->toContain('application/pdf');

    app(FinalkanPosisiKeuanganManual::class)->jalankan(['id' => $laporan->id]);

    $resFinal = $this->get(route('pkp.keuangan.posisi.pdf', $laporan->id));
    $resFinal->assertOk();

    $this->get(route('pkp.keuangan.posisi.excel', $laporan->id))
        ->assertOk();
});

it('PKM-RBAC: peran perencanaan hanya bisa lihat dan cetak, keuangan boleh kelola, dan buka kunci khusus penyetuju', function () {
    $keuangan = User::factory()->create()->assignRole(['keuangan', 'amil']);
    $perencanaan = User::factory()->create()->assignRole(['perencanaan', 'amil']);
    $waka3 = User::factory()->create()->assignRole(['waka_3', 'amil']);

    $this->actingAs($keuangan);
    $laporan = app(SimpanPosisiKeuanganManual::class)->jalankan(payloadPosisiKeuanganContoh(true));
    app(FinalkanPosisiKeuanganManual::class)->jalankan(['id' => $laporan->id]);

    // Perencanaan boleh melihat Saldo Rekening, Format Cetak, dan unduh PDF
    $this->actingAs($perencanaan)
        ->get(route('pkp.keuangan.posisi.saldo-rekening', ['id' => $laporan->id]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('pkp/keuangan/posisi-keuangan/saldo-rekening')
            ->where('laporan_terpilih.kas_bank', 317_468_788)
            ->where('template_baru.kas_bank', 0)
            ->where('hak_akses.kelola', false)
        );

    $this->actingAs($perencanaan)
        ->get(route('pkp.keuangan.posisi.format-cetak', ['id' => $laporan->id]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('pkp/keuangan/posisi-keuangan/format-cetak')
            ->where('laporan.jumlah_saldo_dana', 321_057_879)
        );

    $this->actingAs($perencanaan)
        ->get(route('pkp.keuangan.posisi.pdf', $laporan->id))
        ->assertOk();

    // Perencanaan ditolak 403 saat mencoba menyimpan / memfinalkan / membuka kunci
    $this->actingAs($perencanaan)
        ->post(route('pkp.keuangan.posisi.simpan'), payloadPosisiKeuanganContoh(true))
        ->assertForbidden();

    // Staff keuangan ditolak 403 saat mencoba membuka kunci dokumen final
    $this->actingAs($keuangan)
        ->post(route('pkp.keuangan.posisi.buka-kunci', $laporan->id), [
            'alasan' => 'Coba buka kunci tanpa wewenang',
        ])
        ->assertForbidden();

    // Waka III berwenang membuka kunci
    $this->actingAs($waka3)
        ->post(route('pkp.keuangan.posisi.buka-kunci', $laporan->id), [
            'alasan' => 'Disetujui Waka III untuk koreksi akhir bulan',
        ])
        ->assertRedirect();

    expect($laporan->fresh()->status)->toBe(PosisiKeuanganLaporan::STATUS_DRAFT);
});
