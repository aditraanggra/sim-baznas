import { formatRpBulat, tanggalSingkatIndo } from '@/components/pkp/bku/bku-helpers';
import { NominalRupiah } from '@/components/app';
import { Button } from '@/components/ui/button';
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';
import AppLayout from '@/layouts/app-layout';
import { formatAngka, formatRupiah } from '@/lib/format';
import { type BreadcrumbItem, type SharedData } from '@/types';
import { Head, Link, usePage } from '@inertiajs/react';
import { ArrowDown, ArrowUp, ChevronRight, ClipboardList, PieChart, TrendingUp, Wallet } from 'lucide-react';
import * as React from 'react';

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'PKP', href: '/pkp' },
    { title: 'Keuangan', href: '/pkp/keuangan' },
    { title: 'Dasbor Keuangan', href: '/pkp/keuangan' },
];

interface TransaksiTerbaruItem {
    id: number;
    tanggal: string;
    keterangan: string;
    tipe: 'Masuk' | 'Keluar';
    nominal: number;
}

interface KomposisiItem {
    jenis_dana: string;
    total: number;
    persen: number;
}

interface Props {
    ringkasan: {
        total_debit: number;
        total_kredit: number;
        saldo_akhir: number;
        rasio_keluar: number;
        total_transaksi: number;
        jumlah_debit: number;
        jumlah_kredit: number;
        mode_akuntansi: boolean;
    };
    sapa: string;
    tanggal_teks: string;
    tahun: number;
    grafik_bulanan: {
        labels: string[];
        debit: number[];
        kredit: number[];
    };
    transaksi_terbaru: TransaksiTerbaruItem[];
    komposisi_pemasukan: KomposisiItem[];
    mini_mingguan: {
        ada_data: boolean;
        items: { label: string; total: number }[];
    };
}

const PALET_KOMPOSISI = ['var(--chart-1)', 'var(--chart-2)', 'var(--chart-3)', 'var(--chart-4)', 'var(--chart-5)'];

