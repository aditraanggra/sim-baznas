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
import { Dialog, DialogContent, DialogDescription, DialogFooter, DialogHeader, DialogTitle } from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import AppLayout from '@/layouts/app-layout';
import { type BreadcrumbItem } from '@/types';
import { Head, Link, router } from '@inertiajs/react';
import { ArrowLeft, Ban, CheckCircle2, ExternalLink, FileText, Pencil, Undo2 } from 'lucide-react';
import * as React from 'react';

interface Props {
    jurnal: {
        id: number;
        uuid: string;
        nomor: string;
        tanggal: string;
        tanggal_label: string;
        periode_label: string;
        periode_status: string;
        sumber: string;
        ref_tabel: string | null;
        ref_id: number | null;
        ref_url: string | null;
        jurnal_asal: { id: number; nomor: string } | null;
        jurnal_balik: { id: number; nomor: string; status: string } | null;
        keterangan: string;
        total_debit: number;
        total_kredit: number;
        status: string;
        dibuat_oleh: string;
        diposting_oleh: string | null;
        diposting_at: string | null;
        dibatalkan_oleh: string | null;
        dibatalkan_at: string | null;
        alasan_batal: string | null;
        details: {
            id: number;
            coa_id: number;
            coa_kode: string;
            coa_nama: string;
            kelompok: string;
            uraian: string;
            debit: number;
            kredit: number;
        }[];
    };
    akses: {
        boleh_kelola: boolean;
        boleh_posting: boolean;
        boleh_jurnal_balik: boolean;
    };
}

const LABEL_STATUS: Record<string, string> = {
    draft: 'Draft',
    posted: 'Posted',
    batal: 'Dibatalkan',
};

