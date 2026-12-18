@extends('pdf.layouts.dokumen')

@section('konten')
    @php
        $tampilSusut = (bool) ($sertakan_penyusutan ?? true);
    @endphp
    <div class="judul-dokumen">DAFTAR INVENTARIS ASET LEMBAGA</div>
    <div class="nomor-dokumen">
        Dicetak: {{ now()->translatedFormat('d F Y H:i') }} WIB |
        Jumlah Data: {{ number_format((int) ($ringkasan['jumlah_baris'] ?? count($items)), 0, ',', '.') }} aset
    </div>

    <table class="meta-tabel" style="font-size: 9pt;">
        @if ($tampilSusut)
            <tr>
                <td class="label">Total Nilai Perolehan</td>
                <td class="titik">:</td>
                <td><strong>Rp {{ number_format((int) ($ringkasan['total_perolehan'] ?? 0), 0, ',', '.') }}</strong></td>
                <td class="label">Total Akumulasi Penyusutan</td>
                <td class="titik">:</td>
                <td><strong>Rp {{ number_format((int) ($ringkasan['total_akumulasi'] ?? 0), 0, ',', '.') }}</strong></td>
            </tr>
            <tr>
                <td class="label">Total Nilai Buku</td>
                <td class="titik">:</td>
                <td><strong>Rp {{ number_format((int) ($ringkasan['total_nilai_buku'] ?? 0), 0, ',', '.') }}</strong></td>
                <td class="label">Filter Status</td>
                <td class="titik">:</td>
                <td>{{ ! empty($filter['status']) ? ucfirst($filter['status']) : 'Semua Status' }}</td>
            </tr>
        @else
            <tr>
                <td class="label">Total Nilai Perolehan</td>
                <td class="titik">:</td>
                <td><strong>Rp {{ number_format((int) ($ringkasan['total_perolehan'] ?? 0), 0, ',', '.') }}</strong></td>
                <td class="label">Filter Status</td>
                <td class="titik">:</td>
                <td>{{ ! empty($filter['status']) ? ucfirst($filter['status']) : 'Semua Status' }}</td>
            </tr>
        @endif
    </table>

    <table class="data-tabel" style="font-size: 8pt;">
        <thead>
            <tr>
                <th style="width: 4%;">No</th>
                <th style="width: 14%;">Nomor Aset</th>
                <th style="width: {{ $tampilSusut ? '18%' : '24%' }};">Nama &amp; Merk</th>
                <th style="width: {{ $tampilSusut ? '11%' : '13%' }};">Kategori</th>
                <th style="width: {{ $tampilSusut ? '9%' : '11%' }};">Kondisi</th>
                <th style="width: {{ $tampilSusut ? '11%' : '13%' }};">Lokasi / Bidang</th>
                <th style="width: {{ $tampilSusut ? '8%' : '9%' }};">Tgl Perolehan</th>
                <th class="kanan" style="width: {{ $tampilSusut ? '9%' : '12%' }};">Perolehan (Rp)</th>
                @if ($tampilSusut)
                    <th class="kanan" style="width: 8%;">Akum. Susut (Rp)</th>
                    <th class="kanan" style="width: 8%;">Nilai Buku (Rp)</th>
                @endif
            </tr>
        </thead>
        <tbody>
            @forelse ($items as $idx => $item)
                <tr>
                    <td>{{ $idx + 1 }}</td>
                    <td><strong>{{ $item['nomor_aset'] }}</strong></td>
                    <td>
                        {{ $item['nama'] }}
                        @if (! empty($item['merk_tipe']))
                            <br><span style="color: #444;">{{ $item['merk_tipe'] }}</span>
                        @endif
                    </td>
                    <td>{{ $item['kategori'] }}</td>
                    <td>{{ $item['kondisi'] }} ({{ ucfirst($item['status']) }})</td>
                    <td>{{ $item['lokasi'] }}@if (! empty($item['bidang'])) / {{ $item['bidang'] }}@endif</td>
                    <td>{{ $item['tanggal_perolehan_label'] }}</td>
                    <td class="kanan">{{ number_format((int) $item['nilai_perolehan'], 0, ',', '.') }}</td>
                    @if ($tampilSusut)
                        <td class="kanan">{{ number_format((int) $item['akumulasi_penyusutan'], 0, ',', '.') }}</td>
                        <td class="kanan"><strong>{{ number_format((int) $item['nilai_buku'], 0, ',', '.') }}</strong></td>
                    @endif
                </tr>
            @empty
                <tr>
                    <td colspan="{{ $tampilSusut ? 10 : 8 }}" style="text-align: center; padding: 12pt;">Tidak ada data aset sesuai filter yang dipilih.</td>
                </tr>
            @endforelse
        </tbody>
    </table>
@endsection
