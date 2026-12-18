import { EmptyState, StatusBadge, Timeline, UnggahBerkas } from '@/components/app';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { Label } from '@/components/ui/label';
import { Tabs, TabsContent, TabsList, TabsTrigger } from '@/components/ui/tabs';
import StandaloneAccountLayout from '@/layouts/standalone-account-layout';
import { Head, Link, useForm } from '@inertiajs/react';
import { ArrowLeft, CheckCircle2, ExternalLink, FileDown, Lock, Printer, Send } from 'lucide-react';
import * as React from 'react';

interface DisposisiRow {
    id: number;
    parent_disposisi_id: number | null;
    tahap: string;
    urutan: number;
    dari_user_id: number;
    dari_nama: string;
    kepada_user_id: number;
    kepada_nama: string;
    kepada_peran: string | null;
    instruksi: string;
    tenggat: string | null;
    keputusan: string | null;
    status: 'menunggu' | 'diteruskan' | 'selesai' | string;
    catatan_tindak_lanjut: string | null;
    waktu: string | null;
    selesai_at: string | null;
    bukti_nama: string | null;
    bukti_url: string | null;
}

interface Props {
    surat: {
        id: number;
        nomor_agenda: string;
        nomor_surat: string;
        tanggal_surat: string | null;
        tanggal_terima: string | null;
        pengirim: string;
        perihal: string;
        ringkasan: string | null;
        sifat: string;
        status_kode: string;
        status_label: string;
        pencatat: string;
        selesai_at: string | null;
        catatan_penutupan: string | null;
        berkas_nama: string | null;
        berkas_url: string | null;
        berkas_unduh_url: string | null;
    };
    disposisi: DisposisiRow[];
    status_log: {
        id: number;
        status_kode: string;
        status_label: string;
        pelaku: string;
        waktu: string | null;
        catatan: string | null;
    }[];
    internal_list: { id: number; name: string; peran: string }[];
    disposisi_aktif_saya: { id: number; tahap: string; instruksi: string } | null;
    boleh_akses_umum: boolean;
}

