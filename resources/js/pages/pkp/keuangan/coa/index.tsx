import { EmptyState, InputCari, PageHeader, StatusBadge, UnggahBerkas } from '@/components/app';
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
import { Tabs, TabsContent, TabsList, TabsTrigger } from '@/components/ui/tabs';
import { useDebouncedValue } from '@/hooks/use-debounce';
import AppLayout from '@/layouts/app-layout';
import { type BreadcrumbItem } from '@/types';
import { Head, router, useForm } from '@inertiajs/react';
import {
    AlertTriangle,
    CheckCircle2,
    ChevronDown,
    ChevronRight,
    Eye,
    FileDown,
    FolderTree,
    Info,
    Pencil,
    Plus,
    Power,
    RefreshCw,
    RotateCcw,
    Save,
    Upload,
} from 'lucide-react';
import * as React from 'react';

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'PKP', href: '/pkp' },
    { title: 'Keuangan', href: '/pkp/keuangan' },
    { title: 'Bagan Akun (COA)', href: '/pkp/keuangan/coa' },
];

interface CoaBaris {
    id: number;
    kode: string;
    nama: string;
    parent_id: number | null;
    parent_kode: string | null;
    level: number;
    tipe: string;
    sub_tipe: string | null;
    posisi_normal: 'debit' | 'kredit';
    dana_kelompok_id: number | null;
    dana_kelompok_kode: string | null;
    dana_kelompok_nama: string | null;
    kelompok_psak: string;
    kategori_arus_kas: string | null;
    bisa_diposting: boolean;
    is_sistem: boolean;
    urutan: number;
    keterangan: string | null;
    aktif: boolean;
    children_count: number;
}

interface DanaKelompokOpsi {
    id: number;
    kode: string;
    nama: string;
}

interface RekeningPemetaanItem {
    id: number;
    bank: string;
    no_rekening: string;
    atas_nama: string;
    jenis_dana: string | null;
    coa_id: number | null;
}

interface KategoriAsetPemetaanItem {
    id: number;
    kode: string;
    nama: string;
    umur_ekonomis_bulan: number;
    coa_id: number | null;
    coa_beban_penyusutan_id: number | null;
    coa_akumulasi_penyusutan_id: number | null;
}

interface SumberDanaPemetaanItem {
    id: number;
    kode: string;
    nama: string;
    kelompok: string | null;
    coa_penerimaan_id: number | null;
    coa_penyaluran_id: number | null;
    coa_hak_amil_id: number | null;
}

interface RiwayatImporCoa {
    id: number;
    nama_berkas: string;
    status: string;
    total_baris: number;
    baris_sukses: number;
    baris_gagal: number;
    pengguna: string;
    created_at: string | null;
    baris_galat: {
        nomor_baris: number;
        kunci: string;
        galat: string[];
    }[];
}

interface BarisPratinjauCoa {
    baris_ke: number;
    kode: string;
    nama: string;
    kode_induk: string | null;
    tipe: string;
    posisi_normal: string;
    bisa_diposting: boolean;
    aksi: 'baru' | 'perbarui' | 'galat';
    galat: string[];
}

interface Props {
    coa_list: CoaBaris[];
    pengaturan: {
        tanggal_cutover: string;
        tahun_buku_aktif: number;
        coa_kas_tunai_id: number | null;
        coa_piutang_default_id: number | null;
        coa_hak_amil_terima_id: number | null;
        coa_selisih_kas_lebih_id: number | null;
        coa_selisih_kas_kurang_id: number | null;
        catatan: string;
    };
    dana_kelompok_list: DanaKelompokOpsi[];
    rekening_list: RekeningPemetaanItem[];
    kategori_aset_list: KategoriAsetPemetaanItem[];
    sumber_dana_list: SumberDanaPemetaanItem[];
    riwayat_impor: RiwayatImporCoa[];
    opsi: {
        tipe: string[];
        posisi_normal: string[];
        kelompok_psak: string[];
        kategori_arus_kas: string[];
    };
    akses: {
        boleh_kelola: boolean;
    };
}

const LABEL_TIPE: Record<string, string> = {
    aset: 'Aset',
    liabilitas: 'Liabilitas',
    saldo_dana: 'Saldo Dana',
    penerimaan: 'Penerimaan Dana',
    penyaluran_beban: 'Penyaluran & Beban',
};

const LABEL_KELOMPOK_PSAK: Record<string, string> = {
    zakat: 'Zakat',
    infak: 'Infak / Sedekah',
    amil: 'Amil',
    nonhalal: 'Nonhalal',
    umum: 'Umum',
};

const LABEL_ARUS_KAS: Record<string, string> = {
    operasi: 'Aktivitas Operasi',
    investasi: 'Aktivitas Investasi',
    pendanaan: 'Aktivitas Pendanaan',
    kas_setara_kas: 'Kas dan Setara Kas',
};

function pilihNilaiOpsi(val: number | null): string {
    return val ? String(val) : 'kosong';
}

function keNullableId(val: string): number | null {
    if (!val || val === 'kosong') return null;
    const n = Number(val);
    return Number.isFinite(n) && n > 0 ? n : null;
}

