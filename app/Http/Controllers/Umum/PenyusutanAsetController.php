<?php

namespace App\Http\Controllers\Umum;

use App\Actions\Umum\BuatPeriodeAkuntansi;
use App\Actions\Umum\BukaKembaliPeriodeAkuntansi;
use App\Actions\Umum\JalankanPenyusutanPeriode;
use App\Actions\Umum\TutupPeriodeAkuntansi;
use App\Exports\PenyusutanAsetExport;
use App\Http\Controllers\Controller;
use App\Models\Aset;
use App\Models\PenyusutanAset;
use App\Models\PeriodeAkuntansi;
use App\Services\Pdf\DokumenPdfService;
use App\Services\Umum\AksesAsetService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\Response as HttpResponse;

class PenyusutanAsetController extends Controller
{
    public function index(Request $request, AksesAsetService $akses): Response
    {
        $user = $request->user();
        $akses->pastikanBolehLihat($user);

        $tahunOpsi = PeriodeAkuntansi::query()
            ->select('tahun')
            ->distinct()
            ->orderByDesc('tahun')
            ->pluck('tahun')
            ->map(fn ($t) => (int) $t)
            ->values()
            ->all();

        $tahunSekarang = (int) now()->year;
        if (! in_array($tahunSekarang, $tahunOpsi, true)) {
            array_unshift($tahunOpsi, $tahunSekarang);
        }

        $tahunDipilih = $request->integer('tahun') ?: ($tahunOpsi[0] ?? $tahunSekarang);

        $agregatPerPeriode = DB::table('penyusutan_aset')
            ->groupBy('periode_id')
            ->selectRaw('periode_id, COUNT(*)::integer AS jumlah_aset, COALESCE(SUM(jumlah_susut), 0)::bigint AS total_susut')
            ->get()
            ->keyBy('periode_id');

        $daftarPeriode = PeriodeAkuntansi::query()
            ->with(['penutup:id,name', 'pembukaKembali:id,name'])
            ->where('tahun', $tahunDipilih)
            ->orderBy('bulan')
            ->get()
            ->map(function (PeriodeAkuntansi $p) use ($agregatPerPeriode): array {
                $agg = $agregatPerPeriode->get($p->id);

                return [
                    'id' => $p->id,
                    'tahun' => (int) $p->tahun,
                    'bulan' => (int) $p->bulan,
                    'label' => $p->labelPeriode(),
                    'status' => $p->status,
                    'status_label' => $p->status === PeriodeAkuntansi::STATUS_TUTUP ? 'Tutup' : 'Terbuka',
                    'jumlah_aset' => (int) ($agg?->jumlah_aset ?? 0),
                    'total_susut' => (int) ($agg?->total_susut ?? 0),
                    'ditutup_oleh' => $p->penutup?->name,
                    'ditutup_at' => $p->ditutup_at?->timezone('Asia/Jakarta')->format('d/m/Y H:i'),
                    'dibuka_kembali_oleh' => $p->pembukaKembali?->name,
                    'dibuka_kembali_at' => $p->dibuka_kembali_at?->timezone('Asia/Jakarta')->format('d/m/Y H:i'),
                    'alasan_buka_kembali' => $p->alasan_buka_kembali,
                ];
            })
            ->values()
            ->all();

        $periodeIdParam = $request->integer('periode_id');
        $periodeAktif = null;
        if ($periodeIdParam > 0) {
            $periodeAktif = PeriodeAkuntansi::with(['penutup:id,name', 'pembukaKembali:id,name'])->find($periodeIdParam);
        }
        if (! $periodeAktif && $daftarPeriode !== []) {
            $terakhir = end($daftarPeriode);
            $periodeAktif = PeriodeAkuntansi::with(['penutup:id,name', 'pembukaKembali:id,name'])->find($terakhir['id']);
        }

        $baris = $periodeAktif ? $this->ambilBarisPeriode($periodeAktif) : [];

        return Inertia::render('umum/aset/penyusutan', [
            'tahun_dipilih' => $tahunDipilih,
            'tahun_opsi' => $tahunOpsi,
            'periode_list' => $daftarPeriode,
            'periode_aktif' => $periodeAktif ? [
                'id' => $periodeAktif->id,
                'tahun' => (int) $periodeAktif->tahun,
                'bulan' => (int) $periodeAktif->bulan,
                'label' => $periodeAktif->labelPeriode(),
                'status' => $periodeAktif->status,
                'status_label' => $periodeAktif->status === PeriodeAkuntansi::STATUS_TUTUP ? 'Tutup' : 'Terbuka',
                'ditutup_oleh' => $periodeAktif->penutup?->name,
                'ditutup_at' => $periodeAktif->ditutup_at?->timezone('Asia/Jakarta')->format('d/m/Y H:i'),
                'dibuka_kembali_oleh' => $periodeAktif->pembukaKembali?->name,
                'dibuka_kembali_at' => $periodeAktif->dibuka_kembali_at?->timezone('Asia/Jakarta')->format('d/m/Y H:i'),
                'alasan_buka_kembali' => $periodeAktif->alasan_buka_kembali,
                'jumlah_aset' => count($baris),
                'total_susut' => (int) collect($baris)->sum('jumlah_susut'),
            ] : null,
            'baris_penyusutan' => $baris,
            'total_aset_layak_susut' => Aset::query()
                ->where('status', Aset::STATUS_AKTIF)
                ->where('umur_ekonomis_bulan', '>', 0)
                ->where('nilai_perolehan', '>', 0)
                ->count(),
            'akses' => [
                'boleh_jalankan' => $akses->bolehJalankanPenyusutan($user),
                'boleh_tutup' => $akses->bolehTutupPeriode($user),
                'boleh_buka_kembali' => $akses->bolehBukaPeriode($user),
            ],
        ]);
    }

