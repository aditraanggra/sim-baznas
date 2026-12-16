<?php

namespace App\Services\Keuangan;

use App\Models\PosisiKeuanganItem;
use App\Models\PosisiKeuanganLaporan;
use Carbon\Carbon;

class PosisiKeuanganManualService
{
    /**
     * @return list<array{uraian: string, nominal: int}>
     */
    public static function defaultItemPenerimaan(): array
    {
        return [
            ['uraian' => 'ZIS OPD', 'nominal' => 0],
            ['uraian' => 'ZIS BUMD', 'nominal' => 0],
            ['uraian' => 'ZIS Kantor Kecamatan', 'nominal' => 0],
            ['uraian' => 'ZIS Kementerian Agama', 'nominal' => 0],
            ['uraian' => 'ZIS UPZ Kecamatan', 'nominal' => 0],
            ['uraian' => 'ZIS Retail Perorangan/Badan', 'nominal' => 0],
            ['uraian' => 'Hibah APBD/Hibah Peny/Bagi hasil/Lainnya', 'nominal' => 0],
        ];
    }

    /**
     * @return list<array{uraian: string, nominal: int}>
     */
    public static function defaultItemPengeluaran(): array
    {
        return [
            ['uraian' => 'Pendistribusian', 'nominal' => 0],
            ['uraian' => 'Pendayagunaan', 'nominal' => 0],
            ['uraian' => 'Belanja Pegawai (Gaji, Tunjangan, Lembur)', 'nominal' => 0],
            ['uraian' => 'Belanja Operasional (Kegiatan, Perjalanan Dinas, Administrasi Umum, Pengadaan, Hak Amil UPZ)', 'nominal' => 0],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function hitungRingkasan(PosisiKeuanganLaporan $laporan): array
    {
        $laporan->loadMissing([
            'items',
            'pembuat:id,name',
            'difinalkanOleh:id,name',
            'dibukaKembaliOleh:id,name',
        ]);

        $penerimaanItems = $laporan->items
            ->where('bagian', PosisiKeuanganItem::BAGIAN_PENERIMAAN)
            ->values()
            ->map(fn (PosisiKeuanganItem $item) => [
                'id' => $item->id,
                'urutan' => (int) $item->urutan,
                'uraian' => $item->uraian,
                'nominal' => (int) $item->nominal,
            ])
            ->all();

        $pengeluaranItems = $laporan->items
            ->where('bagian', PosisiKeuanganItem::BAGIAN_PENGELUARAN)
            ->values()
            ->map(fn (PosisiKeuanganItem $item) => [
                'id' => $item->id,
                'urutan' => (int) $item->urutan,
                'uraian' => $item->uraian,
                'nominal' => (int) $item->nominal,
            ])
            ->all();

        $saldoAwal = (int) $laporan->saldo_awal;
        $jumlahPenerimaan = (int) collect($penerimaanItems)->sum('nominal');
        $jumlahPosisiKeuangan = $saldoAwal + $jumlahPenerimaan;
        $jumlahPengeluaran = (int) collect($pengeluaranItems)->sum('nominal');
        $saldoSeharusnya = $jumlahPosisiKeuangan - $jumlahPengeluaran;

        $kasBank = (int) $laporan->kas_bank;
        $kasTunai = (int) $laporan->kas_tunai;
        $jumlahSaldoDana = $kasBank + $kasTunai;
        $selisih = $saldoSeharusnya - $jumlahSaldoDana;

        $tanggalPeriode = Carbon::parse($laporan->tanggal_periode)->locale('id');
        $tanggalCutoff = Carbon::parse($laporan->tanggal_cutoff)->locale('id');

        return [
            'id' => $laporan->id,
            'uuid' => $laporan->uuid,
            'tanggal_periode' => $tanggalPeriode->toDateString(),
            'tanggal_cutoff' => $tanggalCutoff->toDateString(),
            'periode_label' => 'Periode '.$tanggalPeriode->translatedFormat('d F Y'),
            'cutoff_label_upper' => mb_strtoupper($tanggalCutoff->translatedFormat('d F Y'), 'UTF-8'),
            'status' => $laporan->status,
            'catatan' => $laporan->catatan,
            'saldo_awal' => $saldoAwal,
            'penerimaan_items' => $penerimaanItems,
            'jumlah_penerimaan' => $jumlahPenerimaan,
            'jumlah_posisi_keuangan' => $jumlahPosisiKeuangan,
            'pengeluaran_items' => $pengeluaranItems,
            'jumlah_pengeluaran' => $jumlahPengeluaran,
            'saldo_seharusnya' => $saldoSeharusnya,
            'kas_bank' => $kasBank,
            'kas_tunai' => $kasTunai,
            'jumlah_saldo_dana' => $jumlahSaldoDana,
            'selisih' => $selisih,
            'seimbang' => $selisih === 0,
            'pembuat' => $laporan->pembuat?->name ?? '-',
            'difinalkan_oleh' => $laporan->difinalkanOleh?->name,
            'difinalkan_at' => $laporan->difinalkan_at?->timezone('Asia/Jakarta')->format('d/m/Y H:i'),
            'dibuka_kembali_oleh' => $laporan->dibukaKembaliOleh?->name,
            'dibuka_kembali_at' => $laporan->dibuka_kembali_at?->timezone('Asia/Jakarta')->format('d/m/Y H:i'),
            'alasan_buka_kunci' => $laporan->alasan_buka_kunci,
        ];
    }

    /**
     * Mengambil saran saldo awal dari saldo akhir laporan non-arsip terakhir (utamakan yang final).
     *
     * @return array{id: int, tanggal_periode: string, periode_label: string, jumlah_saldo_dana: int}|null
     */
    public function saranSaldoAwalTerakhir(?int $kecualikanId = null): ?array
    {
        $acuan = PosisiKeuanganLaporan::query()
            ->when($kecualikanId !== null, fn ($q) => $q->where('id', '!=', $kecualikanId))
            ->where('status', '!=', PosisiKeuanganLaporan::STATUS_ARSIP)
            ->orderByRaw("CASE WHEN status = 'final' THEN 0 ELSE 1 END")
            ->orderByDesc('tanggal_periode')
            ->orderByDesc('id')
            ->first();

        if (! $acuan) {
            return null;
        }

        $ringkasan = $this->hitungRingkasan($acuan);

        return [
            'id' => $acuan->id,
            'tanggal_periode' => $ringkasan['tanggal_periode'],
            'periode_label' => $ringkasan['periode_label'],
            'jumlah_saldo_dana' => $ringkasan['jumlah_saldo_dana'],
        ];
    }
}
