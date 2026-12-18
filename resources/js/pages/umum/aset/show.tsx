import {
    EmptyState,
    InputRupiah,
    NominalRupiah,
    PageHeader,
    PratinjauPdfModal,
    StatusBadge,
} from '@/components/app';
import { Alert, AlertDescription, AlertTitle } from '@/components/ui/alert';
import { Button } from '@/components/ui/button';
import { Dialog, DialogContent, DialogDescription, DialogFooter, DialogHeader, DialogTitle } from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';
import { DataTable, type DataTableColumn } from '@/components/ui/table';
import { Tabs, TabsContent, TabsList, TabsTrigger } from '@/components/ui/tabs';
import AppLayout from '@/layouts/app-layout';
import { formatAngka, formatRupiah } from '@/lib/format';
import { type BreadcrumbItem, type SharedData } from '@/types';
import { Head, Link, useForm, usePage } from '@inertiajs/react';
import {
    AlertCircle,
    ArrowLeft,
    Ban,
    CheckCircle2,
    Download,
    ExternalLink,
    FileText,
    Info,
    Loader2,
    Pencil,
    QrCode,
    TrendingDown,
    XCircle,
} from 'lucide-react';
import * as React from 'react';

interface RiwayatSusut {
    id: number;
    periode_id: number;
    periode_label: string;
    periode_status: string;
    bulan_ke: number;
    jumlah_susut: number;
    akumulasi_setelah: number;
    nilai_buku_setelah: number;
    penghitung: string;
    dihitung_at: string | null;
}

interface ProyeksiBaris {
    bulan_ke: number;
    tahun: number;
    bulan: number;
    periode_label: string;
    jumlah_susut: number;
    akumulasi_setelah: number;
    nilai_buku_setelah: number;
}

interface Props {
    aset: {
        id: number;
        uuid: string;
        nomor_aset: string;
        nama: string;
        merk_tipe: string | null;
        nomor_seri: string | null;
        sumber_perolehan: string | null;
        kategori_aset_id: number;
        kategori_kode: string;
        kategori: string;
        kondisi_id: number;
        kondisi_kode: string;
        kondisi: string;
        bidang_id: number | null;
        bidang: string | null;
        penanggung_jawab_id: number | null;
        penanggung_jawab_nama: string | null;
        lokasi: string;
        keterangan: string | null;
        tanggal_perolehan: string | null;
        tanggal_perolehan_label: string;
        nilai_perolehan: number;
        umur_ekonomis_bulan: number;
        nilai_residu_persen: number;
        nilai_residu: number;
        akumulasi_penyusutan: number;
        nilai_buku: number;
        jumlah_periode_susut: number;
        status: string;
        hapus_buku_status: string | null;
        hapus_buku_alasan: string | null;
        hapus_buku_diminta_oleh: number | null;
        hapus_buku_diminta_nama: string | null;
        hapus_buku_diminta_at: string | null;
        hapus_buku_diputuskan_nama: string | null;
        hapus_buku_diputuskan_at: string | null;
        hapus_buku_catatan: string | null;
        tanggal_hapus_buku: string | null;
        dibuat_oleh: string;
        dibuat_at: string | null;
        sudah_disusutkan: boolean;
        foto_url: string | null;
        foto_unduh_url: string | null;
        foto_nama: string | null;
        bukti_url: string | null;
        bukti_unduh_url: string | null;
        bukti_nama: string | null;
        qr_data_uri: string;
        url_verifikasi_publik: string;
    };
    riwayat_penyusutan: RiwayatSusut[];
    proyeksi_jadwal: ProyeksiBaris[];
    kategori_list: {
        id: number;
        kode: string;
        nama: string;
        umur_ekonomis_bulan: number;
        nilai_residu_persen: number;
    }[];
    kondisi_list: { id: number; kode: string; nama: string }[];
    bidang_list: { id: number; kode: string; nama: string }[];
    pengguna_list: { id: number; nama: string }[];
    sumber_perolehan_opsi: string[];
    akses: {
        boleh_kelola_aset: boolean;
        boleh_ajukan_hapus_buku: boolean;
        boleh_setujui_hapus_buku: boolean;
        boleh_putuskan_hapus_buku: boolean;
        adalah_pengaju_hapus_buku: boolean;
    };
}

function variantKondisi(kode: string): 'aktif' | 'warning' | 'danger' | 'draft' {
    const k = kode.toUpperCase();
    if (k.includes('BERAT')) return 'danger';
    if (k.includes('RINGAN')) return 'warning';
    if (k.includes('BAIK')) return 'aktif';
    return 'draft';
}

