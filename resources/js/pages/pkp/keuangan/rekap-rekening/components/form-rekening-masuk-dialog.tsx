import { InputRupiah, UnggahBerkas } from '@/components/app';
import { Button } from '@/components/ui/button';
import { DatePicker } from '@/components/ui/calendar';
import { Checkbox } from '@/components/ui/checkbox';
import { Dialog, DialogContent, DialogDescription, DialogFooter, DialogHeader, DialogTitle } from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';
import { Tabs, TabsContent, TabsList, TabsTrigger } from '@/components/ui/tabs';
import { formatRupiah } from '@/lib/format';
import { router } from '@inertiajs/react';
import { CheckCircle2, Save } from 'lucide-react';
import * as React from 'react';
import { formatIsoLokal, type BaTersediaItem, type KategoriOpsi, type RekeningOpsi, type RekeningTransaksiRow } from '../types';

interface FormRekeningMasukDialogProps {
    open: boolean;
    onOpenChange: (open: boolean) => void;
    rekeningOpsi: RekeningOpsi[];
    baTersedia: BaTersediaItem[];
    kategoriNonBa: KategoriOpsi[];
    transaksiEdit?: RekeningTransaksiRow | null;
}

interface AlokasiPilihan {
    dipilih: boolean;
    nominal: number;
}

