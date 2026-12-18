<?php

namespace App\Http\Controllers\Umum;

use App\Actions\Umum\AjukanHapusBukuAset;
use App\Actions\Umum\CatatAset;
use App\Actions\Umum\PerbaruiAset;
use App\Actions\Umum\PutuskanHapusBukuAset;
use App\Actions\Umum\SimpanKategoriAset;
use App\Actions\Umum\SimpanKondisiAset;
use App\Actions\Umum\ToggleAktifKategoriAset;
use App\Actions\Umum\ToggleAktifKondisiAset;
use App\Exports\DaftarAsetExport;
use App\Http\Controllers\Controller;
use App\Models\Aset;
use App\Models\Bidang;
use App\Models\KategoriAset;
use App\Models\KondisiAset;
use App\Models\User;
use App\Services\BerkasPrivatService;
use App\Services\FiturService;
use App\Services\Pdf\DokumenPdfService;
use App\Services\QrCodeSvg;
use App\Services\Umum\AksesAsetService;
use App\Services\Umum\PenyusutanAsetService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\Response as HttpResponse;

class AsetController extends Controller
{
    public function index(Request $request, AksesAsetService $akses): Response
    {
        $user = $request->user();
        $akses->pastikanBolehLihat($user);

        $filter = $this->ekstrakFilter($request);
        $query = $this->bangunQueryDaftar($filter);

        $asetList = $query
            ->orderByDesc('aset.id')
            ->limit(300)
            ->get()
            ->map(fn (Aset $a) => $this->petaBaris($a))
            ->values()
            ->all();

        $ringkasanDb = DB::table('v_nilai_buku_aset')
            ->selectRaw("COUNT(*) FILTER (WHERE status = 'aktif') AS total_aktif")
            ->selectRaw("COALESCE(SUM(nilai_perolehan) FILTER (WHERE status = 'aktif'), 0)::bigint AS total_nilai_perolehan")
            ->selectRaw("COALESCE(SUM(akumulasi_penyusutan) FILTER (WHERE status = 'aktif'), 0)::bigint AS total_akumulasi")
            ->selectRaw("COALESCE(SUM(nilai_buku) FILTER (WHERE status = 'aktif'), 0)::bigint AS total_nilai_buku")
            ->selectRaw("COUNT(*) FILTER (WHERE status = 'aktif' AND hapus_buku_status = 'menunggu') AS menunggu_hapus_buku")
            ->first();

        $penggunaList = User::query()
            ->where('status', 'aktif')
            ->whereHas('roles', fn ($q) => $q->where('name', '!=', 'upz'))
            ->orderBy('name')
            ->get(['id', 'name'])
            ->map(fn (User $u) => ['id' => $u->id, 'nama' => $u->name])
            ->values()
            ->all();

        return Inertia::render('umum/aset/index', [
            'aset_list' => $asetList,
            'ringkasan' => [
                'total_aktif' => (int) ($ringkasanDb->total_aktif ?? 0),
                'total_nilai_perolehan' => (int) ($ringkasanDb->total_nilai_perolehan ?? 0),
                'total_akumulasi' => (int) ($ringkasanDb->total_akumulasi ?? 0),
                'total_nilai_buku' => (int) ($ringkasanDb->total_nilai_buku ?? 0),
                'menunggu_hapus_buku' => (int) ($ringkasanDb->menunggu_hapus_buku ?? 0),
            ],
            'filter' => $filter,
            'kategori_list' => KategoriAset::query()->orderBy('kode')->get()
                ->map(fn (KategoriAset $k) => [
                    'id' => $k->id,
                    'kode' => $k->kode,
                    'nama' => $k->nama,
                    'umur_ekonomis_bulan' => (int) $k->umur_ekonomis_bulan,
                    'nilai_residu_persen' => (int) $k->nilai_residu_persen,
                    'aktif' => (bool) $k->aktif,
                ])
                ->values()
                ->all(),
            'kondisi_list' => KondisiAset::query()->orderBy('urutan')->orderBy('id')->get()
                ->map(fn (KondisiAset $k) => [
                    'id' => $k->id,
                    'kode' => $k->kode,
                    'nama' => $k->nama,
                    'urutan' => (int) $k->urutan,
                    'aktif' => (bool) $k->aktif,
                ])
                ->values()
                ->all(),
            'bidang_list' => Bidang::query()->where('aktif', true)->orderBy('urutan')->get(['id', 'kode', 'nama'])
                ->map(fn (Bidang $b) => ['id' => $b->id, 'kode' => $b->kode, 'nama' => $b->nama])
                ->values()
                ->all(),
            'pengguna_list' => $penggunaList,
            'sumber_perolehan_opsi' => Aset::SUMBER_PEROLEHAN,
            'akses' => [
                'boleh_kelola_aset' => $akses->bolehKelolaAset($user),
                'boleh_setujui_hapus_buku' => $akses->bolehSetujuiHapusBuku($user),
                'boleh_jalankan_penyusutan' => $akses->bolehJalankanPenyusutan($user),
            ],
        ]);
    }

