import { EmptyState, InputCari, StatusBadge } from '@/components/app';
import { Button } from '@/components/ui/button';
import { Tabs, TabsList, TabsTrigger } from '@/components/ui/tabs';
import { useDebouncedSearch } from '@/hooks/use-debounce';
import StandaloneAccountLayout from '@/layouts/standalone-account-layout';
import { Head, Link, router } from '@inertiajs/react';
import { Eye } from 'lucide-react';
import * as React from 'react';

interface DisposisiItem {
    id: number;
    surat_masuk_id: number;
    nomor_agenda: string;
    nomor_surat: string;
    tanggal_terima: string | null;
    pengirim: string;
    perihal: string;
    sifat: string;
    status_surat_kode: string;
    status_surat_label: string;
    dari_nama: string;
    tahap: string;
    instruksi: string;
    tenggat: string | null;
    status: 'menunggu' | 'diteruskan' | 'selesai' | string;
    waktu: string | null;
    selesai_at: string | null;
}

interface Props {
    disposisi_list: {
        data: DisposisiItem[];
        current_page: number;
        last_page: number;
        total: number;
        links: { url: string | null; label: string; active: boolean }[];
    };
    ringkasan: {
        menunggu: number;
        riwayat: number;
        total: number;
    };
    filter: {
        status: 'menunggu' | 'riwayat' | 'semua' | string;
        cari: string;
    };
    boleh_akses_umum: boolean;
}

