<?php

namespace App\Http\Controllers\Distribusi;

use App\Actions\Distribusi\AjukanTambahanDana;
use App\Actions\Distribusi\BatalkanTambahanDana;
use App\Actions\Distribusi\BuatPermohonan;
use App\Actions\Distribusi\PerbaruiPermohonan;
use App\Actions\Distribusi\ProsesLangkahPermohonan;
use App\Actions\Distribusi\ProsesTambahanDanaKetua;
use App\Actions\Distribusi\RollbackPermohonan;
use App\Actions\Distribusi\TolakPermohonan;
use App\Actions\Distribusi\UbahDetailPermohonan;
use App\Actions\Rkat\RkatBidangAction;
use App\Exports\TemplatePenerimaManfaatExport;
use App\Http\Controllers\Controller;
use App\Models\Asnaf;
use App\Models\Desa;
use App\Models\JenisDokumen;
use App\Models\Kecamatan;
use App\Models\Kegiatan;
use App\Models\MetodeBayar;
use App\Models\Mustahik;
use App\Models\Pemohon;
use App\Models\Penyaluran;
use App\Models\Permohonan;
use App\Models\PermohonanTambahanDana;
use App\Models\Program;
use App\Models\RekeningBank;
use App\Models\SumberDana;
use App\Models\User;
use App\Services\BerkasPrivatService;
use App\Services\Distribusi\PenerimaManfaatService;
use App\Services\IdentitasPribadiService;
use App\Services\Keuangan\AksesKeuanganService;
use App\Services\Pdf\DokumenPdfService;
use App\Services\PenomoranService;
use App\Services\SaldoDanaService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\Response as HttpResponse;

class PermohonanController extends Controller
{
    public function index(Request $request): Response
    {
        $cari = trim($request->string('cari')->toString());
        $status = $request->string('status')->toString();

        $daftar = Permohonan::query()
            ->with([
                'mustahik:id,kode,nama,status_verifikasi',
                'program:id,nama,sub_bidang',
                'kegiatan:id,nama',
                'sumberDana:id,kode,nama',
                'jenisDana:id,nama',
                'asnaf:id,nama',
            ])
            ->when($status !== '', function ($q) use ($status): void {
                if ($status === 'dicairkan') {
                    $q->whereIn('status_kode', ['dicairkan', 'diterima_mustahik']);
                } else {
                    $q->where('status_kode', $status);
                }
            })
            ->when($cari !== '', fn ($q) => $q->where(function ($sub) use ($cari): void {
                $sub->where('nomor', 'ilike', "%{$cari}%")
                    ->orWhere('kode_tracking', 'ilike', "%{$cari}%")
                    ->orWhere('pemohon_nama', 'ilike', "%{$cari}%")
                    ->orWhere('perihal', 'ilike', "%{$cari}%")
                    ->orWhereHas('mustahik', fn ($m) => $m->where('nama', 'ilike', "%{$cari}%"))
                    ->orWhereHas('penerimaManfaat', fn ($pm) => $pm->where('nama', 'ilike', "%{$cari}%"));
            }))
            ->orderByDesc('tanggal')
            ->orderByDesc('id')
            ->paginate(20)
            ->withQueryString();

        return Inertia::render('distribusi/permohonan/index', [
            'permohonan' => $daftar->through(fn (Permohonan $p) => [
                'id' => $p->id,
                'nomor' => $p->nomor,
                'kode_tracking' => $p->kode_tracking,
                'tanggal' => $p->tanggal?->format('d/m/Y'),
                'jenis_pemohon' => $p->jenis_pemohon ?? 'perorangan',
                'mustahik' => $p->mustahik?->nama,
                'mustahik_kode' => $p->mustahik?->kode,
                'pemohon_sama_mustahik' => (bool) $p->pemohon_sama_mustahik,
                'pemohon_nama' => $p->pemohon_nama,
                'pemohon_telepon' => $p->pemohon_telepon,
                'pemohon_hubungan' => $p->pemohon_hubungan,
                'perihal' => $p->perihal,
                'jumlah_pm' => (int) ($p->jumlah_pm ?? 1),
                'program' => $p->program?->nama,
                'kegiatan' => $p->kegiatan?->nama,
                'sub_bidang' => $p->sub_bidang,
                'sumber_dana' => $p->sumberDana?->nama,
                'jenis_dana' => $p->jenisDana?->nama,
                'asnaf' => $p->asnaf?->nama,
                'nominal_diajukan' => $p->nominal_diajukan,
                'nominal_disetujui' => $p->nominal_disetujui,
                'nominal_realisasi' => $p->nominal_realisasi,
                'tanggal_realisasi' => $p->tanggal_realisasi?->format('d/m/Y'),
                'status_kode' => $p->status_kode,
                'status_label' => Permohonan::labelStatusUntuk($p->status_kode),
                'langkah_sekarang' => $p->langkah_sekarang,
            ]),
            'filter' => ['cari' => $cari, 'status' => $status],
            'bisa_kelola' => $request->user()->bolehAksiBidang('distribusi', 'create'),
        ]);
    }

    public function create(
        Request $request,
        PenomoranService $penomoran,
        SaldoDanaService $saldoService,
    ): Response {
        $bisaLihatSaldo = $request->user()?->hasAnyRole(RkatBidangAction::PERAN_LIHAT) ?? false;

        return Inertia::render('distribusi/permohonan/create', [
            'no_agenda_berikutnya' => $penomoran->pratinjauBerikutnyaTersedia(
                'permohonan',
                fn (string $kandidat): bool => Permohonan::cariDuplikatNomor($kandidat) !== null,
                now(),
            ),
            'bisa_lihat_saldo_dana' => $bisaLihatSaldo,
            ...$this->dataFormPermohonan($saldoService, $bisaLihatSaldo),
        ]);
    }

    public function cekNoAgenda(Request $request): JsonResponse
    {
        $noAgenda = trim($request->string('no_agenda')->toString());
        $kecualikanId = $request->integer('kecualikan_id') ?: null;

        if ($noAgenda === '') {
            return response()->json(['duplikat' => false, 'permohonan' => null]);
        }

        $duplikat = Permohonan::cariDuplikatNomor($noAgenda, $kecualikanId);

        return response()->json([
            'duplikat' => $duplikat !== null,
            'permohonan' => $duplikat ? [
                'id' => $duplikat->id,
                'nomor' => $duplikat->nomor,
                'pemohon_nama' => $duplikat->namaPemohonEfektif(),
                'tanggal' => $duplikat->tanggal?->format('d/m/Y'),
            ] : null,
        ]);
    }

