import { EmptyState, InputNIK, InputTelepon, StatusBadge } from '@/components/app';
import InputError from '@/components/input-error';
import { FotoProfilCropDialog } from '@/components/profil/foto-profil-crop-dialog';
import { Avatar, AvatarFallback, AvatarImage } from '@/components/ui/avatar';
import { Button } from '@/components/ui/button';
import { DatePicker } from '@/components/ui/calendar';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';
import { useInitials } from '@/hooks/use-initials';
import StandaloneAccountLayout from '@/layouts/standalone-account-layout';
import { Transition } from '@headlessui/react';
import { Head, Link, router, useForm } from '@inertiajs/react';
import {
    AlertTriangle,
    ArrowRight,
    Briefcase,
    Building2,
    Camera,
    CheckCircle2,
    Download,
    ExternalLink,
    FileText,
    History,
    Inbox,
    KeyRound,
    Palette,
    ShieldCheck,
    Trash2,
} from 'lucide-react';
import * as React from 'react';

interface PeranItem {
    kode: string;
    nama: string;
    bidang_utama: string | null;
}

interface BidangAksesItem {
    kode: string;
    nama: string;
    warna: string;
    url: string;
}

interface RiwayatLoginItem {
    id: number;
    identitas: string;
    ip_address: string | null;
    user_agent: string | null;
    hasil: string;
    waktu: string | null;
}

interface DisposisiRingkasItem {
    id: number;
    surat_masuk_id: number;
    nomor_agenda: string;
    pengirim: string;
    perihal: string;
    sifat: string;
    dari: string;
    instruksi: string;
    tenggat: string | null;
}

interface InfoUpz {
    id: number;
    kode: string;
    nama: string;
    jenis: string;
    ketua: string;
    pic_nama: string;
    pic_telepon: string;
    alamat: string;
    desa: string | null;
    kecamatan: string | null;
    aktif: boolean;
    sk: {
        nomor: string;
        berlaku_mulai: string;
        berlaku_sampai: string;
        status_berlaku: string;
        sisa_hari: number;
    } | null;
}

interface DokumenAmilSaya {
    id: number;
    jenis: string;
    jenis_label: string;
    judul: string;
    nomor_dokumen: string | null;
    tanggal_terbit: string | null;
    berlaku_mulai: string | null;
    berlaku_sampai: string | null;
    adalah_sk_aktif: boolean;
    status_berlaku: {
        kode: string;
        label: string;
        sisa_hari: number | null;
        berlaku_sampai: string | null;
        nomor: string | null;
    };
    punya_berkas: boolean;
    nama_berkas: string | null;
    berkas_lihat_url: string | null;
    berkas_unduh_url: string | null;
}

interface Props {
    mustVerifyEmail: boolean;
    status?: string;
    profil: {
        avatar_url: string | null;
        punya_foto: boolean;
        nik_masked: string | null;
        punya_nik: boolean;
        tempat_lahir: string;
        tanggal_lahir: string;
        jenis_kelamin: string;
        jenis_kelamin_label: string | null;
        telepon: string;
        alamat: string;
        pendidikan_terakhir: string;
        nip: string | null;
        jabatan: string | null;
        bidang_id: number | null;
        bidang_nama: string | null;
        status_kepegawaian: string | null;
        status_kepegawaian_label: string | null;
        status_aktif?: string | null;
        status_aktif_label?: string | null;
        tanggal_masuk: string | null;
        nomor_sk: string | null;
        status_sk?: {
            kode: string;
            label: string;
            berlaku_sampai: string | null;
        } | null;
        tertaut_sdm?: boolean;
        amil_id?: number | null;
    };
    dokumen_amil?: DokumenAmilSaya[];
    akun: {
        id: number;
        name: string;
        username: string | null;
        email: string;
        email_verified_at: string | null;
        status: string;
        peran_daftar: PeranItem[];
        bidang_akses: BidangAksesItem[];
        adalah_upz: boolean;
        admin_sistem: boolean;
        boleh_akses_sdm?: boolean;
        wajib_2fa: boolean;
        two_factor_aktif: boolean;
        last_login_at: string | null;
        created_at: string | null;
    };
    riwayat_login: RiwayatLoginItem[];
    disposisi_surat: {
        menunggu_count: number;
        daftar: DisposisiRingkasItem[];
        gunakan_rute_umum: boolean;
    };
    info_upz: InfoUpz | null;
    opsi: {
        pendidikan: string[];
        jenis_kelamin: { kode: string; nama: string }[];
        status_kepegawaian: { kode: string; nama: string }[];
    };
}

function ringkasUserAgent(ua: string | null): string {
    if (!ua) return 'Perangkat tidak diketahui';
    if (ua.includes('Edg/')) return 'Microsoft Edge';
    if (ua.includes('Chrome/')) return 'Google Chrome';
    if (ua.includes('Firefox/')) return 'Mozilla Firefox';
    if (ua.includes('Safari/') && !ua.includes('Chrome/')) return 'Safari';
    return ua.slice(0, 48);
}

