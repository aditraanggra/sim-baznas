export interface RingkasanBankRow {
    rekening_bank_id: number;
    bank: string;
    no_rekening: string;
    atas_nama: string;
    jenis_dana: string | null;
    aktif: boolean;
    sudah_atur_saldo_awal: boolean;
    tanggal_mulai: string | null;
    saldo_awal_cutoff: number;
    catatan_saldo_awal: string | null;
    belum_mulai: boolean;
    saldo_awal: number;
    total_masuk: number;
    total_keluar: number;
    saldo_akhir: number;
    jumlah_draft: number;
}

export interface RekeningOpsi {
    id: number;
    bank: string;
    no_rekening: string;
    atas_nama: string;
    jenis_dana: string | null;
    tanggal_mulai: string | null;
    saldo_awal: number;
}

export interface BaTersediaItem {
    id: number;
    nomor: string;
    tanggal: string;
    tanggal_tampil: string;
    status: string;
    revisi_ke: number;
    jumlah_transaksi: number;
    total_rupiah: number;
    total_tunai: number;
    total_transfer: number;
    rincian_jenis_dana: { jenis_dana: string; nominal: number }[];
    sudah_final: number;
    masih_draft: number;
    sisa_belum_disetor: number;
}

export interface AlokasiBaItem {
    berita_acara_penerimaan_id: number;
    nomor: string;
    tanggal_tampil: string;
    status_ba: string;
    total_rupiah_ba: number;
    nominal_alokasi: number;
    catatan: string | null;
}

export interface RekeningTransaksiRow {
    id: number;
    uuid: string;
    nomor: string | null;
    tanggal: string;
    tanggal_tampil: string;
    rekening_bank_id: number;
    rekening_label: string;
    arah: 'masuk' | 'keluar';
    sumber_masuk: 'berita_acara' | 'non_ba' | 'pindah_buku' | null;
    kategori: string;
    kategori_label: string;
    nominal: number;
    no_referensi: string | null;
    keterangan: string;
    pasangan_transaksi_id: number | null;
    pasangan_bank_id: number | null;
    pasangan_bank_label: string | null;
    perlu_penyesuaian_ba: boolean;
    catatan_penyesuaian_ba: string | null;
    status: 'draft' | 'final' | 'batal';
    alasan_batal: string | null;
    berkas_bukti: { id: number; nama_asli: string } | null;
    alokasi_ba: AlokasiBaItem[];
    pembuat: string | null;
    difinalkan_oleh: string | null;
    difinalkan_at: string | null;
    dibatalkan_oleh: string | null;
    dibatalkan_at: string | null;
}

export interface KategoriOpsi {
    kode: string;
    nama: string;
}

export function formatIsoLokal(date: Date): string {
    const tahun = date.getFullYear();
    const bulan = String(date.getMonth() + 1).padStart(2, '0');
    const hari = String(date.getDate()).padStart(2, '0');
    return `${tahun}-${bulan}-${hari}`;
}
