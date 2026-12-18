import {
    EmptyState,
    InputCari,
    InputRupiah,
    NominalRupiah,
    PageHeader,
    PratinjauPdfModal,
    StatusBadge,
} from '@/components/app';
import { Alert, AlertDescription } from '@/components/ui/alert';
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
import { Checkbox } from '@/components/ui/checkbox';
import { Dialog, DialogContent, DialogDescription, DialogFooter, DialogHeader, DialogTitle } from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';
import { DataTable, type DataTableColumn } from '@/components/ui/table';
import { Tabs, TabsContent, TabsList, TabsTrigger } from '@/components/ui/tabs';
import { useDebouncedSearch } from '@/hooks/use-debounce';
import AppLayout from '@/layouts/app-layout';
import { formatAngka, formatRupiah } from '@/lib/format';
import { type BreadcrumbItem, type SharedData } from '@/types';
import { Head, Link, router, useForm, usePage } from '@inertiajs/react';
import {
    AlertCircle,
    Eye,
    FileSpreadsheet,
    FileText,
    Loader2,
    Pencil,
    Plus,
    Power,
    QrCode,
    RotateCcw,
    TrendingDown,
    X,
} from 'lucide-react';
import * as React from 'react';

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'SDM, Administrasi & Umum', href: '/umum' },
    { title: 'Daftar Aset', href: '/umum/aset' },
];

interface AsetBaris {
    id: number;
    uuid: string;
    nomor_aset: string;
    nama: string;
    merk_tipe: string | null;
    kategori_aset_id: number;
    kategori_kode: string;
    kategori: string;
    kondisi_id: number;
    kondisi_kode: string;
    kondisi: string;
    bidang_id: number | null;
    bidang: string | null;
    lokasi: string;
    penanggung_jawab: string | null;
    tanggal_perolehan: string | null;
    tanggal_perolehan_label: string;
    tahun_perolehan: number | null;
    nilai_perolehan: number;
    umur_ekonomis_bulan: number;
    nilai_residu: number;
    akumulasi_penyusutan: number;
    jumlah_periode_susut: number;
    nilai_buku: number;
    status: string;
    hapus_buku_status: string | null;
}

interface KategoriItem {
    id: number;
    kode: string;
    nama: string;
    umur_ekonomis_bulan: number;
    nilai_residu_persen: number;
    aktif: boolean;
}

interface KondisiItem {
    id: number;
    kode: string;
    nama: string;
    urutan: number;
    aktif: boolean;
}

interface BidangItem {
    id: number;
    kode: string;
    nama: string;
}

interface PenggunaItem {
    id: number;
    nama: string;
}

interface Props {
    aset_list: AsetBaris[];
    ringkasan: {
        total_aktif: number;
        total_nilai_perolehan: number;
        total_akumulasi: number;
        total_nilai_buku: number;
        menunggu_hapus_buku: number;
    };
    filter: {
        q: string;
        kategori_aset_id: string;
        kondisi_id: string;
        bidang_id: string;
        status: string;
        hapus_buku_status: string;
    };
    kategori_list: KategoriItem[];
    kondisi_list: KondisiItem[];
    bidang_list: BidangItem[];
    pengguna_list: PenggunaItem[];
    sumber_perolehan_opsi: string[];
    akses: {
        boleh_kelola_aset: boolean;
        boleh_setujui_hapus_buku: boolean;
        boleh_jalankan_penyusutan: boolean;
    };
}

function variantKondisi(kode: string): 'aktif' | 'warning' | 'danger' | 'draft' {
    const k = kode.toUpperCase();
    if (k.includes('BERAT')) return 'danger';
    if (k.includes('RINGAN')) return 'warning';
    if (k.includes('BAIK')) return 'aktif';
    return 'draft';
}

