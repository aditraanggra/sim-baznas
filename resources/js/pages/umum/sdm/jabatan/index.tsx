import { PageHeader, StatusBadge } from '@/components/app';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';
import { Sheet, SheetContent, SheetDescription, SheetFooter, SheetHeader, SheetTitle } from '@/components/ui/sheet';
import { DataTable, type DataTableColumn } from '@/components/ui/table';
import AppLayout from '@/layouts/app-layout';
import { type BreadcrumbItem } from '@/types';
import { Head, Link, router, useForm } from '@inertiajs/react';
import { ArrowLeft, Pencil, Plus, Power } from 'lucide-react';
import * as React from 'react';

interface JabatanItem {
    id: number;
    kode: string;
    nama: string;
    kelompok: string;
    kelompok_label: string;
    bidang_id: number | null;
    bidang_nama: string | null;
    urutan: number;
    aktif: boolean;
    jumlah_amil_aktif: number;
}

interface BidangOpsi {
    id: number;
    kode: string;
    nama: string;
}

interface KelompokOpsi {
    kode: string;
    nama: string;
}

interface Props {
    daftar_jabatan: JabatanItem[];
    daftar_bidang: BidangOpsi[];
    opsi_kelompok: KelompokOpsi[];
    akses: {
        boleh_kelola: boolean;
    };
}

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'SDM, Administrasi & Umum', href: '/umum' },
    { title: 'Data Amil', href: '/umum/sdm/amil' },
    { title: 'Master Jabatan', href: '/umum/sdm/jabatan' },
];

