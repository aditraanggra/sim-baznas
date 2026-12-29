import { EmptyState, InputCari } from '@/components/app';
import { BkuBulkBar } from '@/components/pkp/bku/bku-bulk-bar';
import { BkuFilterPopover } from '@/components/pkp/bku/bku-filter-popover';
import {
    badgeJenisDanaClass,
    formatDesimal2,
    formatInputDesimal,
    formatRpBulat,
    hariIniLokal,
    parseInputDesimal,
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
import { Clock, Download, FileCheck2, Pencil, Printer, Trash2, Upload, Wallet } from 'lucide-react';
import * as React from 'react';

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'PKP', href: '/pkp' },
    { title: 'Keuangan', href: '/pkp/keuangan' },
    { title: 'Verifikasi Data', href: '/pkp/keuangan/verifikasi' },
];

interface VerifikasiRow {
    id: number;
    tanggal: string;
    tanggal_label: string;
    pemohon: string;
    penerima: string;
    uraian: string;
    kredit: number;
    terbilang: string;
    akun_keuangan: string;
    jenis_dana: string;
    program: string;
    program_label: string;
    bidang: string;
    pm_orang: number;
    pm_lembaga: string;
    histori_nominal: number;
    keterangan: string;
    file_asal: string;
    diunggah_oleh: string;
    waktu_unggah: string;
}

interface Props {
    ringkasan: {
        total_data: number;
        total_nominal: number;
        terakhir_diunggah: string;
        ada_filter: boolean;
    };
    items: VerifikasiRow[];
    edit_item: VerifikasiRow | null;
    pagination: PaginationMeta;
    filter: {
        search: string;
        dari: string;
        sampai: string;
        bulan: string;
        akun: string;
        dana: string;
        per_page: number;
    };
    opsi: {
        jenis_dana: string[];
        program: string[];
        akun_filter: string[];
        akun_datalist: string[];
    };
}

function formatRupiahVerifikasi(n: number): string {
    if (Math.abs(n - Math.round(n)) > 0.001) {
        return `Rp ${formatDesimal2(n)}`;
    }
    return formatRpBulat(n);
}

