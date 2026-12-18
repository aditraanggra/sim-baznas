import { InputRupiah, NominalRupiah, PageHeader, StatusBadge } from '@/components/app';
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
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';
import AppLayout from '@/layouts/app-layout';
import { formatRupiah } from '@/lib/format';
import { labelStatusUmum } from '@/lib/rkat-label';
import { cn } from '@/lib/utils';
import { type BreadcrumbItem } from '@/types';
import { Head, Link, router } from '@inertiajs/react';
import { AlertTriangle, Archive, ArrowDownToLine, CheckCircle2, Lock, Plus, Printer, Save, Trash2, Unlock } from 'lucide-react';
import * as React from 'react';

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Perencanaan, Keuangan & Pelaporan', href: '/pkp' },
    { title: 'Keuangan', href: '/pkp/keuangan' },
    { title: 'Saldo Rekening', href: '/pkp/keuangan/posisi-keuangan/saldo-rekening' },
];

interface ItemBaris {
    uraian: string;
    nominal: number;
}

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

interface LaporanDetail {
    id: number;
    uuid: string;
    tanggal_periode: string;
    tanggal_cutoff: string;
    periode_label: string;
    cutoff_label_upper: string;
    status: 'draft' | 'final' | 'arsip';
    catatan: string | null;
    saldo_awal: number;
    penerimaan_items: { id?: number; urutan: number; uraian: string; nominal: number }[];
    pengeluaran_items: { id?: number; urutan: number; uraian: string; nominal: number }[];
    kas_bank: number;
    kas_tunai: number;
    pembuat: string;
    difinalkan_oleh: string | null;
    difinalkan_at: string | null;
    dibuka_kembali_oleh: string | null;
    dibuka_kembali_at: string | null;
    alasan_buka_kunci: string | null;
}

interface RekapRekeningCutoff {
    tanggal_cutoff: string;
    total_kas_bank: number;
    rincian_bank: {
        rekening_bank_id: number;
        bank: string;
        no_rekening: string;
        atas_nama: string;
        jenis_dana: string | null;
        saldo_akhir: number;
        belum_mulai: boolean;
    }[];
}

interface Props {
    daftar_laporan: DaftarLaporanItem[];
    laporan_terpilih: LaporanDetail | null;
    tampilkan_arsip: boolean;
    mode_buat_baru: boolean;
    rekap_rekening_cutoff?: RekapRekeningCutoff | null;
    template_baru: {
        tanggal_periode: string;
        tanggal_cutoff: string;
        saldo_awal: number;
        kas_bank: number;
        kas_tunai: number;
        catatan: string;
        penerimaan: ItemBaris[];
        pengeluaran: ItemBaris[];
    };
    saran_saldo_awal: {
        id: number;
        tanggal_periode: string;
        periode_label: string;
        jumlah_saldo_dana: number;
    } | null;
    hak_akses: {
        kelola: boolean;
        buka_kunci: boolean;
    };
}

function stateAwalForm(laporan: LaporanDetail | null, templateBaru: Props['template_baru']) {
    if (laporan) {
        return {
            id: laporan.id as number | null,
            tanggal_periode: laporan.tanggal_periode,
            tanggal_cutoff: laporan.tanggal_cutoff,
            saldo_awal: laporan.saldo_awal,
            kas_bank: laporan.kas_bank,
            kas_tunai: laporan.kas_tunai,
            catatan: laporan.catatan ?? '',
            penerimaan: laporan.penerimaan_items.map((i) => ({ uraian: i.uraian, nominal: i.nominal })),
            pengeluaran: laporan.pengeluaran_items.map((i) => ({ uraian: i.uraian, nominal: i.nominal })),
        };
    }

    return {
        id: null as number | null,
        tanggal_periode: templateBaru.tanggal_periode,
        tanggal_cutoff: templateBaru.tanggal_cutoff,
        saldo_awal: templateBaru.saldo_awal,
        kas_bank: templateBaru.kas_bank,
        kas_tunai: templateBaru.kas_tunai,
        catatan: templateBaru.catatan,
        penerimaan: templateBaru.penerimaan.map((i) => ({ ...i })),
        pengeluaran: templateBaru.pengeluaran.map((i) => ({ ...i })),
    };
}

