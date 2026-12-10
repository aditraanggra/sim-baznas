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
import { Head, router, useForm } from '@inertiajs/react';
import { Pencil, Plus } from 'lucide-react';
import * as React from 'react';

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Pendistribusian', href: '/distribusi' },
    { title: 'Data Pemohon', href: '/distribusi/pemohon' },
];

interface PemohonRow {
    id: number;
    kode: string;
    jenis: 'perorangan' | 'lembaga' | 'kegiatan_baznas';
    nama: string;
    nik_masked: string | null;
    telepon: string | null;
    hubungan: string | null;
    alamat: string | null;
    kecamatan_id: string;
    desa_id: string;
    kecamatan_nama: string | null;
    desa_nama: string | null;
    wilayah: string;
    user_id: string;
    user_nama: string | null;
    penanggung_jawab: string | null;
    nik_pj_masked: string | null;
    jenis_kelamin_pj: string | null;
    alamat_pj: string | null;
    kecamatan_pj_id: string;
    desa_pj_id: string;
    kecamatan_pj_nama: string | null;
    desa_pj_nama: string | null;
    jumlah_permohonan: number;
    aktif: boolean;
}

interface Props {
    pemohon: { data: PemohonRow[]; current_page: number; last_page: number; total: number };
    filter: { cari: string; jenis: string };
    kecamatan_list: WilayahKecamatanOpsi[];
    desa_list: WilayahDesaOpsi[];
    amil_list: { id: number; name: string }[];
    bisa_kelola: boolean;
}

const LABEL_JENIS: Record<string, string> = {
    perorangan: 'Perorangan',
    lembaga: 'Lembaga',
    kegiatan_baznas: 'Kegiatan BAZNAS',
};

