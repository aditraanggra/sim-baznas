<?php

namespace App\Actions\Keuangan;

use App\Actions\Action;
use App\Models\Concerns\MencatatAudit;
use App\Models\Jurnal;
use App\Models\JurnalDetail;
use App\Services\Keuangan\AksesKeuanganService;
use App\Services\Keuangan\GeneratorJurnalService;
use App\Services\PenomoranService;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class BuatJurnalBalik extends Action
{
    use MencatatAudit;

    public function __construct(
        private readonly AksesKeuanganService $akses,
        private readonly GeneratorJurnalService $generator,
        private readonly PenomoranService $penomoran,
    ) {}

    public function jalankan(array $data): Jurnal
    {
        $user = Auth::user();
        $this->akses->pastikanBolehPostingJurnal($user);

        $tervalidasi = validator($data, [
            'id' => ['required', 'integer', 'exists:jurnal,id'],
            'tanggal' => ['nullable', 'date'],
            'alasan' => ['required', 'string', 'min:5', 'max:1000'],
        ])->validate();

        $asal = Jurnal::with('details')->findOrFail((int) $tervalidasi['id']);

        if ($asal->status !== Jurnal::STATUS_POSTED) {
            throw ValidationException::withMessages([
                'status' => 'Jurnal balik hanya dapat dibuat dari jurnal berstatus posted.',
            ]);
        }

        $sudahAdaBalik = Jurnal::where('jurnal_asal_id', $asal->id)
            ->where('status', '!=', Jurnal::STATUS_BATAL)
            ->exists();

        if ($sudahAdaBalik) {
            throw ValidationException::withMessages([
                'jurnal_asal_id' => 'Jurnal ini sudah memiliki jurnal balik aktif.',
            ]);
        }

        $tanggalBalik = ! empty($tervalidasi['tanggal'])
            ? $tervalidasi['tanggal']
            : now()->timezone('Asia/Jakarta')->toDateString();

        $periode = $this->generator->pastikanPeriodeTerbukaUntukTanggal($tanggalBalik);
        $alasan = trim((string) $tervalidasi['alasan']);

        return DB::transaction(function () use ($asal, $tanggalBalik, $periode, $alasan, $user): Jurnal {
            $nomor = $this->penomoran->berikutnyaTersedia(
                'jurnal_balik',
                fn (string $k) => Jurnal::where('nomor', $k)->exists(),
                Carbon::parse($tanggalBalik),
            );

            $balik = Jurnal::create($this->denganPembuat([
                'nomor' => $nomor,
                'tanggal' => $tanggalBalik,
                'periode_id' => $periode->id,
                'sumber' => Jurnal::SUMBER_JURNAL_BALIK,
                'ref_tabel' => $asal->ref_tabel,
                'ref_id' => $asal->ref_id,
                'jurnal_asal_id' => $asal->id,
                'keterangan' => "Jurnal balik atas {$asal->nomor}: {$alasan}",
                'total_debit' => $asal->total_kredit,
                'total_kredit' => $asal->total_debit,
                'status' => Jurnal::STATUS_DRAFT,
                'dibuat_oleh' => $user->id,
            ]));

            $urutan = 1;
            foreach ($asal->details as $d) {
                JurnalDetail::create([
                    'jurnal_id' => $balik->id,
                    'coa_id' => $d->coa_id,
                    'dana_kelompok_id' => $d->dana_kelompok_id,
                    'uraian' => 'Balik: '.($d->uraian ?? $asal->nomor),
                    'debit' => $d->kredit,
                    'kredit' => $d->debit,
                    'urutan' => $urutan++,
                ]);
            }

            $this->catatAudit('buat_jurnal_balik', Jurnal::class, $balik->id, null, [
                'jurnal_asal_id' => $asal->id,
                'nomor' => $balik->nomor,
                'tanggal' => $tanggalBalik,
            ], $alasan);

            return $balik->fresh('details');
        });
    }
}
