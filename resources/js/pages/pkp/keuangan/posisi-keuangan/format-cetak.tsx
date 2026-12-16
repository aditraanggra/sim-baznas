import { EmptyState, PageHeader, PratinjauPdfModal, StatusBadge } from '@/components/app';
import { Button } from '@/components/ui/button';
import { Label } from '@/components/ui/label';
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';
import AppLayout from '@/layouts/app-layout';
import { formatAngka, formatRupiah } from '@/lib/format';
import { labelStatusUmum } from '@/lib/rkat-label';
import { type BreadcrumbItem } from '@/types';
import { Head, Link, router } from '@inertiajs/react';
import { Edit3, FileDown, FileSpreadsheet, Landmark, Printer } from 'lucide-react';
import * as React from 'react';

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Perencanaan, Keuangan & Pelaporan', href: '/pkp' },
    { title: 'Keuangan', href: '/pkp/keuangan' },
    { title: 'Format Cetak Posisi Keuangan', href: '/pkp/keuangan/posisi-keuangan/format-cetak' },
];

interface DaftarLaporanItem {
    id: number;
    tanggal_periode: string;
    tanggal_cutoff: string;
    periode_label: string;
    status: 'draft' | 'final' | 'arsip';
    jumlah_saldo_dana: number;
    selisih: number;
    seimbang: boolean;
}

interface LaporanCetak {
    id: number;
    uuid: string;
    tanggal_periode: string;
    tanggal_cutoff: string;
    periode_label: string;
    cutoff_label_upper: string;
    status: 'draft' | 'final' | 'arsip';
    catatan: string | null;
    saldo_awal: number;
    penerimaan_items: { id: number; urutan: number; uraian: string; nominal: number }[];
    jumlah_penerimaan: number;
    jumlah_posisi_keuangan: number;
    pengeluaran_items: { id: number; urutan: number; uraian: string; nominal: number }[];
    jumlah_pengeluaran: number;
    kas_bank: number;
    kas_tunai: number;
    jumlah_saldo_dana: number;
    selisih: number;
    seimbang: boolean;
    pembuat: string;
    difinalkan_oleh: string | null;
    difinalkan_at: string | null;
}

interface Props {
    daftar_laporan: DaftarLaporanItem[];
    laporan: LaporanCetak | null;
    tampilkan_arsip: boolean;
    hak_akses: {
        kelola: boolean;
        buka_kunci: boolean;
    };
}

function formatNilaiCetak(nilai: number): string {
    if (nilai === 0) return '-';
    if (nilai < 0) return `(${formatAngka(Math.abs(nilai))})`;
    return formatAngka(nilai);
}