function GrafikTrenBulanan({ labels, debit, kredit }: { labels: string[]; debit: number[]; kredit: number[] }) {
    const [aktifIdx, setAktifIdx] = React.useState<number | null>(null);
    const idGradIn = React.useId();
    const idGradOut = React.useId();

    const maks = Math.max(...debit, ...kredit, 1);
    const fraksi = [0, 0.25, 0.5, 0.75, 1];
    const ticks = fraksi.map((f) => Math.round(maks * f));
    const lebar = 660;
    const tinggi = 260;
    const padKiri = 108;
    const padKanan = 18;
    const padAtas = 18;
    const padBawah = 28;
    const areaW = lebar - padKiri - padKanan;
    const areaH = tinggi - padAtas - padBawah;

    const buatTitik = (arr: number[]) =>
        arr.map((val, idx) => ({
            x: arr.length === 1 ? padKiri + areaW / 2 : padKiri + (idx / (arr.length - 1)) * areaW,
            y: padAtas + areaH - (val / maks) * areaH,
            val,
        }));

    const titikIn = buatTitik(debit);
    const titikOut = buatTitik(kredit);

    const pathGaris = (pts: { x: number; y: number }[]) =>
        pts.map((p, i) => `${i === 0 ? 'M' : 'L'} ${p.x.toFixed(1)} ${p.y.toFixed(1)}`).join(' ');

    const pathArea = (pts: { x: number; y: number }[]) =>
        `${pathGaris(pts)} L ${pts[pts.length - 1].x.toFixed(1)} ${(padAtas + areaH).toFixed(1)} L ${pts[0].x.toFixed(1)} ${(padAtas + areaH).toFixed(1)} Z`;

    return (
        <div>
            {aktifIdx !== null && (
                <div className="bg-surface-subtle border-border mb-2 flex flex-wrap items-center gap-4 rounded-lg border px-3 py-1.5 text-xs tabular-nums">
                    <span className="text-foreground font-semibold">{labels[aktifIdx]}</span>
                    <span className="text-success font-medium">Pemasukan: {formatRupiah(debit[aktifIdx] ?? 0)}</span>
                    <span className="text-destructive font-medium">Pengeluaran: {formatRupiah(kredit[aktifIdx] ?? 0)}</span>
                </div>
            )}

            <div className="w-full overflow-x-auto">
                <svg
                    viewBox={`0 0 ${lebar} ${tinggi}`}
                    role="img"
                    aria-label="Grafik pemasukan dan pengeluaran bulanan"
                    className="h-[250px] w-full min-w-[460px] overflow-visible"
                >
                    <defs>
                        <linearGradient id={idGradIn} x1="0" y1="0" x2="0" y2="1">
                            <stop offset="0%" stopColor="var(--success)" stopOpacity="0.16" />
                            <stop offset="100%" stopColor="var(--success)" stopOpacity="0" />
                        </linearGradient>
                        <linearGradient id={idGradOut} x1="0" y1="0" x2="0" y2="1">
                            <stop offset="0%" stopColor="var(--destructive)" stopOpacity="0.12" />
                            <stop offset="100%" stopColor="var(--destructive)" stopOpacity="0" />
                        </linearGradient>
                    </defs>

                    {fraksi.map((f, idx) => {
                        const y = padAtas + areaH * (1 - f);
                        return (
                            <g key={f}>
                                <line x1={padKiri} y1={y} x2={lebar - padKanan} y2={y} stroke="var(--border)" strokeWidth="1" />
                                <text
                                    x={padKiri - 8}
                                    y={y + 4}
                                    textAnchor="end"
                                    fontSize="10.5"
                                    fill="var(--muted-foreground)"
                                    style={{ fontVariantNumeric: 'tabular-nums' }}
                                >
                                    {formatAngka(ticks[idx])}
                                </text>
                            </g>
                        );
                    })}

                    <path d={pathArea(titikIn)} fill={`url(#${idGradIn})`} />
                    <path d={pathArea(titikOut)} fill={`url(#${idGradOut})`} />
                    <path d={pathGaris(titikIn)} fill="none" stroke="var(--success)" strokeWidth="2.2" />
                    <path d={pathGaris(titikOut)} fill="none" stroke="var(--destructive)" strokeWidth="2.2" />

                    {labels.map((lbl, idx) => {
                        const pIn = titikIn[idx];
                        const pOut = titikOut[idx];
                        const aktif = aktifIdx === idx;
                        return (
                            <g key={lbl}>
                                {aktif && (
                                    <line
                                        x1={pIn.x}
                                        y1={padAtas}
                                        x2={pIn.x}
                                        y2={padAtas + areaH}
                                        stroke="var(--border-strong)"
                                        strokeDasharray="3 3"
                                    />
                                )}
                                <circle
                                    cx={pIn.x}
                                    cy={pIn.y}
                                    r={aktif ? 5 : 3}
                                    fill={aktif ? 'var(--success)' : 'var(--card)'}
                                    stroke="var(--success)"
                                    strokeWidth="2"
                                    tabIndex={0}
                                    onMouseEnter={() => setAktifIdx(idx)}
                                    onMouseLeave={() => setAktifIdx(null)}
                                    onFocus={() => setAktifIdx(idx)}
                                    onBlur={() => setAktifIdx(null)}
                                    className="cursor-pointer outline-hidden"
                                />
                                <circle
                                    cx={pOut.x}
                                    cy={pOut.y}
                                    r={aktif ? 5 : 3}
                                    fill={aktif ? 'var(--destructive)' : 'var(--card)'}
                                    stroke="var(--destructive)"
                                    strokeWidth="2"
                                    onMouseEnter={() => setAktifIdx(idx)}
                                    onMouseLeave={() => setAktifIdx(null)}
                                    className="cursor-pointer"
                                />
                                <text x={pIn.x} y={tinggi - 6} textAnchor="middle" fontSize="11" fill="var(--muted-foreground)">
                                    {lbl}
                                </text>
                            </g>
                        );
                    })}
                </svg>
            </div>
        </div>
    );
}

