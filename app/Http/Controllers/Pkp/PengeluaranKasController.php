<?php

namespace App\Http\Controllers\Pkp;

use App\Actions\Keuangan\AjukanPengeluaranKas;
use App\Actions\Keuangan\BatalkanPengeluaranKas;
use App\Actions\Keuangan\BatalkanPengembalianSisaDana;
use App\Actions\Keuangan\CatatPengembalianSisaDana;
use App\Actions\Keuangan\CetakKwitansiPengeluaran;
use App\Actions\Keuangan\FinalkanPengeluaranPenyaluran;
use App\Actions\Keuangan\SetujuiPengeluaranKas;
use App\Actions\Keuangan\SimpanPengeluaranKas;
use App\Http\Controllers\Controller;
use App\Models\Aset;
use App\Models\Coa;
use App\Models\DanaKelompok;
use App\Models\KeuanganPengaturan;
use App\Models\MetodeBayar;
use App\Models\PengeluaranKas;
use App\Models\PengembalianSisaDana;
use App\Models\Permohonan;
use App\Models\PermohonanTambahanDana;
use App\Models\PosAnggaran;
use App\Models\RekeningBank;
use App\Models\SumberDana;
use App\Services\Keuangan\AksesKeuanganService;
use App\Services\Pdf\DokumenPdfService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\Response as HttpResponse;

