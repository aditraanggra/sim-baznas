<?php

namespace App\Actions\Keuangan;

use App\Actions\Action;
use App\Models\Coa;
use App\Models\Concerns\MencatatAudit;
use App\Models\TemplateJurnal;
use App\Models\TemplateJurnalBaris;
use App\Services\Keuangan\AksesKeuanganService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class SimpanTemplateJurnal extends Action
{
    use MencatatAudit;

    public function __construct(private readonly AksesKeuanganService $akses) {}

    public function jalankan(array $data): TemplateJurnal
    {
        $this->akses->pastikanBolehKelola(Auth::user());

        $id = ! empty($data['id']) ? (int) $data['id'] : null;
        $data['kode'] = strtoupper(trim((string) ($data['kode'] ?? '')));

        $tervalidasi = validator($data, [
            'kode' => ['required', 'string', 'max:48', Rule::unique('template_jurnal', 'kode')->ignore($id)],
            'nama' => ['required', 'string', 'max:160'],
            'jenis_transaksi' => ['required', Rule::in(TemplateJurnal::JENIS_TRANSAKSI)],
            'dana_kelompok_id' => ['nullable', 'integer', 'exists:dana_kelompok,id'],
            'keterangan' => ['nullable', 'string', 'max:1000'],
            'aktif' => ['nullable', 'boolean'],
            'baris' => ['required', 'array', 'min:2'],
            'baris.*.posisi' => ['required', 'in:debit,kredit'],
            'baris.*.coa_id' => ['nullable', 'integer', 'exists:coa,id'],
            'baris.*.sumber_akun' => ['required', 'string', 'max:32'],
            'baris.*.keterangan_baris' => ['nullable', 'string', 'max:255'],
        ])->validate();

        $coaIds = collect($tervalidasi['baris'])->pluck('coa_id')->filter()->unique();
        if ($coaIds->isNotEmpty()) {
            $nonDetail = Coa::whereIn('id', $coaIds)->where('bisa_diposting', false)->exists();
            if ($nonDetail) {
                throw ValidationException::withMessages([
                    'baris' => 'Akun COA pada template jurnal harus merupakan akun detail (bisa diposting).',
                ]);
            }
        }

        return DB::transaction(function () use ($id, $tervalidasi): TemplateJurnal {
            $atribut = [
                'kode' => $tervalidasi['kode'],
                'nama' => trim((string) $tervalidasi['nama']),
                'jenis_transaksi' => $tervalidasi['jenis_transaksi'],
                'dana_kelompok_id' => ! empty($tervalidasi['dana_kelompok_id']) ? (int) $tervalidasi['dana_kelompok_id'] : null,
                'keterangan' => ! empty($tervalidasi['keterangan']) ? trim((string) $tervalidasi['keterangan']) : null,
                'aktif' => $tervalidasi['aktif'] ?? true,
            ];

            if ($id) {
                $template = TemplateJurnal::findOrFail($id);
                $lama = $template->only(array_keys($atribut));
                $template->update($atribut);
                $aksi = 'ubah';
            } else {
                $template = TemplateJurnal::create($this->denganPembuat($atribut));
                $lama = null;
                $aksi = 'buat';
            }

            $template->baris()->delete();
            foreach (array_values($tervalidasi['baris']) as $idx => $b) {
                TemplateJurnalBaris::create([
                    'template_jurnal_id' => $template->id,
                    'urutan' => $idx + 1,
                    'posisi' => $b['posisi'],
                    'coa_id' => ! empty($b['coa_id']) ? (int) $b['coa_id'] : null,
                    'sumber_akun' => trim((string) $b['sumber_akun']),
                    'keterangan_baris' => ! empty($b['keterangan_baris']) ? trim((string) $b['keterangan_baris']) : null,
                ]);
            }

            $this->catatAudit($aksi, TemplateJurnal::class, $template->id, $lama, $atribut);

            return $template->fresh('baris');
        });
    }
}
