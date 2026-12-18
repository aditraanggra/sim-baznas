<?php

namespace App\Http\Controllers\Pkp;

use App\Actions\Keuangan\ArsipkanPosisiKeuanganManual;
use App\Actions\Keuangan\BukaKunciPosisiKeuanganManual;
use App\Actions\Keuangan\FinalkanPosisiKeuanganManual;
use App\Actions\Keuangan\SimpanPosisiKeuanganManual;
use App\Exports\PosisiKeuanganManualExport;
use App\Http\Controllers\Controller;
use App\Models\PosisiKeuanganLaporan;
use App\Services\Keuangan\AksesKeuanganService;
use App\Services\Keuangan\PosisiKeuanganManualService;
use App\Services\Keuangan\RekapRekeningService;
use App\Services\Pdf\DokumenPdfService;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\Response as HttpResponse;

class PosisiKeuanganManualController extends Controller
{
    public function saldoRekening(
        Request $request,
        AksesKeuanganService $akses,
        PosisiKeuanganManualService $service,
        RekapRekeningService $rekapRekening,
    ): Response {
        $user = $request->user();
        $akses->pastikanBolehLihat($user);

        $tampilkanArsip = $request->boolean('tampilkan_arsip');
        $buatBaru = $request->boolean('baru');
        $idDipilih = $request->integer('id') ?: null;

        $daftar = $this->ambilDaftarRingkas($tampilkanArsip, $service);

        $laporanTerpilih = null;
        if (! $buatBaru) {
            $model = $idDipilih
                ? PosisiKeuanganLaporan::with(['items', 'pembuat:id,name', 'difinalkanOleh:id,name', 'dibukaKembaliOleh:id,name'])->find($idDipilih)
                : PosisiKeuanganLaporan::with(['items', 'pembuat:id,name', 'difinalkanOleh:id,name', 'dibukaKembaliOleh:id,name'])
                    ->when(! $tampilkanArsip, fn ($q) => $q->where('status', '!=', PosisiKeuanganLaporan::STATUS_ARSIP))
                    ->orderByDesc('tanggal_periode')
                    ->orderByDesc('id')
                    ->first();

            if ($model) {
                $laporanTerpilih = $service->hitungRingkasan($model);
            }
        }

        $tanggalHariIni = Carbon::now('Asia/Jakarta')->toDateString();
        $tanggalCutoffAwal = $laporanTerpilih['tanggal_cutoff'] ?? $tanggalHariIni;

        return Inertia::render('pkp/keuangan/posisi-keuangan/saldo-rekening', [
            'daftar_laporan' => $daftar,
            'laporan_terpilih' => $laporanTerpilih,
            'tampilkan_arsip' => $tampilkanArsip,
            'mode_buat_baru' => $buatBaru || $laporanTerpilih === null,
            'rekap_rekening_cutoff' => $rekapRekening->saldoSampaiTanggal($tanggalCutoffAwal),
            'template_baru' => [
                'tanggal_periode' => $tanggalHariIni,
                'tanggal_cutoff' => $tanggalHariIni,
                'saldo_awal' => 0,
                'kas_bank' => 0,
                'kas_tunai' => 0,
                'catatan' => '',
                'penerimaan' => PosisiKeuanganManualService::defaultItemPenerimaan(),
                'pengeluaran' => PosisiKeuanganManualService::defaultItemPengeluaran(),
            ],
            'saran_saldo_awal' => $service->saranSaldoAwalTerakhir($laporanTerpilih['id'] ?? null),
            'hak_akses' => [
                'kelola' => $akses->bolehKelola($user),
                'buka_kunci' => $akses->bolehSetujui($user),
            ],
        ]);
    }

    public function formatCetak(
        Request $request,
        AksesKeuanganService $akses,
        PosisiKeuanganManualService $service,
    ): Response {
        $user = $request->user();
        $akses->pastikanBolehLihat($user);

        $tampilkanArsip = $request->boolean('tampilkan_arsip');
        $idDipilih = $request->integer('id') ?: null;

        $daftar = $this->ambilDaftarRingkas($tampilkanArsip, $service);

        $model = $idDipilih
            ? PosisiKeuanganLaporan::with(['items', 'pembuat:id,name', 'difinalkanOleh:id,name', 'dibukaKembaliOleh:id,name'])->find($idDipilih)
            : PosisiKeuanganLaporan::with(['items', 'pembuat:id,name', 'difinalkanOleh:id,name', 'dibukaKembaliOleh:id,name'])
                ->when(! $tampilkanArsip, fn ($q) => $q->where('status', '!=', PosisiKeuanganLaporan::STATUS_ARSIP))
                ->orderByDesc('tanggal_periode')
                ->orderByDesc('id')
                ->first();

        $ringkasan = $model ? $service->hitungRingkasan($model) : null;

        return Inertia::render('pkp/keuangan/posisi-keuangan/format-cetak', [
            'daftar_laporan' => $daftar,
            'laporan' => $ringkasan,
            'tampilkan_arsip' => $tampilkanArsip,
            'hak_akses' => [
                'kelola' => $akses->bolehKelola($user),
                'buka_kunci' => $akses->bolehSetujui($user),
            ],
        ]);
    }

