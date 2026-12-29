<?php

namespace App\Actions\Administrasi;

use App\Actions\Action;
use App\Models\Concerns\MencatatAudit;
use App\Models\Desa;
use App\Models\SuratMasuk;
use App\Services\Administrasi\AksesPersuratanService;
use Carbon\Carbon;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class UbahSuratMasuk extends Action
{
    use MencatatAudit;

    public function __construct(
        private readonly AksesPersuratanService $akses,
    ) {}

    public function jalankan(array $data): SuratMasuk
    {
        $user = Auth::user();
        if (! $user || ! $this->akses->bolehKelolaSurat($user)) {
            throw new AuthorizationException('Anda tidak memiliki wewenang mengubah surat masuk.');
        }

        $tervalidasi = validator($data, [
            'surat_masuk_id' => ['required', 'integer', 'exists:surat_masuk,id'],
            'nomor_surat' => ['required', 'string', 'max:128'],
            'tanggal_surat' => ['required', 'date'],
            'tanggal_terima' => ['required', 'date'],
            'pengirim' => ['required', 'string', 'max:200'],
            'alamat' => ['nullable', 'string', 'max:500'],
            'kecamatan_id' => ['nullable', 'integer', 'exists:kecamatan,id'],
            'desa_id' => ['nullable', 'integer', 'exists:desa,id'],
            'no_hp' => ['nullable', 'string', 'regex:/^[0-9]+$/', 'min:8', 'max:20'],
            'perihal' => ['required', 'string', 'max:255'],
            'ringkasan' => ['nullable', 'string', 'max:2000'],
            'sifat' => ['required', 'in:biasa,penting,segera,rahasia'],
        ])->validate();

        $surat = SuratMasuk::findOrFail($tervalidasi['surat_masuk_id']);

        if ($surat->status_kode === 'selesai') {
            throw ValidationException::withMessages([
                'surat_masuk' => 'Surat masuk yang sudah selesai tidak dapat diubah.',
            ]);
        }

        $kecamatanId = ! empty($tervalidasi['kecamatan_id']) ? (int) $tervalidasi['kecamatan_id'] : null;
        $desaId = ! empty($tervalidasi['desa_id']) ? (int) $tervalidasi['desa_id'] : null;

        if ($desaId !== null) {
            $desa = Desa::find($desaId);
            if ($desa && $kecamatanId !== null && (int) $desa->kecamatan_id !== $kecamatanId) {
                throw ValidationException::withMessages([
                    'desa_id' => 'Desa yang dipilih tidak sesuai dengan kecamatan.',
                ]);
            }
            if ($desa && $kecamatanId === null) {
                $kecamatanId = (int) $desa->kecamatan_id;
            }
        }

        $kolomAudit = [
            'nomor_surat',
            'tanggal_surat',
            'tanggal_terima',
            'pengirim',
            'alamat',
            'kecamatan_id',
            'desa_id',
            'no_hp',
            'perihal',
            'ringkasan',
            'sifat',
        ];

        return DB::transaction(function () use ($surat, $tervalidasi, $kecamatanId, $desaId, $kolomAudit): SuratMasuk {
            $nilaiLama = $surat->only($kolomAudit);
            $nilaiLama['tanggal_surat'] = $surat->tanggal_surat?->toDateString();
            $nilaiLama['tanggal_terima'] = $surat->tanggal_terima?->toDateString();

            $surat->update([
                'nomor_surat' => trim($tervalidasi['nomor_surat']),
                'tanggal_surat' => Carbon::parse($tervalidasi['tanggal_surat'])->toDateString(),
                'tanggal_terima' => Carbon::parse($tervalidasi['tanggal_terima'])->toDateString(),
                'pengirim' => trim($tervalidasi['pengirim']),
                'alamat' => ! empty($tervalidasi['alamat']) ? trim((string) $tervalidasi['alamat']) : null,
                'kecamatan_id' => $kecamatanId,
                'desa_id' => $desaId,
                'no_hp' => ! empty($tervalidasi['no_hp']) ? trim((string) $tervalidasi['no_hp']) : null,
                'perihal' => trim($tervalidasi['perihal']),
                'ringkasan' => ! empty($tervalidasi['ringkasan']) ? trim((string) $tervalidasi['ringkasan']) : null,
                'sifat' => $tervalidasi['sifat'],
            ]);

            $nilaiBaru = $surat->only($kolomAudit);
            $nilaiBaru['tanggal_surat'] = $surat->tanggal_surat?->toDateString();
            $nilaiBaru['tanggal_terima'] = $surat->tanggal_terima?->toDateString();

            $this->catatAudit(
                'ubah',
                SuratMasuk::class,
                $surat->id,
                $nilaiLama,
                $nilaiBaru,
            );

            return $surat->fresh();
        });
    }
}
