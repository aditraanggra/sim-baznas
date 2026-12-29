<?php

namespace App\Actions\Keuangan\Bku;

use App\Actions\Action;
use App\Models\BkuVerifikasiData;
use App\Models\Concerns\MencatatAudit;
use App\Services\Keuangan\AksesKeuanganService;
use App\Services\Keuangan\Bku\BkuReferensi;
use Carbon\Carbon;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Shared\Date as ExcelDate;

class ImporBkuVerifikasiExcel extends Action
{
    use MencatatAudit;

    public function __construct(
        private readonly AksesKeuanganService $akses,
    ) {}

    /**
     * @return array{baru: int, duplikat: int, ditolak: list<string>, file_asal: string}
     */
    public function jalankan(array $data): array
    {
        $this->akses->pastikanBolehKelola(Auth::user());

        validator($data, [
            'file' => ['required', 'file', 'max:5120'],
        ])->validate();

        /** @var UploadedFile $file */
        $file = $data['file'];
        if (strtolower($file->getClientOriginalExtension()) !== 'xlsx') {
            throw ValidationException::withMessages([
                'file' => 'Berkas harus berformat .xlsx (maksimal 5 MB).',
            ]);
        }

        try {
            $reader = IOFactory::createReader('Xlsx');
            $reader->setReadDataOnly(true);
            $spreadsheet = $reader->load($file->getRealPath());
        } catch (\Throwable $e) {
            throw ValidationException::withMessages([
                'file' => 'Berkas Excel tidak dapat dibaca: '.$e->getMessage(),
            ]);
        }

        $sheet = null;
        foreach ($spreadsheet->getAllSheets() as $s) {
            if (! str_starts_with($s->getTitle(), '_')) {
                $sheet = $s;
                break;
            }
        }
        $sheet ??= $spreadsheet->getActiveSheet();

        $rows = $sheet->toArray(null, true, false, false);
        $alias = [
            'tanggal' => 'tanggal',
            'pemohon' => 'pemohon',
            'penerima' => 'penerima',
            'uraian' => 'uraian',
            'nominal' => 'kredit',
            'kredit' => 'kredit',
            'kreditrp' => 'kredit',
            'nominalrp' => 'kredit',
            'akunkeuangan' => 'akun_keuangan',
            'akun' => 'akun_keuangan',
            'jenisdana' => 'jenis_dana',
            'jenis' => 'jenis_dana',
            'program' => 'program',
            'bidang' => 'bidang',
            'pmorang' => 'pm_orang',
            'pmorg' => 'pm_orang',
            'pmlembaga' => 'pm_lembaga',
            'pmlbg' => 'pm_lembaga',
            'historinominal' => 'histori_nominal',
            'keterangan' => 'keterangan',
        ];

        $headerIdx = null;
        $colMap = [];
        $batas = min(10, count($rows));

        for ($i = 0; $i < $batas; $i++) {
            $map = [];
            foreach ($rows[$i] as $c => $val) {
                $norm = preg_replace('/[^a-z0-9]/', '', strtolower((string) $val)) ?? '';
                if (isset($alias[$norm]) && ! isset($map[$alias[$norm]])) {
                    $map[$alias[$norm]] = $c;
                }
            }
            if (isset($map['tanggal'], $map['pemohon'], $map['penerima'])) {
                $headerIdx = $i;
                $colMap = $map;
                break;
            }
        }

        if ($headerIdx === null || ! isset($colMap['kredit'])) {
            throw ValidationException::withMessages([
                'file' => 'Header wajib (Tanggal, Pemohon, Penerima, Kredit/Nominal) tidak ditemukan pada 10 baris pertama.',
            ]);
        }

        $fileAsal = mb_substr(basename($file->getClientOriginalName()), 0, 255);
        $diunggahOleh = mb_substr((string) (Auth::user()?->name ?? 'Admin'), 0, 100);

        $baru = 0;
        $duplikat = 0;
        $ditolak = [];

        DB::transaction(function () use ($rows, $headerIdx, $colMap, $fileAsal, $diunggahOleh, &$baru, &$duplikat, &$ditolak): void {
            for ($i = $headerIdx + 1; $i < count($rows); $i++) {
                $r = $rows[$i];
                $baris = $i + 1;

                if (count(array_filter($r, fn ($v) => trim((string) $v) !== '')) === 0) {
                    continue;
                }

                $adaTotal = false;
                foreach ($r as $sel) {
                    if (preg_match('/^\s*TOTAL\b/i', (string) $sel)) {
                        $adaTotal = true;
                        break;
                    }
                }
                if ($adaTotal) {
                    continue;
                }

                $ambil = fn (string $k): string => isset($colMap[$k]) ? trim((string) ($r[$colMap[$k]] ?? '')) : '';

                $tgl = $this->parseTanggalKetat($r[$colMap['tanggal']] ?? null);
                $pemohon = $ambil('pemohon');
                $penerima = $ambil('penerima');
                $uraian = $ambil('uraian');
                $kredit = round($this->parseAngka($r[$colMap['kredit']] ?? 0), 2);

                if (! $tgl) {
                    $ditolak[] = "Baris {$baris}: tanggal tidak valid.";

                    continue;
                }
                if ($pemohon === '' || $penerima === '') {
                    $ditolak[] = "Baris {$baris}: pemohon dan penerima wajib diisi.";

                    continue;
                }
                if ($kredit <= 0) {
                    $ditolak[] = "Baris {$baris}: nominal kredit harus lebih dari 0.";

                    continue;
                }

                $pmOrangRaw = $ambil('pm_orang');
                $pmOrang = ($pmOrangRaw === '' || $pmOrangRaw === '-') ? 0 : (int) round($this->parseAngka($pmOrangRaw));
                $pmLembaga = $ambil('pm_lembaga');
                if ($pmLembaga === '-') {
                    $pmLembaga = '';
                }
                $histori = round($this->parseAngka($ambil('histori_nominal')), 2);
                $jenisDana = $this->normalisasiJenisDana($ambil('jenis_dana'));

                // Deduplikasi komposit 5 kolom persis verifikasi.php
                $sudahAda = BkuVerifikasiData::query()
                    ->whereDate('tanggal', $tgl)
                    ->where('pemohon', $pemohon)
                    ->where('penerima', $penerima)
                    ->where('uraian', $uraian)
                    ->where('kredit', $kredit)
                    ->exists();

                if ($sudahAda) {
                    $duplikat++;

                    continue;
                }

                BkuVerifikasiData::create($this->denganPembuat([
                    'tanggal' => $tgl,
                    'pemohon' => mb_substr($pemohon, 0, 255),
                    'penerima' => mb_substr($penerima, 0, 255),
                    'uraian' => $uraian,
                    'kredit' => $kredit,
                    'akun_keuangan' => mb_substr($ambil('akun_keuangan'), 0, 150),
                    'jenis_dana' => mb_substr($jenisDana, 0, 50),
                    'program' => mb_substr($ambil('program'), 0, 100),
                    'bidang' => mb_substr($ambil('bidang'), 0, 100),
                    'pm_orang' => max(0, $pmOrang),
                    'pm_lembaga' => mb_substr($pmLembaga, 0, 50),
                    'histori_nominal' => max(0, $histori),
                    'keterangan' => ($ket = $ambil('keterangan')) !== '' ? $ket : null,
                    'file_asal' => $fileAsal,
                    'diunggah_oleh' => $diunggahOleh,
                ]));
                $baru++;
            }

            if ($baru > 0) {
                $this->catatAudit('impor', BkuVerifikasiData::class, 0, null, [
                    'file_asal' => $fileAsal,
                    'baru' => $baru,
                    'duplikat' => $duplikat,
                    'ditolak' => count($ditolak),
                ]);
            }
        });

        return [
            'baru' => $baru,
            'duplikat' => $duplikat,
            'ditolak' => array_slice($ditolak, 0, 5),
            'file_asal' => $fileAsal,
        ];
    }

