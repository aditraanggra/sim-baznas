# 07 — Halaman Publik, Portal Pimpinan, Katalog PDF & Ekspor Excel

Dokumen ini memetakan seluruh halaman yang dapat diakses **tanpa login** (`/publik/*` dan `/akses/{token}`), serta katalog lengkap **33 berkas template Blade PDF** (`resources/views/pdf/`) dan **23 berkas kelas Export Excel** (`app/Exports/`) supaya masalah cetak/ekspor bisa langsung dituju dalam hitungan detik.

---

## 1. Peta Halaman Publik & Portal Pimpinan (`routes/publik.php`)

Seluruh halaman publik memakai layout `resources/js/layouts/public-layout.tsx` (header hijau BAZNAS, lebar konten ringkas, tanpa menu internal) dan dilindungi `throttle` (rate limit).

| Fitur & URL | Rate Limit | Controller (`app/Http/Controllers/Publik/`) | Model / Service | Halaman React (`resources/js/pages/publik/`) |
|---|---|---|---|---|
| **Beranda Layanan Publik**<br/>`/publik` | `60/menit` | `BerandaPublikController` | — | `publik/index.tsx` |
| **Verifikasi QR Kwitansi Penerimaan**<br/>`/publik/verifikasi-kwitansi/{token}` | `30/menit` | `VerifikasiKwitansiController` | `Kwitansi`, `Penerimaan` *(tanpa data pribadi muzakki)* | `publik/verifikasi-kwitansi.tsx` |
| **Verifikasi QR Surat Keluar**<br/>`/publik/verifikasi-surat/{uuid}` | `30/menit` | `VerifikasiSuratController` | `SuratKeluar` | `publik/verifikasi-surat.tsx` |
| **Verifikasi QR Laporan Kinerja**<br/>`/publik/verifikasi-kinerja/{uuid}` | `30/menit` | `VerifikasiKinerjaController` | `LaporanKinerja` | `publik/verifikasi-kinerja.tsx` |
| **Verifikasi QR Stiker Aset**<br/>`/publik/verifikasi-aset/{uuid}` | `30/menit` | `VerifikasiAsetController` | `Aset` *(non-sensitif, tanpa nominal)* | `publik/verifikasi-aset.tsx` |
| **Verifikasi QR Kwitansi Pengeluaran**<br/>`/publik/verifikasi-pengeluaran/{uuid}` | `30/menit` | `VerifikasiPengeluaranController` | `PengeluaranKas` | `publik/verifikasi-pengeluaran.tsx` |
| **Verifikasi QR Laporan Keuangan PSAK 109**<br/>`/publik/verifikasi-laporan-keuangan/{uuid}` | `30/menit` | `VerifikasiLaporanKeuanganController` | `LaporanKeuangan` | `publik/verifikasi-laporan-keuangan.tsx` |
| **Cek Keaktifan SK UPZ**<br/>`/publik/verifikasi-sk-upz` | `20/menit` | `VerifikasiSkUpzController` | `Upz`, `SkUpz`, View **`v_sk_upz_status`** | `publik/verifikasi-sk-upz.tsx` |
| **Lacak Status Permohonan Bantuan**<br/>`/publik/lacak-permohonan` | `10/menit` | `TrackingPermohonanController` | `Permohonan`, `PermohonanStatusLog` *(cari pakai `kode_tracking` + 4 digit akhir telepon; tanpa nama pelaku internal)* | `publik/lacak-permohonan.tsx` |
| **Portal Pimpinan & PPID (Token Rahasia)**<br/>`/akses/{token}`, `/{token}/kinerja/pdf`, `/{token}/arsip/{uuid}` | `60/menit` | `PortalPimpinanController` | `TautanAkses`, `DokumenArsip`, `AksesDokumenLog`<br/>`Services/Pkp/LaporanPimpinanService` | `publik/portal-pimpinan.tsx` (+ `components/publik/konten-laporan-pimpinan.tsx`)<br/>Jika token dicabut/kedaluwarsa: `publik/tautan-tidak-aktif.tsx` |

> **Titik Rawan Tautan Portal Pimpinan (`/akses/{token}`):**
> Token dikelola oleh Admin di `/pengaturan/tautan-akses` (`Pengaturan/TautanAksesController`), disimpan dalam bentuk hash di `tautan_akses`, dan setiap unduhan dokumen dicatat ke `akses_dokumen_log`. Halaman ini juga otomatis menyertakan header `noindex` agar tidak terindeks mesin pencari.

---

## 2. Katalog Lengkap Template PDF (`resources/views/pdf/`)

