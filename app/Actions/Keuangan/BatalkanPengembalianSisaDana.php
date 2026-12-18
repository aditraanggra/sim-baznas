<?php

namespace App\Actions\Keuangan;

use App\Actions\Action;
use App\Models\Concerns\MencatatAudit;
use App\Models\PengembalianSisaDana;
use App\Models\Permohonan;
use App\Models\PermohonanStatusLog;
use App\Models\User;
use App\Services\Keuangan\AksesKeuanganService;
use App\Services\Keuangan\BkuService;
use App\Services\NotifikasiService;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class BatalkanPengembalianSisaDana extends Action
{
    use MencatatAudit;

    public function __construct(
        private readonly AksesKeuanganService $akses,
        private readonly BkuService $bku,
        private readonly NotifikasiService $notifikasi,
    ) {}

    public function jalankan(array $data): PengembalianSisaDana
    {
        $user = Auth::user();
        $this->akses->pastikanBolehSetujui($user);

        if (! $user instanceof User) {
            throw new AuthorizationException('Pengguna harus login terlebih dahulu.');
        }

        $tervalidasi = validator($data, [
            'id' => ['required', 'integer', 'exists:pengembalian_sisa_dana,id'],
            'alasan_batal' => ['required', 'string', 'min:5', 'max:1000'],
        ], [
            'alasan_batal.required' => 'Alasan pembatalan pengembalian sisa dana wajib diisi.',
            'alasan_batal.min' => 'Alasan pembatalan minimal 5 karakter.',
        ])->validate();

        $pengembalian = PengembalianSisaDana::findOrFail((int) $tervalidasi['id']);

        if ($pengembalian->status === PengembalianSisaDana::STATUS_BATAL) {
            throw ValidationException::withMessages([
                'status' => 'Pengembalian sisa dana ini sudah dibatalkan.',
            ]);
        }

        $this->bku->pastikanPeriodeTerbuka($pengembalian->tanggal->toDateString());
        $alasan = trim((string) $tervalidasi['alasan_batal']);

        return DB::transaction(function () use ($pengembalian, $user, $alasan): PengembalianSisaDana {
            $locked = PengembalianSisaDana::whereKey($pengembalian->id)->lockForUpdate()->firstOrFail();

            if ($locked->status === PengembalianSisaDana::STATUS_BATAL) {
                throw ValidationException::withMessages([
                    'status' => 'Pengembalian sisa dana ini sudah dibatalkan.',
                ]);
            }

            $permohonan = Permohonan::lockForUpdate()->findOrFail($locked->permohonan_id);
            $lama = ['status' => $locked->status, 'alasan_batal' => $locked->alasan_batal];

            $locked->update([
                'status' => PengembalianSisaDana::STATUS_BATAL,
                'dibatalkan_oleh' => $user->id,
                'dibatalkan_at' => now(),
                'alasan_batal' => $alasan,
            ]);

            if ($permohonan->sisa_dana_nominal > 0) {
                $permohonan->forceFill([
                    'sisa_dana_status' => 'menunggu_pengembalian',
                ])->save();
            }

            PermohonanStatusLog::create([
                'permohonan_id' => $permohonan->id,
                'status_kode' => $permohonan->status_kode,
                'status_publik' => Permohonan::statusPublikUntuk($permohonan->status_kode),
                'judul_publik' => 'Pembatalan Pengembalian Sisa Dana',
                'keterangan_internal' => "Catatan pengembalian sisa dana {$locked->nomor} dibatalkan oleh {$user->name} ({$alasan}). Status kembali menunggu pengembalian sisa.",
                'keterangan_publik' => null,
                'user_id' => $user->id,
                'waktu' => now(),
            ]);

            $this->catatAudit(
                'batal_pengembalian_sisa',
                PengembalianSisaDana::class,
                $locked->id,
                $lama,
                [
                    'status' => PengembalianSisaDana::STATUS_BATAL,
                    'dibatalkan_oleh' => $user->id,
                    'sisa_dana_status' => $permohonan->sisa_dana_status,
                ],
                $alasan,
            );

            $this->notifikasi->kirimKePeran(
                ['keuangan', 'kabag_pkp'],
                'pengembalian_sisa_batal',
                "Pengembalian Sisa {$locked->nomor} Dibatalkan",
                "Pengembalian sisa dana {$locked->nomor} untuk permohonan {$permohonan->nomor} dibatalkan ({$alasan}).",
                '/pkp/keuangan/pengeluaran?tab=pengembalian',
                Permohonan::class,
                $permohonan->id,
                $user->id,
            );

            return $locked->fresh(['permohonan', 'dibatalkanOleh']);
        });
    }
}
