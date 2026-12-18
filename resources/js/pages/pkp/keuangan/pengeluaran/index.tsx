import { EmptyState, InputCari, NominalRupiah, PageHeader, PratinjauPdfModal, StatusBadge, UnggahBerkas } from '@/components/app';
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
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';
import { Tabs, TabsContent, TabsList, TabsTrigger } from '@/components/ui/tabs';
import AppLayout from '@/layouts/app-layout';
import { formatRupiah } from '@/lib/format';
import { type BreadcrumbItem } from '@/types';
import { Head, Link, router, useForm } from '@inertiajs/react';
import { Ban, CheckCircle2, Eye, FileDown, FileText, Plus, RotateCcw } from 'lucide-react';
import * as React from 'react';

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'PKP', href: '/pkp' },
    { title: 'Keuangan', href: '/pkp/keuangan' },
    { title: 'Pengeluaran Kas', href: '/pkp/keuangan/pengeluaran' },
];

interface PengeluaranBaris {
    id: number;
    nomor: string | null;
    tanggal: string;
    tanggal_label: string;
    jenis: string;
    status: string;
    penerima: string;
    uraian: string;
    dana_kelompok: string;
    metode_bayar: string;
    coa_kas: string;
    coa_lawan: string;
    pos_anggaran: string | null;
    permohonan_id: number | null;
    permohonan_nomor: string | null;
    permohonan_tambahan_dana_id?: number | null;
    urutan_tambahan?: number | null;
    jumlah: number;
    pembuat: string;
}

interface AntreanPermohonanBaris {
    id: number;
    tambahan_dana_id?: number | null;
    adalah_tambahan?: boolean;
    urutan_tambahan?: number | null;
    alasan_tambahan?: string | null;
    nomor: string;
    tanggal: string;
    mustahik: string;
    pemohon_nama: string | null;
    program: string;
    sumber_dana: string;
    nominal_disetujui: number;
    petugas_lapangan: string | null;
    pengeluaran_kas_aktif: {
        id: number;
        nomor: string | null;
        status: string;
    } | null;
}

interface AntreanPengembalianBaris {
    permohonan_id: number;
    nomor: string;
    tanggal_realisasi: string;
    mustahik: string;
    program: string;
    sumber_dana: string;
    total_diserahkan: number;
    nominal_realisasi: number;
    sisa_dana_nominal: number;
    penyetor_default: string;
}

interface PengembalianBaris {
    id: number;
    nomor: string | null;
    tanggal: string | null;
    tanggal_label: string;
    permohonan_id: number;
    permohonan_nomor: string;
    mustahik: string;
    dana_kelompok: string;
    sumber_dana: string | null;
    metode_bayar: string;
    penyetor: string;
    keterangan: string;
    catatan: string | null;
    jumlah: number;
    status: string;
    diterima_oleh: string;
    diterima_at: string | null;
    dibatalkan_oleh: string | null;
    alasan_batal: string | null;
    url_tanda_terima: string;
    url_bukti: string | null;
    nama_bukti: string | null;
}

interface Props {
    tab?: 'pengeluaran' | 'pengembalian';
    pengeluaran_list: PengeluaranBaris[];
    antrean_permohonan?: AntreanPermohonanBaris[];
    antrean_pengembalian?: AntreanPengembalianBaris[];
    pengembalian_list?: PengembalianBaris[];
    ringkasan: {
        total_draft: number;
        total_menunggu: number;
        total_final: number;
        nominal_final: number;
        total_menunggu_pengembalian?: number;
        nominal_menunggu_pengembalian?: number;
        total_pengembalian_final?: number;
        nominal_pengembalian_final?: number;
    };
    filter: {
        status: string;
        jenis: string;
        tanggal_awal: string;
        tanggal_akhir: string;
        cari: string;
    };
    akses: {
        boleh_kelola: boolean;
        boleh_setujui: boolean;
    };
}

const LABEL_JENIS: Record<string, string> = {
    penyaluran_bantuan: 'Penyaluran Bantuan',
    operasional: 'Operasional Amil',
    aset: 'Belanja Aset',
    non_permohonan: 'Non-Permohonan',
    mutasi_kas_bank: 'Mutasi Kas / Bank',
};

const LABEL_STATUS: Record<string, string> = {
    draft: 'Draft',
    menunggu_persetujuan: 'Menunggu Persetujuan',
    final: 'Final',
    batal: 'Dibatalkan',
};

