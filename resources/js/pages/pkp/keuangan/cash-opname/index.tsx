import { EmptyState, NominalRupiah, PageHeader, StatusBadge } from '@/components/app';
import { Button } from '@/components/ui/button';
import { Dialog, DialogContent, DialogDescription, DialogFooter, DialogHeader, DialogTitle } from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';
import AppLayout from '@/layouts/app-layout';
import { formatRupiah } from '@/lib/format';
import { type BreadcrumbItem, type SharedData } from '@/types';
import { Head, Link, useForm, usePage } from '@inertiajs/react';
import { Banknote, Eye, FileText, Plus } from 'lucide-react';
import * as React from 'react';

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'PKP', href: '/pkp' },
    { title: 'Keuangan', href: '/pkp/keuangan' },
    { title: 'Cash Opname', href: '/pkp/keuangan/cash-opname' },
];

interface OpnameBaris {
    id: number;
    nomor: string;
    tanggal: string;
    tanggal_label: string;
    jenis_kas: string;
    coa_kas: string;
    saldo_buku: number;
    saldo_fisik: number;
    selisih: number;
    status: string;
    petugas: string;
    saksi: string;
}

interface PecahanStandar {
    pecahan: number;
    jenis_uang: 'kertas' | 'logam';
}

interface Props {
    opname_list: OpnameBaris[];
    coa_kas_list: { id: number; kode: string; nama: string; sub_tipe: string }[];
    coa_kas_default_id: number | null;
    saldo_buku_default: number;
    pengguna_list: { id: number; nama: string }[];
    pecahan_standar: PecahanStandar[];
    akses: {
        boleh_kelola: boolean;
    };
}

const LABEL_STATUS: Record<string, string> = {
    draft: 'Draft',
    final: 'Final',
    batal: 'Dibatalkan',
};

