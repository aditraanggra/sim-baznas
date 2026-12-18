import { InputRupiah } from '@/components/app';
import { Button } from '@/components/ui/button';
import { DatePicker } from '@/components/ui/calendar';
import { Dialog, DialogContent, DialogDescription, DialogFooter, DialogHeader, DialogTitle } from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';
import { router } from '@inertiajs/react';
import * as React from 'react';
import { formatIsoLokal, type RingkasanBankRow } from '../types';

interface SaldoAwalDialogProps {
    open: boolean;
    onOpenChange: (open: boolean) => void;
    daftarBank: RingkasanBankRow[];
    bankAwal?: RingkasanBankRow | null;
}

export function SaldoAwalDialog({ open, onOpenChange, daftarBank, bankAwal = null }: SaldoAwalDialogProps) {
    const hariIni = React.useMemo(() => formatIsoLokal(new Date()), []);
    const [rekeningId, setRekeningId] = React.useState<string>('');
    const [tanggalMulai, setTanggalMulai] = React.useState<string>(hariIni);
    const [saldoAwal, setSaldoAwal] = React.useState<number>(0);
    const [catatan, setCatatan] = React.useState<string>('');
    const [sedangSimpan, setSedangSimpan] = React.useState(false);
    const [errorPesan, setErrorPesan] = React.useState<string | null>(null);

    const muatNilaiBank = React.useCallback(
        (target: RingkasanBankRow | undefined) => {
            if (!target) return;
            setRekeningId(String(target.rekening_bank_id));
            setTanggalMulai(target.tanggal_mulai ?? hariIni);
            setSaldoAwal(target.saldo_awal_cutoff ?? 0);
            setCatatan(target.catatan_saldo_awal ?? '');
            setErrorPesan(null);
        },
        [hariIni],
    );

    React.useEffect(() => {
        if (!open) return;
        const pilihan = bankAwal ?? daftarBank[0];
        muatNilaiBank(pilihan);
    }, [open, bankAwal, daftarBank, muatNilaiBank]);

    const gantiRekening = (val: string) => {
        setRekeningId(val);
        const ditemukan = daftarBank.find((b) => String(b.rekening_bank_id) === val);
        if (ditemukan) {
            setTanggalMulai(ditemukan.tanggal_mulai ?? hariIni);
            setSaldoAwal(ditemukan.saldo_awal_cutoff ?? 0);
            setCatatan(ditemukan.catatan_saldo_awal ?? '');
            setErrorPesan(null);
        }
    };

    const kirim = (e: React.FormEvent) => {
        e.preventDefault();
        if (!rekeningId) {
            setErrorPesan('Pilih rekening bank terlebih dahulu.');
            return;
        }
        setSedangSimpan(true);
        setErrorPesan(null);

        router.post(
            route('pkp.keuangan.rekap-rekening.saldo-awal'),
            {
                rekening_bank_id: Number(rekeningId),
                tanggal_mulai: tanggalMulai,
                saldo_awal: saldoAwal,
                catatan: catatan.trim() || null,
            },
            {
                preserveScroll: true,
                onSuccess: () => onOpenChange(false),
                onError: (errors) => {
                    const pertama = Object.values(errors)[0];
                    setErrorPesan(typeof pertama === 'string' ? pertama : 'Periksa kembali isian saldo awal rekening.');
                },
                onFinish: () => setSedangSimpan(false),
            },
        );
    };

    return (
        <Dialog open={open} onOpenChange={onOpenChange}>
            <DialogContent className="sm:max-w-lg">
                <DialogHeader>
                    <DialogTitle>Atur Saldo Awal Rekening Bank</DialogTitle>
                    <DialogDescription>
                        Tetapkan saldo awal dan tanggal mulai (cut-off) untuk masing-masing rekening. Periode berikutnya akan meneruskan saldo akhir
                        secara otomatis.
                    </DialogDescription>
                </DialogHeader>

                <form onSubmit={kirim} className="space-y-4">
                    {errorPesan && (
                        <div role="alert" className="bg-danger-soft text-destructive rounded-xl border border-red-200 px-3 py-2 text-xs font-medium">
                            {errorPesan}
                        </div>
                    )}

                    <div className="space-y-1.5">
                        <Label htmlFor="sa-rekening-bank">Rekening Bank</Label>
                        <Select value={rekeningId} onValueChange={gantiRekening}>
                            <SelectTrigger id="sa-rekening-bank" className="h-9">
                                <SelectValue placeholder="Pilih rekening bank..." />
                            </SelectTrigger>
                            <SelectContent>
                                {daftarBank.map((b) => (
                                    <SelectItem key={b.rekening_bank_id} value={String(b.rekening_bank_id)}>
                                        {b.bank} ({b.no_rekening}) {b.jenis_dana ? `- ${b.jenis_dana}` : ''}
                                    </SelectItem>
                                ))}
                            </SelectContent>
                        </Select>
                    </div>

                    <div className="grid gap-4 sm:grid-cols-2">
                        <div className="space-y-1.5">
                            <Label htmlFor="sa-tanggal-mulai">Tanggal Mulai (Cut-off)</Label>
                            <DatePicker
                                id="sa-tanggal-mulai"
                                required
                                clearable={false}
                                value={tanggalMulai}
                                onChange={(iso) => {
                                    if (iso) setTanggalMulai(iso);
                                }}
                            />
                        </div>

                        <InputRupiah
                            id="sa-nominal"
                            label="Saldo Awal"
                            allowNegative
                            required
                            value={saldoAwal}
                            onChange={setSaldoAwal}
                        />
                    </div>

                    <div className="space-y-1.5">
                        <Label htmlFor="sa-catatan">Catatan (opsional)</Label>
                        <Input
                            id="sa-catatan"
                            value={catatan}
                            onChange={(e) => setCatatan(e.target.value)}
                            placeholder="Contoh: Saldo rekening koran per 1 Desember 2026"
                            className="h-9"
                        />
                    </div>

                    <DialogFooter className="gap-2 pt-2">
                        <Button type="button" variant="outline" className="h-9" onClick={() => onOpenChange(false)}>
                            Batal
                        </Button>
                        <Button type="submit" disabled={sedangSimpan || !rekeningId} className="h-9">
                            {sedangSimpan ? 'Menyimpan...' : 'Simpan Saldo Awal'}
                        </Button>
                    </DialogFooter>
                </form>
            </DialogContent>
        </Dialog>
    );
}
