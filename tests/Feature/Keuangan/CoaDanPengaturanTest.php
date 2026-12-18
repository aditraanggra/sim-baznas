<?php

use App\Actions\Keuangan\SimpanCoa;
use App\Actions\Keuangan\ToggleAktifCoa;
use App\Models\AuditLog;
use App\Models\Coa;
use App\Models\DanaKelompok;
use App\Models\KategoriAset;
use App\Models\KeuanganPengaturan;
use App\Models\RekeningBank;
use App\Models\SumberDana;
use App\Models\User;
use Database\Seeders\AsetMasterSeeder;
use Database\Seeders\BidangSeeder;
use Database\Seeders\CoaPsak109Seeder;
use Database\Seeders\MasterDanaSeeder;
use Database\Seeders\MasterOperasionalSeeder;
use Database\Seeders\PeranSeeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Validation\ValidationException;
use Inertia\Testing\AssertableInertia as Assert;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

beforeEach(function () {
    config()->set('sisfozis.fitur.akuntansi_psak109', true);

    $this->seed([
        PeranSeeder::class,
        BidangSeeder::class,
        MasterDanaSeeder::class,
        MasterOperasionalSeeder::class,
        AsetMasterSeeder::class,
        CoaPsak109Seeder::class,
    ]);
});

function buatXlsxCoaUji(array $baris, string $nama): UploadedFile
{
    $spreadsheet = new Spreadsheet;
    $sheet = $spreadsheet->getActiveSheet();
    foreach ($baris as $rowIdx => $cols) {
        foreach ($cols as $colIdx => $val) {
            $cell = Coordinate::stringFromColumnIndex($colIdx + 1).($rowIdx + 1);
            $sheet->setCellValueExplicit($cell, (string) $val, DataType::TYPE_STRING);
        }
    }

    $tmp = tempnam(sys_get_temp_dir(), 'coa').'.xlsx';
    (new Xlsx($spreadsheet))->save($tmp);

    return new UploadedFile(
        $tmp,
        $nama,
        'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        null,
        true,
    );
}

it('KEU-T01: seed COA PSAK 109 idempoten dan auto-link rekening bank, kategori aset, sumber dana, serta pengaturan cutover null', function () {
    $jumlahAwal = Coa::count();
    $this->seed(CoaPsak109Seeder::class);

    expect($jumlahAwal)->toBeGreaterThanOrEqual(60)
        ->and(Coa::count())->toBe($jumlahAwal);

    $pengaturan = KeuanganPengaturan::aktif();
    expect($pengaturan)->not->toBeNull()
        ->and($pengaturan->tanggal_cutover)->toBeNull()
        ->and($pengaturan->coaKasTunai?->kode)->toBe('1101.01')
        ->and($pengaturan->coaSelisihKasLebih?->kode)->toBe('4501.09')
        ->and($pengaturan->coaSelisihKasKurang?->kode)->toBe('5501.09');

    $rekZakat = RekeningBank::where('no_rekening', '0000000001')->firstOrFail();
    expect($rekZakat->coa?->kode)->toBe('1101.02');

    $katPeralatan = KategoriAset::where('kode', 'PRK')->firstOrFail();
    $katTanah = KategoriAset::where('kode', 'TNH')->firstOrFail();
    expect($katPeralatan->coa?->kode)->toBe('1201.01')
        ->and($katPeralatan->coaBebanPenyusutan?->kode)->toBe('5501.06')
        ->and($katPeralatan->coaAkumulasiPenyusutan?->kode)->toBe('1202.01')
        ->and($katTanah->coa?->kode)->toBe('1201.07')
        ->and($katTanah->coa_beban_penyusutan_id)->toBeNull();

    $sdZakatFitrah = SumberDana::where('kode', 'ZF')->firstOrFail();
    $sdDsklKurban = SumberDana::where('kode', 'KRB')->firstOrFail();
    $sdCsr = SumberDana::where('kode', 'CSR')->firstOrFail();
    expect($sdZakatFitrah->coaPenerimaan?->kode)->toBe('4101.01')
        ->and($sdZakatFitrah->coaHakAmil?->kode)->toBe('5101.99')
        ->and($sdDsklKurban->coaPenerimaan?->kode)->toBe('4301.02')
        ->and($sdDsklKurban->coaPenerimaan?->kelompok_psak)->toBe('infak')
        ->and($sdCsr->coaPenerimaan?->kelompok_psak)->toBe('infak');

    $coaNonhalal = Coa::where('kode', '3601')->firstOrFail();
    expect($coaNonhalal->kelompok_psak)->toBe('nonhalal');
});

