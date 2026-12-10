<?php

use App\Actions\Distribusi\BuatPermohonan;
use App\Actions\Distribusi\SimpanMustahik;
use App\Actions\Distribusi\SimpanPemohon;
use App\Exports\TemplateImporMustahikExport;
use App\Exports\TemplatePenerimaManfaatExport;
use App\Models\AuditLog;
use App\Models\BentukBantuan;
use App\Models\Desa;
use App\Models\JenisDana;
use App\Models\Kecamatan;
use App\Models\Kegiatan;
use App\Models\MetodeBayar;
use App\Models\Mustahik;
use App\Models\Pemohon;
use App\Models\Penyaluran;
use App\Models\PenyaluranItem;
use App\Models\Permohonan;
use App\Models\Program;
use App\Models\SumberDana;
use App\Models\User;
use App\Services\Distribusi\PenerimaManfaatService;
use App\Services\IdentitasPribadiService;
use Database\Seeders\BidangSeeder;
use Database\Seeders\MasterDanaSeeder;
use Database\Seeders\MasterOperasionalSeeder;
use Database\Seeders\PeranSeeder;
use Database\Seeders\WilayahSeeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Validation\ValidationException;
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
        MasterOperasionalSeeder::class,
    ]);
});

function buatUserPeranDistribusi(string ...$roles): User
{
    $user = User::factory()->create(['status' => 'aktif']);
    $user->assignRole($roles);

    return $user;
}

