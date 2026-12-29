# 02 — Bidang Pengumpulan & Layanan UPZ

**Awalan URL:** `/pengumpulan/*`, `/umum/upz/*`, `/pkp/laporan-setoran-upz`
**Berkas Rute:** `routes/pengumpulan.php` (Pengumpulan), `routes/umum.php` (UPZ & SK UPZ), `routes/perencanaan.php` (shortcut `/pkp/laporan-setoran-upz`)

> **Perhatian Lokasi Rute UPZ:** Manajemen master UPZ & SK UPZ berada di bawah Bidang SAU (`/umum/upz`), sedangkan halaman laporan setoran UPZ bisa diakses lewat `/umum/upz/laporan-setoran` maupun `/pkp/laporan-setoran-upz` menggunakan controller yang sama (`Umum/UpzController@laporanSetoran`).

---

## 1. Peta Fitur → Berkas

### A. Bidang Pengumpulan (`routes/pengumpulan.php`)

| Fitur & URL | Controller | Action / Service | Model / SQL View | Halaman React (`resources/js/pages/`) | PDF / Excel |
|---|---|---|---|---|---|
| **Dasbor Pengumpulan**<br/>`/pengumpulan` | `Pengumpulan/DasborPengumpulanController` | `Services/LaporanPenerimaanService` | `Penerimaan`, `PenerimaanItem`, `BeritaAcaraPenerimaan`, `PembatalanPenerimaan` | `pengumpulan/dasbor.tsx` | — |
| **Perencanaan RKAT Bidang**<br/>`/pengumpulan/rkat/*` | `RkatBidangController` (`bidang = pengumpulan`) | Lihat [`04-pkp-rkat-dan-kinerja.md`](./04-pkp-rkat-dan-kinerja.md) | `RkatTahapBidang`, `RkatKegiatanRencana`, `RkatPelengkapBidang` | `rkat/bidang/index.tsx` | — |
| **Data Muzakki & Detail**<br/>`/pengumpulan/muzakki`, `/{muzakki}`, `/cek-duplikat` | `Pengumpulan/MuzakkiController` | `Actions/Pengumpulan/SimpanMuzakki`<br/>`Services/IdentitasPribadiService` | `Muzakki`, `Desa`, `Kecamatan`, `Penerimaan` | `pengumpulan/muzakki/index.tsx`<br/>`pengumpulan/muzakki/show.tsx` | — |
| **Impor Muzakki Excel**<br/>`/pengumpulan/muzakki/impor/*` | `Pengumpulan/MuzakkiController` (`imporIndex`, `unduhTemplate`, `pratinjauImpor`, `terapkanImpor`) | `Services/Impor/ImporEntitasService` | `ImportJob`, `ImportRow`, `Muzakki` | `pengumpulan/muzakki/impor.tsx` (+ `components/app/panel-impor-entitas.tsx`) | `Exports/TemplateImporMuzakkiExport` |
| **Daftar & Form Penerimaan**<br/>`/pengumpulan/penerimaan`, `/buat`, `/draft`, `/final`, `/{penerimaan}` | `Pengumpulan/PenerimaanController` | `Actions/Pengumpulan/SimpanDraftPenerimaan`<br/>`Actions/Pengumpulan/FinalkanPenerimaan`<br/>`Services/PenomoranService`<br/>`Services/Keuangan/GeneratorJurnalService` | `Penerimaan`, `PenerimaanItem`, `Kwitansi`, `Muzakki`, `Upz`, `SumberDana`, `MetodeBayar`, `RekeningBank` | `pengumpulan/penerimaan/index.tsx`<br/>`pengumpulan/penerimaan/form.tsx`<br/>`pengumpulan/penerimaan/show.tsx` | — |
| **Cetak Kwitansi A5 + QR**<br/>`/pengumpulan/penerimaan/{penerimaan}/kwitansi` | `Pengumpulan/PenerimaanController@cetakKwitansi` | `Actions/Pengumpulan/CetakKwitansi`<br/>`Services/Pdf/DokumenPdfService`, `QrCodeSvg`, `Terbilang` | `Kwitansi`, `KwitansiCetakLog` | *(modal/stream PDF)* | `views/pdf/kwitansi-penerimaan.blade.php` |
| **Pembatalan Penerimaan (Maker-Checker)**<br/>`/pengumpulan/penerimaan/{penerimaan}/batal-ajukan`<br/>`/pengumpulan/penerimaan/pembatalan/{pembatalan}/setujui` | `Pengumpulan/PenerimaanController` (`ajukanPembatalan`, `setujuiPembatalan`) | `Actions/Pengumpulan/AjukanPembatalanPenerimaan`<br/>`Actions/Pengumpulan/SetujuiPembatalanPenerimaan`<br/>`Services/MakerChecker` | `PembatalanPenerimaan`, `Penerimaan`, `BeritaAcaraPenerimaan` | `pengumpulan/penerimaan/show.tsx` | — |
| **Berita Acara Harian**<br/>`/pengumpulan/berita-acara/*` | `Pengumpulan/BeritaAcaraPenerimaanController` | `Actions/Pengumpulan/BuatBeritaAcaraPenerimaan`<br/>`UbahBeritaAcaraPenerimaan`<br/>`FinalkanBeritaAcaraPenerimaan`<br/>`BatalkanBeritaAcaraPenerimaan` | `BeritaAcaraPenerimaan`, `Penerimaan`, `RekeningTransaksiBa` | `pengumpulan/berita-acara/index.tsx` (+ `components/app/dialog-berita-acara.tsx`) | `views/pdf/berita-acara-penerimaan.blade.php` |
| **Laporan Penerimaan**<br/>`/pengumpulan/laporan`, `/pdf`, `/excel` | `Pengumpulan/LaporanPenerimaanController` | `Services/LaporanPenerimaanService`<br/>`Services/PeriodeService` | `Penerimaan`, `PenerimaanItem`, `SumberDana`, `Upz`, `MetodeBayar` | `pengumpulan/laporan.tsx` | `views/pdf/laporan-penerimaan.blade.php`<br/>`Exports/LaporanPenerimaanExport` |
| **Arsip Dokumen (Read-only Bidang)**<br/>`/pengumpulan/arsip/*` | `Pkp/ArsipDokumenController` (`bidang = pengumpulan`) | Lihat [`05-pkp-keuangan-dan-arsip.md`](./05-pkp-keuangan-dan-arsip.md) | `DokumenArsip`, `KategoriDokumen` | `pkp/arsip/index.tsx` | — |

