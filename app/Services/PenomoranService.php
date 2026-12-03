<?php

namespace App\Services;

use Carbon\Carbon;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;

class PenomoranService
{
    public function berikutnya(
        string $jenisNomor,
        ?CarbonInterface $tanggal = null,
        array $konteks = [],
        ?string $templateOverride = null,
    ): string {
        $tanggal = $tanggal ? Carbon::instance($tanggal) : now();
        $tahun = (int) ($konteks['tahun'] ?? $tanggal->year);

        $urut = DB::transaction(function () use ($jenisNomor, $tahun): int {
            $baris = DB::selectOne(
                'INSERT INTO nomor_sequence (jenis_nomor, tahun, nilai_terakhir, created_at, updated_at)
                 VALUES (?, ?, 1, NOW(), NOW())
                 ON CONFLICT (jenis_nomor, tahun)
                 DO UPDATE SET nilai_terakhir = nomor_sequence.nilai_terakhir + 1, updated_at = NOW()
                 RETURNING nilai_terakhir',
                [$jenisNomor, $tahun]
            );

            return (int) $baris->nilai_terakhir;
        });

        $template = $templateOverride
            ?? config("penomoran.format.{$jenisNomor}")
            ?? config('penomoran.format.default', '{jenis}/{lembaga}/{tahun}/{romawi_bulan}/{urut:4}');

        return $this->formatTemplate($template, $urut, $tanggal, $jenisNomor, $konteks);
    }

    public function pratinjauBerikutnya(
        string $jenisNomor,
        ?CarbonInterface $tanggal = null,
        array $konteks = [],
        ?string $templateOverride = null,
    ): string {
        $tanggal = $tanggal ? Carbon::instance($tanggal) : now();
        $tahun = (int) ($konteks['tahun'] ?? $tanggal->year);

        $nilaiTerakhir = (int) (DB::table('nomor_sequence')
            ->where('jenis_nomor', $jenisNomor)
            ->where('tahun', $tahun)
            ->value('nilai_terakhir') ?? 0);

        $template = $this->resolveTemplate($jenisNomor, $templateOverride);

        return $this->formatTemplate($template, $nilaiTerakhir + 1, $tanggal, $jenisNomor, $konteks);
    }

    /**
     * Pratinjau nomor berikutnya yang belum dipakai di database tanpa menaikkan sequence.
     *
     * @param  callable(string): bool  $sudahDipakai
     */
    public function pratinjauBerikutnyaTersedia(
        string $jenisNomor,
        callable $sudahDipakai,
        ?CarbonInterface $tanggal = null,
        array $konteks = [],
        ?string $templateOverride = null,
    ): string {
        $tanggal = $tanggal ? Carbon::instance($tanggal) : now();
        $tahun = (int) ($konteks['tahun'] ?? $tanggal->year);

        $nilaiTerakhir = (int) (DB::table('nomor_sequence')
            ->where('jenis_nomor', $jenisNomor)
            ->where('tahun', $tahun)
            ->value('nilai_terakhir') ?? 0);

        $template = $this->resolveTemplate($jenisNomor, $templateOverride);
        $urut = $nilaiTerakhir + 1;

        for ($i = 0; $i < 1000; $i++) {
            $kandidat = $this->formatTemplate($template, $urut, $tanggal, $jenisNomor, $konteks);
            if (! $sudahDipakai($kandidat)) {
                return $kandidat;
            }
            $urut++;
        }

        return $this->formatTemplate($template, $urut, $tanggal, $jenisNomor, $konteks);
    }

    /**
     * Menghasilkan nomor urut berikutnya yang dijamin belum dipakai.
     *
     * @param  callable(string): bool  $sudahDipakai
     */
    public function berikutnyaTersedia(
        string $jenisNomor,
        callable $sudahDipakai,
        ?CarbonInterface $tanggal = null,
        array $konteks = [],
        ?string $templateOverride = null,
    ): string {
        for ($i = 0; $i < 1000; $i++) {
            $kandidat = $this->berikutnya($jenisNomor, $tanggal, $konteks, $templateOverride);
            if (! $sudahDipakai($kandidat)) {
                return $kandidat;
            }
        }

        throw new \RuntimeException("Gagal menemukan nomor {$jenisNomor} yang tersedia setelah 1000 percobaan.");
    }

    /**
     * Menyelaraskan sequence minimal agar nomor manual/terisi tidak tertinggal dari urutan yang dipakai.
     */
    public function sinkronkanMinimalUrut(string $jenisNomor, int $tahun, int $urutTerpakai): void
    {
        if ($urutTerpakai <= 0) {
            return;
        }

        DB::statement(
            'INSERT INTO nomor_sequence (jenis_nomor, tahun, nilai_terakhir, created_at, updated_at)
             VALUES (?, ?, ?, NOW(), NOW())
             ON CONFLICT (jenis_nomor, tahun)
             DO UPDATE SET nilai_terakhir = GREATEST(nomor_sequence.nilai_terakhir, EXCLUDED.nilai_terakhir), updated_at = NOW()',
            [$jenisNomor, $tahun, $urutTerpakai]
        );
    }

