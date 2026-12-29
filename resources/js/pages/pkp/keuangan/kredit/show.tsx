import { badgeJenisDanaClass, formatRpBulat, splitBank } from '@/components/pkp/bku/bku-helpers';
import { BkuKwitansiModal, type KwitansiData } from '@/components/pkp/bku/bku-kwitansi-modal';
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
import { ArrowLeft, Pencil, Receipt, Trash2 } from 'lucide-react';
import * as React from 'react';

interface RincianDinasItem {
    nama: string;
    jenis: string;
    nominal: number;
}

interface KreditDetail {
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
    nama_bank: string;
    asnaf: string;
    rincian_dinas: { items?: RincianDinasItem[] } | null;
    bidang: string;
    bidang_label: string;
    pm_orang: number;
    pm_lembaga: string;
    histori_nominal: number;
    verifikasi: string;
    keterangan: string;
    is_pindah_buku: boolean;
    kwitansi: KwitansiData;
}

interface Props {
    item: KreditDetail;
    akses: {
        boleh_kelola: boolean;
    };
}

export default function BkuKreditShow({ item, akses }: Props) {
    const [kwitansiOpen, setKwitansiOpen] = React.useState(false);
    const [hapusOpen, setHapusOpen] = React.useState(false);

    const breadcrumbs: BreadcrumbItem[] = [
        { title: 'PKP', href: '/pkp' },
        { title: 'Keuangan', href: '/pkp/keuangan' },
        { title: 'Kredit (Keluar)', href: '/pkp/keuangan/kredit' },
        { title: `Detail #${item.id}`, href: `/pkp/keuangan/kredit/${item.id}` },
    ];

    const bank = item.nama_bank ? splitBank(item.nama_bank) : null;
    const dinasItems = item.rincian_dinas?.items ?? [];
    const totalDinas = dinasItems.reduce((acc, d) => acc + (Number(d.nominal) || 0), 0);

    const terverifikasi = item.verifikasi.toLowerCase().includes('terverifikasi') && !item.verifikasi.toLowerCase().includes('belum');

    const konfirmasiHapus = () => {
        router.delete('/pkp/keuangan/kredit/massal', {
            data: { ids: [item.id], ke_daftar: true },
        });
    };

    return (
        <AppLayout breadcrumbs={breadcrumbs}>
            <Head title={`Detail Kredit #${item.id}`} />

            <div className="mx-auto flex w-full max-w-[960px] flex-1 flex-col gap-4 p-4 sm:p-6">
                {/* BAR ATAS */}
                <div className="flex flex-wrap items-center justify-between gap-3">
                    <Button asChild variant="outline" className="h-10 gap-1.5 sm:h-9">
                        <Link href="/pkp/keuangan/kredit">
                            <ArrowLeft className="h-4 w-4" aria-hidden="true" />
                            <span>Kembali ke Daftar</span>
                        </Link>
                    </Button>

                    <div className="flex flex-wrap items-center gap-2">
                        <Button type="button" variant="outline" className="h-10 gap-1.5 sm:h-9" onClick={() => setKwitansiOpen(true)}>
                            <Receipt className="h-4 w-4" aria-hidden="true" />
                            <span>Kwitansi</span>
                        </Button>
                        {akses.boleh_kelola && (
                            <>
                                <Button asChild className="h-10 gap-1.5 sm:h-9">
                                    <Link href={`/pkp/keuangan/kredit?edit=${item.id}`}>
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

                {/* KARTU DETAIL UTAMA */}
                <article className="bg-card border-border overflow-hidden rounded-2xl border shadow-xs">
                    {/* HERO NOMINAL */}
                    <div className="border-border bg-surface-subtle border-b px-5 py-5 sm:px-6">
                        <p className="text-muted-foreground text-xs font-medium tracking-wider uppercase">Nominal Pengeluaran (Kredit)</p>
                        <h1 className="font-display text-danger mt-1 text-3xl font-semibold tracking-tight tabular-nums sm:text-4xl">
                            {formatRpBulat(item.kredit)}
                        </h1>
                        <p className="text-muted-foreground mt-1.5 text-sm italic">{item.terbilang}</p>

                        <div className="mt-4 flex flex-wrap items-center gap-2">
                            <span className="bg-card border-border text-foreground rounded-full border px-3 py-1 text-xs font-medium tabular-nums">
                                Tanggal: {item.tanggal_label === '—' ? '-' : item.tanggal_label}
                            </span>
                            <span
                                className={`rounded-full border px-3 py-1 text-xs font-semibold ${badgeJenisDanaClass(
                                    item.is_pindah_buku ? 'Pindah Buku' : item.jenis_dana,
                                )}`}
                            >
                                {item.is_pindah_buku ? 'Pindah Buku' : item.jenis_dana || '-'}
                            </span>
                            <span
                                className={`rounded-full border px-3 py-1 text-xs font-semibold ${
                                    terverifikasi
                                        ? 'bg-success-soft text-success border-success/20'
                                        : 'bg-warning-soft text-warning border-warning/20'
                                }`}
                            >
                                {item.verifikasi}
                            </span>
                        </div>
                    </div>

                    <div className="divide-border divide-y">
                        {/* INFORMASI TRANSAKSI */}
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
                                    <dd className="text-foreground mt-0.5 leading-relaxed">{item.uraian}</dd>
                                </div>
                                <div className="sm:col-span-2">
                                    <dt className="text-muted-foreground text-xs">Keterangan</dt>
                                    <dd className="text-muted-foreground mt-0.5 leading-relaxed">{item.keterangan || '-'}</dd>
                                </div>
                            </dl>
                        </section>

                        {/* KLASIFIKASI */}
                        <section className="px-5 py-4 sm:px-6">
                            <h2 className="text-foreground mb-3 text-sm font-semibold">
                                {item.is_pindah_buku ? 'Klasifikasi Pindah Buku' : 'Klasifikasi Akun & Program'}
                            </h2>
                            {item.is_pindah_buku ? (
                                <dl className="grid grid-cols-1 gap-x-6 gap-y-3 text-sm sm:grid-cols-2">
                                    <div>
                                        <dt className="text-muted-foreground text-xs">Program</dt>
                                        <dd className="text-foreground mt-0.5 font-medium">Pindah Buku</dd>
                                    </div>
                                    <div>
                                        <dt className="text-muted-foreground text-xs">Rekening Bank Tujuan</dt>
                                        <dd className="text-foreground mt-0.5 font-medium">
                                            {bank ? (
                                                <>
                                                    {bank.nama}
                                                    {bank.norek ? (
                                                        <span className="text-muted-foreground block text-xs tabular-nums">Rek. {bank.norek}</span>
                                                    ) : null}
                                                </>
                                            ) : (
                                                '-'
                                            )}
                                        </dd>
                                    </div>
                                </dl>
                            ) : (
                                <dl className="grid grid-cols-1 gap-x-6 gap-y-3 text-sm sm:grid-cols-2">
                                    <div>
                                        <dt className="text-muted-foreground text-xs">Akun Keuangan</dt>
                                        <dd className="text-foreground mt-0.5 font-medium">{item.akun_keuangan || '-'}</dd>
                                    </div>
                                    <div>
                                        <dt className="text-muted-foreground text-xs">Program</dt>
                                        <dd className="text-foreground mt-0.5 font-medium">{item.program_label || '-'}</dd>
                                    </div>
                                    <div>
                                        <dt className="text-muted-foreground text-xs">Bidang</dt>
                                        <dd className="text-foreground mt-0.5 font-medium">{item.bidang_label || '-'}</dd>
                                    </div>
                                    <div>
                                        <dt className="text-muted-foreground text-xs">Jenis Dana</dt>
                                        <dd className="text-foreground mt-0.5 font-medium">{item.jenis_dana || '-'}</dd>
                                    </div>
                                    {item.asnaf && (
                                        <div>
                                            <dt className="text-muted-foreground text-xs">Asnaf</dt>
                                            <dd className="text-foreground mt-0.5 font-medium">{item.asnaf}</dd>
                                        </div>
                                    )}
                                </dl>
                            )}
                        </section>

                        {/* PENERIMA MANFAAT (SEMBUNYI UNTUK PINDAH BUKU) */}
                        {!item.is_pindah_buku && (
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
                                            {formatRpBulat(item.histori_nominal)}
                                        </dd>
                                    </div>
                                </dl>
                            </section>
                        )}

                        {/* RINCIAN PERJALANAN DINAS */}
                        {dinasItems.length > 0 && (
                            <section className="px-5 py-4 sm:px-6">
                                <h2 className="text-foreground mb-3 text-sm font-semibold">Rincian Perjalanan Dinas</h2>
                                <div className="border-border overflow-x-auto rounded-xl border">
                                    <table className="w-full min-w-[460px] border-collapse text-sm">
                                        <thead className="bg-surface-subtle">
                                            <tr className="border-border text-muted-foreground border-b text-left text-[11px] font-semibold tracking-wider uppercase">
                                                <th className="w-12 px-3 py-2.5">No</th>
                                                <th className="px-3 py-2.5">Nama</th>
                                                <th className="w-36 px-3 py-2.5">Jenis Biaya</th>
                                                <th className="w-40 px-3.5 py-2.5 text-right">Nominal (Rp)</th>
                                            </tr>
                                        </thead>
                                        <tbody className="divide-border divide-y">
                                            {dinasItems.map((d, idx) => (
                                                <tr key={`${d.nama}-${idx}`}>
                                                    <td className="text-muted-foreground px-3 py-2.5 text-xs tabular-nums">{idx + 1}</td>
                                                    <td className="text-foreground px-3 py-2.5 font-medium">{d.nama}</td>
                                                    <td className="text-muted-foreground px-3 py-2.5 text-xs">{d.jenis}</td>
                                                    <td className="text-foreground px-3.5 py-2.5 text-right text-xs font-semibold tabular-nums">
                                                        {formatRpBulat(d.nominal)}
                                                    </td>
                                                </tr>
                                            ))}
                                        </tbody>
                                        <tfoot className="bg-surface-subtle border-border border-t font-semibold">
                                            <tr>
                                                <td colSpan={3} className="px-3 py-2.5 text-right text-xs">
                                                    Total Perjalanan Dinas
                                                </td>
                                                <td className="text-foreground px-3.5 py-2.5 text-right text-xs tabular-nums">
                                                    {formatRpBulat(totalDinas)}
                                                </td>
                                            </tr>
                                        </tfoot>
                                    </table>
                                </div>
                            </section>
                        )}
                    </div>
                </article>
            </div>

            {/* MODAL KWITANSI */}
            <BkuKwitansiModal data={kwitansiOpen ? item.kwitansi : null} onClose={() => setKwitansiOpen(false)} />

            {/* KONFIRMASI HAPUS */}
            <AlertDialog open={hapusOpen} onOpenChange={setHapusOpen}>
                <AlertDialogContent>
                    <AlertDialogHeader>
                        <AlertDialogTitle>Hapus transaksi kredit ini?</AlertDialogTitle>
                        <AlertDialogDescription>
                            Transaksi kredit milik {item.pemohon} senilai {formatRpBulat(item.kredit)} akan dihapus dari daftar transaksi.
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
