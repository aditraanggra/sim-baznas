<?php

namespace App\Actions\Umum;

use App\Actions\Action;
use App\Models\Aset;
use App\Models\Concerns\MencatatAudit;
use App\Models\PenyusutanAset;
use App\Models\PeriodeAkuntansi;
use App\Services\Keuangan\GeneratorJurnalService;
use App\Services\Umum\AksesAsetService;
use App\Services\Umum\PenyusutanAsetService;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class JalankanPenyusutanPeriode extends Action
{
    use MencatatAudit;

    public function __construct(
        private readonly AksesAsetService $akses,
        private readonly PenyusutanAsetService $penyusutanService,
    ) {}

    /**
     * @return array{periode: PeriodeAkuntansi, jumlah_aset: int, total_susut: int}
     */
    public function jalankan(array $data): array
    {
        $user = Auth::user();
        if (! $user || ! $this->akses->bolehJalankanPenyusutan($user)) {
            throw new AuthorizationException('Anda tidak memiliki wewenang menjalankan penyusutan aset.');
        }

        $tervalidasi = validator($data, [
            'periode_id' => ['required', 'integer', 'exists:periode_akuntansi,id'],
        ])->validate();

        return DB::transaction(function () use ($tervalidasi, $user): array {
            $periode = PeriodeAkuntansi::lockForUpdate()->findOrFail((int) $tervalidasi['periode_id']);

            if ($periode->status !== PeriodeAkuntansi::STATUS_TERBUKA) {
                throw ValidationException::withMessages([
                    'periode' => 'Periode akuntansi sudah ditutup sehingga penyusutan tidak dapat dijalankan ulang.',
                ]);
            }

            $indeksPeriodeIni = $this->penyusutanService->indeksBulan($periode->tahun, $periode->bulan);

            $akumulasiPerAset = DB::table('penyusutan_aset as ps')
                ->join('periode_akuntansi as pa', 'pa.id', '=', 'ps.periode_id')
                ->whereRaw('((pa.tahun * 12) + (pa.bulan - 1)) < ?', [$indeksPeriodeIni])
                ->groupBy('ps.aset_id')
                ->selectRaw('ps.aset_id, COALESCE(SUM(ps.jumlah_susut), 0)::bigint AS total')
                ->pluck('total', 'aset_id');

            $daftarAset = Aset::query()
                ->where('status', Aset::STATUS_AKTIF)
                ->where('umur_ekonomis_bulan', '>', 0)
                ->where('nilai_perolehan', '>', 0)
                ->orderBy('id')
                ->get();

            $jumlahAset = 0;
            $totalSusut = 0;
            $waktuHitung = now();

            foreach ($daftarAset as $aset) {
                $akumulasiSebelumnya = (int) ($akumulasiPerAset[$aset->id] ?? 0);
                $hasil = $this->penyusutanService->hitungUntukAsetPadaPeriode(
                    $aset,
                    $periode->tahun,
                    $periode->bulan,
                    $akumulasiSebelumnya,
                );

                if ($hasil === null) {
                    continue;
                }

                PenyusutanAset::updateOrCreate(
                    [
                        'aset_id' => $aset->id,
                        'periode_id' => $periode->id,
                    ],
                    [
                        'bulan_ke' => $hasil['bulan_ke'],
                        'jumlah_susut' => $hasil['jumlah_susut'],
                        'akumulasi_setelah' => $hasil['akumulasi_setelah'],
                        'nilai_buku_setelah' => $hasil['nilai_buku_setelah'],
                        'dihitung_oleh' => $user->id,
                        'dihitung_at' => $waktuHitung,
                    ],
                );

                $jumlahAset++;
                $totalSusut += $hasil['jumlah_susut'];
            }

            $this->catatAudit(
                'jalankan_penyusutan',
                PeriodeAkuntansi::class,
                $periode->id,
                null,
                [
                    'tahun' => $periode->tahun,
                    'bulan' => $periode->bulan,
                    'jumlah_aset' => $jumlahAset,
                    'total_susut' => $totalSusut,
                ],
            );

            if ($totalSusut > 0) {
                app(GeneratorJurnalService::class)->buatUntukPenyusutanPeriode($periode);
            }

            return [
                'periode' => $periode->fresh(),
                'jumlah_aset' => $jumlahAset,
                'total_susut' => $totalSusut,
            ];
        });
    }
}
