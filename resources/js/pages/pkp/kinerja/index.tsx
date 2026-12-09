import { EmptyState, InputCari, PageHeader, PratinjauPdfModal, StatusBadge } from '@/components/app';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Sheet, SheetContent, SheetDescription, SheetFooter, SheetHeader, SheetTitle } from '@/components/ui/sheet';
import { useDebouncedSearch } from '@/hooks/use-debounce';
import AppLayout from '@/layouts/app-layout';
import { formatAngka } from '@/lib/format';
import { type BreadcrumbItem } from '@/types';
import { Head, Link, router, useForm } from '@inertiajs/react';
import { Archive, CheckCircle2, Eye, FileDown, FileSpreadsheet, Gauge, Plus } from 'lucide-react';
import * as React from 'react';

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Perencanaan, Keuangan & Pelaporan', href: '/pkp' },
    { title: 'Laporan Kinerja', href: '/pkp/kinerja' },
];

interface LaporanItem {
    id: number;
    uuid: string;
    nomor: string | null;
    jenis: 'tahunan' | 'lima_tahunan' | string;
    jenis_label: string;
    tahun_mulai: number;
    tahun_selesai: number;
    periode_label: string;
    judul: string;
    versi: number;
    status: 'draft' | 'disahkan' | 'digantikan' | 'diarsipkan' | string;
    tanggal_pengesahan_label: string | null;
    pembuat: string | null;
    pengesah: string | null;
    disahkan_at: string | null;
    dokumen_arsip_id: number | null;
    url_detail: string;
    url_pdf: string;
}

interface Props {
    filter: {
        q: string;
        jenis: string;
        status: string;
    };
    ringkasan: {
        total: number;
        disahkan: number;
        draft: number;
        lima_tahunan: number;
    };
    daftar_tahun: { id: number | null; tahun: number; status: string }[];
    laporan: LaporanItem[];
    akses: {
        boleh_tulis: boolean;
        boleh_sah: boolean;
        boleh_cetak: boolean;
    };
}

function labelStatus(status: string): { label: string; variant: 'draft' | 'final' | 'warning' | 'dibatalkan' } {
    switch (status) {
        case 'disahkan':
            return { label: 'Disahkan', variant: 'final' };
        case 'digantikan':
            return { label: 'Digantikan', variant: 'warning' };
        case 'diarsipkan':
            return { label: 'Diarsipkan', variant: 'dibatalkan' };
        default:
            return { label: 'Draf', variant: 'draft' };
    }
}

