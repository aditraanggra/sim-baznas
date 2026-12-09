import { EmptyState, InputCari, NominalRupiah, PageHeader, StatusBadge } from '@/components/app';
import { Button } from '@/components/ui/button';
import { BarComparisonChart, type ChartDatum } from '@/components/ui/chart';
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';
import { DataTable, type DataTableColumn } from '@/components/ui/table';
import { useDebouncedValue } from '@/hooks/use-debounce';
import AppLayout from '@/layouts/app-layout';
import { formatAngka, formatOrang, formatRupiah } from '@/lib/format';
import { type BreadcrumbItem, type SharedData } from '@/types';
import { Head, Link, router, usePage } from '@inertiajs/react';
import { CheckSquare, HandHeart, Inbox, MapPin, Plus, Users, Wallet } from 'lucide-react';
import * as React from 'react';

const breadcrumbs: BreadcrumbItem[] = [{ title: 'Pendistribusian', href: '/distribusi' }];

interface PermohonanRingkas {
    id: number;
    nomor: string;
    tanggal: string | null;
    penerima_manfaat: string | null;
    pemohon_nama: string | null;
    jumlah_pm: number;
    program: string | null;
    kegiatan: string | null;
    sumber_dana: string | null;
    nominal_diajukan: number | null;
    nominal_realisasi: number | null;
    status_kode: string;
    status_label: string;
    langkah_sekarang: number;
}

interface SaldoSumberRingkas {
    sumber_dana_id: number;
    kode: string;
    nama: string;
    sisa_saldo: number;
    saldo_tersedia: number;
}

interface RekapKecamatanRow {
    kecamatan_id: number | null;
    nama: string;
    jumlah_penyaluran: number;
    jumlah_pm: number;
    total_nominal: number;
}

interface RekapDesaRow {
    desa_id: number | null;
    kecamatan_id: number | null;
    nama_desa: string;
    nama_kecamatan: string;
    jumlah_penyaluran: number;
    jumlah_pm: number;
    total_nominal: number;
}

interface Props {
    tahun_aktif?: number;
    daftar_tahun?: number[];
    ringkasan: {
        total_dicairkan_tahun: number;
        jumlah_penyaluran_tahun: number;
        jumlah_pm_tahun: number;
        permohonan_aktif: number;
        penerima_terverifikasi: number;
    };
    bisa_lihat_saldo_dana?: boolean;
    saldo_sumber_dana?: SaldoSumberRingkas[];
    ringkasan_saldo?: { sisa_saldo: number; saldo_tersedia: number } | null;
    rekap_kecamatan?: RekapKecamatanRow[];
    rekap_desa?: RekapDesaRow[];
    grafik_program: ChartDatum[];
    grafik_asnaf: ChartDatum[];
    permohonan_terbaru: PermohonanRingkas[];
}

