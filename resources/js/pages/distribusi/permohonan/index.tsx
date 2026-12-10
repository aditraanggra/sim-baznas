import { EmptyState, InputCari, PageHeader, StatusBadge } from '@/components/app';
import { Button } from '@/components/ui/button';
import { Label } from '@/components/ui/label';
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';
import { DataTable, type DataTableColumn } from '@/components/ui/table';
import { useDebouncedSearch } from '@/hooks/use-debounce';
import AppLayout from '@/layouts/app-layout';
import { formatRupiah } from '@/lib/format';
import { type BreadcrumbItem } from '@/types';
import { Head, Link, router } from '@inertiajs/react';
import { Eye, Plus, Printer } from 'lucide-react';
import * as React from 'react';

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Pendistribusian', href: '/distribusi' },
    { title: 'Permohonan Bantuan', href: '/distribusi/permohonan' },
];

interface PermohonanRow {
    id: number;
    nomor: string;
    kode_tracking: string;
    tanggal: string | null;
    jenis_pemohon: string;
    mustahik: string | null;
    mustahik_kode: string | null;
    pemohon_sama_mustahik: boolean;
    pemohon_nama: string | null;
    pemohon_telepon: string | null;
    pemohon_hubungan: string | null;
    perihal: string | null;
    jumlah_pm: number;
    program: string | null;
    kegiatan: string | null;
    sub_bidang: string;
    sumber_dana: string | null;
    jenis_dana: string | null;
    asnaf: string | null;
    nominal_diajukan: number | null;
    nominal_disetujui: number | null;
    nominal_realisasi: number | null;
    tanggal_realisasi: string | null;
    status_kode: string;
    status_label: string;
    langkah_sekarang: number;
}

interface Props {
    permohonan: { data: PermohonanRow[] };
    filter: { cari: string; status: string };
    bisa_kelola: boolean;
}