export default function LaporanKinerjaIndex({ filter, ringkasan, daftar_tahun, laporan, akses }: Props) {
    const tahunDefault = daftar_tahun[0]?.tahun ?? new Date().getFullYear();

    const [q, setQ] = React.useState(filter.q);
    const [jenisFilter, setJenisFilter] = React.useState(filter.jenis || 'semua');
    const [statusFilter, setStatusFilter] = React.useState(filter.status || 'semua');
    const [drawerTerbuka, setDrawerTerbuka] = React.useState(false);
    const [judulDieditManual, setJudulDieditManual] = React.useState(false);
    const [pratinjauPdf, setPratinjauPdf] = React.useState<LaporanItem | null>(null);

    const form = useForm({
        jenis: 'tahunan',
        tahun_mulai: String(tahunDefault),
        tahun_selesai: String(tahunDefault),
        judul: `Laporan Kinerja Pengelolaan ZIS Tahun ${tahunDefault}`,
        ringkasan_eksekutif: '',
    });

    const jalankanFilter = (tambahan: { q?: string; jenis?: string; status?: string } = {}) => {
        const nilaiQ = tambahan.q ?? q;
        const nilaiJenis = tambahan.jenis ?? jenisFilter;
        const nilaiStatus = tambahan.status ?? statusFilter;

        router.get(
            route('pkp.kinerja'),
            {
                q: nilaiQ || undefined,
                jenis: nilaiJenis !== 'semua' ? nilaiJenis : undefined,
                status: nilaiStatus !== 'semua' ? nilaiStatus : undefined,
            },
            { preserveState: true, preserveScroll: true, replace: true },
        );
    };

    const { triggerImmediate, markSynced } = useDebouncedSearch({
        value: q,
        serverValue: filter.q,
        onSearch: (nilai) => jalankanFilter({ q: nilai }),
    });

    const susunJudulOtomatis = (jenis: string, tahunMulai: number): string => {
        if (jenis === 'lima_tahunan') {
            return `Laporan Kinerja Pengelolaan ZIS Periode ${tahunMulai}–${tahunMulai + 4}`;
        }
        return `Laporan Kinerja Pengelolaan ZIS Tahun ${tahunMulai}`;
    };

    const bukaDrawerBaru = () => {
        form.clearErrors();
        setJudulDieditManual(false);
        form.setData({
            jenis: 'tahunan',
            tahun_mulai: String(tahunDefault),
            tahun_selesai: String(tahunDefault),
            judul: susunJudulOtomatis('tahunan', tahunDefault),
            ringkasan_eksekutif: '',
        });
        setDrawerTerbuka(true);
    };

    const ubahJenisForm = (jenisBaru: 'tahunan' | 'lima_tahunan') => {
        const mulai = Number.parseInt(form.data.tahun_mulai, 10) || tahunDefault;
        const selesai = jenisBaru === 'lima_tahunan' ? mulai + 4 : mulai;
        form.setData((prev) => ({
            ...prev,
            jenis: jenisBaru,
            tahun_selesai: String(selesai),
            judul: judulDieditManual ? prev.judul : susunJudulOtomatis(jenisBaru, mulai),
        }));
    };

    const ubahTahunMulaiForm = (nilaiStr: string) => {
        const mulai = Number.parseInt(nilaiStr, 10);
        const selesai = Number.isNaN(mulai) ? '' : String(form.data.jenis === 'lima_tahunan' ? mulai + 4 : mulai);
        form.setData((prev) => ({
            ...prev,
            tahun_mulai: nilaiStr,
            tahun_selesai: selesai,
            judul: !judulDieditManual && !Number.isNaN(mulai) ? susunJudulOtomatis(prev.jenis, mulai) : prev.judul,
        }));
    };

    const kirimDraft = (e: React.FormEvent) => {
        e.preventDefault();
        form.post(route('pkp.kinerja.store'), {
            preserveScroll: true,
            onSuccess: () => setDrawerTerbuka(false),
        });
    };

    return (
        <AppLayout breadcrumbs={breadcrumbs}>
            <Head title="Laporan Kinerja Pengelolaan ZIS" />

            <div className="mx-auto flex w-full max-w-[1440px] flex-1 flex-col gap-5 p-4 sm:p-6">
                <PageHeader
                    title="Laporan Kinerja Pengelolaan ZIS"
                    description="Penyusunan, pengesahan, penguncian angka laporan, dan penerbitan PDF Laporan Kinerja tahunan serta 5 tahunan."
                    breadcrumbs={breadcrumbs}
                    actions={
                        <div className="flex flex-wrap items-center gap-2">
                            <Button asChild variant="outline" className="h-9 gap-1.5">
                                <Link href={route('pkp.arsip.index')}>
                                    <Archive className="h-4 w-4" aria-hidden="true" />
                                    <span>Arsip &amp; PPID</span>
                                </Link>
                            </Button>
                            {akses.boleh_tulis && (
                                <Button type="button" onClick={bukaDrawerBaru} className="h-9 gap-1.5">
                                    <Plus className="h-4 w-4" aria-hidden="true" />
                                    <span>Buat Laporan Kinerja</span>
                                </Button>
                            )}
                        </div>
                    }
                />

                <p className="text-muted-foreground border-border bg-card rounded-xl border px-4 py-2.5 text-xs">
                    Dokumen Rencana Strategis (RENSTRA) dan Rencana Kerja (RENJA) yang telah disusun diunggah langsung melalui{' '}
                    <Link href={route('pkp.arsip.index')} className="text-primary font-medium hover:underline">
                        Arsip Dokumen / Portal PPID
                    </Link>
                    . Laporan Kinerja yang disahkan di halaman ini otomatis diterbitkan ke Arsip Dokumen dan Portal Pimpinan.
                </p>

                {/* 4 Kartu Ringkasan */}
                <div className="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                    <div className="bg-card border-border rounded-2xl border p-4 shadow-xs">
                        <div className="flex items-center justify-between">
                            <span className="text-muted-foreground text-xs font-medium">Total Laporan</span>
                            <Gauge className="text-muted-foreground h-4 w-4" aria-hidden="true" />
                        </div>
                        <div className="text-foreground mt-1.5 text-2xl font-semibold tabular-nums">{formatAngka(ringkasan.total)}</div>
                        <p className="text-muted-foreground mt-1 text-xs">Seluruh versi tahunan &amp; 5 tahunan</p>
                    </div>

                    <div className="bg-card border-border rounded-2xl border p-4 shadow-xs">
                        <div className="flex items-center justify-between">
                            <span className="text-muted-foreground text-xs font-medium">Sudah Disahkan</span>
                            <CheckCircle2 className="text-success h-4 w-4" aria-hidden="true" />
                        </div>
                        <div className="text-success mt-1.5 text-2xl font-semibold tabular-nums">{formatAngka(ringkasan.disahkan)}</div>
                        <p className="text-muted-foreground mt-1 text-xs">Data terkunci &amp; terbit di Arsip Dokumen</p>
                    </div>

                    <div className="bg-card border-border rounded-2xl border p-4 shadow-xs">
                        <div className="flex items-center justify-between">
                            <span className="text-muted-foreground text-xs font-medium">Draf Berjalan</span>
                            <FileSpreadsheet className="text-primary h-4 w-4" aria-hidden="true" />
                        </div>
                        <div className="text-foreground mt-1.5 text-2xl font-semibold tabular-nums">{formatAngka(ringkasan.draft)}</div>
                        <p className="text-muted-foreground mt-1 text-xs">Menunggu penyuntingan / pengesahan</p>
                    </div>

                    <div className="bg-card border-border rounded-2xl border p-4 shadow-xs">
                        <div className="flex items-center justify-between">
                            <span className="text-muted-foreground text-xs font-medium">Laporan 5 Tahunan</span>
                            <FileDown className="text-muted-foreground h-4 w-4" aria-hidden="true" />
                        </div>
                        <div className="text-foreground mt-1.5 text-2xl font-semibold tabular-nums">{formatAngka(ringkasan.lima_tahunan)}</div>
                        <p className="text-muted-foreground mt-1 text-xs">Rekap tren lintas tahun</p>
                    </div>
                </div>

                {/* Bilah Filter */}
                <form
                    onSubmit={(e) => {
                        e.preventDefault();
                        triggerImmediate(q);
                    }}
                    className="bg-card border-border grid gap-3 rounded-2xl border p-4 shadow-xs sm:grid-cols-12 sm:items-end"
                >
                    <div className="flex flex-col gap-1.5 sm:col-span-5">
                        <Label htmlFor="kinerja-cari" className="text-xs">
                            Pencarian
                        </Label>
                        <InputCari
                            id="kinerja-cari"
                            value={q}
                            onChange={setQ}
                            onClear={() => triggerImmediate('')}
                            placeholder="Judul laporan, nomor dokumen, atau tahun..."
                        />
                    </div>

                    <div className="flex flex-col gap-1.5 sm:col-span-3">
                        <Label htmlFor="kinerja-jenis" className="text-xs">
                            Jenis Laporan
                        </Label>
                        <select
                            id="kinerja-jenis"
                            value={jenisFilter}
                            onChange={(e) => {
                                const nilai = e.target.value;
                                setJenisFilter(nilai);
                                markSynced(q);
                                jalankanFilter({ jenis: nilai });
                            }}
                            className="border-input bg-card text-foreground focus-visible:ring-ring flex h-9 w-full rounded-md border px-3 text-sm focus-visible:ring-2 focus-visible:outline-hidden"
                        >
                            <option value="semua">Semua Jenis</option>
                            <option value="tahunan">Tahunan</option>
                            <option value="lima_tahunan">Lima Tahunan</option>
                        </select>
                    </div>

                    <div className="flex flex-col gap-1.5 sm:col-span-3">
                        <Label htmlFor="kinerja-status" className="text-xs">
                            Status
                        </Label>
                        <select
                            id="kinerja-status"
                            value={statusFilter}
                            onChange={(e) => {
                                const nilai = e.target.value;
                                setStatusFilter(nilai);
                                markSynced(q);
                                jalankanFilter({ status: nilai });
                            }}
                            className="border-input bg-card text-foreground focus-visible:ring-ring flex h-9 w-full rounded-md border px-3 text-sm focus-visible:ring-2 focus-visible:outline-hidden"
                        >
                            <option value="semua">Semua Status</option>
                            <option value="draft">Draf</option>
                            <option value="disahkan">Disahkan</option>
                            <option value="digantikan">Digantikan</option>
                            <option value="diarsipkan">Diarsipkan</option>
                        </select>
                    </div>

                    <div className="sm:col-span-1">
                        <Button type="submit" variant="outline" className="h-9 w-full">
                            Filter
                        </Button>
                    </div>
                </form>

                {/* Tabel Daftar Laporan */}
                {laporan.length === 0 ? (
                    <EmptyState
                        title="Belum Ada Laporan Kinerja"
                        description="Buat draf Laporan Kinerja tahunan atau 5 tahunan untuk menghitung capaian RKAT & transaksi ZIS secara otomatis."
                        actionLabel={akses.boleh_tulis ? 'Buat Laporan Kinerja' : undefined}
                        onAction={akses.boleh_tulis ? bukaDrawerBaru : undefined}
                    />
                ) : (
                    <div className="bg-card border-border overflow-x-auto rounded-2xl border shadow-xs">
                        <table className="w-full text-left text-sm">
                            <thead>
                                <tr className="border-border text-muted-foreground border-b text-[11px] font-semibold tracking-wider uppercase">
                                    <th className="px-4 py-3">Nomor &amp; Judul</th>
                                    <th className="px-4 py-3">Jenis &amp; Periode</th>
                                    <th className="px-4 py-3">Versi</th>
                                    <th className="px-4 py-3">Status</th>
                                    <th className="px-4 py-3">Pengesahan</th>
                                    <th className="px-4 py-3 text-right">Aksi</th>
                                </tr>
                            </thead>
                            <tbody className="divide-border divide-y">
                                {laporan.map((item) => {
                                    const metaStatus = labelStatus(item.status);
                                    return (
                                        <tr key={item.id} className="hover:bg-surface-subtle transition-colors">
                                            <td className="px-4 py-3">
                                                <Link href={item.url_detail} className="text-foreground hover:text-primary font-medium hover:underline">
                                                    {item.judul}
                                                </Link>
                                                <div className="text-muted-foreground text-xs">
                                                    {item.nomor ? `No. ${item.nomor}` : 'Draf (belum bernomor)'} · Penyusun: {item.pembuat ?? '-'}
                                                </div>
                                            </td>
                                            <td className="px-4 py-3">
                                                <div className="text-foreground font-medium">{item.jenis_label}</div>
                                                <div className="text-muted-foreground text-xs tabular-nums">{item.periode_label}</div>
                                            </td>
                                            <td className="px-4 py-3 text-xs font-medium tabular-nums">v{item.versi}</td>
                                            <td className="px-4 py-3">
                                                <StatusBadge status={item.status} variant={metaStatus.variant} label={metaStatus.label} />
                                            </td>
                                            <td className="px-4 py-3 text-xs">
                                                {item.tanggal_pengesahan_label ? (
                                                    <>
                                                        <div className="text-foreground font-medium tabular-nums">{item.tanggal_pengesahan_label}</div>
                                                        <div className="text-muted-foreground">{item.pengesah ?? '-'}</div>
                                                    </>
                                                ) : (
                                                    <span className="text-muted-foreground">Belum disahkan</span>
                                                )}
                                            </td>
                                            <td className="px-4 py-3">
                                                <div className="flex flex-wrap items-center justify-end gap-1.5">
                                                    <Button asChild variant="outline" size="sm" className="h-8 gap-1 px-2.5 text-xs">
                                                        <Link href={item.url_detail}>
                                                            <Eye className="h-3.5 w-3.5" aria-hidden="true" />
                                                            <span>Buka Detail</span>
                                                        </Link>
                                                    </Button>
                                                    {akses.boleh_cetak && (
                                                        <Button
                                                            type="button"
                                                            variant="outline"
                                                            size="sm"
                                                            onClick={() => setPratinjauPdf(item)}
                                                            className="h-8 gap-1 px-2.5 text-xs"
                                                        >
                                                            <FileDown className="h-3.5 w-3.5" aria-hidden="true" />
                                                            <span>PDF</span>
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
            </div>

            {/* Drawer Buat Draft Laporan Kinerja */}
            <Sheet open={drawerTerbuka} onOpenChange={setDrawerTerbuka}>
                <SheetContent className="w-full overflow-y-auto sm:max-w-[520px]">
                    <SheetHeader>
                        <SheetTitle>Buat Draf Laporan Kinerja</SheetTitle>
                        <SheetDescription>
                            Angka kinerja pengumpulan, penyaluran, dan RKAT akan dihitung otomatis dari data sistem selama berstatus Draf.
                        </SheetDescription>
                    </SheetHeader>

                    <form onSubmit={kirimDraft} className="mt-5 space-y-4">
                        <div className="space-y-1.5">
                            <Label htmlFor="form-jenis">Jenis Laporan (wajib)</Label>
                            <select
                                id="form-jenis"
                                value={form.data.jenis}
                                onChange={(e) => ubahJenisForm(e.target.value as 'tahunan' | 'lima_tahunan')}
                                className="border-input bg-card text-foreground focus-visible:ring-ring flex h-9 w-full rounded-md border px-3 text-sm focus-visible:ring-2 focus-visible:outline-hidden"
                            >
                                <option value="tahunan">Laporan Kinerja Tahunan</option>
                                <option value="lima_tahunan">Laporan Kinerja 5 Tahunan</option>
                            </select>
                            {form.errors.jenis && <p className="text-destructive text-xs">{form.errors.jenis}</p>}
                        </div>

                        <div className="grid gap-3 sm:grid-cols-2">
                            <div className="space-y-1.5">
                                <Label htmlFor="form-tahun-mulai">
                                    {form.data.jenis === 'lima_tahunan' ? 'Tahun Mulai (wajib)' : 'Tahun Laporan (wajib)'}
                                </Label>
                                <Input
                                    id="form-tahun-mulai"
                                    type="number"
                                    min={2000}
                                    max={2100}
                                    value={form.data.tahun_mulai}
                                    onChange={(e) => ubahTahunMulaiForm(e.target.value)}
                                    required
                                    className="tabular-nums"
                                />
                                {form.errors.tahun_mulai && <p className="text-destructive text-xs">{form.errors.tahun_mulai}</p>}
                            </div>

                            {form.data.jenis === 'lima_tahunan' && (
                                <div className="space-y-1.5">
                                    <Label htmlFor="form-tahun-selesai">Tahun Selesai (otomatis 5 tahun)</Label>
                                    <Input id="form-tahun-selesai" value={form.data.tahun_selesai} readOnly className="bg-surface-subtle tabular-nums" />
                                    {form.errors.tahun_selesai && <p className="text-destructive text-xs">{form.errors.tahun_selesai}</p>}
                                </div>
                            )}
                        </div>

                        <div className="space-y-1.5">
                            <Label htmlFor="form-judul">Judul Laporan (wajib)</Label>
                            <Input
                                id="form-judul"
                                value={form.data.judul}
                                onChange={(e) => {
                                    setJudulDieditManual(true);
                                    form.setData('judul', e.target.value);
                                }}
                                required
                            />
                            {form.errors.judul && <p className="text-destructive text-xs">{form.errors.judul}</p>}
                        </div>

                        <div className="space-y-1.5">
                            <Label htmlFor="form-ringkasan-awal">Ringkasan Eksekutif Awal (opsional)</Label>
                            <textarea
                                id="form-ringkasan-awal"
                                rows={4}
                                value={form.data.ringkasan_eksekutif}
                                onChange={(e) => form.setData('ringkasan_eksekutif', e.target.value)}
                                placeholder="Tuliskan catatan pengantar atau sorotan capaian utama..."
                                className="border-input bg-card placeholder:text-muted-foreground focus-visible:ring-ring flex min-h-24 w-full rounded-md border px-3 py-2 text-sm focus-visible:ring-2 focus-visible:outline-hidden"
                            />
                            {form.errors.ringkasan_eksekutif && <p className="text-destructive text-xs">{form.errors.ringkasan_eksekutif}</p>}
                        </div>

                        <SheetFooter className="pt-2">
                            <Button type="button" variant="outline" onClick={() => setDrawerTerbuka(false)}>
                                Batal
                            </Button>
                            <Button type="submit" disabled={form.processing}>
                                {form.processing ? 'Menyimpan...' : 'Buat Draf Laporan'}
                            </Button>
                        </SheetFooter>
                    </form>
                </SheetContent>
            </Sheet>

            <PratinjauPdfModal
                terbuka={pratinjauPdf !== null}
                onTutup={() => setPratinjauPdf(null)}
                judul={pratinjauPdf?.judul ?? 'Laporan Kinerja'}
                subjudul={pratinjauPdf ? `${pratinjauPdf.jenis_label} · ${pratinjauPdf.periode_label} · v${pratinjauPdf.versi}` : undefined}
                urlLihat={pratinjauPdf?.url_pdf ?? ''}
                urlUnduh={pratinjauPdf?.url_pdf ?? ''}
            />
        </AppLayout>
    );
}
