# Panduan & Peta Codebase SISFOZIS BAZNAS Kabupaten Cianjur

Panduan ini dirancang untuk **dua kegunaan**: membantu Anda melacak serta mengedit kode secara langsung saat menemukan bug, sekaligus menjadi rujukan path file & simbol yang presisi saat memberi instruksi kepada AI coding agent.

---

## 1. Pola Arsitektur Aplikasi (Cara Kerja 1 Fitur)

SISFOZIS dibangun dengan **Laravel 12 + Inertia 2 + React 19 (TypeScript) + PostgreSQL 17**. Seluruh fitur mengikuti rantai yang konsisten:

```mermaid
flowchart LR
    U["Browser / URL<br/>(mis. /distribusi/permohonan)"] --> R["routes/*.php<br/>+ Middleware<br/>(bidang / peran / fitur)"]
    R --> C["Controller<br/>app/Http/Controllers/..."]
    C -- "Tulis / ubah data" --> A["Action<br/>app/Actions/...<br/>(validasi + audit_logs)"]
    C -- "Baca / hitung" --> S["Service<br/>app/Services/..."]
    A --> S
    A --> M["Model & Tabel / View SQL<br/>app/Models/... & database/migrations/"]
    S --> M
    C -- "Inertia::render(...)" --> P["Halaman React TSX<br/>resources/js/pages/..."]
    C -- "DokumenPdfService" --> PDF["Template PDF Blade<br/>resources/views/pdf/..."]
    C -- "Excel::download" --> XLS["Kelas Export Excel<br/>app/Exports/..."]
```

**5 Aturan Emas Proyek yang Wajib Diingat Saat Melacak Bug:**
1. **Controller tidak menulis langsung ke database.** Semua aksi tambah/ubah/final/batal/setujui ada di `app/Actions/<Modul>/` (menurunkan `App\Actions\Action` dan memakai trait `MencatatAudit` untuk menulis ke `audit_logs`).
2. **Nominal rupiah selalu `BIGINT` bulat** (tanpa desimal). Persentase disimpan dalam *basis poin* (`1250` = `12,5%`) atau dihitung dari angka mentah dan baru dibulatkan saat tampil.
3. **Tanpa hard delete** pada transaksi bisnis (RKAT, penerimaan, penyaluran, pengeluaran kas, aset, laporan). Pembatalan menggunakan status `batal`/`arsip`/`dihapusbukukan`.
4. **Hak akses ditegakkan berlapis:** di middleware rute (`bidang:`, `peran:`, `fitur:`), dicek ulang di `Action`/`Service`, lalu dicerminkan di UI (`resources/js/components/app-sidebar.tsx` dan props Inertia).
5. **Beberapa laporan & saldo dibaca dari PostgreSQL Views** (`v_bku_kas_masuk`, `v_bku_kas_keluar`, `v_realisasi_rkat`, `v_saldo_sumber_dana`, `v_saldo_kelompok_dana`, `v_nilai_buku_aset`, `v_sk_upz_status`). Jika angka agregat salah, sering kali sumbernya ada di definisi View SQL pada `database/migrations/` atau di `app/Services/`.

### Cara Cepat Melacak File dalam 30 Detik

1. **Lihat URL di address bar browser**, misal `/pkp/keuangan/pengeluaran/12`.
2. **Buka file rute sesuai awalan URL** (lihat tabel indeks di Bagian 3), lalu cari path URL-nya → Anda langsung mendapat nama **Controller** dan **method**-nya.
3. **Untuk bug tampilan/UI/tombol:** cari baris `Inertia::render('...')` di method Controller tersebut → buka `resources/js/pages/<nama-render>.tsx`.
4. **Untuk bug simpan/validasi/status/error saat klik tombol:** lihat `Action` yang dipanggil di method `POST`/`PUT` Controller → buka `app/Actions/<Modul>/<NamaAction>.php`.
5. **Untuk bug angka/kalkulasi/rekap:** lihat `Service` yang dipanggil di Controller → buka `app/Services/...` (dan cek apakah memakai View SQL `v_*`).
6. **Untuk bug PDF atau Excel:** lihat `DokumenPdfService` (`resources/views/pdf/<nama>.blade.php`) atau `Excel::download(new ...Export)` (`app/Exports/<Nama>Export.php`).