export default function AsetIndex({
    aset_list,
    ringkasan,
    filter,
    kategori_list,
    kondisi_list,
    bidang_list,
    pengguna_list,
    sumber_perolehan_opsi,
    akses,
}: Props) {
    const penyusutanAktif = Boolean(usePage<SharedData>().props.fitur?.penyusutan_aset);
    const [tabAktif, setTabAktif] = React.useState<'inventaris' | 'master'>('inventaris');
    const [cari, setCari] = React.useState(filter.q);
    const [sedangMemuat, setSedangMemuat] = React.useState(false);
    const [terpilihIds, setTerpilihIds] = React.useState<number[]>([]);

    const [dialogTambahTerbuka, setDialogTambahTerbuka] = React.useState(false);
    const [pratinjauStiker, setPratinjauStiker] = React.useState<{
        terbuka: boolean;
        judul: string;
        subjudul: string;
        url: string;
    }>({ terbuka: false, judul: '', subjudul: '', url: '' });

    const [dialogKategoriTerbuka, setDialogKategoriTerbuka] = React.useState(false);
    const [dialogKondisiTerbuka, setDialogKondisiTerbuka] = React.useState(false);
    const [targetToggleKategori, setTargetToggleKategori] = React.useState<KategoriItem | null>(null);
    const [targetToggleKondisi, setTargetToggleKondisi] = React.useState<KondisiItem | null>(null);

    const kategoriAktif = React.useMemo(() => kategori_list.filter((k) => k.aktif), [kategori_list]);
    const kondisiAktif = React.useMemo(() => kondisi_list.filter((k) => k.aktif), [kondisi_list]);

    React.useEffect(() => {
        setTerpilihIds((lama) => lama.filter((id) => aset_list.some((a) => a.id === id)));
    }, [aset_list]);

    const jalankanFilter = (tambahan: Partial<Props['filter']> = {}) => {
        const gabungan = { ...filter, ...tambahan };
        setSedangMemuat(true);
        router.get(
            route('umum.aset.index'),
            {
                q: gabungan.q || undefined,
                kategori_aset_id: gabungan.kategori_aset_id || undefined,
                kondisi_id: gabungan.kondisi_id || undefined,
                bidang_id: gabungan.bidang_id || undefined,
                status: gabungan.status || undefined,
                hapus_buku_status: gabungan.hapus_buku_status || undefined,
            },
            {
                preserveState: true,
                preserveScroll: true,
                replace: true,
                onFinish: () => setSedangMemuat(false),
            },
        );
    };

    const { triggerImmediate, markSynced } = useDebouncedSearch({
        value: cari,
        serverValue: filter.q,
        onSearch: (nilai) => jalankanFilter({ q: nilai }),
    });

    const resetFilter = () => {
        setCari('');
        markSynced('');
        jalankanFilter({
            q: '',
            kategori_aset_id: '',
            kondisi_id: '',
            bidang_id: '',
            status: '',
            hapus_buku_status: '',
        });
    };

    const chipFilterAktif = React.useMemo(() => {
        const chips: { key: keyof Props['filter']; label: string }[] = [];
        if (filter.q) chips.push({ key: 'q', label: `Cari: "${filter.q}"` });
        if (filter.kategori_aset_id) {
            const kat = kategori_list.find((k) => String(k.id) === filter.kategori_aset_id);
            chips.push({ key: 'kategori_aset_id', label: `Kategori: ${kat?.nama ?? filter.kategori_aset_id}` });
        }
        if (filter.kondisi_id) {
            const kon = kondisi_list.find((k) => String(k.id) === filter.kondisi_id);
            chips.push({ key: 'kondisi_id', label: `Kondisi: ${kon?.nama ?? filter.kondisi_id}` });
        }
        if (filter.bidang_id) {
            const bid = bidang_list.find((b) => String(b.id) === filter.bidang_id);
            chips.push({ key: 'bidang_id', label: `Bidang: ${bid?.nama ?? filter.bidang_id}` });
        }
        if (filter.status) {
            chips.push({ key: 'status', label: `Status: ${filter.status === 'aktif' ? 'Aktif' : 'Dihapusbukukan'}` });
        }
        if (filter.hapus_buku_status) {
            chips.push({ key: 'hapus_buku_status', label: `Ajuan Hapus Buku: ${filter.hapus_buku_status}` });
        }
        return chips;
    }, [filter, kategori_list, kondisi_list, bidang_list]);

    const formAset = useForm<{
        kategori_aset_id: string;
        kondisi_id: string;
        bidang_id: string;
        penanggung_jawab_id: string;
        penanggung_jawab_nama: string;
        nama: string;
        merk_tipe: string;
        nomor_seri: string;
        sumber_perolehan: string;
        tanggal_perolehan: string;
        nilai_perolehan: number;
        lokasi: string;
        keterangan: string;
        foto: File | null;
        bukti: File | null;
    }>({
        kategori_aset_id: '',
        kondisi_id: '',
        bidang_id: '',
        penanggung_jawab_id: '',
        penanggung_jawab_nama: '',
        nama: '',
        merk_tipe: '',
        nomor_seri: '',
        sumber_perolehan: '',
        tanggal_perolehan: new Date().toISOString().slice(0, 10),
        nilai_perolehan: 0,
        lokasi: '',
        keterangan: '',
        foto: null,
        bukti: null,
    });

    const kategoriTerpilih = React.useMemo(
        () => kategori_list.find((k) => String(k.id) === formAset.data.kategori_aset_id) ?? null,
        [kategori_list, formAset.data.kategori_aset_id],
    );

    const bukaDialogTambahAset = () => {
        formAset.clearErrors();
        formAset.setData({
            kategori_aset_id: kategoriAktif[0] ? String(kategoriAktif[0].id) : '',
            kondisi_id: kondisiAktif[0] ? String(kondisiAktif[0].id) : '',
            bidang_id: '',
            penanggung_jawab_id: '',
            penanggung_jawab_nama: '',
            nama: '',
            merk_tipe: '',
            nomor_seri: '',
            sumber_perolehan: sumber_perolehan_opsi[0] ?? '',
            tanggal_perolehan: new Date().toISOString().slice(0, 10),
            nilai_perolehan: 0,
            lokasi: '',
            keterangan: '',
            foto: null,
            bukti: null,
        });
        setDialogTambahTerbuka(true);
    };

    const kirimAset = (e: React.FormEvent) => {
        e.preventDefault();
        formAset.post(route('umum.aset.store'), {
            forceFormData: true,
            preserveScroll: true,
            onSuccess: () => setDialogTambahTerbuka(false),
        });
    };

    const formKategori = useForm({
        id: '',
        kode: '',
        nama: '',
        umur_ekonomis_bulan: 48,
        nilai_residu_persen: 0,
    });

    const bukaFormKategori = (k?: KategoriItem) => {
        formKategori.clearErrors();
        if (k) {
            formKategori.setData({
                id: String(k.id),
                kode: k.kode,
                nama: k.nama,
                umur_ekonomis_bulan: k.umur_ekonomis_bulan,
                nilai_residu_persen: k.nilai_residu_persen,
            });
        } else {
            formKategori.setData({
                id: '',
                kode: '',
                nama: '',
                umur_ekonomis_bulan: 48,
                nilai_residu_persen: 0,
            });
        }
        setDialogKategoriTerbuka(true);
    };

    const kirimKategori = (e: React.FormEvent) => {
        e.preventDefault();
        formKategori.post(route('umum.aset.kategori.simpan'), {
            preserveScroll: true,
            onSuccess: () => setDialogKategoriTerbuka(false),
        });
    };

    const formKondisi = useForm({
        id: '',
        kode: '',
        nama: '',
        urutan: 1,
    });

    const bukaFormKondisi = (k?: KondisiItem) => {
        formKondisi.clearErrors();
        if (k) {
            formKondisi.setData({
                id: String(k.id),
                kode: k.kode,
                nama: k.nama,
                urutan: k.urutan,
            });
        } else {
            formKondisi.setData({
                id: '',
                kode: '',
                nama: '',
                urutan: kondisi_list.length + 1,
            });
        }
        setDialogKondisiTerbuka(true);
    };

    const kirimKondisi = (e: React.FormEvent) => {
        e.preventDefault();
        formKondisi.post(route('umum.aset.kondisi.simpan'), {
            preserveScroll: true,
            onSuccess: () => setDialogKondisiTerbuka(false),
        });
    };

    const togglePilihSemua = (dicentang: boolean) => {
        if (dicentang) {
            setTerpilihIds(aset_list.map((a) => a.id));
        } else {
            setTerpilihIds([]);
        }
    };

    const togglePilihItem = (id: number, dicentang: boolean) => {
        setTerpilihIds((lama) => {
            if (dicentang) {
                return lama.includes(id) ? lama : [...lama, id];
            }
            return lama.filter((x) => x !== id);
        });
    };

    const urlQueryFilter = React.useMemo(
        () => ({
            q: filter.q || undefined,
            kategori_aset_id: filter.kategori_aset_id || undefined,
            kondisi_id: filter.kondisi_id || undefined,
            bidang_id: filter.bidang_id || undefined,
            status: filter.status || undefined,
            hapus_buku_status: filter.hapus_buku_status || undefined,
        }),
        [filter],
    );

    const bukaStikerBatch = () => {
        const jumlahTarget = terpilihIds.length > 0 ? terpilihIds.length : aset_list.length;
        const params =
            terpilihIds.length > 0
                ? { ids: terpilihIds.join(',') }
                : urlQueryFilter;

        setPratinjauStiker({
            terbuka: true,
            judul: 'Cetak Label Stiker QR Aset (Batch A4)',
            subjudul: `Format grid 3x8 (24 stiker per lembar A4) untuk ${formatAngka(jumlahTarget)} aset`,
            url: route('umum.aset.stiker-batch-pdf', params),
        });
    };

    const bukaStikerSatuan = (aset: AsetBaris) => {
        setPratinjauStiker({
            terbuka: true,
            judul: `Stiker QR ${aset.nomor_aset}`,
            subjudul: `${aset.nama} (ukuran label 70x40 mm)`,
            url: route('umum.aset.stiker-pdf', aset.id),
        });
    };

    const semuaTercentang = aset_list.length > 0 && terpilihIds.length === aset_list.length;

    const kolomTabel: DataTableColumn<AsetBaris>[] = [
        {
            id: 'pilih',
            header: '',
            hideable: false,
            className: 'w-10',
            cell: (a) => (
                <Checkbox
                    checked={terpilihIds.includes(a.id)}
                    onCheckedChange={(v) => togglePilihItem(a.id, Boolean(v))}
                    aria-label={`Pilih aset ${a.nomor_aset}`}
                />
            ),
        },
        {
            id: 'aset',
            header: 'Nomor & Nama Aset',
            sortable: true,
            sortValue: (a) => `${a.nomor_aset} ${a.nama}`,
            cell: (a) => (
                <div className="min-w-0">
                    <Link
                        href={route('umum.aset.show', a.id)}
                        className="text-foreground hover:text-primary block font-medium hover:underline"
                    >
                        {a.nama}
                    </Link>
                    <p className="text-muted-foreground font-mono text-xs">{a.nomor_aset}</p>
                    {a.merk_tipe && <p className="text-muted-foreground text-xs">{a.merk_tipe}</p>}
                </div>
            ),
        },
        {
            id: 'kategori',
            header: 'Kategori & Kondisi',
            sortable: true,
            sortValue: (a) => a.kategori,
            cell: (a) => (
                <div className="space-y-1">
                    <p className="text-foreground text-xs font-medium">{a.kategori}</p>
                    <StatusBadge status={a.kondisi_kode} variant={variantKondisi(a.kondisi_kode)} label={a.kondisi} />
                </div>
            ),
        },
        {
            id: 'lokasi',
            header: 'Lokasi & Penanggung Jawab',
            sortable: true,
            sortValue: (a) => a.lokasi,
            cell: (a) => (
                <div className="text-xs">
                    <p className="text-foreground font-medium">{a.lokasi}</p>
                    <p className="text-muted-foreground">
                        {a.bidang ?? 'Umum'}
                        {a.penanggung_jawab ? ` · PJ: ${a.penanggung_jawab}` : ''}
                    </p>
                </div>
            ),
        },
        {
            id: 'perolehan',
            header: 'Perolehan',
            align: 'right',
            sortable: true,
            sortValue: (a) => a.nilai_perolehan,
            cell: (a) => (
                <div className="text-right tabular-nums">
                    <p className="text-foreground text-sm font-medium whitespace-nowrap">{formatRupiah(a.nilai_perolehan)}</p>
                    <p className="text-muted-foreground text-xs">{a.tanggal_perolehan_label}</p>
                </div>
            ),
        },
        {
            id: 'nilai_buku',
            header: 'Nilai Buku',
            align: 'right',
            sortable: true,
            sortValue: (a) => a.nilai_buku,
            cell: (a) => (
                <div className="text-right tabular-nums">
                    <p className="text-foreground text-sm font-semibold whitespace-nowrap">{formatRupiah(a.nilai_buku)}</p>
                    <p className="text-muted-foreground text-xs">
                        {a.umur_ekonomis_bulan === 0
                            ? 'Tidak disusutkan'
                            : `Susut ${a.jumlah_periode_susut}/${a.umur_ekonomis_bulan} bln`}
                    </p>
                </div>
            ),
        },
        {
            id: 'status',
            header: 'Status',
            sortable: true,
            sortValue: (a) => a.status,
            cell: (a) => (
                <div className="flex flex-col items-start gap-1">
                    <StatusBadge
                        status={a.status}
                        variant={a.status === 'aktif' ? 'aktif' : 'dibatalkan'}
                        label={a.status === 'aktif' ? 'Aktif' : 'Dihapusbukukan'}
                    />
                    {a.hapus_buku_status === 'menunggu' && (
                        <StatusBadge status="menunggu" variant="warning" label="Ajuan Hapus Buku" />
                    )}
                </div>
            ),
        },
        {
            id: 'aksi',
            header: 'Aksi',
            align: 'right',
            hideable: false,
            cell: (a) => (
                <div className="flex justify-end gap-1.5">
                    <Button type="button" variant="outline" size="sm" className="h-8 gap-1 px-2.5 text-xs" onClick={() => bukaStikerSatuan(a)}>
                        <QrCode className="h-3.5 w-3.5" aria-hidden="true" />
                        <span>Stiker</span>
                    </Button>
                    <Button asChild variant="outline" size="sm" className="h-8 gap-1 px-2.5 text-xs">
                        <Link href={route('umum.aset.show', a.id)}>
                            <Eye className="h-3.5 w-3.5" aria-hidden="true" />
                            <span>Detail</span>
                        </Link>
                    </Button>
                </div>
            ),
        },
    ];

    const listErrorsAset = Object.values(formAset.errors);

    return (
        <AppLayout breadcrumbs={breadcrumbs}>
            <Head title="Daftar Aset & Inventaris" />

            <div className="mx-auto flex w-full max-w-[1440px] flex-1 flex-col gap-5 p-4 sm:p-6">
                <PageHeader
                    title="Inventaris Aset Lembaga"
                    description={
                        penyusutanAktif
                            ? 'Kelola pencatatan aset, label stiker QR, verifikasi hapus buku berjenjang, dan pemantauan nilai buku.'
                            : 'Kelola pencatatan inventaris aset, label stiker QR, dan verifikasi hapus buku berjenjang.'
                    }
                    breadcrumbs={breadcrumbs}
                    actions={
                        <>
                            {penyusutanAktif && (
                                <Button asChild variant="outline" className="h-10 gap-1.5 sm:h-9">
                                    <Link href={route('umum.aset.penyusutan.index')}>
                                        <TrendingDown className="h-4 w-4" aria-hidden="true" />
                                        <span>Penyusutan &amp; Periode</span>
                                    </Link>
                                </Button>
                            )}
                            {aset_list.length > 0 && (
                                <Button type="button" variant="outline" onClick={bukaStikerBatch} className="h-10 gap-1.5 sm:h-9">
                                    <QrCode className="h-4 w-4" aria-hidden="true" />
                                    <span>
                                        {terpilihIds.length > 0
                                            ? `Cetak ${formatAngka(terpilihIds.length)} Stiker QR`
                                            : 'Cetak Stiker Batch A4'}
                                    </span>
                                </Button>
                            )}
                            {akses.boleh_kelola_aset && (
                                <Button type="button" onClick={bukaDialogTambahAset} className="h-10 gap-1.5 sm:h-9">
                                    <Plus className="h-4 w-4" aria-hidden="true" />
                                    <span>Catat Aset</span>
                                </Button>
                            )}
                        </>
                    }
                />

                <div className={`grid gap-4 ${penyusutanAktif ? 'sm:grid-cols-2 xl:grid-cols-4' : 'sm:grid-cols-3'}`}>
                    <div className="bg-card border-border min-w-0 rounded-2xl border p-4">
                        <p className="text-muted-foreground text-xs font-medium">Total Aset Aktif</p>
                        <p className="text-foreground mt-2 text-2xl font-semibold tabular-nums">{formatAngka(ringkasan.total_aktif)} unit</p>
                        <p className="text-muted-foreground mt-1 text-xs">
                            {ringkasan.menunggu_hapus_buku > 0
                                ? `${formatAngka(ringkasan.menunggu_hapus_buku)} ajuan hapus buku menunggu`
                                : 'Seluruh aset aktif terdata'}
                        </p>
                    </div>

                    <div className="bg-card border-border min-w-0 rounded-2xl border p-4">
                        <p className="text-muted-foreground text-xs font-medium">Total Nilai Perolehan Aktif</p>
                        <div className="text-foreground mt-2">
                            <NominalRupiah nilai={ringkasan.total_nilai_perolehan} varian="kpi" />
                        </div>
                        <p className="text-muted-foreground mt-1 text-xs">Harga perolehan aset berstatus aktif</p>
                    </div>

                    {penyusutanAktif ? (
                        <>
                            <div className="bg-card border-border min-w-0 rounded-2xl border p-4">
                                <p className="text-muted-foreground text-xs font-medium">Akumulasi Penyusutan Aktif</p>
                                <div className="text-foreground mt-2">
                                    <NominalRupiah nilai={ringkasan.total_akumulasi} varian="kpi" />
                                </div>
                                <p className="text-muted-foreground mt-1 text-xs">Akumulasi garis lurus berjalan</p>
                            </div>

                            <div className="bg-card border-border min-w-0 rounded-2xl border p-4">
                                <p className="text-muted-foreground text-xs font-medium">Total Nilai Buku Aktif</p>
                                <div className="text-primary mt-2">
                                    <NominalRupiah nilai={ringkasan.total_nilai_buku} varian="kpi" />
                                </div>
                                <p className="text-muted-foreground mt-1 text-xs">Nilai perolehan dikurangi akumulasi susut</p>
                            </div>
                        </>
                    ) : (
                        <div className="bg-card border-border min-w-0 rounded-2xl border p-4">
                            <p className="text-muted-foreground text-xs font-medium">Ajuan Hapus Buku Menunggu</p>
                            <p
                                className={`mt-2 text-2xl font-semibold tabular-nums ${
                                    ringkasan.menunggu_hapus_buku > 0 ? 'text-warning' : 'text-foreground'
                                }`}
                            >
                                {formatAngka(ringkasan.menunggu_hapus_buku)} ajuan
                            </p>
                            <p className="text-muted-foreground mt-1 text-xs">Menunggu keputusan pejabat berwenang</p>
                        </div>
                    )}
                </div>

                <Tabs value={tabAktif} onValueChange={(v) => setTabAktif(v as 'inventaris' | 'master')} className="space-y-4">
                    <div className="flex flex-wrap items-center justify-between gap-3">
                        <TabsList>
                            <TabsTrigger value="inventaris">Inventaris Aset ({formatAngka(aset_list.length)})</TabsTrigger>
                            {akses.boleh_kelola_aset && (
                                <TabsTrigger value="master">Kategori &amp; Kondisi Aset</TabsTrigger>
                            )}
                        </TabsList>

                        {tabAktif === 'inventaris' && (
                            <div className="flex flex-wrap items-center gap-2">
                                <Button asChild variant="outline" size="sm" className="h-10 gap-1.5 sm:h-9">
                                    <a href={route('umum.aset.ekspor-excel', urlQueryFilter)}>
                                        <FileSpreadsheet className="h-4 w-4" aria-hidden="true" />
                                        <span>Ekspor Excel</span>
                                    </a>
                                </Button>
                                <Button asChild variant="outline" size="sm" className="h-10 gap-1.5 sm:h-9">
                                    <a href={route('umum.aset.ekspor-pdf', urlQueryFilter)}>
                                        <FileText className="h-4 w-4" aria-hidden="true" />
                                        <span>Ekspor PDF</span>
                                    </a>
                                </Button>
                            </div>
                        )}
                    </div>

                    <TabsContent value="inventaris" className="space-y-4">
                        <section className="bg-card border-border space-y-3 rounded-2xl border p-4">
                            <div className="grid gap-3 md:grid-cols-2 lg:grid-cols-6">
                                <div className="lg:col-span-2">
                                    <Label htmlFor="cari-aset" className="mb-1.5 block text-xs">
                                        Cari Nomor, Nama, Merk, Seri, atau Lokasi
                                    </Label>
                                    <InputCari
                                        id="cari-aset"
                                        value={cari}
                                        onChange={setCari}
                                        onClear={() => triggerImmediate('')}
                                        onKeyDown={(e) => {
                                            if (e.key === 'Enter') {
                                                e.preventDefault();
                                                triggerImmediate();
                                            }
                                        }}
                                        placeholder="Cari AST/ELK/... atau nama barang"
                                    />
                                </div>

                                <div>
                                    <Label htmlFor="filter-kategori" className="mb-1.5 block text-xs">
                                        Kategori
                                    </Label>
                                    <Select
                                        value={filter.kategori_aset_id || 'semua'}
                                        onValueChange={(v) => jalankanFilter({ kategori_aset_id: v === 'semua' ? '' : v })}
                                    >
                                        <SelectTrigger id="filter-kategori" className="h-9">
                                            <SelectValue />
                                        </SelectTrigger>
                                        <SelectContent>
                                            <SelectItem value="semua">Semua Kategori</SelectItem>
                                            {kategori_list.map((k) => (
                                                <SelectItem key={k.id} value={String(k.id)}>
                                                    {k.kode} - {k.nama}
                                                </SelectItem>
                                            ))}
                                        </SelectContent>
                                    </Select>
                                </div>

                                <div>
                                    <Label htmlFor="filter-kondisi" className="mb-1.5 block text-xs">
                                        Kondisi
                                    </Label>
                                    <Select
                                        value={filter.kondisi_id || 'semua'}
                                        onValueChange={(v) => jalankanFilter({ kondisi_id: v === 'semua' ? '' : v })}
                                    >
                                        <SelectTrigger id="filter-kondisi" className="h-9">
                                            <SelectValue />
                                        </SelectTrigger>
                                        <SelectContent>
                                            <SelectItem value="semua">Semua Kondisi</SelectItem>
                                            {kondisi_list.map((k) => (
                                                <SelectItem key={k.id} value={String(k.id)}>
                                                    {k.nama}
                                                </SelectItem>
                                            ))}
                                        </SelectContent>
                                    </Select>
                                </div>

                                <div>
                                    <Label htmlFor="filter-bidang" className="mb-1.5 block text-xs">
                                        Bidang Pengguna
                                    </Label>
                                    <Select
                                        value={filter.bidang_id || 'semua'}
                                        onValueChange={(v) => jalankanFilter({ bidang_id: v === 'semua' ? '' : v })}
                                    >
                                        <SelectTrigger id="filter-bidang" className="h-9">
                                            <SelectValue />
                                        </SelectTrigger>
                                        <SelectContent>
                                            <SelectItem value="semua">Semua Bidang</SelectItem>
                                            {bidang_list.map((b) => (
                                                <SelectItem key={b.id} value={String(b.id)}>
                                                    {b.nama}
                                                </SelectItem>
                                            ))}
                                        </SelectContent>
                                    </Select>
                                </div>

                                <div>
                                    <Label htmlFor="filter-status" className="mb-1.5 block text-xs">
                                        Status Aset
                                    </Label>
                                    <Select
                                        value={
                                            filter.hapus_buku_status === 'menunggu'
                                                ? 'menunggu_hapus_buku'
                                                : filter.status || 'semua'
                                        }
                                        onValueChange={(v) => {
                                            if (v === 'menunggu_hapus_buku') {
                                                jalankanFilter({ status: 'aktif', hapus_buku_status: 'menunggu' });
                                            } else {
                                                jalankanFilter({ status: v === 'semua' ? '' : v, hapus_buku_status: '' });
                                            }
                                        }}
                                    >
                                        <SelectTrigger id="filter-status" className="h-9">
                                            <SelectValue />
                                        </SelectTrigger>
                                        <SelectContent>
                                            <SelectItem value="semua">Semua Status</SelectItem>
                                            <SelectItem value="aktif">Aktif</SelectItem>
                                            <SelectItem value="menunggu_hapus_buku">Ajuan Hapus Buku Menunggu</SelectItem>
                                            <SelectItem value="dihapusbukukan">Dihapusbukukan</SelectItem>
                                        </SelectContent>
                                    </Select>
                                </div>
                            </div>

                            {(chipFilterAktif.length > 0 || terpilihIds.length > 0 || sedangMemuat) && (
                                <div className="border-border flex flex-wrap items-center justify-between gap-2 border-t pt-3">
                                    <div className="flex flex-wrap items-center gap-1.5">
                                        {sedangMemuat && (
                                            <span className="text-muted-foreground inline-flex items-center gap-1.5 text-xs">
                                                <Loader2 className="h-3.5 w-3.5 animate-spin" aria-hidden="true" />
                                                Memuat daftar aset...
                                            </span>
                                        )}
                                        {chipFilterAktif.map((chip) => (
                                            <button
                                                key={chip.key}
                                                type="button"
                                                onClick={() => {
                                                    if (chip.key === 'q') {
                                                        setCari('');
                                                        markSynced('');
                                                    }
                                                    jalankanFilter({ [chip.key]: '' });
                                                }}
                                                className="bg-surface-subtle border-border text-foreground hover:bg-muted inline-flex items-center gap-1 rounded-md border px-2 py-1 text-xs"
                                            >
                                                <span>{chip.label}</span>
                                                <X className="h-3 w-3" aria-hidden="true" />
                                            </button>
                                        ))}
                                        {chipFilterAktif.length > 0 && (
                                            <Button type="button" variant="ghost" size="sm" onClick={resetFilter} className="h-7 gap-1 px-2 text-xs">
                                                <RotateCcw className="h-3 w-3" aria-hidden="true" />
                                                <span>Reset</span>
                                            </Button>
                                        )}
                                    </div>

                                    {terpilihIds.length > 0 && (
                                        <div className="flex items-center gap-2 text-xs">
                                            <span className="text-foreground font-medium">
                                                {formatAngka(terpilihIds.length)} aset terpilih untuk stiker QR
                                            </span>
                                            <Button type="button" variant="ghost" size="sm" onClick={() => setTerpilihIds([])} className="h-7 px-2 text-xs">
                                                Bersihkan
                                            </Button>
                                        </div>
                                    )}
                                </div>
                            )}
                        </section>

                        {aset_list.length === 0 ? (
                            <EmptyState
                                title={
                                    chipFilterAktif.length > 0
                                        ? 'Tidak Ada Aset Sesuai Filter'
                                        : 'Belum Ada Data Aset Tercatat'
                                }
                                description={
                                    chipFilterAktif.length > 0
                                        ? 'Coba ubah atau reset filter pencarian untuk melihat inventaris aset lainnya.'
                                        : 'Mulai catat inventaris aset BAZNAS Kabupaten Cianjur agar mendapatkan nomor aset otomatis dan stiker QR.'
                                }
                                actionLabel={
                                    chipFilterAktif.length > 0
                                        ? 'Reset Filter'
                                        : akses.boleh_kelola_aset
                                          ? 'Catat Aset Pertama'
                                          : undefined
                                }
                                onAction={
                                    chipFilterAktif.length > 0
                                        ? resetFilter
                                        : akses.boleh_kelola_aset
                                          ? bukaDialogTambahAset
                                          : undefined
                                }
                            />
                        ) : (
                            <>
                                {/* Tampilan Kartu Mobile (< md) agar tidak perlu gulir tabel horizontal */}
                                <div className="space-y-3 md:hidden">
                                    <div className="bg-card border-border flex items-center justify-between rounded-xl border px-3 py-2.5">
                                        <label className="flex min-h-11 items-center gap-2.5 text-sm font-medium">
                                            <Checkbox
                                                checked={semuaTercentang}
                                                onCheckedChange={(v) => togglePilihSemua(Boolean(v))}
                                                aria-label="Pilih semua aset"
                                            />
                                            <span>Pilih semua untuk stiker QR ({formatAngka(aset_list.length)})</span>
                                        </label>
                                    </div>

                                    {aset_list.map((a) => (
                                        <article key={a.id} className="bg-card border-border space-y-3 rounded-2xl border p-4">
                                            <div className="flex items-start justify-between gap-2">
                                                <div className="flex min-w-0 items-start gap-2.5">
                                                    <div className="pt-0.5">
                                                        <Checkbox
                                                            checked={terpilihIds.includes(a.id)}
                                                            onCheckedChange={(v) => togglePilihItem(a.id, Boolean(v))}
                                                            aria-label={`Pilih aset ${a.nomor_aset}`}
                                                        />
                                                    </div>
                                                    <div className="min-w-0">
                                                        <p className="text-muted-foreground font-mono text-xs">{a.nomor_aset}</p>
                                                        <Link
                                                            href={route('umum.aset.show', a.id)}
                                                            className="text-foreground hover:text-primary block text-sm font-semibold hover:underline"
                                                        >
                                                            {a.nama}
                                                        </Link>
                                                        <p className="text-muted-foreground text-xs">
                                                            {a.kategori} · {a.lokasi}
                                                        </p>
                                                    </div>
                                                </div>
                                                <StatusBadge
                                                    status={a.status}
                                                    variant={a.status === 'aktif' ? 'aktif' : 'dibatalkan'}
                                                    label={a.status === 'aktif' ? 'Aktif' : 'Hapus Buku'}
                                                />
                                            </div>

                                            <div className="bg-surface-subtle grid grid-cols-2 gap-3 rounded-xl p-3 text-xs">
                                                <div className="min-w-0">
                                                    <p className="text-muted-foreground">Nilai Perolehan</p>
                                                    <p className="text-foreground mt-0.5 font-medium tabular-nums">
                                                        {formatRupiah(a.nilai_perolehan)}
                                                    </p>
                                                </div>
                                                {penyusutanAktif ? (
                                                    <div className="min-w-0 text-right">
                                                        <p className="text-muted-foreground">Nilai Buku</p>
                                                        <p className="text-foreground mt-0.5 font-semibold tabular-nums">
                                                            {formatRupiah(a.nilai_buku)}
                                                        </p>
                                                    </div>
                                                ) : (
                                                    <div className="min-w-0 text-right">
                                                        <p className="text-muted-foreground">Tanggal Perolehan</p>
                                                        <p className="text-foreground mt-0.5 font-medium tabular-nums">
                                                            {a.tanggal_perolehan_label}
                                                        </p>
                                                    </div>
                                                )}
                                            </div>

                                            <div className="flex flex-wrap items-center justify-between gap-2">
                                                <div className="flex flex-wrap items-center gap-1.5">
                                                    <StatusBadge
                                                        status={a.kondisi_kode}
                                                        variant={variantKondisi(a.kondisi_kode)}
                                                        label={a.kondisi}
                                                    />
                                                    {a.hapus_buku_status === 'menunggu' && (
                                                        <StatusBadge status="menunggu" variant="warning" label="Ajuan Hapus Buku" />
                                                    )}
                                                </div>
                                                <div className="flex items-center gap-2">
                                                    <Button
                                                        type="button"
                                                        variant="outline"
                                                        onClick={() => bukaStikerSatuan(a)}
                                                        className="min-h-11 gap-1.5 px-3 text-xs"
                                                    >
                                                        <QrCode className="h-4 w-4" aria-hidden="true" />
                                                        <span>Stiker</span>
                                                    </Button>
                                                    <Button asChild variant="outline" className="min-h-11 gap-1.5 px-3 text-xs">
                                                        <Link href={route('umum.aset.show', a.id)}>
                                                            <Eye className="h-4 w-4" aria-hidden="true" />
                                                            <span>Detail</span>
                                                        </Link>
                                                    </Button>
                                                </div>
                                            </div>
                                        </article>
                                    ))}
                                </div>

                                {/* Tabel Desktop (>= md) */}
                                <div className="hidden md:block">
                                    <div className="bg-card border-border rounded-2xl border p-4">
                                        <div className="mb-3 flex items-center justify-between gap-2">
                                            <label className="text-muted-foreground inline-flex items-center gap-2 text-xs font-medium">
                                                <Checkbox
                                                    checked={semuaTercentang}
                                                    onCheckedChange={(v) => togglePilihSemua(Boolean(v))}
                                                    aria-label="Pilih semua baris di halaman ini"
                                                />
                                                <span>Pilih semua di daftar untuk cetak stiker batch</span>
                                            </label>
                                            <span className="text-muted-foreground text-xs">
                                                Menampilkan {formatAngka(aset_list.length)} aset
                                            </span>
                                        </div>

                                        <DataTable
                                            columns={penyusutanAktif ? kolomTabel : kolomTabel.filter((col) => col.id !== 'nilai_buku')}
                                            data={aset_list}
                                            keyExtractor={(a) => a.id}
                                            loading={sedangMemuat}
                                        />
                                    </div>
                                </div>
                            </>
                        )}
                    </TabsContent>

                    {akses.boleh_kelola_aset && (
                        <TabsContent value="master" className="space-y-5">
                            <div className="grid gap-5 lg:grid-cols-2">
                                <section className="bg-card border-border rounded-2xl border p-5">
                                    <div className="mb-4 flex flex-wrap items-center justify-between gap-2">
                                        <div>
                                            <h2 className="text-foreground text-base font-semibold">Kategori Aset</h2>
                                            <p className="text-muted-foreground text-xs">
                                                {penyusutanAktif
                                                    ? 'Umur ekonomis 0 bulan menandakan aset tidak disusutkan (contoh: Tanah).'
                                                    : 'Daftar klasifikasi kategori untuk pengelompokan inventaris dan penomoran aset otomatis.'}
                                            </p>
                                        </div>
                                        <Button type="button" size="sm" onClick={() => bukaFormKategori()} className="h-10 gap-1.5 sm:h-9">
                                            <Plus className="h-4 w-4" aria-hidden="true" />
                                            <span>Tambah Kategori</span>
                                        </Button>
                                    </div>

                                    <div className="divide-y">
                                        {kategori_list.map((k) => (
                                            <div key={k.id} className="flex flex-wrap items-center justify-between gap-3 py-3">
                                                <div className="min-w-0">
                                                    <div className="flex items-center gap-2">
                                                        <span className="font-mono text-xs font-semibold">{k.kode}</span>
                                                        <span className="text-foreground text-sm font-medium">{k.nama}</span>
                                                        <StatusBadge
                                                            status={k.aktif ? 'aktif' : 'draft'}
                                                            variant={k.aktif ? 'aktif' : 'draft'}
                                                            label={k.aktif ? 'Aktif' : 'Nonaktif'}
                                                        />
                                                    </div>
                                                    {penyusutanAktif && (
                                                        <p className="text-muted-foreground mt-0.5 text-xs">
                                                            {k.umur_ekonomis_bulan === 0
                                                                ? 'Tidak disusutkan (0 bulan)'
                                                                : `Umur ekonomis ${k.umur_ekonomis_bulan} bulan, residu default ${k.nilai_residu_persen}%`}
                                                        </p>
                                                    )}
                                                </div>

                                                <div className="flex items-center gap-1.5">
                                                    <Button
                                                        type="button"
                                                        variant="outline"
                                                        size="sm"
                                                        onClick={() => bukaFormKategori(k)}
                                                        className="h-10 gap-1 px-2.5 text-xs sm:h-8"
                                                    >
                                                        <Pencil className="h-3.5 w-3.5" aria-hidden="true" />
                                                        <span>Ubah</span>
                                                    </Button>
                                                    <Button
                                                        type="button"
                                                        variant="outline"
                                                        size="sm"
                                                        onClick={() => setTargetToggleKategori(k)}
                                                        className="h-10 gap-1 px-2.5 text-xs sm:h-8"
                                                    >
                                                        <Power className="h-3.5 w-3.5" aria-hidden="true" />
                                                        <span>{k.aktif ? 'Nonaktifkan' : 'Aktifkan'}</span>
                                                    </Button>
                                                </div>
                                            </div>
                                        ))}
                                    </div>
                                </section>

                                <section className="bg-card border-border rounded-2xl border p-5">
                                    <div className="mb-4 flex flex-wrap items-center justify-between gap-2">
                                        <div>
                                            <h2 className="text-foreground text-base font-semibold">Kondisi Fisik Aset</h2>
                                            <p className="text-muted-foreground text-xs">
                                                Acuan status kondisi barang inventaris saat pencatatan atau pemeriksaan.
                                            </p>
                                        </div>
                                        <Button type="button" size="sm" onClick={() => bukaFormKondisi()} className="h-10 gap-1.5 sm:h-9">
                                            <Plus className="h-4 w-4" aria-hidden="true" />
                                            <span>Tambah Kondisi</span>
                                        </Button>
                                    </div>

                                    <div className="divide-y">
                                        {kondisi_list.map((k) => (
                                            <div key={k.id} className="flex flex-wrap items-center justify-between gap-3 py-3">
                                                <div className="min-w-0">
                                                    <div className="flex items-center gap-2">
                                                        <span className="font-mono text-xs font-semibold">{k.kode}</span>
                                                        <span className="text-foreground text-sm font-medium">{k.nama}</span>
                                                        <StatusBadge
                                                            status={k.aktif ? 'aktif' : 'draft'}
                                                            variant={k.aktif ? 'aktif' : 'draft'}
                                                            label={k.aktif ? 'Aktif' : 'Nonaktif'}
                                                        />
                                                    </div>
                                                    <p className="text-muted-foreground mt-0.5 text-xs">Urutan tampil: {k.urutan}</p>
                                                </div>

                                                <div className="flex items-center gap-1.5">
                                                    <Button
                                                        type="button"
                                                        variant="outline"
                                                        size="sm"
                                                        onClick={() => bukaFormKondisi(k)}
                                                        className="h-10 gap-1 px-2.5 text-xs sm:h-8"
                                                    >
                                                        <Pencil className="h-3.5 w-3.5" aria-hidden="true" />
                                                        <span>Ubah</span>
                                                    </Button>
                                                    <Button
                                                        type="button"
                                                        variant="outline"
                                                        size="sm"
                                                        onClick={() => setTargetToggleKondisi(k)}
                                                        className="h-10 gap-1 px-2.5 text-xs sm:h-8"
                                                    >
                                                        <Power className="h-3.5 w-3.5" aria-hidden="true" />
                                                        <span>{k.aktif ? 'Nonaktifkan' : 'Aktifkan'}</span>
                                                    </Button>
                                                </div>
                                            </div>
                                        ))}
                                    </div>
                                </section>
                            </div>
                        </TabsContent>
                    )}
                </Tabs>
            </div>

            {/* Dialog Catat Aset Baru */}
            <Dialog open={dialogTambahTerbuka} onOpenChange={setDialogTambahTerbuka}>
                <DialogContent className="max-h-[90vh] overflow-y-auto sm:max-w-2xl">
                    <DialogHeader>
                        <DialogTitle>Catat Aset Baru</DialogTitle>
                        <DialogDescription>
                            {penyusutanAktif
                                ? 'Nomor aset dibuat otomatis berdasarkan kategori dan tahun perolehan. Masa manfaat dan residu disalin dari kategori saat ini.'
                                : 'Nomor aset dibuat otomatis berdasarkan kategori dan tahun perolehan.'}
                        </DialogDescription>
                    </DialogHeader>

                    <form onSubmit={kirimAset} className="space-y-4">
                        {listErrorsAset.length > 0 && (
                            <Alert variant="destructive">
                                <AlertCircle className="h-4 w-4" aria-hidden="true" />
                                <AlertDescription>Periksa kembali isian formulir yang ditandai di bawah.</AlertDescription>
                            </Alert>
                        )}

                        <div className="grid gap-4 sm:grid-cols-2">
                            <div className="space-y-1.5">
                                <Label htmlFor="aset-kategori">Kategori Aset (wajib)</Label>
                                <Select
                                    value={formAset.data.kategori_aset_id}
                                    onValueChange={(v) => formAset.setData('kategori_aset_id', v)}
                                >
                                    <SelectTrigger id="aset-kategori" className="h-9">
                                        <SelectValue placeholder="Pilih kategori" />
                                    </SelectTrigger>
                                    <SelectContent>
                                        {kategoriAktif.map((k) => (
                                            <SelectItem key={k.id} value={String(k.id)}>
                                                {k.kode} - {k.nama}
                                            </SelectItem>
                                        ))}
                                    </SelectContent>
                                </Select>
                                {formAset.errors.kategori_aset_id && (
                                    <p role="alert" className="text-destructive text-xs font-medium">
                                        {formAset.errors.kategori_aset_id}
                                    </p>
                                )}
                            </div>

                            <div className="space-y-1.5">
                                <Label htmlFor="aset-kondisi">Kondisi Aset (wajib)</Label>
                                <Select value={formAset.data.kondisi_id} onValueChange={(v) => formAset.setData('kondisi_id', v)}>
                                    <SelectTrigger id="aset-kondisi" className="h-9">
                                        <SelectValue placeholder="Pilih kondisi" />
                                    </SelectTrigger>
                                    <SelectContent>
                                        {kondisiAktif.map((k) => (
                                            <SelectItem key={k.id} value={String(k.id)}>
                                                {k.nama}
                                            </SelectItem>
                                        ))}
                                    </SelectContent>
                                </Select>
                                {formAset.errors.kondisi_id && (
                                    <p role="alert" className="text-destructive text-xs font-medium">
                                        {formAset.errors.kondisi_id}
                                    </p>
                                )}
                            </div>
                        </div>

                        {penyusutanAktif && kategoriTerpilih && (
                            <p className="bg-surface-subtle border-border text-muted-foreground rounded-lg border px-3 py-2 text-xs">
                                Ketentuan penyusutan kategori ini:{' '}
                                <strong className="text-foreground">
                                    {kategoriTerpilih.umur_ekonomis_bulan === 0
                                        ? 'Tidak disusutkan (0 bulan)'
                                        : `Garis lurus ${kategoriTerpilih.umur_ekonomis_bulan} bulan, nilai residu ${kategoriTerpilih.nilai_residu_persen}%`}
                                </strong>
                                . Penyusutan dimulai bulan berikutnya setelah tanggal perolehan.
                            </p>
                        )}

                        <div className="space-y-1.5">
                            <Label htmlFor="aset-nama">Nama Aset / Barang (wajib)</Label>
                            <Input
                                id="aset-nama"
                                value={formAset.data.nama}
                                onChange={(e) => formAset.setData('nama', e.target.value)}
                                placeholder="Contoh: Laptop Operasional Sekretariat"
                                maxLength={160}
                            />
                            {formAset.errors.nama && (
                                <p role="alert" className="text-destructive text-xs font-medium">
                                    {formAset.errors.nama}
                                </p>
                            )}
                        </div>

                        <div className="grid gap-4 sm:grid-cols-3">
                            <div className="space-y-1.5">
                                <Label htmlFor="aset-merk">Merk / Tipe</Label>
                                <Input
                                    id="aset-merk"
                                    value={formAset.data.merk_tipe}
                                    onChange={(e) => formAset.setData('merk_tipe', e.target.value)}
                                    placeholder="Opsional"
                                    maxLength={128}
                                />
                            </div>
                            <div className="space-y-1.5">
                                <Label htmlFor="aset-seri">Nomor Seri</Label>
                                <Input
                                    id="aset-seri"
                                    value={formAset.data.nomor_seri}
                                    onChange={(e) => formAset.setData('nomor_seri', e.target.value)}
                                    placeholder="Opsional"
                                    maxLength={128}
                                />
                            </div>
                            <div className="space-y-1.5">
                                <Label htmlFor="aset-sumber">Sumber Perolehan</Label>
                                <Select
                                    value={formAset.data.sumber_perolehan || 'kosong'}
                                    onValueChange={(v) => formAset.setData('sumber_perolehan', v === 'kosong' ? '' : v)}
                                >
                                    <SelectTrigger id="aset-sumber" className="h-9">
                                        <SelectValue placeholder="Pilih sumber" />
                                    </SelectTrigger>
                                    <SelectContent>
                                        <SelectItem value="kosong">Tidak ditentukan</SelectItem>
                                        {sumber_perolehan_opsi.map((opsi) => (
                                            <SelectItem key={opsi} value={opsi}>
                                                {opsi}
                                            </SelectItem>
                                        ))}
                                    </SelectContent>
                                </Select>
                            </div>
                        </div>

                        <div className="grid gap-4 sm:grid-cols-2">
                            <div className="space-y-1.5">
                                <Label htmlFor="aset-tanggal">Tanggal Perolehan (wajib)</Label>
                                <Input
                                    id="aset-tanggal"
                                    type="date"
                                    value={formAset.data.tanggal_perolehan}
                                    onChange={(e) => formAset.setData('tanggal_perolehan', e.target.value)}
                                />
                                {formAset.errors.tanggal_perolehan && (
                                    <p role="alert" className="text-destructive text-xs font-medium">
                                        {formAset.errors.tanggal_perolehan}
                                    </p>
                                )}
                            </div>

                            <InputRupiah
                                id="aset-nilai"
                                label="Nilai Perolehan"
                                required
                                value={formAset.data.nilai_perolehan}
                                onChange={(nilai) => formAset.setData('nilai_perolehan', nilai)}
                                error={formAset.errors.nilai_perolehan}
                                tampilkanTerbilang
                            />
                        </div>

                        <div className="grid gap-4 sm:grid-cols-2">
                            <div className="space-y-1.5">
                                <Label htmlFor="aset-lokasi">Lokasi Penempatan (wajib)</Label>
                                <Input
                                    id="aset-lokasi"
                                    value={formAset.data.lokasi}
                                    onChange={(e) => formAset.setData('lokasi', e.target.value)}
                                    placeholder="Contoh: Ruang Pelayanan Lt. 1"
                                    maxLength={160}
                                />
                                {formAset.errors.lokasi && (
                                    <p role="alert" className="text-destructive text-xs font-medium">
                                        {formAset.errors.lokasi}
                                    </p>
                                )}
                            </div>

                            <div className="space-y-1.5">
                                <Label htmlFor="aset-bidang">Bidang Terkait</Label>
                                <Select
                                    value={formAset.data.bidang_id || 'umum_lembaga'}
                                    onValueChange={(v) => formAset.setData('bidang_id', v === 'umum_lembaga' ? '' : v)}
                                >
                                    <SelectTrigger id="aset-bidang" className="h-9">
                                        <SelectValue placeholder="Pilih bidang" />
                                    </SelectTrigger>
                                    <SelectContent>
                                        <SelectItem value="umum_lembaga">Umum Lembaga</SelectItem>
                                        {bidang_list.map((b) => (
                                            <SelectItem key={b.id} value={String(b.id)}>
                                                {b.nama}
                                            </SelectItem>
                                        ))}
                                    </SelectContent>
                                </Select>
                            </div>
                        </div>

                        <div className="grid gap-4 sm:grid-cols-2">
                            <div className="space-y-1.5">
                                <Label htmlFor="aset-pj-user">Penanggung Jawab (Pengguna Internal)</Label>
                                <Select
                                    value={formAset.data.penanggung_jawab_id || 'none'}
                                    onValueChange={(v) => {
                                        const dipilih = pengguna_list.find((u) => String(u.id) === v);
                                        formAset.setData((prev) => ({
                                            ...prev,
                                            penanggung_jawab_id: v === 'none' ? '' : v,
                                            penanggung_jawab_nama:
                                                v !== 'none' && !prev.penanggung_jawab_nama && dipilih ? dipilih.nama : prev.penanggung_jawab_nama,
                                        }));
                                    }}
                                >
                                    <SelectTrigger id="aset-pj-user" className="h-9">
                                        <SelectValue placeholder="Pilih pengguna" />
                                    </SelectTrigger>
                                    <SelectContent>
                                        <SelectItem value="none">Tidak ditautkan ke akun</SelectItem>
                                        {pengguna_list.map((u) => (
                                            <SelectItem key={u.id} value={String(u.id)}>
                                                {u.nama}
                                            </SelectItem>
                                        ))}
                                    </SelectContent>
                                </Select>
                            </div>

                            <div className="space-y-1.5">
                                <Label htmlFor="aset-pj-nama">Nama Penanggung Jawab (Tampilan)</Label>
                                <Input
                                    id="aset-pj-nama"
                                    value={formAset.data.penanggung_jawab_nama}
                                    onChange={(e) => formAset.setData('penanggung_jawab_nama', e.target.value)}
                                    placeholder="Isi manual bila bukan pemilik akun"
                                    maxLength={128}
                                />
                            </div>
                        </div>

                        <div className="space-y-1.5">
                            <Label htmlFor="aset-keterangan">Keterangan Tambahan</Label>
                            <textarea
                                id="aset-keterangan"
                                rows={2}
                                value={formAset.data.keterangan}
                                onChange={(e) => formAset.setData('keterangan', e.target.value)}
                                placeholder="Catatan spesifikasi, garansi, atau inventaris lama"
                                className="border-input bg-background focus-visible:ring-ring w-full rounded-lg border px-3 py-2 text-sm focus-visible:ring-2 focus-visible:outline-none"
                            />
                        </div>

                        <div className="grid gap-4 sm:grid-cols-2">
                            <div className="space-y-1.5">
                                <Label htmlFor="aset-foto">Foto Barang (JPG/PNG/WEBP, maks 5 MB)</Label>
                                <Input
                                    id="aset-foto"
                                    type="file"
                                    accept="image/jpeg,image/png,image/webp"
                                    onChange={(e) => formAset.setData('foto', e.target.files?.[0] ?? null)}
                                />
                                {formAset.errors.foto && (
                                    <p role="alert" className="text-destructive text-xs font-medium">
                                        {formAset.errors.foto}
                                    </p>
                                )}
                            </div>

                            <div className="space-y-1.5">
                                <Label htmlFor="aset-bukti">Bukti Perolehan / Nota (PDF/Gambar, maks 10 MB)</Label>
                                <Input
                                    id="aset-bukti"
                                    type="file"
                                    accept=".pdf,image/jpeg,image/png,image/webp"
                                    onChange={(e) => formAset.setData('bukti', e.target.files?.[0] ?? null)}
                                />
                                {formAset.errors.bukti && (
                                    <p role="alert" className="text-destructive text-xs font-medium">
                                        {formAset.errors.bukti}
                                    </p>
                                )}
                            </div>
                        </div>

                        <DialogFooter>
                            <Button type="button" variant="outline" onClick={() => setDialogTambahTerbuka(false)}>
                                Batal
                            </Button>
                            <Button type="submit" disabled={formAset.processing} className="gap-1.5">
                                {formAset.processing && <Loader2 className="h-4 w-4 animate-spin" aria-hidden="true" />}
                                <span>Simpan &amp; Terbitkan Nomor Aset</span>
                            </Button>
                        </DialogFooter>
                    </form>
                </DialogContent>
            </Dialog>

            {/* Dialog Tambah / Ubah Kategori */}
            <Dialog open={dialogKategoriTerbuka} onOpenChange={setDialogKategoriTerbuka}>
                <DialogContent className="sm:max-w-md">
                    <DialogHeader>
                        <DialogTitle>{formKategori.data.id ? 'Ubah Kategori Aset' : 'Tambah Kategori Aset'}</DialogTitle>
                        <DialogDescription>
                            {penyusutanAktif
                                ? 'Isi umur ekonomis dalam bulan. Gunakan 0 bulan untuk aset yang tidak disusutkan seperti Tanah.'
                                : 'Atur kode dan nama kategori inventaris aset lembaga.'}
                        </DialogDescription>
                    </DialogHeader>
                    <form onSubmit={kirimKategori} className="space-y-4">
                        <div className="space-y-1.5">
                            <Label htmlFor="kat-kode">Kode Kategori (wajib)</Label>
                            <Input
                                id="kat-kode"
                                value={formKategori.data.kode}
                                onChange={(e) => formKategori.setData('kode', e.target.value.toUpperCase())}
                                maxLength={24}
                                placeholder="Contoh: ELK"
                            />
                            {formKategori.errors.kode && (
                                <p role="alert" className="text-destructive text-xs font-medium">
                                    {formKategori.errors.kode}
                                </p>
                            )}
                        </div>
                        <div className="space-y-1.5">
                            <Label htmlFor="kat-nama">Nama Kategori (wajib)</Label>
                            <Input
                                id="kat-nama"
                                value={formKategori.data.nama}
                                onChange={(e) => formKategori.setData('nama', e.target.value)}
                                maxLength={128}
                            />
                            {formKategori.errors.nama && (
                                <p role="alert" className="text-destructive text-xs font-medium">
                                    {formKategori.errors.nama}
                                </p>
                            )}
                        </div>
                        {penyusutanAktif && (
                            <div className="grid gap-4 sm:grid-cols-2">
                                <div className="space-y-1.5">
                                    <Label htmlFor="kat-umur">Umur Ekonomis (Bulan)</Label>
                                    <Input
                                        id="kat-umur"
                                        type="number"
                                        min={0}
                                        max={600}
                                        value={formKategori.data.umur_ekonomis_bulan}
                                        onChange={(e) => formKategori.setData('umur_ekonomis_bulan', Number(e.target.value || 0))}
                                    />
                                    {formKategori.errors.umur_ekonomis_bulan && (
                                        <p role="alert" className="text-destructive text-xs font-medium">
                                            {formKategori.errors.umur_ekonomis_bulan}
                                        </p>
                                    )}
                                </div>
                                <div className="space-y-1.5">
                                    <Label htmlFor="kat-residu">Nilai Residu Default (%)</Label>
                                    <Input
                                        id="kat-residu"
                                        type="number"
                                        min={0}
                                        max={100}
                                        value={formKategori.data.nilai_residu_persen}
                                        onChange={(e) => formKategori.setData('nilai_residu_persen', Number(e.target.value || 0))}
                                    />
                                    {formKategori.errors.nilai_residu_persen && (
                                        <p role="alert" className="text-destructive text-xs font-medium">
                                            {formKategori.errors.nilai_residu_persen}
                                        </p>
                                    )}
                                </div>
                            </div>
                        )}
                        <DialogFooter>
                            <Button type="button" variant="outline" onClick={() => setDialogKategoriTerbuka(false)}>
                                Batal
                            </Button>
                            <Button type="submit" disabled={formKategori.processing}>
                                Simpan Kategori
                            </Button>
                        </DialogFooter>
                    </form>
                </DialogContent>
            </Dialog>

            {/* Dialog Tambah / Ubah Kondisi */}
            <Dialog open={dialogKondisiTerbuka} onOpenChange={setDialogKondisiTerbuka}>
                <DialogContent className="sm:max-w-md">
                    <DialogHeader>
                        <DialogTitle>{formKondisi.data.id ? 'Ubah Kondisi Aset' : 'Tambah Kondisi Aset'}</DialogTitle>
                        <DialogDescription>Atur kode, label kondisi fisik, dan urutan tampil.</DialogDescription>
                    </DialogHeader>
                    <form onSubmit={kirimKondisi} className="space-y-4">
                        <div className="space-y-1.5">
                            <Label htmlFor="kon-kode">Kode Kondisi (wajib)</Label>
                            <Input
                                id="kon-kode"
                                value={formKondisi.data.kode}
                                onChange={(e) => formKondisi.setData('kode', e.target.value.toUpperCase())}
                                maxLength={24}
                            />
                            {formKondisi.errors.kode && (
                                <p role="alert" className="text-destructive text-xs font-medium">
                                    {formKondisi.errors.kode}
                                </p>
                            )}
                        </div>
                        <div className="space-y-1.5">
                            <Label htmlFor="kon-nama">Nama Kondisi (wajib)</Label>
                            <Input
                                id="kon-nama"
                                value={formKondisi.data.nama}
                                onChange={(e) => formKondisi.setData('nama', e.target.value)}
                                maxLength={64}
                            />
                            {formKondisi.errors.nama && (
                                <p role="alert" className="text-destructive text-xs font-medium">
                                    {formKondisi.errors.nama}
                                </p>
                            )}
                        </div>
                        <div className="space-y-1.5">
                            <Label htmlFor="kon-urutan">Urutan Tampil</Label>
                            <Input
                                id="kon-urutan"
                                type="number"
                                min={0}
                                max={999}
                                value={formKondisi.data.urutan}
                                onChange={(e) => formKondisi.setData('urutan', Number(e.target.value || 0))}
                            />
                        </div>
                        <DialogFooter>
                            <Button type="button" variant="outline" onClick={() => setDialogKondisiTerbuka(false)}>
                                Batal
                            </Button>
                            <Button type="submit" disabled={formKondisi.processing}>
                                Simpan Kondisi
                            </Button>
                        </DialogFooter>
                    </form>
                </DialogContent>
            </Dialog>

            {/* AlertDialog Toggle Kategori */}
            <AlertDialog open={Boolean(targetToggleKategori)} onOpenChange={(open) => !open && setTargetToggleKategori(null)}>
                <AlertDialogContent>
                    <AlertDialogHeader>
                        <AlertDialogTitle>
                            {targetToggleKategori?.aktif ? 'Nonaktifkan Kategori Aset?' : 'Aktifkan Kembali Kategori Aset?'}
                        </AlertDialogTitle>
                        <AlertDialogDescription>
                            Kategori {targetToggleKategori?.nama} tidak akan dihapus dari riwayat data aset lama dan hanya diubah ketersediaannya pada pencatatan baru.
                        </AlertDialogDescription>
                    </AlertDialogHeader>
                    <AlertDialogFooter>
                        <AlertDialogCancel>Batal</AlertDialogCancel>
                        <AlertDialogAction
                            onClick={() => {
                                if (!targetToggleKategori) return;
                                router.post(
                                    route('umum.aset.kategori.toggle'),
                                    { id: targetToggleKategori.id },
                                    { preserveScroll: true, onSuccess: () => setTargetToggleKategori(null) },
                                );
                            }}
                        >
                            Ya, Lanjutkan
                        </AlertDialogAction>
                    </AlertDialogFooter>
                </AlertDialogContent>
            </AlertDialog>

            {/* AlertDialog Toggle Kondisi */}
            <AlertDialog open={Boolean(targetToggleKondisi)} onOpenChange={(open) => !open && setTargetToggleKondisi(null)}>
                <AlertDialogContent>
                    <AlertDialogHeader>
                        <AlertDialogTitle>
                            {targetToggleKondisi?.aktif ? 'Nonaktifkan Kondisi Aset?' : 'Aktifkan Kembali Kondisi Aset?'}
                        </AlertDialogTitle>
                        <AlertDialogDescription>
                            Status kondisi {targetToggleKondisi?.nama} akan diperbarui tanpa menghapus riwayat aset yang sudah tercatat.
                        </AlertDialogDescription>
                    </AlertDialogHeader>
                    <AlertDialogFooter>
                        <AlertDialogCancel>Batal</AlertDialogCancel>
                        <AlertDialogAction
                            onClick={() => {
                                if (!targetToggleKondisi) return;
                                router.post(
                                    route('umum.aset.kondisi.toggle'),
                                    { id: targetToggleKondisi.id },
                                    { preserveScroll: true, onSuccess: () => setTargetToggleKondisi(null) },
                                );
                            }}
                        >
                            Ya, Lanjutkan
                        </AlertDialogAction>
                    </AlertDialogFooter>
                </AlertDialogContent>
            </AlertDialog>

            <PratinjauPdfModal
                terbuka={pratinjauStiker.terbuka}
                onTutup={() => setPratinjauStiker((prev) => ({ ...prev, terbuka: false }))}
                judul={pratinjauStiker.judul}
                subjudul={pratinjauStiker.subjudul}
                urlLihat={pratinjauStiker.url}
                urlUnduh={pratinjauStiker.url}
            />
        </AppLayout>
    );
}
