import { EmptyState, InputCari, PageHeader, PratinjauPdfModal, StatusBadge, UnggahBerkas } from '@/components/app';
import {
    AlertDialog,
    AlertDialogAction,
    AlertDialogCancel,
    AlertDialogContent,
    AlertDialogDescription,
    AlertDialogFooter,
    AlertDialogHeader,
    AlertDialogTitle,
} from '@/components/ui/alert-dialog';
import { Button } from '@/components/ui/button';
import { DatePicker } from '@/components/ui/calendar';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Sheet, SheetContent, SheetDescription, SheetFooter, SheetHeader, SheetTitle } from '@/components/ui/sheet';
import { useDebouncedSearch } from '@/hooks/use-debounce';
import AppLayout from '@/layouts/app-layout';
import { cn } from '@/lib/utils';
import { type BreadcrumbItem } from '@/types';
import { Head, router, useForm } from '@inertiajs/react';
import { CheckCircle2, Download, Eye, FileText, GitBranch, Pencil, Printer, ShieldOff, Upload } from 'lucide-react';
import * as React from 'react';

interface DokumenArsipItem {
    id: number;
    uuid: string;
    kategori_dokumen_id: number;
    kategori: string | null;
    bidang_id: number | null;
    bidang: string | null;
    tahun: number;
    nomor: string | null;
    judul: string;
    versi: number;
    induk_versi_id: number | null;
    induk_versi_label: string | null;
    tanggal_pengesahan: string | null;
    tanggal_pengesahan_label: string | null;
    ringkasan: string | null;
    status: 'draft' | 'disahkan' | 'dicabut' | string;
    ukuran: number;
    nama_berkas: string;
    pengunggah: string | null;
    pengesah: string | null;
    disahkan_at: string | null;
    pencabut: string | null;
    alasan_cabut: string | null;
    url_lihat: string;
    url_cetak: string;
    url_unduh: string;
}

interface LogAksesItem {
    id: number;
    dokumen_judul: string;
    dokumen_versi: number | null;
    aksi: string;
    pelaku: string;
    waktu: string | null;
    ip_address: string | null;
}

interface ChipKategoriItem {
    id: number;
    kode: string;
    nama: string;
    jumlah: number;
}

interface KelompokArsipInfo {
    kode: string;
    slug: string;
    nama: string;
    pakai_chip: boolean;
    deskripsi: string;
}

interface Props {
    bidang: {
        kode: string;
        nama: string;
        warna: string;
    };
    bidang_kode: string;
    kelompok_aktif: KelompokArsipInfo;
    route_index: string;
    filter: {
        q: string;
        kategori_id: number | null;
        tahun: number | null;
        status: string;
    };
    daftar_kategori: { id: number; kode: string; nama: string }[];
    chip_kategori: ChipKategoriItem[];
    total_chip: number;
    daftar_bidang: { id: number; kode: string; nama: string }[];
    daftar_tahun: number[];
    dokumen: DokumenArsipItem[];
    log_terbaru: LogAksesItem[];
    akses: {
        boleh_tulis: boolean;
        boleh_sah: boolean;
        mode_kelola: boolean;
    };
}

function formatUkuran(bytes: number): string {
    if (bytes >= 1024 * 1024) {
        return `${(bytes / (1024 * 1024)).toFixed(1)} MB`;
    }
    return `${Math.max(1, Math.round(bytes / 1024))} KB`;
}