    /**
     * Data master bersama untuk halaman pengajuan baru dan edit revisi permohonan.
     *
     * @return array<string, mixed>
     */
    private function dataFormPermohonan(SaldoDanaService $saldoService, bool $bisaLihatSaldo): array
    {
        $saldoPerSumber = $bisaLihatSaldo ? $saldoService->semuaSaldoSumberDana()->keyBy('sumber_dana_id') : collect();

        return [
            'mustahik_list' => Mustahik::with(['desa:id,nama', 'kecamatan:id,nama'])
                ->where('aktif', true)
                ->orderBy('nama')
                ->get([
                    'id', 'kode', 'jenis', 'nama', 'nik_masked', 'telepon', 'alamat',
                    'alamat_domisili', 'alamat_usaha', 'desa_id', 'kecamatan_id',
                    'penanggung_jawab', 'nik_pj_masked', 'jenis_kelamin_pj', 'alamat_pj',
                    'kecamatan_pj_id', 'desa_pj_id', 'mata_pencaharian', 'mata_pencaharian_lainnya',
                ])
                ->map(fn (Mustahik $m) => [
                    'id' => $m->id,
                    'kode' => $m->kode,
                    'jenis' => $m->jenis ?? 'perorangan',
                    'nama' => $m->nama,
                    'nik_masked' => $m->nik_masked,
                    'telepon' => $m->telepon,
                    'alamat' => $m->alamat,
                    'alamat_domisili' => $m->alamat_domisili,
                    'alamat_usaha' => $m->alamat_usaha,
                    'desa_id' => $m->desa_id,
                    'kecamatan_id' => $m->kecamatan_id,
                    'desa_nama' => $m->desa?->nama,
                    'kecamatan_nama' => $m->kecamatan?->nama,
                    'penanggung_jawab' => $m->penanggung_jawab,
                    'nik_pj_masked' => $m->nik_pj_masked,
                    'jenis_kelamin_pj' => $m->jenis_kelamin_pj,
                    'alamat_pj' => $m->alamat_pj,
                    'kecamatan_pj_id' => $m->kecamatan_pj_id,
                    'desa_pj_id' => $m->desa_pj_id,
                    'mata_pencaharian' => $m->mata_pencaharian,
                    'mata_pencaharian_lainnya' => $m->mata_pencaharian_lainnya,
                ]),
            'pemohon_list' => Pemohon::with(['desa:id,nama', 'kecamatan:id,nama', 'desaPj:id,nama', 'kecamatanPj:id,nama', 'user:id,name'])
                ->where('aktif', true)
                ->orderBy('nama')
                ->get()
                ->map(fn (Pemohon $p) => [
                    'id' => $p->id,
                    'kode' => $p->kode,
                    'jenis' => $p->jenis,
                    'nama' => $p->nama,
                    'nik_masked' => $p->nik_masked,
                    'telepon' => $p->telepon,
                    'hubungan' => $p->hubungan,
                    'alamat' => $p->alamat,
                    'kecamatan_id' => $p->kecamatan_id,
                    'desa_id' => $p->desa_id,
                    'kecamatan_nama' => $p->kecamatan?->nama,
                    'desa_nama' => $p->desa?->nama,
                    'user_id' => $p->user_id,
                    'user_nama' => $p->user?->name,
                    'penanggung_jawab' => $p->penanggung_jawab,
                    'nik_pj_masked' => $p->nik_pj_masked,
                    'jenis_kelamin_pj' => $p->jenis_kelamin_pj,
                    'alamat_pj' => $p->alamat_pj,
                    'kecamatan_pj_id' => $p->kecamatan_pj_id,
                    'desa_pj_id' => $p->desa_pj_id,
                ]),
            'amil_list' => User::query()
                ->where('status', 'aktif')
                ->whereHas('roles', fn ($q) => $q->where('name', 'amil'))
                ->orderBy('name')
                ->get(['id', 'name']),
            'kecamatan_list' => Kecamatan::where('aktif', true)->orderBy('nama')->get(['id', 'nama']),
            'desa_list' => Desa::with('kecamatan:id,nama')->where('aktif', true)->orderBy('nama')->get()
                ->map(fn (Desa $d) => [
                    'id' => $d->id,
                    'nama' => $d->nama,
                    'kecamatan_id' => $d->kecamatan_id,
                    'kecamatan' => $d->kecamatan?->nama,
                ]),
            'program_list' => Program::where('aktif', true)->orderBy('kode')->get(['id', 'kode', 'nama', 'sub_bidang']),
            'kegiatan_list' => Kegiatan::where('aktif', true)->orderBy('kode')->get([
                'id', 'program_id', 'kode', 'nama', 'standar_nominal_min', 'standar_nominal_maks', 'keterangan_standar_bantuan',
            ]),
            'sumber_dana_list' => SumberDana::with('jenisDana:id,kode,nama,wajib_asnaf')
                ->where('aktif', true)
                ->orderBy('id')
                ->get(['id', 'kode', 'nama', 'jenis_dana_id'])
                ->map(fn (SumberDana $s) => [
                    'id' => $s->id,
                    'kode' => $s->kode,
                    'nama' => $s->nama,
                    'jenis_dana_id' => $s->jenis_dana_id,
                    'jenis_dana' => $s->jenisDana?->nama,
                    'wajib_asnaf' => (bool) $s->jenisDana?->wajib_asnaf,
                    'sisa_saldo' => $bisaLihatSaldo ? (int) ($saldoPerSumber->get($s->id)['sisa_saldo'] ?? 0) : null,
                    'saldo_tersedia' => $bisaLihatSaldo ? (int) ($saldoPerSumber->get($s->id)['sisa_saldo'] ?? 0) : null,
                ]),
            'asnaf_list' => Asnaf::where('aktif', true)->orderBy('urutan')->get(['id', 'kode', 'nama']),
            'opsi_mata_pencaharian' => Mustahik::OPSI_MATA_PENCAHARIAN,
        ];
    }

    public function templatePenerima(): BinaryFileResponse
    {
        return Excel::download(
            new TemplatePenerimaManfaatExport,
            'template-penerima-manfaat.xlsx',
        );
    }

    public function pratinjauExcel(Request $request, PenerimaManfaatService $pmService): JsonResponse
    {
        $request->validate([
            'file' => ['required', 'file', 'mimes:xlsx,xls,csv', 'max:5120'],
        ]);

        return response()->json($pmService->parseExcel($request->file('file')));
    }

    public function riwayatPenerima(Request $request, PenerimaManfaatService $pmService): JsonResponse
    {
        $mustahikId = $request->integer('mustahik_id') ?: null;
        $nik = $request->string('nik')->toString() ?: null;

        return response()->json($pmService->riwayatBantuan($mustahikId, $nik));
    }

