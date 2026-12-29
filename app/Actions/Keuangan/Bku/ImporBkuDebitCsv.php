<?php

namespace App\Actions\Keuangan\Bku;

use App\Actions\Action;
use App\Models\BkuDebit;
use App\Models\Concerns\MencatatAudit;
use App\Services\Keuangan\AksesKeuanganService;
use App\Services\Keuangan\Bku\BkuReferensi;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ImporBkuDebitCsv extends Action
{
    use MencatatAudit;

    public function __construct(
        private readonly AksesKeuanganService $akses,
    ) {}

    /**
     * @return array{inserted: int, skipped: int, errors: list<string>}
     */
    public function jalankan(array $data): array
    {
        $this->akses->pastikanBolehKelola(Auth::user());

        validator($data, [
            'file' => ['required', 'file', 'max:5120'],
        ])->validate();

        /** @var UploadedFile $file */
        $file = $data['file'];
        $ext = strtolower($file->getClientOriginalExtension());
        if ($ext !== 'csv') {
            throw ValidationException::withMessages([
                'file' => 'Hanya berkas CSV (.csv) yang diperbolehkan.',
            ]);
        }

        $konten = file_get_contents($file->getRealPath());
        if ($konten === false) {
            throw ValidationException::withMessages([
                'file' => 'Berkas CSV tidak dapat dibaca.',
            ]);
        }

        $konten = preg_replace('/^\xEF\xBB\xBF/', '', $konten) ?? $konten;
        $stream = fopen('php://temp', 'r+');
        fwrite($stream, $konten);
        rewind($stream);

        $barisKe = 0;
        $inserted = 0;
        $skipped = 0;
        $errors = [];
        $validJenis = BkuReferensi::JENIS_DANA_DEBIT;

        DB::transaction(function () use ($stream, &$barisKe, &$inserted, &$skipped, &$errors, $validJenis, $file): void {
            while (($row = fgetcsv($stream, 0, ',')) !== false) {
                $barisKe++;
                if ($barisKe === 1) {
                    continue; // Header
                }

                if (count(array_filter($row, fn ($v) => trim((string) $v) !== '')) === 0) {
                    continue;
                }

                if (count($row) >= 7) {
                    $tanggal = trim((string) $row[1]);
                    $nama = trim((string) $row[2]);
                    $uraian = trim((string) $row[3]);
                    $debitRaw = (string) $row[4];
                    $jenis = trim((string) $row[5]);
                    $ket = trim((string) $row[6]);
                } elseif (count($row) >= 6) {
                    $tanggal = trim((string) $row[0]);
                    $nama = trim((string) $row[1]);
                    $uraian = trim((string) $row[2]);
                    $debitRaw = (string) $row[3];
                    $jenis = trim((string) $row[4]);
                    $ket = trim((string) $row[5]);
                } else {
                    $skipped++;
                    $errors[] = "Baris {$barisKe}: kolom tidak lengkap.";

                    continue;
                }

                $debit = (int) preg_replace('/[^0-9]/', '', $debitRaw);

                if ($nama === '' || ! preg_match('/^\d{4}-\d{2}-\d{2}$/', $tanggal) || $debit <= 0) {
                    $skipped++;
                    $errors[] = "Baris {$barisKe}: data tidak valid (tanggal harus YYYY-MM-DD, nama & nominal wajib diisi).";

                    continue;
                }

                if (! in_array($jenis, $validJenis, true)) {
                    $jenis = 'Dana Infaq';
                }

                BkuDebit::create($this->denganPembuat([
                    'tanggal' => $tanggal,
                    'nama' => mb_substr($nama, 0, 150),
                    'nama_bank' => null,
                    'uraian' => $uraian !== '' ? $uraian : '-',
                    'debit' => $debit,
                    'jenis_dana' => $jenis,
                    'keterangan' => $ket !== '' ? $ket : null,
                ]));
                $inserted++;
            }

            if ($inserted > 0) {
                $this->catatAudit('impor', BkuDebit::class, 0, null, [
                    'file' => $file->getClientOriginalName(),
                    'inserted' => $inserted,
                    'skipped' => $skipped,
                ]);
            }
        });

        fclose($stream);

        return [
            'inserted' => $inserted,
            'skipped' => $skipped,
            'errors' => array_slice($errors, 0, 10),
        ];
    }
}