    /**
     * Mengekstrak angka urut dari nomor dokumen yang mengikuti template konfigurasi.
     */
    public function ekstrakUrutDariNomor(
        string $jenisNomor,
        string $nomor,
        ?CarbonInterface $tanggal = null,
        array $konteks = [],
        ?string $templateOverride = null,
    ): ?int {
        $nomorBersih = trim($nomor);
        if ($nomorBersih === '') {
            return null;
        }

        $template = $this->resolveTemplate($jenisNomor, $templateOverride);
        $bagian = preg_split('/(\{[a-zA-Z0-9_:]+\})/', $template, -1, PREG_SPLIT_DELIM_CAPTURE);
        if ($bagian === false) {
            return null;
        }

        $pola = '';
        foreach ($bagian as $segmen) {
            if ($segmen === '') {
                continue;
            }

            if (preg_match('/^\{urut(?::\d+)?\}$/', $segmen) === 1) {
                $pola .= '(?P<urut>\d+)';

                continue;
            }

            $pola .= match ($segmen) {
                '{tahun}', '{tahun_hijriyah}' => '\d{4}',
                '{tahun_pendek}', '{bulan}', '{tanggal}' => '\d{2}',
                '{romawi_bulan}' => '[IVX]+',
                '{jenis}' => preg_quote((string) ($konteks['jenis'] ?? config("penomoran.kode_jenis.{$jenisNomor}", strtoupper($jenisNomor))), '#'),
                '{lembaga}' => preg_quote((string) ($konteks['lembaga'] ?? config('penomoran.lembaga', 'BAZNAS-CJR')), '#'),
                '{bidang}' => preg_quote((string) ($konteks['bidang'] ?? ''), '#'),
                '{kode}' => preg_quote((string) ($konteks['kode'] ?? ''), '#'),
                default => preg_quote($segmen, '#'),
            };
        }

        if ($pola === '' || preg_match('#^'.$pola.'$#i', $nomorBersih, $cocok) !== 1) {
            return null;
        }

        $urut = isset($cocok['urut']) ? (int) $cocok['urut'] : 0;

        return $urut > 0 ? $urut : null;
    }

    private function resolveTemplate(string $jenisNomor, ?string $templateOverride = null): string
    {
        return $templateOverride
            ?? config("penomoran.format.{$jenisNomor}")
            ?? config('penomoran.format.default', '{jenis}/{lembaga}/{tahun}/{romawi_bulan}/{urut:4}');
    }

    public function formatTemplate(
        string $template,
        int $urut,
        CarbonInterface $tanggal,
        string $jenisNomor,
        array $konteks = [],
    ): string {
        $hasil = preg_replace_callback(
            '/\{urut:(\d+)\}/',
            fn (array $cocok) => str_pad((string) $urut, (int) $cocok[1], '0', STR_PAD_LEFT),
            $template,
        );

        $tahun = (string) ($konteks['tahun'] ?? $tanggal->format('Y'));

        $pengganti = [
            '{urut}' => (string) $urut,
            '{jenis}' => (string) ($konteks['jenis'] ?? config("penomoran.kode_jenis.{$jenisNomor}", strtoupper($jenisNomor))),
            '{lembaga}' => (string) ($konteks['lembaga'] ?? config('penomoran.lembaga', 'BAZNAS-CJR')),
            '{tahun}' => $tahun,
            '{tahun_pendek}' => substr($tahun, -2),
            '{tahun_hijriyah}' => self::tahunHijriyah($tanggal),
            '{bulan}' => $tanggal->format('m'),
            '{romawi_bulan}' => self::bulanRomawi((int) $tanggal->format('n')),
            '{tanggal}' => $tanggal->format('d'),
            '{bidang}' => (string) ($konteks['bidang'] ?? ''),
            '{kode}' => (string) ($konteks['kode'] ?? ''),
        ];

        return strtr((string) $hasil, $pengganti);
    }

    public static function tahunHijriyah(CarbonInterface $tanggal): string
    {
        if (class_exists(\IntlDateFormatter::class)) {
            $formatter = new \IntlDateFormatter(
                'en_US@calendar=islamic-umalqura',
                \IntlDateFormatter::NONE,
                \IntlDateFormatter::NONE,
                'Asia/Jakarta',
                \IntlDateFormatter::TRADITIONAL,
                'y',
            );
            $hasil = $formatter->format(Carbon::instance($tanggal)->toDateTime());
            if (is_string($hasil) && preg_match('/^\d{4}$/', trim($hasil)) === 1) {
                return trim($hasil);
            }
        }

        // Fallback perkiraan jika ekstensi intl belum terpasang.
        return (string) (int) floor(($tanggal->year - 622) * (33 / 32) + 1);
    }

    public static function bulanRomawi(int $bulan): string
    {
        return match ($bulan) {
            1 => 'I',
            2 => 'II',
            3 => 'III',
            4 => 'IV',
            5 => 'V',
            6 => 'VI',
            7 => 'VII',
            8 => 'VIII',
            9 => 'IX',
            10 => 'X',
            11 => 'XI',
            12 => 'XII',
            default => (string) $bulan,
        };
    }
}