    public function store(Request $request, BuatPermohonan $action): RedirectResponse
    {
        $payload = $request->all();
        unset($payload['no_agenda'], $payload['jumlah_pm']);
        $permohonan = $action->jalankan($payload);

        return to_route('distribusi.permohonan.show', $permohonan)
            ->with('sukses', "Permohonan {$permohonan->nomor} berhasil dibuat dan diteruskan ke Kepala Bagian.");
    }

    public function show(
        Request $request,
        Permohonan $permohonan,
        BerkasPrivatService $berkasService,
        SaldoDanaService $saldoService,
        PenerimaManfaatService $pmService,
        AksesKeuanganService $aksesKeuangan,
    ): Response {
        $permohonan->load([
            'mustahik.kecamatan:id,nama',
            'mustahik.desa:id,nama',
            'mustahik.kecamatanPj:id,nama',
            'mustahik.desaPj:id,nama',
            'pemohon.kecamatan:id,nama',
            'pemohon.desa:id,nama',
            'pemohon.kecamatanPj:id,nama',
            'pemohon.desaPj:id,nama',
            'pemohonUser:id,name',
            'pemohonKecamatan:id,nama',
            'pemohonDesa:id,nama',
            'penerimaManfaat.mustahik.kecamatanPj:id,nama',
            'penerimaManfaat.mustahik.desaPj:id,nama',
            'penerimaManfaat.desa:id,nama',
            'penerimaManfaat.kecamatan:id,nama',
            'program:id,kode,nama,sub_bidang',
            'kegiatan:id,program_id,kode,nama,standar_nominal_min,standar_nominal_maks,keterangan_standar_bantuan',
            'sumberDana.jenisDana:id,kode,nama,wajib_asnaf',
            'jenisDana:id,kode,nama,wajib_asnaf',
            'asnaf:id,kode,nama',
            'petugasLapangan:id,name',
            'keuanganDiprosesOleh:id,name',
            'disposisi.dariUser:id,name',
            'disposisi.keUser:id,name',
            'statusLog.user:id,name',
            'dokumen.jenisDokumen:id,nama',
            'dokumen.berkasPrivat',
            'pengeluaranKasAktif.metodeBayar:id,nama',
            'pengeluaranKasAktif.pembuat:id,name',
            'pengeluaranKasAktif.disetujuiOleh:id,name',
            'pengeluaranKasFinalList.metodeBayar:id,nama',
            'pengeluaranKasFinalList.pembuat:id,name',
            'pengeluaranKasFinalList.disetujuiOleh:id,name',
            'pengeluaranKasFinalList.tambahanDana:id,urutan',
            'tambahanDana.diajukanOleh:id,name',
            'tambahanDana.diprosesKetuaOleh:id,name',
            'tambahanDana.dibatalkanOleh:id,name',
            'tambahanDana.berkasPendukung',
            'tambahanDana.pengeluaranKasAktif:id,permohonan_id,permohonan_tambahan_dana_id,nomor,status,jumlah,penerima',
            'pengembalianSisaDanaFinal.diterimaOleh:id,name',
            'pengembalianSisaDanaFinal.metodeBayar:id,nama',
            'pengembalianSisaDanaFinal.berkasBukti:id,uuid,nama_asli',
        ]);

        $stafList = User::query()
            ->where('status', 'aktif')
            ->whereHas('roles', fn ($q) => $q->whereIn('name', ['staf_pendistribusian', 'staf_pendayagunaan', 'kabag_pendis_pendag']))
            ->orderBy('name')
            ->get(['id', 'name']);

        $bisaLihatSaldo = $request->user()?->hasAnyRole(RkatBidangAction::PERAN_LIHAT) ?? false;
        $saldoPerSumber = $bisaLihatSaldo ? $saldoService->semuaSaldoSumberDana()->keyBy('sumber_dana_id') : collect();

        $daftarDokumen = $permohonan->dokumen->map(fn ($dok) => [
            'id' => $dok->id,
            'kategori' => $dok->kategori ?? 'berkas',
            'jenis' => $dok->jenisDokumen?->nama,
            'nama_file' => $dok->berkasPrivat?->nama_asli,
            'keterangan' => $dok->keterangan,
            'url_unduh' => $dok->berkasPrivat ? $berkasService->urlBertandaTangan($dok->berkasPrivat) : null,
        ]);

        $riwayatUtama = $permohonan->mustahik_id ? $pmService->riwayatBantuan($permohonan->mustahik_id) : null;
        $disposisiAktif = $permohonan->disposisi->where('status', 'aktif')->last();
        $catatanRollbackTerakhir = $disposisiAktif && str_starts_with((string) $disposisiAktif->instruksi, 'Rollback dari ')
            ? $disposisiAktif->instruksi
            : null;

        $sumberPjPemohon = $permohonan->pemohon_sama_mustahik ? $permohonan->mustahik : $permohonan->pemohon;
        $user = $request->user();
        $pengeluaranAktif = $permohonan->pengeluaranKasAktif;
        $terkunciPengeluaranKas = $pengeluaranAktif !== null;
        $totalDanaDiserahkan = (int) $permohonan->pengeluaranKasFinalList->sum('jumlah');
        $tambahanAktif = $permohonan->tambahanDana->first(fn (PermohonanTambahanDana $t): bool => $t->adalahAktif());
        $terkunciAdendumAktif = $tambahanAktif !== null;
        $punyaDanaAwalFinal = $permohonan->pengeluaranKasFinalList->contains(fn ($pk): bool => $pk->permohonan_tambahan_dana_id === null);

        $bisaAjukanTambahanDana = $permohonan->status_kode === 'dana_tersedia'
            && ! $terkunciAdendumAktif
            && $punyaDanaAwalFinal
            && $user->hasAnyRole(AjukanTambahanDana::PERAN_PENGAJU);

        $bisaProsesTambahanKetua = $permohonan->status_kode === 'dana_tersedia'
            && $tambahanAktif !== null
            && $tambahanAktif->status === PermohonanTambahanDana::STATUS_MENUNGGU_ACC_KETUA
            && ($user->hasRole('admin') || ($user->hasRole('ketua') && (int) $tambahanAktif->diajukan_oleh !== (int) $user->id));

        $bisaBatalTambahanDana = false;
        if ($tambahanAktif !== null && $tambahanAktif->pengeluaranKasAktif === null) {
            if ($tambahanAktif->status === PermohonanTambahanDana::STATUS_MENUNGGU_ACC_KETUA) {
                $bisaBatalTambahanDana = (int) $tambahanAktif->diajukan_oleh === (int) $user->id
                    || $user->hasAnyRole(['kabag_pendis_pendag', 'ketua', 'admin']);
            } else {
                $bisaBatalTambahanDana = $user->hasAnyRole(['kabag_pendis_pendag', 'ketua', 'admin']);
            }
        }

        $pengembalianFinal = $permohonan->pengembalianSisaDanaFinal;

        return Inertia::render('distribusi/permohonan/show', [
            'permohonan' => [
                'id' => $permohonan->id,
                'nomor' => $permohonan->nomor,
                'kode_tracking' => $permohonan->kode_tracking,
                'tanggal' => $permohonan->tanggal?->format('d/m/Y'),
                'tanggal_permohonan' => $permohonan->tanggal_permohonan?->format('d/m/Y'),
                'jenis_pemohon' => $permohonan->jenis_pemohon ?? 'perorangan',
                'mustahik_id' => $permohonan->mustahik_id,
                'mustahik' => $permohonan->mustahik?->nama,
                'mustahik_kode' => $permohonan->mustahik?->kode,
                'mustahik_jenis' => $permohonan->mustahik?->jenis ?? 'perorangan',
                'mustahik_telepon' => $permohonan->mustahik?->telepon,
                'mustahik_wilayah' => trim(($permohonan->mustahik?->desa?->nama ? "Desa {$permohonan->mustahik->desa->nama}, " : '').($permohonan->mustahik?->kecamatan?->nama ?? ''), ', '),
                'mustahik_alamat' => $permohonan->mustahik?->alamat,
                'mustahik_alamat_domisili' => $permohonan->mustahik?->alamat_domisili,
                'mustahik_alamat_usaha' => $permohonan->mustahik?->alamat_usaha,
                'mustahik_penanggung_jawab' => $permohonan->mustahik?->penanggung_jawab,
                'mustahik_nik_pj_masked' => $permohonan->mustahik?->nik_pj_masked,
                'mustahik_jenis_kelamin_pj' => $permohonan->mustahik?->jenis_kelamin_pj,
                'mustahik_alamat_pj' => $permohonan->mustahik?->alamat_pj,
                'mustahik_wilayah_pj' => trim(($permohonan->mustahik?->desaPj?->nama ? "Desa {$permohonan->mustahik->desaPj->nama}, " : '').($permohonan->mustahik?->kecamatanPj?->nama ?? ''), ', '),
                'pemohon_id' => $permohonan->pemohon_id,
                'pemohon_user_id' => $permohonan->pemohon_user_id,
                'pemohon_user_nama' => $permohonan->pemohonUser?->name,
                'pemohon_sama_mustahik' => (bool) $permohonan->pemohon_sama_mustahik,
                'pemohon_nama' => $permohonan->pemohon_nama,
                'pemohon_telepon' => $permohonan->pemohon_telepon,
                'pemohon_hubungan' => $permohonan->pemohon_hubungan,
                'pemohon_alamat' => $permohonan->pemohon_alamat,
                'pemohon_wilayah' => trim(($permohonan->pemohonDesa?->nama ? "Desa {$permohonan->pemohonDesa->nama}, " : '').($permohonan->pemohonKecamatan?->nama ?? ''), ', '),
                'pemohon_penanggung_jawab' => $sumberPjPemohon?->penanggung_jawab,
                'pemohon_nik_pj_masked' => $sumberPjPemohon?->nik_pj_masked,
                'pemohon_jenis_kelamin_pj' => $sumberPjPemohon?->jenis_kelamin_pj,
                'pemohon_alamat_pj' => $sumberPjPemohon?->alamat_pj,
                'pemohon_wilayah_pj' => trim(($sumberPjPemohon?->desaPj?->nama ? "Desa {$sumberPjPemohon->desaPj->nama}, " : '').($sumberPjPemohon?->kecamatanPj?->nama ?? ''), ', '),
                'rekomendasi' => $permohonan->rekomendasi,
                'program_id' => $permohonan->program_id,
                'program' => $permohonan->program?->nama,
                'kegiatan_id' => $permohonan->kegiatan_id,
                'kegiatan' => $permohonan->kegiatan?->nama,
                'kegiatan_standar_min' => $permohonan->kegiatan?->standar_nominal_min,
                'kegiatan_standar_maks' => $permohonan->kegiatan?->standar_nominal_maks,
                'kegiatan_standar_keterangan' => $permohonan->kegiatan?->keterangan_standar_bantuan,
                'sub_bidang' => $permohonan->sub_bidang,
                'sumber_dana_id' => $permohonan->sumber_dana_id,
                'sumber_dana' => $permohonan->sumberDana?->nama,
                'via_upz' => (bool) $permohonan->via_upz,
                'jenis_dana' => $permohonan->jenisDana?->nama,
                'asnaf_id' => $permohonan->asnaf_id,
                'asnaf' => $permohonan->asnaf?->nama,
                'perihal' => $permohonan->perihal,
                'mata_pencaharian' => $permohonan->mata_pencaharian,
                'mata_pencaharian_lainnya' => $permohonan->mata_pencaharian_lainnya,
                'jumlah_pm' => (int) ($permohonan->jumlah_pm ?? 1),
                'nominal_diajukan' => $permohonan->nominal_diajukan,
                'nominal_disetujui' => $permohonan->nominal_disetujui,
                'nominal_disetujui_awal' => $permohonan->nominalDisetujuiAwalEfektif(),
                'nominal_realisasi' => $permohonan->nominal_realisasi,
                'sisa_dana_nominal' => (int) ($permohonan->sisa_dana_nominal ?? 0),
                'sisa_dana_status' => $permohonan->sisa_dana_status ?? 'tidak_ada',
                'tanggal_realisasi' => $permohonan->tanggal_realisasi?->format('d/m/Y'),
                'penerima_bantuan_tipe' => $permohonan->penerima_bantuan_tipe,
                'penerima_bantuan_nama' => $permohonan->penerima_bantuan_nama,
                'penerima_bantuan_hubungan' => $permohonan->penerima_bantuan_hubungan,
                'waka_tujuan_peran' => $permohonan->waka_tujuan_peran ?: 'waka_2',
                'status_kode' => $permohonan->status_kode,
                'status_label' => Permohonan::labelStatusUntuk($permohonan->status_kode),
                'status_publik' => $permohonan->status_publik,
                'langkah_sekarang' => $permohonan->langkah_sekarang,
                'petugas_lapangan_id' => $permohonan->petugas_lapangan_id,
                'petugas_lapangan' => $permohonan->petugasLapangan?->name,
                'kesiapan_keuangan' => $permohonan->kesiapan_keuangan,
                'keuangan_diproses_oleh' => $permohonan->keuanganDiprosesOleh?->name,
                'keuangan_siap_at' => $permohonan->keuangan_siap_at?->format('d/m/Y H:i'),
                'catatan_asesmen' => $permohonan->catatan_asesmen,
                'uraian' => $permohonan->uraian,
                'alasan_tolak' => $permohonan->alasan_tolak,
            ],
            'penerima_manfaat_list' => $permohonan->penerimaManfaat->map(fn ($pm) => [
                'id' => $pm->id,
                'mustahik_id' => $pm->mustahik_id,
                'jenis' => $pm->jenis ?? $pm->mustahik?->jenis ?? 'perorangan',
                'nama' => $pm->nama,
                'nik_masked' => $pm->nik_masked,
                'alamat' => $pm->alamat,
                'alamat_domisili' => $pm->alamat_domisili ?? $pm->mustahik?->alamat_domisili,
                'alamat_usaha' => $pm->alamat_usaha ?? $pm->mustahik?->alamat_usaha,
                'desa' => $pm->desa?->nama,
                'kecamatan' => $pm->kecamatan?->nama,
                'penanggung_jawab' => $pm->mustahik?->penanggung_jawab,
                'nik_pj_masked' => $pm->mustahik?->nik_pj_masked,
                'jenis_kelamin_pj' => $pm->mustahik?->jenis_kelamin_pj,
                'alamat_pj' => $pm->mustahik?->alamat_pj,
                'wilayah_pj' => trim(($pm->mustahik?->desaPj?->nama ? "Desa {$pm->mustahik->desaPj->nama}, " : '').($pm->mustahik?->kecamatanPj?->nama ?? ''), ', '),
            ])->values()->all(),
            'riwayat_penerima_utama' => $riwayatUtama,
            'disposisi' => $permohonan->disposisi->map(fn ($d) => [
                'id' => $d->id,
                'nomor' => $d->nomor,
                'langkah' => $d->langkah,
                'status_dari' => $d->status_dari,
                'status_ke' => $d->status_ke,
                'dari' => $d->dariUser?->name ?? '-',
                'ke' => $d->keUser?->name ?? ($d->ke_peran ? config("sisfozis.peran.{$d->ke_peran}.nama", $d->ke_peran) : '-'),
                'status' => $d->status,
                'nominal_usulan' => $d->nominal_usulan,
                'instruksi' => $d->instruksi,
                'catatan' => $d->catatan,
                'waktu' => ($d->waktu_tindak_lanjut ?? $d->created_at)?->format('d/m/Y H:i'),
            ]),
            'status_log' => $permohonan->statusLog->map(fn ($l) => [
                'id' => $l->id,
                'status_kode' => $l->status_kode,
                'status_publik' => $l->status_publik,
                'judul_publik' => $l->judul_publik,
                'keterangan_internal' => $l->keterangan_internal,
                'petugas' => $l->user?->name ?? '-',
                'waktu' => $l->waktu?->format('d/m/Y H:i'),
            ]),
            'berkas' => $daftarDokumen->whereNotIn('kategori', ['dokumentasi', 'asesmen'])->values()->all(),
            'berkas_asesmen' => $daftarDokumen->where('kategori', 'asesmen')->values()->all(),
            'dokumentasi' => $daftarDokumen->where('kategori', 'dokumentasi')->values()->all(),
            'staf_list' => $stafList,
            'penyaluran' => Penyaluran::query()
                ->where('permohonan_id', $permohonan->id)
                ->whereIn('status', ['draft', 'disetujui', 'dicairkan'])
                ->latest('id')
                ->first(['id', 'nomor', 'status']),
            'program_list' => Program::where('aktif', true)->orderBy('kode')->get(['id', 'kode', 'nama', 'sub_bidang']),
            'kegiatan_list' => Kegiatan::where('aktif', true)->orderBy('kode')->get([
                'id', 'program_id', 'kode', 'nama', 'standar_nominal_min', 'standar_nominal_maks', 'keterangan_standar_bantuan',
            ]),
            'asnaf_list' => Asnaf::where('aktif', true)->orderBy('urutan')->get(['id', 'kode', 'nama']),
            'sumber_dana_list' => SumberDana::with('jenisDana:id,kode,nama,wajib_asnaf')
                ->where('aktif', true)
                ->orderBy('id')
                ->get(['id', 'kode', 'nama', 'jenis_dana_id'])
                ->map(fn (SumberDana $s) => [
                    'id' => $s->id,
                    'kode' => $s->kode,
                    'nama' => $s->nama,
                    'jenis_dana_id' => $s->jenis_dana_id,
                    'jenis_dana' => $s->jenisDana?->nama,
                    'wajib_asnaf' => (bool) $s->jenisDana?->wajib_asnaf,
                    'sisa_saldo' => $bisaLihatSaldo ? (int) ($saldoPerSumber->get($s->id)['sisa_saldo'] ?? 0) : null,
                    'saldo_tersedia' => $bisaLihatSaldo ? (int) ($saldoPerSumber->get($s->id)['sisa_saldo'] ?? 0) : null,
                ]),
            'metode_bayar_list' => MetodeBayar::where('aktif', true)
                ->whereIn('kode', MetodeBayar::KODE_PENCAIRAN)
                ->orderBy('id')
                ->get(['id', 'kode', 'nama', 'butuh_rekening']),
            'rekening_list' => RekeningBank::where('aktif', true)->orderBy('bank')->get(['id', 'bank', 'no_rekening', 'atas_nama']),
            'jenis_dokumen_list' => JenisDokumen::where('aktif', true)->orderBy('id')->get(['id', 'nama']),
            'bisa_lihat_saldo_dana' => $bisaLihatSaldo,
            'peran_user' => $user->getRoleNames()->all(),
            'bisa_rollback' => $permohonan->bolehRollbackOleh($user),
            'bisa_ubah_detail' => $permohonan->bolehUbahDetailOleh($user),
            'opsi_rollback' => $permohonan->opsiRollback(),
            'catatan_rollback_terakhir' => $catatanRollbackTerakhir,
            'pengeluaran_kas' => $pengeluaranAktif ? [
                'id' => $pengeluaranAktif->id,
                'nomor' => $pengeluaranAktif->nomor,
                'tanggal' => $pengeluaranAktif->tanggal?->format('d/m/Y'),
                'status' => $pengeluaranAktif->status,
                'jumlah' => (int) $pengeluaranAktif->jumlah,
                'penerima' => $pengeluaranAktif->penerima,
                'metode_bayar' => $pengeluaranAktif->metodeBayar?->nama ?? 'Tunai',
                'pembuat' => $pengeluaranAktif->pembuat?->name ?? '-',
                'disetujui_oleh' => $pengeluaranAktif->disetujuiOleh?->name,
                'disetujui_at' => $pengeluaranAktif->disetujui_at?->timezone('Asia/Jakarta')->format('d/m/Y H:i'),
            ] : null,
            'pengeluaran_kas_list' => $permohonan->pengeluaranKasFinalList->map(fn ($pk) => [
                'id' => $pk->id,
                'nomor' => $pk->nomor,
                'tanggal' => $pk->tanggal?->format('d/m/Y'),
                'status' => $pk->status,
                'jumlah' => (int) $pk->jumlah,
                'penerima' => $pk->penerima,
                'adalah_tambahan' => $pk->permohonan_tambahan_dana_id !== null,
                'urutan_tambahan' => $pk->tambahanDana?->urutan,
                'disetujui_oleh' => $pk->disetujuiOleh?->name,
                'disetujui_at' => $pk->disetujui_at?->timezone('Asia/Jakarta')->format('d/m/Y H:i'),
            ])->values()->all(),
            'total_dana_diserahkan' => $totalDanaDiserahkan,
            'tambahan_dana_list' => $permohonan->tambahanDana->map(fn (PermohonanTambahanDana $td) => [
                'id' => $td->id,
                'urutan' => (int) $td->urutan,
                'nominal_usulan' => (int) $td->nominal_usulan,
                'nominal_disetujui' => $td->nominal_disetujui !== null ? (int) $td->nominal_disetujui : null,
                'alasan' => $td->alasan,
                'status' => $td->status,
                'status_label' => PermohonanTambahanDana::labelStatusUntuk($td->status),
                'diajukan_oleh' => $td->diajukanOleh?->name ?? '-',
                'diajukan_at' => $td->diajukan_at?->timezone('Asia/Jakarta')->format('d/m/Y H:i'),
                'diproses_ketua_oleh' => $td->diprosesKetuaOleh?->name,
                'diproses_ketua_at' => $td->diproses_ketua_at?->timezone('Asia/Jakarta')->format('d/m/Y H:i'),
                'catatan_ketua' => $td->catatan_ketua,
                'dicairkan_at' => $td->dicairkan_at?->timezone('Asia/Jakarta')->format('d/m/Y H:i'),
                'dibatalkan_oleh' => $td->dibatalkanOleh?->name,
                'alasan_batal' => $td->alasan_batal,
                'berkas_pendukung' => $td->berkasPendukung ? [
                    'nama' => $td->berkasPendukung->nama_asli,
                    'url_unduh' => $berkasService->urlBertandaTangan($td->berkasPendukung),
                ] : null,
                'pengeluaran_kas_aktif' => $td->pengeluaranKasAktif ? [
                    'id' => $td->pengeluaranKasAktif->id,
                    'nomor' => $td->pengeluaranKasAktif->nomor,
                    'status' => $td->pengeluaranKasAktif->status,
                    'jumlah' => (int) $td->pengeluaranKasAktif->jumlah,
                ] : null,
            ])->values()->all(),
            'tambahan_dana_aktif_id' => $tambahanAktif?->id,
            'terkunci_adendum_aktif' => $terkunciAdendumAktif,
            'bisa_ajukan_tambahan_dana' => $bisaAjukanTambahanDana,
            'bisa_proses_tambahan_ketua' => $bisaProsesTambahanKetua,
            'bisa_batal_tambahan_dana' => $bisaBatalTambahanDana,
            'pengembalian_sisa' => $pengembalianFinal ? [
                'id' => $pengembalianFinal->id,
                'nomor' => $pengembalianFinal->nomor,
                'tanggal' => $pengembalianFinal->tanggal?->format('d/m/Y'),
                'jumlah' => (int) $pengembalianFinal->jumlah,
                'penyetor' => $pengembalianFinal->penyetor,
                'keterangan' => $pengembalianFinal->keterangan,
                'diterima_oleh' => $pengembalianFinal->diterimaOleh?->name ?? '-',
                'diterima_at' => $pengembalianFinal->diterima_at?->timezone('Asia/Jakarta')->format('d/m/Y H:i'),
                'url_tanda_terima' => route('pkp.keuangan.pengeluaran.pengembalian-sisa.tanda-terima', $pengembalianFinal->id),
            ] : null,
            'terkunci_pengeluaran_kas' => $terkunciPengeluaranKas,
            'bisa_lihat_keuangan' => $aksesKeuangan->bolehLihat($user),
            'bisa_kelola_keuangan' => $aksesKeuangan->bolehKelola($user),
        ]);
    }

