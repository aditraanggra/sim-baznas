@extends('pdf.layouts.dokumen')

@section('konten')
    <div class="judul-dokumen">BERITA ACARA PEMERIKSAAN KAS (CASH OPNAME)</div>
    <div class="nomor-dokumen">
        Nomor: {{ $opname->nomor }} | Tanggal: {{ $opname->tanggal?->locale('id')->translatedFormat('d F Y') }}
    </div>

    <table class="meta-tabel" style="font-size: 9.5pt; margin-top: 8pt;">
        <tr>
            <td class="label" style="width: 24%;">Jenis Kas</td>
            <td class="titik">:</td>
            <td style="width: 28%;">{{ $opname->jenis_kas === 'kas_kecil' ? 'Kas Kecil' : 'Kas Tunai Bendahara' }}</td>
            <td class="label" style="width: 20%;">Status</td>
            <td class="titik">:</td>
            <td>{{ strtoupper($opname->status) }}</td>
        </tr>
        @if (\App\Services\FiturService::akuntansiAktif())
            <tr>
                <td class="label">Akun COA Kas</td>
                <td class="titik">:</td>
                <td>{{ $opname->coaKas?->kode }} - {{ $opname->coaKas?->nama }}</td>
                <td class="label">Petugas / Saksi</td>
                <td class="titik">:</td>
                <td>{{ $opname->petugas?->name ?? '-' }} / {{ $opname->saksi?->name ?? '-' }}</td>
            </tr>
        @else
            <tr>
                <td class="label">Petugas Pemeriksa</td>
                <td class="titik">:</td>
                <td>{{ $opname->petugas?->name ?? '-' }}</td>
                <td class="label">Saksi</td>
                <td class="titik">:</td>
                <td>{{ $opname->saksi?->name ?? '-' }}</td>
            </tr>
        @endif
    </table>

    <table class="data-tabel" style="font-size: 9pt; margin-top: 10pt;">
        <thead>
            <tr>
                <th style="width: 8%;">No</th>
                <th style="width: 22%;">Jenis Uang</th>
                <th class="kanan" style="width: 25%;">Nilai Pecahan (Rp)</th>
                <th class="kanan" style="width: 20%;">Jumlah Lembar/Keping</th>
                <th class="kanan" style="width: 25%;">Subtotal (Rp)</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($opname->details as $idx => $d)
                <tr>
                    <td>{{ $idx + 1 }}</td>
                    <td>{{ ucfirst($d->jenis_uang) }}</td>
                    <td class="kanan">{{ number_format((int) $d->pecahan, 0, ',', '.') }}</td>
                    <td class="kanan">{{ number_format((int) $d->jumlah_lembar, 0, ',', '.') }}</td>
                    <td class="kanan">{{ number_format((int) $d->subtotal, 0, ',', '.') }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <table class="meta-tabel" style="font-size: 9.5pt; margin-top: 10pt; border: 0.7pt solid #000; padding: 6pt;">
        <tr>
            <td class="label" style="width: 38%; padding: 4pt 8pt;">Total Saldo Fisik (Hasil Hitung Pecahan)</td>
            <td class="titik">:</td>
            <td style="padding: 4pt 8pt;"><strong>Rp {{ number_format((int) $opname->saldo_fisik, 0, ',', '.') }}</strong></td>
        </tr>
        <tr>
            <td class="label" style="padding: 4pt 8pt;">Saldo Buku (Snapshot BKU s.d. Tanggal Opname)</td>
            <td class="titik">:</td>
            <td style="padding: 4pt 8pt;"><strong>Rp {{ number_format((int) $opname->saldo_buku, 0, ',', '.') }}</strong></td>
        </tr>
        <tr>
            <td class="label" style="padding: 4pt 8pt;">Selisih (Fisik - Buku)</td>
            <td class="titik">:</td>
            <td style="padding: 4pt 8pt;">
                <strong>
                    {{ $opname->selisih < 0 ? '- ' : ($opname->selisih > 0 ? '+ ' : '') }}Rp {{ number_format(abs((int) $opname->selisih), 0, ',', '.') }}
                    ({{ $opname->selisih === 0 ? 'Cocok' : ($opname->selisih > 0 ? 'Selisih Lebih' : 'Selisih Kurang') }})
                </strong>
            </td>
        </tr>
        @if (! empty($opname->catatan))
            <tr>
                <td class="label" style="padding: 4pt 8pt;">Catatan</td>
                <td class="titik">:</td>
                <td style="padding: 4pt 8pt;">{{ $opname->catatan }}</td>
            </tr>
        @endif
    </table>

    <table class="ttd-tabel" style="margin-top: 18pt;">
        <tr>
            <td class="ttd-kolom">
                <div class="ttd-jabatan">Petugas Pemeriksa Kas,</div>
                <div class="ttd-ruang"></div>
                <div class="ttd-nama">{{ $opname->petugas?->name ?? '-' }}</div>
            </td>
            <td class="ttd-kolom">
                <div class="ttd-jabatan">Saksi Pemeriksaan,</div>
                <div class="ttd-ruang"></div>
                <div class="ttd-nama">{{ $opname->saksi?->name ?? '-' }}</div>
            </td>
        </tr>
    </table>
@endsection
