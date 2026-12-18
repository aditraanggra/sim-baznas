<?php

use App\Actions\Distribusi\BuatPermohonan;
use App\Actions\Distribusi\ProsesLangkahPermohonan;
use App\Actions\Distribusi\SimpanMustahik;
use App\Actions\Distribusi\UnggahDokumenMustahik;
use App\Actions\Distribusi\VerifikasiMustahik;
use App\Actions\Keuangan\SimpanPengeluaranKas;
use App\Models\Asnaf;
use App\Models\AuditLog;
use App\Models\Desa;
use App\Models\Disposisi;
use App\Models\JenisDokumen;
use App\Models\Kegiatan;
use App\Models\PengeluaranKas;
use App\Models\Penyaluran;
use App\Models\Permohonan;
use App\Models\Program;
use App\Models\SumberDana;
use App\Models\User;
use App\Services\IdentitasPribadiService;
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

it('PDP-T01 & PDP-T02: mustahik menyimpan NIK terenkripsi, multi-asnaf, dokumen privat, dan verifikasi', function () {
    Storage::fake('private');

    $petugas = User::factory()->create()->assignRole(['pelayanan_mustahik', 'amil']);
    $this->actingAs($petugas);

    $desa = Desa::firstOrFail();
    $fakir = Asnaf::where('kode', 'ilike', 'fakir')->firstOrFail();
    $miskin = Asnaf::where('kode', 'ilike', 'miskin')->firstOrFail();
    $ktp = JenisDokumen::where('kode', 'KTP')->firstOrFail();

    $mustahik = app(SimpanMustahik::class)->jalankan([
        'jenis' => 'perorangan',
        'nama' => 'Siti Aminah',
        'nik' => '3203014405850005',
        'telepon' => '081234567890',
        'desa_id' => $desa->id,
        'alamat' => 'Kp. Cianjur Selatan',
        'asnaf_ids' => [$fakir->id, $miskin->id],
        'asnaf_utama_id' => $fakir->id,
    ]);

    expect($mustahik->kode)->toStartWith('MST-')
        ->and($mustahik->nik_masked)->toBe('3203**********05')
        ->and(app(IdentitasPribadiService::class)->dekripsi($mustahik->nik_encrypted))->toBe('3203014405850005')
        ->and($mustahik->asnaf()->count())->toBe(2);

    $duplikat = app(SimpanMustahik::class)->cekKemungkinanDuplikat(null, '+62 812 3456 7890');
    expect($duplikat)->toHaveCount(1)
        ->and($duplikat[0]['alasan'])->toContain('Telepon sama');

    $dok = app(UnggahDokumenMustahik::class)->jalankan([
        'mustahik_id' => $mustahik->id,
        'jenis_dokumen_id' => $ktp->id,
        'berkas' => UploadedFile::fake()->create('ktp-siti.pdf', 120, 'application/pdf'),
    ]);

    expect(Storage::disk('private')->exists($dok->berkasPrivat->path))->toBeTrue();

    $verified = app(VerifikasiMustahik::class)->jalankan([
        'mustahik_id' => $mustahik->id,
        'status_verifikasi' => 'terverifikasi',
        'catatan_verifikasi' => 'Dokumen lengkap dan layak dibantu.',
    ]);

    expect($verified->status_verifikasi)->toBe('terverifikasi')
        ->and(AuditLog::where('entitas_tipe', get_class($mustahik))->where('entitas_id', $mustahik->id)->count())->toBeGreaterThanOrEqual(2);
});

