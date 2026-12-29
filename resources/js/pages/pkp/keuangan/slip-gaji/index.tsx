import { EmptyState } from '@/components/app';
import { formatRpBulat } from '@/components/pkp/bku/bku-helpers';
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
import { Checkbox } from '@/components/ui/checkbox';
import { Dialog, DialogContent, DialogDescription, DialogFooter, DialogHeader, DialogTitle } from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';
import AppLayout from '@/layouts/app-layout';
import { type BreadcrumbItem } from '@/types';
import { Head, router, useForm, usePage } from '@inertiajs/react';
import { CalendarPlus, Check, Pencil, Plus, Printer, Trash2, Users } from 'lucide-react';
import * as React from 'react';

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'PKP', href: '/pkp' },
    { title: 'Keuangan', href: '/pkp/keuangan' },
    { title: 'Slip Gaji', href: '/pkp/keuangan/slip-gaji' },
];

interface PegawaiRow {
    id: number;
    periode: string;
    urut: number;
    nama: string;
    jabatan: string;
    divisi: string;
    gaji_pokok: number;
    tunj_pensiun: number;
    tunj_kes: number;
    tunj_tkn: number;
    bpjs_kes: number;
    bpjs_tkn: number;
    zakat: number;
    koperasi: number;
    pensiun: number;
    pembiayaan_bjbs: number;
    jumlah_kotor: number;
    potongan_tetap: number;
    diterima: number;
}

interface PeriodeOpsi {
    kode: string;
    label: string;
}

interface Props {
    periode: string;
    periode_label: string;
    periode_opsi: PeriodeOpsi[];
    periode_berikutnya: string;
    tanggal: string;
    pegawai: PegawaiRow[];
    kabag_nama: string;
}

function angkaKeStrInput(n: number): string {
    if (!n || Math.abs(n) < 1e-9) return '';
    return String(Number(n.toFixed(6)));
}

function parseAngkaInput(raw: string): number {
    const s = raw.trim().replace(',', '.');
    const n = parseFloat(s);
    return Number.isFinite(n) && n >= 0 ? n : 0;
}

