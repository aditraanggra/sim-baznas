<?php

namespace App\Http\Controllers;

use App\Models\AmilDokumen;
use App\Models\BerkasPrivat;
use App\Models\DisposisiSurat;
use App\Models\SuratMasuk;
use App\Models\User;
use App\Services\Administrasi\AksesPersuratanService;
use App\Services\BerkasPrivatService;
use App\Services\Sdm\AksesSdmService;
use App\Services\Umum\AksesAsetService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\Response;

class BerkasPrivatController extends Controller
{
    public function unduh(Request $request, string $uuid, BerkasPrivatService $service): Response
    {
        $berkas = BerkasPrivat::where('uuid', $uuid)->firstOrFail();
        $aksi = in_array($request->query('aksi'), ['unduh', 'lihat'], true) ? (string) $request->query('aksi') : 'unduh';

        if (! $berkas->izinkan_publik_bertanda_tangan) {
            $user = $request->user();
            abort_unless($user !== null, 403, 'Silakan login untuk mengakses berkas ini.');

            if ($berkas->kelompok === 'profil_foto') {
                if ($user->adalahUpzEksternal()) {
                    abort_unless(
                        $berkas->entitas_tipe === User::class && (int) $berkas->entitas_id === (int) $user->id,
                        403,
                        'Anda hanya dapat mengakses foto profil Anda sendiri.',
                    );
                }
            } elseif ($berkas->kelompok === 'amil_foto') {
                abort_if($user->adalahUpzEksternal(), 403, 'Akun UPZ eksternal tidak memiliki akses ke foto amil.');
            } elseif ($berkas->kelompok === 'amil_dokumen' || $berkas->entitas_tipe === AmilDokumen::class) {
                abort_if($user->adalahUpzEksternal(), 403, 'Akun UPZ eksternal tidak memiliki akses ke dokumen kepegawaian amil.');

                $dokumen = AmilDokumen::with('amil')->find($berkas->entitas_id);
                abort_unless(
                    $dokumen !== null && app(AksesSdmService::class)->bolehUnduhDokumenAmil($user, $dokumen->amil),
                    403,
                    'Anda tidak memiliki akses pada dokumen kepegawaian amil ini.',
                );
            } elseif (in_array($berkas->entitas_tipe, [SuratMasuk::class, DisposisiSurat::class], true)) {
                abort_if($user->adalahUpzEksternal(), 403, 'Akun UPZ eksternal tidak memiliki akses ke berkas surat internal.');

                if (! $user->bolehAksiBidang('umum', 'view')) {
                    $surat = $berkas->entitas_tipe === SuratMasuk::class
                        ? SuratMasuk::find($berkas->entitas_id)
                        : DisposisiSurat::with('suratMasuk')->find($berkas->entitas_id)?->suratMasuk;

                    abort_unless(
                        $surat !== null && app(AksesPersuratanService::class)->bolehLihatSuratMasuk($user, $surat),
                        403,
                        'Anda tidak memiliki akses pada berkas surat masuk ini.',
                    );
                }
            } elseif ($user->adalahUpzEksternal()) {
                abort_unless(
                    $berkas->upz_id !== null && $berkas->upz_id === $user->upz_id,
                    403,
                    'Anda hanya dapat mengakses berkas UPZ Anda sendiri.',
                );
            } elseif ($berkas->kelompok === 'aset') {
                abort_unless(
                    app(AksesAsetService::class)->bolehLihat($user),
                    403,
                    'Anda tidak memiliki akses ke berkas aset.',
                );
            } elseif ($berkas->bidang_kode !== null) {
                abort_unless(
                    $user->bolehAksiBidang($berkas->bidang_kode, 'view'),
                    403,
                    'Anda tidak memiliki akses pada bidang berkas ini.',
                );
            }
        }

        abort_unless(Storage::disk($berkas->disk)->exists($berkas->path), 404, 'Berkas fisik tidak ditemukan.');

        if (! in_array($berkas->kelompok, ['profil_foto', 'amil_foto'], true)) {
            $service->catatUnduh($berkas, $request, $aksi);
        }

        if ($aksi === 'lihat') {
            $headers = ['Content-Type' => $berkas->mime];
            if (in_array($berkas->kelompok, ['profil_foto', 'amil_foto'], true)) {
                $headers['Cache-Control'] = 'private, max-age=300';
            }

            return Storage::disk($berkas->disk)->response($berkas->path, $berkas->nama_asli, $headers);
        }

        return Storage::disk($berkas->disk)->download($berkas->path, $berkas->nama_asli);
    }
}
