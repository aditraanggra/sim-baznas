<?php

namespace App\Http\Controllers;

use App\Actions\Administrasi\DisposisiSuratMasuk;
use App\Actions\Administrasi\SelesaikanDisposisiSurat;
use App\Models\DisposisiSurat;
use App\Models\SuratMasuk;
use App\Models\User;
use App\Services\Administrasi\AksesPersuratanService;
use App\Services\BerkasPrivatService;
use App\Services\Pdf\DokumenPdfService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\Response as HttpResponse;

class DisposisiSuratMandiriController extends Controller
{
    public function index(Request $request, AksesPersuratanService $akses): Response
    {
        $user = $request->user();
        $akses->pastikanBukanUpz($user);

        $status = trim($request->string('status', 'menunggu')->toString());
        if (! in_array($status, ['menunggu', 'riwayat', 'semua'], true)) {
            $status = 'menunggu';
        }
        $cari = trim($request->string('cari')->toString());

        $baseQuery = DisposisiSurat::query()->where('kepada_user_id', $user->id);

        $ringkasan = [
            'menunggu' => (clone $baseQuery)->where('status', 'menunggu')->count(),
            'riwayat' => (clone $baseQuery)->whereIn('status', ['diteruskan', 'selesai'])->count(),
            'total' => (clone $baseQuery)->count(),
        ];

        $daftar = (clone $baseQuery)
            ->with([
                'suratMasuk:id,nomor_agenda,nomor_surat,pengirim,perihal,sifat,tanggal_surat,tanggal_terima,status_kode',
                'dariUser:id,name',
            ])
            ->when($status === 'menunggu', fn ($q) => $q->where('status', 'menunggu'))
            ->when($status === 'riwayat', fn ($q) => $q->whereIn('status', ['diteruskan', 'selesai']))
            ->when($cari !== '', fn ($q) => $q->whereHas('suratMasuk', function ($sub) use ($cari): void {
                $sub->where('nomor_agenda', 'ilike', "%{$cari}%")
                    ->orWhere('nomor_surat', 'ilike', "%{$cari}%")
                    ->orWhere('pengirim', 'ilike', "%{$cari}%")
                    ->orWhere('perihal', 'ilike', "%{$cari}%");
            }))
            ->orderByRaw("CASE WHEN status = 'menunggu' THEN 0 ELSE 1 END")
            ->orderBy('tenggat')
            ->orderByDesc('id')
            ->paginate(20)
            ->withQueryString()
            ->through(fn (DisposisiSurat $d) => [
                'id' => $d->id,
                'surat_masuk_id' => $d->surat_masuk_id,
                'nomor_agenda' => $d->suratMasuk?->nomor_agenda ?? '-',
                'nomor_surat' => $d->suratMasuk?->nomor_surat ?? '-',
                'tanggal_terima' => $d->suratMasuk?->tanggal_terima?->format('d/m/Y'),
                'pengirim' => $d->suratMasuk?->pengirim ?? '-',
                'perihal' => $d->suratMasuk?->perihal ?? '-',
                'sifat' => $d->suratMasuk?->sifat ?? 'biasa',
                'status_surat_kode' => $d->suratMasuk?->status_kode ?? 'tindak_lanjut',
                'status_surat_label' => $d->suratMasuk ? SuratMasuk::labelStatus($d->suratMasuk->status_kode) : '-',
                'dari_nama' => $d->dariUser?->name ?? '-',
                'tahap' => $d->tahap,
                'instruksi' => $d->instruksi,
                'tenggat' => $d->tenggat?->format('d/m/Y'),
                'status' => $d->status,
                'waktu' => $d->waktu?->format('d/m/Y H:i'),
                'selesai_at' => $d->selesai_at?->format('d/m/Y H:i'),
            ]);

        return Inertia::render('disposisi-surat/index', [
            'disposisi_list' => $daftar,
            'ringkasan' => $ringkasan,
            'filter' => [
                'status' => $status,
                'cari' => $cari,
            ],
            'boleh_akses_umum' => $user->bolehAksiBidang('umum', 'view'),
        ]);
    }