export function FormRekeningMasukDialog({
    open,
    onOpenChange,
    rekeningOpsi,
    baTersedia,
    kategoriNonBa,
    transaksiEdit = null,
}: FormRekeningMasukDialogProps) {
    const hariIni = React.useMemo(() => formatIsoLokal(new Date()), []);
    const [sumberMasuk, setSumberMasuk] = React.useState<'berita_acara' | 'non_ba'>('berita_acara');
    const [tanggal, setTanggal] = React.useState<string>(hariIni);
    const [rekeningId, setRekeningId] = React.useState<string>('');
    const [kategoriNonBaKode, setKategoriNonBaKode] = React.useState<string>('bagi_hasil');
    const [nominalNonBa, setNominalNonBa] = React.useState<number>(0);
    const [noReferensi, setNoReferensi] = React.useState<string>('');
    const [keterangan, setKeterangan] = React.useState<string>('');
    const [berkasBukti, setBerkasBukti] = React.useState<File | null>(null);
    const [alokasiMap, setAlokasiMap] = React.useState<Record<number, AlokasiPilihan>>({});
    const [cariBa, setCariBa] = React.useState<string>('');
    const [sedangSimpan, setSedangSimpan] = React.useState(false);
    const [errorPesan, setErrorPesan] = React.useState<string | null>(null);

    // Gabungkan BA tersedia dengan BA yang sudah terikat saat edit draf agar selalu muncul di daftar
    const daftarBaGabungan = React.useMemo(() => {
        const peta = new Map<number, BaTersediaItem>();
        for (const ba of baTersedia) {
            peta.set(ba.id, { ...ba });
        }
        if (transaksiEdit) {
            for (const al of transaksiEdit.alokasi_ba) {
                const ada = peta.get(al.berita_acara_penerimaan_id);
                if (ada) {
                    ada.sisa_belum_disetor += al.nominal_alokasi;
                } else {
                    peta.set(al.berita_acara_penerimaan_id, {
                        id: al.berita_acara_penerimaan_id,
                        nomor: al.nomor,
                        tanggal: '',
                        tanggal_tampil: al.tanggal_tampil,
                        status: al.status_ba,
                        revisi_ke: 0,
                        jumlah_transaksi: 0,
                        total_rupiah: al.total_rupiah_ba,
                        total_tunai: 0,
                        total_transfer: 0,
                        rincian_jenis_dana: [],
                        sudah_final: Math.max(0, al.total_rupiah_ba - al.nominal_alokasi),
                        masih_draft: 0,
                        sisa_belum_disetor: al.nominal_alokasi,
                    });
                }
            }
        }
        return Array.from(peta.values());
    }, [baTersedia, transaksiEdit]);

    React.useEffect(() => {
        if (!open) return;
        setErrorPesan(null);
        setBerkasBukti(null);
        setCariBa('');

        if (transaksiEdit) {
            setSumberMasuk(transaksiEdit.sumber_masuk === 'non_ba' ? 'non_ba' : 'berita_acara');
            setTanggal(transaksiEdit.tanggal);
            setRekeningId(String(transaksiEdit.rekening_bank_id));
            setKategoriNonBaKode(
                transaksiEdit.sumber_masuk === 'non_ba' ? transaksiEdit.kategori : (kategoriNonBa[0]?.kode ?? 'bagi_hasil'),
            );
            setNominalNonBa(transaksiEdit.sumber_masuk === 'non_ba' ? transaksiEdit.nominal : 0);
            setNoReferensi(transaksiEdit.no_referensi ?? '');
            setKeterangan(transaksiEdit.keterangan ?? '');

            const awalMap: Record<number, AlokasiPilihan> = {};
            for (const al of transaksiEdit.alokasi_ba) {
                awalMap[al.berita_acara_penerimaan_id] = {
                    dipilih: true,
                    nominal: al.nominal_alokasi,
                };
            }
            setAlokasiMap(awalMap);
            return;
        }

        setSumberMasuk('berita_acara');
        setTanggal(hariIni);
        setRekeningId(rekeningOpsi[0] ? String(rekeningOpsi[0].id) : '');
        setKategoriNonBaKode(kategoriNonBa[0]?.kode ?? 'bagi_hasil');
        setNominalNonBa(0);
        setNoReferensi('');
        setKeterangan('');
        setAlokasiMap({});
    }, [open, transaksiEdit, hariIni, rekeningOpsi, kategoriNonBa]);

    const daftarBaTersaring = React.useMemo(() => {
        const q = cariBa.trim().toLowerCase();
        if (!q) return daftarBaGabungan;
        return daftarBaGabungan.filter(
            (b) => b.nomor.toLowerCase().includes(q) || b.tanggal_tampil.toLowerCase().includes(q),
        );
    }, [daftarBaGabungan, cariBa]);

    const toggleBa = (ba: BaTersediaItem, centang: boolean) => {
        setAlokasiMap((prev) => ({
            ...prev,
            [ba.id]: {
                dipilih: centang,
                nominal: centang ? (prev[ba.id]?.nominal && prev[ba.id].nominal > 0 ? prev[ba.id].nominal : ba.sisa_belum_disetor) : 0,
            },
        }));
    };

    const ubahNominalBa = (baId: number, nilai: number) => {
        setAlokasiMap((prev) => ({
            ...prev,
            [baId]: {
                dipilih: nilai > 0,
                nominal: nilai,
            },
        }));
    };

    const alokasiTerpilih = React.useMemo(() => {
        return daftarBaGabungan
            .filter((ba) => alokasiMap[ba.id]?.dipilih && (alokasiMap[ba.id]?.nominal ?? 0) > 0)
            .map((ba) => ({
                ba,
                nominal: alokasiMap[ba.id].nominal,
            }));
    }, [daftarBaGabungan, alokasiMap]);

    const totalSetorBa = React.useMemo(() => alokasiTerpilih.reduce((acc, row) => acc + row.nominal, 0), [alokasiTerpilih]);

    const kirim = (langsungFinal: boolean) => {
        if (!rekeningId) {
            setErrorPesan('Pilih rekening bank tujuan terlebih dahulu.');
            return;
        }

        if (sumberMasuk === 'berita_acara') {
            if (alokasiTerpilih.length === 0) {
                setErrorPesan('Pilih minimal satu Berita Acara Pengumpulan untuk dicatat sebagai Rekening Masuk.');
                return;
            }
            const melebihi = alokasiTerpilih.find((item) => item.nominal > item.ba.sisa_belum_disetor);
            if (melebihi) {
                setErrorPesan(
                    `Nominal setor untuk ${melebihi.ba.nomor} melebihi sisa belum disetor (${formatRupiah(melebihi.ba.sisa_belum_disetor)}).`,
                );
                return;
            }
        } else {
            if (nominalNonBa <= 0) {
                setErrorPesan('Nominal Rekening Masuk harus lebih dari Rp 0.');
                return;
            }
            if (!keterangan.trim()) {
                setErrorPesan('Keterangan wajib diisi untuk Rekening Masuk Non-BA.');
                return;
            }
        }

        setSedangSimpan(true);
        setErrorPesan(null);

        const payload: Record<string, unknown> = {
            ...(transaksiEdit ? { id: transaksiEdit.id } : {}),
            tanggal,
            rekening_bank_id: Number(rekeningId),
            sumber_masuk: sumberMasuk,
            no_referensi: noReferensi.trim() || '',
            keterangan: keterangan.trim(),
            langsung_final: langsungFinal ? 1 : 0,
            ...(berkasBukti ? { berkas_bukti: berkasBukti } : {}),
        };

        if (sumberMasuk === 'berita_acara') {
            payload.alokasi_ba = alokasiTerpilih.map((item) => ({
                berita_acara_penerimaan_id: item.ba.id,
                nominal_alokasi: item.nominal,
            }));
        } else {
            payload.kategori = kategoriNonBaKode;
            payload.nominal = nominalNonBa;
        }

        router.post(route('pkp.keuangan.rekap-rekening.masuk'), payload as never, {
            forceFormData: true,
            preserveScroll: true,
            onSuccess: () => onOpenChange(false),
            onError: (errors) => {
                const pertama = Object.values(errors)[0];
                setErrorPesan(typeof pertama === 'string' ? pertama : 'Gagal menyimpan Rekening Masuk. Periksa kembali isian.');
            },
            onFinish: () => setSedangSimpan(false),
        });
    };

    return (
        <Dialog open={open} onOpenChange={onOpenChange}>
            <DialogContent className="max-h-[92vh] overflow-y-auto sm:max-w-3xl">
                <DialogHeader>
                    <DialogTitle>{transaksiEdit ? 'Ubah Draf Rekening Masuk' : 'Catat Rekening Masuk'}</DialogTitle>
                    <DialogDescription>
                        Catat setoran dari Berita Acara Pengumpulan (satu atau beberapa BA sekaligus, penuh atau parsial) maupun penerimaan rekening
                        lainnya.
                    </DialogDescription>
                </DialogHeader>

                <div className="space-y-4">
                    {errorPesan && (
                        <div role="alert" className="bg-danger-soft text-destructive rounded-xl border border-red-200 px-3 py-2 text-xs font-medium">
                            {errorPesan}
                        </div>
                    )}

                    <div className="grid gap-4 sm:grid-cols-2">
                        <div className="space-y-1.5">
                            <Label htmlFor="rm-tanggal">Tanggal Masuk Bank</Label>
                            <DatePicker
                                id="rm-tanggal"
                                required
                                clearable={false}
                                value={tanggal}
                                onChange={(iso) => {
                                    if (iso) setTanggal(iso);
                                }}
                            />
                        </div>

                        <div className="space-y-1.5">
                            <Label htmlFor="rm-rekening">Rekening Bank Tujuan</Label>
                            <Select value={rekeningId} onValueChange={setRekeningId}>
                                <SelectTrigger id="rm-rekening" className="h-9">
                                    <SelectValue placeholder="Pilih rekening bank..." />
                                </SelectTrigger>
                                <SelectContent>
                                    {rekeningOpsi.map((r) => (
                                        <SelectItem key={r.id} value={String(r.id)}>
                                            {r.bank} ({r.no_rekening}) {r.jenis_dana ? `- ${r.jenis_dana}` : ''}
                                        </SelectItem>
                                    ))}
                                </SelectContent>
                            </Select>
                        </div>
                    </div>

                    <Tabs value={sumberMasuk} onValueChange={(v) => setSumberMasuk(v as 'berita_acara' | 'non_ba')}>
                        <TabsList>
                            <TabsTrigger value="berita_acara">Dari Berita Acara Pengumpulan</TabsTrigger>
                            <TabsTrigger value="non_ba">Rekening Masuk Non-BA</TabsTrigger>
                        </TabsList>

                        <TabsContent value="berita_acara" className="space-y-3 pt-3">
                            <div className="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
                                <Label htmlFor="rm-cari-ba" className="text-xs font-medium">
                                    Pilih Berita Acara Final ({daftarBaGabungan.length} tersedia)
                                </Label>
                                <Input
                                    id="rm-cari-ba"
                                    value={cariBa}
                                    onChange={(e) => setCariBa(e.target.value)}
                                    placeholder="Cari nomor atau tanggal BA..."
                                    className="h-8 sm:w-64"
                                />
                            </div>

                            {daftarBaTersaring.length === 0 ? (
                                <div className="border-border bg-surface-subtle rounded-xl border p-5 text-center text-sm">
                                    <p className="text-foreground font-medium">Tidak ada Berita Acara Pengumpulan yang siap disetor.</p>
                                    <p className="text-muted-foreground mt-1 text-xs">
                                        Pastikan Bidang Pengumpulan sudah memfinalkan Berita Acara Harian dan masih memiliki sisa belum disetor.
                                    </p>
                                </div>
                            ) : (
                                <div className="border-border max-h-72 space-y-2 overflow-y-auto rounded-xl border p-2.5">
                                    {daftarBaTersaring.map((ba) => {
                                        const state = alokasiMap[ba.id];
                                        const dipilih = Boolean(state?.dipilih);
                                        const nilaiAlokasi = state?.nominal ?? 0;

                                        return (
                                            <div
                                                key={ba.id}
                                                className="border-border bg-card flex flex-col gap-3 rounded-xl border p-3 sm:flex-row sm:items-center sm:justify-between"
                                            >
                                                <div className="flex items-start gap-2.5">
                                                    <Checkbox
                                                        id={`ba-check-${ba.id}`}
                                                        checked={dipilih}
                                                        onCheckedChange={(checked) => toggleBa(ba, checked === true)}
                                                        className="mt-0.5"
                                                    />
                                                    <div className="space-y-1">
                                                        <label
                                                            htmlFor={`ba-check-${ba.id}`}
                                                            className="text-foreground block cursor-pointer text-sm font-semibold"
                                                        >
                                                            {ba.nomor} ({ba.tanggal_tampil})
                                                        </label>
                                                        <div className="text-muted-foreground flex flex-wrap gap-x-3 gap-y-0.5 text-xs tabular-nums">
                                                            <span>Total BA: {formatRupiah(ba.total_rupiah)}</span>
                                                            <span>Tunai: {formatRupiah(ba.total_tunai)}</span>
                                                            <span>Transfer/QRIS: {formatRupiah(ba.total_transfer)}</span>
                                                            <span className="text-foreground font-medium">
                                                                Sisa: {formatRupiah(ba.sisa_belum_disetor)}
                                                            </span>
                                                        </div>
                                                        {ba.rincian_jenis_dana.length > 0 && (
                                                            <p className="text-muted-foreground text-[11px]">
                                                                Rincian:{' '}
                                                                {ba.rincian_jenis_dana
                                                                    .map((r) => `${r.jenis_dana} ${formatRupiah(r.nominal)}`)
                                                                    .join(', ')}
                                                            </p>
                                                        )}
                                                    </div>
                                                </div>

                                                <div className="flex items-end gap-2 sm:w-64 sm:shrink-0">
                                                    <div className="flex-1">
                                                        <InputRupiah
                                                            id={`ba-nominal-${ba.id}`}
                                                            label="Nominal Setor"
                                                            value={nilaiAlokasi}
                                                            onChange={(val) => ubahNominalBa(ba.id, val)}
                                                        />
                                                    </div>
                                                    <Button
                                                        type="button"
                                                        variant="outline"
                                                        size="sm"
                                                        className="h-9 text-xs"
                                                        onClick={() => ubahNominalBa(ba.id, ba.sisa_belum_disetor)}
                                                    >
                                                        Penuh
                                                    </Button>
                                                </div>
                                            </div>
                                        );
                                    })}
                                </div>
                            )}

                            <div className="bg-surface-subtle border-border flex flex-wrap items-center justify-between gap-2 rounded-xl border px-4 py-2.5 text-sm">
                                <span>
                                    Total Setor ({alokasiTerpilih.length} Berita Acara terpilih)
                                </span>
                                <span className="text-foreground font-semibold tabular-nums">{formatRupiah(totalSetorBa)}</span>
                            </div>
                        </TabsContent>

                        <TabsContent value="non_ba" className="space-y-4 pt-3">
                            <div className="grid gap-4 sm:grid-cols-2">
                                <div className="space-y-1.5">
                                    <Label htmlFor="rm-kategori-non-ba">Kategori Rekening Masuk</Label>
                                    <Select value={kategoriNonBaKode} onValueChange={setKategoriNonBaKode}>
                                        <SelectTrigger id="rm-kategori-non-ba" className="h-9">
                                            <SelectValue />
                                        </SelectTrigger>
                                        <SelectContent>
                                            {kategoriNonBa.map((k) => (
                                                <SelectItem key={k.kode} value={k.kode}>
                                                    {k.nama}
                                                </SelectItem>
                                            ))}
                                        </SelectContent>
                                    </Select>
                                </div>

                                <InputRupiah
                                    id="rm-nominal-non-ba"
                                    label="Nominal Masuk"
                                    required
                                    tampilkanTerbilang
                                    value={nominalNonBa}
                                    onChange={setNominalNonBa}
                                />
                            </div>
                        </TabsContent>
                    </Tabs>

                    <div className="grid gap-4 sm:grid-cols-2">
                        <div className="space-y-1.5">
                            <Label htmlFor="rm-no-ref">Nomor Referensi / Slip Setor (opsional)</Label>
                            <Input
                                id="rm-no-ref"
                                value={noReferensi}
                                onChange={(e) => setNoReferensi(e.target.value)}
                                placeholder="Nomor bukti setor / transfer bank"
                                className="h-9"
                            />
                        </div>

                        <div className="space-y-1.5">
                            <Label htmlFor="rm-keterangan">
                                Keterangan {sumberMasuk === 'berita_acara' ? '(opsional, otomatis dari BA bila kosong)' : '(wajib)'}
                            </Label>
                            <Input
                                id="rm-keterangan"
                                value={keterangan}
                                onChange={(e) => setKeterangan(e.target.value)}
                                placeholder={
                                    sumberMasuk === 'berita_acara'
                                        ? 'Contoh: Setor tunai penerimaan ZIS harian ke BJB Syariah'
                                        : 'Contoh: Bagi hasil rekening bulan Desember 2026'
                                }
                                className="h-9"
                            />
                        </div>
                    </div>

                    <UnggahBerkas
                        id="rm-berkas-bukti"
                        label={
                            transaksiEdit?.berkas_bukti
                                ? `Unggah Pengganti Slip Setor (saat ini: ${transaksiEdit.berkas_bukti.nama_asli})`
                                : 'Lampiran Slip Setor / Bukti Bank (opsional)'
                        }
                        value={berkasBukti}
                        onChange={setBerkasBukti}
                    />
                </div>

                <DialogFooter className="gap-2 pt-2">
                    <Button type="button" variant="outline" className="h-9" onClick={() => onOpenChange(false)}>
                        Batal
                    </Button>
                    <Button
                        type="button"
                        variant="outline"
                        disabled={sedangSimpan}
                        className="h-9 gap-1.5"
                        onClick={() => kirim(false)}
                    >
                        <Save className="h-4 w-4" aria-hidden="true" />
                        <span>{sedangSimpan ? 'Menyimpan...' : 'Simpan Draf'}</span>
                    </Button>
                    <Button type="button" disabled={sedangSimpan} className="h-9 gap-1.5" onClick={() => kirim(true)}>
                        <CheckCircle2 className="h-4 w-4" aria-hidden="true" />
                        <span>{sedangSimpan ? 'Memproses...' : 'Simpan & Finalkan'}</span>
                    </Button>
                </DialogFooter>
            </DialogContent>
        </Dialog>
    );
}