export default function CashOpnameIndex({
    opname_list,
    coa_kas_list,
    coa_kas_default_id,
    saldo_buku_default,
    pengguna_list,
    pecahan_standar,
    akses,
}: Props) {
    const akuntansiAktif = Boolean(usePage<SharedData>().props.fitur?.akuntansi_psak109);
    const [dialogBuat, setDialogBuat] = React.useState(false);
    const [saldoBukuSnapshot, setSaldoBukuSnapshot] = React.useState<number>(saldo_buku_default);
    const [sedangCekSaldo, setSedangCekSaldo] = React.useState(false);

    const hariIni = new Date().toISOString().slice(0, 10);
    const form = useForm<{
        tanggal: string;
        jenis_kas: 'kas_tunai' | 'kas_kecil';
        coa_kas_id: string;
        petugas_id: string;
        saksi_id: string;
        catatan: string;
        pecahan: { pecahan: number; jenis_uang: 'kertas' | 'logam'; jumlah_lembar: number }[];
    }>({
        tanggal: hariIni,
        jenis_kas: 'kas_tunai',
        coa_kas_id: coa_kas_default_id ? String(coa_kas_default_id) : String(coa_kas_list[0]?.id ?? ''),
        petugas_id: String(pengguna_list[0]?.id ?? ''),
        saksi_id: String(pengguna_list[1]?.id ?? pengguna_list[0]?.id ?? ''),
        catatan: '',
        pecahan: pecahan_standar.map((p) => ({ pecahan: p.pecahan, jenis_uang: p.jenis_uang, jumlah_lembar: 0 })),
    });

    const ambilSaldoBuku = async (coaId: string, tgl: string) => {
        if (!tgl || (akuntansiAktif && !coaId)) return;
        setSedangCekSaldo(true);
        try {
            const params = new URLSearchParams({ tanggal: tgl });
            if (coaId) {
                params.set('coa_kas_id', coaId);
            }
            const res = await fetch(`/pkp/keuangan/cash-opname/saldo-buku?${params.toString()}`, {
                headers: { Accept: 'application/json' },
            });
            const json = await res.json().catch(() => null);
            if (res.ok && typeof json?.saldo_buku === 'number') {
                setSaldoBukuSnapshot(json.saldo_buku);
            }
        } finally {
            setSedangCekSaldo(false);
        }
    };

    const saldoFisikHitung = React.useMemo(
        () => form.data.pecahan.reduce((acc, p) => acc + p.pecahan * (Number(p.jumlah_lembar) || 0), 0),
        [form.data.pecahan],
    );

    const selisihHitung = saldoFisikHitung - saldoBukuSnapshot;

    const kirimForm = (e: React.FormEvent) => {
        e.preventDefault();
        form.transform((d) => ({
            ...d,
            coa_kas_id: akuntansiAktif && d.coa_kas_id ? Number(d.coa_kas_id) : null,
            petugas_id: Number(d.petugas_id),
            saksi_id: Number(d.saksi_id),
        }));

        form.post('/pkp/keuangan/cash-opname', {
            onSuccess: () => setDialogBuat(false),
        });
    };

    return (
        <AppLayout breadcrumbs={breadcrumbs}>
            <Head title="Cash Opname Kas Tunai" />

            <div className="mx-auto flex w-full max-w-[1440px] flex-1 flex-col gap-4 p-4 sm:p-6">
                <PageHeader
                    title="Cash Opname (Pemeriksaan Fisik Kas)"
                    description="Hitung fisik uang tunai per pecahan terhadap snapshot saldo buku BKU dan terbitkan Berita Acara pemeriksaan kas."
                    breadcrumbs={breadcrumbs}
                    actions={
                        akses.boleh_kelola ? (
                            <Button type="button" className="h-9 gap-1.5" onClick={() => setDialogBuat(true)}>
                                <Plus className="h-4 w-4" aria-hidden="true" />
                                <span>Buat Cash Opname</span>
                            </Button>
                        ) : undefined
                    }
                />

                <section className="bg-card border-border rounded-2xl border p-4 shadow-xs sm:p-5">
                    {opname_list.length === 0 ? (
                        <EmptyState
                            title="Belum ada catatan cash opname"
                            description="Lakukan pemeriksaan fisik kas harian atau berkala untuk mencocokkan uang tunai dengan saldo buku BKU."
                            actionLabel={akses.boleh_kelola ? 'Buat Cash Opname' : undefined}
                            onAction={akses.boleh_kelola ? () => setDialogBuat(true) : undefined}
                        />
                    ) : (
                        <>
                            <div className="border-border hidden overflow-x-auto rounded-xl border md:block">
                                <table className="w-full border-collapse text-sm">
                                    <thead>
                                        <tr className="border-border bg-surface-subtle text-muted-foreground border-b text-left text-[11px] font-semibold tracking-[0.04em] uppercase">
                                            <th className="px-3 py-3">Tanggal &amp; Nomor</th>
                                            <th className="px-3 py-3">{akuntansiAktif ? 'Akun Kas' : 'Jenis Kas'}</th>
                                            <th className="px-3 py-3">Petugas &amp; Saksi</th>
                                            <th className="px-3 py-3 text-right">Saldo Buku</th>
                                            <th className="px-3 py-3 text-right">Saldo Fisik</th>
                                            <th className="px-3 py-3 text-right">Selisih</th>
                                            <th className="px-3 py-3">Status</th>
                                            <th className="px-3 py-3 text-right">Aksi</th>
                                        </tr>
                                    </thead>
                                    <tbody className="divide-border divide-y">
                                        {opname_list.map((o) => (
                                            <tr key={o.id} className="hover:bg-surface-subtle">
                                                <td className="px-3 py-2.5">
                                                    <p className="text-foreground font-mono text-xs font-medium">{o.nomor}</p>
                                                    <p className="text-muted-foreground text-xs tabular-nums">{o.tanggal_label}</p>
                                                </td>
                                                <td className="px-3 py-2.5 text-xs">
                                                    {akuntansiAktif ? (
                                                        <>
                                                            <span className="text-foreground font-medium">{o.coa_kas}</span>
                                                            <span className="text-muted-foreground block">
                                                                {o.jenis_kas === 'kas_kecil' ? 'Kas Kecil' : 'Kas Tunai'}
                                                            </span>
                                                        </>
                                                    ) : (
                                                        <span className="text-foreground font-medium">
                                                            {o.jenis_kas === 'kas_kecil' ? 'Kas Kecil' : 'Kas Tunai Bendahara'}
                                                        </span>
                                                    )}
                                                </td>
                                                <td className="text-muted-foreground px-3 py-2.5 text-xs">
                                                    <p>Petugas: {o.petugas}</p>
                                                    <p>Saksi: {o.saksi}</p>
                                                </td>
                                                <td className="px-3 py-2.5 text-right">
                                                    <NominalRupiah nilai={o.saldo_buku} varian="inline" />
                                                </td>
                                                <td className="px-3 py-2.5 text-right">
                                                    <NominalRupiah nilai={o.saldo_fisik} varian="inline" />
                                                </td>
                                                <td className="px-3 py-2.5 text-right">
                                                    <NominalRupiah
                                                        nilai={o.selisih}
                                                        varian="inline"
                                                        className={o.selisih === 0 ? 'text-success' : o.selisih > 0 ? 'text-primary' : 'text-destructive'}
                                                    />
                                                </td>
                                                <td className="px-3 py-2.5">
                                                    <StatusBadge status={o.status} label={LABEL_STATUS[o.status] ?? o.status} />
                                                </td>
                                                <td className="px-3 py-2.5 text-right">
                                                    <div className="inline-flex items-center gap-1">
                                                        <Button asChild variant="outline" size="sm" className="h-8 gap-1 px-2.5 text-xs">
                                                            <Link href={`/pkp/keuangan/cash-opname/${o.id}`}>
                                                                <Eye className="h-3.5 w-3.5" aria-hidden="true" />
                                                                <span>Detail</span>
                                                            </Link>
                                                        </Button>
                                                        <Button asChild variant="ghost" size="sm" className="h-8 px-2" aria-label="Cetak Berita Acara">
                                                            <a href={`/pkp/keuangan/cash-opname/${o.id}/berita-acara`} target="_blank" rel="noreferrer">
                                                                <FileText className="h-3.5 w-3.5" aria-hidden="true" />
                                                            </a>
                                                        </Button>
                                                    </div>
                                                </td>
                                            </tr>
                                        ))}
                                    </tbody>
                                </table>
                            </div>

                            <div className="space-y-2.5 md:hidden">
                                {opname_list.map((o) => (
                                    <article key={o.id} className="border-border bg-card space-y-2 rounded-xl border p-3.5">
                                        <div className="flex items-start justify-between gap-2">
                                            <div>
                                                <p className="text-muted-foreground font-mono text-xs">{o.nomor} · {o.tanggal_label}</p>
                                                <h3 className="text-foreground text-sm font-semibold">
                                                    {akuntansiAktif
                                                        ? o.coa_kas
                                                        : o.jenis_kas === 'kas_kecil'
                                                          ? 'Kas Kecil'
                                                          : 'Kas Tunai Bendahara'}
                                                </h3>
                                            </div>
                                            <StatusBadge status={o.status} label={LABEL_STATUS[o.status] ?? o.status} />
                                        </div>
                                        <div className="text-muted-foreground flex flex-wrap gap-x-4 text-xs">
                                            <span>Fisik: {formatRupiah(o.saldo_fisik)}</span>
                                            <span>Buku: {formatRupiah(o.saldo_buku)}</span>
                                        </div>
                                        <div className="flex items-center justify-between pt-1">
                                            <span className="text-xs font-medium">
                                                Selisih: <NominalRupiah nilai={o.selisih} varian="inline" />
                                            </span>
                                            <Button asChild variant="outline" className="min-h-11 text-xs">
                                                <Link href={`/pkp/keuangan/cash-opname/${o.id}`}>Lihat Detail</Link>
                                            </Button>
                                        </div>
                                    </article>
                                ))}
                            </div>
                        </>
                    )}
                </section>
            </div>

            <Dialog open={dialogBuat} onOpenChange={setDialogBuat}>
                <DialogContent className="max-h-[90vh] overflow-y-auto sm:max-w-3xl">
                    <form onSubmit={kirimForm} className="space-y-4">
                        <DialogHeader>
                            <DialogTitle>Buat Cash Opname Baru</DialogTitle>
                            <DialogDescription>
                                Masukkan jumlah lembar atau keping untuk setiap pecahan uang. Saldo buku diambil otomatis dari BKU sampai tanggal
                                opname.
                            </DialogDescription>
                        </DialogHeader>

                        <div className="grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
                            <div className="space-y-1.5">
                                <Label htmlFor="opn-tanggal">Tanggal Opname</Label>
                                <Input
                                    id="opn-tanggal"
                                    type="date"
                                    required
                                    value={form.data.tanggal}
                                    onChange={(e) => {
                                        const tgl = e.target.value;
                                        form.setData('tanggal', tgl);
                                        void ambilSaldoBuku(form.data.coa_kas_id, tgl);
                                    }}
                                />
                                {form.errors.tanggal && <p className="text-destructive text-xs">{form.errors.tanggal}</p>}
                            </div>

                            <div className="space-y-1.5">
                                <Label htmlFor="opn-jenis">Jenis Kas</Label>
                                <Select
                                    value={form.data.jenis_kas}
                                    onValueChange={(v) => form.setData('jenis_kas', v as 'kas_tunai' | 'kas_kecil')}
                                >
                                    <SelectTrigger id="opn-jenis" className="h-9">
                                        <SelectValue />
                                    </SelectTrigger>
                                    <SelectContent>
                                        <SelectItem value="kas_tunai">Kas Tunai Bendahara</SelectItem>
                                        <SelectItem value="kas_kecil">Kas Kecil</SelectItem>
                                    </SelectContent>
                                </Select>
                            </div>

                            {akuntansiAktif && (
                                <div className="space-y-1.5">
                                    <Label htmlFor="opn-coa">Akun COA Kas</Label>
                                    <Select
                                        value={form.data.coa_kas_id}
                                        onValueChange={(v) => {
                                            form.setData('coa_kas_id', v);
                                            void ambilSaldoBuku(v, form.data.tanggal);
                                        }}
                                    >
                                        <SelectTrigger id="opn-coa" className="h-9">
                                            <SelectValue />
                                        </SelectTrigger>
                                        <SelectContent>
                                            {coa_kas_list.map((c) => (
                                                <SelectItem key={c.id} value={String(c.id)}>
                                                    {c.kode} - {c.nama}
                                                </SelectItem>
                                            ))}
                                        </SelectContent>
                                    </Select>
                                </div>
                            )}

                            <div className="space-y-1.5">
                                <Label htmlFor="opn-petugas">Petugas Pemeriksa</Label>
                                <Select value={form.data.petugas_id} onValueChange={(v) => form.setData('petugas_id', v)}>
                                    <SelectTrigger id="opn-petugas" className="h-9">
                                        <SelectValue />
                                    </SelectTrigger>
                                    <SelectContent>
                                        {pengguna_list.map((u) => (
                                            <SelectItem key={u.id} value={String(u.id)}>
                                                {u.nama}
                                            </SelectItem>
                                        ))}
                                    </SelectContent>
                                </Select>
                                {form.errors.petugas_id && <p className="text-destructive text-xs">{form.errors.petugas_id}</p>}
                            </div>

                            <div className="space-y-1.5">
                                <Label htmlFor="opn-saksi">Saksi (Harus Berbeda dengan Petugas)</Label>
                                <Select value={form.data.saksi_id} onValueChange={(v) => form.setData('saksi_id', v)}>
                                    <SelectTrigger id="opn-saksi" className="h-9">
                                        <SelectValue />
                                    </SelectTrigger>
                                    <SelectContent>
                                        {pengguna_list.map((u) => (
                                            <SelectItem key={u.id} value={String(u.id)}>
                                                {u.nama}
                                            </SelectItem>
                                        ))}
                                    </SelectContent>
                                </Select>
                                {form.errors.saksi_id && <p className="text-destructive text-xs">{form.errors.saksi_id}</p>}
                            </div>
                        </div>

                        {/* Ringkasan hitung cepat */}
                        <div className="border-border bg-surface-subtle grid gap-3 rounded-xl border p-3.5 sm:grid-cols-3">
                            <div>
                                <p className="text-muted-foreground text-xs">Saldo Buku (BKU)</p>
                                <p className="text-foreground mt-0.5 text-base font-semibold tabular-nums">
                                    {sedangCekSaldo ? 'Menghitung...' : formatRupiah(saldoBukuSnapshot)}
                                </p>
                            </div>
                            <div>
                                <p className="text-muted-foreground text-xs">Saldo Fisik (Hitung Pecahan)</p>
                                <p className="text-primary mt-0.5 text-base font-semibold tabular-nums">{formatRupiah(saldoFisikHitung)}</p>
                            </div>
                            <div>
                                <p className="text-muted-foreground text-xs">Selisih (Fisik - Buku)</p>
                                <p
                                    className={`mt-0.5 text-base font-semibold tabular-nums ${
                                        selisihHitung === 0 ? 'text-success' : selisihHitung > 0 ? 'text-primary' : 'text-destructive'
                                    }`}
                                >
                                    {selisihHitung > 0 ? `+ ${formatRupiah(selisihHitung)}` : formatRupiah(selisihHitung)}
                                </p>
                            </div>
                        </div>

                        {/* Tabel input pecahan */}
                        <div className="border-border overflow-x-auto rounded-xl border">
                            <table className="w-full border-collapse text-sm">
                                <thead>
                                    <tr className="border-border bg-surface-subtle text-muted-foreground border-b text-left text-[11px] font-semibold tracking-[0.04em] uppercase">
                                        <th className="px-3 py-2">Pecahan</th>
                                        <th className="px-3 py-2">Jenis</th>
                                        <th className="px-3 py-2 text-right">Jumlah Lembar / Keping</th>
                                        <th className="px-3 py-2 text-right">Subtotal</th>
                                    </tr>
                                </thead>
                                <tbody className="divide-border divide-y">
                                    {form.data.pecahan.map((row, idx) => {
                                        const sub = row.pecahan * (Number(row.jumlah_lembar) || 0);
                                        const inputId = `pecahan-${row.pecahan}-${row.jenis_uang}`;
                                        return (
                                            <tr key={`${row.pecahan}-${row.jenis_uang}`}>
                                                <td className="px-3 py-1.5 font-medium tabular-nums">{formatRupiah(row.pecahan)}</td>
                                                <td className="text-muted-foreground px-3 py-1.5 text-xs capitalize">{row.jenis_uang}</td>
                                                <td className="px-3 py-1.5 text-right">
                                                    <Label htmlFor={inputId} className="sr-only">
                                                        Jumlah {formatRupiah(row.pecahan)} {row.jenis_uang}
                                                    </Label>
                                                    <Input
                                                        id={inputId}
                                                        type="number"
                                                        min={0}
                                                        value={row.jumlah_lembar}
                                                        onChange={(e) => {
                                                            const salinan = [...form.data.pecahan];
                                                            salinan[idx] = {
                                                                ...salinan[idx],
                                                                jumlah_lembar: Math.max(0, Number(e.target.value) || 0),
                                                            };
                                                            form.setData('pecahan', salinan);
                                                        }}
                                                        className="ml-auto h-8 w-28 text-right tabular-nums"
                                                    />
                                                </td>
                                                <td className="px-3 py-1.5 text-right font-medium tabular-nums">{formatRupiah(sub)}</td>
                                            </tr>
                                        );
                                    })}
                                </tbody>
                            </table>
                        </div>

                        <div className="space-y-1.5">
                            <Label htmlFor="opn-catatan">Catatan Pemeriksaan</Label>
                            <Input
                                id="opn-catatan"
                                value={form.data.catatan}
                                onChange={(e) => form.setData('catatan', e.target.value)}
                                placeholder="Opsional: keterangan jika ada selisih kas"
                            />
                        </div>

                        <DialogFooter>
                            <Button type="button" variant="outline" onClick={() => setDialogBuat(false)}>
                                Batal
                            </Button>
                            <Button type="submit" className="gap-1.5" disabled={form.processing}>
                                <Banknote className="h-4 w-4" aria-hidden="true" />
                                <span>{form.processing ? 'Menyimpan...' : 'Simpan Draft Opname'}</span>
                            </Button>
                        </DialogFooter>
                    </form>
                </DialogContent>
            </Dialog>
        </AppLayout>
    );
}
