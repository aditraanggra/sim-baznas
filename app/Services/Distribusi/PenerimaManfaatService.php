<?php

namespace App\Services\Distribusi;

use App\Actions\Distribusi\SimpanPemohon;
use App\Models\AuditLog;
use App\Models\Desa;
use App\Models\Kecamatan;
use App\Models\Mustahik;
use App\Models\Pemohon;
use App\Models\Penyaluran;
use App\Models\Permohonan;
use App\Models\PermohonanPenerimaManfaat;
use App\Models\User;
use App\Services\IdentitasPribadiService;
use App\Services\PenomoranService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use PhpOffice\PhpSpreadsheet\IOFactory;

class PenerimaManfaatService
{
    public function __construct(
        private readonly IdentitasPribadiService $identitas,
        private readonly PenomoranService $penomoran,
    ) {}

    /**
     * Mengambil riwayat bantuan penerima manfaat berdasarkan ID master atau NIK.
     *
     * @return array{ditemukan: bool, penerima: ?array<string, mixed>, jumlah_riwayat: int, total_nominal: int, riwayat: list<array<string, mixed>>}
     */
    public function riwayatBantuan(?int $mustahikId = null, ?string $nik = null): array
    {
        $mustahik = null;
        if ($mustahikId) {
            $mustahik = Mustahik::with(['desa:id,nama', 'kecamatan:id,nama'])->find($mustahikId);
        } elseif ($nik !== null && trim($nik) !== '') {
            $hash = $this->identitas->hashPencarian($nik);
            if ($hash !== null) {
                $mustahik = Mustahik::with(['desa:id,nama', 'kecamatan:id,nama'])->where('nik_hash', $hash)->first();
            }
        }

        if (! $mustahik) {
            return [
                'ditemukan' => false,
                'penerima' => null,
                'jumlah_riwayat' => 0,
                'total_nominal' => 0,
                'riwayat' => [],
            ];
        }

        $riwayat = collect();

        $dariPermohonan = Permohonan::query()
            ->with(['program:id,nama', 'kegiatan:id,nama', 'sumberDana:id,nama'])
            ->where(function ($q) use ($mustahik): void {
                $q->where('mustahik_id', $mustahik->id)
                    ->orWhereHas('penerimaManfaat', fn ($pm) => $pm->where('mustahik_id', $mustahik->id));
            })
            ->where('status_kode', '!=', 'ditolak')
            ->orderByDesc('tanggal')
            ->orderByDesc('id')
            ->limit(25)
            ->get();

        foreach ($dariPermohonan as $p) {
            $nominal = (int) ($p->nominal_realisasi ?? $p->nominal_disetujui ?? $p->nominal_diajukan ?? 0);
            $tanggalTampil = $p->tanggal_realisasi?->format('d/m/Y') ?? $p->tanggal?->format('d/m/Y');
            $riwayat->push([
                'id' => $p->id,
                'sumber' => 'permohonan',
                'nomor' => $p->nomor,
                'tanggal' => $tanggalTampil,
                'tanggal_urut' => ($p->tanggal_realisasi ?? $p->tanggal)?->format('Y-m-d') ?? '',
                'program' => $p->program?->nama ?? '-',
                'kegiatan' => $p->kegiatan?->nama,
                'sumber_dana' => $p->sumberDana?->nama ?? '-',
                'nominal' => $nominal,
                'status_kode' => $p->status_kode,
                'status_label' => Permohonan::labelStatusUntuk($p->status_kode),
                'url' => "/distribusi/permohonan/{$p->id}",
            ]);
        }

        $penyaluranLegacy = Penyaluran::query()
            ->with(['program:id,nama', 'items.sumberDana:id,nama'])
            ->where('mustahik_id', $mustahik->id)
            ->whereNull('permohonan_id')
            ->where('status', '!=', 'batal')
            ->orderByDesc('tanggal')
            ->orderByDesc('id')
            ->limit(15)
            ->get();

        foreach ($penyaluranLegacy as $py) {
            $riwayat->push([
                'id' => $py->id,
                'sumber' => 'penyaluran',
                'nomor' => $py->nomor ?? '(Draf)',
                'tanggal' => $py->tanggal?->format('d/m/Y'),
                'tanggal_urut' => $py->tanggal?->format('Y-m-d') ?? '',
                'program' => $py->program?->nama ?? '-',
                'kegiatan' => null,
                'sumber_dana' => $py->items->map(fn ($i) => $i->sumberDana?->nama)->filter()->unique()->implode(', ') ?: '-',
                'nominal' => $py->totalRupiah(),
                'status_kode' => $py->status,
                'status_label' => ucfirst($py->status),
                'url' => null,
            ]);
        }

        $riwayatSorted = $riwayat->sortByDesc('tanggal_urut')->values();
        $totalNominal = (int) $riwayatSorted->filter(fn ($r) => in_array($r['status_kode'], ['dicairkan', 'diterima_mustahik'], true))->sum('nominal');

        return [
            'ditemukan' => true,
            'penerima' => [
                'id' => $mustahik->id,
                'kode' => $mustahik->kode,
                'nama' => $mustahik->nama,
                'nik_masked' => $mustahik->nik_masked,
                'alamat' => $mustahik->alamat,
                'desa' => $mustahik->desa?->nama,
                'kecamatan' => $mustahik->kecamatan?->nama,
            ],
            'jumlah_riwayat' => $riwayatSorted->count(),
            'total_nominal' => $totalNominal,
            'riwayat' => $riwayatSorted->all(),
        ];
    }

