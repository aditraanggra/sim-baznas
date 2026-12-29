<?php

use App\Http\Controllers\Pkp\Bku\BkuCashOpnameController;
use App\Http\Controllers\Pkp\Bku\BkuDebitController;
use App\Http\Controllers\Pkp\Bku\BkuKreditController;
use App\Http\Controllers\Pkp\Bku\BkuLaporanBulananController;
use App\Http\Controllers\Pkp\Bku\BkuMateraiController;
use App\Http\Controllers\Pkp\Bku\BkuNotaController;
use App\Http\Controllers\Pkp\Bku\BkuPencairanController;
use App\Http\Controllers\Pkp\Bku\BkuSlipGajiController;
use App\Http\Controllers\Pkp\Bku\BkuVerifikasiController;
use App\Http\Controllers\Pkp\BkuController;
use App\Http\Controllers\Pkp\BukuBesarController;
use App\Http\Controllers\Pkp\CashOpnameController;
use App\Http\Controllers\Pkp\CoaController;
use App\Http\Controllers\Pkp\JurnalController;
use App\Http\Controllers\Pkp\LaporanKeuanganController;
use App\Http\Controllers\Pkp\PengeluaranKasController;
use App\Http\Controllers\Pkp\PosisiKeuanganManualController;
use App\Http\Controllers\Pkp\RekapRekeningController;
use App\Services\Keuangan\AksesKeuanganService;
use Illuminate\Support\Facades\Route;

$peranKelolaAtauSetujui = array_values(array_unique([
    ...AksesKeuanganService::PERAN_KELOLA,
    ...AksesKeuanganService::PERAN_SETUJUI,
]));

