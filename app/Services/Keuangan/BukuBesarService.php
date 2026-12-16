<?php

namespace App\Services\Keuangan;

use App\Models\Coa;
use App\Models\Jurnal;
use Illuminate\Support\Facades\DB;

class BukuBesarService
{
    /**
     * Menghitung buku besar satu akun hanya dari jurnal berstatus posted.
     *
     * @return array{
     *   coa: Coa,
     *   saldo_awal: int,
     *   saldo_akhir: int,
     *   total_debit: int,
     *   total_kredit: int,
     *   mutasi: list<array<string, mixed>>
     * }
     */
    public function ambilBukuBesar(int $coaId, string $tanggalAwal, string $tanggalAkhir, ?int $danaKelompokId = null): array
    {
        $coa = Coa::findOrFail($coaId);

        $awalQuery = DB::table('jurnal_detail as jd')
            ->join('jurnal as j', 'j.id', '=', 'jd.jurnal_id')
            ->where('j.status', Jurnal::STATUS_POSTED)
            ->where('jd.coa_id', $coaId)
            ->whereDate('j.tanggal', '<', $tanggalAwal)
            ->when($danaKelompokId, fn ($q) => $q->where('jd.dana_kelompok_id', $danaKelompokId))
            ->selectRaw('COALESCE(SUM(jd.debit), 0)::bigint AS debit, COALESCE(SUM(jd.kredit), 0)::bigint AS kredit')
            ->first();

        $debitAwal = (int) ($awalQuery->debit ?? 0);
        $kreditAwal = (int) ($awalQuery->kredit ?? 0);
        $saldoAwal = $coa->posisi_normal === 'debit'
            ? ($debitAwal - $kreditAwal)
            : ($kreditAwal - $debitAwal);

        $barisMutasi = DB::table('jurnal_detail as jd')
            ->join('jurnal as j', 'j.id', '=', 'jd.jurnal_id')
            ->leftJoin('dana_kelompok as dk', 'dk.id', '=', 'jd.dana_kelompok_id')
            ->where('j.status', Jurnal::STATUS_POSTED)
            ->where('jd.coa_id', $coaId)
            ->whereDate('j.tanggal', '>=', $tanggalAwal)
            ->whereDate('j.tanggal', '<=', $tanggalAkhir)
            ->when($danaKelompokId, fn ($q) => $q->where('jd.dana_kelompok_id', $danaKelompokId))
            ->orderBy('j.tanggal')
            ->orderBy('j.id')
            ->orderBy('jd.urutan')
            ->select([
                'jd.id',
                'j.id as jurnal_id',
                'j.nomor as nomor_jurnal',
                'j.tanggal',
                'j.sumber',
                'j.keterangan as keterangan_jurnal',
                'jd.uraian',
                'dk.nama as nama_kelompok',
                'jd.debit',
                'jd.kredit',
            ])
            ->get();

        $saldoBerjalan = $saldoAwal;
        $totalDebit = 0;
        $totalKredit = 0;
        $mutasi = [];

        foreach ($barisMutasi as $row) {
            $debit = (int) $row->debit;
            $kredit = (int) $row->kredit;
            $totalDebit += $debit;
            $totalKredit += $kredit;

            $saldoBerjalan += $coa->posisi_normal === 'debit'
                ? ($debit - $kredit)
                : ($kredit - $debit);

            $mutasi[] = [
                'id' => (int) $row->id,
                'jurnal_id' => (int) $row->jurnal_id,
                'nomor_jurnal' => $row->nomor_jurnal,
                'tanggal' => $row->tanggal,
                'sumber' => $row->sumber,
                'uraian' => $row->uraian ?: $row->keterangan_jurnal,
                'nama_kelompok' => $row->nama_kelompok ?? 'Umum',
                'debit' => $debit,
                'kredit' => $kredit,
                'saldo_berjalan' => $saldoBerjalan,
            ];
        }

        return [
            'coa' => $coa,
            'saldo_awal' => $saldoAwal,
            'saldo_akhir' => $saldoBerjalan,
            'total_debit' => $totalDebit,
            'total_kredit' => $totalKredit,
            'mutasi' => $mutasi,
        ];
    }

