<?php

namespace App\Http\Controllers\Publik;

use App\Http\Controllers\Controller;
use App\Models\LaporanKinerja;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

class VerifikasiKinerjaController extends Controller
{
    public function show(string $uuid): Response
    {
        if (! Str::isUuid($uuid)) {
            return Inertia::render('publik/verifikasi-kinerja', [
                'ditemukan' => false,
                'data' => null,
            ]);
        }

        $laporan = LaporanKinerja::query()
            ->with('pengesah:id,name')
            ->where('uuid', $uuid)
            ->whereIn('status', [
                LaporanKinerja::STATUS_DISAHKAN,
                LaporanKinerja::STATUS_DIGANTIKAN,
                LaporanKinerja::STATUS_DIARSIPKAN,
            ])
            ->first();

        if (! $laporan) {
            return Inertia::render('publik/verifikasi-kinerja', [
                'ditemukan' => false,
                'data' => null,
            ]);
        }

        return Inertia::render('publik/verifikasi-kinerja', [
            'ditemukan' => true,
            'data' => [
                'nomor' => $laporan->nomor ?? '-',
                'judul' => $laporan->judul,
                'jenis_label' => $laporan->jenisLabel(),
                'periode_label' => $laporan->periodeLabel(),
                'versi' => $laporan->versi,
                'status' => $laporan->status,
                'tanggal_pengesahan' => $laporan->tanggal_pengesahan?->format('d/m/Y') ?? '-',
                'disahkan_at' => $laporan->disahkan_at?->timezone('Asia/Jakarta')->format('d/m/Y H:i'),
                'pengesah_nama' => $laporan->pengesah?->name ?? 'Pimpinan BAZNAS Kabupaten Cianjur',
            ],
        ]);
    }
}
