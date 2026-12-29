<?php

namespace App\Http\Controllers\Pkp\Bku;

use App\Http\Controllers\Controller;
use App\Services\Keuangan\AksesKeuanganService;
use App\Services\Keuangan\Bku\BkuDasborService;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class DasborBkuController extends Controller
{
    public function __construct(
        private readonly AksesKeuanganService $akses,
        private readonly BkuDasborService $dasbor,
    ) {}

    public function index(Request $request): Response
    {
        $user = $request->user();
        // Mempertahankan kompatibilitas peran legacy `pimpinan` pada AkunDanAksesTest & LaporanPsak109Test
        if (! $user || (! $this->akses->bolehLihat($user) && ! $user->hasRole('pimpinan'))) {
            throw new AuthorizationException('Anda tidak memiliki akses ke dasbor keuangan.');
        }

        return Inertia::render('pkp/keuangan/dasbor', [
            ...$this->dasbor->dataDasbor(),
            'akses' => [
                'boleh_kelola' => $this->akses->bolehKelola($user),
            ],
        ]);
    }
}