    public function edit(
        Request $request,
        Permohonan $permohonan,
        BerkasPrivatService $berkasService,
        SaldoDanaService $saldoService,
    ): Response|RedirectResponse {
        $user = $request->user();

        if ($permohonan->status_kode === 'ditolak') {
            if (! $user->hasAnyRole(UbahDetailPermohonan::PERAN_IZIN)) {
                abort(403, 'Anda tidak berwenang mengubah detail permohonan.');
            }

            return to_route('distribusi.permohonan.show', $permohonan)
                ->with('error', 'Permohonan berstatus Tidak Disetujui tidak dapat diubah.');
        }

        if (! $permohonan->bolehUbahDetailOleh($user)) {
            $pesan = $permohonan->status_kode === 'revisi_pelayanan'
                ? 'Hanya Pelayanan Mustahik atau Admin yang dapat mengedit permohonan revisi.'
                : 'Hanya Pelayanan Mustahik, Staf Pendistribusian, Staf Pendayagunaan, atau Admin yang dapat mengubah detail permohonan.';
            abort(403, $pesan);
        }

        $permohonan->load([
            'mustahik.desa:id,nama',
            'mustahik.kecamatan:id,nama',
            'penerimaManfaat.mustahik',
            'penerimaManfaat.desa:id,nama',
            'penerimaManfaat.kecamatan:id,nama',
            'berkas.berkasPrivat',
            'disposisi',
        ]);

        $disposisiAktif = $permohonan->disposisi->where('status', 'aktif')->last();
        $catatanRollback = $disposisiAktif && str_starts_with((string) $disposisiAktif->instruksi, 'Rollback dari ')
            ? $disposisiAktif->instruksi
            : null;

        $daftarPm = $permohonan->penerimaManfaat->map(fn ($pm) => [
            'mustahik_id' => $pm->mustahik_id ? (string) $pm->mustahik_id : '',
            'jenis' => $pm->jenis ?? $pm->mustahik?->jenis ?? 'perorangan',
            'nama' => $pm->nama,
            'nik_masked' => $pm->nik_masked,
            'telepon' => $pm->mustahik?->telepon ?? '',
            'alamat' => $pm->alamat ?? '',
            'alamat_domisili' => $pm->alamat_domisili ?? $pm->mustahik?->alamat_domisili ?? '',
            'alamat_usaha' => $pm->alamat_usaha ?? $pm->mustahik?->alamat_usaha ?? '',
            'desa_id' => $pm->desa_id ? (string) $pm->desa_id : '',
            'desa_nama' => $pm->desa?->nama,
            'kecamatan_id' => $pm->kecamatan_id ? (string) $pm->kecamatan_id : '',
            'kecamatan_nama' => $pm->kecamatan?->nama,
            'penanggung_jawab' => $pm->mustahik?->penanggung_jawab ?? '',
            'jenis_kelamin_pj' => $pm->mustahik?->jenis_kelamin_pj ?? '',
            'alamat_pj' => $pm->mustahik?->alamat_pj ?? '',
            'kecamatan_pj_id' => $pm->mustahik?->kecamatan_pj_id ? (string) $pm->mustahik->kecamatan_pj_id : '',
            'desa_pj_id' => $pm->mustahik?->desa_pj_id ? (string) $pm->mustahik->desa_pj_id : '',
        ])->values()->all();

        if ($daftarPm === [] && $permohonan->mustahik) {
            $m = $permohonan->mustahik;
            $daftarPm = [[
                'mustahik_id' => (string) $m->id,
                'jenis' => $m->jenis ?? 'perorangan',
                'nama' => $m->nama,
                'nik_masked' => $m->nik_masked,
                'telepon' => $m->telepon ?? '',
                'alamat' => $m->alamat ?? '',
                'alamat_domisili' => $m->alamat_domisili ?? '',
                'alamat_usaha' => $m->alamat_usaha ?? '',
                'desa_id' => $m->desa_id ? (string) $m->desa_id : '',
                'desa_nama' => $m->desa?->nama,
                'kecamatan_id' => $m->kecamatan_id ? (string) $m->kecamatan_id : '',
                'kecamatan_nama' => $m->kecamatan?->nama,
                'penanggung_jawab' => $m->penanggung_jawab ?? '',
                'jenis_kelamin_pj' => $m->jenis_kelamin_pj ?? '',
                'alamat_pj' => $m->alamat_pj ?? '',
                'kecamatan_pj_id' => $m->kecamatan_pj_id ? (string) $m->kecamatan_pj_id : '',
                'desa_pj_id' => $m->desa_pj_id ? (string) $m->desa_pj_id : '',
            ]];
        }

        $bisaLihatSaldo = $request->user()?->hasAnyRole(RkatBidangAction::PERAN_LIHAT) ?? false;
        $modeUbahDetail = $permohonan->status_kode !== 'revisi_pelayanan';

        return Inertia::render('distribusi/permohonan/edit', [
            'no_agenda_berikutnya' => $permohonan->nomor,
            'bisa_lihat_saldo_dana' => $bisaLihatSaldo,
            ...$this->dataFormPermohonan($saldoService, $bisaLihatSaldo),
            'permohonan_edit' => [
                'id' => $permohonan->id,
                'nomor' => $permohonan->nomor,
                'kode_tracking' => $permohonan->kode_tracking,
                'mode_ubah_detail' => $modeUbahDetail,
                'status_kode' => $permohonan->status_kode,
                'status_label' => Permohonan::labelStatusUntuk($permohonan->status_kode),
                'nominal_disetujui' => $permohonan->nominal_disetujui,
                'nominal_realisasi' => $permohonan->nominal_realisasi,
                'terkunci_ba_final' => $modeUbahDetail ? $permohonan->terkunciBeritaAcaraFinal() : false,
                'multi_item_penyaluran' => $modeUbahDetail ? $permohonan->punyaPenyaluranMultiItem() : false,
                'tanggal' => $permohonan->tanggal?->format('Y-m-d') ?? now()->toDateString(),
                'tanggal_permohonan' => $permohonan->tanggal_permohonan?->format('Y-m-d') ?? '',
                'jenis_pemohon' => $permohonan->jenis_pemohon ?? 'perorangan',
                'pemohon_id' => $permohonan->pemohon_id ? (string) $permohonan->pemohon_id : '',
                'pemohon_user_id' => $permohonan->pemohon_user_id ? (string) $permohonan->pemohon_user_id : '',
                'pemohon_sama_mustahik' => (bool) $permohonan->pemohon_sama_mustahik,
                'pemohon_nama' => $permohonan->pemohon_nama ?? '',
                'pemohon_telepon' => $permohonan->pemohon_telepon ?? '',
                'pemohon_hubungan' => $permohonan->pemohon_hubungan ?? '',
                'pemohon_alamat' => $permohonan->pemohon_alamat ?? '',
                'pemohon_kecamatan_id' => $permohonan->pemohon_kecamatan_id ? (string) $permohonan->pemohon_kecamatan_id : '',
                'pemohon_desa_id' => $permohonan->pemohon_desa_id ? (string) $permohonan->pemohon_desa_id : '',
                'rekomendasi' => $permohonan->rekomendasi ?? '',
                'program_id' => $permohonan->program_id ? (string) $permohonan->program_id : '',
                'kegiatan_id' => $permohonan->kegiatan_id ? (string) $permohonan->kegiatan_id : '',
                'sumber_dana_id' => $permohonan->sumber_dana_id ? (string) $permohonan->sumber_dana_id : '',
                'via_upz' => (bool) $permohonan->via_upz,
                'asnaf_id' => $permohonan->asnaf_id ? (string) $permohonan->asnaf_id : '',
                'perihal' => $permohonan->perihal ?? '',
                'nominal_diajukan' => (int) ($permohonan->nominal_diajukan ?? 0),
                'jumlah_pm' => (int) ($permohonan->jumlah_pm ?? 1),
                'uraian' => $permohonan->uraian ?? '',
                'mata_pencaharian' => $permohonan->mata_pencaharian ?? '',
                'mata_pencaharian_lainnya' => $permohonan->mata_pencaharian_lainnya ?? '',
                'penerima_manfaat_list' => $daftarPm,
                'berkas_lama' => $permohonan->berkas->map(fn ($dok) => [
                    'id' => $dok->id,
                    'nama_file' => $dok->berkasPrivat?->nama_asli ?? 'Berkas',
                    'url_unduh' => $dok->berkasPrivat ? $berkasService->urlBertandaTangan($dok->berkasPrivat) : null,
                ])->values()->all(),
                'catatan_rollback_terakhir' => $catatanRollback,
            ],
        ]);
    }

