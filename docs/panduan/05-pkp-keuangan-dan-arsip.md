# 05 — Bidang PKP: Keuangan, Rekap Rekening, Posisi Keuangan & Arsip Dokumen

**Awalan URL:** `/pkp/keuangan/*`, `/{pkp|pengumpulan|distribusi|umum}/arsip/*`
**Berkas Rute:** `routes/keuangan.php`, `routes/web.php` (`/pkp/keuangan`), `routes/perencanaan.php` (`/pkp/arsip/*`), serta rute arsip read-only di `routes/pengumpulan.php`, `routes/distribusi.php`, `routes/umum.php`.

> **Status Feature Flag K23 (`akuntansi_psak109`):**
> Saat `SISFOZIS_FITUR_AKUNTANSI=false` (default saat ini), seluruh modul akuntansi double-entry (**COA, Jurnal Umum, Template Jurnal, Periode Akuntansi, Buku Besar & Neraca Saldo, Laporan PSAK 109, dan Jurnal Selisih Cash Opname**) ditandai `[NONAKTIF FLAG K23]`: rute diblokir **404** oleh `middleware('fitur:akuntansi_psak109')`, menu disembunyikan di sidebar, dan `GeneratorJurnalService` dilewati. Modul kas operasional (Dasbor Keuangan, BKU, Pengeluaran Kas, Pengembalian Sisa Dana, Cash Opname, Rekap Rekening, Posisi Keuangan Manual) tetap **aktif penuh**.

---

## 1. Peta Fitur → Berkas

### A. Modul Keuangan Aktif (Operasional Kas & Bank)