Route::middleware([
    'auth',
    'bidang:pkp,view',
    AksesKeuanganService::middlewarePeran(AksesKeuanganService::PERAN_LIHAT),
])
    ->prefix('pkp/keuangan')
    ->name('pkp.keuangan.')
    ->group(function () use ($peranKelolaAtauSetujui): void {
        // KEU-T01: COA & Pengaturan
        Route::middleware('fitur:akuntansi_psak109')->group(function (): void {
            Route::get('coa', [CoaController::class, 'index'])->name('coa.index');
            Route::get('coa/template-impor', [CoaController::class, 'unduhTemplateImpor'])->name('coa.template-impor');

            Route::middleware([AksesKeuanganService::middlewarePeran(AksesKeuanganService::PERAN_KELOLA)])->group(function (): void {
                Route::post('coa', [CoaController::class, 'simpan'])->name('coa.simpan');
                Route::post('coa/{coa}/toggle-aktif', [CoaController::class, 'toggleAktif'])->name('coa.toggle-aktif');
                Route::post('coa/impor/pratinjau', [CoaController::class, 'pratinjauImpor'])->name('coa.impor.pratinjau');
                Route::post('coa/impor/terapkan', [CoaController::class, 'terapkanImpor'])->name('coa.impor.terapkan');
                Route::post('pengaturan', [CoaController::class, 'simpanPengaturan'])->name('pengaturan.simpan');
            });
        });

        // KEU-T02: Buku Kas Umum (BKU)
        Route::get('bku', [BkuController::class, 'index'])->name('bku.index');
        Route::get('bku/pdf', [BkuController::class, 'eksporPdf'])->name('bku.pdf');
        Route::get('bku/excel', [BkuController::class, 'eksporExcel'])->name('bku.excel');

        // KEU-T03: Pengeluaran Kas, Mutasi Kas/Bank, dan Pengembalian Sisa Dana
        Route::get('pengeluaran', [PengeluaranKasController::class, 'index'])->name('pengeluaran.index');
        Route::middleware([AksesKeuanganService::middlewarePeran(AksesKeuanganService::PERAN_KELOLA)])->group(function (): void {
            Route::get('pengeluaran/buat', [PengeluaranKasController::class, 'create'])->name('pengeluaran.create');
            Route::post('pengeluaran', [PengeluaranKasController::class, 'store'])->name('pengeluaran.store');
            Route::post('pengeluaran/pengembalian-sisa', [PengeluaranKasController::class, 'simpanPengembalianSisa'])
                ->name('pengeluaran.pengembalian-sisa.store');
            Route::get('pengeluaran/{pengeluaran}/ubah', [PengeluaranKasController::class, 'edit'])->name('pengeluaran.edit');
            Route::post('pengeluaran/{pengeluaran}/ajukan', [PengeluaranKasController::class, 'ajukan'])->name('pengeluaran.ajukan');
            Route::post('pengeluaran/{pengeluaran}/finalkan-penyaluran', [PengeluaranKasController::class, 'finalkanPenyaluran'])
                ->name('pengeluaran.finalkan-penyaluran');
        });
        Route::post('pengeluaran/pengembalian-sisa/{pengembalian}/batalkan', [PengeluaranKasController::class, 'batalkanPengembalianSisa'])
            ->middleware(AksesKeuanganService::middlewarePeran(AksesKeuanganService::PERAN_SETUJUI))
            ->name('pengeluaran.pengembalian-sisa.batalkan');
        Route::get('pengeluaran/pengembalian-sisa/{pengembalian}/tanda-terima', [PengeluaranKasController::class, 'cetakTandaTerimaPengembalian'])
            ->name('pengeluaran.pengembalian-sisa.tanda-terima');
        Route::get('pengeluaran/pengembalian-sisa/{pengembalian}/bukti', [PengeluaranKasController::class, 'unduhBuktiPengembalian'])
            ->name('pengeluaran.pengembalian-sisa.bukti');
        Route::post('pengeluaran/{pengeluaran}/setujui', [PengeluaranKasController::class, 'setujui'])
            ->middleware(AksesKeuanganService::middlewarePeran(AksesKeuanganService::PERAN_SETUJUI))
            ->name('pengeluaran.setujui');
        Route::post('pengeluaran/{pengeluaran}/batalkan', [PengeluaranKasController::class, 'batalkan'])
            ->middleware(AksesKeuanganService::middlewarePeran($peranKelolaAtauSetujui))
            ->name('pengeluaran.batalkan');
        Route::get('pengeluaran/{pengeluaran}', [PengeluaranKasController::class, 'show'])->name('pengeluaran.show');
        Route::get('pengeluaran/{pengeluaran}/kwitansi', [PengeluaranKasController::class, 'cetakKwitansi'])->name('pengeluaran.kwitansi');
        Route::get('pengeluaran/{pengeluaran}/bukti', [PengeluaranKasController::class, 'unduhBukti'])->name('pengeluaran.bukti');

        // KEU-T04: Cash Opname
        Route::get('cash-opname', [CashOpnameController::class, 'index'])->name('cash-opname.index');
        Route::get('cash-opname/saldo-buku', [CashOpnameController::class, 'pratinjauSaldoBuku'])->name('cash-opname.saldo-buku');
        Route::middleware([AksesKeuanganService::middlewarePeran(AksesKeuanganService::PERAN_KELOLA)])->group(function (): void {
            Route::post('cash-opname', [CashOpnameController::class, 'store'])->name('cash-opname.store');
            Route::post('cash-opname/{cashOpname}/finalkan', [CashOpnameController::class, 'finalkan'])->name('cash-opname.finalkan');
            Route::post('cash-opname/{cashOpname}/jurnal-selisih', [JurnalController::class, 'buatJurnalSelisihOpname'])
                ->middleware('fitur:akuntansi_psak109')
                ->name('cash-opname.jurnal-selisih');
        });
        Route::post('cash-opname/{cashOpname}/batalkan', [CashOpnameController::class, 'batalkan'])
            ->middleware(AksesKeuanganService::middlewarePeran($peranKelolaAtauSetujui))
            ->name('cash-opname.batalkan');
        Route::get('cash-opname/{cashOpname}', [CashOpnameController::class, 'show'])->name('cash-opname.show');
        Route::get('cash-opname/{cashOpname}/berita-acara', [CashOpnameController::class, 'cetakBeritaAcara'])->name('cash-opname.berita-acara');

        // KEU-T05 & KEU-T06: Jurnal, Template, Periode Akuntansi, Buku Besar, Neraca Saldo & Laporan PSAK 109
        Route::middleware('fitur:akuntansi_psak109')->group(function (): void {
            Route::get('jurnal', [JurnalController::class, 'index'])->name('jurnal.index');
            Route::get('template-jurnal', [JurnalController::class, 'templateIndex'])->name('jurnal.template');
            Route::middleware([AksesKeuanganService::middlewarePeran(AksesKeuanganService::PERAN_KELOLA)])->group(function (): void {
                Route::get('jurnal/buat', [JurnalController::class, 'create'])->name('jurnal.create');
                Route::post('jurnal', [JurnalController::class, 'store'])->name('jurnal.store');
                Route::post('jurnal/sinkron-cutover', [JurnalController::class, 'sinkronCutover'])->name('jurnal.sinkron-cutover');
                Route::get('jurnal/{jurnal}/ubah', [JurnalController::class, 'edit'])->name('jurnal.edit');
                Route::post('jurnal/{jurnal}/batalkan', [JurnalController::class, 'batalkan'])->name('jurnal.batalkan');
                Route::post('template-jurnal', [JurnalController::class, 'simpanTemplate'])->name('jurnal.template.simpan');
            });
            Route::middleware([AksesKeuanganService::middlewarePeran(AksesKeuanganService::PERAN_POSTING_JURNAL)])->group(function (): void {
                Route::post('jurnal/posting-massal', [JurnalController::class, 'postingMassal'])->name('jurnal.posting-massal');
                Route::post('jurnal/{jurnal}/posting', [JurnalController::class, 'posting'])->name('jurnal.posting');
                Route::post('jurnal/{jurnal}/jurnal-balik', [JurnalController::class, 'jurnalBalik'])->name('jurnal.jurnal-balik');
            });
            Route::middleware([AksesKeuanganService::middlewarePeran(AksesKeuanganService::PERAN_SETUJUI)])->group(function (): void {
                Route::post('periode/{periode}/tutup', [JurnalController::class, 'tutupPeriode'])->name('periode.tutup');
                Route::post('periode/{periode}/buka', [JurnalController::class, 'bukaPeriode'])->name('periode.buka');
            });
            Route::get('jurnal/{jurnal}', [JurnalController::class, 'show'])->name('jurnal.show');
            Route::get('jurnal/{jurnal}/pdf', [JurnalController::class, 'cetakPdf'])->name('jurnal.pdf');

            Route::get('buku-besar', [BukuBesarController::class, 'index'])->name('buku-besar.index');
            Route::get('buku-besar/pdf', [BukuBesarController::class, 'eksporPdf'])->name('buku-besar.pdf');
            Route::get('buku-besar/excel', [BukuBesarController::class, 'eksporExcel'])->name('buku-besar.excel');

            // KEU-T06: Laporan Keuangan PSAK 109/409, CaLK & Pengesahan
            Route::get('laporan', [LaporanKeuanganController::class, 'index'])->name('laporan.index');
            Route::middleware([AksesKeuanganService::middlewarePeran(AksesKeuanganService::PERAN_KELOLA)])->group(function (): void {
                Route::post('laporan', [LaporanKeuanganController::class, 'store'])->name('laporan.store');
                Route::post('laporan/{laporan}/revisi', [LaporanKeuanganController::class, 'revisi'])->name('laporan.revisi');
                Route::post('laporan/{laporan}/arsipkan', [LaporanKeuanganController::class, 'arsipkan'])->name('laporan.arsipkan');
            });
            Route::post('laporan/{laporan}/sahkan', [LaporanKeuanganController::class, 'sahkan'])
                ->middleware(AksesKeuanganService::middlewarePeran(AksesKeuanganService::PERAN_SETUJUI))
                ->name('laporan.sahkan');
            Route::get('laporan/{laporan}', [LaporanKeuanganController::class, 'show'])->name('laporan.show');
            Route::get('laporan/{laporan}/pdf', [LaporanKeuanganController::class, 'eksporPdf'])->name('laporan.pdf');
            Route::get('laporan/{laporan}/excel', [LaporanKeuanganController::class, 'eksporExcel'])->name('laporan.excel');
        });

        // Posisi Keuangan Manual (Format Cetak & Saldo Rekening)
        Route::get('posisi-keuangan/format-cetak', [PosisiKeuanganManualController::class, 'formatCetak'])
            ->name('posisi.format-cetak');
        Route::get('posisi-keuangan/saldo-rekening', [PosisiKeuanganManualController::class, 'saldoRekening'])
            ->name('posisi.saldo-rekening');
        Route::middleware([AksesKeuanganService::middlewarePeran(AksesKeuanganService::PERAN_KELOLA)])->group(function (): void {
            Route::post('posisi-keuangan', [PosisiKeuanganManualController::class, 'store'])->name('posisi.simpan');
            Route::post('posisi-keuangan/{laporan}/finalkan', [PosisiKeuanganManualController::class, 'finalkan'])->name('posisi.finalkan');
            Route::post('posisi-keuangan/{laporan}/arsipkan', [PosisiKeuanganManualController::class, 'arsipkan'])->name('posisi.arsipkan');
        });
        Route::post('posisi-keuangan/{laporan}/buka-kunci', [PosisiKeuanganManualController::class, 'bukaKunci'])
            ->middleware(AksesKeuanganService::middlewarePeran(AksesKeuanganService::PERAN_SETUJUI))
            ->name('posisi.buka-kunci');
        Route::get('posisi-keuangan/{laporan}/pdf', [PosisiKeuanganManualController::class, 'cetakPdf'])
            ->name('posisi.pdf');
        Route::get('posisi-keuangan/{laporan}/excel', [PosisiKeuanganManualController::class, 'eksporExcel'])
            ->name('posisi.excel');

        // Rekap Transaksi Rekening
        Route::get('rekap-rekening', [RekapRekeningController::class, 'index'])
            ->name('rekap-rekening.index');
        Route::get('rekap-rekening/saldo-cutoff', [RekapRekeningController::class, 'saldoCutoff'])
            ->name('rekap-rekening.saldo-cutoff');
        Route::get('rekap-rekening/pdf', [RekapRekeningController::class, 'eksporPdf'])
            ->name('rekap-rekening.pdf');
        Route::get('rekap-rekening/excel', [RekapRekeningController::class, 'eksporExcel'])
            ->name('rekap-rekening.excel');
        Route::get('rekap-rekening/bank/{rekening}', [RekapRekeningController::class, 'bukuMutasi'])
            ->name('rekap-rekening.buku-mutasi');

        Route::middleware([AksesKeuanganService::middlewarePeran(AksesKeuanganService::PERAN_KELOLA)])->group(function (): void {
            Route::post('rekap-rekening/saldo-awal', [RekapRekeningController::class, 'simpanSaldoAwal'])
                ->name('rekap-rekening.saldo-awal');
            Route::post('rekap-rekening/masuk', [RekapRekeningController::class, 'simpanMasuk'])
                ->name('rekap-rekening.masuk');
            Route::post('rekap-rekening/keluar', [RekapRekeningController::class, 'simpanKeluar'])
                ->name('rekap-rekening.keluar');
            Route::post('rekap-rekening/finalkan-massal', [RekapRekeningController::class, 'finalkanMassal'])
                ->name('rekap-rekening.finalkan-massal');
            Route::post('rekap-rekening/{transaksi}/finalkan', [RekapRekeningController::class, 'finalkan'])
                ->name('rekap-rekening.finalkan');
        });

        Route::post('rekap-rekening/{transaksi}/batalkan', [RekapRekeningController::class, 'batalkan'])
            ->middleware(AksesKeuanganService::middlewarePeran($peranKelolaAtauSetujui))
            ->name('rekap-rekening.batalkan');
        Route::get('rekap-rekening/{transaksi}/bukti', [RekapRekeningController::class, 'unduhBukti'])
            ->name('rekap-rekening.bukti');

        // =========================================================================
        // Modul BKU Amil (13 Menu Keuangan: Transaksi, Materai, Laporan, Penggajian)
        // =========================================================================

        // 1. Debit (Masuk)
        Route::prefix('debit')->name('debit.')->group(function (): void {
            Route::get('/', [BkuDebitController::class, 'index'])->name('index');
            Route::get('excel', [BkuDebitController::class, 'excel'])->name('excel');
            Route::get('cetak', [BkuDebitController::class, 'cetak'])->name('cetak');

            Route::middleware([AksesKeuanganService::middlewarePeran(AksesKeuanganService::PERAN_KELOLA)])->group(function (): void {
                Route::post('/', [BkuDebitController::class, 'store'])->name('store');
                Route::delete('massal', [BkuDebitController::class, 'hapusMassal'])->name('hapus-massal');
                Route::post('impor', [BkuDebitController::class, 'impor'])->name('impor');
                Route::get('template-impor', [BkuDebitController::class, 'templateImpor'])->name('template-impor');
            });
        });

        // 2. Kredit (Keluar) & Kwitansi
        Route::prefix('kredit')->name('kredit.')->group(function (): void {
            Route::get('/', [BkuKreditController::class, 'index'])->name('index');
            Route::get('excel', [BkuKreditController::class, 'excel'])->name('excel');
            Route::get('cetak', [BkuKreditController::class, 'cetak'])->name('cetak');
            Route::get('kwitansi', [BkuKreditController::class, 'kwitansi'])->name('kwitansi');

            Route::middleware([AksesKeuanganService::middlewarePeran(AksesKeuanganService::PERAN_KELOLA)])->group(function (): void {
                Route::post('/', [BkuKreditController::class, 'store'])->name('store');
                Route::delete('massal', [BkuKreditController::class, 'hapusMassal'])->name('hapus-massal');
                Route::post('impor', [BkuKreditController::class, 'impor'])->name('impor');
                Route::get('template-impor', [BkuKreditController::class, 'templateImpor'])->name('template-impor');
            });

            Route::get('{kredit}', [BkuKreditController::class, 'show'])->whereNumber('kredit')->name('show');
        });

        // 3. Cash Opname BKU
        Route::prefix('kas-opname')->name('kas-opname.')->group(function (): void {
            Route::get('/', [BkuCashOpnameController::class, 'index'])->name('index');
            Route::middleware([AksesKeuanganService::middlewarePeran(AksesKeuanganService::PERAN_KELOLA)])->group(function (): void {
                Route::post('/', [BkuCashOpnameController::class, 'store'])->name('store');
                Route::delete('massal', [BkuCashOpnameController::class, 'hapusMassal'])->name('hapus-massal');
            });
            Route::get('{opname}', [BkuCashOpnameController::class, 'show'])->whereNumber('opname')->name('show');
            Route::get('{opname}/cetak', [BkuCashOpnameController::class, 'cetak'])->whereNumber('opname')->name('cetak');
        });

        // 4 & 5. Materai (Debit & Kredit)
        Route::prefix('materai/{tipe}')
            ->whereIn('tipe', ['debit', 'kredit'])
            ->name('materai.')
            ->group(function (): void {
                Route::get('/', [BkuMateraiController::class, 'index'])->name('index');
                Route::get('excel', [BkuMateraiController::class, 'excel'])->name('excel');
                Route::get('cetak', [BkuMateraiController::class, 'cetak'])->name('cetak');
                Route::middleware([AksesKeuanganService::middlewarePeran(AksesKeuanganService::PERAN_KELOLA)])->group(function (): void {
                    Route::post('/', [BkuMateraiController::class, 'store'])->name('store');
                    Route::delete('massal', [BkuMateraiController::class, 'hapusMassal'])->name('hapus-massal');
                });
            });

        // 6. Laporan Bulanan
        Route::prefix('laporan-bulanan')->name('laporan-bulanan.')->group(function (): void {
            Route::get('/', [BkuLaporanBulananController::class, 'index'])->name('index');
            Route::get('excel', [BkuLaporanBulananController::class, 'excel'])->name('excel');
            Route::get('cetak', [BkuLaporanBulananController::class, 'cetak'])->name('cetak');
        });

        // 7. Pencairan Dana
        Route::prefix('pencairan')->name('pencairan.')->group(function (): void {
            Route::get('/', [BkuPencairanController::class, 'index'])->name('index');
            Route::middleware([AksesKeuanganService::middlewarePeran(AksesKeuanganService::PERAN_KELOLA)])->group(function (): void {
                Route::post('/', [BkuPencairanController::class, 'store'])->name('store');
                Route::delete('massal', [BkuPencairanController::class, 'hapusMassal'])->name('hapus-massal');
            });
            Route::get('{pencairan}', [BkuPencairanController::class, 'show'])->whereNumber('pencairan')->name('show');
            Route::get('{pencairan}/cetak', [BkuPencairanController::class, 'cetak'])->whereNumber('pencairan')->name('cetak');
        });

        // 8. Verifikasi Data (KETAT: hanya keuangan, kabag_pkp, admin)
        Route::prefix('verifikasi')
            ->name('verifikasi.')
            ->middleware([AksesKeuanganService::middlewarePeran(AksesKeuanganService::PERAN_KELOLA)])
            ->group(function (): void {
                Route::get('/', [BkuVerifikasiController::class, 'index'])->name('index');
                Route::post('unggah', [BkuVerifikasiController::class, 'unggah'])->name('unggah');
                Route::delete('massal', [BkuVerifikasiController::class, 'hapusMassal'])->name('hapus-massal');
                Route::get('template', [BkuVerifikasiController::class, 'template'])->name('template');
                Route::get('cetak', [BkuVerifikasiController::class, 'cetak'])->name('cetak');
                Route::get('{verifikasi}', [BkuVerifikasiController::class, 'show'])->whereNumber('verifikasi')->name('show');
                Route::put('{verifikasi}', [BkuVerifikasiController::class, 'update'])->whereNumber('verifikasi')->name('update');
            });

        // 9. Slip Gaji (KETAT: hanya keuangan, kabag_pkp, admin)
        Route::prefix('slip-gaji')
            ->name('slip-gaji.')
            ->middleware([AksesKeuanganService::middlewarePeran(AksesKeuanganService::PERAN_KELOLA)])
            ->group(function (): void {
                Route::get('/', [BkuSlipGajiController::class, 'index'])->name('index');
                Route::post('pegawai', [BkuSlipGajiController::class, 'simpanPegawai'])->name('pegawai.simpan');
                Route::delete('pegawai/{pegawai}', [BkuSlipGajiController::class, 'hapusPegawai'])->whereNumber('pegawai')->name('pegawai.hapus');
                Route::patch('pegawai/{pegawai}/koperasi', [BkuSlipGajiController::class, 'ubahKoperasi'])->whereNumber('pegawai')->name('pegawai.koperasi');
                Route::post('tanggal', [BkuSlipGajiController::class, 'simpanTanggal'])->name('tanggal');
                Route::post('periode', [BkuSlipGajiController::class, 'buatPeriode'])->name('periode.buat');
                Route::delete('periode', [BkuSlipGajiController::class, 'hapusPeriode'])->name('periode.hapus');
                Route::get('cetak', [BkuSlipGajiController::class, 'cetak'])->name('cetak');
            });

        // 10, 11, 12. Nota Gaji, Nota Mamin, Nota Pendamping
        Route::prefix('nota/{jenis}')
            ->whereIn('jenis', ['gaji', 'mamin', 'pendamping'])
            ->name('nota.')
            ->group(function (): void {
                Route::get('/', [BkuNotaController::class, 'index'])->name('index');
                Route::middleware([AksesKeuanganService::middlewarePeran(AksesKeuanganService::PERAN_KELOLA)])->group(function (): void {
                    Route::post('/', [BkuNotaController::class, 'store'])->name('store');
                    Route::delete('massal', [BkuNotaController::class, 'hapusMassal'])->name('hapus-massal');
                });
                Route::get('{nota}/cetak', [BkuNotaController::class, 'cetak'])->whereNumber('nota')->name('cetak');
            });
    });