    public function store(Request $request, AksesAsetService $akses, CatatAset $action): RedirectResponse
    {
        $akses->pastikanBolehLihat($request->user());
        $aset = $action->jalankan($request->all());

        return redirect()
            ->route('umum.aset.show', $aset->id)
            ->with('sukses', "Aset {$aset->nomor_aset} berhasil dicatat.");
    }

    public function show(
        Request $request,
        Aset $aset,
        AksesAsetService $akses,
        PenyusutanAsetService $penyusutanService,
        BerkasPrivatService $berkasService,
    ): Response {
        $user = $request->user();
        $akses->pastikanBolehLihat($user);

        $aset->load([
            'kategori:id,kode,nama,umur_ekonomis_bulan,nilai_residu_persen',
            'kondisi:id,kode,nama',
            'bidang:id,kode,nama',
            'penanggungJawab:id,name',
            'berkasFoto',
            'berkasBukti',
            'pemintaHapusBuku:id,name',
            'pemutusHapusBuku:id,name',
            'pembuat:id,name',
            'penyusutan.periode:id,tahun,bulan,status',
            'penyusutan.penghitung:id,name',
        ]);

        $nilaiBukuRow = DB::table('v_nilai_buku_aset')->where('aset_id', $aset->id)->first();
        $nilaiResidu = $nilaiBukuRow
            ? (int) $nilaiBukuRow->nilai_residu
            : $penyusutanService->nilaiResiduRupiah((int) $aset->nilai_perolehan, (int) $aset->nilai_residu_persen);
        $akumulasi = $nilaiBukuRow ? (int) $nilaiBukuRow->akumulasi_penyusutan : 0;
        $nilaiBuku = $nilaiBukuRow ? (int) $nilaiBukuRow->nilai_buku : (int) $aset->nilai_perolehan;
        $jumlahPeriodeSusut = $nilaiBukuRow ? (int) $nilaiBukuRow->jumlah_periode_susut : 0;

        $sudahDisusutkan = $jumlahPeriodeSusut > 0;
        $urlPublik = route('publik.verifikasi-aset', $aset->uuid);

        $penggunaList = User::query()
            ->where('status', 'aktif')
            ->whereHas('roles', fn ($q) => $q->where('name', '!=', 'upz'))
            ->orderBy('name')
            ->get(['id', 'name'])
            ->map(fn (User $u) => ['id' => $u->id, 'nama' => $u->name])
            ->values()
            ->all();

        $bolehPutuskanHapusBuku = $akses->bolehSetujuiHapusBuku($user)
            && $aset->status === Aset::STATUS_AKTIF
            && $aset->hapus_buku_status === Aset::HAPUS_BUKU_MENUNGGU
            && (int) $aset->hapus_buku_diminta_oleh !== (int) $user->id;

        return Inertia::render('umum/aset/show', [
            'aset' => [
                'id' => $aset->id,
                'uuid' => $aset->uuid,
                'nomor_aset' => $aset->nomor_aset,
                'nama' => $aset->nama,
                'merk_tipe' => $aset->merk_tipe,
                'nomor_seri' => $aset->nomor_seri,
                'sumber_perolehan' => $aset->sumber_perolehan,
                'kategori_aset_id' => $aset->kategori_aset_id,
                'kategori_kode' => $aset->kategori?->kode ?? '-',
                'kategori' => $aset->kategori?->nama ?? '-',
                'kondisi_id' => $aset->kondisi_id,
                'kondisi_kode' => $aset->kondisi?->kode ?? '-',
                'kondisi' => $aset->kondisi?->nama ?? '-',
                'bidang_id' => $aset->bidang_id,
                'bidang' => $aset->bidang?->nama,
                'penanggung_jawab_id' => $aset->penanggung_jawab_id,
                'penanggung_jawab_nama' => $aset->penanggung_jawab_nama ?: $aset->penanggungJawab?->name,
                'lokasi' => $aset->lokasi,
                'keterangan' => $aset->keterangan,
                'tanggal_perolehan' => $aset->tanggal_perolehan?->toDateString(),
                'tanggal_perolehan_label' => $aset->tanggal_perolehan?->format('d/m/Y') ?? '-',
                'nilai_perolehan' => (int) $aset->nilai_perolehan,
                'umur_ekonomis_bulan' => (int) $aset->umur_ekonomis_bulan,
                'nilai_residu_persen' => (int) $aset->nilai_residu_persen,
                'nilai_residu' => $nilaiResidu,
                'akumulasi_penyusutan' => $akumulasi,
                'nilai_buku' => $nilaiBuku,
                'jumlah_periode_susut' => $jumlahPeriodeSusut,
                'status' => $aset->status,
                'hapus_buku_status' => $aset->hapus_buku_status,
                'hapus_buku_alasan' => $aset->hapus_buku_alasan,
                'hapus_buku_diminta_oleh' => $aset->hapus_buku_diminta_oleh,
                'hapus_buku_diminta_nama' => $aset->pemintaHapusBuku?->name,
                'hapus_buku_diminta_at' => $aset->hapus_buku_diminta_at?->timezone('Asia/Jakarta')->format('d/m/Y H:i'),
                'hapus_buku_diputuskan_nama' => $aset->pemutusHapusBuku?->name,
                'hapus_buku_diputuskan_at' => $aset->hapus_buku_diputuskan_at?->timezone('Asia/Jakarta')->format('d/m/Y H:i'),
                'hapus_buku_catatan' => $aset->hapus_buku_catatan,
                'tanggal_hapus_buku' => $aset->tanggal_hapus_buku?->format('d/m/Y'),
                'dibuat_oleh' => $aset->pembuat?->name ?? '-',
                'dibuat_at' => $aset->created_at?->timezone('Asia/Jakarta')->format('d/m/Y H:i'),
                'sudah_disusutkan' => $sudahDisusutkan,
                'foto_url' => $aset->berkasFoto ? $berkasService->urlBertandaTangan($aset->berkasFoto, 30, 'lihat') : null,
                'foto_unduh_url' => $aset->berkasFoto ? $berkasService->urlBertandaTangan($aset->berkasFoto, 30, 'unduh') : null,
                'foto_nama' => $aset->berkasFoto?->nama_asli,
                'bukti_url' => $aset->berkasBukti ? $berkasService->urlBertandaTangan($aset->berkasBukti, 30, 'lihat') : null,
                'bukti_unduh_url' => $aset->berkasBukti ? $berkasService->urlBertandaTangan($aset->berkasBukti, 30, 'unduh') : null,
                'bukti_nama' => $aset->berkasBukti?->nama_asli,
                'qr_data_uri' => QrCodeSvg::dataUri($urlPublik, 200),
                'url_verifikasi_publik' => $urlPublik,
            ],
            'riwayat_penyusutan' => $aset->penyusutan->map(fn ($p) => [
                'id' => $p->id,
                'periode_id' => $p->periode_id,
                'periode_label' => $p->periode?->labelPeriode() ?? '-',
                'periode_status' => $p->periode?->status ?? 'terbuka',
                'bulan_ke' => (int) $p->bulan_ke,
                'jumlah_susut' => (int) $p->jumlah_susut,
                'akumulasi_setelah' => (int) $p->akumulasi_setelah,
                'nilai_buku_setelah' => (int) $p->nilai_buku_setelah,
                'penghitung' => $p->penghitung?->name ?? '-',
                'dihitung_at' => $p->dihitung_at?->timezone('Asia/Jakarta')->format('d/m/Y H:i'),
            ])->values()->all(),
            'proyeksi_jadwal' => $penyusutanService->proyeksiJadwal($aset, 120),
            'kategori_list' => KategoriAset::query()->where('aktif', true)->orderBy('kode')->get()
                ->map(fn (KategoriAset $k) => [
                    'id' => $k->id,
                    'kode' => $k->kode,
                    'nama' => $k->nama,
                    'umur_ekonomis_bulan' => (int) $k->umur_ekonomis_bulan,
                    'nilai_residu_persen' => (int) $k->nilai_residu_persen,
                ])->values()->all(),
            'kondisi_list' => KondisiAset::query()->where('aktif', true)->orderBy('urutan')->get(['id', 'kode', 'nama'])
                ->map(fn (KondisiAset $k) => ['id' => $k->id, 'kode' => $k->kode, 'nama' => $k->nama])
                ->values()->all(),
            'bidang_list' => Bidang::query()->where('aktif', true)->orderBy('urutan')->get(['id', 'kode', 'nama'])
                ->map(fn (Bidang $b) => ['id' => $b->id, 'kode' => $b->kode, 'nama' => $b->nama])
                ->values()->all(),
            'pengguna_list' => $penggunaList,
            'sumber_perolehan_opsi' => Aset::SUMBER_PEROLEHAN,
            'akses' => [
                'boleh_kelola_aset' => $akses->bolehKelolaAset($user),
                'boleh_ajukan_hapus_buku' => $akses->bolehKelolaAset($user)
                    && $aset->status === Aset::STATUS_AKTIF
                    && $aset->hapus_buku_status !== Aset::HAPUS_BUKU_MENUNGGU,
                'boleh_setujui_hapus_buku' => $akses->bolehSetujuiHapusBuku($user),
                'boleh_putuskan_hapus_buku' => $bolehPutuskanHapusBuku,
                'adalah_pengaju_hapus_buku' => (int) $aset->hapus_buku_diminta_oleh === (int) $user->id,
            ],
        ]);
    }

