<?php

namespace App\Http\Controllers\Pkp\Bku;

use App\Actions\Keuangan\Bku\HapusBkuCashOpnameMassal;
use App\Actions\Keuangan\Bku\SimpanBkuCashOpname;
use App\Http\Controllers\Controller;
use App\Models\BkuCashOpname;
use App\Models\BkuDebit;
use App\Models\BkuKredit;
use App\Services\Keuangan\AksesKeuanganService;
use App\Services\Keuangan\Bku\BkuKwitansiService;
use App\Services\Keuangan\Bku\BkuReferensi;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class BkuCashOpnameController extends Controller
{
    public function __construct(
        private readonly AksesKeuanganService $akses,
    ) {}

    public function index(Request $request): Response
    {
        $this->akses->pastikanBolehLihat($request->user());

        $perPage = (int) $request->query('per_page', 10);
        if (! in_array($perPage, [10, 25, 50, 100], true)) {
            $perPage = 10;
        }

        $totalDebit = (int) BkuDebit::query()->sum('debit');
        $totalKredit = (int) BkuKredit::query()->sum('kredit');
        $saldoAccounting = $totalDebit - $totalKredit;
        $totalRiwayat = (int) BkuCashOpname::query()->count();

        $terakhir = BkuCashOpname::query()
            ->orderByDesc('tanggal')
            ->orderByDesc('id')
            ->first();

        $paginated = BkuCashOpname::query()
            ->orderByDesc('tanggal')
            ->orderByDesc('id')
            ->paginate($perPage)
            ->withQueryString();

        $items = $paginated->getCollection()->map(fn (BkuCashOpname $o) => $this->formatRow($o))->values()->all();

        return Inertia::render('pkp/keuangan/kas-opname/index', [
            'ringkasan' => [
                'total_debit' => $totalDebit,
                'total_kredit' => $totalKredit,
                'saldo_accounting' => $saldoAccounting,
                'total_riwayat' => $totalRiwayat,
                'tanggal_hari_ini' => now('Asia/Jakarta')->toDateString(),
                'tanggal_teks' => BkuKwitansiService::tanggalPanjangIndo(now('Asia/Jakarta')),
            ],
            'terakhir' => $terakhir ? $this->formatRow($terakhir) : null,
            'items' => $items,
            'pagination' => [
                'current_page' => $paginated->currentPage(),
                'last_page' => $paginated->lastPage(),
                'per_page' => $paginated->perPage(),
                'total' => $paginated->total(),
                'from' => $paginated->firstItem() ?? 0,
                'to' => $paginated->lastItem() ?? 0,
            ],
            'opsi' => [
                'kertas' => BkuReferensi::PECAHAN_KERTAS,
                'logam' => BkuReferensi::PECAHAN_LOGAM,
            ],
            'akses' => [
                'boleh_kelola' => $this->akses->bolehKelola($request->user()),
            ],
        ]);
    }

    public function show(Request $request, BkuCashOpname $opname): Response
    {
        $this->akses->pastikanBolehLihat($request->user());

        $row = $this->formatRow($opname);
        $totalLembar = $opname->kertas_100000 + $opname->kertas_50000 + $opname->kertas_20000
            + $opname->kertas_10000 + $opname->kertas_5000 + $opname->kertas_2000 + $opname->kertas_1000;
        $totalKeping = $opname->logam_1000 + $opname->logam_500 + $opname->logam_200 + $opname->logam_100 + $opname->logam_50;

        return Inertia::render('pkp/keuangan/kas-opname/show', [
            'item' => [
                ...$row,
                'tanggal_panjang' => BkuKwitansiService::tanggalPanjangIndo($opname->tanggal),
                'total_lembar' => $totalLembar,
                'total_keping' => $totalKeping,
            ],
            'opsi' => [
                'kertas' => BkuReferensi::PECAHAN_KERTAS,
                'logam' => BkuReferensi::PECAHAN_LOGAM,
            ],
            'akses' => [
                'boleh_kelola' => $this->akses->bolehKelola($request->user()),
            ],
        ]);
    }

    public function store(Request $request, SimpanBkuCashOpname $action): RedirectResponse
    {
        $opname = $action->jalankan($request->all());

        return back()
            ->with('success', $request->filled('id') ? 'Data Cash Opname berhasil diperbarui.' : 'Data Cash Opname berhasil disimpan.')
            ->with('saved_opname_id', $opname->id);
    }

    public function hapusMassal(Request $request, HapusBkuCashOpnameMassal $action): RedirectResponse
    {
        $jumlah = $action->jalankan($request->all());

        if ($request->boolean('ke_daftar')) {
            return redirect()
                ->route('pkp.keuangan.kas-opname.index')
                ->with('success', 'Data Cash Opname berhasil dihapus.');
        }

        return back()->with('success', "{$jumlah} data Cash Opname berhasil dihapus.");
    }

    public function cetak(Request $request, BkuCashOpname $opname): View
    {
        $this->akses->pastikanBolehLihat($request->user());

        return view('print.bku.cash-opname', [
            'opname' => $opname,
            'tanggal_lengkap' => BkuKwitansiService::tanggalPanjangIndo($opname->tanggal),
            'penandatangan' => BkuReferensi::penandatanganCashOpname(),
            'logo_url' => asset('images/logo-baznas-cianjur.png'),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function formatRow(BkuCashOpname $o): array
    {
        // Hitung ulang selisih = total_tunai - saldo_accounting persis cashopname.php
        $selisih = (int) $o->total_tunai - (int) $o->saldo_accounting;

        return [
            'id' => $o->id,
            'tanggal' => $o->tanggal?->format('Y-m-d') ?? '',
            'tanggal_label' => $o->tanggal?->format('d/m/Y') ?? '—',
            'kertas_100000' => (int) $o->kertas_100000,
            'kertas_50000' => (int) $o->kertas_50000,
            'kertas_20000' => (int) $o->kertas_20000,
            'kertas_10000' => (int) $o->kertas_10000,
            'kertas_5000' => (int) $o->kertas_5000,
            'kertas_2000' => (int) $o->kertas_2000,
            'kertas_1000' => (int) $o->kertas_1000,
            'logam_1000' => (int) $o->logam_1000,
            'logam_500' => (int) $o->logam_500,
            'logam_200' => (int) $o->logam_200,
            'logam_100' => (int) $o->logam_100,
            'logam_50' => (int) $o->logam_50,
            'total_kertas' => (int) $o->total_kertas,
            'total_logam' => (int) $o->total_logam,
            'total_tunai' => (int) $o->total_tunai,
            'saldo_accounting' => (int) $o->saldo_accounting,
            'selisih' => $selisih,
            'keterangan' => $o->keterangan ?? '',
        ];
    }
}
