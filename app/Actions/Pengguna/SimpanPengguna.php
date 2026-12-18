<?php

namespace App\Actions\Pengguna;

use App\Actions\Action;
use App\Models\Amil;
use App\Models\Concerns\MencatatAudit;
use App\Models\User;
use App\Models\UserProfile;
use App\Services\IdentitasPribadiService;
use Database\Seeders\PeranSeeder;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;

class SimpanPengguna extends Action
{
    use MencatatAudit;

    public function jalankan(array $data): User
    {
        $id = isset($data['id']) && $data['id'] !== '' ? (int) $data['id'] : null;

        $aturanSandi = Password::min(8)->letters()->numbers();
        if (config('sisfozis.sandi_kuat_ketat', false)) {
            $aturanSandi = $aturanSandi->mixedCase()->symbols();
        }

        $tervalidasi = validator($data, [
            'id' => ['nullable', 'integer', 'exists:users,id'],
            'name' => ['required', 'string', 'max:255'],
            'username' => [
                'nullable',
                'string',
                'min:3',
                'max:64',
                'regex:/^[a-zA-Z0-9_.]+$/',
                Rule::unique('users', 'username')->ignore($id),
            ],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($id)],
            'password' => [empty($id) ? 'required' : 'nullable', 'confirmed', $aturanSandi],
            'status' => ['nullable', Rule::in(['aktif', 'nonaktif'])],
            'upz_id' => ['nullable', 'integer'],
            'amil_id' => ['nullable', 'integer', 'exists:amil,id', Rule::unique('users', 'amil_id')->ignore($id)],
            'peran' => ['required', 'array', 'min:1'],
            'peran.*' => [Rule::in(PeranSeeder::PERAN)],
            'nip' => ['nullable', 'string', 'max:64', Rule::unique('user_profiles', 'nip')->ignore($id, 'user_id')],
            'jabatan' => ['nullable', 'string', 'max:120'],
            'bidang_id' => ['nullable', 'integer', 'exists:bidang,id'],
            'status_kepegawaian' => ['nullable', Rule::in(array_keys(UserProfile::STATUS_KEPEGAWAIAN))],
            'tanggal_masuk' => ['nullable', 'date'],
            'nomor_sk' => ['nullable', 'string', 'max:120'],
            'telepon' => ['nullable', 'string', 'max:32'],
        ])->validate();

        $peran = array_values(array_unique($tervalidasi['peran']));
        $adaPeranInternal = collect($peran)->contains(fn (string $nama) => $nama !== 'upz');
        if (! $adaPeranInternal && ! empty($tervalidasi['amil_id'])) {
            throw ValidationException::withMessages([
                'amil_id' => 'Akun pengurus UPZ eksternal tidak dapat ditautkan ke data amil.',
            ]);
        }

