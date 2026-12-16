# Rencana Implementasi Fase 2: Modul Keuangan & Akuntansi PSAK 109 (409) (`KEU-T01` s.d. `KEU-T06`)

Status: **Seluruh Tahap 1–4 (`KEU-T01` s.d. `KEU-T06`) Selesai & Terverifikasi (16 Des 2026)**.  
Sumber kebenaran: `docs/PRD.md` (Bagian 7.3, 10.2, 14), `TASK.md` (K20, Bagian 7), `docs/open-questions.md` (K1–K20, Q1), `docs/DESIGN.md`, dan `AGENTS.md`.

Prinsip arsitektur wajib:
- Seluruh nominal rupiah menggunakan **`BIGINT` rupiah utuh** (K2), tanpa floating point. Persentase dihitung dari nilai asli dan dibulatkan hanya saat tampil (BR-12).
- Setiap perubahan data bisnis berjalan lewat **`App\Actions\Keuangan\*`** yang mewarisi `Action` + trait `MencatatAudit` (`audit_logs`: siapa, kapan, nilai lama/baru, alasan).
- **Tanpa hard delete** pada data keuangan (`coa` memakai `aktif` + `softDeletes`; `pengeluaran_kas`, `cash_opname`, `jurnal`, `laporan_keuangan` memakai kolom `status`).
- Seluruh migrasi wajib **dapat di-rollback bersih** (`migrate:fresh && migrate:rollback` pada `pkp_test`).
- Seluruh UI frontend (`resources/js/pages/pkp/keuangan/**`) wajib mengikuti `docs/DESIGN.md` dan standar kualitas `/antislop` (`antislop-ui`, `antislop-human`, `antislop-layoutmobile`, `antislop-copywriting`).

---

## 1. Keputusan Desain Terkunci (`K20`)

| # | Area | Keputusan Terkunci | Dampak Implementasi |
|---|---|---|---|
| 1 | Sumber & pengelolaan COA (`KEU-T01`) | Seed COA baku standar BAZNAS / PSAK 109 (409) lengkap; dapat ditambah/ubah/nonaktifkan dari UI Master COA serta impor Excel idempoten. | `CoaPsak109Seeder`, halaman `/pkp/keuangan/coa`, fitur impor COA. |
| 2 | Penyajian kelompok dana & Dana Nonhalal | Mempertahankan 6 kelompok dana (`ZAKAT`, `INFAK`, `DSKL`, `CSR`, `AMIL`, `NONHALAL`) di COA & Laporan Perubahan Dana, ditambah toggle tampilan ringkas 4 kelompok standar PSAK 109/409 saat ekspor audit. | **Dana Nonhalal** (bunga/jasa giro bank konvensional atau penerimaan non-syariah) dipisah ketat, **Hak Amil = 0%**, penyaluran hanya untuk sosial non-ibadah/darurat, dan bernilai **Rp 0 (nihil)** jika 100% memakai bank syariah. |
| 3 | Pengakuan Hak Amil | Dijurnal otomatis setiap kali penerimaan difinalkan, mengikuti tarif `SaldoDanaPengaturan.persen_amil_bp` (Nonhalal = 0%). | `GeneratorJurnalService` membaca `persen_amil_bp` per `sumber_dana_id` saat membuat draft jurnal penerimaan. |
| 4 | Integrasi Penyaluran & `pengeluaran_kas` (`KEU-T03`) | Alur 7 langkah Pendistribusian tetap utuh. `penyaluran` berstatus `dicairkan` otomatis muncul di BKU Kas Keluar dan dijurnal otomatis. Form `pengeluaran_kas` khusus untuk belanja operasional amil, belanja aset, pengeluaran non-permohonan, dan mutasi kas/bank. | `v_bku_kas_keluar` (UNION `penyaluran` dicairkan + `pengeluaran_kas` final); tidak memodifikasi `ProsesLangkahPermohonan`. |
| 5 | Integrasi `v_realisasi_rkat` | `pengeluaran_kas` berstatus `final` yang memiliki `pos_anggaran_id` (pos operasional L7) otomatis masuk ke `v_realisasi_rkat` tanpa mengganggu `realisasi_manual` historis. | Pembaruan view `v_realisasi_rkat` di Tahap 2 (`CREATE OR REPLACE VIEW`). |
| 6 | Alur persetujuan `pengeluaran_kas` | 3 status (`draft` → `menunggu_persetujuan` → `final`, plus `batal`) dengan Maker-Checker fleksibel (`kabag_pkp`, `waka_3`, `ketua`, `admin`) tanpa batas nominal terkunci, lalu cetak Kwitansi Pengeluaran PDF. | `AjukanPengeluaranKas`, `SetujuiPengeluaranKas`, `BatalkanPengeluaranKas`, PDF A5 + QR. |
| 7 | Penanggung jawab `cash_opname` (`KEU-T04`) | Sebelum Fase 3 (`SDM-T01`), `cash_opname.petugas_id` dan `saksi_id` merujuk ke `users` (selaras K19). | Migrasi awal `cash_opname` FK ke `users`; migrasi lanjutan ke `amil` saat `SDM-T01`. |
| 8 | Status awal jurnal & cutover (`KEU-T05`) | Jurnal otomatis dari transaksi masuk sebagai `draft`, lalu diperiksa & di-posting (satuan atau **Posting Massal**) oleh pemeriksa berbeda (Maker-Checker). Tersedia Jurnal Saldo Awal per tanggal cutover + utilitas sinkronisasi idempoten transaksi mulai tanggal cutover, kunci `periode_akuntansi`, dan koreksi lewat jurnal balik. | `keuangan_pengaturan.tanggal_cutover`, `SinkronkanJurnalCutover`, indeks unik parsial anti-duplikasi jurnal otomatis. |
| 9 | Paket Laporan PSAK 109/409 (`KEU-T06`) | Lengkap **5 komponen PSAK 109/409** (Posisi Keuangan, Perubahan Dana, Perubahan Aset Kelolaan, Arus Kas metode langsung, CaLK narasi + rincian akun otomatis) + Buku Besar & Neraca Saldo (PDF/Excel), serta pengesahan Unaudited/Audited otomatis terbit ke `dokumen_arsip` (Arsip PKP / Portal Pimpinan). | `LaporanPsak109Service`, `laporan_keuangan`, terbit ke `dokumen_arsip` (`LAP_KEU_UNAUDITED` / `LAP_KEU_AUDITED`). |
| 10 | RBAC Khusus Modul Keuangan | Dipisah ketat di middleware `peran:`: input/kelola khusus `keuangan`, `kabag_pkp`, `admin`; persetujuan/tutup periode/pengesahan khusus `kabag_pkp`, `waka_3`, `ketua`, `admin` (plus `keuangan` lain khusus posting jurnal Maker-Checker); `perencanaan`, Waka lain, dan Kabag bidang lain hanya lihat (*read-only*). | `AksesKeuanganService` + middleware `peran:` di `routes/keuangan.php` + pengecekan ulang di setiap Action. |

