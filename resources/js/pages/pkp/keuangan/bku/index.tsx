import { EmptyState, InputCari, NominalRupiah, PageHeader, StatusBadge } from '@/components/app';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';
import { Tabs, TabsContent, TabsList, TabsTrigger } from '@/components/ui/tabs';
import { useDebouncedValue } from '@/hooks/use-debounce';
import AppLayout from '@/layouts/app-layout';
import { type BreadcrumbItem } from '@/types';
import { Head, router } from '@inertiajs/react';
import { ArrowDownLeft, ArrowLeftRight, ArrowUpRight, FileSpreadsheet, FileText, RotateCcw, Wallet } from 'lucide-react';
import * as React from 'react';

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'PKP', href: '/pkp' },
    { title: 'Keuangan', href: '/pkp/keuangan' },
    { title: 'Buku Kas Umum (BKU)', href: '/pkp/keuangan/bku' },
];

interface BkuMasukBaris {
    penerimaan_item_id: number;
    penerimaan_id: number | null;
    sumber_tabel?: string;
    jenis_masuk?: string;
    tanggal: string;
    nomor_transaksi: string | null;
    nomor_kwitansi: string | null;
    nama_muzakki: string;
    nama_sumber_dana: string;
    nama_kelompok: string;
    nama_metode_bayar: string;
    nama_rekening: string;
    keterangan: string;
    jumlah: number;
}

interface BkuKeluarBaris {
    sumber_tabel: string;
    sumber_id: number;
    transaksi_id: number;
    tanggal: string;
    nomor_transaksi: string | null;
    jenis_keluar: string;
    adalah_mutasi: boolean;
    pihak_terkait: string;
    uraian: string;
    nama_sumber_dana: string | null;
    nama_kelompok: string;
    nama_metode_bayar: string;
    nama_rekening: string;
    jumlah: number;
}

interface Props {
    kas_masuk: BkuMasukBaris[];
    kas_keluar: BkuKeluarBaris[];
    mutasi: BkuKeluarBaris[];
    ringkasan: {
        total_masuk: number;
        total_keluar: number;
        selisih_bersih: number;
        total_mutasi: number;
    };
    filter: {
        tab: 'masuk' | 'keluar' | 'mutasi';
        tanggal_awal: string;
        tanggal_akhir: string;
        dana_kelompok_id: string;
        metode_bayar_id: string;
        rekening_id: string;
        jenis_keluar: string;
        cari: string;
    };
    opsi: {
        dana_kelompok: { id: number; kode: string; nama: string }[];
        metode_bayar: { id: number; kode: string; nama: string }[];
        rekening: { id: number; bank: string; no_rekening: string }[];
    };
}

const LABEL_JENIS_KELUAR: Record<string, string> = {
    penyaluran: 'Penyaluran Mustahik',
    penyaluran_bantuan: 'Penyaluran Bantuan',
    operasional: 'Operasional Amil',
    aset: 'Belanja Aset',
    non_permohonan: 'Penyaluran Non-Permohonan',
    mutasi_kas_bank: 'Mutasi Kas / Bank',
};

