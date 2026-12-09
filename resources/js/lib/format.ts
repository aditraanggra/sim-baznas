export const formatAngka = (nilai: number | null | undefined): string =>
    nilai === null || nilai === undefined ? '-' : new Intl.NumberFormat('id-ID').format(nilai);

export const formatRupiah = (nilai: number | null | undefined): string => {
    if (nilai === null || nilai === undefined) return '-';
    if (nilai < 0) return `-Rp ${formatAngka(Math.abs(nilai))}`;
    return `Rp ${formatAngka(nilai)}`;
};

export const formatOrang = (nilai: number | null | undefined): string =>
    nilai === null || nilai === undefined ? '-' : `${formatAngka(nilai)} orang`;

export const formatPersen = (pembilang: number | null | undefined, penyebut: number | null | undefined): string => {
    if (!penyebut || pembilang === null || pembilang === undefined) return '-';
    return `${new Intl.NumberFormat('id-ID', { minimumFractionDigits: 1, maximumFractionDigits: 1 }).format((pembilang / penyebut) * 100)}%`;
};