    /**
     * Membaca file Excel daftar penerima manfaat dan memeriksa riwayat bantuan tiap baris.
     *
     * @return array{baris: list<array<string, mixed>>, ringkasan: array{total_baris: int, valid: int, bermasalah: int, pernah_dibantu: int}}
     */
    public function parseExcel(UploadedFile $file): array
    {
        $spreadsheet = IOFactory::load($file->getRealPath());
        $rows = $spreadsheet->getActiveSheet()->toArray(null, true, true, false);

        if (count($rows) <= 1) {
            return [
                'baris' => [],
                'ringkasan' => ['total_baris' => 0, 'valid' => 0, 'bermasalah' => 0, 'pernah_dibantu' => 0],
            ];
        }

        $kecamatanList = Kecamatan::query()->where('aktif', true)->get(['id', 'nama']);
        $desaList = Desa::with('kecamatan:id,nama')->where('aktif', true)->get(['id', 'kecamatan_id', 'nama']);

        $mapKecamatan = [];
        foreach ($kecamatanList as $kec) {
            $mapKecamatan[$this->normalisasiNamaWilayah($kec->nama)] = $kec;
        }

        $mapDesa = [];
        foreach ($desaList as $desa) {
            $kunciDesa = $this->normalisasiNamaWilayah($desa->nama);
            $mapDesa[$kunciDesa][] = $desa;
        }

        $headerMentah = array_map(
            fn ($h) => trim((string) (preg_replace('/[^a-z0-9]+/', '_', Str::lower(trim((string) $h))) ?? ''), '_'),
            $rows[0],
        );
        $petaKolom = [];
        foreach ($headerMentah as $idxKol => $namaKol) {
            if ($namaKol !== '') {
                $petaKolom[$namaKol] = $idxKol;
            }
        }
        $idxNama = $petaKolom['nama'] ?? 0;
        $idxNik = $petaKolom['nik'] ?? 1;
        $idxAlamat = $petaKolom['alamat'] ?? 2;
        $idxDesa = $petaKolom['desa'] ?? ($petaKolom['kelurahan'] ?? 3);
        $idxKecamatan = $petaKolom['kecamatan'] ?? 4;
        $idxAlamatDomisili = $petaKolom['alamat_domisili'] ?? ($petaKolom['domisili'] ?? 5);
        $idxAlamatUsaha = $petaKolom['alamat_usaha'] ?? ($petaKolom['usaha'] ?? 6);

        $barisHasil = [];
        $nikTerlihat = [];
        $jumlahValid = 0;
        $jumlahBermasalah = 0;
        $jumlahPernahDibantu = 0;

        foreach (array_slice($rows, 1) as $idx => $kolom) {
            $nama = trim((string) ($kolom[$idxNama] ?? ''));
            $nikMentah = trim((string) ($kolom[$idxNik] ?? ''));
            $alamat = trim((string) ($kolom[$idxAlamat] ?? ''));
            $namaDesa = trim((string) ($kolom[$idxDesa] ?? ''));
            $namaKecamatan = trim((string) ($kolom[$idxKecamatan] ?? ''));
            $alamatDomisili = trim((string) ($kolom[$idxAlamatDomisili] ?? ''));
            $alamatUsaha = trim((string) ($kolom[$idxAlamatUsaha] ?? ''));

            if ($nama === '' && $nikMentah === '' && $alamat === '' && $namaDesa === '' && $namaKecamatan === '' && $alamatDomisili === '' && $alamatUsaha === '') {
                continue;
            }

            $galat = [];
            if ($nama === '') {
                $galat[] = 'Nama wajib diisi';
            }

            $nikBersih = $this->identitas->bersihkanDigit($nikMentah);
            if ($nikMentah !== '' && strlen($nikBersih) !== 16) {
                $galat[] = 'NIK harus 16 digit';
            }

            if ($nikBersih !== '' && strlen($nikBersih) === 16) {
                if (isset($nikTerlihat[$nikBersih])) {
                    $galat[] = 'NIK duplikat di dalam file';
                }
                $nikTerlihat[$nikBersih] = true;
            }

            $kecamatanCocok = null;
            if ($namaKecamatan !== '') {
                $kunciKec = $this->normalisasiNamaWilayah($namaKecamatan);
                $kecamatanCocok = $mapKecamatan[$kunciKec] ?? null;
                if (! $kecamatanCocok) {
                    $galat[] = "Kecamatan \"{$namaKecamatan}\" tidak ditemukan";
                }
            }

            $desaCocok = null;
            if ($namaDesa !== '') {
                $kunciDesa = $this->normalisasiNamaWilayah($namaDesa);
                $kandidat = $mapDesa[$kunciDesa] ?? [];
                if ($kecamatanCocok) {
                    $desaCocok = collect($kandidat)->first(fn (Desa $d) => $d->kecamatan_id === $kecamatanCocok->id);
                } elseif (count($kandidat) === 1) {
                    $desaCocok = $kandidat[0];
                    $kecamatanCocok = $desaCocok->kecamatan;
                } elseif (count($kandidat) > 1) {
                    $desaCocok = $kandidat[0];
                    $kecamatanCocok = $desaCocok->kecamatan;
                }

                if (! $desaCocok) {
                    $galat[] = "Desa \"{$namaDesa}\" tidak cocok di master wilayah";
                }
            }

            $infoRiwayat = $nikBersih !== '' && strlen($nikBersih) === 16
                ? $this->riwayatBantuan(null, $nikBersih)
                : ['ditemukan' => false, 'penerima' => null, 'jumlah_riwayat' => 0, 'total_nominal' => 0, 'riwayat' => []];

            if ($infoRiwayat['jumlah_riwayat'] > 0) {
                $jumlahPernahDibantu++;
            }

            $valid = empty($galat);
            if ($valid) {
                $jumlahValid++;
            } else {
                $jumlahBermasalah++;
            }

            $barisHasil[] = [
                'baris_ke' => $idx + 2,
                'mustahik_id' => $infoRiwayat['penerima']['id'] ?? null,
                'nama' => $nama,
                'nik' => $nikBersih,
                'nik_masked' => $nikBersih !== '' ? $this->identitas->maskNik($nikBersih) : null,
                'alamat' => $alamat,
                'alamat_domisili' => $alamatDomisili,
                'alamat_usaha' => $alamatUsaha,
                'desa_id' => $desaCocok?->id,
                'desa_nama' => $desaCocok?->nama ?? $namaDesa,
                'kecamatan_id' => $kecamatanCocok?->id,
                'kecamatan_nama' => $kecamatanCocok?->nama ?? $namaKecamatan,
                'valid' => $valid,
                'galat' => $galat,
                'jumlah_riwayat' => $infoRiwayat['jumlah_riwayat'],
                'total_bantuan_sebelumnya' => $infoRiwayat['total_nominal'],
                'riwayat' => $infoRiwayat['riwayat'],
            ];
        }

        return [
            'baris' => $barisHasil,
            'ringkasan' => [
                'total_baris' => count($barisHasil),
                'valid' => $jumlahValid,
                'bermasalah' => $jumlahBermasalah,
                'pernah_dibantu' => $jumlahPernahDibantu,
            ],
        ];
    }