export default function BkuIndex({ kas_masuk, kas_keluar, mutasi, ringkasan, filter, opsi }: Props) {
    const [tab, setTab] = React.useState<'masuk' | 'keluar' | 'mutasi'>(filter.tab ?? 'masuk');
    const [tanggalAwal, setTanggalAwal] = React.useState(filter.tanggal_awal ?? '');
    const [tanggalAkhir, setTanggalAkhir] = React.useState(filter.tanggal_akhir ?? '');
    const [danaKelompokId, setDanaKelompokId] = React.useState(filter.dana_kelompok_id || 'semua');
    const [metodeBayarId, setMetodeBayarId] = React.useState(filter.metode_bayar_id || 'semua');
    const [rekeningId, setRekeningId] = React.useState(filter.rekening_id || 'semua');
    const [cari, setCari] = React.useState(filter.cari ?? '');
    const cariDebounced = useDebouncedValue(cari, 250);

    const bangunQuery = React.useCallback(
        (tabTarget: 'masuk' | 'keluar' | 'mutasi' = tab) => ({
            tab: tabTarget,
            ...(tanggalAwal ? { tanggal_awal: tanggalAwal } : {}),
            ...(tanggalAkhir ? { tanggal_akhir: tanggalAkhir } : {}),
            ...(danaKelompokId !== 'semua' ? { dana_kelompok_id: danaKelompokId } : {}),
            ...(metodeBayarId !== 'semua' ? { metode_bayar_id: metodeBayarId } : {}),
            ...(rekeningId !== 'semua' ? { rekening_id: rekeningId } : {}),
            ...(cariDebounced.trim() ? { cari: cariDebounced.trim() } : {}),
        }),
        [tab, tanggalAwal, tanggalAkhir, danaKelompokId, metodeBayarId, rekeningId, cariDebounced],
    );

    const terapkanFilter = (tabTarget: 'masuk' | 'keluar' | 'mutasi' = tab) => {
        router.get('/pkp/keuangan/bku', bangunQuery(tabTarget), {
            preserveState: true,
            preserveScroll: true,
            replace: true,
        });
    };

    const queryStringEkspor = React.useMemo(() => {
        const params = new URLSearchParams(bangunQuery(tab) as Record<string, string>);
        return params.toString();
    }, [bangunQuery, tab]);

    const resetFilter = () => {
        setTanggalAwal('');
        setTanggalAkhir('');
        setDanaKelompokId('semua');
        setMetodeBayarId('semua');
        setRekeningId('semua');
        setCari('');
        router.get('/pkp/keuangan/bku', { tab }, { preserveState: true, preserveScroll: true, replace: true });
    };

    return (
        <AppLayout breadcrumbs={breadcrumbs}>
            <Head title="Buku Kas Umum (BKU)" />

            <div className="mx-auto flex w-full max-w-[1440px] flex-1 flex-col gap-4 p-4 sm:p-6">
                <PageHeader
                    title="Buku Kas Umum (BKU)"
                    description="Pantau arus kas masuk dari penerimaan final, kas keluar dari penyaluran dicairkan dan pengeluaran operasional, serta mutasi antar kas dan bank."
                    breadcrumbs={breadcrumbs}
                    actions={
                        <div className="flex flex-wrap gap-2">
                            <Button asChild variant="outline" className="h-9 gap-1.5">
                                <a href={`/pkp/keuangan/bku/excel?${queryStringEkspor}`}>
                                    <FileSpreadsheet className="h-4 w-4" aria-hidden="true" />
                                    <span>Ekspor Excel</span>
                                </a>
                            </Button>
                            <Button asChild className="h-9 gap-1.5">
                                <a href={`/pkp/keuangan/bku/pdf?${queryStringEkspor}`} target="_blank" rel="noreferrer">
                                    <FileText className="h-4 w-4" aria-hidden="true" />
                                    <span>Cetak PDF</span>
                                </a>
                            </Button>
                        </div>
                    }
                />

                {/* Baris 4 KPI sesuai DESIGN.md */}
                <div className="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
                    <div className="bg-card border-border rounded-2xl border p-4 shadow-xs">
                        <div className="flex items-center justify-between">
                            <p className="text-muted-foreground text-xs font-medium">Total Kas Masuk</p>
                            <ArrowDownLeft className="text-success h-4 w-4" aria-hidden="true" />
                        </div>
                        <div className="mt-2">
                            <NominalRupiah nilai={ringkasan.total_masuk} varian="kpi" />
                        </div>
                        <p className="text-muted-foreground mt-1 text-xs">{kas_masuk.length} baris kas masuk tercatat</p>
                    </div>

                    <div className="bg-card border-border rounded-2xl border p-4 shadow-xs">
                        <div className="flex items-center justify-between">
                            <p className="text-muted-foreground text-xs font-medium">Total Kas Keluar</p>
                            <ArrowUpRight className="text-destructive h-4 w-4" aria-hidden="true" />
                        </div>
                        <div className="mt-2">
                            <NominalRupiah nilai={ringkasan.total_keluar} varian="kpi" />
                        </div>
                        <p className="text-muted-foreground mt-1 text-xs">{kas_keluar.length} baris penyaluran &amp; belanja</p>
                    </div>

                    <div className="bg-card border-border rounded-2xl border p-4 shadow-xs">
                        <div className="flex items-center justify-between">
                            <p className="text-muted-foreground text-xs font-medium">Arus Kas Bersih Periode</p>
                            <Wallet className="text-primary h-4 w-4" aria-hidden="true" />
                        </div>
                        <div className="mt-2">
                            <NominalRupiah
                                nilai={ringkasan.selisih_bersih}
                                varian="kpi"
                                className={ringkasan.selisih_bersih < 0 ? 'text-destructive' : 'text-foreground'}
                            />
                        </div>
                        <p className="text-muted-foreground mt-1 text-xs">Selisih kas masuk dikurangi kas keluar</p>
                    </div>

                    <div className="bg-card border-border rounded-2xl border p-4 shadow-xs">
                        <div className="flex items-center justify-between">
                            <p className="text-muted-foreground text-xs font-medium">Mutasi Kas / Bank</p>
                            <ArrowLeftRight className="text-primary h-4 w-4" aria-hidden="true" />
                        </div>
                        <div className="mt-2">
                            <NominalRupiah nilai={ringkasan.total_mutasi} varian="kpi" />
                        </div>
                        <p className="text-muted-foreground mt-1 text-xs">{mutasi.length} pemindahbukuan internal</p>
                    </div>
                </div>

                {/* Panel Filter */}
                <section className="bg-card border-border space-y-3 rounded-2xl border p-4 shadow-xs">
                    <div className="grid gap-3 sm:grid-cols-2 lg:grid-cols-6">
                        <div className="space-y-1 lg:col-span-2">
                            <Label htmlFor="bku-cari" className="text-xs">
                                Cari Nomor / Pihak / Uraian
                            </Label>
                            <InputCari id="bku-cari" value={cari} onChange={setCari} placeholder="Cari kwitansi, nama, atau keterangan..." />
                        </div>

                        <div className="space-y-1">
                            <Label htmlFor="bku-tgl-awal" className="text-xs">
                                Tanggal Awal
                            </Label>
                            <Input id="bku-tgl-awal" type="date" value={tanggalAwal} onChange={(e) => setTanggalAwal(e.target.value)} />
                        </div>

                        <div className="space-y-1">
                            <Label htmlFor="bku-tgl-akhir" className="text-xs">
                                Tanggal Akhir
                            </Label>
                            <Input id="bku-tgl-akhir" type="date" value={tanggalAkhir} onChange={(e) => setTanggalAkhir(e.target.value)} />
                        </div>

                        <div className="space-y-1">
                            <Label htmlFor="bku-kelompok" className="text-xs">
                                Kelompok Dana
                            </Label>
                            <Select value={danaKelompokId} onValueChange={setDanaKelompokId}>
                                <SelectTrigger id="bku-kelompok" className="h-9">
                                    <SelectValue placeholder="Semua Kelompok" />
                                </SelectTrigger>
                                <SelectContent>
                                    <SelectItem value="semua">Semua Kelompok Dana</SelectItem>
                                    {opsi.dana_kelompok.map((dk) => (
                                        <SelectItem key={dk.id} value={String(dk.id)}>
                                            {dk.nama}
                                        </SelectItem>
                                    ))}
                                </SelectContent>
                            </Select>
                        </div>

                        <div className="space-y-1">
                            <Label htmlFor="bku-rekening" className="text-xs">
                                Kas / Rekening Bank
                            </Label>
                            <Select value={rekeningId} onValueChange={setRekeningId}>
                                <SelectTrigger id="bku-rekening" className="h-9">
                                    <SelectValue placeholder="Semua Kas / Rekening" />
                                </SelectTrigger>
                                <SelectContent>
                                    <SelectItem value="semua">Semua Kas / Rekening</SelectItem>
                                    <SelectItem value="tunai">Kas Tunai (Tanpa Rekening)</SelectItem>
                                    {opsi.rekening.map((r) => (
                                        <SelectItem key={r.id} value={String(r.id)}>
                                            {r.bank} - {r.no_rekening}
                                        </SelectItem>
                                    ))}
                                </SelectContent>
                            </Select>
                        </div>
                    </div>

                    <div className="flex flex-wrap items-center justify-between gap-2 pt-1">
                        <div className="flex flex-wrap items-center gap-2">
                            <Label htmlFor="bku-metode" className="text-muted-foreground text-xs">
                                Metode:
                            </Label>
                            <Select value={metodeBayarId} onValueChange={setMetodeBayarId}>
                                <SelectTrigger id="bku-metode" className="h-9 w-48">
                                    <SelectValue placeholder="Semua Metode" />
                                </SelectTrigger>
                                <SelectContent>
                                    <SelectItem value="semua">Semua Metode</SelectItem>
                                    {opsi.metode_bayar.map((m) => (
                                        <SelectItem key={m.id} value={String(m.id)}>
                                            {m.nama}
                                        </SelectItem>
                                    ))}
                                </SelectContent>
                            </Select>
                        </div>

                        <div className="flex flex-wrap gap-2">
                            <Button type="button" variant="outline" size="sm" className="h-9 gap-1.5" onClick={resetFilter}>
                                <RotateCcw className="h-3.5 w-3.5" aria-hidden="true" />
                                <span>Reset</span>
                            </Button>
                            <Button type="button" size="sm" className="h-9" onClick={() => terapkanFilter(tab)}>
                                Terapkan Filter
                            </Button>
                        </div>
                    </div>
                </section>

                <Tabs
                    value={tab}
                    onValueChange={(v) => {
                        const nextTab = v as 'masuk' | 'keluar' | 'mutasi';
                        setTab(nextTab);
                    }}
                >
                    <TabsList className="h-auto w-full flex-wrap justify-start gap-1 sm:w-auto">
                        <TabsTrigger value="masuk" className="h-9">
                            Kas Masuk ({kas_masuk.length})
                        </TabsTrigger>
                        <TabsTrigger value="keluar" className="h-9">
                            Kas Keluar ({kas_keluar.length})
                        </TabsTrigger>
                        <TabsTrigger value="mutasi" className="h-9">
                            Mutasi Kas / Bank ({mutasi.length})
                        </TabsTrigger>
                    </TabsList>

                    <TabsContent value="masuk" className="mt-4">
                        <section className="bg-card border-border rounded-2xl border p-4 shadow-xs">
                            {kas_masuk.length === 0 ? (
                                <EmptyState
                                    title="Belum ada transaksi kas masuk"
                                    description="Transaksi penerimaan berstatus final akan muncul otomatis di BKU Kas Masuk."
                                />
                            ) : (
                                <div className="border-border overflow-x-auto rounded-xl border">
                                    <table className="w-full border-collapse text-sm">
                                        <thead>
                                            <tr className="border-border bg-surface-subtle text-muted-foreground border-b text-left text-[11px] font-semibold tracking-[0.04em] uppercase">
                                                <th className="px-3 py-3">Tanggal</th>
                                                <th className="px-3 py-3">Nomor</th>
                                                <th className="px-3 py-3">Muzakki / Penyetor</th>
                                                <th className="px-3 py-3">Dana</th>
                                                <th className="px-3 py-3">Kas / Rekening</th>
                                                <th className="px-3 py-3">Keterangan</th>
                                                <th className="px-3 py-3 text-right">Nominal (Rp)</th>
                                            </tr>
                                        </thead>
                                        <tbody className="divide-border divide-y">
                                            {kas_masuk.map((row) => (
                                                <tr
                                                    key={`${row.sumber_tabel ?? 'penerimaan_item'}-${row.penerimaan_item_id}`}
                                                    className="hover:bg-surface-subtle"
                                                >
                                                    <td className="text-muted-foreground px-3 py-2.5 text-xs tabular-nums">{row.tanggal}</td>
                                                    <td className="px-3 py-2.5 font-mono text-xs">{row.nomor_kwitansi ?? row.nomor_transaksi ?? '-'}</td>
                                                    <td className="text-foreground px-3 py-2.5 font-medium">
                                                        <span>{row.nama_muzakki}</span>
                                                        {row.jenis_masuk === 'pengembalian_uang_muka' && (
                                                            <StatusBadge
                                                                status="info"
                                                                label="Pengembalian Uang Muka"
                                                                className="mt-1 flex w-fit"
                                                            />
                                                        )}
                                                    </td>
                                                    <td className="px-3 py-2.5 text-xs">
                                                        <span className="text-foreground font-medium">{row.nama_kelompok}</span>
                                                        <span className="text-muted-foreground block">{row.nama_sumber_dana}</span>
                                                    </td>
                                                    <td className="text-muted-foreground px-3 py-2.5 text-xs">
                                                        {row.nama_rekening} ({row.nama_metode_bayar})
                                                    </td>
                                                    <td className="text-muted-foreground px-3 py-2.5 text-xs">{row.keterangan}</td>
                                                    <td className="px-3 py-2.5 text-right">
                                                        <NominalRupiah nilai={row.jumlah} varian="inline" />
                                                    </td>
                                                </tr>
                                            ))}
                                        </tbody>
                                    </table>
                                </div>
                            )}
                        </section>
                    </TabsContent>

                    <TabsContent value="keluar" className="mt-4">
                        <section className="bg-card border-border rounded-2xl border p-4 shadow-xs">
                            {kas_keluar.length === 0 ? (
                                <EmptyState
                                    title="Belum ada transaksi kas keluar"
                                    description="Penyaluran berstatus dicairkan dan pengeluaran kas berstatus final tampil otomatis di sini."
                                />
                            ) : (
                                <div className="border-border overflow-x-auto rounded-xl border">
                                    <table className="w-full border-collapse text-sm">
                                        <thead>
                                            <tr className="border-border bg-surface-subtle text-muted-foreground border-b text-left text-[11px] font-semibold tracking-[0.04em] uppercase">
                                                <th className="px-3 py-3">Tanggal</th>
                                                <th className="px-3 py-3">Nomor</th>
                                                <th className="px-3 py-3">Jenis</th>
                                                <th className="px-3 py-3">Penerima / Mustahik</th>
                                                <th className="px-3 py-3">Kelompok Dana</th>
                                                <th className="px-3 py-3">Kas / Rekening</th>
                                                <th className="px-3 py-3">Uraian</th>
                                                <th className="px-3 py-3 text-right">Nominal (Rp)</th>
                                            </tr>
                                        </thead>
                                        <tbody className="divide-border divide-y">
                                            {kas_keluar.map((row) => (
                                                <tr key={`${row.sumber_tabel}-${row.sumber_id}`} className="hover:bg-surface-subtle">
                                                    <td className="text-muted-foreground px-3 py-2.5 text-xs tabular-nums">{row.tanggal}</td>
                                                    <td className="px-3 py-2.5 font-mono text-xs">{row.nomor_transaksi ?? '-'}</td>
                                                    <td className="px-3 py-2.5 text-xs">
                                                        <span className="bg-surface-subtle text-foreground rounded-md px-2 py-0.5 font-medium">
                                                            {LABEL_JENIS_KELUAR[row.jenis_keluar] ?? row.jenis_keluar}
                                                        </span>
                                                    </td>
                                                    <td className="text-foreground px-3 py-2.5 font-medium">{row.pihak_terkait}</td>
                                                    <td className="px-3 py-2.5 text-xs">
                                                        <span className="text-foreground font-medium">{row.nama_kelompok}</span>
                                                        {row.nama_sumber_dana && (
                                                            <span className="text-muted-foreground block">{row.nama_sumber_dana}</span>
                                                        )}
                                                    </td>
                                                    <td className="text-muted-foreground px-3 py-2.5 text-xs">{row.nama_rekening}</td>
                                                    <td className="text-muted-foreground px-3 py-2.5 text-xs">{row.uraian}</td>
                                                    <td className="px-3 py-2.5 text-right">
                                                        <NominalRupiah nilai={row.jumlah} varian="inline" />
                                                    </td>
                                                </tr>
                                            ))}
                                        </tbody>
                                    </table>
                                </div>
                            )}
                        </section>
                    </TabsContent>

                    <TabsContent value="mutasi" className="mt-4">
                        <section className="bg-card border-border rounded-2xl border p-4 shadow-xs">
                            {mutasi.length === 0 ? (
                                <EmptyState
                                    title="Belum ada mutasi kas dan bank"
                                    description="Pemindahbukuan antar kas tunai dan rekening bank yang sudah final muncul di daftar ini."
                                />
                            ) : (
                                <div className="border-border overflow-x-auto rounded-xl border">
                                    <table className="w-full border-collapse text-sm">
                                        <thead>
                                            <tr className="border-border bg-surface-subtle text-muted-foreground border-b text-left text-[11px] font-semibold tracking-[0.04em] uppercase">
                                                <th className="px-3 py-3">Tanggal</th>
                                                <th className="px-3 py-3">Nomor</th>
                                                <th className="px-3 py-3">Kas / Bank Asal</th>
                                                <th className="px-3 py-3">Keterangan / Tujuan</th>
                                                <th className="px-3 py-3 text-right">Nominal (Rp)</th>
                                            </tr>
                                        </thead>
                                        <tbody className="divide-border divide-y">
                                            {mutasi.map((row) => (
                                                <tr key={`mutasi-${row.sumber_id}`} className="hover:bg-surface-subtle">
                                                    <td className="text-muted-foreground px-3 py-2.5 text-xs tabular-nums">{row.tanggal}</td>
                                                    <td className="px-3 py-2.5 font-mono text-xs">{row.nomor_transaksi ?? '-'}</td>
                                                    <td className="text-foreground px-3 py-2.5 font-medium">{row.nama_rekening}</td>
                                                    <td className="text-muted-foreground px-3 py-2.5 text-xs">{row.uraian}</td>
                                                    <td className="px-3 py-2.5 text-right">
                                                        <NominalRupiah nilai={row.jumlah} varian="inline" />
                                                    </td>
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
        </AppLayout>
    );
}
