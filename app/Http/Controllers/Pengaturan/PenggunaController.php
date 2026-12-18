<?php

namespace App\Http\Controllers\Pengaturan;

use App\Actions\Pengguna\ResetSandiPengguna;
use App\Actions\Pengguna\SimpanPengguna;
use App\Actions\Pengguna\ToggleStatusPengguna;
use App\Http\Controllers\Controller;
use App\Models\Amil;
use App\Models\Bidang;
use App\Models\User;
use App\Models\UserProfile;
use Database\Seeders\PeranSeeder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Inertia\Inertia;
use Inertia\Response;

class PenggunaController extends Controller
{
    public function index(): Response
    {
        $daftarUpz = Schema::hasTable('upz')
            ? DB::table('upz')->whereNull('deleted_at')->where('aktif', true)->orderBy('nama')->get(['id', 'kode', 'nama'])
            : collect();

        $daftarBidang = Schema::hasTable('bidang')
            ? Bidang::query()->where('aktif', true)->orderBy('urutan')->get(['id', 'kode', 'nama'])
            : collect();

        $daftarAmilTersedia = Schema::hasTable('amil')
            ? Amil::query()
                ->with(['jabatan:id,nama', 'bidang:id,nama', 'user:id,amil_id'])
                ->orderBy('nama')
                ->get()
                ->map(fn (Amil $a) => [
                    'id' => $a->id,
                    'nip' => $a->nip,
                    'nama' => $a->nama,
                    'jabatan_nama' => $a->namaJabatan(),
                    'bidang_nama' => $a->bidang?->nama,
                    'status_aktif' => $a->status_aktif,
                    'user_id' => $a->user?->id,
                ])
                ->values()
                ->all()
            : [];

        $relasiUser = ['roles:id,name', 'profile.bidang:id,kode,nama'];
        if (Schema::hasTable('amil')) {
            $relasiUser[] = 'amil.jabatan:id,nama';
            $relasiUser[] = 'amil.bidang:id,kode,nama';
            $relasiUser[] = 'amil.skAktif';
        }

        return Inertia::render('pengaturan/pengguna', [
            'pengguna' => User::query()
                ->with($relasiUser)
                ->orderBy('name')
                ->get()
                ->map(fn (User $u) => [
                    'id' => $u->id,
                    'name' => $u->name,
                    'username' => $u->username,
                    'email' => $u->email,
                    'status' => $u->status ?? 'aktif',
                    'upz_id' => $u->upz_id,
                    'amil_id' => $u->amil_id,
                    'last_login_at' => $u->last_login_at?->toIso8601String(),
                    'two_factor_aktif' => $u->sudahAktif2Fa(),
                    'peran' => $u->roles->pluck('name')->all(),
                    'nip' => $u->amil?->nip ?? $u->profile?->nip,
                    'jabatan' => $u->amil?->namaJabatan() ?? $u->profile?->jabatan,
                    'bidang_id' => $u->amil?->bidang_id ?? $u->profile?->bidang_id,
                    'bidang_nama' => $u->amil?->bidang?->nama ?? $u->profile?->bidang?->nama,
                    'status_kepegawaian' => $u->amil?->status_kepegawaian ?? $u->profile?->status_kepegawaian,
                    'tanggal_masuk' => ($u->amil?->tanggal_masuk ?? $u->profile?->tanggal_masuk)?->format('Y-m-d'),
                    'nomor_sk' => $u->amil?->nomorSkAktif() ?? $u->profile?->nomor_sk,
                    'telepon' => $u->amil?->telepon ?? $u->profile?->telepon,
                ]),
            'daftar_peran' => collect(PeranSeeder::PERAN_SISFOZIS)->map(fn (string $kode) => [
                'kode' => $kode,
                'nama' => config("sisfozis.peran.{$kode}.nama", $kode),
                'bidang' => config("sisfozis.peran.{$kode}.bidang_utama"),
            ])->values()->all(),
            'daftar_upz' => $daftarUpz->map(fn ($u) => ['id' => $u->id, 'kode' => $u->kode, 'nama' => $u->nama])->values()->all(),
            'daftar_amil_tersedia' => $daftarAmilTersedia,
            'daftar_bidang' => $daftarBidang->map(fn (Bidang $b) => ['id' => $b->id, 'kode' => $b->kode, 'nama' => $b->nama])->values()->all(),
            'opsi_status_kepegawaian' => collect(UserProfile::STATUS_KEPEGAWAIAN)->map(fn (string $label, string $kode) => [
                'kode' => $kode,
                'nama' => $label,
            ])->values()->all(),
        ]);
    }

    public function simpan(Request $request, SimpanPengguna $action): RedirectResponse
    {
        $action->jalankan($request->all());

        return back()->with('sukses', 'Data pengguna tersimpan.');
    }

    public function toggleStatus(Request $request, ToggleStatusPengguna $action): RedirectResponse
    {
        $action->jalankan($request->all());

        return back()->with('sukses', 'Status akun pengguna diperbarui.');
    }

    public function resetSandi(Request $request, ResetSandiPengguna $action): RedirectResponse
    {
        $action->jalankan($request->all());

        return back()->with('sukses', 'Kata sandi pengguna berhasil diatur ulang.');
    }
}
