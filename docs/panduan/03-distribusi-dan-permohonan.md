# 03 — Bidang Pendistribusian dan Pendayagunaan

**Awalan URL:** `/distribusi/*`
**Berkas Rute:** `routes/distribusi.php`

> **Catatan Penting Penyaluran:** Form input penyaluran manual sudah **ditiadakan**. Rute `GET /distribusi/penyaluran` otomatis me-redirect ke `/distribusi/permohonan?status=dicairkan`. Seluruh record tabel `penyaluran` & `penyaluran_item` dibuat otomatis ketika permohonan bantuan diselesaikan pada **Tahap 7** di `ProsesLangkahPermohonan`. (Berkas `Distribusi/PenyaluranController.php` dan `SimpanPenyaluran`/`SetujuiPenyaluran`/`CairkanPenyaluran`/`BatalkanPenyaluran` masih ada sebagai kode legacy/programatik.)

---

## 1. Peta Fitur → Berkas

| Fitur & URL | Controller | Action / Service | Model / SQL View | Halaman React (`resources/js/pages/`) | PDF / Excel |
|---|---|---|---|---|---|
| **Dasbor Pendistribusian**<br/>`/distribusi` | `Distribusi/DasborPendistribusianController@index` | `Services/LaporanPendistribusianService`<br/>`Services/SaldoDanaService` | `Permohonan`, `Penyaluran`, `Mustahik`, `v_saldo_sumber_dana` | `distribusi/dasbor.tsx` | — |
| **Perencanaan RKAT Bidang**<br/>`/distribusi/rkat/*` | `RkatBidangController` (`bidang = distribusi`) | Lihat [`04-pkp-rkat-dan-kinerja.md`](./04-pkp-rkat-dan-kinerja.md) | `RkatTahapBidang`, `RkatKegiatanRencana`, `RkatPelengkapBidang` | `rkat/bidang/index.tsx` | — |
| **Saldo Dana & Pengaturan Hak Amil**<br/>`/distribusi/saldo-dana`, `/pengaturan`, `/penyesuaian` | `Distribusi/SaldoDanaController` | `Actions/Distribusi/AturPengaturanSaldoDana`<br/>`Actions/Distribusi/CatatPenyesuaianSaldoDana`<br/>`Services/SaldoDanaService` | `SaldoDanaPengaturan`, `SaldoDanaPenyesuaian`<br/>Views: **`v_saldo_sumber_dana`**, **`v_saldo_kelompok_dana`** | `distribusi/saldo-dana.tsx` | — |
| **Data Pemohon**<br/>`/distribusi/pemohon/*` | `Distribusi/PemohonController` | `Actions/Distribusi/SimpanPemohon`<br/>`Services/IdentitasPribadiService` | `Pemohon`, `Kecamatan`, `Desa` | `distribusi/pemohon/index.tsx` | — |
| **Data Mustahik / Penerima Manfaat**<br/>`/distribusi/mustahik`, `/{mustahik}`, `/verifikasi`, `/dokumen`, `/cek-duplikat` | `Distribusi/MustahikController` | `Actions/Distribusi/SimpanMustahik`, `VerifikasiMustahik`, `UnggahDokumenMustahik`<br/>`Services/IdentitasPribadiService`, `BerkasPrivatService` | `Mustahik`, `MustahikAsnaf`, `MustahikDokumen`, `Asnaf`, `BerkasPrivat` | `distribusi/mustahik/index.tsx`<br/>`distribusi/mustahik/show.tsx` | — |
| **Impor Mustahik Excel**<br/>`/distribusi/mustahik/impor/*` | `Distribusi/MustahikController` (`imporIndex`, `unduhTemplate`, `pratinjauImpor`, `terapkanImpor`) | `Services/Impor/ImporEntitasService` | `ImportJob`, `ImportRow`, `Mustahik` | `distribusi/mustahik/impor.tsx` | `Exports/TemplateImporMustahikExport` |
| **Permohonan Bantuan (Daftar, Buat, Edit, Detail)**<br/>`/distribusi/permohonan`, `/buat`, `/{permohonan}`, `/edit`, `/perbarui`, `/template-penerima`, `/pratinjau-excel`, `/riwayat-penerima`, `/cek-no-agenda` | `Distribusi/PermohonanController` | `Actions/Distribusi/BuatPermohonan`, `PerbaruiPermohonan`, `UbahDetailPermohonan`<br/>`Services/Distribusi/PenerimaManfaatService`, `PenomoranService`, `SaldoDanaService` | `Permohonan`, `PermohonanPenerimaManfaat`, `PermohonanDokumen`, `PermohonanStatusLog`, `Disposisi` | `distribusi/permohonan/index.tsx`<br/>`distribusi/permohonan/create.tsx`<br/>`distribusi/permohonan/edit.tsx`<br/>`distribusi/permohonan/show.tsx` | `Exports/TemplatePenerimaManfaatExport` |
| **Proses 7 Langkah, Rollback & Tolak**<br/>`/distribusi/permohonan/{permohonan}/proses-langkah`, `/rollback`, `/tolak` | `Distribusi/PermohonanController` (`prosesLangkah`, `rollback`, `tolak`) | `Actions/Distribusi/ProsesLangkahPermohonan`<br/>`Actions/Distribusi/RollbackPermohonan`<br/>`Actions/Distribusi/TolakPermohonan`<br/>`Services/Distribusi/TransisiDanaKeuanganService` | `Permohonan`, `Disposisi`, `PermohonanStatusLog`, `Penyaluran`, `PenyaluranItem` | `distribusi/permohonan/show.tsx` | `views/pdf/lembar-disposisi.blade.php`<br/>`views/pdf/tanda-terima-permohonan.blade.php` |
| **Adendum Tambahan Dana di Tahap 7 (K24)**<br/>`/distribusi/permohonan/{permohonan}/tambahan-dana/*` | `Distribusi/PermohonanController` (`ajukanTambahanDana`, `prosesTambahanDanaKetua`, `batalkanTambahanDana`) | `Actions/Distribusi/AjukanTambahanDana`<br/>`Actions/Distribusi/ProsesTambahanDanaKetua`<br/>`Actions/Distribusi/BatalkanTambahanDana` | `PermohonanTambahanDana`, `PengeluaranKas` | `distribusi/permohonan/show.tsx` | — |
| **Disposisi Saya (Antrean Tugas)**<br/>`/distribusi/disposisi-saya` | `Distribusi/DasborPendistribusianController@disposisiSaya` | `Services/Distribusi/AntreanDisposisiService` | `Permohonan`, `Disposisi`, `PermohonanTambahanDana`, `PengembalianSisaDana` | `distribusi/disposisi-saya.tsx` | — |
| **Berita Acara Penyaluran Harian**<br/>`/distribusi/berita-acara/*` | `Distribusi/BeritaAcaraPenyaluranController` | `Actions/Distribusi/BuatBeritaAcaraPenyaluran`, `UbahBeritaAcaraPenyaluran`, `FinalkanBeritaAcaraPenyaluran`, `BatalkanBeritaAcaraPenyaluran` | `BeritaAcaraPenyaluran`, `Penyaluran` | `distribusi/berita-acara/index.tsx` | `views/pdf/berita-acara-penyaluran.blade.php` |
| **Laporan Pendistribusian**<br/>`/distribusi/laporan`, `/pdf`, `/excel` | `Distribusi/LaporanPendistribusianController` | `Services/LaporanPendistribusianService`<br/>`Services/PeriodeService` | `Penyaluran`, `PenyaluranItem`, `Asnaf`, `Program`, `SumberDana` | `distribusi/laporan.tsx` | `views/pdf/laporan-pendistribusian.blade.php`<br/>`Exports/LaporanPendistribusianExport` |
| **Arsip Dokumen (Read-only Bidang)**<br/>`/distribusi/arsip/*` | `Pkp/ArsipDokumenController` (`bidang = distribusi`) | Lihat [`05-pkp-keuangan-dan-arsip.md`](./05-pkp-keuangan-dan-arsip.md) | `DokumenArsip`, `KategoriDokumen` | `pkp/arsip/index.tsx` | — |

