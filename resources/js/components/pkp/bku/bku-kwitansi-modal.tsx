import { Button } from '@/components/ui/button';
import { Dialog, DialogContent, DialogHeader, DialogTitle } from '@/components/ui/dialog';
import { Printer } from 'lucide-react';
import * as React from 'react';

export interface KwitansiHalaman {
    label: string;
    penerima: string;
    kredit_fmt: string;
    terbilang: string;
    untuk: string;
    tanggal_indo: string;
}

export interface KwitansiData {
    id: number;
    tanggal: string;
    tanggal_indo: string;
    penerima: string;
    kredit_fmt: string;
    terbilang: string;
    keterangan_format: string;
    petugas: string;
    halaman: KwitansiHalaman[];
}

interface BkuKwitansiModalProps {
    data: KwitansiData | null;
    onClose: () => void;
}

export function BkuKwitansiModal({ data, onClose }: BkuKwitansiModalProps) {
    const [tabIdx, setTabIdx] = React.useState(0);

    React.useEffect(() => {
        setTabIdx(0);
    }, [data?.id]);

    const halaman = data?.halaman ?? [];
    const aktif = halaman[tabIdx] ?? halaman[0];

    const bukaCetak = () => {
        if (!data) return;
        window.open(`/pkp/keuangan/kredit/kwitansi?ids=${data.id}`, '_blank', 'width=1000,height=650');
    };

    return (
        <Dialog open={Boolean(data)} onOpenChange={(open) => !open && onClose()}>
            <DialogContent className="max-h-[94vh] overflow-y-auto sm:max-w-[740px]">
                <DialogHeader>
                    <div className="flex flex-wrap items-center justify-between gap-2 pr-6">
                        <DialogTitle>Pratinjau Kwitansi</DialogTitle>
                        <Button type="button" size="sm" className="h-9 gap-1.5" onClick={bukaCetak}>
                            <Printer className="h-4 w-4" aria-hidden="true" />
                            <span>Cetak Kwitansi</span>
                        </Button>
                    </div>
                </DialogHeader>

                {halaman.length > 1 && (
                    <div className="flex flex-wrap gap-1.5" role="tablist" aria-label="Halaman kwitansi perjalanan dinas">
                        {halaman.map((h, i) => (
                            <Button
                                key={`${h.label}-${i}`}
                                type="button"
                                role="tab"
                                aria-selected={i === tabIdx}
                                size="sm"
                                variant={i === tabIdx ? 'default' : 'outline'}
                                className="h-8 rounded-full px-3 text-xs"
                                onClick={() => setTabIdx(i)}
                            >
                                {h.label}
                            </Button>
                        ))}
                    </div>
                )}

                {aktif && data && (
                    <div className="overflow-x-auto">
                        <div
                            className="min-w-[620px] overflow-hidden rounded border-2 border-[#222] bg-white text-[#111]"
                            style={{ fontFamily: "'Times New Roman', Times, serif" }}
                        >
                            <div className="flex items-center justify-between gap-3 border-b-[1.5px] border-[#333] px-5 py-3">
                                <div className="flex items-center gap-3">
                                    <img
                                        src="/images/logo-baznas-cianjur.png"
                                        alt="Logo BAZNAS"
                                        width={58}
                                        height={58}
                                        className="h-[58px] w-[58px] object-contain"
                                    />
                                    <div className="text-[11px] leading-snug">
                                        <strong className="block text-[13px]">BAZNAS</strong>
                                        Badan Amil Zakat Nasional
                                        <br />
                                        Kabupaten Cianjur
                                    </div>
                                </div>
                                <div className="flex-1 text-center">
                                    <div
                                        className="text-[28px] font-black tracking-[4px] text-[#1a56db]"
                                        style={{ fontFamily: 'Arial, sans-serif' }}
                                    >
                                        KWITANSI
                                    </div>
                                </div>
                                <div className="flex min-w-[155px] items-center gap-1.5 border-[1.5px] border-[#333] px-3 py-1.5 text-[13px]">
                                    <span className="font-bold whitespace-nowrap">NO/KEU :</span>
                                    <span>&nbsp;</span>
                                </div>
                            </div>

                            <div className="space-y-2.5 px-5 py-4 text-[13.5px]">
                                <div className="flex items-start">
                                    <div className="w-[155px] shrink-0">
                                        <div className="text-[14px] font-bold">Dibayarkan Kepada</div>
                                        <div className="text-[11px] text-[#444] italic underline">paid to</div>
                                    </div>
                                    <div className="w-4 shrink-0 text-center font-bold">:</div>
                                    <div className="min-h-[22px] flex-1 border-b border-dashed border-[#555] pb-0.5">{aktif.penerima}</div>
                                </div>

                                <div className="flex items-start">
                                    <div className="w-[155px] shrink-0">
                                        <div className="text-[14px] font-bold">Jumlah</div>
                                        <div className="text-[11px] text-[#444] italic underline">amount</div>
                                    </div>
                                    <div className="w-4 shrink-0 text-center font-bold">:</div>
                                    <div className="flex-1 rounded-xs bg-[#e5e7eb] px-2.5 py-1 text-center font-bold italic">
                                        {aktif.terbilang}
                                    </div>
                                </div>

                                <div className="flex items-start">
                                    <div className="w-[155px] shrink-0">
                                        <div className="text-[14px] font-bold">Untuk Pembayaran</div>
                                        <div className="text-[11px] text-[#444] italic underline">payment for</div>
                                    </div>
                                    <div className="w-4 shrink-0 text-center font-bold">:</div>
                                    <div className="min-h-[22px] flex-1 border-b border-dashed border-[#555] pb-0.5 leading-relaxed">
                                        {aktif.untuk}
                                    </div>
                                </div>
                            </div>

                            <div className="flex items-end justify-between border-t border-[#ddd] px-5 pt-3 pb-4">
                                <div>
                                    <div className="flex items-center gap-2 text-[14px]">
                                        <span className="text-[15px] font-bold italic">Rp</span>
                                        <div className="min-w-[130px] border border-[#555] bg-[#e5e7eb] px-4 py-1 text-center font-bold">
                                            {aktif.kredit_fmt}
                                        </div>
                                    </div>
                                    <div className="mt-2 text-[10.5px] leading-snug">
                                        <strong>BADAN AMIL ZAKAT NASIONAL</strong>
                                        <br />
                                        <strong>Kabupaten Cianjur</strong>
                                        <br />
                                        Jl. Raya Bandung Sadewata no. 108B Cianjur
                                        <br />
                                        Telp. 0263264847
                                    </div>
                                </div>

                                <div>
                                    <div className="mb-1.5 text-right text-[12.5px]">Cianjur, {aktif.tanggal_indo}</div>
                                    <div className="flex gap-10 text-center text-[12px]">
                                        <div className="flex min-w-[110px] flex-col items-center">
                                            <div className="mb-1 h-11 w-full border-b-[1.5px] border-[#333]" />
                                            <div className="text-[12.5px] font-bold">{aktif.penerima}</div>
                                            <div className="text-[11px] font-bold text-[#1a56db]">Penerima</div>
                                        </div>
                                        <div className="flex min-w-[110px] flex-col items-center">
                                            <div className="mb-1 h-11 w-full border-b-[1.5px] border-[#333]" />
                                            <div className="text-[12.5px] font-bold">{data.petugas}</div>
                                            <div className="text-[11px] font-bold text-[#1a56db]">Petugas</div>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <div className="border-t border-[#ccc] bg-[#f3f4f6] px-5 py-1.5 text-[11.5px] text-[#374151] italic">
                                http://baznascianjur.org
                            </div>
                        </div>
                    </div>
                )}
            </DialogContent>
        </Dialog>
    );
}
