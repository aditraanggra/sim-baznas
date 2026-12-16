import { PageHeader, StatusBadge } from '@/components/app';
import { Button } from '@/components/ui/button';
import AppLayout from '@/layouts/app-layout';
import { type BreadcrumbItem } from '@/types';
import { Head, Link } from '@inertiajs/react';
import { ArrowLeft } from 'lucide-react';

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'PKP', href: '/pkp' },
    { title: 'Keuangan', href: '/pkp/keuangan' },
    { title: 'Jurnal Umum', href: '/pkp/keuangan/jurnal' },
    { title: 'Template Jurnal', href: '#' },
];

interface TemplateItem {
    id: number;
    kode: string;
    nama: string;
    jenis_transaksi: string;
    dana_kelompok: string;
    keterangan: string;
    aktif: boolean;
    baris: {
        urutan: number;
        posisi: 'debit' | 'kredit';
        coa_label: string;
        sumber_akun: string;
        keterangan_baris: string;
    }[];
}

export default function TemplateJurnalIndex({ templates }: { templates: TemplateItem[] }) {
    return (
        <AppLayout breadcrumbs={breadcrumbs}>
            <Head title="Template Jurnal Otomatis PSAK 109" />

            <div className="mx-auto flex w-full max-w-6xl flex-1 flex-col gap-4 p-4 sm:p-6">
                <PageHeader
                    title="Template Jurnal Otomatis PSAK 109 (409)"
                    description="Aturan pemetaan akun Debit dan Kredit untuk setiap jenis transaksi otomatis."
                    breadcrumbs={breadcrumbs}
                    actions={
                        <Button asChild variant="outline" className="h-9 gap-1.5">
                            <Link href="/pkp/keuangan/jurnal">
                                <ArrowLeft className="h-4 w-4" aria-hidden="true" />
                                <span>Kembali ke Jurnal</span>
                            </Link>
                        </Button>
                    }
                />

                <div className="grid gap-4 md:grid-cols-2">
                    {templates.map((tpl) => (
                        <section key={tpl.id} className="bg-card border-border space-y-3 rounded-2xl border p-5 shadow-xs">
                            <div className="flex items-start justify-between gap-2">
                                <div>
                                    <p className="text-muted-foreground font-mono text-xs">{tpl.kode}</p>
                                    <h2 className="text-foreground text-base font-semibold">{tpl.nama}</h2>
                                </div>
                                <StatusBadge
                                    status={tpl.aktif ? 'aktif' : 'draft'}
                                    label={tpl.aktif ? 'Aktif' : 'Nonaktif'}
                                />
                            </div>
                            <p className="text-muted-foreground text-xs">{tpl.keterangan}</p>

                            <div className="border-border overflow-x-auto rounded-xl border">
                                <table className="w-full border-collapse text-xs">
                                    <thead>
                                        <tr className="border-border bg-surface-subtle text-muted-foreground border-b text-left font-semibold uppercase">
                                            <th className="px-3 py-2">Posisi</th>
                                            <th className="px-3 py-2">Akun COA Default</th>
                                            <th className="px-3 py-2">Sumber Resolusi</th>
                                        </tr>
                                    </thead>
                                    <tbody className="divide-border divide-y">
                                        {tpl.baris.map((b) => (
                                            <tr key={b.urutan}>
                                                <td className="px-3 py-2 font-semibold uppercase">{b.posisi}</td>
                                                <td className="px-3 py-2">{b.coa_label}</td>
                                                <td className="text-muted-foreground px-3 py-2 font-mono">{b.sumber_akun}</td>
                                            </tr>
                                        ))}
                                    </tbody>
                                </table>
                            </div>
                        </section>
                    ))}
                </div>
            </div>
        </AppLayout>
    );
}