function buatFileExcelUji(array $baris, string $nama = 'uji.xlsx'): UploadedFile
{
    $spreadsheet = new Spreadsheet;
    $sheet = $spreadsheet->getActiveSheet();

    foreach ($baris as $rowIdx => $cols) {
        foreach ($cols as $colIdx => $val) {
            $cell = Coordinate::stringFromColumnIndex($colIdx + 1).($rowIdx + 1);
            $sheet->setCellValueExplicit($cell, (string) $val, DataType::TYPE_STRING);
        }
    }

    $tmp = tempnam(sys_get_temp_dir(), 'penyesuaian').'.xlsx';
    (new Xlsx($spreadsheet))->save($tmp);

    return new UploadedFile($tmp, $nama, 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', null, true);
}

it('Poin 2 & 15: pesan validasi memakai Bahasa Indonesia (bukan key validation.*) dan menolak telepon berhuruf/bersimbol', function () {
    app()->setLocale('id');

    $validator = validator(
        ['nama' => 'AB', 'nik' => '123', 'telepon' => '0812-abc'],
        ['nama' => ['required', 'string', 'min:5'], 'nik' => ['digits:16'], 'telepon' => ['regex:/^[0-9]+$/']],
    );

    expect($validator->fails())->toBeTrue();
    $semuaPesan = $validator->errors()->all();

    foreach ($semuaPesan as $pesan) {
        expect($pesan)->not->toStartWith('validation.');
    }

    expect($validator->errors()->first('nama'))->toContain('minimal 5 karakter')
        ->and($validator->errors()->first('nik'))->toContain('16 digit');

    $petugas = buatUserPeranDistribusi('pelayanan_mustahik', 'amil');

    $this->actingAs($petugas)
        ->post(route('distribusi.pemohon.store'), [
            'jenis' => 'perorangan',
            'nama' => 'Pak Ahmad',
            'telepon' => '0812-3456-ABC',
        ])
        ->assertSessionHasErrors('telepon');

    $errors = session('errors')->getBag('default')->get('telepon');
    expect($errors[0] ?? '')->not->toStartWith('validation.');
});

it('Poin 1: laporan pendistribusian mendukung filter dropdown Jenis Dana pada halaman, PDF, dan Excel', function () {
    $petugas = buatUserPeranDistribusi('kabag_pendis_pendag', 'amil');
    $this->actingAs($petugas);

    $zakat = JenisDana::where('kode', 'ZAKAT')->firstOrFail();
    $infak = JenisDana::where('kode', 'INFAK')->firstOrFail();
    $sdZakat = SumberDana::where('jenis_dana_id', $zakat->id)->firstOrFail();
    $sdInfak = SumberDana::where('jenis_dana_id', $infak->id)->firstOrFail();
    $program = Program::firstOrFail();
    $desa = Desa::firstOrFail();
    $metode = MetodeBayar::firstOrFail();
    $bentuk = BentukBantuan::firstOrFail();

    $mZakat = Mustahik::create([
        'kode' => 'MST-ZKT-001',
        'jenis' => 'perorangan',
        'nama' => 'Mustahik Zakat',
        'desa_id' => $desa->id,
        'kecamatan_id' => $desa->kecamatan_id,
        'status_verifikasi' => 'terverifikasi',
        'aktif' => true,
        'created_by' => $petugas->id,
    ]);
    $mInfak = Mustahik::create([
        'kode' => 'MST-INF-001',
        'jenis' => 'perorangan',
        'nama' => 'Mustahik Infak',
        'desa_id' => $desa->id,
        'kecamatan_id' => $desa->kecamatan_id,
        'status_verifikasi' => 'terverifikasi',
        'aktif' => true,
        'created_by' => $petugas->id,
    ]);

    $pZakat = Penyaluran::create([
        'nomor' => 'PNY-ZKT-001',
        'tanggal' => now()->toDateString(),
        'status' => 'dicairkan',
        'mustahik_id' => $mZakat->id,
        'program_id' => $program->id,
        'sub_bidang' => $program->sub_bidang ?? 'pendistribusian',
        'metode_bayar_id' => $metode->id,
        'petugas_id' => $petugas->id,
        'dicairkan_oleh' => $petugas->id,
        'dicairkan_at' => now(),
        'created_by' => $petugas->id,
    ]);
    PenyaluranItem::create([
        'penyaluran_id' => $pZakat->id,
        'sumber_dana_id' => $sdZakat->id,
        'bentuk_bantuan_id' => $bentuk->id,
        'kuantitas' => 1,
        'satuan' => 'paket',
        'jumlah' => 1_000_000,
        'created_by' => $petugas->id,
    ]);

    $pInfak = Penyaluran::create([
        'nomor' => 'PNY-INF-001',
        'tanggal' => now()->toDateString(),
        'status' => 'dicairkan',
        'mustahik_id' => $mInfak->id,
        'program_id' => $program->id,
        'sub_bidang' => $program->sub_bidang ?? 'pendistribusian',
        'metode_bayar_id' => $metode->id,
        'petugas_id' => $petugas->id,
        'dicairkan_oleh' => $petugas->id,
        'dicairkan_at' => now(),
        'created_by' => $petugas->id,
    ]);
    PenyaluranItem::create([
        'penyaluran_id' => $pInfak->id,
        'sumber_dana_id' => $sdInfak->id,
        'bentuk_bantuan_id' => $bentuk->id,
        'kuantitas' => 1,
        'satuan' => 'paket',
        'jumlah' => 2_500_000,
        'created_by' => $petugas->id,
    ]);

    $this->get(route('distribusi.laporan.index', ['jenis_dana_id' => $zakat->id]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('filter.jenis_dana_id', (string) $zakat->id)
            ->has('jenis_dana_list')
            ->where('laporan.total_nominal', 1_000_000)
            ->has('laporan.baris', 1)
            ->where('laporan.baris.0.mustahik', 'Mustahik Zakat'));

    $pdfResp = $this->get(route('distribusi.laporan.pdf', ['jenis_dana_id' => $zakat->id]))
        ->assertOk();
    expect($pdfResp->headers->get('content-type'))->toContain('pdf');

    $this->get(route('distribusi.laporan.excel', ['jenis_dana_id' => $zakat->id]))
        ->assertOk();
});

it('Poin 4, 5, 6, 13 & 15: master Data Pemohon mendukung perorangan, lembaga beserta Ketua/PJ terenkripsi, dan kegiatan_baznas', function () {
    $petugas = buatUserPeranDistribusi('pelayanan_mustahik', 'amil');
    $amilPelaksana = buatUserPeranDistribusi('staf_pendistribusian', 'amil');
    $this->actingAs($petugas);

    $desaLembaga = Desa::firstOrFail();
    $kecamatanLembaga = Kecamatan::findOrFail($desaLembaga->kecamatan_id);
    $desaPj = Desa::orderByDesc('id')->firstOrFail();
    $kecamatanPj = Kecamatan::findOrFail($desaPj->kecamatan_id);

    $this->post(route('distribusi.pemohon.store'), [
        'jenis' => 'lembaga',
        'nama' => 'Yayasan Cahaya Umat',
        'telepon' => '081234567890',
        'hubungan' => 'Pengurus Lembaga',
        'alamat' => 'Jl. Aria Wiratanudatar No. 10',
        'kecamatan_id' => $kecamatanLembaga->id,
        'desa_id' => $desaLembaga->id,
        'penanggung_jawab' => 'H. Abdullah',
        'nik_pj' => '3203011205750009',
        'jenis_kelamin_pj' => 'L',
        'alamat_pj' => 'Kp. Bojong Herang RT 01/02',
        'kecamatan_pj_id' => $kecamatanPj->id,
        'desa_pj_id' => $desaPj->id,
    ])->assertRedirect();

    $pemohonLembaga = Pemohon::where('nama', 'Yayasan Cahaya Umat')->firstOrFail();
    $identitas = app(IdentitasPribadiService::class);

    expect($pemohonLembaga->kode)->toStartWith('PMH-')
        ->and($pemohonLembaga->kecamatan_id)->toBe($kecamatanLembaga->id)
        ->and($pemohonLembaga->desa_id)->toBe($desaLembaga->id)
        ->and($pemohonLembaga->penanggung_jawab)->toBe('H. Abdullah')
        ->and($identitas->dekripsi($pemohonLembaga->nik_pj_encrypted))->toBe('3203011205750009')
        ->and($pemohonLembaga->nik_pj_masked)->not->toBeNull()
        ->and($pemohonLembaga->jenis_kelamin_pj)->toBe('L')
        ->and($pemohonLembaga->alamat_pj)->toBe('Kp. Bojong Herang RT 01/02')
        ->and($pemohonLembaga->kecamatan_pj_id)->toBe($kecamatanPj->id)
        ->and($pemohonLembaga->desa_pj_id)->toBe($desaPj->id);

    expect(AuditLog::where('entitas_tipe', Pemohon::class)->where('entitas_id', $pemohonLembaga->id)->count())->toBeGreaterThanOrEqual(1);

    $this->post(route('distribusi.pemohon.store'), [
        'jenis' => 'kegiatan_baznas',
        'user_id' => $amilPelaksana->id,
    ])->assertRedirect();

    $pemohonBaznas = Pemohon::where('jenis', 'kegiatan_baznas')->where('user_id', $amilPelaksana->id)->firstOrFail();
    expect($pemohonBaznas->nama)->toBe($amilPelaksana->name)
        ->and($pemohonBaznas->telepon)->toBeNull()
        ->and($pemohonBaznas->alamat)->toBeNull();

    $this->get(route('distribusi.pemohon.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->has('pemohon.data', 2)
            ->has('kecamatan_list')
            ->has('desa_list')
            ->has('amil_list'));

    expect(fn () => app(SimpanPemohon::class)->jalankan([
        'jenis' => 'perorangan',
        'nama' => 'Nomor Salah',
        'telepon' => '0812-0000',
    ]))->toThrow(ValidationException::class);
});

it('Poin 7, 8, 9, 11, 12, 13 & 14: permohonan mengunci No. Agenda digit-only, menghitung Jumlah PM otomatis, mendukung multi-PM manual, PM Lembaga, dan Alamat Domisili/Usaha', function () {
    $petugas = buatUserPeranDistribusi('pelayanan_mustahik', 'amil');
    $amilPengaju = buatUserPeranDistribusi('staf_pendayagunaan', 'amil');
    $this->actingAs($petugas);

    $program = Program::firstOrFail();
    $desa = Desa::firstOrFail();
    $desaPj = Desa::orderByDesc('id')->firstOrFail();

    $this->post(route('distribusi.permohonan.store'), [
        'no_agenda' => 'PALSU-9999',
        'jumlah_pm' => 77,
        'jenis_pemohon' => 'kegiatan_baznas',
        'pemohon_user_id' => $amilPengaju->id,
        'program_id' => $program->id,
        'perihal' => 'Program Baznas Multi Penerima',
        'nominal_diajukan' => 3_500_000,
        'penerima_manfaat' => [
            [
                'jenis' => 'perorangan',
                'nama' => 'Pak Hendra',
                'nik' => '3203010101800001',
                'telepon' => '081211112222',
                'alamat' => 'Jl. KTP No. 1',
                'alamat_domisili' => 'Kp. Domisili Saat Ini RT 04/05',
                'alamat_usaha' => 'Pasar Muka Blok C-12',
                'desa_id' => $desa->id,
                'kecamatan_id' => $desa->kecamatan_id,
            ],
            [
                'jenis' => 'lembaga',
                'nama' => 'TPQ Al-Barokah',
                'telepon' => '085322223333',
                'alamat' => 'Jl. Lembaga No. 9',
                'alamat_domisili' => 'Jl. Lembaga Operasional No. 9B',
                'desa_id' => $desa->id,
                'kecamatan_id' => $desa->kecamatan_id,
                'penanggung_jawab' => 'Ibu Halimah',
                'nik_pj' => '3203015506880002',
                'jenis_kelamin_pj' => 'P',
                'alamat_pj' => 'Kp. Ketua Lembaga RT 02/01',
                'kecamatan_pj_id' => $desaPj->kecamatan_id,
                'desa_pj_id' => $desaPj->id,
            ],
        ],
    ])->assertRedirect();

    $permohonan1 = Permohonan::with(['penerimaManfaat.mustahik', 'pemohon'])->latest('id')->firstOrFail();
    $identitas = app(IdentitasPribadiService::class);

    expect($permohonan1->nomor)->toBe('0001')
        ->and($permohonan1->jumlah_pm)->toBe(2)
        ->and($permohonan1->jenis_pemohon)->toBe('kegiatan_baznas')
        ->and($permohonan1->pemohon_user_id)->toBe($amilPengaju->id)
        ->and($permohonan1->pemohon_id)->not->toBeNull()
        ->and($permohonan1->penerimaManfaat)->toHaveCount(2);

    $pm1 = $permohonan1->penerimaManfaat[0];
    $pm2 = $permohonan1->penerimaManfaat[1];

    expect($pm1->jenis)->toBe('perorangan')
        ->and($pm1->alamat_domisili)->toBe('Kp. Domisili Saat Ini RT 04/05')
        ->and($pm1->alamat_usaha)->toBe('Pasar Muka Blok C-12')
        ->and($pm1->mustahik->alamat_domisili)->toBe('Kp. Domisili Saat Ini RT 04/05')
        ->and($pm1->mustahik->alamat_usaha)->toBe('Pasar Muka Blok C-12')
        ->and($pm2->jenis)->toBe('lembaga')
        ->and($pm2->alamat_domisili)->toBe('Jl. Lembaga Operasional No. 9B')
        ->and($pm2->mustahik->jenis)->toBe('lembaga')
        ->and($pm2->mustahik->penanggung_jawab)->toBe('Ibu Halimah')
        ->and($identitas->dekripsi($pm2->mustahik->nik_pj_encrypted))->toBe('3203015506880002')
        ->and($pm2->mustahik->jenis_kelamin_pj)->toBe('P')
        ->and($pm2->mustahik->alamat_pj)->toBe('Kp. Ketua Lembaga RT 02/01')
        ->and($pm2->mustahik->kecamatan_pj_id)->toBe($desaPj->kecamatan_id)
        ->and($pm2->mustahik->desa_pj_id)->toBe($desaPj->id);

    // Permohonan kedua otomatis menghasilkan 0002
    $this->post(route('distribusi.permohonan.store'), [
        'jenis_pemohon' => 'perorangan',
        'pemohon_sama_mustahik' => true,
        'program_id' => $program->id,
        'perihal' => 'Permohonan Kedua',
        'penerima_manfaat' => [
            ['nama' => 'Ibu Sari', 'telepon' => '081900001111', 'alamat' => 'Cianjur'],
        ],
    ])->assertRedirect();

    $permohonan2 = Permohonan::latest('id')->firstOrFail();
    expect($permohonan2->nomor)->toBe('0002');
});

it('Poin 10: standar bantuan SOP pada Kegiatan tersimpan lewat MasterData dan dikirim ke halaman disposisi waka', function () {
    $admin = buatUserPeranDistribusi('admin', 'amil');
    $waka2 = buatUserPeranDistribusi('waka_2', 'amil');
    $program = Program::firstOrFail();

    $this->actingAs($admin);

    $this->actingAs($admin)
        ->post(route('pengaturan.master-data.simpan', 'kegiatan'), [
            'program_id' => $program->id,
            'kode' => 'KEG-SOP-BAD',
            'nama' => 'Kegiatan Invalid Rentang',
            'standar_nominal_min' => 3_000_000,
            'standar_nominal_maks' => 1_000_000,
        ])
        ->assertSessionHasErrors('standar_nominal_maks');

    $this->actingAs($admin)
        ->post(route('pengaturan.master-data.simpan', 'kegiatan'), [
            'program_id' => $program->id,
            'kode' => 'KEG-SOP-01',
            'nama' => 'Bantuan Modal Usaha Mikro',
            'standar_nominal_min' => 500_000,
            'standar_nominal_maks' => 2_500_000,
            'keterangan_standar_bantuan' => 'Sesuai SOP Penyaluran Ekonomi 2026: maksimal Rp2.500.000 per penerima.',
        ])
        ->assertRedirect();

    $kegiatan = Kegiatan::where('kode', 'KEG-SOP-01')->firstOrFail();

    $permohonan = app(BuatPermohonan::class)->jalankan([
        'jenis_pemohon' => 'perorangan',
        'pemohon_sama_mustahik' => true,
        'program_id' => $program->id,
        'kegiatan_id' => $kegiatan->id,
        'perihal' => 'Pengajuan Modal Usaha',
        'nominal_diajukan' => 4_000_000,
        'penerima_manfaat' => [
            ['nama' => 'Bu Eni', 'telepon' => '081355556666', 'alamat' => 'Cilaku'],
        ],
    ]);

    $this->actingAs($waka2)
        ->get(route('distribusi.permohonan.show', $permohonan))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('permohonan.kegiatan_id', $kegiatan->id)
            ->where('permohonan.kegiatan_standar_min', 500_000)
            ->where('permohonan.kegiatan_standar_maks', 2_500_000)
            ->where('permohonan.kegiatan_standar_keterangan', 'Sesuai SOP Penyaluran Ekonomi 2026: maksimal Rp2.500.000 per penerima.'));
});

it('Poin 5 & 11: template Excel dan impor mendukung Alamat Domisili, Alamat Usaha, dan kolom Ketua/PJ Lembaga', function () {
    $exportPenerima = new TemplatePenerimaManfaatExport;
    expect($exportPenerima->array()[0])->toContain('Alamat Domisili', 'Alamat Usaha');

    $exportMustahikSheets = (new TemplateImporMustahikExport)->sheets();
    $headerImporMustahik = $exportMustahikSheets[0]->array()[0];
    expect($headerImporMustahik)->toContain(
        'alamat_domisili',
        'alamat_usaha',
        'penanggung_jawab',
        'nik_pj',
        'jenis_kelamin_pj',
        'kecamatan_pj',
        'desa_pj',
        'alamat_pj',
    );

    $desa = Desa::with('kecamatan')->firstOrFail();

    $filePm = buatFileExcelUji([
        ['Nama', 'NIK', 'Alamat', 'Desa', 'Kecamatan', 'Alamat Domisili', 'Alamat Usaha'],
        ['Pak Budi', '3203011010820007', 'Jl. KTP', $desa->nama, $desa->kecamatan->nama, 'Jl. Domisili Baru', 'Ruko Pasar Baru'],
    ], 'pm.xlsx');

    $hasilPm = app(PenerimaManfaatService::class)->parseExcel($filePm);
    expect($hasilPm['ringkasan']['valid'])->toBe(1)
        ->and($hasilPm['baris'][0]['alamat_domisili'])->toBe('Jl. Domisili Baru')
        ->and($hasilPm['baris'][0]['alamat_usaha'])->toBe('Ruko Pasar Baru');

    $petugas = buatUserPeranDistribusi('pelayanan_mustahik', 'amil');
    $this->actingAs($petugas);

    $this->get(route('distribusi.permohonan.template-penerima'))->assertOk();
    $respTemplateMustahik = $this->get(route('distribusi.mustahik.impor.template'))->assertOk();
    $binaryPath = $respTemplateMustahik->getFile()->getPathname();
    $spreadsheet = IOFactory::load($binaryPath);
    $row1 = $spreadsheet->getActiveSheet()->toArray()[0];
    expect($row1)->toContain('alamat_domisili', 'alamat_usaha', 'nik_pj');

    $fileMustahik = buatFileExcelUji([
        [
            'kode', 'jenis', 'nama', 'nik', 'telepon', 'kecamatan', 'desa', 'alamat',
            'alamat_domisili', 'alamat_usaha',
            'penanggung_jawab', 'nik_pj', 'jenis_kelamin_pj', 'kecamatan_pj', 'desa_pj', 'alamat_pj',
            'mata_pencaharian', 'asnaf',
        ],
        [
            '', 'lembaga', 'Majelis Taklim Darussalam', '', '085299887766', $desa->kecamatan->nama, $desa->nama,
            'Jl. Masjid No. 2', 'Jl. Operasional Majelis No. 3', '',
            'Ust. Rahmat', '3203010101700003', 'L', $desa->kecamatan->nama, $desa->nama, 'Kp. Ketua RT 01/01',
            '', 'FISABILILLAH',
        ],
    ], 'mustahik.xlsx');

    $previewResp = $this->postJson(route('distribusi.mustahik.impor.pratinjau'), [
        'berkas' => $fileMustahik,
    ])->assertOk();

    $token = $previewResp->json('token');
    expect($token)->not->toBeEmpty()
        ->and($previewResp->json('ringkasan.valid'))->toBe(1);

    $this->post(route('distribusi.mustahik.impor.terapkan'), [
        'token' => $token,
    ])->assertRedirect(route('distribusi.mustahik.impor.index'));

    $mustahikLembaga = Mustahik::where('nama', 'Majelis Taklim Darussalam')->firstOrFail();
    $identitas = app(IdentitasPribadiService::class);

    expect($mustahikLembaga->jenis)->toBe('lembaga')
        ->and($mustahikLembaga->alamat_domisili)->toBe('Jl. Operasional Majelis No. 3')
        ->and($mustahikLembaga->penanggung_jawab)->toBe('Ust. Rahmat')
        ->and($identitas->dekripsi($mustahikLembaga->nik_pj_encrypted))->toBe('3203010101700003')
        ->and($mustahikLembaga->jenis_kelamin_pj)->toBe('L')
        ->and($mustahikLembaga->alamat_pj)->toBe('Kp. Ketua RT 01/01');
});

it('Poin 15 (action level): SimpanMustahik dan BuatPermohonan menolak telepon dengan spasi, strip, tanda plus, atau huruf', function () {
    $desa = Desa::firstOrFail();

    expect(fn () => app(SimpanMustahik::class)->jalankan([
        'jenis' => 'perorangan',
        'nama' => 'Udin',
        'telepon' => '+6281234567890',
        'desa_id' => $desa->id,
    ]))->toThrow(ValidationException::class);

    $program = Program::firstOrFail();

    expect(fn () => app(BuatPermohonan::class)->jalankan([
        'jenis_pemohon' => 'perorangan',
        'pemohon_nama' => 'Ani',
        'pemohon_telepon' => '0812 3456 7890',
        'program_id' => $program->id,
        'perihal' => 'Uji telepon',
        'penerima_manfaat' => [
            ['nama' => 'Budi', 'telepon' => '081234567890'],
        ],
    ]))->toThrow(ValidationException::class);
});
