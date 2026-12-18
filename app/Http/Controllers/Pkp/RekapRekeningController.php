<?php

namespace App\Http\Controllers\Pkp;

use App\Actions\Keuangan\BatalkanRekeningTransaksi;
use App\Actions\Keuangan\FinalkanRekeningTransaksi;
use App\Actions\Keuangan\SimpanRekeningKeluarBatch;
use App\Actions\Keuangan\SimpanRekeningMasuk;
use App\Actions\Keuangan\SimpanSaldoAwalRekening;
use App\Exports\RekapRekeningExport;
use App\Http\Controllers\Controller;
use App\Models\RekeningBank;
use App\Models\RekeningTransaksi;
use App\Models\RekeningTransaksiBa;
use App\Services\BerkasPrivatService;
use App\Services\Keuangan\AksesKeuanganService;
use App\Services\Keuangan\RekapRekeningService;
use App\Services\Pdf\DokumenPdfService;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\Response as HttpResponse;

class RekapRekeningController extends Controller
{
    public function index(
        Request $request,
        AksesKeuanganService $akses,
        RekapRekeningService $service,
    ): Response {
        $user = $request->user();
        $akses->pastikanBolehLihat($user);

        $sekarang = Carbon::now('Asia/Jakarta');
        $tanggalAwal = (string) ($request->input('tanggal_awal') ?: $sekarang->copy()->startOfMonth()->toDateString());
        $tanggalAkhir = (string) ($request->input('tanggal_akhir') ?: $sekarang->copy()->endOfMonth()->toDateString());
        $rekeningId = $request->filled('rekening_bank_id') ? $request->integer('rekening_bank_id') : null;
        $arah = (string) $request->input('arah', '');
        $status = (string) $request->input('status', '');
        $cari = trim((string) $request->input('cari', ''));

        $ringkasan = $service->ringkasanSaldoPerBank($tanggalAwal, $tanggalAkhir, false);

        $transaksiQuery = RekeningTransaksi::query()
            ->with([
                'rekeningBank:id,bank,no_rekening,atas_nama',
                'alokasiBa.beritaAcara:id,nomor,tanggal,status,total_rupiah',
                'pasanganTransaksi:id,nomor,rekening_bank_id,arah,status',
                'pasanganTransaksi.rekeningBank:id,bank,no_rekening',
                'berkasBukti:id,uuid,nama_asli',
                'pembuat:id,name',
                'difinalkanOleh:id,name',
                'dibatalkanOleh:id,name',
            ])
            ->whereDate('tanggal', '>=', $tanggalAwal)
            ->whereDate('tanggal', '<=', $tanggalAkhir)
            ->when($rekeningId !== null, fn ($q) => $q->where('rekening_bank_id', $rekeningId))
            ->when(in_array($arah, [RekeningTransaksi::ARAH_MASUK, RekeningTransaksi::ARAH_KELUAR], true), fn ($q) => $q->where('arah', $arah))
            ->when(in_array($status, [RekeningTransaksi::STATUS_DRAFT, RekeningTransaksi::STATUS_FINAL, RekeningTransaksi::STATUS_BATAL], true), fn ($q) => $q->where('status', $status))
            ->when($cari !== '', function ($q) use ($cari): void {
                $q->where(function ($sub) use ($cari): void {
                    $sub->where('nomor', 'ilike', "%{$cari}%")
                        ->orWhere('no_referensi', 'ilike', "%{$cari}%")
                        ->orWhere('keterangan', 'ilike', "%{$cari}%");
                });
            })
            ->orderByDesc('tanggal')
            ->orderByDesc('id')
            ->limit(250)
            ->get();

        $daftarTransaksi = $transaksiQuery->map(fn (RekeningTransaksi $trx) => $this->serializeTransaksi($trx))->values()->all();

        $rekeningOpsi = RekeningBank::query()
            ->with(['jenisDana:id,nama', 'saldoAwalRecord'])
            ->where('aktif', true)
            ->orderBy('bank')
            ->orderBy('no_rekening')
            ->get()
            ->map(fn (RekeningBank $r) => [
                'id' => $r->id,
                'bank' => $r->bank,
                'no_rekening' => $r->no_rekening,
                'atas_nama' => $r->atas_nama,
                'jenis_dana' => $r->jenisDana?->nama,
                'tanggal_mulai' => $r->saldoAwalRecord?->tanggal_mulai?->toDateString(),
                'saldo_awal' => $r->saldoAwalRecord ? (int) $r->saldoAwalRecord->saldo_awal : 0,
            ])
            ->values()
            ->all();

        return Inertia::render('pkp/keuangan/rekap-rekening/index', [
            'filter' => [
                'tanggal_awal' => $tanggalAwal,
                'tanggal_akhir' => $tanggalAkhir,
                'rekening_bank_id' => $rekeningId,
                'arah' => $arah,
                'status' => $status,
                'cari' => $cari,
            ],
            'daftar_bank' => $ringkasan['daftar_bank'],
            'grand_total' => $ringkasan['grand_total'],
            'jumlah_draft_menunggu' => $ringkasan['jumlah_draft_menunggu'],
            'jumlah_perlu_penyesuaian_ba' => $ringkasan['jumlah_perlu_penyesuaian_ba'],
            'transaksi' => $daftarTransaksi,
            'ba_tersedia' => $service->daftarBaTersediaUntukSetor(),
            'rekening_opsi' => $rekeningOpsi,
            'kategori_masuk_non_ba' => collect(RekeningTransaksi::KATEGORI_MASUK_NON_BA)->map(fn (string $k) => [
                'kode' => $k,
                'nama' => RekeningTransaksi::LABEL_KATEGORI[$k] ?? $k,
            ])->values()->all(),
            'kategori_keluar' => collect(RekeningTransaksi::KATEGORI_KELUAR)->map(fn (string $k) => [
                'kode' => $k,
                'nama' => RekeningTransaksi::LABEL_KATEGORI[$k] ?? $k,
            ])->values()->all(),
            'hak_akses' => [
                'kelola' => $akses->bolehKelola($user),
                'batal_final' => $akses->bolehSetujui($user),
            ],
        ]);
    }

