<?php

namespace App\Actions\Keuangan\Bku;

use App\Actions\Action;
use App\Models\BkuMateraiKeluar;
use App\Models\BkuMateraiMasuk;
use App\Models\Concerns\MencatatAudit;
use App\Services\Keuangan\AksesKeuanganService;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class SimpanBkuMaterai extends Action
{
    use MencatatAudit;

    public function __construct(
        private readonly AksesKeuanganService $akses,
    ) {}

    public function jalankan(array $data): Model
    {
        $this->akses->pastikanBolehKelola(Auth::user());

        $tipe = ($data['tipe'] ?? 'debit') === 'kredit' ? 'kredit' : 'debit';
        $modelClass = $tipe === 'kredit' ? BkuMateraiKeluar::class : BkuMateraiMasuk::class;
        $kolomPihak = $tipe === 'kredit' ? 'pemohon' : 'sumber';

        $data['jumlah_lembar'] = (int) preg_replace('/[^0-9]/', '', (string) ($data['jumlah_lembar'] ?? '0'));
        $data['harga_satuan'] = (int) preg_replace('/[^0-9]/', '', (string) ($data['harga_satuan'] ?? '10000'));

        $tervalidasi = validator($data, [
            'id' => ['nullable', 'integer', 'min:1'],
            'tanggal' => ['required', 'date'],
            'uraian' => ['required', 'string', 'max:255'],
            $kolomPihak => ['nullable', 'string', 'max:150'],
            'jumlah_lembar' => ['required', 'integer', 'min:1'],
            'harga_satuan' => ['required', 'integer', 'min:1'],
            'keterangan' => ['nullable', 'string', 'max:5000'],
        ])->validate();

        $id = ! empty($tervalidasi['id']) ? (int) $tervalidasi['id'] : null;
        $eksisting = $id ? $modelClass::findOrFail($id) : null;

        $lembar = (int) $tervalidasi['jumlah_lembar'];
        $harga = (int) $tervalidasi['harga_satuan'];
        $total = $lembar * $harga;

        $atribut = [
            'tanggal' => $tervalidasi['tanggal'],
            'uraian' => trim($tervalidasi['uraian']),
            $kolomPihak => trim((string) ($tervalidasi[$kolomPihak] ?? '')),
            'jumlah_lembar' => $lembar,
            'harga_satuan' => $harga,
            'total' => $total,
            'keterangan' => isset($tervalidasi['keterangan']) && trim((string) $tervalidasi['keterangan']) !== ''
                ? trim((string) $tervalidasi['keterangan'])
                : null,
        ];

        return DB::transaction(function () use ($eksisting, $modelClass, $atribut, $kolomPihak): Model {
            if ($eksisting) {
                $lama = $eksisting->only(['tanggal', 'uraian', $kolomPihak, 'jumlah_lembar', 'harga_satuan', 'total']);
                $lama['tanggal'] = $eksisting->tanggal?->toDateString();

                $eksisting->update($atribut);
                $this->catatAudit('ubah', $modelClass, $eksisting->id, $lama, $atribut);

                return $eksisting->fresh();
            }

            $baru = $modelClass::create($this->denganPembuat($atribut));
            $this->catatAudit('buat', $modelClass, $baru->id, null, $atribut);

            return $baru;
        });
    }
}
