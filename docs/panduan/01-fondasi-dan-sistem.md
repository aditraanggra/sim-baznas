# 01 — Fondasi, Autentikasi, RBAC, UI Global & Pengaturan Sistem

Dokumen ini memetakan seluruh lapisan infrastruktur bersama yang dipakai oleh semua bidang: login & 2FA, hak akses 18 peran, Feature Flags K23, kerangka layout/sidebar/Ctrl+K, pengaturan admin, penomoran dokumen, berkas privat, serta perintah lokal Docker.

---

## 1. Autentikasi, 2FA, Profil & Pengaturan Akun

**Berkas Rute:** `routes/auth.php`, `routes/settings.php`

| Fitur / URL | Controller | Action / Service | Model | Halaman React (`resources/js/pages/`) |
|---|---|---|---|---|
| Login (`/login`) & Logout (`/logout`) | `Auth/AuthenticatedSessionController` | — (mencatat `LoginHistory`, mendukung login **username atau email**) | `User`, `LoginHistory` | `auth/login.tsx` |
| Challenge 2FA (`/two-factor-challenge`) | `Auth/TwoFactorController` | `Services/TotpService` | `User` | `auth/two-factor-challenge.tsx` |
| Setup 2FA (`/settings/two-factor`) | `Auth/TwoFactorController` | `Actions/Pengguna/KelolaDuaFaktor`, `Services/TotpService` | `User` | `settings/two-factor.tsx` |
| Lupa / Reset Sandi (`/forgot-password`, `/reset-password/{token}`) | `Auth/PasswordResetLinkController`, `Auth/NewPasswordController` | — | `User` | `auth/forgot-password.tsx`, `auth/reset-password.tsx` |
| Verifikasi Email & Konfirmasi Sandi (`/verify-email`, `/confirm-password`) | `Auth/EmailVerificationPromptController`, `VerifyEmailController`, `ConfirmablePasswordController` | — | `User` | `auth/verify-email.tsx`, `auth/confirm-password.tsx` |
| Profil Mandiri & Foto (`/profil`, `/profil/foto`) | `Settings/ProfileController` | `Actions/Profil/SimpanProfilMandiri`, `UnggahFotoProfil`, `HapusFotoProfil` | `User`, `UserProfile`, `Amil`, `BerkasPrivat` | `profil/index.tsx` (+ `components/profil/foto-profil-crop-dialog.tsx`) |
| Ubah Kata Sandi (`/settings/password`) | `Settings/PasswordController` | — | `User` | `settings/password.tsx` |
| Tema / Tampilan (`/settings/appearance`) | Closure di `routes/settings.php` | — | — | `settings/appearance.tsx` |

> **Catatan Konfigurasi Keamanan (`config/sisfozis.php`):**
> - `aktifkan_2fa_login` (env `SISFOZIS_2FA_LOGIN`, default `false`) & `paksa_2fa_middleware` (`false`) mengontrol apakah middleware `PastikanDuaFaktor` memaksa peran `admin`/`keuangan` mengaktifkan 2FA.
> - `sandi_kuat_ketat` (`false`) mengontrol penegakan aturan sandi ketat.

---

## 2. RBAC 18 Peran, Middleware, Maker-Checker & Feature Flags

### A. Middleware Terdaftar (`bootstrap/app.php`)

| Alias Middleware | Kelas | Fungsi & Respons Saat Ditolak |
|---|---|---|
| `bidang:<kode>,<aksi>` | `app/Http/Middleware/PastikanAksesBidang.php` | Cek `User::bolehAksiBidang()` terhadap `config/sisfozis.php` (`matriks_peran`). Ditolak → **403**. |
| `peran:<p1>,<p2>,...` | `app/Http/Middleware/PastikanPeran.php` | Cek `User::hasAnyRole(...)` (Spatie Permission). Ditolak → **403**. |
| `fitur:<kode>` | `app/Http/Middleware/PastikanFiturAktif.php` | Cek `FiturService::aktif($kode)` terhadap `config/sisfozis.php` (`fitur`). Nonaktif → **404**. |
| `wajib.2fa` (juga aktif global di grup `web`) | `app/Http/Middleware/PastikanDuaFaktor.php` | Redirect ke `/settings/two-factor` jika 2FA login aktif & wajib. |
| *(Global web)* | `app/Http/Middleware/HandleInertiaRequests.php` | Mengirim shared props ke seluruh halaman React (`auth.user`, `fitur`, `tahun_aktif`, `notifikasi`, `disposisi_saya_count`, `disposisi_surat_menunggu_count`, `flash`). |

### B. 18 Peran Tetap + `admin` (K3, K7, K12)

Sumber kebenaran tunggal: `config/sisfozis.php` (bagian `'peran'` dan `'matriks_peran'`) dan `app/Models/User.php`.

