import { InputRupiah, NominalRupiah, PageHeader, StatusBadge } from '@/components/app';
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
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';
import { Sheet, SheetContent, SheetDescription, SheetFooter, SheetHeader, SheetTitle } from '@/components/ui/sheet';
import { Tabs, TabsContent, TabsList, TabsTrigger } from '@/components/ui/tabs';
import AppLayout from '@/layouts/app-layout';
import { formatAngka, formatRupiah } from '@/lib/format';
import { bersihkanKodePos, DAFTAR_BAGIAN_RKAT, labelBagianRkat, LABEL_TAB_RKAT, labelStatusUmum } from '@/lib/rkat-label';
import { cn } from '@/lib/utils';
import { type BreadcrumbItem } from '@/types';
import { Head, router } from '@inertiajs/react';
import {
    CalendarRange,
    ChevronDown,
    ChevronLeft,
    ChevronRight,
    ChevronsDownUp,
    ChevronsUpDown,
    ChevronUp,
    Edit3,
    FileDown,
    FileSpreadsheet,
    Lock,
    Search,
    Unlock,
    X,
} from 'lucide-react';
import * as React from 'react';

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Perencanaan, Keuangan & Pelaporan', href: '/pkp' },
    { title: 'Plotting (Pengendalian)', href: '/pkp/plotting' },
];

const NAMA_BULAN = [
    'Januari',
    'Februari',
    'Maret',
    'April',
    'Mei',
    'Juni',
    'Juli',
    'Agustus',
    'September',
    'Oktober',
    'November',
    'Desember',
];

const NAMA_BULAN_SINGKAT = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];

const DAFTAR_BAGIAN = [
    { kode: 'semua', label: 'Semua Bagian Pos' },
    ...DAFTAR_BAGIAN_RKAT.map((item) => ({ kode: item.kode, label: item.nama })),
];

const TAB_BAGIAN_INPUT = [
    { kode: 'L2', label: LABEL_TAB_RKAT.L2 },
    { kode: 'L2/LN', label: 'Luar Neraca' },
    { kode: 'L3', label: LABEL_TAB_RKAT.L3 },
    { kode: 'L4', label: LABEL_TAB_RKAT.L4 },
    { kode: 'L5', label: LABEL_TAB_RKAT.L5 },
    { kode: 'L6', label: LABEL_TAB_RKAT.L6 },
    { kode: 'L7', label: LABEL_TAB_RKAT.L7 },
    { kode: 'semua', label: 'Semua Bagian' },
] as const;

type TampilanMatriks = 'sem1' | 'sem2' | 'bulanan' | 'triwulan';

const BULAN_PER_TAMPILAN: Record<Exclude<TampilanMatriks, 'triwulan'>, number[]> = {
    sem1: [1, 2, 3, 4, 5, 6],
    sem2: [7, 8, 9, 10, 11, 12],
    bulanan: [1, 2, 3, 4, 5, 6, 7, 8, 9, 10, 11, 12],
};

const OPSI_TAMPILAN_MATRIKS: { id: TampilanMatriks; label: string; ringkas: string }[] = [
    { id: 'sem1', label: 'Sem I (Jan - Jun)', ringkas: 'Kolom Jan - Jun' },
    { id: 'sem2', label: 'Sem II (Jul - Des)', ringkas: 'Kolom Jul - Des' },
    { id: 'bulanan', label: '12 Bulan', ringkas: 'Kolom 12 bulan (Jan - Des)' },
    { id: 'triwulan', label: 'Triwulan', ringkas: 'Kolom rekap TW I - IV' },
];

function kedalamanPos(id: number, petaInduk: Map<number, number | null>): number {
    let kedalaman = 0;
    const visited = new Set<number>([id]);
    let curr = petaInduk.get(id) ?? null;
    while (curr !== null && curr !== undefined && !visited.has(curr)) {
        visited.add(curr);
        kedalaman += 1;
        curr = petaInduk.get(curr) ?? null;
    }
    return kedalaman;
}

interface KunciBulanItem {
    bulan: number;
    terkunci: boolean;
    dikunci_oleh: string | null;
    dikunci_at: string | null;
    alasan_terakhir: string | null;
}

interface BarisMatriks {
    id: number;
    kode: string;
    nama: string;
    lampiran: string;
    grup: string;
    tingkat: number;
    induk_id: number | null;
    tipe_nilai: string;
    agregasi: string;
    boleh_input: boolean;
    bulanan: Record<number, number>;
    catatan_bulanan: Record<number, string>;
    triwulan: {
        tw1: number;
        tw2: number;
        tw3: number;
        tw4: number;
    };
    total_tahun: number;
}

interface BarisEvaluasi {
    id: number;
    kode: string;
    nama: string;
    lampiran: string;
    grup: string;
    tingkat: number;
    induk_id: number | null;
    tipe_nilai: string;
    agregasi: string;
    sumber: string;
    plotting: number;
    realisasi: number;
    selisih: number;
    persen: number | null;
    persen_label: string;
}

interface RingkasanMatriksGrup {
    bulanan: Record<number, number>;
    tw1: number;
    tw2: number;
    tw3: number;
    tw4: number;
    total_tahun: number;
    tipe_nilai: string;
}

interface RingkasanEvaluasiGrup {
    plotting: number;
    realisasi: number;
    selisih: number;
    persen: number | null;
    persen_label: string;
    tipe_nilai: string;
}

interface Props {
    tahun_terpilih: number;
    bulan_terpilih: number | null;
    mode_periode: 'kumulatif' | 'bulanan';
    lampiran_terpilih: string | null;
    tab_awal: 'input' | 'evaluasi';
    daftar_tahun: { id: number; tahun: number; status: string }[];
    matriks: {
        tahun: number;
        status_tahun: string;
        kunci_bulan: Record<number, KunciBulanItem>;
        jumlah_bulan_terkunci: number;
        total_plotting_l2: number;
        referensi_penerimaan_aktual: {
            total_tahun: number;
            bulanan: Record<number, number>;
        };
        ringkasan_lampiran: Record<string, RingkasanMatriksGrup>;
        baris: BarisMatriks[];
    };
    evaluasi: {
        tahun: number;
        bulan: number | null;
        mode_periode: 'kumulatif' | 'bulanan';
        status_tahun: string;
        total_plotting: number;
        total_realisasi: number;
        selisih_total: number;
        persen_total: number | null;
        persen_total_label: string;
        ringkasan_lampiran: Record<string, RingkasanEvaluasiGrup>;
        baris: BarisEvaluasi[];
    };
    akses: {
        boleh_tulis: boolean;
        boleh_kunci: boolean;
    };
}

interface BatchBulanForm {
    bulan: number;
    nilai: number;
    catatan: string;
}

function formatAngkaInput(nilai: number): string {
    if (nilai < 0) {
        return `-${formatAngka(Math.abs(nilai))}`;
    }

    return formatAngka(nilai);
}

function normalisasiInputBulat(raw: string): { teks: string; nilai: number } {
    const negatif = /^[-−]/.test(raw.trim());
    const digits = raw.replace(/\D+/g, '').slice(0, 15);
    if (digits === '') {
        return { teks: negatif ? '-' : '', nilai: 0 };
    }
    const angkaAbs = Number.parseInt(digits, 10);
    if (Number.isNaN(angkaAbs) || angkaAbs === 0) {
        return { teks: negatif ? '-' : '', nilai: 0 };
    }
    const nilai = negatif ? -angkaAbs : angkaAbs;
    return { teks: formatAngkaInput(nilai), nilai };
}

function InputBilanganBulat({
    id,
    value,
    onChange,
    disabled = false,
}: {
    id: string;
    value: number;
    onChange: (nilai: number) => void;
    disabled?: boolean;
}) {
    const [sedangFokus, setSedangFokus] = React.useState(false);
    const [tandaMinusSementara, setTandaMinusSementara] = React.useState(false);

    const nilaiTampil = React.useMemo(() => {
        if (value === 0) {
            if (sedangFokus) {
                return tandaMinusSementara ? '-' : '';
            }
            return '0';
        }
        return formatAngkaInput(value);
    }, [value, sedangFokus, tandaMinusSementara]);

    return (
        <Input
            id={id}
            type="text"
            inputMode="numeric"
            placeholder="0"
            disabled={disabled}
            value={nilaiTampil}
            onFocus={() => setSedangFokus(true)}
            onBlur={() => {
                setSedangFokus(false);
                setTandaMinusSementara(false);
            }}
            onChange={(e) => {
                const raw = e.target.value;
                const hasil = normalisasiInputBulat(raw);
                setTandaMinusSementara(hasil.teks === '-');
                onChange(hasil.nilai);
            }}
            className="h-9 text-right tabular-nums"
        />
    );
}

function formatNilaiPos(nilai: number, tipeNilai: string): string {
    if (tipeNilai === 'rupiah') {
        return formatRupiah(nilai);
    }
    return `${formatAngka(nilai)} ${tipeNilai}`;
}

function formatAngkaRingkas(nilai: number, tipeNilai: string): string {
    if (tipeNilai === 'rupiah') {
        return formatAngka(nilai);
    }
    return `${formatAngka(nilai)} ${tipeNilai}`;
}