    public function saldoCutoff(
        Request $request,
        AksesKeuanganService $akses,
        RekapRekeningService $service,
    ): JsonResponse {
        $akses->pastikanBolehLihat($request->user());

        $tanggal = (string) ($request->input('tanggal') ?: Carbon::now('Asia/Jakarta')->toDateString());

        return response()->json($service->saldoSampaiTanggal($tanggal));
    }

    public function bukuMutasi(
        Request $request,
        RekeningBank $rekening,
        AksesKeuanganService $akses,
        RekapRekeningService $service,
    ): Response {
        $user = $request->user();
        $akses->pastikanBolehLihat($user);

        $sekarang = Carbon::now('Asia/Jakarta');
        $tanggalAwal = (string) ($request->input('tanggal_awal') ?: $sekarang->copy()->startOfMonth()->toDateString());
        $tanggalAkhir = (string) ($request->input('tanggal_akhir') ?: $sekarang->copy()->endOfMonth()->toDateString());
        $sertakanDraft = $request->boolean('sertakan_draft');

        $data = $service->bukuMutasiBank($rekening, $tanggalAwal, $tanggalAkhir, $sertakanDraft);

        $rekeningList = RekeningBank::query()
            ->orderBy('bank')
            ->orderBy('no_rekening')
            ->get(['id', 'bank', 'no_rekening', 'atas_nama', 'aktif']);

        return Inertia::render('pkp/keuangan/rekap-rekening/buku-mutasi', [
            ...$data,
            'sertakan_draft' => $sertakanDraft,
            'rekening_list' => $rekeningList,
            'hak_akses' => [
                'kelola' => $akses->bolehKelola($user),
                'batal_final' => $akses->bolehSetujui($user),
            ],
        ]);
    }