it('PDP-T03, PDP-T04 & PDP-T05 K8 Q-14: rute permohonan 6 tahap baru dan wewenang Staff Pendis/Pendag ditegakkan', function () {
    Storage::fake('private');

    $pelayanan = User::factory()->create(['name' => 'Staf Pelayanan Mustahik'])->assignRole(['pelayanan_mustahik', 'amil']);
    $ketua = User::factory()->create(['name' => 'Ketua BAZNAS'])->assignRole(['ketua', 'amil']);
    $kabag = User::factory()->create(['name' => 'Kabag Pendis Pendag'])->assignRole(['kabag_pendis_pendag', 'amil']);
    $stafPendis = User::factory()->create(['name' => 'Staf Lapangan Pendis'])->assignRole(['staf_pendistribusian', 'amil']);
    $waka2 = User::factory()->create(['name' => 'Waka II Bidang Pendistribusian'])->assignRole(['waka_2', 'amil']);
    $keuangan = User::factory()->create(['name' => 'Staf Keuangan Internal'])->assignRole(['keuangan', 'amil']);

    $this->actingAs($pelayanan);

    $mustahik = app(SimpanMustahik::class)->jalankan([
        'jenis' => 'perorangan',
        'nama' => 'Ahmad Sudrajat',
        'telepon' => '085612345678',
    ]);

    $program = Program::where('sub_bidang', 'pendistribusian')->firstOrFail();
    $kegiatan = Kegiatan::where('program_id', $program->id)->firstOrFail();
    $zm = SumberDana::where('kode', 'ZM')->firstOrFail();
    $iftt = SumberDana::where('kode', 'IFTT')->firstOrFail();
    $miskin = Asnaf::where('kode', 'ilike', 'miskin')->firstOrFail();

    // K10: Zakat wajib asnaf, Infak tidak boleh memakai asnaf.
    expect(fn () => app(BuatPermohonan::class)->jalankan([
        'mustahik_id' => $mustahik->id,
        'program_id' => $program->id,
        'sumber_dana_id' => $zm->id,
        'perihal' => 'Bantuan Pengobatan',
    ]))->toThrow(ValidationException::class);

    expect(fn () => app(BuatPermohonan::class)->jalankan([
        'mustahik_id' => $mustahik->id,
        'program_id' => $program->id,
        'sumber_dana_id' => $iftt->id,
        'asnaf_id' => $miskin->id,
        'perihal' => 'Bantuan Pengobatan',
    ]))->toThrow(ValidationException::class);

    // Tahap 1: Pelayanan Mustahik input permohonan -> langsung masuk antrean Kepala Bagian (langkah 2).
    $permohonan = app(BuatPermohonan::class)->jalankan([
        'tanggal' => '2026-11-22',
        'mustahik_id' => $mustahik->id,
        'program_id' => $program->id,
        'kegiatan_id' => $kegiatan->id,
        'sumber_dana_id' => $zm->id,
        'asnaf_id' => $miskin->id,
        'perihal' => 'Bantuan biaya pengobatan',
        'nominal_diajukan' => 3_000_000,
        'uraian' => 'Bantuan biaya pengobatan rawat inap',
    ]);

    expect($permohonan->langkah_sekarang)->toBe(2)
        ->and($permohonan->status_kode)->toBe('diajukan')
        ->and($permohonan->kode_tracking)->toStartWith('TRK-');

    // Peran non-Kabag ditolak pada Tahap 2.
    expect(fn () => app(ProsesLangkahPermohonan::class)->jalankan([
        'permohonan_id' => $permohonan->id,
        'sumber_dana_id' => $zm->id,
    ]))->toThrow(AuthorizationException::class);

    // Tahap 2 -> 3: Kepala Bagian menentukan sumber dana dan meneruskan ke proses asesmen.
    $this->actingAs($kabag);
    $permohonan = app(ProsesLangkahPermohonan::class)->jalankan([
        'permohonan_id' => $permohonan->id,
        'sumber_dana_id' => $zm->id,
        'asnaf_id' => $miskin->id,
        'waka_tujuan_peran' => 'waka_2',
        'petugas_lapangan_id' => $stafPendis->id,
        'catatan' => 'Lanjutkan ke proses asesmen.',
    ]);
    expect($permohonan->status_kode)->toBe('asesmen')
        ->and($permohonan->status_publik)->toBe('verifikasi')
        ->and($permohonan->langkah_sekarang)->toBe(3);

    // Tahap 3 -> 4: Staff Pendis mengisi hasil asesmen dan mengajukan ke Wakil Ketua II.
    $this->actingAs($stafPendis);
    $permohonan = app(ProsesLangkahPermohonan::class)->jalankan([
        'permohonan_id' => $permohonan->id,
        'catatan_asesmen' => 'Layak dibantu sesuai verifikasi berkas dan kondisi keluarga.',
        'nominal_usulan' => 2_500_000,
        'berkas_asesmen' => [UploadedFile::fake()->create('hasil-asesmen.pdf', 120, 'application/pdf')],
    ]);
    expect($permohonan->status_kode)->toBe('disposisi_waka')
        ->and($permohonan->status_publik)->toBe('disposisi')
        ->and($permohonan->langkah_sekarang)->toBe(4)
        ->and($permohonan->berkasAsesmen)->toHaveCount(1);

    // Tahap 4 -> 5: Wakil Ketua II mengusulkan besaran bantuan ke Ketua.
    $this->actingAs($waka2);
    $permohonan = app(ProsesLangkahPermohonan::class)->jalankan([
        'permohonan_id' => $permohonan->id,
        'nominal_usulan' => 2_500_000,
    ]);
    expect($permohonan->status_kode)->toBe('acc_ketua')
        ->and($permohonan->status_publik)->toBe('acc_pimpinan')
        ->and($permohonan->langkah_sekarang)->toBe(5);

    // Tahap 5 -> 6: Ketua ACC besaran -> status masuk proses_staf.
    $this->actingAs($ketua);
    $permohonan = app(ProsesLangkahPermohonan::class)->jalankan([
        'permohonan_id' => $permohonan->id,
        'nominal_disetujui' => 2_500_000,
    ]);
    expect($permohonan->status_kode)->toBe('proses_staf')
        ->and($permohonan->status_publik)->toBe('disetujui')
        ->and($permohonan->langkah_sekarang)->toBe(6)
        ->and($permohonan->kesiapan_keuangan)->toBe('diminta');

    // Tombol manual Dana Tersedia ditolak untuk siapa pun (termasuk Staf Pendis & Keuangan); perpindahan Tahap 6 -> 7 lewat Pengeluaran Kas.
    $this->actingAs($keuangan);
    expect(fn () => app(ProsesLangkahPermohonan::class)->jalankan([
        'permohonan_id' => $permohonan->id,
        'aksi' => 'dana_tersedia',
    ]))->toThrow(ValidationException::class);

    $this->actingAs($stafPendis);
    expect(fn () => app(ProsesLangkahPermohonan::class)->jalankan([
        'permohonan_id' => $permohonan->id,
        'aksi' => 'dana_tersedia',
    ]))->toThrow(ValidationException::class);

    // Tahap 6 -> 7: Bagian Keuangan membuat & memfinalkan Pengeluaran Kas Penyaluran Bantuan -> otomatis Dana Tersedia.
    $this->actingAs($keuangan);
    app(SimpanPengeluaranKas::class)->jalankan([
        'tanggal' => '2026-11-22',
        'jenis' => PengeluaranKas::JENIS_PENYALURAN_BANTUAN,
        'permohonan_id' => $permohonan->id,
        'penerima' => $stafPendis->name,
        'uraian' => "Penyerahan dana bantuan {$permohonan->nomor}",
        'langsung_final' => true,
    ]);

    $permohonan = $permohonan->fresh();
    expect($permohonan->status_kode)->toBe('dana_tersedia')
        ->and($permohonan->kesiapan_keuangan)->toBe('siap')
        ->and($permohonan->langkah_sekarang)->toBe(7);

    // Tahap 7: Pelayanan Mustahik menyelesaikan pencairan dengan data realisasi.
    $this->actingAs($pelayanan);
    $selesai = app(ProsesLangkahPermohonan::class)->jalankan([
        'permohonan_id' => $permohonan->id,
        'nominal_realisasi' => 2_500_000,
        'tanggal_realisasi' => '2026-11-22',
        'penerima_bantuan_tipe' => 'penerima_manfaat',
        'dokumentasi' => [UploadedFile::fake()->image('serah-terima.jpg')],
        'catatan' => 'Diserahkan langsung ke penerima manfaat.',
    ]);

    expect($selesai->status_kode)->toBe('dicairkan')
        ->and($selesai->status_publik)->toBe('dicairkan')
        ->and($selesai->nominal_realisasi)->toBe(2_500_000)
        ->and($selesai->penerima_bantuan_nama)->toBe('Ahmad Sudrajat')
        ->and($selesai->dokumentasi)->toHaveCount(1);

    // Lembar disposisi PDF dapat di-stream.
    $this->actingAs($kabag)
        ->get(route('distribusi.permohonan.lembar-disposisi', $permohonan))
        ->assertOk()
        ->assertHeader('content-type', 'application/pdf');
});

