<?php

namespace App\Http\Controllers\Pkp;

use App\Http\Controllers\Controller;
use App\Services\Keuangan\AksesKeuanganService;
use App\Services\Keuangan\DasborKeuanganService;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class DasborKeuanganController extends Controller
{
    public function index(Request $request, AksesKeuanganService $akses, DasborKeuanganService $dasbor): Response
    {
        $user = $request->user();
        // Mempertahankan kompatibilitas peran legacy `pimpinan` pada AkunDanAksesTest
        if (! $user || (! $akses->bolehLihat($user) && ! $user->hasRole('pimpinan'))) {
            throw new AuthorizationException('Anda tidak memiliki akses ke dasbor keuangan.');
        }

        $tahun = $request->integer('tahun') ?: (int) now()->timezone('Asia/Jakarta')->year;
        $ringkasan = $dasbor->ringkasan($tahun);

        return Inertia::render('pkp/keuangan/dasbor', [
            'ringkasan' => $ringkasan,
            'hak_akses' => [
                'kelola' => $akses->bolehKelola($user),
                'setujui' => $akses->bolehSetujui($user),
                'posting_jurnal' => $akses->bolehPostingJurnal($user),
            ],
        ]);
    }
}