        return DB::transaction(function () use ($tervalidasi, $data, $id, $peran, $adaPeranInternal) {
            $user = $id ? User::with('profile')->findOrFail($id) : new User;
            $lama = $user->exists ? [
                ...$user->only(['name', 'username', 'email', 'status', 'upz_id', 'amil_id']),
                'peran' => $user->getRoleNames()->all(),
                'nip' => $user->profile?->nip,
                'jabatan' => $user->profile?->jabatan,
                'bidang_id' => $user->profile?->bidang_id,
                'status_kepegawaian' => $user->profile?->status_kepegawaian,
                'tanggal_masuk' => $user->profile?->tanggal_masuk?->toDateString(),
                'nomor_sk' => $user->profile?->nomor_sk,
                'telepon' => $user->profile?->telepon,
            ] : null;

            $peranDisimpan = $adaPeranInternal
                ? array_values(array_unique([...$peran, 'amil']))
                : $peran;

            $username = ! empty($tervalidasi['username'])
                ? strtolower((string) $tervalidasi['username'])
                : ($user->username ?: $this->buatUsernameOtomatis((string) $tervalidasi['email'], $id));

            $user->fill([
                'name' => $tervalidasi['name'],
                'username' => $username,
                'email' => $tervalidasi['email'],
                'status' => $tervalidasi['status'] ?? ($user->status ?: 'aktif'),
                'upz_id' => $tervalidasi['upz_id'] ?? $user->upz_id,
            ]);

            if (! $adaPeranInternal) {
                $user->amil_id = null;
            } elseif (array_key_exists('amil_id', $data)) {
                $user->amil_id = $tervalidasi['amil_id'] ?? null;
            }

            if (! empty($tervalidasi['password'])) {
                $user->password = $tervalidasi['password'];
            }

            $user->save();
            $user->syncRoles($peranDisimpan);

            $kunciProfil = ['nip', 'jabatan', 'bidang_id', 'status_kepegawaian', 'tanggal_masuk', 'nomor_sk', 'telepon'];
            $adaDataProfil = collect($kunciProfil)->contains(fn (string $k) => array_key_exists($k, $data));

            $profile = $user->profile;
            if ($adaDataProfil) {
                $profile = $profile ?? UserProfile::firstOrNew(['user_id' => $user->id]);
                if (! $profile->exists) {
                    $profile->created_by = Auth::id() ?? $user->id;
                }

                $identitas = app(IdentitasPribadiService::class);
                foreach ($kunciProfil as $kolom) {
                    if (! array_key_exists($kolom, $data)) {
                        continue;
                    }
                    $nilai = $tervalidasi[$kolom] ?? null;
                    if ($kolom === 'telepon') {
                        $nilai = $identitas->normalisasiTelepon($nilai);
                    } elseif (is_string($nilai)) {
                        $nilai = trim($nilai) !== '' ? trim($nilai) : null;
                    }
                    $profile->{$kolom} = $nilai;
                }
                $profile->save();
            } elseif ($user->amil_id !== null && Schema::hasTable('amil')) {
                $amil = Amil::with(['jabatan', 'skAktif'])->find($user->amil_id);
                if ($amil) {
                    $profile = $profile ?? UserProfile::firstOrNew(['user_id' => $user->id]);
                    if (! $profile->exists) {
                        $profile->created_by = Auth::id() ?? $user->id;
                    }
                    $profile->fill([
                        'nip' => $amil->nip,
                        'jabatan' => $amil->namaJabatan(),
                        'bidang_id' => $amil->bidang_id,
                        'status_kepegawaian' => $amil->status_kepegawaian,
                        'tanggal_masuk' => $amil->tanggal_masuk,
                        'nomor_sk' => $amil->nomorSkAktif(),
                        'telepon' => $profile->telepon ?? $amil->telepon,
                        'foto_berkas_id' => $profile->foto_berkas_id ?? $amil->foto_berkas_id,
                    ]);
                    $profile->save();
                }
            }

            $this->catatAudit(
                $user->wasRecentlyCreated ? 'buat' : 'ubah',
                User::class,
                $user->id,
                $lama,
                [
                    ...$user->only(['name', 'username', 'email', 'status', 'upz_id', 'amil_id']),
                    'peran' => $user->getRoleNames()->all(),
                    'nip' => $profile?->nip,
                    'jabatan' => $profile?->jabatan,
                    'bidang_id' => $profile?->bidang_id,
                    'status_kepegawaian' => $profile?->status_kepegawaian,
                    'tanggal_masuk' => $profile?->tanggal_masuk?->toDateString(),
                    'nomor_sk' => $profile?->nomor_sk,
                    'telepon' => $profile?->telepon,
                ],
            );

            return $user;
        });
    }

    private function buatUsernameOtomatis(string $email, ?int $ignoreId = null): string
    {
        $dasar = strtolower(preg_replace('/[^a-zA-Z0-9_.]/', '', strstr($email, '@', true) ?: 'user') ?? 'user');
        $dasar = substr($dasar !== '' ? $dasar : 'user', 0, 48);
        $kandidat = $dasar;
        $counter = 1;

        while (User::query()
            ->where('username', $kandidat)
            ->when($ignoreId !== null, fn ($q) => $q->where('id', '!=', $ignoreId))
            ->exists()) {
            $kandidat = "{$dasar}_{$counter}";
            $counter++;
        }

        return $kandidat;
    }
}
