<?php

namespace App\Services\Impor;

use App\Actions\Impor\MulaiImpor;
use App\Models\Asnaf;
use App\Models\Desa;
use App\Models\ImportJob;
use App\Models\Kecamatan;
use App\Models\Mustahik;
use App\Models\Muzakki;
use App\Services\IdentitasPribadiService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class ImporEntitasService
{
    private const ALIAS_HEADER = [
        'kode' => 'kode',
        'kode_muzakki' => 'kode',
        'kode_mustahik' => 'kode',
        'kode_pm' => 'kode',
        'npwz' => 'npwz',
        'jenis' => 'jenis',
        'tipe' => 'jenis',
        'nama' => 'nama',
        'nama_lengkap' => 'nama',
        'nama_muzakki' => 'nama',
        'nama_mustahik' => 'nama',
        'nama_penerima_manfaat' => 'nama',
        'jenis_kelamin' => 'jenis_kelamin',
        'jk' => 'jenis_kelamin',
        'kelamin' => 'jenis_kelamin',
        'nik' => 'nik',
        'no_nik' => 'nik',
        'npwp' => 'npwp',
        'telepon' => 'telepon',
        'telp' => 'telepon',
        'no_hp' => 'telepon',
        'hp' => 'telepon',
        'no_telepon' => 'telepon',
        'whatsapp' => 'telepon',
        'wa' => 'telepon',
        'email' => 'email',
        'surel' => 'email',
        'kecamatan' => 'kecamatan',
        'kec' => 'kecamatan',
        'desa' => 'desa',
        'kelurahan' => 'desa',
        'desa_kelurahan' => 'desa',
        'alamat' => 'alamat',
        'alamat_lengkap' => 'alamat',
        'alamat_domisili' => 'alamat_domisili',
        'domisili' => 'alamat_domisili',
        'alamat_domisili_saat_ini' => 'alamat_domisili',
        'alamat_usaha' => 'alamat_usaha',
        'usaha' => 'alamat_usaha',
        'penanggung_jawab' => 'penanggung_jawab',
        'ketua_lembaga' => 'penanggung_jawab',
        'nama_ketua' => 'penanggung_jawab',
        'pj' => 'penanggung_jawab',
        'pic' => 'penanggung_jawab',
        'nik_pj' => 'nik_pj',
        'nik_ketua' => 'nik_pj',
        'nik_ketua_pj' => 'nik_pj',
        'nik_penanggung_jawab' => 'nik_pj',
        'jenis_kelamin_pj' => 'jenis_kelamin_pj',
        'jk_pj' => 'jenis_kelamin_pj',
        'jenis_kelamin_ketua' => 'jenis_kelamin_pj',
        'kecamatan_pj' => 'kecamatan_pj',
        'kec_pj' => 'kecamatan_pj',
        'kecamatan_ketua' => 'kecamatan_pj',
        'desa_pj' => 'desa_pj',
        'kelurahan_pj' => 'desa_pj',
        'desa_ketua' => 'desa_pj',
        'alamat_pj' => 'alamat_pj',
        'alamat_ketua' => 'alamat_pj',
        'mata_pencaharian' => 'mata_pencaharian',
        'pekerjaan' => 'mata_pencaharian',
        'profesi' => 'mata_pencaharian',
        'asnaf' => 'asnaf',
        'kategori_asnaf' => 'asnaf',
    ];

    public function __construct(
        private readonly IdentitasPribadiService $identitas,
        private readonly MulaiImpor $mulaiImpor,
    ) {}

    /**
     * Daftar riwayat impor terbaru untuk jenis entitas tertentu beserta rincian baris galat.
     *
     * @return list<array<string, mixed>>
     */
    public function riwayatImpor(string $jenis, int $limit = 15): array
    {
        return ImportJob::query()
            ->with([
                'user:id,name',
                'rows' => fn ($q) => $q->where('status', 'galat')->limit(50),
            ])
            ->where('jenis', $jenis)
            ->latest('id')
            ->limit($limit)
            ->get()
            ->map(fn (ImportJob $j) => [
                'id' => $j->id,
                'nama_berkas' => $j->nama_berkas,
                'status' => $j->status,
                'total_baris' => $j->total_baris,
                'baris_sukses' => $j->baris_sukses,
                'baris_gagal' => $j->baris_gagal,
                'pengguna' => $j->user?->name ?? 'Sistem',
                'created_at' => $j->created_at?->format('d/m/Y H:i'),
                'baris_galat' => $j->rows->map(fn ($r) => [
                    'nomor_baris' => $r->nomor_baris,
                    'kunci' => $r->kunci,
                    'galat' => collect($r->galat ?? [])->flatten()->filter()->values()->all(),
                ])->values()->all(),
            ])
            ->all();
    }

    /**
     * Menyimpan file unggahan sementara ke staging dan menghasilkan token + pratinjau baris.
     *
     * @return array<string, mixed>
     */
    public function siapkanPratinjau(string $jenis, UploadedFile $berkas, int $userId): array
    {
        $path = $berkas->store('impor-staging');
        $absolut = Storage::disk('local')->path($path);

        $hasil = $this->bacaDanPratinjau($jenis, $absolut);
        if ($hasil['ringkasan']['total_baris'] === 0) {
            Storage::disk('local')->delete($path);
            throw ValidationException::withMessages([
                'berkas' => 'Berkas tidak memuat baris data. Pastikan baris ke-2 dan seterusnya terisi.',
            ]);
        }

        $token = (string) Str::uuid();
        Cache::put("impor_staging:{$token}", [
            'user_id' => $userId,
            'jenis' => $jenis,
            'path' => $path,
            'nama_berkas' => $berkas->getClientOriginalName(),
        ], now()->addMinutes(30));

        return [
            'token' => $token,
            'nama_berkas' => $berkas->getClientOriginalName(),
            'ringkasan' => $hasil['ringkasan'],
            'baris' => $hasil['baris_pratinjau'],
        ];
    }

    /**
     * Memvalidasi token staging dan mengeksekusi impor idempoten via MulaiImpor.
     */
    public function terapkanStaging(string $jenis, string $token, int $userId): ImportJob
    {
        $kunciCache = "impor_staging:{$token}";
        $staging = Cache::get($kunciCache);

        if (! is_array($staging) || ($staging['user_id'] ?? null) !== $userId || ($staging['jenis'] ?? null) !== $jenis) {
            throw ValidationException::withMessages([
                'token' => 'Sesi pratinjau impor tidak ditemukan atau sudah kedaluwarsa. Silakan unggah ulang berkas.',
            ]);
        }

        $path = (string) ($staging['path'] ?? '');
        if ($path === '' || ! Storage::disk('local')->exists($path)) {
            Cache::forget($kunciCache);
            throw ValidationException::withMessages([
                'token' => 'Berkas staging impor sudah tidak tersedia. Silakan unggah ulang berkas.',
            ]);
        }

        $absolut = Storage::disk('local')->path($path);
        $hasil = $this->bacaDanPratinjau($jenis, $absolut);
        if ($hasil['baris_untuk_simpan'] === []) {
            Cache::forget($kunciCache);
            throw ValidationException::withMessages([
                'token' => 'Berkas tidak memuat baris data.',
            ]);
        }

        Cache::forget($kunciCache);

        return $this->mulaiImpor->jalankan([
            'jenis' => $jenis,
            'nama_berkas' => (string) $staging['nama_berkas'],
            'path' => $path,
            'baris' => $hasil['baris_untuk_simpan'],
        ]);
    }

    /**
     * Membaca berkas Excel/CSV, memvalidasi per baris secara aman, dan menghasilkan data pratinjau + payload simpan.
     *
     * @return array{
     *   ringkasan: array{total_baris: int, valid: int, baru: int, perbarui: int, galat: int},
     *   baris_pratinjau: list<array<string, mixed>>,
     *   baris_untuk_simpan: list<array{nomor: int, kunci: string, data: array<string, mixed>}>
     * }
     */
    public function bacaDanPratinjau(string $jenis, string $pathAbsolut): array
    {
        $spreadsheet = IOFactory::load($pathAbsolut);
        $sheet = $this->pilihSheetData($spreadsheet);
        $rows = $sheet->toArray(null, true, false, false);

        if (count($rows) <= 1) {
            return [
                'ringkasan' => ['total_baris' => 0, 'valid' => 0, 'baru' => 0, 'perbarui' => 0, 'galat' => 0],
                'baris_pratinjau' => [],
                'baris_untuk_simpan' => [],
            ];
        }

        $header = array_map(fn ($h) => $this->normalisasiHeader((string) $h), $rows[0]);

        $kecamatanList = Kecamatan::query()->where('aktif', true)->get(['id', 'nama']);
        $desaList = Desa::with('kecamatan:id,nama')->where('aktif', true)->get(['id', 'kecamatan_id', 'nama']);
        $asnafList = Asnaf::query()->where('aktif', true)->get(['id', 'kode', 'nama']);

        $mapKecamatan = [];
        foreach ($kecamatanList as $kec) {
            $mapKecamatan[$this->normalisasiNamaWilayah($kec->nama)] = $kec;
        }

        $mapDesa = [];
        foreach ($desaList as $desa) {
            $mapDesa[$this->normalisasiNamaWilayah($desa->nama)][] = $desa;
        }

        $mapAsnaf = [];
        foreach ($asnafList as $a) {
            $mapAsnaf[Str::lower(trim($a->kode))] = $a;
            $mapAsnaf[Str::lower(trim($a->nama))] = $a;
        }

        $mapMataPencaharian = [];
        foreach (Mustahik::OPSI_MATA_PENCAHARIAN as $mp) {
            $mapMataPencaharian[Str::lower($mp)] = $mp;
        }

        $kodeTerlihat = [];
        $nikTerlihat = [];
        $npwzTerlihat = [];

        $barisPratinjau = [];
        $barisUntukSimpan = [];
        $jumlahBaru = 0;
        $jumlahPerbarui = 0;
        $jumlahGalat = 0;

        foreach (array_slice($rows, 1) as $idx => $rawRow) {
            $nomorBaris = $idx + 2;
            $potong = array_slice(array_pad($rawRow, count($header), null), 0, count($header));

            $dataMentah = [];
            $semuaKosong = true;
            foreach ($header as $colIdx => $kolom) {
                if ($kolom === '') {
                    continue;
                }
                $nilai = $this->nilaiSelString($potong[$colIdx]);
                if ($nilai !== null && $nilai !== '') {
                    $semuaKosong = false;
                }
                $dataMentah[$kolom] = $nilai;
            }

            if ($semuaKosong) {
                continue;
            }

            $galat = [];

            $kode = ! empty($dataMentah['kode']) ? strtoupper(trim($dataMentah['kode'])) : null;
            $nama = trim((string) ($dataMentah['nama'] ?? ''));
            $jenisRaw = Str::lower(trim((string) ($dataMentah['jenis'] ?? '')));
            $jenisEntitas = $jenisRaw === '' ? 'perorangan' : $jenisRaw;
            $telepon = ! empty($dataMentah['telepon']) ? trim($dataMentah['telepon']) : null;
            $alamat = ! empty($dataMentah['alamat']) ? trim($dataMentah['alamat']) : null;

            if ($nama === '') {
                $galat[] = 'Nama wajib diisi.';
            } elseif (mb_strlen($nama) > 160) {
                $galat[] = 'Nama maksimal 160 karakter.';
            }

            if (! in_array($jenisEntitas, ['perorangan', 'lembaga'], true)) {
                $galat[] = 'Jenis harus bernilai "perorangan" atau "lembaga".';
            }

            if ($kode !== null) {
                if (mb_strlen($kode) > 32) {
                    $galat[] = 'Kode maksimal 32 karakter.';
                } elseif (isset($kodeTerlihat[$kode])) {
                    $galat[] = "Kode \"{$kode}\" duplikat di dalam berkas.";
                }
                $kodeTerlihat[$kode] = true;
            }

            $nikMentah = trim((string) ($dataMentah['nik'] ?? ''));
            $nikBersih = null;
            if ($nikMentah !== '') {
                $nikDigit = $this->identitas->bersihkanDigit($nikMentah);
                if (strlen($nikDigit) !== 16) {
                    $galat[] = 'NIK harus terdiri dari tepat 16 digit angka.';
                } else {
                    $nikBersih = $nikDigit;
                    if (isset($nikTerlihat[$nikBersih])) {
                        $galat[] = 'NIK duplikat di dalam berkas.';
                    }
                    $nikTerlihat[$nikBersih] = true;
                }
            }

            $namaKecamatan = trim((string) ($dataMentah['kecamatan'] ?? ''));
            $namaDesa = trim((string) ($dataMentah['desa'] ?? ''));

            $kecamatanCocok = null;
            if ($namaKecamatan !== '') {
                $kunciKec = $this->normalisasiNamaWilayah($namaKecamatan);
                $kecamatanCocok = $mapKecamatan[$kunciKec] ?? null;
                if (! $kecamatanCocok) {
                    $galat[] = "Kecamatan \"{$namaKecamatan}\" tidak ditemukan pada master wilayah Kabupaten Cianjur.";
                }
            }

            $desaCocok = null;
            if ($namaDesa !== '') {
                $kunciDesa = $this->normalisasiNamaWilayah($namaDesa);
                $kandidat = $mapDesa[$kunciDesa] ?? [];
                if ($kecamatanCocok) {
                    $desaCocok = collect($kandidat)->first(fn (Desa $d) => $d->kecamatan_id === $kecamatanCocok->id);
                    if (! $desaCocok) {
                        $galat[] = "Desa \"{$namaDesa}\" tidak ditemukan di Kecamatan {$kecamatanCocok->nama}.";
                    }
                } elseif (count($kandidat) === 1) {
                    $desaCocok = $kandidat[0];
                    $kecamatanCocok = $desaCocok->kecamatan;
                } elseif (count($kandidat) > 1) {
                    $galat[] = "Nama desa \"{$namaDesa}\" terdapat di lebih dari satu kecamatan; lengkapi kolom kecamatan.";
                } else {
                    $galat[] = "Desa \"{$namaDesa}\" tidak ditemukan pada master wilayah Kabupaten Cianjur.";
                }
            }

            $dataSiap = [
                'kode' => $kode,
                'jenis' => in_array($jenisEntitas, ['perorangan', 'lembaga'], true) ? $jenisEntitas : 'perorangan',
                'nama' => $nama,
                'nik' => $nikBersih,
                'telepon' => $telepon,
                'alamat' => $alamat,
                'kecamatan' => $kecamatanCocok?->nama ?? ($namaKecamatan !== '' ? $namaKecamatan : null),
                'desa' => $desaCocok?->nama ?? ($namaDesa !== '' ? $namaDesa : null),
                '_kecamatan_id' => $kecamatanCocok?->id,
                '_desa_id' => $desaCocok?->id,
            ];

            $infoTambahan = '';
            $eksisting = null;

            if ($jenis === 'muzakki') {
                $npwz = ! empty($dataMentah['npwz']) ? trim($dataMentah['npwz']) : null;
                if ($npwz !== null) {
                    if (mb_strlen($npwz) > 32) {
                        $galat[] = 'NPWZ maksimal 32 karakter.';
                    } elseif (isset($npwzTerlihat[Str::lower($npwz)])) {
                        $galat[] = "NPWZ \"{$npwz}\" duplikat di dalam berkas.";
                    }
                    $npwzTerlihat[Str::lower($npwz)] = true;
                }

                $jkRaw = Str::upper(trim((string) ($dataMentah['jenis_kelamin'] ?? '')));
                $jk = match ($jkRaw) {
                    'L', 'LAKI-LAKI', 'LAKI LAKI', 'PRIA' => 'L',
                    'P', 'PEREMPUAN', 'WANITA' => 'P',
                    '' => null,
                    default => $jkRaw,
                };
                if ($jk !== null && ! in_array($jk, ['L', 'P'], true)) {
                    $galat[] = 'Jenis kelamin harus "L" atau "P".';
                }
                if ($dataSiap['jenis'] === 'lembaga') {
                    $jk = null;
                }

                $email = ! empty($dataMentah['email']) ? trim($dataMentah['email']) : null;
                if ($email !== null && ! filter_var($email, FILTER_VALIDATE_EMAIL)) {
                    $galat[] = "Format surel \"{$email}\" tidak valid.";
                }

                $npwp = ! empty($dataMentah['npwp']) ? trim($dataMentah['npwp']) : null;

                $dataSiap += [
                    'npwz' => $npwz,
                    'jenis_kelamin' => $jk,
                    'npwp' => $npwp,
                    'email' => $email,
                ];

                $nikHash = $nikBersih ? $this->identitas->hashPencarian($nikBersih) : null;
                $telpNorm = $this->identitas->normalisasiTelepon($telepon);

                if ($nama !== '') {
                    $eksisting = Muzakki::query()
                        ->when($kode, fn ($q) => $q->orWhere('kode', $kode))
                        ->when($npwz, fn ($q) => $q->orWhere('npwz', $npwz))
                        ->when($nikHash, fn ($q) => $q->orWhere('nik_hash', $nikHash))
                        ->when(
                            $telpNorm && ! $kode && ! $npwz && ! $nikHash,
                            fn ($q) => $q->where('telepon_norm', $telpNorm)->where('nama', 'ilike', $nama),
                        )
                        ->first();
                }

                $infoTambahan = collect([
                    $npwz ? "NPWZ: {$npwz}" : null,
                    $jk ? "JK: {$jk}" : null,
                    $email,
                ])->filter()->implode(' · ');
            } else {
                $alamatDomisili = ! empty($dataMentah['alamat_domisili']) ? trim($dataMentah['alamat_domisili']) : null;
                $alamatUsaha = ! empty($dataMentah['alamat_usaha']) ? trim($dataMentah['alamat_usaha']) : null;
                $penanggungJawab = ! empty($dataMentah['penanggung_jawab']) ? trim($dataMentah['penanggung_jawab']) : null;

                $nikPjMentah = trim((string) ($dataMentah['nik_pj'] ?? ''));
                $nikPjBersih = null;
                if ($nikPjMentah !== '') {
                    $nikPjDigit = $this->identitas->bersihkanDigit($nikPjMentah);
                    if (strlen($nikPjDigit) !== 16) {
                        $galat[] = 'NIK Ketua/Penanggung Jawab harus terdiri dari tepat 16 digit angka.';
                    } else {
                        $nikPjBersih = $nikPjDigit;
                    }
                }

                $jkPjRaw = Str::upper(trim((string) ($dataMentah['jenis_kelamin_pj'] ?? '')));
                $jkPj = match ($jkPjRaw) {
                    'L', 'LAKI-LAKI', 'LAKI LAKI', 'PRIA' => 'L',
                    'P', 'PEREMPUAN', 'WANITA' => 'P',
                    '' => null,
                    default => $jkPjRaw,
                };
                if ($jkPj !== null && ! in_array($jkPj, ['L', 'P'], true)) {
                    $galat[] = 'Jenis kelamin Ketua/Penanggung Jawab harus "L" atau "P".';
                }

                $namaKecPj = trim((string) ($dataMentah['kecamatan_pj'] ?? ''));
                $namaDesaPj = trim((string) ($dataMentah['desa_pj'] ?? ''));
                $kecPjCocok = null;
                if ($namaKecPj !== '') {
                    $kecPjCocok = $mapKecamatan[$this->normalisasiNamaWilayah($namaKecPj)] ?? null;
                    if (! $kecPjCocok) {
                        $galat[] = "Kecamatan PJ \"{$namaKecPj}\" tidak ditemukan pada master wilayah Kabupaten Cianjur.";
                    }
                }
                $desaPjCocok = null;
                if ($namaDesaPj !== '') {
                    $kandidatPj = $mapDesa[$this->normalisasiNamaWilayah($namaDesaPj)] ?? [];
                    if ($kecPjCocok) {
                        $desaPjCocok = collect($kandidatPj)->first(fn (Desa $d) => $d->kecamatan_id === $kecPjCocok->id);
                        if (! $desaPjCocok) {
                            $galat[] = "Desa PJ \"{$namaDesaPj}\" tidak ditemukan di Kecamatan {$kecPjCocok->nama}.";
                        }
                    } elseif (count($kandidatPj) === 1) {
                        $desaPjCocok = $kandidatPj[0];
                        $kecPjCocok = $desaPjCocok->kecamatan;
                    } elseif (count($kandidatPj) > 1) {
                        $galat[] = "Nama desa PJ \"{$namaDesaPj}\" terdapat di lebih dari satu kecamatan; lengkapi kolom kecamatan_pj.";
                    } else {
                        $galat[] = "Desa PJ \"{$namaDesaPj}\" tidak ditemukan pada master wilayah Kabupaten Cianjur.";
                    }
                }
                $alamatPj = ! empty($dataMentah['alamat_pj']) ? trim($dataMentah['alamat_pj']) : null;

                $mpRaw = trim((string) ($dataMentah['mata_pencaharian'] ?? ''));
                $mpFinal = null;
                $mpLainnya = null;
                if ($mpRaw !== '') {
                    $mpCocok = $mapMataPencaharian[Str::lower($mpRaw)] ?? null;
                    if ($mpCocok !== null) {
                        $mpFinal = $mpCocok;
                    } else {
                        $mpFinal = 'Lainnya';
                        $mpLainnya = mb_substr($mpRaw, 0, 120);
                    }
                }

                $asnafMentah = trim((string) ($dataMentah['asnaf'] ?? ''));
                $asnafIds = [];
                $asnafLabels = [];
                if ($asnafMentah !== '') {
                    $tokens = array_values(array_filter(array_map('trim', preg_split('/[,;]+/', $asnafMentah) ?: [])));
                    foreach ($tokens as $token) {
                        $cocok = $mapAsnaf[Str::lower($token)] ?? null;
                        if (! $cocok) {
                            $galat[] = "Asnaf \"{$token}\" tidak ditemukan pada master data.";
                        } else {
                            $asnafIds[] = $cocok->id;
                            $asnafLabels[] = $cocok->nama;
                        }
                    }
                    $asnafIds = array_values(array_unique($asnafIds));
                    $asnafLabels = array_values(array_unique($asnafLabels));
                }

                $dataSiap += [
                    'alamat_domisili' => $alamatDomisili,
                    'alamat_usaha' => $alamatUsaha,
                    'penanggung_jawab' => $penanggungJawab,
                    'nik_pj' => $nikPjBersih,
                    'jenis_kelamin_pj' => $jkPj,
                    'alamat_pj' => $alamatPj,
                    '_kecamatan_pj_id' => $kecPjCocok?->id,
                    '_desa_pj_id' => $desaPjCocok?->id,
                    'kecamatan_pj' => $kecPjCocok?->nama ?? ($namaKecPj !== '' ? $namaKecPj : null),
                    'desa_pj' => $desaPjCocok?->nama ?? ($namaDesaPj !== '' ? $namaDesaPj : null),
                    'mata_pencaharian' => $mpFinal,
                    'mata_pencaharian_lainnya' => $mpLainnya,
                    'asnaf' => $asnafMentah !== '' ? $asnafMentah : null,
                    '_asnaf_ids' => $asnafIds,
                ];

                $nikHash = $nikBersih ? $this->identitas->hashPencarian($nikBersih) : null;
                $telpNorm = $this->identitas->normalisasiTelepon($telepon);

                if ($nama !== '') {
                    $eksisting = Mustahik::query()
                        ->when($kode, fn ($q) => $q->orWhere('kode', $kode))
                        ->when($nikHash, fn ($q) => $q->orWhere('nik_hash', $nikHash))
                        ->when(
                            $telpNorm && ! $kode && ! $nikHash,
                            fn ($q) => $q->where('telepon_norm', $telpNorm)->where('nama', 'ilike', $nama),
                        )
                        ->first();
                }

                $infoTambahan = collect([
                    $asnafLabels ? 'Asnaf: '.implode(', ', $asnafLabels) : null,
                    $mpFinal ? ($mpLainnya ? "{$mpFinal} ({$mpLainnya})" : $mpFinal) : null,
                ])->filter()->implode(' · ');
            }

            if ($galat !== []) {
                $statusAksi = 'galat';
                $jumlahGalat++;
                $dataSiap['_galat_pra'] = ['baris' => $galat];
            } elseif ($eksisting) {
                $statusAksi = 'perbarui';
                $jumlahPerbarui++;
            } else {
                $statusAksi = 'baru';
                $jumlahBaru++;
            }

            $wilayahTampil = trim(
                ($desaCocok?->nama ? "Desa {$desaCocok->nama}" : ($namaDesa !== '' ? $namaDesa : ''))
                .($kecamatanCocok?->nama ? ", Kec. {$kecamatanCocok->nama}" : ($namaKecamatan !== '' ? ", Kec. {$namaKecamatan}" : '')),
                ', ',
            );

            $barisPratinjau[] = [
                'baris_ke' => $nomorBaris,
                'kode' => $kode ?? ($eksisting?->kode ?? 'Otomatis'),
                'nama' => $nama !== '' ? $nama : '-',
                'jenis' => $dataSiap['jenis'],
                'nik_masked' => $nikBersih ? $this->identitas->maskNik($nikBersih) : null,
                'telepon' => $telepon,
                'wilayah' => $wilayahTampil !== '' ? $wilayahTampil : '-',
                'info_tambahan' => $infoTambahan !== '' ? $infoTambahan : '-',
                'aksi' => $statusAksi,
                'galat' => $galat,
            ];

            $kunci = $this->buatKunciBaris($jenis, $dataSiap, $nomorBaris);
            $barisUntukSimpan[] = [
                'nomor' => $nomorBaris,
                'kunci' => mb_substr($kunci, 0, 128),
                'data' => $dataSiap,
            ];
        }

        return [
            'ringkasan' => [
                'total_baris' => count($barisPratinjau),
                'valid' => $jumlahBaru + $jumlahPerbarui,
                'baru' => $jumlahBaru,
                'perbarui' => $jumlahPerbarui,
                'galat' => $jumlahGalat,
            ],
            'baris_pratinjau' => $barisPratinjau,
            'baris_untuk_simpan' => $barisUntukSimpan,
        ];
    }

    private function pilihSheetData(Spreadsheet $spreadsheet): Worksheet
    {
        foreach ($spreadsheet->getAllSheets() as $sheet) {
            $barisPertama = $sheet->rangeToArray('A1:Z1', null, true, false, false)[0] ?? [];
            $headers = array_map(fn ($h) => $this->normalisasiHeader((string) $h), $barisPertama);
            if (in_array('nama', $headers, true)) {
                return $sheet;
            }
        }

        return $spreadsheet->getSheet(0);
    }

    private function normalisasiHeader(string $header): string
    {
        $bersih = Str::lower(trim($header));
        $bersih = preg_replace('/[\s\-]+/', '_', $bersih) ?? $bersih;
        $bersih = preg_replace('/[^a-z0-9_]/', '', $bersih) ?? $bersih;

        return self::ALIAS_HEADER[$bersih] ?? $bersih;
    }

    private function nilaiSelString(mixed $nilai): ?string
    {
        if ($nilai === null) {
            return null;
        }

        if (is_int($nilai)) {
            return (string) $nilai;
        }

        if (is_float($nilai)) {
            $teks = fmod($nilai, 1.0) === 0.0 ? sprintf('%.0f', $nilai) : (string) $nilai;

            return trim($teks);
        }

        $teks = trim((string) $nilai);
        $teks = ltrim($teks, "'");

        return $teks === '' ? null : $teks;
    }

    private function normalisasiNamaWilayah(string $nama): string
    {
        $teks = Str::lower(trim($nama));
        $teks = preg_replace('/^(desa|kelurahan|kel\.|kecamatan|kec\.)\s+/i', '', $teks) ?? $teks;

        return preg_replace('/\s+/', ' ', trim($teks)) ?? '';
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function buatKunciBaris(string $jenis, array $data, int $nomorBaris): string
    {
        $kunciUtama = $data['kode']
            ?? ($jenis === 'muzakki' ? ($data['npwz'] ?? null) : null)
            ?? $data['nik']
            ?? ($data['telepon'] ? $data['telepon'].'|'.($data['nama'] ?? $nomorBaris) : null)
            ?? ('row-'.$nomorBaris.'|'.($data['nama'] ?? ''));

        return (string) $kunciUtama;
    }
}
