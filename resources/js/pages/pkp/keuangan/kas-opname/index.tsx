import { EmptyState } from '@/components/app';
import { BkuBulkBar } from '@/components/pkp/bku/bku-bulk-bar';
import { formatRpBulat } from '@/components/pkp/bku/bku-helpers';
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
import { Dialog, DialogContent, DialogDescription, DialogFooter, DialogHeader, DialogTitle } from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import AppLayout from '@/layouts/app-layout';
import { formatAngka } from '@/lib/format';
import { type BreadcrumbItem } from '@/types';
import { Head, Link, router, useForm, usePage } from '@inertiajs/react';
import { Calendar, CheckCircle2, Coins, History, Pencil, Printer, Save, Trash2, Wallet } from 'lucide-react';
import * as React from 'react';

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'PKP', href: '/pkp' },
    { title: 'Keuangan', href: '/pkp/keuangan' },
    { title: 'Cash Opname', href: '/pkp/keuangan/kas-opname' },
];

type PecahanKey =
    | 'kertas_100000'
    | 'kertas_50000'
    | 'kertas_20000'
    | 'kertas_10000'
    | 'kertas_5000'
    | 'kertas_2000'
    | 'kertas_1000'
    | 'logam_1000'
    | 'logam_500'
    | 'logam_200'
    | 'logam_100'
    | 'logam_50';

interface PecahanDef {
    kolom: PecahanKey;
    nominal: number;
    label: string;
}

interface OpnameRow {
    id: number;
    tanggal: string;
    tanggal_label: string;
    kertas_100000: number;
    kertas_50000: number;
    kertas_20000: number;
    kertas_10000: number;
    kertas_5000: number;
    kertas_2000: number;
    kertas_1000: number;
    logam_1000: number;
    logam_500: number;
    logam_200: number;
    logam_100: number;
    logam_50: number;
    total_kertas: number;
    total_logam: number;
    total_tunai: number;
    saldo_accounting: number;
    selisih: number;
    keterangan: string;
}

interface Props {
    ringkasan: {
        total_debit: number;
        total_kredit: number;
        saldo_accounting: number;
        total_riwayat: number;
        tanggal_hari_ini: string;
        tanggal_teks: string;
    };
    terakhir: OpnameRow | null;
    items: OpnameRow[];
    pagination: PaginationMeta;
    opsi: {
        kertas: PecahanDef[];
        logam: PecahanDef[];
    };
    akses: {
        boleh_kelola: boolean;
    };
}

type OpnameFormState = {
    id: string | number;
    tanggal: string;
    keterangan: string;
    kertas_100000: number;
    kertas_50000: number;
    kertas_20000: number;
    kertas_10000: number;
    kertas_5000: number;
    kertas_2000: number;
    kertas_1000: number;
    logam_1000: number;
    logam_500: number;
    logam_200: number;
    logam_100: number;
    logam_50: number;
};

const DRAFT_KEY = 'co_draft';
const LAST_SIG_KEY = 'co_last';

function buatDefaultForm(tanggal: string, sumber: OpnameRow | null): OpnameFormState {
    return {
        id: '',
        tanggal,
        keterangan: sumber?.keterangan ?? '',
        kertas_100000: sumber?.kertas_100000 ?? 0,
        kertas_50000: sumber?.kertas_50000 ?? 0,
        kertas_20000: sumber?.kertas_20000 ?? 0,
        kertas_10000: sumber?.kertas_10000 ?? 0,
        kertas_5000: sumber?.kertas_5000 ?? 0,
        kertas_2000: sumber?.kertas_2000 ?? 0,
        kertas_1000: sumber?.kertas_1000 ?? 0,
        logam_1000: sumber?.logam_1000 ?? 0,
        logam_500: sumber?.logam_500 ?? 0,
        logam_200: sumber?.logam_200 ?? 0,
        logam_100: sumber?.logam_100 ?? 0,
        logam_50: sumber?.logam_50 ?? 0,
    };
}

