import { EmptyState, InputCari, NominalRupiah, PageHeader, StatusBadge } from '@/components/app';
import { Alert, AlertDescription } from '@/components/ui/alert';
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
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';
import { Tabs, TabsContent, TabsList, TabsTrigger } from '@/components/ui/tabs';
import AppLayout from '@/layouts/app-layout';
import { type BreadcrumbItem } from '@/types';
import { Head, Link, router } from '@inertiajs/react';
import { CheckCheck, Eye, Info, Lock, LockOpen, Plus, RefreshCw, RotateCcw, Settings2 } from 'lucide-react';
import * as React from 'react';

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'PKP', href: '/pkp' },
    { title: 'Keuangan', href: '/pkp/keuangan' },
    { title: 'Jurnal Umum', href: '/pkp/keuangan/jurnal' },
];

interface JurnalBaris {
    id: number;
    nomor: string;
    tanggal: string;
    tanggal_label: string;
    periode_label: string;
    periode_status: string;
    sumber: string;
    ref_tabel: string | null;
    ref_id: number | null;
    keterangan: string;
    total_debit: number;
    total_kredit: number;
    status: string;
    dibuat_oleh: string;
    diposting_oleh: string | null;
    boleh_diposting_user_ini: boolean;
}

interface PeriodeBaris {
    id: number;
    tahun: number;
    bulan: number;
    label: string;
    status: string;
    penutup: string | null;
    ditutup_at: string | null;
    alasan_buka_kembali: string | null;
}

interface Props {
    jurnal_list: JurnalBaris[];
    ringkasan: {
        total_draft: number;
        total_posted: number;
        total_batal: number;
        nominal_posted: number;
    };
    periode_list: PeriodeBaris[];
    tanggal_cutover: string | null;
    filter: {
        status: string;
        sumber: string;
        periode_id: string | number;
        cari: string;
    };
    akses: {
        boleh_kelola: boolean;
        boleh_posting: boolean;
        boleh_setujui: boolean;
    };
}

const LABEL_SUMBER: Record<string, string> = {
    otomatis: 'Otomatis',
    manual: 'Manual',
    saldo_awal: 'Saldo Awal',
    jurnal_balik: 'Jurnal Balik',
};

const LABEL_STATUS: Record<string, string> = {
    draft: 'Draft',
    posted: 'Posted',
    batal: 'Dibatalkan',
};