---

## 2. Matriks RBAC Modul Keuangan (`AksesKeuanganService`)

Seluruh rute di `routes/keuangan.php` tetap berada di dalam grup `auth` dan `bidang:pkp,view`, lalu diperketat lapis kedua dengan middleware `peran:` dan ditegakkan ulang di dalam setiap `Action` (Aturan 5 PRD Bagian 15):

| Konstanta / Kelompok Akses | Peran Diizinkan | Wewenang |
|---|---|---|
| `PERAN_LIHAT` | `keuangan`, `kabag_pkp`, `perencanaan`, `waka_3`, `ketua`, `admin`, `waka_1`, `waka_2`, `waka_4`, `kabag_pengumpulan`, `kabag_pendis_pendag`, `kabag_sau` | Melihat Dasbor Keuangan, COA, BKU, daftar Pengeluaran Kas, Cash Opname, Jurnal, Buku Besar, Neraca Saldo, dan Laporan Keuangan (read-only bagi selain pengelola). |
| `PERAN_KELOLA` | `keuangan`, `kabag_pkp`, `admin` | Kelola Master COA & pengaturan cutover, buat/ubah/ajukan `pengeluaran_kas`, input & finalkan `cash_opname`, buat/ubah `jurnal` manual & saldo awal, jalankan `SinkronkanJurnalCutover`, buat/ubah draft `laporan_keuangan`. Peran `perencanaan` **dilarang** menulis. |
| `PERAN_POSTING_JURNAL` | `keuangan`, `kabag_pkp`, `waka_3`, `ketua`, `admin` | Mem-posting atau membatalkan `jurnal` (satuan & massal) serta menerbitkan `jurnal_balik`, dengan **Maker-Checker wajib**: user penyetuju/pemosting tidak boleh sama dengan `created_by` jurnal (atau `pengguna` pembuat transaksi sumber jika otomatis). |
| `PERAN_SETUJUI` | `kabag_pkp`, `waka_3`, `ketua`, `admin` | Menyetujui `pengeluaran_kas` (Maker-Checker), menutup/membuka kembali `periode_akuntansi` (dengan alasan wajib), dan mengesahkan `laporan_keuangan` (Unaudited/Audited, Maker-Checker). |

---

## 3. Rencana Implementasi 4 Tahap (4 PR Berurutan)

### Tahap 1 (PR 1) — `KEU-T01`: Bagan Akun (COA PSAK 109/409) & Pengaturan Cutover

#### 3.1 Skema Database & Migrasi
File migrasi: `database/migrations/2026_12_16_100000_create_coa_dan_pengaturan_keuangan_tables.php` (nama tanggal disesuaikan saat eksekusi).

1. **`coa`**:
   - `id`, `kode` (`string(32)`, unique), `nama` (`string(160)`), `parent_id` (`nullable`, self-FK `restrictOnDelete`), `level` (`smallInteger`, 1–4).
   - `tipe` (`string(24)`: `aset`, `liabilitas`, `saldo_dana`, `penerimaan`, `penyaluran_beban`).
   - `sub_tipe` (`string(48)`, nullable): penanda klasifikasi laporan (mis. `kas`, `bank`, `piutang`, `aset_tetap_kelolaan`, `akumulasi_penyusutan`, `utang_penyaluran`, `penerimaan_zakat`, `penerimaan_infak`, `penerimaan_dskl`, `penerimaan_csr`, `penerimaan_amil`, `penerimaan_nonhalal`, `bagian_amil`, `penyaluran_asnaf`, `penyaluran_program`, `beban_operasional_amil`, `beban_penyusutan`, `penyaluran_nonhalal`).
   - `posisi_normal` (`string(8)`: `debit` / `kredit`).
   - `dana_kelompok_id` (`nullable`, FK `dana_kelompok`, `nullOnDelete`).
   - `kelompok_psak` (`string(16)`: `zakat`, `infak`, `amil`, `nonhalal`, `umum`) — memetakan `DSKL` dan `CSR` ke `infak` secara otomatis saat mode tampilan ringkas 4 kelompok PSAK 109/409 dipilih.
   - `kategori_arus_kas` (`string(24)`, nullable: `operasi`, `investasi`, `pendanaan`, `kas_setara_kas`).
   - `bisa_diposting` (`boolean`, default `true` hanya untuk akun daun/detail; akun induk bertanda `false`).
   - `is_sistem` (`boolean`, default `false` — melindungi akun sistem agar kodenya tidak dihapus/diubah sembarangan).
   - `urutan` (`integer`, default `0`), `keterangan` (`text`, nullable), `aktif` (`boolean`, default `true`), `created_by`, `timestamps`, `softDeletes`.
