import { EmptyState, InputCari } from '@/components/app';
import { BkuBulkBar } from '@/components/pkp/bku/bku-bulk-bar';
import { BkuFilterPopover } from '@/components/pkp/bku/bku-filter-popover';
import {
    bulanTahunDariYmd,
    formatDesimal2,
    formatInputDesimal,
    formatRpBulat,
    hariIniLokal,
    parseInputDesimal,
    tanggalPanjangDariYmd,
} from '@/components/pkp/bku/bku-helpers';
import { BkuPagination, type PaginationMeta } from '@/components/pkp/bku/bku-pagination';
import {
    AlertDialog,
    AlertDialogAction,
    AlertDialogCancel,
    AlertDialogContent,
    AlertDialogDescription,
    AlertDialogFooter,
    AlertDialogHeader,
    AlertDialogTitle,
} from '@/components/ui/alert-dialog';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { Dialog, DialogContent, DialogDescription, DialogFooter, DialogHeader, DialogTitle } from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { useDebouncedValue } from '@/hooks/use-debounce';
import AppLayout from '@/layouts/app-layout';
import { formatAngka } from '@/lib/format';
import { type BreadcrumbItem } from '@/types';
import { Head, router, useForm } from '@inertiajs/react';
import { Copy, Pencil, Plus, Printer, Trash2, X } from 'lucide-react';
import * as React from 'react';

type NotaItemRow = {
    id?: number;
    urut?: number;
    nama_perkiraan: string;
    harga_satuan: number;
    jumlah: number;
    satuan: string;
};

interface NotaRow {
    id: number;
    jenis: 'gaji' | 'mamin' | 'pendamping';
    no_resi: string;
    tanggal: string;
    tanggal_label: string;
    nama: string;
    jabatan: string;
    divisi: string;
    asnaf: string;
    kegiatan: string;
    waktu: string;
    sumber_dana: string;
    total: number;
    diperiksa_nama: string;
    diperiksa_jabatan: string;
    mengetahui1_nama: string;
    mengetahui1_jabatan: string;
    mengetahui2_nama: string;
    mengetahui2_jabatan: string;
    disetujui_nama: string;
    disetujui_jabatan: string;
    pengaju_nama: string;
    pengaju_jabatan: string;
    items: NotaItemRow[];
}

interface NotaConfig {
    jenis: 'gaji' | 'mamin' | 'pendamping';
    judul: string;
    subjudul: string;
    daftar_judul: string;
    placeholder_perkiraan: string;
    kegiatan_prefix: string;
    pakai_bulan_lalu: boolean;
    klik_baris: 'edit' | 'cetak';
    defaults: {
        nama: string;
        jabatan: string;
        divisi: string;
        asnaf: string;
        sumber_dana: string;
        diperiksa_nama: string;
        diperiksa_jabatan: string;
        mengetahui1_nama: string;
        mengetahui1_jabatan: string;
        mengetahui2_nama: string;
        mengetahui2_jabatan: string;
        disetujui_nama: string;
        disetujui_jabatan: string;
        pengaju_nama: string;
        pengaju_jabatan: string;
        items: { nama_perkiraan: string; harga_satuan: string | number; jumlah: number; satuan: string }[];
    };
}

interface Props {
    config: NotaConfig;
    items: NotaRow[];
    edit_item: NotaRow | null;
    pagination: PaginationMeta;
    filter: {
        search: string;
        dari: string;
        sampai: string;
        bulan: string;
        per_page: number;
    };
    akses: {
        boleh_kelola: boolean;
    };
}

interface FormItemInput {
    nama_perkiraan: string;
    hargaStr: string;
    jumlahStr: string;
    satuan: string;
}

const REGEX_AKHIR_BULAN =
    /\b(Januari|Februari|Maret|April|Mei|Juni|Juli|Agustus|September|Oktober|November|Desember)\s+\d{4}\s*$/i;

function formatRpNota(n: number): string {
    if (Math.abs(n - Math.round(n)) > 0.001) {
        return `Rp ${formatDesimal2(n)}`;
    }
    return formatRpBulat(n);
}

function angkaKeInputDesimal(n: number | string): string {
    if (n === '' || n === null || n === undefined) return '';
    const v = typeof n === 'number' ? n : parseFloat(String(n));
    if (!Number.isFinite(v) || v <= 0) return '';
    return formatInputDesimal(String(v).replace('.', ','));
}

