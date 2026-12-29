import { BkuBulkBar } from '@/components/pkp/bku/bku-bulk-bar';
import { formatInputRibuan, formatRpBulat, hariIniLokal, parseInputRibuan } from '@/components/pkp/bku/bku-helpers';
import { BkuPagination, type PaginationMeta } from '@/components/pkp/bku/bku-pagination';
import { EmptyState, InputCari, NominalRupiah } from '@/components/app';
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
import { Checkbox } from '@/components/ui/checkbox';
import { Dialog, DialogContent, DialogDescription, DialogFooter, DialogHeader, DialogTitle } from '@/components/ui/dialog';
import { DropdownMenu, DropdownMenuContent, DropdownMenuItem, DropdownMenuTrigger } from '@/components/ui/dropdown-menu';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { useDebouncedValue } from '@/hooks/use-debounce';
import AppLayout from '@/layouts/app-layout';
import { formatAngka } from '@/lib/format';
import { type BreadcrumbItem } from '@/types';
import { Head, router, useForm } from '@inertiajs/react';
import {
    FileSpreadsheet,
    FileText,
    Filter,
    MoreHorizontal,
    Pencil,
    Plus,
    Printer,
    Trash2,
    TrendingDown,
    TrendingUp,
    Wallet,
} from 'lucide-react';
import * as React from 'react';

interface MateraiRow {
    id: number;
    tanggal: string;
    tanggal_label: string;
    uraian: string;
    pihak: string;
    jumlah_lembar: number;
    harga_satuan: number;
    total: number;
    keterangan: string;
}

interface Props {
    tipe: 'debit' | 'kredit';
    ringkasan: {
        total_nominal: number;
        total_lembar: number;
        saldo_rp: number;
        saldo_lembar: number;
    };
    items: MateraiRow[];
    pagination: PaginationMeta;
    filter: {
        search: string;
        dari: string;
        sampai: string;
        bulan: string;
        per_page: number;
    };
    akses: {
        boleh_kelola: boolean;
    };
}