class PengeluaranKasController extends Controller
{
    public function index(Request $request, AksesKeuanganService $akses): Response
    {
        $user = $request->user();
        $akses->pastikanBolehLihat($user);

        $status = $request->string('status')->toString();
        $jenis = $request->string('jenis')->toString();
        $tanggalAwal = $request->string('tanggal_awal')->toString();
        $tanggalAkhir = $request->string('tanggal_akhir')->toString();
        $cari = trim($request->string('cari')->toString());
        $tabInput = $request->string('tab')->toString();
        $tab = in_array($tabInput, ['pengeluaran', 'pengembalian'], true) ? $tabInput : 'pengeluaran';

        $daftar = PengeluaranKas::query()
            ->with([
                'danaKelompok:id,kode,nama',
                'metodeBayar:id,nama',
                'coaKas:id,kode,nama',
                'coaLawan:id,kode,nama',
                'posAnggaran:id,kode,nama',
                'permohonan:id,nomor,status_kode',
                'tambahanDana:id,urutan',
                'pembuat:id,name',
                'disetujuiOleh:id,name',
            ])
            ->when($status !== '' && $status !== 'semua', fn ($q) => $q->where('status', $status))
            ->when($jenis !== '' && $jenis !== 'semua', fn ($q) => $q->where('jenis', $jenis))
            ->when($tanggalAwal !== '', fn ($q) => $q->whereDate('tanggal', '>=', $tanggalAwal))
            ->when($tanggalAkhir !== '', fn ($q) => $q->whereDate('tanggal', '<=', $tanggalAkhir))
            ->when($cari !== '', function ($q) use ($cari): void {
                $q->where(function ($sub) use ($cari): void {
                    $sub->where('nomor', 'ilike', "%{$cari}%")
                        ->orWhere('penerima', 'ilike', "%{$cari}%")
                        ->orWhere('uraian', 'ilike', "%{$cari}%")
                        ->orWhereHas('permohonan', fn ($p) => $p->where('nomor', 'ilike', "%{$cari}%"));
                });
            })
            ->orderByDesc('tanggal')
            ->orderByDesc('id')
            ->limit(300)
            ->get()
            ->map(fn (PengeluaranKas $p) => $this->ringkasanBaris($p))
            ->values()
            ->all();

        $ringkasanDb = PengeluaranKas::query()
            ->selectRaw("COUNT(*) FILTER (WHERE status = 'draft') AS total_draft")
            ->selectRaw("COUNT(*) FILTER (WHERE status = 'menunggu_persetujuan') AS total_menunggu")
            ->selectRaw("COUNT(*) FILTER (WHERE status = 'final') AS total_final")
            ->selectRaw("COALESCE(SUM(jumlah) FILTER (WHERE status = 'final' AND jenis <> 'mutasi_kas_bank'), 0)::bigint AS nominal_final")
            ->first();

        $antreanTahap6 = Permohonan::query()
            ->with([
                'mustahik:id,nama',
                'program:id,nama',
                'sumberDana:id,nama',
                'petugasLapangan:id,name',
                'pengeluaranKasAwalAktif:id,permohonan_id,nomor,status',
            ])
            ->where('status_kode', 'proses_staf')
            ->orderBy('tanggal')
            ->orderBy('id')
            ->get()
            ->map(fn (Permohonan $p) => [
                'id' => $p->id,
                'tambahan_dana_id' => null,
                'adalah_tambahan' => false,
                'urutan_tambahan' => null,
                'alasan_tambahan' => null,
                'nomor' => $p->nomor,
                'tanggal' => $p->tanggal?->format('d/m/Y') ?? '-',
                'mustahik' => $p->mustahik?->nama ?? '-',
                'pemohon_nama' => $p->namaPemohonEfektif(),
                'program' => $p->program?->nama ?? '-',
                'sumber_dana' => $p->sumberDana?->nama ?? '-',
                'nominal_disetujui' => (int) ($p->nominalDisetujuiAwalEfektif() ?? 0),
                'petugas_lapangan' => $p->petugasLapangan?->name,
                'pengeluaran_kas_aktif' => $p->pengeluaranKasAwalAktif ? [
                    'id' => $p->pengeluaranKasAwalAktif->id,
                    'nomor' => $p->pengeluaranKasAwalAktif->nomor,
                    'status' => $p->pengeluaranKasAwalAktif->status,
                ] : null,
            ]);

        $antreanTambahan = PermohonanTambahanDana::query()
            ->with([
                'permohonan.mustahik:id,nama',
                'permohonan.program:id,nama',
                'permohonan.sumberDana:id,nama',
                'permohonan.petugasLapangan:id,name',
                'diajukanOleh:id,name',
                'pengeluaranKasAktif:id,permohonan_id,permohonan_tambahan_dana_id,nomor,status',
            ])
            ->where('status', PermohonanTambahanDana::STATUS_MENUNGGU_KEUANGAN)
            ->whereHas('permohonan', fn ($q) => $q->where('status_kode', 'dana_tersedia'))
            ->orderBy('diproses_ketua_at')
            ->orderBy('id')
            ->get()
            ->map(fn (PermohonanTambahanDana $td) => [
                'id' => $td->permohonan->id,
                'tambahan_dana_id' => $td->id,
                'adalah_tambahan' => true,
                'urutan_tambahan' => (int) $td->urutan,
                'alasan_tambahan' => $td->alasan,
                'nomor' => $td->permohonan->nomor,
                'tanggal' => $td->diproses_ketua_at?->timezone('Asia/Jakarta')->format('d/m/Y') ?? ($td->permohonan->tanggal?->format('d/m/Y') ?? '-'),
                'mustahik' => $td->permohonan->mustahik?->nama ?? '-',
                'pemohon_nama' => $td->permohonan->namaPemohonEfektif(),
                'program' => $td->permohonan->program?->nama ?? '-',
                'sumber_dana' => $td->permohonan->sumberDana?->nama ?? '-',
                'nominal_disetujui' => $td->nominalEfektif(),
                'petugas_lapangan' => $td->permohonan->petugasLapangan?->name ?? $td->diajukanOleh?->name,
                'pengeluaran_kas_aktif' => $td->pengeluaranKasAktif ? [
                    'id' => $td->pengeluaranKasAktif->id,
                    'nomor' => $td->pengeluaranKasAktif->nomor,
                    'status' => $td->pengeluaranKasAktif->status,
                ] : null,
            ]);

        $antreanPermohonan = $antreanTahap6->concat($antreanTambahan)->values()->all();

        $antreanPengembalian = Permohonan::query()
            ->with([
                'mustahik:id,nama',
                'program:id,nama',
                'sumberDana:id,nama',
                'petugasLapangan:id,name',
                'pengeluaranKasFinalList:id,permohonan_id,jumlah',
            ])
            ->whereIn('status_kode', ['dicairkan', 'diterima_mustahik'])
            ->where('sisa_dana_nominal', '>', 0)
            ->where('sisa_dana_status', 'menunggu_pengembalian')
            ->orderBy('tanggal_realisasi')
            ->orderBy('id')
            ->get()
            ->map(fn (Permohonan $p) => [
                'permohonan_id' => $p->id,
                'nomor' => $p->nomor,
                'tanggal_realisasi' => $p->tanggal_realisasi?->format('d/m/Y') ?? '-',
                'mustahik' => $p->mustahik?->nama ?? '-',
                'program' => $p->program?->nama ?? '-',
                'sumber_dana' => $p->sumberDana?->nama ?? '-',
                'total_diserahkan' => (int) $p->pengeluaranKasFinalList->sum('jumlah'),
                'nominal_realisasi' => (int) ($p->nominal_realisasi ?? 0),
                'sisa_dana_nominal' => (int) $p->sisa_dana_nominal,
                'penyetor_default' => $p->petugasLapangan?->name
                    ?: ($p->penerima_bantuan_nama ?: ($p->mustahik?->nama ?? 'Bidang Pendistribusian')),
            ])
            ->values()
            ->all();

        $pengembalianList = PengembalianSisaDana::query()
            ->with([
                'permohonan:id,nomor,mustahik_id',
                'permohonan.mustahik:id,nama',
                'danaKelompok:id,nama',
                'sumberDana:id,nama',
                'metodeBayar:id,nama',
                'diterimaOleh:id,name',
                'dibatalkanOleh:id,name',
                'berkasBukti:id,uuid,nama_asli',
            ])
            ->orderByDesc('tanggal')
            ->orderByDesc('id')
            ->limit(300)
            ->get()
            ->map(fn (PengembalianSisaDana $pg) => [
                'id' => $pg->id,
                'nomor' => $pg->nomor,
                'tanggal' => $pg->tanggal?->toDateString(),
                'tanggal_label' => $pg->tanggal?->format('d/m/Y') ?? '-',
                'permohonan_id' => $pg->permohonan_id,
                'permohonan_nomor' => $pg->permohonan?->nomor ?? '-',
                'mustahik' => $pg->permohonan?->mustahik?->nama ?? '-',
                'dana_kelompok' => $pg->danaKelompok?->nama ?? '-',
                'sumber_dana' => $pg->sumberDana?->nama,
                'metode_bayar' => $pg->metodeBayar?->nama ?? 'Tunai',
                'penyetor' => $pg->penyetor,
                'keterangan' => $pg->keterangan,
                'catatan' => $pg->catatan,
                'jumlah' => (int) $pg->jumlah,
                'status' => $pg->status,
                'diterima_oleh' => $pg->diterimaOleh?->name ?? '-',
                'diterima_at' => $pg->diterima_at?->timezone('Asia/Jakarta')->format('d/m/Y H:i'),
                'dibatalkan_oleh' => $pg->dibatalkanOleh?->name,
                'alasan_batal' => $pg->alasan_batal,
                'url_tanda_terima' => route('pkp.keuangan.pengeluaran.pengembalian-sisa.tanda-terima', $pg->id),
                'url_bukti' => $pg->berkasBukti ? route('pkp.keuangan.pengeluaran.pengembalian-sisa.bukti', $pg->id) : null,
                'nama_bukti' => $pg->berkasBukti?->nama_asli,
            ])
            ->values()
            ->all();

        $ringkasanPengembalian = PengembalianSisaDana::query()
            ->selectRaw("COUNT(*) FILTER (WHERE status = 'final') AS total_final")
            ->selectRaw("COALESCE(SUM(jumlah) FILTER (WHERE status = 'final'), 0)::bigint AS nominal_final")
            ->first();

        return Inertia::render('pkp/keuangan/pengeluaran/index', [
            'tab' => $tab,
            'pengeluaran_list' => $daftar,
            'antrean_permohonan' => $antreanPermohonan,
            'antrean_pengembalian' => $antreanPengembalian,
            'pengembalian_list' => $pengembalianList,
            'ringkasan' => [
                'total_draft' => (int) ($ringkasanDb->total_draft ?? 0),
                'total_menunggu' => (int) ($ringkasanDb->total_menunggu ?? 0),
                'total_final' => (int) ($ringkasanDb->total_final ?? 0),
                'nominal_final' => (int) ($ringkasanDb->nominal_final ?? 0),
                'total_menunggu_pengembalian' => count($antreanPengembalian),
                'nominal_menunggu_pengembalian' => (int) collect($antreanPengembalian)->sum('sisa_dana_nominal'),
                'total_pengembalian_final' => (int) ($ringkasanPengembalian->total_final ?? 0),
                'nominal_pengembalian_final' => (int) ($ringkasanPengembalian->nominal_final ?? 0),
            ],
            'filter' => [
                'status' => $status,
                'jenis' => $jenis,
                'tanggal_awal' => $tanggalAwal,
                'tanggal_akhir' => $tanggalAkhir,
                'cari' => $cari,
            ],
            'akses' => [
                'boleh_kelola' => $akses->bolehKelola($user),
                'boleh_setujui' => $akses->bolehSetujui($user),
            ],
        ]);
    }

