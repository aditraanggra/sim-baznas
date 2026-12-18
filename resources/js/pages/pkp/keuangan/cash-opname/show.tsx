import { NominalRupiah, PageHeader, PratinjauPdfModal, StatusBadge } from '@/components/app';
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
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import AppLayout from '@/layouts/app-layout';
import { formatAngka, formatRupiah } from '@/lib/format';
import { type BreadcrumbItem, type SharedData } from '@/types';
import { Head, Link, router, usePage } from '@inertiajs/react';
import { ArrowLeft, Ban, BookCheck, CheckCircle2, FileText } from 'lucide-react';
import * as React from 'react';

interface Props {
    opname: {
        id: number;
        uuid: string;
        nomor: string;
        tanggal: string;
        tanggal_label: string;
        jenis_kas: string;
        coa_kas: string;
        saldo_buku: number;
        saldo_fisik: number;
        selisih: number;
        status: string;
        catatan: string | null;
        petugas: string;
        saksi: string;
        final_oleh: string | null;
        final_at: string | null;
        dibatalkan_oleh: string | null;
        alasan_batal: string | null;
        jurnal_penyesuaian: { id: number; nomor: string; status: string } | null;
        details: {
            id: number;
            pecahan: number;
            jenis_uang: string;
            jumlah_lembar: number;
            subtotal: number;
        }[];
    };
    akses: {
        boleh_kelola: boolean;
        boleh_batal: boolean;
    };
}

const LABEL_STATUS: Record<string, string> = {
    draft: 'Draft',
    final: 'Final',
    batal: 'Dibatalkan',
};

