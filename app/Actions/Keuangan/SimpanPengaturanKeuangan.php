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

class SimpanPengaturanKeuangan extends Action
{
    use MencatatAudit;

    public function __construct(private readonly AksesKeuanganService $akses) {}

    public function jalankan(array $data): KeuanganPengaturan
    {
        $this->akses->pastikanBolehKelola(Auth::user());

        $tervalidasi = validator($data, [
            'tanggal_cutover' => ['nullable', 'date'],
            'tahun_buku_aktif' => ['nullable', 'integer', 'between:2020,2100'],
            'coa_kas_tunai_id' => ['nullable', 'integer', 'exists:coa,id'],
            'coa_piutang_default_id' => ['nullable', 'integer', 'exists:coa,id'],
            'coa_hak_amil_terima_id' => ['nullable', 'integer', 'exists:coa,id'],
            'coa_selisih_kas_lebih_id' => ['nullable', 'integer', 'exists:coa,id'],
            'coa_selisih_kas_kurang_id' => ['nullable', 'integer', 'exists:coa,id'],
            'catatan' => ['nullable', 'string', 'max:2000'],

            'pemetaan_rekening' => ['nullable', 'array'],
            'pemetaan_rekening.*.id' => ['required', 'integer', 'exists:rekening_bank,id'],
            'pemetaan_rekening.*.coa_id' => ['nullable', 'integer', 'exists:coa,id'],

            'pemetaan_kategori_aset' => ['nullable', 'array'],
            'pemetaan_kategori_aset.*.id' => ['required', 'integer', 'exists:kategori_aset,id'],
            'pemetaan_kategori_aset.*.coa_id' => ['nullable', 'integer', 'exists:coa,id'],
            'pemetaan_kategori_aset.*.coa_beban_penyusutan_id' => ['nullable', 'integer', 'exists:coa,id'],
            'pemetaan_kategori_aset.*.coa_akumulasi_penyusutan_id' => ['nullable', 'integer', 'exists:coa,id'],

            'pemetaan_sumber_dana' => ['nullable', 'array'],
            'pemetaan_sumber_dana.*.id' => ['required', 'integer', 'exists:sumber_dana,id'],
            'pemetaan_sumber_dana.*.coa_penerimaan_id' => ['nullable', 'integer', 'exists:coa,id'],
            'pemetaan_sumber_dana.*.coa_penyaluran_id' => ['nullable', 'integer', 'exists:coa,id'],
            'pemetaan_sumber_dana.*.coa_hak_amil_id' => ['nullable', 'integer', 'exists:coa,id'],
        ])->validate();

        $this->pastikanCoaDetailAktif([
            'coa_kas_tunai_id' => $tervalidasi['coa_kas_tunai_id'] ?? null,
            'coa_piutang_default_id' => $tervalidasi['coa_piutang_default_id'] ?? null,
            'coa_hak_amil_terima_id' => $tervalidasi['coa_hak_amil_terima_id'] ?? null,
            'coa_selisih_kas_lebih_id' => $tervalidasi['coa_selisih_kas_lebih_id'] ?? null,
            'coa_selisih_kas_kurang_id' => $tervalidasi['coa_selisih_kas_kurang_id'] ?? null,
        ]);

        foreach ($tervalidasi['pemetaan_rekening'] ?? [] as $idx => $item) {
            $this->pastikanCoaDetailAktif(["pemetaan_rekening.{$idx}.coa_id" => $item['coa_id'] ?? null]);
        }

        foreach ($tervalidasi['pemetaan_kategori_aset'] ?? [] as $idx => $item) {
            $this->pastikanCoaDetailAktif([
                "pemetaan_kategori_aset.{$idx}.coa_id" => $item['coa_id'] ?? null,
                "pemetaan_kategori_aset.{$idx}.coa_beban_penyusutan_id" => $item['coa_beban_penyusutan_id'] ?? null,
                "pemetaan_kategori_aset.{$idx}.coa_akumulasi_penyusutan_id" => $item['coa_akumulasi_penyusutan_id'] ?? null,
            ]);
        }

        foreach ($tervalidasi['pemetaan_sumber_dana'] ?? [] as $idx => $item) {
            $this->pastikanCoaDetailAktif([
                "pemetaan_sumber_dana.{$idx}.coa_penerimaan_id" => $item['coa_penerimaan_id'] ?? null,
                "pemetaan_sumber_dana.{$idx}.coa_penyaluran_id" => $item['coa_penyaluran_id'] ?? null,
                "pemetaan_sumber_dana.{$idx}.coa_hak_amil_id" => $item['coa_hak_amil_id'] ?? null,
            ]);
        }

        return DB::transaction(function () use ($tervalidasi): KeuanganPengaturan {
            $atribut = [
                'tanggal_cutover' => $tervalidasi['tanggal_cutover'] ?? null,
                'tahun_buku_aktif' => ! empty($tervalidasi['tahun_buku_aktif']) ? (int) $tervalidasi['tahun_buku_aktif'] : null,
                'coa_kas_tunai_id' => ! empty($tervalidasi['coa_kas_tunai_id']) ? (int) $tervalidasi['coa_kas_tunai_id'] : null,
                'coa_piutang_default_id' => ! empty($tervalidasi['coa_piutang_default_id']) ? (int) $tervalidasi['coa_piutang_default_id'] : null,
                'coa_hak_amil_terima_id' => ! empty($tervalidasi['coa_hak_amil_terima_id']) ? (int) $tervalidasi['coa_hak_amil_terima_id'] : null,
                'coa_selisih_kas_lebih_id' => ! empty($tervalidasi['coa_selisih_kas_lebih_id']) ? (int) $tervalidasi['coa_selisih_kas_lebih_id'] : null,
                'coa_selisih_kas_kurang_id' => ! empty($tervalidasi['coa_selisih_kas_kurang_id']) ? (int) $tervalidasi['coa_selisih_kas_kurang_id'] : null,
                'catatan' => ! empty($tervalidasi['catatan']) ? trim((string) $tervalidasi['catatan']) : null,
            ];

            $pengaturan = KeuanganPengaturan::query()->orderBy('id')->first();
            if ($pengaturan) {
                $lama = $pengaturan->only(array_keys($atribut));
                $lama['tanggal_cutover'] = $pengaturan->tanggal_cutover?->toDateString();
                $pengaturan->update($atribut);
                $this->catatAudit('ubah', KeuanganPengaturan::class, $pengaturan->id, $lama, $atribut);
            } else {
                $pengaturan = KeuanganPengaturan::create($this->denganPembuat($atribut));
                $this->catatAudit('buat', KeuanganPengaturan::class, $pengaturan->id, null, $atribut);
            }

            foreach ($tervalidasi['pemetaan_rekening'] ?? [] as $item) {
                $rek = RekeningBank::findOrFail((int) $item['id']);
                $coaBaru = ! empty($item['coa_id']) ? (int) $item['coa_id'] : null;
                if ($rek->coa_id !== $coaBaru) {
                    $lama = ['coa_id' => $rek->coa_id];
                    $rek->update(['coa_id' => $coaBaru]);
                    $this->catatAudit('ubah', RekeningBank::class, $rek->id, $lama, ['coa_id' => $coaBaru]);
                }
            }

            foreach ($tervalidasi['pemetaan_kategori_aset'] ?? [] as $item) {
                $kat = KategoriAset::findOrFail((int) $item['id']);
                $baru = [
                    'coa_id' => ! empty($item['coa_id']) ? (int) $item['coa_id'] : null,
                    'coa_beban_penyusutan_id' => ! empty($item['coa_beban_penyusutan_id']) ? (int) $item['coa_beban_penyusutan_id'] : null,
                    'coa_akumulasi_penyusutan_id' => ! empty($item['coa_akumulasi_penyusutan_id']) ? (int) $item['coa_akumulasi_penyusutan_id'] : null,
                ];
                $lama = $kat->only(array_keys($baru));
                if ($lama != $baru) {
                    $kat->update($baru);
                    $this->catatAudit('ubah', KategoriAset::class, $kat->id, $lama, $baru);
                }
            }

            foreach ($tervalidasi['pemetaan_sumber_dana'] ?? [] as $item) {
                $sd = SumberDana::findOrFail((int) $item['id']);
                $baru = [
                    'coa_penerimaan_id' => ! empty($item['coa_penerimaan_id']) ? (int) $item['coa_penerimaan_id'] : null,
                    'coa_penyaluran_id' => ! empty($item['coa_penyaluran_id']) ? (int) $item['coa_penyaluran_id'] : null,
                    'coa_hak_amil_id' => ! empty($item['coa_hak_amil_id']) ? (int) $item['coa_hak_amil_id'] : null,
                ];
                $lama = $sd->only(array_keys($baru));
                if ($lama != $baru) {
                    $sd->update($baru);
                    $this->catatAudit('ubah', SumberDana::class, $sd->id, $lama, $baru);
                }
            }

            return $pengaturan->fresh();
        });
    }

    /**
     * @param  array<string, mixed>  $petaFieldCoaId
     */
    private function pastikanCoaDetailAktif(array $petaFieldCoaId): void
    {
        $ids = collect($petaFieldCoaId)->filter()->map(fn ($id) => (int) $id)->unique()->values();
        if ($ids->isEmpty()) {
            return;
        }

        $coaMap = Coa::whereIn('id', $ids)->get()->keyBy('id');
        foreach ($petaFieldCoaId as $field => $id) {
            if (! $id) {
                continue;
            }
            $coa = $coaMap->get((int) $id);
            if (! $coa || ! $coa->aktif || ! $coa->bisa_diposting) {
                throw ValidationException::withMessages([
                    $field => 'Akun COA yang dipilih harus berstatus aktif dan merupakan akun detail (bisa diposting).',
                ]);
            }
        }
    }
}
