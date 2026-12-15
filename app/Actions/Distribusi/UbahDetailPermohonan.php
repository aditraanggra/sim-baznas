<?php

namespace App\Actions\Distribusi;

use App\Actions\Action;
use App\Models\Concerns\MencatatAudit;
use App\Models\JenisDana;
use App\Models\Kegiatan;
use App\Models\Mustahik;
use App\Models\Penyaluran;
use App\Models\Permohonan;
use App\Models\PermohonanDokumen;
use App\Models\PermohonanStatusLog;
use App\Models\Program;
use App\Models\SumberDana;
use App\Models\User;
use App\Services\BerkasPrivatService;
use App\Services\Distribusi\PenerimaManfaatService;
use App\Services\PenomoranService;
use App\Services\SaldoDanaService;
use Carbon\Carbon;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * Mengubah detail permohonan bantuan pada status berjalan hingga sudah dicairkan,
 * tanpa mengubah status, langkah disposisi, atau nominal yang disetujui/dicairkan.
 */
class UbahDetailPermohonan extends Action
{
    use MencatatAudit;

    /** @var list<string> */
    public const PERAN_IZIN = [
        'pelayanan_mustahik',
        'staf_pendistribusian',
        'staf_pendayagunaan',
        'admin',
    ];

    public function __construct(
        private readonly PenomoranService $penomoran,
        private readonly BerkasPrivatService $berkasService,
        private readonly PenerimaManfaatService $penerimaManfaatService,
        private readonly SaldoDanaService $saldoService,
    ) {}

