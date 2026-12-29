<?php

namespace App\Http\Middleware;

use App\Models\DisposisiSurat;
use App\Models\Notifikasi;
use App\Services\Distribusi\AntreanDisposisiService;
use App\Services\FiturService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Inertia\Inertia;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    protected $rootView = 'app';

    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        $user = $request->user();
        if ($user) {
            if (Schema::hasTable('user_profiles')) {
                $user->loadMissing('profile.fotoBerkas');
            }
            if (Schema::hasTable('amil')) {
                $user->loadMissing(['amil.jabatan:id,nama', 'amil.fotoBerkas']);
            }
        }

        return array_merge(parent::share($request), [
            ...parent::share($request),
            'name' => config('app.name'),
            'csrf_token' => Inertia::always(fn () => $request->session()->token()),
            'tahun_aktif' => (int) $request->session()->get('tahun_aktif', date('Y')),
            'fitur' => fn () => FiturService::semua(),
            'bidang_daftar' => array_values(config('sisfozis.bidang', [])),
            'auth' => [
                'user' => $user ? [
                    ...$user->only(['id', 'name', 'username', 'email', 'upz_id', 'status']),
                    'peran' => $user->getRoleNames()->all(),
                    'peran_label' => $user->getRoleNames()
                        ->map(fn (string $kode) => config("sisfozis.peran.{$kode}.nama", $kode))
                        ->values()
                        ->all(),
                    'kartu_launcher' => $user->kartuLauncher(),
                    'admin_sistem' => $user->hasRole('admin'),
                    'wajib_2fa' => $user->wajib2Fa(),
                    'two_factor_aktif' => $user->sudahAktif2Fa(),
                    'avatar' => $user->avatarUrl(60),
                    'jabatan' => (Schema::hasTable('amil') ? $user->amil?->namaJabatan() : null)
                        ?? (Schema::hasTable('user_profiles') ? $user->profile?->jabatan : null),
                ] : null,
            ],
            'notifikasi' => fn () => $user && Schema::hasTable('notifikasi') ? [
                'belum_dibaca' => Notifikasi::query()->where('user_id', $user->id)->whereNull('dibaca_at')->count(),
                'daftar' => Notifikasi::query()
                    ->where('user_id', $user->id)
                    ->latest('id')
                    ->limit(10)
                    ->get()
                    ->map(fn (Notifikasi $n) => [
                        'id' => $n->id,
                        'jenis' => $n->jenis,
                        'judul' => $n->judul,
                        'pesan' => $n->pesan,
                        'tautan' => $n->tautan,
                        'dibaca' => $n->dibaca_at !== null,
                        'waktu' => $n->created_at?->diffForHumans(),
                    ])
                    ->all(),
            ] : ['belum_dibaca' => 0, 'daftar' => []],
            'disposisi_saya_count' => fn () => $user
                && $user->bolehAksiBidang('distribusi', 'view')
                && Schema::hasTable('permohonan')
                && Schema::hasTable('disposisi')
                ? app(AntreanDisposisiService::class)->hitungUntuk($user)
                : 0,
            'disposisi_surat_menunggu_count' => fn () => $user
                && ! $user->adalahUpzEksternal()
                && Schema::hasTable('disposisi_surat')
                ? DisposisiSurat::query()->where('kepada_user_id', $user->id)->where('status', 'menunggu')->count()
                : 0,
            'flash' => [
                'sukses' => fn () => $request->session()->get('sukses') ?? $request->session()->get('success'),
                'peringatan' => fn () => $request->session()->get('peringatan'),
                'error' => fn () => $request->session()->get('error'),
                'muzakki_baru_id' => fn () => $request->session()->get('muzakki_baru_id'),
                'mustahik_baru_id' => fn () => $request->session()->get('mustahik_baru_id'),
                'tautan_baru' => fn () => $request->session()->get('tautan_baru'),
                'saved_opname_id' => fn () => $request->session()->get('saved_opname_id'),
            ],
        ]);
    }
}
