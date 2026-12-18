<?php

namespace App\Http\Controllers\Umum;

use App\Actions\Sdm\ArsipkanDokumenAmil;
use App\Actions\Sdm\HapusFotoAmil;
use App\Actions\Sdm\SimpanAmil;
use App\Actions\Sdm\SimpanDokumenAmil;
use App\Actions\Sdm\UbahStatusAktifAmil;
use App\Actions\Sdm\UnggahFotoAmil;
use App\Exports\DaftarAmilExport;
use App\Http\Controllers\Controller;
use App\Models\Amil;
use App\Models\AmilDokumen;
use App\Models\Bidang;
use App\Models\Jabatan;
use App\Models\User;
use App\Services\BerkasPrivatService;
use App\Services\Sdm\AksesSdmService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Inertia\Inertia;
use Inertia\Response;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class AmilController extends Controller
{
    public function __construct(
        private readonly AksesSdmService $aksesSdm,
        private readonly BerkasPrivatService $berkasService,
    ) {}

    public function index(Request $request): Response
    {
        $user = $request->user();
        $this->aksesSdm->pastikanBolehLihatDirektori($user);

        $bolehKelola = $this->aksesSdm->bolehKelola($user);
        $bolehSensitif = $this->aksesSdm->bolehLihatSensitif($user);
        $bolehEkspor = $this->aksesSdm->bolehEkspor($user);

        $filter = [
            'cari' => trim($request->string('cari')->toString()),
            'bidang_id' => $request->string('bidang_id')->toString(),
            'jabatan_id' => $request->string('jabatan_id')->toString(),
            'status_kepegawaian' => $request->string('status_kepegawaian')->toString(),
            'status_aktif' => $request->string('status_aktif')->toString(),
            'status_sk' => $request->string('status_sk')->toString(),
        ];

        $semuaRingkas = Amil::with('skAktif')->get(['id', 'status_kepegawaian', 'status_aktif', 'nomor_sk_terakhir']);
        $ringkasan = [
            'total_aktif' => $semuaRingkas->where('status_aktif', 'aktif')->count(),
            'total_tetap' => $semuaRingkas->where('status_aktif', 'aktif')->whereIn('status_kepegawaian', ['pimpinan', 'tetap'])->count(),
            'total_kontrak_honorer' => $semuaRingkas->where('status_aktif', 'aktif')->whereIn('status_kepegawaian', ['kontrak', 'honorer_magang'])->count(),
            'sk_perlu_perhatian' => $semuaRingkas
                ->where('status_aktif', 'aktif')
                ->filter(fn (Amil $a) => in_array($a->statusSkAktif()['kode'], ['segera_habis', 'kedaluwarsa', 'belum_ada'], true))
                ->count(),
        ];

        $daftarAmil = $this->queryTerfilter($filter)
            ->map(function (Amil $a) use ($bolehSensitif): array {
                $statusSk = $a->statusSkAktif();

                return [
                    'id' => $a->id,
                    'nip' => $a->nip,
                    'nama' => $a->nama,
                    'avatar_url' => $a->avatarUrl(60),
                    'nik_masked' => $bolehSensitif ? $a->nik_masked : null,
                    'punya_nik' => $bolehSensitif ? ! empty($a->nik_encrypted) : false,
                    'jabatan_id' => $a->jabatan_id,
                    'jabatan_nama' => $a->namaJabatan(),
                    'jabatan_catatan' => $a->jabatan_catatan,
                    'bidang_id' => $a->bidang_id,
                    'bidang_nama' => $a->bidang?->nama,
                    'status_kepegawaian' => $a->status_kepegawaian,
                    'status_kepegawaian_label' => $a->labelStatusKepegawaian(),
                    'status_aktif' => $a->status_aktif,
                    'status_aktif_label' => $a->labelStatusAktif(),
                    'tanggal_masuk' => $a->tanggal_masuk?->format('Y-m-d'),
                    'tanggal_masuk_label' => $a->tanggal_masuk?->format('d/m/Y'),
                    'nomor_sk_terakhir' => $a->nomorSkAktif(),
                    'status_sk' => $statusSk,
                    'telepon' => $a->telepon,
                    'email' => $a->email,
                    'tempat_lahir' => $bolehSensitif ? $a->tempat_lahir : null,
                    'tanggal_lahir' => $bolehSensitif ? $a->tanggal_lahir?->format('Y-m-d') : null,
                    'jenis_kelamin' => $bolehSensitif ? $a->jenis_kelamin : null,
                    'pendidikan_terakhir' => $bolehSensitif ? $a->pendidikan_terakhir : null,
                    'alamat' => $bolehSensitif ? $a->alamat : null,
                    'catatan' => $bolehSensitif ? $a->catatan : null,
                    'user_id' => $a->user?->id,
                    'akun_username' => $a->user?->username,
                    'akun_status' => $a->user?->status,
                ];
            })
            ->values()
            ->all();

        $daftarJabatan = Jabatan::query()
            ->where('aktif', true)
            ->orderBy('urutan')
            ->orderBy('nama')
            ->get(['id', 'kode', 'nama', 'kelompok', 'bidang_id'])
            ->map(fn (Jabatan $j) => [
                'id' => $j->id,
                'kode' => $j->kode,
                'nama' => $j->nama,
                'kelompok' => $j->kelompok,
                'bidang_id' => $j->bidang_id,
            ])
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

        $usersTersedia = $bolehKelola
            ? User::query()
                ->with('roles:id,name')
                ->whereNull('amil_id')
                ->orderBy('name')
                ->get()
                ->reject(fn (User $u) => $u->adalahUpzEksternal())
                ->map(fn (User $u) => [
                    'id' => $u->id,
                    'name' => $u->name,
                    'username' => $u->username,
                    'email' => $u->email,
                ])
                ->values()
                ->all()
            : [];

        return Inertia::render('umum/sdm/amil/index', [
            'ringkasan' => $ringkasan,
            'daftar_amil' => $daftarAmil,
            'daftar_jabatan' => $daftarJabatan,
            'daftar_bidang' => $daftarBidang,
            'users_tersedia' => $usersTersedia,
            'opsi' => $this->opsiReferensi(),
            'filter' => $filter,
            'akses' => [
                'boleh_kelola' => $bolehKelola,
                'boleh_lihat_sensitif' => $bolehSensitif,
                'boleh_ekspor' => $bolehEkspor,
            ],
        ]);
    }

    public function show(Request $request, Amil $amil): Response
    {
        $user = $request->user();
        $this->aksesSdm->pastikanBolehLihatDirektori($user);

        $bolehKelola = $this->aksesSdm->bolehKelola($user);
        $bolehSensitif = $this->aksesSdm->bolehLihatSensitif($user);

        $amil->load([
            'jabatan:id,kode,nama,kelompok',
            'bidang:id,kode,nama',
            'fotoBerkas',
            'user.profile.fotoBerkas',
            'user.roles:id,name',
            'skAktif',
            'dokumenAktif.berkas',
        ]);

        $dokumenDaftar = $bolehSensitif
            ? $amil->dokumenAktif->map(function (AmilDokumen $d): array {
                $berkas = $d->berkas;

                return [
                    'id' => $d->id,
                    'jenis' => $d->jenis,
                    'jenis_label' => $d->labelJenis(),
                    'adalah_jenis_sk' => $d->adalahJenisSk(),
                    'judul' => $d->judul,
                    'nomor_dokumen' => $d->nomor_dokumen,
                    'tanggal_terbit' => $d->tanggal_terbit?->format('d/m/Y'),
                    'tanggal_terbit_iso' => $d->tanggal_terbit?->format('Y-m-d'),
                    'berlaku_mulai' => $d->berlaku_mulai?->format('d/m/Y'),
                    'berlaku_mulai_iso' => $d->berlaku_mulai?->format('Y-m-d'),
                    'berlaku_sampai' => $d->berlaku_sampai?->format('d/m/Y'),
                    'berlaku_sampai_iso' => $d->berlaku_sampai?->format('Y-m-d'),
                    'adalah_sk_aktif' => $d->adalah_sk_aktif,
                    'status_berlaku' => $d->statusMasaBerlaku(),
                    'keterangan' => $d->keterangan,
                    'punya_berkas' => $berkas !== null,
                    'nama_berkas' => $berkas?->nama_asli,
                    'berkas_lihat_url' => $berkas ? $this->berkasService->urlBertandaTangan($berkas, 30, 'lihat') : null,
                    'berkas_unduh_url' => $berkas ? $this->berkasService->urlBertandaTangan($berkas, 30, 'unduh') : null,
                ];
            })->values()->all()
            : [];

        $usersTersedia = $bolehKelola
            ? User::query()
                ->with('roles:id,name')
                ->where(function ($q) use ($amil): void {
                    $q->whereNull('amil_id')->orWhere('amil_id', $amil->id);
                })
                ->orderBy('name')
                ->get()
                ->reject(fn (User $u) => $u->adalahUpzEksternal())
                ->map(fn (User $u) => [
                    'id' => $u->id,
                    'name' => $u->name,
                    'username' => $u->username,
                    'email' => $u->email,
                ])
                ->values()
                ->all()
            : [];

        $daftarJabatan = Jabatan::query()
            ->where(function ($q) use ($amil): void {
                $q->where('aktif', true)->when($amil->jabatan_id, fn ($sub) => $sub->orWhere('id', $amil->jabatan_id));
            })
            ->orderBy('urutan')
            ->orderBy('nama')
            ->get(['id', 'kode', 'nama', 'kelompok', 'bidang_id'])
            ->map(fn (Jabatan $j) => [
                'id' => $j->id,
                'kode' => $j->kode,
                'nama' => $j->nama,
                'kelompok' => $j->kelompok,
                'bidang_id' => $j->bidang_id,
            ])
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

        return Inertia::render('umum/sdm/amil/show', [
            'amil' => [
                'id' => $amil->id,
                'nip' => $amil->nip,
                'nama' => $amil->nama,
                'avatar_url' => $amil->avatarUrl(60),
                'punya_foto' => $amil->foto_berkas_id !== null,
                'nik_masked' => $bolehSensitif ? $amil->nik_masked : null,
                'punya_nik' => $bolehSensitif ? ! empty($amil->nik_encrypted) : false,
                'tempat_lahir' => $bolehSensitif ? $amil->tempat_lahir : null,
                'tanggal_lahir' => $bolehSensitif ? $amil->tanggal_lahir?->format('Y-m-d') : null,
                'tanggal_lahir_label' => $bolehSensitif ? $amil->tanggal_lahir?->format('d/m/Y') : null,
                'jenis_kelamin' => $bolehSensitif ? $amil->jenis_kelamin : null,
                'jenis_kelamin_label' => $bolehSensitif ? $amil->labelJenisKelamin() : null,
                'pendidikan_terakhir' => $bolehSensitif ? $amil->pendidikan_terakhir : null,
                'alamat' => $bolehSensitif ? $amil->alamat : null,
                'telepon' => $amil->telepon,
                'email' => $amil->email,
                'jabatan_id' => $amil->jabatan_id,
                'jabatan_nama' => $amil->namaJabatan(),
                'jabatan_catatan' => $amil->jabatan_catatan,
                'bidang_id' => $amil->bidang_id,
                'bidang_nama' => $amil->bidang?->nama,
                'status_kepegawaian' => $amil->status_kepegawaian,
                'status_kepegawaian_label' => $amil->labelStatusKepegawaian(),
                'status_aktif' => $amil->status_aktif,
                'status_aktif_label' => $amil->labelStatusAktif(),
                'tanggal_masuk' => $amil->tanggal_masuk?->format('Y-m-d'),
                'tanggal_masuk_label' => $amil->tanggal_masuk?->format('d/m/Y'),
                'tanggal_berhenti' => $amil->tanggal_berhenti?->format('Y-m-d'),
                'tanggal_berhenti_label' => $amil->tanggal_berhenti?->format('d/m/Y'),
                'nomor_sk_terakhir' => $amil->nomorSkAktif(),
                'status_sk' => $amil->statusSkAktif(),
                'catatan' => $bolehSensitif ? $amil->catatan : null,
                'user' => $amil->user ? [
                    'id' => $amil->user->id,
                    'name' => $amil->user->name,
                    'username' => $amil->user->username,
                    'email' => $amil->user->email,
                    'status' => $amil->user->status ?? 'aktif',
                    'peran_label' => $amil->user->getRoleNames()
                        ->map(fn (string $kode) => config("sisfozis.peran.{$kode}.nama", $kode))
                        ->values()
                        ->all(),
                ] : null,
            ],
            'dokumen' => $dokumenDaftar,
            'daftar_jabatan' => $daftarJabatan,
            'daftar_bidang' => $daftarBidang,
            'users_tersedia' => $usersTersedia,
            'opsi' => $this->opsiReferensi(),
            'akses' => [
                'boleh_kelola' => $bolehKelola,
                'boleh_lihat_sensitif' => $bolehSensitif,
            ],
        ]);
    }

    public function store(Request $request, SimpanAmil $action): RedirectResponse
    {
        $amil = $action->jalankan($request->all());

        return to_route('umum.sdm.amil.show', $amil->id)
            ->with('sukses', 'Data amil berhasil ditambahkan.');
    }

    public function update(Request $request, Amil $amil, SimpanAmil $action): RedirectResponse
    {
        $action->jalankan([
            ...$request->all(),
            'id' => $amil->id,
        ]);

        return back()->with('sukses', 'Data amil berhasil diperbarui.');
    }

    public function ubahStatus(Request $request, Amil $amil, UbahStatusAktifAmil $action): RedirectResponse
    {
        $action->jalankan([
            ...$request->all(),
            'id' => $amil->id,
        ]);

        return back()->with('sukses', 'Status keaktifan amil berhasil diperbarui.');
    }

    public function unggahFoto(Request $request, Amil $amil, UnggahFotoAmil $action): RedirectResponse
    {
        $action->jalankan([
            ...$request->all(),
            'amil_id' => $amil->id,
        ]);

        return back()->with('sukses', 'Foto amil berhasil diperbarui.');
    }

    public function hapusFoto(Amil $amil, HapusFotoAmil $action): RedirectResponse
    {
        $action->jalankan([
            'amil_id' => $amil->id,
        ]);

        return back()->with('sukses', 'Foto amil berhasil dihapus.');
    }

    public function simpanDokumen(Request $request, Amil $amil, SimpanDokumenAmil $action): RedirectResponse
    {
        $action->jalankan([
            ...$request->all(),
            'amil_id' => $amil->id,
        ]);

        return back()->with('sukses', 'Dokumen kepegawaian amil berhasil disimpan.');
    }

    public function arsipkanDokumen(Amil $amil, AmilDokumen $dokumen, ArsipkanDokumenAmil $action): RedirectResponse
    {
        $action->jalankan([
            'id' => $dokumen->id,
            'amil_id' => $amil->id,
        ]);

        return back()->with('sukses', 'Dokumen kepegawaian telah diarsipkan.');
    }

    public function exportExcel(Request $request): BinaryFileResponse
    {
        $user = $request->user();
        $this->aksesSdm->pastikanBolehEkspor($user);

        $filter = [
            'cari' => trim($request->string('cari')->toString()),
            'bidang_id' => $request->string('bidang_id')->toString(),
            'jabatan_id' => $request->string('jabatan_id')->toString(),
            'status_kepegawaian' => $request->string('status_kepegawaian')->toString(),
            'status_aktif' => $request->string('status_aktif')->toString(),
            'status_sk' => $request->string('status_sk')->toString(),
        ];

        $items = $this->queryTerfilter($filter)
            ->map(function (Amil $a): array {
                $statusSk = $a->statusSkAktif();

                return [
                    'nip' => $a->nip,
                    'nama' => $a->nama,
                    'nik_masked' => $a->nik_masked,
                    'jabatan_nama' => $a->namaJabatan(),
                    'bidang_nama' => $a->bidang?->nama,
                    'status_kepegawaian_label' => $a->labelStatusKepegawaian(),
                    'status_aktif_label' => $a->labelStatusAktif(),
                    'tanggal_masuk' => $a->tanggal_masuk?->format('d/m/Y'),
                    'nomor_sk_aktif' => $a->nomorSkAktif(),
                    'berlaku_sampai_sk' => $statusSk['berlaku_sampai'],
                    'status_sk_label' => $statusSk['label'],
                    'telepon' => $a->telepon,
                    'email' => $a->email,
                    'akun_username' => $a->user?->username ? '@'.$a->user->username : null,
                ];
            })
            ->values()
            ->all();

        return Excel::download(
            new DaftarAmilExport($items),
            'daftar-amil-'.now()->format('Ymd').'.xlsx',
        );
    }

    /**
     * @param  array<string, string>  $filter
     * @return Collection<int, Amil>
     */
    private function queryTerfilter(array $filter)
    {
        $query = Amil::query()
            ->with([
                'jabatan:id,kode,nama',
                'bidang:id,kode,nama',
                'fotoBerkas',
                'user:id,amil_id,name,username,email,status',
                'user.profile.fotoBerkas',
                'skAktif',
            ]);

        if ($filter['cari'] !== '') {
            $cari = $filter['cari'];
            $query->where(function ($sub) use ($cari): void {
                $sub->where('nama', 'ilike', "%{$cari}%")
                    ->orWhere('nip', 'ilike', "%{$cari}%")
                    ->orWhere('email', 'ilike', "%{$cari}%")
                    ->orWhere('telepon', 'ilike', "%{$cari}%")
                    ->orWhere('jabatan_catatan', 'ilike', "%{$cari}%")
                    ->orWhereHas('jabatan', fn ($j) => $j->where('nama', 'ilike', "%{$cari}%"));
            });
        }

        if ($filter['bidang_id'] !== '' && ctype_digit($filter['bidang_id'])) {
            $query->where('bidang_id', (int) $filter['bidang_id']);
        }

        if ($filter['jabatan_id'] !== '' && ctype_digit($filter['jabatan_id'])) {
            $query->where('jabatan_id', (int) $filter['jabatan_id']);
        }

        if ($filter['status_kepegawaian'] !== '') {
            $query->where('status_kepegawaian', $filter['status_kepegawaian']);
        }

        if ($filter['status_aktif'] !== '') {
            $query->where('status_aktif', $filter['status_aktif']);
        }

        $koleksi = $query->orderBy('nama')->get();

        if ($filter['status_sk'] !== '') {
            $targetStatusSk = $filter['status_sk'];
            $koleksi = $koleksi
                ->filter(fn (Amil $a) => $a->statusSkAktif()['kode'] === $targetStatusSk)
                ->values();
        }

        return $koleksi;
    }

    /**
     * @return array<string, mixed>
     */
    private function opsiReferensi(): array
    {
        return [
            'status_kepegawaian' => collect(Amil::STATUS_KEPEGAWAIAN)->map(fn (string $nama, string $kode) => [
                'kode' => $kode,
                'nama' => $nama,
            ])->values()->all(),
            'status_aktif' => collect(Amil::STATUS_AKTIF)->map(fn (string $nama, string $kode) => [
                'kode' => $kode,
                'nama' => $nama,
            ])->values()->all(),
            'jenis_kelamin' => collect(Amil::JENIS_KELAMIN)->map(fn (string $nama, string $kode) => [
                'kode' => $kode,
                'nama' => $nama,
            ])->values()->all(),
            'pendidikan' => Amil::PENDIDIKAN_OPSI,
            'dokumen_jenis' => collect(AmilDokumen::JENIS)->map(fn (string $nama, string $kode) => [
                'kode' => $kode,
                'nama' => $nama,
                'adalah_sk' => in_array($kode, AmilDokumen::JENIS_SK, true),
            ])->values()->all(),
            'status_sk' => [
                ['kode' => 'aktif', 'nama' => 'SK Aktif'],
                ['kode' => 'segera_habis', 'nama' => 'Segera Habis (<= 60 hari)'],
                ['kode' => 'kedaluwarsa', 'nama' => 'Kedaluwarsa'],
                ['kode' => 'tanpa_batas', 'nama' => 'Berlaku Tetap'],
                ['kode' => 'belum_ada', 'nama' => 'Belum Ada SK'],
            ],
        ];
    }
}