---

## 2. Diagram Alur Permohonan 7 Langkah + Integrasi Keuangan (K8, K22, K24)

```mermaid
flowchart TD
    T1["Tahap 1: Input / revisi_pelayanan<br/>(Pelayanan Mustahik)"] --> T2["Tahap 2: diajukan<br/>(Telaah Kabag Pendis/Pendag)"]
    T2 --> T3["Tahap 3: asesmen<br/>(Asesmen Lapangan Staf Pendis/Pendag)"]
    T3 --> T4["Tahap 4: disposisi_waka<br/>(Ajuan Besaran Wakil Ketua II / Waka Tujuan)"]
    T4 --> T5["Tahap 5: acc_ketua<br/>(ACC Besaran oleh Ketua)"]
    T5 -- "Otomatis notif Keuangan<br/>& masuk antrean Kas" --> T6["Tahap 6: proses_staf<br/>(Staf & Keuangan siapkan dana)"]
    T6 -- "OTOMATIS saat Keuangan<br/>FinalkanPengeluaranPenyaluran<br/>(K22, bukan tombol manual)" --> T7["Tahap 7: dana_tersedia<br/>(Realisasi Bantuan ke Mustahik)"]
    T7 -- "Realisasi = total dana" --> END1["dicairkan<br/>(buat Penyaluran + PenyaluranItem)"]
    T7 -- "Realisasi < total dana (K24)" --> END2["dicairkan + sisa_dana_status = menunggu_pengembalian<br/>(masuk tab Pengembalian Sisa di Keuangan)"]
    T7 -. "Butuh dana lebih? (K24)<br/>AjukanTambahanDana" .-> AD["Adendum: menunggu_ketua → menunggu_keuangan → dicairkan<br/>(plafon Tahap 7 bertambah)"]
    AD -.-> T7
    T2 & T3 & T4 & T5 & T6 -- "TolakPermohonan (wajib alasan)" --> TLK["ditolak"]
```