    public function update(Request $request, Aset $aset, AksesAsetService $akses, PerbaruiAset $action): RedirectResponse
    {
        $akses->pastikanBolehLihat($request->user());
        $action->jalankan([...$request->all(), 'aset_id' => $aset->id]);

        return back()->with('sukses', "Data aset {$aset->nomor_aset} berhasil diperbarui.");
    }

    public function ajukanHapusBuku(Request $request, Aset $aset, AksesAsetService $akses, AjukanHapusBukuAset $action): RedirectResponse
    {
        $akses->pastikanBolehLihat($request->user());
        $action->jalankan([...$request->all(), 'aset_id' => $aset->id]);

        return back()->with('sukses', "Pengajuan hapus buku aset {$aset->nomor_aset} telah dikirim untuk persetujuan.");
    }

    public function putuskanHapusBuku(Request $request, Aset $aset, AksesAsetService $akses, PutuskanHapusBukuAset $action): RedirectResponse
    {
        $akses->pastikanBolehLihat($request->user());
        $hasil = $action->jalankan([...$request->all(), 'aset_id' => $aset->id]);

        $pesan = $hasil->status === Aset::STATUS_DIHAPUSBUKUKAN
            ? "Aset {$hasil->nomor_aset} telah disetujui untuk dihapusbukukan."
            : "Pengajuan hapus buku aset {$hasil->nomor_aset} telah ditolak.";

        return back()->with('sukses', $pesan);
    }

