# 04 — Bidang PKP: Perencanaan (RKAT), Realisasi, Plotting & Kinerja

**Awalan URL:** `/pkp`, `/pkp/rencana/*`, `/{pengumpulan|distribusi|umum}/rkat/*`, `/pkp/kegiatan`, `/pkp/realisasi`, `/pkp/plotting`, `/pkp/kinerja`
**Berkas Rute:** `routes/rencana.php` (RKAT inti PKP), `routes/perencanaan.php` (Dasbor, Kegiatan, Realisasi, Plotting, Kinerja), serta grup `rkat` di `routes/pengumpulan.php`, `routes/distribusi.php`, dan `routes/umum.php` (RKAT Kolaboratif per bidang).

> **Catatan K18 (RENSTRA & RENJA):** Modul CRUD RENSTRA (`PRC-T05`) dan RENJA (`PRC-T06`) sengaja **ditahan/ditunda**. Dokumen RENSTRA dan RENJA yang sudah disahkan diunggah melalui **Arsip Dokumen PKP** (`/pkp/arsip/renstra`) — lihat [`05-pkp-keuangan-dan-arsip.md`](./05-pkp-keuangan-dan-arsip.md).

---

## 1. Peta Fitur → Berkas

| Fitur & URL | Controller | Action / Service | Model / SQL View | Halaman React (`resources/js/pages/`) | PDF / Excel |
|---|---|---|---|---|---|
| **Dasbor PKP & Ringkasan Kinerja ZIS**<br/>`/pkp`, `/pkp/kinerja-pdf` | `Pkp/DasborPkpController` | `Services/Pkp/LaporanKinerjaZisService` | `RkatVersion`, `Penerimaan`, `Penyaluran`, `v_realisasi_rkat` | `pkp/dasbor.tsx` (+ `components/pkp/konten-kinerja-zis.tsx`) | `views/pdf/ringkasan-kinerja-zis.blade.php` |
| **Daftar & Detail RKAT (Manual & Kolaboratif)**<br/>`/pkp/rencana`, `/versi/{versi}`, `/buat`, `/target`, `/aturan-amil`, `/nilai`, `/catatan`, `/ajukan`, `/kembalikan`, `/sahkan`, `/arsip`, `/dokumen`, `/tahap/{bidang}/verifikasi`, `/kembalikan` | `Pkp/RencanaController` | `Actions/Rkat/BuatVersiRkat`, `TetapkanTargetRkat`, `SimpanAturanAmilRkat`, `SimpanNilaiRkat`, `SimpanCatatanRkat`, `AjukanRkat`, `KembalikanRkat`, `SahkanRkat`, `ArsipkanRkat`, `UnggahDokumenRkat`, `VerifikasiTahapBidangRkat`, `KembalikanTahapBidangRkat`<br/>`Services/Rkat/HitungRkat`, `ValidasiRkat`, `BarisLampiran`, `AlokasiRkatService`, `SinkronisasiNilaiRkatService`, `Services/PohonPos` | `RkatVersion`, `RkatValue`, `RkatNote`, `RkatDocument`, `RkatAturanAmil`, `RkatTahapBidang`, `RkatJenisKegiatan`, `RkatKegiatanRencana`, `RkatPelengkapBidang`, `PosAnggaran` | `pkp/rencana/index.tsx`<br/>`pkp/rencana/show.tsx`<br/>(+ `components/rkat/*`) | `views/pdf/rkat.blade.php`<br/>`Exports/RkatExport` (`RkatLampiranSheet`, `RkatKegiatanGabunganSheet`) |
| **RKAT Kolaboratif per Bidang (K17)**<br/>`/pengumpulan/rkat/*`, `/distribusi/rkat/*`, `/umum/rkat/*` | `RkatBidangController` | `Actions/Rkat/SimpanJenisKegiatanRkat`, `SimpanKegiatanRkat`, `SimpanPelengkapBidangRkat`, `AjukanTahapBidangRkat`, `RkatBidangAction`<br/>`Services/Rkat/AlokasiRkatService`, `SinkronisasiNilaiRkatService` | `RkatTahapBidang`, `RkatJenisKegiatan`, `RkatKegiatanRencana`, `RkatPelengkapBidang` | `rkat/bidang/index.tsx`<br/>(+ `components/rkat/BannerStatusTahap.tsx`, `DialogJenisKegiatan.tsx`, `KartuPaguBidang.tsx`, `TabelKegiatanBidang.tsx`) | — |
| **Bandingkan 2 Versi RKAT**<br/>`/pkp/rencana/bandingkan` | `Pkp/BandingkanController` | `Services/Rkat/BandingkanRkat`, `HitungRkat` | `RkatVersion`, `RkatValue`, `PosAnggaran` | `pkp/rencana/bandingkan.tsx` | — |
| **Impor Excel RKAT & Pemetaan Alias**<br/>`/pkp/rencana/impor/*` | `Pkp/ImporRencanaController` | `Actions/Rkat/PratinjauImporRkat`, `TerapkanImporRkat`, `PetakanAliasRkat`<br/>`Services/Rkat/ParserRkatExcel`, `PemetaanPos` | `ImportJob`, `ImportRow`, `PosAlias`, `RkatVersion`, `RkatValue` | `pkp/rencana/impor.tsx`<br/>`pkp/rencana/impor-pratinjau.tsx` | — |
| **Ekspor RKAT (PDF & Excel)**<br/>`/pkp/rencana/versi/{versi}/ekspor/{excel\|pdf}` | `Pkp/EksporRencanaController` | `Services/Rkat/HitungRkat`, `BarisLampiran`, `ValidasiRkat` | `RkatVersion`, `RkatValue` | — | `views/pdf/rkat.blade.php`<br/>`Exports/RkatExport` |
| **Tahun Anggaran & Pemetaan Pos (PRC-06)**<br/>`/pkp/kegiatan`, `/pkp/tahun-anggaran/*` | `Pkp/PemetaanKegiatanController`<br/>`Pkp/TahunAnggaranController` | `Actions/Perencanaan/SimpanPemetaanPos`, `SimpanTahunAnggaran`, `UbahStatusTahunAnggaran` | `TahunAnggaran`, `PosAnggaran`, `PosAnggaranPemetaan`, `Bidang`, `SumberDana`, `Program`, `Asnaf` | `pkp/kegiatan/index.tsx` | — |
| **RKAT vs Realisasi (PRC-02)**<br/>`/pkp/realisasi`, `/manual`, `/kunci`, `/pdf`, `/excel` | `Pkp/RealisasiController` | `Actions/Perencanaan/SimpanRealisasiManual`, `KunciRealisasiManual`<br/>`Services/Perencanaan/RealisasiRkatService` | `RealisasiManual`, `RkatVersion`<br/>View SQL: **`v_realisasi_rkat`** | `pkp/realisasi/index.tsx` | `views/pdf/realisasi-rkat.blade.php`<br/>`Exports/RealisasiRkatExport` |
| **Plotting Pengendalian Bulanan**<br/>`/pkp/plotting`, `/kunci`, `/pdf`, `/excel` | `Pkp/PlottingPengendalianController` | `Actions/Perencanaan/SimpanPlottingPengendalian`, `KunciPeriodePlotting`<br/>`Services/Perencanaan/PlottingPengendalianService` | `PlottingPengendalian`, `PlottingPengendalianPeriode`, `PosAnggaran` | `pkp/plotting/index.tsx` | `views/pdf/plotting-pengendalian.blade.php`<br/>`Exports/PlottingPengendalianExport` |
| **Laporan Kinerja Tahunan & 5 Tahunan (K18)**<br/>`/pkp/kinerja`, `/{laporanKinerja}`, `/sahkan`, `/revisi`, `/arsipkan`, `/pdf` | `Pkp/LaporanKinerjaController` | `Actions/Perencanaan/SimpanLaporanKinerja`, `SahkanLaporanKinerja`, `BuatRevisiLaporanKinerja`, `ArsipkanLaporanKinerja`<br/>`Services/Perencanaan/LaporanKinerjaService` | `LaporanKinerja`, `DokumenArsip`, `BerkasPrivat`, `v_realisasi_rkat` | `pkp/kinerja/index.tsx`<br/>`pkp/kinerja/show.tsx` | `views/pdf/laporan-kinerja.blade.php` |