export default function PlottingIndex({
    tahun_terpilih,
    bulan_terpilih,
    mode_periode,
    lampiran_terpilih,
    tab_awal = 'input',
    daftar_tahun = [],
    matriks,
    evaluasi,
    akses = { boleh_tulis: false, boleh_kunci: false },
}: Props) {
    const [tabAktif, setTabAktif] = React.useState<'input' | 'evaluasi'>(tab_awal);
    const [bagianInput, setBagianInput] = React.useState<string>(lampiran_terpilih ?? 'L2');
    const [tampilanMatriks, setTampilanMatriks] = React.useState<TampilanMatriks>('sem1');
    const [panelKunciTerbuka, setPanelKunciTerbuka] = React.useState(false);
    const [kataCari, setKataCari] = React.useState('');
    const [grupTertutup, setGrupTertutup] = React.useState<Set<number>>(() => new Set());
    const [selInline, setSelInline] = React.useState<{ posId: number; bulan: number; nilai: string } | null>(null);
    const [sedangSimpanInline, setSedangSimpanInline] = React.useState(false);
    const [errorInline, setErrorInline] = React.useState<string | null>(null);

    const tabelScrollRef = React.useRef<HTMLDivElement>(null);
    const [scrollInfo, setScrollInfo] = React.useState<{ kiri: boolean; kanan: boolean }>({ kiri: false, kanan: false });

    const [posSheet, setPosSheet] = React.useState<BarisMatriks | null>(null);
    const [batchForm, setBatchForm] = React.useState<BatchBulanForm[]>([]);
    const [sedangSimpanBatch, setSedangSimpanBatch] = React.useState(false);
    const [errorBatch, setErrorBatch] = React.useState<string | null>(null);

    const [bulanDialogKunci, setBulanDialogKunci] = React.useState<number | null>(null);
    const [alasanBukaKunci, setAlasanBukaKunci] = React.useState('');

    const tahunTutup = matriks.status_tahun === 'tutup';

    React.useEffect(() => {
        if (lampiran_terpilih) {
            setBagianInput(lampiran_terpilih);
        }
    }, [lampiran_terpilih]);

    const terapkanFilter = (
        tahun: number,
        bulan: number | null,
        modePeriode: 'kumulatif' | 'bulanan',
        lampiran: string | null,
        tab: 'input' | 'evaluasi' = tabAktif,
    ) => {
        router.get(
            route('pkp.plotting'),
            {
                tahun,
                bulan: bulan ?? undefined,
                mode_periode: bulan ? modePeriode : undefined,
                lampiran: lampiran || undefined,
                tab,
            },
            { preserveState: true, replace: true },
        );
    };

    const bukaSheetPos = (baris: BarisMatriks, fokusCatatanBulan?: number, nilaiAwalOverride?: number) => {
        const items: BatchBulanForm[] = [];
        for (let b = 1; b <= 12; b++) {
            items.push({
                bulan: b,
                nilai: b === fokusCatatanBulan && nilaiAwalOverride !== undefined ? nilaiAwalOverride : (baris.bulanan[b] ?? 0),
                catatan: baris.catatan_bulanan?.[b] ?? '',
            });
        }
        setBatchForm(items);
        setErrorBatch(fokusCatatanBulan ? `Nilai negatif pada bulan ${NAMA_BULAN[fokusCatatanBulan - 1]} wajib disertai catatan penjelasan.` : null);
        setPosSheet(baris);
    };

    const simpanSelInline = (baris: BarisMatriks, bulan: number) => {
        if (!selInline || selInline.posId !== baris.id || selInline.bulan !== bulan || sedangSimpanInline) {
            return;
        }

        const nilaiBaru = normalisasiInputBulat(selInline.nilai).nilai;
        const nilaiLama = baris.bulanan[bulan] ?? 0;

        if (nilaiBaru === nilaiLama) {
            setSelInline(null);
            return;
        }

        const catatanEksisting = (baris.catatan_bulanan?.[bulan] ?? '').trim();
        if (nilaiBaru < 0 && catatanEksisting === '') {
            setSelInline(null);
            bukaSheetPos(baris, bulan, nilaiBaru);
            return;
        }

        setSedangSimpanInline(true);
        setErrorInline(null);
        router.post(
            route('pkp.plotting.simpan'),
            {
                tahun: tahun_terpilih,
                bulan,
                pos_anggaran_id: baris.id,
                nilai: nilaiBaru,
                catatan: catatanEksisting || undefined,
            },
            {
                preserveScroll: true,
                onSuccess: () => setErrorInline(null),
                onError: (errors) => {
                    const pesan = Object.values(errors)[0];
                    setErrorInline(typeof pesan === 'string' ? pesan : 'Gagal menyimpan nilai plotting.');
                },
                onFinish: () => {
                    setSedangSimpanInline(false);
                    setSelInline(null);
                },
            },
        );
    };

    const kirimBatchPos = (e: React.FormEvent) => {
        e.preventDefault();
        if (!posSheet) return;

        for (const item of batchForm) {
            const angka = item.nilai || 0;
            const terkunci = matriks.kunci_bulan[item.bulan]?.terkunci ?? false;
            if (!terkunci && angka < 0 && item.catatan.trim() === '') {
                setErrorBatch(`Catatan wajib diisi untuk nilai negatif pada bulan ${NAMA_BULAN[item.bulan - 1]}.`);
                return;
            }
        }

        setErrorBatch(null);
        setSedangSimpanBatch(true);

        router.post(
            route('pkp.plotting.simpan'),
            {
                tahun: tahun_terpilih,
                pos_anggaran_id: posSheet.id,
                bulanan: batchForm.map((item) => ({
                    bulan: item.bulan,
                    nilai: item.nilai || 0,
                    catatan: item.catatan.trim() || null,
                })),
            },
            {
                preserveScroll: true,
                onSuccess: () => setPosSheet(null),
                onError: (errors) => {
                    const pesan = Object.values(errors)[0];
                    setErrorBatch(typeof pesan === 'string' ? pesan : 'Gagal menyimpan plotting.');
                },
                onFinish: () => setSedangSimpanBatch(false),
            },
        );
    };

    const kirimKunciBulan = () => {
        if (!bulanDialogKunci) return;
        const saatIniTerkunci = matriks.kunci_bulan[bulanDialogKunci]?.terkunci ?? false;

        router.post(
            route('pkp.plotting.kunci'),
            {
                tahun: tahun_terpilih,
                bulan: bulanDialogKunci,
                terkunci: !saatIniTerkunci,
                alasan: saatIniTerkunci ? alasanBukaKunci : `Penguncian plotting bulan ${NAMA_BULAN[bulanDialogKunci - 1]}`,
            },
            {
                preserveScroll: true,
                onFinish: () => {
                    setBulanDialogKunci(null);
                    setAlasanBukaKunci('');
                },
            },
        );
    };

    const petaIndukMatriks = React.useMemo(
        () => new Map(matriks.baris.map((b) => [b.id, b.induk_id])),
        [matriks.baris],
    );

    const punyaAnakMatriks = React.useMemo(
        () => new Set(matriks.baris.map((b) => b.induk_id).filter((id): id is number => id !== null)),
        [matriks.baris],
    );

    const petaIndukEvaluasi = React.useMemo(
        () => new Map(evaluasi.baris.map((b) => [b.id, b.induk_id])),
        [evaluasi.baris],
    );

    const jumlahPerGrup = React.useMemo(() => {
        const counts: Record<string, number> = { semua: matriks.baris.length };
        for (const b of matriks.baris) {
            counts[b.grup] = (counts[b.grup] ?? 0) + 1;
        }
        return counts;
    }, [matriks.baris]);

    const barisBagianAktif = React.useMemo(() => {
        if (bagianInput === 'semua') {
            return matriks.baris;
        }
        return matriks.baris.filter((b) => b.grup === bagianInput);
    }, [matriks.baris, bagianInput]);

    const queryCari = kataCari.trim().toLowerCase();

    const barisMatriksTampil = React.useMemo(() => {
        if (queryCari !== '') {
            const cocokIds = new Set<number>();
            for (const b of barisBagianAktif) {
                const kodeBersih = bersihkanKodePos(b.kode).toLowerCase();
                if (
                    kodeBersih.includes(queryCari) ||
                    b.kode.toLowerCase().includes(queryCari) ||
                    b.nama.toLowerCase().includes(queryCari)
                ) {
                    cocokIds.add(b.id);
                    const visited = new Set<number>([b.id]);
                    let curr = petaIndukMatriks.get(b.id) ?? null;
                    while (curr !== null && curr !== undefined && !visited.has(curr)) {
                        visited.add(curr);
                        cocokIds.add(curr);
                        curr = petaIndukMatriks.get(curr) ?? null;
                    }
                }
            }
            return barisBagianAktif.filter((b) => cocokIds.has(b.id));
        }

        return barisBagianAktif.filter((b) => {
            const visited = new Set<number>([b.id]);
            let curr = petaIndukMatriks.get(b.id) ?? null;
            while (curr !== null && curr !== undefined && !visited.has(curr)) {
                visited.add(curr);
                if (grupTertutup.has(curr)) {
                    return false;
                }
                curr = petaIndukMatriks.get(curr) ?? null;
            }
            return true;
        });
    }, [barisBagianAktif, queryCari, petaIndukMatriks, grupTertutup]);

    const daftarIndukBagianAktif = React.useMemo(
        () => barisBagianAktif.filter((b) => punyaAnakMatriks.has(b.id)).map((b) => b.id),
        [barisBagianAktif, punyaAnakMatriks],
    );

    const semuaIndukTertutup =
        daftarIndukBagianAktif.length > 0 && daftarIndukBagianAktif.every((id) => grupTertutup.has(id));

    const toggleInduk = (id: number) => {
        setGrupTertutup((prev) => {
            const next = new Set(prev);
            if (next.has(id)) {
                next.delete(id);
            } else {
                next.add(id);
            }
            return next;
        });
    };

    const toggleSemuaInduk = () => {
        setGrupTertutup((prev) => {
            const next = new Set(prev);
            if (semuaIndukTertutup) {
                for (const id of daftarIndukBagianAktif) {
                    next.delete(id);
                }
            } else {
                for (const id of daftarIndukBagianAktif) {
                    next.add(id);
                }
            }
            return next;
        });
    };

    const pilihBagianInput = (kode: string) => {
        setBagianInput(kode);
        setSelInline(null);
        setErrorInline(null);
        setGrupTertutup(new Set());
        if (lampiran_terpilih !== null) {
            terapkanFilter(tahun_terpilih, bulan_terpilih, mode_periode, null, 'input');
        }
        if (tabelScrollRef.current) {
            tabelScrollRef.current.scrollLeft = 0;
        }
    };

    const pilihTampilanMatriks = (mode: TampilanMatriks) => {
        setTampilanMatriks(mode);
        setSelInline(null);
        if (tabelScrollRef.current) {
            tabelScrollRef.current.scrollLeft = 0;
        }
    };

    const perbaruiStatusScroll = React.useCallback(() => {
        const el = tabelScrollRef.current;
        if (!el) {
            setScrollInfo({ kiri: false, kanan: false });
            return;
        }
        const kiri = el.scrollLeft > 4;
        const kanan = el.scrollLeft + el.clientWidth < el.scrollWidth - 4;
        setScrollInfo((prev) => (prev.kiri === kiri && prev.kanan === kanan ? prev : { kiri, kanan }));
    }, []);

    React.useEffect(() => {
        perbaruiStatusScroll();
        const el = tabelScrollRef.current;
        if (!el || typeof ResizeObserver === 'undefined') {
            return;
        }
        const observer = new ResizeObserver(() => {
            perbaruiStatusScroll();
        });
        observer.observe(el);
        return () => observer.disconnect();
    }, [perbaruiStatusScroll, tampilanMatriks, bagianInput, barisMatriksTampil.length, tabAktif]);

    const geserHorizontal = (arah: 'kiri' | 'kanan' | 'awal' | 'akhir') => {
        const el = tabelScrollRef.current;
        if (!el) return;
        const reduced =
            typeof window !== 'undefined' && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
        const behavior: ScrollBehavior = reduced ? 'auto' : 'smooth';
        if (arah === 'kiri') {
            el.scrollBy({ left: -360, behavior });
        } else if (arah === 'kanan') {
            el.scrollBy({ left: 360, behavior });
        } else if (arah === 'awal') {
            el.scrollTo({ left: 0, behavior });
        } else {
            el.scrollTo({ left: el.scrollWidth, behavior });
        }
    };

    const ringkasanMatriksAktif =
        bagianInput !== 'semua' && matriks.ringkasan_lampiran[bagianInput]
            ? matriks.ringkasan_lampiran[bagianInput]
            : matriks.ringkasan_lampiran.L2;

    const ringkasanEvaluasiAktif: RingkasanEvaluasiGrup =
        lampiran_terpilih && evaluasi.ringkasan_lampiran[lampiran_terpilih]
            ? evaluasi.ringkasan_lampiran[lampiran_terpilih]
            : {
                  plotting: evaluasi.total_plotting,
                  realisasi: evaluasi.total_realisasi,
                  selisih: evaluasi.selisih_total,
                  persen: evaluasi.persen_total,
                  persen_label: evaluasi.persen_total_label,
                  tipe_nilai: 'rupiah',
              };

    const progressPersen =
        ringkasanEvaluasiAktif.persen !== null ? Math.min(100, Math.max(0, ringkasanEvaluasiAktif.persen)) : 0;

    const lampiranEkspor =
        tabAktif === 'input' ? (bagianInput !== 'semua' ? bagianInput : undefined) : lampiran_terpilih || undefined;

    const queryEkspor = new URLSearchParams({
        tahun: String(tahun_terpilih),
        mode: tabAktif === 'evaluasi' ? 'evaluasi' : 'matriks',
        ...(tabAktif === 'evaluasi' && bulan_terpilih ? { bulan: String(bulan_terpilih), mode_periode } : {}),
        ...(lampiranEkspor ? { lampiran: lampiranEkspor } : {}),
    }).toString();

    const kunciDialogTerkunci = bulanDialogKunci ? (matriks.kunci_bulan[bulanDialogKunci]?.terkunci ?? false) : false;

    const totalBatchSheet = batchForm.reduce((acc, item) => acc + (item.nilai || 0), 0);
    const bulanDitampilkan = tampilanMatriks === 'triwulan' ? [] : BULAN_PER_TAMPILAN[tampilanMatriks];
    const jumlahKolomMatriks =
        2 + (tampilanMatriks === 'triwulan' ? 4 : bulanDitampilkan.length) + 1 + (akses.boleh_tulis ? 1 : 0);
    const keteranganPeriodeAktif =
        OPSI_TAMPILAN_MATRIKS.find((o) => o.id === tampilanMatriks)?.ringkas ?? 'Kolom periode aktif';

    return (
        <AppLayout breadcrumbs={breadcrumbs}>
            <Head title={`Plotting (Pengendalian) ${tahun_terpilih}`} />

            <div className="mx-auto flex w-full min-w-0 max-w-[1440px] flex-1 flex-col gap-4 p-4 sm:p-6">
                <PageHeader
                    title={`Plotting (Pengendalian) ${tahun_terpilih}`}
                    description="Alokasi realistis berbasis penerimaan dana aktual pada struktur pos L2 sampai L7 (terpisah dari target RKAT)."
                    breadcrumbs={breadcrumbs}
                    actions={
                        <div className="flex flex-wrap items-center gap-2">
                            <Select
                                value={String(tahun_terpilih)}
                                onValueChange={(v) =>
                                    terapkanFilter(
                                        Number(v),
                                        bulan_terpilih,
                                        mode_periode,
                                        tabAktif === 'evaluasi' ? lampiran_terpilih : null,
                                        tabAktif,
                                    )
                                }
                            >
                                <SelectTrigger aria-label="Tahun Anggaran" className="h-9 w-[164px]">
                                    <SelectValue />
                                </SelectTrigger>
                                <SelectContent>
                                    {daftar_tahun.map((t) => (
                                        <SelectItem key={t.id} value={String(t.tahun)}>
                                            {t.tahun} ({labelStatusUmum(t.status)})
                                        </SelectItem>
                                    ))}
                                </SelectContent>
                            </Select>
                            <Button asChild variant="outline" className="h-9 gap-1.5">
                                <a href={`${route('pkp.plotting.pdf')}?${queryEkspor}`} target="_blank" rel="noopener noreferrer">
                                    <FileDown className="h-4 w-4" aria-hidden="true" />
                                    <span>Ekspor PDF</span>
                                </a>
                            </Button>
                            <Button asChild className="h-9 gap-1.5">
                                <a href={`${route('pkp.plotting.excel')}?${queryEkspor}`}>
                                    <FileSpreadsheet className="h-4 w-4" aria-hidden="true" />
                                    <span>Ekspor Excel</span>
                                </a>
                            </Button>
                        </div>
                    }
                />

                <Tabs
                    className="min-w-0"
                    value={tabAktif}
                    onValueChange={(v) => setTabAktif(v === 'evaluasi' ? 'evaluasi' : 'input')}
                >
                    <TabsList>
                        <TabsTrigger value="input">Input Plotting Bulanan</TabsTrigger>
                        <TabsTrigger value="evaluasi">Evaluasi Pengendalian (Plotting vs Realisasi)</TabsTrigger>
                    </TabsList>

                    {/* TAB 1: INPUT PLOTTING BULANAN */}
                    <TabsContent value="input" className="min-w-0 space-y-4">
                        {/* 3 Kartu Ringkasan */}
                        <div className="grid gap-3 md:grid-cols-3">
                            <div className="bg-card border-border min-w-0 rounded-2xl border p-4 shadow-sm">
                                <p className="text-muted-foreground text-xs font-medium">
                                    Total Plotting ({bagianInput !== 'semua' ? labelBagianRkat(bagianInput) : labelBagianRkat('L2')})
                                </p>
                                <div className="text-foreground mt-1.5">
                                    {ringkasanMatriksAktif?.tipe_nilai === 'orang' ? (
                                        <span className="text-2xl font-semibold tabular-nums">
                                            {formatAngka(ringkasanMatriksAktif.total_tahun)}
                                            <span className="text-muted-foreground ml-1.5 text-sm font-medium">orang</span>
                                        </span>
                                    ) : (
                                        <NominalRupiah nilai={ringkasanMatriksAktif?.total_tahun ?? 0} />
                                    )}
                                </div>
                                <p className="text-muted-foreground mt-1 text-xs">
                                    Status tahun: {labelStatusUmum(matriks.status_tahun)}
                                </p>
                            </div>

                            <div className="bg-card border-border min-w-0 rounded-2xl border p-4 shadow-sm">
                                <p className="text-muted-foreground text-xs font-medium">Referensi Penerimaan Dana Aktual ({tahun_terpilih})</p>
                                <div className="text-success mt-1.5">
                                    <NominalRupiah nilai={matriks.referensi_penerimaan_aktual.total_tahun} className="text-success" />
                                </div>
                                <p className="text-muted-foreground mt-1 text-xs">
                                    Akumulasi penerimaan ZIS berstatus final sebagai acuan alokasi
                                </p>
                            </div>

                            <div className="bg-card border-border min-w-0 rounded-2xl border p-4 shadow-sm">
                                <div className="flex items-start justify-between gap-2">
                                    <div className="min-w-0">
                                        <div className="flex items-center gap-1.5">
                                            <p className="text-muted-foreground text-xs font-medium">Status Penguncian Bulan</p>
                                            <CalendarRange className="text-muted-foreground h-4 w-4 shrink-0" aria-hidden="true" />
                                        </div>
                                        <p className="text-foreground mt-1.5 text-2xl font-semibold tabular-nums">
                                            {matriks.jumlah_bulan_terkunci} / 12 bulan
                                        </p>
                                    </div>
                                    <Button
                                        type="button"
                                        variant="outline"
                                        size="sm"
                                        aria-expanded={panelKunciTerbuka}
                                        aria-controls="panel-kunci-bulan-plotting"
                                        onClick={() => setPanelKunciTerbuka((v) => !v)}
                                        className="min-h-[44px] shrink-0 gap-1 px-2.5 text-xs sm:h-9 sm:min-h-0"
                                    >
                                        <span>{akses.boleh_kunci && !tahunTutup ? 'Kelola Kunci' : 'Lihat Status'}</span>
                                        {panelKunciTerbuka ? (
                                            <ChevronUp className="h-3.5 w-3.5" aria-hidden="true" />
                                        ) : (
                                            <ChevronDown className="h-3.5 w-3.5" aria-hidden="true" />
                                        )}
                                    </Button>
                                </div>
                                <p className="text-muted-foreground mt-1 text-xs">
                                    {tahunTutup
                                        ? 'Tahun anggaran tutup, seluruh bulan terkunci'
                                        : panelKunciTerbuka
                                          ? 'Pilih bulan pada panel di bawah untuk mengubah kunci'
                                          : 'Klik Kelola Kunci untuk mengunci atau membuka bulan'}
                                </p>
                            </div>
                        </div>

                        {/* Strip Status & Kunci 12 Bulan (Lipat) */}
                        {panelKunciTerbuka && (
                            <div
                                id="panel-kunci-bulan-plotting"
                                className="bg-card border-border rounded-2xl border p-4 shadow-sm"
                            >
                                <div className="mb-3 flex flex-wrap items-center justify-between gap-2">
                                    <div>
                                        <h2 className="text-foreground text-sm font-semibold">Kendali Kunci Periode Bulanan</h2>
                                        <p className="text-muted-foreground text-xs">
                                            Bulan yang terkunci tidak dapat diubah nilainya. Pembukaan kunci memerlukan alasan untuk audit log.
                                        </p>
                                    </div>
                                </div>
                                <div className="grid grid-cols-3 gap-2 sm:grid-cols-6 lg:grid-cols-12">
                                    {NAMA_BULAN_SINGKAT.map((label, idx) => {
                                        const b = idx + 1;
                                        const info = matriks.kunci_bulan[b];
                                        const terkunci = info?.terkunci ?? false;
                                        const bisaAksi = akses.boleh_kunci && !tahunTutup;

                                        return (
                                            <button
                                                key={b}
                                                type="button"
                                                disabled={!bisaAksi}
                                                onClick={() => setBulanDialogKunci(b)}
                                                aria-label={`${terkunci ? 'Buka kunci' : 'Kunci'} bulan ${NAMA_BULAN[idx]}`}
                                                className={cn(
                                                    'flex min-h-[44px] flex-col items-center justify-center rounded-lg border px-2 py-1.5 text-xs font-medium transition-colors',
                                                    terkunci
                                                        ? 'border-amber-300 bg-amber-50 text-amber-900'
                                                        : 'border-border bg-surface-subtle text-foreground',
                                                    bisaAksi ? 'hover:border-primary cursor-pointer' : 'cursor-default opacity-80',
                                                )}
                                            >
                                                <span className="flex items-center gap-1 font-semibold">
                                                    {terkunci ? (
                                                        <Lock className="h-3 w-3 shrink-0" aria-hidden="true" />
                                                    ) : (
                                                        <Unlock className="text-muted-foreground h-3 w-3 shrink-0" aria-hidden="true" />
                                                    )}
                                                    {label}
                                                </span>
                                                <span className="text-muted-foreground mt-0.5 text-[10px] tabular-nums">
                                                    {terkunci ? 'Terkunci' : 'Terbuka'}
                                                </span>
                                            </button>
                                        );
                                    })}
                                </div>
                            </div>
                        )}

                        {/* Tabel Matriks Plotting */}
                        <div className="bg-card border-border min-w-0 overflow-hidden rounded-2xl border shadow-sm">
                            {/* Tab Cepat Bagian Pos Anggaran */}
                            <div
                                role="tablist"
                                aria-label="Bagian Pos Anggaran"
                                onKeyDown={(e) => {
                                    if (e.key !== 'ArrowRight' && e.key !== 'ArrowLeft') return;
                                    const tabs = Array.from(e.currentTarget.querySelectorAll<HTMLButtonElement>('[role="tab"]'));
                                    const idx = tabs.findIndex((el) => el === document.activeElement);
                                    if (idx === -1 || tabs.length === 0) return;
                                    e.preventDefault();
                                    const next =
                                        e.key === 'ArrowRight'
                                            ? (idx + 1) % tabs.length
                                            : (idx - 1 + tabs.length) % tabs.length;
                                    tabs[next]?.focus();
                                    tabs[next]?.click();
                                }}
                                className="border-border flex items-center gap-1 overflow-x-auto border-b px-3 py-2"
                            >
                                {TAB_BAGIAN_INPUT.map((tab) => {
                                    const aktif = bagianInput === tab.kode;
                                    const jumlahPos = lampiran_terpilih === null ? jumlahPerGrup[tab.kode] : undefined;
                                    return (
                                        <button
                                            key={tab.kode}
                                            type="button"
                                            role="tab"
                                            aria-selected={aktif}
                                            tabIndex={aktif ? 0 : -1}
                                            onClick={() => pilihBagianInput(tab.kode)}
                                            className={cn(
                                                'focus-visible:ring-ring inline-flex min-h-[40px] shrink-0 items-center gap-1.5 rounded-lg px-3 text-xs font-medium whitespace-nowrap transition-colors focus-visible:ring-2 focus-visible:outline-hidden sm:min-h-[34px]',
                                                aktif
                                                    ? 'bg-primary text-primary-foreground'
                                                    : 'text-muted-foreground hover:bg-surface-subtle hover:text-foreground',
                                            )}
                                        >
                                            <span>{tab.label}</span>
                                            {jumlahPos !== undefined && (
                                                <span
                                                    className={cn(
                                                        'text-[11px] tabular-nums',
                                                        aktif ? 'text-primary-foreground/85' : 'text-muted-foreground',
                                                    )}
                                                >
                                                    ({jumlahPos})
                                                </span>
                                            )}
                                        </button>
                                    );
                                })}
                            </div>

                            {/* Toolbar Periode, Pencarian, Ringkas Induk, dan Geser Horizontal */}
                            <div className="bg-surface-subtle/70 border-border flex flex-wrap items-center justify-between gap-2.5 border-b px-3 py-2.5">
                                <div
                                    role="group"
                                    aria-label="Tampilan kolom periode"
                                    className="bg-card border-border grid w-full grid-cols-2 gap-1 rounded-lg border p-1 sm:inline-flex sm:w-auto sm:flex-wrap sm:items-center"
                                >
                                    {OPSI_TAMPILAN_MATRIKS.map((opsi) => {
                                        const aktif = tampilanMatriks === opsi.id;
                                        return (
                                            <button
                                                key={opsi.id}
                                                type="button"
                                                aria-pressed={aktif}
                                                onClick={() => pilihTampilanMatriks(opsi.id)}
                                                className={cn(
                                                    'focus-visible:ring-ring min-h-[36px] rounded-md px-2.5 text-xs font-medium whitespace-nowrap transition-colors focus-visible:ring-2 focus-visible:outline-hidden sm:min-h-[28px]',
                                                    aktif
                                                        ? 'bg-primary text-primary-foreground'
                                                        : 'text-muted-foreground hover:bg-surface-subtle hover:text-foreground',
                                                )}
                                            >
                                                {opsi.label}
                                            </button>
                                        );
                                    })}
                                </div>

                                <div className="flex w-full flex-wrap items-center justify-between gap-2 sm:w-auto sm:justify-start">
                                    <div className="relative w-full sm:w-52 sm:flex-none">
                                        <Search
                                            className="text-muted-foreground pointer-events-none absolute top-1/2 left-2.5 h-3.5 w-3.5 -translate-y-1/2"
                                            aria-hidden="true"
                                        />
                                        <Input
                                            type="text"
                                            value={kataCari}
                                            onChange={(e) => setKataCari(e.target.value)}
                                            placeholder="Cari kode atau pos..."
                                            aria-label="Cari kode atau uraian pos anggaran"
                                            className="bg-card h-9 pr-8 pl-8 text-xs"
                                        />
                                        {kataCari !== '' && (
                                            <button
                                                type="button"
                                                onClick={() => setKataCari('')}
                                                aria-label="Hapus pencarian"
                                                className="text-muted-foreground hover:text-foreground focus-visible:ring-ring absolute top-1/2 right-1.5 inline-flex h-6 w-6 -translate-y-1/2 items-center justify-center rounded focus-visible:ring-2 focus-visible:outline-hidden"
                                            >
                                                <X className="h-3.5 w-3.5" aria-hidden="true" />
                                            </button>
                                        )}
                                    </div>

                                    {daftarIndukBagianAktif.length > 0 && queryCari === '' && (
                                        <Button
                                            type="button"
                                            variant="outline"
                                            size="sm"
                                            onClick={toggleSemuaInduk}
                                            className="bg-card h-9 gap-1.5 px-2.5 text-xs"
                                        >
                                            {semuaIndukTertutup ? (
                                                <>
                                                    <ChevronsUpDown className="h-3.5 w-3.5" aria-hidden="true" />
                                                    <span>Bentangkan</span>
                                                </>
                                            ) : (
                                                <>
                                                    <ChevronsDownUp className="h-3.5 w-3.5" aria-hidden="true" />
                                                    <span>Ringkas</span>
                                                </>
                                            )}
                                        </Button>
                                    )}

                                    {(scrollInfo.kiri || scrollInfo.kanan) && (
                                        <div
                                            role="group"
                                            aria-label="Navigasi geser kolom horizontal"
                                            className="bg-card border-border inline-flex items-center overflow-hidden rounded-lg border"
                                        >
                                            <button
                                                type="button"
                                                disabled={!scrollInfo.kiri}
                                                onClick={() => geserHorizontal('awal')}
                                                aria-label="Geser tabel ke kolom awal"
                                                className="text-foreground hover:bg-surface-subtle focus-visible:ring-ring border-border h-9 border-r px-2 text-xs font-medium disabled:opacity-40 focus-visible:ring-2 focus-visible:outline-hidden"
                                            >
                                                Ke Awal
                                            </button>
                                            <button
                                                type="button"
                                                disabled={!scrollInfo.kiri}
                                                onClick={() => geserHorizontal('kiri')}
                                                aria-label="Geser tabel ke kiri"
                                                className="text-foreground hover:bg-surface-subtle focus-visible:ring-ring border-border inline-flex h-9 w-9 items-center justify-center border-r disabled:opacity-40 focus-visible:ring-2 focus-visible:outline-hidden"
                                            >
                                                <ChevronLeft className="h-4 w-4" aria-hidden="true" />
                                            </button>
                                            <button
                                                type="button"
                                                disabled={!scrollInfo.kanan}
                                                onClick={() => geserHorizontal('kanan')}
                                                aria-label="Geser tabel ke kanan"
                                                className="text-foreground hover:bg-surface-subtle focus-visible:ring-ring border-border inline-flex h-9 w-9 items-center justify-center border-r disabled:opacity-40 focus-visible:ring-2 focus-visible:outline-hidden"
                                            >
                                                <ChevronRight className="h-4 w-4" aria-hidden="true" />
                                            </button>
                                            <button
                                                type="button"
                                                disabled={!scrollInfo.kanan}
                                                onClick={() => geserHorizontal('akhir')}
                                                aria-label="Geser tabel ke kolom akhir"
                                                className="text-foreground hover:bg-surface-subtle focus-visible:ring-ring h-9 px-2 text-xs font-medium disabled:opacity-40 focus-visible:ring-2 focus-visible:outline-hidden"
                                            >
                                                Ke Akhir
                                            </button>
                                        </div>
                                    )}
                                </div>
                            </div>

                            {errorInline && (
                                <div
                                    role="alert"
                                    className="bg-destructive-soft text-destructive border-border flex items-center justify-between gap-2 border-b px-4 py-2 text-xs font-medium"
                                >
                                    <span>{errorInline}</span>
                                    <button
                                        type="button"
                                        onClick={() => setErrorInline(null)}
                                        aria-label="Tutup pesan kesalahan"
                                        className="hover:opacity-80"
                                    >
                                        <X className="h-3.5 w-3.5" aria-hidden="true" />
                                    </button>
                                </div>
                            )}

                            <div
                                ref={tabelScrollRef}
                                onScroll={perbaruiStatusScroll}
                                className="max-h-[62vh] min-h-[320px] overflow-auto"
                            >
                                <table className="w-full border-separate border-spacing-0 text-left text-sm">
                                    <thead>
                                        <tr className="text-muted-foreground text-[11px] font-semibold tracking-wider uppercase">
                                            <th className="border-border bg-surface-subtle sticky top-0 z-20 w-[68px] min-w-[68px] max-w-[68px] border-b px-3 py-2.5 whitespace-nowrap md:left-0 md:z-30">
                                                Kode
                                            </th>
                                            <th className="border-border bg-surface-subtle sticky top-0 z-20 w-[204px] min-w-[188px] max-w-[232px] border-b px-3 py-2.5 md:left-[68px] md:z-30 md:border-r md:shadow-[2px_0_6px_-2px_rgba(16,24,40,0.06)]">
                                                Uraian Pos Anggaran
                                            </th>
                                            {tampilanMatriks !== 'triwulan' ? (
                                                <>
                                                    {bulanDitampilkan.map((b) => {
                                                        const terkunci = matriks.kunci_bulan[b]?.terkunci ?? false;
                                                        return (
                                                            <th
                                                                key={b}
                                                                className="border-border bg-surface-subtle sticky top-0 z-20 min-w-[92px] border-b px-2 py-2.5 text-right whitespace-nowrap"
                                                            >
                                                                <span className="inline-flex items-center gap-1">
                                                                    {terkunci && (
                                                                        <Lock
                                                                            className="text-warning h-3 w-3 shrink-0"
                                                                            aria-hidden="true"
                                                                        />
                                                                    )}
                                                                    {NAMA_BULAN_SINGKAT[b - 1]}
                                                                </span>
                                                            </th>
                                                        );
                                                    })}
                                                </>
                                            ) : (
                                                <>
                                                    <th className="border-border bg-surface-subtle sticky top-0 z-20 min-w-[132px] border-b px-3 py-2.5 text-right whitespace-nowrap">
                                                        TW I (Jan - Mar)
                                                    </th>
                                                    <th className="border-border bg-surface-subtle sticky top-0 z-20 min-w-[132px] border-b px-3 py-2.5 text-right whitespace-nowrap">
                                                        TW II (Apr - Jun)
                                                    </th>
                                                    <th className="border-border bg-surface-subtle sticky top-0 z-20 min-w-[132px] border-b px-3 py-2.5 text-right whitespace-nowrap">
                                                        TW III (Jul - Sep)
                                                    </th>
                                                    <th className="border-border bg-surface-subtle sticky top-0 z-20 min-w-[132px] border-b px-3 py-2.5 text-right whitespace-nowrap">
                                                        TW IV (Okt - Des)
                                                    </th>
                                                </>
                                            )}
                                            <th
                                                className={cn(
                                                    'border-border bg-surface-subtle sticky top-0 z-20 w-[124px] min-w-[124px] max-w-[124px] border-b px-3 py-2.5 text-right whitespace-nowrap xl:sticky xl:z-30 xl:border-l xl:shadow-[-2px_0_6px_-2px_rgba(16,24,40,0.06)]',
                                                    akses.boleh_tulis ? 'xl:right-[68px]' : 'xl:right-0',
                                                )}
                                            >
                                                Total Tahun
                                            </th>
                                            {akses.boleh_tulis && (
                                                <th className="border-border bg-surface-subtle sticky top-0 z-20 w-[68px] min-w-[68px] max-w-[68px] border-b px-2 py-2.5 text-right whitespace-nowrap xl:sticky xl:right-0 xl:z-30">
                                                    Aksi
                                                </th>
                                            )}
                                        </tr>
                                    </thead>
                                    <tbody>
                                        {barisMatriksTampil.map((b, idxBaris) => {
                                            const isInduk = b.agregasi === 'jumlah_anak';
                                            const punyaAnak = punyaAnakMatriks.has(b.id);
                                            const tertutup = grupTertutup.has(b.id);
                                            const kedalaman = kedalamanPos(b.id, petaIndukMatriks);
                                            const grupSebelumnya = idxBaris > 0 ? barisMatriksTampil[idxBaris - 1].grup : null;
                                            const tampilPembatasGrup = bagianInput === 'semua' && b.grup !== grupSebelumnya;
                                            const latarSticky = isInduk
                                                ? 'bg-surface-subtle'
                                                : 'bg-card group-hover:bg-surface-subtle';

                                            return (
                                                <React.Fragment key={b.id}>
                                                    {tampilPembatasGrup && (
                                                        <tr>
                                                            <td
                                                                colSpan={jumlahKolomMatriks}
                                                                className="border-border bg-primary-soft text-foreground border-b px-3 py-2 text-xs font-semibold"
                                                            >
                                                                <span className="md:sticky md:left-3">{labelBagianRkat(b.grup)}</span>
                                                            </td>
                                                        </tr>
                                                    )}
                                                    <tr
                                                        className={cn(
                                                            'group transition-colors',
                                                            isInduk ? 'bg-surface-subtle font-semibold' : 'hover:bg-surface-subtle',
                                                        )}
                                                    >
                                                        <td
                                                            className={cn(
                                                                'border-border/70 text-muted-foreground w-[68px] min-w-[68px] max-w-[68px] border-b px-3 py-2 font-mono text-xs whitespace-nowrap transition-colors md:sticky md:left-0 md:z-10',
                                                                latarSticky,
                                                            )}
                                                        >
                                                            {bersihkanKodePos(b.kode)}
                                                        </td>
                                                        <td
                                                            className={cn(
                                                                'border-border/70 w-[204px] min-w-[188px] max-w-[232px] border-b px-3 py-2 transition-colors md:sticky md:left-[68px] md:z-10 md:border-r md:shadow-[2px_0_6px_-2px_rgba(16,24,40,0.06)]',
                                                                latarSticky,
                                                            )}
                                                        >
                                                            <div
                                                                className="flex items-start gap-1.5"
                                                                style={{ paddingLeft: `${kedalaman * 14}px` }}
                                                            >
                                                                {punyaAnak && queryCari === '' && (
                                                                    <button
                                                                        type="button"
                                                                        onClick={() => toggleInduk(b.id)}
                                                                        aria-expanded={!tertutup}
                                                                        aria-label={`${tertutup ? 'Bentangkan' : 'Ringkas'} subpos ${b.nama}`}
                                                                        className="text-muted-foreground hover:text-foreground focus-visible:ring-ring mt-0.5 inline-flex h-5 w-5 shrink-0 items-center justify-center rounded transition-colors focus-visible:ring-2 focus-visible:outline-hidden"
                                                                    >
                                                                        {tertutup ? (
                                                                            <ChevronRight className="h-3.5 w-3.5" aria-hidden="true" />
                                                                        ) : (
                                                                            <ChevronDown className="h-3.5 w-3.5" aria-hidden="true" />
                                                                        )}
                                                                    </button>
                                                                )}
                                                                <span className="leading-snug">{b.nama}</span>
                                                            </div>
                                                        </td>

                                                        {tampilanMatriks !== 'triwulan' ? (
                                                            bulanDitampilkan.map((bulan) => {
                                                                const nilai = b.bulanan[bulan] ?? 0;
                                                                const catatan = b.catatan_bulanan?.[bulan];
                                                                const terkunci = matriks.kunci_bulan[bulan]?.terkunci ?? false;
                                                                const bisaEditSel =
                                                                    akses.boleh_tulis && !tahunTutup && b.boleh_input && !terkunci;
                                                                const sedangEdit = selInline?.posId === b.id && selInline?.bulan === bulan;

                                                                return (
                                                                    <td
                                                                        key={bulan}
                                                                        className="border-border/70 border-b px-1.5 py-1.5 text-right tabular-nums whitespace-nowrap"
                                                                    >
                                                                        {sedangEdit ? (
                                                                            <Input
                                                                                type="text"
                                                                                inputMode="numeric"
                                                                                placeholder="0"
                                                                                autoFocus
                                                                                value={selInline.nilai}
                                                                                onChange={(e) =>
                                                                                    setSelInline({
                                                                                        ...selInline,
                                                                                        nilai: normalisasiInputBulat(e.target.value).teks,
                                                                                    })
                                                                                }
                                                                                onBlur={() => simpanSelInline(b, bulan)}
                                                                                onKeyDown={(e) => {
                                                                                    if (e.key === 'Enter') {
                                                                                        e.preventDefault();
                                                                                        simpanSelInline(b, bulan);
                                                                                    } else if (e.key === 'Escape') {
                                                                                        setSelInline(null);
                                                                                    }
                                                                                }}
                                                                                aria-label={`Nilai ${b.nama} bulan ${NAMA_BULAN[bulan - 1]}`}
                                                                                className="ml-auto h-8 w-[88px] text-right text-xs tabular-nums"
                                                                            />
                                                                        ) : bisaEditSel ? (
                                                                            <button
                                                                                type="button"
                                                                                onClick={() =>
                                                                                    setSelInline({
                                                                                        posId: b.id,
                                                                                        bulan,
                                                                                        nilai: nilai === 0 ? '' : formatAngkaInput(nilai),
                                                                                    })
                                                                                }
                                                                                title={
                                                                                    catatan
                                                                                        ? `Klik untuk ubah nilai (${catatan})`
                                                                                        : 'Klik untuk ubah nilai bulan ini'
                                                                                }
                                                                                className="hover:bg-primary-soft hover:text-primary-hover focus-visible:ring-ring inline-flex min-h-[32px] w-full items-center justify-end rounded px-1.5 py-1 text-right text-xs transition-colors focus-visible:ring-2 focus-visible:outline-hidden"
                                                                            >
                                                                                {formatAngkaRingkas(nilai, b.tipe_nilai)}
                                                                            </button>
                                                                        ) : (
                                                                            <span className="text-xs">
                                                                                {formatAngkaRingkas(nilai, b.tipe_nilai)}
                                                                            </span>
                                                                        )}
                                                                    </td>
                                                                );
                                                            })
                                                        ) : (
                                                            <>
                                                                <td className="border-border/70 border-b px-3 py-2 text-right text-xs tabular-nums whitespace-nowrap">
                                                                    {formatAngkaRingkas(b.triwulan.tw1, b.tipe_nilai)}
                                                                </td>
                                                                <td className="border-border/70 border-b px-3 py-2 text-right text-xs tabular-nums whitespace-nowrap">
                                                                    {formatAngkaRingkas(b.triwulan.tw2, b.tipe_nilai)}
                                                                </td>
                                                                <td className="border-border/70 border-b px-3 py-2 text-right text-xs tabular-nums whitespace-nowrap">
                                                                    {formatAngkaRingkas(b.triwulan.tw3, b.tipe_nilai)}
                                                                </td>
                                                                <td className="border-border/70 border-b px-3 py-2 text-right text-xs tabular-nums whitespace-nowrap">
                                                                    {formatAngkaRingkas(b.triwulan.tw4, b.tipe_nilai)}
                                                                </td>
                                                            </>
                                                        )}

                                                        <td
                                                            className={cn(
                                                                'border-border/70 w-[124px] min-w-[124px] max-w-[124px] border-b px-3 py-2 text-right text-xs font-semibold tabular-nums whitespace-nowrap transition-colors xl:sticky xl:z-10 xl:border-l xl:shadow-[-2px_0_6px_-2px_rgba(16,24,40,0.06)]',
                                                                akses.boleh_tulis ? 'xl:right-[68px]' : 'xl:right-0',
                                                                latarSticky,
                                                            )}
                                                        >
                                                            {formatNilaiPos(b.total_tahun, b.tipe_nilai)}
                                                        </td>

                                                        {akses.boleh_tulis && (
                                                            <td
                                                                className={cn(
                                                                    'border-border/70 w-[68px] min-w-[68px] max-w-[68px] border-b px-2 py-1.5 text-right whitespace-nowrap transition-colors xl:sticky xl:right-0 xl:z-10',
                                                                    latarSticky,
                                                                )}
                                                            >
                                                                {b.boleh_input && !tahunTutup && (
                                                                    <Button
                                                                        type="button"
                                                                        variant="outline"
                                                                        size="sm"
                                                                        title="Edit 12 bulan dan catatan"
                                                                        aria-label={`Edit 12 bulan untuk ${b.nama}`}
                                                                        className="h-8 gap-1 px-2 text-xs"
                                                                        onClick={() => bukaSheetPos(b)}
                                                                    >
                                                                        <Edit3 className="h-3.5 w-3.5" aria-hidden="true" />
                                                                        <span>Edit</span>
                                                                    </Button>
                                                                )}
                                                            </td>
                                                        )}
                                                    </tr>
                                                </React.Fragment>
                                            );
                                        })}
                                        {matriks.baris.length === 0 && (
                                            <tr>
                                                <td
                                                    colSpan={jumlahKolomMatriks}
                                                    className="text-muted-foreground py-10 text-center text-xs"
                                                >
                                                    Belum ada pos anggaran aktif yang dapat ditampilkan.
                                                </td>
                                            </tr>
                                        )}
                                        {matriks.baris.length > 0 && barisMatriksTampil.length === 0 && (
                                            <tr>
                                                <td colSpan={jumlahKolomMatriks} className="py-10 text-center text-xs">
                                                    <p className="text-muted-foreground">
                                                        Tidak ada pos yang cocok dengan pencarian &ldquo;{kataCari.trim()}&rdquo;.
                                                    </p>
                                                    <Button
                                                        type="button"
                                                        variant="outline"
                                                        size="sm"
                                                        onClick={() => setKataCari('')}
                                                        className="mt-2 h-8 text-xs"
                                                    >
                                                        Reset Pencarian
                                                    </Button>
                                                </td>
                                            </tr>
                                        )}
                                    </tbody>
                                </table>
                            </div>

                            <div className="border-border bg-surface-subtle/50 text-muted-foreground flex flex-wrap items-center justify-between gap-2 border-t px-4 py-2 text-xs">
                                <span className="tabular-nums">
                                    Menampilkan {barisMatriksTampil.length} pos · {keteranganPeriodeAktif} · Total Tahun mencakup 12 bulan (Jan - Des)
                                </span>
                                <span>
                                    Klik nominal pada sel untuk edit langsung, atau pilih Edit untuk mengisi 12 bulan sekaligus.
                                </span>
                            </div>
                        </div>
                    </TabsContent>

                    {/* TAB 2: EVALUASI PENGENDALIAN (PLOTTING VS REALISASI) */}
                    <TabsContent value="evaluasi" className="min-w-0 space-y-4">
                        <div className="bg-card border-border grid gap-3 rounded-2xl border p-4 shadow-sm sm:grid-cols-3">

                            <div className="flex flex-col gap-1.5">
                                <Label htmlFor="eval-bulan" className="text-xs">
                                    Rentang Bulan
                                </Label>
                                <Select
                                    value={bulan_terpilih ? String(bulan_terpilih) : 'semua'}
                                    onValueChange={(v) =>
                                        terapkanFilter(
                                            tahun_terpilih,
                                            v === 'semua' ? null : Number(v),
                                            mode_periode,
                                            lampiran_terpilih,
                                            'evaluasi',
                                        )
                                    }
                                >
                                    <SelectTrigger id="eval-bulan" className="h-9">
                                        <SelectValue />
                                    </SelectTrigger>
                                    <SelectContent>
                                        <SelectItem value="semua">Setahun Penuh (Jan - Des)</SelectItem>
                                        {NAMA_BULAN.map((nama, idx) => (
                                            <SelectItem key={idx + 1} value={String(idx + 1)}>
                                                {nama}
                                            </SelectItem>
                                        ))}
                                    </SelectContent>
                                </Select>
                            </div>

                            <div className="flex flex-col gap-1.5">
                                <Label htmlFor="eval-mode" className="text-xs">
                                    Mode Hitungan
                                </Label>
                                <Select
                                    value={mode_periode}
                                    disabled={bulan_terpilih === null}
                                    onValueChange={(v) =>
                                        terapkanFilter(
                                            tahun_terpilih,
                                            bulan_terpilih,
                                            v === 'bulanan' ? 'bulanan' : 'kumulatif',
                                            lampiran_terpilih,
                                            'evaluasi',
                                        )
                                    }
                                >
                                    <SelectTrigger id="eval-mode" className="h-9">
                                        <SelectValue />
                                    </SelectTrigger>
                                    <SelectContent>
                                        <SelectItem value="kumulatif">Kumulatif s.d. Bulan Dipilih</SelectItem>
                                        <SelectItem value="bulanan">Khusus Bulan Dipilih</SelectItem>
                                    </SelectContent>
                                </Select>
                            </div>

                            <div className="flex flex-col gap-1.5">
                                <Label htmlFor="eval-bagian" className="text-xs">
                                    Bagian Pos Anggaran
                                </Label>
                                <Select
                                    value={lampiran_terpilih || 'semua'}
                                    onValueChange={(v) =>
                                        terapkanFilter(tahun_terpilih, bulan_terpilih, mode_periode, v === 'semua' ? null : v, 'evaluasi')
                                    }
                                >
                                    <SelectTrigger id="eval-bagian" className="h-9">
                                        <SelectValue />
                                    </SelectTrigger>
                                    <SelectContent>
                                        {DAFTAR_BAGIAN.map((l) => (
                                            <SelectItem key={l.kode} value={l.kode}>
                                                {l.label}
                                            </SelectItem>
                                        ))}
                                    </SelectContent>
                                </Select>
                            </div>
                        </div>

                        {/* 4 Kartu KPI Evaluasi */}
                        <div className="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
                            <div className="bg-card border-border min-w-0 rounded-2xl border p-4 shadow-sm">
                                <p className="text-muted-foreground text-xs font-medium">
                                    Target Plotting ({lampiran_terpilih ? labelBagianRkat(lampiran_terpilih) : labelBagianRkat('L2')})
                                </p>
                                <div className="text-foreground mt-1.5">
                                    {ringkasanEvaluasiAktif.tipe_nilai === 'orang' ? (
                                        <span className="text-2xl font-semibold tabular-nums">
                                            {formatAngka(ringkasanEvaluasiAktif.plotting)}
                                            <span className="text-muted-foreground ml-1.5 text-sm font-medium">orang</span>
                                        </span>
                                    ) : (
                                        <NominalRupiah nilai={ringkasanEvaluasiAktif.plotting} />
                                    )}
                                </div>
                                <p className="text-muted-foreground mt-1 text-xs">Alokasi realistis pengendalian</p>
                            </div>

                            <div className="bg-card border-border min-w-0 rounded-2xl border p-4 shadow-sm">
                                <p className="text-muted-foreground text-xs font-medium">Realisasi Aktual</p>
                                <div className="text-success mt-1.5">
                                    {ringkasanEvaluasiAktif.tipe_nilai === 'orang' ? (
                                        <span className="text-2xl font-semibold tabular-nums">
                                            {formatAngka(ringkasanEvaluasiAktif.realisasi)}
                                            <span className="text-muted-foreground ml-1.5 text-sm font-medium">orang</span>
                                        </span>
                                    ) : (
                                        <NominalRupiah nilai={ringkasanEvaluasiAktif.realisasi} className="text-success" />
                                    )}
                                </div>
                                <p className="text-muted-foreground mt-1 text-xs">
                                    {bulan_terpilih
                                        ? mode_periode === 'bulanan'
                                            ? `Khusus bulan ${NAMA_BULAN[bulan_terpilih - 1]}`
                                            : `Kumulatif Jan s.d. ${NAMA_BULAN[bulan_terpilih - 1]}`
                                        : 'Akumulasi satu tahun'}
                                </p>
                            </div>

                            <div className="bg-card border-border min-w-0 rounded-2xl border p-4 shadow-sm">
                                <p className="text-muted-foreground text-xs font-medium">Selisih Pengendalian</p>
                                <div className="text-foreground mt-1.5">
                                    {ringkasanEvaluasiAktif.tipe_nilai === 'orang' ? (
                                        <span className="text-2xl font-semibold tabular-nums">
                                            {formatAngka(ringkasanEvaluasiAktif.selisih)}
                                            <span className="text-muted-foreground ml-1.5 text-sm font-medium">orang</span>
                                        </span>
                                    ) : (
                                        <NominalRupiah nilai={ringkasanEvaluasiAktif.selisih} />
                                    )}
                                </div>
                                <p className="text-muted-foreground mt-1 text-xs">Plotting dikurangi realisasi</p>
                            </div>

                            <div className="bg-card border-border min-w-0 rounded-2xl border p-4 shadow-sm">
                                <p className="text-muted-foreground text-xs font-medium">Capaian terhadap Plotting</p>
                                <p className="text-foreground mt-1.5 text-2xl font-semibold tabular-nums">
                                    {ringkasanEvaluasiAktif.persen_label}
                                </p>
                                <div className="bg-surface-subtle mt-2 h-2 w-full overflow-hidden rounded-full">
                                    <div className="bg-primary h-full rounded-full transition-all" style={{ width: `${progressPersen}%` }} />
                                </div>
                            </div>
                        </div>

                        {/* Tabel Evaluasi Plotting vs Realisasi */}
                        <div className="bg-card border-border min-w-0 overflow-hidden rounded-2xl border shadow-sm">
                            <div className="max-h-[62vh] overflow-auto">
                                <table className="w-full border-separate border-spacing-0 text-left text-sm">
                                    <thead>
                                        <tr className="text-muted-foreground text-[11px] font-semibold tracking-wider uppercase">
                                            <th className="border-border bg-surface-subtle sticky top-0 z-20 border-b px-4 py-3">Kode</th>
                                            <th className="border-border bg-surface-subtle sticky top-0 z-20 border-b px-4 py-3">
                                                Uraian Pos Anggaran
                                            </th>
                                            <th className="border-border bg-surface-subtle sticky top-0 z-20 border-b px-4 py-3 text-right">
                                                Plotting
                                            </th>
                                            <th className="border-border bg-surface-subtle sticky top-0 z-20 border-b px-4 py-3 text-right">
                                                Realisasi Aktual
                                            </th>
                                            <th className="border-border bg-surface-subtle sticky top-0 z-20 border-b px-4 py-3 text-right">
                                                Selisih
                                            </th>
                                            <th className="border-border bg-surface-subtle sticky top-0 z-20 border-b px-4 py-3 text-right">
                                                Capaian
                                            </th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        {evaluasi.baris.map((b, idxBaris) => {
                                            const isInduk = b.agregasi === 'jumlah_anak';
                                            const kedalaman = kedalamanPos(b.id, petaIndukEvaluasi);
                                            const grupSebelumnya = idxBaris > 0 ? evaluasi.baris[idxBaris - 1].grup : null;
                                            const tampilPembatasGrup = !lampiran_terpilih && b.grup !== grupSebelumnya;

                                            return (
                                                <React.Fragment key={b.id}>
                                                    {tampilPembatasGrup && (
                                                        <tr>
                                                            <td
                                                                colSpan={6}
                                                                className="border-border bg-primary-soft text-foreground border-b px-4 py-2 text-xs font-semibold"
                                                            >
                                                                {labelBagianRkat(b.grup)}
                                                            </td>
                                                        </tr>
                                                    )}
                                                    <tr
                                                        className={cn(
                                                            'transition-colors',
                                                            isInduk ? 'bg-surface-subtle font-semibold' : 'hover:bg-surface-subtle',
                                                        )}
                                                    >
                                                        <td className="border-border/70 text-muted-foreground border-b px-4 py-2.5 font-mono text-xs whitespace-nowrap">
                                                            {bersihkanKodePos(b.kode)}
                                                        </td>
                                                        <td className="border-border/70 border-b px-4 py-2.5">
                                                            <div style={{ paddingLeft: `${kedalaman * 14}px` }}>{b.nama}</div>
                                                        </td>
                                                        <td className="border-border/70 border-b px-4 py-2.5 text-right tabular-nums whitespace-nowrap">
                                                            {formatNilaiPos(b.plotting, b.tipe_nilai)}
                                                        </td>
                                                        <td className="border-border/70 border-b px-4 py-2.5 text-right tabular-nums whitespace-nowrap">
                                                            {formatNilaiPos(b.realisasi, b.tipe_nilai)}
                                                        </td>
                                                        <td className="border-border/70 text-muted-foreground border-b px-4 py-2.5 text-right tabular-nums whitespace-nowrap">
                                                            {formatNilaiPos(b.selisih, b.tipe_nilai)}
                                                        </td>
                                                        <td className="border-border/70 border-b px-4 py-2.5 text-right tabular-nums whitespace-nowrap">
                                                            <StatusBadge
                                                                status={b.persen_label}
                                                                variant={
                                                                    b.persen === null
                                                                        ? 'draft'
                                                                        : b.persen >= 80
                                                                          ? 'success'
                                                                          : b.persen >= 50
                                                                            ? 'warning'
                                                                            : 'info'
                                                                }
                                                                label={b.persen_label}
                                                            />
                                                        </td>
                                                    </tr>
                                                </React.Fragment>
                                            );
                                        })}
                                        {evaluasi.baris.length === 0 && (
                                            <tr>
                                                <td colSpan={6} className="text-muted-foreground py-8 text-center text-xs">
                                                    Belum ada pos anggaran aktif.
                                                </td>
                                            </tr>
                                        )}
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </TabsContent>
                </Tabs>
            </div>

            {/* Sheet Edit 12 Bulan untuk 1 Pos */}
            <Sheet open={Boolean(posSheet)} onOpenChange={(open) => !open && setPosSheet(null)}>
                <SheetContent className="w-full overflow-y-auto sm:max-w-[560px]">
                    <SheetHeader>
                        <SheetTitle>Edit Plotting 12 Bulan ({tahun_terpilih})</SheetTitle>
                        <SheetDescription>
                            {posSheet ? `${bersihkanKodePos(posSheet.kode)} : ${posSheet.nama}` : ''}
                        </SheetDescription>
                    </SheetHeader>

                    <form onSubmit={kirimBatchPos} className="mt-5 space-y-4">
                        <div className="bg-surface-subtle border-border flex items-center justify-between rounded-xl border p-3">
                            <span className="text-muted-foreground text-xs font-medium">Total 12 Bulan</span>
                            <span className="text-foreground text-base font-semibold tabular-nums">
                                {formatNilaiPos(totalBatchSheet, posSheet?.tipe_nilai ?? 'rupiah')}
                            </span>
                        </div>

                        {errorBatch && (
                            <p role="alert" className="bg-destructive-soft text-destructive rounded-lg px-3 py-2 text-xs font-medium">
                                {errorBatch}
                            </p>
                        )}

                        <div className="space-y-3">
                            {batchForm.map((item, idx) => {
                                const terkunci = matriks.kunci_bulan[item.bulan]?.terkunci ?? false;
                                const nilaiNum = item.nilai || 0;
                                return (
                                    <div key={item.bulan} className="border-border rounded-xl border p-3">
                                        <div className="mb-2 flex items-center justify-between">
                                            <Label htmlFor={`batch-nilai-${item.bulan}`} className="text-xs font-semibold">
                                                {NAMA_BULAN[item.bulan - 1]} {tahun_terpilih}
                                            </Label>
                                            {terkunci && <StatusBadge status="terkunci" variant="warning" label="Terkunci" />}
                                        </div>
                                        <div className="grid gap-2 sm:grid-cols-2">
                                            <div>
                                                {posSheet?.tipe_nilai === 'rupiah' ? (
                                                    <InputRupiah
                                                        id={`batch-nilai-${item.bulan}`}
                                                        allowNegative
                                                        disabled={terkunci}
                                                        value={item.nilai}
                                                        onChange={(val) => {
                                                            const salinan = [...batchForm];
                                                            salinan[idx] = { ...item, nilai: val };
                                                            setBatchForm(salinan);
                                                        }}
                                                    />
                                                ) : (
                                                    <InputBilanganBulat
                                                        id={`batch-nilai-${item.bulan}`}
                                                        disabled={terkunci}
                                                        value={item.nilai}
                                                        onChange={(val) => {
                                                            const salinan = [...batchForm];
                                                            salinan[idx] = { ...item, nilai: val };
                                                            setBatchForm(salinan);
                                                        }}
                                                    />
                                                )}
                                            </div>
                                            <div>
                                                <Input
                                                    type="text"
                                                    disabled={terkunci}
                                                    required={nilaiNum < 0 && !terkunci}
                                                    value={item.catatan}
                                                    onChange={(e) => {
                                                        const salinan = [...batchForm];
                                                        salinan[idx] = { ...item, catatan: e.target.value };
                                                        setBatchForm(salinan);
                                                    }}
                                                    placeholder={nilaiNum < 0 ? 'Catatan wajib untuk nilai negatif' : 'Catatan opsional'}
                                                    className="h-9"
                                                />
                                            </div>
                                        </div>
                                    </div>
                                );
                            })}
                        </div>

                        <SheetFooter className="border-t pt-4">
                            <Button type="button" variant="outline" className="h-9" onClick={() => setPosSheet(null)}>
                                Batal
                            </Button>
                            <Button type="submit" disabled={sedangSimpanBatch} className="h-9">
                                {sedangSimpanBatch ? 'Menyimpan...' : 'Simpan Plotting'}
                            </Button>
                        </SheetFooter>
                    </form>
                </SheetContent>
            </Sheet>

            {/* Dialog Kunci / Buka Kunci Bulan */}
            <AlertDialog open={bulanDialogKunci !== null} onOpenChange={(open) => !open && setBulanDialogKunci(null)}>
                <AlertDialogContent>
                    <AlertDialogHeader>
                        <AlertDialogTitle>
                            {kunciDialogTerkunci
                                ? `Buka Kunci Plotting ${bulanDialogKunci ? NAMA_BULAN[bulanDialogKunci - 1] : ''} ${tahun_terpilih}?`
                                : `Kunci Plotting ${bulanDialogKunci ? NAMA_BULAN[bulanDialogKunci - 1] : ''} ${tahun_terpilih}?`}
                        </AlertDialogTitle>
                        <AlertDialogDescription>
                            {kunciDialogTerkunci
                                ? 'Membuka kunci mengizinkan perubahan kembali pada nilai plotting bulan ini dan wajib menyertakan alasan untuk audit log.'
                                : 'Mengunci periode mencegah perubahan nilai plotting pada bulan tersebut oleh siapa pun.'}
                        </AlertDialogDescription>
                    </AlertDialogHeader>

                    {kunciDialogTerkunci && (
                        <div className="space-y-1.5 py-2">
                            <Label htmlFor="alasan-buka-kunci-plotting" className="text-xs">
                                Alasan Buka Kunci (wajib)
                            </Label>
                            <Input
                                id="alasan-buka-kunci-plotting"
                                value={alasanBukaKunci}
                                onChange={(e) => setAlasanBukaKunci(e.target.value)}
                                placeholder="Contoh: Penyesuaian alokasi setelah penerimaan tambahan..."
                                className="h-9"
                            />
                        </div>
                    )}

                    <AlertDialogFooter>
                        <AlertDialogCancel>Batal</AlertDialogCancel>
                        <AlertDialogAction
                            disabled={kunciDialogTerkunci && alasanBukaKunci.trim() === ''}
                            onClick={kirimKunciBulan}
                        >
                            {kunciDialogTerkunci ? 'Buka Kunci' : 'Kunci Periode'}
                        </AlertDialogAction>
                    </AlertDialogFooter>
                </AlertDialogContent>
            </AlertDialog>
        </AppLayout>
    );
}
