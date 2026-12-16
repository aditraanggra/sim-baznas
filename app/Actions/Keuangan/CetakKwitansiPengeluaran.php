<?php

namespace App\Actions\Keuangan;

use App\Actions\Action;
use App\Models\Concerns\MencatatAudit;
use App\Models\PengeluaranKas;
use App\Models\PengeluaranKasCetakLog;
use App\Services\Keuangan\AksesKeuanganService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Request;

class CetakKwitansiPengeluaran extends Action
{
    use MencatatAudit;

    public function __construct(private readonly AksesKeuanganService $akses) {}

    /**
     * @return array{pengeluaran: PengeluaranKas, cetak_ke: int, cetak_ulang: bool}
     */
    public function jalankan(array $data): array
    {
        $user = Auth::user();
        $this->akses->pastikanBolehLihat($user);

        $tervalidasi = validator($data, [
            'id' => ['required', 'integer', 'exists:pengeluaran_kas,id'],
        ])->validate();

        $pengeluaran = PengeluaranKas::with([
            'danaKelompok:id,kode,nama',
            'sumberDana:id,kode,nama',
            'metodeBayar:id,nama',
            'rekening:id,bank,no_rekening,atas_nama',
            'rekeningTujuan:id,bank,no_rekening,atas_nama',
            'coaKas:id,kode,nama',
            'coaLawan:id,kode,nama',
            'posAnggaran:id,kode,nama',
            'disetujuiOleh:id,name',
            'pembuat:id,name',
        ])->findOrFail((int) $tervalidasi['id']);

        if ($pengeluaran->status !== PengeluaranKas::STATUS_FINAL) {
            return [
                'pengeluaran' => $pengeluaran,
                'cetak_ke' => 0,
                'cetak_ulang' => false,
            ];
        }

        $cetakKe = DB::transaction(function () use ($pengeluaran, $user): int {
            $maxCetak = (int) PengeluaranKasCetakLog::where('pengeluaran_kas_id', $pengeluaran->id)->max('cetak_ke');
            $urutan = $maxCetak + 1;

            PengeluaranKasCetakLog::create([
                'pengeluaran_kas_id' => $pengeluaran->id,
                'user_id' => $user->id,
                'cetak_ke' => $urutan,
                'ip_address' => Request::ip(),
                'waktu' => now(),
            ]);

            $this->catatAudit('cetak', PengeluaranKas::class, $pengeluaran->id, null, [
                'cetak_ke' => $urutan,
                'nomor' => $pengeluaran->nomor,
            ]);

            return $urutan;
        });

        return [
            'pengeluaran' => $pengeluaran->fresh(),
            'cetak_ke' => $cetakKe,
            'cetak_ulang' => $cetakKe > 1,
        ];
    }
}
