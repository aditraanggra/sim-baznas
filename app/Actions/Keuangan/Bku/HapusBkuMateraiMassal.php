<?php

namespace App\Actions\Keuangan\Bku;

use App\Actions\Action;
use App\Models\BkuMateraiKeluar;
use App\Models\BkuMateraiMasuk;
use App\Models\Concerns\MencatatAudit;
use App\Services\Keuangan\AksesKeuanganService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class HapusBkuMateraiMassal extends Action
{
    use MencatatAudit;

    public function __construct(
        private readonly AksesKeuanganService $akses,
    ) {}

    public function jalankan(array $data): int
    {
        $this->akses->pastikanBolehKelola(Auth::user());

        $tipe = ($data['tipe'] ?? 'debit') === 'kredit' ? 'kredit' : 'debit';
        $modelClass = $tipe === 'kredit' ? BkuMateraiKeluar::class : BkuMateraiMasuk::class;

        $tervalidasi = validator($data, [
            'ids' => ['required', 'array', 'min:1'],
            'ids.*' => ['integer', 'min:1'],
        ])->validate();

        $ids = array_values(array_unique(array_map('intval', $tervalidasi['ids'])));

        return DB::transaction(function () use ($ids, $modelClass): int {
            $baris = $modelClass::query()->whereIn('id', $ids)->get();

            foreach ($baris as $item) {
                $lama = $item->only(['tanggal', 'uraian', 'jumlah_lembar', 'harga_satuan', 'total']);
                $lama['tanggal'] = $item->tanggal?->toDateString();
                $item->delete();
                $this->catatAudit('hapus', $modelClass, $item->id, $lama, ['deleted_at' => now()->toDateTimeString()]);
            }

            return $baris->count();
        });
    }
}
