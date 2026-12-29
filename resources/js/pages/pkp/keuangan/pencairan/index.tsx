import { EmptyState, InputCari, NominalRupiah } from '@/components/app';
import { BkuBulkBar } from '@/components/pkp/bku/bku-bulk-bar';
import { BkuFilterPopover } from '@/components/pkp/bku/bku-filter-popover';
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
import { Combobox, type ComboboxOption } from '@/components/ui/combobox';
import { Dialog, DialogContent, DialogDescription, DialogFooter, DialogHeader, DialogTitle } from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';
import { useDebouncedValue } from '@/hooks/use-debounce';
import AppLayout from '@/layouts/app-layout';
import { formatAngka } from '@/lib/format';
import { type BreadcrumbItem } from '@/types';
import { Head, Link, router, useForm } from '@inertiajs/react';
import { Banknote, FileText, Pencil, Plus, Printer, Trash2, X } from 'lucide-react';
import * as React from 'react';

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'PKP', href: '/pkp' },
    { title: 'Keuangan', href: '/pkp/keuangan' },
    { title: 'Pencairan Dana', href: '/pkp/keuangan/pencairan' },
];

type PencairanItemRow = {
    id?: number;
    keterangan: string;
    nominal: number;
    sumber_dana: string;
};

type PencairanBankRow = {
    id?: number;
    nama_bank: string;
    nominal: number;
};

interface PencairanRow {
    id: number;
    tanggal: string;
    tanggal_label: string;
    nota: string;
    untuk: string;
    dari: string;
    lampiran: string;
    perihal: string;
    nama_bank: string;
    nominal: number;
    catatan: string;
    diajukan_oleh: string;
    diperiksa: string;
    diketahui: string;
    disetujui: string;
    items: PencairanItemRow[];
    banks: PencairanBankRow[];
    sumber_dana_unik: string[];
}

interface RekapBulan {
    bulan: number;
    kode: string;
    nama: string;
    total: number;
    jumlah_nota: number;
    persen: number;
}

interface Props {
    ringkasan: {
        total_nominal: number;
        jumlah_nota: number;
    };
    rekap_bulanan: {
        tahun: number;
        tahun_opsi: number[];
        total_tahun: number;
        nota_tahun: number;
        bulan: RekapBulan[];
    };
    items: PencairanRow[];
    edit_item: PencairanRow | null;
    pagination: PaginationMeta;
    filter: {
        search: string;
        dari: string;
        sampai: string;
        bulan: string;
        bank: string;
        tahun: number;
        per_page: number;
    };
    opsi: {
        bank: string[];
        bank_filter: string[];
        sumber_dana: string[];
        defaults: {
            nota: string;
            untuk: string;
            dari: string;
            lampiran: string;
            perihal: string;
            catatan: string;
            diajukan_oleh: string;
            diperiksa: string;
            diketahui: string;
            disetujui: string;
        };
    };
    akses: {
        boleh_kelola: boolean;
    };
}

interface FormItemRow {
    keterangan: string;
    nominalStr: string;
    sumber_dana: string;
}

interface FormBankRow {
    nama_bank: string;
    nominalStr: string;
}

