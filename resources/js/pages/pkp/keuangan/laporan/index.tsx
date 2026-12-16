import { PageHeader, StatusBadge } from '@/components/app';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';
import AppLayout from '@/layouts/app-layout';
import { type BreadcrumbItem } from '@/types';
import { Head, Link, router, useForm } from '@inertiajs/react';
import { ExternalLink, FileSpreadsheet, Plus, X } from 'lucide-react';
import * as React from 'react';

interface LaporanRingkas {
    id: number;
    uuid: string;
    nomor: string;
    judul: string;
    tahun: number;
    jenis_periode: string;
    bulan_awal: number;
    bulan_akhir: number;
    periode_label: string;
    status_audit: 'unaudited' | 'audited';
    mode_kelompok: 'lengkap_6' | 'ringkas_psak_4';
    status: 'draft' | 'disahkan' | 'digantikan' | 'arsip';
    versi: number;
    dokumen_arsip_id: number | null;
    pembuat: string;
    disahkan_oleh: string | null;
    disahkan_at: string | null;
}

interface Props {
    laporan_list: LaporanRingkas[];
    daftar_tahun: number[];
    filter: {
        tahun: string;
        status: string;
        status_audit: string;
    };
    hak_akses: {
        kelola: boolean;
        setujui: boolean;
    };
    narasi_default: Record<string, string>;
}

const BULAN_OPSI = [
    { value: 1, label: 'Januari' },
    { value: 2, label: 'Februari' },
    { value: 3, label: 'Maret' },
    { value: 4, label: 'April' },
    { value: 5, label: 'Mei' },
    { value: 6, label: 'Juni' },
    { value: 7, label: 'Juli' },
    { value: 8, label: 'Agustus' },
    { value: 9, label: 'September' },
    { value: 10, label: 'Oktober' },
    { value: 11, label: 'November' },
    { value: 12, label: 'Desember' },
];

