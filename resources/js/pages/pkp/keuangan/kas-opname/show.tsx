import { NominalRupiah } from '@/components/app';
import { formatRpBulat } from '@/components/pkp/bku/bku-helpers';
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
import AppLayout from '@/layouts/app-layout';
import { formatAngka } from '@/lib/format';
import { type BreadcrumbItem } from '@/types';
import { Head, Link, router } from '@inertiajs/react';
import { ArrowLeft, Banknote, Coins, Printer, Scale, Trash2, Wallet } from 'lucide-react';
import * as React from 'react';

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

interface OpnameDetail {
    id: number;
    tanggal: string;
    tanggal_label: string;
    tanggal_panjang: string;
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
    total_lembar: number;
    total_keping: number;
}

interface Props {
    item: OpnameDetail;
    opsi: {
        kertas: PecahanDef[];
        logam: PecahanDef[];
    };
    akses: {
        boleh_kelola: boolean;
    };
}

export default function BkuCashOpnameShow({ item, opsi, akses }: Props) {
    const [hapusOpen, setHapusOpen] = React.useState(false);

    const breadcrumbs: BreadcrumbItem[] = [
        { title: 'PKP', href: '/pkp' },
        { title: 'Keuangan', href: '/pkp/keuangan' },
        { title: 'Cash Opname', href: '/pkp/keuangan/kas-opname' },
        { title: `Detail #${item.id}`, href: `/pkp/keuangan/kas-opname/${item.id}` },
    ];

    const statusLabel = item.selisih === 0 ? 'Sesuai' : item.selisih > 0 ? 'Lebih' : 'Kurang';
    const statusCls =
        item.selisih === 0
            ? 'bg-success-soft text-success border-success/20'
            : item.selisih > 0
              ? 'bg-info-soft text-info border-info/20'
              : 'bg-danger-soft text-danger border-danger/20';

    const konfirmasiHapus = () => {
        router.delete('/pkp/keuangan/kas-opname/massal', {
            data: { ids: [item.id], ke_daftar: true },
        });
    };

    return (
        <AppLayout breadcrumbs={breadcrumbs}>
            <Head title={`Detail Cash Opname #${item.id}`} />

            <div className="mx-auto flex w-full max-w-[1100px] flex-1 flex-col gap-4 p-4 sm:p-6">
                {/* TOP BAR */}
                <div className="flex flex-wrap items-center justify-between gap-3">
                    <Button asChild variant="outline" className="h-10 gap-1.5 sm:h-9">
                        <Link href="/pkp/keuangan/kas-opname">
                            <ArrowLeft className="h-4 w-4" aria-hidden="true" />
                            <span>Kembali ke Daftar</span>
                        </Link>
                    </Button>

                    <div className="flex flex-wrap items-center gap-2">
                        <Button asChild variant="outline" className="h-10 gap-1.5 sm:h-9">
                            <a href={`/pkp/keuangan/kas-opname/${item.id}/cetak`} target="_blank" rel="noreferrer">
                                <Printer className="h-4 w-4" aria-hidden="true" />
                                <span>Cetak Berita Acara</span>
                            </a>
                        </Button>
                        {akses.boleh_kelola && (
                            <Button
                                type="button"
                                variant="destructive"
                                className="h-10 gap-1.5 sm:h-9"
                                onClick={() => setHapusOpen(true)}
                            >
                                <Trash2 className="h-4 w-4" aria-hidden="true" />
                                <span>Hapus</span>
                            </Button>
                        )}
                    </div>
                </div>

                <div>
                    <h1 className="font-display text-foreground text-xl font-semibold tracking-tight sm:text-[22px]">
                        Berita Acara Cash Opname
                    </h1>
                    <p className="text-muted-foreground mt-0.5 text-sm">{item.tanggal_panjang}</p>
                </div>

                {/* 4 KARTU RINGKASAN */}
                <div className="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
                    <div className="bg-card border-border rounded-2xl border p-4 shadow-xs">
                        <div className="flex items-center justify-between">
                            <span className="text-muted-foreground text-xs font-medium">Total Uang Tunai</span>
                            <Banknote className="text-primary h-4 w-4" aria-hidden="true" />
                        </div>
                        <div className="mt-2">
                            <NominalRupiah nilai={item.total_tunai} varian="kpi" />
                        </div>
                    </div>

                    <div className="bg-card border-border rounded-2xl border p-4 shadow-xs">
                        <div className="flex items-center justify-between">
                            <span className="text-muted-foreground text-xs font-medium">Saldo Akuntansi</span>
                            <Wallet className="text-muted-foreground h-4 w-4" aria-hidden="true" />
                        </div>
                        <div className="mt-2">
                            <NominalRupiah nilai={item.saldo_accounting} varian="kpi" />
                        </div>
                    </div>

                    <div className="bg-card border-border rounded-2xl border p-4 shadow-xs">
                        <div className="flex items-center justify-between">
                            <span className="text-muted-foreground text-xs font-medium">Selisih</span>
                            <span className={`rounded-full border px-2 py-0.5 text-[11px] font-semibold ${statusCls}`}>{statusLabel}</span>
                        </div>
                        <div className="mt-2">
                            <NominalRupiah nilai={item.selisih} varian="kpi" />
                        </div>
                    </div>

                    <div className="bg-card border-border rounded-2xl border p-4 shadow-xs">
                        <div className="flex items-center justify-between">
                            <span className="text-muted-foreground text-xs font-medium">Jumlah Fisik</span>
                            <Coins className="text-muted-foreground h-4 w-4" aria-hidden="true" />
                        </div>
                        <p className="text-foreground mt-2 text-lg font-semibold tabular-nums">{formatAngka(item.total_lembar)} lembar</p>
                        <p className="text-muted-foreground text-xs tabular-nums">{formatAngka(item.total_keping)} keping logam</p>
                    </div>
                </div>

                {/* 2 TABEL RINCIAN PECAHAN */}
                <div className="grid grid-cols-1 gap-4 lg:grid-cols-2">
                    <section className="bg-card border-border overflow-hidden rounded-2xl border shadow-xs">
                        <div className="border-border flex items-center justify-between border-b px-4 py-3">
                            <h2 className="text-foreground text-sm font-semibold">Rincian Uang Kertas</h2>
                            <span className="text-primary text-xs font-semibold tabular-nums">{formatRpBulat(item.total_kertas)}</span>
                        </div>
                        <table className="w-full border-collapse text-sm">
                            <thead className="bg-surface-subtle">
                                <tr className="border-border text-muted-foreground border-b text-left text-[11px] font-semibold tracking-wider uppercase">
                                    <th className="px-4 py-2.5">Pecahan</th>
                                    <th className="px-3 py-2.5 text-right">Lembar</th>
                                    <th className="px-4 py-2.5 text-right">Subtotal</th>
                                </tr>
                            </thead>
                            <tbody className="divide-border divide-y">
                                {opsi.kertas.map((p) => {
                                    const qty = item[p.kolom];
                                    return (
                                        <tr key={p.kolom}>
                                            <td className="text-foreground px-4 py-2.5 text-xs font-medium tabular-nums">{p.label}</td>
                                            <td className="text-muted-foreground px-3 py-2.5 text-right text-xs tabular-nums">{formatAngka(qty)}</td>
                                            <td className="text-foreground px-4 py-2.5 text-right text-xs font-medium tabular-nums">
                                                {formatRpBulat(qty * p.nominal)}
                                            </td>
                                        </tr>
                                    );
                                })}
                            </tbody>
                            <tfoot className="bg-surface-subtle border-border border-t font-semibold">
                                <tr>
                                    <td className="px-4 py-2.5 text-xs">Total Uang Kertas</td>
                                    <td className="px-3 py-2.5 text-right text-xs tabular-nums">{formatAngka(item.total_lembar)}</td>
                                    <td className="text-foreground px-4 py-2.5 text-right text-xs tabular-nums">
                                        {formatRpBulat(item.total_kertas)}
                                    </td>
                                </tr>
                            </tfoot>
                        </table>
                    </section>

                    <section className="bg-card border-border overflow-hidden rounded-2xl border shadow-xs">
                        <div className="border-border flex items-center justify-between border-b px-4 py-3">
                            <h2 className="text-foreground text-sm font-semibold">Rincian Uang Logam</h2>
                            <span className="text-primary text-xs font-semibold tabular-nums">{formatRpBulat(item.total_logam)}</span>
                        </div>
                        <table className="w-full border-collapse text-sm">
                            <thead className="bg-surface-subtle">
                                <tr className="border-border text-muted-foreground border-b text-left text-[11px] font-semibold tracking-wider uppercase">
                                    <th className="px-4 py-2.5">Pecahan</th>
                                    <th className="px-3 py-2.5 text-right">Keping</th>
                                    <th className="px-4 py-2.5 text-right">Subtotal</th>
                                </tr>
                            </thead>
                            <tbody className="divide-border divide-y">
                                {opsi.logam.map((p) => {
                                    const qty = item[p.kolom];
                                    return (
                                        <tr key={p.kolom}>
                                            <td className="text-foreground px-4 py-2.5 text-xs font-medium tabular-nums">{p.label}</td>
                                            <td className="text-muted-foreground px-3 py-2.5 text-right text-xs tabular-nums">{formatAngka(qty)}</td>
                                            <td className="text-foreground px-4 py-2.5 text-right text-xs font-medium tabular-nums">
                                                {formatRpBulat(qty * p.nominal)}
                                            </td>
                                        </tr>
                                    );
                                })}
                            </tbody>
                            <tfoot className="bg-surface-subtle border-border border-t font-semibold">
                                <tr>
                                    <td className="px-4 py-2.5 text-xs">Total Uang Logam</td>
                                    <td className="px-3 py-2.5 text-right text-xs tabular-nums">{formatAngka(item.total_keping)}</td>
                                    <td className="text-foreground px-4 py-2.5 text-right text-xs tabular-nums">
                                        {formatRpBulat(item.total_logam)}
                                    </td>
                                </tr>
                            </tfoot>
                        </table>
                    </section>
                </div>

                {/* PERBANDINGAN & KETERANGAN */}
                <div className="grid grid-cols-1 gap-4 lg:grid-cols-2">
                    <section className="bg-card border-border rounded-2xl border p-4 shadow-xs sm:p-5">
                        <div className="mb-3 flex items-center gap-2">
                            <Scale className="text-primary h-4 w-4" aria-hidden="true" />
                            <h2 className="text-foreground text-sm font-semibold">Perbandingan Fisik vs Akuntansi</h2>
                        </div>
                        <dl className="space-y-2.5 text-sm">
                            <div className="flex items-center justify-between">
                                <dt className="text-muted-foreground text-xs">Total Uang Kertas</dt>
                                <dd className="text-foreground font-medium tabular-nums">{formatRpBulat(item.total_kertas)}</dd>
                            </div>
                            <div className="flex items-center justify-between">
                                <dt className="text-muted-foreground text-xs">Total Uang Logam</dt>
                                <dd className="text-foreground font-medium tabular-nums">{formatRpBulat(item.total_logam)}</dd>
                            </div>
                            <div className="border-border flex items-center justify-between border-t pt-2">
                                <dt className="text-foreground text-xs font-semibold">Total Fisik Tunai</dt>
                                <dd className="text-foreground font-semibold tabular-nums">{formatRpBulat(item.total_tunai)}</dd>
                            </div>
                            <div className="flex items-center justify-between">
                                <dt className="text-muted-foreground text-xs">Saldo Buku Akuntansi</dt>
                                <dd className="text-foreground font-medium tabular-nums">{formatRpBulat(item.saldo_accounting)}</dd>
                            </div>
                            <div className="border-border flex items-center justify-between border-t pt-2">
                                <dt className="text-foreground text-xs font-semibold">Selisih ({statusLabel})</dt>
                                <dd className="text-foreground font-semibold tabular-nums">{formatRpBulat(item.selisih)}</dd>
                            </div>
                        </dl>
                    </section>

                    <section className="bg-card border-border rounded-2xl border p-4 shadow-xs sm:p-5">
                        <h2 className="text-foreground mb-3 text-sm font-semibold">Keterangan &amp; Tanggal</h2>
                        <dl className="space-y-2.5 text-sm">
                            <div>
                                <dt className="text-muted-foreground text-xs">Tanggal Pemeriksaan</dt>
                                <dd className="text-foreground mt-0.5 font-medium">{item.tanggal_panjang}</dd>
                            </div>
                            <div>
                                <dt className="text-muted-foreground text-xs">Catatan / Keterangan</dt>
                                <dd className="text-muted-foreground mt-0.5 leading-relaxed">{item.keterangan || 'Tidak ada catatan tambahan.'}</dd>
                            </div>
                        </dl>
                    </section>
                </div>
            </div>

            <AlertDialog open={hapusOpen} onOpenChange={setHapusOpen}>
                <AlertDialogContent>
                    <AlertDialogHeader>
                        <AlertDialogTitle>Hapus data cash opname ini?</AlertDialogTitle>
                        <AlertDialogDescription>
                            Berita acara cash opname tanggal {item.tanggal_panjang} akan dihapus dari riwayat.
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
