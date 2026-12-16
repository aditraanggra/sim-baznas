<?php

namespace App\Http\Controllers\Publik;

use App\Http\Controllers\Controller;
use App\Models\LaporanKeuangan;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

class VerifikasiLaporanKeuanganController extends Controller
{
    public function show(string $uuid): Response
    {
        if (! Str::isUuid($uuid)) {
            return Inertia::render('publik/verifikasi-laporan-keuangan', [
                'ditemukan' => false,
                'data' => null,
            ]);
        }

        $laporan = LaporanKeuangan::query()
            ->with('disahkanOleh:id,name')
            ->where('uuid', $uuid)
            ->whereIn('status', [LaporanKeuangan::STATUS_DISAHKAN, LaporanKeuangan::STATUS_DIGANTIKAN])
            ->first();

        if (! $laporan) {
            return Inertia::render('publik/verifikasi-laporan-keuangan', [
                'ditemukan' => false,
                'data' => null,
            ]);
        }

        $snapshot = $laporan->snapshot_data ?? [];

        return Inertia::render('publik/verifikasi-laporan-keuangan', [
            'ditemukan' => true,
            'data' => [
                'uuid' => $laporan->uuid,
                'nomor' => $laporan->nomor,
                'judul' => $laporan->judul,
                'periode_label' => $laporan->periode_label,
                'tahun' => $laporan->tahun,
                'status_audit' => $laporan->status_audit,
                'mode_kelompok' => $laporan->mode_kelompok,
                'status' => $laporan->status,
                'versi' => $laporan->versi,
                'disahkan_oleh' => $laporan->disahkanOleh?->name ?? 'Pimpinan BAZNAS Kab. Cianjur',
                'disahkan_at' => $laporan->disahkan_at?->timezone('Asia/Jakarta')->format('d/m/Y H:i').' WIB',
                'total_aset' => (int) ($snapshot['posisi_keuangan']['total_aset'] ?? 0),
                'total_saldo_dana' => (int) ($snapshot['posisi_keuangan']['total_saldo_dana'] ?? 0),
            ],
        ]);
    }
}
