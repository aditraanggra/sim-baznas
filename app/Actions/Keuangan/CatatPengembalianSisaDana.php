<?php

namespace App\Actions\Keuangan;

use App\Actions\Action;
use App\Models\Coa;
use App\Models\Concerns\MencatatAudit;
use App\Models\KeuanganPengaturan;
use App\Models\MetodeBayar;
use App\Models\PengembalianSisaDana;
use App\Models\Permohonan;
use App\Models\PermohonanStatusLog;
use App\Models\User;
use App\Services\BerkasPrivatService;
use App\Services\Keuangan\AksesKeuanganService;
use App\Services\Keuangan\BkuService;
use App\Services\NotifikasiService;
use App\Services\PenomoranService;
use Carbon\Carbon;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CatatPengembalianSisaDana extends Action
{
    use MencatatAudit;

    public function __construct(
        private readonly AksesKeuanganService $akses,
        private readonly BkuService $bku,
        private readonly PenomoranService $penomoran,
        private readonly BerkasPrivatService $berkas,
        private readonly NotifikasiService $notifikasi,
    ) {}

    public function jalankan(array $data): PengembalianSisaDana
    {
        $user = Auth::user();
        $this->akses->pastikanBolehKelola($user);

        if (! $user instanceof User) {
            throw new AuthorizationException('Pengguna harus login terlebih dahulu.');
        }

        $tervalidasi = validator($data, [
            'permohonan_id' => ['required', 'integer', 'exists:permohonan,id'],
            'tanggal' => ['required', 'date'],
            'penyetor' => ['required', 'string', 'min:2', 'max:160'],
            'keterangan' => ['nullable', 'string', 'max:2000'],
            'catatan' => ['nullable', 'string', 'max:2000'],
            'berkas_bukti' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:10240'],
        ], [
            'tanggal.required' => 'Tanggal penerimaan uang sisa wajib diisi.',
            'penyetor.required' => 'Nama penyetor uang sisa wajib diisi.',
        ])->validate();

        $this->bku->pastikanPeriodeTerbuka($tervalidasi['tanggal']);

        return DB::transaction(function () use ($tervalidasi, $data, $user): PengembalianSisaDana {
            $permohonan = Permohonan::with(['mustahik', 'sumberDana'])
                ->lockForUpdate()
                ->findOrFail((int) $tervalidasi['permohonan_id']);

            if (! $permohonan->adalahDicairkan() || ! $permohonan->menungguPengembalianSisa()) {
                throw ValidationException::withMessages([
                    'permohonan_id' => "Permohonan {$permohonan->nomor} tidak sedang menunggu pengembalian sisa dana.",
                ]);
            }

            $sudahFinal = PengembalianSisaDana::query()
                ->where('permohonan_id', $permohonan->id)
                ->where('status', PengembalianSisaDana::STATUS_FINAL)
                ->exists();

            if ($sudahFinal) {
                throw ValidationException::withMessages([
                    'permohonan_id' => "Pengembalian sisa dana untuk permohonan {$permohonan->nomor} sudah dicatat.",
                ]);
            }

            $jumlah = (int) $permohonan->sisa_dana_nominal;
            if ($jumlah < 1) {
                throw ValidationException::withMessages([
                    'permohonan_id' => "Permohonan {$permohonan->nomor} tidak memiliki nominal sisa dana.",
                ]);
            }

            $pengeluaranRef = $permohonan->pengeluaranKasFinal()->first();
            $danaKelompokId = $permohonan->sumberDana?->dana_kelompok_id ?? $pengeluaranRef?->dana_kelompok_id;
            if (! $danaKelompokId) {
                throw ValidationException::withMessages([
                    'permohonan_id' => "Kelompok dana pada permohonan {$permohonan->nomor} belum terisi.",
                ]);
            }

            $metodeTunai = MetodeBayar::where('kode', 'TUNAI')->where('aktif', true)->first()
                ?? MetodeBayar::where('aktif', true)->orderBy('id')->first();

            if (! $metodeTunai) {
                throw ValidationException::withMessages([
                    'metode_bayar_id' => 'Master metode bayar Tunai tidak ditemukan atau tidak aktif.',
                ]);
            }

            $coaKasId = KeuanganPengaturan::aktif()?->coa_kas_tunai_id
                ?? Coa::where('kode', '1101.01')->value('id')
                ?? Coa::where('sub_tipe', 'kas')->value('id');

            $berkasBuktiId = null;
            if (($data['berkas_bukti'] ?? null) instanceof UploadedFile) {
                $berkas = $this->berkas->unggah($data['berkas_bukti'], 'pengembalian_sisa_dana', [
                    'entitas_tipe' => PengembalianSisaDana::class,
                    'entitas_id' => null,
                    'bidang_kode' => 'pkp',
                ]);
                $berkasBuktiId = $berkas->id;
            }

            $penyetor = trim((string) $tervalidasi['penyetor']);
            $keterangan = ! empty($tervalidasi['keterangan'])
                ? trim((string) $tervalidasi['keterangan'])
                : "Pengembalian sisa dana bantuan permohonan {$permohonan->nomor} ({$permohonan->mustahik?->nama})";

            $nomor = $this->penomoran->berikutnyaTersedia(
                'pengembalian_sisa_dana',
                fn (string $kandidat) => PengembalianSisaDana::where('nomor', $kandidat)->exists(),
                Carbon::parse($tervalidasi['tanggal']),
            );

            $pengembalian = PengembalianSisaDana::create([
                'nomor' => $nomor,
                'permohonan_id' => $permohonan->id,
                'tanggal' => $tervalidasi['tanggal'],
                'jumlah' => $jumlah,
                'dana_kelompok_id' => (int) $danaKelompokId,
                'sumber_dana_id' => $permohonan->sumber_dana_id,
                'metode_bayar_id' => (int) $metodeTunai->id,
                'coa_kas_id' => $coaKasId ? (int) $coaKasId : null,
                'penyetor' => $penyetor,
                'keterangan' => $keterangan,
                'berkas_bukti_id' => $berkasBuktiId,
                'status' => PengembalianSisaDana::STATUS_FINAL,
                'diterima_oleh' => $user->id,
                'diterima_at' => now(),
                'catatan' => ! empty($tervalidasi['catatan']) ? trim((string) $tervalidasi['catatan']) : null,
                'created_by' => $user->id,
            ]);

            if ($pengembalian->berkasBukti) {
                $pengembalian->berkasBukti->update(['entitas_id' => $pengembalian->id]);
            }

            $lamaPermohonan = $permohonan->only(['sisa_dana_status']);
            $permohonan->forceFill([
                'sisa_dana_status' => 'selesai',
            ])->save();

            $jumlahFormatted = number_format($jumlah, 0, ',', '.');

            PermohonanStatusLog::create([
                'permohonan_id' => $permohonan->id,
                'status_kode' => $permohonan->status_kode,
                'status_publik' => Permohonan::statusPublikUntuk($permohonan->status_kode),
                'judul_publik' => 'Pengembalian Sisa Dana Diterima',
                'keterangan_internal' => "Bagian Keuangan menerima pengembalian sisa dana tunai {$nomor} sebesar Rp {$jumlahFormatted} dari {$penyetor}.",
                'keterangan_publik' => null,
                'user_id' => $user->id,
                'waktu' => now(),
            ]);

            $this->catatAudit(
                'terima_pengembalian_sisa',
                PengembalianSisaDana::class,
                $pengembalian->id,
                $lamaPermohonan,
                [
                    'nomor' => $nomor,
                    'permohonan_id' => $permohonan->id,
                    'jumlah' => $jumlah,
                    'penyetor' => $penyetor,
                    'sisa_dana_status' => 'selesai',
                ],
                $pengembalian->catatan,
            );

            $this->notifikasi->kirimKePeran(
                ['pelayanan_mustahik'],
                'pengembalian_sisa_selesai',
                "Sisa Dana {$permohonan->nomor} Diterima Keuangan",
                "Pengembalian sisa dana Rp {$jumlahFormatted} ({$nomor}) telah diterima tunai oleh Bagian Keuangan.",
                "/distribusi/permohonan/{$permohonan->id}",
                Permohonan::class,
                $permohonan->id,
                $user->id,
            );

            $roleStaf = $permohonan->sub_bidang === 'pendayagunaan' ? 'staf_pendayagunaan' : 'staf_pendistribusian';
            if ($permohonan->petugas_lapangan_id && (int) $permohonan->petugas_lapangan_id !== $user->id) {
                $this->notifikasi->kirimKeUser(
                    $permohonan->petugas_lapangan_id,
                    'pengembalian_sisa_selesai',
                    "Sisa Dana {$permohonan->nomor} Diterima Keuangan",
                    "Pengembalian sisa dana Rp {$jumlahFormatted} ({$nomor}) telah diterima tunai oleh Bagian Keuangan.",
                    "/distribusi/permohonan/{$permohonan->id}",
                    Permohonan::class,
                    $permohonan->id,
                );
            } else {
                $this->notifikasi->kirimKePeran(
                    [$roleStaf],
                    'pengembalian_sisa_selesai',
                    "Sisa Dana {$permohonan->nomor} Diterima Keuangan",
                    "Pengembalian sisa dana Rp {$jumlahFormatted} ({$nomor}) telah diterima tunai oleh Bagian Keuangan.",
                    "/distribusi/permohonan/{$permohonan->id}",
                    Permohonan::class,
                    $permohonan->id,
                    $user->id,
                );
            }

            return $pengembalian->fresh(['permohonan', 'danaKelompok', 'sumberDana', 'metodeBayar', 'diterimaOleh']);
        });
    }
}
