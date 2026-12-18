import { InputRupiah, UnggahBerkas } from '@/components/app';
import { Button } from '@/components/ui/button';
import { DatePicker } from '@/components/ui/calendar';
import { Dialog, DialogContent, DialogDescription, DialogFooter, DialogHeader, DialogTitle } from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';
import { formatRupiah } from '@/lib/format';
import { router } from '@inertiajs/react';
import { AlertTriangle, CheckCircle2, Plus, Save, Trash2 } from 'lucide-react';
import * as React from 'react';
import { formatIsoLokal, type KategoriOpsi, type RekeningOpsi, type RekeningTransaksiRow, type RingkasanBankRow } from '../types';

interface BarisKeluarForm {
    tanggal: string;
    rekening_bank_id: string;
    kategori: string;
    rekening_tujuan_id: string;
    nominal: number;
    no_referensi: string;
    keterangan: string;
}

interface FormRekeningKeluarDialogProps {
    open: boolean;
    onOpenChange: (open: boolean) => void;
    rekeningOpsi: RekeningOpsi[];
    daftarBankRingkasan: RingkasanBankRow[];
    kategoriKeluar: KategoriOpsi[];
    transaksiEdit?: RekeningTransaksiRow | null;
}

export function FormRekeningKeluarDialog({
    open,
    onOpenChange,
    rekeningOpsi,
    daftarBankRingkasan,
    kategoriKeluar,
    transaksiEdit = null,
}: FormRekeningKeluarDialogProps) {
    const hariIni = React.useMemo(() => formatIsoLokal(new Date()), []);
    const buatBarisKosong = React.useCallback(
        (): BarisKeluarForm => ({
            tanggal: hariIni,
            rekening_bank_id: rekeningOpsi[0] ? String(rekeningOpsi[0].id) : '',
            kategori: kategoriKeluar[0]?.kode ?? 'penyaluran',
            rekening_tujuan_id: '',
            nominal: 0,
            no_referensi: '',
            keterangan: '',
        }),
        [hariIni, rekeningOpsi, kategoriKeluar],
    );

    const [barisList, setBarisList] = React.useState<BarisKeluarForm[]>([]);
    const [berkasBukti, setBerkasBukti] = React.useState<File | null>(null);
    const [sedangSimpan, setSedangSimpan] = React.useState(false);
    const [errorPesan, setErrorPesan] = React.useState<string | null>(null);

    React.useEffect(() => {
        if (!open) return;
        setErrorPesan(null);
        setBerkasBukti(null);

        if (transaksiEdit) {
            setBarisList([
                {
                    tanggal: transaksiEdit.tanggal,
                    rekening_bank_id: String(transaksiEdit.rekening_bank_id),
                    kategori: transaksiEdit.kategori,
                    rekening_tujuan_id: transaksiEdit.pasangan_bank_id ? String(transaksiEdit.pasangan_bank_id) : '',
                    nominal: transaksiEdit.nominal,
                    no_referensi: transaksiEdit.no_referensi ?? '',
                    keterangan: transaksiEdit.keterangan,
                },
            ]);
            return;
        }

        setBarisList([buatBarisKosong()]);
    }, [open, transaksiEdit, buatBarisKosong]);

    const perbaruiBaris = (idx: number, patch: Partial<BarisKeluarForm>) => {
        setBarisList((prev) => prev.map((b, i) => (i === idx ? { ...b, ...patch } : b)));
    };

    const totalKeluar = React.useMemo(() => barisList.reduce((acc, b) => acc + (b.nominal || 0), 0), [barisList]);

    // Pratinjau peringatan jika estimasi keluar melebihi saldo akhir bank saat ini (hanya peringatan, tidak memblokir)
    const peringatanSaldo = React.useMemo(() => {
        const keluarPerBank = new Map<number, number>();
        for (const b of barisList) {
            const id = Number(b.rekening_bank_id);
            if (!id || !b.nominal) continue;
            keluarPerBank.set(id, (keluarPerBank.get(id) ?? 0) + b.nominal);
        }

        const pesan: string[] = [];
        keluarPerBank.forEach((nominalKeluar, bankId) => {
            const info = daftarBankRingkasan.find((r) => r.rekening_bank_id === bankId);
            if (info && info.saldo_akhir - nominalKeluar < 0) {
                pesan.push(
                    `Perkiraan saldo ${info.bank} (${info.no_rekening}) setelah transaksi ini menjadi minus (${formatRupiah(
                        Math.abs(info.saldo_akhir - nominalKeluar),
                    )}). Simpan dan finalisasi tetap dapat dilakukan.`,
                );
            }
        });
        return pesan;
    }, [barisList, daftarBankRingkasan]);

    const kirim = (langsungFinal: boolean) => {
        for (let i = 0; i < barisList.length; i += 1) {
            const b = barisList[i];
            if (!b.rekening_bank_id) {
                setErrorPesan(`Baris ${i + 1}: Rekening bank asal wajib dipilih.`);
                return;
            }
            if (!b.nominal || b.nominal <= 0) {
                setErrorPesan(`Baris ${i + 1}: Nominal keluar harus lebih dari Rp 0.`);
                return;
            }
            if (!b.keterangan.trim()) {
                setErrorPesan(`Baris ${i + 1}: Keterangan transaksi wajib diisi.`);
                return;
            }
            if (b.kategori === 'pindah_buku_keluar') {
                if (!b.rekening_tujuan_id) {
                    setErrorPesan(`Baris ${i + 1}: Rekening tujuan wajib dipilih untuk Pindah Buku Antar-Bank.`);
                    return;
                }
                if (b.rekening_tujuan_id === b.rekening_bank_id) {
                    setErrorPesan(`Baris ${i + 1}: Rekening tujuan tidak boleh sama dengan rekening asal.`);
                    return;
                }
            }
        }

        setSedangSimpan(true);
        setErrorPesan(null);

        const payload: Record<string, unknown> = transaksiEdit
            ? {
                  id: transaksiEdit.id,
                  tanggal: barisList[0].tanggal,
                  rekening_bank_id: Number(barisList[0].rekening_bank_id),
                  kategori: barisList[0].kategori,
                  rekening_tujuan_id: barisList[0].kategori === 'pindah_buku_keluar' ? Number(barisList[0].rekening_tujuan_id) : null,
                  nominal: barisList[0].nominal,
                  no_referensi: barisList[0].no_referensi.trim() || '',
                  keterangan: barisList[0].keterangan.trim(),
                  langsung_final: langsungFinal ? 1 : 0,
                  ...(berkasBukti ? { berkas_bukti: berkasBukti } : {}),
              }
            : {
                  items: barisList.map((b) => ({
                      tanggal: b.tanggal,
                      rekening_bank_id: Number(b.rekening_bank_id),
                      kategori: b.kategori,
                      rekening_tujuan_id: b.kategori === 'pindah_buku_keluar' ? Number(b.rekening_tujuan_id) : null,
                      nominal: b.nominal,
                      no_referensi: b.no_referensi.trim() || '',
                      keterangan: b.keterangan.trim(),
                  })),
                  langsung_final: langsungFinal ? 1 : 0,
                  ...(berkasBukti ? { berkas_bukti: berkasBukti } : {}),
              };

        router.post(route('pkp.keuangan.rekap-rekening.keluar'), payload as never, {
            forceFormData: true,
            preserveScroll: true,
            onSuccess: () => onOpenChange(false),
            onError: (errors) => {
                const pertama = Object.values(errors)[0];
                setErrorPesan(typeof pertama === 'string' ? pertama : 'Gagal menyimpan Rekening Keluar. Periksa kembali isian.');
            },
            onFinish: () => setSedangSimpan(false),
        });
    };

    return (
        <Dialog open={open} onOpenChange={onOpenChange}>
            <DialogContent className="max-h-[92vh] overflow-y-auto sm:max-w-4xl">
                <DialogHeader>
                    <DialogTitle>{transaksiEdit ? 'Ubah Draf Rekening Keluar' : 'Catat Rekening Keluar (Rekening Koran)'}</DialogTitle>
                    <DialogDescription>
                        Catat satu atau beberapa transaksi keluar sekaligus sesuai mutasi debit rekening koran. Untuk Pindah Buku Antar-Bank, transaksi
                        masuk di rekening tujuan dibuat otomatis.
                    </DialogDescription>
                </DialogHeader>

                <div className="space-y-4">
                    {errorPesan && (
                        <div role="alert" className="bg-danger-soft text-destructive rounded-xl border border-red-200 px-3 py-2 text-xs font-medium">
                            {errorPesan}
                        </div>
                    )}

                    {peringatanSaldo.length > 0 && (
                        <div className="border-amber-200 bg-amber-50 text-amber-900 flex items-start gap-2.5 rounded-xl border px-3 py-2.5 text-xs">
                            <AlertTriangle className="mt-0.5 h-4 w-4 shrink-0 text-amber-700" aria-hidden="true" />
                            <div className="space-y-1">
                                {peringatanSaldo.map((p, idx) => (
                                    <p key={idx}>{p}</p>
                                ))}
                            </div>
                        </div>
                    )}

                    <div className="space-y-3">
                        {barisList.map((baris, idx) => (
                            <div key={idx} className="border-border bg-surface-subtle space-y-3 rounded-xl border p-3.5">
                                <div className="flex items-center justify-between gap-2">
                                    <span className="text-foreground text-xs font-semibold">Baris Transaksi {idx + 1}</span>
                                    {!transaksiEdit && barisList.length > 1 && (
                                        <Button
                                            type="button"
                                            variant="ghost"
                                            size="sm"
                                            aria-label={`Hapus baris ${idx + 1}`}
                                            className="text-destructive h-8 gap-1 px-2 text-xs"
                                            onClick={() => setBarisList((prev) => prev.filter((_, i) => i !== idx))}
                                        >
                                            <Trash2 className="h-3.5 w-3.5" aria-hidden="true" />
                                            <span>Hapus</span>
                                        </Button>
                                    )}
                                </div>

                                <div className="grid gap-3 sm:grid-cols-3">
                                    <div className="space-y-1.5">
                                        <Label htmlFor={`rk-tgl-${idx}`} className="text-xs">
                                            Tanggal Keluar
                                        </Label>
                                        <DatePicker
                                            id={`rk-tgl-${idx}`}
                                            required
                                            clearable={false}
                                            value={baris.tanggal}
                                            onChange={(iso) => {
                                                if (iso) perbaruiBaris(idx, { tanggal: iso });
                                            }}
                                        />
                                    </div>

                                    <div className="space-y-1.5">
                                        <Label htmlFor={`rk-bank-${idx}`} className="text-xs">
                                            Rekening Bank Asal
                                        </Label>
                                        <Select
                                            value={baris.rekening_bank_id}
                                            onValueChange={(v) => perbaruiBaris(idx, { rekening_bank_id: v })}
                                        >
                                            <SelectTrigger id={`rk-bank-${idx}`} className="h-9">
                                                <SelectValue placeholder="Pilih bank..." />
                                            </SelectTrigger>
                                            <SelectContent>
                                                {rekeningOpsi.map((r) => (
                                                    <SelectItem key={r.id} value={String(r.id)}>
                                                        {r.bank} ({r.no_rekening})
                                                    </SelectItem>
                                                ))}
                                            </SelectContent>
                                        </Select>
                                    </div>

                                    <div className="space-y-1.5">
                                        <Label htmlFor={`rk-kat-${idx}`} className="text-xs">
                                            Kategori Keluar
                                        </Label>
                                        <Select
                                            value={baris.kategori}
                                            onValueChange={(v) =>
                                                perbaruiBaris(idx, {
                                                    kategori: v,
                                                    rekening_tujuan_id: v === 'pindah_buku_keluar' ? baris.rekening_tujuan_id : '',
                                                })
                                            }
                                        >
                                            <SelectTrigger id={`rk-kat-${idx}`} className="h-9">
                                                <SelectValue />
                                            </SelectTrigger>
                                            <SelectContent>
                                                {kategoriKeluar.map((k) => (
                                                    <SelectItem key={k.kode} value={k.kode}>
                                                        {k.nama}
                                                    </SelectItem>
                                                ))}
                                            </SelectContent>
                                        </Select>
                                    </div>
                                </div>

                                <div className="grid gap-3 sm:grid-cols-3">
                                    <InputRupiah
                                        id={`rk-nom-${idx}`}
                                        label="Nominal Keluar"
                                        required
                                        value={baris.nominal}
                                        onChange={(val) => perbaruiBaris(idx, { nominal: val })}
                                    />

                                    {baris.kategori === 'pindah_buku_keluar' ? (
                                        <div className="space-y-1.5">
                                            <Label htmlFor={`rk-tujuan-${idx}`} className="text-xs">
                                                Rekening Bank Tujuan
                                            </Label>
                                            <Select
                                                value={baris.rekening_tujuan_id}
                                                onValueChange={(v) => perbaruiBaris(idx, { rekening_tujuan_id: v })}
                                            >
                                                <SelectTrigger id={`rk-tujuan-${idx}`} className="h-9">
                                                    <SelectValue placeholder="Pilih rekening tujuan..." />
                                                </SelectTrigger>
                                                <SelectContent>
                                                    {rekeningOpsi
                                                        .filter((r) => String(r.id) !== baris.rekening_bank_id)
                                                        .map((r) => (
                                                            <SelectItem key={r.id} value={String(r.id)}>
                                                                {r.bank} ({r.no_rekening})
                                                            </SelectItem>
                                                        ))}
                                                </SelectContent>
                                            </Select>
                                        </div>
                                    ) : (
                                        <div className="space-y-1.5">
                                            <Label htmlFor={`rk-ref-${idx}`} className="text-xs">
                                                No. Referensi Rekening Koran (opsional)
                                            </Label>
                                            <Input
                                                id={`rk-ref-${idx}`}
                                                value={baris.no_referensi}
                                                onChange={(e) => perbaruiBaris(idx, { no_referensi: e.target.value })}
                                                placeholder="Nomor referensi / arsip bank"
                                                className="h-9"
                                            />
                                        </div>
                                    )}

                                    <div className="space-y-1.5">
                                        <Label htmlFor={`rk-ket-${idx}`} className="text-xs">
                                            Uraian / Keterangan
                                        </Label>
                                        <Input
                                            id={`rk-ket-${idx}`}
                                            required
                                            value={baris.keterangan}
                                            onChange={(e) => perbaruiBaris(idx, { keterangan: e.target.value })}
                                            placeholder="Contoh: Biaya admin bulanan atau transfer penyaluran"
                                            className="h-9"
                                        />
                                    </div>
                                </div>
                            </div>
                        ))}
                    </div>

                    {!transaksiEdit && (
                        <div className="flex flex-wrap items-center justify-between gap-2">
                            <Button
                                type="button"
                                variant="outline"
                                size="sm"
                                className="h-9 gap-1.5"
                                onClick={() => {
                                    const terakhir = barisList[barisList.length - 1];
                                    setBarisList((prev) => [
                                        ...prev,
                                        {
                                            ...buatBarisKosong(),
                                            tanggal: terakhir?.tanggal ?? hariIni,
                                            rekening_bank_id: terakhir?.rekening_bank_id ?? (rekeningOpsi[0] ? String(rekeningOpsi[0].id) : ''),
                                        },
                                    ]);
                                }}
                            >
                                <Plus className="h-4 w-4" aria-hidden="true" />
                                <span>Tambah Baris Rekening Koran</span>
                            </Button>

                            <div className="text-sm">
                                Total ({barisList.length} baris):{' '}
                                <span className="font-semibold tabular-nums">{formatRupiah(totalKeluar)}</span>
                            </div>
                        </div>
                    )}

                    <UnggahBerkas
                        id="rk-berkas-bukti"
                        label={
                            transaksiEdit?.berkas_bukti
                                ? `Unggah Pengganti Rekening Koran (saat ini: ${transaksiEdit.berkas_bukti.nama_asli})`
                                : 'Lampiran Rekening Koran / Bukti Keluar (opsional)'
                        }
                        value={berkasBukti}
                        onChange={setBerkasBukti}
                    />
                </div>

                <DialogFooter className="gap-2 pt-2">
                    <Button type="button" variant="outline" className="h-9" onClick={() => onOpenChange(false)}>
                        Batal
                    </Button>
                    <Button type="button" variant="outline" disabled={sedangSimpan} className="h-9 gap-1.5" onClick={() => kirim(false)}>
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
