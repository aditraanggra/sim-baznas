import { EmptyState } from './empty-state';
import { StatusBadge } from './status-badge';
import { UnggahBerkas } from './unggah-berkas';
import { Button } from '@/components/ui/button';
import { Dialog, DialogContent, DialogDescription, DialogHeader, DialogTitle } from '@/components/ui/dialog';
import { DataTable, type DataTableColumn } from '@/components/ui/table';
import { router } from '@inertiajs/react';
import { AlertTriangle, CheckCircle2, Eye, FileDown, RefreshCw, Upload } from 'lucide-react';
import * as React from 'react';

export interface BarisPratinjauImpor {
    baris_ke: number;
    kode: string;
    nama: string;
    jenis: string;
    nik_masked: string | null;
    telepon: string | null;
    wilayah: string;
    info_tambahan: string;
    aksi: 'baru' | 'perbarui' | 'galat';
    galat: string[];
}

export interface RingkasanPratinjauImpor {
    total_baris: number;
    valid: number;
    baru: number;
    perbarui: number;
    galat: number;
}

export interface RiwayatImporItem {
    id: number;
    nama_berkas: string;
    status: string;
    total_baris: number;
    baris_sukses: number;
    baris_gagal: number;
    pengguna: string;
    created_at: string | null;
    baris_galat: {
        nomor_baris: number;
        kunci: string;
        galat: string[];
    }[];
}

export interface PanelImporEntitasProps {
    judulEntitas: string;
    deskripsiPanduan: string;
    kolomWajibRingkas: string;
    routeTemplate: string;
    routePratinjau: string;
    routeTerapkan: string;
    riwayat: RiwayatImporItem[];
}