    public function stikerSatuanPdf(Request $request, Aset $aset, AksesAsetService $akses, DokumenPdfService $pdfService): HttpResponse
    {
        $akses->pastikanBolehLihat($request->user());
        $aset->load(['kategori:id,kode,nama', 'bidang:id,nama']);

        $urlPublik = route('publik.verifikasi-aset', $aset->uuid);
        $namaBerkas = 'stiker-aset-'.preg_replace('/[^A-Za-z0-9\-]/', '-', $aset->nomor_aset).'.pdf';

        return $pdfService->stream('pdf.stiker-aset-satuan', $namaBerkas, [
            'aset' => [
                'nomor_aset' => $aset->nomor_aset,
                'nama' => $aset->nama,
                'kategori' => $aset->kategori?->nama ?? '-',
                'kode_kategori' => $aset->kategori?->kode ?? '-',
                'tahun_perolehan' => $aset->tanggal_perolehan?->year ?? '-',
                'bidang' => $aset->bidang?->nama,
            ],
            'qr_data_uri' => QrCodeSvg::dataUri($urlPublik, 180),
        ], [
            // 70 x 40 mm dalam point PDF (1 mm = 2.83465 pt)
            'kertas' => [0, 0, 198.43, 113.39],
            'tipografi' => 'sans',
        ]);
    }

