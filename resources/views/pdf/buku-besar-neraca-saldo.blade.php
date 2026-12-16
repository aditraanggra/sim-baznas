@extends('pdf.layouts.dokumen')

@section('konten')
    <div class="judul-dokumen">{{ $judul_dokumen }}</div>
    <div class="nomor-dokumen">
        Periode: {{ $tanggal_awal }} s.d. {{ $tanggal_akhir }}
        @if (! empty($sub_judul))
            | {{ $sub_judul }}
        @endif
    </div>

    @if ($mode === 'buku_besar')
        <table class="meta-tabel" style="font-size: 9pt; margin-top: 8pt;">
            <tr>
                <td class="label" style="width: 18%;">Akun COA</td>
                <td class="titik">:</td>
                <td style="width: 34%;"><strong>{{ $buku_besar['coa']->kode }} - {{ $buku_besar['coa']->nama }}</strong></td>
                <td class="label" style="width: 18%;">Saldo Awal</td>
                <td class="titik">:</td>
                <td><strong>Rp {{ number_format((int) $buku_besar['saldo_awal'], 0, ',', '.') }}</strong></td>
            </tr>
            <tr>
                <td class="label">Posisi Normal</td>
                <td class="titik">:</td>
                <td>{{ ucfirst($buku_besar['coa']->posisi_normal) }}</td>
                <td class="label">Saldo Akhir</td>
                <td class="titik">:</td>
                <td><strong>Rp {{ number_format((int) $buku_besar['saldo_akhir'], 0, ',', '.') }}</strong></td>
            </tr>
        </table>

        <table class="data-tabel" style="font-size: 8pt; margin-top: 8pt;">
            <thead>
                <tr>
                    <th style="width: 10%;">Tanggal</th>
                    <th style="width: 18%;">Nomor Jurnal</th>
                    <th style="width: 14%;">Kelompok Dana</th>
                    <th style="width: 28%;">Uraian Transaksi</th>
                    <th class="kanan" style="width: 10%;">Debit (Rp)</th>
                    <th class="kanan" style="width: 10%;">Kredit (Rp)</th>
                    <th class="kanan" style="width: 10%;">Saldo (Rp)</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($buku_besar['mutasi'] as $m)
                    <tr>
                        <td>{{ $m['tanggal'] }}</td>
                        <td>{{ $m['nomor_jurnal'] }}</td>
                        <td>{{ $m['nama_kelompok'] }}</td>
                        <td>{{ $m['uraian'] }}</td>
                        <td class="kanan">{{ $m['debit'] > 0 ? number_format((int) $m['debit'], 0, ',', '.') : '-' }}</td>
                        <td class="kanan">{{ $m['kredit'] > 0 ? number_format((int) $m['kredit'], 0, ',', '.') : '-' }}</td>
                        <td class="kanan"><strong>{{ number_format((int) $m['saldo_berjalan'], 0, ',', '.') }}</strong></td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" style="text-align: center; padding: 10pt;">Tidak ada mutasi jurnal posted pada rentang tanggal ini.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    @else
        <table class="data-tabel" style="font-size: 7.8pt; margin-top: 8pt;">
            <thead>
                <tr>
                    <th style="width: 10%;">Kode COA</th>
                    <th style="width: 28%;">Nama Akun</th>
                    <th class="kanan" style="width: 10%;">Awal Debit</th>
                    <th class="kanan" style="width: 10%;">Awal Kredit</th>
                    <th class="kanan" style="width: 10%;">Mutasi Debit</th>
                    <th class="kanan" style="width: 10%;">Mutasi Kredit</th>
                    <th class="kanan" style="width: 11%;">Akhir Debit</th>
                    <th class="kanan" style="width: 11%;">Akhir Kredit</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($neraca_saldo['baris'] as $b)
                    <tr>
                        <td>{{ $b['kode'] }}</td>
                        <td>{{ $b['nama'] }}</td>
                        <td class="kanan">{{ number_format((int) $b['saldo_awal_debit'], 0, ',', '.') }}</td>
                        <td class="kanan">{{ number_format((int) $b['saldo_awal_kredit'], 0, ',', '.') }}</td>
                        <td class="kanan">{{ number_format((int) $b['mutasi_debit'], 0, ',', '.') }}</td>
                        <td class="kanan">{{ number_format((int) $b['mutasi_kredit'], 0, ',', '.') }}</td>
                        <td class="kanan">{{ number_format((int) $b['saldo_akhir_debit'], 0, ',', '.') }}</td>
                        <td class="kanan">{{ number_format((int) $b['saldo_akhir_kredit'], 0, ',', '.') }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="8" style="text-align: center; padding: 10pt;">Belum ada jurnal berstatus posted untuk periode ini.</td>
                    </tr>
                @endforelse
                <tr>
                    <td colspan="2" style="text-align: right;"><strong>TOTAL</strong></td>
                    <td class="kanan"><strong>{{ number_format((int) $neraca_saldo['total']['saldo_awal_debit'], 0, ',', '.') }}</strong></td>
                    <td class="kanan"><strong>{{ number_format((int) $neraca_saldo['total']['saldo_awal_kredit'], 0, ',', '.') }}</strong></td>
                    <td class="kanan"><strong>{{ number_format((int) $neraca_saldo['total']['mutasi_debit'], 0, ',', '.') }}</strong></td>
                    <td class="kanan"><strong>{{ number_format((int) $neraca_saldo['total']['mutasi_kredit'], 0, ',', '.') }}</strong></td>
                    <td class="kanan"><strong>{{ number_format((int) $neraca_saldo['total']['saldo_akhir_debit'], 0, ',', '.') }}</strong></td>
                    <td class="kanan"><strong>{{ number_format((int) $neraca_saldo['total']['saldo_akhir_kredit'], 0, ',', '.') }}</strong></td>
                </tr>
            </tbody>
        </table>
    @endif
@endsection
