import {
    BagianKetuaLembaga,
    EmptyState,
    InputNIK,
    InputRupiah,
    InputTelepon,
    PageHeader,
    StatusBadge,
    type WilayahDesaOpsi,
    type WilayahKecamatanOpsi,
} from '@/components/app';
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
import { AlertTriangle, CheckCircle2, ChevronDown, FileDown, History, Info, Plus, Save, Trash2, Undo2, Upload, UserPlus } from 'lucide-react';
import * as React from 'react';

interface MustahikOpsi {
    id: number;
    kode: string;
    jenis: 'perorangan' | 'lembaga';
    nama: string;
    nik_masked: string | null;
    telepon: string | null;
    alamat: string | null;
    alamat_domisili: string | null;
    alamat_usaha: string | null;
    desa_id: number | null;
    kecamatan_id: number | null;
    desa_nama: string | null;
    kecamatan_nama: string | null;
    penanggung_jawab?: string | null;
    nik_pj_masked?: string | null;
    jenis_kelamin_pj?: string | null;
    alamat_pj?: string | null;
    kecamatan_pj_id?: number | null;
    desa_pj_id?: number | null;
    mata_pencaharian?: string | null;
    mata_pencaharian_lainnya?: string | null;
}

interface PemohonOpsi {
    id: number;
    kode: string;
    jenis: 'perorangan' | 'lembaga' | 'kegiatan_baznas';
    nama: string;
    nik_masked: string | null;
    telepon: string | null;
    hubungan: string | null;
    alamat: string | null;
    kecamatan_id: number | null;
    desa_id: number | null;
    kecamatan_nama: string | null;
    desa_nama: string | null;
    user_id: number | null;
    user_nama: string | null;
    penanggung_jawab: string | null;
    nik_pj_masked: string | null;
    jenis_kelamin_pj: string | null;
    alamat_pj: string | null;
    kecamatan_pj_id: number | null;
    desa_pj_id: number | null;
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
    mode: 'terdaftar' | 'baru';
    mustahik_id: string;
    jenis: 'perorangan' | 'lembaga';
    nama: string;
    nik: string;
    telepon: string;
    nik_masked?: string | null;
    alamat: string;
    alamat_domisili: string;
    alamat_usaha: string;
    desa_id: string;
    desa_nama?: string | null;
    kecamatan_id: string;
    kecamatan_nama?: string | null;
    penanggung_jawab: string;
    nik_pj: string;
    jenis_kelamin_pj: string;
    alamat_pj: string;
    kecamatan_pj_id: string;
    desa_pj_id: string;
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
    jenis_pemohon: 'perorangan' | 'lembaga' | 'kegiatan_baznas';
    pemohon_id?: string;
    pemohon_user_id?: string;
    pemohon_sama_mustahik: boolean;
    pemohon_nama: string;
    pemohon_telepon: string;
    pemohon_hubungan: string;
    pemohon_alamat: string;
    pemohon_kecamatan_id?: string;
    pemohon_desa_id?: string;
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
        jenis?: 'perorangan' | 'lembaga';
        nama: string;
        nik_masked: string | null;
        telepon?: string;
        alamat: string;
        alamat_domisili?: string;
        alamat_usaha?: string;
        desa_id: string;
        desa_nama: string | null;
        kecamatan_id: string;
        kecamatan_nama: string | null;
        penanggung_jawab?: string;
        jenis_kelamin_pj?: string;
        alamat_pj?: string;
        kecamatan_pj_id?: string;
        desa_pj_id?: string;
    }[];
    berkas_lama: {
        id: number;
        nama_file: string;
        url_unduh: string | null;
    }[];
    catatan_rollback_terakhir: string | null;
    mode_ubah_detail?: boolean;
    status_kode?: string;
    status_label?: string;
    nominal_disetujui?: number | null;
    nominal_realisasi?: number | null;
    terkunci_ba_final?: boolean;
    multi_item_penyaluran?: boolean;
}

