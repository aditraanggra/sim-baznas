<?php

namespace App\Actions\Distribusi;

use App\Actions\Action;
use App\Models\Concerns\MencatatAudit;
use App\Models\Permohonan;
use App\Models\PermohonanStatusLog;
use App\Models\PermohonanTambahanDana;
use App\Models\User;
use App\Services\BerkasPrivatService;
use App\Services\NotifikasiService;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class AjukanTambahanDana extends Action
{
    use MencatatAudit;

    /** @var list<string> */
    public const PERAN_PENGAJU = [
        'pelayanan_mustahik',
        'staf_pendistribusian',
        'staf_pendayagunaan',
        'kabag_pendis_pendag',
        'admin',
    ];

    public function __construct(
        private readonly BerkasPrivatService $berkasService,
        private readonly NotifikasiService $notifikasi,
    ) {}

    public function jalankan(array $data): PermohonanTambahanDana
    {
        $user = Auth::user();
        if (! $user instanceof User || ! $user->hasAnyRole(self::PERAN_PENGAJU)) {
            throw new AuthorizationException('Peran Anda tidak berwenang mengajukan tambahan dana permohonan bantuan.');
        }

        $tervalidasi = validator($data, [
            'permohonan_id' => ['required', 'integer', 'exists:permohonan,id'],
            'nominal_usulan' => ['required', 'integer', 'min:1'],
            'alasan' => ['required', 'string', 'min:5', 'max:2000'],
            'berkas_pendukung' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:5120'],
        ], [
            'nominal_usulan.required' => 'Nominal tambahan dana wajib diisi.',
            'nominal_usulan.min' => 'Nominal tambahan dana minimal Rp 1.',
            'alasan.required' => 'Alasan pengajuan tambahan dana wajib diisi.',
            'alasan.min' => 'Alasan pengajuan tambahan dana minimal 5 karakter.',
        ])->validate();

        $alasan = trim((string) $tervalidasi['alasan']);
        $nominalUsulan = (int) $tervalidasi['nominal_usulan'];

        return DB::transaction(function () use ($tervalidasi, $user, $alasan, $nominalUsulan): PermohonanTambahanDana {
            $permohonan = Permohonan::with('mustahik')->lockForUpdate()->findOrFail((int) $tervalidasi['permohonan_id']);

            if ($permohonan->status_kode !== 'dana_tersedia') {
                throw ValidationException::withMessages([
                    'status_kode' => 'Tambahan dana hanya dapat diajukan saat permohonan berada pada Tahap 7 (Dana Tersedia).',
                ]);
            }

            $punyaDanaAwalFinal = $permohonan->pengeluaranKasFinal()
                ->whereNull('permohonan_tambahan_dana_id')
                ->exists();

            if (! $punyaDanaAwalFinal) {
                throw ValidationException::withMessages([
                    'permohonan_id' => 'Dana awal dari Bagian Keuangan harus sudah berstatus final sebelum mengajukan tambahan dana.',
                ]);
            }

            if ($permohonan->tambahanDanaAktif()->exists()) {
                throw ValidationException::withMessages([
                    'permohonan_id' => 'Permohonan ini masih memiliki pengajuan tambahan dana yang sedang diproses. Selesaikan atau batalkan pengajuan aktif terlebih dahulu.',
                ]);
            }

            if ($permohonan->nominal_disetujui_awal === null && $permohonan->nominal_disetujui !== null) {
                $permohonan->forceFill([
                    'nominal_disetujui_awal' => (int) $permohonan->nominal_disetujui,
                ])->save();
            }

            $berkasPendukungId = null;
            if (($tervalidasi['berkas_pendukung'] ?? null) instanceof UploadedFile) {
                $berkas = $this->berkasService->unggah($tervalidasi['berkas_pendukung'], 'permohonan', [
                    'entitas_tipe' => PermohonanTambahanDana::class,
                    'entitas_id' => null,
                    'bidang_kode' => 'distribusi',
                ]);
                $berkasPendukungId = $berkas->id;
            }

            $urutanBerikutnya = ((int) $permohonan->tambahanDana()->max('urutan')) + 1;

            $tambahan = PermohonanTambahanDana::create([
                'permohonan_id' => $permohonan->id,
                'urutan' => $urutanBerikutnya,
                'nominal_usulan' => $nominalUsulan,
                'alasan' => $alasan,
                'berkas_pendukung_id' => $berkasPendukungId,
                'status' => PermohonanTambahanDana::STATUS_MENUNGGU_ACC_KETUA,
                'diajukan_oleh' => $user->id,
                'diajukan_at' => now(),
                'created_by' => $user->id,
            ]);

            if ($tambahan->berkasPendukung) {
                $tambahan->berkasPendukung->update(['entitas_id' => $tambahan->id]);
            }

            $nominalFormatted = number_format($nominalUsulan, 0, ',', '.');

            PermohonanStatusLog::create([
                'permohonan_id' => $permohonan->id,
                'status_kode' => 'dana_tersedia',
                'status_publik' => Permohonan::statusPublikUntuk('dana_tersedia'),
                'judul_publik' => 'Penyesuaian Nominal Bantuan',
                'keterangan_internal' => "Pengajuan tambahan dana (Adendum ke-{$urutanBerikutnya}) sebesar Rp {$nominalFormatted} diajukan oleh {$user->name} dan menunggu ACC Ketua. Alasan: {$alasan}",
                'keterangan_publik' => null,
                'user_id' => $user->id,
                'waktu' => now(),
            ]);

            $this->catatAudit(
                'ajukan_tambahan_dana',
                PermohonanTambahanDana::class,
                $tambahan->id,
                null,
                [
                    'permohonan_id' => $permohonan->id,
                    'urutan' => $urutanBerikutnya,
                    'nominal_usulan' => $nominalUsulan,
                    'status' => $tambahan->status,
                ],
                $alasan,
            );

            $this->notifikasi->kirimKePeran(
                ['ketua'],
                'adendum_tambahan_dana',
                "ACC Tambahan Dana {$permohonan->nomor}",
                "Pengajuan tambahan dana Rp {$nominalFormatted} (Adendum ke-{$urutanBerikutnya}) untuk {$permohonan->mustahik?->nama} menunggu persetujuan Ketua.",
                "/distribusi/permohonan/{$permohonan->id}",
                Permohonan::class,
                $permohonan->id,
                $user->id,
            );

            return $tambahan->fresh(['permohonan', 'diajukanOleh', 'berkasPendukung']);
        });
    }
}