    public function show(
        Request $request,
        SuratMasuk $suratMasuk,
        AksesPersuratanService $akses,
        BerkasPrivatService $berkasService,
    ): Response {
        $user = $request->user();
        $akses->pastikanBukanUpz($user);

        if (! $akses->bolehLihatSuratMasuk($user, $suratMasuk)) {
            abort(403, 'Anda tidak memiliki akses untuk melihat disposisi surat masuk ini.');
        }

        $suratMasuk->load([
            'pencatat:id,name',
            'berkasPrivat',
            'statusLog.user:id,name',
            'disposisi.dariUser:id,name',
            'disposisi.kepadaUser:id,name',
            'disposisi.berkasBukti',
        ]);

        $internalList = User::query()
            ->where('status', 'aktif')
            ->whereDoesntHave('roles', fn ($q) => $q->where('name', 'upz'))
            ->with('roles:id,name')
            ->orderBy('name')
            ->get()
            ->filter(fn (User $u) => ! $u->adalahUpzEksternal() && (int) $u->id !== (int) $user->id)
            ->map(fn (User $u) => [
                'id' => $u->id,
                'name' => $u->name,
                'peran' => $u->getRoleNames()
                    ->reject(fn ($r) => $r === 'amil')
                    ->map(fn ($r) => config("sisfozis.peran.{$r}.nama", $r))
                    ->implode(', ') ?: 'Amil',
            ])
            ->values();

        $disposisiAktifSaya = $suratMasuk->disposisi
            ->where('kepada_user_id', $user->id)
            ->where('status', 'menunggu')
            ->first();

        return Inertia::render('disposisi-surat/show', [
            'surat' => [
                'id' => $suratMasuk->id,
                'nomor_agenda' => $suratMasuk->nomor_agenda,
                'nomor_surat' => $suratMasuk->nomor_surat,
                'tanggal_surat' => $suratMasuk->tanggal_surat?->format('d/m/Y'),
                'tanggal_terima' => $suratMasuk->tanggal_terima?->format('d/m/Y'),
                'pengirim' => $suratMasuk->pengirim,
                'perihal' => $suratMasuk->perihal,
                'ringkasan' => $suratMasuk->ringkasan,
                'sifat' => $suratMasuk->sifat,
                'status_kode' => $suratMasuk->status_kode,
                'status_label' => SuratMasuk::labelStatus($suratMasuk->status_kode),
                'pencatat' => $suratMasuk->pencatat?->name ?? '-',
                'selesai_at' => $suratMasuk->selesai_at?->format('d/m/Y H:i'),
                'catatan_penutupan' => $suratMasuk->catatan_penutupan,
                'berkas_nama' => $suratMasuk->berkasPrivat?->nama_asli,
                'berkas_url' => $suratMasuk->berkasPrivat ? $berkasService->urlBertandaTangan($suratMasuk->berkasPrivat, 30, 'lihat') : null,
                'berkas_unduh_url' => $suratMasuk->berkasPrivat ? $berkasService->urlBertandaTangan($suratMasuk->berkasPrivat, 30, 'unduh') : null,
            ],
            'disposisi' => $suratMasuk->disposisi->map(fn (DisposisiSurat $d) => [
                'id' => $d->id,
                'parent_disposisi_id' => $d->parent_disposisi_id,
                'tahap' => $d->tahap,
                'urutan' => $d->urutan,
                'dari_user_id' => $d->dari_user_id,
                'dari_nama' => $d->dariUser?->name ?? '-',
                'kepada_user_id' => $d->kepada_user_id,
                'kepada_nama' => $d->kepadaUser?->name ?? '-',
                'kepada_peran' => $d->kepada_peran ? config("sisfozis.peran.{$d->kepada_peran}.nama", $d->kepada_peran) : null,
                'instruksi' => $d->instruksi,
                'tenggat' => $d->tenggat?->format('d/m/Y'),
                'keputusan' => $d->keputusan,
                'status' => $d->status,
                'catatan_tindak_lanjut' => $d->catatan_tindak_lanjut,
                'waktu' => $d->waktu?->format('d/m/Y H:i'),
                'selesai_at' => $d->selesai_at?->format('d/m/Y H:i'),
                'bukti_nama' => $d->berkasBukti?->nama_asli,
                'bukti_url' => $d->berkasBukti ? $berkasService->urlBertandaTangan($d->berkasBukti, 30, 'unduh') : null,
            ])->values(),
            'status_log' => $suratMasuk->statusLog->map(fn ($l) => [
                'id' => $l->id,
                'status_kode' => $l->status_kode,
                'status_label' => SuratMasuk::labelStatus($l->status_kode),
                'pelaku' => $l->user?->name ?? 'Sistem',
                'waktu' => $l->waktu?->format('d/m/Y H:i'),
                'catatan' => $l->catatan,
            ])->values(),
            'internal_list' => $internalList,
            'disposisi_aktif_saya' => $disposisiAktifSaya ? [
                'id' => $disposisiAktifSaya->id,
                'tahap' => $disposisiAktifSaya->tahap,
                'instruksi' => $disposisiAktifSaya->instruksi,
            ] : null,
            'boleh_akses_umum' => $user->bolehAksiBidang('umum', 'view'),
        ]);
    }

    public function disposisi(Request $request, SuratMasuk $suratMasuk, DisposisiSuratMasuk $action): RedirectResponse
    {
        $action->jalankan([
            ...$request->all(),
            'surat_masuk_id' => $suratMasuk->id,
        ]);

        return back()->with('sukses', 'Disposisi surat berhasil diteruskan.');
    }

    public function selesaikanDisposisi(
        Request $request,
        SuratMasuk $suratMasuk,
        DisposisiSurat $disposisiSurat,
        SelesaikanDisposisiSurat $action,
    ): RedirectResponse {
        if ((int) $disposisiSurat->surat_masuk_id !== (int) $suratMasuk->id) {
            abort(404);
        }

        $action->jalankan([
            ...$request->all(),
            'disposisi_id' => $disposisiSurat->id,
        ]);

        return back()->with('sukses', 'Tindak lanjut disposisi berhasil diselesaikan.');
    }

    public function lembarDisposisiPdf(
        Request $request,
        SuratMasuk $suratMasuk,
        AksesPersuratanService $akses,
        DokumenPdfService $pdfService,
    ): HttpResponse {
        $user = $request->user();
        $akses->pastikanBukanUpz($user);

        if (! $akses->bolehLihatSuratMasuk($user, $suratMasuk)) {
            abort(403, 'Anda tidak memiliki akses untuk mencetak lembar disposisi surat ini.');
        }

        $suratMasuk->load([
            'pencatat:id,name',
            'disposisi.dariUser:id,name',
            'disposisi.kepadaUser:id,name',
        ]);

        $namaBerkas = str_replace(['/', ' '], '-', $suratMasuk->nomor_agenda).'-lembar-disposisi.pdf';

        return $pdfService->stream('pdf.lembar-disposisi-surat', $namaBerkas, [
            'judul' => 'LEMBAR DISPOSISI SURAT MASUK',
            'surat' => $suratMasuk,
            'disposisi' => $suratMasuk->disposisi,
        ], [
            'kertas' => 'a4',
            'orientasi' => 'portrait',
            'tipografi' => 'sans',
        ]);
    }
}
