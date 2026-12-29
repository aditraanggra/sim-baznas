# 06 — Bidang SAU: Persuratan, Aset & Inventaris, dan SDM

**Awalan URL:** `/umum`, `/umum/surat/*`, `/disposisi-surat/*`, `/umum/aset/*`, `/umum/sdm/*`
**Berkas Rute:** `routes/umum.php`, `routes/web.php` (`/umum` & `/disposisi-surat/*`)

> **Catatan Cakupan Bidang SAU:**
> 1. **Layanan UPZ (`/umum/upz/*`)** secara rute ada di `routes/umum.php`, namun pemetaannya disatukan di [`02-pengumpulan-dan-upz.md`](./02-pengumpulan-dan-upz.md) agar dekat dengan penerimaan setoran UPZ.
> 2. **Penyusutan Aset (`/umum/aset/penyusutan/*`)** berstatus `[NONAKTIF FLAG K23]` saat `SISFOZIS_FITUR_PENYUSUTAN_ASET=false` (mengembalikan **404** & disembunyikan dari sidebar).
> 3. **Modul SDM (Fase 3) Baru Parsial:** Hanya **`SDM-T01`** (`amil` & `jabatan`, plus tautan `users.amil_id`) yang sudah dibangun. Fitur **`SDM-T02` (Absensi)**, **`SDM-T03` (Kanban Tugas)**, **`SDM-T04` (Laporan Kehadiran)**, dan **`SDM-T05` (KPI Amil)** **belum dibangun**.

---

## 1. Peta Fitur → Berkas

### A. Dasbor & Perencanaan RKAT SAU

| Fitur & URL | Controller | Action / Service | Model | Halaman React |
|---|---|---|---|---|
| **Dasbor Bidang Umum (SAU)**<br/>`/umum` | `Umum/DasborUmumController` | `Services/Administrasi/AksesPersuratanService`, `Services/Umum/AksesAsetService` | `SuratMasuk`, `SuratKeluar`, `Aset`, `Upz`, `SkUpz` | `umum/dasbor.tsx` |
| **Perencanaan RKAT SAU**<br/>`/umum/rkat/*` | `RkatBidangController` (`bidang = umum`) | Lihat [`04-pkp-rkat-dan-kinerja.md`](./04-pkp-rkat-dan-kinerja.md) | `RkatTahapBidang`, `RkatKegiatanRencana`, `RkatPelengkapBidang` | `rkat/bidang/index.tsx` |
| **Arsip Dokumen (Read-only)**<br/>`/umum/arsip/*` | `Pkp/ArsipDokumenController` (`bidang = umum`) | Lihat [`05-pkp-keuangan-dan-arsip.md`](./05-pkp-keuangan-dan-arsip.md) | `DokumenArsip`, `KategoriDokumen` | `pkp/arsip/index.tsx` |

### B. Administrasi & Persuratan (K9)

