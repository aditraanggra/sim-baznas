<?php

namespace App\Http\Controllers\Pkp\Bku;

use App\Actions\Keuangan\Bku\HapusBkuPencairanMassal;
use App\Actions\Keuangan\Bku\SimpanBkuPencairan;
use App\Http\Controllers\Controller;
use App\Models\BkuPencairan;
use App\Models\BkuPencairanBank;
use App\Services\Keuangan\AksesKeuanganService;
use App\Services\Keuangan\Bku\BkuKwitansiService;
use App\Services\Keuangan\Bku\BkuReferensi;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class BkuPencairanController extends Controller
{
    public function __construct(
        private readonly AksesKeuanganService $akses,
    ) {}

    public function index(Request $request): Response
    {
        $this->akses->pastikanBolehLihat($request->user());

        $filter = $this->ekstrakFilter($request);
        $tahun = (int) $request->query('tahun', now('Asia/Jakarta')->year);
        if ($tahun < 2000 || $tahun > 2100) {
            $tahun = (int) now('Asia/Jakarta')->year;
        }
        $perPage = (int) $request->query('per_page', 20);
        if (! in_array($perPage, [10, 20, 50, 100], true)) {
            $perPage = 20;
        }

        // Statistik global (tanpa filter)
        $totalNominalGlobal = (int) BkuPencairan::query()->sum('nominal');
        $jumlahNotaGlobal = (int) BkuPencairan::query()->count();

        // Tahun opsi & rekap bulanan 12 bulan untuk tahun terpilih
        $tahunDb = BkuPencairan::query()
            ->selectRaw('DISTINCT EXTRACT(YEAR FROM tanggal)::int AS y')
            ->orderByDesc('y')
            ->pluck('y')
            ->map(fn ($v) => (int) $v)
            ->all();
        $tahunSekarang = (int) now('Asia/Jakarta')->year;
        $tahunOpsi = array_values(array_unique([$tahunSekarang, $tahun, ...$tahunDb]));
        rsort($tahunOpsi);

        $rekapRows = BkuPencairan::query()
            ->whereRaw('EXTRACT(YEAR FROM tanggal)::int = ?', [$tahun])
            ->selectRaw('EXTRACT(MONTH FROM tanggal)::int AS bln, COALESCE(SUM(nominal), 0) AS total, COUNT(*) AS cnt')
            ->groupByRaw('EXTRACT(MONTH FROM tanggal)::int')
            ->get()
            ->keyBy('bln');

        $rekapBulanan = [];
        $totalTahun = 0;
        $notaTahun = 0;
        $maxBulan = 0;
        for ($m = 1; $m <= 12; $m++) {
            $r = $rekapRows->get($m);
            $t = $r ? (int) $r->total : 0;
            $c = $r ? (int) $r->cnt : 0;
            $totalTahun += $t;
            $notaTahun += $c;
            if ($t > $maxBulan) {
                $maxBulan = $t;
            }
            $rekapBulanan[] = [
                'bulan' => $m,
                'kode' => sprintf('%04d-%02d', $tahun, $m),
                'nama' => BkuKwitansiService::BULAN_INDO[$m],
                'total' => $t,
                'jumlah_nota' => $c,
            ];
        }
        foreach ($rekapBulanan as &$rb) {
            $rb['persen'] = $rb['total'] > 0 && $maxBulan > 0 ? max(4, (int) round(($rb['total'] / $maxBulan) * 100)) : 0;
        }
        unset($rb);

        // Opsi bank dinamis di filter mengikuti filter non-bank
        $filterTanpaBank = [...$filter, 'bank' => ''];
        $idNonBank = $this->bangunQuery($filterTanpaBank)->pluck('id')->all();
        $bankFilterOpsi = ! empty($idNonBank)
            ? BkuPencairanBank::query()
                ->whereIn('pencairan_id', $idNonBank)
                ->where('nama_bank', '!=', '')
                ->select('nama_bank')
                ->distinct()
                ->orderBy('nama_bank')
                ->pluck('nama_bank')
                ->all()
            : [];

        $paginated = $this->bangunQuery($filter)
            ->with(['items', 'banks'])
            ->orderByDesc('tanggal')
            ->orderByDesc('id')
            ->paginate($perPage)
            ->withQueryString();

        $items = $paginated->getCollection()->map(fn (BkuPencairan $p) => $this->formatRow($p))->values()->all();

        $editItem = null;
        if ($request->filled('edit')) {
            $found = BkuPencairan::with(['items', 'banks'])->find((int) $request->query('edit'));
            if ($found) {
                $editItem = $this->formatRow($found);
            }
        }

        return Inertia::render('pkp/keuangan/pencairan/index', [
            'ringkasan' => [
                'total_nominal' => $totalNominalGlobal,
                'jumlah_nota' => $jumlahNotaGlobal,
            ],
            'rekap_bulanan' => [
                'tahun' => $tahun,
                'tahun_opsi' => $tahunOpsi,
                'total_tahun' => $totalTahun,
                'nota_tahun' => $notaTahun,
                'bulan' => $rekapBulanan,
            ],
            'items' => $items,
            'edit_item' => $editItem,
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
                'tahun' => $tahun,
                'per_page' => $perPage,
            ],
            'opsi' => [
                'bank' => BkuReferensi::BANK_OPTIONS,
                'bank_filter' => $bankFilterOpsi,
                'sumber_dana' => BkuReferensi::JENIS_DANA_DEBIT,
                'defaults' => BkuReferensi::pencairanDefaults(),
            ],
            'akses' => [
                'boleh_kelola' => $this->akses->bolehKelola($request->user()),
            ],
        ]);
    }

    public function show(Request $request, BkuPencairan $pencairan): Response
    {
        $this->akses->pastikanBolehLihat($request->user());
        $pencairan->load(['items', 'banks']);

        return Inertia::render('pkp/keuangan/pencairan/show', [
            'item' => $this->formatRow($pencairan),
            'akses' => [
                'boleh_kelola' => $this->akses->bolehKelola($request->user()),
            ],
        ]);
    }

    public function store(Request $request, SimpanBkuPencairan $action): RedirectResponse
    {
        $pencairan = $action->jalankan($request->all());

        if ($request->boolean('kembali_ke_detail')) {
            return redirect()
                ->route('pkp.keuangan.pencairan.show', $pencairan->id)
                ->with('success', 'Nota pencairan dana berhasil diperbarui dan disinkronkan ke Debit.');
        }

        return back()->with('success', $request->filled('id')
            ? 'Nota pencairan dana berhasil diperbarui dan disinkronkan ke Debit.'
            : 'Nota pencairan dana berhasil disimpan dan disinkronkan ke Debit.');
    }

    public function hapusMassal(Request $request, HapusBkuPencairanMassal $action): RedirectResponse
    {
        $jumlah = $action->jalankan($request->all());

        if ($request->boolean('ke_daftar')) {
            return redirect()
                ->route('pkp.keuangan.pencairan.index')
                ->with('success', 'Nota pencairan dana dan data Debit terkait berhasil dihapus.');
        }

        return back()->with('success', "{$jumlah} nota pencairan dana (beserta Debit terkait) berhasil dihapus.");
    }

    public function cetak(Request $request, BkuPencairan $pencairan): View
    {
        $this->akses->pastikanBolehLihat($request->user());
        $pencairan->load(['items', 'banks']);

        $banks = $pencairan->banks->isNotEmpty()
            ? $pencairan->banks->map(fn ($b) => ['nama_bank' => $b->nama_bank, 'nominal' => (int) $b->nominal])->all()
            : ($pencairan->nama_bank !== '' ? [['nama_bank' => $pencairan->nama_bank, 'nominal' => (int) $pencairan->nominal]] : []);

        return view('print.bku.pencairan', [
            'pencairan' => $pencairan,
            'banks' => $banks,
            'logo_url' => asset('images/logo-baznas-cianjur.png'),
        ]);
    }

    /**
     * @return array{search: string, dari: string, sampai: string, bulan: string, bank: string}
     */
    private function ekstrakFilter(Request $request): array
    {
        $dari = trim((string) $request->query('dari', ''));
        $sampai = trim((string) $request->query('sampai', ''));
        $dateLegacy = trim((string) $request->query('date', ''));
        if ($dari === '' && $sampai === '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $dateLegacy)) {
            $dari = $dateLegacy;
            $sampai = $dateLegacy;
        }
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
            'bank' => trim((string) $request->query('bank', '')),
        ];
    }

    /**
     * @param  array{search: string, dari: string, sampai: string, bulan: string, bank: string}  $f
     * @return Builder<BkuPencairan>
     */
    private function bangunQuery(array $f): Builder
    {
        return BkuPencairan::query()
            ->when($f['search'] !== '', function (Builder $q) use ($f): void {
                $q->where(function (Builder $sub) use ($f): void {
                    $sub->where('nama_bank', 'ilike', "%{$f['search']}%")
                        ->orWhere('perihal', 'ilike', "%{$f['search']}%")
                        ->orWhere('untuk', 'ilike', "%{$f['search']}%")
                        ->orWhereHas('items', fn (Builder $iq) => $iq->where('keterangan', 'ilike', "%{$f['search']}%"))
                        ->orWhereHas('banks', fn (Builder $bq) => $bq->where('nama_bank', 'ilike', "%{$f['search']}%"));
                });
            })
            ->when($f['dari'] !== '', fn (Builder $q) => $q->whereDate('tanggal', '>=', $f['dari']))
            ->when($f['sampai'] !== '', fn (Builder $q) => $q->whereDate('tanggal', '<=', $f['sampai']))
            ->when($f['bulan'] !== '', fn (Builder $q) => $q->whereRaw("TO_CHAR(tanggal, 'YYYY-MM') = ?", [$f['bulan']]))
            ->when($f['bank'] !== '', fn (Builder $q) => $q->whereHas('banks', fn (Builder $bq) => $bq->where('nama_bank', $f['bank'])));
    }

    /**
     * @return array<string, mixed>
     */
    private function formatRow(BkuPencairan $p): array
    {
        $items = $p->items->map(fn ($it) => [
            'id' => $it->id,
            'keterangan' => $it->keterangan,
            'nominal' => (int) $it->nominal,
            'sumber_dana' => $it->sumber_dana,
        ])->values()->all();

        $banks = $p->banks->map(fn ($b) => [
            'id' => $b->id,
            'nama_bank' => $b->nama_bank,
            'nominal' => (int) $b->nominal,
        ])->values()->all();

        if (empty($banks) && $p->nama_bank !== '') {
            $banks = [['id' => 0, 'nama_bank' => $p->nama_bank, 'nominal' => (int) $p->nominal]];
        }

        $sumberUnik = array_values(array_unique(array_filter(array_column($items, 'sumber_dana'))));

        return [
            'id' => $p->id,
            'tanggal' => $p->tanggal?->format('Y-m-d') ?? '',
            'tanggal_label' => $p->tanggal?->format('d/m/Y') ?? '—',
            'nota' => $p->nota,
            'untuk' => $p->untuk,
            'dari' => $p->dari,
            'lampiran' => $p->lampiran ?? '',
            'perihal' => $p->perihal,
            'nama_bank' => $p->nama_bank,
            'nominal' => (int) $p->nominal,
            'catatan' => $p->catatan ?? '',
            'diajukan_oleh' => $p->diajukan_oleh,
            'diperiksa' => $p->diperiksa,
            'diketahui' => $p->diketahui,
            'disetujui' => $p->disetujui,
            'items' => $items,
            'banks' => $banks,
            'sumber_dana_unik' => $sumberUnik,
        ];
    }
}