export default function JurnalIndex({ jurnal_list, ringkasan, periode_list, tanggal_cutover, filter, akses }: Props) {
    const [tab, setTab] = React.useState<'jurnal' | 'periode'>('jurnal');
    const [status, setStatus] = React.useState(filter.status || 'semua');
    const [sumber, setSumber] = React.useState(filter.sumber || 'semua');
    const [periodeId, setPeriodeId] = React.useState(filter.periode_id ? String(filter.periode_id) : 'semua');
    const [cari, setCari] = React.useState(filter.cari ?? '');

    const [terpilihIds, setTerpilihIds] = React.useState<Set<number>>(() => new Set());
    const [sedangProses, setSedangProses] = React.useState(false);

    const [targetBukaPeriode, setTargetBukaPeriode] = React.useState<PeriodeBaris | null>(null);
    const [alasanBuka, setAlasanBuka] = React.useState('');
    const [galatBuka, setGalatBuka] = React.useState<string | null>(null);

    const kandidatPostingMassal = React.useMemo(() => jurnal_list.filter((j) => j.boleh_diposting_user_ini), [jurnal_list]);

    const togglePilih = (id: number) => {
        setTerpilihIds((prev) => {
            const next = new Set(prev);
            if (next.has(id)) next.delete(id);
            else next.add(id);
            return next;
        });
    };

    const pilihSemuaKandidat = (checked: boolean) => {
        if (!checked) {
            setTerpilihIds(new Set());
            return;
        }
        setTerpilihIds(new Set(kandidatPostingMassal.map((j) => j.id)));
    };

    const terapkanFilter = () => {
        router.get(
            '/pkp/keuangan/jurnal',
            {
                ...(status !== 'semua' ? { status } : {}),
                ...(sumber !== 'semua' ? { sumber } : {}),
                ...(periodeId !== 'semua' ? { periode_id: periodeId } : {}),
                ...(cari.trim() ? { cari: cari.trim() } : {}),
            },
            { preserveState: true, replace: true },
        );
    };

    const resetFilter = () => {
        setStatus('semua');
        setSumber('semua');
        setPeriodeId('semua');
        setCari('');
        router.get('/pkp/keuangan/jurnal', {}, { preserveState: true, replace: true });
    };

    const jalankanPostingMassal = () => {
        if (terpilihIds.size === 0) return;
        setSedangProses(true);
        router.post(
            '/pkp/keuangan/jurnal/posting-massal',
            { jurnal_ids: Array.from(terpilihIds) },
            {
                preserveScroll: true,
                onSuccess: () => setTerpilihIds(new Set()),
                onFinish: () => setSedangProses(false),
            },
        );
    };

    const jalankanSinkronCutover = () => {
        setSedangProses(true);
        router.post('/pkp/keuangan/jurnal/sinkron-cutover', {}, {
            preserveScroll: true,
            onFinish: () => setSedangProses(false),
        });
    };

    const tutupPeriode = (id: number) => {
        setSedangProses(true);
        router.post(`/pkp/keuangan/periode/${id}/tutup`, {}, {
            preserveScroll: true,
            onFinish: () => setSedangProses(false),
        });
    };

    const konfirmasiBukaPeriode = () => {
        if (!targetBukaPeriode) return;
        if (alasanBuka.trim().length < 5) {
            setGalatBuka('Alasan pembukaan kembali periode minimal 5 karakter.');
            return;
        }
        setSedangProses(true);
        setGalatBuka(null);
        router.post(
            `/pkp/keuangan/periode/${targetBukaPeriode.id}/buka`,
            { alasan: alasanBuka.trim() },
            {
                preserveScroll: true,
                onSuccess: () => setTargetBukaPeriode(null),
                onError: (err) => setGalatBuka(err.alasan ?? Object.values(err)[0] ?? 'Gagal membuka periode.'),
                onFinish: () => setSedangProses(false),
            },
        );
    };

    return (
        <AppLayout breadcrumbs={breadcrumbs}>
            <Head title="Jurnal Umum dan Buku Memorial" />

            <div className="mx-auto flex w-full max-w-[1440px] flex-1 flex-col gap-4 p-4 sm:p-6">
                <PageHeader
                    title="Jurnal Umum dan Kontrol Periode"
                    description="Jurnal otomatis masuk sebagai draft dan di-posting oleh pemeriksa berbeda (Maker-Checker). Tersedia Posting Massal, Jurnal Saldo Awal, dan Penguncian Periode."
                    breadcrumbs={breadcrumbs}
                    actions={
                        <div className="flex flex-wrap gap-2">
                            <Button asChild variant="outline" className="h-9 gap-1.5">
                                <Link href="/pkp/keuangan/template-jurnal">
                                    <Settings2 className="h-4 w-4" aria-hidden="true" />
                                    <span>Template Jurnal</span>
                                </Link>
                            </Button>

                            {akses.boleh_kelola && tanggal_cutover && (
                                <Button
                                    type="button"
                                    variant="outline"
                                    className="h-9 gap-1.5"
                                    disabled={sedangProses}
                                    onClick={jalankanSinkronCutover}
                                >
                                    <RefreshCw className="h-4 w-4" aria-hidden="true" />
                                    <span>Sinkronkan Cutover</span>
                                </Button>
                            )}

                            {akses.boleh_kelola && (
                                <>
                                    <Button asChild variant="outline" className="h-9 gap-1.5">
                                        <Link href="/pkp/keuangan/jurnal/buat?sumber=saldo_awal">
                                            <Plus className="h-4 w-4" aria-hidden="true" />
                                            <span>Jurnal Saldo Awal</span>
                                        </Link>
                                    </Button>
                                    <Button asChild className="h-9 gap-1.5">
                                        <Link href="/pkp/keuangan/jurnal/buat">
                                            <Plus className="h-4 w-4" aria-hidden="true" />
                                            <span>Buat Jurnal Manual</span>
                                        </Link>
                                    </Button>
                                </>
                            )}
                        </div>
                    }
                />

                {!tanggal_cutover && (
                    <Alert>
                        <Info className="h-4 w-4" aria-hidden="true" />
                        <AlertDescription>
                            Tanggal cutover akuntansi belum ditetapkan di Pengaturan Keuangan. Jurnal otomatis belum aktif; jurnal manual dan jurnal
                            saldo awal tetap dapat dibuat.
                        </AlertDescription>
                    </Alert>
                )}

                <div className="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
                    <div className="bg-card border-border rounded-2xl border p-4 shadow-xs">
                        <p className="text-muted-foreground text-xs font-medium">Jurnal Draft</p>
                        <p className="text-warning mt-1 text-2xl font-semibold tabular-nums">{ringkasan.total_draft}</p>
                        <p className="text-muted-foreground mt-1 text-xs">Menunggu pemeriksaan dan posting</p>
                    </div>
                    <div className="bg-card border-border rounded-2xl border p-4 shadow-xs">
                        <p className="text-muted-foreground text-xs font-medium">Jurnal Posted</p>
                        <p className="text-success mt-1 text-2xl font-semibold tabular-nums">{ringkasan.total_posted}</p>
                        <p className="text-muted-foreground mt-1 text-xs">Sudah masuk Buku Besar &amp; Laporan</p>
                    </div>
                    <div className="bg-card border-border rounded-2xl border p-4 shadow-xs">
                        <p className="text-muted-foreground text-xs font-medium">Jurnal Dibatalkan</p>
                        <p className="text-muted-foreground mt-1 text-2xl font-semibold tabular-nums">{ringkasan.total_batal}</p>
                        <p className="text-muted-foreground mt-1 text-xs">Draft dibatalkan tanpa hard delete</p>
                    </div>
                    <div className="bg-card border-border rounded-2xl border p-4 shadow-xs">
                        <p className="text-muted-foreground text-xs font-medium">Total Nilai Posted</p>
                        <div className="mt-1">
                            <NominalRupiah nilai={ringkasan.nominal_posted} varian="kpi" />
                        </div>
                        <p className="text-muted-foreground mt-1 text-xs">Akumulasi kolom debit jurnal posted</p>
                    </div>
                </div>

                <Tabs value={tab} onValueChange={(v) => setTab(v as 'jurnal' | 'periode')}>
                    <TabsList className="h-auto w-full flex-wrap justify-start gap-1 sm:w-auto">
                        <TabsTrigger value="jurnal" className="h-9">
                            Daftar Jurnal ({jurnal_list.length})
                        </TabsTrigger>
                        <TabsTrigger value="periode" className="h-9">
                            Periode Akuntansi ({periode_list.length})
                        </TabsTrigger>
                    </TabsList>

                    <TabsContent value="jurnal" className="mt-4 space-y-4">
                        <section className="bg-card border-border space-y-3 rounded-2xl border p-4 shadow-xs">
                            <div className="grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
                                <div className="space-y-1">
                                    <Label htmlFor="jrn-cari" className="text-xs">
                                        Cari Nomor / Keterangan
                                    </Label>
                                    <InputCari id="jrn-cari" value={cari} onChange={setCari} placeholder="Cari nomor JRN atau keterangan..." />
                                </div>

                                <div className="space-y-1">
                                    <Label htmlFor="jrn-status" className="text-xs">
                                        Status Jurnal
                                    </Label>
                                    <Select value={status} onValueChange={setStatus}>
                                        <SelectTrigger id="jrn-status" className="h-9">
                                            <SelectValue />
                                        </SelectTrigger>
                                        <SelectContent>
                                            <SelectItem value="semua">Semua Status</SelectItem>
                                            <SelectItem value="draft">Draft</SelectItem>
                                            <SelectItem value="posted">Posted</SelectItem>
                                            <SelectItem value="batal">Dibatalkan</SelectItem>
                                        </SelectContent>
                                    </Select>
                                </div>

                                <div className="space-y-1">
                                    <Label htmlFor="jrn-sumber" className="text-xs">
                                        Sumber Jurnal
                                    </Label>
                                    <Select value={sumber} onValueChange={setSumber}>
                                        <SelectTrigger id="jrn-sumber" className="h-9">
                                            <SelectValue />
                                        </SelectTrigger>
                                        <SelectContent>
                                            <SelectItem value="semua">Semua Sumber</SelectItem>
                                            <SelectItem value="otomatis">Otomatis</SelectItem>
                                            <SelectItem value="manual">Manual</SelectItem>
                                            <SelectItem value="saldo_awal">Saldo Awal</SelectItem>
                                            <SelectItem value="jurnal_balik">Jurnal Balik</SelectItem>
                                        </SelectContent>
                                    </Select>
                                </div>

                                <div className="space-y-1">
                                    <Label htmlFor="jrn-periode" className="text-xs">
                                        Periode
                                    </Label>
                                    <Select value={periodeId} onValueChange={setPeriodeId}>
                                        <SelectTrigger id="jrn-periode" className="h-9">
                                            <SelectValue placeholder="Semua Periode" />
                                        </SelectTrigger>
                                        <SelectContent>
                                            <SelectItem value="semua">Semua Periode</SelectItem>
                                            {periode_list.map((p) => (
                                                <SelectItem key={p.id} value={String(p.id)}>
                                                    {p.label} ({p.status === 'tutup' ? 'Tutup' : 'Terbuka'})
                                                </SelectItem>
                                            ))}
                                        </SelectContent>
                                    </Select>
                                </div>
                            </div>

                            <div className="flex flex-wrap items-center justify-between gap-2 pt-1">
                                {akses.boleh_posting && terpilihIds.size > 0 ? (
                                    <Button type="button" size="sm" className="h-9 gap-1.5" disabled={sedangProses} onClick={jalankanPostingMassal}>
                                        <CheckCheck className="h-4 w-4" aria-hidden="true" />
                                        <span>Posting Massal ({terpilihIds.size} Jurnal)</span>
                                    </Button>
                                ) : (
                                    <span />
                                )}

                                <div className="flex flex-wrap gap-2">
                                    <Button type="button" variant="outline" size="sm" className="h-9 gap-1.5" onClick={resetFilter}>
                                        <RotateCcw className="h-3.5 w-3.5" aria-hidden="true" />
                                        <span>Reset</span>
                                    </Button>
                                    <Button type="button" size="sm" className="h-9" onClick={terapkanFilter}>
                                        Terapkan Filter
                                    </Button>
                                </div>
                            </div>
                        </section>

                        <section className="bg-card border-border rounded-2xl border p-4 shadow-xs">
                            {jurnal_list.length === 0 ? (
                                <EmptyState
                                    title="Belum ada jurnal tercatat"
                                    description="Buat jurnal manual, jurnal saldo awal, atau tetapkan tanggal cutover untuk menghasilkan jurnal otomatis dari transaksi."
                                />
                            ) : (
                                <>
                                    <div className="border-border hidden overflow-x-auto rounded-xl border md:block">
                                        <table className="w-full border-collapse text-sm">
                                            <thead>
                                                <tr className="border-border bg-surface-subtle text-muted-foreground border-b text-left text-[11px] font-semibold tracking-[0.04em] uppercase">
                                                    {akses.boleh_posting && (
                                                        <th className="w-10 px-3 py-3">
                                                            <Checkbox
                                                                aria-label="Pilih semua jurnal yang dapat di-posting"
                                                                checked={
                                                                    kandidatPostingMassal.length > 0 &&
                                                                    terpilihIds.size === kandidatPostingMassal.length
                                                                }
                                                                onCheckedChange={(c) => pilihSemuaKandidat(c === true)}
                                                            />
                                                        </th>
                                                    )}
                                                    <th className="px-3 py-3">Tanggal &amp; Nomor</th>
                                                    <th className="px-3 py-3">Sumber</th>
                                                    <th className="px-3 py-3">Keterangan</th>
                                                    <th className="px-3 py-3 text-right">Debit</th>
                                                    <th className="px-3 py-3 text-right">Kredit</th>
                                                    <th className="px-3 py-3">Status</th>
                                                    <th className="px-3 py-3 text-right">Aksi</th>
                                                </tr>
                                            </thead>
                                            <tbody className="divide-border divide-y">
                                                {jurnal_list.map((j) => (
                                                    <tr key={j.id} className="hover:bg-surface-subtle">
                                                        {akses.boleh_posting && (
                                                            <td className="px-3 py-2.5">
                                                                {j.boleh_diposting_user_ini ? (
                                                                    <Checkbox
                                                                        aria-label={`Pilih ${j.nomor}`}
                                                                        checked={terpilihIds.has(j.id)}
                                                                        onCheckedChange={() => togglePilih(j.id)}
                                                                    />
                                                                ) : (
                                                                    <span className="text-muted-foreground text-xs">-</span>
                                                                )}
                                                            </td>
                                                        )}
                                                        <td className="px-3 py-2.5">
                                                            <p className="text-foreground font-mono text-xs font-medium">{j.nomor}</p>
                                                            <p className="text-muted-foreground text-xs tabular-nums">
                                                                {j.tanggal_label} · {j.periode_label}
                                                            </p>
                                                        </td>
                                                        <td className="px-3 py-2.5 text-xs">
                                                            <span className="bg-surface-subtle text-foreground rounded-md px-2 py-0.5 font-medium">
                                                                {LABEL_SUMBER[j.sumber] ?? j.sumber}
                                                            </span>
                                                        </td>
                                                        <td className="px-3 py-2.5 text-xs">
                                                            <p className="text-foreground line-clamp-2">{j.keterangan}</p>
                                                            <p className="text-muted-foreground">Pembuat: {j.dibuat_oleh}</p>
                                                        </td>
                                                        <td className="px-3 py-2.5 text-right">
                                                            <NominalRupiah nilai={j.total_debit} varian="inline" />
                                                        </td>
                                                        <td className="px-3 py-2.5 text-right">
                                                            <NominalRupiah nilai={j.total_kredit} varian="inline" />
                                                        </td>
                                                        <td className="px-3 py-2.5">
                                                            <StatusBadge
                                                                status={j.status === 'posted' ? 'final' : j.status}
                                                                label={LABEL_STATUS[j.status] ?? j.status}
                                                            />
                                                        </td>
                                                        <td className="px-3 py-2.5 text-right">
                                                            <Button asChild variant="outline" size="sm" className="h-8 gap-1 px-2.5 text-xs">
                                                                <Link href={`/pkp/keuangan/jurnal/${j.id}`}>
                                                                    <Eye className="h-3.5 w-3.5" aria-hidden="true" />
                                                                    <span>Detail</span>
                                                                </Link>
                                                            </Button>
                                                        </td>
                                                    </tr>
                                                ))}
                                            </tbody>
                                        </table>
                                    </div>

                                    <div className="space-y-2.5 md:hidden">
                                        {jurnal_list.map((j) => (
                                            <article key={j.id} className="border-border bg-card space-y-2 rounded-xl border p-3.5">
                                                <div className="flex items-start justify-between gap-2">
                                                    <div>
                                                        <p className="text-muted-foreground font-mono text-xs">{j.nomor} · {j.tanggal_label}</p>
                                                        <h3 className="text-foreground line-clamp-2 text-sm font-semibold">{j.keterangan}</h3>
                                                    </div>
                                                    <StatusBadge
                                                        status={j.status === 'posted' ? 'final' : j.status}
                                                        label={LABEL_STATUS[j.status] ?? j.status}
                                                    />
                                                </div>
                                                <div className="flex items-center justify-between pt-1">
                                                    <NominalRupiah nilai={j.total_debit} varian="inline" />
                                                    <Button asChild variant="outline" className="min-h-11 text-xs">
                                                        <Link href={`/pkp/keuangan/jurnal/${j.id}`}>Lihat Detail</Link>
                                                    </Button>
                                                </div>
                                            </article>
                                        ))}
                                    </div>
                                </>
                            )}
                        </section>
                    </TabsContent>

                    <TabsContent value="periode" className="mt-4">
                        <section className="bg-card border-border space-y-3 rounded-2xl border p-5 shadow-xs">
                            <div>
                                <h2 className="text-foreground text-base font-semibold">Penguncian Periode Akuntansi</h2>
                                <p className="text-muted-foreground text-xs">
                                    Periode berstatus Tutup menolak pembuatan, pengubahan, pembatalan, dan posting jurnal pada bulan tersebut.
                                </p>
                            </div>

                            {periode_list.length === 0 ? (
                                <EmptyState
                                    title="Belum ada periode akuntansi tercatat"
                                    description="Periode akan terbentuk otomatis saat transaksi atau jurnal pertama disimpan."
                                />
                            ) : (
                                <div className="border-border overflow-x-auto rounded-xl border">
                                    <table className="w-full border-collapse text-sm">
                                        <thead>
                                            <tr className="border-border bg-surface-subtle text-muted-foreground border-b text-left text-[11px] font-semibold tracking-[0.04em] uppercase">
                                                <th className="px-4 py-3">Periode</th>
                                                <th className="px-3 py-3">Status</th>
                                                <th className="px-3 py-3">Catatan Penutupan / Pembukaan</th>
                                                {akses.boleh_setujui && <th className="px-4 py-3 text-right">Aksi</th>}
                                            </tr>
                                        </thead>
                                        <tbody className="divide-border divide-y">
                                            {periode_list.map((p) => (
                                                <tr key={p.id}>
                                                    <td className="text-foreground px-4 py-2.5 font-medium">{p.label}</td>
                                                    <td className="px-3 py-2.5">
                                                        <StatusBadge
                                                            status={p.status === 'tutup' ? 'dibatalkan' : 'aktif'}
                                                            variant={p.status === 'tutup' ? 'warning' : 'aktif'}
                                                            label={p.status === 'tutup' ? 'Tertutup' : 'Terbuka'}
                                                        />
                                                    </td>
                                                    <td className="text-muted-foreground px-3 py-2.5 text-xs">
                                                        {p.penutup && <span>Ditutup oleh {p.penutup} ({p.ditutup_at})</span>}
                                                        {p.alasan_buka_kembali && (
                                                            <span className="block">Alasan buka kembali: {p.alasan_buka_kembali}</span>
                                                        )}
                                                    </td>
                                                    {akses.boleh_setujui && (
                                                        <td className="px-4 py-2.5 text-right">
                                                            {p.status === 'terbuka' ? (
                                                                <Button
                                                                    type="button"
                                                                    variant="outline"
                                                                    size="sm"
                                                                    className="h-8 gap-1.5 text-xs"
                                                                    disabled={sedangProses}
                                                                    onClick={() => tutupPeriode(p.id)}
                                                                >
                                                                    <Lock className="h-3.5 w-3.5" aria-hidden="true" />
                                                                    <span>Tutup Periode</span>
                                                                </Button>
                                                            ) : (
                                                                <Button
                                                                    type="button"
                                                                    variant="outline"
                                                                    size="sm"
                                                                    className="h-8 gap-1.5 text-xs"
                                                                    disabled={sedangProses}
                                                                    onClick={() => {
                                                                        setTargetBukaPeriode(p);
                                                                        setAlasanBuka('');
                                                                        setGalatBuka(null);
                                                                    }}
                                                                >
                                                                    <LockOpen className="h-3.5 w-3.5" aria-hidden="true" />
                                                                    <span>Buka Kembali</span>
                                                                </Button>
                                                            )}
                                                        </td>
                                                    )}
                                                </tr>
                                            ))}
                                        </tbody>
                                    </table>
                                </div>
                            )}
                        </section>
                    </TabsContent>
                </Tabs>
            </div>

            <AlertDialog open={Boolean(targetBukaPeriode)} onOpenChange={(o) => !o && setTargetBukaPeriode(null)}>
                <AlertDialogContent>
                    <AlertDialogHeader>
                        <AlertDialogTitle>Buka Kembali Periode {targetBukaPeriode?.label}?</AlertDialogTitle>
                        <AlertDialogDescription>
                            Pembukaan kembali periode tertutup dicatat ke riwayat audit dan memerlukan alasan tertulis.
                        </AlertDialogDescription>
                    </AlertDialogHeader>
                    <div className="space-y-1.5">
                        <Label htmlFor="alasan-buka-periode">Alasan Pembukaan Periode (wajib)</Label>
                        <Input
                            id="alasan-buka-periode"
                            value={alasanBuka}
                            onChange={(e) => setAlasanBuka(e.target.value)}
                            placeholder="Minimal 5 karakter"
                        />
                        {galatBuka && <p className="text-destructive text-xs">{galatBuka}</p>}
                    </div>
                    <AlertDialogFooter>
                        <AlertDialogCancel disabled={sedangProses}>Batal</AlertDialogCancel>
                        <AlertDialogAction
                            disabled={sedangProses}
                            onClick={(e) => {
                                e.preventDefault();
                                konfirmasiBukaPeriode();
                            }}
                        >
                            {sedangProses ? 'Memproses...' : 'Ya, Buka Periode'}
                        </AlertDialogAction>
                    </AlertDialogFooter>
                </AlertDialogContent>
            </AlertDialog>
        </AppLayout>
    );
}