it('PDP-T04 & PDP-T08 K8: Administrator dapat menuntaskan 7 tahap sendirian dan pencairan menerbitkan penyaluran dicairkan', function () {
    $admin = User::factory()->create(['name' => 'Administrator'])->assignRole('admin');
    $this->actingAs($admin);

    $mustahik = app(SimpanMustahik::class)->jalankan([
        'jenis' => 'perorangan',
        'nama' => 'Budi Santoso',
        'telepon' => '081234567001',
    ]);

    $program = Program::where('sub_bidang', 'pendistribusian')->firstOrFail();
    $zm = SumberDana::where('kode', 'ZM')->firstOrFail();
    $miskin = Asnaf::where('kode', 'ilike', 'miskin')->firstOrFail();

    $permohonan = app(BuatPermohonan::class)->jalankan([
        'tanggal' => now()->toDateString(),
        'mustahik_id' => $mustahik->id,
        'program_id' => $program->id,
        'sumber_dana_id' => $zm->id,
        'asnaf_id' => $miskin->id,
        'perihal' => 'Bantuan biaya pendidikan',
        'nominal_diajukan' => 2_000_000,
    ]);

    $proses = fn (array $tambahan = []) => app(ProsesLangkahPermohonan::class)
        ->jalankan(['permohonan_id' => $permohonan->id, ...$tambahan]);

    $proses(['sumber_dana_id' => $zm->id, 'asnaf_id' => $miskin->id]);
    $proses(['catatan_asesmen' => 'Layak dibantu.', 'nominal_usulan' => 1_800_000]);
    $proses(['nominal_usulan' => 1_800_000]);

    $permohonan = $proses(['nominal_disetujui' => 1_800_000]);
    expect($permohonan->status_kode)->toBe('proses_staf');

    app(SimpanPengeluaranKas::class)->jalankan([
        'tanggal' => now()->toDateString(),
        'jenis' => PengeluaranKas::JENIS_PENYALURAN_BANTUAN,
        'permohonan_id' => $permohonan->id,
        'penerima' => 'Bidang Pendistribusian',
        'uraian' => "Penyerahan dana {$permohonan->nomor}",
        'langsung_final' => true,
    ]);

    $selesai = $proses([
        'nominal_realisasi' => 1_800_000,
        'tanggal_realisasi' => now()->toDateString(),
        'penerima_bantuan_tipe' => 'penerima_manfaat',
        'catatan' => 'Diserahkan.',
    ]);

    expect($selesai->status_kode)->toBe('dicairkan');

    $penyaluran = Penyaluran::with('items')->where('permohonan_id', $permohonan->id)->firstOrFail();
    expect($penyaluran->status)->toBe('dicairkan')
        ->and($penyaluran->nomor)->not->toBeNull()
        ->and($penyaluran->mustahik_id)->toBe($mustahik->id)
        ->and($penyaluran->totalRupiah())->toBe(1_800_000)
        ->and($penyaluran->items->first()->asnaf_id)->toBe($miskin->id)
        ->and(AuditLog::where('entitas_tipe', Penyaluran::class)->where('entitas_id', $penyaluran->id)->where('aksi', 'terbit_dari_permohonan')->exists())->toBeTrue();
});