    /**
     * Neraca saldo seluruh akun detail berdasarkan jurnal posted.
     *
     * @return array{
     *   baris: list<array<string, mixed>>,
     *   total: array{
     *     saldo_awal_debit: int,
     *     saldo_awal_kredit: int,
     *     mutasi_debit: int,
     *     mutasi_kredit: int,
     *     saldo_akhir_debit: int,
     *     saldo_akhir_kredit: int
     *   }
     * }
     */
    public function ambilNeracaSaldo(string $tanggalAwal, string $tanggalAkhir, ?int $danaKelompokId = null): array
    {
        $awalPerCoa = DB::table('jurnal_detail as jd')
            ->join('jurnal as j', 'j.id', '=', 'jd.jurnal_id')
            ->where('j.status', Jurnal::STATUS_POSTED)
            ->whereDate('j.tanggal', '<', $tanggalAwal)
            ->when($danaKelompokId, fn ($q) => $q->where('jd.dana_kelompok_id', $danaKelompokId))
            ->groupBy('jd.coa_id')
            ->selectRaw('jd.coa_id, COALESCE(SUM(jd.debit), 0)::bigint AS debit, COALESCE(SUM(jd.kredit), 0)::bigint AS kredit')
            ->get()
            ->keyBy('coa_id');

        $periodePerCoa = DB::table('jurnal_detail as jd')
            ->join('jurnal as j', 'j.id', '=', 'jd.jurnal_id')
            ->where('j.status', Jurnal::STATUS_POSTED)
            ->whereDate('j.tanggal', '>=', $tanggalAwal)
            ->whereDate('j.tanggal', '<=', $tanggalAkhir)
            ->when($danaKelompokId, fn ($q) => $q->where('jd.dana_kelompok_id', $danaKelompokId))
            ->groupBy('jd.coa_id')
            ->selectRaw('jd.coa_id, COALESCE(SUM(jd.debit), 0)::bigint AS debit, COALESCE(SUM(jd.kredit), 0)::bigint AS kredit')
            ->get()
            ->keyBy('coa_id');

        $coaList = Coa::query()
            ->where('bisa_diposting', true)
            ->orderBy('urutan')
            ->orderBy('kode')
            ->get();

        $baris = [];
        $total = [
            'saldo_awal_debit' => 0,
            'saldo_awal_kredit' => 0,
            'mutasi_debit' => 0,
            'mutasi_kredit' => 0,
            'saldo_akhir_debit' => 0,
            'saldo_akhir_kredit' => 0,
        ];

        foreach ($coaList as $coa) {
            $awal = $awalPerCoa->get($coa->id);
            $mutasi = $periodePerCoa->get($coa->id);

            $netAwal = ((int) ($awal->debit ?? 0)) - ((int) ($awal->kredit ?? 0));
            $mutDebit = (int) ($mutasi->debit ?? 0);
            $mutKredit = (int) ($mutasi->kredit ?? 0);
            $netAkhir = $netAwal + ($mutDebit - $mutKredit);

            if ($netAwal === 0 && $mutDebit === 0 && $mutKredit === 0 && $netAkhir === 0) {
                continue;
            }

            $awalDebit = $netAwal > 0 ? $netAwal : 0;
            $awalKredit = $netAwal < 0 ? abs($netAwal) : 0;
            $akhirDebit = $netAkhir > 0 ? $netAkhir : 0;
            $akhirKredit = $netAkhir < 0 ? abs($netAkhir) : 0;

            $total['saldo_awal_debit'] += $awalDebit;
            $total['saldo_awal_kredit'] += $awalKredit;
            $total['mutasi_debit'] += $mutDebit;
            $total['mutasi_kredit'] += $mutKredit;
            $total['saldo_akhir_debit'] += $akhirDebit;
            $total['saldo_akhir_kredit'] += $akhirKredit;

            $baris[] = [
                'coa_id' => $coa->id,
                'kode' => $coa->kode,
                'nama' => $coa->nama,
                'tipe' => $coa->tipe,
                'posisi_normal' => $coa->posisi_normal,
                'saldo_awal_debit' => $awalDebit,
                'saldo_awal_kredit' => $awalKredit,
                'mutasi_debit' => $mutDebit,
                'mutasi_kredit' => $mutKredit,
                'saldo_akhir_debit' => $akhirDebit,
                'saldo_akhir_kredit' => $akhirKredit,
            ];
        }

        return [
            'baris' => $baris,
            'total' => $total,
        ];
    }
}
