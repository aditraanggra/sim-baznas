import { EmptyState, NominalRupiah, StatusBadge } from '@/components/app';
import { Button } from '@/components/ui/button';
import { BarComparisonChart, LineTrendChart, StackedBarChart, type ChartDatum } from '@/components/ui/chart';
import { formatAngka, formatOrang, formatPersen, formatRupiah } from '@/lib/format';
import { labelStatusUmum } from '@/lib/rkat-label';
import { cn } from '@/lib/utils';
import { Building2, Calendar, Coins, FileDown, Gauge, HandHeart, Landmark, Printer, ReceiptText, Scale, Users, Wallet } from 'lucide-react';
import * as React from 'react';

export type MenuLaporanPimpinan =
    | 'posisi-keuangan'
    | 'kinerja-pengumpulan'
    | 'kinerja-penyaluran'
    | 'kinerja-operasional'
    | 'kinerja-upz';

export interface RingkasanLampiranItem {
    target_rkat: number;
    realisasi: number;
    selisih: number;
    persen: number | null;
    persen_label: string;
    tipe_nilai?: string;
}

export interface SegmenDana {
    kode: string;
    label: string;
    nilai: number;
    warna: string;
}

export interface SumberDanaItem {
    kode: string;
    label: string;
    jenis_dana: string;
    nilai: number;
}

export interface PosisiKeuanganBarisItem {
    id: number;
    urutan: number;
    uraian: string;
    nominal: number;
}

export interface LaporanPosisiKeuanganFinal {
    tanggal_periode: string;
    tanggal_cutoff: string;
    periode_label: string;
    cutoff_label_upper: string;
    saldo_awal: number;
    penerimaan_items: PosisiKeuanganBarisItem[];
    jumlah_penerimaan: number;
    jumlah_posisi_keuangan: number;
    pengeluaran_items: PosisiKeuanganBarisItem[];
    jumlah_pengeluaran: number;
    saldo_seharusnya: number;
    kas_bank: number;
    kas_tunai: number;
    jumlah_saldo_dana: number;
    selisih: number;
    seimbang: boolean;
    catatan: string | null;
}

export interface RekeningBankSaldoItem {
    rekening_bank_id: number;
    bank: string;
    no_rekening: string;
    atas_nama: string;
    jenis_dana: string | null;
    saldo_akhir: number;
    belum_mulai: boolean;
}

export interface SaldoDanaKelompokItem {
    kode: string;
    nama: string;
    penerimaan: number;
    penyaluran_beban: number;
    saldo_akhir: number;
}

export interface PengumpulanKecamatanItem {
    kecamatan: string;
    jumlah_transaksi: number;
    jumlah_muzakki: number;
    nilai: number;
}

export interface PenyaluranKecamatanItem {
    kecamatan: string;
    jumlah_transaksi: number;
    mustahik_terbantu: number;
    nilai: number;
}

export interface PosL7Item {
    id: number;
    kode: string;
    nama: string;
    tingkat: number;
    induk_id: number | null;
    target_rkat: number;
    realisasi: number;
    selisih: number;
    persen_label: string;
}

export interface JenisUpzRekapItem {
    kode: string;
    nama: string;
    total_upz_aktif: number;
    upz_menyetor: number;
    jumlah_transaksi: number;
    total_setoran: number;
    porsi_label: string;
}

export interface KecamatanUpzRekapItem {
    kecamatan: string;
    total_upz_aktif: number;
    upz_menyetor: number;
    jumlah_transaksi: number;
    total_setoran: number;
}

export interface DataLaporanPimpinan {
    tahun_terpilih: number;
    daftar_tahun: { id: number | null; tahun: number; status: string }[];
    status_tahun: string;
    versi_rkat: string | null;
    diperbarui_pada: string;
    periode: {
        tahun: number;
        bulan: number | null;
        mode_bulan: 'tahunan' | 'bulanan' | 'ytd';
        tanggal_awal: string;
        tanggal_akhir: string;
        label_periode: string;
    };
    ringkasan: {
        total_rkat: number;
        total_realisasi: number;
        persen_serapan: number | null;
        persen_serapan_label: string;
        total_pos: number;
    };
    ringkasan_lampiran: Record<string, RingkasanLampiranItem>;
    posisi_keuangan: {
        laporan_final: LaporanPosisiKeuanganFinal | null;
        rekap_rekening: {
            tanggal_cutoff: string;
            total_kas_bank: number;
            rincian_bank: RekeningBankSaldoItem[];
        };
        saldo_dana_kelompok: SaldoDanaKelompokItem[];
    };
    kinerja_pengumpulan: {
        total_penerimaan: number;
        jumlah_transaksi: number;
        muzakki_menyetor: number;
        muzakki_perorangan_menyetor: number;
        muzakki_lembaga_menyetor: number;
        total_muzakki_aktif: number;
        total_muzakki_perorangan_aktif: number;
        total_muzakki_lembaga_aktif: number;
        total_langsung: number;
        total_upz: number;
        upz_menyetor: number;
        total_upz_aktif: number;
        tren_bulanan: ChartDatum[];
        komposisi_dana: SegmenDana[];
        per_sumber_dana: SumberDanaItem[];
        per_kecamatan: PengumpulanKecamatanItem[];
        penerimaan_posisi_keuangan: {
            periode_label: string;
            tanggal_cutoff: string;
            items: PosisiKeuanganBarisItem[];
            jumlah_penerimaan: number;
        } | null;
    };
    kinerja_distribusi: {
        total_penyaluran: number;
        total_komitmen: number;
        jumlah_transaksi: number;
        mustahik_terbantu: number;
        total_mustahik_terverifikasi: number;
        total_pendistribusian: number;
        total_pendayagunaan: number;
        permohonan_aktif: number;
        permohonan_selesai: number;
        permohonan_ditolak: number;
        rasio_penyaluran: number | null;
        rasio_penyaluran_label: string;
        tren_bulanan: ChartDatum[];
        penyaluran_per_program: ChartDatum[];
        penyaluran_per_asnaf: ChartDatum[];
        penyaluran_per_kecamatan: PenyaluranKecamatanItem[];
    };
    kinerja_operasional: {
        target_rkat_l7: number;
        realisasi_l7: number;
        realisasi_kas_operasional: number;
        jumlah_transaksi_operasional: number;
        persen_serapan_l7: number | null;
        persen_serapan_l7_label: string;
        estimasi_hak_amil: number;
        rasio_terhadap_hak_amil: number | null;
        rasio_terhadap_hak_amil_label: string;
        rasio_terhadap_penerimaan: number | null;
        rasio_terhadap_penerimaan_label: string;
        per_pos_l7: PosL7Item[];
        tren_bulanan: ChartDatum[];
        pengeluaran_posisi_keuangan: {
            periode_label: string;
            tanggal_cutoff: string;
            items: PosisiKeuanganBarisItem[];
            total_operasional_posisi: number;
            total_pengeluaran_posisi: number;
        } | null;
    };
    kinerja_upz: {
        ringkasan: {
            total_upz_aktif: number;
            upz_menyetor: number;
            upz_belum_menyetor: number;
            persen_partisipasi_label: string;
            total_setoran_upz: number;
            jumlah_transaksi_upz: number;
            porsi_terhadap_pengumpulan_label: string;
        };
        per_jenis_upz: JenisUpzRekapItem[];
        per_kecamatan: KecamatanUpzRekapItem[];
    };
}

export interface KontenLaporanPimpinanProps {
    data: DataLaporanPimpinan;
    menuAktif: MenuLaporanPimpinan;
    onGantiMenu: (menu: MenuLaporanPimpinan) => void;
    onGantiPeriode: (tahun: number, bulan: number | null, modeBulan: 'bulanan' | 'ytd') => void;
    urlUnduhPdf: string | null;
}

