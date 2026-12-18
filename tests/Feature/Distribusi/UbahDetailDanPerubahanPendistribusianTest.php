<?php

use App\Actions\Distribusi\BuatBeritaAcaraPenyaluran;
use App\Actions\Distribusi\BuatPermohonan;
use App\Actions\Distribusi\FinalkanBeritaAcaraPenyaluran;
use App\Actions\Distribusi\ProsesLangkahPermohonan;
use App\Actions\Distribusi\TolakPermohonan;
use App\Actions\Distribusi\UbahDetailPermohonan;
use App\Actions\Keuangan\SimpanPengeluaranKas;
use App\Models\Asnaf;
use App\Models\AuditLog;
use App\Models\BentukBantuan;
use App\Models\Desa;
use App\Models\Disposisi;
use App\Models\MetodeBayar;
use App\Models\Mustahik;
use App\Models\PengeluaranKas;
use App\Models\Penyaluran;
use App\Models\PenyaluranItem;
use App\Models\Permohonan;
use App\Models\PermohonanStatusLog;
use App\Models\Program;
use App\Models\SumberDana;
use App\Models\User;
use Database\Seeders\BidangSeeder;
use Database\Seeders\CoaPsak109Seeder;
use Database\Seeders\MasterDanaSeeder;
use Database\Seeders\MasterOperasionalSeeder;
use Database\Seeders\PeranSeeder;
use Database\Seeders\WilayahSeeder;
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

/**
 * Menyiapkan aktor dan permohonan untuk pengujian perubahan detail lintas status.
 *
 * @return array<string, mixed>
 */
function siapkanKonteksUbahDetail(string $targetStatus = 'diajukan'): array
{
    Storage::fake('private');

    $pelayanan = User::factory()->create()->assignRole(['pelayanan_mustahik', 'amil']);
    $stafPendis = User::factory()->create()->assignRole(['staf_pendistribusian', 'amil']);
    $stafPendag = User::factory()->create()->assignRole(['staf_pendayagunaan', 'amil']);
    $kabag = User::factory()->create()->assignRole(['kabag_pendis_pendag', 'amil']);
    $waka2 = User::factory()->create()->assignRole(['waka_2', 'amil']);
    $ketua = User::factory()->create()->assignRole(['ketua', 'amil']);
    $keuangan = User::factory()->create()->assignRole(['keuangan', 'amil']);
    $admin = User::factory()->create()->assignRole(['admin', 'amil']);

    $desa = Desa::with('kecamatan')->firstOrFail();
    $programPendis = Program::where('sub_bidang', 'pendistribusian')->firstOrFail();
    $programPendag = Program::where('sub_bidang', 'pendayagunaan')->first() ?? Program::where('id', '!=', $programPendis->id)->firstOrFail();
    $zf = SumberDana::where('kode', 'ZF')->firstOrFail();
    $ift = SumberDana::where('kode', 'IFT')->firstOrFail();
    $fakir = Asnaf::where('kode', 'ilike', 'fakir')->firstOrFail();
    $miskin = Asnaf::where('kode', 'ilike', 'miskin')->firstOrFail();

    test()->actingAs($pelayanan);
    $permohonan = app(BuatPermohonan::class)->jalankan([
        'jenis_pemohon' => 'perorangan',
        'pemohon_sama_mustahik' => true,
        'penerima_manfaat' => [[
            'nama' => 'Pak Ahmad Uji',
            'nik' => '3203011505800001',
            'telepon' => '081299990001',
            'alamat' => 'Kp. Cipanas',
            'desa_id' => $desa->id,
            'kecamatan_id' => $desa->kecamatan_id,
        ]],
        'program_id' => $programPendis->id,
        'perihal' => 'Bantuan awal kesehatan',
        'nominal_diajukan' => 2_000_000,
        'berkas' => [UploadedFile::fake()->create('proposal.pdf', 100, 'application/pdf')],
    ]);

    if ($targetStatus === 'dicairkan') {
        test()->actingAs($kabag);
        $permohonan = app(ProsesLangkahPermohonan::class)->jalankan([
            'permohonan_id' => $permohonan->id,
            'sumber_dana_id' => $zf->id,
            'asnaf_id' => $fakir->id,
            'waka_tujuan_peran' => 'waka_2',
            'petugas_lapangan_id' => $stafPendis->id,
        ]);

        test()->actingAs($stafPendis);
        $permohonan = app(ProsesLangkahPermohonan::class)->jalankan([
            'permohonan_id' => $permohonan->id,
            'catatan_asesmen' => 'Layak dibantu.',
            'nominal_usulan' => 2_000_000,
        ]);

        test()->actingAs($waka2);
        $permohonan = app(ProsesLangkahPermohonan::class)->jalankan([
            'permohonan_id' => $permohonan->id,
            'nominal_usulan' => 2_000_000,
        ]);

        test()->actingAs($ketua);
        $permohonan = app(ProsesLangkahPermohonan::class)->jalankan([
            'permohonan_id' => $permohonan->id,
            'nominal_disetujui' => 2_000_000,
        ]);

        test()->actingAs($keuangan);
        app(SimpanPengeluaranKas::class)->jalankan([
            'tanggal' => '2026-12-05',
            'jenis' => PengeluaranKas::JENIS_PENYALURAN_BANTUAN,
            'permohonan_id' => $permohonan->id,
            'penerima' => $stafPendis->name,
            'uraian' => "Penyerahan dana {$permohonan->nomor}",
            'langsung_final' => true,
        ]);
        $permohonan = $permohonan->fresh();

        test()->actingAs($pelayanan);
        $permohonan = app(ProsesLangkahPermohonan::class)->jalankan([
            'permohonan_id' => $permohonan->id,
            'nominal_realisasi' => 2_000_000,
            'tanggal_realisasi' => '2026-12-05',
            'penerima_bantuan_tipe' => 'penerima_manfaat',
        ]);
    }

    return compact(
        'permohonan',
        'pelayanan',
        'stafPendis',
        'stafPendag',
        'kabag',
        'waka2',
        'ketua',
        'keuangan',
        'admin',
        'desa',
        'programPendis',
        'programPendag',
        'zf',
        'ift',
        'fakir',
        'miskin',
    );
}

