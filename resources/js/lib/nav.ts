import { type NavGroup, type NavItem } from '@/types';
import {
    Archive,
    ArrowLeftRight,
    Banknote,
    BookCheck,
    BookOpen,
    BookText,
    Briefcase,
    Building2,
    CalendarRange,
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
    Landmark,
    LayoutGrid,
    ListTree,
    Mail,
    Package,
    Palette,
    PlusCircle,
    Printer,
    Receipt,
    Scale,
    ScrollText,
    Send,
    ShieldCheck,
    TrendingDown,
    Upload,
    User,
    UserCheck,
    UserCog,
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

export const PERAN_LIHAT_KEUANGAN = new Set([
    'keuangan',
    'kabag_pkp',
    'perencanaan',
    'waka_3',
    'ketua',
    'admin',
    'waka_1',
    'waka_2',
    'waka_4',
    'kabag_pengumpulan',
    'kabag_pendis_pendag',
    'kabag_sau',
]);

export function bolehLihatRkatDanSaldo(peran: string[]): boolean {
    return peran.some((p) => PERAN_LIHAT_RKAT_DAN_SALDO.has(p));
}

export const PERAN_KELOLA_KEUANGAN = new Set(['keuangan', 'kabag_pkp', 'admin']);

export function bolehLihatKeuangan(peran: string[]): boolean {
    return peran.some((p) => PERAN_LIHAT_KEUANGAN.has(p));
}

export function bolehKelolaKeuangan(peran: string[]): boolean {
    return peran.some((p) => PERAN_KELOLA_KEUANGAN.has(p));
}

export const BIDANG_META: Record<string, { kode: string; nama: string; warna: string; url: string }> = {
    pengumpulan: { kode: 'pengumpulan', nama: 'Pengumpulan', warna: '#259148', url: '/pengumpulan' },
    distribusi: { kode: 'distribusi', nama: 'Pendistribusian dan Pendayagunaan', warna: '#FDC727', url: '/distribusi' },
    umum: { kode: 'umum', nama: 'SDM, Administrasi dan Umum', warna: '#1D4ED8', url: '/umum' },
    pkp: { kode: 'pkp', nama: 'Perencanaan, Keuangan dan Pelaporan', warna: '#5B21B6', url: '/pkp' },
    pengaturan: { kode: 'pengaturan', nama: 'Administrasi Sistem', warna: '#259148', url: '/pengaturan/pengguna' },
    akun: { kode: 'akun', nama: 'Pengaturan Akun', warna: '#2F5BEA', url: '/settings/password' },
};

export function buatMenuArsipDokumen(bidang: 'pengumpulan' | 'distribusi' | 'umum' | 'pkp'): NavItem {
    return {
        title: 'Arsip Dokumen',
        url: `/${bidang}/arsip`,
        icon: Archive,
        children: [
            { title: 'RENSTRA', url: `/${bidang}/arsip/renstra` },
            { title: 'RKAT', url: `/${bidang}/arsip/rkat` },
            { title: 'Laporan Kinerja', url: `/${bidang}/arsip/laporan-kinerja` },
            { title: 'Laporan Keuangan', url: `/${bidang}/arsip/laporan-keuangan` },
            { title: 'Regulasi', url: `/${bidang}/arsip/regulasi` },
        ],
    };
}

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
                buatMenuArsipDokumen('pengumpulan'),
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
                buatMenuArsipDokumen('distribusi'),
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
            title: 'SDM & Kepegawaian',
            items: [
                { title: 'Data Amil', url: '/umum/sdm/amil', icon: UserCog },
                { title: 'Master Jabatan', url: '/umum/sdm/jabatan', icon: Briefcase },
            ],
        },
        {
            title: 'Administrasi & Persuratan',
            items: [
                { title: 'Surat Masuk', url: '/umum/surat/masuk', icon: Mail },
                { title: 'Surat Keluar', url: '/umum/surat/keluar', icon: Send },
                { title: 'Arsip & Agenda Surat', url: '/umum/surat/arsip', icon: Archive },
                { title: 'Templat & Jenis Surat', url: '/umum/surat/template', icon: FileText },
                buatMenuArsipDokumen('umum'),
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
                { title: 'Plotting (Pengendalian)', url: '/pkp/plotting', icon: CalendarRange },
                { title: 'Laporan Kinerja', url: '/pkp/kinerja', icon: Gauge },
                buatMenuArsipDokumen('pkp'),
                { title: 'Laporan Setoran UPZ', url: '/pkp/laporan-setoran-upz', icon: Coins },
            ],
        },
        {
            title: 'Keuangan',
            items: [
                { title: 'Dasbor Keuangan', url: '/pkp/keuangan', icon: Wallet },
                { title: 'Penyerahan Dana Permohonan', url: '/pkp/keuangan/pengeluaran', icon: ArrowLeftRight },
                {
                    title: 'Transaksi',
                    url: '/pkp/keuangan/transaksi',
                    icon: BookText,
                    children: [
                        { title: 'Debit (Masuk)', url: '/pkp/keuangan/debit' },
                        { title: 'Kredit (Keluar)', url: '/pkp/keuangan/kredit' },
                        { title: 'Cash Opname', url: '/pkp/keuangan/kas-opname' },
                    ],
                },
                {
                    title: 'Materai',
                    url: '/pkp/keuangan/materai',
                    icon: Receipt,
                    children: [
                        { title: 'Debit Materai', url: '/pkp/keuangan/materai/debit' },
                        { title: 'Kredit Materai', url: '/pkp/keuangan/materai/kredit' },
                    ],
                },
                {
                    title: 'Laporan',
                    url: '/pkp/keuangan/laporan-bku',
                    icon: FileSpreadsheet,
                    children: [
                        { title: 'Laporan Bulanan', url: '/pkp/keuangan/laporan-bulanan' },
                        { title: 'Pencairan Dana', url: '/pkp/keuangan/pencairan' },
                        { title: 'Verifikasi Data', url: '/pkp/keuangan/verifikasi' },
                    ],
                },
                {
                    title: 'Penggajian',
                    url: '/pkp/keuangan/penggajian',
                    icon: Banknote,
                    children: [
                        { title: 'Slip Gaji', url: '/pkp/keuangan/slip-gaji' },
                        { title: 'Nota Gaji', url: '/pkp/keuangan/nota/gaji' },
                        { title: 'Nota Mamin', url: '/pkp/keuangan/nota/mamin' },
                        { title: 'Nota Pendamping', url: '/pkp/keuangan/nota/pendamping' },
                    ],
                },
                { title: 'Bagan Akun (COA)', url: '/pkp/keuangan/coa', icon: ListTree },
                { title: 'Jurnal Umum', url: '/pkp/keuangan/jurnal', icon: BookCheck },
                { title: 'Buku Besar & Neraca Saldo', url: '/pkp/keuangan/buku-besar', icon: Scale },
                { title: 'Laporan PSAK 109', url: '/pkp/keuangan/laporan', icon: FileCheck },
            ],
        },
        {
            title: 'Posisi Keuangan',
            items: [
                { title: 'Rekap Transaksi Rekening', url: '/pkp/keuangan/rekap-rekening', icon: ArrowLeftRight },
                { title: 'Format Cetak', url: '/pkp/keuangan/posisi-keuangan/format-cetak', icon: Printer },
                { title: 'Saldo Rekening', url: '/pkp/keuangan/posisi-keuangan/saldo-rekening', icon: Landmark },
            ],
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

export const navAkunGroups: NavGroup[] = [
    {
        title: 'Akun Saya',
        items: [
            { title: 'Profil Saya', url: '/profil', icon: User },
            { title: 'Kata Sandi', url: '/settings/password', icon: KeyRound },
            { title: 'Autentikasi 2FA', url: '/settings/two-factor', icon: ShieldCheck },
            { title: 'Tampilan', url: '/settings/appearance', icon: Palette },
        ],
    },
    {
        title: 'Navigasi',
        items: [{ title: 'Beranda Modul', url: '/dashboard', icon: LayoutGrid }],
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
    if (url.startsWith('/settings') || url.startsWith('/profil') || url.startsWith('/disposisi-surat')) return BIDANG_META.akun;
    return BIDANG_META.pkp;
}