export default function CoaIndex({
    coa_list,
    pengaturan,
    dana_kelompok_list,
    rekening_list,
    kategori_aset_list,
    sumber_dana_list,
    riwayat_impor,
    opsi,
    akses,
}: Props) {
    const [tabAktif, setTabAktif] = React.useState<'coa' | 'pengaturan' | 'impor'>('coa');

    // Filter COA
    const [cari, setCari] = React.useState('');
    const cariDebounced = useDebouncedValue(cari, 180);
    const [filterTipe, setFilterTipe] = React.useState('semua');
    const [filterKelompok, setFilterKelompok] = React.useState('semua');
    const [filterStatus, setFilterStatus] = React.useState('aktif');
    const [terlipatIds, setTerlipatIds] = React.useState<Set<number>>(() => new Set());

    // Dialog Tambah/Ubah COA
    const [dialogCoaTerbuka, setDialogCoaTerbuka] = React.useState(false);
    const [coaDiedit, setCoaDiedit] = React.useState<CoaBaris | null>(null);
    const formCoa = useForm<{
        id: number | null;
        kode: string;
        nama: string;
        parent_id: string;
        tipe: string;
        sub_tipe: string;
        posisi_normal: string;
        dana_kelompok_id: string;
        kelompok_psak: string;
        kategori_arus_kas: string;
        bisa_diposting: boolean;
        urutan: string;
        keterangan: string;
    }>({
        id: null,
        kode: '',
        nama: '',
        parent_id: 'kosong',
        tipe: 'aset',
        sub_tipe: '',
        posisi_normal: 'debit',
        dana_kelompok_id: 'kosong',
        kelompok_psak: 'umum',
        kategori_arus_kas: 'kosong',
        bisa_diposting: true,
        urutan: '0',
        keterangan: '',
    });

    // Dialog Konfirmasi Nonaktifkan / Aktifkan
    const [targetToggle, setTargetToggle] = React.useState<CoaBaris | null>(null);
    const [alasanToggle, setAlasanToggle] = React.useState('');
    const [sedangToggle, setSedangToggle] = React.useState(false);
    const [galatToggle, setGalatToggle] = React.useState<string | null>(null);

    // Form Pengaturan Cutover & Pemetaan Akun
    const formPengaturan = useForm({
        tanggal_cutover: pengaturan.tanggal_cutover ?? '',
        tahun_buku_aktif: String(pengaturan.tahun_buku_aktif ?? new Date().getFullYear()),
        coa_kas_tunai_id: pengaturan.coa_kas_tunai_id,
        coa_piutang_default_id: pengaturan.coa_piutang_default_id,
        coa_hak_amil_terima_id: pengaturan.coa_hak_amil_terima_id,
        coa_selisih_kas_lebih_id: pengaturan.coa_selisih_kas_lebih_id,
        coa_selisih_kas_kurang_id: pengaturan.coa_selisih_kas_kurang_id,
        catatan: pengaturan.catatan ?? '',
        pemetaan_rekening: rekening_list.map((r) => ({ id: r.id, coa_id: r.coa_id })),
        pemetaan_kategori_aset: kategori_aset_list.map((k) => ({
            id: k.id,
            coa_id: k.coa_id,
            coa_beban_penyusutan_id: k.coa_beban_penyusutan_id,
            coa_akumulasi_penyusutan_id: k.coa_akumulasi_penyusutan_id,
        })),
        pemetaan_sumber_dana: sumber_dana_list.map((sd) => ({
            id: sd.id,
            coa_penerimaan_id: sd.coa_penerimaan_id,
            coa_penyaluran_id: sd.coa_penyaluran_id,
            coa_hak_amil_id: sd.coa_hak_amil_id,
        })),
    });

    // State Impor Excel COA
    const [berkasImpor, setBerkasImpor] = React.useState<File | null>(null);
    const [sedangPratinjau, setSedangPratinjau] = React.useState(false);
    const [sedangTerapkanImpor, setSedangTerapkanImpor] = React.useState(false);
    const [galatImpor, setGalatImpor] = React.useState<string | null>(null);
    const [filterImporTab, setFilterImporTab] = React.useState<'semua' | 'valid' | 'galat'>('semua');
    const [pratinjauImpor, setPratinjauImpor] = React.useState<{
        token: string;
        nama_berkas: string;
        ringkasan: { total_baris: number; valid: number; baru: number; perbarui: number; galat: number };
        baris: BarisPratinjauCoa[];
    } | null>(null);
    const [riwayatGalatTerpilih, setRiwayatGalatTerpilih] = React.useState<RiwayatImporCoa | null>(null);

    const coaById = React.useMemo(() => {
        const peta = new Map<number, CoaBaris>();
        for (const c of coa_list) {
            peta.set(c.id, c);
        }
        return peta;
    }, [coa_list]);

    const akunIndukKandidat = React.useMemo(
        () => coa_list.filter((c) => !c.bisa_diposting && c.aktif && c.level < 4),
        [coa_list],
    );

    const akunDetailAktif = React.useMemo(
        () => coa_list.filter((c) => c.bisa_diposting && c.aktif),
        [coa_list],
    );

    const modePencarianAktif =
        cariDebounced.trim() !== '' || filterTipe !== 'semua' || filterKelompok !== 'semua' || filterStatus !== 'aktif';

    const daftarTampil = React.useMemo(() => {
        const q = cariDebounced.trim().toLowerCase();

        const cocok = coa_list.filter((c) => {
            if (filterTipe !== 'semua' && c.tipe !== filterTipe) return false;
            if (filterKelompok !== 'semua' && String(c.dana_kelompok_id ?? '') !== filterKelompok) return false;
            if (filterStatus === 'aktif' && !c.aktif) return false;
            if (filterStatus === 'nonaktif' && c.aktif) return false;
            if (q !== '' && !c.kode.toLowerCase().includes(q) && !c.nama.toLowerCase().includes(q)) return false;
            return true;
        });

        if (modePencarianAktif) {
            return cocok;
        }

        return cocok.filter((c) => {
            let parentId = c.parent_id;
            let guard = 0;
            while (parentId !== null && guard < 10) {
                if (terlipatIds.has(parentId)) {
                    return false;
                }
                parentId = coaById.get(parentId)?.parent_id ?? null;
                guard++;
            }
            return true;
        });
    }, [coa_list, coaById, cariDebounced, filterTipe, filterKelompok, filterStatus, modePencarianAktif, terlipatIds]);

    const toggleLipat = (id: number) => {
        setTerlipatIds((prev) => {
            const next = new Set(prev);
            if (next.has(id)) {
                next.delete(id);
            } else {
                next.add(id);
            }
            return next;
        });
    };

    const lipatSemua = () => {
        setTerlipatIds(new Set(coa_list.filter((c) => c.children_count > 0).map((c) => c.id)));
    };

    const bukaSemua = () => {
        setTerlipatIds(new Set());
    };

    const bukaTambahCoa = (induk?: CoaBaris) => {
        setCoaDiedit(null);
        formCoa.clearErrors();
        formCoa.setData({
            id: null,
            kode: induk ? `${induk.kode}.` : '',
            nama: '',
            parent_id: induk ? String(induk.id) : 'kosong',
            tipe: induk ? induk.tipe : 'aset',
            sub_tipe: induk?.sub_tipe ?? '',
            posisi_normal: induk ? induk.posisi_normal : 'debit',
            dana_kelompok_id: induk?.dana_kelompok_id ? String(induk.dana_kelompok_id) : 'kosong',
            kelompok_psak: induk?.kelompok_psak ?? 'umum',
            kategori_arus_kas: induk?.kategori_arus_kas ?? 'kosong',
            bisa_diposting: true,
            urutan: '0',
            keterangan: '',
        });
        setDialogCoaTerbuka(true);
    };

    const bukaEditCoa = (coa: CoaBaris) => {
        setCoaDiedit(coa);
        formCoa.clearErrors();
        formCoa.setData({
            id: coa.id,
            kode: coa.kode,
            nama: coa.nama,
            parent_id: coa.parent_id ? String(coa.parent_id) : 'kosong',
            tipe: coa.tipe,
            sub_tipe: coa.sub_tipe ?? '',
            posisi_normal: coa.posisi_normal,
            dana_kelompok_id: coa.dana_kelompok_id ? String(coa.dana_kelompok_id) : 'kosong',
            kelompok_psak: coa.kelompok_psak || 'umum',
            kategori_arus_kas: coa.kategori_arus_kas ?? 'kosong',
            bisa_diposting: coa.bisa_diposting,
            urutan: String(coa.urutan),
            keterangan: coa.keterangan ?? '',
        });
        setDialogCoaTerbuka(true);
    };

    const kirimFormCoa = (e: React.FormEvent) => {
        e.preventDefault();
        formCoa.transform((d) => ({
            id: d.id,
            kode: d.kode,
            nama: d.nama,
            parent_id: keNullableId(d.parent_id),
            tipe: d.tipe,
            sub_tipe: d.sub_tipe || null,
            posisi_normal: d.posisi_normal,
            dana_kelompok_id: keNullableId(d.dana_kelompok_id),
            kelompok_psak: d.kelompok_psak,
            kategori_arus_kas: d.kategori_arus_kas === 'kosong' ? null : d.kategori_arus_kas,
            bisa_diposting: d.bisa_diposting,
            urutan: Number(d.urutan) || 0,
            keterangan: d.keterangan || null,
        }));

        formCoa.post('/pkp/keuangan/coa', {
            preserveScroll: true,
            onSuccess: () => {
                setDialogCoaTerbuka(false);
                setCoaDiedit(null);
            },
        });
    };

    const kirimToggleAktif = () => {
        if (!targetToggle) return;
        setSedangToggle(true);
        setGalatToggle(null);

        router.post(
            `/pkp/keuangan/coa/${targetToggle.id}/toggle-aktif`,
            {
                aktif: !targetToggle.aktif,
                alasan: alasanToggle.trim() || null,
            },
            {
                preserveScroll: true,
                onSuccess: () => {
                    setTargetToggle(null);
                    setAlasanToggle('');
                },
                onError: (errors) => {
                    const pesan = errors.aktif ?? Object.values(errors)[0];
                    setGalatToggle(pesan ?? 'Gagal mengubah status akun COA.');
                },
                onFinish: () => {
                    setSedangToggle(false);
                },
            },
        );
    };

    const kirimFormPengaturan = (e: React.FormEvent) => {
        e.preventDefault();
        formPengaturan.transform((d) => ({
            ...d,
            tanggal_cutover: d.tanggal_cutover || null,
            tahun_buku_aktif: Number(d.tahun_buku_aktif) || null,
        }));

        formPengaturan.post('/pkp/keuangan/pengaturan', {
            preserveScroll: true,
        });
    };

    const tanganiPilihBerkasImpor = async (file: File | null) => {
        setBerkasImpor(file);
        setGalatImpor(null);
        setPratinjauImpor(null);
        setFilterImporTab('semua');

        if (!file) return;

        setSedangPratinjau(true);
        const body = new FormData();
        body.append('berkas', file);
        const csrf = document.querySelector<HTMLMetaElement>('meta[name="csrf-token"]')?.content ?? '';

        try {
            const res = await fetch('/pkp/keuangan/coa/impor/pratinjau', {
                method: 'POST',
                headers: {
                    'X-CSRF-TOKEN': csrf,
                    Accept: 'application/json',
                },
                body,
            });

            const json = await res.json().catch(() => null);
            if (!res.ok) {
                setGalatImpor(json?.errors?.berkas?.[0] ?? json?.message ?? 'Berkas gagal dibaca. Pastikan format sesuai templat.');
                return;
            }

            setPratinjauImpor({
                token: json.token,
                nama_berkas: json.nama_berkas,
                ringkasan: json.ringkasan,
                baris: json.baris ?? [],
            });
        } catch {
            setGalatImpor('Terjadi gangguan jaringan saat memeriksa berkas.');
        } finally {
            setSedangPratinjau(false);
        }
    };

    const konfirmasiTerapkanImpor = () => {
        if (!pratinjauImpor?.token || pratinjauImpor.ringkasan.valid === 0) return;

        setSedangTerapkanImpor(true);
        router.post(
            '/pkp/keuangan/coa/impor/terapkan',
            { token: pratinjauImpor.token },
            {
                preserveScroll: true,
                onSuccess: () => {
                    setBerkasImpor(null);
                    setPratinjauImpor(null);
                    setGalatImpor(null);
                },
                onError: (errors) => {
                    setGalatImpor(errors.token ?? Object.values(errors)[0] ?? 'Impor gagal diterapkan.');
                },
                onFinish: () => {
                    setSedangTerapkanImpor(false);
                },
            },
        );
    };

    const barisPratinjauTersaring = React.useMemo(() => {
        if (!pratinjauImpor) return [];
        if (filterImporTab === 'valid') return pratinjauImpor.baris.filter((b) => b.aksi !== 'galat');
        if (filterImporTab === 'galat') return pratinjauImpor.baris.filter((b) => b.aksi === 'galat');
        return pratinjauImpor.baris;
    }, [pratinjauImpor, filterImporTab]);

    return (
        <AppLayout breadcrumbs={breadcrumbs}>
            <Head title="Bagan Akun (COA) dan Pengaturan Keuangan" />

            <div className="mx-auto flex w-full max-w-[1440px] flex-1 flex-col gap-4 p-4 sm:p-6">
                <PageHeader
                    title="Bagan Akun (COA) dan Pengaturan Keuangan"
                    description="Struktur Bagan Akun standar BAZNAS PSAK 109 (409), pengaturan tanggal cutover jurnal otomatis, serta pemetaan akun rekening, aset, dan sumber dana."
                    breadcrumbs={breadcrumbs}
                    actions={
                        akses.boleh_kelola ? (
                            <Button type="button" className="h-9 gap-1.5" onClick={() => bukaTambahCoa()}>
                                <Plus className="h-4 w-4" aria-hidden="true" />
                                <span>Tambah Akun COA</span>
                            </Button>
                        ) : undefined
                    }
                />

                {!akses.boleh_kelola && (
                    <Alert>
                        <Info className="h-4 w-4" aria-hidden="true" />
                        <AlertDescription>
                            Anda membuka halaman ini dalam mode lihat saja. Perubahan Bagan Akun, pengaturan cutover, dan impor hanya tersedia untuk staf
                            Keuangan, Kepala Bagian PKP, atau Administrator Sistem.
                        </AlertDescription>
                    </Alert>
                )}

                <Tabs value={tabAktif} onValueChange={(v) => setTabAktif(v as 'coa' | 'pengaturan' | 'impor')}>
                    <TabsList className="h-auto w-full flex-wrap justify-start gap-1 sm:w-auto">
                        <TabsTrigger value="coa" className="h-9 gap-1.5">
                            <FolderTree className="h-4 w-4" aria-hidden="true" />
                            <span>Bagan Akun ({coa_list.length})</span>
                        </TabsTrigger>
                        <TabsTrigger value="pengaturan" className="h-9 gap-1.5">
                            <Save className="h-4 w-4" aria-hidden="true" />
                            <span>Pengaturan Cutover &amp; Pemetaan</span>
                        </TabsTrigger>
                        {akses.boleh_kelola && (
                            <TabsTrigger value="impor" className="h-9 gap-1.5">
                                <Upload className="h-4 w-4" aria-hidden="true" />
                                <span>Impor Excel COA</span>
                            </TabsTrigger>
                        )}
                    </TabsList>

                    <TabsContent value="coa" className="mt-4 space-y-4">
                        <section className="bg-card border-border rounded-2xl border p-4 shadow-xs sm:p-5">
                            <div className="flex flex-col gap-3 lg:flex-row lg:items-center lg:justify-between">
                                <div className="grid flex-1 gap-3 sm:grid-cols-2 lg:grid-cols-4">
                                    <div>
                                        <Label htmlFor="coa-cari" className="sr-only">
                                            Cari kode atau nama akun COA
                                        </Label>
                                        <InputCari
                                            id="coa-cari"
                                            value={cari}
                                            onChange={setCari}
                                            placeholder="Cari kode atau nama akun..."
                                            containerClassName="w-full"
                                        />
                                    </div>

                                    <div>
                                        <Label htmlFor="filter-tipe-coa" className="sr-only">
                                            Filter tipe akun
                                        </Label>
                                        <Select value={filterTipe} onValueChange={setFilterTipe}>
                                            <SelectTrigger id="filter-tipe-coa" className="h-9">
                                                <SelectValue placeholder="Semua Tipe" />
                                            </SelectTrigger>
                                            <SelectContent>
                                                <SelectItem value="semua">Semua Tipe Akun</SelectItem>
                                                {opsi.tipe.map((t) => (
                                                    <SelectItem key={t} value={t}>
                                                        {LABEL_TIPE[t] ?? t}
                                                    </SelectItem>
                                                ))}
                                            </SelectContent>
                                        </Select>
                                    </div>

                                    <div>
                                        <Label htmlFor="filter-kelompok-coa" className="sr-only">
                                            Filter kelompok dana
                                        </Label>
                                        <Select value={filterKelompok} onValueChange={setFilterKelompok}>
                                            <SelectTrigger id="filter-kelompok-coa" className="h-9">
                                                <SelectValue placeholder="Semua Kelompok Dana" />
                                            </SelectTrigger>
                                            <SelectContent>
                                                <SelectItem value="semua">Semua Kelompok Dana</SelectItem>
                                                {dana_kelompok_list.map((dk) => (
                                                    <SelectItem key={dk.id} value={String(dk.id)}>
                                                        {dk.nama} ({dk.kode})
                                                    </SelectItem>
                                                ))}
                                            </SelectContent>
                                        </Select>
                                    </div>

                                    <div>
                                        <Label htmlFor="filter-status-coa" className="sr-only">
                                            Filter status aktif
                                        </Label>
                                        <Select value={filterStatus} onValueChange={setFilterStatus}>
                                            <SelectTrigger id="filter-status-coa" className="h-9">
                                                <SelectValue placeholder="Status Akun" />
                                            </SelectTrigger>
                                            <SelectContent>
                                                <SelectItem value="aktif">Akun Aktif</SelectItem>
                                                <SelectItem value="nonaktif">Akun Nonaktif</SelectItem>
                                                <SelectItem value="semua">Semua Status</SelectItem>
                                            </SelectContent>
                                        </Select>
                                    </div>
                                </div>

                                <div className="flex flex-wrap items-center gap-2">
                                    {!modePencarianAktif && (
                                        <>
                                            <Button type="button" variant="outline" size="sm" className="h-9" onClick={bukaSemua}>
                                                Buka Semua
                                            </Button>
                                            <Button type="button" variant="outline" size="sm" className="h-9" onClick={lipatSemua}>
                                                Lipat Semua
                                            </Button>
                                        </>
                                    )}
                                    {modePencarianAktif && (
                                        <Button
                                            type="button"
                                            variant="ghost"
                                            size="sm"
                                            className="h-9 gap-1.5"
                                            onClick={() => {
                                                setCari('');
                                                setFilterTipe('semua');
                                                setFilterKelompok('semua');
                                                setFilterStatus('aktif');
                                            }}
                                        >
                                            <RotateCcw className="h-3.5 w-3.5" aria-hidden="true" />
                                            <span>Reset Filter</span>
                                        </Button>
                                    )}
                                </div>
                            </div>

                            <div className="mt-4">
                                {daftarTampil.length === 0 ? (
                                    <EmptyState
                                        title="Tidak ada akun COA yang sesuai"
                                        description="Ubah kata kunci pencarian atau pilih ulang filter tipe, kelompok dana, dan status."
                                    />
                                ) : (
                                    <>
                                        {/* Tampilan Tabel Desktop */}
                                        <div className="border-border hidden overflow-x-auto rounded-xl border md:block">
                                            <table className="w-full border-collapse text-sm">
                                                <thead>
                                                    <tr className="border-border bg-surface-subtle text-muted-foreground border-b text-left text-[11px] font-semibold tracking-[0.04em] uppercase">
                                                        <th className="px-4 py-3">Kode dan Nama Akun</th>
                                                        <th className="px-3 py-3">Tipe</th>
                                                        <th className="px-3 py-3">Posisi</th>
                                                        <th className="px-3 py-3">Kelompok Dana</th>
                                                        <th className="px-3 py-3">Sifat</th>
                                                        <th className="px-3 py-3">Status</th>
                                                        {akses.boleh_kelola && <th className="px-4 py-3 text-right">Aksi</th>}
                                                    </tr>
                                                </thead>
                                                <tbody className="divide-border divide-y">
                                                    {daftarTampil.map((c) => {
                                                        const punyaAnak = c.children_count > 0;
                                                        const sedangTerlipat = terlipatIds.has(c.id);
                                                        const indentPx = Math.max(0, c.level - 1) * 20;

                                                        return (
                                                            <tr key={c.id} className="hover:bg-surface-subtle min-h-12 transition-colors">
                                                                <td className="px-4 py-2.5">
                                                                    <div className="flex items-center gap-2" style={{ paddingLeft: `${indentPx}px` }}>
                                                                        {!modePencarianAktif && punyaAnak ? (
                                                                            <button
                                                                                type="button"
                                                                                onClick={() => toggleLipat(c.id)}
                                                                                aria-expanded={!sedangTerlipat}
                                                                                aria-label={`${sedangTerlipat ? 'Bentangkan' : 'Lipat'} sub-akun ${c.kode} ${c.nama}`}
                                                                                className="text-muted-foreground hover:bg-canvas hover:text-foreground inline-flex h-7 w-7 shrink-0 items-center justify-center rounded-md"
                                                                            >
                                                                                {sedangTerlipat ? (
                                                                                    <ChevronRight className="h-4 w-4" aria-hidden="true" />
                                                                                ) : (
                                                                                    <ChevronDown className="h-4 w-4" aria-hidden="true" />
                                                                                )}
                                                                            </button>
                                                                        ) : (
                                                                            <span className="inline-block w-7 shrink-0" aria-hidden="true" />
                                                                        )}
                                                                        <span className="text-muted-foreground font-mono text-xs font-medium tabular-nums">
                                                                            {c.kode}
                                                                        </span>
                                                                        <span
                                                                            className={
                                                                                c.bisa_diposting
                                                                                    ? 'text-foreground font-normal'
                                                                                    : 'text-foreground font-semibold'
                                                                            }
                                                                        >
                                                                            {c.nama}
                                                                        </span>
                                                                    </div>
                                                                </td>
                                                                <td className="text-muted-foreground px-3 py-2.5 text-xs">
                                                                    {LABEL_TIPE[c.tipe] ?? c.tipe}
                                                                </td>
                                                                <td className="px-3 py-2.5 text-xs capitalize">{c.posisi_normal}</td>
                                                                <td className="px-3 py-2.5 text-xs">
                                                                    {c.dana_kelompok_nama ? (
                                                                        <span className="bg-surface-subtle text-foreground rounded-md px-2 py-0.5 text-xs font-medium">
                                                                            {c.dana_kelompok_nama}
                                                                        </span>
                                                                    ) : (
                                                                        <span className="text-muted-foreground">Umum</span>
                                                                    )}
                                                                </td>
                                                                <td className="px-3 py-2.5 text-xs">
                                                                    <span className="text-muted-foreground">
                                                                        {c.bisa_diposting ? 'Detail (Posting)' : 'Induk'}
                                                                    </span>
                                                                    {c.is_sistem && (
                                                                        <span className="bg-primary-soft text-primary ml-1.5 rounded-md px-1.5 py-0.5 text-[11px] font-medium">
                                                                            Sistem
                                                                        </span>
                                                                    )}
                                                                </td>
                                                                <td className="px-3 py-2.5">
                                                                    <StatusBadge
                                                                        status={c.aktif ? 'aktif' : 'draft'}
                                                                        variant={c.aktif ? 'aktif' : 'draft'}
                                                                        label={c.aktif ? 'Aktif' : 'Nonaktif'}
                                                                    />
                                                                </td>
                                                                {akses.boleh_kelola && (
                                                                    <td className="px-4 py-2.5 text-right">
                                                                        <div className="inline-flex items-center justify-end gap-1">
                                                                            {!c.bisa_diposting && c.level < 4 && c.aktif && (
                                                                                <Button
                                                                                    type="button"
                                                                                    variant="ghost"
                                                                                    size="sm"
                                                                                    className="h-8 px-2 text-xs"
                                                                                    onClick={() => bukaTambahCoa(c)}
                                                                                    title={`Tambah sub-akun di bawah ${c.kode}`}
                                                                                >
                                                                                    <Plus className="h-3.5 w-3.5" aria-hidden="true" />
                                                                                    <span className="sr-only">Tambah sub-akun {c.kode}</span>
                                                                                </Button>
                                                                            )}
                                                                            <Button
                                                                                type="button"
                                                                                variant="ghost"
                                                                                size="sm"
                                                                                className="h-8 px-2 text-xs"
                                                                                onClick={() => bukaEditCoa(c)}
                                                                                aria-label={`Ubah akun ${c.kode} ${c.nama}`}
                                                                            >
                                                                                <Pencil className="h-3.5 w-3.5" aria-hidden="true" />
                                                                            </Button>
                                                                            {!c.is_sistem && (
                                                                                <Button
                                                                                    type="button"
                                                                                    variant="ghost"
                                                                                    size="sm"
                                                                                    className={
                                                                                        c.aktif
                                                                                            ? 'text-destructive hover:bg-destructive-soft hover:text-destructive h-8 px-2 text-xs'
                                                                                            : 'text-success hover:bg-success-soft hover:text-success h-8 px-2 text-xs'
                                                                                    }
                                                                                    onClick={() => {
                                                                                        setTargetToggle(c);
                                                                                        setAlasanToggle('');
                                                                                        setGalatToggle(null);
                                                                                    }}
                                                                                    aria-label={`${c.aktif ? 'Nonaktifkan' : 'Aktifkan'} akun ${c.kode}`}
                                                                                >
                                                                                    <Power className="h-3.5 w-3.5" aria-hidden="true" />
                                                                                </Button>
                                                                            )}
                                                                        </div>
                                                                    </td>
                                                                )}
                                                            </tr>
                                                        );
                                                    })}
                                                </tbody>
                                            </table>
                                        </div>

                                        {/* Tampilan Kartu Mobile */}
                                        <div className="space-y-2.5 md:hidden">
                                            {daftarTampil.map((c) => (
                                                <article
                                                    key={c.id}
                                                    className="border-border bg-card space-y-2 rounded-xl border p-3.5"
                                                >
                                                    <div className="flex items-start justify-between gap-2">
                                                        <div className="min-w-0">
                                                            <p className="text-muted-foreground font-mono text-xs font-medium tabular-nums">
                                                                {c.kode} · Level {c.level}
                                                            </p>
                                                            <h3 className="text-foreground text-sm font-semibold">{c.nama}</h3>
                                                        </div>
                                                        <StatusBadge
                                                            status={c.aktif ? 'aktif' : 'draft'}
                                                            variant={c.aktif ? 'aktif' : 'draft'}
                                                            label={c.aktif ? 'Aktif' : 'Nonaktif'}
                                                        />
                                                    </div>

                                                    <div className="text-muted-foreground flex flex-wrap gap-x-3 gap-y-1 text-xs">
                                                        <span>{LABEL_TIPE[c.tipe] ?? c.tipe}</span>
                                                        <span className="capitalize">Normal: {c.posisi_normal}</span>
                                                        <span>{c.dana_kelompok_nama ?? 'Umum'}</span>
                                                        <span>{c.bisa_diposting ? 'Akun Detail' : 'Akun Induk'}</span>
                                                    </div>

                                                    {akses.boleh_kelola && (
                                                        <div className="flex flex-wrap gap-2 pt-1">
                                                            <Button
                                                                type="button"
                                                                variant="outline"
                                                                className="min-h-11 flex-1 gap-1.5 text-xs"
                                                                onClick={() => bukaEditCoa(c)}
                                                            >
                                                                <Pencil className="h-3.5 w-3.5" aria-hidden="true" />
                                                                <span>Ubah</span>
                                                            </Button>
                                                            {!c.is_sistem && (
                                                                <Button
                                                                    type="button"
                                                                    variant="outline"
                                                                    className="min-h-11 flex-1 gap-1.5 text-xs"
                                                                    onClick={() => {
                                                                        setTargetToggle(c);
                                                                        setAlasanToggle('');
                                                                        setGalatToggle(null);
                                                                    }}
                                                                >
                                                                    <Power className="h-3.5 w-3.5" aria-hidden="true" />
                                                                    <span>{c.aktif ? 'Nonaktifkan' : 'Aktifkan'}</span>
                                                                </Button>
                                                            )}
                                                        </div>
                                                    )}
                                                </article>
                                            ))}
                                        </div>
                                    </>
                                )}
                            </div>
                        </section>
                    </TabsContent>

                    <TabsContent value="pengaturan" className="mt-4">
                        <form onSubmit={kirimFormPengaturan} className="space-y-4">
                            <section className="bg-card border-border space-y-4 rounded-2xl border p-4 shadow-xs sm:p-5">
                                <div>
                                    <h2 className="text-foreground text-base font-semibold">Tanggal Cutover dan Akun Default</h2>
                                    <p className="text-muted-foreground text-sm">
                                        Selama tanggal cutover kosong, transaksi pengumpulan, penyaluran, dan pengeluaran belum menerbitkan jurnal otomatis.
                                    </p>
                                </div>

                                <div className="grid gap-4 md:grid-cols-2 lg:grid-cols-3">
                                    <div className="space-y-1.5">
                                        <Label htmlFor="tanggal_cutover">Tanggal Cutover Akuntansi</Label>
                                        <Input
                                            id="tanggal_cutover"
                                            type="date"
                                            disabled={!akses.boleh_kelola}
                                            value={formPengaturan.data.tanggal_cutover}
                                            onChange={(e) => formPengaturan.setData('tanggal_cutover', e.target.value)}
                                        />
                                        {formPengaturan.errors.tanggal_cutover && (
                                            <p className="text-destructive text-xs">{formPengaturan.errors.tanggal_cutover}</p>
                                        )}
                                    </div>

                                    <div className="space-y-1.5">
                                        <Label htmlFor="tahun_buku_aktif">Tahun Buku Aktif</Label>
                                        <Input
                                            id="tahun_buku_aktif"
                                            type="number"
                                            min={2020}
                                            max={2100}
                                            disabled={!akses.boleh_kelola}
                                            value={formPengaturan.data.tahun_buku_aktif}
                                            onChange={(e) => formPengaturan.setData('tahun_buku_aktif', e.target.value)}
                                        />
                                        {formPengaturan.errors.tahun_buku_aktif && (
                                            <p className="text-destructive text-xs">{formPengaturan.errors.tahun_buku_aktif}</p>
                                        )}
                                    </div>

                                    <div className="space-y-1.5">
                                        <Label htmlFor="coa_kas_tunai_id">Akun Kas Tunai Default</Label>
                                        <Select
                                            disabled={!akses.boleh_kelola}
                                            value={pilihNilaiOpsi(formPengaturan.data.coa_kas_tunai_id)}
                                            onValueChange={(v) => formPengaturan.setData('coa_kas_tunai_id', keNullableId(v))}
                                        >
                                            <SelectTrigger id="coa_kas_tunai_id" className="h-9">
                                                <SelectValue placeholder="Pilih akun kas tunai" />
                                            </SelectTrigger>
                                            <SelectContent>
                                                <SelectItem value="kosong">Belum dipilih</SelectItem>
                                                {akunDetailAktif.map((c) => (
                                                    <SelectItem key={c.id} value={String(c.id)}>
                                                        {c.kode} - {c.nama}
                                                    </SelectItem>
                                                ))}
                                            </SelectContent>
                                        </Select>
                                    </div>

                                    <div className="space-y-1.5">
                                        <Label htmlFor="coa_piutang_default_id">Akun Piutang Default</Label>
                                        <Select
                                            disabled={!akses.boleh_kelola}
                                            value={pilihNilaiOpsi(formPengaturan.data.coa_piutang_default_id)}
                                            onValueChange={(v) => formPengaturan.setData('coa_piutang_default_id', keNullableId(v))}
                                        >
                                            <SelectTrigger id="coa_piutang_default_id" className="h-9">
                                                <SelectValue placeholder="Pilih akun piutang" />
                                            </SelectTrigger>
                                            <SelectContent>
                                                <SelectItem value="kosong">Belum dipilih</SelectItem>
                                                {akunDetailAktif.map((c) => (
                                                    <SelectItem key={c.id} value={String(c.id)}>
                                                        {c.kode} - {c.nama}
                                                    </SelectItem>
                                                ))}
                                            </SelectContent>
                                        </Select>
                                    </div>

                                    <div className="space-y-1.5">
                                        <Label htmlFor="coa_hak_amil_terima_id">Akun Penerimaan Hak Amil Default</Label>
                                        <Select
                                            disabled={!akses.boleh_kelola}
                                            value={pilihNilaiOpsi(formPengaturan.data.coa_hak_amil_terima_id)}
                                            onValueChange={(v) => formPengaturan.setData('coa_hak_amil_terima_id', keNullableId(v))}
                                        >
                                            <SelectTrigger id="coa_hak_amil_terima_id" className="h-9">
                                                <SelectValue placeholder="Pilih akun hak amil" />
                                            </SelectTrigger>
                                            <SelectContent>
                                                <SelectItem value="kosong">Belum dipilih</SelectItem>
                                                {akunDetailAktif.map((c) => (
                                                    <SelectItem key={c.id} value={String(c.id)}>
                                                        {c.kode} - {c.nama}
                                                    </SelectItem>
                                                ))}
                                            </SelectContent>
                                        </Select>
                                    </div>

                                    <div className="space-y-1.5">
                                        <Label htmlFor="coa_selisih_kas_lebih_id">Akun Selisih Lebih Kas Opname</Label>
                                        <Select
                                            disabled={!akses.boleh_kelola}
                                            value={pilihNilaiOpsi(formPengaturan.data.coa_selisih_kas_lebih_id)}
                                            onValueChange={(v) => formPengaturan.setData('coa_selisih_kas_lebih_id', keNullableId(v))}
                                        >
                                            <SelectTrigger id="coa_selisih_kas_lebih_id" className="h-9">
                                                <SelectValue placeholder="Pilih akun selisih lebih" />
                                            </SelectTrigger>
                                            <SelectContent>
                                                <SelectItem value="kosong">Belum dipilih</SelectItem>
                                                {akunDetailAktif.map((c) => (
                                                    <SelectItem key={c.id} value={String(c.id)}>
                                                        {c.kode} - {c.nama}
                                                    </SelectItem>
                                                ))}
                                            </SelectContent>
                                        </Select>
                                    </div>

                                    <div className="space-y-1.5">
                                        <Label htmlFor="coa_selisih_kas_kurang_id">Akun Selisih Kurang Kas Opname</Label>
                                        <Select
                                            disabled={!akses.boleh_kelola}
                                            value={pilihNilaiOpsi(formPengaturan.data.coa_selisih_kas_kurang_id)}
                                            onValueChange={(v) => formPengaturan.setData('coa_selisih_kas_kurang_id', keNullableId(v))}
                                        >
                                            <SelectTrigger id="coa_selisih_kas_kurang_id" className="h-9">
                                                <SelectValue placeholder="Pilih akun selisih kurang" />
                                            </SelectTrigger>
                                            <SelectContent>
                                                <SelectItem value="kosong">Belum dipilih</SelectItem>
                                                {akunDetailAktif.map((c) => (
                                                    <SelectItem key={c.id} value={String(c.id)}>
                                                        {c.kode} - {c.nama}
                                                    </SelectItem>
                                                ))}
                                            </SelectContent>
                                        </Select>
                                    </div>
                                </div>

                                <div className="space-y-1.5">
                                    <Label htmlFor="catatan_pengaturan">Catatan Kebijakan Cutover</Label>
                                    <textarea
                                        id="catatan_pengaturan"
                                        rows={2}
                                        disabled={!akses.boleh_kelola}
                                        value={formPengaturan.data.catatan}
                                        onChange={(e) => formPengaturan.setData('catatan', e.target.value)}
                                        placeholder="Catatan pembukaan buku atau kebijakan saldo awal"
                                        className="border-input bg-card text-foreground placeholder:text-muted-foreground focus-visible:ring-ring flex w-full rounded-md border px-3 py-2 text-sm focus-visible:ring-2 focus-visible:outline-hidden disabled:cursor-not-allowed disabled:opacity-50"
                                    />
                                </div>
                            </section>

                            {/* Pemetaan Rekening Bank */}
                            <section className="bg-card border-border space-y-3 rounded-2xl border p-4 shadow-xs sm:p-5">
                                <div>
                                    <h3 className="text-foreground text-base font-semibold">Pemetaan COA Rekening Bank</h3>
                                    <p className="text-muted-foreground text-xs">
                                        Menghubungkan setiap rekening bank aktif ke akun Kas dan Setara Kas di Bagan Akun.
                                    </p>
                                </div>

                                <div className="space-y-3">
                                    {rekening_list.map((rek, idx) => (
                                        <div
                                            key={rek.id}
                                            className="border-border grid items-center gap-3 rounded-xl border p-3 md:grid-cols-2"
                                        >
                                            <div>
                                                <p className="text-foreground text-sm font-medium">
                                                    {rek.bank} - {rek.no_rekening}
                                                </p>
                                                <p className="text-muted-foreground text-xs">
                                                    {rek.atas_nama} ({rek.jenis_dana ?? 'Umum'})
                                                </p>
                                            </div>
                                            <div>
                                                <Label htmlFor={`rek-coa-${rek.id}`} className="sr-only">
                                                    Akun COA untuk {rek.bank} {rek.no_rekening}
                                                </Label>
                                                <Select
                                                    disabled={!akses.boleh_kelola}
                                                    value={pilihNilaiOpsi(formPengaturan.data.pemetaan_rekening[idx]?.coa_id ?? null)}
                                                    onValueChange={(v) => {
                                                        const salinan = [...formPengaturan.data.pemetaan_rekening];
                                                        salinan[idx] = { id: rek.id, coa_id: keNullableId(v) };
                                                        formPengaturan.setData('pemetaan_rekening', salinan);
                                                    }}
                                                >
                                                    <SelectTrigger id={`rek-coa-${rek.id}`} className="h-9">
                                                        <SelectValue placeholder="Pilih akun kas/bank" />
                                                    </SelectTrigger>
                                                    <SelectContent>
                                                        <SelectItem value="kosong">Belum dipetakan</SelectItem>
                                                        {akunDetailAktif.map((c) => (
                                                            <SelectItem key={c.id} value={String(c.id)}>
                                                                {c.kode} - {c.nama}
                                                            </SelectItem>
                                                        ))}
                                                    </SelectContent>
                                                </Select>
                                            </div>
                                        </div>
                                    ))}
                                </div>
                            </section>

                            {/* Pemetaan Kategori Aset */}
                            <section className="bg-card border-border space-y-3 rounded-2xl border p-4 shadow-xs sm:p-5">
                                <div>
                                    <h3 className="text-foreground text-base font-semibold">Pemetaan COA Kategori Aset dan Penyusutan</h3>
                                    <p className="text-muted-foreground text-xs">
                                        Akun aset tetap, beban penyusutan, dan akumulasi penyusutan (Tanah tidak memiliki akun penyusutan).
                                    </p>
                                </div>

                                <div className="space-y-3">
                                    {kategori_aset_list.map((kat, idx) => (
                                        <div key={kat.id} className="border-border space-y-3 rounded-xl border p-3">
                                            <div className="flex flex-wrap items-center justify-between gap-2">
                                                <p className="text-foreground text-sm font-semibold">
                                                    {kat.kode} - {kat.nama}
                                                </p>
                                                <span className="text-muted-foreground text-xs">
                                                    {kat.umur_ekonomis_bulan > 0
                                                        ? `Umur ekonomis: ${kat.umur_ekonomis_bulan} bulan`
                                                        : 'Tidak disusutkan'}
                                                </span>
                                            </div>

                                            <div className="grid gap-3 md:grid-cols-3">
                                                <div className="space-y-1">
                                                    <Label htmlFor={`aset-coa-${kat.id}`} className="text-xs">
                                                        Akun Aset Tetap
                                                    </Label>
                                                    <Select
                                                        disabled={!akses.boleh_kelola}
                                                        value={pilihNilaiOpsi(formPengaturan.data.pemetaan_kategori_aset[idx]?.coa_id ?? null)}
                                                        onValueChange={(v) => {
                                                            const salinan = [...formPengaturan.data.pemetaan_kategori_aset];
                                                            salinan[idx] = { ...salinan[idx], coa_id: keNullableId(v) };
                                                            formPengaturan.setData('pemetaan_kategori_aset', salinan);
                                                        }}
                                                    >
                                                        <SelectTrigger id={`aset-coa-${kat.id}`} className="h-9">
                                                            <SelectValue placeholder="Pilih akun aset" />
                                                        </SelectTrigger>
                                                        <SelectContent>
                                                            <SelectItem value="kosong">Belum dipetakan</SelectItem>
                                                            {akunDetailAktif.map((c) => (
                                                                <SelectItem key={c.id} value={String(c.id)}>
                                                                    {c.kode} - {c.nama}
                                                                </SelectItem>
                                                            ))}
                                                        </SelectContent>
                                                    </Select>
                                                </div>

                                                <div className="space-y-1">
                                                    <Label htmlFor={`aset-beban-${kat.id}`} className="text-xs">
                                                        Akun Beban Penyusutan
                                                    </Label>
                                                    <Select
                                                        disabled={!akses.boleh_kelola}
                                                        value={pilihNilaiOpsi(
                                                            formPengaturan.data.pemetaan_kategori_aset[idx]?.coa_beban_penyusutan_id ?? null,
                                                        )}
                                                        onValueChange={(v) => {
                                                            const salinan = [...formPengaturan.data.pemetaan_kategori_aset];
                                                            salinan[idx] = { ...salinan[idx], coa_beban_penyusutan_id: keNullableId(v) };
                                                            formPengaturan.setData('pemetaan_kategori_aset', salinan);
                                                        }}
                                                    >
                                                        <SelectTrigger id={`aset-beban-${kat.id}`} className="h-9">
                                                            <SelectValue placeholder="Pilih akun beban" />
                                                        </SelectTrigger>
                                                        <SelectContent>
                                                            <SelectItem value="kosong">Tidak ada</SelectItem>
                                                            {akunDetailAktif.map((c) => (
                                                                <SelectItem key={c.id} value={String(c.id)}>
                                                                    {c.kode} - {c.nama}
                                                                </SelectItem>
                                                            ))}
                                                        </SelectContent>
                                                    </Select>
                                                </div>

                                                <div className="space-y-1">
                                                    <Label htmlFor={`aset-akum-${kat.id}`} className="text-xs">
                                                        Akun Akumulasi Penyusutan
                                                    </Label>
                                                    <Select
                                                        disabled={!akses.boleh_kelola}
                                                        value={pilihNilaiOpsi(
                                                            formPengaturan.data.pemetaan_kategori_aset[idx]?.coa_akumulasi_penyusutan_id ?? null,
                                                        )}
                                                        onValueChange={(v) => {
                                                            const salinan = [...formPengaturan.data.pemetaan_kategori_aset];
                                                            salinan[idx] = { ...salinan[idx], coa_akumulasi_penyusutan_id: keNullableId(v) };
                                                            formPengaturan.setData('pemetaan_kategori_aset', salinan);
                                                        }}
                                                    >
                                                        <SelectTrigger id={`aset-akum-${kat.id}`} className="h-9">
                                                            <SelectValue placeholder="Pilih akun akumulasi" />
                                                        </SelectTrigger>
                                                        <SelectContent>
                                                            <SelectItem value="kosong">Tidak ada</SelectItem>
                                                            {akunDetailAktif.map((c) => (
                                                                <SelectItem key={c.id} value={String(c.id)}>
                                                                    {c.kode} - {c.nama}
                                                                </SelectItem>
                                                            ))}
                                                        </SelectContent>
                                                    </Select>
                                                </div>
                                            </div>
                                        </div>
                                    ))}
                                </div>
                            </section>

                            {/* Pemetaan Sumber Dana */}
                            <section className="bg-card border-border space-y-3 rounded-2xl border p-4 shadow-xs sm:p-5">
                                <div>
                                    <h3 className="text-foreground text-base font-semibold">Pemetaan COA Sumber Dana</h3>
                                    <p className="text-muted-foreground text-xs">
                                        Akun penerimaan, penyaluran utama, dan bagian amil per sumber dana.
                                    </p>
                                </div>

                                <div className="space-y-3">
                                    {sumber_dana_list.map((sd, idx) => (
                                        <div key={sd.id} className="border-border space-y-3 rounded-xl border p-3">
                                            <div className="flex flex-wrap items-center justify-between gap-2">
                                                <p className="text-foreground text-sm font-semibold">
                                                    {sd.kode} - {sd.nama}
                                                </p>
                                                <span className="text-muted-foreground text-xs">{sd.kelompok ?? '-'}</span>
                                            </div>

                                            <div className="grid gap-3 md:grid-cols-3">
                                                <div className="space-y-1">
                                                    <Label htmlFor={`sd-terima-${sd.id}`} className="text-xs">
                                                        Akun Penerimaan
                                                    </Label>
                                                    <Select
                                                        disabled={!akses.boleh_kelola}
                                                        value={pilihNilaiOpsi(
                                                            formPengaturan.data.pemetaan_sumber_dana[idx]?.coa_penerimaan_id ?? null,
                                                        )}
                                                        onValueChange={(v) => {
                                                            const salinan = [...formPengaturan.data.pemetaan_sumber_dana];
                                                            salinan[idx] = { ...salinan[idx], coa_penerimaan_id: keNullableId(v) };
                                                            formPengaturan.setData('pemetaan_sumber_dana', salinan);
                                                        }}
                                                    >
                                                        <SelectTrigger id={`sd-terima-${sd.id}`} className="h-9">
                                                            <SelectValue placeholder="Pilih akun penerimaan" />
                                                        </SelectTrigger>
                                                        <SelectContent>
                                                            <SelectItem value="kosong">Belum dipetakan</SelectItem>
                                                            {akunDetailAktif.map((c) => (
                                                                <SelectItem key={c.id} value={String(c.id)}>
                                                                    {c.kode} - {c.nama}
                                                                </SelectItem>
                                                            ))}
                                                        </SelectContent>
                                                    </Select>
                                                </div>

                                                <div className="space-y-1">
                                                    <Label htmlFor={`sd-salur-${sd.id}`} className="text-xs">
                                                        Akun Penyaluran
                                                    </Label>
                                                    <Select
                                                        disabled={!akses.boleh_kelola}
                                                        value={pilihNilaiOpsi(
                                                            formPengaturan.data.pemetaan_sumber_dana[idx]?.coa_penyaluran_id ?? null,
                                                        )}
                                                        onValueChange={(v) => {
                                                            const salinan = [...formPengaturan.data.pemetaan_sumber_dana];
                                                            salinan[idx] = { ...salinan[idx], coa_penyaluran_id: keNullableId(v) };
                                                            formPengaturan.setData('pemetaan_sumber_dana', salinan);
                                                        }}
                                                    >
                                                        <SelectTrigger id={`sd-salur-${sd.id}`} className="h-9">
                                                            <SelectValue placeholder="Pilih akun penyaluran" />
                                                        </SelectTrigger>
                                                        <SelectContent>
                                                            <SelectItem value="kosong">Belum dipetakan</SelectItem>
                                                            {akunDetailAktif.map((c) => (
                                                                <SelectItem key={c.id} value={String(c.id)}>
                                                                    {c.kode} - {c.nama}
                                                                </SelectItem>
                                                            ))}
                                                        </SelectContent>
                                                    </Select>
                                                </div>

                                                <div className="space-y-1">
                                                    <Label htmlFor={`sd-amil-${sd.id}`} className="text-xs">
                                                        Akun Bagian Amil
                                                    </Label>
                                                    <Select
                                                        disabled={!akses.boleh_kelola}
                                                        value={pilihNilaiOpsi(
                                                            formPengaturan.data.pemetaan_sumber_dana[idx]?.coa_hak_amil_id ?? null,
                                                        )}
                                                        onValueChange={(v) => {
                                                            const salinan = [...formPengaturan.data.pemetaan_sumber_dana];
                                                            salinan[idx] = { ...salinan[idx], coa_hak_amil_id: keNullableId(v) };
                                                            formPengaturan.setData('pemetaan_sumber_dana', salinan);
                                                        }}
                                                    >
                                                        <SelectTrigger id={`sd-amil-${sd.id}`} className="h-9">
                                                            <SelectValue placeholder="Pilih akun bagian amil" />
                                                        </SelectTrigger>
                                                        <SelectContent>
                                                            <SelectItem value="kosong">Tidak ada</SelectItem>
                                                            {akunDetailAktif.map((c) => (
                                                                <SelectItem key={c.id} value={String(c.id)}>
                                                                    {c.kode} - {c.nama}
                                                                </SelectItem>
                                                            ))}
                                                        </SelectContent>
                                                    </Select>
                                                </div>
                                            </div>
                                        </div>
                                    ))}
                                </div>
                            </section>

                            {akses.boleh_kelola && (
                                <div className="flex justify-end">
                                    <Button type="submit" className="h-9 gap-1.5" disabled={formPengaturan.processing}>
                                        <Save className="h-4 w-4" aria-hidden="true" />
                                        <span>{formPengaturan.processing ? 'Menyimpan...' : 'Simpan Pengaturan dan Pemetaan'}</span>
                                    </Button>
                                </div>
                            )}
                        </form>
                    </TabsContent>

                    {akses.boleh_kelola && (
                        <TabsContent value="impor" className="mt-4 space-y-5">
                            <section className="bg-card border-border space-y-4 rounded-2xl border p-5 shadow-xs">
                                <div className="flex flex-wrap items-start justify-between gap-3">
                                    <div className="space-y-1">
                                        <h2 className="text-foreground text-base font-semibold">1. Unduh Templat dan Unggah Berkas COA</h2>
                                        <p className="text-muted-foreground text-sm">
                                            Tambah atau perbarui Bagan Akun secara massal dengan kunci unik kode akun. Impor ulang dengan kode yang sama
                                            memperbarui data tanpa menggandakan akun.
                                        </p>
                                        <p className="text-muted-foreground text-xs">
                                            Kolom wajib: kode, nama, tipe, posisi_normal. Kolom opsional: kode_induk, sub_tipe, kelompok_dana,
                                            kelompok_psak, kategori_arus_kas, bisa_diposting.
                                        </p>
                                    </div>
                                    <Button asChild variant="outline" className="h-9 gap-1.5">
                                        <a href="/pkp/keuangan/coa/template-impor">
                                            <FileDown className="h-4 w-4" aria-hidden="true" />
                                            <span>Unduh Templat Excel (.xlsx)</span>
                                        </a>
                                    </Button>
                                </div>

                                <UnggahBerkas
                                    label="Berkas Excel / CSV (.xlsx, .xls, .csv)"
                                    accept=".xlsx,.xls,.csv"
                                    maxSizeMb={10}
                                    value={berkasImpor}
                                    disabled={sedangPratinjau || sedangTerapkanImpor}
                                    onChange={(f) => void tanganiPilihBerkasImpor(f)}
                                    error={galatImpor ?? undefined}
                                />

                                {sedangPratinjau && (
                                    <div className="border-border bg-surface-subtle text-muted-foreground flex items-center gap-2 rounded-xl border px-3.5 py-2.5 text-xs">
                                        <RefreshCw className="h-3.5 w-3.5 animate-spin" aria-hidden="true" />
                                        <span>Membaca berkas COA dan memeriksa hierarki akun...</span>
                                    </div>
                                )}
                            </section>

                            {pratinjauImpor && (
                                <section className="bg-card border-border space-y-4 rounded-2xl border p-5 shadow-xs">
                                    <div className="flex flex-wrap items-center justify-between gap-3">
                                        <div>
                                            <h2 className="text-foreground text-base font-semibold">2. Pratinjau dan Konfirmasi Impor COA</h2>
                                            <p className="text-muted-foreground text-xs">
                                                Berkas: <span className="text-foreground font-medium">{pratinjauImpor.nama_berkas}</span>. Hanya
                                                baris valid yang akan diterapkan.
                                            </p>
                                        </div>
                                        <div className="flex flex-wrap gap-2">
                                            <Button
                                                type="button"
                                                variant="outline"
                                                className="h-9 gap-1.5"
                                                disabled={sedangTerapkanImpor}
                                                onClick={() => {
                                                    setBerkasImpor(null);
                                                    setPratinjauImpor(null);
                                                    setGalatImpor(null);
                                                }}
                                            >
                                                <RefreshCw className="h-3.5 w-3.5" aria-hidden="true" />
                                                <span>Unggah Ulang</span>
                                            </Button>
                                            <Button
                                                type="button"
                                                className="h-9 gap-1.5"
                                                disabled={sedangTerapkanImpor || pratinjauImpor.ringkasan.valid === 0}
                                                onClick={konfirmasiTerapkanImpor}
                                            >
                                                <Upload className="h-4 w-4" aria-hidden="true" />
                                                <span>
                                                    {sedangTerapkanImpor
                                                        ? 'Menyimpan COA...'
                                                        : `Terapkan ${pratinjauImpor.ringkasan.valid} Baris Valid`}
                                                </span>
                                            </Button>
                                        </div>
                                    </div>

                                    <div className="grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
                                        <div className="border-border bg-surface-subtle rounded-xl border p-3.5">
                                            <p className="text-muted-foreground text-xs font-medium">Total Baris</p>
                                            <p className="text-foreground mt-1 text-2xl font-semibold tabular-nums">
                                                {pratinjauImpor.ringkasan.total_baris}
                                            </p>
                                        </div>
                                        <div className="border-border bg-surface-subtle rounded-xl border p-3.5">
                                            <p className="text-muted-foreground text-xs font-medium">Akun Baru</p>
                                            <p className="text-primary mt-1 text-2xl font-semibold tabular-nums">
                                                {pratinjauImpor.ringkasan.baru}
                                            </p>
                                        </div>
                                        <div className="border-border bg-surface-subtle rounded-xl border p-3.5">
                                            <p className="text-muted-foreground text-xs font-medium">Perbarui Akun</p>
                                            <p className="text-warning mt-1 text-2xl font-semibold tabular-nums">
                                                {pratinjauImpor.ringkasan.perbarui}
                                            </p>
                                        </div>
                                        <div className="border-border bg-surface-subtle rounded-xl border p-3.5">
                                            <p className="text-muted-foreground text-xs font-medium">Baris Galat</p>
                                            <p
                                                className={`mt-1 text-2xl font-semibold tabular-nums ${
                                                    pratinjauImpor.ringkasan.galat > 0 ? 'text-destructive' : 'text-success'
                                                }`}
                                            >
                                                {pratinjauImpor.ringkasan.galat}
                                            </p>
                                        </div>
                                    </div>

                                    {pratinjauImpor.ringkasan.galat > 0 ? (
                                        <div className="border-warning/30 bg-warning-soft text-warning flex items-start gap-2 rounded-xl border p-3 text-xs">
                                            <AlertTriangle className="mt-0.5 h-4 w-4 shrink-0" aria-hidden="true" />
                                            <span>
                                                Ditemukan {pratinjauImpor.ringkasan.galat} baris bermasalah. Baris bermasalah akan dilewati saat
                                                diterapkan.
                                            </span>
                                        </div>
                                    ) : (
                                        <div className="border-success/25 bg-success-soft text-success flex items-center gap-2 rounded-xl border p-3 text-xs">
                                            <CheckCircle2 className="h-4 w-4 shrink-0" aria-hidden="true" />
                                            <span>Seluruh {pratinjauImpor.ringkasan.valid} baris valid dan siap disimpan.</span>
                                        </div>
                                    )}

                                    <div className="flex flex-wrap gap-2">
                                        {[
                                            { id: 'semua' as const, label: `Semua (${pratinjauImpor.ringkasan.total_baris})` },
                                            { id: 'valid' as const, label: `Valid (${pratinjauImpor.ringkasan.valid})` },
                                            { id: 'galat' as const, label: `Galat (${pratinjauImpor.ringkasan.galat})` },
                                        ].map((t) => (
                                            <Button
                                                key={t.id}
                                                type="button"
                                                size="sm"
                                                variant={filterImporTab === t.id ? 'default' : 'outline'}
                                                className="h-8 text-xs"
                                                onClick={() => setFilterImporTab(t.id)}
                                            >
                                                {t.label}
                                            </Button>
                                        ))}
                                    </div>

                                    <div className="border-border overflow-x-auto rounded-xl border">
                                        <table className="w-full border-collapse text-sm">
                                            <thead>
                                                <tr className="border-border bg-surface-subtle text-muted-foreground border-b text-left text-[11px] font-semibold tracking-[0.04em] uppercase">
                                                    <th className="px-3 py-2.5">Baris</th>
                                                    <th className="px-3 py-2.5">Kode</th>
                                                    <th className="px-3 py-2.5">Nama Akun</th>
                                                    <th className="px-3 py-2.5">Induk</th>
                                                    <th className="px-3 py-2.5">Tipe</th>
                                                    <th className="px-3 py-2.5">Status Validasi</th>
                                                </tr>
                                            </thead>
                                            <tbody className="divide-border divide-y">
                                                {barisPratinjauTersaring.map((b) => (
                                                    <tr key={b.baris_ke} className="hover:bg-surface-subtle">
                                                        <td className="text-muted-foreground px-3 py-2 text-xs tabular-nums">#{b.baris_ke}</td>
                                                        <td className="px-3 py-2 font-mono text-xs">{b.kode}</td>
                                                        <td className="px-3 py-2 text-xs font-medium">{b.nama}</td>
                                                        <td className="text-muted-foreground px-3 py-2 font-mono text-xs">{b.kode_induk ?? '-'}</td>
                                                        <td className="px-3 py-2 text-xs">{LABEL_TIPE[b.tipe] ?? b.tipe}</td>
                                                        <td className="px-3 py-2">
                                                            <div className="space-y-1">
                                                                {b.aksi === 'baru' && <StatusBadge status="info" variant="info" label="Akun Baru" />}
                                                                {b.aksi === 'perbarui' && (
                                                                    <StatusBadge status="warning" variant="warning" label="Perbarui" />
                                                                )}
                                                                {b.aksi === 'galat' && (
                                                                    <StatusBadge status="danger" variant="danger" label="Galat" />
                                                                )}
                                                                {b.galat.length > 0 && (
                                                                    <ul className="text-destructive list-disc space-y-0.5 pl-4 text-xs">
                                                                        {b.galat.map((g, i) => (
                                                                            <li key={i}>{g}</li>
                                                                        ))}
                                                                    </ul>
                                                                )}
                                                            </div>
                                                        </td>
                                                    </tr>
                                                ))}
                                            </tbody>
                                        </table>
                                    </div>
                                </section>
                            )}

                            <section className="bg-card border-border space-y-3 rounded-2xl border p-5 shadow-xs">
                                <div>
                                    <h2 className="text-foreground text-base font-semibold">Riwayat Impor Bagan Akun</h2>
                                    <p className="text-muted-foreground text-xs">Daftar impor terakhir beserta ringkasan baris berhasil dan gagal.</p>
                                </div>

                                {riwayat_impor.length === 0 ? (
                                    <EmptyState
                                        title="Belum ada riwayat impor COA"
                                        description="Unduh templat Excel, lengkapi akun yang dibutuhkan, lalu unggah untuk mempratinjau."
                                    />
                                ) : (
                                    <div className="border-border overflow-x-auto rounded-xl border">
                                        <table className="w-full border-collapse text-sm">
                                            <thead>
                                                <tr className="border-border bg-surface-subtle text-muted-foreground border-b text-left text-[11px] font-semibold tracking-[0.04em] uppercase">
                                                    <th className="px-3 py-2.5">Berkas</th>
                                                    <th className="px-3 py-2.5 text-right">Total</th>
                                                    <th className="px-3 py-2.5 text-right">Berhasil</th>
                                                    <th className="px-3 py-2.5 text-right">Gagal</th>
                                                    <th className="px-3 py-2.5">Waktu</th>
                                                    <th className="px-3 py-2.5 text-right">Rincian</th>
                                                </tr>
                                            </thead>
                                            <tbody className="divide-border divide-y">
                                                {riwayat_impor.map((j) => (
                                                    <tr key={j.id} className="hover:bg-surface-subtle">
                                                        <td className="px-3 py-2.5">
                                                            <p className="text-foreground font-medium">{j.nama_berkas}</p>
                                                            <p className="text-muted-foreground text-xs">Oleh {j.pengguna}</p>
                                                        </td>
                                                        <td className="px-3 py-2.5 text-right tabular-nums">{j.total_baris}</td>
                                                        <td className="text-success px-3 py-2.5 text-right font-medium tabular-nums">
                                                            {j.baris_sukses}
                                                        </td>
                                                        <td
                                                            className={`px-3 py-2.5 text-right tabular-nums ${
                                                                j.baris_gagal > 0 ? 'text-destructive font-medium' : 'text-muted-foreground'
                                                            }`}
                                                        >
                                                            {j.baris_gagal}
                                                        </td>
                                                        <td className="text-muted-foreground px-3 py-2.5 text-xs tabular-nums">
                                                            {j.created_at ?? '-'}
                                                        </td>
                                                        <td className="px-3 py-2.5 text-right">
                                                            {j.baris_galat.length > 0 ? (
                                                                <Button
                                                                    type="button"
                                                                    variant="outline"
                                                                    size="sm"
                                                                    className="h-8 gap-1 px-2.5 text-xs"
                                                                    onClick={() => setRiwayatGalatTerpilih(j)}
                                                                >
                                                                    <Eye className="h-3.5 w-3.5" aria-hidden="true" />
                                                                    <span>Lihat Galat</span>
                                                                </Button>
                                                            ) : (
                                                                <span className="text-muted-foreground text-xs">Semua valid</span>
                                                            )}
                                                        </td>
                                                    </tr>
                                                ))}
                                            </tbody>
                                        </table>
                                    </div>
                                )}
                            </section>
                        </TabsContent>
                    )}
                </Tabs>
            </div>

            {/* Dialog Tambah / Ubah Akun COA */}
            <Dialog open={dialogCoaTerbuka} onOpenChange={setDialogCoaTerbuka}>
                <DialogContent className="max-h-[90vh] overflow-y-auto sm:max-w-xl">
                    <form onSubmit={kirimFormCoa} className="space-y-4">
                        <DialogHeader>
                            <DialogTitle>{coaDiedit ? `Ubah Akun COA ${coaDiedit.kode}` : 'Tambah Akun COA Baru'}</DialogTitle>
                            <DialogDescription>
                                Akun detail (bisa diposting) dapat dipilih pada transaksi dan jurnal. Akun induk berfungsi sebagai pengelompokan.
                            </DialogDescription>
                        </DialogHeader>

                        <div className="grid gap-3 sm:grid-cols-2">
                            <div className="space-y-1.5">
                                <Label htmlFor="form-coa-kode">Kode Akun</Label>
                                <Input
                                    id="form-coa-kode"
                                    required
                                    maxLength={32}
                                    disabled={Boolean(coaDiedit?.is_sistem)}
                                    value={formCoa.data.kode}
                                    onChange={(e) => formCoa.setData('kode', e.target.value)}
                                    placeholder="Misal 1101.10"
                                />
                                {formCoa.errors.kode && <p className="text-destructive text-xs">{formCoa.errors.kode}</p>}
                            </div>

                            <div className="space-y-1.5">
                                <Label htmlFor="form-coa-parent">Akun Induk</Label>
                                <Select
                                    value={formCoa.data.parent_id}
                                    onValueChange={(v) => formCoa.setData('parent_id', v)}
                                >
                                    <SelectTrigger id="form-coa-parent" className="h-9">
                                        <SelectValue placeholder="Pilih akun induk" />
                                    </SelectTrigger>
                                    <SelectContent>
                                        <SelectItem value="kosong">Tanpa Induk (Level 1)</SelectItem>
                                        {akunIndukKandidat
                                            .filter((c) => c.id !== coaDiedit?.id)
                                            .map((c) => (
                                                <SelectItem key={c.id} value={String(c.id)}>
                                                    {c.kode} - {c.nama}
                                                </SelectItem>
                                            ))}
                                    </SelectContent>
                                </Select>
                                {formCoa.errors.parent_id && <p className="text-destructive text-xs">{formCoa.errors.parent_id}</p>}
                            </div>
                        </div>

                        <div className="space-y-1.5">
                            <Label htmlFor="form-coa-nama">Nama Akun</Label>
                            <Input
                                id="form-coa-nama"
                                required
                                maxLength={160}
                                value={formCoa.data.nama}
                                onChange={(e) => formCoa.setData('nama', e.target.value)}
                                placeholder="Nama lengkap akun sesuai PSAK 109"
                            />
                            {formCoa.errors.nama && <p className="text-destructive text-xs">{formCoa.errors.nama}</p>}
                        </div>

                        <div className="grid gap-3 sm:grid-cols-2">
                            <div className="space-y-1.5">
                                <Label htmlFor="form-coa-tipe">Tipe Akun</Label>
                                <Select
                                    disabled={Boolean(coaDiedit?.is_sistem)}
                                    value={formCoa.data.tipe}
                                    onValueChange={(v) => formCoa.setData('tipe', v)}
                                >
                                    <SelectTrigger id="form-coa-tipe" className="h-9">
                                        <SelectValue />
                                    </SelectTrigger>
                                    <SelectContent>
                                        {opsi.tipe.map((t) => (
                                            <SelectItem key={t} value={t}>
                                                {LABEL_TIPE[t] ?? t}
                                            </SelectItem>
                                        ))}
                                    </SelectContent>
                                </Select>
                                {formCoa.errors.tipe && <p className="text-destructive text-xs">{formCoa.errors.tipe}</p>}
                            </div>

                            <div className="space-y-1.5">
                                <Label htmlFor="form-coa-posisi">Posisi Normal</Label>
                                <Select
                                    value={formCoa.data.posisi_normal}
                                    onValueChange={(v) => formCoa.setData('posisi_normal', v)}
                                >
                                    <SelectTrigger id="form-coa-posisi" className="h-9">
                                        <SelectValue />
                                    </SelectTrigger>
                                    <SelectContent>
                                        <SelectItem value="debit">Debit</SelectItem>
                                        <SelectItem value="kredit">Kredit</SelectItem>
                                    </SelectContent>
                                </Select>
                                {formCoa.errors.posisi_normal && <p className="text-destructive text-xs">{formCoa.errors.posisi_normal}</p>}
                            </div>

                            <div className="space-y-1.5">
                                <Label htmlFor="form-coa-kelompok">Kelompok Dana</Label>
                                <Select
                                    value={formCoa.data.dana_kelompok_id}
                                    onValueChange={(v) => formCoa.setData('dana_kelompok_id', v)}
                                >
                                    <SelectTrigger id="form-coa-kelompok" className="h-9">
                                        <SelectValue />
                                    </SelectTrigger>
                                    <SelectContent>
                                        <SelectItem value="kosong">Umum (Lintas Dana)</SelectItem>
                                        {dana_kelompok_list.map((dk) => (
                                            <SelectItem key={dk.id} value={String(dk.id)}>
                                                {dk.nama} ({dk.kode})
                                            </SelectItem>
                                        ))}
                                    </SelectContent>
                                </Select>
                                {formCoa.errors.dana_kelompok_id && (
                                    <p className="text-destructive text-xs">{formCoa.errors.dana_kelompok_id}</p>
                                )}
                            </div>

                            <div className="space-y-1.5">
                                <Label htmlFor="form-coa-psak">Kelompok Ringkas PSAK 109</Label>
                                <Select
                                    value={formCoa.data.kelompok_psak}
                                    onValueChange={(v) => formCoa.setData('kelompok_psak', v)}
                                >
                                    <SelectTrigger id="form-coa-psak" className="h-9">
                                        <SelectValue />
                                    </SelectTrigger>
                                    <SelectContent>
                                        {opsi.kelompok_psak.map((kp) => (
                                            <SelectItem key={kp} value={kp}>
                                                {LABEL_KELOMPOK_PSAK[kp] ?? kp}
                                            </SelectItem>
                                        ))}
                                    </SelectContent>
                                </Select>
                            </div>

                            <div className="space-y-1.5">
                                <Label htmlFor="form-coa-arus-kas">Kategori Arus Kas</Label>
                                <Select
                                    value={formCoa.data.kategori_arus_kas}
                                    onValueChange={(v) => formCoa.setData('kategori_arus_kas', v)}
                                >
                                    <SelectTrigger id="form-coa-arus-kas" className="h-9">
                                        <SelectValue />
                                    </SelectTrigger>
                                    <SelectContent>
                                        <SelectItem value="kosong">Tidak diklasifikasikan</SelectItem>
                                        {opsi.kategori_arus_kas.map((ak) => (
                                            <SelectItem key={ak} value={ak}>
                                                {LABEL_ARUS_KAS[ak] ?? ak}
                                            </SelectItem>
                                        ))}
                                    </SelectContent>
                                </Select>
                            </div>

                            <div className="space-y-1.5">
                                <Label htmlFor="form-coa-urutan">Urutan Tampil</Label>
                                <Input
                                    id="form-coa-urutan"
                                    type="number"
                                    min={0}
                                    value={formCoa.data.urutan}
                                    onChange={(e) => formCoa.setData('urutan', e.target.value)}
                                />
                            </div>
                        </div>

                        <div className="flex items-center gap-2.5 pt-1">
                            <Checkbox
                                id="form-coa-posting"
                                checked={formCoa.data.bisa_diposting}
                                onCheckedChange={(checked) => formCoa.setData('bisa_diposting', checked === true)}
                            />
                            <Label htmlFor="form-coa-posting" className="cursor-pointer text-sm font-normal">
                                Akun detail (dapat dipilih dan diposting pada transaksi atau jurnal)
                            </Label>
                        </div>
                        {formCoa.errors.bisa_diposting && <p className="text-destructive text-xs">{formCoa.errors.bisa_diposting}</p>}

                        <div className="space-y-1.5">
                            <Label htmlFor="form-coa-keterangan">Keterangan Tambahan</Label>
                            <textarea
                                id="form-coa-keterangan"
                                rows={2}
                                value={formCoa.data.keterangan}
                                onChange={(e) => formCoa.setData('keterangan', e.target.value)}
                                placeholder="Opsional: catatan penggunaan akun"
                                className="border-input bg-card text-foreground placeholder:text-muted-foreground focus-visible:ring-ring flex w-full rounded-md border px-3 py-2 text-sm focus-visible:ring-2 focus-visible:outline-hidden"
                            />
                        </div>

                        <DialogFooter>
                            <Button type="button" variant="outline" onClick={() => setDialogCoaTerbuka(false)}>
                                Batal
                            </Button>
                            <Button type="submit" disabled={formCoa.processing}>
                                {formCoa.processing ? 'Menyimpan...' : 'Simpan Akun COA'}
                            </Button>
                        </DialogFooter>
                    </form>
                </DialogContent>
            </Dialog>

            {/* Konfirmasi Nonaktifkan / Aktifkan Akun COA */}
            <AlertDialog open={Boolean(targetToggle)} onOpenChange={(open) => !open && setTargetToggle(null)}>
                <AlertDialogContent>
                    <AlertDialogHeader>
                        <AlertDialogTitle>
                            {targetToggle?.aktif ? `Nonaktifkan Akun ${targetToggle.kode}?` : `Aktifkan Kembali Akun ${targetToggle?.kode}?`}
                        </AlertDialogTitle>
                        <AlertDialogDescription>
                            {targetToggle?.aktif
                                ? 'Akun yang dinonaktifkan tetap tersimpan untuk jejak historis, tetapi tidak dapat dipilih pada transaksi baru.'
                                : 'Akun akan kembali tersedia untuk dipilih pada transaksi dan jurnal.'}
                        </AlertDialogDescription>
                    </AlertDialogHeader>

                    <div className="space-y-1.5">
                        <Label htmlFor="alasan-toggle-coa">Alasan (opsional)</Label>
                        <Input
                            id="alasan-toggle-coa"
                            value={alasanToggle}
                            onChange={(e) => setAlasanToggle(e.target.value)}
                            placeholder="Catat alasan perubahan status akun"
                        />
                        {galatToggle && <p className="text-destructive text-xs">{galatToggle}</p>}
                    </div>

                    <AlertDialogFooter>
                        <AlertDialogCancel disabled={sedangToggle}>Batal</AlertDialogCancel>
                        <AlertDialogAction disabled={sedangToggle} onClick={(e) => { e.preventDefault(); kirimToggleAktif(); }}>
                            {sedangToggle ? 'Memproses...' : targetToggle?.aktif ? 'Ya, Nonaktifkan' : 'Ya, Aktifkan'}
                        </AlertDialogAction>
                    </AlertDialogFooter>
                </AlertDialogContent>
            </AlertDialog>

            {/* Dialog Rincian Baris Galat Impor */}
            <Dialog open={Boolean(riwayatGalatTerpilih)} onOpenChange={(open) => !open && setRiwayatGalatTerpilih(null)}>
                <DialogContent className="max-h-[85vh] overflow-y-auto sm:max-w-xl">
                    <DialogHeader>
                        <DialogTitle>Rincian Baris Galat Impor COA</DialogTitle>
                        <DialogDescription>
                            Berkas: {riwayatGalatTerpilih?.nama_berkas} ({riwayatGalatTerpilih?.baris_gagal ?? 0} baris gagal)
                        </DialogDescription>
                    </DialogHeader>
                    <div className="divide-border divide-y text-xs">
                        {riwayatGalatTerpilih?.baris_galat.map((bg) => (
                            <div key={`${bg.nomor_baris}-${bg.kunci}`} className="py-2.5">
                                <p className="text-foreground font-semibold">
                                    Baris #{bg.nomor_baris} <span className="text-muted-foreground font-normal">({bg.kunci})</span>
                                </p>
                                <ul className="text-destructive mt-1 list-disc space-y-0.5 pl-4">
                                    {bg.galat.map((pesan, i) => (
                                        <li key={i}>{pesan}</li>
                                    ))}
                                </ul>
                            </div>
                        ))}
                    </div>
                </DialogContent>
            </Dialog>
        </AppLayout>
    );
}