    /**
     * Sinkronkan satu entri penerima manfaat ke master `mustahik` berdasarkan mustahik_id atau nik_hash.
     *
     * @param  array<string, mixed>  $data
     */
    public function sinkronkanKeMaster(array $data): Mustahik
    {
        $mustahikId = ! empty($data['mustahik_id']) ? (int) $data['mustahik_id'] : null;
        $nikBersih = $this->identitas->bersihkanDigit($data['nik'] ?? null);
        $nikHash = strlen($nikBersih) === 16 ? $this->identitas->hashPencarian($nikBersih) : null;

        $mustahik = null;
        if ($mustahikId) {
            $mustahik = Mustahik::find($mustahikId);
        }
        if (! $mustahik && $nikHash !== null) {
            $mustahik = Mustahik::where('nik_hash', $nikHash)->first();
        }

        $desaId = ! empty($data['desa_id']) ? (int) $data['desa_id'] : null;
        $kecamatanId = ! empty($data['kecamatan_id']) ? (int) $data['kecamatan_id'] : null;
        if ($desaId && ! $kecamatanId) {
            $kecamatanId = Desa::find($desaId)?->kecamatan_id;
        }

        $desaPjId = ! empty($data['desa_pj_id']) ? (int) $data['desa_pj_id'] : null;
        $kecamatanPjId = ! empty($data['kecamatan_pj_id']) ? (int) $data['kecamatan_pj_id'] : null;
        if ($desaPjId && ! $kecamatanPjId) {
            $kecamatanPjId = Desa::find($desaPjId)?->kecamatan_id;
        }

        $jenis = ($data['jenis'] ?? 'perorangan') === 'lembaga' ? 'lembaga' : 'perorangan';
        $nama = trim((string) ($data['nama'] ?? ''));
        $alamat = isset($data['alamat']) && trim((string) $data['alamat']) !== '' ? trim((string) $data['alamat']) : null;
        $alamatDomisili = isset($data['alamat_domisili']) && trim((string) $data['alamat_domisili']) !== '' ? trim((string) $data['alamat_domisili']) : null;
        $alamatUsaha = isset($data['alamat_usaha']) && trim((string) $data['alamat_usaha']) !== '' ? trim((string) $data['alamat_usaha']) : null;
        $penanggungJawab = isset($data['penanggung_jawab']) && trim((string) $data['penanggung_jawab']) !== '' ? trim((string) $data['penanggung_jawab']) : null;
        $nikPjBersih = $this->identitas->bersihkanDigit($data['nik_pj'] ?? null);
        $jenisKelaminPj = isset($data['jenis_kelamin_pj']) && in_array($data['jenis_kelamin_pj'], ['L', 'P'], true) ? $data['jenis_kelamin_pj'] : null;
        $alamatPj = isset($data['alamat_pj']) && trim((string) $data['alamat_pj']) !== '' ? trim((string) $data['alamat_pj']) : null;

        if ($mustahik) {
            $perubahan = [];
            $telepon = isset($data['telepon']) && trim((string) $data['telepon']) !== '' ? trim((string) $data['telepon']) : null;
            if (! $mustahik->telepon && $telepon) {
                $perubahan['telepon'] = $telepon;
                $perubahan['telepon_norm'] = $this->identitas->normalisasiTelepon($telepon);
            }
            if (! $mustahik->alamat && $alamat) {
                $perubahan['alamat'] = $alamat;
            }
            if ($alamatDomisili !== null) {
                $perubahan['alamat_domisili'] = $alamatDomisili;
            }
            if ($alamatUsaha !== null) {
                $perubahan['alamat_usaha'] = $alamatUsaha;
            }
            if (! $mustahik->desa_id && $desaId) {
                $perubahan['desa_id'] = $desaId;
            }
            if (! $mustahik->kecamatan_id && $kecamatanId) {
                $perubahan['kecamatan_id'] = $kecamatanId;
            }
            if ($jenis === 'lembaga') {
                if (! $mustahik->penanggung_jawab && $penanggungJawab) {
                    $perubahan['penanggung_jawab'] = $penanggungJawab;
                }
                if (! $mustahik->nik_pj_encrypted && strlen($nikPjBersih) === 16) {
                    $perubahan['nik_pj_encrypted'] = $this->identitas->enkripsi($nikPjBersih);
                    $perubahan['nik_pj_hash'] = $this->identitas->hashPencarian($nikPjBersih);
                    $perubahan['nik_pj_masked'] = $this->identitas->maskNik($nikPjBersih);
                }
                if (! $mustahik->jenis_kelamin_pj && $jenisKelaminPj) {
                    $perubahan['jenis_kelamin_pj'] = $jenisKelaminPj;
                }
                if (! $mustahik->alamat_pj && $alamatPj) {
                    $perubahan['alamat_pj'] = $alamatPj;
                }
                if (! $mustahik->kecamatan_pj_id && $kecamatanPjId) {
                    $perubahan['kecamatan_pj_id'] = $kecamatanPjId;
                }
                if (! $mustahik->desa_pj_id && $desaPjId) {
                    $perubahan['desa_pj_id'] = $desaPjId;
                }
            }
            if ($perubahan !== []) {
                $mustahik->fill($perubahan)->save();
            }

            return $mustahik;
        }

        return DB::transaction(function () use (
            $jenis,
            $nama,
            $nikBersih,
            $nikHash,
            $alamat,
            $alamatDomisili,
            $alamatUsaha,
            $desaId,
            $kecamatanId,
            $penanggungJawab,
            $nikPjBersih,
            $jenisKelaminPj,
            $alamatPj,
            $kecamatanPjId,
            $desaPjId,
            $data,
        ): Mustahik {
            $mustahikBaru = Mustahik::create([
                'kode' => $this->penomoran->berikutnya('mustahik'),
                'jenis' => $jenis,
                'nama' => $nama,
                'nik_encrypted' => $nikBersih !== '' ? $this->identitas->enkripsi($nikBersih) : null,
                'nik_hash' => $nikHash,
                'nik_masked' => $nikBersih !== '' ? $this->identitas->maskNik($nikBersih) : null,
                'telepon' => $data['telepon'] ?? null,
                'telepon_norm' => $this->identitas->normalisasiTelepon($data['telepon'] ?? null),
                'alamat' => $alamat,
                'alamat_domisili' => $alamatDomisili,
                'alamat_usaha' => $alamatUsaha,
                'desa_id' => $desaId,
                'kecamatan_id' => $kecamatanId,
                'penanggung_jawab' => $jenis === 'lembaga' ? $penanggungJawab : null,
                'nik_pj_encrypted' => $jenis === 'lembaga' && strlen($nikPjBersih) === 16 ? $this->identitas->enkripsi($nikPjBersih) : null,
                'nik_pj_hash' => $jenis === 'lembaga' && strlen($nikPjBersih) === 16 ? $this->identitas->hashPencarian($nikPjBersih) : null,
                'nik_pj_masked' => $jenis === 'lembaga' && strlen($nikPjBersih) === 16 ? $this->identitas->maskNik($nikPjBersih) : null,
                'jenis_kelamin_pj' => $jenis === 'lembaga' ? $jenisKelaminPj : null,
                'alamat_pj' => $jenis === 'lembaga' ? $alamatPj : null,
                'kecamatan_pj_id' => $jenis === 'lembaga' ? $kecamatanPjId : null,
                'desa_pj_id' => $jenis === 'lembaga' ? $desaPjId : null,
                'status_verifikasi' => 'menunggu',
                'aktif' => true,
                'created_by' => Auth::id(),
            ]);

            AuditLog::create([
                'user_id' => Auth::id(),
                'aksi' => 'sinkron_otomatis_permohonan',
                'entitas_tipe' => Mustahik::class,
                'entitas_id' => $mustahikBaru->id,
                'nilai_lama' => null,
                'nilai_baru' => $mustahikBaru->only(['kode', 'nama', 'nik_masked', 'desa_id', 'kecamatan_id']),
                'keterangan' => 'Dibuat otomatis saat input penerima manfaat permohonan.',
            ]);

            return $mustahikBaru;
        });
    }