    public function perbarui(
        Request $request,
        Permohonan $permohonan,
        PerbaruiPermohonan $revisiAction,
        UbahDetailPermohonan $ubahDetailAction,
    ): RedirectResponse {
        $payload = $request->all();
        unset($payload['no_agenda'], $payload['jumlah_pm']);

        if ($permohonan->status_kode === 'revisi_pelayanan') {
            $hasil = $revisiAction->jalankan([
                ...$payload,
                'permohonan_id' => $permohonan->id,
            ]);

            $pesan = $hasil->status_kode === 'diajukan'
                ? "Perbaikan permohonan {$hasil->nomor} berhasil disimpan dan diajukan ulang ke Kepala Bagian."
                : "Perubahan draft revisi permohonan {$hasil->nomor} berhasil disimpan.";

            return to_route('distribusi.permohonan.show', $hasil)->with('sukses', $pesan);
        }

        $hasil = $ubahDetailAction->jalankan([
            ...$payload,
            'permohonan_id' => $permohonan->id,
        ]);

        return to_route('distribusi.permohonan.show', $hasil)
            ->with('sukses', "Detail permohonan {$hasil->nomor} berhasil diperbarui.");
    }

    public function prosesLangkah(Request $request, Permohonan $permohonan, ProsesLangkahPermohonan $action): RedirectResponse
    {
        $action->jalankan([
            ...$request->all(),
            'permohonan_id' => $permohonan->id,
        ]);

        return back()->with('sukses', 'Langkah disposisi permohonan berhasil diproses.');
    }