it('PDP-T04 K8: non-admin pembuat permohonan tetap ditolak maker-checker saat ACC Ketua', function () {
    $ketua = User::factory()->create()->assignRole(['ketua', 'amil']);
    $this->actingAs($ketua);

    $mustahik = app(SimpanMustahik::class)->jalankan(['jenis' => 'perorangan', 'nama' => 'Cecep', 'telepon' => '081234567002']);
    $program = Program::where('sub_bidang', 'pendistribusian')->firstOrFail();
    $iftt = SumberDana::where('kode', 'IFTT')->firstOrFail();

    $permohonan = app(BuatPermohonan::class)->jalankan([
        'tanggal' => now()->toDateString(),
        'mustahik_id' => $mustahik->id,
        'program_id' => $program->id,
        'sumber_dana_id' => $iftt->id,
        'perihal' => 'Bantuan kebutuhan pokok',
        'nominal_diajukan' => 500_000,
    ]);

    $permohonan->forceFill(['status_kode' => 'acc_ketua', 'langkah_sekarang' => 5])->save();

    expect(fn () => app(ProsesLangkahPermohonan::class)->jalankan([
        'permohonan_id' => $permohonan->id,
        'nominal_disetujui' => 500_000,
    ]))->toThrow(ValidationException::class);
});