const DAFTAR_SUB_MENU: {
    kode: MenuLaporanPimpinan;
    label: string;
    ikon: React.ComponentType<{ className?: string }>;
}[] = [
    { kode: 'posisi-keuangan', label: 'Posisi Keuangan', ikon: Wallet },
    { kode: 'kinerja-pengumpulan', label: 'Kinerja Pengumpulan', ikon: Coins },
    { kode: 'kinerja-penyaluran', label: 'Kinerja Penyaluran', ikon: HandHeart },
    { kode: 'kinerja-operasional', label: 'Kinerja Operasional', ikon: ReceiptText },
    { kode: 'kinerja-upz', label: 'Kinerja UPZ', ikon: Building2 },
];

const DAFTAR_BULAN = [
    { nilai: 1, nama: 'Januari' },
    { nilai: 2, nama: 'Februari' },
    { nilai: 3, nama: 'Maret' },
    { nilai: 4, nama: 'April' },
    { nilai: 5, nama: 'Mei' },
    { nilai: 6, nama: 'Juni' },
    { nilai: 7, nama: 'Juli' },
    { nilai: 8, nama: 'Agustus' },
    { nilai: 9, nama: 'September' },
    { nilai: 10, nama: 'Oktober' },
    { nilai: 11, nama: 'November' },
    { nilai: 12, nama: 'Desember' },
];

export function KontenLaporanPimpinan({
    data,
    menuAktif,
    onGantiMenu,
    onGantiPeriode,
    urlUnduhPdf,
}: KontenLaporanPimpinanProps) {
    const {
        tahun_terpilih,
        daftar_tahun,
        versi_rkat,
        diperbarui_pada,
        periode,
        ringkasan_lampiran,
        posisi_keuangan,
        kinerja_pengumpulan,
        kinerja_distribusi,
        kinerja_operasional,
        kinerja_upz,
    } = data;

    const namaBulanDipilih =
        periode.bulan !== null ? (DAFTAR_BULAN.find((b) => b.nilai === periode.bulan)?.nama ?? String(periode.bulan)) : '';

    const handleKeyDownTab = (e: React.KeyboardEvent<HTMLButtonElement>, idx: number) => {
        if (e.key === 'ArrowRight') {
            e.preventDefault();
            const berikutnya = DAFTAR_SUB_MENU[(idx + 1) % DAFTAR_SUB_MENU.length];
            onGantiMenu(berikutnya.kode);
        } else if (e.key === 'ArrowLeft') {
            e.preventDefault();
            const sebelumnya = DAFTAR_SUB_MENU[(idx - 1 + DAFTAR_SUB_MENU.length) % DAFTAR_SUB_MENU.length];
            onGantiMenu(sebelumnya.kode);
        }
    };

    return (
        <div className="space-y-5">
            {/* Baris Kontrol Periode & Ekspor */}
            <section className="bg-card border-border flex flex-col gap-4 rounded-2xl border p-4 shadow-xs lg:flex-row lg:items-center lg:justify-between">
                <div className="min-w-0">
                    <h2 className="text-foreground text-base font-semibold">
                        Laporan Pengelolaan ZIS · {periode.label_periode}
                    </h2>
                    <p className="text-muted-foreground mt-0.5 text-xs">
                        Data agregat non-pribadi · Diperbarui {diperbarui_pada} · Acuan RKAT {versi_rkat ?? 'aktif'}
                    </p>
                </div>

                <div className="flex flex-wrap items-center gap-2 print:hidden">
                    <div className="border-border-strong bg-card flex min-h-11 items-center gap-1.5 rounded-md border px-3 text-sm">
                        <Calendar className="text-muted-foreground h-4 w-4 shrink-0" aria-hidden="true" />
                        <label htmlFor="pilih-tahun-pimpinan" className="text-muted-foreground text-xs font-medium">
                            Tahun
                        </label>
                        <select
                            id="pilih-tahun-pimpinan"
                            value={tahun_terpilih}
                            onChange={(e) =>
                                onGantiPeriode(
                                    Number(e.target.value),
                                    periode.bulan,
                                    periode.mode_bulan === 'ytd' ? 'ytd' : 'bulanan',
                                )
                            }
                            className="text-foreground cursor-pointer bg-transparent text-sm font-semibold focus:outline-hidden"
                        >
                            {daftar_tahun.map((t) => (
                                <option key={t.tahun} value={t.tahun}>
                                    {t.tahun} ({labelStatusUmum(t.status)})
                                </option>
                            ))}
                        </select>
                    </div>

                    <div className="border-border-strong bg-card flex min-h-11 items-center gap-1.5 rounded-md border px-3 text-sm">
                        <label htmlFor="pilih-bulan-pimpinan" className="text-muted-foreground text-xs font-medium">
                            Bulan
                        </label>
                        <select
                            id="pilih-bulan-pimpinan"
                            value={periode.bulan ?? ''}
                            onChange={(e) => {
                                const val = e.target.value;
                                const bulanBaru = val === '' ? null : Number(val);
                                onGantiPeriode(
                                    tahun_terpilih,
                                    bulanBaru,
                                    periode.mode_bulan === 'ytd' ? 'ytd' : 'bulanan',
                                );
                            }}
                            className="text-foreground cursor-pointer bg-transparent text-sm font-semibold focus:outline-hidden"
                        >
                            <option value="">Setahun Penuh</option>
                            {DAFTAR_BULAN.map((b) => (
                                <option key={b.nilai} value={b.nilai}>
                                    {b.nama}
                                </option>
                            ))}
                        </select>
                    </div>

                    {periode.bulan !== null && (
                        <div className="border-border-strong bg-surface-subtle inline-flex min-h-11 items-center rounded-md border p-1" role="group" aria-label="Cakupan bulan">
                            <button
                                type="button"
                                onClick={() => onGantiPeriode(tahun_terpilih, periode.bulan, 'bulanan')}
                                aria-pressed={periode.mode_bulan === 'bulanan'}
                                className={cn(
                                    'min-h-9 cursor-pointer rounded px-2.5 text-xs font-medium transition-colors focus-visible:ring-2 focus-visible:outline-hidden',
                                    periode.mode_bulan === 'bulanan'
                                        ? 'bg-brand text-white'
                                        : 'text-muted-foreground hover:text-foreground',
                                )}
                            >
                                Bulan Ini
                            </button>
                            <button
                                type="button"
                                onClick={() => onGantiPeriode(tahun_terpilih, periode.bulan, 'ytd')}
                                aria-pressed={periode.mode_bulan === 'ytd'}
                                className={cn(
                                    'min-h-9 cursor-pointer rounded px-2.5 text-xs font-medium transition-colors focus-visible:ring-2 focus-visible:outline-hidden',
                                    periode.mode_bulan === 'ytd'
                                        ? 'bg-brand text-white'
                                        : 'text-muted-foreground hover:text-foreground',
                                )}
                            >
                                Akumulasi Jan s.d. {namaBulanDipilih}
                            </button>
                        </div>
                    )}

                    <Button
                        type="button"
                        variant="outline"
                        onClick={() => window.print()}
                        className="min-h-11 cursor-pointer gap-1.5"
                    >
                        <Printer className="h-4 w-4" aria-hidden="true" />
                        <span>Cetak</span>
                    </Button>

                    {urlUnduhPdf && (
                        <Button asChild className="bg-brand hover:bg-brand-hover min-h-11 gap-1.5 text-white">
                            <a href={urlUnduhPdf} target="_blank" rel="noopener noreferrer">
                                <FileDown className="h-4 w-4" aria-hidden="true" />
                                <span>Unduh PDF Ringkasan Lengkap</span>
                            </a>
                        </Button>
                    )}
                </div>
            </section>

            {/* Navigasi 5 Sub-Tab Pil Horizontal */}
            <nav aria-label="Menu Laporan Pengelolaan ZIS" className="print:hidden">
                <div
                    role="tablist"
                    aria-label="Sub-menu Laporan Pengelolaan ZIS"
                    className="flex items-center gap-2 overflow-x-auto pb-1"
                >
                    {DAFTAR_SUB_MENU.map((item, idx) => {
                        const Ikon = item.ikon;
                        const aktif = menuAktif === item.kode;
                        return (
                            <button
                                key={item.kode}
                                id={`tab-laporan-${item.kode}`}
                                type="button"
                                role="tab"
                                aria-selected={aktif}
                                aria-controls={`panel-laporan-${item.kode}`}
                                onClick={() => onGantiMenu(item.kode)}
                                onKeyDown={(e) => handleKeyDownTab(e, idx)}
                                className={cn(
                                    'inline-flex min-h-11 shrink-0 cursor-pointer items-center gap-2 rounded-lg border px-3.5 py-2 text-sm whitespace-nowrap transition-colors focus-visible:ring-2 focus-visible:outline-hidden',
                                    aktif
                                        ? 'bg-brand border-brand font-semibold text-white shadow-xs'
                                        : 'bg-card border-border text-muted-foreground hover:text-foreground hover:border-border-strong font-medium',
                                )}
                            >
                                <Ikon className="h-4 w-4 shrink-0" aria-hidden="true" />
                                <span>{item.label}</span>
                            </button>
                        );
                    })}
                </div>
            </nav>

            {/* Panel Konten per Sub-Menu */}
            <div
                id={`panel-laporan-${menuAktif}`}
                role="tabpanel"
                aria-labelledby={`tab-laporan-${menuAktif}`}
            >
                {menuAktif === 'posisi-keuangan' && (
                    <PanelPosisiKeuangan posisiKeuangan={posisi_keuangan} labelPeriode={periode.label_periode} />
                )}

                {menuAktif === 'kinerja-pengumpulan' && (
                    <PanelKinerjaPengumpulan
                        pengumpulan={kinerja_pengumpulan}
                        targetL2={ringkasan_lampiran.L2?.target_rkat ?? 0}
                        persenL2={ringkasan_lampiran.L2?.persen_label ?? '-'}
                        tahunTerpilih={tahun_terpilih}
                        labelPeriode={periode.label_periode}
                    />
                )}

                {menuAktif === 'kinerja-penyaluran' && (
                    <PanelKinerjaPenyaluran
                        distribusi={kinerja_distribusi}
                        targetL3={ringkasan_lampiran.L3?.target_rkat ?? 0}
                        persenL3={ringkasan_lampiran.L3?.persen_label ?? '-'}
                        tahunTerpilih={tahun_terpilih}
                        labelPeriode={periode.label_periode}
                    />
                )}

                {menuAktif === 'kinerja-operasional' && (
                    <PanelKinerjaOperasional
                        operasional={kinerja_operasional}
                        tahunTerpilih={tahun_terpilih}
                        labelPeriode={periode.label_periode}
                    />
                )}

                {menuAktif === 'kinerja-upz' && (
                    <PanelKinerjaUpz kinerjaUpz={kinerja_upz} labelPeriode={periode.label_periode} />
                )}
            </div>
        </div>
    );
}

