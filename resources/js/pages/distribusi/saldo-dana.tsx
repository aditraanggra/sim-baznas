import { EmptyState, InputRupiah, NominalRupiah, PageHeader, StatusBadge } from '@/components/app';
import { Button } from '@/components/ui/button';
import { DatePicker } from '@/components/ui/calendar';
import { Dialog, DialogContent, DialogDescription, DialogFooter, DialogHeader, DialogTitle } from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';
import { DataTable, type DataTableColumn } from '@/components/ui/table';
import AppLayout from '@/layouts/app-layout';
import { formatRupiah } from '@/lib/format';
import { type BreadcrumbItem } from '@/types';
import { Head, useForm } from '@inertiajs/react';
import { PlusCircle, Settings2, Wallet } from 'lucide-react';
import * as React from 'react';

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Pendistribusian', href: '/distribusi' },
    { title: 'Saldo Dana', href: '/distribusi/saldo-dana' },
];

interface SaldoSumberRow {
    sumber_dana_id: number;
    kode: string;
    nama: string;
    jenis_dana_nama: string;
    persen_amil_bp: number;
    saldo_awal: number;
    total_penyesuaian: number;
    dana_siap_salur: number;
    total_keluar: number;
    sisa_saldo: number;
}

interface PenyesuaianRow {
    id: number;
    tanggal: string | null;
    sumber_dana_id: number;
    sumber_dana: string;
    jenis: string;
    nominal: number;
    keterangan: string;
    petugas: string;
}

interface Props {
    saldo_sumber_dana: SaldoSumberRow[];
    ringkasan: {
        dana_siap_salur: number;
        total_keluar: number;
        sisa_saldo: number;
    };
    riwayat_penyesuaian: PenyesuaianRow[];
    bisa_kelola_saldo: boolean;
}

const LABEL_JENIS_PENYESUAIAN: Record<string, string> = {
    saldo_awal: 'Saldo Awal',
    tambah_alokasi: 'Tambah Alokasi',
    kurang_alokasi: 'Kurangi Alokasi',
    koreksi: 'Koreksi Saldo',
};

