import { EmptyState, InputRupiah, PageHeader, StatusBadge, Timeline } from '@/components/app';
import { Button } from '@/components/ui/button';
import { DatePicker } from '@/components/ui/calendar';
import { Checkbox } from '@/components/ui/checkbox';
import { Dialog, DialogContent, DialogDescription, DialogFooter, DialogHeader, DialogTitle } from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';
import { toast } from '@/components/ui/sonner';
import { Tabs, TabsContent, TabsList, TabsTrigger } from '@/components/ui/tabs';
import AppLayout from '@/layouts/app-layout';
import { formatRupiah } from '@/lib/format';
import { type BreadcrumbItem } from '@/types';
import { Head, Link, useForm } from '@inertiajs/react';
import { AlertTriangle, Ban, CheckCircle2, Copy, ExternalLink, FileDown, History, Pencil, PlusCircle, Printer, QrCode, RotateCcw, Send, Trash2, Upload, Wallet } from 'lucide-react';
import * as React from 'react';

interface PenerimaManfaatRow {
    id: number;
    mustahik_id: number;
    jenis?: string;
    nama: string;
    nik_masked: string | null;
    alamat: string | null;
    alamat_domisili?: string | null;
    alamat_usaha?: string | null;
    desa: string | null;
    kecamatan: string | null;
    penanggung_jawab?: string | null;
    nik_pj_masked?: string | null;
    jenis_kelamin_pj?: string | null;
    alamat_pj?: string | null;
    wilayah_pj?: string;
}

type RiwayatUtamaData = {
    jumlah_riwayat: number;
    total_nominal: number;
    riwayat: {
        id: number;
        nomor: string;
        tanggal: string | null;
        program: string;
        nominal: number;
        status_label: string;
    }[];
} | null;

interface Props {
    permohonan: {
        id: number;
        nomor: string;
        kode_tracking: string;
        tanggal: string | null;
        tanggal_permohonan?: string | null;
        jenis_pemohon: string;
        mustahik_id: number;
        mustahik: string | null;
        mustahik_kode: string | null;
        mustahik_jenis?: string;
        mustahik_telepon: string | null;
        mustahik_wilayah: string;
        mustahik_alamat?: string | null;
        mustahik_alamat_domisili?: string | null;
        mustahik_alamat_usaha?: string | null;
        mustahik_penanggung_jawab?: string | null;
        mustahik_nik_pj_masked?: string | null;
        mustahik_jenis_kelamin_pj?: string | null;
        mustahik_alamat_pj?: string | null;
        mustahik_wilayah_pj?: string;
        pemohon_id?: number | null;
        pemohon_user_id?: number | null;
        pemohon_user_nama?: string | null;
        pemohon_sama_mustahik: boolean;
        pemohon_nama: string | null;
        pemohon_telepon: string | null;
        pemohon_hubungan: string | null;
        pemohon_alamat: string | null;
        pemohon_wilayah?: string;
        pemohon_penanggung_jawab?: string | null;
        pemohon_nik_pj_masked?: string | null;
        pemohon_jenis_kelamin_pj?: string | null;
        pemohon_alamat_pj?: string | null;
        pemohon_wilayah_pj?: string;
        rekomendasi?: string | null;
        program_id: number;
        program: string | null;
        kegiatan_id: number | null;
        kegiatan: string | null;
        kegiatan_standar_min?: number | null;
        kegiatan_standar_maks?: number | null;
        kegiatan_standar_keterangan?: string | null;
        sub_bidang: string;
        sumber_dana_id: number | null;
        sumber_dana: string | null;
        via_upz?: boolean;
        jenis_dana: string | null;
        asnaf_id: number | null;
        asnaf: string | null;
        perihal: string | null;
        mata_pencaharian?: string | null;
        mata_pencaharian_lainnya?: string | null;
        jumlah_pm: number;
        nominal_diajukan: number | null;
        nominal_disetujui: number | null;
        nominal_disetujui_awal?: number | null;
        nominal_realisasi: number | null;
        sisa_dana_nominal?: number;
        sisa_dana_status?: string;
        tanggal_realisasi: string | null;
        penerima_bantuan_tipe: string | null;
        penerima_bantuan_nama: string | null;
        penerima_bantuan_hubungan: string | null;
        waka_tujuan_peran: string;
        status_kode: string;
        status_label: string;
        status_publik: string;
        langkah_sekarang: number;
        petugas_lapangan_id: number | null;
        petugas_lapangan: string | null;
        kesiapan_keuangan: string;
        keuangan_diproses_oleh: string | null;
        keuangan_siap_at: string | null;
        catatan_asesmen: string | null;
        uraian: string | null;
        alasan_tolak: string | null;
    };
    penerima_manfaat_list: PenerimaManfaatRow[];
    riwayat_penerima_utama: RiwayatUtamaData;
    disposisi: {
        id: number;
        nomor: string;
        langkah: number;
        status_dari?: string | null;
        status_ke?: string;
        dari: string;
        ke: string;
        status: string;
        nominal_usulan: number | null;
        instruksi: string | null;
        catatan: string | null;
        waktu: string | null;
    }[];
    status_log: {
        id: number;
        status_kode: string;
        judul_publik: string;
        keterangan_internal: string | null;
        petugas: string;
        waktu: string | null;
    }[];
    berkas: { id: number; jenis: string | null; nama_file: string | null; keterangan: string | null; url_unduh: string | null }[];
    berkas_asesmen: { id: number; jenis: string | null; nama_file: string | null; keterangan: string | null; url_unduh: string | null }[];
    dokumentasi: { id: number; jenis: string | null; nama_file: string | null; keterangan: string | null; url_unduh: string | null }[];
    staf_list: { id: number; name: string }[];
    penyaluran: { id: number; nomor: string | null; status: string } | null;
    program_list: { id: number; kode: string; nama: string; sub_bidang: string | null }[];
    kegiatan_list: {
        id: number;
        program_id: number;
        kode: string;
        nama: string;
        standar_nominal_min?: number | null;
        standar_nominal_maks?: number | null;
        keterangan_standar_bantuan?: string | null;
    }[];
    asnaf_list: { id: number; kode: string; nama: string }[];
    sumber_dana_list: {
        id: number;
        kode: string;
        nama: string;
        jenis_dana_id: number;
        jenis_dana: string | null;
        wajib_asnaf: boolean;
        sisa_saldo?: number | null;
        saldo_tersedia: number | null;
    }[];
    metode_bayar_list: { id: number; kode: string; nama: string; butuh_rekening: boolean }[];
    jenis_dokumen_list?: { id: number; nama: string }[];
    bisa_lihat_saldo_dana?: boolean;
    peran_user: string[];
    bisa_rollback?: boolean;
    bisa_ubah_detail?: boolean;
    opsi_rollback?: { status_kode: string; langkah: number; label: string }[];
    catatan_rollback_terakhir?: string | null;
    pengeluaran_kas?: {
        id: number;
        nomor: string | null;
        tanggal: string | null;
        status: string;
        jumlah: number;
        penerima: string;
        metode_bayar: string;
        pembuat: string;
        disetujui_oleh: string | null;
        disetujui_at: string | null;
    } | null;
    pengeluaran_kas_list?: {
        id: number;
        nomor: string | null;
        tanggal: string | null;
        status: string;
        jumlah: number;
        penerima: string;
        adalah_tambahan: boolean;
        urutan_tambahan: number | null;
        disetujui_oleh: string | null;
        disetujui_at: string | null;
    }[];
    total_dana_diserahkan?: number;
    tambahan_dana_list?: {
        id: number;
        urutan: number;
        nominal_usulan: number;
        nominal_disetujui: number | null;
        alasan: string;
        status: string;
        status_label: string;
        diajukan_oleh: string;
        diajukan_at: string | null;
        diproses_ketua_oleh: string | null;
        diproses_ketua_at: string | null;
        catatan_ketua: string | null;
        dicairkan_at: string | null;
        dibatalkan_oleh: string | null;
        alasan_batal: string | null;
        berkas_pendukung: { nama: string; url_unduh: string } | null;
        pengeluaran_kas_aktif: { id: number; nomor: string | null; status: string; jumlah: number } | null;
    }[];
    tambahan_dana_aktif_id?: number | null;
    terkunci_adendum_aktif?: boolean;
    bisa_ajukan_tambahan_dana?: boolean;
    bisa_proses_tambahan_ketua?: boolean;
    bisa_batal_tambahan_dana?: boolean;
    pengembalian_sisa?: {
        id: number;
        nomor: string | null;
        tanggal: string | null;
        jumlah: number;
        penyetor: string;
        keterangan: string;
        diterima_oleh: string;
        diterima_at: string | null;
        url_tanda_terima: string;
    } | null;
    terkunci_pengeluaran_kas?: boolean;
    bisa_lihat_keuangan?: boolean;
    bisa_kelola_keuangan?: boolean;
}

const DAFTAR_LANGKAH_7 = [
    '1. Diajukan',
    '2. Kepala Bagian',
    '3. Asesmen',
    '4. Disposisi Waka',
    '5. ACC Ketua',
    '6. Staff & Keuangan',
    '7. Pencairan',
];

const LABEL_WAKA: Record<string, string> = {
    waka_1: 'Wakil Ketua I (Pengumpulan)',
    waka_2: 'Wakil Ketua II (Pendistribusian & Pendayagunaan)',
    waka_3: 'Wakil Ketua III (Perencanaan & Keuangan)',
    waka_4: 'Wakil Ketua IV (SDM & Umum)',
};

function labelNominalDisposisi(d: Props['disposisi'][number]): string | null {
    if (d.nominal_usulan === null || d.nominal_usulan <= 0) {
        return null;
    }
    if (d.status === 'dikembalikan' || d.instruksi?.startsWith('Rollback dari ')) {
        return null;
    }
    if (d.langkah === 4 && (!d.status_dari || d.status_dari === 'asesmen')) {
        return 'Rekomendasi Asesmen';
    }
    if (d.langkah === 5 && (!d.status_dari || d.status_dari === 'disposisi_waka')) {
        return 'Usulan Waka';
    }
    if (d.langkah === 6 && (!d.status_dari || d.status_dari === 'acc_ketua')) {
        return 'ACC Ketua';
    }
    return null;
}

