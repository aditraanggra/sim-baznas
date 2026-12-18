<?php

namespace App\Http\Controllers\Publik;

use App\Http\Controllers\Controller;
use App\Models\AksesDokumenLog;
use App\Models\DokumenArsip;
use App\Models\KategoriDokumen;
use App\Models\TautanAkses;
use App\Services\Pdf\DokumenPdfService;
use App\Services\Pkp\LaporanPimpinanService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Symfony\Component\HttpFoundation\Response;

class PortalPimpinanController extends Controller
{
    public function index(Request $request, string $token, LaporanPimpinanService $pimpinanService): Response
    {
        $resolved = $this->selesaikanTautan($request, $token);
        if ($resolved instanceof Response) {
            return $resolved;
        }

        $tautan = $resolved;
        $tautan->increment('jumlah_akses');
        $tautan->forceFill(['terakhir_diakses_at' => now()])->save();

        $tabDiminta = (string) $request->query('tab', '');
        $tabAktif = match ($tautan->jenis) {
            TautanAkses::JENIS_LAPORAN_KINERJA => 'kinerja',
            TautanAkses::JENIS_ARSIP => 'arsip',
            default => in_array($tabDiminta, ['kinerja', 'arsip'], true) ? $tabDiminta : 'kinerja',
        };

        $menuAktif = LaporanPimpinanService::normalisasiMenu($request->query('menu'));

        $tahunInput = $request->filled('tahun_kinerja')
            ? (int) $request->input('tahun_kinerja')
            : ($request->filled('tahun') && $tabAktif === 'kinerja' ? (int) $request->input('tahun') : null);
        $tahunKinerja = $pimpinanService->tentukanTahunDefault($tahunInput);

        $bulanInput = $request->filled('bulan') ? (int) $request->input('bulan') : null;
        $bulan = ($bulanInput !== null && $bulanInput >= 1 && $bulanInput <= 12) ? $bulanInput : null;
        $modeBulan = $request->input('mode_bulan') === 'ytd' ? 'ytd' : 'bulanan';

        $kinerja = null;
        if ($tautan->bolehKinerja()) {
            $kinerja = $pimpinanService->ringkasan($tahunKinerja, $bulan, $modeBulan);

            if ($tabAktif === 'kinerja') {
                AksesDokumenLog::create([
                    'dokumen_arsip_id' => null,
                    'tautan_akses_id' => $tautan->id,
                    'user_id' => null,
                    'konteks' => 'kinerja',
                    'aksi' => 'lihat',
                    'tahun_filter' => $tahunKinerja,
                    'ip_address' => $request->ip(),
                    'user_agent' => substr((string) $request->userAgent(), 0, 255),
                    'waktu' => now(),
                ]);
            }
        }

        $arsip = null;
        if ($tautan->bolehArsip()) {
            $q = trim((string) $request->query('q', ''));
            $kelompokSlug = trim((string) $request->query('kelompok', ''));
            $metaKelompok = $kelompokSlug !== '' ? KategoriDokumen::dariSlug($kelompokSlug) : null;
            $kategoriId = $request->filled('kategori_id') ? (int) $request->query('kategori_id') : null;
            $tahunArsip = $request->filled('tahun_arsip') ? (int) $request->query('tahun_arsip') : null;

            if ($metaKelompok !== null && ! $metaKelompok['pakai_chip']) {
                $kategoriId = null;
            }

            $baseArsipQuery = DokumenArsip::query()
                ->where('status', DokumenArsip::STATUS_DISAHKAN)
                ->when($q !== '', function ($query) use ($q): void {
                    $query->where(function ($sub) use ($q): void {
                        $sub->where('judul', 'ilike', "%{$q}%")
                            ->orWhere('nomor', 'ilike', "%{$q}%")
                            ->orWhere('ringkasan', 'ilike', "%{$q}%");
                    });
                })
                ->when($tahunArsip !== null, fn ($query) => $query->where('tahun', $tahunArsip));

            $totalSemuaKelompok = (int) (clone $baseArsipQuery)->count();
            $hitunganPerKelompok = (clone $baseArsipQuery)
                ->join('kategori_dokumen', 'kategori_dokumen.id', '=', 'dokumen_arsip.kategori_dokumen_id')
                ->selectRaw('kategori_dokumen.kelompok as kelompok_kode, COUNT(*) as jumlah')
                ->groupBy('kategori_dokumen.kelompok')
                ->pluck('jumlah', 'kelompok_kode');

            $daftarKelompok = collect(KategoriDokumen::definisiKelompok())
                ->map(fn (array $item) => [
                    'kode' => $item['kode'],
                    'slug' => $item['slug'],
                    'nama' => $item['nama'],
                    'pakai_chip' => $item['pakai_chip'],
                    'jumlah' => (int) ($hitunganPerKelompok[$item['kode']] ?? 0),
                ])
                ->values()
                ->all();

            $kategoriRegulasi = KategoriDokumen::query()
                ->where('aktif', true)
                ->where('kelompok', KategoriDokumen::KELOMPOK_REGULASI)
                ->orderBy('urutan')
                ->orderBy('id')
                ->get(['id', 'kode', 'nama']);

            $hitunganRegulasi = (clone $baseArsipQuery)
                ->whereHas('kategori', fn ($query) => $query->where('kelompok', KategoriDokumen::KELOMPOK_REGULASI))
                ->selectRaw('kategori_dokumen_id, COUNT(*) as jumlah')
                ->groupBy('kategori_dokumen_id')
                ->pluck('jumlah', 'kategori_dokumen_id');

            $totalRegulasi = (int) ($hitunganPerKelompok[KategoriDokumen::KELOMPOK_REGULASI] ?? 0);
            $chipRegulasi = $kategoriRegulasi
                ->map(fn (KategoriDokumen $k) => [
                    'id' => $k->id,
                    'kode' => $k->kode,
                    'nama' => $k->nama,
                    'jumlah' => (int) ($hitunganRegulasi[$k->id] ?? 0),
                ])
                ->values()
                ->all();

            $daftarDokumen = (clone $baseArsipQuery)
                ->with(['kategori:id,kode,nama,kelompok', 'bidang:id,nama', 'berkas:id,uuid,nama_asli,ukuran'])
                ->when(
                    $metaKelompok !== null,
                    fn ($query) => $query->whereHas('kategori', fn ($sub) => $sub->where('kelompok', $metaKelompok['kode'])),
                )
                ->when($kategoriId !== null, fn ($query) => $query->where('kategori_dokumen_id', $kategoriId))
                ->orderByDesc('tahun')
                ->orderByDesc('tanggal_pengesahan')
                ->orderByDesc('id')
                ->get()
                ->map(fn (DokumenArsip $d) => [
                    'id' => $d->id,
                    'uuid' => $d->uuid,
                    'judul' => $d->judul,
                    'nomor' => $d->nomor,
                    'tahun' => $d->tahun,
                    'versi' => $d->versi,
                    'tanggal_pengesahan' => $d->tanggal_pengesahan?->format('d/m/Y'),
                    'ringkasan' => $d->ringkasan,
                    'kategori' => $d->kategori?->nama,
                    'kategori_id' => $d->kategori_dokumen_id,
                    'kelompok' => $d->kategori?->kelompok,
                    'bidang' => $d->bidang?->nama,
                    'ukuran' => $d->berkas?->ukuran ?? 0,
                    'nama_berkas' => $d->berkas?->nama_asli ?? 'dokumen.pdf',
                    'url_lihat' => route('akses.arsip.berkas', ['token' => $token, 'uuid' => $d->uuid, 'aksi' => 'lihat']),
                    'url_cetak' => route('akses.arsip.berkas', ['token' => $token, 'uuid' => $d->uuid, 'aksi' => 'cetak']),
                    'url_unduh' => route('akses.arsip.berkas', ['token' => $token, 'uuid' => $d->uuid, 'aksi' => 'unduh']),
                ])
                ->all();

            $tahunTersedia = DokumenArsip::query()
                ->where('status', DokumenArsip::STATUS_DISAHKAN)
                ->distinct()
                ->orderByDesc('tahun')
                ->pluck('tahun')
                ->all();

            $arsip = [
                'filter' => [
                    'q' => $q,
                    'kelompok' => $metaKelompok ? $metaKelompok['slug'] : '',
                    'kategori_id' => $kategoriId,
                    'tahun_arsip' => $tahunArsip,
                ],
                'daftar_kategori' => KategoriDokumen::where('aktif', true)->orderBy('urutan')->get(['id', 'kode', 'nama', 'kelompok']),
                'daftar_kelompok' => $daftarKelompok,
                'total_semua_kelompok' => $totalSemuaKelompok,
                'chip_regulasi' => $chipRegulasi,
                'total_regulasi' => $totalRegulasi,
                'daftar_tahun' => $tahunTersedia,
                'dokumen' => $daftarDokumen,
            ];
        }

        return Inertia::render('publik/portal-pimpinan', [
            'token' => $token,
            'tautan' => [
                'label' => $tautan->label,
                'jenis' => $tautan->jenis,
                'jenis_label' => TautanAkses::labelJenis($tautan->jenis),
                'boleh_kinerja' => $tautan->bolehKinerja(),
                'boleh_arsip' => $tautan->bolehArsip(),
                'kadaluarsa_at' => $tautan->kadaluarsa_at?->timezone('Asia/Jakarta')->format('d/m/Y H:i'),
            ],
            'tab_aktif' => $tabAktif,
            'menu_aktif' => $menuAktif,
            'kinerja' => $kinerja,
            'arsip' => $arsip,
            'url_pdf_kinerja' => $tautan->bolehKinerja()
                ? route('akses.kinerja.pdf', array_filter([
                    'token' => $token,
                    'tahun' => $tahunKinerja,
                    'bulan' => $bulan,
                    'mode_bulan' => $bulan !== null ? $modeBulan : null,
                ], fn ($v) => $v !== null))
                : null,
        ])
            ->toResponse($request)
            ->header('X-Robots-Tag', 'noindex, nofollow');
    }