export interface PermohonanCreateProps {
    no_agenda_berikutnya: string;
    mustahik_list: MustahikOpsi[];
    pemohon_list?: PemohonOpsi[];
    amil_list?: { id: number; name: string }[];
    kecamatan_list: WilayahKecamatanOpsi[];
    desa_list: WilayahDesaOpsi[];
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

const DEFAULT_MATA_PENCAHARIAN = ['Karyawan', 'Petani', 'Nelayan', 'Penyedia Jasa', 'Pedagang', 'Peternak', 'Buruh Harian Lepas', 'Lainnya'];

function buatDraftPmKosong(mode: 'terdaftar' | 'baru' = 'terdaftar'): PenerimaDraft {
    return {
        mode,
        mustahik_id: '',
        jenis: 'perorangan',
        nama: '',
        nik: '',
        telepon: '',
        alamat: '',
        alamat_domisili: '',
        alamat_usaha: '',
        desa_id: '',
        kecamatan_id: '',
        penanggung_jawab: '',
        nik_pj: '',
        jenis_kelamin_pj: '',
        alamat_pj: '',
        kecamatan_pj_id: '',
        desa_pj_id: '',
    };
}

function HeaderKartuLangkah({ nomor, judul, deskripsi, aksi }: { nomor: number; judul: string; deskripsi: string; aksi?: React.ReactNode }) {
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
    pemohon_list = [],
    amil_list = [],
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
    const modeUbahDetail = Boolean(permohonan_edit?.mode_ubah_detail);
    const terkunciBaFinal = Boolean(permohonan_edit?.terkunci_ba_final);
    const multiItemPenyaluran = Boolean(permohonan_edit?.multi_item_penyaluran);
    const pmUtamaEdit = permohonan_edit?.penerima_manfaat_list[0];

    const breadcrumbs: BreadcrumbItem[] =
        modeEdit && permohonan_edit
            ? [
                  { title: 'Pendistribusian', href: '/distribusi' },
                  { title: 'Permohonan Bantuan', href: '/distribusi/permohonan' },
                  { title: permohonan_edit.nomor, href: route('distribusi.permohonan.show', permohonan_edit.id) },
                  { title: modeUbahDetail ? 'Ubah Detail' : 'Perbaiki Data', href: route('distribusi.permohonan.edit', permohonan_edit.id) },
              ]
            : [
                  { title: 'Pendistribusian', href: '/distribusi' },
                  { title: 'Permohonan Bantuan', href: '/distribusi/permohonan' },
                  { title: 'Ajukan Permohonan', href: '/distribusi/permohonan/buat' },
              ];

    const [modePemohon, setModePemohon] = React.useState<'terdaftar' | 'baru'>(() => {
        if (permohonan_edit?.pemohon_id) return 'terdaftar';
        if (permohonan_edit?.pemohon_nama && !permohonan_edit?.pemohon_sama_mustahik) return 'baru';
        return pemohon_list.length > 0 ? 'terdaftar' : 'baru';
    });

    const [modeInputPm, setModeInputPm] = React.useState<'satuan' | 'excel'>('satuan');
    const [daftarPmManual, setDaftarPmManual] = React.useState<PenerimaDraft[]>(() => {
        if (permohonan_edit && permohonan_edit.penerima_manfaat_list.length > 0) {
            return permohonan_edit.penerima_manfaat_list.map((pm) => ({
                mode: pm.mustahik_id ? 'terdaftar' : 'baru',
                mustahik_id: pm.mustahik_id,
                jenis: pm.jenis ?? 'perorangan',
                nama: pm.nama,
                nik: '',
                nik_masked: pm.nik_masked,
                telepon: pm.telepon ?? '',
                alamat: pm.alamat ?? '',
                alamat_domisili: pm.alamat_domisili ?? '',
                alamat_usaha: pm.alamat_usaha ?? '',
                desa_id: pm.desa_id ?? '',
                desa_nama: pm.desa_nama,
                kecamatan_id: pm.kecamatan_id ?? '',
                kecamatan_nama: pm.kecamatan_nama,
                penanggung_jawab: pm.penanggung_jawab ?? '',
                nik_pj: '',
                jenis_kelamin_pj: pm.jenis_kelamin_pj ?? '',
                alamat_pj: pm.alamat_pj ?? '',
                kecamatan_pj_id: pm.kecamatan_pj_id ?? '',
                desa_pj_id: pm.desa_pj_id ?? '',
            }));
        }
        return [buatDraftPmKosong('terdaftar')];
    });

    const [riwayatSatuan, setRiwayatSatuan] = React.useState<{
        jumlah_riwayat: number;
        total_nominal: number;
        riwayat: RiwayatBantuanItem[];
    } | null>(null);
    const [memuatRiwayat, setMemuatRiwayat] = React.useState(false);

    const [barisExcel, setBarisExcel] = React.useState<PenerimaDraft[]>([]);
    const [ringkasanExcel, setRingkasanExcel] = React.useState<{
        total_baris: number;
        valid: number;
        bermasalah: number;
        pernah_dibantu: number;
    } | null>(null);
    const [mengunggahExcel, setMengunggahExcel] = React.useState(false);
    const [galatExcel, setGalatExcel] = React.useState<string | null>(null);

    const form = useForm<{
        no_agenda: string;
        tanggal: string;
        tanggal_permohonan: string;
        jenis_pemohon: 'perorangan' | 'lembaga' | 'kegiatan_baznas';
        pemohon_id: string;
        pemohon_user_id: string;
        pemohon_sama_mustahik: boolean;
        pemohon_nama: string;
        pemohon_telepon: string;
        pemohon_hubungan: string;
        pemohon_alamat: string;
        pemohon_kecamatan_id: string;
        pemohon_desa_id: string;
        pemohon_penanggung_jawab: string;
        pemohon_nik_pj: string;
        pemohon_jenis_kelamin_pj: string;
        pemohon_alamat_pj: string;
        pemohon_kecamatan_pj_id: string;
        pemohon_desa_pj_id: string;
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
        alasan_perubahan: string;
    }>({
        no_agenda: permohonan_edit ? permohonan_edit.nomor : no_agenda_berikutnya,
        tanggal: permohonan_edit ? permohonan_edit.tanggal : new Date().toISOString().slice(0, 10),
        tanggal_permohonan: permohonan_edit?.tanggal_permohonan ?? '',
        jenis_pemohon: permohonan_edit ? permohonan_edit.jenis_pemohon : 'perorangan',
        pemohon_id: permohonan_edit?.pemohon_id ?? '',
        pemohon_user_id: permohonan_edit?.pemohon_user_id ?? '',
        pemohon_sama_mustahik: Boolean(permohonan_edit?.pemohon_sama_mustahik),
        pemohon_nama: permohonan_edit?.pemohon_nama ?? '',
        pemohon_telepon:
            permohonan_edit?.pemohon_telepon || (permohonan_edit?.pemohon_sama_mustahik ? (pmUtamaEdit?.telepon ?? '') : ''),
        pemohon_hubungan: permohonan_edit?.pemohon_hubungan ?? '',
        pemohon_alamat: permohonan_edit?.pemohon_alamat ?? '',
        pemohon_kecamatan_id: permohonan_edit?.pemohon_kecamatan_id ?? '',
        pemohon_desa_id: permohonan_edit?.pemohon_desa_id ?? '',
        pemohon_penanggung_jawab: '',
        pemohon_nik_pj: '',
        pemohon_jenis_kelamin_pj: '',
        pemohon_alamat_pj: '',
        pemohon_kecamatan_pj_id: '',
        pemohon_desa_pj_id: '',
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
        alasan_perubahan: '',
    });

    const [bukaPendanaanAwal, setBukaPendanaanAwal] = React.useState<boolean>(() =>
        Boolean(
            permohonan_edit?.sumber_dana_id ||
                permohonan_edit?.asnaf_id ||
                permohonan_edit?.via_upz ||
                permohonan_edit?.terkunci_ba_final ||
                permohonan_edit?.multi_item_penyaluran,
        ),
    );

    React.useEffect(() => {
        if (form.errors.asnaf_id || form.errors.sumber_dana_id) {
            setBukaPendanaanAwal(true);
        }
    }, [form.errors.asnaf_id, form.errors.sumber_dana_id]);

    const sumberTerpilih = sumber_dana_list.find((s) => String(s.id) === form.data.sumber_dana_id);
    const wajibAsnaf = Boolean(sumberTerpilih?.wajib_asnaf);
    const asnafTerpilih = React.useMemo(() => asnaf_list.find((a) => String(a.id) === form.data.asnaf_id) ?? null, [asnaf_list, form.data.asnaf_id]);
    const programTerpilih = React.useMemo(
        () => program_list.find((p) => String(p.id) === form.data.program_id) ?? null,
        [program_list, form.data.program_id],
    );
    const adalahBidangEkonomi = React.useMemo(() => {
        const nama = programTerpilih?.nama.toLowerCase() ?? '';
        const kode = programTerpilih?.kode.toLowerCase() ?? '';
        return nama.includes('ekonomi') || nama.includes('makmur') || kode.includes('ekonomi');
    }, [programTerpilih]);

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

    const desaPemohonTersedia = React.useMemo(() => {
        if (!form.data.pemohon_kecamatan_id) {
            return desa_list;
        }
        return desa_list.filter((d) => String(d.kecamatan_id) === form.data.pemohon_kecamatan_id);
    }, [desa_list, form.data.pemohon_kecamatan_id]);

    const opsiPemohonSesuaiJenis = React.useMemo(
        () =>
            pemohon_list
                .filter((p) => p.jenis === form.data.jenis_pemohon)
                .map((p) => ({
                    value: String(p.id),
                    label: p.nama,
                    sublabel: [p.kode, p.telepon, p.desa_nama].filter(Boolean).join(' · '),
                })),
        [pemohon_list, form.data.jenis_pemohon],
    );

    const pemohonTerpilih = React.useMemo(
        () => pemohon_list.find((p) => String(p.id) === form.data.pemohon_id) ?? null,
        [pemohon_list, form.data.pemohon_id],
    );

    const adalahPemohonSamaPm = form.data.jenis_pemohon !== 'kegiatan_baznas' && form.data.pemohon_sama_mustahik;

    const pmUtamaMustahikTerpilih = React.useMemo(
        () => mustahik_list.find((m) => String(m.id) === daftarPmManual[0]?.mustahik_id) ?? null,
        [mustahik_list, daftarPmManual],
    );

    const pmUtamaBarisExcel = React.useMemo(
        () => barisExcel.find((b) => b.valid !== false && b.nama.trim() !== '') ?? null,
        [barisExcel],
    );

    const ringkasanPmUtamaUntukPemohon = React.useMemo(() => {
        if (modeInputPm === 'excel') {
            if (!pmUtamaBarisExcel) {
                return { terisi: false, nama: '', jenis: 'perorangan' as const, telepon: '', wilayahAlamat: '-' };
            }
            const mustahikExcel = pmUtamaBarisExcel.mustahik_id
                ? (mustahik_list.find((m) => String(m.id) === pmUtamaBarisExcel.mustahik_id) ?? null)
                : null;
            return {
                terisi: true,
                nama: pmUtamaBarisExcel.nama,
                jenis: 'perorangan' as const,
                telepon: form.data.pemohon_telepon || mustahikExcel?.telepon || '',
                wilayahAlamat:
                    [pmUtamaBarisExcel.desa_nama, pmUtamaBarisExcel.kecamatan_nama].filter(Boolean).join(', ') ||
                    pmUtamaBarisExcel.alamat ||
                    '-',
            };
        }

        const pm0 = daftarPmManual[0];
        if (!pm0) {
            return { terisi: false, nama: '', jenis: 'perorangan' as const, telepon: '', wilayahAlamat: '-' };
        }

        if (pm0.mode === 'terdaftar') {
            const terisi = Boolean(pm0.mustahik_id && (pmUtamaMustahikTerpilih || pm0.nama));
            return {
                terisi,
                nama: pmUtamaMustahikTerpilih?.nama ?? pm0.nama,
                jenis: pmUtamaMustahikTerpilih?.jenis ?? pm0.jenis,
                telepon: form.data.pemohon_telepon || pmUtamaMustahikTerpilih?.telepon || pm0.telepon || '',
                wilayahAlamat:
                    [pmUtamaMustahikTerpilih?.desa_nama ?? pm0.desa_nama, pmUtamaMustahikTerpilih?.kecamatan_nama ?? pm0.kecamatan_nama]
                        .filter(Boolean)
                        .join(', ') ||
                    pmUtamaMustahikTerpilih?.alamat ||
                    pm0.alamat ||
                    '-',
            };
        }

        const desaNama = desa_list.find((d) => String(d.id) === pm0.desa_id)?.nama ?? null;
        const kecNama = kecamatan_list.find((k) => String(k.id) === pm0.kecamatan_id)?.nama ?? null;
        return {
            terisi: pm0.nama.trim() !== '',
            nama: pm0.nama.trim(),
            jenis: pm0.jenis,
            telepon: pm0.telepon || '',
            wilayahAlamat: [desaNama, kecNama].filter(Boolean).join(', ') || pm0.alamat || '-',
        };
    }, [
        modeInputPm,
        pmUtamaBarisExcel,
        mustahik_list,
        form.data.pemohon_telepon,
        daftarPmManual,
        pmUtamaMustahikTerpilih,
        desa_list,
        kecamatan_list,
    ]);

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

    const jumlahPmOtomatis = React.useMemo(() => {
        if (modeInputPm === 'excel') {
            return Math.max(1, barisExcel.length);
        }
        return Math.max(1, daftarPmManual.length);
    }, [modeInputPm, barisExcel.length, daftarPmManual.length]);

    React.useEffect(() => {
        if (form.data.jumlah_pm !== jumlahPmOtomatis) {
            form.setData('jumlah_pm', jumlahPmOtomatis);
        }
    }, [jumlahPmOtomatis, form]);

    const perbaruiPmManual = (idx: number, patch: Partial<PenerimaDraft>) => {
        setDaftarPmManual((prev) => prev.map((item, i) => (i === idx ? { ...item, ...patch } : item)));
    };

    const pilihMasterMustahikBaris = (idx: number, idStr: string) => {
        const ditemukan = mustahik_list.find((m) => String(m.id) === idStr);
        perbaruiPmManual(idx, {
            mustahik_id: idStr,
            jenis: ditemukan?.jenis ?? 'perorangan',
            nama: ditemukan?.nama ?? '',
            nik: '',
            nik_masked: ditemukan?.nik_masked ?? null,
            telepon: ditemukan?.telepon ?? '',
            alamat: ditemukan?.alamat ?? '',
            alamat_domisili: ditemukan?.alamat_domisili ?? '',
            alamat_usaha: ditemukan?.alamat_usaha ?? '',
            desa_id: ditemukan?.desa_id ? String(ditemukan.desa_id) : '',
            desa_nama: ditemukan?.desa_nama ?? null,
            kecamatan_id: ditemukan?.kecamatan_id ? String(ditemukan.kecamatan_id) : '',
            kecamatan_nama: ditemukan?.kecamatan_nama ?? null,
            penanggung_jawab: ditemukan?.penanggung_jawab ?? '',
            jenis_kelamin_pj: ditemukan?.jenis_kelamin_pj ?? '',
            alamat_pj: ditemukan?.alamat_pj ?? '',
            kecamatan_pj_id: ditemukan?.kecamatan_pj_id ? String(ditemukan.kecamatan_pj_id) : '',
            desa_pj_id: ditemukan?.desa_pj_id ? String(ditemukan.desa_pj_id) : '',
        });

        if (idx === 0 && ditemukan) {
            form.setData((prev) => ({
                ...prev,
                ...(prev.pemohon_sama_mustahik && prev.jenis_pemohon !== 'kegiatan_baznas'
                    ? {
                          jenis_pemohon: ditemukan.jenis,
                          pemohon_telepon: ditemukan.telepon ?? '',
                      }
                    : {}),
                mata_pencaharian: ditemukan.mata_pencaharian ?? prev.mata_pencaharian,
                mata_pencaharian_lainnya:
                    ditemukan.mata_pencaharian === 'Lainnya'
                        ? (ditemukan.mata_pencaharian_lainnya ?? prev.mata_pencaharian_lainnya)
                        : ditemukan.mata_pencaharian
                          ? ''
                          : prev.mata_pencaharian_lainnya,
            }));
            void ambilRiwayat({ mustahik_id: idStr });
        }
    };

    const ubahPemohonSamaPm = (checked: boolean) => {
        if (checked) {
            const pm0 = daftarPmManual[0];
            const pm0Terisi = modeInputPm === 'satuan' && Boolean(pm0 && (pm0.mustahik_id || pm0.nama.trim() !== ''));
            const jenisHasil: 'perorangan' | 'lembaga' =
                modeInputPm === 'excel'
                    ? 'perorangan'
                    : pm0Terisi && pm0
                      ? pm0.jenis
                      : form.data.jenis_pemohon === 'lembaga'
                        ? 'lembaga'
                        : 'perorangan';

            if (modeInputPm === 'satuan' && !pm0Terisi && pm0 && pm0.jenis !== jenisHasil) {
                perbaruiPmManual(0, { jenis: jenisHasil });
            }

            if (jenisHasil === 'lembaga' && modeInputPm === 'excel') {
                setModeInputPm('satuan');
            }

            let teleponAwal = '';
            if (modeInputPm === 'excel') {
                const mustahikExcel = pmUtamaBarisExcel?.mustahik_id
                    ? (mustahik_list.find((m) => String(m.id) === pmUtamaBarisExcel.mustahik_id) ?? null)
                    : null;
                teleponAwal = form.data.pemohon_telepon || mustahikExcel?.telepon || '';
            } else if (pm0?.mode === 'terdaftar') {
                teleponAwal = form.data.pemohon_telepon || pmUtamaMustahikTerpilih?.telepon || pm0.telepon || '';
            } else if (pm0) {
                teleponAwal = pm0.telepon || '';
            }

            form.setData((prev) => ({
                ...prev,
                pemohon_sama_mustahik: true,
                jenis_pemohon: jenisHasil,
                pemohon_id: '',
                pemohon_telepon: teleponAwal,
            }));
            return;
        }

        form.setData((prev) => ({
            ...prev,
            pemohon_sama_mustahik: false,
            pemohon_id: '',
            pemohon_nama: '',
            pemohon_telepon: '',
            pemohon_hubungan: '',
            pemohon_alamat: '',
            pemohon_kecamatan_id: '',
            pemohon_desa_id: '',
        }));
    };

    const gulirKeKartuPm = () => {
        const elemen = document.getElementById('kartu-penerima-manfaat');
        if (!elemen) return;
        const kurangiGerak = typeof window !== 'undefined' && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
        elemen.scrollIntoView({ behavior: kurangiGerak ? 'auto' : 'smooth', block: 'start' });
    };

    const tambahBarisPmManual = () => {
        setDaftarPmManual((prev) => [...prev, buatDraftPmKosong('terdaftar')]);
    };

    const hapusBarisPmManual = (idx: number) => {
        setDaftarPmManual((prev) => (prev.length > 1 ? prev.filter((_, i) => i !== idx) : prev));
    };

    const toggleHapusBerkasLama = (dokId: number) => {
        const sudah = form.data.hapus_dokumen_ids.includes(dokId);
        form.setData('hapus_dokumen_ids', sudah ? form.data.hapus_dokumen_ids.filter((id) => id !== dokId) : [...form.data.hapus_dokumen_ids, dokId]);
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
                ...buatDraftPmKosong('baru'),
                mustahik_id: b.mustahik_id ? String(b.mustahik_id) : '',
                nama: String(b.nama ?? ''),
                nik: String(b.nik ?? ''),
                nik_masked: (b.nik_masked as string | null) ?? null,
                alamat: String(b.alamat ?? ''),
                alamat_domisili: String(b.alamat_domisili ?? ''),
                alamat_usaha: String(b.alamat_usaha ?? ''),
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

            if (form.data.pemohon_sama_mustahik && form.data.jenis_pemohon !== 'kegiatan_baznas') {
                const barisPertamaValid = daftarBaris.find((b) => b.valid !== false && b.nama.trim() !== '');
                const mustahikCocok = barisPertamaValid?.mustahik_id
                    ? (mustahik_list.find((m) => String(m.id) === barisPertamaValid.mustahik_id) ?? null)
                    : null;
                if (mustahikCocok?.telepon) {
                    form.setData('pemohon_telepon', mustahikCocok.telepon);
                }
            }
        } catch {
            setGalatExcel('Gagal mengunggah dan memeriksa file Excel.');
        } finally {
            setMengunggahExcel(false);
        }
    };