    /**
     * Memperbarui daftar penerima manfaat pada permohonan dari baris data satuan atau Excel.
     *
     * @param  list<array<string, mixed>>  $daftarInput
     * @return list<PermohonanPenerimaManfaat>
     */
    public function simpanDaftarUntukPermohonan(Permohonan $permohonan, array $daftarInput): array
    {
        PermohonanPenerimaManfaat::where('permohonan_id', $permohonan->id)->delete();

        $hasil = [];
        $urutan = 1;
        $terlihat = [];

        foreach ($daftarInput as $item) {
            $master = $this->sinkronkanKeMaster($item);
            if (isset($terlihat[$master->id])) {
                continue;
            }
            $terlihat[$master->id] = true;

            $hasil[] = PermohonanPenerimaManfaat::create([
                'permohonan_id' => $permohonan->id,
                'mustahik_id' => $master->id,
                'jenis' => $master->jenis,
                'nama' => trim((string) ($item['nama'] ?? $master->nama)),
                'nik_masked' => $master->nik_masked,
                'alamat' => $item['alamat'] ?? $master->alamat,
                'alamat_domisili' => ($item['alamat_domisili'] ?? null) ?: $master->alamat_domisili,
                'alamat_usaha' => ($item['alamat_usaha'] ?? null) ?: $master->alamat_usaha,
                'desa_id' => ! empty($item['desa_id']) ? (int) $item['desa_id'] : $master->desa_id,
                'kecamatan_id' => ! empty($item['kecamatan_id']) ? (int) $item['kecamatan_id'] : $master->kecamatan_id,
                'urutan' => $urutan++,
            ]);
        }

        return $hasil;
    }

