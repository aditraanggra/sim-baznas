import { EmptyState, InputCari, PageHeader, StatusBadge } from '@/components/app';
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
import { DatePicker } from '@/components/ui/calendar';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';
import { Tabs, TabsList, TabsTrigger } from '@/components/ui/tabs';
import AppLayout from '@/layouts/app-layout';
import { formatRupiah } from '@/lib/format';
import { cn } from '@/lib/utils';
import { type BreadcrumbItem, type SharedData } from '@/types';
import { Head, Link, router, usePage } from '@inertiajs/react';
import {
    AlertTriangle,
    ArrowDownLeft,
    ArrowUpRight,
    BookOpen,
    CheckCircle2,
    Download,
    FileSpreadsheet,
    FileText,
    Pencil,
    Plus,
    RotateCcw,
    Settings2,
    XCircle,
} from 'lucide-react';
import * as React from 'react';
import { FormRekeningKeluarDialog } from './components/form-rekening-keluar-dialog';
import { FormRekeningMasukDialog } from './components/form-rekening-masuk-dialog';
import { SaldoAwalDialog } from './components/saldo-awal-dialog';
import {
    formatIsoLokal,
    type BaTersediaItem,
    type KategoriOpsi,
    type RekeningOpsi,
    type RekeningTransaksiRow,
    type RingkasanBankRow,
} from './types';

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Perencanaan, Keuangan & Pelaporan', href: '/pkp' },
    { title: 'Keuangan', href: '/pkp/keuangan' },
    { title: 'Rekap Transaksi Rekening', href: '/pkp/keuangan/rekap-rekening' },
];

interface Props {
    filter: {
        tanggal_awal: string;
        tanggal_akhir: string;
        rekening_bank_id: number | null;
        arah: string;
        status: string;
        cari: string;
    };
    daftar_bank: RingkasanBankRow[];
    grand_total: {
        saldo_awal: number;
        total_masuk: number;
        total_keluar: number;
        saldo_akhir: number;
    };
    jumlah_draft_menunggu: number;
    jumlah_perlu_penyesuaian_ba: number;
    transaksi: RekeningTransaksiRow[];
    ba_tersedia: BaTersediaItem[];
    rekening_opsi: RekeningOpsi[];
    kategori_masuk_non_ba: KategoriOpsi[];
    kategori_keluar: KategoriOpsi[];
    hak_akses: {
        kelola: boolean;
        batal_final: boolean;
    };
}

