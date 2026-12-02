import { EmptyState, InputNIK, InputRupiah, PageHeader, StatusBadge } from '@/components/app';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { Combobox } from '@/components/ui/combobox';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';
import AppLayout from '@/layouts/app-layout';
import { formatRupiah } from '@/lib/format';
import { type BreadcrumbItem } from '@/types';
import { Head, Link, useForm } from '@inertiajs/react';
import { AlertTriangle, CheckCircle2, FileDown, History, Plus, Save, Trash2, Undo2, Upload, UserPlus } from 'lucide-react';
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
    jenis_pemohon: 'perorangan' | 'lembaga';
    pemohon_sama_mustahik: boolean;
    pemohon_nama: string;
    pemohon_telepon: string;
    pemohon_hubungan: string;
    pemohon_alamat: string;
    program_id: string;
    kegiatan_id: string;
    sumber_dana_id: string;
    asnaf_id: string;
    perihal: string;
    nominal_diajukan: number;
    jumlah_pm: number;
    uraian: string;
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
        saldo_tersedia: number;
    }[];
    asnaf_list: { id: number; kode: string; nama: string }[];
    permohonan_edit?: PermohonanEditData | null;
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
        jenis_pemohon: 'perorangan' | 'lembaga';
        pemohon_sama_mustahik: boolean;
        pemohon_nama: string;
        pemohon_telepon: string;
        pemohon_hubungan: string;
        pemohon_alamat: string;
        program_id: string;
        kegiatan_id: string;
        sumber_dana_id: string;
        asnaf_id: string;
        perihal: string;
        nominal_diajukan: number;
        jumlah_pm: number;
        uraian: string;
        berkas: File[];
        hapus_dokumen_ids: number[];
        catatan_perbaikan: string;
    }>({
        no_agenda: permohonan_edit ? permohonan_edit.nomor : no_agenda_berikutnya,
        tanggal: permohonan_edit ? permohonan_edit.tanggal : new Date().toISOString().slice(0, 10),
        jenis_pemohon: permohonan_edit ? permohonan_edit.jenis_pemohon : 'perorangan',
        pemohon_sama_mustahik: permohonan_edit ? permohonan_edit.pemohon_sama_mustahik : true,
        pemohon_nama: permohonan_edit?.pemohon_nama ?? '',
        pemohon_telepon: permohonan_edit?.pemohon_telepon ?? '',
        pemohon_hubungan: permohonan_edit?.pemohon_hubungan ?? '',
        pemohon_alamat: permohonan_edit?.pemohon_alamat ?? '',
        program_id: permohonan_edit?.program_id || (program_list[0] ? String(program_list[0].id) : ''),
        kegiatan_id: permohonan_edit?.kegiatan_id ?? '',
        sumber_dana_id: permohonan_edit?.sumber_dana_id ?? '',
        asnaf_id: permohonan_edit?.asnaf_id ?? '',
        perihal: permohonan_edit?.perihal ?? '',
        nominal_diajukan: permohonan_edit?.nominal_diajukan ?? 0,
        jumlah_pm: permohonan_edit?.jumlah_pm ?? 1,
        uraian: permohonan_edit?.uraian ?? '',
        berkas: [],
        hapus_dokumen_ids: [],
        catatan_perbaikan: '',
    });

    const sumberTerpilih = sumber_dana_list.find((s) => String(s.id) === form.data.sumber_dana_id);
    const wajibAsnaf = Boolean(sumberTerpilih?.wajib_asnaf);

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
        if (form.data.jenis_pemohon === 'perorangan' && form.data.pemohon_sama_mustahik && ditemukan) {
            form.setData((prev) => ({
                ...prev,
                pemohon_nama: ditemukan.nama,
                pemohon_telepon: ditemukan.telepon ?? prev.pemohon_telepon,
                pemohon_alamat: ditemukan.alamat ?? prev.pemohon_alamat,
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
                setGalatExcel(err?.message ?? 'File Excel gagal dibaca. Pastikan format sesuai template.');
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

                <form onSubmit={kirimPermohonan} className="space-y-5">
                    <div className="grid gap-5 lg:grid-cols-3">
                        <section className="bg-card border-border space-y-4 rounded-2xl border p-5 lg:col-span-2">
                            <h2 className="text-foreground text-base font-semibold">1. Identitas Permohonan &amp; Pemohon</h2>

                            <div className="grid gap-3 sm:grid-cols-3">
                                <div className="space-y-1.5 sm:col-span-2">
                                    <Label htmlFor="p-agenda">No. Agenda</Label>
                                    <Input
                                        id="p-agenda"
                                        value={form.data.no_agenda}
                                        onChange={(e) => form.setData('no_agenda', e.target.value)}
                                        placeholder="Otomatis dari sistem"
                                    />
                                    <p className="text-muted-foreground text-xs">Terisi otomatis, boleh disesuaikan dengan buku agenda fisik.</p>
                                    {form.errors.no_agenda && <p className="text-destructive text-xs">{form.errors.no_agenda}</p>}
                                </div>
                                <div className="space-y-1.5">
                                    <Label htmlFor="p-tanggal">Tanggal Permohonan</Label>
                                    <Input
                                        id="p-tanggal"
                                        type="date"
                                        value={form.data.tanggal}
                                        onChange={(e) => form.setData('tanggal', e.target.value)}
                                        required
                                    />
                                </div>
                            </div>

                            <div className="grid gap-3 sm:grid-cols-2">
                                <div className="space-y-1.5">
                                    <Label htmlFor="p-jenis-pemohon">Jenis Pemohon</Label>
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
                                        <SelectTrigger id="p-jenis-pemohon">
                                            <SelectValue />
                                        </SelectTrigger>
                                        <SelectContent>
                                            <SelectItem value="perorangan">Perorangan</SelectItem>
                                            <SelectItem value="lembaga">Lembaga / Yayasan / DKM / Sekolah</SelectItem>
                                        </SelectContent>
                                    </Select>
                                </div>

                                {form.data.jenis_pemohon === 'perorangan' ? (
                                    <div className="flex items-end pb-1.5">
                                        <label htmlFor="p-sama-pm" className="flex cursor-pointer items-center gap-2 text-sm font-medium">
                                            <Checkbox
                                                id="p-sama-pm"
                                                checked={form.data.pemohon_sama_mustahik}
                                                onCheckedChange={(checked) => form.setData('pemohon_sama_mustahik', Boolean(checked))}
                                            />
                                            <span>Pemohon adalah Penerima Manfaat langsung</span>
                                        </label>
                                    </div>
                                ) : (
                                    <div className="space-y-1.5">
                                        <Label htmlFor="p-nama-pemohon">Nama Pemohon / Lembaga Pengaju</Label>
                                        <Input
                                            id="p-nama-pemohon"
                                            value={form.data.pemohon_nama}
                                            onChange={(e) => form.setData('pemohon_nama', e.target.value)}
                                            placeholder="Contoh: DKM Al-Ikhlas / MTs Cianjur"
                                            required
                                        />
                                        {form.errors.pemohon_nama && <p className="text-destructive text-xs">{form.errors.pemohon_nama}</p>}
                                    </div>
                                )}
                            </div>

                            {(form.data.jenis_pemohon === 'lembaga' || !form.data.pemohon_sama_mustahik) && (
                                <div className="grid gap-3 sm:grid-cols-3">
                                    {form.data.jenis_pemohon === 'perorangan' && (
                                        <div className="space-y-1.5 sm:col-span-3">
                                            <Label htmlFor="p-nama-pemohon">Nama Pemohon (Pengaju)</Label>
                                            <Input
                                                id="p-nama-pemohon"
                                                value={form.data.pemohon_nama}
                                                onChange={(e) => form.setData('pemohon_nama', e.target.value)}
                                                placeholder="Nama lengkap yang mengajukan"
                                                required
                                            />
                                            {form.errors.pemohon_nama && <p className="text-destructive text-xs">{form.errors.pemohon_nama}</p>}
                                        </div>
                                    )}
                                    <div className="space-y-1.5">
                                        <Label htmlFor="p-telp-pemohon">Nomor Telepon Pemohon</Label>
                                        <Input
                                            id="p-telp-pemohon"
                                            value={form.data.pemohon_telepon}
                                            onChange={(e) => form.setData('pemohon_telepon', e.target.value)}
                                            placeholder="08..."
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
                                        />
                                    </div>
                                    <div className="space-y-1.5">
                                        <Label htmlFor="p-alamat-pemohon">Alamat Pemohon</Label>
                                        <Input
                                            id="p-alamat-pemohon"
                                            value={form.data.pemohon_alamat}
                                            onChange={(e) => form.setData('pemohon_alamat', e.target.value)}
                                            placeholder="Opsional..."
                                        />
                                    </div>
                                </div>
                            )}

                            <div className="border-border space-y-3 border-t pt-4">
                                <h2 className="text-foreground text-base font-semibold">2. Rincian Program, Sumber Dana &amp; Perihal</h2>

                                <div className="grid gap-3 sm:grid-cols-2">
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
                                            <SelectTrigger id="p-program">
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
                                        <Label htmlFor="p-kegiatan">Kegiatan</Label>
                                        <Select value={form.data.kegiatan_id || 'kosong'} onValueChange={(v) => form.setData('kegiatan_id', v === 'kosong' ? '' : v)}>
                                            <SelectTrigger id="p-kegiatan">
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

                                <div className="grid gap-3 sm:grid-cols-3">
                                    <div className="space-y-1.5">
                                        <Label htmlFor="p-sumber">Sumber Dana (Opsional di Awal)</Label>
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
                                            <SelectTrigger id="p-sumber">
                                                <SelectValue />
                                            </SelectTrigger>
                                            <SelectContent>
                                                <SelectItem value="belum">Ditentukan Kepala Bagian</SelectItem>
                                                {sumber_dana_list.map((s) => (
                                                    <SelectItem key={s.id} value={String(s.id)}>
                                                        {s.nama} ({formatRupiah(s.saldo_tersedia, true)})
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
                                            <SelectTrigger id="p-asnaf">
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

                                <div className="grid gap-3 sm:grid-cols-3">
                                    <div className="space-y-1.5 sm:col-span-2">
                                        <Label htmlFor="p-perihal">Perihal Permohonan</Label>
                                        <Input
                                            id="p-perihal"
                                            value={form.data.perihal}
                                            onChange={(e) => form.setData('perihal', e.target.value)}
                                            placeholder="Contoh: Bantuan biaya pengobatan rawat inap / renovasi madrasah"
                                            required
                                        />
                                        {form.errors.perihal && <p className="text-destructive text-xs">{form.errors.perihal}</p>}
                                    </div>
                                    <div className="space-y-1.5">
                                        <Label htmlFor="p-jumlah-pm">Jumlah Penerima Manfaat (PM)</Label>
                                        <Input
                                            id="p-jumlah-pm"
                                            type="number"
                                            min={1}
                                            value={form.data.jumlah_pm}
                                            onChange={(e) => form.setData('jumlah_pm', Math.max(1, Number(e.target.value) || 1))}
                                            required
                                        />
                                    </div>
                                </div>

                                <div className="space-y-1.5">
                                    <Label htmlFor="p-uraian">Keterangan Tambahan</Label>
                                    <textarea
                                        id="p-uraian"
                                        rows={3}
                                        value={form.data.uraian}
                                        onChange={(e) => form.setData('uraian', e.target.value)}
                                        placeholder="Catatan kondisi lapangan, rekomendasi, atau informasi pendukung lain..."
                                        className="border-border-strong bg-card text-foreground placeholder:text-muted-foreground focus-visible:ring-ring w-full rounded-md border px-3 py-2 text-sm focus-visible:ring-2 focus-visible:outline-hidden"
                                    />
                                </div>

                                <div className="space-y-2">
                                    <div className="flex flex-wrap items-center justify-between gap-2">
                                        <Label htmlFor="p-berkas">Upload Berkas Persyaratan (PDF, JPG, PNG maks. 5 MB)</Label>
                                        <label
                                            htmlFor="p-berkas"
                                            className="border-border-strong hover:bg-surface-subtle inline-flex cursor-pointer items-center gap-1.5 rounded-md border px-3 py-1.5 text-xs font-medium"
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
                                        />
                                    </div>
                                )}
                            </div>
                        </section>

                        <section className="bg-card border-border space-y-4 rounded-2xl border p-5">
                            <div className="flex items-center justify-between gap-2">
                                <h2 className="text-foreground text-base font-semibold">3. Data Penerima Manfaat</h2>
                            </div>

                            <div className="grid grid-cols-2 gap-2">
                                <Button
                                    type="button"
                                    variant={modeInputPm === 'satuan' ? 'default' : 'outline'}
                                    size="sm"
                                    onClick={() => {
                                        setModeInputPm('satuan');
                                        form.setData('jumlah_pm', 1);
                                    }}
                                >
                                    Input Satuan (1 Orang)
                                </Button>
                                <Button
                                    type="button"
                                    variant={modeInputPm === 'excel' ? 'default' : 'outline'}
                                    size="sm"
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

                            {modeInputPm === 'satuan' ? (
                                <div className="space-y-3">
                                    <div className="flex gap-2 text-xs">
                                        <button
                                            type="button"
                                            onClick={() => setModeSatuan('terdaftar')}
                                            className={`rounded-md border px-2.5 py-1.5 font-medium ${modeSatuan === 'terdaftar' ? 'border-primary bg-primary-soft text-primary' : 'border-border text-muted-foreground'}`}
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
                                            className={`inline-flex items-center gap-1 rounded-md border px-2.5 py-1.5 font-medium ${modeSatuan === 'baru' ? 'border-primary bg-primary-soft text-primary' : 'border-border text-muted-foreground'}`}
                                        >
                                            <UserPlus className="h-3.5 w-3.5" aria-hidden="true" />
                                            <span>Input Penerima Baru</span>
                                        </button>
                                    </div>

                                    {modeSatuan === 'terdaftar' ? (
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
                                    ) : (
                                        <div className="space-y-3">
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
                                                    required={modeInputPm === 'satuan'}
                                                />
                                            </div>
                                            <div className="space-y-1.5">
                                                <Label htmlFor="pm-nik">NIK (16 Digit)</Label>
                                                <InputNIK
                                                    id="pm-nik"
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
                                            </div>
                                            <div className="space-y-1.5">
                                                <Label htmlFor="pm-telp">Nomor Telepon / HP (Opsional)</Label>
                                                <Input
                                                    id="pm-telp"
                                                    value={pmSatuan.telepon ?? ''}
                                                    onChange={(e) => setPmSatuan((prev) => ({ ...prev, telepon: e.target.value }))}
                                                    placeholder="08..."
                                                />
                                            </div>
                                            <div className="grid gap-2 sm:grid-cols-2">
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
                                                        <SelectTrigger id="pm-kec">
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
                                            </div>
                                            <div className="space-y-1.5">
                                                <Label htmlFor="pm-alamat">Alamat Lengkap</Label>
                                                <Input
                                                    id="pm-alamat"
                                                    value={pmSatuan.alamat}
                                                    onChange={(e) => setPmSatuan((prev) => ({ ...prev, alamat: e.target.value }))}
                                                    placeholder="Kp. / Jl. / RT / RW..."
                                                />
                                            </div>
                                        </div>
                                    )}

                                    {/* Riwayat Bantuan Penerima Manfaat */}
                                    <div className="border-border bg-surface-subtle rounded-xl border p-3.5 text-xs">
                                        <div className="flex items-center gap-1.5 font-semibold">
                                            <History className="text-primary h-4 w-4" aria-hidden="true" />
                                            <span>Riwayat Bantuan Penerima Manfaat</span>
                                        </div>
                                        {memuatRiwayat && <p className="text-muted-foreground mt-2">Memeriksa riwayat bantuan...</p>}
                                        {!memuatRiwayat && !riwayatSatuan && (
                                            <p className="text-muted-foreground mt-1.5">
                                                Pilih penerima terdaftar atau masukkan 16 digit NIK untuk melihat riwayat bantuan sebelumnya.
                                            </p>
                                        )}
                                        {!memuatRiwayat && riwayatSatuan && riwayatSatuan.jumlah_riwayat === 0 && (
                                            <div className="text-success mt-2 flex items-center gap-1.5">
                                                <CheckCircle2 className="h-3.5 w-3.5 shrink-0" aria-hidden="true" />
                                                <span>Belum pernah tercatat menerima bantuan sebelumnya.</span>
                                            </div>
                                        )}
                                        {!memuatRiwayat && riwayatSatuan && riwayatSatuan.jumlah_riwayat > 0 && (
                                            <div className="mt-2 space-y-2">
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
                                    </div>
                                </div>
                            ) : (
                                <div className="space-y-3">
                                    <div className="border-border bg-surface-subtle space-y-2 rounded-xl border p-3 text-xs">
                                        <p className="text-foreground font-medium">Impor Banyak Penerima Manfaat via Excel</p>
                                        <p className="text-muted-foreground">
                                            Unduh template resmi berkolom Nama, NIK, Alamat, Desa, dan Kecamatan lalu unggah kembali di sini.
                                        </p>
                                        <div className="flex flex-wrap gap-2 pt-1">
                                            <Button asChild type="button" variant="outline" size="sm" className="h-8 gap-1.5">
                                                <a href={route('distribusi.permohonan.template-penerima')}>
                                                    <FileDown className="h-3.5 w-3.5" aria-hidden="true" />
                                                    <span>Unduh Template Excel</span>
                                                </a>
                                            </Button>
                                            <label
                                                htmlFor="upload-pm-excel"
                                                className="bg-primary text-primary-foreground hover:bg-primary/90 inline-flex h-8 cursor-pointer items-center gap-1.5 rounded-md px-3 text-xs font-medium"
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
                                        <div className="border-border rounded-xl border p-3 text-xs">
                                            <p className="font-semibold">
                                                Pratinjau: {ringkasanExcel.total_baris} baris · {ringkasanExcel.valid} valid ·{' '}
                                                {ringkasanExcel.bermasalah} perlu dicek · {ringkasanExcel.pernah_dibantu} punya riwayat bantuan
                                            </p>
                                        </div>
                                    )}

                                    {barisExcel.length === 0 ? (
                                        <EmptyState
                                            title="Belum Ada Data Excel Diunggah"
                                            description="Unggah template Excel yang sudah diisi untuk menampilkan pratinjau penerima manfaat dan riwayat bantuannya."
                                        />
                                    ) : (
                                        <div className="border-border max-h-80 divide-y overflow-y-auto rounded-xl border text-xs">
                                            {barisExcel.map((b, idx) => (
                                                <div key={`${b.nama}-${idx}`} className="space-y-1 p-2.5">
                                                    <div className="flex items-start justify-between gap-2">
                                                        <div>
                                                            <p className="text-foreground font-semibold">{b.nama}</p>
                                                            <p className="text-muted-foreground">
                                                                {b.nik_masked ?? 'Tanpa NIK'} · {b.desa_nama || '-'}, {b.kecamatan_nama || '-'}
                                                            </p>
                                                        </div>
                                                        <Button
                                                            type="button"
                                                            variant="ghost"
                                                            size="sm"
                                                            className="text-destructive h-7 px-1.5"
                                                            onClick={() => hapusBarisExcel(idx)}
                                                        >
                                                            <Trash2 className="h-3.5 w-3.5" aria-hidden="true" />
                                                        </Button>
                                                    </div>
                                                    {b.galat && b.galat.length > 0 && (
                                                        <p className="text-destructive font-medium">{b.galat.join(', ')}</p>
                                                    )}
                                                    {(b.jumlah_riwayat ?? 0) > 0 && (
                                                        <StatusBadge
                                                            status="warning"
                                                            variant="warning"
                                                            label={`Pernah dibantu ${b.jumlah_riwayat}x (${formatRupiah(b.total_bantuan_sebelumnya ?? 0)})`}
                                                        />
                                                    )}
                                                </div>
                                            ))}
                                        </div>
                                    )}
                                </div>
                            )}
                        </section>
                    </div>

                    {daftarGalat.length > 0 && (
                        <div role="alert" className="border-destructive/40 bg-destructive-soft text-destructive rounded-xl border p-4 text-xs">
                            <p className="font-semibold">Periksa kembali data pengajuan berikut:</p>
                            <ul className="mt-1 list-disc pl-4">
                                {daftarGalat.map((pesan) => (
                                    <li key={pesan}>{pesan}</li>
                                ))}
                            </ul>
                        </div>
                    )}

                    <div className="flex flex-wrap items-center justify-end gap-3">
                        <Button asChild type="button" variant="outline">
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
                        <Button type="submit" className="gap-1.5" disabled={form.processing}>
                            {modeEdit ? <Save className="h-4 w-4" aria-hidden="true" /> : <Plus className="h-4 w-4" aria-hidden="true" />}
                            <span>
                                {form.processing
                                    ? 'Menyimpan...'
                                    : modeEdit
                                      ? 'Simpan Perbaikan & Ajukan Ulang'
                                      : 'Simpan & Teruskan ke Kepala Bagian'}
                            </span>
                        </Button>
                    </div>
                </form>
            </div>
        </AppLayout>
    );
}
