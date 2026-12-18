<?php

namespace App\Actions\Sdm;

use App\Actions\Action;
use App\Models\Amil;
use App\Models\Concerns\MencatatAudit;
use App\Models\User;
use App\Models\UserProfile;
use App\Services\IdentitasPribadiService;
use App\Services\Sdm\AksesSdmService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class SimpanAmil extends Action
{
    use MencatatAudit;

    public function __construct(
        private readonly AksesSdmService $aksesSdm,
        private readonly IdentitasPribadiService $identitas,
    ) {}

    public function jalankan(array $data): Amil
    {
        if (Auth::user()) {
            $this->aksesSdm->pastikanBolehKelola(Auth::user());
        }

        $id = isset($data['id']) && $data['id'] !== '' ? (int) $data['id'] : null;
        $nikMentah = isset($data['nik']) ? $this->identitas->bersihkanDigit((string) $data['nik']) : '';
        $hapusNik = (bool) ($data['hapus_nik'] ?? false);

        $siap = [
            'id' => $id,
            'nip' => isset($data['nip']) && trim((string) $data['nip']) !== '' ? trim((string) $data['nip']) : null,
            'nama' => trim((string) ($data['nama'] ?? '')),
            'nik' => $nikMentah !== '' ? $nikMentah : null,
            'tempat_lahir' => isset($data['tempat_lahir']) && trim((string) $data['tempat_lahir']) !== '' ? trim((string) $data['tempat_lahir']) : null,
            'tanggal_lahir' => ! empty($data['tanggal_lahir']) ? $data['tanggal_lahir'] : null,
            'jenis_kelamin' => ! empty($data['jenis_kelamin']) ? $data['jenis_kelamin'] : null,
            'telepon' => isset($data['telepon']) && trim((string) $data['telepon']) !== '' ? (string) $data['telepon'] : null,
            'email' => isset($data['email']) && trim((string) $data['email']) !== '' ? strtolower(trim((string) $data['email'])) : null,
            'alamat' => isset($data['alamat']) && trim((string) $data['alamat']) !== '' ? trim((string) $data['alamat']) : null,
            'pendidikan_terakhir' => ! empty($data['pendidikan_terakhir']) ? $data['pendidikan_terakhir'] : null,
            'jabatan_id' => ! empty($data['jabatan_id']) ? (int) $data['jabatan_id'] : null,
            'jabatan_catatan' => isset($data['jabatan_catatan']) && trim((string) $data['jabatan_catatan']) !== '' ? trim((string) $data['jabatan_catatan']) : null,
            'bidang_id' => ! empty($data['bidang_id']) ? (int) $data['bidang_id'] : null,
            'status_kepegawaian' => ! empty($data['status_kepegawaian']) ? $data['status_kepegawaian'] : 'tetap',
            'status_aktif' => ! empty($data['status_aktif']) ? $data['status_aktif'] : 'aktif',
            'tanggal_masuk' => ! empty($data['tanggal_masuk']) ? $data['tanggal_masuk'] : null,
            'tanggal_berhenti' => ! empty($data['tanggal_berhenti']) ? $data['tanggal_berhenti'] : null,
            'nomor_sk_terakhir' => isset($data['nomor_sk_terakhir']) && trim((string) $data['nomor_sk_terakhir']) !== '' ? trim((string) $data['nomor_sk_terakhir']) : null,
            'catatan' => isset($data['catatan']) && trim((string) $data['catatan']) !== '' ? trim((string) $data['catatan']) : null,
            'user_id' => array_key_exists('user_id', $data) && $data['user_id'] !== '' && $data['user_id'] !== null
                ? (int) $data['user_id']
                : null,
        ];

        $tervalidasi = validator($siap, [
            'id' => ['nullable', 'integer', 'exists:amil,id'],
            'nip' => ['nullable', 'string', 'max:64', Rule::unique('amil', 'nip')->ignore($id)],
            'nama' => ['required', 'string', 'max:255'],
            'nik' => ['nullable', 'digits:16'],
            'tempat_lahir' => ['nullable', 'string', 'max:120'],
            'tanggal_lahir' => ['nullable', 'date', 'before_or_equal:today'],
            'jenis_kelamin' => ['nullable', Rule::in(array_keys(Amil::JENIS_KELAMIN))],
            'telepon' => ['nullable', 'string', 'max:32'],
            'email' => ['nullable', 'string', 'lowercase', 'email', 'max:255'],
            'alamat' => ['nullable', 'string', 'max:1000'],
            'pendidikan_terakhir' => ['nullable', Rule::in(Amil::PENDIDIKAN_OPSI)],
            'jabatan_id' => ['nullable', 'integer', 'exists:jabatan,id'],
            'jabatan_catatan' => ['nullable', 'string', 'max:120'],
            'bidang_id' => ['nullable', 'integer', 'exists:bidang,id'],
            'status_kepegawaian' => ['required', Rule::in(array_keys(Amil::STATUS_KEPEGAWAIAN))],
            'status_aktif' => ['required', Rule::in(array_keys(Amil::STATUS_AKTIF))],
            'tanggal_masuk' => ['nullable', 'date'],
            'tanggal_berhenti' => ['nullable', 'date'],
            'nomor_sk_terakhir' => ['nullable', 'string', 'max:120'],
            'catatan' => ['nullable', 'string', 'max:1000'],
            'user_id' => ['nullable', 'integer', 'exists:users,id'],
        ])->validate();

        $amilLama = $id ? Amil::with('user')->findOrFail($id) : null;
        $kelolaTautanUser = array_key_exists('user_id', $data);
        $targetUser = null;

        if ($kelolaTautanUser && $tervalidasi['user_id'] !== null) {
            $targetUser = User::with('roles')->findOrFail((int) $tervalidasi['user_id']);
            if ($targetUser->adalahUpzEksternal()) {
                throw ValidationException::withMessages([
                    'user_id' => 'Akun pengurus UPZ eksternal tidak dapat ditautkan ke data amil.',
                ]);
            }
            if ($targetUser->amil_id !== null && (int) $targetUser->amil_id !== (int) $id) {
                throw ValidationException::withMessages([
                    'user_id' => 'Akun pengguna tersebut sudah tertaut ke data amil lain.',
                ]);
            }
        }

        $nikHashBaru = null;
        if ($nikMentah !== '') {
            $nikHashBaru = $this->identitas->hashPencarian($nikMentah);

            $nikDuplikatAmil = Amil::query()
                ->where('nik_hash', $nikHashBaru)
                ->when($id !== null, fn ($q) => $q->where('id', '!=', $id))
                ->exists();

            if ($nikDuplikatAmil) {
                throw ValidationException::withMessages([
                    'nik' => 'NIK sudah terdaftar pada data amil lain.',
                ]);
            }

            $userTertautId = $kelolaTautanUser ? $tervalidasi['user_id'] : $amilLama?->user?->id;
            if (Schema::hasTable('user_profiles')) {
                $nikDuplikatProfil = UserProfile::query()
                    ->where('nik_hash', $nikHashBaru)
                    ->when($userTertautId !== null, fn ($q) => $q->where('user_id', '!=', $userTertautId))
                    ->exists();

                if ($nikDuplikatProfil) {
                    throw ValidationException::withMessages([
                        'nik' => 'NIK sudah terdaftar pada akun pengguna lain.',
                    ]);
                }
            }
        }

        return DB::transaction(function () use (
            $amilLama,
            $tervalidasi,
            $nikMentah,
            $nikHashBaru,
            $hapusNik,
            $kelolaTautanUser,
            $targetUser,
        ): Amil {
            $amil = $amilLama ?? new Amil;
            $lama = $amil->exists ? [
                'nip' => $amil->nip,
                'nama' => $amil->nama,
                'nik_masked' => $amil->nik_masked,
                'tempat_lahir' => $amil->tempat_lahir,
                'tanggal_lahir' => $amil->tanggal_lahir?->toDateString(),
                'jenis_kelamin' => $amil->jenis_kelamin,
                'telepon' => $amil->telepon,
                'email' => $amil->email,
                'alamat' => $amil->alamat,
                'pendidikan_terakhir' => $amil->pendidikan_terakhir,
                'jabatan_id' => $amil->jabatan_id,
                'jabatan_catatan' => $amil->jabatan_catatan,
                'bidang_id' => $amil->bidang_id,
                'status_kepegawaian' => $amil->status_kepegawaian,
                'status_aktif' => $amil->status_aktif,
                'tanggal_masuk' => $amil->tanggal_masuk?->toDateString(),
                'tanggal_berhenti' => $amil->tanggal_berhenti?->toDateString(),
                'nomor_sk_terakhir' => $amil->nomor_sk_terakhir,
                'user_id' => $amil->user?->id,
            ] : null;

            $teleponNormal = $this->identitas->normalisasiTelepon($tervalidasi['telepon'] ?? null);

            $atribut = [
                'nip' => $tervalidasi['nip'],
                'nama' => $tervalidasi['nama'],
                'tempat_lahir' => $tervalidasi['tempat_lahir'],
                'tanggal_lahir' => $tervalidasi['tanggal_lahir'],
                'jenis_kelamin' => $tervalidasi['jenis_kelamin'],
                'telepon' => $teleponNormal,
                'email' => $tervalidasi['email'],
                'alamat' => $tervalidasi['alamat'],
                'pendidikan_terakhir' => $tervalidasi['pendidikan_terakhir'],
                'jabatan_id' => $tervalidasi['jabatan_id'],
                'jabatan_catatan' => $tervalidasi['jabatan_catatan'],
                'bidang_id' => $tervalidasi['bidang_id'],
                'status_kepegawaian' => $tervalidasi['status_kepegawaian'],
                'status_aktif' => $tervalidasi['status_aktif'],
                'tanggal_masuk' => $tervalidasi['tanggal_masuk'],
                'tanggal_berhenti' => $tervalidasi['tanggal_berhenti'],
                'nomor_sk_terakhir' => $tervalidasi['nomor_sk_terakhir'],
                'catatan' => $tervalidasi['catatan'],
            ];

            if ($nikMentah !== '') {
                $atribut['nik_encrypted'] = $this->identitas->enkripsi($nikMentah);
                $atribut['nik_hash'] = $nikHashBaru;
                $atribut['nik_masked'] = $this->identitas->maskNik($nikMentah);
            } elseif ($hapusNik) {
                $atribut['nik_encrypted'] = null;
                $atribut['nik_hash'] = null;
                $atribut['nik_masked'] = null;
            }

            if (! $amil->exists) {
                $atribut['created_by'] = Auth::id();
            }

            $amil->fill($atribut);
            $amil->save();

            $userLama = $amilLama?->user;
            $userTertaut = $userLama;

            if ($kelolaTautanUser) {
                if ($userLama && (! $targetUser || (int) $userLama->id !== (int) $targetUser->id)) {
                    $userLama->amil_id = null;
                    $userLama->save();
                }

                if ($targetUser && (int) $targetUser->amil_id !== (int) $amil->id) {
                    $targetUser->amil_id = $amil->id;
                    $targetUser->save();
                }

                $userTertaut = $targetUser;
            }

            $amil->load(['jabatan', 'bidang', 'skAktif']);

            if ($userTertaut && Schema::hasTable('user_profiles')) {
                $profile = UserProfile::firstOrNew(['user_id' => $userTertaut->id]);
                if (! $profile->exists) {
                    $profile->created_by = Auth::id() ?? $userTertaut->id;
                }

                $profile->fill([
                    'nip' => $amil->nip,
                    'jabatan' => $amil->namaJabatan(),
                    'bidang_id' => $amil->bidang_id,
                    'status_kepegawaian' => $amil->status_kepegawaian,
                    'tanggal_masuk' => $amil->tanggal_masuk,
                    'nomor_sk' => $amil->nomorSkAktif(),
                    'telepon' => $amil->telepon ?? $profile->telepon,
                    'tempat_lahir' => $amil->tempat_lahir ?? $profile->tempat_lahir,
                    'tanggal_lahir' => $amil->tanggal_lahir ?? $profile->tanggal_lahir,
                    'jenis_kelamin' => $amil->jenis_kelamin ?? $profile->jenis_kelamin,
                    'alamat' => $amil->alamat ?? $profile->alamat,
                    'pendidikan_terakhir' => $amil->pendidikan_terakhir ?? $profile->pendidikan_terakhir,
                ]);

                if ($nikMentah !== '') {
                    $profile->nik_encrypted = $amil->nik_encrypted;
                    $profile->nik_hash = $amil->nik_hash;
                    $profile->nik_masked = $amil->nik_masked;
                } elseif ($hapusNik) {
                    $profile->nik_encrypted = null;
                    $profile->nik_hash = null;
                    $profile->nik_masked = null;
                }

                if ($profile->foto_berkas_id === null && $amil->foto_berkas_id !== null) {
                    $profile->foto_berkas_id = $amil->foto_berkas_id;
                }

                $profile->save();
            }

            $this->catatAudit(
                $amil->wasRecentlyCreated ? 'buat_amil' : 'ubah_amil',
                Amil::class,
                $amil->id,
                $lama,
                [
                    'nip' => $amil->nip,
                    'nama' => $amil->nama,
                    'nik_masked' => $amil->nik_masked,
                    'tempat_lahir' => $amil->tempat_lahir,
                    'tanggal_lahir' => $amil->tanggal_lahir?->toDateString(),
                    'jenis_kelamin' => $amil->jenis_kelamin,
                    'telepon' => $amil->telepon,
                    'email' => $amil->email,
                    'alamat' => $amil->alamat,
                    'pendidikan_terakhir' => $amil->pendidikan_terakhir,
                    'jabatan_id' => $amil->jabatan_id,
                    'jabatan_catatan' => $amil->jabatan_catatan,
                    'bidang_id' => $amil->bidang_id,
                    'status_kepegawaian' => $amil->status_kepegawaian,
                    'status_aktif' => $amil->status_aktif,
                    'tanggal_masuk' => $amil->tanggal_masuk?->toDateString(),
                    'tanggal_berhenti' => $amil->tanggal_berhenti?->toDateString(),
                    'nomor_sk_terakhir' => $amil->nomor_sk_terakhir,
                    'user_id' => $userTertaut?->id,
                ],
            );

            return $amil->fresh(['jabatan', 'bidang', 'fotoBerkas', 'user', 'skAktif']);
        });
    }
}
