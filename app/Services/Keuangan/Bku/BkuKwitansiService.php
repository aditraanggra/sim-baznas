<?php

namespace App\Services\Keuangan\Bku;

use App\Models\BkuKredit;
use Carbon\Carbon;

class BkuKwitansiService
{
    public const HARI_INDO = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];

    public const BULAN_INDO = [
        1 => 'Januari',
        2 => 'Februari',
        3 => 'Maret',
        4 => 'April',
        5 => 'Mei',
        6 => 'Juni',
        7 => 'Juli',
        8 => 'Agustus',
        9 => 'September',
        10 => 'Oktober',
        11 => 'November',
        12 => 'Desember',
    ];

    public const BULAN_SINGKAT = [
        1 => 'Jan',
        2 => 'Feb',
        3 => 'Mar',
        4 => 'Apr',
        5 => 'Mei',
        6 => 'Jun',
        7 => 'Jul',
        8 => 'Agu',
        9 => 'Sep',
        10 => 'Okt',
        11 => 'Nov',
        12 => 'Des',
    ];

    public static function terbilang(int|float $angka): string
    {
        $angka = (int) floor(abs((float) $angka));
        $satuan = [
            '', 'satu', 'dua', 'tiga', 'empat', 'lima', 'enam', 'tujuh', 'delapan', 'sembilan',
            'sepuluh', 'sebelas', 'dua belas', 'tiga belas', 'empat belas', 'lima belas',
            'enam belas', 'tujuh belas', 'delapan belas', 'sembilan belas',
        ];

        if ($angka < 20) {
            return $satuan[$angka];
        }
        if ($angka < 100) {
            return $satuan[intdiv($angka, 10)].' puluh'.($angka % 10 ? ' '.$satuan[$angka % 10] : '');
        }
        if ($angka < 200) {
            return 'seratus'.($angka > 100 ? ' '.self::terbilang($angka - 100) : '');
        }
        if ($angka < 1000) {
            return $satuan[intdiv($angka, 100)].' ratus'.($angka % 100 ? ' '.self::terbilang($angka % 100) : '');
        }
        if ($angka < 2000) {
            return 'seribu'.($angka > 1000 ? ' '.self::terbilang($angka - 1000) : '');
        }
        if ($angka < 1000000) {
            return self::terbilang(intdiv($angka, 1000)).' ribu'.($angka % 1000 ? ' '.self::terbilang($angka % 1000) : '');
        }
        if ($angka < 1000000000) {
            return self::terbilang(intdiv($angka, 1000000)).' juta'.($angka % 1000000 ? ' '.self::terbilang($angka % 1000000) : '');
        }
        if ($angka < 1000000000000) {
            return self::terbilang(intdiv($angka, 1000000000)).' miliar'.($angka % 1000000000 ? ' '.self::terbilang($angka % 1000000000) : '');
        }

        return self::terbilang(intdiv($angka, 1000000000000)).' triliun'.($angka % 1000000000000 ? ' '.self::terbilang($angka % 1000000000000) : '');
    }

    public static function terbilangRupiah(int|float $angka): string
    {
        $n = (int) round(abs((float) $angka));

        return $n === 0 ? 'Nol rupiah' : ucfirst(self::terbilang($n)).' rupiah';
    }

    public static function tanggalIndo(string|\DateTimeInterface|null $tgl, string $fallback = '—'): string
    {
        if (! $tgl) {
            return $fallback;
        }

        try {
            $dt = $tgl instanceof \DateTimeInterface ? Carbon::instance($tgl) : Carbon::parse($tgl);

            return $dt->day.' '.self::BULAN_INDO[$dt->month].' '.$dt->year;
        } catch (\Throwable) {
            return $fallback;
        }
    }

    public static function tanggalPanjangIndo(string|\DateTimeInterface|null $tgl, string $fallback = '—'): string
    {
        if (! $tgl) {
            return $fallback;
        }

        try {
            $dt = $tgl instanceof \DateTimeInterface ? Carbon::instance($tgl) : Carbon::parse($tgl);

            return self::HARI_INDO[$dt->dayOfWeek].', '.$dt->day.' '.self::BULAN_INDO[$dt->month].' '.$dt->year;
        } catch (\Throwable) {
            return $fallback;
        }
    }

    public static function formatLabel(?string $text, bool $lower = false, array $singkatan = ['DSKL', 'UPZ']): string
    {
        $text = trim((string) $text);
        if ($text === '') {
            return '';
        }

        if ($lower) {
            return mb_strtolower($text, 'UTF-8');
        }

        $text = mb_convert_case($text, MB_CASE_TITLE, 'UTF-8');
        foreach ($singkatan as $s) {
            $text = (string) preg_replace('/\b'.preg_quote($s, '/').'\b/iu', $s, $text);
        }

        return $text;
    }

    public static function formatBidang(?string $text): string
    {
        return str_replace(' Dan ', ' dan ', self::formatLabel($text, false, ['UPZ', 'PKP', 'SDM']));
    }

    public static function generateKeterangan(string $akun, string $jenisDana, string $program, string $uraian): string
    {
        if (strtoupper(trim($program)) === 'PINDAH BUKU') {
            return 'PINDAH BUKU/'.$uraian;
        }

        $jenisDanaMap = [
            'Zakat' => 'ZKT',
            'Infak/Sedekah' => 'IFS',
            'Infak Terikat' => 'IFT',
            'Amil' => 'AML',
        ];

        $akunAsnafMap = [
            'Penyaluran Zakat - Fakir' => 'FAK',
            'Penyaluran Infak Terikat - Kemanusiaan' => 'FAK',
            'Penyaluran Zakat - Miskin' => 'MSK',
            'Penyaluran Infak Terikat - Ekonomi' => 'MSK',
            'Penyaluran Zakat - Fisabilillah' => 'FIS',
            'Penyaluran Infak Tidak Terikat - Dakwah-Advokasi' => 'FIS',
            'Penyaluran Zakat - Ibnu Sabil' => 'IBS',
            'Penyaluran Zakat - Muallaf' => 'MLF',
            'Penyaluran Zakat - Gharimin' => 'GHOR',
        ];

        $programMap = [
            'KEMANUSIAAN' => 'KMS',
            'PENDIDIKAN' => 'PDD',
            'KESEHATAN' => 'KSH',
            'DAKWAH-ADVOKASI' => 'DKW',
            'EKONOMI' => 'EKO',
        ];

        if (stripos(trim($jenisDana), 'Amil') !== false) {
            return 'AML/SPM/'.$uraian;
        }

        $kodeDana = $jenisDanaMap[ucwords(strtolower(trim($jenisDana)), ' /')] ?? strtoupper(substr($jenisDana, 0, 3));
        $kodeAsnaf = $akunAsnafMap[$akun] ?? '';

        if ($kodeAsnaf === '') {
            if (stripos($akun, 'Fakir') !== false) {
                $kodeAsnaf = 'FAK';
            } elseif (stripos($akun, 'Miskin') !== false) {
                $kodeAsnaf = 'MSK';
            } elseif (stripos($akun, 'Fisabilillah') !== false) {
                $kodeAsnaf = 'FIS';
            } elseif (stripos($akun, 'Ibnu Sabil') !== false) {
                $kodeAsnaf = 'IBS';
            } elseif (stripos($akun, 'Muallaf') !== false) {
                $kodeAsnaf = 'MLF';
            } elseif (stripos($akun, 'Gharimin') !== false) {
                $kodeAsnaf = 'GHOR';
            } else {
                $kodeAsnaf = 'SPM';
            }
        }

        $kodeProgram = $programMap[strtoupper(trim($program))] ?? '';

        if ($kodeProgram !== '') {
            return $kodeDana.'/'.$kodeAsnaf.'/'.$kodeProgram.'/'.$uraian;
        }

        return $kodeDana.'/'.$kodeAsnaf.'/'.$uraian;
    }

    /**
     * @return list<array{label: string, penerima: string, kredit_fmt: string, terbilang: string, untuk: string, tanggal_indo: string}>
     */
    public static function susunHalaman(BkuKredit $kredit): array
    {
        $tanggalIndo = self::tanggalIndo($kredit->tanggal);
        $rd = $kredit->rincian_dinas;

        if (is_array($rd) && ! empty($rd['items']) && stripos((string) $kredit->akun_keuangan, 'perjalanan dinas') !== false) {
            $akun = (string) $kredit->akun_keuangan;
            $uraian = trim((string) $kredit->uraian);
            $kode = self::generateKeterangan($akun, (string) $kredit->jenis_dana, (string) $kredit->program, '');

            $untuk = function (?string $label) use ($kode, $uraian): string {
                if ($label === null) {
                    return $kode.$uraian;
                }
                if (stripos($uraian, 'beban perjalanan dinas') !== false) {
                    $u = (string) preg_replace('/beban perjalanan dinas/i', $label, $uraian, 1);
                } else {
                    $u = $label.($uraian !== '' ? ' '.$uraian : '');
                }

                return $kode.$u;
            };

            $mk = fn (string $label, string $penerima, int $nominal, string $teks): array => [
                'label' => $label,
                'penerima' => $penerima,
                'kredit_fmt' => 'Rp '.number_format($nominal, 0, ',', '.').',-',
                'terbilang' => self::terbilangRupiah($nominal),
                'untuk' => $teks,
                'tanggal_indo' => $tanggalIndo,
            ];

            $halaman = [$mk('Global', (string) $kredit->penerima, (int) $kredit->kredit, $untuk(null))];

            foreach ($rd['items'] as $o) {
                $n = (int) ($o['nominal'] ?? 0);
                if ($n <= 0) {
                    continue;
                }
                $nama = (string) ($o['nama'] ?? '');
                if (($o['jenis'] ?? '') === 'Akomodasi') {
                    $halaman[] = $mk('Akomodasi - '.$nama, $nama, $n, $untuk('Akomodasi'));
                } else {
                    $halaman[] = $mk('Uang Saku - '.$nama, $nama, $n, $untuk('Uang saku'));
                }
            }

            return $halaman;
        }

        return [[
            'label' => 'Kwitansi',
            'penerima' => (string) $kredit->penerima,
            'kredit_fmt' => 'Rp '.number_format((int) $kredit->kredit, 0, ',', '.').',-',
            'terbilang' => self::terbilangRupiah((int) $kredit->kredit),
            'untuk' => self::generateKeterangan(
                (string) $kredit->akun_keuangan,
                (string) $kredit->jenis_dana,
                (string) $kredit->program,
                (string) $kredit->uraian,
            ),
            'tanggal_indo' => $tanggalIndo,
        ]];
    }

    /**
     * @return array<string, mixed>
     */
    public static function buildKwitData(BkuKredit $kredit): array
    {
        return [
            'id' => $kredit->id,
            'tanggal' => $kredit->tanggal?->format('Y-m-d'),
            'tanggal_indo' => self::tanggalIndo($kredit->tanggal),
            'pemohon' => (string) $kredit->pemohon,
            'penerima' => (string) $kredit->penerima,
            'uraian' => (string) $kredit->uraian,
            'kredit' => (int) $kredit->kredit,
            'kredit_fmt' => 'Rp '.number_format((int) $kredit->kredit, 0, ',', '.').',-',
            'terbilang' => self::terbilangRupiah((int) $kredit->kredit),
            'akun' => (string) $kredit->akun_keuangan,
            'jenis' => (string) $kredit->jenis_dana,
            'program' => (string) $kredit->program,
            'keterangan' => (string) ($kredit->keterangan ?? ''),
            'keterangan_format' => self::generateKeterangan(
                (string) $kredit->akun_keuangan,
                (string) $kredit->jenis_dana,
                (string) $kredit->program,
                (string) $kredit->uraian,
            ),
            'petugas' => BkuReferensi::petugasKwitansi(),
            'halaman' => self::susunHalaman($kredit),
        ];
    }
}
