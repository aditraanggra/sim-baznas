<?php

namespace App\Http\Controllers\Pkp\Bku;

use App\Actions\Keuangan\Bku\HapusBkuNotaMassal;
use App\Actions\Keuangan\Bku\SimpanBkuNota;
use App\Http\Controllers\Controller;
use App\Models\BkuNota;
use App\Services\Keuangan\AksesKeuanganService;
use App\Services\Keuangan\Bku\BkuKwitansiService;
use App\Services\Keuangan\Bku\BkuReferensi;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class BkuNotaController extends Controller
{
    public function __construct(
        private readonly AksesKeuanganService $akses,
    ) {}

    public function index(Request $request, string $jenis): Response
    {
        $this->akses->pastikanBolehLihat($request->user());
        $jenis = $this->validasiJenis($jenis);

        $filter = $this->ekstrakFilter($request);
        $perPage = (int) $request->query('per_page', 20);
        if (! in_array($perPage, [10, 20, 50, 100], true)) {
            $perPage = 20;
        }

        $paginated = $this->bangunQuery($jenis, $filter)
            ->with('items')
            ->orderByDesc('tanggal')
            ->orderByDesc('id')
            ->paginate($perPage)
            ->withQueryString();

        $items = $paginated->getCollection()->map(fn (BkuNota $n) => $this->formatRow($n))->values()->all();

        $editItem = null;
        if ($request->filled('edit')) {
            $found = BkuNota::with('items')
                ->where('jenis', $jenis)
                ->find((int) $request->query('edit'));
            if ($found) {
                $editItem = $this->formatRow($found);
            }
        }

        return Inertia::render('pkp/keuangan/nota/index', [
            'config' => BkuReferensi::notaConfig($jenis),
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
                'per_page' => $perPage,
            ],
            'akses' => [
                'boleh_kelola' => $this->akses->bolehKelola($request->user()),
            ],
        ]);
    }

    public function store(Request $request, string $jenis, SimpanBkuNota $action): RedirectResponse
    {
        $jenis = $this->validasiJenis($jenis);
        $action->jalankan([...$request->all(), 'jenis' => $jenis]);

        $judul = BkuReferensi::notaConfig($jenis)['judul'];

        return back()->with('success', $request->filled('id') ? "{$judul} berhasil diperbarui." : "{$judul} berhasil disimpan.");
    }

    public function hapusMassal(Request $request, string $jenis, HapusBkuNotaMassal $action): RedirectResponse
    {
        $jenis = $this->validasiJenis($jenis);
        $jumlah = $action->jalankan([...$request->all(), 'jenis' => $jenis]);

        return back()->with('success', "{$jumlah} nota berhasil dihapus.");
    }

    public function cetak(Request $request, string $jenis, BkuNota $nota): View
    {
        $this->akses->pastikanBolehLihat($request->user());
        $jenis = $this->validasiJenis($jenis);
        abort_unless($nota->jenis === $jenis, 404);

        $nota->load('items');

        return view('print.bku.nota', [
            'nota' => $nota,
            'jenis' => $jenis,
            'tanggal_indo' => BkuKwitansiService::tanggalIndo($nota->tanggal),
            'logo_url' => asset('images/logo-baznas-cianjur.png'),
            'boleh_kelola' => $this->akses->bolehKelola($request->user()),
            'url_kembali' => route('pkp.keuangan.nota.index', ['jenis' => $jenis]),
            'url_edit' => route('pkp.keuangan.nota.index', ['jenis' => $jenis, 'edit' => $nota->id]),
        ]);
    }

    private function validasiJenis(string $jenis): string
    {
        abort_unless(in_array($jenis, BkuNota::JENIS_VALID, true), 404);

        return $jenis;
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
     * @return Builder<BkuNota>
     */
    private function bangunQuery(string $jenis, array $f): Builder
    {
        return BkuNota::query()
            ->where('jenis', $jenis)
            ->when($f['search'] !== '', function (Builder $q) use ($f): void {
                $q->where(function (Builder $sub) use ($f): void {
                    $sub->where('nama', 'ilike', "%{$f['search']}%")
                        ->orWhere('jabatan', 'ilike', "%{$f['search']}%")
                        ->orWhere('kegiatan', 'ilike', "%{$f['search']}%")
                        ->orWhere('sumber_dana', 'ilike', "%{$f['search']}%")
                        ->orWhereHas('items', fn (Builder $iq) => $iq->where('nama_perkiraan', 'ilike', "%{$f['search']}%"));
                });
            })
            ->when($f['dari'] !== '', fn (Builder $q) => $q->whereDate('tanggal', '>=', $f['dari']))
            ->when($f['sampai'] !== '', fn (Builder $q) => $q->whereDate('tanggal', '<=', $f['sampai']))
            ->when($f['bulan'] !== '', fn (Builder $q) => $q->whereRaw("TO_CHAR(tanggal, 'YYYY-MM') = ?", [$f['bulan']]));
    }

    /**
     * @return array<string, mixed>
     */
    private function formatRow(BkuNota $n): array
    {
        return [
            'id' => $n->id,
            'jenis' => $n->jenis,
            'no_resi' => $n->no_resi,
            'tanggal' => $n->tanggal?->format('Y-m-d') ?? '',
            'tanggal_label' => $n->tanggal?->format('d/m/Y') ?? '—',
            'nama' => $n->nama,
            'jabatan' => $n->jabatan,
            'divisi' => $n->divisi,
            'asnaf' => $n->asnaf,
            'kegiatan' => $n->kegiatan,
            'waktu' => $n->waktu,
            'sumber_dana' => $n->sumber_dana,
            'total' => (float) $n->total,
            'diperiksa_nama' => $n->diperiksa_nama,
            'diperiksa_jabatan' => $n->diperiksa_jabatan,
            'mengetahui1_nama' => $n->mengetahui1_nama,
            'mengetahui1_jabatan' => $n->mengetahui1_jabatan,
            'mengetahui2_nama' => $n->mengetahui2_nama,
            'mengetahui2_jabatan' => $n->mengetahui2_jabatan,
            'disetujui_nama' => $n->disetujui_nama,
            'disetujui_jabatan' => $n->disetujui_jabatan,
            'pengaju_nama' => $n->pengaju_nama,
            'pengaju_jabatan' => $n->pengaju_jabatan,
            'items' => $n->items->map(fn ($it) => [
                'id' => $it->id,
                'urut' => (int) $it->urut,
                'nama_perkiraan' => $it->nama_perkiraan,
                'harga_satuan' => (float) $it->harga_satuan,
                'jumlah' => (float) $it->jumlah,
                'satuan' => $it->satuan,
            ])->values()->all(),
        ];
    }
}