**Pemetaan Status Internal → Status Publik (`/publik/lacak-permohonan`, di `Permohonan::statusPublikUntuk`):**
- `revisi_pelayanan`, `diajukan` → `diajukan`
- `asesmen` → `verifikasi`
- `disposisi_waka` → `disposisi`
- `acc_ketua` → `acc_pimpinan`
- `proses_staf`, `dana_tersedia` → `disetujui`
- `dicairkan`, `diterima_mustahik` → `dicairkan`
- `ditolak` → `ditolak`

---

## 3. Titik Rawan & Efek Samping Lintas Modul

1. **Transisi Tahap 6 → Tahap 7 HANYA lewat Keuangan (K22):**
   - `ProsesLangkahPermohonan` **menolak** aksi manual `dana_tersedia` pada status `proses_staf`.
   - Satu-satunya pintu masuk ke `dana_tersedia` adalah `App\Actions\Keuangan\FinalkanPengeluaranPenyaluran` yang memanggil `TransisiDanaKeuanganService::tandaiDanaTersediaDariPengeluaran()`.
   - Sebaliknya, jika Bagian Keuangan membatalkan Pengeluaran Kas awal saat permohonan masih di `dana_tersedia`, `TransisiDanaKeuanganService::kembalikanKeProsesStafDariPembatalan()` otomatis mengembalikan permohonan ke Tahap 6 (`proses_staf`).
2. **Blokir Rollback & Tolak (`Permohonan::bolehRollbackOleh`):**
   - Rollback dan penolakan **diblokir** jika permohonan masih punya `PengeluaranKas` aktif (`status != 'batal'`) atau `PermohonanTambahanDana` aktif. Harus batalkan dulu Pengeluaran Kas / Adendum di sisi terkait.
   - Permohonan yang sudah masuk **Berita Acara Penyaluran berstatus `final`** (`terkunciBeritaAcaraFinal()`) tidak bisa diubah.
3. **Adendum Tambahan Dana & Sisa Dana Kurang (K24):**
   - Selama ada `PermohonanTambahanDana` aktif (`menunggu_ketua` atau `menunggu_keuangan`), realisasi Tahap 7 dikunci agar plafon tidak timpang. Maksimal 1 adendum aktif dalam satu waktu.
   - Jika `nominal_realisasi < totalDanaDiserahkanKeuangan()`, wajib alasan ≥ 5 karakter; permohonan tetap menjadi `dicairkan`, namun kolom `sisa_dana_nominal` & `sisa_dana_status = 'menunggu_pengembalian'` terisi dan otomatis muncul di tab **Pengembalian Sisa Dana** pada `/pkp/keuangan/pengeluaran` serta di `Disposisi Saya`.
4. **Anti-Dobel di BKU Kas Keluar (K22):**
   - Karena kas sudah keluar di Tahap 6 (`pengeluaran_kas` jenis `penyaluran_bantuan`), View SQL `v_bku_kas_keluar` **mengecualikan** baris `penyaluran_item` yang permohonannya sudah punya `pengeluaran_kas` final. Namun **Saldo Dana (`v_saldo_sumber_dana`)** dan **Realisasi RKAT (`v_realisasi_rkat`)** tetap membaca nominal riil dari `penyaluran_item` saat `penyaluran.status = 'dicairkan'`.
5. **Aturan Sumber Dana & Asnaf (K10, K11):**
   - `asnaf_id` wajib **hanya** untuk jenis dana Zakat (`jenis_dana.wajib_asnaf = true`); untuk Infak/DSKL/CSR asnaf kosong.
   - View `v_saldo_sumber_dana` (di `database/migrations/2026_12_02_110000_update_saldo_view_dan_status_asesmen.php`) mengecualikan kode `KRB`, `KA`, `KFT` dan memotong Hak Amil sesuai `saldo_dana_pengaturan.persen_amil_bp` (default `1250` bp = 12,5% Zakat, `2000` bp = 20% non-Zakat).
6. **Badging Sidebar `Disposisi Saya`:**
   - Angka merah/kuning di menu sidebar `Disposisi Saya` dihitung oleh `App\Services\Distribusi\AntreanDisposisiService::hitungUntuk()` yang dipanggil di `HandleInertiaRequests.php`. Bila angka badge tidak sama dengan isi tabel `/distribusi/disposisi-saya`, cek sinkronisasi antara `AntreanDisposisiService` dan `DasborPendistribusianController@disposisiSaya`.
