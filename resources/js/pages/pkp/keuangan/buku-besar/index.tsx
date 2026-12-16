import { EmptyState, NominalRupiah, PageHeader } from '@/components/app';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';
import { Tabs, TabsContent, TabsList, TabsTrigger } from '@/components/ui/tabs';
import AppLayout from '@/layouts/app-layout';
import { type BreadcrumbItem } from '@/types';
import { Head, Link, router } from '@inertiajs/react';
import { FileSpreadsheet, FileText } from 'lucide-react';
import * as React from 'react';

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'PKP', href: '/pkp' },
    { title: 'Keuangan', href: '/pkp/keuangan' },
    { title: 'Buku Besar & Neraca Saldo', href: '/pkp/keuangan/buku-besar' },
];

interface Props {
    tab_aktif: 'buku_besar' | 'neraca_saldo';
    filter: {
        coa_id: string;
        tanggal_awal: string;
        tanggal_akhir: string;
        dana_kelompok_id: string;
    };
    buku_besar: {
        coa: { id: number; kode: string; nama: string; posisi_normal: string };
        saldo_awal: number;
        saldo_akhir: number;
        total_debit: number;
        total_kredit: number;
        mutasi: {
            id: number;
            jurnal_id: number;
            nomor_jurnal: string;
            tanggal: string;
            sumber: string;
            uraian: string;
            nama_kelompok: string;
            debit: number;
            kredit: number;
            saldo_berjalan: number;
        }[];
    } | null;
    neraca_saldo: {
        baris: {
            coa_id: number;
            kode: string;
            nama: string;
            tipe: string;
            saldo_awal_debit: number;
            saldo_awal_kredit: number;
            mutasi_debit: number;
            mutasi_kredit: number;
            saldo_akhir_debit: number;
            saldo_akhir_kredit: number;
        }[];
        total: {
            saldo_awal_debit: number;
            saldo_awal_kredit: number;
            mutasi_debit: number;
            mutasi_kredit: number;
            saldo_akhir_debit: number;
            saldo_akhir_kredit: number;
        };
    };
    coa_list: { id: number; kode: string; nama: string }[];
    dana_kelompok_list: { id: number; kode: string; nama: string }[];
}

