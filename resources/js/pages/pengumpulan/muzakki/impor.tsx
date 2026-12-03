import { PageHeader, PanelImporEntitas, type RiwayatImporItem } from '@/components/app';
import { Button } from '@/components/ui/button';
import AppLayout from '@/layouts/app-layout';
import { type BreadcrumbItem } from '@/types';
import { Head, Link } from '@inertiajs/react';
import { ArrowLeft } from 'lucide-react';

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Pengumpulan', href: '/pengumpulan' },
    { title: 'Data Muzakki', href: '/pengumpulan/muzakki' },
    { title: 'Impor Data Muzakki', href: '/pengumpulan/muzakki/impor' },
];

export default function MuzakkiImpor({ riwayat }: { riwayat: RiwayatImporItem[] }) {
    return (
        <AppLayout breadcrumbs={breadcrumbs}>
            <Head title="Impor Data Muzakki" />

            <div className="mx-auto flex w-full max-w-[1440px] flex-1 flex-col gap-5 p-4 sm:p-6">
                <PageHeader
                    title="Impor Data Muzakki"
                    description="Impor massal data muzakki perorangan atau lembaga dari Excel dengan pratinjau validasi dan pembaruan idempoten."
                    breadcrumbs={breadcrumbs}
                    actions={
                        <Button asChild variant="outline" className="h-9 gap-1.5">
                            <Link href={route('pengumpulan.muzakki.index')}>
                                <ArrowLeft className="h-4 w-4" aria-hidden="true" />
                                <span>Kembali ke Data Muzakki</span>
                            </Link>
                        </Button>
                    }
                />

                <PanelImporEntitas
                    judulEntitas="Muzakki"
                    deskripsiPanduan="Gunakan template resmi agar kolom NIK, NPWZ, dan wilayah Kabupaten Cianjur terbaca akurat."
                    kolomWajibRingkas="Kolom wajib: nama · Opsional: kode, npwz, jenis (perorangan/lembaga), jenis_kelamin (L/P), nik (16 digit), npwp, telepon, email, kecamatan, desa, alamat."
                    routeTemplate={route('pengumpulan.muzakki.impor.template')}
                    routePratinjau={route('pengumpulan.muzakki.impor.pratinjau')}
                    routeTerapkan={route('pengumpulan.muzakki.impor.terapkan')}
                    riwayat={riwayat}
                />
            </div>
        </AppLayout>
    );
}
