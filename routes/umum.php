<?php

use App\Actions\Rkat\RkatBidangAction;
use App\Http\Controllers\Pkp\ArsipDokumenController;
use App\Http\Controllers\RkatBidangController;
use App\Http\Controllers\Umum\AmilController;
use App\Http\Controllers\Umum\ArsipSuratController;
use App\Http\Controllers\Umum\AsetController;
use App\Http\Controllers\Umum\JabatanController;
use App\Http\Controllers\Umum\PenyusutanAsetController;
use App\Http\Controllers\Umum\SuratKeluarController;
use App\Http\Controllers\Umum\SuratMasukController;
use App\Http\Controllers\Umum\TemplateSuratController;
use App\Http\Controllers\Umum\UpzController;
use App\Models\KategoriDokumen;
use App\Services\Sdm\AksesSdmService;
use App\Services\Umum\AksesAsetService;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'bidang:umum,view'])
    ->prefix('umum')
    ->name('umum.')
    ->group(function () {
        Route::prefix('rkat')
            ->name('rkat.')
            ->middleware('peran:'.implode(',', RkatBidangAction::PERAN_LIHAT))
            ->group(function () {
                Route::get('/', [RkatBidangController::class, 'index'])->name('index')->defaults('bidang', 'umum');
                Route::middleware('peran:kabag_sau,admin')->group(function () {
                    Route::post('jenis-kegiatan', [RkatBidangController::class, 'simpanJenisKegiatan'])->name('jenis-kegiatan')->defaults('bidang', 'umum');
                    Route::post('kegiatan', [RkatBidangController::class, 'simpanKegiatan'])->name('kegiatan')->defaults('bidang', 'umum');
                    Route::post('pelengkap', [RkatBidangController::class, 'simpanPelengkap'])->name('pelengkap')->defaults('bidang', 'umum');
                    Route::post('{versi}/ajukan', [RkatBidangController::class, 'ajukan'])->name('ajukan')->defaults('bidang', 'umum');
                });
            });

        Route::get('upz', [UpzController::class, 'index'])->name('upz.index');
        Route::post('upz', [UpzController::class, 'store'])
            ->middleware('bidang:umum,create')
            ->name('upz.store');
        Route::post('upz/toggle-aktif', [UpzController::class, 'toggleAktif'])
            ->middleware('bidang:umum,update')
            ->name('upz.toggle-aktif');
        Route::get('upz/laporan-setoran', [UpzController::class, 'laporanSetoran'])->name('upz.laporan-setoran');
        Route::get('upz/{upz}', [UpzController::class, 'show'])->name('upz.show');
        Route::post('upz/{upz}/sk', [UpzController::class, 'storeSk'])
            ->middleware('bidang:umum,create')
            ->name('upz.sk.store');

        Route::prefix('surat')->name('surat.')->group(function () {
            Route::get('template', [TemplateSuratController::class, 'index'])->name('template.index');
            Route::post('template/jenis', [TemplateSuratController::class, 'simpanJenis'])
                ->middleware('bidang:umum,create')
                ->name('template.jenis.simpan');
            Route::post('template/jenis/toggle-aktif', [TemplateSuratController::class, 'toggleJenis'])
                ->middleware('bidang:umum,update')
                ->name('template.jenis.toggle');
            Route::post('template/isi', [TemplateSuratController::class, 'simpanTemplate'])
                ->middleware('bidang:umum,create')
                ->name('template.isi.simpan');
            Route::post('template/isi/toggle-aktif', [TemplateSuratController::class, 'toggleTemplate'])
                ->middleware('bidang:umum,update')
                ->name('template.isi.toggle');

            Route::get('masuk', [SuratMasukController::class, 'index'])->name('masuk.index');
            Route::post('masuk', [SuratMasukController::class, 'store'])
                ->middleware('bidang:umum,create')
                ->name('masuk.store');
            Route::get('masuk/{suratMasuk}', [SuratMasukController::class, 'show'])->name('masuk.show');
            Route::put('masuk/{suratMasuk}', [SuratMasukController::class, 'update'])
                ->middleware('bidang:umum,update')
                ->name('masuk.update');
            Route::post('masuk/{suratMasuk}/teruskan-ketua', [SuratMasukController::class, 'teruskanKetua'])
                ->name('masuk.teruskan-ketua');
            Route::post('masuk/{suratMasuk}/disposisi', [SuratMasukController::class, 'disposisi'])
                ->name('masuk.disposisi');
            Route::post('masuk/{suratMasuk}/disposisi/{disposisiSurat}/selesai', [SuratMasukController::class, 'selesaikanDisposisi'])
                ->name('masuk.disposisi.selesai');
            Route::post('masuk/{suratMasuk}/tutup', [SuratMasukController::class, 'tutup'])
                ->name('masuk.tutup');
            Route::get('masuk/{suratMasuk}/lembar-disposisi-pdf', [SuratMasukController::class, 'lembarDisposisiPdf'])
                ->name('masuk.lembar-disposisi-pdf');

            Route::get('keluar', [SuratKeluarController::class, 'index'])->name('keluar.index');
            Route::get('keluar/buat', [SuratKeluarController::class, 'create'])
                ->middleware('bidang:umum,create')
                ->name('keluar.create');
            Route::post('keluar', [SuratKeluarController::class, 'store'])
                ->middleware('bidang:umum,create')
                ->name('keluar.store');
            Route::get('keluar/{suratKeluar}', [SuratKeluarController::class, 'show'])->name('keluar.show');
            Route::get('keluar/{suratKeluar}/edit', [SuratKeluarController::class, 'edit'])
                ->middleware('bidang:umum,update')
                ->name('keluar.edit');
            Route::put('keluar/{suratKeluar}', [SuratKeluarController::class, 'update'])
                ->middleware('bidang:umum,update')
                ->name('keluar.update');
            Route::post('keluar/{suratKeluar}/ajukan', [SuratKeluarController::class, 'ajukan'])
                ->middleware('bidang:umum,update')
                ->name('keluar.ajukan');
            Route::post('keluar/{suratKeluar}/setujui', [SuratKeluarController::class, 'setujui'])
                ->middleware('bidang:umum,approve')
                ->name('keluar.setujui');
            Route::post('keluar/{suratKeluar}/revisi', [SuratKeluarController::class, 'revisi'])
                ->middleware('bidang:umum,approve')
                ->name('keluar.revisi');
            Route::post('keluar/{suratKeluar}/batalkan', [SuratKeluarController::class, 'batalkan'])
                ->name('keluar.batalkan');
            Route::get('keluar/{suratKeluar}/pdf', [SuratKeluarController::class, 'pdf'])
                ->name('keluar.pdf');

            Route::get('arsip', [ArsipSuratController::class, 'index'])->name('arsip.index');
            Route::get('arsip/excel', [ArsipSuratController::class, 'exportExcel'])->name('arsip.excel');
            Route::get('arsip/pdf', [ArsipSuratController::class, 'exportPdf'])->name('arsip.pdf');
        });

        Route::prefix('aset')
            ->name('aset.')
            ->middleware('peran:'.implode(',', AksesAsetService::PERAN_LIHAT_ASET))
            ->group(function () {
                Route::get('/', [AsetController::class, 'index'])->name('index');
                Route::post('/', [AsetController::class, 'store'])
                    ->middleware('bidang:umum,create')
                    ->name('store');
                Route::get('stiker-batch-pdf', [AsetController::class, 'stikerBatchPdf'])->name('stiker-batch-pdf');
                Route::get('ekspor-excel', [AsetController::class, 'exportExcel'])->name('ekspor-excel');
                Route::get('ekspor-pdf', [AsetController::class, 'exportPdf'])->name('ekspor-pdf');

                Route::post('kategori', [AsetController::class, 'simpanKategori'])
                    ->middleware('bidang:umum,create')
                    ->name('kategori.simpan');
                Route::post('kategori/toggle-aktif', [AsetController::class, 'toggleKategori'])
                    ->middleware('bidang:umum,update')
                    ->name('kategori.toggle');
                Route::post('kondisi', [AsetController::class, 'simpanKondisi'])
                    ->middleware('bidang:umum,create')
                    ->name('kondisi.simpan');
                Route::post('kondisi/toggle-aktif', [AsetController::class, 'toggleKondisi'])
                    ->middleware('bidang:umum,update')
                    ->name('kondisi.toggle');

                Route::prefix('penyusutan')->name('penyusutan.')->middleware('fitur:penyusutan_aset')->group(function () {
                    Route::get('/', [PenyusutanAsetController::class, 'index'])->name('index');
                    Route::post('periode', [PenyusutanAsetController::class, 'buatPeriode'])->name('periode.store');
                    Route::post('{periode}/jalankan', [PenyusutanAsetController::class, 'jalankan'])
                        ->whereNumber('periode')
                        ->name('jalankan');
                    Route::post('{periode}/tutup', [PenyusutanAsetController::class, 'tutup'])
                        ->whereNumber('periode')
                        ->name('tutup');
                    Route::post('{periode}/buka-kembali', [PenyusutanAsetController::class, 'bukaKembali'])
                        ->whereNumber('periode')
                        ->name('buka-kembali');
                    Route::get('{periode}/ekspor-excel', [PenyusutanAsetController::class, 'exportExcel'])
                        ->whereNumber('periode')
                        ->name('ekspor-excel');
                    Route::get('{periode}/ekspor-pdf', [PenyusutanAsetController::class, 'exportPdf'])
                        ->whereNumber('periode')
                        ->name('ekspor-pdf');
                });

                Route::get('{aset}', [AsetController::class, 'show'])
                    ->whereNumber('aset')
                    ->name('show');
                Route::match(['put', 'post'], '{aset}', [AsetController::class, 'update'])
                    ->whereNumber('aset')
                    ->middleware('bidang:umum,update')
                    ->name('update');
                Route::post('{aset}/hapus-buku/ajukan', [AsetController::class, 'ajukanHapusBuku'])
                    ->whereNumber('aset')
                    ->middleware('bidang:umum,update')
                    ->name('hapus-buku.ajukan');
                Route::post('{aset}/hapus-buku/putuskan', [AsetController::class, 'putuskanHapusBuku'])
                    ->whereNumber('aset')
                    ->middleware('bidang:umum,approve')
                    ->name('hapus-buku.putuskan');
                Route::get('{aset}/stiker-pdf', [AsetController::class, 'stikerSatuanPdf'])
                    ->whereNumber('aset')
                    ->name('stiker-pdf');
            });

        Route::prefix('sdm')
            ->name('sdm.')
            ->middleware('peran:'.implode(',', AksesSdmService::PERAN_LIHAT_SDM))
            ->group(function () {
                Route::prefix('amil')->name('amil.')->group(function () {
                    Route::get('/', [AmilController::class, 'index'])->name('index');
                    Route::get('ekspor-excel', [AmilController::class, 'exportExcel'])->name('ekspor-excel');
                    Route::get('{amil}', [AmilController::class, 'show'])->whereNumber('amil')->name('show');

                    Route::middleware('peran:'.implode(',', AksesSdmService::PERAN_KELOLA_SDM))->group(function () {
                        Route::post('/', [AmilController::class, 'store'])->name('store');
                        Route::match(['put', 'patch', 'post'], '{amil}', [AmilController::class, 'update'])
                            ->whereNumber('amil')
                            ->name('update');
                        Route::post('{amil}/status', [AmilController::class, 'ubahStatus'])
                            ->whereNumber('amil')
                            ->name('status');
                        Route::post('{amil}/foto', [AmilController::class, 'unggahFoto'])
                            ->whereNumber('amil')
                            ->name('foto.store');
                        Route::delete('{amil}/foto', [AmilController::class, 'hapusFoto'])
                            ->whereNumber('amil')
                            ->name('foto.destroy');
                        Route::post('{amil}/dokumen', [AmilController::class, 'simpanDokumen'])
                            ->whereNumber('amil')
                            ->name('dokumen.store');
                        Route::post('{amil}/dokumen/{dokumen}/arsipkan', [AmilController::class, 'arsipkanDokumen'])
                            ->whereNumber(['amil', 'dokumen'])
                            ->name('dokumen.arsipkan');
                    });
                });

                Route::prefix('jabatan')->name('jabatan.')->group(function () {
                    Route::get('/', [JabatanController::class, 'index'])->name('index');
                    Route::middleware('peran:'.implode(',', AksesSdmService::PERAN_KELOLA_SDM))->group(function () {
                        Route::post('/', [JabatanController::class, 'simpan'])->name('simpan');
                        Route::post('toggle-aktif', [JabatanController::class, 'toggleAktif'])->name('toggle');
                    });
                });
            });

        Route::get('arsip', [ArsipDokumenController::class, 'redirectDefault'])
            ->defaults('bidang', 'umum')
            ->name('arsip.index');
        Route::get('arsip/{dokumen}/berkas', [ArsipDokumenController::class, 'berkas'])
            ->whereNumber('dokumen')
            ->defaults('bidang', 'umum')
            ->name('arsip.berkas');
        Route::get('arsip/{kelompok}', [ArsipDokumenController::class, 'index'])
            ->whereIn('kelompok', KategoriDokumen::slugKelompokValid())
            ->defaults('bidang', 'umum')
            ->name('arsip.kelompok');
    });
