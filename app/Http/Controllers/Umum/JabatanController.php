<?php

namespace App\Http\Controllers\Umum;

use App\Actions\Sdm\SimpanJabatan;
use App\Actions\Sdm\ToggleAktifJabatan;
use App\Http\Controllers\Controller;
use App\Models\Bidang;
use App\Models\Jabatan;
use App\Services\Sdm\AksesSdmService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class JabatanController extends Controller
{
    public function __construct(
        private readonly AksesSdmService $aksesSdm,
    ) {}

    public function index(Request $request): Response
    {
        $user = $request->user();
        $this->aksesSdm->pastikanBolehLihatDirektori($user);

        $daftarJabatan = Jabatan::query()
            ->with('bidang:id,kode,nama')
            ->withCount(['amil as jumlah_amil_aktif' => fn ($q) => $q->where('status_aktif', 'aktif')])
            ->orderBy('urutan')
            ->orderBy('nama')
            ->get()
            ->map(fn (Jabatan $j) => [
                'id' => $j->id,
                'kode' => $j->kode,
                'nama' => $j->nama,
                'kelompok' => $j->kelompok,
                'kelompok_label' => $j->labelKelompok(),
                'bidang_id' => $j->bidang_id,
                'bidang_nama' => $j->bidang?->nama,
                'urutan' => $j->urutan,
                'aktif' => $j->aktif,
                'jumlah_amil_aktif' => (int) $j->jumlah_amil_aktif,
            ])
            ->values()
            ->all();

        $daftarBidang = Bidang::query()
            ->where('aktif', true)
            ->orderBy('urutan')
            ->get(['id', 'kode', 'nama'])
            ->map(fn (Bidang $b) => [
                'id' => $b->id,
                'kode' => $b->kode,
                'nama' => $b->nama,
            ])
            ->all();

        $opsiKelompok = collect(Jabatan::KELOMPOK)->map(fn (string $nama, string $kode) => [
            'kode' => $kode,
            'nama' => $nama,
        ])->values()->all();

        return Inertia::render('umum/sdm/jabatan/index', [
            'daftar_jabatan' => $daftarJabatan,
            'daftar_bidang' => $daftarBidang,
            'opsi_kelompok' => $opsiKelompok,
            'akses' => [
                'boleh_kelola' => $this->aksesSdm->bolehKelola($user),
            ],
        ]);
    }

    public function simpan(Request $request, SimpanJabatan $action): RedirectResponse
    {
        $action->jalankan($request->all());

        return back()->with('sukses', 'Master jabatan berhasil disimpan.');
    }

    public function toggleAktif(Request $request, ToggleAktifJabatan $action): RedirectResponse
    {
        $action->jalankan($request->all());

        return back()->with('sukses', 'Status jabatan berhasil diperbarui.');
    }
}
