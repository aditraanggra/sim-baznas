import { type NavGroup } from '@/types';
import {
    Archive,
    BookOpen,
    Building2,
    CheckSquare,
    Coins,
    Database,
    FileCheck,
    FileSpreadsheet,
    FileText,
    FolderTree,
    Gauge,
    Inbox,
    KeyRound,
    LayoutGrid,
    Mail,
    Package,
    PlusCircle,
    Receipt,
    ScrollText,
    Send,
    ShieldCheck,
    TrendingDown,
    Upload,
    UserCheck,
    Users,
    Wallet,
} from 'lucide-react';

export const PERAN_LIHAT_RKAT_DAN_SALDO = new Set([
    'admin',
    'ketua',
    'waka_1',
    'waka_2',
    'waka_3',
    'waka_4',
    'kabag_pengumpulan',
    'kabag_pendis_pendag',
    'kabag_pkp',
    'kabag_sau',
]);

export function bolehLihatRkatDanSaldo(peran: string[]): boolean {
    return peran.some((p) => PERAN_LIHAT_RKAT_DAN_SALDO.has(p));
}

export const BIDANG_META: Record<string, { kode: string; nama: string; warna: string; url: string }> = {
    pengumpulan: { kode: 'pengumpulan', nama: 'Pengumpulan', warna: '#259148', url: '/pengumpulan' },
    distribusi: { kode: 'distribusi', nama: 'Pendistribusian dan Pendayagunaan', warna: '#FDC727', url: '/distribusi' },
    umum: { kode: 'umum', nama: 'SDM, Administrasi dan Umum', warna: '#1D4ED8', url: '/umum' },
    pkp: { kode: 'pkp', nama: 'Perencanaan, Keuangan dan Pelaporan', warna: '#5B21B6', url: '/pkp' },
    pengaturan: { kode: 'pengaturan', nama: 'Administrasi Sistem', warna: '#259148', url: '/pengaturan/pengguna' },
};

export const navPerBidang: Record<string, NavGroup[]> = {
    pengumpulan: [
        {
            title: 'Ringkasan & Perencanaan',
            items: [
                { title: 'Dasbor Pengumpulan', url: '/pengumpulan', icon: LayoutGrid },
                { title: 'Perencanaan RKAT', url: '/pengumpulan/rkat', icon: BookOpen },
            ],
        },
        {
            title: 'Layanan & Penerimaan',
            items: [
                { title: 'Input Penerimaan', url: '/pengumpulan/penerimaan/buat', icon: PlusCircle },
                { title: 'Daftar Penerimaan', url: '/pengumpulan/penerimaan', icon: Receipt },
                { title: 'Data Muzakki', url: '/pengumpulan/muzakki', icon: Users },
            ],
        },
        {
            title: 'Pelaporan',
            items: [
                { title: 'Berita Acara Harian', url: '/pengumpulan/berita-acara', icon: FileCheck },
                { title: 'Laporan Penerimaan', url: '/pengumpulan/laporan', icon: FileSpreadsheet },
            ],
        },
    ],
    distribusi: [
        {
            title: 'Ringkasan & Perencanaan',
            items: [
                { title: 'Dasbor Pendistribusian', url: '/distribusi', icon: LayoutGrid },
                { title: 'Perencanaan RKAT', url: '/distribusi/rkat', icon: BookOpen },
                { title: 'Saldo Dana', url: '/distribusi/saldo-dana', icon: Wallet },
            ],
        },
        {
            title: 'Layanan & Penyaluran',
            items: [
                { title: 'Data Pemohon', url: '/distribusi/pemohon', icon: UserCheck },
                { title: 'Data Penerima Manfaat', url: '/distribusi/mustahik', icon: Users },
                { title: 'Permohonan Bantuan', url: '/distribusi/permohonan', icon: CheckSquare },
                { title: 'Disposisi Saya', url: '/distribusi/disposisi-saya', icon: Inbox },
            ],
        },
        {
            title: 'Pelaporan',
            items: [
                { title: 'Berita Acara Harian', url: '/distribusi/berita-acara', icon: FileCheck },
                { title: 'Laporan Pendistribusian', url: '/distribusi/laporan', icon: FileSpreadsheet },
            ],
        },
    ],
    umum: [
        {
            title: 'Ringkasan & Perencanaan',
            items: [
                { title: 'Dasbor Bidang Umum', url: '/umum', icon: Building2 },
                { title: 'Perencanaan RKAT', url: '/umum/rkat', icon: BookOpen },
            ],
        },
        {
            title: 'Layanan UPZ',
            items: [{ title: 'Data UPZ & SK UPZ', url: '/umum/upz', icon: ShieldCheck }],
        },
        {
            title: 'Administrasi & Persuratan',
            items: [
                { title: 'Surat Masuk', url: '/umum/surat/masuk', icon: Mail },
                { title: 'Surat Keluar', url: '/umum/surat/keluar', icon: Send },
                { title: 'Arsip & Agenda Surat', url: '/umum/surat/arsip', icon: Archive },
                { title: 'Templat & Jenis Surat', url: '/umum/surat/template', icon: FileText },
            ],
        },
        {
            title: 'Aset & Inventaris',
            items: [
                { title: 'Daftar Aset', url: '/umum/aset', icon: Package },
                { title: 'Penyusutan & Periode', url: '/umum/aset/penyusutan', icon: TrendingDown },
            ],
        },
    ],
    pkp: [
        {
            title: 'Ringkasan & Perencanaan',
            items: [
                { title: 'Dasbor Perencanaan & Pelaporan', url: '/pkp', icon: LayoutGrid },
                { title: 'Tahun Anggaran & Kegiatan', url: '/pkp/kegiatan', icon: FolderTree },
                { title: 'RKAT', url: '/pkp/rencana', icon: BookOpen },
            ],
        },
        {
            title: 'Evaluasi & Pelaporan',
            items: [
                { title: 'RKAT vs Realisasi', url: '/pkp/realisasi', icon: FileSpreadsheet },
                { title: 'Laporan Kinerja', url: '/pkp/kinerja', icon: Gauge },
                { title: 'Arsip Dokumen', url: '/pkp/arsip', icon: Archive },
                { title: 'Laporan Setoran UPZ', url: '/pkp/laporan-setoran-upz', icon: Coins },
            ],
        },
        {
            title: 'Keuangan',
            items: [{ title: 'Keuangan', url: '/pkp/keuangan', icon: Wallet }],
        },
    ],
};

