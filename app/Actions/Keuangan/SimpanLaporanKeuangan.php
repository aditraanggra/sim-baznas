<?php

namespace App\Actions\Keuangan;

use App\Actions\Action;
use App\Models\Concerns\MencatatAudit;
use App\Models\LaporanKeuangan;
use App\Services\BerkasPrivatService;
use App\Services\Keuangan\AksesKeuanganService;
use App\Services\Keuangan\LaporanPsak109Service;
use App\Services\PenomoranService;
use Carbon\Carbon;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class SimpanLaporanKeuangan extends Action
{
    use MencatatAudit;

    public function __construct(
        private readonly AksesKeuanganService $akses,
        private readonly LaporanPsak109Service $service,
        private readonly PenomoranService $penomoran,
        private readonly BerkasPrivatService $berkasService,
    ) {}

    public function jalankan(array $data): LaporanKeuangan
    {
        $user = Auth::user();
        $this->akses->pastikanBolehKelola($user);

        $id = ! empty($data['id']) ? (int) $data['id'] : null;
        $eksisting = $id ? LaporanKeuangan::findOrFail($id) : null;

        if ($eksisting && $eksisting->status !== LaporanKeuangan::STATUS_DRAFT) {
            throw ValidationException::withMessages([
                'status' => "Laporan keuangan berstatus {$eksisting->status} tidak dapat diubah. Buat revisi versi baru bila diperlukan.",
            ]);
        }

        $tervalidasi = validator($data, [
            'judul' => ['required', 'string', 'max:200'],
            'tahun' => ['required', 'integer', 'min:2020', 'max:2100'],
            'jenis_periode' => ['required', Rule::in(LaporanKeuangan::JENIS_PERIODE_LIST)],
            'bulan_awal' => ['required', 'integer', 'min:1', 'max:12'],
            'bulan_akhir' => ['required', 'integer', 'min:1', 'max:12', 'gte:bulan_awal'],
            'status_audit' => ['required', Rule::in([LaporanKeuangan::AUDIT_UNAUDITED, LaporanKeuangan::AUDIT_AUDITED])],
            'mode_kelompok' => ['required', Rule::in([LaporanKeuangan::MODE_LENGKAP_6, LaporanKeuangan::MODE_RINGKAS_PSAK_4])],
            'narasi_calk' => ['nullable', 'array'],
            'narasi_calk.gambaran_umum' => ['nullable', 'string', 'max:4000'],
            'narasi_calk.dasar_penyusunan' => ['nullable', 'string', 'max:4000'],
            'narasi_calk.kebijakan_akuntansi' => ['nullable', 'string', 'max:4000'],
            'narasi_calk.pengungkapan_nonhalal' => ['nullable', 'string', 'max:4000'],
            'narasi_calk.catatan_tambahan' => ['nullable', 'string', 'max:4000'],
            'berkas_audit' => ['nullable', 'file', 'mimes:pdf', 'max:10240'],
        ])->validate();

        $tahun = (int) $tervalidasi['tahun'];
        $bulanAwal = (int) $tervalidasi['bulan_awal'];
        $bulanAkhir = (int) $tervalidasi['bulan_akhir'];
        $periodeLabel = $this->service->labelPeriode($tahun, $tervalidasi['jenis_periode'], $bulanAwal, $bulanAkhir);
        $narasi = array_merge(
            LaporanPsak109Service::narasiCalkDefault(),
            array_filter($tervalidasi['narasi_calk'] ?? [], fn ($v) => is_string($v)),
        );

        return DB::transaction(function () use ($eksisting, $tervalidasi, $data, $tahun, $bulanAwal, $bulanAkhir, $periodeLabel, $narasi, $user): LaporanKeuangan {
            $berkasAuditId = $eksisting?->berkas_audit_eksternal_id;
            if (! empty($data['berkas_audit']) && $data['berkas_audit'] instanceof UploadedFile) {
                $berkas = $this->berkasService->unggah($data['berkas_audit'], 'laporan-keuangan-audit', [
                    'bidang_kode' => 'pkp',
                ]);
                $berkasAuditId = $berkas->id;
            }

            if ($tervalidasi['status_audit'] === LaporanKeuangan::AUDIT_UNAUDITED) {
                $berkasAuditId = null;
            }

            if ($eksisting) {
                $lama = $eksisting->only(['judul', 'tahun', 'jenis_periode', 'bulan_awal', 'bulan_akhir', 'status_audit', 'mode_kelompok']);
                $eksisting->update([
                    'judul' => trim((string) $tervalidasi['judul']),
                    'tahun' => $tahun,
                    'jenis_periode' => $tervalidasi['jenis_periode'],
                    'bulan_awal' => $bulanAwal,
                    'bulan_akhir' => $bulanAkhir,
                    'periode_label' => $periodeLabel,
                    'status_audit' => $tervalidasi['status_audit'],
                    'mode_kelompok' => $tervalidasi['mode_kelompok'],
                    'narasi_calk' => $narasi,
                    'berkas_audit_eksternal_id' => $berkasAuditId,
                ]);

                $this->catatAudit('ubah_laporan_keuangan', LaporanKeuangan::class, $eksisting->id, $lama, [
                    'judul' => $eksisting->judul,
                    'status_audit' => $eksisting->status_audit,
                    'mode_kelompok' => $eksisting->mode_kelompok,
                ]);

                return $eksisting->fresh();
            }

            $tanggalAcuan = Carbon::create($tahun, $bulanAkhir, 1)->endOfMonth();
            $nomor = $this->penomoran->berikutnyaTersedia(
                'laporan_keuangan',
                fn (string $k) => LaporanKeuangan::where('nomor', $k)->exists(),
                $tanggalAcuan,
            );

            $laporan = LaporanKeuangan::create($this->denganPembuat([
                'nomor' => $nomor,
                'judul' => trim((string) $tervalidasi['judul']),
                'tahun' => $tahun,
                'jenis_periode' => $tervalidasi['jenis_periode'],
                'bulan_awal' => $bulanAwal,
                'bulan_akhir' => $bulanAkhir,
                'periode_label' => $periodeLabel,
                'status_audit' => $tervalidasi['status_audit'],
                'mode_kelompok' => $tervalidasi['mode_kelompok'],
                'status' => LaporanKeuangan::STATUS_DRAFT,
                'versi' => 1,
                'narasi_calk' => $narasi,
                'berkas_audit_eksternal_id' => $berkasAuditId,
                'created_by' => $user->id,
            ]));

            $this->catatAudit('buat_laporan_keuangan', LaporanKeuangan::class, $laporan->id, null, [
                'nomor' => $laporan->nomor,
                'periode_label' => $laporan->periode_label,
                'status_audit' => $laporan->status_audit,
            ]);

            return $laporan;
        });
    }
}