function PanelPosisiKeuangan({
    posisiKeuangan,
    labelPeriode,
}: {
    posisiKeuangan: DataLaporanPimpinan['posisi_keuangan'];
    labelPeriode: string;
}) {
    const { laporan_final, rekap_rekening, saldo_dana_kelompok } = posisiKeuangan;

    return (
        <div className="space-y-5">
            {laporan_final ? (
                <>
                    {/* 4 KPI Posisi Keuangan Final */}
                    <div className="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
                        <div className="bg-card border-border min-w-0 rounded-2xl border p-4 shadow-xs">
                            <span className="text-muted-foreground text-xs font-medium">Saldo Awal</span>
                            <div className="text-foreground mt-2">
                                <NominalRupiah nilai={laporan_final.saldo_awal} />
                            </div>
                            <p className="text-muted-foreground mt-1.5 text-xs">{laporan_final.periode_label}</p>
                        </div>

                        <div className="bg-card border-border min-w-0 rounded-2xl border p-4 shadow-xs">
                            <span className="text-muted-foreground text-xs font-medium">Jumlah Penerimaan</span>
                            <div className="mt-2">
                                <NominalRupiah nilai={laporan_final.jumlah_penerimaan} className="text-success" />
                            </div>
                            <p className="text-muted-foreground mt-1.5 text-xs">
                                Posisi kas sebelum keluar: {formatRupiah(laporan_final.jumlah_posisi_keuangan)}
                            </p>
                        </div>

                        <div className="bg-card border-border min-w-0 rounded-2xl border p-4 shadow-xs">
                            <span className="text-muted-foreground text-xs font-medium">Jumlah Pengeluaran</span>
                            <div className="text-foreground mt-2">
                                <NominalRupiah nilai={laporan_final.jumlah_pengeluaran} />
                            </div>
                            <p className="text-muted-foreground mt-1.5 text-xs">Cut-off {laporan_final.cutoff_label_upper}</p>
                        </div>

                        <div className="bg-card border-border min-w-0 rounded-2xl border p-4 shadow-xs">
                            <div className="flex items-center justify-between gap-2">
                                <span className="text-muted-foreground text-xs font-medium">Saldo Dana (Bank + Tunai)</span>
                                <StatusBadge
                                    status={laporan_final.seimbang ? 'final' : 'warning'}
                                    label={laporan_final.seimbang ? 'Seimbang' : 'Selisih'}
                                />
                            </div>
                            <div className="text-foreground mt-2">
                                <NominalRupiah nilai={laporan_final.jumlah_saldo_dana} />
                            </div>
                            <p className="text-muted-foreground mt-1.5 text-xs tabular-nums">
                                Bank {formatRupiah(laporan_final.kas_bank)} · Tunai {formatRupiah(laporan_final.kas_tunai)}
                            </p>
                        </div>
                    </div>

                    {/* Rincian Laporan Posisi Keuangan Final */}
                    <section className="bg-card border-border rounded-2xl border p-5 shadow-xs">
                        <div className="flex flex-wrap items-center justify-between gap-2">
                            <div>
                                <h3 className="text-foreground text-base font-semibold">
                                    Laporan Posisi Keuangan Final ({laporan_final.periode_label})
                                </h3>
                                <p className="text-muted-foreground mt-0.5 text-xs">
                                    Cut-off {laporan_final.cutoff_label_upper} · Saldo Seharusnya {formatRupiah(laporan_final.saldo_seharusnya)}
                                    {!laporan_final.seimbang && ` · Selisih ${formatRupiah(laporan_final.selisih)}`}
                                </p>
                            </div>
                            <StatusBadge status="final" label="Laporan Final" />
                        </div>

                        <div className="mt-4 grid gap-6 lg:grid-cols-2">
                            <div className="overflow-x-auto">
                                <table className="w-full text-left text-sm">
                                    <thead>
                                        <tr className="border-border text-muted-foreground border-b text-[11px] font-semibold tracking-wider uppercase">
                                            <th className="pb-2">Penerimaan</th>
                                            <th className="pb-2 text-right">Nominal</th>
                                        </tr>
                                    </thead>
                                    <tbody className="divide-border divide-y">
                                        {laporan_final.penerimaan_items.map((item) => (
                                            <tr key={item.id} className="hover:bg-surface-subtle h-10 transition-colors">
                                                <td className="text-foreground py-2">{item.uraian}</td>
                                                <td className="text-success py-2 text-right font-medium tabular-nums">
                                                    {formatRupiah(item.nominal)}
                                                </td>
                                            </tr>
                                        ))}
                                    </tbody>
                                    <tfoot>
                                        <tr className="border-border bg-surface-subtle border-t font-semibold">
                                            <td className="text-foreground py-2.5 pl-1">Jumlah Penerimaan</td>
                                            <td className="text-success py-2.5 text-right tabular-nums">
                                                {formatRupiah(laporan_final.jumlah_penerimaan)}
                                            </td>
                                        </tr>
                                    </tfoot>
                                </table>
                            </div>

                            <div className="overflow-x-auto">
                                <table className="w-full text-left text-sm">
                                    <thead>
                                        <tr className="border-border text-muted-foreground border-b text-[11px] font-semibold tracking-wider uppercase">
                                            <th className="pb-2">Pengeluaran &amp; Saldo</th>
                                            <th className="pb-2 text-right">Nominal</th>
                                        </tr>
                                    </thead>
                                    <tbody className="divide-border divide-y">
                                        {laporan_final.pengeluaran_items.map((item) => (
                                            <tr key={item.id} className="hover:bg-surface-subtle h-10 transition-colors">
                                                <td className="text-foreground py-2">{item.uraian}</td>
                                                <td className="text-foreground py-2 text-right font-medium tabular-nums">
                                                    {formatRupiah(item.nominal)}
                                                </td>
                                            </tr>
                                        ))}
                                    </tbody>
                                    <tfoot>
                                        <tr className="border-border bg-surface-subtle border-t font-semibold">
                                            <td className="text-foreground py-2.5 pl-1">Jumlah Pengeluaran</td>
                                            <td className="text-foreground py-2.5 text-right tabular-nums">
                                                {formatRupiah(laporan_final.jumlah_pengeluaran)}
                                            </td>
                                        </tr>
                                    </tfoot>
                                </table>
                            </div>
                        </div>

                        {laporan_final.catatan && (
                            <p className="bg-surface-subtle border-border text-muted-foreground mt-4 rounded-xl border p-3 text-xs">
                                Catatan: {laporan_final.catatan}
                            </p>
                        )}
                    </section>
                </>
            ) : (
                <EmptyState
                    title="Belum Ada Laporan Posisi Keuangan Final"
                    description={`Belum terdapat Laporan Posisi Keuangan berstatus final pada ${labelPeriode}. Laporan akan tampil di sini setelah Bagian Keuangan memfinalkan laporan posisi keuangan periode tersebut.`}
                />
            )}

            {/* Saldo per Rekening Bank & Saldo Dana per Kelompok */}
            <div className="grid gap-4 lg:grid-cols-2">
                <section className="bg-card border-border rounded-2xl border p-5 shadow-xs">
                    <div className="flex items-start justify-between gap-2">
                        <div>
                            <h3 className="text-foreground text-base font-semibold">Saldo Akhir per Rekening Bank</h3>
                            <p className="text-muted-foreground mt-0.5 text-xs">
                                Posisi kas bank sampai tanggal {rekap_rekening.tanggal_cutoff}.
                            </p>
                        </div>
                        <Landmark className="text-brand h-4 w-4 shrink-0" aria-hidden="true" />
                    </div>

                    <div className="mt-4 overflow-x-auto">
                        {rekap_rekening.rincian_bank.length === 0 ? (
                            <p className="text-muted-foreground py-6 text-center text-xs">
                                Belum ada rekening bank aktif tercatat pada master rekening.
                            </p>
                        ) : (
                            <table className="w-full text-left text-sm">
                                <thead>
                                    <tr className="border-border text-muted-foreground border-b text-[11px] font-semibold tracking-wider uppercase">
                                        <th className="pb-2">Bank &amp; No. Rekening</th>
                                        <th className="pb-2">Jenis Dana</th>
                                        <th className="pb-2 text-right">Saldo Akhir</th>
                                    </tr>
                                </thead>
                                <tbody className="divide-border divide-y">
                                    {rekap_rekening.rincian_bank.map((rek) => (
                                        <tr key={rek.rekening_bank_id} className="hover:bg-surface-subtle h-11 transition-colors">
                                            <td className="py-2">
                                                <div className="text-foreground font-medium">{rek.bank}</div>
                                                <div className="text-muted-foreground font-mono text-xs">{rek.no_rekening}</div>
                                            </td>
                                            <td className="text-muted-foreground py-2 text-xs">{rek.jenis_dana ?? '-'}</td>
                                            <td className="text-foreground py-2 text-right font-medium tabular-nums">
                                                {rek.belum_mulai ? 'Belum cut-off' : formatRupiah(rek.saldo_akhir)}
                                            </td>
                                        </tr>
                                    ))}
                                </tbody>
                                <tfoot>
                                    <tr className="border-border bg-surface-subtle border-t font-semibold">
                                        <td colSpan={2} className="text-foreground py-2.5 pl-1">
                                            Total Kas Bank
                                        </td>
                                        <td className="text-foreground py-2.5 text-right tabular-nums">
                                            {formatRupiah(rekap_rekening.total_kas_bank)}
                                        </td>
                                    </tr>
                                </tfoot>
                            </table>
                        )}
                    </div>
                </section>

                <section className="bg-card border-border rounded-2xl border p-5 shadow-xs">
                    <div className="flex items-start justify-between gap-2">
                        <div>
                            <h3 className="text-foreground text-base font-semibold">Saldo Dana per Kelompok (PSAK 109)</h3>
                            <p className="text-muted-foreground mt-0.5 text-xs">
                                Dihitung dari jurnal berstatus posted hingga akhir periode.
                            </p>
                        </div>
                        <Scale className="text-muted-foreground h-4 w-4 shrink-0" aria-hidden="true" />
                    </div>

                    <div className="mt-4 overflow-x-auto">
                        <table className="w-full text-left text-sm">
                            <thead>
                                <tr className="border-border text-muted-foreground border-b text-[11px] font-semibold tracking-wider uppercase">
                                    <th className="pb-2">Kelompok Dana</th>
                                    <th className="pb-2 text-right">Penerimaan</th>
                                    <th className="pb-2 text-right">Penyaluran/Beban</th>
                                    <th className="pb-2 text-right">Saldo Akhir</th>
                                </tr>
                            </thead>
                            <tbody className="divide-border divide-y">
                                {saldo_dana_kelompok.map((sk) => (
                                    <tr key={sk.kode} className="hover:bg-surface-subtle h-10 transition-colors">
                                        <td className="text-foreground py-2 font-medium">{sk.nama}</td>
                                        <td className="text-success py-2 text-right tabular-nums">{formatRupiah(sk.penerimaan)}</td>
                                        <td className="text-muted-foreground py-2 text-right tabular-nums">
                                            {formatRupiah(sk.penyaluran_beban)}
                                        </td>
                                        <td className="text-foreground py-2 text-right font-semibold tabular-nums">
                                            {formatRupiah(sk.saldo_akhir)}
                                        </td>
                                    </tr>
                                ))}
                            </tbody>
                        </table>
                    </div>
                </section>
            </div>
        </div>
    );
}

