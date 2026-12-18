<?php

namespace App\Actions\Distribusi;

use App\Actions\Action;
use App\Models\Concerns\MencatatAudit;
use App\Models\Permohonan;
use App\Models\PermohonanStatusLog;
use App\Models\PermohonanTambahanDana;
use App\Models\User;
use App\Services\MakerChecker;
use App\Services\NotifikasiService;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class ProsesTambahanDanaKetua extends Action
{
    use MencatatAudit;

    public function __construct(
        private readonly MakerChecker $makerChecker,
        private readonly NotifikasiService $notifikasi,
    ) {}

    public function jalankan(array $data): PermohonanTambahanDana
    {
        $user = Auth::user();
        if (! $user instanceof User || ! $user->hasAnyRole(['ketua', 'admin'])) {
            throw new AuthorizationException('Hanya Ketua atau Admin yang dapat memproses persetujuan tambahan dana.');
        }

        $tervalidasi = validator($data, [
            'tambahan_dana_id' => ['required', 'integer', 'exists:permohonan_tambahan_dana,id'],
            'keputusan' => ['required', Rule::in(['setujui', 'tolak'])],
            'nominal_disetujui' => ['required_if:keputusan,setujui', 'nullable', 'integer', 'min:1'],
            'catatan_ketua' => ['required_if:keputusan,tolak', 'nullable', 'string', 'min:5', 'max:1000'],
        ], [
            'nominal_disetujui.required_if' => 'Nominal tambahan dana yang disetujui Ketua wajib diisi.',
            'nominal_disetujui.min' => 'Nominal tambahan dana yang disetujui minimal Rp 1.',
            'catatan_ketua.required_if' => 'Alasan penolakan tambahan dana wajib diisi minimal 5 karakter.',
            'catatan_ketua.min' => 'Catatan Ketua minimal 5 karakter.',
        ])->validate();

        return DB::transaction(function () use ($tervalidasi, $user): PermohonanTambahanDana {
            $tambahan = PermohonanTambahanDana::lockForUpdate()->findOrFail((int) $tervalidasi['tambahan_dana_id']);
            $permohonan = Permohonan::with('mustahik')->lockForUpdate()->findOrFail($tambahan->permohonan_id);

            if ($tambahan->status !== PermohonanTambahanDana::STATUS_MENUNGGU_ACC_KETUA) {
                throw ValidationException::withMessages([
                    'status' => 'Pengajuan tambahan dana ini sudah diproses atau dibatalkan.',
                ]);
            }

            if ($permohonan->status_kode !== 'dana_tersedia') {
                throw ValidationException::withMessages([
                    'status_kode' => 'Tambahan dana hanya dapat diproses ketika permohonan berada pada Tahap 7 (Dana Tersedia).',
                ]);
            }

            $this->makerChecker->pastikanBukanPembuat(
                $tambahan->diajukan_oleh,
                $user,
                'pengajuan tambahan dana ini',
                izinkanAdmin: true,
            );

            $keputusan = (string) $tervalidasi['keputusan'];
            $catatan = ! empty($tervalidasi['catatan_ketua']) ? trim((string) $tervalidasi['catatan_ketua']) : null;
            $lama = $tambahan->only(['status', 'nominal_disetujui', 'catatan_ketua']);

            if ($keputusan === 'setujui') {
                $nominalAcc = (int) $tervalidasi['nominal_disetujui'];
                $tambahan->forceFill([
                    'status' => PermohonanTambahanDana::STATUS_MENUNGGU_KEUANGAN,
                    'nominal_disetujui' => $nominalAcc,
                    'diproses_ketua_oleh' => $user->id,
                    'diproses_ketua_at' => now(),
                    'catatan_ketua' => $catatan,
                ])->save();

                $totalTambahanDisetujui = (int) $permohonan->tambahanDana()
                    ->reorder()
                    ->whereIn('status', [
                        PermohonanTambahanDana::STATUS_MENUNGGU_KEUANGAN,
                        PermohonanTambahanDana::STATUS_DICAIRKAN,
                    ])
                    ->selectRaw('COALESCE(SUM(COALESCE(nominal_disetujui, nominal_usulan)), 0)::bigint AS total')
                    ->value('total');

                $nominalAwal = (int) ($permohonan->nominalDisetujuiAwalEfektif() ?? 0);
                $totalKumulatif = $nominalAwal + $totalTambahanDisetujui;

                $permohonan->forceFill([
                    'nominal_disetujui_awal' => $nominalAwal,
                    'nominal_disetujui' => $totalKumulatif,
                ])->save();

                $nominalFormatted = number_format($nominalAcc, 0, ',', '.');
                $totalFormatted = number_format($totalKumulatif, 0, ',', '.');

                PermohonanStatusLog::create([
                    'permohonan_id' => $permohonan->id,
                    'status_kode' => 'dana_tersedia',
                    'status_publik' => Permohonan::statusPublikUntuk('dana_tersedia'),
                    'judul_publik' => 'Tambahan Dana Disetujui Ketua',
                    'keterangan_internal' => "Ketua menyetujui tambahan dana (Adendum ke-{$tambahan->urutan}) sebesar Rp {$nominalFormatted} (total ACC kumulatif menjadi Rp {$totalFormatted}). Menunggu penyerahan selisih dana oleh Bagian Keuangan."
                        .($catatan ? " Catatan Ketua: {$catatan}" : ''),
                    'keterangan_publik' => null,
                    'user_id' => $user->id,
                    'waktu' => now(),
                ]);

                $this->catatAudit(
                    'acc_tambahan_dana',
                    PermohonanTambahanDana::class,
                    $tambahan->id,
                    $lama,
                    [
                        'status' => $tambahan->status,
                        'nominal_disetujui' => $nominalAcc,
                        'nominal_disetujui_kumulatif' => $totalKumulatif,
                    ],
                    $catatan,
                );

                $this->notifikasi->kirimKePeran(
                    ['keuangan', 'kabag_pkp'],
                    'keuangan_tambahan_dana',
                    "Tambahan Dana {$permohonan->nomor}",
                    "Ketua menyetujui tambahan dana Rp {$nominalFormatted} (Adendum ke-{$tambahan->urutan}) untuk {$permohonan->mustahik?->nama}. Silakan terbitkan Pengeluaran Kas Tambahan.",
                    "/distribusi/permohonan/{$permohonan->id}",
                    Permohonan::class,
                    $permohonan->id,
                    $user->id,
                );

                if ($tambahan->diajukan_oleh && (int) $tambahan->diajukan_oleh !== $user->id) {
                    $this->notifikasi->kirimKeUser(
                        $tambahan->diajukan_oleh,
                        'adendum_disetujui',
                        "Tambahan Dana {$permohonan->nomor} Disetujui",
                        "Pengajuan tambahan dana Anda disetujui Ketua sebesar Rp {$nominalFormatted} dan diteruskan ke Bagian Keuangan.",
                        "/distribusi/permohonan/{$permohonan->id}",
                        Permohonan::class,
                        $permohonan->id,
                    );
                }
            } else {
                $tambahan->forceFill([
                    'status' => PermohonanTambahanDana::STATUS_DITOLAK,
                    'diproses_ketua_oleh' => $user->id,
                    'diproses_ketua_at' => now(),
                    'catatan_ketua' => $catatan,
                ])->save();

                PermohonanStatusLog::create([
                    'permohonan_id' => $permohonan->id,
                    'status_kode' => 'dana_tersedia',
                    'status_publik' => Permohonan::statusPublikUntuk('dana_tersedia'),
                    'judul_publik' => 'Tambahan Dana Tidak Disetujui',
                    'keterangan_internal' => "Pengajuan tambahan dana (Adendum ke-{$tambahan->urutan}) tidak disetujui Ketua. Permohonan tetap di Tahap 7 dengan dana awal. Alasan: {$catatan}",
                    'keterangan_publik' => null,
                    'user_id' => $user->id,
                    'waktu' => now(),
                ]);

                $this->catatAudit(
                    'tolak_tambahan_dana',
                    PermohonanTambahanDana::class,
                    $tambahan->id,
                    $lama,
                    ['status' => $tambahan->status, 'catatan_ketua' => $catatan],
                    $catatan,
                );

                if ($tambahan->diajukan_oleh && (int) $tambahan->diajukan_oleh !== $user->id) {
                    $this->notifikasi->kirimKeUser(
                        $tambahan->diajukan_oleh,
                        'adendum_ditolak',
                        "Tambahan Dana {$permohonan->nomor} Ditolak",
                        "Pengajuan tambahan dana ditolak Ketua: {$catatan}. Permohonan tetap melanjutkan realisasi dengan dana awal.",
                        "/distribusi/permohonan/{$permohonan->id}",
                        Permohonan::class,
                        $permohonan->id,
                    );
                }

                $this->notifikasi->kirimKePeran(
                    ['pelayanan_mustahik'],
                    'adendum_ditolak',
                    "Tambahan Dana {$permohonan->nomor} Ditolak",
                    "Pengajuan tambahan dana tidak disetujui Ketua ({$catatan}). Realisasi Tahap 7 dapat dilanjutkan dengan dana awal.",
                    "/distribusi/permohonan/{$permohonan->id}",
                    Permohonan::class,
                    $permohonan->id,
                    $user->id,
                );
            }

            return $tambahan->fresh(['permohonan', 'diajukanOleh', 'diprosesKetuaOleh']);
        });
    }
}