export default function PermohonanIndex({ permohonan, filter, bisa_kelola }: Props) {
    const [cari, setCari] = React.useState(filter.cari);
    const [status, setStatus] = React.useState(filter.status || 'semua');

    const jalankanFilter = (tambahan: { cari?: string; status?: string } = {}) => {
        const nilaiCari = tambahan.cari ?? cari;
        const nilaiStatus = tambahan.status ?? status;
        router.get(
            route('distribusi.permohonan.index'),
            {
                cari: nilaiCari || undefined,
                status: nilaiStatus === 'semua' ? undefined : nilaiStatus,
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

    const kolom: DataTableColumn<PermohonanRow>[] = [
        {
            id: 'nomor',
            header: 'No. Agenda & Tanggal',
            cell: (r) => (
                <div>
                    <Link href={route('distribusi.permohonan.show', r.id)} className="text-primary font-medium hover:underline">
                        {r.nomor}
                    </Link>
                    <p className="text-muted-foreground text-xs">
                        {r.tanggal_realisasi ? `Cair ${r.tanggal_realisasi}` : (r.tanggal ?? '-')} · {r.kode_tracking}
                    </p>
                </div>
            ),
        },
        {
            id: 'penerima',
            header: 'Pemohon & Penerima Manfaat',
            cell: (r) => (
                <div>
                    <p className="text-foreground font-medium">
                        {r.pemohon_nama ?? r.mustahik ?? '-'}
                        {r.jumlah_pm > 1 && <span className="text-muted-foreground ml-1.5 text-xs">({r.jumlah_pm} orang)</span>}
                    </p>
                    <p className="text-muted-foreground text-xs">
                        {r.jenis_pemohon === 'lembaga'
                            ? 'Lembaga'
                            : r.jenis_pemohon === 'kegiatan_baznas'
                              ? 'Kegiatan BAZNAS'
                              : 'Perorangan'}
                        {!r.pemohon_sama_mustahik && r.mustahik && r.pemohon_nama !== r.mustahik ? ` · PM: ${r.mustahik}` : ''}
                    </p>
                </div>
            ),
        },
        {
            id: 'program',
            header: 'Program, Kegiatan & Dana',
            cell: (r) => (
                <div>
                    <p className="text-foreground">{r.program ?? '-'}</p>
                    <p className="text-muted-foreground text-xs">
                        {r.kegiatan ? `${r.kegiatan} · ` : ''}
                        {r.sumber_dana ?? r.jenis_dana ?? 'Sumber belum dipilih'}
                        {r.asnaf ? ` (${r.asnaf})` : ''}
                    </p>
                </div>
            ),
        },
        {
            id: 'nominal',
            header: 'Nominal',
            align: 'right',
            cell: (r) => (
                <div className="text-right tabular-nums">
                    {r.nominal_realisasi ? (
                        <p className="text-success font-semibold">{formatRupiah(r.nominal_realisasi)}</p>
                    ) : r.nominal_disetujui ? (
                        <p className="text-foreground font-semibold">{formatRupiah(r.nominal_disetujui)}</p>
                    ) : r.nominal_diajukan ? (
                        <p className="font-semibold">{formatRupiah(r.nominal_diajukan)}</p>
                    ) : (
                        <p className="text-muted-foreground text-xs">Tanpa nominal awal</p>
                    )}
                    {r.nominal_realisasi && r.nominal_disetujui && r.nominal_realisasi !== r.nominal_disetujui && (
                        <p className="text-muted-foreground text-xs">ACC: {formatRupiah(r.nominal_disetujui)}</p>
                    )}
                </div>
            ),
        },
        {
            id: 'status',
            header: 'Tahap Disposisi',
            cell: (r) => <StatusBadge status={r.status_kode} label={r.status_label} />,
        },
        {
            id: 'aksi',
            header: 'Aksi',
            align: 'right',
            cell: (r) => (
                <div className="flex justify-end gap-1.5">
                    <Button asChild variant="outline" size="sm" className="h-8 gap-1">
                        <Link href={route('distribusi.permohonan.show', r.id)}>
                            <Eye className="h-3.5 w-3.5" aria-hidden="true" />
                            <span>Proses</span>
                        </Link>
                    </Button>
                    <Button asChild variant="ghost" size="sm" className="h-8 px-2">
                        <a href={route('distribusi.permohonan.lembar-disposisi', r.id)} target="_blank" rel="noreferrer" title="Lembar Disposisi PDF">
                            <Printer className="h-3.5 w-3.5" aria-hidden="true" />
                        </a>
                    </Button>
                </div>
            ),
        },
    ];

    return (
        <AppLayout breadcrumbs={breadcrumbs}>
            <Head title="Permohonan & Penyaluran Bantuan" />

            <div className="mx-auto flex w-full max-w-[1440px] flex-1 flex-col gap-5 p-4 sm:p-6">
                <PageHeader
                    title="Permohonan & Penyaluran Bantuan"
                    description="Satu jalur pengajuan hingga pencairan melalui 7 tahap: Pelayanan, Kepala Bagian, Asesmen, Wakil Ketua, ACC Ketua, Staf, dan Pencairan."
                    breadcrumbs={breadcrumbs}
                    actions={
                        bisa_kelola && (
                            <Button asChild className="h-9 gap-1.5">
                                <Link href={route('distribusi.permohonan.create')}>
                                    <Plus className="h-4 w-4" aria-hidden="true" />
                                    <span>Ajukan Permohonan</span>
                                </Link>
                            </Button>
                        )
                    }
                />

                <form onSubmit={terapkanFilter} className="bg-card border-border grid gap-3 rounded-2xl border p-4 sm:grid-cols-4 sm:items-end">
                    <div className="flex flex-col gap-1.5 sm:col-span-2">
                        <Label htmlFor="cari-permohonan">Cari Nomor Agenda, Kode Pelacakan, Pemohon, atau Penerima Manfaat</Label>
                        <InputCari
                            id="cari-permohonan"
                            value={cari}
                            onChange={setCari}
                            onClear={() => triggerImmediate('')}
                            placeholder="No. agenda, kode pelacakan, atau nama..."
                        />
                    </div>
                    <div className="flex flex-col gap-1.5">
                        <Label htmlFor="filter-status">Tahap / Status</Label>
                        <div>
                            <Select
                                value={status}
                                onValueChange={(v) => {
                                    setStatus(v);
                                    markSynced(cari);
                                    jalankanFilter({ status: v });
                                }}
                            >
                                <SelectTrigger id="filter-status" className="h-9">
                                    <SelectValue />
                                </SelectTrigger>
                                <SelectContent>
                                    <SelectItem value="semua">Semua Tahap</SelectItem>
                                    <SelectItem value="revisi_pelayanan">1. Revisi Pelayanan Mustahik</SelectItem>
                                    <SelectItem value="diajukan">2. Diajukan (Menunggu Kabag)</SelectItem>
                                    <SelectItem value="asesmen">3. Proses Asesmen</SelectItem>
                                    <SelectItem value="disposisi_waka">4. Disposisi Wakil Ketua</SelectItem>
                                    <SelectItem value="acc_ketua">5. Menunggu ACC Ketua</SelectItem>
                                    <SelectItem value="proses_staf">6. Proses Staf &amp; Keuangan</SelectItem>
                                    <SelectItem value="dana_tersedia">7. Dana Tersedia</SelectItem>
                                    <SelectItem value="dicairkan">Dicairkan</SelectItem>
                                    <SelectItem value="ditolak">Tidak Disetujui</SelectItem>
                                </SelectContent>
                            </Select>
                        </div>
                    </div>
                    <Button type="submit" variant="outline" className="h-9">
                        Terapkan
                    </Button>
                </form>

                {permohonan.data.length === 0 ? (
                    <EmptyState
                        title="Belum Ada Permohonan Bantuan"
                        description="Ajukan permohonan baru untuk memulai alur disposisi hingga pencairan bantuan."
                    />
                ) : (
                    <DataTable data={permohonan.data} columns={kolom} keyExtractor={(r) => r.id} />
                )}
            </div>
        </AppLayout>
    );
}