export default function ArsipDokumen({
    bidang,
    bidang_kode,
    kelompok_aktif,
    route_index,
    filter,
    daftar_kategori,
    chip_kategori,
    total_chip,
    daftar_bidang,
    daftar_tahun,
    dokumen,
    log_terbaru,
    akses,
}: Props) {
    const breadcrumbs: BreadcrumbItem[] = [
        { title: bidang.nama, href: `/${bidang_kode}` },
        { title: 'Arsip Dokumen', href: `/${bidang_kode}/arsip` },
        { title: kelompok_aktif.nama, href: route_index },
    ];

    const [q, setQ] = React.useState(filter.q);
    const [kategoriId, setKategoriId] = React.useState(filter.kategori_id ? String(filter.kategori_id) : '');
    const [tahun, setTahun] = React.useState(filter.tahun ? String(filter.tahun) : '');
    const [status, setStatus] = React.useState(filter.status || 'semua');

    const [drawerTerbuka, setDrawerTerbuka] = React.useState(false);
    const [modeDrawer, setModeDrawer] = React.useState<'baru' | 'edit' | 'revisi'>('baru');
    const [pratinjau, setPratinjau] = React.useState<{ dokumen: DokumenArsipItem; cetakOtomatis: boolean } | null>(null);
    const [targetSahkan, setTargetSahkan] = React.useState<DokumenArsipItem | null>(null);
    const [targetCabut, setTargetCabut] = React.useState<DokumenArsipItem | null>(null);
    const [alasanCabut, setAlasanCabut] = React.useState('');

    const form = useForm<{
        id: string;
        induk_versi_id: string;
        kategori_dokumen_id: string;
        bidang_id: string;
        tahun: string;
        nomor: string;
        judul: string;
        tanggal_pengesahan: string;
        ringkasan: string;
        berkas: File | null;
        sahkan_langsung: boolean;
    }>({
        id: '',
        induk_versi_id: '',
        kategori_dokumen_id: daftar_kategori[0] ? String(daftar_kategori[0].id) : '',
        bidang_id: '',
        tahun: String(new Date().getFullYear()),
        nomor: '',
        judul: '',
        tanggal_pengesahan: '',
        ringkasan: '',
        berkas: null,
        sahkan_langsung: false,
    });

    const jalankanFilter = (tambahan: { q?: string; kategoriId?: string; tahun?: string; status?: string } = {}) => {
        const nilaiQ = tambahan.q ?? q;
        const nilaiKategori = tambahan.kategoriId ?? kategoriId;
        const nilaiTahun = tambahan.tahun ?? tahun;
        const nilaiStatus = tambahan.status ?? status;
        router.get(
            route_index,
            {
                q: nilaiQ || undefined,
                kategori_id: kelompok_aktif.pakai_chip && nilaiKategori ? nilaiKategori : undefined,
                tahun: nilaiTahun || undefined,
                status: akses.mode_kelola && nilaiStatus !== 'semua' ? nilaiStatus : undefined,
            },
            { preserveState: true, preserveScroll: true, replace: true },
        );
    };

    const { triggerImmediate, markSynced } = useDebouncedSearch({
        value: q,
        serverValue: filter.q,
        onSearch: (nilai) => jalankanFilter({ q: nilai }),
    });

    React.useEffect(() => {
        setQ(filter.q);
        setKategoriId(filter.kategori_id ? String(filter.kategori_id) : '');
        setTahun(filter.tahun ? String(filter.tahun) : '');
        setStatus(filter.status || 'semua');
        markSynced(filter.q);
        // eslint-disable-next-line react-hooks/exhaustive-deps
    }, [kelompok_aktif.slug, filter.q, filter.kategori_id, filter.tahun, filter.status]);

    const terapkanFilter = (e?: React.FormEvent) => {
        e?.preventDefault();
        triggerImmediate(q);
    };

    const pilihChipKategori = (idBaru: string) => {
        setKategoriId(idBaru);
        markSynced(q);
        jalankanFilter({ kategoriId: idBaru });
    };

    const bukaDrawerBaru = () => {
        setModeDrawer('baru');
        form.clearErrors();
        const defaultKategoriId =
            kelompok_aktif.pakai_chip && kategoriId
                ? kategoriId
                : daftar_kategori[0]
                  ? String(daftar_kategori[0].id)
                  : '';
        form.setData({
            id: '',
            induk_versi_id: '',
            kategori_dokumen_id: defaultKategoriId,
            bidang_id: '',
            tahun: tahun || String(new Date().getFullYear()),
            nomor: '',
            judul: '',
            tanggal_pengesahan: '',
            ringkasan: '',
            berkas: null,
            sahkan_langsung: false,
        });
        setDrawerTerbuka(true);
    };

    const bukaDrawerEdit = (dok: DokumenArsipItem) => {
        setModeDrawer('edit');
        form.clearErrors();
        form.setData({
            id: String(dok.id),
            induk_versi_id: dok.induk_versi_id ? String(dok.induk_versi_id) : '',
            kategori_dokumen_id: String(dok.kategori_dokumen_id),
            bidang_id: dok.bidang_id ? String(dok.bidang_id) : '',
            tahun: String(dok.tahun),
            nomor: dok.nomor ?? '',
            judul: dok.judul,
            tanggal_pengesahan: dok.tanggal_pengesahan ?? '',
            ringkasan: dok.ringkasan ?? '',
            berkas: null,
            sahkan_langsung: false,
        });
        setDrawerTerbuka(true);
    };

    const bukaDrawerRevisi = (dok: DokumenArsipItem) => {
        setModeDrawer('revisi');
        form.clearErrors();
        form.setData({
            id: '',
            induk_versi_id: String(dok.id),
            kategori_dokumen_id: String(dok.kategori_dokumen_id),
            bidang_id: dok.bidang_id ? String(dok.bidang_id) : '',
            tahun: String(dok.tahun),
            nomor: dok.nomor ?? '',
            judul: dok.judul,
            tanggal_pengesahan: '',
            ringkasan: dok.ringkasan ?? '',
            berkas: null,
            sahkan_langsung: false,
        });
        setDrawerTerbuka(true);
    };

    const simpanDokumen = (e: React.FormEvent) => {
        e.preventDefault();
        form.post(route('pkp.arsip.simpan'), {
            forceFormData: true,
            preserveScroll: true,
            onSuccess: () => {
                setDrawerTerbuka(false);
                form.reset();
            },
        });
    };

    const sahkanDokumen = () => {
        if (!targetSahkan) return;
        router.post(
            route('pkp.arsip.sahkan', { dokumen: targetSahkan.id }),
            { cabut_versi_lama: true },
            {
                preserveScroll: true,
                onSuccess: () => setTargetSahkan(null),
            },
        );
    };

    const cabutDokumen = () => {
        if (!targetCabut || alasanCabut.trim().length < 5) return;
        router.post(
            route('pkp.arsip.cabut', { dokumen: targetCabut.id }),
            { alasan_cabut: alasanCabut },
            {
                preserveScroll: true,
                onSuccess: () => {
                    setTargetCabut(null);
                    setAlasanCabut('');
                },
            },
        );
    };

    const kategoriTunggal = daftar_kategori.length === 1 ? daftar_kategori[0] : null;
    const tampilkanKategoriDiTabel = kelompok_aktif.pakai_chip || daftar_kategori.length > 1;

    return (
        <AppLayout breadcrumbs={breadcrumbs}>
            <Head title={`Arsip Dokumen: ${kelompok_aktif.nama}`} />

            <div className="mx-auto flex w-full max-w-[1440px] flex-1 flex-col gap-5 p-4 sm:p-6">
                <PageHeader
                    title={`Arsip Dokumen: ${kelompok_aktif.nama}`}
                    description={kelompok_aktif.deskripsi}
                    breadcrumbs={breadcrumbs}
                    actions={
                        akses.boleh_tulis ? (
                            <Button type="button" onClick={bukaDrawerBaru} className="h-9 gap-1.5">
                                <Upload className="h-4 w-4" aria-hidden="true" />
                                <span>Unggah Dokumen</span>
                            </Button>
                        ) : undefined
                    }
                />

                {/* Bilah Pencarian & Filter */}
                <section className="bg-card border-border rounded-2xl border p-4 shadow-xs">
                    <form onSubmit={terapkanFilter} className="grid gap-3 sm:grid-cols-12 sm:items-end">
                        <div className={cn('flex flex-col gap-1.5', akses.mode_kelola ? 'sm:col-span-6' : 'sm:col-span-8')}>
                            <Label htmlFor="arsip-cari" className="text-xs">
                                Pencarian
                            </Label>
                            <InputCari
                                id="arsip-cari"
                                value={q}
                                onChange={setQ}
                                onClear={() => triggerImmediate('')}
                                placeholder="Judul, nomor dokumen, ringkasan..."
                            />
                        </div>

                        <div className="flex flex-col gap-1.5 sm:col-span-3">
                            <Label htmlFor="arsip-tahun" className="text-xs">
                                Tahun
                            </Label>
                            <select
                                id="arsip-tahun"
                                value={tahun}
                                onChange={(e) => {
                                    const nilai = e.target.value;
                                    setTahun(nilai);
                                    markSynced(q);
                                    jalankanFilter({ tahun: nilai });
                                }}
                                className="border-input bg-card text-foreground focus-visible:ring-ring flex h-9 w-full cursor-pointer rounded-md border px-3 text-sm focus-visible:ring-2 focus-visible:outline-hidden"
                            >
                                <option value="">Semua Tahun</option>
                                {daftar_tahun.map((thn) => (
                                    <option key={thn} value={thn}>
                                        {thn}
                                    </option>
                                ))}
                            </select>
                        </div>

                        {akses.mode_kelola && (
                            <div className="flex flex-col gap-1.5 sm:col-span-2">
                                <Label htmlFor="arsip-status" className="text-xs">
                                    Status
                                </Label>
                                <select
                                    id="arsip-status"
                                    value={status}
                                    onChange={(e) => {
                                        const nilai = e.target.value;
                                        setStatus(nilai);
                                        markSynced(q);
                                        jalankanFilter({ status: nilai });
                                    }}
                                    className="border-input bg-card text-foreground focus-visible:ring-ring flex h-9 w-full cursor-pointer rounded-md border px-3 text-sm focus-visible:ring-2 focus-visible:outline-hidden"
                                >
                                    <option value="semua">Semua Status</option>
                                    <option value="disahkan">Disahkan (Tampil di Portal)</option>
                                    <option value="draft">Draf</option>
                                    <option value="dicabut">Dicabut</option>
                                </select>
                            </div>
                        )}

                        <div className="sm:col-span-1">
                            <Button type="submit" variant="outline" className="h-9 w-full">
                                Filter
                            </Button>
                        </div>
                    </form>

                    {/* Filter Chip Kategori khusus Regulasi */}
                    {kelompok_aktif.pakai_chip && chip_kategori.length > 0 && (
                        <div className="border-border mt-3.5 border-t pt-3.5">
                            <div className="flex flex-wrap items-center gap-2" role="group" aria-label="Filter kategori regulasi">
                                <button
                                    type="button"
                                    onClick={() => pilihChipKategori('')}
                                    aria-pressed={kategoriId === ''}
                                    className={cn(
                                        'inline-flex min-h-9 cursor-pointer items-center gap-1.5 rounded-md border px-3 py-1.5 text-xs transition-colors focus-visible:ring-2 focus-visible:outline-hidden',
                                        kategoriId === ''
                                            ? 'bg-primary-soft border-primary text-primary-active font-semibold'
                                            : 'bg-surface-subtle border-border text-muted-foreground hover:text-foreground hover:border-border-strong font-medium',
                                    )}
                                >
                                    <span>Semua</span>
                                    <span className="tabular-nums">· {total_chip}</span>
                                </button>

                                {chip_kategori.map((chip) => {
                                    const aktif = kategoriId === String(chip.id);
                                    return (
                                        <button
                                            key={chip.id}
                                            type="button"
                                            onClick={() => pilihChipKategori(String(chip.id))}
                                            aria-pressed={aktif}
                                            className={cn(
                                                'inline-flex min-h-9 cursor-pointer items-center gap-1.5 rounded-md border px-3 py-1.5 text-xs transition-colors focus-visible:ring-2 focus-visible:outline-hidden',
                                                aktif
                                                    ? 'bg-primary-soft border-primary text-primary-active font-semibold'
                                                    : 'bg-surface-subtle border-border text-muted-foreground hover:text-foreground hover:border-border-strong font-medium',
                                            )}
                                        >
                                            <span>{chip.nama}</span>
                                            <span className="tabular-nums">· {chip.jumlah}</span>
                                        </button>
                                    );
                                })}
                            </div>
                        </div>
                    )}
                </section>

                {/* Daftar Dokumen */}
                {dokumen.length === 0 ? (
                    <EmptyState
                        title={`Belum Ada Dokumen ${kelompok_aktif.nama}`}
                        description={
                            akses.boleh_tulis
                                ? `Belum ditemukan dokumen ${kelompok_aktif.nama} sesuai filter. Unggah berkas PDF resmi untuk menyimpannya di arsip.`
                                : `Belum ada dokumen ${kelompok_aktif.nama} yang telah disahkan untuk kriteria filter ini.`
                        }
                        actionLabel={akses.boleh_tulis ? `Unggah ${kelompok_aktif.nama}` : undefined}
                        onAction={akses.boleh_tulis ? bukaDrawerBaru : undefined}
                    />
                ) : (
                    <div className="bg-card border-border overflow-x-auto rounded-2xl border shadow-xs">
                        <table className="w-full text-left text-sm">
                            <thead>
                                <tr className="border-border text-muted-foreground border-b text-[11px] font-semibold tracking-wider uppercase">
                                    <th className="px-4 py-3">Dokumen</th>
                                    <th className="px-4 py-3">{tampilkanKategoriDiTabel ? 'Kategori & Tahun' : 'Tahun & Bidang'}</th>
                                    <th className="px-4 py-3">Versi &amp; Pengesahan</th>
                                    {akses.mode_kelola && <th className="px-4 py-3">Status</th>}
                                    <th className="px-4 py-3 text-right">Aksi</th>
                                </tr>
                            </thead>
                            <tbody className="divide-border divide-y">
                                {dokumen.map((dok) => (
                                    <tr key={dok.id} className="hover:bg-surface-subtle transition-colors">
                                        <td className="px-4 py-3">
                                            <div className="flex items-start gap-2.5">
                                                <div className="bg-surface-subtle text-primary mt-0.5 flex h-8 w-8 shrink-0 items-center justify-center rounded-lg border">
                                                    <FileText className="h-4 w-4" aria-hidden="true" />
                                                </div>
                                                <div className="min-w-0">
                                                    <p className="text-foreground font-medium">{dok.judul}</p>
                                                    <p className="text-muted-foreground text-xs">
                                                        {dok.nomor ? `No. ${dok.nomor} · ` : ''}
                                                        {dok.nama_berkas} ({formatUkuran(dok.ukuran)})
                                                    </p>
                                                    {dok.alasan_cabut && (
                                                        <p className="text-destructive mt-0.5 text-xs">Dicabut: {dok.alasan_cabut}</p>
                                                    )}
                                                </div>
                                            </div>
                                        </td>

                                        <td className="px-4 py-3">
                                            {tampilkanKategoriDiTabel ? (
                                                <>
                                                    <div className="text-foreground font-medium">{dok.kategori ?? '-'}</div>
                                                    <div className="text-muted-foreground text-xs tabular-nums">
                                                        Tahun {dok.tahun}
                                                        {dok.bidang ? ` · ${dok.bidang}` : ''}
                                                    </div>
                                                </>
                                            ) : (
                                                <>
                                                    <div className="text-foreground font-medium tabular-nums">Tahun {dok.tahun}</div>
                                                    <div className="text-muted-foreground text-xs">{dok.bidang ?? 'Lintas Lembaga'}</div>
                                                </>
                                            )}
                                        </td>

                                        <td className="px-4 py-3 text-xs">
                                            <div className="text-foreground font-medium tabular-nums">
                                                Versi {dok.versi}
                                                {dok.induk_versi_label ? ` (revisi dari ${dok.induk_versi_label})` : ''}
                                            </div>
                                            <div className="text-muted-foreground">
                                                {dok.tanggal_pengesahan_label
                                                    ? `Sah: ${dok.tanggal_pengesahan_label}${dok.pengesah ? ` · ${dok.pengesah}` : ''}`
                                                    : `Diunggah: ${dok.pengunggah ?? '-'}`}
                                            </div>
                                        </td>

                                        {akses.mode_kelola && (
                                            <td className="px-4 py-3">
                                                <StatusBadge
                                                    status={dok.status}
                                                    variant={
                                                        dok.status === 'disahkan'
                                                            ? 'final'
                                                            : dok.status === 'dicabut'
                                                              ? 'dibatalkan'
                                                              : 'draft'
                                                    }
                                                    label={
                                                        dok.status === 'disahkan'
                                                            ? 'Disahkan'
                                                            : dok.status === 'dicabut'
                                                              ? 'Dicabut'
                                                              : 'Draf'
                                                    }
                                                />
                                            </td>
                                        )}

                                        <td className="px-4 py-3">
                                            <div className="flex flex-wrap items-center justify-end gap-1.5">
                                                <Button
                                                    type="button"
                                                    variant="outline"
                                                    size="sm"
                                                    onClick={() => setPratinjau({ dokumen: dok, cetakOtomatis: false })}
                                                    className="h-8 gap-1 px-2.5 text-xs"
                                                >
                                                    <Eye className="h-3.5 w-3.5" aria-hidden="true" />
                                                    <span>Lihat</span>
                                                </Button>

                                                <Button
                                                    type="button"
                                                    variant="outline"
                                                    size="sm"
                                                    onClick={() => setPratinjau({ dokumen: dok, cetakOtomatis: true })}
                                                    className="h-8 gap-1 px-2.5 text-xs"
                                                >
                                                    <Printer className="h-3.5 w-3.5" aria-hidden="true" />
                                                    <span>Cetak</span>
                                                </Button>

                                                <Button asChild variant="outline" size="sm" className="h-8 gap-1 px-2.5 text-xs">
                                                    <a href={dok.url_unduh}>
                                                        <Download className="h-3.5 w-3.5" aria-hidden="true" />
                                                        <span>Unduh</span>
                                                    </a>
                                                </Button>

                                                {akses.boleh_tulis && dok.status === 'draft' && (
                                                    <Button
                                                        type="button"
                                                        variant="outline"
                                                        size="sm"
                                                        onClick={() => bukaDrawerEdit(dok)}
                                                        className="h-8 gap-1 px-2.5 text-xs"
                                                    >
                                                        <Pencil className="h-3.5 w-3.5" aria-hidden="true" />
                                                        <span>Edit</span>
                                                    </Button>
                                                )}

                                                {akses.boleh_tulis && dok.status === 'disahkan' && (
                                                    <Button
                                                        type="button"
                                                        variant="outline"
                                                        size="sm"
                                                        onClick={() => bukaDrawerRevisi(dok)}
                                                        className="h-8 gap-1 px-2.5 text-xs"
                                                    >
                                                        <GitBranch className="h-3.5 w-3.5" aria-hidden="true" />
                                                        <span>Versi Baru</span>
                                                    </Button>
                                                )}

                                                {akses.boleh_sah && dok.status === 'draft' && (
                                                    <Button
                                                        type="button"
                                                        size="sm"
                                                        onClick={() => setTargetSahkan(dok)}
                                                        className="h-8 gap-1 px-2.5 text-xs"
                                                    >
                                                        <CheckCircle2 className="h-3.5 w-3.5" aria-hidden="true" />
                                                        <span>Sahkan</span>
                                                    </Button>
                                                )}

                                                {akses.boleh_sah && dok.status !== 'dicabut' && (
                                                    <Button
                                                        type="button"
                                                        variant="ghost"
                                                        size="sm"
                                                        onClick={() => {
                                                            setTargetCabut(dok);
                                                            setAlasanCabut('');
                                                        }}
                                                        className="text-destructive hover:bg-destructive-soft hover:text-destructive h-8 gap-1 px-2.5 text-xs"
                                                    >
                                                        <ShieldOff className="h-3.5 w-3.5" aria-hidden="true" />
                                                        <span>Cabut</span>
                                                    </Button>
                                                )}
                                            </div>
                                        </td>
                                    </tr>
                                ))}
                            </tbody>
                        </table>
                    </div>
                )}

                {/* Riwayat Akses Terbaru (hanya pengelola PKP) */}
                {akses.mode_kelola && log_terbaru.length > 0 && (
                    <section className="bg-card border-border rounded-2xl border p-5 shadow-xs">
                        <h2 className="text-foreground text-base font-semibold">Riwayat Akses Arsip Terbaru</h2>
                        <p className="text-muted-foreground mt-0.5 text-xs">
                            Catatan aktivitas lihat, cetak, dan unduh dokumen {kelompok_aktif.nama} (internal maupun melalui tautan khusus).
                        </p>

                        <div className="mt-3 overflow-x-auto">
                            <table className="w-full text-left text-xs">
                                <thead>
                                    <tr className="border-border text-muted-foreground border-b text-[11px] font-semibold tracking-wider uppercase">
                                        <th className="pb-2">Waktu</th>
                                        <th className="pb-2">Dokumen</th>
                                        <th className="pb-2">Aksi</th>
                                        <th className="pb-2">Pengakses</th>
                                        <th className="pb-2">Alamat IP</th>
                                    </tr>
                                </thead>
                                <tbody className="divide-border divide-y">
                                    {log_terbaru.map((log) => (
                                        <tr key={log.id} className="h-9">
                                            <td className="text-muted-foreground py-2 tabular-nums">{log.waktu ?? '-'}</td>
                                            <td className="text-foreground py-2 font-medium">
                                                {log.dokumen_judul}
                                                {log.dokumen_versi ? ` (v${log.dokumen_versi})` : ''}
                                            </td>
                                            <td className="py-2 uppercase">{log.aksi}</td>
                                            <td className="text-muted-foreground py-2">{log.pelaku}</td>
                                            <td className="text-muted-foreground py-2 font-mono">{log.ip_address ?? '-'}</td>
                                        </tr>
                                    ))}
                                </tbody>
                            </table>
                        </div>
                    </section>
                )}
            </div>

            {/* Sheet Unggah / Edit / Versi Baru */}
            {akses.boleh_tulis && (
                <Sheet open={drawerTerbuka} onOpenChange={setDrawerTerbuka}>
                    <SheetContent className="w-full overflow-y-auto sm:max-w-[520px]">
                        <SheetHeader>
                            <SheetTitle>
                                {modeDrawer === 'edit'
                                    ? `Ubah Draf ${kelompok_aktif.nama}`
                                    : modeDrawer === 'revisi'
                                      ? `Buat Versi Revisi ${kelompok_aktif.nama}`
                                      : `Unggah Dokumen ${kelompok_aktif.nama}`}
                            </SheetTitle>
                            <SheetDescription>
                                {modeDrawer === 'revisi'
                                    ? 'Mengunggah versi revisi baru. Saat versi baru disahkan, versi sebelumnya otomatis dicabut.'
                                    : 'Unggah berkas PDF resmi (maksimal 20 MB). Dokumen hanya tampil untuk amil lintas modul dan Portal Pimpinan setelah berstatus Disahkan.'}
                            </SheetDescription>
                        </SheetHeader>

                        <form onSubmit={simpanDokumen} className="mt-5 space-y-4">
                            <div className="grid gap-3 sm:grid-cols-2">
                                <div className="space-y-1.5">
                                    <Label htmlFor="form-kategori">Kategori Dokumen (wajib)</Label>
                                    {kategoriTunggal ? (
                                        <div
                                            id="form-kategori"
                                            className="bg-surface-subtle border-border text-foreground flex h-9 w-full items-center rounded-md border px-3 text-sm font-medium"
                                        >
                                            {kategoriTunggal.nama}
                                        </div>
                                    ) : (
                                        <select
                                            id="form-kategori"
                                            value={form.data.kategori_dokumen_id}
                                            onChange={(e) => form.setData('kategori_dokumen_id', e.target.value)}
                                            required
                                            className="border-input bg-card text-foreground focus-visible:ring-ring flex h-9 w-full cursor-pointer rounded-md border px-3 text-sm focus-visible:ring-2 focus-visible:outline-hidden"
                                        >
                                            {daftar_kategori.map((k) => (
                                                <option key={k.id} value={k.id}>
                                                    {k.nama}
                                                </option>
                                            ))}
                                        </select>
                                    )}
                                    {form.errors.kategori_dokumen_id && (
                                        <p className="text-destructive text-xs">{form.errors.kategori_dokumen_id}</p>
                                    )}
                                </div>

                                <div className="space-y-1.5">
                                    <Label htmlFor="form-tahun">Tahun Dokumen (wajib)</Label>
                                    <Input
                                        id="form-tahun"
                                        type="number"
                                        min={2000}
                                        max={2100}
                                        value={form.data.tahun}
                                        onChange={(e) => form.setData('tahun', e.target.value)}
                                        className="h-9"
                                        required
                                    />
                                    {form.errors.tahun && <p className="text-destructive text-xs">{form.errors.tahun}</p>}
                                </div>
                            </div>

                            <div className="space-y-1.5">
                                <Label htmlFor="form-judul">Judul Dokumen (wajib)</Label>
                                <Input
                                    id="form-judul"
                                    value={form.data.judul}
                                    onChange={(e) => form.setData('judul', e.target.value)}
                                    placeholder={`Contoh: Dokumen ${kelompok_aktif.nama} Tahun 2026`}
                                    className="h-9"
                                    required
                                />
                                {form.errors.judul && <p className="text-destructive text-xs">{form.errors.judul}</p>}
                            </div>

                            <div className="grid gap-3 sm:grid-cols-2">
                                <div className="space-y-1.5">
                                    <Label htmlFor="form-nomor">Nomor Dokumen (opsional)</Label>
                                    <Input
                                        id="form-nomor"
                                        value={form.data.nomor}
                                        onChange={(e) => form.setData('nomor', e.target.value)}
                                        placeholder="SK / Nomor resmi"
                                        className="h-9"
                                    />
                                    {form.errors.nomor && <p className="text-destructive text-xs">{form.errors.nomor}</p>}
                                </div>

                                <div className="space-y-1.5">
                                    <Label htmlFor="form-tanggal-sah">Tanggal Pengesahan</Label>
                                    <DatePicker
                                        id="form-tanggal-sah"
                                        value={form.data.tanggal_pengesahan}
                                        onChange={(v) => form.setData('tanggal_pengesahan', v)}
                                    />
                                    {form.errors.tanggal_pengesahan && (
                                        <p className="text-destructive text-xs">{form.errors.tanggal_pengesahan}</p>
                                    )}
                                </div>
                            </div>

                            <div className="space-y-1.5">
                                <Label htmlFor="form-bidang">Bidang Terkait (opsional)</Label>
                                <select
                                    id="form-bidang"
                                    value={form.data.bidang_id}
                                    onChange={(e) => form.setData('bidang_id', e.target.value)}
                                    className="border-input bg-card text-foreground focus-visible:ring-ring flex h-9 w-full cursor-pointer rounded-md border px-3 text-sm focus-visible:ring-2 focus-visible:outline-hidden"
                                >
                                    <option value="">Lintas Lembaga / Bidang Perencanaan</option>
                                    {daftar_bidang.map((b) => (
                                        <option key={b.id} value={b.id}>
                                            {b.nama}
                                        </option>
                                    ))}
                                </select>
                            </div>

                            <div className="space-y-1.5">
                                <Label htmlFor="form-ringkasan">Ringkasan Singkat (opsional)</Label>
                                <textarea
                                    id="form-ringkasan"
                                    value={form.data.ringkasan}
                                    onChange={(e) => form.setData('ringkasan', e.target.value)}
                                    rows={3}
                                    placeholder="Ringkasan isi atau catatan revisi untuk pimpinan..."
                                    className="border-input bg-card placeholder:text-muted-foreground focus-visible:ring-ring flex min-h-20 w-full rounded-md border px-3 py-2 text-sm focus-visible:ring-2 focus-visible:outline-hidden"
                                />
                                {form.errors.ringkasan && <p className="text-destructive text-xs">{form.errors.ringkasan}</p>}
                            </div>

                            <UnggahBerkas
                                id="form-berkas-pdf"
                                label={modeDrawer === 'edit' ? 'Ganti Berkas PDF (opsional)' : 'Berkas Dokumen PDF'}
                                accept=".pdf"
                                maxSizeMb={20}
                                value={form.data.berkas}
                                onChange={(file) => form.setData('berkas', file)}
                                required={modeDrawer !== 'edit'}
                                error={form.errors.berkas}
                                progress={form.progress?.percentage ?? null}
                            />

                            {akses.boleh_sah && (
                                <div className="bg-surface-subtle border-border flex items-start gap-2.5 rounded-xl border p-3">
                                    <Checkbox
                                        id="form-sahkan-langsung"
                                        checked={form.data.sahkan_langsung}
                                        onCheckedChange={(checked) => form.setData('sahkan_langsung', Boolean(checked))}
                                    />
                                    <Label htmlFor="form-sahkan-langsung" className="cursor-pointer text-xs leading-4 font-normal">
                                        Langsung sahkan setelah disimpan agar tampil untuk seluruh amil dan Portal Pimpinan
                                        {modeDrawer === 'revisi' ? ' (versi lama otomatis dicabut).' : '.'}
                                    </Label>
                                </div>
                            )}

                            <SheetFooter className="pt-2">
                                <Button type="button" variant="outline" onClick={() => setDrawerTerbuka(false)}>
                                    Batal
                                </Button>
                                <Button type="submit" disabled={form.processing}>
                                    {form.processing ? 'Menyimpan...' : 'Simpan Dokumen'}
                                </Button>
                            </SheetFooter>
                        </form>
                    </SheetContent>
                </Sheet>
            )}

            {/* Konfirmasi Pengesahan */}
            {akses.boleh_sah && (
                <AlertDialog open={targetSahkan !== null} onOpenChange={(open) => !open && setTargetSahkan(null)}>
                    <AlertDialogContent>
                        <AlertDialogHeader>
                            <AlertDialogTitle>Sahkan Dokumen Arsip?</AlertDialogTitle>
                            <AlertDialogDescription>
                                Dokumen <strong>{targetSahkan?.judul}</strong> akan dikunci sebagai dokumen resmi berstatus{' '}
                                <strong>Disahkan</strong> dan langsung tersedia untuk seluruh amil serta Portal Pimpinan (PPID).
                                {targetSahkan?.induk_versi_id ? ' Versi sebelumnya akan otomatis ditandai Dicabut.' : ''}
                            </AlertDialogDescription>
                        </AlertDialogHeader>
                        <AlertDialogFooter>
                            <AlertDialogCancel>Batal</AlertDialogCancel>
                            <AlertDialogAction onClick={sahkanDokumen}>Sahkan Dokumen</AlertDialogAction>
                        </AlertDialogFooter>
                    </AlertDialogContent>
                </AlertDialog>
            )}

            {/* Konfirmasi Pencabutan */}
            {akses.boleh_sah && (
                <AlertDialog open={targetCabut !== null} onOpenChange={(open) => !open && setTargetCabut(null)}>
                    <AlertDialogContent>
                        <AlertDialogHeader>
                            <AlertDialogTitle>Cabut Dokumen Arsip?</AlertDialogTitle>
                            <AlertDialogDescription>
                                Dokumen <strong>{targetCabut?.judul}</strong> (v{targetCabut?.versi}) akan ditarik dari akses aktif. Arsip
                                lama tetap tersimpan sebagai riwayat audit.
                            </AlertDialogDescription>
                        </AlertDialogHeader>

                        <div className="space-y-1.5 py-2">
                            <Label htmlFor="alasan-cabut-dok">Alasan Pencabutan (wajib, min. 5 karakter)</Label>
                            <textarea
                                id="alasan-cabut-dok"
                                value={alasanCabut}
                                onChange={(e) => setAlasanCabut(e.target.value)}
                                rows={3}
                                placeholder="Tuliskan alasan pencabutan dokumen..."
                                className="border-input bg-card placeholder:text-muted-foreground focus-visible:ring-ring flex min-h-20 w-full rounded-md border px-3 py-2 text-sm focus-visible:ring-2 focus-visible:outline-hidden"
                            />
                        </div>

                        <AlertDialogFooter>
                            <AlertDialogCancel>Batal</AlertDialogCancel>
                            <AlertDialogAction
                                onClick={cabutDokumen}
                                disabled={alasanCabut.trim().length < 5}
                                className="bg-destructive hover:bg-destructive/90 text-white"
                            >
                                Cabut Dokumen
                            </AlertDialogAction>
                        </AlertDialogFooter>
                    </AlertDialogContent>
                </AlertDialog>
            )}

            {/* Modal Pratinjau PDF */}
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
        </AppLayout>
    );
}