- **Bidang Pengumpulan:** `pelayanan_muzakki`, `kabag_pengumpulan`, `waka_1`
- **Bidang Pendistribusian & Pendayagunaan:** `pelayanan_mustahik`, `staf_pendistribusian`, `staf_pendayagunaan`, `kabag_pendis_pendag`, `waka_2`
- **Bidang SAU (Umum):** `admin_arsip`, `kabag_sau`, `waka_4`
- **Bidang PKP:** `perencanaan`, `keuangan`, `kabag_pkp`, `waka_3`
- **Lintas Bidang / Khusus:** `ketua` (lihat & setujui semua bidang), `amil` (peran dasar otomatis untuk semua pengguna internal), `upz` (eksternal; hanya melihat data UPZ sendiri lewat trait `app/Models/Concerns/CakupanUpz.php`), `admin` (akses penuh + `/pengaturan/*`).
- **Peran khusus per modul:** beberapa modul memakai service akses tambahan di luar `matriks_peran`:
  - `app/Services/Keuangan/AksesKeuanganService.php`
  - `app/Services/Administrasi/AksesPersuratanService.php`
  - `app/Services/Umum/AksesAsetService.php`
  - `app/Services/Sdm/AksesSdmService.php`
  - `app/Actions/Rkat/RkatBidangAction.php` (`PERAN_LIHAT`)

### C. Maker-Checker & Audit Log

- **Maker-Checker:** `app/Services/MakerChecker.php` — menolak persetujuan apabila user penyetuju sama dengan pembuat (`created_by` / `dibuat_oleh`). Dipakai di pembatalan penerimaan, persetujuan pengeluaran kas, surat keluar, hapus buku aset, pengesahan RKAT/kinerja/laporan keuangan, dan adendum dana.
- **Audit Log:**
  - Base class: `app/Actions/Action.php`
  - Trait audit: `app/Models/Concerns/MencatatAudit.php` → menulis ke tabel `audit_logs` (`app/Models/AuditLog.php`).
  - Trait pembuat otomatis: `app/Models/Concerns/MemilikiPembuat.php` (mengisi `created_by`).

### D. Feature Flags K23 (Penonaktifan Sementara)

Sumber: `config/sisfozis.php` (`fitur`) & `app/Services/FiturService.php`.

| Kode Flag | Variabel `.env` | Default | Dampak Saat `false` |
|---|---|---|---|
| `akuntansi_psak109` | `SISFOZIS_FITUR_AKUNTANSI` | `false` | Rute COA, Jurnal, Template Jurnal, Buku Besar, Laporan PSAK 109, dan Jurnal Selisih Cash Opname mengembalikan **404**; menu disembunyikan di `app-sidebar.tsx`; `GeneratorJurnalService` dilewati; Dasbor Keuangan tampil dalam mode Operasional Kas. |
| `penyusutan_aset` | `SISFOZIS_FITUR_PENYUSUTAN_ASET` | `false` | Rute `/umum/aset/penyusutan/*` mengembalikan **404**; menu "Penyusutan & Periode" disembunyikan di `app-sidebar.tsx`; tampilan/ekspor nilai buku & penyusutan aset disembunyikan. |

---

## 3. Kerangka UI, Navigasi, Pencarian Global & Notifikasi

