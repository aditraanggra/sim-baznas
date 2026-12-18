<?php

namespace App\Http\Controllers\Umum;

use App\Http\Controllers\Controller;
use App\Models\Amil;
use App\Models\DisposisiSurat;
use App\Models\PeriodeAkuntansi;
use App\Models\SuratKeluar;
use App\Models\SuratMasuk;
use App\Models\Upz;
use App\Services\Administrasi\AksesPersuratanService;
use App\Services\FiturService;
use App\Services\Sdm\AksesSdmService;
use App\Services\Umum\AksesAsetService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Inertia\Inertia;
use Inertia\Response;

class DasborUmumController extends Controller
{
    public function index(
        Request $request,
        AksesPersuratanService $akses,
        AksesAsetService $aksesAset,
        AksesSdmService $aksesSdm,
    ): Response {
        $user = $request->user();
        $adalahUpz = $user->adalahUpzEksternal();

        if ($adalahUpz) {
            $upz = Upz::query()->untukPengguna($user)->with('jenisUpz:id,nama')->first();
            $skStatus = $upz
                ? DB::table('v_sk_upz_status')->where('upz_id', $upz->id)->orderByDesc('berlaku_sampai')->first()
                : null;

            return Inertia::render('umum/dasbor', [
                'bidang' => config('sisfozis.bidang.umum'),
                'adalah_upz' => true,
                'upz_ringkas' => $upz ? [
                    'id' => $upz->id,
                    'nama' => $upz->nama,
                    'jenis' => $upz->jenisUpz?->nama,
                    'sk_nomor' => $skStatus?->nomor ?? $upz->nomor_sk,
                    'sk_status' => $skStatus?->status_berlaku ?? 'belum_ada',
                    'sk_sisa_hari' => $skStatus ? (int) $skStatus->sisa_hari : null,
                ] : null,
                'ringkasan' => null,
                'ringkasan_aset' => null,
                'disposisi_menunggu' => [],
                'surat_keluar_menunggu' => [],
                'sk_segera_habis' => [],
                'akses' => [
                    'boleh_kelola_surat' => false,
                    'boleh_setujui_keluar' => false,
                    'boleh_kelola_aset' => false,
                ],
            ]);
        }

        $masukQuery = $akses->terapkanCakupanSuratMasuk(SuratMasuk::query(), $user);
        $keluarQuery = $akses->terapkanCakupanSuratKeluar(SuratKeluar::query(), $user);

        $suratMasukAktif = (clone $masukQuery)->where('status_kode', '!=', 'selesai')->count();
        $disposisiSayaCount = DisposisiSurat::query()
            ->where('kepada_user_id', $user->id)
            ->where('status', 'menunggu')
            ->count();
        $suratKeluarDraftAtauMenunggu = (clone $keluarQuery)
            ->whereIn('status_kode', ['draft', 'menunggu_persetujuan'])
            ->count();
        $skSegeraHabisQuery = DB::table('v_sk_upz_status as v')
            ->join('upz as u', 'u.id', '=', 'v.upz_id')
            ->whereNull('u.deleted_at')
            ->where('u.aktif', true)
            ->whereIn('v.status_berlaku', ['segera_habis', 'habis']);

        $skBermasalahCount = (clone $skSegeraHabisQuery)->count();

        $disposisiMenunggu = DisposisiSurat::query()
            ->with(['suratMasuk:id,nomor_agenda,pengirim,perihal,sifat,tanggal_terima', 'dariUser:id,name'])
            ->where('kepada_user_id', $user->id)
            ->where('status', 'menunggu')
            ->orderBy('tenggat')
            ->orderByDesc('id')
            ->limit(6)
            ->get()
            ->map(fn (DisposisiSurat $d) => [
                'id' => $d->id,
                'surat_masuk_id' => $d->surat_masuk_id,
                'nomor_agenda' => $d->suratMasuk?->nomor_agenda ?? '-',
                'pengirim' => $d->suratMasuk?->pengirim ?? '-',
                'perihal' => $d->suratMasuk?->perihal ?? '-',
                'sifat' => $d->suratMasuk?->sifat ?? 'biasa',
                'dari' => $d->dariUser?->name ?? '-',
                'instruksi' => $d->instruksi,
                'tenggat' => $d->tenggat?->format('d/m/Y'),
            ])
            ->all();

        $suratKeluarMenunggu = $akses->bolehSetujuiSuratKeluar($user)
            ? $akses->terapkanCakupanSuratKeluar(SuratKeluar::query(), $user)
                ->with(['jenisSurat:id,kode,nama', 'pembuat:id,name'])
                ->where('status_kode', 'menunggu_persetujuan')
                ->orderByDesc('diajukan_at')
                ->limit(6)
                ->get()
                ->map(fn (SuratKeluar $sk) => [
                    'id' => $sk->id,
                    'jenis' => $sk->jenisSurat?->nama ?? '-',
                    'tujuan' => $sk->tujuan,
                    'perihal' => $sk->perihal,
                    'tanggal' => $sk->tanggal?->format('d/m/Y'),
                    'pembuat' => $sk->pembuat?->name ?? '-',
                ])
                ->all()
            : [];

        $skSegeraHabis = (clone $skSegeraHabisQuery)
            ->orderBy('v.sisa_hari')
            ->limit(5)
            ->get(['u.id as upz_id', 'u.nama', 'v.nomor', 'v.berlaku_sampai', 'v.sisa_hari', 'v.status_berlaku'])
            ->map(fn ($r) => [
                'upz_id' => (int) $r->upz_id,
                'nama' => $r->nama,
                'nomor' => $r->nomor,
                'berlaku_sampai' => $r->berlaku_sampai,
                'sisa_hari' => (int) $r->sisa_hari,
                'status_berlaku' => $r->status_berlaku,
            ])
            ->all();

        $ringkasanAset = null;
        if ($aksesAset->bolehLihat($user)) {
            $asetRingkas = DB::table('v_nilai_buku_aset')
                ->selectRaw("COUNT(*) FILTER (WHERE status = 'aktif') AS total_aktif")
                ->selectRaw("COALESCE(SUM(nilai_perolehan) FILTER (WHERE status = 'aktif'), 0)::bigint AS total_nilai_perolehan")
                ->selectRaw("COALESCE(SUM(nilai_buku) FILTER (WHERE status = 'aktif'), 0)::bigint AS total_nilai_buku")
                ->selectRaw("COUNT(*) FILTER (WHERE status = 'aktif' AND hapus_buku_status = 'menunggu') AS menunggu_hapus_buku")
                ->first();

            $periodeTerakhir = FiturService::penyusutanAsetAktif()
                ? PeriodeAkuntansi::query()
                    ->orderByDesc('tahun')
                    ->orderByDesc('bulan')
                    ->first()
                : null;

            $totalSusutPeriodeTerakhir = $periodeTerakhir
                ? (int) DB::table('penyusutan_aset')->where('periode_id', $periodeTerakhir->id)->sum('jumlah_susut')
                : 0;

            $ringkasanAset = [
                'total_aktif' => (int) ($asetRingkas->total_aktif ?? 0),
                'total_nilai_perolehan' => (int) ($asetRingkas->total_nilai_perolehan ?? 0),
                'total_nilai_buku' => (int) ($asetRingkas->total_nilai_buku ?? 0),
                'menunggu_hapus_buku' => (int) ($asetRingkas->menunggu_hapus_buku ?? 0),
                'periode_terakhir' => $periodeTerakhir ? [
                    'label' => $periodeTerakhir->labelPeriode(),
                    'status' => $periodeTerakhir->status,
                    'status_label' => $periodeTerakhir->status === PeriodeAkuntansi::STATUS_TUTUP ? 'Tutup' : 'Terbuka',
                    'total_susut' => $totalSusutPeriodeTerakhir,
                ] : null,
            ];
        }

        $ringkasanSdm = null;
        if ($aksesSdm->bolehLihatDirektori($user) && Schema::hasTable('amil')) {
            $semuaAmil = Amil::with('skAktif')->get(['id', 'status_kepegawaian', 'status_aktif', 'nomor_sk_terakhir']);
            $ringkasanSdm = [
                'total_aktif' => $semuaAmil->where('status_aktif', 'aktif')->count(),
                'total_tetap' => $semuaAmil->where('status_aktif', 'aktif')->whereIn('status_kepegawaian', ['pimpinan', 'tetap'])->count(),
                'total_kontrak_honorer' => $semuaAmil->where('status_aktif', 'aktif')->whereIn('status_kepegawaian', ['kontrak', 'honorer_magang'])->count(),
                'sk_perlu_perhatian' => $semuaAmil
                    ->where('status_aktif', 'aktif')
                    ->filter(fn (Amil $a) => in_array($a->statusSkAktif()['kode'], ['segera_habis', 'kedaluwarsa', 'belum_ada'], true))
                    ->count(),
            ];
        }

        return Inertia::render('umum/dasbor', [
            'bidang' => config('sisfozis.bidang.umum'),
            'adalah_upz' => false,
            'upz_ringkas' => null,
            'ringkasan' => [
                'surat_masuk_aktif' => $suratMasukAktif,
                'disposisi_menunggu_saya' => $disposisiSayaCount,
                'surat_keluar_proses' => $suratKeluarDraftAtauMenunggu,
                'sk_upz_perlu_tindakan' => $skBermasalahCount,
            ],
            'ringkasan_aset' => $ringkasanAset,
            'ringkasan_sdm' => $ringkasanSdm,
            'disposisi_menunggu' => $disposisiMenunggu,
            'surat_keluar_menunggu' => $suratKeluarMenunggu,
            'sk_segera_habis' => $skSegeraHabis,
            'akses' => [
                'boleh_kelola_surat' => $akses->bolehKelolaSurat($user),
                'boleh_setujui_keluar' => $akses->bolehSetujuiSuratKeluar($user),
                'boleh_kelola_aset' => $aksesAset->bolehKelolaAset($user),
                'boleh_kelola_sdm' => $aksesSdm->bolehKelola($user),
            ],
        ]);
    }
}