    private function normalisasiNamaWilayah(string $nama): string
    {
        $teks = Str::lower(trim($nama));
        $teks = preg_replace('/^(desa|kelurahan|kel\.|kecamatan|kec\.)\s+/i', '', $teks) ?? $teks;

        return preg_replace('/\s+/', ' ', trim($teks)) ?? '';
    }

    /**
     * Membersihkan string kosong pada input permohonan agar validasi nullable konsisten.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    public function normalisasiInputPermohonan(array $data): array
    {
        if (isset($data['no_agenda']) && is_string($data['no_agenda'])) {
            $data['no_agenda'] = trim($data['no_agenda']);
        }

        foreach ([
            'pemohon_nama', 'pemohon_telepon', 'pemohon_hubungan', 'pemohon_alamat',
            'pemohon_penanggung_jawab', 'pemohon_nik_pj', 'pemohon_jenis_kelamin_pj', 'pemohon_alamat_pj',
            'rekomendasi', 'perihal', 'uraian', 'mata_pencaharian', 'mata_pencaharian_lainnya',
        ] as $kolom) {
            if (array_key_exists($kolom, $data) && is_string($data[$kolom]) && trim($data[$kolom]) === '') {
                $data[$kolom] = null;
            }
        }

        if (! empty($data['penerima_manfaat']) && is_array($data['penerima_manfaat'])) {
            foreach ($data['penerima_manfaat'] as $idx => $item) {
                if (! is_array($item)) {
                    continue;
                }
                foreach ([
                    'nama', 'nik', 'telepon', 'alamat', 'alamat_domisili', 'alamat_usaha',
                    'penanggung_jawab', 'nik_pj', 'jenis_kelamin_pj', 'alamat_pj',
                ] as $k) {
                    if (array_key_exists($k, $item) && is_string($item[$k]) && trim($item[$k]) === '') {
                        $data['penerima_manfaat'][$idx][$k] = null;
                    }
                }
            }
        }

        return $data;
    }

    /**
     * Mengumpulkan daftar penerima manfaat dari array input atau mustahik_id tunggal.
     *
     * @param  array<string, mixed>  $tervalidasi
     * @return list<array<string, mixed>>
     */
    public function kumpulkanInputPenerimaManfaat(array $tervalidasi): array
    {
        if (! empty($tervalidasi['penerima_manfaat'])) {
            $hasil = [];
            foreach ($tervalidasi['penerima_manfaat'] as $item) {
                $id = ! empty($item['mustahik_id']) ? (int) $item['mustahik_id'] : null;
                $nama = trim((string) ($item['nama'] ?? ''));
                if (! $id && $nama === '') {
                    continue;
                }
                $masterAda = $id ? Mustahik::find($id) : null;
                if ($masterAda && $nama === '') {
                    $nama = $masterAda->nama;
                }
                $jenisItem = ! empty($item['jenis'])
                    ? (string) $item['jenis']
                    : ($masterAda?->jenis ?: (($tervalidasi['jenis_pemohon'] ?? 'perorangan') === 'lembaga' ? 'lembaga' : 'perorangan'));

                $hasil[] = [
                    'mustahik_id' => $id,
                    'jenis' => $jenisItem === 'lembaga' ? 'lembaga' : 'perorangan',
                    'nama' => $nama,
                    'nik' => $item['nik'] ?? null,
                    'telepon' => $item['telepon'] ?? null,
                    'alamat' => $item['alamat'] ?? null,
                    'alamat_domisili' => $item['alamat_domisili'] ?? null,
                    'alamat_usaha' => $item['alamat_usaha'] ?? null,
                    'desa_id' => $item['desa_id'] ?? null,
                    'kecamatan_id' => $item['kecamatan_id'] ?? null,
                    'penanggung_jawab' => $item['penanggung_jawab'] ?? null,
                    'nik_pj' => $item['nik_pj'] ?? null,
                    'jenis_kelamin_pj' => $item['jenis_kelamin_pj'] ?? null,
                    'alamat_pj' => $item['alamat_pj'] ?? null,
                    'kecamatan_pj_id' => $item['kecamatan_pj_id'] ?? null,
                    'desa_pj_id' => $item['desa_pj_id'] ?? null,
                ];
            }

            return $hasil;
        }

        if (! empty($tervalidasi['mustahik_id'])) {
            $m = Mustahik::findOrFail($tervalidasi['mustahik_id']);

            return [[
                'mustahik_id' => $m->id,
                'jenis' => $m->jenis ?: 'perorangan',
                'nama' => $m->nama,
                'nik' => null,
                'alamat' => $m->alamat,
                'alamat_domisili' => $m->alamat_domisili,
                'alamat_usaha' => $m->alamat_usaha,
                'desa_id' => $m->desa_id,
                'kecamatan_id' => $m->kecamatan_id,
            ]];
        }

        return [];
    }