---

## 2. Tabel "Gejala Bug → Mulai Cek di Sini"

Gunakan tabel ini sebagai pintu masuk pertama ketika menemukan masalah:

| Gejala yang Ditemui | Kemungkinan Penyebab | File Pertama yang Harus Dicek |
|---|---|---|
| **Halaman 403 ("Anda tidak memiliki akses")** | Peran tidak cocok di middleware rute, matriks bidang, atau pengecekan ulang di Action/Service | 1. File rute terkait di `routes/*.php`<br/>2. `config/sisfozis.php` (`matriks_peran`)<br/>3. `app/Http/Middleware/PastikanAksesBidang.php` & `PastikanPeran.php`<br/>4. Service akses modul (`AksesKeuanganService`, `AksesPersuratanService`, `AksesAsetService`, `AksesSdmService`) |
| **Halaman 404 padahal menunya dulu ada (COA, Jurnal, Buku Besar, Laporan PSAK 109, Penyusutan Aset)** | Fitur sengaja dinonaktifkan sementara oleh **Feature Flag K23** (`middleware('fitur:...')`) | 1. `config/sisfozis.php` (bagian `'fitur'`) & `.env` (`SISFOZIS_FITUR_AKUNTANSI`, `SISFOZIS_FITUR_PENYUSUTAN_ASET`)<br/>2. `app/Services/FiturService.php`<br/>3. `app/Http/Middleware/PastikanFiturAktif.php` |
| **Menu tidak muncul di Sidebar atau Kartu Launcher hilang** | Filter peran/flag di frontend sidebar atau `kartuLauncher()` di User | 1. `resources/js/lib/nav.ts` (daftar menu)<br/>2. `resources/js/components/app-sidebar.tsx` (filter peran & flag)<br/>3. `app/Models/User.php` (`kartuLauncher`, `bolehAksiBidang`)<br/>4. `resources/js/pages/dashboard.tsx` (kartu launcher 2x2) |
| **Tombol "Setujui / Finalkan / Sahkan" ditolak pesan Maker-Checker** | Pembuat transaksi mencoba menyetujui transaksinya sendiri | 1. `app/Services/MakerChecker.php`<br/>2. Action persetujuan terkait di `app/Actions/...` |
| **Error validasi form / simpan data gagal** | Aturan validasi di Action atau format payload dari React | 1. Action di `app/Actions/<Modul>/...` (bagian `validator(...)`)<br/>2. Halaman form di `resources/js/pages/...`<br/>3. Komponen input khusus: `resources/js/components/app/input-rupiah.tsx`, `input-nik.tsx`, `input-telepon.tsx` |
| **Status permohonan tidak bisa maju ke Tahap 7 / tidak bisa rollback / tombol hilang** | Integrasi Tahap 6 ↔ Pengeluaran Kas (K22) atau ada Adendum aktif (K24) atau BA final terkunci | 1. `app/Actions/Distribusi/ProsesLangkahPermohonan.php`<br/>2. `app/Services/Distribusi/TransisiDanaKeuanganService.php`<br/>3. `app/Models/Permohonan.php` (`bolehRollbackOleh`, `terkunciBeritaAcaraFinal`)<br/>4. `resources/js/pages/distribusi/permohonan/show.tsx` |
| **Angka Saldo Dana / Peringatan "Saldo tidak cukup" meleset** | Perhitungan potongan amil (`persen_amil_bp`), penyesuaian saldo, atau pengecualian sumber dana `KRB/KA/KFT` | 1. `app/Services/SaldoDanaService.php`<br/>2. View SQL `v_saldo_sumber_dana` (`database/migrations/2026_12_02_110000_update_saldo_view_dan_status_asesmen.php`) & `v_saldo_kelompok_dana`<br/>3. `app/Http/Controllers/Distribusi/SaldoDanaController.php` |
| **Angka BKU Kas Masuk/Keluar atau Cash Opname tidak cocok** | Pengeluaran penyaluran ganda, pengembalian sisa dana (K24), atau mutasi kas/bank | 1. `app/Services/Keuangan/BkuService.php`<br/>2. View `v_bku_kas_masuk` (`database/migrations/2026_12_23_100000_create_tambahan_dana_dan_pengembalian_sisa_tables.php`)<br/>3. View `v_bku_kas_keluar` (`database/migrations/2026_12_22_100000_link_pengeluaran_kas_ke_permohonan_dan_coa_uang_muka.php`) |
| **Angka Realisasi RKAT tidak sesuai transaksi** | Pemetaan pos (`pos_anggaran_pemetaan`) belum cocok, `pos_anggaran_id` di pengeluaran kas kosong, atau `realisasi_manual` tumpang tindih | 1. `app/Services/Perencanaan/RealisasiRkatService.php`<br/>2. View `v_realisasi_rkat` (`database/migrations/2026_12_17_100000_create_bku_pengeluaran_dan_cash_opname_tables.php`)<br/>3. `app/Http/Controllers/Pkp/PemetaanKegiatanController.php` |
| **Validasi silang RKAT (`VAL-1` s.d. `VAL-6`) gagal atau pagu kolaboratif salah** | Rumus agregasi L2–L7 atau persentase hak amil | 1. `app/Services/Rkat/ValidasiRkat.php` & `HitungRkat.php`<br/>2. `app/Services/Rkat/AlokasiRkatService.php` & `SinkronisasiNilaiRkatService.php` |
| **Format nomor dokumen salah (Kwitansi, BA, Surat, Aset, Pengeluaran, dll.)** | Template token penomoran atau urutan per tahun di `nomor_sequence` | 1. `config/penomoran.php` (ubah format cukup di sini)<br/>2. `app/Services/PenomoranService.php`<br/>3. Khusus Surat Keluar: kolom `format_nomor` di tabel `jenis_surat` |
| **Tampilan PDF terpotong, kop salah, QR tidak terbaca, atau terbilang keliru** | Template Blade PDF, pengaturan kertas/font DomPDF, atau data kop surat | 1. Template spesifik di `resources/views/pdf/<nama>.blade.php` (lihat daftar di [`07-halaman-publik-dan-pdf.md`](./07-halaman-publik-dan-pdf.md))<br/>2. Layout & kop bersama: `resources/views/pdf/layouts/dokumen.blade.php`, `partials/kop.blade.php`, `partials/tanda-tangan.blade.php`<br/>3. `app/Services/Pdf/DokumenPdfService.php`, `QrCodeSvg.php`, `Terbilang.php`<br/>4. Teks kop & pejabat: `config/sisfozis.php` (`kop_surat`, `pejabat_disposisi`) |
| **File ekspor Excel kolom salah / format angka rusak** | Kelas export Maatwebsite Excel | `app/Exports/<Nama>Export.php` (lihat peta lengkap di [`07-halaman-publik-dan-pdf.md`](./07-halaman-publik-dan-pdf.md)) |
| **Impor Excel gagal / baris ditolak / duplikat** | Parser impor atau pencocokan alias pos | 1. Impor Muzakki/Mustahik/UPZ: `app/Services/Impor/ImporEntitasService.php`<br/>2. Impor RKAT: `app/Services/Rkat/ParserRkatExcel.php`, `PratinjauImporRkat.php`, `TerapkanImporRkat.php`<br/>3. Impor COA: `app/Actions/Keuangan/PratinjauImporCoa.php`, `TerapkanImporCoa.php` |
| **Lampiran / foto profil / dokumen tidak bisa diunduh (403/404)** | Signed URL kedaluwarsa, file privat belum ada di disk, atau cek akses dokumen | 1. `app/Services/BerkasPrivatService.php`<br/>2. `app/Http/Controllers/BerkasPrivatController.php`<br/>3. `app/Models/BerkasPrivat.php` |
| **Error 419 (CSRF / sesi habis) atau data global (badge, flash, tahun aktif) tidak update** | Shared props Inertia atau exception handler | 1. `bootstrap/app.php` (handler 403/404/419)<br/>2. `app/Http/Middleware/HandleInertiaRequests.php`<br/>3. `resources/js/components/app-sidebar-header.tsx` |
| **Pencarian global (`Ctrl+K`) tidak menemukan data** | Query pencarian atau filter peran di controller global | 1. `app/Http/Controllers/PencarianGlobalController.php`<br/>2. `resources/js/components/app-sidebar-header.tsx` |
| **Warna, font, tampilan gelap/terang, atau layout rusak di mobile** | Token desain CSS atau komponen layout bersama | 1. `resources/css/app.css` (token warna `DESIGN.md`)<br/>2. `resources/js/layouts/app/app-sidebar-layout.tsx` & `public-layout.tsx`<br/>3. `resources/js/components/app/*` & `components/ui/*` |
| **Notifikasi lonceng / badge "Disposisi Saya" / "Disposisi Surat" tidak cocok** | Query hitungan badge atau pengirim notifikasi | 1. `app/Http/Middleware/HandleInertiaRequests.php` (`notifikasi`, `disposisi_saya_count`, `disposisi_surat_menunggu_count`)<br/>2. `app/Services/NotifikasiService.php`<br/>3. `app/Services/Distribusi/AntreanDisposisiService.php`<br/>4. `resources/js/components/notifikasi-popover.tsx` |

