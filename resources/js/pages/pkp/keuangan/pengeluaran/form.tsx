import { InputRupiah, PageHeader, UnggahBerkas } from '@/components/app';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';
import AppLayout from '@/layouts/app-layout';
import { type BreadcrumbItem, type SharedData } from '@/types';
import { Head, Link, useForm, usePage } from '@inertiajs/react';
import { ArrowLeft, CheckCircle2, Save } from 'lucide-react';
import * as React from 'react';

interface CoaOpsi {
    id: number;
    kode: string;
    nama: string;
    sub_tipe: string | null;
    tipe: string;
    dana_kelompok_id: number | null;
}

interface PermohonanOpsi {
    option_key: string;
    id: number;
    permohonan_tambahan_dana_id: number | null;
    adalah_tambahan: boolean;
    urutan_tambahan: number | null;
    nomor: string;
    tanggal: string;
    mustahik: string;
    program: string;
    sumber_dana_id: number | null;
    sumber_dana_nama: string;
    dana_kelompok_id: number | null;
    nominal_disetujui: number;
    penerima_default: string;
    uraian_default: string;
}

interface Props {
    pengeluaran: {
        id: number;
        tanggal: string;
        jenis: string;
        permohonan_id: number | null;
        permohonan_tambahan_dana_id?: number | null;
        uraian: string;
        penerima: string;
        dana_kelompok_id: number;
        sumber_dana_id: number | null;
        metode_bayar_id: number;
        rekening_id: number | null;
        rekening_tujuan_id: number | null;
        coa_kas_id: number;
        coa_lawan_id: number;
        pos_anggaran_id: number | null;
        aset_id: number | null;
        jumlah: number;
        catatan: string;
    } | null;
    permohonan_terpilih_id?: number | null;
    tambahan_dana_terpilih_id?: number | null;
    default_coa_kas_id: number | null;
    coa_uang_muka_penyaluran_id?: number | null;
    default_metode_tunai_id?: number | null;
    opsi: {
        jenis: string[];
        dana_kelompok: { id: number; kode: string; nama: string }[];
        sumber_dana: { id: number; kode: string; nama: string; dana_kelompok_id: number; coa_penyaluran_id: number | null }[];
        metode_bayar: { id: number; kode: string; nama: string; butuh_rekening: boolean }[];
        rekening: { id: number; bank: string; no_rekening: string; atas_nama: string; coa_id: number | null }[];
        coa_kas: CoaOpsi[];
        coa_detail: CoaOpsi[];
        pos_anggaran_l7: { id: number; kode: string; nama: string }[];
        aset: { id: number; nomor_aset: string; nama: string }[];
        permohonan_menunggu?: PermohonanOpsi[];
    };
}

const LABEL_JENIS: Record<string, string> = {
    penyaluran_bantuan: 'Penyaluran Bantuan (Permohonan ACC Ketua)',
    operasional: 'Belanja Operasional Amil (Terhubung Pos L7 RKAT)',
    aset: 'Pengadaan / Belanja Aset',
    non_permohonan: 'Penyaluran Non-Permohonan',
    mutasi_kas_bank: 'Mutasi Kas / Pemindahbukuan Bank',
};