export default function BkuNotaIndex({ config, items, edit_item, pagination, filter, akses }: Props) {
    const baseUrl = `/pkp/keuangan/nota/${config.jenis}`;

    const breadcrumbs: BreadcrumbItem[] = [
        { title: 'PKP', href: '/pkp' },
        { title: 'Keuangan', href: '/pkp/keuangan' },
        { title: config.judul, href: baseUrl },
    ];

    const [search, setSearch] = React.useState(filter.search ?? '');
    const debouncedSearch = useDebouncedValue(search, 500);
    const firstRender = React.useRef(true);

    const [fDari, setFDari] = React.useState(filter.dari ?? '');
    const [fSampai, setFSampai] = React.useState(filter.sampai ?? '');
    const [fBulan, setFBulan] = React.useState(filter.bulan ?? '');

    React.useEffect(() => {
        setFDari(filter.dari ?? '');
        setFSampai(filter.sampai ?? '');
        setFBulan(filter.bulan ?? '');
    }, [filter.dari, filter.sampai, filter.bulan]);

    const [selectedIds, setSelectedIds] = React.useState<number[]>([]);
    const [modalOpen, setModalOpen] = React.useState(false);
    const [modalMode, setModalMode] = React.useState<'buat' | 'ubah' | 'salin'>('buat');
    const [hapusDialogOpen, setHapusDialogOpen] = React.useState(false);

    const [waktuManual, setWaktuManual] = React.useState(false);
    const [kegiatanManual, setKegiatanManual] = React.useState(false);
    const [formItems, setFormItems] = React.useState<FormItemInput[]>([]);

    const form = useForm({
        id: '' as string | number,
        no_resi: '',
        tanggal: hariIniLokal(),
        nama: config.defaults.nama,
        jabatan: config.defaults.jabatan,
        divisi: config.defaults.divisi,
        asnaf: config.defaults.asnaf,
        kegiatan: '',
        waktu: '',
        sumber_dana: config.defaults.sumber_dana,
        diperiksa_nama: config.defaults.diperiksa_nama,
        diperiksa_jabatan: config.defaults.diperiksa_jabatan,
        mengetahui1_nama: config.defaults.mengetahui1_nama,
        mengetahui1_jabatan: config.defaults.mengetahui1_jabatan,
        mengetahui2_nama: config.defaults.mengetahui2_nama,
        mengetahui2_jabatan: config.defaults.mengetahui2_jabatan,
        disetujui_nama: config.defaults.disetujui_nama,
        disetujui_jabatan: config.defaults.disetujui_jabatan,
        pengaju_nama: config.defaults.pengaju_nama,
        pengaju_jabatan: config.defaults.pengaju_jabatan,
        items: [] as NotaItemRow[],
    });

    React.useEffect(() => {
        setSelectedIds([]);
    }, [items, config.jenis]);

    const navigasiFilter = React.useCallback(
        (override: Partial<{ search: string; dari: string; sampai: string; bulan: string; page: number; per_page: number }> = {}) => {
            const q: Record<string, string | number> = {
                per_page: override.per_page ?? filter.per_page,
            };
            const s = override.search !== undefined ? override.search : debouncedSearch;
            const d1 = override.dari !== undefined ? override.dari : filter.dari;
            const d2 = override.sampai !== undefined ? override.sampai : filter.sampai;
            const bln = override.bulan !== undefined ? override.bulan : filter.bulan;

            if (s.trim()) q.search = s.trim();
            if (d1) q.dari = d1;
            if (d2) q.sampai = d2;
            if (bln) q.bulan = bln;
            if (override.page && override.page > 1) q.page = override.page;

            router.get(baseUrl, q, { preserveState: true, preserveScroll: true, replace: true });
        },
        [baseUrl, debouncedSearch, filter],
    );

    React.useEffect(() => {
        if (firstRender.current) {
            firstRender.current = false;
            return;
        }
        navigasiFilter({ search: debouncedSearch, page: 1 });
        // eslint-disable-next-line react-hooks/exhaustive-deps
    }, [debouncedSearch]);

    const bukaBuat = () => {
        const today = hariIniLokal();
        form.clearErrors();
        setModalMode('buat');
        setWaktuManual(false);
        setKegiatanManual(false);
        setFormItems(
            config.defaults.items.map((it) => ({
                nama_perkiraan: it.nama_perkiraan,
                hargaStr: angkaKeInputDesimal(it.harga_satuan),
                jumlahStr: String(it.jumlah || 1),
                satuan: it.satuan || 'Paket',
            })),
        );
        form.setData({
            id: '',
            no_resi: '',
            tanggal: today,
            nama: config.defaults.nama,
            jabatan: config.defaults.jabatan,
            divisi: config.defaults.divisi,
            asnaf: config.defaults.asnaf,
            kegiatan: `${config.kegiatan_prefix}${bulanTahunDariYmd(today, config.pakai_bulan_lalu)}`,
            waktu: tanggalPanjangDariYmd(today),
            sumber_dana: config.defaults.sumber_dana,
            diperiksa_nama: config.defaults.diperiksa_nama,
            diperiksa_jabatan: config.defaults.diperiksa_jabatan,
            mengetahui1_nama: config.defaults.mengetahui1_nama,
            mengetahui1_jabatan: config.defaults.mengetahui1_jabatan,
            mengetahui2_nama: config.defaults.mengetahui2_nama,
            mengetahui2_jabatan: config.defaults.mengetahui2_jabatan,
            disetujui_nama: config.defaults.disetujui_nama,
            disetujui_jabatan: config.defaults.disetujui_jabatan,
            pengaju_nama: config.defaults.pengaju_nama,
            pengaju_jabatan: config.defaults.pengaju_jabatan,
            items: [],
        });
        setModalOpen(true);
    };

    const bukaUbah = React.useCallback(
        (row: NotaRow) => {
            form.clearErrors();
            setModalMode('ubah');
            setWaktuManual(true);
            setKegiatanManual(true);
            setFormItems(
                row.items.length > 0
                    ? row.items.map((it) => ({
                          nama_perkiraan: it.nama_perkiraan,
                          hargaStr: angkaKeInputDesimal(it.harga_satuan),
                          jumlahStr: angkaKeInputDesimal(it.jumlah) || '1',
                          satuan: it.satuan || 'Paket',
                      }))
                    : [{ nama_perkiraan: '', hargaStr: '', jumlahStr: '1', satuan: 'Paket' }],
            );
            form.setData({
                id: row.id,
                no_resi: row.no_resi,
                tanggal: row.tanggal || hariIniLokal(),
                nama: row.nama,
                jabatan: row.jabatan,
                divisi: row.divisi,
                asnaf: row.asnaf,
                kegiatan: row.kegiatan,
                waktu: row.waktu,
                sumber_dana: row.sumber_dana,
                diperiksa_nama: row.diperiksa_nama,
                diperiksa_jabatan: row.diperiksa_jabatan,
                mengetahui1_nama: row.mengetahui1_nama,
                mengetahui1_jabatan: row.mengetahui1_jabatan,
                mengetahui2_nama: row.mengetahui2_nama,
                mengetahui2_jabatan: row.mengetahui2_jabatan,
                disetujui_nama: row.disetujui_nama,
                disetujui_jabatan: row.disetujui_jabatan,
                pengaju_nama: row.pengaju_nama,
                pengaju_jabatan: row.pengaju_jabatan,
                items: row.items,
            });
            setModalOpen(true);
        },
        // eslint-disable-next-line react-hooks/exhaustive-deps
        [],
    );

    const bukaSalin = (row: NotaRow) => {
        const today = hariIniLokal();
        const bulanBaru = bulanTahunDariYmd(today, config.pakai_bulan_lalu);
        const kegiatanBaru = REGEX_AKHIR_BULAN.test(row.kegiatan)
            ? row.kegiatan.replace(REGEX_AKHIR_BULAN, bulanBaru)
            : row.kegiatan || `${config.kegiatan_prefix}${bulanBaru}`;

        form.clearErrors();
        setModalMode('salin');
        setWaktuManual(false);
        setKegiatanManual(false);
        setFormItems(
            row.items.length > 0
                ? row.items.map((it) => ({
                      nama_perkiraan: it.nama_perkiraan,
                      hargaStr: angkaKeInputDesimal(it.harga_satuan),
                      jumlahStr: angkaKeInputDesimal(it.jumlah) || '1',
                      satuan: it.satuan || 'Paket',
                  }))
                : [{ nama_perkiraan: '', hargaStr: '', jumlahStr: '1', satuan: 'Paket' }],
        );
        form.setData({
            id: '',
            no_resi: '',
            tanggal: today,
            nama: row.nama,
            jabatan: row.jabatan,
            divisi: row.divisi,
            asnaf: row.asnaf,
            kegiatan: kegiatanBaru,
            waktu: tanggalPanjangDariYmd(today),
            sumber_dana: row.sumber_dana,
            diperiksa_nama: row.diperiksa_nama,
            diperiksa_jabatan: row.diperiksa_jabatan,
            mengetahui1_nama: row.mengetahui1_nama,
            mengetahui1_jabatan: row.mengetahui1_jabatan,
            mengetahui2_nama: row.mengetahui2_nama,
            mengetahui2_jabatan: row.mengetahui2_jabatan,
            disetujui_nama: row.disetujui_nama,
            disetujui_jabatan: row.disetujui_jabatan,
            pengaju_nama: row.pengaju_nama,
            pengaju_jabatan: row.pengaju_jabatan,
            items: [],
        });
        setModalOpen(true);
    };

    React.useEffect(() => {
        if (edit_item && akses.boleh_kelola) {
            bukaUbah(edit_item);
        }
    }, [edit_item, akses.boleh_kelola, bukaUbah]);

    const ubahTanggal = (newDate: string) => {
        form.setData('tanggal', newDate);
        if (!/^\d{4}-\d{2}-\d{2}$/.test(newDate)) return;
        if (!waktuManual) {
            form.setData('waktu', tanggalPanjangDariYmd(newDate));
        }
        if (!kegiatanManual) {
            const bulanBaru = bulanTahunDariYmd(newDate, config.pakai_bulan_lalu);
            const cur = form.data.kegiatan;
            const nextKeg = REGEX_AKHIR_BULAN.test(cur)
                ? cur.replace(REGEX_AKHIR_BULAN, bulanBaru)
                : `${config.kegiatan_prefix}${bulanBaru}`;
            form.setData('kegiatan', nextKeg);
        }
    };

    const totalForm = React.useMemo(
        () =>
            formItems.reduce((acc, it) => {
                const h = parseInputDesimal(it.hargaStr);
                const j = parseInputDesimal(it.jumlahStr);
                return acc + Math.round(h * j * 100) / 100;
            }, 0),
        [formItems],
    );

    const submitForm = (e: React.FormEvent) => {
        e.preventDefault();
        const itemsPayload: NotaItemRow[] = formItems
            .map((it) => ({
                nama_perkiraan: it.nama_perkiraan.trim(),
                harga_satuan: parseInputDesimal(it.hargaStr),
                jumlah: parseInputDesimal(it.jumlahStr),
                satuan: it.satuan.trim(),
            }))
            .filter((it) => it.nama_perkiraan !== '' || it.harga_satuan > 0);

        form.transform((d) => ({ ...d, items: itemsPayload }));
        form.post(baseUrl, {
            preserveScroll: true,
            onSuccess: () => {
                setModalOpen(false);
                setSelectedIds([]);
            },
        });
    };

    const konfirmasiHapus = () => {
        router.delete(`${baseUrl}/massal`, {
            data: { ids: selectedIds },
            preserveScroll: true,
            onSuccess: () => {
                setHapusDialogOpen(false);
                setSelectedIds([]);
            },
        });
    };

    const activeFilterCount = [filter.dari, filter.sampai, filter.bulan].filter(Boolean).length;
    const semuaTerpilih = items.length > 0 && selectedIds.length === items.length;
    const sebagianTerpilih = selectedIds.length > 0 && selectedIds.length < items.length;
    const totalTerpilih = React.useMemo(
        () => items.filter((r) => selectedIds.includes(r.id)).reduce((acc, r) => acc + r.total, 0),
        [items, selectedIds],
    );

    const klikBaris = (row: NotaRow) => {
        if (config.klik_baris === 'cetak' || !akses.boleh_kelola) {
            window.open(`${baseUrl}/${row.id}/cetak`, '_blank');
        } else {
            bukaUbah(row);
        }
    };

    return (
        <AppLayout breadcrumbs={breadcrumbs}>
            <Head title={config.judul} />

            <div className="mx-auto flex w-full max-w-[1400px] flex-1 flex-col gap-4 p-4 sm:p-6">
                {/* HEADER */}
                <div className="flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <h1 className="font-display text-foreground text-xl font-semibold tracking-tight sm:text-[22px]">{config.judul}</h1>
                        <p className="text-muted-foreground mt-0.5 text-sm">{config.subjudul}</p>
                    </div>
                    {akses.boleh_kelola && (
                        <Button type="button" className="h-10 gap-1.5 sm:h-9" onClick={bukaBuat}>
                            <Plus className="h-4 w-4" aria-hidden="true" />
                            <span>Buat Nota</span>
                        </Button>
                    )}
                </div>

                {/* PANEL DAFTAR */}
                <section className="bg-card border-border overflow-hidden rounded-2xl border shadow-xs">
                    <div className="border-border flex flex-wrap items-center justify-between gap-3 border-b px-4 py-3.5">
                        <div className="flex items-center gap-2">
                            <h2 className="text-foreground text-sm font-semibold">{config.daftar_judul}</h2>
                            <span className="bg-surface-subtle text-muted-foreground rounded-full px-2.5 py-0.5 text-xs font-semibold tabular-nums">
                                {formatAngka(pagination.total)} data
                            </span>
                        </div>

                        <div className="flex flex-wrap items-center gap-2">
                            <div className="w-full sm:w-56">
                                <InputCari value={search} onChange={setSearch} placeholder="Cari nama, kegiatan, perkiraan..." />
                            </div>

                            <BkuFilterPopover
                                activeCount={activeFilterCount}
                                title={`Filter ${config.judul}`}
                                onApply={() => navigasiFilter({ dari: fDari, sampai: fSampai, bulan: fBulan, page: 1 })}
                                onReset={() => {
                                    setFDari('');
                                    setFSampai('');
                                    setFBulan('');
                                    navigasiFilter({ dari: '', sampai: '', bulan: '', page: 1 });
                                }}
                            >
                                <div className="grid grid-cols-2 gap-2.5">
                                    <div className="space-y-1">
                                        <Label htmlFor="nt-f-dari" className="text-xs">
                                            Dari Tanggal
                                        </Label>
                                        <Input
                                            id="nt-f-dari"
                                            type="date"
                                            value={fDari}
                                            onChange={(e) => {
                                                setFDari(e.target.value);
                                                if (e.target.value) setFBulan('');
                                            }}
                                            className="h-9 text-xs"
                                        />
                                    </div>
                                    <div className="space-y-1">
                                        <Label htmlFor="nt-f-sampai" className="text-xs">
                                            Sampai Tanggal
                                        </Label>
                                        <Input
                                            id="nt-f-sampai"
                                            type="date"
                                            value={fSampai}
                                            onChange={(e) => {
                                                setFSampai(e.target.value);
                                                if (e.target.value) setFBulan('');
                                            }}
                                            className="h-9 text-xs"
                                        />
                                    </div>
                                </div>
                                <div className="space-y-1">
                                    <Label htmlFor="nt-f-bulan" className="text-xs">
                                        Bulan
                                    </Label>
                                    <Input
                                        id="nt-f-bulan"
                                        type="month"
                                        value={fBulan}
                                        onChange={(e) => {
                                            setFBulan(e.target.value);
                                            if (e.target.value) {
                                                setFDari('');
                                                setFSampai('');
                                            }
                                        }}
                                        className="h-9 text-xs"
                                    />
                                </div>
                            </BkuFilterPopover>
                        </div>
                    </div>

                    <BkuBulkBar
                        count={selectedIds.length}
                        totalNominal={totalTerpilih}
                        totalLabel={`Total ${formatRpNota(totalTerpilih)}`}
                        onCancel={() => setSelectedIds([])}
                    >
                        {selectedIds.length === 1 && (
                            <>
                                <Button asChild type="button" size="sm" variant="secondary" className="h-9 gap-1 sm:h-8">
                                    <a href={`${baseUrl}/${selectedIds[0]}/cetak`} target="_blank" rel="noreferrer">
                                        <Printer className="h-3.5 w-3.5" aria-hidden="true" />
                                        <span>Cetak</span>
                                    </a>
                                </Button>
                                {akses.boleh_kelola && (
                                    <>
                                        <Button
                                            type="button"
                                            size="sm"
                                            variant="secondary"
                                            className="h-9 gap-1 sm:h-8"
                                            onClick={() => {
                                                const row = items.find((r) => r.id === selectedIds[0]);
                                                if (row) bukaSalin(row);
                                            }}
                                        >
                                            <Copy className="h-3.5 w-3.5" aria-hidden="true" />
                                            <span>Salin</span>
                                        </Button>
                                        <Button
                                            type="button"
                                            size="sm"
                                            variant="secondary"
                                            className="h-9 gap-1 sm:h-8"
                                            onClick={() => {
                                                const row = items.find((r) => r.id === selectedIds[0]);
                                                if (row) bukaUbah(row);
                                            }}
                                        >
                                            <Pencil className="h-3.5 w-3.5" aria-hidden="true" />
                                            <span>Ubah</span>
                                        </Button>
                                    </>
                                )}
                            </>
                        )}
                        {akses.boleh_kelola && (
                            <Button
                                type="button"
                                size="sm"
                                variant="destructive"
                                className="h-9 gap-1 sm:h-8"
                                onClick={() => setHapusDialogOpen(true)}
                            >
                                <Trash2 className="h-3.5 w-3.5" aria-hidden="true" />
                                <span>Hapus</span>
                            </Button>
                        )}
                    </BkuBulkBar>

                    {items.length === 0 ? (
                        <div className="p-6">
                            <EmptyState
                                title={`Belum ada ${config.judul.toLowerCase()}`}
                                description={
                                    filter.search || activeFilterCount > 0
                                        ? 'Tidak ada nota yang cocok dengan kata kunci atau filter aktif.'
                                        : 'Buat nota pengajuan baru menggunakan tombol Buat Nota di kanan atas.'
                                }
                                actionLabel={akses.boleh_kelola && !filter.search && activeFilterCount === 0 ? 'Buat Nota' : undefined}
                                onAction={akses.boleh_kelola && !filter.search && activeFilterCount === 0 ? bukaBuat : undefined}
                            />
                        </div>
                    ) : (
                        <>
                            <div className="overflow-x-auto">
                                <table className="w-full min-w-[880px] border-collapse text-sm">
                                    <thead className="bg-surface-subtle">
                                        <tr className="border-border text-muted-foreground border-b text-left text-[11px] font-semibold tracking-wider uppercase">
                                            <th className="w-10 px-3.5 py-3">
                                                <Checkbox
                                                    aria-label="Pilih semua nota"
                                                    checked={semuaTerpilih ? true : sebagianTerpilih ? 'indeterminate' : false}
                                                    onCheckedChange={(v) => setSelectedIds(v ? items.map((r) => r.id) : [])}
                                                />
                                            </th>
                                            <th className="w-12 px-3 py-3">No</th>
                                            <th className="w-28 px-3 py-3">Tanggal</th>
                                            <th className="min-w-[170px] px-3 py-3">Pengaju &amp; Divisi</th>
                                            <th className="min-w-[240px] px-3 py-3">Kegiatan &amp; Waktu</th>
                                            <th className="w-32 px-3 py-3">Sumber Dana</th>
                                            <th className="w-36 px-3 py-3 text-right">Total (Rp)</th>
                                            <th className="w-16 px-3.5 py-3 text-right">Cetak</th>
                                        </tr>
                                    </thead>
                                    <tbody className="divide-border divide-y">
                                        {items.map((row, idx) => {
                                            const checked = selectedIds.includes(row.id);
                                            return (
                                                <tr
                                                    key={row.id}
                                                    onClick={() => klikBaris(row)}
                                                    className={`hover:bg-surface-subtle cursor-pointer transition-colors ${checked ? 'bg-primary-soft/50' : ''}`}
                                                >
                                                    <td className="px-3.5 py-3" onClick={(e) => e.stopPropagation()}>
                                                        <Checkbox
                                                            aria-label={`Pilih nota ${row.kegiatan || row.id}`}
                                                            checked={checked}
                                                            onCheckedChange={(v) =>
                                                                setSelectedIds((prev) =>
                                                                    v ? [...prev, row.id] : prev.filter((x) => x !== row.id),
                                                                )
                                                            }
                                                        />
                                                    </td>
                                                    <td className="text-muted-foreground px-3 py-3 text-xs tabular-nums">
                                                        {pagination.from + idx}
                                                    </td>
                                                    <td className="text-muted-foreground px-3 py-3 text-xs whitespace-nowrap tabular-nums">
                                                        {row.tanggal_label === '—' ? '-' : row.tanggal_label}
                                                    </td>
                                                    <td className="px-3 py-3">
                                                        <p className="text-foreground text-xs font-semibold">{row.nama || '-'}</p>
                                                        <p className="text-muted-foreground mt-0.5 text-[11px]">
                                                            {row.jabatan}
                                                            {row.divisi ? ` (${row.divisi})` : ''}
                                                        </p>
                                                    </td>
                                                    <td className="px-3 py-3 text-xs">
                                                        <p className="text-foreground font-medium">{row.kegiatan || '-'}</p>
                                                        <p className="text-muted-foreground mt-0.5 text-[11px]">
                                                            {row.waktu || '-'} ({row.items.length} item)
                                                        </p>
                                                    </td>
                                                    <td className="px-3 py-3 text-xs">
                                                        <span className="bg-surface-subtle border-border text-foreground inline-block rounded-full border px-2.5 py-0.5 text-[11px] font-medium">
                                                            {row.sumber_dana || '-'}
                                                        </span>
                                                    </td>
                                                    <td className="text-foreground px-3 py-3 text-right text-xs font-semibold whitespace-nowrap tabular-nums">
                                                        {formatRpNota(row.total)}
                                                    </td>
                                                    <td className="px-3.5 py-3 text-right" onClick={(e) => e.stopPropagation()}>
                                                        <Button asChild type="button" variant="ghost" size="icon" className="h-8 w-8">
                                                            <a
                                                                href={`${baseUrl}/${row.id}/cetak`}
                                                                target="_blank"
                                                                rel="noreferrer"
                                                                aria-label={`Cetak ${config.judul} #${row.id}`}
                                                            >
                                                                <Printer className="h-4 w-4" aria-hidden="true" />
                                                            </a>
                                                        </Button>
                                                    </td>
                                                </tr>
                                            );
                                        })}
                                    </tbody>
                                </table>
                            </div>

                            <BkuPagination
                                meta={pagination}
                                perPageOptions={[10, 20, 50, 100]}
                                onPageChange={(p) => navigasiFilter({ page: p })}
                                onPerPageChange={(pp) => navigasiFilter({ per_page: pp, page: 1 })}
                            />
                        </>
                    )}
                </section>
            </div>

            {/* MODAL FORM NOTA */}
            <Dialog open={modalOpen} onOpenChange={setModalOpen}>
                <DialogContent className="max-h-[92vh] overflow-y-auto sm:max-w-[800px]">
                    <form onSubmit={submitForm} className="space-y-4">
                        <DialogHeader>
                            <DialogTitle>
                                {modalMode === 'ubah'
                                    ? `Ubah ${config.judul}`
                                    : modalMode === 'salin'
                                      ? `Salin ${config.judul}`
                                      : `Buat ${config.judul}`}
                            </DialogTitle>
                            <DialogDescription>Lengkapi data pengajuan permohonan dana dan daftar rincian perkiraan.</DialogDescription>
                        </DialogHeader>

                        <div className="grid grid-cols-1 gap-3 sm:grid-cols-3">
                            <div className="space-y-1.5">
                                <Label htmlFor="nt-resi">No. Resi</Label>
                                <Input
                                    id="nt-resi"
                                    placeholder="Opsional"
                                    value={form.data.no_resi}
                                    onChange={(e) => form.setData('no_resi', e.target.value)}
                                />
                            </div>
                            <div className="space-y-1.5">
                                <Label htmlFor="nt-tgl">
                                    Tanggal <span className="text-destructive">*</span>
                                </Label>
                                <Input
                                    id="nt-tgl"
                                    type="date"
                                    required
                                    value={form.data.tanggal}
                                    onChange={(e) => ubahTanggal(e.target.value)}
                                />
                            </div>
                            <div className="space-y-1.5">
                                <Label htmlFor="nt-sumber">Sumber Dana</Label>
                                <Input
                                    id="nt-sumber"
                                    value={form.data.sumber_dana}
                                    onChange={(e) => form.setData('sumber_dana', e.target.value)}
                                />
                            </div>

                            <div className="space-y-1.5">
                                <Label htmlFor="nt-nama">Nama Pengaju</Label>
                                <Input id="nt-nama" value={form.data.nama} onChange={(e) => form.setData('nama', e.target.value)} />
                            </div>
                            <div className="space-y-1.5">
                                <Label htmlFor="nt-jabatan">Jabatan</Label>
                                <Input id="nt-jabatan" value={form.data.jabatan} onChange={(e) => form.setData('jabatan', e.target.value)} />
                            </div>
                            <div className="space-y-1.5">
                                <Label htmlFor="nt-divisi">Divisi / Bagian</Label>
                                <Input id="nt-divisi" value={form.data.divisi} onChange={(e) => form.setData('divisi', e.target.value)} />
                            </div>

                            <div className="space-y-1.5">
                                <Label htmlFor="nt-asnaf">Asnaf</Label>
                                <Input id="nt-asnaf" value={form.data.asnaf} onChange={(e) => form.setData('asnaf', e.target.value)} />
                            </div>
                            <div className="space-y-1.5 sm:col-span-2">
                                <Label htmlFor="nt-waktu">Waktu Pelaksanaan</Label>
                                <Input
                                    id="nt-waktu"
                                    value={form.data.waktu}
                                    onChange={(e) => {
                                        setWaktuManual(true);
                                        form.setData('waktu', e.target.value);
                                    }}
                                />
                            </div>

                            <div className="space-y-1.5 sm:col-span-3">
                                <Label htmlFor="nt-kegiatan">Nama Kegiatan</Label>
                                <Input
                                    id="nt-kegiatan"
                                    value={form.data.kegiatan}
                                    onChange={(e) => {
                                        setKegiatanManual(true);
                                        form.setData('kegiatan', e.target.value);
                                    }}
                                />
                            </div>
                        </div>

                        {/* RINCIAN PERKIRAAN */}
                        <div className="bg-surface-subtle border-border space-y-2.5 rounded-xl border p-3.5">
                            <div className="flex flex-wrap items-center justify-between gap-2">
                                <h3 className="text-foreground text-xs font-semibold">Rincian Perkiraan</h3>
                                <Button
                                    type="button"
                                    size="sm"
                                    variant="outline"
                                    className="h-8 gap-1 text-xs"
                                    onClick={() =>
                                        setFormItems((prev) => [...prev, { nama_perkiraan: '', hargaStr: '', jumlahStr: '1', satuan: 'Paket' }])
                                    }
                                >
                                    <Plus className="h-3.5 w-3.5" aria-hidden="true" />
                                    <span>Tambah Baris</span>
                                </Button>
                            </div>

                            <div className="space-y-2">
                                {formItems.map((it, idx) => {
                                    const sub = Math.round(parseInputDesimal(it.hargaStr) * parseInputDesimal(it.jumlahStr) * 100) / 100;
                                    return (
                                        <div
                                            key={idx}
                                            className="grid grid-cols-1 items-center gap-2 sm:grid-cols-[1fr_135px_72px_86px_115px_34px]"
                                        >
                                            <Input
                                                aria-label={`Nama perkiraan ${idx + 1}`}
                                                placeholder={config.placeholder_perkiraan}
                                                value={it.nama_perkiraan}
                                                onChange={(e) =>
                                                    setFormItems((prev) =>
                                                        prev.map((row, i) => (i === idx ? { ...row, nama_perkiraan: e.target.value } : row)),
                                                    )
                                                }
                                            />
                                            <Input
                                                aria-label={`Harga satuan ${idx + 1}`}
                                                inputMode="decimal"
                                                placeholder="Harga satuan"
                                                className="text-right tabular-nums"
                                                value={it.hargaStr}
                                                onChange={(e) => {
                                                    const fmt = formatInputDesimal(e.target.value);
                                                    setFormItems((prev) =>
                                                        prev.map((row, i) => (i === idx ? { ...row, hargaStr: fmt } : row)),
                                                    );
                                                }}
                                            />
                                            <Input
                                                aria-label={`Jumlah ${idx + 1}`}
                                                inputMode="decimal"
                                                placeholder="Jml"
                                                className="text-right tabular-nums"
                                                value={it.jumlahStr}
                                                onChange={(e) => {
                                                    const fmt = formatInputDesimal(e.target.value);
                                                    setFormItems((prev) =>
                                                        prev.map((row, i) => (i === idx ? { ...row, jumlahStr: fmt } : row)),
                                                    );
                                                }}
                                            />
                                            <Input
                                                aria-label={`Satuan ${idx + 1}`}
                                                placeholder="Satuan"
                                                value={it.satuan}
                                                onChange={(e) =>
                                                    setFormItems((prev) =>
                                                        prev.map((row, i) => (i === idx ? { ...row, satuan: e.target.value } : row)),
                                                    )
                                                }
                                            />
                                            <span className="text-foreground text-right text-xs font-semibold whitespace-nowrap tabular-nums">
                                                {formatRpNota(sub)}
                                            </span>
                                            <Button
                                                type="button"
                                                variant="ghost"
                                                size="icon"
                                                className="text-muted-foreground hover:text-destructive h-8 w-8"
                                                aria-label={`Hapus baris ${idx + 1}`}
                                                disabled={formItems.length <= 1}
                                                onClick={() => setFormItems((prev) => prev.filter((_, i) => i !== idx))}
                                            >
                                                <X className="h-4 w-4" aria-hidden="true" />
                                            </Button>
                                        </div>
                                    );
                                })}
                            </div>

                            <div className="border-border flex items-center justify-between border-t pt-2 text-xs font-semibold">
                                <span className="text-muted-foreground">Total Pengajuan</span>
                                <span className="text-primary text-sm tabular-nums">{formatRpNota(totalForm)}</span>
                            </div>
                            {form.errors.items && <p className="text-destructive text-xs">{form.errors.items}</p>}
                        </div>

                        {/* 5 PASANG PENANDATANGAN */}
                        <div className="space-y-2">
                            <h3 className="text-foreground text-xs font-semibold">Penandatangan</h3>
                            <div className="grid grid-cols-1 gap-2.5 sm:grid-cols-2">
                                {(
                                    [
                                        ['Diperiksa Oleh', 'diperiksa_nama', 'diperiksa_jabatan'],
                                        ['Mengetahui 1', 'mengetahui1_nama', 'mengetahui1_jabatan'],
                                        ['Mengetahui 2', 'mengetahui2_nama', 'mengetahui2_jabatan'],
                                        ['Disetujui Oleh', 'disetujui_nama', 'disetujui_jabatan'],
                                        ['Yang Mengajukan', 'pengaju_nama', 'pengaju_jabatan'],
                                    ] as const
                                ).map(([judul, namaKey, jabKey]) => (
                                    <div key={namaKey} className="border-border rounded-xl border p-2.5">
                                        <p className="text-muted-foreground mb-1.5 text-[11px] font-semibold">{judul}</p>
                                        <div className="grid grid-cols-2 gap-2">
                                            <Input
                                                aria-label={`${judul} nama`}
                                                placeholder="Nama"
                                                className="h-8 text-xs"
                                                value={form.data[namaKey]}
                                                onChange={(e) => form.setData(namaKey, e.target.value)}
                                            />
                                            <Input
                                                aria-label={`${judul} jabatan`}
                                                placeholder="Jabatan"
                                                className="h-8 text-xs"
                                                value={form.data[jabKey]}
                                                onChange={(e) => form.setData(jabKey, e.target.value)}
                                            />
                                        </div>
                                    </div>
                                ))}
                            </div>
                        </div>

                        <DialogFooter>
                            <Button type="button" variant="outline" onClick={() => setModalOpen(false)}>
                                Batal
                            </Button>
                            <Button type="submit" disabled={form.processing}>
                                {form.processing ? 'Menyimpan...' : 'Simpan Nota'}
                            </Button>
                        </DialogFooter>
                    </form>
                </DialogContent>
            </Dialog>

            {/* KONFIRMASI HAPUS */}
            <AlertDialog open={hapusDialogOpen} onOpenChange={setHapusDialogOpen}>
                <AlertDialogContent>
                    <AlertDialogHeader>
                        <AlertDialogTitle>Hapus {selectedIds.length} nota?</AlertDialogTitle>
                        <AlertDialogDescription>
                            Nota terpilih akan dihapus dari daftar {config.judul.toLowerCase()}.
                        </AlertDialogDescription>
                    </AlertDialogHeader>
                    <AlertDialogFooter>
                        <AlertDialogCancel>Batal</AlertDialogCancel>
                        <AlertDialogAction onClick={konfirmasiHapus} className="bg-destructive text-destructive-foreground hover:bg-destructive/90">
                            Hapus Nota
                        </AlertDialogAction>
                    </AlertDialogFooter>
                </AlertDialogContent>
            </AlertDialog>
        </AppLayout>
    );
}