2. **`keuangan_pengaturan`**:
   - `id`, `tanggal_cutover` (`date`, nullable — tanggal mulai berlakunya jurnal otomatis; jika `null`, hook jurnal otomatis bersifat no-op), `tahun_buku_aktif` (`smallInteger`, nullable), `coa_kas_tunai_id` (FK `coa`), `coa_piutang_default_id` (FK `coa`, nullable), `coa_hak_amil_terima_id` (FK `coa`), `coa_selisih_kas_lebih_id` (FK `coa`), `coa_selisih_kas_kurang_id` (FK `coa`), `catatan` (`text`, nullable), `created_by`, `timestamps`.
3. **Tautan FK pada tabel eksisting (dengan `down()` bersih)**:
   - `rekening_bank.coa_id` (kolom sudah ada sejak `F0-11`): tambahkan foreign key ke `coa(id)` `nullOnDelete`.
   - `kategori_aset`: kolom `coa_id` sudah ada (tambahkan FK ke `coa(id)` `nullOnDelete`), ditambah kolom `coa_beban_penyusutan_id` dan `coa_akumulasi_penyusutan_id` (nullable FK `coa(id)`).
   - `sumber_dana`: tambahkan kolom `coa_penerimaan_id`, `coa_penyaluran_id`, dan `coa_hak_amil_id` (nullable FK `coa(id)`).

#### 3.2 Seeder COA Baku (`CoaPsak109Seeder`)
Idempoten (`updateOrCreate` berdasarkan `kode`), didaftarkan ke `DatabaseSeeder`:
- **1 - Aset:**
  - `1101` Kas & Bank (`1101.01` Kas Tunai, `1101.02` Bank Syariah Zakat, `1101.03` Bank Syariah Infak/Sedekah, `1101.04` Bank Syariah DSKL/CSR, `1101.05` Bank Operasional Amil, `1101.09` Rekening Penampung Nonhalal)
  - `1102` Piutang & Uang Muka (`1102.01` Piutang Penyaluran Bergulir, `1102.02` Uang Muka Kegiatan Amil)
  - `1201` Aset Tetap & Kelolaan (`1201.01` Peralatan Kantor, `1201.02` Elektronik & TI, `1201.03` Mebel & Furnitur, `1201.04` Kendaraan Operasional, `1201.05` Gedung & Bangunan, `1201.06` Inventaris Lainnya, `1201.07` Tanah)
  - `1202` Akumulasi Penyusutan Aset (`1202.01` s.d. `1202.06` berpasangan dengan kategori aset; Tanah = 0)
- **2 - Liabilitas:**
  - `2101` Utang Penyaluran & Titipan (`2101.01` Utang Penyaluran Zakat, `2101.02` Utang Penyaluran Infak/DSKL, `2101.03` Utang Operasional / Pihak Ketiga Amil)
- **3 - Saldo Dana (6 Kelompok + Mapping `kelompok_psak`):**
  - `3101` Saldo Dana Zakat (`ZAKAT` → `zakat`)
  - `3201` Saldo Dana Infak/Sedekah (`INFAK` → `infak`)
  - `3301` Saldo Dana DSKL (`DSKL` → `infak`)
  - `3401` Saldo Dana CSR (`CSR` → `infak`)
  - `3501` Saldo Dana Amil (`AMIL` → `amil`)
  - `3601` Saldo Dana Nonhalal (`NONHALAL` → `nonhalal`)
- **4 - Penerimaan Dana:**
  - `4101` Penerimaan Zakat (`4101.01` Zakat Fitrah, `4101.02` Zakat Mal)
  - `4201` Penerimaan Infak/Sedekah (`4201.01` Infak Tidak Terikat, `4201.02` Infak Terikat)
  - `4301` Penerimaan DSKL (`4301.01` Fidyah, `4301.02` Kurban, `4301.03` Kotak Amal, `4301.04` Kafarat)
  - `4401` Penerimaan CSR (`4401.01` Dana CSR)
  - `4501` Penerimaan Dana Amil (`4501.01` Bagian Amil dari Dana Zakat, `4501.02` Bagian Amil dari Infak/Sedekah, `4501.03` Bagian Amil dari DSKL, `4501.04` Bagian Amil dari CSR, `4501.05` Hibah APBN/APBD & Lainnya untuk Amil, `4501.09` Selisih Lebih Kas Opname)
  - `4601` Penerimaan Dana Nonhalal (`4601.01` Jasa Giro/Bunga Bank Konvensional, `4601.02` Penerimaan Nonhalal Lainnya)
- **5 - Penyaluran & Beban:**
  - `5101` Penyaluran Dana Zakat — 8 Asnaf (`5101.01` Fakir s.d. `5101.08` Fisabilillah + `5101.99` Bagian Amil atas Zakat)
  - `5201` Penyaluran Dana Infak/Sedekah (`5201.01` Kemanusiaan, `5201.02` Kesehatan, `5201.03` Pendidikan, `5201.04` Dakwah-Advokasi, `5201.05` Ekonomi Produktif, `5201.99` Bagian Amil atas Infak/Sedekah)
  - `5301` Penyaluran DSKL (`5301.01` Penyaluran Fidyah/Kurban/KA/Kafarat, `5301.99` Bagian Amil atas DSKL)
  - `5401` Penyaluran CSR (`5401.01` Program CSR, `5401.99` Bagian Amil atas CSR)
  - `5501` Beban Operasional & Pengelolaan Amil (`5501.01` Gaji/Tunjangan/Kesejahteraan Amil, `5501.02` Operasional Kantor & Administrasi, `5501.03` Sosialisasi & Penghimpunan, `5501.04` Perjalanan Dinas & Rapat, `5501.05` Pemeliharaan & Beban Lainnya, `5501.06` Beban Penyusutan Aset Amil, `5501.09` Selisih Kurang Kas Opname)
  - `5601` Penyaluran Dana Nonhalal (`5601.01` Penyaluran Sosial Non-Ibadah / Darurat)