    const hapusBarisExcel = (idx: number) => {
        setBarisExcel((prev) => prev.filter((_, i) => i !== idx));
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

        const adalahSamaPm = form.data.jenis_pemohon !== 'kegiatan_baznas' && form.data.pemohon_sama_mustahik;
        const teleponSamaPm =
            modeInputPm === 'satuan' && daftarPmManual[0]?.mode === 'baru'
                ? daftarPmManual[0]?.telepon || null
                : form.data.pemohon_telepon || null;

        const daftarPm =
            modeInputPm === 'excel'
                ? barisExcel
                      .filter((b) => b.valid !== false && b.nama.trim() !== '')
                      .map((b, idx) => ({
                          mustahik_id: b.mustahik_id || null,
                          jenis: 'perorangan',
                          nama: b.nama,
                          nik: b.nik || null,
                          telepon: idx === 0 && adalahSamaPm ? teleponSamaPm : null,
                          alamat: b.alamat || null,
                          alamat_domisili: b.alamat_domisili || null,
                          alamat_usaha: b.alamat_usaha || null,
                          desa_id: b.desa_id || null,
                          kecamatan_id: b.kecamatan_id || null,
                      }))
                : daftarPmManual.map((pm, idx) => ({
                      mustahik_id: pm.mode === 'terdaftar' ? pm.mustahik_id || null : null,
                      jenis: pm.jenis,
                      nama: pm.nama,
                      nik: pm.mode === 'baru' && pm.jenis === 'perorangan' ? pm.nik || null : null,
                      telepon:
                          pm.mode === 'baru'
                              ? pm.telepon || null
                              : idx === 0 && adalahSamaPm
                                ? teleponSamaPm
                                : null,
                      alamat: pm.alamat || null,
                      alamat_domisili: pm.alamat_domisili || null,
                      alamat_usaha: adalahBidangEkonomi ? pm.alamat_usaha || null : null,
                      desa_id: pm.desa_id || null,
                      kecamatan_id: pm.kecamatan_id || null,
                      penanggung_jawab: pm.mode === 'baru' && pm.jenis === 'lembaga' ? pm.penanggung_jawab || null : null,
                      nik_pj: pm.mode === 'baru' && pm.jenis === 'lembaga' ? pm.nik_pj || null : null,
                      jenis_kelamin_pj: pm.mode === 'baru' && pm.jenis === 'lembaga' ? pm.jenis_kelamin_pj || null : null,
                      alamat_pj: pm.mode === 'baru' && pm.jenis === 'lembaga' ? pm.alamat_pj || null : null,
                      kecamatan_pj_id: pm.mode === 'baru' && pm.jenis === 'lembaga' ? pm.kecamatan_pj_id || null : null,
                      desa_pj_id: pm.mode === 'baru' && pm.jenis === 'lembaga' ? pm.desa_pj_id || null : null,
                  }));

        form.transform((data) => {
            const samaPm = data.jenis_pemohon !== 'kegiatan_baznas' && Boolean(data.pemohon_sama_mustahik);
            const telpSamaPm =
                modeInputPm === 'satuan' && daftarPmManual[0]?.mode === 'baru'
                    ? daftarPmManual[0]?.telepon || null
                    : data.pemohon_telepon || null;

            const payloadDasar = {
                ...data,
                pemohon_id: !samaPm && data.jenis_pemohon !== 'kegiatan_baznas' && modePemohon === 'terdaftar' ? data.pemohon_id || null : null,
                pemohon_user_id: data.jenis_pemohon === 'kegiatan_baznas' ? data.pemohon_user_id || null : null,
                pemohon_sama_mustahik: samaPm,
                pemohon_nama: samaPm ? null : data.pemohon_nama,
                pemohon_telepon: samaPm ? telpSamaPm : data.pemohon_telepon,
                pemohon_hubungan: samaPm ? null : data.pemohon_hubungan,
                pemohon_alamat: samaPm ? null : data.pemohon_alamat,
                pemohon_kecamatan_id: samaPm ? null : data.pemohon_kecamatan_id || null,
                pemohon_desa_id: samaPm ? null : data.pemohon_desa_id || null,
                pemohon_kecamatan_pj_id: samaPm ? null : data.pemohon_kecamatan_pj_id || null,
                pemohon_desa_pj_id: samaPm ? null : data.pemohon_desa_pj_id || null,
                sumber_dana_id: data.sumber_dana_id || null,
                kegiatan_id: data.kegiatan_id || null,
                asnaf_id: wajibAsnaf ? data.asnaf_id || null : null,
                nominal_diajukan: data.nominal_diajukan > 0 ? data.nominal_diajukan : null,
                jumlah_pm: Math.max(1, daftarPm.length),
                penerima_manfaat: daftarPm,
                ajukan_ulang: modeEdit && !modeUbahDetail ? true : undefined,
                alasan_perubahan: modeUbahDetail ? data.alasan_perubahan : undefined,
            };
            return payloadDasar;
        });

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
                sublabel: [m.kode, m.jenis === 'lembaga' ? 'Lembaga' : 'Perorangan', m.nik_masked, m.desa_nama].filter(Boolean).join(' · '),
            })),
        [mustahik_list],
    );

    const opsiMustahikPmUtama = React.useMemo(() => {
        const jenisTarget = form.data.jenis_pemohon === 'lembaga' ? 'lembaga' : 'perorangan';
        return mustahik_list
            .filter((m) => m.jenis === jenisTarget)
            .map((m) => ({
                value: String(m.id),
                label: m.nama,
                sublabel: [m.kode, m.jenis === 'lembaga' ? 'Lembaga' : 'Perorangan', m.nik_masked, m.desa_nama].filter(Boolean).join(' · '),
            }));
    }, [mustahik_list, form.data.jenis_pemohon]);

    const daftarGalat = Object.values(form.errors as Record<string, string>).filter(Boolean);
    const jumlahLampiranAktif =
        form.data.berkas.length +
        (modeEdit && permohonan_edit ? permohonan_edit.berkas_lama.filter((d) => !form.data.hapus_dokumen_ids.includes(d.id)).length : 0);

    const namaPemohonRingkas = React.useMemo(() => {
        if (form.data.jenis_pemohon === 'kegiatan_baznas') {
            const amil = amil_list.find((a) => String(a.id) === form.data.pemohon_user_id);
            return amil ? `${amil.name} (Kegiatan BAZNAS)` : 'Belum dipilih';
        }
        if (adalahPemohonSamaPm) {
            return ringkasanPmUtamaUntukPemohon.terisi
                ? `${ringkasanPmUtamaUntukPemohon.nama} (Sama dengan PM #1)`
                : 'Mengikuti Penerima Manfaat #1';
        }
        if (modePemohon === 'terdaftar') {
            return pemohonTerpilih?.nama || 'Belum dipilih';
        }
        return form.data.pemohon_nama.trim() || 'Belum diisi';
    }, [
        form.data.jenis_pemohon,
        form.data.pemohon_user_id,
        form.data.pemohon_nama,
        adalahPemohonSamaPm,
        ringkasanPmUtamaUntukPemohon.terisi,
        ringkasanPmUtamaUntukPemohon.nama,
        modePemohon,
        pemohonTerpilih?.nama,
        amil_list,
    ]);

    const namaPmRingkas =
        modeInputPm === 'excel'
            ? barisExcel.length > 0
                ? `${barisExcel.length} penerima (Excel)`
                : 'Belum unggah Excel'
            : daftarPmManual[0]?.nama.trim()
              ? daftarPmManual.length > 1
                  ? `${daftarPmManual[0].nama} + ${daftarPmManual.length - 1} lainnya`
                  : daftarPmManual[0].nama
              : 'Belum dipilih';

    return (
        <AppLayout breadcrumbs={breadcrumbs}>
            <Head
                title={
                    modeEdit && permohonan_edit
                        ? `${modeUbahDetail ? 'Ubah Detail' : 'Perbaiki'} ${permohonan_edit.nomor}`
                        : 'Ajukan Permohonan Bantuan'
                }
            />

            <div className="mx-auto flex w-full max-w-[1440px] flex-1 flex-col gap-5 p-4 sm:p-6">
                <PageHeader
                    title={
                        modeEdit && permohonan_edit
                            ? `${modeUbahDetail ? 'Ubah Detail' : 'Perbaiki'} Permohonan ${permohonan_edit.nomor}`
                            : 'Ajukan Permohonan Bantuan'
                    }
                    description={
                        modeUbahDetail
                            ? 'Perbarui detail permohonan tanpa mengubah status, tahap disposisi, atau nominal yang sudah disetujui dan dicairkan.'
                            : modeEdit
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

                {modeUbahDetail && permohonan_edit && (
                    <div className="border-info/30 bg-info-soft text-info flex items-start gap-2.5 rounded-2xl border p-4 text-xs">
                        <Info className="mt-0.5 h-4 w-4 shrink-0" aria-hidden="true" />
                        <div className="space-y-1">
                            <p className="font-semibold">
                                Status Saat Ini Tetap: {permohonan_edit.status_label ?? permohonan_edit.status_kode ?? '-'}
                            </p>
                            <p>
                                Penyimpanan perubahan detail tidak memicu disposisi ulang dan tidak mengubah status maupun tahap permohonan.
                                {permohonan_edit.nominal_disetujui ? ` Nominal ACC Ketua (${formatRupiah(permohonan_edit.nominal_disetujui)})` : ''}
                                {permohonan_edit.nominal_realisasi
                                    ? `${permohonan_edit.nominal_disetujui ? ' dan ' : ' '}Nominal Dicairkan (${formatRupiah(permohonan_edit.nominal_realisasi)})`
                                    : ''}
                                {permohonan_edit.nominal_disetujui || permohonan_edit.nominal_realisasi ? ' tidak dapat diubah.' : ''}
                            </p>
                        </div>
                    </div>
                )}

                {modeUbahDetail && terkunciBaFinal && (
                    <div className="border-warning/40 bg-warning-soft text-warning flex items-start gap-2.5 rounded-2xl border p-4 text-xs">
                        <AlertTriangle className="mt-0.5 h-4 w-4 shrink-0" aria-hidden="true" />
                        <div className="space-y-1">
                            <p className="font-semibold">Sebagian Bidang Terkunci oleh Berita Acara Final</p>
                            <p>
                                Penyaluran untuk permohonan ini sudah masuk Berita Acara final, sehingga Program, Sumber Dana, Asnaf, dan Penerima
                                Manfaat tidak dapat diubah. Data administratif, kegiatan, dan berkas tetap dapat diperbarui.
                            </p>
                        </div>
                    </div>
                )}

                {modeEdit && !modeUbahDetail && permohonan_edit?.catatan_rollback_terakhir && (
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
                                    deskripsi="Nomor agenda diisi otomatis oleh sistem. Lengkapi tanggal registrasi dan identitas pihak pengaju permohonan."
                                />

                                <div className="space-y-4">
                                    <div className="grid gap-4 sm:grid-cols-2">
                                        <div className="space-y-1.5">
                                            <Label htmlFor="p-agenda">No. Agenda</Label>
                                            <Input
                                                id="p-agenda"
                                                value={form.data.no_agenda}
                                                disabled
                                                readOnly
                                                className="bg-surface-subtle h-9 cursor-not-allowed tabular-nums"
                                            />
                                            <p className="text-muted-foreground text-xs">
                                                Terisi otomatis berurutan oleh sistem (format angka: 0001, 0002, dst.).
                                            </p>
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
                                            <p className="text-muted-foreground text-xs">Tampil di kolom Rekomendasi pada Lembar Disposisi.</p>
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
                                    <div className="flex flex-wrap items-center justify-between gap-2">
                                        <h3 className="text-foreground text-sm font-semibold">Data Pemohon</h3>
                                        {form.data.jenis_pemohon !== 'kegiatan_baznas' && !form.data.pemohon_sama_mustahik && (
                                            <div className="border-border bg-surface-subtle inline-flex rounded-lg border p-1">
                                                <button
                                                    type="button"
                                                    onClick={() => setModePemohon('terdaftar')}
                                                    className={`h-7 cursor-pointer rounded-md px-2.5 text-xs font-medium transition-colors ${
                                                        modePemohon === 'terdaftar'
                                                            ? 'bg-card text-foreground shadow-xs'
                                                            : 'text-muted-foreground hover:text-foreground'
                                                    }`}
                                                >
                                                    Pilih Pemohon Terdaftar
                                                </button>
                                                <button
                                                    type="button"
                                                    onClick={() => {
                                                        setModePemohon('baru');
                                                        form.setData('pemohon_id', '');
                                                    }}
                                                    className={`h-7 cursor-pointer rounded-md px-2.5 text-xs font-medium transition-colors ${
                                                        modePemohon === 'baru'
                                                            ? 'bg-card text-foreground shadow-xs'
                                                            : 'text-muted-foreground hover:text-foreground'
                                                    }`}
                                                >
                                                    Input Pemohon Baru
                                                </button>
                                            </div>
                                        )}
                                    </div>

                                    <div className="grid gap-4 sm:grid-cols-2 sm:items-end">
                                        <div className="flex flex-col gap-1.5">
                                            <Label htmlFor="p-jenis-pemohon">Jenis Pemohon</Label>
                                            <Select
                                                value={form.data.jenis_pemohon}
                                                onValueChange={(v: 'perorangan' | 'lembaga' | 'kegiatan_baznas') => {
                                                    if (v === 'kegiatan_baznas') {
                                                        form.setData((prev) => ({
                                                            ...prev,
                                                            jenis_pemohon: v,
                                                            pemohon_sama_mustahik: false,
                                                            pemohon_id: '',
                                                            pemohon_user_id: prev.pemohon_user_id,
                                                        }));
                                                        return;
                                                    }

                                                    let resetTelepon = false;
                                                    if (form.data.pemohon_sama_mustahik) {
                                                        const pm0 = daftarPmManual[0];
                                                        if (pm0?.mode === 'terdaftar') {
                                                            const mTerpilih = mustahik_list.find((m) => String(m.id) === pm0.mustahik_id);
                                                            if (mTerpilih && mTerpilih.jenis !== v) {
                                                                perbaruiPmManual(0, { ...buatDraftPmKosong('terdaftar'), jenis: v });
                                                                setRiwayatSatuan(null);
                                                                resetTelepon = true;
                                                            }
                                                        } else if (pm0) {
                                                            perbaruiPmManual(0, { jenis: v });
                                                        }

                                                        if (v === 'lembaga' && modeInputPm === 'excel') {
                                                            setModeInputPm('satuan');
                                                        }
                                                    }

                                                    form.setData((prev) => ({
                                                        ...prev,
                                                        jenis_pemohon: v,
                                                        pemohon_id: '',
                                                        pemohon_user_id: '',
                                                        ...(resetTelepon ? { pemohon_telepon: '' } : {}),
                                                    }));
                                                }}
                                            >
                                                <SelectTrigger id="p-jenis-pemohon" className="h-9">
                                                    <SelectValue />
                                                </SelectTrigger>
                                                <SelectContent>
                                                    <SelectItem value="perorangan">Perorangan</SelectItem>
                                                    <SelectItem value="lembaga">Lembaga / Yayasan / DKM / Sekolah</SelectItem>
                                                    <SelectItem value="kegiatan_baznas">Kegiatan BAZNAS</SelectItem>
                                                </SelectContent>
                                            </Select>
                                        </div>

                                        {form.data.jenis_pemohon === 'kegiatan_baznas' && (
                                            <div className="flex flex-col gap-1.5">
                                                <Label htmlFor="p-pemohon-amil">Penanggung Jawab Internal (Amil BAZNAS)</Label>
                                                <Combobox
                                                    id="p-pemohon-amil"
                                                    value={form.data.pemohon_user_id}
                                                    onChange={(v) => {
                                                        const amil = amil_list.find((a) => String(a.id) === v);
                                                        form.setData((prev) => ({
                                                            ...prev,
                                                            pemohon_user_id: v,
                                                            pemohon_nama: amil ? amil.name : prev.pemohon_nama,
                                                        }));
                                                    }}
                                                    placeholder="Pilih amil penanggung jawab..."
                                                    options={amil_list.map((u) => ({
                                                        value: String(u.id),
                                                        label: u.name,
                                                    }))}
                                                />
                                                {form.errors.pemohon_user_id && (
                                                    <p role="alert" className="text-destructive text-xs font-medium">
                                                        {form.errors.pemohon_user_id}
                                                    </p>
                                                )}
                                            </div>
                                        )}
                                    </div>

                                    {form.data.jenis_pemohon !== 'kegiatan_baznas' && (
                                        <label
                                            htmlFor="p-pemohon-sama-pm"
                                            className={`flex min-h-11 cursor-pointer items-start gap-3 rounded-xl border px-3.5 py-2.5 transition-colors ${
                                                form.data.pemohon_sama_mustahik
                                                    ? 'border-primary/40 bg-primary-soft/50'
                                                    : 'border-border bg-surface-subtle/60 hover:bg-surface-subtle'
                                            }`}
                                        >
                                            <Checkbox
                                                id="p-pemohon-sama-pm"
                                                checked={form.data.pemohon_sama_mustahik}
                                                onCheckedChange={(v) => ubahPemohonSamaPm(v === true)}
                                                className="mt-0.5 cursor-pointer"
                                            />
                                            <div className="space-y-0.5">
                                                <span className="text-foreground block text-sm font-medium">
                                                    Pemohon adalah Penerima Manfaat
                                                </span>
                                                <span className="text-muted-foreground block text-xs">
                                                    Identitas pemohon diisi otomatis dari Penerima Manfaat #1 pada Kartu 2. Penerima tambahan tetap
                                                    dapat diisi.
                                                </span>
                                            </div>
                                        </label>
                                    )}

                                    {form.data.jenis_pemohon === 'kegiatan_baznas' ? (
                                        <div className="border-border bg-surface-subtle/60 rounded-xl border p-3.5 text-xs">
                                            <p className="text-foreground font-medium">Pengajuan Internal Kegiatan BAZNAS</p>
                                            <p className="text-muted-foreground mt-0.5">
                                                Penanggung jawab dipilih dari daftar amil internal tanpa perlu mengisi alamat atau nomor telepon
                                                pemohon.
                                            </p>
                                        </div>
                                    ) : adalahPemohonSamaPm ? (
                                        <div className="border-border bg-surface-subtle/60 space-y-3 rounded-xl border p-4">
                                            <div className="flex flex-wrap items-center justify-between gap-2">
                                                <div>
                                                    <p className="text-foreground text-xs font-semibold">
                                                        Identitas Pemohon Mengikuti Penerima Manfaat #1
                                                    </p>
                                                    <p className="text-muted-foreground text-xs">
                                                        Disimpan ke master Penerima Manfaat tanpa membuat duplikasi di Data Pemohon.
                                                    </p>
                                                </div>
                                                {!ringkasanPmUtamaUntukPemohon.terisi && (
                                                    <Button
                                                        type="button"
                                                        variant="outline"
                                                        size="sm"
                                                        className="h-9 cursor-pointer px-3 text-xs"
                                                        onClick={gulirKeKartuPm}
                                                    >
                                                        Isi Penerima Manfaat #1
                                                    </Button>
                                                )}
                                            </div>

                                            {ringkasanPmUtamaUntukPemohon.terisi ? (
                                                <div className="border-border bg-card grid gap-2 rounded-xl border px-4 py-3 text-xs sm:grid-cols-3">
                                                    <div>
                                                        <span className="text-muted-foreground block">Nama / Jenis</span>
                                                        <span className="text-foreground font-medium">
                                                            {ringkasanPmUtamaUntukPemohon.nama} (
                                                            {ringkasanPmUtamaUntukPemohon.jenis === 'lembaga' ? 'Lembaga' : 'Perorangan'})
                                                        </span>
                                                    </div>
                                                    <div>
                                                        <span className="text-muted-foreground block">Nomor Telepon</span>
                                                        <span className="text-foreground font-medium tabular-nums">
                                                            {ringkasanPmUtamaUntukPemohon.telepon || 'Belum diisi'}
                                                        </span>
                                                    </div>
                                                    <div>
                                                        <span className="text-muted-foreground block">Wilayah &amp; Alamat</span>
                                                        <span className="text-foreground font-medium">
                                                            {ringkasanPmUtamaUntukPemohon.wilayahAlamat}
                                                        </span>
                                                    </div>
                                                </div>
                                            ) : (
                                                <p className="text-muted-foreground text-xs">
                                                    Belum ada data Penerima Manfaat #1. Pilih atau input penerima manfaat utama pada Kartu 2 di bawah.
                                                </p>
                                            )}

                                            {(modeInputPm === 'excel' || daftarPmManual[0]?.mode === 'terdaftar') && (
                                                <InputTelepon
                                                    id="p-telp-pemohon-sama"
                                                    label="Nomor Telepon Pemohon / PM #1 (Opsional)"
                                                    value={form.data.pemohon_telepon}
                                                    onChange={(val) => form.setData('pemohon_telepon', val)}
                                                    error={form.errors.pemohon_telepon}
                                                    helperText="Otomatis terisi dari data master Mustahik jika ada. Hanya angka, dipakai untuk verifikasi 4 digit akhir pelacakan publik."
                                                />
                                            )}
                                        </div>
                                    ) : modePemohon === 'terdaftar' ? (
                                        <div className="space-y-3">
                                            <div className="space-y-1.5">
                                                <Label htmlFor="p-pemohon-pilih">Cari Pemohon Terdaftar</Label>
                                                <Combobox
                                                    id="p-pemohon-pilih"
                                                    value={form.data.pemohon_id}
                                                    onChange={(v) => {
                                                        const p = pemohon_list.find((item) => String(item.id) === v);
                                                        form.setData((prev) => ({
                                                            ...prev,
                                                            pemohon_id: v,
                                                            pemohon_nama: p?.nama ?? '',
                                                            pemohon_telepon: p?.telepon ?? '',
                                                            pemohon_hubungan: p?.hubungan ?? '',
                                                            pemohon_alamat: p?.alamat ?? '',
                                                            pemohon_kecamatan_id: p?.kecamatan_id ? String(p.kecamatan_id) : '',
                                                            pemohon_desa_id: p?.desa_id ? String(p.desa_id) : '',
                                                        }));
                                                    }}
                                                    placeholder="Pilih pemohon terdaftar atau klik Input Pemohon Baru..."
                                                    options={opsiPemohonSesuaiJenis}
                                                    onCreateNew={(q) => {
                                                        setModePemohon('baru');
                                                        form.setData((prev) => ({
                                                            ...prev,
                                                            pemohon_id: '',
                                                            pemohon_nama: q,
                                                        }));
                                                    }}
                                                    createNewLabel="Tambah pemohon baru"
                                                />
                                            </div>

                                            {pemohonTerpilih && (
                                                <div className="border-border bg-surface-subtle grid gap-2 rounded-xl border px-4 py-3 text-xs sm:grid-cols-3">
                                                    <div>
                                                        <span className="text-muted-foreground block">Nama / Kode</span>
                                                        <span className="text-foreground font-medium">
                                                            {pemohonTerpilih.nama} ({pemohonTerpilih.kode})
                                                        </span>
                                                    </div>
                                                    <div>
                                                        <span className="text-muted-foreground block">Telepon / Jabatan</span>
                                                        <span className="text-foreground font-medium tabular-nums">
                                                            {pemohonTerpilih.telepon ?? '-'}
                                                            {pemohonTerpilih.hubungan ? ` · ${pemohonTerpilih.hubungan}` : ''}
                                                        </span>
                                                    </div>
                                                    <div>
                                                        <span className="text-muted-foreground block">Wilayah &amp; Alamat</span>
                                                        <span className="text-foreground font-medium">
                                                            {[pemohonTerpilih.desa_nama, pemohonTerpilih.kecamatan_nama].filter(Boolean).join(', ') ||
                                                                pemohonTerpilih.alamat ||
                                                                '-'}
                                                        </span>
                                                    </div>
                                                </div>
                                            )}
                                        </div>
                                    ) : (
                                        <div className="border-border bg-surface-subtle/60 space-y-4 rounded-xl border p-4">
                                            <div className="grid gap-4 sm:grid-cols-2">
                                                <div className="space-y-1.5">
                                                    <Label htmlFor="p-nama-pemohon">
                                                        {form.data.jenis_pemohon === 'lembaga' ? 'Nama Lembaga Pengaju' : 'Nama Pemohon (Pengaju)'}
                                                    </Label>
                                                    <Input
                                                        id="p-nama-pemohon"
                                                        value={form.data.pemohon_nama}
                                                        onChange={(e) => form.setData('pemohon_nama', e.target.value)}
                                                        placeholder={
                                                            form.data.jenis_pemohon === 'lembaga'
                                                                ? 'Contoh: DKM Al-Ikhlas / MTs Cianjur'
                                                                : 'Nama lengkap yang mengajukan'
                                                        }
                                                        className="h-9"
                                                        required
                                                    />
                                                    {form.errors.pemohon_nama && (
                                                        <p role="alert" className="text-destructive text-xs font-medium">
                                                            {form.errors.pemohon_nama}
                                                        </p>
                                                    )}
                                                </div>

                                                <InputTelepon
                                                    id="p-telp-pemohon"
                                                    label="Nomor Telepon Pemohon"
                                                    value={form.data.pemohon_telepon}
                                                    onChange={(val) => form.setData('pemohon_telepon', val)}
                                                    error={form.errors.pemohon_telepon}
                                                    helperText="Hanya angka, dipakai untuk verifikasi lacak status publik."
                                                />

                                                <div className="space-y-1.5">
                                                    <Label htmlFor="p-hub-pemohon">Hubungan / Jabatan</Label>
                                                    <Input
                                                        id="p-hub-pemohon"
                                                        value={form.data.pemohon_hubungan}
                                                        onChange={(e) => form.setData('pemohon_hubungan', e.target.value)}
                                                        placeholder="Keluarga, Ketua DKM, Pendamping..."
                                                        className="h-9"
                                                    />
                                                </div>

                                                <div className="space-y-1.5">
                                                    <Label htmlFor="p-kec-pemohon">
                                                        {form.data.jenis_pemohon === 'lembaga' ? 'Kecamatan Lembaga' : 'Kecamatan Pemohon'}
                                                    </Label>
                                                    <Select
                                                        value={form.data.pemohon_kecamatan_id || 'semua'}
                                                        onValueChange={(v) =>
                                                            form.setData((prev) => ({
                                                                ...prev,
                                                                pemohon_kecamatan_id: v === 'semua' ? '' : v,
                                                                pemohon_desa_id: '',
                                                            }))
                                                        }
                                                    >
                                                        <SelectTrigger id="p-kec-pemohon" className="h-9">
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
                                                    <Label htmlFor="p-desa-pemohon">
                                                        {form.data.jenis_pemohon === 'lembaga'
                                                            ? 'Kelurahan / Desa Lembaga'
                                                            : 'Kelurahan / Desa Pemohon'}
                                                    </Label>
                                                    <Combobox
                                                        id="p-desa-pemohon"
                                                        value={form.data.pemohon_desa_id}
                                                        onChange={(v) => {
                                                            const d = desa_list.find((item) => String(item.id) === v);
                                                            form.setData((prev) => ({
                                                                ...prev,
                                                                pemohon_desa_id: v,
                                                                pemohon_kecamatan_id: d ? String(d.kecamatan_id) : prev.pemohon_kecamatan_id,
                                                            }));
                                                        }}
                                                        placeholder="Pilih desa/kelurahan..."
                                                        options={desaPemohonTersedia.map((d) => ({
                                                            value: String(d.id),
                                                            label: d.nama,
                                                            sublabel: d.kecamatan ?? undefined,
                                                        }))}
                                                    />
                                                </div>

                                                <div className="space-y-1.5">
                                                    <Label htmlFor="p-alamat-pemohon">
                                                        {form.data.jenis_pemohon === 'lembaga'
                                                            ? 'Alamat Lembaga (Jalan / Kampung / Gang)'
                                                            : 'Alamat Pemohon (Jalan / Kampung / Gang)'}
                                                    </Label>
                                                    <Input
                                                        id="p-alamat-pemohon"
                                                        value={form.data.pemohon_alamat}
                                                        onChange={(e) => form.setData('pemohon_alamat', e.target.value)}
                                                        placeholder="Jl. / Kp. / Gg. / RT / RW..."
                                                        className="h-9"
                                                    />
                                                </div>
                                            </div>

                                            {form.data.jenis_pemohon === 'lembaga' && (
                                                <BagianKetuaLembaga
                                                    idPrefix="pemohon-baru"
                                                    value={{
                                                        penanggung_jawab: form.data.pemohon_penanggung_jawab,
                                                        nik_pj: form.data.pemohon_nik_pj,
                                                        jenis_kelamin_pj: form.data.pemohon_jenis_kelamin_pj,
                                                        alamat_pj: form.data.pemohon_alamat_pj,
                                                        kecamatan_pj_id: form.data.pemohon_kecamatan_pj_id,
                                                        desa_pj_id: form.data.pemohon_desa_pj_id,
                                                    }}
                                                    onChange={(patch) =>
                                                        form.setData((prev) => ({
                                                            ...prev,
                                                            ...(patch.penanggung_jawab !== undefined
                                                                ? { pemohon_penanggung_jawab: patch.penanggung_jawab }
                                                                : {}),
                                                            ...(patch.nik_pj !== undefined ? { pemohon_nik_pj: patch.nik_pj } : {}),
                                                            ...(patch.jenis_kelamin_pj !== undefined
                                                                ? { pemohon_jenis_kelamin_pj: patch.jenis_kelamin_pj }
                                                                : {}),
                                                            ...(patch.alamat_pj !== undefined ? { pemohon_alamat_pj: patch.alamat_pj } : {}),
                                                            ...(patch.kecamatan_pj_id !== undefined
                                                                ? { pemohon_kecamatan_pj_id: patch.kecamatan_pj_id }
                                                                : {}),
                                                            ...(patch.desa_pj_id !== undefined ? { pemohon_desa_pj_id: patch.desa_pj_id } : {}),
                                                        }))
                                                    }
                                                    kecamatanList={kecamatan_list}
                                                    desaList={desa_list}
                                                    errors={{
                                                        nik_pj: form.errors.pemohon_nik_pj,
                                                    }}
                                                />
                                            )}
                                        </div>
                                    )}
                                </div>
                            </section>

                            {/* Kartu 2: Data Penerima Manfaat */}
                            <section id="kartu-penerima-manfaat" className="bg-card border-border space-y-5 rounded-2xl border p-5 sm:p-6">
                                <HeaderKartuLangkah
                                    nomor={2}
                                    judul="Data Penerima Manfaat"
                                    deskripsi="Tambahkan satu atau beberapa penerima manfaat (perorangan maupun lembaga) secara manual atau unggah Excel."
                                    aksi={
                                        <div className="border-border bg-surface-subtle inline-flex rounded-lg border p-1">
                                            <Button
                                                type="button"
                                                variant={modeInputPm === 'satuan' ? 'default' : 'ghost'}
                                                size="sm"
                                                className="h-8 px-3 text-xs"
                                                disabled={terkunciBaFinal}
                                                onClick={() => setModeInputPm('satuan')}
                                            >
                                                Input Manual
                                            </Button>
                                            <Button
                                                type="button"
                                                variant={modeInputPm === 'excel' ? 'default' : 'ghost'}
                                                size="sm"
                                                className="h-8 px-3 text-xs"
                                                disabled={terkunciBaFinal || (adalahPemohonSamaPm && form.data.jenis_pemohon === 'lembaga')}
                                                onClick={() => setModeInputPm('excel')}
                                            >
                                                Upload Excel (Banyak)
                                            </Button>
                                        </div>
                                    }
                                />

                                {adalahPemohonSamaPm && form.data.jenis_pemohon === 'lembaga' && (
                                    <p className="text-muted-foreground text-xs">
                                        Mode Lembaga dengan Pemohon sama menggunakan input manual karena templat Excel khusus perorangan.
                                    </p>
                                )}

                                <fieldset disabled={terkunciBaFinal} className="space-y-4 disabled:opacity-70">
                                    {modeInputPm === 'satuan' ? (
                                        <div className="space-y-4">
                                            {daftarPmManual.map((pm, idx) => {
                                                const mustahikTerpilih = mustahik_list.find((m) => String(m.id) === pm.mustahik_id) ?? null;
                                                const desaPmTersedia = pm.kecamatan_id
                                                    ? desa_list.filter((d) => String(d.kecamatan_id) === pm.kecamatan_id)
                                                    : desa_list;

                                                return (
                                                    <div key={idx} className="border-border bg-surface-subtle/40 space-y-4 rounded-xl border p-4">
                                                        <div className="flex flex-wrap items-center justify-between gap-2">
                                                            <div className="flex flex-wrap items-center gap-2">
                                                                <span className="text-foreground text-xs font-semibold">
                                                                    Penerima Manfaat #{idx + 1}
                                                                </span>
                                                                {idx === 0 && adalahPemohonSamaPm && (
                                                                    <span className="bg-primary-soft text-primary rounded-md px-2 py-0.5 text-[11px] font-medium">
                                                                        Juga sebagai Pemohon
                                                                    </span>
                                                                )}
                                                                <div className="flex gap-1.5 text-xs">
                                                                    <button
                                                                        type="button"
                                                                        onClick={() => perbaruiPmManual(idx, { mode: 'terdaftar' })}
                                                                        className={`h-7 cursor-pointer rounded-md border px-2.5 font-medium transition-colors ${
                                                                            pm.mode === 'terdaftar'
                                                                                ? 'border-primary bg-primary-soft text-primary'
                                                                                : 'border-border bg-card text-muted-foreground hover:text-foreground'
                                                                        }`}
                                                                    >
                                                                        Pilih Terdaftar
                                                                    </button>
                                                                    <button
                                                                        type="button"
                                                                        onClick={() => {
                                                                            const jenisBaru =
                                                                                idx === 0 &&
                                                                                adalahPemohonSamaPm &&
                                                                                form.data.jenis_pemohon === 'lembaga'
                                                                                    ? 'lembaga'
                                                                                    : 'perorangan';
                                                                            perbaruiPmManual(idx, {
                                                                                ...buatDraftPmKosong('baru'),
                                                                                jenis: jenisBaru,
                                                                            });
                                                                            if (idx === 0) {
                                                                                setRiwayatSatuan(null);
                                                                                if (adalahPemohonSamaPm) {
                                                                                    form.setData('pemohon_telepon', '');
                                                                                }
                                                                            }
                                                                        }}
                                                                        className={`inline-flex h-7 cursor-pointer items-center gap-1 rounded-md border px-2.5 font-medium transition-colors ${
                                                                            pm.mode === 'baru'
                                                                                ? 'border-primary bg-primary-soft text-primary'
                                                                                : 'border-border bg-card text-muted-foreground hover:text-foreground'
                                                                        }`}
                                                                    >
                                                                        <UserPlus className="h-3 w-3" aria-hidden="true" />
                                                                        <span>Input Baru</span>
                                                                    </button>
                                                                </div>
                                                            </div>

                                                            {daftarPmManual.length > 1 && (
                                                                <Button
                                                                    type="button"
                                                                    variant="ghost"
                                                                    size="sm"
                                                                    className="text-destructive h-7 gap-1 px-2 text-xs"
                                                                    onClick={() => hapusBarisPmManual(idx)}
                                                                >
                                                                    <Trash2 className="h-3.5 w-3.5" aria-hidden="true" />
                                                                    <span>Hapus</span>
                                                                </Button>
                                                            )}
                                                        </div>

                                                        {pm.mode === 'terdaftar' ? (
                                                            <div className="space-y-3">
                                                                <div className="space-y-1.5">
                                                                    <Label htmlFor={`pm-pilih-${idx}`}>Cari Penerima Manfaat</Label>
                                                                    <Combobox
                                                                        id={`pm-pilih-${idx}`}
                                                                        value={pm.mustahik_id}
                                                                        onChange={(v) => pilihMasterMustahikBaris(idx, v)}
                                                                        placeholder="Ketik nama, kode, atau NIK..."
                                                                        options={idx === 0 && adalahPemohonSamaPm ? opsiMustahikPmUtama : opsiMustahik}
                                                                        disabled={terkunciBaFinal}
                                                                    />
                                                                </div>

                                                                {pm.mustahik_id && (mustahikTerpilih || pm.nama) && (
                                                                    <div className="border-border bg-card grid gap-2 rounded-xl border px-4 py-3 text-xs sm:grid-cols-3">
                                                                        <div>
                                                                            <span className="text-muted-foreground block">Nama / Jenis</span>
                                                                            <span className="text-foreground font-medium">
                                                                                {mustahikTerpilih?.nama ?? pm.nama} (
                                                                                {(mustahikTerpilih?.jenis ?? pm.jenis) === 'lembaga'
                                                                                    ? 'Lembaga'
                                                                                    : 'Perorangan'}
                                                                                )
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
                                                                                    .join(', ') ||
                                                                                    pm.alamat ||
                                                                                    '-'}
                                                                            </span>
                                                                        </div>
                                                                    </div>
                                                                )}

                                                                <div className="grid gap-3 sm:grid-cols-2">
                                                                    <div className="space-y-1.5">
                                                                        <Label htmlFor={`pm-domisili-t-${idx}`}>Alamat Domisili Saat Ini</Label>
                                                                        <Input
                                                                            id={`pm-domisili-t-${idx}`}
                                                                            value={pm.alamat_domisili}
                                                                            onChange={(e) =>
                                                                                perbaruiPmManual(idx, { alamat_domisili: e.target.value })
                                                                            }
                                                                            placeholder="Isi jika berbeda dengan alamat terdaftar"
                                                                            className="h-9"
                                                                        />
                                                                    </div>
                                                                    {adalahBidangEkonomi && (
                                                                        <div className="space-y-1.5">
                                                                            <Label htmlFor={`pm-usaha-t-${idx}`}>Alamat Usaha (Bidang Ekonomi)</Label>
                                                                            <Input
                                                                                id={`pm-usaha-t-${idx}`}
                                                                                value={pm.alamat_usaha}
                                                                                onChange={(e) =>
                                                                                    perbaruiPmManual(idx, { alamat_usaha: e.target.value })
                                                                                }
                                                                                placeholder="Lokasi tempat usaha..."
                                                                                className="h-9"
                                                                            />
                                                                        </div>
                                                                    )}
                                                                </div>
                                                            </div>
                                                        ) : (
                                                            <div className="space-y-4">
                                                                <div className="grid gap-4 sm:grid-cols-2">
                                                                    <div className="space-y-1.5">
                                                                        <Label htmlFor={`pm-jenis-${idx}`}>Jenis Penerima Manfaat</Label>
                                                                        <Select
                                                                            value={pm.jenis}
                                                                            onValueChange={(v: 'perorangan' | 'lembaga') => {
                                                                                perbaruiPmManual(idx, { jenis: v });
                                                                                if (idx === 0 && adalahPemohonSamaPm) {
                                                                                    form.setData('jenis_pemohon', v);
                                                                                }
                                                                            }}
                                                                        >
                                                                            <SelectTrigger id={`pm-jenis-${idx}`} className="h-9">
                                                                                <SelectValue />
                                                                            </SelectTrigger>
                                                                            <SelectContent>
                                                                                <SelectItem value="perorangan">Perorangan</SelectItem>
                                                                                <SelectItem value="lembaga">
                                                                                    Lembaga / Yayasan / DKM / Sekolah
                                                                                </SelectItem>
                                                                            </SelectContent>
                                                                        </Select>
                                                                    </div>

                                                                    <div className="space-y-1.5">
                                                                        <Label htmlFor={`pm-nama-${idx}`}>
                                                                            {pm.jenis === 'lembaga'
                                                                                ? 'Nama Lembaga Penerima'
                                                                                : 'Nama Lengkap Penerima Manfaat'}
                                                                        </Label>
                                                                        <Input
                                                                            id={`pm-nama-${idx}`}
                                                                            value={pm.nama}
                                                                            onChange={(e) => perbaruiPmManual(idx, { nama: e.target.value })}
                                                                            placeholder={
                                                                                pm.jenis === 'lembaga'
                                                                                    ? 'Contoh: DKM Al-Falah'
                                                                                    : 'Nama lengkap sesuai KTP...'
                                                                            }
                                                                            className="h-9"
                                                                            required
                                                                        />
                                                                    </div>

                                                                    {pm.jenis === 'perorangan' && (
                                                                        <InputNIK
                                                                            id={`pm-nik-${idx}`}
                                                                            label="NIK (16 Digit)"
                                                                            value={pm.nik}
                                                                            onChange={(val) => {
                                                                                perbaruiPmManual(idx, { nik: val });
                                                                                if (idx === 0) {
                                                                                    if (val.length === 16) {
                                                                                        void ambilRiwayat({ nik: val });
                                                                                    } else {
                                                                                        setRiwayatSatuan(null);
                                                                                    }
                                                                                }
                                                                            }}
                                                                        />
                                                                    )}

                                                                    <InputTelepon
                                                                        id={`pm-telp-${idx}`}
                                                                        label="Nomor Telepon / HP (Opsional)"
                                                                        value={pm.telepon}
                                                                        onChange={(val) => perbaruiPmManual(idx, { telepon: val })}
                                                                        helperText={
                                                                            idx === 0 && adalahPemohonSamaPm
                                                                                ? 'Hanya angka, dipakai juga untuk verifikasi 4 digit akhir pelacakan publik.'
                                                                                : 'Hanya angka.'
                                                                        }
                                                                    />

                                                                    <div className="space-y-1.5">
                                                                        <Label htmlFor={`pm-kec-${idx}`}>
                                                                            {pm.jenis === 'lembaga' ? 'Kecamatan Lembaga' : 'Kecamatan'}
                                                                        </Label>
                                                                        <Select
                                                                            value={pm.kecamatan_id || 'semua'}
                                                                            onValueChange={(v) =>
                                                                                perbaruiPmManual(idx, {
                                                                                    kecamatan_id: v === 'semua' ? '' : v,
                                                                                    desa_id: '',
                                                                                })
                                                                            }
                                                                        >
                                                                            <SelectTrigger id={`pm-kec-${idx}`} className="h-9">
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
                                                                        <Label htmlFor={`pm-desa-${idx}`}>
                                                                            {pm.jenis === 'lembaga' ? 'Kelurahan / Desa Lembaga' : 'Desa / Kelurahan'}
                                                                        </Label>
                                                                        <Combobox
                                                                            id={`pm-desa-${idx}`}
                                                                            value={pm.desa_id}
                                                                            onChange={(v) => {
                                                                                const d = desa_list.find((item) => String(item.id) === v);
                                                                                perbaruiPmManual(idx, {
                                                                                    desa_id: v,
                                                                                    kecamatan_id: d ? String(d.kecamatan_id) : pm.kecamatan_id,
                                                                                });
                                                                            }}
                                                                            placeholder="Pilih desa/kelurahan..."
                                                                            options={desaPmTersedia.map((d) => ({
                                                                                value: String(d.id),
                                                                                label: d.nama,
                                                                                sublabel: d.kecamatan ?? undefined,
                                                                            }))}
                                                                        />
                                                                    </div>

                                                                    <div className="space-y-1.5">
                                                                        <Label htmlFor={`pm-alamat-${idx}`}>
                                                                            {pm.jenis === 'lembaga'
                                                                                ? 'Alamat Lembaga (Jalan / Kampung / Gang)'
                                                                                : 'Alamat KTP (Jalan / Kampung / Gang)'}
                                                                        </Label>
                                                                        <Input
                                                                            id={`pm-alamat-${idx}`}
                                                                            value={pm.alamat}
                                                                            onChange={(e) => perbaruiPmManual(idx, { alamat: e.target.value })}
                                                                            placeholder="Kp. / Jl. / Gg. / RT / RW..."
                                                                            className="h-9"
                                                                        />
                                                                    </div>

                                                                    <div className="space-y-1.5">
                                                                        <Label htmlFor={`pm-domisili-${idx}`}>Alamat Domisili Saat Ini</Label>
                                                                        <Input
                                                                            id={`pm-domisili-${idx}`}
                                                                            value={pm.alamat_domisili}
                                                                            onChange={(e) =>
                                                                                perbaruiPmManual(idx, { alamat_domisili: e.target.value })
                                                                            }
                                                                            placeholder="Alamat tempat tinggal/operasional saat ini..."
                                                                            className="h-9"
                                                                        />
                                                                    </div>

                                                                    {adalahBidangEkonomi && (
                                                                        <div className="space-y-1.5 sm:col-span-2">
                                                                            <Label htmlFor={`pm-usaha-${idx}`}>Alamat Usaha (Bidang Ekonomi)</Label>
                                                                            <Input
                                                                                id={`pm-usaha-${idx}`}
                                                                                value={pm.alamat_usaha}
                                                                                onChange={(e) =>
                                                                                    perbaruiPmManual(idx, { alamat_usaha: e.target.value })
                                                                                }
                                                                                placeholder="Lokasi usaha atau warung..."
                                                                                className="h-9"
                                                                            />
                                                                        </div>
                                                                    )}
                                                                </div>

                                                                {pm.jenis === 'lembaga' && (
                                                                    <BagianKetuaLembaga
                                                                        idPrefix={`pm-baru-${idx}`}
                                                                        value={{
                                                                            penanggung_jawab: pm.penanggung_jawab,
                                                                            nik_pj: pm.nik_pj,
                                                                            jenis_kelamin_pj: pm.jenis_kelamin_pj,
                                                                            alamat_pj: pm.alamat_pj,
                                                                            kecamatan_pj_id: pm.kecamatan_pj_id,
                                                                            desa_pj_id: pm.desa_pj_id,
                                                                        }}
                                                                        onChange={(patch) => perbaruiPmManual(idx, patch)}
                                                                        kecamatanList={kecamatan_list}
                                                                        desaList={desa_list}
                                                                    />
                                                                )}
                                                            </div>
                                                        )}
                                                    </div>
                                                );
                                            })}

                                            <div className="flex items-center justify-between gap-2">
                                                <Button
                                                    type="button"
                                                    variant="outline"
                                                    size="sm"
                                                    className="h-9 gap-1.5"
                                                    onClick={tambahBarisPmManual}
                                                >
                                                    <Plus className="h-4 w-4" aria-hidden="true" />
                                                    <span>Tambah Penerima Manfaat</span>
                                                </Button>
                                                <span className="text-muted-foreground text-xs">
                                                    Total tercatat: {daftarPmManual.length} penerima manfaat
                                                </span>
                                            </div>
                                        </div>
                                    ) : (
                                        <div className="space-y-4">
                                            <div className="border-border bg-surface-subtle flex flex-wrap items-center justify-between gap-3 rounded-xl border p-4 text-xs">
                                                <div>
                                                    <p className="text-foreground font-semibold">Impor Banyak Penerima Manfaat via Excel</p>
                                                    <p className="text-muted-foreground mt-0.5">
                                                        Unduh templat resmi berkolom Nama, NIK, Alamat, Desa, Kecamatan, Alamat Domisili, dan Alamat
                                                        Usaha lalu unggah kembali di sini.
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
                                                        className={`bg-primary text-primary-foreground hover:bg-primary-hover inline-flex h-9 items-center gap-1.5 rounded-md px-3.5 text-xs font-medium ${
                                                            terkunciBaFinal ? 'pointer-events-none cursor-not-allowed opacity-50' : 'cursor-pointer'
                                                        }`}
                                                    >
                                                        <Upload className="h-3.5 w-3.5" aria-hidden="true" />
                                                        <span>{mengunggahExcel ? 'Membaca...' : 'Unggah File Excel'}</span>
                                                    </label>
                                                    <input
                                                        id="upload-pm-excel"
                                                        type="file"
                                                        accept=".xlsx,.xls,.csv"
                                                        className="sr-only"
                                                        disabled={terkunciBaFinal}
                                                        onChange={(e) => void pilihExcel(e.target.files?.[0])}
                                                    />
                                                </div>
                                            </div>

                                            {galatExcel && (
                                                <div
                                                    role="alert"
                                                    className="border-destructive/40 bg-destructive-soft text-destructive rounded-xl border p-3 text-xs"
                                                >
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
                                                                <th className="px-3 py-2 font-medium">Wilayah &amp; Alamat</th>
                                                                <th className="px-3 py-2 font-medium">Domisili / Usaha</th>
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
                                                                        <p>{[b.desa_nama, b.kecamatan_nama].filter(Boolean).join(', ') || '-'}</p>
                                                                        {b.alamat && <p className="text-[11px]">{b.alamat}</p>}
                                                                    </td>
                                                                    <td className="text-muted-foreground px-3 py-2">
                                                                        <p>{b.alamat_domisili || '-'}</p>
                                                                        {b.alamat_usaha && <p className="text-[11px]">Usaha: {b.alamat_usaha}</p>}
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
                                                                            ) : !b.galat || b.galat.length === 0 ? (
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
                                </fieldset>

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
                                            <Label htmlFor="p-jumlah-pm">Jumlah Penerima Manfaat (Otomatis)</Label>
                                            <Input
                                                id="p-jumlah-pm"
                                                type="number"
                                                value={jumlahPmOtomatis}
                                                disabled
                                                readOnly
                                                className="bg-surface-subtle h-9 cursor-not-allowed tabular-nums"
                                            />
                                            <p className="text-muted-foreground text-xs">
                                                Dihitung otomatis dari daftar penerima manfaat yang ditambahkan.
                                            </p>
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
                                    deskripsi="Tentukan program tujuan dan perihal bantuan. Jika memilih Program Ekonomi, input Alamat Usaha akan muncul pada penerima manfaat."
                                />

                                <div className="grid gap-4 sm:grid-cols-2">
                                    <div className="space-y-1.5">
                                        <Label htmlFor="p-program">Program</Label>
                                        <Select
                                            value={form.data.program_id}
                                            disabled={terkunciBaFinal}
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
                                        {form.errors.program_id && <p className="text-destructive text-xs">{form.errors.program_id}</p>}
                                    </div>

                                    <div className="space-y-1.5">
                                        <Label htmlFor="p-kegiatan">Kegiatan (Opsional di Awal)</Label>
                                        <Select
                                            value={form.data.kegiatan_id || 'kosong'}
                                            onValueChange={(v) => form.setData('kegiatan_id', v === 'kosong' ? '' : v)}
                                        >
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
                                                    disabled={terkunciBaFinal || multiItemPenyaluran}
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
                                                {form.errors.sumber_dana_id && (
                                                    <p className="text-destructive text-xs">{form.errors.sumber_dana_id}</p>
                                                )}
                                                {modeUbahDetail && !terkunciBaFinal && multiItemPenyaluran && (
                                                    <p className="text-muted-foreground text-xs">
                                                        Penyaluran memiliki lebih dari satu rincian dana. Ubah sumber dana atau asnaf langsung melalui
                                                        modul Penyaluran.
                                                    </p>
                                                )}
                                            </div>

                                            <div className="space-y-1.5">
                                                <Label htmlFor="p-asnaf">Asnaf {wajibAsnaf ? '(Wajib untuk Zakat)' : '(Khusus Zakat)'}</Label>
                                                <Select
                                                    value={form.data.asnaf_id || 'kosong'}
                                                    onValueChange={(v) => form.setData('asnaf_id', v === 'kosong' ? '' : v)}
                                                    disabled={!wajibAsnaf || terkunciBaFinal || multiItemPenyaluran}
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
                                            <input
                                                id="p-via-upz"
                                                type="checkbox"
                                                checked={form.data.via_upz}
                                                onChange={(e) => form.setData('via_upz', e.target.checked)}
                                                className="accent-primary h-4 w-4 rounded border"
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
                                                            <span
                                                                className={
                                                                    ditandaiHapus
                                                                        ? 'text-muted-foreground line-through'
                                                                        : 'text-foreground font-medium'
                                                                }
                                                            >
                                                                {dok.nama_file}
                                                            </span>
                                                            <div className="flex items-center gap-2">
                                                                {dok.url_unduh && !ditandaiHapus && (
                                                                    <a
                                                                        href={dok.url_unduh}
                                                                        className="text-primary inline-flex items-center gap-1 hover:underline"
                                                                    >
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

                                {modeUbahDetail ? (
                                    <div className="space-y-1.5">
                                        <Label htmlFor="p-alasan-perubahan">Alasan Perubahan (Wajib)</Label>
                                        <textarea
                                            id="p-alasan-perubahan"
                                            rows={3}
                                            value={form.data.alasan_perubahan}
                                            onChange={(e) => form.setData('alasan_perubahan', e.target.value)}
                                            placeholder="Jelaskan bagian data yang diperbarui beserta alasannya (minimal 5 karakter)..."
                                            required
                                            minLength={5}
                                            className="border-border-strong bg-card text-foreground placeholder:text-muted-foreground focus-visible:ring-ring w-full rounded-md border px-3 py-2 text-sm focus-visible:ring-2 focus-visible:outline-hidden"
                                        />
                                        <p className="text-muted-foreground text-xs">
                                            Dicatat di log audit dan riwayat internal permohonan, tidak ditampilkan pada portal lacak publik.
                                        </p>
                                        {form.errors.alasan_perubahan && <p className="text-destructive text-xs">{form.errors.alasan_perubahan}</p>}
                                    </div>
                                ) : (
                                    modeEdit && (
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
                                    )
                                )}
                            </section>
                        </div>

                        {/* Kolom Kanan Sticky: Ringkasan, Aksi Simpan & Riwayat Bantuan */}
                        <aside className="space-y-4 lg:sticky lg:top-20 lg:col-span-4">
                            <section className="bg-card border-border space-y-4 rounded-2xl border p-5">
                                <div className="flex items-center justify-between gap-2">
                                    <h2 className="text-foreground text-base font-semibold">Ringkasan Pengajuan</h2>
                                    <span className="bg-primary-soft text-primary rounded-full px-2.5 py-0.5 text-[11px] font-medium">
                                        {modeUbahDetail ? 'Mode Ubah Detail' : modeEdit ? 'Mode Perbaikan' : 'Pengajuan Baru'}
                                    </span>
                                </div>

                                <dl className="divide-border divide-y text-xs">
                                    <div className="flex items-start justify-between gap-3 py-2">
                                        <dt className="text-muted-foreground">No. Agenda</dt>
                                        <dd className="text-foreground text-right font-semibold tabular-nums">{form.data.no_agenda.trim() || '-'}</dd>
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
                                            {namaPmRingkas} ({jumlahPmOtomatis} PM)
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
                                    <div
                                        role="alert"
                                        className="border-destructive/40 bg-destructive-soft text-destructive rounded-xl border p-3 text-xs"
                                    >
                                        <p className="font-semibold">Periksa kembali data pengajuan berikut:</p>
                                        <ul className="mt-1 list-disc pl-4">
                                            {daftarGalat.map((pesan) => (
                                                <li key={pesan}>{pesan}</li>
                                            ))}
                                        </ul>
                                    </div>
                                )}

                                <div className="border-border space-y-2.5 border-t pt-4">
                                    <Button type="submit" className="h-9 w-full gap-1.5" disabled={form.processing}>
                                        {modeEdit ? <Save className="h-4 w-4" aria-hidden="true" /> : <Plus className="h-4 w-4" aria-hidden="true" />}
                                        <span>
                                            {form.processing
                                                ? 'Menyimpan...'
                                                : modeUbahDetail
                                                  ? 'Simpan Perubahan'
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