export default function JurnalShow({ jurnal, akses }: Props) {
    const breadcrumbs: BreadcrumbItem[] = [
        { title: 'PKP', href: '/pkp' },
        { title: 'Keuangan', href: '/pkp/keuangan' },
        { title: 'Jurnal Umum', href: '/pkp/keuangan/jurnal' },
        { title: jurnal.nomor, href: '#' },
    ];

    const [pratinjauPdf, setPratinjauPdf] = React.useState(false);
    const [dialogBatal, setDialogBatal] = React.useState(false);
    const [alasanBatal, setAlasanBatal] = React.useState('');
    const [galatBatal, setGalatBatal] = React.useState<string | null>(null);

    const [dialogBalik, setDialogBalik] = React.useState(false);
    const [tanggalBalik, setTanggalBalik] = React.useState(new Date().toISOString().slice(0, 10));
    const [alasanBalik, setAlasanBalik] = React.useState('');
    const [galatBalik, setGalatBalik] = React.useState<string | null>(null);
    const [sedangProses, setSedangProses] = React.useState(false);

    const postingJurnal = () => {
        setSedangProses(true);
        router.post(`/pkp/keuangan/jurnal/${jurnal.id}/posting`, {}, {
            preserveScroll: true,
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
            `/pkp/keuangan/jurnal/${jurnal.id}/batalkan`,
            { alasan_batal: alasanBatal.trim() },
            {
                preserveScroll: true,
                onSuccess: () => setDialogBatal(false),
                onError: (err) => setGalatBatal(err.alasan_batal ?? Object.values(err)[0] ?? 'Gagal membatalkan jurnal.'),
                onFinish: () => setSedangProses(false),
            },
        );
    };

    const konfirmasiBalik = (e: React.FormEvent) => {
        e.preventDefault();
        if (alasanBalik.trim().length < 5) {
            setGalatBalik('Alasan jurnal balik minimal 5 karakter.');
            return;
        }
        setSedangProses(true);
        setGalatBalik(null);
        router.post(
            `/pkp/keuangan/jurnal/${jurnal.id}/jurnal-balik`,
            { tanggal: tanggalBalik, alasan: alasanBalik.trim() },
            {
                onSuccess: () => setDialogBalik(false),
                onError: (err) => setGalatBalik(err.alasan ?? err.tanggal ?? Object.values(err)[0] ?? 'Gagal menerbitkan jurnal balik.'),
                onFinish: () => setSedangProses(false),
            },
        );
    };

    const urlPdf = `/pkp/keuangan/jurnal/${jurnal.id}/pdf`;

    return (
        <AppLayout breadcrumbs={breadcrumbs}>
            <Head title={`Jurnal ${jurnal.nomor}`} />

            <div className="mx-auto flex w-full max-w-5xl flex-1 flex-col gap-4 p-4 sm:p-6">
                <PageHeader
                    title={jurnal.nomor}
                    description={`${jurnal.tanggal_label} · Periode ${jurnal.periode_label} · Pembuat: ${jurnal.dibuat_oleh}`}
                    breadcrumbs={breadcrumbs}
                    actions={
                        <div className="flex flex-wrap gap-2">
                            <Button asChild variant="outline" className="h-9 gap-1.5">
                                <Link href="/pkp/keuangan/jurnal">
                                    <ArrowLeft className="h-4 w-4" aria-hidden="true" />
                                    <span>Daftar</span>
                                </Link>
                            </Button>

                            <Button type="button" variant="outline" className="h-9 gap-1.5" onClick={() => setPratinjauPdf(true)}>
                                <FileText className="h-4 w-4" aria-hidden="true" />
                                <span>Bukti Memorial</span>
                            </Button>

                            {jurnal.status === 'draft' && jurnal.sumber !== 'otomatis' && akses.boleh_kelola && (
                                <Button asChild variant="outline" className="h-9 gap-1.5">
                                    <Link href={`/pkp/keuangan/jurnal/${jurnal.id}/ubah`}>
                                        <Pencil className="h-4 w-4" aria-hidden="true" />
                                        <span>Ubah Draft</span>
                                    </Link>
                                </Button>
                            )}

                            {jurnal.status === 'draft' && akses.boleh_posting && jurnal.periode_status !== 'tutup' && (
                                <Button type="button" className="h-9 gap-1.5" disabled={sedangProses} onClick={postingJurnal}>
                                    <CheckCircle2 className="h-4 w-4" aria-hidden="true" />
                                    <span>Posting Jurnal</span>
                                </Button>
                            )}

                            {jurnal.status === 'posted' && !jurnal.jurnal_balik && akses.boleh_jurnal_balik && (
                                <Button type="button" variant="outline" className="h-9 gap-1.5" onClick={() => setDialogBalik(true)}>
                                    <Undo2 className="h-4 w-4" aria-hidden="true" />
                                    <span>Buat Jurnal Balik</span>
                                </Button>
                            )}

                            {jurnal.status === 'draft' && akses.boleh_kelola && jurnal.periode_status !== 'tutup' && (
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
                                    <span>Batalkan Draft</span>
                                </Button>
                            )}
                        </div>
                    }
                />

                <section className="bg-card border-border space-y-4 rounded-2xl border p-5 shadow-xs">
                    <div className="border-border flex flex-wrap items-center justify-between gap-3 border-b pb-4">
                        <div className="space-y-1">
                            <p className="text-muted-foreground text-xs font-medium">Keterangan Jurnal</p>
                            <p className="text-foreground text-sm font-medium">{jurnal.keterangan}</p>
                            <div className="flex flex-wrap gap-3 text-xs">
                                {jurnal.ref_url && (
                                    <Link href={jurnal.ref_url} className="text-primary inline-flex items-center gap-1 hover:underline">
                                        <span>Lihat Transaksi Sumber ({jurnal.ref_tabel} #{jurnal.ref_id})</span>
                                        <ExternalLink className="h-3 w-3" aria-hidden="true" />
                                    </Link>
                                )}
                                {jurnal.jurnal_asal && (
                                    <Link
                                        href={`/pkp/keuangan/jurnal/${jurnal.jurnal_asal.id}`}
                                        className="text-primary hover:underline"
                                    >
                                        Membalik Jurnal {jurnal.jurnal_asal.nomor}
                                    </Link>
                                )}
                                {jurnal.jurnal_balik && (
                                    <Link
                                        href={`/pkp/keuangan/jurnal/${jurnal.jurnal_balik.id}`}
                                        className="text-primary hover:underline"
                                    >
                                        Jurnal Balik: {jurnal.jurnal_balik.nomor} ({jurnal.jurnal_balik.status})
                                    </Link>
                                )}
                            </div>
                        </div>

                        <StatusBadge
                            status={jurnal.status === 'posted' ? 'final' : jurnal.status}
                            label={LABEL_STATUS[jurnal.status] ?? jurnal.status}
                        />
                    </div>

                    <div className="border-border overflow-x-auto rounded-xl border">
                        <table className="w-full border-collapse text-sm">
                            <thead>
                                <tr className="border-border bg-surface-subtle text-muted-foreground border-b text-left text-[11px] font-semibold tracking-[0.04em] uppercase">
                                    <th className="px-3 py-2.5">Akun COA</th>
                                    <th className="px-3 py-2.5">Kelompok Dana</th>
                                    <th className="px-3 py-2.5">Uraian</th>
                                    <th className="px-3 py-2.5 text-right">Debit</th>
                                    <th className="px-3 py-2.5 text-right">Kredit</th>
                                </tr>
                            </thead>
                            <tbody className="divide-border divide-y">
                                {jurnal.details.map((d) => (
                                    <tr key={d.id}>
                                        <td className="px-3 py-2.5">
                                            <Link
                                                href={`/pkp/keuangan/buku-besar?coa_id=${d.coa_id}`}
                                                className="text-primary font-mono text-xs font-medium hover:underline"
                                            >
                                                {d.coa_kode}
                                            </Link>
                                            <span className="text-foreground ml-2">{d.coa_nama}</span>
                                        </td>
                                        <td className="text-muted-foreground px-3 py-2.5 text-xs">{d.kelompok}</td>
                                        <td className="text-muted-foreground px-3 py-2.5 text-xs">{d.uraian}</td>
                                        <td className="px-3 py-2.5 text-right">
                                            {d.debit > 0 ? <NominalRupiah nilai={d.debit} varian="inline" /> : '-'}
                                        </td>
                                        <td className="px-3 py-2.5 text-right">
                                            {d.kredit > 0 ? <NominalRupiah nilai={d.kredit} varian="inline" /> : '-'}
                                        </td>
                                    </tr>
                                ))}
                                <tr className="bg-surface-subtle font-semibold">
                                    <td colSpan={3} className="px-3 py-2.5 text-right text-xs uppercase">
                                        Total Seimbang
                                    </td>
                                    <td className="px-3 py-2.5 text-right">
                                        <NominalRupiah nilai={jurnal.total_debit} varian="inline" />
                                    </td>
                                    <td className="px-3 py-2.5 text-right">
                                        <NominalRupiah nilai={jurnal.total_kredit} varian="inline" />
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>

                    {(jurnal.diposting_oleh || jurnal.dibatalkan_oleh) && (
                        <div className="border-border bg-surface-subtle rounded-xl border p-3.5 text-xs">
                            {jurnal.diposting_oleh && (
                                <p className="text-success font-medium">
                                    Di-posting oleh {jurnal.diposting_oleh} pada {jurnal.diposting_at} WIB
                                </p>
                            )}
                            {jurnal.dibatalkan_oleh && (
                                <p className="text-destructive font-medium">
                                    Dibatalkan oleh {jurnal.dibatalkan_oleh} ({jurnal.dibatalkan_at} WIB): {jurnal.alasan_batal}
                                </p>
                            )}
                        </div>
                    )}
                </section>
            </div>

            <PratinjauPdfModal
                terbuka={pratinjauPdf}
                onTutup={() => setPratinjauPdf(false)}
                judul={`Bukti Memorial ${jurnal.nomor}`}
                urlLihat={urlPdf}
                urlUnduh={`${urlPdf}?unduh=1`}
            />

            <AlertDialog open={dialogBatal} onOpenChange={setDialogBatal}>
                <AlertDialogContent>
                    <AlertDialogHeader>
                        <AlertDialogTitle>Batalkan Draft Jurnal {jurnal.nomor}?</AlertDialogTitle>
                        <AlertDialogDescription>Jurnal draft akan ditandai Batal dan tetap tersimpan pada jejak audit.</AlertDialogDescription>
                    </AlertDialogHeader>
                    <div className="space-y-1.5">
                        <Label htmlFor="alasan-batal-jrn">Alasan Pembatalan (wajib)</Label>
                        <Input
                            id="alasan-batal-jrn"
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

            <Dialog open={dialogBalik} onOpenChange={setDialogBalik}>
                <DialogContent>
                    <form onSubmit={konfirmasiBalik} className="space-y-4">
                        <DialogHeader>
                            <DialogTitle>Terbitkan Jurnal Balik Atas {jurnal.nomor}</DialogTitle>
                            <DialogDescription>
                                Jurnal posted tidak diubah. Sistem akan membuat draft jurnal balik pada tanggal periode terbuka yang Anda pilih.
                            </DialogDescription>
                        </DialogHeader>
                        <div className="space-y-1.5">
                            <Label htmlFor="tgl-balik">Tanggal Jurnal Balik</Label>
                            <Input id="tgl-balik" type="date" required value={tanggalBalik} onChange={(e) => setTanggalBalik(e.target.value)} />
                        </div>
                        <div className="space-y-1.5">
                            <Label htmlFor="alasan-balik">Alasan Koreksi / Jurnal Balik</Label>
                            <Input
                                id="alasan-balik"
                                required
                                value={alasanBalik}
                                onChange={(e) => setAlasanBalik(e.target.value)}
                                placeholder="Minimal 5 karakter"
                            />
                            {galatBalik && <p className="text-destructive text-xs">{galatBalik}</p>}
                        </div>
                        <DialogFooter>
                            <Button type="button" variant="outline" onClick={() => setDialogBalik(false)}>
                                Batal
                            </Button>
                            <Button type="submit" disabled={sedangProses}>
                                {sedangProses ? 'Memproses...' : 'Terbitkan Draft Jurnal Balik'}
                            </Button>
                        </DialogFooter>
                    </form>
                </DialogContent>
            </Dialog>
        </AppLayout>
    );
}