it('KEU-T01: validasi hierarki COA menolak induk detail, menolak induk beranak jadi detail, dan menolak nonaktifkan akun sistem atau terpakai pemetaan', function () {
    $stafKeuangan = User::factory()->create()->assignRole(['keuangan', 'amil']);
    $this->actingAs($stafKeuangan);

    $akunDetail = Coa::where('kode', '1101.01')->firstOrFail();
    $simpan = app(SimpanCoa::class);

    expect(fn () => $simpan->jalankan([
        'kode' => '1101.01.01',
        'nama' => 'Sub Akun Tidak Sah',
        'parent_id' => $akunDetail->id,
        'tipe' => 'aset',
        'posisi_normal' => 'debit',
        'bisa_diposting' => true,
    ]))->toThrow(ValidationException::class);

    $akunInduk = Coa::where('kode', '1101')->firstOrFail();
    expect(fn () => $simpan->jalankan([
        'id' => $akunInduk->id,
        'kode' => $akunInduk->kode,
        'nama' => $akunInduk->nama,
        'parent_id' => $akunInduk->parent_id,
        'tipe' => $akunInduk->tipe,
        'posisi_normal' => $akunInduk->posisi_normal,
        'bisa_diposting' => true,
    ]))->toThrow(ValidationException::class);

    $toggle = app(ToggleAktifCoa::class);
    expect(fn () => $toggle->jalankan([
        'id' => $akunDetail->id,
        'aktif' => false,
    ]))->toThrow(ValidationException::class);

    $kelompokBank = DanaKelompok::where('kode', 'AMIL')->firstOrFail();
    $akunCustom = $simpan->jalankan([
        'kode' => '1101.88',
        'nama' => 'Bank Custom Pemetaan',
        'parent_id' => $akunInduk->id,
        'tipe' => 'aset',
        'posisi_normal' => 'debit',
        'dana_kelompok_id' => $kelompokBank->id,
        'bisa_diposting' => true,
    ]);

    $rek = RekeningBank::firstOrFail();
    $rek->update(['coa_id' => $akunCustom->id]);

    expect(fn () => $toggle->jalankan([
        'id' => $akunCustom->id,
        'aktif' => false,
    ]))->toThrow(ValidationException::class);
});

it('KEU-T01: tambah ubah dan nonaktifkan COA non-sistem menulis audit log serta memblokir forceDelete', function () {
    $kabagPkp = User::factory()->create()->assignRole(['kabag_pkp', 'amil']);
    $induk = Coa::where('kode', '5501')->firstOrFail();
    $kelompokAmil = DanaKelompok::where('kode', 'AMIL')->firstOrFail();

    $this->actingAs($kabagPkp)
        ->post(route('pkp.keuangan.coa.simpan'), [
            'kode' => '5501.15',
            'nama' => 'Beban Pelatihan Amil Lapangan',
            'parent_id' => $induk->id,
            'tipe' => 'penyaluran_beban',
            'posisi_normal' => 'debit',
            'dana_kelompok_id' => $kelompokAmil->id,
            'kategori_arus_kas' => 'operasi',
            'bisa_diposting' => true,
        ])
        ->assertRedirect();

    $coaBaru = Coa::where('kode', '5501.15')->firstOrFail();
    expect($coaBaru->level)->toBe(3)
        ->and($coaBaru->kelompok_psak)->toBe('amil')
        ->and($coaBaru->is_sistem)->toBeFalse()
        ->and(AuditLog::where('entitas_tipe', Coa::class)->where('entitas_id', $coaBaru->id)->where('aksi', 'buat')->exists())->toBeTrue();

    expect(fn () => $coaBaru->forceDelete())->toThrow(LogicException::class);

    $this->actingAs($kabagPkp)
        ->post(route('pkp.keuangan.coa.toggle-aktif', $coaBaru->id), [
            'aktif' => false,
            'alasan' => 'Digabung ke pos operasional kantor.',
        ])
        ->assertRedirect();

    expect($coaBaru->fresh()->aktif)->toBeFalse()
        ->and(AuditLog::where('entitas_tipe', Coa::class)->where('entitas_id', $coaBaru->id)->where('aksi', 'nonaktifkan')->exists())->toBeTrue();
});