| Fitur & URL | Controller | Action / Service | Model / SQL View | Halaman React (`resources/js/pages/`) | PDF / Excel |
|---|---|---|---|---|---|
| **Dasbor Keuangan (BKU Amil — K25)**<br/>`/pkp/keuangan` | `Pkp/Bku/DasborBkuController` | `Services/Keuangan/Bku/BkuDasborService` | `BkuDebit`, `BkuKredit`, `BkuCashOpname`, `BkuPencairan`, `BkuMateraiMasuk`, `BkuMateraiKeluar` | `pkp/keuangan/dasbor.tsx` | — |
| **Debit (Masuk) BKU Amil**<br/>`/pkp/keuangan/debit`, `/impor`, `/template-impor`, `/excel`, `/cetak`, `/massal` | `Pkp/Bku/BkuDebitController` | `Actions/Keuangan/Bku/SimpanBkuDebit`, `HapusBkuDebitMassal`, `ImporBkuDebitCsv` | `BkuDebit` | `pkp/keuangan/debit/index.tsx` | `views/print/bku/laporan-debit.blade.php`<br/>`Exports/Bku/BkuDebitExport` |
| **Kredit (Keluar) & Kwitansi BKU Amil**<br/>`/pkp/keuangan/kredit`, `/{id}`, `/kwitansi`, `/impor`, `/template-impor`, `/excel`, `/cetak`, `/massal` | `Pkp/Bku/BkuKreditController` | `Actions/Keuangan/Bku/SimpanBkuKredit`, `HapusBkuKreditMassal`, `ImporBkuKreditExcel`<br/>`Services/Keuangan/Bku/BkuKwitansiService`, `BkuReferensi` | `BkuKredit` | `pkp/keuangan/kredit/index.tsx`<br/>`pkp/keuangan/kredit/show.tsx` | `views/print/bku/kwitansi.blade.php`, `laporan-kredit.blade.php`<br/>`Exports/Bku/BkuKreditExport`, `TemplateImporBkuKreditExport` |
| **Cash Opname BKU Amil**<br/>`/pkp/keuangan/kas-opname`, `/{id}`, `/{id}/cetak`, `/massal` | `Pkp/Bku/BkuCashOpnameController` | `Actions/Keuangan/Bku/SimpanBkuCashOpname`, `HapusBkuCashOpnameMassal` | `BkuCashOpname`, `BkuSetting` | `pkp/keuangan/kas-opname/index.tsx`<br/>`pkp/keuangan/kas-opname/show.tsx` | `views/print/bku/cash-opname.blade.php` |
| **Debit & Kredit Materai**<br/>`/pkp/keuangan/materai/{debit\|kredit}`, `/excel`, `/cetak`, `/massal` | `Pkp/Bku/BkuMateraiController` | `Actions/Keuangan/Bku/SimpanBkuMaterai`, `HapusBkuMateraiMassal` | `BkuMateraiMasuk`, `BkuMateraiKeluar` | `pkp/keuangan/materai/index.tsx` | `views/print/bku/laporan-materai.blade.php`<br/>`Exports/Bku/BkuMateraiExport` |
| **Laporan Bulanan (Per-Asnaf & Per-Program)**<br/>`/pkp/keuangan/laporan-bulanan`, `/excel`, `/cetak` | `Pkp/Bku/BkuLaporanBulananController` | `Services/Keuangan/Bku/BkuLaporanBulananService` | `BkuKredit` | `pkp/keuangan/laporan-bulanan/index.tsx` | `views/print/bku/laporan-bulanan.blade.php`<br/>`Exports/Bku/BkuLaporanBulananExport` |
| **Pencairan Dana (Sinkron Otomatis ke Debit)**<br/>`/pkp/keuangan/pencairan`, `/{id}`, `/{id}/cetak`, `/massal` | `Pkp/Bku/BkuPencairanController` | `Actions/Keuangan/Bku/SimpanBkuPencairan`, `HapusBkuPencairanMassal` | `BkuPencairan`, `BkuPencairanItem`, `BkuPencairanBank`, `BkuDebit` | `pkp/keuangan/pencairan/index.tsx`<br/>`pkp/keuangan/pencairan/show.tsx` | `views/print/bku/pencairan.blade.php` |
| **Verifikasi Data** *(KHUSUS `PERAN_KELOLA`)*<br/>`/pkp/keuangan/verifikasi`, `/unggah`, `/{id}`, `/template`, `/cetak`, `/massal` | `Pkp/Bku/BkuVerifikasiController` | `Actions/Keuangan/Bku/ImporBkuVerifikasiExcel`, `UbahBkuVerifikasi`, `HapusBkuVerifikasiMassal` | `BkuVerifikasiData` | `pkp/keuangan/verifikasi/index.tsx`<br/>`pkp/keuangan/verifikasi/show.tsx` | `views/print/bku/laporan-verifikasi.blade.php`<br/>`Exports/Bku/TemplateVerifikasiExport` |
| **Slip Gaji (F4 3-Kolom)** *(KHUSUS `PERAN_KELOLA`)*<br/>`/pkp/keuangan/slip-gaji`, `/pegawai*`, `/tanggal`, `/periode`, `/cetak` | `Pkp/Bku/BkuSlipGajiController` | `Actions/Keuangan/Bku/SimpanPegawaiSlipGaji`, `HapusPegawaiSlipGaji`, `UbahKoperasiSlipGaji`, `SimpanTanggalSlipGaji`, `BuatPeriodeSlipGaji`, `HapusPeriodeSlipGaji` | `BkuSlipGajiPegawai`, `BkuSlipGajiSetting` | `pkp/keuangan/slip-gaji/index.tsx` | `views/print/bku/slip-gaji.blade.php` |
| **Nota Gaji, Mamin, & Pendamping**<br/>`/pkp/keuangan/nota/{gaji\|mamin\|pendamping}`, `/{id}/cetak`, `/massal` | `Pkp/Bku/BkuNotaController` | `Actions/Keuangan/Bku/SimpanBkuNota`, `HapusBkuNotaMassal` | `BkuNota`, `BkuNotaItem` | `pkp/keuangan/nota/index.tsx` | `views/print/bku/nota.blade.php` |
| **Buku Kas Umum ZIS (Rute Backend K20)** *(disembunyikan di sidebar)*<br/>`/pkp/keuangan/bku`, `/pdf`, `/excel` | `Pkp/BkuController` | `Services/Keuangan/BkuService`<br/>`Services/PeriodeService` | Views SQL: **`v_bku_kas_masuk`**, **`v_bku_kas_keluar`** | `pkp/keuangan/bku/index.tsx` | `views/pdf/bku-keuangan.blade.php`<br/>`Exports/BkuKasMasukExport`, `BkuKasKeluarExport` |
| **Pengeluaran Kas & Penyerahan Dana Tahap 6 (K22)**<br/>`/pkp/keuangan/pengeluaran`, `/buat`, `/{id}/ubah`, `/ajukan`, `/finalkan-penyaluran`, `/setujui`, `/batalkan`, `/{id}`, `/kwitansi`, `/bukti` | `Pkp/PengeluaranKasController` | `Actions/Keuangan/SimpanPengeluaranKas`, `AjukanPengeluaranKas`, `SetujuiPengeluaranKas`, `FinalkanPengeluaranPenyaluran`, `BatalkanPengeluaranKas`, `CetakKwitansiPengeluaran`<br/>`Services/Distribusi/TransisiDanaKeuanganService` | `PengeluaranKas`, `PengeluaranKasCetakLog`, `Permohonan`, `PermohonanTambahanDana`, `PosAnggaran`, `Aset`, `BerkasPrivat` | `pkp/keuangan/pengeluaran/index.tsx`<br/>`pkp/keuangan/pengeluaran/form.tsx`<br/>`pkp/keuangan/pengeluaran/show.tsx` | `views/pdf/kwitansi-pengeluaran.blade.php` |
| **Pengembalian Sisa Dana Tahap 7 (K24)**<br/>`/pkp/keuangan/pengeluaran/pengembalian-sisa`, `/{id}/batalkan`, `/tanda-terima`, `/bukti` | `Pkp/PengeluaranKasController` (`simpanPengembalianSisa`, `batalkanPengembalianSisa`, `cetakTandaTerimaPengembalian`, `unduhBuktiPengembalian`) | `Actions/Keuangan/CatatPengembalianSisaDana`<br/>`Actions/Keuangan/BatalkanPengembalianSisaDana` | `PengembalianSisaDana`, `Permohonan`, `BerkasPrivat`<br/>View SQL: **`v_bku_kas_masuk`** | Tab di `pkp/keuangan/pengeluaran/index.tsx` | `views/pdf/tanda-terima-pengembalian-sisa.blade.php` |
| **Cash Opname (Hitung Fisik Kas)**<br/>`/pkp/keuangan/cash-opname`, `/saldo-buku`, `/{id}`, `/finalkan`, `/batalkan`, `/berita-acara` | `Pkp/CashOpnameController` | `Actions/Keuangan/SimpanCashOpname`, `FinalkanCashOpname`, `BatalkanCashOpname`<br/>`Services/Keuangan/BkuService` (`hitungSaldoBukuKas`) | `CashOpname`, `CashOpnameDetail` | `pkp/keuangan/cash-opname/index.tsx`<br/>`pkp/keuangan/cash-opname/show.tsx` | `views/pdf/berita-acara-cash-opname.blade.php` |
| **Rekap Transaksi Rekening Bank (K21)**<br/>`/pkp/keuangan/rekap-rekening`, `/saldo-awal`, `/masuk`, `/keluar`, `/finalkan`, `/finalkan-massal`, `/batalkan`, `/bank/{rekening}`, `/saldo-cutoff`, `/pdf`, `/excel`, `/bukti` | `Pkp/RekapRekeningController` | `Actions/Keuangan/SimpanSaldoAwalRekening`, `SimpanRekeningMasuk`, `SimpanRekeningKeluarBatch`, `FinalkanRekeningTransaksi`, `BatalkanRekeningTransaksi`<br/>`Services/Keuangan/RekapRekeningService` | `RekeningBank`, `RekeningBankSaldoAwal`, `RekeningTransaksi`, `RekeningTransaksiBa`, `BeritaAcaraPenerimaan` | `pkp/keuangan/rekap-rekening/index.tsx`<br/>`pkp/keuangan/rekap-rekening/buku-mutasi.tsx`<br/>(+ `components/*.tsx` di folder yang sama) | `views/pdf/rekap-rekening.blade.php`<br/>`Exports/RekapRekeningExport` |
| **Posisi Keuangan Manual (Format Cetak & Saldo Rekening)**<br/>`/pkp/keuangan/posisi-keuangan/format-cetak`, `/saldo-rekening`, `/finalkan`, `/buka-kunci`, `/arsipkan`, `/pdf`, `/excel` | `Pkp/PosisiKeuanganManualController` | `Actions/Keuangan/SimpanPosisiKeuanganManual`, `FinalkanPosisiKeuanganManual`, `BukaKunciPosisiKeuanganManual`, `ArsipkanPosisiKeuanganManual`<br/>`Services/Keuangan/PosisiKeuanganManualService`, `RekapRekeningService` | `PosisiKeuanganLaporan`, `PosisiKeuanganItem`, `PosisiKeuanganRekening` | `pkp/keuangan/posisi-keuangan/format-cetak.tsx`<br/>`pkp/keuangan/posisi-keuangan/saldo-rekening.tsx` | `views/pdf/posisi-keuangan-manual.blade.php`<br/>`Exports/PosisiKeuanganManualExport` |

