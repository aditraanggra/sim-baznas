import { EmptyState, InputNIK, InputRupiah, PageHeader, StatusBadge } from '@/components/app';
import { Button } from '@/components/ui/button';
import { DatePicker } from '@/components/ui/calendar';
import { Checkbox } from '@/components/ui/checkbox';
import { Collapsible, CollapsibleContent, CollapsibleTrigger } from '@/components/ui/collapsible';
import { Combobox } from '@/components/ui/combobox';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';
import AppLayout from '@/layouts/app-layout';
import { formatRupiah } from '@/lib/format';
import { type BreadcrumbItem } from '@/types';
import { Head, Link, useForm } from '@inertiajs/react';
import { AlertTriangle, CheckCircle2, ChevronDown, FileDown, History, Plus, Save, Trash2, Undo2, Upload, UserPlus } from 'lucide-react';
import * as React from 'react';

interface MustahikOpsi {
    id: number;
    kode: string;
    nama: string;
    nik_masked: string | null;
    telepon: string | null;
    alamat: string | null;
    desa_id: number | null;
    kecamatan_id: number | null;
    desa_nama: string | null;
    kecamatan_nama: string | null;
    mata_pencaharian?: string | null;
    mata_pencaharian_lainnya?: string | null;
}

interface DesaOpsi {
    id: number;
    nama: string;
    kecamatan_id: number;
    kecamatan: string | null;
}

interface RiwayatBantuanItem {
    id: number;
    sumber?: string;
    nomor: string;
    tanggal: string | null;
    program: string;
    kegiatan: string | null;
    sumber_dana: string;
    nominal: number;
    status_kode: string;
    status_label: string;
    url: string | null;
}

interface PenerimaDraft {
    mustahik_id: string;
    nama: string;
    nik: string;
    telepon?: string;
    nik_masked?: string | null;
    alamat: string;
    desa_id: string;
    desa_nama?: string | null;
    kecamatan_id: string;
    kecamatan_nama?: string | null;
    valid?: boolean;
    galat?: string[];
    jumlah_riwayat?: number;
    total_bantuan_sebelumnya?: number;
    riwayat?: RiwayatBantuanItem[];
}

export interface PermohonanEditData {
    id: number;
    nomor: string;
    kode_tracking: string;
    tanggal: string;
    tanggal_permohonan?: string;
    jenis_pemohon: 'perorangan' | 'lembaga';
    pemohon_sama_mustahik: boolean;
    pemohon_nama: string;
    pemohon_telepon: string;
    pemohon_hubungan: string;
    pemohon_alamat: string;
    rekomendasi?: string;
    program_id: string;
    kegiatan_id: string;
    sumber_dana_id: string;
    via_upz?: boolean;
    asnaf_id: string;
    perihal: string;
    nominal_diajukan: number;
    jumlah_pm: number;
    uraian: string;
    mata_pencaharian?: string;
    mata_pencaharian_lainnya?: string;
    penerima_manfaat_list: {
        mustahik_id: string;
        nama: string;
        nik_masked: string | null;
        alamat: string;
        desa_id: string;
        desa_nama: string | null;
        kecamatan_id: string;
        kecamatan_nama: string | null;
    }[];
    berkas_lama: {
        id: number;
        nama_file: string;
        url_unduh: string | null;
    }[];
    catatan_rollback_terakhir: string | null;
}

export interface PermohonanCreateProps {
    no_agenda_berikutnya: string;
    mustahik_list: MustahikOpsi[];
    kecamatan_list: { id: number; nama: string }[];
    desa_list: DesaOpsi[];
    program_list: { id: number; kode: string; nama: string; sub_bidang: string | null }[];
    kegiatan_list: { id: number; program_id: number; kode: string; nama: string }[];
    sumber_dana_list: {
        id: number;
        kode: string;
        nama: string;
        jenis_dana_id: number;
        jenis_dana: string | null;
        wajib_asnaf: boolean;
        saldo_tersedia: number | null;
    }[];
    asnaf_list: { id: number; kode: string; nama: string }[];
    opsi_mata_pencaharian?: string[];
    bisa_lihat_saldo_dana?: boolean;
    permohonan_edit?: PermohonanEditData | null;
}

const DEFAULT_MATA_PENCAHARIAN = [
    'Karyawan',
    'Petani',
    'Nelayan',
    'Penyedia Jasa',
    'Pedagang',
    'Peternak',
    'Buruh Harian Lepas',
    'Lainnya',
];

function HeaderKartuLangkah({
    nomor,
    judul,
    deskripsi,
    aksi,
}: {
    nomor: number;
    judul: string;
    deskripsi: string;
    aksi?: React.ReactNode;
}) {
    return (
        <div className="flex flex-wrap items-start justify-between gap-3">
            <div className="flex items-start gap-3">
                <span className="bg-primary-soft text-primary mt-0.5 inline-flex h-6 w-6 shrink-0 items-center justify-center rounded-full text-xs font-semibold">
                    {nomor}
                </span>
                <div>
                    <h2 className="text-foreground text-base font-semibold">{judul}</h2>
                    <p className="text-muted-foreground mt-0.5 text-xs">{deskripsi}</p>
                </div>
            </div>
            {aksi}
        </div>
    );
}