export default function JabatanIndex({ daftar_jabatan, daftar_bidang, opsi_kelompok, akses }: Props) {
    const [sheetTerbuka, setSheetTerbuka] = React.useState(false);

    const form = useForm<{
        id: string;
        kode: string;
        nama: string;
        kelompok: string;
        bidang_id: string;
        urutan: string;
        aktif: boolean;
    }>({
        id: '',
        kode: '',
        nama: '',
        kelompok: 'pelaksana',
        bidang_id: '',
        urutan: '100',
        aktif: true,
    });

    const bukaTambah = () => {
        form.clearErrors();
        form.setData({
            id: '',
            kode: '',
            nama: '',
            kelompok: 'pelaksana',
            bidang_id: '',
            urutan: '100',
            aktif: true,
        });
        setSheetTerbuka(true);
    };

    const bukaUbah = (j: JabatanItem) => {
        form.clearErrors();
        form.setData({
            id: String(j.id),
            kode: j.kode,
            nama: j.nama,
            kelompok: j.kelompok,
            bidang_id: j.bidang_id ? String(j.bidang_id) : '',
            urutan: String(j.urutan),
            aktif: j.aktif,
        });
        setSheetTerbuka(true);
    };

    const kirimSimpan = (e: React.FormEvent) => {
        e.preventDefault();
        form.post(route('umum.sdm.jabatan.simpan'), {
            preserveScroll: true,
            onSuccess: () => setSheetTerbuka(false),
        });
    };

    const toggleAktif = (j: JabatanItem) => {
        router.post(
            route('umum.sdm.jabatan.toggle'),
            { id: j.id },
            { preserveScroll: true },
        );
    };

    const kolom: DataTableColumn<JabatanItem>[] = [
        {
            id: 'urutan',
            header: 'Urut',
            sortable: true,
            sortValue: (j) => j.urutan,
            cell: (j) => <span className="text-muted-foreground text-xs tabular-nums">{j.urutan}</span>,
        },
        {
            id: 'kode',
            header: 'Kode',
            sortable: true,
            sortValue: (j) => j.kode,
            cell: (j) => <span className="text-foreground font-mono text-xs font-medium">{j.kode}</span>,
        },
        {
            id: 'nama',
            header: 'Nama Jabatan',
            sortable: true,
            sortValue: (j) => j.nama,
            cell: (j) => <span className="text-foreground font-medium">{j.nama}</span>,
        },
        {
            id: 'kelompok',
            header: 'Kelompok',
            sortable: true,
            sortValue: (j) => j.kelompok_label,
            cell: (j) => <span className="text-muted-foreground text-xs">{j.kelompok_label}</span>,
        },
        {
            id: 'bidang',
            header: 'Bidang Default',
            sortable: true,
            sortValue: (j) => j.bidang_nama ?? 'Semua Bidang',
            cell: (j) => <span className="text-foreground text-xs">{j.bidang_nama ?? 'Lintas Bidang'}</span>,
        },
        {
            id: 'amil',
            header: 'Amil Aktif',
            align: 'right',
            sortable: true,
            sortValue: (j) => j.jumlah_amil_aktif,
            cell: (j) => <span className="text-foreground text-xs font-medium tabular-nums">{j.jumlah_amil_aktif} orang</span>,
        },
        {
            id: 'status',
            header: 'Status',
            sortable: true,
            sortValue: (j) => (j.aktif ? 'aktif' : 'nonaktif'),
            cell: (j) => (
                <StatusBadge
                    status={j.aktif ? 'aktif' : 'nonaktif'}
                    variant={j.aktif ? 'aktif' : 'draft'}
                    label={j.aktif ? 'Aktif' : 'Nonaktif'}
                />
            ),
        },
        ...(akses.boleh_kelola
            ? [
                  {
                      id: 'aksi',
                      header: 'Aksi',
                      align: 'right' as const,
                      hideable: false,
                      cell: (j: JabatanItem) => (
                          <div className="flex justify-end gap-1.5">
                              <Button type="button" variant="outline" size="sm" className="h-8 gap-1 px-2.5 text-xs" onClick={() => bukaUbah(j)}>
                                  <Pencil className="h-3.5 w-3.5" aria-hidden="true" />
                                  <span>Ubah</span>
                              </Button>
                              <Button
                                  type="button"
                                  variant="outline"
                                  size="sm"
                                  className="h-8 gap-1 px-2.5 text-xs"
                                  onClick={() => toggleAktif(j)}
                              >
                                  <Power className="h-3.5 w-3.5" aria-hidden="true" />
                                  <span>{j.aktif ? 'Nonaktifkan' : 'Aktifkan'}</span>
                              </Button>
                          </div>
                      ),
                  },
              ]
            : []),
    ];

    return (
        <AppLayout breadcrumbs={breadcrumbs}>
            <Head title="Master Jabatan Amil" />

            <div className="mx-auto flex w-full max-w-[1440px] flex-1 flex-col gap-5 p-4 sm:p-6">
                <PageHeader
                    title="Master Jabatan Amil"
                    description="Kelola daftar referensi jabatan struktural, pimpinan, dan pelaksana pada BAZNAS Kabupaten Cianjur."
                    breadcrumbs={breadcrumbs}
                    actions={
                        <>
                            <Button asChild variant="outline" className="h-9 gap-1.5">
                                <Link href={route('umum.sdm.amil.index')}>
                                    <ArrowLeft className="h-4 w-4" aria-hidden="true" />
                                    <span>Kembali ke Data Amil</span>
                                </Link>
                            </Button>
                            {akses.boleh_kelola && (
                                <Button type="button" onClick={bukaTambah} className="h-9 gap-1.5">
                                    <Plus className="h-4 w-4" aria-hidden="true" />
                                    <span>Tambah Jabatan</span>
                                </Button>
                            )}
                        </>
                    }
                />

                <DataTable
                    columns={kolom}
                    data={daftar_jabatan}
                    keyExtractor={(j) => j.id}
                    emptyMessage="Belum ada data master jabatan terdaftar."
                />
            </div>

            <Sheet open={sheetTerbuka} onOpenChange={setSheetTerbuka}>
                <SheetContent className="w-full overflow-y-auto sm:max-w-[480px]">
                    <SheetHeader>
                        <SheetTitle>{form.data.id ? 'Ubah Master Jabatan' : 'Tambah Jabatan Baru'}</SheetTitle>
                        <SheetDescription>
                            Kode jabatan harus unik menggunakan huruf kapital, angka, atau garis bawah.
                        </SheetDescription>
                    </SheetHeader>

                    <form onSubmit={kirimSimpan} className="mt-5 space-y-4">
                        <div className="grid gap-3 sm:grid-cols-2">
                            <div className="space-y-1.5">
                                <Label htmlFor="jabatan-kode">Kode Jabatan (wajib)</Label>
                                <Input
                                    id="jabatan-kode"
                                    value={form.data.kode}
                                    onChange={(e) => form.setData('kode', e.target.value.toUpperCase())}
                                    placeholder="STAF_HUMAS"
                                    required
                                    className="h-9"
                                />
                                {form.errors.kode && <p className="text-destructive text-xs">{form.errors.kode}</p>}
                            </div>

                            <div className="space-y-1.5">
                                <Label htmlFor="jabatan-urutan">Urutan Tampil</Label>
                                <Input
                                    id="jabatan-urutan"
                                    type="number"
                                    min={1}
                                    max={9999}
                                    value={form.data.urutan}
                                    onChange={(e) => form.setData('urutan', e.target.value)}
                                    required
                                    className="h-9"
                                />
                                {form.errors.urutan && <p className="text-destructive text-xs">{form.errors.urutan}</p>}
                            </div>
                        </div>

                        <div className="space-y-1.5">
                            <Label htmlFor="jabatan-nama">Nama Jabatan (wajib)</Label>
                            <Input
                                id="jabatan-nama"
                                value={form.data.nama}
                                onChange={(e) => form.setData('nama', e.target.value)}
                                placeholder="Contoh: Staf Hubungan Masyarakat"
                                required
                                className="h-9"
                            />
                            {form.errors.nama && <p className="text-destructive text-xs">{form.errors.nama}</p>}
                        </div>

                        <div className="space-y-1.5">
                            <Label htmlFor="jabatan-kelompok">Kelompok Jabatan</Label>
                            <Select value={form.data.kelompok} onValueChange={(v) => form.setData('kelompok', v)}>
                                <SelectTrigger id="jabatan-kelompok" className="h-9">
                                    <SelectValue placeholder="Pilih kelompok" />
                                </SelectTrigger>
                                <SelectContent>
                                    {opsi_kelompok.map((k) => (
                                        <SelectItem key={k.kode} value={k.kode}>
                                            {k.nama}
                                        </SelectItem>
                                    ))}
                                </SelectContent>
                            </Select>
                            {form.errors.kelompok && <p className="text-destructive text-xs">{form.errors.kelompok}</p>}
                        </div>

                        <div className="space-y-1.5">
                            <Label htmlFor="jabatan-bidang">Bidang Default (opsional)</Label>
                            <Select
                                value={form.data.bidang_id || '__kosong__'}
                                onValueChange={(v) => form.setData('bidang_id', v === '__kosong__' ? '' : v)}
                            >
                                <SelectTrigger id="jabatan-bidang" className="h-9">
                                    <SelectValue placeholder="Pilih bidang" />
                                </SelectTrigger>
                                <SelectContent>
                                    <SelectItem value="__kosong__">Lintas Bidang / Umum</SelectItem>
                                    {daftar_bidang.map((b) => (
                                        <SelectItem key={b.id} value={String(b.id)}>
                                            {b.nama}
                                        </SelectItem>
                                    ))}
                                </SelectContent>
                            </Select>
                            {form.errors.bidang_id && <p className="text-destructive text-xs">{form.errors.bidang_id}</p>}
                        </div>

                        <SheetFooter className="border-t pt-4">
                            <Button type="button" variant="outline" onClick={() => setSheetTerbuka(false)} className="h-9">
                                Batal
                            </Button>
                            <Button type="submit" disabled={form.processing} className="h-9">
                                {form.processing ? 'Menyimpan...' : 'Simpan Jabatan'}
                            </Button>
                        </SheetFooter>
                    </form>
                </SheetContent>
            </Sheet>
        </AppLayout>
    );
}