---

## 2. Diagram Alur Status

### A. Siklus Versi RKAT (`RkatVersion`)

```mermaid
stateDiagram-v2
    [*] --> draft: BuatVersiRkat (manual / kolaboratif / impor)
    draft --> diajukan: AjukanRkat (wajib lulus VAL-1..6 & tahap bidang terverifikasi jika kolaboratif)
    diajukan --> draft: KembalikanRkat (catatan revisi)
    diajukan --> disahkan: SahkanRkat (Maker-Checker; versi disahkan sebelumnya di tahun sama jadi digantikan)
    disahkan --> digantikan: Saat RKAT Perubahan baru disahkan
```

### B. Alur Penyusunan RKAT Kolaboratif 3 Bidang (K17)

```mermaid
flowchart LR
    PKP1["1. PKP tetapkan Target Pengumpulan L2<br/>& 22 baris Aturan Hak Amil"] --> B1["2. Pengumpulan susun kegiatan<br/>(rkat_tahap_bidang: draft → diajukan)"]
    B1 -- "VerifikasiTahapBidangRkat<br/>(Kabag PKP / Admin)" --> B2["3. Pendis/Pendag & SAU susun rincian<br/>berdasarkan pagu hasil AlokasiRkatService"]
    B2 -- "VerifikasiTahapBidangRkat" --> SYNC["4. SinkronisasiNilaiRkatService<br/>otomatis isi L2–L7 (read-only di PKP)"]
    SYNC --> SAH["5. AjukanRkat → SahkanRkat"]
    B1 -. "KembalikanTahapBidangRkat<br/>pada Pengumpulan" .-> RST["Status Pendis & SAU otomatis reset<br/>ke menunggu (data rincian TIDAK dihapus)"]
```