    public function jalankan(array $data): Permohonan
    {
        $user = Auth::user();
        if (! $user instanceof User || ! $user->hasAnyRole(self::PERAN_IZIN)) {
            throw new AuthorizationException('Hanya Pelayanan Mustahik, Staf Pendistribusian, Staf Pendayagunaan, atau Admin yang dapat mengubah detail permohonan.');
        }

        $data = $this->penerimaManfaatService->normalisasiInputPermohonan($data);
        $tervalidasi = $this->validasiInput($data);

        $daftarInputPm = $this->penerimaManfaatService->kumpulkanInputPenerimaManfaat($tervalidasi);
        if (empty($daftarInputPm)) {
            throw ValidationException::withMessages([
                'penerima_manfaat' => 'Minimal satu penerima manfaat harus diisi.',
            ]);
        }

        [$program, $kegiatanId, $sumberDana, $jenisDanaId, $asnafFinalId] = $this->selesaikanProgramDanDana($tervalidasi);

        $jenisPemohon = $tervalidasi['jenis_pemohon'] ?? 'perorangan';
        $jumlahPm = max(1, count($daftarInputPm));
        $alasanPerubahan = trim((string) $tervalidasi['alasan_perubahan']);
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
            $asnafFinalId,
            $jenisPemohon,
            $jumlahPm,
            $alasanPerubahan,
            $noAgenda,
        ): Permohonan {
            $permohonan = Permohonan::lockForUpdate()->findOrFail($tervalidasi['permohonan_id']);

            if (in_array($permohonan->status_kode, ['revisi_pelayanan', 'ditolak'], true)) {
                throw ValidationException::withMessages([
                    'status_kode' => 'Detail permohonan tidak dapat diubah melalui menu ini saat berstatus Revisi Pelayanan Mustahik atau Tidak Disetujui.',
                ]);
            }

            $mustahikUtama = $this->penerimaManfaatService->sinkronkanKeMaster($daftarInputPm[0]);
            if (! $mustahikUtama->aktif) {
                throw ValidationException::withMessages([
                    'penerima_manfaat' => 'Penerima manfaat berstatus nonaktif tidak dapat dipilih.',
                ]);
            }

            $penyaluranAktif = Penyaluran::query()
                ->where('permohonan_id', $permohonan->id)
                ->where('status', '!=', 'batal')
                ->with(['beritaAcara', 'items'])
                ->lockForUpdate()
                ->get();

            $this->sinkronkanPenyaluran(
                $permohonan,
                $penyaluranAktif,
                $program,
                $mustahikUtama,
                $sumberDana,
                $asnafFinalId,
                $alasanPerubahan,
            );

            $dataPemohon = $this->penerimaManfaatService->selesaikanDataPemohon($tervalidasi, $mustahikUtama, $jumlahPm);

            $atributAudit = [
                'nomor', 'tanggal', 'tanggal_permohonan', 'jenis_pemohon', 'pemohon_sama_mustahik', 'pemohon_id', 'pemohon_user_id',
                'mustahik_id', 'pemohon_nama', 'rekomendasi', 'program_id', 'kegiatan_id', 'sub_bidang',
                'jenis_dana_id', 'sumber_dana_id', 'via_upz', 'asnaf_id', 'perihal', 'jumlah_pm',
                'nominal_diajukan', 'uraian', 'mata_pencaharian', 'mata_pencaharian_lainnya',
            ];
            $lama = $permohonan->only($atributAudit);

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

            $penerimaBantuanNama = in_array($permohonan->penerima_bantuan_tipe, ['penerima_manfaat', 'mustahik'], true)
                ? $mustahikUtama->nama
                : $permohonan->penerima_bantuan_nama;

            $permohonan->forceFill([
                'nomor' => $nomorFinal,
                'tanggal' => $tanggalFinal,
                'tanggal_permohonan' => $tanggalPermohonan,
                'mustahik_id' => $mustahikUtama->id,
                'pemohon_id' => $dataPemohon['pemohon_id'],
                'pemohon_user_id' => $dataPemohon['pemohon_user_id'],
                'jenis_pemohon' => $dataPemohon['jenis_pemohon'] ?? $jenisPemohon,
                'pemohon_sama_mustahik' => $dataPemohon['pemohon_sama_mustahik'],
                'pemohon_nama' => $dataPemohon['pemohon_nama'],
                'pemohon_telepon' => $dataPemohon['pemohon_telepon'],
                'pemohon_hubungan' => $dataPemohon['pemohon_hubungan'],
                'pemohon_alamat' => $dataPemohon['pemohon_alamat'],
                'pemohon_kecamatan_id' => $dataPemohon['pemohon_kecamatan_id'],
                'pemohon_desa_id' => $dataPemohon['pemohon_desa_id'],
                'rekomendasi' => $rekomendasi,
                'program_id' => $program->id,
                'kegiatan_id' => $kegiatanId,
                'sub_bidang' => $program->sub_bidang ?: 'pendistribusian',
                'jenis_dana_id' => $jenisDanaId,
                'sumber_dana_id' => $sumberDana?->id,
                'via_upz' => array_key_exists('via_upz', $tervalidasi) ? (bool) $tervalidasi['via_upz'] : (bool) $permohonan->via_upz,
                'asnaf_id' => $asnafFinalId,
                'perihal' => trim((string) ($tervalidasi['perihal'] ?? '')) ?: null,
                'jumlah_pm' => $jumlahPm,
                'nominal_diajukan' => $nominalDiajukan,
                'uraian' => $tervalidasi['uraian'] ?? null,
                'mata_pencaharian' => $mataPencaharian,
                'mata_pencaharian_lainnya' => $mataPencaharianLainnya,
                'penerima_bantuan_nama' => $penerimaBantuanNama,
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

            PermohonanStatusLog::create([
                'permohonan_id' => $permohonan->id,
                'status_kode' => $permohonan->status_kode,
                'status_publik' => $permohonan->status_publik,
                'judul_publik' => 'Perubahan Detail Permohonan',
                'keterangan_internal' => "Detail permohonan diubah oleh {$user->name}. Alasan: {$alasanPerubahan}",
                'keterangan_publik' => null,
                'user_id' => $user->id,
                'waktu' => now(),
            ]);

            $this->catatAudit(
                'ubah_detail',
                Permohonan::class,
                $permohonan->id,
                $lama,
                $permohonan->only($atributAudit),
                $alasanPerubahan,
            );

            return $permohonan->fresh([
                'mustahik', 'pemohon', 'pemohonUser', 'penerimaManfaat',
                'program', 'kegiatan', 'sumberDana', 'disposisi', 'statusLog', 'dokumen.jenisDokumen',
            ]);
        });
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function validasiInput(array $data): array
    {
        return validator($data, [
            'permohonan_id' => ['required', 'integer', 'exists:permohonan,id'],
            'no_agenda' => ['nullable', 'string', 'max:64'],
            'tanggal' => ['nullable', 'date'],
            'tanggal_permohonan' => ['nullable', 'date'],
            'jenis_pemohon' => ['nullable', Rule::in(['perorangan', 'lembaga', 'kegiatan_baznas'])],
            'pemohon_id' => ['nullable', 'integer', 'exists:pemohon,id'],
            'pemohon_user_id' => ['required_if:jenis_pemohon,kegiatan_baznas', 'nullable', 'integer', 'exists:users,id'],
            'mustahik_id' => ['nullable', 'integer', 'exists:mustahik,id'],
            'penerima_manfaat' => ['nullable', 'array', 'min:1'],
            'penerima_manfaat.*.mustahik_id' => ['nullable', 'integer', 'exists:mustahik,id'],
            'penerima_manfaat.*.jenis' => ['nullable', Rule::in(['perorangan', 'lembaga'])],
            'penerima_manfaat.*.nama' => ['required_without:penerima_manfaat.*.mustahik_id', 'nullable', 'string', 'max:160'],
            'penerima_manfaat.*.nik' => ['nullable', 'digits:16'],
            'penerima_manfaat.*.telepon' => ['nullable', 'string', 'max:32', 'regex:/^[0-9]+$/'],
            'penerima_manfaat.*.alamat' => ['nullable', 'string', 'max:500'],
            'penerima_manfaat.*.alamat_domisili' => ['nullable', 'string', 'max:500'],
            'penerima_manfaat.*.alamat_usaha' => ['nullable', 'string', 'max:500'],
            'penerima_manfaat.*.desa_id' => ['nullable', 'integer', 'exists:desa,id'],
            'penerima_manfaat.*.kecamatan_id' => ['nullable', 'integer', 'exists:kecamatan,id'],
            'penerima_manfaat.*.penanggung_jawab' => ['nullable', 'string', 'max:160'],
            'penerima_manfaat.*.nik_pj' => ['nullable', 'digits:16'],
            'penerima_manfaat.*.jenis_kelamin_pj' => ['nullable', Rule::in(['L', 'P'])],
            'penerima_manfaat.*.alamat_pj' => ['nullable', 'string', 'max:500'],
            'penerima_manfaat.*.kecamatan_pj_id' => ['nullable', 'integer', 'exists:kecamatan,id'],
            'penerima_manfaat.*.desa_pj_id' => ['nullable', 'integer', 'exists:desa,id'],
            'jumlah_pm' => ['nullable', 'integer', 'min:1'],
            'pemohon_sama_mustahik' => ['nullable', 'boolean'],
            'pemohon_nama' => ['nullable', 'string', 'max:160'],
            'pemohon_telepon' => ['nullable', 'string', 'max:32', 'regex:/^[0-9]+$/'],
            'pemohon_hubungan' => ['nullable', 'string', 'max:100'],
            'pemohon_alamat' => ['nullable', 'string', 'max:500'],
            'pemohon_kecamatan_id' => ['nullable', 'integer', 'exists:kecamatan,id'],
            'pemohon_desa_id' => ['nullable', 'integer', 'exists:desa,id'],
            'pemohon_penanggung_jawab' => ['nullable', 'string', 'max:160'],
            'pemohon_nik_pj' => ['nullable', 'digits:16'],
            'pemohon_jenis_kelamin_pj' => ['nullable', Rule::in(['L', 'P'])],
            'pemohon_alamat_pj' => ['nullable', 'string', 'max:500'],
            'pemohon_kecamatan_pj_id' => ['nullable', 'integer', 'exists:kecamatan,id'],
            'pemohon_desa_pj_id' => ['nullable', 'integer', 'exists:desa,id'],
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
            'alasan_perubahan' => ['required', 'string', 'min:5', 'max:1000'],
        ], [
            'alasan_perubahan.required' => 'Alasan perubahan wajib diisi.',
            'alasan_perubahan.min' => 'Alasan perubahan minimal 5 karakter.',
        ])->validate();
    }

    /**
     * @param  array<string, mixed>  $tervalidasi
     * @return array{0: Program, 1: ?int, 2: ?SumberDana, 3: ?int, 4: ?int}
     */
    private function selesaikanProgramDanDana(array $tervalidasi): array
    {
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

        $asnafFinalId = $jenisDana?->wajib_asnaf && ! empty($tervalidasi['asnaf_id'])
            ? (int) $tervalidasi['asnaf_id']
            : null;

        return [$program, $kegiatanId, $sumberDana, $jenisDanaId, $asnafFinalId];
    }

    /**
     * @param  Collection<int, Penyaluran>  $penyaluranAktif
     */
    private function sinkronkanPenyaluran(
        Permohonan $permohonan,
        Collection $penyaluranAktif,
        Program $program,
        Mustahik $mustahikUtama,
        ?SumberDana $sumberDana,
        ?int $asnafFinalId,
        string $alasanPerubahan,
    ): void {
        if ($penyaluranAktif->isEmpty()) {
            return;
        }

        $programBerubah = (int) $permohonan->program_id !== (int) $program->id;
        $mustahikBerubah = (int) $permohonan->mustahik_id !== (int) $mustahikUtama->id;
        $sumberDanaLamaId = $permohonan->sumber_dana_id !== null ? (int) $permohonan->sumber_dana_id : null;
        $sumberDanaBaruId = $sumberDana?->id;
        $sumberDanaBerubah = $sumberDanaLamaId !== $sumberDanaBaruId;
        $asnafLamaId = $permohonan->asnaf_id !== null ? (int) $permohonan->asnaf_id : null;
        $asnafBerubah = $asnafLamaId !== $asnafFinalId;

        if (! $programBerubah && ! $mustahikBerubah && ! $sumberDanaBerubah && ! $asnafBerubah) {
            return;
        }

        if ($penyaluranAktif->contains(fn (Penyaluran $p) => $p->beritaAcara?->status === 'final')) {
            $galat = [];
            if ($programBerubah) {
                $galat['program_id'] = 'Program tidak dapat diubah karena penyaluran sudah masuk Berita Acara final.';
            }
            if ($mustahikBerubah) {
                $galat['penerima_manfaat'] = 'Penerima manfaat utama tidak dapat diubah karena penyaluran sudah masuk Berita Acara final.';
            }
            if ($sumberDanaBerubah) {
                $galat['sumber_dana_id'] = 'Sumber dana tidak dapat diubah karena penyaluran sudah masuk Berita Acara final.';
            }
            if ($asnafBerubah) {
                $galat['asnaf_id'] = 'Asnaf tidak dapat diubah karena penyaluran sudah masuk Berita Acara final.';
            }

            throw ValidationException::withMessages($galat);
        }

        if ($sumberDanaBaruId === null) {
            throw ValidationException::withMessages([
                'sumber_dana_id' => 'Sumber dana wajib dipilih karena permohonan sudah memiliki transaksi penyaluran.',
            ]);
        }

        if (($sumberDanaBerubah || $asnafBerubah) && $penyaluranAktif->contains(fn (Penyaluran $p) => $p->items->count() > 1)) {
            throw ValidationException::withMessages([
                'sumber_dana_id' => 'Penyaluran memiliki lebih dari satu rincian dana. Ubah sumber dana atau asnaf langsung melalui modul Penyaluran.',
            ]);
        }

        $subBidangBaru = $program->sub_bidang ?: 'pendistribusian';

        foreach ($penyaluranAktif as $penyaluran) {
            $itemPertama = $penyaluran->items->first();
            $lama = [
                'program_id' => $penyaluran->program_id,
                'sub_bidang' => $penyaluran->sub_bidang,
                'mustahik_id' => $penyaluran->mustahik_id,
                'sumber_dana_id' => $itemPertama?->sumber_dana_id,
                'asnaf_id' => $itemPertama?->asnaf_id,
            ];

            $penyaluran->forceFill([
                'program_id' => $program->id,
                'sub_bidang' => $subBidangBaru,
                'mustahik_id' => $mustahikUtama->id,
            ]);

            if ($penyaluran->items->count() === 1 && $itemPertama && ($sumberDanaBerubah || $asnafBerubah)) {
                if ((int) $itemPertama->sumber_dana_id !== $sumberDanaBaruId) {
                    $hasilSaldo = $this->saldoService->periksaKecukupan([[
                        'sumber_dana_id' => $sumberDanaBaruId,
                        'jumlah' => (int) $itemPertama->jumlah,
                    ]], $penyaluran->id);

                    $penyaluran->peringatan_saldo = ! $hasilSaldo['cukup']
                        ? implode(' ', $hasilSaldo['peringatan'])
                        : null;
                }

                $itemPertama->forceFill([
                    'sumber_dana_id' => $sumberDanaBaruId,
                    'asnaf_id' => $asnafFinalId,
                ])->save();
            }

            $penyaluran->save();

            $this->catatAudit(
                'sinkron_dari_permohonan',
                Penyaluran::class,
                $penyaluran->id,
                $lama,
                [
                    'program_id' => $penyaluran->program_id,
                    'sub_bidang' => $penyaluran->sub_bidang,
                    'mustahik_id' => $penyaluran->mustahik_id,
                    'sumber_dana_id' => $itemPertama?->fresh()?->sumber_dana_id ?? $itemPertama?->sumber_dana_id,
                    'asnaf_id' => $itemPertama?->fresh()?->asnaf_id ?? $itemPertama?->asnaf_id,
                ],
                "Sinkronisasi perubahan detail permohonan {$permohonan->nomor}: {$alasanPerubahan}",
            );
        }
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