    public function store(Request $request, SimpanPosisiKeuanganManual $action): RedirectResponse
    {
        $laporan = $action->jalankan($request->all());

        return redirect()
            ->route('pkp.keuangan.posisi.saldo-rekening', ['id' => $laporan->id])
            ->with('sukses', 'Data Posisi Keuangan & Saldo Rekening berhasil disimpan.');
    }

    public function finalkan(PosisiKeuanganLaporan $laporan, FinalkanPosisiKeuanganManual $action): RedirectResponse
    {
        $action->jalankan(['id' => $laporan->id]);

        return redirect()
            ->route('pkp.keuangan.posisi.saldo-rekening', ['id' => $laporan->id])
            ->with('sukses', 'Laporan Posisi Keuangan berhasil difinalkan dan siap cetak.');
    }

    public function bukaKunci(Request $request, PosisiKeuanganLaporan $laporan, BukaKunciPosisiKeuanganManual $action): RedirectResponse
    {
        $action->jalankan([
            'id' => $laporan->id,
            'alasan' => $request->input('alasan'),
        ]);

        return redirect()
            ->route('pkp.keuangan.posisi.saldo-rekening', ['id' => $laporan->id])
            ->with('sukses', 'Kunci dokumen Posisi Keuangan berhasil dibuka kembali menjadi Draf.');
    }

    public function arsipkan(Request $request, PosisiKeuanganLaporan $laporan, ArsipkanPosisiKeuanganManual $action): RedirectResponse
    {
        $action->jalankan([
            'id' => $laporan->id,
            'alasan' => $request->input('alasan'),
        ]);

        return redirect()
            ->route('pkp.keuangan.posisi.saldo-rekening')
            ->with('sukses', 'Dokumen Posisi Keuangan telah dipindahkan ke arsip.');
    }

    public function cetakPdf(
        Request $request,
        PosisiKeuanganLaporan $laporan,
        AksesKeuanganService $akses,
        PosisiKeuanganManualService $service,
        DokumenPdfService $pdf,
    ): HttpResponse {
        $akses->pastikanBolehLihat($request->user());

        $data = $service->hitungRingkasan($laporan);
        $namaBerkas = "Posisi-Keuangan-{$data['tanggal_periode']}.pdf";
        $opsi = [
            'kertas' => 'a4',
            'orientasi' => 'portrait',
            'draft' => $laporan->status === PosisiKeuanganLaporan::STATUS_DRAFT,
        ];

        $payload = [
            'judul' => 'LAPORAN PENGELOLAAN DAN SALDO DANA (POSISI KEUANGAN)',
            'data' => $data,
        ];

        if ($request->boolean('pratinjau')) {
            return $pdf->stream('pdf.posisi-keuangan-manual', $namaBerkas, $payload, $opsi);
        }

        return $pdf->unduh('pdf.posisi-keuangan-manual', $namaBerkas, $payload, $opsi);
    }

    public function eksporExcel(
        Request $request,
        PosisiKeuanganLaporan $laporan,
        AksesKeuanganService $akses,
        PosisiKeuanganManualService $service,
    ): HttpResponse {
        $akses->pastikanBolehLihat($request->user());

        $data = $service->hitungRingkasan($laporan);
        $namaBerkas = "Posisi-Keuangan-{$data['tanggal_periode']}.xlsx";

        return Excel::download(new PosisiKeuanganManualExport($data), $namaBerkas);
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function ambilDaftarRingkas(bool $tampilkanArsip, PosisiKeuanganManualService $service): array
    {
        return PosisiKeuanganLaporan::query()
            ->with(['items'])
            ->when(! $tampilkanArsip, fn ($q) => $q->where('status', '!=', PosisiKeuanganLaporan::STATUS_ARSIP))
            ->orderByDesc('tanggal_periode')
            ->orderByDesc('id')
            ->limit(50)
            ->get()
            ->map(function (PosisiKeuanganLaporan $item) use ($service): array {
                $r = $service->hitungRingkasan($item);

                return [
                    'id' => $r['id'],
                    'tanggal_periode' => $r['tanggal_periode'],
                    'tanggal_cutoff' => $r['tanggal_cutoff'],
                    'periode_label' => $r['periode_label'],
                    'status' => $r['status'],
                    'jumlah_saldo_dana' => $r['jumlah_saldo_dana'],
                    'selisih' => $r['selisih'],
                    'seimbang' => $r['seimbang'],
                ];
            })
            ->values()
            ->all();
    }
}
