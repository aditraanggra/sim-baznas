import { EmptyState, StatusBadge } from '@/components/app';
import { PublicLayout } from '@/layouts/public-layout';
import { CheckCircle2, Info } from 'lucide-react';

interface DataAsetPublik {
    nomor_aset: string;
    nama: string;
    merk_tipe: string | null;
    kategori: string;
    kode_kategori: string;
    kondisi: string;
    bidang: string;
    lokasi: string;
    tahun_perolehan: number | null;
    status: string;
    tanggal_hapus_buku: string | null;
}

export default function VerifikasiAset({ ditemukan, data }: { ditemukan: boolean; data: DataAsetPublik | null }) {
    const masihAktif = data?.status === 'aktif';

    return (
        <PublicLayout title="Verifikasi Inventaris Aset" noindex={true}>
            {!ditemukan || !data ? (
                <EmptyState
                    title="Aset Tidak Terdaftar"
                    description="Kode QR verifikasi inventaris aset tidak ditemukan pada basis data resmi BAZNAS Kabupaten Cianjur."
                />
            ) : (
                <div className="motion-enter bg-card border-border rounded-xl border p-6">
                    <div className="flex flex-wrap items-start justify-between gap-3 border-b pb-4">
                        <div className="flex items-start gap-3">
                            {masihAktif ? (
                                <CheckCircle2 className="text-success mt-0.5 h-6 w-6 shrink-0" aria-hidden="true" />
                            ) : (
                                <Info className="text-destructive mt-0.5 h-6 w-6 shrink-0" aria-hidden="true" />
                            )}
                            <div>
                                <h1 className="font-display text-foreground text-xl font-semibold">
                                    {masihAktif ? 'Aset Inventaris Resmi Terverifikasi' : 'Aset Telah Dihapusbukukan'}
                                </h1>
                                <p className="text-muted-foreground font-mono text-sm">{data.nomor_aset}</p>
                            </div>
                        </div>

                        <StatusBadge
                            status={data.status}
                            variant={masihAktif ? 'aktif' : 'dibatalkan'}
                            label={masihAktif ? 'Aset Aktif' : 'Dihapusbukukan'}
                        />
                    </div>

                    <dl className="mt-4 grid gap-4 text-sm sm:grid-cols-2">
                        <div className="sm:col-span-2">
                            <dt className="text-muted-foreground text-xs">Nama Aset / Barang</dt>
                            <dd className="text-foreground mt-0.5 font-medium">
                                {data.nama}
                                {data.merk_tipe ? ` (${data.merk_tipe})` : ''}
                            </dd>
                        </div>

                        <div>
                            <dt className="text-muted-foreground text-xs">Kategori</dt>
                            <dd className="text-foreground mt-0.5 font-medium">
                                {data.kode_kategori} - {data.kategori}
                            </dd>
                        </div>

                        <div>
                            <dt className="text-muted-foreground text-xs">Kondisi Fisik</dt>
                            <dd className="text-foreground mt-0.5 font-medium">{data.kondisi}</dd>
                        </div>

                        <div>
                            <dt className="text-muted-foreground text-xs">Unit / Bidang</dt>
                            <dd className="text-foreground mt-0.5 font-medium">{data.bidang}</dd>
                        </div>

                        <div>
                            <dt className="text-muted-foreground text-xs">Lokasi Penempatan</dt>
                            <dd className="text-foreground mt-0.5 font-medium">{data.lokasi}</dd>
                        </div>

                        <div>
                            <dt className="text-muted-foreground text-xs">Tahun Perolehan</dt>
                            <dd className="text-foreground mt-0.5 font-medium tabular-nums">{data.tahun_perolehan ?? '-'}</dd>
                        </div>

                        {data.tanggal_hapus_buku && (
                            <div>
                                <dt className="text-muted-foreground text-xs">Tanggal Hapus Buku</dt>
                                <dd className="text-foreground mt-0.5 font-medium tabular-nums">{data.tanggal_hapus_buku}</dd>
                            </div>
                        )}
                    </dl>

                    <p className="text-muted-foreground mt-5 border-t pt-4 text-xs">
                        Halaman ini hanya menampilkan identitas inventaris non-sensitif milik BAZNAS Kabupaten Cianjur tanpa nominal finansial maupun data pribadi pengelola.
                    </p>
                </div>
            )}
        </PublicLayout>
    );
}