export default function PengeluaranIndex({
    tab: tabAwal = 'pengeluaran',
    pengeluaran_list,
    antrean_permohonan = [],
    antrean_pengembalian = [],
    pengembalian_list = [],
    ringkasan,
    filter,
    akses,
}: Props) {
    const [tabAktif, setTabAktif] = React.useState<'pengeluaran' | 'pengembalian'>(tabAwal);
    const [status, setStatus] = React.useState(filter.status || 'semua');
    const [jenis, setJenis] = React.useState(filter.jenis || 'semua');
    const [tanggalAwal, setTanggalAwal] = React.useState(filter.tanggal_awal ?? '');
    const [tanggalAkhir, setTanggalAkhir] = React.useState(filter.tanggal_akhir ?? '');
    const [cari, setCari] = React.useState(filter.cari ?? '');

    const [itemCatatPengembalian, setItemCatatPengembalian] = React.useState<AntreanPengembalianBaris | null>(null);
    const [pratinjauPdfPengembalian, setPratinjauPdfPengembalian] = React.useState<PengembalianBaris | null>(null);
    const [itemBatalPengembalian, setItemBatalPengembalian] = React.useState<PengembalianBaris | null>(null);
    const [alasanBatalPengembalian, setAlasanBatalPengembalian] = React.useState('');
    const [galatBatalPengembalian, setGalatBatalPengembalian] = React.useState<string | null>(null);
    const [prosesBatalPengembalian, setProsesBatalPengembalian] = React.useState(false);

    React.useEffect(() => {
        setTabAktif(tabAwal);
    }, [tabAwal]);

    const hariIni = new Date().toISOString().slice(0, 10);
    const formPengembalian = useForm<{
        permohonan_id: number;
        tanggal: string;
        penyetor: string;
        keterangan: string;
        catatan: string;
        berkas_bukti: File | null;
    }>({
        permohonan_id: 0,
        tanggal: hariIni,
        penyetor: '',
        keterangan: '',
        catatan: '',
        berkas_bukti: null,
    });

    const bukaDialogPengembalian = (item: AntreanPengembalianBaris) => {
        formPengembalian.setData({
            permohonan_id: item.permohonan_id,
            tanggal: hariIni,
            penyetor: item.penyetor_default,
            keterangan: `Pengembalian sisa dana bantuan permohonan ${item.nomor} (${item.mustahik})`,
            catatan: '',
            berkas_bukti: null,
        });
        formPengembalian.clearErrors();
        setItemCatatPengembalian(item);
    };

    const kirimCatatPengembalian = (e: React.FormEvent) => {
        e.preventDefault();
        formPengembalian.post('/pkp/keuangan/pengeluaran/pengembalian-sisa', {
            forceFormData: true,
            preserveScroll: true,
            onSuccess: () => {
                setItemCatatPengembalian(null);
                formPengembalian.reset();
            },
        });
    };

    const konfirmasiBatalPengembalian = () => {
        if (!itemBatalPengembalian) return;
        if (alasanBatalPengembalian.trim().length < 5) {
            setGalatBatalPengembalian('Alasan pembatalan minimal 5 karakter.');
            return;
        }
        setProsesBatalPengembalian(true);
        setGalatBatalPengembalian(null);
        router.post(
            `/pkp/keuangan/pengeluaran/pengembalian-sisa/${itemBatalPengembalian.id}/batalkan`,
            { alasan_batal: alasanBatalPengembalian.trim() },
            {
                preserveScroll: true,
                onSuccess: () => setItemBatalPengembalian(null),
                onError: (err) => setGalatBatalPengembalian(err.alasan_batal ?? Object.values(err)[0] ?? 'Gagal membatalkan pengembalian.'),
                onFinish: () => setProsesBatalPengembalian(false),
            },
        );
    };

    const terapkanFilter = () => {
        router.get(
            '/pkp/keuangan/pengeluaran',
            {
                tab: 'pengeluaran',
                ...(status !== 'semua' ? { status } : {}),
                ...(jenis !== 'semua' ? { jenis } : {}),
                ...(tanggalAwal ? { tanggal_awal: tanggalAwal } : {}),
                ...(tanggalAkhir ? { tanggal_akhir: tanggalAkhir } : {}),
                ...(cari.trim() ? { cari: cari.trim() } : {}),
            },
            { preserveState: true, replace: true },
        );
    };

    const resetFilter = () => {
        setStatus('semua');
        setJenis('semua');
        setTanggalAwal('');
        setTanggalAkhir('');
        setCari('');
        router.get('/pkp/keuangan/pengeluaran', { tab: 'pengeluaran' }, { preserveState: true, replace: true });
    };

    return (
        <AppLayout breadcrumbs={breadcrumbs}>
            <Head title="Pengeluaran Kas, Mutasi & Pengembalian Sisa" />

            <div className="mx-auto flex w-full max-w-[1440px] flex-1 flex-col gap-4 p-4 sm:p-6">
                <PageHeader
                    title="Pengeluaran Kas &amp; Pengembalian Sisa Dana"
                    description="Pencatatan penyerahan dana bantuan permohonan, belanja operasional, aset, mutasi kas/bank, serta penerimaan kembali sisa dana bantuan."
                    breadcrumbs={breadcrumbs}
                    actions={
                        akses.boleh_kelola ? (
                            <Button asChild className="h-9 gap-1.5">
                                <Link href="/pkp/keuangan/pengeluaran/buat">
                                    <Plus className="h-4 w-4" aria-hidden="true" />
                                    <span>Catat Pengeluaran Kas</span>
                                </Link>
                            </Button>
                        ) : undefined
                    }
                />

                <Tabs
                    value={tabAktif}
                    onValueChange={(v) => setTabAktif(v === 'pengembalian' ? 'pengembalian' : 'pengeluaran')}
                >
                    <TabsList className="h-auto w-full flex-wrap justify-start gap-1 sm:w-auto">
                        <TabsTrigger value="pengeluaran" className="h-9 gap-1.5">
                            <span>Pengeluaran Kas</span>
                            {antrean_permohonan.length > 0 && (
                                <span className="bg-primary-soft text-primary rounded-full px-1.5 py-0.5 text-[11px] font-semibold tabular-nums">
                                    {antrean_permohonan.length}
                                </span>
                            )}
                        </TabsTrigger>
                        <TabsTrigger value="pengembalian" className="h-9 gap-1.5">
                            <span>Pengembalian Sisa Dana</span>
                            {antrean_pengembalian.length > 0 && (
                                <span className="bg-warning-soft text-warning rounded-full px-1.5 py-0.5 text-[11px] font-semibold tabular-nums">
                                    {antrean_pengembalian.length}
                                </span>
                            )}
                        </TabsTrigger>
                    </TabsList>

                    <TabsContent value="pengeluaran" className="mt-4 space-y-4">
                        <div className="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
                            <div className="bg-card border-border rounded-2xl border p-4 shadow-xs">
                                <p className="text-muted-foreground text-xs font-medium">Draft</p>
                                <p className="text-foreground mt-1 text-2xl font-semibold tabular-nums">{ringkasan.total_draft}</p>
                                <p className="text-muted-foreground mt-1 text-xs">Belum diajukan persetujuan</p>
                            </div>
                            <div className="bg-card border-border rounded-2xl border p-4 shadow-xs">
                                <p className="text-muted-foreground text-xs font-medium">Menunggu Persetujuan</p>
                                <p className="text-warning mt-1 text-2xl font-semibold tabular-nums">{ringkasan.total_menunggu}</p>
                                <p className="text-muted-foreground mt-1 text-xs">Siap diperiksa penyetuju</p>
                            </div>
                            <div className="bg-card border-border rounded-2xl border p-4 shadow-xs">
                                <p className="text-muted-foreground text-xs font-medium">Disetujui (Final)</p>
                                <p className="text-success mt-1 text-2xl font-semibold tabular-nums">{ringkasan.total_final}</p>
                                <p className="text-muted-foreground mt-1 text-xs">Nomor kwitansi telah terbit</p>
                            </div>
                            <div className="bg-card border-border rounded-2xl border p-4 shadow-xs">
                                <p className="text-muted-foreground text-xs font-medium">Total Pengeluaran Final</p>
                                <div className="mt-1">
                                    <NominalRupiah nilai={ringkasan.nominal_final} varian="kpi" />
                                </div>
                                <p className="text-muted-foreground mt-1 text-xs">Di luar mutasi kas/bank internal</p>
                            </div>
                        </div>

                        {antrean_permohonan.length > 0 && (
                            <section className="bg-card border-border space-y-3 rounded-2xl border p-4 shadow-xs">
                                <div className="flex flex-wrap items-center justify-between gap-2">
                                    <div>
                                        <h2 className="text-foreground text-sm font-semibold">
                                            Antrean Permohonan Menunggu Dana ({antrean_permohonan.length})
                                        </h2>
                                        <p className="text-muted-foreground text-xs">
                                            Permohonan Tahap 6 maupun Tambahan Dana (Adendum) yang telah di-ACC Ketua dan menunggu penyerahan dana tunai dari Bagian Keuangan.
                                        </p>
                                    </div>
                                </div>

                                <div className="border-border hidden overflow-x-auto rounded-xl border md:block">
                                    <table className="w-full border-collapse text-sm">
                                        <thead>
                                            <tr className="border-border bg-surface-subtle text-muted-foreground border-b text-left text-[11px] font-semibold tracking-[0.04em] uppercase">
                                                <th className="px-3 py-2.5">Permohonan</th>
                                                <th className="px-3 py-2.5">Penerima Manfaat &amp; Program</th>
                                                <th className="px-3 py-2.5">Sumber Dana</th>
                                                <th className="px-3 py-2.5 text-right">Nominal ACC</th>
                                                <th className="px-3 py-2.5 text-right">Aksi</th>
                                            </tr>
                                        </thead>
                                        <tbody className="divide-border divide-y">
                                            {antrean_permohonan.map((item) => {
                                                const urlBuat = `/pkp/keuangan/pengeluaran/buat?permohonan_id=${item.id}${
                                                    item.tambahan_dana_id ? `&tambahan_dana_id=${item.tambahan_dana_id}` : ''
                                                }`;

                                                return (
                                                    <tr key={`${item.id}-${item.tambahan_dana_id ?? 'awal'}`} className="hover:bg-surface-subtle">
                                                        <td className="px-3 py-2.5">
                                                            <div className="flex flex-wrap items-center gap-1.5">
                                                                <Link
                                                                    href={`/distribusi/permohonan/${item.id}`}
                                                                    className="text-primary font-mono text-xs font-medium hover:underline"
                                                                >
                                                                    {item.nomor}
                                                                </Link>
                                                                {item.adalah_tambahan && (
                                                                    <StatusBadge
                                                                        status="info"
                                                                        label={`Tambahan Dana (Adendum ke-${item.urutan_tambahan})`}
                                                                    />
                                                                )}
                                                            </div>
                                                            <p className="text-muted-foreground text-xs tabular-nums">{item.tanggal}</p>
                                                        </td>
                                                        <td className="px-3 py-2.5 text-xs">
                                                            <p className="text-foreground font-medium">{item.mustahik}</p>
                                                            <p className="text-muted-foreground">
                                                                {item.program}
                                                                {item.petugas_lapangan ? ` · Petugas: ${item.petugas_lapangan}` : ''}
                                                            </p>
                                                            {item.alasan_tambahan && (
                                                                <p className="text-muted-foreground line-clamp-1">Alasan: {item.alasan_tambahan}</p>
                                                            )}
                                                        </td>
                                                        <td className="text-muted-foreground px-3 py-2.5 text-xs">{item.sumber_dana}</td>
                                                        <td className="px-3 py-2.5 text-right">
                                                            <NominalRupiah nilai={item.nominal_disetujui} varian="inline" />
                                                        </td>
                                                        <td className="px-3 py-2.5 text-right">
                                                            {item.pengeluaran_kas_aktif ? (
                                                                <Button asChild variant="outline" size="sm" className="h-8 text-xs">
                                                                    <Link href={`/pkp/keuangan/pengeluaran/${item.pengeluaran_kas_aktif.id}`}>
                                                                        Lanjutkan Draf ({item.pengeluaran_kas_aktif.nomor ?? `#${item.pengeluaran_kas_aktif.id}`})
                                                                    </Link>
                                                                </Button>
                                                            ) : akses.boleh_kelola ? (
                                                                <Button asChild size="sm" className="h-8 text-xs">
                                                                    <Link href={urlBuat}>
                                                                        {item.adalah_tambahan ? 'Buat Pengeluaran Tambahan' : 'Buat Pengeluaran Kas'}
                                                                    </Link>
                                                                </Button>
                                                            ) : (
                                                                <Button asChild variant="outline" size="sm" className="h-8 text-xs">
                                                                    <Link href={`/distribusi/permohonan/${item.id}`}>Lihat Permohonan</Link>
                                                                </Button>
                                                            )}
                                                        </td>
                                                    </tr>
                                                );
                                            })}
                                        </tbody>
                                    </table>
                                </div>

                                <div className="space-y-2.5 md:hidden">
                                    {antrean_permohonan.map((item) => {
                                        const urlBuat = `/pkp/keuangan/pengeluaran/buat?permohonan_id=${item.id}${
                                            item.tambahan_dana_id ? `&tambahan_dana_id=${item.tambahan_dana_id}` : ''
                                        }`;

                                        return (
                                            <article
                                                key={`${item.id}-${item.tambahan_dana_id ?? 'awal'}`}
                                                className="border-border bg-surface-subtle/50 space-y-2 rounded-xl border p-3.5"
                                            >
                                                <div className="flex items-start justify-between gap-2">
                                                    <div>
                                                        <div className="flex flex-wrap items-center gap-1.5">
                                                            <Link
                                                                href={`/distribusi/permohonan/${item.id}`}
                                                                className="text-primary font-mono text-xs font-medium hover:underline"
                                                            >
                                                                {item.nomor}
                                                            </Link>
                                                            {item.adalah_tambahan && (
                                                                <StatusBadge
                                                                    status="info"
                                                                    label={`Tambahan ke-${item.urutan_tambahan}`}
                                                                />
                                                            )}
                                                        </div>
                                                        <h3 className="text-foreground text-sm font-semibold">{item.mustahik}</h3>
                                                    </div>
                                                    <span className="text-muted-foreground text-xs tabular-nums">{item.tanggal}</span>
                                                </div>
                                                <p className="text-muted-foreground text-xs">
                                                    {item.program} · {item.sumber_dana}
                                                </p>
                                                <div className="flex flex-wrap items-center justify-between gap-2 pt-1">
                                                    <NominalRupiah nilai={item.nominal_disetujui} varian="inline" />
                                                    {item.pengeluaran_kas_aktif ? (
                                                        <Button asChild variant="outline" className="min-h-11 text-xs">
                                                            <Link href={`/pkp/keuangan/pengeluaran/${item.pengeluaran_kas_aktif.id}`}>Lanjutkan Draf</Link>
                                                        </Button>
                                                    ) : akses.boleh_kelola ? (
                                                        <Button asChild className="min-h-11 text-xs">
                                                            <Link href={urlBuat}>
                                                                {item.adalah_tambahan ? 'Buat Pengeluaran Tambahan' : 'Buat Pengeluaran Kas'}
                                                            </Link>
                                                        </Button>
                                                    ) : null}
                                                </div>
                                            </article>
                                        );
                                    })}
                                </div>
                            </section>
                        )}

                        <section className="bg-card border-border space-y-3 rounded-2xl border p-4 shadow-xs">
                            <div className="grid gap-3 sm:grid-cols-2 lg:grid-cols-5">
                                <div className="space-y-1">
                                    <Label htmlFor="pg-cari" className="text-xs">
                                        Cari Nomor / Penerima
                                    </Label>
                                    <InputCari id="pg-cari" value={cari} onChange={setCari} placeholder="Cari nomor KKL atau uraian..." />
                                </div>

                                <div className="space-y-1">
                                    <Label htmlFor="pg-jenis" className="text-xs">
                                        Jenis Pengeluaran
                                    </Label>
                                    <Select value={jenis} onValueChange={setJenis}>
                                        <SelectTrigger id="pg-jenis" className="h-9">
                                            <SelectValue placeholder="Semua Jenis" />
                                        </SelectTrigger>
                                        <SelectContent>
                                            <SelectItem value="semua">Semua Jenis</SelectItem>
                                            <SelectItem value="penyaluran_bantuan">Penyaluran Bantuan</SelectItem>
                                            <SelectItem value="operasional">Operasional Amil</SelectItem>
                                            <SelectItem value="aset">Belanja Aset</SelectItem>
                                            <SelectItem value="non_permohonan">Non-Permohonan</SelectItem>
                                            <SelectItem value="mutasi_kas_bank">Mutasi Kas / Bank</SelectItem>
                                        </SelectContent>
                                    </Select>
                                </div>

                                <div className="space-y-1">
                                    <Label htmlFor="pg-status" className="text-xs">
                                        Status
                                    </Label>
                                    <Select value={status} onValueChange={setStatus}>
                                        <SelectTrigger id="pg-status" className="h-9">
                                            <SelectValue placeholder="Semua Status" />
                                        </SelectTrigger>
                                        <SelectContent>
                                            <SelectItem value="semua">Semua Status</SelectItem>
                                            <SelectItem value="draft">Draft</SelectItem>
                                            <SelectItem value="menunggu_persetujuan">Menunggu Persetujuan</SelectItem>
                                            <SelectItem value="final">Final</SelectItem>
                                            <SelectItem value="batal">Dibatalkan</SelectItem>
                                        </SelectContent>
                                    </Select>
                                </div>

                                <div className="space-y-1">
                                    <Label htmlFor="pg-tgl-awal" className="text-xs">
                                        Tanggal Awal
                                    </Label>
                                    <Input id="pg-tgl-awal" type="date" value={tanggalAwal} onChange={(e) => setTanggalAwal(e.target.value)} />
                                </div>

                                <div className="space-y-1">
                                    <Label htmlFor="pg-tgl-akhir" className="text-xs">
                                        Tanggal Akhir
                                    </Label>
                                    <Input id="pg-tgl-akhir" type="date" value={tanggalAkhir} onChange={(e) => setTanggalAkhir(e.target.value)} />
                                </div>
                            </div>

                            <div className="flex flex-wrap justify-end gap-2">
                                <Button type="button" variant="outline" size="sm" className="h-9 gap-1.5" onClick={resetFilter}>
                                    <RotateCcw className="h-3.5 w-3.5" aria-hidden="true" />
                                    <span>Reset</span>
                                </Button>
                                <Button type="button" size="sm" className="h-9" onClick={terapkanFilter}>
                                    Terapkan Filter
                                </Button>
                            </div>
                        </section>

                        <section className="bg-card border-border rounded-2xl border p-4 shadow-xs">
                            {pengeluaran_list.length === 0 ? (
                                <EmptyState
                                    title="Belum ada catatan pengeluaran kas"
                                    description="Catat belanja operasional amil, pengadaan aset, pengeluaran non-permohonan, atau mutasi kas dan bank."
                                    actionLabel={akses.boleh_kelola ? 'Catat Pengeluaran Kas' : undefined}
                                    actionHref={akses.boleh_kelola ? '/pkp/keuangan/pengeluaran/buat' : undefined}
                                />
                            ) : (
                                <>
                                    <div className="border-border hidden overflow-x-auto rounded-xl border md:block">
                                        <table className="w-full border-collapse text-sm">
                                            <thead>
                                                <tr className="border-border bg-surface-subtle text-muted-foreground border-b text-left text-[11px] font-semibold tracking-[0.04em] uppercase">
                                                    <th className="px-3 py-3">Tanggal &amp; Nomor</th>
                                                    <th className="px-3 py-3">Jenis</th>
                                                    <th className="px-3 py-3">Penerima &amp; Uraian</th>
                                                    <th className="px-3 py-3">Metode &amp; Pos RKAT</th>
                                                    <th className="px-3 py-3 text-right">Jumlah</th>
                                                    <th className="px-3 py-3">Status</th>
                                                    <th className="px-3 py-3 text-right">Aksi</th>
                                                </tr>
                                            </thead>
                                            <tbody className="divide-border divide-y">
                                                {pengeluaran_list.map((p) => (
                                                    <tr key={p.id} className="hover:bg-surface-subtle">
                                                        <td className="px-3 py-2.5">
                                                            <p className="text-foreground font-mono text-xs font-medium">{p.nomor ?? 'DRAFT'}</p>
                                                            <p className="text-muted-foreground text-xs tabular-nums">{p.tanggal_label}</p>
                                                        </td>
                                                        <td className="px-3 py-2.5 text-xs">
                                                            <span className="text-foreground font-medium">{LABEL_JENIS[p.jenis] ?? p.jenis}</span>
                                                            <span className="text-muted-foreground block">{p.dana_kelompok}</span>
                                                            {p.urutan_tambahan !== null && p.urutan_tambahan !== undefined && (
                                                                <StatusBadge
                                                                    status="info"
                                                                    label={`Tambahan ke-${p.urutan_tambahan}`}
                                                                    className="mt-1"
                                                                />
                                                            )}
                                                        </td>
                                                        <td className="px-3 py-2.5">
                                                            <p className="text-foreground font-medium">{p.penerima}</p>
                                                            <p className="text-muted-foreground line-clamp-1 text-xs">{p.uraian}</p>
                                                            {p.permohonan_id && p.permohonan_nomor && (
                                                                <Link
                                                                    href={`/distribusi/permohonan/${p.permohonan_id}`}
                                                                    className="text-primary font-mono text-[11px] hover:underline"
                                                                >
                                                                    Permohonan: {p.permohonan_nomor}
                                                                </Link>
                                                            )}
                                                        </td>
                                                        <td className="text-muted-foreground px-3 py-2.5 text-xs">
                                                            <p>{p.metode_bayar}</p>
                                                            {p.pos_anggaran && <p className="font-mono text-[11px]">Pos RKAT: {p.pos_anggaran}</p>}
                                                        </td>
                                                        <td className="px-3 py-2.5 text-right">
                                                            <NominalRupiah nilai={p.jumlah} varian="inline" />
                                                        </td>
                                                        <td className="px-3 py-2.5">
                                                            <StatusBadge status={p.status} label={LABEL_STATUS[p.status] ?? p.status} />
                                                        </td>
                                                        <td className="px-3 py-2.5 text-right">
                                                            <div className="inline-flex items-center gap-1">
                                                                <Button asChild variant="outline" size="sm" className="h-8 gap-1 px-2.5 text-xs">
                                                                    <Link href={`/pkp/keuangan/pengeluaran/${p.id}`}>
                                                                        <Eye className="h-3.5 w-3.5" aria-hidden="true" />
                                                                        <span>Detail</span>
                                                                    </Link>
                                                                </Button>
                                                                <Button asChild variant="ghost" size="sm" className="h-8 px-2" aria-label="Cetak kwitansi">
                                                                    <a href={`/pkp/keuangan/pengeluaran/${p.id}/kwitansi`} target="_blank" rel="noreferrer">
                                                                        <FileText className="h-3.5 w-3.5" aria-hidden="true" />
                                                                    </a>
                                                                </Button>
                                                            </div>
                                                        </td>
                                                    </tr>
                                                ))}
                                            </tbody>
                                        </table>
                                    </div>

                                    <div className="space-y-2.5 md:hidden">
                                        {pengeluaran_list.map((p) => (
                                            <article key={p.id} className="border-border bg-card space-y-2 rounded-xl border p-3.5">
                                                <div className="flex items-start justify-between gap-2">
                                                    <div>
                                                        <p className="text-muted-foreground font-mono text-xs">
                                                            {p.nomor ?? 'DRAFT'} · {p.tanggal_label}
                                                        </p>
                                                        <h3 className="text-foreground text-sm font-semibold">{p.penerima}</h3>
                                                    </div>
                                                    <StatusBadge status={p.status} label={LABEL_STATUS[p.status] ?? p.status} />
                                                </div>
                                                <p className="text-muted-foreground text-xs">{p.uraian}</p>
                                                <div className="flex items-center justify-between pt-1">
                                                    <NominalRupiah nilai={p.jumlah} varian="inline" />
                                                    <Button asChild variant="outline" className="min-h-11 gap-1.5 text-xs">
                                                        <Link href={`/pkp/keuangan/pengeluaran/${p.id}`}>Lihat Detail</Link>
                                                    </Button>
                                                </div>
                                            </article>
                                        ))}
                                    </div>
                                </>
                            )}
                        </section>
                    </TabsContent>

                    <TabsContent value="pengembalian" className="mt-4 space-y-4">
                        <div className="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
                            <div className="bg-card border-border rounded-2xl border p-4 shadow-xs">
                                <p className="text-muted-foreground text-xs font-medium">Menunggu Pengembalian</p>
                                <p className="text-warning mt-1 text-2xl font-semibold tabular-nums">
                                    {ringkasan.total_menunggu_pengembalian ?? antrean_pengembalian.length}
                                </p>
                                <p className="text-muted-foreground mt-1 text-xs">Realisasi kurang dari dana diserahkan</p>
                            </div>
                            <div className="bg-card border-border rounded-2xl border p-4 shadow-xs">
                                <p className="text-muted-foreground text-xs font-medium">Nominal Sisa Menunggu</p>
                                <div className="mt-1">
                                    <NominalRupiah nilai={ringkasan.nominal_menunggu_pengembalian ?? 0} varian="kpi" />
                                </div>
                                <p className="text-muted-foreground mt-1 text-xs">Wajib disetor tunai penuh sekaligus</p>
                            </div>
                            <div className="bg-card border-border rounded-2xl border p-4 shadow-xs">
                                <p className="text-muted-foreground text-xs font-medium">Pengembalian Selesai</p>
                                <p className="text-success mt-1 text-2xl font-semibold tabular-nums">
                                    {ringkasan.total_pengembalian_final ?? 0}
                                </p>
                                <p className="text-muted-foreground mt-1 text-xs">Tanda terima telah diterbitkan</p>
                            </div>
                            <div className="bg-card border-border rounded-2xl border p-4 shadow-xs">
                                <p className="text-muted-foreground text-xs font-medium">Total Sisa Diterima Tunai</p>
                                <div className="mt-1">
                                    <NominalRupiah nilai={ringkasan.nominal_pengembalian_final ?? 0} varian="kpi" />
                                </div>
                                <p className="text-muted-foreground mt-1 text-xs">Otomatis masuk BKU Kas Masuk</p>
                            </div>
                        </div>

                        <section className="bg-card border-border space-y-3 rounded-2xl border p-4 shadow-xs">
                            <div>
                                <h2 className="text-foreground text-sm font-semibold">
                                    Antrean Pengembalian Sisa Dana ({antrean_pengembalian.length})
                                </h2>
                                <p className="text-muted-foreground text-xs">
                                    Permohonan bantuan yang realisasinya lebih kecil dari uang yang diserahkan Keuangan. Saat uang fisik diterima, catat penerimaan tunai di sini untuk menerbitkan Tanda Terima PDF dan memperbarui BKU Kas Masuk.
                                </p>
                            </div>

                            {antrean_pengembalian.length === 0 ? (
                                <EmptyState
                                    title="Tidak ada sisa dana menunggu pengembalian"
                                    description="Seluruh permohonan bantuan dengan selisih kurang sudah selesai dikembalikan ke Kas Tunai."
                                />
                            ) : (
                                <>
                                    <div className="border-border hidden overflow-x-auto rounded-xl border md:block">
                                        <table className="w-full border-collapse text-sm">
                                            <thead>
                                                <tr className="border-border bg-surface-subtle text-muted-foreground border-b text-left text-[11px] font-semibold tracking-[0.04em] uppercase">
                                                    <th className="px-3 py-2.5">Permohonan</th>
                                                    <th className="px-3 py-2.5">Penerima Manfaat &amp; Program</th>
                                                    <th className="px-3 py-2.5 text-right">Diserahkan</th>
                                                    <th className="px-3 py-2.5 text-right">Realisasi</th>
                                                    <th className="px-3 py-2.5 text-right">Sisa Tunai</th>
                                                    <th className="px-3 py-2.5 text-right">Aksi</th>
                                                </tr>
                                            </thead>
                                            <tbody className="divide-border divide-y">
                                                {antrean_pengembalian.map((item) => (
                                                    <tr key={item.permohonan_id} className="hover:bg-surface-subtle">
                                                        <td className="px-3 py-2.5">
                                                            <Link
                                                                href={`/distribusi/permohonan/${item.permohonan_id}`}
                                                                className="text-primary font-mono text-xs font-medium hover:underline"
                                                            >
                                                                {item.nomor}
                                                            </Link>
                                                            <p className="text-muted-foreground text-xs tabular-nums">
                                                                Cair {item.tanggal_realisasi}
                                                            </p>
                                                        </td>
                                                        <td className="px-3 py-2.5 text-xs">
                                                            <p className="text-foreground font-medium">{item.mustahik}</p>
                                                            <p className="text-muted-foreground">
                                                                {item.program} · {item.sumber_dana}
                                                            </p>
                                                        </td>
                                                        <td className="text-muted-foreground px-3 py-2.5 text-right text-xs tabular-nums">
                                                            {formatRupiah(item.total_diserahkan)}
                                                        </td>
                                                        <td className="text-muted-foreground px-3 py-2.5 text-right text-xs tabular-nums">
                                                            {formatRupiah(item.nominal_realisasi)}
                                                        </td>
                                                        <td className="px-3 py-2.5 text-right">
                                                            <NominalRupiah nilai={item.sisa_dana_nominal} varian="inline" />
                                                        </td>
                                                        <td className="px-3 py-2.5 text-right">
                                                            {akses.boleh_kelola ? (
                                                                <Button
                                                                    type="button"
                                                                    size="sm"
                                                                    className="h-8 gap-1.5 text-xs"
                                                                    onClick={() => bukaDialogPengembalian(item)}
                                                                >
                                                                    <CheckCircle2 className="h-3.5 w-3.5" aria-hidden="true" />
                                                                    <span>Terima &amp; Finalkan Sisa Dana</span>
                                                                </Button>
                                                            ) : (
                                                                <Button asChild variant="outline" size="sm" className="h-8 text-xs">
                                                                    <Link href={`/distribusi/permohonan/${item.permohonan_id}`}>Lihat Permohonan</Link>
                                                                </Button>
                                                            )}
                                                        </td>
                                                    </tr>
                                                ))}
                                            </tbody>
                                        </table>
                                    </div>

                                    <div className="space-y-2.5 md:hidden">
                                        {antrean_pengembalian.map((item) => (
                                            <article
                                                key={item.permohonan_id}
                                                className="border-border bg-surface-subtle/50 space-y-2 rounded-xl border p-3.5"
                                            >
                                                <div className="flex items-start justify-between gap-2">
                                                    <div>
                                                        <Link
                                                            href={`/distribusi/permohonan/${item.permohonan_id}`}
                                                            className="text-primary font-mono text-xs font-medium hover:underline"
                                                        >
                                                            {item.nomor}
                                                        </Link>
                                                        <h3 className="text-foreground text-sm font-semibold">{item.mustahik}</h3>
                                                    </div>
                                                    <span className="text-muted-foreground text-xs tabular-nums">Cair {item.tanggal_realisasi}</span>
                                                </div>
                                                <p className="text-muted-foreground text-xs">
                                                    Diserahkan {formatRupiah(item.total_diserahkan)} · Realisasi {formatRupiah(item.nominal_realisasi)}
                                                </p>
                                                <div className="flex flex-wrap items-center justify-between gap-2 pt-1">
                                                    <NominalRupiah nilai={item.sisa_dana_nominal} varian="inline" />
                                                    {akses.boleh_kelola && (
                                                        <Button
                                                            type="button"
                                                            className="min-h-11 gap-1.5 text-xs"
                                                            onClick={() => bukaDialogPengembalian(item)}
                                                        >
                                                            <CheckCircle2 className="h-4 w-4" aria-hidden="true" />
                                                            <span>Terima &amp; Finalkan</span>
                                                        </Button>
                                                    )}
                                                </div>
                                            </article>
                                        ))}
                                    </div>
                                </>
                            )}
                        </section>

                        <section className="bg-card border-border space-y-3 rounded-2xl border p-4 shadow-xs">
                            <h2 className="text-foreground text-sm font-semibold">
                                Riwayat Pengembalian Sisa Dana ({pengembalian_list.length})
                            </h2>

                            {pengembalian_list.length === 0 ? (
                                <EmptyState
                                    title="Belum ada riwayat pengembalian sisa dana"
                                    description="Catatan pengembalian sisa dana yang diterima Bagian Keuangan akan tampil di sini."
                                />
                            ) : (
                                <>
                                    <div className="border-border hidden overflow-x-auto rounded-xl border md:block">
                                        <table className="w-full border-collapse text-sm">
                                            <thead>
                                                <tr className="border-border bg-surface-subtle text-muted-foreground border-b text-left text-[11px] font-semibold tracking-[0.04em] uppercase">
                                                    <th className="px-3 py-3">Tanggal &amp; Nomor</th>
                                                    <th className="px-3 py-3">Permohonan &amp; Mustahik</th>
                                                    <th className="px-3 py-3">Penyetor &amp; Keterangan</th>
                                                    <th className="px-3 py-3 text-right">Jumlah Tunai</th>
                                                    <th className="px-3 py-3">Status</th>
                                                    <th className="px-3 py-3 text-right">Aksi</th>
                                                </tr>
                                            </thead>
                                            <tbody className="divide-border divide-y">
                                                {pengembalian_list.map((pg) => (
                                                    <tr key={pg.id} className="hover:bg-surface-subtle">
                                                        <td className="px-3 py-2.5">
                                                            <p className="text-foreground font-mono text-xs font-medium">{pg.nomor ?? '-'}</p>
                                                            <p className="text-muted-foreground text-xs tabular-nums">{pg.tanggal_label}</p>
                                                        </td>
                                                        <td className="px-3 py-2.5 text-xs">
                                                            <Link
                                                                href={`/distribusi/permohonan/${pg.permohonan_id}`}
                                                                className="text-primary font-mono font-medium hover:underline"
                                                            >
                                                                {pg.permohonan_nomor}
                                                            </Link>
                                                            <p className="text-foreground font-medium">{pg.mustahik}</p>
                                                            <p className="text-muted-foreground">{pg.dana_kelompok}</p>
                                                        </td>
                                                        <td className="px-3 py-2.5 text-xs">
                                                            <p className="text-foreground font-medium">Penyetor: {pg.penyetor}</p>
                                                            <p className="text-muted-foreground line-clamp-1">{pg.keterangan}</p>
                                                            <p className="text-muted-foreground">Diterima: {pg.diterima_oleh}</p>
                                                            {pg.alasan_batal && (
                                                                <p className="text-destructive">Batal: {pg.alasan_batal}</p>
                                                            )}
                                                        </td>
                                                        <td className="px-3 py-2.5 text-right">
                                                            <NominalRupiah nilai={pg.jumlah} varian="inline" />
                                                        </td>
                                                        <td className="px-3 py-2.5">
                                                            <StatusBadge status={pg.status} label={LABEL_STATUS[pg.status] ?? pg.status} />
                                                        </td>
                                                        <td className="px-3 py-2.5 text-right">
                                                            <div className="inline-flex items-center gap-1">
                                                                <Button
                                                                    type="button"
                                                                    variant="outline"
                                                                    size="sm"
                                                                    className="h-8 gap-1 px-2.5 text-xs"
                                                                    onClick={() => setPratinjauPdfPengembalian(pg)}
                                                                >
                                                                    <FileText className="h-3.5 w-3.5" aria-hidden="true" />
                                                                    <span>Tanda Terima</span>
                                                                </Button>
                                                                {pg.url_bukti && (
                                                                    <Button
                                                                        asChild
                                                                        variant="ghost"
                                                                        size="sm"
                                                                        className="h-8 px-2"
                                                                        aria-label={`Unduh bukti ${pg.nama_bukti ?? ''}`}
                                                                    >
                                                                        <a href={pg.url_bukti}>
                                                                            <FileDown className="h-3.5 w-3.5" aria-hidden="true" />
                                                                        </a>
                                                                    </Button>
                                                                )}
                                                                {pg.status === 'final' && akses.boleh_setujui && (
                                                                    <Button
                                                                        type="button"
                                                                        variant="ghost"
                                                                        size="sm"
                                                                        className="text-destructive hover:bg-destructive-soft h-8 px-2"
                                                                        aria-label={`Batalkan pengembalian ${pg.nomor ?? ''}`}
                                                                        onClick={() => {
                                                                            setAlasanBatalPengembalian('');
                                                                            setGalatBatalPengembalian(null);
                                                                            setItemBatalPengembalian(pg);
                                                                        }}
                                                                    >
                                                                        <Ban className="h-3.5 w-3.5" aria-hidden="true" />
                                                                    </Button>
                                                                )}
                                                            </div>
                                                        </td>
                                                    </tr>
                                                ))}
                                            </tbody>
                                        </table>
                                    </div>

                                    <div className="space-y-2.5 md:hidden">
                                        {pengembalian_list.map((pg) => (
                                            <article key={pg.id} className="border-border bg-card space-y-2 rounded-xl border p-3.5">
                                                <div className="flex items-start justify-between gap-2">
                                                    <div>
                                                        <p className="text-muted-foreground font-mono text-xs">
                                                            {pg.nomor ?? '-'} · {pg.tanggal_label}
                                                        </p>
                                                        <h3 className="text-foreground text-sm font-semibold">{pg.mustahik}</h3>
                                                    </div>
                                                    <StatusBadge status={pg.status} label={LABEL_STATUS[pg.status] ?? pg.status} />
                                                </div>
                                                <p className="text-muted-foreground text-xs">
                                                    Permohonan {pg.permohonan_nomor} · Penyetor: {pg.penyetor}
                                                </p>
                                                <div className="flex flex-wrap items-center justify-between gap-2 pt-1">
                                                    <NominalRupiah nilai={pg.jumlah} varian="inline" />
                                                    <div className="flex flex-wrap gap-2">
                                                        <Button
                                                            type="button"
                                                            variant="outline"
                                                            className="min-h-11 gap-1.5 text-xs"
                                                            onClick={() => setPratinjauPdfPengembalian(pg)}
                                                        >
                                                            <FileText className="h-4 w-4" aria-hidden="true" />
                                                            <span>Tanda Terima</span>
                                                        </Button>
                                                        {pg.status === 'final' && akses.boleh_setujui && (
                                                            <Button
                                                                type="button"
                                                                variant="outline"
                                                                className="text-destructive border-destructive/30 hover:bg-destructive-soft min-h-11 gap-1.5 text-xs"
                                                                onClick={() => {
                                                                    setAlasanBatalPengembalian('');
                                                                    setGalatBatalPengembalian(null);
                                                                    setItemBatalPengembalian(pg);
                                                                }}
                                                            >
                                                                <Ban className="h-4 w-4" aria-hidden="true" />
                                                                <span>Batalkan</span>
                                                            </Button>
                                                        )}
                                                    </div>
                                                </div>
                                            </article>
                                        ))}
                                    </div>
                                </>
                            )}
                        </section>
                    </TabsContent>
                </Tabs>
            </div>

            <Dialog open={itemCatatPengembalian !== null} onOpenChange={(o) => !o && setItemCatatPengembalian(null)}>
                <DialogContent>
                    <DialogHeader>
                        <DialogTitle>Terima &amp; Finalkan Pengembalian Sisa Dana</DialogTitle>
                        <DialogDescription>
                            Pengembalian sisa dana wajib disetor penuh sekaligus secara tunai ke Kas Tunai Bendahara. Setelah disimpan, bukti tanda terima terbit dan BKU Kas Masuk langsung diperbarui.
                        </DialogDescription>
                    </DialogHeader>

                    {itemCatatPengembalian && (
                        <form onSubmit={kirimCatatPengembalian} className="space-y-4">
                            <div className="border-border bg-surface-subtle space-y-1 rounded-xl border p-3.5 text-xs">
                                <div className="flex items-center justify-between gap-2">
                                    <span className="text-muted-foreground">Permohonan</span>
                                    <span className="text-foreground font-mono font-semibold">{itemCatatPengembalian.nomor}</span>
                                </div>
                                <div className="flex items-center justify-between gap-2">
                                    <span className="text-muted-foreground">Penerima Manfaat</span>
                                    <span className="text-foreground font-medium">{itemCatatPengembalian.mustahik}</span>
                                </div>
                                <div className="flex items-center justify-between gap-2">
                                    <span className="text-muted-foreground">Nominal Sisa Tunai (Penuh)</span>
                                    <span className="text-foreground text-sm font-semibold tabular-nums">
                                        {formatRupiah(itemCatatPengembalian.sisa_dana_nominal)}
                                    </span>
                                </div>
                                <div className="flex items-center justify-between gap-2">
                                    <span className="text-muted-foreground">Kas Tujuan &amp; Metode</span>
                                    <span className="text-foreground font-medium">Tunai (Kas Tunai Bendahara)</span>
                                </div>
                            </div>

                            <div className="grid gap-3 sm:grid-cols-2">
                                <div className="space-y-1.5">
                                    <Label htmlFor="pgb-tanggal">Tanggal Terima Tunai</Label>
                                    <Input
                                        id="pgb-tanggal"
                                        type="date"
                                        required
                                        value={formPengembalian.data.tanggal}
                                        onChange={(e) => formPengembalian.setData('tanggal', e.target.value)}
                                        className="h-9"
                                    />
                                    {formPengembalian.errors.tanggal && (
                                        <p className="text-destructive text-xs">{formPengembalian.errors.tanggal}</p>
                                    )}
                                </div>

                                <div className="space-y-1.5">
                                    <Label htmlFor="pgb-penyetor">Nama Penyetor</Label>
                                    <Input
                                        id="pgb-penyetor"
                                        required
                                        maxLength={160}
                                        value={formPengembalian.data.penyetor}
                                        onChange={(e) => formPengembalian.setData('penyetor', e.target.value)}
                                        className="h-9"
                                    />
                                    {formPengembalian.errors.penyetor && (
                                        <p className="text-destructive text-xs">{formPengembalian.errors.penyetor}</p>
                                    )}
                                </div>
                            </div>

                            <div className="space-y-1.5">
                                <Label htmlFor="pgb-keterangan">Keterangan</Label>
                                <Input
                                    id="pgb-keterangan"
                                    value={formPengembalian.data.keterangan}
                                    onChange={(e) => formPengembalian.setData('keterangan', e.target.value)}
                                    className="h-9"
                                />
                            </div>

                            <div className="space-y-1.5">
                                <Label htmlFor="pgb-catatan">Catatan Tambahan (Opsional)</Label>
                                <Input
                                    id="pgb-catatan"
                                    value={formPengembalian.data.catatan}
                                    onChange={(e) => formPengembalian.setData('catatan', e.target.value)}
                                    placeholder="Opsional..."
                                    className="h-9"
                                />
                            </div>

                            <UnggahBerkas
                                label="Lampiran Bukti Setoran (Opsional)"
                                accept=".pdf,.jpg,.jpeg,.png"
                                maxSizeMb={10}
                                value={formPengembalian.data.berkas_bukti}
                                onChange={(f) => formPengembalian.setData('berkas_bukti', f)}
                                error={formPengembalian.errors.berkas_bukti}
                            />

                            {formPengembalian.errors.permohonan_id && (
                                <p className="text-destructive text-xs">{formPengembalian.errors.permohonan_id}</p>
                            )}

                            <DialogFooter>
                                <Button type="button" variant="outline" onClick={() => setItemCatatPengembalian(null)}>
                                    Batal
                                </Button>
                                <Button type="submit" disabled={formPengembalian.processing}>
                                    {formPengembalian.processing ? 'Menyimpan...' : 'Terima & Finalkan'}
                                </Button>
                            </DialogFooter>
                        </form>
                    )}
                </DialogContent>
            </Dialog>

            <PratinjauPdfModal
                terbuka={pratinjauPdfPengembalian !== null}
                onTutup={() => setPratinjauPdfPengembalian(null)}
                judul={`Tanda Terima Pengembalian ${pratinjauPdfPengembalian?.nomor ?? ''}`}
                urlLihat={pratinjauPdfPengembalian?.url_tanda_terima ?? ''}
                urlUnduh={pratinjauPdfPengembalian ? `${pratinjauPdfPengembalian.url_tanda_terima}?unduh=1` : ''}
            />

            <AlertDialog open={itemBatalPengembalian !== null} onOpenChange={(o) => !o && setItemBatalPengembalian(null)}>
                <AlertDialogContent>
                    <AlertDialogHeader>
                        <AlertDialogTitle>Batalkan Catatan Pengembalian Sisa Dana?</AlertDialogTitle>
                        <AlertDialogDescription>
                            Status catatan pengembalian {itemBatalPengembalian?.nomor} akan diubah menjadi Dibatalkan, dikeluarkan dari BKU Kas Masuk, dan permohonan kembali menunggu pengembalian sisa dana.
                        </AlertDialogDescription>
                    </AlertDialogHeader>

                    <div className="space-y-1.5">
                        <Label htmlFor="alasan-batal-pgb">Alasan Pembatalan (wajib)</Label>
                        <Input
                            id="alasan-batal-pgb"
                            value={alasanBatalPengembalian}
                            onChange={(e) => setAlasanBatalPengembalian(e.target.value)}
                            placeholder="Minimal 5 karakter"
                        />
                        {galatBatalPengembalian && <p className="text-destructive text-xs">{galatBatalPengembalian}</p>}
                    </div>

                    <AlertDialogFooter>
                        <AlertDialogCancel disabled={prosesBatalPengembalian}>Tutup</AlertDialogCancel>
                        <AlertDialogAction
                            disabled={prosesBatalPengembalian}
                            onClick={(e) => {
                                e.preventDefault();
                                konfirmasiBatalPengembalian();
                            }}
                        >
                            {prosesBatalPengembalian ? 'Memproses...' : 'Ya, Batalkan'}
                        </AlertDialogAction>
                    </AlertDialogFooter>
                </AlertDialogContent>
            </AlertDialog>
        </AppLayout>
    );
}