### B. Modul Akuntansi PSAK 109 — `[NONAKTIF FLAG K23]`

Semua rute di bawah ini dibungkus `middleware('fitur:akuntansi_psak109')` di `routes/keuangan.php` (mengembalikan **404** jika `SISFOZIS_FITUR_AKUNTANSI=false`):

| Fitur & URL | Controller | Action / Service | Model | Halaman React | PDF / Excel |
|---|---|---|---|---|---|
| **Bagan Akun (COA) & Pengaturan Cutover** `[NONAKTIF FLAG K23]`<br/>`/pkp/keuangan/coa/*`, `/pengaturan` | `Pkp/CoaController` | `Actions/Keuangan/SimpanCoa`, `ToggleAktifCoa`, `PratinjauImporCoa`, `TerapkanImporCoa`, `SimpanPengaturanKeuangan` | `Coa`, `KeuanganPengaturan` | `pkp/keuangan/coa/index.tsx` | `Exports/TemplateImporCoaExport` |
| **Jurnal Umum, Template & Tutup Periode** `[NONAKTIF FLAG K23]`<br/>`/pkp/keuangan/jurnal/*`, `/template-jurnal`, `/periode/{periode}/{tutup\|buka}`, `/cash-opname/{id}/jurnal-selisih` | `Pkp/JurnalController` | `Actions/Keuangan/SimpanJurnalManual`, `SimpanJurnalSaldoAwal`, `PostingJurnal`, `PostingMassalJurnal`, `BatalkanJurnal`, `BuatJurnalBalik`, `BuatJurnalSelisihOpname`, `SimpanTemplateJurnal`, `SinkronkanJurnalCutover`, `TutupPeriodeAkuntansiKeuangan`, `BukaKembaliPeriodeAkuntansiKeuangan`<br/>`Services/Keuangan/GeneratorJurnalService` | `Jurnal`, `JurnalDetail`, `TemplateJurnal`, `TemplateJurnalBaris`, `PeriodeAkuntansi` | `pkp/keuangan/jurnal/index.tsx`, `form.tsx`, `show.tsx`, `template.tsx` | `views/pdf/bukti-memorial-jurnal.blade.php` |
| **Buku Besar & Neraca Saldo** `[NONAKTIF FLAG K23]`<br/>`/pkp/keuangan/buku-besar`, `/pdf`, `/excel` | `Pkp/BukuBesarController` | `Services/Keuangan/BukuBesarService` | `Jurnal`, `JurnalDetail`, `Coa` | `pkp/keuangan/buku-besar/index.tsx` | `views/pdf/buku-besar-neraca-saldo.blade.php`<br/>`Exports/BukuBesarExport`, `NeracaSaldoExport` |
| **Laporan Keuangan PSAK 109/409** `[NONAKTIF FLAG K23]`<br/>`/pkp/keuangan/laporan/*` | `Pkp/LaporanKeuanganController` | `Actions/Keuangan/SimpanLaporanKeuangan`, `SahkanLaporanKeuangan`, `BuatRevisiLaporanKeuangan`, `ArsipkanLaporanKeuangan`<br/>`Services/Keuangan/LaporanPsak109Service` | `LaporanKeuangan`, `DokumenArsip` | `pkp/keuangan/laporan/index.tsx`, `show.tsx` | `views/pdf/laporan-keuangan-psak109.blade.php`<br/>`Exports/LaporanKeuanganPsak109Export` (+ `Sheets/LaporanPsakSheet`) |

