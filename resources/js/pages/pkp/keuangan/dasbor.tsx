import { NominalRupiah, PageHeader, StatusBadge } from '@/components/app';
import { Button } from '@/components/ui/button';
import AppLayout from '@/layouts/app-layout';
import { type BreadcrumbItem } from '@/types';
import { Head, Link, router } from '@inertiajs/react';
import { AlertTriangle, ArrowLeftRight, ArrowRight, BookText, CheckCircle2, FileCheck2, FileText } from 'lucide-react';

interface Props {
    ringkasan: {
        mode_akuntansi?: boolean;
        tahun: number;
        tanggal_cutover: string | null;
        kpi: {
            total_kas_bank: number;
            total_kas_masuk_tahun?: number;
            total_kas_keluar_tahun?: number;
            dana_siap_salur: number;
            realisasi_belanja_amil: number;
            jurnal_draft_menunggu: number;
            antrean_tindakan_jumlah?: number;
        };
        tren_bulanan: {
            bulan: number;
            label: string;
            kas_masuk: number;
            kas_keluar: number;
        }[];
        komposisi_saldo_dana: {
            kode: string;
            nama: string;
            saldo_akhir: number;
            penerimaan: number;
            penyaluran_beban: number;
        }[];
        validasi_psak: {
            id: string;
            judul: string;
            selisih: number;
            lulus: boolean;
        }[];
        tindakan: {
            pengeluaran_menunggu_jumlah: number;
            permohonan_menunggu_jumlah?: number;
            jurnal_draft_jumlah: number;
            periode_terbuka_jumlah: number;
            laporan_draft_jumlah: number;
            pengeluaran_daftar: {
                id: number;
                nomor: string;
                tanggal: string;
                uraian: string;
                kelompok: string;
                jumlah: number;
                pembuat: string;
            }[];
            permohonan_daftar?: {
                id: number;
                nomor: string;
                tanggal: string;
                mustahik: string;
                program: string;
                sumber_dana: string;
                nominal_disetujui: number;
            }[];
            jurnal_daftar: {
                id: number;
                nomor: string;
                tanggal: string;
                sumber: string;
                keterangan: string;
                total_debit: number;
            }[];
        };
    };
}

