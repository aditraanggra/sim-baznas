import {
    EmptyState,
    NominalRupiah,
    PageHeader,
    StatusBadge,
} from '@/components/app';
import { Alert, AlertDescription, AlertTitle } from '@/components/ui/alert';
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
import { Label } from '@/components/ui/label';
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';
import { DataTable, type DataTableColumn } from '@/components/ui/table';
import AppLayout from '@/layouts/app-layout';
import { formatAngka, formatRupiah } from '@/lib/format';
import { type BreadcrumbItem } from '@/types';
import { Head, Link, router, useForm } from '@inertiajs/react';
import {
    ArrowLeft,
    CalendarPlus,
    FileSpreadsheet,
    FileText,
    Info,
    Loader2,
    Lock,
    LockOpen,
    Play,
} from 'lucide-react';
import * as React from 'react';

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'SDM, Administrasi & Umum', href: '/umum' },
    { title: 'Daftar Aset', href: '/umum/aset' },
    { title: 'Penyusutan & Periode', href: '/umum/aset/penyusutan' },
];

const NAMA_BULAN = [
    { value: 1, label: 'Januari' },
    { value: 2, label: 'Februari' },
    { value: 3, label: 'Maret' },
    { value: 4, label: 'April' },
    { value: 5, label: 'Mei' },
    { value: 6, label: 'Juni' },
    { value: 7, label: 'Juli' },
    { value: 8, label: 'Agustus' },
    { value: 9, label: 'September' },
    { value: 10, label: 'Oktober' },
    { value: 11, label: 'November' },
    { value: 12, label: 'Desember' },
];

interface PeriodeItem {
    id: number;
    tahun: number;
    bulan: number;
    label: string;
    status: string;
    status_label: string;
    jumlah_aset: number;
    total_susut: number;
    ditutup_oleh: string | null;
    ditutup_at: string | null;
    dibuka_kembali_oleh: string | null;
    dibuka_kembali_at: string | null;
    alasan_buka_kembali: string | null;
}

interface BarisPenyusutan {
    id: number;
    aset_id: number;
    nomor_aset: string;
    nama_aset: string;
    kategori: string;
    nilai_perolehan: number;
    umur_ekonomis_bulan: number;
    bulan_ke: number;
    jumlah_susut: number;
    akumulasi_setelah: number;
    nilai_buku_setelah: number;
    penghitung: string;
    dihitung_at: string | null;
}

interface Props {
    tahun_dipilih: number;
    tahun_opsi: number[];
    periode_list: PeriodeItem[];
    periode_aktif: {
        id: number;
        tahun: number;
        bulan: number;
        label: string;
        status: string;
        status_label: string;
        ditutup_oleh: string | null;
        ditutup_at: string | null;
        dibuka_kembali_oleh: string | null;
        dibuka_kembali_at: string | null;
        alasan_buka_kembali: string | null;
        jumlah_aset: number;
        total_susut: number;
    } | null;
    baris_penyusutan: BarisPenyusutan[];
    total_aset_layak_susut: number;
    akses: {
        boleh_jalankan: boolean;
        boleh_tutup: boolean;
        boleh_buka_kembali: boolean;
    };
}