export default function PermohonanCreate({
    no_agenda_berikutnya,
    mustahik_list,
    kecamatan_list,
    desa_list,
    program_list,
    kegiatan_list,
    sumber_dana_list,
    asnaf_list,
    opsi_mata_pencaharian = DEFAULT_MATA_PENCAHARIAN,
    bisa_lihat_saldo_dana = false,
    permohonan_edit = null,
}: PermohonanCreateProps) {
    const modeEdit = Boolean(permohonan_edit);
    const pmUtamaEdit = permohonan_edit?.penerima_manfaat_list[0];

    const breadcrumbs: BreadcrumbItem[] =
        modeEdit && permohonan_edit
            ? [
                  { title: 'Pendistribusian', href: '/distribusi' },
                  { title: 'Permohonan Bantuan', href: '/distribusi/permohonan' },
                  { title: permohonan_edit.nomor, href: route('distribusi.permohonan.show', permohonan_edit.id) },
                  { title: 'Perbaiki Data', href: route('distribusi.permohonan.edit', permohonan_edit.id) },
              ]
            : [
                  { title: 'Pendistribusian', href: '/distribusi' },
                  { title: 'Permohonan Bantuan', href: '/distribusi/permohonan' },
                  { title: 'Ajukan Permohonan', href: '/distribusi/permohonan/buat' },
              ];

    const [modeInputPm, setModeInputPm] = React.useState<'satuan' | 'excel'>(
        permohonan_edit && permohonan_edit.penerima_manfaat_list.length > 1 ? 'excel' : 'satuan',
    );
    const [modeSatuan, setModeSatuan] = React.useState<'terdaftar' | 'baru'>('terdaftar');
    const [riwayatSatuan, setRiwayatSatuan] = React.useState<{
        jumlah_riwayat: number;
        total_nominal: number;
        riwayat: RiwayatBantuanItem[];
    } | null>(null);
    const [memuatRiwayat, setMemuatRiwayat] = React.useState(false);
    const [cekAgenda, setCekAgenda] = React.useState<{
        sedangCek: boolean;
        duplikat: boolean;
        pemohon_nama: string | null;
        tanggal: string | null;
    }>({
        sedangCek: false,
        duplikat: false,
        pemohon_nama: null,
        tanggal: null,
    });

    const [barisExcel, setBarisExcel] = React.useState<PenerimaDraft[]>(() =>
        permohonan_edit && permohonan_edit.penerima_manfaat_list.length > 1
            ? permohonan_edit.penerima_manfaat_list.map((pm) => ({
                  mustahik_id: pm.mustahik_id,
                  nama: pm.nama,
                  nik: '',
                  nik_masked: pm.nik_masked,
                  alamat: pm.alamat ?? '',
                  desa_id: pm.desa_id ?? '',
                  desa_nama: pm.desa_nama,
                  kecamatan_id: pm.kecamatan_id ?? '',
                  kecamatan_nama: pm.kecamatan_nama,
                  valid: true,
                  galat: [],
                  jumlah_riwayat: 0,
                  total_bantuan_sebelumnya: 0,
                  riwayat: [],
              }))
            : [],
    );
    const [ringkasanExcel, setRingkasanExcel] = React.useState<{
        total_baris: number;
        valid: number;
        bermasalah: number;
        pernah_dibantu: number;
    } | null>(null);
    const [mengunggahExcel, setMengunggahExcel] = React.useState(false);
    const [galatExcel, setGalatExcel] = React.useState<string | null>(null);

    const [pmSatuan, setPmSatuan] = React.useState<PenerimaDraft>({
        mustahik_id: pmUtamaEdit?.mustahik_id ?? '',
        nama: pmUtamaEdit?.nama ?? '',
        nik: '',
        telepon: '',
        alamat: pmUtamaEdit?.alamat ?? '',
        desa_id: pmUtamaEdit?.desa_id ?? '',
        kecamatan_id: pmUtamaEdit?.kecamatan_id ?? '',
    });

    const form = useForm<{
        no_agenda: string;
        tanggal: string;
        tanggal_permohonan: string;
        jenis_pemohon: 'perorangan' | 'lembaga';
        pemohon_sama_mustahik: boolean;
        pemohon_nama: string;
        pemohon_telepon: string;
        pemohon_hubungan: string;
        pemohon_alamat: string;
        rekomendasi: string;
        program_id: string;
        kegiatan_id: string;
        sumber_dana_id: string;
        via_upz: boolean;
        asnaf_id: string;
        perihal: string;
        nominal_diajukan: number;
        jumlah_pm: number;
        uraian: string;
        mata_pencaharian: string;
        mata_pencaharian_lainnya: string;
        berkas: File[];
        hapus_dokumen_ids: number[];
        catatan_perbaikan: string;
    }>({
        no_agenda: permohonan_edit ? permohonan_edit.nomor : no_agenda_berikutnya,
        tanggal: permohonan_edit ? permohonan_edit.tanggal : new Date().toISOString().slice(0, 10),
        tanggal_permohonan: permohonan_edit?.tanggal_permohonan ?? '',
        jenis_pemohon: permohonan_edit ? permohonan_edit.jenis_pemohon : 'perorangan',
        pemohon_sama_mustahik: permohonan_edit ? permohonan_edit.pemohon_sama_mustahik : true,
        pemohon_nama: permohonan_edit?.pemohon_nama ?? '',
        pemohon_telepon: permohonan_edit?.pemohon_telepon ?? '',
        pemohon_hubungan: permohonan_edit?.pemohon_hubungan ?? '',
        pemohon_alamat: permohonan_edit?.pemohon_alamat ?? '',
        rekomendasi: permohonan_edit?.rekomendasi ?? '',
        program_id: permohonan_edit?.program_id || (program_list[0] ? String(program_list[0].id) : ''),
        kegiatan_id: permohonan_edit?.kegiatan_id ?? '',
        sumber_dana_id: permohonan_edit?.sumber_dana_id ?? '',
        via_upz: Boolean(permohonan_edit?.via_upz),
        asnaf_id: permohonan_edit?.asnaf_id ?? '',
        perihal: permohonan_edit?.perihal ?? '',
        nominal_diajukan: permohonan_edit?.nominal_diajukan ?? 0,
        jumlah_pm: permohonan_edit?.jumlah_pm ?? 1,
        uraian: permohonan_edit?.uraian ?? '',
        mata_pencaharian: permohonan_edit?.mata_pencaharian ?? '',
        mata_pencaharian_lainnya: permohonan_edit?.mata_pencaharian_lainnya ?? '',
        berkas: [],
        hapus_dokumen_ids: [],
        catatan_perbaikan: '',
    });

    const [bukaPendanaanAwal, setBukaPendanaanAwal] = React.useState<boolean>(() =>
        Boolean(permohonan_edit?.sumber_dana_id || permohonan_edit?.asnaf_id || permohonan_edit?.via_upz),
    );

    React.useEffect(() => {
        if (form.errors.asnaf_id || form.errors.sumber_dana_id) {
            setBukaPendanaanAwal(true);
        }
    }, [form.errors.asnaf_id, form.errors.sumber_dana_id]);

    const sumberTerpilih = sumber_dana_list.find((s) => String(s.id) === form.data.sumber_dana_id);
    const wajibAsnaf = Boolean(sumberTerpilih?.wajib_asnaf);
    const mustahikTerpilih = React.useMemo(
        () => mustahik_list.find((m) => String(m.id) === pmSatuan.mustahik_id) ?? null,
        [mustahik_list, pmSatuan.mustahik_id],
    );
    const asnafTerpilih = React.useMemo(
        () => asnaf_list.find((a) => String(a.id) === form.data.asnaf_id) ?? null,
        [asnaf_list, form.data.asnaf_id],
    );
    const programTerpilih = React.useMemo(
        () => program_list.find((p) => String(p.id) === form.data.program_id) ?? null,
        [program_list, form.data.program_id],
    );
    const kegiatanTerpilih = React.useMemo(
        () => kegiatan_list.find((k) => String(k.id) === form.data.kegiatan_id) ?? null,
        [kegiatan_list, form.data.kegiatan_id],
    );
    const ringkasanPendanaan = React.useMemo(() => {
        const bagian = [sumberTerpilih?.nama, asnafTerpilih?.nama, form.data.via_upz ? 'Via UPZ' : null].filter(Boolean);
        return bagian.length > 0 ? bagian.join(' · ') : 'Ditentukan Kepala Bagian di Tahap 2';
    }, [sumberTerpilih?.nama, asnafTerpilih?.nama, form.data.via_upz]);

    const kegiatanTersedia = React.useMemo(
        () => kegiatan_list.filter((k) => String(k.program_id) === form.data.program_id),
        [kegiatan_list, form.data.program_id],
    );

    const desaTersedia = React.useMemo(() => {
        if (!pmSatuan.kecamatan_id) {
            return desa_list;
        }
        return desa_list.filter((d) => String(d.kecamatan_id) === pmSatuan.kecamatan_id);
    }, [desa_list, pmSatuan.kecamatan_id]);

    const ambilRiwayat = React.useCallback(async (params: { mustahik_id?: string; nik?: string }) => {
        if (!params.mustahik_id && (!params.nik || params.nik.length < 16)) {
            setRiwayatSatuan(null);
            return;
        }
        setMemuatRiwayat(true);
        try {
            const url = route('distribusi.permohonan.riwayat-penerima', params);
            const res = await fetch(url);
            if (res.ok) {
                const data = await res.json();
                setRiwayatSatuan({
                    jumlah_riwayat: data.jumlah_riwayat ?? 0,
                    total_nominal: data.total_nominal ?? 0,
                    riwayat: data.riwayat ?? [],
                });
            }
        } catch {
            // Abaikan error jaringan sementara saat cek riwayat
        } finally {
            setMemuatRiwayat(false);
        }
    }, []);

    React.useEffect(() => {
        if (pmUtamaEdit?.mustahik_id) {
            void ambilRiwayat({ mustahik_id: pmUtamaEdit.mustahik_id });
        }
    }, [ambilRiwayat, pmUtamaEdit?.mustahik_id]);

    React.useEffect(() => {
        const nilaiTrim = form.data.no_agenda.trim();
        const nomorAwal = permohonan_edit?.nomor?.trim() ?? '';

        if (!nilaiTrim || (modeEdit && nomorAwal !== '' && nilaiTrim.toLowerCase() === nomorAwal.toLowerCase())) {
            setCekAgenda({ sedangCek: false, duplikat: false, pemohon_nama: null, tanggal: null });
            return;
        }

        const controller = new AbortController();
        setCekAgenda((prev) => ({ ...prev, sedangCek: true }));

        const timer = window.setTimeout(async () => {
            try {
                const params: Record<string, string | number> = { no_agenda: nilaiTrim };
                if (modeEdit && permohonan_edit) {
                    params.kecualikan_id = permohonan_edit.id;
                }
                const res = await fetch(route('distribusi.permohonan.cek-no-agenda', params), {
                    signal: controller.signal,
                    headers: { Accept: 'application/json' },
                });
                if (!res.ok) {
                    setCekAgenda({ sedangCek: false, duplikat: false, pemohon_nama: null, tanggal: null });
                    return;
                }
                const data = (await res.json()) as {
                    duplikat?: boolean;
                    permohonan?: { pemohon_nama?: string | null; tanggal?: string | null } | null;
                };
                setCekAgenda({
                    sedangCek: false,
                    duplikat: Boolean(data.duplikat),
                    pemohon_nama: data.permohonan?.pemohon_nama ?? null,
                    tanggal: data.permohonan?.tanggal ?? null,
                });
            } catch (err) {
                if ((err as { name?: string })?.name !== 'AbortError') {
                    setCekAgenda((prev) => ({ ...prev, sedangCek: false }));
                }
            }
        }, 300);

        return () => {
            window.clearTimeout(timer);
            controller.abort();
        };
    }, [form.data.no_agenda, modeEdit, permohonan_edit]);

    const toggleHapusBerkasLama = (dokId: number) => {
        const sudah = form.data.hapus_dokumen_ids.includes(dokId);
        form.setData(
            'hapus_dokumen_ids',
            sudah ? form.data.hapus_dokumen_ids.filter((id) => id !== dokId) : [...form.data.hapus_dokumen_ids, dokId],
        );
    };

    const pilihMasterMustahik = (idStr: string) => {
        const ditemukan = mustahik_list.find((m) => String(m.id) === idStr);
        setPmSatuan({
            mustahik_id: idStr,
            nama: ditemukan?.nama ?? '',
            nik: '',
            alamat: ditemukan?.alamat ?? '',
            desa_id: ditemukan?.desa_id ? String(ditemukan.desa_id) : '',
            kecamatan_id: ditemukan?.kecamatan_id ? String(ditemukan.kecamatan_id) : '',
        });
        if (ditemukan) {
            form.setData((prev) => ({
                ...prev,
                pemohon_nama:
                    form.data.jenis_pemohon === 'perorangan' && form.data.pemohon_sama_mustahik ? ditemukan.nama : prev.pemohon_nama,
                pemohon_telepon:
                    form.data.jenis_pemohon === 'perorangan' && form.data.pemohon_sama_mustahik
                        ? (ditemukan.telepon ?? prev.pemohon_telepon)
                        : prev.pemohon_telepon,
                pemohon_alamat:
                    form.data.jenis_pemohon === 'perorangan' && form.data.pemohon_sama_mustahik
                        ? (ditemukan.alamat ?? prev.pemohon_alamat)
                        : prev.pemohon_alamat,
                mata_pencaharian: ditemukan.mata_pencaharian ?? prev.mata_pencaharian,
                mata_pencaharian_lainnya:
                    ditemukan.mata_pencaharian === 'Lainnya'
                        ? (ditemukan.mata_pencaharian_lainnya ?? prev.mata_pencaharian_lainnya)
                        : ditemukan.mata_pencaharian
                          ? ''
                          : prev.mata_pencaharian_lainnya,
            }));
        }
        void ambilRiwayat({ mustahik_id: idStr });
    };

    const pilihExcel = async (file: File | undefined) => {
        if (!file) return;
        setMengunggahExcel(true);
        setGalatExcel(null);

        const body = new FormData();
        body.append('file', file);
        const csrf = document.querySelector<HTMLMetaElement>('meta[name="csrf-token"]')?.content ?? '';

        try {
            const res = await fetch(route('distribusi.permohonan.pratinjau-excel'), {
                method: 'POST',
                headers: { 'X-CSRF-TOKEN': csrf, Accept: 'application/json' },
                body,
            });
            if (!res.ok) {
                const err = await res.json().catch(() => null);
                setGalatExcel(err?.message ?? 'Berkas Excel gagal dibaca. Pastikan format sesuai templat.');
                return;
            }
            const json = await res.json();
            const daftarBaris: PenerimaDraft[] = (json.baris ?? []).map((b: Record<string, unknown>) => ({
                mustahik_id: b.mustahik_id ? String(b.mustahik_id) : '',
                nama: String(b.nama ?? ''),
                nik: String(b.nik ?? ''),
                nik_masked: (b.nik_masked as string | null) ?? null,
                alamat: String(b.alamat ?? ''),
                desa_id: b.desa_id ? String(b.desa_id) : '',
                desa_nama: b.desa_nama ? String(b.desa_nama) : null,
                kecamatan_id: b.kecamatan_id ? String(b.kecamatan_id) : '',
                kecamatan_nama: b.kecamatan_nama ? String(b.kecamatan_nama) : null,
                valid: Boolean(b.valid),
                galat: (b.galat as string[]) ?? [],
                jumlah_riwayat: Number(b.jumlah_riwayat ?? 0),
                total_bantuan_sebelumnya: Number(b.total_bantuan_sebelumnya ?? 0),
                riwayat: (b.riwayat as RiwayatBantuanItem[]) ?? [],
            }));
            setBarisExcel(daftarBaris);
            setRingkasanExcel(json.ringkasan ?? null);
            if (daftarBaris.length > 0) {
                form.setData('jumlah_pm', daftarBaris.length);
            }
        } catch {
            setGalatExcel('Gagal mengunggah dan memeriksa file Excel.');
        } finally {
            setMengunggahExcel(false);
        }
    };

    const hapusBarisExcel = (idx: number) => {
        const sisa = barisExcel.filter((_, i) => i !== idx);
        setBarisExcel(sisa);
        form.setData('jumlah_pm', Math.max(1, sisa.length));
    };

    const tambahBerkas = (files: FileList | null) => {
        if (!files || files.length === 0) return;
        form.setData('berkas', [...form.data.berkas, ...Array.from(files)]);
    };

    const hapusBerkas = (idx: number) => {
        form.setData(
            'berkas',
            form.data.berkas.filter((_, i) => i !== idx),
        );
    };

    const kirimPermohonan = (e: React.FormEvent) => {
        e.preventDefault();
        if (cekAgenda.duplikat) return;

        const daftarPm =
            modeInputPm === 'excel'
                ? barisExcel
                      .filter((b) => b.valid !== false && b.nama.trim() !== '')
                      .map((b) => ({
                          mustahik_id: b.mustahik_id || null,
                          nama: b.nama,
                          nik: b.nik || null,
                          alamat: b.alamat || null,
                          desa_id: b.desa_id || null,
                          kecamatan_id: b.kecamatan_id || null,
                      }))
                : [
                      {
                          mustahik_id: modeSatuan === 'terdaftar' ? pmSatuan.mustahik_id || null : null,
                          nama: pmSatuan.nama,
                          nik: modeSatuan === 'baru' ? pmSatuan.nik || null : null,
                          telepon: modeSatuan === 'baru' ? pmSatuan.telepon || null : null,
                          alamat: pmSatuan.alamat || null,
                          desa_id: pmSatuan.desa_id || null,
                          kecamatan_id: pmSatuan.kecamatan_id || null,
                      },
                  ];

        form.transform((data) => ({
            ...data,
            sumber_dana_id: data.sumber_dana_id || null,
            kegiatan_id: data.kegiatan_id || null,
            asnaf_id: wajibAsnaf ? data.asnaf_id || null : null,
            nominal_diajukan: data.nominal_diajukan > 0 ? data.nominal_diajukan : null,
            penerima_manfaat: daftarPm,
            ajukan_ulang: modeEdit ? true : undefined,
        }));

        if (modeEdit && permohonan_edit) {
            form.post(route('distribusi.permohonan.perbarui', permohonan_edit.id), {
                forceFormData: true,
            });
            return;
        }

        form.post(route('distribusi.permohonan.store'), {
            forceFormData: true,
        });
    };

    const opsiMustahik = React.useMemo(
        () =>
            mustahik_list.map((m) => ({
                value: String(m.id),
                label: m.nama,
                sublabel: [m.kode, m.nik_masked, m.desa_nama].filter(Boolean).join(' · '),
            })),
        [mustahik_list],
    );

    const daftarGalat = Object.values(form.errors as Record<string, string>).filter(Boolean);
    const jumlahLampiranAktif =
        form.data.berkas.length +
        (modeEdit && permohonan_edit ? permohonan_edit.berkas_lama.filter((d) => !form.data.hapus_dokumen_ids.includes(d.id)).length : 0);
    const namaPemohonRingkas =
        form.data.jenis_pemohon === 'lembaga' || !form.data.pemohon_sama_mustahik
            ? form.data.pemohon_nama.trim() || 'Belum diisi'
            : (modeInputPm === 'satuan' ? pmSatuan.nama.trim() : barisExcel.length > 0 ? `${barisExcel.length} penerima Excel` : '') ||
              'Mengikuti Penerima Manfaat';
    const namaPmRingkas =
        modeInputPm === 'excel'
            ? barisExcel.length > 0
                ? `${barisExcel.length} orang (Excel)`
                : 'Belum unggah Excel'
            : pmSatuan.nama.trim() || 'Belum dipilih';

    return (
        <AppLayout breadcrumbs={breadcrumbs}>
            <Head title={modeEdit && permohonan_edit ? `Perbaiki ${permohonan_edit.nomor}` : 'Ajukan Permohonan Bantuan'} />

            <div className="mx-auto flex w-full max-w-[1440px] flex-1 flex-col gap-5 p-4 sm:p-6">
                <PageHeader
                    title={modeEdit && permohonan_edit ? `Perbaiki Permohonan ${permohonan_edit.nomor}` : 'Ajukan Permohonan Bantuan'}
                    description={
                        modeEdit
                            ? 'Perbarui data yang perlu disesuaikan lalu simpan untuk mengajukan kembali ke Kepala Bagian.'
                            : 'Catat permohonan baru dari Pelayanan. Setelah disimpan, berkas langsung masuk ke antrean Kepala Bagian.'
                    }
                    breadcrumbs={breadcrumbs}
                    actions={
                        <Button asChild variant="outline" className="h-9">
                            <Link
                                href={
                                    modeEdit && permohonan_edit
                                        ? route('distribusi.permohonan.show', permohonan_edit.id)
                                        : route('distribusi.permohonan.index')
                                }
                            >
                                {modeEdit ? 'Kembali ke Detail' : 'Kembali ke Daftar'}
                            </Link>
                        </Button>
                    }
                />

                {modeEdit && permohonan_edit?.catatan_rollback_terakhir && (
                    <div className="border-warning/40 bg-warning-soft text-warning flex items-start gap-2.5 rounded-2xl border p-4 text-xs">
                        <AlertTriangle className="mt-0.5 h-4 w-4 shrink-0" aria-hidden="true" />
                        <div>
                            <p className="font-semibold">Alasan Pengembalian ke Pelayanan Mustahik</p>
                            <p className="mt-0.5">{permohonan_edit.catatan_rollback_terakhir}</p>
                        </div>
                    </div>
                )}

                <form onSubmit={kirimPermohonan} className="space-y-6">
                    <div className="grid gap-6 lg:grid-cols-12 lg:items-start">
                        <div className="space-y-5 lg:col-span-8">
                            {/* Kartu 1: Registrasi & Identitas Pemohon */}
                            <section className="bg-card border-border space-y-5 rounded-2xl border p-5 sm:p-6">
                                <HeaderKartuLangkah
                                    nomor={1}
                                    judul="Registrasi & Identitas Pemohon"
                                    deskripsi="Isi nomor agenda, tanggal registrasi, rekomendasi, dan identitas pihak pengaju permohonan."
                                />

                                <div className="space-y-4">
                                    <div className="grid gap-4 sm:grid-cols-2">
                                        <div className="space-y-1.5">
                                            <Label htmlFor="p-agenda">No. Agenda</Label>
                                            <Input
                                                id="p-agenda"
                                                value={form.data.no_agenda}
                                                onChange={(e) => {
                                                    form.setData('no_agenda', e.target.value);
                                                    if (form.errors.no_agenda) {
                                                        form.clearErrors('no_agenda');
                                                    }
                                                }}
                                                placeholder="Otomatis dari sistem"
                                                aria-invalid={cekAgenda.duplikat || Boolean(form.errors.no_agenda)}
                                                className={
                                                    cekAgenda.duplikat || form.errors.no_agenda
                                                        ? 'h-9 border-destructive focus-visible:ring-destructive'
                                                        : 'h-9'
                                                }
                                            />
                                            <p className="text-muted-foreground text-xs">
                                                Terisi otomatis berurutan, dapat disesuaikan dengan buku agenda fisik.
                                            </p>
                                            {cekAgenda.duplikat ? (
                                                <p className="text-destructive flex items-center gap-1.5 text-xs font-medium">
                                                    <AlertTriangle className="h-3.5 w-3.5 shrink-0" aria-hidden="true" />
                                                    <span>
                                                        Nomor agenda sudah digunakan oleh {cekAgenda.pemohon_nama ?? 'permohonan lain'}
                                                        {cekAgenda.tanggal ? ` (${cekAgenda.tanggal})` : ''}. Gunakan nomor agenda lain.
                                                    </span>
                                                </p>
                                            ) : form.errors.no_agenda ? (
                                                <p className="text-destructive text-xs font-medium">{form.errors.no_agenda}</p>
                                            ) : cekAgenda.sedangCek ? (
                                                <p className="text-muted-foreground text-xs">Memeriksa ketersediaan nomor agenda...</p>
                                            ) : null}
                                        </div>

                                        <div className="space-y-1.5">
                                            <Label htmlFor="p-rekomendasi">Rekomendasi (Opsional)</Label>
                                            <Input
                                                id="p-rekomendasi"
                                                value={form.data.rekomendasi}
                                                onChange={(e) => form.setData('rekomendasi', e.target.value)}
                                                placeholder="Nama tokoh, instansi, UPZ, atau pihak perekomendasi..."
                                                className="h-9"
                                            />
                                            <p className="text-muted-foreground text-xs">
                                                Tampil di kolom Rekomendasi pada Lembar Disposisi.
                                            </p>
                                        </div>
                                    </div>

                                    <div className="grid gap-4 sm:grid-cols-2">
                                        <div className="space-y-1.5">
                                            <Label htmlFor="p-tanggal">Tanggal Register</Label>
                                            <DatePicker
                                                id="p-tanggal"
                                                value={form.data.tanggal}
                                                onChange={(v) => form.setData('tanggal', v)}
                                                required
                                            />
                                        </div>

                                        <div className="space-y-1.5">
                                            <Label htmlFor="p-tanggal-permohonan">Tanggal Permohonan (Opsional)</Label>
                                            <DatePicker
                                                id="p-tanggal-permohonan"
                                                value={form.data.tanggal_permohonan}
                                                onChange={(v) => form.setData('tanggal_permohonan', v)}
                                            />
                                        </div>
                                    </div>
                                </div>

                                <div className="border-border space-y-4 border-t pt-4">
                                    <h3 className="text-foreground text-sm font-semibold">Identitas Pemohon</h3>

                                    <div className="grid gap-4 sm:grid-cols-2 sm:items-end">
                                        <div className="flex flex-col gap-1.5">
                                            <Label htmlFor="p-jenis-pemohon">Jenis Pemohon</Label>
                                            <div>
                                                <Select
                                                    value={form.data.jenis_pemohon}
                                                    onValueChange={(v: 'perorangan' | 'lembaga') => {
                                                        form.setData((prev) => ({
                                                            ...prev,
                                                            jenis_pemohon: v,
                                                            pemohon_sama_mustahik: v === 'perorangan' ? prev.pemohon_sama_mustahik : false,
                                                        }));
                                                    }}
                                                >
                                                    <SelectTrigger id="p-jenis-pemohon" className="h-9">
                                                        <SelectValue />
                                                    </SelectTrigger>
                                                    <SelectContent>
                                                        <SelectItem value="perorangan">Perorangan</SelectItem>
                                                        <SelectItem value="lembaga">Lembaga / Yayasan / DKM / Sekolah</SelectItem>
                                                    </SelectContent>
                                                </Select>
                                            </div>
                                        </div>

                                        {form.data.jenis_pemohon === 'perorangan' ? (
                                            <div className="border-border bg-surface-subtle flex h-9 items-center rounded-md border px-3">
                                                <label htmlFor="p-sama-pm" className="flex w-full cursor-pointer items-center gap-2 text-sm font-medium">
                                                    <Checkbox
                                                        id="p-sama-pm"
                                                        checked={form.data.pemohon_sama_mustahik}
                                                        onCheckedChange={(checked) => form.setData('pemohon_sama_mustahik', Boolean(checked))}
                                                    />
                                                    <span>Pemohon adalah Penerima Manfaat langsung</span>
                                                </label>
                                            </div>
                                        ) : (
                                            <div className="flex flex-col gap-1.5">
                                                <Label htmlFor="p-nama-pemohon">Nama Pemohon / Lembaga Pengaju</Label>
                                                <Input
                                                    id="p-nama-pemohon"
                                                    value={form.data.pemohon_nama}
                                                    onChange={(e) => form.setData('pemohon_nama', e.target.value)}
                                                    placeholder="Contoh: DKM Al-Ikhlas / MTs Cianjur"
                                                    className="h-9"
                                                    required
                                                />
                                                {form.errors.pemohon_nama && <p className="text-destructive text-xs">{form.errors.pemohon_nama}</p>}
                                            </div>
                                        )}
                                    </div>

                                    {(form.data.jenis_pemohon === 'lembaga' || !form.data.pemohon_sama_mustahik) && (
                                        <div className="border-border bg-surface-subtle/60 space-y-4 rounded-xl border p-4">
                                            {form.data.jenis_pemohon === 'perorangan' && (
                                                <div className="space-y-1.5">
                                                    <Label htmlFor="p-nama-pemohon">Nama Pemohon (Pengaju)</Label>
                                                    <Input
                                                        id="p-nama-pemohon"
                                                        value={form.data.pemohon_nama}
                                                        onChange={(e) => form.setData('pemohon_nama', e.target.value)}
                                                        placeholder="Nama lengkap yang mengajukan"
                                                        className="h-9"
                                                        required
                                                    />
                                                    {form.errors.pemohon_nama && <p className="text-destructive text-xs">{form.errors.pemohon_nama}</p>}
                                                </div>
                                            )}

                                            <div className="grid gap-4 sm:grid-cols-2">
                                                <div className="space-y-1.5">
                                                    <Label htmlFor="p-telp-pemohon">Nomor Telepon Pemohon</Label>
                                                    <Input
                                                        id="p-telp-pemohon"
                                                        value={form.data.pemohon_telepon}
                                                        onChange={(e) => form.setData('pemohon_telepon', e.target.value)}
                                                        placeholder="08..."
                                                        className="h-9"
                                                    />
                                                    <p className="text-muted-foreground text-xs">Dipakai untuk verifikasi lacak status publik.</p>
                                                </div>

                                                <div className="space-y-1.5">
                                                    <Label htmlFor="p-hub-pemohon">Hubungan / Jabatan</Label>
                                                    <Input
                                                        id="p-hub-pemohon"
                                                        value={form.data.pemohon_hubungan}
                                                        onChange={(e) => form.setData('pemohon_hubungan', e.target.value)}
                                                        placeholder="Keluarga, ketua DKM, pendamping..."
                                                        className="h-9"
                                                    />
                                                </div>
                                            </div>

                                            <div className="space-y-1.5">
                                                <Label htmlFor="p-alamat-pemohon">Alamat Pemohon (Opsional)</Label>
                                                <Input
                                                    id="p-alamat-pemohon"
                                                    value={form.data.pemohon_alamat}
                                                    onChange={(e) => form.setData('pemohon_alamat', e.target.value)}
                                                    placeholder="Kp. / Jl. / Desa / Kecamatan..."
                                                    className="h-9"
                                                />
                                            </div>
                                        </div>
                                    )}
                                </div>
                            </section>

                            {/* Kartu 2: Data Penerima Manfaat */}
                            <section className="bg-card border-border space-y-5 rounded-2xl border p-5 sm:p-6">
                                <HeaderKartuLangkah
                                    nomor={2}
                                    judul="Data Penerima Manfaat"
                                    deskripsi="Pilih penerima terdaftar, daftarkan penerima baru, atau unggah daftar penerima massal dari Excel."
                                    aksi={
                                        <div className="border-border bg-surface-subtle inline-flex rounded-lg border p-1">
                                            <Button
                                                type="button"
                                                variant={modeInputPm === 'satuan' ? 'default' : 'ghost'}
                                                size="sm"
                                                className="h-8 px-3 text-xs"
                                                onClick={() => {
                                                    setModeInputPm('satuan');
                                                    form.setData('jumlah_pm', 1);
                                                }}
                                            >
                                                Input Satuan (1 Orang)
                                            </Button>
                                            <Button
                                                type="button"
                                                variant={modeInputPm === 'excel' ? 'default' : 'ghost'}
                                                size="sm"
                                                className="h-8 px-3 text-xs"
                                                onClick={() => {
                                                    setModeInputPm('excel');
                                                    if (barisExcel.length > 0) {
                                                        form.setData('jumlah_pm', barisExcel.length);
                                                    }
                                                }}
                                            >
                                                Upload Excel (Banyak)
                                            </Button>
                                        </div>
                                    }
                                />

                                {modeInputPm === 'satuan' ? (
                                    <div className="space-y-4">
                                        <div className="flex flex-wrap gap-2 text-xs">
                                            <button
                                                type="button"
                                                onClick={() => setModeSatuan('terdaftar')}
                                                className={`h-8 rounded-md border px-3 font-medium transition-colors ${modeSatuan === 'terdaftar' ? 'border-primary bg-primary-soft text-primary' : 'border-border text-muted-foreground hover:text-foreground'}`}
                                            >
                                                Pilih yang Terdaftar
                                            </button>
                                            <button
                                                type="button"
                                                onClick={() => {
                                                    setModeSatuan('baru');
                                                    setPmSatuan({ mustahik_id: '', nama: '', nik: '', alamat: '', desa_id: '', kecamatan_id: '' });
                                                    setRiwayatSatuan(null);
                                                }}
                                                className={`inline-flex h-8 items-center gap-1.5 rounded-md border px-3 font-medium transition-colors ${modeSatuan === 'baru' ? 'border-primary bg-primary-soft text-primary' : 'border-border text-muted-foreground hover:text-foreground'}`}
                                            >
                                                <UserPlus className="h-3.5 w-3.5" aria-hidden="true" />
                                                <span>Input Penerima Baru</span>
                                            </button>
                                        </div>

                                        {modeSatuan === 'terdaftar' ? (
                                            <div className="space-y-3">
                                                <div className="space-y-1.5">
                                                    <Label htmlFor="pm-pilih">Cari Penerima Manfaat</Label>
                                                    <Combobox
                                                        id="pm-pilih"
                                                        value={pmSatuan.mustahik_id}
                                                        onChange={pilihMasterMustahik}
                                                        placeholder="Ketik nama, kode, atau NIK..."
                                                        options={opsiMustahik}
                                                    />
                                                </div>

                                                {pmSatuan.mustahik_id && (mustahikTerpilih || pmSatuan.nama) && (
                                                    <div className="border-border bg-surface-subtle grid gap-2 rounded-xl border px-4 py-3 text-xs sm:grid-cols-3">
                                                        <div>
                                                            <span className="text-muted-foreground block">Nama / Kode</span>
                                                            <span className="text-foreground font-medium">
                                                                {mustahikTerpilih?.nama ?? pmSatuan.nama}
                                                                {mustahikTerpilih?.kode ? ` (${mustahikTerpilih.kode})` : ''}
                                                            </span>
                                                        </div>
                                                        <div>
                                                            <span className="text-muted-foreground block">NIK / Telepon</span>
                                                            <span className="text-foreground font-medium tabular-nums">
                                                                {mustahikTerpilih?.nik_masked ?? '-'}
                                                                {mustahikTerpilih?.telepon ? ` · ${mustahikTerpilih.telepon}` : ''}
                                                            </span>
                                                        </div>
                                                        <div>
                                                            <span className="text-muted-foreground block">Wilayah &amp; Alamat</span>
                                                            <span className="text-foreground font-medium">
                                                                {[mustahikTerpilih?.desa_nama, mustahikTerpilih?.kecamatan_nama]
                                                                    .filter(Boolean)
                                                                    .join(', ') || pmSatuan.alamat || '-'}
                                                            </span>
                                                        </div>
                                                    </div>
                                                )}
                                            </div>
                                        ) : (
                                            <div className="grid gap-4 sm:grid-cols-2">
                                                <div className="space-y-1.5">
                                                    <Label htmlFor="pm-nama">Nama Lengkap Penerima Manfaat</Label>
                                                    <Input
                                                        id="pm-nama"
                                                        value={pmSatuan.nama}
                                                        onChange={(e) => {
                                                            const namaBaru = e.target.value;
                                                            setPmSatuan((prev) => ({ ...prev, nama: namaBaru }));
                                                            if (form.data.jenis_pemohon === 'perorangan' && form.data.pemohon_sama_mustahik) {
                                                                form.setData('pemohon_nama', namaBaru);
                                                            }
                                                        }}
                                                        className="h-9"
                                                        required={modeInputPm === 'satuan'}
                                                    />
                                                </div>

                                                <InputNIK
                                                    id="pm-nik"
                                                    label="NIK (16 Digit)"
                                                    value={pmSatuan.nik}
                                                    onChange={(val) => {
                                                        setPmSatuan((prev) => ({ ...prev, nik: val }));
                                                        if (val.length === 16) {
                                                            void ambilRiwayat({ nik: val });
                                                        } else {
                                                            setRiwayatSatuan(null);
                                                        }
                                                    }}
                                                />

                                                <div className="space-y-1.5">
                                                    <Label htmlFor="pm-telp">Nomor Telepon / HP (Opsional)</Label>
                                                    <Input
                                                        id="pm-telp"
                                                        value={pmSatuan.telepon ?? ''}
                                                        onChange={(e) => setPmSatuan((prev) => ({ ...prev, telepon: e.target.value }))}
                                                        placeholder="08..."
                                                        className="h-9"
                                                    />
                                                </div>

                                                <div className="space-y-1.5">
                                                    <Label htmlFor="pm-kec">Kecamatan</Label>
                                                    <Select
                                                        value={pmSatuan.kecamatan_id || 'semua'}
                                                        onValueChange={(v) =>
                                                            setPmSatuan((prev) => ({
                                                                ...prev,
                                                                kecamatan_id: v === 'semua' ? '' : v,
                                                                desa_id: '',
                                                            }))
                                                        }
                                                    >
                                                        <SelectTrigger id="pm-kec" className="h-9">
                                                            <SelectValue placeholder="Pilih kecamatan" />
                                                        </SelectTrigger>
                                                        <SelectContent>
                                                            <SelectItem value="semua">Semua Kecamatan</SelectItem>
                                                            {kecamatan_list.map((k) => (
                                                                <SelectItem key={k.id} value={String(k.id)}>
                                                                    {k.nama}
                                                                </SelectItem>
                                                            ))}
                                                        </SelectContent>
                                                    </Select>
                                                </div>

                                                <div className="space-y-1.5">
                                                    <Label htmlFor="pm-desa">Desa / Kelurahan</Label>
                                                    <Combobox
                                                        id="pm-desa"
                                                        value={pmSatuan.desa_id}
                                                        onChange={(v) => {
                                                            const d = desa_list.find((item) => String(item.id) === v);
                                                            setPmSatuan((prev) => ({
                                                                ...prev,
                                                                desa_id: v,
                                                                kecamatan_id: d ? String(d.kecamatan_id) : prev.kecamatan_id,
                                                            }));
                                                        }}
                                                        placeholder="Pilih desa..."
                                                        options={desaTersedia.map((d) => ({
                                                            value: String(d.id),
                                                            label: d.nama,
                                                            sublabel: d.kecamatan ?? undefined,
                                                        }))}
                                                    />
                                                </div>

                                                <div className="space-y-1.5">
                                                    <Label htmlFor="pm-alamat">Alamat Lengkap</Label>
                                                    <Input
                                                        id="pm-alamat"
                                                        value={pmSatuan.alamat}
                                                        onChange={(e) => setPmSatuan((prev) => ({ ...prev, alamat: e.target.value }))}
                                                        placeholder="Kp. / Jl. / RT / RW..."
                                                        className="h-9"
                                                    />
                                                </div>
                                            </div>
                                        )}
                                    </div>
                                ) : (
                                    <div className="space-y-4">
                                        <div className="border-border bg-surface-subtle flex flex-wrap items-center justify-between gap-3 rounded-xl border p-4 text-xs">
                                            <div>
                                                <p className="text-foreground font-semibold">Impor Banyak Penerima Manfaat via Excel</p>
                                                <p className="text-muted-foreground mt-0.5">
                                                    Unduh templat resmi berkolom Nama, NIK, Alamat, Desa, dan Kecamatan lalu unggah kembali di sini.
                                                </p>
                                            </div>
                                            <div className="flex flex-wrap gap-2">
                                                <Button asChild type="button" variant="outline" size="sm" className="h-9 gap-1.5">
                                                    <a href={route('distribusi.permohonan.template-penerima')}>
                                                        <FileDown className="h-3.5 w-3.5" aria-hidden="true" />
                                                        <span>Unduh Templat Excel</span>
                                                    </a>
                                                </Button>
                                                <label
                                                    htmlFor="upload-pm-excel"
                                                    className="bg-primary text-primary-foreground hover:bg-primary-hover inline-flex h-9 cursor-pointer items-center gap-1.5 rounded-md px-3.5 text-xs font-medium"
                                                >
                                                    <Upload className="h-3.5 w-3.5" aria-hidden="true" />
                                                    <span>{mengunggahExcel ? 'Membaca...' : 'Unggah File Excel'}</span>
                                                </label>
                                                <input
                                                    id="upload-pm-excel"
                                                    type="file"
                                                    accept=".xlsx,.xls,.csv"
                                                    className="sr-only"
                                                    onChange={(e) => void pilihExcel(e.target.files?.[0])}
                                                />
                                            </div>
                                        </div>

                                        {galatExcel && (
                                            <div role="alert" className="border-destructive/40 bg-destructive-soft text-destructive rounded-xl border p-3 text-xs">
                                                {galatExcel}
                                            </div>
                                        )}

                                        {ringkasanExcel && (
                                            <div className="border-border bg-surface-subtle/60 rounded-xl border px-4 py-2.5 text-xs font-semibold">
                                                Pratinjau: {ringkasanExcel.total_baris} baris · {ringkasanExcel.valid} valid ·{' '}
                                                {ringkasanExcel.bermasalah} perlu dicek · {ringkasanExcel.pernah_dibantu} punya riwayat bantuan
                                            </div>
                                        )}

                                        {barisExcel.length === 0 ? (
                                            <EmptyState
                                                title="Belum Ada Data Excel Diunggah"
                                                description="Unggah templat Excel yang sudah diisi untuk menampilkan pratinjau penerima manfaat dan riwayat bantuannya."
                                            />
                                        ) : (
                                            <div className="border-border max-h-72 overflow-x-auto overflow-y-auto rounded-xl border">
                                                <table className="w-full text-left text-xs">
                                                    <thead className="bg-surface-subtle text-muted-foreground border-b">
                                                        <tr>
                                                            <th className="px-3 py-2 font-medium">Nama</th>
                                                            <th className="px-3 py-2 font-medium">NIK</th>
                                                            <th className="px-3 py-2 font-medium">Wilayah</th>
                                                            <th className="px-3 py-2 font-medium">Status / Riwayat</th>
                                                            <th className="px-3 py-2 text-right font-medium">Hapus</th>
                                                        </tr>
                                                    </thead>
                                                    <tbody className="divide-border divide-y">
                                                        {barisExcel.map((b, idx) => (
                                                            <tr key={`${b.nama}-${idx}`}>
                                                                <td className="text-foreground px-3 py-2 font-medium">{b.nama}</td>
                                                                <td className="text-muted-foreground px-3 py-2 tabular-nums">
                                                                    {b.nik_masked ?? 'Tanpa NIK'}
                                                                </td>
                                                                <td className="text-muted-foreground px-3 py-2">
                                                                    {[b.desa_nama, b.kecamatan_nama].filter(Boolean).join(', ') || '-'}
                                                                </td>
                                                                <td className="px-3 py-2">
                                                                    <div className="space-y-1">
                                                                        {b.galat && b.galat.length > 0 && (
                                                                            <p className="text-destructive font-medium">{b.galat.join(', ')}</p>
                                                                        )}
                                                                        {(b.jumlah_riwayat ?? 0) > 0 ? (
                                                                            <StatusBadge
                                                                                status="warning"
                                                                                variant="warning"
                                                                                label={`Pernah dibantu ${b.jumlah_riwayat}x (${formatRupiah(b.total_bantuan_sebelumnya ?? 0)})`}
                                                                            />
                                                                        ) : (!b.galat || b.galat.length === 0) ? (
                                                                            <span className="text-success font-medium">Siap diimpor</span>
                                                                        ) : null}
                                                                    </div>
                                                                </td>
                                                                <td className="px-3 py-2 text-right">
                                                                    <Button
                                                                        type="button"
                                                                        variant="ghost"
                                                                        size="sm"
                                                                        className="text-destructive h-7 px-2"
                                                                        onClick={() => hapusBarisExcel(idx)}
                                                                    >
                                                                        <Trash2 className="h-3.5 w-3.5" aria-hidden="true" />
                                                                    </Button>
                                                                </td>
                                                            </tr>
                                                        ))}
                                                    </tbody>
                                                </table>
                                            </div>
                                        )}
                                    </div>
                                )}

                                <div className="border-border space-y-4 border-t pt-4">
                                    <div className="grid gap-4 sm:grid-cols-2">
                                        <div className="space-y-1.5">
                                            <Label htmlFor="p-pekerjaan">Mata Pencaharian (Opsional)</Label>
                                            <Select
                                                value={form.data.mata_pencaharian || 'kosong'}
                                                onValueChange={(v) =>
                                                    form.setData((prev) => ({
                                                        ...prev,
                                                        mata_pencaharian: v === 'kosong' ? '' : v,
                                                        mata_pencaharian_lainnya: v === 'Lainnya' ? prev.mata_pencaharian_lainnya : '',
                                                    }))
                                                }
                                            >
                                                <SelectTrigger id="p-pekerjaan" className="h-9">
                                                    <SelectValue placeholder="Pilih mata pencaharian..." />
                                                </SelectTrigger>
                                                <SelectContent>
                                                    <SelectItem value="kosong">Belum diisi</SelectItem>
                                                    {opsi_mata_pencaharian.map((opsi) => (
                                                        <SelectItem key={opsi} value={opsi}>
                                                            {opsi}
                                                        </SelectItem>
                                                    ))}
                                                </SelectContent>
                                            </Select>
                                        </div>

                                        <div className="space-y-1.5">
                                            <Label htmlFor="p-jumlah-pm">Jumlah Penerima Manfaat (orang)</Label>
                                            <Input
                                                id="p-jumlah-pm"
                                                type="number"
                                                min={1}
                                                value={form.data.jumlah_pm}
                                                onChange={(e) => form.setData('jumlah_pm', Math.max(1, Number(e.target.value) || 1))}
                                                className="h-9"
                                                required
                                            />
                                        </div>
                                    </div>

                                    {form.data.mata_pencaharian === 'Lainnya' && (
                                        <div className="space-y-1.5 sm:max-w-md">
                                            <Label htmlFor="p-pekerjaan-lain">Sebutkan Mata Pencaharian</Label>
                                            <Input
                                                id="p-pekerjaan-lain"
                                                value={form.data.mata_pencaharian_lainnya}
                                                onChange={(e) => form.setData('mata_pencaharian_lainnya', e.target.value)}
                                                placeholder="Contoh: Guru Ngaji, Sopir..."
                                                className="h-9"
                                            />
                                        </div>
                                    )}
                                </div>
                            </section>

                            {/* Kartu 3: Program, Perihal & Sumber Dana */}
                            <section className="bg-card border-border space-y-5 rounded-2xl border p-5 sm:p-6">
                                <HeaderKartuLangkah
                                    nomor={3}
                                    judul="Program, Perihal & Sumber Dana"
                                    deskripsi="Tentukan program tujuan dan perihal bantuan. Pengaturan sumber dana awal bersifat opsional."
                                />

                                <div className="grid gap-4 sm:grid-cols-2">
                                    <div className="space-y-1.5">
                                        <Label htmlFor="p-program">Program</Label>
                                        <Select
                                            value={form.data.program_id}
                                            onValueChange={(v) =>
                                                form.setData((prev) => ({
                                                    ...prev,
                                                    program_id: v,
                                                    kegiatan_id: '',
                                                }))
                                            }
                                        >
                                            <SelectTrigger id="p-program" className="h-9">
                                                <SelectValue placeholder="Pilih program" />
                                            </SelectTrigger>
                                            <SelectContent>
                                                {program_list.map((pr) => (
                                                    <SelectItem key={pr.id} value={String(pr.id)}>
                                                        {pr.nama} ({pr.sub_bidang === 'pendayagunaan' ? 'Pendayagunaan' : 'Pendistribusian'})
                                                    </SelectItem>
                                                ))}
                                            </SelectContent>
                                        </Select>
                                    </div>

                                    <div className="space-y-1.5">
                                        <Label htmlFor="p-kegiatan">Kegiatan (Opsional di Awal)</Label>
                                        <Select value={form.data.kegiatan_id || 'kosong'} onValueChange={(v) => form.setData('kegiatan_id', v === 'kosong' ? '' : v)}>
                                            <SelectTrigger id="p-kegiatan" className="h-9">
                                                <SelectValue placeholder="Pilih kegiatan..." />
                                            </SelectTrigger>
                                            <SelectContent>
                                                <SelectItem value="kosong">Belum dipilih (opsional di awal)</SelectItem>
                                                {kegiatanTersedia.map((k) => (
                                                    <SelectItem key={k.id} value={String(k.id)}>
                                                        {k.nama}
                                                    </SelectItem>
                                                ))}
                                            </SelectContent>
                                        </Select>
                                    </div>
                                </div>

                                <div className="grid gap-4 sm:grid-cols-3">
                                    <div className="space-y-1.5 sm:col-span-2">
                                        <Label htmlFor="p-perihal">Perihal Permohonan</Label>
                                        <Input
                                            id="p-perihal"
                                            value={form.data.perihal}
                                            onChange={(e) => form.setData('perihal', e.target.value)}
                                            placeholder="Contoh: Bantuan biaya pengobatan rawat inap / renovasi madrasah"
                                            className="h-9"
                                            required
                                        />
                                        {form.errors.perihal && <p className="text-destructive text-xs">{form.errors.perihal}</p>}
                                    </div>

                                    <div className="space-y-1.5">
                                        <Label htmlFor="p-nominal">Nominal Permohonan (Opsional)</Label>
                                        <InputRupiah
                                            id="p-nominal"
                                            value={form.data.nominal_diajukan}
                                            onChange={(v) => form.setData('nominal_diajukan', v)}
                                        />
                                        <p className="text-muted-foreground text-xs">Kosongkan bila tidak mencantumkan angka ajuan.</p>
                                    </div>
                                </div>

                                <Collapsible
                                    open={bukaPendanaanAwal}
                                    onOpenChange={setBukaPendanaanAwal}
                                    className="border-border bg-surface-subtle/40 rounded-xl border"
                                >
                                    <CollapsibleTrigger asChild>
                                        <button
                                            type="button"
                                            className="hover:bg-surface-subtle/80 flex w-full items-center justify-between gap-3 rounded-xl px-4 py-3 text-left transition-colors"
                                        >
                                            <div>
                                                <p className="text-foreground text-sm font-medium">
                                                    Sumber Dana, Asnaf &amp; Via UPZ (Opsional di Awal)
                                                </p>
                                                <p className="text-muted-foreground mt-0.5 text-xs">{ringkasanPendanaan}</p>
                                            </div>
                                            <ChevronDown
                                                className={`text-muted-foreground h-4 w-4 shrink-0 transition-transform ${bukaPendanaanAwal ? 'rotate-180' : ''}`}
                                                aria-hidden="true"
                                            />
                                        </button>
                                    </CollapsibleTrigger>
                                    <CollapsibleContent className="border-border space-y-4 border-t px-4 pt-3 pb-4">
                                        <div className="grid gap-4 sm:grid-cols-2">
                                            <div className="space-y-1.5">
                                                <Label htmlFor="p-sumber">Sumber Dana</Label>
                                                <Select
                                                    value={form.data.sumber_dana_id || 'belum'}
                                                    onValueChange={(v) =>
                                                        form.setData((prev) => ({
                                                            ...prev,
                                                            sumber_dana_id: v === 'belum' ? '' : v,
                                                            asnaf_id: '',
                                                        }))
                                                    }
                                                >
                                                    <SelectTrigger id="p-sumber" className="h-9">
                                                        <SelectValue />
                                                    </SelectTrigger>
                                                    <SelectContent>
                                                        <SelectItem value="belum">Ditentukan Kepala Bagian</SelectItem>
                                                        {sumber_dana_list.map((s) => (
                                                            <SelectItem key={s.id} value={String(s.id)}>
                                                                {s.nama}
                                                                {bisa_lihat_saldo_dana && s.saldo_tersedia !== null
                                                                    ? ` (${formatRupiah(s.saldo_tersedia)})`
                                                                    : ''}
                                                            </SelectItem>
                                                        ))}
                                                    </SelectContent>
                                                </Select>
                                            </div>

                                            <div className="space-y-1.5">
                                                <Label htmlFor="p-asnaf">Asnaf {wajibAsnaf ? '(Wajib untuk Zakat)' : '(Khusus Zakat)'}</Label>
                                                <Select
                                                    value={form.data.asnaf_id || 'kosong'}
                                                    onValueChange={(v) => form.setData('asnaf_id', v === 'kosong' ? '' : v)}
                                                    disabled={!wajibAsnaf}
                                                >
                                                    <SelectTrigger id="p-asnaf" className="h-9">
                                                        <SelectValue placeholder={wajibAsnaf ? 'Pilih asnaf...' : 'Berlaku jika sumber Zakat'} />
                                                    </SelectTrigger>
                                                    <SelectContent>
                                                        <SelectItem value="kosong">Pilih Asnaf</SelectItem>
                                                        {asnaf_list.map((a) => (
                                                            <SelectItem key={a.id} value={String(a.id)}>
                                                                {a.nama}
                                                            </SelectItem>
                                                        ))}
                                                    </SelectContent>
                                                </Select>
                                                {form.errors.asnaf_id && <p className="text-destructive text-xs">{form.errors.asnaf_id}</p>}
                                            </div>
                                        </div>

                                        <label htmlFor="p-via-upz" className="flex cursor-pointer items-center gap-2 text-sm font-medium">
                                            <Checkbox
                                                id="p-via-upz"
                                                checked={form.data.via_upz}
                                                onCheckedChange={(checked) => form.setData('via_upz', Boolean(checked))}
                                            />
                                            <span>Penyaluran Melalui UPZ (Via UPZ)</span>
                                        </label>
                                    </CollapsibleContent>
                                </Collapsible>
                            </section>

                            {/* Kartu 4: Keterangan & Berkas Persyaratan */}
                            <section className="bg-card border-border space-y-5 rounded-2xl border p-5 sm:p-6">
                                <HeaderKartuLangkah
                                    nomor={4}
                                    judul="Keterangan & Berkas Persyaratan"
                                    deskripsi="Tambahkan catatan pendukung dan lampirkan dokumen proposal, KTP, atau KK."
                                />

                                <div className="space-y-1.5">
                                    <Label htmlFor="p-uraian">Keterangan Tambahan (Opsional)</Label>
                                    <textarea
                                        id="p-uraian"
                                        rows={3}
                                        value={form.data.uraian}
                                        onChange={(e) => form.setData('uraian', e.target.value)}
                                        placeholder="Catatan kondisi lapangan atau informasi pendukung lain..."
                                        className="border-border-strong bg-card text-foreground placeholder:text-muted-foreground focus-visible:ring-ring w-full rounded-md border px-3 py-2 text-sm focus-visible:ring-2 focus-visible:outline-hidden"
                                    />
                                </div>

                                <div className="space-y-2">
                                    <div className="flex flex-wrap items-center justify-between gap-2">
                                        <Label htmlFor="p-berkas">Upload Berkas Persyaratan (PDF, JPG, PNG maks. 5 MB)</Label>
                                        <label
                                            htmlFor="p-berkas"
                                            className="border-border-strong hover:bg-surface-subtle inline-flex h-9 cursor-pointer items-center gap-1.5 rounded-md border px-3 text-xs font-medium"
                                        >
                                            <Upload className="h-3.5 w-3.5" aria-hidden="true" />
                                            <span>Tambah Berkas</span>
                                        </label>
                                        <input
                                            id="p-berkas"
                                            type="file"
                                            multiple
                                            accept=".pdf,.jpg,.jpeg,.png"
                                            className="sr-only"
                                            onChange={(e) => tambahBerkas(e.target.files)}
                                        />
                                    </div>

                                    {modeEdit && permohonan_edit && permohonan_edit.berkas_lama.length > 0 && (
                                        <div className="border-border bg-surface-subtle space-y-2 rounded-xl border p-3 text-xs">
                                            <p className="text-foreground font-semibold">Berkas Persyaratan Tersimpan</p>
                                            <ul className="divide-border divide-y">
                                                {permohonan_edit.berkas_lama.map((dok) => {
                                                    const ditandaiHapus = form.data.hapus_dokumen_ids.includes(dok.id);
                                                    return (
                                                        <li key={dok.id} className="flex flex-wrap items-center justify-between gap-2 py-1.5">
                                                            <span className={ditandaiHapus ? 'text-muted-foreground line-through' : 'text-foreground font-medium'}>
                                                                {dok.nama_file}
                                                            </span>
                                                            <div className="flex items-center gap-2">
                                                                {dok.url_unduh && !ditandaiHapus && (
                                                                    <a href={dok.url_unduh} className="text-primary inline-flex items-center gap-1 hover:underline">
                                                                        <FileDown className="h-3.5 w-3.5" aria-hidden="true" />
                                                                        <span>Unduh</span>
                                                                    </a>
                                                                )}
                                                                <Button
                                                                    type="button"
                                                                    variant="ghost"
                                                                    size="sm"
                                                                    className={ditandaiHapus ? 'text-primary h-7 px-2' : 'text-destructive h-7 px-2'}
                                                                    onClick={() => toggleHapusBerkasLama(dok.id)}
                                                                >
                                                                    {ditandaiHapus ? (
                                                                        <>
                                                                            <Undo2 className="mr-1 h-3.5 w-3.5" aria-hidden="true" />
                                                                            <span>Batal Hapus</span>
                                                                        </>
                                                                    ) : (
                                                                        <>
                                                                            <Trash2 className="mr-1 h-3.5 w-3.5" aria-hidden="true" />
                                                                            <span>Hapus</span>
                                                                        </>
                                                                    )}
                                                                </Button>
                                                            </div>
                                                        </li>
                                                    );
                                                })}
                                            </ul>
                                        </div>
                                    )}

                                    {form.data.berkas.length === 0 ? (
                                        <p className="text-muted-foreground text-xs">
                                            {modeEdit ? 'Belum ada berkas baru ditambahkan.' : 'Belum ada berkas dilampirkan.'}
                                        </p>
                                    ) : (
                                        <ul className="divide-border border-border divide-y rounded-xl border">
                                            {form.data.berkas.map((file, idx) => (
                                                <li key={`${file.name}-${idx}`} className="flex items-center justify-between px-3 py-2 text-xs">
                                                    <span className="truncate font-medium">{file.name}</span>
                                                    <Button
                                                        type="button"
                                                        variant="ghost"
                                                        size="sm"
                                                        className="text-destructive h-7 px-2"
                                                        onClick={() => hapusBerkas(idx)}
                                                    >
                                                        <Trash2 className="h-3.5 w-3.5" aria-hidden="true" />
                                                    </Button>
                                                </li>
                                            ))}
                                        </ul>
                                    )}
                                </div>

                                {modeEdit && (
                                    <div className="space-y-1.5">
                                        <Label htmlFor="p-catatan-revisi">Catatan Perbaikan untuk Kepala Bagian (Opsional)</Label>
                                        <Input
                                            id="p-catatan-revisi"
                                            value={form.data.catatan_perbaikan}
                                            onChange={(e) => form.setData('catatan_perbaikan', e.target.value)}
                                            placeholder="Contoh: NIK dan proposal pemohon sudah diperbaiki..."
                                            className="h-9"
                                        />
                                    </div>
                                )}
                            </section>
                        </div>

                        {/* Kolom Kanan Sticky: Ringkasan, Aksi Simpan & Riwayat Bantuan */}
                        <aside className="space-y-4 lg:col-span-4 lg:sticky lg:top-20">
                            <section className="bg-card border-border space-y-4 rounded-2xl border p-5">
                                <div className="flex items-center justify-between gap-2">
                                    <h2 className="text-foreground text-base font-semibold">Ringkasan Pengajuan</h2>
                                    <span className="bg-primary-soft text-primary rounded-full px-2.5 py-0.5 text-[11px] font-medium">
                                        {modeEdit ? 'Mode Perbaikan' : 'Pengajuan Baru'}
                                    </span>
                                </div>

                                <dl className="divide-border divide-y text-xs">
                                    <div className="flex items-start justify-between gap-3 py-2">
                                        <dt className="text-muted-foreground">No. Agenda</dt>
                                        <dd className={`text-right font-semibold tabular-nums ${cekAgenda.duplikat ? 'text-destructive' : 'text-foreground'}`}>
                                            {form.data.no_agenda.trim() || '-'}
                                            {cekAgenda.duplikat ? ' (Duplikat)' : ''}
                                        </dd>
                                    </div>
                                    <div className="flex items-start justify-between gap-3 py-2">
                                        <dt className="text-muted-foreground">Tgl. Register</dt>
                                        <dd className="text-foreground text-right font-medium tabular-nums">{form.data.tanggal || '-'}</dd>
                                    </div>
                                    <div className="flex items-start justify-between gap-3 py-2">
                                        <dt className="text-muted-foreground">Pemohon</dt>
                                        <dd className="text-foreground text-right font-medium">{namaPemohonRingkas}</dd>
                                    </div>
                                    <div className="flex items-start justify-between gap-3 py-2">
                                        <dt className="text-muted-foreground">Penerima Manfaat</dt>
                                        <dd className="text-foreground text-right font-medium">
                                            {namaPmRingkas} ({form.data.jumlah_pm} orang)
                                        </dd>
                                    </div>
                                    <div className="flex items-start justify-between gap-3 py-2">
                                        <dt className="text-muted-foreground">Program &amp; Kegiatan</dt>
                                        <dd className="text-foreground text-right font-medium">
                                            {programTerpilih?.nama ?? '-'}
                                            {kegiatanTerpilih ? ` · ${kegiatanTerpilih.nama}` : ''}
                                        </dd>
                                    </div>
                                    <div className="flex items-start justify-between gap-3 py-2">
                                        <dt className="text-muted-foreground">Sumber Dana</dt>
                                        <dd className="text-foreground text-right font-medium">
                                            {sumberTerpilih?.nama ?? 'Ditentukan Kabag'}
                                            {form.data.via_upz && (
                                                <span className="bg-primary-soft text-primary ml-1.5 inline-block rounded px-1.5 py-0.5 text-[10px] font-semibold">
                                                    Via UPZ
                                                </span>
                                            )}
                                        </dd>
                                    </div>
                                    <div className="flex items-start justify-between gap-3 py-2">
                                        <dt className="text-muted-foreground">Nominal Ajuan</dt>
                                        <dd className="text-foreground text-right font-semibold tabular-nums">
                                            {form.data.nominal_diajukan > 0 ? formatRupiah(form.data.nominal_diajukan) : 'Tanpa nominal awal'}
                                        </dd>
                                    </div>
                                    <div className="flex items-start justify-between gap-3 pt-2">
                                        <dt className="text-muted-foreground">Lampiran</dt>
                                        <dd className="text-foreground text-right font-medium tabular-nums">{jumlahLampiranAktif} berkas</dd>
                                    </div>
                                </dl>

                                {daftarGalat.length > 0 && (
                                    <div role="alert" className="border-destructive/40 bg-destructive-soft text-destructive rounded-xl border p-3 text-xs">
                                        <p className="font-semibold">Periksa kembali data pengajuan berikut:</p>
                                        <ul className="mt-1 list-disc pl-4">
                                            {daftarGalat.map((pesan) => (
                                                <li key={pesan}>{pesan}</li>
                                            ))}
                                        </ul>
                                    </div>
                                )}

                                <div className="border-border space-y-2.5 border-t pt-4">
                                    <Button
                                        type="submit"
                                        className="h-9 w-full gap-1.5"
                                        disabled={form.processing || cekAgenda.duplikat || cekAgenda.sedangCek}
                                    >
                                        {modeEdit ? <Save className="h-4 w-4" aria-hidden="true" /> : <Plus className="h-4 w-4" aria-hidden="true" />}
                                        <span>
                                            {form.processing
                                                ? 'Menyimpan...'
                                                : modeEdit
                                                  ? 'Simpan Perbaikan & Ajukan Ulang'
                                                  : 'Simpan & Teruskan ke Kepala Bagian'}
                                        </span>
                                    </Button>
                                    <Button asChild type="button" variant="outline" className="h-9 w-full">
                                        <Link
                                            href={
                                                modeEdit && permohonan_edit
                                                    ? route('distribusi.permohonan.show', permohonan_edit.id)
                                                    : route('distribusi.permohonan.index')
                                            }
                                        >
                                            Batal
                                        </Link>
                                    </Button>
                                </div>
                            </section>

                            <section className="bg-card border-border space-y-3 rounded-2xl border p-5 text-xs">
                                <div className="flex items-center gap-1.5 font-semibold">
                                    <History className="text-primary h-4 w-4" aria-hidden="true" />
                                    <h2 className="text-foreground text-sm font-semibold">Riwayat Bantuan Penerima Manfaat</h2>
                                </div>

                                {modeInputPm === 'excel' ? (
                                    ringkasanExcel ? (
                                        <div className="space-y-1.5">
                                            <p className="text-foreground font-medium">
                                                Terbaca {ringkasanExcel.total_baris} penerima ({ringkasanExcel.valid} valid,{' '}
                                                {ringkasanExcel.bermasalah} perlu dicek).
                                            </p>
                                            {ringkasanExcel.pernah_dibantu > 0 ? (
                                                <p className="bg-warning-soft text-warning rounded-lg p-2 font-medium">
                                                    {ringkasanExcel.pernah_dibantu} penerima dalam file tercatat pernah menerima bantuan sebelumnya.
                                                </p>
                                            ) : (
                                                <p className="text-success font-medium">Tidak ada penerima dengan riwayat bantuan sebelumnya.</p>
                                            )}
                                        </div>
                                    ) : (
                                        <p className="text-muted-foreground">
                                            Unggah file Excel penerima manfaat untuk memeriksa riwayat bantuan tiap NIK secara otomatis.
                                        </p>
                                    )
                                ) : (
                                    <>
                                        {memuatRiwayat && <p className="text-muted-foreground">Memeriksa riwayat bantuan...</p>}
                                        {!memuatRiwayat && !riwayatSatuan && (
                                            <p className="text-muted-foreground">
                                                Pilih penerima terdaftar atau masukkan 16 digit NIK untuk melihat riwayat bantuan sebelumnya.
                                            </p>
                                        )}
                                        {!memuatRiwayat && riwayatSatuan && riwayatSatuan.jumlah_riwayat === 0 && (
                                            <div className="text-success flex items-center gap-1.5">
                                                <CheckCircle2 className="h-3.5 w-3.5 shrink-0" aria-hidden="true" />
                                                <span>Belum pernah tercatat menerima bantuan sebelumnya.</span>
                                            </div>
                                        )}
                                        {!memuatRiwayat && riwayatSatuan && riwayatSatuan.jumlah_riwayat > 0 && (
                                            <div className="space-y-2">
                                                <div className="bg-warning-soft text-warning flex items-start gap-1.5 rounded-lg p-2 font-medium">
                                                    <AlertTriangle className="mt-0.5 h-3.5 w-3.5 shrink-0" aria-hidden="true" />
                                                    <span>
                                                        Tercatat {riwayatSatuan.jumlah_riwayat} pengajuan sebelumnya (total dicairkan{' '}
                                                        {formatRupiah(riwayatSatuan.total_nominal)}). Tetap bisa diajukan jika layak dibantu kembali.
                                                    </span>
                                                </div>
                                                <ul className="divide-border divide-y">
                                                    {riwayatSatuan.riwayat.slice(0, 5).map((r) => (
                                                        <li key={`${r.sumber}-${r.id}`} className="py-1.5">
                                                            <div className="flex items-center justify-between gap-2">
                                                                <span className="text-foreground font-medium">{r.program}</span>
                                                                <span className="font-semibold tabular-nums">{formatRupiah(r.nominal)}</span>
                                                            </div>
                                                            <p className="text-muted-foreground">
                                                                {r.tanggal} · {r.nomor} · {r.status_label}
                                                            </p>
                                                        </li>
                                                    ))}
                                                </ul>
                                            </div>
                                        )}
                                    </>
                                )}
                            </section>
                        </aside>
                    </div>
                </form>
            </div>
        </AppLayout>
    );
}