- **Auto-link default:** memetakan `rekening_bank`, `kategori_aset`, `sumber_dana`, dan `keuangan_pengaturan` (default awal `tanggal_cutover = null`).

#### 3.3 Actions, Routes, UI & Verifikasi Tahap 1
- **Models:** `Coa`, `KeuanganPengaturan` + relasi baru di `RekeningBank`, `KategoriAset`, `SumberDana`.
- **Actions (`app/Actions/Keuangan/`):** `SimpanCoa`, `ToggleAktifCoa`, `SimpanPengaturanKeuangan`, `PratinjauImporCoa`, `TerapkanImporCoa` (memakai infrastruktur `import_jobs`/`import_rows` idempoten).
- **Routes (`routes/keuangan.php`):** `/pkp/keuangan/coa` + `/pkp/keuangan/pengaturan` (didukung pemetaan COA ke `rekening_bank`, `kategori_aset`, dan `sumber_dana`).
- **UI:**
  - `resources/js/pages/pkp/keuangan/coa/index.tsx` — tabel pohon hierarkis COA (filter tipe, kelompok dana, status, cari kode/nama), drawer tambah/ubah COA, modal impor Excel COA, dan tab **Pengaturan Cutover & Pemetaan Akun Default**.
  - Perbarui `resources/js/lib/nav.ts` untuk menyiapkan grup menu Keuangan di sidebar `pkp` berdasarkan izin peran.
- **Uji (`tests/Feature/Keuangan/CoaDanPengaturanTest.php`):** seed idempoten, validasi akun induk tidak bisa dipilih sebagai `bisa_diposting` jika punya anak aktif, impor Excel COA idempoten, penegakan RBAC (`perencanaan` ditolak `403` saat ubah COA/pengaturan, `keuangan` & `kabag_pkp` diizinkan).

---

### Tahap 2 (PR 2) — `KEU-T02`, `KEU-T03`, `KEU-T04`: BKU Kas Masuk/Keluar, Pengeluaran Kas & Mutasi, Cash Opname, & `v_realisasi_rkat`

#### 3.4 Skema Database & Migrasi
File migrasi: `database/migrations/2026_12_17_100000_create_bku_pengeluaran_dan_cash_opname_tables.php`.

1. **`pengeluaran_kas`**:
   - `id`, `uuid` (`uuid`, unique), `nomor` (`string(64)`, nullable, unique — terbit otomatis saat status `final`), `tanggal` (`date`, index).
   - `jenis` (`string(32)`: `operasional`, `aset`, `non_permohonan`, `mutasi_kas_bank`).
   - `status` (`string(24)`: `draft`, `menunggu_persetujuan`, `final`, `batal`, index).
   - `uraian` (`text`), `penerima` (`string(160)`).
   - `dana_kelompok_id` (FK `dana_kelompok`), `sumber_dana_id` (`nullable`, FK `sumber_dana`), `metode_bayar_id` (FK `metode_bayar`).
   - `rekening_id` (`nullable`, FK `rekening_bank` — sumber kas/bank keluar), `rekening_tujuan_id` (`nullable`, FK `rekening_bank` — khusus `mutasi_kas_bank`).
   - `coa_kas_id` (FK `coa`), `coa_lawan_id` (FK `coa`).
   - `pos_anggaran_id` (`nullable`, FK `pos_anggaran` — wajib opsional untuk belanja operasional L7 agar terhubung ke RKAT), `aset_id` (`nullable`, FK `aset`).
   - `jumlah` (`bigInteger` > 0).
   - `berkas_bukti_id` (`nullable`, FK `berkas_privat`).
   - `diajukan_oleh`, `diajukan_at`, `disetujui_oleh`, `disetujui_at`, `dibatalkan_oleh`, `dibatalkan_at`, `alasan_batal`, `catatan`, `created_by`, `timestamps`.
2. **`pengeluaran_kas_cetak_log`**: `id`, `pengeluaran_kas_id` (FK), `user_id` (FK), `cetak_ke`, `ip_address`, `waktu`.
3. **`cash_opname`**:
   - `id`, `uuid` (`uuid`, unique), `nomor` (`string(64)`, unique), `tanggal` (`date`, index), `jenis_kas` (`string(32)`: `kas_tunai` / `kas_kecil`), `coa_kas_id` (FK `coa`).
   - `saldo_buku` (`bigInteger` — snapshot hasil hitung saat opname, sesuai PRD 10.2), `saldo_fisik` (`bigInteger`), `selisih` (`bigInteger`: `saldo_fisik - saldo_buku`).
   - `status` (`string(24)`: `draft`, `final`, `batal`), `catatan` (`text`, nullable).
   - `petugas_id` (FK `users`), `saksi_id` (FK `users`), `final_oleh` (`nullable`, FK `users`), `final_at` (`nullable`).
   - `jurnal_penyesuaian_id` (`unsignedBigInteger`, nullable — FK ditambahkan pada Tahap 3 saat tabel `jurnal` dibuat), `created_by`, `timestamps`.