export default function SaldoDanaIndex({ saldo_sumber_dana, ringkasan, riwayat_penyesuaian, bisa_kelola_saldo }: Props) {
    const [targetAtur, setTargetAtur] = React.useState<SaldoSumberRow | null>(null);
    const [dialogPenyesuaian, setDialogPenyesuaian] = React.useState(false);

    const formAtur = useForm({
        sumber_dana_id: '',
        persen_amil_persen: '12.5',
        saldo_awal: 0,
        catatan: '',
    });

    const formPenyesuaian = useForm({
        sumber_dana_id: saldo_sumber_dana[0] ? String(saldo_sumber_dana[0].sumber_dana_id) : '',
        tanggal: new Date().toISOString().slice(0, 10),
        jenis: 'tambah_alokasi',
        nominal: 0,
        keterangan: '',
    });

    const bukaAtur = (row: SaldoSumberRow) => {
        formAtur.setData({
            sumber_dana_id: String(row.sumber_dana_id),
            persen_amil_persen: String((row.persen_amil_bp / 100).toFixed(1).replace(/\.0$/, '')),
            saldo_awal: row.saldo_awal,
            catatan: '',
        });
        setTargetAtur(row);
    };

    const simpanPengaturan = (e: React.FormEvent) => {
        e.preventDefault();
        const persenAngka = Number.parseFloat(formAtur.data.persen_amil_persen.replace(',', '.')) || 0;
        const persenBp = Math.round(persenAngka * 100);
        formAtur.transform((d) => ({
            sumber_dana_id: d.sumber_dana_id,
            persen_amil_bp: persenBp,
            saldo_awal: d.saldo_awal,
            catatan: d.catatan,
        }));
        formAtur.post(route('distribusi.saldo-dana.pengaturan'), {
            preserveScroll: true,
            onSuccess: () => setTargetAtur(null),
        });
    };

    const simpanPenyesuaian = (e: React.FormEvent) => {
        e.preventDefault();
        formPenyesuaian.post(route('distribusi.saldo-dana.penyesuaian'), {
            preserveScroll: true,
            onSuccess: () => {
                setDialogPenyesuaian(false);
                formPenyesuaian.reset('nominal', 'keterangan');
            },
        });
    };

    const kolomSaldo: DataTableColumn<SaldoSumberRow>[] = [
        {
            id: 'nama',
            header: 'Sumber Dana',
            cell: (r) => (
                <div>
                    <p className="text-foreground font-medium">{r.nama}</p>
                    <p className="text-muted-foreground text-xs">
                        {r.kode} · {r.jenis_dana_nama}
                    </p>
                </div>
            ),
        },
        {
            id: 'tersedia',
            header: 'Saldo Dana Tersedia',
            align: 'right',
            cell: (r) => <span className="font-medium tabular-nums">{formatRupiah(r.dana_siap_salur)}</span>,
        },
        {
            id: 'keluar',
            header: 'Penyaluran Dicairkan',
            align: 'right',
            cell: (r) => <span className="tabular-nums">{formatRupiah(r.total_keluar)}</span>,
        },
        {
            id: 'sisa',
            header: 'Sisa Saldo',
            align: 'right',
            cell: (r) => (
                <span className={`font-semibold tabular-nums ${r.sisa_saldo < 0 ? 'text-destructive' : 'text-success'}`}>
                    {formatRupiah(r.sisa_saldo)}
                </span>
            ),
        },
        ...(bisa_kelola_saldo
            ? [
                  {
                      id: 'aksi',
                      header: 'Pengaturan',
                      align: 'right' as const,
                      cell: (r: SaldoSumberRow) => (
                          <Button type="button" variant="outline" size="sm" className="h-8 gap-1" onClick={() => bukaAtur(r)}>
                              <Settings2 className="h-3.5 w-3.5" aria-hidden="true" />
                              <span>Atur</span>
                          </Button>
                      ),
                  },
              ]
            : []),
    ];

    const kolomPenyesuaian: DataTableColumn<PenyesuaianRow>[] = [
        { id: 'tanggal', header: 'Tanggal', cell: (r) => r.tanggal ?? '-' },
        { id: 'sumber', header: 'Sumber Dana', cell: (r) => r.sumber_dana },
        {
            id: 'jenis',
            header: 'Jenis',
            cell: (r) => (
                <StatusBadge
                    status={r.jenis}
                    variant={r.nominal < 0 ? 'warning' : 'disetujui'}
                    label={LABEL_JENIS_PENYESUAIAN[r.jenis] ?? r.jenis}
                />
            ),
        },
        {
            id: 'nominal',
            header: 'Nominal',
            align: 'right',
            cell: (r) => (
                <span className={`font-semibold tabular-nums ${r.nominal < 0 ? 'text-destructive' : 'text-success'}`}>
                    {r.nominal < 0 ? `- ${formatRupiah(Math.abs(r.nominal))}` : formatRupiah(r.nominal)}
                </span>
            ),
        },
        { id: 'keterangan', header: 'Keterangan', cell: (r) => r.keterangan },
        { id: 'petugas', header: 'Dicatat Oleh', cell: (r) => r.petugas },
    ];

    return (
        <AppLayout breadcrumbs={breadcrumbs}>
            <Head title="Saldo Dana Penyaluran" />

            <div className="mx-auto flex w-full max-w-[1440px] flex-1 flex-col gap-5 p-4 sm:p-6">
                <PageHeader
                    title="Saldo Dana per Sumber Dana"
                    description="Saldo dana tersinkronisasi otomatis dari Bidang Pengumpulan sebagai acuan alokasi penyaluran oleh Kepala Bagian."
                    breadcrumbs={breadcrumbs}
                    actions={
                        bisa_kelola_saldo && (
                            <Button type="button" className="h-9 gap-1.5" onClick={() => setDialogPenyesuaian(true)}>
                                <PlusCircle className="h-4 w-4" aria-hidden="true" />
                                <span>Catat Penyesuaian Saldo</span>
                            </Button>
                        )
                    }
                />

                <div className="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                    <div className="bg-card border-border min-w-0 rounded-2xl border p-4">
                        <p className="text-muted-foreground text-xs font-medium">Saldo Dana Tersedia</p>
                        <div className="text-foreground mt-2">
                            <NominalRupiah nilai={ringkasan.dana_siap_salur} />
                        </div>
                        <p className="text-muted-foreground mt-1 text-xs">Tersinkronisasi otomatis dari penerimaan siap salur</p>
                    </div>

                    <div className="bg-card border-border min-w-0 rounded-2xl border p-4">
                        <p className="text-muted-foreground text-xs font-medium">Penyaluran Dicairkan</p>
                        <div className="text-foreground mt-2">
                            <NominalRupiah nilai={ringkasan.total_keluar} />
                        </div>
                        <p className="text-muted-foreground mt-1 text-xs">Total realisasi bantuan yang sudah disalurkan</p>
                    </div>

                    <div className="bg-card border-border min-w-0 rounded-2xl border p-4">
                        <div className="flex items-center justify-between">
                            <span className="text-muted-foreground text-xs font-medium">Sisa Saldo</span>
                            <Wallet className="text-primary h-4 w-4" aria-hidden="true" />
                        </div>
                        <div className="mt-2">
                            <NominalRupiah nilai={ringkasan.sisa_saldo} className={ringkasan.sisa_saldo < 0 ? 'text-destructive' : 'text-success'} />
                        </div>
                        <p className="text-muted-foreground mt-1 text-xs">Acuan alokasi Kepala Bagian Pendistribusian</p>
                    </div>
                </div>

                <section className="space-y-3">
                    <div className="flex flex-wrap items-center justify-between gap-2">
                        <h2 className="text-foreground text-base font-semibold">Rincian Saldo per Sumber Dana</h2>
                        <p className="text-muted-foreground text-xs">
                            {bisa_kelola_saldo
                                ? 'Kepala Bagian dapat mengatur saldo awal dan rasio hak amil per sumber dana.'
                                : 'Hanya Lihat. Pengaturan saldo dan pencatatan penyesuaian khusus Kepala Bagian Pendistribusian.'}
                        </p>
                    </div>
                    <DataTable data={saldo_sumber_dana} columns={kolomSaldo} keyExtractor={(r) => r.sumber_dana_id} />
                </section>

                <section className="space-y-3">
                    <h2 className="text-foreground text-base font-semibold">Riwayat Penyesuaian &amp; Alokasi Saldo</h2>
                    {riwayat_penyesuaian.length === 0 ? (
                        <EmptyState
                            title="Belum Ada Penyesuaian Saldo"
                            description="Saldo awal atau alokasi tambahan yang dicatat Kepala Bagian akan muncul di sini."
                        />
                    ) : (
                        <DataTable data={riwayat_penyesuaian} columns={kolomPenyesuaian} keyExtractor={(r) => r.id} />
                    )}
                </section>

                {bisa_kelola_saldo && (
                    <>
                        <Dialog open={Boolean(targetAtur)} onOpenChange={(open) => !open && setTargetAtur(null)}>
                    <DialogContent className="sm:max-w-md">
                        <DialogHeader>
                            <DialogTitle>Atur Saldo Awal &amp; Potongan Amil</DialogTitle>
                            <DialogDescription>{targetAtur ? `${targetAtur.nama} (${targetAtur.kode})` : ''}</DialogDescription>
                        </DialogHeader>
                        <form onSubmit={simpanPengaturan} className="space-y-4">
                            <div className="space-y-1.5">
                                <Label htmlFor="sd-persen">Potongan Hak Amil (%)</Label>
                                <Input
                                    id="sd-persen"
                                    type="number"
                                    step="0.1"
                                    min="0"
                                    max="50"
                                    value={formAtur.data.persen_amil_persen}
                                    onChange={(e) => formAtur.setData('persen_amil_persen', e.target.value)}
                                    className="h-9"
                                    required
                                />
                                <p className="text-muted-foreground text-xs">Default RKAT: Zakat 12,5% dan Infak/DSKL/CSR 20%.</p>
                            </div>
                            <div className="space-y-1.5">
                                <Label htmlFor="sd-awal">Saldo Awal Sebelum Periode Berjalan</Label>
                                <InputRupiah
                                    id="sd-awal"
                                    value={formAtur.data.saldo_awal}
                                    onChange={(val) => formAtur.setData('saldo_awal', val)}
                                />
                            </div>
                            <div className="space-y-1.5">
                                <Label htmlFor="sd-catatan">Catatan Pengaturan</Label>
                                <Input
                                    id="sd-catatan"
                                    value={formAtur.data.catatan}
                                    onChange={(e) => formAtur.setData('catatan', e.target.value)}
                                    placeholder="Opsional..."
                                    className="h-9"
                                />
                            </div>
                            <DialogFooter>
                                <Button type="button" variant="outline" onClick={() => setTargetAtur(null)}>
                                    Batal
                                </Button>
                                <Button type="submit" disabled={formAtur.processing}>
                                    {formAtur.processing ? 'Menyimpan...' : 'Simpan Pengaturan'}
                                </Button>
                            </DialogFooter>
                        </form>
                    </DialogContent>
                </Dialog>

                <Dialog open={dialogPenyesuaian} onOpenChange={setDialogPenyesuaian}>
                    <DialogContent className="sm:max-w-md">
                        <DialogHeader>
                            <DialogTitle>Catat Penyesuaian Saldo</DialogTitle>
                            <DialogDescription>Tambahkan atau kurangi alokasi dana untuk sumber dana tertentu.</DialogDescription>
                        </DialogHeader>
                        <form onSubmit={simpanPenyesuaian} className="space-y-4">
                            <div className="space-y-1.5">
                                <Label htmlFor="pj-sumber">Sumber Dana</Label>
                                <Select value={formPenyesuaian.data.sumber_dana_id} onValueChange={(v) => formPenyesuaian.setData('sumber_dana_id', v)}>
                                    <SelectTrigger id="pj-sumber" className="h-9">
                                        <SelectValue />
                                    </SelectTrigger>
                                    <SelectContent>
                                        {saldo_sumber_dana.map((s) => (
                                            <SelectItem key={s.sumber_dana_id} value={String(s.sumber_dana_id)}>
                                                {s.nama} (Sisa {formatRupiah(s.sisa_saldo)})
                                            </SelectItem>
                                        ))}
                                    </SelectContent>
                                </Select>
                            </div>
                            <div className="grid gap-3 sm:grid-cols-2">
                                <div className="space-y-1.5">
                                    <Label htmlFor="pj-tanggal">Tanggal</Label>
                                    <DatePicker
                                        id="pj-tanggal"
                                        value={formPenyesuaian.data.tanggal}
                                        onChange={(v) => formPenyesuaian.setData('tanggal', v)}
                                        required
                                    />
                                </div>
                                <div className="space-y-1.5">
                                    <Label htmlFor="pj-jenis">Jenis Penyesuaian</Label>
                                    <Select value={formPenyesuaian.data.jenis} onValueChange={(v) => formPenyesuaian.setData('jenis', v)}>
                                        <SelectTrigger id="pj-jenis" className="h-9">
                                            <SelectValue />
                                        </SelectTrigger>
                                        <SelectContent>
                                            <SelectItem value="tambah_alokasi">Tambah Alokasi</SelectItem>
                                            <SelectItem value="kurang_alokasi">Kurangi Alokasi</SelectItem>
                                            <SelectItem value="saldo_awal">Saldo Awal</SelectItem>
                                            <SelectItem value="koreksi">Koreksi Saldo</SelectItem>
                                        </SelectContent>
                                    </Select>
                                </div>
                            </div>
                            <div className="space-y-1.5">
                                <Label htmlFor="pj-nominal">Nominal</Label>
                                <InputRupiah
                                    id="pj-nominal"
                                    value={formPenyesuaian.data.nominal}
                                    onChange={(val) => formPenyesuaian.setData('nominal', val)}
                                />
                                {formPenyesuaian.errors.nominal && <p className="text-destructive text-xs">{formPenyesuaian.errors.nominal}</p>}
                            </div>
                            <div className="space-y-1.5">
                                <Label htmlFor="pj-ket">Keterangan</Label>
                                <Input
                                    id="pj-ket"
                                    value={formPenyesuaian.data.keterangan}
                                    onChange={(e) => formPenyesuaian.setData('keterangan', e.target.value)}
                                    placeholder="Alasan penyesuaian saldo..."
                                    className="h-9"
                                    required
                                />
                                {formPenyesuaian.errors.keterangan && <p className="text-destructive text-xs">{formPenyesuaian.errors.keterangan}</p>}
                            </div>
                            <DialogFooter>
                                <Button type="button" variant="outline" onClick={() => setDialogPenyesuaian(false)}>
                                    Batal
                                </Button>
                                <Button type="submit" disabled={formPenyesuaian.processing}>
                                    {formPenyesuaian.processing ? 'Menyimpan...' : 'Simpan Penyesuaian'}
                                </Button>
                            </DialogFooter>
                        </form>
                    </DialogContent>
                </Dialog>
                    </>
                )}
            </div>
        </AppLayout>
    );
}
