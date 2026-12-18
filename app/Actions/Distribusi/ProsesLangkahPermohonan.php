<?php

namespace App\Actions\Distribusi;

use App\Actions\Action;
use App\Models\BentukBantuan;
use App\Models\BeritaAcaraPenyaluran;
use App\Models\Concerns\MencatatAudit;
use App\Models\Disposisi;
use App\Models\Kegiatan;
use App\Models\MetodeBayar;
use App\Models\Penyaluran;
use App\Models\PenyaluranItem;
use App\Models\Permohonan;
use App\Models\PermohonanDokumen;
use App\Models\PermohonanStatusLog;
use App\Models\Program;
use App\Models\SumberDana;
use App\Models\User;
use App\Services\BerkasPrivatService;
use App\Services\Keuangan\GeneratorJurnalService;
use App\Services\MakerChecker;
use App\Services\NotifikasiService;
use App\Services\PenomoranService;
use App\Services\SaldoDanaService;
use Carbon\Carbon;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class ProsesLangkahPermohonan extends Action
{
    use MencatatAudit;

    public function __construct(
        private readonly MakerChecker $makerChecker,
        private readonly PenomoranService $penomoran,
        private readonly NotifikasiService $notifikasi,
        private readonly SaldoDanaService $saldoService,
        private readonly BerkasPrivatService $berkasService,
    ) {}

    public function jalankan(array $data): Permohonan
    {
        $tervalidasi = validator($data, [
            'permohonan_id' => ['required', 'integer', 'exists:permohonan,id'],
            'aksi' => ['nullable', Rule::in(['teruskan', 'catat_permintaan', 'dana_tersedia'])],
            'sumber_dana_id' => ['nullable', 'integer', 'exists:sumber_dana,id'],
            'via_upz' => ['nullable', 'boolean'],
            'program_id' => ['nullable', 'integer', 'exists:program,id'],
            'kegiatan_id' => ['nullable', 'integer', 'exists:kegiatan,id'],
            'asnaf_id' => ['nullable', 'integer', 'exists:asnaf,id'],
            'waka_tujuan_peran' => ['nullable', Rule::in(['waka_1', 'waka_2', 'waka_3', 'waka_4'])],
            'nominal_usulan' => ['nullable', 'integer', 'min:1'],
            'nominal_disetujui' => ['nullable', 'integer', 'min:1'],
            'nominal_realisasi' => ['nullable', 'integer', 'min:1'],
            'tanggal_realisasi' => ['nullable', 'date'],
            'penerima_bantuan_tipe' => ['nullable', Rule::in(['penerima_manfaat', 'pemohon', 'orang_lain'])],
            'penerima_bantuan_nama' => ['nullable', 'string', 'max:160'],
            'penerima_bantuan_hubungan' => ['nullable', 'string', 'max:100'],
            'petugas_lapangan_id' => ['nullable', 'integer', 'exists:users,id'],
            'catatan_asesmen' => ['nullable', 'string', 'max:2000'],
            'instruksi' => ['nullable', 'string', 'max:1000'],
            'catatan' => ['nullable', 'string', 'max:1000'],
            'bentuk_bantuan_id' => ['nullable', 'integer', 'exists:bentuk_bantuan,id'],
            'metode_bayar_id' => ['nullable', 'integer', 'exists:metode_bayar,id'],
            'rekening_id' => ['nullable', 'integer', 'exists:rekening_bank,id'],
            'berkas_asesmen' => ['nullable', 'array'],
            'berkas_asesmen.*' => ['file', 'mimes:pdf,jpg,jpeg,png', 'max:5120'],
            'dokumentasi' => ['nullable', 'array'],
            'dokumentasi.*' => ['file', 'mimes:pdf,jpg,jpeg,png', 'max:5120'],
        ])->validate();

        $aksi = $tervalidasi['aksi'] ?? 'teruskan';
        $user = Auth::user();

        if (! $user instanceof User) {
            throw new AuthorizationException('Pengguna harus login terlebih dahulu.');
        }

        return DB::transaction(function () use ($tervalidasi, $aksi, $user): Permohonan {
            $permohonan = Permohonan::with(['mustahik', 'penerimaManfaat'])->lockForUpdate()->findOrFail($tervalidasi['permohonan_id']);

            if (in_array($permohonan->status_kode, ['dicairkan', 'diterima_mustahik', 'ditolak'], true)) {
                throw ValidationException::withMessages([
                    'status_kode' => 'Permohonan ini sudah selesai diproses dan tidak bisa diubah lagi.',
                ]);
            }

            if ($aksi === 'catat_permintaan') {
                return $this->catatPermintaanKeuangan($permohonan, $user, $tervalidasi);
            }

            if ($aksi === 'dana_tersedia') {
                throw ValidationException::withMessages([
                    'status_kode' => 'Tahap 6 hanya berpindah ke Tahap 7 (Realisasi Bantuan) secara otomatis setelah Bagian Keuangan memfinalkan Pengeluaran Kas.',
                ]);
            }

            return match ($permohonan->status_kode) {
                'revisi_pelayanan' => $this->langkah1Ke2AjukanUlang($permohonan, $user, $tervalidasi),
                'diajukan' => $this->langkah2Ke3KepalaBagian($permohonan, $user, $tervalidasi),
                'asesmen' => $this->langkah3Ke4Asesmen($permohonan, $user, $tervalidasi),
                'disposisi_waka' => $this->langkah4Ke5WakilKetua($permohonan, $user, $tervalidasi),
                'acc_ketua' => $this->langkah5Ke6AccKetua($permohonan, $user, $tervalidasi),
                'proses_staf' => throw ValidationException::withMessages([
                    'status_kode' => 'Tahap 6 hanya berpindah ke Tahap 7 (Realisasi Bantuan) secara otomatis setelah Bagian Keuangan memfinalkan Pengeluaran Kas.',
                ]),
                'dana_tersedia' => $this->langkah7SelesaiPencairan($permohonan, $user, $tervalidasi),
                default => throw ValidationException::withMessages([
                    'status_kode' => "Status permohonan {$permohonan->status_kode} tidak punya langkah lanjutan.",
                ]),
            };
        });
    }

    private function pastikanPeran(User $user, array $peranDiizinkan, string $konteks): void
    {
        if (! $user->hasAnyRole($peranDiizinkan)) {
            throw new AuthorizationException("Peran Anda tidak berwenang untuk tahap {$konteks}.");
        }
    }

    private function validasiPetugasLapangan(?int $userId): ?User
    {
        if (! $userId) {
            return null;
        }

        $petugas = User::findOrFail($userId);
        if (! $petugas->hasAnyRole(['staf_pendistribusian', 'staf_pendayagunaan', 'kabag_pendis_pendag', 'admin'])) {
            throw ValidationException::withMessages([
                'petugas_lapangan_id' => 'Petugas harus punya peran Staf Pendistribusian atau Staf Pendayagunaan.',
            ]);
        }

        return $petugas;
    }

    private function tutupDisposisiAktif(Permohonan $permohonan, ?string $catatan = null, ?int $nominalUsulan = null): void
    {
        $pembaruan = [
            'status' => 'selesai',
            'catatan' => $catatan,
            'waktu_tindak_lanjut' => now(),
        ];

        if ($nominalUsulan !== null) {
            $pembaruan['nominal_usulan'] = $nominalUsulan;
        }

        Disposisi::query()
            ->where('permohonan_id', $permohonan->id)
            ->where('status', 'aktif')
            ->update($pembaruan);
    }

    /**
     * Tahap 1 (Revisi): Pelayanan Mustahik mengajukan ulang permohonan ke antrean Kepala Bagian.
     */
    private function langkah1Ke2AjukanUlang(Permohonan $permohonan, User $user, array $data): Permohonan
    {
        $this->pastikanPeran($user, ['pelayanan_mustahik', 'admin'], 'pengajuan ulang permohonan');

        $catatanPerbaikan = trim((string) ($data['catatan'] ?? ''));
        $lama = $permohonan->only(['status_kode', 'status_publik', 'langkah_sekarang']);
        $this->tutupDisposisiAktif(
            $permohonan,
            $catatanPerbaikan !== '' ? $catatanPerbaikan : 'Diajukan ulang oleh Pelayanan Mustahik.',
            $permohonan->nominal_diajukan,
        );

        $permohonan->forceFill([
            'status_kode' => 'diajukan',
            'status_publik' => Permohonan::statusPublikUntuk('diajukan'),
            'langkah_sekarang' => 2,
        ])->save();

        Disposisi::create([
            'nomor' => $this->penomoran->berikutnya('disposisi', now()),
            'permohonan_id' => $permohonan->id,
            'langkah' => 2,
            'status_dari' => 'revisi_pelayanan',
            'status_ke' => 'diajukan',
            'dari_user_id' => $user->id,
            'ke_peran' => 'kabag_pendis_pendag',
            'status' => 'aktif',
            'nominal_usulan' => $permohonan->nominal_diajukan,
            'instruksi' => $catatanPerbaikan !== '' ? $catatanPerbaikan : 'Permohonan diajukan ulang oleh Pelayanan Mustahik untuk ditelaah Kepala Bagian.',
            'created_by' => $user->id,
        ]);

        $ketInternal = 'Permohonan diajukan ulang oleh Pelayanan Mustahik ke Kepala Bagian.';
        if ($catatanPerbaikan !== '') {
            $ketInternal .= " Catatan: {$catatanPerbaikan}";
        }

        PermohonanStatusLog::create([
            'permohonan_id' => $permohonan->id,
            'status_kode' => 'diajukan',
            'status_publik' => 'diajukan',
            'judul_publik' => Permohonan::judulPublikUntuk('diajukan'),
            'keterangan_internal' => $ketInternal,
            'keterangan_publik' => 'Permohonan telah diperbarui dan kembali diperiksa oleh Kepala Bagian.',
            'user_id' => $user->id,
            'waktu' => now(),
        ]);

        $this->catatAudit(
            'langkah_1_ajukan_ulang',
            Permohonan::class,
            $permohonan->id,
            $lama,
            $permohonan->only(['status_kode', 'status_publik', 'langkah_sekarang']),
            $catatanPerbaikan !== '' ? $catatanPerbaikan : null,
        );

        $this->notifikasi->kirimKePeran(
            ['kabag_pendis_pendag'],
            'permohonan_revisi_diajukan',
            "Pengajuan Ulang {$permohonan->nomor}",
            'Permohonan revisi telah diajukan kembali dan menunggu telaah Kepala Bagian.',
            "/distribusi/permohonan/{$permohonan->id}",
            Permohonan::class,
            $permohonan->id,
        );

        return $permohonan->fresh(['disposisi', 'statusLog']);
    }

    /**
     * Tahap 2: Kepala Bagian Pendistribusian menetapkan Sumber Dana, Program/Kegiatan/Asnaf,
     * tujuan Wakil Ketua, dan meneruskan ke tahap Asesmen (Staff Pendis/Pendag).
     */
    private function langkah2Ke3KepalaBagian(Permohonan $permohonan, User $user, array $data): Permohonan
    {
        $this->pastikanPeran($user, ['kabag_pendis_pendag', 'admin'], 'telaah Kepala Bagian');

        $sumberDanaId = ! empty($data['sumber_dana_id']) ? (int) $data['sumber_dana_id'] : $permohonan->sumber_dana_id;
        if (! $sumberDanaId) {
            throw ValidationException::withMessages([
                'sumber_dana_id' => 'Sumber dana wajib ditentukan Kepala Bagian sebelum diteruskan ke proses asesmen.',
            ]);
        }

        $sumberDana = SumberDana::with('jenisDana')->findOrFail($sumberDanaId);
        $programId = ! empty($data['program_id']) ? (int) $data['program_id'] : $permohonan->program_id;
        $program = Program::findOrFail($programId);

        $kegiatanId = array_key_exists('kegiatan_id', $data)
            ? (! empty($data['kegiatan_id']) ? (int) $data['kegiatan_id'] : null)
            : $permohonan->kegiatan_id;

        if ($kegiatanId !== null) {
            $kegiatan = Kegiatan::findOrFail($kegiatanId);
            if ((int) $kegiatan->program_id !== (int) $program->id) {
                throw ValidationException::withMessages([
                    'kegiatan_id' => 'Kegiatan yang dipilih tidak cocok dengan program permohonan.',
                ]);
            }
        }

        $asnafId = array_key_exists('asnaf_id', $data)
            ? (! empty($data['asnaf_id']) ? (int) $data['asnaf_id'] : null)
            : $permohonan->asnaf_id;

        $wajibAsnaf = (bool) $sumberDana->jenisDana?->wajib_asnaf;
        if ($wajibAsnaf && ! $asnafId) {
            throw ValidationException::withMessages([
                'asnaf_id' => 'Asnaf wajib dipilih untuk sumber dana Zakat.',
            ]);
        }
        if (! $wajibAsnaf) {
            $asnafId = null;
        }

        $wakaTujuan = $data['waka_tujuan_peran'] ?? ($permohonan->waka_tujuan_peran ?: 'waka_2');
        $petugas = $this->validasiPetugasLapangan($data['petugas_lapangan_id'] ?? null);
        $petugasFinalId = $petugas?->id ?? $permohonan->petugas_lapangan_id;

        $roleStaf = $program->sub_bidang === 'pendayagunaan' ? 'staf_pendayagunaan' : 'staf_pendistribusian';
        if ($petugas?->hasRole('staf_pendayagunaan')) {
            $roleStaf = 'staf_pendayagunaan';
        } elseif ($petugas?->hasRole('staf_pendistribusian')) {
            $roleStaf = 'staf_pendistribusian';
        }

        $nominalUsulan = isset($data['nominal_usulan'])
            ? (int) $data['nominal_usulan']
            : ($permohonan->nominal_diajukan ?? null);
        $catatanKabag = trim((string) ($data['catatan'] ?? $data['catatan_asesmen'] ?? ''));

        $lama = $permohonan->only(['status_kode', 'langkah_sekarang', 'sumber_dana_id', 'program_id', 'kegiatan_id', 'asnaf_id', 'waka_tujuan_peran', 'petugas_lapangan_id']);
        $this->tutupDisposisiAktif($permohonan, $catatanKabag !== '' ? $catatanKabag : null, $nominalUsulan);

        $permohonan->forceFill([
            'status_kode' => 'asesmen',
            'status_publik' => Permohonan::statusPublikUntuk('asesmen'),
            'langkah_sekarang' => 3,
            'sumber_dana_id' => $sumberDana->id,
            'jenis_dana_id' => $sumberDana->jenis_dana_id,
            'via_upz' => array_key_exists('via_upz', $data) ? (bool) $data['via_upz'] : (bool) $permohonan->via_upz,
            'program_id' => $program->id,
            'sub_bidang' => $program->sub_bidang ?: $permohonan->sub_bidang,
            'kegiatan_id' => $kegiatanId,
            'asnaf_id' => $asnafId,
            'waka_tujuan_peran' => $wakaTujuan,
            'petugas_lapangan_id' => $petugasFinalId,
        ])->save();

        Disposisi::create([
            'nomor' => $this->penomoran->berikutnya('disposisi', now()),
            'permohonan_id' => $permohonan->id,
            'langkah' => 3,
            'status_dari' => 'diajukan',
            'status_ke' => 'asesmen',
            'dari_user_id' => $user->id,
            'ke_user_id' => $petugasFinalId,
            'ke_peran' => $roleStaf,
            'status' => 'aktif',
            'nominal_usulan' => $nominalUsulan,
            'instruksi' => $data['instruksi'] ?? "Sumber dana ditetapkan: {$sumberDana->nama}. Lakukan asesmen lapangan dan lengkapi catatan hasil verifikasi.",
            'created_by' => $user->id,
        ]);

        $ketInternal = "Kepala Bagian menetapkan sumber dana {$sumberDana->nama} dan meneruskan ke tahap Asesmen.";
        if ($catatanKabag !== '') {
            $ketInternal .= " Catatan: {$catatanKabag}";
        }

        PermohonanStatusLog::create([
            'permohonan_id' => $permohonan->id,
            'status_kode' => 'asesmen',
            'status_publik' => 'verifikasi',
            'judul_publik' => Permohonan::judulPublikUntuk('verifikasi'),
            'keterangan_internal' => $ketInternal,
            'keterangan_publik' => 'Permohonan diteruskan Kepala Bagian ke tim untuk proses asesmen.',
            'user_id' => $user->id,
            'waktu' => now(),
        ]);

        $this->catatAudit(
            'langkah_2_kabag',
            Permohonan::class,
            $permohonan->id,
            $lama,
            $permohonan->only(['status_kode', 'langkah_sekarang', 'sumber_dana_id', 'program_id', 'kegiatan_id', 'asnaf_id', 'waka_tujuan_peran', 'petugas_lapangan_id']),
        );

        $this->notifikasi->kirimKePeran(
            [$roleStaf],
            'asesmen_permohonan',
            "Asesmen {$permohonan->nomor}",
            'Permohonan siap dilakukan asesmen dan survei lapangan.',
            "/distribusi/permohonan/{$permohonan->id}",
            Permohonan::class,
            $permohonan->id,
        );

        return $permohonan->fresh(['disposisi', 'statusLog', 'sumberDana', 'kegiatan']);
    }

    /**
     * Tahap 3: Staff Pendis/Pendag (atau Kabag) melakukan asesmen lapangan, mengisi hasil asesmen,
     * mengunggah berkas asesmen opsional, dan meneruskan ke Wakil Ketua.
     */
    private function langkah3Ke4Asesmen(Permohonan $permohonan, User $user, array $data): Permohonan
    {
        $bolehStafDitugaskan = $permohonan->petugas_lapangan_id === $user->id
            && $user->hasAnyRole(['staf_pendistribusian', 'staf_pendayagunaan']);

        if (! $bolehStafDitugaskan) {
            $this->pastikanPeran($user, ['staf_pendistribusian', 'staf_pendayagunaan', 'kabag_pendis_pendag', 'admin'], 'proses asesmen');
        }

        $catatanAsesmen = trim((string) ($data['catatan_asesmen'] ?? $data['catatan'] ?? ''));
        if ($catatanAsesmen === '') {
            throw ValidationException::withMessages([
                'catatan_asesmen' => 'Hasil asesmen wajib diisi sebelum diteruskan ke Wakil Ketua.',
            ]);
        }

        $nominalUsulan = isset($data['nominal_usulan'])
            ? (int) $data['nominal_usulan']
            : ($permohonan->nominal_diajukan ?? null);

        $wakaTujuan = $permohonan->waka_tujuan_peran ?: 'waka_2';
        $labelWaka = config("sisfozis.peran.{$wakaTujuan}.nama", 'Wakil Ketua');
        $lama = $permohonan->only(['status_kode', 'langkah_sekarang', 'catatan_asesmen']);
        $this->tutupDisposisiAktif($permohonan, $catatanAsesmen, $nominalUsulan);

        $permohonan->forceFill([
            'status_kode' => 'disposisi_waka',
            'status_publik' => Permohonan::statusPublikUntuk('disposisi_waka'),
            'langkah_sekarang' => 4,
            'catatan_asesmen' => $catatanAsesmen,
            'petugas_lapangan_id' => $permohonan->petugas_lapangan_id ?? $user->id,
        ])->save();

        foreach ($data['berkas_asesmen'] ?? [] as $file) {
            if (! $file instanceof UploadedFile) {
                continue;
            }
            $berkasPrivat = $this->berkasService->unggah($file, 'permohonan', [
                'entitas_tipe' => Permohonan::class,
                'entitas_id' => $permohonan->id,
                'bidang_kode' => 'distribusi',
            ]);

            PermohonanDokumen::create([
                'permohonan_id' => $permohonan->id,
                'kategori' => 'asesmen',
                'jenis_dokumen_id' => null,
                'berkas_privat_id' => $berkasPrivat->id,
                'keterangan' => 'Lampiran hasil asesmen',
                'created_by' => $user->id,
            ]);
        }

        Disposisi::create([
            'nomor' => $this->penomoran->berikutnya('disposisi', now()),
            'permohonan_id' => $permohonan->id,
            'langkah' => 4,
            'status_dari' => 'asesmen',
            'status_ke' => 'disposisi_waka',
            'dari_user_id' => $user->id,
            'ke_peran' => $wakaTujuan,
            'status' => 'aktif',
            'nominal_usulan' => $nominalUsulan,
            'instruksi' => $data['instruksi'] ?? "Hasil asesmen selesai. Mohon arahan dan usulan besaran dari {$labelWaka}.",
            'created_by' => $user->id,
        ]);

        $ketInternal = $catatanAsesmen;

        PermohonanStatusLog::create([
            'permohonan_id' => $permohonan->id,
            'status_kode' => 'disposisi_waka',
            'status_publik' => 'disposisi',
            'judul_publik' => Permohonan::judulPublikUntuk('disposisi'),
            'keterangan_internal' => $ketInternal,
            'keterangan_publik' => 'Proses asesmen selesai dan sedang ditelaah Wakil Ketua.',
            'user_id' => $user->id,
            'waktu' => now(),
        ]);

        $this->catatAudit('langkah_3_asesmen', Permohonan::class, $permohonan->id, $lama, $permohonan->only(['status_kode', 'langkah_sekarang', 'catatan_asesmen']));
        $this->notifikasi->kirimKePeran(
            [$wakaTujuan],
            'disposisi_waka',
            "Disposisi {$permohonan->nomor}",
            "Hasil asesmen siap ditinjau oleh {$labelWaka}.",
            "/distribusi/permohonan/{$permohonan->id}",
            Permohonan::class,
            $permohonan->id,
        );

        return $permohonan->fresh(['disposisi', 'statusLog', 'berkasAsesmen.berkasPrivat']);
    }

    /**
     * Tahap 4: Wakil Ketua memberi disposisi dan usulan besaran bantuan, lalu meneruskan ke Ketua.
     */
    private function langkah4Ke5WakilKetua(Permohonan $permohonan, User $user, array $data): Permohonan
    {
        $wakaTarget = $permohonan->waka_tujuan_peran ?: 'waka_2';
        $this->pastikanPeran($user, [$wakaTarget, 'admin'], 'disposisi Wakil Ketua');

        $nominalUsulan = (int) ($data['nominal_usulan'] ?? 0);
        if ($nominalUsulan < 1) {
            throw ValidationException::withMessages([
                'nominal_usulan' => 'Nominal usulan bantuan wajib diisi lebih dari Rp 0.',
            ]);
        }

        $lama = $permohonan->only(['status_kode', 'langkah_sekarang']);
        $this->tutupDisposisiAktif($permohonan, $data['catatan'] ?? null);

        $permohonan->forceFill([
            'status_kode' => 'acc_ketua',
            'status_publik' => Permohonan::statusPublikUntuk('acc_ketua'),
            'langkah_sekarang' => 5,
        ])->save();

        Disposisi::create([
            'nomor' => $this->penomoran->berikutnya('disposisi', now()),
            'permohonan_id' => $permohonan->id,
            'langkah' => 5,
            'status_dari' => 'disposisi_waka',
            'status_ke' => 'acc_ketua',
            'dari_user_id' => $user->id,
            'ke_peran' => 'ketua',
            'status' => 'aktif',
            'nominal_usulan' => $nominalUsulan,
            'instruksi' => $data['instruksi'] ?? 'Mohon persetujuan (ACC) besaran bantuan dari Ketua.',
            'created_by' => $user->id,
        ]);

        PermohonanStatusLog::create([
            'permohonan_id' => $permohonan->id,
            'status_kode' => 'acc_ketua',
            'status_publik' => 'acc_pimpinan',
            'judul_publik' => Permohonan::judulPublikUntuk('acc_pimpinan'),
            'keterangan_internal' => 'Usulan bantuan Rp '.number_format($nominalUsulan, 0, ',', '.').' diteruskan ke Ketua.',
            'keterangan_publik' => 'Usulan bantuan sudah dibahas Wakil Ketua dan menunggu persetujuan Ketua.',
            'user_id' => $user->id,
            'waktu' => now(),
        ]);

        $this->catatAudit('langkah_4_waka', Permohonan::class, $permohonan->id, $lama, ['status_kode' => 'acc_ketua', 'nominal_usulan' => $nominalUsulan]);
        $this->notifikasi->kirimKePeran(
            ['ketua'],
            'acc_ketua',
            "Menunggu ACC Ketua {$permohonan->nomor}",
            'Usulan bantuan Rp '.number_format($nominalUsulan, 0, ',', '.').' siap disetujui Ketua.',
            "/distribusi/permohonan/{$permohonan->id}",
            Permohonan::class,
            $permohonan->id,
        );

        return $permohonan->fresh(['disposisi', 'statusLog']);
    }

    /**
     * Tahap 5: Ketua menyetujui (ACC) besaran bantuan dan meneruskan ke Staff Pendis/Pendag.
     */
    private function langkah5Ke6AccKetua(Permohonan $permohonan, User $user, array $data): Permohonan
    {
        $this->pastikanPeran($user, ['ketua', 'admin'], 'ACC Ketua');

        // Maker-checker: Ketua yang meng-ACC bukan pengaju besaran (Waka) maupun pembuat permohonan awal.
        $ajuanWaka = Disposisi::query()
            ->where('permohonan_id', $permohonan->id)
            ->where('langkah', 5)
            ->where('status_dari', 'disposisi_waka')
            ->where('status_ke', 'acc_ketua')
            ->latest('id')
            ->first();

        if ($ajuanWaka?->dari_user_id) {
            $this->makerChecker->pastikanBukanPembuat($ajuanWaka->dari_user_id, $user, 'usulan besaran bantuan', izinkanAdmin: true);
        }
        $this->makerChecker->pastikanBukanPembuat($permohonan->created_by, $user, 'permohonan bantuan ini', izinkanAdmin: true);

        $nominalDisetujui = (int) ($data['nominal_disetujui'] ?? 0);
        if ($nominalDisetujui < 1) {
            throw ValidationException::withMessages([
                'nominal_disetujui' => 'Nominal ACC Ketua wajib diisi lebih dari Rp 0.',
            ]);
        }

        $petugas = $this->validasiPetugasLapangan($data['petugas_lapangan_id'] ?? null);
        $lama = $permohonan->only(['status_kode', 'status_publik', 'langkah_sekarang', 'nominal_disetujui', 'kesiapan_keuangan']);
        $this->tutupDisposisiAktif($permohonan, $data['catatan'] ?? null);

        $roleStaf = $permohonan->sub_bidang === 'pendayagunaan' ? 'staf_pendayagunaan' : 'staf_pendistribusian';
        $petugasFinalId = $petugas?->id ?? $permohonan->petugas_lapangan_id;
        if ($petugas?->hasRole('staf_pendayagunaan')) {
            $roleStaf = 'staf_pendayagunaan';
        } elseif ($petugas?->hasRole('staf_pendistribusian')) {
            $roleStaf = 'staf_pendistribusian';
        }

        $permohonan->forceFill([
            'status_kode' => 'proses_staf',
            'status_publik' => Permohonan::statusPublikUntuk('proses_staf'),
            'langkah_sekarang' => 6,
            'nominal_disetujui' => $nominalDisetujui,
            'nominal_disetujui_awal' => $nominalDisetujui,
            'petugas_lapangan_id' => $petugasFinalId,
            'kesiapan_keuangan' => 'diminta',
        ])->save();

        Disposisi::create([
            'nomor' => $this->penomoran->berikutnya('disposisi', now()),
            'permohonan_id' => $permohonan->id,
            'langkah' => 6,
            'status_dari' => 'acc_ketua',
            'status_ke' => 'proses_staf',
            'dari_user_id' => $user->id,
            'ke_user_id' => $petugasFinalId,
            'ke_peran' => $roleStaf,
            'status' => 'aktif',
            'nominal_usulan' => $nominalDisetujui,
            'instruksi' => $data['instruksi'] ?? 'Ajukan permintaan dana Rp '.number_format($nominalDisetujui, 0, ',', '.').' ke Bagian Keuangan lalu tandai Dana Tersedia.',
            'created_by' => $user->id,
        ]);

        PermohonanStatusLog::create([
            'permohonan_id' => $permohonan->id,
            'status_kode' => 'proses_staf',
            'status_publik' => 'disetujui',
            'judul_publik' => Permohonan::judulPublikUntuk('disetujui'),
            'keterangan_internal' => 'ACC Ketua Rp '.number_format($nominalDisetujui, 0, ',', '.').'. Staff menindaklanjuti permintaan dana ke Keuangan.',
            'keterangan_publik' => 'Permohonan disetujui Ketua dan masuk tahap penyiapan dana.',
            'user_id' => $user->id,
            'waktu' => now(),
        ]);

        $nominalFormatted = number_format($nominalDisetujui, 0, ',', '.');

        $this->catatAudit('langkah_5_acc_ketua', Permohonan::class, $permohonan->id, $lama, $permohonan->only(['status_kode', 'nominal_disetujui', 'kesiapan_keuangan']));
        $this->notifikasi->kirimKePeran(
            [$roleStaf],
            'proses_staf',
            "Tindak Lanjut Dana {$permohonan->nomor}",
            "Permohonan sudah di-ACC Ketua sebesar Rp {$nominalFormatted}. Silakan koordinasikan pencairan dana ke Keuangan.",
            "/distribusi/permohonan/{$permohonan->id}",
            Permohonan::class,
            $permohonan->id,
            $user->id,
        );
        $this->notifikasi->kirimKePeran(
            ['keuangan', 'kabag_pkp'],
            'keuangan_permintaan_dana',
            "Permintaan Dana Bantuan {$permohonan->nomor}",
            "Permohonan telah di-ACC Ketua sebesar Rp {$nominalFormatted}. Silakan proses penyerahan dana melalui Pengeluaran Kas.",
            "/distribusi/permohonan/{$permohonan->id}",
            Permohonan::class,
            $permohonan->id,
            $user->id,
        );

        return $permohonan->fresh(['disposisi', 'statusLog']);
    }

    /**
     * Opsional pada Tahap 6: Staff mencatat pengajuan berkas permintaan dana ke Bagian Keuangan.
     */
    private function catatPermintaanKeuangan(Permohonan $permohonan, User $user, array $data): Permohonan
    {
        $this->pastikanPeran($user, ['staf_pendistribusian', 'staf_pendayagunaan', 'kabag_pendis_pendag', 'admin'], 'permintaan dana ke Keuangan');

        if ($permohonan->status_kode !== 'proses_staf') {
            throw ValidationException::withMessages([
                'status_kode' => 'Permintaan dana ke Bagian Keuangan hanya dicatat pada tahap Staf Pendistribusian & Pendayagunaan.',
            ]);
        }

        $catatanPengajuan = trim((string) ($data['catatan'] ?? ''));
        $pesanLog = $catatanPengajuan !== ''
            ? $catatanPengajuan
            : 'Staf mengajukan permintaan pencairan dana ke Bagian Keuangan.';

        PermohonanStatusLog::create([
            'permohonan_id' => $permohonan->id,
            'status_kode' => 'proses_staf',
            'status_publik' => 'disetujui',
            'judul_publik' => Permohonan::judulPublikUntuk('disetujui'),
            'keterangan_internal' => $pesanLog,
            'keterangan_publik' => 'Pengajuan pencairan dana sedang diproses bersama Bagian Keuangan.',
            'user_id' => $user->id,
            'waktu' => now(),
        ]);

        $this->catatAudit('catat_permintaan_keuangan', Permohonan::class, $permohonan->id, null, ['aksi' => 'catat_permintaan'], $catatanPengajuan !== '' ? $catatanPengajuan : null);

        $this->notifikasi->kirimKePeran(
            ['keuangan', 'kabag_pkp'],
            'keuangan_pengingat_dana',
            "Pengajuan Dana {$permohonan->nomor}",
            $pesanLog,
            "/distribusi/permohonan/{$permohonan->id}",
            Permohonan::class,
            $permohonan->id,
            $user->id,
        );

        return $permohonan->fresh(['disposisi', 'statusLog']);
    }

    /**
     * Tahap 7: Pelayanan Mustahik menyelesaikan pencairan dengan data Realisasi, Tanggal Realisasi,
     * Nama Penerima (3 opsi), dan Upload Dokumentasi, sekaligus menerbitkan catatan penyaluran otomatis.
     */
    private function langkah7SelesaiPencairan(Permohonan $permohonan, User $user, array $data): Permohonan
    {
        $this->pastikanPeran($user, ['pelayanan_mustahik', 'admin'], 'pencairan bantuan Pelayanan Mustahik');

        if ($permohonan->tambahanDanaAktif()->exists()) {
            throw ValidationException::withMessages([
                'nominal_realisasi' => 'Realisasi bantuan dikunci selama pengajuan Tambahan Dana (Adendum) masih aktif. Selesaikan atau batalkan adendum terlebih dahulu.',
            ]);
        }

        $pengeluaranFinalList = $permohonan->pengeluaranKasFinalList()->get();
        $adaPengeluaranFinal = $pengeluaranFinalList->isNotEmpty();
        $totalDanaDiserahkan = (int) $pengeluaranFinalList->sum('jumlah');
        $nominalDefault = $adaPengeluaranFinal
            ? $totalDanaDiserahkan
            : ($permohonan->nominal_disetujui ?? $permohonan->nominal_diajukan ?? 0);

        $nominalRealisasi = (int) ($data['nominal_realisasi'] ?? $nominalDefault);
        if ($nominalRealisasi < 1) {
            throw ValidationException::withMessages([
                'nominal_realisasi' => 'Nominal realisasi bantuan wajib diisi lebih dari Rp 0.',
            ]);
        }

        if ($adaPengeluaranFinal && $nominalRealisasi > $totalDanaDiserahkan) {
            $batasFormatted = number_format($totalDanaDiserahkan, 0, ',', '.');
            throw ValidationException::withMessages([
                'nominal_realisasi' => "Nominal realisasi tidak boleh melebihi total dana yang diserahkan Bagian Keuangan (Rp {$batasFormatted}). Silakan ajukan Tambahan Dana (Adendum) terlebih dahulu.",
            ]);
        }

        $sisaDana = $adaPengeluaranFinal ? max(0, $totalDanaDiserahkan - $nominalRealisasi) : 0;
        $catatanInput = trim((string) ($data['catatan'] ?? ''));

        if ($sisaDana > 0 && mb_strlen($catatanInput) < 5) {
            throw ValidationException::withMessages([
                'catatan' => 'Catatan alasan selisih wajib diisi minimal 5 karakter apabila nominal realisasi lebih kecil dari dana yang diserahkan Bagian Keuangan.',
            ]);
        }

        $tanggalRealisasi = ! empty($data['tanggal_realisasi'])
            ? Carbon::parse($data['tanggal_realisasi'])->toDateString()
            : Carbon::today()->toDateString();

        $terkunciBa = BeritaAcaraPenyaluran::query()
            ->whereDate('tanggal', $tanggalRealisasi)
            ->where('status', 'final')
            ->exists();

        if ($terkunciBa) {
            throw ValidationException::withMessages([
                'tanggal_realisasi' => 'Tanggal realisasi ini sudah dikunci Berita Acara Penyaluran final. Batalkan berita acara tersebut atau pilih tanggal lain.',
            ]);
        }

        $tipePenerima = $data['penerima_bantuan_tipe'] ?? 'penerima_manfaat';
        $namaPenerimaInput = trim((string) ($data['penerima_bantuan_nama'] ?? ''));
        $hubunganInput = trim((string) ($data['penerima_bantuan_hubungan'] ?? ''));

        if ($tipePenerima === 'orang_lain' && $namaPenerimaInput === '') {
            throw ValidationException::withMessages([
                'penerima_bantuan_nama' => 'Nama penerima wajib diisi apabila bantuan diambil oleh orang lain.',
            ]);
        }

        $namaPenerimaFinal = match ($tipePenerima) {
            'pemohon' => $permohonan->namaPemohonEfektif() ?? $permohonan->mustahik?->nama ?? 'Pemohon',
            'orang_lain' => $namaPenerimaInput,
            default => $permohonan->mustahik?->nama ?? $permohonan->namaPemohonEfektif() ?? 'Penerima Manfaat',
        };

        $hubunganFinal = match ($tipePenerima) {
            'pemohon' => $permohonan->pemohon_hubungan ?: 'Pemohon',
            'orang_lain' => $hubunganInput !== '' ? $hubunganInput : 'Kuasa / Perwakilan',
            default => 'Penerima Manfaat Langsung',
        };

        $metode = ! empty($data['metode_bayar_id'])
            ? MetodeBayar::where('aktif', true)->find($data['metode_bayar_id'])
            : MetodeBayar::where('aktif', true)->where('kode', 'TUNAI')->first() ?? MetodeBayar::where('aktif', true)->whereIn('kode', MetodeBayar::KODE_PENCAIRAN)->orderBy('id')->first();

        if (! $metode || ! in_array($metode->kode, MetodeBayar::KODE_PENCAIRAN, true)) {
            throw ValidationException::withMessages([
                'metode_bayar_id' => 'Metode penyerahan pencairan hanya boleh Tunai atau Transfer Bank.',
            ]);
        }

        $berkasDokumentasi = array_values(array_filter(
            $data['dokumentasi'] ?? [],
            fn ($file): bool => $file instanceof UploadedFile,
        ));

        if ($metode->kode === 'TRANSFER' && $berkasDokumentasi === []) {
            throw ValidationException::withMessages([
                'dokumentasi' => 'Metode Transfer Bank wajib mengunggah minimal 1 berkas bukti transfer.',
            ]);
        }

        $lama = $permohonan->only(['status_kode', 'status_publik', 'langkah_sekarang', 'nominal_realisasi', 'tanggal_realisasi']);
        $this->tutupDisposisiAktif($permohonan, $data['catatan'] ?? "Bantuan dicairkan kepada {$namaPenerimaFinal}.", $nominalRealisasi);

        $permohonan->forceFill([
            'status_kode' => 'dicairkan',
            'status_publik' => Permohonan::statusPublikUntuk('dicairkan'),
            'langkah_sekarang' => 7,
            'nominal_realisasi' => $nominalRealisasi,
            'sisa_dana_nominal' => $sisaDana,
            'sisa_dana_status' => $sisaDana > 0 ? 'menunggu_pengembalian' : 'tidak_ada',
            'tanggal_realisasi' => $tanggalRealisasi,
            'penerima_bantuan_tipe' => $tipePenerima,
            'penerima_bantuan_nama' => $namaPenerimaFinal,
            'penerima_bantuan_hubungan' => $hubunganFinal,
        ])->save();

        foreach ($berkasDokumentasi as $file) {
            $berkasPrivat = $this->berkasService->unggah($file, 'permohonan', [
                'entitas_tipe' => Permohonan::class,
                'entitas_id' => $permohonan->id,
                'bidang_kode' => 'distribusi',
            ]);

            PermohonanDokumen::create([
                'permohonan_id' => $permohonan->id,
                'kategori' => 'dokumentasi',
                'jenis_dokumen_id' => null,
                'berkas_privat_id' => $berkasPrivat->id,
                'keterangan' => $metode->kode === 'TRANSFER' ? 'Bukti transfer & dokumentasi pencairan bantuan' : 'Dokumentasi pencairan bantuan',
                'created_by' => $user->id,
            ]);
        }

        $catatanLogInternal = $catatanInput !== ''
            ? $catatanInput
            : 'Bantuan sebesar Rp '.number_format($nominalRealisasi, 0, ',', '.')." dicairkan kepada {$namaPenerimaFinal} ({$hubunganFinal}).";

        if ($sisaDana > 0 && $adaPengeluaranFinal) {
            $diserahkanFormatted = number_format($totalDanaDiserahkan, 0, ',', '.');
            $sisaFormatted = number_format($sisaDana, 0, ',', '.');
            $catatanLogInternal .= " Selisih sisa dana sebesar Rp {$sisaFormatted} dari total dana Rp {$diserahkanFormatted} menunggu pengembalian tunai ke Bagian Keuangan.";
        }

        PermohonanStatusLog::create([
            'permohonan_id' => $permohonan->id,
            'status_kode' => 'dicairkan',
            'status_publik' => 'dicairkan',
            'judul_publik' => Permohonan::judulPublikUntuk('dicairkan'),
            'keterangan_internal' => $catatanLogInternal,
            'keterangan_publik' => 'Bantuan sudah dicairkan dan diterima oleh penerima manfaat.',
            'user_id' => $user->id,
            'waktu' => now(),
        ]);

        $this->catatAudit(
            'langkah_7_dicairkan',
            Permohonan::class,
            $permohonan->id,
            $lama,
            [
                ...$permohonan->only(['status_kode', 'nominal_realisasi', 'tanggal_realisasi', 'penerima_bantuan_tipe', 'penerima_bantuan_nama']),
                'sisa_uang_muka' => $sisaDana,
            ],
            $data['catatan'] ?? null,
        );

        $this->terbitkanPenyaluran($permohonan, $user, $data, $nominalRealisasi, $tanggalRealisasi, $metode);

        if ($sisaDana > 0 && $adaPengeluaranFinal) {
            $realisasiFormatted = number_format($nominalRealisasi, 0, ',', '.');
            $diserahkanFormatted = number_format($totalDanaDiserahkan, 0, ',', '.');
            $sisaFormatted = number_format($sisaDana, 0, ',', '.');

            $this->notifikasi->kirimKePeran(
                ['keuangan', 'kabag_pkp'],
                'pengembalian_sisa_dana',
                "Pengembalian Sisa Dana {$permohonan->nomor}",
                "Realisasi bantuan Rp {$realisasiFormatted} lebih kecil dari total dana diserahkan (Rp {$diserahkanFormatted}). Sisa Rp {$sisaFormatted} menunggu pengembalian tunai ke Bagian Keuangan.",
                '/pkp/keuangan/pengeluaran?tab=pengembalian',
                Permohonan::class,
                $permohonan->id,
                $user->id,
            );
        }

        if ($permohonan->created_by && $permohonan->created_by !== $user->id) {
            $this->notifikasi->kirimKeUser(
                $permohonan->created_by,
                'permohonan_selesai',
                "Permohonan {$permohonan->nomor} Dicairkan",
                'Bantuan Rp '.number_format($nominalRealisasi, 0, ',', '.')." sudah diserahkan kepada {$namaPenerimaFinal}.",
                "/distribusi/permohonan/{$permohonan->id}",
                Permohonan::class,
                $permohonan->id,
            );
        }

        return $permohonan->fresh(['disposisi', 'statusLog', 'dokumentasi.berkasPrivat']);
    }

    private function terbitkanPenyaluran(
        Permohonan $permohonan,
        User $user,
        array $data,
        int $nominal,
        string $tanggal,
        ?MetodeBayar $metode = null,
    ): Penyaluran {
        $sumberId = ! empty($data['sumber_dana_id']) ? (int) $data['sumber_dana_id'] : $permohonan->sumber_dana_id;
        $sumber = $sumberId
            ? SumberDana::with('jenisDana')->find($sumberId)
            : SumberDana::with('jenisDana')
                ->where('aktif', true)
                ->when($permohonan->jenis_dana_id, fn ($q) => $q->where('jenis_dana_id', $permohonan->jenis_dana_id))
                ->orderBy('id')
                ->first();

        if (! $sumber || ($permohonan->jenis_dana_id && (int) $sumber->jenis_dana_id !== (int) $permohonan->jenis_dana_id)) {
            throw ValidationException::withMessages([
                'sumber_dana_id' => 'Pilih sumber dana yang sesuai dengan jenis dana permohonan.',
            ]);
        }

        $wajibAsnaf = (bool) $sumber->jenisDana?->wajib_asnaf;
        if ($wajibAsnaf && ! $permohonan->asnaf_id) {
            throw ValidationException::withMessages([
                'sumber_dana_id' => 'Asnaf wajib terisi pada permohonan bersumber dana Zakat.',
            ]);
        }

        $bentuk = isset($data['bentuk_bantuan_id'])
            ? BentukBantuan::find($data['bentuk_bantuan_id'])
            : BentukBantuan::where('aktif', true)->where('kode', '!=', 'BARANG')->orderBy('id')->first();

        $metode ??= ! empty($data['metode_bayar_id'])
            ? MetodeBayar::where('aktif', true)->find($data['metode_bayar_id'])
            : MetodeBayar::where('aktif', true)->where('kode', 'TUNAI')->first() ?? MetodeBayar::where('aktif', true)->whereIn('kode', MetodeBayar::KODE_PENCAIRAN)->orderBy('id')->first();

        if (! $bentuk || ! $metode || ! in_array($metode->kode, MetodeBayar::KODE_PENCAIRAN, true)) {
            throw ValidationException::withMessages([
                'metode_bayar_id' => 'Master bentuk bantuan atau metode bayar pencairan tidak valid.',
            ]);
        }

        $penyaluran = Penyaluran::query()
            ->where('permohonan_id', $permohonan->id)
            ->whereIn('status', ['draft', 'disetujui', 'dicairkan'])
            ->lockForUpdate()
            ->latest('id')
            ->first();

        if ($penyaluran?->status === 'dicairkan') {
            return $penyaluran;
        }

        $hasilSaldo = $this->saldoService->periksaKecukupanSumberDana($sumber->id, $nominal, $permohonan->id);
        $peringatan = $hasilSaldo['peringatan'];
        $lama = $penyaluran?->only(['status']);
        $catatan = $data['catatan'] ?? "Pencairan bantuan permohonan {$permohonan->nomor} kepada {$permohonan->penerima_bantuan_nama}.";

        if ($penyaluran) {
            $penyaluran->forceFill([
                'nomor' => $penyaluran->nomor ?: $this->penomoran->berikutnya('penyaluran', Carbon::parse($tanggal)),
                'tanggal' => $tanggal,
                'status' => 'dicairkan',
                'metode_bayar_id' => $metode->id,
                'rekening_id' => $data['rekening_id'] ?? null,
                'disetujui_oleh' => $penyaluran->disetujui_oleh ?? $user->id,
                'disetujui_at' => $penyaluran->disetujui_at ?? now(),
                'dicairkan_oleh' => $user->id,
                'dicairkan_at' => now(),
                'peringatan_saldo' => $peringatan,
                'catatan' => $catatan,
            ])->save();
        } else {
            $penyaluran = Penyaluran::create([
                'nomor' => $this->penomoran->berikutnya('penyaluran', Carbon::parse($tanggal)),
                'tanggal' => $tanggal,
                'status' => 'dicairkan',
                'permohonan_id' => $permohonan->id,
                'mustahik_id' => $permohonan->mustahik_id,
                'program_id' => $permohonan->program_id,
                'sub_bidang' => $permohonan->sub_bidang ?: 'pendistribusian',
                'metode_bayar_id' => $metode->id,
                'rekening_id' => $data['rekening_id'] ?? null,
                'petugas_id' => $permohonan->petugas_lapangan_id ?? $user->id,
                'disetujui_oleh' => $user->id,
                'disetujui_at' => now(),
                'dicairkan_oleh' => $user->id,
                'dicairkan_at' => now(),
                'peringatan_saldo' => $peringatan,
                'catatan' => $catatan,
                'created_by' => $user->id,
            ]);

            PenyaluranItem::create([
                'penyaluran_id' => $penyaluran->id,
                'sumber_dana_id' => $sumber->id,
                'asnaf_id' => $wajibAsnaf ? $permohonan->asnaf_id : null,
                'bentuk_bantuan_id' => $bentuk->id,
                'jumlah' => $nominal,
                'created_by' => $user->id,
            ]);
        }

        $this->catatAudit(
            'terbit_dari_permohonan',
            Penyaluran::class,
            $penyaluran->id,
            $lama,
            $penyaluran->only(['nomor', 'status', 'permohonan_id', 'tanggal']),
            "Pencairan permohonan {$permohonan->nomor}",
        );

        app(GeneratorJurnalService::class)->buatUntukPenyaluran($penyaluran);

        return $penyaluran;
    }
}