### C. Siklus Laporan Kinerja (`LaporanKinerja`)

```mermaid
stateDiagram-v2
    [*] --> draft: SimpanLaporanKinerja (tarik data live transaksi & v_realisasi_rkat)
    draft --> disahkan: SahkanLaporanKinerja (Maker-Checker → kunci snapshot_data + buat PDF + terbit otomatis ke dokumen_arsip)
    disahkan --> digantikan: BuatRevisiLaporanKinerja (buat versi baru draft)
    draft --> diarsipkan: ArsipkanLaporanKinerja
    disahkan --> diarsipkan: ArsipkanLaporanKinerja
```

---

## 3. Titik Rawan & Efek Samping Lintas Modul

1. **Enam Validasi Silang RKAT (`ValidasiRkat.php`):**
   - `VAL-1`: Total L2 (penerimaan) == Total L3 (penyaluran + hak amil).
   - `VAL-2`: Total L4 (program) == Penerimaan − Hak Amil.
   - `VAL-3`: Hak Amil di L6 (operasional) == Hak Amil di L3.
   - `VAL-4`: Total L6/1 == Hak Amil L6 + Hibah Operasional L6.
   - `VAL-5`: Target mustahik L5/2 == jumlah per bidang; target muzakki/munfiq/donatur L5/1 == rinciannya.
   - `VAL-6`: Rasio Hak Amil tiap jenis dana (`zakat`, `infak`, `csr`, `dskl`) tidak melebihi batas *basis poin* pada `rkat_notes`.
   - Jika pengajuan RKAT gagal karena salah satu `VAL-x`, cek `app/Services/Rkat/ValidasiRkat.php` dan `app/Services/Rkat/HitungRkat.php`.
2. **Mode RKAT `manual` vs `kolaboratif` (K17):**
   - Data historis 2022–2026 memakai `mode_penyusunan = 'manual'` (edit langsung di `pkp/rencana/show.tsx`).
   - Pada `mode_penyusunan = 'kolaboratif'`, nilai L2–L7 di halaman PKP bersifat **100% read-only** dan disinkronkan dari kegiatan 3 bidang oleh `SinkronisasiNilaiRkatService`. Mengembalikan tahap `pengumpulan` akan mereset status tahap `distribusi` dan `umum` ke `menunggu` tanpa menghapus kegiatan mereka.
3. **Sumber Data View SQL `v_realisasi_rkat`:**
   - Didefinisikan ulang terakhir di `database/migrations/2026_12_17_100000_create_bku_pengeluaran_dan_cash_opname_tables.php`.
   - Menggabungkan 5 sumber otomatis (`penerimaan` final nominal & orang, `penyaluran` dicairkan nominal & orang, serta `pengeluaran_kas` final yang memiliki `pos_anggaran_id` dan bukan `mutasi_kas_bank`) + `FULL OUTER JOIN` dengan `realisasi_manual`.
   - **Gejala klasik:** jika transaksi penerimaan/penyaluran sudah final tetapi tidak muncul di `/pkp/realisasi`, cek apakah pos anggarannya sudah dipetakan di `/pkp/kegiatan` (`pos_anggaran_pemetaan`)! Jika belanja operasional amil tidak masuk ke L7, cek apakah kolom `pos_anggaran_id` diisi saat input Pengeluaran Kas!
4. **Plotting Pengendalian (`/pkp/plotting`) Independen dari RKAT:**
   - `PlottingPengendalianService` memakai pohon `PosAnggaran` (L2–L7) yang sama, tetapi angkanya disimpan di tabel tersendiri (`plotting_pengendalian` & `plotting_pengendalian_periode`) dan **tidak** mengubah `rkat_values`.
5. **Pengesahan Laporan Kinerja Otomatis Menerbitkan Arsip (K18):**
   - `SahkanLaporanKinerja` mengunci `snapshot_data`, merender PDF `pdf.laporan-kinerja`, menyimpannya ke `BerkasPrivat`, dan otomatis membuat entri `DokumenArsip` berstatus `disahkan` (sehingga langsung muncul di `/pkp/arsip/laporan-kinerja` dan Portal Pimpinan).