    public function rollback(Request $request, Permohonan $permohonan, RollbackPermohonan $action): RedirectResponse
    {
        $hasil = $action->jalankan([
            ...$request->all(),
            'permohonan_id' => $permohonan->id,
        ]);

        return back()->with('sukses', 'Permohonan berhasil dikembalikan ke tahap '.Permohonan::labelStatusUntuk($hasil->status_kode).'.');
    }

    public function tolak(Request $request, Permohonan $permohonan, TolakPermohonan $action): RedirectResponse
    {
        $action->jalankan([
            'permohonan_id' => $permohonan->id,
            'alasan_tolak' => $request->input('alasan_tolak'),
        ]);

        return back()->with('sukses', 'Permohonan telah ditetapkan tidak disetujui dan dicatat ke riwayat.');
    }

    public function ajukanTambahanDana(Request $request, Permohonan $permohonan, AjukanTambahanDana $action): RedirectResponse
    {
        $tambahan = $action->jalankan([
            ...$request->all(),
            'permohonan_id' => $permohonan->id,
        ]);

        return back()->with('sukses', "Pengajuan tambahan dana (Adendum ke-{$tambahan->urutan}) berhasil dikirim ke Ketua untuk persetujuan.");
    }

    public function prosesTambahanDanaKetua(
        Request $request,
        Permohonan $permohonan,
        PermohonanTambahanDana $tambahanDana,
        ProsesTambahanDanaKetua $action,
    ): RedirectResponse {
        abort_if((int) $tambahanDana->permohonan_id !== (int) $permohonan->id, 404);

        $hasil = $action->jalankan([
            ...$request->all(),
            'tambahan_dana_id' => $tambahanDana->id,
        ]);

        $pesan = $hasil->status === PermohonanTambahanDana::STATUS_MENUNGGU_KEUANGAN
            ? "Tambahan dana Adendum ke-{$hasil->urutan} disetujui dan diteruskan ke Bagian Keuangan."
            : "Tambahan dana Adendum ke-{$hasil->urutan} ditetapkan tidak disetujui.";

        return back()->with('sukses', $pesan);
    }

