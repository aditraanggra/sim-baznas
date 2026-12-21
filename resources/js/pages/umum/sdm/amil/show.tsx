import { EmptyState, InputNIK, InputTelepon, PageHeader, StatusBadge } from '@/components/app';
import { FotoProfilCropDialog } from '@/components/profil/foto-profil-crop-dialog';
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
import { Avatar, AvatarFallback, AvatarImage } from '@/components/ui/avatar';
import { Button } from '@/components/ui/button';
import { DatePicker } from '@/components/ui/calendar';
import { Checkbox } from '@/components/ui/checkbox';
import { Dialog, DialogContent, DialogDescription, DialogFooter, DialogHeader, DialogTitle } from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';
import { Sheet, SheetContent, SheetDescription, SheetFooter, SheetHeader, SheetTitle } from '@/components/ui/sheet';
import { useInitials } from '@/hooks/use-initials';
import AppLayout from '@/layouts/app-layout';
import { type BreadcrumbItem } from '@/types';
import { Head, Link, router, useForm } from '@inertiajs/react';
import {
    Archive,
    ArrowLeft,
    Briefcase,
    Camera,
    Download,
    ExternalLink,
    FileText,
    Lock,
    Pencil,
    Plus,
    Power,
    Trash2,
    UserCheck,
} from 'lucide-react';
import * as React from 'react';

interface StatusBerlakuInfo {
    kode: string;
    label: string;
    sisa_hari: number | null;
    berlaku_sampai: string | null;
    berlaku_sampai_iso: string | null;
    nomor: string | null;
}

interface DokumenAmilItem {
    id: number;
    jenis: string;
    jenis_label: string;
    adalah_jenis_sk: boolean;
    judul: string;
    nomor_dokumen: string | null;
    tanggal_terbit: string | null;
    tanggal_terbit_iso: string | null;
    berlaku_mulai: string | null;
    berlaku_mulai_iso: string | null;
    berlaku_sampai: string | null;
    berlaku_sampai_iso: string | null;
    adalah_sk_aktif: boolean;
    status_berlaku: StatusBerlakuInfo;
    keterangan: string | null;
    punya_berkas: boolean;
    nama_berkas: string | null;
    berkas_lihat_url: string | null;
    berkas_unduh_url: string | null;
}

interface Props {
    amil: {
        id: number;
        nip: string | null;
        nama: string;
        avatar_url: string | null;
        punya_foto: boolean;
        nik_masked: string | null;
        punya_nik: boolean;
        tempat_lahir: string | null;
        tanggal_lahir: string | null;
        tanggal_lahir_label: string | null;
        jenis_kelamin: string | null;
        jenis_kelamin_label: string | null;
        pendidikan_terakhir: string | null;
        alamat: string | null;
        telepon: string | null;
        email: string | null;
        jabatan_id: number | null;
        jabatan_nama: string | null;
        jabatan_catatan: string | null;
        bidang_id: number | null;
        bidang_nama: string | null;
        status_kepegawaian: string;
        status_kepegawaian_label: string | null;
        status_aktif: string;
        status_aktif_label: string;
        tanggal_masuk: string | null;
        tanggal_masuk_label: string | null;
        tanggal_berhenti: string | null;
        tanggal_berhenti_label: string | null;
        nomor_sk_terakhir: string | null;
        status_sk: StatusBerlakuInfo;
        catatan: string | null;
        user: {
            id: number;
            name: string;
            username: string | null;
            email: string;
            status: string;
            peran_label: string[];
        } | null;
    };
    dokumen: DokumenAmilItem[];
    daftar_jabatan: { id: number; kode: string; nama: string; kelompok: string; bidang_id: number | null }[];
    daftar_bidang: { id: number; kode: string; nama: string }[];
    users_tersedia: { id: number; name: string; username: string | null; email: string }[];
    opsi: {
        status_kepegawaian: { kode: string; nama: string }[];
        status_aktif: { kode: string; nama: string }[];
        jenis_kelamin: { kode: string; nama: string }[];
        pendidikan: string[];
        dokumen_jenis: { kode: string; nama: string; adalah_sk: boolean }[];
    };
    akses: {
        boleh_kelola: boolean;
        boleh_lihat_sensitif: boolean;
    };
}

function varianStatusAktif(kode: string): 'aktif' | 'warning' | 'draft' | 'danger' {
    if (kode === 'aktif') return 'aktif';
    if (kode === 'cuti') return 'warning';
    if (kode === 'berhenti') return 'danger';
    return 'draft';
}

function varianStatusSk(kode: string): 'aktif' | 'warning' | 'danger' | 'draft' {
    if (kode === 'aktif' || kode === 'tanpa_batas') return 'aktif';
    if (kode === 'segera_habis') return 'warning';
    if (kode === 'kedaluwarsa') return 'danger';
    return 'draft';
}

