<?php

use App\Models\User;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('user_profiles') || ! Schema::hasTable('amil') || ! Schema::hasColumn('users', 'amil_id')) {
            return;
        }

        $profiles = DB::table('user_profiles as up')
            ->join('users as u', 'u.id', '=', 'up.user_id')
            ->whereNull('u.amil_id')
            ->where(function ($q): void {
                $q->whereNotNull('up.nip')
                    ->orWhereNotNull('up.jabatan')
                    ->orWhereNotNull('up.bidang_id')
                    ->orWhereNotNull('up.status_kepegawaian')
                    ->orWhereNotNull('up.tanggal_masuk')
                    ->orWhereNotNull('up.nomor_sk');
            })
            ->select([
                'up.*',
                'u.name as user_name',
                'u.email as user_email',
                'u.status as user_status',
            ])
            ->get();

        foreach ($profiles as $p) {
            $peran = DB::table('model_has_roles as mhr')
                ->join('roles as r', 'r.id', '=', 'mhr.role_id')
                ->where('mhr.model_id', $p->user_id)
                ->whereIn('mhr.model_type', [User::class, 'App\\Models\\User'])
                ->pluck('r.name');

            if ($peran->isNotEmpty() && $peran->every(fn (string $nama) => $nama === 'upz')) {
                continue;
            }

            $nip = $p->nip;
            if ($nip !== null && DB::table('amil')->where('nip', $nip)->exists()) {
                $nip = null;
            }

            $nikEncrypted = $p->nik_encrypted;
            $nikHash = $p->nik_hash;
            $nikMasked = $p->nik_masked;
            if ($nikHash !== null && DB::table('amil')->where('nik_hash', $nikHash)->exists()) {
                $nikEncrypted = null;
                $nikHash = null;
                $nikMasked = null;
            }

            $now = now();
            $amilId = DB::table('amil')->insertGetId([
                'nip' => $nip,
                'nama' => $p->user_name,
                'foto_berkas_id' => $p->foto_berkas_id,
                'nik_encrypted' => $nikEncrypted,
                'nik_hash' => $nikHash,
                'nik_masked' => $nikMasked,
                'tempat_lahir' => $p->tempat_lahir,
                'tanggal_lahir' => $p->tanggal_lahir,
                'jenis_kelamin' => $p->jenis_kelamin,
                'telepon' => $p->telepon,
                'email' => $p->user_email,
                'alamat' => $p->alamat,
                'pendidikan_terakhir' => $p->pendidikan_terakhir,
                'jabatan_id' => null,
                'jabatan_catatan' => $p->jabatan,
                'bidang_id' => $p->bidang_id,
                'status_kepegawaian' => $p->status_kepegawaian ?: 'tetap',
                'status_aktif' => ($p->user_status ?? 'aktif') === 'nonaktif' ? 'nonaktif' : 'aktif',
                'tanggal_masuk' => $p->tanggal_masuk,
                'tanggal_berhenti' => null,
                'nomor_sk_terakhir' => $p->nomor_sk,
                'catatan' => null,
                'created_by' => $p->created_by ?? $p->user_id,
                'created_at' => $now,
                'updated_at' => $now,
            ]);

            if (! empty($p->nomor_sk)) {
                DB::table('amil_dokumen')->insert([
                    'amil_id' => $amilId,
                    'jenis' => 'sk_pengangkatan',
                    'judul' => 'SK Pengangkatan',
                    'nomor_dokumen' => $p->nomor_sk,
                    'tanggal_terbit' => $p->tanggal_masuk,
                    'berlaku_mulai' => $p->tanggal_masuk,
                    'berlaku_sampai' => null,
                    'adalah_sk_aktif' => true,
                    'berkas_privat_id' => null,
                    'keterangan' => 'Dimigrasikan otomatis dari profil pengguna.',
                    'created_by' => $p->created_by ?? $p->user_id,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }

            DB::table('users')
                ->where('id', $p->user_id)
                ->update(['amil_id' => $amilId]);
        }
    }

    public function down(): void
    {
        // Pembatalan tabel dilakukan oleh migrasi pembuatan tabel SDM amil.
    }
};
