<?php

namespace App\Models;

use App\Models\Concerns\MemilikiPembuat;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Permohonan extends Model
{
    use MemilikiPembuat;

    protected $table = 'permohonan';

    protected $fillable = [
        'nomor',
        'kode_tracking',
        'tanggal',
        'tanggal_permohonan',
        'mustahik_id',
        'pemohon_id',
        'pemohon_user_id',
        'jenis_pemohon',
        'pemohon_sama_mustahik',
        'pemohon_nama',
        'pemohon_telepon',
        'pemohon_hubungan',
        'pemohon_alamat',
        'pemohon_kecamatan_id',
        'pemohon_desa_id',
        'rekomendasi',
        'program_id',
        'kegiatan_id',
        'sub_bidang',
        'jenis_dana_id',
        'sumber_dana_id',
        'via_upz',
        'asnaf_id',
        'perihal',
        'jumlah_pm',
        'nominal_diajukan',
        'nominal_disetujui',
        'nominal_disetujui_awal',
        'nominal_realisasi',
        'sisa_dana_nominal',
        'sisa_dana_status',
        'tanggal_realisasi',
        'penerima_bantuan_tipe',
        'penerima_bantuan_nama',
        'penerima_bantuan_hubungan',
        'waka_tujuan_peran',
        'status_kode',
        'status_publik',
        'langkah_sekarang',
        'petugas_lapangan_id',
        'kesiapan_keuangan',
        'keuangan_diproses_oleh',
        'keuangan_siap_at',
        'catatan_asesmen',
        'uraian',
        'mata_pencaharian',
        'mata_pencaharian_lainnya',
        'alasan_tolak',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'tanggal' => 'date',
            'tanggal_permohonan' => 'date',
            'tanggal_realisasi' => 'date',
            'pemohon_sama_mustahik' => 'boolean',
            'via_upz' => 'boolean',
            'jumlah_pm' => 'integer',
            'nominal_diajukan' => 'integer',
            'nominal_disetujui' => 'integer',
            'nominal_disetujui_awal' => 'integer',
            'nominal_realisasi' => 'integer',
            'sisa_dana_nominal' => 'integer',
            'langkah_sekarang' => 'integer',
            'keuangan_siap_at' => 'datetime',
        ];
    }

    public function namaPemohonEfektif(): ?string
    {
        if ($this->jenis_pemohon === 'kegiatan_baznas') {
            return $this->pemohon_nama ?: $this->pemohonUser?->name ?: $this->pemohon?->nama ?: 'Kegiatan BAZNAS';
        }

        return $this->pemohon_sama_mustahik
            ? $this->mustahik?->nama
            : ($this->pemohon_nama ?: $this->pemohon?->nama ?: $this->mustahik?->nama);
    }

    public function teleponPemohonEfektif(): ?string
    {
        return $this->pemohon_sama_mustahik
            ? ($this->pemohon_telepon ?: $this->mustahik?->telepon)
            : ($this->pemohon_telepon ?: $this->pemohon?->telepon ?: $this->mustahik?->telepon);
    }

    public static function cariDuplikatNomor(string $nomor, ?int $kecualikanId = null, bool $kunci = false): ?self
    {
        $nomorBersih = trim($nomor);
        if ($nomorBersih === '') {
            return null;
        }

        $query = self::query()
            ->with('mustahik:id,nama')
            ->whereRaw('LOWER(TRIM(nomor)) = ?', [mb_strtolower($nomorBersih)])
            ->when($kecualikanId !== null, fn ($q) => $q->where('id', '!=', $kecualikanId));

        if ($kunci) {
            $query->lockForUpdate();
        }

        return $query->first();
    }

    public function pesanDuplikatNomor(): string
    {
        $pemohon = $this->namaPemohonEfektif() ?: 'pemohon lain';
        $tanggal = $this->tanggal?->format('d/m/Y') ?? '-';

        return "Nomor agenda sudah digunakan oleh permohonan {$pemohon} ({$tanggal}).";
    }

    /**
     * Pemetaan 7 langkah status internal ke status publik.
     */
    public static function statusPublikUntuk(string $statusKode): string
    {
        return match ($statusKode) {
            'revisi_pelayanan', 'diajukan' => 'diajukan',
            'asesmen' => 'verifikasi',
            'disposisi_waka' => 'disposisi',
            'acc_ketua' => 'acc_pimpinan',
            'proses_staf', 'dana_tersedia' => 'disetujui',
            'dicairkan', 'diterima_mustahik' => 'dicairkan',
            'ditolak' => 'ditolak',
            default => 'diajukan',
        };
    }

    public static function judulPublikUntuk(string $statusPublik): string
    {
        return match ($statusPublik) {
            'diajukan' => 'Permohonan Diajukan',
            'disposisi' => 'Telaah dan Disposisi Pimpinan',
            'verifikasi' => 'Proses Asesmen Lapangan',
            'acc_pimpinan' => 'Menunggu Persetujuan Ketua',
            'disetujui' => 'Disetujui dan Siap Pencairan',
            'dicairkan' => 'Bantuan Telah Disalurkan',
            'ditolak' => 'Permohonan Tidak Disetujui',
            default => 'Dalam Proses',
        };
    }

    public static function labelStatusUntuk(string $statusKode): string
    {
        return match ($statusKode) {
            'revisi_pelayanan' => 'Revisi Pelayanan Mustahik',
            'diajukan' => 'Diajukan (Menunggu Kabag)',
            'asesmen' => 'Proses Asesmen',
            'disposisi_waka' => 'Disposisi Wakil Ketua',
            'acc_ketua' => 'Menunggu ACC Ketua',
            'proses_staf' => 'Proses Staff & Keuangan',
            'dana_tersedia' => 'Dana Tersedia',
            'dicairkan', 'diterima_mustahik' => 'Dicairkan',
            'ditolak' => 'Tidak Disetujui',
            default => str_replace('_', ' ', $statusKode),
        };
    }

    public function adalahDicairkan(): bool
    {
        return in_array($this->status_kode, ['dicairkan', 'diterima_mustahik'], true);
    }

    public function bolehUbahDetailOleh(User $user): bool
    {
        if ($this->status_kode === 'ditolak') {
            return false;
        }

        if ($this->status_kode === 'revisi_pelayanan') {
            return $user->hasAnyRole(['pelayanan_mustahik', 'admin']);
        }

        return $user->hasAnyRole([
            'pelayanan_mustahik',
            'staf_pendistribusian',
            'staf_pendayagunaan',
            'admin',
        ]);
    }

    public function terkunciBeritaAcaraFinal(): bool
    {
        return $this->penyaluranAktif()
            ->whereHas('beritaAcara', fn ($q) => $q->where('status', 'final'))
            ->exists();
    }

    public function punyaPenyaluranMultiItem(): bool
    {
        return $this->penyaluranAktif()
            ->withCount('items')
            ->get()
            ->contains(fn (Penyaluran $penyaluran) => $penyaluran->items_count > 1);
    }

    public function bolehRollbackOleh(User $user): bool
    {
        if (
            $this->adalahDicairkan()
            || $this->status_kode === 'revisi_pelayanan'
            || $this->punyaPengeluaranKasAktif()
            || $this->punyaTambahanDanaAktif()
        ) {
            return false;
        }

        if ($user->hasAnyRole(['kabag_pendis_pendag', 'ketua', 'admin'])) {
            return true;
        }

        return match ($this->status_kode) {
            'asesmen' => $this->petugas_lapangan_id === $user->id
                || $user->hasAnyRole(['staf_pendistribusian', 'staf_pendayagunaan']),
            'disposisi_waka' => $user->hasRole($this->waka_tujuan_peran ?: 'waka_2'),
            'proses_staf' => $user->hasAnyRole(['staf_pendistribusian', 'staf_pendayagunaan']),
            'dana_tersedia' => $user->hasRole('pelayanan_mustahik'),
            default => false,
        };
    }

    /**
     * Daftar tahap tujuan rollback yang tersedia berdasarkan status permohonan saat ini.
     *
     * @return list<array{status_kode: string, langkah: int, label: string}>
     */
    public function opsiRollback(): array
    {
        if ($this->adalahDicairkan() || $this->status_kode === 'revisi_pelayanan') {
            return [];
        }

        $semuaTahap = [
            1 => ['status_kode' => 'revisi_pelayanan', 'langkah' => 1, 'label' => 'Tahap 1: Revisi Pelayanan Mustahik'],
            2 => ['status_kode' => 'diajukan', 'langkah' => 2, 'label' => 'Tahap 2: Telaah Kepala Bagian'],
            3 => ['status_kode' => 'asesmen', 'langkah' => 3, 'label' => 'Tahap 3: Proses Asesmen'],
            4 => ['status_kode' => 'disposisi_waka', 'langkah' => 4, 'label' => 'Tahap 4: Disposisi Wakil Ketua'],
            5 => ['status_kode' => 'acc_ketua', 'langkah' => 5, 'label' => 'Tahap 5: ACC Ketua'],
            6 => ['status_kode' => 'proses_staf', 'langkah' => 6, 'label' => 'Tahap 6: Staff & Keuangan'],
        ];

        if ($this->status_kode === 'ditolak') {
            $maxLangkah = (int) (
                $this->disposisi()->where('status', 'ditolak')->latest('id')->value('langkah')
                ?? $this->disposisi()->latest('id')->value('langkah')
                ?? 2
            );
            $maxLangkah = max(2, min($maxLangkah, 6));

            if ($this->sumber_dana_id === null) {
                $maxLangkah = min($maxLangkah, 2);
            }
            if ($this->nominal_disetujui === null) {
                $maxLangkah = min($maxLangkah, 5);
            }

            $hasil = [];
            for ($langkah = 1; $langkah <= $maxLangkah; $langkah++) {
                $hasil[] = $semuaTahap[$langkah];
            }

            return $hasil;
        }

        $batas = min((int) $this->langkah_sekarang - 1, 6);
        if ($batas < 1) {
            return [];
        }

        $hasil = [];
        for ($langkah = 1; $langkah <= $batas; $langkah++) {
            $hasil[] = $semuaTahap[$langkah];
        }

        return $hasil;
    }

    public function mustahik(): BelongsTo
    {
        return $this->belongsTo(Mustahik::class, 'mustahik_id');
    }

    public function pemohon(): BelongsTo
    {
        return $this->belongsTo(Pemohon::class, 'pemohon_id');
    }

    public function pemohonUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'pemohon_user_id');
    }

    public function pemohonKecamatan(): BelongsTo
    {
        return $this->belongsTo(Kecamatan::class, 'pemohon_kecamatan_id');
    }

    public function pemohonDesa(): BelongsTo
    {
        return $this->belongsTo(Desa::class, 'pemohon_desa_id');
    }

    public function program(): BelongsTo
    {
        return $this->belongsTo(Program::class, 'program_id');
    }

    public function kegiatan(): BelongsTo
    {
        return $this->belongsTo(Kegiatan::class, 'kegiatan_id');
    }

    public function jenisDana(): BelongsTo
    {
        return $this->belongsTo(JenisDana::class, 'jenis_dana_id');
    }

    public function sumberDana(): BelongsTo
    {
        return $this->belongsTo(SumberDana::class, 'sumber_dana_id');
    }

    public function asnaf(): BelongsTo
    {
        return $this->belongsTo(Asnaf::class, 'asnaf_id');
    }

    public function petugasLapangan(): BelongsTo
    {
        return $this->belongsTo(User::class, 'petugas_lapangan_id');
    }

    public function keuanganDiprosesOleh(): BelongsTo
    {
        return $this->belongsTo(User::class, 'keuangan_diproses_oleh');
    }

    public function dokumen(): HasMany
    {
        return $this->hasMany(PermohonanDokumen::class, 'permohonan_id');
    }

    public function berkas(): HasMany
    {
        return $this->hasMany(PermohonanDokumen::class, 'permohonan_id')->where('kategori', 'berkas');
    }

    public function berkasAsesmen(): HasMany
    {
        return $this->hasMany(PermohonanDokumen::class, 'permohonan_id')->where('kategori', 'asesmen');
    }

    public function dokumentasi(): HasMany
    {
        return $this->hasMany(PermohonanDokumen::class, 'permohonan_id')->where('kategori', 'dokumentasi');
    }

    public function penerimaManfaat(): HasMany
    {
        return $this->hasMany(PermohonanPenerimaManfaat::class, 'permohonan_id')->orderBy('urutan')->orderBy('id');
    }

    public function disposisi(): HasMany
    {
        return $this->hasMany(Disposisi::class, 'permohonan_id')->orderBy('id');
    }

    public function statusLog(): HasMany
    {
        return $this->hasMany(PermohonanStatusLog::class, 'permohonan_id')->orderBy('waktu')->orderBy('id');
    }

    public function penyaluran(): HasMany
    {
        return $this->hasMany(Penyaluran::class, 'permohonan_id');
    }

    public function penyaluranAktif(): HasMany
    {
        return $this->penyaluran()->where('status', '!=', 'batal');
    }

    public function pengeluaranKas(): HasMany
    {
        return $this->hasMany(PengeluaranKas::class, 'permohonan_id');
    }

    public function pengeluaranKasAktif(): HasOne
    {
        return $this->hasOne(PengeluaranKas::class, 'permohonan_id')
            ->where('status', '!=', PengeluaranKas::STATUS_BATAL)
            ->orderByDesc('id');
    }

    public function pengeluaranKasAwalAktif(): HasOne
    {
        return $this->hasOne(PengeluaranKas::class, 'permohonan_id')
            ->whereNull('permohonan_tambahan_dana_id')
            ->where('status', '!=', PengeluaranKas::STATUS_BATAL)
            ->orderByDesc('id');
    }

    public function pengeluaranKasFinal(): HasOne
    {
        return $this->hasOne(PengeluaranKas::class, 'permohonan_id')
            ->where('jenis', PengeluaranKas::JENIS_PENYALURAN_BANTUAN)
            ->where('status', PengeluaranKas::STATUS_FINAL)
            ->orderByDesc('id');
    }

    public function pengeluaranKasFinalList(): HasMany
    {
        return $this->hasMany(PengeluaranKas::class, 'permohonan_id')
            ->where('jenis', PengeluaranKas::JENIS_PENYALURAN_BANTUAN)
            ->where('status', PengeluaranKas::STATUS_FINAL)
            ->orderBy('id');
    }

    public function punyaPengeluaranKasAktif(): bool
    {
        return $this->pengeluaranKas()
            ->where('status', '!=', PengeluaranKas::STATUS_BATAL)
            ->exists();
    }

    public function tambahanDana(): HasMany
    {
        return $this->hasMany(PermohonanTambahanDana::class, 'permohonan_id')->orderBy('urutan')->orderBy('id');
    }

    public function tambahanDanaAktif(): HasOne
    {
        return $this->hasOne(PermohonanTambahanDana::class, 'permohonan_id')
            ->whereIn('status', PermohonanTambahanDana::STATUS_AKTIF)
            ->orderByDesc('id');
    }

    public function pengembalianSisaDana(): HasMany
    {
        return $this->hasMany(PengembalianSisaDana::class, 'permohonan_id')->orderByDesc('id');
    }

    public function pengembalianSisaDanaFinal(): HasOne
    {
        return $this->hasOne(PengembalianSisaDana::class, 'permohonan_id')
            ->where('status', PengembalianSisaDana::STATUS_FINAL)
            ->orderByDesc('id');
    }

    public function totalDanaDiserahkanKeuangan(): int
    {
        return (int) $this->pengeluaranKasFinalList()->sum('jumlah');
    }

    public function nominalDisetujuiAwalEfektif(): ?int
    {
        return $this->nominal_disetujui_awal ?? $this->nominal_disetujui;
    }

    public function punyaTambahanDanaAktif(): bool
    {
        return $this->tambahanDanaAktif()->exists();
    }

    public function menungguPengembalianSisa(): bool
    {
        return $this->sisa_dana_nominal > 0 && $this->sisa_dana_status === 'menunggu_pengembalian';
    }
}
