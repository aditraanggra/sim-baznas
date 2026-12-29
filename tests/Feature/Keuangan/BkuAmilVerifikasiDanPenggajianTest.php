<?php

use App\Models\AuditLog;
use App\Models\BkuNota;
use App\Models\BkuSlipGajiPegawai;
use App\Models\BkuVerifikasiData;
use App\Models\User;
use Database\Seeders\BidangSeeder;
use Database\Seeders\BkuAmilSeeder;
use Database\Seeders\PeranSeeder;
use Illuminate\Http\UploadedFile;
use Inertia\Testing\AssertableInertia as Assert;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

beforeEach(function () {
    $this->seed([
        PeranSeeder::class,
        BidangSeeder::class,
        BkuAmilSeeder::class,
    ]);
});

it('BKU-08: Verifikasi Data dan Slip Gaji dibatasi ketat hanya untuk keuangan, kabag_pkp, dan admin', function () {
    $boleh = [
        User::factory()->create()->assignRole(['keuangan', 'amil']),
        User::factory()->create()->assignRole(['kabag_pkp', 'amil']),
        User::factory()->create()->assignRole(['admin', 'amil']),
    ];

    $ditolak = [
        User::factory()->create()->assignRole(['perencanaan', 'amil']),
        User::factory()->create()->assignRole(['ketua', 'amil']),
        User::factory()->create()->assignRole(['waka_3', 'amil']),
        User::factory()->create()->assignRole(['kabag_pengumpulan', 'amil']),
        User::factory()->create()->assignRole(['upz']),
    ];

    foreach ($boleh as $u) {
        $this->actingAs($u)->get(route('pkp.keuangan.verifikasi.index'))->assertOk();
        $this->actingAs($u)->get(route('pkp.keuangan.slip-gaji.index'))->assertOk();
    }

    foreach ($ditolak as $u) {
        $this->actingAs($u)->get(route('pkp.keuangan.verifikasi.index'))->assertForbidden();
        $this->actingAs($u)->get(route('pkp.keuangan.slip-gaji.index'))->assertForbidden();
        $this->actingAs($u)->get(route('pkp.keuangan.slip-gaji.cetak'))->assertForbidden();
    }
});

