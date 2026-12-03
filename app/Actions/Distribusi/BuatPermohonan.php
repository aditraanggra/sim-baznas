<?php

namespace App\Actions\Distribusi;

use App\Actions\Action;
use App\Models\Concerns\MencatatAudit;
use App\Models\Disposisi;
use App\Models\JenisDana;
use App\Models\Kegiatan;
use App\Models\Mustahik;
use App\Models\Permohonan;
use App\Models\PermohonanDokumen;
use App\Models\PermohonanStatusLog;
use App\Models\Program;
use App\Models\SumberDana;
use App\Services\BerkasPrivatService;
use App\Services\Distribusi\PenerimaManfaatService;
use App\Services\NotifikasiService;
use App\Services\PenomoranService;
use Carbon\Carbon;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class BuatPermohonan extends Action
{
    use MencatatAudit;

    public function __construct(
        private readonly PenomoranService $penomoran,
        private readonly BerkasPrivatService $berkasService,
        private readonly NotifikasiService $notifikasi,
        private readonly PenerimaManfaatService $penerimaManfaatService,
    ) {}

    public function jalankan(array $data): Permohonan
    {
        if (isset($data['no_agenda']) && is_string($data['no_agenda'])) {
            $data['no_agenda'] = trim($data['no_agenda']);
        }

        $tervalidasi = validator($data, [
            'no_agenda' => ['nullable', 'string', 'max:64'],
            'tanggal' => ['nullable', 'date'],
            'tanggal_permohonan' => ['nullable', 'date'],
            'jenis_pemohon' => ['nullable', Rule::in(['perorangan', 'lembaga'])],
            'mustahik_id' => ['nullable', 'integer', 'exists:mustahik,id'],
            'penerima_manfaat' => ['nullable', 'array', 'min:1'],
            'penerima_manfaat.*.mustahik_id' => ['nullable', 'integer', 'exists:mustahik,id'],
            'penerima_manfaat.*.nama' => ['required_without:penerima_manfaat.*.mustahik_id', 'nullable', 'string', 'max:160'],
            'penerima_manfaat.*.nik' => ['nullable', 'digits:16'],
            'penerima_manfaat.*.telepon' => ['nullable', 'string', 'max:32'],
            'penerima_manfaat.*.alamat' => ['nullable', 'string', 'max:500'],
            'penerima_manfaat.*.desa_id' => ['nullable', 'integer', 'exists:desa,id'],
            'penerima_manfaat.*.kecamatan_id' => ['nullable', 'integer', 'exists:kecamatan,id'],
            'jumlah_pm' => ['nullable', 'integer', 'min:1'],
            'pemohon_sama_mustahik' => ['nullable', 'boolean'],
            'pemohon_nama' => ['nullable', 'string', 'max:160'],
            'pemohon_telepon' => ['nullable', 'string', 'max:32'],
            'pemohon_hubungan' => ['nullable', 'string', 'max:64'],
            'pemohon_alamat' => ['nullable', 'string', 'max:500'],
            'rekomendasi' => ['nullable', 'string', 'max:255'],
            'program_id' => ['required', 'integer', 'exists:program,id'],
            'kegiatan_id' => ['nullable', 'integer', 'exists:kegiatan,id'],
            'sumber_dana_id' => ['nullable', 'integer', 'exists:sumber_dana,id'],
            'via_upz' => ['nullable', 'boolean'],
            'jenis_dana_id' => ['nullable', 'integer', 'exists:jenis_dana,id'],
            'asnaf_id' => ['nullable', 'integer', 'exists:asnaf,id'],
            'perihal' => ['nullable', 'string', 'max:255'],
            'nominal_diajukan' => ['nullable', 'integer', 'min:0'],
            'uraian' => ['nullable', 'string', 'max:2000'],
            'mata_pencaharian' => ['nullable', 'string', 'max:64'],
            'mata_pencaharian_lainnya' => ['nullable', 'string', 'max:120'],
            'berkas' => ['nullable', 'array'],
            'berkas.*' => ['file', 'mimes:pdf,jpg,jpeg,png', 'max:5120'],
            'dokumen' => ['nullable', 'array'],
            'dokumen.*.jenis_dokumen_id' => ['nullable', 'integer', 'exists:jenis_dokumen,id'],
            'dokumen.*.berkas' => ['required_with:dokumen', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:5120'],
            'dokumen.*.keterangan' => ['nullable', 'string', 'max:255'],
        ])->validate();

        $daftarInputPm = $this->kumpulkanInputPenerimaManfaat($tervalidasi);
        if (empty($daftarInputPm)) {
            throw ValidationException::withMessages([
                'penerima_manfaat' => 'Minimal satu penerima manfaat harus diisi.',
            ]);
        }

        $program = Program::findOrFail($tervalidasi['program_id']);

        $kegiatanId = ! empty($tervalidasi['kegiatan_id']) ? (int) $tervalidasi['kegiatan_id'] : null;
        if ($kegiatanId !== null) {
            $kegiatan = Kegiatan::findOrFail($kegiatanId);
            if ((int) $kegiatan->program_id !== (int) $program->id) {
                throw ValidationException::withMessages([
                    'kegiatan_id' => 'Kegiatan yang dipilih tidak termasuk dalam program tersebut.',
                ]);
            }
        }

        $sumberDana = ! empty($tervalidasi['sumber_dana_id'])
            ? SumberDana::with('jenisDana')->findOrFail($tervalidasi['sumber_dana_id'])
            : null;
        $jenisDanaId = $sumberDana?->jenis_dana_id ?? (! empty($tervalidasi['jenis_dana_id']) ? (int) $tervalidasi['jenis_dana_id'] : null);
        $jenisDana = $jenisDanaId ? JenisDana::findOrFail($jenisDanaId) : null;

        if ($jenisDana) {
            if ($jenisDana->wajib_asnaf && empty($tervalidasi['asnaf_id'])) {
                throw ValidationException::withMessages([
                    'asnaf_id' => 'Asnaf wajib dipilih untuk sumber dana Zakat.',
                ]);
            }
            if (! $jenisDana->wajib_asnaf && ! empty($tervalidasi['asnaf_id'])) {
                throw ValidationException::withMessages([
                    'asnaf_id' => 'Asnaf hanya berlaku untuk sumber dana Zakat.',
                ]);
            }
        }

        $jenisPemohon = $tervalidasi['jenis_pemohon'] ?? 'perorangan';
        $sama = array_key_exists('pemohon_sama_mustahik', $tervalidasi)
            ? (bool) $tervalidasi['pemohon_sama_mustahik']
            : ($jenisPemohon === 'perorangan' && count($daftarInputPm) === 1 && empty($tervalidasi['pemohon_nama']));

        $pemohonNama = trim((string) ($tervalidasi['pemohon_nama'] ?? ''));
        $pemohonTelepon = trim((string) ($tervalidasi['pemohon_telepon'] ?? ''));
        $pemohonHubungan = trim((string) ($tervalidasi['pemohon_hubungan'] ?? ''));
        $pemohonAlamat = trim((string) ($tervalidasi['pemohon_alamat'] ?? ''));

        if ($jenisPemohon === 'lembaga' && $pemohonNama === '') {
            throw ValidationException::withMessages([
                'pemohon_nama' => 'Nama pemohon / lembaga wajib diisi.',
            ]);
        }

        if ($jenisPemohon === 'perorangan' && ! $sama && $pemohonNama === '') {
            throw ValidationException::withMessages([
                'pemohon_nama' => 'Nama pemohon wajib diisi apabila berbeda dengan penerima manfaat.',
            ]);
        }

        if (array_key_exists('pemohon_sama_mustahik', $tervalidasi) && ! $tervalidasi['pemohon_sama_mustahik'] && $pemohonTelepon === '' && count($daftarInputPm) === 1 && ! empty($tervalidasi['mustahik_id'])) {
            throw ValidationException::withMessages([
                'pemohon_telepon' => 'Nomor telepon pemohon wajib diisi untuk keperluan pelacakan publik.',
            ]);
        }

        $tanggalObj = ! empty($tervalidasi['tanggal']) ? Carbon::parse($tervalidasi['tanggal']) : Carbon::today();
        $noAgenda = trim((string) ($tervalidasi['no_agenda'] ?? ''));

        if ($noAgenda !== '' && ($duplikat = Permohonan::cariDuplikatNomor($noAgenda))) {
            throw ValidationException::withMessages([
                'no_agenda' => $duplikat->pesanDuplikatNomor(),
            ]);
        }

        return DB::transaction(function () use (
            $tervalidasi,
            $daftarInputPm,
            $program,
            $kegiatanId,
            $sumberDana,
            $jenisDanaId,
            $jenisPemohon,
            $sama,
            $pemohonNama,
            $pemohonTelepon,
            $pemohonHubungan,
            $pemohonAlamat,
            $tanggalObj,
            $noAgenda,
        ): Permohonan {
            // Sinkronkan penerima manfaat ke master `mustahik`.
            $mustahikUtama = $this->penerimaManfaatService->sinkronkanKeMaster([
                ...$daftarInputPm[0],
                'jenis' => $jenisPemohon,
            ]);

            if (! $mustahikUtama->aktif) {
                throw ValidationException::withMessages([
                    'penerima_manfaat' => 'Penerima manfaat berstatus nonaktif tidak dapat diajukan.',
                ]);
            }

            if ($noAgenda !== '') {
                if ($duplikat = Permohonan::cariDuplikatNomor($noAgenda, kunci: true)) {
                    throw ValidationException::withMessages([
                        'no_agenda' => $duplikat->pesanDuplikatNomor(),
                    ]);
                }

                $nomor = $noAgenda;
                $urut = $this->penomoran->ekstrakUrutDariNomor('permohonan', $nomor, $tanggalObj);
                if ($urut !== null) {
                    $this->penomoran->sinkronkanMinimalUrut('permohonan', $tanggalObj->year, $urut);
                }
            } else {
                $nomor = $this->penomoran->berikutnyaTersedia(
                    'permohonan',
                    fn (string $kandidat): bool => Permohonan::cariDuplikatNomor($kandidat) !== null,
                    $tanggalObj,
                );
            }

            do {
                $kodeTracking = 'TRK-'.$tanggalObj->format('ymd').'-'.strtoupper(Str::random(5));
            } while (Permohonan::where('kode_tracking', $kodeTracking)->exists());

            $nominalDiajukan = isset($tervalidasi['nominal_diajukan']) && $tervalidasi['nominal_diajukan'] !== null && (int) $tervalidasi['nominal_diajukan'] > 0
                ? (int) $tervalidasi['nominal_diajukan']
                : null;

            $jumlahPm = ! empty($tervalidasi['jumlah_pm'])
                ? (int) $tervalidasi['jumlah_pm']
                : count($daftarInputPm);

            $namaPemohonFinal = $pemohonNama !== '' ? $pemohonNama : $mustahikUtama->nama;
            $teleponPemohonFinal = $pemohonTelepon !== '' ? $pemohonTelepon : $mustahikUtama->telepon;
            $alamatPemohonFinal = $pemohonAlamat !== '' ? $pemohonAlamat : $mustahikUtama->alamat;

            $samaFinal = $sama
                && $jenisPemohon === 'perorangan'
                && count($daftarInputPm) === 1
                && strcasecmp($namaPemohonFinal, $mustahikUtama->nama) === 0;

            $mataPencaharian = isset($tervalidasi['mata_pencaharian']) && trim((string) $tervalidasi['mata_pencaharian']) !== ''
                ? trim((string) $tervalidasi['mata_pencaharian'])
                : ($mustahikUtama->mata_pencaharian ?: null);
            $mataPencaharianLainnya = $mataPencaharian === 'Lainnya'
                ? (isset($tervalidasi['mata_pencaharian_lainnya']) && trim((string) $tervalidasi['mata_pencaharian_lainnya']) !== ''
                    ? trim((string) $tervalidasi['mata_pencaharian_lainnya'])
                    : ($mustahikUtama->mata_pencaharian_lainnya ?: null))
                : null;

            if ($mataPencaharian !== null && empty($mustahikUtama->mata_pencaharian)) {
                $mustahikUtama->forceFill([
                    'mata_pencaharian' => $mataPencaharian,
                    'mata_pencaharian_lainnya' => $mataPencaharianLainnya,
                ])->save();
            }

            $rekomendasi = isset($tervalidasi['rekomendasi']) && trim((string) $tervalidasi['rekomendasi']) !== ''
                ? trim((string) $tervalidasi['rekomendasi'])
                : null;
            $tanggalPermohonan = ! empty($tervalidasi['tanggal_permohonan'])
                ? Carbon::parse($tervalidasi['tanggal_permohonan'])->toDateString()
                : null;

            $permohonan = Permohonan::create([
                'nomor' => $nomor,
                'kode_tracking' => $kodeTracking,
                'tanggal' => $tanggalObj->toDateString(),
                'tanggal_permohonan' => $tanggalPermohonan,
                'mustahik_id' => $mustahikUtama->id,
                'jenis_pemohon' => $jenisPemohon,
                'pemohon_sama_mustahik' => $samaFinal,
                'pemohon_nama' => $namaPemohonFinal,
                'pemohon_telepon' => $teleponPemohonFinal,
                'pemohon_hubungan' => $samaFinal ? 'Diri Sendiri' : ($pemohonHubungan !== '' ? $pemohonHubungan : ($jenisPemohon === 'lembaga' ? 'Pengurus Lembaga' : 'Perwakilan')),
                'pemohon_alamat' => $alamatPemohonFinal,
                'rekomendasi' => $rekomendasi,
                'program_id' => $program->id,
                'kegiatan_id' => $kegiatanId,
                'sub_bidang' => $program->sub_bidang ?: 'pendistribusian',
                'jenis_dana_id' => $jenisDanaId,
                'sumber_dana_id' => $sumberDana?->id,
                'via_upz' => (bool) ($tervalidasi['via_upz'] ?? false),
                'asnaf_id' => $tervalidasi['asnaf_id'] ?? null,
                'perihal' => trim((string) ($tervalidasi['perihal'] ?? '')) ?: null,
                'jumlah_pm' => $jumlahPm,
                'nominal_diajukan' => $nominalDiajukan,
                'waka_tujuan_peran' => 'waka_2',
                'status_kode' => 'diajukan',
                'status_publik' => Permohonan::statusPublikUntuk('diajukan'),
                'langkah_sekarang' => 2,
                'kesiapan_keuangan' => 'belum',
                'uraian' => $tervalidasi['uraian'] ?? null,
                'mata_pencaharian' => $mataPencaharian,
                'mata_pencaharian_lainnya' => $mataPencaharianLainnya,
                'created_by' => Auth::id(),
            ]);

            $this->penerimaManfaatService->simpanDaftarUntukPermohonan($permohonan, $daftarInputPm);

            // Tahap 1 selesai di Pelayanan Mustahik, langsung masuk ke antrean Kepala Bagian (Tahap 2).
            Disposisi::create([
                'nomor' => $this->penomoran->berikutnya('disposisi', $tanggalObj),
                'permohonan_id' => $permohonan->id,
                'langkah' => 1,
                'status_dari' => null,
                'status_ke' => 'diajukan',
                'dari_user_id' => Auth::id(),
                'ke_user_id' => Auth::id(),
                'ke_peran' => 'pelayanan_mustahik',
                'status' => 'selesai',
                'nominal_usulan' => $nominalDiajukan,
                'instruksi' => 'Input data permohonan bantuan oleh Pelayanan Mustahik.',
                'waktu_tindak_lanjut' => now(),
                'created_by' => Auth::id(),
            ]);

            Disposisi::create([
                'nomor' => $this->penomoran->berikutnya('disposisi', $tanggalObj),
                'permohonan_id' => $permohonan->id,
                'langkah' => 2,
                'status_dari' => 'diajukan',
                'status_ke' => 'diajukan',
                'dari_user_id' => Auth::id(),
                'ke_peran' => 'kabag_pendis_pendag',
                'status' => 'aktif',
                'nominal_usulan' => $nominalDiajukan,
                'instruksi' => 'Telaah kelayakan, tentukan sumber dana, dan teruskan ke Wakil Ketua.',
                'created_by' => Auth::id(),
            ]);

            PermohonanStatusLog::create([
                'permohonan_id' => $permohonan->id,
                'status_kode' => 'diajukan',
                'status_publik' => 'diajukan',
                'judul_publik' => Permohonan::judulPublikUntuk('diajukan'),
                'keterangan_internal' => 'Permohonan dicatat oleh Pelayanan Mustahik dan masuk ke antrean Kepala Bagian.',
                'keterangan_publik' => 'Permohonan bantuan sudah diterima dan sedang diperiksa oleh Kepala Bagian.',
                'user_id' => Auth::id(),
                'waktu' => now(),
            ]);

            foreach ($tervalidasi['berkas'] ?? [] as $berkas) {
                $this->simpanLampiran($permohonan, $berkas, 'berkas');
            }

            foreach ($tervalidasi['dokumen'] ?? [] as $dok) {
                $this->simpanLampiran(
                    $permohonan,
                    $dok['berkas'],
                    'berkas',
                    ! empty($dok['jenis_dokumen_id']) ? (int) $dok['jenis_dokumen_id'] : null,
                    $dok['keterangan'] ?? null,
                );
            }

            $this->catatAudit(
                'buat',
                Permohonan::class,
                $permohonan->id,
                null,
                $permohonan->only([
                    'nomor', 'kode_tracking', 'jenis_pemohon', 'mustahik_id', 'pemohon_nama',
                    'program_id', 'kegiatan_id', 'sumber_dana_id', 'jumlah_pm', 'nominal_diajukan', 'status_kode',
                ]),
            );

            $this->notifikasi->kirimKePeran(
                ['kabag_pendis_pendag'],
                'permohonan_baru',
                "Permohonan Baru {$permohonan->nomor}",
                "Permohonan dari {$namaPemohonFinal} ({$jumlahPm} PM) menunggu telaah dan penentuan sumber dana.",
                "/distribusi/permohonan/{$permohonan->id}",
                Permohonan::class,
                $permohonan->id,
            );

            return $permohonan->fresh(['mustahik', 'penerimaManfaat', 'program', 'kegiatan', 'sumberDana', 'disposisi', 'statusLog', 'dokumen.jenisDokumen']);
        });
    }

    /**
     * @param  array<string, mixed>  $tervalidasi
     * @return list<array<string, mixed>>
     */
    private function kumpulkanInputPenerimaManfaat(array $tervalidasi): array
    {
        if (! empty($tervalidasi['penerima_manfaat'])) {
            $hasil = [];
            foreach ($tervalidasi['penerima_manfaat'] as $item) {
                $id = ! empty($item['mustahik_id']) ? (int) $item['mustahik_id'] : null;
                $nama = trim((string) ($item['nama'] ?? ''));
                if (! $id && $nama === '') {
                    continue;
                }
                if ($id && $nama === '') {
                    $nama = Mustahik::find($id)?->nama ?? '';
                }
                $hasil[] = [
                    'mustahik_id' => $id,
                    'nama' => $nama,
                    'nik' => $item['nik'] ?? null,
                    'telepon' => $item['telepon'] ?? null,
                    'alamat' => $item['alamat'] ?? null,
                    'desa_id' => $item['desa_id'] ?? null,
                    'kecamatan_id' => $item['kecamatan_id'] ?? null,
                ];
            }

            return $hasil;
        }

        if (! empty($tervalidasi['mustahik_id'])) {
            $m = Mustahik::findOrFail($tervalidasi['mustahik_id']);

            return [[
                'mustahik_id' => $m->id,
                'nama' => $m->nama,
                'nik' => null,
                'alamat' => $m->alamat,
                'desa_id' => $m->desa_id,
                'kecamatan_id' => $m->kecamatan_id,
            ]];
        }

        return [];
    }

    private function simpanLampiran(
        Permohonan $permohonan,
        UploadedFile $file,
        string $kategori,
        ?int $jenisDokumenId = null,
        ?string $keterangan = null,
    ): void {
        $berkasPrivat = $this->berkasService->unggah($file, 'permohonan', [
            'entitas_tipe' => Permohonan::class,
            'entitas_id' => $permohonan->id,
            'bidang_kode' => 'distribusi',
        ]);

        PermohonanDokumen::create([
            'permohonan_id' => $permohonan->id,
            'kategori' => $kategori,
            'jenis_dokumen_id' => $jenisDokumenId,
            'berkas_privat_id' => $berkasPrivat->id,
            'keterangan' => $keterangan,
            'created_by' => Auth::id(),
        ]);
    }
}
