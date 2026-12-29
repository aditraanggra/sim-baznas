<?php

namespace App\Http\Controllers\Pkp\Bku;

use App\Actions\Keuangan\Bku\HapusBkuVerifikasiMassal;
use App\Actions\Keuangan\Bku\ImporBkuVerifikasiExcel;
use App\Actions\Keuangan\Bku\UbahBkuVerifikasi;
use App\Exports\Bku\TemplateVerifikasiExport;
use App\Http\Controllers\Controller;
use App\Models\BkuVerifikasiData;
use App\Services\Keuangan\AksesKeuanganService;
use App\Services\Keuangan\Bku\BkuKwitansiService;
use App\Services\Keuangan\Bku\BkuReferensi;
use Carbon\Carbon;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class BkuVerifikasiController extends Controller
{
    public function __construct(
        private readonly AksesKeuanganService $akses,
    ) {}

    public function index(Request $request): Response
    {
        // Ketat khusus keuangan, kabag_pkp, admin
        $this->akses->pastikanBolehKelola($request->user());

        $filter = $this->ekstrakFilter($request);
        $perPage = (int) $request->query('per_page', 20);
        if (! in_array($perPage, [10, 20, 50, 100], true)) {
            $perPage = 20;
        }

        $query = $this->bangunQuery($filter);
        $totalDataFilter = (clone $query)->count();
        $totalNominalFilter = (float) (clone $query)->sum('kredit');

        $terakhirDiunggah = BkuVerifikasiData::query()->max('created_at');
        $terakhirLabel = $terakhirDiunggah
            ? Carbon::parse($terakhirDiunggah)->timezone('Asia/Jakarta')->format('d/m/Y H:i')
            : '—';

        $paginated = $query
            ->orderByDesc('tanggal')
            ->orderByDesc('id')
            ->paginate($perPage)
            ->withQueryString();

        $akunDb = BkuVerifikasiData::query()
            ->where('akun_keuangan', '!=', '')
            ->select('akun_keuangan')
            ->distinct()
            ->orderBy('akun_keuangan')
            ->pluck('akun_keuangan')
            ->all();

        $akunDatalist = array_values(array_unique([...BkuReferensi::AKUN_VERIFIKASI_LIST, ...$akunDb]));

        $items = $paginated->getCollection()->map(fn (BkuVerifikasiData $v) => $this->formatRow($v))->values()->all();

        $editItem = null;
        if ($request->filled('edit')) {
            $found = BkuVerifikasiData::find((int) $request->query('edit'));
            if ($found) {
                $editItem = $this->formatRow($found);
            }
        }

        $adaFilter = $filter['search'] !== '' || $filter['dari'] !== '' || $filter['sampai'] !== ''
            || $filter['bulan'] !== '' || $filter['akun'] !== '' || $filter['dana'] !== '';

        return Inertia::render('pkp/keuangan/verifikasi/index', [
            'ringkasan' => [
                'total_data' => $totalDataFilter,
                'total_nominal' => $totalNominalFilter,
                'terakhir_diunggah' => $terakhirLabel,
                'ada_filter' => $adaFilter,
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
                'per_page' => $perPage,
            ],
            'opsi' => [
                'jenis_dana' => BkuReferensi::JENIS_DANA_FILTER,
                'program' => BkuReferensi::PROGRAM_VERIFIKASI,
                'akun_filter' => $akunDb,
                'akun_datalist' => $akunDatalist,
            ],
        ]);
    }

    public function show(Request $request, BkuVerifikasiData $verifikasi): Response
    {
        $this->akses->pastikanBolehKelola($request->user());

        return Inertia::render('pkp/keuangan/verifikasi/show', [
            'item' => $this->formatRow($verifikasi),
        ]);
    }

    public function unggah(Request $request, ImporBkuVerifikasiExcel $action): RedirectResponse
    {
        $hasil = $action->jalankan(['file' => $request->file('file')]);

        $pesan = "{$hasil['baru']} data tersimpan dari {$hasil['file_asal']}.";
        if ($hasil['duplikat'] > 0) {
            $pesan .= " {$hasil['duplikat']} baris duplikat dilewati.";
        }
        if (! empty($hasil['ditolak'])) {
            $pesan .= ' Baris ditolak: '.implode(' | ', $hasil['ditolak']);
        }

        return back()->with($hasil['baru'] > 0 ? 'success' : 'error', $pesan);
    }

    public function update(Request $request, BkuVerifikasiData $verifikasi, UbahBkuVerifikasi $action): RedirectResponse
    {
        $action->jalankan([...$request->all(), 'id' => $verifikasi->id]);

        if ($request->boolean('kembali_ke_detail')) {
            return redirect()
                ->route('pkp.keuangan.verifikasi.show', $verifikasi->id)
                ->with('success', 'Data terverifikasi berhasil diperbarui.');
        }

        return back()->with('success', 'Data terverifikasi berhasil diperbarui.');
    }

    public function hapusMassal(Request $request, HapusBkuVerifikasiMassal $action): RedirectResponse
    {
        $jumlah = $action->jalankan($request->all());

        if ($request->boolean('ke_daftar')) {
            return redirect()
                ->route('pkp.keuangan.verifikasi.index')
                ->with('success', 'Data terverifikasi berhasil dihapus.');
        }

        return back()->with('success', "{$jumlah} data terverifikasi berhasil dihapus.");
    }

    public function template(Request $request): StreamedResponse
    {
        $this->akses->pastikanBolehKelola($request->user());

        return TemplateVerifikasiExport::downloadResponse();
    }

    public function cetak(Request $request): View
    {
        $this->akses->pastikanBolehKelola($request->user());

        $filter = $this->ekstrakFilter($request);
        $rows = $this->bangunQuery($filter)
            ->orderByDesc('tanggal')
            ->orderByDesc('id')
            ->get();

        $bagian = [];
        if ($filter['bulan'] !== '') {
            $bagian[] = 'Bulan: '.$filter['bulan'];
        }
        if ($filter['dari'] !== '' || $filter['sampai'] !== '') {
            $bagian[] = 'Tanggal: '.($filter['dari'] ?: '…').' s/d '.($filter['sampai'] ?: '…');
        }
        if ($filter['dana'] !== '') {
            $bagian[] = 'Jenis Dana: '.$filter['dana'];
        }
        if ($filter['akun'] !== '') {
            $bagian[] = 'Akun: '.$filter['akun'];
        }
        if ($filter['search'] !== '') {
            $bagian[] = 'Cari: '.$filter['search'];
        }
        $subjudul = ! empty($bagian)
            ? implode(' | ', $bagian)
            : 'Semua Data — '.BkuKwitansiService::tanggalIndo(now('Asia/Jakarta'));

        return view('print.bku.laporan-verifikasi', [
            'rows' => $rows,
            'total_kredit' => (float) $rows->sum('kredit'),
            'subjudul' => $subjudul,
        ]);
    }

    /**
     * @return array{search: string, dari: string, sampai: string, bulan: string, akun: string, dana: string}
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
            'akun' => trim((string) $request->query('akun', '')),
            'dana' => trim((string) $request->query('dana', '')),
        ];
    }

    /**
     * @param  array{search: string, dari: string, sampai: string, bulan: string, akun: string, dana: string}  $f
     * @return Builder<BkuVerifikasiData>
     */
    private function bangunQuery(array $f): Builder
    {
        return BkuVerifikasiData::query()
            ->when($f['search'] !== '', function (Builder $q) use ($f): void {
                $q->where(function (Builder $sub) use ($f): void {
                    $sub->where('pemohon', 'ilike', "%{$f['search']}%")
                        ->orWhere('penerima', 'ilike', "%{$f['search']}%")
                        ->orWhere('uraian', 'ilike', "%{$f['search']}%");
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
    private function formatRow(BkuVerifikasiData $v): array
    {
        return [
            'id' => $v->id,
            'tanggal' => $v->tanggal?->format('Y-m-d') ?? '',
            'tanggal_label' => $v->tanggal?->format('d/m/Y') ?? '—',
            'pemohon' => $v->pemohon,
            'penerima' => $v->penerima,
            'uraian' => $v->uraian ?? '',
            'kredit' => (float) $v->kredit,
            'terbilang' => BkuKwitansiService::terbilangRupiah((float) $v->kredit),
            'akun_keuangan' => $v->akun_keuangan,
            'jenis_dana' => $v->jenis_dana,
            'program' => $v->program,
            'program_label' => BkuKwitansiService::formatLabel($v->program),
            'bidang' => $v->bidang,
            'pm_orang' => (int) $v->pm_orang,
            'pm_lembaga' => $v->pm_lembaga,
            'histori_nominal' => (float) $v->histori_nominal,
            'keterangan' => $v->keterangan ?? '',
            'file_asal' => $v->file_asal,
            'diunggah_oleh' => $v->diunggah_oleh,
            'waktu_unggah' => $v->created_at?->timezone('Asia/Jakarta')->format('d/m/Y H:i') ?? '—',
        ];
    }
}
