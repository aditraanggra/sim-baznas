import { NominalRupiah } from '@/components/app';
import { formatRpBulat } from '@/components/pkp/bku/bku-helpers';
import { Button } from '@/components/ui/button';
import { Label } from '@/components/ui/label';
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';
import AppLayout from '@/layouts/app-layout';
import { formatAngka } from '@/lib/format';
import { type BreadcrumbItem } from '@/types';
import { Head, router } from '@inertiajs/react';
import { Calendar, FileSpreadsheet, Printer, RotateCcw, TrendingUp, Users, Wallet } from 'lucide-react';
import * as React from 'react';

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'PKP', href: '/pkp' },
    { title: 'Keuangan', href: '/pkp/keuangan' },
    { title: 'Laporan Bulanan', href: '/pkp/keuangan/laporan-bulanan' },
];

interface BulanAngka {
    mustahik: number;
    dana: number;
}

interface BarisLaporan {
    label: string;
    bulan: Record<number, BulanAngka>;
    total_mustahik: number;
    total_dana: number;
}

interface Props {
    filter: {
        tahun: number;
        bulan: string;
        jenis_dana: string;
    };
    single_mode: boolean;
    bulan_list: number[];
    bulan_nama: string[];
    periode_label: string;
    jenis_label: string;
    tahun_opsi: number[];
    kpi: {
        total_mustahik: number;
        total_dana: number;
        bulan_puncak: string | null;
        max_dana: number;
    };
    per_asnaf: BarisLaporan[];
    total_asnaf_per_bulan: Record<number, BulanAngka>;
    grand_asnaf: BulanAngka;
    per_program: BarisLaporan[];
    total_program_per_bulan: Record<number, BulanAngka>;
    grand_program: BulanAngka;
}

const TEMA_DANA: Record<string, { badge: string; headerBg: string; footerBg: string }> = {
    semua: {
        badge: 'bg-primary-soft text-primary border-primary/20',
        headerBg: 'bg-primary-soft/60',
        footerBg: 'bg-primary-soft/50',
    },
    zakat: {
        badge: 'bg-success-soft text-success border-success/20',
        headerBg: 'bg-success-soft/70',
        footerBg: 'bg-success-soft/60',
    },
    infak: {
        badge: 'bg-info-soft text-info border-info/20',
        headerBg: 'bg-info-soft/70',
        footerBg: 'bg-info-soft/60',
    },
    amil: {
        badge: 'bg-warning-soft text-warning border-warning/20',
        headerBg: 'bg-warning-soft/70',
        footerBg: 'bg-warning-soft/60',
    },
};