    public function unduhPdfKinerja(
        Request $request,
        string $token,
        LaporanPimpinanService $pimpinanService,
        DokumenPdfService $pdfService,
    ): Response {
        $resolved = $this->selesaikanTautan($request, $token);
        if ($resolved instanceof Response) {
            return $resolved;
        }

        $tautan = $resolved;
        abort_unless($tautan->bolehKinerja(), 403, 'Tautan ini tidak memiliki izin melihat Laporan Pengelolaan ZIS.');

        $tahunInput = $request->filled('tahun') ? (int) $request->input('tahun') : null;
        $tahun = $pimpinanService->tentukanTahunDefault($tahunInput);
        $bulanInput = $request->filled('bulan') ? (int) $request->input('bulan') : null;
        $bulan = ($bulanInput !== null && $bulanInput >= 1 && $bulanInput <= 12) ? $bulanInput : null;
        $modeBulan = $request->input('mode_bulan') === 'ytd' ? 'ytd' : 'bulanan';

        $data = $pimpinanService->ringkasan($tahun, $bulan, $modeBulan);

        $tautan->forceFill(['terakhir_diakses_at' => now()])->save();

        AksesDokumenLog::create([
            'dokumen_arsip_id' => null,
            'tautan_akses_id' => $tautan->id,
            'user_id' => null,
            'konteks' => 'kinerja_pdf',
            'aksi' => 'unduh',
            'tahun_filter' => $tahun,
            'ip_address' => $request->ip(),
            'user_agent' => substr((string) $request->userAgent(), 0, 255),
            'waktu' => now(),
        ]);

        $sufiksBulan = $bulan !== null ? '-B'.str_pad((string) $bulan, 2, '0', STR_PAD_LEFT) : '';
        $namaBerkas = "Laporan-Pengelolaan-ZIS-{$tahun}{$sufiksBulan}.pdf";

        return $pdfService->stream('pdf.ringkasan-pimpinan-zis', $namaBerkas, [
            'judul' => "LAPORAN PENGELOLAAN ZIS TAHUN {$tahun}",
            'tahun' => $tahun,
            'kinerja' => $data,
        ], [
            'kertas' => 'a4',
            'orientasi' => 'portrait',
            'draft' => false,
        ])->header('X-Robots-Tag', 'noindex, nofollow');
    }

