<?php

namespace App\Http\Controllers\Pkp\Bku;

use App\Actions\Keuangan\Bku\HapusBkuDebitMassal;
use App\Actions\Keuangan\Bku\ImporBkuDebitCsv;
use App\Actions\Keuangan\Bku\SimpanBkuDebit;
use App\Exports\Bku\BkuDebitExport;
use App\Http\Controllers\Controller;
use App\Models\BkuDebit;
use App\Services\Keuangan\AksesKeuanganService;
use App\Services\Keuangan\Bku\BkuReferensi;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;

class BkuDebitController extends Controller
{
    public function __construct(
        private readonly AksesKeuanganService $akses,
    ) {}

    public function index(Request $request): Response
    {
        $this->akses->pastikanBolehLihat($request->user());

        $search = trim((string) $request->query('search', ''));
        $date = trim((string) $request->query('date', ''));
        $perPage = (int) $request->query('per_page', 10);
        if (! in_array($perPage, [10, 25, 50, 100], true)) {
            $perPage = 10;
        }

        $totalDebitGlobal = (int) BkuDebit::query()->sum('debit');
        $jumlahTransaksiGlobal = (int) BkuDebit::query()->count();

        $query = $this->bangunQuery($search, $date);
        $paginated = $query
            ->orderByDesc('tanggal')
            ->orderByDesc('id')
            ->paginate($perPage)
            ->withQueryString();

        $items = $paginated->getCollection()->map(fn (BkuDebit $d) => [
            'id' => $d->id,
            'tanggal' => $d->tanggal?->format('Y-m-d') ?? '',
            'tanggal_label' => $d->tanggal?->format('d/m/Y') ?? '—',
            'nama' => $d->nama,
            'nama_bank' => $d->nama_bank ?? '',
            'uraian' => $d->uraian,
            'debit' => (int) $d->debit,
            'jenis_dana' => $d->jenis_dana,
            'keterangan' => $d->keterangan ?? '',
            'pencairan_id' => $d->pencairan_id,
        ])->values()->all();

        return Inertia::render('pkp/keuangan/debit/index', [
            'ringkasan' => [
                'total_debit' => $totalDebitGlobal,
                'jumlah_transaksi' => $jumlahTransaksiGlobal,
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
                'search' => $search,
                'date' => $date,
                'per_page' => $perPage,
            ],
            'opsi' => [
                'bank' => BkuReferensi::BANK_OPTIONS,
                'jenis_dana' => BkuReferensi::JENIS_DANA_DEBIT,
            ],
            'akses' => [
                'boleh_kelola' => $this->akses->bolehKelola($request->user()),
            ],
        ]);
    }

    public function store(Request $request, SimpanBkuDebit $action): RedirectResponse
    {
        $action->jalankan($request->all());

        return back()->with('success', $request->filled('id') ? 'Transaksi debit berhasil diperbarui.' : 'Transaksi debit berhasil ditambahkan.');
    }

    public function hapusMassal(Request $request, HapusBkuDebitMassal $action): RedirectResponse
    {
        $jumlah = $action->jalankan($request->all());

        return back()->with('success', "{$jumlah} transaksi debit berhasil dihapus.");
    }

    public function impor(Request $request, ImporBkuDebitCsv $action): RedirectResponse
    {
        $hasil = $action->jalankan(['file' => $request->file('file')]);

        $pesan = "Impor CSV selesai: {$hasil['inserted']} baris tersimpan";
        if ($hasil['skipped'] > 0) {
            $pesan .= ", {$hasil['skipped']} baris dilewati.";
        } else {
            $pesan .= '.';
        }

        return back()
            ->with('success', $pesan)
            ->with('impor_detail', $hasil);
    }

    public function templateImpor(Request $request): StreamedResponse
    {
        $this->akses->pastikanBolehKelola($request->user());

        $hariIni = now('Asia/Jakarta')->toDateString();

        return response()->streamDownload(function () use ($hariIni): void {
            echo "\xEF\xBB\xBF";
            $out = fopen('php://output', 'w');
            fputcsv($out, ['Tanggal', 'Nama', 'Uraian', 'Debit', 'Jenis Dana', 'Keterangan']);
            fputcsv($out, [$hariIni, 'H. Ahmad Fauzi', 'Zakat Mal Bulanan', '5000000', 'Dana Zakat', 'Transfer BJB']);
            fputcsv($out, [$hariIni, 'Ibu Siti Aminah', 'Infaq Operasional', '1500000', 'Dana Infaq', 'Tunai']);
            fclose($out);
        }, 'template_import_debit.csv', [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    public function excel(Request $request): BinaryFileResponse
    {
        $this->akses->pastikanBolehLihat($request->user());

        $search = trim((string) $request->query('search', ''));
        $date = trim((string) $request->query('date', ''));

        $rows = $this->bangunQuery($search, $date)
            ->orderByDesc('tanggal')
            ->orderByDesc('id')
            ->get();

        $namaBerkas = 'Laporan_Debit_'.now('Asia/Jakarta')->format('Ymd_His').'.xlsx';

        return Excel::download(new BkuDebitExport($rows), $namaBerkas);
    }

    public function cetak(Request $request): View
    {
        $this->akses->pastikanBolehLihat($request->user());

        $search = trim((string) $request->query('search', ''));
        $date = trim((string) $request->query('date', ''));

        $rows = $this->bangunQuery($search, $date)
            ->orderByDesc('tanggal')
            ->orderByDesc('id')
            ->get();

        return view('print.bku.laporan-debit', [
            'rows' => $rows,
            'total_debit' => (int) $rows->sum('debit'),
            'search' => $search,
            'date' => $date,
            'dicetak_pada' => now('Asia/Jakarta')->format('d/m/Y H:i'),
        ]);
    }

    /**
     * @return Builder<BkuDebit>
     */
    private function bangunQuery(string $search, string $date): Builder
    {
        return BkuDebit::query()
            ->when($search !== '', fn (Builder $q) => $q->where('nama', 'ilike', "%{$search}%"))
            ->when($date !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $date), fn (Builder $q) => $q->whereDate('tanggal', $date));
    }
}
