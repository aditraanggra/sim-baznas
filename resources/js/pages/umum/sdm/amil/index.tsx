import { InputNIK, InputTelepon, PageHeader, StatusBadge } from '@/components/app';
import { Avatar, AvatarFallback, AvatarImage } from '@/components/ui/avatar';
import { Button } from '@/components/ui/button';
import { DatePicker } from '@/components/ui/calendar';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';
import { Sheet, SheetContent, SheetDescription, SheetFooter, SheetHeader, SheetTitle } from '@/components/ui/sheet';
import { DataTable, type DataTableColumn } from '@/components/ui/table';
import { useInitials } from '@/hooks/use-initials';
import AppLayout from '@/layouts/app-layout';
import { formatAngka } from '@/lib/format';
import { type BreadcrumbItem } from '@/types';
import { Head, Link, router, useForm } from '@inertiajs/react';
import {
    Briefcase,
    Download,
    Eye,
    FileWarning,
    Pencil,
    Plus,
    Search,
    UserCheck,
    UserCog,
    Users,
} from 'lucide-react';
import * as React from 'react';

interface StatusSkInfo {
    kode: 'aktif' | 'segera_habis' | 'kedaluwarsa' | 'tanpa_batas' | 'belum_ada' | string;
    label: string;
    sisa_hari: number | null;
    berlaku_sampai: string | null;
    berlaku_sampai_iso: string | null;
    nomor: string | null;
}

interface AmilRow {
    id: number;
    nip: string | null;
    nama: string;
    avatar_url: string | null;
    nik_masked: string | null;
    punya_nik: boolean;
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
    nomor_sk_terakhir: string | null;
    status_sk: StatusSkInfo;
    telepon: string | null;
    email: string | null;
    tempat_lahir: string | null;
    tanggal_lahir: string | null;
    jenis_kelamin: string | null;
    pendidikan_terakhir: string | null;
    alamat: string | null;
    catatan: string | null;
    user_id: number | null;
    akun_username: string | null;
    akun_status: string | null;
}

interface JabatanOpsi {
    id: number;
    kode: string;
    nama: string;
    kelompok: string;
    bidang_id: number | null;
}

interface BidangOpsi {
    id: number;
    kode: string;
    nama: string;
}

interface UserTersedia {
    id: number;
    name: string;
    username: string | null;
    email: string;
}

interface OpsiKodeNama {
    kode: string;
    nama: string;
}

interface Props {
    ringkasan: {
        total_aktif: number;
        total_tetap: number;
        total_kontrak_honorer: number;
        sk_perlu_perhatian: number;
    };
    daftar_amil: AmilRow[];
    daftar_jabatan: JabatanOpsi[];
    daftar_bidang: BidangOpsi[];
    users_tersedia: UserTersedia[];
    opsi: {
        status_kepegawaian: OpsiKodeNama[];
        status_aktif: OpsiKodeNama[];
        jenis_kelamin: OpsiKodeNama[];
        pendidikan: string[];
        status_sk: OpsiKodeNama[];
    };
    filter: {
        cari: string;
        bidang_id: string;
        jabatan_id: string;
        status_kepegawaian: string;
        status_aktif: string;
        status_sk: string;
    };
    akses: {
        boleh_kelola: boolean;
        boleh_lihat_sensitif: boolean;
        boleh_ekspor: boolean;
    };
}

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'SDM, Administrasi & Umum', href: '/umum' },
    { title: 'Data Amil', href: '/umum/sdm/amil' },
];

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