4. **`cash_opname_detail`**:
   - `id`, `cash_opname_id` (FK `cascadeOnDelete`), `pecahan` (`bigInteger`: `100000`, `50000`, `20000`, `10000`, `5000`, `2000`, `1000`, `500`, `200`, `100`), `jenis_uang` (`string(16)`: `kertas` / `logam`), `jumlah_lembar` (`integer`), `subtotal` (`bigInteger`), `timestamps`.
5. **View PostgreSQL (rollback-able di `down()`):**
   - **`v_bku_kas_masuk`**: agregasi dari `penerimaan` (`status = 'final'`) + `penerimaan_item` + `muzakki` + `sumber_dana` + `metode_bayar` + `rekening_bank` + `kwitansi`.
   - **`v_bku_kas_keluar`**: `UNION ALL` antara (a) `penyaluran` (`status = 'dicairkan'`) + `penyaluran_item` + `mustahik` + `program` + `sumber_dana`, dan (b) `pengeluaran_kas` (`status = 'final'`, selain mutasi internal yang ditampilkan terpisah / diberi penanda `mutasi`).
   - **Perbarui `v_realisasi_rkat`**: tambahkan CTE `pengeluaran_nom` yang menjumlahkan `pengeluaran_kas.jumlah` (`status = 'final' AND pos_anggaran_id IS NOT NULL`) ke kolom `nilai_otomatis` sehingga realisasi belanja operasional L7 otomatis muncul di halaman `/pkp/realisasi` tanpa mengubah data `realisasi_manual` historis.

#### 3.5 Penomoran, PDF, Actions & UI Tahap 2
- **`config/penomoran.php`:** tambah jenis `pengeluaran_kas` (`KKL/{lembaga}/{tahun}/{romawi_bulan}/{urut:4}`) dan `cash_opname` (`OPN/{lembaga}/{tahun}/{romawi_bulan}/{urut:4}`).
- **PDF (`MesinPdf`):**
  - Kwitansi Pengeluaran A5 (`resources/views/pdf/kwitansi-pengeluaran.blade.php`) lengkap dengan terbilang, watermark `DRAFT`, label `CETAK ULANG ke-n`, QR ISO/IEC 18004 mengarah ke `/publik/verifikasi-pengeluaran/{uuid}`.
  - Berita Acara Cash Opname A4 (`resources/views/pdf/berita-acara-cash-opname.blade.php`) memuat tabel pecahan, saldo buku snapshot, saldo fisik, selisih, tanda tangan petugas & saksi, dan QR.
  - Ekspor BKU Kas Masuk & BKU Kas Keluar (PDF A4 & Excel `Maatwebsite\Excel`).
- **Actions:** `SimpanPengeluaranKas`, `AjukanPengeluaranKas`, `SetujuiPengeluaranKas` (Maker-Checker), `BatalkanPengeluaranKas`, `CetakKwitansiPengeluaran`, `SimpanCashOpname`, `FinalkanCashOpname`, `BatalkanCashOpname`.
- **UI:**
  - `resources/js/pages/pkp/keuangan/bku/index.tsx` — tab Kas Masuk, Kas Keluar (penyaluran + operasional), dan Mutasi Kas/Bank, filter tanggal/rekening/kelompok dana/metode bayar, ringkasan saldo berjalan, ekspor PDF/Excel.
  - `resources/js/pages/pkp/keuangan/pengeluaran/index.tsx`, `form.tsx`, `show.tsx` — daftar, form input dengan pemilih `pos_anggaran_id` L7 / `aset_id` / `rekening_tujuan_id`, unggah bukti, alur persetujuan Maker-Checker, pratinjau/cetak kwitansi.
  - `resources/js/pages/pkp/keuangan/cash-opname/index.tsx`, `show.tsx` — form hitung cepat pecahan uang (otomatis hitung subtotal & selisih terhadap snapshot saldo buku), cetak Berita Acara.
  - `resources/js/pages/publik/verifikasi-pengeluaran.tsx` — halaman verifikasi QR kwitansi pengeluaran (non-sensitif).
- **Uji (`tests/Feature/Keuangan/BkuPengeluaranDanCashOpnameTest.php`):** `KEU-BR-01` (Maker-Checker persetujuan `pengeluaran_kas`), `KEU-BR-02` (pengeluaran berstatus `final` tidak dapat diedit; hanya bisa dibatalkan dengan alasan), akurasi `v_bku_kas_masuk` & `v_bku_kas_keluar`, rollup `v_realisasi_rkat` dari `pengeluaran_kas`, snapshot & selisih pecahan `cash_opname`, serta `periode_akuntansi` tertutup menolak transaksi baru pada tanggal di periode tertutup.

---

### Tahap 3 (PR 3) — `KEU-T05`: Template Jurnal, Jurnal Otomatis, Saldo Awal, Posting Massal, Kunci Periode & Jurnal Balik

#### 3.6 Skema Database & Migrasi
File migrasi: `database/migrations/2026_12_18_100000_create_jurnal_dan_template_jurnal_tables.php`.