**Mesin Utama:** `app/Services/Pdf/DokumenPdfService.php` (DomPDF, kop otomatis dari `config/sisfozis.php`, QR via `app/Services/QrCodeSvg.php`, terbilang via `app/Services/Terbilang.php`).

### A. Layout & Partial Bersama (Ubah Ini Mempengaruhi Banyak PDF Sekaligus)

- `resources/views/pdf/layouts/dokumen.blade.php` — kerangka HTML, CSS cetak A4/A5, watermark DRAFT/SALINAN, penomoran halaman.
- `resources/views/pdf/partials/kop.blade.php` — header kop surat BAZNAS + logo (`public/images/logo-baznas.png` / `config/sisfozis.php` → `kop_surat`).
- `resources/views/pdf/partials/tanda-tangan.blade.php` — blok tanda tangan + kotak QR verifikasi.
- `resources/views/pdf/dokumen-standar.blade.php` — template contoh/uji untuk `tests/Feature/F0/MesinPdfTest.php`.

### B. Template PDF per Modul

| File Blade (`resources/views/pdf/`) | Dipanggil Oleh | Dokumen yang Dihasilkan |
|---|---|---|
| `kwitansi-penerimaan.blade.php` | `Actions/Pengumpulan/CetakKwitansi` | Kwitansi Penerimaan ZIS A5 + QR verifikasi + log cetak ulang |
| `berita-acara-penerimaan.blade.php` | `Controllers/Pengumpulan/BeritaAcaraPenerimaanController@pdf` | Berita Acara Penerimaan Harian (+ penanda Revisi ke-n) |
| `laporan-penerimaan.blade.php` | `Controllers/Pengumpulan/LaporanPenerimaanController@pdf` | Laporan Penerimaan periodik |
| `lembar-disposisi.blade.php` | `Controllers/Distribusi/PermohonanController@lembarDisposisiPdf` | Lembar Disposisi Permohonan Bantuan (jalur paraf berjenjang) |
| `tanda-terima-permohonan.blade.php` | `Controllers/Distribusi/PermohonanController@tandaTerimaPdf` | Tanda Terima Penyaluran / Realisasi Bantuan |
| `berita-acara-penyaluran.blade.php` | `Controllers/Distribusi/BeritaAcaraPenyaluranController@pdf` | Berita Acara Penyaluran Harian |
| `laporan-pendistribusian.blade.php` | `Controllers/Distribusi/LaporanPendistribusianController@pdf` | Laporan Pendistribusian per asnaf/program/wilayah |
| `rkat.blade.php` | `Controllers/Pkp/EksporRencanaController@pdf` *(pakai `Pdf::loadView` langsung)* | Dokumen RKAT Lampiran L2–L7 |
| `realisasi-rkat.blade.php` | `Controllers/Pkp/RealisasiController@cetakPdf` | Laporan RKAT vs Realisasi |
| `plotting-pengendalian.blade.php` | `Controllers/Pkp/PlottingPengendalianController@cetakPdf` | Laporan Plotting Pengendalian Bulanan / Evaluasi |
| `ringkasan-kinerja-zis.blade.php` | `Controllers/Pkp/DasborPkpController@unduhPdf` | Ringkasan Kinerja ZIS (Dasbor PKP) |
| `ringkasan-pimpinan-zis.blade.php` | `Controllers/Publik/PortalPimpinanController@unduhPdfKinerja` | Ringkasan Kinerja ZIS (Portal Pimpinan `/akses/{token}`) |
| `laporan-kinerja.blade.php` | `Controllers/Pkp/LaporanKinerjaController@cetakPdf` & `Actions/Perencanaan/SahkanLaporanKinerja` | Laporan Kinerja Tahunan / 5 Tahunan (+ QR) |
| `bku-keuangan.blade.php` | `Controllers/Pkp/BkuController@eksporPdf` | Buku Kas Umum (Kas Masuk / Kas Keluar / Mutasi) |
| `kwitansi-pengeluaran.blade.php` | `Controllers/Pkp/PengeluaranKasController@cetakKwitansi` | Kwitansi Pengeluaran Kas (+ QR & log cetak ulang) |
| `tanda-terima-pengembalian-sisa.blade.php` | `Controllers/Pkp/PengeluaranKasController@cetakTandaTerimaPengembalian` | Tanda Terima Pengembalian Sisa Dana Tahap 7 (`PGB/...`) |
| `berita-acara-cash-opname.blade.php` | `Controllers/Pkp/CashOpnameController@cetakBeritaAcara` | Berita Acara Cash Opname per pecahan uang |
| `rekap-rekening.blade.php` | `Controllers/Pkp/RekapRekeningController@eksporPdf` | Rekap Transaksi Rekening & Buku Mutasi per Bank |
| `posisi-keuangan-manual.blade.php` | `Controllers/Pkp/PosisiKeuanganManualController@cetakPdf` | Laporan Posisi Keuangan Manual (Format Cetak) |
| `bukti-memorial-jurnal.blade.php` | `Controllers/Pkp/JurnalController@cetakPdf` `[NONAKTIF FLAG K23]` | Bukti Memorial Jurnal Umum |
| `buku-besar-neraca-saldo.blade.php` | `Controllers/Pkp/BukuBesarController@eksporPdf` `[NONAKTIF FLAG K23]` | Buku Besar & Neraca Saldo |
| `laporan-keuangan-psak109.blade.php` | `Controllers/Pkp/LaporanKeuanganController@eksporPdf` & `Actions/Keuangan/SahkanLaporanKeuangan` `[NONAKTIF FLAG K23]` | Laporan Keuangan 5 Komponen PSAK 109/409 + CaLK |
| `lembar-disposisi-surat.blade.php` | `Controllers/Umum/SuratMasukController@lembarDisposisiPdf` & `DisposisiSuratMandiriController@lembarDisposisiPdf` | Lembar Disposisi Surat Masuk (Multi-Waka) |
| `surat-keluar.blade.php` | `Actions/Administrasi/CetakSuratKeluar` | Surat Keluar resmi (kop serif + QR verifikasi) |
| `agenda-surat.blade.php` | `Controllers/Umum/ArsipSuratController@exportPdf` | Buku Agenda Surat Masuk & Keluar |
| `stiker-aset-satuan.blade.php` | `Controllers/Umum/AsetController@stikerSatuanPdf` | Stiker Label QR Aset (Satuan) |
| `stiker-aset-batch.blade.php` | `Controllers/Umum/AsetController@stikerBatchPdf` | Stiker Label QR Aset (Batch A4) |
| `daftar-aset.blade.php` | `Controllers/Umum/AsetController@exportPdf` | Daftar Inventaris Aset |
| `penyusutan-aset.blade.php` | `Controllers/Umum/PenyusutanAsetController@exportPdf` `[NONAKTIF FLAG K23]` | Daftar Penyusutan Aset per Periode |

