export const LABEL_BAGIAN_RKAT: Record<string, string> = {
    L2: 'Rencana Penerimaan ZIS',
    'L2/LN': 'Penerimaan Luar Neraca',
    L3: 'Rencana Penyaluran Berdasarkan Asnaf',
    L4: 'Rencana Penyaluran Berdasarkan Program',
    L5: 'Rencana Penggalangan Muzakki dan Mustahik',
    L6: 'Rencana Penerimaan Dana Operasional',
    L7: 'Rencana Penggunaan Dana Operasional',
};

export const LABEL_TAB_RKAT: Record<string, string> = {
    L2: 'Penerimaan ZIS',
    L3: 'Penyaluran Asnaf',
    L4: 'Penyaluran Program',
    L5: 'Muzakki & Mustahik',
    L6: 'Penerimaan Operasional',
    L7: 'Penggunaan Operasional',
};

export interface BagianRkatItem {
    kode: string;
    nama: string;
    bidang: string;
}

export const DAFTAR_BAGIAN_RKAT: BagianRkatItem[] = [
    { kode: 'L2', nama: LABEL_BAGIAN_RKAT.L2, bidang: 'Pengumpulan & UPZ' },
    { kode: 'L2/LN', nama: LABEL_BAGIAN_RKAT['L2/LN'], bidang: 'Pengumpulan & Keuangan' },
    { kode: 'L3', nama: LABEL_BAGIAN_RKAT.L3, bidang: 'Pendistribusian & Pendayagunaan' },
    { kode: 'L4', nama: LABEL_BAGIAN_RKAT.L4, bidang: 'Pendistribusian & Pendayagunaan' },
    { kode: 'L5', nama: LABEL_BAGIAN_RKAT.L5, bidang: 'Pelayanan & Pendataan' },
    { kode: 'L6', nama: LABEL_BAGIAN_RKAT.L6, bidang: 'SDM, Administrasi & Umum dan Keuangan' },
    { kode: 'L7', nama: LABEL_BAGIAN_RKAT.L7, bidang: 'SDM, Administrasi & Umum' },
];

export function labelBagianRkat(kode: string | null | undefined): string {
    if (!kode) return '-';
    return LABEL_BAGIAN_RKAT[kode] ?? kode;
}

export function bersihkanKodePos(kode: string | null | undefined): string {
    if (!kode) return '-';
    const bersih = kode.replace(/^L\d+(?:\/LN)?\//, '');
    return bersih || kode;
}

const LABEL_STATUS_UMUM: Record<string, string> = {
    draft: 'Draf',
    berjalan: 'Berjalan',
    tutup: 'Tutup',
    diajukan: 'Diajukan',
    disahkan: 'Disahkan',
    digantikan: 'Digantikan',
    diarsipkan: 'Diarsipkan',
    menunggu: 'Menunggu',
    terverifikasi: 'Terverifikasi',
    final: 'Final',
    batal: 'Dibatalkan',
    aktif: 'Aktif',
    nonaktif: 'Nonaktif',
};

export function labelStatusUmum(status: string | null | undefined): string {
    if (!status) return '-';
    const kunci = status.toLowerCase().trim();
    return LABEL_STATUS_UMUM[kunci] ?? status;
}