export default function RekapTransaksiRekeningIndex({
    filter,
    daftar_bank,
    grand_total,
    jumlah_draft_menunggu,
    jumlah_perlu_penyesuaian_ba,
    transaksi,
    ba_tersedia,
    rekening_opsi,
    kategori_masuk_non_ba,
    kategori_keluar,
    hak_akses,
}: Props) {
    const { flash } = usePage<SharedData>().props;

    const [tanggalAwal, setTanggalAwal] = React.useState(filter.tanggal_awal);
    const [tanggalAkhir, setTanggalAkhir] = React.useState(filter.tanggal_akhir);
    const [rekeningFilter, setRekeningFilter] = React.useState(filter.rekening_bank_id ? String(filter.rekening_bank_id) : 'semua');
    const [cari, setCari] = React.useState(filter.cari);
    const [tabAktif, setTabAktif] = React.useState<'semua' | 'masuk' | 'keluar' | 'draft'>(() => {
        if (filter.status === 'draft') return 'draft';
        if (filter.arah === 'masuk') return 'masuk';
        if (filter.arah === 'keluar') return 'keluar';
        return 'semua';
    });

    const [dialogSaldoAwal, setDialogSaldoAwal] = React.useState(false);
    const [bankSaldoAwalTerpilih, setBankSaldoAwalTerpilih] = React.useState<RingkasanBankRow | null>(null);
    const [dialogMasuk, setDialogMasuk] = React.useState(false);
    const [transaksiEditMasuk, setTransaksiEditMasuk] = React.useState<RekeningTransaksiRow | null>(null);
    const [dialogKeluar, setDialogKeluar] = React.useState(false);
    const [transaksiEditKeluar, setTransaksiEditKeluar] = React.useState<RekeningTransaksiRow | null>(null);

    const [pilihanFinalIds, setPilihanFinalIds] = React.useState<number[]>([]);
    const [targetBatal, setTargetBatal] = React.useState<RekeningTransaksiRow | null>(null);
    const [alasanBatal, setAlasanBatal] = React.useState('');
    const [sedangProses, setSedangProses] = React.useState(false);

    React.useEffect(() => {
        setTanggalAwal(filter.tanggal_awal);
        setTanggalAkhir(filter.tanggal_akhir);
        setRekeningFilter(filter.rekening_bank_id ? String(filter.rekening_bank_id) : 'semua');
        setCari(filter.cari);
        setPilihanFinalIds([]);
    }, [filter, transaksi]);

    const terapkanFilter = (patch?: { awal?: string; akhir?: string; bank?: string; q?: string }) => {
        const awal = patch?.awal ?? tanggalAwal;
        const akhir = patch?.akhir ?? tanggalAkhir;
        const bank = patch?.bank ?? rekeningFilter;
        const q = patch?.q ?? cari;

        router.get(
            route('pkp.keuangan.rekap-rekening.index'),
            {
                tanggal_awal: awal,
                tanggal_akhir: akhir,
                ...(bank !== 'semua' ? { rekening_bank_id: bank } : {}),
                ...(q.trim() !== '' ? { cari: q.trim() } : {}),
            },
            { preserveState: true, preserveScroll: true },
        );
    };

    const setPresetPeriode = (jenis: 'bulan_ini' | 'bulan_lalu' | 'tahun_ini') => {
        const now = new Date();
        let awal = '';
        let akhir = '';
        if (jenis === 'bulan_ini') {
            awal = formatIsoLokal(new Date(now.getFullYear(), now.getMonth(), 1));
            akhir = formatIsoLokal(new Date(now.getFullYear(), now.getMonth() + 1, 0));
        } else if (jenis === 'bulan_lalu') {
            awal = formatIsoLokal(new Date(now.getFullYear(), now.getMonth() - 1, 1));
            akhir = formatIsoLokal(new Date(now.getFullYear(), now.getMonth(), 0));
        } else {
            awal = `${now.getFullYear()}-01-01`;
            akhir = `${now.getFullYear()}-12-31`;
        }
        setTanggalAwal(awal);
        setTanggalAkhir(akhir);
        terapkanFilter({ awal, akhir });
    };

    const transaksiTampil = React.useMemo(() => {
        return transaksi.filter((t) => {
            if (tabAktif === 'masuk') return t.arah === 'masuk';
            if (tabAktif === 'keluar') return t.arah === 'keluar';
            if (tabAktif === 'draft') return t.status === 'draft';
            return true;
        });
    }, [transaksi, tabAktif]);

    const daftarDraftTampil = React.useMemo(() => transaksiTampil.filter((t) => t.status === 'draft'), [transaksiTampil]);

    const togglePilihDraft = (id: number, checked: boolean) => {
        setPilihanFinalIds((prev) => (checked ? Array.from(new Set([...prev, id])) : prev.filter((item) => item !== id)));
    };

    const togglePilihSemuaDraft = (checked: boolean) => {
        if (checked) {
            setPilihanFinalIds(daftarDraftTampil.map((d) => d.id));
        } else {
            setPilihanFinalIds([]);
        }
    };

    const finalkanSatu = (trx: RekeningTransaksiRow) => {
        setSedangProses(true);
        router.post(
            route('pkp.keuangan.rekap-rekening.finalkan', trx.id),
            {},
            { preserveScroll: true, onFinish: () => setSedangProses(false) },
        );
    };

    const finalkanMassal = () => {
        if (pilihanFinalIds.length === 0) return;
        setSedangProses(true);
        router.post(
            route('pkp.keuangan.rekap-rekening.finalkan-massal'),
            { ids: pilihanFinalIds },
            {
                preserveScroll: true,
                onSuccess: () => setPilihanFinalIds([]),
                onFinish: () => setSedangProses(false),
            },
        );
    };

    const kirimBatalkan = () => {
        if (!targetBatal || alasanBatal.trim().length < 5) return;
        setSedangProses(true);
        router.post(
            route('pkp.keuangan.rekap-rekening.batalkan', targetBatal.id),
            { alasan_batal: alasanBatal.trim() },
            {
                preserveScroll: true,
                onSuccess: () => {
                    setTargetBatal(null);
                    setAlasanBatal('');
                },
                onFinish: () => setSedangProses(false),
            },
        );
    };

    const queryEkspor = React.useMemo(() => {
        const params = new URLSearchParams({
            tanggal_awal: tanggalAwal,
            tanggal_akhir: tanggalAkhir,
        });
        if (rekeningFilter !== 'semua') {
            params.set('rekening_bank_id', rekeningFilter);
        }
        return params.toString();
    }, [tanggalAwal, tanggalAkhir, rekeningFilter]);

    return (
        <AppLayout breadcrumbs={breadcrumbs}>
            <Head title="Rekap Transaksi Rekening" />

            <div className="mx-auto w-full max-w-[1440px] space-y-5 px-4 py-6 sm:px-6">
                <PageHeader
                    title="Rekap Transaksi Rekening"
                    description="Catat Rekening Masuk dari Berita Acara Pengumpulan maupun Non-BA, catat Rekening Keluar dari rekening koran, dan pantau saldo akhir tiap bank."
                    actions={
                        <div className="flex flex-wrap items-center gap-2">
                            {hak_akses.kelola && (
                                <>
                                    <Button
                                        type="button"
                                        className="h-9 gap-1.5"
                                        onClick={() => {
                                            setTransaksiEditMasuk(null);
                                            setDialogMasuk(true);
                                        }}
                                    >
                                        <Plus className="h-4 w-4" aria-hidden="true" />
                                        <span>Rekening Masuk</span>
                                    </Button>
                                    <Button
                                        type="button"
                                        variant="outline"
                                        className="h-9 gap-1.5"
                                        onClick={() => {
                                            setTransaksiEditKeluar(null);
                                            setDialogKeluar(true);
                                        }}
                                    >
                                        <Plus className="h-4 w-4" aria-hidden="true" />
                                        <span>Rekening Keluar</span>
                                    </Button>
                                    <Button
                                        type="button"
                                        variant="outline"
                                        className="h-9 gap-1.5"
                                        onClick={() => {
                                            setBankSaldoAwalTerpilih(null);
                                            setDialogSaldoAwal(true);
                                        }}
                                    >
                                        <Settings2 className="h-4 w-4" aria-hidden="true" />
                                        <span>Saldo Awal Bank</span>
                                    </Button>
                                </>
                            )}
                            <Button asChild variant="outline" className="h-9 gap-1.5">
                                <a href={`${route('pkp.keuangan.rekap-rekening.pdf')}?${queryEkspor}`} target="_blank" rel="noreferrer">
                                    <FileText className="h-4 w-4" aria-hidden="true" />
                                    <span>PDF</span>
                                </a>
                            </Button>
                            <Button asChild variant="outline" className="h-9 gap-1.5">
                                <a href={`${route('pkp.keuangan.rekap-rekening.excel')}?${queryEkspor}`}>
                                    <FileSpreadsheet className="h-4 w-4" aria-hidden="true" />
                                    <span>Excel</span>
                                </a>
                            </Button>
                        </div>
                    }
                />

                {flash?.sukses && (
                    <div role="status" className="bg-success-soft text-success rounded-2xl border border-emerald-200 px-4 py-3 text-sm font-medium">
                        {flash.sukses}
                    </div>
                )}

                {flash?.peringatan && (
                    <div
                        role="alert"
                        className="flex items-start gap-2.5 rounded-2xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-900"
                    >
                        <AlertTriangle className="mt-0.5 h-4 w-4 shrink-0 text-amber-700" aria-hidden="true" />
                        <span>{flash.peringatan}</span>
                    </div>
                )}

                {jumlah_perlu_penyesuaian_ba > 0 && (
                    <div
                        role="alert"
                        className="flex items-start gap-2.5 rounded-2xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-900"
                    >
                        <AlertTriangle className="mt-0.5 h-4 w-4 shrink-0 text-amber-700" aria-hidden="true" />
                        <span>
                            Terdapat <strong>{jumlah_perlu_penyesuaian_ba}</strong> transaksi Rekening Masuk bertanda{' '}
                            <strong>BA Direvisi</strong> karena ada Berita Acara Pengumpulan yang digantikan revisi atau dibatalkan. Periksa tabel
                            riwayat di bawah untuk penyesuaian.
                        </span>
                    </div>
                )}

                {/* Panel Filter */}
                <section className="bg-card border-border rounded-2xl border p-4 shadow-sm">
                    <div className="flex flex-col gap-3 lg:flex-row lg:items-end lg:justify-between">
                        <div className="grid flex-1 gap-3 sm:grid-cols-2 lg:grid-cols-4">
                            <div className="space-y-1.5">
                                <Label htmlFor="filter-tgl-awal" className="text-xs">
                                    Tanggal Awal
                                </Label>
                                <DatePicker
                                    id="filter-tgl-awal"
                                    clearable={false}
                                    value={tanggalAwal}
                                    onChange={(iso) => {
                                        if (iso) {
                                            setTanggalAwal(iso);
                                            terapkanFilter({ awal: iso });
                                        }
                                    }}
                                />
                            </div>

                            <div className="space-y-1.5">
                                <Label htmlFor="filter-tgl-akhir" className="text-xs">
                                    Tanggal Akhir
                                </Label>
                                <DatePicker
                                    id="filter-tgl-akhir"
                                    clearable={false}
                                    value={tanggalAkhir}
                                    onChange={(iso) => {
                                        if (iso) {
                                            setTanggalAkhir(iso);
                                            terapkanFilter({ akhir: iso });
                                        }
                                    }}
                                />
                            </div>

                            <div className="space-y-1.5">
                                <Label htmlFor="filter-bank" className="text-xs">
                                    Rekening Bank
                                </Label>
                                <Select
                                    value={rekeningFilter}
                                    onValueChange={(val) => {
                                        setRekeningFilter(val);
                                        terapkanFilter({ bank: val });
                                    }}
                                >
                                    <SelectTrigger id="filter-bank" className="h-9">
                                        <SelectValue />
                                    </SelectTrigger>
                                    <SelectContent>
                                        <SelectItem value="semua">Semua Rekening Bank</SelectItem>
                                        {daftar_bank.map((b) => (
                                            <SelectItem key={b.rekening_bank_id} value={String(b.rekening_bank_id)}>
                                                {b.bank} ({b.no_rekening})
                                            </SelectItem>
                                        ))}
                                    </SelectContent>
                                </Select>
                            </div>

                            <div className="space-y-1.5">
                                <Label htmlFor="filter-cari" className="text-xs">
                                    Cari Nomor / Keterangan
                                </Label>
                                <InputCari
                                    id="filter-cari"
                                    value={cari}
                                    onChange={setCari}
                                    onKeyDown={(e) => {
                                        if (e.key === 'Enter') {
                                            terapkanFilter({ q: cari });
                                        }
                                    }}
                                    placeholder="Nomor, referensi, atau uraian..."
                                />
                            </div>
                        </div>

                        <div className="flex flex-wrap items-center gap-1.5">
                            <Button type="button" variant="outline" size="sm" className="h-9 text-xs" onClick={() => setPresetPeriode('bulan_ini')}>
                                Bulan Ini
                            </Button>
                            <Button type="button" variant="outline" size="sm" className="h-9 text-xs" onClick={() => setPresetPeriode('bulan_lalu')}>
                                Bulan Lalu
                            </Button>
                            <Button type="button" variant="outline" size="sm" className="h-9 text-xs" onClick={() => setPresetPeriode('tahun_ini')}>
                                Tahun Ini
                            </Button>
                            <Button
                                type="button"
                                variant="ghost"
                                size="sm"
                                className="h-9 gap-1 text-xs"
                                onClick={() => {
                                    setCari('');
                                    setRekeningFilter('semua');
                                    setTabAktif('semua');
                                    const now = new Date();
                                    const awal = formatIsoLokal(new Date(now.getFullYear(), now.getMonth(), 1));
                                    const akhir = formatIsoLokal(new Date(now.getFullYear(), now.getMonth() + 1, 0));
                                    setTanggalAwal(awal);
                                    setTanggalAkhir(akhir);
                                    terapkanFilter({ awal, akhir, bank: 'semua', q: '' });
                                }}
                            >
                                <RotateCcw className="h-3.5 w-3.5" aria-hidden="true" />
                                <span>Reset</span>
                            </Button>
                        </div>
                    </div>
                </section>

                {/* 4 Kartu KPI */}
                <section aria-label="Ringkasan Saldo Rekening Bank" className="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
                    <div className="bg-card border-border rounded-2xl border p-4 shadow-sm">
                        <p className="text-muted-foreground text-xs font-medium">Total Saldo Awal Periode</p>
                        <p className="text-foreground mt-1.5 text-2xl font-semibold tabular-nums">{formatRupiah(grand_total.saldo_awal)}</p>
                        <p className="text-muted-foreground mt-1 text-xs">Akumulasi seluruh rekening</p>
                    </div>

                    <div className="bg-card border-border rounded-2xl border p-4 shadow-sm">
                        <div className="flex items-center justify-between gap-2">
                            <p className="text-muted-foreground text-xs font-medium">Total Rekening Masuk</p>
                            <ArrowDownLeft className="text-success h-4 w-4" aria-hidden="true" />
                        </div>
                        <p className="text-success mt-1.5 text-2xl font-semibold tabular-nums">{formatRupiah(grand_total.total_masuk)}</p>
                        <p className="text-muted-foreground mt-1 text-xs">Transaksi berstatus final</p>
                    </div>

                    <div className="bg-card border-border rounded-2xl border p-4 shadow-sm">
                        <div className="flex items-center justify-between gap-2">
                            <p className="text-muted-foreground text-xs font-medium">Total Rekening Keluar</p>
                            <ArrowUpRight className="text-destructive h-4 w-4" aria-hidden="true" />
                        </div>
                        <p className="text-destructive mt-1.5 text-2xl font-semibold tabular-nums">{formatRupiah(grand_total.total_keluar)}</p>
                        <p className="text-muted-foreground mt-1 text-xs">Mutasi debit rekening koran</p>
                    </div>

                    <div className="bg-card border-border rounded-2xl border p-4 shadow-sm">
                        <p className="text-muted-foreground text-xs font-medium">Total Saldo Akhir Semua Bank</p>
                        <p
                            className={cn(
                                'mt-1.5 text-2xl font-semibold tabular-nums',
                                grand_total.saldo_akhir < 0 ? 'text-destructive' : 'text-foreground',
                            )}
                        >
                            {formatRupiah(grand_total.saldo_akhir)}
                        </p>
                        <p className="text-muted-foreground mt-1 text-xs">
                            {jumlah_draft_menunggu > 0 ? `${jumlah_draft_menunggu} draf belum masuk saldo` : 'Semua transaksi tercatat final'}
                        </p>
                    </div>
                </section>

                {/* Tabel Output Utama: Saldo Akhir Tiap Bank */}
                <section className="bg-card border-border rounded-2xl border p-5 shadow-sm">
                    <div className="mb-4 flex flex-col gap-1 sm:flex-row sm:items-center sm:justify-between">
                        <div>
                            <h2 className="text-foreground text-base font-semibold">Saldo Akhir Tiap Bank</h2>
                            <p className="text-muted-foreground text-xs">
                                Hanya menghitung transaksi berstatus Final. Klik Buku Mutasi untuk melihat rincian mutasi dan saldo berjalan.
                            </p>
                        </div>
                    </div>

                    {daftar_bank.length === 0 ? (
                        <EmptyState
                            title="Belum ada rekening bank terdaftar"
                            description="Tambahkan rekening bank di Data Referensi terlebih dahulu untuk mencatat mutasi."
                        />
                    ) : (
                        <div className="overflow-x-auto">
                            <table className="w-full min-w-[780px] border-collapse text-sm">
                                <thead>
                                    <tr className="border-border text-muted-foreground border-b text-[11px] font-semibold uppercase tracking-wider">
                                        <th className="px-3 py-2.5 text-left">Rekening Bank</th>
                                        <th className="px-3 py-2.5 text-left">Jenis Dana</th>
                                        <th className="px-3 py-2.5 text-right">Saldo Awal</th>
                                        <th className="px-3 py-2.5 text-right">Rekening Masuk</th>
                                        <th className="px-3 py-2.5 text-right">Rekening Keluar</th>
                                        <th className="px-3 py-2.5 text-right">Saldo Akhir</th>
                                        <th className="px-3 py-2.5 text-right">Aksi</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    {daftar_bank.map((bank) => (
                                        <tr key={bank.rekening_bank_id} className="border-border hover:bg-surface-subtle border-b">
                                            <td className="px-3 py-3">
                                                <p className="text-foreground font-semibold">
                                                    {bank.bank}
                                                    {!bank.aktif && <span className="text-muted-foreground ml-1 text-xs font-normal">(Nonaktif)</span>}
                                                </p>
                                                <p className="text-muted-foreground text-xs">
                                                    {bank.no_rekening} - {bank.atas_nama}
                                                </p>
                                                <p className="text-muted-foreground mt-0.5 text-[11px]">
                                                    {bank.sudah_atur_saldo_awal && bank.tanggal_mulai
                                                        ? `Cut-off saldo awal: ${bank.tanggal_mulai}`
                                                        : 'Saldo awal belum diatur (default Rp 0)'}
                                                    {bank.jumlah_draft > 0 ? ` | ${bank.jumlah_draft} draf` : ''}
                                                </p>
                                            </td>
                                            <td className="text-muted-foreground px-3 py-3 text-xs">{bank.jenis_dana ?? 'Umum'}</td>
                                            <td className="px-3 py-3 text-right font-medium tabular-nums">{formatRupiah(bank.saldo_awal)}</td>
                                            <td className="text-success px-3 py-3 text-right font-medium tabular-nums">
                                                {formatRupiah(bank.total_masuk)}
                                            </td>
                                            <td className="text-destructive px-3 py-3 text-right font-medium tabular-nums">
                                                {formatRupiah(bank.total_keluar)}
                                            </td>
                                            <td className="px-3 py-3 text-right tabular-nums">
                                                <div className="inline-flex items-center justify-end gap-1.5">
                                                    {bank.saldo_akhir < 0 && (
                                                        <AlertTriangle className="text-destructive h-4 w-4 shrink-0" aria-hidden="true" />
                                                    )}
                                                    <span
                                                        className={cn(
                                                            'font-semibold',
                                                            bank.saldo_akhir < 0 ? 'text-destructive' : 'text-foreground',
                                                        )}
                                                    >
                                                        {formatRupiah(bank.saldo_akhir)}
                                                    </span>
                                                </div>
                                                {bank.saldo_akhir < 0 && (
                                                    <p className="text-destructive text-[11px]">Saldo negatif, periksa setoran masuk</p>
                                                )}
                                            </td>
                                            <td className="px-3 py-3 text-right">
                                                <div className="inline-flex items-center justify-end gap-1.5">
                                                    {hak_akses.kelola && (
                                                        <Button
                                                            type="button"
                                                            variant="ghost"
                                                            size="sm"
                                                            className="h-8 text-xs"
                                                            onClick={() => {
                                                                setBankSaldoAwalTerpilih(bank);
                                                                setDialogSaldoAwal(true);
                                                            }}
                                                        >
                                                            Saldo Awal
                                                        </Button>
                                                    )}
                                                    <Button asChild variant="outline" size="sm" className="h-8 gap-1 text-xs">
                                                        <Link
                                                            href={`${route('pkp.keuangan.rekap-rekening.buku-mutasi', bank.rekening_bank_id)}?tanggal_awal=${tanggalAwal}&tanggal_akhir=${tanggalAkhir}`}
                                                        >
                                                            <BookOpen className="h-3.5 w-3.5" aria-hidden="true" />
                                                            <span>Buku Mutasi</span>
                                                        </Link>
                                                    </Button>
                                                </div>
                                            </td>
                                        </tr>
                                    ))}
                                </tbody>
                                <tfoot>
                                    <tr className="bg-surface-subtle font-semibold">
                                        <td colSpan={2} className="px-3 py-3 text-left">
                                            TOTAL SELURUH BANK
                                        </td>
                                        <td className="px-3 py-3 text-right tabular-nums">{formatRupiah(grand_total.saldo_awal)}</td>
                                        <td className="text-success px-3 py-3 text-right tabular-nums">{formatRupiah(grand_total.total_masuk)}</td>
                                        <td className="text-destructive px-3 py-3 text-right tabular-nums">
                                            {formatRupiah(grand_total.total_keluar)}
                                        </td>
                                        <td className="px-3 py-3 text-right tabular-nums">{formatRupiah(grand_total.saldo_akhir)}</td>
                                        <td className="px-3 py-3" />
                                    </tr>
                                </tfoot>
                            </table>
                        </div>
                    )}
                </section>

                {/* Riwayat Transaksi Rekening */}
                <section className="bg-card border-border rounded-2xl border p-5 shadow-sm">
                    <div className="mb-3 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                        <div>
                            <h2 className="text-foreground text-base font-semibold">Riwayat Transaksi Rekening</h2>
                            <p className="text-muted-foreground text-xs">
                                Menampilkan transaksi pada rentang tanggal filter ({transaksiTampil.length} baris).
                            </p>
                        </div>

                        {hak_akses.kelola && pilihanFinalIds.length > 0 && (
                            <Button type="button" disabled={sedangProses} className="h-9 gap-1.5" onClick={finalkanMassal}>
                                <CheckCircle2 className="h-4 w-4" aria-hidden="true" />
                                <span>Finalkan Terpilih ({pilihanFinalIds.length})</span>
                            </Button>
                        )}
                    </div>

                    <Tabs
                        value={tabAktif}
                        onValueChange={(v) => {
                            const nextTab = v as 'semua' | 'masuk' | 'keluar' | 'draft';
                            setTabAktif(nextTab);
                        }}
                    >
                        <TabsList>
                            <TabsTrigger value="semua">Semua ({transaksi.length})</TabsTrigger>
                            <TabsTrigger value="masuk">
                                Rekening Masuk ({transaksi.filter((t) => t.arah === 'masuk').length})
                            </TabsTrigger>
                            <TabsTrigger value="keluar">
                                Rekening Keluar ({transaksi.filter((t) => t.arah === 'keluar').length})
                            </TabsTrigger>
                            <TabsTrigger value="draft">
                                Draf Menunggu Final ({transaksi.filter((t) => t.status === 'draft').length})
                            </TabsTrigger>
                        </TabsList>
                    </Tabs>

                    {transaksiTampil.length === 0 ? (
                        <div className="pt-4">
                            <EmptyState
                                title="Belum ada transaksi rekening pada filter ini"
                                description="Gunakan tombol Rekening Masuk atau Rekening Keluar di atas untuk mulai mencatat mutasi bank."
                            />
                        </div>
                    ) : (
                        <div className="mt-4 overflow-x-auto">
                            <table className="w-full min-w-[920px] border-collapse text-sm">
                                <thead>
                                    <tr className="border-border text-muted-foreground border-b text-[11px] font-semibold uppercase tracking-wider">
                                        {hak_akses.kelola && (
                                            <th className="w-9 px-2 py-2.5 text-center">
                                                <Checkbox
                                                    aria-label="Pilih semua draf"
                                                    checked={
                                                        daftarDraftTampil.length > 0 &&
                                                        daftarDraftTampil.every((d) => pilihanFinalIds.includes(d.id))
                                                    }
                                                    onCheckedChange={(c) => togglePilihSemuaDraft(c === true)}
                                                />
                                            </th>
                                        )}
                                        <th className="px-3 py-2.5 text-left">Tanggal &amp; Nomor</th>
                                        <th className="px-3 py-2.5 text-left">Rekening Bank</th>
                                        <th className="px-3 py-2.5 text-left">Arah &amp; Kategori</th>
                                        <th className="px-3 py-2.5 text-left">Keterangan &amp; Berita Acara</th>
                                        <th className="px-3 py-2.5 text-right">Nominal</th>
                                        <th className="px-3 py-2.5 text-left">Status</th>
                                        <th className="px-3 py-2.5 text-right">Aksi</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    {transaksiTampil.map((trx) => {
                                        const bolehBatalkanBaris =
                                            (trx.status === 'draft' && hak_akses.kelola) ||
                                            (trx.status === 'final' && hak_akses.batal_final);
                                        const bolehUbahDraft =
                                            hak_akses.kelola &&
                                            trx.status === 'draft' &&
                                            !(trx.arah === 'masuk' && trx.sumber_masuk === 'pindah_buku');

                                        return (
                                            <tr key={trx.id} className="border-border hover:bg-surface-subtle border-b align-top">
                                                {hak_akses.kelola && (
                                                    <td className="px-2 py-3 text-center">
                                                        {trx.status === 'draft' ? (
                                                            <Checkbox
                                                                aria-label={`Pilih transaksi draf ${trx.id}`}
                                                                checked={pilihanFinalIds.includes(trx.id)}
                                                                onCheckedChange={(c) => togglePilihDraft(trx.id, c === true)}
                                                            />
                                                        ) : null}
                                                    </td>
                                                )}
                                                <td className="px-3 py-3 whitespace-nowrap">
                                                    <p className="text-foreground font-medium">{trx.tanggal_tampil}</p>
                                                    <p className="text-muted-foreground text-xs">{trx.nomor ?? 'Belum bernomor (Draf)'}</p>
                                                    {trx.no_referensi && (
                                                        <p className="text-muted-foreground text-[11px]">Ref: {trx.no_referensi}</p>
                                                    )}
                                                </td>
                                                <td className="px-3 py-3">
                                                    <p className="text-foreground font-medium">{trx.rekening_label}</p>
                                                    {trx.pasangan_bank_label && (
                                                        <p className="text-muted-foreground text-xs">
                                                            {trx.arah === 'keluar' ? 'Ke: ' : 'Dari: '}
                                                            {trx.pasangan_bank_label}
                                                        </p>
                                                    )}
                                                </td>
                                                <td className="px-3 py-3">
                                                    <span
                                                        className={cn(
                                                            'inline-flex items-center gap-1 rounded-md px-2 py-0.5 text-xs font-medium',
                                                            trx.arah === 'masuk'
                                                                ? 'bg-success-soft text-success'
                                                                : 'bg-danger-soft text-destructive',
                                                        )}
                                                    >
                                                        {trx.arah === 'masuk' ? (
                                                            <ArrowDownLeft className="h-3 w-3" aria-hidden="true" />
                                                        ) : (
                                                            <ArrowUpRight className="h-3 w-3" aria-hidden="true" />
                                                        )}
                                                        {trx.arah === 'masuk' ? 'Rekening Masuk' : 'Rekening Keluar'}
                                                    </span>
                                                    <p className="text-muted-foreground mt-1 text-xs">{trx.kategori_label}</p>
                                                </td>
                                                <td className="px-3 py-3">
                                                    <p className="text-foreground">{trx.keterangan}</p>
                                                    {trx.alokasi_ba.length > 0 && (
                                                        <div className="mt-1 flex flex-wrap gap-1">
                                                            {trx.alokasi_ba.map((ba) => (
                                                                <span
                                                                    key={ba.berita_acara_penerimaan_id}
                                                                    className="bg-surface-subtle border-border text-muted-foreground rounded border px-1.5 py-0.5 text-[11px] tabular-nums"
                                                                >
                                                                    {ba.nomor}: {formatRupiah(ba.nominal_alokasi)}
                                                                </span>
                                                            ))}
                                                        </div>
                                                    )}
                                                    {trx.perlu_penyesuaian_ba && (
                                                        <p className="mt-1 inline-flex items-center gap-1 rounded bg-amber-50 px-2 py-0.5 text-[11px] font-medium text-amber-900">
                                                            <AlertTriangle className="h-3 w-3 shrink-0" aria-hidden="true" />
                                                            <span>BA Direvisi: {trx.catatan_penyesuaian_ba ?? 'Perlu penyesuaian'}</span>
                                                        </p>
                                                    )}
                                                    {trx.berkas_bukti && (
                                                        <div className="mt-1">
                                                            <a
                                                                href={route('pkp.keuangan.rekap-rekening.bukti', trx.id)}
                                                                className="text-primary inline-flex items-center gap-1 text-xs font-medium hover:underline"
                                                            >
                                                                <Download className="h-3 w-3" aria-hidden="true" />
                                                                <span>{trx.berkas_bukti.nama_asli}</span>
                                                            </a>
                                                        </div>
                                                    )}
                                                    {trx.status === 'batal' && trx.alasan_batal && (
                                                        <p className="text-destructive mt-1 text-xs">Alasan batal: {trx.alasan_batal}</p>
                                                    )}
                                                </td>
                                                <td className="px-3 py-3 text-right whitespace-nowrap tabular-nums">
                                                    <span
                                                        className={cn(
                                                            'font-semibold',
                                                            trx.status === 'batal'
                                                                ? 'text-muted-foreground line-through'
                                                                : trx.arah === 'masuk'
                                                                  ? 'text-success'
                                                                  : 'text-destructive',
                                                        )}
                                                    >
                                                        {formatRupiah(trx.nominal)}
                                                    </span>
                                                </td>
                                                <td className="px-3 py-3">
                                                    <StatusBadge
                                                        status={trx.status}
                                                        variant={trx.status === 'final' ? 'final' : trx.status === 'batal' ? 'dibatalkan' : 'draft'}
                                                        label={trx.status === 'final' ? 'Final' : trx.status === 'batal' ? 'Dibatalkan' : 'Draf'}
                                                    />
                                                </td>
                                                <td className="px-3 py-3 text-right">
                                                    <div className="inline-flex flex-wrap items-center justify-end gap-1">
                                                        {hak_akses.kelola && trx.status === 'draft' && (
                                                            <Button
                                                                type="button"
                                                                size="sm"
                                                                disabled={sedangProses}
                                                                className="h-8 gap-1 px-2.5 text-xs"
                                                                onClick={() => finalkanSatu(trx)}
                                                            >
                                                                <CheckCircle2 className="h-3.5 w-3.5" aria-hidden="true" />
                                                                <span>Finalkan</span>
                                                            </Button>
                                                        )}
                                                        {bolehUbahDraft && (
                                                            <Button
                                                                type="button"
                                                                variant="outline"
                                                                size="sm"
                                                                className="h-8 gap-1 px-2.5 text-xs"
                                                                onClick={() => {
                                                                    if (trx.arah === 'masuk') {
                                                                        setTransaksiEditMasuk(trx);
                                                                        setDialogMasuk(true);
                                                                    } else {
                                                                        setTransaksiEditKeluar(trx);
                                                                        setDialogKeluar(true);
                                                                    }
                                                                }}
                                                            >
                                                                <Pencil className="h-3.5 w-3.5" aria-hidden="true" />
                                                                <span>Ubah</span>
                                                            </Button>
                                                        )}
                                                        {bolehBatalkanBaris && (
                                                            <Button
                                                                type="button"
                                                                variant="outline"
                                                                size="sm"
                                                                className="text-destructive h-8 gap-1 px-2.5 text-xs"
                                                                onClick={() => {
                                                                    setTargetBatal(trx);
                                                                    setAlasanBatal('');
                                                                }}
                                                            >
                                                                <XCircle className="h-3.5 w-3.5" aria-hidden="true" />
                                                                <span>Batalkan</span>
                                                            </Button>
                                                        )}
                                                    </div>
                                                </td>
                                            </tr>
                                        );
                                    })}
                                </tbody>
                            </table>
                        </div>
                    )}
                </section>
            </div>

            <SaldoAwalDialog
                open={dialogSaldoAwal}
                onOpenChange={setDialogSaldoAwal}
                daftarBank={daftar_bank}
                bankAwal={bankSaldoAwalTerpilih}
            />

            <FormRekeningMasukDialog
                open={dialogMasuk}
                onOpenChange={setDialogMasuk}
                rekeningOpsi={rekening_opsi}
                baTersedia={ba_tersedia}
                kategoriNonBa={kategori_masuk_non_ba}
                transaksiEdit={transaksiEditMasuk}
            />

            <FormRekeningKeluarDialog
                open={dialogKeluar}
                onOpenChange={setDialogKeluar}
                rekeningOpsi={rekening_opsi}
                daftarBankRingkasan={daftar_bank}
                kategoriKeluar={kategori_keluar}
                transaksiEdit={transaksiEditKeluar}
            />

            <AlertDialog open={Boolean(targetBatal)} onOpenChange={(o) => !o && setTargetBatal(null)}>
                <AlertDialogContent>
                    <AlertDialogHeader>
                        <AlertDialogTitle>Batalkan Transaksi Rekening?</AlertDialogTitle>
                        <AlertDialogDescription>
                            Transaksi {targetBatal?.nomor || (targetBatal ? `Draf #${targetBatal.id}` : '')} akan ditandai batal tanpa dihapus
                            permanen dan saldo bank akan menyesuaikan otomatis.
                        </AlertDialogDescription>
                    </AlertDialogHeader>
                    <div className="space-y-1.5 py-2">
                        <Label htmlFor="alasan-batal-rekening" className="text-xs">
                            Alasan Pembatalan (minimal 5 karakter)
                        </Label>
                        <Input
                            id="alasan-batal-rekening"
                            value={alasanBatal}
                            onChange={(e) => setAlasanBatal(e.target.value)}
                            placeholder="Contoh: Koreksi nominal atau salah pilih rekening tujuan"
                            className="h-9"
                        />
                    </div>
                    <AlertDialogFooter>
                        <AlertDialogCancel>Tutup</AlertDialogCancel>
                        <AlertDialogAction
                            disabled={sedangProses || alasanBatal.trim().length < 5}
                            onClick={kirimBatalkan}
                        >
                            {sedangProses ? 'Membatalkan...' : 'Konfirmasi Batalkan'}
                        </AlertDialogAction>
                    </AlertDialogFooter>
                </AlertDialogContent>
            </AlertDialog>
        </AppLayout>
    );
}