    public function simpanSaldoAwal(Request $request, SimpanSaldoAwalRekening $action): RedirectResponse
    {
        $record = $action->jalankan($request->all());

        return back()->with('sukses', "Saldo awal {$record->rekeningBank->bank} ({$record->rekeningBank->no_rekening}) berhasil disimpan.");
    }

    public function simpanMasuk(Request $request, SimpanRekeningMasuk $action): RedirectResponse
    {
        $payload = $request->all();
        $payload['langsung_final'] = $request->boolean('langsung_final');

        $trx = $action->jalankan($payload);

        $pesan = $trx->status === RekeningTransaksi::STATUS_FINAL
            ? "Rekening Masuk {$trx->nomor} berhasil dicatat dan difinalkan."
            : 'Draf Rekening Masuk berhasil disimpan.';

        return back()->with('sukses', $pesan);
    }

    public function simpanKeluar(Request $request, SimpanRekeningKeluarBatch $action): RedirectResponse
    {
        $payload = $request->all();
        $payload['langsung_final'] = $request->boolean('langsung_final');

        $hasil = $action->jalankan($payload);
        $jumlah = collect($hasil['transaksi'])->where('arah', RekeningTransaksi::ARAH_KELUAR)->count();
        $adalahFinal = $hasil['transaksi'][0]->status === RekeningTransaksi::STATUS_FINAL;

        $pesan = $adalahFinal
            ? "{$jumlah} transaksi Rekening Keluar berhasil dicatat dan difinalkan."
            : "{$jumlah} draf transaksi Rekening Keluar berhasil disimpan.";

        $redirect = back()->with('sukses', $pesan);

        if ($hasil['peringatan'] !== []) {
            $redirect->with('peringatan', implode(' ', $hasil['peringatan']));
        }

        return $redirect;
    }

    public function finalkan(RekeningTransaksi $transaksi, FinalkanRekeningTransaksi $action): RedirectResponse
    {
        $hasil = $action->jalankan(['id' => $transaksi->id]);
        $utama = $hasil['transaksi'][0];

        $redirect = back()->with('sukses', "Transaksi {$utama->nomor} berhasil difinalkan dan masuk perhitungan Saldo Akhir.");

        if ($hasil['peringatan'] !== []) {
            $redirect->with('peringatan', implode(' ', $hasil['peringatan']));
        }

        return $redirect;
    }

    public function finalkanMassal(Request $request, FinalkanRekeningTransaksi $action): RedirectResponse
    {
        $hasil = $action->jalankan(['ids' => $request->input('ids', [])]);
        $jumlah = count($hasil['transaksi']);

        $redirect = back()->with('sukses', "{$jumlah} transaksi rekening berhasil difinalkan.");

        if ($hasil['peringatan'] !== []) {
            $redirect->with('peringatan', implode(' ', $hasil['peringatan']));
        }

        return $redirect;
    }

    public function batalkan(
        Request $request,
        RekeningTransaksi $transaksi,
        BatalkanRekeningTransaksi $action,
    ): RedirectResponse {
        $trx = $action->jalankan([
            'id' => $transaksi->id,
            'alasan_batal' => $request->input('alasan_batal'),
        ]);

        $label = $trx->nomor ?: "Draf #{$trx->id}";

        return back()->with('sukses', "Transaksi rekening {$label} berhasil dibatalkan.");
    }

    public function unduhBukti(
        Request $request,
        RekeningTransaksi $transaksi,
        AksesKeuanganService $akses,
        BerkasPrivatService $berkasService,
    ): HttpResponse {
        $akses->pastikanBolehLihat($request->user());

        $berkas = $transaksi->berkasBukti;
        abort_if(! $berkas || ! Storage::disk($berkas->disk)->exists($berkas->path), 404, 'Berkas bukti transaksi rekening tidak ditemukan.');

        $berkasService->catatUnduh($berkas, $request, 'unduh');

        return Storage::disk($berkas->disk)->download($berkas->path, $berkas->nama_asli);
    }

