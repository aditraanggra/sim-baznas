export const HARI_INDO = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];

export const BULAN_INDO = [
    '',
    'Januari',
    'Februari',
    'Maret',
    'April',
    'Mei',
    'Juni',
    'Juli',
    'Agustus',
    'September',
    'Oktober',
    'November',
    'Desember',
];

export const BULAN_SINGKAT = ['', 'Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];

export function hariIniLokal(): string {
    const d = new Date();
    const y = d.getFullYear();
    const m = String(d.getMonth() + 1).padStart(2, '0');
    const day = String(d.getDate()).padStart(2, '0');
    return `${y}-${m}-${day}`;
}

export function formatRpBulat(n: number | null | undefined): string {
    const v = Math.round(Number(n) || 0);
    const prefix = v < 0 ? '-Rp ' : 'Rp ';
    return prefix + new Intl.NumberFormat('id-ID').format(Math.abs(v));
}

export function formatDesimal2(n: number | null | undefined): string {
    const v = Number(n) || 0;
    return new Intl.NumberFormat('id-ID', { minimumFractionDigits: 2, maximumFractionDigits: 2 }).format(v);
}

export function formatInputRibuan(raw: string): string {
    const digits = raw.replace(/[^0-9]/g, '');
    if (!digits) return '';
    return new Intl.NumberFormat('id-ID').format(parseInt(digits, 10));
}

export function parseInputRibuan(raw: string): number {
    const digits = String(raw || '').replace(/[^0-9]/g, '');
    return digits ? parseInt(digits, 10) : 0;
}

export function formatInputDesimal(raw: string): string {
    let s = raw.replace(/[^0-9.,]/g, '');
    if (s.includes('.') && !s.includes(',')) {
        const parts = s.split('.');
        if (parts.length === 2 && parts[1].length <= 2) {
            s = `${parts[0]},${parts[1]}`;
        }
    }
    const commaIdx = s.indexOf(',');
    const intPart = (commaIdx >= 0 ? s.slice(0, commaIdx) : s).replace(/\./g, '');
    const decPart = commaIdx >= 0 ? s.slice(commaIdx + 1).replace(/[^0-9]/g, '').slice(0, 2) : null;
    const formattedInt = intPart ? new Intl.NumberFormat('id-ID').format(parseInt(intPart, 10)) : '';
    return decPart !== null ? `${formattedInt || '0'},${decPart}` : formattedInt;
}

export function parseInputDesimal(raw: string | number): number {
    if (typeof raw === 'number') return Number.isFinite(raw) ? raw : 0;
    const s = String(raw || '').trim();
    if (!s) return 0;
    const normalized = s.includes(',') ? s.replace(/\./g, '').replace(',', '.') : s.replace(/\./g, '');
    const n = parseFloat(normalized);
    return Number.isFinite(n) ? n : 0;
}

export function tanggalSingkatIndo(ymd: string): string {
    if (!ymd) return '-';
    const parts = ymd.slice(0, 10).split('-');
    if (parts.length !== 3) return ymd;
    const m = parseInt(parts[1], 10);
    return `${parts[2]} ${BULAN_SINGKAT[m] || parts[1]} ${parts[0]}`;
}

export function tanggalPanjangDariYmd(ymd: string): string {
    if (!/^\d{4}-\d{2}-\d{2}$/.test(ymd)) return '';
    const [y, m, d] = ymd.split('-').map(Number);
    const dt = new Date(y, m - 1, d);
    return `${HARI_INDO[dt.getDay()]}, ${dt.getDate()} ${BULAN_INDO[dt.getMonth() + 1]} ${dt.getFullYear()}`;
}

export function bulanTahunDariYmd(ymd: string, mundurSatuBulan = false): string {
    if (!/^\d{4}-\d{2}-\d{2}$/.test(ymd)) return '';
    const [y, m] = ymd.split('-').map(Number);
    const dt = mundurSatuBulan ? new Date(y, m - 2, 1) : new Date(y, m - 1, 1);
    return `${BULAN_INDO[dt.getMonth() + 1]} ${dt.getFullYear()}`;
}

export function formatBankLabel(raw: string): string {
    const idx = raw.indexOf(' - ');
    if (idx === -1) return raw;
    return `${raw.slice(0, idx)} (Rek. ${raw.slice(idx + 3)})`;
}

export function splitBank(raw: string): { nama: string; norek: string } {
    const idx = raw.indexOf(' - ');
    if (idx === -1) return { nama: raw, norek: '' };
    return { nama: raw.slice(0, idx), norek: raw.slice(idx + 3) };
}

export function badgeJenisDanaClass(jenis: string): string {
    const j = jenis.trim().toLowerCase();
    if (j.includes('zakat')) return 'bg-success-soft text-success border-success/20';
    if (j.includes('terikat')) return 'bg-purple-100 text-purple-800 border-purple-200 dark:bg-purple-950/60 dark:text-purple-200 dark:border-purple-800';
    if (j.includes('infaq') || j.includes('infak')) return 'bg-info-soft text-info border-info/20';
    if (j.includes('sedekah') || j.includes('amil')) return 'bg-warning-soft text-warning border-warning/20';
    if (j.includes('fidyah')) return 'bg-purple-100 text-purple-800 border-purple-200 dark:bg-purple-950/60 dark:text-purple-200 dark:border-purple-800';
    if (j.includes('pindah buku')) return 'bg-info-soft text-info border-info/20';
    return 'bg-surface-subtle text-muted-foreground border-border';
}
