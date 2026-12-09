@extends('pdf.layouts.dokumen')

@section('konten')
    <div class="judul-dokumen">LAPORAN PENYUSUTAN ASET BULANAN</div>
    <div class="nomor-dokumen">
        Periode: {{ $periode['label'] }} |
        Status Periode: {{ strtoupper($periode['status_label']) }} |
        Dicetak: {{ now()->translatedFormat('d F Y H:i') }} WIB
    </div>

    <table class="meta-tabel" style="font-size: 9pt;">
        <tr>
            <td class="label">Jumlah Aset Disusutkan</td>
            <td class="titik">:</td>
            <td><strong>{{ number_format((int) ($ringkasan['jumlah_aset'] ?? count($baris)), 0, ',', '.') }} aset</strong></td>
            <td class="label">Total Beban Penyusutan</td>
            <td class="titik">:</td>
            <td><strong>Rp {{ number_format((int) ($ringkasan['total_susut'] ?? 0), 0, ',', '.') }}</strong></td>
        </tr>
    </table>

    <table class="data-tabel" style="font-size: 8.5pt;">
        <thead>
            <tr>
                <th style="width: 4%;">No</th>
                <th style="width: 15%;">Nomor Aset</th>
                <th style="width: 21%;">Nama Aset</th>
                <th style="width: 13%;">Kategori</th>
                <th style="width: 8%;">Bulan Ke</th>
                <th class="kanan" style="width: 13%;">Perolehan (Rp)</th>
                <th class="kanan" style="width: 9%;">Beban Susut (Rp)</th>
                <th class="kanan" style="width: 9%;">Akumulasi (Rp)</th>
                <th class="kanan" style="width: 8%;">Nilai Buku (Rp)</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($baris as $idx => $item)
                <tr>
                    <td>{{ $idx + 1 }}</td>
                    <td><strong>{{ $item['nomor_aset'] }}</strong></td>
                    <td>{{ $item['nama_aset'] }}</td>
                    <td>{{ $item['kategori'] }}</td>
                    <td>{{ $item['bulan_ke'] }} / {{ $item['umur_ekonomis_bulan'] }} bln</td>
                    <td class="kanan">{{ number_format((int) $item['nilai_perolehan'], 0, ',', '.') }}</td>
                    <td class="kanan">{{ number_format((int) $item['jumlah_susut'], 0, ',', '.') }}</td>
                    <td class="kanan">{{ number_format((int) $item['akumulasi_setelah'], 0, ',', '.') }}</td>
                    <td class="kanan"><strong>{{ number_format((int) $item['nilai_buku_setelah'], 0, ',', '.') }}</strong></td>
                </tr>
            @empty
                <tr>
                    <td colspan="9" style="text-align: center; padding: 12pt;">Belum ada data perhitungan penyusutan pada periode ini.</td>
                </tr>
            @endforelse
        </tbody>
    </table>
@endsection