| Fitur & URL | Controller | Action / Service | Model | Halaman React (`resources/js/pages/`) | PDF / Excel |
|---|---|---|---|---|---|
| **Master Jenis & Template Surat**<br/>`/umum/surat/template/*` | `Umum/TemplateSuratController` | `Actions/Administrasi/SimpanJenisSurat`, `ToggleAktifJenisSurat`, `SimpanTemplateSurat`, `ToggleAktifTemplateSurat`<br/>`Services/Administrasi/TemplateSuratService` | `JenisSurat`, `TemplateSurat` | `umum/surat/template.tsx` | — |
| **Surat Masuk & Disposisi Multi-Waka (K9)**<br/>`/umum/surat/masuk`, `/{suratMasuk}`, `/teruskan-ketua`, `/disposisi`, `/disposisi/{id}/selesai`, `/tutup`, `/lembar-disposisi-pdf` | `Umum/SuratMasukController` | `Actions/Administrasi/CatatSuratMasuk`, `UbahSuratMasuk`, `TeruskanSuratMasukKeKetua`, `DisposisiSuratMasuk`, `SelesaikanDisposisiSurat`, `TutupSuratMasuk`<br/>`Services/Administrasi/AksesPersuratanService`, `PenomoranService`, `BerkasPrivatService`, `NotifikasiService` | `SuratMasuk`, `SuratMasukStatusLog`, `DisposisiSurat`, `BerkasPrivat` | `umum/surat/masuk-index.tsx`<br/>`umum/surat/masuk-show.tsx` | `views/pdf/lembar-disposisi-surat.blade.php` |
| **Disposisi Surat Mandiri (Semua User Internal)**<br/>`/disposisi-surat`, `/{suratMasuk}`, `/disposisi`, `/selesai`, `/lembar-disposisi-pdf` | `DisposisiSuratMandiriController` (`routes/web.php`) | Memakai Action yang sama (`DisposisiSuratMasuk`, `SelesaikanDisposisiSurat`) untuk user yang menerima disposisi surat tanpa harus punya akses penuh modul `/umum` | `SuratMasuk`, `DisposisiSurat` | `disposisi-surat/index.tsx`<br/>`disposisi-surat/show.tsx` | `views/pdf/lembar-disposisi-surat.blade.php` |
| **Surat Keluar (Template + Maker-Checker)**<br/>`/umum/surat/keluar`, `/buat`, `/{suratKeluar}`, `/edit`, `/ajukan`, `/setujui`, `/revisi`, `/batalkan`, `/pdf` | `Umum/SuratKeluarController` | `Actions/Administrasi/SimpanSuratKeluar`, `AjukanSuratKeluar`, `SetujuiSuratKeluar`, `TolakRevisiSuratKeluar`, `BatalkanSuratKeluar`, `CetakSuratKeluar`<br/>`Services/Administrasi/TemplateSuratService`, `MakerChecker`, `PenomoranService` | `SuratKeluar`, `SuratKeluarCetakLog`, `JenisSurat`, `TemplateSurat`, `SuratMasuk` | `umum/surat/keluar-index.tsx`<br/>`umum/surat/keluar-form.tsx`<br/>`umum/surat/keluar-show.tsx` | `views/pdf/surat-keluar.blade.php` |
| **Arsip & Buku Agenda Surat (Full-Text Search)**<br/>`/umum/surat/arsip`, `/excel`, `/pdf` | `Umum/ArsipSuratController` | `Services/Administrasi/ArsipSuratService`, `AksesPersuratanService` | `SuratMasuk`, `SuratKeluar` | `umum/surat/arsip.tsx` | `views/pdf/agenda-surat.blade.php`<br/>`Exports/AgendaSuratExport` |

### C. Aset & Inventaris (K19 & Flag K23)