function PanelKinerjaPengumpulan({
    pengumpulan,
    targetL2,
    persenL2,
    tahunTerpilih,
    labelPeriode,
}: {
    pengumpulan: DataLaporanPimpinan['kinerja_pengumpulan'];
    targetL2: number;
    persenL2: string;
    tahunTerpilih: number;
    labelPeriode: string;
}) {
    const totalSetoran = pengumpulan.total_langsung + pengumpulan.total_upz;
    const porsiUpz = formatPersen(pengumpulan.total_upz, totalSetoran);

    return (
        <div className="space-y-5">
            {/* 4 KPI Pengumpulan */}
            <div className="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
                <div className="bg-card border-border min-w-0 rounded-2xl border p-4 shadow-xs">
                    <div className="flex items-center justify-between gap-2">
                        <span className="text-muted-foreground text-xs font-medium">Total Pengumpulan ZIS</span>
                        <Coins className="text-success h-4 w-4" aria-hidden="true" />
                    </div>
                    <div className="mt-2">
                        <NominalRupiah nilai={pengumpulan.total_penerimaan} className="text-success" />
                    </div>
                    <p className="text-muted-foreground mt-1.5 text-xs tabular-nums">
                        {formatAngka(pengumpulan.jumlah_transaksi)} transaksi · Target RKAT L2 {formatRupiah(targetL2)} ({persenL2})
                    </p>
                </div>

                <div className="bg-card border-border min-w-0 rounded-2xl border p-4 shadow-xs">
                    <div className="flex items-center justify-between gap-2">
                        <span className="text-muted-foreground text-xs font-medium">Pengumpulan melalui UPZ</span>
                        <Building2 className="text-brand h-4 w-4" aria-hidden="true" />
                    </div>
                    <div className="text-foreground mt-2">
                        <NominalRupiah nilai={pengumpulan.total_upz} />
                    </div>
                    <p className="text-muted-foreground mt-1.5 text-xs tabular-nums">
                        Porsi {porsiUpz} · {formatAngka(pengumpulan.upz_menyetor)}/{formatAngka(pengumpulan.total_upz_aktif)} UPZ menyetor
                    </p>
                </div>

                <div className="bg-card border-border min-w-0 rounded-2xl border p-4 shadow-xs">
                    <div className="flex items-center justify-between gap-2">
                        <span className="text-muted-foreground text-xs font-medium">Pengumpulan Langsung BAZNAS</span>
                        <Landmark className="text-muted-foreground h-4 w-4" aria-hidden="true" />
                    </div>
                    <div className="text-foreground mt-2">
                        <NominalRupiah nilai={pengumpulan.total_langsung} />
                    </div>
                    <p className="text-muted-foreground mt-1.5 text-xs tabular-nums">
                        Setoran langsung ke loket atau rekening BAZNAS
                    </p>
                </div>

                <div className="bg-card border-border min-w-0 rounded-2xl border p-4 shadow-xs">
                    <div className="flex items-center justify-between gap-2">
                        <span className="text-muted-foreground text-xs font-medium">Jumlah Muzakki</span>
                        <Users className="text-brand h-4 w-4" aria-hidden="true" />
                    </div>
                    <div className="text-foreground mt-2 text-2xl font-semibold tabular-nums">
                        {formatOrang(pengumpulan.muzakki_menyetor)}
                    </div>
                    <p className="text-muted-foreground mt-1.5 text-xs tabular-nums">
                        Perorangan {formatAngka(pengumpulan.muzakki_perorangan_menyetor)} · Lembaga {formatAngka(pengumpulan.muzakki_lembaga_menyetor)} · Aktif {formatAngka(pengumpulan.total_muzakki_aktif)}
                    </p>
                </div>
            </div>

            {/* Tren Bulanan & Komposisi Jenis Dana */}
            <div className="grid gap-4 lg:grid-cols-5">
                <div className="lg:col-span-3">
                    {pengumpulan.tren_bulanan.every((t) => t.nilai === 0) ? (
                        <EmptyState
                            title="Belum Ada Transaksi Pengumpulan Final"
                            description={`Grafik tren pengumpulan akan tampil setelah ada kwitansi penerimaan berstatus final pada tahun ${tahunTerpilih}.`}
                        />
                    ) : (
                        <LineTrendChart
                            title={`Tren Pengumpulan Bulanan (${tahunTerpilih})`}
                            data={pengumpulan.tren_bulanan}
                            isCurrency
                            height={230}
                        />
                    )}
                </div>

                <div className="flex flex-col gap-4 lg:col-span-2">
                    <StackedBarChart
                        title={`Komposisi per Jenis Dana (${labelPeriode})`}
                        segments={pengumpulan.komposisi_dana}
                        isCurrency
                    />
                    <div className="bg-card border-border rounded-xl border p-4">
                        <h3 className="text-foreground text-sm font-semibold">Populasi Muzakki Terdaftar</h3>
                        <div className="mt-3 grid grid-cols-2 gap-3">
                            <div className="bg-surface-subtle border-border rounded-lg border p-3">
                                <p className="text-muted-foreground text-xs">Perorangan Aktif</p>
                                <p className="text-foreground mt-1 text-lg font-semibold tabular-nums">
                                    {formatAngka(pengumpulan.total_muzakki_perorangan_aktif)}
                                </p>
                            </div>
                            <div className="bg-surface-subtle border-border rounded-lg border p-3">
                                <p className="text-muted-foreground text-xs">Lembaga / Instansi</p>
                                <p className="text-foreground mt-1 text-lg font-semibold tabular-nums">
                                    {formatAngka(pengumpulan.total_muzakki_lembaga_aktif)}
                                </p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            {/* Rincian Sumber Dana & Bagian Penerimaan Posisi Keuangan */}
            <div className="grid gap-4 lg:grid-cols-2">
                <section className="bg-card border-border rounded-2xl border p-5 shadow-xs">
                    <h3 className="text-foreground text-base font-semibold">Pengumpulan per Jenis &amp; Sumber Dana</h3>
                    <p className="text-muted-foreground mt-0.5 text-xs">
                        Akumulasi penerimaan final pada {labelPeriode} untuk 9 sumber dana resmi.
                    </p>

                    <div className="mt-4 overflow-x-auto">
                        <table className="w-full text-left text-sm">
                            <thead>
                                <tr className="border-border text-muted-foreground border-b text-[11px] font-semibold tracking-wider uppercase">
                                    <th className="pb-2">Kode</th>
                                    <th className="pb-2">Sumber Dana</th>
                                    <th className="pb-2 text-right">Nominal</th>
                                </tr>
                            </thead>
                            <tbody className="divide-border divide-y">
                                {pengumpulan.per_sumber_dana.map((sd) => (
                                    <tr key={sd.kode} className="hover:bg-surface-subtle h-10 transition-colors">
                                        <td className="text-muted-foreground py-2 font-mono text-xs">{sd.kode}</td>
                                        <td className="py-2">
                                            <span className="text-foreground font-medium">{sd.label}</span>
                                            <span className="text-muted-foreground ml-1.5 text-xs">({sd.jenis_dana})</span>
                                        </td>
                                        <td className="text-foreground py-2 text-right font-medium tabular-nums">
                                            {formatRupiah(sd.nilai)}
                                        </td>
                                    </tr>
                                ))}
                            </tbody>
                        </table>
                    </div>
                </section>

                <section className="bg-card border-border rounded-2xl border p-5 shadow-xs">
                    <h3 className="text-foreground text-base font-semibold">Penerimaan seperti pada Posisi Keuangan</h3>
                    <p className="text-muted-foreground mt-0.5 text-xs">
                        {pengumpulan.penerimaan_posisi_keuangan
                            ? `${pengumpulan.penerimaan_posisi_keuangan.periode_label} · Cut-off ${pengumpulan.penerimaan_posisi_keuangan.tanggal_cutoff}`
                            : `Menunggu Laporan Posisi Keuangan berstatus final untuk ${labelPeriode}.`}
                    </p>

                    {pengumpulan.penerimaan_posisi_keuangan ? (
                        <div className="mt-4 overflow-x-auto">
                            <table className="w-full text-left text-sm">
                                <thead>
                                    <tr className="border-border text-muted-foreground border-b text-[11px] font-semibold tracking-wider uppercase">
                                        <th className="pb-2">Kategori Penerimaan</th>
                                        <th className="pb-2 text-right">Nominal</th>
                                    </tr>
                                </thead>
                                <tbody className="divide-border divide-y">
                                    {pengumpulan.penerimaan_posisi_keuangan.items.map((item) => (
                                        <tr key={item.id} className="hover:bg-surface-subtle h-10 transition-colors">
                                            <td className="text-foreground py-2">{item.uraian}</td>
                                            <td className="text-success py-2 text-right font-medium tabular-nums">
                                                {formatRupiah(item.nominal)}
                                            </td>
                                        </tr>
                                    ))}
                                </tbody>
                                <tfoot>
                                    <tr className="border-border bg-surface-subtle border-t font-semibold">
                                        <td className="text-foreground py-2.5 pl-1">Jumlah Penerimaan</td>
                                        <td className="text-success py-2.5 text-right tabular-nums">
                                            {formatRupiah(pengumpulan.penerimaan_posisi_keuangan.jumlah_penerimaan)}
                                        </td>
                                    </tr>
                                </tfoot>
                            </table>
                        </div>
                    ) : (
                        <div className="mt-4">
                            <EmptyState
                                title="Belum Ada Data Penerimaan Posisi Keuangan"
                                description="Rincian penerimaan per instansi/kategori (OPD, BUMD, Kecamatan, Kemenag, Retail, Hibah) akan tampil setelah Laporan Posisi Keuangan difinalkan."
                            />
                        </div>
                    )}
                </section>
            </div>

            {/* Pengumpulan per Kecamatan */}
            <section className="bg-card border-border rounded-2xl border p-5 shadow-xs">
                <h3 className="text-foreground text-base font-semibold">Pengumpulan per Kecamatan ({labelPeriode})</h3>
                <p className="text-muted-foreground mt-0.5 text-xs">
                    Sebaran penerimaan final berdasarkan wilayah kecamatan muzakki atau UPZ di Kabupaten Cianjur.
                </p>

                {pengumpulan.per_kecamatan.length === 0 ? (
                    <div className="mt-4">
                        <EmptyState
                            title="Belum Ada Pengumpulan per Kecamatan"
                            description={`Belum terdapat transaksi penerimaan berstatus final pada ${labelPeriode}.`}
                        />
                    </div>
                ) : (
                    <div className="mt-4 overflow-x-auto">
                        <table className="w-full text-left text-sm">
                            <thead>
                                <tr className="border-border text-muted-foreground border-b text-[11px] font-semibold tracking-wider uppercase">
                                    <th className="pb-2">Kecamatan</th>
                                    <th className="pb-2 text-right">Transaksi</th>
                                    <th className="pb-2 text-right">Muzakki Menyetor</th>
                                    <th className="pb-2 text-right">Total Pengumpulan</th>
                                </tr>
                            </thead>
                            <tbody className="divide-border divide-y">
                                {pengumpulan.per_kecamatan.map((row) => (
                                    <tr key={row.kecamatan} className="hover:bg-surface-subtle h-10 transition-colors">
                                        <td className="text-foreground py-2 font-medium">{row.kecamatan}</td>
                                        <td className="text-muted-foreground py-2 text-right tabular-nums">
                                            {formatAngka(row.jumlah_transaksi)}
                                        </td>
                                        <td className="text-muted-foreground py-2 text-right tabular-nums">
                                            {formatAngka(row.jumlah_muzakki)}
                                        </td>
                                        <td className="text-success py-2 text-right font-semibold tabular-nums">
                                            {formatRupiah(row.nilai)}
                                        </td>
                                    </tr>
                                ))}
                            </tbody>
                        </table>
                    </div>
                )}
            </section>
        </div>
    );
}