export default function LaporanKeuanganIndex({ laporan_list, daftar_tahun, filter, hak_akses }: Props) {
    const breadcrumbs: BreadcrumbItem[] = [
        { title: 'PKP', href: '/pkp' },
        { title: 'Keuangan', href: '/pkp/keuangan' },
        { title: 'Laporan PSAK 109', href: '/pkp/keuangan/laporan' },
    ];

    const [tampilFormBaru, setTampilFormBaru] = React.useState(false);

    const tahunDefault = daftar_tahun[0] ?? new Date().getFullYear();
    const form = useForm<{
        judul: string;
        tahun: number;
        jenis_periode: 'bulanan' | 'triwulan' | 'semester' | 'tahunan';
        bulan_awal: number;
        bulan_akhir: number;
        status_audit: 'unaudited' | 'audited';
        mode_kelompok: 'lengkap_6' | 'ringkas_psak_4';
        berkas_audit: File | null;
    }>({
        judul: `Laporan Keuangan PSAK 109 Tahun Buku ${tahunDefault}`,
        tahun: tahunDefault,
        jenis_periode: 'tahunan',
        bulan_awal: 1,
        bulan_akhir: 12,
        status_audit: 'unaudited',
        mode_kelompok: 'lengkap_6',
        berkas_audit: null,
    });

    function terapkanFilter(kunci: 'tahun' | 'status' | 'status_audit', nilai: string): void {
        router.get(
            '/pkp/keuangan/laporan',
            { ...filter, [kunci]: nilai },
            { preserveState: true, replace: true },
        );
    }

    function ubahJenisPeriode(jenis: 'bulanan' | 'triwulan' | 'semester' | 'tahunan'): void {
        const bulanSekarang = new Date().getMonth() + 1;
        if (jenis === 'tahunan') {
            form.setData((prev) => ({
                ...prev,
                jenis_periode: jenis,
                bulan_awal: 1,
                bulan_akhir: 12,
                judul: `Laporan Keuangan PSAK 109 Tahun Buku ${prev.tahun}`,
            }));
            return;
        }
        if (jenis === 'semester') {
            const awal = bulanSekarang <= 6 ? 1 : 7;
            const akhir = bulanSekarang <= 6 ? 6 : 12;
            form.setData((prev) => ({
                ...prev,
                jenis_periode: jenis,
                bulan_awal: awal,
                bulan_akhir: akhir,
                judul: `Laporan Keuangan PSAK 109 Semester ${awal === 1 ? 'I' : 'II'} Tahun ${prev.tahun}`,
            }));
            return;
        }
        if (jenis === 'triwulan') {
            const q = Math.ceil(bulanSekarang / 3);
            const awal = (q - 1) * 3 + 1;
            const akhir = q * 3;
            form.setData((prev) => ({
                ...prev,
                jenis_periode: jenis,
                bulan_awal: awal,
                bulan_akhir: akhir,
                judul: `Laporan Keuangan PSAK 109 Triwulan ${q} Tahun ${prev.tahun}`,
            }));
            return;
        }
        form.setData((prev) => ({
            ...prev,
            jenis_periode: jenis,
            bulan_awal: bulanSekarang,
            bulan_akhir: bulanSekarang,
            judul: `Laporan Keuangan PSAK 109 Bulanan Tahun ${prev.tahun}`,
        }));
    }

    function kirimBuatBaru(e: React.FormEvent): void {
        e.preventDefault();
        form.post('/pkp/keuangan/laporan', {
            forceFormData: true,
            onSuccess: () => setTampilFormBaru(false),
        });
    }

    return (
        <AppLayout breadcrumbs={breadcrumbs}>
            <Head title="Laporan Keuangan PSAK 109" />

            <div className="space-y-6 p-4 md:p-6">
                <PageHeader
                    title="Laporan Keuangan PSAK 109 (409)"
                    description="Penyusunan, validasi keseimbangan, Catatan atas Laporan Keuangan (CaLK), dan pengesahan ke Arsip PKP."
                    actions={
                        hak_akses.kelola ? (
                            <Button onClick={() => setTampilFormBaru((v) => !v)}>
                                {tampilFormBaru ? (
                                    <>
                                        <X className="mr-1.5 h-4 w-4" aria-hidden="true" />
                                        Tutup Form
                                    </>
                                ) : (
                                    <>
                                        <Plus className="mr-1.5 h-4 w-4" aria-hidden="true" />
                                        Susun Draft Laporan
                                    </>
                                )}
                            </Button>
                        ) : undefined
                    }
                />

                {tampilFormBaru && hak_akses.kelola && (
                    <form
                        onSubmit={kirimBuatBaru}
                        className="border-border bg-card space-y-4 rounded-xl border p-5"
                    >
                        <div className="border-border flex items-center justify-between border-b pb-3">
                            <h2 className="text-foreground text-base font-semibold">Susun Draft Laporan Keuangan Baru</h2>
                        </div>

                        <div className="grid gap-4 md:grid-cols-2 lg:grid-cols-3">
                            <div className="md:col-span-2 lg:col-span-2">
                                <Label htmlFor="judul-laporan">Judul Laporan</Label>
                                <Input
                                    id="judul-laporan"
                                    className="mt-1.5"
                                    value={form.data.judul}
                                    onChange={(e) => form.setData('judul', e.target.value)}
                                    required
                                />
                                {form.errors.judul && <p className="text-destructive mt-1 text-xs">{form.errors.judul}</p>}
                            </div>

                            <div>
                                <Label htmlFor="tahun-laporan">Tahun Buku</Label>
                                <Input
                                    id="tahun-laporan"
                                    type="number"
                                    min={2020}
                                    max={2100}
                                    className="mt-1.5"
                                    value={form.data.tahun}
                                    onChange={(e) => form.setData('tahun', Number(e.target.value))}
                                    required
                                />
                            </div>

                            <div>
                                <Label>Jenis Periode</Label>
                                <Select
                                    value={form.data.jenis_periode}
                                    onValueChange={(v) => ubahJenisPeriode(v as 'bulanan' | 'triwulan' | 'semester' | 'tahunan')}
                                >
                                    <SelectTrigger className="mt-1.5">
                                        <SelectValue />
                                    </SelectTrigger>
                                    <SelectContent>
                                        <SelectItem value="bulanan">Bulanan</SelectItem>
                                        <SelectItem value="triwulan">Triwulan</SelectItem>
                                        <SelectItem value="semester">Semester</SelectItem>
                                        <SelectItem value="tahunan">Tahunan (Januari s.d. Desember)</SelectItem>
                                    </SelectContent>
                                </Select>
                            </div>

                            <div>
                                <Label>Bulan Awal</Label>
                                <Select
                                    value={String(form.data.bulan_awal)}
                                    onValueChange={(v) => form.setData('bulan_awal', Number(v))}
                                >
                                    <SelectTrigger className="mt-1.5">
                                        <SelectValue />
                                    </SelectTrigger>
                                    <SelectContent>
                                        {BULAN_OPSI.map((b) => (
                                            <SelectItem key={b.value} value={String(b.value)}>
                                                {b.label}
                                            </SelectItem>
                                        ))}
                                    </SelectContent>
                                </Select>
                            </div>

                            <div>
                                <Label>Bulan Akhir</Label>
                                <Select
                                    value={String(form.data.bulan_akhir)}
                                    onValueChange={(v) => form.setData('bulan_akhir', Number(v))}
                                >
                                    <SelectTrigger className="mt-1.5">
                                        <SelectValue />
                                    </SelectTrigger>
                                    <SelectContent>
                                        {BULAN_OPSI.map((b) => (
                                            <SelectItem key={b.value} value={String(b.value)}>
                                                {b.label}
                                            </SelectItem>
                                        ))}
                                    </SelectContent>
                                </Select>
                            </div>

                            <div>
                                <Label>Status Audit</Label>
                                <Select
                                    value={form.data.status_audit}
                                    onValueChange={(v) => form.setData('status_audit', v as 'unaudited' | 'audited')}
                                >
                                    <SelectTrigger className="mt-1.5">
                                        <SelectValue />
                                    </SelectTrigger>
                                    <SelectContent>
                                        <SelectItem value="unaudited">Unaudited (Internal)</SelectItem>
                                        <SelectItem value="audited">Audited (Opini KAP)</SelectItem>
                                    </SelectContent>
                                </Select>
                            </div>

                            <div>
                                <Label>Mode Kelompok Dana</Label>
                                <Select
                                    value={form.data.mode_kelompok}
                                    onValueChange={(v) => form.setData('mode_kelompok', v as 'lengkap_6' | 'ringkas_psak_4')}
                                >
                                    <SelectTrigger className="mt-1.5">
                                        <SelectValue />
                                    </SelectTrigger>
                                    <SelectContent>
                                        <SelectItem value="lengkap_6">Lengkap 6 Kelompok (Zakat, Infak, DSKL, CSR, Amil, Nonhalal)</SelectItem>
                                        <SelectItem value="ringkas_psak_4">Ringkas PSAK 109 (4 Kelompok Standar)</SelectItem>
                                    </SelectContent>
                                </Select>
                            </div>

                            {form.data.status_audit === 'audited' && (
                                <div>
                                    <Label htmlFor="berkas-audit-kap">Berkas Opini KAP (PDF, Opsional)</Label>
                                    <Input
                                        id="berkas-audit-kap"
                                        type="file"
                                        accept="application/pdf"
                                        className="mt-1.5"
                                        onChange={(e) => form.setData('berkas_audit', e.target.files?.[0] ?? null)}
                                    />
                                </div>
                            )}
                        </div>

                        <div className="flex justify-end gap-2 pt-2">
                            <Button type="button" variant="outline" onClick={() => setTampilFormBaru(false)}>
                                Batal
                            </Button>
                            <Button type="submit" disabled={form.processing}>
                                {form.processing ? 'Menyimpan...' : 'Buat Draft & Hitung Laporan'}
                            </Button>
                        </div>
                    </form>
                )}

                {/* Filter Daftar */}
                <div className="border-border bg-card flex flex-wrap items-center gap-3 rounded-xl border p-4">
                    <div className="w-40">
                        <Select value={filter.tahun} onValueChange={(v) => terapkanFilter('tahun', v)}>
                            <SelectTrigger>
                                <SelectValue placeholder="Tahun" />
                            </SelectTrigger>
                            <SelectContent>
                                <SelectItem value="semua">Semua Tahun</SelectItem>
                                {daftar_tahun.map((t) => (
                                    <SelectItem key={t} value={String(t)}>
                                        Tahun {t}
                                    </SelectItem>
                                ))}
                            </SelectContent>
                        </Select>
                    </div>

                    <div className="w-44">
                        <Select value={filter.status} onValueChange={(v) => terapkanFilter('status', v)}>
                            <SelectTrigger>
                                <SelectValue placeholder="Status" />
                            </SelectTrigger>
                            <SelectContent>
                                <SelectItem value="semua">Semua Status</SelectItem>
                                <SelectItem value="draft">Draft</SelectItem>
                                <SelectItem value="disahkan">Disahkan</SelectItem>
                                <SelectItem value="digantikan">Digantikan</SelectItem>
                                <SelectItem value="arsip">Arsip</SelectItem>
                            </SelectContent>
                        </Select>
                    </div>

                    <div className="w-44">
                        <Select value={filter.status_audit} onValueChange={(v) => terapkanFilter('status_audit', v)}>
                            <SelectTrigger>
                                <SelectValue placeholder="Status Audit" />
                            </SelectTrigger>
                            <SelectContent>
                                <SelectItem value="semua">Semua Jenis Audit</SelectItem>
                                <SelectItem value="unaudited">Unaudited</SelectItem>
                                <SelectItem value="audited">Audited</SelectItem>
                            </SelectContent>
                        </Select>
                    </div>
                </div>

                {/* Tabel Laporan */}
                <div className="border-border bg-card overflow-x-auto rounded-xl border">
                    <table className="w-full text-left text-sm">
                        <thead className="border-border bg-muted/40 text-muted-foreground border-b text-xs">
                            <tr>
                                <th className="px-4 py-3 font-medium">Nomor &amp; Versi</th>
                                <th className="px-4 py-3 font-medium">Judul &amp; Periode</th>
                                <th className="px-4 py-3 font-medium">Audit &amp; Mode</th>
                                <th className="px-4 py-3 font-medium">Status</th>
                                <th className="px-4 py-3 font-medium">Pengesahan</th>
                                <th className="px-4 py-3 text-right font-medium">Aksi</th>
                            </tr>
                        </thead>
                        <tbody className="divide-border divide-y">
                            {laporan_list.length === 0 ? (
                                <tr>
                                    <td colSpan={6} className="text-muted-foreground px-4 py-8 text-center">
                                        Belum ada draft atau laporan keuangan PSAK 109 yang tersimpan.
                                    </td>
                                </tr>
                            ) : (
                                laporan_list.map((row) => (
                                    <tr key={row.id} className="hover:bg-muted/20">
                                        <td className="px-4 py-3 whitespace-nowrap">
                                            <Link
                                                href={`/pkp/keuangan/laporan/${row.id}`}
                                                className="text-foreground font-mono text-xs font-semibold hover:underline"
                                            >
                                                {row.nomor}
                                            </Link>
                                            <div className="text-muted-foreground text-xs">Versi {row.versi}</div>
                                        </td>
                                        <td className="px-4 py-3">
                                            <div className="text-foreground font-medium">{row.judul}</div>
                                            <div className="text-muted-foreground text-xs">{row.periode_label}</div>
                                        </td>
                                        <td className="px-4 py-3 text-xs whitespace-nowrap">
                                            <span className="font-medium uppercase">{row.status_audit}</span>
                                            <div className="text-muted-foreground">
                                                {row.mode_kelompok === 'ringkas_psak_4' ? '4 Kelompok PSAK' : '6 Kelompok Lengkap'}
                                            </div>
                                        </td>
                                        <td className="px-4 py-3 whitespace-nowrap">
                                            <StatusBadge
                                                status={row.status}
                                                variant={
                                                    row.status === 'disahkan'
                                                        ? 'final'
                                                        : row.status === 'draft'
                                                          ? 'warning'
                                                          : 'draft'
                                                }
                                                label={
                                                    row.status === 'disahkan'
                                                        ? 'Disahkan'
                                                        : row.status === 'digantikan'
                                                          ? 'Digantikan'
                                                          : row.status === 'arsip'
                                                            ? 'Arsip'
                                                            : 'Draft'
                                                }
                                            />
                                        </td>
                                        <td className="px-4 py-3 text-xs">
                                            {row.disahkan_oleh ? (
                                                <>
                                                    <div className="text-foreground font-medium">{row.disahkan_oleh}</div>
                                                    <div className="text-muted-foreground">{row.disahkan_at}</div>
                                                </>
                                            ) : (
                                                <span className="text-muted-foreground">Disusun oleh {row.pembuat}</span>
                                            )}
                                        </td>
                                        <td className="px-4 py-3 text-right whitespace-nowrap">
                                            <div className="inline-flex items-center gap-1.5">
                                                <Button size="sm" variant="outline" asChild>
                                                    <a href={`/pkp/keuangan/laporan/${row.id}/excel`}>
                                                        <FileSpreadsheet className="mr-1 h-3.5 w-3.5" aria-hidden="true" />
                                                        Excel
                                                    </a>
                                                </Button>
                                                <Button size="sm" asChild>
                                                    <Link href={`/pkp/keuangan/laporan/${row.id}`}>
                                                        Buka
                                                        <ExternalLink className="ml-1 h-3.5 w-3.5" aria-hidden="true" />
                                                    </Link>
                                                </Button>
                                            </div>
                                        </td>
                                    </tr>
                                ))
                            )}
                        </tbody>
                    </table>
                </div>
            </div>
        </AppLayout>
    );
}