it('Hanya Pelayanan Mustahik, Staf Pendistribusian, Staf Pendayagunaan, dan Admin yang boleh mengakses dan mengubah detail permohonan lintas status', function () {
    $ctx = siapkanKonteksUbahDetail('dicairkan');
    $permohonan = $ctx['permohonan'];

    foreach (['kabag', 'waka2', 'ketua', 'keuangan'] as $peranDitolak) {
        $this->actingAs($ctx[$peranDitolak])
            ->get(route('distribusi.permohonan.edit', $permohonan))
            ->assertForbidden();

        $this->actingAs($ctx[$peranDitolak])
            ->post(route('distribusi.permohonan.perbarui', $permohonan), [
                'program_id' => $ctx['programPendis']->id,
                'penerima_manfaat' => [['mustahik_id' => $permohonan->mustahik_id, 'nama' => 'Pak Ahmad Uji']],
                'alasan_perubahan' => 'Percobaan tanpa hak akses',
            ])
            ->assertForbidden();
    }

    foreach (['pelayanan', 'stafPendis', 'stafPendag', 'admin'] as $peranBoleh) {
        $this->actingAs($ctx[$peranBoleh])
            ->get(route('distribusi.permohonan.show', $permohonan))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->where('bisa_ubah_detail', true));

        $this->actingAs($ctx[$peranBoleh])
            ->get(route('distribusi.permohonan.edit', $permohonan))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('distribusi/permohonan/edit')
                ->where('permohonan_edit.mode_ubah_detail', true)
                ->where('permohonan_edit.nominal_disetujui', 2_000_000));
    }
});