export default function CashOpnameShow({ opname, akses }: Props) {
    const akuntansiAktif = Boolean(usePage<SharedData>().props.fitur?.akuntansi_psak109);
    const breadcrumbs: BreadcrumbItem[] = [
        { title: 'PKP', href: '/pkp' },
        { title: 'Keuangan', href: '/pkp/keuangan' },
        { title: 'Cash Opname', href: '/pkp/keuangan/cash-opname' },
        { title: opname.nomor, href: '#' },
    ];

    const [pratinjauPdf, setPratinjauPdf] = React.useState(false);
    const [dialogBatal, setDialogBatal] = React.useState(false);
    const [alasanBatal, setAlasanBatal] = React.useState('');
    const [galatBatal, setGalatBatal] = React.useState<string | null>(null);
    const [sedangProses, setSedangProses] = React.useState(false);

    const finalkan = () => {
        setSedangProses(true);
        router.post(`/pkp/keuangan/cash-opname/${opname.id}/finalkan`, {}, {
            preserveScroll: true,
            onFinish: () => setSedangProses(false),
        });
    };

    const buatJurnalSelisih = () => {
        setSedangProses(true);
        router.post(`/pkp/keuangan/cash-opname/${opname.id}/jurnal-selisih`, {}, {
            onFinish: () => setSedangProses(false),
        });
    };

    const konfirmasiBatal = () => {
        if (alasanBatal.trim().length < 5) {
            setGalatBatal('Alasan pembatalan minimal 5 karakter.');
            return;
        }
        setSedangProses(true);
        setGalatBatal(null);
        router.post(
            `/pkp/keuangan/cash-opname/${opname.id}/batalkan`,
            { alasan_batal: alasanBatal.trim() },
            {
                preserveScroll: true,
                onSuccess: () => setDialogBatal(false),
                onError: (err) => setGalatBatal(err.alasan_batal ?? Object.values(err)[0] ?? 'Gagal membatalkan opname.'),
                onFinish: () => setSedangProses(false),
            },
        );
    };

    const urlBa = `/pkp/keuangan/cash-opname/${opname.id}/berita-acara`;

    return (
        <AppLayout breadcrumbs={breadcrumbs}>
            <Head title={`Cash Opname ${opname.nomor}`} />

            <div className="mx-auto flex w-full max-w-5xl flex-1 flex-col gap-4 p-4 sm:p-6">
                <PageHeader
                    title={opname.nomor}
                    description={
                        akuntansiAktif
                            ? `${opname.tanggal_label} · ${opname.coa_kas}`
                            : `${opname.tanggal_label} · ${opname.jenis_kas === 'kas_kecil' ? 'Kas Kecil' : 'Kas Tunai Bendahara'}`
                    }
                    breadcrumbs={breadcrumbs}
                    actions={
                        <div className="flex flex-wrap gap-2">
                            <Button asChild variant="outline" className="h-9 gap-1.5">
                                <Link href="/pkp/keuangan/cash-opname">
                                    <ArrowLeft className="h-4 w-4" aria-hidden="true" />
                                    <span>Daftar</span>
                                </Link>
                            </Button>

                            <Button type="button" variant="outline" className="h-9 gap-1.5" onClick={() => setPratinjauPdf(true)}>
                                <FileText className="h-4 w-4" aria-hidden="true" />
                                <span>Berita Acara PDF</span>
                            </Button>

                            {opname.status === 'draft' && akses.boleh_kelola && (
                                <Button type="button" className="h-9 gap-1.5" disabled={sedangProses} onClick={finalkan}>
                                    <CheckCircle2 className="h-4 w-4" aria-hidden="true" />
                                    <span>Finalkan Opname</span>
                                </Button>
                            )}

                            {akuntansiAktif && opname.status === 'final' && opname.selisih !== 0 && !opname.jurnal_penyesuaian && akses.boleh_kelola && (
                                <Button type="button" className="h-9 gap-1.5" disabled={sedangProses} onClick={buatJurnalSelisih}>
                                    <BookCheck className="h-4 w-4" aria-hidden="true" />
                                    <span>Buat Jurnal Penyesuaian Selisih</span>
                                </Button>
                            )}

                            {akuntansiAktif && opname.jurnal_penyesuaian && (
                                <Button asChild variant="outline" className="h-9 gap-1.5">
                                    <Link href={`/pkp/keuangan/jurnal/${opname.jurnal_penyesuaian.id}`}>
                                        <BookCheck className="h-4 w-4" aria-hidden="true" />
                                        <span>Jurnal {opname.jurnal_penyesuaian.nomor}</span>
                                    </Link>
                                </Button>
                            )}

                            {opname.status !== 'batal' && akses.boleh_batal && (
                                <Button
                                    type="button"
                                    variant="outline"
                                    className="text-destructive border-destructive/30 hover:bg-destructive-soft h-9 gap-1.5"
                                    onClick={() => {
                                        setAlasanBatal('');
                                        setGalatBatal(null);
                                        setDialogBatal(true);
                                    }}
                                >
                                    <Ban className="h-4 w-4" aria-hidden="true" />
                                    <span>Batalkan</span>
                                </Button>
                            )}
                        </div>
                    }
                />

                <div className="grid gap-4 sm:grid-cols-3">
                    <div className="bg-card border-border rounded-2xl border p-4 shadow-xs">
                        <p className="text-muted-foreground text-xs font-medium">Saldo Buku (Snapshot BKU)</p>
                        <div className="mt-1">
                            <NominalRupiah nilai={opname.saldo_buku} varian="kpi" />
                        </div>
                    </div>
                    <div className="bg-card border-border rounded-2xl border p-4 shadow-xs">
                        <p className="text-muted-foreground text-xs font-medium">Saldo Fisik (Hasil Hitung)</p>
                        <div className="mt-1">
                            <NominalRupiah nilai={opname.saldo_fisik} varian="kpi" />
                        </div>
                    </div>
                    <div className="bg-card border-border rounded-2xl border p-4 shadow-xs">
                        <div className="flex items-center justify-between">
                            <p className="text-muted-foreground text-xs font-medium">Selisih Kas</p>
                            <StatusBadge status={opname.status} label={LABEL_STATUS[opname.status] ?? opname.status} />
                        </div>
                        <div className="mt-1">
                            <NominalRupiah
                                nilai={opname.selisih}
                                varian="kpi"
                                className={opname.selisih === 0 ? 'text-success' : opname.selisih > 0 ? 'text-primary' : 'text-destructive'}
                            />
                        </div>
                    </div>
                </div>

                <section className="bg-card border-border space-y-4 rounded-2xl border p-5 shadow-xs">
                    <div className="grid gap-3 text-sm sm:grid-cols-2">
                        <div>
                            <p className="text-muted-foreground text-xs">Petugas Pemeriksa</p>
                            <p className="text-foreground font-medium">{opname.petugas}</p>
                        </div>
                        <div>
                            <p className="text-muted-foreground text-xs">Saksi</p>
                            <p className="text-foreground font-medium">{opname.saksi}</p>
                        </div>
                        {opname.catatan && (
                            <div className="sm:col-span-2">
                                <p className="text-muted-foreground text-xs">Catatan</p>
                                <p className="text-foreground">{opname.catatan}</p>
                            </div>
                        )}
                    </div>

                    <div className="border-border overflow-x-auto rounded-xl border">
                        <table className="w-full border-collapse text-sm">
                            <thead>
                                <tr className="border-border bg-surface-subtle text-muted-foreground border-b text-left text-[11px] font-semibold tracking-[0.04em] uppercase">
                                    <th className="px-3 py-2.5">Pecahan</th>
                                    <th className="px-3 py-2.5">Jenis Uang</th>
                                    <th className="px-3 py-2.5 text-right">Jumlah Lembar / Keping</th>
                                    <th className="px-3 py-2.5 text-right">Subtotal</th>
                                </tr>
                            </thead>
                            <tbody className="divide-border divide-y">
                                {opname.details.map((d) => (
                                    <tr key={d.id}>
                                        <td className="px-3 py-2 font-medium tabular-nums">{formatRupiah(d.pecahan)}</td>
                                        <td className="text-muted-foreground px-3 py-2 text-xs capitalize">{d.jenis_uang}</td>
                                        <td className="px-3 py-2 text-right tabular-nums">{formatAngka(d.jumlah_lembar)}</td>
                                        <td className="px-3 py-2 text-right font-medium tabular-nums">{formatRupiah(d.subtotal)}</td>
                                    </tr>
                                ))}
                            </tbody>
                        </table>
                    </div>
                </section>
            </div>

            <PratinjauPdfModal
                terbuka={pratinjauPdf}
                onTutup={() => setPratinjauPdf(false)}
                judul={`Berita Acara ${opname.nomor}`}
                urlLihat={urlBa}
                urlUnduh={`${urlBa}?unduh=1`}
            />

            <AlertDialog open={dialogBatal} onOpenChange={setDialogBatal}>
                <AlertDialogContent>
                    <AlertDialogHeader>
                        <AlertDialogTitle>Batalkan Cash Opname?</AlertDialogTitle>
                        <AlertDialogDescription>Data cash opname akan ditandai Dibatalkan dan tetap tersimpan pada riwayat audit.</AlertDialogDescription>
                    </AlertDialogHeader>

                    <div className="space-y-1.5">
                        <Label htmlFor="alasan-batal-opn">Alasan Pembatalan (wajib)</Label>
                        <Input
                            id="alasan-batal-opn"
                            value={alasanBatal}
                            onChange={(e) => setAlasanBatal(e.target.value)}
                            placeholder="Minimal 5 karakter"
                        />
                        {galatBatal && <p className="text-destructive text-xs">{galatBatal}</p>}
                    </div>

                    <AlertDialogFooter>
                        <AlertDialogCancel disabled={sedangProses}>Tutup</AlertDialogCancel>
                        <AlertDialogAction
                            disabled={sedangProses}
                            onClick={(e) => {
                                e.preventDefault();
                                konfirmasiBatal();
                            }}
                        >
                            {sedangProses ? 'Memproses...' : 'Ya, Batalkan'}
                        </AlertDialogAction>
                    </AlertDialogFooter>
                </AlertDialogContent>
            </AlertDialog>
        </AppLayout>
    );
}
