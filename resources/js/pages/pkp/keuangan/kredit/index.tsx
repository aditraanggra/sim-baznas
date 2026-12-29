import { EmptyState, InputCari, NominalRupiah } from '@/components/app';
import { BkuBulkBar } from '@/components/pkp/bku/bku-bulk-bar';
import { BkuFilterPopover } from '@/components/pkp/bku/bku-filter-popover';
import {
    badgeJenisDanaClass,
    formatBankLabel,
    formatInputRibuan,
    formatRpBulat,
    hariIniLokal,
    parseInputRibuan,
    splitBank,
} from '@/components/pkp/bku/bku-helpers';
import { BkuKwitansiModal, type KwitansiData } from '@/components/pkp/bku/bku-kwitansi-modal';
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
import { Combobox, type ComboboxOption } from '@/components/ui/combobox';
import { Dialog, DialogContent, DialogDescription, DialogFooter, DialogHeader, DialogTitle } from '@/components/ui/dialog';
import { DropdownMenu, DropdownMenuContent, DropdownMenuItem, DropdownMenuTrigger } from '@/components/ui/dropdown-menu';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';
import { useDebouncedValue } from '@/hooks/use-debounce';
import AppLayout from '@/layouts/app-layout';
import { formatAngka } from '@/lib/format';
import { type BreadcrumbItem } from '@/types';
import { Head, Link, router, useForm } from '@inertiajs/react';
import {
    ArrowDownLeft,
    ArrowUpRight,
    Download,
    FileSpreadsheet,
    MoreHorizontal,
    Pencil,
    Plus,
    Printer,
    Receipt,
    Trash2,
    Upload,
    Wallet,
    X,
} from 'lucide-react';
import * as React from 'react';

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'PKP', href: '/pkp' },
    { title: 'Keuangan', href: '/pkp/keuangan' },
    { title: 'Kredit (Keluar)', href: '/pkp/keuangan/kredit' },
];

type RincianDinasItem = {
    nama: string;
    jenis: 'Uang Saku' | 'Akomodasi';
    nominal: number;
};

interface KreditRow {
    id: number;
    tanggal: string;
    tanggal_label: string;
    pemohon: string;
    penerima: string;
    uraian: string;
    kredit: number;
    terbilang: string;
    akun_keuangan: string;
    jenis_dana: string;
    program: string;
    program_label: string;
    nama_bank: string;
    asnaf: string;
    rincian_dinas: { items?: RincianDinasItem[] } | null;
    bidang: string;
    bidang_label: string;
    pm_orang: number;
    pm_lembaga: string;
    histori_nominal: number;
    verifikasi: string;
    keterangan: string;
    is_pindah_buku: boolean;
    kwitansi: KwitansiData;
}

interface Props {
    ringkasan: {
        total_debit: number;
        jumlah_debit: number;
        total_kredit: number;
        jumlah_kredit: number;
        saldo_akhir: number;
        total_transaksi: number;
    };
    items: KreditRow[];
    edit_item: KreditRow | null;
    auto_cek: boolean;
    pagination: PaginationMeta;
    filter: {
        search: string;
        dari: string;
        sampai: string;
        bulan: string;
        akun: string;
        dana: string;
        per_page: number;
    };
    opsi: {
        akun_grup: Record<string, { value: string; label: string }[]>;
        akun_filter: string[];
        jenis_dana_form: string[];
        jenis_dana_filter: string[];
        program: string[];
        bidang: string[];
        bank: string[];
        asnaf: string[];
    };
    akses: {
        boleh_kelola: boolean;
    };
}

interface DinasFormRow {
    nama: string;
    jenis: 'Uang Saku' | 'Akomodasi';
    nominalStr: string;
}

const JENJANG_PENDIDIKAN = ['SD/MI', 'SMP/MTs', 'SMA/MA/SMK', 'Mahasiswa', 'Pesantren', 'Lainnya'];

function parseJenjangDariKeterangan(ket: string): { bersih: string; jenjang: string } {
    const match = ket.match(/(?:\s*\|\s*)?Jenis Pendidikan:\s*([^|]+)$/i);
    if (!match) return { bersih: ket, jenjang: '' };
    return {
        bersih: ket.replace(/(?:\s*\|\s*)?Jenis Pendidikan:\s*[^|]+$/i, '').trim(),
        jenjang: match[1].trim(),
    };
}

