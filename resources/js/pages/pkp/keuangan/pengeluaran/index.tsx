import { EmptyState, InputCari, NominalRupiah, PageHeader, StatusBadge } from '@/components/app';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';
import AppLayout from '@/layouts/app-layout';
import { type BreadcrumbItem } from '@/types';
import { Head, Link, router } from '@inertiajs/react';
import { Eye, FileText, Plus, RotateCcw } from 'lucide-react';
import * as React from 'react';

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'PKP', href: '/pkp' },
    { title: 'Keuangan', href: '/pkp/keuangan' },
    { title: 'Pengeluaran Kas', href: '/pkp/keuangan/pengeluaran' },
];

interface PengeluaranBaris {
    id: number;
    nomor: string | null;
    tanggal: string;
    tanggal_label: string;
    jenis: string;
    status: string;
    penerima: string;
    uraian: string;
    dana_kelompok: string;
    metode_bayar: string;
    coa_kas: string;
    coa_lawan: string;
    pos_anggaran: string | null;
    jumlah: number;
    pembuat: string;
}

interface Props {
    pengeluaran_list: PengeluaranBaris[];
    ringkasan: {
        total_draft: number;
        total_menunggu: number;
        total_final: number;
        nominal_final: number;
    };
    filter: {
        status: string;
        jenis: string;
        tanggal_awal: string;
        tanggal_akhir: string;
        cari: string;
    };
    akses: {
        boleh_kelola: boolean;
        boleh_setujui: boolean;
    };
}

const LABEL_JENIS: Record<string, string> = {
    operasional: 'Operasional Amil',
    aset: 'Belanja Aset',
    non_permohonan: 'Non-Permohonan',
    mutasi_kas_bank: 'Mutasi Kas / Bank',
};

const LABEL_STATUS: Record<string, string> = {
    draft: 'Draft',
    menunggu_persetujuan: 'Menunggu Persetujuan',
    final: 'Final',
    batal: 'Dibatalkan',
};