    public function create(Request $request, AksesKeuanganService $akses): Response|RedirectResponse
    {
        $akses->pastikanBolehKelola($request->user());

        $permohonanId = $request->integer('permohonan_id');
        $tambahanId = $request->integer('tambahan_dana_id');
        $permohonanTerpilih = null;
        $tambahanTerpilih = null;

        if ($tambahanId > 0) {
            $tambahanTerpilih = PermohonanTambahanDana::with('permohonan')->find($tambahanId);
            if (! $tambahanTerpilih || ! $tambahanTerpilih->permohonan) {
                return redirect()
                    ->route('pkp.keuangan.pengeluaran.index')
                    ->with('error', 'Pengajuan tambahan dana tidak ditemukan.');
            }

            $permohonanTerpilih = $tambahanTerpilih->permohonan;

            $aktif = $tambahanTerpilih->pengeluaranKasAktif()->first();
            if ($aktif) {
                return redirect()
                    ->route('pkp.keuangan.pengeluaran.show', $aktif->id)
                    ->with('peringatan', "Tambahan dana Adendum ke-{$tambahanTerpilih->urutan} sudah memiliki Pengeluaran Kas aktif.");
            }

            if ($tambahanTerpilih->status !== PermohonanTambahanDana::STATUS_MENUNGGU_KEUANGAN || $permohonanTerpilih->status_kode !== 'dana_tersedia') {
                return redirect()
                    ->route('distribusi.permohonan.show', $permohonanTerpilih->id)
                    ->with('error', "Pengajuan tambahan dana Adendum ke-{$tambahanTerpilih->urutan} tidak berstatus menunggu penyerahan Keuangan.");
            }
        } elseif ($permohonanId > 0) {
            $permohonanTerpilih = Permohonan::find($permohonanId);
            if (! $permohonanTerpilih) {
                return redirect()
                    ->route('pkp.keuangan.pengeluaran.index')
                    ->with('error', 'Permohonan bantuan tidak ditemukan.');
            }

            $aktif = $permohonanTerpilih->pengeluaranKasAwalAktif()->first();
            if ($aktif) {
                return redirect()
                    ->route('pkp.keuangan.pengeluaran.show', $aktif->id)
                    ->with('peringatan', "Permohonan {$permohonanTerpilih->nomor} sudah memiliki Pengeluaran Kas aktif.");
            }

            if ($permohonanTerpilih->status_kode !== 'proses_staf') {
                return redirect()
                    ->route('distribusi.permohonan.show', $permohonanTerpilih->id)
                    ->with('error', "Permohonan {$permohonanTerpilih->nomor} tidak berada pada Tahap 6 (Proses Staff & Keuangan).");
            }
        }

        return Inertia::render('pkp/keuangan/pengeluaran/form', [
            'pengeluaran' => null,
            'permohonan_terpilih_id' => $permohonanTerpilih?->id,
            'tambahan_dana_terpilih_id' => $tambahanTerpilih?->id,
            ...$this->opsiForm($permohonanTerpilih, $tambahanTerpilih),
        ]);
    }