    public function batalkanTambahanDana(
        Request $request,
        Permohonan $permohonan,
        PermohonanTambahanDana $tambahanDana,
        BatalkanTambahanDana $action,
    ): RedirectResponse {
        abort_if((int) $tambahanDana->permohonan_id !== (int) $permohonan->id, 404);

        $action->jalankan([
            'tambahan_dana_id' => $tambahanDana->id,
            'alasan_batal' => $request->input('alasan_batal'),
        ]);

        return back()->with('sukses', 'Pengajuan tambahan dana berhasil dibatalkan.');
    }

    public function lembarDisposisiPdf(Permohonan $permohonan, DokumenPdfService $pdfService): HttpResponse
    {
        $permohonan->load([
            'mustahik.desa',
            'mustahik.kecamatan',
            'penerimaManfaat.desa',
            'penerimaManfaat.kecamatan',
            'program:id,nama',
            'kegiatan:id,nama',
            'sumberDana:id,kode,nama,jenis_dana_id',
            'sumberDana.jenisDana:id,kode,nama',
            'jenisDana:id,kode,nama',
            'asnaf:id,kode,nama',
            'disposisi.dariUser:id,name',
            'disposisi.keUser:id,name',
        ]);

        $namaBerkas = str_replace('/', '-', $permohonan->nomor).'-disposisi.pdf';

        return $pdfService->stream('pdf.lembar-disposisi', $namaBerkas, [
            'judul' => 'LEMBAR REGISTRASI PERMOHONAN BANTUAN',
            'permohonan' => $permohonan,
            'disposisi' => $permohonan->disposisi,
            'tampilkan_kop' => false,
        ], [
            'kertas' => 'a4',
            'orientasi' => 'portrait',
            'tipografi' => 'serif',
        ]);
    }

