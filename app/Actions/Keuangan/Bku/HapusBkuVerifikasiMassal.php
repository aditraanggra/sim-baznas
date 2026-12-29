<?php

namespace App\Actions\Keuangan\Bku;

use App\Actions\Action;
use App\Models\BkuVerifikasiData;
use App\Models\Concerns\MencatatAudit;
use App\Services\Keuangan\AksesKeuanganService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class HapusBkuVerifikasiMassal extends Action
{
    use MencatatAudit;

    public function __construct(
        private readonly AksesKeuanganService $akses,
    ) {}

    public function jalankan(array $data): int
    {
        $this->akses->pastikanBolehKelola(Auth::user());

        $tervalidasi = validator($data, [
            'ids' => ['required', 'array', 'min:1'],
            'ids.*' => ['integer', 'min:1'],
        ])->validate();

        $ids = array_values(array_unique(array_map('intval', $tervalidasi['ids'])));

        return DB::transaction(function () use ($ids): int {
            $baris = BkuVerifikasiData::query()->whereIn('id', $ids)->get();

            foreach ($baris as $item) {
                $lama = $item->only(['tanggal', 'pemohon', 'penerima', 'kredit', 'file_asal']);
                $lama['tanggal'] = $item->tanggal?->toDateString();
                $item->delete();
                $this->catatAudit('hapus', BkuVerifikasiData::class, $item->id, $lama, ['deleted_at' => now()->toDateTimeString()]);
            }

            return $baris->count();
        });
    }
}
