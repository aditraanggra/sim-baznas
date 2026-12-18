import { EmptyState, PageHeader, StatusBadge } from '@/components/app';
import { Button } from '@/components/ui/button';
import AppLayout from '@/layouts/app-layout';
import { formatRupiah } from '@/lib/format';
import { type BreadcrumbItem } from '@/types';
import { Head, Link } from '@inertiajs/react';
import { ArrowRight } from 'lucide-react';

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Pendistribusian', href: '/distribusi' },
    { title: 'Disposisi Saya', href: '/distribusi/disposisi-saya' },
];

interface AntreanItem {
    id: number;
    nomor: string;
    tanggal: string | null;
    penerima_manfaat: string | null;
    pemohon_nama: string | null;
    jumlah_pm: number;
    program: string | null;
    sumber_dana: string | null;
    nominal_diajukan: number | null;
    nominal_disetujui: number | null;
    status_kode: string;
    status_label: string;
    langkah_sekarang: number;
    kesiapan_keuangan: string;
    instruksi: string | null;
    jenis_antrean?: string;
    label_antrean?: string;
    nominal_antrean?: number | null;
    url_tujuan?: string;
}

export default function DisposisiSaya({ antrean }: { antrean: AntreanItem[] }) {
    return (
        <AppLayout breadcrumbs={breadcrumbs}>
            <Head title="Disposisi Saya" />

            <div className="mx-auto flex w-full max-w-[1440px] flex-1 flex-col gap-5 p-4 sm:p-6">
                <PageHeader
                    title="Antrean Disposisi Saya"
                    description="Daftar permohonan bantuan yang menunggu tindak lanjut sesuai peran Anda."
                    breadcrumbs={breadcrumbs}
                />

                {antrean.length === 0 ? (
                    <EmptyState
                        title="Tidak Ada Antrean Disposisi"
                        description="Seluruh permohonan pada peran Anda sudah selesai diproses."
                    />
                ) : (
                    <div className="grid gap-3">
                        {antrean.map((item) => (
                            <div
                                key={item.id}
                                className="bg-card border-border flex flex-col justify-between gap-4 rounded-2xl border p-4 sm:flex-row sm:items-center"
                            >
                                <div className="space-y-1">
                                    <div className="flex flex-wrap items-center gap-2">
                                        <span className="text-foreground font-semibold">{item.nomor}</span>
                                        <StatusBadge
                                            status={
                                                item.jenis_antrean === 'pengembalian_sisa'
                                                    ? 'warning'
                                                    : item.jenis_antrean === 'tambahan_dana'
                                                      ? 'info'
                                                      : item.status_kode
                                            }
                                            label={item.label_antrean ?? `Tahap ${item.langkah_sekarang}: ${item.status_label}`}
                                        />
                                    </div>
                                    <p className="text-foreground text-sm">
                                        {item.pemohon_nama ?? item.penerima_manfaat ?? '-'} ({item.jumlah_pm} orang) · {item.program ?? '-'}
                                        {item.sumber_dana ? ` · ${item.sumber_dana}` : ''}
                                    </p>
                                    <p className="text-muted-foreground text-xs">
                                        Tanggal {item.tanggal ?? '-'}
                                        {item.nominal_antrean
                                            ? ` · ${
                                                  item.jenis_antrean === 'pengembalian_sisa'
                                                      ? 'Sisa Dikembalikan'
                                                      : item.jenis_antrean === 'tambahan_dana'
                                                        ? 'Tambahan Dana'
                                                        : 'Nominal'
                                              } ${formatRupiah(item.nominal_antrean)}`
                                            : (item.nominal_diajukan ? ` · Ajuan ${formatRupiah(item.nominal_diajukan)}` : '') +
                                              (item.nominal_disetujui ? ` · ACC ${formatRupiah(item.nominal_disetujui)}` : '')}
                                    </p>
                                    {item.instruksi && <p className="text-muted-foreground text-xs">Instruksi: {item.instruksi}</p>}
                                </div>

                                <Button asChild className="h-9 shrink-0 gap-1.5">
                                    <Link href={item.url_tujuan ?? route('distribusi.permohonan.show', item.id)}>
                                        <span>Buka &amp; Proses</span>
                                        <ArrowRight className="h-4 w-4" aria-hidden="true" />
                                    </Link>
                                </Button>
                            </div>
                        ))}
                    </div>
                )}
            </div>
        </AppLayout>
    );
}
