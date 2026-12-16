<?php

namespace App\Actions\Keuangan;

use App\Actions\Action;
use App\Models\Coa;
use App\Models\DanaKelompok;
use App\Services\Keuangan\AksesKeuanganService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use PhpOffice\PhpSpreadsheet\IOFactory;

class PratinjauImporCoa extends Action
{
    public function __construct(private readonly AksesKeuanganService $akses) {}

    /**
     * @param  array{berkas: UploadedFile}  $data
     * @return array{
     *   token: string,
     *   nama_berkas: string,
     *   ringkasan: array{total_baris: int, valid: int, baru: int, perbarui: int, galat: int},
     *   baris: list<array<string, mixed>>
     * }
     */
    public function jalankan(array $data): array
    {
        $this->akses->pastikanBolehKelola(Auth::user());

        /** @var UploadedFile $berkas */
        $berkas = $data['berkas'];
        $path = $berkas->store('impor-pratinjau-coa');
        $absolut = storage_path('app/private/'.$path);
        if (! is_file($absolut)) {
            $absolut = storage_path('app/'.$path);
        }

        $spreadsheet = IOFactory::load($absolut);
        $rows = $spreadsheet->getActiveSheet()->toArray(null, true, false, false);

        if (count($rows) < 2) {
            throw ValidationException::withMessages([
                'berkas' => 'Berkas tidak memiliki baris data. Pastikan baris pertama adalah judul kolom sesuai templat.',
            ]);
        }

        $headerMentah = array_shift($rows);
        $header = array_map(fn ($h) => $this->normalisasiHeader((string) $h), $headerMentah);
        if (! in_array('kode', $header, true) || ! in_array('nama', $header, true)) {
            throw ValidationException::withMessages([
                'berkas' => 'Kolom wajib "kode" dan "nama" tidak ditemukan pada baris judul berkas.',
            ]);
        }

        $coaEksisting = Coa::withTrashed()->get()->keyBy(fn (Coa $c) => strtoupper($c->kode));
        $kelompokMap = DanaKelompok::where('aktif', true)->get();

        $mentahTerbaca = [];
        foreach ($rows as $idx => $row) {
            if (array_filter($row, fn ($v) => $v !== null && trim((string) $v) !== '') === []) {
                continue;
            }

            $barisKe = $idx + 2;
            $potong = array_slice(array_pad($row, count($header), null), 0, count($header));
            $item = [];
            foreach ($header as $colIdx => $kolom) {
                if ($kolom === '') {
                    continue;
                }
                $nilai = $potong[$colIdx];
                $item[$kolom] = $nilai !== null ? trim((string) $nilai) : '';
            }

            $kode = strtoupper($item['kode'] ?? '');
            $mentahTerbaca[] = [
                'baris_ke' => $barisKe,
                'kode' => $kode,
                'item' => $item,
            ];
        }

        if ($mentahTerbaca === []) {
            throw ValidationException::withMessages([
                'berkas' => 'Tidak ada baris data yang dapat dibaca dari berkas.',
            ]);
        }

        // Indeks kode dalam berkas untuk validasi relasi induk-anak dalam satu impor
        $kodeDalamFile = [];
        foreach ($mentahTerbaca as $entry) {
            if ($entry['kode'] !== '') {
                $kodeDalamFile[$entry['kode']] = $entry['item'];
            }
        }

        $barisHasil = [];
        $validPayload = [];
        $baru = 0;
        $perbarui = 0;
        $jumlahGalat = 0;

        foreach ($mentahTerbaca as $entry) {
            $barisKe = $entry['baris_ke'];
            $kode = $entry['kode'];
            $item = $entry['item'];
            $galat = [];

            $nama = $item['nama'] ?? '';
            $kodeInduk = strtoupper($item['kode_induk'] ?? '');
            $tipe = strtolower($item['tipe'] ?? '');
            $posisi = strtolower($item['posisi_normal'] ?? '');
            $bisaDiposting = $this->parseBool($item['bisa_diposting'] ?? 'ya');

            if ($kode === '') {
                $galat[] = 'Kolom kode wajib diisi.';
            } elseif (mb_strlen($kode) > 32) {
                $galat[] = 'Kode akun maksimal 32 karakter.';
            }

            if ($nama === '') {
                $galat[] = 'Kolom nama wajib diisi.';
            } elseif (mb_strlen($nama) > 160) {
                $galat[] = 'Nama akun maksimal 160 karakter.';
            }

            if (! in_array($tipe, Coa::TIPE, true)) {
                $galat[] = 'Tipe harus salah satu dari: '.implode(', ', Coa::TIPE).'.';
            }

            if (! in_array($posisi, Coa::POSISI_NORMAL, true)) {
                $galat[] = 'Posisi normal harus debit atau kredit.';
            }

            if ($bisaDiposting === null) {
                $galat[] = 'Kolom bisa_diposting harus bernilai ya/tidak atau 1/0.';
                $bisaDiposting = true;
            }

            $kelompokId = null;
            if (! empty($item['kelompok_dana'])) {
                $tokenKel = strtoupper($item['kelompok_dana']);
                $ketemu = $kelompokMap->first(
                    fn (DanaKelompok $dk) => strtoupper($dk->kode) === $tokenKel || strtoupper($dk->nama) === $tokenKel
                );
                if (! $ketemu) {
                    $galat[] = "Kelompok dana '{$item['kelompok_dana']}' tidak dikenali.";
                } else {
                    $kelompokId = $ketemu->id;
                }
            }

            $kelompokPsak = ! empty($item['kelompok_psak']) ? strtolower($item['kelompok_psak']) : null;
            if ($kelompokPsak !== null && ! in_array($kelompokPsak, Coa::KELOMPOK_PSAK, true)) {
                $galat[] = 'Kelompok PSAK harus salah satu dari: '.implode(', ', Coa::KELOMPOK_PSAK).'.';
            }
            if ($kelompokPsak === null) {
                $kelompokPsak = SimpanCoa::turunkanKelompokPsak($kelompokId);
            }

            $arusKas = ! empty($item['kategori_arus_kas']) ? strtolower($item['kategori_arus_kas']) : null;
            if ($arusKas !== null && ! in_array($arusKas, Coa::KATEGORI_ARUS_KAS, true)) {
                $galat[] = 'Kategori arus kas tidak valid.';
            }

            if ($kodeInduk !== '') {
                if ($kodeInduk === $kode) {
                    $galat[] = 'Kode induk tidak boleh sama dengan kode akun.';
                } elseif (isset($kodeDalamFile[$kodeInduk])) {
                    $indukFile = $kodeDalamFile[$kodeInduk];
                    if ($this->parseBool($indukFile['bisa_diposting'] ?? 'ya') === true) {
                        $galat[] = "Akun induk '{$kodeInduk}' di berkas bertanda bisa_diposting = ya sehingga tidak boleh punya sub-akun.";
                    }
                } elseif ($indukDb = $coaEksisting->get($kodeInduk)) {
                    if ($indukDb->bisa_diposting) {
                        $galat[] = "Akun induk '{$kodeInduk}' di database merupakan akun detail (bisa diposting).";
                    } elseif ($indukDb->level >= 4) {
                        $galat[] = "Akun induk '{$kodeInduk}' sudah berada di level maksimal (4).";
                    }
                } else {
                    $galat[] = "Kode induk '{$kodeInduk}' tidak ditemukan di database maupun di berkas.";
                }
            }

            $existing = $kode !== '' ? $coaEksisting->get($kode) : null;
            if ($existing && $existing->is_sistem && $tipe !== '' && $tipe !== $existing->tipe) {
                $galat[] = "Akun sistem '{$kode}' tidak boleh diubah tipenya.";
            }

            $urutan = isset($item['urutan']) && $item['urutan'] !== '' && is_numeric($item['urutan'])
                ? (int) $item['urutan']
                : 0;

            if ($galat !== []) {
                $jumlahGalat++;
                $aksi = 'galat';
            } elseif ($existing) {
                $perbarui++;
                $aksi = 'perbarui';
            } else {
                $baru++;
                $aksi = 'baru';
            }

            $dataBaris = [
                'kode' => $kode,
                'nama' => $nama,
                'kode_induk' => $kodeInduk !== '' ? $kodeInduk : null,
                'tipe' => $tipe,
                'sub_tipe' => ! empty($item['sub_tipe']) ? trim($item['sub_tipe']) : null,
                'posisi_normal' => $posisi,
                'dana_kelompok_id' => $kelompokId,
                'kelompok_dana_label' => $item['kelompok_dana'] ?? '',
                'kelompok_psak' => $kelompokPsak,
                'kategori_arus_kas' => $arusKas,
                'bisa_diposting' => $bisaDiposting,
                'urutan' => $urutan,
                'keterangan' => ! empty($item['keterangan']) ? trim($item['keterangan']) : null,
            ];

            $barisHasil[] = [
                'baris_ke' => $barisKe,
                'kode' => $kode ?: '-',
                'nama' => $nama ?: '-',
                'kode_induk' => $kodeInduk !== '' ? $kodeInduk : null,
                'tipe' => $tipe ?: '-',
                'posisi_normal' => $posisi ?: '-',
                'bisa_diposting' => $bisaDiposting,
                'aksi' => $aksi,
                'galat' => $galat,
            ];

            $validPayload[] = [
                'nomor' => $barisKe,
                'kunci' => mb_substr($kode ?: 'ROW-'.$barisKe, 0, 128),
                'aksi' => $aksi,
                'galat' => $galat,
                'data' => $dataBaris,
            ];
        }

        $token = (string) Str::uuid();
        Cache::put("impor_coa:{$token}", [
            'user_id' => Auth::id(),
            'nama_berkas' => $berkas->getClientOriginalName(),
            'path' => $path,
            'baris' => $validPayload,
        ], now()->addMinutes(30));

        return [
            'token' => $token,
            'nama_berkas' => $berkas->getClientOriginalName(),
            'ringkasan' => [
                'total_baris' => count($barisHasil),
                'valid' => $baru + $perbarui,
                'baru' => $baru,
                'perbarui' => $perbarui,
                'galat' => $jumlahGalat,
            ],
            'baris' => $barisHasil,
        ];
    }

    private function normalisasiHeader(string $header): string
    {
        $norm = strtolower(trim(preg_replace('/\s+/', '_', $header) ?? ''));

        return match ($norm) {
            'kode_akun' => 'kode',
            'nama_akun' => 'nama',
            'induk', 'parent', 'kode_parent' => 'kode_induk',
            'dana_kelompok' => 'kelompok_dana',
            'arus_kas' => 'kategori_arus_kas',
            'posting', 'detail' => 'bisa_diposting',
            default => $norm,
        };
    }

    private function parseBool(string $nilai): ?bool
    {
        return match (strtolower(trim($nilai))) {
            '1', 'ya', 'yes', 'true', 'y' => true,
            '0', 'tidak', 'no', 'false', 'n', '' => false,
            default => null,
        };
    }
}