export default function DasborKeuangan({ ringkasan }: Props) {
    const modeAkuntansi = Boolean(ringkasan.mode_akuntansi);
    const breadcrumbs: BreadcrumbItem[] = [
        { title: 'PKP', href: '/pkp' },
        { title: 'Dasbor Keuangan', href: '/pkp/keuangan' },
    ];

    const maksimalTren = Math.max(
        1,
        ...ringkasan.tren_bulanan.map((t) => Math.max(t.kas_masuk, t.kas_keluar)),
    );
    const totalSaldoDana = Math.max(
        1,
        ringkasan.komposisi_saldo_dana.reduce((acc, row) => acc + Math.max(0, row.saldo_akhir), 0),
    );
    const tahunIni = new Date().getFullYear();
    const pilihanTahun = [tahunIni + 1, tahunIni, tahunIni - 1, tahunIni - 2];

    return (
        <AppLayout breadcrumbs={breadcrumbs}>
            <Head title={`Dasbor Keuangan ${ringkasan.tahun}`} />

            <div className="space-y-6 p-4 md:p-6">
                <PageHeader
                    title={
                        modeAkuntansi
                            ? `Dasbor Keuangan & Akuntansi PSAK 109 (${ringkasan.tahun})`
                            : `Dasbor Keuangan (${ringkasan.tahun})`
                    }
                    description={
                        modeAkuntansi
                            ? 'Ringkasan posisi kas dan bank, komposisi 6 kelompok dana, serta antrean verifikasi Maker-Checker.'
                            : 'Ringkasan arus kas BKU, saldo kelompok dana, serta antrean pengeluaran kas dan permohonan bantuan.'
                    }
                    actions={
                        <div className="flex flex-wrap items-center gap-2">
                            <label htmlFor="filter-tahun-keu" className="sr-only">
                                Tahun Buku
                            </label>
                            <select
                                id="filter-tahun-keu"
                                value={ringkasan.tahun}
                                onChange={(e) =>
                                    router.get(
                                        '/pkp/keuangan',
                                        { tahun: e.target.value },
                                        { preserveState: true, replace: true },
                                    )
                                }
                                className="border-border bg-card text-foreground h-9 rounded-md border px-3 text-sm"
                            >
                                {pilihanTahun.map((th) => (
                                    <option key={th} value={th}>
                                        Tahun Buku {th}
                                    </option>
                                ))}
                            </select>

                            {modeAkuntansi ? (
                                <>
                                    <Button variant="outline" asChild>
                                        <Link href="/pkp/keuangan/jurnal">
                                            <FileText className="mr-1.5 h-4 w-4" aria-hidden="true" />
                                            Jurnal Umum
                                        </Link>
                                    </Button>
                                    <Button asChild>
                                        <Link href="/pkp/keuangan/laporan">
                                            <FileCheck2 className="mr-1.5 h-4 w-4" aria-hidden="true" />
                                            Laporan PSAK 109
                                        </Link>
                                    </Button>
                                </>
                            ) : (
                                <>
                                    <Button variant="outline" asChild>
                                        <Link href="/pkp/keuangan/bku">
                                            <BookText className="mr-1.5 h-4 w-4" aria-hidden="true" />
                                            Buku Kas Umum
                                        </Link>
                                    </Button>
                                    <Button asChild>
                                        <Link href="/pkp/keuangan/pengeluaran">
                                            <ArrowLeftRight className="mr-1.5 h-4 w-4" aria-hidden="true" />
                                            Pengeluaran Kas
                                        </Link>
                                    </Button>
                                </>
                            )}
                        </div>
                    }
                />

                {/* Maksimal 4 KPI utama */}
                {modeAkuntansi ? (
                    <section aria-label="Ringkasan indikator utama keuangan" className="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                        <div className="border-border bg-card rounded-2xl border p-4">
                            <p className="text-muted-foreground text-xs font-medium">Total Kas &amp; Bank (Posted)</p>
                            <div className="mt-2">
                                <NominalRupiah nilai={ringkasan.kpi.total_kas_bank} varian="kpi" />
                            </div>
                        </div>

                        <div className="border-border bg-card rounded-2xl border p-4">
                            <p className="text-muted-foreground text-xs font-medium">Saldo Dana Siap Salur (Non-Amil)</p>
                            <div className="mt-2">
                                <NominalRupiah nilai={ringkasan.kpi.dana_siap_salur} varian="kpi" />
                            </div>
                        </div>

                        <div className="border-border bg-card rounded-2xl border p-4">
                            <p className="text-muted-foreground text-xs font-medium">Belanja Operasional Amil</p>
                            <div className="mt-2">
                                <NominalRupiah nilai={ringkasan.kpi.realisasi_belanja_amil} varian="kpi" />
                            </div>
                        </div>

                        <div className="border-border bg-card rounded-2xl border p-4">
                            <p className="text-muted-foreground text-xs font-medium">Jurnal Draft Menunggu Posting</p>
                            <div className="text-foreground mt-2 font-mono text-2xl font-semibold tabular-nums">
                                {ringkasan.kpi.jurnal_draft_menunggu}
                            </div>
                        </div>
                    </section>
                ) : (
                    <section aria-label="Ringkasan indikator utama keuangan" className="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                        <div className="border-border bg-card rounded-2xl border p-4">
                            <p className="text-muted-foreground text-xs font-medium">Total Kas Masuk BKU</p>
                            <div className="mt-2">
                                <NominalRupiah nilai={ringkasan.kpi.total_kas_masuk_tahun ?? 0} varian="kpi" />
                            </div>
                        </div>

                        <div className="border-border bg-card rounded-2xl border p-4">
                            <p className="text-muted-foreground text-xs font-medium">Total Kas Keluar BKU</p>
                            <div className="mt-2">
                                <NominalRupiah nilai={ringkasan.kpi.total_kas_keluar_tahun ?? 0} varian="kpi" />
                            </div>
                        </div>

                        <div className="border-border bg-card rounded-2xl border p-4">
                            <p className="text-muted-foreground text-xs font-medium">Belanja Operasional Amil</p>
                            <div className="mt-2">
                                <NominalRupiah nilai={ringkasan.kpi.realisasi_belanja_amil} varian="kpi" />
                            </div>
                        </div>

                        <div className="border-border bg-card rounded-2xl border p-4">
                            <p className="text-muted-foreground text-xs font-medium">Perlu Tindakan Keuangan</p>
                            <div className="text-foreground mt-2 font-mono text-2xl font-semibold tabular-nums">
                                {ringkasan.kpi.antrean_tindakan_jumlah ?? 0}
                            </div>
                            <p className="text-muted-foreground mt-1 text-xs tabular-nums">
                                {ringkasan.tindakan.pengeluaran_menunggu_jumlah} persetujuan ·{' '}
                                {ringkasan.tindakan.permohonan_menunggu_jumlah ?? 0} permohonan
                            </p>
                        </div>
                    </section>
                )}

                {/* Status Validasi KEU-VAL & Info Cutover */}
                {modeAkuntansi && (
                    <div className="border-border bg-card flex flex-wrap items-center justify-between gap-3 rounded-xl border px-4 py-3 text-sm">
                        <div className="flex flex-wrap items-center gap-3">
                            <span className="text-muted-foreground text-xs font-medium">
                                Cutover Jurnal Otomatis:{' '}
                                <strong className="text-foreground font-medium">
                                    {ringkasan.tanggal_cutover ?? 'Belum ditetapkan'}
                                </strong>
                            </span>
                            {ringkasan.validasi_psak.map((v) => (
                                <span
                                    key={v.id}
                                    className="inline-flex items-center gap-1 rounded-md border px-2 py-0.5 text-xs font-medium"
                                >
                                    {v.lulus ? (
                                        <CheckCircle2 className="text-success h-3.5 w-3.5" aria-hidden="true" />
                                    ) : (
                                        <AlertTriangle className="text-warning h-3.5 w-3.5" aria-hidden="true" />
                                    )}
                                    {v.id}
                                </span>
                            ))}
                        </div>
                        <Link
                            href="/pkp/keuangan/buku-besar"
                            className="text-primary inline-flex items-center gap-1 text-xs font-medium hover:underline"
                        >
                            Buka Buku Besar &amp; Neraca Saldo
                            <ArrowRight className="h-3.5 w-3.5" aria-hidden="true" />
                        </Link>
                    </div>
                )}

                {/* Tren Kas Masuk vs Keluar + Komposisi 6 Kelompok Dana */}
                <div className="grid gap-6 lg:grid-cols-12">
                    <div className="border-border bg-card rounded-xl border p-5 lg:col-span-7">
                        <div className="flex items-center justify-between gap-2">
                            <div>
                                <h2 className="text-foreground text-base font-semibold">Arus Kas BKU Bulanan</h2>
                                <p className="text-muted-foreground text-xs">Perbandingan kas masuk dan kas keluar per bulan</p>
                            </div>
                            <div className="flex items-center gap-3 text-xs">
                                <span className="inline-flex items-center gap-1.5">
                                    <span className="bg-primary inline-block h-2.5 w-2.5 rounded-xs" />
                                    Kas Masuk
                                </span>
                                <span className="inline-flex items-center gap-1.5">
                                    <span className="bg-muted-foreground/50 inline-block h-2.5 w-2.5 rounded-xs" />
                                    Kas Keluar
                                </span>
                            </div>
                        </div>

                        <div className="mt-5 grid grid-cols-6 gap-3 sm:grid-cols-12">
                            {ringkasan.tren_bulanan.map((t) => {
                                const tinggiMasuk = Math.max(4, Math.round((t.kas_masuk / maksimalTren) * 110));
                                const tinggiKeluar = Math.max(4, Math.round((t.kas_keluar / maksimalTren) * 110));
                                return (
                                    <div key={t.bulan} className="flex flex-col items-center gap-1.5">
                                        <div className="flex h-28 items-end gap-1">
                                            <div
                                                className="bg-primary w-2.5 rounded-t-xs transition-all"
                                                style={{ height: `${t.kas_masuk > 0 ? tinggiMasuk : 2}px` }}
                                                title={`Masuk ${t.label}: Rp ${t.kas_masuk.toLocaleString('id-ID')}`}
                                            />
                                            <div
                                                className="bg-muted-foreground/45 w-2.5 rounded-t-xs transition-all"
                                                style={{ height: `${t.kas_keluar > 0 ? tinggiKeluar : 2}px` }}
                                                title={`Keluar ${t.label}: Rp ${t.kas_keluar.toLocaleString('id-ID')}`}
                                            />
                                        </div>
                                        <span className="text-muted-foreground text-[11px] font-medium">{t.label}</span>
                                    </div>
                                );
                            })}
                        </div>
                    </div>

                    <div className="border-border bg-card rounded-2xl border p-5 lg:col-span-5">
                        <h2 className="text-foreground text-base font-semibold">
                            {modeAkuntansi ? 'Komposisi Saldo Dana (6 Kelompok)' : 'Komposisi Saldo Kelompok Dana'}
                        </h2>
                        <p className="text-muted-foreground text-xs">
                            {modeAkuntansi
                                ? 'Berdasarkan jurnal posted hingga akhir periode'
                                : 'Saldo tersedia per kelompok dana dari transaksi aktif'}
                        </p>
                        <div className="mt-4 space-y-3">
                            {ringkasan.komposisi_saldo_dana.map((k) => {
                                const persen = Math.min(
                                    100,
                                    Math.max(0, Math.round((Math.max(0, k.saldo_akhir) / totalSaldoDana) * 100)),
                                );
                                return (
                                    <div key={k.kode} className="space-y-1">
                                        <div className="flex items-center justify-between text-xs">
                                            <span className="text-foreground font-medium">
                                                {k.kode} ({k.nama})
                                            </span>
                                            <NominalRupiah nilai={k.saldo_akhir} />
                                        </div>
                                        <div className="bg-muted h-1.5 w-full overflow-hidden rounded-full">
                                            <div className="bg-primary h-full rounded-full" style={{ width: `${persen}%` }} />
                                        </div>
                                    </div>
                                );
                            })}
                        </div>
                    </div>
                </div>

                {/* Daftar Perlu Tindakan */}
                <div className="grid gap-6 lg:grid-cols-2">
                    <div className="border-border bg-card rounded-xl border p-5">
                        <div className="flex items-center justify-between gap-2">
                            <h2 className="text-foreground text-base font-semibold">
                                Pengeluaran Kas Menunggu Persetujuan ({ringkasan.tindakan.pengeluaran_menunggu_jumlah})
                            </h2>
                            <Link href="/pkp/keuangan/pengeluaran" className="text-primary text-xs font-medium hover:underline">
                                Kelola Semua
                            </Link>
                        </div>

                        {ringkasan.tindakan.pengeluaran_daftar.length === 0 ? (
                            <p className="text-muted-foreground mt-4 text-sm">Tidak ada antrean pengeluaran menunggu persetujuan.</p>
                        ) : (
                            <div className="mt-4 overflow-x-auto">
                                <table className="w-full text-left text-xs">
                                    <thead className="border-border text-muted-foreground border-b">
                                        <tr>
                                            <th className="py-2 pr-3 font-medium">Tanggal</th>
                                            <th className="py-2 pr-3 font-medium">Uraian</th>
                                            <th className="py-2 text-right font-medium">Nominal</th>
                                        </tr>
                                    </thead>
                                    <tbody className="divide-border divide-y">
                                        {ringkasan.tindakan.pengeluaran_daftar.map((item) => (
                                            <tr key={item.id}>
                                                <td className="py-2.5 pr-3 whitespace-nowrap">{item.tanggal}</td>
                                                <td className="py-2.5 pr-3">
                                                    <Link
                                                        href={`/pkp/keuangan/pengeluaran/${item.id}`}
                                                        className="text-foreground font-medium hover:underline"
                                                    >
                                                        {item.uraian}
                                                    </Link>
                                                    <div className="text-muted-foreground text-[11px]">{item.pembuat}</div>
                                                </td>
                                                <td className="py-2.5 text-right whitespace-nowrap">
                                                    <NominalRupiah nilai={item.jumlah} />
                                                </td>
                                            </tr>
                                        ))}
                                    </tbody>
                                </table>
                            </div>
                        )}
                    </div>

                    {modeAkuntansi ? (
                        <div className="border-border bg-card rounded-2xl border p-5">
                            <div className="flex items-center justify-between gap-2">
                                <h2 className="text-foreground text-base font-semibold">
                                    Jurnal Draft Belum Posting ({ringkasan.tindakan.jurnal_draft_jumlah})
                                </h2>
                                <Link href="/pkp/keuangan/jurnal?status=draft" className="text-primary text-xs font-medium hover:underline">
                                    Posting Massal
                                </Link>
                            </div>

                            {ringkasan.tindakan.jurnal_daftar.length === 0 ? (
                                <p className="text-muted-foreground mt-4 text-sm">Semua jurnal telah di-posting. Periode siap dilaporkan.</p>
                            ) : (
                                <div className="mt-4 overflow-x-auto">
                                    <table className="w-full text-left text-xs">
                                        <thead className="border-border text-muted-foreground border-b">
                                            <tr>
                                                <th className="py-2 pr-3 font-medium">Nomor</th>
                                                <th className="py-2 pr-3 font-medium">Keterangan</th>
                                                <th className="py-2 text-right font-medium">Nilai</th>
                                            </tr>
                                        </thead>
                                        <tbody className="divide-border divide-y">
                                            {ringkasan.tindakan.jurnal_daftar.map((j) => (
                                                <tr key={j.id}>
                                                    <td className="py-2.5 pr-3 whitespace-nowrap">
                                                        <Link
                                                            href={`/pkp/keuangan/jurnal/${j.id}`}
                                                            className="text-foreground font-mono font-medium hover:underline"
                                                        >
                                                            {j.nomor}
                                                        </Link>
                                                        <div className="mt-0.5">
                                                            <StatusBadge status="draft" variant="warning" label={j.sumber} />
                                                        </div>
                                                    </td>
                                                    <td className="py-2.5 pr-3">{j.keterangan}</td>
                                                    <td className="py-2.5 text-right whitespace-nowrap">
                                                        <NominalRupiah nilai={j.total_debit} />
                                                    </td>
                                                </tr>
                                            ))}
                                        </tbody>
                                    </table>
                                </div>
                            )}
                        </div>
                    ) : (
                        <div className="border-border bg-card rounded-2xl border p-5">
                            <div className="flex items-center justify-between gap-2">
                                <h2 className="text-foreground text-base font-semibold">
                                    Permohonan Menunggu Penyerahan Dana ({ringkasan.tindakan.permohonan_menunggu_jumlah ?? 0})
                                </h2>
                                <Link href="/pkp/keuangan/pengeluaran" className="text-primary text-xs font-medium hover:underline">
                                    Kelola Antrean
                                </Link>
                            </div>

                            {(ringkasan.tindakan.permohonan_daftar ?? []).length === 0 ? (
                                <p className="text-muted-foreground mt-4 text-sm">
                                    Tidak ada permohonan bantuan ACC Ketua yang menunggu penyerahan dana saat ini.
                                </p>
                            ) : (
                                <div className="mt-4 overflow-x-auto">
                                    <table className="w-full text-left text-xs">
                                        <thead className="border-border text-muted-foreground border-b">
                                            <tr>
                                                <th className="py-2 pr-3 font-medium">Permohonan</th>
                                                <th className="py-2 pr-3 font-medium">Penerima &amp; Program</th>
                                                <th className="py-2 text-right font-medium">ACC Ketua</th>
                                            </tr>
                                        </thead>
                                        <tbody className="divide-border divide-y">
                                            {(ringkasan.tindakan.permohonan_daftar ?? []).map((p) => (
                                                <tr key={p.id}>
                                                    <td className="py-2.5 pr-3 whitespace-nowrap">
                                                        <Link
                                                            href={`/pkp/keuangan/pengeluaran/buat?permohonan_id=${p.id}`}
                                                            className="text-primary font-mono font-medium hover:underline"
                                                        >
                                                            {p.nomor}
                                                        </Link>
                                                        <div className="text-muted-foreground text-[11px] tabular-nums">{p.tanggal}</div>
                                                    </td>
                                                    <td className="py-2.5 pr-3">
                                                        <p className="text-foreground font-medium">{p.mustahik}</p>
                                                        <p className="text-muted-foreground text-[11px]">
                                                            {p.program} · {p.sumber_dana}
                                                        </p>
                                                    </td>
                                                    <td className="py-2.5 text-right whitespace-nowrap">
                                                        <NominalRupiah nilai={p.nominal_disetujui} />
                                                    </td>
                                                </tr>
                                            ))}
                                        </tbody>
                                    </table>
                                </div>
                            )}
                        </div>
                    )}
                </div>
            </div>
        </AppLayout>
    );
}