export default function DasborPendistribusian({
    tahun_aktif = new Date().getFullYear(),
    daftar_tahun = [new Date().getFullYear()],
    ringkasan = {
        total_dicairkan_tahun: 0,
        jumlah_penyaluran_tahun: 0,
        jumlah_pm_tahun: 0,
        permohonan_aktif: 0,
        penerima_terverifikasi: 0,
    },
    bisa_lihat_saldo_dana = false,
    saldo_sumber_dana = [],
    ringkasan_saldo = null,
    rekap_kecamatan = [],
    rekap_desa = [],
    grafik_program = [],
    grafik_asnaf = [],
    permohonan_terbaru = [],
}: Props) {
    const { props: sharedProps } = usePage<SharedData>();
    const peranUser = sharedProps.auth.user?.peran ?? [];
    const bisaKelolaSaldo = peranUser.some((p) => p === 'kabag_pendis_pendag' || p === 'admin');
    const disposisiSayaCount = sharedProps.disposisi_saya_count ?? 0;

    const [tabWilayah, setTabWilayah] = React.useState<'kecamatan' | 'desa'>('kecamatan');
    const [filterKecamatanId, setFilterKecamatanId] = React.useState<string>('semua');
    const [cariDesa, setCariDesa] = React.useState('');
    const cariDesaDebounced = useDebouncedValue(cariDesa, 200);

    const gantiTahun = (tahunStr: string) => {
        router.get(route('distribusi.index'), { tahun: tahunStr }, { preserveState: true });
    };

    const pilihKecamatanKeDesa = (kecamatanId: number | null) => {
        setFilterKecamatanId(kecamatanId ? String(kecamatanId) : 'semua');
        setTabWilayah('desa');
    };

    const desaTersaring = React.useMemo(() => {
        const q = cariDesaDebounced.trim().toLowerCase();
        return rekap_desa.filter((d) => {
            if (filterKecamatanId !== 'semua' && String(d.kecamatan_id ?? '') !== filterKecamatanId) {
                return false;
            }
            if (q && !d.nama_desa.toLowerCase().includes(q) && !d.nama_kecamatan.toLowerCase().includes(q)) {
                return false;
            }
            return true;
        });
    }, [rekap_desa, filterKecamatanId, cariDesaDebounced]);

    const kolomKecamatan: DataTableColumn<RekapKecamatanRow>[] = [
        {
            id: 'kecamatan',
            header: 'Kecamatan',
            cell: (r) => (
                <button
                    type="button"
                    onClick={() => pilihKecamatanKeDesa(r.kecamatan_id)}
                    className="text-primary text-left font-medium hover:underline"
                >
                    {r.nama}
                </button>
            ),
        },
        {
            id: 'penyaluran',
            header: 'Jumlah Penyaluran',
            align: 'right',
            cell: (r) => <span className="font-semibold tabular-nums">{formatAngka(r.jumlah_penyaluran)}</span>,
        },
        {
            id: 'pm',
            header: 'Penerima Manfaat',
            align: 'right',
            cell: (r) => <span className="whitespace-nowrap tabular-nums">{formatOrang(r.jumlah_pm)}</span>,
        },
        {
            id: 'nominal',
            header: 'Total Realisasi',
            align: 'right',
            cell: (r) => <span className="font-semibold whitespace-nowrap tabular-nums">{formatRupiah(r.total_nominal)}</span>,
        },
    ];

    const kolomDesa: DataTableColumn<RekapDesaRow>[] = [
        {
            id: 'desa',
            header: 'Desa / Kelurahan',
            cell: (r) => <span className="text-foreground font-medium">{r.nama_desa}</span>,
        },
        {
            id: 'kecamatan',
            header: 'Kecamatan',
            cell: (r) => <span className="text-muted-foreground">{r.nama_kecamatan}</span>,
        },
        {
            id: 'penyaluran',
            header: 'Jumlah Penyaluran',
            align: 'right',
            cell: (r) => <span className="font-semibold tabular-nums">{formatAngka(r.jumlah_penyaluran)}</span>,
        },
        {
            id: 'pm',
            header: 'Penerima Manfaat',
            align: 'right',
            cell: (r) => <span className="whitespace-nowrap tabular-nums">{formatOrang(r.jumlah_pm)}</span>,
        },
        {
            id: 'nominal',
            header: 'Total Realisasi',
            align: 'right',
            cell: (r) => <span className="font-semibold whitespace-nowrap tabular-nums">{formatRupiah(r.total_nominal)}</span>,
        },
    ];

    return (
        <AppLayout breadcrumbs={breadcrumbs}>
            <Head title="Dasbor Pendistribusian & Pendayagunaan" />

            <div className="mx-auto flex w-full max-w-[1440px] flex-1 flex-col gap-5 p-4 sm:p-6">
                <PageHeader
                    title="Dasbor Pendistribusian & Pendayagunaan"
                    description={`Pantau antrean disposisi permohonan, sisa saldo per sumber dana, dan realisasi penyaluran tahun ${tahun_aktif}.`}
                    breadcrumbs={breadcrumbs}
                    actions={
                        <div className="flex flex-wrap items-center gap-2">
                            <Select value={String(tahun_aktif)} onValueChange={gantiTahun}>
                                <SelectTrigger className="h-9 w-28" aria-label="Pilih Tahun Kinerja">
                                    <SelectValue />
                                </SelectTrigger>
                                <SelectContent>
                                    {daftar_tahun.map((thn) => (
                                        <SelectItem key={thn} value={String(thn)}>
                                            Tahun {thn}
                                        </SelectItem>
                                    ))}
                                </SelectContent>
                            </Select>
                            {bisa_lihat_saldo_dana && (
                                <Button asChild variant="outline" className="h-9 gap-1.5">
                                    <Link href={route('distribusi.saldo-dana.index')}>
                                        <Wallet className="h-4 w-4" aria-hidden="true" />
                                        <span>Saldo Dana</span>
                                    </Link>
                                </Button>
                            )}
                            <Button asChild variant="outline" className="h-9 gap-1.5">
                                <Link href={route('distribusi.disposisi-saya')}>
                                    <Inbox className="h-4 w-4" aria-hidden="true" />
                                    <span>Disposisi Saya</span>
                                    {disposisiSayaCount > 0 && (
                                        <span className="bg-destructive text-destructive-foreground rounded-full px-1.5 py-0.5 text-[11px] leading-none font-semibold tabular-nums">
                                            {disposisiSayaCount > 99 ? '99+' : disposisiSayaCount}
                                        </span>
                                    )}
                                </Link>
                            </Button>
                            <Button asChild className="h-9 gap-1.5">
                                <Link href={route('distribusi.permohonan.create')}>
                                    <Plus className="h-4 w-4" aria-hidden="true" />
                                    <span>Ajukan Permohonan</span>
                                </Link>
                            </Button>
                        </div>
                    }
                />

                <div className={bisa_lihat_saldo_dana ? 'grid gap-4 sm:grid-cols-2 xl:grid-cols-4' : 'grid gap-4 sm:grid-cols-3'}>
                    <div className="bg-card border-border min-w-0 rounded-2xl border p-4">
                        <div className="flex items-center justify-between">
                            <span className="text-muted-foreground text-xs font-medium">Realisasi Tahun {tahun_aktif}</span>
                            <HandHeart className="text-primary h-4 w-4" aria-hidden="true" />
                        </div>
                        <div className="text-foreground mt-2">
                            <NominalRupiah nilai={ringkasan.total_dicairkan_tahun} />
                        </div>
                        <p className="text-muted-foreground mt-1 text-xs">
                            Dari {formatAngka(ringkasan.jumlah_penyaluran_tahun)} penyaluran dicairkan
                        </p>
                    </div>

                    <div className="bg-card border-border min-w-0 rounded-2xl border p-4">
                        <div className="flex items-center justify-between">
                            <span className="text-muted-foreground text-xs font-medium">Penerima Manfaat ({tahun_aktif})</span>
                            <Users className="text-success h-4 w-4" aria-hidden="true" />
                        </div>
                        <p className="text-foreground mt-2 text-2xl font-semibold tabular-nums">
                            {formatAngka(ringkasan.jumlah_pm_tahun)}
                            <span className="text-muted-foreground ml-1.5 text-sm font-medium">orang</span>
                        </p>
                        <p className="text-muted-foreground mt-1 text-xs">Total penerima manfaat yang menerima bantuan tahun ini</p>
                    </div>

                    <div className="bg-card border-border min-w-0 rounded-2xl border p-4">
                        <div className="flex items-center justify-between">
                            <span className="text-muted-foreground text-xs font-medium">Permohonan Aktif</span>
                            <CheckSquare className="text-warning h-4 w-4" aria-hidden="true" />
                        </div>
                        <p className="text-foreground mt-2 text-2xl font-semibold tabular-nums">
                            {formatAngka(ringkasan.permohonan_aktif)}
                        </p>
                        <p className="text-muted-foreground mt-1 text-xs">Sedang berjalan dalam alur disposisi</p>
                    </div>

                    {bisa_lihat_saldo_dana && ringkasan_saldo && (
                        <div className="bg-card border-border min-w-0 rounded-2xl border p-4">
                            <div className="flex items-center justify-between">
                                <span className="text-muted-foreground text-xs font-medium">Sisa Saldo Dana</span>
                                <Wallet className="text-muted-foreground h-4 w-4" aria-hidden="true" />
                            </div>
                            <div className="text-foreground mt-2">
                                <NominalRupiah nilai={ringkasan_saldo.sisa_saldo ?? ringkasan_saldo.saldo_tersedia} />
                            </div>
                            <p className="text-muted-foreground mt-1 text-xs">
                                {formatOrang(ringkasan.penerima_terverifikasi)} terverifikasi
                            </p>
                        </div>
                    )}
                </div>

                {bisa_lihat_saldo_dana && saldo_sumber_dana.length > 0 && (
                    <section className="bg-card border-border rounded-2xl border p-5">
                        <div className="mb-3 flex flex-wrap items-center justify-between gap-2">
                            <div>
                                <h2 className="text-foreground text-base font-semibold">Sisa Saldo per Sumber Dana</h2>
                                <p className="text-muted-foreground text-xs">
                                    Tersinkronisasi otomatis dari Bidang Pengumpulan dikurangi penyaluran dicairkan.
                                </p>
                            </div>
                            <Link href={route('distribusi.saldo-dana.index')} className="text-primary text-xs font-medium hover:underline">
                                {bisaKelolaSaldo ? 'Kelola & Lihat Rincian' : 'Lihat Rincian'}
                            </Link>
                        </div>
                        <div className="grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
                            {saldo_sumber_dana.map((s) => {
                                const sisa = s.sisa_saldo ?? s.saldo_tersedia;
                                return (
                                    <div key={s.sumber_dana_id} className="border-border bg-surface-subtle min-w-0 rounded-xl border p-3">
                                        <p className="text-muted-foreground truncate text-xs">{s.nama}</p>
                                        <div className="mt-1">
                                            <NominalRupiah nilai={sisa} varian="subkartu" className={sisa < 0 ? 'text-destructive' : 'text-foreground'} />
                                        </div>
                                    </div>
                                );
                            })}
                        </div>
                    </section>
                )}

                <section className="bg-card border-border space-y-4 rounded-2xl border p-5">
                    <div className="flex flex-wrap items-center justify-between gap-3">
                        <div className="flex items-center gap-2">
                            <MapPin className="text-primary h-4 w-4" aria-hidden="true" />
                            <div>
                                <h2 className="text-foreground text-base font-semibold">Penyaluran per Wilayah (Tahun {tahun_aktif})</h2>
                                <p className="text-muted-foreground text-xs">
                                    Rekap jumlah penyaluran, penerima manfaat, dan nominal dicairkan per kecamatan dan desa.
                                </p>
                            </div>
                        </div>

                        <div className="flex gap-2">
                            <Button
                                type="button"
                                size="sm"
                                variant={tabWilayah === 'kecamatan' ? 'default' : 'outline'}
                                onClick={() => setTabWilayah('kecamatan')}
                            >
                                Per Kecamatan ({rekap_kecamatan.length})
                            </Button>
                            <Button
                                type="button"
                                size="sm"
                                variant={tabWilayah === 'desa' ? 'default' : 'outline'}
                                onClick={() => setTabWilayah('desa')}
                            >
                                Per Desa ({rekap_desa.length})
                            </Button>
                        </div>
                    </div>

                    {tabWilayah === 'kecamatan' ? (
                        rekap_kecamatan.length === 0 ? (
                            <EmptyState
                                title={`Belum Ada Penyaluran Tahun ${tahun_aktif}`}
                                description="Rekap wilayah tampil setelah ada permohonan yang dicairkan pada tahun tersebut."
                            />
                        ) : (
                            <DataTable data={rekap_kecamatan} columns={kolomKecamatan} keyExtractor={(r) => r.kecamatan_id ?? r.nama} />
                        )
                    ) : (
                        <div className="space-y-3">
                            <div className="grid gap-3 sm:grid-cols-3">
                                <InputCari
                                    containerClassName="sm:col-span-2"
                                    value={cariDesa}
                                    onChange={setCariDesa}
                                    placeholder="Cari nama desa atau kecamatan..."
                                />
                                <Select value={filterKecamatanId} onValueChange={setFilterKecamatanId}>
                                    <SelectTrigger className="h-9">
                                        <SelectValue placeholder="Semua Kecamatan" />
                                    </SelectTrigger>
                                    <SelectContent>
                                        <SelectItem value="semua">Semua Kecamatan</SelectItem>
                                        {rekap_kecamatan
                                            .filter((k) => k.kecamatan_id !== null)
                                            .map((k) => (
                                                <SelectItem key={String(k.kecamatan_id)} value={String(k.kecamatan_id)}>
                                                    {k.nama}
                                                </SelectItem>
                                            ))}
                                    </SelectContent>
                                </Select>
                            </div>

                            {desaTersaring.length === 0 ? (
                                <EmptyState
                                    title="Tidak Ada Data Desa"
                                    description="Ubah filter kecamatan atau pilih tahun lain untuk melihat penyaluran per desa."
                                />
                            ) : (
                                <DataTable data={desaTersaring} columns={kolomDesa} keyExtractor={(r) => `${r.kecamatan_id ?? 0}-${r.desa_id ?? r.nama_desa}`} />
                            )}
                        </div>
                    )}
                </section>

                <div className="grid gap-5 lg:grid-cols-2">
                    <section className="bg-card border-border rounded-2xl border p-5">
                        <div className="mb-3 flex items-center justify-between">
                            <h2 className="text-foreground text-base font-semibold">Realisasi per Program ({tahun_aktif})</h2>
                            <Link href={route('distribusi.laporan.index')} className="text-primary text-xs font-medium hover:underline">
                                Lihat Laporan
                            </Link>
                        </div>
                        {grafik_program.length === 0 ? (
                            <EmptyState title={`Belum Ada Realisasi Tahun ${tahun_aktif}`} description="Grafik terisi setelah ada permohonan yang dicairkan." />
                        ) : (
                            <BarComparisonChart title="Realisasi per Program" data={grafik_program} isCurrency height={220} />
                        )}
                    </section>

                    <section className="bg-card border-border rounded-2xl border p-5">
                        <div className="mb-3 flex items-center justify-between">
                            <h2 className="text-foreground text-base font-semibold">Realisasi per Asnaf ({tahun_aktif})</h2>
                            <span className="text-muted-foreground text-xs">Tahun berjalan / terpilih</span>
                        </div>
                        {grafik_asnaf.length === 0 ? (
                            <EmptyState title="Belum Ada Data Asnaf" description="Realisasi dana Zakat per asnaf akan muncul di sini." />
                        ) : (
                            <BarComparisonChart title="Realisasi per Asnaf" data={grafik_asnaf} isCurrency height={220} />
                        )}
                    </section>
                </div>

                <section className="bg-card border-border rounded-2xl border p-5">
                    <div className="mb-4 flex items-center justify-between">
                        <h2 className="text-foreground text-base font-semibold">Permohonan Bantuan Terbaru ({tahun_aktif})</h2>
                        <Link href={route('distribusi.permohonan.index')} className="text-primary text-xs font-medium hover:underline">
                            Semua Permohonan
                        </Link>
                    </div>
                    {permohonan_terbaru.length === 0 ? (
                        <EmptyState title="Belum Ada Permohonan" description={`Tidak ada catatan permohonan untuk tahun ${tahun_aktif}.`} />
                    ) : (
                        <div className="divide-border divide-y">
                            {permohonan_terbaru.map((item) => (
                                <div key={item.id} className="flex flex-wrap items-center justify-between gap-3 py-3 text-sm">
                                    <div>
                                        <Link href={route('distribusi.permohonan.show', item.id)} className="text-primary font-medium hover:underline">
                                            {item.nomor}
                                        </Link>
                                        <p className="text-muted-foreground text-xs">
                                            {item.pemohon_nama ?? item.penerima_manfaat ?? '-'} ({formatOrang(item.jumlah_pm)}) · {item.program ?? '-'}
                                            {item.sumber_dana ? ` · ${item.sumber_dana}` : ''}
                                        </p>
                                    </div>
                                    <div className="flex items-center gap-3">
                                        <span className="text-foreground font-semibold tabular-nums">
                                            {item.nominal_realisasi
                                                ? formatRupiah(item.nominal_realisasi)
                                                : item.nominal_diajukan
                                                  ? formatRupiah(item.nominal_diajukan)
                                                  : '-'}
                                        </span>
                                        <StatusBadge status={item.status_kode} label={item.status_label} />
                                    </div>
                                </div>
                            ))}
                        </div>
                    )}
                </section>
            </div>
        </AppLayout>
    );
}