function PanelKinerjaPenyaluran({
    distribusi,
    targetL3,
    persenL3,
    tahunTerpilih,
    labelPeriode,
}: {
    distribusi: DataLaporanPimpinan['kinerja_distribusi'];
    targetL3: number;
    persenL3: string;
    tahunTerpilih: number;
    labelPeriode: string;
}) {
    const totalSalur = distribusi.total_pendistribusian + distribusi.total_pendayagunaan;
    const porsiPendag = formatPersen(distribusi.total_pendayagunaan, totalSalur);

    return (
        <div className="space-y-5">
            {/* 4 KPI Penyaluran */}
            <div className="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
                <div className="bg-card border-border min-w-0 rounded-2xl border p-4 shadow-xs">
                    <div className="flex items-center justify-between gap-2">
                        <span className="text-muted-foreground text-xs font-medium">Total Penyaluran Dicairkan</span>
                        <HandHeart className="text-brand h-4 w-4" aria-hidden="true" />
                    </div>
                    <div className="text-foreground mt-2">
                        <NominalRupiah nilai={distribusi.total_penyaluran} />
                    </div>
                    <p className="text-muted-foreground mt-1.5 text-xs tabular-nums">
                        Target RKAT L3 {formatRupiah(targetL3)} ({persenL3})
                    </p>
                </div>

                <div className="bg-card border-border min-w-0 rounded-2xl border p-4 shadow-xs">
                    <div className="flex items-center justify-between gap-2">
                        <span className="text-muted-foreground text-xs font-medium">Rasio Penyaluran (ACR)</span>
                        <Scale className="text-muted-foreground h-4 w-4" aria-hidden="true" />
                    </div>
                    <div className="text-foreground mt-2 text-2xl font-semibold tabular-nums">
                        {distribusi.rasio_penyaluran_label}
                    </div>
                    <p className="text-muted-foreground mt-1.5 text-xs tabular-nums">
                        {formatAngka(distribusi.jumlah_transaksi)} transaksi dicairkan
                    </p>
                </div>

                <div className="bg-card border-border min-w-0 rounded-2xl border p-4 shadow-xs">
                    <span className="text-muted-foreground text-xs font-medium">Pendistribusian vs Pendayagunaan</span>
                    <div className="text-foreground mt-2">
                        <NominalRupiah nilai={distribusi.total_pendistribusian} />
                    </div>
                    <p className="text-muted-foreground mt-1.5 text-xs tabular-nums">
                        Pendayagunaan: {formatRupiah(distribusi.total_pendayagunaan)} ({porsiPendag})
                    </p>
                </div>

                <div className="bg-card border-border min-w-0 rounded-2xl border p-4 shadow-xs">
                    <div className="flex items-center justify-between gap-2">
                        <span className="text-muted-foreground text-xs font-medium">Mustahik Terbantu</span>
                        <Users className="text-success h-4 w-4" aria-hidden="true" />
                    </div>
                    <div className="text-foreground mt-2 text-2xl font-semibold tabular-nums">
                        {formatOrang(distribusi.mustahik_terbantu)}
                    </div>
                    <p className="text-muted-foreground mt-1.5 text-xs tabular-nums">
                        Terverifikasi aktif: {formatAngka(distribusi.total_mustahik_terverifikasi)} mustahik
                    </p>
                </div>
            </div>

            {/* Grafik Program, Asnaf, dan Tren Bulanan */}
            {distribusi.penyaluran_per_asnaf.length === 0 && distribusi.penyaluran_per_program.length === 0 ? (
                <EmptyState
                    title="Belum Ada Penyaluran Dicairkan"
                    description={`Grafik penyaluran per program, asnaf, dan sebaran kecamatan akan tampil setelah ada penyaluran berstatus dicairkan pada ${labelPeriode}.`}
                />
            ) : (
                <div className="grid gap-4 lg:grid-cols-2">
                    <BarComparisonChart
                        title={`Penyaluran per Program (${labelPeriode})`}
                        data={distribusi.penyaluran_per_program}
                        isCurrency
                        height={210}
                    />
                    <BarComparisonChart
                        title={`Penyaluran per Asnaf & Non-Zakat (${labelPeriode})`}
                        data={distribusi.penyaluran_per_asnaf}
                        isCurrency
                        height={210}
                    />
                </div>
            )}

            <LineTrendChart
                title={`Tren Penyaluran Bulanan (${tahunTerpilih})`}
                data={distribusi.tren_bulanan}
                isCurrency
                height={220}
            />

            {/* Penyaluran per Kecamatan */}
            <section className="bg-card border-border rounded-2xl border p-5 shadow-xs">
                <h3 className="text-foreground text-base font-semibold">Penyaluran per Kecamatan ({labelPeriode})</h3>
                <p className="text-muted-foreground mt-0.5 text-xs">
                    Sebaran realisasi penyaluran dicairkan berdasarkan wilayah kecamatan mustahik di Kabupaten Cianjur.
                </p>

                {distribusi.penyaluran_per_kecamatan.length === 0 ? (
                    <div className="mt-4">
                        <EmptyState
                            title="Belum Ada Penyaluran per Kecamatan"
                            description={`Belum terdapat penyaluran berstatus dicairkan pada ${labelPeriode}.`}
                        />
                    </div>
                ) : (
                    <div className="mt-4 overflow-x-auto">
                        <table className="w-full text-left text-sm">
                            <thead>
                                <tr className="border-border text-muted-foreground border-b text-[11px] font-semibold tracking-wider uppercase">
                                    <th className="pb-2">Kecamatan</th>
                                    <th className="pb-2 text-right">Transaksi</th>
                                    <th className="pb-2 text-right">Mustahik Terbantu</th>
                                    <th className="pb-2 text-right">Total Penyaluran</th>
                                </tr>
                            </thead>
                            <tbody className="divide-border divide-y">
                                {distribusi.penyaluran_per_kecamatan.map((row) => (
                                    <tr key={row.kecamatan} className="hover:bg-surface-subtle h-10 transition-colors">
                                        <td className="text-foreground py-2 font-medium">{row.kecamatan}</td>
                                        <td className="text-muted-foreground py-2 text-right tabular-nums">
                                            {formatAngka(row.jumlah_transaksi)}
                                        </td>
                                        <td className="text-muted-foreground py-2 text-right tabular-nums">
                                            {formatAngka(row.mustahik_terbantu)}
                                        </td>
                                        <td className="text-foreground py-2 text-right font-semibold tabular-nums">
                                            {formatRupiah(row.nilai)}
                                        </td>
                                    </tr>
                                ))}
                            </tbody>
                        </table>
                    </div>
                )}
            </section>
        </div>
    );
}