export default function PemohonIndex({ pemohon, filter, kecamatan_list, desa_list, amil_list, bisa_kelola }: Props) {
    const [cari, setCari] = React.useState(filter.cari);
    const [jenisFilter, setJenisFilter] = React.useState(filter.jenis || 'semua');
    const [dialogBuka, setDialogBuka] = React.useState(false);
    const [modeEditId, setModeEditId] = React.useState<number | null>(null);
    const [nikPjMaskedEdit, setNikPjMaskedEdit] = React.useState<string | null>(null);

    const form = useForm({
        jenis: 'perorangan' as 'perorangan' | 'lembaga' | 'kegiatan_baznas',
        nama: '',
        nik: '',
        telepon: '',
        hubungan: '',
        alamat: '',
        kecamatan_id: '',
        desa_id: '',
        user_id: '',
        penanggung_jawab: '',
        nik_pj: '',
        jenis_kelamin_pj: '',
        alamat_pj: '',
        kecamatan_pj_id: '',
        desa_pj_id: '',
        aktif: true as boolean,
    });

    const jalankanFilter = (tambahan: { cari?: string; jenis?: string; page?: number } = {}) => {
        const nilaiCari = tambahan.cari ?? cari;
        const nilaiJenis = tambahan.jenis ?? jenisFilter;
        router.get(
            route('distribusi.pemohon.index'),
            {
                cari: nilaiCari || undefined,
                jenis: nilaiJenis === 'semua' ? undefined : nilaiJenis,
                page: tambahan.page,
            },
            { preserveState: true, preserveScroll: true, replace: true },
        );
    };

    const { triggerImmediate, markSynced } = useDebouncedSearch({
        value: cari,
        serverValue: filter.cari,
        onSearch: (nilai) => jalankanFilter({ cari: nilai }),
    });

    const desaTersedia = React.useMemo(() => {
        if (!form.data.kecamatan_id) {
            return desa_list;
        }
        return desa_list.filter((d) => String(d.kecamatan_id) === form.data.kecamatan_id);
    }, [desa_list, form.data.kecamatan_id]);

    const bukaTambah = () => {
        form.clearErrors();
        form.reset();
        setModeEditId(null);
        setNikPjMaskedEdit(null);
        setDialogBuka(true);
    };

    const bukaEdit = (row: PemohonRow) => {
        form.clearErrors();
        setModeEditId(row.id);
        setNikPjMaskedEdit(row.nik_pj_masked);
        form.setData({
            jenis: row.jenis,
            nama: row.nama,
            nik: '',
            telepon: row.telepon ?? '',
            hubungan: row.hubungan ?? '',
            alamat: row.alamat ?? '',
            kecamatan_id: row.kecamatan_id,
            desa_id: row.desa_id,
            user_id: row.user_id,
            penanggung_jawab: row.penanggung_jawab ?? '',
            nik_pj: '',
            jenis_kelamin_pj: row.jenis_kelamin_pj ?? '',
            alamat_pj: row.alamat_pj ?? '',
            kecamatan_pj_id: row.kecamatan_pj_id,
            desa_pj_id: row.desa_pj_id,
            aktif: row.aktif,
        });
        setDialogBuka(true);
    };

    const simpan = (e: React.FormEvent) => {
        e.preventDefault();
        if (modeEditId !== null) {
            form.put(route('distribusi.pemohon.update', modeEditId), {
                preserveScroll: true,
                onSuccess: () => {
                    setDialogBuka(false);
                    setModeEditId(null);
                },
            });
            return;
        }
        form.post(route('distribusi.pemohon.store'), {
            preserveScroll: true,
            onSuccess: () => {
                setDialogBuka(false);
                form.reset();
            },
        });
    };

    const kolom: DataTableColumn<PemohonRow>[] = [
        {
            id: 'nama',
            header: 'Pemohon',
            cell: (r) => (
                <div>
                    <p className="text-foreground font-medium">{r.nama}</p>
                    <p className="text-muted-foreground text-xs">
                        {r.kode} · {LABEL_JENIS[r.jenis] ?? r.jenis}
                        {r.jenis === 'lembaga' && r.penanggung_jawab ? ` · PJ: ${r.penanggung_jawab}` : ''}
                    </p>
                </div>
            ),
        },
        { id: 'telepon', header: 'Telepon', cell: (r) => <span className="tabular-nums">{r.telepon ?? '-'}</span> },
        {
            id: 'wilayah',
            header: 'Alamat & Wilayah',
            cell: (r) => (
                <div className="max-w-xs text-xs">
                    <p className="text-foreground truncate">{r.alamat || '-'}</p>
                    <p className="text-muted-foreground">{r.wilayah || '-'}</p>
                </div>
            ),
        },
        {
            id: 'permohonan',
            header: 'Permohonan',
            align: 'right',
            cell: (r) => <span className="tabular-nums">{r.jumlah_permohonan}</span>,
        },
        {
            id: 'status',
            header: 'Status',
            cell: (r) => (
                <StatusBadge
                    status={r.aktif ? 'aktif' : 'nonaktif'}
                    variant={r.aktif ? 'success' : 'draft'}
                    label={r.aktif ? 'Aktif' : 'Nonaktif'}
                />
            ),
        },
        ...(bisa_kelola
            ? [
                  {
                      id: 'aksi',
                      header: 'Aksi',
                      align: 'right' as const,
                      cell: (r: PemohonRow) => (
                          <Button type="button" variant="outline" size="sm" className="h-8 gap-1 text-xs" onClick={() => bukaEdit(r)}>
                              <Pencil className="h-3.5 w-3.5" aria-hidden="true" />
                              <span>Ubah</span>
                          </Button>
                      ),
                  },
              ]
            : []),
    ];

    return (
        <AppLayout breadcrumbs={breadcrumbs}>
            <Head title="Data Pemohon" />

            <div className="mx-auto flex w-full max-w-[1440px] flex-1 flex-col gap-5 p-4 sm:p-6">
                <PageHeader
                    title="Data Pemohon"
                    description="Master data pihak pengaju permohonan (perorangan, lembaga, maupun penanggung jawab kegiatan BAZNAS)."
                    breadcrumbs={breadcrumbs}
                    actions={
                        bisa_kelola && (
                            <Button type="button" className="h-9 gap-1.5" onClick={bukaTambah}>
                                <Plus className="h-4 w-4" aria-hidden="true" />
                                <span>Tambah Pemohon</span>
                            </Button>
                        )
                    }
                />

                <form
                    onSubmit={(e) => {
                        e.preventDefault();
                        triggerImmediate(cari);
                    }}
                    className="bg-card border-border grid gap-3 rounded-2xl border p-4 sm:grid-cols-4 sm:items-end"
                >
                    <div className="flex flex-col gap-1.5 sm:col-span-2">
                        <Label htmlFor="cari-pemohon">Cari Nama, Kode, atau Telepon</Label>
                        <InputCari
                            id="cari-pemohon"
                            value={cari}
                            onChange={setCari}
                            onClear={() => triggerImmediate('')}
                            placeholder="Nama pemohon, lembaga, atau nomor HP..."
                        />
                    </div>
                    <div className="flex flex-col gap-1.5">
                        <Label htmlFor="filter-jenis-pemohon">Jenis Pemohon</Label>
                        <Select
                            value={jenisFilter}
                            onValueChange={(v) => {
                                setJenisFilter(v);
                                markSynced(cari);
                                jalankanFilter({ jenis: v });
                            }}
                        >
                            <SelectTrigger id="filter-jenis-pemohon" className="h-9">
                                <SelectValue />
                            </SelectTrigger>
                            <SelectContent>
                                <SelectItem value="semua">Semua Jenis</SelectItem>
                                <SelectItem value="perorangan">Perorangan</SelectItem>
                                <SelectItem value="lembaga">Lembaga</SelectItem>
                                <SelectItem value="kegiatan_baznas">Kegiatan BAZNAS</SelectItem>
                            </SelectContent>
                        </Select>
                    </div>
                    <Button type="submit" variant="outline" className="h-9">
                        Terapkan
                    </Button>
                </form>

                {pemohon.data.length === 0 ? (
                    <EmptyState
                        title="Belum Ada Data Pemohon"
                        description="Data pemohon terpisah dari penerima manfaat dapat ditambahkan di sini atau otomatis saat pengajuan permohonan."
                        actionLabel={bisa_kelola ? 'Tambah Pemohon' : undefined}
                        onAction={bisa_kelola ? bukaTambah : undefined}
                    />
                ) : (
                    <>
                        <DataTable data={pemohon.data} columns={kolom} keyExtractor={(r) => r.id} />
                        {pemohon.last_page > 1 && (
                            <div className="flex items-center justify-between text-xs">
                                <span className="text-muted-foreground">
                                    Halaman {pemohon.current_page} dari {pemohon.last_page} ({pemohon.total} data)
                                </span>
                                <div className="flex gap-2">
                                    <Button
                                        type="button"
                                        variant="outline"
                                        size="sm"
                                        disabled={pemohon.current_page <= 1}
                                        onClick={() => jalankanFilter({ page: pemohon.current_page - 1 })}
                                    >
                                        Sebelumnya
                                    </Button>
                                    <Button
                                        type="button"
                                        variant="outline"
                                        size="sm"
                                        disabled={pemohon.current_page >= pemohon.last_page}
                                        onClick={() => jalankanFilter({ page: pemohon.current_page + 1 })}
                                    >
                                        Berikutnya
                                    </Button>
                                </div>
                            </div>
                        )}
                    </>
                )}

                <Dialog open={dialogBuka} onOpenChange={setDialogBuka}>
                    <DialogContent className="max-h-[90vh] overflow-y-auto sm:max-w-2xl">
                        <DialogHeader>
                            <DialogTitle>{modeEditId !== null ? 'Ubah Data Pemohon' : 'Tambah Data Pemohon'}</DialogTitle>
                            <DialogDescription>
                                Simpan profil pemohon agar dapat dipilih ulang dengan cepat saat pengajuan permohonan bantuan.
                            </DialogDescription>
                        </DialogHeader>

                        <form onSubmit={simpan} className="space-y-4">
                            <div className="grid gap-3 sm:grid-cols-2">
                                <div className="space-y-1.5">
                                    <Label htmlFor="pmh-jenis">Jenis Pemohon</Label>
                                    <Select
                                        value={form.data.jenis}
                                        onValueChange={(v: 'perorangan' | 'lembaga' | 'kegiatan_baznas') =>
                                            form.setData((prev) => ({
                                                ...prev,
                                                jenis: v,
                                                user_id: v === 'kegiatan_baznas' ? prev.user_id : '',
                                            }))
                                        }
                                    >
                                        <SelectTrigger id="pmh-jenis" className="h-9">
                                            <SelectValue />
                                        </SelectTrigger>
                                        <SelectContent>
                                            <SelectItem value="perorangan">Perorangan</SelectItem>
                                            <SelectItem value="lembaga">Lembaga / Yayasan / DKM / Sekolah</SelectItem>
                                            <SelectItem value="kegiatan_baznas">Kegiatan BAZNAS</SelectItem>
                                        </SelectContent>
                                    </Select>
                                </div>

                                {form.data.jenis === 'kegiatan_baznas' ? (
                                    <div className="space-y-1.5">
                                        <Label htmlFor="pmh-user">Penanggung Jawab Internal (Amil)</Label>
                                        <Combobox
                                            id="pmh-user"
                                            value={form.data.user_id}
                                            onChange={(v) => {
                                                const userTerpilih = amil_list.find((u) => String(u.id) === v);
                                                form.setData((prev) => ({
                                                    ...prev,
                                                    user_id: v,
                                                    nama: userTerpilih ? userTerpilih.name : prev.nama,
                                                }));
                                            }}
                                            placeholder="Pilih amil penanggung jawab..."
                                            options={amil_list.map((u) => ({
                                                value: String(u.id),
                                                label: u.name,
                                            }))}
                                        />
                                        {form.errors.user_id && (
                                            <p role="alert" className="text-destructive text-xs font-medium">
                                                {form.errors.user_id}
                                            </p>
                                        )}
                                    </div>
                                ) : (
                                    <div className="space-y-1.5">
                                        <Label htmlFor="pmh-nama">
                                            {form.data.jenis === 'lembaga' ? 'Nama Lembaga' : 'Nama Lengkap Pemohon'}
                                        </Label>
                                        <Input
                                            id="pmh-nama"
                                            value={form.data.nama}
                                            onChange={(e) => form.setData('nama', e.target.value)}
                                            placeholder={form.data.jenis === 'lembaga' ? 'Contoh: DKM Al-Ikhlas' : 'Nama lengkap...'}
                                            className="h-9"
                                            required
                                        />
                                        {form.errors.nama && (
                                            <p role="alert" className="text-destructive text-xs font-medium">
                                                {form.errors.nama}
                                            </p>
                                        )}
                                    </div>
                                )}
                            </div>

                            {form.data.jenis === 'kegiatan_baznas' ? (
                                <div className="grid gap-3 sm:grid-cols-2">
                                    <div className="space-y-1.5">
                                        <Label htmlFor="pmh-nama-keg">Nama Label / Kegiatan (Opsional)</Label>
                                        <Input
                                            id="pmh-nama-keg"
                                            value={form.data.nama}
                                            onChange={(e) => form.setData('nama', e.target.value)}
                                            placeholder="Otomatis mengikuti nama amil jika kosong"
                                            className="h-9"
                                        />
                                    </div>
                                    <div className="space-y-1.5">
                                        <Label htmlFor="pmh-hub-keg">Jabatan / Peran</Label>
                                        <Input
                                            id="pmh-hub-keg"
                                            value={form.data.hubungan}
                                            onChange={(e) => form.setData('hubungan', e.target.value)}
                                            placeholder="Penanggung Jawab Kegiatan BAZNAS"
                                            className="h-9"
                                        />
                                    </div>
                                </div>
                            ) : (
                                <>
                                    <div className="grid gap-3 sm:grid-cols-2">
                                        {form.data.jenis === 'perorangan' && (
                                            <InputNIK
                                                id="pmh-nik"
                                                label="NIK (16 Digit, Opsional)"
                                                value={form.data.nik}
                                                onChange={(val) => form.setData('nik', val)}
                                                error={form.errors.nik}
                                            />
                                        )}

                                        <InputTelepon
                                            id="pmh-telp"
                                            label="Nomor Telepon / HP"
                                            value={form.data.telepon}
                                            onChange={(val) => form.setData('telepon', val)}
                                            error={form.errors.telepon}
                                            helperText="Hanya angka, dipakai untuk verifikasi lacak publik."
                                        />

                                        <div className="space-y-1.5">
                                            <Label htmlFor="pmh-hub">Hubungan / Jabatan</Label>
                                            <Input
                                                id="pmh-hub"
                                                value={form.data.hubungan}
                                                onChange={(e) => form.setData('hubungan', e.target.value)}
                                                placeholder="Keluarga, Ketua DKM, Pendamping..."
                                                className="h-9"
                                            />
                                        </div>

                                        <div className="space-y-1.5">
                                            <Label htmlFor="pmh-kec">
                                                {form.data.jenis === 'lembaga' ? 'Kecamatan Lembaga' : 'Kecamatan Pemohon'}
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
                                                <SelectTrigger id="pmh-kec" className="h-9">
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
                                            <Label htmlFor="pmh-desa">
                                                {form.data.jenis === 'lembaga' ? 'Kelurahan / Desa Lembaga' : 'Kelurahan / Desa Pemohon'}
                                            </Label>
                                            <Combobox
                                                id="pmh-desa"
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

                                        <div className="space-y-1.5 sm:col-span-2">
                                            <Label htmlFor="pmh-alamat">
                                                {form.data.jenis === 'lembaga'
                                                    ? 'Alamat Lembaga (Nama Jalan / Kampung / Gang)'
                                                    : 'Alamat Pemohon (Nama Jalan / Kampung / Gang)'}
                                            </Label>
                                            <Input
                                                id="pmh-alamat"
                                                value={form.data.alamat}
                                                onChange={(e) => form.setData('alamat', e.target.value)}
                                                placeholder="Jl. / Kp. / Gg. / RT / RW..."
                                                className="h-9"
                                            />
                                        </div>
                                    </div>

                                    {form.data.jenis === 'lembaga' && (
                                        <BagianKetuaLembaga
                                            idPrefix="pmh-edit"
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
                                            nikPjMaskedSebelumnya={nikPjMaskedEdit}
                                        />
                                    )}
                                </>
                            )}

                            {modeEditId !== null && (
                                <label htmlFor="pmh-aktif" className="flex cursor-pointer items-center gap-2 text-sm">
                                    <Checkbox
                                        id="pmh-aktif"
                                        checked={form.data.aktif}
                                        onCheckedChange={(checked) => form.setData('aktif', Boolean(checked))}
                                    />
                                    <span>Pemohon berstatus aktif</span>
                                </label>
                            )}

                            <DialogFooter>
                                <Button type="button" variant="outline" onClick={() => setDialogBuka(false)}>
                                    Batal
                                </Button>
                                <Button type="submit" disabled={form.processing}>
                                    {form.processing ? 'Menyimpan...' : 'Simpan Data Pemohon'}
                                </Button>
                            </DialogFooter>
                        </form>
                    </DialogContent>
                </Dialog>
            </div>
        </AppLayout>
    );
}