| Fitur & URL | Controller | Action / Service | Model / SQL View | Halaman React | PDF / Excel |
|---|---|---|---|---|---|
| **Daftar, Detail, Kategori, Kondisi & Hapus Buku Aset**<br/>`/umum/aset`, `/{aset}`, `/kategori/*`, `/kondisi/*`, `/{aset}/hapus-buku/{ajukan\|putuskan}`, `/stiker-pdf`, `/stiker-batch-pdf`, `/ekspor-excel`, `/ekspor-pdf` | `Umum/AsetController` | `Actions/Umum/CatatAset`, `PerbaruiAset`, `AjukanHapusBukuAset`, `PutuskanHapusBukuAset`, `SimpanKategoriAset`, `ToggleAktifKategoriAset`, `SimpanKondisiAset`, `ToggleAktifKondisiAset`<br/>`Services/Umum/AksesAsetService`, `PenomoranService`, `QrCodeSvg` | `Aset`, `KategoriAset`, `KondisiAset`, `BerkasPrivat`<br/>View SQL: **`v_nilai_buku_aset`** | `umum/aset/index.tsx`<br/>`umum/aset/show.tsx` | `views/pdf/stiker-aset-satuan.blade.php`<br/>`views/pdf/stiker-aset-batch.blade.php`<br/>`views/pdf/daftar-aset.blade.php`<br/>`Exports/DaftarAsetExport` |
| **Penyusutan Garis Lurus & Periode Aset** `[NONAKTIF FLAG K23]`<br/>`/umum/aset/penyusutan`, `/periode`, `/{periode}/{jalankan\|tutup\|buka-kembali\|ekspor-excel\|ekspor-pdf}` | `Umum/PenyusutanAsetController` (`middleware('fitur:penyusutan_aset')`) | `Actions/Umum/BuatPeriodeAkuntansi`, `JalankanPenyusutanPeriode`, `TutupPeriodeAkuntansi`, `BukaKembaliPeriodeAkuntansi`<br/>`Services/Umum/PenyusutanAsetService` | `PeriodeAkuntansi`, `PenyusutanAset`, `Aset`<br/>View SQL: **`v_nilai_buku_aset`** | `umum/aset/penyusutan.tsx` | `views/pdf/penyusutan-aset.blade.php`<br/>`Exports/PenyusutanAsetExport` |

### D. SDM & Kepegawaian (Status Fase 3)

| Fitur & URL | Status | Controller | Action / Service | Model | Halaman React | Excel |
|---|---|---|---|---|---|---|
| **Data Amil, Foto & Dokumen SK** (`SDM-T01`)<br/>`/umum/sdm/amil`, `/{amil}`, `/status`, `/foto`, `/dokumen/*`, `/ekspor-excel` | **Aktif** | `Umum/AmilController` | `Actions/Sdm/SimpanAmil`, `UbahStatusAktifAmil`, `UnggahFotoAmil`, `HapusFotoAmil`, `SimpanDokumenAmil`, `ArsipkanDokumenAmil`<br/>`Services/Sdm/AksesSdmService`, `IdentitasPribadiService` | `Amil`, `AmilDokumen`, `Jabatan`, `User`, `BerkasPrivat` | `umum/sdm/amil/index.tsx`<br/>`umum/sdm/amil/show.tsx` | `Exports/DaftarAmilExport` |
| **Master Jabatan** (`SDM-T01`)<br/>`/umum/sdm/jabatan`, `/toggle-aktif` | **Aktif** | `Umum/JabatanController` | `Actions/Sdm/SimpanJabatan`, `ToggleAktifJabatan` | `Jabatan` | `umum/sdm/jabatan/index.tsx` | — |
| **Absensi Web (`SDM-T02`), Kanban Tugas (`SDM-T03`), Laporan Kehadiran (`SDM-T04`), KPI Amil (`SDM-T05`)** | **Belum dibangun** | — | — | — | — | — |

---

## 2. Diagram Alur Status

### A. Surat Masuk & Disposisi Multi-Waka (K9)

```mermaid
stateDiagram-v2
    [*] --> diterima_arsip: CatatSuratMasuk (Admin Arsip + nomor agenda AGD/...)
    diterima_arsip --> diteruskan_ketua: TeruskanSuratMasukKeKetua
    diteruskan_ketua --> disposisi_waka: DisposisiSuratMasuk (Ketua → 1 atau beberapa Waka I–IV)
    disposisi_waka --> tindak_lanjut: DisposisiSuratMasuk (Waka → instruksi bawahan)
    tindak_lanjut --> selesai: SelesaikanDisposisiSurat (otomatis selesai bila semua cabang beres) atau TutupSuratMasuk
    disposisi_waka --> selesai: TutupSuratMasuk
```

### B. Surat Keluar (Maker-Checker)