export default function PengeluaranForm({
    pengeluaran,
    permohonan_terpilih_id = null,
    tambahan_dana_terpilih_id = null,
    default_coa_kas_id,
    coa_uang_muka_penyaluran_id = null,
    default_metode_tunai_id = null,
    opsi,
}: Props) {
    const akuntansiAktif = Boolean(usePage<SharedData>().props.fitur?.akuntansi_psak109);
    const modeEdit = Boolean(pengeluaran);
    const permohonanList = opsi.permohonan_menunggu ?? [];
    const permohonanAwal = tambahan_dana_terpilih_id
        ? permohonanList.find((p) => p.permohonan_tambahan_dana_id === tambahan_dana_terpilih_id)
        : permohonan_terpilih_id
          ? permohonanList.find((p) => p.id === permohonan_terpilih_id && !p.adalah_tambahan)
          : undefined;
    const jenisAwal = pengeluaran?.jenis ?? (permohonanAwal ? 'penyaluran_bantuan' : 'operasional');
    const breadcrumbs: BreadcrumbItem[] = [
        { title: 'PKP', href: '/pkp' },
        { title: 'Keuangan', href: '/pkp/keuangan' },
        { title: 'Pengeluaran Kas', href: '/pkp/keuangan/pengeluaran' },
        { title: modeEdit ? 'Ubah Draft' : 'Catat Pengeluaran', href: '#' },
    ];

    const kelompokAmil = opsi.dana_kelompok.find((d) => d.kode === 'AMIL')?.id ?? opsi.dana_kelompok[0]?.id ?? '';
    const metodeTunai = default_metode_tunai_id ?? opsi.metode_bayar.find((m) => m.kode === 'TUNAI')?.id ?? opsi.metode_bayar[0]?.id ?? '';
    const hariIni = new Date().toISOString().slice(0, 10);

    const form = useForm<{
        id: number | null;
        tanggal: string;
        jenis: string;
        permohonan_id: string;
        permohonan_tambahan_dana_id: string;
        uraian: string;
        penerima: string;
        dana_kelompok_id: string;
        sumber_dana_id: string;
        metode_bayar_id: string;
        rekening_id: string;
        rekening_tujuan_id: string;
        coa_kas_id: string;
        coa_lawan_id: string;
        pos_anggaran_id: string;
        aset_id: string;
        jumlah: number;
        catatan: string;
        berkas_bukti: File | null;
    }>({
        id: pengeluaran?.id ?? null,
        tanggal: pengeluaran?.tanggal ?? hariIni,
        jenis: jenisAwal,
        permohonan_id: pengeluaran?.permohonan_id
            ? String(pengeluaran.permohonan_id)
            : permohonanAwal
              ? String(permohonanAwal.id)
              : '',
        permohonan_tambahan_dana_id: pengeluaran?.permohonan_tambahan_dana_id
            ? String(pengeluaran.permohonan_tambahan_dana_id)
            : permohonanAwal?.permohonan_tambahan_dana_id
              ? String(permohonanAwal.permohonan_tambahan_dana_id)
              : '',
        uraian: pengeluaran?.uraian ?? permohonanAwal?.uraian_default ?? '',
        penerima: pengeluaran?.penerima ?? permohonanAwal?.penerima_default ?? '',
        dana_kelompok_id: pengeluaran
            ? String(pengeluaran.dana_kelompok_id)
            : permohonanAwal?.dana_kelompok_id
              ? String(permohonanAwal.dana_kelompok_id)
              : String(kelompokAmil),
        sumber_dana_id: pengeluaran?.sumber_dana_id
            ? String(pengeluaran.sumber_dana_id)
            : permohonanAwal?.sumber_dana_id
              ? String(permohonanAwal.sumber_dana_id)
              : 'kosong',
        metode_bayar_id: pengeluaran ? String(pengeluaran.metode_bayar_id) : String(metodeTunai),
        rekening_id: pengeluaran?.rekening_id ? String(pengeluaran.rekening_id) : 'kosong',
        rekening_tujuan_id: pengeluaran?.rekening_tujuan_id ? String(pengeluaran.rekening_tujuan_id) : 'kosong',
        coa_kas_id: pengeluaran?.coa_kas_id ? String(pengeluaran.coa_kas_id) : default_coa_kas_id ? String(default_coa_kas_id) : '',
        coa_lawan_id: pengeluaran?.coa_lawan_id
            ? String(pengeluaran.coa_lawan_id)
            : permohonanAwal && coa_uang_muka_penyaluran_id
              ? String(coa_uang_muka_penyaluran_id)
              : '',
        pos_anggaran_id: pengeluaran?.pos_anggaran_id ? String(pengeluaran.pos_anggaran_id) : 'kosong',
        aset_id: pengeluaran?.aset_id ? String(pengeluaran.aset_id) : 'kosong',
        jumlah: pengeluaran?.jumlah ?? permohonanAwal?.nominal_disetujui ?? 0,
        catatan: pengeluaran?.catatan ?? '',
        berkas_bukti: null,
    });

    const adalahPenyaluranBantuan = form.data.jenis === 'penyaluran_bantuan';

    const opsiKeyTerpilih = form.data.permohonan_tambahan_dana_id
        ? `tambahan-${form.data.permohonan_tambahan_dana_id}`
        : form.data.permohonan_id
          ? `awal-${form.data.permohonan_id}`
          : '';

    const terapkanPermohonan = (optionKey: string) => {
        const perm = permohonanList.find((p) => p.option_key === optionKey);
        form.setData((prev) => ({
            ...prev,
            permohonan_id: perm ? String(perm.id) : '',
            permohonan_tambahan_dana_id: perm?.permohonan_tambahan_dana_id ? String(perm.permohonan_tambahan_dana_id) : '',
            ...(perm
                ? {
                      jumlah: perm.nominal_disetujui,
                      dana_kelompok_id: perm.dana_kelompok_id ? String(perm.dana_kelompok_id) : prev.dana_kelompok_id,
                      sumber_dana_id: perm.sumber_dana_id ? String(perm.sumber_dana_id) : 'kosong',
                      metode_bayar_id: String(metodeTunai),
                      rekening_id: 'kosong',
                      rekening_tujuan_id: 'kosong',
                      pos_anggaran_id: 'kosong',
                      aset_id: 'kosong',
                      coa_kas_id: default_coa_kas_id ? String(default_coa_kas_id) : prev.coa_kas_id,
                      coa_lawan_id: coa_uang_muka_penyaluran_id ? String(coa_uang_muka_penyaluran_id) : prev.coa_lawan_id,
                      penerima: perm.penerima_default,
                      uraian: perm.uraian_default,
                  }
                : {}),
        }));
    };

    const tanganiPilihJenis = (jenisBaru: string) => {
        if (jenisBaru === 'penyaluran_bantuan') {
            const target =
                permohonanList.find((p) => p.option_key === opsiKeyTerpilih) ?? permohonanList[0];
            form.setData((prev) => ({
                ...prev,
                jenis: jenisBaru,
                metode_bayar_id: String(metodeTunai),
                rekening_id: 'kosong',
                rekening_tujuan_id: 'kosong',
                pos_anggaran_id: 'kosong',
                aset_id: 'kosong',
                coa_kas_id: default_coa_kas_id ? String(default_coa_kas_id) : prev.coa_kas_id,
                coa_lawan_id: coa_uang_muka_penyaluran_id ? String(coa_uang_muka_penyaluran_id) : prev.coa_lawan_id,
                ...(target
                    ? {
                          permohonan_id: String(target.id),
                          permohonan_tambahan_dana_id: target.permohonan_tambahan_dana_id ? String(target.permohonan_tambahan_dana_id) : '',
                          jumlah: target.nominal_disetujui,
                          dana_kelompok_id: target.dana_kelompok_id ? String(target.dana_kelompok_id) : prev.dana_kelompok_id,
                          sumber_dana_id: target.sumber_dana_id ? String(target.sumber_dana_id) : 'kosong',
                          penerima: prev.penerima || target.penerima_default,
                          uraian: prev.uraian || target.uraian_default,
                      }
                    : {}),
            }));

            return;
        }

        form.setData((prev) => ({
            ...prev,
            jenis: jenisBaru,
            permohonan_id: '',
            permohonan_tambahan_dana_id: '',
        }));
    };

    const tanganiPilihRekeningAsal = (val: string) => {
        form.setData('rekening_id', val);
        if (val === 'kosong') {
            if (default_coa_kas_id) {
                form.setData('coa_kas_id', String(default_coa_kas_id));
            }
            return;
        }
        const rek = opsi.rekening.find((r) => String(r.id) === val);
        if (rek?.coa_id) {
            form.setData('coa_kas_id', String(rek.coa_id));
        }
    };

    const tanganiPilihRekeningTujuan = (val: string) => {
        form.setData('rekening_tujuan_id', val);
        const rek = opsi.rekening.find((r) => String(r.id) === val);
        if (rek?.coa_id) {
            form.setData('coa_lawan_id', String(rek.coa_id));
        }
    };

    const kirim = (e: React.FormEvent, langsungFinal = false) => {
        e.preventDefault();
        form.transform((d) => ({
            ...d,
            permohonan_id: d.jenis === 'penyaluran_bantuan' && d.permohonan_id ? Number(d.permohonan_id) : null,
            permohonan_tambahan_dana_id:
                d.jenis === 'penyaluran_bantuan' && d.permohonan_tambahan_dana_id ? Number(d.permohonan_tambahan_dana_id) : null,
            sumber_dana_id: d.sumber_dana_id === 'kosong' ? null : Number(d.sumber_dana_id),
            rekening_id: d.rekening_id === 'kosong' ? null : Number(d.rekening_id),
            rekening_tujuan_id: d.rekening_tujuan_id === 'kosong' ? null : Number(d.rekening_tujuan_id),
            pos_anggaran_id: d.pos_anggaran_id === 'kosong' ? null : Number(d.pos_anggaran_id),
            aset_id: d.aset_id === 'kosong' ? null : Number(d.aset_id),
            dana_kelompok_id: d.dana_kelompok_id ? Number(d.dana_kelompok_id) : null,
            metode_bayar_id: d.metode_bayar_id ? Number(d.metode_bayar_id) : null,
            coa_kas_id: akuntansiAktif && d.coa_kas_id ? Number(d.coa_kas_id) : null,
            coa_lawan_id: akuntansiAktif && d.coa_lawan_id ? Number(d.coa_lawan_id) : null,
            langsung_final: langsungFinal,
        }));

        form.post('/pkp/keuangan/pengeluaran', {
            forceFormData: true,
        });
    };

    return (
        <AppLayout breadcrumbs={breadcrumbs}>
            <Head title={modeEdit ? 'Ubah Draft Pengeluaran Kas' : 'Catat Pengeluaran Kas'} />

            <div className="mx-auto flex w-full max-w-4xl flex-1 flex-col gap-4 p-4 sm:p-6">
                <PageHeader
                    title={modeEdit ? 'Ubah Draft Pengeluaran Kas' : 'Catat Pengeluaran Kas'}
                    description={
                        adalahPenyaluranBantuan
                            ? 'Nominal, sumber dana, dan pembayaran tunai dari Kas Tunai Bendahara dikunci mengikuti ACC Ketua. Saat difinalkan, dana siap direalisasikan pada permohonan.'
                            : 'Transaksi tersimpan sebagai draft terlebih dahulu sebelum diajukan dan disetujui oleh pemeriksa yang berbeda.'
                    }
                    breadcrumbs={breadcrumbs}
                    actions={
                        <Button asChild variant="outline" className="h-9 gap-1.5">
                            <Link href="/pkp/keuangan/pengeluaran">
                                <ArrowLeft className="h-4 w-4" aria-hidden="true" />
                                <span>Kembali</span>
                            </Link>
                        </Button>
                    }
                />

                <form onSubmit={kirim} className="bg-card border-border space-y-5 rounded-2xl border p-5 shadow-xs">
                    <div className="grid gap-4 sm:grid-cols-2">
                        <div className="space-y-1.5">
                            <Label htmlFor="pg-tanggal">Tanggal Transaksi</Label>
                            <Input
                                id="pg-tanggal"
                                type="date"
                                required
                                value={form.data.tanggal}
                                onChange={(e) => form.setData('tanggal', e.target.value)}
                            />
                            {form.errors.tanggal && <p className="text-destructive text-xs">{form.errors.tanggal}</p>}
                        </div>

                        <div className="space-y-1.5">
                            <Label htmlFor="pg-jenis">Jenis Pengeluaran</Label>
                            <Select value={form.data.jenis} onValueChange={tanganiPilihJenis} disabled={modeEdit}>
                                <SelectTrigger id="pg-jenis" className="h-9">
                                    <SelectValue />
                                </SelectTrigger>
                                <SelectContent>
                                    {opsi.jenis.map((j) => (
                                        <SelectItem key={j} value={j}>
                                            {LABEL_JENIS[j] ?? j}
                                        </SelectItem>
                                    ))}
                                </SelectContent>
                            </Select>
                            {form.errors.jenis && <p className="text-destructive text-xs">{form.errors.jenis}</p>}
                        </div>

                        {adalahPenyaluranBantuan && (
                            <div className="space-y-1.5 sm:col-span-2">
                                <Label htmlFor="pg-permohonan">Permohonan Bantuan / Tambahan Dana (ACC Ketua)</Label>
                                {permohonanList.length === 0 ? (
                                    <div className="border-border bg-surface-subtle text-muted-foreground rounded-xl border p-3 text-xs">
                                        Saat ini belum ada permohonan atau tambahan dana yang menunggu penyerahan kas dari Keuangan.
                                    </div>
                                ) : (
                                    <Select
                                        value={opsiKeyTerpilih}
                                        onValueChange={terapkanPermohonan}
                                        disabled={modeEdit}
                                    >
                                        <SelectTrigger id="pg-permohonan" className="h-9">
                                            <SelectValue placeholder="Pilih permohonan bantuan yang sudah di-ACC Ketua..." />
                                        </SelectTrigger>
                                        <SelectContent>
                                            {permohonanList.map((p) => (
                                                <SelectItem key={p.option_key} value={p.option_key}>
                                                    {p.adalah_tambahan ? `[Tambahan Dana Adendum ke-${p.urutan_tambahan}] ` : ''}
                                                    {p.nomor} · {p.mustahik} · {p.program} (Rp {p.nominal_disetujui.toLocaleString('id-ID')})
                                                </SelectItem>
                                            ))}
                                        </SelectContent>
                                    </Select>
                                )}
                                {form.errors.permohonan_id && <p className="text-destructive text-xs">{form.errors.permohonan_id}</p>}
                                {(form.errors as Record<string, string | undefined>).permohonan_tambahan_dana_id && (
                                    <p className="text-destructive text-xs">
                                        {(form.errors as Record<string, string | undefined>).permohonan_tambahan_dana_id}
                                    </p>
                                )}
                            </div>
                        )}

                        <div className="space-y-1.5">
                            <Label htmlFor="pg-penerima">Dibayarkan Kepada / Penerima</Label>
                            <Input
                                id="pg-penerima"
                                required
                                maxLength={160}
                                value={form.data.penerima}
                                onChange={(e) => form.setData('penerima', e.target.value)}
                                placeholder="Nama vendor, pegawai amil, atau rekening tujuan"
                            />
                            {form.errors.penerima && <p className="text-destructive text-xs">{form.errors.penerima}</p>}
                        </div>

                        <div className="space-y-1.5">
                            <Label htmlFor="pg-jumlah">Nominal Pengeluaran (Rp)</Label>
                            <InputRupiah
                                id="pg-jumlah"
                                value={form.data.jumlah}
                                onChange={(v) => form.setData('jumlah', v)}
                                disabled={adalahPenyaluranBantuan}
                            />
                            {adalahPenyaluranBantuan && (
                                <p className="text-muted-foreground text-xs">Nominal dikunci sama persis dengan ACC Ketua.</p>
                            )}
                            {form.errors.jumlah && <p className="text-destructive text-xs">{form.errors.jumlah}</p>}
                        </div>
                    </div>

                    <div className="space-y-1.5">
                        <Label htmlFor="pg-uraian">Uraian / Keperluan Pengeluaran</Label>
                        <textarea
                            id="pg-uraian"
                            required
                            rows={2}
                            value={form.data.uraian}
                            onChange={(e) => form.setData('uraian', e.target.value)}
                            placeholder="Jelaskan keperluan pembelian atau pengeluaran dana secara spesifik"
                            className="border-input bg-card text-foreground placeholder:text-muted-foreground focus-visible:ring-ring flex w-full rounded-md border px-3 py-2 text-sm focus-visible:ring-2 focus-visible:outline-hidden"
                        />
                        {form.errors.uraian && <p className="text-destructive text-xs">{form.errors.uraian}</p>}
                    </div>

                    <div className="grid gap-4 sm:grid-cols-2">
                        <div className="space-y-1.5">
                            <Label htmlFor="pg-kelompok">Kelompok Dana</Label>
                            <Select
                                value={form.data.dana_kelompok_id}
                                onValueChange={(v) => form.setData('dana_kelompok_id', v)}
                                disabled={adalahPenyaluranBantuan}
                            >
                                <SelectTrigger id="pg-kelompok" className="h-9">
                                    <SelectValue placeholder="Pilih kelompok dana" />
                                </SelectTrigger>
                                <SelectContent>
                                    {opsi.dana_kelompok.map((d) => (
                                        <SelectItem key={d.id} value={String(d.id)}>
                                            {d.nama} ({d.kode})
                                        </SelectItem>
                                    ))}
                                </SelectContent>
                            </Select>
                            {form.errors.dana_kelompok_id && <p className="text-destructive text-xs">{form.errors.dana_kelompok_id}</p>}
                        </div>

                        <div className="space-y-1.5">
                            <Label htmlFor="pg-sumber">Sumber Dana {adalahPenyaluranBantuan ? '(Dari Permohonan)' : '(Opsional)'}</Label>
                            <Select
                                value={form.data.sumber_dana_id}
                                onValueChange={(v) => form.setData('sumber_dana_id', v)}
                                disabled={adalahPenyaluranBantuan}
                            >
                                <SelectTrigger id="pg-sumber" className="h-9">
                                    <SelectValue placeholder="Tidak dikhususkan" />
                                </SelectTrigger>
                                <SelectContent>
                                    <SelectItem value="kosong">Tidak dikhususkan</SelectItem>
                                    {opsi.sumber_dana.map((sd) => (
                                        <SelectItem key={sd.id} value={String(sd.id)}>
                                            {sd.kode} - {sd.nama}
                                        </SelectItem>
                                    ))}
                                </SelectContent>
                            </Select>
                        </div>

                        <div className="space-y-1.5">
                            <Label htmlFor="pg-metode">Metode Pembayaran</Label>
                            <Select
                                value={form.data.metode_bayar_id}
                                onValueChange={(v) => form.setData('metode_bayar_id', v)}
                                disabled={adalahPenyaluranBantuan}
                            >
                                <SelectTrigger id="pg-metode" className="h-9">
                                    <SelectValue placeholder="Pilih metode" />
                                </SelectTrigger>
                                <SelectContent>
                                    {opsi.metode_bayar.map((m) => (
                                        <SelectItem key={m.id} value={String(m.id)}>
                                            {m.nama}
                                        </SelectItem>
                                    ))}
                                </SelectContent>
                            </Select>
                        </div>

                        {!adalahPenyaluranBantuan && (
                            <>
                                <div className="space-y-1.5">
                                    <Label htmlFor="pg-rek-asal">Rekening Bank Sumber (Kosongkan untuk Kas Tunai)</Label>
                                    <Select value={form.data.rekening_id} onValueChange={tanganiPilihRekeningAsal}>
                                        <SelectTrigger id="pg-rek-asal" className="h-9">
                                            <SelectValue placeholder="Kas Tunai Bendahara" />
                                        </SelectTrigger>
                                        <SelectContent>
                                            <SelectItem value="kosong">Kas Tunai Bendahara</SelectItem>
                                            {opsi.rekening.map((r) => (
                                                <SelectItem key={r.id} value={String(r.id)}>
                                                    {r.bank} - {r.no_rekening}
                                                </SelectItem>
                                            ))}
                                        </SelectContent>
                                    </Select>
                                </div>

                                {akuntansiAktif && (
                                    <>
                                        <div className="space-y-1.5">
                                            <Label htmlFor="pg-coa-kas">Akun Kas / Bank Keluar</Label>
                                            <Select value={form.data.coa_kas_id} onValueChange={(v) => form.setData('coa_kas_id', v)}>
                                                <SelectTrigger id="pg-coa-kas" className="h-9">
                                                    <SelectValue placeholder="Pilih akun kas atau bank" />
                                                </SelectTrigger>
                                                <SelectContent>
                                                    {opsi.coa_kas.map((c) => (
                                                        <SelectItem key={c.id} value={String(c.id)}>
                                                            {c.kode} - {c.nama}
                                                        </SelectItem>
                                                    ))}
                                                </SelectContent>
                                            </Select>
                                            {form.errors.coa_kas_id && <p className="text-destructive text-xs">{form.errors.coa_kas_id}</p>}
                                        </div>

                                        <div className="space-y-1.5">
                                            <Label htmlFor="pg-coa-lawan">
                                                {form.data.jenis === 'mutasi_kas_bank'
                                                    ? 'Akun Kas / Bank Tujuan'
                                                    : 'Akun Beban / Aset / Penyaluran'}
                                            </Label>
                                            <Select value={form.data.coa_lawan_id} onValueChange={(v) => form.setData('coa_lawan_id', v)}>
                                                <SelectTrigger id="pg-coa-lawan" className="h-9">
                                                    <SelectValue placeholder="Pilih akun lawan transaksi" />
                                                </SelectTrigger>
                                                <SelectContent>
                                                    {opsi.coa_detail.map((c) => (
                                                        <SelectItem key={c.id} value={String(c.id)}>
                                                            {c.kode} - {c.nama}
                                                        </SelectItem>
                                                    ))}
                                                </SelectContent>
                                            </Select>
                                            {form.errors.coa_lawan_id && <p className="text-destructive text-xs">{form.errors.coa_lawan_id}</p>}
                                        </div>
                                    </>
                                )}
                            </>
                        )}
                        {adalahPenyaluranBantuan && (
                            <div className="space-y-1.5">
                                <Label htmlFor="pg-kas-info">Sumber Kas Pengeluaran</Label>
                                <Input id="pg-kas-info" value="Kas Tunai Bendahara" disabled className="h-9" />
                            </div>
                        )}
                    </div>

                    {form.data.jenis === 'mutasi_kas_bank' && (
                        <div className="space-y-1.5">
                            <Label htmlFor="pg-rek-tujuan">Rekening Bank Tujuan Mutasi</Label>
                            <Select value={form.data.rekening_tujuan_id} onValueChange={tanganiPilihRekeningTujuan}>
                                <SelectTrigger id="pg-rek-tujuan" className="h-9">
                                    <SelectValue placeholder="Pilih rekening bank tujuan (atau kosongkan jika ke Kas Tunai)" />
                                </SelectTrigger>
                                <SelectContent>
                                    <SelectItem value="kosong">Kas Tunai Bendahara</SelectItem>
                                    {opsi.rekening.map((r) => (
                                        <SelectItem key={r.id} value={String(r.id)}>
                                            {r.bank} - {r.no_rekening}
                                        </SelectItem>
                                    ))}
                                </SelectContent>
                            </Select>
                            {form.errors.rekening_tujuan_id && <p className="text-destructive text-xs">{form.errors.rekening_tujuan_id}</p>}
                        </div>
                    )}

                    {form.data.jenis !== 'mutasi_kas_bank' && !adalahPenyaluranBantuan && (
                        <div className="grid gap-4 sm:grid-cols-2">
                            <div className="space-y-1.5">
                                <Label htmlFor="pg-pos-rkat">Pos Anggaran Operasional RKAT (L7, Opsional)</Label>
                                <Select value={form.data.pos_anggaran_id} onValueChange={(v) => form.setData('pos_anggaran_id', v)}>
                                    <SelectTrigger id="pg-pos-rkat" className="h-9">
                                        <SelectValue placeholder="Pilih pos RKAT L7 bila relevan" />
                                    </SelectTrigger>
                                    <SelectContent>
                                        <SelectItem value="kosong">Tidak ditautkan ke pos RKAT</SelectItem>
                                        {opsi.pos_anggaran_l7.map((pos) => (
                                            <SelectItem key={pos.id} value={String(pos.id)}>
                                                {pos.kode} - {pos.nama}
                                            </SelectItem>
                                        ))}
                                    </SelectContent>
                                </Select>
                            </div>

                            {form.data.jenis === 'aset' && (
                                <div className="space-y-1.5">
                                    <Label htmlFor="pg-aset">Tautkan Inventaris Aset (Opsional)</Label>
                                    <Select value={form.data.aset_id} onValueChange={(v) => form.setData('aset_id', v)}>
                                        <SelectTrigger id="pg-aset" className="h-9">
                                            <SelectValue placeholder="Pilih aset terkait" />
                                        </SelectTrigger>
                                        <SelectContent>
                                            <SelectItem value="kosong">Belum ditautkan</SelectItem>
                                            {opsi.aset.map((a) => (
                                                <SelectItem key={a.id} value={String(a.id)}>
                                                    {a.nomor_aset} - {a.nama}
                                                </SelectItem>
                                            ))}
                                        </SelectContent>
                                    </Select>
                                </div>
                            )}
                        </div>
                    )}

                    <UnggahBerkas
                        label="Berkas Bukti Nota / Kwitansi Vendor (Opsional)"
                        accept=".pdf,.jpg,.jpeg,.png"
                        maxSizeMb={10}
                        value={form.data.berkas_bukti}
                        onChange={(f) => form.setData('berkas_bukti', f)}
                        error={form.errors.berkas_bukti}
                    />

                    <div className="space-y-1.5">
                        <Label htmlFor="pg-catatan">Catatan Tambahan</Label>
                        <Input
                            id="pg-catatan"
                            value={form.data.catatan}
                            onChange={(e) => form.setData('catatan', e.target.value)}
                            placeholder="Opsional"
                        />
                    </div>

                    <div className="flex flex-wrap justify-end gap-2 pt-2">
                        <Button asChild type="button" variant="outline">
                            <Link href="/pkp/keuangan/pengeluaran">Batal</Link>
                        </Button>
                        <Button
                            type={adalahPenyaluranBantuan ? 'button' : 'submit'}
                            variant={adalahPenyaluranBantuan ? 'outline' : 'default'}
                            className="gap-1.5"
                            disabled={form.processing}
                            onClick={adalahPenyaluranBantuan ? (e) => kirim(e, false) : undefined}
                        >
                            <Save className="h-4 w-4" aria-hidden="true" />
                            <span>{form.processing ? 'Menyimpan...' : modeEdit ? 'Simpan Perubahan' : 'Simpan Draft'}</span>
                        </Button>
                        {adalahPenyaluranBantuan && (
                            <Button
                                type="button"
                                className="gap-1.5"
                                disabled={form.processing || !form.data.permohonan_id}
                                onClick={(e) => kirim(e, true)}
                            >
                                <CheckCircle2 className="h-4 w-4" aria-hidden="true" />
                                <span>{form.processing ? 'Memproses...' : 'Simpan & Finalkan (Serahkan Dana)'}</span>
                            </Button>
                        )}
                    </div>
                </form>
            </div>
        </AppLayout>
    );
}