export default function BkuMateraiIndex({ tipe, ringkasan, items, pagination, filter, akses }: Props) {
    const adalahKredit = tipe === 'kredit';
    const judul = adalahKredit ? 'Kredit Materai' : 'Debit Materai';
    const labelPihak = adalahKredit ? 'Pemohon' : 'Sumber';
    const baseUrl = `/pkp/keuangan/materai/${tipe}`;

    const breadcrumbs: BreadcrumbItem[] = [
        { title: 'PKP', href: '/pkp' },
        { title: 'Keuangan', href: '/pkp/keuangan' },
        { title: judul, href: baseUrl },
    ];

    const [search, setSearch] = React.useState(filter.search ?? '');
    const debouncedSearch = useDebouncedValue(search, 500);
    const firstRender = React.useRef(true);

    const [filterOpen, setFilterOpen] = React.useState(false);
    const [dari, setDari] = React.useState(filter.dari ?? '');
    const [sampai, setSampai] = React.useState(filter.sampai ?? '');
    const [bulan, setBulan] = React.useState(filter.bulan ?? '');

    const [selectedIds, setSelectedIds] = React.useState<number[]>([]);
    const [modalOpen, setModalOpen] = React.useState(false);
    const [hapusOpen, setHapusOpen] = React.useState(false);
    const [hargaDisplay, setHargaDisplay] = React.useState('10.000');

    const form = useForm({
        id: '' as string | number,
        tanggal: hariIniLokal(),
        sumber: '',
        pemohon: '',
        uraian: '',
        jumlah_lembar: 1,
        harga_satuan: 10000,
        keterangan: '',
    });

    const jumlahFilterAktif = (filter.dari || filter.sampai ? 1 : 0) + (filter.bulan ? 1 : 0);

    const navigasiFilter = React.useCallback(
        (override: Partial<{ search: string; dari: string; sampai: string; bulan: string; page: number; per_page: number }> = {}) => {
            const q: Record<string, string | number> = {
                per_page: override.per_page ?? filter.per_page,
            };
            const s = override.search !== undefined ? override.search : debouncedSearch;
            const d1 = override.dari !== undefined ? override.dari : dari;
            const d2 = override.sampai !== undefined ? override.sampai : sampai;
            const b = override.bulan !== undefined ? override.bulan : bulan;
            if (s.trim()) q.search = s.trim();
            if (d1) q.dari = d1;
            if (d2) q.sampai = d2;
            if (b) q.bulan = b;
            if (override.page && override.page > 1) q.page = override.page;

            router.get(baseUrl, q, { preserveState: true, preserveScroll: true, replace: true });
        },
        [baseUrl, debouncedSearch, dari, sampai, bulan, filter.per_page],
    );

    React.useEffect(() => {
        if (firstRender.current) {
            firstRender.current = false;
            return;
        }
        navigasiFilter({ search: debouncedSearch, page: 1 });
        // eslint-disable-next-line react-hooks/exhaustive-deps
    }, [debouncedSearch]);

    React.useEffect(() => {
        setSelectedIds([]);
    }, [items]);

    const queryEkspor = React.useMemo(() => {
        const p = new URLSearchParams();
        if (filter.search) p.set('search', filter.search);
        if (filter.dari) p.set('dari', filter.dari);
        if (filter.sampai) p.set('sampai', filter.sampai);
        if (filter.bulan) p.set('bulan', filter.bulan);
        return p.toString();
    }, [filter]);

    const totalTerpilih = React.useMemo(
        () => items.filter((r) => selectedIds.includes(r.id)).reduce((acc, r) => acc + r.total, 0),
        [items, selectedIds],
    );

    const semuaTerpilih = items.length > 0 && selectedIds.length === items.length;
    const sebagianTerpilih = selectedIds.length > 0 && selectedIds.length < items.length;

    const bukaTambah = () => {
        form.clearErrors();
        form.setData({
            id: '',
            tanggal: hariIniLokal(),
            sumber: '',
            pemohon: '',
            uraian: '',
            jumlah_lembar: 1,
            harga_satuan: 10000,
            keterangan: '',
        });
        setHargaDisplay('10.000');
        setModalOpen(true);
    };

    const bukaUbah = (row: MateraiRow) => {
        if (!akses.boleh_kelola) return;
        form.clearErrors();
        form.setData({
            id: row.id,
            tanggal: row.tanggal || hariIniLokal(),
            sumber: adalahKredit ? '' : row.pihak,
            pemohon: adalahKredit ? row.pihak : '',
            uraian: row.uraian,
            jumlah_lembar: row.jumlah_lembar,
            harga_satuan: row.harga_satuan,
            keterangan: row.keterangan || '',
        });
        setHargaDisplay(formatInputRibuan(String(row.harga_satuan)));
        setModalOpen(true);
    };

    const submitForm = (e: React.FormEvent) => {
        e.preventDefault();
        form.post(baseUrl, {
            preserveScroll: true,
            onSuccess: () => {
                setModalOpen(false);
                setSelectedIds([]);
            },
        });
    };

    const konfirmasiHapus = () => {
        router.delete(`${baseUrl}/massal`, {
            data: { ids: selectedIds },
            preserveScroll: true,
            onSuccess: () => {
                setHapusOpen(false);
                setSelectedIds([]);
            },
        });
    };

    const totalHitungForm = (Number(form.data.jumlah_lembar) || 0) * (Number(form.data.harga_satuan) || 0);

    return (
        <AppLayout breadcrumbs={breadcrumbs}>
            <Head title={judul} />

            <div className="mx-auto flex w-full max-w-[1200px] flex-1 flex-col gap-4 p-4 sm:p-6">
                {/* HEADER */}
                <div className="flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <h1 className="font-display text-foreground text-xl font-semibold tracking-tight sm:text-[22px]">{judul}</h1>
                        <p className="text-muted-foreground mt-0.5 text-sm">
                            {adalahKredit
                                ? 'Catatan seluruh pengeluaran dan pemakaian materai.'
                                : 'Catatan seluruh pemasukan dan pembelian stok materai.'}
                        </p>
                    </div>

                    <div className="flex flex-wrap items-center gap-2">
                        <DropdownMenu>
                            <DropdownMenuTrigger asChild>
                                <Button type="button" variant="outline" className="h-10 gap-1.5 sm:h-9">
                                    <MoreHorizontal className="h-4 w-4" aria-hidden="true" />
                                    <span>Lainnya</span>
                                </Button>
                            </DropdownMenuTrigger>
                            <DropdownMenuContent align="end" className="w-44">
                                <DropdownMenuItem asChild>
                                    <a href={`${baseUrl}/cetak${queryEkspor ? `?${queryEkspor}` : ''}`} target="_blank" rel="noreferrer">
                                        <Printer className="h-4 w-4" aria-hidden="true" />
                                        <span>Cetak PDF</span>
                                    </a>
                                </DropdownMenuItem>
                                <DropdownMenuItem asChild>
                                    <a href={`${baseUrl}/excel${queryEkspor ? `?${queryEkspor}` : ''}`}>
                                        <FileSpreadsheet className="h-4 w-4" aria-hidden="true" />
                                        <span>Ekspor Excel</span>
                                    </a>
                                </DropdownMenuItem>
                            </DropdownMenuContent>
                        </DropdownMenu>

                        {akses.boleh_kelola && (
                            <Button type="button" className="h-10 gap-1.5 sm:h-9" onClick={bukaTambah}>
                                <Plus className="h-4 w-4" aria-hidden="true" />
                                <span>Tambah Data</span>
                            </Button>
                        )}
                    </div>
                </div>

                {/* 3 KARTU STATISTIK (persis pemasukan_materai & pengeluaran_materai) */}
                <div className="grid grid-cols-1 gap-4 md:grid-cols-3">
                    <div className="bg-card border-border flex items-start gap-3.5 rounded-2xl border p-4 shadow-xs">
                        <span
                            className={`inline-flex h-10 w-10 shrink-0 items-center justify-center rounded-xl ${
                                adalahKredit ? 'bg-destructive-soft text-destructive' : 'bg-success-soft text-success'
                            }`}
                        >
                            {adalahKredit ? <TrendingDown className="h-5 w-5" aria-hidden="true" /> : <TrendingUp className="h-5 w-5" aria-hidden="true" />}
                        </span>
                        <div className="min-w-0">
                            <p className="text-muted-foreground text-xs font-medium">Total {judul}</p>
                            <div className="mt-1">
                                <NominalRupiah nilai={ringkasan.total_nominal} varian="kpi" />
                            </div>
                            <p className="text-muted-foreground mt-1 text-xs">{formatAngka(pagination.total)} transaksi sesuai filter</p>
                        </div>
                    </div>

                    <div className="bg-card border-border flex items-start gap-3.5 rounded-2xl border p-4 shadow-xs">
                        <span className="bg-info-soft text-info inline-flex h-10 w-10 shrink-0 items-center justify-center rounded-xl">
                            <FileText className="h-5 w-5" aria-hidden="true" />
                        </span>
                        <div className="min-w-0">
                            <p className="text-muted-foreground text-xs font-medium">Total Lembar Materai</p>
                            <p className="text-foreground mt-1 text-2xl leading-8 font-semibold tabular-nums">
                                {formatAngka(ringkasan.total_lembar)} <span className="text-muted-foreground text-sm font-medium">lembar</span>
                            </p>
                            <p className="text-muted-foreground mt-1 text-xs">Sesuai filter aktif</p>
                        </div>
                    </div>

                    <div className="bg-card border-border flex items-start gap-3.5 rounded-2xl border p-4 shadow-xs">
                        <span className="bg-success-soft text-success inline-flex h-10 w-10 shrink-0 items-center justify-center rounded-xl">
                            <Wallet className="h-5 w-5" aria-hidden="true" />
                        </span>
                        <div className="min-w-0">
                            <p className="text-muted-foreground text-xs font-medium">Saldo Materai</p>
                            <div className="mt-1">
                                <NominalRupiah
                                    nilai={ringkasan.saldo_rp}
                                    varian="kpi"
                                    className={ringkasan.saldo_rp < 0 ? 'text-destructive' : 'text-foreground'}
                                />
                            </div>
                            <p className="text-muted-foreground mt-1 text-xs tabular-nums">
                                Sisa {formatAngka(ringkasan.saldo_lembar)} lembar (debit dikurangi kredit)
                            </p>
                        </div>
                    </div>
                </div>

                {/* PANEL DAFTAR */}
                <section className="bg-card border-border overflow-hidden rounded-2xl border shadow-xs">
                    <div className="border-border flex flex-wrap items-center justify-between gap-3 border-b px-4 py-3.5">
                        <div className="flex items-center gap-2">
                            <h2 className="text-foreground text-sm font-semibold">Daftar {judul}</h2>
                            <span className="bg-surface-subtle text-muted-foreground rounded-full px-2.5 py-0.5 text-xs font-semibold tabular-nums">
                                {formatAngka(pagination.total)} data
                            </span>
                        </div>

                        <div className="relative flex flex-wrap items-center gap-2">
                            <div className="w-full sm:w-56">
                                <InputCari
                                    value={search}
                                    onChange={setSearch}
                                    placeholder={adalahKredit ? 'Cari uraian, pemohon...' : 'Cari uraian, sumber...'}
                                />
                            </div>

                            <div className="relative">
                                <Button
                                    type="button"
                                    variant="outline"
                                    size="sm"
                                    className="h-9 gap-1.5"
                                    onClick={() => setFilterOpen((o) => !o)}
                                    aria-expanded={filterOpen}
                                >
                                    <Filter className="h-3.5 w-3.5" aria-hidden="true" />
                                    <span>Filter</span>
                                    {jumlahFilterAktif > 0 && (
                                        <span className="bg-primary text-primary-foreground rounded-full px-1.5 py-0.2 text-[10px] font-semibold">
                                            {jumlahFilterAktif}
                                        </span>
                                    )}
                                </Button>

                                {filterOpen && (
                                    <div className="bg-popover border-border absolute right-0 z-30 mt-2 w-80 space-y-3 rounded-xl border p-4 shadow-lg">
                                        <div className="grid grid-cols-2 gap-2.5">
                                            <div className="space-y-1">
                                                <Label htmlFor="mt-dari" className="text-xs">
                                                    Dari tanggal
                                                </Label>
                                                <Input id="mt-dari" type="date" value={dari} onChange={(e) => setDari(e.target.value)} className="h-8 text-xs" />
                                            </div>
                                            <div className="space-y-1">
                                                <Label htmlFor="mt-sampai" className="text-xs">
                                                    Sampai tanggal
                                                </Label>
                                                <Input id="mt-sampai" type="date" value={sampai} onChange={(e) => setSampai(e.target.value)} className="h-8 text-xs" />
                                            </div>
                                        </div>

                                        <div className="space-y-1">
                                            <Label htmlFor="mt-bulan" className="text-xs">
                                                Bulan
                                            </Label>
                                            <Input id="mt-bulan" type="month" value={bulan} onChange={(e) => setBulan(e.target.value)} className="h-8 text-xs" />
                                        </div>

                                        <div className="flex items-center justify-end gap-2 pt-1">
                                            <Button
                                                type="button"
                                                variant="outline"
                                                size="sm"
                                                className="h-8 text-xs"
                                                onClick={() => {
                                                    setDari('');
                                                    setSampai('');
                                                    setBulan('');
                                                    setFilterOpen(false);
                                                    navigasiFilter({ dari: '', sampai: '', bulan: '', page: 1 });
                                                }}
                                            >
                                                Reset
                                            </Button>
                                            <Button
                                                type="button"
                                                size="sm"
                                                className="h-8 text-xs"
                                                onClick={() => {
                                                    setFilterOpen(false);
                                                    navigasiFilter({ dari, sampai, bulan, page: 1 });
                                                }}
                                            >
                                                Terapkan
                                            </Button>
                                        </div>
                                    </div>
                                )}
                            </div>
                        </div>
                    </div>

                    <BkuBulkBar count={selectedIds.length} totalNominal={totalTerpilih} onCancel={() => setSelectedIds([])}>
                        {akses.boleh_kelola && selectedIds.length === 1 && (
                            <Button
                                type="button"
                                size="sm"
                                variant="secondary"
                                className="h-9 gap-1 sm:h-8"
                                onClick={() => {
                                    const row = items.find((r) => r.id === selectedIds[0]);
                                    if (row) bukaUbah(row);
                                }}
                            >
                                <Pencil className="h-3.5 w-3.5" aria-hidden="true" />
                                <span>Ubah</span>
                            </Button>
                        )}
                        <Button
                            type="button"
                            size="sm"
                            variant="secondary"
                            className="h-9 gap-1 sm:h-8"
                            onClick={() => window.open(`${baseUrl}/cetak?ids=${selectedIds.join(',')}`, '_blank')}
                        >
                            <Printer className="h-3.5 w-3.5" aria-hidden="true" />
                            <span>Cetak Terpilih</span>
                        </Button>
                        {akses.boleh_kelola && (
                            <Button type="button" size="sm" variant="destructive" className="h-9 gap-1 sm:h-8" onClick={() => setHapusOpen(true)}>
                                <Trash2 className="h-3.5 w-3.5" aria-hidden="true" />
                                <span>Hapus</span>
                            </Button>
                        )}
                    </BkuBulkBar>

                    {items.length === 0 ? (
                        <div className="p-6">
                            <EmptyState
                                title={`Belum ada data ${judul.toLowerCase()}`}
                                description="Tambahkan data materai untuk mencatat penambahan atau pemakaian stok."
                                actionLabel={akses.boleh_kelola ? 'Tambah Data' : undefined}
                                onAction={akses.boleh_kelola ? bukaTambah : undefined}
                            />
                        </div>
                    ) : (
                        <>
                            <div className="max-h-[68vh] overflow-auto">
                                <table className="w-full min-w-[680px] border-collapse text-sm">
                                    <thead className="bg-surface-subtle sticky top-0 z-10">
                                        <tr className="border-border text-muted-foreground border-b text-left text-[11px] font-semibold tracking-wider uppercase">
                                            <th className="w-10 px-3.5 py-3">
                                                <Checkbox
                                                    aria-label="Pilih semua baris"
                                                    checked={semuaTerpilih ? true : sebagianTerpilih ? 'indeterminate' : false}
                                                    onCheckedChange={(v) => setSelectedIds(v ? items.map((r) => r.id) : [])}
                                                />
                                            </th>
                                            <th className="w-28 px-3 py-3">Tanggal</th>
                                            <th className="px-3 py-3">Uraian</th>
                                            <th className="w-24 px-3 py-3 text-center">Lembar</th>
                                            <th className="w-32 px-3 py-3 text-right">Harga Satuan</th>
                                            <th className="w-36 px-3.5 py-3 text-right">Total</th>
                                        </tr>
                                    </thead>
                                    <tbody className="divide-border divide-y">
                                        {items.map((row) => {
                                            const checked = selectedIds.includes(row.id);
                                            return (
                                                <tr
                                                    key={row.id}
                                                    onClick={() => bukaUbah(row)}
                                                    className={`hover:bg-surface-subtle transition-colors ${akses.boleh_kelola ? 'cursor-pointer' : ''} ${checked ? 'bg-primary-soft/50' : ''}`}
                                                >
                                                    <td className="px-3.5 py-3" onClick={(e) => e.stopPropagation()}>
                                                        <Checkbox
                                                            aria-label={`Pilih ${row.uraian}`}
                                                            checked={checked}
                                                            onCheckedChange={(v) =>
                                                                setSelectedIds((prev) => (v ? [...prev, row.id] : prev.filter((x) => x !== row.id)))
                                                            }
                                                        />
                                                    </td>
                                                    <td className="text-muted-foreground px-3 py-3 text-xs whitespace-nowrap tabular-nums">
                                                        {row.tanggal_label}
                                                    </td>
                                                    <td className="px-3 py-3">
                                                        <p className="text-foreground font-medium">{row.uraian}</p>
                                                        {row.pihak && (
                                                            <p className="text-muted-foreground mt-0.5 text-xs">
                                                                {labelPihak}: {row.pihak}
                                                            </p>
                                                        )}
                                                    </td>
                                                    <td className="text-foreground px-3 py-3 text-center text-xs font-medium tabular-nums">
                                                        {formatAngka(row.jumlah_lembar)}
                                                    </td>
                                                    <td className="text-muted-foreground px-3 py-3 text-right text-xs whitespace-nowrap tabular-nums">
                                                        {formatRpBulat(row.harga_satuan)}
                                                    </td>
                                                    <td
                                                        className={`px-3.5 py-3 text-right text-xs font-semibold whitespace-nowrap tabular-nums ${
                                                            adalahKredit ? 'text-destructive' : 'text-success'
                                                        }`}
                                                    >
                                                        {formatRpBulat(row.total)}
                                                    </td>
                                                </tr>
                                            );
                                        })}
                                    </tbody>
                                </table>
                            </div>

                            <BkuPagination
                                meta={pagination}
                                perPageOptions={[10, 20, 50, 100]}
                                onPageChange={(p) => navigasiFilter({ page: p })}
                                onPerPageChange={(pp) => navigasiFilter({ per_page: pp, page: 1 })}
                            />
                        </>
                    )}
                </section>
            </div>

            {/* MODAL FORM MATERAI */}
            <Dialog open={modalOpen} onOpenChange={setModalOpen}>
                <DialogContent className="sm:max-w-[580px]">
                    <form onSubmit={submitForm} className="space-y-4">
                        <DialogHeader>
                            <DialogTitle>{form.data.id ? `Ubah ${judul}` : `Tambah ${judul}`}</DialogTitle>
                            <DialogDescription>Total nominal dihitung otomatis dari jumlah lembar dikali harga satuan.</DialogDescription>
                        </DialogHeader>

                        <div className="grid grid-cols-1 gap-3.5 sm:grid-cols-2">
                            <div className="space-y-1.5">
                                <Label htmlFor="mt-tanggal">
                                    Tanggal <span className="text-destructive">*</span>
                                </Label>
                                <Input
                                    id="mt-tanggal"
                                    type="date"
                                    required
                                    value={form.data.tanggal}
                                    onChange={(e) => form.setData('tanggal', e.target.value)}
                                />
                            </div>

                            <div className="space-y-1.5">
                                <Label htmlFor="mt-pihak">{labelPihak}</Label>
                                <Input
                                    id="mt-pihak"
                                    placeholder={adalahKredit ? 'Nama pemohon atau bagian' : 'Sumber pembelian atau kas'}
                                    value={adalahKredit ? form.data.pemohon : form.data.sumber}
                                    onChange={(e) => form.setData(adalahKredit ? 'pemohon' : 'sumber', e.target.value)}
                                />
                            </div>

                            <div className="space-y-1.5 sm:col-span-2">
                                <Label htmlFor="mt-uraian">
                                    Uraian <span className="text-destructive">*</span>
                                </Label>
                                <textarea
                                    id="mt-uraian"
                                    required
                                    rows={2}
                                    placeholder={adalahKredit ? 'Keperluan penggunaan materai' : 'Rincian pembelian materai'}
                                    value={form.data.uraian}
                                    onChange={(e) => form.setData('uraian', e.target.value)}
                                    className="border-input bg-background ring-offset-background placeholder:text-muted-foreground focus-visible:ring-ring flex w-full rounded-md border px-3 py-2 text-sm focus-visible:ring-2 focus-visible:outline-hidden"
                                />
                                {form.errors.uraian && <p className="text-destructive text-xs">{form.errors.uraian}</p>}
                            </div>

                            <div className="space-y-1.5">
                                <Label htmlFor="mt-lembar">
                                    Jumlah Lembar <span className="text-destructive">*</span>
                                </Label>
                                <Input
                                    id="mt-lembar"
                                    type="number"
                                    min={1}
                                    required
                                    value={form.data.jumlah_lembar}
                                    onChange={(e) => form.setData('jumlah_lembar', Math.max(0, parseInt(e.target.value || '0', 10)))}
                                    className="tabular-nums"
                                />
                            </div>

                            <div className="space-y-1.5">
                                <Label htmlFor="mt-harga">
                                    Harga Satuan (Rp) <span className="text-destructive">*</span>
                                </Label>
                                <Input
                                    id="mt-harga"
                                    inputMode="numeric"
                                    required
                                    value={hargaDisplay}
                                    onChange={(e) => {
                                        const fmt = formatInputRibuan(e.target.value);
                                        setHargaDisplay(fmt);
                                        form.setData('harga_satuan', parseInputRibuan(fmt));
                                    }}
                                    className="tabular-nums"
                                />
                            </div>

                            <div className="space-y-1.5 sm:col-span-2">
                                <Label htmlFor="mt-total">Total (otomatis)</Label>
                                <Input id="mt-total" readOnly value={formatRpBulat(totalHitungForm)} className="bg-surface-subtle font-semibold tabular-nums" />
                            </div>

                            <div className="space-y-1.5 sm:col-span-2">
                                <Label htmlFor="mt-ket">Keterangan</Label>
                                <textarea
                                    id="mt-ket"
                                    rows={2}
                                    placeholder="Catatan tambahan (opsional)"
                                    value={form.data.keterangan}
                                    onChange={(e) => form.setData('keterangan', e.target.value)}
                                    className="border-input bg-background ring-offset-background placeholder:text-muted-foreground focus-visible:ring-ring flex w-full rounded-md border px-3 py-2 text-sm focus-visible:ring-2 focus-visible:outline-hidden"
                                />
                            </div>
                        </div>

                        <DialogFooter>
                            <Button type="button" variant="outline" onClick={() => setModalOpen(false)}>
                                Batal
                            </Button>
                            <Button type="submit" disabled={form.processing}>
                                {form.processing ? 'Menyimpan...' : 'Simpan'}
                            </Button>
                        </DialogFooter>
                    </form>
                </DialogContent>
            </Dialog>

            {/* KONFIRMASI HAPUS */}
            <AlertDialog open={hapusOpen} onOpenChange={setHapusOpen}>
                <AlertDialogContent>
                    <AlertDialogHeader>
                        <AlertDialogTitle>Hapus {selectedIds.length} data materai?</AlertDialogTitle>
                        <AlertDialogDescription>Saldo stok materai akan otomatis disesuaikan setelah data dihapus.</AlertDialogDescription>
                    </AlertDialogHeader>
                    <AlertDialogFooter>
                        <AlertDialogCancel>Batal</AlertDialogCancel>
                        <AlertDialogAction onClick={konfirmasiHapus} className="bg-destructive text-destructive-foreground hover:bg-destructive/90">
                            Hapus Data
                        </AlertDialogAction>
                    </AlertDialogFooter>
                </AlertDialogContent>
            </AlertDialog>
        </AppLayout>
    );
}
