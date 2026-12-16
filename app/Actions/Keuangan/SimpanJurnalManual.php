<?php

namespace App\Actions\Keuangan;

use App\Actions\Action;
use App\Models\Coa;
use App\Models\Concerns\MencatatAudit;
use App\Models\Jurnal;
use App\Models\JurnalDetail;
use App\Services\Keuangan\AksesKeuanganService;
use App\Services\Keuangan\GeneratorJurnalService;
use App\Services\PenomoranService;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class SimpanJurnalManual extends Action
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
        $this->akses->pastikanBolehKelola($user);

        $id = ! empty($data['id']) ? (int) $data['id'] : null;
        $eksisting = $id ? Jurnal::findOrFail($id) : null;

        if ($eksisting && $eksisting->status !== Jurnal::STATUS_DRAFT) {
            throw ValidationException::withMessages([
                'status' => "Jurnal berstatus {$eksisting->status} tidak dapat diubah. Gunakan Jurnal Balik untuk mengoreksi jurnal yang sudah di-posting.",
            ]);
        }

        if ($eksisting && $eksisting->sumber === Jurnal::SUMBER_OTOMATIS) {
            throw ValidationException::withMessages([
                'sumber' => 'Jurnal otomatis dari transaksi sumber tidak dapat diedit secara manual.',
            ]);
        }

        $tervalidasi = validator($data, [
            'tanggal' => ['required', 'date'],
            'sumber' => ['nullable', Rule::in([Jurnal::SUMBER_MANUAL, Jurnal::SUMBER_SALDO_AWAL])],
            'keterangan' => ['required', 'string', 'max:2000'],
            'detail' => ['required', 'array', 'min:2'],
            'detail.*.coa_id' => ['required', 'integer', 'exists:coa,id'],
            'detail.*.dana_kelompok_id' => ['nullable', 'integer', 'exists:dana_kelompok,id'],
            'detail.*.uraian' => ['nullable', 'string', 'max:255'],
            'detail.*.debit' => ['required', 'integer', 'min:0'],
            'detail.*.kredit' => ['required', 'integer', 'min:0'],
        ])->validate();

        $sumber = $tervalidasi['sumber'] ?? ($eksisting?->sumber ?? Jurnal::SUMBER_MANUAL);
        $periode = $this->generator->pastikanPeriodeTerbukaUntukTanggal($tervalidasi['tanggal']);

        $coaIds = collect($tervalidasi['detail'])->pluck('coa_id')->unique();
        $coaMap = Coa::whereIn('id', $coaIds)->get()->keyBy('id');

        $totalDebit = 0;
        $totalKredit = 0;
        $barisBersih = [];

        foreach ($tervalidasi['detail'] as $idx => $baris) {
            $coa = $coaMap->get((int) $baris['coa_id']);
            if (! $coa || ! $coa->aktif || ! $coa->bisa_diposting) {
                throw ValidationException::withMessages([
                    "detail.{$idx}.coa_id" => 'KEU-BR-03: Jurnal hanya boleh memakai akun detail (bisa_diposting = true) yang berstatus aktif.',
                ]);
            }

            $debit = (int) $baris['debit'];
            $kredit = (int) $baris['kredit'];

            if (($debit === 0 && $kredit === 0) || ($debit > 0 && $kredit > 0)) {
                throw ValidationException::withMessages([
                    "detail.{$idx}.debit" => 'Setiap baris jurnal wajib mengisi tepat satu kolom Debit atau Kredit (> 0).',
                ]);
            }

            $totalDebit += $debit;
            $totalKredit += $kredit;

            $barisBersih[] = [
                'coa_id' => $coa->id,
                'dana_kelompok_id' => ! empty($baris['dana_kelompok_id']) ? (int) $baris['dana_kelompok_id'] : $coa->dana_kelompok_id,
                'uraian' => ! empty($baris['uraian']) ? trim((string) $baris['uraian']) : null,
                'debit' => $debit,
                'kredit' => $kredit,
                'urutan' => $idx + 1,
            ];
        }

        if ($totalDebit <= 0 || $totalDebit !== $totalKredit) {
            throw ValidationException::withMessages([
                'detail' => 'KEU-BR-03: Total Debit dan Total Kredit jurnal harus sama dan lebih dari nol.',
            ]);
        }

        return DB::transaction(function () use ($eksisting, $tervalidasi, $sumber, $periode, $barisBersih, $totalDebit, $totalKredit, $user): Jurnal {
            $atribut = [
                'tanggal' => $tervalidasi['tanggal'],
                'periode_id' => $periode->id,
                'sumber' => $sumber,
                'keterangan' => trim((string) $tervalidasi['keterangan']),
                'total_debit' => $totalDebit,
                'total_kredit' => $totalKredit,
            ];

            if ($eksisting) {
                $lama = $eksisting->only(['tanggal', 'periode_id', 'sumber', 'keterangan', 'total_debit', 'total_kredit']);
                $lama['tanggal'] = $eksisting->tanggal?->toDateString();

                $eksisting->update($atribut);
                $eksisting->details()->delete();
                foreach ($barisBersih as $b) {
                    JurnalDetail::create(['jurnal_id' => $eksisting->id, ...$b]);
                }

                $this->catatAudit('ubah', Jurnal::class, $eksisting->id, $lama, $atribut);

                return $eksisting->fresh('details');
            }

            $jenisNomor = $sumber === Jurnal::SUMBER_SALDO_AWAL ? 'saldo_awal' : 'jurnal';
            $nomor = $this->penomoran->berikutnyaTersedia(
                $jenisNomor,
                fn (string $k) => Jurnal::where('nomor', $k)->exists(),
                Carbon::parse($tervalidasi['tanggal']),
            );

            $baru = Jurnal::create($this->denganPembuat([
                ...$atribut,
                'nomor' => $nomor,
                'status' => Jurnal::STATUS_DRAFT,
                'dibuat_oleh' => $user->id,
            ]));

            foreach ($barisBersih as $b) {
                JurnalDetail::create(['jurnal_id' => $baru->id, ...$b]);
            }

            $this->catatAudit('buat', Jurnal::class, $baru->id, null, [...$atribut, 'nomor' => $nomor]);

            return $baru->fresh('details');
        });
    }
}