| Elemen UI | File Utama | Keterangan |
|---|---|---|
| **Halaman Launcher 2×2** (`/dashboard`, `/launcher`) | `resources/js/pages/dashboard.tsx` (rute di `routes/web.php`) | Menampilkan kartu bidang berdasarkan `auth.user.kartu_launcher`. |
| **Daftar Menu Sidebar** | `resources/js/lib/nav.ts` | Mendefinisikan `navPerBidang` (4 bidang), `navPengaturanGroups`, `navAkunGroups`, `BIDANG_META`, dan `deteksiBidangAktif()`. |
| **Logika Filter Sidebar** | `resources/js/components/app-sidebar.tsx` | Menyaring menu berdasarkan peran (`PERAN_LIHAT_ASET`, `PERAN_LIHAT_SDM`, `PERAN_PENUH_SURAT`, `bolehLihatRkatDanSaldo`, `bolehLihatKeuangan`), akun UPZ eksternal, Feature Flag K23, dan menampilkan badge `disposisi_saya_count`. |
| **Top Bar & Pencarian `Ctrl+K`** | `resources/js/components/app-sidebar-header.tsx`<br/>`app/Http/Controllers/PencarianGlobalController.php` | Tombol kembali ke launcher, chip bidang aktif, breadcrumb, pemilih tahun aktif (khusus `/pkp` & `/dashboard`), pencarian global `/pencarian-global`, dan lonceng notifikasi. |
| **Notifikasi In-App** | `resources/js/components/notifikasi-popover.tsx`<br/>`app/Http/Controllers/NotifikasiController.php`<br/>`app/Services/NotifikasiService.php`<br/>`app/Models/Notifikasi.php` | Rute `/notifikasi/{notifikasi}/baca` & `/notifikasi/baca-semua`. Daftar terbaru dibagikan via `HandleInertiaRequests`. |
| **Layout Halaman** | `resources/js/layouts/app-layout.tsx` → `layouts/app/app-sidebar-layout.tsx`<br/>`resources/js/layouts/auth-layout.tsx`<br/>`resources/js/layouts/public-layout.tsx`<br/>`resources/js/layouts/settings/layout.tsx`<br/>`resources/js/layouts/standalone-account-layout.tsx` | Pembungkus tiap area aplikasi (internal sidebar, login, publik, pengaturan akun). |
| **Halaman Error 403 / 404** | `resources/js/pages/error.tsx` | Dirender otomatis oleh exception handler di `bootstrap/app.php`. |
| **Token Warna & Tipografi** | `resources/css/app.css` | Implementasi `docs/DESIGN.md` (Tailwind 4 + CSS variables, palet BAZNAS & 4 bidang). |
| **Komponen Aplikasi Bersama** | `resources/js/components/app/` | `input-rupiah.tsx`, `input-nik.tsx`, `input-telepon.tsx`, `input-cari.tsx`, `nominal-rupiah.tsx`, `status-badge.tsx`, `timeline.tsx`, `empty-state.tsx`, `page-header.tsx`, `pemilih-periode.tsx`, `unggah-berkas.tsx`, `pratinjau-pdf-modal.tsx`, `dialog-berita-acara.tsx`, `panel-impor-entitas.tsx`, `bagian-ketua-lembaga.tsx`. |
| **Komponen Primitif UI** | `resources/js/components/ui/*` | Komponen shadcn/ui (Button, Dialog, Sheet, Table, Tabs, Command, Calendar, Combobox, Chart, Sonner, Sidebar, dll.). |
| **Helper Format & Hooks** | `resources/js/lib/format.ts`, `utils.ts`, `rkat-label.ts`<br/>`resources/js/hooks/use-appearance.tsx`, `use-debounce.ts`, `use-initials.tsx`, `use-mobile.tsx` | Format rupiah id-ID, tanggal, debounce pencarian, deteksi mobile. |

> **Titik Rawan — File Legacy yang Sudah Tidak Dirender Rute Aktif:**
> Jangan tertukar saat mengedit! Berkas berikut masih ada di repo sebagai sisa fase awal, **bukan** halaman yang dirender rute aktif:
> - `resources/js/pages/launcher.tsx` (yang aktif untuk `/dashboard` & `/launcher` adalah `resources/js/pages/dashboard.tsx`).
> - `resources/js/pages/modul/bidang-dashboard.tsx` & `resources/js/pages/pkp/placeholder.tsx` & `resources/js/pages/welcome.tsx` (setiap bidang sudah punya `dasbor.tsx` sendiri).

---

## 4. Administrasi Sistem (`/pengaturan/*`, Khusus `peran:admin`)

**Berkas Rute:** `routes/pengaturan.php`

| Fitur / URL | Controller | Action / Service | Model | Halaman React |
|---|---|---|---|---|
| **Pengguna** (`/pengaturan/pengguna`) | `Pengaturan/PenggunaController` | `Actions/Pengguna/SimpanPengguna`, `ToggleStatusPengguna`, `ResetSandiPengguna` | `User`, `Upz`, `Amil` | `pengaturan/pengguna.tsx` |
| **Data Referensi / Master Data** (`/pengaturan/master-data`) | `Pengaturan/MasterDataController` | `Actions/Master/SimpanMasterGenerik`, `ToggleAktifMasterGenerik`<br/>`Services/MasterDataRegistry` | 18 jenis master (lihat daftar di bawah) | `pengaturan/master-data.tsx` |
| **Pos Anggaran RKAT** (`/pengaturan/pos-anggaran`) | `Pengaturan/PosAnggaranController` | `Actions/Pos/SimpanPos`, `NonaktifkanPos`<br/>`Services/PohonPos` | `PosAnggaran`, `PosAlias` | `pengaturan/pos-anggaran.tsx` |
| **Impor Data Generik** (`/pengaturan/impor`) | `Pengaturan/ImporController` | `Actions/Impor/MulaiImpor`<br/>`Services/Impor/ImporEntitasService` | `ImportJob`, `ImportRow` | `pengaturan/impor.tsx`, `pengaturan/impor-hasil.tsx` |
| **Riwayat Aktivitas / Audit Log** (`/pengaturan/audit`) | `Pengaturan/ImporController@audit` | — | `AuditLog` | `pengaturan/audit.tsx` |
| **Tautan Akses Portal Pimpinan** (`/pengaturan/tautan-akses`) | `Pengaturan/TautanAksesController` | `Actions/Pengaturan/BuatTautanAkses`, `CabutTautanAkses`, `PutarTautanAkses` | `TautanAkses`, `AksesDokumenLog` | `pengaturan/tautan-akses.tsx` |

