import { NominalRupiah, PageHeader, PratinjauPdfModal, StatusBadge } from '@/components/app';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import AppLayout from '@/layouts/app-layout';
import { type BreadcrumbItem } from '@/types';
import { Head, Link, router, useForm } from '@inertiajs/react';
import {
    AlertTriangle,
    Archive,
    ArrowLeft,
    CheckCircle2,
    FileDown,
    FileSpreadsheet,
    GitBranch,
    Printer,
    Save,
    ShieldCheck,
} from 'lucide-react';
import * as React from 'react';

interface ValidasiItem {
    id: string;
    judul: string;
    nilai_kiri: number;
    nilai_kanan: number;
    selisih: number;
    lulus: boolean;
}

interface BarisSaldo {
    kode: string;
    nama: string;
    berjalan: number;
    pembanding: number;
}

interface KolomPerubahanDana {
    kode: string;
    nama: string;
    saldo_awal: number;
    penerimaan: number;
    bagian_amil_masuk: number;
    bagian_amil_keluar: number;
    penyaluran_beban: number;
    surplus_defisit: number;
    saldo_akhir: number;
    saldo_akhir_pembanding: number;
}

interface BarisAsetKelolaan {
    kode: string;
    nama: string;
    perolehan_awal: number;
    penambahan: number;
    pengurangan: number;
    perolehan_akhir: number;
    akumulasi_awal: number;
    penyusutan_periode: number;
    akumulasi_akhir: number;
    nilai_buku_akhir: number;
}

interface Props {
    laporan: {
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
        mode_tampil: 'lengkap_6' | 'ringkas_psak_4';
        status: 'draft' | 'disahkan' | 'digantikan' | 'arsip';
        versi: number;
        induk_versi: { id: number; nomor: string; versi: number } | null;
        narasi_calk: {
            gambaran_umum: string;
            dasar_penyusunan: string;
            kebijakan_akuntansi: string;
            pengungkapan_nonhalal: string;
            catatan_tambahan: string;
        };
        dokumen_arsip_id: number | null;
        url_opini_audit: string | null;
        nama_opini_audit: string | null;
        pembuat: string;
        disahkan_oleh: string | null;
        disahkan_at: string;
        catatan_pengesahan: string | null;
    };
    data_psak: {
        meta: {
            tahun: number;
            tahun_pembanding: number;
            tanggal_awal: string;
            tanggal_akhir: string;
            mode_kelompok: string;
            jumlah_jurnal_posted: number;
        };
        posisi_keuangan: {
            aset_lancar: {
                kas_setara_kas: BarisSaldo[];
                piutang_dan_uang_muka: BarisSaldo[];
                total: number;
                total_pembanding: number;
            };
            aset_tidak_lancar: {
                aset_tetap_bruto: BarisSaldo[];
                akumulasi_penyusutan: BarisSaldo[];
                total_neto: number;
                total_neto_pembanding: number;
            };
            total_kas_dan_setara_kas: number;
            total_aset: number;
            total_aset_pembanding: number;
            liabilitas: {
                baris: BarisSaldo[];
                total: number;
                total_pembanding: number;
            };
            saldo_dana: {
                baris: BarisSaldo[];
                total: number;
                total_pembanding: number;
            };
            total_liabilitas_dan_saldo_dana: number;
            total_liabilitas_dan_saldo_dana_pembanding: number;
        };
        perubahan_dana: {
            kolom: Record<string, KolomPerubahanDana>;
            total: KolomPerubahanDana;
        };
        aset_kelolaan: {
            baris: BarisAsetKelolaan[];
            total: BarisAsetKelolaan;
        };
        arus_kas: {
            kas_awal: number;
            aktivitas_operasi: { baris: { kode: string; nama: string; jumlah: number }[]; total: number };
            aktivitas_investasi: { baris: { kode: string; nama: string; jumlah: number }[]; total: number };
            aktivitas_pendanaan: { baris: { kode: string; nama: string; jumlah: number }[]; total: number };
            kenaikan_penurunan_kas: number;
            kas_akhir: number;
        };
        calk: {
            narasi: Record<string, string>;
            rincian_akun: { kode: string; nama: string; tipe: string; berjalan: number; pembanding: number; selisih: number }[];
        };
        validasi: ValidasiItem[];
    };
    hak_akses: {
        kelola: boolean;
        setujui: boolean;
        ada_draft_di_periode: boolean;
    };
}

type TabKomponen = 'posisi' | 'perubahan_dana' | 'aset' | 'arus_kas' | 'calk';