export default function BkuLaporanBulananIndex({
    filter,
    single_mode,
    bulan_list,
    bulan_nama,
    periode_label,
    jenis_label,
    tahun_opsi,
    kpi,
    per_asnaf,
    total_asnaf_per_bulan,
    grand_asnaf,
    per_program,
    total_program_per_bulan,
    grand_program,
}: Props) {
    const tema = TEMA_DANA[filter.jenis_dana] ?? TEMA_DANA.semua;

    const terapkan = (next: Partial<{ tahun: number; bulan: string; jenis_dana: string }>) => {
        router.get(
            '/pkp/keuangan/laporan-bulanan',
            {
                tahun: next.tahun ?? filter.tahun,
                bulan: next.bulan ?? filter.bulan,
                jenis_dana: next.jenis_dana ?? filter.jenis_dana,
            },
            { preserveState: true, preserveScroll: true, replace: true },
        );
    };

    const queryStr = React.useMemo(() => {
        const p = new URLSearchParams();
        p.set('tahun', String(filter.tahun));
        p.set('bulan', filter.bulan);
        p.set('jenis_dana', filter.jenis_dana);
        return p.toString();
    }, [filter]);

    const adaFilterKustom = filter.bulan !== 'semua' || filter.jenis_dana !== 'semua';

    const renderTabel = (
        judul: string,
        kolomUtama: string,
        rows: BarisLaporan[],
        totalPerBulan: Record<number, BulanAngka>,
        grand: BulanAngka,
    ) => (
        <section className="bg-card border-border overflow-hidden rounded-2xl border shadow-xs">
            <div className="border-border flex flex-wrap items-center justify-between gap-2 border-b px-4 py-3.5">
                <h2 className="text-foreground text-sm font-semibold">{judul}</h2>
                <span className={`rounded-full border px-2.5 py-0.5 text-[11px] font-semibold ${tema.badge}`}>{jenis_label}</span>
            </div>

            <div className="overflow-x-auto">
                <table className={`w-full border-collapse text-xs ${single_mode ? 'min-w-[540px]' : 'min-w-[1400px]'}`}>
                    <thead>
                        <tr className={`border-border border-b ${tema.headerBg}`}>
                            <th
                                rowSpan={2}
                                className="bg-card border-border text-muted-foreground w-10 border-r px-3 py-2.5 text-center text-[11px] font-semibold tracking-wider uppercase md:sticky md:left-0 md:z-20"
                            >
                                No
                            </th>
                            <th
                                rowSpan={2}
                                className="bg-card border-border text-muted-foreground min-w-[140px] border-r px-3 py-2.5 text-left text-[11px] font-semibold tracking-wider uppercase md:sticky md:left-10 md:z-20"
                            >
                                {kolomUtama}
                            </th>
                            {bulan_list.map((b) => (
                                <th
                                    key={b}
                                    colSpan={2}
                                    className="border-border text-foreground border-r px-2.5 py-2 text-center text-[11px] font-semibold tracking-wider uppercase"
                                >
                                    {bulan_nama[b]}
                                </th>
                            ))}
                            {!single_mode && (
                                <th
                                    colSpan={2}
                                    className="text-foreground px-2.5 py-2 text-center text-[11px] font-semibold tracking-wider uppercase"
                                >
                                    Total {filter.tahun}
                                </th>
                            )}
                        </tr>
                        <tr className="bg-surface-subtle border-border text-muted-foreground border-b text-[10px] font-semibold tracking-wider uppercase">
                            {bulan_list.map((b) => (
                                <React.Fragment key={`sub-${b}`}>
                                    <th className="border-border border-r px-2 py-1.5 text-right whitespace-nowrap">Mustahik</th>
                                    <th className="border-border border-r px-2.5 py-1.5 text-right whitespace-nowrap">Dana (Rp)</th>
                                </React.Fragment>
                            ))}
                            {!single_mode && (
                                <>
                                    <th className="border-border border-r px-2 py-1.5 text-right whitespace-nowrap">Mustahik</th>
                                    <th className="px-2.5 py-1.5 text-right whitespace-nowrap">Dana (Rp)</th>
                                </>
                            )}
                        </tr>
                    </thead>

                    <tbody className="divide-border divide-y">
                        {rows.map((row, idx) => (
                            <tr key={row.label} className="hover:bg-surface-subtle transition-colors">
                                <td className="bg-card border-border text-muted-foreground border-r px-3 py-2.5 text-center tabular-nums md:sticky md:left-0 md:z-10">
                                    {idx + 1}
                                </td>
                                <td className="bg-card border-border text-foreground border-r px-3 py-2.5 font-medium whitespace-nowrap md:sticky md:left-10 md:z-10">
                                    {row.label}
                                </td>
                                {bulan_list.map((b) => {
                                    const cell = row.bulan[b] ?? { mustahik: 0, dana: 0 };
                                    return (
                                        <React.Fragment key={`${row.label}-${b}`}>
                                            <td className="border-border border-r px-2 py-2.5 text-right tabular-nums">
                                                {cell.mustahik > 0 ? (
                                                    <span className="text-foreground">{formatAngka(cell.mustahik)}</span>
                                                ) : (
                                                    <span className="text-muted-foreground">-</span>
                                                )}
                                            </td>
                                            <td className="border-border border-r px-2.5 py-2.5 text-right whitespace-nowrap tabular-nums">
                                                {cell.dana > 0 ? (
                                                    <span className="text-foreground font-medium">{formatAngka(cell.dana)}</span>
                                                ) : (
                                                    <span className="text-muted-foreground">-</span>
                                                )}
                                            </td>
                                        </React.Fragment>
                                    );
                                })}
                                {!single_mode && (
                                    <>
                                        <td className="bg-surface-subtle/60 border-border border-r px-2 py-2.5 text-right font-semibold tabular-nums">
                                            {row.total_mustahik > 0 ? formatAngka(row.total_mustahik) : <span className="text-muted-foreground">-</span>}
                                        </td>
                                        <td className="bg-surface-subtle/60 px-2.5 py-2.5 text-right font-semibold whitespace-nowrap tabular-nums">
                                            {row.total_dana > 0 ? formatAngka(row.total_dana) : <span className="text-muted-foreground">-</span>}
                                        </td>
                                    </>
                                )}
                            </tr>
                        ))}
                    </tbody>

                    <tfoot className={`border-border border-t font-semibold ${tema.footerBg}`}>
                        <tr>
                            <td
                                colSpan={2}
                                className="bg-card border-border text-foreground border-r px-3 py-3 text-xs tracking-wider uppercase md:sticky md:left-0 md:z-10"
                            >
                                JUMLAH
                            </td>
                            {bulan_list.map((b) => {
                                const tot = totalPerBulan[b] ?? { mustahik: 0, dana: 0 };
                                return (
                                    <React.Fragment key={`tot-${b}`}>
                                        <td className="border-border text-foreground border-r px-2 py-3 text-right tabular-nums">
                                            {tot.mustahik > 0 ? formatAngka(tot.mustahik) : '-'}
                                        </td>
                                        <td className="border-border text-foreground border-r px-2.5 py-3 text-right whitespace-nowrap tabular-nums">
                                            {tot.dana > 0 ? formatAngka(tot.dana) : '-'}
                                        </td>
                                    </React.Fragment>
                                );
                            })}
                            {!single_mode && (
                                <>
                                    <td className="border-border text-foreground border-r px-2 py-3 text-right tabular-nums">
                                        {grand.mustahik > 0 ? formatAngka(grand.mustahik) : '-'}
                                    </td>
                                    <td className="text-foreground px-2.5 py-3 text-right whitespace-nowrap tabular-nums">
                                        {grand.dana > 0 ? formatAngka(grand.dana) : '-'}
                                    </td>
                                </>
                            )}
                        </tr>
                    </tfoot>
                </table>
            </div>
        </section>
    );

    return (
        <AppLayout breadcrumbs={breadcrumbs}>
            <Head title={`Laporan Bulanan ${filter.tahun}`} />

            <div className="mx-auto flex w-full max-w-[1400px] flex-1 flex-col gap-4 p-4 sm:p-6">
                {/* HEADER */}
                <div className="flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <h1 className="font-display text-foreground text-xl font-semibold tracking-tight sm:text-[22px]">Laporan Bulanan</h1>
                        <p className="text-muted-foreground mt-0.5 text-sm">
                            Rekapitulasi penyaluran dana dan penerima manfaat per asnaf serta per program.
                        </p>
                    </div>

                    <div className="flex flex-wrap items-center gap-2">
                        <Button asChild variant="outline" className="h-10 gap-1.5 sm:h-9">
                            <a href={`/pkp/keuangan/laporan-bulanan/cetak?${queryStr}`} target="_blank" rel="noreferrer">
                                <Printer className="h-4 w-4" aria-hidden="true" />
                                <span>Cetak PDF</span>
                            </a>
                        </Button>
                        <Button asChild className="h-10 gap-1.5 sm:h-9">
                            <a href={`/pkp/keuangan/laporan-bulanan/excel?${queryStr}`}>
                                <FileSpreadsheet className="h-4 w-4" aria-hidden="true" />
                                <span>Ekspor Excel</span>
                            </a>
                        </Button>
                    </div>
                </div>

                {/* FILTER BAR */}
                <section className="bg-card border-border flex flex-wrap items-end gap-3 rounded-2xl border p-4 shadow-xs">
                    <div className="w-32 space-y-1">
                        <Label htmlFor="lb-tahun" className="text-xs">
                            Tahun
                        </Label>
                        <Select value={String(filter.tahun)} onValueChange={(v) => terapkan({ tahun: Number(v) })}>
                            <SelectTrigger id="lb-tahun" className="h-9 text-xs">
                                <SelectValue />
                            </SelectTrigger>
                            <SelectContent>
                                {tahun_opsi.map((y) => (
                                    <SelectItem key={y} value={String(y)}>
                                        {y}
                                    </SelectItem>
                                ))}
                            </SelectContent>
                        </Select>
                    </div>

                    <div className="w-48 space-y-1">
                        <Label htmlFor="lb-bulan" className="text-xs">
                            Bulan
                        </Label>
                        <Select value={filter.bulan} onValueChange={(v) => terapkan({ bulan: v })}>
                            <SelectTrigger id="lb-bulan" className="h-9 text-xs">
                                <SelectValue />
                            </SelectTrigger>
                            <SelectContent>
                                <SelectItem value="semua">Semua Bulan (Jan - Des)</SelectItem>
                                {Array.from({ length: 12 }, (_, i) => i + 1).map((m) => (
                                    <SelectItem key={m} value={String(m)}>
                                        {bulan_nama[m]}
                                    </SelectItem>
                                ))}
                            </SelectContent>
                        </Select>
                    </div>

                    <div className="w-52 space-y-1">
                        <Label htmlFor="lb-dana" className="text-xs">
                            Jenis Dana
                        </Label>
                        <Select value={filter.jenis_dana} onValueChange={(v) => terapkan({ jenis_dana: v })}>
                            <SelectTrigger id="lb-dana" className="h-9 text-xs">
                                <SelectValue />
                            </SelectTrigger>
                            <SelectContent>
                                <SelectItem value="semua">Semua Jenis Dana</SelectItem>
                                <SelectItem value="zakat">Zakat</SelectItem>
                                <SelectItem value="infak">Infak / Sedekah</SelectItem>
                                <SelectItem value="amil">Amil / Operasional</SelectItem>
                            </SelectContent>
                        </Select>
                    </div>

                    {adaFilterKustom && (
                        <Button
                            type="button"
                            variant="ghost"
                            size="sm"
                            className="h-9 gap-1.5 text-xs"
                            onClick={() => terapkan({ bulan: 'semua', jenis_dana: 'semua' })}
                        >
                            <RotateCcw className="h-3.5 w-3.5" aria-hidden="true" />
                            <span>Reset Filter</span>
                        </Button>
                    )}
                </section>

                {/* KARTU KPI */}
                <div className={`grid grid-cols-1 gap-4 sm:grid-cols-2 ${single_mode ? 'lg:grid-cols-3' : 'lg:grid-cols-4'}`}>
                    <div className="bg-card border-border rounded-2xl border p-4 shadow-xs">
                        <div className="flex items-center justify-between">
                            <span className="text-muted-foreground text-xs font-medium">Periode Laporan</span>
                            <Calendar className="text-primary h-4 w-4" aria-hidden="true" />
                        </div>
                        <p className="text-foreground mt-2 text-lg font-semibold">{periode_label}</p>
                        <p className="text-muted-foreground mt-1 text-xs">{jenis_label}</p>
                    </div>

                    <div className="bg-card border-border rounded-2xl border p-4 shadow-xs">
                        <div className="flex items-center justify-between">
                            <span className="text-muted-foreground text-xs font-medium">Total Mustahik</span>
                            <Users className="text-success h-4 w-4" aria-hidden="true" />
                        </div>
                        <p className="text-foreground mt-2 text-2xl font-semibold tabular-nums">
                            {formatAngka(kpi.total_mustahik)} <span className="text-muted-foreground text-sm font-medium">penerima</span>
                        </p>
                        <p className="text-muted-foreground mt-1 text-xs">Akumulasi orang dan lembaga</p>
                    </div>

                    <div className="bg-card border-border rounded-2xl border p-4 shadow-xs">
                        <div className="flex items-center justify-between">
                            <span className="text-muted-foreground text-xs font-medium">Total Dana Tersalurkan</span>
                            <Wallet className="text-primary h-4 w-4" aria-hidden="true" />
                        </div>
                        <div className="mt-2">
                            <NominalRupiah nilai={kpi.total_dana} varian="kpi" />
                        </div>
                        <p className="text-muted-foreground mt-1 text-xs">Total dari seluruh kategori asnaf</p>
                    </div>

                    {!single_mode && (
                        <div className="bg-card border-border rounded-2xl border p-4 shadow-xs">
                            <div className="flex items-center justify-between">
                                <span className="text-muted-foreground text-xs font-medium">Penyaluran Tertinggi</span>
                                <TrendingUp className="text-warning h-4 w-4" aria-hidden="true" />
                            </div>
                            <p className="text-foreground mt-2 text-lg font-semibold">{kpi.bulan_puncak ?? 'Belum ada data'}</p>
                            <p className="text-muted-foreground mt-1 text-xs tabular-nums">
                                {kpi.max_dana > 0 ? formatRpBulat(kpi.max_dana) : 'Rp 0'}
                            </p>
                        </div>
                    )}
                </div>

                {/* TABEL PER-ASNAF */}
                {renderTabel('Laporan Penyaluran Per-Asnaf', 'Asnaf', per_asnaf, total_asnaf_per_bulan, grand_asnaf)}

                {/* TABEL PER-PROGRAM */}
                {renderTabel('Laporan Penyaluran Per-Program', 'Program', per_program, total_program_per_bulan, grand_program)}
            </div>
        </AppLayout>
    );
}