function PanelKinerjaOperasional({
    operasional,
    tahunTerpilih,
    labelPeriode,
}: {
    operasional: DataLaporanPimpinan['kinerja_operasional'];
    tahunTerpilih: number;
    labelPeriode: string;
}) {
    return (
        <div className="space-y-5">
            {/* 4 KPI Operasional */}
            <div className="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
                <div className="bg-card border-border min-w-0 rounded-2xl border p-4 shadow-xs">
                    <span className="text-muted-foreground text-xs font-medium">Target Belanja Operasional (RKAT L7)</span>
                    <div className="text-foreground mt-2">
                        <NominalRupiah nilai={operasional.target_rkat_l7} />
                    </div>
                    <p className="text-muted-foreground mt-1.5 text-xs">Pagu operasional tahun {tahunTerpilih}</p>
                </div>

                <div className="bg-card border-border min-w-0 rounded-2xl border p-4 shadow-xs">
                    <div className="flex items-center justify-between gap-2">
                        <span className="text-muted-foreground text-xs font-medium">Realisasi Operasional</span>
                        <StatusBadge status="info" label={`Serapan ${operasional.persen_serapan_l7_label}`} />
                    </div>
                    <div className="text-foreground mt-2">
                        <NominalRupiah nilai={operasional.realisasi_l7} />
                    </div>
                    <p className="text-muted-foreground mt-1.5 text-xs tabular-nums">
                        {formatAngka(operasional.jumlah_transaksi_operasional)} transaksi kas operasional final
                    </p>
                </div>

                <div className="bg-card border-border min-w-0 rounded-2xl border p-4 shadow-xs">
                    <div className="flex items-center justify-between gap-2">
                        <span className="text-muted-foreground text-xs font-medium">Rasio terhadap Hak Amil</span>
                        <Gauge className="text-brand h-4 w-4" aria-hidden="true" />
                    </div>
                    <div className="text-foreground mt-2 text-2xl font-semibold tabular-nums">
                        {operasional.rasio_terhadap_hak_amil_label}
                    </div>
                    <p className="text-muted-foreground mt-1.5 text-xs tabular-nums">
                        Estimasi Hak Amil: {formatRupiah(operasional.estimasi_hak_amil)}
                    </p>
                </div>

                <div className="bg-card border-border min-w-0 rounded-2xl border p-4 shadow-xs">
                    <span className="text-muted-foreground text-xs font-medium">Rasio terhadap Total Penerimaan</span>
                    <div className="text-foreground mt-2 text-2xl font-semibold tabular-nums">
                        {operasional.rasio_terhadap_penerimaan_label}
                    </div>
                    <p className="text-muted-foreground mt-1.5 text-xs">Beban operasional dibanding penerimaan {labelPeriode}</p>
                </div>
            </div>

            <LineTrendChart
                title={`Tren Belanja Operasional Bulanan (${tahunTerpilih})`}
                data={operasional.tren_bulanan}
                isCurrency
                height={220}
            />

            {/* Tabel Pos L7 & Pengeluaran Operasional Posisi Keuangan */}
            <div className="grid gap-4 lg:grid-cols-2">
                <section className="bg-card border-border rounded-2xl border p-5 shadow-xs">
                    <h3 className="text-foreground text-base font-semibold">Realisasi per Pos Anggaran RKAT L7</h3>
                    <p className="text-muted-foreground mt-0.5 text-xs">
                        Perbandingan anggaran RKAT L7 terhadap realisasi pengeluaran kas operasional final ({labelPeriode}).
                    </p>

                    {operasional.per_pos_l7.length === 0 ? (
                        <div className="mt-4">
                            <EmptyState
                                title="Belum Ada Realisasi atau Target Pos L7"
                                description="Data pos anggaran penggunaan dana operasional akan tampil setelah target RKAT L7 atau pengeluaran kas operasional final dicatat."
                            />
                        </div>
                    ) : (
                        <div className="mt-4 overflow-x-auto">
                            <table className="w-full text-left text-sm">
                                <thead>
                                    <tr className="border-border text-muted-foreground border-b text-[11px] font-semibold tracking-wider uppercase">
                                        <th className="pb-2">Pos Anggaran L7</th>
                                        <th className="pb-2 text-right">Target RKAT</th>
                                        <th className="pb-2 text-right">Realisasi</th>
                                        <th className="pb-2 text-right">Serapan</th>
                                    </tr>
                                </thead>
                                <tbody className="divide-border divide-y">
                                    {operasional.per_pos_l7.map((pos) => (
                                        <tr
                                            key={pos.id}
                                            className={cn(
                                                'hover:bg-surface-subtle h-10 transition-colors',
                                                pos.induk_id === null && 'bg-surface-subtle/60 font-semibold',
                                            )}
                                        >
                                            <td className="py-2">
                                                <span className="text-muted-foreground mr-1.5 font-mono text-xs">{pos.kode}</span>
                                                <span className="text-foreground">{pos.nama}</span>
                                            </td>
                                            <td className="text-muted-foreground py-2 text-right tabular-nums">
                                                {formatRupiah(pos.target_rkat)}
                                            </td>
                                            <td className="text-foreground py-2 text-right tabular-nums">
                                                {formatRupiah(pos.realisasi)}
                                            </td>
                                            <td className="text-muted-foreground py-2 text-right tabular-nums">
                                                {pos.persen_label}
                                            </td>
                                        </tr>
                                    ))}
                                </tbody>
                            </table>
                        </div>
                    )}
                </section>

                <section className="bg-card border-border rounded-2xl border p-5 shadow-xs">
                    <h3 className="text-foreground text-base font-semibold">
                        Pengeluaran Operasional seperti pada Posisi Keuangan
                    </h3>
                    <p className="text-muted-foreground mt-0.5 text-xs">
                        {operasional.pengeluaran_posisi_keuangan
                            ? `${operasional.pengeluaran_posisi_keuangan.periode_label} · Belanja Pegawai & Belanja Operasional`
                            : `Menunggu Laporan Posisi Keuangan berstatus final untuk ${labelPeriode}.`}
                    </p>

                    {operasional.pengeluaran_posisi_keuangan ? (
                        <div className="mt-4 overflow-x-auto">
                            <table className="w-full text-left text-sm">
                                <thead>
                                    <tr className="border-border text-muted-foreground border-b text-[11px] font-semibold tracking-wider uppercase">
                                        <th className="pb-2">Uraian Pengeluaran Operasional</th>
                                        <th className="pb-2 text-right">Nominal</th>
                                    </tr>
                                </thead>
                                <tbody className="divide-border divide-y">
                                    {operasional.pengeluaran_posisi_keuangan.items.map((item) => (
                                        <tr key={item.id} className="hover:bg-surface-subtle h-10 transition-colors">
                                            <td className="text-foreground py-2">{item.uraian}</td>
                                            <td className="text-foreground py-2 text-right font-medium tabular-nums">
                                                {formatRupiah(item.nominal)}
                                            </td>
                                        </tr>
                                    ))}
                                </tbody>
                                <tfoot>
                                    <tr className="border-border bg-surface-subtle border-t font-semibold">
                                        <td className="text-foreground py-2.5 pl-1">Total Belanja Operasional Posisi Keuangan</td>
                                        <td className="text-foreground py-2.5 text-right tabular-nums">
                                            {formatRupiah(operasional.pengeluaran_posisi_keuangan.total_operasional_posisi)}
                                        </td>
                                    </tr>
                                </tfoot>
                            </table>
                        </div>
                    ) : (
                        <div className="mt-4">
                            <EmptyState
                                title="Belum Ada Rincian Operasional Posisi Keuangan"
                                description="Rincian Belanja Pegawai dan Belanja Operasional akan tampil setelah Laporan Posisi Keuangan difinalkan."
                            />
                        </div>
                    )}
                </section>
            </div>
        </div>
    );
}

