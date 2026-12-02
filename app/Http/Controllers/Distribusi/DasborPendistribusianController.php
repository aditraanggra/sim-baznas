<?php

namespace App\Http\Controllers\Distribusi;

use App\Http\Controllers\Controller;
use App\Models\Mustahik;
use App\Models\Permohonan;
use App\Services\SaldoDanaService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class DasborPendistribusianController extends Controller
{
    public function index(Request $request, SaldoDanaService $saldoService): Response
    {
        $tahunSekarang = (int) Carbon::today()->year;
        $tahunAktif = $request->integer('tahun') ?: $tahunSekarang;

        $daftarTahunDb = DB::table('permohonan')
            ->selectRaw('DISTINCT EXTRACT(YEAR FROM COALESCE(tanggal_realisasi, tanggal))::int as thn')
            ->pluck('thn')
            ->filter()
            ->map(fn ($t) => (int) $t)
            ->all();

        $daftarTahun = collect([...$daftarTahunDb, $tahunSekarang, $tahunAktif])
            ->unique()
            ->sortDesc()
            ->values()
            ->all();

        $awalTahun = Carbon::create($tahunAktif, 1, 1)->toDateString();
        $akhirTahun = Carbon::create($tahunAktif, 12, 31)->toDateString();

        $permohonanDicairkanTahun = Permohonan::query()
            ->whereIn('status_kode', ['dicairkan', 'diterima_mustahik'])
            ->whereBetween(DB::raw('COALESCE(tanggal_realisasi, tanggal)'), [$awalTahun, $akhirTahun]);

        $totalDicairkanTahun = (int) (clone $permohonanDicairkanTahun)
            ->sum(DB::raw('COALESCE(nominal_realisasi, nominal_disetujui, nominal_diajukan, 0)'));

        $jumlahPenyaluranTahun = (int) (clone $permohonanDicairkanTahun)->count();

        $jumlahPmTahun = (int) (clone $permohonanDicairkanTahun)
            ->sum(DB::raw('COALESCE(jumlah_pm, 1)'));

        $permohonanAktif = Permohonan::query()
            ->whereNotIn('status_kode', ['dicairkan', 'diterima_mustahik', 'ditolak'])
            ->count();

        $penerimaTerverifikasi = Mustahik::query()
            ->where('aktif', true)
            ->where('status_verifikasi', 'terverifikasi')
            ->count();

        $perAsnaf = DB::table('permohonan as p')
            ->leftJoin('asnaf as a', 'a.id', '=', 'p.asnaf_id')
            ->whereIn('p.status_kode', ['dicairkan', 'diterima_mustahik'])
            ->whereBetween(DB::raw('COALESCE(p.tanggal_realisasi, p.tanggal)'), [$awalTahun, $akhirTahun])
            ->groupBy(DB::raw("COALESCE(a.nama, 'Non-Zakat')"))
            ->selectRaw("COALESCE(a.nama, 'Non-Zakat') as label, SUM(COALESCE(p.nominal_realisasi, p.nominal_disetujui, p.nominal_diajukan, 0))::bigint as nilai")
            ->orderByDesc('nilai')
            ->get()
            ->map(fn ($r) => ['label' => $r->label, 'nilai' => (int) $r->nilai])
            ->all();

        $perProgram = DB::table('permohonan as p')
            ->join('program as pr', 'pr.id', '=', 'p.program_id')
            ->whereIn('p.status_kode', ['dicairkan', 'diterima_mustahik'])
            ->whereBetween(DB::raw('COALESCE(p.tanggal_realisasi, p.tanggal)'), [$awalTahun, $akhirTahun])
            ->groupBy('pr.nama')
            ->selectRaw('pr.nama as label, SUM(COALESCE(p.nominal_realisasi, p.nominal_disetujui, p.nominal_diajukan, 0))::bigint as nilai')
            ->orderByDesc('nilai')
            ->get()
            ->map(fn ($r) => ['label' => $r->label, 'nilai' => (int) $r->nilai])
            ->all();

        $rekapKecamatan = DB::table('permohonan as p')
            ->join('mustahik as m', 'm.id', '=', 'p.mustahik_id')
            ->leftJoin('kecamatan as k', 'k.id', '=', 'm.kecamatan_id')
            ->whereIn('p.status_kode', ['dicairkan', 'diterima_mustahik'])
            ->whereBetween(DB::raw('COALESCE(p.tanggal_realisasi, p.tanggal)'), [$awalTahun, $akhirTahun])
            ->groupBy('m.kecamatan_id', DB::raw("COALESCE(k.nama, 'Belum Terpetakan')"))
            ->selectRaw("m.kecamatan_id, COALESCE(k.nama, 'Belum Terpetakan') as nama, COUNT(p.id)::int as jumlah_penyaluran, COALESCE(SUM(COALESCE(p.jumlah_pm, 1)), 0)::int as jumlah_pm, COALESCE(SUM(COALESCE(p.nominal_realisasi, p.nominal_disetujui, p.nominal_diajukan, 0)), 0)::bigint as total_nominal")
            ->orderByDesc('jumlah_penyaluran')
            ->orderByDesc('total_nominal')
            ->get()
            ->map(fn ($r) => [
                'kecamatan_id' => $r->kecamatan_id ? (int) $r->kecamatan_id : null,
                'nama' => $r->nama,
                'jumlah_penyaluran' => (int) $r->jumlah_penyaluran,
                'jumlah_pm' => (int) $r->jumlah_pm,
                'total_nominal' => (int) $r->total_nominal,
            ])
            ->all();

        $rekapDesa = DB::table('permohonan as p')
            ->join('mustahik as m', 'm.id', '=', 'p.mustahik_id')
            ->leftJoin('desa as d', 'd.id', '=', 'm.desa_id')
            ->leftJoin('kecamatan as k', 'k.id', '=', 'm.kecamatan_id')
            ->whereIn('p.status_kode', ['dicairkan', 'diterima_mustahik'])
            ->whereBetween(DB::raw('COALESCE(p.tanggal_realisasi, p.tanggal)'), [$awalTahun, $akhirTahun])
            ->groupBy('m.desa_id', 'm.kecamatan_id', DB::raw("COALESCE(d.nama, 'Belum Terpetakan')"), DB::raw("COALESCE(k.nama, 'Belum Terpetakan')"))
            ->selectRaw("m.desa_id, m.kecamatan_id, COALESCE(d.nama, 'Belum Terpetakan') as nama_desa, COALESCE(k.nama, 'Belum Terpetakan') as nama_kecamatan, COUNT(p.id)::int as jumlah_penyaluran, COALESCE(SUM(COALESCE(p.jumlah_pm, 1)), 0)::int as jumlah_pm, COALESCE(SUM(COALESCE(p.nominal_realisasi, p.nominal_disetujui, p.nominal_diajukan, 0)), 0)::bigint as total_nominal")
            ->orderByDesc('jumlah_penyaluran')
            ->orderByDesc('total_nominal')
            ->get()
            ->map(fn ($r) => [
                'desa_id' => $r->desa_id ? (int) $r->desa_id : null,
                'kecamatan_id' => $r->kecamatan_id ? (int) $r->kecamatan_id : null,
                'nama_desa' => $r->nama_desa,
                'nama_kecamatan' => $r->nama_kecamatan,
                'jumlah_penyaluran' => (int) $r->jumlah_penyaluran,
                'jumlah_pm' => (int) $r->jumlah_pm,
                'total_nominal' => (int) $r->total_nominal,
            ])
            ->all();

        $permohonanTerbaru = Permohonan::query()
            ->with(['mustahik:id,nama', 'program:id,nama', 'kegiatan:id,nama', 'sumberDana:id,nama'])
            ->whereBetween(DB::raw('COALESCE(tanggal_realisasi, tanggal)'), [$awalTahun, $akhirTahun])
            ->latest('id')
            ->limit(8)
            ->get()
            ->map(fn (Permohonan $p) => [
                'id' => $p->id,
                'nomor' => $p->nomor,
                'tanggal' => ($p->tanggal_realisasi ?? $p->tanggal)?->format('d/m/Y'),
                'penerima_manfaat' => $p->mustahik?->nama,
                'pemohon_nama' => $p->pemohon_nama,
                'jumlah_pm' => (int) ($p->jumlah_pm ?? 1),
                'program' => $p->program?->nama,
                'kegiatan' => $p->kegiatan?->nama,
                'sumber_dana' => $p->sumberDana?->nama,
                'nominal_diajukan' => $p->nominal_diajukan,
                'nominal_realisasi' => $p->nominal_realisasi,
                'status_kode' => $p->status_kode,
                'status_label' => Permohonan::labelStatusUntuk($p->status_kode),
                'langkah_sekarang' => $p->langkah_sekarang,
            ]);

        return Inertia::render('distribusi/dasbor', [
            'tahun_aktif' => $tahunAktif,
            'daftar_tahun' => $daftarTahun,
            'ringkasan' => [
                'total_dicairkan_tahun' => $totalDicairkanTahun,
                'jumlah_penyaluran_tahun' => $jumlahPenyaluranTahun,
                'jumlah_pm_tahun' => $jumlahPmTahun,
                'permohonan_aktif' => $permohonanAktif,
                'penerima_terverifikasi' => $penerimaTerverifikasi,
            ],
            'saldo_sumber_dana' => $saldoService->semuaSaldoSumberDana()->values()->all(),
            'ringkasan_saldo' => $saldoService->ringkasanSaldoSumberDana(),
            'rekap_kecamatan' => $rekapKecamatan,
            'rekap_desa' => $rekapDesa,
            'grafik_program' => $perProgram,
            'grafik_asnaf' => $perAsnaf,
            'permohonan_terbaru' => $permohonanTerbaru,
        ]);
    }

    public function disposisiSaya(Request $request): Response
    {
        $user = $request->user();
        $peranUser = $user->getRoleNames()->all();

        $antreanDisposisi = Permohonan::query()
            ->with(['mustahik:id,kode,nama', 'program:id,nama', 'sumberDana:id,nama', 'disposisi' => fn ($q) => $q->where('status', 'aktif')])
            ->whereNotIn('status_kode', ['dicairkan', 'diterima_mustahik', 'ditolak'])
            ->orderBy('tanggal')
            ->orderBy('id')
            ->get()
            ->filter(function (Permohonan $p) use ($user, $peranUser): bool {
                $aktif = $p->disposisi->first();
                if (! $aktif) {
                    return false;
                }
                if ($aktif->ke_user_id === $user->id) {
                    return true;
                }
                if ($aktif->ke_peran && in_array($aktif->ke_peran, $peranUser, true)) {
                    return true;
                }
                if ($p->status_kode === 'revisi_pelayanan' && $user->hasRole('pelayanan_mustahik')) {
                    return true;
                }
                if ($p->status_kode === 'asesmen' && ($p->petugas_lapangan_id === $user->id || $user->hasAnyRole(['staf_pendistribusian', 'staf_pendayagunaan', 'kabag_pendis_pendag']))) {
                    return true;
                }
                if ($p->status_kode === 'disposisi_waka' && in_array($p->waka_tujuan_peran ?: 'waka_2', $peranUser, true)) {
                    return true;
                }
                if ($p->status_kode === 'proses_staf' && $user->hasAnyRole(['staf_pendistribusian', 'staf_pendayagunaan', 'kabag_pendis_pendag'])) {
                    return true;
                }
                if ($p->status_kode === 'dana_tersedia' && $user->hasRole('pelayanan_mustahik')) {
                    return true;
                }

                return $user->hasRole('admin');
            })
            ->values()
            ->map(fn (Permohonan $p) => [
                'id' => $p->id,
                'nomor' => $p->nomor,
                'tanggal' => $p->tanggal?->format('d/m/Y'),
                'penerima_manfaat' => $p->mustahik?->nama,
                'pemohon_nama' => $p->pemohon_nama,
                'jumlah_pm' => (int) ($p->jumlah_pm ?? 1),
                'program' => $p->program?->nama,
                'sumber_dana' => $p->sumberDana?->nama,
                'nominal_diajukan' => $p->nominal_diajukan,
                'nominal_disetujui' => $p->nominal_disetujui,
                'status_kode' => $p->status_kode,
                'status_label' => Permohonan::labelStatusUntuk($p->status_kode),
                'langkah_sekarang' => $p->langkah_sekarang,
                'kesiapan_keuangan' => $p->kesiapan_keuangan,
                'instruksi' => $p->disposisi->first()?->instruksi,
            ]);

        return Inertia::render('distribusi/disposisi-saya', [
            'antrean' => $antreanDisposisi,
            'peran_user' => $peranUser,
        ]);
    }
}
