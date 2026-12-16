<?php

namespace App\Actions\Keuangan;

use App\Actions\Action;
use App\Models\Coa;
use App\Models\Concerns\MencatatAudit;
use App\Models\KategoriAset;
use App\Models\KeuanganPengaturan;
use App\Models\RekeningBank;
use App\Models\SumberDana;
use App\Services\Keuangan\AksesKeuanganService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ToggleAktifCoa extends Action
{
    use MencatatAudit;

    public function __construct(private readonly AksesKeuanganService $akses) {}

    public function jalankan(array $data): Coa
    {
        $this->akses->pastikanBolehKelola(Auth::user());

        $tervalidasi = validator($data, [
            'id' => ['required', 'integer', 'exists:coa,id'],
            'aktif' => ['required', 'boolean'],
            'alasan' => ['nullable', 'string', 'max:500'],
        ])->validate();

        $coa = Coa::findOrFail((int) $tervalidasi['id']);
        $aktifBaru = (bool) $tervalidasi['aktif'];
        $alasan = ! empty($tervalidasi['alasan']) ? trim((string) $tervalidasi['alasan']) : null;

        if (! $aktifBaru) {
            if ($coa->is_sistem) {
                throw ValidationException::withMessages([
                    'aktif' => 'Akun COA bawaan sistem tidak dapat dinonaktifkan.',
                ]);
            }

            if ($coa->children()->where('aktif', true)->exists()) {
                throw ValidationException::withMessages([
                    'aktif' => 'Akun tidak dapat dinonaktifkan karena masih memiliki sub-akun aktif.',
                ]);
            }

            $digunakan = $this->sedangDigunakanDalamPemetaan($coa->id);
            if ($digunakan !== null) {
                throw ValidationException::withMessages([
                    'aktif' => "Akun sedang digunakan pada {$digunakan}. Pindahkan pemetaan terlebih dahulu sebelum menonaktifkan.",
                ]);
            }
        } elseif ($coa->parent_id !== null) {
            $parentAktif = Coa::whereKey($coa->parent_id)->value('aktif');
            if (! $parentAktif) {
                throw ValidationException::withMessages([
                    'aktif' => 'Aktifkan akun induk terlebih dahulu sebelum mengaktifkan sub-akun ini.',
                ]);
            }
        }

        return DB::transaction(function () use ($coa, $aktifBaru, $alasan): Coa {
            $lama = ['aktif' => $coa->aktif];
            $coa->update(['aktif' => $aktifBaru]);

            $this->catatAudit(
                $aktifBaru ? 'aktifkan' : 'nonaktifkan',
                Coa::class,
                $coa->id,
                $lama,
                ['aktif' => $aktifBaru],
                $alasan,
            );

            return $coa->fresh();
        });
    }

    private function sedangDigunakanDalamPemetaan(int $coaId): ?string
    {
        $dipakaiPengaturan = KeuanganPengaturan::query()
            ->where(function ($q) use ($coaId): void {
                $q->where('coa_kas_tunai_id', $coaId)
                    ->orWhere('coa_piutang_default_id', $coaId)
                    ->orWhere('coa_hak_amil_terima_id', $coaId)
                    ->orWhere('coa_selisih_kas_lebih_id', $coaId)
                    ->orWhere('coa_selisih_kas_kurang_id', $coaId);
            })
            ->exists();

        if ($dipakaiPengaturan) {
            return 'pengaturan akun default keuangan';
        }

        if (RekeningBank::where('coa_id', $coaId)->exists()) {
            return 'pemetaan rekening bank';
        }

        $dipakaiKategoriAset = KategoriAset::query()
            ->where(function ($q) use ($coaId): void {
                $q->where('coa_id', $coaId)
                    ->orWhere('coa_beban_penyusutan_id', $coaId)
                    ->orWhere('coa_akumulasi_penyusutan_id', $coaId);
            })
            ->exists();

        if ($dipakaiKategoriAset) {
            return 'pemetaan kategori aset';
        }

        $dipakaiSumberDana = SumberDana::query()
            ->where(function ($q) use ($coaId): void {
                $q->where('coa_penerimaan_id', $coaId)
                    ->orWhere('coa_penyaluran_id', $coaId)
                    ->orWhere('coa_hak_amil_id', $coaId);
            })
            ->exists();

        if ($dipakaiSumberDana) {
            return 'pemetaan sumber dana';
        }

        return null;
    }
}