### C. Arsip Dokumen Resmi / PPID (Lintas 4 Bidang)

| Fitur & URL | Controller | Action | Model | Halaman React |
|---|---|---|---|---|
| **Arsip Dokumen (5 Kelompok: `renstra`, `rkat`, `laporan-kinerja`, `laporan-keuangan`, `regulasi`)**<br/>Kelola di `/pkp/arsip/*`; lihat read-only di `/pengumpulan/arsip/*`, `/distribusi/arsip/*`, `/umum/arsip/*` | `Pkp/ArsipDokumenController` | `Actions/Arsip/SimpanDokumenArsip`, `SahkanDokumenArsip`, `CabutDokumenArsip` | `DokumenArsip`, `KategoriDokumen`, `BerkasPrivat`, `AksesDokumenLog` | `pkp/arsip/index.tsx` |

---

## 2. Diagram Alur Status

### A. Pengeluaran Kas (`PengeluaranKas`)

```mermaid
stateDiagram-v2
    [*] --> draft: SimpanPengeluaranKas
    draft --> menunggu_persetujuan: AjukanPengeluaranKas (operasional / aset / non_permohonan / mutasi)
    menunggu_persetujuan --> final: SetujuiPengeluaranKas (Maker-Checker: kabag_pkp/waka_3/ketua/admin)
    draft --> final: FinalkanPengeluaranPenyaluran (khusus jenis = penyaluran_bantuan, tanpa Maker-Checker ulang → Permohonan otomatis Tahap 7!)
    draft --> batal: BatalkanPengeluaranKas
    menunggu_persetujuan --> batal: BatalkanPengeluaranKas
    final --> batal: BatalkanPengeluaranKas (khusus PERAN_SETUJUI; jika penyaluran_bantuan & belum dicairkan → rollback Tahap 6)
```