export default function BkuVerifikasiIndex({ ringkasan, items, edit_item, pagination, filter, opsi }: Props) {
    const [search, setSearch] = React.useState(filter.search ?? '');
    const debouncedSearch = useDebouncedValue(search, 500);
    const firstRender = React.useRef(true);

    const [fDari, setFDari] = React.useState(filter.dari ?? '');
    const [fSampai, setFSampai] = React.useState(filter.sampai ?? '');
    const [fBulan, setFBulan] = React.useState(filter.bulan ?? '');
    const [fAkun, setFAkun] = React.useState(filter.akun ?? '');
    const [fDana, setFDana] = React.useState(filter.dana ?? '');

    React.useEffect(() => {
        setFDari(filter.dari ?? '');
        setFSampai(filter.sampai ?? '');
        setFBulan(filter.bulan ?? '');
        setFAkun(filter.akun ?? '');
        setFDana(filter.dana ?? '');
    }, [filter.dari, filter.sampai, filter.bulan, filter.akun, filter.dana]);

    const [uploadFile, setUploadFile] = React.useState<File | null>(null);
    const [uploading, setUploading] = React.useState(false);
    const fileInputRef = React.useRef<HTMLInputElement>(null);

    const [selectedIds, setSelectedIds] = React.useState<number[]>([]);
    const [editModalOpen, setEditModalOpen] = React.useState(false);
    const [editId, setEditId] = React.useState<number | null>(null);
    const [kembaliKeDetail, setKembaliKeDetail] = React.useState(false);
    const [hapusDialogOpen, setHapusDialogOpen] = React.useState(false);
    const [kreditDisplay, setKreditDisplay] = React.useState('');
    const [historiDisplay, setHistoriDisplay] = React.useState('');

    const form = useForm({
        tanggal: hariIniLokal(),
        pemohon: '',
        penerima: '',
        uraian: '',
        kredit: 0,
        akun_keuangan: '',
        jenis_dana: '',
        program: '',
        bidang: '',
        pm_orang: 0,
        pm_lembaga: '',
        histori_nominal: 0,
        keterangan: '',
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
                akun: string;
                dana: string;
                page: number;
                per_page: number;
            }> = {},
        ) => {
            const q: Record<string, string | number> = {
                per_page: override.per_page ?? filter.per_page,
            };
            const s = override.search !== undefined ? override.search : debouncedSearch;
            const d1 = override.dari !== undefined ? override.dari : filter.dari;
            const d2 = override.sampai !== undefined ? override.sampai : filter.sampai;
            const bln = override.bulan !== undefined ? override.bulan : filter.bulan;
            const ak = override.akun !== undefined ? override.akun : filter.akun;
            const dn = override.dana !== undefined ? override.dana : filter.dana;

            if (s.trim()) q.search = s.trim();
            if (d1) q.dari = d1;
            if (d2) q.sampai = d2;
            if (bln) q.bulan = bln;
            if (ak) q.akun = ak;
            if (dn) q.dana = dn;
            if (override.page && override.page > 1) q.page = override.page;

            router.get('/pkp/keuangan/verifikasi', q, {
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

    const bukaUbah = React.useCallback(
        (row: VerifikasiRow, dariDetail = false) => {
            form.clearErrors();
            setEditId(row.id);
            setKembaliKeDetail(dariDetail);
            form.setData({
                tanggal: row.tanggal || hariIniLokal(),
                pemohon: row.pemohon,
                penerima: row.penerima,
                uraian: row.uraian,
                kredit: row.kredit,
                akun_keuangan: row.akun_keuangan,
                jenis_dana: row.jenis_dana,
                program: row.program,
                bidang: row.bidang,
                pm_orang: row.pm_orang,
                pm_lembaga: row.pm_lembaga,
                histori_nominal: row.histori_nominal,
                keterangan: row.keterangan,
                kembali_ke_detail: dariDetail,
            });
            setKreditDisplay(row.kredit > 0 ? formatInputDesimal(String(row.kredit).replace('.', ',')) : '');
            setHistoriDisplay(row.histori_nominal > 0 ? formatInputDesimal(String(row.histori_nominal).replace('.', ',')) : '');
            setEditModalOpen(true);
        },
        // eslint-disable-next-line react-hooks/exhaustive-deps
        [],
    );

    React.useEffect(() => {
        if (edit_item) {
            bukaUbah(edit_item, true);
        }
    }, [edit_item, bukaUbah]);

    const submitUnggah = (e: React.FormEvent) => {
        e.preventDefault();
        if (!uploadFile) return;
        setUploading(true);
        router.post(
            '/pkp/keuangan/verifikasi/unggah',
            { file: uploadFile },
            {
                forceFormData: true,
                preserveScroll: true,
                onFinish: () => setUploading(false),
                onSuccess: () => {
                    setUploadFile(null);
                    if (fileInputRef.current) fileInputRef.current.value = '';
                },
            },
        );
    };

    const submitEdit = (e: React.FormEvent) => {
        e.preventDefault();
        if (!editId) return;
        form.transform((d) => ({ ...d, kembali_ke_detail: kembaliKeDetail }));
        form.put(`/pkp/keuangan/verifikasi/${editId}`, {
            preserveScroll: true,
            onSuccess: () => {
                setEditModalOpen(false);
                setSelectedIds([]);
            },
        });
    };

    const konfirmasiHapus = () => {
        router.delete('/pkp/keuangan/verifikasi/massal', {
            data: { ids: selectedIds },
            preserveScroll: true,
            onSuccess: () => {
                setHapusDialogOpen(false);
                setSelectedIds([]);
            },
        });
    };

    const activeFilterCount = [filter.dari, filter.sampai, filter.bulan, filter.akun, filter.dana].filter(Boolean).length;

    const queryCetak = React.useMemo(() => {
        const p = new URLSearchParams();
        if (filter.search) p.set('search', filter.search);
        if (filter.dari) p.set('dari', filter.dari);
        if (filter.sampai) p.set('sampai', filter.sampai);
        if (filter.bulan) p.set('bulan', filter.bulan);
        if (filter.akun) p.set('akun', filter.akun);
        if (filter.dana) p.set('dana', filter.dana);
        return p.toString();
    }, [filter]);

    const akunFilterOptions = React.useMemo<ComboboxOption[]>(
        () => [{ value: '', label: 'Semua Akun' }, ...opsi.akun_filter.map((a) => ({ value: a, label: a }))],
        [opsi.akun_filter],
    );

    const semuaTerpilih = items.length > 0 && selectedIds.length === items.length;
    const sebagianTerpilih = selectedIds.length > 0 && selectedIds.length < items.length;
    const totalTerpilih = React.useMemo(
        () => items.filter((r) => selectedIds.includes(r.id)).reduce((acc, r) => acc + r.kredit, 0),
        [items, selectedIds],
    );

    return (
        <AppLayout breadcrumbs={breadcrumbs}>
            <Head title="Verifikasi Data" />

            <div className="mx-auto flex w-full max-w-[1400px] flex-1 flex-col gap-4 p-4 sm:p-6">
                {/* HEADER */}
                <div>
                    <h1 className="font-display text-foreground text-xl font-semibold tracking-tight sm:text-[22px]">Verifikasi Data</h1>
                    <p className="text-muted-foreground mt-0.5 text-sm">
                        Impor, penyaringan duplikat otomatis, dan verifikasi arsip pengeluaran dari berkas Excel.
                    </p>
                </div>

                {/* 3 KARTU STATISTIK */}
                <div className="grid grid-cols-1 gap-4 sm:grid-cols-3">
                    <div className="bg-card border-border flex items-start gap-3.5 rounded-2xl border p-4 shadow-xs">
                        <span className="bg-success-soft text-success inline-flex h-10 w-10 shrink-0 items-center justify-center rounded-xl">
                            <FileCheck2 className="h-5 w-5" aria-hidden="true" />
                        </span>
                        <div className="min-w-0">
                            <p className="text-muted-foreground text-xs font-medium">Total Data</p>
                            <p className="text-foreground mt-1 text-2xl leading-8 font-semibold tabular-nums">
                                {formatAngka(ringkasan.total_data)} <span className="text-muted-foreground text-sm font-medium">baris</span>
                            </p>
                            <p className="text-muted-foreground mt-1 text-xs">
                                {ringkasan.ada_filter ? 'Hasil sesuai filter aktif' : 'Seluruh data terverifikasi'}
                            </p>
                        </div>
                    </div>

                    <div className="bg-card border-border flex items-start gap-3.5 rounded-2xl border p-4 shadow-xs">
                        <span className="bg-primary-soft text-primary inline-flex h-10 w-10 shrink-0 items-center justify-center rounded-xl">
                            <Wallet className="h-5 w-5" aria-hidden="true" />
                        </span>
                        <div className="min-w-0">
                            <p className="text-muted-foreground text-xs font-medium">Total Nominal</p>
                            <p className="text-foreground mt-1 text-xl leading-8 font-semibold tabular-nums">
                                {formatRupiahVerifikasi(ringkasan.total_nominal)}
                            </p>
                            <p className="text-muted-foreground mt-1 text-xs">Akumulasi nilai kredit terverifikasi</p>
                        </div>
                    </div>

                    <div className="bg-card border-border flex items-start gap-3.5 rounded-2xl border p-4 shadow-xs">
                        <span className="bg-surface-subtle text-muted-foreground inline-flex h-10 w-10 shrink-0 items-center justify-center rounded-xl">
                            <Clock className="h-5 w-5" aria-hidden="true" />
                        </span>
                        <div className="min-w-0">
                            <p className="text-muted-foreground text-xs font-medium">Terakhir Diunggah</p>
                            <p className="text-foreground mt-1 text-lg leading-8 font-semibold tabular-nums">
                                {ringkasan.terakhir_diunggah === '—' ? '-' : ringkasan.terakhir_diunggah}
                            </p>
                            <p className="text-muted-foreground mt-1 text-xs">Zona waktu WIB</p>
                        </div>
                    </div>
                </div>

                {/* PANEL UNGGAH EXCEL */}
                <section className="bg-card border-border rounded-2xl border p-4 shadow-xs sm:p-5">
                    <div className="flex flex-wrap items-center justify-between gap-3">
                        <div>
                            <h2 className="text-foreground text-sm font-semibold">Unggah Data Terverifikasi (.xlsx)</h2>
                            <p className="text-muted-foreground mt-0.5 text-xs">
                                Baris duplikat berdasarkan Tanggal, Pemohon, Penerima, Uraian, dan Kredit dilewati otomatis.
                            </p>
                        </div>
                        <Button asChild type="button" variant="outline" size="sm" className="h-9 gap-1.5">
                            <a href="/pkp/keuangan/verifikasi/template">
                                <Download className="h-3.5 w-3.5" aria-hidden="true" />
                                <span>Unduh Template</span>
                            </a>
                        </Button>
                    </div>

                    <form onSubmit={submitUnggah} className="mt-3.5 flex flex-col gap-2.5 sm:flex-row sm:items-center">
                        <div className="flex-1">
                            <Label htmlFor="verif-file" className="sr-only">
                                Pilih berkas Excel verifikasi
                            </Label>
                            <Input
                                ref={fileInputRef}
                                id="verif-file"
                                type="file"
                                accept=".xlsx"
                                onChange={(e) => setUploadFile(e.target.files?.[0] ?? null)}
                                className="h-10 sm:h-9"
                            />
                        </div>
                        <Button type="submit" disabled={!uploadFile || uploading} className="h-10 gap-1.5 sm:h-9">
                            <Upload className="h-4 w-4" aria-hidden="true" />
                            <span>{uploading ? 'Mengunggah...' : 'Unggah & Simpan'}</span>
                        </Button>
                    </form>
                </section>

                {/* PANEL DATA TERVERIFIKASI */}
                <section className="bg-card border-border overflow-hidden rounded-2xl border shadow-xs">
                    <div className="border-border flex flex-wrap items-center justify-between gap-3 border-b px-4 py-3.5">
                        <div className="flex items-center gap-2">
                            <h2 className="text-foreground text-sm font-semibold">Data Terverifikasi</h2>
                            <span className="bg-surface-subtle text-muted-foreground rounded-full px-2.5 py-0.5 text-xs font-semibold tabular-nums">
                                {formatAngka(pagination.total)} data
                            </span>
                        </div>

                        <div className="flex flex-wrap items-center gap-2">
                            <div className="w-full sm:w-56">
                                <InputCari value={search} onChange={setSearch} placeholder="Cari pemohon, penerima, uraian..." />
                            </div>

                            <BkuFilterPopover
                                activeCount={activeFilterCount}
                                title="Filter Data Terverifikasi"
                                onApply={() =>
                                    navigasiFilter({
                                        dari: fDari,
                                        sampai: fSampai,
                                        bulan: fBulan,
                                        akun: fAkun,
                                        dana: fDana,
                                        page: 1,
                                    })
                                }
                                onReset={() => {
                                    setFDari('');
                                    setFSampai('');
                                    setFBulan('');
                                    setFAkun('');
                                    setFDana('');
                                    navigasiFilter({ dari: '', sampai: '', bulan: '', akun: '', dana: '', page: 1 });
                                }}
                            >
                                <div className="grid grid-cols-2 gap-2.5">
                                    <div className="space-y-1">
                                        <Label htmlFor="vf-dari" className="text-xs">
                                            Dari Tanggal
                                        </Label>
                                        <Input
                                            id="vf-dari"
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
                                        <Label htmlFor="vf-sampai" className="text-xs">
                                            Sampai Tanggal
                                        </Label>
                                        <Input
                                            id="vf-sampai"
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
                                    <Label htmlFor="vf-bulan" className="text-xs">
                                        Bulan
                                    </Label>
                                    <Input
                                        id="vf-bulan"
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
                                    <Label htmlFor="vf-akun" className="text-xs">
                                        Akun Keuangan
                                    </Label>
                                    <Combobox
                                        id="vf-akun"
                                        options={akunFilterOptions}
                                        value={fAkun}
                                        onChange={setFAkun}
                                        placeholder="Semua Akun"
                                        searchPlaceholder="Cari akun..."
                                    />
                                </div>

                                <div className="space-y-1">
                                    <Label htmlFor="vf-dana" className="text-xs">
                                        Jenis Dana
                                    </Label>
                                    <Select value={fDana || '__all__'} onValueChange={(v) => setFDana(v === '__all__' ? '' : v)}>
                                        <SelectTrigger id="vf-dana" className="h-9 text-xs">
                                            <SelectValue placeholder="Semua Jenis Dana" />
                                        </SelectTrigger>
                                        <SelectContent>
                                            <SelectItem value="__all__">Semua Jenis Dana</SelectItem>
                                            {opsi.jenis_dana.map((jd) => (
                                                <SelectItem key={jd} value={jd}>
                                                    {jd}
                                                </SelectItem>
                                            ))}
                                        </SelectContent>
                                    </Select>
                                </div>
                            </BkuFilterPopover>

                            <Button asChild variant="outline" className="h-10 gap-1.5 sm:h-9">
                                <a
                                    href={`/pkp/keuangan/verifikasi/cetak${queryCetak ? `?${queryCetak}` : ''}`}
                                    target="_blank"
                                    rel="noreferrer"
                                >
                                    <Printer className="h-4 w-4" aria-hidden="true" />
                                    <span>Cetak PDF</span>
                                </a>
                            </Button>
                        </div>
                    </div>

                    <BkuBulkBar
                        count={selectedIds.length}
                        totalLabel={`Total ${formatRupiahVerifikasi(totalTerpilih)}`}
                        totalNominal={totalTerpilih}
                        onCancel={() => setSelectedIds([])}
                    >
                        {selectedIds.length === 1 && (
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

                    {items.length === 0 ? (
                        <div className="p-6">
                            <EmptyState
                                title="Belum ada data terverifikasi"
                                description={
                                    filter.search || activeFilterCount > 0
                                        ? 'Tidak ada data terverifikasi yang cocok dengan filter pencarian aktif.'
                                        : 'Unduh template Excel di atas lalu unggah berkas .xlsx untuk memasukkan data terverifikasi.'
                                }
                            />
                        </div>
                    ) : (
                        <>
                            <div className="overflow-x-auto">
                                <table className="w-full min-w-[940px] border-collapse text-sm">
                                    <thead className="bg-surface-subtle">
                                        <tr className="border-border text-muted-foreground border-b text-left text-[11px] font-semibold tracking-wider uppercase">
                                            <th className="w-10 px-3.5 py-3">
                                                <Checkbox
                                                    aria-label="Pilih semua data terverifikasi"
                                                    checked={semuaTerpilih ? true : sebagianTerpilih ? 'indeterminate' : false}
                                                    onCheckedChange={(v) => setSelectedIds(v ? items.map((r) => r.id) : [])}
                                                />
                                            </th>
                                            <th className="w-12 px-3 py-3">No</th>
                                            <th className="w-28 px-3 py-3">Tanggal</th>
                                            <th className="min-w-[180px] px-3 py-3">Pemohon &amp; Penerima</th>
                                            <th className="min-w-[220px] px-3 py-3">Uraian</th>
                                            <th className="min-w-[190px] px-3 py-3">Akun &amp; Program</th>
                                            <th className="w-32 px-3 py-3">Jenis Dana</th>
                                            <th className="w-36 px-3.5 py-3 text-right">Kredit (Rp)</th>
                                        </tr>
                                    </thead>
                                    <tbody className="divide-border divide-y">
                                        {items.map((row, idx) => {
                                            const checked = selectedIds.includes(row.id);
                                            return (
                                                <tr
                                                    key={row.id}
                                                    onClick={() => router.visit(`/pkp/keuangan/verifikasi/${row.id}`)}
                                                    className={`hover:bg-surface-subtle cursor-pointer transition-colors ${checked ? 'bg-primary-soft/50' : ''}`}
                                                >
                                                    <td className="px-3.5 py-3" onClick={(e) => e.stopPropagation()}>
                                                        <Checkbox
                                                            aria-label={`Pilih ${row.pemohon}`}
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
                                                            href={`/pkp/keuangan/verifikasi/${row.id}`}
                                                            onClick={(e) => e.stopPropagation()}
                                                            className="text-foreground hover:text-primary font-medium"
                                                        >
                                                            {row.pemohon}
                                                        </Link>
                                                        <p className="text-muted-foreground mt-0.5 text-xs">Penerima: {row.penerima}</p>
                                                    </td>
                                                    <td className="text-foreground max-w-[260px] px-3 py-3 text-xs leading-relaxed">
                                                        <p className="line-clamp-2">{row.uraian || '-'}</p>
                                                    </td>
                                                    <td className="px-3 py-3 text-xs">
                                                        <p className="text-foreground font-medium">{row.akun_keuangan || '-'}</p>
                                                        <p className="text-muted-foreground mt-0.5">{row.program_label || '-'}</p>
                                                    </td>
                                                    <td className="px-3 py-3">
                                                        <span
                                                            className={`inline-block rounded-full border px-2.5 py-0.5 text-[11px] font-semibold whitespace-nowrap ${badgeJenisDanaClass(row.jenis_dana)}`}
                                                        >
                                                            {row.jenis_dana || '-'}
                                                        </span>
                                                    </td>
                                                    <td className="text-foreground px-3.5 py-3 text-right text-xs font-semibold whitespace-nowrap tabular-nums">
                                                        {formatRupiahVerifikasi(row.kredit)}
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

            {/* MODAL UBAH DATA VERIFIKASI */}
            <Dialog open={editModalOpen} onOpenChange={setEditModalOpen}>
                <DialogContent className="max-h-[92vh] overflow-y-auto sm:max-w-[720px]">
                    <form onSubmit={submitEdit} className="space-y-4">
                        <DialogHeader>
                            <DialogTitle>Ubah Data Terverifikasi</DialogTitle>
                            <DialogDescription>Perbarui informasi transaksi hasil verifikasi.</DialogDescription>
                        </DialogHeader>

                        <div className="grid grid-cols-1 gap-3.5 sm:grid-cols-2">
                            <div className="space-y-1.5">
                                <Label htmlFor="ve-tgl">
                                    Tanggal <span className="text-destructive">*</span>
                                </Label>
                                <Input
                                    id="ve-tgl"
                                    type="date"
                                    required
                                    value={form.data.tanggal}
                                    onChange={(e) => form.setData('tanggal', e.target.value)}
                                />
                            </div>
                            <div className="space-y-1.5">
                                <Label htmlFor="ve-kredit">
                                    Kredit (Rp) <span className="text-destructive">*</span>
                                </Label>
                                <Input
                                    id="ve-kredit"
                                    inputMode="decimal"
                                    value={kreditDisplay}
                                    onChange={(e) => {
                                        const fmt = formatInputDesimal(e.target.value);
                                        setKreditDisplay(fmt);
                                        form.setData('kredit', parseInputDesimal(fmt));
                                    }}
                                    className="tabular-nums"
                                />
                                {form.errors.kredit && <p className="text-destructive text-xs">{form.errors.kredit}</p>}
                            </div>
                            <div className="space-y-1.5">
                                <Label htmlFor="ve-pemohon">
                                    Pemohon <span className="text-destructive">*</span>
                                </Label>
                                <Input
                                    id="ve-pemohon"
                                    required
                                    value={form.data.pemohon}
                                    onChange={(e) => form.setData('pemohon', e.target.value)}
                                />
                            </div>
                            <div className="space-y-1.5">
                                <Label htmlFor="ve-penerima">
                                    Penerima <span className="text-destructive">*</span>
                                </Label>
                                <Input
                                    id="ve-penerima"
                                    required
                                    value={form.data.penerima}
                                    onChange={(e) => form.setData('penerima', e.target.value)}
                                />
                            </div>
                            <div className="space-y-1.5 sm:col-span-2">
                                <Label htmlFor="ve-uraian">Uraian</Label>
                                <textarea
                                    id="ve-uraian"
                                    rows={2}
                                    value={form.data.uraian}
                                    onChange={(e) => form.setData('uraian', e.target.value)}
                                    className="border-input bg-background ring-offset-background placeholder:text-muted-foreground focus-visible:ring-ring flex w-full rounded-md border px-3 py-2 text-sm focus-visible:ring-2 focus-visible:outline-hidden"
                                />
                            </div>
                            <div className="space-y-1.5 sm:col-span-2">
                                <Label htmlFor="ve-akun">Akun Keuangan</Label>
                                <Input
                                    id="ve-akun"
                                    list="verif-akun-list"
                                    value={form.data.akun_keuangan}
                                    onChange={(e) => form.setData('akun_keuangan', e.target.value)}
                                />
                                <datalist id="verif-akun-list">
                                    {opsi.akun_datalist.map((a) => (
                                        <option key={a} value={a} />
                                    ))}
                                </datalist>
                            </div>
                            <div className="space-y-1.5">
                                <Label htmlFor="ve-dana">Jenis Dana</Label>
                                <Select
                                    value={form.data.jenis_dana || '__none__'}
                                    onValueChange={(v) => form.setData('jenis_dana', v === '__none__' ? '' : v)}
                                >
                                    <SelectTrigger id="ve-dana" className="h-9">
                                        <SelectValue placeholder="Pilih jenis dana" />
                                    </SelectTrigger>
                                    <SelectContent>
                                        <SelectItem value="__none__">-</SelectItem>
                                        {opsi.jenis_dana.map((jd) => (
                                            <SelectItem key={jd} value={jd}>
                                                {jd}
                                            </SelectItem>
                                        ))}
                                    </SelectContent>
                                </Select>
                            </div>
                            <div className="space-y-1.5">
                                <Label htmlFor="ve-program">Program</Label>
                                <Input
                                    id="ve-program"
                                    list="verif-program-list"
                                    value={form.data.program}
                                    onChange={(e) => form.setData('program', e.target.value)}
                                />
                                <datalist id="verif-program-list">
                                    {opsi.program.map((p) => (
                                        <option key={p} value={p} />
                                    ))}
                                </datalist>
                            </div>
                            <div className="space-y-1.5">
                                <Label htmlFor="ve-bidang">Bidang</Label>
                                <Input id="ve-bidang" value={form.data.bidang} onChange={(e) => form.setData('bidang', e.target.value)} />
                            </div>
                            <div className="space-y-1.5">
                                <Label htmlFor="ve-pm-orang">PM (Orang)</Label>
                                <Input
                                    id="ve-pm-orang"
                                    type="number"
                                    min={0}
                                    value={form.data.pm_orang}
                                    onChange={(e) => form.setData('pm_orang', Math.max(0, parseInt(e.target.value || '0', 10) || 0))}
                                    className="tabular-nums"
                                />
                            </div>
                            <div className="space-y-1.5">
                                <Label htmlFor="ve-pm-lembaga">PM (Lembaga)</Label>
                                <Input
                                    id="ve-pm-lembaga"
                                    value={form.data.pm_lembaga}
                                    onChange={(e) => form.setData('pm_lembaga', e.target.value)}
                                />
                            </div>
                            <div className="space-y-1.5">
                                <Label htmlFor="ve-histori">Histori Nominal (Rp)</Label>
                                <Input
                                    id="ve-histori"
                                    inputMode="decimal"
                                    value={historiDisplay}
                                    onChange={(e) => {
                                        const fmt = formatInputDesimal(e.target.value);
                                        setHistoriDisplay(fmt);
                                        form.setData('histori_nominal', parseInputDesimal(fmt));
                                    }}
                                    className="tabular-nums"
                                />
                            </div>
                            <div className="space-y-1.5 sm:col-span-2">
                                <Label htmlFor="ve-ket">Keterangan</Label>
                                <textarea
                                    id="ve-ket"
                                    rows={2}
                                    value={form.data.keterangan}
                                    onChange={(e) => form.setData('keterangan', e.target.value)}
                                    className="border-input bg-background ring-offset-background placeholder:text-muted-foreground focus-visible:ring-ring flex w-full rounded-md border px-3 py-2 text-sm focus-visible:ring-2 focus-visible:outline-hidden"
                                />
                            </div>
                        </div>

                        <DialogFooter>
                            <Button type="button" variant="outline" onClick={() => setEditModalOpen(false)}>
                                Batal
                            </Button>
                            <Button type="submit" disabled={form.processing}>
                                {form.processing ? 'Menyimpan...' : 'Simpan Perubahan'}
                            </Button>
                        </DialogFooter>
                    </form>
                </DialogContent>
            </Dialog>

            {/* KONFIRMASI HAPUS */}
            <AlertDialog open={hapusDialogOpen} onOpenChange={setHapusDialogOpen}>
                <AlertDialogContent>
                    <AlertDialogHeader>
                        <AlertDialogTitle>Hapus {selectedIds.length} data terverifikasi?</AlertDialogTitle>
                        <AlertDialogDescription>Data terpilih akan dihapus dari arsip verifikasi.</AlertDialogDescription>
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