    public function berkasArsip(Request $request, string $token, string $uuid): Response
    {
        $resolved = $this->selesaikanTautan($request, $token);
        if ($resolved instanceof Response) {
            return $resolved;
        }

        $tautan = $resolved;
        abort_unless($tautan->bolehArsip(), 403, 'Tautan ini tidak memiliki izin membuka Arsip Dokumen PKP.');

        $dokumen = DokumenArsip::with('berkas')->where('uuid', $uuid)->firstOrFail();
        abort_unless($dokumen->status === DokumenArsip::STATUS_DISAHKAN, 404, 'Dokumen tidak tersedia untuk diakses.');

        $berkas = $dokumen->berkas;
        abort_unless($berkas !== null && Storage::disk($berkas->disk)->exists($berkas->path), 404, 'Berkas fisik tidak ditemukan.');

        $aksi = in_array($request->query('aksi'), ['lihat', 'cetak', 'unduh'], true)
            ? (string) $request->query('aksi')
            : 'lihat';

        $tautan->forceFill(['terakhir_diakses_at' => now()])->save();

        AksesDokumenLog::create([
            'dokumen_arsip_id' => $dokumen->id,
            'tautan_akses_id' => $tautan->id,
            'user_id' => null,
            'konteks' => 'arsip',
            'aksi' => $aksi,
            'tahun_filter' => $dokumen->tahun,
            'ip_address' => $request->ip(),
            'user_agent' => substr((string) $request->userAgent(), 0, 255),
            'waktu' => now(),
        ]);

        if ($aksi === 'unduh') {
            return Storage::disk($berkas->disk)->download($berkas->path, $berkas->nama_asli, [
                'X-Robots-Tag' => 'noindex, nofollow',
            ]);
        }

        return Storage::disk($berkas->disk)->response($berkas->path, $berkas->nama_asli, [
            'Content-Type' => $berkas->mime,
            'Content-Disposition' => 'inline; filename="'.addslashes($berkas->nama_asli).'"',
            'X-Robots-Tag' => 'noindex, nofollow',
        ]);
    }

    private function selesaikanTautan(Request $request, string $token): TautanAkses|Response
    {
        $tautan = TautanAkses::cariDariToken($token);

        if (! $tautan) {
            return Inertia::render('publik/tautan-tidak-aktif', [
                'alasan' => 'tidak_ditemukan',
                'label' => null,
            ])
                ->toResponse($request)
                ->setStatusCode(404)
                ->header('X-Robots-Tag', 'noindex, nofollow');
        }

        if (! $tautan->masihAktif()) {
            return Inertia::render('publik/tautan-tidak-aktif', [
                'alasan' => $tautan->statusKode(),
                'label' => $tautan->label,
            ])
                ->toResponse($request)
                ->setStatusCode(410)
                ->header('X-Robots-Tag', 'noindex, nofollow');
        }

        return $tautan;
    }
}
