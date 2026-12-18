import { EmptyState, PageHeader, StatusBadge } from '@/components/app';
import { Button } from '@/components/ui/button';
import { DatePicker } from '@/components/ui/calendar';
import { Checkbox } from '@/components/ui/checkbox';
import { Label } from '@/components/ui/label';
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';
import AppLayout from '@/layouts/app-layout';
import { formatRupiah } from '@/lib/format';
import { cn } from '@/lib/utils';
import { type BreadcrumbItem } from '@/types';
import { Head, Link, router } from '@inertiajs/react';
import { AlertTriangle, ArrowLeft, Download, FileSpreadsheet, FileText } from 'lucide-react';
import * as React from 'react';

interface MutasiBaris {
    id: number;
    uuid: string;
    nomor: string | null;
    tanggal: string;
    tanggal_tampil: string;
    arah: 'masuk' | 'keluar';
    kategori_label: string;
    nominal: number;
    masuk: number;
    keluar: number;
    saldo_berjalan: number | null;
    no_referensi: string | null;
    keterangan: string;
    status: 'draft' | 'final' | 'batal';
    perlu_penyesuaian_ba: boolean;
    catatan_penyesuaian_ba: string | null;
    pasangan_bank: string | null;
    berkas_bukti: { id: number; nama_asli: string } | null;
    daftar_ba: { berita_acara_penerimaan_id: number; nomor: string; nominal_alokasi: number }[];
}

interface Props {
    rekening: {
        id: number;
        bank: string;
        no_rekening: string;
        atas_nama: string;
        jenis_dana: string | null;
        aktif: boolean;
        sudah_atur_saldo_awal: boolean;
        tanggal_mulai: string | null;
        saldo_awal_cutoff: number;
        belum_mulai: boolean;
    };
    tanggal_awal: string;
    tanggal_akhir: string;
    saldo_awal: number;
    total_masuk: number;
    total_keluar: number;
    saldo_akhir: number;
    mutasi: MutasiBaris[];
    sertakan_draft: boolean;
    rekening_list: { id: number; bank: string; no_rekening: string; atas_nama: string; aktif: boolean }[];
}