export default function ProfilIndex({
    mustVerifyEmail,
    status,
    profil,
    dokumen_amil = [],
    akun,
    riwayat_login,
    disposisi_surat,
    info_upz,
    opsi,
}: Props) {
    const getInitials = useInitials();
    const inputFotoRef = React.useRef<HTMLInputElement>(null);
    const [berkasCrop, setBerkasCrop] = React.useState<File | null>(null);
    const [mengunggahFoto, setMengunggahFoto] = React.useState(false);
    const [galatFoto, setGalatFoto] = React.useState<string | null>(null);

    const { data, setData, patch, errors, processing, recentlySuccessful } = useForm<{
        name: string;
        email: string;
        telepon: string;
        nik: string;
        hapus_nik: boolean;
        tempat_lahir: string;
        tanggal_lahir: string;
        jenis_kelamin: string;
        pendidikan_terakhir: string;
        alamat: string;
    }>({
        name: akun.name,
        email: akun.email,
        telepon: profil.telepon ?? '',
        nik: '',
        hapus_nik: false,
        tempat_lahir: profil.tempat_lahir ?? '',
        tanggal_lahir: profil.tanggal_lahir ?? '',
        jenis_kelamin: profil.jenis_kelamin ?? '',
        pendidikan_terakhir: profil.pendidikan_terakhir ?? '',
        alamat: profil.alamat ?? '',
    });

    const simpanBiodata = (e: React.FormEvent) => {
        e.preventDefault();
        patch(route('profile.update'), {
            preserveScroll: true,
            onSuccess: () => {
                setData('nik', '');
                setData('hapus_nik', false);
            },
        });
    };

    const tanganiPilihFoto = (e: React.ChangeEvent<HTMLInputElement>) => {
        const berkas = e.target.files?.[0];
        if (inputFotoRef.current) {
            inputFotoRef.current.value = '';
        }
        if (!berkas) return;

        const tipeDiizinkan = ['image/jpeg', 'image/png', 'image/webp'];
        if (!tipeDiizinkan.includes(berkas.type)) {
            setGalatFoto('Format foto harus JPG, PNG, atau WebP.');
            return;
        }

        if (berkas.size > 10 * 1024 * 1024) {
            setGalatFoto('Ukuran berkas foto sebelum dipotong maksimal 10 MB.');
            return;
        }

        setGalatFoto(null);
        setBerkasCrop(berkas);
    };

    const unggahFotoHasilCrop = (berkasHasil: File) => {
        setGalatFoto(null);
        setMengunggahFoto(true);

        router.post(
            route('profile.foto.store'),
            { foto: berkasHasil },
            {
                forceFormData: true,
                preserveScroll: true,
                onSuccess: () => {
                    setBerkasCrop(null);
                },
                onError: (err) => {
                    setGalatFoto(err.foto ?? 'Gagal mengunggah foto profil.');
                    setBerkasCrop(null);
                },
                onFinish: () => {
                    setMengunggahFoto(false);
                },
            },
        );
    };

    const tanganiHapusFoto = () => {
        setGalatFoto(null);
        setMengunggahFoto(true);
        router.delete(route('profile.foto.destroy'), {
            preserveScroll: true,
            onFinish: () => setMengunggahFoto(false),
        });
    };

    const peranUtamaLabel = akun.peran_daftar
        .filter((p) => p.kode !== 'amil' || akun.peran_daftar.length === 1)
        .map((p) => p.nama)
        .join(', ');

    const hariIniIso = new Date().toISOString().slice(0, 10);

    return (
        <StandaloneAccountLayout judulBagian="Profil Pengguna">
            <Head title="Profil Pengguna" />

            <div className="space-y-6">
                <section className="bg-card border-border rounded-2xl border p-5 shadow-xs sm:p-6">
                    <div className="flex flex-col gap-5 sm:flex-row sm:items-center sm:justify-between">
                        <div className="flex min-w-0 flex-col gap-4 sm:flex-row sm:items-center">
                            <div className="relative flex shrink-0 items-center gap-4">
                                <Avatar className="border-border h-20 w-20 overflow-hidden rounded-full border sm:h-24 sm:w-24">
                                    <AvatarImage src={profil.avatar_url ?? undefined} alt={akun.name} />
                                    <AvatarFallback className="bg-primary-soft text-primary-hover text-xl font-semibold">
                                        {getInitials(akun.name)}
                                    </AvatarFallback>
                                </Avatar>

                                <input
                                    ref={inputFotoRef}
                                    type="file"
                                    accept="image/jpeg,image/png,image/webp"
                                    className="sr-only"
                                    aria-label="Pilih foto profil baru"
                                    onChange={tanganiPilihFoto}
                                />
                            </div>

                            <div className="min-w-0 space-y-1.5">
                                <div className="flex flex-wrap items-center gap-2">
                                    <h1 className="font-display text-foreground truncate text-[22px] leading-[30px] font-semibold">
                                        {akun.name}
                                    </h1>
                                    <StatusBadge
                                        status={akun.status}
                                        variant={akun.status === 'aktif' ? 'final' : 'danger'}
                                        label={akun.status === 'aktif' ? 'Aktif' : 'Nonaktif'}
                                    />
                                </div>

                                <p className="text-muted-foreground text-sm">
                                    {akun.adalah_upz
                                        ? info_upz
                                            ? `${info_upz.nama} (${info_upz.kode})`
                                            : 'Pengurus UPZ Eksternal'
                                        : [profil.jabatan || peranUtamaLabel || 'Amil BAZNAS', profil.bidang_nama]
                                              .filter(Boolean)
                                              .join(' · ')}
                                </p>

                                <div className="text-muted-foreground flex flex-wrap items-center gap-x-4 gap-y-1 text-xs">
                                    <span>Username: @{akun.username ?? '-'}</span>
                                    <span>Surel: {akun.email}</span>
                                    {akun.last_login_at && <span>Login terakhir: {akun.last_login_at}</span>}
                                </div>
                            </div>
                        </div>

                        <div className="flex flex-wrap items-center gap-2">
                            <Button
                                type="button"
                                variant="outline"
                                size="sm"
                                disabled={mengunggahFoto}
                                onClick={() => inputFotoRef.current?.click()}
                                className="border-border-strong h-11 gap-1.5 sm:h-9"
                            >
                                <Camera className="h-4 w-4" aria-hidden="true" />
                                <span>{mengunggahFoto ? 'Mengunggah...' : profil.punya_foto ? 'Ganti Foto' : 'Unggah Foto'}</span>
                            </Button>

                            {profil.punya_foto && (
                                <Button
                                    type="button"
                                    variant="ghost"
                                    size="sm"
                                    disabled={mengunggahFoto}
                                    onClick={tanganiHapusFoto}
                                    className="text-destructive hover:text-destructive h-11 gap-1.5 sm:h-9"
                                >
                                    <Trash2 className="h-4 w-4" aria-hidden="true" />
                                    <span>Hapus Foto</span>
                                </Button>
                            )}
                        </div>
                    </div>

                    {galatFoto && (
                        <p role="alert" className="text-destructive mt-3 text-xs font-medium">
                            {galatFoto}
                        </p>
                    )}
                </section>

                {akun.wajib_2fa && !akun.two_factor_aktif && (
                    <div
                        role="alert"
                        className="bg-warning-soft border-warning/30 text-warning flex flex-col items-start justify-between gap-3 rounded-xl border px-4 py-3 text-sm sm:flex-row sm:items-center"
                    >
                        <div className="flex items-start gap-2.5">
                            <AlertTriangle className="mt-0.5 h-4 w-4 shrink-0" aria-hidden="true" />
                            <span>Peran Anda wajib mengaktifkan Autentikasi Dua Faktor (2FA) untuk menjaga keamanan akses sistem.</span>
                        </div>
                        <Button asChild size="sm" variant="outline" className="border-warning/40 bg-card text-foreground h-10 shrink-0 sm:h-9">
                            <Link href="/settings/two-factor">Aktifkan 2FA Sekarang</Link>
                        </Button>
                    </div>
                )}

                <div className="grid grid-cols-1 gap-6 lg:grid-cols-12">
                    <div className="space-y-6 lg:col-span-4">
                        <section className="bg-card border-border space-y-4 rounded-2xl border p-5 shadow-xs">
                            <div className="flex items-center justify-between gap-2">
                                <h2 className="text-foreground text-base font-semibold">Peran &amp; Kewenangan</h2>
                                <ShieldCheck className="text-muted-foreground h-4 w-4" aria-hidden="true" />
                            </div>

                            <div className="space-y-2">
                                <p className="text-muted-foreground text-xs font-medium">Peran Terdaftar</p>
                                <div className="flex flex-wrap gap-1.5">
                                    {akun.peran_daftar.map((p) => (
                                        <span
                                            key={p.kode}
                                            className="bg-surface-subtle border-border text-foreground rounded-md border px-2 py-1 text-xs font-medium"
                                        >
                                            {p.nama}
                                        </span>
                                    ))}
                                </div>
                            </div>

                            <div className="border-border space-y-2 border-t pt-3">
                                <p className="text-muted-foreground text-xs font-medium">Modul Bidang yang Dapat Diakses</p>
                                {akun.bidang_akses.length === 0 ? (
                                    <p className="text-muted-foreground text-xs">
                                        Akun belum memiliki akses modul bidang. Hubungi Administrator Sistem bila diperlukan.
                                    </p>
                                ) : (
                                    <ul className="space-y-1.5">
                                        {akun.bidang_akses.map((b) => (
                                            <li key={b.kode}>
                                                <Link
                                                    href={b.url}
                                                    className="bg-surface-subtle hover:bg-muted border-border flex min-h-10 items-center justify-between gap-2 rounded-lg border px-3 py-2 text-xs font-medium transition-colors"
                                                >
                                                    <span className="flex min-w-0 items-center gap-2">
                                                        <span
                                                            className="h-2.5 w-2.5 shrink-0 rounded-full"
                                                            style={{ backgroundColor: b.warna }}
                                                            aria-hidden="true"
                                                        />
                                                        <span className="text-foreground truncate">{b.nama}</span>
                                                    </span>
                                                    <ArrowRight className="text-muted-foreground h-3.5 w-3.5 shrink-0" aria-hidden="true" />
                                                </Link>
                                            </li>
                                        ))}
                                    </ul>
                                )}
                            </div>

                            <div className="border-border space-y-2 border-t pt-3">
                                <p className="text-muted-foreground text-xs font-medium">Keamanan &amp; Preferensi Akun</p>
                                <div className="flex items-center justify-between text-xs">
                                    <span className="text-muted-foreground">Autentikasi 2FA</span>
                                    <StatusBadge
                                        status={akun.two_factor_aktif ? 'aktif' : 'nonaktif'}
                                        variant={akun.two_factor_aktif ? 'final' : 'draft'}
                                        label={akun.two_factor_aktif ? 'Aktif' : 'Belum Aktif'}
                                    />
                                </div>
                                <div className="grid grid-cols-1 gap-2 pt-1">
                                    <Button asChild variant="outline" size="sm" className="border-border-strong h-10 justify-start gap-2 sm:h-9">
                                        <Link href="/settings/password">
                                            <KeyRound className="h-4 w-4" aria-hidden="true" />
                                            <span>Ubah Kata Sandi</span>
                                        </Link>
                                    </Button>
                                    <Button asChild variant="outline" size="sm" className="border-border-strong h-10 justify-start gap-2 sm:h-9">
                                        <Link href="/settings/two-factor">
                                            <ShieldCheck className="h-4 w-4" aria-hidden="true" />
                                            <span>Kelola Autentikasi 2FA</span>
                                        </Link>
                                    </Button>
                                    <Button asChild variant="outline" size="sm" className="border-border-strong h-10 justify-start gap-2 sm:h-9">
                                        <Link href="/settings/appearance">
                                            <Palette className="h-4 w-4" aria-hidden="true" />
                                            <span>Pengaturan Tampilan</span>
                                        </Link>
                                    </Button>
                                </div>
                            </div>
                        </section>

                        {!akun.adalah_upz && (
                            <section className="bg-card border-border space-y-4 rounded-2xl border p-5 shadow-xs">
                                <div className="flex items-center justify-between gap-2">
                                    <div className="flex items-center gap-2">
                                        <Inbox className="text-muted-foreground h-4 w-4" aria-hidden="true" />
                                        <h2 className="text-foreground text-base font-semibold">Disposisi Surat Saya</h2>
                                    </div>
                                    {disposisi_surat.menunggu_count > 0 && (
                                        <span className="bg-warning-soft text-warning rounded-full px-2 py-0.5 text-xs font-semibold tabular-nums">
                                            {disposisi_surat.menunggu_count} menunggu
                                        </span>
                                    )}
                                </div>

                                {disposisi_surat.daftar.length === 0 ? (
                                    <p className="text-muted-foreground text-xs">
                                        Tidak ada disposisi surat masuk yang menunggu tindak lanjut Anda saat ini.
                                    </p>
                                ) : (
                                    <ul className="space-y-2">
                                        {disposisi_surat.daftar.map((item) => (
                                            <li key={item.id}>
                                                <Link
                                                    href={
                                                        disposisi_surat.gunakan_rute_umum
                                                            ? route('umum.surat.masuk.show', item.surat_masuk_id)
                                                            : route('disposisi-surat.show', item.surat_masuk_id)
                                                    }
                                                    className="bg-surface-subtle hover:bg-muted border-border block rounded-lg border p-3 transition-colors"
                                                >
                                                    <div className="flex items-center justify-between gap-2">
                                                        <span className="text-foreground text-xs font-semibold">{item.nomor_agenda}</span>
                                                        {item.tenggat && (
                                                            <span className="text-muted-foreground text-[11px] tabular-nums">
                                                                Tenggat {item.tenggat}
                                                            </span>
                                                        )}
                                                    </div>
                                                    <p className="text-foreground mt-1 line-clamp-1 text-xs font-medium">{item.perihal}</p>
                                                    <p className="text-muted-foreground mt-0.5 line-clamp-1 text-[11px]">
                                                        Dari {item.dari}: {item.instruksi}
                                                    </p>
                                                </Link>
                                            </li>
                                        ))}
                                    </ul>
                                )}

                                <Button asChild variant="outline" size="sm" className="border-border-strong h-10 w-full justify-between sm:h-9">
                                    <Link
                                        href={
                                            disposisi_surat.gunakan_rute_umum
                                                ? route('umum.surat.masuk.index', { disposisi_saya: 1 })
                                                : route('disposisi-surat.index')
                                        }
                                    >
                                        <span>Buka Daftar Disposisi Surat</span>
                                        <ArrowRight className="h-4 w-4" aria-hidden="true" />
                                    </Link>
                                </Button>
                            </section>
                        )}
                    </div>

                    <div className="space-y-6 lg:col-span-8">
                        <section className="bg-card border-border rounded-2xl border p-5 shadow-xs sm:p-6">
                            <div className="mb-5">
                                <h2 className="text-foreground text-base font-semibold">Biodata Pribadi</h2>
                                <p className="text-muted-foreground mt-1 text-xs">
                                    Anda dapat memperbarui informasi kontak dan identitas pribadi Anda secara mandiri.
                                </p>
                            </div>

                            <form onSubmit={simpanBiodata} className="space-y-5">
                                <div className="grid grid-cols-1 gap-4 sm:grid-cols-2">
                                    <div className="space-y-1.5">
                                        <Label htmlFor="profil-name">Nama Lengkap (wajib)</Label>
                                        <Input
                                            id="profil-name"
                                            value={data.name}
                                            onChange={(e) => setData('name', e.target.value)}
                                            required
                                            autoComplete="name"
                                            placeholder="Nama lengkap"
                                            className="h-9"
                                        />
                                        <InputError message={errors.name} />
                                    </div>

                                    <div className="space-y-1.5">
                                        <Label htmlFor="profil-email">Alamat Surel (wajib)</Label>
                                        <Input
                                            id="profil-email"
                                            type="email"
                                            value={data.email}
                                            onChange={(e) => setData('email', e.target.value)}
                                            required
                                            autoComplete="username"
                                            placeholder="email@baznascianjur.or.id"
                                            className="h-9"
                                        />
                                        <InputError message={errors.email} />
                                    </div>
                                </div>

                                {mustVerifyEmail && akun.email_verified_at === null && (
                                    <div className="bg-surface-subtle border-border rounded-lg border p-3 text-xs">
                                        <p className="text-foreground">
                                            Alamat surel Anda belum terverifikasi.{' '}
                                            <Link
                                                href={route('verification.send')}
                                                method="post"
                                                as="button"
                                                className="text-primary font-medium underline"
                                            >
                                                Kirim ulang tautan verifikasi.
                                            </Link>
                                        </p>
                                        {status === 'verification-link-sent' && (
                                            <p className="text-success mt-1 font-medium">
                                                Tautan verifikasi baru telah dikirim ke alamat surel Anda.
                                            </p>
                                        )}
                                    </div>
                                )}

                                <div className="grid grid-cols-1 gap-4 sm:grid-cols-2">
                                    <InputTelepon
                                        id="profil-telepon"
                                        label="Nomor Telepon / WhatsApp"
                                        value={data.telepon}
                                        onChange={(val) => setData('telepon', val)}
                                        placeholder="08..."
                                        error={errors.telepon}
                                    />

                                    <div className="space-y-1.5">
                                        <InputNIK
                                            id="profil-nik"
                                            label="NIK (16 digit)"
                                            value={data.nik}
                                            onChange={(val) => {
                                                setData('nik', val);
                                                if (val.length > 0 && data.hapus_nik) {
                                                    setData('hapus_nik', false);
                                                }
                                            }}
                                            error={errors.nik}
                                            helperText={
                                                profil.nik_masked && !data.hapus_nik
                                                    ? `NIK tersimpan: ${profil.nik_masked}. Isi 16 digit baru jika ingin mengganti.`
                                                    : 'Disimpan terenkripsi untuk perlindungan data pribadi.'
                                            }
                                        />
                                        {profil.punya_nik && !data.hapus_nik && data.nik.length === 0 && (
                                            <button
                                                type="button"
                                                onClick={() => setData('hapus_nik', true)}
                                                className="text-destructive text-xs font-medium hover:underline"
                                            >
                                                Hapus NIK tersimpan
                                            </button>
                                        )}
                                        {data.hapus_nik && (
                                            <p className="text-warning text-xs">
                                                NIK tersimpan akan dihapus saat Anda menekan Simpan Perubahan.{' '}
                                                <button
                                                    type="button"
                                                    onClick={() => setData('hapus_nik', false)}
                                                    className="text-foreground underline"
                                                >
                                                    Batalkan
                                                </button>
                                            </p>
                                        )}
                                    </div>
                                </div>

                                <div className="grid grid-cols-1 gap-4 sm:grid-cols-2">
                                    <div className="space-y-1.5">
                                        <Label htmlFor="profil-tempat-lahir">Tempat Lahir</Label>
                                        <Input
                                            id="profil-tempat-lahir"
                                            value={data.tempat_lahir}
                                            onChange={(e) => setData('tempat_lahir', e.target.value)}
                                            placeholder="Cianjur"
                                            className="h-9"
                                        />
                                        <InputError message={errors.tempat_lahir} />
                                    </div>

                                    <div className="space-y-1.5">
                                        <Label htmlFor="profil-tanggal-lahir">Tanggal Lahir</Label>
                                        <DatePicker
                                            id="profil-tanggal-lahir"
                                            value={data.tanggal_lahir}
                                            onChange={(v) => setData('tanggal_lahir', v)}
                                            max={hariIniIso}
                                            clearable
                                            placeholder="dd/mm/yyyy"
                                        />
                                        <InputError message={errors.tanggal_lahir} />
                                    </div>
                                </div>

                                <div className="grid grid-cols-1 gap-4 sm:grid-cols-2">
                                    <div className="space-y-1.5">
                                        <Label htmlFor="profil-jenis-kelamin">Jenis Kelamin</Label>
                                        <Select
                                            value={data.jenis_kelamin || '__kosong__'}
                                            onValueChange={(v) => setData('jenis_kelamin', v === '__kosong__' ? '' : v)}
                                        >
                                            <SelectTrigger id="profil-jenis-kelamin" className="h-9">
                                                <SelectValue placeholder="Pilih jenis kelamin" />
                                            </SelectTrigger>
                                            <SelectContent>
                                                <SelectItem value="__kosong__">Belum diisi</SelectItem>
                                                {opsi.jenis_kelamin.map((jk) => (
                                                    <SelectItem key={jk.kode} value={jk.kode}>
                                                        {jk.nama}
                                                    </SelectItem>
                                                ))}
                                            </SelectContent>
                                        </Select>
                                        <InputError message={errors.jenis_kelamin} />
                                    </div>

                                    <div className="space-y-1.5">
                                        <Label htmlFor="profil-pendidikan">Pendidikan Terakhir</Label>
                                        <Select
                                            value={data.pendidikan_terakhir || '__kosong__'}
                                            onValueChange={(v) => setData('pendidikan_terakhir', v === '__kosong__' ? '' : v)}
                                        >
                                            <SelectTrigger id="profil-pendidikan" className="h-9">
                                                <SelectValue placeholder="Pilih pendidikan terakhir" />
                                            </SelectTrigger>
                                            <SelectContent>
                                                <SelectItem value="__kosong__">Belum diisi</SelectItem>
                                                {opsi.pendidikan.map((p) => (
                                                    <SelectItem key={p} value={p}>
                                                        {p}
                                                    </SelectItem>
                                                ))}
                                            </SelectContent>
                                        </Select>
                                        <InputError message={errors.pendidikan_terakhir} />
                                    </div>
                                </div>

                                <div className="space-y-1.5">
                                    <Label htmlFor="profil-alamat">Alamat Domisili</Label>
                                    <textarea
                                        id="profil-alamat"
                                        rows={3}
                                        value={data.alamat}
                                        onChange={(e) => setData('alamat', e.target.value)}
                                        placeholder="Alamat lengkap tempat tinggal saat ini"
                                        className="border-input bg-background focus-visible:ring-ring w-full rounded-md border px-3 py-2 text-sm focus-visible:ring-2 focus-visible:outline-hidden"
                                    />
                                    <InputError message={errors.alamat} />
                                </div>

                                <div className="flex flex-wrap items-center gap-3 pt-1">
                                    <Button type="submit" disabled={processing} className="h-11 sm:h-9">
                                        {processing ? 'Menyimpan...' : 'Simpan Perubahan'}
                                    </Button>

                                    <Transition
                                        show={recentlySuccessful}
                                        enter="transition ease-in-out"
                                        enterFrom="opacity-0"
                                        leave="transition ease-in-out"
                                        leaveTo="opacity-0"
                                    >
                                        <span className="text-success inline-flex items-center gap-1.5 text-sm font-medium">
                                            <CheckCircle2 className="h-4 w-4" aria-hidden="true" />
                                            <span>Tersimpan</span>
                                        </span>
                                    </Transition>
                                </div>
                            </form>
                        </section>

                        {akun.adalah_upz ? (
                            <section className="bg-card border-border rounded-2xl border p-5 shadow-xs sm:p-6">
                                <div className="mb-4 flex items-center justify-between gap-2">
                                    <div className="flex items-center gap-2">
                                        <Building2 className="text-muted-foreground h-4 w-4" aria-hidden="true" />
                                        <h2 className="text-foreground text-base font-semibold">Informasi UPZ &amp; Status SK</h2>
                                    </div>
                                    {info_upz && (
                                        <Button asChild variant="outline" size="sm" className="border-border-strong h-9 gap-1.5">
                                            <Link href={route('umum.upz.show', info_upz.id)}>
                                                <span>Detail UPZ</span>
                                                <ArrowRight className="h-3.5 w-3.5" aria-hidden="true" />
                                            </Link>
                                        </Button>
                                    )}
                                </div>

                                {!info_upz ? (
                                    <EmptyState
                                        title="Data UPZ Belum Tertaut"
                                        description="Akun pengurus UPZ Anda belum dihubungkan ke master data UPZ. Hubungi Administrator Sistem atau Bidang Umum."
                                    />
                                ) : (
                                    <dl className="grid grid-cols-1 gap-4 text-sm sm:grid-cols-2">
                                        <div>
                                            <dt className="text-muted-foreground text-xs">Kode &amp; Nama UPZ</dt>
                                            <dd className="text-foreground mt-0.5 font-medium">
                                                {info_upz.kode} · {info_upz.nama}
                                            </dd>
                                        </div>
                                        <div>
                                            <dt className="text-muted-foreground text-xs">Jenis UPZ</dt>
                                            <dd className="text-foreground mt-0.5 font-medium">{info_upz.jenis}</dd>
                                        </div>
                                        <div>
                                            <dt className="text-muted-foreground text-xs">Ketua UPZ</dt>
                                            <dd className="text-foreground mt-0.5">{info_upz.ketua || '-'}</dd>
                                        </div>
                                        <div>
                                            <dt className="text-muted-foreground text-xs">Penanggung Jawab (PIC)</dt>
                                            <dd className="text-foreground mt-0.5">
                                                {info_upz.pic_nama} ({info_upz.pic_telepon})
                                            </dd>
                                        </div>
                                        <div className="sm:col-span-2">
                                            <dt className="text-muted-foreground text-xs">Alamat &amp; Wilayah</dt>
                                            <dd className="text-foreground mt-0.5">
                                                {[info_upz.alamat, info_upz.desa, info_upz.kecamatan].filter(Boolean).join(', ') || '-'}
                                            </dd>
                                        </div>
                                        <div className="border-border sm:col-span-2 border-t pt-3">
                                            <dt className="text-muted-foreground text-xs">Status SK UPZ Terbaru</dt>
                                            <dd className="mt-1 flex flex-wrap items-center gap-2">
                                                {info_upz.sk ? (
                                                    <>
                                                        <span className="text-foreground font-medium">{info_upz.sk.nomor}</span>
                                                        <StatusBadge
                                                            status={info_upz.sk.status_berlaku}
                                                            variant={
                                                                info_upz.sk.status_berlaku === 'aktif'
                                                                    ? 'final'
                                                                    : info_upz.sk.status_berlaku === 'segera_habis'
                                                                      ? 'warning'
                                                                      : 'danger'
                                                            }
                                                            label={
                                                                info_upz.sk.status_berlaku === 'aktif'
                                                                    ? `Aktif (${info_upz.sk.sisa_hari} hari lagi)`
                                                                    : info_upz.sk.status_berlaku === 'segera_habis'
                                                                      ? `Segera Habis (${info_upz.sk.sisa_hari} hari)`
                                                                      : 'Masa Berlaku Habis'
                                                            }
                                                        />
                                                        <span className="text-muted-foreground text-xs tabular-nums">
                                                            Berlaku {info_upz.sk.berlaku_mulai} s.d. {info_upz.sk.berlaku_sampai}
                                                        </span>
                                                    </>
                                                ) : (
                                                    <span className="text-muted-foreground text-xs">Belum ada SK tercatat.</span>
                                                )}
                                            </dd>
                                        </div>
                                    </dl>
                                )}
                            </section>
                        ) : (
                            <section className="bg-card border-border rounded-2xl border p-5 shadow-xs sm:p-6">
                                <div className="mb-4 flex flex-wrap items-center justify-between gap-2">
                                    <div className="flex items-center gap-2">
                                        <Briefcase className="text-muted-foreground h-4 w-4" aria-hidden="true" />
                                        <h2 className="text-foreground text-base font-semibold">Data Kepegawaian Amil</h2>
                                    </div>
                                    <div className="flex flex-wrap items-center gap-2">
                                        <span className="bg-surface-subtle border-border text-muted-foreground rounded-md border px-2 py-0.5 text-xs">
                                            Dikelola Bidang SAU
                                        </span>
                                        {akun.boleh_akses_sdm && profil.amil_id && (
                                            <Button asChild variant="outline" size="sm" className="border-border-strong h-8 gap-1.5 text-xs">
                                                <Link href={route('umum.sdm.amil.show', profil.amil_id)}>
                                                    <span>Buka di SDM</span>
                                                    <ArrowRight className="h-3.5 w-3.5" aria-hidden="true" />
                                                </Link>
                                            </Button>
                                        )}
                                    </div>
                                </div>

                                <dl className="grid grid-cols-1 gap-4 text-sm sm:grid-cols-2">
                                    <div>
                                        <dt className="text-muted-foreground text-xs">NIP / NIA</dt>
                                        <dd className="text-foreground mt-0.5 font-medium tabular-nums">{profil.nip || 'Belum diisi'}</dd>
                                    </div>
                                    <div>
                                        <dt className="text-muted-foreground text-xs">Jabatan</dt>
                                        <dd className="text-foreground mt-0.5 font-medium">{profil.jabatan || 'Belum diisi'}</dd>
                                    </div>
                                    <div>
                                        <dt className="text-muted-foreground text-xs">Bidang / Unit Kerja</dt>
                                        <dd className="text-foreground mt-0.5 font-medium">{profil.bidang_nama || 'Belum ditentukan'}</dd>
                                    </div>
                                    <div>
                                        <dt className="text-muted-foreground text-xs">Status Kepegawaian</dt>
                                        <dd className="text-foreground mt-0.5 flex flex-wrap items-center gap-2">
                                            <span>{profil.status_kepegawaian_label || 'Belum diisi'}</span>
                                            {profil.status_aktif_label && (
                                                <StatusBadge
                                                    status={profil.status_aktif ?? 'aktif'}
                                                    variant={
                                                        profil.status_aktif === 'aktif'
                                                            ? 'aktif'
                                                            : profil.status_aktif === 'cuti'
                                                              ? 'warning'
                                                              : 'draft'
                                                    }
                                                    label={profil.status_aktif_label}
                                                />
                                            )}
                                        </dd>
                                    </div>
                                    <div>
                                        <dt className="text-muted-foreground text-xs">Tanggal Mulai Tugas</dt>
                                        <dd className="text-foreground mt-0.5 tabular-nums">{profil.tanggal_masuk || 'Belum diisi'}</dd>
                                    </div>
                                    <div>
                                        <dt className="text-muted-foreground text-xs">Nomor &amp; Status SK Aktif</dt>
                                        <dd className="text-foreground mt-0.5 flex flex-wrap items-center gap-2">
                                            <span>{profil.nomor_sk || 'Belum diisi'}</span>
                                            {profil.status_sk && profil.status_sk.kode !== 'belum_ada' && (
                                                <StatusBadge
                                                    status={profil.status_sk.kode}
                                                    variant={
                                                        profil.status_sk.kode === 'aktif' || profil.status_sk.kode === 'tanpa_batas'
                                                            ? 'aktif'
                                                            : profil.status_sk.kode === 'segera_habis'
                                                              ? 'warning'
                                                              : 'danger'
                                                    }
                                                    label={profil.status_sk.label}
                                                />
                                            )}
                                        </dd>
                                    </div>
                                </dl>

                                <div className="border-border mt-5 border-t pt-4">
                                    <div className="mb-3 flex items-center gap-2">
                                        <FileText className="text-muted-foreground h-4 w-4" aria-hidden="true" />
                                        <h3 className="text-foreground text-sm font-semibold">SK &amp; Dokumen Kepegawaian Saya</h3>
                                    </div>

                                    {dokumen_amil.length === 0 ? (
                                        <p className="text-muted-foreground text-xs">
                                            Belum ada berkas SK atau dokumen kepegawaian yang diunggah oleh Bidang SAU.
                                        </p>
                                    ) : (
                                        <div className="divide-border divide-y">
                                            {dokumen_amil.map((dok) => (
                                                <div
                                                    key={dok.id}
                                                    className="flex flex-col justify-between gap-2 py-3 first:pt-0 last:pb-0 sm:flex-row sm:items-center"
                                                >
                                                    <div className="min-w-0 space-y-1">
                                                        <div className="flex flex-wrap items-center gap-1.5">
                                                            <span className="text-foreground text-sm font-medium">{dok.judul}</span>
                                                            <span className="bg-surface-subtle border-border text-muted-foreground rounded-md border px-1.5 py-0.5 text-[11px]">
                                                                {dok.jenis_label}
                                                            </span>
                                                            {dok.adalah_sk_aktif && (
                                                                <StatusBadge status="aktif" variant="aktif" label="SK Aktif" />
                                                            )}
                                                        </div>
                                                        <p className="text-muted-foreground text-xs">
                                                            {[
                                                                dok.nomor_dokumen ? `No. ${dok.nomor_dokumen}` : null,
                                                                dok.berlaku_sampai ? `s.d. ${dok.berlaku_sampai}` : dok.status_berlaku.label,
                                                            ]
                                                                .filter(Boolean)
                                                                .join(' · ')}
                                                        </p>
                                                    </div>

                                                    {dok.punya_berkas && (
                                                        <div className="flex shrink-0 items-center gap-1.5">
                                                            {dok.berkas_lihat_url && (
                                                                <Button asChild variant="outline" size="sm" className="h-8 gap-1 px-2.5 text-xs">
                                                                    <a href={dok.berkas_lihat_url} target="_blank" rel="noopener noreferrer">
                                                                        <ExternalLink className="h-3.5 w-3.5" aria-hidden="true" />
                                                                        <span>Lihat</span>
                                                                    </a>
                                                                </Button>
                                                            )}
                                                            {dok.berkas_unduh_url && (
                                                                <Button asChild variant="outline" size="sm" className="h-8 gap-1 px-2.5 text-xs">
                                                                    <a href={dok.berkas_unduh_url}>
                                                                        <Download className="h-3.5 w-3.5" aria-hidden="true" />
                                                                        <span>Unduh</span>
                                                                    </a>
                                                                </Button>
                                                            )}
                                                        </div>
                                                    )}
                                                </div>
                                            ))}
                                        </div>
                                    )}
                                </div>

                                <p className="text-muted-foreground border-border mt-4 border-t pt-3 text-xs">
                                    Perubahan data kepegawaian, jabatan, SK, dan status aktif amil dikelola oleh Bidang SDM, Administrasi &amp; Umum.
                                </p>
                            </section>
                        )}

                        <section className="bg-card border-border rounded-2xl border p-5 shadow-xs sm:p-6">
                            <div className="mb-4 flex items-center gap-2">
                                <History className="text-muted-foreground h-4 w-4" aria-hidden="true" />
                                <h2 className="text-foreground text-base font-semibold">Riwayat Login Terbaru</h2>
                            </div>

                            {riwayat_login.length === 0 ? (
                                <EmptyState
                                    title="Belum Ada Riwayat Login"
                                    description="Catatan aktivitas masuk ke akun Anda akan muncul di sini setelah Anda melakukan login."
                                />
                            ) : (
                                <div className="overflow-x-auto">
                                    <table className="w-full text-left text-sm">
                                        <thead>
                                            <tr className="border-border text-muted-foreground border-b text-[11px] font-semibold tracking-wider uppercase">
                                                <th className="py-2.5 pr-4">Waktu</th>
                                                <th className="py-2.5 pr-4">Alamat IP</th>
                                                <th className="py-2.5 pr-4">Perangkat</th>
                                                <th className="py-2.5 text-right">Status</th>
                                            </tr>
                                        </thead>
                                        <tbody className="divide-border divide-y">
                                            {riwayat_login.map((r) => (
                                                <tr key={r.id} className="hover:bg-surface-subtle">
                                                    <td className="text-foreground py-3 pr-4 text-xs whitespace-nowrap tabular-nums">
                                                        {r.waktu ?? '-'}
                                                    </td>
                                                    <td className="text-muted-foreground py-3 pr-4 text-xs whitespace-nowrap tabular-nums">
                                                        {r.ip_address ?? '-'}
                                                    </td>
                                                    <td className="text-muted-foreground py-3 pr-4 text-xs">{ringkasUserAgent(r.user_agent)}</td>
                                                    <td className="py-3 text-right">
                                                        <StatusBadge
                                                            status={r.hasil}
                                                            variant={r.hasil === 'berhasil' ? 'final' : 'danger'}
                                                            label={r.hasil === 'berhasil' ? 'Berhasil' : r.hasil}
                                                        />
                                                    </td>
                                                </tr>
                                            ))}
                                        </tbody>
                                    </table>
                                </div>
                            )}
                        </section>
                    </div>
                </div>
            </div>

            <FotoProfilCropDialog
                open={berkasCrop !== null}
                file={berkasCrop}
                mengunggah={mengunggahFoto}
                onClose={() => setBerkasCrop(null)}
                onConfirm={unggahFotoHasilCrop}
            />
        </StandaloneAccountLayout>
    );
}
