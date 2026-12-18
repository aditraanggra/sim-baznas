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
import { type BreadcrumbItem, type SharedData } from '@/types';
import { Head, Link, router, usePage } from '@inertiajs/react';
import { ArrowLeft, Ban, CheckCircle2, FileDown, FileText, Pencil, Send } from 'lucide-react';
import * as React from 'react';

interface Props {
    pengeluaran: {
        id: number;
        uuid: string;
        nomor: string | null;
        tanggal: string;
        tanggal_label: string;
        jenis: string;
        status: string;
        uraian: string;
        penerima: string;
        dana_kelompok: string;
        sumber_dana: string | null;
        metode_bayar: string;
        rekening: string;
        rekening_tujuan: string | null;
        coa_kas: string;
        coa_lawan: string;
        pos_anggaran: string | null;
        aset: string | null;
        permohonan: {
            id: number;
            nomor: string;
            status_kode: string;
            status_label: string;
            mustahik: string;
            program: string;
            adalah_dicairkan: boolean;
        } | null;
        tambahan_dana?: {
            id: number;
            urutan: number;
            alasan: string;
            status: string;
        } | null;
        jumlah: number;
        catatan: string | null;
        berkas_bukti: { nama: string; url: string } | null;
        pembuat: string;
        diajukan_oleh: string | null;
        diajukan_at: string | null;
        disetujui_oleh: string | null;
        disetujui_at: string | null;
        dibatalkan_oleh: string | null;
        dibatalkan_at: string | null;
        alasan_batal: string | null;
        cetak_logs: { cetak_ke: number; pengguna: string; waktu: string }[];
    };
    akses: {
        boleh_kelola: boolean;
        boleh_finalkan_penyaluran: boolean;
        boleh_setujui: boolean;
        boleh_batal: boolean;
    };
}

const LABEL_STATUS: Record<string, string> = {
    draft: 'Draft',
    menunggu_persetujuan: 'Menunggu Persetujuan',
    final: 'Final',
    batal: 'Dibatalkan',
};