    public function stikerBatchPdf(Request $request, AksesAsetService $akses, DokumenPdfService $pdfService): HttpResponse
    {
        $akses->pastikanBolehLihat($request->user());

        $idsMentah = $request->input('ids');
        $ids = [];
        if (is_array($idsMentah)) {
            $ids = array_values(array_filter(array_map('intval', $idsMentah), fn (int $v) => $v > 0));
        } elseif (is_string($idsMentah) && trim($idsMentah) !== '') {
            $ids = array_values(array_filter(array_map('intval', explode(',', $idsMentah)), fn (int $v) => $v > 0));
        }

        $query = $ids !== []
            ? Aset::query()->with('kategori:id,kode,nama')->whereIn('id', $ids)
            : $this->bangunQueryDaftar($this->ekstrakFilter($request));

        $items = $query
            ->orderBy('aset.nomor_aset')
            ->limit(240)
            ->get()
            ->map(function (Aset $a): array {
                $urlPublik = route('publik.verifikasi-aset', $a->uuid);

                return [
                    'nomor_aset' => $a->nomor_aset,
                    'nama' => $a->nama,
                    'kode_kategori' => $a->kategori?->kode ?? '-',
                    'tahun_perolehan' => $a->tanggal_perolehan?->year ?? '-',
                    'qr_data_uri' => QrCodeSvg::dataUri($urlPublik, 150),
                ];
            })
            ->values()
            ->all();

        return $pdfService->stream('pdf.stiker-aset-batch', 'stiker-aset-batch-a4.pdf', [
            'items' => $items,
        ], [
            'kertas' => 'a4',
            'orientasi' => 'portrait',
            'tipografi' => 'sans',
        ]);
    }

    public function exportExcel(Request $request, AksesAsetService $akses): HttpResponse
    {
        $akses->pastikanBolehLihat($request->user());

        $filter = $this->ekstrakFilter($request);
        $items = $this->bangunQueryDaftar($filter)
            ->orderBy('aset.nomor_aset')
            ->limit(2000)
            ->get()
            ->map(fn (Aset $a) => $this->petaBaris($a))
            ->values()
            ->all();

        $ringkasan = [
            'total_perolehan' => (int) collect($items)->sum('nilai_perolehan'),
            'total_nilai_buku' => (int) collect($items)->sum('nilai_buku'),
        ];

        return Excel::download(
            new DaftarAsetExport($items, $ringkasan, FiturService::penyusutanAsetAktif()),
            'daftar-inventaris-aset.xlsx',
        );
    }