    public function edit(Request $request, PengeluaranKas $pengeluaran, AksesKeuanganService $akses): Response
    {
        $akses->pastikanBolehKelola($request->user());

        abort_if($pengeluaran->status !== PengeluaranKas::STATUS_DRAFT, 422, 'Hanya pengeluaran kas berstatus draft yang dapat diubah.');

        $pengeluaran->loadMissing(['permohonan', 'tambahanDana']);

        return Inertia::render('pkp/keuangan/pengeluaran/form', [
            'pengeluaran' => [
                'id' => $pengeluaran->id,
                'tanggal' => $pengeluaran->tanggal?->toDateString() ?? '',
                'jenis' => $pengeluaran->jenis,
                'permohonan_id' => $pengeluaran->permohonan_id,
                'permohonan_tambahan_dana_id' => $pengeluaran->permohonan_tambahan_dana_id,
                'uraian' => $pengeluaran->uraian,
                'penerima' => $pengeluaran->penerima,
                'dana_kelompok_id' => $pengeluaran->dana_kelompok_id,
                'sumber_dana_id' => $pengeluaran->sumber_dana_id,
                'metode_bayar_id' => $pengeluaran->metode_bayar_id,
                'rekening_id' => $pengeluaran->rekening_id,
                'rekening_tujuan_id' => $pengeluaran->rekening_tujuan_id,
                'coa_kas_id' => $pengeluaran->coa_kas_id,
                'coa_lawan_id' => $pengeluaran->coa_lawan_id,
                'pos_anggaran_id' => $pengeluaran->pos_anggaran_id,
                'aset_id' => $pengeluaran->aset_id,
                'jumlah' => (int) $pengeluaran->jumlah,
                'catatan' => $pengeluaran->catatan ?? '',
            ],
            'permohonan_terpilih_id' => $pengeluaran->permohonan_id,
            'tambahan_dana_terpilih_id' => $pengeluaran->permohonan_tambahan_dana_id,
            ...$this->opsiForm($pengeluaran->permohonan, $pengeluaran->tambahanDana),
        ]);
    }

    public function store(Request $request, SimpanPengeluaranKas $action): RedirectResponse
    {
        $payload = $request->all();
        $payload['langsung_final'] = $request->boolean('langsung_final');

        $pengeluaran = $action->jalankan($payload);

        if ($pengeluaran->status === PengeluaranKas::STATUS_FINAL && $pengeluaran->adalahTambahanDana()) {
            $pesan = "Pengeluaran kas tambahan {$pengeluaran->nomor} berhasil difinalkan dan menambah plafon realisasi permohonan {$pengeluaran->permohonan?->nomor}.";
        } elseif ($pengeluaran->status === PengeluaranKas::STATUS_FINAL && $pengeluaran->adalahPenyaluranBantuan()) {
            $pesan = "Pengeluaran kas {$pengeluaran->nomor} berhasil difinalkan dan permohonan {$pengeluaran->permohonan?->nomor} otomatis berpindah ke Tahap 7 (Realisasi Bantuan).";
        } else {
            $pesan = 'Draft pengeluaran kas berhasil disimpan.';
        }

        return redirect()
            ->route('pkp.keuangan.pengeluaran.show', $pengeluaran->id)
            ->with('sukses', $pesan);
    }

