import { BkuBulkBar } from '@/components/pkp/bku/bku-bulk-bar';
import {
    badgeJenisDanaClass,
    formatBankLabel,
    formatInputRibuan,
    formatRpBulat,
    hariIniLokal,
    parseInputRibuan,
    splitBank,
} from '@/components/pkp/bku/bku-helpers';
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
import { Combobox } from '@/components/ui/combobox';
import { Dialog, DialogContent, DialogDescription, DialogFooter, DialogHeader, DialogTitle } from '@/components/ui/dialog';
import { DropdownMenu, DropdownMenuContent, DropdownMenuItem, DropdownMenuTrigger } from '@/components/ui/dropdown-menu';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';
import { useDebouncedValue } from '@/hooks/use-debounce';
import AppLayout from '@/layouts/app-layout';
import { formatAngka } from '@/lib/format';
import { type BreadcrumbItem } from '@/types';
import { Head, router, useForm } from '@inertiajs/react';
import { ArrowDownLeft, Calendar, Download, FileSpreadsheet, MoreHorizontal, Pencil, Plus, Printer, Trash2, Upload, Wallet, X } from 'lucide-react';
import * as React from 'react';

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'PKP', href: '/pkp' },
    { title: 'Keuangan', href: '/pkp/keuangan' },
    { title: 'Debit (Masuk)', href: '/pkp/keuangan/debit' },
];

interface DebitRow {
    id: number;
    tanggal: string;
    tanggal_label: string;
    nama: string;
    nama_bank: string;
    uraian: string;
    debit: number;
    jenis_dana: string;
    keterangan: string;
    pencairan_id: number | null;
}

interface Props {
    ringkasan: {
        total_debit: number;
        jumlah_transaksi: number;
    };
    items: DebitRow[];
    pagination: PaginationMeta;
    filter: {
        search: string;
        date: string;
        per_page: number;
    };
    opsi: {
        bank: string[];
        jenis_dana: string[];
    };
    akses: {
        boleh_kelola: boolean;
    };
}