---

## 3. Indeks Panduan per Bidang & Modul

Pilih berkas di bawah sesuai awalan URL atau area fitur yang sedang Anda kerjakan:

| Berkas Panduan | Awalan URL / Area | Isi Utama |
|---|---|---|
| [`01-fondasi-dan-sistem.md`](./01-fondasi-dan-sistem.md) | `/login`, `/dashboard`, `/profil`, `/settings/*`, `/pengaturan/*`, `/berkas-privat/*` | Auth, 2FA, RBAC 18 peran, Feature Flags K23, Layout/Sidebar/Ctrl+K, Master Data, Pengguna, Audit Log, Penomoran, Berkas Privat, Mesin PDF/QR, Perintah Docker & Testing |
| [`02-pengumpulan-dan-upz.md`](./02-pengumpulan-dan-upz.md) | `/pengumpulan/*`, `/umum/upz/*`, `/pkp/laporan-setoran-upz` | Dasbor Pengumpulan, Muzakki (+ impor), Penerimaan ZIS, Kwitansi, Pembatalan Maker-Checker, Berita Acara Harian, Laporan Penerimaan, UPZ & SK UPZ (+ scheduler H-90/60/30) |
| [`03-distribusi-dan-permohonan.md`](./03-distribusi-dan-permohonan.md) | `/distribusi/*` | Dasbor, Saldo Dana, Pemohon, Mustahik (+ impor), Permohonan 7 Langkah (K8), Adendum Tambahan Dana & Sisa Dana (K24), Disposisi Saya, Penyaluran, Berita Acara, Laporan |
| [`04-pkp-rkat-dan-kinerja.md`](./04-pkp-rkat-dan-kinerja.md) | `/pkp`, `/pkp/rencana/*`, `/{bidang}/rkat/*`, `/pkp/kegiatan`, `/pkp/realisasi`, `/pkp/plotting`, `/pkp/kinerja` | Dasbor PKP, RKAT Manual & Kolaboratif 3 Bidang (K17), Validasi VAL-1..6, Impor/Bandingkan RKAT, Tahun Anggaran & Pemetaan Pos, RKAT vs Realisasi (`v_realisasi_rkat`), Plotting Pengendalian, Laporan Kinerja (K18) |
| [`05-pkp-keuangan-dan-arsip.md`](./05-pkp-keuangan-dan-arsip.md) | `/pkp/keuangan/*`, `/{bidang}/arsip/*` | Dasbor Keuangan, BKU Masuk/Keluar, Pengeluaran Kas (+ integrasi Tahap 6 K22 & Pengembalian Sisa K24), Cash Opname, Rekap Transaksi Rekening (K21), Posisi Keuangan Manual, Arsip Dokumen PPID, serta modul `[NONAKTIF FLAG K23]` (COA, Jurnal, Buku Besar, Laporan PSAK 109) |
| [`06-sau-surat-aset-sdm.md`](./06-sau-surat-aset-sdm.md) | `/umum`, `/umum/surat/*`, `/disposisi-surat/*`, `/umum/aset/*`, `/umum/sdm/*` | Dasbor SAU, Surat Masuk & Disposisi Multi-Waka (K9), Disposisi Surat Mandiri, Surat Keluar & Template, Arsip/Agenda Surat, Inventaris Aset & Stiker QR + `[NONAKTIF FLAG K23]` Penyusutan Aset, SDM (`amil` & `jabatan`, plus status Fase 3) |
| [`07-halaman-publik-dan-pdf.md`](./07-halaman-publik-dan-pdf.md) | `/publik/*`, `/akses/{token}`, `resources/views/pdf/*`, `app/Exports/*` | Beranda Publik, 6 halaman Verifikasi QR, Verifikasi SK UPZ, Lacak Permohonan, Portal Pimpinan (`/akses/{token}`), serta katalog lengkap 33 berkas template PDF dan 23 berkas kelas Export Excel |

