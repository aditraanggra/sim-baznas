<?php

namespace App\Http\Controllers\Distribusi;

use App\Actions\Distribusi\SimpanPemohon;
use App\Http\Controllers\Controller;
use App\Models\Desa;
use App\Models\Kecamatan;
use App\Models\Pemohon;
use App\Models\User;
use App\Services\IdentitasPribadiService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class PemohonController extends Controller
{
    public function index(Request $request, IdentitasPribadiService $identitas): Response
    {
        $cari = trim($request->string('cari')->toString());
        $jenis = $request->string('jenis')->toString();

        $daftar = Pemohon::query()
            ->with([
                'kecamatan:id,nama',
                'desa:id,nama',
                'kecamatanPj:id,nama',
                'desaPj:id,nama',
                'user:id,name',
            ])
            ->withCount('permohonan')
            ->when(in_array($jenis, ['perorangan', 'lembaga', 'kegiatan_baznas'], true), fn ($q) => $q->where('jenis', $jenis))
            ->when($cari !== '', fn ($q) => $q->where(function ($sub) use ($cari): void {
                $sub->where('nama', 'ilike', "%{$cari}%")
                    ->orWhere('kode', 'ilike', "%{$cari}%")
                    ->orWhere('telepon', 'ilike', "%{$cari}%")
                    ->orWhere('penanggung_jawab', 'ilike', "%{$cari}%");
            }))
            ->orderByDesc('id')
            ->paginate(20)
            ->withQueryString();

        $bolehLihatNik = $request->user()->hasAnyRole(['admin', 'kabag_pendis_pendag', 'pelayanan_mustahik']);

        return Inertia::render('distribusi/pemohon/index', [
            'pemohon' => $daftar->through(fn (Pemohon $p) => [
                'id' => $p->id,
                'kode' => $p->kode,
                'jenis' => $p->jenis,
                'nama' => $p->nama,
                'nik_masked' => $p->nik_masked,
                'nik_asli' => $bolehLihatNik ? $identitas->dekripsi($p->nik_encrypted) : null,
                'telepon' => $p->telepon,
                'hubungan' => $p->hubungan,
                'alamat' => $p->alamat,
                'kecamatan_id' => $p->kecamatan_id ? (string) $p->kecamatan_id : '',
                'desa_id' => $p->desa_id ? (string) $p->desa_id : '',
                'kecamatan_nama' => $p->kecamatan?->nama,
                'desa_nama' => $p->desa?->nama,
                'wilayah' => trim(($p->desa?->nama ? "Desa {$p->desa->nama}, " : '').($p->kecamatan?->nama ?? ''), ', '),
                'user_id' => $p->user_id ? (string) $p->user_id : '',
                'user_nama' => $p->user?->name,
                'penanggung_jawab' => $p->penanggung_jawab,
                'nik_pj_masked' => $p->nik_pj_masked,
                'nik_pj_asli' => $bolehLihatNik ? $identitas->dekripsi($p->nik_pj_encrypted) : null,
                'jenis_kelamin_pj' => $p->jenis_kelamin_pj,
                'alamat_pj' => $p->alamat_pj,
                'kecamatan_pj_id' => $p->kecamatan_pj_id ? (string) $p->kecamatan_pj_id : '',
                'desa_pj_id' => $p->desa_pj_id ? (string) $p->desa_pj_id : '',
                'kecamatan_pj_nama' => $p->kecamatanPj?->nama,
                'desa_pj_nama' => $p->desaPj?->nama,
                'jumlah_permohonan' => (int) ($p->permohonan_count ?? 0),
                'aktif' => $p->aktif,
            ]),
            'filter' => ['cari' => $cari, 'jenis' => $jenis],
            'kecamatan_list' => Kecamatan::where('aktif', true)->orderBy('nama')->get(['id', 'nama']),
            'desa_list' => Desa::with('kecamatan:id,nama')->where('aktif', true)->orderBy('nama')->get()
                ->map(fn (Desa $d) => [
                    'id' => $d->id,
                    'nama' => $d->nama,
                    'kecamatan_id' => $d->kecamatan_id,
                    'kecamatan' => $d->kecamatan?->nama,
                ]),
            'amil_list' => User::query()
                ->where('status', 'aktif')
                ->whereHas('roles', fn ($q) => $q->where('name', 'amil'))
                ->orderBy('name')
                ->get(['id', 'name']),
            'bisa_kelola' => $request->user()->bolehAksiBidang('distribusi', 'create'),
        ]);
    }

    public function cekDuplikat(Request $request, SimpanPemohon $action): JsonResponse
    {
        return response()->json([
            'duplikat' => $action->cekKemungkinanDuplikat(
                $request->string('nik')->toString() ?: null,
                $request->string('telepon')->toString() ?: null,
                $request->integer('ignore_id') ?: null,
            ),
        ]);
    }

    public function store(Request $request, SimpanPemohon $action): RedirectResponse
    {
        $pemohon = $action->jalankan($request->all());

        return back()
            ->with('sukses', "Data pemohon {$pemohon->nama} ({$pemohon->kode}) berhasil disimpan.")
            ->with('pemohon_baru_id', $pemohon->id);
    }

    public function show(Request $request, Pemohon $pemohon, IdentitasPribadiService $identitas): JsonResponse
    {
        $pemohon->load(['kecamatan:id,nama', 'desa:id,nama', 'kecamatanPj:id,nama', 'desaPj:id,nama', 'user:id,name']);
        $bolehLihatNik = $request->user()->hasAnyRole(['admin', 'kabag_pendis_pendag', 'pelayanan_mustahik']);

        return response()->json([
            'pemohon' => [
                'id' => $pemohon->id,
                'kode' => $pemohon->kode,
                'jenis' => $pemohon->jenis,
                'nama' => $pemohon->nama,
                'nik_masked' => $pemohon->nik_masked,
                'nik_asli' => $bolehLihatNik ? $identitas->dekripsi($pemohon->nik_encrypted) : null,
                'telepon' => $pemohon->telepon,
                'hubungan' => $pemohon->hubungan,
                'alamat' => $pemohon->alamat,
                'kecamatan_id' => $pemohon->kecamatan_id,
                'desa_id' => $pemohon->desa_id,
                'kecamatan_nama' => $pemohon->kecamatan?->nama,
                'desa_nama' => $pemohon->desa?->nama,
                'user_id' => $pemohon->user_id,
                'user_nama' => $pemohon->user?->name,
                'penanggung_jawab' => $pemohon->penanggung_jawab,
                'nik_pj_masked' => $pemohon->nik_pj_masked,
                'jenis_kelamin_pj' => $pemohon->jenis_kelamin_pj,
                'alamat_pj' => $pemohon->alamat_pj,
                'kecamatan_pj_id' => $pemohon->kecamatan_pj_id,
                'desa_pj_id' => $pemohon->desa_pj_id,
                'kecamatan_pj_nama' => $pemohon->kecamatanPj?->nama,
                'desa_pj_nama' => $pemohon->desaPj?->nama,
                'aktif' => $pemohon->aktif,
            ],
        ]);
    }

    public function update(Request $request, Pemohon $pemohon, SimpanPemohon $action): RedirectResponse
    {
        $pemohon = $action->jalankan([
            ...$request->all(),
            'id' => $pemohon->id,
        ]);

        return back()->with('sukses', "Data pemohon {$pemohon->nama} ({$pemohon->kode}) berhasil diperbarui.");
    }
}