export default function DisposisiSuratIndex({ disposisi_list, ringkasan, filter, boleh_akses_umum }: Props) {
    const [cari, setCari] = React.useState(filter.cari);

    const terapkanFilter = React.useCallback(
        (tambahan: Partial<typeof filter> = {}) => {
            const gabung = {
                status: filter.status,
                cari,
                ...tambahan,
            };
            const bersih = Object.fromEntries(Object.entries(gabung).filter(([, v]) => v !== '' && v !== null));
            router.get(route('disposisi-surat.index'), bersih, { preserveState: true, preserveScroll: true, replace: true });
        },
        [cari, filter.status],
    );

    const { triggerImmediate } = useDebouncedSearch({
        value: cari,
        serverValue: filter.cari,
        onSearch: (nilai) => terapkanFilter({ cari: nilai }),
    });

    return (
        <StandaloneAccountLayout judulBagian="Disposisi Surat Saya">
            <Head title="Disposisi Surat Saya" />

            <div className="space-y-6">
                <section className="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
                    <div>
                        <h1 className="font-display text-foreground text-[22px] leading-[30px] font-semibold">Disposisi Surat Saya</h1>
                        <p className="text-muted-foreground mt-1 text-sm">
                            Daftar surat masuk yang didisposisikan kepada Anda untuk ditindaklanjuti tanpa membuka modul Umum.
                        </p>
                    </div>
                    {boleh_akses_umum && (
                        <Button asChild variant="outline" size="sm" className="border-border-strong h-10 self-start sm:h-9">
                            <Link href={route('umum.surat.masuk.index', { disposisi_saya: 1 })}>Buka Daftar di Modul Umum</Link>
                        </Button>
                    )}
                </section>

                <section className="bg-card border-border rounded-2xl border p-5 shadow-xs">
                    <div className="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                        <Tabs value={filter.status} onValueChange={(v) => terapkanFilter({ status: v })}>
                            <TabsList>
                                <TabsTrigger value="menunggu">Menunggu ({ringkasan.menunggu})</TabsTrigger>
                                <TabsTrigger value="riwayat">Riwayat ({ringkasan.riwayat})</TabsTrigger>
                                <TabsTrigger value="semua">Semua ({ringkasan.total})</TabsTrigger>
                            </TabsList>
                        </Tabs>

                        <div className="w-full sm:w-72">
                            <InputCari
                                value={cari}
                                onChange={setCari}
                                onSubmit={() => triggerImmediate()}
                                placeholder="Cari nomor agenda, pengirim, perihal..."
                            />
                        </div>
                    </div>

                    <div className="mt-5">
                        {disposisi_list.data.length === 0 ? (
                            <EmptyState
                                title={filter.status === 'menunggu' ? 'Tidak Ada Disposisi Menunggu' : 'Belum Ada Data Disposisi'}
                                description={
                                    filter.cari
                                        ? 'Tidak ditemukan disposisi surat yang cocok dengan kata kunci pencarian Anda.'
                                        : 'Disposisi surat masuk yang ditujukan kepada Anda akan tampil di halaman ini.'
                                }
                            />
                        ) : (
                            <div className="divide-border divide-y">
                                {disposisi_list.data.map((d) => (
                                    <article key={d.id} className="flex flex-col gap-3 py-4 first:pt-0 last:pb-0 sm:flex-row sm:items-center sm:justify-between">
                                        <div className="min-w-0 flex-1 space-y-1.5">
                                            <div className="flex flex-wrap items-center gap-2">
                                                <Link
                                                    href={route('disposisi-surat.show', d.surat_masuk_id)}
                                                    className="text-foreground hover:text-primary text-sm font-semibold hover:underline"
                                                >
                                                    {d.nomor_agenda}
                                                </Link>
                                                <span className="text-muted-foreground text-xs">Asal: {d.nomor_surat}</span>
                                                <StatusBadge
                                                    status={d.sifat}
                                                    variant={
                                                        d.sifat === 'rahasia'
                                                            ? 'danger'
                                                            : d.sifat === 'segera' || d.sifat === 'penting'
                                                              ? 'warning'
                                                              : 'draft'
                                                    }
                                                    label={d.sifat.toUpperCase()}
                                                />
                                                <StatusBadge
                                                    status={d.status}
                                                    variant={d.status === 'selesai' ? 'final' : d.status === 'diteruskan' ? 'info' : 'warning'}
                                                    label={d.status === 'selesai' ? 'Selesai' : d.status === 'diteruskan' ? 'Diteruskan' : 'Menunggu'}
                                                />
                                            </div>

                                            <p className="text-foreground text-sm font-medium">
                                                {d.pengirim}: {d.perihal}
                                            </p>

                                            <p className="bg-surface-subtle text-foreground rounded-lg px-3 py-2 text-xs">
                                                <span className="font-medium">Instruksi ({d.dari_nama}):</span> {d.instruksi}
                                            </p>

                                            <div className="text-muted-foreground flex flex-wrap gap-x-4 gap-y-1 text-xs">
                                                <span>Diterima: {d.tanggal_terima ?? '-'}</span>
                                                <span>Disposisi: {d.waktu ?? '-'}</span>
                                                {d.tenggat && <span className="text-warning font-medium">Tenggat: {d.tenggat}</span>}
                                            </div>
                                        </div>

                                        <div className="shrink-0">
                                            <Button asChild variant="outline" size="sm" className="border-border-strong h-11 w-full gap-1.5 sm:h-9 sm:w-auto">
                                                <Link href={route('disposisi-surat.show', d.surat_masuk_id)}>
                                                    <Eye className="h-4 w-4" aria-hidden="true" />
                                                    <span>{d.status === 'menunggu' ? 'Tindak Lanjuti' : 'Lihat Detail'}</span>
                                                </Link>
                                            </Button>
                                        </div>
                                    </article>
                                ))}
                            </div>
                        )}
                    </div>

                    {disposisi_list.last_page > 1 && (
                        <div className="border-border mt-5 flex flex-wrap items-center justify-between gap-2 border-t pt-4">
                            <p className="text-muted-foreground text-xs">
                                Halaman {disposisi_list.current_page} dari {disposisi_list.last_page} ({disposisi_list.total} disposisi)
                            </p>
                            <div className="flex flex-wrap gap-1.5">
                                {disposisi_list.links.map((link, i) => (
                                    <Button
                                        key={i}
                                        type="button"
                                        size="sm"
                                        variant={link.active ? 'default' : 'outline'}
                                        disabled={!link.url}
                                        onClick={() => link.url && router.visit(link.url, { preserveScroll: true })}
                                        className="h-9 px-3 text-xs"
                                    >
                                        <span dangerouslySetInnerHTML={{ __html: link.label }} />
                                    </Button>
                                ))}
                            </div>
                        </div>
                    )}
                </section>
            </div>
        </StandaloneAccountLayout>
    );
}