    public function eksporPdf(
        Request $request,
        AksesKeuanganService $akses,
        RekapRekeningService $service,
        DokumenPdfService $pdf,
    ): HttpResponse {
        $akses->pastikanBolehLihat($request->user());

        $sekarang = Carbon::now('Asia/Jakarta');
        $tanggalAwal = (string) ($request->input('tanggal_awal') ?: $sekarang->copy()->startOfMonth()->toDateString());
        $tanggalAkhir = (string) ($request->input('tanggal_akhir') ?: $sekarang->copy()->endOfMonth()->toDateString());
        $rekeningId = $request->filled('rekening_bank_id') ? $request->integer('rekening_bank_id') : null;

        $periodeLabel = Carbon::parse($tanggalAwal)->locale('id')->translatedFormat('d M Y')
            .' s.d. '.Carbon::parse($tanggalAkhir)->locale('id')->translatedFormat('d M Y');

        if ($rekeningId !== null) {
            $rekening = RekeningBank::findOrFail($rekeningId);
            $data = $service->bukuMutasiBank($rekening, $tanggalAwal, $tanggalAkhir, false);
            $namaBerkas = "Buku-Mutasi-{$rekening->bank}-{$rekening->no_rekening}-{$tanggalAwal}-{$tanggalAkhir}.pdf";

            return $pdf->stream('pdf.rekap-rekening', $namaBerkas, [
                'judul' => 'BUKU MUTASI TRANSAKSI REKENING BANK',
                'mode' => 'mutasi_bank',
                'periode_label' => $periodeLabel,
                'buku' => $data,
            ], ['kertas' => 'a4', 'orientasi' => 'landscape']);
        }

        $ringkasan = $service->ringkasanSaldoPerBank($tanggalAwal, $tanggalAkhir, false);
        $transaksiFinal = RekeningTransaksi::query()
            ->with(['rekeningBank:id,bank,no_rekening', 'alokasiBa.beritaAcara:id,nomor'])
            ->where('status', RekeningTransaksi::STATUS_FINAL)
            ->whereDate('tanggal', '>=', $tanggalAwal)
            ->whereDate('tanggal', '<=', $tanggalAkhir)
            ->orderBy('tanggal')
            ->orderBy('id')
            ->get();

        $namaBerkas = "Rekap-Transaksi-Rekening-{$tanggalAwal}-{$tanggalAkhir}.pdf";

        return $pdf->stream('pdf.rekap-rekening', $namaBerkas, [
            'judul' => 'REKAP TRANSAKSI & SALDO AKHIR REKENING BANK',
            'mode' => 'ringkasan',
            'periode_label' => $periodeLabel,
            'ringkasan' => $ringkasan,
            'transaksi' => $transaksiFinal,
        ], ['kertas' => 'a4', 'orientasi' => 'landscape']);
    }

    public function eksporExcel(
        Request $request,
        AksesKeuanganService $akses,
        RekapRekeningService $service,
    ): HttpResponse {
        $akses->pastikanBolehLihat($request->user());

        $sekarang = Carbon::now('Asia/Jakarta');
        $tanggalAwal = (string) ($request->input('tanggal_awal') ?: $sekarang->copy()->startOfMonth()->toDateString());
        $tanggalAkhir = (string) ($request->input('tanggal_akhir') ?: $sekarang->copy()->endOfMonth()->toDateString());
        $rekeningId = $request->filled('rekening_bank_id') ? $request->integer('rekening_bank_id') : null;

        if ($rekeningId !== null) {
            $rekening = RekeningBank::findOrFail($rekeningId);
            $buku = $service->bukuMutasiBank($rekening, $tanggalAwal, $tanggalAkhir, false);
            $namaBerkas = "Buku-Mutasi-{$rekening->bank}-{$rekening->no_rekening}-{$tanggalAwal}-{$tanggalAkhir}.xlsx";

            return Excel::download(new RekapRekeningExport('mutasi_bank', buku: $buku), $namaBerkas);
        }

        $ringkasan = $service->ringkasanSaldoPerBank($tanggalAwal, $tanggalAkhir, false);
        $transaksiFinal = RekeningTransaksi::query()
            ->with(['rekeningBank:id,bank,no_rekening', 'alokasiBa.beritaAcara:id,nomor'])
            ->where('status', RekeningTransaksi::STATUS_FINAL)
            ->whereDate('tanggal', '>=', $tanggalAwal)
            ->whereDate('tanggal', '<=', $tanggalAkhir)
            ->orderBy('tanggal')
            ->orderBy('id')
            ->get();

        $namaBerkas = "Rekap-Transaksi-Rekening-{$tanggalAwal}-{$tanggalAkhir}.xlsx";

        return Excel::download(
            new RekapRekeningExport('ringkasan', ringkasan: $ringkasan, transaksi: $transaksiFinal),
            $namaBerkas,
        );
    }