    /**
     * Memvalidasi & menyelaraskan entitas Pemohon (terdaftar, baru, atau Kegiatan BAZNAS) sebelum simpan permohonan.
     *
     * @param  array<string, mixed>  $tervalidasi
     * @return array<string, mixed>
     */
    public function selesaikanDataPemohon(array $tervalidasi, ?Mustahik $mustahikUtama, int $jumlahPm): array
    {
        $jenisPemohon = $tervalidasi['jenis_pemohon'] ?? 'perorangan';
        $pemohonNama = trim((string) ($tervalidasi['pemohon_nama'] ?? ''));
        $pemohonTelepon = trim((string) ($tervalidasi['pemohon_telepon'] ?? ''));
        $pemohonHubungan = trim((string) ($tervalidasi['pemohon_hubungan'] ?? ''));
        $pemohonAlamat = trim((string) ($tervalidasi['pemohon_alamat'] ?? ''));
        $pemohonDesaId = ! empty($tervalidasi['pemohon_desa_id']) ? (int) $tervalidasi['pemohon_desa_id'] : null;
        $pemohonKecamatanId = ! empty($tervalidasi['pemohon_kecamatan_id']) ? (int) $tervalidasi['pemohon_kecamatan_id'] : null;
        if ($pemohonDesaId && ! $pemohonKecamatanId) {
            $pemohonKecamatanId = Desa::find($pemohonDesaId)?->kecamatan_id;
        }

        if ($jenisPemohon === 'kegiatan_baznas') {
            $userId = ! empty($tervalidasi['pemohon_user_id']) ? (int) $tervalidasi['pemohon_user_id'] : null;
            if ($userId === null && ! empty($tervalidasi['pemohon_id'])) {
                $pemohonTerdaftar = Pemohon::findOrFail((int) $tervalidasi['pemohon_id']);
                $userId = $pemohonTerdaftar->user_id;
            }
            if ($userId === null) {
                throw ValidationException::withMessages([
                    'pemohon_user_id' => 'Penanggung jawab internal BAZNAS wajib dipilih untuk Kegiatan BAZNAS.',
                ]);
            }

            $user = User::findOrFail($userId);
            $pemohon = Pemohon::where('jenis', 'kegiatan_baznas')->where('user_id', $user->id)->first();
            if (! $pemohon) {
                $pemohon = app(SimpanPemohon::class)->jalankan([
                    'jenis' => 'kegiatan_baznas',
                    'user_id' => $user->id,
                    'nama' => $pemohonNama !== '' ? $pemohonNama : $user->name,
                    'hubungan' => $pemohonHubungan !== '' ? $pemohonHubungan : 'Penanggung Jawab Kegiatan BAZNAS',
                ]);
            }

            return [
                'jenis_pemohon' => 'kegiatan_baznas',
                'pemohon_id' => $pemohon->id,
                'pemohon_user_id' => $user->id,
                'pemohon_sama_mustahik' => false,
                'pemohon_nama' => $pemohonNama !== '' ? $pemohonNama : $user->name,
                'pemohon_telepon' => null,
                'pemohon_hubungan' => $pemohonHubungan !== '' ? $pemohonHubungan : 'Penanggung Jawab Kegiatan BAZNAS',
                'pemohon_alamat' => null,
                'pemohon_kecamatan_id' => null,
                'pemohon_desa_id' => null,
            ];
        }

        $eksplisitSama = array_key_exists('pemohon_sama_mustahik', $tervalidasi)
            && (bool) $tervalidasi['pemohon_sama_mustahik'];

        if (! $eksplisitSama && ! empty($tervalidasi['pemohon_id'])) {
            $pemohon = Pemohon::findOrFail((int) $tervalidasi['pemohon_id']);
            if (! $pemohon->aktif) {
                throw ValidationException::withMessages([
                    'pemohon_id' => 'Data pemohon berstatus nonaktif tidak dapat dipilih.',
                ]);
            }

            $namaFinal = $pemohonNama !== '' ? $pemohonNama : $pemohon->nama;
            $teleponFinal = $pemohonTelepon !== '' ? $pemohonTelepon : $pemohon->telepon;
            $hubunganFinal = $pemohonHubungan !== '' ? $pemohonHubungan : ($pemohon->hubungan ?: ($jenisPemohon === 'lembaga' ? 'Pengurus Lembaga' : 'Perwakilan'));
            $alamatFinal = $pemohonAlamat !== '' ? $pemohonAlamat : $pemohon->alamat;
            $desaFinal = $pemohonDesaId ?? $pemohon->desa_id;
            $kecamatanFinal = $pemohonKecamatanId ?? $pemohon->kecamatan_id;

            return [
                'jenis_pemohon' => $jenisPemohon,
                'pemohon_id' => $pemohon->id,
                'pemohon_user_id' => null,
                'pemohon_sama_mustahik' => false,
                'pemohon_nama' => $namaFinal,
                'pemohon_telepon' => $teleponFinal,
                'pemohon_hubungan' => $hubunganFinal,
                'pemohon_alamat' => $alamatFinal,
                'pemohon_kecamatan_id' => $kecamatanFinal,
                'pemohon_desa_id' => $desaFinal,
            ];
        }

        $sama = $eksplisitSama
            || (! array_key_exists('pemohon_sama_mustahik', $tervalidasi)
                && $jenisPemohon === 'perorangan'
                && $jumlahPm === 1
                && $pemohonNama === '');

        if ($sama) {
            $jenisFinal = $mustahikUtama !== null
                ? ($mustahikUtama->jenis === 'lembaga' ? 'lembaga' : 'perorangan')
                : $jenisPemohon;

            $namaFinal = $mustahikUtama?->nama ?? $pemohonNama;
            $teleponFinal = $pemohonTelepon !== '' ? $pemohonTelepon : $mustahikUtama?->telepon;

            if ($mustahikUtama !== null && $pemohonTelepon !== '' && empty($mustahikUtama->telepon)) {
                $mustahikUtama->forceFill([
                    'telepon' => $pemohonTelepon,
                    'telepon_norm' => $this->identitas->normalisasiTelepon($pemohonTelepon),
                ])->save();
            }

            $alamatFinal = $mustahikUtama?->alamat ?: ($pemohonAlamat !== '' ? $pemohonAlamat : null);
            $kecamatanFinal = $mustahikUtama?->kecamatan_id ?? $pemohonKecamatanId;
            $desaFinal = $mustahikUtama?->desa_id ?? $pemohonDesaId;

            if ($jenisFinal === 'lembaga') {
                $hubunganFinal = 'Lembaga Penerima';
            } elseif ($jumlahPm > 1) {
                $hubunganFinal = 'Diri Sendiri & Perwakilan';
            } else {
                $hubunganFinal = 'Diri Sendiri';
            }

            return [
                'jenis_pemohon' => $jenisFinal,
                'pemohon_id' => null,
                'pemohon_user_id' => null,
                'pemohon_sama_mustahik' => $mustahikUtama !== null,
                'pemohon_nama' => $namaFinal,
                'pemohon_telepon' => $teleponFinal,
                'pemohon_hubungan' => $hubunganFinal,
                'pemohon_alamat' => $alamatFinal,
                'pemohon_kecamatan_id' => $kecamatanFinal,
                'pemohon_desa_id' => $desaFinal,
            ];
        }

        if ($jenisPemohon === 'lembaga' && $pemohonNama === '') {
            throw ValidationException::withMessages([
                'pemohon_nama' => 'Nama pemohon / lembaga wajib diisi.',
            ]);
        }

        if ($jenisPemohon === 'perorangan' && $pemohonNama === '') {
            throw ValidationException::withMessages([
                'pemohon_nama' => 'Nama pemohon wajib diisi.',
            ]);
        }

        $telpNorm = $this->identitas->normalisasiTelepon($pemohonTelepon);
        $pemohonEksisting = Pemohon::query()
            ->where('jenis', $jenisPemohon)
            ->when($telpNorm !== null, fn ($q) => $q->where('telepon_norm', $telpNorm)->where('nama', 'ilike', $pemohonNama))
            ->when($telpNorm === null, fn ($q) => $q->where('nama', 'ilike', $pemohonNama))
            ->first();

        $pemohonTersimpan = $pemohonEksisting ?? app(SimpanPemohon::class)->jalankan([
            'jenis' => $jenisPemohon,
            'nama' => $pemohonNama,
            'telepon' => $pemohonTelepon !== '' ? $pemohonTelepon : null,
            'hubungan' => $pemohonHubungan !== '' ? $pemohonHubungan : ($jenisPemohon === 'lembaga' ? 'Pengurus Lembaga' : 'Perwakilan'),
            'alamat' => $pemohonAlamat !== '' ? $pemohonAlamat : null,
            'kecamatan_id' => $pemohonKecamatanId,
            'desa_id' => $pemohonDesaId,
            'penanggung_jawab' => $tervalidasi['pemohon_penanggung_jawab'] ?? null,
            'nik_pj' => $tervalidasi['pemohon_nik_pj'] ?? null,
            'jenis_kelamin_pj' => $tervalidasi['pemohon_jenis_kelamin_pj'] ?? null,
            'alamat_pj' => $tervalidasi['pemohon_alamat_pj'] ?? null,
            'kecamatan_pj_id' => $tervalidasi['pemohon_kecamatan_pj_id'] ?? null,
            'desa_pj_id' => $tervalidasi['pemohon_desa_pj_id'] ?? null,
        ]);

        return [
            'jenis_pemohon' => $jenisPemohon,
            'pemohon_id' => $pemohonTersimpan->id,
            'pemohon_user_id' => null,
            'pemohon_sama_mustahik' => false,
            'pemohon_nama' => $pemohonNama,
            'pemohon_telepon' => $pemohonTelepon !== '' ? $pemohonTelepon : null,
            'pemohon_hubungan' => $pemohonHubungan !== '' ? $pemohonHubungan : ($jenisPemohon === 'lembaga' ? 'Pengurus Lembaga' : 'Perwakilan'),
            'pemohon_alamat' => $pemohonAlamat !== '' ? $pemohonAlamat : null,
            'pemohon_kecamatan_id' => $pemohonKecamatanId,
            'pemohon_desa_id' => $pemohonDesaId,
        ];
    }
}