export function PanelImporEntitas({
    judulEntitas,
    deskripsiPanduan,
    kolomWajibRingkas,
    routeTemplate,
    routePratinjau,
    routeTerapkan,
    riwayat,
}: PanelImporEntitasProps) {
    const [berkas, setBerkas] = React.useState<File | null>(null);
    const [sedangPratinjau, setSedangPratinjau] = React.useState(false);
    const [sedangSimpan, setSedangSimpan] = React.useState(false);
    const [galatUpload, setGalatUpload] = React.useState<string | null>(null);
    const [filterTab, setFilterTab] = React.useState<'semua' | 'valid' | 'galat'>('semua');
    const [riwayatGalatTerpilih, setRiwayatGalatTerpilih] = React.useState<RiwayatImporItem | null>(null);

    const [pratinjau, setPratinjau] = React.useState<{
        token: string;
        nama_berkas: string;
        ringkasan: RingkasanPratinjauImpor;
        baris: BarisPratinjauImpor[];
    } | null>(null);

    const resetPratinjau = () => {
        setBerkas(null);
        setPratinjau(null);
        setGalatUpload(null);
        setFilterTab('semua');
    };

    const tanganiPilihBerkas = async (file: File | null) => {
        setBerkas(file);
        setGalatUpload(null);
        setPratinjau(null);
        setFilterTab('semua');

        if (!file) {
            return;
        }

        setSedangPratinjau(true);
        const body = new FormData();
        body.append('berkas', file);
        const csrf = document.querySelector<HTMLMetaElement>('meta[name="csrf-token"]')?.content ?? '';

        try {
            const res = await fetch(routePratinjau, {
                method: 'POST',
                headers: {
                    'X-CSRF-TOKEN': csrf,
                    Accept: 'application/json',
                },
                body,
            });

            const json = await res.json().catch(() => null);
            if (!res.ok) {
                const pesanValidasi = json?.errors?.berkas?.[0] ?? json?.message ?? 'Berkas gagal dibaca. Pastikan format sesuai template.';
                setGalatUpload(pesanValidasi);
                return;
            }

            setPratinjau({
                token: json.token,
                nama_berkas: json.nama_berkas,
                ringkasan: json.ringkasan,
                baris: json.baris ?? [],
            });
        } catch {
            setGalatUpload('Terjadi gangguan jaringan saat memeriksa berkas.');
        } finally {
            setSedangPratinjau(false);
        }
    };

    const konfirmasiImpor = () => {
        if (!pratinjau?.token || pratinjau.ringkasan.valid === 0) {
            return;
        }

        setSedangSimpan(true);
        router.post(
            routeTerapkan,
            { token: pratinjau.token },
            {
                preserveScroll: true,
                onSuccess: () => {
                    resetPratinjau();
                },
                onError: (errors) => {
                    const pesan = errors.token ?? Object.values(errors)[0];
                    if (pesan) {
                        setGalatUpload(pesan);
                    }
                },
                onFinish: () => {
                    setSedangSimpan(false);
                },
            },
        );
    };

    const barisTersaring = React.useMemo(() => {
        if (!pratinjau) return [];
        if (filterTab === 'valid') {
            return pratinjau.baris.filter((b) => b.aksi !== 'galat');
        }
        if (filterTab === 'galat') {
            return pratinjau.baris.filter((b) => b.aksi === 'galat');
        }
        return pratinjau.baris;
    }, [pratinjau, filterTab]);

    const kolomPratinjau: DataTableColumn<BarisPratinjauImpor>[] = [
        {
            id: 'baris',
            header: 'Baris',
            cell: (r) => <span className="text-muted-foreground text-xs tabular-nums">#{r.baris_ke}</span>,
        },
        {
            id: 'nama',
            header: judulEntitas,
            cell: (r) => (
                <div>
                    <p className="text-foreground font-medium">{r.nama}</p>
                    <p className="text-muted-foreground text-xs">
                        {r.kode} · {r.jenis === 'lembaga' ? 'Lembaga' : 'Perorangan'}
                    </p>
                </div>
            ),
        },
        {
            id: 'identitas',
            header: 'NIK / Telepon',
            cell: (r) => (
                <div className="text-xs tabular-nums">
                    <p className="text-foreground">{r.nik_masked ?? '-'}</p>
                    <p className="text-muted-foreground">{r.telepon ?? '-'}</p>
                </div>
            ),
        },
        {
            id: 'wilayah',
            header: 'Wilayah',
            cell: (r) => <span className="text-xs">{r.wilayah}</span>,
        },
        {
            id: 'info',
            header: 'Keterangan',
            cell: (r) => <span className="text-muted-foreground text-xs">{r.info_tambahan}</span>,
        },
        {
            id: 'status',
            header: 'Status Validasi',
            cell: (r) => (
                <div className="space-y-1">
                    {r.aksi === 'baru' && <StatusBadge status="info" variant="info" label="Data Baru" />}
                    {r.aksi === 'perbarui' && <StatusBadge status="warning" variant="warning" label="Perbarui" />}
                    {r.aksi === 'galat' && <StatusBadge status="danger" variant="danger" label="Galat" />}
                    {r.galat.length > 0 && (
                        <ul className="text-destructive list-disc space-y-0.5 pl-4 text-xs">
                            {r.galat.map((g, i) => (
                                <li key={`${r.baris_ke}-${i}`}>{g}</li>
                            ))}
                        </ul>
                    )}
                </div>
            ),
        },
    ];

    const kolomRiwayat: DataTableColumn<RiwayatImporItem>[] = [
        {
            id: 'berkas',
            header: 'Nama Berkas',
            cell: (j) => (
                <div>
                    <p className="text-foreground font-medium">{j.nama_berkas}</p>
                    <p className="text-muted-foreground text-xs">Oleh {j.pengguna}</p>
                </div>
            ),
        },
        {
            id: 'total',
            header: 'Total',
            align: 'right',
            cell: (j) => <span className="tabular-nums">{j.total_baris}</span>,
        },
        {
            id: 'sukses',
            header: 'Berhasil',
            align: 'right',
            cell: (j) => <span className="text-success font-medium tabular-nums">{j.baris_sukses}</span>,
        },
        {
            id: 'gagal',
            header: 'Gagal',
            align: 'right',
            cell: (j) => (
                <span className={j.baris_gagal > 0 ? 'text-destructive font-medium tabular-nums' : 'text-muted-foreground tabular-nums'}>
                    {j.baris_gagal}
                </span>
            ),
        },
        {
            id: 'waktu',
            header: 'Waktu',
            cell: (j) => <span className="text-muted-foreground text-xs tabular-nums">{j.created_at ?? '-'}</span>,
        },
        {
            id: 'aksi',
            header: 'Rincian',
            align: 'right',
            hideable: false,
            cell: (j) =>
                j.baris_galat.length > 0 ? (
                    <Button type="button" variant="outline" size="sm" className="h-8 gap-1 px-2.5 text-xs" onClick={() => setRiwayatGalatTerpilih(j)}>
                        <Eye className="h-3.5 w-3.5" aria-hidden="true" />
                        <span>Lihat Galat</span>
                    </Button>
                ) : (
                    <span className="text-muted-foreground text-xs">Semua valid</span>
                ),
        },
    ];

    return (
        <div className="space-y-5">
            <section className="bg-card border-border space-y-4 rounded-2xl border p-5 shadow-xs">
                <div className="flex flex-wrap items-start justify-between gap-3">
                    <div className="space-y-1">
                        <h2 className="text-foreground text-base font-semibold">1. Unduh Template &amp; Unggah Berkas {judulEntitas}</h2>
                        <p className="text-muted-foreground text-sm">{deskripsiPanduan}</p>
                        <p className="text-muted-foreground text-xs">{kolomWajibRingkas}</p>
                    </div>
                    <Button asChild variant="outline" className="h-9 gap-1.5">
                        <a href={routeTemplate}>
                            <FileDown className="h-4 w-4" aria-hidden="true" />
                            <span>Unduh Template Excel (.xlsx)</span>
                        </a>
                    </Button>
                </div>

                <UnggahBerkas
                    label="Berkas Excel / CSV (.xlsx, .xls, .csv)"
                    accept=".xlsx,.xls,.csv"
                    maxSizeMb={10}
                    value={berkas}
                    disabled={sedangPratinjau || sedangSimpan}
                    onChange={(file) => void tanganiPilihBerkas(file)}
                    error={galatUpload ?? undefined}
                />

                {sedangPratinjau && (
                    <div className="border-border bg-surface-subtle text-muted-foreground flex items-center gap-2 rounded-xl border px-3.5 py-2.5 text-xs">
                        <RefreshCw className="h-3.5 w-3.5 animate-spin" aria-hidden="true" />
                        <span>Membaca berkas dan memvalidasi data per baris...</span>
                    </div>
                )}
            </section>

            {pratinjau && (
                <section className="bg-card border-border space-y-4 rounded-2xl border p-5 shadow-xs">
                    <div className="flex flex-wrap items-center justify-between gap-3">
                        <div>
                            <h2 className="text-foreground text-base font-semibold">2. Pratinjau &amp; Konfirmasi Impor</h2>
                            <p className="text-muted-foreground text-xs">
                                Berkas: <span className="text-foreground font-medium">{pratinjau.nama_berkas}</span>. Hanya baris valid yang akan disimpan
                                secara idempoten (impor ulang memperbarui data eksisting tanpa menggandakan).
                            </p>
                        </div>
                        <div className="flex flex-wrap items-center gap-2">
                            <Button type="button" variant="outline" className="h-9 gap-1.5" disabled={sedangSimpan} onClick={resetPratinjau}>
                                <RefreshCw className="h-3.5 w-3.5" aria-hidden="true" />
                                <span>Unggah Ulang</span>
                            </Button>
                            <Button
                                type="button"
                                className="h-9 gap-1.5"
                                disabled={sedangSimpan || pratinjau.ringkasan.valid === 0}
                                onClick={konfirmasiImpor}
                            >
                                <Upload className="h-4 w-4" aria-hidden="true" />
                                <span>
                                    {sedangSimpan
                                        ? 'Menyimpan Data...'
                                        : `Konfirmasi & Impor ${pratinjau.ringkasan.valid} Baris Valid`}
                                </span>
                            </Button>
                        </div>
                    </div>

                    <div className="grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
                        <div className="border-border bg-surface-subtle rounded-xl border p-3.5">
                            <p className="text-muted-foreground text-xs font-medium">Total Baris</p>
                            <p className="text-foreground mt-1 text-2xl font-semibold tabular-nums">{pratinjau.ringkasan.total_baris}</p>
                        </div>
                        <div className="border-border bg-surface-subtle rounded-xl border p-3.5">
                            <p className="text-muted-foreground text-xs font-medium">Data Baru</p>
                            <p className="text-primary mt-1 text-2xl font-semibold tabular-nums">{pratinjau.ringkasan.baru}</p>
                        </div>
                        <div className="border-border bg-surface-subtle rounded-xl border p-3.5">
                            <p className="text-muted-foreground text-xs font-medium">Perbarui Eksisting</p>
                            <p className="text-warning mt-1 text-2xl font-semibold tabular-nums">{pratinjau.ringkasan.perbarui}</p>
                        </div>
                        <div className="border-border bg-surface-subtle rounded-xl border p-3.5">
                            <p className="text-muted-foreground text-xs font-medium">Baris Galat</p>
                            <p
                                className={`mt-1 text-2xl font-semibold tabular-nums ${pratinjau.ringkasan.galat > 0 ? 'text-destructive' : 'text-success'}`}
                            >
                                {pratinjau.ringkasan.galat}
                            </p>
                        </div>
                    </div>

                    {pratinjau.ringkasan.galat > 0 && (
                        <div className="border-warning/30 bg-warning-soft text-warning flex items-start gap-2 rounded-xl border p-3 text-xs">
                            <AlertTriangle className="mt-0.5 h-4 w-4 shrink-0" aria-hidden="true" />
                            <span>
                                Ditemukan {pratinjau.ringkasan.galat} baris bermasalah. Baris tersebut akan dilewati dan dicatat pada rincian gagal saat
                                Anda mengonfirmasi impor, atau perbaiki berkas Excel lalu unggah ulang.
                            </span>
                        </div>
                    )}

                    {pratinjau.ringkasan.galat === 0 && (
                        <div className="border-success/25 bg-success-soft text-success flex items-center gap-2 rounded-xl border p-3 text-xs">
                            <CheckCircle2 className="h-4 w-4 shrink-0" aria-hidden="true" />
                            <span>Seluruh {pratinjau.ringkasan.valid} baris valid dan siap diimpor.</span>
                        </div>
                    )}

                    <div className="flex flex-wrap gap-2">
                        {[
                            { id: 'semua' as const, label: `Semua (${pratinjau.ringkasan.total_baris})` },
                            { id: 'valid' as const, label: `Valid (${pratinjau.ringkasan.valid})` },
                            { id: 'galat' as const, label: `Galat (${pratinjau.ringkasan.galat})` },
                        ].map((tab) => (
                            <Button
                                key={tab.id}
                                type="button"
                                variant={filterTab === tab.id ? 'default' : 'outline'}
                                size="sm"
                                className="h-8 text-xs"
                                onClick={() => setFilterTab(tab.id)}
                            >
                                {tab.label}
                            </Button>
                        ))}
                    </div>

                    <DataTable
                        columns={kolomPratinjau}
                        data={barisTersaring}
                        keyExtractor={(r) => r.baris_ke}
                        emptyMessage="Tidak ada baris pada kategori filter ini."
                    />
                </section>
            )}

            <section className="bg-card border-border space-y-3 rounded-2xl border p-5 shadow-xs">
                <div>
                    <h2 className="text-foreground text-base font-semibold">Riwayat Impor {judulEntitas}</h2>
                    <p className="text-muted-foreground text-xs">Catatan eksekusi impor terakhir beserta jumlah data yang berhasil dan gagal.</p>
                </div>

                {riwayat.length === 0 ? (
                    <EmptyState title={`Belum Ada Riwayat Impor ${judulEntitas}`} description="Unggah berkas Excel sesuai template untuk mulai mengimpor data." />
                ) : (
                    <DataTable columns={kolomRiwayat} data={riwayat} keyExtractor={(j) => j.id} />
                )}
            </section>

            <Dialog open={Boolean(riwayatGalatTerpilih)} onOpenChange={(open) => !open && setRiwayatGalatTerpilih(null)}>
                <DialogContent className="max-h-[85vh] overflow-y-auto sm:max-w-xl">
                    <DialogHeader>
                        <DialogTitle>Rincian Baris Galat</DialogTitle>
                        <DialogDescription>
                            Berkas: {riwayatGalatTerpilih?.nama_berkas} ({riwayatGalatTerpilih?.baris_gagal ?? 0} baris gagal)
                        </DialogDescription>
                    </DialogHeader>
                    <div className="divide-border divide-y text-xs">
                        {riwayatGalatTerpilih?.baris_galat.map((bg) => (
                            <div key={`${bg.nomor_baris}-${bg.kunci}`} className="py-2.5">
                                <p className="text-foreground font-semibold">
                                    Baris #{bg.nomor_baris} <span className="text-muted-foreground font-normal">({bg.kunci})</span>
                                </p>
                                <ul className="text-destructive mt-1 list-disc space-y-0.5 pl-4">
                                    {bg.galat.map((pesan, i) => (
                                        <li key={i}>{pesan}</li>
                                    ))}
                                </ul>
                            </div>
                        ))}
                    </div>
                </DialogContent>
            </Dialog>
        </div>
    );
}