export default function LaporanKeuanganShow({ laporan, data_psak, hak_akses }: Props) {
    const breadcrumbs: BreadcrumbItem[] = [
        { title: 'PKP', href: '/pkp' },
        { title: 'Keuangan', href: '/pkp/keuangan' },
        { title: 'Laporan PSAK 109', href: '/pkp/keuangan/laporan' },
        { title: laporan.nomor, href: '#' },
    ];

    const [tabAktif, setTabAktif] = React.useState<TabKomponen>('posisi');
    const [pratinjauPdf, setPratinjauPdf] = React.useState(false);
    const [catatanSah, setCatatanSah] = React.useState('');
    const [alasanRevisi, setAlasanRevisi] = React.useState('');

    const formEdit = useForm<{
        id: number;
        judul: string;
        tahun: number;
        jenis_periode: string;
        bulan_awal: number;
        bulan_akhir: number;
        status_audit: 'unaudited' | 'audited';
        mode_kelompok: 'lengkap_6' | 'ringkas_psak_4';
        narasi_calk: {
            gambaran_umum: string;
            dasar_penyusunan: string;
            kebijakan_akuntansi: string;
            pengungkapan_nonhalal: string;
            catatan_tambahan: string;
        };
        berkas_audit: File | null;
    }>({
        id: laporan.id,
        judul: laporan.judul,
        tahun: laporan.tahun,
        jenis_periode: laporan.jenis_periode,
        bulan_awal: laporan.bulan_awal,
        bulan_akhir: laporan.bulan_akhir,
        status_audit: laporan.status_audit,
        mode_kelompok: laporan.mode_kelompok,
        narasi_calk: {
            gambaran_umum: laporan.narasi_calk.gambaran_umum ?? '',
            dasar_penyusunan: laporan.narasi_calk.dasar_penyusunan ?? '',
            kebijakan_akuntansi: laporan.narasi_calk.kebijakan_akuntansi ?? '',
            pengungkapan_nonhalal: laporan.narasi_calk.pengungkapan_nonhalal ?? '',
            catatan_tambahan: laporan.narasi_calk.catatan_tambahan ?? '',
        },
        berkas_audit: null,
    });

    const semuaValid = data_psak.validasi.every((v) => v.lulus);
    const adalahDraft = laporan.status === 'draft';
    const kolamDaftar = Object.values(data_psak.perubahan_dana.kolom);

    function gantiModeTampil(mode: 'lengkap_6' | 'ringkas_psak_4'): void {
        router.get(
            `/pkp/keuangan/laporan/${laporan.id}`,
            { mode_kelompok: mode },
            { preserveState: true, replace: true },
        );
    }

    function simpanDraftCalk(e: React.FormEvent): void {
        e.preventDefault();
        formEdit.post('/pkp/keuangan/laporan', {
            forceFormData: true,
        });
    }

    function sahkanLaporan(): void {
        router.post(`/pkp/keuangan/laporan/${laporan.id}/sahkan`, {
            catatan_pengesahan: catatanSah,
        });
    }

    function buatRevisi(): void {
        if (alasanRevisi.trim().length < 5) {
            return;
        }
        router.post(`/pkp/keuangan/laporan/${laporan.id}/revisi`, {
            alasan: alasanRevisi,
        });
    }

    function arsipkanLaporan(): void {
        router.post(`/pkp/keuangan/laporan/${laporan.id}/arsipkan`, {
            alasan: 'Diarsipkan dari halaman detail laporan keuangan.',
        });
    }

    return (
        <AppLayout breadcrumbs={breadcrumbs}>
            <Head title={`${laporan.nomor} - Laporan PSAK 109`} />

            <div className="space-y-6 p-4 md:p-6">
                <PageHeader
                    title={`${laporan.judul} (Versi ${laporan.versi})`}
                    description={`Nomor ${laporan.nomor} | Periode ${laporan.periode_label} | Sumber: ${data_psak.meta.jumlah_jurnal_posted} jurnal posted`}
                    actions={
                        <div className="flex flex-wrap items-center gap-2">
                            <Button variant="outline" asChild>
                                <Link href="/pkp/keuangan/laporan">
                                    <ArrowLeft className="mr-1.5 h-4 w-4" aria-hidden="true" />
                                    Kembali
                                </Link>
                            </Button>

                            <Button variant="outline" onClick={() => setPratinjauPdf(true)}>
                                <Printer className="mr-1.5 h-4 w-4" aria-hidden="true" />
                                Pratinjau PDF
                            </Button>

                            <Button variant="outline" asChild>
                                <a
                                    href={`/pkp/keuangan/laporan/${laporan.id}/excel?mode_kelompok=${laporan.mode_tampil}`}
                                >
                                    <FileSpreadsheet className="mr-1.5 h-4 w-4" aria-hidden="true" />
                                    Ekspor Excel (5 Sheet)
                                </a>
                            </Button>
                        </div>
                    }
                />

                {/* Status, Mode Kelompok & Pemeriksaan Validasi */}
                <div className="border-border bg-card space-y-4 rounded-xl border p-4">
                    <div className="flex flex-wrap items-center justify-between gap-3">
                        <div className="flex flex-wrap items-center gap-2.5 text-sm">
                            <StatusBadge
                                status={laporan.status}
                                variant={
                                    laporan.status === 'disahkan'
                                        ? 'final'
                                        : laporan.status === 'draft'
                                          ? 'warning'
                                          : 'draft'
                                }
                                label={
                                    laporan.status === 'disahkan'
                                        ? 'Disahkan & Terkunci'
                                        : laporan.status === 'digantikan'
                                          ? 'Digantikan Revisi'
                                          : laporan.status === 'arsip'
                                            ? 'Diarsipkan'
                                            : 'Draft (Dinamis dari Jurnal Posted)'
                                }
                            />
                            <span className="border-border rounded-md border px-2 py-0.5 text-xs font-medium uppercase">
                                {laporan.status_audit}
                            </span>
                            {laporan.dokumen_arsip_id && (
                                <Link
                                    href="/pkp/arsip"
                                    className="text-primary text-xs font-medium hover:underline"
                                >
                                    Terbit di Arsip PKP
                                </Link>
                            )}
                            {laporan.url_opini_audit && (
                                <a
                                    href={laporan.url_opini_audit}
                                    target="_blank"
                                    rel="noreferrer"
                                    className="text-primary inline-flex items-center gap-1 text-xs font-medium hover:underline"
                                >
                                    <FileDown className="h-3.5 w-3.5" aria-hidden="true" />
                                    Opini KAP ({laporan.nama_opini_audit})
                                </a>
                            )}
                        </div>

                        <div className="border-border inline-flex rounded-lg border p-0.5 text-xs">
                            <button
                                type="button"
                                onClick={() => gantiModeTampil('lengkap_6')}
                                className={`rounded-md px-3 py-1.5 font-medium transition-colors ${
                                    laporan.mode_tampil === 'lengkap_6'
                                        ? 'bg-primary text-primary-foreground'
                                        : 'text-muted-foreground hover:text-foreground'
                                }`}
                            >
                                Lengkap (6 Kelompok)
                            </button>
                            <button
                                type="button"
                                onClick={() => gantiModeTampil('ringkas_psak_4')}
                                className={`rounded-md px-3 py-1.5 font-medium transition-colors ${
                                    laporan.mode_tampil === 'ringkas_psak_4'
                                        ? 'bg-primary text-primary-foreground'
                                        : 'text-muted-foreground hover:text-foreground'
                                }`}
                            >
                                Ringkas PSAK 109 (4 Kelompok)
                            </button>
                        </div>
                    </div>

                    <div className="grid gap-3 md:grid-cols-3">
                        {data_psak.validasi.map((v) => (
                            <div
                                key={v.id}
                                className={`rounded-lg border px-3 py-2.5 text-xs ${
                                    v.lulus
                                        ? 'border-border bg-muted/20'
                                        : 'border-destructive/40 bg-destructive/5'
                                }`}
                            >
                                <div className="flex items-center gap-1.5 font-semibold">
                                    {v.lulus ? (
                                        <CheckCircle2 className="text-success h-4 w-4 shrink-0" aria-hidden="true" />
                                    ) : (
                                        <AlertTriangle className="text-destructive h-4 w-4 shrink-0" aria-hidden="true" />
                                    )}
                                    <span>{v.id}</span>
                                </div>
                                <p className="text-muted-foreground mt-1">{v.judul}</p>
                                {!v.lulus && (
                                    <p className="text-destructive mt-1 font-medium">
                                        Selisih: <NominalRupiah nilai={v.selisih} />
                                    </p>
                                )}
                            </div>
                        ))}
                    </div>

                    {adalahDraft && hak_akses.ada_draft_di_periode && (
                        <div className="border-warning/40 bg-warning/10 text-foreground flex items-start gap-2 rounded-lg border px-3 py-2.5 text-xs">
                            <AlertTriangle className="text-warning mt-0.5 h-4 w-4 shrink-0" aria-hidden="true" />
                            <div>
                                <strong>KEU-BR-07:</strong> Masih terdapat jurnal berstatus draft pada rentang periode{' '}
                                <strong>{laporan.periode_label}</strong>. Silakan posting atau batalkan seluruh draft terlebih dahulu sebelum mengesahkan laporan.
                            </div>
                        </div>
                    )}
                </div>

                {/* Navigasi 5 Komponen PSAK 109/409 */}
                <div className="border-border flex flex-wrap gap-2 border-b pb-2">
                    {(
                        [
                            ['posisi', '1. Posisi Keuangan'],
                            ['perubahan_dana', '2. Perubahan Dana'],
                            ['aset', '3. Aset Kelolaan'],
                            ['arus_kas', '4. Arus Kas'],
                            ['calk', '5. Catatan atas Laporan Keuangan (CaLK)'],
                        ] as [TabKomponen, string][]
                    ).map(([id, label]) => (
                        <button
                            key={id}
                            type="button"
                            onClick={() => setTabAktif(id)}
                            className={`rounded-lg px-3.5 py-2 text-xs font-medium transition-colors ${
                                tabAktif === id
                                    ? 'bg-primary text-primary-foreground'
                                    : 'text-muted-foreground hover:bg-muted hover:text-foreground'
                            }`}
                        >
                            {label}
                        </button>
                    ))}
                </div>

                {/* Konten Tab */}
                {tabAktif === 'posisi' && (
                    <div className="border-border bg-card overflow-x-auto rounded-xl border">
                        <table className="w-full text-left text-sm">
                            <thead className="border-border bg-muted/40 text-muted-foreground border-b text-xs">
                                <tr>
                                    <th className="px-4 py-3 font-medium">Kode COA</th>
                                    <th className="px-4 py-3 font-medium">Uraian Pos</th>
                                    <th className="px-4 py-3 text-right font-medium">Periode Berjalan ({data_psak.meta.tahun})</th>
                                    <th className="px-4 py-3 text-right font-medium">Pembanding ({data_psak.meta.tahun_pembanding})</th>
                                </tr>
                            </thead>
                            <tbody className="divide-border divide-y text-xs">
                                <tr className="bg-muted/20 font-semibold">
                                    <td colSpan={4} className="px-4 py-2">ASET LANCAR</td>
                                </tr>
                                {data_psak.posisi_keuangan.aset_lancar.kas_setara_kas.map((b) => (
                                    <tr key={b.kode}>
                                        <td className="px-4 py-2 font-mono">{b.kode}</td>
                                        <td className="px-4 py-2">{b.nama}</td>
                                        <td className="px-4 py-2 text-right"><NominalRupiah nilai={b.berjalan} /></td>
                                        <td className="px-4 py-2 text-right"><NominalRupiah nilai={b.pembanding} /></td>
                                    </tr>
                                ))}
                                {data_psak.posisi_keuangan.aset_lancar.piutang_dan_uang_muka.map((b) => (
                                    <tr key={b.kode}>
                                        <td className="px-4 py-2 font-mono">{b.kode}</td>
                                        <td className="px-4 py-2">{b.nama}</td>
                                        <td className="px-4 py-2 text-right"><NominalRupiah nilai={b.berjalan} /></td>
                                        <td className="px-4 py-2 text-right"><NominalRupiah nilai={b.pembanding} /></td>
                                    </tr>
                                ))}
                                <tr className="bg-muted/10 font-semibold">
                                    <td colSpan={2} className="px-4 py-2">Jumlah Aset Lancar</td>
                                    <td className="px-4 py-2 text-right"><NominalRupiah nilai={data_psak.posisi_keuangan.aset_lancar.total} /></td>
                                    <td className="px-4 py-2 text-right"><NominalRupiah nilai={data_psak.posisi_keuangan.aset_lancar.total_pembanding} /></td>
                                </tr>

                                <tr className="bg-muted/20 font-semibold">
                                    <td colSpan={4} className="px-4 py-2">ASET TIDAK LANCAR / ASET KELOLAAN</td>
                                </tr>
                                {data_psak.posisi_keuangan.aset_tidak_lancar.aset_tetap_bruto.map((b) => (
                                    <tr key={b.kode}>
                                        <td className="px-4 py-2 font-mono">{b.kode}</td>
                                        <td className="px-4 py-2">{b.nama}</td>
                                        <td className="px-4 py-2 text-right"><NominalRupiah nilai={b.berjalan} /></td>
                                        <td className="px-4 py-2 text-right"><NominalRupiah nilai={b.pembanding} /></td>
                                    </tr>
                                ))}
                                {data_psak.posisi_keuangan.aset_tidak_lancar.akumulasi_penyusutan.map((b) => (
                                    <tr key={b.kode}>
                                        <td className="px-4 py-2 font-mono">{b.kode}</td>
                                        <td className="px-4 py-2">({b.nama})</td>
                                        <td className="px-4 py-2 text-right"><NominalRupiah nilai={-b.berjalan} /></td>
                                        <td className="px-4 py-2 text-right"><NominalRupiah nilai={-b.pembanding} /></td>
                                    </tr>
                                ))}
                                <tr className="bg-muted/30 font-semibold">
                                    <td colSpan={2} className="px-4 py-2.5">TOTAL ASET</td>
                                    <td className="px-4 py-2.5 text-right"><NominalRupiah nilai={data_psak.posisi_keuangan.total_aset} /></td>
                                    <td className="px-4 py-2.5 text-right"><NominalRupiah nilai={data_psak.posisi_keuangan.total_aset_pembanding} /></td>
                                </tr>

                                <tr className="bg-muted/20 font-semibold">
                                    <td colSpan={4} className="px-4 py-2">LIABILITAS</td>
                                </tr>
                                {data_psak.posisi_keuangan.liabilitas.baris.map((b) => (
                                    <tr key={b.kode}>
                                        <td className="px-4 py-2 font-mono">{b.kode}</td>
                                        <td className="px-4 py-2">{b.nama}</td>
                                        <td className="px-4 py-2 text-right"><NominalRupiah nilai={b.berjalan} /></td>
                                        <td className="px-4 py-2 text-right"><NominalRupiah nilai={b.pembanding} /></td>
                                    </tr>
                                ))}
                                <tr className="bg-muted/10 font-semibold">
                                    <td colSpan={2} className="px-4 py-2">Jumlah Liabilitas</td>
                                    <td className="px-4 py-2 text-right"><NominalRupiah nilai={data_psak.posisi_keuangan.liabilitas.total} /></td>
                                    <td className="px-4 py-2 text-right"><NominalRupiah nilai={data_psak.posisi_keuangan.liabilitas.total_pembanding} /></td>
                                </tr>

                                <tr className="bg-muted/20 font-semibold">
                                    <td colSpan={4} className="px-4 py-2">SALDO DANA</td>
                                </tr>
                                {data_psak.posisi_keuangan.saldo_dana.baris.map((b) => (
                                    <tr key={b.kode}>
                                        <td className="px-4 py-2 font-mono">{b.kode}</td>
                                        <td className="px-4 py-2">{b.nama}</td>
                                        <td className="px-4 py-2 text-right"><NominalRupiah nilai={b.berjalan} /></td>
                                        <td className="px-4 py-2 text-right"><NominalRupiah nilai={b.pembanding} /></td>
                                    </tr>
                                ))}
                                <tr className="bg-muted/30 font-semibold">
                                    <td colSpan={2} className="px-4 py-2.5">TOTAL LIABILITAS DAN SALDO DANA</td>
                                    <td className="px-4 py-2.5 text-right"><NominalRupiah nilai={data_psak.posisi_keuangan.total_liabilitas_dan_saldo_dana} /></td>
                                    <td className="px-4 py-2.5 text-right"><NominalRupiah nilai={data_psak.posisi_keuangan.total_liabilitas_dan_saldo_dana_pembanding} /></td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                )}

                {tabAktif === 'perubahan_dana' && (
                    <div className="border-border bg-card overflow-x-auto rounded-xl border">
                        <table className="w-full text-left text-xs">
                            <thead className="border-border bg-muted/40 text-muted-foreground border-b">
                                <tr>
                                    <th className="px-4 py-3 font-medium">Komponen Perubahan Dana</th>
                                    {kolamDaftar.map((k) => (
                                        <th key={k.kode} className="px-4 py-3 text-right font-medium">
                                            {k.kode}
                                        </th>
                                    ))}
                                    <th className="px-4 py-3 text-right font-medium">Total</th>
                                </tr>
                            </thead>
                            <tbody className="divide-border divide-y">
                                {(
                                    [
                                        ['Saldo Awal Dana', 'saldo_awal'],
                                        ['Penerimaan Dana', 'penerimaan'],
                                        ['Bagian Amil Masuk', 'bagian_amil_masuk'],
                                        ['Bagian Amil Dipindahkan', 'bagian_amil_keluar'],
                                        ['Penyaluran dan Beban', 'penyaluran_beban'],
                                        ['Surplus / (Defisit) Periode', 'surplus_defisit'],
                                        ['Saldo Akhir Dana', 'saldo_akhir'],
                                    ] as [string, keyof KolomPerubahanDana][]
                                ).map(([label, key]) => (
                                    <tr key={key} className={key === 'saldo_akhir' ? 'bg-muted/30 font-semibold' : ''}>
                                        <td className="px-4 py-2.5">{label}</td>
                                        {kolamDaftar.map((k) => (
                                            <td key={k.kode} className="px-4 py-2.5 text-right whitespace-nowrap">
                                                <NominalRupiah nilai={Number(k[key])} />
                                            </td>
                                        ))}
                                        <td className="px-4 py-2.5 text-right whitespace-nowrap font-semibold">
                                            <NominalRupiah nilai={Number(data_psak.perubahan_dana.total[key])} />
                                        </td>
                                    </tr>
                                ))}
                            </tbody>
                        </table>
                    </div>
                )}

                {tabAktif === 'aset' && (
                    <div className="border-border bg-card overflow-x-auto rounded-xl border">
                        <table className="w-full text-left text-xs">
                            <thead className="border-border bg-muted/40 text-muted-foreground border-b">
                                <tr>
                                    <th className="px-4 py-3 font-medium">Akun Aset</th>
                                    <th className="px-4 py-3 text-right font-medium">Perolehan Awal</th>
                                    <th className="px-4 py-3 text-right font-medium">Penambahan</th>
                                    <th className="px-4 py-3 text-right font-medium">Pengurangan</th>
                                    <th className="px-4 py-3 text-right font-medium">Akumulasi Awal</th>
                                    <th className="px-4 py-3 text-right font-medium">Susut Periode</th>
                                    <th className="px-4 py-3 text-right font-medium">Nilai Buku Akhir</th>
                                </tr>
                            </thead>
                            <tbody className="divide-border divide-y">
                                {data_psak.aset_kelolaan.baris.length === 0 ? (
                                    <tr>
                                        <td colSpan={7} className="text-muted-foreground px-4 py-6 text-center">
                                            Belum ada mutasi aset kelolaan tercatat pada jurnal posted periode ini.
                                        </td>
                                    </tr>
                                ) : (
                                    data_psak.aset_kelolaan.baris.map((b) => (
                                        <tr key={b.kode}>
                                            <td className="px-4 py-2.5">
                                                <span className="font-mono">{b.kode}</span> {b.nama}
                                            </td>
                                            <td className="px-4 py-2.5 text-right"><NominalRupiah nilai={b.perolehan_awal} /></td>
                                            <td className="px-4 py-2.5 text-right"><NominalRupiah nilai={b.penambahan} /></td>
                                            <td className="px-4 py-2.5 text-right"><NominalRupiah nilai={b.pengurangan} /></td>
                                            <td className="px-4 py-2.5 text-right"><NominalRupiah nilai={b.akumulasi_awal} /></td>
                                            <td className="px-4 py-2.5 text-right"><NominalRupiah nilai={b.penyusutan_periode} /></td>
                                            <td className="px-4 py-2.5 text-right font-semibold"><NominalRupiah nilai={b.nilai_buku_akhir} /></td>
                                        </tr>
                                    ))
                                )}
                            </tbody>
                        </table>
                    </div>
                )}

                {tabAktif === 'arus_kas' && (
                    <div className="border-border bg-card overflow-x-auto rounded-xl border">
                        <table className="w-full text-left text-xs">
                            <thead className="border-border bg-muted/40 text-muted-foreground border-b">
                                <tr>
                                    <th className="px-4 py-3 font-medium">Kode COA</th>
                                    <th className="px-4 py-3 font-medium">Uraian Arus Kas (Metode Langsung)</th>
                                    <th className="px-4 py-3 text-right font-medium">Jumlah</th>
                                </tr>
                            </thead>
                            <tbody className="divide-border divide-y">
                                <tr className="font-semibold">
                                    <td className="px-4 py-2.5" />
                                    <td className="px-4 py-2.5">Kas dan Setara Kas Awal Periode</td>
                                    <td className="px-4 py-2.5 text-right"><NominalRupiah nilai={data_psak.arus_kas.kas_awal} /></td>
                                </tr>
                                <tr className="bg-muted/20 font-semibold">
                                    <td colSpan={3} className="px-4 py-2">AKTIVITAS OPERASI</td>
                                </tr>
                                {data_psak.arus_kas.aktivitas_operasi.baris.map((b) => (
                                    <tr key={b.kode}>
                                        <td className="px-4 py-2 font-mono">{b.kode}</td>
                                        <td className="px-4 py-2">{b.nama}</td>
                                        <td className="px-4 py-2 text-right"><NominalRupiah nilai={b.jumlah} /></td>
                                    </tr>
                                ))}
                                <tr className="font-semibold">
                                    <td colSpan={2} className="px-4 py-2">Arus Kas Bersih Aktivitas Operasi</td>
                                    <td className="px-4 py-2 text-right"><NominalRupiah nilai={data_psak.arus_kas.aktivitas_operasi.total} /></td>
                                </tr>
                                <tr className="bg-muted/20 font-semibold">
                                    <td colSpan={3} className="px-4 py-2">AKTIVITAS INVESTASI</td>
                                </tr>
                                {data_psak.arus_kas.aktivitas_investasi.baris.map((b) => (
                                    <tr key={b.kode}>
                                        <td className="px-4 py-2 font-mono">{b.kode}</td>
                                        <td className="px-4 py-2">{b.nama}</td>
                                        <td className="px-4 py-2 text-right"><NominalRupiah nilai={b.jumlah} /></td>
                                    </tr>
                                ))}
                                <tr className="font-semibold">
                                    <td colSpan={2} className="px-4 py-2">Arus Kas Bersih Aktivitas Investasi</td>
                                    <td className="px-4 py-2 text-right"><NominalRupiah nilai={data_psak.arus_kas.aktivitas_investasi.total} /></td>
                                </tr>
                                <tr className="bg-muted/20 font-semibold">
                                    <td colSpan={3} className="px-4 py-2">AKTIVITAS PENDANAAN</td>
                                </tr>
                                {data_psak.arus_kas.aktivitas_pendanaan.baris.map((b) => (
                                    <tr key={b.kode}>
                                        <td className="px-4 py-2 font-mono">{b.kode}</td>
                                        <td className="px-4 py-2">{b.nama}</td>
                                        <td className="px-4 py-2 text-right"><NominalRupiah nilai={b.jumlah} /></td>
                                    </tr>
                                ))}
                                <tr className="bg-muted/30 font-semibold">
                                    <td colSpan={2} className="px-4 py-2.5">KAS DAN SETARA KAS AKHIR PERIODE</td>
                                    <td className="px-4 py-2.5 text-right"><NominalRupiah nilai={data_psak.arus_kas.kas_akhir} /></td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                )}

                {tabAktif === 'calk' && (
                    <div className="space-y-6">
                        <form onSubmit={simpanDraftCalk} className="border-border bg-card space-y-4 rounded-xl border p-5">
                            <h2 className="text-foreground text-base font-semibold">Narasi Pengungkapan CaLK</h2>

                            {(
                                [
                                    ['gambaran_umum', 'a. Gambaran Umum Lembaga'],
                                    ['dasar_penyusunan', 'b. Dasar Penyusunan Laporan Keuangan'],
                                    ['kebijakan_akuntansi', 'c. Kebijakan Akuntansi Utama'],
                                    ['pengungkapan_nonhalal', 'd. Pengungkapan Penerimaan & Penyaluran Dana Nonhalal'],
                                    ['catatan_tambahan', 'e. Catatan Tambahan'],
                                ] as [keyof typeof formEdit.data.narasi_calk, string][]
                            ).map(([kunci, label]) => (
                                <div key={kunci}>
                                    <Label htmlFor={`calk-${kunci}`}>{label}</Label>
                                    <textarea
                                        id={`calk-${kunci}`}
                                        rows={3}
                                        disabled={!adalahDraft || !hak_akses.kelola}
                                        value={formEdit.data.narasi_calk[kunci]}
                                        onChange={(e) =>
                                            formEdit.setData('narasi_calk', {
                                                ...formEdit.data.narasi_calk,
                                                [kunci]: e.target.value,
                                            })
                                        }
                                        className="border-border bg-background text-foreground mt-1.5 w-full rounded-md border p-2.5 text-sm disabled:opacity-70"
                                    />
                                </div>
                            ))}

                            {adalahDraft && hak_akses.kelola && (
                                <div className="flex flex-wrap items-center justify-between gap-3 pt-2">
                                    {formEdit.data.status_audit === 'audited' && (
                                        <div className="max-w-xs">
                                            <Label htmlFor="opini-kap-edit">Perbarui PDF Opini KAP</Label>
                                            <Input
                                                id="opini-kap-edit"
                                                type="file"
                                                accept="application/pdf"
                                                className="mt-1"
                                                onChange={(e) => formEdit.setData('berkas_audit', e.target.files?.[0] ?? null)}
                                            />
                                        </div>
                                    )}
                                    <Button type="submit" disabled={formEdit.processing}>
                                        <Save className="mr-1.5 h-4 w-4" aria-hidden="true" />
                                        {formEdit.processing ? 'Menyimpan...' : 'Simpan Narasi CaLK'}
                                    </Button>
                                </div>
                            )}
                        </form>

                        <div className="border-border bg-card overflow-x-auto rounded-xl border">
                            <table className="w-full text-left text-xs">
                                <thead className="border-border bg-muted/40 text-muted-foreground border-b">
                                    <tr>
                                        <th className="px-4 py-3 font-medium">Kode COA</th>
                                        <th className="px-4 py-3 font-medium">Nama Akun</th>
                                        <th className="px-4 py-3 text-right font-medium">Periode Berjalan</th>
                                        <th className="px-4 py-3 text-right font-medium">Pembanding</th>
                                        <th className="px-4 py-3 text-right font-medium">Selisih</th>
                                    </tr>
                                </thead>
                                <tbody className="divide-border divide-y">
                                    {data_psak.calk.rincian_akun.map((a) => (
                                        <tr key={a.kode}>
                                            <td className="px-4 py-2 font-mono">{a.kode}</td>
                                            <td className="px-4 py-2">{a.nama}</td>
                                            <td className="px-4 py-2 text-right"><NominalRupiah nilai={a.berjalan} /></td>
                                            <td className="px-4 py-2 text-right"><NominalRupiah nilai={a.pembanding} /></td>
                                            <td className="px-4 py-2 text-right"><NominalRupiah nilai={a.selisih} /></td>
                                        </tr>
                                    ))}
                                </tbody>
                            </table>
                        </div>
                    </div>
                )}

                {/* Panel Aksi Pengesahan, Revisi, & Arsip */}
                <div className="border-border bg-card space-y-4 rounded-xl border p-5">
                    {adalahDraft && hak_akses.setujui && (
                        <div className="space-y-3">
                            <h3 className="text-foreground text-sm font-semibold">Pengesahan Laporan Keuangan (Maker-Checker)</h3>
                            <p className="text-muted-foreground text-xs">
                                Mengesahkan laporan mengunci seluruh angka sebagai snapshot historis, menghasilkan PDF resmi bertanda QR, dan menerbitkan otomatis ke Arsip Dokumen PKP.
                            </p>
                            <div className="flex flex-wrap items-end gap-3">
                                <div className="min-w-64 flex-1">
                                    <Label htmlFor="catatan-sah">Catatan Pengesahan (Opsional)</Label>
                                    <Input
                                        id="catatan-sah"
                                        className="mt-1"
                                        placeholder="Contoh: Disetujui sesuai hasil rekonsiliasi saldo kas & bank."
                                        value={catatanSah}
                                        onChange={(e) => setCatatanSah(e.target.value)}
                                    />
                                </div>
                                <Button
                                    onClick={sahkanLaporan}
                                    disabled={hak_akses.ada_draft_di_periode || !semuaValid}
                                >
                                    <ShieldCheck className="mr-1.5 h-4 w-4" aria-hidden="true" />
                                    Sahkan Laporan Keuangan
                                </Button>
                            </div>
                        </div>
                    )}

                    {laporan.status === 'disahkan' && hak_akses.kelola && (
                        <div className="space-y-3">
                            <h3 className="text-foreground text-sm font-semibold">Buat Revisi Versi Baru</h3>
                            <div className="flex flex-wrap items-end gap-3">
                                <div className="min-w-64 flex-1">
                                    <Label htmlFor="alasan-revisi">Alasan Revisi</Label>
                                    <Input
                                        id="alasan-revisi"
                                        className="mt-1"
                                        placeholder="Tuliskan alasan penerbitan revisi versi baru (min. 5 karakter)..."
                                        value={alasanRevisi}
                                        onChange={(e) => setAlasanRevisi(e.target.value)}
                                    />
                                </div>
                                <Button
                                    variant="outline"
                                    onClick={buatRevisi}
                                    disabled={alasanRevisi.trim().length < 5}
                                >
                                    <GitBranch className="mr-1.5 h-4 w-4" aria-hidden="true" />
                                    Buat Revisi Versi {laporan.versi + 1}
                                </Button>
                            </div>
                        </div>
                    )}

                    {['draft', 'digantikan'].includes(laporan.status) && hak_akses.kelola && (
                        <div className="border-border flex justify-end border-t pt-3">
                            <Button variant="outline" size="sm" onClick={arsipkanLaporan}>
                                <Archive className="mr-1.5 h-3.5 w-3.5" aria-hidden="true" />
                                Arsipkan Dokumen Ini
                            </Button>
                        </div>
                    )}
                </div>
            </div>

            <PratinjauPdfModal
                terbuka={pratinjauPdf}
                onTutup={() => setPratinjauPdf(false)}
                judul={`Pratinjau PDF ${laporan.nomor}`}
                urlLihat={`/pkp/keuangan/laporan/${laporan.id}/pdf?pratinjau=1`}
                urlUnduh={`/pkp/keuangan/laporan/${laporan.id}/pdf`}
            />
        </AppLayout>
    );
}
