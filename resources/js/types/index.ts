import { LucideIcon } from 'lucide-react';

export interface Auth {
    user: User | null;
}

export interface BreadcrumbItem {
    title: string;
    href: string;
}

export interface NavGroup {
    title: string;
    items: NavItem[];
}

export interface NavItem {
    title: string;
    url: string;
    icon?: LucideIcon | null;
    isActive?: boolean;
    badge?: number | string;
    badgeVariant?: 'default' | 'attention';
    children?: NavItem[];
}

export interface BidangInfo {
    kode: 'pengumpulan' | 'distribusi' | 'umum' | 'pkp' | string;
    nama: string;
    warna: string;
    urutan: number;
}

export interface NotifikasiItem {
    id: number;
    jenis: string;
    judul: string;
    pesan: string;
    tautan: string | null;
    dibaca: boolean;
    waktu: string | null;
}

export interface FiturAktif {
    akuntansi_psak109: boolean;
    penyusutan_aset: boolean;
}

export interface SharedData {
    name: string;
    csrf_token?: string;
    tahun_aktif: number;
    fitur?: FiturAktif;
    bidang_daftar?: BidangInfo[];
    auth: Auth;
    notifikasi?: {
        belum_dibaca: number;
        daftar: NotifikasiItem[];
    };
    disposisi_saya_count?: number;
    disposisi_surat_menunggu_count?: number;
    flash: {
        sukses?: string | null;
        peringatan?: string | null;
        error?: string | null;
        tautan_baru?: {
            id: number;
            label: string;
            jenis: string;
            jenis_label: string;
            url: string;
            kadaluarsa_at: string | null;
        } | null;
    };
    [key: string]: unknown;
}

export interface User {
    id: number;
    name: string;
    username?: string | null;
    email: string;
    status?: 'aktif' | 'nonaktif' | string;
    upz_id?: number | null;
    peran: string[];
    peran_label?: string[];
    kartu_launcher?: string[];
    admin_sistem?: boolean;
    wajib_2fa?: boolean;
    two_factor_aktif?: boolean;
    avatar?: string | null;
    jabatan?: string | null;
    email_verified_at: string | null;
    created_at: string;
    updated_at: string;
    [key: string]: unknown;
}