    public function buatPeriode(Request $request, AksesAsetService $akses, BuatPeriodeAkuntansi $action): RedirectResponse
    {
        $akses->pastikanBolehLihat($request->user());
        $periode = $action->jalankan($request->all());

        return redirect()
            ->route('umum.aset.penyusutan.index', ['tahun' => $periode->tahun, 'periode_id' => $periode->id])
            ->with('sukses', "Periode akuntansi {$periode->labelPeriode()} berhasil dibuat.");
    }

    public function jalankan(
        Request $request,
        PeriodeAkuntansi $periode,
        AksesAsetService $akses,
        JalankanPenyusutanPeriode $action,
    ): RedirectResponse {
        $akses->pastikanBolehLihat($request->user());
        $hasil = $action->jalankan(['periode_id' => $periode->id]);

        return redirect()
            ->route('umum.aset.penyusutan.index', ['tahun' => $periode->tahun, 'periode_id' => $periode->id])
            ->with('sukses', "Penyusutan periode {$periode->labelPeriode()} selesai dijalankan untuk {$hasil['jumlah_aset']} aset.");
    }

    public function tutup(
        Request $request,
        PeriodeAkuntansi $periode,
        AksesAsetService $akses,
        TutupPeriodeAkuntansi $action,
    ): RedirectResponse {
        $akses->pastikanBolehLihat($request->user());
        $action->jalankan(['periode_id' => $periode->id]);

        return redirect()
            ->route('umum.aset.penyusutan.index', ['tahun' => $periode->tahun, 'periode_id' => $periode->id])
            ->with('sukses', "Periode akuntansi {$periode->labelPeriode()} telah ditutup.");
    }

    public function bukaKembali(
        Request $request,
        PeriodeAkuntansi $periode,
        AksesAsetService $akses,
        BukaKembaliPeriodeAkuntansi $action,
    ): RedirectResponse {
        $akses->pastikanBolehLihat($request->user());
        $action->jalankan([...$request->all(), 'periode_id' => $periode->id]);

        return redirect()
            ->route('umum.aset.penyusutan.index', ['tahun' => $periode->tahun, 'periode_id' => $periode->id])
            ->with('sukses', "Periode akuntansi {$periode->labelPeriode()} berhasil dibuka kembali.");
    }

    public function exportExcel(Request $request, PeriodeAkuntansi $periode, AksesAsetService $akses): HttpResponse
    {
        $akses->pastikanBolehLihat($request->user());
        $baris = $this->ambilBarisPeriode($periode);
        $totalSusut = (int) collect($baris)->sum('jumlah_susut');
        $statusLabel = $periode->status === PeriodeAkuntansi::STATUS_TUTUP ? 'Tutup' : 'Terbuka';
        $namaBerkas = sprintf('penyusutan-aset-%04d-%02d.xlsx', $periode->tahun, $periode->bulan);

        return Excel::download(
            new PenyusutanAsetExport($periode->labelPeriode(), $statusLabel, $baris, $totalSusut),
            $namaBerkas,
        );
    }

    public function exportPdf(
        Request $request,
        PeriodeAkuntansi $periode,
        AksesAsetService $akses,
        DokumenPdfService $pdfService,
    ): HttpResponse {
        $akses->pastikanBolehLihat($request->user());
        $baris = $this->ambilBarisPeriode($periode);
        $totalSusut = (int) collect($baris)->sum('jumlah_susut');
        $statusLabel = $periode->status === PeriodeAkuntansi::STATUS_TUTUP ? 'Tutup' : 'Terbuka';
        $namaBerkas = sprintf('penyusutan-aset-%04d-%02d.pdf', $periode->tahun, $periode->bulan);

        return $pdfService->unduh('pdf.penyusutan-aset', $namaBerkas, [
            'judul' => 'LAPORAN PENYUSUTAN ASET BULANAN',
            'periode' => [
                'label' => $periode->labelPeriode(),
                'status_label' => $statusLabel,
            ],
            'baris' => $baris,
            'ringkasan' => [
                'jumlah_aset' => count($baris),
                'total_susut' => $totalSusut,
            ],
        ], [
            'kertas' => 'a4',
            'orientasi' => 'landscape',
            'tipografi' => 'sans',
        ]);
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function ambilBarisPeriode(PeriodeAkuntansi $periode): array
    {
        return PenyusutanAset::query()
            ->with(['aset.kategori:id,kode,nama', 'penghitung:id,name'])
            ->where('periode_id', $periode->id)
            ->orderBy('aset_id')
            ->get()
            ->map(fn (PenyusutanAset $p) => [
                'id' => $p->id,
                'aset_id' => $p->aset_id,
                'nomor_aset' => $p->aset?->nomor_aset ?? '-',
                'nama_aset' => $p->aset?->nama ?? '-',
                'kategori' => $p->aset?->kategori?->nama ?? '-',
                'nilai_perolehan' => (int) ($p->aset?->nilai_perolehan ?? 0),
                'umur_ekonomis_bulan' => (int) ($p->aset?->umur_ekonomis_bulan ?? 0),
                'bulan_ke' => (int) $p->bulan_ke,
                'jumlah_susut' => (int) $p->jumlah_susut,
                'akumulasi_setelah' => (int) $p->akumulasi_setelah,
                'nilai_buku_setelah' => (int) $p->nilai_buku_setelah,
                'penghitung' => $p->penghitung?->name ?? '-',
                'dihitung_at' => $p->dihitung_at?->timezone('Asia/Jakarta')->format('d/m/Y H:i'),
            ])
            ->values()
            ->all();
    }
}