1. **`template_jurnal`** & **`template_jurnal_baris`**: pemetaan akun default per `jenis_transaksi` (`penerimaan`, `hak_amil`, `penyaluran`, `pengeluaran_operasional`, `pengeluaran_aset`, `mutasi_kas_bank`, `penyusutan`, `selisih_opname`) dan `dana_kelompok_id`.
2. **`jurnal`**:
   - `id`, `uuid` (`uuid`, unique), `nomor` (`string(64)`, unique), `tanggal` (`date`, index).
   - `periode_id` (FK `periode_akuntansi`, `restrictOnDelete`).
   - `sumber` (`string(24)`: `otomatis`, `manual`, `saldo_awal`, `jurnal_balik`).
   - `ref_tabel` (`string(64)`, nullable), `ref_id` (`unsignedBigInteger`, nullable).
   - `jurnal_asal_id` (`nullable`, self-FK `nullOnDelete` — menunjuk jurnal yang dibalik).
   - `keterangan` (`text`), `total_debit` (`bigInteger`), `total_kredit` (`bigInteger`).
   - `status` (`string(24)`: `draft`, `posted`, `batal`, index).
   - `dibuat_oleh` (FK `users`), `diposting_oleh` (`nullable`, FK `users`), `diposting_at` (`nullable`), `dibatalkan_oleh` (`nullable`, FK `users`), `dibatalkan_at` (`nullable`), `alasan_batal` (`text`, nullable), `created_by`, `timestamps`.
   - **Indeks unik parsial PostgreSQL** anti-duplikasi jurnal otomatis:
     `CREATE UNIQUE INDEX jurnal_otomatis_ref_unik ON jurnal (ref_tabel, ref_id) WHERE sumber = 'otomatis' AND status <> 'batal' AND ref_tabel IS NOT NULL AND ref_id IS NOT NULL;`
3. **`jurnal_detail`**:
   - `id`, `jurnal_id` (FK `jurnal`, `cascadeOnDelete`), `coa_id` (FK `coa`, `restrictOnDelete`), `dana_kelompok_id` (`nullable`, FK `dana_kelompok`), `uraian` (`string(255)`, nullable), `debit` (`bigInteger`, default `0`), `kredit` (`bigInteger`, default `0`), `urutan` (`smallInteger`, default `0`), `timestamps`.
4. **FK Tambahan:** sambungkan `cash_opname.jurnal_penyesuaian_id` ke `jurnal(id)` `nullOnDelete`.

#### 3.7 Mesin Jurnal Otomatis (`GeneratorJurnalService`) & Mekanisme Cutover Aman
- **Penjaga Cutover (Non-Breaking Regression):**
  - Jika `keuangan_pengaturan.tanggal_cutover` masih `null`, hook otomatis bersifat **no-op** sehingga seluruh tes eksisting Fase 0/1A/1B tetap berjalan tanpa terganggu.
  - Jika `tanggal_cutover` sudah diisi dan `tanggal transaksi >= tanggal_cutover`, setiap finalisasi sumber otomatis memanggil `GeneratorJurnalService` (di dalam DB transaction yang sama) untuk menerbitkan 1 `jurnal` berstatus **`draft`**.
  - Jika `periode_akuntansi` untuk `(tahun, bulan)` transaksi belum ada, sistem otomatis membuat baris `periode_akuntansi` berstatus `terbuka` (atau menolak jika `periode_akuntansi` sudah `tutup`).
- **Formula Jurnal per Sumber Transaksi:**
  1. **Penerimaan Final (`penerimaan`):**
     - `Debit` Akun Kas/Bank (`rekening_bank.coa_id` atau `coa_kas_tunai_id`) sebesar bruto item.
     - `Kredit` Akun Penerimaan Dana (`sumber_dana.coa_penerimaan_id`) sebesar bruto item.
     - **Pengakuan Hak Amil otomatis** (jika `persen_amil_bp > 0` dan bukan kelompok `NONHALAL`):
       - Hitung `hak_amil = ROUND(jumlah * persen_amil_bp / 10000)`.
       - `Debit` Akun Bagian/Penyaluran Amil pada dana asal (`5x01.99`) sebesar `hak_amil`.
       - `Kredit` Akun Penerimaan Bagian Amil pada Dana Amil (`4501.xx`) sebesar `hak_amil`.
  2. **Penyaluran Dicairkan (`penyaluran`):**
     - `Debit` Akun Penyaluran per Asnaf (untuk Zakat) atau Program/Sumber Dana (`5x01.xx`) sebesar `penyaluran_item.jumlah`.
     - `Kredit` Akun Kas/Bank keluar (`rekening_bank.coa_id` atau `coa_kas_tunai_id`) sebesar `penyaluran_item.jumlah`.
  3. **Pengeluaran Kas Final (`pengeluaran_kas`):**
     - `Debit` `coa_lawan_id` (beban amil / aset tetap / mutasi bank tujuan / penyaluran non-permohonan).
     - `Kredit` `coa_kas_id` (kas / bank asal).
  4. **Penyusutan Aset (`penyusutan_aset` per periode):**
     - `Debit` `kategori_aset.coa_beban_penyusutan_id` sebesar total susut periode (per kategori/aset).
     - `Kredit` `kategori_aset.coa_akumulasi_penyusutan_id`.
  5. **Selisih Cash Opname (opsional / dipicu dari UI Cash Opname):**
     - Selisih lebih: `Debit` Kas Tunai, `Kredit` Selisih Lebih Kas (`4501.09`).
     - Selisih kurang: `Debit` Selisih Kurang Kas (`5501.09`), `Kredit` Kas Tunai.
- **Pembatalan Transaksi Sumber:**
  - Ketika `SetujuiPembatalanPenerimaan`, `BatalkanPenyaluran`, atau `BatalkanPengeluaranKas` dijalankan:
    - Jika jurnal otomatis terkait masih `draft` → jurnal tersebut otomatis diubah menjadi `batal`.
    - Jika jurnal otomatis terkait sudah `posted` → sistem otomatis menerbitkan **draft `jurnal_balik`** pada periode terbuka aktif (tidak pernah mengubah atau menghapus jurnal `posted`).