export default function FormatCetakPosisiKeuangan({ daftar_laporan = [], laporan, tampilkan_arsip, hak_akses }: Props) {
    const [pratinjauTerbuka, setPratinjauTerbuka] = React.useState(false);

    const pilihLaporan = (idStr: string) => {
        router.get(route('pkp.keuangan.posisi.format-cetak'), {
            id: Number(idStr),
            tampilkan_arsip: tampilkan_arsip ? 1 : undefined,
        });
    };

    const toggleTampilkanArsip = () => {
        router.get(route('pkp.keuangan.posisi.format-cetak'), {
            id: laporan?.id ?? undefined,
            tampilkan_arsip: tampilkan_arsip ? undefined : 1,
        });
    };

    return (
        <AppLayout breadcrumbs={breadcrumbs}>
            <Head title="Format Cetak Posisi Keuangan" />

            <div className="mx-auto flex w-full max-w-[1440px] flex-1 flex-col gap-5 p-4 sm:p-6">
                <PageHeader
                    title="Format Cetak Posisi Keuangan"
                    description="Pratinjau dan ekspor resmi Laporan Pengelolaan dan Saldo Dana (Posisi Keuangan) dari data Saldo Rekening."
                    breadcrumbs={breadcrumbs}
                    actions={
                        laporan ? (
                            <div className="flex flex-wrap items-center gap-2">
                                {hak_akses.kelola && (
                                    <Button asChild variant="outline" className="h-9 gap-1.5">
                                        <Link href={route('pkp.keuangan.posisi.saldo-rekening', { id: laporan.id })}>
                                            <Edit3 className="h-4 w-4" aria-hidden="true" />
                                            <span>{laporan.status === 'draft' ? 'Edit di Saldo Rekening' : 'Lihat Detail Input'}</span>
                                        </Link>
                                    </Button>
                                )}
                                <Button type="button" variant="outline" className="h-9 gap-1.5" onClick={() => setPratinjauTerbuka(true)}>
                                    <Printer className="h-4 w-4" aria-hidden="true" />
                                    <span>Pratinjau PDF</span>
                                </Button>
                                <Button asChild variant="outline" className="h-9 gap-1.5">
                                    <a href={route('pkp.keuangan.posisi.excel', laporan.id)}>
                                        <FileSpreadsheet className="h-4 w-4" aria-hidden="true" />
                                        <span>Unduh Excel</span>
                                    </a>
                                </Button>
                                <Button asChild className="h-9 gap-1.5">
                                    <a href={route('pkp.keuangan.posisi.pdf', laporan.id)}>
                                        <FileDown className="h-4 w-4" aria-hidden="true" />
                                        <span>Unduh PDF</span>
                                    </a>
                                </Button>
                            </div>
                        ) : (
                            hak_akses.kelola && (
                                <Button asChild className="h-9 gap-1.5">
                                    <Link href={route('pkp.keuangan.posisi.saldo-rekening', { baru: 1 })}>
                                        <Landmark className="h-4 w-4" aria-hidden="true" />
                                        <span>Isi Saldo Rekening</span>
                                    </Link>
                                </Button>
                            )
                        )
                    }
                />

                {/* Bar Pemilih Laporan */}
                <div className="bg-card border-border flex flex-col gap-3 rounded-2xl border p-4 shadow-sm sm:flex-row sm:items-end sm:justify-between">
                    <div className="flex flex-1 flex-col gap-1.5 sm:max-w-md">
                        <Label htmlFor="format-cetak-pilih" className="text-xs">
                            Pilih Periode Laporan
                        </Label>
                        <Select
                            value={laporan ? String(laporan.id) : ''}
                            disabled={daftar_laporan.length === 0}
                            onValueChange={pilihLaporan}
                        >
                            <SelectTrigger id="format-cetak-pilih" className="h-9">
                                <SelectValue placeholder="Belum ada dokumen posisi keuangan" />
                            </SelectTrigger>
                            <SelectContent>
                                {daftar_laporan.map((item) => (
                                    <SelectItem key={item.id} value={String(item.id)}>
                                        {item.periode_label} ({labelStatusUmum(item.status)}) : {formatRupiah(item.jumlah_saldo_dana)}
                                    </SelectItem>
                                ))}
                            </SelectContent>
                        </Select>
                    </div>

                    <div className="flex flex-wrap items-center gap-2">
                        <Button type="button" variant="outline" size="sm" className="h-9" onClick={toggleTampilkanArsip}>
                            {tampilkan_arsip ? 'Sembunyikan Arsip' : 'Tampilkan Arsip'}
                        </Button>
                        {laporan && (
                            <StatusBadge
                                status={labelStatusUmum(laporan.status)}
                                variant={laporan.status === 'final' ? 'success' : laporan.status === 'arsip' ? 'draft' : 'warning'}
                                label={labelStatusUmum(laporan.status)}
                            />
                        )}
                    </div>
                </div>

                {!laporan ? (
                    <EmptyState
                        title="Belum ada data Posisi Keuangan"
                        description="Silakan isi data posisi keuangan dan saldo rekening terlebih dahulu melalui menu Saldo Rekening."
                        actionLabel={hak_akses.kelola ? 'Input Saldo Rekening' : undefined}
                        actionHref={hak_akses.kelola ? route('pkp.keuangan.posisi.saldo-rekening', { baru: 1 }) : undefined}
                    />
                ) : (
                    <div className="space-y-6">
                        {/* Lembar Pratinjau 1:1 sesuai Format Cetak Resmi */}
                        <div className="bg-card border-border relative mx-auto w-full max-w-[920px] overflow-x-auto rounded-2xl border p-6 shadow-sm sm:p-10">
                            {laporan.status === 'draft' && (
                                <div
                                    aria-hidden="true"
                                    className="pointer-events-none absolute inset-0 flex items-center justify-center overflow-hidden select-none"
                                >
                                    <span className="-rotate-25 text-7xl font-semibold tracking-widest text-emerald-900/10">
                                        DRAFT
                                    </span>
                                </div>
                            )}

                            {/* Kop Judul Laporan */}
                            <div className="relative mb-6 flex flex-col items-center gap-4 sm:flex-row sm:items-center">
                                <img
                                    src="/images/logo-baznas.png"
                                    alt="Logo BAZNAS Kabupaten Cianjur"
                                    width={88}
                                    height={88}
                                    className="h-auto w-20 shrink-0 object-contain"
                                />
                                <div className="flex-1 text-center sm:pr-12">
                                    <h2 className="text-lg font-semibold tracking-wide text-[#005826] uppercase sm:text-xl">
                                        LAPORAN PENGELOLAAN DAN SALDO DANA (POSISI KEUANGAN)
                                    </h2>
                                    <p className="text-foreground mt-1 text-sm">{laporan.periode_label}</p>
                                </div>
                            </div>

                            {/* Tabel 4 Seksi */}
                            <div className="relative min-w-[600px]">
                                <table className="w-full border-collapse text-sm">
                                    <tbody>
                                        {/* A. SALDO AWAL */}
                                        <tr className="bg-[#004E22] text-white">
                                            <td colSpan={4} className="px-3 py-2 text-xs font-semibold tracking-wide uppercase">
                                                A. SALDO AWAL
                                            </td>
                                        </tr>
                                        <tr className="border-b border-slate-200">
                                            <td className="w-14 px-3 py-2.5 text-center tabular-nums">1</td>
                                            <td className="px-3 py-2.5">Saldo Awal</td>
                                            <td className="w-10 px-2 py-2.5 font-semibold">Rp</td>
                                            <td className="w-44 px-3 py-2.5 text-right font-semibold tabular-nums">
                                                {formatNilaiCetak(laporan.saldo_awal)}
                                            </td>
                                        </tr>

                                        {/* B. PENERIMAAN */}
                                        <tr className="bg-[#004E22] text-white">
                                            <td colSpan={4} className="px-3 py-2 text-xs font-semibold tracking-wide uppercase">
                                                B. PENERIMAAN PER {laporan.cutoff_label_upper}
                                            </td>
                                        </tr>
                                        {laporan.penerimaan_items.map((item, idx) => (
                                            <tr key={item.id ?? idx} className="border-b border-slate-200">
                                                <td className="w-14 px-3 py-2 text-center tabular-nums">{idx + 1}</td>
                                                <td className="px-3 py-2">{item.uraian}</td>
                                                <td className="w-10 px-2 py-2">Rp</td>
                                                <td className="w-44 px-3 py-2 text-right tabular-nums">
                                                    {formatNilaiCetak(item.nominal)}
                                                </td>
                                            </tr>
                                        ))}
                                        <tr className="border-t-2 border-b border-t-[#005826] border-b-slate-300 font-semibold">
                                            <td className="px-3 py-2.5"></td>
                                            <td className="px-3 py-2.5 uppercase">JUMLAH PENERIMAAN</td>
                                            <td className="px-2 py-2.5">Rp</td>
                                            <td className="px-3 py-2.5 text-right tabular-nums">
                                                {formatNilaiCetak(laporan.jumlah_penerimaan)}
                                            </td>
                                        </tr>
                                        <tr className="border-y-2 border-[#005826] bg-[#DCEFD9] font-semibold">
                                            <td className="px-3 py-2.5"></td>
                                            <td className="px-3 py-2.5 uppercase">JUMLAH POSISI KEUANGAN (A+B)</td>
                                            <td className="px-2 py-2.5">Rp</td>
                                            <td className="px-3 py-2.5 text-right tabular-nums">
                                                {formatNilaiCetak(laporan.jumlah_posisi_keuangan)}
                                            </td>
                                        </tr>

                                        <tr>
                                            <td colSpan={4} className="h-4"></td>
                                        </tr>

                                        {/* C. PENGELUARAN */}
                                        <tr className="bg-[#004E22] text-white">
                                            <td colSpan={4} className="px-3 py-2 text-xs font-semibold tracking-wide uppercase">
                                                C. PENGELUARAN PER {laporan.cutoff_label_upper}
                                            </td>
                                        </tr>
                                        {laporan.pengeluaran_items.map((item, idx) => (
                                            <tr key={item.id ?? idx} className="border-b border-slate-200">
                                                <td className="w-14 px-3 py-2 text-center tabular-nums">{idx + 1}</td>
                                                <td className="px-3 py-2">{item.uraian}</td>
                                                <td className="w-10 px-2 py-2">Rp</td>
                                                <td className="w-44 px-3 py-2 text-right tabular-nums">
                                                    {formatNilaiCetak(item.nominal)}
                                                </td>
                                            </tr>
                                        ))}
                                        <tr className="border-y-2 border-[#005826] bg-[#DCEFD9] font-semibold">
                                            <td className="px-3 py-2.5"></td>
                                            <td className="px-3 py-2.5 uppercase">JUMLAH PENGELUARAN</td>
                                            <td className="px-2 py-2.5">Rp</td>
                                            <td className="px-3 py-2.5 text-right tabular-nums">
                                                {formatNilaiCetak(laporan.jumlah_pengeluaran)}
                                            </td>
                                        </tr>

                                        <tr>
                                            <td colSpan={4} className="h-4"></td>
                                        </tr>

                                        {/* D. SALDO DANA (POSISI KEUANGAN) */}
                                        <tr className="bg-[#004E22] text-white">
                                            <td colSpan={4} className="px-3 py-2 text-xs font-semibold tracking-wide uppercase">
                                                D. SALDO DANA (POSISI KEUANGAN)
                                            </td>
                                        </tr>
                                        <tr className="border-b border-slate-200">
                                            <td className="w-14 px-3 py-2 text-center tabular-nums">1</td>
                                            <td className="px-3 py-2">Kas Bank</td>
                                            <td className="w-10 px-2 py-2">Rp</td>
                                            <td className="w-44 px-3 py-2 text-right tabular-nums">
                                                {formatNilaiCetak(laporan.kas_bank)}
                                            </td>
                                        </tr>
                                        <tr className="border-b border-slate-200">
                                            <td className="w-14 px-3 py-2 text-center tabular-nums">2</td>
                                            <td className="px-3 py-2">Kas Tunai</td>
                                            <td className="w-10 px-2 py-2">Rp</td>
                                            <td className="w-44 px-3 py-2 text-right tabular-nums">
                                                {formatNilaiCetak(laporan.kas_tunai)}
                                            </td>
                                        </tr>
                                        <tr className="border-y-2 border-[#005826] bg-[#DCEFD9] font-semibold">
                                            <td className="px-3 py-2.5"></td>
                                            <td className="px-3 py-2.5 uppercase">JUMLAH SALDO DANA (POSISI KEUANGAN)</td>
                                            <td className="px-2 py-2.5">Rp</td>
                                            <td className="px-3 py-2.5 text-right tabular-nums">
                                                {formatNilaiCetak(laporan.jumlah_saldo_dana)}
                                            </td>
                                        </tr>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                )}
            </div>

            {laporan && (
                <PratinjauPdfModal
                    terbuka={pratinjauTerbuka}
                    onTutup={() => setPratinjauTerbuka(false)}
                    judul={`Laporan Posisi Keuangan (${laporan.periode_label})`}
                    subjudul={`Status: ${labelStatusUmum(laporan.status)}`}
                    urlLihat={route('pkp.keuangan.posisi.pdf', { laporan: laporan.id, pratinjau: 1 })}
                    urlUnduh={route('pkp.keuangan.posisi.pdf', laporan.id)}
                />
            )}
        </AppLayout>
    );
}