```mermaid
stateDiagram-v2
    [*] --> draft: SimpanSuratKeluar (render placeholder {{variabel}} dari TemplateSurat)
    draft --> menunggu_persetujuan: AjukanSuratKeluar
    menunggu_persetujuan --> draft: TolakRevisiSuratKeluar (wajib catatan_revisi)
    menunggu_persetujuan --> disetujui: SetujuiSuratKeluar (Maker-Checker → nomor surat otomatis terbit!)
    draft --> dibatalkan: BatalkanSuratKeluar
    menunggu_persetujuan --> dibatalkan: BatalkanSuratKeluar
    disetujui --> dibatalkan: BatalkanSuratKeluar (wajib alasan)
```

### C. Hapus Buku Aset (K19)

```mermaid
stateDiagram-v2
    [*] --> aktif: CatatAset (nomor AST/{kode}/{tahun}/{urut:4})
    aktif --> hapus_buku_menunggu: AjukanHapusBukuAset (wajib alasan)
    hapus_buku_menunggu --> dihapusbukukan: PutuskanHapusBukuAset (setujui, Maker-Checker: kabag_sau/waka_4/ketua/admin)
    hapus_buku_menunggu --> aktif: PutuskanHapusBukuAset (tolak → hapus_buku_status = ditolak)
```

---

## 3. Titik Rawan & Efek Samping Lintas Modul

1. **Surat Sifat `rahasia` Disaring Ketat (`AksesPersuratanService`):**
   - Surat dengan `sifat = 'rahasia'` hanya bisa dilihat oleh `admin`, `admin_arsip`, `ketua`, atau user yang terlibat langsung (pencatat, pembuat, atau berada di rantai `disposisi_surat`). Jika user mengeluh surat tidak muncul di daftar/arsip, cek kolom `sifat` dan `AksesPersuratanService::terapkanCakupanSuratMasuk()` / `terapkanCakupanSuratKeluar()`.
2. **Penomoran Surat Keluar Bisa Terpisah per Jenis (`jenis_surat`):**
   - Nomor surat keluar **baru terbit saat `SetujuiSuratKeluar`** (bukan saat draft), dan mengikuti `jenis_surat.format_nomor` + `pisah_urutan` (misalnya SK punya urutan sendiri terpisah dari surat umum).
3. **Dua Jalur Akses Disposisi Surat:**
   - User bidang lain (mis. Staf Pengumpulan atau Pendistribusian) yang menerima disposisi surat masuk **tidak** membuka `/umum/surat/masuk`, melainkan lewat `/disposisi-surat` (`DisposisiSuratMandiriController`, terhubung dari badge launcher & topbar lewat `disposisi_surat_menunggu_count` di `HandleInertiaRequests`).
4. **Aset Tanpa Hard Delete & Dampak Flag K23 (`penyusutan_aset`):**
   - `Aset::deleting` melempar `LogicException`. Penonaktifan aset harus lewat alur Hapus Buku Maker-Checker.
   - Saat `SISFOZIS_FITUR_PENYUSUTAN_ASET=false`, `/umum/aset/penyusutan/*` mengembalikan **404**, dan `DaftarAsetExport` menyembunyikan kolom nilai buku/penyusutan melalui parameter `FiturService::penyusutanAsetAktif()`.
   - Stiker QR aset mengarah ke `/publik/verifikasi-aset/{uuid}` (tanpa nominal perolehan).
5. **Tautan `User ↔ Amil` & Privasi Dokumen SDM (`AksesSdmService`):**
   - Tabel `users` memiliki kolom `amil_id`. Di `HandleInertiaRequests` dan `User::avatarUrl()`, jabatan dan foto profil akun otomatis mengambil fallback dari relasi `user->amil` jika terhubung.
   - Data sensitif amil (NIK, dokumen SK) dibatasi `AksesSdmService::PERAN_LIHAT_SENSITIF` (`kabag_sau`, `admin_arsip`, `waka_4`, `ketua`, `admin`) — selain peran itu, user hanya boleh mengunduh dokumen miliknya sendiri (`user->amil_id === amil->id`).
