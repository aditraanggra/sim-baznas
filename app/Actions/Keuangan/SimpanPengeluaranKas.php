<?php

namespace App\Actions\Keuangan;

use App\Actions\Action;
use App\Models\Aset;
use App\Models\Coa;
use App\Models\Concerns\MencatatAudit;
use App\Models\DanaKelompok;
use App\Models\KeuanganPengaturan;
use App\Models\MetodeBayar;
use App\Models\PengeluaranKas;
use App\Models\Permohonan;
use App\Models\PermohonanTambahanDana;
use App\Models\RekeningBank;
use App\Models\SumberDana;
use App\Services\BerkasPrivatService;
use App\Services\FiturService;
use App\Services\Keuangan\AksesKeuanganService;
use App\Services\Keuangan\BkuService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class SimpanPengeluaranKas extends Action
{
    use MencatatAudit;

    public function __construct(
        private readonly AksesKeuanganService $akses,
        private readonly BkuService $bku,
        private readonly BerkasPrivatService $berkas,
        private readonly FinalkanPengeluaranPenyaluran $finalkanPenyaluran,
    ) {}

    public function jalankan(array $data): PengeluaranKas
    {
        $this->akses->pastikanBolehKelola(Auth::user());

        $id = ! empty($data['id']) ? (int) $data['id'] : null;
        $eksisting = $id ? PengeluaranKas::findOrFail($id) : null;

        if ($eksisting && $eksisting->status !== PengeluaranKas::STATUS_DRAFT) {
            throw ValidationException::withMessages([
                'status' => "Pengeluaran kas berstatus {$eksisting->status} tidak dapat diubah. Batalkan atau buat transaksi baru.",
            ]);
        }

        $jenisInput = (string) ($data['jenis'] ?? $eksisting?->jenis ?? '');
        $adalahPenyaluranBantuan = $jenisInput === PengeluaranKas::JENIS_PENYALURAN_BANTUAN;
        $akuntansiAktif = FiturService::akuntansiAktif();

        $tervalidasi = validator($data, [
            'tanggal' => ['required', 'date'],
            'jenis' => ['required', Rule::in(PengeluaranKas::JENIS)],
            'permohonan_id' => [Rule::requiredIf($adalahPenyaluranBantuan), 'nullable', 'integer', 'exists:permohonan,id'],
            'permohonan_tambahan_dana_id' => ['nullable', 'integer', 'exists:permohonan_tambahan_dana,id'],
            'uraian' => ['required', 'string', 'max:2000'],
            'penerima' => ['required', 'string', 'max:160'],
            'dana_kelompok_id' => [Rule::requiredIf(! $adalahPenyaluranBantuan), 'nullable', 'integer', 'exists:dana_kelompok,id'],
            'sumber_dana_id' => ['nullable', 'integer', 'exists:sumber_dana,id'],
            'metode_bayar_id' => [Rule::requiredIf(! $adalahPenyaluranBantuan), 'nullable', 'integer', 'exists:metode_bayar,id'],
            'rekening_id' => ['nullable', 'integer', 'exists:rekening_bank,id'],
            'rekening_tujuan_id' => ['nullable', 'integer', 'exists:rekening_bank,id'],
            'coa_kas_id' => [Rule::requiredIf($akuntansiAktif && ! $adalahPenyaluranBantuan), 'nullable', 'integer', 'exists:coa,id'],
            'coa_lawan_id' => [
                Rule::requiredIf($akuntansiAktif && ! $adalahPenyaluranBantuan),
                'nullable',
                'integer',
                'exists:coa,id',
                ...($akuntansiAktif ? ['different:coa_kas_id'] : []),
            ],
            'pos_anggaran_id' => ['nullable', 'integer', 'exists:pos_anggaran,id'],
            'aset_id' => ['nullable', 'integer', 'exists:aset,id'],
            'jumlah' => [Rule::requiredIf(! $adalahPenyaluranBantuan), 'nullable', 'integer', 'min:1'],
            'catatan' => ['nullable', 'string', 'max:2000'],
            'berkas_bukti' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:10240'],
            'langsung_final' => ['nullable', 'boolean'],
        ])->validate();

        $this->bku->pastikanPeriodeTerbuka($tervalidasi['tanggal']);

        $permohonanTerkait = null;
        $tambahanDanaTerkait = null;
        if ($adalahPenyaluranBantuan) {
            $permohonanTerkait = Permohonan::with(['sumberDana', 'petugasLapangan'])->findOrFail((int) $tervalidasi['permohonan_id']);

            if (! empty($tervalidasi['permohonan_tambahan_dana_id'])) {
                $tambahanDanaTerkait = PermohonanTambahanDana::findOrFail((int) $tervalidasi['permohonan_tambahan_dana_id']);

                if ((int) $tambahanDanaTerkait->permohonan_id !== (int) $permohonanTerkait->id) {
                    throw ValidationException::withMessages([
                        'permohonan_tambahan_dana_id' => 'Pengajuan tambahan dana tidak sesuai dengan permohonan yang dipilih.',
                    ]);
                }

                if ($permohonanTerkait->status_kode !== 'dana_tersedia') {
                    throw ValidationException::withMessages([
                        'permohonan_id' => "Permohonan {$permohonanTerkait->nomor} tidak berada pada Tahap 7 (Dana Tersedia).",
                    ]);
                }

                if ($tambahanDanaTerkait->status !== PermohonanTambahanDana::STATUS_MENUNGGU_KEUANGAN) {
                    throw ValidationException::withMessages([
                        'permohonan_tambahan_dana_id' => "Pengajuan tambahan dana Adendum ke-{$tambahanDanaTerkait->urutan} tidak berstatus menunggu penyerahan Keuangan.",
                    ]);
                }

                $sudahAda = PengeluaranKas::query()
                    ->where('permohonan_tambahan_dana_id', $tambahanDanaTerkait->id)
                    ->where('status', '!=', PengeluaranKas::STATUS_BATAL)
                    ->when($eksisting !== null, fn ($q) => $q->where('id', '!=', $eksisting->id))
                    ->first();

                if ($sudahAda) {
                    throw ValidationException::withMessages([
                        'permohonan_tambahan_dana_id' => "Pengajuan tambahan dana Adendum ke-{$tambahanDanaTerkait->urutan} sudah memiliki Pengeluaran Kas aktif (status: {$sudahAda->status}).",
                    ]);
                }

                $nominalTerkunci = $tambahanDanaTerkait->nominalEfektif();
            } else {
                if ($permohonanTerkait->status_kode !== 'proses_staf') {
                    throw ValidationException::withMessages([
                        'permohonan_id' => "Permohonan {$permohonanTerkait->nomor} tidak berada pada Tahap 6 (Proses Staff & Keuangan).",
                    ]);
                }

                $nominalAwal = (int) ($permohonanTerkait->nominalDisetujuiAwalEfektif() ?? 0);
                if ($nominalAwal < 1) {
                    throw ValidationException::withMessages([
                        'permohonan_id' => "Permohonan {$permohonanTerkait->nomor} belum memiliki nominal ACC Ketua yang valid.",
                    ]);
                }

                $sudahAda = PengeluaranKas::query()
                    ->where('permohonan_id', $permohonanTerkait->id)
                    ->whereNull('permohonan_tambahan_dana_id')
                    ->where('status', '!=', PengeluaranKas::STATUS_BATAL)
                    ->when($eksisting !== null, fn ($q) => $q->where('id', '!=', $eksisting->id))
                    ->first();

                if ($sudahAda) {
                    throw ValidationException::withMessages([
                        'permohonan_id' => "Permohonan {$permohonanTerkait->nomor} sudah memiliki Pengeluaran Kas aktif (status: {$sudahAda->status}).",
                    ]);
                }

                $nominalTerkunci = $nominalAwal;
            }

            if (! $permohonanTerkait->sumber_dana_id || ! $permohonanTerkait->sumberDana?->dana_kelompok_id) {
                throw ValidationException::withMessages([
                    'permohonan_id' => "Permohonan {$permohonanTerkait->nomor} belum memiliki sumber dana dan kelompok dana.",
                ]);
            }

            $coaUangMuka = Coa::where('kode', '1102.03')
                ->where('aktif', true)
                ->where('bisa_diposting', true)
                ->first()
                ?? Coa::where('kode', '1102.03')->first()
                ?? (KeuanganPengaturan::aktif()?->coa_piutang_default_id
                    ? Coa::find(KeuanganPengaturan::aktif()?->coa_piutang_default_id)
                    : null);

            if (! $coaUangMuka) {
                throw ValidationException::withMessages([
                    'coa_lawan_id' => 'Akun uang muka penyaluran belum tersedia pada pengaturan keuangan.',
                ]);
            }

            $metodeTunai = MetodeBayar::where('kode', 'TUNAI')->where('aktif', true)->first()
                ?? MetodeBayar::where('aktif', true)->orderBy('id')->first();

            if (! $metodeTunai) {
                throw ValidationException::withMessages([
                    'metode_bayar_id' => 'Master metode bayar Tunai tidak ditemukan atau tidak aktif.',
                ]);
            }

            $coaKasId = ! empty($tervalidasi['coa_kas_id'])
                ? (int) $tervalidasi['coa_kas_id']
                : (int) (KeuanganPengaturan::aktif()?->coa_kas_tunai_id
                    ?? Coa::where('kode', '1101.01')->value('id')
                    ?? Coa::where('sub_tipe', 'kas')->value('id')
                    ?? 0);

            $tervalidasi['dana_kelompok_id'] = (int) $permohonanTerkait->sumberDana->dana_kelompok_id;
            $tervalidasi['sumber_dana_id'] = (int) $permohonanTerkait->sumber_dana_id;
            $tervalidasi['metode_bayar_id'] = (int) $metodeTunai->id;
            $tervalidasi['rekening_id'] = null;
            $tervalidasi['rekening_tujuan_id'] = null;
            $tervalidasi['coa_kas_id'] = $coaKasId;
            $tervalidasi['coa_lawan_id'] = (int) $coaUangMuka->id;
            $tervalidasi['pos_anggaran_id'] = null;
            $tervalidasi['aset_id'] = null;
            $tervalidasi['jumlah'] = $nominalTerkunci;
        } else {
            $tervalidasi['permohonan_id'] = null;
            $tervalidasi['permohonan_tambahan_dana_id'] = null;

            if (! $akuntansiAktif && (empty($tervalidasi['coa_kas_id']) || empty($tervalidasi['coa_lawan_id']))) {
                if (
                    $tervalidasi['jenis'] === 'mutasi_kas_bank'
                    && empty($tervalidasi['rekening_id'])
                    && empty($tervalidasi['rekening_tujuan_id'])
                ) {
                    throw ValidationException::withMessages([
                        'rekening_tujuan_id' => 'Untuk mutasi kas dan bank, sumber dan tujuan tidak boleh sama-sama Kas Tunai Bendahara.',
                    ]);
                }

                [$coaKasAuto, $coaLawanAuto] = $this->resolveCoaOtomatis($tervalidasi);
                $tervalidasi['coa_kas_id'] = ! empty($tervalidasi['coa_kas_id']) ? (int) $tervalidasi['coa_kas_id'] : $coaKasAuto;
                $tervalidasi['coa_lawan_id'] = ! empty($tervalidasi['coa_lawan_id']) ? (int) $tervalidasi['coa_lawan_id'] : $coaLawanAuto;
            }
        }

        if ((int) $tervalidasi['coa_kas_id'] === (int) $tervalidasi['coa_lawan_id']) {
            throw ValidationException::withMessages([
                'coa_lawan_id' => 'Akun COA lawan harus berbeda dengan akun COA kas keluar.',
            ]);
        }

        if (
            $tervalidasi['jenis'] === 'mutasi_kas_bank'
            && ! empty($tervalidasi['rekening_id'])
            && ! empty($tervalidasi['rekening_tujuan_id'])
            && (int) $tervalidasi['rekening_id'] === (int) $tervalidasi['rekening_tujuan_id']
        ) {
            throw ValidationException::withMessages([
                'rekening_tujuan_id' => 'Rekening tujuan mutasi harus berbeda dengan rekening sumber.',
            ]);
        }

        $coaMap = Coa::whereIn('id', [(int) $tervalidasi['coa_kas_id'], (int) $tervalidasi['coa_lawan_id']])
            ->get()
            ->keyBy('id');

        foreach (['coa_kas_id', 'coa_lawan_id'] as $kolomCoa) {
            $coa = $coaMap->get((int) $tervalidasi[$kolomCoa]);
            if (! $coa) {
                throw ValidationException::withMessages([
                    $kolomCoa => 'Akun kas/tujuan tidak ditemukan.',
                ]);
            }

            if (! $adalahPenyaluranBantuan && (! $coa->aktif || ! $coa->bisa_diposting)) {
                throw ValidationException::withMessages([
                    $kolomCoa => 'Akun COA yang dipilih harus berstatus aktif dan bisa diposting.',
                ]);
            }
        }

        if ($adalahPenyaluranBantuan && $coaMap->get((int) $tervalidasi['coa_kas_id'])?->sub_tipe !== 'kas') {
            throw ValidationException::withMessages([
                'coa_kas_id' => 'Penyaluran bantuan dari Keuangan ke Pendistribusian harus menggunakan akun Kas Tunai.',
            ]);
        }

        $berkasBuktiId = $eksisting?->berkas_bukti_id;
        if (($data['berkas_bukti'] ?? null) instanceof UploadedFile) {
            $berkas = $this->berkas->unggah($data['berkas_bukti'], 'pengeluaran_kas', [
                'entitas_tipe' => PengeluaranKas::class,
                'entitas_id' => $eksisting?->id,
                'bidang_kode' => 'pkp',
            ]);
            $berkasBuktiId = $berkas->id;
        }

        $atribut = [
            'tanggal' => $tervalidasi['tanggal'],
            'jenis' => $tervalidasi['jenis'],
            'uraian' => trim((string) $tervalidasi['uraian']),
            'penerima' => trim((string) $tervalidasi['penerima']),
            'dana_kelompok_id' => (int) $tervalidasi['dana_kelompok_id'],
            'sumber_dana_id' => ! empty($tervalidasi['sumber_dana_id']) ? (int) $tervalidasi['sumber_dana_id'] : null,
            'metode_bayar_id' => (int) $tervalidasi['metode_bayar_id'],
            'rekening_id' => ! empty($tervalidasi['rekening_id']) ? (int) $tervalidasi['rekening_id'] : null,
            'rekening_tujuan_id' => ! empty($tervalidasi['rekening_tujuan_id']) ? (int) $tervalidasi['rekening_tujuan_id'] : null,
            'coa_kas_id' => (int) $tervalidasi['coa_kas_id'],
            'coa_lawan_id' => (int) $tervalidasi['coa_lawan_id'],
            'pos_anggaran_id' => ! empty($tervalidasi['pos_anggaran_id']) ? (int) $tervalidasi['pos_anggaran_id'] : null,
            'aset_id' => ! empty($tervalidasi['aset_id']) ? (int) $tervalidasi['aset_id'] : null,
            'permohonan_id' => ! empty($tervalidasi['permohonan_id']) ? (int) $tervalidasi['permohonan_id'] : null,
            'permohonan_tambahan_dana_id' => $tambahanDanaTerkait?->id,
            'jumlah' => (int) $tervalidasi['jumlah'],
            'berkas_bukti_id' => $berkasBuktiId,
            'catatan' => ! empty($tervalidasi['catatan']) ? trim((string) $tervalidasi['catatan']) : null,
        ];

        $langsungFinal = $adalahPenyaluranBantuan && ! empty($tervalidasi['langsung_final']);

        return DB::transaction(function () use ($eksisting, $atribut, $langsungFinal): PengeluaranKas {
            if ($eksisting) {
                $lama = $eksisting->only(array_keys($atribut));
                $lama['tanggal'] = $eksisting->tanggal?->toDateString();
                $eksisting->update($atribut);
                $this->catatAudit('ubah', PengeluaranKas::class, $eksisting->id, $lama, $atribut);

                $hasil = $eksisting->fresh();
            } else {
                $baru = PengeluaranKas::create($this->denganPembuat([
                    ...$atribut,
                    'status' => PengeluaranKas::STATUS_DRAFT,
                ]));

                if ($baru->berkas_bukti_id && $baru->berkasBukti) {
                    $baru->berkasBukti->update(['entitas_id' => $baru->id]);
                }

                $this->catatAudit('buat', PengeluaranKas::class, $baru->id, null, $atribut);

                $hasil = $baru->fresh();
            }

            if ($langsungFinal) {
                return $this->finalkanPenyaluran->jalankan([
                    'id' => $hasil->id,
                    'catatan' => $atribut['catatan'] ?? null,
                ]);
            }

            return $hasil;
        });
    }

    /**
     * @param  array<string, mixed>  $tervalidasi
     * @return array{0: int, 1: int}
     */
    private function resolveCoaOtomatis(array $tervalidasi): array
    {
        $pengaturan = KeuanganPengaturan::aktif();
        $coaKasTunaiId = $pengaturan?->coa_kas_tunai_id
            ?? $this->cariCoaAktifByKode('1101.01')
            ?? $this->cariCoaAktifBySubTipe(['kas']);

        $coaKasId = ! empty($tervalidasi['coa_kas_id']) ? (int) $tervalidasi['coa_kas_id'] : null;
        if (! $coaKasId) {
            if (! empty($tervalidasi['rekening_id'])) {
                $rekAsal = RekeningBank::find((int) $tervalidasi['rekening_id']);
                $coaKasId = $rekAsal?->coa_id ?: $this->cariCoaAktifBySubTipe(['bank']);
            }
            $coaKasId = $coaKasId ?: $coaKasTunaiId;
        }

        if (! $coaKasId) {
            throw ValidationException::withMessages([
                'coa_kas_id' => 'Akun COA kas/bank default belum tersedia di sistem.',
            ]);
        }

        $coaLawanId = ! empty($tervalidasi['coa_lawan_id']) ? (int) $tervalidasi['coa_lawan_id'] : null;
        if (! $coaLawanId) {
            $jenis = (string) $tervalidasi['jenis'];
            $coaLawanId = match ($jenis) {
                'mutasi_kas_bank' => $this->resolveCoaTujuanMutasi($tervalidasi, $coaKasId, $coaKasTunaiId),
                'operasional' => $this->cariCoaAktifByKode('5501.02', $coaKasId)
                    ?? $this->cariCoaAktifBySubTipe(['beban_operasional_amil'], $coaKasId)
                    ?? $this->cariCoaAktifByTipe('penyaluran_beban', $coaKasId),
                'aset' => $this->resolveCoaAset($tervalidasi, $coaKasId),
                'non_permohonan' => $this->resolveCoaNonPermohonan($tervalidasi, $coaKasId),
                default => $this->cariCoaAktifByTipe('penyaluran_beban', $coaKasId),
            };
        }

        if (! $coaLawanId || $coaLawanId === $coaKasId) {
            $coaLawanId = Coa::query()
                ->where('aktif', true)
                ->where('bisa_diposting', true)
                ->where('id', '!=', $coaKasId)
                ->orderBy('kode')
                ->value('id');
        }

        if (! $coaLawanId) {
            throw ValidationException::withMessages([
                'coa_lawan_id' => 'Akun COA lawan otomatis belum tersedia di sistem.',
            ]);
        }

        return [(int) $coaKasId, (int) $coaLawanId];
    }

    /**
     * @param  array<string, mixed>  $tervalidasi
     */
    private function resolveCoaTujuanMutasi(array $tervalidasi, int $coaKasId, ?int $coaKasTunaiId): ?int
    {
        $kandidat = null;
        if (! empty($tervalidasi['rekening_tujuan_id'])) {
            $rekTujuan = RekeningBank::find((int) $tervalidasi['rekening_tujuan_id']);
            $kandidat = $rekTujuan?->coa_id;
        } else {
            $kandidat = $coaKasTunaiId;
        }

        if ($kandidat && $kandidat !== $coaKasId) {
            return (int) $kandidat;
        }

        return $this->cariCoaAktifBySubTipe(['bank', 'kas'], $coaKasId);
    }

    /**
     * @param  array<string, mixed>  $tervalidasi
     */
    private function resolveCoaAset(array $tervalidasi, int $coaKasId): ?int
    {
        if (! empty($tervalidasi['aset_id'])) {
            $aset = Aset::with('kategori:id,coa_id')->find((int) $tervalidasi['aset_id']);
            if ($aset?->kategori?->coa_id && (int) $aset->kategori->coa_id !== $coaKasId) {
                return (int) $aset->kategori->coa_id;
            }
        }

        return $this->cariCoaAktifByKode('1201.01', $coaKasId)
            ?? $this->cariCoaAktifBySubTipe(['aset_tetap_kelolaan'], $coaKasId)
            ?? $this->cariCoaAktifByTipe('aset', $coaKasId);
    }

    /**
     * @param  array<string, mixed>  $tervalidasi
     */
    private function resolveCoaNonPermohonan(array $tervalidasi, int $coaKasId): ?int
    {
        if (! empty($tervalidasi['sumber_dana_id'])) {
            $sd = SumberDana::find((int) $tervalidasi['sumber_dana_id']);
            if ($sd?->coa_penyaluran_id && (int) $sd->coa_penyaluran_id !== $coaKasId) {
                return (int) $sd->coa_penyaluran_id;
            }
        }

        $kelompok = ! empty($tervalidasi['dana_kelompok_id'])
            ? DanaKelompok::find((int) $tervalidasi['dana_kelompok_id'])
            : null;

        $kodeDefault = match (strtoupper((string) ($kelompok?->kode ?? ''))) {
            'ZAKAT' => '5101.01',
            'INFAK' => '5201.01',
            'DSKL' => '5301.01',
            'CSR' => '5401.01',
            'AMIL' => '5501.05',
            'NONHALAL' => '5601.01',
            default => null,
        };

        if ($kodeDefault) {
            $byKode = $this->cariCoaAktifByKode($kodeDefault, $coaKasId);
            if ($byKode) {
                return $byKode;
            }
        }

        return $this->cariCoaAktifByTipe('penyaluran_beban', $coaKasId);
    }

    private function cariCoaAktifByKode(string $kode, ?int $kecualikanId = null): ?int
    {
        $id = Coa::query()
            ->where('kode', $kode)
            ->where('aktif', true)
            ->where('bisa_diposting', true)
            ->when($kecualikanId !== null, fn ($q) => $q->where('id', '!=', $kecualikanId))
            ->value('id');

        return $id ? (int) $id : null;
    }

    /**
     * @param  list<string>  $subTipe
     */
    private function cariCoaAktifBySubTipe(array $subTipe, ?int $kecualikanId = null): ?int
    {
        $id = Coa::query()
            ->whereIn('sub_tipe', $subTipe)
            ->where('aktif', true)
            ->where('bisa_diposting', true)
            ->when($kecualikanId !== null, fn ($q) => $q->where('id', '!=', $kecualikanId))
            ->orderBy('kode')
            ->value('id');

        return $id ? (int) $id : null;
    }

    private function cariCoaAktifByTipe(string $tipe, ?int $kecualikanId = null): ?int
    {
        $id = Coa::query()
            ->where('tipe', $tipe)
            ->where('aktif', true)
            ->where('bisa_diposting', true)
            ->when($kecualikanId !== null, fn ($q) => $q->where('id', '!=', $kecualikanId))
            ->orderBy('kode')
            ->value('id');

        return $id ? (int) $id : null;
    }
}