### C. Template Cetak HTML Presisi BKU Amil (`resources/views/print/bku/` — K25)

Template cetak berdiri sendiri berbasis `@page` & `@media print` + `window.print()` (bukan DomPDF) agar presisi layout dan tipografi cetakan 100% identik dengan dokumen operasional BKU Amil:

| File Blade (`resources/views/print/bku/`) | Dipanggil Oleh | Dokumen & Ukuran Kertas |
|---|---|---|
| `kwitansi.blade.php` | `Pkp/Bku/BkuKreditController@kwitansi` | Kwitansi dwibahasa multi-halaman (termasuk Perjalanan Dinas) — `328mm × 183mm` (`zoom: 1.15`) |
| `cash-opname.blade.php` | `Pkp/Bku/BkuCashOpnameController@cetak` | Berita Acara Cash Opname (3 TTD dari `bku_settings`) — A4 Portrait |
| `pencairan.blade.php` | `Pkp/Bku/BkuPencairanController@cetak` | Nota Pencairan Dana & Penandatanganan Cek — A4 Portrait |
| `nota.blade.php` | `Pkp/Bku/BkuNotaController@cetak` | Form Pengajuan Permohonan Dana (`gaji`, `mamin`, `pendamping`) — A4 Portrait |
| `slip-gaji.blade.php` | `Pkp/Bku/BkuSlipGajiController@cetak` | Slip Gaji 3 kolom per lembar — F4 Landscape (`330mm × 215mm`) |
| `laporan-debit.blade.php` | `Pkp/Bku/BkuDebitController@cetak` | Laporan Transaksi Debit (7 kolom) — A4 Landscape |
| `laporan-kredit.blade.php` | `Pkp/Bku/BkuKreditController@cetak` | Laporan Transaksi Kredit (11 kolom) — A4 Landscape |
| `laporan-materai.blade.php` | `Pkp/Bku/BkuMateraiController@cetak` | Laporan Debit/Kredit Materai (7 kolom) — A4 Landscape |
| `laporan-verifikasi.blade.php` | `Pkp/Bku/BkuVerifikasiController@cetak` | Laporan Data Terverifikasi (11 kolom) — A4 Landscape |
| `laporan-bulanan.blade.php` | `Pkp/Bku/BkuLaporanBulananController@cetak` | Laporan Penyaluran Bulanan Per-Asnaf & Per-Program — A4 Landscape (1 bln) / A3 Landscape (12 bln) |

---

## 3. Katalog Lengkap Ekspor & Template Impor Excel (`app/Exports/`)