it('BKU-09: Verifikasi Data mengimpor xlsx, melewati duplikat 5 kolom, mendukung edit desimal, template, dan cetak', function () {
    $keuangan = User::factory()->create()->assignRole(['keuangan', 'amil']);

    // Buat file xlsx uji memakai PhpSpreadsheet
    $spreadsheet = new Spreadsheet;
    $sheet = $spreadsheet->getActiveSheet();
    $sheet->fromArray([
        ['Tanggal', 'Pemohon', 'Penerima', 'Uraian', 'Kredit', 'Akun Keuangan', 'Jenis Dana', 'Program', 'Bidang', 'PM Orang', 'PM Lembaga', 'Histori Nominal', 'Keterangan'],
        ['2026-11-10', 'Ahmad', 'Penerima A', 'Bantuan sembako', 1250000.50, 'Penyaluran Zakat - Miskin', 'Zakat', 'Kemanusiaan', 'PENDISTRIBUSIAN', 4, '0', 0, 'Tahap 1'],
        ['2026-11-11', 'Budi', 'Penerima B', 'Operasional rapat', 350000, 'Beban Rapat', 'Amil', 'Administrasi Umum', 'PKP', 0, '0', 0, ''],
    ], null, 'A1');

    $tmpPath = tempnam(sys_get_temp_dir(), 'verif_').'.xlsx';
    (new Xlsx($spreadsheet))->save($tmpPath);

    $upload1 = new UploadedFile($tmpPath, 'verifikasi_nov.xlsx', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', null, true);
    $this->actingAs($keuangan)
        ->post(route('pkp.keuangan.verifikasi.unggah'), ['file' => $upload1])
        ->assertRedirect();

    expect(BkuVerifikasiData::count())->toBe(2);

    // Unggah ulang file yang sama -> duplikat 5 kolom harus dilewati (count tetap 2)
    $tmpPath2 = tempnam(sys_get_temp_dir(), 'verif2_').'.xlsx';
    (new Xlsx($spreadsheet))->save($tmpPath2);
    $upload2 = new UploadedFile($tmpPath2, 'verifikasi_nov_ulang.xlsx', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', null, true);

    $this->actingAs($keuangan)
        ->post(route('pkp.keuangan.verifikasi.unggah'), ['file' => $upload2])
        ->assertRedirect();

    expect(BkuVerifikasiData::count())->toBe(2);

    @unlink($tmpPath);
    @unlink($tmpPath2);

    $row = BkuVerifikasiData::where('pemohon', 'Ahmad')->firstOrFail();
    expect((float) $row->kredit)->toBe(1250000.5);

    // Halaman detail & ubah
    $this->actingAs($keuangan)
        ->get(route('pkp.keuangan.verifikasi.show', $row->id))
        ->assertOk();

    $this->actingAs($keuangan)
        ->put(route('pkp.keuangan.verifikasi.update', $row->id), [
            'tanggal' => '2026-11-10',
            'pemohon' => 'Ahmad Revisi',
            'penerima' => 'Penerima A',
            'uraian' => 'Bantuan sembako revisi',
            'kredit' => 1275000.75,
            'akun_keuangan' => 'Penyaluran Zakat - Miskin',
            'jenis_dana' => 'Zakat',
            'program' => 'Kemanusiaan',
            'bidang' => 'PENDISTRIBUSIAN',
            'pm_orang' => 5,
            'pm_lembaga' => '0',
            'histori_nominal' => 0,
        ])
        ->assertRedirect();

    expect($row->fresh()->pemohon)->toBe('Ahmad Revisi')
        ->and((float) $row->fresh()->kredit)->toBe(1275000.75)
        ->and(AuditLog::where('entitas_tipe', BkuVerifikasiData::class)->where('entitas_id', $row->id)->where('aksi', 'ubah')->exists())->toBeTrue();

    // Template & Cetak PDF
    $this->actingAs($keuangan)->get(route('pkp.keuangan.verifikasi.template'))->assertOk();
    $this->actingAs($keuangan)
        ->get(route('pkp.keuangan.verifikasi.cetak'))
        ->assertOk()
        ->assertSee('LAPORAN DATA TERVERIFIKASI')
        ->assertSee('Ahmad Revisi');

    // Soft delete
    $this->actingAs($keuangan)
        ->delete(route('pkp.keuangan.verifikasi.hapus-massal'), ['ids' => [$row->id]])
        ->assertRedirect();
    expect(BkuVerifikasiData::withTrashed()->find($row->id)->trashed())->toBeTrue();
});

it('BKU-10: Slip Gaji memuat 23 pegawai seed, auto-save koperasi & tanggal, buat/hapus periode, serta cetak F4 3-kolom', function () {
    $keuangan = User::factory()->create()->assignRole(['keuangan', 'amil']);

    // Idempoten seed -> tepat 23 pegawai untuk 2026-11
    $this->seed(BkuAmilSeeder::class);
    expect(BkuSlipGajiPegawai::where('periode', '2026-11')->count())->toBe(23);

    $this->actingAs($keuangan)
        ->get(route('pkp.keuangan.slip-gaji.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('pkp/keuangan/slip-gaji/index')
            ->where('periode', '2026-11')
            ->has('pegawai', 23)
        );

    $pegawai = BkuSlipGajiPegawai::where('periode', '2026-11')->orderBy('urut')->firstOrFail();
    $diterimaAwal = $pegawai->hitungRingkasan()['diterima'];

    // Inline PATCH koperasi
    $this->actingAs($keuangan)
        ->patchJson(route('pkp.keuangan.slip-gaji.pegawai.koperasi', $pegawai->id), ['koperasi' => 150_000])
        ->assertOk()
        ->assertJsonPath('success', true)
        ->assertJsonPath('koperasi', 150000);

    expect((float) $pegawai->fresh()->koperasi)->toBe(150_000.0)
        ->and($pegawai->fresh()->hitungRingkasan()['diterima'])->toBe(round($diterimaAwal - 150_000 + (float) $pegawai->koperasi, 6));

    // Auto-save tanggal slip
    $this->actingAs($keuangan)
        ->postJson(route('pkp.keuangan.slip-gaji.tanggal'), ['periode' => '2026-11', 'tanggal' => '2026-11-28'])
        ->assertOk()
        ->assertJsonPath('tanggal', '2026-11-28');

    // Tidak boleh hapus satu-satunya periode
    $this->actingAs($keuangan)
        ->delete(route('pkp.keuangan.slip-gaji.periode.hapus'), ['periode' => '2026-11'])
        ->assertSessionHasErrors('periode');

    // Buat periode baru 2026-12 tanpa salin koperasi
    $this->actingAs($keuangan)
        ->post(route('pkp.keuangan.slip-gaji.periode.buat'), [
            'periode' => '2026-12',
            'sumber' => '2026-11',
            'salin_koperasi' => false,
        ])
        ->assertRedirect();

    expect(BkuSlipGajiPegawai::where('periode', '2026-12')->count())->toBe(23)
        ->and((float) BkuSlipGajiPegawai::where('periode', '2026-12')->sum('koperasi'))->toBe(0.0);

    // Cetak F4 (3 slip per lembar)
    $this->actingAs($keuangan)
        ->get(route('pkp.keuangan.slip-gaji.cetak', ['periode' => '2026-11']))
        ->assertOk()
        ->assertSee('SLIP GAJI')
        ->assertSee('Deri Choliludin')
        ->assertSee('Pembiayaan BJBS');

    // Hapus periode 2026-12 sekarang diperbolehkan
    $this->actingAs($keuangan)
        ->delete(route('pkp.keuangan.slip-gaji.periode.hapus'), ['periode' => '2026-12'])
        ->assertRedirect();

    expect(BkuSlipGajiPegawai::where('periode', '2026-12')->count())->toBe(0);
});

it('BKU-11: Nota Gaji, Nota Mamin, dan Nota Pendamping mendukung CRUD 2-desimal, soft delete, dan layout cetak khusus Pendamping', function () {
    $keuangan = User::factory()->create()->assignRole(['keuangan', 'amil']);

    // Nota Gaji dengan harga 2 desimal
    $this->actingAs($keuangan)
        ->post(route('pkp.keuangan.nota.store', ['jenis' => 'gaji']), [
            'tanggal' => '2026-11-25',
            'nama' => 'Nadya Hardiyanti',
            'jabatan' => 'Pelaksana',
            'divisi' => 'PKP',
            'asnaf' => 'Amil',
            'kegiatan' => 'Honorarium Pimpinan dan Amil Pelaksana bulan November 2026',
            'waktu' => 'Rabu, 25 November 2026',
            'sumber_dana' => 'Amil',
            'items' => [
                ['nama_perkiraan' => 'Pimpinan', 'harga_satuan' => 10_000_000.50, 'jumlah' => 1, 'satuan' => 'Paket'],
                ['nama_perkiraan' => 'Pelaksana', 'harga_satuan' => 25_000_000.25, 'jumlah' => 1, 'satuan' => 'Paket'],
            ],
        ])
        ->assertRedirect();

    $notaGaji = BkuNota::where('jenis', 'gaji')->with('items')->firstOrFail();
    expect((float) $notaGaji->total)->toBe(35_000_000.75)
        ->and($notaGaji->items)->toHaveCount(2);

    // Nota Pendamping
    $this->actingAs($keuangan)
        ->post(route('pkp.keuangan.nota.store', ['jenis' => 'pendamping']), [
            'tanggal' => '2026-11-25',
            'nama' => 'Nadya Hardiyanti',
            'jabatan' => 'Pelaksana',
            'divisi' => 'PKP',
            'asnaf' => 'Fisabilillah',
            'kegiatan' => 'Operasional Pendampingan Program BAZNAS bulan Oktober 2026',
            'waktu' => 'Rabu, 25 November 2026',
            'sumber_dana' => 'Zakat',
            'items' => [
                ['nama_perkiraan' => 'Pendamping', 'harga_satuan' => 5_000_000, 'jumlah' => 2, 'satuan' => 'Paket'],
            ],
        ])
        ->assertRedirect();

    $notaPendamping = BkuNota::where('jenis', 'pendamping')->firstOrFail();
    expect((float) $notaPendamping->total)->toBe(10_000_000.0);

    // Cek cetak Nota Gaji (tanpa colgroup pendamping, aju 25%) vs Nota Pendamping (23%/30%/22%/25%)
    $this->actingAs($keuangan)
        ->get(route('pkp.keuangan.nota.cetak', ['jenis' => 'gaji', 'nota' => $notaGaji->id]))
        ->assertOk()
        ->assertSee('FORM PENGAJUAN PERMOHONAN DANA')
        ->assertSee('width: 25%', false)
        ->assertDontSee('width:23%', false);

    $this->actingAs($keuangan)
        ->get(route('pkp.keuangan.nota.cetak', ['jenis' => 'pendamping', 'nota' => $notaPendamping->id]))
        ->assertOk()
        ->assertSee('width:23%', false)
        ->assertSee('width:30%', false)
        ->assertSee('width:22%', false);

    // Soft delete massal
    $this->actingAs($keuangan)
        ->delete(route('pkp.keuangan.nota.hapus-massal', ['jenis' => 'gaji']), ['ids' => [$notaGaji->id]])
        ->assertRedirect();
    expect(BkuNota::withTrashed()->find($notaGaji->id)->trashed())->toBeTrue();
});
