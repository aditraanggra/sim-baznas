<?php

use App\Actions\Rkat\RkatBidangAction;
use App\Http\Controllers\Distribusi\BeritaAcaraPenyaluranController;
use App\Http\Controllers\Distribusi\DasborPendistribusianController;
use App\Http\Controllers\Distribusi\LaporanPendistribusianController;
use App\Http\Controllers\Distribusi\MustahikController;
use App\Http\Controllers\Distribusi\PemohonController;
use App\Http\Controllers\Distribusi\PermohonanController;
use App\Http\Controllers\Distribusi\SaldoDanaController;
use App\Http\Controllers\Pkp\ArsipDokumenController;
use App\Http\Controllers\RkatBidangController;
use App\Models\KategoriDokumen;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'bidang:distribusi,view'])
    ->prefix('distribusi')
    ->name('distribusi.')
    ->group(function () {
        Route::get('/', [DasborPendistribusianController::class, 'index'])->name('index');

        Route::prefix('rkat')
            ->name('rkat.')
            ->middleware('peran:'.implode(',', RkatBidangAction::PERAN_LIHAT))
            ->group(function () {
                Route::get('/', [RkatBidangController::class, 'index'])->name('index')->defaults('bidang', 'distribusi');
                Route::middleware('peran:kabag_pendis_pendag,admin')->group(function () {
                    Route::post('jenis-kegiatan', [RkatBidangController::class, 'simpanJenisKegiatan'])->name('jenis-kegiatan')->defaults('bidang', 'distribusi');
                    Route::post('kegiatan', [RkatBidangController::class, 'simpanKegiatan'])->name('kegiatan')->defaults('bidang', 'distribusi');
                    Route::post('pelengkap', [RkatBidangController::class, 'simpanPelengkap'])->name('pelengkap')->defaults('bidang', 'distribusi');
                    Route::post('{versi}/ajukan', [RkatBidangController::class, 'ajukan'])->name('ajukan')->defaults('bidang', 'distribusi');
                });
            });

        Route::get('disposisi-saya', [DasborPendistribusianController::class, 'disposisiSaya'])->name('disposisi-saya');

        Route::get('saldo-dana', [SaldoDanaController::class, 'index'])
            ->middleware('peran:'.implode(',', RkatBidangAction::PERAN_LIHAT))
            ->name('saldo-dana.index');
        Route::middleware('peran:kabag_pendis_pendag,admin')->group(function () {
            Route::post('saldo-dana/pengaturan', [SaldoDanaController::class, 'simpanPengaturan'])->name('saldo-dana.pengaturan');
            Route::post('saldo-dana/penyesuaian', [SaldoDanaController::class, 'simpanPenyesuaian'])->name('saldo-dana.penyesuaian');
        });

        Route::get('mustahik', [MustahikController::class, 'index'])->name('mustahik.index');
        Route::get('mustahik/cek-duplikat', [MustahikController::class, 'cekDuplikat'])->name('mustahik.cek-duplikat');
        Route::middleware('bidang:distribusi,create')->group(function () {
            Route::get('mustahik/impor', [MustahikController::class, 'imporIndex'])->name('mustahik.impor.index');
            Route::get('mustahik/impor/template', [MustahikController::class, 'unduhTemplate'])->name('mustahik.impor.template');
            Route::post('mustahik/impor/pratinjau', [MustahikController::class, 'pratinjauImpor'])->name('mustahik.impor.pratinjau');
            Route::post('mustahik/impor/terapkan', [MustahikController::class, 'terapkanImpor'])->name('mustahik.impor.terapkan');
        });
        Route::post('mustahik', [MustahikController::class, 'store'])
            ->middleware('bidang:distribusi,create')
            ->name('mustahik.store');
        Route::get('mustahik/{mustahik}', [MustahikController::class, 'show'])->name('mustahik.show');
        Route::post('mustahik/{mustahik}/verifikasi', [MustahikController::class, 'verifikasi'])
            ->middleware('bidang:distribusi,create')
            ->name('mustahik.verifikasi');
        Route::post('mustahik/{mustahik}/dokumen', [MustahikController::class, 'unggahDokumen'])
            ->middleware('bidang:distribusi,create')
            ->name('mustahik.dokumen');

        Route::get('pemohon', [PemohonController::class, 'index'])->name('pemohon.index');
        Route::get('pemohon/cek-duplikat', [PemohonController::class, 'cekDuplikat'])->name('pemohon.cek-duplikat');
        Route::post('pemohon', [PemohonController::class, 'store'])
            ->middleware('bidang:distribusi,create')
            ->name('pemohon.store');
        Route::get('pemohon/{pemohon}', [PemohonController::class, 'show'])->name('pemohon.show');
        Route::put('pemohon/{pemohon}', [PemohonController::class, 'update'])
            ->middleware('bidang:distribusi,create')
            ->name('pemohon.update');

        Route::get('permohonan', [PermohonanController::class, 'index'])->name('permohonan.index');
        Route::get('permohonan/buat', [PermohonanController::class, 'create'])
            ->middleware('bidang:distribusi,create')
            ->name('permohonan.create');
        Route::get('permohonan/template-penerima', [PermohonanController::class, 'templatePenerima'])
            ->middleware('bidang:distribusi,create')
            ->name('permohonan.template-penerima');
        Route::post('permohonan/pratinjau-excel', [PermohonanController::class, 'pratinjauExcel'])
            ->middleware('bidang:distribusi,create')
            ->name('permohonan.pratinjau-excel');
        Route::get('permohonan/riwayat-penerima', [PermohonanController::class, 'riwayatPenerima'])
            ->name('permohonan.riwayat-penerima');
        Route::get('permohonan/cek-no-agenda', [PermohonanController::class, 'cekNoAgenda'])
            ->middleware('bidang:distribusi,create')
            ->name('permohonan.cek-no-agenda');
        Route::post('permohonan', [PermohonanController::class, 'store'])
            ->middleware('bidang:distribusi,create')
            ->name('permohonan.store');
        Route::get('permohonan/{permohonan}', [PermohonanController::class, 'show'])->name('permohonan.show');
        Route::get('permohonan/{permohonan}/edit', [PermohonanController::class, 'edit'])
            ->middleware('bidang:distribusi,create')
            ->name('permohonan.edit');
        Route::post('permohonan/{permohonan}/perbarui', [PermohonanController::class, 'perbarui'])
            ->middleware('bidang:distribusi,create')
            ->name('permohonan.perbarui');
        Route::post('permohonan/{permohonan}/proses-langkah', [PermohonanController::class, 'prosesLangkah'])
            ->name('permohonan.proses-langkah');
        Route::post('permohonan/{permohonan}/rollback', [PermohonanController::class, 'rollback'])
            ->name('permohonan.rollback');
        Route::post('permohonan/{permohonan}/tolak', [PermohonanController::class, 'tolak'])
            ->name('permohonan.tolak');
        Route::post('permohonan/{permohonan}/tambahan-dana', [PermohonanController::class, 'ajukanTambahanDana'])
            ->name('permohonan.tambahan-dana.ajukan');
        Route::post('permohonan/{permohonan}/tambahan-dana/{tambahanDana}/proses-ketua', [PermohonanController::class, 'prosesTambahanDanaKetua'])
            ->name('permohonan.tambahan-dana.proses-ketua');
        Route::post('permohonan/{permohonan}/tambahan-dana/{tambahanDana}/batalkan', [PermohonanController::class, 'batalkanTambahanDana'])
            ->name('permohonan.tambahan-dana.batalkan');
        Route::get('permohonan/{permohonan}/lembar-disposisi', [PermohonanController::class, 'lembarDisposisiPdf'])
            ->middleware('bidang:distribusi,print')
            ->name('permohonan.lembar-disposisi');
        Route::get('permohonan/{permohonan}/tanda-terima', [PermohonanController::class, 'tandaTerimaPdf'])
            ->middleware('bidang:distribusi,print')
            ->name('permohonan.tanda-terima');

        // Form penyaluran manual ditiadakan; data penyaluran bersumber dari permohonan bantuan.
        Route::get('penyaluran', fn () => to_route('distribusi.permohonan.index', ['status' => 'dicairkan']))->name('penyaluran.index');

        Route::get('berita-acara', [BeritaAcaraPenyaluranController::class, 'index'])->name('berita-acara.index');
        Route::post('berita-acara', [BeritaAcaraPenyaluranController::class, 'store'])
            ->middleware('bidang:distribusi,create')
            ->name('berita-acara.store');
        Route::put('berita-acara/{beritaAcara}', [BeritaAcaraPenyaluranController::class, 'update'])
            ->middleware('bidang:distribusi,create')
            ->name('berita-acara.update');
        Route::post('berita-acara/{beritaAcara}/batalkan', [BeritaAcaraPenyaluranController::class, 'batalkan'])
            ->middleware('bidang:distribusi,create')
            ->name('berita-acara.batalkan');
        Route::post('berita-acara/{beritaAcara}/finalkan', [BeritaAcaraPenyaluranController::class, 'finalkan'])
            ->middleware('bidang:distribusi,create')
            ->name('berita-acara.finalkan');
        Route::get('berita-acara/{beritaAcara}/pdf', [BeritaAcaraPenyaluranController::class, 'pdf'])
            ->middleware('bidang:distribusi,print')
            ->name('berita-acara.pdf');

        Route::get('laporan', [LaporanPendistribusianController::class, 'index'])->name('laporan.index');
        Route::get('laporan/pdf', [LaporanPendistribusianController::class, 'pdf'])
            ->middleware('bidang:distribusi,export')
            ->name('laporan.pdf');
        Route::get('laporan/excel', [LaporanPendistribusianController::class, 'excel'])
            ->middleware('bidang:distribusi,export')
            ->name('laporan.excel');

        Route::get('arsip', [ArsipDokumenController::class, 'redirectDefault'])
            ->defaults('bidang', 'distribusi')
            ->name('arsip.index');
        Route::get('arsip/{dokumen}/berkas', [ArsipDokumenController::class, 'berkas'])
            ->whereNumber('dokumen')
            ->defaults('bidang', 'distribusi')
            ->name('arsip.berkas');
        Route::get('arsip/{kelompok}', [ArsipDokumenController::class, 'index'])
            ->whereIn('kelompok', KategoriDokumen::slugKelompokValid())
            ->defaults('bidang', 'distribusi')
            ->name('arsip.kelompok');
    });