export default function PengeluaranShow({ pengeluaran, akses }: Props) {
    const akuntansiAktif = Boolean(usePage<SharedData>().props.fitur?.akuntansi_psak109);
    const breadcrumbs: BreadcrumbItem[] = [
        { title: 'PKP', href: '/pkp' },
        { title: 'Keuangan', href: '/pkp/keuangan' },
        { title: 'Pengeluaran Kas', href: '/pkp/keuangan/pengeluaran' },
        { title: pengeluaran.nomor ?? `Draft #${pengeluaran.id}`, href: '#' },
    ];

    const [pratinjauPdf, setPratinjauPdf] = React.useState(false);
    const [dialogBatal, setDialogBatal] = React.useState(false);
    const [alasanBatal, setAlasanBatal] = React.useState('');
    const [galatBatal, setGalatBatal] = React.useState<string | null>(null);
    const [sedangProses, setSedangProses] = React.useState(false);

    const ajukanPersetujuan = () => {
        setSedangProses(true);
        router.post(`/pkp/keuangan/pengeluaran/${pengeluaran.id}/ajukan`, {}, {
            preserveScroll: true,
            onFinish: () => setSedangProses(false),
        });
    };

    const finalkanPenyaluran = () => {
        setSedangProses(true);
        router.post(`/pkp/keuangan/pengeluaran/${pengeluaran.id}/finalkan-penyaluran`, {}, {
            preserveScroll: true,
            onFinish: () => setSedangProses(false),
        });
    };

    const setujuiPengeluaran = () => {
        setSedangProses(true);
        router.post(`/pkp/keuangan/pengeluaran/${pengeluaran.id}/setujui`, {}, {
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
            `/pkp/keuangan/pengeluaran/${pengeluaran.id}/batalkan`,
            { alasan_batal: alasanBatal.trim() },
            {
                preserveScroll: true,
                onSuccess: () => setDialogBatal(false),
                onError: (err) => setGalatBatal(err.alasan_batal ?? Object.values(err)[0] ?? 'Gagal membatalkan transaksi.'),
                onFinish: () => setSedangProses(false),
            },
        );
    };

    const urlKwitansi = `/pkp/keuangan/pengeluaran/${pengeluaran.id}/kwitansi`;

    return (
        <AppLayout breadcrumbs={breadcrumbs}>
            <Head title={`Pengeluaran ${pengeluaran.nomor ?? 'Draft'}`} />

            <div className="mx-auto flex w-full max-w-5xl flex-1 flex-col gap-4 p-4 sm:p-6">
                <PageHeader
                    title={pengeluaran.nomor ?? `Draft Pengeluaran #${pengeluaran.id}`}
                    description={`${pengeluaran.tanggal_label} · Dibuat oleh ${pengeluaran.pembuat}`}
                    breadcrumbs={breadcrumbs}
                    actions={
                        <div className="flex flex-wrap items-center gap-2">
                            <Button asChild variant="outline" className="h-9 gap-1.5">
                                <Link href="/pkp/keuangan/pengeluaran">
                                    <ArrowLeft className="h-4 w-4" aria-hidden="true" />
                                    <span>Daftar</span>
                                </Link>
                            </Button>

                            <Button type="button" variant="outline" className="h-9 gap-1.5" onClick={() => setPratinjauPdf(true)}>
                                <FileText className="h-4 w-4" aria-hidden="true" />
                                <span>Pratinjau Kwitansi</span>
                            </Button>

                            {pengeluaran.status === 'draft' && akses.boleh_kelola && (
                                <Button asChild variant="outline" className="h-9 gap-1.5">
                                    <Link href={`/pkp/keuangan/pengeluaran/${pengeluaran.id}/ubah`}>
                                        <Pencil className="h-4 w-4" aria-hidden="true" />
                                        <span>Ubah</span>
                                    </Link>
                                </Button>
                            )}

                            {pengeluaran.status === 'draft' && akses.boleh_kelola && !akses.boleh_finalkan_penyaluran && (
                                <Button type="button" className="h-9 gap-1.5" disabled={sedangProses} onClick={ajukanPersetujuan}>
                                    <Send className="h-4 w-4" aria-hidden="true" />
                                    <span>Ajukan Persetujuan</span>
                                </Button>
                            )}

                            {akses.boleh_finalkan_penyaluran && (
                                <Button type="button" className="h-9 gap-1.5" disabled={sedangProses} onClick={finalkanPenyaluran}>
                                    <CheckCircle2 className="h-4 w-4" aria-hidden="true" />
                                    <span>Finalkan &amp; Serahkan Dana</span>
                                </Button>
                            )}

                            {(pengeluaran.status === 'draft' || pengeluaran.status === 'menunggu_persetujuan') && akses.boleh_setujui && (
                                <Button type="button" className="h-9 gap-1.5" disabled={sedangProses} onClick={setujuiPengeluaran}>
                                    <CheckCircle2 className="h-4 w-4" aria-hidden="true" />
                                    <span>Setujui &amp; Terbitkan Nomor</span>
                                </Button>
                            )}

                            {pengeluaran.status !== 'batal' && akses.boleh_batal && (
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

                <section className="bg-card border-border space-y-5 rounded-2xl border p-5 shadow-xs">
                    <div className="border-border flex flex-wrap items-center justify-between gap-3 border-b pb-4">
                        <div>
                            <p className="text-muted-foreground text-xs font-medium">Nominal Pengeluaran</p>
                            <div className="mt-1">
                                <NominalRupiah nilai={pengeluaran.jumlah} varian="kpi" />
                            </div>
                        </div>
                        <StatusBadge status={pengeluaran.status} label={LABEL_STATUS[pengeluaran.status] ?? pengeluaran.status} />
                    </div>

                    <dl className="grid gap-4 text-sm sm:grid-cols-2">
                        <div>
                            <dt className="text-muted-foreground text-xs">Penerima Pembayaran</dt>
                            <dd className="text-foreground mt-0.5 font-medium">{pengeluaran.penerima}</dd>
                        </div>
                        <div>
                            <dt className="text-muted-foreground text-xs">Kelompok &amp; Sumber Dana</dt>
                            <dd className="text-foreground mt-0.5 font-medium">
                                {pengeluaran.dana_kelompok}
                                {pengeluaran.sumber_dana ? ` (${pengeluaran.sumber_dana})` : ''}
                            </dd>
                        </div>
                        {akuntansiAktif && (
                            <>
                                <div>
                                    <dt className="text-muted-foreground text-xs">Akun COA Kas / Bank Keluar</dt>
                                    <dd className="text-foreground mt-0.5 font-medium">{pengeluaran.coa_kas}</dd>
                                </div>
                                <div>
                                    <dt className="text-muted-foreground text-xs">Akun COA Lawan / Tujuan</dt>
                                    <dd className="text-foreground mt-0.5 font-medium">{pengeluaran.coa_lawan}</dd>
                                </div>
                            </>
                        )}
                        <div>
                            <dt className="text-muted-foreground text-xs">Metode &amp; Rekening Sumber</dt>
                            <dd className="text-foreground mt-0.5 font-medium">
                                {pengeluaran.metode_bayar} ({pengeluaran.rekening})
                            </dd>
                        </div>
                        {pengeluaran.rekening_tujuan && (
                            <div>
                                <dt className="text-muted-foreground text-xs">Rekening Tujuan Mutasi</dt>
                                <dd className="text-foreground mt-0.5 font-medium">{pengeluaran.rekening_tujuan}</dd>
                            </div>
                        )}
                        {pengeluaran.pos_anggaran && (
                            <div>
                                <dt className="text-muted-foreground text-xs">Pos Anggaran RKAT (L7)</dt>
                                <dd className="text-foreground mt-0.5 font-medium">{pengeluaran.pos_anggaran}</dd>
                            </div>
                        )}
                        {pengeluaran.aset && (
                            <div>
                                <dt className="text-muted-foreground text-xs">Tautan Aset</dt>
                                <dd className="text-foreground mt-0.5 font-medium">{pengeluaran.aset}</dd>
                            </div>
                        )}
                        {pengeluaran.permohonan && (
                            <div className="sm:col-span-2">
                                <dt className="text-muted-foreground text-xs">Permohonan Bantuan Terkait</dt>
                                <dd className="text-foreground mt-0.5 flex flex-wrap items-center gap-2 font-medium">
                                    <Link href={`/distribusi/permohonan/${pengeluaran.permohonan.id}`} className="text-primary font-mono hover:underline">
                                        {pengeluaran.permohonan.nomor}
                                    </Link>
                                    <span>· {pengeluaran.permohonan.mustahik} ({pengeluaran.permohonan.program})</span>
                                    <StatusBadge status={pengeluaran.permohonan.status_kode} label={pengeluaran.permohonan.status_label} />
                                    {pengeluaran.tambahan_dana && (
                                        <StatusBadge
                                            status="info"
                                            label={`Tambahan Dana (Adendum ke-${pengeluaran.tambahan_dana.urutan})`}
                                        />
                                    )}
                                </dd>
                                {pengeluaran.tambahan_dana && (
                                    <dd className="text-muted-foreground mt-1 text-xs">
                                        Alasan tambahan: {pengeluaran.tambahan_dana.alasan}
                                    </dd>
                                )}
                            </div>
                        )}
                        <div className="sm:col-span-2">
                            <dt className="text-muted-foreground text-xs">Uraian Pengeluaran</dt>
                            <dd className="text-foreground mt-0.5">{pengeluaran.uraian}</dd>
                        </div>
                        {pengeluaran.berkas_bukti && (
                            <div className="sm:col-span-2">
                                <dt className="text-muted-foreground text-xs">Berkas Bukti Nota / Kwitansi</dt>
                                <dd className="mt-1">
                                    <Button asChild variant="outline" size="sm" className="h-8 gap-1.5 text-xs">
                                        <a href={pengeluaran.berkas_bukti.url}>
                                            <FileDown className="h-3.5 w-3.5" aria-hidden="true" />
                                            <span>Unduh {pengeluaran.berkas_bukti.nama}</span>
                                        </a>
                                    </Button>
                                </dd>
                            </div>
                        )}
                    </dl>

                    {(pengeluaran.disetujui_oleh || pengeluaran.dibatalkan_oleh) && (
                        <div className="border-border bg-surface-subtle space-y-1 rounded-xl border p-3.5 text-xs">
                            {pengeluaran.disetujui_oleh && (
                                <p className="text-success font-medium">
                                    Disetujui oleh {pengeluaran.disetujui_oleh} pada {pengeluaran.disetujui_at} WIB
                                </p>
                            )}
                            {pengeluaran.dibatalkan_oleh && (
                                <p className="text-destructive font-medium">
                                    Dibatalkan oleh {pengeluaran.dibatalkan_oleh} ({pengeluaran.dibatalkan_at} WIB): {pengeluaran.alasan_batal}
                                </p>
                            )}
                        </div>
                    )}
                </section>

                {pengeluaran.cetak_logs.length > 0 && (
                    <section className="bg-card border-border space-y-3 rounded-2xl border p-5 shadow-xs">
                        <h2 className="text-foreground text-base font-semibold">Riwayat Cetak Kwitansi</h2>
                        <div className="divide-border divide-y text-xs">
                            {pengeluaran.cetak_logs.map((log) => (
                                <div key={log.cetak_ke} className="flex items-center justify-between py-2">
                                    <span className="text-foreground font-medium">
                                        Cetak ke-{log.cetak_ke} oleh {log.pengguna}
                                    </span>
                                    <span className="text-muted-foreground tabular-nums">{log.waktu} WIB</span>
                                </div>
                            ))}
                        </div>
                    </section>
                )}
            </div>

            <PratinjauPdfModal
                terbuka={pratinjauPdf}
                onTutup={() => setPratinjauPdf(false)}
                judul={`Kwitansi Pengeluaran ${pengeluaran.nomor ?? 'Draft'}`}
                urlLihat={urlKwitansi}
                urlUnduh={`${urlKwitansi}?unduh=1`}
            />

            <AlertDialog open={dialogBatal} onOpenChange={setDialogBatal}>
                <AlertDialogContent>
                    <AlertDialogHeader>
                        <AlertDialogTitle>Batalkan Pengeluaran Kas?</AlertDialogTitle>
                        <AlertDialogDescription>
                            Status transaksi akan diubah menjadi Dibatalkan dan dikeluarkan dari BKU serta realisasi RKAT. Data tidak dihapus demi
                            jejak audit.
                            {pengeluaran.permohonan?.status_kode === 'dana_tersedia' &&
                                (pengeluaran.tambahan_dana
                                    ? ` Pembatalan Pengeluaran Kas Tambahan ini mengembalikan status Adendum ke-${pengeluaran.tambahan_dana.urutan} menjadi Menunggu Penyerahan Keuangan (permohonan tetap berada di Tahap 7).`
                                    : ' Karena transaksi ini sudah memindahkan permohonan ke Tahap 7, pembatalan akan otomatis mengembalikan permohonan ke Tahap 6 (Proses Staff & Keuangan).')}
                        </AlertDialogDescription>
                    </AlertDialogHeader>

                    <div className="space-y-1.5">
                        <Label htmlFor="alasan-batal-pg">Alasan Pembatalan (wajib)</Label>
                        <Input
                            id="alasan-batal-pg"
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
                            {sedangProses ? 'Memproses...' : 'Ya, Batalkan Transaksi'}
                        </AlertDialogAction>
                    </AlertDialogFooter>
                </AlertDialogContent>
            </AlertDialog>
        </AppLayout>
    );
}
