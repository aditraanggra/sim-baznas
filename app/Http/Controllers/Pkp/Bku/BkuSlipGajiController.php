<?php

namespace App\Http\Controllers\Pkp\Bku;

use App\Actions\Keuangan\Bku\BuatPeriodeSlipGaji;
use App\Actions\Keuangan\Bku\HapusPegawaiSlipGaji;
use App\Actions\Keuangan\Bku\HapusPeriodeSlipGaji;
use App\Actions\Keuangan\Bku\SimpanPegawaiSlipGaji;
use App\Actions\Keuangan\Bku\SimpanTanggalSlipGaji;
use App\Actions\Keuangan\Bku\UbahKoperasiSlipGaji;
use App\Http\Controllers\Controller;
use App\Models\BkuSlipGajiPegawai;
use App\Models\BkuSlipGajiSetting;
use App\Services\Keuangan\AksesKeuanganService;
use App\Services\Keuangan\Bku\BkuKwitansiService;
use App\Services\Keuangan\Bku\BkuReferensi;
use Carbon\Carbon;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class BkuSlipGajiController extends Controller
{
    public function __construct(
        private readonly AksesKeuanganService $akses,
    ) {}

    public function index(Request $request): Response
    {
        // Ketat khusus keuangan, kabag_pkp, admin (tanpa gerbang sandi sekunder)
        $this->akses->pastikanBolehKelola($request->user());

        $periodeList = BkuSlipGajiPegawai::query()
            ->where('periode', '!=', '')
            ->select('periode')
            ->distinct()
            ->orderByDesc('periode')
            ->pluck('periode')
            ->all();

        $periode = trim((string) $request->query('periode', ''));
        if (! preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $periode) || ! in_array($periode, $periodeList, true)) {
            $periode = $periodeList[0] ?? now('Asia/Jakarta')->format('Y-m');
        }

        $tanggal = $this->tanggalPeriode($periode);

        $pegawai = BkuSlipGajiPegawai::query()
            ->where('periode', $periode)
            ->orderBy('urut')
            ->orderBy('id')
            ->get()
            ->map(function (BkuSlipGajiPegawai $p): array {
                $ringkas = $p->hitungRingkasan();

                return [
                    'id' => $p->id,
                    'periode' => $p->periode,
                    'urut' => (int) $p->urut,
                    'nama' => $p->nama,
                    'jabatan' => $p->jabatan,
                    'divisi' => $p->divisi,
                    'gaji_pokok' => (float) $p->gaji_pokok,
                    'tunj_pensiun' => (float) $p->tunj_pensiun,
                    'tunj_kes' => (float) $p->tunj_kes,
                    'tunj_tkn' => (float) $p->tunj_tkn,
                    'bpjs_kes' => (float) $p->bpjs_kes,
                    'bpjs_tkn' => (float) $p->bpjs_tkn,
                    'zakat' => (float) $p->zakat,
                    'koperasi' => (float) $p->koperasi,
                    'pensiun' => (float) $p->pensiun,
                    'pembiayaan_bjbs' => (float) $p->pembiayaan_bjbs,
                    'jumlah_kotor' => $ringkas['jumlah_kotor'],
                    'potongan_tetap' => $ringkas['potongan_tetap'],
                    'diterima' => $ringkas['diterima'],
                ];
            })
            ->values()
            ->all();

        $periodeOpsi = array_map(fn (string $ym) => [
            'kode' => $ym,
            'label' => $this->namaPeriode($ym),
        ], $periodeList);

        $periodeBerikutnya = ! empty($periodeList)
            ? Carbon::createFromFormat('Y-m-d', "{$periodeList[0]}-01")->addMonth()->format('Y-m')
            : now('Asia/Jakarta')->format('Y-m');

        return Inertia::render('pkp/keuangan/slip-gaji/index', [
            'periode' => $periode,
            'periode_label' => $this->namaPeriode($periode),
            'periode_opsi' => $periodeOpsi,
            'periode_berikutnya' => $periodeBerikutnya,
            'tanggal' => $tanggal,
            'pegawai' => $pegawai,
            'kabag_nama' => BkuReferensi::kabagSlipGaji(),
        ]);
    }

    public function simpanPegawai(Request $request, SimpanPegawaiSlipGaji $action): RedirectResponse
    {
        $pegawai = $action->jalankan($request->all());

        return redirect()
            ->route('pkp.keuangan.slip-gaji.index', ['periode' => $pegawai->periode])
            ->with('success', $request->filled('id') ? 'Data pegawai slip gaji diperbarui.' : 'Pegawai baru berhasil ditambahkan.');
    }

    public function hapusPegawai(Request $request, BkuSlipGajiPegawai $pegawai, HapusPegawaiSlipGaji $action): RedirectResponse
    {
        $periode = $pegawai->periode;
        $action->jalankan(['id' => $pegawai->id]);

        return redirect()
            ->route('pkp.keuangan.slip-gaji.index', ['periode' => $periode])
            ->with('success', 'Pegawai berhasil dihapus dari periode ini.');
    }

    public function ubahKoperasi(Request $request, BkuSlipGajiPegawai $pegawai, UbahKoperasiSlipGaji $action): JsonResponse
    {
        $updated = $action->jalankan([
            'id' => $pegawai->id,
            'koperasi' => $request->input('koperasi', 0),
        ]);

        return response()->json([
            'success' => true,
            'koperasi' => (float) $updated->koperasi,
            ...$updated->hitungRingkasan(),
        ]);
    }

    public function simpanTanggal(Request $request, SimpanTanggalSlipGaji $action): JsonResponse
    {
        $tanggal = $action->jalankan($request->all());

        return response()->json([
            'success' => true,
            'tanggal' => $tanggal,
        ]);
    }

    public function buatPeriode(Request $request, BuatPeriodeSlipGaji $action): RedirectResponse
    {
        $periodeBaru = $action->jalankan($request->all());

        return redirect()
            ->route('pkp.keuangan.slip-gaji.index', ['periode' => $periodeBaru])
            ->with('success', 'Slip gaji periode '.$this->namaPeriode($periodeBaru).' berhasil dibuat.');
    }

    public function hapusPeriode(Request $request, HapusPeriodeSlipGaji $action): RedirectResponse
    {
        $action->jalankan($request->all());

        return redirect()
            ->route('pkp.keuangan.slip-gaji.index')
            ->with('success', 'Periode slip gaji berhasil dihapus.');
    }

    public function cetak(Request $request): View
    {
        $this->akses->pastikanBolehKelola($request->user());

        $id = (int) $request->query('id', 0);
        if ($id > 0) {
            $single = BkuSlipGajiPegawai::findOrFail($id);
            $periode = $single->periode;
            $daftar = collect([$single]);
        } else {
            $periode = trim((string) $request->query('periode', ''));
            if (! preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $periode)) {
                $periode = (string) (BkuSlipGajiPegawai::query()->orderByDesc('periode')->value('periode') ?? now('Asia/Jakarta')->format('Y-m'));
            }
            $daftar = BkuSlipGajiPegawai::query()
                ->where('periode', $periode)
                ->orderBy('urut')
                ->orderBy('id')
                ->get();
        }

        $tanggal = $this->tanggalPeriode($periode);

        return view('print.bku.slip-gaji', [
            'chunks' => $daftar->chunk(3),
            'tanggal_teks' => BkuKwitansiService::tanggalIndo($tanggal),
            'kabag' => BkuReferensi::kabagSlipGaji(),
            'logo_url' => asset('images/logo-baznas-cianjur.png'),
            'periode_label' => $this->namaPeriode($periode),
        ]);
    }

    private function tanggalPeriode(string $periode): string
    {
        $val = BkuSlipGajiSetting::query()->where('k', "tanggal_{$periode}")->value('v');
        if ($val && preg_match('/^\d{4}-\d{2}-\d{2}$/', $val)) {
            return $val;
        }

        $legacy = BkuSlipGajiSetting::query()->where('k', 'tanggal')->value('v');
        if ($periode === '2026-11' && $legacy && preg_match('/^\d{4}-\d{2}-\d{2}$/', $legacy)) {
            return $legacy;
        }

        return Carbon::createFromFormat('Y-m-d', "{$periode}-01")->endOfMonth()->toDateString();
    }

    private function namaPeriode(string $ym): string
    {
        if (! preg_match('/^(\d{4})-(0[1-9]|1[0-2])$/', $ym, $m)) {
            return $ym;
        }

        return BkuKwitansiService::BULAN_INDO[(int) $m[2]].' '.$m[1];
    }
}