it('PDP-T03 & PDP-T12: permohonan memisahkan data pemohon vs penerima manfaat dan menerbitkan PDF bukti kode lacak publik', function () {
    $pelayanan = User::factory()->create()->assignRole(['pelayanan_mustahik', 'amil']);
    $this->actingAs($pelayanan);

    $mustahik = app(SimpanMustahik::class)->jalankan([
        'jenis' => 'perorangan',
        'nama' => 'Nenek Maryam',
        'telepon' => '081200001111',
    ]);
    $program = Program::where('sub_bidang', 'pendistribusian')->firstOrFail();
    $iftt = SumberDana::where('kode', 'IFTT')->firstOrFail();

    expect(fn () => app(BuatPermohonan::class)->jalankan([
        'mustahik_id' => $mustahik->id,
        'pemohon_sama_mustahik' => false,
        'program_id' => $program->id,
        'sumber_dana_id' => $iftt->id,
        'perihal' => 'Bantuan berobat lansia',
    ]))->toThrow(ValidationException::class);

    $permohonan = app(BuatPermohonan::class)->jalankan([
        'mustahik_id' => $mustahik->id,
        'pemohon_sama_mustahik' => false,
        'pemohon_nama' => 'Ustadz Hasan',
        'pemohon_telepon' => '085788889999',
        'pemohon_hubungan' => 'Pengurus DKM / RT / RW',
        'pemohon_alamat' => 'Kp. Sadewata RT 02',
        'program_id' => $program->id,
        'sumber_dana_id' => $iftt->id,
        'perihal' => 'Bantuan biaya berobat lansia',
        'nominal_diajukan' => 750_000,
        'uraian' => 'Bantuan biaya berobat lansia',
    ]);

    expect($permohonan->pemohon_sama_mustahik)->toBeFalse()
        ->and($permohonan->pemohon_nama)->toBe('Ustadz Hasan')
        ->and($permohonan->pemohon_telepon)->toBe('085788889999');

    $pdf = $this->get(route('distribusi.permohonan.tanda-terima', $permohonan));
    $pdf->assertOk()->assertHeader('content-type', 'application/pdf');
    expect($pdf->getContent())->toStartWith('%PDF-');
});

