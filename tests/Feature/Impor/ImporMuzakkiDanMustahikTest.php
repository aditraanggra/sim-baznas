<?php

use App\Models\AuditLog;
use App\Models\Desa;
use App\Models\ImportJob;
use App\Models\Kabupaten;
use App\Models\Kecamatan;
use App\Models\Mustahik;
use App\Models\Muzakki;
use App\Models\User;
use Database\Seeders\BidangSeeder;
use Database\Seeders\MasterDanaSeeder;
use Database\Seeders\PeranSeeder;
use Database\Seeders\WilayahSeeder;
use Illuminate\Http\UploadedFile;
use Inertia\Testing\AssertableInertia as Assert;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

beforeEach(function () {
    $this->seed([
        PeranSeeder::class,
        BidangSeeder::class,
        WilayahSeeder::class,
        MasterDanaSeeder::class,
    ]);
});

function buatXlsxUji(array $baris, string $nama): UploadedFile
{
    $spreadsheet = new Spreadsheet;
    $sheet = $spreadsheet->getActiveSheet();
    foreach ($baris as $rowIdx => $cols) {
        foreach ($cols as $colIdx => $val) {
            $cell = Coordinate::stringFromColumnIndex($colIdx + 1).($rowIdx + 1);
            $sheet->setCellValueExplicit($cell, (string) $val, DataType::TYPE_STRING);
        }
    }

    $tmp = tempnam(sys_get_temp_dir(), 'imp').'.xlsx';
    (new Xlsx($spreadsheet))->save($tmp);

    return new UploadedFile(
        $tmp,
        $nama,
        'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        null,
        true,
    );
}

it('mengunduh template excel multi-sheet untuk muzakki, mustahik, dan dari pengaturan', function () {
    $petugasPengumpulan = User::factory()->create()->assignRole(['pelayanan_muzakki', 'amil']);
    $petugasDistribusi = User::factory()->create()->assignRole(['pelayanan_mustahik', 'amil']);
    $admin = User::factory()->create([
        'two_factor_secret' => 'JBSWY3DPEHPK3PXP',
        'two_factor_confirmed_at' => now(),
    ])->assignRole(['admin', 'amil']);

    $resMuzakki = $this->actingAs($petugasPengumpulan)
        ->get(route('pengumpulan.muzakki.impor.template'))
        ->assertOk();
    $spreadsheetMuzakki = IOFactory::load($resMuzakki->getFile()->getPathname());
    expect($spreadsheetMuzakki->getSheetCount())->toBe(2)
        ->and($spreadsheetMuzakki->getSheet(0)->getTitle())->toBe('Template Muzakki')
        ->and($spreadsheetMuzakki->getSheet(1)->getTitle())->toBe('Panduan & Referensi');

    $resMustahik = $this->actingAs($petugasDistribusi)
        ->get(route('distribusi.mustahik.impor.template'))
        ->assertOk();
    $spreadsheetMustahik = IOFactory::load($resMustahik->getFile()->getPathname());
    expect($spreadsheetMustahik->getSheetCount())->toBe(2)
        ->and($spreadsheetMustahik->getSheet(0)->getTitle())->toBe('Template Penerima Manfaat')
        ->and($spreadsheetMustahik->getSheet(1)->getTitle())->toBe('Panduan & Referensi');

    $this->actingAs($admin)
        ->get(route('pengaturan.impor.template', 'muzakki'))
        ->assertOk();
    $this->actingAs($admin)
        ->get(route('pengaturan.impor.template', 'mustahik'))
        ->assertOk();
});

