<?php

namespace App\Http\Controllers\Settings;

use App\Actions\Profil\HapusFotoProfil;
use App\Actions\Profil\SimpanProfilMandiri;
use App\Actions\Profil\UnggahFotoProfil;
use App\Http\Controllers\Controller;
use App\Models\AmilDokumen;
use App\Models\DisposisiSurat;
use App\Models\UserProfile;
use App\Services\BerkasPrivatService;
use App\Services\Sdm\AksesSdmService;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Inertia\Inertia;
use Inertia\Response;

class ProfileController extends Controller
{
    public function edit(Request $request, AksesSdmService $aksesSdm, BerkasPrivatService $berkasService): Response
    {
        $user = $request->user();

        $relasi = ['roles:id,name'];
        if (Schema::hasTable('user_profiles')) {
            $relasi[] = 'profile.bidang:id,kode,nama';
            $relasi[] = 'profile.fotoBerkas';
        }
        if (Schema::hasTable('amil')) {
            $relasi[] = 'amil.jabatan:id,kode,nama';
            $relasi[] = 'amil.bidang:id,kode,nama';
            $relasi[] = 'amil.fotoBerkas';
            $relasi[] = 'amil.skAktif';
            if (Schema::hasTable('amil_dokumen')) {
                $relasi[] = 'amil.dokumenAktif.berkas';
            }
        }
        if (Schema::hasTable('upz')) {
            $relasi[] = 'upz.jenisUpz:id,nama';
            $relasi[] = 'upz.desa.kecamatan:id,nama';
        }

        $user->load($relasi);

        $profile = Schema::hasTable('user_profiles') ? $user->profile : null;
        $amil = Schema::hasTable('amil') ? $user->amil : null;
        $adalahUpz = $user->adalahUpzEksternal();
        $peranKode = $user->getRoleNames()->values();

        $peranDaftar = $peranKode->map(fn (string $kode) => [
            'kode' => $kode,
            'nama' => config("sisfozis.peran.{$kode}.nama", $kode),
            'bidang_utama' => config("sisfozis.peran.{$kode}.bidang_utama"),
        ])->all();

        $bidangAkses = collect($user->kartuLauncher())->map(function (string $kode) {
            $meta = config("sisfozis.bidang.{$kode}");

            return [
                'kode' => $kode,
                'nama' => $meta['nama'] ?? $kode,
                'warna' => $meta['warna'] ?? '#2F5BEA',
                'url' => '/'.$kode,
            ];
        })->values()->all();

        $bidangNamaFallback = null;
        if (! $amil?->bidang && ! $profile?->bidang && ! $adalahUpz) {
            $kodeBidangUtama = $peranKode
                ->reject(fn (string $kode) => $kode === 'amil')
                ->map(fn (string $kode) => config("sisfozis.peran.{$kode}.bidang_utama"))
                ->first(fn (?string $b) => $b !== null);

            if ($kodeBidangUtama) {
                $bidangNamaFallback = config("sisfozis.bidang.{$kodeBidangUtama}.nama");
            }
        }

        $riwayatLogin = Schema::hasTable('login_history')
            ? $user->loginHistories()
                ->latest('waktu')
                ->limit(10)
                ->get()
                ->map(fn ($item) => [
                    'id' => $item->id,
                    'identitas' => $item->identitas,
                    'ip_address' => $item->ip_address,
                    'user_agent' => $item->user_agent,
                    'hasil' => $item->hasil,
                    'waktu' => $item->waktu?->format('d/m/Y H:i'),
                ])
                ->all()
            : [];

        $disposisiSurat = [
            'menunggu_count' => 0,
            'daftar' => [],
            'gunakan_rute_umum' => $user->bolehAksiBidang('umum', 'view'),
        ];

        if (! $adalahUpz && Schema::hasTable('disposisi_surat') && Schema::hasTable('surat_masuk')) {
            $menungguQuery = DisposisiSurat::query()
                ->where('kepada_user_id', $user->id)
                ->where('status', 'menunggu');

            $disposisiSurat['menunggu_count'] = (clone $menungguQuery)->count();
            $disposisiSurat['daftar'] = (clone $menungguQuery)
                ->with(['suratMasuk:id,nomor_agenda,pengirim,perihal,sifat,tanggal_terima', 'dariUser:id,name'])
                ->orderBy('tenggat')
                ->orderByDesc('id')
                ->limit(5)
                ->get()
                ->map(fn (DisposisiSurat $d) => [
                    'id' => $d->id,
                    'surat_masuk_id' => $d->surat_masuk_id,
                    'nomor_agenda' => $d->suratMasuk?->nomor_agenda ?? '-',
                    'pengirim' => $d->suratMasuk?->pengirim ?? '-',
                    'perihal' => $d->suratMasuk?->perihal ?? '-',
                    'sifat' => $d->suratMasuk?->sifat ?? 'biasa',
                    'dari' => $d->dariUser?->name ?? '-',
                    'instruksi' => $d->instruksi,
                    'tenggat' => $d->tenggat?->format('d/m/Y'),
                ])
                ->all();
        }

        $infoUpz = null;
        if ($adalahUpz && Schema::hasTable('upz') && $user->upz) {
            $upz = $user->upz;
            $skStatus = Schema::hasTable('sk_upz')
                ? DB::table('v_sk_upz_status')->where('upz_id', $upz->id)->orderByDesc('berlaku_sampai')->first()
                : null;

            $infoUpz = [
                'id' => $upz->id,
                'kode' => $upz->kode,
                'nama' => $upz->nama,
                'jenis' => $upz->jenisUpz?->nama ?? '-',
                'ketua' => $upz->ketua,
                'pic_nama' => $upz->pic_nama,
                'pic_telepon' => $upz->pic_telepon,
                'alamat' => $upz->alamat,
                'desa' => $upz->desa?->nama,
                'kecamatan' => $upz->desa?->kecamatan?->nama,
                'aktif' => (bool) $upz->aktif,
                'sk' => $skStatus ? [
                    'nomor' => $skStatus->nomor,
                    'berlaku_mulai' => $skStatus->berlaku_mulai,
                    'berlaku_sampai' => $skStatus->berlaku_sampai,
                    'status_berlaku' => $skStatus->status_berlaku,
                    'sisa_hari' => (int) $skStatus->sisa_hari,
                ] : null,
            ];
        }

        $dokumenAmil = [];
        if (! $adalahUpz && $amil && Schema::hasTable('amil_dokumen')) {
            $dokumenAmil = $amil->dokumenAktif->map(function (AmilDokumen $d) use ($berkasService): array {
                $berkas = $d->berkas;

                return [
                    'id' => $d->id,
                    'jenis' => $d->jenis,
                    'jenis_label' => $d->labelJenis(),
                    'judul' => $d->judul,
                    'nomor_dokumen' => $d->nomor_dokumen,
                    'tanggal_terbit' => $d->tanggal_terbit?->format('d/m/Y'),
                    'berlaku_mulai' => $d->berlaku_mulai?->format('d/m/Y'),
                    'berlaku_sampai' => $d->berlaku_sampai?->format('d/m/Y'),
                    'adalah_sk_aktif' => $d->adalah_sk_aktif,
                    'status_berlaku' => $d->statusMasaBerlaku(),
                    'punya_berkas' => $berkas !== null,
                    'nama_berkas' => $berkas?->nama_asli,
                    'berkas_lihat_url' => $berkas ? $berkasService->urlBertandaTangan($berkas, 30, 'lihat') : null,
                    'berkas_unduh_url' => $berkas ? $berkasService->urlBertandaTangan($berkas, 30, 'unduh') : null,
                ];
            })->values()->all();
        }

        return Inertia::render('profil/index', [
            'mustVerifyEmail' => $user instanceof MustVerifyEmail,
            'status' => $request->session()->get('status'),
            'profil' => [
                'avatar_url' => $user->avatarUrl(60),
                'punya_foto' => $profile?->foto_berkas_id !== null || $amil?->foto_berkas_id !== null,
                'nik_masked' => $profile?->nik_masked ?? $amil?->nik_masked,
                'punya_nik' => ! empty($profile?->nik_encrypted ?? $amil?->nik_encrypted),
                'tempat_lahir' => $profile?->tempat_lahir ?: ($amil?->tempat_lahir ?? ''),
                'tanggal_lahir' => ($profile?->tanggal_lahir ?? $amil?->tanggal_lahir)?->format('Y-m-d') ?? '',
                'jenis_kelamin' => $profile?->jenis_kelamin ?: ($amil?->jenis_kelamin ?? ''),
                'jenis_kelamin_label' => $profile?->labelJenisKelamin() ?? $amil?->labelJenisKelamin(),
                'telepon' => $profile?->telepon ?: ($amil?->telepon ?? ''),
                'alamat' => $profile?->alamat ?: ($amil?->alamat ?? ''),
                'pendidikan_terakhir' => $profile?->pendidikan_terakhir ?: ($amil?->pendidikan_terakhir ?? ''),
                'nip' => $amil?->nip ?? $profile?->nip,
                'jabatan' => $amil?->namaJabatan() ?? $profile?->jabatan,
                'bidang_id' => $amil?->bidang_id ?? $profile?->bidang_id,
                'bidang_nama' => $amil?->bidang?->nama ?? $profile?->bidang?->nama ?? $bidangNamaFallback,
                'status_kepegawaian' => $amil?->status_kepegawaian ?? $profile?->status_kepegawaian,
                'status_kepegawaian_label' => $amil?->labelStatusKepegawaian() ?? $profile?->labelStatusKepegawaian(),
                'status_aktif' => $amil?->status_aktif,
                'status_aktif_label' => $amil?->labelStatusAktif(),
                'tanggal_masuk' => ($amil?->tanggal_masuk ?? $profile?->tanggal_masuk)?->format('d/m/Y'),
                'nomor_sk' => $amil?->nomorSkAktif() ?? $profile?->nomor_sk,
                'status_sk' => $amil?->statusSkAktif(),
                'tertaut_sdm' => $amil !== null,
                'amil_id' => $amil?->id,
            ],
            'dokumen_amil' => $dokumenAmil,
            'akun' => [
                'id' => $user->id,
                'name' => $user->name,
                'username' => $user->username,
                'email' => $user->email,
                'email_verified_at' => $user->email_verified_at?->toIso8601String(),
                'status' => $user->status ?? 'aktif',
                'peran_daftar' => $peranDaftar,
                'bidang_akses' => $bidangAkses,
                'adalah_upz' => $adalahUpz,
                'admin_sistem' => $user->hasRole('admin'),
                'boleh_akses_sdm' => $aksesSdm->bolehLihatDirektori($user),
                'wajib_2fa' => $user->wajib2Fa(),
                'two_factor_aktif' => $user->sudahAktif2Fa(),
                'last_login_at' => $user->last_login_at?->format('d/m/Y H:i'),
                'created_at' => $user->created_at?->format('d/m/Y'),
            ],
            'riwayat_login' => $riwayatLogin,
            'disposisi_surat' => $disposisiSurat,
            'info_upz' => $infoUpz,
            'opsi' => [
                'pendidikan' => UserProfile::PENDIDIKAN_OPSI,
                'jenis_kelamin' => collect(UserProfile::JENIS_KELAMIN)->map(fn (string $label, string $kode) => [
                    'kode' => $kode,
                    'nama' => $label,
                ])->values()->all(),
                'status_kepegawaian' => collect(UserProfile::STATUS_KEPEGAWAIAN)->map(fn (string $label, string $kode) => [
                    'kode' => $kode,
                    'nama' => $label,
                ])->values()->all(),
            ],
        ]);
    }

    public function update(Request $request, SimpanProfilMandiri $action): RedirectResponse
    {
        $action->jalankan([
            ...$request->all(),
            'user_id' => $request->user()->id,
        ]);

        return to_route('profile.edit')->with('sukses', 'Informasi profil berhasil diperbarui.');
    }

    public function unggahFoto(Request $request, UnggahFotoProfil $action): RedirectResponse
    {
        $action->jalankan([
            ...$request->all(),
            'user_id' => $request->user()->id,
        ]);

        return to_route('profile.edit')->with('sukses', 'Foto profil berhasil diperbarui.');
    }

    public function hapusFoto(Request $request, HapusFotoProfil $action): RedirectResponse
    {
        $action->jalankan([
            'user_id' => $request->user()->id,
        ]);

        return to_route('profile.edit')->with('sukses', 'Foto profil berhasil dihapus.');
    }
}