    public function show(Request $request, PengeluaranKas $pengeluaran, AksesKeuanganService $akses): Response
    {
        $user = $request->user();
        $akses->pastikanBolehLihat($user);

        $pengeluaran->load([
            'danaKelompok:id,kode,nama',
            'sumberDana:id,kode,nama',
            'metodeBayar:id,nama',
            'rekening:id,bank,no_rekening,atas_nama',
            'rekeningTujuan:id,bank,no_rekening,atas_nama',
            'coaKas:id,kode,nama',
            'coaLawan:id,kode,nama',
            'posAnggaran:id,kode,nama',
            'aset:id,nomor_aset,nama',
            'permohonan.mustahik:id,nama',
            'permohonan.program:id,nama',
            'tambahanDana:id,urutan,alasan,status',
            'berkasBukti:id,uuid,nama_asli,ukuran',
            'diajukanOleh:id,name',
            'disetujuiOleh:id,name',
            'dibatalkanOleh:id,name',
            'pembuat:id,name',
            'cetakLogs.user:id,name',
        ]);

        $blokirBatalAwalKarenaTambahan = false;
        if ($pengeluaran->permohonan && $pengeluaran->permohonan_tambahan_dana_id === null) {
            $blokirBatalAwalKarenaTambahan = $pengeluaran->permohonan->punyaTambahanDanaAktif()
                || PengeluaranKas::query()
                    ->where('permohonan_id', $pengeluaran->permohonan->id)
                    ->whereNotNull('permohonan_tambahan_dana_id')
                    ->where('status', '!=', PengeluaranKas::STATUS_BATAL)
                    ->exists();
        }

        return Inertia::render('pkp/keuangan/pengeluaran/show', [
            'pengeluaran' => [
                'id' => $pengeluaran->id,
                'uuid' => $pengeluaran->uuid,
                'nomor' => $pengeluaran->nomor,
                'tanggal' => $pengeluaran->tanggal?->toDateString(),
                'tanggal_label' => $pengeluaran->tanggal?->locale('id')->translatedFormat('d F Y'),
                'jenis' => $pengeluaran->jenis,
                'status' => $pengeluaran->status,
                'uraian' => $pengeluaran->uraian,
                'penerima' => $pengeluaran->penerima,
                'dana_kelompok' => $pengeluaran->danaKelompok?->nama ?? '-',
                'sumber_dana' => $pengeluaran->sumberDana?->nama,
                'metode_bayar' => $pengeluaran->metodeBayar?->nama ?? '-',
                'rekening' => $pengeluaran->rekening
                    ? "{$pengeluaran->rekening->bank} - {$pengeluaran->rekening->no_rekening}"
                    : 'Kas Tunai',
                'rekening_tujuan' => $pengeluaran->rekeningTujuan
                    ? "{$pengeluaran->rekeningTujuan->bank} - {$pengeluaran->rekeningTujuan->no_rekening}"
                    : null,
                'coa_kas' => $pengeluaran->coaKas ? "{$pengeluaran->coaKas->kode} - {$pengeluaran->coaKas->nama}" : '-',
                'coa_lawan' => $pengeluaran->coaLawan ? "{$pengeluaran->coaLawan->kode} - {$pengeluaran->coaLawan->nama}" : '-',
                'pos_anggaran' => $pengeluaran->posAnggaran ? "{$pengeluaran->posAnggaran->kode} - {$pengeluaran->posAnggaran->nama}" : null,
                'aset' => $pengeluaran->aset ? "{$pengeluaran->aset->nomor_aset} - {$pengeluaran->aset->nama}" : null,
                'permohonan' => $pengeluaran->permohonan ? [
                    'id' => $pengeluaran->permohonan->id,
                    'nomor' => $pengeluaran->permohonan->nomor,
                    'status_kode' => $pengeluaran->permohonan->status_kode,
                    'status_label' => Permohonan::labelStatusUntuk($pengeluaran->permohonan->status_kode),
                    'mustahik' => $pengeluaran->permohonan->mustahik?->nama ?? '-',
                    'program' => $pengeluaran->permohonan->program?->nama ?? '-',
                    'adalah_dicairkan' => $pengeluaran->permohonan->adalahDicairkan(),
                ] : null,
                'tambahan_dana' => $pengeluaran->tambahanDana ? [
                    'id' => $pengeluaran->tambahanDana->id,
                    'urutan' => (int) $pengeluaran->tambahanDana->urutan,
                    'alasan' => $pengeluaran->tambahanDana->alasan,
                    'status' => $pengeluaran->tambahanDana->status,
                ] : null,
                'jumlah' => (int) $pengeluaran->jumlah,
                'catatan' => $pengeluaran->catatan,
                'berkas_bukti' => $pengeluaran->berkasBukti ? [
                    'nama' => $pengeluaran->berkasBukti->nama_asli,
                    'url' => route('pkp.keuangan.pengeluaran.bukti', $pengeluaran->id),
                ] : null,
                'pembuat' => $pengeluaran->pembuat?->name ?? '-',
                'diajukan_oleh' => $pengeluaran->diajukanOleh?->name,
                'diajukan_at' => $pengeluaran->diajukan_at?->timezone('Asia/Jakarta')->format('d/m/Y H:i'),
                'disetujui_oleh' => $pengeluaran->disetujuiOleh?->name,
                'disetujui_at' => $pengeluaran->disetujui_at?->timezone('Asia/Jakarta')->format('d/m/Y H:i'),
                'dibatalkan_oleh' => $pengeluaran->dibatalkanOleh?->name,
                'dibatalkan_at' => $pengeluaran->dibatalkan_at?->timezone('Asia/Jakarta')->format('d/m/Y H:i'),
                'alasan_batal' => $pengeluaran->alasan_batal,
                'cetak_logs' => $pengeluaran->cetakLogs->map(fn ($l) => [
                    'cetak_ke' => (int) $l->cetak_ke,
                    'pengguna' => $l->user?->name ?? '-',
                    'waktu' => $l->waktu?->timezone('Asia/Jakarta')->format('d/m/Y H:i'),
                ])->values()->all(),
            ],
            'akses' => [
                'boleh_kelola' => $akses->bolehKelola($user),
                'boleh_finalkan_penyaluran' => $pengeluaran->adalahPenyaluranBantuan()
                    && in_array($pengeluaran->status, [PengeluaranKas::STATUS_DRAFT, PengeluaranKas::STATUS_MENUNGGU_PERSETUJUAN], true)
                    && $akses->bolehKelola($user),
                'boleh_setujui' => ! $pengeluaran->adalahPenyaluranBantuan()
                    && $akses->bolehSetujui($user, $pengeluaran->created_by)
                    && ($pengeluaran->diajukan_oleh === null || (int) $pengeluaran->diajukan_oleh !== (int) $user->id),
                'boleh_batal' => ! ($pengeluaran->permohonan?->adalahDicairkan() ?? false)
                    && ! $blokirBatalAwalKarenaTambahan
                    && ($pengeluaran->status === PengeluaranKas::STATUS_FINAL
                        ? $akses->bolehSetujui($user)
                        : $akses->bolehKelola($user)),
            ],
        ]);
    }