it('KEU-T01: unduh template, pratinjau, dan impor excel COA berjalan idempoten tanpa menggandakan akun', function () {
    $stafKeuangan = User::factory()->create()->assignRole(['keuangan', 'amil']);

    $resTemplate = $this->actingAs($stafKeuangan)
        ->get(route('pkp.keuangan.coa.template-impor'))
        ->assertOk();
    $spreadsheet = IOFactory::load($resTemplate->getFile()->getPathname());
    expect($spreadsheet->getSheetCount())->toBe(2)
        ->and($spreadsheet->getSheet(0)->getTitle())->toBe('Template COA');

    $barisExcel = [
        ['kode', 'nama', 'kode_induk', 'tipe', 'sub_tipe', 'posisi_normal', 'kelompok_dana', 'kelompok_psak', 'kategori_arus_kas', 'bisa_diposting', 'urutan', 'keterangan'],
        ['1101.20', 'Bank Syariah Indonesia Pengumpulan', '1101', 'aset', 'bank', 'debit', 'ZAKAT', '', 'kas_setara_kas', 'ya', '90', 'Rekening baru'],
        ['5501.20', 'Beban Audit Eksternal KAP', '5501', 'penyaluran_beban', 'beban_operasional_amil', 'debit', 'AMIL', 'amil', 'operasi', 'ya', '780', 'Audit tahunan'],
    ];

    $file1 = buatXlsxCoaUji($barisExcel, 'coa-tambahan.xlsx');
    $resPratinjau1 = $this->actingAs($stafKeuangan)
        ->postJson(route('pkp.keuangan.coa.impor.pratinjau'), ['berkas' => $file1])
        ->assertOk();

    expect($resPratinjau1->json('ringkasan.baru'))->toBe(2)
        ->and($resPratinjau1->json('ringkasan.galat'))->toBe(0);

    $this->actingAs($stafKeuangan)
        ->post(route('pkp.keuangan.coa.impor.terapkan'), ['token' => $resPratinjau1->json('token')])
        ->assertRedirect();

    expect(Coa::where('kode', '1101.20')->exists())->toBeTrue()
        ->and(Coa::where('kode', '5501.20')->exists())->toBeTrue();

    // Impor ulang dengan nama diperbarui: harus bersifat perbarui idempoten
    $barisExcel[1][1] = 'Bank Syariah Indonesia Pengumpulan Zakat';
    $file2 = buatXlsxCoaUji($barisExcel, 'coa-tambahan-v2.xlsx');
    $resPratinjau2 = $this->actingAs($stafKeuangan)
        ->postJson(route('pkp.keuangan.coa.impor.pratinjau'), ['berkas' => $file2])
        ->assertOk();

    expect($resPratinjau2->json('ringkasan.baru'))->toBe(0)
        ->and($resPratinjau2->json('ringkasan.perbarui'))->toBe(2);

    $this->actingAs($stafKeuangan)
        ->post(route('pkp.keuangan.coa.impor.terapkan'), ['token' => $resPratinjau2->json('token')])
        ->assertRedirect();

    expect(Coa::where('kode', '1101.20')->count())->toBe(1)
        ->and(Coa::where('kode', '1101.20')->value('nama'))->toBe('Bank Syariah Indonesia Pengumpulan Zakat');
});