export default function BkuSlipGajiIndex({
    periode,
    periode_label,
    periode_opsi,
    periode_berikutnya,
    tanggal,
    pegawai,
    kabag_nama,
}: Props) {
    const { csrf_token } = usePage<{ csrf_token: string }>().props;

    const [rows, setRows] = React.useState<PegawaiRow[]>(pegawai);
    const [koperasiInputs, setKoperasiInputs] = React.useState<Record<number, string>>({});
    const [savedRowIds, setSavedRowIds] = React.useState<Record<number, boolean>>({});
    const [savingRowIds, setSavingRowIds] = React.useState<Record<number, boolean>>({});
    const [rowErrors, setRowErrors] = React.useState<Record<number, string>>({});

    const [tanggalVal, setTanggalVal] = React.useState(tanggal);
    const [tanggalStatus, setTanggalStatus] = React.useState<'idle' | 'saving' | 'saved' | 'error'>('idle');

    const [pegawaiModalOpen, setPegawaiModalOpen] = React.useState(false);
    const [bulanModalOpen, setBulanModalOpen] = React.useState(false);
    const [hapusPegawaiTarget, setHapusPegawaiTarget] = React.useState<PegawaiRow | null>(null);
    const [hapusPeriodeOpen, setHapusPeriodeOpen] = React.useState(false);

    React.useEffect(() => {
        setRows(pegawai);
        const init: Record<number, string> = {};
        pegawai.forEach((p) => {
            init[p.id] = p.koperasi > 0 ? String(Math.round(p.koperasi)) : '';
        });
        setKoperasiInputs(init);
        setRowErrors({});
    }, [pegawai]);

    React.useEffect(() => {
        setTanggalVal(tanggal);
        setTanggalStatus('idle');
    }, [tanggal, periode]);

    const pegawaiForm = useForm({
        id: '' as string | number,
        periode,
        urut: '' as string | number,
        nama: '',
        jabatan: '',
        divisi: '',
        gaji_pokok: '',
        tunj_pensiun: '',
        tunj_kes: '',
        tunj_tkn: '',
        bpjs_kes: '',
        bpjs_tkn: '',
        zakat: '',
        pensiun: '',
        pembiayaan_bjbs: '',
    });

    const bulanForm = useForm({
        periode: periode_berikutnya,
        sumber: periode,
        salin_koperasi: false as boolean,
    });

    const bukaTambahPegawai = () => {
        pegawaiForm.clearErrors();
        pegawaiForm.setData({
            id: '',
            periode,
            urut: rows.length + 1,
            nama: '',
            jabatan: '',
            divisi: '',
            gaji_pokok: '',
            tunj_pensiun: '',
            tunj_kes: '',
            tunj_tkn: '',
            bpjs_kes: '',
            bpjs_tkn: '',
            zakat: '',
            pensiun: '',
            pembiayaan_bjbs: '',
        });
        setPegawaiModalOpen(true);
    };

    const bukaUbahPegawai = (row: PegawaiRow) => {
        pegawaiForm.clearErrors();
        pegawaiForm.setData({
            id: row.id,
            periode: row.periode,
            urut: row.urut,
            nama: row.nama,
            jabatan: row.jabatan,
            divisi: row.divisi,
            gaji_pokok: angkaKeStrInput(row.gaji_pokok),
            tunj_pensiun: angkaKeStrInput(row.tunj_pensiun),
            tunj_kes: angkaKeStrInput(row.tunj_kes),
            tunj_tkn: angkaKeStrInput(row.tunj_tkn),
            bpjs_kes: angkaKeStrInput(row.bpjs_kes),
            bpjs_tkn: angkaKeStrInput(row.bpjs_tkn),
            zakat: angkaKeStrInput(row.zakat),
            pensiun: angkaKeStrInput(row.pensiun),
            pembiayaan_bjbs: angkaKeStrInput(row.pembiayaan_bjbs),
        });
        setPegawaiModalOpen(true);
    };

    const previewPegawai = React.useMemo(() => {
        const gp = parseAngkaInput(pegawaiForm.data.gaji_pokok);
        const tp = parseAngkaInput(pegawaiForm.data.tunj_pensiun);
        const tk = parseAngkaInput(pegawaiForm.data.tunj_kes);
        const tt = parseAngkaInput(pegawaiForm.data.tunj_tkn);
        const bk = parseAngkaInput(pegawaiForm.data.bpjs_kes);
        const bt = parseAngkaInput(pegawaiForm.data.bpjs_tkn);
        const zk = parseAngkaInput(pegawaiForm.data.zakat);
        const ps = parseAngkaInput(pegawaiForm.data.pensiun);
        const bj = parseAngkaInput(pegawaiForm.data.pembiayaan_bjbs);
        const kotor = gp + tp + tk + tt;
        const potTetap = bk + bt + zk + ps + bj;
        return { kotor, potTetap };
    }, [pegawaiForm.data]);

    const simpanTanggal = async (nilaiBaru: string) => {
        setTanggalVal(nilaiBaru);
        if (!/^\d{4}-\d{2}-\d{2}$/.test(nilaiBaru)) return;
        setTanggalStatus('saving');
        try {
            const res = await fetch('/pkp/keuangan/slip-gaji/tanggal', {
                method: 'POST',
                credentials: 'same-origin',
                headers: {
                    'Content-Type': 'application/json',
                    Accept: 'application/json',
                    'X-CSRF-TOKEN': csrf_token,
                    'X-Requested-With': 'XMLHttpRequest',
                },
                body: JSON.stringify({ periode, tanggal: nilaiBaru }),
            });
            if (!res.ok) throw new Error('Gagal menyimpan tanggal');
            setTanggalStatus('saved');
            window.setTimeout(() => setTanggalStatus('idle'), 2000);
        } catch {
            setTanggalStatus('error');
        }
    };

    const simpanKoperasi = async (row: PegawaiRow, rawValue: string) => {
        const cleaned = rawValue.replace(/[^0-9.,]/g, '').replace(',', '.');
        const nilai = cleaned === '' ? 0 : Math.max(0, parseFloat(cleaned) || 0);
        if (Math.abs(nilai - row.koperasi) < 0.001) return;

        setSavingRowIds((prev) => ({ ...prev, [row.id]: true }));
        setRowErrors((prev) => {
            const next = { ...prev };
            delete next[row.id];
            return next;
        });

        try {
            const res = await fetch(`/pkp/keuangan/slip-gaji/pegawai/${row.id}/koperasi`, {
                method: 'PATCH',
                credentials: 'same-origin',
                headers: {
                    'Content-Type': 'application/json',
                    Accept: 'application/json',
                    'X-CSRF-TOKEN': csrf_token,
                    'X-Requested-With': 'XMLHttpRequest',
                },
                body: JSON.stringify({ koperasi: nilai }),
            });
            if (!res.ok) throw new Error('Gagal menyimpan koperasi');
            const json = (await res.json()) as {
                koperasi: number;
                jumlah_kotor: number;
                potongan_tetap: number;
                diterima: number;
            };

            setRows((prev) =>
                prev.map((item) =>
                    item.id === row.id
                        ? {
                              ...item,
                              koperasi: json.koperasi,
                              jumlah_kotor: json.jumlah_kotor,
                              potongan_tetap: json.potongan_tetap,
                              diterima: json.diterima,
                          }
                        : item,
                ),
            );
            setKoperasiInputs((prev) => ({
                ...prev,
                [row.id]: json.koperasi > 0 ? String(Math.round(json.koperasi)) : '',
            }));
            setSavedRowIds((prev) => ({ ...prev, [row.id]: true }));
            window.setTimeout(() => {
                setSavedRowIds((prev) => ({ ...prev, [row.id]: false }));
            }, 1600);
        } catch {
            setRowErrors((prev) => ({ ...prev, [row.id]: 'Gagal simpan' }));
        } finally {
            setSavingRowIds((prev) => ({ ...prev, [row.id]: false }));
        }
    };

    const totals = React.useMemo(() => {
        return rows.reduce(
            (acc, r) => {
                const tunj = r.tunj_pensiun + r.tunj_kes + r.tunj_tkn;
                return {
                    gaji_pokok: acc.gaji_pokok + r.gaji_pokok,
                    tunjangan: acc.tunjangan + tunj,
                    jumlah_kotor: acc.jumlah_kotor + r.jumlah_kotor,
                    potongan_tetap: acc.potongan_tetap + r.potongan_tetap,
                    koperasi: acc.koperasi + r.koperasi,
                    diterima: acc.diterima + r.diterima,
                };
            },
            { gaji_pokok: 0, tunjangan: 0, jumlah_kotor: 0, potongan_tetap: 0, koperasi: 0, diterima: 0 },
        );
    }, [rows]);

    const submitPegawai = (e: React.FormEvent) => {
        e.preventDefault();
        pegawaiForm.post('/pkp/keuangan/slip-gaji/pegawai', {
            preserveScroll: true,
            onSuccess: () => setPegawaiModalOpen(false),
        });
    };

    const submitBulanBaru = (e: React.FormEvent) => {
        e.preventDefault();
        bulanForm.post('/pkp/keuangan/slip-gaji/periode', {
            onSuccess: () => setBulanModalOpen(false),
        });
    };

    const konfirmasiHapusPegawai = () => {
        if (!hapusPegawaiTarget) return;
        router.delete(`/pkp/keuangan/slip-gaji/pegawai/${hapusPegawaiTarget.id}`, {
            preserveScroll: true,
            onSuccess: () => setHapusPegawaiTarget(null),
        });
    };

    const konfirmasiHapusPeriode = () => {
        router.delete('/pkp/keuangan/slip-gaji/periode', {
            data: { periode },
            onSuccess: () => setHapusPeriodeOpen(false),
        });
    };

    return (
        <AppLayout breadcrumbs={breadcrumbs}>
            <Head title={`Slip Gaji ${periode_label}`} />

            <div className="mx-auto flex w-full max-w-[1400px] flex-1 flex-col gap-4 p-4 sm:p-6">
                {/* HEADER */}
                <div className="flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <h1 className="font-display text-foreground text-xl font-semibold tracking-tight sm:text-[22px]">Slip Gaji</h1>
                        <p className="text-muted-foreground mt-0.5 text-sm">
                            Daftar komponen gaji bulanan amil, potongan koperasi otomatis tersimpan, dan cetak massal F4 (3 slip per lembar).
                        </p>
                    </div>
                    <div className="flex flex-wrap items-center gap-2">
                        <Button type="button" variant="outline" className="h-10 gap-1.5 sm:h-9" onClick={bukaTambahPegawai}>
                            <Plus className="h-4 w-4" aria-hidden="true" />
                            <span>Tambah Pegawai</span>
                        </Button>
                        <Button asChild className="h-10 gap-1.5 sm:h-9">
                            <a href={`/pkp/keuangan/slip-gaji/cetak?periode=${encodeURIComponent(periode)}`} target="_blank" rel="noreferrer">
                                <Printer className="h-4 w-4" aria-hidden="true" />
                                <span>Cetak Semua (F4)</span>
                            </a>
                        </Button>
                    </div>
                </div>

                {/* PANEL UTAMA */}
                <section className="bg-card border-border overflow-hidden rounded-2xl border shadow-xs">
                    {/* TOOLBAR PERIODE & TANGGAL SLIP */}
                    <div className="border-border flex flex-wrap items-end justify-between gap-3 border-b px-4 py-3.5">
                        <div className="flex flex-wrap items-end gap-2.5">
                            <div className="space-y-1">
                                <Label htmlFor="sg-periode" className="text-xs">
                                    Periode Bulan
                                </Label>
                                <Select
                                    value={periode}
                                    onValueChange={(v) =>
                                        router.get('/pkp/keuangan/slip-gaji', { periode: v }, { preserveState: false })
                                    }
                                >
                                    <SelectTrigger id="sg-periode" className="h-9 w-48 text-xs font-medium">
                                        <SelectValue />
                                    </SelectTrigger>
                                    <SelectContent>
                                        {periode_opsi.map((opt) => (
                                            <SelectItem key={opt.kode} value={opt.kode}>
                                                {opt.label}
                                            </SelectItem>
                                        ))}
                                    </SelectContent>
                                </Select>
                            </div>

                            <span className="bg-primary-soft text-primary inline-flex h-9 items-center gap-1.5 rounded-lg px-3 text-xs font-semibold tabular-nums">
                                <Users className="h-3.5 w-3.5" aria-hidden="true" />
                                <span>{rows.length} orang</span>
                            </span>

                            <Button
                                type="button"
                                variant="outline"
                                size="sm"
                                className="h-9 gap-1.5 text-xs"
                                onClick={() => {
                                    bulanForm.setData({
                                        periode: periode_berikutnya,
                                        sumber: periode,
                                        salin_koperasi: false,
                                    });
                                    setBulanModalOpen(true);
                                }}
                            >
                                <CalendarPlus className="h-3.5 w-3.5" aria-hidden="true" />
                                <span>Bulan Baru</span>
                            </Button>

                            {periode_opsi.length > 1 && (
                                <Button
                                    type="button"
                                    variant="ghost"
                                    size="sm"
                                    className="text-destructive hover:bg-danger-soft hover:text-destructive h-9 gap-1.5 text-xs"
                                    onClick={() => setHapusPeriodeOpen(true)}
                                >
                                    <Trash2 className="h-3.5 w-3.5" aria-hidden="true" />
                                    <span>Hapus Bulan Ini</span>
                                </Button>
                            )}
                        </div>

                        <div className="flex flex-wrap items-end gap-2">
                            <div className="space-y-1">
                                <Label htmlFor="sg-tanggal" className="text-xs">
                                    Tanggal Slip ({kabag_nama})
                                </Label>
                                <div className="flex items-center gap-2">
                                    <Input
                                        id="sg-tanggal"
                                        type="date"
                                        value={tanggalVal}
                                        onChange={(e) => void simpanTanggal(e.target.value)}
                                        className="h-9 w-40 text-xs"
                                    />
                                    {tanggalStatus === 'saving' && (
                                        <span className="text-muted-foreground text-xs">Menyimpan...</span>
                                    )}
                                    {tanggalStatus === 'saved' && (
                                        <span className="text-success inline-flex items-center gap-1 text-xs font-medium">
                                            <Check className="h-3.5 w-3.5" aria-hidden="true" />
                                            <span>Tersimpan</span>
                                        </span>
                                    )}
                                    {tanggalStatus === 'error' && (
                                        <span className="text-destructive text-xs font-medium">Gagal simpan</span>
                                    )}
                                </div>
                            </div>
                        </div>
                    </div>

                    {/* TABEL PEGAWAI */}
                    {rows.length === 0 ? (
                        <div className="p-6">
                            <EmptyState
                                title="Belum ada data pegawai di periode ini"
                                description="Tambahkan data pegawai baru untuk mulai menyusun slip gaji periode ini."
                                actionLabel="Tambah Pegawai"
                                onAction={bukaTambahPegawai}
                            />
                        </div>
                    ) : (
                        <div className="max-h-[68vh] overflow-auto">
                            <table className="w-full min-w-[1040px] border-collapse text-sm">
                                <thead className="bg-surface-subtle sticky top-0 z-10">
                                    <tr className="border-border text-muted-foreground border-b text-left text-[11px] font-semibold tracking-wider uppercase">
                                        <th className="w-12 px-3 py-3 text-center">No</th>
                                        <th className="min-w-[200px] px-3 py-3">Nama &amp; Jabatan</th>
                                        <th className="w-32 px-3 py-3 text-right">Gaji Pokok</th>
                                        <th className="w-32 px-3 py-3 text-right">Tunjangan</th>
                                        <th className="w-36 px-3 py-3 text-right">Jumlah Kotor</th>
                                        <th className="w-32 px-3 py-3 text-right">Pot. Tetap</th>
                                        <th className="w-40 px-3 py-3 text-right">Koperasi (Rp)</th>
                                        <th className="w-36 px-3 py-3 text-right">Diterima</th>
                                        <th className="w-28 px-3.5 py-3 text-right">Aksi</th>
                                    </tr>
                                </thead>
                                <tbody className="divide-border divide-y">
                                    {rows.map((row, idx) => {
                                        const tunj = row.tunj_pensiun + row.tunj_kes + row.tunj_tkn;
                                        const isSaved = Boolean(savedRowIds[row.id]);
                                        const isSaving = Boolean(savingRowIds[row.id]);
                                        const err = rowErrors[row.id];
                                        return (
                                            <tr key={row.id} className="hover:bg-surface-subtle/70 transition-colors">
                                                <td className="text-muted-foreground px-3 py-2.5 text-center text-xs tabular-nums">
                                                    {idx + 1}
                                                </td>
                                                <td className="px-3 py-2.5">
                                                    <p className="text-foreground text-xs font-semibold">{row.nama}</p>
                                                    <p className="text-muted-foreground text-[11px]">
                                                        {row.jabatan}
                                                        {row.divisi ? ` (${row.divisi})` : ''}
                                                    </p>
                                                </td>
                                                <td className="text-foreground px-3 py-2.5 text-right text-xs whitespace-nowrap tabular-nums">
                                                    {formatRpBulat(row.gaji_pokok)}
                                                </td>
                                                <td className="text-foreground px-3 py-2.5 text-right text-xs whitespace-nowrap tabular-nums">
                                                    {formatRpBulat(tunj)}
                                                </td>
                                                <td className="text-foreground px-3 py-2.5 text-right text-xs font-medium whitespace-nowrap tabular-nums">
                                                    {formatRpBulat(row.jumlah_kotor)}
                                                </td>
                                                <td className="text-danger px-3 py-2.5 text-right text-xs whitespace-nowrap tabular-nums">
                                                    {formatRpBulat(row.potongan_tetap)}
                                                </td>
                                                <td className="px-3 py-2 text-right">
                                                    <div className="flex flex-col items-end gap-0.5">
                                                        <Input
                                                            aria-label={`Potongan koperasi ${row.nama}`}
                                                            inputMode="numeric"
                                                            placeholder="0"
                                                            disabled={isSaving}
                                                            value={koperasiInputs[row.id] ?? ''}
                                                            onFocus={(e) => e.currentTarget.select()}
                                                            onChange={(e) =>
                                                                setKoperasiInputs((prev) => ({
                                                                    ...prev,
                                                                    [row.id]: e.target.value.replace(/[^0-9.,]/g, ''),
                                                                }))
                                                            }
                                                            onBlur={(e) => void simpanKoperasi(row, e.target.value)}
                                                            onKeyDown={(e) => {
                                                                if (e.key === 'Enter') {
                                                                    e.currentTarget.blur();
                                                                }
                                                            }}
                                                            className={`h-8 w-32 text-right text-xs tabular-nums transition-colors ${
                                                                isSaved ? 'border-success bg-success-soft/50' : ''
                                                            }`}
                                                        />
                                                        {isSaved && <span className="text-success text-[10px] font-medium">Tersimpan</span>}
                                                        {err && <span className="text-destructive text-[10px] font-medium">{err}</span>}
                                                    </div>
                                                </td>
                                                <td className="text-success px-3 py-2.5 text-right text-xs font-semibold whitespace-nowrap tabular-nums">
                                                    {formatRpBulat(row.diterima)}
                                                </td>
                                                <td className="px-3.5 py-2.5 text-right">
                                                    <div className="inline-flex items-center gap-1">
                                                        <Button asChild type="button" variant="ghost" size="icon" className="h-8 w-8">
                                                            <a
                                                                href={`/pkp/keuangan/slip-gaji/cetak?id=${row.id}`}
                                                                target="_blank"
                                                                rel="noreferrer"
                                                                aria-label={`Cetak slip gaji ${row.nama}`}
                                                            >
                                                                <Printer className="h-3.5 w-3.5" aria-hidden="true" />
                                                            </a>
                                                        </Button>
                                                        <Button
                                                            type="button"
                                                            variant="ghost"
                                                            size="icon"
                                                            className="h-8 w-8"
                                                            aria-label={`Ubah data ${row.nama}`}
                                                            onClick={() => bukaUbahPegawai(row)}
                                                        >
                                                            <Pencil className="h-3.5 w-3.5" aria-hidden="true" />
                                                        </Button>
                                                        <Button
                                                            type="button"
                                                            variant="ghost"
                                                            size="icon"
                                                            className="text-muted-foreground hover:text-destructive h-8 w-8"
                                                            aria-label={`Hapus ${row.nama}`}
                                                            onClick={() => setHapusPegawaiTarget(row)}
                                                        >
                                                            <Trash2 className="h-3.5 w-3.5" aria-hidden="true" />
                                                        </Button>
                                                    </div>
                                                </td>
                                            </tr>
                                        );
                                    })}
                                </tbody>
                                <tfoot className="bg-surface-subtle border-border sticky bottom-0 z-10 border-t font-semibold">
                                    <tr>
                                        <td colSpan={2} className="text-foreground px-3 py-3 text-xs tracking-wider uppercase">
                                            JUMLAH ({rows.length} orang)
                                        </td>
                                        <td className="text-foreground px-3 py-3 text-right text-xs whitespace-nowrap tabular-nums">
                                            {formatRpBulat(totals.gaji_pokok)}
                                        </td>
                                        <td className="text-foreground px-3 py-3 text-right text-xs whitespace-nowrap tabular-nums">
                                            {formatRpBulat(totals.tunjangan)}
                                        </td>
                                        <td className="text-foreground px-3 py-3 text-right text-xs whitespace-nowrap tabular-nums">
                                            {formatRpBulat(totals.jumlah_kotor)}
                                        </td>
                                        <td className="text-danger px-3 py-3 text-right text-xs whitespace-nowrap tabular-nums">
                                            {formatRpBulat(totals.potongan_tetap)}
                                        </td>
                                        <td className="text-foreground px-3 py-3 text-right text-xs whitespace-nowrap tabular-nums">
                                            {formatRpBulat(totals.koperasi)}
                                        </td>
                                        <td className="text-success px-3 py-3 text-right text-xs whitespace-nowrap tabular-nums">
                                            {formatRpBulat(totals.diterima)}
                                        </td>
                                        <td className="px-3.5 py-3" />
                                    </tr>
                                </tfoot>
                            </table>
                        </div>
                    )}
                </section>
            </div>

            {/* MODAL TAMBAH / UBAH PEGAWAI */}
            <Dialog open={pegawaiModalOpen} onOpenChange={setPegawaiModalOpen}>
                <DialogContent className="max-h-[92vh] overflow-y-auto sm:max-w-[700px]">
                    <form onSubmit={submitPegawai} className="space-y-4">
                        <DialogHeader>
                            <DialogTitle>{pegawaiForm.data.id ? 'Ubah Data Pegawai Slip Gaji' : 'Tambah Pegawai Slip Gaji'}</DialogTitle>
                            <DialogDescription>
                                Periode {periode_label}. Potongan koperasi diatur langsung pada tabel utama.
                            </DialogDescription>
                        </DialogHeader>

                        <div className="grid grid-cols-1 gap-3 sm:grid-cols-4">
                            <div className="space-y-1.5">
                                <Label htmlFor="sg-urut">Urut</Label>
                                <Input
                                    id="sg-urut"
                                    type="number"
                                    min={1}
                                    value={pegawaiForm.data.urut}
                                    onChange={(e) => pegawaiForm.setData('urut', e.target.value)}
                                    className="tabular-nums"
                                />
                            </div>
                            <div className="space-y-1.5 sm:col-span-3">
                                <Label htmlFor="sg-nama">
                                    Nama Pegawai <span className="text-destructive">*</span>
                                </Label>
                                <Input
                                    id="sg-nama"
                                    required
                                    value={pegawaiForm.data.nama}
                                    onChange={(e) => pegawaiForm.setData('nama', e.target.value)}
                                />
                                {pegawaiForm.errors.nama && <p className="text-destructive text-xs">{pegawaiForm.errors.nama}</p>}
                            </div>
                            <div className="space-y-1.5 sm:col-span-2">
                                <Label htmlFor="sg-jabatan">Jabatan</Label>
                                <Input
                                    id="sg-jabatan"
                                    value={pegawaiForm.data.jabatan}
                                    onChange={(e) => pegawaiForm.setData('jabatan', e.target.value)}
                                />
                            </div>
                            <div className="space-y-1.5 sm:col-span-2">
                                <Label htmlFor="sg-divisi">Divisi / Bagian</Label>
                                <Input
                                    id="sg-divisi"
                                    value={pegawaiForm.data.divisi}
                                    onChange={(e) => pegawaiForm.setData('divisi', e.target.value)}
                                />
                            </div>
                        </div>

                        <div className="border-border grid grid-cols-1 gap-4 border-t pt-3.5 sm:grid-cols-2">
                            <div className="space-y-2.5">
                                <h3 className="text-foreground text-xs font-semibold">Penghasilan (Rp)</h3>
                                {(
                                    [
                                        ['gaji_pokok', 'Gaji Pokok'],
                                        ['tunj_pensiun', 'Tunjangan Pensiun'],
                                        ['tunj_kes', 'Tunjangan Kesehatan'],
                                        ['tunj_tkn', 'Tunjangan Ketenagakerjaan'],
                                    ] as const
                                ).map(([key, label]) => (
                                    <div key={key} className="space-y-1">
                                        <Label htmlFor={`sg-${key}`} className="text-xs">
                                            {label}
                                        </Label>
                                        <Input
                                            id={`sg-${key}`}
                                            inputMode="decimal"
                                            placeholder="0"
                                            value={pegawaiForm.data[key]}
                                            onChange={(e) => pegawaiForm.setData(key, e.target.value.replace(/[^0-9.,]/g, ''))}
                                            className="h-9 text-right text-xs tabular-nums"
                                        />
                                    </div>
                                ))}
                                <p className="text-muted-foreground pt-1 text-xs">
                                    Jumlah Kotor: <strong className="text-foreground tabular-nums">{formatRpBulat(previewPegawai.kotor)}</strong>
                                </p>
                            </div>

                            <div className="space-y-2.5">
                                <h3 className="text-foreground text-xs font-semibold">Potongan Tetap (Rp)</h3>
                                {(
                                    [
                                        ['bpjs_kes', 'BPJS Kesehatan'],
                                        ['bpjs_tkn', 'BPJS Ketenagakerjaan'],
                                        ['zakat', 'Zakat'],
                                        ['pensiun', 'Iuran Pensiun'],
                                        ['pembiayaan_bjbs', 'Pembiayaan BJBS'],
                                    ] as const
                                ).map(([key, label]) => (
                                    <div key={key} className="space-y-1">
                                        <Label htmlFor={`sg-${key}`} className="text-xs">
                                            {label}
                                        </Label>
                                        <Input
                                            id={`sg-${key}`}
                                            inputMode="decimal"
                                            placeholder="0"
                                            value={pegawaiForm.data[key]}
                                            onChange={(e) => pegawaiForm.setData(key, e.target.value.replace(/[^0-9.,]/g, ''))}
                                            className="h-9 text-right text-xs tabular-nums"
                                        />
                                    </div>
                                ))}
                                <p className="text-muted-foreground pt-1 text-xs">
                                    Potongan Tetap:{' '}
                                    <strong className="text-danger tabular-nums">{formatRpBulat(previewPegawai.potTetap)}</strong>
                                </p>
                            </div>
                        </div>

                        <DialogFooter>
                            <Button type="button" variant="outline" onClick={() => setPegawaiModalOpen(false)}>
                                Batal
                            </Button>
                            <Button type="submit" disabled={pegawaiForm.processing}>
                                {pegawaiForm.processing ? 'Menyimpan...' : 'Simpan'}
                            </Button>
                        </DialogFooter>
                    </form>
                </DialogContent>
            </Dialog>

            {/* MODAL BUAT BULAN BARU */}
            <Dialog open={bulanModalOpen} onOpenChange={setBulanModalOpen}>
                <DialogContent className="sm:max-w-[440px]">
                    <form onSubmit={submitBulanBaru} className="space-y-4">
                        <DialogHeader>
                            <DialogTitle>Buat Periode Slip Gaji Baru</DialogTitle>
                            <DialogDescription>
                                Salin daftar pegawai dari periode sebelumnya ke bulan baru agar siap disesuaikan.
                            </DialogDescription>
                        </DialogHeader>

                        <div className="space-y-3">
                            <div className="space-y-1.5">
                                <Label htmlFor="sg-bulan-baru">
                                    Bulan Baru <span className="text-destructive">*</span>
                                </Label>
                                <Input
                                    id="sg-bulan-baru"
                                    type="month"
                                    required
                                    value={bulanForm.data.periode}
                                    onChange={(e) => bulanForm.setData('periode', e.target.value)}
                                />
                                {bulanForm.errors.periode && <p className="text-destructive text-xs">{bulanForm.errors.periode}</p>}
                            </div>

                            <div className="space-y-1.5">
                                <Label htmlFor="sg-sumber">Salin data pegawai dari</Label>
                                <Select value={bulanForm.data.sumber} onValueChange={(v) => bulanForm.setData('sumber', v)}>
                                    <SelectTrigger id="sg-sumber" className="h-9">
                                        <SelectValue />
                                    </SelectTrigger>
                                    <SelectContent>
                                        {periode_opsi.map((opt) => (
                                            <SelectItem key={opt.kode} value={opt.kode}>
                                                {opt.label}
                                            </SelectItem>
                                        ))}
                                    </SelectContent>
                                </Select>
                            </div>

                            <label className="flex cursor-pointer items-center gap-2.5 pt-1 text-sm">
                                <Checkbox
                                    checked={bulanForm.data.salin_koperasi}
                                    onCheckedChange={(v) => bulanForm.setData('salin_koperasi', Boolean(v))}
                                />
                                <span className="text-foreground text-xs">Salin juga potongan koperasi dari periode sumber</span>
                            </label>
                        </div>

                        <DialogFooter>
                            <Button type="button" variant="outline" onClick={() => setBulanModalOpen(false)}>
                                Batal
                            </Button>
                            <Button type="submit" disabled={bulanForm.processing}>
                                {bulanForm.processing ? 'Membuat...' : 'Buat Periode'}
                            </Button>
                        </DialogFooter>
                    </form>
                </DialogContent>
            </Dialog>

            {/* KONFIRMASI HAPUS PEGAWAI */}
            <AlertDialog open={Boolean(hapusPegawaiTarget)} onOpenChange={(open) => !open && setHapusPegawaiTarget(null)}>
                <AlertDialogContent>
                    <AlertDialogHeader>
                        <AlertDialogTitle>Hapus {hapusPegawaiTarget?.nama}?</AlertDialogTitle>
                        <AlertDialogDescription>
                            Pegawai ini akan dihapus dari daftar slip gaji periode {periode_label}.
                        </AlertDialogDescription>
                    </AlertDialogHeader>
                    <AlertDialogFooter>
                        <AlertDialogCancel>Batal</AlertDialogCancel>
                        <AlertDialogAction
                            onClick={konfirmasiHapusPegawai}
                            className="bg-destructive text-destructive-foreground hover:bg-destructive/90"
                        >
                            Hapus Pegawai
                        </AlertDialogAction>
                    </AlertDialogFooter>
                </AlertDialogContent>
            </AlertDialog>

            {/* KONFIRMASI HAPUS PERIODE */}
            <AlertDialog open={hapusPeriodeOpen} onOpenChange={setHapusPeriodeOpen}>
                <AlertDialogContent>
                    <AlertDialogHeader>
                        <AlertDialogTitle>Hapus seluruh slip gaji {periode_label}?</AlertDialogTitle>
                        <AlertDialogDescription>
                            Seluruh {rows.length} data pegawai pada periode {periode_label} akan dihapus.
                        </AlertDialogDescription>
                    </AlertDialogHeader>
                    <AlertDialogFooter>
                        <AlertDialogCancel>Batal</AlertDialogCancel>
                        <AlertDialogAction
                            onClick={konfirmasiHapusPeriode}
                            className="bg-destructive text-destructive-foreground hover:bg-destructive/90"
                        >
                            Hapus Periode
                        </AlertDialogAction>
                    </AlertDialogFooter>
                </AlertDialogContent>
            </AlertDialog>
        </AppLayout>
    );
}