    /**
     * @return array<string, mixed>
     */
    private function serializeTransaksi(RekeningTransaksi $trx): array
    {
        return [
            'id' => $trx->id,
            'uuid' => $trx->uuid,
            'nomor' => $trx->nomor,
            'tanggal' => $trx->tanggal?->toDateString(),
            'tanggal_tampil' => $trx->tanggal?->format('d/m/Y'),
            'rekening_bank_id' => $trx->rekening_bank_id,
            'rekening_label' => $trx->rekeningBank
                ? "{$trx->rekeningBank->bank} ({$trx->rekeningBank->no_rekening})"
                : '-',
            'arah' => $trx->arah,
            'sumber_masuk' => $trx->sumber_masuk,
            'kategori' => $trx->kategori,
            'kategori_label' => $trx->labelKategori(),
            'nominal' => (int) $trx->nominal,
            'no_referensi' => $trx->no_referensi,
            'keterangan' => $trx->keterangan,
            'pasangan_transaksi_id' => $trx->pasangan_transaksi_id,
            'pasangan_bank_id' => $trx->pasanganTransaksi?->rekening_bank_id,
            'pasangan_bank_label' => $trx->pasanganTransaksi?->rekeningBank
                ? "{$trx->pasanganTransaksi->rekeningBank->bank} ({$trx->pasanganTransaksi->rekeningBank->no_rekening})"
                : null,
            'perlu_penyesuaian_ba' => (bool) $trx->perlu_penyesuaian_ba,
            'catatan_penyesuaian_ba' => $trx->catatan_penyesuaian_ba,
            'status' => $trx->status,
            'alasan_batal' => $trx->alasan_batal,
            'berkas_bukti' => $trx->berkasBukti ? [
                'id' => $trx->berkasBukti->id,
                'nama_asli' => $trx->berkasBukti->nama_asli,
            ] : null,
            'alokasi_ba' => $trx->alokasiBa->map(fn (RekeningTransaksiBa $a) => [
                'berita_acara_penerimaan_id' => $a->berita_acara_penerimaan_id,
                'nomor' => $a->beritaAcara?->nomor ?? '-',
                'tanggal_tampil' => $a->beritaAcara?->tanggal?->format('d/m/Y') ?? '-',
                'status_ba' => $a->beritaAcara?->status ?? '-',
                'total_rupiah_ba' => (int) ($a->beritaAcara?->total_rupiah ?? 0),
                'nominal_alokasi' => (int) $a->nominal_alokasi,
                'catatan' => $a->catatan,
            ])->values()->all(),
            'pembuat' => $trx->pembuat?->name,
            'difinalkan_oleh' => $trx->difinalkanOleh?->name,
            'difinalkan_at' => $trx->difinalkan_at?->timezone('Asia/Jakarta')->format('d/m/Y H:i'),
            'dibatalkan_oleh' => $trx->dibatalkanOleh?->name,
            'dibatalkan_at' => $trx->dibatalkan_at?->timezone('Asia/Jakarta')->format('d/m/Y H:i'),
        ];
    }
}