export default function PenyusutanAsetPage({
    tahun_dipilih,
    tahun_opsi,
    periode_list,
    periode_aktif,
    baris_penyusutan,
    total_aset_layak_susut,
    akses,
}: Props) {
    const [dialogBuatTerbuka, setDialogBuatTerbuka] = React.useState(false);
    const [dialogTutupTerbuka, setDialogTutupTerbuka] = React.useState(false);
    const [dialogBukaKembaliTerbuka, setDialogBukaKembaliTerbuka] = React.useState(false);
    const [sedangMenjalankan, setSedangMenjalankan] = React.useState(false);
    const [sedangPindah, setSedangPindah] = React.useState(false);

    const formBuatPeriode = useForm({
        tahun: tahun_dipilih,
        bulan: new Date().getMonth() + 1,
    });

    const bukaDialogBuatPeriode = () => {
        formBuatPeriode.clearErrors();
        formBuatPeriode.setData({
            tahun: tahun_dipilih,
            bulan: periode_list.length > 0 ? Math.min(12, periode_list[periode_list.length - 1].bulan + 1) : new Date().getMonth() + 1,
        });
        setDialogBuatTerbuka(true);
    };

    const kirimBuatPeriode = (e: React.FormEvent) => {
        e.preventDefault();
        formBuatPeriode.post(route('umum.aset.penyusutan.periode.store'), {
            preserveScroll: true,
            onSuccess: () => setDialogBuatTerbuka(false),
        });
    };

    const formBukaKembali = useForm({ alasan: '' });
    const kirimBukaKembali = (e: React.FormEvent) => {
        e.preventDefault();
        if (!periode_aktif) return;
        formBukaKembali.post(route('umum.aset.penyusutan.buka-kembali', periode_aktif.id), {
            preserveScroll: true,
            onSuccess: () => {
                formBukaKembali.reset();
                setDialogBukaKembaliTerbuka(false);
            },
        });
    };

    const pilihTahun = (tahun: string) => {
        setSedangPindah(true);
        router.get(
            route('umum.aset.penyusutan.index'),
            { tahun: Number(tahun) },
            { preserveScroll: true, onFinish: () => setSedangPindah(false) },
        );
    };

    const pilihPeriode = (periodeId: number) => {
        setSedangPindah(true);
        router.get(
            route('umum.aset.penyusutan.index'),
            { tahun: tahun_dipilih, periode_id: periodeId },
            { preserveScroll: true, onFinish: () => setSedangPindah(false) },
        );
    };

    const jalankanPenyusutan = () => {
        if (!periode_aktif) return;
        setSedangMenjalankan(true);
        router.post(
            route('umum.aset.penyusutan.jalankan', periode_aktif.id),
            {},
            {
                preserveScroll: true,
                onFinish: () => setSedangMenjalankan(false),
            },
        );
    };

    const kolom: DataTableColumn<BarisPenyusutan>[] = [
        {
            id: 'aset',
            header: 'Nomor & Nama Aset',
            sortable: true,
            sortValue: (b) => `${b.nomor_aset} ${b.nama_aset}`,
            cell: (b) => (
                <div>
                    <Link
                        href={route('umum.aset.show', b.aset_id)}
                        className="text-foreground hover:text-primary font-medium hover:underline"
                    >
                        {b.nama_aset}
                    </Link>
                    <p className="text-muted-foreground font-mono text-xs">{b.nomor_aset}</p>
                </div>
            ),
        },
        {
            id: 'kategori',
            header: 'Kategori & Bulan',
            cell: (b) => (
                <div className="text-xs">
                    <p className="text-foreground font-medium">{b.kategori}</p>
                    <p className="text-muted-foreground tabular-nums">
                        Bulan ke-{b.bulan_ke} dari {b.umur_ekonomis_bulan}
                    </p>
                </div>
            ),
        },
        {
            id: 'perolehan',
            header: 'Perolehan',
            align: 'right',
            sortable: true,
            sortValue: (b) => b.nilai_perolehan,
            cell: (b) => <span className="whitespace-nowrap tabular-nums">{formatRupiah(b.nilai_perolehan)}</span>,
        },
        {
            id: 'susut',
            header: 'Beban Susut',
            align: 'right',
            sortable: true,
            sortValue: (b) => b.jumlah_susut,
            cell: (b) => <span className="text-foreground font-medium whitespace-nowrap tabular-nums">{formatRupiah(b.jumlah_susut)}</span>,
        },
        {
            id: 'akumulasi',
            header: 'Akumulasi',
            align: 'right',
            sortable: true,
            sortValue: (b) => b.akumulasi_setelah,
            cell: (b) => <span className="whitespace-nowrap tabular-nums">{formatRupiah(b.akumulasi_setelah)}</span>,
        },
        {
            id: 'nilai_buku',
            header: 'Nilai Buku Akhir',
            align: 'right',
            sortable: true,
            sortValue: (b) => b.nilai_buku_setelah,
            cell: (b) => <span className="text-primary font-semibold whitespace-nowrap tabular-nums">{formatRupiah(b.nilai_buku_setelah)}</span>,
        },
    ];

    return (
        <AppLayout breadcrumbs={breadcrumbs}>
            <Head title="Penyusutan Aset & Periode Akuntansi" />

            <div className="mx-auto flex w-full max-w-[1440px] flex-1 flex-col gap-5 p-4 sm:p-6">
                <PageHeader
                    title="Penyusutan Aset & Periode Akuntansi"
                    description="Perhitungan penyusutan garis lurus bulanan dijalankan manual per periode dan dikunci saat periode ditutup."
                    breadcrumbs={breadcrumbs}
                    actions={
                        <>
                            <Button asChild variant="outline" className="h-10 gap-1.5 sm:h-9">
                                <Link href={route('umum.aset.index')}>
                                    <ArrowLeft className="h-4 w-4" aria-hidden="true" />
                                    <span>Daftar Aset</span>
                                </Link>
                            </Button>

                            <div className="w-28">
                                <Label htmlFor="pilih-tahun-periode" className="sr-only">
                                    Pilih Tahun Periode
                                </Label>
                                <Select value={String(tahun_dipilih)} onValueChange={pilihTahun}>
                                    <SelectTrigger id="pilih-tahun-periode" className="h-10 sm:h-9">
                                        <SelectValue />
                                    </SelectTrigger>
                                    <SelectContent>
                                        {tahun_opsi.map((th) => (
                                            <SelectItem key={th} value={String(th)}>
                                                Tahun {th}
                                            </SelectItem>
                                        ))}
                                    </SelectContent>
                                </Select>
                            </div>

                            {akses.boleh_jalankan && (
                                <Button type="button" onClick={bukaDialogBuatPeriode} className="h-10 gap-1.5 sm:h-9">
                                    <CalendarPlus className="h-4 w-4" aria-hidden="true" />
                                    <span>Buat Periode</span>
                                </Button>
                            )}
                        </>
                    }
                />

                {periode_list.length === 0 ? (
                    <EmptyState
                        title={`Belum Ada Periode Akuntansi Tahun ${tahun_dipilih}`}
                        description="Buat periode bulanan (misalnya bulan saat ini) agar penyusutan garis lurus dapat dijalankan dan dicatat."
                        actionLabel={akses.boleh_jalankan ? 'Buat Periode Pertama' : undefined}
                        onAction={akses.boleh_jalankan ? bukaDialogBuatPeriode : undefined}
                    />
                ) : (
                    <div className="grid gap-5 lg:grid-cols-3">
                        {/* Kolom Kiri: Daftar Periode */}
                        <aside className="bg-card border-border min-w-0 rounded-2xl border p-4">
                            <div className="mb-3 flex items-center justify-between gap-2">
                                <h2 className="text-foreground text-base font-semibold">Periode Tahun {tahun_dipilih}</h2>
                                {sedangPindah && <Loader2 className="text-muted-foreground h-4 w-4 animate-spin" aria-hidden="true" />}
                            </div>

                            <div className="space-y-2">
                                {periode_list.map((p) => {
                                    const terpilih = periode_aktif?.id === p.id;
                                    return (
                                        <button
                                            key={p.id}
                                            type="button"
                                            aria-current={terpilih ? 'true' : undefined}
                                            onClick={() => pilihPeriode(p.id)}
                                            className={`w-full rounded-xl border p-3.5 text-left transition-colors ${
                                                terpilih
                                                    ? 'border-primary bg-primary-soft/60'
                                                    : 'border-border bg-surface-subtle hover:bg-muted'
                                            }`}
                                        >
                                            <div className="flex items-center justify-between gap-2">
                                                <span className="text-foreground text-sm font-semibold">{p.label}</span>
                                                <StatusBadge
                                                    status={p.status}
                                                    variant={p.status === 'tutup' ? 'final' : 'diproses'}
                                                    label={p.status_label}
                                                />
                                            </div>
                                            <div className="text-muted-foreground mt-2 flex items-center justify-between text-xs tabular-nums">
                                                <span>{formatAngka(p.jumlah_aset)} aset disusutkan</span>
                                                <span className="text-foreground font-medium">{formatRupiah(p.total_susut)}</span>
                                            </div>
                                        </button>
                                    );
                                })}
                            </div>
                        </aside>

                        {/* Kolom Kanan: Rincian Periode Aktif */}
                        <div className="min-w-0 space-y-4 lg:col-span-2">
                            {periode_aktif && (
                                <>
                                    <section className="bg-card border-border space-y-4 rounded-2xl border p-5">
                                        <div className="flex flex-wrap items-start justify-between gap-3">
                                            <div>
                                                <div className="flex flex-wrap items-center gap-2">
                                                    <h2 className="text-foreground text-lg font-semibold">
                                                        Periode {periode_aktif.label}
                                                    </h2>
                                                    <StatusBadge
                                                        status={periode_aktif.status}
                                                        variant={periode_aktif.status === 'tutup' ? 'final' : 'diproses'}
                                                        label={periode_aktif.status_label}
                                                    />
                                                </div>
                                                <p className="text-muted-foreground mt-1 text-xs">
                                                    {periode_aktif.status === 'tutup'
                                                        ? `Ditutup oleh ${periode_aktif.ditutup_oleh ?? '-'} pada ${periode_aktif.ditutup_at ?? '-'} WIB`
                                                        : 'Periode masih terbuka. Perhitungan penyusutan dapat dijalankan ulang secara idempoten.'}
                                                </p>
                                            </div>

                                            <div className="flex flex-wrap items-center gap-2">
                                                {periode_aktif.status === 'terbuka' && akses.boleh_jalankan && (
                                                    <Button
                                                        type="button"
                                                        onClick={jalankanPenyusutan}
                                                        disabled={sedangMenjalankan}
                                                        className="h-10 gap-1.5 sm:h-9"
                                                    >
                                                        {sedangMenjalankan ? (
                                                            <Loader2 className="h-4 w-4 animate-spin" aria-hidden="true" />
                                                        ) : (
                                                            <Play className="h-4 w-4" aria-hidden="true" />
                                                        )}
                                                        <span>
                                                            {baris_penyusutan.length > 0 ? 'Hitung Ulang Penyusutan' : 'Jalankan Penyusutan'}
                                                        </span>
                                                    </Button>
                                                )}

                                                {periode_aktif.status === 'terbuka' && akses.boleh_tutup && (
                                                    <Button
                                                        type="button"
                                                        variant="outline"
                                                        onClick={() => setDialogTutupTerbuka(true)}
                                                        className="h-10 gap-1.5 sm:h-9"
                                                    >
                                                        <Lock className="h-4 w-4" aria-hidden="true" />
                                                        <span>Tutup Periode</span>
                                                    </Button>
                                                )}

                                                {periode_aktif.status === 'tutup' && akses.boleh_buka_kembali && (
                                                    <Button
                                                        type="button"
                                                        variant="outline"
                                                        onClick={() => {
                                                            formBukaKembali.clearErrors();
                                                            setDialogBukaKembaliTerbuka(true);
                                                        }}
                                                        className="h-10 gap-1.5 sm:h-9"
                                                    >
                                                        <LockOpen className="h-4 w-4" aria-hidden="true" />
                                                        <span>Buka Kembali</span>
                                                    </Button>
                                                )}

                                                <Button asChild variant="outline" size="sm" className="h-10 gap-1.5 sm:h-9">
                                                    <a href={route('umum.aset.penyusutan.ekspor-excel', periode_aktif.id)}>
                                                        <FileSpreadsheet className="h-4 w-4" aria-hidden="true" />
                                                        <span>Excel</span>
                                                    </a>
                                                </Button>

                                                <Button asChild variant="outline" size="sm" className="h-10 gap-1.5 sm:h-9">
                                                    <a href={route('umum.aset.penyusutan.ekspor-pdf', periode_aktif.id)}>
                                                        <FileText className="h-4 w-4" aria-hidden="true" />
                                                        <span>PDF</span>
                                                    </a>
                                                </Button>
                                            </div>
                                        </div>

                                        {periode_aktif.alasan_buka_kembali && (
                                            <Alert>
                                                <Info className="h-4 w-4" aria-hidden="true" />
                                                <AlertTitle>Riwayat Pembukaan Kembali Periode</AlertTitle>
                                                <AlertDescription className="text-xs">
                                                    Dibuka kembali oleh {periode_aktif.dibuka_kembali_oleh ?? '-'} ({periode_aktif.dibuka_kembali_at ?? '-'} WIB): {periode_aktif.alasan_buka_kembali}
                                                </AlertDescription>
                                            </Alert>
                                        )}

                                        <div className="grid gap-3 sm:grid-cols-3">
                                            <div className="bg-surface-subtle min-w-0 rounded-xl p-3.5">
                                                <p className="text-muted-foreground text-xs">Aset Layak Susut Saat Ini</p>
                                                <p className="text-foreground mt-1 text-base font-semibold tabular-nums">
                                                    {formatAngka(total_aset_layak_susut)} aset
                                                </p>
                                            </div>

                                            <div className="bg-surface-subtle min-w-0 rounded-xl p-3.5">
                                                <p className="text-muted-foreground text-xs">Diproses Periode Ini</p>
                                                <p className="text-foreground mt-1 text-base font-semibold tabular-nums">
                                                    {formatAngka(periode_aktif.jumlah_aset)} aset
                                                </p>
                                            </div>

                                            <div className="bg-surface-subtle min-w-0 rounded-xl p-3.5">
                                                <p className="text-muted-foreground text-xs">Total Beban Penyusutan</p>
                                                <div className="text-primary mt-1">
                                                    <NominalRupiah nilai={periode_aktif.total_susut} varian="subkartu" />
                                                </div>
                                            </div>
                                        </div>
                                    </section>

                                    {baris_penyusutan.length === 0 ? (
                                        <EmptyState
                                            title="Belum Ada Hasil Penyusutan pada Periode Ini"
                                            description={
                                                periode_aktif.status === 'terbuka'
                                                    ? 'Klik Jalankan Penyusutan untuk menghitung beban penyusutan garis lurus bulan ini bagi seluruh aset aktif yang memenuhi masa manfaat.'
                                                    : 'Periode ini ditutup tanpa catatan penyusutan aset.'
                                            }
                                            actionLabel={
                                                periode_aktif.status === 'terbuka' && akses.boleh_jalankan
                                                    ? 'Jalankan Penyusutan Sekarang'
                                                    : undefined
                                            }
                                            onAction={
                                                periode_aktif.status === 'terbuka' && akses.boleh_jalankan
                                                    ? jalankanPenyusutan
                                                    : undefined
                                            }
                                        />
                                    ) : (
                                        <>
                                            <div className="space-y-3 md:hidden">
                                                {baris_penyusutan.map((b) => (
                                                    <article key={b.id} className="bg-card border-border space-y-2.5 rounded-2xl border p-4">
                                                        <div className="flex items-start justify-between gap-2">
                                                            <div className="min-w-0">
                                                                <p className="text-muted-foreground font-mono text-xs">{b.nomor_aset}</p>
                                                                <Link
                                                                    href={route('umum.aset.show', b.aset_id)}
                                                                    className="text-foreground hover:text-primary block text-sm font-semibold hover:underline"
                                                                >
                                                                    {b.nama_aset}
                                                                </Link>
                                                            </div>
                                                            <span className="bg-surface-subtle rounded-md px-2 py-0.5 text-xs font-medium tabular-nums">
                                                                Bln {b.bulan_ke}/{b.umur_ekonomis_bulan}
                                                            </span>
                                                        </div>

                                                        <div className="bg-surface-subtle grid grid-cols-2 gap-2 rounded-xl p-3 text-xs tabular-nums">
                                                            <div>
                                                                <p className="text-muted-foreground">Beban Susut</p>
                                                                <p className="text-foreground font-semibold">{formatRupiah(b.jumlah_susut)}</p>
                                                            </div>
                                                            <div className="text-right">
                                                                <p className="text-muted-foreground">Nilai Buku Akhir</p>
                                                                <p className="text-primary font-semibold">{formatRupiah(b.nilai_buku_setelah)}</p>
                                                            </div>
                                                        </div>
                                                    </article>
                                                ))}
                                            </div>

                                            <div className="bg-card border-border hidden rounded-2xl border p-4 md:block">
                                                <DataTable
                                                    columns={kolom}
                                                    data={baris_penyusutan}
                                                    keyExtractor={(b) => b.id}
                                                />
                                            </div>
                                        </>
                                    )}
                                </>
                            )}
                        </div>
                    </div>
                )}
            </div>

            {/* Dialog Buat Periode */}
            <Dialog open={dialogBuatTerbuka} onOpenChange={setDialogBuatTerbuka}>
                <DialogContent className="sm:max-w-md">
                    <DialogHeader>
                        <DialogTitle>Buat Periode Akuntansi Baru</DialogTitle>
                        <DialogDescription>
                            Periode baru dibuat dalam status Terbuka sehingga perhitungan penyusutan dapat dijalankan dari antarmuka ini.
                        </DialogDescription>
                    </DialogHeader>
                    <form onSubmit={kirimBuatPeriode} className="space-y-4">
                        <div className="grid gap-4 sm:grid-cols-2">
                            <div className="space-y-1.5">
                                <Label htmlFor="periode-bulan">Bulan</Label>
                                <Select
                                    value={String(formBuatPeriode.data.bulan)}
                                    onValueChange={(v) => formBuatPeriode.setData('bulan', Number(v))}
                                >
                                    <SelectTrigger id="periode-bulan" className="h-9">
                                        <SelectValue />
                                    </SelectTrigger>
                                    <SelectContent>
                                        {NAMA_BULAN.map((b) => (
                                            <SelectItem key={b.value} value={String(b.value)}>
                                                {b.label}
                                            </SelectItem>
                                        ))}
                                    </SelectContent>
                                </Select>
                            </div>

                            <div className="space-y-1.5">
                                <Label htmlFor="periode-tahun">Tahun</Label>
                                <input
                                    id="periode-tahun"
                                    type="number"
                                    min={2020}
                                    max={2100}
                                    value={formBuatPeriode.data.tahun}
                                    onChange={(e) => formBuatPeriode.setData('tahun', Number(e.target.value || tahun_dipilih))}
                                    className="border-input bg-background focus-visible:ring-ring h-9 w-full rounded-lg border px-3 text-sm tabular-nums focus-visible:ring-2 focus-visible:outline-none"
                                />
                            </div>
                        </div>

                        {formBuatPeriode.errors.bulan && (
                            <p role="alert" className="text-destructive text-xs font-medium">
                                {formBuatPeriode.errors.bulan}
                            </p>
                        )}
                        {formBuatPeriode.errors.tahun && (
                            <p role="alert" className="text-destructive text-xs font-medium">
                                {formBuatPeriode.errors.tahun}
                            </p>
                        )}

                        <DialogFooter>
                            <Button type="button" variant="outline" onClick={() => setDialogBuatTerbuka(false)}>
                                Batal
                            </Button>
                            <Button type="submit" disabled={formBuatPeriode.processing}>
                                Buat Periode
                            </Button>
                        </DialogFooter>
                    </form>
                </DialogContent>
            </Dialog>

            {/* AlertDialog Tutup Periode */}
            <AlertDialog open={dialogTutupTerbuka} onOpenChange={setDialogTutupTerbuka}>
                <AlertDialogContent>
                    <AlertDialogHeader>
                        <AlertDialogTitle>Tutup Periode {periode_aktif?.label}?</AlertDialogTitle>
                        <AlertDialogDescription>
                            Setelah ditutup, penyusutan pada periode ini terkunci dan tidak dapat dijalankan ulang kecuali dibuka kembali dengan alasan resmi.
                        </AlertDialogDescription>
                    </AlertDialogHeader>
                    <AlertDialogFooter>
                        <AlertDialogCancel>Batal</AlertDialogCancel>
                        <AlertDialogAction
                            onClick={() => {
                                if (!periode_aktif) return;
                                router.post(
                                    route('umum.aset.penyusutan.tutup', periode_aktif.id),
                                    {},
                                    { preserveScroll: true, onSuccess: () => setDialogTutupTerbuka(false) },
                                );
                            }}
                        >
                            Ya, Tutup Periode
                        </AlertDialogAction>
                    </AlertDialogFooter>
                </AlertDialogContent>
            </AlertDialog>

            {/* Dialog Buka Kembali Periode */}
            <Dialog open={dialogBukaKembaliTerbuka} onOpenChange={setDialogBukaKembaliTerbuka}>
                <DialogContent className="sm:max-w-md">
                    <DialogHeader>
                        <DialogTitle>Buka Kembali Periode {periode_aktif?.label}</DialogTitle>
                        <DialogDescription>
                            Pembukaan kembali periode tertutup wajib menyertakan alasan yang akan disimpan di audit log.
                        </DialogDescription>
                    </DialogHeader>
                    <form onSubmit={kirimBukaKembali} className="space-y-4">
                        <div className="space-y-1.5">
                            <Label htmlFor="alasan-buka-periode">Alasan Pembukaan Kembali (wajib, min 5 karakter)</Label>
                            <textarea
                                id="alasan-buka-periode"
                                rows={3}
                                value={formBukaKembali.data.alasan}
                                onChange={(e) => formBukaKembali.setData('alasan', e.target.value)}
                                placeholder="Contoh: Koreksi pencatatan aset baru bulan berjalan sebelum tutup buku akhir bulan"
                                className="border-input bg-background focus-visible:ring-ring w-full rounded-lg border px-3 py-2 text-sm focus-visible:ring-2 focus-visible:outline-none"
                            />
                            {formBukaKembali.errors.alasan && (
                                <p role="alert" className="text-destructive text-xs font-medium">
                                    {formBukaKembali.errors.alasan}
                                </p>
                            )}
                        </div>
                        <DialogFooter>
                            <Button type="button" variant="outline" onClick={() => setDialogBukaKembaliTerbuka(false)}>
                                Batal
                            </Button>
                            <Button type="submit" disabled={formBukaKembali.processing}>
                                Buka Kembali Periode
                            </Button>
                        </DialogFooter>
                    </form>
                </DialogContent>
            </Dialog>
        </AppLayout>
    );
}