    public function tandaTerimaPdf(
        Request $request,
        Permohonan $permohonan,
        DokumenPdfService $pdfService,
        IdentitasPribadiService $identitas,
    ): HttpResponse {
        $permohonan->load([
            'mustahik.desa',
            'mustahik.kecamatan',
            'penerimaManfaat.desa',
            'penerimaManfaat.kecamatan',
            'program:id,nama',
            'kegiatan:id,nama',
            'sumberDana:id,nama',
            'jenisDana:id,nama',
            'asnaf:id,kode,nama',
            'pembuat:id,name',
        ]);

        $namaBerkas = str_replace('/', '-', $permohonan->nomor).'-tanda-terima.pdf';
        $urlTracking = route('publik.lacak-permohonan', ['kode_tracking' => $permohonan->kode_tracking]);
        $teleponAcuan = $permohonan->teleponPemohonEfektif() ?? $permohonan->mustahik?->telepon;
        $empatDigit = $teleponAcuan ? $identitas->empatDigitAkhirTelepon($teleponAcuan) : null;
        $teleponHint = $empatDigit ? "****{$empatDigit}" : '4 digit akhir telepon terdaftar';

        $opsi = [
            'kertas' => 'a5',
            'orientasi' => 'portrait',
            'tipografi' => 'sans',
            'qr_payload' => $urlTracking,
            'qr_label' => 'Pindai QR untuk melacak progres permohonan bantuan secara publik',
        ];

        $data = [
            'judul' => 'TANDA TERIMA PERMOHONAN BANTUAN',
            'permohonan' => $permohonan,
            'url_tracking' => $urlTracking,
            'telepon_hint' => $teleponHint,
            'qr_payload' => $urlTracking,
            'qr_label' => $opsi['qr_label'],
        ];

        if ($request->boolean('unduh')) {
            return $pdfService->unduh('pdf.tanda-terima-permohonan', $namaBerkas, $data, $opsi);
        }

        return $pdfService->stream('pdf.tanda-terima-permohonan', $namaBerkas, $data, $opsi);
    }
}
