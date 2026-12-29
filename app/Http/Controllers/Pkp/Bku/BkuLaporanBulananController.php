<?php

namespace App\Http\Controllers\Pkp\Bku;

use App\Exports\Bku\BkuLaporanBulananExport;
use App\Http\Controllers\Controller;
use App\Services\Keuangan\AksesKeuanganService;
use App\Services\Keuangan\Bku\BkuLaporanBulananService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class BkuLaporanBulananController extends Controller
{
    public function __construct(
        private readonly AksesKeuanganService $akses,
        private readonly BkuLaporanBulananService $laporan,
    ) {}

    public function index(Request $request): Response
    {
        $this->akses->pastikanBolehLihat($request->user());

        $tahun = (int) $request->query('tahun', now('Asia/Jakarta')->year);
        if ($tahun < 2000 || $tahun > 2100) {
            $tahun = (int) now('Asia/Jakarta')->year;
        }
        $bulan = trim((string) $request->query('bulan', 'semua'));
        $jenisDana = trim((string) $request->query('jenis_dana', 'semua'));

        return Inertia::render('pkp/keuangan/laporan-bulanan/index', $this->laporan->susun($tahun, $bulan, $jenisDana));
    }

    public function excel(Request $request): BinaryFileResponse
    {
        $this->akses->pastikanBolehLihat($request->user());

        $tahun = (int) $request->query('tahun', now('Asia/Jakarta')->year);
        $bulan = trim((string) $request->query('bulan', 'semua'));
        $jenisDana = trim((string) $request->query('jenis_dana', 'semua'));

        $data = $this->laporan->susun($tahun, $bulan, $jenisDana);
        $suffix = $data['single_mode']
            ? '_'.str_pad((string) ((int) $data['filter']['bulan']), 2, '0', STR_PAD_LEFT)
            : '';

        return Excel::download(
            new BkuLaporanBulananExport($data),
            "Laporan_Bulanan_BAZNAS_{$tahun}{$suffix}.xlsx",
        );
    }

    public function cetak(Request $request): View
    {
        $this->akses->pastikanBolehLihat($request->user());

        $tahun = (int) $request->query('tahun', now('Asia/Jakarta')->year);
        $bulan = trim((string) $request->query('bulan', 'semua'));
        $jenisDana = trim((string) $request->query('jenis_dana', 'semua'));

        return view('print.bku.laporan-bulanan', [
            ...$this->laporan->susun($tahun, $bulan, $jenisDana),
            'tanggal_cetak' => now('Asia/Jakarta')->format('d-m-Y'),
        ]);
    }
}