#### 3.8 Actions, Routes, UI & Uji Tahap 3
- **Actions (`app/Actions/Keuangan/`):** `SimpanTemplateJurnal`, `SimpanJurnalManual`, `SimpanJurnalSaldoAwal`, `SinkronkanJurnalCutover` (idempoten), `PostingJurnal`, `PostingMassalJurnal` (Maker-Checker per baris/batch), `BatalkanJurnal`, `BuatJurnalBalik`, `TutupPeriodeAkuntansiKeuangan` (melengkapi penguncian periode terhadap jurnal & transaksi kas).
- **UI:**
  - `resources/js/pages/pkp/keuangan/jurnal/index.tsx` — daftar jurnal (filter periode, status, sumber, cari nomor/ref), seleksi kotak centang untuk **Posting Massal**, tombol **Sinkronkan Transaksi Cutover**, akses cepat Jurnal Saldo Awal & Template Jurnal.
  - `resources/js/pages/pkp/keuangan/jurnal/form.tsx` — form Jurnal Umum / Jurnal Saldo Awal (validasi seimbang `Σ Debit === Σ Kredit`, akun leaf `bisa_diposting = true`, kelompok dana terisi untuk akun dana).
  - `resources/js/pages/pkp/keuangan/jurnal/show.tsx` — detail jurnal, link ke transaksi sumber, tombol Posting (Maker-Checker), Jurnal Balik, Cetak PDF Bukti Memorial.
  - `resources/js/pages/pkp/keuangan/jurnal/template.tsx` — pengaturan template jurnal per jenis transaksi & kelompok dana.
  - `resources/js/pages/pkp/keuangan/buku-besar/index.tsx` — Buku Besar per akun & Neraca Saldo per periode (drill-down ke detail jurnal, ekspor Excel/PDF).
- **Uji (`tests/Feature/Keuangan/JurnalOtomatisDanPostingTest.php`):**
  - `KEU-BR-03`: Jurnal seimbang (`Σ Debit = Σ Kredit` > 0) dan hanya akun daun (`bisa_diposting = true`).
  - `KEU-BR-04`: Maker-Checker Posting Jurnal (satuan & massal) menolak jika pemosting = pembuat (`created_by`).
  - `KEU-BR-05`: `periode_akuntansi` berstatus `tutup` menolak simpan/posting/batal jurnal di periode tersebut; koreksi periode tertutup wajib lewat Jurnal Balik di periode terbuka.
  - `KEU-BR-06`: Jurnal otomatis idempoten (uji indeks unik parsial & `SinkronkanJurnalCutover` ulang tidak menggandakan jurnal), split Hak Amil otomatis (Zakat 12,5%, Infak 20%, Nonhalal 0%), serta pembatalan transaksi sumber menerbitkan `jurnal_balik` bila jurnal asal sudah `posted`.

---

### Tahap 4 (PR 4) — `KEU-T06`: Laporan Keuangan PSAK 109/409, CaLK, Pengesahan & Portal Pimpinan

#### 3.9 Skema Database & Service Perhitungan (`LaporanPsak109Service`)
File migrasi: `database/migrations/2026_12_19_100000_create_laporan_keuangan_table.php`.

1. **`laporan_keuangan`**:
   - `id`, `uuid` (`uuid`, unique), `nomor` (`string(64)`, unique), `judul` (`string(200)`).
   - `tahun` (`smallInteger`), `jenis_periode` (`string(24)`: `bulanan`, `triwulan`, `semester`, `tahunan`), `bulan_awal` (`smallInteger`), `bulan_akhir` (`smallInteger`), `periode_label` (`string(64)`).
   - `status_audit` (`string(16)`: `unaudited` / `audited`), `mode_kelompok` (`string(16)`: `lengkap_6` / `ringkas_psak_4`).
   - `status` (`string(24)`: `draft`, `disahkan`, `digantikan`, `arsip`).
   - `versi` (`smallInteger`, default `1`), `narasi_calk` (`jsonb` — kebijakan akuntansi, dasar penyusunan, pengungkapan khusus per pos/dana nonhalal).
   - `snapshot_data` (`jsonb`, nullable — terkunci saat `disahkan` agar angka historis tidak berubah meski periode berikutnya dibuka/disesuaikan).
   - `dokumen_arsip_id` (`nullable`, FK `dokumen_arsip`, `nullOnDelete`), `berkas_pdf_id` (`nullable`, FK `berkas_privat`), `berkas_audit_eksternal_id` (`nullable`, FK `berkas_privat` — untuk unggah opini KAP bila `audited`).
   - `disahkan_oleh` (`nullable`, FK `users`), `disahkan_at` (`nullable`), `catatan_pengesahan` (`text`, nullable), `created_by`, `timestamps`.