it('menegakkan RBAC impor muzakki dan penerima manfaat', function () {
    $stafDist = User::factory()->create()->assignRole(['staf_pendistribusian', 'amil']);
    $pelayananMuzakki = User::factory()->create()->assignRole(['pelayanan_muzakki', 'amil']);
    $amilBiasa = User::factory()->create()->assignRole('amil');

    $this->actingAs($stafDist)
        ->get(route('pengumpulan.muzakki.impor.index'))
        ->assertForbidden();

    $this->actingAs($pelayananMuzakki)
        ->get(route('distribusi.mustahik.impor.index'))
        ->assertForbidden();

    $this->actingAs($amilBiasa)
        ->get(route('distribusi.mustahik.impor.index'))
        ->assertForbidden();

    $this->actingAs($pelayananMuzakki)
        ->get(route('pengumpulan.muzakki.impor.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $p) => $p->component('pengumpulan/muzakki/impor'));

    $this->actingAs($stafDist)
        ->get(route('distribusi.mustahik.impor.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $p) => $p->component('distribusi/mustahik/impor'));
});

it('mempratinjau dan mengimpor muzakki 2 langkah secara idempoten dengan validasi desa kembar antar kecamatan', function () {
    $petugas = User::factory()->create()->assignRole(['pelayanan_muzakki', 'amil']);
    $this->actingAs($petugas);

    $kabupaten = Kabupaten::firstOrFail();
    $kecA = Kecamatan::create(['kabupaten_id' => $kabupaten->id, 'kode' => 'KEC-UJI-A', 'nama' => 'Kecamatan Uji Satu', 'aktif' => true]);
    $kecB = Kecamatan::create(['kabupaten_id' => $kabupaten->id, 'kode' => 'KEC-UJI-B', 'nama' => 'Kecamatan Uji Dua', 'aktif' => true]);
    Desa::create(['kecamatan_id' => $kecA->id, 'kode' => 'DES-UJI-A', 'nama' => 'Sukamaju Uji', 'aktif' => true]);
    $desaB = Desa::create(['kecamatan_id' => $kecB->id, 'kode' => 'DES-UJI-B', 'nama' => 'Sukamaju Uji', 'aktif' => true]);

    $berkas = buatXlsxUji([
        ['kode', 'npwz', 'jenis', 'nama', 'jenis_kelamin', 'nik', 'npwp', 'telepon', 'email', 'kecamatan', 'desa', 'alamat'],
        ['MZK-2STEP-01', '3203990001', 'perorangan', 'H. Ridwan Awal', 'L', '3203011205800099', '', '081299990001', 'ridwan@uji.id', $kecB->nama, $desaB->nama, 'Kp. Cianjur'],
        ['MZK-2STEP-02', '3203990002', 'perorangan', 'Desa Ambigu', 'L', '', '', '', '', '', 'Sukamaju Uji', 'Kp. Ambigu'],
        ['MZK-2STEP-03', '', 'perorangan', 'NIK Salah', 'P', '12345', '', '', '', '', '', ''],
    ], 'impor-muzakki.xlsx');

    $pratinjau = $this->postJson(route('pengumpulan.muzakki.impor.pratinjau'), ['berkas' => $berkas])
        ->assertOk()
        ->json();

    expect($pratinjau['ringkasan']['total_baris'])->toBe(3)
        ->and($pratinjau['ringkasan']['baru'])->toBe(1)
        ->and($pratinjau['ringkasan']['galat'])->toBe(2)
        ->and($pratinjau['baris'][0]['aksi'])->toBe('baru')
        ->and($pratinjau['baris'][1]['aksi'])->toBe('galat')
        ->and(implode(' ', $pratinjau['baris'][1]['galat']))->toContain('lebih dari satu kecamatan')
        ->and(Muzakki::where('kode', 'MZK-2STEP-01')->exists())->toBeFalse();

    $this->post(route('pengumpulan.muzakki.impor.terapkan'), ['token' => $pratinjau['token']])
        ->assertRedirect(route('pengumpulan.muzakki.impor.index'));

    $tersimpan = Muzakki::where('kode', 'MZK-2STEP-01')->firstOrFail();
    expect($tersimpan->nama)->toBe('H. Ridwan Awal')
        ->and($tersimpan->kecamatan_id)->toBe($kecB->id)
        ->and($tersimpan->desa_id)->toBe($desaB->id)
        ->and(Muzakki::where('kode', 'MZK-2STEP-02')->exists())->toBeFalse()
        ->and(AuditLog::where('aksi', 'impor')->where('entitas_tipe', ImportJob::class)->exists())->toBeTrue();

    $job = ImportJob::where('jenis', 'muzakki')->latest('id')->firstOrFail();
    expect($job->baris_sukses)->toBe(1)->and($job->baris_gagal)->toBe(2);

    // Impor ulang dengan kode & NPWZ yang sama -> terdeteksi 'perbarui' dan tidak menggandakan record.
    $berkasUlang = buatXlsxUji([
        ['kode', 'npwz', 'jenis', 'nama', 'jenis_kelamin', 'nik', 'npwp', 'telepon', 'email', 'kecamatan', 'desa', 'alamat'],
        ['MZK-2STEP-01', '3203990001', 'perorangan', 'H. Ridwan Pembaruan', 'L', '3203011205800099', '', '081299990001', 'ridwan@uji.id', $kecB->nama, $desaB->nama, 'Kp. Baru'],
    ], 'impor-muzakki-ulang.xlsx');

    $pratinjauUlang = $this->postJson(route('pengumpulan.muzakki.impor.pratinjau'), ['berkas' => $berkasUlang])
        ->assertOk()
        ->json();

    expect($pratinjauUlang['ringkasan']['perbarui'])->toBe(1)
        ->and($pratinjauUlang['baris'][0]['aksi'])->toBe('perbarui');

    $this->post(route('pengumpulan.muzakki.impor.terapkan'), ['token' => $pratinjauUlang['token']])
        ->assertRedirect(route('pengumpulan.muzakki.impor.index'));

    expect(Muzakki::where('kode', 'MZK-2STEP-01')->count())->toBe(1)
        ->and(Muzakki::where('kode', 'MZK-2STEP-01')->firstOrFail()->nama)->toBe('H. Ridwan Pembaruan');
});

it('mempratinjau dan mengimpor penerima manfaat 2 langkah dengan asnaf, mata pencaharian, dan wilayah akurat', function () {
    $petugas = User::factory()->create()->assignRole(['pelayanan_mustahik', 'amil']);
    $this->actingAs($petugas);

    $desa = Desa::with('kecamatan')->firstOrFail();

    $berkas = buatXlsxUji([
        ['kode', 'jenis', 'nama', 'nik', 'telepon', 'kecamatan', 'desa', 'alamat', 'penanggung_jawab', 'mata_pencaharian', 'asnaf'],
        ['MST-2STEP-01', 'perorangan', 'Ibu Aisyah', '3203014405850088', '081377778888', $desa->kecamatan->nama, $desa->nama, 'Kp. Melati', '', 'Pedagang', 'FAKIR,MISKIN'],
        ['MST-2STEP-02', 'perorangan', 'Pak Ujang', '3203010101750077', '081377779999', $desa->kecamatan->nama, $desa->nama, 'Kp. Mawar', '', 'Tukang Jahit Keliling', 'MISKIN'],
        ['MST-2STEP-03', 'perorangan', 'Asnaf Salah', '', '', '', '', '', '', '', 'ASNAF_KHAYALAN'],
    ], 'impor-mustahik.xlsx');

    $pratinjau = $this->postJson(route('distribusi.mustahik.impor.pratinjau'), ['berkas' => $berkas])
        ->assertOk()
        ->json();

    expect($pratinjau['ringkasan']['total_baris'])->toBe(3)
        ->and($pratinjau['ringkasan']['baru'])->toBe(2)
        ->and($pratinjau['ringkasan']['galat'])->toBe(1)
        ->and($pratinjau['baris'][2]['aksi'])->toBe('galat');

    $this->post(route('distribusi.mustahik.impor.terapkan'), ['token' => $pratinjau['token']])
        ->assertRedirect(route('distribusi.mustahik.impor.index'));

    $pm1 = Mustahik::where('kode', 'MST-2STEP-01')->firstOrFail();
    $pm2 = Mustahik::where('kode', 'MST-2STEP-02')->firstOrFail();

    expect($pm1->mata_pencaharian)->toBe('Pedagang')
        ->and($pm1->mata_pencaharian_lainnya)->toBeNull()
        ->and($pm1->asnaf()->count())->toBe(2)
        ->and($pm2->mata_pencaharian)->toBe('Lainnya')
        ->and($pm2->mata_pencaharian_lainnya)->toBe('Tukang Jahit Keliling')
        ->and(Mustahik::where('kode', 'MST-2STEP-03')->exists())->toBeFalse();
});