    public function ajukan(PengeluaranKas $pengeluaran, AjukanPengeluaranKas $action): RedirectResponse
    {
        $action->jalankan(['id' => $pengeluaran->id]);

        return back()->with('sukses', 'Pengeluaran kas telah diajukan untuk persetujuan.');
    }

    public function finalkanPenyaluran(
        Request $request,
        PengeluaranKas $pengeluaran,
        FinalkanPengeluaranPenyaluran $action,
    ): RedirectResponse {
        $hasil = $action->jalankan([
            'id' => $pengeluaran->id,
            'catatan' => $request->input('catatan'),
        ]);

        $pesan = $hasil->adalahTambahanDana()
            ? "Pengeluaran kas tambahan {$hasil->nomor} selesai difinalkan dan menambah plafon realisasi permohonan {$hasil->permohonan?->nomor}."
            : "Pengeluaran kas {$hasil->nomor} selesai difinalkan dan permohonan {$hasil->permohonan?->nomor} otomatis berpindah ke Tahap 7 (Realisasi Bantuan).";

        return back()->with('sukses', $pesan);
    }

    public function simpanPengembalianSisa(Request $request, CatatPengembalianSisaDana $action): RedirectResponse
    {
        $hasil = $action->jalankan($request->all());

        return redirect()
            ->route('pkp.keuangan.pengeluaran.index', ['tab' => 'pengembalian'])
            ->with('sukses', "Pengembalian sisa dana {$hasil->nomor} sebesar Rp ".number_format((int) $hasil->jumlah, 0, ',', '.').' berhasil dicatat ke Kas Tunai.');
    }

    public function batalkanPengembalianSisa(
        Request $request,
        PengembalianSisaDana $pengembalian,
        BatalkanPengembalianSisaDana $action,
    ): RedirectResponse {
        $action->jalankan([
            'id' => $pengembalian->id,
            'alasan_batal' => $request->input('alasan_batal'),
        ]);

        return back()->with('sukses', 'Catatan pengembalian sisa dana telah dibatalkan.');
    }

    public function cetakTandaTerimaPengembalian(
        Request $request,
        PengembalianSisaDana $pengembalian,
        AksesKeuanganService $akses,
        DokumenPdfService $pdf,
    ): HttpResponse {
        $akses->pastikanBolehLihat($request->user());

        $pengembalian->load([
            'permohonan.mustahik:id,nama',
            'danaKelompok:id,nama',
            'sumberDana:id,nama',
            'metodeBayar:id,nama',
            'diterimaOleh:id,name',
        ]);

        $opsi = [
            'kertas' => 'a5',
            'orientasi' => 'landscape',
            'draft' => $pengembalian->status !== PengembalianSisaDana::STATUS_FINAL,
            'qr_payload' => route('distribusi.permohonan.show', $pengembalian->permohonan_id),
            'qr_label' => "Tanda Terima Pengembalian Sisa Dana {$pengembalian->nomor}",
        ];

        $namaBerkas = ($pengembalian->nomor ? str_replace(['/', '\\'], '-', $pengembalian->nomor) : 'pengembalian-sisa').'.pdf';
        $data = [
            'judul' => 'Tanda Terima Pengembalian Sisa Dana',
            'nomor' => $pengembalian->nomor ?? 'DRAFT',
            'pengembalian' => $pengembalian,
        ];

        if ($request->boolean('unduh')) {
            return $pdf->unduh('pdf.tanda-terima-pengembalian-sisa', $namaBerkas, $data, $opsi);
        }

        return $pdf->stream('pdf.tanda-terima-pengembalian-sisa', $namaBerkas, $data, $opsi);
    }

    public function unduhBuktiPengembalian(
        Request $request,
        PengembalianSisaDana $pengembalian,
        AksesKeuanganService $akses,
    ): HttpResponse {
        $akses->pastikanBolehLihat($request->user());

        $berkas = $pengembalian->berkasBukti;
        abort_if(! $berkas || ! Storage::disk($berkas->disk)->exists($berkas->path), 404, 'Berkas bukti pengembalian tidak ditemukan.');

        return Storage::disk($berkas->disk)->download($berkas->path, $berkas->nama_asli);
    }

    public function setujui(Request $request, PengeluaranKas $pengeluaran, SetujuiPengeluaranKas $action): RedirectResponse
    {
        $hasil = $action->jalankan([
            'id' => $pengeluaran->id,
            'catatan' => $request->input('catatan'),
        ]);

        return back()->with('sukses', "Pengeluaran kas {$hasil->nomor} disetujui dan berstatus Final.");
    }