export default function PengeluaranIndex({ pengeluaran_list, ringkasan, filter, akses }: Props) {
    const [status, setStatus] = React.useState(filter.status || 'semua');
    const [jenis, setJenis] = React.useState(filter.jenis || 'semua');
    const [tanggalAwal, setTanggalAwal] = React.useState(filter.tanggal_awal ?? '');
    const [tanggalAkhir, setTanggalAkhir] = React.useState(filter.tanggal_akhir ?? '');
    const [cari, setCari] = React.useState(filter.cari ?? '');

    const terapkanFilter = () => {
        router.get(
            '/pkp/keuangan/pengeluaran',
            {
                ...(status !== 'semua' ? { status } : {}),
                ...(jenis !== 'semua' ? { jenis } : {}),
                ...(tanggalAwal ? { tanggal_awal: tanggalAwal } : {}),
                ...(tanggalAkhir ? { tanggal_akhir: tanggalAkhir } : {}),
                ...(cari.trim() ? { cari: cari.trim() } : {}),
            },
            { preserveState: true, replace: true },
        );
    };

    const resetFilter = () => {
        setStatus('semua');
        setJenis('semua');
        setTanggalAwal('');
        setTanggalAkhir('');
        setCari('');
        router.get('/pkp/keuangan/pengeluaran', {}, { preserveState: true, replace: true });
    };

    return (
        <AppLayout breadcrumbs={breadcrumbs}>
            <Head title="Pengeluaran Kas dan Mutasi" />

            <div className="mx-auto flex w-full max-w-[1440px] flex-1 flex-col gap-4 p-4 sm:p-6">
                <PageHeader
                    title="Pengeluaran Kas dan Mutasi"
                    description="Pencatatan belanja operasional amil, belanja aset, penyaluran non-permohonan, dan mutasi kas/bank dengan persetujuan Maker-Checker."
                    breadcrumbs={breadcrumbs}
                    actions={
                        akses.boleh_kelola ? (
                            <Button asChild className="h-9 gap-1.5">
                                <Link href="/pkp/keuangan/pengeluaran/buat">
                                    <Plus className="h-4 w-4" aria-hidden="true" />
                                    <span>Catat Pengeluaran Kas</span>
                                </Link>
                            </Button>
                        ) : undefined
                    }
                />

                <div className="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
                    <div className="bg-card border-border rounded-2xl border p-4 shadow-xs">
                        <p className="text-muted-foreground text-xs font-medium">Draft</p>
                        <p className="text-foreground mt-1 text-2xl font-semibold tabular-nums">{ringkasan.total_draft}</p>
                        <p className="text-muted-foreground mt-1 text-xs">Belum diajukan persetujuan</p>
                    </div>
                    <div className="bg-card border-border rounded-2xl border p-4 shadow-xs">
                        <p className="text-muted-foreground text-xs font-medium">Menunggu Persetujuan</p>
                        <p className="text-warning mt-1 text-2xl font-semibold tabular-nums">{ringkasan.total_menunggu}</p>
                        <p className="text-muted-foreground mt-1 text-xs">Siap diperiksa penyetuju</p>
                    </div>
                    <div className="bg-card border-border rounded-2xl border p-4 shadow-xs">
                        <p className="text-muted-foreground text-xs font-medium">Disetujui (Final)</p>
                        <p className="text-success mt-1 text-2xl font-semibold tabular-nums">{ringkasan.total_final}</p>
                        <p className="text-muted-foreground mt-1 text-xs">Nomor kwitansi telah terbit</p>
                    </div>
                    <div className="bg-card border-border rounded-2xl border p-4 shadow-xs">
                        <p className="text-muted-foreground text-xs font-medium">Total Pengeluaran Final</p>
                        <div className="mt-1">
                            <NominalRupiah nilai={ringkasan.nominal_final} varian="kpi" />
                        </div>
                        <p className="text-muted-foreground mt-1 text-xs">Di luar mutasi kas/bank internal</p>
                    </div>
                </div>

                <section className="bg-card border-border space-y-3 rounded-2xl border p-4 shadow-xs">
                    <div className="grid gap-3 sm:grid-cols-2 lg:grid-cols-5">
                        <div className="space-y-1">
                            <Label htmlFor="pg-cari" className="text-xs">
                                Cari Nomor / Penerima
                            </Label>
                            <InputCari id="pg-cari" value={cari} onChange={setCari} placeholder="Cari nomor KKL atau uraian..." />
                        </div>

                        <div className="space-y-1">
                            <Label htmlFor="pg-jenis" className="text-xs">
                                Jenis Pengeluaran
                            </Label>
                            <Select value={jenis} onValueChange={setJenis}>
                                <SelectTrigger id="pg-jenis" className="h-9">
                                    <SelectValue placeholder="Semua Jenis" />
                                </SelectTrigger>
                                <SelectContent>
                                    <SelectItem value="semua">Semua Jenis</SelectItem>
                                    <SelectItem value="operasional">Operasional Amil</SelectItem>
                                    <SelectItem value="aset">Belanja Aset</SelectItem>
                                    <SelectItem value="non_permohonan">Non-Permohonan</SelectItem>
                                    <SelectItem value="mutasi_kas_bank">Mutasi Kas / Bank</SelectItem>
                                </SelectContent>
                            </Select>
                        </div>

                        <div className="space-y-1">
                            <Label htmlFor="pg-status" className="text-xs">
                                Status
                            </Label>
                            <Select value={status} onValueChange={setStatus}>
                                <SelectTrigger id="pg-status" className="h-9">
                                    <SelectValue placeholder="Semua Status" />
                                </SelectTrigger>
                                <SelectContent>
                                    <SelectItem value="semua">Semua Status</SelectItem>
                                    <SelectItem value="draft">Draft</SelectItem>
                                    <SelectItem value="menunggu_persetujuan">Menunggu Persetujuan</SelectItem>
                                    <SelectItem value="final">Final</SelectItem>
                                    <SelectItem value="batal">Dibatalkan</SelectItem>
                                </SelectContent>
                            </Select>
                        </div>

                        <div className="space-y-1">
                            <Label htmlFor="pg-tgl-awal" className="text-xs">
                                Tanggal Awal
                            </Label>
                            <Input id="pg-tgl-awal" type="date" value={tanggalAwal} onChange={(e) => setTanggalAwal(e.target.value)} />
                        </div>

                        <div className="space-y-1">
                            <Label htmlFor="pg-tgl-akhir" className="text-xs">
                                Tanggal Akhir
                            </Label>
                            <Input id="pg-tgl-akhir" type="date" value={tanggalAkhir} onChange={(e) => setTanggalAkhir(e.target.value)} />
                        </div>
                    </div>

                    <div className="flex flex-wrap justify-end gap-2">
                        <Button type="button" variant="outline" size="sm" className="h-9 gap-1.5" onClick={resetFilter}>
                            <RotateCcw className="h-3.5 w-3.5" aria-hidden="true" />
                            <span>Reset</span>
                        </Button>
                        <Button type="button" size="sm" className="h-9" onClick={terapkanFilter}>
                            Terapkan Filter
                        </Button>
                    </div>
                </section>

                <section className="bg-card border-border rounded-2xl border p-4 shadow-xs">
                    {pengeluaran_list.length === 0 ? (
                        <EmptyState
                            title="Belum ada catatan pengeluaran kas"
                            description="Catat belanja operasional amil, pengadaan aset, pengeluaran non-permohonan, atau mutasi kas dan bank."
                            actionLabel={akses.boleh_kelola ? 'Catat Pengeluaran Kas' : undefined}
                            actionHref={akses.boleh_kelola ? '/pkp/keuangan/pengeluaran/buat' : undefined}
                        />
                    ) : (
                        <>
                            <div className="border-border hidden overflow-x-auto rounded-xl border md:block">
                                <table className="w-full border-collapse text-sm">
                                    <thead>
                                        <tr className="border-border bg-surface-subtle text-muted-foreground border-b text-left text-[11px] font-semibold tracking-[0.04em] uppercase">
                                            <th className="px-3 py-3">Tanggal &amp; Nomor</th>
                                            <th className="px-3 py-3">Jenis</th>
                                            <th className="px-3 py-3">Penerima &amp; Uraian</th>
                                            <th className="px-3 py-3">Akun Lawan / Pos RKAT</th>
                                            <th className="px-3 py-3 text-right">Jumlah</th>
                                            <th className="px-3 py-3">Status</th>
                                            <th className="px-3 py-3 text-right">Aksi</th>
                                        </tr>
                                    </thead>
                                    <tbody className="divide-border divide-y">
                                        {pengeluaran_list.map((p) => (
                                            <tr key={p.id} className="hover:bg-surface-subtle">
                                                <td className="px-3 py-2.5">
                                                    <p className="text-foreground font-mono text-xs font-medium">{p.nomor ?? 'DRAFT'}</p>
                                                    <p className="text-muted-foreground text-xs tabular-nums">{p.tanggal_label}</p>
                                                </td>
                                                <td className="px-3 py-2.5 text-xs">
                                                    <span className="text-foreground font-medium">{LABEL_JENIS[p.jenis] ?? p.jenis}</span>
                                                    <span className="text-muted-foreground block">{p.dana_kelompok}</span>
                                                </td>
                                                <td className="px-3 py-2.5">
                                                    <p className="text-foreground font-medium">{p.penerima}</p>
                                                    <p className="text-muted-foreground line-clamp-1 text-xs">{p.uraian}</p>
                                                </td>
                                                <td className="text-muted-foreground px-3 py-2.5 text-xs">
                                                    <p>{p.coa_lawan}</p>
                                                    {p.pos_anggaran && <p className="font-mono text-[11px]">Pos RKAT: {p.pos_anggaran}</p>}
                                                </td>
                                                <td className="px-3 py-2.5 text-right">
                                                    <NominalRupiah nilai={p.jumlah} varian="inline" />
                                                </td>
                                                <td className="px-3 py-2.5">
                                                    <StatusBadge status={p.status} label={LABEL_STATUS[p.status] ?? p.status} />
                                                </td>
                                                <td className="px-3 py-2.5 text-right">
                                                    <div className="inline-flex items-center gap-1">
                                                        <Button asChild variant="outline" size="sm" className="h-8 gap-1 px-2.5 text-xs">
                                                            <Link href={`/pkp/keuangan/pengeluaran/${p.id}`}>
                                                                <Eye className="h-3.5 w-3.5" aria-hidden="true" />
                                                                <span>Detail</span>
                                                            </Link>
                                                        </Button>
                                                        <Button asChild variant="ghost" size="sm" className="h-8 px-2" aria-label="Cetak kwitansi">
                                                            <a href={`/pkp/keuangan/pengeluaran/${p.id}/kwitansi`} target="_blank" rel="noreferrer">
                                                                <FileText className="h-3.5 w-3.5" aria-hidden="true" />
                                                            </a>
                                                        </Button>
                                                    </div>
                                                </td>
                                            </tr>
                                        ))}
                                    </tbody>
                                </table>
                            </div>

                            <div className="space-y-2.5 md:hidden">
                                {pengeluaran_list.map((p) => (
                                    <article key={p.id} className="border-border bg-card space-y-2 rounded-xl border p-3.5">
                                        <div className="flex items-start justify-between gap-2">
                                            <div>
                                                <p className="text-muted-foreground font-mono text-xs">{p.nomor ?? 'DRAFT'} · {p.tanggal_label}</p>
                                                <h3 className="text-foreground text-sm font-semibold">{p.penerima}</h3>
                                            </div>
                                            <StatusBadge status={p.status} label={LABEL_STATUS[p.status] ?? p.status} />
                                        </div>
                                        <p className="text-muted-foreground text-xs">{p.uraian}</p>
                                        <div className="flex items-center justify-between pt-1">
                                            <NominalRupiah nilai={p.jumlah} varian="inline" />
                                            <Button asChild variant="outline" className="min-h-11 gap-1.5 text-xs">
                                                <Link href={`/pkp/keuangan/pengeluaran/${p.id}`}>Lihat Detail</Link>
                                            </Button>
                                        </div>
                                    </article>
                                ))}
                            </div>
                        </>
                    )}
                </section>
            </div>
        </AppLayout>
    );
}