export default function DasborBku({
    ringkasan,
    sapa,
    tanggal_teks,
    tahun,
    grafik_bulanan,
    transaksi_terbaru,
    komposisi_pemasukan,
    mini_mingguan,
}: Props) {
    const { auth } = usePage<SharedData>().props;
    const [perPage, setPerPage] = React.useState(10);
    const [page, setPage] = React.useState(1);

    const totalTrx = transaksi_terbaru.length;
    const maxPage = Math.max(1, Math.ceil(totalTrx / perPage));
    const curPage = Math.min(page, maxPage);
    const startIdx = (curPage - 1) * perPage;
    const endIdx = Math.min(startIdx + perPage, totalTrx);
    const rowsTampil = transaksi_terbaru.slice(startIdx, endIdx);

    const pagesNomor = React.useMemo(() => {
        const out: (number | 'dots')[] = [];
        let prev: number | null = null;
        for (let p = 1; p <= maxPage; p++) {
            if (p === 1 || p === maxPage || (p >= curPage - 1 && p <= curPage + 1)) {
                if (prev !== null && p - prev > 1) out.push('dots');
                out.push(p);
                prev = p;
            }
        }
        return out;
    }, [curPage, maxPage]);

    const miniMax = Math.max(...mini_mingguan.items.map((m) => m.total), 1);

    return (
        <AppLayout breadcrumbs={breadcrumbs}>
            <Head title="Dasbor Keuangan" />

            <div className="mx-auto flex w-full max-w-[1440px] flex-1 flex-col gap-4 p-4 sm:p-6">
                {/* HERO (persis susunan index.php bkubaznas_amil, selaras warna brand SISFOZIS) */}
                <section className="bg-brand-deep flex flex-wrap items-center justify-between gap-4 rounded-2xl px-5 py-5 text-white sm:px-7 sm:py-6">
                    <div>
                        <p className="text-xs text-white/80">{sapa},</p>
                        <h1 className="font-display mt-0.5 text-xl font-semibold tracking-tight sm:text-2xl">
                            {auth.user?.name ?? 'Pengguna BAZNAS'}
                        </h1>
                        <p className="mt-1.5 max-w-xl text-sm text-white/85">
                            Pantau pemasukan, pengeluaran, dan saldo kas BAZNAS Kabupaten Cianjur secara langsung.
                        </p>
                    </div>
                    <div className="rounded-full border border-white/25 bg-white/15 px-3.5 py-1.5 text-xs font-semibold whitespace-nowrap">
                        {tanggal_teks}
                    </div>
                </section>

                {/* 4 KARTU RINGKASAN */}
                <div className="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
                    <div className="bg-card border-border border-t-success rounded-2xl border border-t-[3px] p-4 shadow-xs">
                        <div className="mb-3 flex items-center gap-2.5">
                            <span className="bg-success-soft text-success inline-flex h-8 w-8 items-center justify-center rounded-lg">
                                <ArrowDown className="h-4 w-4" aria-hidden="true" />
                            </span>
                            <span className="text-muted-foreground text-xs font-medium">Total Pemasukan</span>
                        </div>
                        <NominalRupiah nilai={ringkasan.total_debit} varian="kpi" />
                        <div className="text-muted-foreground mt-3 flex items-center justify-between text-xs">
                            <span>Seluruh periode</span>
                            <Link href="/pkp/keuangan/debit" className="text-success inline-flex items-center font-semibold hover:underline">
                                Lihat detail <ChevronRight className="h-3.5 w-3.5" aria-hidden="true" />
                            </Link>
                        </div>
                    </div>

                    <div className="bg-card border-border border-t-destructive rounded-2xl border border-t-[3px] p-4 shadow-xs">
                        <div className="mb-3 flex items-center gap-2.5">
                            <span className="bg-destructive-soft text-destructive inline-flex h-8 w-8 items-center justify-center rounded-lg">
                                <ArrowUp className="h-4 w-4" aria-hidden="true" />
                            </span>
                            <span className="text-muted-foreground text-xs font-medium">Total Pengeluaran</span>
                        </div>
                        <NominalRupiah nilai={ringkasan.total_kredit} varian="kpi" />
                        <div className="text-muted-foreground mt-3 flex items-center justify-between text-xs">
                            <span>{ringkasan.rasio_keluar}% dari pemasukan</span>
                            <Link href="/pkp/keuangan/kredit" className="text-destructive inline-flex items-center font-semibold hover:underline">
                                Lihat detail <ChevronRight className="h-3.5 w-3.5" aria-hidden="true" />
                            </Link>
                        </div>
                    </div>

                    <div
                        className={`bg-card border-border rounded-2xl border border-t-[3px] p-4 shadow-xs ${
                            ringkasan.saldo_akhir < 0 ? 'border-t-destructive' : 'border-t-info'
                        }`}
                    >
                        <div className="mb-3 flex items-center gap-2.5">
                            <span
                                className={`inline-flex h-8 w-8 items-center justify-center rounded-lg ${
                                    ringkasan.saldo_akhir < 0 ? 'bg-destructive-soft text-destructive' : 'bg-info-soft text-info'
                                }`}
                            >
                                <Wallet className="h-4 w-4" aria-hidden="true" />
                            </span>
                            <span className="text-muted-foreground text-xs font-medium">Saldo Akhir</span>
                        </div>
                        <NominalRupiah
                            nilai={ringkasan.saldo_akhir}
                            varian="kpi"
                            className={ringkasan.saldo_akhir < 0 ? 'text-destructive' : 'text-foreground'}
                        />
                        <div className="mt-3 flex items-center justify-between text-xs">
                            <span
                                className={`rounded-full px-2.5 py-0.5 text-[11px] font-semibold ${
                                    ringkasan.saldo_akhir < 0 ? 'bg-destructive-soft text-destructive' : 'bg-info-soft text-info'
                                }`}
                            >
                                {ringkasan.saldo_akhir < 0 ? 'Defisit' : 'Surplus'}
                            </span>
                            <Link href="/pkp/keuangan/kas-opname" className="text-info inline-flex items-center font-semibold hover:underline">
                                Cash Opname <ChevronRight className="h-3.5 w-3.5" aria-hidden="true" />
                            </Link>
                        </div>
                    </div>

                    <div className="bg-card border-border border-t-warning rounded-2xl border border-t-[3px] p-4 shadow-xs">
                        <div className="mb-3 flex items-center gap-2.5">
                            <span className="bg-warning-soft text-warning inline-flex h-8 w-8 items-center justify-center rounded-lg">
                                <ClipboardList className="h-4 w-4" aria-hidden="true" />
                            </span>
                            <span className="text-muted-foreground text-xs font-medium">Total Transaksi</span>
                        </div>
                        <p className="text-foreground text-2xl leading-8 font-semibold tabular-nums">{formatAngka(ringkasan.total_transaksi)}</p>
                        <div className="text-muted-foreground mt-3 text-xs">Pemasukan + pengeluaran</div>
                    </div>
                </div>

                {/* GRID UTAMA (Kiri 2/3, Kanan 340px persis index.php) */}
                <div className="grid grid-cols-1 items-start gap-4 lg:grid-cols-[minmax(0,1fr)_340px]">
                    <div className="flex min-w-0 flex-col gap-4">
                        {/* GRAFIK BULANAN */}
                        <section className="bg-card border-border rounded-2xl border p-5 shadow-xs">
                            <div className="mb-4 flex flex-wrap items-center justify-between gap-2">
                                <div className="flex items-center gap-2">
                                    <TrendingUp className="text-muted-foreground h-4 w-4" aria-hidden="true" />
                                    <h2 className="text-foreground text-sm font-semibold">Pemasukan &amp; Pengeluaran</h2>
                                    <span className="bg-surface-subtle text-muted-foreground rounded-full px-2.5 py-0.5 text-xs font-semibold tabular-nums">
                                        {tahun}
                                    </span>
                                </div>
                                <div className="text-muted-foreground flex items-center gap-4 text-xs">
                                    <span className="inline-flex items-center gap-1.5">
                                        <span className="bg-success h-2.5 w-2.5 rounded-xs" aria-hidden="true" />
                                        Pemasukan
                                    </span>
                                    <span className="inline-flex items-center gap-1.5">
                                        <span className="bg-destructive h-2.5 w-2.5 rounded-xs" aria-hidden="true" />
                                        Pengeluaran
                                    </span>
                                </div>
                            </div>
                            <GrafikTrenBulanan
                                labels={grafik_bulanan.labels}
                                debit={grafik_bulanan.debit}
                                kredit={grafik_bulanan.kredit}
                            />
                        </section>

                        {/* TRANSAKSI TERBARU */}
                        <section className="bg-card border-border rounded-2xl border p-5 shadow-xs">
                            <div className="mb-4 flex flex-wrap items-center justify-between gap-2">
                                <div className="flex items-center gap-2">
                                    <ClipboardList className="text-muted-foreground h-4 w-4" aria-hidden="true" />
                                    <h2 className="text-foreground text-sm font-semibold">Transaksi Terbaru</h2>
                                </div>
                                <div className="text-muted-foreground flex items-center gap-2 text-xs">
                                    <span>Tampilkan</span>
                                    <Select
                                        value={String(perPage)}
                                        onValueChange={(v) => {
                                            setPerPage(Number(v));
                                            setPage(1);
                                        }}
                                    >
                                        <SelectTrigger className="h-8 w-[68px] text-xs" aria-label="Jumlah baris transaksi terbaru">
                                            <SelectValue />
                                        </SelectTrigger>
                                        <SelectContent>
                                            {[5, 10, 25].map((n) => (
                                                <SelectItem key={n} value={String(n)}>
                                                    {n}
                                                </SelectItem>
                                            ))}
                                        </SelectContent>
                                    </Select>
                                </div>
                            </div>

                            <div className="border-border overflow-x-auto rounded-xl border">
                                <table className="w-full min-w-[540px] border-collapse text-sm">
                                    <thead>
                                        <tr className="bg-surface-subtle border-border text-muted-foreground border-b text-left text-[11px] font-semibold tracking-wider uppercase">
                                            <th className="w-12 px-3.5 py-2.5">No</th>
                                            <th className="w-28 px-3.5 py-2.5">Tanggal</th>
                                            <th className="px-3.5 py-2.5">Keterangan</th>
                                            <th className="w-24 px-3.5 py-2.5">Tipe</th>
                                            <th className="w-40 px-3.5 py-2.5 text-right">Nominal</th>
                                        </tr>
                                    </thead>
                                    <tbody className="divide-border divide-y">
                                        {rowsTampil.length === 0 ? (
                                            <tr>
                                                <td colSpan={5} className="text-muted-foreground px-4 py-8 text-center text-sm">
                                                    Belum ada transaksi tercatat. Tambahkan data pada menu Debit atau Kredit.
                                                </td>
                                            </tr>
                                        ) : (
                                            rowsTampil.map((r, idx) => {
                                                const masuk = r.tipe === 'Masuk';
                                                return (
                                                    <tr key={`${r.tipe}-${r.id}-${idx}`} className="hover:bg-surface-subtle transition-colors">
                                                        <td className="text-muted-foreground px-3.5 py-2.5 text-xs tabular-nums">
                                                            {startIdx + idx + 1}
                                                        </td>
                                                        <td className="text-muted-foreground px-3.5 py-2.5 text-xs whitespace-nowrap tabular-nums">
                                                            {tanggalSingkatIndo(r.tanggal)}
                                                        </td>
                                                        <td className="text-foreground max-w-[260px] truncate px-3.5 py-2.5" title={r.keterangan}>
                                                            {r.keterangan}
                                                        </td>
                                                        <td className="px-3.5 py-2.5">
                                                            <span
                                                                className={`inline-block rounded-full px-2.5 py-0.5 text-[11px] font-semibold ${
                                                                    masuk
                                                                        ? 'bg-success-soft text-success'
                                                                        : 'bg-destructive-soft text-destructive'
                                                                }`}
                                                            >
                                                                {r.tipe}
                                                            </span>
                                                        </td>
                                                        <td
                                                            className={`px-3.5 py-2.5 text-right text-xs font-semibold whitespace-nowrap tabular-nums ${
                                                                masuk ? 'text-success' : 'text-destructive'
                                                            }`}
                                                        >
                                                            {masuk ? '+ ' : '- '}
                                                            {formatRpBulat(r.nominal)}
                                                        </td>
                                                    </tr>
                                                );
                                            })
                                        )}
                                    </tbody>
                                </table>
                            </div>

                            {totalTrx > 0 && (
                                <div className="text-muted-foreground mt-3 flex flex-wrap items-center justify-between gap-2 text-xs">
                                    <p className="tabular-nums">
                                        Menampilkan <span className="text-foreground font-semibold">{startIdx + 1}</span> sampai{' '}
                                        <span className="text-foreground font-semibold">{endIdx}</span> dari{' '}
                                        <span className="text-foreground font-semibold">{totalTrx}</span> transaksi
                                    </p>
                                    <div className="flex items-center gap-1">
                                        <Button
                                            type="button"
                                            variant="outline"
                                            size="sm"
                                            className="h-8 px-2"
                                            disabled={curPage <= 1}
                                            onClick={() => setPage(curPage - 1)}
                                            aria-label="Halaman sebelumnya"
                                        >
                                            &lsaquo;
                                        </Button>
                                        {pagesNomor.map((p, idx) =>
                                            p === 'dots' ? (
                                                <span key={`d-${idx}`} className="px-1">
                                                    ...
                                                </span>
                                            ) : (
                                                <Button
                                                    key={p}
                                                    type="button"
                                                    size="sm"
                                                    variant={p === curPage ? 'default' : 'outline'}
                                                    className="h-8 min-w-8 px-2 tabular-nums"
                                                    onClick={() => setPage(p)}
                                                >
                                                    {p}
                                                </Button>
                                            ),
                                        )}
                                        <Button
                                            type="button"
                                            variant="outline"
                                            size="sm"
                                            className="h-8 px-2"
                                            disabled={curPage >= maxPage}
                                            onClick={() => setPage(curPage + 1)}
                                            aria-label="Halaman berikutnya"
                                        >
                                            &rsaquo;
                                        </Button>
                                    </div>
                                </div>
                            )}
                        </section>
                    </div>

                    {/* PANEL SAMPING: KOMPOSISI PEMASUKAN & MINI BAR 5 MINGGU */}
                    <aside className="bg-card border-border rounded-2xl border p-5 shadow-xs">
                        <div className="mb-3 flex items-center gap-2">
                            <PieChart className="text-muted-foreground h-4 w-4" aria-hidden="true" />
                            <h2 className="text-foreground text-sm font-semibold">Komposisi Pemasukan</h2>
                        </div>

                        {komposisi_pemasukan.length === 0 ? (
                            <div className="bg-surface-subtle text-muted-foreground rounded-xl p-4 text-center text-xs">
                                Belum ada data pemasukan.
                            </div>
                        ) : (
                            <div className="divide-border divide-y">
                                {komposisi_pemasukan.map((al, idx) => {
                                    const warna = PALET_KOMPOSISI[idx % PALET_KOMPOSISI.length];
                                    return (
                                        <div key={al.jenis_dana} className="py-3 first:pt-1">
                                            <div className="mb-2 flex items-center justify-between gap-2">
                                                <span className="text-foreground flex min-w-0 items-center gap-2 text-xs font-semibold">
                                                    <span className="h-2.5 w-2.5 shrink-0 rounded-full" style={{ backgroundColor: warna }} />
                                                    <span className="truncate">{al.jenis_dana}</span>
                                                </span>
                                                <div className="text-right tabular-nums">
                                                    <p className="text-foreground text-xs font-semibold">{formatRpBulat(al.total)}</p>
                                                    <p className="text-muted-foreground text-[11px]">
                                                        {al.persen.toLocaleString('id-ID', { minimumFractionDigits: 1, maximumFractionDigits: 1 })}%
                                                    </p>
                                                </div>
                                            </div>
                                            <div className="bg-surface-subtle h-1.5 w-full overflow-hidden rounded-full">
                                                <div
                                                    className="h-full rounded-full"
                                                    style={{ width: `${Math.min(100, al.persen)}%`, backgroundColor: warna }}
                                                />
                                            </div>
                                        </div>
                                    );
                                })}
                            </div>
                        )}

                        <div className="border-border my-4 border-t" />
                        <p className="text-muted-foreground mb-3 text-xs font-semibold">Pemasukan 5 minggu terakhir</p>

                        {!mini_mingguan.ada_data ? (
                            <div className="bg-surface-subtle text-muted-foreground rounded-xl p-4 text-center text-xs">
                                Belum ada pemasukan dalam 5 minggu terakhir.
                            </div>
                        ) : (
                            <div className="grid h-36 grid-cols-5 items-end gap-2 pt-2">
                                {mini_mingguan.items.map((item, idx) => {
                                    const tinggiPct = item.total > 0 ? Math.max(10, Math.round((item.total / miniMax) * 100)) : 4;
                                    const tertinggi = item.total === miniMax && item.total > 0;
                                    return (
                                        <div key={`${item.label}-${idx}`} className="flex h-full flex-col items-center justify-end gap-1.5">
                                            <div
                                                className={`w-full max-w-[34px] rounded-t-md transition-all ${
                                                    tertinggi ? 'bg-primary' : 'bg-chart-bar-idle'
                                                }`}
                                                style={{ height: `${tinggiPct}%` }}
                                                title={`${item.label}: ${formatRpBulat(item.total)}`}
                                            />
                                            <span className="text-muted-foreground text-[10.5px] tabular-nums">{item.label}</span>
                                        </div>
                                    );
                                })}
                            </div>
                        )}
                    </aside>
                </div>
            </div>
        </AppLayout>
    );
}