function hitungTotal(state: OpnameFormState, kertas: PecahanDef[], logam: PecahanDef[]) {
    const totalKertas = kertas.reduce((acc, p) => acc + (Number(state[p.kolom]) || 0) * p.nominal, 0);
    const totalLogam = logam.reduce((acc, p) => acc + (Number(state[p.kolom]) || 0) * p.nominal, 0);
    return {
        totalKertas,
        totalLogam,
        totalTunai: totalKertas + totalLogam,
    };
}

export default function BkuCashOpnameIndex({ ringkasan, terakhir, items, pagination, opsi, akses }: Props) {
    const { flash } = usePage<{ flash?: { saved_opname_id?: number | null } }>().props;
    const cetakSetelahSimpanRef = React.useRef(false);

    const dbSignature = React.useMemo(
        () => (terakhir ? `${terakhir.id}:${terakhir.total_tunai}:${terakhir.tanggal}` : 'none'),
        [terakhir],
    );

    const initialForm = React.useMemo<OpnameFormState>(() => {
        const fallback = buatDefaultForm(ringkasan.tanggal_hari_ini, terakhir);
        if (typeof window === 'undefined') return fallback;
        try {
            const savedSig = window.localStorage.getItem(LAST_SIG_KEY);
            const rawDraft = window.localStorage.getItem(DRAFT_KEY);
            if (savedSig === dbSignature && rawDraft) {
                const parsed = JSON.parse(rawDraft) as Partial<OpnameFormState>;
                return { ...fallback, ...parsed, id: '' };
            }
            window.localStorage.setItem(LAST_SIG_KEY, dbSignature);
        } catch {
            // Abaikan error storage
        }
        return fallback;
    }, [ringkasan.tanggal_hari_ini, terakhir, dbSignature]);

    const form = useForm<OpnameFormState>(initialForm);
    const editForm = useForm<OpnameFormState>(buatDefaultForm(ringkasan.tanggal_hari_ini, null));

    const [selectedIds, setSelectedIds] = React.useState<number[]>([]);
    const [editModalOpen, setEditModalOpen] = React.useState(false);
    const [hapusDialogOpen, setHapusDialogOpen] = React.useState(false);

    // Simpan draf otomatis ke localStorage
    React.useEffect(() => {
        try {
            window.localStorage.setItem(DRAFT_KEY, JSON.stringify(form.data));
            window.localStorage.setItem(LAST_SIG_KEY, dbSignature);
        } catch {
            // Abaikan
        }
    }, [form.data, dbSignature]);

    React.useEffect(() => {
        setSelectedIds([]);
    }, [items]);

    // Buka halaman cetak otomatis bila pengguna memilih "Simpan & Cetak"
    React.useEffect(() => {
        if (cetakSetelahSimpanRef.current && flash?.saved_opname_id) {
            cetakSetelahSimpanRef.current = false;
            window.open(`/pkp/keuangan/kas-opname/${flash.saved_opname_id}/cetak`, '_blank');
        }
    }, [flash?.saved_opname_id]);

    const ringkasForm = React.useMemo(
        () => hitungTotal(form.data, opsi.kertas, opsi.logam),
        [form.data, opsi.kertas, opsi.logam],
    );
    const selisihForm = ringkasForm.totalTunai - ringkasan.saldo_accounting;

    const ringkasEdit = React.useMemo(
        () => hitungTotal(editForm.data, opsi.kertas, opsi.logam),
        [editForm.data, opsi.kertas, opsi.logam],
    );
    const selisihEdit = ringkasEdit.totalTunai - ringkasan.saldo_accounting;

    const semuaTerpilih = items.length > 0 && selectedIds.length === items.length;
    const sebagianTerpilih = selectedIds.length > 0 && selectedIds.length < items.length;

    const submitUtama = (cetakJuga: boolean) => {
        cetakSetelahSimpanRef.current = cetakJuga;
        form.post('/pkp/keuangan/kas-opname', {
            preserveScroll: true,
            onSuccess: () => {
                try {
                    window.localStorage.removeItem(DRAFT_KEY);
                } catch {
                    // Abaikan
                }
            },
            onError: () => {
                cetakSetelahSimpanRef.current = false;
            },
        });
    };

    const bukaUbah = (row: OpnameRow) => {
        editForm.clearErrors();
        editForm.setData({
            id: row.id,
            tanggal: row.tanggal || ringkasan.tanggal_hari_ini,
            keterangan: row.keterangan || '',
            kertas_100000: row.kertas_100000,
            kertas_50000: row.kertas_50000,
            kertas_20000: row.kertas_20000,
            kertas_10000: row.kertas_10000,
            kertas_5000: row.kertas_5000,
            kertas_2000: row.kertas_2000,
            kertas_1000: row.kertas_1000,
            logam_1000: row.logam_1000,
            logam_500: row.logam_500,
            logam_200: row.logam_200,
            logam_100: row.logam_100,
            logam_50: row.logam_50,
        });
        setEditModalOpen(true);
    };

    const submitEdit = (e: React.FormEvent) => {
        e.preventDefault();
        editForm.post('/pkp/keuangan/kas-opname', {
            preserveScroll: true,
            onSuccess: () => {
                setEditModalOpen(false);
                setSelectedIds([]);
            },
        });
    };

    const konfirmasiHapus = () => {
        router.delete('/pkp/keuangan/kas-opname/massal', {
            data: { ids: selectedIds },
            preserveScroll: true,
            onSuccess: () => {
                setHapusDialogOpen(false);
                setSelectedIds([]);
            },
        });
    };

    const navigasiHalaman = (page: number, perPage: number) => {
        const q: Record<string, number> = { per_page: perPage };
        if (page > 1) q.page = page;
        router.get('/pkp/keuangan/kas-opname', q, { preserveState: true, preserveScroll: true, replace: true });
    };

    const statusSelisihBadge = (selisih: number) => {
        if (selisih === 0) {
            return { cls: 'bg-success-soft text-success border-success/20', label: 'Sesuai (Rp 0)' };
        }
        if (selisih > 0) {
            return { cls: 'bg-info-soft text-info border-info/20', label: `Lebih +${formatRpBulat(selisih)}` };
        }
        return { cls: 'bg-danger-soft text-danger border-danger/20', label: `Kurang ${formatRpBulat(selisih)}` };
    };

    const badgeForm = statusSelisihBadge(selisihForm);
    const badgeEdit = statusSelisihBadge(selisihEdit);

    return (
        <AppLayout breadcrumbs={breadcrumbs}>
            <Head title="Cash Opname" />

            <div className="mx-auto flex w-full max-w-[1400px] flex-1 flex-col gap-5 p-4 sm:p-6">
                {/* HEADER + 3 CHIPS */}
                <div className="flex flex-wrap items-start justify-between gap-3">
                    <div>
                        <h1 className="font-display text-foreground text-xl font-semibold tracking-tight sm:text-[22px]">Cash Opname</h1>
                        <p className="text-muted-foreground mt-0.5 text-sm">
                            Perhitungan fisik uang kas dan perbandingan terhadap saldo buku akuntansi.
                        </p>
                    </div>

                    <div className="flex flex-wrap items-center gap-2">
                        <span className="bg-card border-border text-foreground inline-flex items-center gap-1.5 rounded-full border px-3 py-1.5 text-xs font-medium tabular-nums shadow-xs">
                            <Wallet className="text-primary h-3.5 w-3.5" aria-hidden="true" />
                            <span>Saldo Akuntansi: {formatRpBulat(ringkasan.saldo_accounting)}</span>
                        </span>
                        <span className="bg-card border-border text-foreground inline-flex items-center gap-1.5 rounded-full border px-3 py-1.5 text-xs font-medium tabular-nums shadow-xs">
                            <History className="text-muted-foreground h-3.5 w-3.5" aria-hidden="true" />
                            <span>{formatAngka(ringkasan.total_riwayat)} riwayat opname</span>
                        </span>
                        <span className="bg-card border-border text-muted-foreground inline-flex items-center gap-1.5 rounded-full border px-3 py-1.5 text-xs font-medium shadow-xs">
                            <Calendar className="h-3.5 w-3.5" aria-hidden="true" />
                            <span>{ringkasan.tanggal_teks}</span>
                        </span>
                    </div>
                </div>

                {/* FORM 2 KOLOM (KIRI: PECAHAN, KANAN: STICKY RINGKASAN) */}
                {akses.boleh_kelola && (
                    <form
                        onSubmit={(e) => {
                            e.preventDefault();
                            submitUtama(false);
                        }}
                        className="grid grid-cols-1 items-start gap-4 xl:grid-cols-[1fr_360px]"
                    >
                        {/* KIRI: INPUT TANGGAL, KETERANGAN, UANG KERTAS & UANG LOGAM */}
                        <div className="bg-card border-border space-y-5 rounded-2xl border p-4 shadow-xs sm:p-5">
                            <div className="grid grid-cols-1 gap-3.5 sm:grid-cols-[200px_1fr]">
                                <div className="space-y-1.5">
                                    <Label htmlFor="co-tanggal">
                                        Tanggal Opname <span className="text-destructive">*</span>
                                    </Label>
                                    <Input
                                        id="co-tanggal"
                                        type="date"
                                        required
                                        value={form.data.tanggal}
                                        onChange={(e) => form.setData('tanggal', e.target.value)}
                                    />
                                    {form.errors.tanggal && <p className="text-destructive text-xs">{form.errors.tanggal}</p>}
                                </div>
                                <div className="space-y-1.5">
                                    <Label htmlFor="co-ket">Keterangan</Label>
                                    <Input
                                        id="co-ket"
                                        placeholder="Catatan pemeriksaan kas (opsional)"
                                        value={form.data.keterangan}
                                        onChange={(e) => form.setData('keterangan', e.target.value)}
                                    />
                                </div>
                            </div>

                            <div className="grid grid-cols-1 gap-4 lg:grid-cols-2">
                                {/* UANG KERTAS */}
                                <div className="border-border overflow-hidden rounded-xl border">
                                    <div className="bg-surface-subtle border-border flex items-center justify-between border-b px-3.5 py-2.5">
                                        <span className="text-foreground text-xs font-semibold">Uang Kertas</span>
                                        <span className="text-primary text-xs font-semibold tabular-nums">
                                            {formatRpBulat(ringkasForm.totalKertas)}
                                        </span>
                                    </div>
                                    <div className="divide-border divide-y">
                                        {opsi.kertas.map((p) => {
                                            const qty = Number(form.data[p.kolom]) || 0;
                                            return (
                                                <div key={p.kolom} className="grid grid-cols-[100px_92px_1fr] items-center gap-2 px-3.5 py-2">
                                                    <Label htmlFor={`co-${p.kolom}`} className="text-foreground text-xs font-medium tabular-nums">
                                                        {p.label}
                                                    </Label>
                                                    <Input
                                                        id={`co-${p.kolom}`}
                                                        type="number"
                                                        min={0}
                                                        value={qty}
                                                        onFocus={(e) => e.currentTarget.select()}
                                                        onChange={(e) =>
                                                            form.setData(p.kolom, Math.max(0, parseInt(e.target.value || '0', 10) || 0))
                                                        }
                                                        className="h-8 text-right text-xs tabular-nums"
                                                    />
                                                    <span className="text-muted-foreground text-right text-xs font-medium tabular-nums">
                                                        {formatRpBulat(qty * p.nominal)}
                                                    </span>
                                                </div>
                                            );
                                        })}
                                    </div>
                                </div>

                                {/* UANG LOGAM */}
                                <div className="border-border overflow-hidden rounded-xl border">
                                    <div className="bg-surface-subtle border-border flex items-center justify-between border-b px-3.5 py-2.5">
                                        <span className="text-foreground inline-flex items-center gap-1.5 text-xs font-semibold">
                                            <Coins className="text-muted-foreground h-3.5 w-3.5" aria-hidden="true" />
                                            <span>Uang Logam</span>
                                        </span>
                                        <span className="text-primary text-xs font-semibold tabular-nums">
                                            {formatRpBulat(ringkasForm.totalLogam)}
                                        </span>
                                    </div>
                                    <div className="divide-border divide-y">
                                        {opsi.logam.map((p) => {
                                            const qty = Number(form.data[p.kolom]) || 0;
                                            return (
                                                <div key={p.kolom} className="grid grid-cols-[100px_92px_1fr] items-center gap-2 px-3.5 py-2">
                                                    <Label htmlFor={`co-${p.kolom}`} className="text-foreground text-xs font-medium tabular-nums">
                                                        {p.label}
                                                    </Label>
                                                    <Input
                                                        id={`co-${p.kolom}`}
                                                        type="number"
                                                        min={0}
                                                        value={qty}
                                                        onFocus={(e) => e.currentTarget.select()}
                                                        onChange={(e) =>
                                                            form.setData(p.kolom, Math.max(0, parseInt(e.target.value || '0', 10) || 0))
                                                        }
                                                        className="h-8 text-right text-xs tabular-nums"
                                                    />
                                                    <span className="text-muted-foreground text-right text-xs font-medium tabular-nums">
                                                        {formatRpBulat(qty * p.nominal)}
                                                    </span>
                                                </div>
                                            );
                                        })}
                                    </div>
                                </div>
                            </div>
                        </div>

                        {/* KANAN: RINGKASAN STICKY */}
                        <aside className="bg-card border-border space-y-4 rounded-2xl border p-4 shadow-xs sm:p-5 xl:sticky xl:top-20">
                            <h2 className="text-foreground text-sm font-semibold">Ringkasan Cash Opname</h2>

                            <div className="space-y-2 text-sm">
                                <div className="flex items-center justify-between">
                                    <span className="text-muted-foreground text-xs">Total Uang Kertas</span>
                                    <span className="text-foreground font-medium tabular-nums">{formatRpBulat(ringkasForm.totalKertas)}</span>
                                </div>
                                <div className="flex items-center justify-between">
                                    <span className="text-muted-foreground text-xs">Total Uang Logam</span>
                                    <span className="text-foreground font-medium tabular-nums">{formatRpBulat(ringkasForm.totalLogam)}</span>
                                </div>
                                <div className="border-border flex items-center justify-between border-t pt-2.5">
                                    <span className="text-foreground text-xs font-semibold">Total Uang Tunai</span>
                                    <span className="text-primary text-lg font-semibold tabular-nums">
                                        {formatRpBulat(ringkasForm.totalTunai)}
                                    </span>
                                </div>
                            </div>

                            <div className="bg-surface-subtle border-border space-y-2 rounded-xl border p-3.5 text-xs">
                                <p className="text-muted-foreground font-semibold tracking-wider uppercase">Versi Akuntansi</p>
                                <div className="flex items-center justify-between">
                                    <span className="text-muted-foreground">Total Debit</span>
                                    <span className="text-success font-medium tabular-nums">{formatRpBulat(ringkasan.total_debit)}</span>
                                </div>
                                <div className="flex items-center justify-between">
                                    <span className="text-muted-foreground">Total Kredit</span>
                                    <span className="text-danger font-medium tabular-nums">{formatRpBulat(ringkasan.total_kredit)}</span>
                                </div>
                                <div className="border-border flex items-center justify-between border-t pt-2 font-semibold">
                                    <span className="text-foreground">Saldo Akhir</span>
                                    <span className="text-foreground tabular-nums">{formatRpBulat(ringkasan.saldo_accounting)}</span>
                                </div>
                            </div>

                            <div className={`flex items-center justify-between rounded-xl border px-3.5 py-2.5 text-xs font-semibold ${badgeForm.cls}`}>
                                <span className="inline-flex items-center gap-1.5">
                                    <CheckCircle2 className="h-4 w-4" aria-hidden="true" />
                                    <span>Selisih</span>
                                </span>
                                <span className="tabular-nums">{badgeForm.label}</span>
                            </div>

                            <div className="grid grid-cols-1 gap-2 sm:grid-cols-2">
                                <Button type="submit" disabled={form.processing} className="h-10 gap-1.5 sm:h-9">
                                    <Save className="h-4 w-4" aria-hidden="true" />
                                    <span>{form.processing ? 'Menyimpan...' : 'Simpan'}</span>
                                </Button>
                                <Button
                                    type="button"
                                    variant="outline"
                                    disabled={form.processing}
                                    className="h-10 gap-1.5 sm:h-9"
                                    onClick={() => submitUtama(true)}
                                >
                                    <Printer className="h-4 w-4" aria-hidden="true" />
                                    <span>Simpan &amp; Cetak</span>
                                </Button>
                            </div>
                        </aside>
                    </form>
                )}

                {/* PANEL RIWAYAT CASH OPNAME */}
                <section className="bg-card border-border overflow-hidden rounded-2xl border shadow-xs">
                    <div className="border-border flex flex-wrap items-center justify-between gap-2 border-b px-4 py-3.5">
                        <div className="flex items-center gap-2">
                            <h2 className="text-foreground text-sm font-semibold">Riwayat Cash Opname</h2>
                            <span className="bg-surface-subtle text-muted-foreground rounded-full px-2.5 py-0.5 text-xs font-semibold tabular-nums">
                                {formatAngka(pagination.total)} data
                            </span>
                        </div>
                    </div>

                    {akses.boleh_kelola && (
                        <BkuBulkBar count={selectedIds.length} onCancel={() => setSelectedIds([])}>
                            {selectedIds.length === 1 && (
                                <>
                                    <Button asChild type="button" size="sm" variant="secondary" className="h-9 gap-1 sm:h-8">
                                        <a href={`/pkp/keuangan/kas-opname/${selectedIds[0]}/cetak`} target="_blank" rel="noreferrer">
                                            <Printer className="h-3.5 w-3.5" aria-hidden="true" />
                                            <span>Cetak</span>
                                        </a>
                                    </Button>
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
                                </>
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
                                title="Belum ada riwayat cash opname"
                                description="Isi perhitungan fisik uang kertas dan uang logam pada formulir di atas lalu klik Simpan."
                            />
                        </div>
                    ) : (
                        <>
                            <div className="overflow-x-auto">
                                <table className="w-full min-w-[920px] border-collapse text-sm">
                                    <thead className="bg-surface-subtle">
                                        <tr className="border-border text-muted-foreground border-b text-left text-[11px] font-semibold tracking-wider uppercase">
                                            {akses.boleh_kelola && (
                                                <th className="w-10 px-3.5 py-3">
                                                    <Checkbox
                                                        aria-label="Pilih semua riwayat opname"
                                                        checked={semuaTerpilih ? true : sebagianTerpilih ? 'indeterminate' : false}
                                                        onCheckedChange={(v) => setSelectedIds(v ? items.map((r) => r.id) : [])}
                                                    />
                                                </th>
                                            )}
                                            <th className="w-12 px-3 py-3">No</th>
                                            <th className="w-28 px-3 py-3">Tanggal</th>
                                            <th className="px-3 py-3 text-right">Uang Kertas</th>
                                            <th className="px-3 py-3 text-right">Uang Logam</th>
                                            <th className="px-3 py-3 text-right">Total Tunai</th>
                                            <th className="px-3 py-3 text-right">Saldo Akuntansi</th>
                                            <th className="px-3 py-3 text-right">Selisih</th>
                                            <th className="min-w-[160px] px-3 py-3">Keterangan</th>
                                            <th className="w-20 px-3.5 py-3 text-right">Cetak</th>
                                        </tr>
                                    </thead>
                                    <tbody className="divide-border divide-y">
                                        {items.map((row, idx) => {
                                            const checked = selectedIds.includes(row.id);
                                            const b = statusSelisihBadge(row.selisih);
                                            return (
                                                <tr
                                                    key={row.id}
                                                    onClick={() => router.visit(`/pkp/keuangan/kas-opname/${row.id}`)}
                                                    className={`hover:bg-surface-subtle cursor-pointer transition-colors ${checked ? 'bg-primary-soft/50' : ''}`}
                                                >
                                                    {akses.boleh_kelola && (
                                                        <td className="px-3.5 py-3" onClick={(e) => e.stopPropagation()}>
                                                            <Checkbox
                                                                aria-label={`Pilih opname ${row.tanggal_label}`}
                                                                checked={checked}
                                                                onCheckedChange={(v) =>
                                                                    setSelectedIds((prev) =>
                                                                        v ? [...prev, row.id] : prev.filter((x) => x !== row.id),
                                                                    )
                                                                }
                                                            />
                                                        </td>
                                                    )}
                                                    <td className="text-muted-foreground px-3 py-3 text-xs tabular-nums">
                                                        {pagination.from + idx}
                                                    </td>
                                                    <td className="px-3 py-3 text-xs font-medium whitespace-nowrap tabular-nums">
                                                        <Link
                                                            href={`/pkp/keuangan/kas-opname/${row.id}`}
                                                            onClick={(e) => e.stopPropagation()}
                                                            className="text-foreground hover:text-primary"
                                                        >
                                                            {row.tanggal_label === '—' ? '-' : row.tanggal_label}
                                                        </Link>
                                                    </td>
                                                    <td className="text-foreground px-3 py-3 text-right text-xs tabular-nums">
                                                        {formatRpBulat(row.total_kertas)}
                                                    </td>
                                                    <td className="text-foreground px-3 py-3 text-right text-xs tabular-nums">
                                                        {formatRpBulat(row.total_logam)}
                                                    </td>
                                                    <td className="text-foreground px-3 py-3 text-right text-xs font-semibold tabular-nums">
                                                        {formatRpBulat(row.total_tunai)}
                                                    </td>
                                                    <td className="text-muted-foreground px-3 py-3 text-right text-xs tabular-nums">
                                                        {formatRpBulat(row.saldo_accounting)}
                                                    </td>
                                                    <td className="px-3 py-3 text-right">
                                                        <span
                                                            className={`inline-block rounded-full border px-2.5 py-0.5 text-[11px] font-semibold whitespace-nowrap tabular-nums ${b.cls}`}
                                                        >
                                                            {b.label}
                                                        </span>
                                                    </td>
                                                    <td className="text-muted-foreground max-w-[200px] truncate px-3 py-3 text-xs">
                                                        {row.keterangan || '-'}
                                                    </td>
                                                    <td className="px-3.5 py-3 text-right" onClick={(e) => e.stopPropagation()}>
                                                        <Button asChild type="button" variant="ghost" size="icon" className="h-8 w-8">
                                                            <a
                                                                href={`/pkp/keuangan/kas-opname/${row.id}/cetak`}
                                                                target="_blank"
                                                                rel="noreferrer"
                                                                aria-label={`Cetak berita acara cash opname ${row.tanggal_label}`}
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
                                perPageOptions={[10, 25, 50, 100]}
                                onPageChange={(p) => navigasiHalaman(p, pagination.per_page)}
                                onPerPageChange={(pp) => navigasiHalaman(1, pp)}
                            />
                        </>
                    )}
                </section>
            </div>

            {/* MODAL UBAH CASH OPNAME */}
            <Dialog open={editModalOpen} onOpenChange={setEditModalOpen}>
                <DialogContent className="max-h-[92vh] overflow-y-auto sm:max-w-[740px]">
                    <form onSubmit={submitEdit} className="space-y-4">
                        <DialogHeader>
                            <DialogTitle>Ubah Data Cash Opname</DialogTitle>
                            <DialogDescription>
                                Saldo akuntansi dihitung ulang dari posisi Debit dan Kredit saat data diperbarui.
                            </DialogDescription>
                        </DialogHeader>

                        <div className="grid grid-cols-1 gap-3 sm:grid-cols-2">
                            <div className="space-y-1.5">
                                <Label htmlFor="co-edit-tgl">Tanggal Opname</Label>
                                <Input
                                    id="co-edit-tgl"
                                    type="date"
                                    required
                                    value={editForm.data.tanggal}
                                    onChange={(e) => editForm.setData('tanggal', e.target.value)}
                                />
                            </div>
                            <div className="space-y-1.5">
                                <Label htmlFor="co-edit-ket">Keterangan</Label>
                                <Input
                                    id="co-edit-ket"
                                    value={editForm.data.keterangan}
                                    onChange={(e) => editForm.setData('keterangan', e.target.value)}
                                />
                            </div>
                        </div>

                        <div className="grid grid-cols-1 gap-3 sm:grid-cols-2">
                            <div className="border-border divide-border divide-y rounded-xl border">
                                <div className="bg-surface-subtle flex justify-between px-3 py-2 text-xs font-semibold">
                                    <span>Uang Kertas</span>
                                    <span className="tabular-nums">{formatRpBulat(ringkasEdit.totalKertas)}</span>
                                </div>
                                {opsi.kertas.map((p) => (
                                    <div key={p.kolom} className="grid grid-cols-[95px_80px_1fr] items-center gap-2 px-3 py-1.5">
                                        <Label htmlFor={`coe-${p.kolom}`} className="text-xs tabular-nums">
                                            {p.label}
                                        </Label>
                                        <Input
                                            id={`coe-${p.kolom}`}
                                            type="number"
                                            min={0}
                                            value={Number(editForm.data[p.kolom]) || 0}
                                            onFocus={(e) => e.currentTarget.select()}
                                            onChange={(e) =>
                                                editForm.setData(p.kolom, Math.max(0, parseInt(e.target.value || '0', 10) || 0))
                                            }
                                            className="h-8 text-right text-xs tabular-nums"
                                        />
                                        <span className="text-muted-foreground text-right text-xs tabular-nums">
                                            {formatRpBulat((Number(editForm.data[p.kolom]) || 0) * p.nominal)}
                                        </span>
                                    </div>
                                ))}
                            </div>

                            <div className="border-border divide-border divide-y rounded-xl border">
                                <div className="bg-surface-subtle flex justify-between px-3 py-2 text-xs font-semibold">
                                    <span>Uang Logam</span>
                                    <span className="tabular-nums">{formatRpBulat(ringkasEdit.totalLogam)}</span>
                                </div>
                                {opsi.logam.map((p) => (
                                    <div key={p.kolom} className="grid grid-cols-[95px_80px_1fr] items-center gap-2 px-3 py-1.5">
                                        <Label htmlFor={`coe-${p.kolom}`} className="text-xs tabular-nums">
                                            {p.label}
                                        </Label>
                                        <Input
                                            id={`coe-${p.kolom}`}
                                            type="number"
                                            min={0}
                                            value={Number(editForm.data[p.kolom]) || 0}
                                            onFocus={(e) => e.currentTarget.select()}
                                            onChange={(e) =>
                                                editForm.setData(p.kolom, Math.max(0, parseInt(e.target.value || '0', 10) || 0))
                                            }
                                            className="h-8 text-right text-xs tabular-nums"
                                        />
                                        <span className="text-muted-foreground text-right text-xs tabular-nums">
                                            {formatRpBulat((Number(editForm.data[p.kolom]) || 0) * p.nominal)}
                                        </span>
                                    </div>
                                ))}
                            </div>
                        </div>

                        <div className={`flex flex-wrap items-center justify-between gap-2 rounded-xl border px-3.5 py-2.5 text-xs font-semibold ${badgeEdit.cls}`}>
                            <span>Total Tunai: {formatRpBulat(ringkasEdit.totalTunai)}</span>
                            <span>{badgeEdit.label}</span>
                        </div>

                        <DialogFooter>
                            <Button type="button" variant="outline" onClick={() => setEditModalOpen(false)}>
                                Batal
                            </Button>
                            <Button type="submit" disabled={editForm.processing}>
                                {editForm.processing ? 'Menyimpan...' : 'Simpan Perubahan'}
                            </Button>
                        </DialogFooter>
                    </form>
                </DialogContent>
            </Dialog>

            {/* KONFIRMASI HAPUS */}
            <AlertDialog open={hapusDialogOpen} onOpenChange={setHapusDialogOpen}>
                <AlertDialogContent>
                    <AlertDialogHeader>
                        <AlertDialogTitle>Hapus {selectedIds.length} riwayat cash opname?</AlertDialogTitle>
                        <AlertDialogDescription>
                            Riwayat cash opname terpilih akan dihapus dari daftar arsip pemeriksaan kas.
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
