@extends('pdf.layouts.dokumen')

@section('konten')
    <div class="judul-dokumen">{{ $judul_bku }}</div>
    <div class="nomor-dokumen">
        Periode: {{ $periode_label }} | Dicetak: {{ now()->timezone('Asia/Jakarta')->translatedFormat('d F Y H:i') }} WIB
    </div>

    <table class="meta-tabel" style="font-size: 9pt; margin-top: 8pt;">
        <tr>
            <td class="label" style="width: 20%;">Jumlah Baris</td>
            <td class="titik">:</td>
            <td style="width: 30%;">{{ number_format(count($items), 0, ',', '.') }} transaksi</td>
            <td class="label" style="width: 20%;">Total Nominal</td>
            <td class="titik">:</td>
            <td><strong>Rp {{ number_format((int) $total_nominal, 0, ',', '.') }}</strong></td>
        </tr>
    </table>

    <table class="data-tabel" style="font-size: 8pt; margin-top: 8pt;">
        <thead>
            <tr>
                <th style="width: 4%;">No</th>
                <th style="width: 10%;">Tanggal</th>
                <th style="width: 16%;">Nomor Dokumen</th>
                <th style="width: 18%;">{{ $jenis_tab === 'masuk' ? 'Muzakki / Penyetor' : 'Penerima / Mustahik' }}</th>
                <th style="width: 15%;">Kelompok / Sumber Dana</th>
                <th style="width: 15%;">Kas / Rekening</th>
                <th style="width: 12%;">Keterangan</th>
                <th class="kanan" style="width: 10%;">Nominal (Rp)</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($items as $idx => $row)
                <tr>
                    <td>{{ $idx + 1 }}</td>
                    <td>{{ \Carbon\Carbon::parse($row->tanggal)->format('d/m/Y') }}</td>
                    <td>{{ $row->nomor_transaksi ?? ($row->nomor_kwitansi ?? '-') }}</td>
                    <td>{{ $jenis_tab === 'masuk' ? $row->nama_muzakki : $row->pihak_terkait }}</td>
                    <td>{{ $row->nama_kelompok }}{{ ! empty($row->nama_sumber_dana) ? ' / '.$row->nama_sumber_dana : '' }}</td>
                    <td>{{ $row->nama_rekening }}</td>
                    <td>{{ $jenis_tab === 'masuk' ? $row->keterangan : $row->uraian }}</td>
                    <td class="kanan"><strong>{{ number_format((int) $row->jumlah, 0, ',', '.') }}</strong></td>
                </tr>
            @empty
                <tr>
                    <td colspan="8" style="text-align: center; padding: 12pt;">Tidak ada transaksi pada periode filter yang dipilih.</td>
                </tr>
            @endforelse
        </tbody>
    </table>
@endsection
