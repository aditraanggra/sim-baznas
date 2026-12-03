<?php

namespace App\Http\Controllers\Distribusi;

use App\Actions\Distribusi\AturPengaturanSaldoDana;
use App\Actions\Distribusi\CatatPenyesuaianSaldoDana;
use App\Actions\Rkat\RkatBidangAction;
use App\Http\Controllers\Controller;
use App\Models\SaldoDanaPenyesuaian;
use App\Services\SaldoDanaService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class SaldoDanaController extends Controller
{
    public function index(Request $request, SaldoDanaService $saldoService): Response
    {
        abort_unless(
            $request->user()?->hasAnyRole(RkatBidangAction::PERAN_LIHAT),
            403,
            'Hanya Kepala Bagian, Wakil Ketua, Ketua, atau Admin yang dapat mengakses Saldo Dana.',
        );

        $daftarSaldo = $saldoService->semuaSaldoSumberDana()->values()->all();
        $ringkasan = $saldoService->ringkasanSaldoSumberDana();

        $riwayatPenyesuaian = SaldoDanaPenyesuaian::query()
            ->with(['sumberDana:id,kode,nama', 'pembuat:id,name'])
            ->orderByDesc('tanggal')
            ->orderByDesc('id')
            ->limit(30)
            ->get()
            ->map(fn (SaldoDanaPenyesuaian $p) => [
                'id' => $p->id,
                'tanggal' => $p->tanggal?->format('d/m/Y'),
                'sumber_dana_id' => $p->sumber_dana_id,
                'sumber_dana' => $p->sumberDana?->nama ?? '-',
                'jenis' => $p->jenis,
                'nominal' => $p->nominal,
                'keterangan' => $p->keterangan,
                'petugas' => $p->pembuat?->name ?? '-',
            ])
            ->all();

        $bisaKelolaSaldo = $request->user()->hasAnyRole(['kabag_pendis_pendag', 'admin']);

        return Inertia::render('distribusi/saldo-dana', [
            'saldo_sumber_dana' => $daftarSaldo,
            'ringkasan' => $ringkasan,
            'riwayat_penyesuaian' => $riwayatPenyesuaian,
            'bisa_kelola_saldo' => $bisaKelolaSaldo,
        ]);
    }

    public function simpanPengaturan(Request $request, AturPengaturanSaldoDana $action): RedirectResponse
    {
        $action->jalankan($request->all());

        return back()->with('sukses', 'Pengaturan potongan amil dan saldo awal berhasil disimpan.');
    }

    public function simpanPenyesuaian(Request $request, CatatPenyesuaianSaldoDana $action): RedirectResponse
    {
        $action->jalankan($request->all());

        return back()->with('sukses', 'Penyesuaian saldo sumber dana berhasil dicatat.');
    }
}
