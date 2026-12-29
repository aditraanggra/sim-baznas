<?php

namespace App\Http\Controllers\Pkp\Bku;

use App\Actions\Keuangan\Bku\HapusBkuKreditMassal;
use App\Actions\Keuangan\Bku\ImporBkuKreditExcel;
use App\Actions\Keuangan\Bku\SimpanBkuKredit;
use App\Exports\Bku\BkuKreditExport;
use App\Exports\Bku\TemplateImporBkuKreditExport;
use App\Http\Controllers\Controller;
use App\Models\BkuDebit;
use App\Models\BkuKredit;
use App\Services\Keuangan\AksesKeuanganService;
use App\Services\Keuangan\Bku\BkuKwitansiService;
use App\Services\Keuangan\Bku\BkuReferensi;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class BkuKreditController extends Controller
{
    public function __construct(
        private readonly AksesKeuanganService $akses,
    ) {}

    public function index(Request $request): Response
    {
        $this->akses->pastikanBolehLihat($request->user());

        $filter = $this->ekstrakFilter($request);
        $perPage = (int) $request->query('per_page', $request->query('perpage', 20));
        if (! in_array($perPage, [10, 20, 50, 100], true)) {
            $perPage = 20;
        }

        $totalDebit = (int) BkuDebit::query()->sum('debit');
        $jumlahDebit = (int) BkuDebit::query()->count();
        $totalKredit = (int) BkuKredit::query()->sum('kredit');
        $jumlahKredit = (int) BkuKredit::query()->count();
        $saldoAkhir = $totalDebit - $totalKredit;

        $query = $this->bangunQuery($filter);
        $paginated = $query
            ->orderByDesc('tanggal')
            ->orderByDesc('id')
            ->paginate($perPage)
            ->withQueryString();

        // Daftar akun dinamis sesuai filter non-akun (persis kredit.php)
        $filterTanpaAkun = [...$filter, 'akun' => ''];
        $akunOpsiFilter = $this->bangunQuery($filterTanpaAkun)
            ->where('akun_keuangan', '!=', '')
            ->select('akun_keuangan')
            ->distinct()
            ->orderBy('akun_keuangan')
            ->pluck('akun_keuangan')
            ->all();

        $items = $paginated->getCollection()->map(fn (BkuKredit $k) => $this->formatRow($k))->values()->all();

        // Dukungan deep-link ?edit=ID dari halaman detail
        $editItem = null;
        if ($request->filled('edit')) {
            $found = BkuKredit::find((int) $request->query('edit'));
            if ($found) {
                $editItem = $this->formatRow($found);
            }
        }

        $autoCek = $filter['dari'] !== '' || $filter['sampai'] !== '' || $filter['bulan'] !== '';

        return Inertia::render('pkp/keuangan/kredit/index', [
            'ringkasan' => [
                'total_debit' => $totalDebit,
                'jumlah_debit' => $jumlahDebit,
                'total_kredit' => $totalKredit,
                'jumlah_kredit' => $jumlahKredit,
                'saldo_akhir' => $saldoAkhir,
                'total_transaksi' => $jumlahDebit + $jumlahKredit,
            ],
            'items' => $items,
            'edit_item' => $editItem,
            'auto_cek' => $autoCek,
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
            'opsi' => [
                'akun_grup' => BkuReferensi::AKUN_KREDIT_GRUP,
                'akun_filter' => $akunOpsiFilter,
                'jenis_dana_form' => BkuReferensi::JENIS_DANA_KREDIT_FORM,
                'jenis_dana_filter' => BkuReferensi::JENIS_DANA_FILTER,
                'program' => BkuReferensi::PROGRAM_KREDIT,
                'bidang' => BkuReferensi::BIDANG_KREDIT,
                'bank' => BkuReferensi::BANK_OPTIONS,
                'asnaf' => BkuReferensi::ASNAF_LIST,
            ],
            'akses' => [
                'boleh_kelola' => $this->akses->bolehKelola($request->user()),
            ],
        ]);
    }

    public function show(Request $request, BkuKredit $kredit): Response
    {
        $this->akses->pastikanBolehLihat($request->user());

        return Inertia::render('pkp/keuangan/kredit/show', [
            'item' => $this->formatRow($kredit),
            'akses' => [
                'boleh_kelola' => $this->akses->bolehKelola($request->user()),
            ],
        ]);
    }

    public function store(Request $request, SimpanBkuKredit $action): RedirectResponse
    {
        $kredit = $action->jalankan($request->all());

        if ($request->boolean('kembali_ke_detail')) {
            return redirect()
                ->route('pkp.keuangan.kredit.show', $kredit->id)
                ->with('success', 'Transaksi kredit berhasil diperbarui.');
        }

        return back()->with('success', $request->filled('id') ? 'Transaksi kredit berhasil diperbarui.' : 'Transaksi kredit berhasil ditambahkan.');
    }

    public function hapusMassal(Request $request, HapusBkuKreditMassal $action): RedirectResponse
    {
        $jumlah = $action->jalankan($request->all());

        if ($request->boolean('ke_daftar')) {
            return redirect()
                ->route('pkp.keuangan.kredit.index')
                ->with('success', 'Transaksi kredit berhasil dihapus.');
        }

        return back()->with('success', "{$jumlah} transaksi kredit berhasil dihapus.");
    }

    public function impor(Request $request, ImporBkuKreditExcel $action): RedirectResponse
    {
        $hasil = $action->jalankan(['file' => $request->file('file')]);

        $pesan = "Impor Kredit selesai: {$hasil['inserted']} baris tersimpan";
        if ($hasil['skipped'] > 0) {
            $pesan .= ", {$hasil['skipped']} baris dilewati.";
        } else {
            $pesan .= '.';
        }

        return back()
            ->with('success', $pesan)
            ->with('impor_detail', $hasil);
    }

    public function templateImpor(Request $request): BinaryFileResponse
    {
        $this->akses->pastikanBolehKelola($request->user());

        return Excel::download(new TemplateImporBkuKreditExport, 'Template_Import_Kredit_BAZNAS.xlsx');
    }

    public function excel(Request $request): BinaryFileResponse
    {
        $this->akses->pastikanBolehLihat($request->user());

        $filter = $this->ekstrakFilter($request);
        $excludeIds = $this->parseIds($request->query('exclude_ids'));

        $rows = $this->bangunQuery($filter)
            ->when(! empty($excludeIds), fn (Builder $q) => $q->whereNotIn('id', $excludeIds))
            ->orderByDesc('tanggal')
            ->orderByDesc('id')
            ->get();

        $subjudul = $this->bangunSubjudul($filter, false, $rows->count());
        $namaBerkas = 'Kredit_BKU_BAZNAS_'.now('Asia/Jakarta')->format('Ymd').'.xlsx';

        return Excel::download(new BkuKreditExport($rows, $subjudul), $namaBerkas);
    }

    public function cetak(Request $request): View
    {
        $this->akses->pastikanBolehLihat($request->user());

        $ids = $this->parseIds($request->query('ids'));
        $excludeIds = $this->parseIds($request->query('exclude_ids'));
        $filter = $this->ekstrakFilter($request);

        if (! empty($ids)) {
            $rows = BkuKredit::query()
                ->whereIn('id', $ids)
                ->orderByDesc('tanggal')
                ->orderByDesc('id')
                ->get();
            $subjudul = $this->bangunSubjudul($filter, true, $rows->count());
        } else {
            $rows = $this->bangunQuery($filter)
                ->when(! empty($excludeIds), fn (Builder $q) => $q->whereNotIn('id', $excludeIds))
                ->orderByDesc('tanggal')
                ->orderByDesc('id')
                ->get();
            $subjudul = $this->bangunSubjudul($filter, false, $rows->count());
        }

        return view('print.bku.laporan-kredit', [
            'rows' => $rows,
            'total_kredit' => (int) $rows->sum('kredit'),
            'subjudul' => $subjudul,
        ]);
    }

    public function kwitansi(Request $request): View
    {
        $this->akses->pastikanBolehLihat($request->user());

        $ids = $this->parseIds($request->query('ids', $request->query('id')));
        abort_if(empty($ids), 404, 'Data kwitansi tidak ditemukan.');

        $peta = BkuKredit::query()->whereIn('id', $ids)->get()->keyBy('id');
        $halaman = [];
        foreach ($ids as $id) {
            $row = $peta->get($id);
            if ($row) {
                $halaman = [...$halaman, ...BkuKwitansiService::susunHalaman($row)];
            }
        }

        abort_if(empty($halaman), 404, 'Data kwitansi tidak ditemukan.');

        return view('print.bku.kwitansi', [
            'halaman' => $halaman,
            'petugas' => BkuReferensi::petugasKwitansi(),
            'logo_url' => asset('images/logo-baznas-cianjur.png'),
        ]);
    }

    /**
     * @return array{search: string, dari: string, sampai: string, bulan: string, akun: string, dana: string}
     */
    private function ekstrakFilter(Request $request): array
    {
        $search = trim((string) $request->query('search', ''));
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
            'search' => $search,
            'dari' => preg_match('/^\d{4}-\d{2}-\d{2}$/', $dari) ? $dari : '',
            'sampai' => preg_match('/^\d{4}-\d{2}-\d{2}$/', $sampai) ? $sampai : '',
            'bulan' => preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', trim((string) $request->query('bulan', '')))
                ? trim((string) $request->query('bulan', ''))
                : '',
            'akun' => trim((string) $request->query('akun', '')),
            'dana' => trim((string) $request->query('dana', '')),
        ];
    }

    /**
     * @param  array{search: string, dari: string, sampai: string, bulan: string, akun: string, dana: string}  $f
     * @return Builder<BkuKredit>
     */
    private function bangunQuery(array $f): Builder
    {
        return BkuKredit::query()
            ->when($f['search'] !== '', function (Builder $q) use ($f): void {
                $q->where(function (Builder $sub) use ($f): void {
                    $sub->where('pemohon', 'ilike', "%{$f['search']}%")
                        ->orWhere('penerima', 'ilike', "%{$f['search']}%");
                });
            })
            ->when($f['dari'] !== '', fn (Builder $q) => $q->whereDate('tanggal', '>=', $f['dari']))
            ->when($f['sampai'] !== '', fn (Builder $q) => $q->whereDate('tanggal', '<=', $f['sampai']))
            ->when($f['bulan'] !== '', fn (Builder $q) => $q->whereRaw("TO_CHAR(tanggal, 'YYYY-MM') = ?", [$f['bulan']]))
            ->when($f['akun'] !== '', fn (Builder $q) => $q->where('akun_keuangan', $f['akun']))
            ->when($f['dana'] !== '', fn (Builder $q) => $q->where('jenis_dana', $f['dana']));
    }

    /**
     * @return array<string, mixed>
     */
    private function formatRow(BkuKredit $k): array
    {
        $isPindahBuku = strtoupper(trim((string) $k->program)) === 'PINDAH BUKU';

        return [
            'id' => $k->id,
            'tanggal' => $k->tanggal?->format('Y-m-d') ?? '',
            'tanggal_label' => $k->tanggal?->format('d/m/Y') ?? '—',
            'pemohon' => $k->pemohon,
            'penerima' => $k->penerima,
            'uraian' => $k->uraian,
            'kredit' => (int) $k->kredit,
            'terbilang' => BkuKwitansiService::terbilangRupiah((int) $k->kredit),
            'akun_keuangan' => $k->akun_keuangan,
            'jenis_dana' => $k->jenis_dana,
            'program' => $k->program,
            'program_label' => BkuKwitansiService::formatLabel($k->program),
            'nama_bank' => $k->nama_bank,
            'asnaf' => $k->asnaf,
            'rincian_dinas' => $k->rincian_dinas,
            'bidang' => $k->bidang,
            'bidang_label' => BkuKwitansiService::formatBidang($k->bidang),
            'pm_orang' => (int) $k->pm_orang,
            'pm_lembaga' => $k->pm_lembaga,
            'histori_nominal' => (int) $k->histori_nominal,
            'verifikasi' => $k->verifikasi ?: 'Belum Diverifikasi',
            'keterangan' => $k->keterangan ?? '',
            'is_pindah_buku' => $isPindahBuku,
            'kwitansi' => BkuKwitansiService::buildKwitData($k),
        ];
    }

    /**
     * @return list<int>
     */
    private function parseIds(mixed $raw): array
    {
        if (is_array($raw)) {
            return array_values(array_unique(array_filter(array_map('intval', $raw), fn (int $n) => $n > 0)));
        }
        $str = trim((string) $raw);
        if ($str === '') {
            return [];
        }

        return array_values(array_unique(array_filter(array_map('intval', explode(',', $str)), fn (int $n) => $n > 0)));
    }

    /**
     * @param  array{search: string, dari: string, sampai: string, bulan: string, akun: string, dana: string}  $f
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
        if ($f['dana'] !== '') {
            $bagian[] = 'Jenis Dana: '.$f['dana'];
        }
        if ($f['akun'] !== '') {
            $bagian[] = 'Akun: '.$f['akun'];
        }
        if ($f['search'] !== '') {
            $bagian[] = 'Cari: '.$f['search'];
        }

        return ! empty($bagian) ? implode(' | ', $bagian) : "Semua Data — {$tglSekarang}";
    }
}
