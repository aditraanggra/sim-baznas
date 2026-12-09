import { NominalRupiah, PageHeader, PratinjauPdfModal, StatusBadge } from '@/components/app';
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
import { BarComparisonChart, LineTrendChart, StackedBarChart, type ChartDatum, type StackedSegment } from '@/components/ui/chart';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Tabs, TabsContent, TabsList, TabsTrigger } from '@/components/ui/tabs';
import AppLayout from '@/layouts/app-layout';
import { formatAngka, formatOrang, formatRupiah } from '@/lib/format';
import { DAFTAR_BAGIAN_RKAT } from '@/lib/rkat-label';
import { type BreadcrumbItem } from '@/types';
import { Head, Link, router, useForm } from '@inertiajs/react';
import { Archive, CheckCircle2, ExternalLink, FileDown, GitBranch, Lock, Save, ShieldCheck } from 'lucide-react';
import * as React from 'react';

interface LampiranRow {
    target_rkat: number;
    realisasi: number;
    selisih: number;
    persen: number | null;
    persen_label: string;
    tipe_nilai?: string;
}

interface RekapBulananRow {
    bulan: number;
    label: string;
    label_singkat: string;
    penerimaan: number;
    penyaluran: number;
    selisih: number;
    transaksi_terima: number;
    transaksi_salur: number;
}

interface PerTahunRow {
    tahun: number;
    versi_rkat: string | null;
    target_rkat_l2: number;
    realisasi_rkat_l2: number;
    persen_l2_label: string;
    target_rkat_l3: number;
    realisasi_rkat_l3: number;
    persen_l3_label: string;
    total_penerimaan: number;
    jumlah_transaksi_terima: number;
    total_penyaluran: number;
    jumlah_transaksi_salur: number;
    rasio_penyaluran_label: string;
    muzakki_menyetor: number;
    mustahik_terbantu: number;
    upz_menyetor: number;
}

interface RiwayatVersiItem {
    id: number;
    versi: number;
    nomor: string | null;
    status: string;
    tanggal_pengesahan_label: string | null;
    pembuat: string | null;
    pengesah: string | null;
    aktif_sekarang: boolean;
    url_detail: string;
}

interface Props {
    laporan: {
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
        induk_versi_id: number | null;
        status: 'draft' | 'disahkan' | 'digantikan' | 'diarsipkan' | string;
        ringkasan_eksekutif: string;
        analisis_capaian: string;
        kendala_tindak_lanjut: string;
        catatan_pengesahan: string | null;
        tanggal_pengesahan: string | null;
        tanggal_pengesahan_label: string | null;
        pembuat: string | null;
        pengesah: string | null;
        disahkan_at: string | null;
        pengarsip: string | null;
        diarsipkan_at: string | null;
        alasan_arsip: string | null;
        dokumen_arsip: {
            id: number;
            nomor: string | null;
            status: string;
            nama_berkas: string | null;
            url_lihat: string;
        } | null;
        url_pdf: string;
        url_verifikasi: string | null;
    };
    data_kinerja: {
        mode: 'tahunan' | 'lima_tahunan' | string;
        sumber_data: 'dinamis' | 'snapshot' | string;
        diperbarui_pada?: string;
        status_tahun?: string;
        versi_rkat?: string | null;
        ringkasan_lampiran?: Record<string, LampiranRow>;
        kinerja_pengumpulan?: {
            total_penerimaan: number;
            jumlah_transaksi: number;
            muzakki_menyetor: number;
            total_langsung: number;
            total_upz: number;
            upz_menyetor: number;
            total_upz_aktif: number;
            tren_bulanan: ChartDatum[];
            komposisi_dana: StackedSegment[];
            per_sumber_dana: { kode: string; label: string; jenis_dana: string; nilai: number }[];
        };
        kinerja_distribusi?: {
            total_penyaluran: number;
            jumlah_transaksi: number;
            mustahik_terbantu: number;
            rasio_penyaluran_label: string;
            penyaluran_per_program: ChartDatum[];
            penyaluran_per_asnaf: ChartDatum[];
        };
        rekap_bulanan?: RekapBulananRow[];
        per_tahun?: PerTahunRow[];
        akumulasi?: {
            total_penerimaan: number;
            total_penyaluran: number;
            total_transaksi_terima: number;
            total_transaksi_salur: number;
            total_target_l2: number;
            total_realisasi_l2: number;
            persen_l2_label: string;
            total_target_l3: number;
            total_realisasi_l3: number;
            persen_l3_label: string;
            rasio_penyaluran_label: string;
            pertumbuhan_penerimaan_persen_label: string;
            muzakki_unik_5_tahun: number;
            mustahik_unik_5_tahun: number;
        };
        komposisi_dana?: StackedSegment[];
        per_sumber_dana?: { kode: string; label: string; jenis_dana: string; nilai: number }[];
        penyaluran_per_asnaf?: ChartDatum[];
        penyaluran_per_program?: ChartDatum[];
    };
    riwayat_versi: RiwayatVersiItem[];
    akses: {
        boleh_tulis: boolean;
        boleh_buat: boolean;
        boleh_sah: boolean;
        boleh_cetak: boolean;
        adalah_pembuat: boolean;
    };
}

