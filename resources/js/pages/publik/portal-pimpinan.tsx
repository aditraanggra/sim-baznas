import { EmptyState, InputCari, PratinjauPdfModal } from '@/components/app';
import {
    KontenLaporanPimpinan,
    type DataLaporanPimpinan,
    type MenuLaporanPimpinan,
} from '@/components/publik/konten-laporan-pimpinan';
import { Button } from '@/components/ui/button';
import { Label } from '@/components/ui/label';
import { Tabs, TabsContent, TabsList, TabsTrigger } from '@/components/ui/tabs';
import { useDebouncedSearch } from '@/hooks/use-debounce';
import { PublicLayout } from '@/layouts/public-layout';
import { cn } from '@/lib/utils';
import { router } from '@inertiajs/react';
import { Archive, Download, Eye, FileText, Gauge, Printer } from 'lucide-react';
import * as React from 'react';

interface DokumenPublikItem {
    id: number;
    uuid: string;
    judul: string;
    nomor: string | null;
    tahun: number;
    versi: number;
    tanggal_pengesahan: string | null;
    ringkasan: string | null;
    kategori: string | null;
    kategori_id: number;
    kelompok?: string | null;
    bidang: string | null;
    ukuran: number;
    nama_berkas: string;
    url_lihat: string;
    url_cetak: string;
    url_unduh: string;
}

interface KelompokArsipItem {
    kode: string;
    slug: string;
    nama: string;
    pakai_chip: boolean;
    jumlah: number;
}

interface ChipRegulasiItem {
    id: number;
    kode: string;
    nama: string;
    jumlah: number;
}

interface Props {
    token: string;
    tautan: {
        label: string;
        jenis: string;
        jenis_label: string;
        boleh_kinerja: boolean;
        boleh_arsip: boolean;
        kadaluarsa_at: string | null;
    };
    tab_aktif: 'kinerja' | 'arsip';
    menu_aktif: MenuLaporanPimpinan;
    kinerja: DataLaporanPimpinan | null;
    arsip: {
        filter: {
            q: string;
            kelompok: string;
            kategori_id: number | null;
            tahun_arsip: number | null;
        };
        daftar_kategori: { id: number; kode: string; nama: string; kelompok?: string }[];
        daftar_kelompok: KelompokArsipItem[];
        total_semua_kelompok: number;
        chip_regulasi: ChipRegulasiItem[];
        total_regulasi: number;
        daftar_tahun: number[];
        dokumen: DokumenPublikItem[];
    } | null;
    url_pdf_kinerja: string | null;
}

function formatUkuranBerkas(bytes: number): string {
    if (bytes >= 1024 * 1024) {
        return `${(bytes / (1024 * 1024)).toFixed(1)} MB`;
    }
    return `${Math.max(1, Math.round(bytes / 1024))} KB`;
}

