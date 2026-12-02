<?php

namespace App\Services\Distribusi;

use App\Models\AuditLog;
use App\Models\Desa;
use App\Models\Kecamatan;
use App\Models\Mustahik;
use App\Models\Penyaluran;
use App\Models\Permohonan;
use App\Models\PermohonanPenerimaManfaat;
use App\Services\IdentitasPribadiService;
use App\Services\PenomoranService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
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
                'nomor' => $py->nomor ?? '(Draft)',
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

        $barisHasil = [];
        $nikTerlihat = [];
        $jumlahValid = 0;
        $jumlahBermasalah = 0;
        $jumlahPernahDibantu = 0;

        foreach (array_slice($rows, 1) as $idx => $kolom) {
            $nama = trim((string) ($kolom[0] ?? ''));
            $nikMentah = trim((string) ($kolom[1] ?? ''));
            $alamat = trim((string) ($kolom[2] ?? ''));
            $namaDesa = trim((string) ($kolom[3] ?? ''));
            $namaKecamatan = trim((string) ($kolom[4] ?? ''));

            if ($nama === '' && $nikMentah === '' && $alamat === '' && $namaDesa === '' && $namaKecamatan === '') {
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

        $nama = trim((string) ($data['nama'] ?? ''));
        $alamat = isset($data['alamat']) && trim((string) $data['alamat']) !== '' ? trim((string) $data['alamat']) : null;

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
            if (! $mustahik->desa_id && $desaId) {
                $perubahan['desa_id'] = $desaId;
            }
            if (! $mustahik->kecamatan_id && $kecamatanId) {
                $perubahan['kecamatan_id'] = $kecamatanId;
            }
            if ($perubahan !== []) {
                $mustahik->fill($perubahan)->save();
            }

            return $mustahik;
        }

        return DB::transaction(function () use ($nama, $nikBersih, $nikHash, $alamat, $desaId, $kecamatanId, $data): Mustahik {
            $mustahikBaru = Mustahik::create([
                'kode' => $this->penomoran->berikutnya('mustahik'),
                'jenis' => ($data['jenis'] ?? 'perorangan') === 'lembaga' ? 'lembaga' : 'perorangan',
                'nama' => $nama,
                'nik_encrypted' => $nikBersih !== '' ? $this->identitas->enkripsi($nikBersih) : null,
                'nik_hash' => $nikHash,
                'nik_masked' => $nikBersih !== '' ? $this->identitas->maskNik($nikBersih) : null,
                'telepon' => $data['telepon'] ?? null,
                'telepon_norm' => $this->identitas->normalisasiTelepon($data['telepon'] ?? null),
                'alamat' => $alamat,
                'desa_id' => $desaId,
                'kecamatan_id' => $kecamatanId,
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
                'nama' => trim((string) ($item['nama'] ?? $master->nama)),
                'nik_masked' => $master->nik_masked,
                'alamat' => $item['alamat'] ?? $master->alamat,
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
}
