import { PageHeader, PanelImporEntitas, type RiwayatImporItem } from '@/components/app';
import { Button } from '@/components/ui/button';
import AppLayout from '@/layouts/app-layout';
import { type BreadcrumbItem } from '@/types';
import { Head, Link } from '@inertiajs/react';
import { ArrowLeft } from 'lucide-react';

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Pendistribusian', href: '/distribusi' },
    { title: 'Data Penerima Manfaat', href: '/distribusi/mustahik' },
    { title: 'Impor Penerima Manfaat', href: '/distribusi/mustahik/impor' },
];

export default function MustahikImpor({ riwayat }: { riwayat: RiwayatImporItem[] }) {
    return (
        <AppLayout breadcrumbs={breadcrumbs}>
            <Head title="Impor Data Penerima Manfaat" />

            <div className="mx-auto flex w-full max-w-[1440px] flex-1 flex-col gap-5 p-4 sm:p-6">
                <PageHeader
                    title="Impor Data Penerima Manfaat"
                    description="Impor massal data penerima manfaat (mustahik) beserta kategori asnaf, mata pencaharian, dan wilayah Kabupaten Cianjur."
                    breadcrumbs={breadcrumbs}
                    actions={
                        <Button asChild variant="outline" className="h-9 gap-1.5">
                            <Link href={route('distribusi.mustahik.index')}>
                                <ArrowLeft className="h-4 w-4" aria-hidden="true" />
                                <span>Kembali ke Data Penerima Manfaat</span>
                            </Link>
                        </Button>
                    }
                />

                <PanelImporEntitas
                    judulEntitas="Penerima Manfaat"
                    deskripsiPanduan="Gunakan template resmi agar kolom NIK, wilayah, mata pencaharian, dan asnaf tervalidasi sebelum disimpan."
                    kolomWajibRingkas="Kolom wajib: nama · Opsional: kode, jenis (perorangan/lembaga), nik (16 digit), telepon, kecamatan, desa, alamat, penanggung_jawab, mata_pencaharian, asnaf (dipisah koma)."
                    routeTemplate={route('distribusi.mustahik.impor.template')}
                    routePratinjau={route('distribusi.mustahik.impor.pratinjau')}
                    routeTerapkan={route('distribusi.mustahik.impor.terapkan')}
                    riwayat={riwayat}
                />
            </div>
        </AppLayout>
    );
}
