<?php

namespace App\Actions\Keuangan\Bku;

use App\Actions\Action;
use App\Models\BkuKredit;
use App\Models\Concerns\MencatatAudit;
use App\Services\Keuangan\AksesKeuanganService;
use Carbon\Carbon;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Shared\Date as ExcelDate;

class ImporBkuKreditExcel extends Action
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
        if (! in_array($ext, ['xlsx', 'xls', 'csv'], true)) {
            throw ValidationException::withMessages([
                'file' => 'Format berkas harus .xlsx, .xls, atau .csv.',
            ]);
        }

        try {
            $reader = IOFactory::createReaderForFile($file->getRealPath());
            $reader->setReadDataOnly(true);
            $spreadsheet = $reader->load($file->getRealPath());
        } catch (\Throwable $e) {
            throw ValidationException::withMessages([
                'file' => 'Berkas spreadsheet tidak dapat dibaca: '.$e->getMessage(),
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
            'tgl' => 'tanggal',
            'pemohon' => 'pemohon',
            'penerima' => 'penerima',
            'uraian' => 'uraian',
            'kredit' => 'kredit',
            'kreditrp' => 'kredit',
            'kreditangka' => 'kredit',
            'nominal' => 'kredit',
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
            'verifikasi' => 'verifikasi',
            'keterangan' => 'keterangan',
        ];

        $headerIdx = null;
        $colMap = [];
        $batasCari = min(10, count($rows));

        for ($i = 0; $i < $batasCari; $i++) {
            $map = [];
            foreach ($rows[$i] as $c => $val) {
                $norm = preg_replace('/[^a-z0-9]/', '', strtolower((string) $val)) ?? '';
                if (isset($alias[$norm]) && ! isset($map[$alias[$norm]])) {
                    $map[$alias[$norm]] = $c;
                } elseif (str_starts_with($norm, 'tanggal') && ! isset($map['tanggal'])) {
                    $map['tanggal'] = $c;
                } elseif (str_starts_with($norm, 'kredit') && ! isset($map['kredit'])) {
                    $map['kredit'] = $c;
                }
            }
            if (isset($map['tanggal'], $map['pemohon'], $map['penerima'], $map['kredit'])) {
                $headerIdx = $i;
                $colMap = $map;
                break;
            }
        }

        if ($headerIdx === null) {
            throw ValidationException::withMessages([
                'file' => 'Header wajib (Tanggal, Pemohon, Penerima, Kredit) tidak ditemukan pada 10 baris pertama.',
            ]);
        }

        $inserted = 0;
        $skipped = 0;
        $errors = [];

        DB::transaction(function () use ($rows, $headerIdx, $colMap, &$inserted, &$skipped, &$errors, $file): void {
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

                $ambil = fn (string $k, string $def = ''): string => isset($colMap[$k]) ? trim((string) ($r[$colMap[$k]] ?? $def)) : $def;

                $tgl = $this->parseTanggal($r[$colMap['tanggal']] ?? null);
                $pemohon = $ambil('pemohon');
                $penerima = $ambil('penerima');
                $uraian = $ambil('uraian');
                $kredit = (int) round($this->parseAngka($r[$colMap['kredit']] ?? 0));

                if (! $tgl || $pemohon === '' || $penerima === '' || $kredit <= 0) {
                    $skipped++;
                    $errors[] = "Baris {$baris}: tanggal/pemohon/penerima/kredit tidak valid.";

                    continue;
                }

                $pmOrang = (int) round($this->parseAngka($ambil('pm_orang', '0')));
                $pmLembaga = $ambil('pm_lembaga', '0');
                if ($pmLembaga === '' || $pmLembaga === '-') {
                    $pmLembaga = '0';
                }
                $histori = (int) round($this->parseAngka($ambil('histori_nominal', '0')));
                $verif = $ambil('verifikasi', 'Belum Diverifikasi');
                if ($verif === '') {
                    $verif = 'Belum Diverifikasi';
                }

                BkuKredit::create($this->denganPembuat([
                    'tanggal' => $tgl,
                    'pemohon' => mb_substr($pemohon, 0, 150),
                    'penerima' => mb_substr($penerima, 0, 150),
                    'uraian' => $uraian !== '' ? $uraian : '-',
                    'kredit' => $kredit,
                    'akun_keuangan' => mb_substr($ambil('akun_keuangan'), 0, 150),
                    'jenis_dana' => mb_substr($ambil('jenis_dana', 'Amil') ?: 'Amil', 0, 50),
                    'program' => mb_substr($ambil('program'), 0, 100),
                    'nama_bank' => '',
                    'asnaf' => '',
                    'rincian_dinas' => null,
                    'bidang' => mb_substr($ambil('bidang'), 0, 100),
                    'pm_orang' => max(0, $pmOrang),
                    'pm_lembaga' => mb_substr($pmLembaga, 0, 50),
                    'histori_nominal' => max(0, $histori),
                    'verifikasi' => mb_substr($verif, 0, 50),
                    'keterangan' => ($ket = $ambil('keterangan')) !== '' ? $ket : null,
                ]));
                $inserted++;
            }

            if ($inserted > 0) {
                $this->catatAudit('impor', BkuKredit::class, 0, null, [
                    'file' => $file->getClientOriginalName(),
                    'inserted' => $inserted,
                    'skipped' => $skipped,
                ]);
            }
        });

        return [
            'inserted' => $inserted,
            'skipped' => $skipped,
            'errors' => array_slice($errors, 0, 10),
        ];
    }

    private function parseTanggal(mixed $raw): ?string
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
        foreach (['Y-m-d', 'd/m/Y', 'd-m-Y', 'd.m.Y', 'd-M-y', 'd-M-Y'] as $fmt) {
            try {
                $dt = Carbon::createFromFormat($fmt, $s);
                if ($dt !== false) {
                    return $dt->format('Y-m-d');
                }
            } catch (\Throwable) {
            }
        }

        try {
            return Carbon::parse($s)->format('Y-m-d');
        } catch (\Throwable) {
            return null;
        }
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
}