function badgeStatus(status: string): { label: string; variant: 'draft' | 'final' | 'warning' | 'dibatalkan' } {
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

export default function LaporanKinerjaShow({ laporan, data_kinerja, riwayat_versi, akses }: Props) {
    const breadcrumbs: BreadcrumbItem[] = [
        { title: 'Perencanaan, Keuangan & Pelaporan', href: '/pkp' },
        { title: 'Laporan Kinerja', href: '/pkp/kinerja' },
        { title: `${laporan.periode_label} (v${laporan.versi})`, href: '#' },
    ];

    const isDraft = laporan.status === 'draft';
    const isDisahkan = laporan.status === 'disahkan';
    const bisaSuntingNarasi = isDraft && akses.boleh_tulis;
    const bisaArsipkan = (isDraft && akses.boleh_tulis) || (!isDraft && laporan.status !== 'diarsipkan' && akses.boleh_sah);

    const [pratinjauTerbuka, setPratinjauTerbuka] = React.useState(false);
    const [dialogSahkan, setDialogSahkan] = React.useState(false);
    const [dialogArsip, setDialogArsip] = React.useState(false);
    const [tanggalSah, setTanggalSah] = React.useState(new Date().toISOString().slice(0, 10));
    const [catatanSah, setCatatanSah] = React.useState('');
    const [alasanArsip, setAlasanArsip] = React.useState('');

    const formNarasi = useForm({
        jenis: laporan.jenis,
        tahun_mulai: laporan.tahun_mulai,
        tahun_selesai: laporan.tahun_selesai,
        judul: laporan.judul,
        ringkasan_eksekutif: laporan.ringkasan_eksekutif ?? '',
        analisis_capaian: laporan.analisis_capaian ?? '',
        kendala_tindak_lanjut: laporan.kendala_tindak_lanjut ?? '',
    });

    const simpanDraft = (e?: React.FormEvent) => {
        e?.preventDefault();
        formNarasi.put(route('pkp.kinerja.update', { laporanKinerja: laporan.id }), {
            preserveScroll: true,
        });
    };

    const sahkanLaporan = () => {
        router.post(
            route('pkp.kinerja.sahkan', { laporanKinerja: laporan.id }),
            {
                tanggal_pengesahan: tanggalSah || undefined,
                catatan_pengesahan: catatanSah || undefined,
            },
            {
                preserveScroll: true,
                onSuccess: () => setDialogSahkan(false),
            },
        );
    };

    const buatRevisi = () => {
        router.post(route('pkp.kinerja.revisi', { laporanKinerja: laporan.id }));
    };

    const arsipkanLaporan = () => {
        if (alasanArsip.trim().length < 5) return;
        router.post(
            route('pkp.kinerja.arsipkan', { laporanKinerja: laporan.id }),
            { alasan: alasanArsip },
            {
                preserveScroll: true,
                onSuccess: () => {
                    setDialogArsip(false);
                    setAlasanArsip('');
                },
            },
        );
    };

    const metaStatus = badgeStatus(laporan.status);
    const modeLimaTahun = data_kinerja.mode === 'lima_tahunan';

    const kp = data_kinerja.kinerja_pengumpulan;
    const kd = data_kinerja.kinerja_distribusi;
    const lampiran = data_kinerja.ringkasan_lampiran ?? {};
    const rekapBulanan = data_kinerja.rekap_bulanan ?? [];
    const perTahun = data_kinerja.per_tahun ?? [];
    const ak = data_kinerja.akumulasi;

    const komposisiDana = modeLimaTahun ? (data_kinerja.komposisi_dana ?? []) : (kp?.komposisi_dana ?? []);
    const perSumberDana = modeLimaTahun ? (data_kinerja.per_sumber_dana ?? []) : (kp?.per_sumber_dana ?? []);
    const perAsnaf = modeLimaTahun ? (data_kinerja.penyaluran_per_asnaf ?? []) : (kd?.penyaluran_per_asnaf ?? []);
    const perProgram = modeLimaTahun ? (data_kinerja.penyaluran_per_program ?? []) : (kd?.penyaluran_per_program ?? []);

    const trenLimaTahunChart: ChartDatum[] = perTahun.map((baris) => ({
        label: String(baris.tahun),
        nilai: baris.total_penerimaan,
    }));

    return (
        <AppLayout breadcrumbs={breadcrumbs}>
            <Head title={`${laporan.judul} (v${laporan.versi})`} />

            <div className="mx-auto flex w-full max-w-[1440px] flex-1 flex-col gap-5 p-4 sm:p-6">
                <PageHeader
                    title={laporan.judul}
                    description={`${laporan.jenis_label} · ${laporan.periode_label} · Versi ${laporan.versi} · ${laporan.nomor ? `No. ${laporan.nomor}` : 'Draf belum bernomor'}`}
                    breadcrumbs={breadcrumbs}
                    actions={
                        <div className="flex flex-wrap items-center gap-2">
                            <StatusBadge status={laporan.status} variant={metaStatus.variant} label={metaStatus.label} />

                            {akses.boleh_cetak && (
                                <Button type="button" variant="outline" onClick={() => setPratinjauTerbuka(true)} className="h-9 gap-1.5">
                                    <FileDown className="h-4 w-4" aria-hidden="true" />
                                    <span>{isDraft ? 'Pratinjau PDF (Draf)' : 'Pratinjau PDF Resmi'}</span>
                                </Button>
                            )}

                            {bisaSuntingNarasi && (
                                <Button type="button" variant="outline" onClick={() => simpanDraft()} disabled={formNarasi.processing} className="h-9 gap-1.5">
                                    <Save className="h-4 w-4" aria-hidden="true" />
                                    <span>{formNarasi.processing ? 'Menyimpan...' : 'Simpan Draf'}</span>
                                </Button>
                            )}

                            {isDraft && akses.boleh_sah && (
                                <Button
                                    type="button"
                                    onClick={() => setDialogSahkan(true)}
                                    disabled={akses.adalah_pembuat}
                                    title={akses.adalah_pembuat ? 'Verifikasi berjenjang: penyusun tidak dapat mengesahkan laporannya sendiri.' : undefined}
                                    className="h-9 gap-1.5"
                                >
                                    <CheckCircle2 className="h-4 w-4" aria-hidden="true" />
                                    <span>Sahkan &amp; Terbitkan ke Arsip</span>
                                </Button>
                            )}

                            {isDisahkan && akses.boleh_buat && (
                                <Button type="button" variant="outline" onClick={buatRevisi} className="h-9 gap-1.5">
                                    <GitBranch className="h-4 w-4" aria-hidden="true" />
                                    <span>Buat Versi Revisi</span>
                                </Button>
                            )}

                            {bisaArsipkan && (
                                <Button
                                    type="button"
                                    variant="ghost"
                                    onClick={() => setDialogArsip(true)}
                                    className="text-destructive hover:bg-destructive-soft hover:text-destructive h-9 gap-1.5"
                                >
                                    <Archive className="h-4 w-4" aria-hidden="true" />
                                    <span>Arsipkan</span>
                                </Button>
                            )}
                        </div>
                    }
                />

                {isDraft && akses.boleh_sah && akses.adalah_pembuat && (
                    <div className="bg-warning-soft border-warning/25 text-warning flex items-center gap-2 rounded-xl border px-4 py-2.5 text-xs">
                        <ShieldCheck className="h-4 w-4 shrink-0" aria-hidden="true" />
                        <span>
                            Persetujuan berjenjang aktif: karena Anda menyusun draf ini, pengesahan harus dilakukan oleh pejabat berwenang lain.
                        </span>
                    </div>
                )}

                {isDisahkan && (
                    <div className="bg-success-soft border-success/20 text-success flex flex-wrap items-center justify-between gap-3 rounded-xl border px-4 py-3 text-xs">
                        <div className="flex items-center gap-2">
                            <Lock className="h-4 w-4 shrink-0" aria-hidden="true" />
                            <span>
                                <strong>Laporan Terkunci &amp; Terbit di Arsip Dokumen.</strong> Angka dikunci tetap per tanggal pengesahan{' '}
                                {laporan.tanggal_pengesahan_label ?? '-'}.
                            </span>
                        </div>
                        <div className="flex flex-wrap items-center gap-3 font-medium">
                            <Link href={route('pkp.arsip.index')} className="hover:underline">
                                Buka Arsip Dokumen
                            </Link>
                            {laporan.url_verifikasi && (
                                <a href={laporan.url_verifikasi} target="_blank" rel="noopener noreferrer" className="inline-flex items-center gap-1 hover:underline">
                                    <span>Halaman Verifikasi QR</span>
                                    <ExternalLink className="h-3.5 w-3.5" aria-hidden="true" />
                                </a>
                            )}
                        </div>
                    </div>
                )}

                {laporan.status === 'diarsipkan' && (
                    <div className="bg-surface-subtle border-border text-muted-foreground rounded-xl border px-4 py-3 text-xs">
                        <strong>Diarsipkan</strong> oleh {laporan.pengarsip ?? '-'} pada {laporan.diarsipkan_at ?? '-'}
                        {laporan.alasan_arsip ? ` · Alasan: ${laporan.alasan_arsip}` : ''}
                    </div>
                )}

                <Tabs defaultValue="ringkasan" className="space-y-4">
                    <TabsList>
                        <TabsTrigger value="ringkasan">Ringkasan &amp; Grafik</TabsTrigger>
                        <TabsTrigger value="anggaran">{modeLimaTahun ? 'Tren 5 Tahun & Sumber Dana' : 'Capaian Anggaran & Bulanan'}</TabsTrigger>
                        <TabsTrigger value="narasi">Narasi Laporan</TabsTrigger>
                        <TabsTrigger value="riwayat">Pengesahan &amp; Riwayat Versi</TabsTrigger>
                    </TabsList>

                    {/* Tab 1: Ringkasan & Grafik */}
                    <TabsContent value="ringkasan" className="space-y-4">
                        <div className="text-muted-foreground flex flex-wrap items-center justify-between gap-2 text-xs">
                            <span>
                                Sumber angka:{' '}
                                <strong className="text-foreground">
                                    {data_kinerja.sumber_data === 'snapshot' ? 'Data Terkunci (Disahkan)' : 'Agregasi Langsung (Draf Berjalan)'}
                                </strong>
                            </span>
                            <span>Pemutakhiran: {data_kinerja.diperbarui_pada ?? '-'}</span>
                        </div>

                        {!modeLimaTahun ? (
                            <>
                                <div className="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
                                    <div className="bg-card border-border min-w-0 rounded-2xl border p-4 shadow-xs">
                                        <span className="text-muted-foreground text-xs font-medium">Target Rencana Penerimaan ZIS</span>
                                        <div className="text-foreground mt-1.5">
                                            <NominalRupiah nilai={lampiran.L2?.target_rkat ?? 0} />
                                        </div>
                                        <div className="text-muted-foreground mt-1 text-xs tabular-nums">
                                            Capaian target: {lampiran.L2?.persen_label ?? '-'}
                                        </div>
                                    </div>
                                    <div className="bg-card border-border min-w-0 rounded-2xl border p-4 shadow-xs">
                                        <span className="text-muted-foreground text-xs font-medium">Penerimaan Final</span>
                                        <div className="mt-1.5">
                                            <NominalRupiah nilai={kp?.total_penerimaan ?? 0} className="text-success" />
                                        </div>
                                        <div className="text-muted-foreground mt-1 text-xs tabular-nums">
                                            {formatAngka(kp?.jumlah_transaksi ?? 0)} transaksi · {formatAngka(kp?.muzakki_menyetor ?? 0)} muzakki
                                        </div>
                                    </div>
                                    <div className="bg-card border-border min-w-0 rounded-2xl border p-4 shadow-xs">
                                        <span className="text-muted-foreground text-xs font-medium">Penyaluran Dicairkan</span>
                                        <div className="text-foreground mt-1.5">
                                            <NominalRupiah nilai={kd?.total_penyaluran ?? 0} />
                                        </div>
                                        <div className="text-muted-foreground mt-1 text-xs tabular-nums">
                                            {formatAngka(kd?.jumlah_transaksi ?? 0)} transaksi · {formatOrang(kd?.mustahik_terbantu ?? 0)}
                                        </div>
                                    </div>
                                    <div className="bg-card border-border min-w-0 rounded-2xl border p-4 shadow-xs">
                                        <span className="text-muted-foreground text-xs font-medium">Rasio Penyaluran</span>
                                        <div className="text-foreground mt-1.5 text-2xl font-semibold tabular-nums">
                                            {kd?.rasio_penyaluran_label ?? '-'}
                                        </div>
                                        <div className="text-muted-foreground mt-1 text-xs tabular-nums">
                                            UPZ setor: {formatAngka(kp?.upz_menyetor ?? 0)}/{formatAngka(kp?.total_upz_aktif ?? 0)}
                                        </div>
                                    </div>
                                </div>

                                <div className="grid gap-4 lg:grid-cols-12">
                                    <div className="lg:col-span-7">
                                        <LineTrendChart title="Tren Penerimaan Bulanan" data={kp?.tren_bulanan ?? []} isCurrency />
                                    </div>
                                    <div className="space-y-4 lg:col-span-5">
                                        <StackedBarChart title="Komposisi Jenis Dana" segments={komposisiDana} />
                                        <BarComparisonChart title="Penyaluran per Program" data={perProgram.slice(0, 6)} isCurrency height={175} />
                                    </div>
                                </div>
                            </>
                        ) : (
                            <>
                                <div className="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
                                    <div className="bg-card border-border min-w-0 rounded-2xl border p-4 shadow-xs">
                                        <span className="text-muted-foreground text-xs font-medium">Akumulasi Penerimaan (5 Thn)</span>
                                        <div className="mt-1.5">
                                            <NominalRupiah nilai={ak?.total_penerimaan ?? 0} className="text-success" />
                                        </div>
                                        <div className="text-muted-foreground mt-1 text-xs tabular-nums">
                                            Pertumbuhan: {ak?.pertumbuhan_penerimaan_persen_label ?? '-'}
                                        </div>
                                    </div>
                                    <div className="bg-card border-border min-w-0 rounded-2xl border p-4 shadow-xs">
                                        <span className="text-muted-foreground text-xs font-medium">Akumulasi Penyaluran (5 Thn)</span>
                                        <div className="text-foreground mt-1.5">
                                            <NominalRupiah nilai={ak?.total_penyaluran ?? 0} />
                                        </div>
                                        <div className="text-muted-foreground mt-1 text-xs tabular-nums">
                                            Rasio penyaluran: {ak?.rasio_penyaluran_label ?? '-'}
                                        </div>
                                    </div>
                                    <div className="bg-card border-border min-w-0 rounded-2xl border p-4 shadow-xs">
                                        <span className="text-muted-foreground text-xs font-medium">Capaian Penerimaan (5 Thn)</span>
                                        <div className="text-foreground mt-1.5 text-2xl font-semibold tabular-nums">
                                            {ak?.persen_l2_label ?? '-'}
                                        </div>
                                        <div className="text-muted-foreground mt-1 text-xs whitespace-nowrap tabular-nums">
                                            Target penerimaan: {formatRupiah(ak?.total_target_l2 ?? 0)}
                                        </div>
                                    </div>
                                    <div className="bg-card border-border min-w-0 rounded-2xl border p-4 shadow-xs">
                                        <span className="text-muted-foreground text-xs font-medium">Jangkauan Unik 5 Tahun</span>
                                        <div className="text-foreground mt-1.5 text-2xl font-semibold tabular-nums">
                                            {formatAngka(ak?.muzakki_unik_5_tahun ?? 0)} / {formatAngka(ak?.mustahik_unik_5_tahun ?? 0)}
                                        </div>
                                        <div className="text-muted-foreground mt-1 text-xs">Muzakki / Mustahik terbantu</div>
                                    </div>
                                </div>

                                <div className="grid gap-4 lg:grid-cols-12">
                                    <div className="lg:col-span-7">
                                        <BarComparisonChart
                                            title={`Tren Penerimaan per Tahun (${laporan.tahun_mulai}–${laporan.tahun_selesai})`}
                                            data={trenLimaTahunChart}
                                            isCurrency
                                        />
                                    </div>
                                    <div className="lg:col-span-5">
                                        <StackedBarChart title="Komposisi Jenis Dana (5 Tahun)" segments={komposisiDana} />
                                    </div>
                                </div>
                            </>
                        )}

                        <div className="grid gap-4 md:grid-cols-2">
                            <section className="bg-card border-border rounded-2xl border p-5 shadow-xs">
                                <h2 className="text-foreground text-sm font-semibold">Penyaluran per Asnaf / Non-Zakat</h2>
                                <div className="mt-3 overflow-x-auto">
                                    <table className="w-full text-left text-xs">
                                        <thead>
                                            <tr className="border-border text-muted-foreground border-b uppercase">
                                                <th className="pb-2">Asnaf / Kelompok</th>
                                                <th className="pb-2 text-right">Nominal Dicairkan</th>
                                            </tr>
                                        </thead>
                                        <tbody className="divide-border divide-y">
                                            {perAsnaf.length === 0 ? (
                                                <tr>
                                                    <td colSpan={2} className="text-muted-foreground py-4 text-center">
                                                        Belum ada penyaluran dicairkan pada periode ini.
                                                    </td>
                                                </tr>
                                            ) : (
                                                perAsnaf.map((a) => (
                                                    <tr key={a.label}>
                                                        <td className="py-2 font-medium">{a.label}</td>
                                                        <td className="py-2 text-right font-medium tabular-nums">{formatRupiah(a.nilai)}</td>
                                                    </tr>
                                                ))
                                            )}
                                        </tbody>
                                    </table>
                                </div>
                            </section>

                            <section className="bg-card border-border rounded-2xl border p-5 shadow-xs">
                                <h2 className="text-foreground text-sm font-semibold">Penyaluran per Program</h2>
                                <div className="mt-3 overflow-x-auto">
                                    <table className="w-full text-left text-xs">
                                        <thead>
                                            <tr className="border-border text-muted-foreground border-b uppercase">
                                                <th className="pb-2">Program</th>
                                                <th className="pb-2 text-right">Nominal Dicairkan</th>
                                            </tr>
                                        </thead>
                                        <tbody className="divide-border divide-y">
                                            {perProgram.length === 0 ? (
                                                <tr>
                                                    <td colSpan={2} className="text-muted-foreground py-4 text-center">
                                                        Belum ada penyaluran dicairkan pada periode ini.
                                                    </td>
                                                </tr>
                                            ) : (
                                                perProgram.map((pr) => (
                                                    <tr key={pr.label}>
                                                        <td className="py-2 font-medium">{pr.label}</td>
                                                        <td className="py-2 text-right font-medium tabular-nums">{formatRupiah(pr.nilai)}</td>
                                                    </tr>
                                                ))
                                            )}
                                        </tbody>
                                    </table>
                                </div>
                            </section>
                        </div>
                    </TabsContent>

                    {/* Tab 2: Capaian Anggaran / Tren 5 Tahun */}
                    <TabsContent value="anggaran" className="space-y-4">
                        {!modeLimaTahun ? (
                            <>
                                <section className="bg-card border-border rounded-2xl border p-5 shadow-xs">
                                    <h2 className="text-foreground text-base font-semibold">Ringkasan Capaian RKAT dan Realisasi</h2>
                                    <div className="mt-3 overflow-x-auto">
                                        <table className="w-full text-left text-sm">
                                            <thead>
                                                <tr className="border-border text-muted-foreground border-b text-[11px] font-semibold tracking-wider uppercase">
                                                    <th className="pb-2">Bagian RKAT</th>
                                                    <th className="pb-2 text-right">Target RKAT</th>
                                                    <th className="pb-2 text-right">Realisasi</th>
                                                    <th className="pb-2 text-right">Capaian</th>
                                                </tr>
                                            </thead>
                                            <tbody className="divide-border divide-y">
                                                {DAFTAR_BAGIAN_RKAT.map((l) => {
                                                    const row = lampiran[l.kode] ?? { target_rkat: 0, realisasi: 0, selisih: 0, persen: null, persen_label: '-' };
                                                    const adalahOrang = row.tipe_nilai === 'orang' || l.kode === 'L5';
                                                    return (
                                                        <tr key={l.kode}>
                                                            <td className="py-2.5 font-medium">{l.nama}</td>
                                                            <td className="py-2.5 text-right whitespace-nowrap tabular-nums">
                                                                {adalahOrang ? formatOrang(row.target_rkat) : formatRupiah(row.target_rkat)}
                                                            </td>
                                                            <td className="py-2.5 text-right font-medium whitespace-nowrap tabular-nums">
                                                                {adalahOrang ? formatOrang(row.realisasi) : formatRupiah(row.realisasi)}
                                                            </td>
                                                            <td className="py-2.5 text-right tabular-nums">{row.persen_label}</td>
                                                        </tr>
                                                    );
                                                })}
                                            </tbody>
                                        </table>
                                    </div>
                                </section>

                                <section className="bg-card border-border rounded-2xl border p-5 shadow-xs">
                                    <h2 className="text-foreground text-base font-semibold">Rekapitulasi Bulanan</h2>
                                    <div className="mt-3 overflow-x-auto">
                                        <table className="w-full text-left text-sm">
                                            <thead>
                                                <tr className="border-border text-muted-foreground border-b text-[11px] font-semibold tracking-wider uppercase">
                                                    <th className="pb-2">Bulan</th>
                                                    <th className="pb-2 text-right">Transaksi Terima</th>
                                                    <th className="pb-2 text-right">Penerimaan</th>
                                                    <th className="pb-2 text-right">Transaksi Salur</th>
                                                    <th className="pb-2 text-right">Penyaluran</th>
                                                </tr>
                                            </thead>
                                            <tbody className="divide-border divide-y">
                                                {rekapBulanan.map((b) => (
                                                    <tr key={b.bulan}>
                                                        <td className="py-2 font-medium">{b.label}</td>
                                                        <td className="py-2 text-right tabular-nums">{formatAngka(b.transaksi_terima)}</td>
                                                        <td className="py-2 text-right tabular-nums">{formatRupiah(b.penerimaan)}</td>
                                                        <td className="py-2 text-right tabular-nums">{formatAngka(b.transaksi_salur)}</td>
                                                        <td className="py-2 text-right tabular-nums">{formatRupiah(b.penyaluran)}</td>
                                                    </tr>
                                                ))}
                                            </tbody>
                                        </table>
                                    </div>
                                </section>
                            </>
                        ) : (
                            <section className="bg-card border-border rounded-2xl border p-5 shadow-xs">
                                <h2 className="text-foreground text-base font-semibold">
                                    Perbandingan Kinerja per Tahun ({laporan.tahun_mulai}–{laporan.tahun_selesai})
                                </h2>
                                <div className="mt-3 overflow-x-auto">
                                    <table className="w-full text-left text-sm">
                                        <thead>
                                            <tr className="border-border text-muted-foreground border-b text-[11px] font-semibold tracking-wider uppercase">
                                                <th className="pb-2">Tahun</th>
                                                <th className="pb-2 text-right">Target Penerimaan</th>
                                                <th className="pb-2 text-right">Penerimaan Final</th>
                                                <th className="pb-2 text-right">Capaian</th>
                                                <th className="pb-2 text-right">Penyaluran</th>
                                                <th className="pb-2 text-right">Rasio Penyaluran</th>
                                                <th className="pb-2 text-right">Muzakki / Mustahik</th>
                                            </tr>
                                        </thead>
                                        <tbody className="divide-border divide-y">
                                            {perTahun.map((b) => (
                                                <tr key={b.tahun}>
                                                    <td className="py-2.5 font-semibold tabular-nums">{b.tahun}</td>
                                                    <td className="py-2.5 text-right tabular-nums">{formatRupiah(b.target_rkat_l2)}</td>
                                                    <td className="py-2.5 text-right font-medium tabular-nums">{formatRupiah(b.total_penerimaan)}</td>
                                                    <td className="py-2.5 text-right tabular-nums">{b.persen_l2_label}</td>
                                                    <td className="py-2.5 text-right tabular-nums">{formatRupiah(b.total_penyaluran)}</td>
                                                    <td className="py-2.5 text-right tabular-nums">{b.rasio_penyaluran_label}</td>
                                                    <td className="py-2.5 text-right tabular-nums">
                                                        {formatAngka(b.muzakki_menyetor)} / {formatAngka(b.mustahik_terbantu)}
                                                    </td>
                                                </tr>
                                            ))}
                                        </tbody>
                                    </table>
                                </div>
                            </section>
                        )}

                        <section className="bg-card border-border rounded-2xl border p-5 shadow-xs">
                            <h2 className="text-foreground text-base font-semibold">Rincian Penerimaan per Sumber Dana</h2>
                            <div className="mt-3 overflow-x-auto">
                                <table className="w-full text-left text-sm">
                                    <thead>
                                        <tr className="border-border text-muted-foreground border-b text-[11px] font-semibold tracking-wider uppercase">
                                            <th className="pb-2">Kode</th>
                                            <th className="pb-2">Jenis Dana</th>
                                            <th className="pb-2">Sumber Dana</th>
                                            <th className="pb-2 text-right">Nominal</th>
                                        </tr>
                                    </thead>
                                    <tbody className="divide-border divide-y">
                                        {perSumberDana.map((sd) => (
                                            <tr key={sd.kode}>
                                                <td className="py-2 font-mono text-xs font-medium">{sd.kode}</td>
                                                <td className="py-2">{sd.jenis_dana}</td>
                                                <td className="py-2 font-medium">{sd.label}</td>
                                                <td className="py-2 text-right font-medium tabular-nums">{formatRupiah(sd.nilai)}</td>
                                            </tr>
                                        ))}
                                    </tbody>
                                </table>
                            </div>
                        </section>
                    </TabsContent>

                    {/* Tab 3: Narasi Laporan */}
                    <TabsContent value="narasi">
                        <form onSubmit={simpanDraft} className="bg-card border-border space-y-5 rounded-2xl border p-5 shadow-xs">
                            <div className="space-y-1.5">
                                <Label htmlFor="narasi-judul">Judul Laporan</Label>
                                {bisaSuntingNarasi ? (
                                    <Input
                                        id="narasi-judul"
                                        value={formNarasi.data.judul}
                                        onChange={(e) => formNarasi.setData('judul', e.target.value)}
                                        required
                                    />
                                ) : (
                                    <p className="text-foreground text-sm font-medium">{laporan.judul}</p>
                                )}
                                {formNarasi.errors.judul && <p className="text-destructive text-xs">{formNarasi.errors.judul}</p>}
                            </div>

                            <div className="space-y-1.5">
                                <Label htmlFor="narasi-ringkasan">1. Ringkasan Eksekutif</Label>
                                {bisaSuntingNarasi ? (
                                    <textarea
                                        id="narasi-ringkasan"
                                        rows={5}
                                        value={formNarasi.data.ringkasan_eksekutif}
                                        onChange={(e) => formNarasi.setData('ringkasan_eksekutif', e.target.value)}
                                        placeholder="Ringkasan capaian strategis pengumpulan, pendistribusian, dan tata kelola..."
                                        className="border-input bg-card placeholder:text-muted-foreground focus-visible:ring-ring flex min-h-28 w-full rounded-md border px-3 py-2 text-sm focus-visible:ring-2 focus-visible:outline-hidden"
                                    />
                                ) : (
                                    <div className="bg-surface-subtle border-border rounded-xl border p-4 text-sm whitespace-pre-line">
                                        {laporan.ringkasan_eksekutif || 'Belum ada catatan ringkasan eksekutif.'}
                                    </div>
                                )}
                            </div>

                            <div className="space-y-1.5">
                                <Label htmlFor="narasi-analisis">2. Analisis Capaian</Label>
                                {bisaSuntingNarasi ? (
                                    <textarea
                                        id="narasi-analisis"
                                        rows={5}
                                        value={formNarasi.data.analisis_capaian}
                                        onChange={(e) => formNarasi.setData('analisis_capaian', e.target.value)}
                                        placeholder="Penjelasan kesesuaian realisasi terhadap target RKAT, efektivitas program, dan rasio penyaluran..."
                                        className="border-input bg-card placeholder:text-muted-foreground focus-visible:ring-ring flex min-h-28 w-full rounded-md border px-3 py-2 text-sm focus-visible:ring-2 focus-visible:outline-hidden"
                                    />
                                ) : (
                                    <div className="bg-surface-subtle border-border rounded-xl border p-4 text-sm whitespace-pre-line">
                                        {laporan.analisis_capaian || 'Belum ada catatan analisis capaian.'}
                                    </div>
                                )}
                            </div>

                            <div className="space-y-1.5">
                                <Label htmlFor="narasi-kendala">3. Kendala &amp; Rencana Tindak Lanjut</Label>
                                {bisaSuntingNarasi ? (
                                    <textarea
                                        id="narasi-kendala"
                                        rows={5}
                                        value={formNarasi.data.kendala_tindak_lanjut}
                                        onChange={(e) => formNarasi.setData('kendala_tindak_lanjut', e.target.value)}
                                        placeholder="Kendala operasional di lapangan dan rekomendasi perbaikan periode berikutnya..."
                                        className="border-input bg-card placeholder:text-muted-foreground focus-visible:ring-ring flex min-h-28 w-full rounded-md border px-3 py-2 text-sm focus-visible:ring-2 focus-visible:outline-hidden"
                                    />
                                ) : (
                                    <div className="bg-surface-subtle border-border rounded-xl border p-4 text-sm whitespace-pre-line">
                                        {laporan.kendala_tindak_lanjut || 'Belum ada catatan kendala dan tindak lanjut.'}
                                    </div>
                                )}
                            </div>

                            {bisaSuntingNarasi && (
                                <div className="flex justify-end">
                                    <Button type="submit" disabled={formNarasi.processing} className="h-9 gap-1.5">
                                        <Save className="h-4 w-4" aria-hidden="true" />
                                        <span>{formNarasi.processing ? 'Menyimpan...' : 'Simpan Perubahan Draf'}</span>
                                    </Button>
                                </div>
                            )}
                        </form>
                    </TabsContent>

                    {/* Tab 4: Pengesahan & Riwayat Versi */}
                    <TabsContent value="riwayat" className="space-y-4">
                        <section className="bg-card border-border rounded-2xl border p-5 shadow-xs">
                            <h2 className="text-foreground text-base font-semibold">Informasi Pengesahan &amp; Arsip</h2>
                            <dl className="mt-4 grid gap-4 text-sm sm:grid-cols-2 lg:grid-cols-3">
                                <div>
                                    <dt className="text-muted-foreground text-xs">Penyusun</dt>
                                    <dd className="text-foreground mt-0.5 font-medium">{laporan.pembuat ?? '-'}</dd>
                                </div>
                                <div>
                                    <dt className="text-muted-foreground text-xs">Pengesah (Persetujuan Berjenjang)</dt>
                                    <dd className="text-foreground mt-0.5 font-medium">{laporan.pengesah ?? 'Belum disahkan'}</dd>
                                </div>
                                <div>
                                    <dt className="text-muted-foreground text-xs">Tanggal Pengesahan</dt>
                                    <dd className="text-foreground mt-0.5 font-medium tabular-nums">
                                        {laporan.tanggal_pengesahan_label ?? '-'} {laporan.disahkan_at ? `(${laporan.disahkan_at})` : ''}
                                    </dd>
                                </div>
                                <div>
                                    <dt className="text-muted-foreground text-xs">Nomor Dokumen Resmi</dt>
                                    <dd className="text-foreground mt-0.5 font-medium">{laporan.nomor ?? 'Belum diterbitkan'}</dd>
                                </div>
                                <div>
                                    <dt className="text-muted-foreground text-xs">Integrasi Arsip Dokumen (PPID)</dt>
                                    <dd className="text-foreground mt-0.5 font-medium">
                                        {laporan.dokumen_arsip ? (
                                            <a
                                                href={laporan.dokumen_arsip.url_lihat}
                                                target="_blank"
                                                rel="noopener noreferrer"
                                                className="text-primary inline-flex items-center gap-1 hover:underline"
                                            >
                                                <span>{laporan.dokumen_arsip.nama_berkas ?? 'Berkas Arsip'}</span>
                                                <ExternalLink className="h-3.5 w-3.5" aria-hidden="true" />
                                            </a>
                                        ) : (
                                            'Otomatis dibuat saat pengesahan'
                                        )}
                                    </dd>
                                </div>
                                <div>
                                    <dt className="text-muted-foreground text-xs">Catatan Pengesahan</dt>
                                    <dd className="text-foreground mt-0.5">{laporan.catatan_pengesahan ?? '-'}</dd>
                                </div>
                            </dl>
                        </section>

                        <section className="bg-card border-border rounded-2xl border p-5 shadow-xs">
                            <h2 className="text-foreground text-base font-semibold">Riwayat Versi Laporan</h2>
                            <div className="mt-3 overflow-x-auto">
                                <table className="w-full text-left text-sm">
                                    <thead>
                                        <tr className="border-border text-muted-foreground border-b text-[11px] font-semibold tracking-wider uppercase">
                                            <th className="pb-2">Versi</th>
                                            <th className="pb-2">Nomor</th>
                                            <th className="pb-2">Status</th>
                                            <th className="pb-2">Penyusun</th>
                                            <th className="pb-2">Pengesah</th>
                                            <th className="pb-2 text-right">Aksi</th>
                                        </tr>
                                    </thead>
                                    <tbody className="divide-border divide-y">
                                        {riwayat_versi.map((v) => {
                                            const st = badgeStatus(v.status);
                                            return (
                                                <tr key={v.id}>
                                                    <td className="py-2.5 font-medium tabular-nums">
                                                        v{v.versi} {v.aktif_sekarang ? '(sedang dibuka)' : ''}
                                                    </td>
                                                    <td className="py-2.5 text-xs">{v.nomor ?? 'Draf'}</td>
                                                    <td className="py-2.5">
                                                        <StatusBadge status={v.status} variant={st.variant} label={st.label} />
                                                    </td>
                                                    <td className="py-2.5 text-xs">{v.pembuat ?? '-'}</td>
                                                    <td className="py-2.5 text-xs">
                                                        {v.pengesah ? `${v.pengesah} (${v.tanggal_pengesahan_label ?? '-'})` : '-'}
                                                    </td>
                                                    <td className="py-2.5 text-right">
                                                        {!v.aktif_sekarang && (
                                                            <Button asChild variant="outline" size="sm" className="h-8 text-xs">
                                                                <Link href={v.url_detail}>Buka v{v.versi}</Link>
                                                            </Button>
                                                        )}
                                                    </td>
                                                </tr>
                                            );
                                        })}
                                    </tbody>
                                </table>
                            </div>
                        </section>
                    </TabsContent>
                </Tabs>
            </div>

            <PratinjauPdfModal
                terbuka={pratinjauTerbuka}
                onTutup={() => setPratinjauTerbuka(false)}
                judul={laporan.judul}
                subjudul={`${laporan.jenis_label} · ${laporan.periode_label} · v${laporan.versi}`}
                urlLihat={laporan.url_pdf}
                urlUnduh={laporan.url_pdf}
            />

            {/* Konfirmasi Pengesahan */}
            <AlertDialog open={dialogSahkan} onOpenChange={setDialogSahkan}>
                <AlertDialogContent>
                    <AlertDialogHeader>
                        <AlertDialogTitle>Sahkan &amp; Terbitkan Laporan Kinerja?</AlertDialogTitle>
                        <AlertDialogDescription>
                            Angka realisasi RKAT dan transaksi akan dikunci tetap, dokumen tidak dapat diubah lagi, serta PDF resmi otomatis
                            diterbitkan ke Arsip Dokumen dan Portal Pimpinan.
                        </AlertDialogDescription>
                    </AlertDialogHeader>

                    <div className="space-y-3 py-2">
                        <div className="space-y-1.5">
                            <Label htmlFor="tgl-sah-kinerja">Tanggal Pengesahan</Label>
                            <DatePicker id="tgl-sah-kinerja" value={tanggalSah} onChange={setTanggalSah} />
                        </div>
                        <div className="space-y-1.5">
                            <Label htmlFor="catatan-sah-kinerja">Catatan Pengesahan (opsional)</Label>
                            <textarea
                                id="catatan-sah-kinerja"
                                rows={3}
                                value={catatanSah}
                                onChange={(e) => setCatatanSah(e.target.value)}
                                placeholder="Catatan pimpinan saat pengesahan..."
                                className="border-input bg-card placeholder:text-muted-foreground focus-visible:ring-ring flex min-h-20 w-full rounded-md border px-3 py-2 text-sm focus-visible:ring-2 focus-visible:outline-hidden"
                            />
                        </div>
                    </div>

                    <AlertDialogFooter>
                        <AlertDialogCancel>Batal</AlertDialogCancel>
                        <AlertDialogAction onClick={sahkanLaporan}>Sahkan Laporan</AlertDialogAction>
                    </AlertDialogFooter>
                </AlertDialogContent>
            </AlertDialog>

            {/* Konfirmasi Pengarsipan */}
            <AlertDialog open={dialogArsip} onOpenChange={setDialogArsip}>
                <AlertDialogContent>
                    <AlertDialogHeader>
                        <AlertDialogTitle>Arsipkan Laporan Kinerja?</AlertDialogTitle>
                        <AlertDialogDescription>
                            Laporan Kinerja tidak dihapus dari basis data. Bila sudah diterbitkan ke Arsip Dokumen, berkas di portal
                            pimpinan ikut dicabut.
                        </AlertDialogDescription>
                    </AlertDialogHeader>

                    <div className="space-y-1.5 py-2">
                        <Label htmlFor="alasan-arsip-kinerja">Alasan Pengarsipan (wajib, min. 5 karakter)</Label>
                        <textarea
                            id="alasan-arsip-kinerja"
                            rows={3}
                            value={alasanArsip}
                            onChange={(e) => setAlasanArsip(e.target.value)}
                            placeholder="Tuliskan alasan pengarsipan..."
                            className="border-input bg-card placeholder:text-muted-foreground focus-visible:ring-ring flex min-h-20 w-full rounded-md border px-3 py-2 text-sm focus-visible:ring-2 focus-visible:outline-hidden"
                        />
                    </div>

                    <AlertDialogFooter>
                        <AlertDialogCancel>Batal</AlertDialogCancel>
                        <AlertDialogAction
                            onClick={arsipkanLaporan}
                            disabled={alasanArsip.trim().length < 5}
                            className="bg-destructive text-white hover:bg-destructive/90"
                        >
                            Arsipkan Laporan
                        </AlertDialogAction>
                    </AlertDialogFooter>
                </AlertDialogContent>
            </AlertDialog>
        </AppLayout>
    );
}
