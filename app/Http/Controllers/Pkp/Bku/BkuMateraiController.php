<?php

namespace App\Http\Controllers\Pkp\Bku;

use App\Actions\Keuangan\Bku\HapusBkuMateraiMassal;
use App\Actions\Keuangan\Bku\SimpanBkuMaterai;
use App\Exports\Bku\BkuMateraiExport;
use App\Http\Controllers\Controller;
use App\Models\BkuMateraiKeluar;
use App\Models\BkuMateraiMasuk;
use App\Services\Keuangan\AksesKeuanganService;
use App\Services\Keuangan\Bku\BkuKwitansiService;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class BkuMateraiController extends Controller
{
    public function __construct(
        private readonly AksesKeuanganService $akses,
    ) {}

    public function index(Request $request, string $tipe): Response
    {
        $this->akses->pastikanBolehLihat($request->user());
        $tipe = $this->normalisasiTipe($tipe);

        $filter = $this->ekstrakFilter($request);
        $perPage = (int) $request->query('per_page', 20);
        if (! in_array($perPage, [10, 20, 50, 100], true)) {
            $perPage = 20;
        }

        $query = $this->bangunQuery($tipe, $filter);
        $totalNominalFilter = (int) (clone $query)->sum('total');
        $totalLembarFilter = (int) (clone $query)->sum('jumlah_lembar');

        $paginated = $query
            ->orderByDesc('tanggal')
            ->orderByDesc('id')
            ->paginate($perPage)
            ->withQueryString();

        // Saldo Materai GLOBAL (tidak terpengaruh filter)
        $masukRp = (int) BkuMateraiMasuk::query()->sum('total');
        $masukLbr = (int) BkuMateraiMasuk::query()->sum('jumlah_lembar');
        $keluarRp = (int) BkuMateraiKeluar::query()->sum('total');
        $keluarLbr = (int) BkuMateraiKeluar::query()->sum('jumlah_lembar');

        $items = $paginated->getCollection()->map(function ($m) use ($tipe): array {
            return [
                'id' => $m->id,
                'tanggal' => $m->tanggal?->format('Y-m-d') ?? '',
                'tanggal_label' => $m->tanggal?->format('d/m/Y') ?? '—',
                'uraian' => $m->uraian,
                'pihak' => $tipe === 'kredit' ? ($m->pemohon ?? '') : ($m->sumber ?? ''),
                'jumlah_lembar' => (int) $m->jumlah_lembar,
                'harga_satuan' => (int) $m->harga_satuan,
                'total' => (int) $m->total,
                'keterangan' => $m->keterangan ?? '',
            ];
        })->values()->all();

        return Inertia::render('pkp/keuangan/materai/index', [
            'tipe' => $tipe,
            'ringkasan' => [
                'total_nominal' => $totalNominalFilter,
                'total_lembar' => $totalLembarFilter,
                'saldo_rp' => $masukRp - $keluarRp,
                'saldo_lembar' => $masukLbr - $keluarLbr,
            ],
            'items' => $items,
            'pagination' => [
                'current_page' => $paginated->currentPage(),
                'last_page' => $paginated->lastPage(),
                'per_page' => $paginated->perPage(),
                'total' => $paginated->total(),
                'from' => $paginated->firstItem() ?? 0,
                'to' => $paginated->lastItem() ?? 0,
            ],
            'filter' => [
                ...$filter,
                'per_page' => $perPage,
            ],
            'akses' => [
                'boleh_kelola' => $this->akses->bolehKelola($request->user()),
            ],
        ]);
    }

    public function store(Request $request, string $tipe, SimpanBkuMaterai $action): RedirectResponse
    {
        $tipe = $this->normalisasiTipe($tipe);
        $action->jalankan([...$request->all(), 'tipe' => $tipe]);

        $label = $tipe === 'kredit' ? 'Kredit Materai' : 'Debit Materai';

        return back()->with('success', $request->filled('id') ? "Data {$label} berhasil diperbarui." : "Data {$label} berhasil ditambahkan.");
    }

    public function hapusMassal(Request $request, string $tipe, HapusBkuMateraiMassal $action): RedirectResponse
    {
        $tipe = $this->normalisasiTipe($tipe);
        $jumlah = $action->jalankan([...$request->all(), 'tipe' => $tipe]);

        return back()->with('success', "{$jumlah} data materai berhasil dihapus.");
    }

    public function excel(Request $request, string $tipe): BinaryFileResponse
    {
        $this->akses->pastikanBolehLihat($request->user());
        $tipe = $this->normalisasiTipe($tipe);
        $filter = $this->ekstrakFilter($request);

        $rows = $this->bangunQuery($tipe, $filter)
            ->orderByDesc('tanggal')
            ->orderByDesc('id')
            ->get();

        $subjudul = $this->bangunSubjudul($filter, false, $rows->count());
        $prefix = $tipe === 'kredit' ? 'Kredit_Materai' : 'Debit_Materai';
        $namaBerkas = "{$prefix}_BKU_BAZNAS_".now('Asia/Jakarta')->format('Ymd').'.xlsx';

        return Excel::download(new BkuMateraiExport($tipe, $rows, $subjudul), $namaBerkas);
    }

    public function cetak(Request $request, string $tipe): View
    {
        $this->akses->pastikanBolehLihat($request->user());
        $tipe = $this->normalisasiTipe($tipe);
        $filter = $this->ekstrakFilter($request);

        $ids = array_values(array_unique(array_filter(
            array_map('intval', explode(',', trim((string) $request->query('ids', '')))),
            fn (int $n) => $n > 0,
        )));

        $modelClass = $tipe === 'kredit' ? BkuMateraiKeluar::class : BkuMateraiMasuk::class;

        if (! empty($ids)) {
            $rows = $modelClass::query()->whereIn('id', $ids)->orderByDesc('tanggal')->orderByDesc('id')->get();
            $subjudul = $this->bangunSubjudul($filter, true, $rows->count());
        } else {
            $rows = $this->bangunQuery($tipe, $filter)->orderByDesc('tanggal')->orderByDesc('id')->get();
            $subjudul = $this->bangunSubjudul($filter, false, $rows->count());
        }

        return view('print.bku.laporan-materai', [
            'tipe' => $tipe,
            'rows' => $rows,
            'total_lembar' => (int) $rows->sum('jumlah_lembar'),
            'total_rp' => (int) $rows->sum('total'),
            'subjudul' => $subjudul,
        ]);
    }

    private function normalisasiTipe(string $tipe): string
    {
        abort_unless(in_array($tipe, ['debit', 'kredit'], true), 404);

        return $tipe;
    }

    /**
     * @return array{search: string, dari: string, sampai: string, bulan: string}
     */
    private function ekstrakFilter(Request $request): array
    {
        $dari = trim((string) $request->query('dari', ''));
        $sampai = trim((string) $request->query('sampai', ''));
        if ($dari !== '' && $sampai !== '' && $dari > $sampai) {
            [$dari, $sampai] = [$sampai, $dari];
        }

        return [
            'search' => trim((string) $request->query('search', '')),
            'dari' => preg_match('/^\d{4}-\d{2}-\d{2}$/', $dari) ? $dari : '',
            'sampai' => preg_match('/^\d{4}-\d{2}-\d{2}$/', $sampai) ? $sampai : '',
            'bulan' => preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', trim((string) $request->query('bulan', '')))
                ? trim((string) $request->query('bulan', ''))
                : '',
        ];
    }

    /**
     * @param  array{search: string, dari: string, sampai: string, bulan: string}  $f
     * @return Builder<BkuMateraiMasuk>|Builder<BkuMateraiKeluar>
     */
    private function bangunQuery(string $tipe, array $f): Builder
    {
        $kolomPihak = $tipe === 'kredit' ? 'pemohon' : 'sumber';
        $q = $tipe === 'kredit' ? BkuMateraiKeluar::query() : BkuMateraiMasuk::query();

        return $q
            ->when($f['search'] !== '', function (Builder $sub) use ($f, $kolomPihak): void {
                $sub->where(function (Builder $inner) use ($f, $kolomPihak): void {
                    $inner->where('uraian', 'ilike', "%{$f['search']}%")
                        ->orWhere($kolomPihak, 'ilike', "%{$f['search']}%");
                });
            })
            ->when($f['dari'] !== '', fn (Builder $sub) => $sub->whereDate('tanggal', '>=', $f['dari']))
            ->when($f['sampai'] !== '', fn (Builder $sub) => $sub->whereDate('tanggal', '<=', $f['sampai']))
            ->when($f['bulan'] !== '', fn (Builder $sub) => $sub->whereRaw("TO_CHAR(tanggal, 'YYYY-MM') = ?", [$f['bulan']]));
    }

    /**
     * @param  array{search: string, dari: string, sampai: string, bulan: string}  $f
     */
    private function bangunSubjudul(array $f, bool $terpilih, int $jumlah): string
    {
        $tglSekarang = BkuKwitansiService::tanggalIndo(now('Asia/Jakarta'));
        if ($terpilih) {
            return "Data Terpilih ({$jumlah} transaksi) — {$tglSekarang}";
        }

        $bagian = [];
        if ($f['bulan'] !== '') {
            $bagian[] = 'Bulan: '.$f['bulan'];
        }
        if ($f['dari'] !== '' || $f['sampai'] !== '') {
            $bagian[] = 'Tanggal: '.($f['dari'] ?: '…').' s/d '.($f['sampai'] ?: '…');
        }
        if ($f['search'] !== '') {
            $bagian[] = 'Cari: '.$f['search'];
        }

        return ! empty($bagian) ? implode(' | ', $bagian) : "Semua Data — {$tglSekarang}";
    }
}