### B. Rekap Transaksi Rekening (`RekeningTransaksi`)

```mermaid
stateDiagram-v2
    [*] --> draft: SimpanRekeningMasuk / SimpanRekeningKeluarBatch
    draft --> final: FinalkanRekeningTransaksi (satuan / massal oleh PERAN_KELOLA)
    draft --> batal: BatalkanRekeningTransaksi
    final --> batal: BatalkanRekeningTransaksi (khusus PERAN_SETUJUI, wajib alasan; jika Pindah Buku membatalkan pasangannya secara atomik)
```

---

## 3. Titik Rawan & Efek Samping Lintas Modul

1. **RBAC Keuangan Dipisah Ketat (`app/Services/Keuangan/AksesKeuanganService.php`):**
   - `PERAN_KELOLA` (input/draft/finalkan penyaluran & rekening): `keuangan`, `kabag_pkp`, `admin`.
   - `PERAN_SETUJUI` (setujui pengeluaran, batalkan final, buka kunci, tutup periode, sahkan laporan): `kabag_pkp`, `waka_3`, `ketua`, `admin`.
   - `PERAN_LIHAT` (read-only): ditambah `perencanaan`, semua Waka, dan semua Kabag bidang lain.
2. **Dua View SQL Kunci BKU (`v_bku_kas_masuk` & `v_bku_kas_keluar`):**
   - `v_bku_kas_masuk` = `penerimaan_item` (`penerimaan.status = 'final'`) **UNION ALL** `pengembalian_sisa_dana` (`status = 'final'`, `jenis_masuk = 'pengembalian_uang_muka'`). Pengembalian sisa dana **tidak** menyentuh tabel `penerimaan`, RKAT L2, maupun potongan Hak Amil (K24).
   - `v_bku_kas_keluar` = `penyaluran_item` (`status = 'dicairkan'` **HANYA** yang belum punya `pengeluaran_kas` jenis `penyaluran_bantuan` final) **UNION ALL** `pengeluaran_kas` (`status = 'final'`). Ini mencegah pencatatan kas keluar ganda antara Tahap 6 dan Tahap 7 (K22).