export default function AmilIndex({
    ringkasan,
    daftar_amil,
    daftar_jabatan,
    daftar_bidang,
    users_tersedia,
    opsi,
    filter,
    akses,
}: Props) {
    const getInitials = useInitials();
    const [sheetTerbuka, setSheetTerbuka] = React.useState(false);
    const [amilSedangDiubah, setAmilSedangDiubah] = React.useState<AmilRow | null>(null);

    const [filterLokal, setFilterLokal] = React.useState(filter);

    const form = useForm<{
        id: string;
        nip: string;
        nama: string;
        nik: string;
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
        id: '',
        nip: '',
        nama: '',
        nik: '',
        tempat_lahir: '',
        tanggal_lahir: '',
        jenis_kelamin: '',
        telepon: '',
        email: '',
        pendidikan_terakhir: '',
        alamat: '',
        jabatan_id: '',
        jabatan_catatan: '',
        bidang_id: '',
        status_kepegawaian: 'tetap',
        status_aktif: 'aktif',
        tanggal_masuk: '',
        nomor_sk_terakhir: '',
        user_id: '',
        catatan: '',
    });

    const terapkanFilter = (nilaiBaru: typeof filterLokal) => {
        setFilterLokal(nilaiBaru);
        const query: Record<string, string> = {};
        if (nilaiBaru.cari.trim()) query.cari = nilaiBaru.cari.trim();
        if (nilaiBaru.bidang_id) query.bidang_id = nilaiBaru.bidang_id;
        if (nilaiBaru.jabatan_id) query.jabatan_id = nilaiBaru.jabatan_id;
        if (nilaiBaru.status_kepegawaian) query.status_kepegawaian = nilaiBaru.status_kepegawaian;
        if (nilaiBaru.status_aktif) query.status_aktif = nilaiBaru.status_aktif;
        if (nilaiBaru.status_sk) query.status_sk = nilaiBaru.status_sk;

        router.get(route('umum.sdm.amil.index'), query, {
            preserveState: true,
            preserveScroll: true,
            replace: true,
        });
    };

    const resetFilter = () => {
        const kosong = {
            cari: '',
            bidang_id: '',
            jabatan_id: '',
            status_kepegawaian: '',
            status_aktif: '',
            status_sk: '',
        };
        terapkanFilter(kosong);
    };

    const urlEksporExcel = React.useMemo(() => {
        const query: Record<string, string> = {};
        if (filterLokal.cari.trim()) query.cari = filterLokal.cari.trim();
        if (filterLokal.bidang_id) query.bidang_id = filterLokal.bidang_id;
        if (filterLokal.jabatan_id) query.jabatan_id = filterLokal.jabatan_id;
        if (filterLokal.status_kepegawaian) query.status_kepegawaian = filterLokal.status_kepegawaian;
        if (filterLokal.status_aktif) query.status_aktif = filterLokal.status_aktif;
        if (filterLokal.status_sk) query.status_sk = filterLokal.status_sk;

        return route('umum.sdm.amil.ekspor-excel', query);
    }, [filterLokal]);

    const bukaTambah = () => {
        setAmilSedangDiubah(null);
        form.clearErrors();
        form.setData({
            id: '',
            nip: '',
            nama: '',
            nik: '',
            tempat_lahir: '',
            tanggal_lahir: '',
            jenis_kelamin: '',
            telepon: '',
            email: '',
            pendidikan_terakhir: '',
            alamat: '',
            jabatan_id: '',
            jabatan_catatan: '',
            bidang_id: '',
            status_kepegawaian: 'tetap',
            status_aktif: 'aktif',
            tanggal_masuk: '',
            nomor_sk_terakhir: '',
            user_id: '',
            catatan: '',
        });
        setSheetTerbuka(true);
    };

    const bukaUbah = (a: AmilRow) => {
        setAmilSedangDiubah(a);
        form.clearErrors();
        form.setData({
            id: String(a.id),
            nip: a.nip ?? '',
            nama: a.nama,
            nik: '',
            tempat_lahir: a.tempat_lahir ?? '',
            tanggal_lahir: a.tanggal_lahir ?? '',
            jenis_kelamin: a.jenis_kelamin ?? '',
            telepon: a.telepon ?? '',
            email: a.email ?? '',
            pendidikan_terakhir: a.pendidikan_terakhir ?? '',
            alamat: a.alamat ?? '',
            jabatan_id: a.jabatan_id ? String(a.jabatan_id) : '',
            jabatan_catatan: a.jabatan_catatan ?? '',
            bidang_id: a.bidang_id ? String(a.bidang_id) : '',
            status_kepegawaian: a.status_kepegawaian || 'tetap',
            status_aktif: a.status_aktif || 'aktif',
            tanggal_masuk: a.tanggal_masuk ?? '',
            nomor_sk_terakhir: a.nomor_sk_terakhir ?? '',
            user_id: a.user_id ? String(a.user_id) : '',
            catatan: a.catatan ?? '',
        });
        setSheetTerbuka(true);
    };

    const pilihJabatan = (nilai: string) => {
        const jabatanId = nilai === '__kosong__' ? '' : nilai;
        const j = daftar_jabatan.find((item) => String(item.id) === jabatanId);
        form.setData((prev) => ({
            ...prev,
            jabatan_id: jabatanId,
            bidang_id: !prev.bidang_id && j?.bidang_id ? String(j.bidang_id) : prev.bidang_id,
        }));
    };

    const kirimSimpan = (e: React.FormEvent) => {
        e.preventDefault();
        if (form.data.id) {
            form.put(route('umum.sdm.amil.update', Number(form.data.id)), {
                preserveScroll: true,
                onSuccess: () => setSheetTerbuka(false),
            });
            return;
        }

        form.post(route('umum.sdm.amil.store'), {
            preserveScroll: true,
            onSuccess: () => setSheetTerbuka(false),
        });
    };

    const opsiUserUntukSheet = React.useMemo(() => {
        const daftar = [...users_tersedia];
        if (amilSedangDiubah?.user_id && !daftar.some((u) => u.id === amilSedangDiubah.user_id)) {
            daftar.unshift({
                id: amilSedangDiubah.user_id,
                name: amilSedangDiubah.nama,
                username: amilSedangDiubah.akun_username,
                email: amilSedangDiubah.email ?? '',
            });
        }
        return daftar;
    }, [users_tersedia, amilSedangDiubah]);

    const kolom: DataTableColumn<AmilRow>[] = [
        {
            id: 'nama',
            header: 'Amil',
            sortable: true,
            sortValue: (a) => a.nama,
            cell: (a) => (
                <div className="flex min-w-0 items-center gap-3">
                    <Avatar className="border-border h-9 w-9 shrink-0 overflow-hidden rounded-full border">
                        <AvatarImage src={a.avatar_url ?? undefined} alt={a.nama} />
                        <AvatarFallback className="bg-primary-soft text-primary-hover text-xs font-semibold">
                            {getInitials(a.nama)}
                        </AvatarFallback>
                    </Avatar>
                    <div className="min-w-0">
                        <Link
                            href={route('umum.sdm.amil.show', a.id)}
                            className="text-foreground hover:text-primary block truncate font-medium transition-colors"
                        >
                            {a.nama}
                        </Link>
                        <p className="text-muted-foreground truncate text-xs tabular-nums">
                            {a.nip ? `NIP ${a.nip}` : 'NIP belum diisi'}
                            {a.nik_masked ? ` · NIK ${a.nik_masked}` : ''}
                        </p>
                    </div>
                </div>
            ),
        },
        {
            id: 'jabatan',
            header: 'Jabatan & Bidang',
            sortable: true,
            sortValue: (a) => a.jabatan_nama ?? '',
            cell: (a) => (
                <div className="min-w-0">
                    <p className="text-foreground truncate text-xs font-medium">{a.jabatan_nama || 'Belum ditentukan'}</p>
                    <p className="text-muted-foreground truncate text-xs">{a.bidang_nama || 'Lintas Bidang'}</p>
                </div>
            ),
        },
        {
            id: 'kepegawaian',
            header: 'Status Kerja',
            sortable: true,
            sortValue: (a) => a.status_kepegawaian_label ?? '',
            cell: (a) => (
                <div className="space-y-1">
                    <StatusBadge
                        status={a.status_aktif}
                        variant={varianStatusAktif(a.status_aktif)}
                        label={a.status_aktif_label}
                    />
                    <p className="text-muted-foreground text-xs">{a.status_kepegawaian_label || '-'}</p>
                </div>
            ),
        },
        {
            id: 'sk',
            header: 'SK Aktif',
            sortable: true,
            sortValue: (a) => a.status_sk.label,
            cell: (a) => (
                <div className="space-y-1">
                    <StatusBadge
                        status={a.status_sk.kode}
                        variant={varianStatusSk(a.status_sk.kode)}
                        label={a.status_sk.label}
                    />
                    <p className="text-muted-foreground text-xs">{a.status_sk.nomor || a.nomor_sk_terakhir || 'Tanpa nomor SK'}</p>
                </div>
            ),
        },
        {
            id: 'akun',
            header: 'Akun Login',
            cell: (a) =>
                a.user_id ? (
                    <span className="bg-surface-subtle border-border text-foreground inline-flex items-center gap-1 rounded-md border px-2 py-0.5 text-xs">
                        <UserCheck className="text-success h-3 w-3" aria-hidden="true" />
                        <span>@{a.akun_username ?? 'aktif'}</span>
                    </span>
                ) : (
                    <span className="text-muted-foreground text-xs">Belum ditautkan</span>
                ),
        },
        {
            id: 'aksi',
            header: 'Aksi',
            align: 'right',
            hideable: false,
            cell: (a) => (
                <div className="flex justify-end gap-1.5">
                    <Button asChild variant="outline" size="sm" className="h-8 gap-1 px-2.5 text-xs">
                        <Link href={route('umum.sdm.amil.show', a.id)}>
                            <Eye className="h-3.5 w-3.5" aria-hidden="true" />
                            <span>Detail</span>
                        </Link>
                    </Button>
                    {akses.boleh_kelola && (
                        <Button type="button" variant="outline" size="sm" className="h-8 gap-1 px-2.5 text-xs" onClick={() => bukaUbah(a)}>
                            <Pencil className="h-3.5 w-3.5" aria-hidden="true" />
                            <span>Ubah</span>
                        </Button>
                    )}
                </div>
            ),
        },
    ];

    return (
        <AppLayout breadcrumbs={breadcrumbs}>
            <Head title="Data Kepegawaian Amil" />

            <div className="mx-auto flex w-full max-w-[1440px] flex-1 flex-col gap-5 p-4 sm:p-6">
                <PageHeader
                    title="Data Kepegawaian Amil"
                    description="Direktori induk data amil BAZNAS Kabupaten Cianjur, jabatan, penautan akun login, dan masa berlaku SK."
                    breadcrumbs={breadcrumbs}
                    actions={
                        <>
                            <Button asChild variant="outline" className="h-9 gap-1.5">
                                <Link href={route('umum.sdm.jabatan.index')}>
                                    <Briefcase className="h-4 w-4" aria-hidden="true" />
                                    <span>Master Jabatan</span>
                                </Link>
                            </Button>
                            {akses.boleh_ekspor && (
                                <Button asChild variant="outline" className="h-9 gap-1.5">
                                    <a href={urlEksporExcel}>
                                        <Download className="h-4 w-4" aria-hidden="true" />
                                        <span>Ekspor Excel</span>
                                    </a>
                                </Button>
                            )}
                            {akses.boleh_kelola && (
                                <Button type="button" onClick={bukaTambah} className="h-9 gap-1.5">
                                    <Plus className="h-4 w-4" aria-hidden="true" />
                                    <span>Tambah Amil</span>
                                </Button>
                            )}
                        </>
                    }
                />

                <div className="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                    <div className="bg-card border-border rounded-2xl border p-4">
                        <div className="flex items-center justify-between">
                            <span className="text-muted-foreground text-xs font-medium">Amil Aktif</span>
                            <Users className="text-primary h-4 w-4" aria-hidden="true" />
                        </div>
                        <p className="text-foreground mt-2 text-2xl font-semibold tabular-nums">{formatAngka(ringkasan.total_aktif)}</p>
                        <p className="text-muted-foreground mt-1 text-xs">Sedang bertugas saat ini</p>
                    </div>

                    <div className="bg-card border-border rounded-2xl border p-4">
                        <div className="flex items-center justify-between">
                            <span className="text-muted-foreground text-xs font-medium">Pimpinan &amp; Pelaksana Tetap</span>
                            <UserCheck className="text-success h-4 w-4" aria-hidden="true" />
                        </div>
                        <p className="text-foreground mt-2 text-2xl font-semibold tabular-nums">{formatAngka(ringkasan.total_tetap)}</p>
                        <p className="text-muted-foreground mt-1 text-xs">Amil aktif tetap dan komisioner</p>
                    </div>

                    <div className="bg-card border-border rounded-2xl border p-4">
                        <div className="flex items-center justify-between">
                            <span className="text-muted-foreground text-xs font-medium">Kontrak &amp; Honorer</span>
                            <UserCog className="text-primary h-4 w-4" aria-hidden="true" />
                        </div>
                        <p className="text-foreground mt-2 text-2xl font-semibold tabular-nums">
                            {formatAngka(ringkasan.total_kontrak_honorer)}
                        </p>
                        <p className="text-muted-foreground mt-1 text-xs">Tenaga kontrak dan magang</p>
                    </div>

                    <div className="bg-card border-border rounded-2xl border p-4">
                        <div className="flex items-center justify-between">
                            <span className="text-muted-foreground text-xs font-medium">SK Perlu Perhatian</span>
                            <FileWarning className="text-warning h-4 w-4" aria-hidden="true" />
                        </div>
                        <p
                            className={`mt-2 text-2xl font-semibold tabular-nums ${
                                ringkasan.sk_perlu_perhatian > 0 ? 'text-warning' : 'text-foreground'
                            }`}
                        >
                            {formatAngka(ringkasan.sk_perlu_perhatian)}
                        </p>
                        <p className="text-muted-foreground mt-1 text-xs">Segera habis (&le; 60 hari), habis, atau kosong</p>
                    </div>
                </div>

                <section className="bg-card border-border rounded-2xl border p-4">
                    <form
                        onSubmit={(e) => {
                            e.preventDefault();
                            terapkanFilter(filterLokal);
                        }}
                        className="grid gap-3 md:grid-cols-6"
                    >
                        <div className="relative md:col-span-2">
                            <Search className="text-muted-foreground absolute top-2.5 left-2.5 h-4 w-4" aria-hidden="true" />
                            <Input
                                value={filterLokal.cari}
                                onChange={(e) => setFilterLokal((p) => ({ ...p, cari: e.target.value }))}
                                placeholder="Cari nama, NIP, jabatan, atau telepon..."
                                className="h-9 pl-8"
                            />
                        </div>

                        <Select
                            value={filterLokal.bidang_id || '__semua__'}
                            onValueChange={(v) => terapkanFilter({ ...filterLokal, bidang_id: v === '__semua__' ? '' : v })}
                        >
                            <SelectTrigger className="h-9">
                                <SelectValue placeholder="Semua Bidang" />
                            </SelectTrigger>
                            <SelectContent>
                                <SelectItem value="__semua__">Semua Bidang</SelectItem>
                                {daftar_bidang.map((b) => (
                                    <SelectItem key={b.id} value={String(b.id)}>
                                        {b.nama}
                                    </SelectItem>
                                ))}
                            </SelectContent>
                        </Select>

                        <Select
                            value={filterLokal.status_kepegawaian || '__semua__'}
                            onValueChange={(v) =>
                                terapkanFilter({ ...filterLokal, status_kepegawaian: v === '__semua__' ? '' : v })
                            }
                        >
                            <SelectTrigger className="h-9">
                                <SelectValue placeholder="Semua Status Kerja" />
                            </SelectTrigger>
                            <SelectContent>
                                <SelectItem value="__semua__">Semua Status Kerja</SelectItem>
                                {opsi.status_kepegawaian.map((o) => (
                                    <SelectItem key={o.kode} value={o.kode}>
                                        {o.nama}
                                    </SelectItem>
                                ))}
                            </SelectContent>
                        </Select>

                        <Select
                            value={filterLokal.status_aktif || '__semua__'}
                            onValueChange={(v) => terapkanFilter({ ...filterLokal, status_aktif: v === '__semua__' ? '' : v })}
                        >
                            <SelectTrigger className="h-9">
                                <SelectValue placeholder="Semua Status Aktif" />
                            </SelectTrigger>
                            <SelectContent>
                                <SelectItem value="__semua__">Semua Status Aktif</SelectItem>
                                {opsi.status_aktif.map((o) => (
                                    <SelectItem key={o.kode} value={o.kode}>
                                        {o.nama}
                                    </SelectItem>
                                ))}
                            </SelectContent>
                        </Select>

                        <Select
                            value={filterLokal.status_sk || '__semua__'}
                            onValueChange={(v) => terapkanFilter({ ...filterLokal, status_sk: v === '__semua__' ? '' : v })}
                        >
                            <SelectTrigger className="h-9">
                                <SelectValue placeholder="Semua Status SK" />
                            </SelectTrigger>
                            <SelectContent>
                                <SelectItem value="__semua__">Semua Status SK</SelectItem>
                                {opsi.status_sk.map((o) => (
                                    <SelectItem key={o.kode} value={o.kode}>
                                        {o.nama}
                                    </SelectItem>
                                ))}
                            </SelectContent>
                        </Select>

                        <div className="flex flex-wrap items-center gap-2 md:col-span-6">
                            <Button type="submit" size="sm" variant="outline" className="h-8 text-xs">
                                Terapkan Pencarian
                            </Button>
                            {(filterLokal.cari ||
                                filterLokal.bidang_id ||
                                filterLokal.jabatan_id ||
                                filterLokal.status_kepegawaian ||
                                filterLokal.status_aktif ||
                                filterLokal.status_sk) && (
                                <Button type="button" size="sm" variant="ghost" onClick={resetFilter} className="h-8 text-xs">
                                    Atur Ulang Filter
                                </Button>
                            )}
                            {!akses.boleh_lihat_sensitif && (
                                <span className="text-muted-foreground ml-auto text-xs">
                                    Tampilan direktori non-sensitif (NIK penuh &amp; berkas pribadi hanya untuk Bidang SAU dan Pimpinan terkait).
                                </span>
                            )}
                        </div>
                    </form>
                </section>

                <DataTable
                    columns={kolom}
                    data={daftar_amil}
                    keyExtractor={(a) => a.id}
                    emptyMessage="Tidak ada data amil yang sesuai dengan kriteria pencarian."
                />
            </div>

            <Sheet open={sheetTerbuka} onOpenChange={setSheetTerbuka}>
                <SheetContent className="w-full overflow-y-auto sm:max-w-[580px]">
                    <SheetHeader>
                        <SheetTitle>{form.data.id ? 'Ubah Data Amil' : 'Tambah Data Amil Baru'}</SheetTitle>
                        <SheetDescription>
                            Data di modul SDM menjadi rujukan tunggal kepegawaian amil pada profil pengguna maupun persuratan.
                        </SheetDescription>
                    </SheetHeader>

                    <form onSubmit={kirimSimpan} className="mt-5 space-y-4">
                        <fieldset className="space-y-3 rounded-xl border p-3.5">
                            <legend className="px-1 text-xs font-semibold">Identitas Pribadi</legend>

                            <div className="grid gap-3 sm:grid-cols-2">
                                <div className="space-y-1.5">
                                    <Label htmlFor="amil-nama">Nama Lengkap (wajib)</Label>
                                    <Input
                                        id="amil-nama"
                                        value={form.data.nama}
                                        onChange={(e) => form.setData('nama', e.target.value)}
                                        required
                                        className="h-9"
                                    />
                                    {form.errors.nama && <p className="text-destructive text-xs">{form.errors.nama}</p>}
                                </div>

                                <div className="space-y-1.5">
                                    <Label htmlFor="amil-nip">NIP / NIA</Label>
                                    <Input
                                        id="amil-nip"
                                        value={form.data.nip}
                                        onChange={(e) => form.setData('nip', e.target.value)}
                                        placeholder="Nomor Induk Amil"
                                        className="h-9"
                                    />
                                    {form.errors.nip && <p className="text-destructive text-xs">{form.errors.nip}</p>}
                                </div>
                            </div>

                            <div className="grid gap-3 sm:grid-cols-2">
                                <InputNIK
                                    id="amil-nik"
                                    label={`NIK (16 digit)${amilSedangDiubah?.nik_masked ? ` · ${amilSedangDiubah.nik_masked}` : ''}`}
                                    value={form.data.nik}
                                    onChange={(v) => form.setData('nik', v)}
                                    error={form.errors.nik}
                                    helperText={amilSedangDiubah?.punya_nik ? 'Isi hanya jika ingin mengubah NIK.' : undefined}
                                />

                                <div className="space-y-1.5">
                                    <Label htmlFor="amil-jk" className="block truncate">
                                        Jenis Kelamin
                                    </Label>
                                    <Select
                                        value={form.data.jenis_kelamin || '__kosong__'}
                                        onValueChange={(v) => form.setData('jenis_kelamin', v === '__kosong__' ? '' : v)}
                                    >
                                        <SelectTrigger id="amil-jk" className="h-9">
                                            <SelectValue placeholder="Pilih" />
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

                            <div className="grid gap-3 sm:grid-cols-2">
                                <div className="space-y-1.5">
                                    <Label htmlFor="amil-telepon" className="block truncate">
                                        Telepon / WhatsApp
                                    </Label>
                                    <InputTelepon
                                        id="amil-telepon"
                                        value={form.data.telepon}
                                        onChange={(v) => form.setData('telepon', v)}
                                    />
                                    {form.errors.telepon && <p className="text-destructive text-xs">{form.errors.telepon}</p>}
                                </div>

                                <div className="space-y-1.5">
                                    <Label htmlFor="amil-email">Surel</Label>
                                    <Input
                                        id="amil-email"
                                        type="email"
                                        value={form.data.email}
                                        onChange={(e) => form.setData('email', e.target.value)}
                                        className="h-9"
                                    />
                                    {form.errors.email && <p className="text-destructive text-xs">{form.errors.email}</p>}
                                </div>
                            </div>

                            <div className="grid gap-3 sm:grid-cols-3">
                                <div className="space-y-1.5">
                                    <Label htmlFor="amil-tempat-lahir">Tempat Lahir</Label>
                                    <Input
                                        id="amil-tempat-lahir"
                                        value={form.data.tempat_lahir}
                                        onChange={(e) => form.setData('tempat_lahir', e.target.value)}
                                        className="h-9"
                                    />
                                </div>

                                <div className="space-y-1.5">
                                    <Label htmlFor="amil-tanggal-lahir" className="block truncate">
                                        Tanggal Lahir
                                    </Label>
                                    <DatePicker
                                        id="amil-tanggal-lahir"
                                        value={form.data.tanggal_lahir}
                                        onChange={(v) => form.setData('tanggal_lahir', v)}
                                        clearable
                                    />
                                </div>

                                <div className="space-y-1.5">
                                    <Label htmlFor="amil-pendidikan">Pendidikan Terakhir</Label>
                                    <Select
                                        value={form.data.pendidikan_terakhir || '__kosong__'}
                                        onValueChange={(v) => form.setData('pendidikan_terakhir', v === '__kosong__' ? '' : v)}
                                    >
                                        <SelectTrigger id="amil-pendidikan" className="h-9">
                                            <SelectValue placeholder="Pilih" />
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
                                <Label htmlFor="amil-alamat">Alamat Domisili</Label>
                                <textarea
                                    id="amil-alamat"
                                    value={form.data.alamat}
                                    onChange={(e) => form.setData('alamat', e.target.value)}
                                    rows={2}
                                    className="border-input bg-background focus-visible:ring-ring w-full rounded-md border px-3 py-2 text-sm focus-visible:ring-2 focus-visible:outline-hidden"
                                />
                            </div>
                        </fieldset>

                        <fieldset className="space-y-3 rounded-xl border p-3.5">
                            <legend className="px-1 text-xs font-semibold">Kepegawaian &amp; Penautan Akun</legend>

                            <div className="grid gap-3 sm:grid-cols-2">
                                <div className="space-y-1.5">
                                    <Label htmlFor="amil-jabatan">Jabatan Master</Label>
                                    <Select value={form.data.jabatan_id || '__kosong__'} onValueChange={pilihJabatan}>
                                        <SelectTrigger id="amil-jabatan" className="h-9">
                                            <SelectValue placeholder="Pilih jabatan" />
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
                                    {form.errors.jabatan_id && <p className="text-destructive text-xs">{form.errors.jabatan_id}</p>}
                                </div>

                                <div className="space-y-1.5">
                                    <Label htmlFor="amil-bidang">Bidang / Unit Kerja</Label>
                                    <Select
                                        value={form.data.bidang_id || '__kosong__'}
                                        onValueChange={(v) => form.setData('bidang_id', v === '__kosong__' ? '' : v)}
                                    >
                                        <SelectTrigger id="amil-bidang" className="h-9">
                                            <SelectValue placeholder="Pilih bidang" />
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
                                    {form.errors.bidang_id && <p className="text-destructive text-xs">{form.errors.bidang_id}</p>}
                                </div>
                            </div>

                            <div className="grid gap-3 sm:grid-cols-2">
                                <div className="space-y-1.5">
                                    <Label htmlFor="amil-jabatan-catatan" className="block truncate">
                                        Jabatan Tambahan (opsional)
                                    </Label>
                                    <Input
                                        id="amil-jabatan-catatan"
                                        value={form.data.jabatan_catatan}
                                        onChange={(e) => form.setData('jabatan_catatan', e.target.value)}
                                        placeholder="Jika belum ada di master"
                                        className="h-9"
                                    />
                                </div>

                                <div className="space-y-1.5">
                                    <Label htmlFor="amil-tanggal-masuk" className="block truncate">
                                        Tanggal Masuk
                                    </Label>
                                    <DatePicker
                                        id="amil-tanggal-masuk"
                                        value={form.data.tanggal_masuk}
                                        onChange={(v) => form.setData('tanggal_masuk', v)}
                                        clearable
                                    />
                                </div>
                            </div>

                            <div className="grid gap-3 sm:grid-cols-2">
                                <div className="space-y-1.5">
                                    <Label htmlFor="amil-status-kepegawaian">Status Kepegawaian</Label>
                                    <Select
                                        value={form.data.status_kepegawaian}
                                        onValueChange={(v) => form.setData('status_kepegawaian', v)}
                                    >
                                        <SelectTrigger id="amil-status-kepegawaian" className="h-9">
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

                                <div className="space-y-1.5">
                                    <Label htmlFor="amil-status-aktif">Status Keaktifan</Label>
                                    <Select value={form.data.status_aktif} onValueChange={(v) => form.setData('status_aktif', v)}>
                                        <SelectTrigger id="amil-status-aktif" className="h-9">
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
                            </div>

                            <div className="grid gap-3 sm:grid-cols-2">
                                <div className="space-y-1.5">
                                    <Label htmlFor="amil-nomor-sk" className="block truncate">
                                        Nomor SK Terakhir
                                    </Label>
                                    <Input
                                        id="amil-nomor-sk"
                                        value={form.data.nomor_sk_terakhir}
                                        onChange={(e) => form.setData('nomor_sk_terakhir', e.target.value)}
                                        placeholder="Opsional, unggah di tab SK"
                                        className="h-9"
                                    />
                                </div>

                                <div className="space-y-1.5">
                                    <Label htmlFor="amil-user" className="block truncate">
                                        Tautkan Akun Login (opsional)
                                    </Label>
                                    <Select
                                        value={form.data.user_id || '__kosong__'}
                                        onValueChange={(v) => form.setData('user_id', v === '__kosong__' ? '' : v)}
                                    >
                                        <SelectTrigger id="amil-user" className="h-9">
                                            <SelectValue placeholder="Pilih akun login" />
                                        </SelectTrigger>
                                        <SelectContent>
                                            <SelectItem value="__kosong__">Tanpa Akun Login</SelectItem>
                                            {opsiUserUntukSheet.map((u) => (
                                                <SelectItem key={u.id} value={String(u.id)}>
                                                    {u.name} (@{u.username ?? u.email})
                                                </SelectItem>
                                            ))}
                                        </SelectContent>
                                    </Select>
                                    {form.errors.user_id && <p className="text-destructive text-xs">{form.errors.user_id}</p>}
                                </div>
                            </div>

                            <div className="space-y-1.5">
                                <Label htmlFor="amil-catatan">Catatan Kepegawaian</Label>
                                <textarea
                                    id="amil-catatan"
                                    value={form.data.catatan}
                                    onChange={(e) => form.setData('catatan', e.target.value)}
                                    rows={2}
                                    className="border-input bg-background focus-visible:ring-ring w-full rounded-md border px-3 py-2 text-sm focus-visible:ring-2 focus-visible:outline-hidden"
                                />
                            </div>
                        </fieldset>

                        <SheetFooter className="border-t pt-4">
                            <Button type="button" variant="outline" onClick={() => setSheetTerbuka(false)} className="h-9">
                                Batal
                            </Button>
                            <Button type="submit" disabled={form.processing} className="h-9">
                                {form.processing ? 'Menyimpan...' : 'Simpan Data Amil'}
                            </Button>
                        </SheetFooter>
                    </form>
                </SheetContent>
            </Sheet>
        </AppLayout>
    );
}