    public function batalkan(Request $request, PengeluaranKas $pengeluaran, BatalkanPengeluaranKas $action): RedirectResponse
    {
        $action->jalankan([
            'id' => $pengeluaran->id,
            'alasan_batal' => $request->input('alasan_batal'),
        ]);

        return back()->with('sukses', 'Pengeluaran kas telah dibatalkan.');
    }

    public function cetakKwitansi(
        Request $request,
        PengeluaranKas $pengeluaran,
        CetakKwitansiPengeluaran $action,
        DokumenPdfService $pdf,
    ): HttpResponse {
        $hasil = $action->jalankan(['id' => $pengeluaran->id]);
        $item = $hasil['pengeluaran'];

        $opsi = [
            'kertas' => 'a5',
            'orientasi' => 'landscape',
            'draft' => $item->status !== PengeluaranKas::STATUS_FINAL,
            'cetak_ulang_ke' => $hasil['cetak_ke'] > 1 ? $hasil['cetak_ke'] : null,
            'qr_payload' => route('publik.verifikasi-pengeluaran', $item->uuid),
            'qr_label' => 'Pindai QR untuk memverifikasi kwitansi pengeluaran BAZNAS Kab. Cianjur',
        ];

        $namaBerkas = ($item->nomor ? str_replace(['/', '\\'], '-', $item->nomor) : 'draft-pengeluaran').'.pdf';
        $data = [
            'judul' => 'Kwitansi Pengeluaran Kas',
            'nomor' => $item->nomor ?? 'DRAFT',
            'nominal' => (int) $item->jumlah,
            'pengeluaran' => $item,
        ];

        if ($request->boolean('unduh')) {
            return $pdf->unduh('pdf.kwitansi-pengeluaran', $namaBerkas, $data, $opsi);
        }

        return $pdf->stream('pdf.kwitansi-pengeluaran', $namaBerkas, $data, $opsi);
    }

    public function unduhBukti(Request $request, PengeluaranKas $pengeluaran, AksesKeuanganService $akses): HttpResponse
    {
        $akses->pastikanBolehLihat($request->user());

        $berkas = $pengeluaran->berkasBukti;
        abort_if(! $berkas || ! Storage::disk($berkas->disk)->exists($berkas->path), 404, 'Berkas bukti tidak ditemukan.');

        return Storage::disk($berkas->disk)->download($berkas->path, $berkas->nama_asli);
    }

