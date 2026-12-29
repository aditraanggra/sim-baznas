import { badgeJenisDanaClass, formatDesimal2, formatRpBulat } from '@/components/pkp/bku/bku-helpers';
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
import { ArrowLeft, CheckCircle2, Pencil, Trash2 } from 'lucide-react';
import * as React from 'react';

interface VerifikasiDetail {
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
    item: VerifikasiDetail;
}

function formatRupiahVerifikasi(n: number): string {
    if (Math.abs(n - Math.round(n)) > 0.001) {
        return `Rp ${formatDesimal2(n)}`;
    }
    return formatRpBulat(n);
}

export default function BkuVerifikasiShow({ item }: Props) {
    const [hapusOpen, setHapusOpen] = React.useState(false);

    const breadcrumbs: BreadcrumbItem[] = [
        { title: 'PKP', href: '/pkp' },
        { title: 'Keuangan', href: '/pkp/keuangan' },
        { title: 'Verifikasi Data', href: '/pkp/keuangan/verifikasi' },
        { title: `Detail #${item.id}`, href: `/pkp/keuangan/verifikasi/${item.id}` },
    ];

    const konfirmasiHapus = () => {
        router.delete('/pkp/keuangan/verifikasi/massal', {
            data: { ids: [item.id], ke_daftar: true },
        });
    };

    return (
        <AppLayout breadcrumbs={breadcrumbs}>
            <Head title={`Detail Verifikasi #${item.id}`} />

            <div className="mx-auto flex w-full max-w-[960px] flex-1 flex-col gap-4 p-4 sm:p-6">
                {/* TOP BAR */}
                <div className="flex flex-wrap items-center justify-between gap-3">
                    <Button asChild variant="outline" className="h-10 gap-1.5 sm:h-9">
                        <Link href="/pkp/keuangan/verifikasi">
                            <ArrowLeft className="h-4 w-4" aria-hidden="true" />
                            <span>Kembali ke Daftar</span>
                        </Link>
                    </Button>

                    <div className="flex flex-wrap items-center gap-2">
                        <Button asChild className="h-10 gap-1.5 sm:h-9">
                            <Link href={`/pkp/keuangan/verifikasi?edit=${item.id}`}>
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
                    </div>
                </div>

                {/* KARTU DETAIL 5 BAGIAN */}
                <article className="bg-card border-border overflow-hidden rounded-2xl border shadow-xs">
                    {/* 1. HERO */}
                    <div className="border-border bg-surface-subtle border-b px-5 py-5 sm:px-6">
                        <p className="text-muted-foreground text-xs font-medium tracking-wider uppercase">Nominal Terverifikasi</p>
                        <h1 className="font-display text-foreground mt-1 text-3xl font-semibold tracking-tight tabular-nums sm:text-4xl">
                            {formatRupiahVerifikasi(item.kredit)}
                        </h1>
                        <p className="text-muted-foreground mt-1.5 text-sm italic">{item.terbilang}</p>

                        <div className="mt-4 flex flex-wrap items-center gap-2">
                            <span className="bg-card border-border text-foreground rounded-full border px-3 py-1 text-xs font-medium tabular-nums">
                                Tanggal: {item.tanggal_label === '—' ? '-' : item.tanggal_label}
                            </span>
                            <span
                                className={`rounded-full border px-3 py-1 text-xs font-semibold ${badgeJenisDanaClass(item.jenis_dana)}`}
                            >
                                {item.jenis_dana || '-'}
                            </span>
                            <span className="bg-success-soft text-success border-success/20 inline-flex items-center gap-1 rounded-full border px-3 py-1 text-xs font-semibold">
                                <CheckCircle2 className="h-3.5 w-3.5" aria-hidden="true" />
                                <span>Terverifikasi</span>
                            </span>
                        </div>
                    </div>

                    <div className="divide-border divide-y">
                        {/* 2. INFORMASI TRANSAKSI */}
                        <section className="px-5 py-4 sm:px-6">
                            <h2 className="text-foreground mb-3 text-sm font-semibold">Informasi Transaksi</h2>
                            <dl className="grid grid-cols-1 gap-x-6 gap-y-3 text-sm sm:grid-cols-2">
                                <div>
                                    <dt className="text-muted-foreground text-xs">Pemohon</dt>
                                    <dd className="text-foreground mt-0.5 font-medium">{item.pemohon}</dd>
                                </div>
                                <div>
                                    <dt className="text-muted-foreground text-xs">Penerima</dt>
                                    <dd className="text-foreground mt-0.5 font-medium">{item.penerima}</dd>
                                </div>
                                <div className="sm:col-span-2">
                                    <dt className="text-muted-foreground text-xs">Uraian</dt>
                                    <dd className="text-foreground mt-0.5 leading-relaxed">{item.uraian || '-'}</dd>
                                </div>
                                <div className="sm:col-span-2">
                                    <dt className="text-muted-foreground text-xs">Keterangan</dt>
                                    <dd className="text-muted-foreground mt-0.5 leading-relaxed">{item.keterangan || '-'}</dd>
                                </div>
                            </dl>
                        </section>

                        {/* 3. KLASIFIKASI */}
                        <section className="px-5 py-4 sm:px-6">
                            <h2 className="text-foreground mb-3 text-sm font-semibold">Klasifikasi</h2>
                            <dl className="grid grid-cols-1 gap-x-6 gap-y-3 text-sm sm:grid-cols-2">
                                <div>
                                    <dt className="text-muted-foreground text-xs">Akun Keuangan</dt>
                                    <dd className="text-foreground mt-0.5 font-medium">{item.akun_keuangan || '-'}</dd>
                                </div>
                                <div>
                                    <dt className="text-muted-foreground text-xs">Jenis Dana</dt>
                                    <dd className="text-foreground mt-0.5 font-medium">{item.jenis_dana || '-'}</dd>
                                </div>
                                <div>
                                    <dt className="text-muted-foreground text-xs">Program</dt>
                                    <dd className="text-foreground mt-0.5 font-medium">{item.program_label || '-'}</dd>
                                </div>
                                <div>
                                    <dt className="text-muted-foreground text-xs">Bidang</dt>
                                    <dd className="text-foreground mt-0.5 font-medium">{item.bidang || '-'}</dd>
                                </div>
                            </dl>
                        </section>

                        {/* 4. PENERIMA MANFAAT */}
                        <section className="px-5 py-4 sm:px-6">
                            <h2 className="text-foreground mb-3 text-sm font-semibold">Penerima Manfaat</h2>
                            <dl className="grid grid-cols-1 gap-4 text-sm sm:grid-cols-3">
                                <div className="bg-surface-subtle rounded-xl p-3">
                                    <dt className="text-muted-foreground text-xs">PM (Orang)</dt>
                                    <dd className="text-foreground mt-1 text-lg font-semibold tabular-nums">{formatAngka(item.pm_orang)}</dd>
                                </div>
                                <div className="bg-surface-subtle rounded-xl p-3">
                                    <dt className="text-muted-foreground text-xs">PM (Lembaga)</dt>
                                    <dd className="text-foreground mt-1 text-lg font-semibold tabular-nums">{item.pm_lembaga || '0'}</dd>
                                </div>
                                <div className="bg-surface-subtle rounded-xl p-3">
                                    <dt className="text-muted-foreground text-xs">Histori Nominal</dt>
                                    <dd className="text-foreground mt-1 text-lg font-semibold tabular-nums">
                                        {formatRupiahVerifikasi(item.histori_nominal)}
                                    </dd>
                                </div>
                            </dl>
                        </section>

                        {/* 5. SUMBER DATA */}
                        <section className="px-5 py-4 sm:px-6">
                            <h2 className="text-foreground mb-3 text-sm font-semibold">Sumber Data</h2>
                            <dl className="grid grid-cols-1 gap-x-6 gap-y-3 text-sm sm:grid-cols-3">
                                <div>
                                    <dt className="text-muted-foreground text-xs">Berkas Asal</dt>
                                    <dd className="text-foreground mt-0.5 break-all font-medium">{item.file_asal || '-'}</dd>
                                </div>
                                <div>
                                    <dt className="text-muted-foreground text-xs">Diunggah Oleh</dt>
                                    <dd className="text-foreground mt-0.5 font-medium">{item.diunggah_oleh || '-'}</dd>
                                </div>
                                <div>
                                    <dt className="text-muted-foreground text-xs">Waktu Unggah</dt>
                                    <dd className="text-foreground mt-0.5 font-medium tabular-nums">
                                        {item.waktu_unggah === '—' ? '-' : item.waktu_unggah}
                                    </dd>
                                </div>
                            </dl>
                        </section>
                    </div>
                </article>
            </div>

            <AlertDialog open={hapusOpen} onOpenChange={setHapusOpen}>
                <AlertDialogContent>
                    <AlertDialogHeader>
                        <AlertDialogTitle>Hapus data terverifikasi ini?</AlertDialogTitle>
                        <AlertDialogDescription>
                            Data verifikasi atas nama {item.pemohon} senilai {formatRupiahVerifikasi(item.kredit)} akan dihapus dari arsip.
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