    public function exportPdf(Request $request, AksesAsetService $akses, DokumenPdfService $pdfService): HttpResponse
    {
        $akses->pastikanBolehLihat($request->user());

        $filter = $this->ekstrakFilter($request);
        $items = $this->bangunQueryDaftar($filter)
            ->orderBy('aset.nomor_aset')
            ->limit(1000)
            ->get()
            ->map(fn (Aset $a) => $this->petaBaris($a))
            ->values()
            ->all();

        $koleksi = collect($items);

        return $pdfService->unduh('pdf.daftar-aset', 'daftar-inventaris-aset.pdf', [
            'judul' => 'DAFTAR INVENTARIS ASET LEMBAGA',
            'items' => $items,
            'filter' => $filter,
            'sertakan_penyusutan' => FiturService::penyusutanAsetAktif(),
            'ringkasan' => [
                'jumlah_baris' => count($items),
                'total_perolehan' => (int) $koleksi->sum('nilai_perolehan'),
                'total_akumulasi' => (int) $koleksi->sum('akumulasi_penyusutan'),
                'total_nilai_buku' => (int) $koleksi->sum('nilai_buku'),
            ],
        ], [
            'kertas' => 'a4',
            'orientasi' => 'landscape',
            'tipografi' => 'sans',
        ]);
    }

    public function simpanKategori(Request $request, AksesAsetService $akses, SimpanKategoriAset $action): RedirectResponse
    {
        $akses->pastikanBolehLihat($request->user());
        $kategori = $action->jalankan($request->all());

        return back()->with('sukses', "Kategori aset {$kategori->nama} tersimpan.");
    }

    public function toggleKategori(Request $request, AksesAsetService $akses, ToggleAktifKategoriAset $action): RedirectResponse
    {
        $akses->pastikanBolehLihat($request->user());
        $kategori = $action->jalankan($request->all());

        return back()->with('sukses', "Status kategori {$kategori->nama} diperbarui.");
    }

    public function simpanKondisi(Request $request, AksesAsetService $akses, SimpanKondisiAset $action): RedirectResponse
    {
        $akses->pastikanBolehLihat($request->user());
        $kondisi = $action->jalankan($request->all());

        return back()->with('sukses', "Kondisi aset {$kondisi->nama} tersimpan.");
    }

    public function toggleKondisi(Request $request, AksesAsetService $akses, ToggleAktifKondisiAset $action): RedirectResponse
    {
        $akses->pastikanBolehLihat($request->user());
        $kondisi = $action->jalankan($request->all());

        return back()->with('sukses', "Status kondisi {$kondisi->nama} diperbarui.");
    }

    /**
     * @return array<string, string>
     */
    private function ekstrakFilter(Request $request): array
    {
        $status = trim($request->string('status')->toString());
        if (! in_array($status, ['', 'aktif', 'dihapusbukukan'], true)) {
            $status = '';
        }

        $hapusBuku = trim($request->string('hapus_buku_status')->toString());
        if (! in_array($hapusBuku, ['', 'menunggu', 'disetujui', 'ditolak'], true)) {
            $hapusBuku = '';
        }

        return [
            'q' => trim($request->string('q')->toString()),
            'kategori_aset_id' => trim($request->string('kategori_aset_id')->toString()),
            'kondisi_id' => trim($request->string('kondisi_id')->toString()),
            'bidang_id' => trim($request->string('bidang_id')->toString()),
            'status' => $status,
            'hapus_buku_status' => $hapusBuku,
        ];
    }

