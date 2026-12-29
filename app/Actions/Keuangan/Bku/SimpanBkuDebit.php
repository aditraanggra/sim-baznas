<?php

namespace App\Actions\Keuangan\Bku;

use App\Actions\Action;
use App\Models\BkuDebit;
use App\Models\Concerns\MencatatAudit;
use App\Services\Keuangan\AksesKeuanganService;
use App\Services\Keuangan\Bku\BkuReferensi;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class SimpanBkuDebit extends Action
{
    use MencatatAudit;

    public function __construct(
        private readonly AksesKeuanganService $akses,
    ) {}

    public function jalankan(array $data): BkuDebit
    {
        $this->akses->pastikanBolehKelola(Auth::user());

        $id = ! empty($data['id']) ? (int) $data['id'] : null;
        $eksisting = $id ? BkuDebit::findOrFail($id) : null;

        $data['debit'] = (int) preg_replace('/[^0-9]/', '', (string) ($data['debit'] ?? '0'));

        $tervalidasi = validator($data, [
            'tanggal' => ['required', 'date'],
            'nama' => ['required', 'string', 'max:150'],
            'nama_bank' => ['nullable', 'string', 'max:150'],
            'uraian' => ['required', 'string', 'max:5000'],
            'debit' => ['required', 'integer', 'min:0'],
            'jenis_dana' => ['required', 'string', 'max:100', Rule::in(BkuReferensi::JENIS_DANA_DEBIT)],
            'keterangan' => ['nullable', 'string', 'max:5000'],
        ])->validate();

        $atribut = [
            'tanggal' => $tervalidasi['tanggal'],
            'nama' => trim($tervalidasi['nama']),
            'nama_bank' => ! empty($tervalidasi['nama_bank']) ? trim((string) $tervalidasi['nama_bank']) : null,
            'uraian' => trim($tervalidasi['uraian']),
            'debit' => (int) $tervalidasi['debit'],
            'jenis_dana' => $tervalidasi['jenis_dana'],
            'keterangan' => isset($tervalidasi['keterangan']) && trim((string) $tervalidasi['keterangan']) !== ''
                ? trim((string) $tervalidasi['keterangan'])
                : null,
        ];

        return DB::transaction(function () use ($eksisting, $atribut): BkuDebit {
            if ($eksisting) {
                $lama = $eksisting->only(['tanggal', 'nama', 'nama_bank', 'uraian', 'debit', 'jenis_dana', 'keterangan']);
                $lama['tanggal'] = $eksisting->tanggal?->toDateString();

                $eksisting->update($atribut);
                $this->catatAudit('ubah', BkuDebit::class, $eksisting->id, $lama, $atribut);

                return $eksisting->fresh();
            }

            $baru = BkuDebit::create($this->denganPembuat($atribut));
            $this->catatAudit('buat', BkuDebit::class, $baru->id, null, $atribut);

            return $baru;
        });
    }
}