it('Mengubah detail pada status diajukan dan dicairkan menjaga status, langkah, nominal ACC/cair, tanpa disposisi baru, serta log internal tidak bocor ke publik', function () {
    $ctx = siapkanKonteksUbahDetail('diajukan');
    $permohonanDiajukan = $ctx['permohonan'];
    $jumlahDisposisiAwal = Disposisi::where('permohonan_id', $permohonanDiajukan->id)->count();

    $this->actingAs($ctx['stafPendag'])
        ->post(route('distribusi.permohonan.perbarui', $permohonanDiajukan), [
            'jenis_pemohon' => 'perorangan',
            'pemohon_sama_mustahik' => true,
            'penerima_manfaat' => [[
                'mustahik_id' => $permohonanDiajukan->mustahik_id,
                'nama' => 'Pak Ahmad Uji',
                'desa_id' => $ctx['desa']->id,
                'kecamatan_id' => $ctx['desa']->kecamatan_id,
            ]],
            'program_id' => $ctx['programPendag']->id,
            'perihal' => 'Bantuan ekonomi produktif (diperbarui)',
            'nominal_diajukan' => 2_500_000,
            'alasan_perubahan' => 'Penyesuaian program lintas sub bidang saat tahap diajukan.',
        ])
        ->assertRedirect(route('distribusi.permohonan.show', $permohonanDiajukan));

    $diajukanBaru = $permohonanDiajukan->fresh();
    expect($diajukanBaru->status_kode)->toBe('diajukan')
        ->and($diajukanBaru->langkah_sekarang)->toBe(2)
        ->and($diajukanBaru->program_id)->toBe($ctx['programPendag']->id)
        ->and($diajukanBaru->perihal)->toBe('Bantuan ekonomi produktif (diperbarui)')
        ->and($diajukanBaru->nominal_diajukan)->toBe(2_500_000)
        ->and(Disposisi::where('permohonan_id', $diajukanBaru->id)->count())->toBe($jumlahDisposisiAwal);

    // Uji pada status dicairkan: coba kirim nominal_disetujui palsu, tetap tidak berubah.
    $ctxCair = siapkanKonteksUbahDetail('dicairkan');
    $permohonanCair = $ctxCair['permohonan'];
    $disposisiCairAwal = Disposisi::where('permohonan_id', $permohonanCair->id)->count();

    $this->actingAs($ctxCair['stafPendis'])
        ->post(route('distribusi.permohonan.perbarui', $permohonanCair), [
            'jenis_pemohon' => 'perorangan',
            'pemohon_sama_mustahik' => true,
            'penerima_manfaat' => [[
                'mustahik_id' => $permohonanCair->mustahik_id,
                'nama' => 'Pak Ahmad Uji',
                'desa_id' => $ctxCair['desa']->id,
                'kecamatan_id' => $ctxCair['desa']->kecamatan_id,
            ]],
            'program_id' => $ctxCair['programPendis']->id,
            'sumber_dana_id' => $ctxCair['zf']->id,
            'asnaf_id' => $ctxCair['fakir']->id,
            'perihal' => 'Koreksi perihal pasca pencairan',
            'nominal_diajukan' => 3_000_000,
            'nominal_disetujui' => 9_999_999,
            'nominal_realisasi' => 9_999_999,
            'alasan_perubahan' => 'Perbaikan redaksi perihal setelah realisasi.',
        ])
        ->assertRedirect(route('distribusi.permohonan.show', $permohonanCair));

    $cairBaru = $permohonanCair->fresh();
    expect($cairBaru->status_kode)->toBe('dicairkan')
        ->and($cairBaru->langkah_sekarang)->toBe(7)
        ->and($cairBaru->nominal_disetujui)->toBe(2_000_000)
        ->and($cairBaru->nominal_realisasi)->toBe(2_000_000)
        ->and($cairBaru->perihal)->toBe('Koreksi perihal pasca pencairan')
        ->and(Disposisi::where('permohonan_id', $cairBaru->id)->count())->toBe($disposisiCairAwal);

    $audit = AuditLog::where('entitas_tipe', Permohonan::class)
        ->where('entitas_id', $cairBaru->id)
        ->where('aksi', 'ubah_detail')
        ->latest('id')
        ->first();
    expect($audit)->not->toBeNull()
        ->and($audit->alasan)->toBe('Perbaikan redaksi perihal setelah realisasi.');

    $logInternal = PermohonanStatusLog::where('permohonan_id', $cairBaru->id)
        ->whereNull('keterangan_publik')
        ->latest('id')
        ->first();
    expect($logInternal)->not->toBeNull()
        ->and($logInternal->keterangan_internal)->toContain('Perbaikan redaksi perihal setelah realisasi.');

    // Portal lacak publik tidak menampilkan log internal ubah detail.
    $this->get(route('publik.lacak-permohonan', [
        'kode_tracking' => $cairBaru->kode_tracking,
        'telepon_4' => '0001',
    ]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('hasil.linimasa', fn ($linimasa) => collect($linimasa)->every(
                fn ($item) => $item['judul'] !== 'Perubahan Detail Permohonan'
            )));
});

it('Menolak ubah detail pada status Tidak Disetujui dan mewajibkan alasan perubahan', function () {
    $ctx = siapkanKonteksUbahDetail('diajukan');
    $permohonan = $ctx['permohonan'];

    // Alasan perubahan wajib diisi.
    $this->actingAs($ctx['pelayanan'])
        ->post(route('distribusi.permohonan.perbarui', $permohonan), [
            'program_id' => $ctx['programPendis']->id,
            'penerima_manfaat' => [['mustahik_id' => $permohonan->mustahik_id, 'nama' => 'Pak Ahmad Uji']],
            'alasan_perubahan' => '',
        ])
        ->assertSessionHasErrors('alasan_perubahan');

    // Tetapkan tidak disetujui.
    $this->actingAs($ctx['kabag']);
    app(TolakPermohonan::class)->jalankan([
        'permohonan_id' => $permohonan->id,
        'alasan_tolak' => 'Dokumen tidak sesuai kriteria program.',
    ]);

    expect(Permohonan::labelStatusUntuk('ditolak'))->toBe('Tidak Disetujui');

    $this->actingAs($ctx['pelayanan'])
        ->get(route('distribusi.permohonan.edit', $permohonan))
        ->assertRedirect(route('distribusi.permohonan.show', $permohonan))
        ->assertSessionHas('error');

    expect(fn () => app(UbahDetailPermohonan::class)->jalankan([
        'permohonan_id' => $permohonan->id,
        'program_id' => $ctx['programPendis']->id,
        'penerima_manfaat' => [['mustahik_id' => $permohonan->mustahik_id, 'nama' => 'Pak Ahmad Uji']],
        'alasan_perubahan' => 'Mencoba edit saat tidak disetujui.',
    ]))->toThrow(ValidationException::class);
});

it('Menyinkronkan program, sumber dana, asnaf, dan penerima manfaat ke penyaluran saat belum BA final, dan memblokir saat sudah BA final', function () {
    $ctx = siapkanKonteksUbahDetail('dicairkan');
    $permohonan = $ctx['permohonan'];

    $mustahikBaru = Mustahik::create([
        'kode' => 'M-TEST-999',
        'jenis' => 'perorangan',
        'nama' => 'Ibu Siti Pengganti',
        'desa_id' => $ctx['desa']->id,
        'kecamatan_id' => $ctx['desa']->kecamatan_id,
        'status_verifikasi' => 'terverifikasi',
        'aktif' => true,
    ]);

    // Belum BA final: ubah program, sumber dana (Infak tanpa asnaf), dan mustahik utama.
    $this->actingAs($ctx['stafPendis'])
        ->post(route('distribusi.permohonan.perbarui', $permohonan), [
            'jenis_pemohon' => 'perorangan',
            'pemohon_sama_mustahik' => true,
            'penerima_manfaat' => [[
                'mustahik_id' => $mustahikBaru->id,
                'nama' => $mustahikBaru->nama,
                'desa_id' => $ctx['desa']->id,
                'kecamatan_id' => $ctx['desa']->kecamatan_id,
            ]],
            'program_id' => $ctx['programPendag']->id,
            'sumber_dana_id' => $ctx['ift']->id,
            'perihal' => 'Koreksi sumber dana dan penerima',
            'alasan_perubahan' => 'Revisi sumber dana ke Infak Terikat dan koreksi penerima.',
        ])
        ->assertRedirect(route('distribusi.permohonan.show', $permohonan));

    $penyaluran = Penyaluran::with('items')->where('permohonan_id', $permohonan->id)->firstOrFail();
    expect($penyaluran->program_id)->toBe($ctx['programPendag']->id)
        ->and($penyaluran->sub_bidang)->toBe($ctx['programPendag']->sub_bidang ?: 'pendistribusian')
        ->and($penyaluran->mustahik_id)->toBe($mustahikBaru->id)
        ->and($penyaluran->items->first()->sumber_dana_id)->toBe($ctx['ift']->id)
        ->and($penyaluran->items->first()->asnaf_id)->toBeNull()
        ->and(AuditLog::where('entitas_tipe', Penyaluran::class)->where('entitas_id', $penyaluran->id)->where('aksi', 'sinkron_dari_permohonan')->exists())->toBeTrue();

    // Terbitkan dan finalkan Berita Acara Penyaluran untuk tanggal pencairan.
    $this->actingAs($ctx['kabag']);
    $ba = app(BuatBeritaAcaraPenyaluran::class)->jalankan(['tanggal' => '2026-12-05']);
    app(FinalkanBeritaAcaraPenyaluran::class)->jalankan(['id' => $ba->id]);

    expect($permohonan->fresh()->terkunciBeritaAcaraFinal())->toBeTrue();

    // Perubahan 4 field sinkron (misal program) wajib ditolak server setelah BA final.
    $this->actingAs($ctx['pelayanan'])
        ->post(route('distribusi.permohonan.perbarui', $permohonan), [
            'jenis_pemohon' => 'perorangan',
            'pemohon_sama_mustahik' => true,
            'penerima_manfaat' => [[
                'mustahik_id' => $mustahikBaru->id,
                'nama' => $mustahikBaru->nama,
                'desa_id' => $ctx['desa']->id,
                'kecamatan_id' => $ctx['desa']->kecamatan_id,
            ]],
            'program_id' => $ctx['programPendis']->id,
            'sumber_dana_id' => $ctx['ift']->id,
            'perihal' => 'Mencoba ubah program setelah BA final',
            'alasan_perubahan' => 'Uji blokir Berita Acara final.',
        ])
        ->assertSessionHasErrors('program_id');

    // Namun perubahan field administratif (perihal & uraian) tetap diizinkan meskipun sudah BA final.
    $this->actingAs($ctx['pelayanan'])
        ->post(route('distribusi.permohonan.perbarui', $permohonan), [
            'jenis_pemohon' => 'perorangan',
            'pemohon_sama_mustahik' => true,
            'penerima_manfaat' => [[
                'mustahik_id' => $mustahikBaru->id,
                'nama' => $mustahikBaru->nama,
                'desa_id' => $ctx['desa']->id,
                'kecamatan_id' => $ctx['desa']->kecamatan_id,
            ]],
            'program_id' => $ctx['programPendag']->id,
            'sumber_dana_id' => $ctx['ift']->id,
            'perihal' => 'Perihal administratif setelah BA final',
            'uraian' => 'Catatan administratif tambahan',
            'alasan_perubahan' => 'Melengkapi uraian administratif pasca Berita Acara final.',
        ])
        ->assertRedirect(route('distribusi.permohonan.show', $permohonan));

    expect($permohonan->fresh()->perihal)->toBe('Perihal administratif setelah BA final')
        ->and($permohonan->fresh()->uraian)->toBe('Catatan administratif tambahan');
});

it('Filter periode laporan penyaluran dan penerimaan dapat berpindah dari triwulan ke bulanan maupun tahunan tanpa terkunci', function () {
    $admin = User::factory()->create()->assignRole(['admin', 'amil']);

    $this->actingAs($admin)
        ->get(route('distribusi.laporan.index', ['jenis' => 'triwulan', 'tahun' => 2026, 'triwulan' => 2]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->where('laporan.periode.jenis', 'triwulan'));

    $this->actingAs($admin)
        ->get(route('distribusi.laporan.index', ['jenis' => 'bulanan', 'tahun' => 2026, 'bulan' => 11]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('laporan.periode.jenis', 'bulanan')
            ->where('laporan.periode.bulan', 11));

    $this->actingAs($admin)
        ->get(route('distribusi.laporan.index', ['jenis' => 'tahunan', 'tahun' => 2026]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->where('laporan.periode.jenis', 'tahunan'));

    $this->actingAs($admin)
        ->get(route('pengumpulan.laporan.index', ['jenis' => 'triwulan', 'tahun' => 2026, 'triwulan' => 3]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->where('laporan.periode.jenis', 'triwulan'));

    $this->actingAs($admin)
        ->get(route('pengumpulan.laporan.index', ['jenis' => 'bulanan', 'tahun' => 2026, 'bulan' => 9]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('laporan.periode.jenis', 'bulanan')
            ->where('laporan.periode.bulan', 9));
});

it('Filter program laporan pendistribusian menampilkan program utama secara unik dan dapat dikombinasikan dengan sub bidang', function () {
    $admin = User::factory()->create()->assignRole(['admin', 'amil']);
    $pdsKes = Program::where('kode', 'PDS-KESEHATAN')->firstOrFail();
    $pdgKes = Program::where('kode', 'PDG-KESEHATAN')->firstOrFail();
    $mustahik = Mustahik::create([
        'kode' => 'M-LAP-PROG',
        'jenis' => 'perorangan',
        'nama' => 'Mustahik Kesehatan Uji',
        'status_verifikasi' => 'terverifikasi',
        'aktif' => true,
    ]);
    $metode = MetodeBayar::where('kode', 'TUNAI')->firstOrFail();
    $sdInfak = SumberDana::where('kode', 'IFT')->firstOrFail();
    $bentuk = BentukBantuan::where('kode', 'UANG')->firstOrFail();

    foreach ([$pdsKes, $pdgKes] as $idx => $program) {
        $penyaluran = Penyaluran::create([
            'nomor' => 'PY-TEST-KES-'.$idx,
            'tanggal' => '2026-12-06',
            'status' => 'dicairkan',
            'mustahik_id' => $mustahik->id,
            'program_id' => $program->id,
            'sub_bidang' => $program->sub_bidang,
            'metode_bayar_id' => $metode->id,
            'petugas_id' => $admin->id,
            'dicairkan_oleh' => $admin->id,
            'dicairkan_at' => now(),
            'created_by' => $admin->id,
        ]);

        PenyaluranItem::create([
            'penyaluran_id' => $penyaluran->id,
            'sumber_dana_id' => $sdInfak->id,
            'bentuk_bantuan_id' => $bentuk->id,
            'kuantitas' => 1,
            'satuan' => 'paket',
            'jumlah' => $idx === 0 ? 500_000 : 750_000,
            'created_by' => $admin->id,
        ]);
    }

    // Daftar program pada filter laporan tidak menduplikasi nama Kesehatan/Pendidikan.
    $this->actingAs($admin)
        ->get(route('distribusi.laporan.index', ['jenis' => 'bulanan', 'tahun' => 2026, 'bulan' => 12]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('program_list', function ($list) {
                $namaList = collect($list)->pluck('nama')->all();

                return count($namaList) === count(array_unique($namaList))
                    && count(array_keys($namaList, 'Kesehatan', true)) === 1
                    && count(array_keys($namaList, 'Pendidikan', true)) === 1;
            }));

    // Filter program_nama=Kesehatan mencakup kedua sub bidang.
    $this->actingAs($admin)
        ->get(route('distribusi.laporan.index', [
            'jenis' => 'bulanan',
            'tahun' => 2026,
            'bulan' => 12,
            'program_nama' => 'Kesehatan',
        ]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('laporan.total_nominal', 1_250_000)
            ->has('laporan.baris', 2));

    // Kombinasi program_nama=Kesehatan dan sub_bidang=pendayagunaan hanya menampilkan 1 transaksi.
    $this->actingAs($admin)
        ->get(route('distribusi.laporan.index', [
            'jenis' => 'bulanan',
            'tahun' => 2026,
            'bulan' => 12,
            'program_nama' => 'Kesehatan',
            'sub_bidang' => 'pendayagunaan',
        ]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('laporan.total_nominal', 750_000)
            ->has('laporan.baris', 1));
});
