import { EmptyState, StatusBadge } from '@/components/app';
import { PublicLayout } from '@/layouts/public-layout';
import { CheckCircle2, Info, XCircle } from 'lucide-react';

interface DataKinerjaPublik {
    nomor: string;
    judul: string;
    jenis_label: string;
    periode_label: string;
    versi: number;
    status: 'disahkan' | 'digantikan' | 'diarsipkan' | string;
    tanggal_pengesahan: string;
    disahkan_at: string | null;
    pengesah_nama: string;
}

export default function VerifikasiKinerja({ ditemukan, data }: { ditemukan: boolean; data: DataKinerjaPublik | null }) {
    const statusBadge =
        data?.status === 'disahkan'
            ? { variant: 'final' as const, label: 'Sah / Berlaku' }
            : data?.status === 'digantikan'
              ? { variant: 'warning' as const, label: 'Digantikan Versi Baru' }
              : { variant: 'dibatalkan' as const, label: 'Diarsipkan' };

    return (
        <PublicLayout title="Verifikasi Keaslian Laporan Kinerja" noindex={true}>
            {!ditemukan || !data ? (
                <EmptyState
                    title="Laporan Kinerja Tidak Terdaftar"
                    description="Kode verifikasi Laporan Kinerja tidak ditemukan atau dokumen belum disahkan secara resmi oleh BAZNAS Kabupaten Cianjur."
                />
            ) : (
                <div className="motion-enter bg-card border-border rounded-xl border p-6">
                    <div className="flex flex-wrap items-start justify-between gap-3 border-b pb-4">
                        <div className="flex items-start gap-3">
                            {data.status === 'disahkan' ? (
                                <CheckCircle2 className="text-success mt-0.5 h-6 w-6 shrink-0" aria-hidden="true" />
                            ) : data.status === 'digantikan' ? (
                                <Info className="text-warning mt-0.5 h-6 w-6 shrink-0" aria-hidden="true" />
                            ) : (
                                <XCircle className="text-destructive mt-0.5 h-6 w-6 shrink-0" aria-hidden="true" />
                            )}
                            <div>
                                <h1 className="font-display text-foreground text-xl font-semibold">
                                    {data.status === 'disahkan'
                                        ? 'Laporan Kinerja Resmi Terverifikasi'
                                        : data.status === 'digantikan'
                                          ? 'Laporan Kinerja Telah Digantikan Versi Baru'
                                          : 'Laporan Kinerja Telah Diarsipkan'}
                                </h1>
                                <p className="text-muted-foreground text-sm">Nomor: {data.nomor}</p>
                            </div>
                        </div>

                        <StatusBadge status={data.status} variant={statusBadge.variant} label={statusBadge.label} />
                    </div>

                    <dl className="mt-4 grid gap-4 text-sm sm:grid-cols-2">
                        <div className="sm:col-span-2">
                            <dt className="text-muted-foreground text-xs">Judul Laporan</dt>
                            <dd className="text-foreground mt-0.5 font-medium">{data.judul}</dd>
                        </div>
                        <div>
                            <dt className="text-muted-foreground text-xs">Jenis &amp; Periode</dt>
                            <dd className="text-foreground mt-0.5 font-medium">
                                {data.jenis_label} ({data.periode_label})
                            </dd>
                        </div>
                        <div>
                            <dt className="text-muted-foreground text-xs">Versi Dokumen</dt>
                            <dd className="text-foreground mt-0.5 font-medium tabular-nums">Versi {data.versi}</dd>
                        </div>
                        <div>
                            <dt className="text-muted-foreground text-xs">Tanggal Pengesahan</dt>
                            <dd className="text-foreground mt-0.5 font-medium tabular-nums">{data.tanggal_pengesahan}</dd>
                        </div>
                        <div>
                            <dt className="text-muted-foreground text-xs">Disahkan Oleh</dt>
                            <dd className="text-foreground mt-0.5 font-medium">{data.pengesah_nama}</dd>
                        </div>
                        {data.disahkan_at && (
                            <div>
                                <dt className="text-muted-foreground text-xs">Waktu Pengesahan</dt>
                                <dd className="text-foreground mt-0.5 font-medium tabular-nums">{data.disahkan_at}</dd>
                            </div>
                        )}
                    </dl>

                    <p className="text-muted-foreground mt-5 border-t pt-4 text-xs">
                        Halaman ini hanya menampilkan metadata pengesahan Laporan Kinerja resmi BAZNAS Kabupaten Cianjur tanpa data pribadi muzakki
                        maupun mustahik.
                    </p>
                </div>
            )}
        </PublicLayout>
    );
}