    private function parseTanggalKetat(mixed $raw): ?string
    {
        if ($raw === null || $raw === '') {
            return null;
        }
        if (is_numeric($raw)) {
            $num = (float) $raw;
            if ($num >= 20000 && $num <= 80000) {
                return ExcelDate::excelToDateTimeObject($num)->format('Y-m-d');
            }
        }

        $s = trim((string) $raw);
        foreach (['Y-m-d', 'd/m/Y', 'd-m-Y', 'd.m.Y'] as $fmt) {
            try {
                $dt = Carbon::createFromFormat($fmt, $s);
                if ($dt !== false && $dt->format($fmt) === $s) {
                    return $dt->format('Y-m-d');
                }
            } catch (\Throwable) {
            }
        }

        return null;
    }

    private function parseAngka(mixed $raw): float
    {
        if (is_int($raw) || is_float($raw)) {
            return (float) $raw;
        }

        $s = trim((string) $raw);
        if ($s === '' || $s === '-') {
            return 0.0;
        }

        $s = preg_replace('/[^0-9,.\-]/', '', $s) ?? '0';
        if (str_contains($s, ',') && str_contains($s, '.')) {
            if (strrpos($s, ',') > strrpos($s, '.')) {
                $s = str_replace('.', '', $s);
                $s = str_replace(',', '.', $s);
            } else {
                $s = str_replace(',', '', $s);
            }
        } elseif (str_contains($s, ',')) {
            $parts = explode(',', $s);
            if (count($parts) === 2 && strlen($parts[1]) <= 2) {
                $s = $parts[0].'.'.$parts[1];
            } else {
                $s = str_replace(',', '', $s);
            }
        } elseif (preg_match('/^\-?\d{1,3}(\.\d{3})+$/', $s)) {
            $s = str_replace('.', '', $s);
        }

        return (float) $s;
    }

    private function normalisasiJenisDana(string $nilai): string
    {
        $norm = preg_replace('/[^a-z]/', '', strtolower($nilai)) ?? '';
        foreach (BkuReferensi::JENIS_DANA_FILTER as $kandidat) {
            $kNorm = preg_replace('/[^a-z]/', '', strtolower($kandidat)) ?? '';
            if ($norm !== '' && $norm === $kNorm) {
                return $kandidat;
            }
        }

        return $nilai;
    }
}
