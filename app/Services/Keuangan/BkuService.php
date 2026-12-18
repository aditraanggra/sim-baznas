<?php

namespace App\Services\Keuangan;

use App\Models\PeriodeAkuntansi;
use App\Services\FiturService;
use Carbon\Carbon;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class BkuService
{
    public function pastikanPeriodeTerbuka(string $tanggal): void
    {
        if (! FiturService::akuntansiAktif()) {
            return;
        }

        $dt = Carbon::parse($tanggal);

        $tertutup = PeriodeAkuntansi::query()
            ->where('tahun', $dt->year)
            ->where('bulan', $dt->month)
            ->where('status', PeriodeAkuntansi::STATUS_TUTUP)
            ->exists();

        if ($tertutup) {
            throw ValidationException::withMessages([
                'tanggal' => "Periode akuntansi {$dt->locale('id')->translatedFormat('F Y')} sudah ditutup dan tidak dapat menerima perubahan transaksi.",
            ]);
        }
    }

    public function hitungSaldoBukuKas(int $coaKasId, string $sampaiTanggal): int
    {
        $totalMasuk = (int) DB::table('v_bku_kas_masuk')
            ->where('coa_kas_id', $coaKasId)
            ->whereDate('tanggal', '<=', $sampaiTanggal)
            ->sum('jumlah');

        $mutasiMasuk = (int) DB::table('pengeluaran_kas')
            ->where('status', 'final')
            ->where('jenis', 'mutasi_kas_bank')
            ->where('coa_lawan_id', $coaKasId)
            ->whereDate('tanggal', '<=', $sampaiTanggal)
            ->sum('jumlah');

        $totalKeluar = (int) DB::table('v_bku_kas_keluar')
            ->where('coa_kas_id', $coaKasId)
            ->whereDate('tanggal', '<=', $sampaiTanggal)
            ->sum('jumlah');

        return ($totalMasuk + $mutasiMasuk) - $totalKeluar;
    }

    /**
     * @param  array<string, mixed>  $filter
     */
    public function queryBkuMasuk(array $filter): Builder
    {
        $cari = trim((string) ($filter['cari'] ?? ''));

        return DB::table('v_bku_kas_masuk')
            ->when(! empty($filter['tanggal_awal']), fn ($q) => $q->whereDate('tanggal', '>=', $filter['tanggal_awal']))
            ->when(! empty($filter['tanggal_akhir']), fn ($q) => $q->whereDate('tanggal', '<=', $filter['tanggal_akhir']))
            ->when(! empty($filter['dana_kelompok_id']), fn ($q) => $q->where('dana_kelompok_id', (int) $filter['dana_kelompok_id']))
            ->when(! empty($filter['metode_bayar_id']), fn ($q) => $q->where('metode_bayar_id', (int) $filter['metode_bayar_id']))
            ->when(isset($filter['rekening_id']) && $filter['rekening_id'] !== '', function ($q) use ($filter): void {
                if ($filter['rekening_id'] === 'tunai') {
                    $q->whereNull('rekening_id');
                } else {
                    $q->where('rekening_id', (int) $filter['rekening_id']);
                }
            })
            ->when($cari !== '', function ($q) use ($cari): void {
                $q->where(function ($sub) use ($cari): void {
                    $sub->where('nomor_transaksi', 'ilike', "%{$cari}%")
                        ->orWhere('nomor_kwitansi', 'ilike', "%{$cari}%")
                        ->orWhere('nama_muzakki', 'ilike', "%{$cari}%")
                        ->orWhere('nama_sumber_dana', 'ilike', "%{$cari}%")
                        ->orWhere('keterangan', 'ilike', "%{$cari}%");
                });
            });
    }

    /**
     * @param  array<string, mixed>  $filter
     */
    public function queryBkuKeluar(array $filter, bool $hanyaMutasi = false): Builder
    {
        $cari = trim((string) ($filter['cari'] ?? ''));

        return DB::table('v_bku_kas_keluar')
            ->where('adalah_mutasi', $hanyaMutasi)
            ->when(! empty($filter['tanggal_awal']), fn ($q) => $q->whereDate('tanggal', '>=', $filter['tanggal_awal']))
            ->when(! empty($filter['tanggal_akhir']), fn ($q) => $q->whereDate('tanggal', '<=', $filter['tanggal_akhir']))
            ->when(! empty($filter['dana_kelompok_id']), fn ($q) => $q->where('dana_kelompok_id', (int) $filter['dana_kelompok_id']))
            ->when(! empty($filter['metode_bayar_id']), fn ($q) => $q->where('metode_bayar_id', (int) $filter['metode_bayar_id']))
            ->when(! empty($filter['jenis_keluar']), fn ($q) => $q->where('jenis_keluar', $filter['jenis_keluar']))
            ->when(isset($filter['rekening_id']) && $filter['rekening_id'] !== '', function ($q) use ($filter): void {
                if ($filter['rekening_id'] === 'tunai') {
                    $q->whereNull('rekening_id');
                } else {
                    $q->where('rekening_id', (int) $filter['rekening_id']);
                }
            })
            ->when($cari !== '', function ($q) use ($cari): void {
                $q->where(function ($sub) use ($cari): void {
                    $sub->where('nomor_transaksi', 'ilike', "%{$cari}%")
                        ->orWhere('pihak_terkait', 'ilike', "%{$cari}%")
                        ->orWhere('uraian', 'ilike', "%{$cari}%")
                        ->orWhere('nama_sumber_dana', 'ilike', "%{$cari}%");
                });
            });
    }

    /**
     * @param  array<string, mixed>  $filter
     * @return array{
     *   kas_masuk: Collection<int, object>,
     *   kas_keluar: Collection<int, object>,
     *   mutasi: Collection<int, object>,
     *   ringkasan: array{total_masuk: int, total_keluar: int, selisih_bersih: int, total_mutasi: int}
     * }
     */
    public function ambilRingkasanDanDaftar(array $filter): array
    {
        $queryMasuk = $this->queryBkuMasuk($filter);
        $queryKeluar = $this->queryBkuKeluar($filter, false);
        $queryMutasi = $this->queryBkuKeluar($filter, true);

        $totalMasuk = (int) (clone $queryMasuk)->sum('jumlah');
        $totalKeluar = (int) (clone $queryKeluar)->sum('jumlah');
        $totalMutasi = (int) (clone $queryMutasi)->sum('jumlah');

        $kasMasuk = $queryMasuk
            ->orderByDesc('tanggal')
            ->orderByDesc('penerimaan_item_id')
            ->limit(300)
            ->get();

        $kasKeluar = $queryKeluar
            ->orderByDesc('tanggal')
            ->orderByDesc('transaksi_id')
            ->limit(300)
            ->get();

        $mutasi = $queryMutasi
            ->orderByDesc('tanggal')
            ->orderByDesc('transaksi_id')
            ->limit(200)
            ->get();

        return [
            'kas_masuk' => $kasMasuk,
            'kas_keluar' => $kasKeluar,
            'mutasi' => $mutasi,
            'ringkasan' => [
                'total_masuk' => $totalMasuk,
                'total_keluar' => $totalKeluar,
                'selisih_bersih' => $totalMasuk - $totalKeluar,
                'total_mutasi' => $totalMutasi,
            ],
        ];
    }
}