    /**
     * @return array<string, mixed>
     */
    private function ringkasanBaris(PengeluaranKas $p): array
    {
        return [
            'id' => $p->id,
            'nomor' => $p->nomor,
            'tanggal' => $p->tanggal?->toDateString(),
            'tanggal_label' => $p->tanggal?->format('d/m/Y'),
            'jenis' => $p->jenis,
            'status' => $p->status,
            'penerima' => $p->penerima,
            'uraian' => $p->uraian,
            'dana_kelompok' => $p->danaKelompok?->nama ?? '-',
            'metode_bayar' => $p->metodeBayar?->nama ?? '-',
            'coa_kas' => $p->coaKas ? "{$p->coaKas->kode} - {$p->coaKas->nama}" : '-',
            'coa_lawan' => $p->coaLawan ? "{$p->coaLawan->kode} - {$p->coaLawan->nama}" : '-',
            'pos_anggaran' => $p->posAnggaran?->kode,
            'permohonan_id' => $p->permohonan_id,
            'permohonan_nomor' => $p->permohonan?->nomor,
            'permohonan_tambahan_dana_id' => $p->permohonan_tambahan_dana_id,
            'urutan_tambahan' => $p->tambahanDana?->urutan,
            'jumlah' => (int) $p->jumlah,
            'pembuat' => $p->pembuat?->name ?? '-',
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function opsiForm(?Permohonan $permohonanTerikat = null, ?PermohonanTambahanDana $tambahanTerikat = null): array
    {
        $pengaturan = KeuanganPengaturan::aktif();
        $coaDetail = Coa::where('aktif', true)->where('bisa_diposting', true)->orderBy('kode')->get(['id', 'kode', 'nama', 'sub_tipe', 'tipe', 'dana_kelompok_id']);
        $coaUangMukaId = ($coaDetail->firstWhere('kode', '1102.03') ?? Coa::where('kode', '1102.03')->first(['id']))?->id;
        $metodeTunaiId = MetodeBayar::where('kode', 'TUNAI')->where('aktif', true)->value('id');

        $daftarAwal = Permohonan::query()
            ->with(['mustahik:id,nama', 'program:id,nama', 'sumberDana:id,nama,dana_kelompok_id', 'petugasLapangan:id,name'])
            ->where(function ($q) use ($permohonanTerikat, $tambahanTerikat): void {
                $q->where(function ($sub): void {
                    $sub->where('status_kode', 'proses_staf')
                        ->whereDoesntHave('pengeluaranKas', fn ($pk) => $pk
                            ->whereNull('permohonan_tambahan_dana_id')
                            ->where('status', '!=', PengeluaranKas::STATUS_BATAL));
                });

                if ($permohonanTerikat && ! $tambahanTerikat) {
                    $q->orWhere('id', $permohonanTerikat->id);
                }
            })
            ->orderBy('tanggal')
            ->orderBy('id')
            ->get()
            ->map(fn (Permohonan $p) => [
                'option_key' => "awal-{$p->id}",
                'id' => $p->id,
                'permohonan_tambahan_dana_id' => null,
                'adalah_tambahan' => false,
                'urutan_tambahan' => null,
                'nomor' => $p->nomor,
                'tanggal' => $p->tanggal?->format('d/m/Y') ?? '-',
                'mustahik' => $p->mustahik?->nama ?? '-',
                'program' => $p->program?->nama ?? '-',
                'sumber_dana_id' => $p->sumber_dana_id,
                'sumber_dana_nama' => $p->sumberDana?->nama ?? '-',
                'dana_kelompok_id' => $p->sumberDana?->dana_kelompok_id,
                'nominal_disetujui' => (int) ($p->nominalDisetujuiAwalEfektif() ?? 0),
                'penerima_default' => $p->petugasLapangan?->name ?: 'Bidang Pendistribusian & Pendayagunaan',
                'uraian_default' => "Penyerahan dana bantuan permohonan {$p->nomor} ({$p->mustahik?->nama}) - {$p->program?->nama}",
            ]);

        $daftarTambahan = PermohonanTambahanDana::query()
            ->with(['permohonan.mustahik:id,nama', 'permohonan.program:id,nama', 'permohonan.sumberDana:id,nama,dana_kelompok_id', 'permohonan.petugasLapangan:id,name', 'diajukanOleh:id,name'])
            ->where(function ($q) use ($tambahanTerikat): void {
                $q->where(function ($sub): void {
                    $sub->where('status', PermohonanTambahanDana::STATUS_MENUNGGU_KEUANGAN)
                        ->whereHas('permohonan', fn ($p) => $p->where('status_kode', 'dana_tersedia'))
                        ->whereDoesntHave('pengeluaranKas', fn ($pk) => $pk->where('status', '!=', PengeluaranKas::STATUS_BATAL));
                });

                if ($tambahanTerikat) {
                    $q->orWhere('id', $tambahanTerikat->id);
                }
            })
            ->orderBy('diproses_ketua_at')
            ->orderBy('id')
            ->get()
            ->map(fn (PermohonanTambahanDana $td) => [
                'option_key' => "tambahan-{$td->id}",
                'id' => $td->permohonan->id,
                'permohonan_tambahan_dana_id' => $td->id,
                'adalah_tambahan' => true,
                'urutan_tambahan' => (int) $td->urutan,
                'nomor' => $td->permohonan->nomor,
                'tanggal' => $td->diproses_ketua_at?->timezone('Asia/Jakarta')->format('d/m/Y') ?? ($td->permohonan->tanggal?->format('d/m/Y') ?? '-'),
                'mustahik' => $td->permohonan->mustahik?->nama ?? '-',
                'program' => $td->permohonan->program?->nama ?? '-',
                'sumber_dana_id' => $td->permohonan->sumber_dana_id,
                'sumber_dana_nama' => $td->permohonan->sumberDana?->nama ?? '-',
                'dana_kelompok_id' => $td->permohonan->sumberDana?->dana_kelompok_id,
                'nominal_disetujui' => $td->nominalEfektif(),
                'penerima_default' => $td->permohonan->petugasLapangan?->name ?: ($td->diajukanOleh?->name ?: 'Bidang Pendistribusian & Pendayagunaan'),
                'uraian_default' => "Penyerahan tambahan dana (Adendum ke-{$td->urutan}) permohonan {$td->permohonan->nomor} ({$td->permohonan->mustahik?->nama}) - {$td->permohonan->program?->nama}",
            ]);

        $daftarPermohonan = $daftarAwal->concat($daftarTambahan)->values()->all();

        return [
            'default_coa_kas_id' => $pengaturan?->coa_kas_tunai_id ?? Coa::where('kode', '1101.01')->value('id'),
            'coa_uang_muka_penyaluran_id' => $coaUangMukaId,
            'default_metode_tunai_id' => $metodeTunaiId,
            'opsi' => [
                'jenis' => PengeluaranKas::JENIS,
                'dana_kelompok' => DanaKelompok::where('aktif', true)->orderBy('id')->get(['id', 'kode', 'nama']),
                'sumber_dana' => SumberDana::where('aktif', true)->orderBy('id')->get(['id', 'kode', 'nama', 'dana_kelompok_id', 'coa_penyaluran_id']),
                'metode_bayar' => MetodeBayar::where('aktif', true)->orderBy('id')->get(['id', 'kode', 'nama', 'butuh_rekening']),
                'rekening' => RekeningBank::where('aktif', true)->orderBy('id')->get(['id', 'bank', 'no_rekening', 'atas_nama', 'coa_id']),
                'coa_kas' => $coaDetail->filter(fn (Coa $c) => in_array($c->sub_tipe, ['kas', 'bank'], true))->values(),
                'coa_detail' => $coaDetail->values(),
                'pos_anggaran_l7' => PosAnggaran::query()
                    ->where('aktif', true)
                    ->where('lampiran', 'L7')
                    ->where('agregasi', 'input_langsung')
                    ->orderBy('urutan')
                    ->orderBy('kode')
                    ->get(['id', 'kode', 'nama']),
                'aset' => Aset::where('status', 'aktif')->orderBy('nomor_aset')->get(['id', 'nomor_aset', 'nama']),
                'permohonan_menunggu' => $daftarPermohonan,
            ],
        ];
    }
}