it('KEU-T01: menegakkan RBAC modul keuangan secara ketat pada rute dan Action', function () {
    $perencanaan = User::factory()->create()->assignRole(['perencanaan', 'amil']);
    $kabagPengumpulan = User::factory()->create()->assignRole(['kabag_pengumpulan', 'amil']);
    $pelayananMuzakki = User::factory()->create()->assignRole(['pelayanan_muzakki', 'amil']);
    $upz = User::factory()->create()->assignRole('upz');
    $keuangan = User::factory()->create()->assignRole(['keuangan', 'amil']);

    // Perencanaan & Kabag bidang lain: boleh lihat (read-only), dilarang kelola (403)
    $this->actingAs($perencanaan)
        ->get(route('pkp.keuangan.coa.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('pkp/keuangan/coa/index')
            ->where('akses.boleh_kelola', false));

    $this->actingAs($perencanaan)
        ->post(route('pkp.keuangan.coa.simpan'), ['kode' => '1101.77', 'nama' => 'Ditolak'])
        ->assertForbidden();

    $this->actingAs($kabagPengumpulan)
        ->get(route('pkp.keuangan.coa.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->where('akses.boleh_kelola', false));

    $this->actingAs($kabagPengumpulan)
        ->post(route('pkp.keuangan.pengaturan.simpan'), ['tanggal_cutover' => '2026-12-01'])
        ->assertForbidden();

    // Peran tanpa akses PKP/keuangan & UPZ eksternal ditolak 403 bahkan untuk GET
    $this->actingAs($pelayananMuzakki)->get(route('pkp.keuangan.coa.index'))->assertForbidden();
    $this->actingAs($upz)->get(route('pkp.keuangan.coa.index'))->assertForbidden();

    // Staf keuangan: boleh lihat dan kelola
    $this->actingAs($keuangan)
        ->get(route('pkp.keuangan.coa.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->where('akses.boleh_kelola', true));
});

it('KEU-T01: menyimpan tanggal cutover dan pemetaan COA rekening bank, kategori aset, dan sumber dana beserta audit log', function () {
    $stafKeuangan = User::factory()->create()->assignRole(['keuangan', 'amil']);
    $coaBankAmil = Coa::where('kode', '1101.05')->firstOrFail();
    $coaKasTunai = Coa::where('kode', '1101.01')->firstOrFail();
    $rek = RekeningBank::firstOrFail();
    $katAset = KategoriAset::where('kode', 'ELK')->firstOrFail();
    $sumberDana = SumberDana::where('kode', 'IFTT')->firstOrFail();

    $this->actingAs($stafKeuangan)
        ->post(route('pkp.keuangan.pengaturan.simpan'), [
            'tanggal_cutover' => '2026-12-01',
            'tahun_buku_aktif' => 2026,
            'coa_kas_tunai_id' => $coaKasTunai->id,
            'catatan' => 'Aktivasi cutover akuntansi PSAK 109 mulai 1 Desember 2026.',
            'pemetaan_rekening' => [
                ['id' => $rek->id, 'coa_id' => $coaBankAmil->id],
            ],
            'pemetaan_kategori_aset' => [
                [
                    'id' => $katAset->id,
                    'coa_id' => $katAset->coa_id,
                    'coa_beban_penyusutan_id' => $katAset->coa_beban_penyusutan_id,
                    'coa_akumulasi_penyusutan_id' => $katAset->coa_akumulasi_penyusutan_id,
                ],
            ],
            'pemetaan_sumber_dana' => [
                [
                    'id' => $sumberDana->id,
                    'coa_penerimaan_id' => $sumberDana->coa_penerimaan_id,
                    'coa_penyaluran_id' => $sumberDana->coa_penyaluran_id,
                    'coa_hak_amil_id' => $sumberDana->coa_hak_amil_id,
                ],
            ],
        ])
        ->assertRedirect();

    $pengaturan = KeuanganPengaturan::aktif();
    expect($pengaturan->tanggal_cutover?->toDateString())->toBe('2026-12-01')
        ->and($pengaturan->tahun_buku_aktif)->toBe(2026)
        ->and($rek->fresh()->coa_id)->toBe($coaBankAmil->id)
        ->and(AuditLog::where('entitas_tipe', KeuanganPengaturan::class)->exists())->toBeTrue()
        ->and(AuditLog::where('entitas_tipe', RekeningBank::class)->where('entitas_id', $rek->id)->exists())->toBeTrue();
});