export default function AsetShow({
    aset,
    riwayat_penyusutan,
    proyeksi_jadwal,
    kategori_list,
    kondisi_list,
    bidang_list,
    pengguna_list,
    sumber_perolehan_opsi,
    akses,
}: Props) {
    const penyusutanAktif = Boolean(usePage<SharedData>().props.fitur?.penyusutan_aset);
    const breadcrumbs: BreadcrumbItem[] = [
        { title: 'SDM, Administrasi & Umum', href: '/umum' },
        { title: 'Daftar Aset', href: '/umum/aset' },
        { title: aset.nomor_aset, href: `/umum/aset/${aset.id}` },
    ];

    const [pratinjauStiker, setPratinjauStiker] = React.useState(false);
    const [dialogEditTerbuka, setDialogEditTerbuka] = React.useState(false);
    const [dialogAjuanHapusTerbuka, setDialogAjuanHapusTerbuka] = React.useState(false);
    const [dialogPutuskanTerbuka, setDialogPutuskanTerbuka] = React.useState<'setujui' | 'tolak' | null>(null);
    const [fotoGagalMuat, setFotoGagalMuat] = React.useState(false);

    const formEdit = useForm<{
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
        kategori_aset_id: String(aset.kategori_aset_id),
        kondisi_id: String(aset.kondisi_id),
        bidang_id: aset.bidang_id ? String(aset.bidang_id) : '',
        penanggung_jawab_id: aset.penanggung_jawab_id ? String(aset.penanggung_jawab_id) : '',
        penanggung_jawab_nama: aset.penanggung_jawab_nama ?? '',
        nama: aset.nama,
        merk_tipe: aset.merk_tipe ?? '',
        nomor_seri: aset.nomor_seri ?? '',
        sumber_perolehan: aset.sumber_perolehan ?? '',
        tanggal_perolehan: aset.tanggal_perolehan ?? '',
        nilai_perolehan: aset.nilai_perolehan,
        lokasi: aset.lokasi,
        keterangan: aset.keterangan ?? '',
        foto: null,
        bukti: null,
    });

    const bukaDialogEdit = () => {
        formEdit.clearErrors();
        formEdit.setData({
            kategori_aset_id: String(aset.kategori_aset_id),
            kondisi_id: String(aset.kondisi_id),
            bidang_id: aset.bidang_id ? String(aset.bidang_id) : '',
            penanggung_jawab_id: aset.penanggung_jawab_id ? String(aset.penanggung_jawab_id) : '',
            penanggung_jawab_nama: aset.penanggung_jawab_nama ?? '',
            nama: aset.nama,
            merk_tipe: aset.merk_tipe ?? '',
            nomor_seri: aset.nomor_seri ?? '',
            sumber_perolehan: aset.sumber_perolehan ?? '',
            tanggal_perolehan: aset.tanggal_perolehan ?? '',
            nilai_perolehan: aset.nilai_perolehan,
            lokasi: aset.lokasi,
            keterangan: aset.keterangan ?? '',
            foto: null,
            bukti: null,
        });
        setDialogEditTerbuka(true);
    };

    const kirimEdit = (e: React.FormEvent) => {
        e.preventDefault();
        formEdit.post(route('umum.aset.update', aset.id), {
            forceFormData: true,
            preserveScroll: true,
            onSuccess: () => {
                setFotoGagalMuat(false);
                setDialogEditTerbuka(false);
            },
        });
    };

    const formAjukanHapus = useForm({ alasan: '' });
    const kirimAjukanHapus = (e: React.FormEvent) => {
        e.preventDefault();
        formAjukanHapus.post(route('umum.aset.hapus-buku.ajukan', aset.id), {
            preserveScroll: true,
            onSuccess: () => {
                formAjukanHapus.reset();
                setDialogAjuanHapusTerbuka(false);
            },
        });
    };

    const formPutuskan = useForm<{ keputusan: 'setujui' | 'tolak'; catatan: string }>({
        keputusan: 'setujui',
        catatan: '',
    });

    const bukaDialogPutuskan = (keputusan: 'setujui' | 'tolak') => {
        formPutuskan.clearErrors();
        formPutuskan.setData({ keputusan, catatan: '' });
        setDialogPutuskanTerbuka(keputusan);
    };

    const kirimPutuskan = (e: React.FormEvent) => {
        e.preventDefault();
        formPutuskan.post(route('umum.aset.hapus-buku.putuskan', aset.id), {
            preserveScroll: true,
            onSuccess: () => setDialogPutuskanTerbuka(null),
        });
    };

    const kolomRiwayat: DataTableColumn<RiwayatSusut>[] = [
        {
            id: 'periode',
            header: 'Periode',
            cell: (r) => (
                <div>
                    <p className="text-foreground font-medium">{r.periode_label}</p>
                    <p className="text-muted-foreground text-xs">
                        {r.periode_status === 'tutup' ? 'Periode Tutup' : 'Periode Terbuka'}
                    </p>
                </div>
            ),
        },
        {
            id: 'bulan_ke',
            header: 'Bulan Ke',
            cell: (r) => (
                <span className="tabular-nums">
                    {r.bulan_ke} / {aset.umur_ekonomis_bulan}
                </span>
            ),
        },
        {
            id: 'jumlah_susut',
            header: 'Beban Susut',
            align: 'right',
            cell: (r) => <span className="font-medium whitespace-nowrap tabular-nums">{formatRupiah(r.jumlah_susut)}</span>,
        },
        {
            id: 'akumulasi',
            header: 'Akumulasi',
            align: 'right',
            cell: (r) => <span className="whitespace-nowrap tabular-nums">{formatRupiah(r.akumulasi_setelah)}</span>,
        },
        {
            id: 'nilai_buku',
            header: 'Nilai Buku Akhir',
            align: 'right',
            cell: (r) => <span className="font-semibold whitespace-nowrap tabular-nums">{formatRupiah(r.nilai_buku_setelah)}</span>,
        },
    ];

    const kolomProyeksi: DataTableColumn<ProyeksiBaris>[] = [
        {
            id: 'bulan_ke',
            header: 'Bulan Ke',
            cell: (p) => <span className="font-medium tabular-nums">{p.bulan_ke}</span>,
        },
        {
            id: 'periode_label',
            header: 'Bulan Proyeksi',
            cell: (p) => <span>{p.periode_label}</span>,
        },
        {
            id: 'jumlah_susut',
            header: 'Beban Susut',
            align: 'right',
            cell: (p) => <span className="whitespace-nowrap tabular-nums">{formatRupiah(p.jumlah_susut)}</span>,
        },
        {
            id: 'akumulasi',
            header: 'Akumulasi',
            align: 'right',
            cell: (p) => <span className="whitespace-nowrap tabular-nums">{formatRupiah(p.akumulasi_setelah)}</span>,
        },
        {
            id: 'nilai_buku',
            header: 'Nilai Buku',
            align: 'right',
            cell: (p) => <span className="font-semibold whitespace-nowrap tabular-nums">{formatRupiah(p.nilai_buku_setelah)}</span>,
        },
    ];

    const urlStikerSatuan = route('umum.aset.stiker-pdf', aset.id);

    return (
        <AppLayout breadcrumbs={breadcrumbs}>
            <Head title={`Aset ${aset.nomor_aset}`} />

            <div className="mx-auto flex w-full max-w-[1440px] flex-1 flex-col gap-5 p-4 sm:p-6">
                <PageHeader
                    title={aset.nama}
                    description={`Nomor Aset: ${aset.nomor_aset}`}
                    breadcrumbs={breadcrumbs}
                    actions={
                        <>
                            <Button asChild variant="outline" className="h-10 gap-1.5 sm:h-9">
                                <Link href={route('umum.aset.index')}>
                                    <ArrowLeft className="h-4 w-4" aria-hidden="true" />
                                    <span>Kembali</span>
                                </Link>
                            </Button>
                            <Button type="button" variant="outline" onClick={() => setPratinjauStiker(true)} className="h-10 gap-1.5 sm:h-9">
                                <QrCode className="h-4 w-4" aria-hidden="true" />
                                <span>Cetak Stiker QR</span>
                            </Button>
                            {akses.boleh_kelola_aset && aset.status === 'aktif' && (
                                <Button type="button" onClick={bukaDialogEdit} className="h-10 gap-1.5 sm:h-9">
                                    <Pencil className="h-4 w-4" aria-hidden="true" />
                                    <span>Perbarui Aset</span>
                                </Button>
                            )}
                        </>
                    }
                />

                <div className="grid gap-5 lg:grid-cols-3">
                    {/* Kolom Kiri 2/3 */}
                    <div className="min-w-0 space-y-5 lg:col-span-2">
                        <section className="bg-card border-border rounded-2xl border p-5">
                            <div className="flex flex-wrap items-start justify-between gap-3 border-b pb-4">
                                <div>
                                    <h2 className="text-foreground text-base font-semibold">Spesifikasi &amp; Penempatan</h2>
                                    <p className="text-muted-foreground mt-0.5 text-xs">
                                        Dicatat oleh {aset.dibuat_oleh}{aset.dibuat_at ? ` pada ${aset.dibuat_at} WIB` : ''}
                                    </p>
                                </div>
                                <div className="flex flex-wrap items-center gap-1.5">
                                    <StatusBadge
                                        status={aset.kondisi_kode}
                                        variant={variantKondisi(aset.kondisi_kode)}
                                        label={aset.kondisi}
                                    />
                                    <StatusBadge
                                        status={aset.status}
                                        variant={aset.status === 'aktif' ? 'aktif' : 'dibatalkan'}
                                        label={aset.status === 'aktif' ? 'Aktif' : 'Dihapusbukukan'}
                                    />
                                </div>
                            </div>

                            <dl className="mt-4 grid gap-4 text-sm sm:grid-cols-2">
                                <div>
                                    <dt className="text-muted-foreground text-xs">Nomor Aset</dt>
                                    <dd className="text-foreground mt-0.5 font-mono font-semibold">{aset.nomor_aset}</dd>
                                </div>
                                <div>
                                    <dt className="text-muted-foreground text-xs">
                                        {penyusutanAktif ? 'Kategori & Ketentuan Susut' : 'Kategori Aset'}
                                    </dt>
                                    <dd className="text-foreground mt-0.5 font-medium">
                                        {aset.kategori_kode} - {aset.kategori}
                                        {penyusutanAktif && (
                                            <span className="text-muted-foreground block text-xs font-normal">
                                                {aset.umur_ekonomis_bulan === 0
                                                    ? 'Tidak disusutkan (0 bulan)'
                                                    : `Umur ekonomis ${aset.umur_ekonomis_bulan} bulan, residu ${aset.nilai_residu_persen}%`}
                                            </span>
                                        )}
                                    </dd>
                                </div>
                                <div>
                                    <dt className="text-muted-foreground text-xs">Merk / Tipe</dt>
                                    <dd className="text-foreground mt-0.5 font-medium">{aset.merk_tipe ?? '-'}</dd>
                                </div>
                                <div>
                                    <dt className="text-muted-foreground text-xs">Nomor Seri</dt>
                                    <dd className="text-foreground mt-0.5 font-mono">{aset.nomor_seri ?? '-'}</dd>
                                </div>
                                <div>
                                    <dt className="text-muted-foreground text-xs">Lokasi Penempatan</dt>
                                    <dd className="text-foreground mt-0.5 font-medium">{aset.lokasi}</dd>
                                </div>
                                <div>
                                    <dt className="text-muted-foreground text-xs">Bidang Terkait</dt>
                                    <dd className="text-foreground mt-0.5 font-medium">{aset.bidang ?? 'Umum Lembaga'}</dd>
                                </div>
                                <div>
                                    <dt className="text-muted-foreground text-xs">Penanggung Jawab</dt>
                                    <dd className="text-foreground mt-0.5 font-medium">{aset.penanggung_jawab_nama ?? '-'}</dd>
                                </div>
                                <div>
                                    <dt className="text-muted-foreground text-xs">Sumber &amp; Tanggal Perolehan</dt>
                                    <dd className="text-foreground mt-0.5 font-medium">
                                        {aset.tanggal_perolehan_label}
                                        {aset.sumber_perolehan ? ` · ${aset.sumber_perolehan}` : ''}
                                    </dd>
                                </div>
                                {aset.keterangan && (
                                    <div className="sm:col-span-2">
                                        <dt className="text-muted-foreground text-xs">Keterangan</dt>
                                        <dd className="text-foreground mt-0.5 whitespace-pre-line">{aset.keterangan}</dd>
                                    </div>
                                )}
                            </dl>
                        </section>

                        <section className="bg-card border-border rounded-2xl border p-5">
                            <h2 className="text-foreground text-base font-semibold">Berkas Foto &amp; Bukti Perolehan</h2>
                            <p className="text-muted-foreground mt-0.5 text-xs">
                                Disimpan di penyimpanan privat lembaga dan hanya dapat diakses pengguna internal berwenang.
                            </p>

                            <div className="mt-4 grid gap-4 sm:grid-cols-2">
                                <div className="bg-surface-subtle border-border rounded-xl border p-4">
                                    <p className="text-foreground text-xs font-semibold">Foto Barang</p>
                                    {aset.foto_url && aset.foto_unduh_url ? (
                                        <div className="mt-3 space-y-3">
                                            {!fotoGagalMuat ? (
                                                <div className="border-border overflow-hidden rounded-lg border bg-white">
                                                    <img
                                                        src={aset.foto_url}
                                                        width={480}
                                                        height={320}
                                                        alt={`Foto aset ${aset.nama}`}
                                                        onError={() => setFotoGagalMuat(true)}
                                                        className="aspect-[3/2] w-full object-cover"
                                                    />
                                                </div>
                                            ) : (
                                                <div className="border-border text-muted-foreground rounded-lg border bg-white p-4 text-center text-xs">
                                                    Pratinjau foto tidak dapat ditampilkan. Gunakan tombol unduh di bawah.
                                                </div>
                                            )}
                                            <div className="flex flex-wrap gap-2">
                                                <Button asChild variant="outline" size="sm" className="h-9 gap-1.5 text-xs">
                                                    <a href={aset.foto_url} target="_blank" rel="noopener noreferrer">
                                                        <ExternalLink className="h-3.5 w-3.5" aria-hidden="true" />
                                                        <span>Lihat Penuh</span>
                                                    </a>
                                                </Button>
                                                <Button asChild variant="outline" size="sm" className="h-9 gap-1.5 text-xs">
                                                    <a href={aset.foto_unduh_url}>
                                                        <Download className="h-3.5 w-3.5" aria-hidden="true" />
                                                        <span>Unduh</span>
                                                    </a>
                                                </Button>
                                            </div>
                                        </div>
                                    ) : (
                                        <p className="text-muted-foreground mt-2 text-xs">Belum ada foto barang yang diunggah.</p>
                                    )}
                                </div>

                                <div className="bg-surface-subtle border-border rounded-xl border p-4">
                                    <p className="text-foreground text-xs font-semibold">Dokumen Bukti / Nota Perolehan</p>
                                    {aset.bukti_url && aset.bukti_unduh_url ? (
                                        <div className="mt-3 space-y-3">
                                            <div className="border-border flex items-center gap-2.5 rounded-lg border bg-white p-3">
                                                <FileText className="text-primary h-5 w-5 shrink-0" aria-hidden="true" />
                                                <span className="text-foreground min-w-0 truncate text-xs font-medium">
                                                    {aset.bukti_nama ?? 'Dokumen bukti perolehan'}
                                                </span>
                                            </div>
                                            <div className="flex flex-wrap gap-2">
                                                <Button asChild variant="outline" size="sm" className="h-9 gap-1.5 text-xs">
                                                    <a href={aset.bukti_url} target="_blank" rel="noopener noreferrer">
                                                        <ExternalLink className="h-3.5 w-3.5" aria-hidden="true" />
                                                        <span>Buka Berkas</span>
                                                    </a>
                                                </Button>
                                                <Button asChild variant="outline" size="sm" className="h-9 gap-1.5 text-xs">
                                                    <a href={aset.bukti_unduh_url}>
                                                        <Download className="h-3.5 w-3.5" aria-hidden="true" />
                                                        <span>Unduh</span>
                                                    </a>
                                                </Button>
                                            </div>
                                        </div>
                                    ) : (
                                        <p className="text-muted-foreground mt-2 text-xs">Belum ada nota atau dokumen bukti perolehan yang diunggah.</p>
                                    )}
                                </div>
                            </div>
                        </section>

                        {penyusutanAktif && (
                            <section className="bg-card border-border rounded-2xl border p-5">
                                <div className="flex flex-wrap items-center justify-between gap-2">
                                    <div>
                                        <h2 className="text-foreground text-base font-semibold">Penyusutan Garis Lurus</h2>
                                        <p className="text-muted-foreground mt-0.5 text-xs">
                                            {aset.umur_ekonomis_bulan === 0
                                                ? 'Aset dengan umur ekonomis 0 bulan tidak mengalami penyusutan.'
                                                : 'Penyusutan dimulai pada bulan berikutnya setelah tanggal perolehan dan dijalankan manual per periode.'}
                                        </p>
                                    </div>
                                    <Button asChild variant="outline" size="sm" className="h-9 gap-1.5 text-xs">
                                        <Link href={route('umum.aset.penyusutan.index')}>
                                            <TrendingDown className="h-3.5 w-3.5" aria-hidden="true" />
                                            <span>Buka Modul Penyusutan</span>
                                        </Link>
                                    </Button>
                                </div>

                                {aset.umur_ekonomis_bulan === 0 ? (
                                    <Alert className="mt-4">
                                        <Info className="h-4 w-4" aria-hidden="true" />
                                        <AlertTitle>Aset Tidak Disusutkan</AlertTitle>
                                        <AlertDescription>
                                            Kategori {aset.kategori} memiliki masa manfaat 0 bulan sehingga nilai bukunya tetap sebesar nilai perolehan.
                                        </AlertDescription>
                                    </Alert>
                                ) : (
                                    <Tabs defaultValue="riwayat" className="mt-4 space-y-4">
                                        <TabsList>
                                            <TabsTrigger value="riwayat">
                                                Riwayat Tercatat ({formatAngka(riwayat_penyusutan.length)})
                                            </TabsTrigger>
                                            <TabsTrigger value="proyeksi">
                                                Proyeksi Jadwal ({formatAngka(proyeksi_jadwal.length)} bln)
                                            </TabsTrigger>
                                        </TabsList>

                                        <TabsContent value="riwayat">
                                            {riwayat_penyusutan.length === 0 ? (
                                                <EmptyState
                                                    title="Belum Ada Riwayat Penyusutan"
                                                    description="Penyusutan bulanan aset ini belum dijalankan pada periode akuntansi mana pun."
                                                    actionLabel="Buka Penyusutan & Periode"
                                                    actionHref={route('umum.aset.penyusutan.index')}
                                                />
                                            ) : (
                                                <>
                                                    <div className="space-y-2.5 md:hidden">
                                                        {riwayat_penyusutan.map((r) => (
                                                            <div key={r.id} className="bg-surface-subtle rounded-xl p-3 text-xs">
                                                                <div className="flex items-center justify-between gap-2">
                                                                    <span className="text-foreground font-semibold">{r.periode_label}</span>
                                                                    <span className="text-muted-foreground tabular-nums">
                                                                        Bulan {r.bulan_ke}/{aset.umur_ekonomis_bulan}
                                                                    </span>
                                                                </div>
                                                                <div className="mt-2 grid grid-cols-2 gap-2">
                                                                    <div>
                                                                        <p className="text-muted-foreground">Beban Susut</p>
                                                                        <p className="text-foreground font-medium tabular-nums">
                                                                            {formatRupiah(r.jumlah_susut)}
                                                                        </p>
                                                                    </div>
                                                                    <div className="text-right">
                                                                        <p className="text-muted-foreground">Nilai Buku Akhir</p>
                                                                        <p className="text-foreground font-semibold tabular-nums">
                                                                            {formatRupiah(r.nilai_buku_setelah)}
                                                                        </p>
                                                                    </div>
                                                                </div>
                                                            </div>
                                                        ))}
                                                    </div>
                                                    <div className="hidden md:block">
                                                        <DataTable
                                                            columns={kolomRiwayat}
                                                            data={riwayat_penyusutan}
                                                            keyExtractor={(r) => r.id}
                                                            enableColumnVisibility={false}
                                                        />
                                                    </div>
                                                </>
                                            )}
                                        </TabsContent>

                                        <TabsContent value="proyeksi">
                                            {proyeksi_jadwal.length === 0 ? (
                                                <EmptyState
                                                    title="Proyeksi Tidak Tersedia"
                                                    description="Tidak ada dasar penyusutan yang dihitung untuk aset ini."
                                                />
                                            ) : (
                                                <>
                                                    <div className="space-y-2.5 md:hidden">
                                                        {proyeksi_jadwal.slice(0, 24).map((p) => (
                                                            <div key={p.bulan_ke} className="bg-surface-subtle rounded-xl p-3 text-xs">
                                                                <div className="flex items-center justify-between gap-2">
                                                                    <span className="text-foreground font-semibold">
                                                                        Bulan {p.bulan_ke} ({p.periode_label})
                                                                    </span>
                                                                    <span className="text-foreground font-medium tabular-nums">
                                                                        {formatRupiah(p.jumlah_susut)}
                                                                    </span>
                                                                </div>
                                                                <div className="text-muted-foreground mt-1 flex justify-between tabular-nums">
                                                                    <span>Akum: {formatRupiah(p.akumulasi_setelah)}</span>
                                                                    <span>Buku: {formatRupiah(p.nilai_buku_setelah)}</span>
                                                                </div>
                                                            </div>
                                                        ))}
                                                    </div>
                                                    <div className="hidden md:block">
                                                        <DataTable
                                                            columns={kolomProyeksi}
                                                            data={proyeksi_jadwal}
                                                            keyExtractor={(p) => p.bulan_ke}
                                                            perPage={12}
                                                            enableColumnVisibility={false}
                                                        />
                                                    </div>
                                                </>
                                            )}
                                        </TabsContent>
                                    </Tabs>
                                )}
                            </section>
                        )}
                    </div>

                    {/* Kolom Kanan 1/3 */}
                    <div className="min-w-0 space-y-5">
                        {penyusutanAktif ? (
                            <section className="bg-card border-border rounded-2xl border p-5">
                                <h2 className="text-foreground text-base font-semibold">Ringkasan Nilai Buku</h2>
                                <dl className="mt-4 space-y-3 text-sm">
                                    <div className="flex items-baseline justify-between gap-3">
                                        <dt className="text-muted-foreground text-xs">Nilai Perolehan</dt>
                                        <dd className="text-foreground">
                                            <NominalRupiah nilai={aset.nilai_perolehan} varian="subkartu" />
                                        </dd>
                                    </div>
                                    <div className="flex items-baseline justify-between gap-3">
                                        <dt className="text-muted-foreground text-xs">
                                            Nilai Residu ({aset.nilai_residu_persen}%)
                                        </dt>
                                        <dd className="text-foreground">
                                            <NominalRupiah nilai={aset.nilai_residu} varian="subkartu" />
                                        </dd>
                                    </div>
                                    <div className="flex items-baseline justify-between gap-3">
                                        <dt className="text-muted-foreground text-xs">Akumulasi Penyusutan</dt>
                                        <dd className="text-foreground">
                                            <NominalRupiah nilai={aset.akumulasi_penyusutan} varian="subkartu" />
                                        </dd>
                                    </div>
                                    <div className="border-border flex items-baseline justify-between gap-3 border-t pt-3">
                                        <dt className="text-foreground text-xs font-semibold">Nilai Buku Saat Ini</dt>
                                        <dd className="text-primary">
                                            <NominalRupiah nilai={aset.nilai_buku} varian="kpi" />
                                        </dd>
                                    </div>
                                </dl>
                                <p className="text-muted-foreground mt-3 text-xs tabular-nums">
                                    {aset.umur_ekonomis_bulan === 0
                                        ? 'Kategori tidak disusutkan'
                                        : `${aset.jumlah_periode_susut} dari ${aset.umur_ekonomis_bulan} bulan telah disusutkan`}
                                </p>
                            </section>
                        ) : (
                            <section className="bg-card border-border rounded-2xl border p-5">
                                <h2 className="text-foreground text-base font-semibold">Informasi Perolehan</h2>
                                <dl className="mt-4 space-y-3 text-sm">
                                    <div className="border-border border-b pb-3">
                                        <dt className="text-muted-foreground text-xs">Nilai Perolehan</dt>
                                        <dd className="text-primary mt-1">
                                            <NominalRupiah nilai={aset.nilai_perolehan} varian="kpi" />
                                        </dd>
                                    </div>
                                    <div className="flex items-baseline justify-between gap-3">
                                        <dt className="text-muted-foreground text-xs">Tanggal Perolehan</dt>
                                        <dd className="text-foreground font-medium tabular-nums">{aset.tanggal_perolehan_label}</dd>
                                    </div>
                                    <div className="flex items-baseline justify-between gap-3">
                                        <dt className="text-muted-foreground text-xs">Sumber Perolehan</dt>
                                        <dd className="text-foreground font-medium">{aset.sumber_perolehan ?? '-'}</dd>
                                    </div>
                                </dl>
                            </section>
                        )}

                        <section className="bg-card border-border rounded-2xl border p-5">
                            <h2 className="text-foreground text-base font-semibold">Identitas &amp; Label Stiker QR</h2>
                            <p className="text-muted-foreground mt-0.5 text-xs">
                                Pemindaian QR membuka halaman verifikasi publik tanpa menampilkan nominal keuangan atau nama pengelola.
                            </p>

                            <div className="bg-surface-subtle border-border mt-4 flex flex-col items-center rounded-xl border p-4 text-center">
                                <img
                                    src={aset.qr_data_uri}
                                    width={144}
                                    height={144}
                                    alt={`Kode QR verifikasi aset ${aset.nomor_aset}`}
                                    className="border-border rounded-lg border bg-white p-1.5"
                                />
                                <p className="text-foreground mt-2 font-mono text-xs font-semibold">{aset.nomor_aset}</p>
                            </div>

                            <div className="mt-4 flex flex-col gap-2">
                                <Button type="button" onClick={() => setPratinjauStiker(true)} className="h-10 w-full gap-1.5 sm:h-9">
                                    <QrCode className="h-4 w-4" aria-hidden="true" />
                                    <span>Cetak Stiker Satuan (70x40 mm)</span>
                                </Button>
                                <Button asChild variant="outline" className="h-10 w-full gap-1.5 sm:h-9">
                                    <a href={aset.url_verifikasi_publik} target="_blank" rel="noopener noreferrer">
                                        <ExternalLink className="h-4 w-4" aria-hidden="true" />
                                        <span>Buka Halaman Verifikasi Publik</span>
                                    </a>
                                </Button>
                            </div>
                        </section>

                        <section className="bg-card border-border rounded-2xl border p-5">
                            <div className="flex items-start justify-between gap-2">
                                <div>
                                    <h2 className="text-foreground text-base font-semibold">Alur Hapus Buku</h2>
                                    <p className="text-muted-foreground mt-0.5 text-xs">
                                        Menghapusbukukan aset wajib melalui alasan tertulis dan persetujuan pejabat berwenang lain.
                                    </p>
                                </div>
                                {aset.status === 'dihapusbukukan' ? (
                                    <StatusBadge status="dibatalkan" variant="dibatalkan" label="Dihapusbukukan" />
                                ) : aset.hapus_buku_status === 'menunggu' ? (
                                    <StatusBadge status="menunggu" variant="warning" label="Menunggu ACC" />
                                ) : aset.hapus_buku_status === 'ditolak' ? (
                                    <StatusBadge status="ditolak" variant="ditolak" label="Ditolak" />
                                ) : (
                                    <StatusBadge status="aktif" variant="aktif" label="Aktif" />
                                )}
                            </div>

                            {aset.hapus_buku_alasan && (
                                <div className="bg-surface-subtle border-border mt-4 space-y-2 rounded-xl border p-3.5 text-xs">
                                    <div>
                                        <span className="text-muted-foreground">Diajukan oleh: </span>
                                        <strong className="text-foreground">{aset.hapus_buku_diminta_nama ?? '-'}</strong>
                                        {aset.hapus_buku_diminta_at && (
                                            <span className="text-muted-foreground"> ({aset.hapus_buku_diminta_at} WIB)</span>
                                        )}
                                    </div>
                                    <p className="text-foreground">
                                        <span className="text-muted-foreground">Alasan: </span>
                                        {aset.hapus_buku_alasan}
                                    </p>
                                    {aset.hapus_buku_diputuskan_nama && (
                                        <div className="border-border border-t pt-2">
                                            <span className="text-muted-foreground">Diputuskan oleh: </span>
                                            <strong className="text-foreground">{aset.hapus_buku_diputuskan_nama}</strong>
                                            {aset.hapus_buku_diputuskan_at && (
                                                <span className="text-muted-foreground"> ({aset.hapus_buku_diputuskan_at} WIB)</span>
                                            )}
                                            {aset.hapus_buku_catatan && (
                                                <p className="text-foreground mt-1">Catatan: {aset.hapus_buku_catatan}</p>
                                            )}
                                        </div>
                                    )}
                                </div>
                            )}

                            <div className="mt-4 space-y-2">
                                {aset.hapus_buku_status === 'menunggu' && akses.adalah_pengaju_hapus_buku && (
                                    <Alert>
                                        <Info className="h-4 w-4" aria-hidden="true" />
                                        <AlertDescription className="text-xs">
                                            Anda adalah pengaju hapus buku aset ini. Keputusan persetujuan harus dilakukan oleh pejabat berwenang lain sesuai prinsip pembuat tidak menyetujui ajuan sendiri.
                                        </AlertDescription>
                                    </Alert>
                                )}

                                {akses.boleh_putuskan_hapus_buku && (
                                    <div className="grid gap-2 sm:grid-cols-2">
                                        <Button
                                            type="button"
                                            onClick={() => bukaDialogPutuskan('setujui')}
                                            className="h-10 gap-1.5 sm:h-9"
                                        >
                                            <CheckCircle2 className="h-4 w-4" aria-hidden="true" />
                                            <span>Setujui</span>
                                        </Button>
                                        <Button
                                            type="button"
                                            variant="outline"
                                            onClick={() => bukaDialogPutuskan('tolak')}
                                            className="text-destructive border-destructive/40 hover:bg-destructive-soft h-10 gap-1.5 sm:h-9"
                                        >
                                            <XCircle className="h-4 w-4" aria-hidden="true" />
                                            <span>Tolak</span>
                                        </Button>
                                    </div>
                                )}

                                {akses.boleh_ajukan_hapus_buku && (
                                    <Button
                                        type="button"
                                        variant="outline"
                                        onClick={() => {
                                            formAjukanHapus.clearErrors();
                                            setDialogAjuanHapusTerbuka(true);
                                        }}
                                        className="text-destructive border-destructive/40 hover:bg-destructive-soft h-10 w-full gap-1.5 sm:h-9"
                                    >
                                        <Ban className="h-4 w-4" aria-hidden="true" />
                                        <span>Ajukan Hapus Buku</span>
                                    </Button>
                                )}
                            </div>
                        </section>
                    </div>
                </div>
            </div>

            {/* Dialog Perbarui Aset */}
            <Dialog open={dialogEditTerbuka} onOpenChange={setDialogEditTerbuka}>
                <DialogContent className="max-h-[90vh] overflow-y-auto sm:max-w-2xl">
                    <DialogHeader>
                        <DialogTitle>Perbarui Data Aset {aset.nomor_aset}</DialogTitle>
                        <DialogDescription>
                            Pembaruan kondisi fisik, lokasi, penanggung jawab, dan kelengkapan berkas dicatat dalam log audit.
                        </DialogDescription>
                    </DialogHeader>

                    <form onSubmit={kirimEdit} className="space-y-4">
                        {aset.sudah_disusutkan && (
                            <Alert>
                                <Info className="h-4 w-4" aria-hidden="true" />
                                <AlertTitle>Kolom Akuntansi Terkunci</AlertTitle>
                                <AlertDescription className="text-xs">
                                    Karena aset ini sudah memiliki riwayat penyusutan, kolom Kategori Aset, Tanggal Perolehan, dan Nilai Perolehan tidak dapat diubah.
                                </AlertDescription>
                            </Alert>
                        )}

                        {Object.values(formEdit.errors).length > 0 && (
                            <Alert variant="destructive">
                                <AlertCircle className="h-4 w-4" aria-hidden="true" />
                                <AlertDescription>
                                    {Object.values(formEdit.errors)[0] ?? 'Periksa kembali isian yang bermasalah.'}
                                </AlertDescription>
                            </Alert>
                        )}

                        <div className="grid gap-4 sm:grid-cols-2">
                            <div className="space-y-1.5">
                                <Label htmlFor="edit-kategori">Kategori Aset</Label>
                                <Select
                                    value={formEdit.data.kategori_aset_id}
                                    onValueChange={(v) => formEdit.setData('kategori_aset_id', v)}
                                    disabled={aset.sudah_disusutkan}
                                >
                                    <SelectTrigger id="edit-kategori" className="h-9">
                                        <SelectValue />
                                    </SelectTrigger>
                                    <SelectContent>
                                        {kategori_list.map((k) => (
                                            <SelectItem key={k.id} value={String(k.id)}>
                                                {k.kode} - {k.nama}
                                            </SelectItem>
                                        ))}
                                    </SelectContent>
                                </Select>
                            </div>

                            <div className="space-y-1.5">
                                <Label htmlFor="edit-kondisi">Kondisi Aset (wajib)</Label>
                                <Select value={formEdit.data.kondisi_id} onValueChange={(v) => formEdit.setData('kondisi_id', v)}>
                                    <SelectTrigger id="edit-kondisi" className="h-9">
                                        <SelectValue />
                                    </SelectTrigger>
                                    <SelectContent>
                                        {kondisi_list.map((k) => (
                                            <SelectItem key={k.id} value={String(k.id)}>
                                                {k.nama}
                                            </SelectItem>
                                        ))}
                                    </SelectContent>
                                </Select>
                            </div>
                        </div>

                        <div className="space-y-1.5">
                            <Label htmlFor="edit-nama">Nama Aset / Barang (wajib)</Label>
                            <Input
                                id="edit-nama"
                                value={formEdit.data.nama}
                                onChange={(e) => formEdit.setData('nama', e.target.value)}
                                maxLength={160}
                            />
                        </div>

                        <div className="grid gap-4 sm:grid-cols-3">
                            <div className="space-y-1.5">
                                <Label htmlFor="edit-merk">Merk / Tipe</Label>
                                <Input
                                    id="edit-merk"
                                    value={formEdit.data.merk_tipe}
                                    onChange={(e) => formEdit.setData('merk_tipe', e.target.value)}
                                />
                            </div>
                            <div className="space-y-1.5">
                                <Label htmlFor="edit-seri">Nomor Seri</Label>
                                <Input
                                    id="edit-seri"
                                    value={formEdit.data.nomor_seri}
                                    onChange={(e) => formEdit.setData('nomor_seri', e.target.value)}
                                />
                            </div>
                            <div className="space-y-1.5">
                                <Label htmlFor="edit-sumber">Sumber Perolehan</Label>
                                <Select
                                    value={formEdit.data.sumber_perolehan || 'kosong'}
                                    onValueChange={(v) => formEdit.setData('sumber_perolehan', v === 'kosong' ? '' : v)}
                                >
                                    <SelectTrigger id="edit-sumber" className="h-9">
                                        <SelectValue />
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
                                <Label htmlFor="edit-tanggal">Tanggal Perolehan</Label>
                                <Input
                                    id="edit-tanggal"
                                    type="date"
                                    value={formEdit.data.tanggal_perolehan}
                                    onChange={(e) => formEdit.setData('tanggal_perolehan', e.target.value)}
                                    disabled={aset.sudah_disusutkan}
                                />
                            </div>

                            <InputRupiah
                                id="edit-nilai"
                                label="Nilai Perolehan"
                                required
                                value={formEdit.data.nilai_perolehan}
                                onChange={(nilai) => formEdit.setData('nilai_perolehan', nilai)}
                                disabled={aset.sudah_disusutkan}
                                error={formEdit.errors.nilai_perolehan}
                            />
                        </div>

                        <div className="grid gap-4 sm:grid-cols-2">
                            <div className="space-y-1.5">
                                <Label htmlFor="edit-lokasi">Lokasi Penempatan (wajib)</Label>
                                <Input
                                    id="edit-lokasi"
                                    value={formEdit.data.lokasi}
                                    onChange={(e) => formEdit.setData('lokasi', e.target.value)}
                                />
                            </div>
                            <div className="space-y-1.5">
                                <Label htmlFor="edit-bidang">Bidang Terkait</Label>
                                <Select
                                    value={formEdit.data.bidang_id || 'umum_lembaga'}
                                    onValueChange={(v) => formEdit.setData('bidang_id', v === 'umum_lembaga' ? '' : v)}
                                >
                                    <SelectTrigger id="edit-bidang" className="h-9">
                                        <SelectValue />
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
                                <Label htmlFor="edit-pj-user">Penanggung Jawab (Pengguna Internal)</Label>
                                <Select
                                    value={formEdit.data.penanggung_jawab_id || 'none'}
                                    onValueChange={(v) => {
                                        const dipilih = pengguna_list.find((u) => String(u.id) === v);
                                        formEdit.setData((prev) => ({
                                            ...prev,
                                            penanggung_jawab_id: v === 'none' ? '' : v,
                                            penanggung_jawab_nama:
                                                v !== 'none' && dipilih ? dipilih.nama : prev.penanggung_jawab_nama,
                                        }));
                                    }}
                                >
                                    <SelectTrigger id="edit-pj-user" className="h-9">
                                        <SelectValue />
                                    </SelectTrigger>
                                    <SelectContent>
                                        <SelectItem value="none">Tidak ditautkan</SelectItem>
                                        {pengguna_list.map((u) => (
                                            <SelectItem key={u.id} value={String(u.id)}>
                                                {u.nama}
                                            </SelectItem>
                                        ))}
                                    </SelectContent>
                                </Select>
                            </div>
                            <div className="space-y-1.5">
                                <Label htmlFor="edit-pj-nama">Nama Penanggung Jawab</Label>
                                <Input
                                    id="edit-pj-nama"
                                    value={formEdit.data.penanggung_jawab_nama}
                                    onChange={(e) => formEdit.setData('penanggung_jawab_nama', e.target.value)}
                                />
                            </div>
                        </div>

                        <div className="space-y-1.5">
                            <Label htmlFor="edit-keterangan">Keterangan</Label>
                            <textarea
                                id="edit-keterangan"
                                rows={2}
                                value={formEdit.data.keterangan}
                                onChange={(e) => formEdit.setData('keterangan', e.target.value)}
                                className="border-input bg-background focus-visible:ring-ring w-full rounded-lg border px-3 py-2 text-sm focus-visible:ring-2 focus-visible:outline-none"
                            />
                        </div>

                        <div className="grid gap-4 sm:grid-cols-2">
                            <div className="space-y-1.5">
                                <Label htmlFor="edit-foto">Ganti Foto Barang (Opsional)</Label>
                                <Input
                                    id="edit-foto"
                                    type="file"
                                    accept="image/jpeg,image/png,image/webp"
                                    onChange={(e) => formEdit.setData('foto', e.target.files?.[0] ?? null)}
                                />
                            </div>
                            <div className="space-y-1.5">
                                <Label htmlFor="edit-bukti">Ganti Bukti Perolehan (Opsional)</Label>
                                <Input
                                    id="edit-bukti"
                                    type="file"
                                    accept=".pdf,image/jpeg,image/png,image/webp"
                                    onChange={(e) => formEdit.setData('bukti', e.target.files?.[0] ?? null)}
                                />
                            </div>
                        </div>

                        <DialogFooter>
                            <Button type="button" variant="outline" onClick={() => setDialogEditTerbuka(false)}>
                                Batal
                            </Button>
                            <Button type="submit" disabled={formEdit.processing} className="gap-1.5">
                                {formEdit.processing && <Loader2 className="h-4 w-4 animate-spin" aria-hidden="true" />}
                                <span>Simpan Perubahan</span>
                            </Button>
                        </DialogFooter>
                    </form>
                </DialogContent>
            </Dialog>

            {/* Dialog Ajukan Hapus Buku */}
            <Dialog open={dialogAjuanHapusTerbuka} onOpenChange={setDialogAjuanHapusTerbuka}>
                <DialogContent className="sm:max-w-md">
                    <DialogHeader>
                        <DialogTitle>Ajukan Hapus Buku Aset</DialogTitle>
                        <DialogDescription>
                            Aset {aset.nomor_aset} tidak dihapus dari database, melainkan ditandai dihapusbukukan setelah disetujui pejabat berwenang lain.
                        </DialogDescription>
                    </DialogHeader>
                    <form onSubmit={kirimAjukanHapus} className="space-y-4">
                        <div className="space-y-1.5">
                            <Label htmlFor="alasan-hapus-buku">Alasan Hapus Buku (wajib, min 5 karakter)</Label>
                            <textarea
                                id="alasan-hapus-buku"
                                rows={3}
                                value={formAjukanHapus.data.alasan}
                                onChange={(e) => formAjukanHapus.setData('alasan', e.target.value)}
                                placeholder="Contoh: Rusak berat tidak ekonomis diperbaiki sesuai berita acara pemeriksaan"
                                className="border-input bg-background focus-visible:ring-ring w-full rounded-lg border px-3 py-2 text-sm focus-visible:ring-2 focus-visible:outline-none"
                            />
                            {formAjukanHapus.errors.alasan && (
                                <p role="alert" className="text-destructive text-xs font-medium">
                                    {formAjukanHapus.errors.alasan}
                                </p>
                            )}
                        </div>
                        <DialogFooter>
                            <Button type="button" variant="outline" onClick={() => setDialogAjuanHapusTerbuka(false)}>
                                Batal
                            </Button>
                            <Button type="submit" variant="destructive" disabled={formAjukanHapus.processing}>
                                Kirim Pengajuan
                            </Button>
                        </DialogFooter>
                    </form>
                </DialogContent>
            </Dialog>

            {/* Dialog Putuskan Hapus Buku */}
            <Dialog open={Boolean(dialogPutuskanTerbuka)} onOpenChange={(open) => !open && setDialogPutuskanTerbuka(null)}>
                <DialogContent className="sm:max-w-md">
                    <DialogHeader>
                        <DialogTitle>
                            {dialogPutuskanTerbuka === 'setujui' ? 'Setujui Hapus Buku Aset' : 'Tolak Pengajuan Hapus Buku'}
                        </DialogTitle>
                        <DialogDescription>
                            {dialogPutuskanTerbuka === 'setujui'
                                ? `Aset ${aset.nomor_aset} akan berstatus Dihapusbukukan dan otomatis dilewati pada perhitungan penyusutan periode mendatang.`
                                : `Pengajuan hapus buku aset ${aset.nomor_aset} akan ditolak dan status aset tetap Aktif.`}
                        </DialogDescription>
                    </DialogHeader>
                    <form onSubmit={kirimPutuskan} className="space-y-4">
                        <div className="space-y-1.5">
                            <Label htmlFor="catatan-putusan">
                                {dialogPutuskanTerbuka === 'tolak' ? 'Alasan Penolakan (wajib)' : 'Catatan Keputusan (opsional)'}
                            </Label>
                            <textarea
                                id="catatan-putusan"
                                rows={3}
                                value={formPutuskan.data.catatan}
                                onChange={(e) => formPutuskan.setData('catatan', e.target.value)}
                                className="border-input bg-background focus-visible:ring-ring w-full rounded-lg border px-3 py-2 text-sm focus-visible:ring-2 focus-visible:outline-none"
                            />
                            {formPutuskan.errors.catatan && (
                                <p role="alert" className="text-destructive text-xs font-medium">
                                    {formPutuskan.errors.catatan}
                                </p>
                            )}
                            {(formPutuskan.errors as Record<string, string | undefined>).maker_checker && (
                                <p role="alert" className="text-destructive text-xs font-medium">
                                    {(formPutuskan.errors as Record<string, string | undefined>).maker_checker}
                                </p>
                            )}
                        </div>
                        <DialogFooter>
                            <Button type="button" variant="outline" onClick={() => setDialogPutuskanTerbuka(null)}>
                                Batal
                            </Button>
                            <Button
                                type="submit"
                                variant={dialogPutuskanTerbuka === 'tolak' ? 'destructive' : 'default'}
                                disabled={formPutuskan.processing}
                            >
                                {dialogPutuskanTerbuka === 'setujui' ? 'Ya, Setujui Hapus Buku' : 'Ya, Tolak Pengajuan'}
                            </Button>
                        </DialogFooter>
                    </form>
                </DialogContent>
            </Dialog>

            <PratinjauPdfModal
                terbuka={pratinjauStiker}
                onTutup={() => setPratinjauStiker(false)}
                judul={`Stiker QR Aset ${aset.nomor_aset}`}
                subjudul={`${aset.nama} (Label tunggal 70x40 mm)`}
                urlLihat={urlStikerSatuan}
                urlUnduh={urlStikerSatuan}
            />
        </AppLayout>
    );
}
