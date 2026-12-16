<?php

namespace App\Http\Controllers\Pkp;

use App\Actions\Perencanaan\KunciPeriodePlotting;
use App\Actions\Perencanaan\SimpanPlottingPengendalian;
use App\Exports\PlottingPengendalianExport;
use App\Http\Controllers\Controller;
use App\Models\TahunAnggaran;
use App\Services\Pdf\DokumenPdfService;
use App\Services\Perencanaan\PlottingPengendalianService;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\Response as HttpResponse;

class PlottingPengendalianController extends Controller
{
    public function index(Request $request, PlottingPengendalianService $service): Response
    {
        $tahun = (int) ($request->input('tahun') ?: (TahunAnggaran::where('status', TahunAnggaran::STATUS_BERJALAN)->value('tahun') ?: date('Y')));
        $bulan = $request->filled('bulan') ? (int) $request->input('bulan') : null;
        $modePeriode = $request->input('mode_periode') === 'bulanan' ? 'bulanan' : 'kumulatif';
        $lampiran = $request->filled('lampiran') ? (string) $request->input('lampiran') : null;
        $tab = $request->input('tab') === 'evaluasi' ? 'evaluasi' : 'input';
        $user = $request->user();

        $matriks = $service->hitungMatriks($tahun, $lampiran);
        $evaluasi = $service->hitungEvaluasi($tahun, $bulan, $modePeriode, $lampiran);
        $daftarTahun = TahunAnggaran::orderByDesc('tahun')->get(['id', 'tahun', 'status']);

        return Inertia::render('pkp/plotting/index', [
            'bidang' => config('sisfozis.bidang.pkp'),
            'tahun_terpilih' => $tahun,
            'bulan_terpilih' => $bulan,
            'mode_periode' => $modePeriode,
            'lampiran_terpilih' => $lampiran,
            'tab_awal' => $tab,
            'daftar_tahun' => $daftarTahun,
            'matriks' => $matriks,
            'evaluasi' => $evaluasi,
            'akses' => [
                'boleh_tulis' => (bool) ($user?->hasAnyRole(PlottingPengendalianService::PERAN_KELOLA)),
                'boleh_kunci' => (bool) ($user?->hasAnyRole(PlottingPengendalianService::PERAN_KUNCI)),
            ],
        ]);
    }

    public function store(Request $request, SimpanPlottingPengendalian $action): RedirectResponse
    {
        $action->jalankan($request->all());

        return back()->with('sukses', 'Nilai plotting (pengendalian) berhasil disimpan.');
    }

    public function kunci(Request $request, KunciPeriodePlotting $action): RedirectResponse
    {
        $periode = $action->jalankan($request->all());
        $statusTeks = $periode->terkunci ? 'dikunci' : 'dibuka kuncinya';

        return back()->with('sukses', "Periode plotting bulan {$periode->bulan} tahun {$periode->tahun} berhasil {$statusTeks}.");
    }

    public function cetakPdf(Request $request, PlottingPengendalianService $service, DokumenPdfService $pdfService): HttpResponse
    {
        $tahun = (int) ($request->input('tahun') ?: date('Y'));
        $bulan = $request->filled('bulan') ? (int) $request->input('bulan') : null;
        $modePeriode = $request->input('mode_periode') === 'bulanan' ? 'bulanan' : 'kumulatif';
        $lampiran = $request->filled('lampiran') ? (string) $request->input('lampiran') : null;
        $mode = $request->input('mode') === 'evaluasi' ? 'evaluasi' : 'matriks';

        if ($mode === 'evaluasi') {
            $data = $service->hitungEvaluasi($tahun, $bulan, $modePeriode, $lampiran);
            $periodeTeks = $this->formatPeriode($tahun, $bulan, $modePeriode);
            $namaBerkas = "Evaluasi-Plotting-vs-Realisasi-{$tahun}".($bulan ? "-Bulan-{$bulan}" : '').'.pdf';

            return $pdfService->stream('pdf.plotting-pengendalian', $namaBerkas, [
                'judul' => 'LAPORAN EVALUASI PLOTTING (PENGENDALIAN) VS REALISASI',
                'mode' => 'evaluasi',
                'tahun' => $tahun,
                'periode' => $periodeTeks,
                'lampiran' => $lampiran,
                'hasil' => $data,
            ], [
                'kertas' => 'a4',
                'orientasi' => 'landscape',
                'draft' => $data['status_tahun'] !== TahunAnggaran::STATUS_TUTUP,
            ]);
        }

        $data = $service->hitungMatriks($tahun, $lampiran);
        $namaBerkas = "Matriks-Plotting-Pengendalian-{$tahun}.pdf";

        return $pdfService->stream('pdf.plotting-pengendalian', $namaBerkas, [
            'judul' => 'MATRIKS PLOTTING (PENGENDALIAN) BULANAN',
            'mode' => 'matriks',
            'tahun' => $tahun,
            'periode' => "Tahun {$tahun} (Januari – Desember)",
            'lampiran' => $lampiran,
            'hasil' => $data,
        ], [
            'kertas' => 'a4',
            'orientasi' => 'landscape',
            'draft' => $data['status_tahun'] !== TahunAnggaran::STATUS_TUTUP,
        ]);
    }

    public function eksporExcel(Request $request, PlottingPengendalianService $service): HttpResponse
    {
        $tahun = (int) ($request->input('tahun') ?: date('Y'));
        $bulan = $request->filled('bulan') ? (int) $request->input('bulan') : null;
        $modePeriode = $request->input('mode_periode') === 'bulanan' ? 'bulanan' : 'kumulatif';
        $lampiran = $request->filled('lampiran') ? (string) $request->input('lampiran') : null;
        $mode = $request->input('mode') === 'evaluasi' ? 'evaluasi' : 'matriks';

        if ($mode === 'evaluasi') {
            $data = $service->hitungEvaluasi($tahun, $bulan, $modePeriode, $lampiran);
            $periodeTeks = $this->formatPeriode($tahun, $bulan, $modePeriode);
            $namaBerkas = "Evaluasi-Plotting-vs-Realisasi-{$tahun}".($bulan ? "-Bulan-{$bulan}" : '').'.xlsx';

            return Excel::download(new PlottingPengendalianExport($data, 'evaluasi', $periodeTeks), $namaBerkas);
        }

        $data = $service->hitungMatriks($tahun, $lampiran);
        $namaBerkas = "Matriks-Plotting-Pengendalian-{$tahun}.xlsx";

        return Excel::download(new PlottingPengendalianExport($data, 'matriks', "Tahun {$tahun} (Januari – Desember)"), $namaBerkas);
    }

    private function formatPeriode(int $tahun, ?int $bulan, string $modePeriode): string
    {
        if ($bulan === null) {
            return "Tahun {$tahun} (Januari – Desember)";
        }

        $namaBulan = Carbon::createFromDate($tahun, $bulan, 1)->locale('id')->translatedFormat('F');

        return $modePeriode === 'bulanan'
            ? "Bulan {$namaBulan} {$tahun}"
            : "Januari – {$namaBulan} {$tahun}";
    }
}
