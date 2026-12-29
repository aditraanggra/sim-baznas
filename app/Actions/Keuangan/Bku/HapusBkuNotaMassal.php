<?php

namespace App\Actions\Keuangan\Bku;

use App\Actions\Action;
use App\Models\BkuNota;
use App\Models\Concerns\MencatatAudit;
use App\Services\Keuangan\AksesKeuanganService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class HapusBkuNotaMassal extends Action
{
    use MencatatAudit;

    public function __construct(
        private readonly AksesKeuanganService $akses,
    ) {}

    public function jalankan(array $data): int
    {
        $this->akses->pastikanBolehKelola(Auth::user());

        $tervalidasi = validator($data, [
            'jenis' => ['required', Rule::in(BkuNota::JENIS_VALID)],
            'ids' => ['required', 'array', 'min:1'],
            'ids.*' => ['integer', 'min:1'],
        ])->validate();

        $ids = array_values(array_unique(array_map('intval', $tervalidasi['ids'])));

        return DB::transaction(function () use ($tervalidasi, $ids): int {
            $baris = BkuNota::query()
                ->where('jenis', $tervalidasi['jenis'])
                ->whereIn('id', $ids)
                ->get();

            foreach ($baris as $item) {
                $lama = $item->only(['jenis', 'no_resi', 'tanggal', 'nama', 'kegiatan', 'total']);
                $lama['tanggal'] = $item->tanggal?->toDateString();
                $item->delete();
                $this->catatAudit('hapus', BkuNota::class, $item->id, $lama, ['deleted_at' => now()->toDateTimeString()]);
            }

            return $baris->count();
        });
    }
}
