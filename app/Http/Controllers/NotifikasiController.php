<?php

namespace App\Http\Controllers;

use App\Models\Notifikasi;
use App\Services\NotifikasiService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class NotifikasiController extends Controller
{
    public function tandaiDibaca(Request $request, Notifikasi $notifikasi, NotifikasiService $service): RedirectResponse
    {
        abort_unless((int) $notifikasi->user_id === (int) $request->user()->id, 403);

        $service->tandaiDibaca($notifikasi, $request->user());

        if ($notifikasi->tautan) {
            if (
                preg_match('/^\/umum\/surat\/masuk\/(\d+)/', $notifikasi->tautan, $cocok)
                && ! $request->user()->bolehAksiBidang('umum', 'view')
                && ! $request->user()->adalahUpzEksternal()
            ) {
                return redirect()->route('disposisi-surat.show', (int) $cocok[1]);
            }

            return redirect($notifikasi->tautan);
        }

        return back();
    }

    public function tandaiSemuaDibaca(Request $request, NotifikasiService $service): RedirectResponse
    {
        $service->tandaiSemuaDibaca($request->user());

        return back()->with('sukses', 'Semua notifikasi ditandai telah dibaca.');
    }
}
