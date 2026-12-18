<?php

namespace App\Actions\Profil;

use App\Actions\Action;
use App\Models\Amil;
use App\Models\Concerns\MencatatAudit;
use App\Models\User;
use App\Models\UserProfile;
use App\Services\IdentitasPribadiService;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class SimpanProfilMandiri extends Action
{
    use MencatatAudit;

    public function __construct(
        private readonly IdentitasPribadiService $identitas,
    ) {}

    public function jalankan(array $data): User
    {
        $user = isset($data['user_id'])
            ? User::findOrFail((int) $data['user_id'])
            : Auth::user();

        if (! $user instanceof User) {
            throw new AuthorizationException('Pengguna harus login untuk memperbarui profil.');
        }

        if (Auth::id() !== null && (int) Auth::id() !== (int) $user->id) {
            throw new AuthorizationException('Anda hanya dapat mengubah profil Anda sendiri.');
        }

        $nikMentah = isset($data['nik']) ? $this->identitas->bersihkanDigit((string) $data['nik']) : '';
        $hapusNik = (bool) ($data['hapus_nik'] ?? false);

        $dataValidasi = [
            'name' => $data['name'] ?? null,
            'email' => isset($data['email']) ? strtolower(trim((string) $data['email'])) : null,
            'telepon' => $data['telepon'] ?? null,
            'nik' => $nikMentah !== '' ? $nikMentah : null,
            'tempat_lahir' => $data['tempat_lahir'] ?? null,
            'tanggal_lahir' => ! empty($data['tanggal_lahir']) ? $data['tanggal_lahir'] : null,
            'jenis_kelamin' => ! empty($data['jenis_kelamin']) ? $data['jenis_kelamin'] : null,
            'alamat' => $data['alamat'] ?? null,
            'pendidikan_terakhir' => ! empty($data['pendidikan_terakhir']) ? $data['pendidikan_terakhir'] : null,
        ];

        $tervalidasi = validator($dataValidasi, [
            'name' => ['required', 'string', 'max:255'],
            'email' => [
                'required',
                'string',
                'lowercase',
                'email',
                'max:255',
                Rule::unique(User::class)->ignore($user->id),
            ],
            'telepon' => ['nullable', 'string', 'max:32'],
            'nik' => ['nullable', 'digits:16'],
            'tempat_lahir' => ['nullable', 'string', 'max:120'],
            'tanggal_lahir' => ['nullable', 'date', 'before_or_equal:today'],
            'jenis_kelamin' => ['nullable', Rule::in(array_keys(UserProfile::JENIS_KELAMIN))],
            'alamat' => ['nullable', 'string', 'max:1000'],
            'pendidikan_terakhir' => ['nullable', Rule::in(UserProfile::PENDIDIKAN_OPSI)],
        ])->validate();

        $nikHashBaru = null;
        if ($nikMentah !== '') {
            $nikHashBaru = $this->identitas->hashPencarian($nikMentah);
            $nikDuplikat = UserProfile::query()
                ->where('nik_hash', $nikHashBaru)
                ->where('user_id', '!=', $user->id)
                ->exists();

            if ($nikDuplikat) {
                throw ValidationException::withMessages([
                    'nik' => 'NIK sudah terdaftar pada akun pengguna lain.',
                ]);
            }

            if (Schema::hasTable('amil')) {
                $nikDuplikatAmil = Amil::query()
                    ->where('nik_hash', $nikHashBaru)
                    ->when($user->amil_id !== null, fn ($q) => $q->where('id', '!=', $user->amil_id))
                    ->exists();

                if ($nikDuplikatAmil) {
                    throw ValidationException::withMessages([
                        'nik' => 'NIK sudah terdaftar pada data amil lain.',
                    ]);
                }
            }
        }

        return DB::transaction(function () use ($user, $tervalidasi, $nikMentah, $nikHashBaru, $hapusNik): User {
            $profile = UserProfile::firstOrNew(['user_id' => $user->id]);

            $lama = [
                'name' => $user->name,
                'email' => $user->email,
                'telepon' => $profile->telepon,
                'nik_masked' => $profile->nik_masked,
                'tempat_lahir' => $profile->tempat_lahir,
                'tanggal_lahir' => $profile->tanggal_lahir?->toDateString(),
                'jenis_kelamin' => $profile->jenis_kelamin,
                'alamat' => $profile->alamat,
                'pendidikan_terakhir' => $profile->pendidikan_terakhir,
            ];

            $user->fill([
                'name' => trim((string) $tervalidasi['name']),
                'email' => $tervalidasi['email'],
            ]);

            if ($user->isDirty('email')) {
                $user->email_verified_at = null;
            }

            $user->save();

            $teleponNormal = $this->identitas->normalisasiTelepon($tervalidasi['telepon'] ?? null);

            $atributProfil = [
                'telepon' => $teleponNormal,
                'tempat_lahir' => ! empty($tervalidasi['tempat_lahir']) ? trim((string) $tervalidasi['tempat_lahir']) : null,
                'tanggal_lahir' => $tervalidasi['tanggal_lahir'],
                'jenis_kelamin' => $tervalidasi['jenis_kelamin'],
                'alamat' => ! empty($tervalidasi['alamat']) ? trim((string) $tervalidasi['alamat']) : null,
                'pendidikan_terakhir' => $tervalidasi['pendidikan_terakhir'],
            ];

            if ($nikMentah !== '') {
                $atributProfil['nik_encrypted'] = $this->identitas->enkripsi($nikMentah);
                $atributProfil['nik_hash'] = $nikHashBaru;
                $atributProfil['nik_masked'] = $this->identitas->maskNik($nikMentah);
            } elseif ($hapusNik) {
                $atributProfil['nik_encrypted'] = null;
                $atributProfil['nik_hash'] = null;
                $atributProfil['nik_masked'] = null;
            }

            if (! $profile->exists) {
                $profile->created_by = Auth::id() ?? $user->id;
            }

            $profile->fill($atributProfil);
            $profile->save();

            if ($user->amil_id !== null && Schema::hasTable('amil')) {
                $amil = Amil::find($user->amil_id);
                if ($amil) {
                    $amil->fill([
                        'nama' => $user->name,
                        'email' => $user->email,
                        'telepon' => $profile->telepon,
                        'tempat_lahir' => $profile->tempat_lahir,
                        'tanggal_lahir' => $profile->tanggal_lahir,
                        'jenis_kelamin' => $profile->jenis_kelamin,
                        'alamat' => $profile->alamat,
                        'pendidikan_terakhir' => $profile->pendidikan_terakhir,
                    ]);

                    if ($nikMentah !== '') {
                        $amil->nik_encrypted = $profile->nik_encrypted;
                        $amil->nik_hash = $profile->nik_hash;
                        $amil->nik_masked = $profile->nik_masked;
                    } elseif ($hapusNik) {
                        $amil->nik_encrypted = null;
                        $amil->nik_hash = null;
                        $amil->nik_masked = null;
                    }

                    $amil->save();
                }
            }

            $baru = [
                'name' => $user->name,
                'email' => $user->email,
                'telepon' => $profile->telepon,
                'nik_masked' => $profile->nik_masked,
                'tempat_lahir' => $profile->tempat_lahir,
                'tanggal_lahir' => $profile->tanggal_lahir?->toDateString(),
                'jenis_kelamin' => $profile->jenis_kelamin,
                'alamat' => $profile->alamat,
                'pendidikan_terakhir' => $profile->pendidikan_terakhir,
            ];

            $this->catatAudit(
                'ubah_profil_mandiri',
                User::class,
                $user->id,
                $lama,
                $baru,
            );

            return $user->fresh(['roles', 'profile.bidang', 'profile.fotoBerkas']);
        });
    }
}