export default function BkuPencairanIndex({ ringkasan, rekap_bulanan, items, edit_item, pagination, filter, opsi, akses }: Props) {
    const [search, setSearch] = React.useState(filter.search ?? '');
    const debouncedSearch = useDebouncedValue(search, 500);
    const firstRender = React.useRef(true);

    const [fDari, setFDari] = React.useState(filter.dari ?? '');
    const [fSampai, setFSampai] = React.useState(filter.sampai ?? '');
    const [fBulan, setFBulan] = React.useState(filter.bulan ?? '');
    const [fBank, setFBank] = React.useState(filter.bank ?? '');

    React.useEffect(() => {
        setFDari(filter.dari ?? '');
        setFSampai(filter.sampai ?? '');
        setFBulan(filter.bulan ?? '');
        setFBank(filter.bank ?? '');
    }, [filter.dari, filter.sampai, filter.bulan, filter.bank]);

    const [selectedIds, setSelectedIds] = React.useState<number[]>([]);
    const [modalOpen, setModalOpen] = React.useState(false);
    const [kembaliKeDetail, setKembaliKeDetail] = React.useState(false);
    const [hapusDialogOpen, setHapusDialogOpen] = React.useState(false);

    const [formItems, setFormItems] = React.useState<FormItemRow[]>([{ keterangan: '', nominalStr: '', sumber_dana: 'Dana Infaq' }]);
    const [formBanks, setFormBanks] = React.useState<FormBankRow[]>([{ nama_bank: '', nominalStr: '' }]);

    const form = useForm({
        id: '' as string | number,
        tanggal: hariIniLokal(),
        nota: opsi.defaults.nota,
        untuk: opsi.defaults.untuk,
        dari: opsi.defaults.dari,
        lampiran: opsi.defaults.lampiran,
        perihal: opsi.defaults.perihal,
        catatan: opsi.defaults.catatan,
        diajukan_oleh: opsi.defaults.diajukan_oleh,
        diperiksa: opsi.defaults.diperiksa,
        diketahui: opsi.defaults.diketahui,
        disetujui: opsi.defaults.disetujui,
        items: [] as PencairanItemRow[],
        banks: [] as PencairanBankRow[],
        kembali_ke_detail: false as boolean,
    });

    React.useEffect(() => {
        setSelectedIds([]);
    }, [items]);

    const navigasiFilter = React.useCallback(
        (
            override: Partial<{
                search: string;
                dari: string;
                sampai: string;
                bulan: string;
                bank: string;
                tahun: number;
                page: number;
                per_page: number;
            }> = {},
        ) => {
            const q: Record<string, string | number> = {
                tahun: override.tahun ?? filter.tahun,
                per_page: override.per_page ?? filter.per_page,
            };
            const s = override.search !== undefined ? override.search : debouncedSearch;
            const d1 = override.dari !== undefined ? override.dari : filter.dari;
            const d2 = override.sampai !== undefined ? override.sampai : filter.sampai;
            const bln = override.bulan !== undefined ? override.bulan : filter.bulan;
            const bnk = override.bank !== undefined ? override.bank : filter.bank;

            if (s.trim()) q.search = s.trim();
            if (d1) q.dari = d1;
            if (d2) q.sampai = d2;
            if (bln) q.bulan = bln;
            if (bnk) q.bank = bnk;
            if (override.page && override.page > 1) q.page = override.page;

            router.get('/pkp/keuangan/pencairan', q, {
                preserveState: true,
                preserveScroll: true,
                replace: true,
            });
        },
        [debouncedSearch, filter],
    );

    React.useEffect(() => {
        if (firstRender.current) {
            firstRender.current = false;
            return;
        }
        navigasiFilter({ search: debouncedSearch, page: 1 });
        // eslint-disable-next-line react-hooks/exhaustive-deps
    }, [debouncedSearch]);

    const totalItems = React.useMemo(
        () => formItems.reduce((acc, it) => acc + parseInputRibuan(it.nominalStr), 0),
        [formItems],
    );
    const totalBanks = React.useMemo(() => {
        if (formBanks.length === 1) return totalItems;
        return formBanks.reduce((acc, b) => acc + parseInputRibuan(b.nominalStr), 0);
    }, [formBanks, totalItems]);
    const selisihBank = totalItems - totalBanks;

    const bukaTambah = () => {
        form.clearErrors();
        setKembaliKeDetail(false);
        setFormItems([{ keterangan: '', nominalStr: '', sumber_dana: opsi.sumber_dana[1] ?? 'Dana Infaq' }]);
        setFormBanks([{ nama_bank: '', nominalStr: '' }]);
        form.setData({
            id: '',
            tanggal: hariIniLokal(),
            nota: opsi.defaults.nota,
            untuk: opsi.defaults.untuk,
            dari: opsi.defaults.dari,
            lampiran: opsi.defaults.lampiran,
            perihal: opsi.defaults.perihal,
            catatan: opsi.defaults.catatan,
            diajukan_oleh: opsi.defaults.diajukan_oleh,
            diperiksa: opsi.defaults.diperiksa,
            diketahui: opsi.defaults.diketahui,
            disetujui: opsi.defaults.disetujui,
            items: [],
            banks: [],
            kembali_ke_detail: false,
        });
        setModalOpen(true);
    };

    const bukaUbah = React.useCallback(
        (row: PencairanRow, dariDetail = false) => {
            form.clearErrors();
            setKembaliKeDetail(dariDetail);
            setFormItems(
                row.items.length > 0
                    ? row.items.map((it) => ({
                          keterangan: it.keterangan,
                          nominalStr: it.nominal > 0 ? formatInputRibuan(String(it.nominal)) : '',
                          sumber_dana: it.sumber_dana || 'Dana Infaq',
                      }))
                    : [{ keterangan: '', nominalStr: '', sumber_dana: 'Dana Infaq' }],
            );
            setFormBanks(
                row.banks.length > 0
                    ? row.banks.map((b) => ({
                          nama_bank: b.nama_bank,
                          nominalStr: b.nominal > 0 ? formatInputRibuan(String(b.nominal)) : '',
                      }))
                    : [{ nama_bank: row.nama_bank || '', nominalStr: row.nominal > 0 ? formatInputRibuan(String(row.nominal)) : '' }],
            );
            form.setData({
                id: row.id,
                tanggal: row.tanggal || hariIniLokal(),
                nota: row.nota,
                untuk: row.untuk,
                dari: row.dari,
                lampiran: row.lampiran,
                perihal: row.perihal,
                catatan: row.catatan,
                diajukan_oleh: row.diajukan_oleh,
                diperiksa: row.diperiksa,
                diketahui: row.diketahui,
                disetujui: row.disetujui,
                items: row.items,
                banks: row.banks,
                kembali_ke_detail: dariDetail,
            });
            setModalOpen(true);
        },
        // eslint-disable-next-line react-hooks/exhaustive-deps
        [],
    );

    React.useEffect(() => {
        if (edit_item && akses.boleh_kelola) {
            bukaUbah(edit_item, true);
        }
    }, [edit_item, akses.boleh_kelola, bukaUbah]);

    const bagiRataBank = () => {
        const n = formBanks.length;
        if (n <= 1 || totalItems <= 0) return;
        const dasar = Math.floor(totalItems / n);
        const sisa = totalItems - dasar * n;
        setFormBanks((prev) =>
            prev.map((b, i) => ({
                ...b,
                nominalStr: formatInputRibuan(String(i === n - 1 ? dasar + sisa : dasar)),
            })),
        );
    };

    const isiSisaBankTerakhir = () => {
        const n = formBanks.length;
        if (n <= 1) return;
        const sumSelainAkhir = formBanks.slice(0, n - 1).reduce((acc, b) => acc + parseInputRibuan(b.nominalStr), 0);
        const sisa = Math.max(0, totalItems - sumSelainAkhir);
        setFormBanks((prev) =>
            prev.map((b, i) => (i === n - 1 ? { ...b, nominalStr: sisa > 0 ? formatInputRibuan(String(sisa)) : '' } : b)),
        );
    };

    const submitForm = (e: React.FormEvent) => {
        e.preventDefault();
        const itemsPayload: PencairanItemRow[] = formItems
            .map((it) => ({
                keterangan: it.keterangan.trim(),
                nominal: parseInputRibuan(it.nominalStr),
                sumber_dana: it.sumber_dana,
            }))
            .filter((it) => it.keterangan !== '' || it.nominal > 0);

        const banksPayload: PencairanBankRow[] = formBanks
            .filter((b) => b.nama_bank.trim() !== '')
            .map((b) => ({
                nama_bank: b.nama_bank.trim(),
                nominal: formBanks.length === 1 ? totalItems : parseInputRibuan(b.nominalStr),
            }));

        form.transform((d) => ({
            ...d,
            items: itemsPayload,
            banks: banksPayload,
            kembali_ke_detail: kembaliKeDetail,
        }));

        form.post('/pkp/keuangan/pencairan', {
            preserveScroll: true,
            onSuccess: () => {
                setModalOpen(false);
                setSelectedIds([]);
            },
        });
    };

    const konfirmasiHapus = () => {
        router.delete('/pkp/keuangan/pencairan/massal', {
            data: { ids: selectedIds },
            preserveScroll: true,
            onSuccess: () => {
                setHapusDialogOpen(false);
                setSelectedIds([]);
            },
        });
    };

    const bankSelectOptions = React.useMemo<ComboboxOption[]>(() => {
        const set = new Set(opsi.bank);
        formBanks.forEach((b) => {
            if (b.nama_bank) set.add(b.nama_bank);
        });
        return Array.from(set).map((b) => ({ value: b, label: formatBankLabel(b) }));
    }, [opsi.bank, formBanks]);

    const bankFilterOptions = React.useMemo<ComboboxOption[]>(
        () => [{ value: '', label: 'Semua Bank' }, ...opsi.bank_filter.map((b) => ({ value: b, label: formatBankLabel(b) }))],
        [opsi.bank_filter],
    );

    const activeFilterCount = [filter.dari, filter.sampai, filter.bulan, filter.bank].filter(Boolean).length;
    const semuaTerpilih = items.length > 0 && selectedIds.length === items.length;
    const sebagianTerpilih = selectedIds.length > 0 && selectedIds.length < items.length;
    const totalTerpilih = React.useMemo(
        () => items.filter((r) => selectedIds.includes(r.id)).reduce((acc, r) => acc + r.nominal, 0),
        [items, selectedIds],
    );

    return (
        <AppLayout breadcrumbs={breadcrumbs}>
            <Head title="Pencairan Dana" />

            <div className="mx-auto flex w-full max-w-[1400px] flex-1 flex-col gap-4 p-4 sm:p-6">
                {/* HEADER */}
                <div className="flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <h1 className="font-display text-foreground text-xl font-semibold tracking-tight sm:text-[22px]">Pencairan Dana</h1>
                        <p className="text-muted-foreground mt-0.5 text-sm">
                            Nota permohonan pencairan cek bank yang tersinkronisasi otomatis ke daftar Debit.
                        </p>
                    </div>
                    {akses.boleh_kelola && (
                        <Button type="button" className="h-10 gap-1.5 sm:h-9" onClick={bukaTambah}>
                            <Plus className="h-4 w-4" aria-hidden="true" />
                            <span>Buat Pencairan</span>
                        </Button>
                    )}
                </div>

                {/* 2 KARTU STATISTIK GLOBAL */}
                <div className="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div className="bg-card border-border flex items-start gap-3.5 rounded-2xl border p-4 shadow-xs">
                        <span className="bg-primary-soft text-primary inline-flex h-10 w-10 shrink-0 items-center justify-center rounded-xl">
                            <Banknote className="h-5 w-5" aria-hidden="true" />
                        </span>
                        <div className="min-w-0">
                            <p className="text-muted-foreground text-xs font-medium">Total Pencairan</p>
                            <div className="mt-1">
                                <NominalRupiah nilai={ringkasan.total_nominal} varian="kpi" />
                            </div>
                            <p className="text-muted-foreground mt-1 text-xs">Akumulasi seluruh nota pencairan</p>
                        </div>
                    </div>

                    <div className="bg-card border-border flex items-start gap-3.5 rounded-2xl border p-4 shadow-xs">
                        <span className="bg-success-soft text-success inline-flex h-10 w-10 shrink-0 items-center justify-center rounded-xl">
                            <FileText className="h-5 w-5" aria-hidden="true" />
                        </span>
                        <div className="min-w-0">
                            <p className="text-muted-foreground text-xs font-medium">Jumlah Nota</p>
                            <p className="text-foreground mt-1 text-2xl leading-8 font-semibold tabular-nums">
                                {formatAngka(ringkasan.jumlah_nota)} <span className="text-muted-foreground text-sm font-medium">nota</span>
                            </p>
                            <p className="text-muted-foreground mt-1 text-xs">Nota pencairan tercatat</p>
                        </div>
                    </div>
                </div>

                {/* PANEL REKAP PER BULAN */}
                <section className="bg-card border-border rounded-2xl border p-4 shadow-xs sm:p-5">
                    <div className="mb-3.5 flex flex-wrap items-center justify-between gap-3">
                        <div className="flex flex-wrap items-center gap-2">
                            <h2 className="text-foreground text-sm font-semibold">Total Pencairan per Bulan</h2>
                            <span className="bg-primary-soft text-primary rounded-full px-2.5 py-0.5 text-xs font-semibold tabular-nums">
                                {formatRpBulat(rekap_bulanan.total_tahun)}
                            </span>
                            <span className="bg-surface-subtle text-muted-foreground rounded-full px-2.5 py-0.5 text-xs font-medium tabular-nums">
                                {formatAngka(rekap_bulanan.nota_tahun)} nota
                            </span>
                        </div>

                        <div className="flex items-center gap-2">
                            <Label htmlFor="pc-tahun" className="text-muted-foreground text-xs">
                                Tahun
                            </Label>
                            <Select
                                value={String(rekap_bulanan.tahun)}
                                onValueChange={(v) => navigasiFilter({ tahun: Number(v), bulan: '', page: 1 })}
                            >
                                <SelectTrigger id="pc-tahun" className="h-9 w-28 text-xs">
                                    <SelectValue />
                                </SelectTrigger>
                                <SelectContent>
                                    {rekap_bulanan.tahun_opsi.map((y) => (
                                        <SelectItem key={y} value={String(y)}>
                                            {y}
                                        </SelectItem>
                                    ))}
                                </SelectContent>
                            </Select>
                        </div>
                    </div>

                    <div className="grid grid-cols-2 gap-2.5 sm:grid-cols-3 md:grid-cols-4 lg:grid-cols-6">
                        {rekap_bulanan.bulan.map((b) => {
                            const aktif = filter.bulan === b.kode;
                            return (
                                <button
                                    key={b.kode}
                                    type="button"
                                    onClick={() =>
                                        navigasiFilter({
                                            bulan: aktif ? '' : b.kode,
                                            dari: '',
                                            sampai: '',
                                            page: 1,
                                        })
                                    }
                                    aria-pressed={aktif}
                                    className={`flex flex-col rounded-xl border p-3 text-left transition-colors ${
                                        aktif
                                            ? 'border-primary bg-primary-soft/60 ring-primary/20 ring-2'
                                            : 'border-border bg-surface-subtle/50 hover:bg-surface-subtle'
                                    }`}
                                >
                                    <div className="flex items-center justify-between gap-1">
                                        <span className="text-foreground text-xs font-semibold">{b.nama}</span>
                                        <span className="text-muted-foreground text-[10px] tabular-nums">{b.jumlah_nota} nota</span>
                                    </div>
                                    <p className="text-foreground mt-1.5 truncate text-xs font-semibold tabular-nums">
                                        {b.total > 0 ? formatRpBulat(b.total) : 'Rp 0'}
                                    </p>
                                    <div className="bg-border mt-2 h-1.5 w-full overflow-hidden rounded-full">
                                        <div
                                            className={`h-full rounded-full transition-all ${aktif ? 'bg-primary' : 'bg-primary/65'}`}
                                            style={{ width: `${b.persen}%` }}
                                        />
                                    </div>
                                </button>
                            );
                        })}
                    </div>
                </section>

                {/* PANEL DAFTAR PENCAIRAN */}
                <section className="bg-card border-border overflow-hidden rounded-2xl border shadow-xs">
                    <div className="border-border flex flex-wrap items-center justify-between gap-3 border-b px-4 py-3.5">
                        <div className="flex items-center gap-2">
                            <h2 className="text-foreground text-sm font-semibold">Daftar Pencairan</h2>
                            <span className="bg-surface-subtle text-muted-foreground rounded-full px-2.5 py-0.5 text-xs font-semibold tabular-nums">
                                {formatAngka(pagination.total)} data
                            </span>
                        </div>

                        <div className="flex flex-wrap items-center gap-2">
                            <div className="w-full sm:w-56">
                                <InputCari value={search} onChange={setSearch} placeholder="Cari bank, perihal, rincian..." />
                            </div>

                            <BkuFilterPopover
                                activeCount={activeFilterCount}
                                title="Filter Pencairan Dana"
                                onApply={() =>
                                    navigasiFilter({
                                        dari: fDari,
                                        sampai: fSampai,
                                        bulan: fBulan,
                                        bank: fBank,
                                        page: 1,
                                    })
                                }
                                onReset={() => {
                                    setFDari('');
                                    setFSampai('');
                                    setFBulan('');
                                    setFBank('');
                                    navigasiFilter({ dari: '', sampai: '', bulan: '', bank: '', page: 1 });
                                }}
                            >
                                <div className="grid grid-cols-2 gap-2.5">
                                    <div className="space-y-1">
                                        <Label htmlFor="pc-f-dari" className="text-xs">
                                            Dari Tanggal
                                        </Label>
                                        <Input
                                            id="pc-f-dari"
                                            type="date"
                                            value={fDari}
                                            onChange={(e) => {
                                                setFDari(e.target.value);
                                                if (e.target.value) setFBulan('');
                                            }}
                                            className="h-9 text-xs"
                                        />
                                    </div>
                                    <div className="space-y-1">
                                        <Label htmlFor="pc-f-sampai" className="text-xs">
                                            Sampai Tanggal
                                        </Label>
                                        <Input
                                            id="pc-f-sampai"
                                            type="date"
                                            value={fSampai}
                                            onChange={(e) => {
                                                setFSampai(e.target.value);
                                                if (e.target.value) setFBulan('');
                                            }}
                                            className="h-9 text-xs"
                                        />
                                    </div>
                                </div>

                                <div className="space-y-1">
                                    <Label htmlFor="pc-f-bulan" className="text-xs">
                                        Bulan
                                    </Label>
                                    <Input
                                        id="pc-f-bulan"
                                        type="month"
                                        value={fBulan}
                                        onChange={(e) => {
                                            setFBulan(e.target.value);
                                            if (e.target.value) {
                                                setFDari('');
                                                setFSampai('');
                                            }
                                        }}
                                        className="h-9 text-xs"
                                    />
                                </div>

                                <div className="space-y-1">
                                    <Label htmlFor="pc-f-bank" className="text-xs">
                                        Bank Penarikan
                                    </Label>
                                    <Combobox
                                        id="pc-f-bank"
                                        options={bankFilterOptions}
                                        value={fBank}
                                        onChange={setFBank}
                                        placeholder="Semua Bank"
                                        searchPlaceholder="Cari bank..."
                                    />
                                </div>
                            </BkuFilterPopover>
                        </div>
                    </div>

                    <BkuBulkBar count={selectedIds.length} totalNominal={totalTerpilih} onCancel={() => setSelectedIds([])}>
                        {selectedIds.length === 1 && (
                            <>
                                <Button asChild type="button" size="sm" variant="secondary" className="h-9 gap-1 sm:h-8">
                                    <a href={`/pkp/keuangan/pencairan/${selectedIds[0]}/cetak`} target="_blank" rel="noreferrer">
                                        <Printer className="h-3.5 w-3.5" aria-hidden="true" />
                                        <span>Cetak</span>
                                    </a>
                                </Button>
                                {akses.boleh_kelola && (
                                    <Button
                                        type="button"
                                        size="sm"
                                        variant="secondary"
                                        className="h-9 gap-1 sm:h-8"
                                        onClick={() => {
                                            const row = items.find((r) => r.id === selectedIds[0]);
                                            if (row) bukaUbah(row, false);
                                        }}
                                    >
                                        <Pencil className="h-3.5 w-3.5" aria-hidden="true" />
                                        <span>Ubah</span>
                                    </Button>
                                )}
                            </>
                        )}
                        {akses.boleh_kelola && (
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
                        )}
                    </BkuBulkBar>

                    {items.length === 0 ? (
                        <div className="p-6">
                            <EmptyState
                                title="Belum ada nota pencairan dana"
                                description={
                                    filter.search || activeFilterCount > 0
                                        ? 'Tidak ada nota pencairan yang cocok dengan filter aktif.'
                                        : 'Buat nota pencairan pertama untuk mencatat penarikan cek dan menyinkronkannya otomatis ke Debit.'
                                }
                                actionLabel={akses.boleh_kelola && !filter.search && activeFilterCount === 0 ? 'Buat Pencairan' : undefined}
                                onAction={akses.boleh_kelola && !filter.search && activeFilterCount === 0 ? bukaTambah : undefined}
                            />
                        </div>
                    ) : (
                        <>
                            <div className="overflow-x-auto">
                                <table className="w-full min-w-[960px] border-collapse text-sm">
                                    <thead className="bg-surface-subtle">
                                        <tr className="border-border text-muted-foreground border-b text-left text-[11px] font-semibold tracking-wider uppercase">
                                            <th className="w-10 px-3.5 py-3">
                                                <Checkbox
                                                    aria-label="Pilih semua pencairan"
                                                    checked={semuaTerpilih ? true : sebagianTerpilih ? 'indeterminate' : false}
                                                    onCheckedChange={(v) => setSelectedIds(v ? items.map((r) => r.id) : [])}
                                                />
                                            </th>
                                            <th className="w-12 px-3 py-3">No</th>
                                            <th className="w-28 px-3 py-3">Tanggal</th>
                                            <th className="min-w-[200px] px-3 py-3">Nota &amp; Perihal</th>
                                            <th className="min-w-[180px] px-3 py-3">Bank Penarikan</th>
                                            <th className="min-w-[180px] px-3 py-3">Rincian Penggunaan</th>
                                            <th className="w-36 px-3 py-3">Sumber Dana</th>
                                            <th className="w-36 px-3 py-3 text-right">Nominal (Rp)</th>
                                            <th className="w-16 px-3.5 py-3 text-right">Cetak</th>
                                        </tr>
                                    </thead>
                                    <tbody className="divide-border divide-y">
                                        {items.map((row, idx) => {
                                            const checked = selectedIds.includes(row.id);
                                            return (
                                                <tr
                                                    key={row.id}
                                                    onClick={() => router.visit(`/pkp/keuangan/pencairan/${row.id}`)}
                                                    className={`hover:bg-surface-subtle cursor-pointer transition-colors ${checked ? 'bg-primary-soft/50' : ''}`}
                                                >
                                                    <td className="px-3.5 py-3" onClick={(e) => e.stopPropagation()}>
                                                        <Checkbox
                                                            aria-label={`Pilih nota ${row.nota || row.id}`}
                                                            checked={checked}
                                                            onCheckedChange={(v) =>
                                                                setSelectedIds((prev) =>
                                                                    v ? [...prev, row.id] : prev.filter((x) => x !== row.id),
                                                                )
                                                            }
                                                        />
                                                    </td>
                                                    <td className="text-muted-foreground px-3 py-3 text-xs tabular-nums">
                                                        {pagination.from + idx}
                                                    </td>
                                                    <td className="text-muted-foreground px-3 py-3 text-xs whitespace-nowrap tabular-nums">
                                                        {row.tanggal_label === '—' ? '-' : row.tanggal_label}
                                                    </td>
                                                    <td className="px-3 py-3">
                                                        <Link
                                                            href={`/pkp/keuangan/pencairan/${row.id}`}
                                                            onClick={(e) => e.stopPropagation()}
                                                            className="text-foreground hover:text-primary font-medium"
                                                        >
                                                            {row.perihal || 'Permohonan Pencairan'}
                                                        </Link>
                                                        <p className="text-muted-foreground mt-0.5 text-xs">Nota: {row.nota || '-'}</p>
                                                    </td>
                                                    <td className="px-3 py-3 text-xs">
                                                        <div className="space-y-1">
                                                            {row.banks.map((b, i) => {
                                                                const sb = splitBank(b.nama_bank);
                                                                return (
                                                                    <div key={i}>
                                                                        <span className="text-foreground font-medium">{sb.nama}</span>
                                                                        {row.banks.length > 1 && (
                                                                            <span className="text-muted-foreground ml-1 tabular-nums">
                                                                                ({formatRpBulat(b.nominal)})
                                                                            </span>
                                                                        )}
                                                                    </div>
                                                                );
                                                            })}
                                                        </div>
                                                    </td>
                                                    <td className="text-muted-foreground px-3 py-3 text-xs">
                                                        <p className="text-foreground font-medium">{row.items.length} rincian</p>
                                                        {row.items[0] && (
                                                            <p className="mt-0.5 max-w-[200px] truncate">{row.items[0].keterangan}</p>
                                                        )}
                                                    </td>
                                                    <td className="px-3 py-3">
                                                        <div className="flex flex-wrap gap-1">
                                                            {row.sumber_dana_unik.length > 0 ? (
                                                                row.sumber_dana_unik.map((sd) => (
                                                                    <span
                                                                        key={sd}
                                                                        className={`inline-block rounded-full border px-2 py-0.5 text-[11px] font-semibold ${badgeJenisDanaClass(sd)}`}
                                                                    >
                                                                        {sd}
                                                                    </span>
                                                                ))
                                                            ) : (
                                                                <span className="text-muted-foreground text-xs">-</span>
                                                            )}
                                                        </div>
                                                    </td>
                                                    <td className="text-foreground px-3 py-3 text-right text-xs font-semibold whitespace-nowrap tabular-nums">
                                                        {formatRpBulat(row.nominal)}
                                                    </td>
                                                    <td className="px-3.5 py-3 text-right" onClick={(e) => e.stopPropagation()}>
                                                        <Button asChild type="button" variant="ghost" size="icon" className="h-8 w-8">
                                                            <a
                                                                href={`/pkp/keuangan/pencairan/${row.id}/cetak`}
                                                                target="_blank"
                                                                rel="noreferrer"
                                                                aria-label={`Cetak nota pencairan #${row.id}`}
                                                            >
                                                                <Printer className="h-4 w-4" aria-hidden="true" />
                                                            </a>
                                                        </Button>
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

            {/* MODAL BUAT / UBAH PENCAIRAN */}
            <Dialog open={modalOpen} onOpenChange={setModalOpen}>
                <DialogContent className="max-h-[92vh] overflow-y-auto sm:max-w-[780px]">
                    <form onSubmit={submitForm} className="space-y-5">
                        <DialogHeader>
                            <DialogTitle>{form.data.id ? 'Ubah Nota Pencairan Dana' : 'Buat Nota Pencairan Dana'}</DialogTitle>
                            <DialogDescription>
                                Setiap bank penarikan otomatis tercatat sebagai transaksi Debit setelah disimpan.
                            </DialogDescription>
                        </DialogHeader>

                        <div className="grid grid-cols-1 gap-3.5 sm:grid-cols-2">
                            <div className="space-y-1.5">
                                <Label htmlFor="pc-nota">Sifat / Jenis Nota</Label>
                                <Input id="pc-nota" value={form.data.nota} onChange={(e) => form.setData('nota', e.target.value)} />
                            </div>
                            <div className="space-y-1.5">
                                <Label htmlFor="pc-tgl">
                                    Tanggal Penarikan <span className="text-destructive">*</span>
                                </Label>
                                <Input
                                    id="pc-tgl"
                                    type="date"
                                    required
                                    value={form.data.tanggal}
                                    onChange={(e) => form.setData('tanggal', e.target.value)}
                                />
                                {form.errors.tanggal && <p className="text-destructive text-xs">{form.errors.tanggal}</p>}
                            </div>
                            <div className="space-y-1.5">
                                <Label htmlFor="pc-untuk">Untuk</Label>
                                <Input id="pc-untuk" value={form.data.untuk} onChange={(e) => form.setData('untuk', e.target.value)} />
                            </div>
                            <div className="space-y-1.5">
                                <Label htmlFor="pc-dari">Dari</Label>
                                <Input id="pc-dari" value={form.data.dari} onChange={(e) => form.setData('dari', e.target.value)} />
                            </div>
                            <div className="space-y-1.5 sm:col-span-2">
                                <Label htmlFor="pc-perihal">Perihal</Label>
                                <Input id="pc-perihal" value={form.data.perihal} onChange={(e) => form.setData('perihal', e.target.value)} />
                            </div>
                            <div className="space-y-1.5 sm:col-span-2">
                                <Label htmlFor="pc-lampiran">Lampiran</Label>
                                <textarea
                                    id="pc-lampiran"
                                    rows={2}
                                    value={form.data.lampiran}
                                    onChange={(e) => form.setData('lampiran', e.target.value)}
                                    className="border-input bg-background ring-offset-background placeholder:text-muted-foreground focus-visible:ring-ring flex w-full rounded-md border px-3 py-2 text-sm focus-visible:ring-2 focus-visible:outline-hidden"
                                />
                            </div>
                        </div>

                        {/* RINCIAN PENGGUNAAN */}
                        <div className="bg-surface-subtle border-border space-y-2.5 rounded-xl border p-3.5">
                            <div className="flex flex-wrap items-center justify-between gap-2">
                                <div>
                                    <h3 className="text-foreground text-xs font-semibold">Rincian Penggunaan Dana</h3>
                                    <p className="text-muted-foreground text-[11px]">Tambahkan pos penggunaan beserta sumber dananya.</p>
                                </div>
                                <Button
                                    type="button"
                                    size="sm"
                                    variant="outline"
                                    className="h-8 gap-1 text-xs"
                                    onClick={() =>
                                        setFormItems((prev) => [...prev, { keterangan: '', nominalStr: '', sumber_dana: 'Dana Infaq' }])
                                    }
                                >
                                    <Plus className="h-3.5 w-3.5" aria-hidden="true" />
                                    <span>Tambah Rincian</span>
                                </Button>
                            </div>

                            <div className="space-y-2">
                                {formItems.map((it, idx) => (
                                    <div key={idx} className="grid grid-cols-1 gap-2 sm:grid-cols-[1fr_145px_145px_36px]">
                                        <Input
                                            aria-label={`Keterangan rincian ${idx + 1}`}
                                            placeholder="Keterangan penggunaan"
                                            value={it.keterangan}
                                            onChange={(e) =>
                                                setFormItems((prev) =>
                                                    prev.map((row, i) => (i === idx ? { ...row, keterangan: e.target.value } : row)),
                                                )
                                            }
                                        />
                                        <Input
                                            aria-label={`Nominal rincian ${idx + 1}`}
                                            inputMode="numeric"
                                            placeholder="Nominal (Rp)"
                                            className="text-right tabular-nums"
                                            value={it.nominalStr}
                                            onChange={(e) => {
                                                const fmt = formatInputRibuan(e.target.value);
                                                setFormItems((prev) =>
                                                    prev.map((row, i) => (i === idx ? { ...row, nominalStr: fmt } : row)),
                                                );
                                            }}
                                        />
                                        <Select
                                            value={it.sumber_dana}
                                            onValueChange={(v) =>
                                                setFormItems((prev) =>
                                                    prev.map((row, i) => (i === idx ? { ...row, sumber_dana: v } : row)),
                                                )
                                            }
                                        >
                                            <SelectTrigger aria-label={`Sumber dana ${idx + 1}`} className="h-9 text-xs">
                                                <SelectValue />
                                            </SelectTrigger>
                                            <SelectContent>
                                                {opsi.sumber_dana.map((sd) => (
                                                    <SelectItem key={sd} value={sd}>
                                                        {sd}
                                                    </SelectItem>
                                                ))}
                                            </SelectContent>
                                        </Select>
                                        <Button
                                            type="button"
                                            variant="ghost"
                                            size="icon"
                                            className="text-muted-foreground hover:text-destructive h-9 w-9"
                                            aria-label={`Hapus rincian ${idx + 1}`}
                                            disabled={formItems.length <= 1}
                                            onClick={() => setFormItems((prev) => prev.filter((_, i) => i !== idx))}
                                        >
                                            <X className="h-4 w-4" aria-hidden="true" />
                                        </Button>
                                    </div>
                                ))}
                            </div>

                            <div className="border-border flex items-center justify-between border-t pt-2 text-xs font-semibold">
                                <span className="text-muted-foreground">Total Rincian Penggunaan</span>
                                <span className="text-foreground tabular-nums">{formatRpBulat(totalItems)}</span>
                            </div>
                            {form.errors.items && <p className="text-destructive text-xs">{form.errors.items}</p>}
                        </div>

                        {/* BANK PENARIKAN */}
                        <div className="bg-surface-subtle border-border space-y-2.5 rounded-xl border p-3.5">
                            <div className="flex flex-wrap items-center justify-between gap-2">
                                <div>
                                    <h3 className="text-foreground text-xs font-semibold">Bank Penarikan Cek</h3>
                                    <p className="text-muted-foreground text-[11px]">
                                        Bila memakai lebih dari satu bank, total pembagian bank harus sama persis dengan total rincian.
                                    </p>
                                </div>
                                <div className="flex flex-wrap items-center gap-1.5">
                                    {formBanks.length > 1 && (
                                        <>
                                            <Button type="button" size="sm" variant="outline" className="h-8 text-xs" onClick={bagiRataBank}>
                                                Bagi Rata
                                            </Button>
                                            <Button
                                                type="button"
                                                size="sm"
                                                variant="outline"
                                                className="h-8 text-xs"
                                                onClick={isiSisaBankTerakhir}
                                            >
                                                Isi Sisa ke Bank Terakhir
                                            </Button>
                                        </>
                                    )}
                                    <Button
                                        type="button"
                                        size="sm"
                                        variant="outline"
                                        className="h-8 gap-1 text-xs"
                                        onClick={() => setFormBanks((prev) => [...prev, { nama_bank: '', nominalStr: '' }])}
                                    >
                                        <Plus className="h-3.5 w-3.5" aria-hidden="true" />
                                        <span>Tambah Bank</span>
                                    </Button>
                                </div>
                            </div>

                            <div className="space-y-2">
                                {formBanks.map((b, idx) => (
                                    <div
                                        key={idx}
                                        className={`grid grid-cols-1 gap-2 ${
                                            formBanks.length > 1 ? 'sm:grid-cols-[1fr_165px_36px]' : 'sm:grid-cols-[1fr_36px]'
                                        }`}
                                    >
                                        <Combobox
                                            aria-label={`Pilih bank penarikan ${idx + 1}`}
                                            options={bankSelectOptions}
                                            value={b.nama_bank}
                                            onChange={(v) =>
                                                setFormBanks((prev) =>
                                                    prev.map((row, i) => (i === idx ? { ...row, nama_bank: v } : row)),
                                                )
                                            }
                                            placeholder="Pilih rekening bank..."
                                            searchPlaceholder="Cari bank atau nomor rekening..."
                                        />
                                        {formBanks.length > 1 && (
                                            <Input
                                                aria-label={`Nominal bank ${idx + 1}`}
                                                inputMode="numeric"
                                                placeholder="Nominal bank"
                                                className="text-right tabular-nums"
                                                value={b.nominalStr}
                                                onChange={(e) => {
                                                    const fmt = formatInputRibuan(e.target.value);
                                                    setFormBanks((prev) =>
                                                        prev.map((row, i) => (i === idx ? { ...row, nominalStr: fmt } : row)),
                                                    );
                                                }}
                                            />
                                        )}
                                        <Button
                                            type="button"
                                            variant="ghost"
                                            size="icon"
                                            className="text-muted-foreground hover:text-destructive h-9 w-9"
                                            aria-label={`Hapus bank ${idx + 1}`}
                                            disabled={formBanks.length <= 1}
                                            onClick={() => setFormBanks((prev) => prev.filter((_, i) => i !== idx))}
                                        >
                                            <X className="h-4 w-4" aria-hidden="true" />
                                        </Button>
                                    </div>
                                ))}
                            </div>

                            {formBanks.length > 1 && (
                                <div
                                    className={`flex flex-wrap items-center justify-between gap-2 rounded-lg border px-3 py-2 text-xs font-semibold ${
                                        selisihBank === 0
                                            ? 'bg-success-soft text-success border-success/20'
                                            : 'bg-danger-soft text-danger border-danger/20'
                                    }`}
                                >
                                    <span>Total Pembagian Bank: {formatRpBulat(totalBanks)}</span>
                                    <span>
                                        {selisihBank === 0 ? 'Seimbang (selisih Rp 0)' : `Selisih ${formatRpBulat(selisihBank)}`}
                                    </span>
                                </div>
                            )}
                            {form.errors.banks && <p className="text-destructive text-xs">{form.errors.banks}</p>}
                        </div>

                        <div className="space-y-1.5">
                            <Label htmlFor="pc-catatan">Catatan Tambahan</Label>
                            <textarea
                                id="pc-catatan"
                                rows={2}
                                placeholder="Catatan opsional yang dicetak pada nota"
                                value={form.data.catatan}
                                onChange={(e) => form.setData('catatan', e.target.value)}
                                className="border-input bg-background ring-offset-background placeholder:text-muted-foreground focus-visible:ring-ring flex w-full rounded-md border px-3 py-2 text-sm focus-visible:ring-2 focus-visible:outline-hidden"
                            />
                        </div>

                        {/* PENANDATANGAN */}
                        <div className="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-4">
                            <div className="space-y-1.5">
                                <Label htmlFor="pc-ttd-1" className="text-xs">
                                    Diajukan Oleh
                                </Label>
                                <Input
                                    id="pc-ttd-1"
                                    value={form.data.diajukan_oleh}
                                    onChange={(e) => form.setData('diajukan_oleh', e.target.value)}
                                />
                            </div>
                            <div className="space-y-1.5">
                                <Label htmlFor="pc-ttd-2" className="text-xs">
                                    Diperiksa
                                </Label>
                                <Input
                                    id="pc-ttd-2"
                                    value={form.data.diperiksa}
                                    onChange={(e) => form.setData('diperiksa', e.target.value)}
                                />
                            </div>
                            <div className="space-y-1.5">
                                <Label htmlFor="pc-ttd-3" className="text-xs">
                                    Diketahui
                                </Label>
                                <Input
                                    id="pc-ttd-3"
                                    value={form.data.diketahui}
                                    onChange={(e) => form.setData('diketahui', e.target.value)}
                                />
                            </div>
                            <div className="space-y-1.5">
                                <Label htmlFor="pc-ttd-4" className="text-xs">
                                    Disetujui
                                </Label>
                                <Input
                                    id="pc-ttd-4"
                                    value={form.data.disetujui}
                                    onChange={(e) => form.setData('disetujui', e.target.value)}
                                />
                            </div>
                        </div>

                        <DialogFooter>
                            <Button type="button" variant="outline" onClick={() => setModalOpen(false)}>
                                Batal
                            </Button>
                            <Button type="submit" disabled={form.processing || (formBanks.length > 1 && selisihBank !== 0)}>
                                {form.processing ? 'Menyimpan...' : 'Simpan Nota'}
                            </Button>
                        </DialogFooter>
                    </form>
                </DialogContent>
            </Dialog>

            {/* KONFIRMASI HAPUS */}
            <AlertDialog open={hapusDialogOpen} onOpenChange={setHapusDialogOpen}>
                <AlertDialogContent>
                    <AlertDialogHeader>
                        <AlertDialogTitle>Hapus {selectedIds.length} nota pencairan dana?</AlertDialogTitle>
                        <AlertDialogDescription>
                            Nota pencairan beserta seluruh transaksi Debit yang tersinkronisasi otomatis dari nota tersebut juga akan dihapus.
                        </AlertDialogDescription>
                    </AlertDialogHeader>
                    <AlertDialogFooter>
                        <AlertDialogCancel>Batal</AlertDialogCancel>
                        <AlertDialogAction onClick={konfirmasiHapus} className="bg-destructive text-destructive-foreground hover:bg-destructive/90">
                            Hapus Nota &amp; Debit Terkait
                        </AlertDialogAction>
                    </AlertDialogFooter>
                </AlertDialogContent>
            </AlertDialog>
        </AppLayout>
    );
}