function PanelKinerjaUpz({
    kinerjaUpz,
    labelPeriode,
}: {
    kinerjaUpz: DataLaporanPimpinan['kinerja_upz'];
    labelPeriode: string;
}) {
    const { ringkasan, per_jenis_upz, per_kecamatan } = kinerjaUpz;

    return (
        <div className="space-y-5">
            {/* 4 KPI Ringkasan UPZ */}
            <div className="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
                <div className="bg-card border-border min-w-0 rounded-2xl border p-4 shadow-xs">
                    <span className="text-muted-foreground text-xs font-medium">Total UPZ Aktif</span>
                    <div className="text-foreground mt-2 text-2xl font-semibold tabular-nums">
                        {formatAngka(ringkasan.total_upz_aktif)} lembaga
                    </div>
                    <p className="text-muted-foreground mt-1.5 text-xs">Unit Pengumpul Zakat terdaftar aktif</p>
                </div>

                <div className="bg-card border-border min-w-0 rounded-2xl border p-4 shadow-xs">
                    <div className="flex items-center justify-between gap-2">
                        <span className="text-muted-foreground text-xs font-medium">UPZ Menyetor</span>
                        <StatusBadge status="aktif" label={ringkasan.persen_partisipasi_label} />
                    </div>
                    <div className="text-foreground mt-2 text-2xl font-semibold tabular-nums">
                        {formatAngka(ringkasan.upz_menyetor)} lembaga
                    </div>
                    <p className="text-muted-foreground mt-1.5 text-xs tabular-nums">
                        Belum menyetor pada {labelPeriode}: {formatAngka(ringkasan.upz_belum_menyetor)} UPZ
                    </p>
                </div>

                <div className="bg-card border-border min-w-0 rounded-2xl border p-4 shadow-xs">
                    <span className="text-muted-foreground text-xs font-medium">Total Setoran UPZ</span>
                    <div className="mt-2">
                        <NominalRupiah nilai={ringkasan.total_setoran_upz} className="text-success" />
                    </div>
                    <p className="text-muted-foreground mt-1.5 text-xs tabular-nums">
                        {formatAngka(ringkasan.jumlah_transaksi_upz)} transaksi setoran final
                    </p>
                </div>

                <div className="bg-card border-border min-w-0 rounded-2xl border p-4 shadow-xs">
                    <span className="text-muted-foreground text-xs font-medium">Porsi terhadap Total Pengumpulan</span>
                    <div className="text-foreground mt-2 text-2xl font-semibold tabular-nums">
                        {ringkasan.porsi_terhadap_pengumpulan_label}
                    </div>
                    <p className="text-muted-foreground mt-1.5 text-xs">Kontribusi UPZ pada {labelPeriode}</p>
                </div>
            </div>

            {/* Tabel Rekap Setoran per Jenis UPZ & per Kecamatan */}
            <div className="grid gap-4 lg:grid-cols-2">
                <section className="bg-card border-border rounded-2xl border p-5 shadow-xs">
                    <h3 className="text-foreground text-base font-semibold">Rekap Setoran per Jenis UPZ</h3>
                    <p className="text-muted-foreground mt-0.5 text-xs">
                        Kinerja penghimpunan berdasarkan kategori lembaga (OPD, BUMD, Kecamatan, Kemenag, Desa, dll.) pada {labelPeriode}.
                    </p>

                    {per_jenis_upz.length === 0 ? (
                        <div className="mt-4">
                            <EmptyState
                                title="Belum Ada Jenis UPZ Aktif"
                                description="Master jenis UPZ belum tersedia atau belum ada setoran UPZ pada periode ini."
                            />
                        </div>
                    ) : (
                        <div className="mt-4 overflow-x-auto">
                            <table className="w-full text-left text-sm">
                                <thead>
                                    <tr className="border-border text-muted-foreground border-b text-[11px] font-semibold tracking-wider uppercase">
                                        <th className="pb-2">Jenis UPZ</th>
                                        <th className="pb-2 text-right">Aktif</th>
                                        <th className="pb-2 text-right">Menyetor</th>
                                        <th className="pb-2 text-right">Transaksi</th>
                                        <th className="pb-2 text-right">Total Setoran</th>
                                        <th className="pb-2 text-right">Porsi</th>
                                    </tr>
                                </thead>
                                <tbody className="divide-border divide-y">
                                    {per_jenis_upz.map((ju) => (
                                        <tr key={ju.kode} className="hover:bg-surface-subtle h-10 transition-colors">
                                            <td className="text-foreground py-2 font-medium">{ju.nama}</td>
                                            <td className="text-muted-foreground py-2 text-right tabular-nums">
                                                {formatAngka(ju.total_upz_aktif)}
                                            </td>
                                            <td className="text-muted-foreground py-2 text-right tabular-nums">
                                                {formatAngka(ju.upz_menyetor)}
                                            </td>
                                            <td className="text-muted-foreground py-2 text-right tabular-nums">
                                                {formatAngka(ju.jumlah_transaksi)}
                                            </td>
                                            <td className="text-success py-2 text-right font-semibold tabular-nums">
                                                {formatRupiah(ju.total_setoran)}
                                            </td>
                                            <td className="text-muted-foreground py-2 text-right tabular-nums">
                                                {ju.porsi_label}
                                            </td>
                                        </tr>
                                    ))}
                                </tbody>
                            </table>
                        </div>
                    )}
                </section>

                <section className="bg-card border-border rounded-2xl border p-5 shadow-xs">
                    <h3 className="text-foreground text-base font-semibold">Rekap Setoran UPZ per Kecamatan</h3>
                    <p className="text-muted-foreground mt-0.5 text-xs">
                        Jumlah UPZ aktif, partisipasi menyetor, dan nominal setoran UPZ per kecamatan ({labelPeriode}).
                    </p>

                    {per_kecamatan.length === 0 ? (
                        <div className="mt-4">
                            <EmptyState
                                title="Belum Ada Sebaran UPZ per Kecamatan"
                                description="Data akan tampil setelah UPZ dikaitkan dengan wilayah desa/kecamatan."
                            />
                        </div>
                    ) : (
                        <div className="mt-4 overflow-x-auto">
                            <table className="w-full text-left text-sm">
                                <thead>
                                    <tr className="border-border text-muted-foreground border-b text-[11px] font-semibold tracking-wider uppercase">
                                        <th className="pb-2">Kecamatan</th>
                                        <th className="pb-2 text-right">UPZ Aktif</th>
                                        <th className="pb-2 text-right">Menyetor</th>
                                        <th className="pb-2 text-right">Transaksi</th>
                                        <th className="pb-2 text-right">Total Setoran</th>
                                    </tr>
                                </thead>
                                <tbody className="divide-border divide-y">
                                    {per_kecamatan.map((row) => (
                                        <tr key={row.kecamatan} className="hover:bg-surface-subtle h-10 transition-colors">
                                            <td className="text-foreground py-2 font-medium">{row.kecamatan}</td>
                                            <td className="text-muted-foreground py-2 text-right tabular-nums">
                                                {formatAngka(row.total_upz_aktif)}
                                            </td>
                                            <td className="text-muted-foreground py-2 text-right tabular-nums">
                                                {formatAngka(row.upz_menyetor)}
                                            </td>
                                            <td className="text-muted-foreground py-2 text-right tabular-nums">
                                                {formatAngka(row.jumlah_transaksi)}
                                            </td>
                                            <td className="text-success py-2 text-right font-semibold tabular-nums">
                                                {formatRupiah(row.total_setoran)}
                                            </td>
                                        </tr>
                                    ))}
                                </tbody>
                            </table>
                        </div>
                    )}
                </section>
            </div>
        </div>
    );
}