Semua file berada di `app/Exports/` (library `maatwebsite/excel`):

| Kelas Export (`app/Exports/`) | Dipanggil Oleh | Kegunaan |
|---|---|---|
| `LaporanPenerimaanExport.php` | `Pengumpulan/LaporanPenerimaanController@excel` | Ekspor Laporan Penerimaan |
| `LaporanPendistribusianExport.php` | `Distribusi/LaporanPendistribusianController@excel` | Ekspor Laporan Pendistribusian |
| `RkatExport.php`<br/>(+ `RkatLampiranSheet.php`, `RkatKegiatanGabunganSheet.php`) | `Pkp/EksporRencanaController@excel` | Ekspor Workbook RKAT multi-sheet (L2–L7 + Kegiatan Gabungan) |
| `RealisasiRkatExport.php` | `Pkp/RealisasiController@eksporExcel` | Ekspor RKAT vs Realisasi |
| `PlottingPengendalianExport.php` | `Pkp/PlottingPengendalianController@eksporExcel` | Ekspor Matriks / Evaluasi Plotting Pengendalian |
| `BkuKasMasukExport.php` & `BkuKasKeluarExport.php` | `Pkp/BkuController@eksporExcel` | Ekspor BKU Kas Masuk, Kas Keluar, & Mutasi Kas/Bank |
| `RekapRekeningExport.php` | `Pkp/RekapRekeningController@eksporExcel` | Ekspor Ringkasan Rekap Rekening & Buku Mutasi Bank |
| `PosisiKeuanganManualExport.php` | `Pkp/PosisiKeuanganManualController@eksporExcel` | Ekspor Posisi Keuangan Manual |
| `BukuBesarExport.php` & `NeracaSaldoExport.php` | `Pkp/BukuBesarController@eksporExcel` `[NONAKTIF FLAG K23]` | Ekspor Buku Besar & Neraca Saldo |
| `LaporanKeuanganPsak109Export.php`<br/>(+ `Sheets/LaporanPsakSheet.php`) | `Pkp/LaporanKeuanganController@eksporExcel` `[NONAKTIF FLAG K23]` | Ekspor Laporan Keuangan PSAK 109 multi-sheet |
| `AgendaSuratExport.php` | `Umum/ArsipSuratController@exportExcel` | Ekspor Buku Agenda Surat |
| `DaftarAsetExport.php` | `Umum/AsetController@exportExcel` | Ekspor Daftar Inventaris Aset |
| `PenyusutanAsetExport.php` | `Umum/PenyusutanAsetController@exportExcel` `[NONAKTIF FLAG K23]` | Ekspor Penyusutan Aset per Periode |
| `DaftarAmilExport.php` | `Umum/AmilController@exportExcel` | Ekspor Direktori Data Amil |
| `TemplateImporMuzakkiExport.php` | `Pengumpulan/MuzakkiController@unduhTemplate` & `Pengaturan/ImporController` | Template Impor Excel Muzakki |
| `TemplateImporMustahikExport.php` | `Distribusi/MustahikController@unduhTemplate` & `Pengaturan/ImporController` | Template Impor Excel Mustahik |
| `TemplatePenerimaManfaatExport.php` | `Distribusi/PermohonanController@templatePenerima` | Template Impor Daftar Penerima Manfaat pada Permohonan Kolektif |
| `TemplateImporCoaExport.php` | `Pkp/CoaController@unduhTemplateImpor` `[NONAKTIF FLAG K23]` | Template Impor Master COA |
| `Bku/BkuDebitExport.php` | `Pkp/Bku/BkuDebitController@excel` | Ekspor Excel Transaksi Debit BKU Amil |
| `Bku/BkuKreditExport.php` | `Pkp/Bku/BkuKreditController@excel` | Ekspor Excel Transaksi Kredit BKU Amil |
| `Bku/TemplateImporBkuKreditExport.php` | `Pkp/Bku/BkuKreditController@templateImpor` | Template Impor Excel Transaksi Kredit BKU Amil |
| `Bku/BkuMateraiExport.php` | `Pkp/Bku/BkuMateraiController@excel` | Ekspor Excel Debit/Kredit Materai BKU Amil |
| `Bku/BkuLaporanBulananExport.php` | `Pkp/Bku/BkuLaporanBulananController@excel` | Ekspor Workbook Laporan Bulanan (sheet `Per Asnaf` & `Per Program`) |
| `Bku/TemplateVerifikasiExport.php` | `Pkp/Bku/BkuVerifikasiController@template` | Template Impor Verifikasi Data (dengan sheet tersembunyi `_pilihan` & Data Validation dropdown) |