**Daftar 18 Jenis Master Data di `app/Services/MasterDataRegistry.php`:**
`bidang`, `jenis_dana`, `dana_kelompok`, `sumber_dana`, `asnaf`, `program`, `kegiatan`, `metode_bayar`, `rekening_bank`, `jenis_dokumen`, `status_dokumen`, `bentuk_bantuan`, `jenis_upz`, `jenis_surat`, `kategori_dokumen`, `kategori_aset`, `kondisi_aset`, `desa` (beserta `kecamatan`, `kabupaten`, `provinsi`).

---

## 5. Layanan Infrastruktur Bersama (`app/Services/`)

| Layanan | File | Kegunaan & Titik Rawan |
|---|---|---|
| **Penomoran Dokumen (K15)** | `config/penomoran.php`<br/>`app/Services/PenomoranService.php`<br/>`app/Models/NomorSequence.php` | Menghasilkan nomor urut tahunan dengan *row-locking* (`lockForUpdate`). Untuk mengganti format nomor (mis. kwitansi `KW/...`, BA `BA-PNR/...`, pengeluaran `KKL/...`), cukup edit `config/penomoran.php` tanpa ubah kode Action. |
| **Mesin PDF, QR & Terbilang** | `app/Services/Pdf/DokumenPdfService.php`<br/>`app/Services/QrCodeSvg.php`<br/>`app/Services/Terbilang.php` | Mengisi otomatis `kop` dari `config('sisfozis.kop_surat')`, logo base64 (`public/images/logo-baznas.png`), `terbilang`, `qr_data_uri` (ISO/IEC 18004 SVG), watermark `draft`/`salinan`, dan label `cetak_ulang_ke`. |
| **Berkas Privat & Signed URL** | `app/Services/BerkasPrivatService.php`<br/>`app/Http/Controllers/BerkasPrivatController.php`<br/>`app/Models/BerkasPrivat.php`, `BerkasUnduhLog.php` | Semua lampiran sensitif (foto profil, KTP, SK UPZ, surat, bukti kas, arsip) disimpan di disk privat dan diakses lewat `/berkas-privat/{uuid}` bertanda tangan sementara (`middleware('signed')`) + tercatat di `berkas_unduh_log`. |
| **Enkripsi & Masking NIK (Q-11)** | `app/Services/IdentitasPribadiService.php` | Menyimpan NIK terenkripsi (`nik_encrypted`), HMAC-SHA256 (`nik_hash`) untuk deteksi duplikat/pencarian, dan versi tersensor (`nik_masked`) untuk tampilan UI. Dipakai di `Muzakki`, `Mustahik`, `Pemohon`, dan `Amil`. |
| **Filter Periode Bersama** | `app/Services/PeriodeService.php` | Helper parsing rentang tanggal (harian, bulanan, triwulan, semester, tahunan, rentang kustom) untuk halaman laporan. |

---

## 6. Perintah Cepat Verifikasi & Debug di Lokal (Windows + Docker)

> **Ingat:** PHP 8.4 berjalan di dalam Docker (`sim-baznas-app:latest`), bukan PHP host Windows.

- **Cek log error Laravel terbaru:** buka `storage/logs/laravel.log`.
- **Jalankan 1 file uji Pest spesifik (cepat saat fix bug):**
  ```powershell
  docker run --rm --network sim-baznas_pkp-network -v "D:/IT/sim-baznas:/var/www/html" -w /var/www/html -e APP_ENV=testing -e DB_HOST=pkp-postgres -e DB_PORT=5432 sim-baznas-app:latest php vendor/bin/pest tests/Feature/NamaTest.php
  ```
- **Lint PHP (Pint):**
  ```powershell
  docker run --rm -v "D:/IT/sim-baznas:/var/www/html" -w /var/www/html sim-baznas-app:latest php vendor/bin/pint --test
  ```
- **Cek TypeScript & ESLint:**
  ```powershell
  node node_modules/typescript/bin/tsc --noEmit
  node node_modules/eslint/bin/eslint.js resources/js
  ```
- **Build aset frontend (saat edit file `.tsx` / `.css`):**
  ```powershell
  docker run --rm -v "D:/IT/sim-baznas:/var/www/html" -w /var/www/html node:22-alpine npm run build
  ```
- **Lacak pemanggilan simbol lintas file via CodeGraph:**
  ```powershell
  cmd /c "codegraph explore \"NamaClassAtauMethod\""
  ```
