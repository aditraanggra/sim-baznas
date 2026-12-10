import {
    BagianKetuaLembaga,
    EmptyState,
    InputCari,
    InputNIK,
    InputTelepon,
    PageHeader,
    StatusBadge,
    type WilayahDesaOpsi,
    type WilayahKecamatanOpsi,
} from '@/components/app';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { Combobox } from '@/components/ui/combobox';
import { Dialog, DialogContent, DialogDescription, DialogFooter, DialogHeader, DialogTitle } from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';
import { DataTable, type DataTableColumn } from '@/components/ui/table';
import { useDebouncedSearch } from '@/hooks/use-debounce';
import AppLayout from '@/layouts/app-layout';
import { type BreadcrumbItem } from '@/types';
import { Head, Link, router, useForm } from '@inertiajs/react';
import { Plus, Upload } from 'lucide-react';
import * as React from 'react';

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Pendistribusian', href: '/distribusi' },
    { title: 'Data Penerima Manfaat', href: '/distribusi/mustahik' },
];

interface MustahikRow {
    id: number;
    kode: string;
    jenis: string;
    nama: string;
    nik_masked: string | null;
    telepon: string | null;
    wilayah: string;
    asnaf: string[];
    status_verifikasi: string;
    aktif: boolean;
}

type MustahikFormData = {
    jenis: string;
    nama: string;
    nik: string;
    telepon: string;
    kecamatan_id: string;
    desa_id: string;
    alamat: string;
    alamat_domisili: string;
    alamat_usaha: string;
    penanggung_jawab: string;
    nik_pj: string;
    jenis_kelamin_pj: string;
    alamat_pj: string;
    kecamatan_pj_id: string;
    desa_pj_id: string;
    mata_pencaharian: string;
    mata_pencaharian_lainnya: string;
    asnaf_ids: number[];
};

const DEFAULT_MATA_PENCAHARIAN = [
    'Karyawan',
    'Petani',
    'Nelayan',
    'Penyedia Jasa',
    'Pedagang',
    'Peternak',
    'Buruh Harian Lepas',
    'Lainnya',
];

interface Props {
    mustahik: { data: MustahikRow[]; current_page: number; last_page: number; total: number };
    filter: { cari: string; verifikasi: string };
    asnaf_list: { id: number; kode: string; nama: string }[];
    kecamatan_list: WilayahKecamatanOpsi[];
    desa_list: WilayahDesaOpsi[];
    opsi_mata_pencaharian?: string[];
    bisa_kelola: boolean;
}

