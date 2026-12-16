<?php

use App\Http\Controllers\Pkp\ArsipDokumenController;
use App\Http\Controllers\Pkp\DasborPkpController;
use App\Http\Controllers\Pkp\LaporanKinerjaController;
use App\Http\Controllers\Pkp\PemetaanKegiatanController;
use App\Http\Controllers\Pkp\PlottingPengendalianController;
use App\Http\Controllers\Pkp\RealisasiController;
use App\Http\Controllers\Pkp\TahunAnggaranController;
use App\Http\Controllers\Umum\UpzController;
use App\Models\KategoriDokumen;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'bidang:pkp,view'])->prefix('pkp')->name('pkp.')->group(function () {
    Route::get('/', [DasborPkpController::class, 'index'])->name('index');
    Route::get('kinerja-pdf', [DasborPkpController::class, 'unduhPdf'])
        ->middleware('bidang:pkp,print')
        ->name('kinerja.pdf');
    Route::get('laporan-setoran-upz', [UpzController::class, 'laporanSetoran'])->name('laporan-setoran-upz');

    // Arsip Dokumen PKP (ARS-T01 / ARS-T03)
    Route::get('arsip', [ArsipDokumenController::class, 'redirectDefault'])
        ->defaults('bidang', 'pkp')
        ->name('arsip.index');
    Route::post('arsip', [ArsipDokumenController::class, 'simpan'])
        ->middleware('bidang:pkp,create')
        ->name('arsip.simpan');
    Route::post('arsip/{dokumen}/sahkan', [ArsipDokumenController::class, 'sahkan'])
        ->middleware('bidang:pkp,approve')
        ->name('arsip.sahkan');
    Route::post('arsip/{dokumen}/cabut', [ArsipDokumenController::class, 'cabut'])
        ->middleware('bidang:pkp,approve')
        ->name('arsip.cabut');
    Route::get('arsip/{dokumen}/berkas', [ArsipDokumenController::class, 'berkas'])
        ->whereNumber('dokumen')
        ->defaults('bidang', 'pkp')
        ->name('arsip.berkas');
    Route::get('arsip/{kelompok}', [ArsipDokumenController::class, 'index'])
        ->whereIn('kelompok', KategoriDokumen::slugKelompokValid())
        ->defaults('bidang', 'pkp')
        ->name('arsip.kelompok');

    // Tahun Anggaran
    Route::post('tahun-anggaran', [TahunAnggaranController::class, 'store'])
        ->middleware('bidang:pkp,create')
        ->name('tahun-anggaran.store');
    Route::post('tahun-anggaran/status', [TahunAnggaranController::class, 'ubahStatus'])
        ->middleware('bidang:pkp,approve')
        ->name('tahun-anggaran.status');

    // Kegiatan & Pemetaan Pos (PRC-06)
    Route::get('kegiatan', [PemetaanKegiatanController::class, 'index'])->name('kegiatan.index');
    Route::post('kegiatan', [PemetaanKegiatanController::class, 'store'])
        ->middleware('bidang:pkp,update')
        ->name('kegiatan.store');

    // Realisasi (PRC-02 / PRC-T04)
    Route::get('realisasi', [RealisasiController::class, 'index'])->name('realisasi');
    Route::post('realisasi/manual', [RealisasiController::class, 'storeManual'])
        ->middleware('bidang:pkp,create')
        ->name('realisasi.manual');
    Route::post('realisasi/kunci', [RealisasiController::class, 'kunci'])
        ->middleware('bidang:pkp,approve')
        ->name('realisasi.kunci');
    Route::get('realisasi/pdf', [RealisasiController::class, 'cetakPdf'])
        ->middleware('bidang:pkp,print')
        ->name('realisasi.pdf');
    Route::get('realisasi/excel', [RealisasiController::class, 'eksporExcel'])
        ->middleware('bidang:pkp,export')
        ->name('realisasi.excel');

    // Plotting (Pengendalian) — independen dari RKAT
    Route::get('plotting', [PlottingPengendalianController::class, 'index'])->name('plotting');
    Route::post('plotting', [PlottingPengendalianController::class, 'store'])
        ->middleware('peran:perencanaan,kabag_pkp,admin')
        ->name('plotting.simpan');
    Route::post('plotting/kunci', [PlottingPengendalianController::class, 'kunci'])
        ->middleware('peran:kabag_pkp,waka_3,ketua,admin')
        ->name('plotting.kunci');
    Route::get('plotting/pdf', [PlottingPengendalianController::class, 'cetakPdf'])
        ->middleware('bidang:pkp,print')
        ->name('plotting.pdf');
    Route::get('plotting/excel', [PlottingPengendalianController::class, 'eksporExcel'])
        ->middleware('bidang:pkp,export')
        ->name('plotting.excel');

    // Laporan Kinerja Tahunan & 5 Tahunan (PRC-T07)
    Route::get('kinerja', [LaporanKinerjaController::class, 'index'])->name('kinerja');
    Route::post('kinerja', [LaporanKinerjaController::class, 'store'])
        ->middleware('bidang:pkp,create')
        ->name('kinerja.store');
    Route::get('kinerja/{laporanKinerja}', [LaporanKinerjaController::class, 'show'])->name('kinerja.show');
    Route::put('kinerja/{laporanKinerja}', [LaporanKinerjaController::class, 'update'])
        ->middleware('bidang:pkp,update')
        ->name('kinerja.update');
    Route::post('kinerja/{laporanKinerja}/sahkan', [LaporanKinerjaController::class, 'sahkan'])
        ->middleware('bidang:pkp,approve')
        ->name('kinerja.sahkan');
    Route::post('kinerja/{laporanKinerja}/revisi', [LaporanKinerjaController::class, 'revisi'])
        ->middleware('bidang:pkp,create')
        ->name('kinerja.revisi');
    Route::post('kinerja/{laporanKinerja}/arsipkan', [LaporanKinerjaController::class, 'arsipkan'])
        ->name('kinerja.arsipkan');
    Route::get('kinerja/{laporanKinerja}/pdf', [LaporanKinerjaController::class, 'cetakPdf'])
        ->middleware('bidang:pkp,print')
        ->name('kinerja.cetak-pdf');
});