---

## 4. Peta Singkat Direktori Proyek

```text
d:\IT\sim-baznas\
├── routes/                     # 12 berkas definisi URL & middleware (mulai lacak dari sini)
├── config/
│   ├── sisfozis.php            # Matriks RBAC 18 peran, Feature Flags K23, kop surat, pejabat
│   └── penomoran.php           # Template nomor otomatis untuk semua dokumen (K15)
├── app/
│   ├── Http/Middleware/        # HandleInertiaRequests, PastikanAksesBidang, PastikanPeran, PastikanFiturAktif, PastikanDuaFaktor
│   ├── Http/Controllers/       # Pengendali per domain (Auth, Distribusi, Pengaturan, Pengumpulan, Pkp, Publik, Settings, Umum)
│   ├── Actions/                # Semua operasi tulis/ubah data + audit log (17 folder domain)
│   ├── Services/               # Logika hitung, validasi, query laporan, PDF, QR, penomoran, RBAC modul
│   ├── Models/                 # 105 Model Eloquent + 3 Trait di Models/Concerns/
│   ├── Exports/                # 23 berkas ekspor & template impor Excel (Maatwebsite Excel)
│   └── Console/Commands/       # Perintah terjadwal (periksa SK UPZ)
├── database/migrations/        # Skema tabel & 7 PostgreSQL Views (v_*)
├── resources/
│   ├── css/app.css             # Token desain warna & tipografi (docs/DESIGN.md)
│   ├── js/
│   │   ├── lib/nav.ts          # Definisi seluruh menu sidebar per bidang
│   │   ├── layouts/            # Kerangka halaman (app, auth, public, settings, standalone-account)
│   │   ├── components/         # Komponen UI (ui/), komponen bisnis (app/, rkat/, pkp/, publik/), sidebar & topbar
│   │   └── pages/              # Halaman React TSX per modul (cocok 1:1 dengan Inertia::render)
│   └── views/pdf/              # 33 berkas template Blade untuk DomPDF (+ layouts/ & partials/)
└── docs/                       # PRD, DESIGN.md, open-questions.md, modules/, dan panduan/ ini
```
