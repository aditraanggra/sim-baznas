<?php

namespace App\Actions\Keuangan;

use App\Actions\Action;
use App\Models\BeritaAcaraPenerimaan;
use App\Models\Concerns\MencatatAudit;
use App\Models\RekeningBankSaldoAwal;
use App\Models\RekeningTransaksi;
use App\Services\Keuangan\AksesKeuanganService;
use App\Services\Keuangan\BkuService;
use App\Services\Keuangan\RekapRekeningService;
use App\Services\PenomoranService;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class FinalkanRekeningTransaksi extends Action
{
    use MencatatAudit;

    public function __construct(
        private readonly AksesKeuanganService $akses,
        private readonly BkuService $bku,
        private readonly PenomoranService $penomoran,
        private readonly RekapRekeningService $rekap,
    ) {}

    /**
     * @return array{transaksi: list<RekeningTransaksi>, peringatan: list<string>}
     */
    public function jalankan(array $data): array
    {
        $this->akses->pastikanBolehKelola(Auth::user());

        $ids = [];
        if (! empty($data['ids']) && is_array($data['ids'])) {
            $ids = array_values(array_unique(array_map('intval', $data['ids'])));
        } elseif (! empty($data['id'])) {
            $ids = [(int) $data['id']];
        }

        $tervalidasi = validator(['ids' => $ids], [
            'ids' => ['required', 'array', 'min:1'],
            'ids.*' => ['required', 'integer', 'exists:rekening_transaksi,id'],
        ], [
            'ids.required' => 'Pilih minimal satu transaksi rekening untuk difinalkan.',
        ])->validate();

        return DB::transaction(function () use ($tervalidasi): array {
            $hasil = [];
            $sudahDiproses = [];

            foreach ($tervalidasi['ids'] as $id) {
                if (isset($sudahDiproses[$id])) {
                    continue;
                }

                $trx = RekeningTransaksi::with(['alokasiBa', 'rekeningBank'])->lockForUpdate()->findOrFail($id);

                if ($trx->status !== RekeningTransaksi::STATUS_DRAFT) {
                    if (count($tervalidasi['ids']) === 1) {
                        throw ValidationException::withMessages([
                            'status' => "Transaksi rekening ini berstatus {$trx->status} dan tidak dapat difinalkan.",
                        ]);
                    }

                    continue;
                }

                $this->validasiSebelumFinal($trx);
                $final = $this->finalkanSatu($trx);
                $hasil[] = $final;
                $sudahDiproses[$final->id] = true;

                if ($final->pasangan_transaksi_id !== null && ! isset($sudahDiproses[$final->pasangan_transaksi_id])) {
                    $pasangan = RekeningTransaksi::with(['alokasiBa', 'rekeningBank'])
                        ->lockForUpdate()
                        ->find($final->pasangan_transaksi_id);

                    if ($pasangan && $pasangan->status === RekeningTransaksi::STATUS_DRAFT) {
                        $this->validasiSebelumFinal($pasangan);
                        $pasanganFinal = $this->finalkanSatu($pasangan);
                        $hasil[] = $pasanganFinal;
                        $sudahDiproses[$pasanganFinal->id] = true;
                    }
                }
            }

            if ($hasil === []) {
                throw ValidationException::withMessages([
                    'ids' => 'Tidak ada transaksi berstatus draf yang dapat difinalkan.',
                ]);
            }

            $peringatan = $this->kumpulkanPeringatanSaldoNegatif($hasil);

            return [
                'transaksi' => $hasil,
                'peringatan' => $peringatan,
            ];
        });
    }

    private function validasiSebelumFinal(RekeningTransaksi $trx): void
    {
        $tanggal = $trx->tanggal?->toDateString() ?? now()->toDateString();
        $this->bku->pastikanPeriodeTerbuka($tanggal);

        $saldoAwal = RekeningBankSaldoAwal::where('rekening_bank_id', $trx->rekening_bank_id)->first();
        if ($saldoAwal && $tanggal < $saldoAwal->tanggal_mulai->toDateString()) {
            $tglMulai = $saldoAwal->tanggal_mulai->format('d/m/Y');
            throw ValidationException::withMessages([
                'tanggal' => "Tanggal transaksi ({$trx->tanggal?->format('d/m/Y')}) mendahului tanggal mulai saldo awal rekening ({$tglMulai}).",
            ]);
        }

        if ($trx->arah === RekeningTransaksi::ARAH_MASUK && $trx->sumber_masuk === RekeningTransaksi::SUMBER_BERITA_ACARA) {
            if ($trx->alokasiBa->isEmpty()) {
                throw ValidationException::withMessages([
                    'alokasi_ba' => 'Transaksi Rekening Masuk dari Berita Acara wajib memiliki minimal satu rincian Berita Acara.',
                ]);
            }

            foreach ($trx->alokasiBa as $alokasi) {
                $ba = BeritaAcaraPenerimaan::lockForUpdate()->find($alokasi->berita_acara_penerimaan_id);
                if (! $ba || $ba->status !== 'final') {
                    throw ValidationException::withMessages([
                        'alokasi_ba' => 'Berita Acara '.($ba?->nomor ?? '#'.$alokasi->berita_acara_penerimaan_id).' tidak berstatus final.',
                    ]);
                }

                $terpakaiLain = $this->rekap->totalAlokasiBaTerpakai($ba->id, $trx->id);
                if (($terpakaiLain + (int) $alokasi->nominal_alokasi) > (int) $ba->total_rupiah) {
                    $sisa = max(0, (int) $ba->total_rupiah - $terpakaiLain);
                    throw ValidationException::withMessages([
                        'alokasi_ba' => "Nominal setor untuk {$ba->nomor} melebihi sisa belum disetor (sisa: Rp ".number_format($sisa, 0, ',', '.').').',
                    ]);
                }
            }
        }
    }

    private function finalkanSatu(RekeningTransaksi $trx): RekeningTransaksi
    {
        $lama = $trx->only(['nomor', 'status', 'difinalkan_oleh', 'difinalkan_at']);
        $jenisNomor = $trx->arah === RekeningTransaksi::ARAH_MASUK ? 'rekening_masuk' : 'rekening_keluar';
        $tanggal = $trx->tanggal ? Carbon::parse($trx->tanggal) : now();

        $nomor = $trx->nomor ?: $this->penomoran->berikutnya($jenisNomor, $tanggal);

        $trx->forceFill([
            'nomor' => $nomor,
            'status' => RekeningTransaksi::STATUS_FINAL,
            'difinalkan_oleh' => Auth::id(),
            'difinalkan_at' => now(),
        ])->save();

        $this->catatAudit(
            'finalkan_rekening_transaksi',
            RekeningTransaksi::class,
            $trx->id,
            $lama,
            [
                'nomor' => $trx->nomor,
                'status' => $trx->status,
                'arah' => $trx->arah,
                'nominal' => $trx->nominal,
            ],
        );

        return $trx->fresh(['rekeningBank', 'alokasiBa.beritaAcara', 'pasanganTransaksi.rekeningBank', 'berkasBukti']);
    }

    /**
     * @param  list<RekeningTransaksi>  $transaksiList
     * @return list<string>
     */
    private function kumpulkanPeringatanSaldoNegatif(array $transaksiList): array
    {
        $peringatan = [];
        $cek = [];

        foreach ($transaksiList as $trx) {
            if ($trx->arah !== RekeningTransaksi::ARAH_KELUAR) {
                continue;
            }
            $kunci = $trx->rekening_bank_id.'|'.$trx->tanggal->toDateString();
            if (isset($cek[$kunci])) {
                continue;
            }
            $cek[$kunci] = true;

            $pesan = $this->rekap->hitungPeringatanSaldoNegatif(
                $trx->rekening_bank_id,
                $trx->tanggal->toDateString(),
                0,
            );
            if ($pesan !== null) {
                $peringatan[] = $pesan;
            }
        }

        return $peringatan;
    }
}
