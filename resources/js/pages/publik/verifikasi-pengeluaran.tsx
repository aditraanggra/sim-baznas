import { EmptyState, NominalRupiah, StatusBadge } from '@/components/app';
import { PublicLayout } from '@/layouts/public-layout';
import { CheckCircle2, Clock3, XCircle } from 'lucide-react';

interface DataPengeluaranPublik {
    nomor: string;
    tanggal_label: string;
    jenis_label: string;
    kelompok_dana: string;
    penerima_ringkas: string;
    jumlah: number;
    status: string;
    disetujui_at_label: string | null;
}

export default function VerifikasiPengeluaran({ ditemukan, data }: { ditemukan: boolean; data: DataPengeluaranPublik | null }) {
    const adalahFinal = data?.status === 'final';
    const adalahBatal = data?.status === 'batal';

    return (
        <PublicLayout title="Verifikasi Kwitansi Pengeluaran" noindex={true}>
            {!ditemukan || !data ? (
                <EmptyState
                    title="Dokumen Pengeluaran Tidak Ditemukan"
                    description="Kode QR verifikasi kwitansi pengeluaran tidak terdaftar pada sistem resmi BAZNAS Kabupaten Cianjur."
                />
            ) : (
                <div className="bg-card border-border rounded-2xl border p-6 shadow-xs">
                    <div className="border-border flex flex-wrap items-start justify-between gap-3 border-b pb-4">
                        <div className="flex items-start gap-3">
                            {adalahFinal ? (
                                <CheckCircle2 className="text-success mt-0.5 h-6 w-6 shrink-0" aria-hidden="true" />
                            ) : adalahBatal ? (
                                <XCircle className="text-destructive mt-0.5 h-6 w-6 shrink-0" aria-hidden="true" />
                            ) : (
                                <Clock3 className="text-warning mt-0.5 h-6 w-6 shrink-0" aria-hidden="true" />
                            )}
                            <div>
                                <h1 className="font-display text-foreground text-xl font-semibold">
                                    {adalahFinal
                                        ? 'Kwitansi Pengeluaran Sah Terverifikasi'
                                        : adalahBatal
                                          ? 'Kwitansi Pengeluaran Dibatalkan'
                                          : 'Kwitansi Pengeluaran Masih Draft / Proses'}
                                </h1>
                                <p className="text-muted-foreground font-mono text-sm">{data.nomor}</p>
                            </div>
                        </div>

                        <StatusBadge
                            status={data.status}
                            variant={adalahFinal ? 'final' : adalahBatal ? 'dibatalkan' : 'warning'}
                            label={adalahFinal ? 'Final & Sah' : adalahBatal ? 'Dibatalkan' : 'Draft / Menunggu'}
                        />
                    </div>

                    <dl className="mt-4 grid gap-4 text-sm sm:grid-cols-2">
                        <div>
                            <dt className="text-muted-foreground text-xs">Tanggal Transaksi</dt>
                            <dd className="text-foreground mt-0.5 font-medium">{data.tanggal_label}</dd>
                        </div>

                        <div>
                            <dt className="text-muted-foreground text-xs">Jenis Pengeluaran</dt>
                            <dd className="text-foreground mt-0.5 font-medium">{data.jenis_label}</dd>
                        </div>

                        <div>
                            <dt className="text-muted-foreground text-xs">Kelompok Dana</dt>
                            <dd className="text-foreground mt-0.5 font-medium">{data.kelompok_dana}</dd>
                        </div>

                        <div>
                            <dt className="text-muted-foreground text-xs">Penerima</dt>
                            <dd className="text-foreground mt-0.5 font-medium">{data.penerima_ringkas}</dd>
                        </div>

                        <div>
                            <dt className="text-muted-foreground text-xs">Nominal</dt>
                            <dd className="mt-0.5">
                                <NominalRupiah nilai={data.jumlah} />
                            </dd>
                        </div>

                        {data.disetujui_at_label && (
                            <div>
                                <dt className="text-muted-foreground text-xs">Waktu Persetujuan</dt>
                                <dd className="text-foreground mt-0.5 font-medium">{data.disetujui_at_label} WIB</dd>
                            </div>
                        )}
                    </dl>

                    <p className="text-muted-foreground border-border mt-5 border-t pt-4 text-xs">
                        Halaman verifikasi publik ini diterbitkan resmi oleh BAZNAS Kabupaten Cianjur untuk memastikan keabsahan dokumen pengeluaran kas.
                    </p>
                </div>
            )}
        </PublicLayout>
    );
}
