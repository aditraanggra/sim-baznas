<?php

namespace App\Http\Controllers\Distribusi;

use App\Actions\Rkat\RkatBidangAction;
use App\Http\Controllers\Controller;
use App\Models\Mustahik;
use App\Models\Permohonan;
use App\Models\PermohonanTambahanDana;
use App\Services\Distribusi\AntreanDisposisiService;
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

        $bisaLihatSaldoDana = $request->user()?->hasAnyRole(RkatBidangAction::PERAN_LIHAT) ?? false;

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
            'bisa_lihat_saldo_dana' => $bisaLihatSaldoDana,
            'saldo_sumber_dana' => $bisaLihatSaldoDana ? $saldoService->semuaSaldoSumberDana()->values()->all() : [],
            'ringkasan_saldo' => $bisaLihatSaldoDana ? $saldoService->ringkasanSaldoSumberDana() : null,
            'rekap_kecamatan' => $rekapKecamatan,
            'rekap_desa' => $rekapDesa,
            'grafik_program' => $perProgram,
            'grafik_asnaf' => $perAsnaf,
            'permohonan_terbaru' => $permohonanTerbaru,
        ]);
    }

    public function disposisiSaya(Request $request, AntreanDisposisiService $antreanService): Response
    {
        $user = $request->user();
        $peranUser = $user->getRoleNames()->all();

        $antreanDisposisi = $antreanService->antreanUntuk($user)
            ->map(function (Permohonan $p) use ($user): array {
                $adalahPengembalian = in_array($p->status_kode, ['dicairkan', 'diterima_mustahik'], true)
                    && $p->sisa_dana_nominal > 0
                    && $p->sisa_dana_status === 'menunggu_pengembalian';

                $tambahanAktif = $p->tambahanDanaAktif;
                $adalahTambahan = ! $adalahPengembalian && $p->status_kode === 'dana_tersedia' && $tambahanAktif !== null;

                $jenisAntrean = 'permohonan';
                $labelAntrean = "Tahap {$p->langkah_sekarang}: ".Permohonan::labelStatusUntuk($p->status_kode);
                $nominalAntrean = $p->nominal_disetujui ?? $p->nominal_diajukan;
                $instruksi = $p->disposisi->first()?->instruksi;
                $urlTujuan = route('distribusi.permohonan.show', $p->id);

                if ($adalahPengembalian) {
                    $jenisAntrean = 'pengembalian_sisa';
                    $labelAntrean = 'Menunggu Pengembalian Sisa Dana';
                    $nominalAntrean = (int) $p->sisa_dana_nominal;
                    $instruksi = 'Realisasi bantuan lebih kecil dari dana diserahkan Keuangan. Konfirmasi penerimaan sisa dana tunai pada modul Pengeluaran Kas.';
                    if ($user->hasAnyRole(['keuangan', 'kabag_pkp', 'admin'])) {
                        $urlTujuan = '/pkp/keuangan/pengeluaran?tab=pengembalian';
                    }
                } elseif ($adalahTambahan && $tambahanAktif) {
                    $jenisAntrean = 'tambahan_dana';
                    $labelAntrean = PermohonanTambahanDana::labelStatusUntuk($tambahanAktif->status)." (Adendum ke-{$tambahanAktif->urutan})";
                    $nominalAntrean = $tambahanAktif->nominalEfektif();
                    $instruksi = $tambahanAktif->alasan;
                }

                return [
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
                    'instruksi' => $instruksi,
                    'jenis_antrean' => $jenisAntrean,
                    'label_antrean' => $labelAntrean,
                    'nominal_antrean' => $nominalAntrean,
                    'url_tujuan' => $urlTujuan,
                ];
            });

        return Inertia::render('distribusi/disposisi-saya', [
            'antrean' => $antreanDisposisi,
            'peran_user' => $peranUser,
        ]);
    }
}