3. **Kaitan Pengeluaran Kas Operasional → Realisasi RKAT L7:**
   - Pengeluaran kas berstatus `final` yang mengisi `pos_anggaran_id` (dan bukan `mutasi_kas_bank`) otomatis masuk ke View `v_realisasi_rkat`.
4. **Rekap Transaksi Rekening Terpisah dari BKU & Jurnal (K21):**
   - `RekapRekeningService` mencatat buku kendali mutasi rekening koran bank dan carry-forward saldo per rekening dari `rekening_bank_saldo_awal`. Ia **tidak** membuat jurnal PSAK 109 ganda.
   - Rekening Masuk yang menautkan `BeritaAcaraPenerimaan` (`rekening_transaksi_ba`) akan memblokir pembatalan BA tersebut di Bidang Pengumpulan selama Rekening Masuk berstatus `final`.
   - Tombol tarik otomatis `Kas Bank` pada **Posisi Keuangan → Saldo Rekening** membaca hasil `RekapRekeningService::saldoCutoff`.
5. **Pengeluaran Kas Pembatalan Terkait Adendum (K24):**
   - Jika permohonan di Tahap 7 punya adendum (`permohonan_tambahan_dana`), pembatalan Pengeluaran Kas **Awal** diblokir selama masih ada adendum/Pengeluaran Kas Tambahan aktif — batalkan kas tambahan dulu, baru kas awal.
6. **Tanpa Hard Delete:**
   - `PengeluaranKas`, `CashOpname`, `RekeningTransaksi`, `Jurnal`, dan `LaporanKeuangan` melempar `LogicException` jika dipanggil `delete()`/`forceDelete()`. Selalu gunakan aksi `Batalkan*` atau `Arsipkan*`.
   - Seluruh tabel modul BKU Amil (`bku_*`) memakai `SoftDeletes` melalui Action (`Hapus*Massal` / `HapusPegawaiSlipGaji` / `HapusPeriodeSlipGaji`) dengan pencatatan lengkap di `audit_logs`.
7. **Isolasi Data & RBAC Ketat BKU Amil (K25):**
   - Seluruh 14 tabel `bku_*` terisolasi dari transaksi ZIS utama (`penerimaan`, `penyaluran`, `pengeluaran_kas`).
   - Penyimpanan/perubahan/penghapusan **Pencairan Dana** otomatis menyinkronkan (atau soft-delete) baris terkait di `bku_debit` (1 baris per bank penarikan, bertaut lewat `pencairan_id`).
   - **Verifikasi Data** dan **Slip Gaji** dibatasi ketat pada level sidebar maupun middleware/Action hanya untuk `PERAN_KELOLA` (`keuangan`, `kabag_pkp`, `admin`). Komponen bersama BKU berada di `resources/js/components/pkp/bku/`.
