import { badgeJenisDanaClass, formatRpBulat, splitBank } from '@/components/pkp/bku/bku-helpers';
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
import { type BreadcrumbItem } from '@/types';
import { Head, Link, router } from '@inertiajs/react';
import { ArrowLeft, Pencil, Printer, Trash2 } from 'lucide-react';
import * as React from 'react';

interface PencairanDetail {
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
    items: { id: number; keterangan: string; nominal: number; sumber_dana: string }[];
    banks: { id: number; nama_bank: string; nominal: number }[];
    sumber_dana_unik: string[];
}

interface Props {
    item: PencairanDetail;
    akses: {
        boleh_kelola: boolean;
    };
}

export default function BkuPencairanShow({ item, akses }: Props) {
    const [hapusOpen, setHapusOpen] = React.useState(false);

    const breadcrumbs: BreadcrumbItem[] = [
        { title: 'PKP', href: '/pkp' },
        { title: 'Keuangan', href: '/pkp/keuangan' },
        { title: 'Pencairan Dana', href: '/pkp/keuangan/pencairan' },
        { title: `Nota #${item.id}`, href: `/pkp/keuangan/pencairan/${item.id}` },
    ];

    const konfirmasiHapus = () => {
        router.delete('/pkp/keuangan/pencairan/massal', {
            data: { ids: [item.id], ke_daftar: true },
        });
    };

    return (
        <AppLayout breadcrumbs={breadcrumbs}>
            <Head title={`Detail Pencairan #${item.id}`} />

            <div className="mx-auto flex w-full max-w-[1000px] flex-1 flex-col gap-4 p-4 sm:p-6">
                {/* TOP BAR */}
                <div className="flex flex-wrap items-center justify-between gap-3">
                    <Button asChild variant="outline" className="h-10 gap-1.5 sm:h-9">
                        <Link href="/pkp/keuangan/pencairan">
                            <ArrowLeft className="h-4 w-4" aria-hidden="true" />
                            <span>Kembali ke Daftar</span>
                        </Link>
                    </Button>

                    <div className="flex flex-wrap items-center gap-2">
                        <Button asChild variant="outline" className="h-10 gap-1.5 sm:h-9">
                            <a href={`/pkp/keuangan/pencairan/${item.id}/cetak`} target="_blank" rel="noreferrer">
                                <Printer className="h-4 w-4" aria-hidden="true" />
                                <span>Cetak Nota</span>
                            </a>
                        </Button>
                        {akses.boleh_kelola && (
                            <>
                                <Button asChild className="h-10 gap-1.5 sm:h-9">
                                    <Link href={`/pkp/keuangan/pencairan?edit=${item.id}`}>
                                        <Pencil className="h-4 w-4" aria-hidden="true" />
                                        <span>Ubah</span>
                                    </Link>
                                </Button>
                                <Button
                                    type="button"
                                    variant="destructive"
                                    className="h-10 gap-1.5 sm:h-9"
                                    onClick={() => setHapusOpen(true)}
                                >
                                    <Trash2 className="h-4 w-4" aria-hidden="true" />
                                    <span>Hapus</span>
                                </Button>
                            </>
                        )}
                    </div>
                </div>

                {/* HERO */}
                <section className="bg-card border-border rounded-2xl border p-5 shadow-xs sm:p-6">
                    <p className="text-muted-foreground text-xs font-medium tracking-wider uppercase">Total Pencairan Dana</p>
                    <h1 className="font-display text-primary mt-1 text-3xl font-semibold tracking-tight tabular-nums sm:text-4xl">
                        {formatRpBulat(item.nominal)}
                    </h1>
                    <div className="mt-3 flex flex-wrap items-center gap-2">
                        <span className="bg-surface-subtle border-border text-foreground rounded-full border px-3 py-1 text-xs font-medium">
                            {item.items.length} rincian penggunaan
                        </span>
                        <span className="bg-surface-subtle border-border text-foreground rounded-full border px-3 py-1 text-xs font-medium">
                            {item.banks.length} rekening bank
                        </span>
                        {item.sumber_dana_unik.map((sd) => (
                            <span
                                key={sd}
                                className={`rounded-full border px-3 py-1 text-xs font-semibold ${badgeJenisDanaClass(sd)}`}
                            >
                                {sd}
                            </span>
                        ))}
                    </div>
                </section>

                {/* INFORMASI NOTA */}
                <section className="bg-card border-border rounded-2xl border p-5 shadow-xs">
                    <h2 className="text-foreground mb-3.5 text-sm font-semibold">Informasi Nota Dinas</h2>
                    <dl className="grid grid-cols-1 gap-x-6 gap-y-3 text-sm sm:grid-cols-2">
                        <div>
                            <dt className="text-muted-foreground text-xs">Tanggal Penarikan</dt>
                            <dd className="text-foreground mt-0.5 font-medium tabular-nums">
                                {item.tanggal_label === '—' ? '-' : item.tanggal_label}
                            </dd>
                        </div>
                        <div>
                            <dt className="text-muted-foreground text-xs">Sifat / Jenis Nota</dt>
                            <dd className="text-foreground mt-0.5 font-medium">{item.nota || '-'}</dd>
                        </div>
                        <div>
                            <dt className="text-muted-foreground text-xs">Untuk</dt>
                            <dd className="text-foreground mt-0.5">{item.untuk || '-'}</dd>
                        </div>
                        <div>
                            <dt className="text-muted-foreground text-xs">Dari</dt>
                            <dd className="text-foreground mt-0.5">{item.dari || '-'}</dd>
                        </div>
                        <div className="sm:col-span-2">
                            <dt className="text-muted-foreground text-xs">Perihal</dt>
                            <dd className="text-foreground mt-0.5 font-medium">{item.perihal || '-'}</dd>
                        </div>
                        <div>
                            <dt className="text-muted-foreground text-xs">Lampiran</dt>
                            <dd className="text-muted-foreground mt-0.5 whitespace-pre-line">{item.lampiran || '-'}</dd>
                        </div>
                        <div>
                            <dt className="text-muted-foreground text-xs">Catatan</dt>
                            <dd className="text-muted-foreground mt-0.5 whitespace-pre-line">{item.catatan || '-'}</dd>
                        </div>
                    </dl>
                </section>

                {/* BANK PENARIKAN */}
                <section className="bg-card border-border overflow-hidden rounded-2xl border shadow-xs">
                    <div className="border-border border-b px-5 py-3.5">
                        <h2 className="text-foreground text-sm font-semibold">Bank Penarikan Cek</h2>
                    </div>
                    <div className="overflow-x-auto">
                        <table className="w-full min-w-[460px] border-collapse text-sm">
                            <thead className="bg-surface-subtle">
                                <tr className="border-border text-muted-foreground border-b text-left text-[11px] font-semibold tracking-wider uppercase">
                                    <th className="w-12 px-4 py-2.5">No</th>
                                    <th className="px-3 py-2.5">Bank</th>
                                    <th className="px-3 py-2.5">No. Rekening</th>
                                    <th className="w-40 px-4 py-2.5 text-right">Nominal (Rp)</th>
                                </tr>
                            </thead>
                            <tbody className="divide-border divide-y">
                                {item.banks.map((b, idx) => {
                                    const sb = splitBank(b.nama_bank);
                                    return (
                                        <tr key={`${b.nama_bank}-${idx}`}>
                                            <td className="text-muted-foreground px-4 py-2.5 text-xs tabular-nums">{idx + 1}</td>
                                            <td className="text-foreground px-3 py-2.5 font-medium">{sb.nama}</td>
                                            <td className="text-muted-foreground px-3 py-2.5 text-xs tabular-nums">{sb.norek || '-'}</td>
                                            <td className="text-foreground px-4 py-2.5 text-right text-xs font-semibold tabular-nums">
                                                {formatRpBulat(b.nominal)}
                                            </td>
                                        </tr>
                                    );
                                })}
                            </tbody>
                            <tfoot className="bg-surface-subtle border-border border-t font-semibold">
                                <tr>
                                    <td colSpan={3} className="px-4 py-2.5 text-right text-xs">
                                        Total Penarikan Bank
                                    </td>
                                    <td className="text-foreground px-4 py-2.5 text-right text-xs tabular-nums">
                                        {formatRpBulat(item.nominal)}
                                    </td>
                                </tr>
                            </tfoot>
                        </table>
                    </div>
                </section>

                {/* RINCIAN PENGGUNAAN */}
                <section className="bg-card border-border overflow-hidden rounded-2xl border shadow-xs">
                    <div className="border-border border-b px-5 py-3.5">
                        <h2 className="text-foreground text-sm font-semibold">Rincian Penggunaan Dana</h2>
                    </div>
                    <div className="overflow-x-auto">
                        <table className="w-full min-w-[520px] border-collapse text-sm">
                            <thead className="bg-surface-subtle">
                                <tr className="border-border text-muted-foreground border-b text-left text-[11px] font-semibold tracking-wider uppercase">
                                    <th className="w-12 px-4 py-2.5">No</th>
                                    <th className="px-3 py-2.5">Keterangan</th>
                                    <th className="w-36 px-3 py-2.5">Sumber Dana</th>
                                    <th className="w-40 px-4 py-2.5 text-right">Nominal (Rp)</th>
                                </tr>
                            </thead>
                            <tbody className="divide-border divide-y">
                                {item.items.map((it, idx) => (
                                    <tr key={it.id || idx}>
                                        <td className="text-muted-foreground px-4 py-2.5 text-xs tabular-nums">{idx + 1}</td>
                                        <td className="text-foreground px-3 py-2.5">{it.keterangan}</td>
                                        <td className="px-3 py-2.5">
                                            <span
                                                className={`inline-block rounded-full border px-2 py-0.5 text-[11px] font-semibold ${badgeJenisDanaClass(it.sumber_dana)}`}
                                            >
                                                {it.sumber_dana || '-'}
                                            </span>
                                        </td>
                                        <td className="text-foreground px-4 py-2.5 text-right text-xs font-semibold tabular-nums">
                                            {formatRpBulat(it.nominal)}
                                        </td>
                                    </tr>
                                ))}
                            </tbody>
                            <tfoot className="bg-surface-subtle border-border border-t font-semibold">
                                <tr>
                                    <td colSpan={3} className="px-4 py-2.5 text-right text-xs">
                                        Total Rincian
                                    </td>
                                    <td className="text-foreground px-4 py-2.5 text-right text-xs tabular-nums">
                                        {formatRpBulat(item.nominal)}
                                    </td>
                                </tr>
                            </tfoot>
                        </table>
                    </div>
                </section>

                {/* PENANDATANGAN */}
                <section className="bg-card border-border rounded-2xl border p-5 shadow-xs">
                    <h2 className="text-foreground mb-3.5 text-sm font-semibold">Penandatangan Nota</h2>
                    <div className="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-4">
                        {[
                            { peran: 'Diajukan Oleh', nama: item.diajukan_oleh },
                            { peran: 'Diperiksa', nama: item.diperiksa },
                            { peran: 'Diketahui', nama: item.diketahui },
                            { peran: 'Disetujui', nama: item.disetujui },
                        ].map((t) => (
                            <div key={t.peran} className="bg-surface-subtle border-border rounded-xl border p-3.5 text-center">
                                <p className="text-muted-foreground text-xs">{t.peran}</p>
                                <p className="text-foreground mt-2 text-sm font-semibold">{t.nama || '-'}</p>
                            </div>
                        ))}
                    </div>
                </section>
            </div>

            <AlertDialog open={hapusOpen} onOpenChange={setHapusOpen}>
                <AlertDialogContent>
                    <AlertDialogHeader>
                        <AlertDialogTitle>Hapus nota pencairan dana ini?</AlertDialogTitle>
                        <AlertDialogDescription>
                            Nota pencairan beserta seluruh transaksi Debit yang tersinkronisasi otomatis akan dihapus.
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