export default function BkuDebitIndex({ ringkasan, items, pagination, filter, opsi, akses }: Props) {
    const [search, setSearch] = React.useState(filter.search ?? '');
    const [date, setDate] = React.useState(filter.date ?? '');
    const debouncedSearch = useDebouncedValue(search, 500);
    const firstRender = React.useRef(true);

    const [selectedIds, setSelectedIds] = React.useState<number[]>([]);
    const [modalOpen, setModalOpen] = React.useState(false);
    const [importOpen, setImportOpen] = React.useState(false);
    const [hapusDialogOpen, setHapusDialogOpen] = React.useState(false);
    const [debitDisplay, setDebitDisplay] = React.useState('');

    // Preview CSV client-side (5 baris pertama)
    const [csvFile, setCsvFile] = React.useState<File | null>(null);
    const [csvPreview, setCsvPreview] = React.useState<string[][]>([]);
    const [csvTotalRows, setCsvTotalRows] = React.useState(0);
    const [imporProses, setImporProses] = React.useState(false);

    const form = useForm({
        id: '' as string | number,
        tanggal: hariIniLokal(),
        nama: '',
        nama_bank: '',
        uraian: '',
        debit: 0,
        jenis_dana: 'Dana Infaq',
        keterangan: '',
    });

    const navigasiFilter = React.useCallback(
        (override: Partial<{ search: string; date: string; page: number; per_page: number }> = {}) => {
            const q: Record<string, string | number> = {
                per_page: override.per_page ?? filter.per_page,
            };
            const s = override.search !== undefined ? override.search : debouncedSearch;
            const d = override.date !== undefined ? override.date : date;
            if (s.trim()) q.search = s.trim();
            if (d) q.date = d;
            if (override.page && override.page > 1) q.page = override.page;

            router.get('/pkp/keuangan/debit', q, {
                preserveState: true,
                preserveScroll: true,
                replace: true,
            });
        },
        [debouncedSearch, date, filter.per_page],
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
        const params = new URLSearchParams();
        if (filter.search) params.set('search', filter.search);
        if (filter.date) params.set('date', filter.date);
        return params.toString();
    }, [filter.search, filter.date]);

    const bankOptions = React.useMemo(() => {
        const daftar = [...opsi.bank];
        if (form.data.nama_bank && !daftar.includes(form.data.nama_bank)) {
            daftar.unshift(form.data.nama_bank);
        }
        return [
            { value: '', label: 'Tanpa Bank (Tunai / Lainnya)' },
            ...daftar.map((b) => ({ value: b, label: formatBankLabel(b) })),
        ];
    }, [opsi.bank, form.data.nama_bank]);

    const semuaTerpilih = items.length > 0 && selectedIds.length === items.length;
    const sebagianTerpilih = selectedIds.length > 0 && selectedIds.length < items.length;
    const totalNominalTerpilih = React.useMemo(
        () => items.filter((r) => selectedIds.includes(r.id)).reduce((acc, r) => acc + r.debit, 0),
        [items, selectedIds],
    );

    const toggleSemua = (checked: boolean) => {
        setSelectedIds(checked ? items.map((r) => r.id) : []);
    };

    const toggleBaris = (id: number, checked: boolean) => {
        setSelectedIds((prev) => (checked ? [...prev, id] : prev.filter((x) => x !== id)));
    };

    const bukaTambah = () => {
        form.reset();
        form.clearErrors();
        form.setData({
            id: '',
            tanggal: hariIniLokal(),
            nama: '',
            nama_bank: '',
            uraian: '',
            debit: 0,
            jenis_dana: 'Dana Infaq',
            keterangan: '',
        });
        setDebitDisplay('');
        setModalOpen(true);
    };

    const bukaUbah = (row: DebitRow) => {
        form.clearErrors();
        form.setData({
            id: row.id,
            tanggal: row.tanggal || hariIniLokal(),
            nama: row.nama,
            nama_bank: row.nama_bank || '',
            uraian: row.uraian,
            debit: row.debit,
            jenis_dana: row.jenis_dana || 'Dana Infaq',
            keterangan: row.keterangan || '',
        });
        setDebitDisplay(row.debit > 0 ? formatInputRibuan(String(row.debit)) : '');
        setModalOpen(true);
    };

    const submitForm = (e: React.FormEvent) => {
        e.preventDefault();
        form.post('/pkp/keuangan/debit', {
            preserveScroll: true,
            onSuccess: () => {
                setModalOpen(false);
                setSelectedIds([]);
            },
        });
    };

    const konfirmasiHapus = () => {
        router.delete('/pkp/keuangan/debit/massal', {
            data: { ids: selectedIds },
            preserveScroll: true,
            onSuccess: () => {
                setHapusDialogOpen(false);
                setSelectedIds([]);
            },
        });
    };

    const pilihFileCsv = (file: File | null) => {
        setCsvFile(file);
        setCsvPreview([]);
        setCsvTotalRows(0);
        if (!file) return;

        const reader = new FileReader();
        reader.onload = () => {
            const text = String(reader.result || '').replace(/^\uFEFF/, '');
            const lines = text.split(/\r?\n/).filter((l) => l.trim().length > 0);
            if (lines.length <= 1) return;
            setCsvTotalRows(lines.length - 1);
            const parsed = lines.slice(0, 6).map((line) => line.split(',').map((cell) => cell.replace(/^"|"$/g, '').trim()));
            setCsvPreview(parsed);
        };
        reader.readAsText(file);
    };

    const submitImpor = (e: React.FormEvent) => {
        e.preventDefault();
        if (!csvFile) return;
        setImporProses(true);
        router.post(
            '/pkp/keuangan/debit/impor',
            { file: csvFile },
            {
                forceFormData: true,
                preserveScroll: true,
                onFinish: () => setImporProses(false),
                onSuccess: () => {
                    setImportOpen(false);
                    setCsvFile(null);
                    setCsvPreview([]);
                },
            },
        );
    };

    return (
        <AppLayout breadcrumbs={breadcrumbs}>
            <Head title="Transaksi Debit" />

            <div className="mx-auto flex w-full max-w-[1400px] flex-1 flex-col gap-4 p-4 sm:p-6">
                {/* HEADER (persis debit.php) */}
                <div className="flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <h1 className="font-display text-foreground text-xl font-semibold tracking-tight sm:text-[22px]">Transaksi Debit</h1>
                        <p className="text-muted-foreground mt-0.5 text-sm">Catatan seluruh dana masuk BAZNAS Kabupaten Cianjur.</p>
                    </div>
                    <div className="flex flex-wrap items-center gap-2">
                        <DropdownMenu>
                            <DropdownMenuTrigger asChild>
                                <Button type="button" variant="outline" className="h-10 gap-1.5 sm:h-9">
                                    <MoreHorizontal className="h-4 w-4" aria-hidden="true" />
                                    <span>Lainnya</span>
                                </Button>
                            </DropdownMenuTrigger>
                            <DropdownMenuContent align="end" className="w-48">
                                <DropdownMenuItem asChild>
                                    <a href={`/pkp/keuangan/debit/cetak${queryEkspor ? `?${queryEkspor}` : ''}`} target="_blank" rel="noreferrer">
                                        <Printer className="h-4 w-4" aria-hidden="true" />
                                        <span>Cetak PDF</span>
                                    </a>
                                </DropdownMenuItem>
                                <DropdownMenuItem asChild>
                                    <a href={`/pkp/keuangan/debit/excel${queryEkspor ? `?${queryEkspor}` : ''}`}>
                                        <FileSpreadsheet className="h-4 w-4" aria-hidden="true" />
                                        <span>Ekspor Excel</span>
                                    </a>
                                </DropdownMenuItem>
                                {akses.boleh_kelola && (
                                    <DropdownMenuItem onSelect={() => setImportOpen(true)}>
                                        <Upload className="h-4 w-4" aria-hidden="true" />
                                        <span>Impor CSV</span>
                                    </DropdownMenuItem>
                                )}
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

                {/* 2 KARTU STATISTIK GLOBAL */}
                <div className="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div className="bg-card border-border flex items-start gap-3.5 rounded-2xl border p-4 shadow-xs">
                        <span className="bg-success-soft text-success inline-flex h-10 w-10 shrink-0 items-center justify-center rounded-xl">
                            <ArrowDownLeft className="h-5 w-5" aria-hidden="true" />
                        </span>
                        <div className="min-w-0">
                            <p className="text-muted-foreground text-xs font-medium">Total Pemasukan</p>
                            <div className="mt-1">
                                <NominalRupiah nilai={ringkasan.total_debit} varian="kpi" />
                            </div>
                            <p className="text-muted-foreground mt-1 text-xs">{formatAngka(ringkasan.jumlah_transaksi)} transaksi masuk</p>
                        </div>
                    </div>

                    <div className="bg-card border-border flex items-start gap-3.5 rounded-2xl border p-4 shadow-xs">
                        <span className="bg-info-soft text-info inline-flex h-10 w-10 shrink-0 items-center justify-center rounded-xl">
                            <Wallet className="h-5 w-5" aria-hidden="true" />
                        </span>
                        <div className="min-w-0">
                            <p className="text-muted-foreground text-xs font-medium">Jumlah Transaksi</p>
                            <p className="text-foreground mt-1 text-2xl leading-8 font-semibold tabular-nums">
                                {formatAngka(ringkasan.jumlah_transaksi)} <span className="text-muted-foreground text-sm font-medium">transaksi</span>
                            </p>
                            <p className="text-muted-foreground mt-1 text-xs">Seluruh entri debit tercatat</p>
                        </div>
                    </div>
                </div>

                {/* PANEL DAFTAR TRANSAKSI */}
                <section className="bg-card border-border overflow-hidden rounded-2xl border shadow-xs">
                    <div className="border-border flex flex-wrap items-center justify-between gap-3 border-b px-4 py-3.5">
                        <div className="flex items-center gap-2">
                            <h2 className="text-foreground text-sm font-semibold">Daftar Transaksi</h2>
                            <span className="bg-surface-subtle text-muted-foreground rounded-full px-2.5 py-0.5 text-xs font-semibold tabular-nums">
                                {formatAngka(pagination.total)} data
                            </span>
                        </div>

                        <div className="flex flex-wrap items-center gap-2">
                            <div className="relative w-full sm:w-56">
                                <InputCari value={search} onChange={setSearch} placeholder="Cari nama..." />
                            </div>

                            <div className="flex items-center gap-1.5">
                                <div className="relative">
                                    <Calendar
                                        className="text-muted-foreground pointer-events-none absolute top-1/2 left-2.5 h-3.5 w-3.5 -translate-y-1/2"
                                        aria-hidden="true"
                                    />
                                    <Input
                                        type="date"
                                        value={date}
                                        aria-label="Filter tanggal"
                                        onChange={(e) => {
                                            setDate(e.target.value);
                                            navigasiFilter({ date: e.target.value, page: 1 });
                                        }}
                                        className="h-9 w-40 pl-8 text-xs"
                                    />
                                </div>
                                {date && (
                                    <Button
                                        type="button"
                                        variant="ghost"
                                        size="sm"
                                        className="h-9 px-2"
                                        aria-label="Hapus filter tanggal"
                                        onClick={() => {
                                            setDate('');
                                            navigasiFilter({ date: '', page: 1 });
                                        }}
                                    >
                                        <X className="h-4 w-4" aria-hidden="true" />
                                    </Button>
                                )}
                            </div>
                        </div>
                    </div>

                    {akses.boleh_kelola && (
                        <BkuBulkBar count={selectedIds.length} totalNominal={totalNominalTerpilih} onCancel={() => setSelectedIds([])}>
                            {selectedIds.length === 1 && (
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
                                variant="destructive"
                                className="h-9 gap-1 sm:h-8"
                                onClick={() => setHapusDialogOpen(true)}
                            >
                                <Trash2 className="h-3.5 w-3.5" aria-hidden="true" />
                                <span>Hapus</span>
                            </Button>
                        </BkuBulkBar>
                    )}

                    {items.length === 0 ? (
                        <div className="p-6">
                            <EmptyState
                                title="Belum ada transaksi debit"
                                description={
                                    filter.search || filter.date
                                        ? 'Tidak ada transaksi debit yang cocok dengan filter pencarian atau tanggal.'
                                        : 'Tambahkan transaksi debit baru atau buat nota Pencairan Dana agar data masuk otomatis ke sini.'
                                }
                                actionLabel={akses.boleh_kelola && !filter.search && !filter.date ? 'Tambah Data' : undefined}
                                onAction={akses.boleh_kelola && !filter.search && !filter.date ? bukaTambah : undefined}
                            />
                        </div>
                    ) : (
                        <>
                            <div className="max-h-[68vh] overflow-auto">
                                <table className="w-full min-w-[920px] border-collapse text-sm">
                                    <thead className="bg-surface-subtle sticky top-0 z-10">
                                        <tr className="border-border text-muted-foreground border-b text-left text-[11px] font-semibold tracking-wider uppercase">
                                            {akses.boleh_kelola && (
                                                <th className="w-10 px-3.5 py-3">
                                                    <Checkbox
                                                        aria-label="Pilih semua baris"
                                                        checked={semuaTerpilih ? true : sebagianTerpilih ? 'indeterminate' : false}
                                                        onCheckedChange={(v) => toggleSemua(Boolean(v))}
                                                    />
                                                </th>
                                            )}
                                            <th className="w-12 px-3 py-3">No</th>
                                            <th className="w-28 px-3 py-3">Tanggal</th>
                                            <th className="min-w-[150px] px-3 py-3">Nama</th>
                                            <th className="min-w-[150px] px-3 py-3">Bank</th>
                                            <th className="min-w-[200px] px-3 py-3">Uraian</th>
                                            <th className="w-32 px-3 py-3">Jenis Dana</th>
                                            <th className="min-w-[140px] px-3 py-3">Keterangan</th>
                                            <th className="w-36 px-3.5 py-3 text-right">Debit (Rp)</th>
                                        </tr>
                                    </thead>
                                    <tbody className="divide-border divide-y">
                                        {items.map((row, idx) => {
                                            const checked = selectedIds.includes(row.id);
                                            const bank = splitBank(row.nama_bank);
                                            return (
                                                <tr
                                                    key={row.id}
                                                    className={`hover:bg-surface-subtle transition-colors ${checked ? 'bg-primary-soft/50' : ''}`}
                                                >
                                                    {akses.boleh_kelola && (
                                                        <td className="px-3.5 py-3">
                                                            <Checkbox
                                                                aria-label={`Pilih ${row.nama}`}
                                                                checked={checked}
                                                                onCheckedChange={(v) => toggleBaris(row.id, Boolean(v))}
                                                            />
                                                        </td>
                                                    )}
                                                    <td className="text-muted-foreground px-3 py-3 text-xs tabular-nums">
                                                        {pagination.from + idx}
                                                    </td>
                                                    <td className="text-muted-foreground px-3 py-3 text-xs whitespace-nowrap tabular-nums">
                                                        {row.tanggal_label}
                                                    </td>
                                                    <td className="text-foreground px-3 py-3 font-medium">{row.nama}</td>
                                                    <td className="px-3 py-3 text-xs">
                                                        {row.nama_bank ? (
                                                            <div>
                                                                <p className="text-foreground font-medium">{bank.nama}</p>
                                                                {bank.norek && <p className="text-muted-foreground tabular-nums">{bank.norek}</p>}
                                                            </div>
                                                        ) : (
                                                            <span className="text-muted-foreground">-</span>
                                                        )}
                                                    </td>
                                                    <td className="text-foreground px-3 py-3 text-xs leading-relaxed">{row.uraian}</td>
                                                    <td className="px-3 py-3">
                                                        <span
                                                            className={`inline-block rounded-full border px-2.5 py-0.5 text-[11px] font-semibold whitespace-nowrap ${badgeJenisDanaClass(row.jenis_dana)}`}
                                                        >
                                                            {row.jenis_dana}
                                                        </span>
                                                    </td>
                                                    <td className="text-muted-foreground px-3 py-3 text-xs">{row.keterangan || '-'}</td>
                                                    <td className="text-success px-3.5 py-3 text-right text-xs font-semibold whitespace-nowrap tabular-nums">
                                                        {formatRpBulat(row.debit)}
                                                    </td>
                                                </tr>
                                            );
                                        })}
                                    </tbody>
                                </table>
                            </div>

                            <BkuPagination
                                meta={pagination}
                                perPageOptions={[10, 25, 50, 100]}
                                onPageChange={(p) => navigasiFilter({ page: p })}
                                onPerPageChange={(pp) => navigasiFilter({ per_page: pp, page: 1 })}
                            />
                        </>
                    )}
                </section>
            </div>

            {/* MODAL TAMBAH / UBAH DEBIT */}
            <Dialog open={modalOpen} onOpenChange={setModalOpen}>
                <DialogContent className="max-h-[92vh] overflow-y-auto sm:max-w-[680px]">
                    <form onSubmit={submitForm} className="space-y-4">
                        <DialogHeader>
                            <DialogTitle>{form.data.id ? 'Ubah Transaksi Debit' : 'Tambah Transaksi Debit'}</DialogTitle>
                            <DialogDescription>Masukkan rincian transaksi pemasukan kas atau rekening bank.</DialogDescription>
                        </DialogHeader>

                        <div className="grid grid-cols-1 gap-3.5 sm:grid-cols-2">
                            <div className="space-y-1.5">
                                <Label htmlFor="db-tanggal">
                                    Tanggal <span className="text-destructive">*</span>
                                </Label>
                                <Input
                                    id="db-tanggal"
                                    type="date"
                                    required
                                    value={form.data.tanggal}
                                    onChange={(e) => form.setData('tanggal', e.target.value)}
                                />
                                {form.errors.tanggal && <p className="text-destructive text-xs">{form.errors.tanggal}</p>}
                            </div>

                            <div className="space-y-1.5">
                                <Label htmlFor="db-nama">
                                    Nama <span className="text-destructive">*</span>
                                </Label>
                                <Input
                                    id="db-nama"
                                    required
                                    placeholder="Nama penyetor atau sumber"
                                    value={form.data.nama}
                                    onChange={(e) => form.setData('nama', e.target.value)}
                                />
                                {form.errors.nama && <p className="text-destructive text-xs">{form.errors.nama}</p>}
                            </div>

                            <div className="space-y-1.5 sm:col-span-2">
                                <Label htmlFor="db-bank">Nama Bank</Label>
                                <Combobox
                                    id="db-bank"
                                    options={bankOptions}
                                    value={form.data.nama_bank}
                                    onChange={(v) => form.setData('nama_bank', v)}
                                    placeholder="Pilih rekening bank (opsional)"
                                    searchPlaceholder="Cari bank atau nomor rekening..."
                                />
                            </div>

                            <div className="space-y-1.5 sm:col-span-2">
                                <Label htmlFor="db-uraian">
                                    Uraian <span className="text-destructive">*</span>
                                </Label>
                                <textarea
                                    id="db-uraian"
                                    required
                                    rows={2}
                                    placeholder="Uraian singkat transaksi pemasukan"
                                    value={form.data.uraian}
                                    onChange={(e) => form.setData('uraian', e.target.value)}
                                    className="border-input bg-background ring-offset-background placeholder:text-muted-foreground focus-visible:ring-ring flex w-full rounded-md border px-3 py-2 text-sm focus-visible:ring-2 focus-visible:outline-hidden"
                                />
                                {form.errors.uraian && <p className="text-destructive text-xs">{form.errors.uraian}</p>}
                            </div>

                            <div className="space-y-1.5">
                                <Label htmlFor="db-nominal">
                                    Debit (Rp) <span className="text-destructive">*</span>
                                </Label>
                                <Input
                                    id="db-nominal"
                                    inputMode="numeric"
                                    placeholder="0"
                                    value={debitDisplay}
                                    onChange={(e) => {
                                        const fmt = formatInputRibuan(e.target.value);
                                        setDebitDisplay(fmt);
                                        form.setData('debit', parseInputRibuan(fmt));
                                    }}
                                    className="tabular-nums"
                                />
                                {form.errors.debit && <p className="text-destructive text-xs">{form.errors.debit}</p>}
                            </div>

                            <div className="space-y-1.5">
                                <Label htmlFor="db-jenis">
                                    Jenis Dana <span className="text-destructive">*</span>
                                </Label>
                                <Select value={form.data.jenis_dana} onValueChange={(v) => form.setData('jenis_dana', v)}>
                                    <SelectTrigger id="db-jenis" className="h-9">
                                        <SelectValue />
                                    </SelectTrigger>
                                    <SelectContent>
                                        {opsi.jenis_dana.map((jd) => (
                                            <SelectItem key={jd} value={jd}>
                                                {jd}
                                            </SelectItem>
                                        ))}
                                    </SelectContent>
                                </Select>
                            </div>

                            <div className="space-y-1.5 sm:col-span-2">
                                <Label htmlFor="db-ket">Keterangan</Label>
                                <textarea
                                    id="db-ket"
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

            {/* MODAL IMPOR CSV */}
            <Dialog open={importOpen} onOpenChange={setImportOpen}>
                <DialogContent className="sm:max-w-[540px]">
                    <form onSubmit={submitImpor} className="space-y-4">
                        <DialogHeader>
                            <DialogTitle>Impor Data Debit (CSV)</DialogTitle>
                            <DialogDescription>
                                Unggah berkas .csv dengan kolom Tanggal (YYYY-MM-DD), Nama, Uraian, Debit, Jenis Dana, dan Keterangan.
                            </DialogDescription>
                        </DialogHeader>

                        <div className="border-border-strong bg-surface-subtle rounded-xl border border-dashed p-5 text-center">
                            <Label htmlFor="debit-csv-input" className="text-foreground block cursor-pointer text-sm font-medium">
                                {csvFile ? csvFile.name : 'Pilih berkas CSV (.csv, maks 5 MB)'}
                            </Label>
                            <Input
                                id="debit-csv-input"
                                type="file"
                                accept=".csv"
                                className="mt-3"
                                onChange={(e) => pilihFileCsv(e.target.files?.[0] ?? null)}
                            />
                            {csvTotalRows > 0 && (
                                <p className="text-muted-foreground mt-2 text-xs">
                                    Terdeteksi {formatAngka(csvTotalRows)} baris data (menampilkan pratinjau 5 baris pertama).
                                </p>
                            )}
                        </div>

                        {csvPreview.length > 0 && (
                            <div className="border-border max-h-48 overflow-auto rounded-lg border text-xs">
                                <table className="w-full border-collapse">
                                    <tbody>
                                        {csvPreview.map((row, idx) => (
                                            <tr key={idx} className={idx === 0 ? 'bg-surface-subtle font-semibold' : 'border-border border-t'}>
                                                {row.slice(0, 6).map((c, j) => (
                                                    <td key={j} className="px-2 py-1.5 whitespace-nowrap">
                                                        {c}
                                                    </td>
                                                ))}
                                            </tr>
                                        ))}
                                    </tbody>
                                </table>
                            </div>
                        )}

                        <DialogFooter className="flex-wrap justify-between gap-2 sm:justify-between">
                            <Button asChild type="button" variant="outline" size="sm" className="gap-1.5">
                                <a href="/pkp/keuangan/debit/template-impor">
                                    <Download className="h-3.5 w-3.5" aria-hidden="true" />
                                    <span>Unduh Template CSV</span>
                                </a>
                            </Button>
                            <div className="flex items-center gap-2">
                                <Button type="button" variant="outline" onClick={() => setImportOpen(false)}>
                                    Batal
                                </Button>
                                <Button type="submit" disabled={!csvFile || imporProses}>
                                    {imporProses ? 'Mengimpor...' : 'Impor Sekarang'}
                                </Button>
                            </div>
                        </DialogFooter>
                    </form>
                </DialogContent>
            </Dialog>

            {/* KONFIRMASI HAPUS */}
            <AlertDialog open={hapusDialogOpen} onOpenChange={setHapusDialogOpen}>
                <AlertDialogContent>
                    <AlertDialogHeader>
                        <AlertDialogTitle>Hapus {selectedIds.length} transaksi debit?</AlertDialogTitle>
                        <AlertDialogDescription>
                            Data terpilih akan dihapus dari daftar transaksi debit dan total saldo kas akan diperbarui.
                        </AlertDialogDescription>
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