export default function PortalPimpinan({ token, tautan, tab_aktif, menu_aktif, kinerja, arsip, url_pdf_kinerja }: Props) {
    const [tab, setTab] = React.useState<'kinerja' | 'arsip'>(tab_aktif);
    const [menu, setMenu] = React.useState<MenuLaporanPimpinan>(menu_aktif);
    const [q, setQ] = React.useState(arsip?.filter.q ?? '');
    const [kelompok, setKelompok] = React.useState(arsip?.filter.kelompok ?? '');
    const [kategoriId, setKategoriId] = React.useState(arsip?.filter.kategori_id ? String(arsip.filter.kategori_id) : '');
    const [tahunArsip, setTahunArsip] = React.useState(arsip?.filter.tahun_arsip ? String(arsip.filter.tahun_arsip) : '');
    const [pratinjau, setPratinjau] = React.useState<{
        dokumen: DokumenPublikItem;
        cetakOtomatis: boolean;
    } | null>(null);

    React.useEffect(() => {
        setTab(tab_aktif);
    }, [tab_aktif]);

    React.useEffect(() => {
        setMenu(menu_aktif);
    }, [menu_aktif]);

    const paramsKinerjaSaatIni = () => ({
        menu,
        tahun_kinerja: kinerja?.tahun_terpilih,
        bulan: kinerja?.periode.bulan ?? undefined,
        mode_bulan: kinerja?.periode.bulan ? kinerja.periode.mode_bulan : undefined,
    });

    const pindahTab = (nilai: string) => {
        const nextTab = nilai === 'arsip' ? 'arsip' : 'kinerja';
        setTab(nextTab);
        router.get(
            route('akses.portal', { token }),
            {
                tab: nextTab,
                ...paramsKinerjaSaatIni(),
                q: q || undefined,
                kelompok: kelompok || undefined,
                kategori_id: kategoriId || undefined,
                tahun_arsip: tahunArsip || undefined,
            },
            { preserveState: true, preserveScroll: true, replace: true },
        );
    };

    const gantiMenu = (menuBaru: MenuLaporanPimpinan) => {
        setMenu(menuBaru);
        router.get(
            route('akses.portal', { token }),
            {
                tab: 'kinerja',
                menu: menuBaru,
                tahun_kinerja: kinerja?.tahun_terpilih,
                bulan: kinerja?.periode.bulan ?? undefined,
                mode_bulan: kinerja?.periode.bulan ? kinerja.periode.mode_bulan : undefined,
                q: q || undefined,
                kelompok: kelompok || undefined,
                kategori_id: kategoriId || undefined,
                tahun_arsip: tahunArsip || undefined,
            },
            { preserveState: true, preserveScroll: true, replace: true },
        );
    };

    const gantiPeriodeKinerja = (tahunBaru: number, bulanBaru: number | null, modeBulanBaru: 'bulanan' | 'ytd') => {
        router.get(
            route('akses.portal', { token }),
            {
                tab: 'kinerja',
                menu,
                tahun_kinerja: tahunBaru,
                bulan: bulanBaru ?? undefined,
                mode_bulan: bulanBaru !== null ? modeBulanBaru : undefined,
                q: q || undefined,
                kelompok: kelompok || undefined,
                kategori_id: kategoriId || undefined,
                tahun_arsip: tahunArsip || undefined,
            },
            { preserveState: true, preserveScroll: true },
        );
    };

    const jalankanFilterArsip = (tambahan: { q?: string; kelompok?: string; kategoriId?: string; tahunArsip?: string } = {}) => {
        const nilaiQ = tambahan.q ?? q;
        const nilaiKelompok = tambahan.kelompok ?? kelompok;
        const nilaiKategori = tambahan.kategoriId ?? kategoriId;
        const nilaiTahun = tambahan.tahunArsip ?? tahunArsip;
        router.get(
            route('akses.portal', { token }),
            {
                tab: 'arsip',
                ...paramsKinerjaSaatIni(),
                q: nilaiQ || undefined,
                kelompok: nilaiKelompok || undefined,
                kategori_id: nilaiKategori || undefined,
                tahun_arsip: nilaiTahun || undefined,
            },
            { preserveState: true, preserveScroll: true, replace: true },
        );
    };

    const { triggerImmediate, markSynced } = useDebouncedSearch({
        value: q,
        serverValue: arsip?.filter.q ?? '',
        enabled: tab === 'arsip' && Boolean(arsip),
        onSearch: (nilai) => jalankanFilterArsip({ q: nilai }),
    });

    const terapkanFilterArsip = (e?: React.FormEvent) => {
        e?.preventDefault();
        triggerImmediate(q);
    };

    const pilihKelompok = (slug: string) => {
        const nextKategori = slug === 'regulasi' ? kategoriId : '';
        setKelompok(slug);
        setKategoriId(nextKategori);
        markSynced(q);
        jalankanFilterArsip({ kelompok: slug, kategoriId: nextKategori });
    };

    const pilihKategoriRegulasi = (idBaru: string) => {
        setKategoriId(idBaru);
        markSynced(q);
        jalankanFilterArsip({ kelompok: 'regulasi', kategoriId: idBaru });
    };

    const panelArsip = arsip ? (
        <div className="space-y-5">
            <section className="bg-card border-border rounded-2xl border p-4 shadow-xs sm:p-5">
                <div className="mb-4">
                    <h2 className="text-foreground text-base font-semibold">Portal Arsip Dokumen Resmi</h2>
                    <p className="text-muted-foreground mt-0.5 text-xs">
                        Dokumen perencanaan, pelaporan kinerja, laporan keuangan, dan regulasi resmi yang telah disahkan dan siap dicetak atau diunduh dalam format PDF.
                    </p>
                </div>

                <form onSubmit={terapkanFilterArsip} className="grid gap-3 sm:grid-cols-12 sm:items-end">
                    <div className="flex flex-col gap-1.5 sm:col-span-7">
                        <Label htmlFor="cari-arsip-pimpinan" className="text-xs">
                            Kata Kunci (Judul / Nomor)
                        </Label>
                        <InputCari
                            id="cari-arsip-pimpinan"
                            value={q}
                            onChange={setQ}
                            onClear={() => triggerImmediate('')}
                            placeholder="Cari RENSTRA, RKAT, laporan keuangan, atau regulasi..."
                        />
                    </div>

                    <div className="flex flex-col gap-1.5 sm:col-span-3">
                        <Label htmlFor="filter-tahun-pimpinan" className="text-xs">
                            Tahun
                        </Label>
                        <select
                            id="filter-tahun-pimpinan"
                            value={tahunArsip}
                            onChange={(e) => {
                                const nilai = e.target.value;
                                setTahunArsip(nilai);
                                markSynced(q);
                                jalankanFilterArsip({ tahunArsip: nilai });
                            }}
                            className="border-input bg-card text-foreground focus-visible:ring-ring flex h-9 w-full cursor-pointer rounded-md border px-3 text-sm focus-visible:ring-2 focus-visible:outline-hidden"
                        >
                            <option value="">Semua Tahun</option>
                            {arsip.daftar_tahun.map((thn) => (
                                <option key={thn} value={thn}>
                                    {thn}
                                </option>
                            ))}
                        </select>
                    </div>

                    <div className="sm:col-span-2">
                        <Button type="submit" className="bg-brand hover:bg-brand-hover h-9 w-full text-white">
                            Tampilkan
                        </Button>
                    </div>
                </form>

                {/* Filter Kelompok Dokumen */}
                <div className="border-border mt-4 space-y-3 border-t pt-3.5">
                    <div className="flex flex-wrap items-center gap-2" role="group" aria-label="Kelompok dokumen arsip">
                        <button
                            type="button"
                            onClick={() => pilihKelompok('')}
                            aria-pressed={kelompok === ''}
                                className={cn(
                                'inline-flex min-h-9 cursor-pointer items-center gap-1.5 rounded-md border px-3 py-1.5 text-xs transition-colors focus-visible:ring-2 focus-visible:outline-hidden',
                                kelompok === ''
                                    ? 'bg-brand border-brand font-semibold text-white'
                                    : 'bg-surface-subtle border-border text-muted-foreground hover:text-foreground hover:border-border-strong font-medium',
                            )}
                        >
                            <span>Semua</span>
                            <span className={cn('tabular-nums', kelompok === '' ? 'text-white/90' : 'text-muted-foreground')}>
                                · {arsip.total_semua_kelompok}
                            </span>
                        </button>

                        {arsip.daftar_kelompok.map((item) => {
                            const aktif = kelompok === item.slug;
                            return (
                                <button
                                    key={item.kode}
                                    type="button"
                                    onClick={() => pilihKelompok(item.slug)}
                                    aria-pressed={aktif}
                                    className={cn(
                                        'inline-flex min-h-9 cursor-pointer items-center gap-1.5 rounded-md border px-3 py-1.5 text-xs transition-colors focus-visible:ring-2 focus-visible:outline-hidden',
                                        aktif
                                            ? 'bg-brand border-brand font-semibold text-white'
                                            : 'bg-surface-subtle border-border text-muted-foreground hover:text-foreground hover:border-border-strong font-medium',
                                    )}
                                >
                                    <span>{item.nama}</span>
                                    <span className={cn('tabular-nums', aktif ? 'text-white/90' : 'text-muted-foreground')}>
                                        · {item.jumlah}
                                    </span>
                                </button>
                            );
                        })}
                    </div>

                    {/* Chip Sub-Kategori khusus saat kelompok Regulasi aktif */}
                    {kelompok === 'regulasi' && arsip.chip_regulasi.length > 0 && (
                        <div className="bg-surface-subtle border-border flex flex-wrap items-center gap-2 rounded-xl border p-2.5" role="group" aria-label="Kategori regulasi">
                            <span className="text-muted-foreground px-1 text-xs font-medium">Kategori Regulasi:</span>
                            <button
                                type="button"
                                onClick={() => pilihKategoriRegulasi('')}
                                aria-pressed={kategoriId === ''}
                                className={cn(
                                    'inline-flex min-h-8 cursor-pointer items-center gap-1.5 rounded-md border px-2.5 py-1 text-xs font-medium transition-colors focus-visible:ring-2 focus-visible:outline-hidden',
                                    kategoriId === ''
                                        ? 'bg-brand border-brand text-white'
                                        : 'bg-card border-border text-muted-foreground hover:text-foreground',
                                )}
                            >
                                <span>Semua Regulasi</span>
                                <span className={cn('tabular-nums', kategoriId === '' ? 'text-white/90' : 'text-muted-foreground')}>
                                    · {arsip.total_regulasi}
                                </span>
                            </button>

                            {arsip.chip_regulasi.map((chip) => {
                                const aktif = kategoriId === String(chip.id);
                                return (
                                    <button
                                        key={chip.id}
                                        type="button"
                                        onClick={() => pilihKategoriRegulasi(String(chip.id))}
                                        aria-pressed={aktif}
                                        className={cn(
                                            'inline-flex min-h-8 cursor-pointer items-center gap-1.5 rounded-md border px-2.5 py-1 text-xs font-medium transition-colors focus-visible:ring-2 focus-visible:outline-hidden',
                                            aktif
                                                ? 'bg-brand border-brand text-white'
                                                : 'bg-card border-border text-muted-foreground hover:text-foreground',
                                        )}
                                    >
                                        <span>{chip.nama}</span>
                                        <span className={cn('tabular-nums', aktif ? 'text-white/90' : 'text-muted-foreground')}>
                                            · {chip.jumlah}
                                        </span>
                                    </button>
                                );
                            })}
                        </div>
                    )}
                </div>
            </section>

            {arsip.dokumen.length === 0 ? (
                <EmptyState
                    title="Belum Ada Dokumen Sesuai Filter"
                    description="Tidak ditemukan dokumen arsip berstatus disahkan untuk kata kunci atau filter yang dipilih."
                />
            ) : (
                <div className="space-y-3">
                    {arsip.dokumen.map((dok) => (
                        <article key={dok.id} className="bg-card border-border rounded-2xl border p-4 shadow-xs sm:p-5">
                            <div className="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
                                <div className="flex min-w-0 items-start gap-3">
                                    <div className="bg-brand-soft text-brand flex h-10 w-10 shrink-0 items-center justify-center rounded-xl">
                                        <FileText className="h-5 w-5" aria-hidden="true" />
                                    </div>
                                    <div className="min-w-0">
                                        <div className="flex flex-wrap items-center gap-2">
                                            <span className="bg-surface-subtle text-foreground rounded-md border px-2 py-0.5 text-xs font-medium">
                                                {dok.kategori ?? 'Dokumen'}
                                            </span>
                                            <span className="text-muted-foreground text-xs font-medium tabular-nums">
                                                Tahun {dok.tahun} · v{dok.versi}
                                            </span>
                                            {dok.bidang && (
                                                <span className="text-muted-foreground text-xs">· {dok.bidang}</span>
                                            )}
                                        </div>
                                        <h3 className="text-foreground mt-1.5 text-base font-semibold">{dok.judul}</h3>
                                        <p className="text-muted-foreground mt-1 text-xs">
                                            {dok.nomor ? `Nomor: ${dok.nomor} · ` : ''}
                                            Disahkan: {dok.tanggal_pengesahan ?? '-'} · PDF ({formatUkuranBerkas(dok.ukuran)})
                                        </p>
                                        {dok.ringkasan && (
                                            <p className="text-muted-foreground mt-2 text-sm leading-5">{dok.ringkasan}</p>
                                        )}
                                    </div>
                                </div>

                                <div className="flex shrink-0 flex-wrap items-center gap-2">
                                    <Button
                                        type="button"
                                        variant="outline"
                                        size="sm"
                                        onClick={() => setPratinjau({ dokumen: dok, cetakOtomatis: false })}
                                        className="h-9 gap-1.5"
                                    >
                                        <Eye className="h-4 w-4" aria-hidden="true" />
                                        <span>Lihat</span>
                                    </Button>
                                    <Button
                                        type="button"
                                        variant="outline"
                                        size="sm"
                                        onClick={() => setPratinjau({ dokumen: dok, cetakOtomatis: true })}
                                        className="h-9 gap-1.5"
                                    >
                                        <Printer className="h-4 w-4" aria-hidden="true" />
                                        <span>Cetak</span>
                                    </Button>
                                    <Button asChild size="sm" className="bg-brand hover:bg-brand-hover h-9 gap-1.5 text-white">
                                        <a href={dok.url_unduh}>
                                            <Download className="h-4 w-4" aria-hidden="true" />
                                            <span>Unduh</span>
                                        </a>
                                    </Button>
                                </div>
                            </div>
                        </article>
                    ))}
                </div>
            )}
        </div>
    ) : null;

    return (
        <PublicLayout
            title={`${tautan.label} - Portal Pimpinan BAZNAS Cianjur`}
            description="Portal khusus Pimpinan dan Kepala Bagian BAZNAS Kabupaten Cianjur untuk melihat Laporan Pengelolaan ZIS dan Arsip Dokumen Resmi."
            noindex={true}
            lebar="dasbor"
            tampilkanNavPublik={false}
            subjudul="Portal Khusus Pimpinan & Kepala Bagian"
        >
            <div className="space-y-5">
                <section className="bg-card border-border flex flex-col gap-2 rounded-2xl border p-5 shadow-xs sm:flex-row sm:items-center sm:justify-between">
                    <div>
                        <p className="text-brand text-xs font-medium tracking-wide uppercase">{tautan.jenis_label}</p>
                        <h1 className="font-display text-foreground mt-0.5 text-[22px] leading-[30px] font-semibold">
                            {tautan.label}
                        </h1>
                    </div>
                    <div className="text-muted-foreground text-xs">
                        {tautan.kadaluarsa_at ? `Berlaku hingga ${tautan.kadaluarsa_at} WIB` : 'Tautan aktif (dapat dicabut Admin)'}
                    </div>
                </section>

                {tautan.boleh_kinerja && tautan.boleh_arsip ? (
                    <Tabs value={tab} onValueChange={pindahTab}>
                        <TabsList className="print:hidden">
                            <TabsTrigger value="kinerja" className="gap-2">
                                <Gauge className="h-4 w-4" aria-hidden="true" />
                                <span>Laporan Pengelolaan ZIS</span>
                            </TabsTrigger>
                            <TabsTrigger value="arsip" className="gap-2">
                                <Archive className="h-4 w-4" aria-hidden="true" />
                                <span>Arsip Dokumen Resmi</span>
                            </TabsTrigger>
                        </TabsList>

                        <TabsContent value="kinerja">
                            {kinerja && (
                                <KontenLaporanPimpinan
                                    data={kinerja}
                                    menuAktif={menu}
                                    onGantiMenu={gantiMenu}
                                    onGantiPeriode={gantiPeriodeKinerja}
                                    urlUnduhPdf={url_pdf_kinerja}
                                />
                            )}
                        </TabsContent>

                        <TabsContent value="arsip">{panelArsip}</TabsContent>
                    </Tabs>
                ) : tautan.boleh_kinerja && kinerja ? (
                    <KontenLaporanPimpinan
                        data={kinerja}
                        menuAktif={menu}
                        onGantiMenu={gantiMenu}
                        onGantiPeriode={gantiPeriodeKinerja}
                        urlUnduhPdf={url_pdf_kinerja}
                    />
                ) : (
                    panelArsip
                )}
            </div>

            {pratinjau && (
                <PratinjauPdfModal
                    terbuka={true}
                    onTutup={() => setPratinjau(null)}
                    judul={pratinjau.dokumen.judul}
                    subjudul={`${pratinjau.dokumen.kategori ?? 'Dokumen'} · Tahun ${pratinjau.dokumen.tahun} · Versi ${pratinjau.dokumen.versi}`}
                    urlLihat={pratinjau.cetakOtomatis ? pratinjau.dokumen.url_cetak : pratinjau.dokumen.url_lihat}
                    urlCetak={pratinjau.dokumen.url_cetak}
                    urlUnduh={pratinjau.dokumen.url_unduh}
                    aksiOtomatisCetak={pratinjau.cetakOtomatis}
                />
            )}
        </PublicLayout>
    );
}
