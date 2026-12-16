<?php

namespace App\Actions\Keuangan;

use App\Actions\Action;
use App\Models\Concerns\MencatatAudit;
use App\Models\PosisiKeuanganItem;
use App\Models\PosisiKeuanganLaporan;
use App\Services\Keuangan\AksesKeuanganService;
use App\Services\Keuangan\PosisiKeuanganManualService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class SimpanPosisiKeuanganManual extends Action
{
    use MencatatAudit;

    public function __construct(
        private readonly AksesKeuanganService $akses,
        private readonly PosisiKeuanganManualService $service,
    ) {}

    public function jalankan(array $data): PosisiKeuanganLaporan
    {
        $user = Auth::user();
        $this->akses->pastikanBolehKelola($user);

        $id = ! empty($data['id']) ? (int) $data['id'] : null;
        $eksisting = $id ? PosisiKeuanganLaporan::with(['items'])->findOrFail($id) : null;

        if ($eksisting && $eksisting->status !== PosisiKeuanganLaporan::STATUS_DRAFT) {
            throw ValidationException::withMessages([
                'status' => "Dokumen posisi keuangan berstatus {$eksisting->status} terkunci. Buka kunci terlebih dahulu untuk mengubah data.",
            ]);
        }

        $tervalidasi = validator($data, [
            'tanggal_periode' => ['required', 'date'],
            'tanggal_cutoff' => ['required', 'date'],
            'saldo_awal' => ['required', 'integer'],
            'kas_bank' => ['required', 'integer', 'min:0'],
            'kas_tunai' => ['required', 'integer', 'min:0'],
            'catatan' => ['nullable', 'string', 'max:1000'],
            'penerimaan' => ['required', 'array', 'min:1'],
            'penerimaan.*.uraian' => ['required', 'string', 'max:200'],
            'penerimaan.*.nominal' => ['required', 'integer', 'min:0'],
            'pengeluaran' => ['required', 'array', 'min:1'],
            'pengeluaran.*.uraian' => ['required', 'string', 'max:200'],
            'pengeluaran.*.nominal' => ['required', 'integer', 'min:0'],
        ])->validate();

        return DB::transaction(function () use ($eksisting, $tervalidasi): PosisiKeuanganLaporan {
            $snapshotLama = $eksisting ? $this->service->hitungRingkasan($eksisting) : null;

            if ($eksisting) {
                $eksisting->update([
                    'tanggal_periode' => $tervalidasi['tanggal_periode'],
                    'tanggal_cutoff' => $tervalidasi['tanggal_cutoff'],
                    'saldo_awal' => (int) $tervalidasi['saldo_awal'],
                    'kas_bank' => (int) $tervalidasi['kas_bank'],
                    'kas_tunai' => (int) $tervalidasi['kas_tunai'],
                    'catatan' => trim((string) ($tervalidasi['catatan'] ?? '')) ?: null,
                ]);
                $laporan = $eksisting;
                $laporan->items()->delete();
            } else {
                $laporan = PosisiKeuanganLaporan::create($this->denganPembuat([
                    'tanggal_periode' => $tervalidasi['tanggal_periode'],
                    'tanggal_cutoff' => $tervalidasi['tanggal_cutoff'],
                    'saldo_awal' => (int) $tervalidasi['saldo_awal'],
                    'kas_bank' => (int) $tervalidasi['kas_bank'],
                    'kas_tunai' => (int) $tervalidasi['kas_tunai'],
                    'status' => PosisiKeuanganLaporan::STATUS_DRAFT,
                    'catatan' => trim((string) ($tervalidasi['catatan'] ?? '')) ?: null,
                ]));
            }

            foreach ($tervalidasi['penerimaan'] as $idx => $item) {
                PosisiKeuanganItem::create([
                    'laporan_id' => $laporan->id,
                    'bagian' => PosisiKeuanganItem::BAGIAN_PENERIMAAN,
                    'urutan' => $idx + 1,
                    'uraian' => trim((string) $item['uraian']),
                    'nominal' => (int) $item['nominal'],
                ]);
            }

            foreach ($tervalidasi['pengeluaran'] as $idx => $item) {
                PosisiKeuanganItem::create([
                    'laporan_id' => $laporan->id,
                    'bagian' => PosisiKeuanganItem::BAGIAN_PENGELUARAN,
                    'urutan' => $idx + 1,
                    'uraian' => trim((string) $item['uraian']),
                    'nominal' => (int) $item['nominal'],
                ]);
            }

            $laporanSegar = $laporan->fresh(['items']);
            $snapshotBaru = $this->service->hitungRingkasan($laporanSegar);

            $this->catatAudit(
                $eksisting ? 'ubah_posisi_keu' : 'tambah_posisi_keu',
                PosisiKeuanganLaporan::class,
                $laporanSegar->id,
                $snapshotLama,
                $snapshotBaru,
                $laporanSegar->catatan
            );

            return $laporanSegar;
        });
    }
}