    /**
     * @param  array<string, string>  $filter
     * @return Builder<Aset>
     */
    private function bangunQueryDaftar(array $filter): Builder
    {
        return Aset::query()
            ->leftJoin('v_nilai_buku_aset as v', 'v.aset_id', '=', 'aset.id')
            ->select([
                'aset.*',
                DB::raw('COALESCE(v.nilai_residu, 0)::bigint as nilai_residu'),
                DB::raw('COALESCE(v.akumulasi_penyusutan, 0)::bigint as akumulasi_penyusutan'),
                DB::raw('COALESCE(v.jumlah_periode_susut, 0)::integer as jumlah_periode_susut'),
                DB::raw('COALESCE(v.nilai_buku, aset.nilai_perolehan)::bigint as nilai_buku'),
            ])
            ->with([
                'kategori:id,kode,nama',
                'kondisi:id,kode,nama',
                'bidang:id,kode,nama',
                'penanggungJawab:id,name',
            ])
            ->when($filter['q'] !== '', function (Builder $q) use ($filter): void {
                $kata = $filter['q'];
                $q->where(function (Builder $sub) use ($kata): void {
                    $sub->where('aset.nomor_aset', 'ilike', "%{$kata}%")
                        ->orWhere('aset.nama', 'ilike', "%{$kata}%")
                        ->orWhere('aset.merk_tipe', 'ilike', "%{$kata}%")
                        ->orWhere('aset.nomor_seri', 'ilike', "%{$kata}%")
                        ->orWhere('aset.lokasi', 'ilike', "%{$kata}%")
                        ->orWhere('aset.penanggung_jawab_nama', 'ilike', "%{$kata}%");
                });
            })
            ->when((int) $filter['kategori_aset_id'] > 0, fn (Builder $q) => $q->where('aset.kategori_aset_id', (int) $filter['kategori_aset_id']))
            ->when((int) $filter['kondisi_id'] > 0, fn (Builder $q) => $q->where('aset.kondisi_id', (int) $filter['kondisi_id']))
            ->when((int) $filter['bidang_id'] > 0, fn (Builder $q) => $q->where('aset.bidang_id', (int) $filter['bidang_id']))
            ->when($filter['status'] !== '', fn (Builder $q) => $q->where('aset.status', $filter['status']))
            ->when($filter['hapus_buku_status'] !== '', fn (Builder $q) => $q->where('aset.hapus_buku_status', $filter['hapus_buku_status']));
    }

    /**
     * @return array<string, mixed>
     */
    private function petaBaris(Aset $a): array
    {
        return [
            'id' => $a->id,
            'uuid' => $a->uuid,
            'nomor_aset' => $a->nomor_aset,
            'nama' => $a->nama,
            'merk_tipe' => $a->merk_tipe,
            'kategori_aset_id' => $a->kategori_aset_id,
            'kategori_kode' => $a->kategori?->kode ?? '-',
            'kategori' => $a->kategori?->nama ?? '-',
            'kondisi_id' => $a->kondisi_id,
            'kondisi_kode' => $a->kondisi?->kode ?? '-',
            'kondisi' => $a->kondisi?->nama ?? '-',
            'bidang_id' => $a->bidang_id,
            'bidang' => $a->bidang?->nama,
            'lokasi' => $a->lokasi,
            'penanggung_jawab' => $a->penanggung_jawab_nama ?: $a->penanggungJawab?->name,
            'tanggal_perolehan' => $a->tanggal_perolehan?->toDateString(),
            'tanggal_perolehan_label' => $a->tanggal_perolehan?->format('d/m/Y') ?? '-',
            'tahun_perolehan' => $a->tanggal_perolehan?->year,
            'nilai_perolehan' => (int) $a->nilai_perolehan,
            'umur_ekonomis_bulan' => (int) $a->umur_ekonomis_bulan,
            'nilai_residu' => (int) ($a->getAttribute('nilai_residu') ?? 0),
            'akumulasi_penyusutan' => (int) ($a->getAttribute('akumulasi_penyusutan') ?? 0),
            'jumlah_periode_susut' => (int) ($a->getAttribute('jumlah_periode_susut') ?? 0),
            'nilai_buku' => (int) ($a->getAttribute('nilai_buku') ?? $a->nilai_perolehan),
            'status' => $a->status,
            'hapus_buku_status' => $a->hapus_buku_status,
        ];
    }
}