it('Tahap 5 ACC Ketua mewajibkan nominal_disetujui, menjaga nominal usulan Waka tidak tertimpa, dan menampilkan usulan Waka pada halaman detail', function () {
    $pelayanan = User::factory()->create(['name' => 'Staf Pelayanan'])->assignRole(['pelayanan_mustahik', 'amil']);
    $kabag = User::factory()->create(['name' => 'Kabag Pendis'])->assignRole(['kabag_pendis_pendag', 'amil']);
    $staf = User::factory()->create(['name' => 'Staf Lapangan'])->assignRole(['staf_pendistribusian', 'amil']);
    $waka2 = User::factory()->create(['name' => 'Wakil Ketua II'])->assignRole(['waka_2', 'amil']);
    $ketua = User::factory()->create(['name' => 'Ketua BAZNAS'])->assignRole(['ketua', 'amil']);

    $this->actingAs($pelayanan);
    $mustahik = app(SimpanMustahik::class)->jalankan([
        'jenis' => 'perorangan',
        'nama' => 'Si Udin',
        'telepon' => '081234567800',
    ]);
    $program = Program::where('sub_bidang', 'pendistribusian')->firstOrFail();
    $iftt = SumberDana::where('kode', 'IFTT')->firstOrFail();

    $permohonan = app(BuatPermohonan::class)->jalankan([
        'tanggal' => now()->toDateString(),
        'mustahik_id' => $mustahik->id,
        'program_id' => $program->id,
        'sumber_dana_id' => $iftt->id,
        'perihal' => 'Bantuan Biaya Pengobatan',
    ]);

    $this->actingAs($kabag);
    app(ProsesLangkahPermohonan::class)->jalankan([
        'permohonan_id' => $permohonan->id,
        'sumber_dana_id' => $iftt->id,
        'waka_tujuan_peran' => 'waka_2',
        'petugas_lapangan_id' => $staf->id,
    ]);

    $this->actingAs($staf);
    app(ProsesLangkahPermohonan::class)->jalankan([
        'permohonan_id' => $permohonan->id,
        'catatan_asesmen' => 'Layak dibantu sesuai survei.',
        'nominal_usulan' => 600_000,
    ]);

    $this->actingAs($waka2);
    $permohonan = app(ProsesLangkahPermohonan::class)->jalankan([
        'permohonan_id' => $permohonan->id,
        'nominal_usulan' => 800_000,
        'instruksi' => 'Usul disetujui Rp 800.000 sesuai kebutuhan mendesak.',
    ]);

    // Halaman detail tahap 5 memuat prop disposisi dengan nominal_usulan dan instruksi Waka.
    $this->actingAs($ketua)
        ->get(route('distribusi.permohonan.show', $permohonan))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('distribusi/permohonan/show')
            ->where('permohonan.status_kode', 'acc_ketua')
            ->where('permohonan.nominal_disetujui', null)
            ->where('disposisi', function ($disposisi): bool {
                $waka = collect($disposisi)->firstWhere('langkah', 5);

                return $waka !== null
                    && $waka['nominal_usulan'] === 800_000
                    && $waka['instruksi'] === 'Usul disetujui Rp 800.000 sesuai kebutuhan mendesak.';
            }));

    // Kosong, null, atau 0 ditolak server (tidak fallback ke usulan Waka).
    foreach ([null, 0] as $nilaiKosong) {
        $payload = ['permohonan_id' => $permohonan->id];
        if ($nilaiKosong !== null) {
            $payload['nominal_disetujui'] = $nilaiKosong;
        }

        try {
            app(ProsesLangkahPermohonan::class)->jalankan($payload);
            $this->fail('Seharusnya menolak ACC Ketua tanpa nominal_disetujui valid.');
        } catch (ValidationException $e) {
            expect($e->errors())->toHaveKey('nominal_disetujui');
        }
    }

    // Ketua ACC nominal berbeda (1.000.000) tidak menimpa rekomendasi asesmen maupun usulan Waka.
    $setelahAcc = app(ProsesLangkahPermohonan::class)->jalankan([
        'permohonan_id' => $permohonan->id,
        'nominal_disetujui' => 1_000_000,
        'instruksi' => 'ACC Rp 1.000.000 untuk segera diproses.',
    ]);

    expect($setelahAcc->status_kode)->toBe('proses_staf')
        ->and($setelahAcc->nominal_disetujui)->toBe(1_000_000);

    $dispAsesmen = Disposisi::where('permohonan_id', $permohonan->id)->where('langkah', 4)->firstOrFail();
    $dispWaka = Disposisi::where('permohonan_id', $permohonan->id)->where('langkah', 5)->where('status_dari', 'disposisi_waka')->firstOrFail();
    $dispKetua = Disposisi::where('permohonan_id', $permohonan->id)->where('langkah', 6)->where('status_dari', 'acc_ketua')->firstOrFail();

    expect($dispAsesmen->nominal_usulan)->toBe(600_000)
        ->and($dispWaka->nominal_usulan)->toBe(800_000)
        ->and($dispKetua->nominal_usulan)->toBe(1_000_000);

    // Lembar disposisi PDF tetap merespons 200 OK application/pdf.
    $pdfRes = $this->actingAs($kabag)
        ->get(route('distribusi.permohonan.lembar-disposisi', $permohonan))
        ->assertOk()
        ->assertHeader('content-type', 'application/pdf');
    expect($pdfRes->getContent())->toStartWith('%PDF-');
});
