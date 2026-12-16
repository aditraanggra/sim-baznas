import { EmptyState, NominalRupiah, StatusBadge } from '@/components/app';
import { PublicLayout } from '@/layouts/public-layout';
import { CheckCircle2, ShieldAlert } from 'lucide-react';

interface DataLaporanPublik {
    uuid: string;
    nomor: string;
    judul: string;
    periode_label: string;
    tahun: number;
    status_audit: string;
    mode_kelompok: string;
    status: string;
    versi: number;
    disahkan_oleh: string;
    disahkan_at: string;
    total_aset: number;
    total_saldo_dana: number;
}

export default function VerifikasiLaporanKeuangan({
    ditemukan,
    data,
}: {
    ditemukan: boolean;
    data: DataLaporanPublik | null;
}) {
    const digantikan = data?.status === 'digantikan';

    return (
        <PublicLayout title="Verifikasi Laporan Keuangan PSAK 109" noindex={true}>
            {!ditemukan || !data ? (
                <EmptyState
                    title="Laporan Keuangan Tidak Ditemukan atau Belum Disahkan"
                    description="Kode QR verifikasi tidak cocok dengan laporan keuangan yang telah disahkan secara resmi di SISFOZIS BAZNAS Kabupaten Cianjur."
                />
            ) : (
                <div className="bg-card border-border rounded-2xl border p-6 shadow-xs">
                    <div className="border-border flex flex-wrap items-start justify-between gap-3 border-b pb-4">
                        <div className="flex items-start gap-3">
                            {digantikan ? (
                                <ShieldAlert className="text-warning mt-0.5 h-6 w-6 shrink-0" aria-hidden="true" />
                            ) : (
                                <CheckCircle2 className="text-success mt-0.5 h-6 w-6 shrink-0" aria-hidden="true" />
                            )}
                            <div>
                                <h1 className="font-display text-foreground text-xl font-semibold">
                                    {digantikan
                                        ? 'Laporan Keuangan Resmi (Telah Direvisi Versi Baru)'
                                        : 'Laporan Keuangan PSAK 109 Sah Terverifikasi'}
                                </h1>
                                <p className="text-muted-foreground font-mono text-sm">
                                    {data.nomor} (Versi {data.versi})
                                </p>
                            </div>
                        </div>

                        <StatusBadge
                            status={data.status}
                            variant={digantikan ? 'warning' : 'final'}
                            label={digantikan ? 'Digantikan Revisi Baru' : 'Disahkan & Berlaku'}
                        />
                    </div>

                    <dl className="mt-4 grid gap-4 text-sm sm:grid-cols-2">
                        <div className="sm:col-span-2">
                            <dt className="text-muted-foreground text-xs">Judul Dokumen</dt>
                            <dd className="text-foreground mt-0.5 font-medium">{data.judul}</dd>
                        </div>

                        <div>
                            <dt className="text-muted-foreground text-xs">Periode Pelaporan</dt>
                            <dd className="text-foreground mt-0.5 font-medium">{data.periode_label}</dd>
                        </div>

                        <div>
                            <dt className="text-muted-foreground text-xs">Status Audit</dt>
                            <dd className="text-foreground mt-0.5 font-medium uppercase">{data.status_audit}</dd>
                        </div>

                        <div>
                            <dt className="text-muted-foreground text-xs">Disahkan Oleh</dt>
                            <dd className="text-foreground mt-0.5 font-medium">{data.disahkan_oleh}</dd>
                        </div>

                        <div>
                            <dt className="text-muted-foreground text-xs">Waktu Pengesahan</dt>
                            <dd className="text-foreground mt-0.5 font-medium">{data.disahkan_at}</dd>
                        </div>

                        <div>
                            <dt className="text-muted-foreground text-xs">Total Aset</dt>
                            <dd className="mt-0.5">
                                <NominalRupiah nilai={data.total_aset} />
                            </dd>
                        </div>

                        <div>
                            <dt className="text-muted-foreground text-xs">Total Saldo Dana</dt>
                            <dd className="mt-0.5">
                                <NominalRupiah nilai={data.total_saldo_dana} />
                            </dd>
                        </div>
                    </dl>
                </div>
            )}
        </PublicLayout>
    );
}