### B. Layanan UPZ & SK UPZ (`routes/umum.php` & `routes/console.php`)

| Fitur & URL | Controller / Command | Action / Service | Model / SQL View | Halaman React |
|---|---|---|---|---|
| **Data UPZ & Detail**<br/>`/umum/upz`, `/umum/upz/{upz}` | `Umum/UpzController` (`index`, `store`, `toggleAktif`, `show`) | `Actions/Upz/SimpanUpz`, `ToggleAktifUpz`<br/>`Services/PenomoranService` | `Upz`, `JenisUpz`, `Desa`, `Kecamatan`<br/>Trait: `Concerns/CakupanUpz` | `umum/upz/index.tsx`<br/>`umum/upz/show.tsx` |
| **Unggah & Status SK UPZ**<br/>`/umum/upz/{upz}/sk` | `Umum/UpzController@storeSk` | `Actions/Upz/SimpanSkUpz`<br/>`Services/BerkasPrivatService` | `SkUpz`, `BerkasPrivat`<br/>View SQL: **`v_sk_upz_status`** | `umum/upz/show.tsx` |
| **Laporan Setoran UPZ**<br/>`/umum/upz/laporan-setoran` & `/pkp/laporan-setoran-upz` | `Umum/UpzController@laporanSetoran` | `Services/LaporanPenerimaanService` | `Upz`, `Penerimaan`, `PenerimaanItem` | `umum/upz/laporan-setoran.tsx` |
| **Scheduler Peringatan SK H-90 / H-60 / H-30** | `Console/Commands/PeriksaMasaBerlakuSkUpzCommand`<br/>(dijadwalkan di `routes/console.php` tiap `07:00`) | `Services/NotifikasiService` | `SkUpz`, `Notifikasi` | Popover notifikasi di topbar |

---

## 2. Diagram Alur Status

