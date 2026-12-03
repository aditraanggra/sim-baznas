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
use App\Models\User;
use App\Services\BerkasPrivatService;
use App\Services\Distribusi\PenerimaManfaatService;
use App\Services\NotifikasiService;
use App\Services\PenomoranService;
use Carbon\Carbon;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class PerbaruiPermohonan extends Action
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
            'permohonan_id' => ['required', 'integer', 'exists:permohonan,id'],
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
            'hapus_dokumen_ids' => ['nullable', 'array'],
            'hapus_dokumen_ids.*' => ['integer'],
            'catatan_perbaikan' => ['nullable', 'string', 'max:1000'],
            'ajukan_ulang' => ['nullable', 'boolean'],
        ])->validate();

        $user = Auth::user();
        if (! $user instanceof User || ! $user->hasAnyRole(['pelayanan_mustahik', 'admin'])) {
            throw new AuthorizationException('Hanya Pelayanan Mustahik atau Admin yang dapat memperbarui permohonan revisi.');
        }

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

        $ajukanUlang = array_key_exists('ajukan_ulang', $tervalidasi) ? (bool) $tervalidasi['ajukan_ulang'] : true;
        $catatanPerbaikan = trim((string) ($tervalidasi['catatan_perbaikan'] ?? ''));
        $noAgenda = trim((string) ($tervalidasi['no_agenda'] ?? ''));

        if ($noAgenda !== '' && ($duplikat = Permohonan::cariDuplikatNomor($noAgenda, (int) $tervalidasi['permohonan_id']))) {
            throw ValidationException::withMessages([
                'no_agenda' => $duplikat->pesanDuplikatNomor(),
            ]);
        }

        return DB::transaction(function () use (
            $tervalidasi,
            $user,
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
            $ajukanUlang,
            $catatanPerbaikan,
            $noAgenda,
        ): Permohonan {
            $permohonan = Permohonan::lockForUpdate()->findOrFail($tervalidasi['permohonan_id']);

            if ($permohonan->status_kode !== 'revisi_pelayanan') {
                throw ValidationException::withMessages([
                    'status_kode' => 'Data permohonan hanya dapat diperbarui saat berstatus Revisi Pelayanan Mustahik.',
                ]);
            }

            $mustahikUtama = $this->penerimaManfaatService->sinkronkanKeMaster([
                ...$daftarInputPm[0],
                'jenis' => $jenisPemohon,
            ]);

            if (! $mustahikUtama->aktif) {
                throw ValidationException::withMessages([
                    'penerima_manfaat' => 'Penerima manfaat berstatus nonaktif tidak dapat diajukan.',
                ]);
            }

            $lama = $permohonan->only([
                'nomor', 'tanggal', 'jenis_pemohon', 'mustahik_id', 'pemohon_nama',
                'program_id', 'kegiatan_id', 'sumber_dana_id', 'asnaf_id',
                'perihal', 'jumlah_pm', 'nominal_diajukan', 'status_kode', 'langkah_sekarang',
            ]);

            if ($noAgenda !== '' && ($duplikat = Permohonan::cariDuplikatNomor($noAgenda, $permohonan->id, kunci: true))) {
                throw ValidationException::withMessages([
                    'no_agenda' => $duplikat->pesanDuplikatNomor(),
                ]);
            }

            $nomorFinal = $noAgenda !== '' ? $noAgenda : $permohonan->nomor;
            $tanggalObj = ! empty($tervalidasi['tanggal'])
                ? Carbon::parse($tervalidasi['tanggal'])
                : ($permohonan->tanggal ?? Carbon::today());
            $tanggalFinal = $tanggalObj->toDateString();

            if ($noAgenda !== '') {
                $urut = $this->penomoran->ekstrakUrutDariNomor('permohonan', $nomorFinal, $tanggalObj);
                if ($urut !== null) {
                    $this->penomoran->sinkronkanMinimalUrut('permohonan', $tanggalObj->year, $urut);
                }
            }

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

            $statusBaru = $ajukanUlang ? 'diajukan' : 'revisi_pelayanan';
            $langkahBaru = $ajukanUlang ? 2 : 1;

            $mataPencaharian = array_key_exists('mata_pencaharian', $tervalidasi)
                ? (trim((string) ($tervalidasi['mata_pencaharian'] ?? '')) ?: null)
                : ($permohonan->mata_pencaharian ?: ($mustahikUtama->mata_pencaharian ?: null));
            $mataPencaharianLainnya = $mataPencaharian === 'Lainnya'
                ? (array_key_exists('mata_pencaharian_lainnya', $tervalidasi)
                    ? (trim((string) ($tervalidasi['mata_pencaharian_lainnya'] ?? '')) ?: null)
                    : ($permohonan->mata_pencaharian_lainnya ?: ($mustahikUtama->mata_pencaharian_lainnya ?: null)))
                : null;

            if ($mataPencaharian !== null && empty($mustahikUtama->mata_pencaharian)) {
                $mustahikUtama->forceFill([
                    'mata_pencaharian' => $mataPencaharian,
                    'mata_pencaharian_lainnya' => $mataPencaharianLainnya,
                ])->save();
            }

            $rekomendasi = array_key_exists('rekomendasi', $tervalidasi)
                ? (trim((string) ($tervalidasi['rekomendasi'] ?? '')) ?: null)
                : $permohonan->rekomendasi;
            $tanggalPermohonan = array_key_exists('tanggal_permohonan', $tervalidasi)
                ? (! empty($tervalidasi['tanggal_permohonan']) ? Carbon::parse($tervalidasi['tanggal_permohonan'])->toDateString() : null)
                : $permohonan->tanggal_permohonan?->toDateString();

            $permohonan->forceFill([
                'nomor' => $nomorFinal,
                'tanggal' => $tanggalFinal,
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
                'via_upz' => array_key_exists('via_upz', $tervalidasi) ? (bool) $tervalidasi['via_upz'] : (bool) $permohonan->via_upz,
                'asnaf_id' => $jenisDanaId && JenisDana::where('id', $jenisDanaId)->where('wajib_asnaf', true)->exists()
                    ? ($tervalidasi['asnaf_id'] ?? null)
                    : null,
                'perihal' => trim((string) ($tervalidasi['perihal'] ?? '')) ?: null,
                'jumlah_pm' => $jumlahPm,
                'nominal_diajukan' => $nominalDiajukan,
                'uraian' => $tervalidasi['uraian'] ?? null,
                'mata_pencaharian' => $mataPencaharian,
                'mata_pencaharian_lainnya' => $mataPencaharianLainnya,
                'status_kode' => $statusBaru,
                'status_publik' => Permohonan::statusPublikUntuk($statusBaru),
                'langkah_sekarang' => $langkahBaru,
            ])->save();

            $this->penerimaManfaatService->simpanDaftarUntukPermohonan($permohonan, $daftarInputPm);

            if (! empty($tervalidasi['hapus_dokumen_ids'])) {
                PermohonanDokumen::query()
                    ->where('permohonan_id', $permohonan->id)
                    ->where('kategori', 'berkas')
                    ->whereIn('id', $tervalidasi['hapus_dokumen_ids'])
                    ->delete();
            }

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

            if ($ajukanUlang) {
                Disposisi::query()
                    ->where('permohonan_id', $permohonan->id)
                    ->where('status', 'aktif')
                    ->update([
                        'status' => 'selesai',
                        'catatan' => $catatanPerbaikan !== '' ? $catatanPerbaikan : 'Data permohonan telah diperbaiki.',
                        'nominal_usulan' => $nominalDiajukan,
                        'waktu_tindak_lanjut' => now(),
                    ]);

                Disposisi::create([
                    'nomor' => $this->penomoran->berikutnya('disposisi', now()),
                    'permohonan_id' => $permohonan->id,
                    'langkah' => 2,
                    'status_dari' => 'revisi_pelayanan',
                    'status_ke' => 'diajukan',
                    'dari_user_id' => $user->id,
                    'ke_peran' => 'kabag_pendis_pendag',
                    'status' => 'aktif',
                    'nominal_usulan' => $nominalDiajukan,
                    'instruksi' => $catatanPerbaikan !== ''
                        ? $catatanPerbaikan
                        : 'Permohonan telah diperbaiki Pelayanan Mustahik. Mohon telaah kembali Kepala Bagian.',
                    'created_by' => $user->id,
                ]);

                $ketInternal = 'Data permohonan diperbaiki oleh Pelayanan Mustahik dan diajukan ulang ke Kepala Bagian.';
                if ($catatanPerbaikan !== '') {
                    $ketInternal .= " Catatan: {$catatanPerbaikan}";
                }

                PermohonanStatusLog::create([
                    'permohonan_id' => $permohonan->id,
                    'status_kode' => 'diajukan',
                    'status_publik' => 'diajukan',
                    'judul_publik' => Permohonan::judulPublikUntuk('diajukan'),
                    'keterangan_internal' => $ketInternal,
                    'keterangan_publik' => 'Data permohonan telah diperbaiki dan kembali diperiksa Kepala Bagian.',
                    'user_id' => $user->id,
                    'waktu' => now(),
                ]);

                $this->notifikasi->kirimKePeran(
                    ['kabag_pendis_pendag'],
                    'permohonan_revisi_diajukan',
                    "Pengajuan Ulang {$permohonan->nomor}",
                    "Permohonan {$permohonan->nomor} selesai direvisi dan menunggu telaah Kepala Bagian.",
                    "/distribusi/permohonan/{$permohonan->id}",
                    Permohonan::class,
                    $permohonan->id,
                );
            }

            $this->catatAudit(
                'perbarui_revisi',
                Permohonan::class,
                $permohonan->id,
                $lama,
                $permohonan->only([
                    'nomor', 'tanggal', 'jenis_pemohon', 'mustahik_id', 'pemohon_nama',
                    'program_id', 'kegiatan_id', 'sumber_dana_id', 'asnaf_id',
                    'perihal', 'jumlah_pm', 'nominal_diajukan', 'status_kode', 'langkah_sekarang',
                ]),
                $catatanPerbaikan !== '' ? $catatanPerbaikan : null,
            );

            return $permohonan->fresh([
                'mustahik',
                'penerimaManfaat',
                'program',
                'kegiatan',
                'sumberDana',
                'disposisi',
                'statusLog',
                'dokumen.jenisDokumen',
            ]);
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