2. **`LaporanPsak109Service` (hanya menghitung dari `jurnal` berstatus `posted`):**
   - **Komponen 1 — Laporan Posisi Keuangan (Neraca):** Aset (Kas/Bank, Piutang, Aset Tetap neto = Perolehan − Akumulasi Penyusutan), Liabilitas, dan Saldo Dana per kelompok (Zakat, Infak/DSKL/CSR, Amil, Nonhalal) + komparasi periode sebelumnya.
   - **Komponen 2 — Laporan Perubahan Dana:** Saldo Awal, Penerimaan, Bagian Amil (pemindahan Zakat/Infak/DSKL/CSR → Amil), Penyaluran/Beban, Surplus/(Defisit), dan Saldo Akhir per kelompok dana (mendukung tampilan **6 kelompok** dan toggle **4 kelompok ringkas PSAK 109/409**).
   - **Komponen 3 — Laporan Perubahan Aset Kelolaan:** Saldo Awal, Penambahan (perolehan aset baru), Penyusutan Periode Berjalan, Pengurangan/Hapus Buku, dan Saldo Akhir Nilai Buku Aset per kategori.
   - **Komponen 4 — Laporan Arus Kas (Metode Langsung):** Arus Kas Aktivitas Operasi (penerimaan ZIS/Amil/Nonhalal dikurangi penyaluran & beban operasional kas), Aktivitas Investasi (perolehan aset tetap), Aktivitas Pendanaan, Kenaikan/(Penurunan) Kas, serta Rekonsiliasi Kas Awal + Perubahan = Kas Akhir.
   - **Komponen 5 — Catatan atas Laporan Keuangan (CaLK):** Rincian otomatis per akun (perbandingan periode berjalan vs sebelumnya) yang digabung dengan `narasi_calk` per seksi.
   - **Pemeriksaan Keseimbangan Otomatis (`KEU-VAL-1..3`):**
     - `KEU-VAL-1`: Neraca seimbang (`Total Aset === Total Liabilitas + Total Saldo Dana`).
     - `KEU-VAL-2`: Saldo Akhir per kelompok dana di Laporan Perubahan Dana === Saldo Dana kelompok terkait di Posisi Keuangan.
     - `KEU-VAL-3`: Kas & Setara Kas Akhir di Laporan Arus Kas === Total Kas & Bank di Posisi Keuangan.

#### 3.10 Pengesahan, PDF/Excel, Dasbor Keuangan & Uji Tahap 4
- **Actions (`app/Actions/Keuangan/`):** `SimpanLaporanKeuangan`, `SahkanLaporanKeuangan` (Maker-Checker + `KEU-BR-07`: blokir pengesahan bila masih terdapat jurnal `draft` pada rentang periode laporan, kunci `snapshot_data`, generate PDF resmi A4, dan terbit otomatis ke `dokumen_arsip` dengan kategori `LAP_KEU_UNAUDITED` atau `LAP_KEU_AUDITED`), `BuatRevisiLaporanKeuangan`, `ArsipkanLaporanKeuangan`.
- **Dasbor Keuangan (`resources/js/pages/pkp/keuangan/dasbor.tsx`):** menggantikan placeholder `/pkp/keuangan` di `routes/web.php` — menampilkan maksimal 4 angka kunci (Total Kas & Bank, Total Saldo Dana Siap Salur, Realisasi Belanja Operasional Amil, Jurnal Draft Menunggu Posting), tren kas masuk vs keluar bulanan, komposisi saldo dana per kelompok, serta daftar perlu tindakan (pengeluaran kas menunggu persetujuan, jurnal draft belum posting, periode akuntansi masih terbuka).
- **Halaman Laporan & Verifikasi:**
  - `resources/js/pages/pkp/keuangan/laporan/index.tsx` & `show.tsx` (tab 5 komponen PSAK 109/409 + Neraca Saldo, toggle 6 kelompok vs 4 kelompok PSAK, editor narasi CaLK, unggah opini audit untuk status Audited, panel validasi `KEU-VAL-1..3`, pengesahan Maker-Checker, unduh PDF/Excel).
  - `resources/js/pages/publik/verifikasi-laporan-keuangan.tsx` (`/publik/verifikasi-laporan-keuangan/{uuid}`) untuk verifikasi QR laporan yang disahkan.
- **Uji (`tests/Feature/Keuangan/LaporanPsak109Test.php`):**
  - `KEU-VAL-1`, `KEU-VAL-2`, `KEU-VAL-3` lulus pada skenario multi-transaksi lengkap (Saldo Awal + Penerimaan + Hak Amil + Penyaluran + Pengeluaran Kas + Penyusutan Aset + Cash Opname).
  - Uji toggle `lengkap_6` vs `ringkas_psak_4` (memastikan DSKL & CSR teragregasi tepat ke Infak/Sedekah dan Nonhalal tetap terpisah dengan Hak Amil = 0).
  - `KEU-BR-07` menolak pengesahan jika masih ada jurnal `draft` pada periode laporan; pengesahan sukses mengunci `snapshot_data` dan menerbitkan dokumen ke `dokumen_arsip` agar tampil di Arsip PKP & Portal Pimpinan.

---

## 4. Checklist Verifikasi Wajib per Tahap (PR 1–4)

Setiap PR hanya dianggap selesai setelah seluruh perintah verifikasi di `AGENTS.md` lulus tanpa galat:
1. Migrasi & rollback bersih di `pkp_test`:
   `docker run --rm --network sim-baznas_pkp-network -v "D:/IT/sim-baznas:/var/www/html" -w /var/www/html -e APP_ENV=testing -e DB_HOST=pkp-postgres -e DB_PORT=5432 -e DB_DATABASE=pkp_test sim-baznas-app:latest sh -c "php artisan migrate:fresh && php artisan migrate:rollback"`
2. Seluruh test suite Pest (tes lama + tes baru modul Keuangan):
   `docker run --rm --network sim-baznas_pkp-network -v "D:/IT/sim-baznas:/var/www/html" -w /var/www/html -e APP_ENV=testing -e DB_HOST=pkp-postgres -e DB_PORT=5432 sim-baznas-app:latest php vendor/bin/pest`
3. Lint PHP:
   `docker run --rm -v "D:/IT/sim-baznas:/var/www/html" -w /var/www/html sim-baznas-app:latest php vendor/bin/pint --test`
4. Lint JS & TypeScript:
   `node node_modules/eslint/bin/eslint.js resources/js` dan `node node_modules/typescript/bin/tsc --noEmit`
5. Build aset frontend:
   `docker run --rm -v "D:/IT/sim-baznas:/var/www/html" -w /var/www/html node:22-alpine npm run build`