export default function AmilShow({ amil, dokumen, daftar_jabatan, daftar_bidang, users_tersedia, opsi, akses }: Props) {
    const getInitials = useInitials();
    const inputFotoRef = React.useRef<HTMLInputElement>(null);
    const inputBerkasDokRef = React.useRef<HTMLInputElement>(null);

    const [berkasCrop, setBerkasCrop] = React.useState<File | null>(null);
    const [mengunggahFoto, setMengunggahFoto] = React.useState(false);
    const [galatFoto, setGalatFoto] = React.useState<string | null>(null);

    const [sheetUbahTerbuka, setSheetUbahTerbuka] = React.useState(false);
    const [dialogStatusTerbuka, setDialogStatusTerbuka] = React.useState(false);
    const [sheetDokumenTerbuka, setSheetDokumenTerbuka] = React.useState(false);
    const [targetArsip, setTargetArsip] = React.useState<DokumenAmilItem | null>(null);

    const [dokumenForm, setDokumenForm] = React.useState<{
        id: string;
        jenis: string;
        judul: string;
        nomor_dokumen: string;
        tanggal_terbit: string;
        berlaku_mulai: string;
        berlaku_sampai: string;
        adalah_sk_aktif: boolean;
        keterangan: string;
        berkas: File | null;
    }>({
        id: '',
        jenis: 'sk_pengangkatan',
        judul: '',
        nomor_dokumen: '',
        tanggal_terbit: '',
        berlaku_mulai: '',
        berlaku_sampai: '',
        adalah_sk_aktif: true,
        keterangan: '',
        berkas: null,
    });
    const [dokumenErrors, setDokumenErrors] = React.useState<Record<string, string>>({});
    const [menyimpanDokumen, setMenyimpanDokumen] = React.useState(false);

    const breadcrumbs: BreadcrumbItem[] = [
        { title: 'SDM, Administrasi & Umum', href: '/umum' },
        { title: 'Data Amil', href: '/umum/sdm/amil' },
        { title: amil.nama, href: `/umum/sdm/amil/${amil.id}` },
    ];

    const formUbah = useForm<{
        id: number;
        nip: string;
        nama: string;
        nik: string;
        hapus_nik: boolean;
        tempat_lahir: string;
        tanggal_lahir: string;
        jenis_kelamin: string;
        telepon: string;
        email: string;
        pendidikan_terakhir: string;
        alamat: string;
        jabatan_id: string;
        jabatan_catatan: string;
        bidang_id: string;
        status_kepegawaian: string;
        status_aktif: string;
        tanggal_masuk: string;
        nomor_sk_terakhir: string;
        user_id: string;
        catatan: string;
    }>({
        id: amil.id,
        nip: amil.nip ?? '',
        nama: amil.nama,
        nik: '',
        hapus_nik: false,
        tempat_lahir: amil.tempat_lahir ?? '',
        tanggal_lahir: amil.tanggal_lahir ?? '',
        jenis_kelamin: amil.jenis_kelamin ?? '',
        telepon: amil.telepon ?? '',
        email: amil.email ?? '',
        pendidikan_terakhir: amil.pendidikan_terakhir ?? '',
        alamat: amil.alamat ?? '',
        jabatan_id: amil.jabatan_id ? String(amil.jabatan_id) : '',
        jabatan_catatan: amil.jabatan_catatan ?? '',
        bidang_id: amil.bidang_id ? String(amil.bidang_id) : '',
        status_kepegawaian: amil.status_kepegawaian || 'tetap',
        status_aktif: amil.status_aktif || 'aktif',
        tanggal_masuk: amil.tanggal_masuk ?? '',
        nomor_sk_terakhir: amil.nomor_sk_terakhir ?? '',
        user_id: amil.user ? String(amil.user.id) : '',
        catatan: amil.catatan ?? '',
    });

    const formStatus = useForm<{
        status_aktif: string;
        tanggal_berhenti: string;
        catatan: string;
    }>({
        status_aktif: amil.status_aktif,
        tanggal_berhenti: amil.tanggal_berhenti ?? '',
        catatan: amil.catatan ?? '',
    });

    const bukaUbahData = () => {
        formUbah.clearErrors();
        formUbah.setData({
            id: amil.id,
            nip: amil.nip ?? '',
            nama: amil.nama,
            nik: '',
            hapus_nik: false,
            tempat_lahir: amil.tempat_lahir ?? '',
            tanggal_lahir: amil.tanggal_lahir ?? '',
            jenis_kelamin: amil.jenis_kelamin ?? '',
            telepon: amil.telepon ?? '',
            email: amil.email ?? '',
            pendidikan_terakhir: amil.pendidikan_terakhir ?? '',
            alamat: amil.alamat ?? '',
            jabatan_id: amil.jabatan_id ? String(amil.jabatan_id) : '',
            jabatan_catatan: amil.jabatan_catatan ?? '',
            bidang_id: amil.bidang_id ? String(amil.bidang_id) : '',
            status_kepegawaian: amil.status_kepegawaian || 'tetap',
            status_aktif: amil.status_aktif || 'aktif',
            tanggal_masuk: amil.tanggal_masuk ?? '',
            nomor_sk_terakhir: amil.nomor_sk_terakhir ?? '',
            user_id: amil.user ? String(amil.user.id) : '',
            catatan: amil.catatan ?? '',
        });
        setSheetUbahTerbuka(true);
    };

    const kirimUbahData = (e: React.FormEvent) => {
        e.preventDefault();
        formUbah.put(route('umum.sdm.amil.update', amil.id), {
            preserveScroll: true,
            onSuccess: () => setSheetUbahTerbuka(false),
        });
    };

    const kirimUbahStatus = (e: React.FormEvent) => {
        e.preventDefault();
        formStatus.post(route('umum.sdm.amil.status', amil.id), {
            preserveScroll: true,
            onSuccess: () => setDialogStatusTerbuka(false),
        });
    };

    const tanganiPilihFoto = (e: React.ChangeEvent<HTMLInputElement>) => {
        const berkas = e.target.files?.[0];
        if (inputFotoRef.current) {
            inputFotoRef.current.value = '';
        }
        if (!berkas) return;

        if (!['image/jpeg', 'image/png', 'image/webp'].includes(berkas.type)) {
            setGalatFoto('Format foto harus JPG, PNG, atau WebP.');
            return;
        }
        if (berkas.size > 10 * 1024 * 1024) {
            setGalatFoto('Ukuran foto sebelum dipotong maksimal 10 MB.');
            return;
        }

        setGalatFoto(null);
        setBerkasCrop(berkas);
    };

    const unggahFotoHasilCrop = (berkasHasil: File) => {
        setGalatFoto(null);
        setMengunggahFoto(true);

        router.post(
            route('umum.sdm.amil.foto.store', amil.id),
            { foto: berkasHasil },
            {
                forceFormData: true,
                preserveScroll: true,
                onSuccess: () => setBerkasCrop(null),
                onError: (err) => {
                    setGalatFoto(err.foto ?? 'Gagal mengunggah foto amil.');
                    setBerkasCrop(null);
                },
                onFinish: () => setMengunggahFoto(false),
            },
        );
    };

    const hapusFoto = () => {
        setGalatFoto(null);
        setMengunggahFoto(true);
        router.delete(route('umum.sdm.amil.foto.destroy', amil.id), {
            preserveScroll: true,
            onFinish: () => setMengunggahFoto(false),
        });
    };

    const bukaTambahDokumen = () => {
        setDokumenErrors({});
        setDokumenForm({
            id: '',
            jenis: 'sk_pengangkatan',
            judul: '',
            nomor_dokumen: '',
            tanggal_terbit: '',
            berlaku_mulai: '',
            berlaku_sampai: '',
            adalah_sk_aktif: true,
            keterangan: '',
            berkas: null,
        });
        if (inputBerkasDokRef.current) {
            inputBerkasDokRef.current.value = '';
        }
        setSheetDokumenTerbuka(true);
    };

    const bukaUbahDokumen = (d: DokumenAmilItem) => {
        setDokumenErrors({});
        setDokumenForm({
            id: String(d.id),
            jenis: d.jenis,
            judul: d.judul,
            nomor_dokumen: d.nomor_dokumen ?? '',
            tanggal_terbit: d.tanggal_terbit_iso ?? '',
            berlaku_mulai: d.berlaku_mulai_iso ?? '',
            berlaku_sampai: d.berlaku_sampai_iso ?? '',
            adalah_sk_aktif: d.adalah_sk_aktif,
            keterangan: d.keterangan ?? '',
            berkas: null,
        });
        if (inputBerkasDokRef.current) {
            inputBerkasDokRef.current.value = '';
        }
        setSheetDokumenTerbuka(true);
    };

    const jenisDokumenAdalahSk = opsi.dokumen_jenis.find((j) => j.kode === dokumenForm.jenis)?.adalah_sk ?? false;

    const kirimSimpanDokumen = (e: React.FormEvent) => {
        e.preventDefault();
        setDokumenErrors({});
        setMenyimpanDokumen(true);

        const payload: Record<string, string | boolean | File | null> = {
            id: dokumenForm.id || '',
            jenis: dokumenForm.jenis,
            judul: dokumenForm.judul,
            nomor_dokumen: dokumenForm.nomor_dokumen,
            tanggal_terbit: dokumenForm.tanggal_terbit,
            berlaku_mulai: dokumenForm.berlaku_mulai,
            berlaku_sampai: dokumenForm.berlaku_sampai,
            adalah_sk_aktif: jenisDokumenAdalahSk ? dokumenForm.adalah_sk_aktif : false,
            keterangan: dokumenForm.keterangan,
        };
        if (dokumenForm.berkas) {
            payload.berkas = dokumenForm.berkas;
        }

        router.post(route('umum.sdm.amil.dokumen.store', amil.id), payload, {
            forceFormData: true,
            preserveScroll: true,
            onSuccess: () => setSheetDokumenTerbuka(false),
            onError: (err) => setDokumenErrors(err as Record<string, string>),
            onFinish: () => setMenyimpanDokumen(false),
        });
    };

    const konfirmasiArsipkanDokumen = () => {
        if (!targetArsip) return;
        router.post(
            route('umum.sdm.amil.dokumen.arsipkan', { amil: amil.id, dokumen: targetArsip.id }),
            {},
            {
                preserveScroll: true,
                onFinish: () => setTargetArsip(null),
            },
        );
    };

    return (
        <AppLayout breadcrumbs={breadcrumbs}>
            <Head title={`Profil Amil: ${amil.nama}`} />

            <div className="mx-auto flex w-full max-w-[1440px] flex-1 flex-col gap-5 p-4 sm:p-6">
                <PageHeader
                    title={amil.nama}
                    description={[amil.jabatan_nama || 'Jabatan belum ditentukan', amil.bidang_nama].filter(Boolean).join(' · ')}
                    breadcrumbs={breadcrumbs}
                    actions={
                        <>
                            <Button asChild variant="outline" className="h-9 gap-1.5">
                                <Link href={route('umum.sdm.amil.index')}>
                                    <ArrowLeft className="h-4 w-4" aria-hidden="true" />
                                    <span>Kembali</span>
                                </Link>
                            </Button>
                            {akses.boleh_kelola && (
                                <>
                                    <Button type="button" variant="outline" onClick={() => setDialogStatusTerbuka(true)} className="h-9 gap-1.5">
                                        <Power className="h-4 w-4" aria-hidden="true" />
                                        <span>Ubah Status</span>
                                    </Button>
                                    <Button type="button" onClick={bukaUbahData} className="h-9 gap-1.5">
                                        <Pencil className="h-4 w-4" aria-hidden="true" />
                                        <span>Ubah Data Amil</span>
                                    </Button>
                                </>
                            )}
                        </>
                    }
                />

                <section className="bg-card border-border rounded-2xl border p-5 shadow-xs sm:p-6">
                    <div className="flex flex-col gap-5 sm:flex-row sm:items-center sm:justify-between">
                        <div className="flex flex-col gap-4 sm:flex-row sm:items-center">
                            <div className="relative shrink-0">
                                <Avatar className="border-border h-20 w-20 overflow-hidden rounded-full border sm:h-24 sm:w-24">
                                    <AvatarImage src={amil.avatar_url ?? undefined} alt={amil.nama} />
                                    <AvatarFallback className="bg-primary-soft text-primary-hover text-xl font-semibold">
                                        {getInitials(amil.nama)}
                                    </AvatarFallback>
                                </Avatar>
                                <input
                                    ref={inputFotoRef}
                                    type="file"
                                    accept="image/jpeg,image/png,image/webp"
                                    className="sr-only"
                                    aria-label="Pilih foto amil"
                                    onChange={tanganiPilihFoto}
                                />
                            </div>

                            <div className="space-y-1.5">
                                <div className="flex flex-wrap items-center gap-2">
                                    <StatusBadge
                                        status={amil.status_aktif}
                                        variant={varianStatusAktif(amil.status_aktif)}
                                        label={amil.status_aktif_label}
                                    />
                                    <span className="bg-surface-subtle border-border text-foreground rounded-md border px-2 py-0.5 text-xs font-medium">
                                        {amil.status_kepegawaian_label || '-'}
                                    </span>
                                    <StatusBadge
                                        status={amil.status_sk.kode}
                                        variant={varianStatusSk(amil.status_sk.kode)}
                                        label={amil.status_sk.label}
                                    />
                                </div>

                                <div className="text-muted-foreground flex flex-wrap items-center gap-x-4 gap-y-1 text-xs">
                                    <span className="tabular-nums">NIP / NIA: {amil.nip || 'Belum diisi'}</span>
                                    <span>Telepon: {amil.telepon || '-'}</span>
                                    <span>Surel: {amil.email || '-'}</span>
                                    {amil.tanggal_masuk_label && <span>Masuk: {amil.tanggal_masuk_label}</span>}
                                </div>
                            </div>
                        </div>

                        {akses.boleh_kelola && (
                            <div className="flex flex-wrap items-center gap-2">
                                <Button
                                    type="button"
                                    variant="outline"
                                    size="sm"
                                    disabled={mengunggahFoto}
                                    onClick={() => inputFotoRef.current?.click()}
                                    className="border-border-strong h-9 gap-1.5"
                                >
                                    <Camera className="h-4 w-4" aria-hidden="true" />
                                    <span>{mengunggahFoto ? 'Mengunggah...' : amil.punya_foto ? 'Ganti Foto' : 'Unggah Foto'}</span>
                                </Button>
                                {amil.punya_foto && (
                                    <Button
                                        type="button"
                                        variant="ghost"
                                        size="sm"
                                        disabled={mengunggahFoto}
                                        onClick={hapusFoto}
                                        className="text-destructive hover:text-destructive h-9 gap-1.5"
                                    >
                                        <Trash2 className="h-4 w-4" aria-hidden="true" />
                                        <span>Hapus Foto</span>
                                    </Button>
                                )}
                            </div>
                        )}
                    </div>

                    {galatFoto && (
                        <p role="alert" className="text-destructive mt-3 text-xs font-medium">
                            {galatFoto}
                        </p>
                    )}
                </section>

                <div className="grid grid-cols-1 gap-5 lg:grid-cols-12">
                    <section className="bg-card border-border space-y-4 rounded-2xl border p-5 lg:col-span-5">
                        <div className="flex items-center gap-2">
                            <Briefcase className="text-muted-foreground h-4 w-4" aria-hidden="true" />
                            <h2 className="text-foreground text-base font-semibold">Kepegawaian &amp; Akun Login</h2>
                        </div>

                        <dl className="grid grid-cols-1 gap-3 text-sm sm:grid-cols-2">
                            <div>
                                <dt className="text-muted-foreground text-xs">Jabatan</dt>
                                <dd className="text-foreground mt-0.5 font-medium">{amil.jabatan_nama || 'Belum ditentukan'}</dd>
                            </div>
                            <div>
                                <dt className="text-muted-foreground text-xs">Bidang / Unit Kerja</dt>
                                <dd className="text-foreground mt-0.5 font-medium">{amil.bidang_nama || 'Lintas Bidang'}</dd>
                            </div>
                            <div>
                                <dt className="text-muted-foreground text-xs">Nomor SK Aktif</dt>
                                <dd className="text-foreground mt-0.5 font-medium">{amil.nomor_sk_terakhir || 'Belum tercatat'}</dd>
                            </div>
                            <div>
                                <dt className="text-muted-foreground text-xs">Masa Berlaku SK</dt>
                                <dd className="text-foreground mt-0.5">{amil.status_sk.berlaku_sampai || amil.status_sk.label}</dd>
                            </div>
                            {amil.tanggal_berhenti_label && (
                                <div className="sm:col-span-2">
                                    <dt className="text-muted-foreground text-xs">Tanggal Berhenti / Purna Tugas</dt>
                                    <dd className="text-destructive mt-0.5 font-medium">{amil.tanggal_berhenti_label}</dd>
                                </div>
                            )}
                        </dl>

                        <div className="border-border border-t pt-4">
                            <p className="text-muted-foreground mb-2 text-xs font-medium">Akun Login SISFOZIS Tertaut</p>
                            {amil.user ? (
                                <div className="bg-surface-subtle border-border space-y-2 rounded-xl border p-3.5">
                                    <div className="flex items-center justify-between gap-2">
                                        <span className="text-foreground inline-flex items-center gap-1.5 text-sm font-semibold">
                                            <UserCheck className="text-success h-4 w-4" aria-hidden="true" />
                                            <span>@{amil.user.username ?? amil.user.email}</span>
                                        </span>
                                        <StatusBadge
                                            status={amil.user.status}
                                            variant={amil.user.status === 'aktif' ? 'aktif' : 'draft'}
                                            label={amil.user.status === 'aktif' ? 'Akun Aktif' : 'Akun Nonaktif'}
                                        />
                                    </div>
                                    <p className="text-muted-foreground text-xs">{amil.user.email}</p>
                                    {amil.user.peran_label.length > 0 && (
                                        <div className="flex flex-wrap gap-1 pt-1">
                                            {amil.user.peran_label.map((p) => (
                                                <span
                                                    key={p}
                                                    className="bg-card border-border text-foreground rounded-md border px-2 py-0.5 text-[11px]"
                                                >
                                                    {p}
                                                </span>
                                            ))}
                                        </div>
                                    )}
                                </div>
                            ) : (
                                <p className="text-muted-foreground text-xs">
                                    Amil ini belum memiliki atau belum ditautkan ke akun login aplikasi.
                                </p>
                            )}
                        </div>
                    </section>

                    <section className="bg-card border-border space-y-4 rounded-2xl border p-5 lg:col-span-7">
                        <div className="flex items-center justify-between gap-2">
                            <h2 className="text-foreground text-base font-semibold">Biodata Pribadi</h2>
                            {!akses.boleh_lihat_sensitif && (
                                <span className="text-muted-foreground inline-flex items-center gap-1 text-xs">
                                    <Lock className="h-3.5 w-3.5" aria-hidden="true" />
                                    <span>Dilindungi UU PDP</span>
                                </span>
                            )}
                        </div>

                        {akses.boleh_lihat_sensitif ? (
                            <dl className="grid grid-cols-1 gap-4 text-sm sm:grid-cols-2">
                                <div>
                                    <dt className="text-muted-foreground text-xs">NIK</dt>
                                    <dd className="text-foreground mt-0.5 font-mono text-xs">{amil.nik_masked || 'Belum diisi'}</dd>
                                </div>
                                <div>
                                    <dt className="text-muted-foreground text-xs">Jenis Kelamin</dt>
                                    <dd className="text-foreground mt-0.5">{amil.jenis_kelamin_label || 'Belum diisi'}</dd>
                                </div>
                                <div>
                                    <dt className="text-muted-foreground text-xs">Tempat &amp; Tanggal Lahir</dt>
                                    <dd className="text-foreground mt-0.5">
                                        {[amil.tempat_lahir, amil.tanggal_lahir_label].filter(Boolean).join(', ') || 'Belum diisi'}
                                    </dd>
                                </div>
                                <div>
                                    <dt className="text-muted-foreground text-xs">Pendidikan Terakhir</dt>
                                    <dd className="text-foreground mt-0.5">{amil.pendidikan_terakhir || 'Belum diisi'}</dd>
                                </div>
                                <div className="sm:col-span-2">
                                    <dt className="text-muted-foreground text-xs">Alamat Domisili</dt>
                                    <dd className="text-foreground mt-0.5 whitespace-pre-line">{amil.alamat || 'Belum diisi'}</dd>
                                </div>
                                {amil.catatan && (
                                    <div className="border-border sm:col-span-2 border-t pt-3">
                                        <dt className="text-muted-foreground text-xs">Catatan Kepegawaian</dt>
                                        <dd className="text-foreground mt-0.5 whitespace-pre-line">{amil.catatan}</dd>
                                    </div>
                                )}
                            </dl>
                        ) : (
                            <EmptyState
                                title="Biodata Sensitif Terbatas"
                                description="NIK, tempat tanggal lahir, alamat, dan riwayat berkas hanya dapat diakses oleh Bidang SAU, Wakil Ketua IV, dan Ketua."
                            />
                        )}
                    </section>
                </div>

                <section className="bg-card border-border space-y-4 rounded-2xl border p-5 sm:p-6">
                    <div className="flex flex-wrap items-center justify-between gap-3">
                        <div className="flex items-center gap-2">
                            <FileText className="text-muted-foreground h-4 w-4" aria-hidden="true" />
                            <div>
                                <h2 className="text-foreground text-base font-semibold">Riwayat SK &amp; Dokumen Kepegawaian</h2>
                                <p className="text-muted-foreground text-xs">
                                    Arsip SK pengangkatan, kontrak, sertifikat, dan dokumen pendukung dengan tanda tangan akses privat.
                                </p>
                            </div>
                        </div>

                        {akses.boleh_kelola && (
                            <Button type="button" onClick={bukaTambahDokumen} className="h-9 gap-1.5">
                                <Plus className="h-4 w-4" aria-hidden="true" />
                                <span>Unggah SK / Dokumen</span>
                            </Button>
                        )}
                    </div>

                    {!akses.boleh_lihat_sensitif ? (
                        <EmptyState
                            title="Akses Dokumen Kepegawaian Dibatasi"
                            description="Sesuai kebijakan privasi pegawai (UU PDP), berkas SK dan dokumen pribadi amil hanya dapat dibuka oleh Bidang SAU, Wakil Ketua IV, Ketua, atau pemilik akun di halaman Profil Saya."
                        />
                    ) : dokumen.length === 0 ? (
                        <EmptyState
                            title="Belum Ada SK atau Dokumen Tersimpan"
                            description="Unggah SK pengangkatan, kontrak, ijazah, atau sertifikat amil untuk melacak masa berlaku secara terpusat."
                        />
                    ) : (
                        <div className="divide-border divide-y">
                            {dokumen.map((d) => (
                                <div key={d.id} className="flex flex-col justify-between gap-3 py-4 first:pt-1 last:pb-1 sm:flex-row sm:items-center">
                                    <div className="min-w-0 space-y-1">
                                        <div className="flex flex-wrap items-center gap-2">
                                            <span className="text-foreground font-medium">{d.judul}</span>
                                            <span className="bg-surface-subtle border-border text-muted-foreground rounded-md border px-2 py-0.5 text-[11px]">
                                                {d.jenis_label}
                                            </span>
                                            {d.adalah_sk_aktif && (
                                                <StatusBadge status="aktif" variant="aktif" label="SK Aktif Saat Ini" />
                                            )}
                                            {d.adalah_jenis_sk && (
                                                <StatusBadge
                                                    status={d.status_berlaku.kode}
                                                    variant={varianStatusSk(d.status_berlaku.kode)}
                                                    label={d.status_berlaku.label}
                                                />
                                            )}
                                        </div>

                                        <div className="text-muted-foreground flex flex-wrap items-center gap-x-4 gap-y-1 text-xs">
                                            {d.nomor_dokumen && <span>Nomor: {d.nomor_dokumen}</span>}
                                            {d.tanggal_terbit && <span>Terbit: {d.tanggal_terbit}</span>}
                                            {(d.berlaku_mulai || d.berlaku_sampai) && (
                                                <span>
                                                    Berlaku: {d.berlaku_mulai ?? '-'} s.d. {d.berlaku_sampai ?? 'Tetap'}
                                                </span>
                                            )}
                                            {d.nama_berkas && <span>Berkas: {d.nama_berkas}</span>}
                                        </div>
                                        {d.keterangan && <p className="text-muted-foreground text-xs">{d.keterangan}</p>}
                                    </div>

                                    <div className="flex flex-wrap items-center gap-1.5">
                                        {d.berkas_lihat_url && (
                                            <Button asChild variant="outline" size="sm" className="h-8 gap-1 px-2.5 text-xs">
                                                <a href={d.berkas_lihat_url} target="_blank" rel="noopener noreferrer">
                                                    <ExternalLink className="h-3.5 w-3.5" aria-hidden="true" />
                                                    <span>Lihat</span>
                                                </a>
                                            </Button>
                                        )}
                                        {d.berkas_unduh_url && (
                                            <Button asChild variant="outline" size="sm" className="h-8 gap-1 px-2.5 text-xs">
                                                <a href={d.berkas_unduh_url}>
                                                    <Download className="h-3.5 w-3.5" aria-hidden="true" />
                                                    <span>Unduh</span>
                                                </a>
                                            </Button>
                                        )}
                                        {akses.boleh_kelola && (
                                            <>
                                                <Button
                                                    type="button"
                                                    variant="outline"
                                                    size="sm"
                                                    onClick={() => bukaUbahDokumen(d)}
                                                    className="h-8 gap-1 px-2.5 text-xs"
                                                >
                                                    <Pencil className="h-3.5 w-3.5" aria-hidden="true" />
                                                    <span>Ubah</span>
                                                </Button>
                                                <Button
                                                    type="button"
                                                    variant="ghost"
                                                    size="sm"
                                                    onClick={() => setTargetArsip(d)}
                                                    className="text-destructive hover:text-destructive h-8 gap-1 px-2.5 text-xs"
                                                >
                                                    <Archive className="h-3.5 w-3.5" aria-hidden="true" />
                                                    <span>Arsipkan</span>
                                                </Button>
                                            </>
                                        )}
                                    </div>
                                </div>
                            ))}
                        </div>
                    )}
                </section>
            </div>

            <FotoProfilCropDialog
                open={berkasCrop !== null}
                file={berkasCrop}
                mengunggah={mengunggahFoto}
                onClose={() => setBerkasCrop(null)}
                onConfirm={unggahFotoHasilCrop}
            />

            <Sheet open={sheetUbahTerbuka} onOpenChange={setSheetUbahTerbuka}>
                <SheetContent className="w-full overflow-y-auto sm:max-w-[580px]">
                    <SheetHeader>
                        <SheetTitle>Ubah Data Amil</SheetTitle>
                        <SheetDescription>Perubahan kepegawaian otomatis tersinkron ke profil pengguna tertaut.</SheetDescription>
                    </SheetHeader>

                    <form onSubmit={kirimUbahData} className="mt-5 space-y-4">
                        <div className="grid gap-3 sm:grid-cols-2">
                            <div className="space-y-1.5">
                                <Label htmlFor="ubah-nama">Nama Lengkap (wajib)</Label>
                                <Input
                                    id="ubah-nama"
                                    value={formUbah.data.nama}
                                    onChange={(e) => formUbah.setData('nama', e.target.value)}
                                    required
                                    className="h-9"
                                />
                                {formUbah.errors.nama && <p className="text-destructive text-xs">{formUbah.errors.nama}</p>}
                            </div>
                            <div className="space-y-1.5">
                                <Label htmlFor="ubah-nip">NIP / NIA</Label>
                                <Input
                                    id="ubah-nip"
                                    value={formUbah.data.nip}
                                    onChange={(e) => formUbah.setData('nip', e.target.value)}
                                    className="h-9"
                                />
                                {formUbah.errors.nip && <p className="text-destructive text-xs">{formUbah.errors.nip}</p>}
                            </div>
                        </div>

                        <div className="grid gap-3 sm:grid-cols-2">
                            <div>
                                <InputNIK
                                    id="ubah-nik"
                                    label={`NIK Baru (16 digit)${amil.nik_masked ? ` · ${amil.nik_masked}` : ''}`}
                                    value={formUbah.data.nik}
                                    onChange={(v) => formUbah.setData('nik', v)}
                                    error={formUbah.errors.nik}
                                    helperText={amil.punya_nik ? 'Kosongkan jika tidak mengubah NIK.' : undefined}
                                />
                            </div>
                            <div className="space-y-1.5">
                                <Label htmlFor="ubah-telepon">Telepon / WhatsApp</Label>
                                <InputTelepon
                                    id="ubah-telepon"
                                    value={formUbah.data.telepon}
                                    onChange={(v) => formUbah.setData('telepon', v)}
                                />
                            </div>
                        </div>

                        <div className="grid gap-3 sm:grid-cols-2">
                            <div className="space-y-1.5">
                                <Label htmlFor="ubah-email">Surel</Label>
                                <Input
                                    id="ubah-email"
                                    type="email"
                                    value={formUbah.data.email}
                                    onChange={(e) => formUbah.setData('email', e.target.value)}
                                    className="h-9"
                                />
                            </div>
                            <div className="space-y-1.5">
                                <Label htmlFor="ubah-jk">Jenis Kelamin</Label>
                                <Select
                                    value={formUbah.data.jenis_kelamin || '__kosong__'}
                                    onValueChange={(v) => formUbah.setData('jenis_kelamin', v === '__kosong__' ? '' : v)}
                                >
                                    <SelectTrigger id="ubah-jk" className="h-9">
                                        <SelectValue />
                                    </SelectTrigger>
                                    <SelectContent>
                                        <SelectItem value="__kosong__">Belum diisi</SelectItem>
                                        {opsi.jenis_kelamin.map((o) => (
                                            <SelectItem key={o.kode} value={o.kode}>
                                                {o.nama}
                                            </SelectItem>
                                        ))}
                                    </SelectContent>
                                </Select>
                            </div>
                        </div>

                        <div className="grid gap-3 sm:grid-cols-3">
                            <div className="space-y-1.5">
                                <Label htmlFor="ubah-tempat-lahir">Tempat Lahir</Label>
                                <Input
                                    id="ubah-tempat-lahir"
                                    value={formUbah.data.tempat_lahir}
                                    onChange={(e) => formUbah.setData('tempat_lahir', e.target.value)}
                                    className="h-9"
                                />
                            </div>
                            <div className="space-y-1.5">
                                <Label htmlFor="ubah-tanggal-lahir" className="block truncate">
                                    Tanggal Lahir
                                </Label>
                                <DatePicker
                                    id="ubah-tanggal-lahir"
                                    value={formUbah.data.tanggal_lahir}
                                    onChange={(v) => formUbah.setData('tanggal_lahir', v)}
                                    clearable
                                />
                            </div>
                            <div className="space-y-1.5">
                                <Label htmlFor="ubah-pendidikan">Pendidikan</Label>
                                <Select
                                    value={formUbah.data.pendidikan_terakhir || '__kosong__'}
                                    onValueChange={(v) => formUbah.setData('pendidikan_terakhir', v === '__kosong__' ? '' : v)}
                                >
                                    <SelectTrigger id="ubah-pendidikan" className="h-9">
                                        <SelectValue />
                                    </SelectTrigger>
                                    <SelectContent>
                                        <SelectItem value="__kosong__">Belum diisi</SelectItem>
                                        {opsi.pendidikan.map((p) => (
                                            <SelectItem key={p} value={p}>
                                                {p}
                                            </SelectItem>
                                        ))}
                                    </SelectContent>
                                </Select>
                            </div>
                        </div>

                        <div className="space-y-1.5">
                            <Label htmlFor="ubah-alamat">Alamat</Label>
                            <textarea
                                id="ubah-alamat"
                                value={formUbah.data.alamat}
                                onChange={(e) => formUbah.setData('alamat', e.target.value)}
                                rows={2}
                                className="border-input bg-background focus-visible:ring-ring w-full rounded-md border px-3 py-2 text-sm focus-visible:ring-2 focus-visible:outline-hidden"
                            />
                        </div>

                        <div className="grid gap-3 sm:grid-cols-2">
                            <div className="space-y-1.5">
                                <Label htmlFor="ubah-jabatan">Jabatan Master</Label>
                                <Select
                                    value={formUbah.data.jabatan_id || '__kosong__'}
                                    onValueChange={(v) => formUbah.setData('jabatan_id', v === '__kosong__' ? '' : v)}
                                >
                                    <SelectTrigger id="ubah-jabatan" className="h-9">
                                        <SelectValue />
                                    </SelectTrigger>
                                    <SelectContent>
                                        <SelectItem value="__kosong__">Belum ditentukan</SelectItem>
                                        {daftar_jabatan.map((j) => (
                                            <SelectItem key={j.id} value={String(j.id)}>
                                                {j.nama}
                                            </SelectItem>
                                        ))}
                                    </SelectContent>
                                </Select>
                            </div>
                            <div className="space-y-1.5">
                                <Label htmlFor="ubah-bidang">Bidang / Unit Kerja</Label>
                                <Select
                                    value={formUbah.data.bidang_id || '__kosong__'}
                                    onValueChange={(v) => formUbah.setData('bidang_id', v === '__kosong__' ? '' : v)}
                                >
                                    <SelectTrigger id="ubah-bidang" className="h-9">
                                        <SelectValue />
                                    </SelectTrigger>
                                    <SelectContent>
                                        <SelectItem value="__kosong__">Lintas Bidang</SelectItem>
                                        {daftar_bidang.map((b) => (
                                            <SelectItem key={b.id} value={String(b.id)}>
                                                {b.nama}
                                            </SelectItem>
                                        ))}
                                    </SelectContent>
                                </Select>
                            </div>
                        </div>

                        <div className="grid gap-3 sm:grid-cols-2">
                            <div className="space-y-1.5">
                                <Label htmlFor="ubah-jabatan-catatan">Nama Jabatan Tambahan</Label>
                                <Input
                                    id="ubah-jabatan-catatan"
                                    value={formUbah.data.jabatan_catatan}
                                    onChange={(e) => formUbah.setData('jabatan_catatan', e.target.value)}
                                    className="h-9"
                                />
                            </div>
                            <div className="space-y-1.5">
                                <Label htmlFor="ubah-status-kepegawaian">Status Kepegawaian</Label>
                                <Select
                                    value={formUbah.data.status_kepegawaian}
                                    onValueChange={(v) => formUbah.setData('status_kepegawaian', v)}
                                >
                                    <SelectTrigger id="ubah-status-kepegawaian" className="h-9">
                                        <SelectValue />
                                    </SelectTrigger>
                                    <SelectContent>
                                        {opsi.status_kepegawaian.map((o) => (
                                            <SelectItem key={o.kode} value={o.kode}>
                                                {o.nama}
                                            </SelectItem>
                                        ))}
                                    </SelectContent>
                                </Select>
                            </div>
                        </div>

                        <div className="grid gap-3 sm:grid-cols-2">
                            <div className="space-y-1.5">
                                <Label htmlFor="ubah-tanggal-masuk" className="block truncate">
                                    Tanggal Masuk
                                </Label>
                                <DatePicker
                                    id="ubah-tanggal-masuk"
                                    value={formUbah.data.tanggal_masuk}
                                    onChange={(v) => formUbah.setData('tanggal_masuk', v)}
                                    clearable
                                />
                            </div>
                            <div className="space-y-1.5">
                                <Label htmlFor="ubah-user">Akun Login Tertaut</Label>
                                <Select
                                    value={formUbah.data.user_id || '__kosong__'}
                                    onValueChange={(v) => formUbah.setData('user_id', v === '__kosong__' ? '' : v)}
                                >
                                    <SelectTrigger id="ubah-user" className="h-9">
                                        <SelectValue />
                                    </SelectTrigger>
                                    <SelectContent>
                                        <SelectItem value="__kosong__">Tanpa Akun Login</SelectItem>
                                        {users_tersedia.map((u) => (
                                            <SelectItem key={u.id} value={String(u.id)}>
                                                {u.name} (@{u.username ?? u.email})
                                            </SelectItem>
                                        ))}
                                    </SelectContent>
                                </Select>
                                {formUbah.errors.user_id && <p className="text-destructive text-xs">{formUbah.errors.user_id}</p>}
                            </div>
                        </div>

                        <SheetFooter className="border-t pt-4">
                            <Button type="button" variant="outline" onClick={() => setSheetUbahTerbuka(false)} className="h-9">
                                Batal
                            </Button>
                            <Button type="submit" disabled={formUbah.processing} className="h-9">
                                {formUbah.processing ? 'Menyimpan...' : 'Simpan Perubahan'}
                            </Button>
                        </SheetFooter>
                    </form>
                </SheetContent>
            </Sheet>

            <Dialog open={dialogStatusTerbuka} onOpenChange={setDialogStatusTerbuka}>
                <DialogContent>
                    <DialogHeader>
                        <DialogTitle>Ubah Status Keaktifan Amil</DialogTitle>
                        <DialogDescription>
                            Pembaruan status kepegawaian <strong>{amil.nama}</strong> dicatat dalam riwayat audit.
                        </DialogDescription>
                    </DialogHeader>

                    <form onSubmit={kirimUbahStatus} className="space-y-4">
                        <div className="space-y-1.5">
                            <Label htmlFor="status-aktif-select">Status Keaktifan</Label>
                            <Select value={formStatus.data.status_aktif} onValueChange={(v) => formStatus.setData('status_aktif', v)}>
                                <SelectTrigger id="status-aktif-select" className="h-9">
                                    <SelectValue />
                                </SelectTrigger>
                                <SelectContent>
                                    {opsi.status_aktif.map((o) => (
                                        <SelectItem key={o.kode} value={o.kode}>
                                            {o.nama}
                                        </SelectItem>
                                    ))}
                                </SelectContent>
                            </Select>
                        </div>

                        {formStatus.data.status_aktif === 'berhenti' && (
                            <div className="space-y-1.5">
                                <Label htmlFor="tanggal-berhenti">Tanggal Berhenti</Label>
                                <DatePicker
                                    id="tanggal-berhenti"
                                    value={formStatus.data.tanggal_berhenti}
                                    onChange={(v) => formStatus.setData('tanggal_berhenti', v)}
                                    clearable
                                />
                            </div>
                        )}

                        <div className="space-y-1.5">
                            <Label htmlFor="status-catatan">Catatan</Label>
                            <textarea
                                id="status-catatan"
                                value={formStatus.data.catatan}
                                onChange={(e) => formStatus.setData('catatan', e.target.value)}
                                rows={2}
                                className="border-input bg-background focus-visible:ring-ring w-full rounded-md border px-3 py-2 text-sm focus-visible:ring-2 focus-visible:outline-hidden"
                            />
                        </div>

                        <DialogFooter>
                            <Button type="button" variant="outline" onClick={() => setDialogStatusTerbuka(false)} className="h-9">
                                Batal
                            </Button>
                            <Button type="submit" disabled={formStatus.processing} className="h-9">
                                {formStatus.processing ? 'Menyimpan...' : 'Simpan Status'}
                            </Button>
                        </DialogFooter>
                    </form>
                </DialogContent>
            </Dialog>

            <Sheet open={sheetDokumenTerbuka} onOpenChange={setSheetDokumenTerbuka}>
                <SheetContent className="w-full overflow-y-auto sm:max-w-[500px]">
                    <SheetHeader>
                        <SheetTitle>{dokumenForm.id ? 'Ubah Dokumen Kepegawaian' : 'Unggah SK / Dokumen Amil'}</SheetTitle>
                        <SheetDescription>
                            Berkas PDF atau gambar maksimal 5 MB disimpan terproteksi di penyimpanan privat.
                        </SheetDescription>
                    </SheetHeader>

                    <form onSubmit={kirimSimpanDokumen} className="mt-5 space-y-4">
                        <div className="space-y-1.5">
                            <Label htmlFor="dok-jenis">Jenis Dokumen (wajib)</Label>
                            <Select
                                value={dokumenForm.jenis}
                                onValueChange={(v) => setDokumenForm((p) => ({ ...p, jenis: v }))}
                            >
                                <SelectTrigger id="dok-jenis" className="h-9">
                                    <SelectValue />
                                </SelectTrigger>
                                <SelectContent>
                                    {opsi.dokumen_jenis.map((j) => (
                                        <SelectItem key={j.kode} value={j.kode}>
                                            {j.nama}
                                        </SelectItem>
                                    ))}
                                </SelectContent>
                            </Select>
                            {dokumenErrors.jenis && <p className="text-destructive text-xs">{dokumenErrors.jenis}</p>}
                        </div>

                        <div className="space-y-1.5">
                            <Label htmlFor="dok-judul">Judul Dokumen (wajib)</Label>
                            <Input
                                id="dok-judul"
                                value={dokumenForm.judul}
                                onChange={(e) => setDokumenForm((p) => ({ ...p, judul: e.target.value }))}
                                placeholder="Contoh: SK Pengangkatan Amil Tetap 2026"
                                required
                                className="h-9"
                            />
                            {dokumenErrors.judul && <p className="text-destructive text-xs">{dokumenErrors.judul}</p>}
                        </div>

                        <div className="grid gap-3 sm:grid-cols-2">
                            <div className="space-y-1.5">
                                <Label htmlFor="dok-nomor">Nomor Dokumen / SK</Label>
                                <Input
                                    id="dok-nomor"
                                    value={dokumenForm.nomor_dokumen}
                                    onChange={(e) => setDokumenForm((p) => ({ ...p, nomor_dokumen: e.target.value }))}
                                    className="h-9"
                                />
                            </div>

                            <div className="space-y-1.5">
                                <Label htmlFor="dok-terbit" className="block truncate">
                                    Tanggal Terbit
                                </Label>
                                <DatePicker
                                    id="dok-terbit"
                                    value={dokumenForm.tanggal_terbit}
                                    onChange={(v) => setDokumenForm((p) => ({ ...p, tanggal_terbit: v }))}
                                    clearable
                                />
                            </div>
                        </div>

                        <div className="grid gap-3 sm:grid-cols-2">
                            <div className="space-y-1.5">
                                <Label htmlFor="dok-mulai" className="block truncate">
                                    Berlaku Mulai
                                </Label>
                                <DatePicker
                                    id="dok-mulai"
                                    value={dokumenForm.berlaku_mulai}
                                    onChange={(v) => setDokumenForm((p) => ({ ...p, berlaku_mulai: v }))}
                                    clearable
                                />
                            </div>

                            <div className="space-y-1.5">
                                <Label htmlFor="dok-sampai" className="block truncate">
                                    Berlaku Sampai
                                </Label>
                                <DatePicker
                                    id="dok-sampai"
                                    value={dokumenForm.berlaku_sampai}
                                    onChange={(v) => setDokumenForm((p) => ({ ...p, berlaku_sampai: v }))}
                                    placeholder="Kosong = tetap"
                                    clearable
                                />
                                {dokumenErrors.berlaku_sampai && (
                                    <p className="text-destructive text-xs">{dokumenErrors.berlaku_sampai}</p>
                                )}
                            </div>
                        </div>

                        {jenisDokumenAdalahSk && (
                            <label className="bg-surface-subtle border-border flex items-center gap-2 rounded-lg border p-3 text-xs">
                                <Checkbox
                                    checked={dokumenForm.adalah_sk_aktif}
                                    onCheckedChange={(checked) =>
                                        setDokumenForm((p) => ({ ...p, adalah_sk_aktif: Boolean(checked) }))
                                    }
                                />
                                <span>Tandai sebagai SK Aktif saat ini (SK aktif sebelumnya otomatis dinonaktifkan)</span>
                            </label>
                        )}

                        <div className="space-y-1.5">
                            <Label htmlFor="dok-berkas">
                                Berkas Lampiran {dokumenForm.id ? '(opsional saat ubah)' : '(wajib, PDF/JPG/PNG/WebP maks. 5 MB)'}
                            </Label>
                            <Input
                                ref={inputBerkasDokRef}
                                id="dok-berkas"
                                type="file"
                                accept=".pdf,.jpg,.jpeg,.png,.webp"
                                required={!dokumenForm.id}
                                onChange={(e) =>
                                    setDokumenForm((p) => ({ ...p, berkas: e.target.files?.[0] ?? null }))
                                }
                                className="h-9"
                            />
                            {dokumenErrors.berkas && <p className="text-destructive text-xs">{dokumenErrors.berkas}</p>}
                        </div>

                        <div className="space-y-1.5">
                            <Label htmlFor="dok-keterangan">Keterangan</Label>
                            <textarea
                                id="dok-keterangan"
                                value={dokumenForm.keterangan}
                                onChange={(e) => setDokumenForm((p) => ({ ...p, keterangan: e.target.value }))}
                                rows={2}
                                className="border-input bg-background focus-visible:ring-ring w-full rounded-md border px-3 py-2 text-sm focus-visible:ring-2 focus-visible:outline-hidden"
                            />
                        </div>

                        <SheetFooter className="border-t pt-4">
                            <Button type="button" variant="outline" onClick={() => setSheetDokumenTerbuka(false)} className="h-9">
                                Batal
                            </Button>
                            <Button type="submit" disabled={menyimpanDokumen} className="h-9">
                                {menyimpanDokumen ? 'Mengunggah...' : 'Simpan Dokumen'}
                            </Button>
                        </SheetFooter>
                    </form>
                </SheetContent>
            </Sheet>

            <AlertDialog open={Boolean(targetArsip)} onOpenChange={(open) => !open && setTargetArsip(null)}>
                <AlertDialogContent>
                    <AlertDialogHeader>
                        <AlertDialogTitle>Arsipkan Dokumen Kepegawaian?</AlertDialogTitle>
                        <AlertDialogDescription>
                            Dokumen <strong>{targetArsip?.judul}</strong> akan diarsipkan dan disembunyikan dari daftar aktif tanpa menghapus jejak audit.
                        </AlertDialogDescription>
                    </AlertDialogHeader>
                    <AlertDialogFooter>
                        <AlertDialogCancel>Batal</AlertDialogCancel>
                        <AlertDialogAction onClick={konfirmasiArsipkanDokumen}>Ya, Arsipkan</AlertDialogAction>
                    </AlertDialogFooter>
                </AlertDialogContent>
            </AlertDialog>
        </AppLayout>
    );
}
