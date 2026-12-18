<?php

namespace App\Http\Controllers\Publik;

use App\Http\Controllers\Controller;
use App\Models\PengeluaranKas;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

class VerifikasiPengeluaranController extends Controller
{
    public function show(string $uuid): Response
    {
        if (! Str::isUuid($uuid)) {
            return Inertia::render('publik/verifikasi-pengeluaran', [
                'ditemukan' => false,
                'data' => null,
            ]);
        }

        $pengeluaran = PengeluaranKas::query()
            ->with(['danaKelompok:id,nama', 'disetujuiOleh:id,name'])
            ->where('uuid', $uuid)
            ->first();

        if (! $pengeluaran) {
            return Inertia::render('publik/verifikasi-pengeluaran', [
                'ditemukan' => false,
                'data' => null,
            ]);
        }

        return Inertia::render('publik/verifikasi-pengeluaran', [
            'ditemukan' => true,
            'data' => [
                'nomor' => $pengeluaran->nomor ?? 'BELUM TERBIT (DRAFT)',
                'tanggal_label' => $pengeluaran->tanggal?->locale('id')->translatedFormat('d F Y') ?? '-',
                'jenis_label' => match ($pengeluaran->jenis) {
                    'penyaluran_bantuan' => 'Penyaluran Bantuan',
                    'operasional' => 'Belanja Operasional Amil',
                    'aset' => 'Pengadaan / Belanja Aset',
                    'non_permohonan' => 'Penyaluran Non-Permohonan',
                    'mutasi_kas_bank' => 'Mutasi Kas / Bank Internal',
                    default => ucfirst($pengeluaran->jenis),
                },
                'kelompok_dana' => $pengeluaran->danaKelompok?->nama ?? '-',
                'penerima_ringkas' => $this->samarkanPenerima($pengeluaran->penerima),
                'jumlah' => (int) $pengeluaran->jumlah,
                'status' => $pengeluaran->status,
                'disetujui_at_label' => $pengeluaran->disetujui_at?->timezone('Asia/Jakarta')->translatedFormat('d F Y H:i') ?? null,
            ],
        ]);
    }

    private function samarkanPenerima(string $nama): string
    {
        $bersih = trim($nama);
        if (mb_strlen($bersih) <= 4) {
            return $bersih;
        }

        return mb_substr($bersih, 0, 3).str_repeat('*', min(5, mb_strlen($bersih) - 4)).mb_substr($bersih, -1);
    }
}