export default function MustahikIndex({
    mustahik,
    filter,
    asnaf_list,
    kecamatan_list,
    desa_list,
    opsi_mata_pencaharian = DEFAULT_MATA_PENCAHARIAN,
    bisa_kelola,
}: Props) {
    const [cari, setCari] = React.useState(filter.cari);
    const [verifikasi, setVerifikasi] = React.useState(filter.verifikasi || 'semua');
    const [dialogBuka, setDialogBuka] = React.useState(false);
    const [peringatanDuplikat, setPeringatanDuplikat] = React.useState<{ id: number; kode: string; nama: string; alasan: string }[]>([]);

    const form = useForm<MustahikFormData>({
        jenis: 'perorangan',
        nama: '',
        nik: '',
        telepon: '',
        kecamatan_id: '',
        desa_id: '',
        alamat: '',
        alamat_domisili: '',
        alamat_usaha: '',
        penanggung_jawab: '',
        nik_pj: '',
        jenis_kelamin_pj: '',
        alamat_pj: '',
        kecamatan_pj_id: '',
        desa_pj_id: '',
        mata_pencaharian: '',
        mata_pencaharian_lainnya: '',
        asnaf_ids: [],
    });

    const desaTersedia = React.useMemo(() => {
        if (!form.data.kecamatan_id) {
            return desa_list;
        }
        return desa_list.filter((d) => String(d.kecamatan_id) === form.data.kecamatan_id);
    }, [desa_list, form.data.kecamatan_id]);

    const jalankanFilter = (tambahan: { cari?: string; verifikasi?: string } = {}) => {
        const nilaiCari = tambahan.cari ?? cari;
        const nilaiVerifikasi = tambahan.verifikasi ?? verifikasi;
        router.get(
            route('distribusi.mustahik.index'),
            {
                cari: nilaiCari || undefined,
                verifikasi: nilaiVerifikasi === 'semua' ? undefined : nilaiVerifikasi,
            },
            { preserveState: true, preserveScroll: true, replace: true },
        );
    };

    const { triggerImmediate, markSynced } = useDebouncedSearch({
        value: cari,
        serverValue: filter.cari,
        onSearch: (nilai) => jalankanFilter({ cari: nilai }),
    });

    const terapkanFilter = (e: React.FormEvent) => {
        e.preventDefault();
        triggerImmediate(cari);
    };

    const cekDuplikat = async (nikOverride?: string) => {
        const nikCek = nikOverride ?? form.data.nik;
        if (!nikCek && !form.data.telepon) {
            setPeringatanDuplikat([]);
            return;
        }
        try {
            const url = route('distribusi.mustahik.cek-duplikat', { nik: nikCek, telepon: form.data.telepon });
            const res = await fetch(url);
            if (res.ok) {
                const json = await res.json();
                setPeringatanDuplikat(json.duplikat ?? []);
            }
        } catch {
            // Abaikan kegagalan pratinjau duplikat
        }
    };

    const toggleAsnaf = (id: number) => {
        const saatIni = form.data.asnaf_ids;
        const baru = saatIni.includes(id) ? saatIni.filter((x) => x !== id) : [...saatIni, id];
        form.setData('asnaf_ids', baru);
    };

    const simpan = (e: React.FormEvent) => {
        e.preventDefault();
        form.post(route('distribusi.mustahik.store'), {
            preserveScroll: true,
            onSuccess: () => {
                setDialogBuka(false);
                form.reset();
                setPeringatanDuplikat([]);
            },
        });
    };

    const kolom: DataTableColumn<MustahikRow>[] = [
        {
            id: 'nama',
            header: 'Penerima Manfaat',
            cell: (r) => (
                <div>
                    <Link href={route('distribusi.mustahik.show', r.id)} className="text-primary font-medium hover:underline">
                        {r.nama}
                    </Link>
                    <p className="text-muted-foreground text-xs">
                        {r.kode} · {r.jenis === 'lembaga' ? 'Lembaga' : 'Perorangan'}
                    </p>
                </div>
            ),
        },
        { id: 'nik', header: 'NIK', cell: (r) => r.nik_masked ?? '-' },
        { id: 'telepon', header: 'Telepon', cell: (r) => r.telepon ?? '-' },
        { id: 'wilayah', header: 'Wilayah', cell: (r) => r.wilayah || '-' },
        { id: 'asnaf', header: 'Asnaf', cell: (r) => (r.asnaf.length ? r.asnaf.join(', ') : '-') },
        {
            id: 'status',
            header: 'Verifikasi',
            cell: (r) => (
                <StatusBadge
                    status={r.status_verifikasi}
                    variant={r.status_verifikasi === 'terverifikasi' ? 'success' : r.status_verifikasi === 'ditolak' ? 'ditolak' : 'warning'}
                    label={r.status_verifikasi}
                />
            ),
        },
    ];

    return (
        <AppLayout breadcrumbs={breadcrumbs}>
            <Head title="Data Penerima Manfaat" />

            <div className="mx-auto flex w-full max-w-[1440px] flex-1 flex-col gap-5 p-4 sm:p-6">
                <PageHeader
                    title="Data Penerima Manfaat"
                    description="Daftar penerima manfaat perorangan maupun lembaga, lengkap dengan NIK terenkripsi dan kategori asnaf."
                    breadcrumbs={breadcrumbs}
                    actions={
                        bisa_kelola && (
                            <div className="flex flex-wrap gap-2">
                                <Button asChild variant="outline" className="h-9 gap-1.5">
                                    <Link href={route('distribusi.mustahik.impor.index')}>
                                        <Upload className="h-4 w-4" aria-hidden="true" />
                                        <span>Impor Excel</span>
                                    </Link>
                                </Button>
                                <Button type="button" className="h-9 gap-1.5" onClick={() => setDialogBuka(true)}>
                                    <Plus className="h-4 w-4" aria-hidden="true" />
                                    <span>Tambah Penerima Manfaat</span>
                                </Button>
                            </div>
                        )
                    }
                />

                <form onSubmit={terapkanFilter} className="bg-card border-border grid gap-3 rounded-2xl border p-4 sm:grid-cols-4 sm:items-end">
                    <div className="flex flex-col gap-1.5 sm:col-span-2">
                        <Label htmlFor="cari-mustahik">Cari Nama, Kode, atau Telepon</Label>
                        <InputCari
                            id="cari-mustahik"
                            value={cari}
                            onChange={setCari}
                            onClear={() => triggerImmediate('')}
                            placeholder="Nama penerima manfaat atau kode..."
                        />
                    </div>
                    <div className="flex flex-col gap-1.5">
                        <Label htmlFor="filter-verifikasi">Status Verifikasi</Label>
                        <div>
                            <Select
                                value={verifikasi}
                                onValueChange={(v) => {
                                    setVerifikasi(v);
                                    markSynced(cari);
                                    jalankanFilter({ verifikasi: v });
                                }}
                            >
                                <SelectTrigger id="filter-verifikasi" className="h-9">
                                    <SelectValue />
                                </SelectTrigger>
                                <SelectContent>
                                    <SelectItem value="semua">Semua Status</SelectItem>
                                    <SelectItem value="menunggu">Menunggu</SelectItem>
                                    <SelectItem value="terverifikasi">Terverifikasi</SelectItem>
                                    <SelectItem value="ditolak">Ditolak</SelectItem>
                                </SelectContent>
                            </Select>
                        </div>
                    </div>
                    <Button type="submit" variant="outline" className="h-9">
                        Terapkan
                    </Button>
                </form>

                {mustahik.data.length === 0 ? (
                    <EmptyState title="Belum Ada Data Penerima Manfaat" description="Tambahkan penerima manfaat baru untuk mencatat permohonan bantuan." />
                ) : (
                    <DataTable data={mustahik.data} columns={kolom} keyExtractor={(r) => r.id} />
                )}

                <Dialog open={dialogBuka} onOpenChange={setDialogBuka}>
                    <DialogContent className="max-h-[90vh] overflow-y-auto sm:max-w-2xl">
                        <DialogHeader>
                            <DialogTitle>Tambah Penerima Manfaat</DialogTitle>
                            <DialogDescription>NIK disimpan terenkripsi dan otomatis dicek agar tidak ganda.</DialogDescription>
                        </DialogHeader>

                        <form onSubmit={simpan} className="space-y-4">
                            <div className="grid gap-3 sm:grid-cols-2">
                                <div className="space-y-1.5">
                                    <Label htmlFor="m-jenis">Jenis Penerima Manfaat</Label>
                                    <Select value={form.data.jenis} onValueChange={(v) => form.setData('jenis', v)}>
                                        <SelectTrigger id="m-jenis" className="h-9">
                                            <SelectValue />
                                        </SelectTrigger>
                                        <SelectContent>
                                            <SelectItem value="perorangan">Perorangan</SelectItem>
                                            <SelectItem value="lembaga">Lembaga / Yayasan / DKM / Sekolah</SelectItem>
                                        </SelectContent>
                                    </Select>
                                </div>
                                <div className="space-y-1.5">
                                    <Label htmlFor="m-nama">{form.data.jenis === 'lembaga' ? 'Nama Lembaga' : 'Nama Lengkap'}</Label>
                                    <Input
                                        id="m-nama"
                                        value={form.data.nama}
                                        onChange={(e) => form.setData('nama', e.target.value)}
                                        placeholder={form.data.jenis === 'lembaga' ? 'Contoh: DKM Al-Ikhlas' : 'Nama lengkap...'}
                                        className="h-9"
                                        required
                                    />
                                    {form.errors.nama && <p className="text-destructive text-xs">{form.errors.nama}</p>}
                                </div>
                            </div>

                            <div className="grid gap-3 sm:grid-cols-2">
                                {form.data.jenis === 'perorangan' && (
                                    <InputNIK
                                        id="m-nik"
                                        label="NIK (16 Digit)"
                                        value={form.data.nik}
                                        onChange={(val) => {
                                            form.setData('nik', val);
                                            if (val.length === 16) void cekDuplikat(val);
                                        }}
                                        error={form.errors.nik}
                                    />
                                )}
                                <InputTelepon
                                    id="m-telepon"
                                    label="Nomor Telepon / HP"
                                    value={form.data.telepon}
                                    onChange={(val) => form.setData('telepon', val)}
                                    onBlur={() => void cekDuplikat()}
                                    error={form.errors.telepon}
                                    helperText="Hanya angka."
                                />
                            </div>

                            {peringatanDuplikat.length > 0 && (
                                <div className="border-warning/40 bg-warning/10 text-foreground rounded-lg border p-3 text-xs">
                                    <p className="font-semibold">Kemungkinan data duplikat ditemukan:</p>
                                    <ul className="mt-1 list-disc pl-4">
                                        {peringatanDuplikat.map((d) => (
                                            <li key={d.id}>
                                                {d.nama} ({d.kode}) - {d.alasan}
                                            </li>
                                        ))}
                                    </ul>
                                </div>
                            )}

                            <div className="grid gap-3 sm:grid-cols-2">
                                <div className="space-y-1.5">
                                    <Label htmlFor="m-kec">
                                        {form.data.jenis === 'lembaga' ? 'Kecamatan Lembaga' : 'Kecamatan'}
                                    </Label>
                                    <Select
                                        value={form.data.kecamatan_id || 'semua'}
                                        onValueChange={(v) =>
                                            form.setData((prev) => ({
                                                ...prev,
                                                kecamatan_id: v === 'semua' ? '' : v,
                                                desa_id: '',
                                            }))
                                        }
                                    >
                                        <SelectTrigger id="m-kec" className="h-9">
                                            <SelectValue placeholder="Pilih kecamatan" />
                                        </SelectTrigger>
                                        <SelectContent>
                                            <SelectItem value="semua">Semua Kecamatan</SelectItem>
                                            {kecamatan_list.map((k) => (
                                                <SelectItem key={k.id} value={String(k.id)}>
                                                    {k.nama}
                                                </SelectItem>
                                            ))}
                                        </SelectContent>
                                    </Select>
                                </div>

                                <div className="space-y-1.5">
                                    <Label htmlFor="m-desa">
                                        {form.data.jenis === 'lembaga' ? 'Kelurahan / Desa Lembaga' : 'Kelurahan / Desa (Cianjur)'}
                                    </Label>
                                    <Combobox
                                        id="m-desa"
                                        value={form.data.desa_id}
                                        onChange={(v) => {
                                            const d = desa_list.find((item) => String(item.id) === v);
                                            form.setData((prev) => ({
                                                ...prev,
                                                desa_id: v,
                                                kecamatan_id: d ? String(d.kecamatan_id) : prev.kecamatan_id,
                                            }));
                                        }}
                                        placeholder="Pilih desa/kelurahan..."
                                        options={desaTersedia.map((d) => ({
                                            value: String(d.id),
                                            label: d.nama,
                                            sublabel: d.kecamatan ?? undefined,
                                        }))}
                                    />
                                </div>
                            </div>

                            <div className="space-y-1.5">
                                <Label htmlFor="m-alamat">
                                    {form.data.jenis === 'lembaga'
                                        ? 'Alamat Lembaga (Nama Jalan / Kampung / Gang)'
                                        : 'Alamat KTP (Nama Jalan / Kampung / Gang)'}
                                </Label>
                                <Input
                                    id="m-alamat"
                                    value={form.data.alamat}
                                    onChange={(e) => form.setData('alamat', e.target.value)}
                                    placeholder="Jl. / Kp. / Gg. / RT / RW..."
                                    className="h-9"
                                />
                            </div>

                            <div className="grid gap-3 sm:grid-cols-2">
                                <div className="space-y-1.5">
                                    <Label htmlFor="m-domisili">Alamat Domisili Saat Ini</Label>
                                    <Input
                                        id="m-domisili"
                                        value={form.data.alamat_domisili}
                                        onChange={(e) => form.setData('alamat_domisili', e.target.value)}
                                        placeholder="Kosongkan jika sama dengan alamat utama"
                                        className="h-9"
                                    />
                                </div>
                                <div className="space-y-1.5">
                                    <Label htmlFor="m-usaha">Alamat Usaha (Opsional / Bidang Ekonomi)</Label>
                                    <Input
                                        id="m-usaha"
                                        value={form.data.alamat_usaha}
                                        onChange={(e) => form.setData('alamat_usaha', e.target.value)}
                                        placeholder="Lokasi tempat usaha..."
                                        className="h-9"
                                    />
                                </div>
                            </div>

                            {form.data.jenis === 'lembaga' && (
                                <BagianKetuaLembaga
                                    idPrefix="m-baru"
                                    value={{
                                        penanggung_jawab: form.data.penanggung_jawab,
                                        nik_pj: form.data.nik_pj,
                                        jenis_kelamin_pj: form.data.jenis_kelamin_pj,
                                        alamat_pj: form.data.alamat_pj,
                                        kecamatan_pj_id: form.data.kecamatan_pj_id,
                                        desa_pj_id: form.data.desa_pj_id,
                                    }}
                                    onChange={(patch) => form.setData((prev) => ({ ...prev, ...patch }))}
                                    kecamatanList={kecamatan_list}
                                    desaList={desa_list}
                                    errors={{
                                        penanggung_jawab: form.errors.penanggung_jawab,
                                        nik_pj: form.errors.nik_pj,
                                        jenis_kelamin_pj: form.errors.jenis_kelamin_pj,
                                        alamat_pj: form.errors.alamat_pj,
                                    }}
                                />
                            )}

                            <div className="grid gap-3 sm:grid-cols-2">
                                <div className="space-y-1.5">
                                    <Label htmlFor="m-pekerjaan">Mata Pencaharian (Opsional)</Label>
                                    <Select
                                        value={form.data.mata_pencaharian || 'kosong'}
                                        onValueChange={(v) =>
                                            form.setData((prev) => ({
                                                ...prev,
                                                mata_pencaharian: v === 'kosong' ? '' : v,
                                                mata_pencaharian_lainnya: v === 'Lainnya' ? prev.mata_pencaharian_lainnya : '',
                                            }))
                                        }
                                    >
                                        <SelectTrigger id="m-pekerjaan" className="h-9">
                                            <SelectValue placeholder="Pilih mata pencaharian..." />
                                        </SelectTrigger>
                                        <SelectContent>
                                            <SelectItem value="kosong">Belum diisi</SelectItem>
                                            {opsi_mata_pencaharian.map((opsi) => (
                                                <SelectItem key={opsi} value={opsi}>
                                                    {opsi}
                                                </SelectItem>
                                            ))}
                                        </SelectContent>
                                    </Select>
                                </div>
                                {form.data.mata_pencaharian === 'Lainnya' && (
                                    <div className="space-y-1.5">
                                        <Label htmlFor="m-pekerjaan-lain">Sebutkan Mata Pencaharian</Label>
                                        <Input
                                            id="m-pekerjaan-lain"
                                            value={form.data.mata_pencaharian_lainnya}
                                            onChange={(e) => form.setData('mata_pencaharian_lainnya', e.target.value)}
                                            placeholder="Contoh: Guru Honorer, Tukang Jahit..."
                                            className="h-9"
                                        />
                                    </div>
                                )}
                            </div>

                            <div className="space-y-2">
                                <Label>Kategori Asnaf (Dapat Lebih dari Satu)</Label>
                                <div className="grid grid-cols-2 gap-2">
                                    {asnaf_list.map((a) => (
                                        <label key={a.id} htmlFor={`asnaf-${a.id}`} className="flex items-center gap-2 text-sm">
                                            <Checkbox
                                                id={`asnaf-${a.id}`}
                                                checked={form.data.asnaf_ids.includes(a.id)}
                                                onCheckedChange={() => toggleAsnaf(a.id)}
                                            />
                                            <span>{a.nama}</span>
                                        </label>
                                    ))}
                                </div>
                            </div>

                            <DialogFooter>
                                <Button type="button" variant="outline" onClick={() => setDialogBuka(false)}>
                                    Batal
                                </Button>
                                <Button type="submit" disabled={form.processing}>
                                    {form.processing ? 'Menyimpan...' : 'Simpan Penerima Manfaat'}
                                </Button>
                            </DialogFooter>
                        </form>
                    </DialogContent>
                </Dialog>
            </div>
        </AppLayout>
    );
}