export default function BukuMutasiBankPage({
    rekening,
    tanggal_awal,
    tanggal_akhir,
    saldo_awal,
    total_masuk,
    total_keluar,
    saldo_akhir,
    mutasi,
    sertakan_draft,
    rekening_list,
}: Props) {
    const breadcrumbs: BreadcrumbItem[] = [
        { title: 'Perencanaan, Keuangan & Pelaporan', href: '/pkp' },
        { title: 'Rekap Transaksi Rekening', href: '/pkp/keuangan/rekap-rekening' },
        { title: `${rekening.bank} (${rekening.no_rekening})`, href: `/pkp/keuangan/rekap-rekening/bank/${rekening.id}` },
    ];

    const [awal, setAwal] = React.useState(tanggal_awal);
    const [akhir, setAkhir] = React.useState(tanggal_akhir);
    const [draft, setDraft] = React.useState(sertakan_draft);

    React.useEffect(() => {
        setAwal(tanggal_awal);
        setAkhir(tanggal_akhir);
        setDraft(sertakan_draft);
    }, [tanggal_awal, tanggal_akhir, sertakan_draft]);

    const muatUlang = (patch?: { bankId?: number; tglAwal?: string; tglAkhir?: string; ikutDraft?: boolean }) => {
        const targetId = patch?.bankId ?? rekening.id;
        const a = patch?.tglAwal ?? awal;
        const k = patch?.tglAkhir ?? akhir;
        const d = patch?.ikutDraft ?? draft;

        router.get(
            route('pkp.keuangan.rekap-rekening.buku-mutasi', targetId),
            {
                tanggal_awal: a,
                tanggal_akhir: k,
                ...(d ? { sertakan_draft: 1 } : {}),
            },
            { preserveState: true, preserveScroll: true },
        );
    };

    const queryEkspor = `tanggal_awal=${encodeURIComponent(awal)}&tanggal_akhir=${encodeURIComponent(akhir)}&rekening_bank_id=${rekening.id}`;

    return (
        <AppLayout breadcrumbs={breadcrumbs}>
            <Head title={`Buku Mutasi ${rekening.bank} (${rekening.no_rekening})`} />

            <div className="mx-auto w-full max-w-[1440px] space-y-5 px-4 py-6 sm:px-6">
                <PageHeader
                    title={`Buku Mutasi: ${rekening.bank} (${rekening.no_rekening})`}
                    description={`Atas nama ${rekening.atas_nama}${rekening.jenis_dana ? ` | Dana ${rekening.jenis_dana}` : ''}`}
                    actions={
                        <div className="flex flex-wrap items-center gap-2">
                            <Button asChild variant="outline" className="h-9 gap-1.5">
                                <Link href={route('pkp.keuangan.rekap-rekening.index')}>
                                    <ArrowLeft className="h-4 w-4" aria-hidden="true" />
                                    <span>Kembali ke Rekap</span>
                                </Link>
                            </Button>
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

                {/* Filter */}
                <section className="bg-card border-border rounded-2xl border p-4 shadow-sm">
                    <div className="grid items-end gap-3 sm:grid-cols-2 lg:grid-cols-4">
                        <div className="space-y-1.5">
                            <Label htmlFor="bm-rekening" className="text-xs">
                                Pilih Rekening Bank
                            </Label>
                            <Select value={String(rekening.id)} onValueChange={(v) => muatUlang({ bankId: Number(v) })}>
                                <SelectTrigger id="bm-rekening" className="h-9">
                                    <SelectValue />
                                </SelectTrigger>
                                <SelectContent>
                                    {rekening_list.map((r) => (
                                        <SelectItem key={r.id} value={String(r.id)}>
                                            {r.bank} ({r.no_rekening})
                                        </SelectItem>
                                    ))}
                                </SelectContent>
                            </Select>
                        </div>

                        <div className="space-y-1.5">
                            <Label htmlFor="bm-awal" className="text-xs">
                                Tanggal Awal
                            </Label>
                            <DatePicker
                                id="bm-awal"
                                clearable={false}
                                value={awal}
                                onChange={(iso) => {
                                    if (iso) {
                                        setAwal(iso);
                                        muatUlang({ tglAwal: iso });
                                    }
                                }}
                            />
                        </div>

                        <div className="space-y-1.5">
                            <Label htmlFor="bm-akhir" className="text-xs">
                                Tanggal Akhir
                            </Label>
                            <DatePicker
                                id="bm-akhir"
                                clearable={false}
                                value={akhir}
                                onChange={(iso) => {
                                    if (iso) {
                                        setAkhir(iso);
                                        muatUlang({ tglAkhir: iso });
                                    }
                                }}
                            />
                        </div>

                        <div className="flex h-9 items-center gap-2">
                            <Checkbox
                                id="bm-draft"
                                checked={draft}
                                onCheckedChange={(c) => {
                                    const val = c === true;
                                    setDraft(val);
                                    muatUlang({ ikutDraft: val });
                                }}
                            />
                            <Label htmlFor="bm-draft" className="cursor-pointer text-xs font-normal">
                                Tampilkan transaksi berstatus Draf
                            </Label>
                        </div>
                    </div>
                </section>

                {/* 4 Kartu Ringkasan Bank */}
                <section className="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
                    <div className="bg-card border-border rounded-2xl border p-4 shadow-sm">
                        <p className="text-muted-foreground text-xs font-medium">Saldo Awal Periode</p>
                        <p className="text-foreground mt-1.5 text-2xl font-semibold tabular-nums">{formatRupiah(saldo_awal)}</p>
                    </div>
                    <div className="bg-card border-border rounded-2xl border p-4 shadow-sm">
                        <p className="text-muted-foreground text-xs font-medium">Total Rekening Masuk</p>
                        <p className="text-success mt-1.5 text-2xl font-semibold tabular-nums">{formatRupiah(total_masuk)}</p>
                    </div>
                    <div className="bg-card border-border rounded-2xl border p-4 shadow-sm">
                        <p className="text-muted-foreground text-xs font-medium">Total Rekening Keluar</p>
                        <p className="text-destructive mt-1.5 text-2xl font-semibold tabular-nums">{formatRupiah(total_keluar)}</p>
                    </div>
                    <div className="bg-card border-border rounded-2xl border p-4 shadow-sm">
                        <p className="text-muted-foreground text-xs font-medium">Saldo Akhir</p>
                        <p className={cn('mt-1.5 text-2xl font-semibold tabular-nums', saldo_akhir < 0 ? 'text-destructive' : 'text-foreground')}>
                            {formatRupiah(saldo_akhir)}
                        </p>
                    </div>
                </section>

                {/* Tabel Buku Mutasi */}
                <section className="bg-card border-border rounded-2xl border p-5 shadow-sm">
                    <h2 className="text-foreground mb-3 text-base font-semibold">Buku Mutasi &amp; Saldo Berjalan</h2>

                    <div className="overflow-x-auto">
                        <table className="w-full min-w-[820px] border-collapse text-sm">
                            <thead>
                                <tr className="border-border text-muted-foreground border-b text-[11px] font-semibold uppercase tracking-wider">
                                    <th className="px-3 py-2.5 text-left">Tanggal</th>
                                    <th className="px-3 py-2.5 text-left">Nomor &amp; Status</th>
                                    <th className="px-3 py-2.5 text-left">Kategori &amp; Keterangan</th>
                                    <th className="px-3 py-2.5 text-right">Rekening Masuk</th>
                                    <th className="px-3 py-2.5 text-right">Rekening Keluar</th>
                                    <th className="px-3 py-2.5 text-right">Saldo Berjalan</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr className="bg-surface-subtle border-border border-b font-medium">
                                    <td className="px-3 py-2.5">{awal}</td>
                                    <td className="px-3 py-2.5">-</td>
                                    <td className="px-3 py-2.5">Saldo Awal Periode</td>
                                    <td className="px-3 py-2.5 text-right">-</td>
                                    <td className="px-3 py-2.5 text-right">-</td>
                                    <td className="px-3 py-2.5 text-right font-semibold tabular-nums">{formatRupiah(saldo_awal)}</td>
                                </tr>
                                {mutasi.length === 0 ? (
                                    <tr>
                                        <td colSpan={6} className="px-3 py-8">
                                            <EmptyState
                                                title="Belum ada transaksi mutasi pada periode ini"
                                                description="Catat Rekening Masuk atau Rekening Keluar di halaman Rekap Transaksi Rekening."
                                            />
                                        </td>
                                    </tr>
                                ) : (
                                    mutasi.map((row) => (
                                        <tr key={row.id} className="border-border hover:bg-surface-subtle border-b align-top">
                                            <td className="px-3 py-3 whitespace-nowrap">{row.tanggal_tampil}</td>
                                            <td className="px-3 py-3">
                                                <p className="text-foreground font-medium">{row.nomor ?? `Draf #${row.id}`}</p>
                                                <div className="mt-1">
                                                    <StatusBadge
                                                        status={row.status}
                                                        variant={row.status === 'final' ? 'final' : 'draft'}
                                                        label={row.status === 'final' ? 'Final' : 'Draf (Belum dihitung)'}
                                                    />
                                                </div>
                                            </td>
                                            <td className="px-3 py-3">
                                                <p className="text-foreground font-medium">{row.kategori_label}</p>
                                                <p className="text-muted-foreground text-xs">{row.keterangan}</p>
                                                {row.daftar_ba.length > 0 && (
                                                    <p className="text-muted-foreground mt-1 text-[11px]">
                                                        BA: {row.daftar_ba.map((b) => `${b.nomor} (${formatRupiah(b.nominal_alokasi)})`).join(', ')}
                                                    </p>
                                                )}
                                                {row.perlu_penyesuaian_ba && (
                                                    <p className="mt-1 inline-flex items-center gap-1 rounded bg-amber-50 px-2 py-0.5 text-[11px] font-medium text-amber-900">
                                                        <AlertTriangle className="h-3 w-3 shrink-0" aria-hidden="true" />
                                                        <span>{row.catatan_penyesuaian_ba ?? 'BA Direvisi'}</span>
                                                    </p>
                                                )}
                                                {row.berkas_bukti && (
                                                    <div className="mt-1">
                                                        <a
                                                            href={route('pkp.keuangan.rekap-rekening.bukti', row.id)}
                                                            className="text-primary inline-flex items-center gap-1 text-xs font-medium hover:underline"
                                                        >
                                                            <Download className="h-3 w-3" aria-hidden="true" />
                                                            <span>{row.berkas_bukti.nama_asli}</span>
                                                        </a>
                                                    </div>
                                                )}
                                            </td>
                                            <td className="text-success px-3 py-3 text-right font-medium tabular-nums">
                                                {row.masuk > 0 ? formatRupiah(row.masuk) : '-'}
                                            </td>
                                            <td className="text-destructive px-3 py-3 text-right font-medium tabular-nums">
                                                {row.keluar > 0 ? formatRupiah(row.keluar) : '-'}
                                            </td>
                                            <td className="px-3 py-3 text-right font-semibold tabular-nums">
                                                {row.saldo_berjalan !== null ? (
                                                    <span className={row.saldo_berjalan < 0 ? 'text-destructive' : 'text-foreground'}>
                                                        {formatRupiah(row.saldo_berjalan)}
                                                    </span>
                                                ) : (
                                                    <span className="text-muted-foreground text-xs font-normal">-</span>
                                                )}
                                            </td>
                                        </tr>
                                    ))
                                )}
                            </tbody>
                        </table>
                    </div>
                </section>
            </div>
        </AppLayout>
    );
}
