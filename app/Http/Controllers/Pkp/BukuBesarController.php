<?php

namespace App\Http\Controllers\Pkp;

use App\Exports\BukuBesarExport;
use App\Exports\NeracaSaldoExport;
use App\Http\Controllers\Controller;
use App\Models\Coa;
use App\Models\DanaKelompok;
use App\Services\Keuangan\AksesKeuanganService;
use App\Services\Keuangan\BukuBesarService;
use App\Services\Pdf\DokumenPdfService;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\Response as HttpResponse;

class BukuBesarController extends Controller
{
    public function index(Request $request, AksesKeuanganService $akses, BukuBesarService $service): Response
    {
        $akses->pastikanBolehLihat($request->user());

        $coaList = Coa::where('bisa_diposting', true)->orderBy('kode')->get(['id', 'kode', 'nama', 'tipe', 'posisi_normal']);
        $coaId = $request->integer('coa_id') ?: (int) ($coaList->first()?->id ?? 0);
        $tanggalAwal = $request->string('tanggal_awal')->toString() ?: now()->startOfMonth()->toDateString();
        $tanggalAkhir = $request->string('tanggal_akhir')->toString() ?: now()->endOfMonth()->toDateString();
        $danaKelompokId = $request->integer('dana_kelompok_id') ?: null;
        $tab = $request->string('tab')->toString() === 'neraca_saldo' ? 'neraca_saldo' : 'buku_besar';

        $bukuBesar = $coaId > 0
            ? $service->ambilBukuBesar($coaId, $tanggalAwal, $tanggalAkhir, $danaKelompokId)
            : null;

        $neracaSaldo = $service->ambilNeracaSaldo($tanggalAwal, $tanggalAkhir, $danaKelompokId);

        return Inertia::render('pkp/keuangan/buku-besar/index', [
            'tab_aktif' => $tab,
            'filter' => [
                'coa_id' => $coaId ? (string) $coaId : '',
                'tanggal_awal' => $tanggalAwal,
                'tanggal_akhir' => $tanggalAkhir,
                'dana_kelompok_id' => $danaKelompokId ? (string) $danaKelompokId : '',
            ],
            'buku_besar' => $bukuBesar ? [
                'coa' => [
                    'id' => $bukuBesar['coa']->id,
                    'kode' => $bukuBesar['coa']->kode,
                    'nama' => $bukuBesar['coa']->nama,
                    'posisi_normal' => $bukuBesar['coa']->posisi_normal,
                ],
                'saldo_awal' => $bukuBesar['saldo_awal'],
                'saldo_akhir' => $bukuBesar['saldo_akhir'],
                'total_debit' => $bukuBesar['total_debit'],
                'total_kredit' => $bukuBesar['total_kredit'],
                'mutasi' => $bukuBesar['mutasi'],
            ] : null,
            'neraca_saldo' => $neracaSaldo,
            'coa_list' => $coaList,
            'dana_kelompok_list' => DanaKelompok::where('aktif', true)->orderBy('id')->get(['id', 'kode', 'nama']),
        ]);
    }

    public function eksporPdf(Request $request, AksesKeuanganService $akses, BukuBesarService $service, DokumenPdfService $pdf): HttpResponse
    {
        $akses->pastikanBolehLihat($request->user());

        $mode = $request->string('tab')->toString() === 'neraca_saldo' ? 'neraca_saldo' : 'buku_besar';
        $tanggalAwal = $request->string('tanggal_awal')->toString() ?: now()->startOfMonth()->toDateString();
        $tanggalAkhir = $request->string('tanggal_akhir')->toString() ?: now()->endOfMonth()->toDateString();
        $danaKelompokId = $request->integer('dana_kelompok_id') ?: null;

        if ($mode === 'buku_besar') {
            $coaId = $request->integer('coa_id') ?: (int) Coa::where('bisa_diposting', true)->orderBy('kode')->value('id');
            $bb = $service->ambilBukuBesar($coaId, $tanggalAwal, $tanggalAkhir, $danaKelompokId);

            return $pdf->unduh('pdf.buku-besar-neraca-saldo', "buku-besar-{$bb['coa']->kode}.pdf", [
                'judul' => 'Buku Besar Akun',
                'judul_dokumen' => 'BUKU BESAR AKUNTANSI (POSTED)',
                'mode' => 'buku_besar',
                'tanggal_awal' => $tanggalAwal,
                'tanggal_akhir' => $tanggalAkhir,
                'buku_besar' => $bb,
            ], ['kertas' => 'a4', 'orientasi' => 'landscape']);
        }

        $ns = $service->ambilNeracaSaldo($tanggalAwal, $tanggalAkhir, $danaKelompokId);

        return $pdf->unduh('pdf.buku-besar-neraca-saldo', 'neraca-saldo.pdf', [
            'judul' => 'Neraca Saldo',
            'judul_dokumen' => 'NERACA SALDO (TRIAL BALANCE)',
            'mode' => 'neraca_saldo',
            'tanggal_awal' => $tanggalAwal,
            'tanggal_akhir' => $tanggalAkhir,
            'neraca_saldo' => $ns,
        ], ['kertas' => 'a4', 'orientasi' => 'landscape']);
    }

    public function eksporExcel(Request $request, AksesKeuanganService $akses, BukuBesarService $service): HttpResponse
    {
        $akses->pastikanBolehLihat($request->user());

        $mode = $request->string('tab')->toString() === 'neraca_saldo' ? 'neraca_saldo' : 'buku_besar';
        $tanggalAwal = $request->string('tanggal_awal')->toString() ?: now()->startOfMonth()->toDateString();
        $tanggalAkhir = $request->string('tanggal_akhir')->toString() ?: now()->endOfMonth()->toDateString();
        $danaKelompokId = $request->integer('dana_kelompok_id') ?: null;

        if ($mode === 'buku_besar') {
            $coaId = $request->integer('coa_id') ?: (int) Coa::where('bisa_diposting', true)->orderBy('kode')->value('id');
            $bb = $service->ambilBukuBesar($coaId, $tanggalAwal, $tanggalAkhir, $danaKelompokId);

            return Excel::download(new BukuBesarExport($bb, $tanggalAwal, $tanggalAkhir), "buku-besar-{$bb['coa']->kode}.xlsx");
        }

        $ns = $service->ambilNeracaSaldo($tanggalAwal, $tanggalAkhir, $danaKelompokId);

        return Excel::download(new NeracaSaldoExport($ns, $tanggalAwal, $tanggalAkhir), 'neraca-saldo.xlsx');
    }
}