export default function SaldoRekeningPage({
    daftar_laporan = [],
    laporan_terpilih,
    tampilkan_arsip,
    mode_buat_baru,
    rekap_rekening_cutoff = null,
    template_baru,
    saran_saldo_awal,
    hak_akses,
}: Props) {
    const sumberAktif = mode_buat_baru ? null : laporan_terpilih;
    const [form, setForm] = React.useState(() => stateAwalForm(sumberAktif, template_baru));
    const [kotor, setKotor] = React.useState(false);
    const [sedangSimpan, setSedangSimpan] = React.useState(false);
    const [errorPesan, setErrorPesan] = React.useState<string | null>(null);

    const [dialogBukaKunci, setDialogBukaKunci] = React.useState(false);
    const [alasanBukaKunci, setAlasanBukaKunci] = React.useState('');
    const [dialogArsip, setDialogArsip] = React.useState(false);
    const [rekapCutoff, setRekapCutoff] = React.useState<RekapRekeningCutoff | null>(rekap_rekening_cutoff);
    const [memuatRekap, setMemuatRekap] = React.useState(false);

    React.useEffect(() => {
        setForm(stateAwalForm(mode_buat_baru ? null : laporan_terpilih, template_baru));
        setKotor(false);
        setErrorPesan(null);
        setRekapCutoff(rekap_rekening_cutoff);
    }, [laporan_terpilih, mode_buat_baru, template_baru, rekap_rekening_cutoff]);

    React.useEffect(() => {
        if (!form.tanggal_cutoff) return;
        if (rekapCutoff?.tanggal_cutoff === form.tanggal_cutoff) return;

        const controller = new AbortController();
        setMemuatRekap(true);
        fetch(`${route('pkp.keuangan.rekap-rekening.saldo-cutoff')}?tanggal=${encodeURIComponent(form.tanggal_cutoff)}`, {
            headers: { Accept: 'application/json' },
            signal: controller.signal,
        })
            .then((res) => (res.ok ? res.json() : null))
            .then((data: RekapRekeningCutoff | null) => {
                if (data) setRekapCutoff(data);
            })
            .catch(() => {})
            .finally(() => setMemuatRekap(false));

        return () => controller.abort();
    }, [form.tanggal_cutoff, rekapCutoff?.tanggal_cutoff]);

    const statusDokumen = mode_buat_baru ? 'draft' : (laporan_terpilih?.status ?? 'draft');
    const bisaEdit = hak_akses.kelola && statusDokumen === 'draft';

    const jumlahPenerimaan = form.penerimaan.reduce((acc, item) => acc + (item.nominal || 0), 0);
    const jumlahPosisiKeuangan = (form.saldo_awal || 0) + jumlahPenerimaan;
    const jumlahPengeluaran = form.pengeluaran.reduce((acc, item) => acc + (item.nominal || 0), 0);
    const saldoSeharusnya = jumlahPosisiKeuangan - jumlahPengeluaran;
    const kasBank = form.kas_bank || 0;
    const jumlahSaldoDana = kasBank + (form.kas_tunai || 0);
    const selisih = saldoSeharusnya - jumlahSaldoDana;
    const seimbang = selisih === 0;

    const perbaruiForm = (updater: (prev: typeof form) => typeof form) => {
        setForm((prev) => updater(prev));
        setKotor(true);
    };

    const simpanDokumen = (e: React.FormEvent) => {
        e.preventDefault();
        setErrorPesan(null);
        setSedangSimpan(true);

        router.post(
            route('pkp.keuangan.posisi.simpan'),
            {
                id: form.id ?? undefined,
                tanggal_periode: form.tanggal_periode,
                tanggal_cutoff: form.tanggal_cutoff,
                saldo_awal: form.saldo_awal,
                kas_bank: form.kas_bank,
                kas_tunai: form.kas_tunai,
                catatan: form.catatan || null,
                penerimaan: form.penerimaan,
                pengeluaran: form.pengeluaran,
            },
            {
                preserveScroll: true,
                onSuccess: () => setKotor(false),
                onError: (errors) => {
                    const pertama = Object.values(errors)[0];
                    setErrorPesan(typeof pertama === 'string' ? pertama : 'Periksa kembali isian formulir Anda.');
                },
                onFinish: () => setSedangSimpan(false),
            },
        );
    };

    const finalkanDokumen = () => {
        if (!form.id || !seimbang || kotor) return;
        setSedangSimpan(true);
        router.post(
            route('pkp.keuangan.posisi.finalkan', form.id),
            {},
            {
                preserveScroll: true,
                onError: (errors) => {
                    const pertama = Object.values(errors)[0];
                    setErrorPesan(typeof pertama === 'string' ? pertama : 'Gagal memfinalkan dokumen.');
                },
                onFinish: () => setSedangSimpan(false),
            },
        );
    };

    const kirimBukaKunci = () => {
        if (!form.id || alasanBukaKunci.trim().length < 5) return;
        router.post(
            route('pkp.keuangan.posisi.buka-kunci', form.id),
            { alasan: alasanBukaKunci.trim() },
            {
                preserveScroll: true,
                onFinish: () => {
                    setDialogBukaKunci(false);
                    setAlasanBukaKunci('');
                },
            },
        );
    };

    const kirimArsip = () => {
        if (!form.id) return;
        router.post(
            route('pkp.keuangan.posisi.arsipkan', form.id),
            { alasan: 'Diarsipkan melalui halaman Saldo Rekening' },
            {
                preserveScroll: true,
                onFinish: () => setDialogArsip(false),
            },
        );
    };

    const pilihLaporan = (idStr: string) => {
        if (idStr === 'baru') {
            router.get(route('pkp.keuangan.posisi.saldo-rekening'), { baru: 1, tampilkan_arsip: tampilkan_arsip ? 1 : undefined });
            return;
        }
        router.get(route('pkp.keuangan.posisi.saldo-rekening'), {
            id: Number(idStr),
            tampilkan_arsip: tampilkan_arsip ? 1 : undefined,
        });
    };

    const toggleTampilkanArsip = () => {
        router.get(route('pkp.keuangan.posisi.saldo-rekening'), {
            id: form.id ?? undefined,
            tampilkan_arsip: tampilkan_arsip ? undefined : 1,
        });
    };

    return (
        <AppLayout breadcrumbs={breadcrumbs}>
            <Head title="Saldo Rekening - Posisi Keuangan" />

            <div className="mx-auto flex w-full max-w-[1440px] flex-1 flex-col gap-5 p-4 sm:p-6">
                <PageHeader
                    title="Input Manual Posisi Keuangan & Saldo Rekening"
                    description="Isi saldo awal, penerimaan, pengeluaran, kas bank, dan kas tunai untuk membentuk laporan Posisi Keuangan siap cetak."
                    breadcrumbs={breadcrumbs}
                    actions={
                        <div className="flex flex-wrap items-center gap-2">
                            {form.id && (
                                <Button asChild variant="outline" className="h-9 gap-1.5">
                                    <Link href={route('pkp.keuangan.posisi.format-cetak', { id: form.id })}>
                                        <Printer className="h-4 w-4" aria-hidden="true" />
                                        <span>Lihat Format Cetak</span>
                                    </Link>
                                </Button>
                            )}
                            {hak_akses.kelola && (
                                <Button
                                    type="button"
                                    className="h-9 gap-1.5"
                                    onClick={() => pilihLaporan('baru')}
                                >
                                    <Plus className="h-4 w-4" aria-hidden="true" />
                                    <span>Buat Laporan Baru</span>
                                </Button>
                            )}
                        </div>
                    }
                />

                {/* Bar Pemilihan Dokumen Riwayat */}
                <div className="bg-card border-border flex flex-col gap-3 rounded-2xl border p-4 shadow-sm sm:flex-row sm:items-end sm:justify-between">
                    <div className="flex flex-1 flex-col gap-1.5 sm:max-w-md">
                        <Label htmlFor="pilih-dokumen-pk" className="text-xs">
                            Dokumen Tanggal Posisi
                        </Label>
                        <Select
                            value={mode_buat_baru || !form.id ? 'baru' : String(form.id)}
                            onValueChange={pilihLaporan}
                        >
                            <SelectTrigger id="pilih-dokumen-pk" className="h-9">
                                <SelectValue placeholder="Pilih tanggal laporan..." />
                            </SelectTrigger>
                            <SelectContent>
                                {hak_akses.kelola && <SelectItem value="baru">+ Draf Baru (Belum Disimpan)</SelectItem>}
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
                        <StatusBadge
                            status={labelStatusUmum(statusDokumen)}
                            variant={statusDokumen === 'final' ? 'success' : statusDokumen === 'arsip' ? 'draft' : 'warning'}
                            label={labelStatusUmum(statusDokumen)}
                        />
                    </div>
                </div>

                {statusDokumen === 'final' && laporan_terpilih && (
                    <div className="bg-success-soft border-border flex flex-wrap items-center justify-between gap-3 rounded-2xl border p-4 text-sm">
                        <div className="flex items-center gap-2.5">
                            <Lock className="text-success h-4 w-4 shrink-0" aria-hidden="true" />
                            <span>
                                Dokumen ini berstatus <strong>Final</strong> (difinalkan oleh {laporan_terpilih.difinalkan_oleh ?? '-'} pada{' '}
                                {laporan_terpilih.difinalkan_at ?? '-'}) dan terkunci dari perubahan.
                            </span>
                        </div>
                        {hak_akses.buka_kunci && (
                            <Button type="button" variant="outline" size="sm" className="h-9 gap-1.5" onClick={() => setDialogBukaKunci(true)}>
                                <Unlock className="h-4 w-4" aria-hidden="true" />
                                <span>Buka Kunci</span>
                            </Button>
                        )}
                    </div>
                )}

                {errorPesan && (
                    <div role="alert" className="bg-danger-soft text-destructive rounded-2xl border border-red-200 px-4 py-3 text-sm font-medium">
                        {errorPesan}
                    </div>
                )}

                <form onSubmit={simpanDokumen} className="grid gap-5 lg:grid-cols-3">
                    {/* Kolom Kiri (2/3): Input A, B, C, D */}
                    <div className="space-y-5 lg:col-span-2">
                        {/* Identitas Tanggal */}
                        <section className="bg-card border-border rounded-2xl border p-5 shadow-sm">
                            <h2 className="text-foreground mb-3 text-base font-semibold">Periode Laporan</h2>
                            <div className="grid gap-4 sm:grid-cols-2">
                                <div className="space-y-1.5">
                                    <Label htmlFor="pk-tanggal-periode">Tanggal Periode Laporan</Label>
                                    <DatePicker
                                        id="pk-tanggal-periode"
                                        required
                                        clearable={false}
                                        disabled={!bisaEdit}
                                        value={form.tanggal_periode}
                                        onChange={(iso) => {
                                            if (iso && iso !== form.tanggal_periode) {
                                                perbaruiForm((p) => ({ ...p, tanggal_periode: iso }));
                                            }
                                        }}
                                    />
                                    <p className="text-muted-foreground text-xs">Ditampilkan di subjudul dokumen (contoh: Periode 03 Desember 2026).</p>
                                </div>

                                <div className="space-y-1.5">
                                    <Label htmlFor="pk-tanggal-cutoff">Tanggal Cut-off Penerimaan & Pengeluaran</Label>
                                    <DatePicker
                                        id="pk-tanggal-cutoff"
                                        required
                                        clearable={false}
                                        disabled={!bisaEdit}
                                        value={form.tanggal_cutoff}
                                        onChange={(iso) => {
                                            if (iso && iso !== form.tanggal_cutoff) {
                                                perbaruiForm((p) => ({ ...p, tanggal_cutoff: iso }));
                                            }
                                        }}
                                    />
                                    <p className="text-muted-foreground text-xs">Ditampilkan pada judul Seksi B dan Seksi C.</p>
                                </div>
                            </div>

                            <div className="mt-4 space-y-1.5">
                                <Label htmlFor="pk-catatan">Catatan Internal (opsional)</Label>
                                <Input
                                    id="pk-catatan"
                                    type="text"
                                    disabled={!bisaEdit}
                                    value={form.catatan}
                                    onChange={(e) => perbaruiForm((p) => ({ ...p, catatan: e.target.value }))}
                                    placeholder="Keterangan rapat pimpinan atau catatan rekonsiliasi..."
                                    className="h-9"
                                />
                            </div>
                        </section>

                        {/* A. Saldo Awal */}
                        <section className="bg-card border-border rounded-2xl border p-5 shadow-sm">
                            <div className="mb-3 flex flex-wrap items-center justify-between gap-2">
                                <h2 className="text-foreground text-base font-semibold">A. Saldo Awal</h2>
                                {bisaEdit && saran_saldo_awal && (
                                    <Button
                                        type="button"
                                        variant="outline"
                                        size="sm"
                                        className="h-8 text-xs"
                                        onClick={() => perbaruiForm((p) => ({ ...p, saldo_awal: saran_saldo_awal.jumlah_saldo_dana }))}
                                    >
                                        Ambil Saldo Akhir {saran_saldo_awal.periode_label} ({formatRupiah(saran_saldo_awal.jumlah_saldo_dana)})
                                    </Button>
                                )}
                            </div>
                            <div className="max-w-sm">
                                <InputRupiah
                                    id="pk-saldo-awal"
                                    label="1. Saldo Awal"
                                    allowNegative
                                    required
                                    disabled={!bisaEdit}
                                    value={form.saldo_awal}
                                    onChange={(val) => perbaruiForm((p) => ({ ...p, saldo_awal: val }))}
                                />
                            </div>
                        </section>

                        {/* B. Penerimaan */}
                        <section className="bg-card border-border rounded-2xl border p-5 shadow-sm">
                            <div className="mb-3 flex flex-wrap items-center justify-between gap-2">
                                <h2 className="text-foreground text-base font-semibold">B. Penerimaan</h2>
                                {bisaEdit && (
                                    <Button
                                        type="button"
                                        variant="outline"
                                        size="sm"
                                        className="h-8 gap-1 text-xs"
                                        onClick={() =>
                                            perbaruiForm((p) => ({
                                                ...p,
                                                penerimaan: [...p.penerimaan, { uraian: '', nominal: 0 }],
                                            }))
                                        }
                                    >
                                        <Plus className="h-3.5 w-3.5" aria-hidden="true" />
                                        <span>Tambah Baris</span>
                                    </Button>
                                )}
                            </div>

                            <div className="space-y-3">
                                {form.penerimaan.map((item, idx) => (
                                    <div key={idx} className="border-border grid gap-2 rounded-xl border p-3 sm:grid-cols-[1fr_220px_auto] sm:items-end">
                                        <div className="space-y-1">
                                            <Label htmlFor={`pk-terima-uraian-${idx}`} className="text-xs">
                                                Pos {idx + 1}
                                            </Label>
                                            <Input
                                                id={`pk-terima-uraian-${idx}`}
                                                required
                                                disabled={!bisaEdit}
                                                value={item.uraian}
                                                onChange={(e) =>
                                                    perbaruiForm((p) => {
                                                        const baru = [...p.penerimaan];
                                                        baru[idx] = { ...baru[idx], uraian: e.target.value };
                                                        return { ...p, penerimaan: baru };
                                                    })
                                                }
                                                placeholder="Nama sumber penerimaan..."
                                                className="h-9"
                                            />
                                        </div>
                                        <InputRupiah
                                            id={`pk-terima-nominal-${idx}`}
                                            label="Nominal"
                                            disabled={!bisaEdit}
                                            value={item.nominal}
                                            onChange={(val) =>
                                                perbaruiForm((p) => {
                                                    const baru = [...p.penerimaan];
                                                    baru[idx] = { ...baru[idx], nominal: val };
                                                    return { ...p, penerimaan: baru };
                                                })
                                            }
                                        />
                                        {bisaEdit && form.penerimaan.length > 1 && (
                                            <Button
                                                type="button"
                                                variant="ghost"
                                                size="icon"
                                                aria-label={`Hapus baris penerimaan ${idx + 1}`}
                                                className="text-destructive h-9 w-9"
                                                onClick={() =>
                                                    perbaruiForm((p) => ({
                                                        ...p,
                                                        penerimaan: p.penerimaan.filter((_, i) => i !== idx),
                                                    }))
                                                }
                                            >
                                                <Trash2 className="h-4 w-4" aria-hidden="true" />
                                            </Button>
                                        )}
                                    </div>
                                ))}
                            </div>

                            <div className="bg-surface-subtle border-border mt-4 flex flex-wrap items-center justify-between gap-2 rounded-xl border px-4 py-2.5 text-sm">
                                <span className="font-medium">Jumlah Penerimaan (B)</span>
                                <span className="font-semibold tabular-nums">{formatRupiah(jumlahPenerimaan)}</span>
                            </div>
                        </section>

                        {/* C. Pengeluaran */}
                        <section className="bg-card border-border rounded-2xl border p-5 shadow-sm">
                            <div className="mb-3 flex flex-wrap items-center justify-between gap-2">
                                <h2 className="text-foreground text-base font-semibold">C. Pengeluaran</h2>
                                {bisaEdit && (
                                    <Button
                                        type="button"
                                        variant="outline"
                                        size="sm"
                                        className="h-8 gap-1 text-xs"
                                        onClick={() =>
                                            perbaruiForm((p) => ({
                                                ...p,
                                                pengeluaran: [...p.pengeluaran, { uraian: '', nominal: 0 }],
                                            }))
                                        }
                                    >
                                        <Plus className="h-3.5 w-3.5" aria-hidden="true" />
                                        <span>Tambah Baris</span>
                                    </Button>
                                )}
                            </div>

                            <div className="space-y-3">
                                {form.pengeluaran.map((item, idx) => (
                                    <div key={idx} className="border-border grid gap-2 rounded-xl border p-3 sm:grid-cols-[1fr_220px_auto] sm:items-end">
                                        <div className="space-y-1">
                                            <Label htmlFor={`pk-keluar-uraian-${idx}`} className="text-xs">
                                                Pos {idx + 1}
                                            </Label>
                                            <Input
                                                id={`pk-keluar-uraian-${idx}`}
                                                required
                                                disabled={!bisaEdit}
                                                value={item.uraian}
                                                onChange={(e) =>
                                                    perbaruiForm((p) => {
                                                        const baru = [...p.pengeluaran];
                                                        baru[idx] = { ...baru[idx], uraian: e.target.value };
                                                        return { ...p, pengeluaran: baru };
                                                    })
                                                }
                                                placeholder="Nama pos pengeluaran..."
                                                className="h-9"
                                            />
                                        </div>
                                        <InputRupiah
                                            id={`pk-keluar-nominal-${idx}`}
                                            label="Nominal"
                                            disabled={!bisaEdit}
                                            value={item.nominal}
                                            onChange={(val) =>
                                                perbaruiForm((p) => {
                                                    const baru = [...p.pengeluaran];
                                                    baru[idx] = { ...baru[idx], nominal: val };
                                                    return { ...p, pengeluaran: baru };
                                                })
                                            }
                                        />
                                        {bisaEdit && form.pengeluaran.length > 1 && (
                                            <Button
                                                type="button"
                                                variant="ghost"
                                                size="icon"
                                                aria-label={`Hapus baris pengeluaran ${idx + 1}`}
                                                className="text-destructive h-9 w-9"
                                                onClick={() =>
                                                    perbaruiForm((p) => ({
                                                        ...p,
                                                        pengeluaran: p.pengeluaran.filter((_, i) => i !== idx),
                                                    }))
                                                }
                                            >
                                                <Trash2 className="h-4 w-4" aria-hidden="true" />
                                            </Button>
                                        )}
                                    </div>
                                ))}
                            </div>

                            <div className="bg-surface-subtle border-border mt-4 flex flex-wrap items-center justify-between gap-2 rounded-xl border px-4 py-2.5 text-sm">
                                <span className="font-medium">Jumlah Pengeluaran (C)</span>
                                <span className="font-semibold tabular-nums">{formatRupiah(jumlahPengeluaran)}</span>
                            </div>
                        </section>

                        {/* D. Saldo Rekening & Kas Tunai */}
                        <section className="bg-card border-border rounded-2xl border p-5 shadow-sm">
                            <div className="mb-3 flex flex-wrap items-start justify-between gap-2">
                                <div>
                                    <h2 className="text-foreground text-base font-semibold">D. Saldo Rekening Bank & Kas Tunai</h2>
                                    <p className="text-muted-foreground text-xs">
                                        Isi saldo Kas Bank (Saldo Rekening) dan Kas Tunai yang akan ditampilkan pada Seksi D Format Cetak.
                                    </p>
                                </div>
                                {bisaEdit && rekapCutoff && (
                                    <Button
                                        type="button"
                                        variant="outline"
                                        size="sm"
                                        disabled={memuatRekap}
                                        className="h-8 gap-1.5 text-xs"
                                        onClick={() => perbaruiForm((p) => ({ ...p, kas_bank: rekapCutoff.total_kas_bank }))}
                                    >
                                        <ArrowDownToLine className="h-3.5 w-3.5" aria-hidden="true" />
                                        <span>
                                            Ambil dari Rekap Rekening ({formatRupiah(rekapCutoff.total_kas_bank)})
                                        </span>
                                    </Button>
                                )}
                            </div>

                            <div className="grid gap-4 sm:grid-cols-2">
                                <InputRupiah
                                    id="pk-kas-bank"
                                    label="1. Kas Bank (Saldo Rekening)"
                                    required
                                    disabled={!bisaEdit}
                                    value={form.kas_bank}
                                    onChange={(val) => perbaruiForm((p) => ({ ...p, kas_bank: val }))}
                                />
                                <InputRupiah
                                    id="pk-kas-tunai"
                                    label="2. Kas Tunai (di Brankas / Bendahara)"
                                    required
                                    disabled={!bisaEdit}
                                    value={form.kas_tunai}
                                    onChange={(val) => perbaruiForm((p) => ({ ...p, kas_tunai: val }))}
                                />
                            </div>

                            {rekapCutoff && rekapCutoff.rincian_bank.length > 0 && (
                                <div className="bg-surface-subtle border-border mt-4 space-y-2 rounded-xl border p-3.5 text-xs">
                                    <div className="flex flex-wrap items-center justify-between gap-2">
                                        <span className="text-foreground font-semibold">
                                            Pratinjau Saldo Akhir per Bank (Rekap Rekening s.d. {rekapCutoff.tanggal_cutoff})
                                        </span>
                                        <Link
                                            href={route('pkp.keuangan.rekap-rekening.index')}
                                            className="text-primary font-medium hover:underline"
                                        >
                                            Buka Rekap Transaksi Rekening
                                        </Link>
                                    </div>
                                    <div className="grid gap-1.5 sm:grid-cols-2">
                                        {rekapCutoff.rincian_bank.map((b) => (
                                            <div
                                                key={b.rekening_bank_id}
                                                className="bg-card border-border flex items-center justify-between gap-2 rounded-lg border px-2.5 py-1.5"
                                            >
                                                <div className="min-w-0">
                                                    <p className="text-foreground truncate font-medium">
                                                        {b.bank} ({b.no_rekening})
                                                    </p>
                                                    {b.jenis_dana && <p className="text-muted-foreground text-[11px]">{b.jenis_dana}</p>}
                                                </div>
                                                <span
                                                    className={cn(
                                                        'shrink-0 font-semibold tabular-nums',
                                                        b.saldo_akhir < 0 ? 'text-destructive' : 'text-foreground',
                                                    )}
                                                >
                                                    {formatRupiah(b.saldo_akhir)}
                                                </span>
                                            </div>
                                        ))}
                                    </div>
                                </div>
                            )}

                            <div className="bg-surface-subtle border-border mt-4 flex flex-wrap items-center justify-between gap-2 rounded-xl border px-4 py-2.5 text-sm">
                                <span className="font-medium">Jumlah Saldo Dana (D)</span>
                                <span className="font-semibold tabular-nums">{formatRupiah(jumlahSaldoDana)}</span>
                            </div>
                        </section>
                    </div>

                    {/* Kolom Kanan (1/3): Ringkasan & Kontrol */}
                    <div className="lg:col-span-1">
                        <div className="bg-card border-border sticky top-20 space-y-4 rounded-2xl border p-5 shadow-sm">
                            <div className="flex items-center justify-between gap-2 border-b pb-3">
                                <h2 className="text-foreground text-base font-semibold">Ringkasan Posisi</h2>
                                <StatusBadge
                                    status={labelStatusUmum(statusDokumen)}
                                    variant={statusDokumen === 'final' ? 'success' : statusDokumen === 'arsip' ? 'draft' : 'warning'}
                                    label={labelStatusUmum(statusDokumen)}
                                />
                            </div>

                            <dl className="space-y-2 text-sm">
                                <div className="flex items-center justify-between gap-2">
                                    <dt className="text-muted-foreground">A. Saldo Awal</dt>
                                    <dd className="font-medium tabular-nums">{formatRupiah(form.saldo_awal || 0)}</dd>
                                </div>
                                <div className="flex items-center justify-between gap-2">
                                    <dt className="text-muted-foreground">B. Jumlah Penerimaan</dt>
                                    <dd className="font-medium tabular-nums">{formatRupiah(jumlahPenerimaan)}</dd>
                                </div>
                                <div className="border-border flex items-center justify-between gap-2 border-t pt-2">
                                    <dt className="font-medium">Posisi Keuangan (A+B)</dt>
                                    <dd className="font-semibold tabular-nums">{formatRupiah(jumlahPosisiKeuangan)}</dd>
                                </div>
                                <div className="flex items-center justify-between gap-2">
                                    <dt className="text-muted-foreground">C. Jumlah Pengeluaran</dt>
                                    <dd className="font-medium tabular-nums">({formatRupiah(jumlahPengeluaran)})</dd>
                                </div>
                                <div className="border-border flex items-center justify-between gap-2 border-t pt-2">
                                    <dt className="font-semibold">Saldo Seharusnya (A+B-C)</dt>
                                    <dd className="font-semibold tabular-nums">{formatRupiah(saldoSeharusnya)}</dd>
                                </div>
                            </dl>

                            <div className="bg-surface-subtle border-border space-y-2 rounded-xl border p-3.5 text-sm">
                                <div className="flex items-center justify-between gap-2">
                                    <span className="text-muted-foreground">1. Kas Bank</span>
                                    <span className="font-medium tabular-nums">{formatRupiah(kasBank)}</span>
                                </div>
                                <div className="flex items-center justify-between gap-2">
                                    <span className="text-muted-foreground">2. Kas Tunai</span>
                                    <span className="font-medium tabular-nums">{formatRupiah(form.kas_tunai || 0)}</span>
                                </div>
                                <div className="border-border flex items-center justify-between gap-2 border-t pt-2">
                                    <span className="font-semibold">Jumlah Saldo Dana (D)</span>
                                    <NominalRupiah nilai={jumlahSaldoDana} className="text-base" />
                                </div>
                            </div>

                            {/* Indikator Keseimbangan */}
                            <div
                                className={cn(
                                    'rounded-xl border p-3 text-xs',
                                    seimbang
                                        ? 'border-emerald-200 bg-emerald-50 text-emerald-900'
                                        : 'border-amber-200 bg-amber-50 text-amber-900',
                                )}
                            >
                                <div className="flex items-start gap-2">
                                    {seimbang ? (
                                        <CheckCircle2 className="mt-0.5 h-4 w-4 shrink-0 text-emerald-700" aria-hidden="true" />
                                    ) : (
                                        <AlertTriangle className="mt-0.5 h-4 w-4 shrink-0 text-amber-700" aria-hidden="true" />
                                    )}
                                    <div className="space-y-0.5">
                                        <p className="font-semibold">
                                            {seimbang ? 'Seimbang (Selisih Rp 0)' : `Selisih: ${formatRupiah(selisih)}`}
                                        </p>
                                        <p>
                                            {seimbang
                                                ? 'Hitungan (A + B - C) cocok dengan (Kas Bank + Kas Tunai).'
                                                : 'Draf tetap dapat disimpan, tetapi selisih wajib Rp 0 untuk finalisasi.'}
                                        </p>
                                    </div>
                                </div>
                            </div>

                            {/* Tombol Aksi */}
                            <div className="space-y-2 pt-1">
                                {bisaEdit && (
                                    <Button type="submit" disabled={sedangSimpan} className="h-9 w-full gap-1.5">
                                        <Save className="h-4 w-4" aria-hidden="true" />
                                        <span>{sedangSimpan ? 'Menyimpan...' : 'Simpan Draf'}</span>
                                    </Button>
                                )}

                                {bisaEdit && form.id && (
                                    <Button
                                        type="button"
                                        variant="outline"
                                        disabled={sedangSimpan || !seimbang || kotor}
                                        onClick={finalkanDokumen}
                                        className="h-9 w-full gap-1.5"
                                    >
                                        <CheckCircle2 className="h-4 w-4" aria-hidden="true" />
                                        <span>Finalkan Dokumen</span>
                                    </Button>
                                )}

                                {bisaEdit && form.id && kotor && (
                                    <p className="text-muted-foreground text-center text-[11px]">
                                        Simpan perubahan draf terlebih dahulu sebelum memfinalkan.
                                    </p>
                                )}

                                {form.id && (
                                    <Button asChild variant="outline" className="h-9 w-full gap-1.5">
                                        <Link href={route('pkp.keuangan.posisi.format-cetak', { id: form.id })}>
                                            <Printer className="h-4 w-4" aria-hidden="true" />
                                            <span>Buka Format Cetak</span>
                                        </Link>
                                    </Button>
                                )}

                                {hak_akses.kelola && form.id && statusDokumen !== 'arsip' && (
                                    <Button
                                        type="button"
                                        variant="ghost"
                                        className="text-muted-foreground h-9 w-full gap-1.5"
                                        onClick={() => setDialogArsip(true)}
                                    >
                                        <Archive className="h-4 w-4" aria-hidden="true" />
                                        <span>Arsipkan Dokumen</span>
                                    </Button>
                                )}
                            </div>
                        </div>
                    </div>
                </form>
            </div>

            {/* Dialog Buka Kunci */}
            <AlertDialog open={dialogBukaKunci} onOpenChange={setDialogBukaKunci}>
                <AlertDialogContent>
                    <AlertDialogHeader>
                        <AlertDialogTitle>Buka Kunci Dokumen Posisi Keuangan?</AlertDialogTitle>
                        <AlertDialogDescription>
                            Dokumen akan dikembalikan ke status Draf agar dapat diubah kembali. Alasan wajib dicatat dalam riwayat audit.
                        </AlertDialogDescription>
                    </AlertDialogHeader>
                    <div className="space-y-1.5 py-2">
                        <Label htmlFor="alasan-buka-pk" className="text-xs">
                            Alasan Buka Kunci (minimal 5 karakter)
                        </Label>
                        <Input
                            id="alasan-buka-pk"
                            value={alasanBukaKunci}
                            onChange={(e) => setAlasanBukaKunci(e.target.value)}
                            placeholder="Contoh: Koreksi nominal penerimaan ZIS OPD sesuai mutasi rekening..."
                            className="h-9"
                        />
                    </div>
                    <AlertDialogFooter>
                        <AlertDialogCancel>Batal</AlertDialogCancel>
                        <AlertDialogAction disabled={alasanBukaKunci.trim().length < 5} onClick={kirimBukaKunci}>
                            Buka Kunci
                        </AlertDialogAction>
                    </AlertDialogFooter>
                </AlertDialogContent>
            </AlertDialog>

            {/* Dialog Arsipkan */}
            <AlertDialog open={dialogArsip} onOpenChange={setDialogArsip}>
                <AlertDialogContent>
                    <AlertDialogHeader>
                        <AlertDialogTitle>Arsipkan Dokumen Posisi Keuangan?</AlertDialogTitle>
                        <AlertDialogDescription>
                            Dokumen tetap tersimpan dalam sistem sebagai arsip dan dapat ditampilkan kembali dengan tombol Tampilkan Arsip.
                        </AlertDialogDescription>
                    </AlertDialogHeader>
                    <AlertDialogFooter>
                        <AlertDialogCancel>Batal</AlertDialogCancel>
                        <AlertDialogAction onClick={kirimArsip}>Arsipkan</AlertDialogAction>
                    </AlertDialogFooter>
                </AlertDialogContent>
            </AlertDialog>
        </AppLayout>
    );
}