export default function DisposisiSuratShow({
    surat,
    disposisi,
    status_log,
    internal_list,
    disposisi_aktif_saya,
    boleh_akses_umum,
}: Props) {
    const [tab, setTab] = React.useState('ringkasan');
    const [tampilkanTeruskan, setTampilkanTeruskan] = React.useState(false);

    const formTeruskan = useForm<{
        parent_disposisi_id: number | null;
        kepada_user_ids: number[];
        instruksi: string;
        tenggat: string;
    }>({
        parent_disposisi_id: disposisi_aktif_saya?.id ?? null,
        kepada_user_ids: [],
        instruksi: '',
        tenggat: '',
    });

    const formSelesai = useForm<{
        catatan_tindak_lanjut: string;
        keputusan: string;
        berkas_bukti: File | null;
    }>({
        catatan_tindak_lanjut: '',
        keputusan: '',
        berkas_bukti: null,
    });

    React.useEffect(() => {
        formTeruskan.setData('parent_disposisi_id', disposisi_aktif_saya?.id ?? null);
        // eslint-disable-next-line react-hooks/exhaustive-deps
    }, [disposisi_aktif_saya?.id]);

    const toggleId = (list: number[], id: number): number[] =>
        list.includes(id) ? list.filter((x) => x !== id) : [...list, id];

    const selesai = surat.status_kode === 'selesai';
    const cabangUtama = disposisi.filter((d) => d.parent_disposisi_id === null);
    const anakByParent = React.useMemo(() => {
        const map = new Map<number, DisposisiRow[]>();
        for (const d of disposisi) {
            if (d.parent_disposisi_id !== null) {
                const list = map.get(d.parent_disposisi_id) ?? [];
                list.push(d);
                map.set(d.parent_disposisi_id, list);
            }
        }
        return map;
    }, [disposisi]);

    const langkahTimeline = status_log.map((l, idx) => ({
        id: l.id,
        status: l.status_label,
        waktu: l.waktu ?? '-',
        pelaku: l.pelaku,
        catatan: l.catatan,
        aktif: idx === status_log.length - 1 && !selesai,
        selesai: l.status_kode === 'selesai' || idx < status_log.length - 1,
    }));

    return (
        <StandaloneAccountLayout judulBagian={`Disposisi ${surat.nomor_agenda}`}>
            <Head title={`Disposisi ${surat.nomor_agenda}`} />

            <div className="space-y-6">
                <div className="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
                    <div className="space-y-1">
                        <div className="flex items-center gap-2">
                            <Button asChild variant="ghost" size="sm" className="-ml-2 h-9 gap-1.5 px-2 text-xs">
                                <Link href={route('disposisi-surat.index')}>
                                    <ArrowLeft className="h-3.5 w-3.5" aria-hidden="true" />
                                    <span>Kembali ke Daftar Disposisi</span>
                                </Link>
                            </Button>
                        </div>
                        <h1 className="font-display text-foreground text-[22px] leading-[30px] font-semibold">{surat.nomor_agenda}</h1>
                        <p className="text-muted-foreground text-sm">
                            Surat Asal: {surat.nomor_surat} · Dari: {surat.pengirim} · Diterima: {surat.tanggal_terima ?? '-'}
                        </p>
                    </div>

                    <div className="flex flex-wrap items-center gap-2">
                        <Button asChild variant="outline" size="sm" className="border-border-strong h-10 gap-1.5 sm:h-9">
                            <a href={route('disposisi-surat.lembar-disposisi-pdf', surat.id)} target="_blank" rel="noreferrer">
                                <Printer className="h-4 w-4" aria-hidden="true" />
                                <span>Lembar Disposisi PDF</span>
                            </a>
                        </Button>
                        {boleh_akses_umum && (
                            <Button asChild variant="outline" size="sm" className="border-border-strong h-10 sm:h-9">
                                <Link href={route('umum.surat.masuk.show', surat.id)}>Buka di Modul Umum</Link>
                            </Button>
                        )}
                    </div>
                </div>

                {selesai && (
                    <div className="bg-success-soft border-success/25 text-success flex items-center gap-2.5 rounded-xl border px-4 py-3 text-sm">
                        <Lock className="h-4 w-4 shrink-0" aria-hidden="true" />
                        <span>
                            Surat masuk telah selesai diproses pada {surat.selesai_at ?? '-'}.
                            {surat.catatan_penutupan ? ` Catatan: ${surat.catatan_penutupan}` : ''}
                        </span>
                    </div>
                )}

                <div className="grid grid-cols-1 gap-6 lg:grid-cols-3">
                    <div className="space-y-5 lg:col-span-2">
                        <div className="bg-card border-border rounded-2xl border p-5 shadow-xs">
                            <div className="mb-4 flex flex-wrap items-center gap-2">
                                <StatusBadge
                                    status={surat.status_kode}
                                    variant={selesai ? 'final' : surat.status_kode === 'diterima_arsip' ? 'info' : 'warning'}
                                    label={surat.status_label}
                                />
                                <StatusBadge
                                    status={surat.sifat}
                                    variant={
                                        surat.sifat === 'rahasia'
                                            ? 'danger'
                                            : surat.sifat === 'segera' || surat.sifat === 'penting'
                                              ? 'warning'
                                              : 'draft'
                                    }
                                    label={`Sifat: ${surat.sifat.toUpperCase()}`}
                                />
                            </div>

                            <Tabs value={tab} onValueChange={setTab}>
                                <TabsList>
                                    <TabsTrigger value="ringkasan">Ringkasan &amp; Berkas</TabsTrigger>
                                    <TabsTrigger value="disposisi">Pohon Disposisi ({disposisi.length})</TabsTrigger>
                                    <TabsTrigger value="riwayat">Riwayat Status ({status_log.length})</TabsTrigger>
                                </TabsList>

                                <TabsContent value="ringkasan" className="space-y-4 pt-4">
                                    <dl className="grid gap-4 text-sm sm:grid-cols-2">
                                        <div>
                                            <dt className="text-muted-foreground text-xs">Pengirim</dt>
                                            <dd className="text-foreground mt-0.5 font-medium">{surat.pengirim}</dd>
                                        </div>
                                        <div>
                                            <dt className="text-muted-foreground text-xs">Nomor Surat Asal</dt>
                                            <dd className="text-foreground mt-0.5 font-medium">{surat.nomor_surat}</dd>
                                        </div>
                                        <div>
                                            <dt className="text-muted-foreground text-xs">Tanggal Surat</dt>
                                            <dd className="text-foreground mt-0.5">{surat.tanggal_surat ?? '-'}</dd>
                                        </div>
                                        <div>
                                            <dt className="text-muted-foreground text-xs">Tanggal Diterima</dt>
                                            <dd className="text-foreground mt-0.5">{surat.tanggal_terima ?? '-'}</dd>
                                        </div>
                                        <div className="sm:col-span-2">
                                            <dt className="text-muted-foreground text-xs">Perihal</dt>
                                            <dd className="text-foreground mt-0.5 font-medium">{surat.perihal}</dd>
                                        </div>
                                        {surat.ringkasan && (
                                            <div className="sm:col-span-2">
                                                <dt className="text-muted-foreground text-xs">Ringkasan Isi</dt>
                                                <dd className="bg-surface-subtle text-foreground mt-1 rounded-lg p-3 whitespace-pre-line">
                                                    {surat.ringkasan}
                                                </dd>
                                            </div>
                                        )}
                                    </dl>

                                    <div className="border-t pt-4">
                                        <h2 className="text-foreground text-sm font-semibold">Berkas Scan Surat</h2>
                                        {surat.berkas_url ? (
                                            <div className="mt-2 flex flex-wrap items-center justify-between gap-2 rounded-lg border p-3">
                                                <span className="text-foreground text-sm font-medium">{surat.berkas_nama}</span>
                                                <div className="flex gap-2">
                                                    <Button asChild variant="outline" size="sm" className="h-9 gap-1 text-xs">
                                                        <a href={surat.berkas_url} target="_blank" rel="noopener noreferrer">
                                                            <ExternalLink className="h-3.5 w-3.5" aria-hidden="true" />
                                                            <span>Lihat</span>
                                                        </a>
                                                    </Button>
                                                    {surat.berkas_unduh_url && (
                                                        <Button asChild variant="outline" size="sm" className="h-9 gap-1 text-xs">
                                                            <a href={surat.berkas_unduh_url}>
                                                                <FileDown className="h-3.5 w-3.5" aria-hidden="true" />
                                                                <span>Unduh</span>
                                                            </a>
                                                        </Button>
                                                    )}
                                                </div>
                                            </div>
                                        ) : (
                                            <p className="text-muted-foreground mt-1 text-xs">Tidak ada berkas scan terlampir.</p>
                                        )}
                                    </div>
                                </TabsContent>

                                <TabsContent value="disposisi" className="space-y-3 pt-4">
                                    {cabangUtama.length === 0 ? (
                                        <EmptyState
                                            title="Belum Ada Disposisi"
                                            description="Disposisi akan tampil setelah pimpinan mengarahkan surat kepada pelaksana."
                                        />
                                    ) : (
                                        cabangUtama.map((c) => {
                                            const anakList = anakByParent.get(c.id) ?? [];
                                            return (
                                                <div key={c.id} className="rounded-xl border p-4">
                                                    <div className="flex flex-wrap items-start justify-between gap-2">
                                                        <div>
                                                            <p className="text-foreground text-sm font-semibold">
                                                                {c.kepada_nama}{' '}
                                                                {c.kepada_peran && (
                                                                    <span className="text-muted-foreground font-normal">({c.kepada_peran})</span>
                                                                )}
                                                            </p>
                                                            <p className="text-muted-foreground text-xs">
                                                                Dari {c.dari_nama} · {c.waktu} {c.tenggat ? `· Tenggat ${c.tenggat}` : ''}
                                                            </p>
                                                        </div>
                                                        <StatusBadge
                                                            status={c.status}
                                                            variant={c.status === 'selesai' ? 'final' : c.status === 'diteruskan' ? 'info' : 'warning'}
                                                            label={c.status === 'selesai' ? 'Selesai' : c.status === 'diteruskan' ? 'Diteruskan' : 'Menunggu'}
                                                        />
                                                    </div>
                                                    <p className="bg-surface-subtle text-foreground mt-2 rounded-lg p-2.5 text-sm">{c.instruksi}</p>
                                                    {c.catatan_tindak_lanjut && (
                                                        <p className="text-success mt-2 text-xs font-medium">
                                                            Tindak lanjut: {c.catatan_tindak_lanjut}
                                                        </p>
                                                    )}
                                                    {c.bukti_url && (
                                                        <a
                                                            href={c.bukti_url}
                                                            className="text-primary mt-1 inline-flex items-center gap-1 text-xs hover:underline"
                                                        >
                                                            <FileDown className="h-3.5 w-3.5" aria-hidden="true" />
                                                            <span>Unduh Bukti: {c.bukti_nama}</span>
                                                        </a>
                                                    )}

                                                    {anakList.length > 0 && (
                                                        <div className="border-border mt-3 space-y-2 border-l-2 pl-4">
                                                            {anakList.map((a) => (
                                                                <div key={a.id} className="bg-surface-subtle/60 rounded-lg border p-3">
                                                                    <div className="flex flex-wrap items-center justify-between gap-2">
                                                                        <p className="text-foreground text-sm font-medium">
                                                                            {a.kepada_nama}{' '}
                                                                            {a.kepada_peran && (
                                                                                <span className="text-muted-foreground text-xs font-normal">
                                                                                    ({a.kepada_peran})
                                                                                </span>
                                                                            )}
                                                                        </p>
                                                                        <StatusBadge
                                                                            status={a.status}
                                                                            variant={a.status === 'selesai' ? 'final' : 'warning'}
                                                                            label={a.status === 'selesai' ? 'Selesai' : 'Menunggu'}
                                                                        />
                                                                    </div>
                                                                    <p className="text-foreground mt-1 text-xs">{a.instruksi}</p>
                                                                    {a.catatan_tindak_lanjut && (
                                                                        <p className="text-success mt-1.5 text-xs font-medium">
                                                                            Laporan: {a.catatan_tindak_lanjut}
                                                                        </p>
                                                                    )}
                                                                    {a.bukti_url && (
                                                                        <a
                                                                            href={a.bukti_url}
                                                                            className="text-primary mt-1 inline-flex items-center gap-1 text-xs hover:underline"
                                                                        >
                                                                            <FileDown className="h-3.5 w-3.5" aria-hidden="true" />
                                                                            <span>{a.bukti_nama}</span>
                                                                        </a>
                                                                    )}
                                                                </div>
                                                            ))}
                                                        </div>
                                                    )}
                                                </div>
                                            );
                                        })
                                    )}
                                </TabsContent>

                                <TabsContent value="riwayat" className="pt-4">
                                    <Timeline steps={langkahTimeline} />
                                </TabsContent>
                            </Tabs>
                        </div>
                    </div>

                    <div className="space-y-5">
                        {!selesai && disposisi_aktif_saya ? (
                            <section className="bg-card border-border space-y-5 rounded-2xl border p-5 shadow-xs">
                                <div>
                                    <h2 className="text-foreground text-base font-semibold">Tindak Lanjut Disposisi Saya</h2>
                                    <p className="bg-surface-subtle text-foreground mt-2 rounded-lg p-2.5 text-xs">
                                        Instruksi: {disposisi_aktif_saya.instruksi}
                                    </p>
                                </div>

                                <form
                                    onSubmit={(e) => {
                                        e.preventDefault();
                                        formSelesai.post(
                                            route('disposisi-surat.selesai', {
                                                suratMasuk: surat.id,
                                                disposisiSurat: disposisi_aktif_saya.id,
                                            }),
                                            { forceFormData: true, preserveScroll: true },
                                        );
                                    }}
                                    className="space-y-3"
                                >
                                    <p className="text-foreground text-sm font-medium">Selesaikan Cabang Disposisi Ini</p>
                                    <div className="space-y-1.5">
                                        <Label htmlFor="mandiri-tl-catatan">Laporan Hasil Tindak Lanjut (wajib)</Label>
                                        <textarea
                                            id="mandiri-tl-catatan"
                                            rows={3}
                                            value={formSelesai.data.catatan_tindak_lanjut}
                                            onChange={(e) => formSelesai.setData('catatan_tindak_lanjut', e.target.value)}
                                            placeholder="Tuliskan hasil pelaksanaan atau tindak lanjut..."
                                            className="border-input bg-background w-full rounded-md border px-3 py-2 text-sm"
                                        />
                                        {formSelesai.errors.catatan_tindak_lanjut && (
                                            <p className="text-destructive text-xs">{formSelesai.errors.catatan_tindak_lanjut}</p>
                                        )}
                                    </div>
                                    <UnggahBerkas
                                        label="Bukti Tindak Lanjut (opsional)"
                                        value={formSelesai.data.berkas_bukti}
                                        onChange={(file) => formSelesai.setData('berkas_bukti', file)}
                                    />
                                    <Button type="submit" className="h-11 w-full gap-1.5 sm:h-10" disabled={formSelesai.processing}>
                                        <CheckCircle2 className="h-4 w-4" aria-hidden="true" />
                                        <span>Tandai Cabang Selesai</span>
                                    </Button>
                                </form>

                                {internal_list.length > 0 && (
                                    <div className="border-border border-t pt-4">
                                        <button
                                            type="button"
                                            onClick={() => setTampilkanTeruskan((prev) => !prev)}
                                            className="text-primary text-xs font-medium hover:underline"
                                        >
                                            {tampilkanTeruskan ? 'Tutup form teruskan disposisi' : 'Atau teruskan disposisi ke pelaksana lain'}
                                        </button>

                                        {tampilkanTeruskan && (
                                            <form
                                                onSubmit={(e) => {
                                                    e.preventDefault();
                                                    formTeruskan.post(route('disposisi-surat.disposisi', surat.id), {
                                                        preserveScroll: true,
                                                        onSuccess: () => {
                                                            formTeruskan.reset('kepada_user_ids', 'instruksi', 'tenggat');
                                                            setTampilkanTeruskan(false);
                                                        },
                                                    });
                                                }}
                                                className="mt-3 space-y-3"
                                            >
                                                <div className="max-h-40 space-y-1 overflow-y-auto rounded-lg border p-2">
                                                    {internal_list.map((u) => (
                                                        <label
                                                            key={u.id}
                                                            className="hover:bg-surface-subtle flex min-h-10 cursor-pointer items-center gap-2 rounded px-1.5 py-1 text-sm"
                                                        >
                                                            <Checkbox
                                                                checked={formTeruskan.data.kepada_user_ids.includes(u.id)}
                                                                onCheckedChange={() =>
                                                                    formTeruskan.setData(
                                                                        'kepada_user_ids',
                                                                        toggleId(formTeruskan.data.kepada_user_ids, u.id),
                                                                    )
                                                                }
                                                            />
                                                            <span>
                                                                {u.name} <span className="text-muted-foreground text-xs">({u.peran})</span>
                                                            </span>
                                                        </label>
                                                    ))}
                                                </div>
                                                {formTeruskan.errors.kepada_user_ids && (
                                                    <p className="text-destructive text-xs">{formTeruskan.errors.kepada_user_ids}</p>
                                                )}
                                                <textarea
                                                    rows={2}
                                                    placeholder="Instruksi untuk pelaksana..."
                                                    value={formTeruskan.data.instruksi}
                                                    onChange={(e) => formTeruskan.setData('instruksi', e.target.value)}
                                                    className="border-input bg-background w-full rounded-md border px-3 py-2 text-sm"
                                                />
                                                {formTeruskan.errors.instruksi && (
                                                    <p className="text-destructive text-xs">{formTeruskan.errors.instruksi}</p>
                                                )}
                                                <Button type="submit" variant="outline" className="h-10 w-full gap-1.5" disabled={formTeruskan.processing}>
                                                    <Send className="h-4 w-4" aria-hidden="true" />
                                                    <span>Teruskan ke Pelaksana</span>
                                                </Button>
                                            </form>
                                        )}
                                    </div>
                                )}
                            </section>
                        ) : (
                            <section className="bg-card border-border rounded-2xl border p-5 shadow-xs">
                                <h2 className="text-foreground text-base font-semibold">Status Disposisi Anda</h2>
                                <p className="text-muted-foreground mt-1.5 text-xs">
                                    {selesai
                                        ? 'Surat masuk ini sudah selesai diproses.'
                                        : 'Tidak ada cabang disposisi aktif atas nama Anda yang sedang menunggu tindak lanjut pada surat ini.'}
                                </p>
                            </section>
                        )}
                    </div>
                </div>
            </div>
        </StandaloneAccountLayout>
    );
}
