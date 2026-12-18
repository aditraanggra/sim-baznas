@extends('pdf.layouts.dokumen')

@section('konten')
    <div class="judul-dokumen">TANDA TERIMA PENGEMBALIAN SISA DANA BANTUAN</div>
    <div class="nomor-dokumen">
        Nomor: {{ $pengembalian->nomor ?? 'DRAFT' }}
        | Tanggal: {{ $pengembalian->tanggal?->locale('id')->translatedFormat('d F Y') }}
    </div>

    <table class="meta-tabel" style="font-size: 9pt; margin-top: 8pt;">
        <tr>
            <td class="label" style="width: 24%;">Disetor Oleh</td>
            <td class="titik">:</td>
            <td style="width: 28%;"><strong>{{ $pengembalian->penyetor }}</strong></td>
            <td class="label" style="width: 20%;">Kelompok Dana</td>
            <td class="titik">:</td>
            <td>{{ $pengembalian->danaKelompok?->nama ?? '-' }}</td>
        </tr>
        <tr>
            <td class="label">Permohonan Bantuan</td>
            <td class="titik">:</td>
            <td>{{ $pengembalian->permohonan?->nomor ?? '-' }}</td>
            <td class="label">Metode Penyetoran</td>
            <td class="titik">:</td>
            <td>{{ $pengembalian->metodeBayar?->nama ?? 'Tunai' }} (Kas Tunai Bendahara)</td>
        </tr>
        <tr>
            <td class="label">Penerima Manfaat</td>
            <td class="titik">:</td>
            <td>{{ $pengembalian->permohonan?->mustahik?->nama ?? '-' }}</td>
            <td class="label">Sumber Dana</td>
            <td class="titik">:</td>
            <td>{{ $pengembalian->sumberDana?->nama ?? '-' }}</td>
        </tr>
        <tr>
            <td class="label">Keterangan</td>
            <td class="titik">:</td>
            <td colspan="4">{{ $pengembalian->keterangan }}</td>
        </tr>
        @if ($pengembalian->catatan)
            <tr>
                <td class="label">Catatan Tambahan</td>
                <td class="titik">:</td>
                <td colspan="4">{{ $pengembalian->catatan }}</td>
            </tr>
        @endif
    </table>

    <table style="width: 100%; border-collapse: collapse; margin: 10pt 0; border: 1pt solid #000;">
        <tr>
            <td style="padding: 8pt 10pt; width: 32%; background: #f3f5f9; font-weight: bold; font-size: 11pt;">
                Rp {{ number_format((int) $pengembalian->jumlah, 0, ',', '.') }}
            </td>
            <td style="padding: 8pt 10pt; font-size: 9pt; font-style: italic;">
                Terbilang: {{ $terbilang ?? \App\Services\Terbilang::rupiah((int) $pengembalian->jumlah) }}
            </td>
        </tr>
    </table>

    <table class="ttd-tabel" style="margin-top: 12pt;">
        <tr>
            <td class="ttd-kolom">
                <div class="ttd-jabatan">Yang Menyerahkan / Penyetor,</div>
                <div class="ttd-ruang"></div>
                <div class="ttd-nama">{{ $pengembalian->penyetor }}</div>
                <div class="ttd-nip">Bidang Pendistribusian</div>
            </td>
            <td class="ttd-kolom">
                <div class="ttd-jabatan">{{ $kop['kota'] ?? 'Cianjur' }}, {{ $pengembalian->tanggal?->locale('id')->translatedFormat('d F Y') }}</div>
                <div class="ttd-jabatan">Diterima Oleh (Keuangan),</div>
                <div class="ttd-ruang"></div>
                <div class="ttd-nama">{{ $pengembalian->diterimaOleh?->name ?? '-' }}</div>
                <div class="ttd-nip">Bagian Keuangan</div>
            </td>
        </tr>
    </table>
@endsection
