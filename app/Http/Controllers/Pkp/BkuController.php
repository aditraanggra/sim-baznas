<?php

namespace App\Http\Controllers\Pkp;

use App\Exports\BkuKasKeluarExport;
use App\Exports\BkuKasMasukExport;
use App\Http\Controllers\Controller;
use App\Models\DanaKelompok;
use App\Models\MetodeBayar;
use App\Models\RekeningBank;
use App\Services\Keuangan\AksesKeuanganService;
use App\Services\Keuangan\BkuService;
use App\Services\Pdf\DokumenPdfService;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\Response as HttpResponse;

class BkuController extends Controller
{
    public function index(Request $request, AksesKeuanganService $akses, BkuService $bku): Response
    {
        $user = $request->user();
        $akses->pastikanBolehLihat($user);

        $filter = $this->ekstrakFilter($request);
        $hasil = $bku->ambilRingkasanDanDaftar($filter);

        return Inertia::render('pkp/keuangan/bku/index', [
            'kas_masuk' => $hasil['kas_masuk']->values()->all(),
            'kas_keluar' => $hasil['kas_keluar']->values()->all(),
            'mutasi' => $hasil['mutasi']->values()->all(),
            'ringkasan' => $hasil['ringkasan'],
            'filter' => $filter,
            'opsi' => [
                'dana_kelompok' => DanaKelompok::where('aktif', true)->orderBy('id')->get(['id', 'kode', 'nama']),
                'metode_bayar' => MetodeBayar::where('aktif', true)->orderBy('id')->get(['id', 'kode', 'nama']),
                'rekening' => RekeningBank::where('aktif', true)->orderBy('id')->get(['id', 'bank', 'no_rekening']),
            ],
            'akses' => [
                'boleh_kelola' => $akses->bolehKelola($user),
            ],
        ]);
    }

    public function eksporPdf(Request $request, AksesKeuanganService $akses, BkuService $bku, DokumenPdfService $pdf): HttpResponse
    {
        $akses->pastikanBolehLihat($request->user());

        $filter = $this->ekstrakFilter($request);
        $tab = $this->tabValid($request->string('tab')->toString());
        $periodeLabel = $this->labelPeriode($filter);

        [$items, $judul, $jenisTab, $namaBerkas] = match ($tab) {
            'keluar' => [
                $bku->queryBkuKeluar($filter, false)->orderBy('tanggal')->orderBy('transaksi_id')->get(),
                'BUKU KAS UMUM - KAS KELUAR',
                'keluar',
                'bku-kas-keluar.pdf',
            ],
            'mutasi' => [
                $bku->queryBkuKeluar($filter, true)->orderBy('tanggal')->orderBy('transaksi_id')->get(),
                'BUKU KAS UMUM - MUTASI KAS / BANK',
                'mutasi',
                'bku-mutasi-kas-bank.pdf',
            ],
            default => [
                $bku->queryBkuMasuk($filter)->orderBy('tanggal')->orderBy('penerimaan_item_id')->get(),
                'BUKU KAS UMUM - KAS MASUK',
                'masuk',
                'bku-kas-masuk.pdf',
            ],
        };

        $totalNominal = (int) $items->sum('jumlah');

        return $pdf->unduh('pdf.bku-keuangan', $namaBerkas, [
            'judul' => $judul,
            'judul_bku' => $judul,
            'jenis_tab' => $jenisTab,
            'periode_label' => $periodeLabel,
            'items' => $items,
            'total_nominal' => $totalNominal,
        ], [
            'kertas' => 'a4',
            'orientasi' => 'landscape',
        ]);
    }

    public function eksporExcel(Request $request, AksesKeuanganService $akses, BkuService $bku): HttpResponse
    {
        $akses->pastikanBolehLihat($request->user());

        $filter = $this->ekstrakFilter($request);
        $tab = $this->tabValid($request->string('tab')->toString());
        $periodeLabel = $this->labelPeriode($filter);

        if ($tab === 'keluar') {
            $rows = $bku->queryBkuKeluar($filter, false)->orderBy('tanggal')->orderBy('transaksi_id')->get();

            return Excel::download(new BkuKasKeluarExport($rows, $periodeLabel), 'bku-kas-keluar.xlsx');
        }

        if ($tab === 'mutasi') {
            $rows = $bku->queryBkuKeluar($filter, true)->orderBy('tanggal')->orderBy('transaksi_id')->get();

            return Excel::download(
                new BkuKasKeluarExport($rows, $periodeLabel, 'BUKU KAS UMUM - MUTASI KAS / BANK BAZNAS KABUPATEN CIANJUR'),
                'bku-mutasi-kas-bank.xlsx',
            );
        }

        $rows = $bku->queryBkuMasuk($filter)->orderBy('tanggal')->orderBy('penerimaan_item_id')->get();

        return Excel::download(new BkuKasMasukExport($rows, $periodeLabel), 'bku-kas-masuk.xlsx');
    }

    /**
     * @return array<string, string>
     */
    private function ekstrakFilter(Request $request): array
    {
        return [
            'tab' => $this->tabValid($request->string('tab')->toString()),
            'tanggal_awal' => $request->string('tanggal_awal')->toString(),
            'tanggal_akhir' => $request->string('tanggal_akhir')->toString(),
            'dana_kelompok_id' => $request->string('dana_kelompok_id')->toString(),
            'metode_bayar_id' => $request->string('metode_bayar_id')->toString(),
            'rekening_id' => $request->string('rekening_id')->toString(),
            'jenis_keluar' => $request->string('jenis_keluar')->toString(),
            'cari' => $request->string('cari')->toString(),
        ];
    }

    private function tabValid(string $tab): string
    {
        return in_array($tab, ['masuk', 'keluar', 'mutasi'], true) ? $tab : 'masuk';
    }

    /**
     * @param  array<string, string>  $filter
     */
    private function labelPeriode(array $filter): string
    {
        $awal = $filter['tanggal_awal'] ?: null;
        $akhir = $filter['tanggal_akhir'] ?: null;

        if ($awal && $akhir) {
            return "{$awal} s.d. {$akhir}";
        }
        if ($awal) {
            return "Mulai {$awal}";
        }
        if ($akhir) {
            return "Sampai {$akhir}";
        }

        return 'Semua Periode';
    }
}