export default function PermohonanShow({
    permohonan,
    penerima_manfaat_list,
    riwayat_penerima_utama,
    disposisi,
    status_log,
    berkas,
    berkas_asesmen = [],
    dokumentasi,
    staf_list,
    penyaluran,
    program_list,
    kegiatan_list,
    asnaf_list,
    sumber_dana_list,
    metode_bayar_list,
    bisa_lihat_saldo_dana = false,
    peran_user,
    bisa_rollback = false,
    bisa_ubah_detail = false,
    opsi_rollback = [],
    catatan_rollback_terakhir = null,
    pengeluaran_kas = null,
    pengeluaran_kas_list = [],
    total_dana_diserahkan = 0,
    tambahan_dana_list = [],
    tambahan_dana_aktif_id = null,
    terkunci_adendum_aktif = false,
    bisa_ajukan_tambahan_dana = false,
    bisa_proses_tambahan_ketua = false,
    bisa_batal_tambahan_dana = false,
    pengembalian_sisa = null,
    terkunci_pengeluaran_kas = false,
    bisa_lihat_keuangan = false,
    bisa_kelola_keuangan = false,
}: Props) {
    const [dialogTolak, setDialogTolak] = React.useState(false);
    const [dialogRollback, setDialogRollback] = React.useState(false);
    const [dialogAjukanTambahan, setDialogAjukanTambahan] = React.useState(false);
    const [dialogBatalTambahan, setDialogBatalTambahan] = React.useState(false);
    const [modeKetuaTolakTambahan, setModeKetuaTolakTambahan] = React.useState(false);

    const plafonRealisasi =
        total_dana_diserahkan > 0
            ? total_dana_diserahkan
            : (pengeluaran_kas?.jumlah ?? permohonan.nominal_realisasi ?? permohonan.nominal_disetujui ?? permohonan.nominal_diajukan ?? 0);

    const tambahanAktif = React.useMemo(
        () => tambahan_dana_list.find((t) => t.id === tambahan_dana_aktif_id) ?? null,
        [tambahan_dana_list, tambahan_dana_aktif_id],
    );

    const breadcrumbs: BreadcrumbItem[] = [
        { title: 'Pendistribusian', href: '/distribusi' },
        { title: 'Permohonan Bantuan', href: '/distribusi/permohonan' },
        { title: permohonan.nomor, href: `/distribusi/permohonan/${permohonan.id}` },
    ];

    const disposisiWakaTerakhir = React.useMemo(
        () =>
            [...disposisi]
                .reverse()
                .find((d) => d.langkah === 5 && (!d.status_dari || d.status_dari === 'disposisi_waka') && d.nominal_usulan !== null) ?? null,
        [disposisi],
    );
    const nominalUsulanWaka = disposisiWakaTerakhir?.nominal_usulan ?? null;
    const arahanWaka = disposisiWakaTerakhir?.instruksi?.trim() || disposisiWakaTerakhir?.catatan?.trim() || null;

    const nominalUsulanAsesmen = React.useMemo(
        () => [...disposisi].reverse().find((d) => d.langkah === 4 && d.nominal_usulan !== null)?.nominal_usulan ?? null,
        [disposisi],
    );

    const formLangkah = useForm<{
        aksi: string;
        sumber_dana_id: string;
        via_upz: boolean;
        program_id: string;
        kegiatan_id: string;
        asnaf_id: string;
        waka_tujuan_peran: string;
        nominal_usulan: number;
        nominal_disetujui: number | null;
        nominal_realisasi: number;
        tanggal_realisasi: string;
        penerima_bantuan_tipe: 'penerima_manfaat' | 'pemohon' | 'orang_lain';
        penerima_bantuan_nama: string;
        penerima_bantuan_hubungan: string;
        petugas_lapangan_id: string;
        catatan_asesmen: string;
        instruksi: string;
        catatan: string;
        metode_bayar_id: string;
        berkas_asesmen: File[];
        dokumentasi: File[];
    }>({
        aksi: 'teruskan',
        sumber_dana_id: permohonan.sumber_dana_id ? String(permohonan.sumber_dana_id) : (sumber_dana_list[0] ? String(sumber_dana_list[0].id) : ''),
        via_upz: Boolean(permohonan.via_upz),
        program_id: String(permohonan.program_id),
        kegiatan_id: permohonan.kegiatan_id ? String(permohonan.kegiatan_id) : '',
        asnaf_id: permohonan.asnaf_id ? String(permohonan.asnaf_id) : '',
        waka_tujuan_peran: permohonan.waka_tujuan_peran || 'waka_2',
        nominal_usulan: nominalUsulanWaka ?? nominalUsulanAsesmen ?? permohonan.nominal_diajukan ?? 0,
        nominal_disetujui: permohonan.nominal_disetujui ?? null,
        nominal_realisasi: plafonRealisasi,
        tanggal_realisasi: new Date().toISOString().slice(0, 10),
        penerima_bantuan_tipe: permohonan.jenis_pemohon === 'lembaga' ? 'pemohon' : 'penerima_manfaat',
        penerima_bantuan_nama: '',
        penerima_bantuan_hubungan: '',
        petugas_lapangan_id: permohonan.petugas_lapangan_id ? String(permohonan.petugas_lapangan_id) : '',
        catatan_asesmen: permohonan.catatan_asesmen ?? '',
        instruksi: '',
        catatan: '',
        metode_bayar_id: String((metode_bayar_list.find((m) => m.kode === 'TUNAI') ?? metode_bayar_list[0])?.id ?? ''),
        berkas_asesmen: [],
        dokumentasi: [],
    });

    const formTolak = useForm({ alasan_tolak: '' });
    const formRollback = useForm({
        status_tujuan: opsi_rollback.length > 0 ? opsi_rollback[opsi_rollback.length - 1].status_kode : '',
        alasan_rollback: '',
    });
    const formAjukanTambahan = useForm<{
        nominal_usulan: number;
        alasan: string;
        berkas_pendukung: File | null;
    }>({
        nominal_usulan: 0,
        alasan: '',
        berkas_pendukung: null,
    });
    const formProsesTambahanKetua = useForm<{
        keputusan: 'setujui' | 'tolak';
        nominal_disetujui: number;
        catatan_ketua: string;
    }>({
        keputusan: 'setujui',
        nominal_disetujui: tambahanAktif?.nominal_usulan ?? 0,
        catatan_ketua: '',
    });
    const formBatalTambahan = useForm({ alasan_batal: '' });

    const setDataLangkah = formLangkah.setData;
    React.useEffect(() => {
        setDataLangkah((prev) => ({
            ...prev,
            sumber_dana_id: permohonan.sumber_dana_id ? String(permohonan.sumber_dana_id) : prev.sumber_dana_id,
            via_upz: Boolean(permohonan.via_upz),
            program_id: String(permohonan.program_id),
            kegiatan_id: permohonan.kegiatan_id ? String(permohonan.kegiatan_id) : '',
            asnaf_id: permohonan.asnaf_id ? String(permohonan.asnaf_id) : '',
            waka_tujuan_peran: permohonan.waka_tujuan_peran || 'waka_2',
            nominal_usulan: nominalUsulanWaka ?? nominalUsulanAsesmen ?? permohonan.nominal_diajukan ?? 0,
            nominal_disetujui: permohonan.nominal_disetujui ?? null,
            nominal_realisasi: plafonRealisasi,
            petugas_lapangan_id: permohonan.petugas_lapangan_id ? String(permohonan.petugas_lapangan_id) : '',
            catatan_asesmen: permohonan.catatan_asesmen ?? '',
            instruksi: '',
            catatan: '',
            berkas_asesmen: [],
            dokumentasi: [],
        }));
    }, [
        permohonan.id,
        permohonan.status_kode,
        permohonan.sumber_dana_id,
        permohonan.via_upz,
        permohonan.program_id,
        permohonan.kegiatan_id,
        permohonan.asnaf_id,
        permohonan.waka_tujuan_peran,
        permohonan.nominal_diajukan,
        permohonan.nominal_disetujui,
        permohonan.nominal_realisasi,
        plafonRealisasi,
        permohonan.petugas_lapangan_id,
        permohonan.catatan_asesmen,
        nominalUsulanWaka,
        nominalUsulanAsesmen,
        setDataLangkah,
    ]);

    const setDataKetuaTambahan = formProsesTambahanKetua.setData;
    React.useEffect(() => {
        if (tambahanAktif) {
            setDataKetuaTambahan((prev) => ({
                ...prev,
                nominal_disetujui: tambahanAktif.nominal_usulan,
                catatan_ketua: '',
            }));
            setModeKetuaTolakTambahan(false);
        }
    }, [tambahanAktif, setDataKetuaTambahan]);

    const sumberTerpilih = sumber_dana_list.find((s) => String(s.id) === formLangkah.data.sumber_dana_id);
    const wajibAsnaf = Boolean(sumberTerpilih?.wajib_asnaf);
    const kegiatanTersedia = React.useMemo(
        () => kegiatan_list.filter((k) => String(k.program_id) === formLangkah.data.program_id),
        [kegiatan_list, formLangkah.data.program_id],
    );
    const metodeTerpilih = metode_bayar_list.find((m) => String(m.id) === formLangkah.data.metode_bayar_id);
    const adalahTransfer = metodeTerpilih?.kode === 'TRANSFER';
    const daftarGalat = Object.values(formLangkah.errors as Record<string, string>).filter(Boolean);
    const totalLampiran = berkas.length + berkas_asesmen.length + dokumentasi.length;
    const labelMataPencaharian = permohonan.mata_pencaharian
        ? permohonan.mata_pencaharian === 'Lainnya' && permohonan.mata_pencaharian_lainnya
            ? `Lainnya (${permohonan.mata_pencaharian_lainnya})`
            : permohonan.mata_pencaharian
        : '-';

    const punyaPeran = (daftar: string[]) => daftar.some((p) => peran_user.includes(p));
    const selesai = permohonan.status_kode === 'dicairkan' || permohonan.status_kode === 'diterima_mustahik' || permohonan.status_kode === 'ditolak';
    const adalahStafPendisPendag = punyaPeran(['staf_pendistribusian', 'staf_pendayagunaan', 'kabag_pendis_pendag', 'admin']);
    const adalahBagianKeuangan = Boolean(bisa_kelola_keuangan || punyaPeran(['keuangan', 'kabag_pkp', 'admin']));

    const bolehProsesLangkahSekarang = React.useMemo(() => {
        if (selesai) return false;
        if (peran_user.includes('admin')) return true;
        return matchPeranTahap(permohonan.status_kode, permohonan.waka_tujuan_peran, peran_user);
    }, [selesai, permohonan.status_kode, permohonan.waka_tujuan_peran, peran_user]);

    function matchPeranTahap(statusKode: string, wakaTujuan: string, peran: string[]): boolean {
        if (statusKode === 'revisi_pelayanan') return peran.includes('pelayanan_mustahik');
        if (statusKode === 'diajukan') return peran.includes('kabag_pendis_pendag');
        if (statusKode === 'asesmen') return ['staf_pendistribusian', 'staf_pendayagunaan', 'kabag_pendis_pendag'].some((r) => peran.includes(r));
        if (statusKode === 'disposisi_waka') return peran.includes(wakaTujuan || 'waka_2');
        if (statusKode === 'acc_ketua') return peran.includes('ketua');
        if (statusKode === 'proses_staf') {
            return ['staf_pendistribusian', 'staf_pendayagunaan', 'kabag_pendis_pendag', 'keuangan', 'kabag_pkp'].some((r) =>
                peran.includes(r),
            );
        }
        if (statusKode === 'dana_tersedia') return peran.includes('pelayanan_mustahik');
        return false;
    }

    const bukaDialogRollback = () => {
        formRollback.setData({
            status_tujuan: opsi_rollback.length > 0 ? opsi_rollback[opsi_rollback.length - 1].status_kode : '',
            alasan_rollback: '',
        });
        formRollback.clearErrors();
        setDialogRollback(true);
    };

    const kirimRollback = (e: React.FormEvent) => {
        e.preventDefault();
        formRollback.post(route('distribusi.permohonan.rollback', permohonan.id), {
            preserveScroll: true,
            onSuccess: () => setDialogRollback(false),
        });
    };

    const targetRollbackDipilih = opsi_rollback.find((o) => o.status_kode === formRollback.data.status_tujuan);

    const kirimLangkah = (e: React.FormEvent, aksi = 'teruskan') => {
        e.preventDefault();
        formLangkah.transform((data) => ({
            ...data,
            aksi,
            sumber_dana_id: data.sumber_dana_id || null,
            kegiatan_id: data.kegiatan_id || null,
            asnaf_id: wajibAsnaf ? data.asnaf_id || null : null,
            nominal_usulan: data.nominal_usulan > 0 ? data.nominal_usulan : null,
            nominal_disetujui: data.nominal_disetujui && data.nominal_disetujui > 0 ? data.nominal_disetujui : null,
            nominal_realisasi: data.nominal_realisasi > 0 ? data.nominal_realisasi : null,
        }));
        formLangkah.post(route('distribusi.permohonan.proses-langkah', permohonan.id), {
            forceFormData: true,
            preserveScroll: true,
        });
    };

    const kirimTolak = (e: React.FormEvent) => {
        e.preventDefault();
        formTolak.post(route('distribusi.permohonan.tolak', permohonan.id), {
            preserveScroll: true,
            onSuccess: () => setDialogTolak(false),
        });
    };

    const kirimAjukanTambahan = (e: React.FormEvent) => {
        e.preventDefault();
        formAjukanTambahan.post(route('distribusi.permohonan.tambahan-dana.ajukan', permohonan.id), {
            forceFormData: true,
            preserveScroll: true,
            onSuccess: () => {
                setDialogAjukanTambahan(false);
                formAjukanTambahan.reset();
            },
        });
    };

    const kirimProsesTambahanKetua = (keputusan: 'setujui' | 'tolak') => {
        if (!tambahanAktif) return;
        formProsesTambahanKetua.transform((d) => ({
            ...d,
            keputusan,
            nominal_disetujui: keputusan === 'setujui' ? d.nominal_disetujui : null,
        }));
        formProsesTambahanKetua.post(route('distribusi.permohonan.tambahan-dana.proses-ketua', [permohonan.id, tambahanAktif.id]), {
            preserveScroll: true,
        });
    };

    const kirimBatalTambahan = (e: React.FormEvent) => {
        e.preventDefault();
        if (!tambahanAktif) return;
        formBatalTambahan.post(route('distribusi.permohonan.tambahan-dana.batalkan', [permohonan.id, tambahanAktif.id]), {
            preserveScroll: true,
            onSuccess: () => {
                setDialogBatalTambahan(false);
                formBatalTambahan.reset();
            },
        });
    };

    const adaPengeluaranFinal = pengeluaran_kas_list.length > 0;
    const sisaDanaPratinjau = adaPengeluaranFinal ? Math.max(0, total_dana_diserahkan - (formLangkah.data.nominal_realisasi || 0)) : 0;
    const melebihiDanaDiserahkan = adaPengeluaranFinal && (formLangkah.data.nominal_realisasi || 0) > total_dana_diserahkan;
    const totalTambahanAcc = React.useMemo(
        () =>
            tambahan_dana_list
                .filter((t) => t.status === 'menunggu_keuangan' || t.status === 'dicairkan')
                .reduce((acc, t) => acc + (t.nominal_disetujui ?? t.nominal_usulan), 0),
        [tambahan_dana_list],
    );

    const salinKodeLacak = async () => {
        const urlPublik = `${window.location.origin}/publik/lacak-permohonan?kode_tracking=${encodeURIComponent(permohonan.kode_tracking)}`;
        try {
            await navigator.clipboard.writeText(`${permohonan.kode_tracking} (${urlPublik})`);
            toast.success(`Kode pelacakan ${permohonan.kode_tracking} disalin.`);
        } catch {
            toast.info(`Kode pelacakan: ${permohonan.kode_tracking}`);
        }
    };

    return (
        <AppLayout breadcrumbs={breadcrumbs}>
            <Head title={`Permohonan ${permohonan.nomor}`} />

            <div className="mx-auto flex w-full max-w-[1440px] flex-1 flex-col gap-5 p-4 sm:p-6">
                <PageHeader
                    title={`Permohonan ${permohonan.nomor}`}
                    description={`Kode Pelacakan: ${permohonan.kode_tracking} · ${permohonan.status_label}`}
                    breadcrumbs={breadcrumbs}
                    actions={
                        <div className="flex flex-wrap gap-2">
                            <Button asChild variant="outline" className="h-9 gap-1.5">
                                <a href={route('distribusi.permohonan.tanda-terima', permohonan.id)} target="_blank" rel="noreferrer">
                                    <QrCode className="h-4 w-4" aria-hidden="true" />
                                    <span>Bukti Kode Pelacakan</span>
                                </a>
                            </Button>
                            <Button asChild variant="outline" className="h-9 gap-1.5">
                                <a href={route('distribusi.permohonan.lembar-disposisi', permohonan.id)} target="_blank" rel="noreferrer">
                                    <Printer className="h-4 w-4" aria-hidden="true" />
                                    <span>Lembar Disposisi PDF</span>
                                </a>
                            </Button>
                            {bisa_ubah_detail && permohonan.status_kode !== 'revisi_pelayanan' && (
                                <Button asChild variant="outline" className="h-9 gap-1.5">
                                    <Link href={route('distribusi.permohonan.edit', permohonan.id)}>
                                        <Pencil className="h-4 w-4" aria-hidden="true" />
                                        <span>Ubah Data</span>
                                    </Link>
                                </Button>
                            )}
                            {bisa_rollback && opsi_rollback.length > 0 && !terkunci_pengeluaran_kas && (
                                <Button type="button" variant="outline" className="h-9 gap-1.5" onClick={bukaDialogRollback}>
                                    <RotateCcw className="h-4 w-4" aria-hidden="true" />
                                    <span>Kembalikan Tahap</span>
                                </Button>
                            )}
                            {!selesai &&
                                !terkunci_pengeluaran_kas &&
                                punyaPeran(['ketua', 'waka_1', 'waka_2', 'waka_3', 'waka_4', 'kabag_pendis_pendag', 'pelayanan_mustahik', 'admin']) && (
                                    <Button type="button" variant="destructive" className="h-9 gap-1.5" onClick={() => setDialogTolak(true)}>
                                        <Ban className="h-4 w-4" aria-hidden="true" />
                                        <span>Tidak Setujui</span>
                                    </Button>
                                )}
                        </div>
                    }
                />

                {/* Stepper 7 Tahap Disposisi */}
                <section className="bg-card border-border rounded-2xl border p-4">
                    <ol className="grid grid-cols-2 gap-2 sm:grid-cols-4 lg:grid-cols-7">
                        {DAFTAR_LANGKAH_7.map((judul, idx) => {
                            const nomor = idx + 1;
                            const aktif = !selesai && permohonan.langkah_sekarang === nomor;
                            const sudah = permohonan.status_kode === 'dicairkan' || permohonan.status_kode === 'diterima_mustahik' || permohonan.langkah_sekarang > nomor;
                            return (
                                <li
                                    key={judul}
                                    className={`rounded-xl border px-2.5 py-2 text-xs ${
                                        aktif
                                            ? 'border-primary bg-primary-soft text-primary font-semibold'
                                            : sudah
                                              ? 'border-success/30 bg-success-soft text-success font-medium'
                                              : 'border-border bg-surface-subtle text-muted-foreground'
                                    }`}
                                >
                                    {judul}
                                </li>
                            );
                        })}
                    </ol>
                </section>

                <div className="grid gap-6 lg:grid-cols-12 lg:items-start">
                    <section className="bg-card border-border space-y-5 rounded-2xl border p-5 sm:p-6 lg:col-span-7">
                        <div className="flex flex-wrap items-center justify-between gap-2">
                            <h2 className="text-foreground text-base font-semibold">Rincian Permohonan &amp; Penerima Manfaat</h2>
                            <StatusBadge status={permohonan.status_kode} label={permohonan.status_label} />
                        </div>

                        {/* Strip Ringkasan Nominal */}
                        <div className="grid gap-3 sm:grid-cols-3">
                            <div className="border-border bg-surface-subtle/60 rounded-xl border p-3.5">
                                <p className="text-muted-foreground text-xs">Nominal Pengajuan</p>
                                <p className="text-foreground mt-1 text-sm font-semibold tabular-nums">
                                    {permohonan.nominal_diajukan ? formatRupiah(permohonan.nominal_diajukan) : 'Tidak dicantumkan'}
                                </p>
                            </div>
                            <div className="border-border bg-surface-subtle/60 rounded-xl border p-3.5">
                                <p className="text-muted-foreground text-xs">ACC Ketua</p>
                                <p className="text-foreground mt-1 text-sm font-semibold tabular-nums">
                                    {permohonan.nominal_disetujui ? formatRupiah(permohonan.nominal_disetujui) : 'Menunggu ACC'}
                                </p>
                                {permohonan.nominal_disetujui_awal && totalTambahanAcc > 0 && (
                                    <p className="text-muted-foreground mt-0.5 text-[11px] tabular-nums">
                                        Awal {formatRupiah(permohonan.nominal_disetujui_awal)} + Tambahan {formatRupiah(totalTambahanAcc)}
                                    </p>
                                )}
                                {total_dana_diserahkan > 0 && (
                                    <p className="text-muted-foreground mt-0.5 text-[11px] tabular-nums">
                                        Diserahkan Keuangan: {formatRupiah(total_dana_diserahkan)}
                                    </p>
                                )}
                            </div>
                            <div className="border-border bg-surface-subtle/60 rounded-xl border p-3.5">
                                <p className="text-muted-foreground text-xs">Realisasi Cair</p>
                                <p
                                    className={`mt-1 text-sm font-semibold tabular-nums ${
                                        permohonan.nominal_realisasi ? 'text-success' : 'text-muted-foreground'
                                    }`}
                                >
                                    {permohonan.nominal_realisasi ? formatRupiah(permohonan.nominal_realisasi) : 'Belum dicairkan'}
                                </p>
                                {permohonan.tanggal_realisasi && (
                                    <p className="text-muted-foreground mt-0.5 text-[11px]">
                                        Cair {permohonan.tanggal_realisasi} · {permohonan.penerima_bantuan_nama} ({permohonan.penerima_bantuan_hubungan})
                                    </p>
                                )}
                                {(permohonan.sisa_dana_nominal ?? 0) > 0 && (
                                    <p
                                        className={`mt-0.5 text-[11px] font-medium tabular-nums ${
                                            permohonan.sisa_dana_status === 'selesai' ? 'text-success' : 'text-warning'
                                        }`}
                                    >
                                        Sisa dana: {formatRupiah(permohonan.sisa_dana_nominal ?? 0)} (
                                        {permohonan.sisa_dana_status === 'selesai' ? 'Sudah Dikembalikan' : 'Menunggu Pengembalian'})
                                    </p>
                                )}
                            </div>
                        </div>

                        {/* Sub-blok 1: Identitas & Registrasi */}
                        <div className="space-y-3">
                            <h3 className="text-muted-foreground text-xs font-semibold tracking-wide uppercase">
                                Identitas &amp; Registrasi
                            </h3>
                            <dl className="grid gap-x-6 gap-y-3.5 text-sm sm:grid-cols-2">
                                <div>
                                    <dt className="text-muted-foreground text-xs">Tanggal Register</dt>
                                    <dd className="text-foreground mt-0.5 font-medium tabular-nums">{permohonan.tanggal ?? '-'}</dd>
                                </div>
                                <div>
                                    <dt className="text-muted-foreground text-xs">Tanggal Permohonan</dt>
                                    <dd className="text-foreground mt-0.5 font-medium tabular-nums">{permohonan.tanggal_permohonan ?? '-'}</dd>
                                </div>
                                <div>
                                    <dt className="text-muted-foreground text-xs">
                                        Pemohon (
                                        {permohonan.jenis_pemohon === 'lembaga'
                                            ? 'Lembaga'
                                            : permohonan.jenis_pemohon === 'kegiatan_baznas'
                                              ? 'Kegiatan BAZNAS'
                                              : 'Perorangan'}
                                        )
                                    </dt>
                                    <dd className="text-foreground mt-0.5 font-medium">
                                        {permohonan.jenis_pemohon === 'kegiatan_baznas'
                                            ? (permohonan.pemohon_user_nama ?? permohonan.pemohon_nama ?? '-')
                                            : (permohonan.pemohon_nama ?? permohonan.mustahik ?? '-')}
                                        {permohonan.pemohon_hubungan ? ` (${permohonan.pemohon_hubungan})` : ''}
                                    </dd>
                                    {permohonan.jenis_pemohon !== 'kegiatan_baznas' && (
                                        <>
                                            <dd className="text-muted-foreground text-xs">
                                                {permohonan.pemohon_telepon ?? permohonan.mustahik_telepon ?? '-'}
                                            </dd>
                                            {(permohonan.pemohon_alamat || permohonan.pemohon_wilayah) && (
                                                <dd className="text-muted-foreground mt-0.5 text-xs">
                                                    {[permohonan.pemohon_alamat, permohonan.pemohon_wilayah].filter(Boolean).join(' · ')}
                                                </dd>
                                            )}
                                            {permohonan.jenis_pemohon === 'lembaga' && permohonan.pemohon_penanggung_jawab && (
                                                <dd className="text-muted-foreground mt-0.5 text-xs">
                                                    Ketua / PJ: {permohonan.pemohon_penanggung_jawab}
                                                    {permohonan.pemohon_nik_pj_masked ? ` (${permohonan.pemohon_nik_pj_masked})` : ''}
                                                </dd>
                                            )}
                                        </>
                                    )}
                                </div>
                                <div>
                                    <dt className="text-muted-foreground text-xs">
                                        Penerima Manfaat ({permohonan.jumlah_pm}{' '}
                                        {permohonan.mustahik_jenis === 'lembaga' ? 'penerima / lembaga' : 'orang'})
                                    </dt>
                                    <dd className="text-foreground mt-0.5 font-medium">
                                        <Link href={route('distribusi.mustahik.show', permohonan.mustahik_id)} className="text-primary hover:underline">
                                            {permohonan.mustahik ?? '-'}
                                        </Link>
                                        {permohonan.jumlah_pm > 1 && ` + ${permohonan.jumlah_pm - 1} lainnya`}
                                    </dd>
                                    <dd className="text-muted-foreground text-xs">{permohonan.mustahik_wilayah || '-'}</dd>
                                    {permohonan.mustahik_alamat_domisili && (
                                        <dd className="text-muted-foreground mt-0.5 text-xs">
                                            Domisili: {permohonan.mustahik_alamat_domisili}
                                        </dd>
                                    )}
                                    {permohonan.mustahik_alamat_usaha && (
                                        <dd className="text-muted-foreground mt-0.5 text-xs">Usaha: {permohonan.mustahik_alamat_usaha}</dd>
                                    )}
                                    {permohonan.mustahik_jenis === 'lembaga' && permohonan.mustahik_penanggung_jawab && (
                                        <dd className="text-muted-foreground mt-0.5 text-xs">
                                            Ketua / PJ: {permohonan.mustahik_penanggung_jawab}
                                            {permohonan.mustahik_nik_pj_masked ? ` (${permohonan.mustahik_nik_pj_masked})` : ''}
                                        </dd>
                                    )}
                                </div>
                                <div>
                                    <dt className="text-muted-foreground text-xs">Mata Pencaharian</dt>
                                    <dd className="text-foreground mt-0.5 font-medium">{labelMataPencaharian}</dd>
                                </div>
                                <div>
                                    <dt className="text-muted-foreground text-xs">Rekomendasi</dt>
                                    <dd className="text-foreground mt-0.5 font-medium">{permohonan.rekomendasi || '-'}</dd>
                                </div>
                            </dl>
                        </div>

                        {/* Sub-blok 2: Program, Pendanaan & Perihal */}
                        <div className="border-border space-y-3 border-t pt-4">
                            <h3 className="text-muted-foreground text-xs font-semibold tracking-wide uppercase">
                                Program, Pendanaan &amp; Perihal
                            </h3>
                            <dl className="grid gap-x-6 gap-y-3.5 text-sm sm:grid-cols-2">
                                <div>
                                    <dt className="text-muted-foreground text-xs">Program &amp; Kegiatan</dt>
                                    <dd className="text-foreground mt-0.5 font-medium">{permohonan.program ?? '-'}</dd>
                                    <dd className="text-muted-foreground text-xs">{permohonan.kegiatan ?? 'Belum ada kegiatan spesifik'}</dd>
                                </div>
                                <div>
                                    <dt className="text-muted-foreground text-xs">Sumber Dana &amp; Asnaf</dt>
                                    <dd className="text-foreground mt-0.5 font-medium">
                                        {permohonan.sumber_dana ?? permohonan.jenis_dana ?? 'Belum ditentukan Kepala Bagian'}
                                        {permohonan.via_upz && (
                                            <span className="bg-primary-soft text-primary ml-1.5 inline-block rounded px-1.5 py-0.5 text-[11px] font-medium">
                                                Via UPZ
                                            </span>
                                        )}
                                    </dd>
                                    <dd className="text-muted-foreground text-xs">{permohonan.asnaf ?? 'Non-Zakat / Tanpa Asnaf'}</dd>
                                </div>
                                <div className="sm:col-span-2">
                                    <dt className="text-muted-foreground text-xs">Perihal</dt>
                                    <dd className="text-foreground mt-0.5 font-medium">{permohonan.perihal ?? '-'}</dd>
                                </div>
                                {permohonan.uraian && (
                                    <div className="sm:col-span-2">
                                        <dt className="text-muted-foreground text-xs">Keterangan Tambahan</dt>
                                        <dd className="text-muted-foreground mt-0.5 whitespace-pre-line">{permohonan.uraian}</dd>
                                    </div>
                                )}
                            </dl>

                            {permohonan.catatan_asesmen && (
                                <div className="border-border bg-surface-subtle/60 rounded-xl border p-3.5 text-sm">
                                    <p className="text-muted-foreground text-xs font-medium">Hasil Asesmen Lapangan</p>
                                    <p className="text-foreground mt-1 whitespace-pre-line">{permohonan.catatan_asesmen}</p>
                                </div>
                            )}

                            {permohonan.alasan_tolak && (
                                <div className="border-destructive/30 bg-destructive-soft text-destructive rounded-xl border p-3.5 text-sm">
                                    <p className="text-xs font-semibold">Alasan Tidak Disetujui</p>
                                    <p className="mt-1 font-medium">{permohonan.alasan_tolak}</p>
                                </div>
                            )}
                        </div>

                        {/* Daftar Multi Penerima Manfaat */}
                        {penerima_manfaat_list.length > 0 && (
                            <div className="border-border space-y-2 border-t pt-3">
                                <p className="text-foreground text-xs font-semibold">
                                    Daftar Penerima Manfaat Terlampir ({penerima_manfaat_list.length} orang)
                                </p>
                                <div className="border-border max-h-48 overflow-y-auto rounded-xl border">
                                    <table className="w-full text-left text-xs">
                                        <thead className="bg-surface-subtle text-muted-foreground border-b">
                                            <tr>
                                                <th className="px-3 py-2 font-medium">Nama &amp; Jenis</th>
                                                <th className="px-3 py-2 font-medium">NIK / PJ</th>
                                                <th className="px-3 py-2 font-medium">Wilayah</th>
                                                <th className="px-3 py-2 font-medium">Alamat &amp; Domisili / Usaha</th>
                                            </tr>
                                        </thead>
                                        <tbody className="divide-border divide-y">
                                            {penerima_manfaat_list.map((pm) => (
                                                <tr key={pm.id}>
                                                    <td className="px-3 py-2 font-medium">
                                                        <Link href={route('distribusi.mustahik.show', pm.mustahik_id)} className="text-primary hover:underline">
                                                            {pm.nama}
                                                        </Link>
                                                        <p className="text-muted-foreground text-[11px] font-normal">
                                                            {pm.jenis === 'lembaga' ? 'Lembaga' : 'Perorangan'}
                                                        </p>
                                                    </td>
                                                    <td className="px-3 py-2 tabular-nums">
                                                        <p>{pm.nik_masked ?? '-'}</p>
                                                        {pm.jenis === 'lembaga' && pm.penanggung_jawab && (
                                                            <p className="text-muted-foreground text-[11px]">
                                                                PJ: {pm.penanggung_jawab}
                                                                {pm.nik_pj_masked ? ` (${pm.nik_pj_masked})` : ''}
                                                            </p>
                                                        )}
                                                    </td>
                                                    <td className="px-3 py-2">
                                                        {[pm.desa, pm.kecamatan].filter(Boolean).join(', ') || '-'}
                                                    </td>
                                                    <td className="px-3 py-2">
                                                        <p>{pm.alamat ?? '-'}</p>
                                                        {pm.alamat_domisili && (
                                                            <p className="text-muted-foreground text-[11px]">Domisili: {pm.alamat_domisili}</p>
                                                        )}
                                                        {pm.alamat_usaha && (
                                                            <p className="text-muted-foreground text-[11px]">Usaha: {pm.alamat_usaha}</p>
                                                        )}
                                                    </td>
                                                </tr>
                                            ))}
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        )}

                        {/* Riwayat Bantuan Penerima Manfaat Utama */}
                        {riwayat_penerima_utama && riwayat_penerima_utama.jumlah_riwayat > 1 && (
                            <div className="border-warning/30 bg-warning-soft text-warning flex items-start gap-2 rounded-xl border p-3 text-xs">
                                <History className="mt-0.5 h-4 w-4 shrink-0" aria-hidden="true" />
                                <div>
                                    <p className="font-semibold">
                                        Penerima manfaat utama tercatat dalam {riwayat_penerima_utama.jumlah_riwayat} riwayat pengajuan (total cair{' '}
                                        {formatRupiah(riwayat_penerima_utama.total_nominal)}).
                                    </p>
                                </div>
                            </div>
                        )}

                        <div className="border-border bg-surface-subtle flex flex-wrap items-center justify-between gap-2 rounded-xl border p-3 text-xs">
                            <div>
                                <p className="text-foreground font-semibold">Kode Pelacakan Publik: {permohonan.kode_tracking}</p>
                                <p className="text-muted-foreground">Pemohon dapat memantau status di portal publik memakai kode pelacakan dan 4 digit akhir nomor telepon.</p>
                            </div>
                            <div className="flex flex-wrap gap-2">
                                <Button type="button" variant="outline" size="sm" className="h-8 gap-1" onClick={salinKodeLacak}>
                                    <Copy className="h-3.5 w-3.5" aria-hidden="true" />
                                    <span>Salin Kode</span>
                                </Button>
                                <Button asChild variant="outline" size="sm" className="h-8 gap-1">
                                    <a
                                        href={route('publik.lacak-permohonan', { kode_tracking: permohonan.kode_tracking })}
                                        target="_blank"
                                        rel="noreferrer"
                                    >
                                        <ExternalLink className="h-3.5 w-3.5" aria-hidden="true" />
                                        <span>Portal Publik</span>
                                    </a>
                                </Button>
                            </div>
                        </div>

                        {penyaluran && (
                            <div className="border-success/30 bg-success-soft text-success flex items-center justify-between rounded-xl border p-3 text-xs">
                                <span>
                                    Tercatat di penyaluran otomatis: <strong>{penyaluran.nomor ?? 'Draf'}</strong> ({penyaluran.status})
                                </span>
                                <Link href={route('distribusi.berita-acara.index')} className="font-semibold underline">
                                    Berita Acara Harian
                                </Link>
                            </div>
                        )}

                        {pengeluaran_kas_list.length > 0 && (
                            <div className="border-border space-y-2 border-t pt-4">
                                <p className="text-foreground text-xs font-semibold">
                                    Rincian Penyerahan Dana Keuangan ({pengeluaran_kas_list.length} transaksi)
                                </p>
                                <div className="divide-border border-border divide-y rounded-xl border text-xs">
                                    {pengeluaran_kas_list.map((pk) => (
                                        <div key={pk.id} className="flex flex-wrap items-center justify-between gap-2 px-3.5 py-2.5">
                                            <div>
                                                <p className="text-foreground font-medium">
                                                    <span className="font-mono">{pk.nomor ?? `#${pk.id}`}</span>
                                                    {pk.adalah_tambahan ? ` (Tambahan Dana Adendum ke-${pk.urutan_tambahan})` : ' (Dana Awal)'}
                                                </p>
                                                <p className="text-muted-foreground">
                                                    {pk.tanggal ?? '-'} · Penerima: {pk.penerima}
                                                </p>
                                            </div>
                                            <div className="flex items-center gap-2">
                                                <span className="text-foreground font-semibold tabular-nums">{formatRupiah(pk.jumlah)}</span>
                                                {bisa_lihat_keuangan && (
                                                    <Link href={`/pkp/keuangan/pengeluaran/${pk.id}`} className="text-primary font-medium hover:underline">
                                                        Detail
                                                    </Link>
                                                )}
                                            </div>
                                        </div>
                                    ))}
                                </div>
                            </div>
                        )}

                        {tambahan_dana_list.length > 0 && (
                            <div className="border-border space-y-2 border-t pt-4">
                                <p className="text-foreground text-xs font-semibold">Riwayat Pengajuan Tambahan Dana (Adendum)</p>
                                <div className="divide-border border-border divide-y rounded-xl border text-xs">
                                    {tambahan_dana_list.map((td) => (
                                        <div key={td.id} className="space-y-1 px-3.5 py-2.5">
                                            <div className="flex flex-wrap items-center justify-between gap-2">
                                                <span className="text-foreground font-semibold">
                                                    Adendum ke-{td.urutan} · Diajukan {formatRupiah(td.nominal_usulan)}
                                                    {td.nominal_disetujui !== null && td.nominal_disetujui !== td.nominal_usulan
                                                        ? ` (ACC ${formatRupiah(td.nominal_disetujui)})`
                                                        : ''}
                                                </span>
                                                <StatusBadge
                                                    status={td.status}
                                                    variant={td.status === 'menunggu_acc_ketua' || td.status === 'menunggu_keuangan' ? 'warning' : undefined}
                                                    label={td.status_label}
                                                />
                                            </div>
                                            <p className="text-muted-foreground">
                                                Oleh {td.diajukan_oleh} ({td.diajukan_at ?? '-'}) · Alasan: {td.alasan}
                                            </p>
                                            {td.catatan_ketua && (
                                                <p className="text-muted-foreground">Catatan Ketua: {td.catatan_ketua}</p>
                                            )}
                                            {td.alasan_batal && (
                                                <p className="text-destructive">Alasan pembatalan: {td.alasan_batal}</p>
                                            )}
                                            {td.berkas_pendukung && (
                                                <a
                                                    href={td.berkas_pendukung.url_unduh}
                                                    className="text-primary inline-flex items-center gap-1 font-medium hover:underline"
                                                >
                                                    <FileDown className="h-3.5 w-3.5" aria-hidden="true" />
                                                    <span>Unduh {td.berkas_pendukung.nama}</span>
                                                </a>
                                            )}
                                        </div>
                                    ))}
                                </div>
                            </div>
                        )}
                    </section>

                    {/* Panel Aksi Kontekstual per Tahap */}
                    <section className="bg-card border-border space-y-4 rounded-2xl border p-5 sm:p-6 lg:col-span-5 lg:sticky lg:top-20">
                        <h2 className="text-foreground text-base font-semibold">Tindak Lanjut Tahap {permohonan.langkah_sekarang}</h2>

                        {selesai ? (
                            <div className="space-y-4">
                                <EmptyState
                                    title="Alur Disposisi Selesai"
                                    description={
                                        permohonan.status_kode === 'ditolak'
                                            ? bisa_rollback
                                                ? 'Permohonan ini berstatus tidak disetujui. Anda masih dapat membukanya kembali ke tahap sebelumnya lewat tombol Kembalikan Tahap di kanan atas.'
                                                : 'Permohonan sudah ditutup dengan status tidak disetujui.'
                                            : 'Bantuan sudah dicairkan dan masuk ke rekap realisasi.'
                                    }
                                />

                                {(permohonan.status_kode === 'dicairkan' || permohonan.status_kode === 'diterima_mustahik') &&
                                    (permohonan.sisa_dana_nominal ?? 0) > 0 && (
                                        <div
                                            className={`space-y-2.5 rounded-xl border p-4 text-xs ${
                                                permohonan.sisa_dana_status === 'selesai'
                                                    ? 'border-success/30 bg-success-soft text-success'
                                                    : 'border-warning/40 bg-warning-soft text-warning'
                                            }`}
                                        >
                                            <div className="flex flex-wrap items-center justify-between gap-2">
                                                <span className="font-semibold">Penyelesaian Sisa Dana Bantuan</span>
                                                <StatusBadge
                                                    status={permohonan.sisa_dana_status === 'selesai' ? 'final' : 'warning'}
                                                    label={permohonan.sisa_dana_status === 'selesai' ? 'Sudah Dikembalikan' : 'Menunggu Pengembalian'}
                                                />
                                            </div>
                                            <p className="font-semibold tabular-nums">
                                                Nominal Sisa Dana: {formatRupiah(permohonan.sisa_dana_nominal ?? 0)}
                                            </p>
                                            {permohonan.sisa_dana_status === 'menunggu_pengembalian' ? (
                                                <>
                                                    <p>
                                                        Realisasi lebih kecil dari dana yang diserahkan Keuangan. Serahkan uang sisa secara tunai ke Bagian Keuangan.
                                                    </p>
                                                    {(adalahBagianKeuangan || bisa_lihat_keuangan) && (
                                                        <Button asChild size="sm" className="h-9 w-full gap-1.5">
                                                            <Link href="/pkp/keuangan/pengeluaran?tab=pengembalian">
                                                                <Wallet className="h-4 w-4" aria-hidden="true" />
                                                                <span>
                                                                    {adalahBagianKeuangan ? 'Catat Pengembalian Sisa di Keuangan' : 'Pantau Antrean Pengembalian'}
                                                                </span>
                                                            </Link>
                                                        </Button>
                                                    )}
                                                </>
                                            ) : (
                                                pengembalian_sisa && (
                                                    <div className="space-y-1.5">
                                                        <p>
                                                            Nomor Tanda Terima: <span className="font-mono font-semibold">{pengembalian_sisa.nomor ?? '-'}</span> ·{' '}
                                                            {pengembalian_sisa.tanggal ?? '-'}
                                                        </p>
                                                        <p>
                                                            Penyetor: {pengembalian_sisa.penyetor} · Diterima oleh {pengembalian_sisa.diterima_oleh}
                                                        </p>
                                                        {bisa_lihat_keuangan && (
                                                            <Button asChild variant="outline" size="sm" className="h-9 w-full gap-1.5">
                                                                <a href={pengembalian_sisa.url_tanda_terima} target="_blank" rel="noreferrer">
                                                                    <Printer className="h-4 w-4" aria-hidden="true" />
                                                                    <span>Cetak Tanda Terima Pengembalian (PDF)</span>
                                                                </a>
                                                            </Button>
                                                        )}
                                                    </div>
                                                )
                                            )}
                                        </div>
                                    )}
                            </div>
                        ) : (
                            <>
                                {permohonan.status_kode === 'dana_tersedia' && (tambahanAktif || bisa_ajukan_tambahan_dana) && (
                                    <div className="border-border bg-surface-subtle/60 space-y-3 rounded-xl border p-4 text-xs">
                                        <div className="flex flex-wrap items-center justify-between gap-2">
                                            <div>
                                                <p className="text-foreground font-semibold">Tambahan Dana (Adendum)</p>
                                                <p className="text-muted-foreground mt-0.5">
                                                    Gunakan jika kebutuhan bantuan di lapangan melebihi dana yang sudah diserahkan Keuangan.
                                                </p>
                                            </div>
                                            {tambahanAktif && (
                                                <StatusBadge
                                                    status={tambahanAktif.status}
                                                    variant={
                                                        tambahanAktif.status === 'menunggu_acc_ketua' || tambahanAktif.status === 'menunggu_keuangan'
                                                            ? 'warning'
                                                            : undefined
                                                    }
                                                    label={tambahanAktif.status_label}
                                                />
                                            )}
                                        </div>

                                        {!tambahanAktif && bisa_ajukan_tambahan_dana && (
                                            <Button
                                                type="button"
                                                variant="outline"
                                                className="h-9 w-full gap-1.5"
                                                onClick={() => {
                                                    formAjukanTambahan.reset();
                                                    formAjukanTambahan.clearErrors();
                                                    setDialogAjukanTambahan(true);
                                                }}
                                            >
                                                <PlusCircle className="h-4 w-4" aria-hidden="true" />
                                                <span>Ajukan Tambahan Dana</span>
                                            </Button>
                                        )}

                                        {tambahanAktif && (
                                            <div className="border-border bg-card space-y-2.5 rounded-xl border p-3">
                                                <div className="flex flex-wrap items-center justify-between gap-2">
                                                    <span className="text-foreground font-semibold">Adendum ke-{tambahanAktif.urutan}</span>
                                                    <span className="text-foreground font-semibold tabular-nums">
                                                        {formatRupiah(tambahanAktif.nominal_disetujui ?? tambahanAktif.nominal_usulan)}
                                                    </span>
                                                </div>
                                                <p className="text-muted-foreground">
                                                    Diajukan oleh {tambahanAktif.diajukan_oleh} ({tambahanAktif.diajukan_at ?? '-'})
                                                </p>
                                                <p className="text-foreground">Alasan: {tambahanAktif.alasan}</p>

                                                {tambahanAktif.berkas_pendukung && (
                                                    <a
                                                        href={tambahanAktif.berkas_pendukung.url_unduh}
                                                        className="text-primary inline-flex items-center gap-1 font-medium hover:underline"
                                                    >
                                                        <FileDown className="h-3.5 w-3.5" aria-hidden="true" />
                                                        <span>Unduh {tambahanAktif.berkas_pendukung.nama}</span>
                                                    </a>
                                                )}

                                                {bisa_proses_tambahan_ketua && (
                                                    <div className="border-border space-y-3 border-t pt-3">
                                                        <div className="space-y-1.5">
                                                            <Label htmlFor="td-ketua-nominal">Nominal ACC Tambahan Ketua</Label>
                                                            <InputRupiah
                                                                id="td-ketua-nominal"
                                                                value={formProsesTambahanKetua.data.nominal_disetujui}
                                                                onChange={(v) => formProsesTambahanKetua.setData('nominal_disetujui', v)}
                                                                error={formProsesTambahanKetua.errors.nominal_disetujui}
                                                            />
                                                        </div>
                                                        <div className="space-y-1.5">
                                                            <Label htmlFor="td-ketua-catatan">
                                                                {modeKetuaTolakTambahan ? 'Alasan Penolakan Ketua (Wajib)' : 'Catatan Ketua (Opsional)'}
                                                            </Label>
                                                            <Input
                                                                id="td-ketua-catatan"
                                                                value={formProsesTambahanKetua.data.catatan_ketua}
                                                                onChange={(e) => formProsesTambahanKetua.setData('catatan_ketua', e.target.value)}
                                                                placeholder={
                                                                    modeKetuaTolakTambahan
                                                                        ? 'Minimal 5 karakter...'
                                                                        : 'Arahan untuk Keuangan...'
                                                                }
                                                                className="h-9"
                                                            />
                                                            {formProsesTambahanKetua.errors.catatan_ketua && (
                                                                <p className="text-destructive text-xs font-medium">
                                                                    {formProsesTambahanKetua.errors.catatan_ketua}
                                                                </p>
                                                            )}
                                                            {(formProsesTambahanKetua.errors as Record<string, string | undefined>).maker_checker && (
                                                                <p className="text-destructive text-xs font-medium">
                                                                    {(formProsesTambahanKetua.errors as Record<string, string | undefined>).maker_checker}
                                                                </p>
                                                            )}
                                                        </div>

                                                        <div className="flex flex-wrap gap-2">
                                                            <Button
                                                                type="button"
                                                                size="sm"
                                                                className="h-9 flex-1 gap-1.5"
                                                                disabled={formProsesTambahanKetua.processing}
                                                                onClick={() => kirimProsesTambahanKetua('setujui')}
                                                            >
                                                                <CheckCircle2 className="h-4 w-4" aria-hidden="true" />
                                                                <span>ACC Tambahan Dana</span>
                                                            </Button>
                                                            {!modeKetuaTolakTambahan ? (
                                                                <Button
                                                                    type="button"
                                                                    variant="outline"
                                                                    size="sm"
                                                                    className="text-destructive border-destructive/30 hover:bg-destructive-soft h-9"
                                                                    onClick={() => setModeKetuaTolakTambahan(true)}
                                                                >
                                                                    Tolak
                                                                </Button>
                                                            ) : (
                                                                <Button
                                                                    type="button"
                                                                    variant="destructive"
                                                                    size="sm"
                                                                    className="h-9"
                                                                    disabled={formProsesTambahanKetua.processing}
                                                                    onClick={() => kirimProsesTambahanKetua('tolak')}
                                                                >
                                                                    Konfirmasi Tolak
                                                                </Button>
                                                            )}
                                                        </div>
                                                    </div>
                                                )}

                                                {tambahanAktif.status === 'menunggu_keuangan' && adalahBagianKeuangan && (
                                                    <div className="border-border border-t pt-2.5">
                                                        {tambahanAktif.pengeluaran_kas_aktif ? (
                                                            <Button asChild size="sm" variant="outline" className="h-9 w-full">
                                                                <Link href={`/pkp/keuangan/pengeluaran/${tambahanAktif.pengeluaran_kas_aktif.id}`}>
                                                                    Buka &amp; Finalkan Pengeluaran Kas Tambahan (
                                                                    {tambahanAktif.pengeluaran_kas_aktif.nomor ??
                                                                        `Draft #${tambahanAktif.pengeluaran_kas_aktif.id}`}
                                                                    )
                                                                </Link>
                                                            </Button>
                                                        ) : (
                                                            <Button asChild size="sm" className="h-9 w-full gap-1.5">
                                                                <Link
                                                                    href={`/pkp/keuangan/pengeluaran/buat?permohonan_id=${permohonan.id}&tambahan_dana_id=${tambahanAktif.id}`}
                                                                >
                                                                    <CheckCircle2 className="h-4 w-4" aria-hidden="true" />
                                                                    <span>Buat Pengeluaran Kas Tambahan</span>
                                                                </Link>
                                                            </Button>
                                                        )}
                                                    </div>
                                                )}

                                                {bisa_batal_tambahan_dana && (
                                                    <div className="border-border border-t pt-2.5">
                                                        <Button
                                                            type="button"
                                                            variant="outline"
                                                            size="sm"
                                                            className="text-destructive border-destructive/30 hover:bg-destructive-soft h-9 w-full"
                                                            onClick={() => {
                                                                formBatalTambahan.reset();
                                                                formBatalTambahan.clearErrors();
                                                                setDialogBatalTambahan(true);
                                                            }}
                                                        >
                                                            Batalkan Pengajuan Tambahan
                                                        </Button>
                                                    </div>
                                                )}
                                            </div>
                                        )}
                                    </div>
                                )}

                                {!bolehProsesLangkahSekarang ? (
                                    <div className="border-border bg-surface-subtle rounded-xl border p-4 text-xs">
                                        <p className="text-foreground font-semibold">Menunggu Tindak Lanjut Peran Berwenang</p>
                                        <p className="text-muted-foreground mt-1">
                                            Tahap ini ditangani oleh{' '}
                                            {permohonan.status_kode === 'revisi_pelayanan' && 'Pelayanan Mustahik (perbaikan data dan pengajuan ulang).'}
                                            {permohonan.status_kode === 'diajukan' && 'Kepala Bagian Pendistribusian & Pendayagunaan.'}
                                            {permohonan.status_kode === 'asesmen' && 'Staf Pendistribusian & Pendayagunaan (Asesmen).'}
                                            {permohonan.status_kode === 'disposisi_waka' && `${LABEL_WAKA[permohonan.waka_tujuan_peran] ?? 'Wakil Ketua'}.`}
                                            {permohonan.status_kode === 'acc_ketua' && 'Ketua BAZNAS.'}
                                            {permohonan.status_kode === 'proses_staf' && 'Staf Pendistribusian & Pendayagunaan.'}
                                            {permohonan.status_kode === 'dana_tersedia' && 'Pelayanan Mustahik.'}
                                        </p>
                                    </div>
                                ) : (
                            <form
                                onSubmit={(e) => {
                                    if (permohonan.status_kode === 'proses_staf') {
                                        if (adalahStafPendisPendag) {
                                            kirimLangkah(e, 'catat_permintaan');
                                        } else {
                                            e.preventDefault();
                                        }
                                        return;
                                    }
                                    kirimLangkah(e, 'teruskan');
                                }}
                                className="space-y-4"
                            >
                                {/* Tahap 1 (Revisi): Pelayanan Mustahik */}
                                {permohonan.status_kode === 'revisi_pelayanan' && (
                                    <div className="space-y-3">
                                        {catatan_rollback_terakhir && (
                                            <div className="border-warning/40 bg-warning-soft text-warning flex items-start gap-2 rounded-xl border p-3 text-xs">
                                                <AlertTriangle className="mt-0.5 h-4 w-4 shrink-0" aria-hidden="true" />
                                                <div>
                                                    <p className="font-semibold">Permohonan Dikembalikan untuk Revisi</p>
                                                    <p className="mt-0.5">{catatan_rollback_terakhir}</p>
                                                </div>
                                            </div>
                                        )}

                                        <div className="border-border bg-surface-subtle rounded-xl border p-3 text-xs">
                                            <p className="text-foreground font-medium">
                                                Silakan perbaiki data pemohon, daftar penerima manfaat, program, nominal, atau berkas lalu ajukan kembali ke Kepala Bagian.
                                            </p>
                                        </div>

                                        <Button asChild className="h-9 w-full gap-1.5">
                                            <Link href={route('distribusi.permohonan.edit', permohonan.id)}>
                                                <Pencil className="h-4 w-4" aria-hidden="true" />
                                                <span>Perbaiki Data Permohonan</span>
                                            </Link>
                                        </Button>

                                        <div className="border-border space-y-1.5 border-t pt-3">
                                            <Label htmlFor="rev-catatan">Catatan Tindak Lanjut (Bila Langsung Ajukan Ulang)</Label>
                                            <Input
                                                id="rev-catatan"
                                                value={formLangkah.data.catatan}
                                                onChange={(e) => formLangkah.setData('catatan', e.target.value)}
                                                placeholder="Contoh: Berkas fisik sudah dilengkapi di Pelayanan..."
                                                className="h-9"
                                            />
                                        </div>
                                    </div>
                                )}

                                {/* Tahap 2: Kepala Bagian */}
                                {permohonan.status_kode === 'diajukan' && (
                                    <>
                                        <div className="border-border bg-surface-subtle/60 space-y-3 rounded-xl border p-3.5">
                                            <div className="space-y-1.5">
                                                <Label htmlFor="k-sumber">Tentukan Sumber Dana (Acuan Saldo Dana)</Label>
                                                <Select
                                                    value={formLangkah.data.sumber_dana_id}
                                                    onValueChange={(v) =>
                                                        formLangkah.setData((prev) => ({
                                                            ...prev,
                                                            sumber_dana_id: v,
                                                            asnaf_id: '',
                                                        }))
                                                    }
                                                >
                                                    <SelectTrigger id="k-sumber" className="h-9">
                                                        <SelectValue placeholder="Pilih sumber dana..." />
                                                    </SelectTrigger>
                                                    <SelectContent>
                                                        {sumber_dana_list.map((s) => {
                                                            const nilaiSaldo = s.sisa_saldo ?? s.saldo_tersedia;
                                                            return (
                                                                <SelectItem key={s.id} value={String(s.id)}>
                                                                    {s.nama}
                                                                    {bisa_lihat_saldo_dana && nilaiSaldo !== null && nilaiSaldo !== undefined
                                                                        ? ` (Sisa Saldo: ${formatRupiah(nilaiSaldo)})`
                                                                        : ''}
                                                                </SelectItem>
                                                            );
                                                        })}
                                                    </SelectContent>
                                                </Select>
                                                {bisa_lihat_saldo_dana &&
                                                    sumberTerpilih &&
                                                    (sumberTerpilih.sisa_saldo ?? sumberTerpilih.saldo_tersedia) !== null &&
                                                    (sumberTerpilih.sisa_saldo ?? sumberTerpilih.saldo_tersedia) !== undefined && (
                                                        <p className="text-muted-foreground text-xs">
                                                            Sisa saldo {sumberTerpilih.nama}:{' '}
                                                            <strong
                                                                className={
                                                                    Number(sumberTerpilih.sisa_saldo ?? sumberTerpilih.saldo_tersedia) < 0
                                                                        ? 'text-destructive'
                                                                        : 'text-success'
                                                                }
                                                            >
                                                                {formatRupiah(Number(sumberTerpilih.sisa_saldo ?? sumberTerpilih.saldo_tersedia))}
                                                            </strong>
                                                        </p>
                                                    )}
                                            </div>

                                            {wajibAsnaf && (
                                                <div className="space-y-1.5">
                                                    <Label htmlFor="k-asnaf">Asnaf Penerima (Wajib untuk Zakat)</Label>
                                                    <Select
                                                        value={formLangkah.data.asnaf_id || 'kosong'}
                                                        onValueChange={(v) => formLangkah.setData('asnaf_id', v === 'kosong' ? '' : v)}
                                                    >
                                                        <SelectTrigger id="k-asnaf" className="h-9">
                                                            <SelectValue placeholder="Pilih asnaf..." />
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
                                                </div>
                                            )}

                                            <label htmlFor="k-via-upz" className="flex cursor-pointer items-center gap-2 pt-0.5 text-xs font-medium">
                                                <Checkbox
                                                    id="k-via-upz"
                                                    checked={formLangkah.data.via_upz}
                                                    onCheckedChange={(checked) => formLangkah.setData('via_upz', Boolean(checked))}
                                                />
                                                <span>Penyaluran Melalui UPZ (Via UPZ)</span>
                                            </label>
                                        </div>

                                        <div className="grid gap-3 sm:grid-cols-2">
                                            <div className="space-y-1.5">
                                                <Label htmlFor="k-program">Program</Label>
                                                <Select
                                                    value={formLangkah.data.program_id}
                                                    onValueChange={(v) =>
                                                        formLangkah.setData((prev) => ({
                                                            ...prev,
                                                            program_id: v,
                                                            kegiatan_id: '',
                                                        }))
                                                    }
                                                >
                                                    <SelectTrigger id="k-program" className="h-9">
                                                        <SelectValue />
                                                    </SelectTrigger>
                                                    <SelectContent>
                                                        {program_list.map((p) => (
                                                            <SelectItem key={p.id} value={String(p.id)}>
                                                                {p.nama}
                                                            </SelectItem>
                                                        ))}
                                                    </SelectContent>
                                                </Select>
                                            </div>
                                            <div className="space-y-1.5">
                                                <Label htmlFor="k-kegiatan">Kegiatan</Label>
                                                <Select
                                                    value={formLangkah.data.kegiatan_id || 'kosong'}
                                                    onValueChange={(v) => formLangkah.setData('kegiatan_id', v === 'kosong' ? '' : v)}
                                                >
                                                    <SelectTrigger id="k-kegiatan" className="h-9">
                                                        <SelectValue />
                                                    </SelectTrigger>
                                                    <SelectContent>
                                                        <SelectItem value="kosong">Belum dipilih</SelectItem>
                                                        {kegiatanTersedia.map((k) => (
                                                            <SelectItem key={k.id} value={String(k.id)}>
                                                                {k.nama}
                                                            </SelectItem>
                                                        ))}
                                                    </SelectContent>
                                                </Select>
                                            </div>
                                        </div>

                                        <div className="grid gap-3 sm:grid-cols-2">
                                            <div className="space-y-1.5">
                                                <Label htmlFor="k-staf-asesmen">Petugas Asesmen (Opsional)</Label>
                                                <Select
                                                    value={formLangkah.data.petugas_lapangan_id || 'semua'}
                                                    onValueChange={(v) => formLangkah.setData('petugas_lapangan_id', v === 'semua' ? '' : v)}
                                                >
                                                    <SelectTrigger id="k-staf-asesmen" className="h-9">
                                                        <SelectValue placeholder="Pilih staf asesmen" />
                                                    </SelectTrigger>
                                                    <SelectContent>
                                                        <SelectItem value="semua">Semua Staf Pendistribusian &amp; Pendayagunaan</SelectItem>
                                                        {staf_list.map((s) => (
                                                            <SelectItem key={s.id} value={String(s.id)}>
                                                                {s.name}
                                                            </SelectItem>
                                                        ))}
                                                    </SelectContent>
                                                </Select>
                                            </div>

                                            <div className="space-y-1.5">
                                                <Label htmlFor="k-waka">Tujuan Wakil Ketua</Label>
                                                <Select
                                                    value={formLangkah.data.waka_tujuan_peran}
                                                    onValueChange={(v) => formLangkah.setData('waka_tujuan_peran', v)}
                                                >
                                                    <SelectTrigger id="k-waka" className="h-9">
                                                        <SelectValue />
                                                    </SelectTrigger>
                                                    <SelectContent>
                                                        <SelectItem value="waka_2">Wakil Ketua II (Utama Pendistribusian)</SelectItem>
                                                        <SelectItem value="waka_1">Wakil Ketua I (Pengganti)</SelectItem>
                                                        <SelectItem value="waka_3">Wakil Ketua III (Pengganti)</SelectItem>
                                                        <SelectItem value="waka_4">Wakil Ketua IV (Pengganti)</SelectItem>
                                                    </SelectContent>
                                                </Select>
                                            </div>
                                        </div>

                                        <div className="space-y-1.5">
                                            <Label htmlFor="k-catatan">Arahan Kepala Bagian untuk Asesmen</Label>
                                            <Input
                                                id="k-catatan"
                                                value={formLangkah.data.instruksi}
                                                onChange={(e) => formLangkah.setData('instruksi', e.target.value)}
                                                placeholder="Fokus verifikasi lapangan atau cek kelayakan..."
                                                className="h-9"
                                            />
                                        </div>
                                    </>
                                )}

                                {/* Tahap 3: Proses Asesmen */}
                                {permohonan.status_kode === 'asesmen' && (
                                    <>
                                        <div className="border-border bg-surface-subtle rounded-xl border p-3 text-xs">
                                            <p className="text-foreground font-semibold">
                                                Sumber Dana: {permohonan.sumber_dana ?? '-'}
                                            </p>
                                            <p className="text-muted-foreground mt-1">
                                                Catat hasil asesmen lapangan lalu teruskan ke {LABEL_WAKA[permohonan.waka_tujuan_peran] ?? 'Wakil Ketua'}.
                                            </p>
                                        </div>

                                        <div className="space-y-1.5">
                                            <Label htmlFor="a-hasil">Hasil Asesmen Lapangan</Label>
                                            <textarea
                                                id="a-hasil"
                                                rows={3}
                                                value={formLangkah.data.catatan_asesmen}
                                                onChange={(e) => formLangkah.setData('catatan_asesmen', e.target.value)}
                                                placeholder="Uraikan kondisi penerima manfaat dan rekomendasi kelayakan..."
                                                required
                                                className="border-border-strong bg-card text-foreground placeholder:text-muted-foreground focus-visible:ring-ring w-full rounded-md border px-3 py-2 text-sm focus-visible:ring-2 focus-visible:outline-hidden"
                                            />
                                        </div>

                                        <div className="space-y-1.5">
                                            <Label htmlFor="a-nominal">Rekomendasi Nominal Awal (Opsional)</Label>
                                            <InputRupiah
                                                id="a-nominal"
                                                value={formLangkah.data.nominal_usulan}
                                                onChange={(v) => formLangkah.setData('nominal_usulan', v)}
                                            />
                                        </div>

                                        <div className="space-y-1.5">
                                            <div className="flex items-center justify-between gap-2">
                                                <Label htmlFor="a-berkas">Upload Foto / Berkas Asesmen (Opsional)</Label>
                                                <label
                                                    htmlFor="a-berkas"
                                                    className="border-border-strong hover:bg-surface-subtle inline-flex cursor-pointer items-center gap-1 rounded-md border px-2.5 py-1 text-xs font-medium"
                                                >
                                                    <Upload className="h-3.5 w-3.5" aria-hidden="true" />
                                                    <span>Tambah Lampiran</span>
                                                </label>
                                                <input
                                                    id="a-berkas"
                                                    type="file"
                                                    multiple
                                                    accept=".pdf,.jpg,.jpeg,.png"
                                                    className="sr-only"
                                                    onChange={(e) => {
                                                        const files = e.target.files ? Array.from(e.target.files) : [];
                                                        formLangkah.setData('berkas_asesmen', [...formLangkah.data.berkas_asesmen, ...files]);
                                                    }}
                                                />
                                            </div>
                                            {formLangkah.data.berkas_asesmen.length > 0 && (
                                                <ul className="divide-border border-border divide-y rounded-lg border text-xs">
                                                    {formLangkah.data.berkas_asesmen.map((f, idx) => (
                                                        <li key={`${f.name}-${idx}`} className="flex items-center justify-between px-2.5 py-1.5">
                                                            <span className="truncate">{f.name}</span>
                                                            <button
                                                                type="button"
                                                                className="text-destructive"
                                                                onClick={() =>
                                                                    formLangkah.setData(
                                                                        'berkas_asesmen',
                                                                        formLangkah.data.berkas_asesmen.filter((_, i) => i !== idx),
                                                                    )
                                                                }
                                                            >
                                                                <Trash2 className="h-3.5 w-3.5" aria-hidden="true" />
                                                            </button>
                                                        </li>
                                                    ))}
                                                </ul>
                                            )}
                                        </div>
                                    </>
                                )}

                                {/* Tahap 4: Wakil Ketua */}
                                {permohonan.status_kode === 'disposisi_waka' && (() => {
                                    const kegiatanAktif = kegiatan_list.find((k) => k.id === permohonan.kegiatan_id);
                                    const standarMin = kegiatanAktif?.standar_nominal_min ?? permohonan.kegiatan_standar_min ?? null;
                                    const standarMaks = kegiatanAktif?.standar_nominal_maks ?? permohonan.kegiatan_standar_maks ?? null;
                                    const standarKet = kegiatanAktif?.keterangan_standar_bantuan ?? permohonan.kegiatan_standar_keterangan ?? null;
                                    const adaStandar = standarMin !== null || standarMaks !== null || Boolean(standarKet);
                                    const nominalUsulanSaatIni = formLangkah.data.nominal_usulan;
                                    const diLuarStandar =
                                        nominalUsulanSaatIni > 0 &&
                                        ((standarMin !== null && nominalUsulanSaatIni < standarMin) ||
                                            (standarMaks !== null && nominalUsulanSaatIni > standarMaks));

                                    return (
                                        <>
                                            <div className="border-border bg-surface-subtle space-y-2 rounded-xl border p-3.5 text-xs">
                                                <div className="flex flex-wrap items-center justify-between gap-2">
                                                    <p className="text-foreground font-semibold">Acuan Standar Bantuan (SOP Penyaluran)</p>
                                                    <span className="bg-primary-soft text-primary rounded px-2 py-0.5 text-[11px] font-medium">
                                                        {permohonan.kegiatan ?? 'Kegiatan belum dipilih'}
                                                    </span>
                                                </div>

                                                {adaStandar ? (
                                                    <div className="space-y-1">
                                                        {(standarMin !== null || standarMaks !== null) && (
                                                            <p className="text-foreground font-medium tabular-nums">
                                                                Rentang Nominal:{' '}
                                                                {standarMin !== null && standarMaks !== null
                                                                    ? `${formatRupiah(standarMin)} - ${formatRupiah(standarMaks)}`
                                                                    : standarMin !== null
                                                                      ? `Minimal ${formatRupiah(standarMin)}`
                                                                      : `Maksimal ${formatRupiah(standarMaks ?? 0)}`}
                                                            </p>
                                                        )}
                                                        {standarKet && <p className="text-muted-foreground whitespace-pre-line">{standarKet}</p>}
                                                    </div>
                                                ) : (
                                                    <p className="text-muted-foreground">
                                                        Standar nominal SOP untuk kegiatan ini belum ditetapkan di Pengaturan &gt; Data Referensi.
                                                    </p>
                                                )}
                                            </div>

                                            {diLuarStandar && (
                                                <div className="border-warning/40 bg-warning-soft text-warning flex items-start gap-2 rounded-xl border p-3 text-xs">
                                                    <AlertTriangle className="mt-0.5 h-4 w-4 shrink-0" aria-hidden="true" />
                                                    <div>
                                                        <p className="font-semibold">Di Luar Rentang Standar SOP</p>
                                                        <p className="mt-0.5">
                                                            Nominal usulan berada di luar acuan standar bantuan kegiatan. Anda tetap dapat melanjutkan dengan mencantumkan alasan di arahan disposisi.
                                                        </p>
                                                    </div>
                                                </div>
                                            )}

                                            <div className="space-y-1.5">
                                                <Label htmlFor="w-nominal">Usulan Besaran Bantuan</Label>
                                                <InputRupiah
                                                    id="w-nominal"
                                                    value={formLangkah.data.nominal_usulan}
                                                    onChange={(v) => formLangkah.setData('nominal_usulan', v)}
                                                />
                                            </div>
                                            <div className="space-y-1.5">
                                                <Label htmlFor="w-instruksi">Arahan Disposisi ke Ketua</Label>
                                                <Input
                                                    id="w-instruksi"
                                                    value={formLangkah.data.instruksi}
                                                    onChange={(e) => formLangkah.setData('instruksi', e.target.value)}
                                                    placeholder="Mohon persetujuan Ketua..."
                                                    className="h-9"
                                                />
                                            </div>
                                        </>
                                    );
                                })()}

                                {/* Tahap 5: ACC Ketua */}
                                {permohonan.status_kode === 'acc_ketua' && (
                                    <>
                                        {disposisiWakaTerakhir && (
                                            <div className="border-border bg-surface-subtle space-y-2.5 rounded-xl border p-3.5">
                                                <div className="flex flex-wrap items-center justify-between gap-2">
                                                    <div>
                                                        <p className="text-muted-foreground text-xs font-medium">Usulan Bantuan Wakil Ketua</p>
                                                        <p className="text-foreground mt-0.5 text-base font-semibold tabular-nums">
                                                            {formatRupiah(disposisiWakaTerakhir.nominal_usulan ?? 0)}
                                                        </p>
                                                    </div>
                                                    {nominalUsulanWaka !== null && nominalUsulanWaka > 0 && (
                                                        <Button
                                                            type="button"
                                                            variant="outline"
                                                            size="sm"
                                                            className="h-8 text-xs"
                                                            onClick={() => {
                                                                formLangkah.setData('nominal_disetujui', nominalUsulanWaka);
                                                                if (formLangkah.errors.nominal_disetujui) {
                                                                    formLangkah.clearErrors('nominal_disetujui');
                                                                }
                                                            }}
                                                        >
                                                            Pakai Usulan Waka
                                                        </Button>
                                                    )}
                                                </div>
                                                {arahanWaka && (
                                                    <div className="border-border border-t pt-2 text-xs">
                                                        <p className="text-muted-foreground font-medium">Arahan Wakil Ketua</p>
                                                        <p className="text-foreground mt-0.5 whitespace-pre-line">{arahanWaka}</p>
                                                    </div>
                                                )}
                                            </div>
                                        )}
                                        <div className="grid gap-3 sm:grid-cols-2">
                                            <div className="space-y-1.5">
                                                <Label htmlFor="c-nominal">
                                                    Nominal ACC Ketua <span className="text-destructive ml-0.5">*</span>
                                                </Label>
                                                <InputRupiah
                                                    id="c-nominal"
                                                    value={formLangkah.data.nominal_disetujui}
                                                    onChange={(v) => {
                                                        formLangkah.setData('nominal_disetujui', v > 0 ? v : null);
                                                        if (formLangkah.errors.nominal_disetujui) {
                                                            formLangkah.clearErrors('nominal_disetujui');
                                                        }
                                                    }}
                                                    placeholder="Masukkan nominal..."
                                                    error={formLangkah.errors.nominal_disetujui}
                                                />
                                            </div>
                                            <div className="space-y-1.5">
                                                <Label htmlFor="c-staf">Tugaskan Staf (Opsional)</Label>
                                                <Select
                                                    value={formLangkah.data.petugas_lapangan_id || 'semua'}
                                                    onValueChange={(v) => formLangkah.setData('petugas_lapangan_id', v === 'semua' ? '' : v)}
                                                >
                                                    <SelectTrigger id="c-staf" className="h-9">
                                                        <SelectValue placeholder="Sesuai sub-bidang program" />
                                                    </SelectTrigger>
                                                    <SelectContent>
                                                        <SelectItem value="semua">Semua Staf Pendistribusian &amp; Pendayagunaan</SelectItem>
                                                        {staf_list.map((s) => (
                                                            <SelectItem key={s.id} value={String(s.id)}>
                                                                {s.name}
                                                            </SelectItem>
                                                        ))}
                                                    </SelectContent>
                                                </Select>
                                            </div>
                                        </div>
                                        <div className="space-y-1.5">
                                            <Label htmlFor="c-instruksi">Catatan ACC Ketua</Label>
                                            <Input
                                                id="c-instruksi"
                                                value={formLangkah.data.instruksi}
                                                onChange={(e) => formLangkah.setData('instruksi', e.target.value)}
                                                placeholder="Disetujui untuk segera diproses..."
                                                className="h-9"
                                            />
                                        </div>
                                    </>
                                )}

                                {/* Tahap 6: Staf Pendistribusian & Pendayagunaan serta Bagian Keuangan */}
                                {permohonan.status_kode === 'proses_staf' && (
                                    <div className="space-y-3">
                                        <div className="border-border bg-surface-subtle rounded-xl border p-3 text-xs">
                                            <p className="text-foreground font-semibold">Nominal ACC Ketua: {formatRupiah(permohonan.nominal_disetujui ?? 0)}</p>
                                            <p className="text-muted-foreground mt-1">
                                                Staf Pendistribusian mengajukan permintaan dana ke Bagian Keuangan dari panel ini. Penyerahan dana diproses Bagian Keuangan melalui menu Pengeluaran Kas, lalu permohonan otomatis pindah ke Tahap 7 (Realisasi Bantuan) setelah Pengeluaran Kas difinalkan.
                                            </p>
                                        </div>

                                        {pengeluaran_kas && (
                                            <div className="border-border bg-card space-y-2 rounded-xl border p-3 text-xs">
                                                <div className="flex flex-wrap items-center justify-between gap-2">
                                                    <span className="text-foreground font-semibold">
                                                        Pengeluaran Kas: {pengeluaran_kas.nomor ?? `Draft #${pengeluaran_kas.id}`}
                                                    </span>
                                                    <StatusBadge status={pengeluaran_kas.status} />
                                                </div>
                                                <p className="text-muted-foreground">
                                                    Nominal {formatRupiah(pengeluaran_kas.jumlah)} · Penerima: {pengeluaran_kas.penerima}
                                                </p>
                                                {bisa_lihat_keuangan && (
                                                    <Button asChild variant="outline" size="sm" className="h-8 text-xs">
                                                        <Link href={`/pkp/keuangan/pengeluaran/${pengeluaran_kas.id}`}>
                                                            {adalahBagianKeuangan ? 'Buka & Finalkan Pengeluaran Kas' : 'Lihat Detail Pengeluaran Kas'}
                                                        </Link>
                                                    </Button>
                                                )}
                                            </div>
                                        )}

                                        {adalahStafPendisPendag && (
                                            <div className={pengeluaran_kas ? 'border-border space-y-2 border-t pt-3' : 'space-y-2'}>
                                                <div className="space-y-1.5">
                                                    <Label htmlFor="s-catatan">Catatan Pengajuan Dana ke Keuangan (Opsional)</Label>
                                                    <Input
                                                        id="s-catatan"
                                                        value={formLangkah.data.catatan}
                                                        onChange={(e) => formLangkah.setData('catatan', e.target.value)}
                                                        placeholder="Contoh: Berkas ACC siap dicairkan hari ini..."
                                                        className="min-h-11 sm:h-9"
                                                    />
                                                </div>
                                                <Button
                                                    type="submit"
                                                    variant="outline"
                                                    className="min-h-11 w-full gap-1.5 sm:h-9"
                                                    disabled={formLangkah.processing}
                                                >
                                                    <Send className="h-4 w-4" aria-hidden="true" />
                                                    <span>{formLangkah.processing ? 'Mengirim Pengajuan...' : 'Kirim Pengajuan / Pengingat ke Keuangan'}</span>
                                                </Button>
                                            </div>
                                        )}
                                    </div>
                                )}

                                {/* Tahap 7: Pelayanan Mustahik - Pencairan */}
                                {permohonan.status_kode === 'dana_tersedia' && (
                                    <div className="space-y-4">
                                        <div className="border-success/30 bg-success-soft text-success space-y-1 rounded-xl border p-3 text-xs">
                                            <p className="font-semibold">
                                                Total Dana Diserahkan Bagian Keuangan: {formatRupiah(plafonRealisasi)}.
                                            </p>
                                            {pengeluaran_kas_list.length > 0 && (
                                                <p>
                                                    Referensi kas:{' '}
                                                    {pengeluaran_kas_list.map((pk, idx) => (
                                                        <React.Fragment key={pk.id}>
                                                            {idx > 0 ? ', ' : ''}
                                                            <span className="font-mono font-medium">{pk.nomor ?? `#${pk.id}`}</span> (
                                                            {formatRupiah(pk.jumlah)})
                                                        </React.Fragment>
                                                    ))}
                                                </p>
                                            )}
                                            <p>Lengkapi data realisasi bantuan dan dokumentasi serah terima di bawah ini.</p>
                                        </div>

                                        {terkunci_adendum_aktif && (
                                            <div role="alert" className="border-warning/40 bg-warning-soft text-warning rounded-xl border p-3 text-xs">
                                                Penyelesaian realisasi dikunci sementara selama pengajuan Tambahan Dana (Adendum) masih berjalan. Selesaikan persetujuan Ketua dan penyerahan Keuangan atau batalkan pengajuan tersebut terlebih dahulu.
                                            </div>
                                        )}

                                        {terkunci_pengeluaran_kas && !terkunci_adendum_aktif && (
                                            <div className="border-border bg-surface-subtle text-muted-foreground rounded-xl border p-3 text-xs">
                                                Pengembalian tahap atau penolakan dikunci selama Pengeluaran Kas masih aktif. Batalkan Pengeluaran Kas di modul Keuangan bila perlu mengembalikan permohonan ke tahap sebelumnya.
                                            </div>
                                        )}

                                        <div className="grid gap-3 sm:grid-cols-2">
                                            <div className="space-y-1.5">
                                                <Label htmlFor="r-nominal">Realisasi Bantuan</Label>
                                                <InputRupiah
                                                    id="r-nominal"
                                                    value={formLangkah.data.nominal_realisasi}
                                                    onChange={(v) => formLangkah.setData('nominal_realisasi', v)}
                                                />
                                                <p className="text-muted-foreground text-xs">
                                                    Batas dana tersedia: {formatRupiah(plafonRealisasi)}.
                                                </p>
                                                {formLangkah.errors.nominal_realisasi && (
                                                    <p className="text-destructive text-xs font-medium">{formLangkah.errors.nominal_realisasi}</p>
                                                )}
                                            </div>

                                            <div className="space-y-1.5">
                                                <Label htmlFor="r-tanggal">Tanggal Realisasi</Label>
                                                <DatePicker
                                                    id="r-tanggal"
                                                    value={formLangkah.data.tanggal_realisasi}
                                                    onChange={(v) => formLangkah.setData('tanggal_realisasi', v)}
                                                    required
                                                />
                                            </div>
                                        </div>

                                        {melebihiDanaDiserahkan && (
                                            <div role="alert" className="border-destructive/40 bg-destructive-soft text-destructive rounded-xl border p-3 text-xs">
                                                Nominal realisasi melebihi total dana yang diserahkan Keuangan ({formatRupiah(total_dana_diserahkan)}). Ajukan Tambahan Dana melalui panel di atas agar selisih disetujui Ketua dan dicairkan Keuangan terlebih dahulu.
                                            </div>
                                        )}

                                        {sisaDanaPratinjau > 0 && (
                                            <div className="border-warning/40 bg-warning-soft text-warning rounded-xl border p-3 text-xs">
                                                Selisih sisa dana sebesar <strong className="font-semibold">{formatRupiah(sisaDanaPratinjau)}</strong> akan tercatat sebagai Menunggu Pengembalian ke Bagian Keuangan setelah realisasi disimpan. Isi alasan selisih di kolom catatan di bawah.
                                            </div>
                                        )}

                                        <div className="space-y-1.5">
                                            <Label htmlFor="r-tipe">Bantuan Diterima Oleh</Label>
                                            <Select
                                                value={formLangkah.data.penerima_bantuan_tipe}
                                                onValueChange={(v: 'penerima_manfaat' | 'pemohon' | 'orang_lain') =>
                                                    formLangkah.setData('penerima_bantuan_tipe', v)
                                                }
                                            >
                                                <SelectTrigger id="r-tipe" className="h-9">
                                                    <SelectValue />
                                                </SelectTrigger>
                                                <SelectContent>
                                                    <SelectItem value="penerima_manfaat">
                                                        Penerima Manfaat Langsung ({permohonan.mustahik ?? '-'})
                                                    </SelectItem>
                                                    {!permohonan.pemohon_sama_mustahik && (
                                                        <SelectItem value="pemohon">
                                                            Pemohon / Perwakilan ({permohonan.pemohon_nama ?? permohonan.mustahik ?? '-'})
                                                        </SelectItem>
                                                    )}
                                                    <SelectItem value="orang_lain">Orang Lain (Dengan Kuasa)</SelectItem>
                                                </SelectContent>
                                            </Select>
                                        </div>

                                        {formLangkah.data.penerima_bantuan_tipe === 'orang_lain' && (
                                            <div className="grid gap-3 sm:grid-cols-2">
                                                <div className="space-y-1.5">
                                                    <Label htmlFor="r-penerima-nama">Nama Penerima</Label>
                                                    <Input
                                                        id="r-penerima-nama"
                                                        value={formLangkah.data.penerima_bantuan_nama}
                                                        onChange={(e) => formLangkah.setData('penerima_bantuan_nama', e.target.value)}
                                                        placeholder="Nama lengkap penerima..."
                                                        className="h-9"
                                                        required
                                                    />
                                                </div>
                                                <div className="space-y-1.5">
                                                    <Label htmlFor="r-penerima-hub">Hubungan / Keterangan</Label>
                                                    <Input
                                                        id="r-penerima-hub"
                                                        value={formLangkah.data.penerima_bantuan_hubungan}
                                                        onChange={(e) => formLangkah.setData('penerima_bantuan_hubungan', e.target.value)}
                                                        placeholder="Anak kandung / kuasa..."
                                                        className="h-9"
                                                    />
                                                </div>
                                            </div>
                                        )}

                                        <div className="space-y-1.5">
                                            <Label htmlFor="r-metode">Metode Penyerahan</Label>
                                            <Select
                                                value={formLangkah.data.metode_bayar_id}
                                                onValueChange={(v) => {
                                                    formLangkah.setData('metode_bayar_id', v);
                                                    if (formLangkah.errors.metode_bayar_id) {
                                                        formLangkah.clearErrors('metode_bayar_id');
                                                    }
                                                }}
                                            >
                                                <SelectTrigger id="r-metode" className="h-9">
                                                    <SelectValue />
                                                </SelectTrigger>
                                                <SelectContent>
                                                    {metode_bayar_list.map((m) => (
                                                        <SelectItem key={m.id} value={String(m.id)}>
                                                            {m.nama}
                                                        </SelectItem>
                                                    ))}
                                                </SelectContent>
                                            </Select>
                                            {formLangkah.errors.metode_bayar_id && (
                                                <p className="text-destructive text-xs font-medium">{formLangkah.errors.metode_bayar_id}</p>
                                            )}
                                        </div>

                                        <div className="space-y-1.5">
                                            <div className="flex items-center justify-between gap-2">
                                                <Label htmlFor="r-dok">
                                                    {adalahTransfer
                                                        ? 'Upload Bukti Transfer & Dokumentasi Serah Terima'
                                                        : 'Upload Dokumentasi Serah Terima (Opsional)'}
                                                    {adalahTransfer && <span className="text-destructive ml-0.5">*</span>}
                                                </Label>
                                                <label
                                                    htmlFor="r-dok"
                                                    className="border-border-strong hover:bg-surface-subtle inline-flex cursor-pointer items-center gap-1 rounded-md border px-2.5 py-1 text-xs font-medium"
                                                >
                                                    <Upload className="h-3.5 w-3.5" aria-hidden="true" />
                                                    <span>{adalahTransfer ? 'Pilih Bukti Transfer' : 'Pilih Foto / Bukti'}</span>
                                                </label>
                                                <input
                                                    id="r-dok"
                                                    type="file"
                                                    multiple
                                                    accept=".pdf,.jpg,.jpeg,.png"
                                                    className="sr-only"
                                                    onChange={(e) => {
                                                        const files = e.target.files ? Array.from(e.target.files) : [];
                                                        formLangkah.setData('dokumentasi', [...formLangkah.data.dokumentasi, ...files]);
                                                        if (files.length > 0 && formLangkah.errors.dokumentasi) {
                                                            formLangkah.clearErrors('dokumentasi');
                                                        }
                                                    }}
                                                />
                                            </div>
                                            {adalahTransfer && (
                                                <p className="text-muted-foreground text-xs">
                                                    Wajib melampirkan minimal 1 berkas bukti transfer (PDF, JPG, PNG maks. 5 MB).
                                                </p>
                                            )}
                                            {formLangkah.errors.dokumentasi && (
                                                <p className="text-destructive text-xs font-medium">{formLangkah.errors.dokumentasi}</p>
                                            )}
                                            {formLangkah.data.dokumentasi.length > 0 && (
                                                <ul className="divide-border border-border divide-y rounded-lg border text-xs">
                                                    {formLangkah.data.dokumentasi.map((f, idx) => (
                                                        <li key={`${f.name}-${idx}`} className="flex items-center justify-between px-2.5 py-1.5">
                                                            <span className="truncate">{f.name}</span>
                                                            <button
                                                                type="button"
                                                                className="text-destructive"
                                                                onClick={() =>
                                                                    formLangkah.setData(
                                                                        'dokumentasi',
                                                                        formLangkah.data.dokumentasi.filter((_, i) => i !== idx),
                                                                    )
                                                                }
                                                            >
                                                                <Trash2 className="h-3.5 w-3.5" aria-hidden="true" />
                                                            </button>
                                                        </li>
                                                    ))}
                                                </ul>
                                            )}
                                        </div>

                                        <div className="space-y-1.5">
                                            <Label htmlFor="r-catatan">
                                                {sisaDanaPratinjau > 0 ? (
                                                    <>
                                                        Alasan Selisih Sisa Dana <span className="text-destructive">*</span>
                                                    </>
                                                ) : (
                                                    'Catatan Pencairan'
                                                )}
                                            </Label>
                                            <Input
                                                id="r-catatan"
                                                value={formLangkah.data.catatan}
                                                onChange={(e) => formLangkah.setData('catatan', e.target.value)}
                                                placeholder={
                                                    sisaDanaPratinjau > 0
                                                        ? 'Jelaskan mengapa realisasi lebih kecil dari dana diserahkan (min. 5 karakter)...'
                                                        : 'Opsional...'
                                                }
                                                required={sisaDanaPratinjau > 0}
                                                className="h-9"
                                            />
                                            {formLangkah.errors.catatan && (
                                                <p className="text-destructive text-xs font-medium">{formLangkah.errors.catatan}</p>
                                            )}
                                        </div>
                                    </div>
                                )}

                                {daftarGalat.length > 0 && (
                                    <div role="alert" className="border-destructive/40 bg-destructive-soft text-destructive rounded-xl border p-3 text-xs">
                                        <p className="font-semibold">Langkah belum bisa diproses:</p>
                                        <ul className="mt-1 list-disc pl-4">
                                            {daftarGalat.map((pesan) => (
                                                <li key={pesan}>{pesan}</li>
                                            ))}
                                        </ul>
                                    </div>
                                )}

                                {permohonan.status_kode === 'proses_staf' ? null : permohonan.status_kode === 'revisi_pelayanan' ? (
                                    <Button type="submit" variant="outline" className="h-9 w-full gap-1.5" disabled={formLangkah.processing}>
                                        <Send className="h-4 w-4" aria-hidden="true" />
                                        <span>Ajukan Ulang Tanpa Ubah Data</span>
                                    </Button>
                                ) : (
                                    <Button
                                        type="submit"
                                        className="h-9 w-full gap-1.5"
                                        disabled={
                                            formLangkah.processing ||
                                            (permohonan.status_kode === 'dana_tersedia' && (terkunci_adendum_aktif || melebihiDanaDiserahkan))
                                        }
                                    >
                                        <Send className="h-4 w-4" aria-hidden="true" />
                                        <span>
                                            {permohonan.status_kode === 'diajukan' && 'Teruskan ke Proses Asesmen'}
                                            {permohonan.status_kode === 'asesmen' && 'Kirim Hasil Asesmen ke Wakil Ketua'}
                                            {permohonan.status_kode === 'disposisi_waka' && 'Teruskan Usulan ke Ketua'}
                                            {permohonan.status_kode === 'acc_ketua' && 'ACC & Teruskan ke Staff'}
                                            {permohonan.status_kode === 'dana_tersedia' && 'Selesaikan Pencairan'}
                                        </span>
                                    </Button>
                                )}
                            </form>
                                )}
                            </>
                        )}
                    </section>
                </div>

                <div className="grid gap-6 lg:grid-cols-12 lg:items-start">
                    <section className="bg-card border-border rounded-2xl border p-5 sm:p-6 lg:col-span-5">
                        <h2 className="text-foreground mb-4 text-base font-semibold">Linimasa Status</h2>
                        <Timeline
                            steps={status_log.map((l) => ({
                                id: l.id,
                                status: `${l.judul_publik} (${l.status_kode})`,
                                waktu: l.waktu ?? '-',
                                pelaku: l.petugas,
                                catatan: l.keterangan_internal,
                                selesai: true,
                            }))}
                        />
                    </section>

                    <section className="bg-card border-border rounded-2xl border p-5 sm:p-6 lg:col-span-7">
                        <Tabs defaultValue="disposisi">
                            <TabsList>
                                <TabsTrigger value="disposisi">Riwayat Disposisi ({disposisi.length})</TabsTrigger>
                                <TabsTrigger value="berkas">Berkas &amp; Dokumentasi ({totalLampiran})</TabsTrigger>
                            </TabsList>

                            <TabsContent value="disposisi">
                                {disposisi.length === 0 ? (
                                    <EmptyState title="Belum Ada Disposisi" description="Catatan disposisi akan tampil di sini." />
                                ) : (
                                    <div className="divide-border divide-y text-sm">
                                        {disposisi.map((d) => {
                                            const labelNominal = labelNominalDisposisi(d);
                                            return (
                                                <div key={d.id} className="py-3 first:pt-1 last:pb-0">
                                                    <div className="flex flex-wrap items-center justify-between gap-2">
                                                        <div className="flex flex-wrap items-center gap-2">
                                                            <span className="font-medium">
                                                                Tahap {d.langkah}: {d.dari} ke {d.ke}
                                                            </span>
                                                            {d.status === 'dikembalikan' && (
                                                                <StatusBadge status="dibatalkan" variant="warning" label="Dikembalikan" />
                                                            )}
                                                        </div>
                                                        <span className="text-muted-foreground text-xs">{d.waktu}</span>
                                                    </div>
                                                    {labelNominal && (
                                                        <p className="text-foreground mt-1 text-xs font-medium tabular-nums">
                                                            {labelNominal}: <span className="font-semibold">{formatRupiah(d.nominal_usulan!)}</span>
                                                        </p>
                                                    )}
                                                    {d.instruksi && <p className="text-muted-foreground mt-1 text-xs">{d.instruksi}</p>}
                                                    {d.catatan && <p className="text-foreground mt-0.5 text-xs">Catatan: {d.catatan}</p>}
                                                </div>
                                            );
                                        })}
                                    </div>
                                )}
                            </TabsContent>

                            <TabsContent value="berkas" className="space-y-4">
                                {totalLampiran === 0 ? (
                                    <EmptyState
                                        title="Belum Ada Lampiran"
                                        description="Berkas persyaratan, hasil asesmen, dan dokumentasi pencairan akan tampil di sini."
                                    />
                                ) : (
                                    <>
                                        {berkas.length > 0 && (
                                            <div className="space-y-2">
                                                <p className="text-foreground text-xs font-semibold">Berkas Persyaratan Pengajuan</p>
                                                <div className="divide-border border-border divide-y rounded-xl border">
                                                    {berkas.map((dok) => (
                                                        <div key={dok.id} className="flex items-center justify-between px-3.5 py-2.5 text-xs">
                                                            <span className="text-foreground font-medium">{dok.nama_file ?? dok.jenis ?? 'Berkas'}</span>
                                                            {dok.url_unduh && (
                                                                <a href={dok.url_unduh} className="text-primary inline-flex items-center gap-1 hover:underline">
                                                                    <FileDown className="h-3.5 w-3.5" aria-hidden="true" />
                                                                    <span>Unduh</span>
                                                                </a>
                                                            )}
                                                        </div>
                                                    ))}
                                                </div>
                                            </div>
                                        )}

                                        {berkas_asesmen.length > 0 && (
                                            <div className="space-y-2">
                                                <p className="text-foreground text-xs font-semibold">Berkas &amp; Foto Asesmen</p>
                                                <div className="divide-border border-border divide-y rounded-xl border">
                                                    {berkas_asesmen.map((dok) => (
                                                        <div key={dok.id} className="flex items-center justify-between px-3.5 py-2.5 text-xs">
                                                            <span className="text-foreground font-medium">{dok.nama_file ?? 'Lampiran Asesmen'}</span>
                                                            {dok.url_unduh && (
                                                                <a href={dok.url_unduh} className="text-primary inline-flex items-center gap-1 hover:underline">
                                                                    <FileDown className="h-3.5 w-3.5" aria-hidden="true" />
                                                                    <span>Unduh</span>
                                                                </a>
                                                            )}
                                                        </div>
                                                    ))}
                                                </div>
                                            </div>
                                        )}

                                        {dokumentasi.length > 0 && (
                                            <div className="space-y-2">
                                                <p className="text-foreground text-xs font-semibold">Dokumentasi Pencairan</p>
                                                <div className="divide-border border-border divide-y rounded-xl border">
                                                    {dokumentasi.map((dok) => (
                                                        <div key={dok.id} className="flex items-center justify-between px-3.5 py-2.5 text-xs">
                                                            <span className="text-foreground font-medium">{dok.nama_file ?? 'Dokumentasi'}</span>
                                                            {dok.url_unduh && (
                                                                <a href={dok.url_unduh} className="text-primary inline-flex items-center gap-1 hover:underline">
                                                                    <FileDown className="h-3.5 w-3.5" aria-hidden="true" />
                                                                    <span>Unduh</span>
                                                                </a>
                                                            )}
                                                        </div>
                                                    ))}
                                                </div>
                                            </div>
                                        )}
                                    </>
                                )}
                            </TabsContent>
                        </Tabs>
                    </section>
                </div>

                <Dialog open={dialogRollback} onOpenChange={setDialogRollback}>
                    <DialogContent>
                        <DialogHeader>
                            <DialogTitle>Kembalikan ke Tahap Sebelumnya</DialogTitle>
                            <DialogDescription>
                                Pilih tahap tujuan pengembalian dan cantumkan alasan agar petugas berikutnya mengetahui bagian yang perlu ditinjau ulang.
                            </DialogDescription>
                        </DialogHeader>
                        <form onSubmit={kirimRollback} className="space-y-4">
                            <div className="space-y-1.5">
                                <Label htmlFor="rb-tujuan">Tahap Tujuan</Label>
                                <Select
                                    value={formRollback.data.status_tujuan}
                                    onValueChange={(v) => formRollback.setData('status_tujuan', v)}
                                >
                                    <SelectTrigger id="rb-tujuan" className="h-9">
                                        <SelectValue placeholder="Pilih tahap tujuan..." />
                                    </SelectTrigger>
                                    <SelectContent>
                                        {opsi_rollback.map((opsi) => (
                                            <SelectItem key={opsi.status_kode} value={opsi.status_kode}>
                                                {opsi.label}
                                            </SelectItem>
                                        ))}
                                    </SelectContent>
                                </Select>
                                {formRollback.errors.status_tujuan && (
                                    <p className="text-destructive text-xs">{formRollback.errors.status_tujuan}</p>
                                )}
                            </div>

                            {targetRollbackDipilih && (
                                <div className="border-warning/30 bg-warning-soft text-warning rounded-xl border p-3 text-xs">
                                    {targetRollbackDipilih.langkah <= 5
                                        ? 'Keputusan setelah tahap tujuan (nominal ACC Ketua dan kesiapan dana keuangan) akan dikosongkan. Riwayat disposisi, catatan asesmen, dan seluruh berkas tetap tersimpan.'
                                        : 'Nominal ACC Ketua tetap dipertahankan, namun status Dana Tersedia akan direset ke tahap koordinasi Staff & Keuangan.'}
                                </div>
                            )}

                            <div className="space-y-1.5">
                                <Label htmlFor="rb-alasan">Alasan Pengembalian</Label>
                                <textarea
                                    id="rb-alasan"
                                    rows={3}
                                    value={formRollback.data.alasan_rollback}
                                    onChange={(e) => formRollback.setData('alasan_rollback', e.target.value)}
                                    placeholder="Jelaskan bagian data, nominal, atau berkas yang perlu diperbaiki..."
                                    required
                                    className="border-border-strong bg-card text-foreground placeholder:text-muted-foreground focus-visible:ring-ring w-full rounded-md border px-3 py-2 text-sm focus-visible:ring-2 focus-visible:outline-hidden"
                                />
                                {formRollback.errors.alasan_rollback && (
                                    <p className="text-destructive text-xs">{formRollback.errors.alasan_rollback}</p>
                                )}
                                {(formRollback.errors as Record<string, string | undefined>).status_kode && (
                                    <p className="text-destructive text-xs">
                                        {(formRollback.errors as Record<string, string | undefined>).status_kode}
                                    </p>
                                )}
                            </div>

                            <DialogFooter>
                                <Button type="button" variant="outline" onClick={() => setDialogRollback(false)}>
                                    Batal
                                </Button>
                                <Button type="submit" disabled={formRollback.processing || !formRollback.data.status_tujuan}>
                                    {formRollback.processing ? 'Memproses...' : 'Konfirmasi Pengembalian'}
                                </Button>
                            </DialogFooter>
                        </form>
                    </DialogContent>
                </Dialog>

                <Dialog open={dialogTolak} onOpenChange={setDialogTolak}>
                    <DialogContent>
                        <DialogHeader>
                            <DialogTitle>Tidak Setujui Permohonan Bantuan</DialogTitle>
                            <DialogDescription>Tulis alasan tidak disetujui minimal 10 karakter.</DialogDescription>
                        </DialogHeader>
                        <form onSubmit={kirimTolak} className="space-y-4">
                            <div className="space-y-1.5">
                                <Label htmlFor="alasan-tolak">Alasan Tidak Disetujui</Label>
                                <Input
                                    id="alasan-tolak"
                                    value={formTolak.data.alasan_tolak}
                                    onChange={(e) => formTolak.setData('alasan_tolak', e.target.value)}
                                    className="h-9"
                                    required
                                />
                                {formTolak.errors.alasan_tolak && <p className="text-destructive text-xs">{formTolak.errors.alasan_tolak}</p>}
                            </div>
                            <DialogFooter>
                                <Button type="button" variant="outline" onClick={() => setDialogTolak(false)}>
                                    Batal
                                </Button>
                                <Button type="submit" variant="destructive" disabled={formTolak.processing}>
                                    Konfirmasi Tidak Disetujui
                                </Button>
                            </DialogFooter>
                        </form>
                    </DialogContent>
                </Dialog>

                <Dialog open={dialogAjukanTambahan} onOpenChange={setDialogAjukanTambahan}>
                    <DialogContent>
                        <DialogHeader>
                            <DialogTitle>Ajukan Tambahan Dana (Adendum)</DialogTitle>
                            <DialogDescription>
                                Pengajuan tambahan dana diteruskan langsung ke Ketua untuk ACC, lalu ke Bagian Keuangan sebelum realisasi Tahap 7 diselesaikan.
                            </DialogDescription>
                        </DialogHeader>
                        <form onSubmit={kirimAjukanTambahan} className="space-y-4">
                            <div className="space-y-1.5">
                                <Label htmlFor="td-nominal">
                                    Nominal Tambahan Dana <span className="text-destructive">*</span>
                                </Label>
                                <InputRupiah
                                    id="td-nominal"
                                    value={formAjukanTambahan.data.nominal_usulan}
                                    onChange={(v) => formAjukanTambahan.setData('nominal_usulan', v)}
                                    error={formAjukanTambahan.errors.nominal_usulan}
                                />
                            </div>
                            <div className="space-y-1.5">
                                <Label htmlFor="td-alasan">
                                    Alasan Kebutuhan Tambahan <span className="text-destructive">*</span>
                                </Label>
                                <textarea
                                    id="td-alasan"
                                    rows={3}
                                    required
                                    value={formAjukanTambahan.data.alasan}
                                    onChange={(e) => formAjukanTambahan.setData('alasan', e.target.value)}
                                    placeholder="Jelaskan rincian kekurangan biaya atau perubahan kebutuhan di lapangan (min. 5 karakter)..."
                                    className="border-border-strong bg-card text-foreground placeholder:text-muted-foreground focus-visible:ring-ring w-full rounded-md border px-3 py-2 text-sm focus-visible:ring-2 focus-visible:outline-hidden"
                                />
                                {formAjukanTambahan.errors.alasan && (
                                    <p className="text-destructive text-xs">{formAjukanTambahan.errors.alasan}</p>
                                )}
                            </div>
                            <div className="space-y-1.5">
                                <Label htmlFor="td-berkas">Berkas Pendukung (Opsional, PDF/JPG/PNG maks. 5 MB)</Label>
                                <Input
                                    id="td-berkas"
                                    type="file"
                                    accept=".pdf,.jpg,.jpeg,.png"
                                    onChange={(e) => formAjukanTambahan.setData('berkas_pendukung', e.target.files?.[0] ?? null)}
                                    className="h-9"
                                />
                                {formAjukanTambahan.errors.berkas_pendukung && (
                                    <p className="text-destructive text-xs">{formAjukanTambahan.errors.berkas_pendukung}</p>
                                )}
                            </div>
                            <DialogFooter>
                                <Button type="button" variant="outline" onClick={() => setDialogAjukanTambahan(false)}>
                                    Batal
                                </Button>
                                <Button type="submit" disabled={formAjukanTambahan.processing}>
                                    {formAjukanTambahan.processing ? 'Mengirim...' : 'Kirim ke Ketua untuk ACC'}
                                </Button>
                            </DialogFooter>
                        </form>
                    </DialogContent>
                </Dialog>

                <Dialog open={dialogBatalTambahan} onOpenChange={setDialogBatalTambahan}>
                    <DialogContent>
                        <DialogHeader>
                            <DialogTitle>Batalkan Pengajuan Tambahan Dana?</DialogTitle>
                            <DialogDescription>
                                Setelah dibatalkan, permohonan tetap berada di Tahap 7 dan dapat menyelesaikan realisasi dengan plafon dana sebelumnya.
                            </DialogDescription>
                        </DialogHeader>
                        <form onSubmit={kirimBatalTambahan} className="space-y-4">
                            <div className="space-y-1.5">
                                <Label htmlFor="td-alasan-batal">Alasan Pembatalan (Wajib)</Label>
                                <Input
                                    id="td-alasan-batal"
                                    required
                                    value={formBatalTambahan.data.alasan_batal}
                                    onChange={(e) => formBatalTambahan.setData('alasan_batal', e.target.value)}
                                    placeholder="Minimal 5 karakter..."
                                    className="h-9"
                                />
                                {formBatalTambahan.errors.alasan_batal && (
                                    <p className="text-destructive text-xs">{formBatalTambahan.errors.alasan_batal}</p>
                                )}
                                {(formBatalTambahan.errors as Record<string, string | undefined>).status && (
                                    <p className="text-destructive text-xs">
                                        {(formBatalTambahan.errors as Record<string, string | undefined>).status}
                                    </p>
                                )}
                            </div>
                            <DialogFooter>
                                <Button type="button" variant="outline" onClick={() => setDialogBatalTambahan(false)}>
                                    Tutup
                                </Button>
                                <Button type="submit" variant="destructive" disabled={formBatalTambahan.processing}>
                                    {formBatalTambahan.processing ? 'Memproses...' : 'Ya, Batalkan Adendum'}
                                </Button>
                            </DialogFooter>
                        </form>
                    </DialogContent>
                </Dialog>
            </div>
        </AppLayout>
    );
}
