<?php

namespace App\Http\Controllers\Publik;

use App\Http\Controllers\Controller;
use App\Models\Aset;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

class VerifikasiAsetController extends Controller
{
    public function show(string $uuid): Response
    {
        if (! Str::isUuid($uuid)) {
            return Inertia::render('publik/verifikasi-aset', [
                'ditemukan' => false,
                'data' => null,
            ]);
        }

        $aset = Aset::query()
            ->with(['kategori:id,kode,nama', 'kondisi:id,nama', 'bidang:id,nama'])
            ->where('uuid', $uuid)
            ->first();

        if (! $aset) {
            return Inertia::render('publik/verifikasi-aset', [
                'ditemukan' => false,
                'data' => null,
            ]);
        }

        // Hanya tampilkan metadata aset non-sensitif (tanpa nominal dan tanpa data pribadi penanggung jawab).
        return Inertia::render('publik/verifikasi-aset', [
            'ditemukan' => true,
            'data' => [
                'nomor_aset' => $aset->nomor_aset,
                'nama' => $aset->nama,
                'merk_tipe' => $aset->merk_tipe,
                'kategori' => $aset->kategori?->nama ?? '-',
                'kode_kategori' => $aset->kategori?->kode ?? '-',
                'kondisi' => $aset->kondisi?->nama ?? '-',
                'bidang' => $aset->bidang?->nama ?? 'Umum Lembaga',
                'lokasi' => $aset->lokasi,
                'tahun_perolehan' => $aset->tanggal_perolehan?->year,
                'status' => $aset->status,
                'tanggal_hapus_buku' => $aset->status === Aset::STATUS_DIHAPUSBUKUKAN
                    ? $aset->tanggal_hapus_buku?->format('d/m/Y')
                    : null,
            ],
        ]);
    }
}