export default function BukuBesarIndex({ tab_aktif, filter, buku_besar, neraca_saldo, coa_list, dana_kelompok_list }: Props) {
    const [tab, setTab] = React.useState<'buku_besar' | 'neraca_saldo'>(tab_aktif);
    const [coaId, setCoaId] = React.useState(filter.coa_id);
    const [tanggalAwal, setTanggalAwal] = React.useState(filter.tanggal_awal);
    const [tanggalAkhir, setTanggalAkhir] = React.useState(filter.tanggal_akhir);
    const [danaKelompokId, setDanaKelompokId] = React.useState(filter.dana_kelompok_id || 'semua');

    const queryObj = React.useMemo(
        () => ({
            tab,
            ...(coaId ? { coa_id: coaId } : {}),
            tanggal_awal: tanggalAwal,
            tanggal_akhir: tanggalAkhir,
            ...(danaKelompokId !== 'semua' ? { dana_kelompok_id: danaKelompokId } : {}),
        }),
        [tab, coaId, tanggalAwal, tanggalAkhir, danaKelompokId],
    );

    const terapkanFilter = () => {
        router.get('/pkp/keuangan/buku-besar', queryObj, { preserveState: true, replace: true });
    };

    const queryEkspor = React.useMemo(() => new URLSearchParams(queryObj as Record<string, string>).toString(), [queryObj]);

    return (
        <AppLayout breadcrumbs={breadcrumbs}>
            <Head title="Buku Besar dan Neraca Saldo" />

            <div className="mx-auto flex w-full max-w-[1440px] flex-1 flex-col gap-4 p-4 sm:p-6">
                <PageHeader
                    title="Buku Besar dan Neraca Saldo"
                    description="Menyajikan saldo awal, mutasi jurnal berstatus posted, dan neraca saldo per periode."
                    breadcrumbs={breadcrumbs}
                    actions={
                        <div className="flex flex-wrap gap-2">
                            <Button asChild variant="outline" className="h-9 gap-1.5">
                                <a href={`/pkp/keuangan/buku-besar/excel?${queryEkspor}`}>
                                    <FileSpreadsheet className="h-4 w-4" aria-hidden="true" />
                                    <span>Ekspor Excel</span>
                                </a>
                            </Button>
                            <Button asChild className="h-9 gap-1.5">
                                <a href={`/pkp/keuangan/buku-besar/pdf?${queryEkspor}`} target="_blank" rel="noreferrer">
                                    <FileText className="h-4 w-4" aria-hidden="true" />
                                    <span>Cetak PDF</span>
                                </a>
                            </Button>
                        </div>
                    }
                />

                <section className="bg-card border-border space-y-3 rounded-2xl border p-4 shadow-xs">
                    <div className="grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
                        <div className="space-y-1">
                            <Label htmlFor="bb-coa" className="text-xs">
                                Akun COA (Buku Besar)
                            </Label>
                            <Select value={coaId} onValueChange={setCoaId}>
                                <SelectTrigger id="bb-coa" className="h-9">
                                    <SelectValue placeholder="Pilih akun COA" />
                                </SelectTrigger>
                                <SelectContent>
                                    {coa_list.map((c) => (
                                        <SelectItem key={c.id} value={String(c.id)}>
                                            {c.kode} - {c.nama}
                                        </SelectItem>
                                    ))}
                                </SelectContent>
                            </Select>
                        </div>

                        <div className="space-y-1">
                            <Label htmlFor="bb-awal" className="text-xs">
                                Tanggal Awal
                            </Label>
                            <Input id="bb-awal" type="date" value={tanggalAwal} onChange={(e) => setTanggalAwal(e.target.value)} />
                        </div>

                        <div className="space-y-1">
                            <Label htmlFor="bb-akhir" className="text-xs">
                                Tanggal Akhir
                            </Label>
                            <Input id="bb-akhir" type="date" value={tanggalAkhir} onChange={(e) => setTanggalAkhir(e.target.value)} />
                        </div>

                        <div className="space-y-1">
                            <Label htmlFor="bb-kelompok" className="text-xs">
                                Kelompok Dana
                            </Label>
                            <Select value={danaKelompokId} onValueChange={setDanaKelompokId}>
                                <SelectTrigger id="bb-kelompok" className="h-9">
                                    <SelectValue placeholder="Semua Kelompok" />
                                </SelectTrigger>
                                <SelectContent>
                                    <SelectItem value="semua">Semua Kelompok Dana</SelectItem>
                                    {dana_kelompok_list.map((dk) => (
                                        <SelectItem key={dk.id} value={String(dk.id)}>
                                            {dk.nama}
                                        </SelectItem>
                                    ))}
                                </SelectContent>
                            </Select>
                        </div>
                    </div>

                    <div className="flex justify-end">
                        <Button type="button" size="sm" className="h-9" onClick={terapkanFilter}>
                            Tampilkan Data
                        </Button>
                    </div>
                </section>

                <Tabs value={tab} onValueChange={(v) => setTab(v as 'buku_besar' | 'neraca_saldo')}>
                    <TabsList className="h-auto w-full flex-wrap justify-start gap-1 sm:w-auto">
                        <TabsTrigger value="buku_besar" className="h-9">
                            Buku Besar Akun
                        </TabsTrigger>
                        <TabsTrigger value="neraca_saldo" className="h-9">
                            Neraca Saldo ({neraca_saldo.baris.length} Akun)
                        </TabsTrigger>
                    </TabsList>

                    <TabsContent value="buku_besar" className="mt-4 space-y-4">
                        {buku_besar && (
                            <>
                                <div className="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
                                    <div className="bg-card border-border rounded-2xl border p-4 shadow-xs">
                                        <p className="text-muted-foreground text-xs font-medium">Saldo Awal Akun</p>
                                        <div className="mt-1">
                                            <NominalRupiah nilai={buku_besar.saldo_awal} varian="kpi" />
                                        </div>
                                    </div>
                                    <div className="bg-card border-border rounded-2xl border p-4 shadow-xs">
                                        <p className="text-muted-foreground text-xs font-medium">Total Mutasi Debit</p>
                                        <div className="mt-1">
                                            <NominalRupiah nilai={buku_besar.total_debit} varian="kpi" />
                                        </div>
                                    </div>
                                    <div className="bg-card border-border rounded-2xl border p-4 shadow-xs">
                                        <p className="text-muted-foreground text-xs font-medium">Total Mutasi Kredit</p>
                                        <div className="mt-1">
                                            <NominalRupiah nilai={buku_besar.total_kredit} varian="kpi" />
                                        </div>
                                    </div>
                                    <div className="bg-card border-border rounded-2xl border p-4 shadow-xs">
                                        <p className="text-muted-foreground text-xs font-medium">Saldo Akhir Akun</p>
                                        <div className="mt-1">
                                            <NominalRupiah nilai={buku_besar.saldo_akhir} varian="kpi" />
                                        </div>
                                    </div>
                                </div>

                                <section className="bg-card border-border rounded-2xl border p-4 shadow-xs">
                                    {buku_besar.mutasi.length === 0 ? (
                                        <EmptyState
                                            title="Belum ada mutasi posted pada akun ini"
                                            description="Hanya jurnal yang sudah di-posting yang muncul di Buku Besar."
                                        />
                                    ) : (
                                        <div className="border-border overflow-x-auto rounded-xl border">
                                            <table className="w-full border-collapse text-sm">
                                                <thead>
                                                    <tr className="border-border bg-surface-subtle text-muted-foreground border-b text-left text-[11px] font-semibold tracking-[0.04em] uppercase">
                                                        <th className="px-3 py-3">Tanggal</th>
                                                        <th className="px-3 py-3">Nomor Jurnal</th>
                                                        <th className="px-3 py-3">Kelompok Dana</th>
                                                        <th className="px-3 py-3">Uraian</th>
                                                        <th className="px-3 py-3 text-right">Debit</th>
                                                        <th className="px-3 py-3 text-right">Kredit</th>
                                                        <th className="px-3 py-3 text-right">Saldo Berjalan</th>
                                                    </tr>
                                                </thead>
                                                <tbody className="divide-border divide-y">
                                                    {buku_besar.mutasi.map((m) => (
                                                        <tr key={m.id} className="hover:bg-surface-subtle">
                                                            <td className="text-muted-foreground px-3 py-2.5 text-xs tabular-nums">{m.tanggal}</td>
                                                            <td className="px-3 py-2.5 font-mono text-xs">
                                                                <Link href={`/pkp/keuangan/jurnal/${m.jurnal_id}`} className="text-primary hover:underline">
                                                                    {m.nomor_jurnal}
                                                                </Link>
                                                            </td>
                                                            <td className="text-muted-foreground px-3 py-2.5 text-xs">{m.nama_kelompok}</td>
                                                            <td className="text-foreground px-3 py-2.5 text-xs">{m.uraian}</td>
                                                            <td className="px-3 py-2.5 text-right">
                                                                {m.debit > 0 ? <NominalRupiah nilai={m.debit} varian="inline" /> : '-'}
                                                            </td>
                                                            <td className="px-3 py-2.5 text-right">
                                                                {m.kredit > 0 ? <NominalRupiah nilai={m.kredit} varian="inline" /> : '-'}
                                                            </td>
                                                            <td className="px-3 py-2.5 text-right">
                                                                <NominalRupiah nilai={m.saldo_berjalan} varian="inline" />
                                                            </td>
                                                        </tr>
                                                    ))}
                                                </tbody>
                                            </table>
                                        </div>
                                    )}
                                </section>
                            </>
                        )}
                    </TabsContent>

                    <TabsContent value="neraca_saldo" className="mt-4">
                        <section className="bg-card border-border rounded-2xl border p-4 shadow-xs">
                            {neraca_saldo.baris.length === 0 ? (
                                <EmptyState
                                    title="Neraca Saldo masih kosong"
                                    description="Posting jurnal pada rentang tanggal terpilih untuk melihat ringkasan Neraca Saldo."
                                />
                            ) : (
                                <div className="border-border overflow-x-auto rounded-xl border">
                                    <table className="w-full border-collapse text-sm">
                                        <thead>
                                            <tr className="border-border bg-surface-subtle text-muted-foreground border-b text-left text-[11px] font-semibold tracking-[0.04em] uppercase">
                                                <th className="px-3 py-3">Kode</th>
                                                <th className="px-3 py-3">Nama Akun</th>
                                                <th className="px-3 py-3 text-right">Awal Debit</th>
                                                <th className="px-3 py-3 text-right">Awal Kredit</th>
                                                <th className="px-3 py-3 text-right">Mutasi Debit</th>
                                                <th className="px-3 py-3 text-right">Mutasi Kredit</th>
                                                <th className="px-3 py-3 text-right">Akhir Debit</th>
                                                <th className="px-3 py-3 text-right">Akhir Kredit</th>
                                            </tr>
                                        </thead>
                                        <tbody className="divide-border divide-y">
                                            {neraca_saldo.baris.map((b) => (
                                                <tr key={b.coa_id} className="hover:bg-surface-subtle">
                                                    <td className="text-muted-foreground px-3 py-2.5 font-mono text-xs">{b.kode}</td>
                                                    <td className="text-foreground px-3 py-2.5 font-medium">{b.nama}</td>
                                                    <td className="px-3 py-2.5 text-right">
                                                        <NominalRupiah nilai={b.saldo_awal_debit} varian="inline" />
                                                    </td>
                                                    <td className="px-3 py-2.5 text-right">
                                                        <NominalRupiah nilai={b.saldo_awal_kredit} varian="inline" />
                                                    </td>
                                                    <td className="px-3 py-2.5 text-right">
                                                        <NominalRupiah nilai={b.mutasi_debit} varian="inline" />
                                                    </td>
                                                    <td className="px-3 py-2.5 text-right">
                                                        <NominalRupiah nilai={b.mutasi_kredit} varian="inline" />
                                                    </td>
                                                    <td className="px-3 py-2.5 text-right">
                                                        <NominalRupiah nilai={b.saldo_akhir_debit} varian="inline" />
                                                    </td>
                                                    <td className="px-3 py-2.5 text-right">
                                                        <NominalRupiah nilai={b.saldo_akhir_kredit} varian="inline" />
                                                    </td>
                                                </tr>
                                            ))}
                                            <tr className="bg-surface-subtle font-semibold">
                                                <td colSpan={2} className="px-3 py-3 text-right text-xs uppercase">
                                                    Total Neraca Saldo
                                                </td>
                                                <td className="px-3 py-3 text-right">
                                                    <NominalRupiah nilai={neraca_saldo.total.saldo_awal_debit} varian="inline" />
                                                </td>
                                                <td className="px-3 py-3 text-right">
                                                    <NominalRupiah nilai={neraca_saldo.total.saldo_awal_kredit} varian="inline" />
                                                </td>
                                                <td className="px-3 py-3 text-right">
                                                    <NominalRupiah nilai={neraca_saldo.total.mutasi_debit} varian="inline" />
                                                </td>
                                                <td className="px-3 py-3 text-right">
                                                    <NominalRupiah nilai={neraca_saldo.total.mutasi_kredit} varian="inline" />
                                                </td>
                                                <td className="px-3 py-3 text-right">
                                                    <NominalRupiah nilai={neraca_saldo.total.saldo_akhir_debit} varian="inline" />
                                                </td>
                                                <td className="px-3 py-3 text-right">
                                                    <NominalRupiah nilai={neraca_saldo.total.saldo_akhir_kredit} varian="inline" />
                                                </td>
                                            </tr>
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