export const navGroups: NavGroup[] = navPerBidang.pkp;

export const navPengaturanGroups: NavGroup[] = [
    {
        title: 'Pengguna & Akses',
        items: [
            { title: 'Pengguna', url: '/pengaturan/pengguna', icon: Users },
            { title: 'Tautan Akses', url: '/pengaturan/tautan-akses', icon: KeyRound },
        ],
    },
    {
        title: 'Data & Konfigurasi',
        items: [
            { title: 'Data Referensi', url: '/pengaturan/master-data', icon: Database },
            { title: 'Pos Anggaran', url: '/pengaturan/pos-anggaran', icon: FolderTree },
            { title: 'Impor Data', url: '/pengaturan/impor', icon: Upload },
        ],
    },
    {
        title: 'Pengawasan',
        items: [{ title: 'Riwayat Aktivitas', url: '/pengaturan/audit', icon: ScrollText }],
    },
];

export const navPengaturan: NavGroup = {
    title: 'Administrasi Sistem',
    items: [
        { title: 'Pengguna', url: '/pengaturan/pengguna', icon: Users },
        { title: 'Data Referensi', url: '/pengaturan/master-data', icon: Database },
        { title: 'Pos Anggaran', url: '/pengaturan/pos-anggaran', icon: FolderTree },
        { title: 'Impor Data', url: '/pengaturan/impor', icon: Upload },
        { title: 'Tautan Akses', url: '/pengaturan/tautan-akses', icon: KeyRound },
        { title: 'Riwayat Aktivitas', url: '/pengaturan/audit', icon: ScrollText },
    ],
};

export function deteksiBidangAktif(url: string): { kode: string; nama: string; warna: string; url: string } {
    if (url.startsWith('/pengumpulan')) return BIDANG_META.pengumpulan;
    if (url.startsWith('/distribusi')) return BIDANG_META.distribusi;
    if (url.startsWith('/umum')) return BIDANG_META.umum;
    if (url.startsWith('/pengaturan')) return BIDANG_META.pengaturan;
    return BIDANG_META.pkp;
}
