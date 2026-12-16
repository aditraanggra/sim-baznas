import { InputRupiah, NominalRupiah, PageHeader } from '@/components/app';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';
import AppLayout from '@/layouts/app-layout';
import { type BreadcrumbItem } from '@/types';
import { Head, Link, useForm } from '@inertiajs/react';
import { ArrowLeft, Plus, Save, Trash2 } from 'lucide-react';
import * as React from 'react';

interface CoaOpsi {
    id: number;
    kode: string;
    nama: string;
    dana_kelompok_id: number | null;
}

type BarisForm = {
    coa_id: string;
    dana_kelompok_id: string;
    uraian: string;
    debit: number;
    kredit: number;
};

interface Props {
    jurnal: {
        id: number;
        nomor: string;
        tanggal: string;
        sumber: string;
        keterangan: string;
        detail: {
            coa_id: number;
            dana_kelompok_id: number | null;
            uraian: string;
            debit: number;
            kredit: number;
        }[];
    } | null;
    sumber_awal: 'manual' | 'saldo_awal';
    coa_list: CoaOpsi[];
    dana_kelompok_list: { id: number; kode: string; nama: string }[];
}

export default function JurnalForm({ jurnal, sumber_awal, coa_list, dana_kelompok_list }: Props) {
    const modeEdit = Boolean(jurnal);
    const adalahSaldoAwal = (jurnal?.sumber ?? sumber_awal) === 'saldo_awal';
    const judulHalaman = modeEdit
        ? `Ubah Draft ${jurnal?.nomor}`
        : adalahSaldoAwal
          ? 'Buat Jurnal Saldo Awal'
          : 'Buat Jurnal Umum Manual';

    const breadcrumbs: BreadcrumbItem[] = [
        { title: 'PKP', href: '/pkp' },
        { title: 'Keuangan', href: '/pkp/keuangan' },
        { title: 'Jurnal Umum', href: '/pkp/keuangan/jurnal' },
        { title: judulHalaman, href: '#' },
    ];

    const coaById = React.useMemo(() => new Map(coa_list.map((c) => [String(c.id), c])), [coa_list]);

    const form = useForm<{
        id: number | null;
        tanggal: string;
        sumber: 'manual' | 'saldo_awal';
        keterangan: string;
        detail: BarisForm[];
    }>({
        id: jurnal?.id ?? null,
        tanggal: jurnal?.tanggal ?? new Date().toISOString().slice(0, 10),
        sumber: (jurnal?.sumber as 'manual' | 'saldo_awal') ?? sumber_awal,
        keterangan: jurnal?.keterangan ?? (adalahSaldoAwal ? 'Jurnal pembukaan saldo awal neraca per tanggal cutover' : ''),
        detail: jurnal
            ? jurnal.detail.map((d) => ({
                  coa_id: String(d.coa_id),
                  dana_kelompok_id: d.dana_kelompok_id ? String(d.dana_kelompok_id) : 'kosong',
                  uraian: d.uraian ?? '',
                  debit: d.debit,
                  kredit: d.kredit,
              }))
            : [
                  { coa_id: '', dana_kelompok_id: 'kosong', uraian: '', debit: 0, kredit: 0 },
                  { coa_id: '', dana_kelompok_id: 'kosong', uraian: '', debit: 0, kredit: 0 },
              ],
    });

    const totalDebit = React.useMemo(() => form.data.detail.reduce((acc, b) => acc + (Number(b.debit) || 0), 0), [form.data.detail]);
    const totalKredit = React.useMemo(() => form.data.detail.reduce((acc, b) => acc + (Number(b.kredit) || 0), 0), [form.data.detail]);
    const selisih = totalDebit - totalKredit;
    const seimbang = totalDebit > 0 && selisih === 0;

    const tambahBaris = () => {
        form.setData('detail', [...form.data.detail, { coa_id: '', dana_kelompok_id: 'kosong', uraian: '', debit: 0, kredit: 0 }]);
    };

    const hapusBaris = (idx: number) => {
        if (form.data.detail.length <= 2) return;
        form.setData(
            'detail',
            form.data.detail.filter((_, i) => i !== idx),
        );
    };

    const ubahBaris = (idx: number, patch: Partial<BarisForm>) => {
        const salinan = [...form.data.detail];
        const next = { ...salinan[idx], ...patch };
        if (patch.coa_id && next.dana_kelompok_id === 'kosong') {
            const coa = coaById.get(patch.coa_id);
            if (coa?.dana_kelompok_id) {
                next.dana_kelompok_id = String(coa.dana_kelompok_id);
            }
        }
        if (patch.debit !== undefined && patch.debit > 0) {
            next.kredit = 0;
        }
        if (patch.kredit !== undefined && patch.kredit > 0) {
            next.debit = 0;
        }
        salinan[idx] = next;
        form.setData('detail', salinan);
    };

    const kirim = (e: React.FormEvent) => {
        e.preventDefault();
        form.transform((d) => ({
            ...d,
            detail: d.detail.map((b) => ({
                coa_id: Number(b.coa_id),
                dana_kelompok_id: b.dana_kelompok_id === 'kosong' ? null : Number(b.dana_kelompok_id),
                uraian: b.uraian || null,
                debit: Number(b.debit) || 0,
                kredit: Number(b.kredit) || 0,
            })),
        }));

        form.post('/pkp/keuangan/jurnal');
    };

    return (
        <AppLayout breadcrumbs={breadcrumbs}>
            <Head title={judulHalaman} />

            <div className="mx-auto flex w-full max-w-6xl flex-1 flex-col gap-4 p-4 sm:p-6">
                <PageHeader
                    title={judulHalaman}
                    description="Minimal 2 baris detail dengan akun detail (bisa diposting) dan total Debit sama persis dengan total Kredit."
                    breadcrumbs={breadcrumbs}
                    actions={
                        <Button asChild variant="outline" className="h-9 gap-1.5">
                            <Link href="/pkp/keuangan/jurnal">
                                <ArrowLeft className="h-4 w-4" aria-hidden="true" />
                                <span>Kembali</span>
                            </Link>
                        </Button>
                    }
                />

                <form onSubmit={kirim} className="space-y-4">
                    <section className="bg-card border-border space-y-4 rounded-2xl border p-5 shadow-xs">
                        <div className="grid gap-4 sm:grid-cols-3">
                            <div className="space-y-1.5">
                                <Label htmlFor="jrn-tanggal">Tanggal Jurnal</Label>
                                <Input
                                    id="jrn-tanggal"
                                    type="date"
                                    required
                                    value={form.data.tanggal}
                                    onChange={(e) => form.setData('tanggal', e.target.value)}
                                />
                                {form.errors.tanggal && <p className="text-destructive text-xs">{form.errors.tanggal}</p>}
                            </div>

                            <div className="space-y-1.5 sm:col-span-2">
                                <Label htmlFor="jrn-keterangan">Keterangan Jurnal</Label>
                                <Input
                                    id="jrn-keterangan"
                                    required
                                    value={form.data.keterangan}
                                    onChange={(e) => form.setData('keterangan', e.target.value)}
                                    placeholder="Uraian singkat penyesuaian atau pembukaan saldo"
                                />
                                {form.errors.keterangan && <p className="text-destructive text-xs">{form.errors.keterangan}</p>}
                            </div>
                        </div>

                        <div className="space-y-3">
                            <div className="flex flex-wrap items-center justify-between gap-2">
                                <h2 className="text-foreground text-sm font-semibold">Baris Detail Jurnal</h2>
                                <Button type="button" variant="outline" size="sm" className="h-8 gap-1 text-xs" onClick={tambahBaris}>
                                    <Plus className="h-3.5 w-3.5" aria-hidden="true" />
                                    <span>Tambah Baris</span>
                                </Button>
                            </div>

                            <div className="space-y-2.5">
                                {form.data.detail.map((row, idx) => (
                                    <div key={idx} className="border-border grid items-end gap-2.5 rounded-xl border p-3 lg:grid-cols-12">
                                        <div className="space-y-1 lg:col-span-4">
                                            <Label htmlFor={`jrn-coa-${idx}`} className="text-xs">
                                                Akun COA (Detail)
                                            </Label>
                                            <Select value={row.coa_id} onValueChange={(v) => ubahBaris(idx, { coa_id: v })}>
                                                <SelectTrigger id={`jrn-coa-${idx}`} className="h-9">
                                                    <SelectValue placeholder="Pilih akun COA" />
                                                </SelectTrigger>
                                                <SelectContent>
                                                    {coa_list.map((c) => (
                                                        <SelectItem key={c.id} value={String(c.id)}>
                                                            {c.kode} - {c.nama}
                                                        </SelectItem>
                                                    ))}
                                                </SelectContent>
                                            </Select>
                                        </div>

                                        <div className="space-y-1 lg:col-span-2">
                                            <Label htmlFor={`jrn-dk-${idx}`} className="text-xs">
                                                Kelompok Dana
                                            </Label>
                                            <Select
                                                value={row.dana_kelompok_id}
                                                onValueChange={(v) => ubahBaris(idx, { dana_kelompok_id: v })}
                                            >
                                                <SelectTrigger id={`jrn-dk-${idx}`} className="h-9">
                                                    <SelectValue placeholder="Umum" />
                                                </SelectTrigger>
                                                <SelectContent>
                                                    <SelectItem value="kosong">Umum</SelectItem>
                                                    {dana_kelompok_list.map((dk) => (
                                                        <SelectItem key={dk.id} value={String(dk.id)}>
                                                            {dk.nama}
                                                        </SelectItem>
                                                    ))}
                                                </SelectContent>
                                            </Select>
                                        </div>

                                        <div className="space-y-1 lg:col-span-2">
                                            <Label htmlFor={`jrn-uraian-${idx}`} className="text-xs">
                                                Uraian Baris
                                            </Label>
                                            <Input
                                                id={`jrn-uraian-${idx}`}
                                                value={row.uraian}
                                                onChange={(e) => ubahBaris(idx, { uraian: e.target.value })}
                                                placeholder="Opsional"
                                            />
                                        </div>

                                        <div className="space-y-1 lg:col-span-2">
                                            <Label htmlFor={`jrn-debit-${idx}`} className="text-xs">
                                                Debit (Rp)
                                            </Label>
                                            <InputRupiah
                                                id={`jrn-debit-${idx}`}
                                                value={row.debit}
                                                onChange={(v) => ubahBaris(idx, { debit: v })}
                                            />
                                        </div>

                                        <div className="flex items-end gap-2 lg:col-span-2">
                                            <div className="flex-1 space-y-1">
                                                <Label htmlFor={`jrn-kredit-${idx}`} className="text-xs">
                                                    Kredit (Rp)
                                                </Label>
                                                <InputRupiah
                                                    id={`jrn-kredit-${idx}`}
                                                    value={row.kredit}
                                                    onChange={(v) => ubahBaris(idx, { kredit: v })}
                                                />
                                            </div>
                                            {form.data.detail.length > 2 && (
                                                <Button
                                                    type="button"
                                                    variant="ghost"
                                                    size="sm"
                                                    aria-label={`Hapus baris ${idx + 1}`}
                                                    onClick={() => hapusBaris(idx)}
                                                    className="text-destructive hover:bg-destructive-soft h-9 px-2"
                                                >
                                                    <Trash2 className="h-4 w-4" aria-hidden="true" />
                                                </Button>
                                            )}
                                        </div>
                                    </div>
                                ))}
                            </div>

                            {form.errors.detail && <p className="text-destructive text-xs font-medium">{form.errors.detail}</p>}
                        </div>

                        <div className="border-border bg-surface-subtle grid gap-3 rounded-xl border p-4 sm:grid-cols-3">
                            <div>
                                <p className="text-muted-foreground text-xs">Total Debit</p>
                                <div className="mt-0.5">
                                    <NominalRupiah nilai={totalDebit} varian="subkartu" />
                                </div>
                            </div>
                            <div>
                                <p className="text-muted-foreground text-xs">Total Kredit</p>
                                <div className="mt-0.5">
                                    <NominalRupiah nilai={totalKredit} varian="subkartu" />
                                </div>
                            </div>
                            <div>
                                <p className="text-muted-foreground text-xs">Selisih Keseimbangan</p>
                                <div className="mt-0.5">
                                    <NominalRupiah
                                        nilai={selisih}
                                        varian="subkartu"
                                        className={seimbang ? 'text-success' : 'text-destructive'}
                                    />
                                </div>
                            </div>
                        </div>

                        <div className="flex flex-wrap justify-end gap-2 pt-2">
                            <Button asChild type="button" variant="outline">
                                <Link href="/pkp/keuangan/jurnal">Batal</Link>
                            </Button>
                            <Button type="submit" className="gap-1.5" disabled={form.processing || !seimbang}>
                                <Save className="h-4 w-4" aria-hidden="true" />
                                <span>{form.processing ? 'Menyimpan...' : 'Simpan Draft Jurnal'}</span>
                            </Button>
                        </div>
                    </section>
                </form>
            </div>
        </AppLayout>
    );
}
