<?php

namespace App\Http\Controllers\Pkp;

use App\Actions\Keuangan\PratinjauImporCoa;
use App\Actions\Keuangan\SimpanCoa;
use App\Actions\Keuangan\SimpanPengaturanKeuangan;
use App\Actions\Keuangan\TerapkanImporCoa;
use App\Actions\Keuangan\ToggleAktifCoa;
use App\Exports\TemplateImporCoaExport;
use App\Http\Controllers\Controller;
use App\Models\Coa;
use App\Models\DanaKelompok;
use App\Models\ImportJob;
use App\Models\KategoriAset;
use App\Models\KeuanganPengaturan;
use App\Models\RekeningBank;
use App\Models\SumberDana;
use App\Services\Keuangan\AksesKeuanganService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Inertia\Inertia;
use Inertia\Response;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class CoaController extends Controller
{
    public function index(Request $request, AksesKeuanganService $akses): Response
    {
        $user = $request->user();
        $akses->pastikanBolehLihat($user);

        $semuaCoa = Coa::query()
            ->with(['danaKelompok:id,kode,nama', 'parent:id,kode,nama'])
            ->orderBy('urutan')
            ->orderBy('kode')
            ->get();

        $childrenCountMap = [];
        foreach ($semuaCoa as $item) {
            if ($item->parent_id !== null) {
                $childrenCountMap[$item->parent_id] = ($childrenCountMap[$item->parent_id] ?? 0) + 1;
            }
        }

        $coaTerurut = $this->urutkanHierarki($semuaCoa, $childrenCountMap);
        $pengaturan = KeuanganPengaturan::aktif();

        $riwayatImpor = ImportJob::query()
            ->with(['user:id,name', 'rows' => fn ($q) => $q->where('status', 'galat')->orderBy('nomor_baris')])
            ->where('jenis', 'coa')
            ->latest('id')
            ->limit(10)
            ->get()
            ->map(fn (ImportJob $j) => [
                'id' => $j->id,
                'nama_berkas' => $j->nama_berkas,
                'status' => $j->status,
                'total_baris' => (int) $j->total_baris,
                'baris_sukses' => (int) $j->baris_sukses,
                'baris_gagal' => (int) $j->baris_gagal,
                'pengguna' => $j->user?->name ?? 'Sistem',
                'created_at' => $j->created_at?->timezone('Asia/Jakarta')->format('d/m/Y H:i'),
                'baris_galat' => $j->rows->map(fn ($r) => [
                    'nomor_baris' => (int) $r->nomor_baris,
                    'kunci' => (string) ($r->kunci ?? '-'),
                    'galat' => collect($r->galat ?? [])->flatten()->map(fn ($m) => (string) $m)->values()->all(),
                ])->values()->all(),
            ])
            ->values()
            ->all();

        return Inertia::render('pkp/keuangan/coa/index', [
            'coa_list' => $coaTerurut,
            'pengaturan' => [
                'tanggal_cutover' => $pengaturan?->tanggal_cutover?->toDateString() ?? '',
                'tahun_buku_aktif' => $pengaturan?->tahun_buku_aktif ?? (int) now()->year,
                'coa_kas_tunai_id' => $pengaturan?->coa_kas_tunai_id,
                'coa_piutang_default_id' => $pengaturan?->coa_piutang_default_id,
                'coa_hak_amil_terima_id' => $pengaturan?->coa_hak_amil_terima_id,
                'coa_selisih_kas_lebih_id' => $pengaturan?->coa_selisih_kas_lebih_id,
                'coa_selisih_kas_kurang_id' => $pengaturan?->coa_selisih_kas_kurang_id,
                'catatan' => $pengaturan?->catatan ?? '',
            ],
            'dana_kelompok_list' => DanaKelompok::query()
                ->where('aktif', true)
                ->orderBy('id')
                ->get(['id', 'kode', 'nama'])
                ->map(fn (DanaKelompok $dk) => ['id' => $dk->id, 'kode' => $dk->kode, 'nama' => $dk->nama])
                ->values()
                ->all(),
            'rekening_list' => RekeningBank::query()
                ->with('jenisDana:id,nama')
                ->where('aktif', true)
                ->orderBy('id')
                ->get()
                ->map(fn (RekeningBank $r) => [
                    'id' => $r->id,
                    'bank' => $r->bank,
                    'no_rekening' => $r->no_rekening,
                    'atas_nama' => $r->atas_nama,
                    'jenis_dana' => $r->jenisDana?->nama,
                    'coa_id' => $r->coa_id,
                ])
                ->values()
                ->all(),
            'kategori_aset_list' => KategoriAset::query()
                ->where('aktif', true)
                ->orderBy('kode')
                ->get()
                ->map(fn (KategoriAset $k) => [
                    'id' => $k->id,
                    'kode' => $k->kode,
                    'nama' => $k->nama,
                    'umur_ekonomis_bulan' => (int) $k->umur_ekonomis_bulan,
                    'coa_id' => $k->coa_id,
                    'coa_beban_penyusutan_id' => $k->coa_beban_penyusutan_id,
                    'coa_akumulasi_penyusutan_id' => $k->coa_akumulasi_penyusutan_id,
                ])
                ->values()
                ->all(),
            'sumber_dana_list' => SumberDana::query()
                ->with('danaKelompok:id,kode,nama')
                ->where('aktif', true)
                ->orderBy('id')
                ->get()
                ->map(fn (SumberDana $sd) => [
                    'id' => $sd->id,
                    'kode' => $sd->kode,
                    'nama' => $sd->nama,
                    'kelompok' => $sd->danaKelompok?->nama,
                    'coa_penerimaan_id' => $sd->coa_penerimaan_id,
                    'coa_penyaluran_id' => $sd->coa_penyaluran_id,
                    'coa_hak_amil_id' => $sd->coa_hak_amil_id,
                ])
                ->values()
                ->all(),
            'riwayat_impor' => $riwayatImpor,
            'opsi' => [
                'tipe' => Coa::TIPE,
                'posisi_normal' => Coa::POSISI_NORMAL,
                'kelompok_psak' => Coa::KELOMPOK_PSAK,
                'kategori_arus_kas' => Coa::KATEGORI_ARUS_KAS,
            ],
            'akses' => [
                'boleh_kelola' => $akses->bolehKelola($user),
            ],
        ]);
    }

    public function simpan(Request $request, SimpanCoa $action): RedirectResponse
    {
        $coa = $action->jalankan($request->all());

        return back()->with('sukses', "Akun COA {$coa->kode} ({$coa->nama}) berhasil disimpan.");
    }

    public function toggleAktif(Request $request, Coa $coa, ToggleAktifCoa $action): RedirectResponse
    {
        $hasil = $action->jalankan([
            'id' => $coa->id,
            'aktif' => $request->boolean('aktif'),
            'alasan' => $request->input('alasan'),
        ]);

        $statusLabel = $hasil->aktif ? 'diaktifkan' : 'dinonaktifkan';

        return back()->with('sukses', "Akun COA {$hasil->kode} berhasil {$statusLabel}.");
    }

    public function simpanPengaturan(Request $request, SimpanPengaturanKeuangan $action): RedirectResponse
    {
        $action->jalankan($request->all());

        return back()->with('sukses', 'Pengaturan cutover dan pemetaan akun COA berhasil disimpan.');
    }

    public function unduhTemplateImpor(): BinaryFileResponse
    {
        return Excel::download(new TemplateImporCoaExport, 'template-impor-coa-psak109.xlsx');
    }

    public function pratinjauImpor(Request $request, PratinjauImporCoa $action): JsonResponse
    {
        $request->validate([
            'berkas' => ['required', 'file', 'mimes:xlsx,xls,csv', 'max:10240'],
        ]);

        return response()->json($action->jalankan(['berkas' => $request->file('berkas')]));
    }

    public function terapkanImpor(Request $request, TerapkanImporCoa $action): RedirectResponse
    {
        $job = $action->jalankan($request->only('token'));

        return back()->with(
            'sukses',
            "Impor COA selesai: {$job->baris_sukses} baris berhasil diproses, {$job->baris_gagal} baris gagal."
        );
    }

    /**
     * @param  Collection<int, Coa>  $semua
     * @param  array<int, int>  $childrenCountMap
     * @return list<array<string, mixed>>
     */
    private function urutkanHierarki($semua, array $childrenCountMap): array
    {
        $perInduk = $semua->groupBy(fn (Coa $c) => $c->parent_id ?? 0);
        $hasil = [];

        $kunjungi = function (int $parentId) use (&$kunjungi, &$hasil, $perInduk, $childrenCountMap): void {
            $anak = $perInduk->get($parentId, collect());
            foreach ($anak as $c) {
                $hasil[] = [
                    'id' => $c->id,
                    'kode' => $c->kode,
                    'nama' => $c->nama,
                    'parent_id' => $c->parent_id,
                    'parent_kode' => $c->parent?->kode,
                    'level' => (int) $c->level,
                    'tipe' => $c->tipe,
                    'sub_tipe' => $c->sub_tipe,
                    'posisi_normal' => $c->posisi_normal,
                    'dana_kelompok_id' => $c->dana_kelompok_id,
                    'dana_kelompok_kode' => $c->danaKelompok?->kode,
                    'dana_kelompok_nama' => $c->danaKelompok?->nama,
                    'kelompok_psak' => $c->kelompok_psak,
                    'kategori_arus_kas' => $c->kategori_arus_kas,
                    'bisa_diposting' => (bool) $c->bisa_diposting,
                    'is_sistem' => (bool) $c->is_sistem,
                    'urutan' => (int) $c->urutan,
                    'keterangan' => $c->keterangan,
                    'aktif' => (bool) $c->aktif,
                    'children_count' => $childrenCountMap[$c->id] ?? 0,
                ];

                $kunjungi($c->id);
            }
        };

        $kunjungi(0);

        return $hasil;
    }
}