### A. Penerimaan & Pembatalan Maker-Checker

```mermaid
stateDiagram-v2
    [*] --> draft: SimpanDraftPenerimaan
    draft --> final: FinalkanPenerimaan (terbitkan Kwitansi + QR)
    [*] --> final: FinalkanPenerimaan langsung
    final --> pengajuan_batal: AjukanPembatalanPenerimaan (wajib alasan)
    pengajuan_batal --> batal: SetujuiPembatalanPenerimaan (Maker-Checker: bukan pembuat/petugas)
    pengajuan_batal --> final: SetujuiPembatalanPenerimaan (keputusan = ditolak)
```

### B. Berita Acara Penerimaan Harian

```mermaid
stateDiagram-v2
    [*] --> draft: BuatBeritaAcaraPenerimaan (tarik penerimaan final hari tsb)
    draft --> final: FinalkanBeritaAcaraPenerimaan (mengunci transaksi hari tsb)
    draft --> batal: BatalkanBeritaAcaraPenerimaan (lepas berita_acara_id)
    final --> batal: BatalkanBeritaAcaraPenerimaan (khusus kabag_pengumpulan/admin, diblokir jika sudah terpakai Rekap Rekening Final)
    final --> digantikan: Otomatis saat SetujuiPembatalanPenerimaan (terbitkan BA Revisi ke-n bernomor baru)
```

---

## 3. Titik Rawan & Efek Samping Lintas Modul

1. **Finalisasi Penerimaan (`FinalkanPenerimaan`) langsung mengalir ke 4 modul lain:**
   - **BKU Kas Masuk:** otomatis muncul di View SQL `v_bku_kas_masuk` (`WHERE p.status = 'final'`).
   - **Saldo Dana Pendistribusian:** menambah `total_masuk` dan otomatis dipotong Hak Amil (`persen_amil_bp`) di View SQL `v_saldo_sumber_dana` & `v_saldo_kelompok_dana`.
   - **Realisasi RKAT:** otomatis dihitung pada View SQL `v_realisasi_rkat` (nominal & jumlah muzakki) jika `pos_anggaran_pemetaan` sudah terpetakan.
   - **Jurnal Otomatis PSAK 109 `[NONAKTIF FLAG K23]`:** memanggil `GeneratorJurnalService::buatUntukPenerimaan()` (saat flag `akuntansi_psak109 = false`, langsung return `null`).
2. **Pembatalan Penerimaan pada BA Final (Q-06):**
   - Di `SetujuiPembatalanPenerimaan`, penyetuju dicek ganda: tidak boleh sama dengan pengaju pembatalan **dan** tidak boleh sama dengan petugas input awal (`penerimaan->petugas_id`).
   - Jika transaksi sudah terikat pada BA `final`, BA lama diubah ke `digantikan` dan diterbitkan **BA Revisi** baru bernomor baru. Jika BA lama sudah tercatat di Rekap Rekening (`rekening_transaksi`), sistem memberi tanda `perlu_penyesuaian_ba = true` dan mengirim notifikasi ke Keuangan/Kabag PKP.
3. **Pembatalan Berita Acara Final (`BatalkanBeritaAcaraPenerimaan`):**
   - Hanya `kabag_pengumpulan` atau `admin` yang boleh membatalkan BA `final`.
   - **Diblokir keras** bila BA sudah dipakai oleh `RekeningTransaksi` berstatus `final` di modul PKP Rekap Transaksi Rekening — harus batalkan Rekening Masuk di PKP terlebih dahulu.
   - Bila hanya dipakai di Rekening Masuk berstatus `draft`, sistem otomatis menandai `perlu_penyesuaian_ba = true` pada draft tersebut.
4. **Cakupan Akun UPZ Eksternal (`peran:upz`):**
   - Model `Penerimaan` memakai trait `app/Models/Concerns/CakupanUpz.php` sehingga akun dengan peran `upz` (eksternal) otomatis hanya melihat data setoran milik `upz_id`-nya sendiri.
5. **Privasi NIK Muzakki:**
   - NIK tidak pernah disimpan polos; gunakan `IdentitasPribadiService` (`nik_encrypted`, `nik_hash` untuk cek duplikat, `nik_masked` untuk tampilan).
