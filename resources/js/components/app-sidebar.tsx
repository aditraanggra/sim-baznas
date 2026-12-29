import { NavMain } from '@/components/nav-main';
import { NavUser } from '@/components/nav-user';
import { Sidebar, SidebarContent, SidebarFooter, SidebarHeader, SidebarMenu, SidebarMenuButton, SidebarMenuItem } from '@/components/ui/sidebar';
import {
    bolehKelolaKeuangan,
    bolehLihatKeuangan,
    bolehLihatRkatDanSaldo,
    deteksiBidangAktif,
    navAkunGroups,
    navPengaturan,
    navPengaturanGroups,
    navPerBidang,
} from '@/lib/nav';
import { type SharedData } from '@/types';
import { Link, usePage } from '@inertiajs/react';
import AppLogo from './app-logo';

const PERAN_PENUH_SURAT = new Set(['admin', 'admin_arsip', 'kabag_sau', 'ketua', 'waka_1', 'waka_2', 'waka_3', 'waka_4']);
const PERAN_LIHAT_ASET = new Set([
    'admin',
    'ketua',
    'waka_1',
    'waka_2',
    'waka_3',
    'waka_4',
    'kabag_sau',
    'kabag_pengumpulan',
    'kabag_pendis_pendag',
    'kabag_pkp',
    'admin_arsip',
    'keuangan',
]);

const PERAN_LIHAT_SDM = new Set([
    'admin',
    'ketua',
    'waka_1',
    'waka_2',
    'waka_3',
    'waka_4',
    'kabag_sau',
    'kabag_pengumpulan',
    'kabag_pendis_pendag',
    'kabag_pkp',
    'admin_arsip',
    'keuangan',
]);

const URL_MENU_AKUNTANSI = new Set([
    '/pkp/keuangan/coa',
    '/pkp/keuangan/jurnal',
    '/pkp/keuangan/buku-besar',
    '/pkp/keuangan/laporan',
]);

const URL_MENU_KEUANGAN_KETAT = new Set(['/pkp/keuangan/verifikasi', '/pkp/keuangan/slip-gaji']);

export function AppSidebar() {
    const page = usePage<SharedData>();
    const { auth, disposisi_saya_count = 0, fitur } = page.props;
    const akuntansiAktif = Boolean(fitur?.akuntansi_psak109);
    const penyusutanAktif = Boolean(fitur?.penyusutan_aset);
    const peran = auth.user?.peran ?? [];
    const isAdmin = peran.includes('admin');
    const adalahUpzEksternal = peran.includes('upz') && peran.every((p) => p === 'upz');
    const bolehLihatTemplate = peran.some((p) => PERAN_PENUH_SURAT.has(p));
    const bolehLihatAset = !adalahUpzEksternal && peran.some((p) => PERAN_LIHAT_ASET.has(p));
    const bolehLihatSdm = !adalahUpzEksternal && peran.some((p) => PERAN_LIHAT_SDM.has(p));
    const bolehLihatRkatSaldo = bolehLihatRkatDanSaldo(peran);
    const bolehAksesKeuangan = !adalahUpzEksternal && bolehLihatKeuangan(peran);
    const bolehKelolaKeu = !adalahUpzEksternal && bolehKelolaKeuangan(peran);
    const bidangAktif = deteksiBidangAktif(page.url);

    let groups =
        bidangAktif.kode === 'pengaturan'
            ? navPengaturanGroups
            : bidangAktif.kode === 'akun'
              ? navAkunGroups
              : (navPerBidang[bidangAktif.kode] ?? []);
    if (bidangAktif.kode === 'pengumpulan') {
        groups = groups
            .map((g) => ({
                ...g,
                items: g.items.filter((item) => !(item.url === '/pengumpulan/rkat' && !bolehLihatRkatSaldo)),
            }))
            .filter((g) => g.items.length > 0);
    } else if (bidangAktif.kode === 'distribusi') {
        groups = groups
            .map((g) => ({
                ...g,
                items: g.items
                    .filter((item) => !((item.url === '/distribusi/rkat' || item.url === '/distribusi/saldo-dana') && !bolehLihatRkatSaldo))
                    .map((item) =>
                        item.url === '/distribusi/disposisi-saya'
                            ? {
                                  ...item,
                                  badge: disposisi_saya_count > 0 ? (disposisi_saya_count > 99 ? '99+' : disposisi_saya_count) : undefined,
                                  badgeVariant: 'attention' as const,
                              }
                            : item,
                    ),
            }))
            .filter((g) => g.items.length > 0);
    } else if (bidangAktif.kode === 'umum') {
        groups = groups
            .filter(
                (g) =>
                    !(adalahUpzEksternal && g.title === 'Administrasi & Persuratan') &&
                    !(g.title === 'Aset & Inventaris' && !bolehLihatAset) &&
                    !(g.title === 'SDM & Kepegawaian' && !bolehLihatSdm),
            )
            .map((g) => ({
                ...g,
                items: g.items.filter(
                    (item) =>
                        !(item.url === '/umum/surat/template' && !bolehLihatTemplate) &&
                        !(item.url === '/umum/rkat' && (adalahUpzEksternal || !bolehLihatRkatSaldo)) &&
                        !(item.url === '/umum/aset/penyusutan' && !penyusutanAktif),
                ),
            }))
            .filter((g) => g.items.length > 0);
    } else if (bidangAktif.kode === 'pkp') {
        groups = groups
            .filter((g) => !((g.title === 'Keuangan' || g.title === 'Posisi Keuangan') && !bolehAksesKeuangan))
            .map((g) => ({
                ...g,
                items: g.items
                    .filter((item) => akuntansiAktif || !URL_MENU_AKUNTANSI.has(item.url))
                    .map((item) =>
                        item.children
                            ? {
                                  ...item,
                                  children: item.children.filter((sub) => bolehKelolaKeu || !URL_MENU_KEUANGAN_KETAT.has(sub.url)),
                              }
                            : item,
                    )
                    .filter((item) => !item.children || item.children.length > 0),
            }))
            .filter((g) => g.items.length > 0);
    }

    if (adalahUpzEksternal) {
        groups = groups
            .map((g) => ({
                ...g,
                items: g.items.filter((item) => !item.url.endsWith('/arsip')),
            }))
            .filter((g) => g.items.length > 0);
    }

    const tampilkanPengaturan = bidangAktif.kode !== 'pengaturan' && bidangAktif.kode !== 'akun' && isAdmin;

    return (
        <Sidebar collapsible="icon" variant="inset" className="border-r">
            <SidebarHeader>
                <SidebarMenu>
                    <SidebarMenuItem>
                        <SidebarMenuButton size="lg" asChild>
                            <Link href="/dashboard" prefetch>
                                <AppLogo />
                            </Link>
                        </SidebarMenuButton>
                    </SidebarMenuItem>
                </SidebarMenu>
            </SidebarHeader>

            <SidebarContent>
                <NavMain
                    groups={groups}
                    showPengaturan={tampilkanPengaturan}
                    pengaturan={navPengaturan}
                    accentColor={bidangAktif.warna}
                    bidangKode={bidangAktif.kode}
                />
            </SidebarContent>

            <SidebarFooter>
                <NavUser />
            </SidebarFooter>
        </Sidebar>
    );
}