export default function BkuKreditIndex({ ringkasan, items, edit_item, auto_cek, pagination, filter, opsi, akses }: Props) {
    const [search, setSearch] = React.useState(filter.search ?? '');
    const debouncedSearch = useDebouncedValue(search, 500);
    const firstRender = React.useRef(true);

    // State filter sementara di popover
    const [fDari, setFDari] = React.useState(filter.dari ?? '');
    const [fSampai, setFSampai] = React.useState(filter.sampai ?? '');
    const [fBulan, setFBulan] = React.useState(filter.bulan ?? '');
    const [fAkun, setFAkun] = React.useState(filter.akun ?? '');
    const [fDana, setFDana] = React.useState(filter.dana ?? '');

    React.useEffect(() => {
        setFDari(filter.dari ?? '');
        setFSampai(filter.sampai ?? '');
        setFBulan(filter.bulan ?? '');
        setFAkun(filter.akun ?? '');
        setFDana(filter.dana ?? '');
    }, [filter.dari, filter.sampai, filter.bulan, filter.akun, filter.dana]);

    // Seleksi manual vs mode auto_cek (dengan sessionStorage exclusions lintas halaman)
    const exclKey = React.useMemo(
        () => `bku_kredit_excl_${filter.dari}_${filter.sampai}_${filter.bulan}_${filter.akun}_${filter.dana}_${filter.search}`,
        [filter.dari, filter.sampai, filter.bulan, filter.akun, filter.dana, filter.search],
    );

    const [selectedIds, setSelectedIds] = React.useState<number[]>([]);
    const [excludedIds, setExcludedIds] = React.useState<number[]>(() => {
        if (typeof window === 'undefined' || !auto_cek) return [];
        try {
            const raw = window.sessionStorage.getItem(exclKey);
            return raw ? (JSON.parse(raw) as number[]) : [];
        } catch {
            return [];
        }
    });

    React.useEffect(() => {
        if (!auto_cek) {
            setExcludedIds([]);
            setSelectedIds([]);
            return;
        }
        try {
            const raw = window.sessionStorage.getItem(exclKey);
            setExcludedIds(raw ? (JSON.parse(raw) as number[]) : []);
        } catch {
            setExcludedIds([]);
        }
    }, [auto_cek, exclKey]);

    const simpanExcl = React.useCallback(
        (next: number[]) => {
            setExcludedIds(next);
            try {
                window.sessionStorage.setItem(exclKey, JSON.stringify(next));
            } catch {
                // Abaikan bila sessionStorage dibatasi
            }
        },
        [exclKey],
    );

    React.useEffect(() => {
        if (!auto_cek) {
            setSelectedIds([]);
        }
    }, [items, auto_cek]);

    const [modalOpen, setModalOpen] = React.useState(false);
    const [kembaliKeDetail, setKembaliKeDetail] = React.useState(false);
    const [importOpen, setImportOpen] = React.useState(false);
    const [hapusDialogOpen, setHapusDialogOpen] = React.useState(false);
    const [kwitansiAktif, setKwitansiAktif] = React.useState<KwitansiData | null>(null);

    const [kreditDisplay, setKreditDisplay] = React.useState('');
    const [historiDisplay, setHistoriDisplay] = React.useState('');
    const [dinasRows, setDinasRows] = React.useState<DinasFormRow[]>([{ nama: '', jenis: 'Uang Saku', nominalStr: '' }]);
    const [importFile, setImportFile] = React.useState<File | null>(null);
    const [imporProses, setImporProses] = React.useState(false);

    const form = useForm({
        id: '' as string | number,
        tanggal: hariIniLokal(),
        pemohon: '',
        penerima: '',
        uraian: '',
        kredit: 0,
        akun_keuangan: '',
        jenis_dana: opsi.jenis_dana_form[0] ?? 'Amil',
        program: opsi.program[0] ?? 'PEGAWAI',
        nama_bank: '',
        asnaf: '',
        bidang: opsi.bidang[0] ?? 'PKP',
        pm_orang: 0,
        pm_lembaga: '0',
        histori_nominal: 0,
        jenjang: '',
        keterangan: '',
        rincian_dinas: [] as RincianDinasItem[],
        kembali_ke_detail: false as boolean,
    });

    const isPindahBuku = form.data.program.toUpperCase() === 'PINDAH BUKU';
    const isDinas = !isPindahBuku && form.data.akun_keuangan.toLowerCase().includes('perjalanan dinas');
    const isInfak =
        !isPindahBuku &&
        (['infak terikat', 'infak/sedekah'].includes(form.data.jenis_dana.trim().toLowerCase()) ||
            form.data.akun_keuangan.toLowerCase().includes('infak terikat') ||
            form.data.akun_keuangan.toLowerCase().includes('infak tidak terikat'));
    const isPendidikan = !isPindahBuku && form.data.program.toUpperCase() === 'PENDIDIKAN';

    const totalDinas = React.useMemo(
        () => dinasRows.reduce((acc, r) => acc + parseInputRibuan(r.nominalStr), 0),
        [dinasRows],
    );

    React.useEffect(() => {
        if (isDinas) {
            form.setData('kredit', totalDinas);
            setKreditDisplay(totalDinas > 0 ? formatInputRibuan(String(totalDinas)) : '');
        }
        // eslint-disable-next-line react-hooks/exhaustive-deps
    }, [isDinas, totalDinas]);

    const bukaUbah = React.useCallback(
        (row: KreditRow, dariDetail = false) => {
            form.clearErrors();
            const parsedKet = parseJenjangDariKeterangan(row.keterangan || '');
            const itemsDinas = row.rincian_dinas?.items ?? [];
            const mappedDinas: DinasFormRow[] =
                itemsDinas.length > 0
                    ? itemsDinas.map((d) => ({
                          nama: d.nama,
                          jenis: d.jenis === 'Akomodasi' ? 'Akomodasi' : 'Uang Saku',
                          nominalStr: d.nominal > 0 ? formatInputRibuan(String(d.nominal)) : '',
                      }))
                    : [{ nama: '', jenis: 'Uang Saku', nominalStr: '' }];

            setDinasRows(mappedDinas);
            setKembaliKeDetail(dariDetail);
            form.setData({
                id: row.id,
                tanggal: row.tanggal || hariIniLokal(),
                pemohon: row.pemohon,
                penerima: row.penerima,
                uraian: row.uraian,
                kredit: row.kredit,
                akun_keuangan: row.akun_keuangan || '',
                jenis_dana: row.jenis_dana || opsi.jenis_dana_form[0] || 'Amil',
                program: row.program || opsi.program[0] || 'PEGAWAI',
                nama_bank: row.nama_bank || '',
                asnaf: row.asnaf || '',
                bidang: row.bidang || opsi.bidang[0] || 'PKP',
                pm_orang: row.pm_orang || 0,
                pm_lembaga: row.pm_lembaga || '0',
                histori_nominal: row.histori_nominal || 0,
                jenjang: parsedKet.jenjang,
                keterangan: parsedKet.bersih,
                rincian_dinas: itemsDinas,
                kembali_ke_detail: dariDetail,
            });
            setKreditDisplay(row.kredit > 0 ? formatInputRibuan(String(row.kredit)) : '');
            setHistoriDisplay(row.histori_nominal > 0 ? formatInputRibuan(String(row.histori_nominal)) : '');
            setModalOpen(true);
        },
        // eslint-disable-next-line react-hooks/exhaustive-deps
        [opsi.jenis_dana_form, opsi.program, opsi.bidang],
    );

    // Auto-buka modal bila diakses lewat /pkp/keuangan/kredit?edit=ID
    React.useEffect(() => {
        if (edit_item && akses.boleh_kelola) {
            bukaUbah(edit_item, true);
        }
    }, [edit_item, akses.boleh_kelola, bukaUbah]);

    const bukaTambah = () => {
        form.clearErrors();
        setKembaliKeDetail(false);
        setDinasRows([{ nama: '', jenis: 'Uang Saku', nominalStr: '' }]);
        form.setData({
            id: '',
            tanggal: hariIniLokal(),
            pemohon: '',
            penerima: '',
            uraian: '',
            kredit: 0,
            akun_keuangan: '',
            jenis_dana: opsi.jenis_dana_form[0] ?? 'Amil',
            program: opsi.program[0] ?? 'PEGAWAI',
            nama_bank: '',
            asnaf: '',
            bidang: opsi.bidang[0] ?? 'PKP',
            pm_orang: 0,
            pm_lembaga: '0',
            histori_nominal: 0,
            jenjang: '',
            keterangan: '',
            rincian_dinas: [],
            kembali_ke_detail: false,
        });
        setKreditDisplay('');
        setHistoriDisplay('');
        setModalOpen(true);
    };

    const navigasiFilter = React.useCallback(
        (
            override: Partial<{
                search: string;
                dari: string;
                sampai: string;
                bulan: string;
                akun: string;
                dana: string;
                page: number;
                per_page: number;
            }> = {},
        ) => {
            const q: Record<string, string | number> = {
                per_page: override.per_page ?? filter.per_page,
            };
            const s = override.search !== undefined ? override.search : debouncedSearch;
            const d1 = override.dari !== undefined ? override.dari : filter.dari;
            const d2 = override.sampai !== undefined ? override.sampai : filter.sampai;
            const bln = override.bulan !== undefined ? override.bulan : filter.bulan;
            const ak = override.akun !== undefined ? override.akun : filter.akun;
            const dn = override.dana !== undefined ? override.dana : filter.dana;

            if (s.trim()) q.search = s.trim();
            if (d1) q.dari = d1;
            if (d2) q.sampai = d2;
            if (bln) q.bulan = bln;
            if (ak) q.akun = ak;
            if (dn) q.dana = dn;
            if (override.page && override.page > 1) q.page = override.page;

            router.get('/pkp/keuangan/kredit', q, {
                preserveState: true,
                preserveScroll: true,
                replace: true,
            });
        },
        [debouncedSearch, filter],
    );

    React.useEffect(() => {
        if (firstRender.current) {
            firstRender.current = false;
            return;
        }
        navigasiFilter({ search: debouncedSearch, page: 1 });
        // eslint-disable-next-line react-hooks/exhaustive-deps
    }, [debouncedSearch]);

    const activeFilterCount = [filter.dari, filter.sampai, filter.bulan, filter.akun, filter.dana].filter(Boolean).length;

    const queryEkspor = React.useMemo(() => {
        const params = new URLSearchParams();
        if (filter.search) params.set('search', filter.search);
        if (filter.dari) params.set('dari', filter.dari);
        if (filter.sampai) params.set('sampai', filter.sampai);
        if (filter.bulan) params.set('bulan', filter.bulan);
        if (filter.akun) params.set('akun', filter.akun);
        if (filter.dana) params.set('dana', filter.dana);
        if (auto_cek && excludedIds.length > 0) {
            params.set('exclude_ids', excludedIds.join(','));
        }
        return params.toString();
    }, [filter, auto_cek, excludedIds]);

    // Status ceklis per baris
    const isRowChecked = React.useCallback(
        (id: number) => (auto_cek ? !excludedIds.includes(id) : selectedIds.includes(id)),
        [auto_cek, excludedIds, selectedIds],
    );

    const checkedOnPage = React.useMemo(() => items.filter((r) => isRowChecked(r.id)), [items, isRowChecked]);
    const checkedCount = auto_cek ? Math.max(0, pagination.total - excludedIds.length) : selectedIds.length;
    const semuaHalamanTerpilih = items.length > 0 && checkedOnPage.length === items.length;
    const sebagianHalamanTerpilih = checkedOnPage.length > 0 && checkedOnPage.length < items.length;

    const totalNominalTerpilihHalaman = React.useMemo(
        () => checkedOnPage.reduce((acc, r) => acc + r.kredit, 0),
        [checkedOnPage],
    );

    const toggleSemua = (checked: boolean) => {
        const pageIds = items.map((r) => r.id);
        if (auto_cek) {
            if (checked) {
                simpanExcl(excludedIds.filter((id) => !pageIds.includes(id)));
            } else {
                simpanExcl(Array.from(new Set([...excludedIds, ...pageIds])));
            }
        } else {
            setSelectedIds(checked ? pageIds : []);
        }
    };

    const toggleBaris = (id: number, checked: boolean) => {
        if (auto_cek) {
            if (checked) {
                simpanExcl(excludedIds.filter((x) => x !== id));
            } else {
                simpanExcl(Array.from(new Set([...excludedIds, id])));
            }
        } else {
            setSelectedIds((prev) => (checked ? [...prev, id] : prev.filter((x) => x !== id)));
        }
    };

    const akunFormOptions = React.useMemo<ComboboxOption[]>(() => {
        const list: ComboboxOption[] = [];
        Object.entries(opsi.akun_grup).forEach(([grup, arr]) => {
            arr.forEach((a) => {
                list.push({ value: a.value, label: a.label, sublabel: grup });
            });
        });
        if (form.data.akun_keuangan && !list.some((o) => o.value === form.data.akun_keuangan)) {
            list.unshift({ value: form.data.akun_keuangan, label: form.data.akun_keuangan, sublabel: 'Tersimpan' });
        }
        return list;
    }, [opsi.akun_grup, form.data.akun_keuangan]);

    const akunFilterOptions = React.useMemo<ComboboxOption[]>(
        () => [{ value: '', label: 'Semua Akun' }, ...opsi.akun_filter.map((a) => ({ value: a, label: a }))],
        [opsi.akun_filter],
    );

    const bankOptions = React.useMemo<ComboboxOption[]>(() => {
        const list = [...opsi.bank];
        if (form.data.nama_bank && !list.includes(form.data.nama_bank)) {
            list.unshift(form.data.nama_bank);
        }
        return list.map((b) => ({ value: b, label: formatBankLabel(b) }));
    }, [opsi.bank, form.data.nama_bank]);

    const jenisDanaFormOptions = React.useMemo(() => {
        const list = [...opsi.jenis_dana_form];
        if (form.data.jenis_dana && !list.includes(form.data.jenis_dana)) {
            list.push(form.data.jenis_dana);
        }
        return list;
    }, [opsi.jenis_dana_form, form.data.jenis_dana]);

    const programFormOptions = React.useMemo(() => {
        const list = [...opsi.program];
        if (form.data.program && !list.includes(form.data.program)) {
            list.push(form.data.program);
        }
        return list;
    }, [opsi.program, form.data.program]);

    const bidangFormOptions = React.useMemo(() => {
        const list = [...opsi.bidang];
        if (form.data.bidang && !list.includes(form.data.bidang)) {
            list.push(form.data.bidang);
        }
        return list;
    }, [opsi.bidang, form.data.bidang]);

    const submitForm = (e: React.FormEvent) => {
        e.preventDefault();
        const rincianBersih: RincianDinasItem[] = isDinas
            ? dinasRows
                  .map((r) => ({
                      nama: r.nama.trim(),
                      jenis: r.jenis,
                      nominal: parseInputRibuan(r.nominalStr),
                  }))
                  .filter((r) => r.nama !== '' || r.nominal > 0)
            : [];

        form.transform((d) => ({
            ...d,
            kredit: isDinas ? totalDinas : d.kredit,
            rincian_dinas: isDinas ? { items: rincianBersih } : null,
            kembali_ke_detail: kembaliKeDetail,
        }));

        form.post('/pkp/keuangan/kredit', {
            preserveScroll: true,
            onSuccess: () => {
                setModalOpen(false);
                setSelectedIds([]);
            },
        });
    };

    const konfirmasiHapus = () => {
        router.delete('/pkp/keuangan/kredit/massal', {
            data: { ids: selectedIds },
            preserveScroll: true,
            onSuccess: () => {
                setHapusDialogOpen(false);
                setSelectedIds([]);
            },
        });
    };

    const submitImpor = (e: React.FormEvent) => {
        e.preventDefault();
        if (!importFile) return;
        setImporProses(true);
        router.post(
            '/pkp/keuangan/kredit/impor',
            { file: importFile },
            {
                forceFormData: true,
                preserveScroll: true,
                onFinish: () => setImporProses(false),
                onSuccess: () => {
                    setImportOpen(false);
                    setImportFile(null);
                },
            },
        );
    };

    const defisit = ringkasan.saldo_akhir < 0;

    return (
        <AppLayout breadcrumbs={breadcrumbs}>
            <Head title="Transaksi Kredit" />

            <div className="mx-auto flex w-full max-w-[1400px] flex-1 flex-col gap-4 p-4 sm:p-6">
                {/* HEADER */}
                <div className="flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <h1 className="font-display text-foreground text-xl font-semibold tracking-tight sm:text-[22px]">Transaksi Kredit</h1>
                        <p className="text-muted-foreground mt-0.5 text-sm">Catatan seluruh pengeluaran dana operasional, penyaluran, dan pindah buku.</p>
                    </div>
                    <div className="flex flex-wrap items-center gap-2">
                        <DropdownMenu>
                            <DropdownMenuTrigger asChild>
                                <Button type="button" variant="outline" className="h-10 gap-1.5 sm:h-9">
                                    <MoreHorizontal className="h-4 w-4" aria-hidden="true" />
                                    <span>Lainnya</span>
                                </Button>
                            </DropdownMenuTrigger>
                            <DropdownMenuContent align="end" className="w-48">
                                <DropdownMenuItem asChild>
                                    <a href={`/pkp/keuangan/kredit/cetak${queryEkspor ? `?${queryEkspor}` : ''}`} target="_blank" rel="noreferrer">
                                        <Printer className="h-4 w-4" aria-hidden="true" />
                                        <span>Cetak PDF</span>
                                    </a>
                                </DropdownMenuItem>
                                <DropdownMenuItem asChild>
                                    <a href={`/pkp/keuangan/kredit/excel${queryEkspor ? `?${queryEkspor}` : ''}`}>
                                        <FileSpreadsheet className="h-4 w-4" aria-hidden="true" />
                                        <span>Ekspor Excel</span>
                                    </a>
                                </DropdownMenuItem>
                                {akses.boleh_kelola && (
                                    <DropdownMenuItem onSelect={() => setImportOpen(true)}>
                                        <Upload className="h-4 w-4" aria-hidden="true" />
                                        <span>Impor Excel</span>
                                    </DropdownMenuItem>
                                )}
                            </DropdownMenuContent>
                        </DropdownMenu>

                        {akses.boleh_kelola && (
                            <Button type="button" className="h-10 gap-1.5 sm:h-9" onClick={bukaTambah}>
                                <Plus className="h-4 w-4" aria-hidden="true" />
                                <span>Tambah Data</span>
                            </Button>
                        )}
                    </div>
                </div>

                {/* 3 KARTU KPI GLOBAL */}
                <div className="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3">
                    <div className="bg-card border-border flex items-start gap-3.5 rounded-2xl border p-4 shadow-xs">
                        <span className="bg-success-soft text-success inline-flex h-10 w-10 shrink-0 items-center justify-center rounded-xl">
                            <ArrowDownLeft className="h-5 w-5" aria-hidden="true" />
                        </span>
                        <div className="min-w-0">
                            <p className="text-muted-foreground text-xs font-medium">Total Pemasukan</p>
                            <div className="mt-1">
                                <NominalRupiah nilai={ringkasan.total_debit} varian="kpi" />
                            </div>
                            <p className="text-muted-foreground mt-1 text-xs">{formatAngka(ringkasan.jumlah_debit)} transaksi debit</p>
                        </div>
                    </div>

                    <div className="bg-card border-border flex items-start gap-3.5 rounded-2xl border p-4 shadow-xs">
                        <span className="bg-danger-soft text-danger inline-flex h-10 w-10 shrink-0 items-center justify-center rounded-xl">
                            <ArrowUpRight className="h-5 w-5" aria-hidden="true" />
                        </span>
                        <div className="min-w-0">
                            <p className="text-muted-foreground text-xs font-medium">Total Pengeluaran</p>
                            <div className="mt-1">
                                <NominalRupiah nilai={ringkasan.total_kredit} varian="kpi" />
                            </div>
                            <p className="text-muted-foreground mt-1 text-xs">{formatAngka(ringkasan.jumlah_kredit)} transaksi kredit</p>
                        </div>
                    </div>

                    <div className="bg-card border-border flex items-start gap-3.5 rounded-2xl border p-4 shadow-xs sm:col-span-2 lg:col-span-1">
                        <span
                            className={`inline-flex h-10 w-10 shrink-0 items-center justify-center rounded-xl ${
                                defisit ? 'bg-danger-soft text-danger' : 'bg-primary-soft text-primary'
                            }`}
                        >
                            <Wallet className="h-5 w-5" aria-hidden="true" />
                        </span>
                        <div className="min-w-0 flex-1">
                            <div className="flex flex-wrap items-center justify-between gap-2">
                                <p className="text-muted-foreground text-xs font-medium">Saldo Akhir</p>
                                <span
                                    className={`rounded-md px-2 py-0.5 text-[11px] font-semibold ${
                                        defisit ? 'bg-danger-soft text-danger' : 'bg-success-soft text-success'
                                    }`}
                                >
                                    {defisit ? 'Defisit' : 'Tersedia'}
                                </span>
                            </div>
                            <div className="mt-1">
                                <NominalRupiah nilai={ringkasan.saldo_akhir} varian="kpi" />
                            </div>
                            <p className="text-muted-foreground mt-1 text-xs">Dari {formatAngka(ringkasan.total_transaksi)} total transaksi</p>
                        </div>
                    </div>
                </div>

                {/* PANEL DAFTAR TRANSAKSI */}
                <section className="bg-card border-border overflow-hidden rounded-2xl border shadow-xs">
                    <div className="border-border flex flex-wrap items-center justify-between gap-3 border-b px-4 py-3.5">
                        <div className="flex items-center gap-2">
                            <h2 className="text-foreground text-sm font-semibold">Daftar Transaksi Kredit</h2>
                            <span className="bg-surface-subtle text-muted-foreground rounded-full px-2.5 py-0.5 text-xs font-semibold tabular-nums">
                                {formatAngka(pagination.total)} data
                            </span>
                        </div>

                        <div className="flex flex-wrap items-center gap-2">
                            <div className="w-full sm:w-56">
                                <InputCari value={search} onChange={setSearch} placeholder="Cari pemohon / penerima..." />
                            </div>

                            <BkuFilterPopover
                                activeCount={activeFilterCount}
                                title="Filter Transaksi Kredit"
                                onApply={() =>
                                    navigasiFilter({
                                        dari: fDari,
                                        sampai: fSampai,
                                        bulan: fBulan,
                                        akun: fAkun,
                                        dana: fDana,
                                        page: 1,
                                    })
                                }
                                onReset={() => {
                                    setFDari('');
                                    setFSampai('');
                                    setFBulan('');
                                    setFAkun('');
                                    setFDana('');
                                    navigasiFilter({ dari: '', sampai: '', bulan: '', akun: '', dana: '', page: 1 });
                                }}
                            >
                                <div className="grid grid-cols-2 gap-2.5">
                                    <div className="space-y-1">
                                        <Label htmlFor="kr-f-dari" className="text-xs">
                                            Dari Tanggal
                                        </Label>
                                        <Input
                                            id="kr-f-dari"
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
                                        <Label htmlFor="kr-f-sampai" className="text-xs">
                                            Sampai Tanggal
                                        </Label>
                                        <Input
                                            id="kr-f-sampai"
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
                                    <Label htmlFor="kr-f-bulan" className="text-xs">
                                        Bulan
                                    </Label>
                                    <Input
                                        id="kr-f-bulan"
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

                                <div className="space-y-1">
                                    <Label htmlFor="kr-f-akun" className="text-xs">
                                        Akun Keuangan
                                    </Label>
                                    <Combobox
                                        id="kr-f-akun"
                                        options={akunFilterOptions}
                                        value={fAkun}
                                        onChange={setFAkun}
                                        placeholder="Semua Akun"
                                        searchPlaceholder="Cari akun..."
                                    />
                                </div>

                                <div className="space-y-1">
                                    <Label htmlFor="kr-f-dana" className="text-xs">
                                        Jenis Dana
                                    </Label>
                                    <Select value={fDana || '__all__'} onValueChange={(v) => setFDana(v === '__all__' ? '' : v)}>
                                        <SelectTrigger id="kr-f-dana" className="h-9 text-xs">
                                            <SelectValue placeholder="Semua Jenis Dana" />
                                        </SelectTrigger>
                                        <SelectContent>
                                            <SelectItem value="__all__">Semua Jenis Dana</SelectItem>
                                            {opsi.jenis_dana_filter.map((jd) => (
                                                <SelectItem key={jd} value={jd}>
                                                    {jd}
                                                </SelectItem>
                                            ))}
                                        </SelectContent>
                                    </Select>
                                </div>
                            </BkuFilterPopover>
                        </div>
                    </div>

                    {/* BANNER AUTO-CEK PERIODE */}
                    {auto_cek && pagination.total > 0 && (
                        <div className="bg-primary-soft/60 border-border text-foreground flex flex-wrap items-center justify-between gap-2 border-b px-4 py-2 text-xs">
                            <p>
                                Mode cetak periode aktif: seluruh <strong className="tabular-nums">{formatAngka(pagination.total)}</strong> transaksi
                                terpilih otomatis. Hapus centang baris yang tidak ingin ikut dicetak.
                            </p>
                            {excludedIds.length > 0 && (
                                <Button
                                    type="button"
                                    size="sm"
                                    variant="outline"
                                    className="h-7 text-xs"
                                    onClick={() => simpanExcl([])}
                                >
                                    Pilih Semua ({formatAngka(pagination.total)})
                                </Button>
                            )}
                        </div>
                    )}

                    {/* BULK BAR */}
                    <BkuBulkBar
                        count={checkedCount}
                        totalNominal={!auto_cek ? totalNominalTerpilihHalaman : undefined}
                        totalLabel={
                            auto_cek && excludedIds.length > 0
                                ? `${excludedIds.length} dikecualikan`
                                : undefined
                        }
                        cancelLabel={auto_cek ? 'Kosongkan Halaman' : 'Batal'}
                        onCancel={() => {
                            if (auto_cek) {
                                toggleSemua(false);
                            } else {
                                setSelectedIds([]);
                            }
                        }}
                    >
                        {checkedCount === 1 && checkedOnPage.length === 1 && (
                            <>
                                <Button
                                    type="button"
                                    size="sm"
                                    variant="secondary"
                                    className="h-9 gap-1 sm:h-8"
                                    onClick={() => setKwitansiAktif(checkedOnPage[0].kwitansi)}
                                >
                                    <Receipt className="h-3.5 w-3.5" aria-hidden="true" />
                                    <span>Kwitansi</span>
                                </Button>
                                {akses.boleh_kelola && (
                                    <Button
                                        type="button"
                                        size="sm"
                                        variant="secondary"
                                        className="h-9 gap-1 sm:h-8"
                                        onClick={() => bukaUbah(checkedOnPage[0], false)}
                                    >
                                        <Pencil className="h-3.5 w-3.5" aria-hidden="true" />
                                        <span>Ubah</span>
                                    </Button>
                                )}
                            </>
                        )}

                        {checkedCount >= 2 && checkedOnPage.length > 0 && (
                            <Button
                                type="button"
                                size="sm"
                                variant="secondary"
                                className="h-9 gap-1 sm:h-8"
                                onClick={() => {
                                    const ids = checkedOnPage.map((r) => r.id).join(',');
                                    window.open(`/pkp/keuangan/kredit/kwitansi?ids=${ids}`, '_blank', 'width=1000,height=650');
                                }}
                            >
                                <Receipt className="h-3.5 w-3.5" aria-hidden="true" />
                                <span>Cetak Kwitansi Massal</span>
                            </Button>
                        )}

                        {checkedCount >= 2 && (
                            <Button asChild type="button" size="sm" variant="secondary" className="h-9 gap-1 sm:h-8">
                                <a
                                    href={
                                        auto_cek
                                            ? `/pkp/keuangan/kredit/cetak${queryEkspor ? `?${queryEkspor}` : ''}`
                                            : `/pkp/keuangan/kredit/cetak?ids=${selectedIds.join(',')}`
                                    }
                                    target="_blank"
                                    rel="noreferrer"
                                >
                                    <Printer className="h-3.5 w-3.5" aria-hidden="true" />
                                    <span>Cetak Terpilih</span>
                                </a>
                            </Button>
                        )}

                        {!auto_cek && akses.boleh_kelola && (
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
                                title="Belum ada transaksi kredit"
                                description={
                                    filter.search || activeFilterCount > 0
                                        ? 'Tidak ada transaksi kredit yang sesuai dengan kata kunci atau filter aktif.'
                                        : 'Catat pengeluaran operasional, penyaluran, atau pindah buku untuk memulai pencatatan kredit.'
                                }
                                actionLabel={akses.boleh_kelola && !filter.search && activeFilterCount === 0 ? 'Tambah Data' : undefined}
                                onAction={akses.boleh_kelola && !filter.search && activeFilterCount === 0 ? bukaTambah : undefined}
                            />
                        </div>
                    ) : (
                        <>
                            <div className="max-h-[68vh] overflow-auto">
                                <table className="w-full min-w-[960px] border-collapse text-sm">
                                    <thead className="bg-surface-subtle sticky top-0 z-10">
                                        <tr className="border-border text-muted-foreground border-b text-left text-[11px] font-semibold tracking-wider uppercase">
                                            <th className="w-10 px-3.5 py-3">
                                                <Checkbox
                                                    aria-label="Pilih semua baris di halaman ini"
                                                    checked={semuaHalamanTerpilih ? true : sebagianHalamanTerpilih ? 'indeterminate' : false}
                                                    onCheckedChange={(v) => toggleSemua(Boolean(v))}
                                                />
                                            </th>
                                            <th className="w-12 px-3 py-3">No</th>
                                            <th className="w-28 px-3 py-3">Tanggal</th>
                                            <th className="min-w-[180px] px-3 py-3">Pemohon &amp; Penerima</th>
                                            <th className="min-w-[220px] px-3 py-3">Uraian</th>
                                            <th className="min-w-[200px] px-3 py-3">Akun &amp; Program</th>
                                            <th className="w-32 px-3 py-3">Jenis Dana</th>
                                            <th className="w-36 px-3.5 py-3 text-right">Kredit (Rp)</th>
                                        </tr>
                                    </thead>
                                    <tbody className="divide-border divide-y">
                                        {items.map((row, idx) => {
                                            const checked = isRowChecked(row.id);
                                            const bank = row.nama_bank ? splitBank(row.nama_bank) : null;
                                            return (
                                                <tr
                                                    key={row.id}
                                                    onClick={() => router.visit(`/pkp/keuangan/kredit/${row.id}`)}
                                                    className={`hover:bg-surface-subtle cursor-pointer transition-colors ${checked ? 'bg-primary-soft/50' : ''}`}
                                                >
                                                    <td
                                                        className="px-3.5 py-3"
                                                        onClick={(e) => e.stopPropagation()}
                                                    >
                                                        <Checkbox
                                                            aria-label={`Pilih ${row.pemohon}`}
                                                            checked={checked}
                                                            onCheckedChange={(v) => toggleBaris(row.id, Boolean(v))}
                                                        />
                                                    </td>
                                                    <td className="text-muted-foreground px-3 py-3 text-xs tabular-nums">
                                                        {pagination.from + idx}
                                                    </td>
                                                    <td className="text-muted-foreground px-3 py-3 text-xs whitespace-nowrap tabular-nums">
                                                        {row.tanggal_label === '—' ? '-' : row.tanggal_label}
                                                    </td>
                                                    <td className="px-3 py-3">
                                                        <Link
                                                            href={`/pkp/keuangan/kredit/${row.id}`}
                                                            onClick={(e) => e.stopPropagation()}
                                                            className="text-foreground hover:text-primary font-medium transition-colors"
                                                        >
                                                            {row.pemohon}
                                                        </Link>
                                                        <p className="text-muted-foreground mt-0.5 text-xs">Penerima: {row.penerima}</p>
                                                    </td>
                                                    <td className="text-foreground max-w-[280px] px-3 py-3 text-xs leading-relaxed">
                                                        <p className="line-clamp-2">{row.uraian}</p>
                                                    </td>
                                                    <td className="px-3 py-3 text-xs">
                                                        {row.is_pindah_buku ? (
                                                            <div>
                                                                <span className="bg-info-soft text-info border-info/20 inline-block rounded-full border px-2 py-0.5 text-[11px] font-semibold">
                                                                    Pindah Buku
                                                                </span>
                                                                {bank && (
                                                                    <p className="text-muted-foreground mt-1 truncate">
                                                                        {bank.nama} {bank.norek ? `(${bank.norek})` : ''}
                                                                    </p>
                                                                )}
                                                            </div>
                                                        ) : (
                                                            <div>
                                                                <p className="text-foreground font-medium">{row.akun_keuangan || '-'}</p>
                                                                <p className="text-muted-foreground mt-0.5">{row.program_label || '-'}</p>
                                                            </div>
                                                        )}
                                                    </td>
                                                    <td className="px-3 py-3">
                                                        <span
                                                            className={`inline-block rounded-full border px-2.5 py-0.5 text-[11px] font-semibold whitespace-nowrap ${badgeJenisDanaClass(
                                                                row.is_pindah_buku ? 'Pindah Buku' : row.jenis_dana,
                                                            )}`}
                                                        >
                                                            {row.is_pindah_buku ? 'Pindah Buku' : row.jenis_dana || '-'}
                                                        </span>
                                                    </td>
                                                    <td className="text-danger px-3.5 py-3 text-right text-xs font-semibold whitespace-nowrap tabular-nums">
                                                        {formatRpBulat(row.kredit)}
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

            {/* MODAL TAMBAH / UBAH KREDIT */}
            <Dialog open={modalOpen} onOpenChange={setModalOpen}>
                <DialogContent className="max-h-[92vh] overflow-y-auto sm:max-w-[740px]">
                    <form onSubmit={submitForm} className="space-y-4">
                        <DialogHeader>
                            <DialogTitle>{form.data.id ? 'Ubah Transaksi Kredit' : 'Tambah Transaksi Kredit'}</DialogTitle>
                            <DialogDescription>Lengkapi rincian transaksi pengeluaran kas atau pindah buku antar rekening.</DialogDescription>
                        </DialogHeader>

                        <div className="grid grid-cols-1 gap-3.5 sm:grid-cols-2">
                            <div className="space-y-1.5">
                                <Label htmlFor="kr-tanggal">
                                    Tanggal <span className="text-destructive">*</span>
                                </Label>
                                <Input
                                    id="kr-tanggal"
                                    type="date"
                                    required
                                    value={form.data.tanggal}
                                    onChange={(e) => form.setData('tanggal', e.target.value)}
                                />
                                {form.errors.tanggal && <p className="text-destructive text-xs">{form.errors.tanggal}</p>}
                            </div>

                            <div className="space-y-1.5">
                                <Label htmlFor="kr-program">
                                    Program <span className="text-destructive">*</span>
                                </Label>
                                <Select value={form.data.program} onValueChange={(v) => form.setData('program', v)}>
                                    <SelectTrigger id="kr-program" className="h-9">
                                        <SelectValue />
                                    </SelectTrigger>
                                    <SelectContent>
                                        {programFormOptions.map((pr) => (
                                            <SelectItem key={pr} value={pr}>
                                                {pr}
                                            </SelectItem>
                                        ))}
                                    </SelectContent>
                                </Select>
                                {form.errors.program && <p className="text-destructive text-xs">{form.errors.program}</p>}
                            </div>

                            <div className="space-y-1.5">
                                <Label htmlFor="kr-pemohon">
                                    Pemohon <span className="text-destructive">*</span>
                                </Label>
                                <Input
                                    id="kr-pemohon"
                                    required
                                    placeholder="Nama pemohon"
                                    value={form.data.pemohon}
                                    onChange={(e) => form.setData('pemohon', e.target.value)}
                                />
                                {form.errors.pemohon && <p className="text-destructive text-xs">{form.errors.pemohon}</p>}
                            </div>

                            <div className="space-y-1.5">
                                <Label htmlFor="kr-penerima">
                                    Penerima <span className="text-destructive">*</span>
                                </Label>
                                <Input
                                    id="kr-penerima"
                                    required
                                    placeholder="Nama penerima dana"
                                    value={form.data.penerima}
                                    onChange={(e) => form.setData('penerima', e.target.value)}
                                />
                                {form.errors.penerima && <p className="text-destructive text-xs">{form.errors.penerima}</p>}
                            </div>

                            <div className="space-y-1.5 sm:col-span-2">
                                <Label htmlFor="kr-uraian">
                                    Uraian <span className="text-destructive">*</span>
                                </Label>
                                <textarea
                                    id="kr-uraian"
                                    required
                                    rows={2}
                                    placeholder="Uraian keperluan pengeluaran"
                                    value={form.data.uraian}
                                    onChange={(e) => form.setData('uraian', e.target.value)}
                                    className="border-input bg-background ring-offset-background placeholder:text-muted-foreground focus-visible:ring-ring flex w-full rounded-md border px-3 py-2 text-sm focus-visible:ring-2 focus-visible:outline-hidden"
                                />
                                {form.errors.uraian && <p className="text-destructive text-xs">{form.errors.uraian}</p>}
                            </div>

                            {isPindahBuku ? (
                                <div className="space-y-1.5 sm:col-span-2">
                                    <Label htmlFor="kr-bank">
                                        Nama Bank Tujuan <span className="text-destructive">*</span>
                                    </Label>
                                    <Combobox
                                        id="kr-bank"
                                        options={bankOptions}
                                        value={form.data.nama_bank}
                                        onChange={(v) => form.setData('nama_bank', v)}
                                        placeholder="Pilih rekening bank tujuan"
                                        searchPlaceholder="Cari bank atau nomor rekening..."
                                    />
                                    {form.errors.nama_bank && <p className="text-destructive text-xs">{form.errors.nama_bank}</p>}
                                </div>
                            ) : (
                                <>
                                    <div className="space-y-1.5 sm:col-span-2">
                                        <Label htmlFor="kr-akun">
                                            Akun Keuangan <span className="text-destructive">*</span>
                                        </Label>
                                        <Combobox
                                            id="kr-akun"
                                            options={akunFormOptions}
                                            value={form.data.akun_keuangan}
                                            onChange={(v) => form.setData('akun_keuangan', v)}
                                            placeholder="Pilih akun keuangan..."
                                            searchPlaceholder="Cari nama akun atau kode grup..."
                                        />
                                        {form.errors.akun_keuangan && <p className="text-destructive text-xs">{form.errors.akun_keuangan}</p>}
                                    </div>

                                    <div className="space-y-1.5">
                                        <Label htmlFor="kr-jenis">
                                            Jenis Dana <span className="text-destructive">*</span>
                                        </Label>
                                        <Select value={form.data.jenis_dana} onValueChange={(v) => form.setData('jenis_dana', v)}>
                                            <SelectTrigger id="kr-jenis" className="h-9">
                                                <SelectValue />
                                            </SelectTrigger>
                                            <SelectContent>
                                                {jenisDanaFormOptions.map((jd) => (
                                                    <SelectItem key={jd} value={jd}>
                                                        {jd}
                                                    </SelectItem>
                                                ))}
                                            </SelectContent>
                                        </Select>
                                        {form.errors.jenis_dana && <p className="text-destructive text-xs">{form.errors.jenis_dana}</p>}
                                    </div>

                                    <div className="space-y-1.5">
                                        <Label htmlFor="kr-bidang">
                                            Bidang <span className="text-destructive">*</span>
                                        </Label>
                                        <Select value={form.data.bidang} onValueChange={(v) => form.setData('bidang', v)}>
                                            <SelectTrigger id="kr-bidang" className="h-9">
                                                <SelectValue />
                                            </SelectTrigger>
                                            <SelectContent>
                                                {bidangFormOptions.map((b) => (
                                                    <SelectItem key={b} value={b}>
                                                        {b}
                                                    </SelectItem>
                                                ))}
                                            </SelectContent>
                                        </Select>
                                        {form.errors.bidang && <p className="text-destructive text-xs">{form.errors.bidang}</p>}
                                    </div>

                                    {isInfak && (
                                        <div className="space-y-1.5 sm:col-span-2">
                                            <Label htmlFor="kr-asnaf">
                                                Jenis Asnaf <span className="text-destructive">*</span>
                                            </Label>
                                            <Select value={form.data.asnaf || '__none__'} onValueChange={(v) => form.setData('asnaf', v === '__none__' ? '' : v)}>
                                                <SelectTrigger id="kr-asnaf" className="h-9">
                                                    <SelectValue placeholder="Pilih Asnaf" />
                                                </SelectTrigger>
                                                <SelectContent>
                                                    <SelectItem value="__none__">Pilih Asnaf...</SelectItem>
                                                    {opsi.asnaf.map((a) => (
                                                        <SelectItem key={a} value={a}>
                                                            {a}
                                                        </SelectItem>
                                                    ))}
                                                </SelectContent>
                                            </Select>
                                            {form.errors.asnaf && <p className="text-destructive text-xs">{form.errors.asnaf}</p>}
                                        </div>
                                    )}

                                    {isPendidikan && (
                                        <div className="space-y-1.5 sm:col-span-2">
                                            <Label htmlFor="kr-jenjang">Jenis Pendidikan</Label>
                                            <Select
                                                value={form.data.jenjang || '__none__'}
                                                onValueChange={(v) => form.setData('jenjang', v === '__none__' ? '' : v)}
                                            >
                                                <SelectTrigger id="kr-jenjang" className="h-9">
                                                    <SelectValue placeholder="Pilih jenjang pendidikan (opsional)" />
                                                </SelectTrigger>
                                                <SelectContent>
                                                    <SelectItem value="__none__">Tidak ditentukan</SelectItem>
                                                    {JENJANG_PENDIDIKAN.map((j) => (
                                                        <SelectItem key={j} value={j}>
                                                            {j}
                                                        </SelectItem>
                                                    ))}
                                                </SelectContent>
                                            </Select>
                                        </div>
                                    )}

                                    {/* REPEATER PERJALANAN DINAS */}
                                    {isDinas && (
                                        <div className="bg-surface-subtle border-border space-y-2.5 rounded-xl border p-3.5 sm:col-span-2">
                                            <div className="flex flex-wrap items-center justify-between gap-2">
                                                <div>
                                                    <h4 className="text-foreground text-xs font-semibold">Rincian Perjalanan Dinas</h4>
                                                    <p className="text-muted-foreground text-[11px]">
                                                        Total nominal kredit otomatis dihitung dari jumlah semua baris di bawah ini.
                                                    </p>
                                                </div>
                                                <Button
                                                    type="button"
                                                    size="sm"
                                                    variant="outline"
                                                    className="h-8 gap-1 text-xs"
                                                    onClick={() =>
                                                        setDinasRows((prev) => [...prev, { nama: '', jenis: 'Uang Saku', nominalStr: '' }])
                                                    }
                                                >
                                                    <Plus className="h-3.5 w-3.5" aria-hidden="true" />
                                                    <span>Tambah Orang</span>
                                                </Button>
                                            </div>

                                            <div className="space-y-2">
                                                {dinasRows.map((dr, idx) => (
                                                    <div key={idx} className="grid grid-cols-1 gap-2 sm:grid-cols-[1fr_140px_140px_36px]">
                                                        <Input
                                                            aria-label={`Nama peserta perjalanan dinas ${idx + 1}`}
                                                            placeholder="Nama peserta"
                                                            value={dr.nama}
                                                            onChange={(e) =>
                                                                setDinasRows((prev) =>
                                                                    prev.map((row, i) => (i === idx ? { ...row, nama: e.target.value } : row)),
                                                                )
                                                            }
                                                        />
                                                        <Select
                                                            value={dr.jenis}
                                                            onValueChange={(v) =>
                                                                setDinasRows((prev) =>
                                                                    prev.map((row, i) =>
                                                                        i === idx
                                                                            ? { ...row, jenis: v === 'Akomodasi' ? 'Akomodasi' : 'Uang Saku' }
                                                                            : row,
                                                                    ),
                                                                )
                                                            }
                                                        >
                                                            <SelectTrigger aria-label={`Jenis biaya ${idx + 1}`} className="h-9 text-xs">
                                                                <SelectValue />
                                                            </SelectTrigger>
                                                            <SelectContent>
                                                                <SelectItem value="Uang Saku">Uang Saku</SelectItem>
                                                                <SelectItem value="Akomodasi">Akomodasi</SelectItem>
                                                            </SelectContent>
                                                        </Select>
                                                        <Input
                                                            aria-label={`Nominal peserta ${idx + 1}`}
                                                            inputMode="numeric"
                                                            placeholder="0"
                                                            className="text-right tabular-nums"
                                                            value={dr.nominalStr}
                                                            onChange={(e) => {
                                                                const fmt = formatInputRibuan(e.target.value);
                                                                setDinasRows((prev) =>
                                                                    prev.map((row, i) => (i === idx ? { ...row, nominalStr: fmt } : row)),
                                                                );
                                                            }}
                                                        />
                                                        <Button
                                                            type="button"
                                                            variant="ghost"
                                                            size="icon"
                                                            className="text-muted-foreground hover:text-destructive h-9 w-9"
                                                            aria-label={`Hapus baris perjalanan dinas ${idx + 1}`}
                                                            disabled={dinasRows.length <= 1}
                                                            onClick={() => setDinasRows((prev) => prev.filter((_, i) => i !== idx))}
                                                        >
                                                            <X className="h-4 w-4" aria-hidden="true" />
                                                        </Button>
                                                    </div>
                                                ))}
                                            </div>

                                            <div className="border-border flex items-center justify-between border-t pt-2 text-xs font-semibold">
                                                <span className="text-muted-foreground">Total Perjalanan Dinas</span>
                                                <span className="text-foreground tabular-nums">{formatRpBulat(totalDinas)}</span>
                                            </div>
                                            {form.errors.rincian_dinas && (
                                                <p className="text-destructive text-xs">{form.errors.rincian_dinas}</p>
                                            )}
                                        </div>
                                    )}

                                    <div className="space-y-1.5">
                                        <Label htmlFor="kr-pm-orang">Penerima Manfaat (Orang)</Label>
                                        <Input
                                            id="kr-pm-orang"
                                            type="number"
                                            min={0}
                                            value={form.data.pm_orang}
                                            onChange={(e) => form.setData('pm_orang', Math.max(0, parseInt(e.target.value || '0', 10) || 0))}
                                            className="tabular-nums"
                                        />
                                    </div>

                                    <div className="space-y-1.5">
                                        <Label htmlFor="kr-pm-lembaga">Penerima Manfaat (Lembaga)</Label>
                                        <Input
                                            id="kr-pm-lembaga"
                                            placeholder="0"
                                            value={form.data.pm_lembaga}
                                            onChange={(e) => form.setData('pm_lembaga', e.target.value)}
                                        />
                                    </div>

                                    <div className="space-y-1.5">
                                        <Label htmlFor="kr-histori">Histori Nominal (Rp)</Label>
                                        <Input
                                            id="kr-histori"
                                            inputMode="numeric"
                                            placeholder="0"
                                            value={historiDisplay}
                                            onChange={(e) => {
                                                const fmt = formatInputRibuan(e.target.value);
                                                setHistoriDisplay(fmt);
                                                form.setData('histori_nominal', parseInputRibuan(fmt));
                                            }}
                                            className="tabular-nums"
                                        />
                                    </div>
                                </>
                            )}

                            <div className="space-y-1.5">
                                <Label htmlFor="kr-nominal">
                                    Kredit (Rp) <span className="text-destructive">*</span>
                                </Label>
                                <Input
                                    id="kr-nominal"
                                    inputMode="numeric"
                                    placeholder="0"
                                    readOnly={isDinas}
                                    value={kreditDisplay}
                                    onChange={(e) => {
                                        if (isDinas) return;
                                        const fmt = formatInputRibuan(e.target.value);
                                        setKreditDisplay(fmt);
                                        form.setData('kredit', parseInputRibuan(fmt));
                                    }}
                                    className={`tabular-nums ${isDinas ? 'bg-surface-subtle cursor-not-allowed' : ''}`}
                                />
                                {form.errors.kredit && <p className="text-destructive text-xs">{form.errors.kredit}</p>}
                            </div>

                            <div className="space-y-1.5 sm:col-span-2">
                                <Label htmlFor="kr-ket">Keterangan</Label>
                                <textarea
                                    id="kr-ket"
                                    rows={2}
                                    placeholder="Catatan tambahan (opsional)"
                                    value={form.data.keterangan}
                                    onChange={(e) => form.setData('keterangan', e.target.value)}
                                    className="border-input bg-background ring-offset-background placeholder:text-muted-foreground focus-visible:ring-ring flex w-full rounded-md border px-3 py-2 text-sm focus-visible:ring-2 focus-visible:outline-hidden"
                                />
                            </div>
                        </div>

                        <DialogFooter>
                            <Button type="button" variant="outline" onClick={() => setModalOpen(false)}>
                                Batal
                            </Button>
                            <Button type="submit" disabled={form.processing}>
                                {form.processing ? 'Menyimpan...' : 'Simpan'}
                            </Button>
                        </DialogFooter>
                    </form>
                </DialogContent>
            </Dialog>

            {/* MODAL IMPOR EXCEL */}
            <Dialog open={importOpen} onOpenChange={setImportOpen}>
                <DialogContent className="sm:max-w-[520px]">
                    <form onSubmit={submitImpor} className="space-y-4">
                        <DialogHeader>
                            <DialogTitle>Impor Data Kredit (Excel / CSV)</DialogTitle>
                            <DialogDescription>
                                Unggah berkas .xlsx, .xls, atau .csv sesuai format template untuk mengimpor transaksi kredit secara massal.
                            </DialogDescription>
                        </DialogHeader>

                        <div className="border-border-strong bg-surface-subtle rounded-xl border border-dashed p-5 text-center">
                            <Label htmlFor="kredit-excel-input" className="text-foreground block cursor-pointer text-sm font-medium">
                                {importFile ? importFile.name : 'Pilih berkas Excel (.xlsx, .xls, .csv)'}
                            </Label>
                            <Input
                                id="kredit-excel-input"
                                type="file"
                                accept=".xlsx,.xls,.csv"
                                className="mt-3"
                                onChange={(e) => setImportFile(e.target.files?.[0] ?? null)}
                            />
                        </div>

                        <DialogFooter className="flex-wrap justify-between gap-2 sm:justify-between">
                            <Button asChild type="button" variant="outline" size="sm" className="gap-1.5">
                                <a href="/pkp/keuangan/kredit/template-impor">
                                    <Download className="h-3.5 w-3.5" aria-hidden="true" />
                                    <span>Unduh Template Excel</span>
                                </a>
                            </Button>
                            <div className="flex items-center gap-2">
                                <Button type="button" variant="outline" onClick={() => setImportOpen(false)}>
                                    Batal
                                </Button>
                                <Button type="submit" disabled={!importFile || imporProses}>
                                    {imporProses ? 'Mengimpor...' : 'Impor Sekarang'}
                                </Button>
                            </div>
                        </DialogFooter>
                    </form>
                </DialogContent>
            </Dialog>

            {/* KONFIRMASI HAPUS */}
            <AlertDialog open={hapusDialogOpen} onOpenChange={setHapusDialogOpen}>
                <AlertDialogContent>
                    <AlertDialogHeader>
                        <AlertDialogTitle>Hapus {selectedIds.length} transaksi kredit?</AlertDialogTitle>
                        <AlertDialogDescription>
                            Data terpilih akan dihapus dari buku kredit dan total pengeluaran kas akan diperbarui.
                        </AlertDialogDescription>
                    </AlertDialogHeader>
                    <AlertDialogFooter>
                        <AlertDialogCancel>Batal</AlertDialogCancel>
                        <AlertDialogAction onClick={konfirmasiHapus} className="bg-destructive text-destructive-foreground hover:bg-destructive/90">
                            Hapus Data
                        </AlertDialogAction>
                    </AlertDialogFooter>
                </AlertDialogContent>
            </AlertDialog>

            {/* MODAL PRATINJAU KWITANSI */}
            <BkuKwitansiModal data={kwitansiAktif} onClose={() => setKwitansiAktif(null)} />
        </AppLayout>
    );
}
