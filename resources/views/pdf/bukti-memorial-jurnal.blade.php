@extends('pdf.layouts.dokumen')

@section('konten')
    <div class="judul-dokumen">BUKTI MEMORIAL JURNAL AKUNTANSI</div>
    <div class="nomor-dokumen">
        Nomor: {{ $jurnal->nomor }}
        | Tanggal: {{ $jurnal->tanggal?->locale('id')->translatedFormat('d F Y') }}
    </div>

    <table class="meta-tabel" style="font-size: 9pt; margin-top: 8pt;">
        <tr>
            <td class="label" style="width: 22%;">Sumber Jurnal</td>
            <td class="titik">:</td>
            <td style="width: 30%;">{{ ucfirst(str_replace('_', ' ', $jurnal->sumber)) }}</td>
            <td class="label" style="width: 18%;">Status</td>
            <td class="titik">:</td>
            <td><strong>{{ strtoupper($jurnal->status) }}</strong></td>
        </tr>
        <tr>
            <td class="label">Periode Akuntansi</td>
            <td class="titik">:</td>
            <td>{{ $jurnal->periode?->labelPeriode() ?? '-' }}</td>
            <td class="label">Referensi Sumber</td>
            <td class="titik">:</td>
            <td>{{ $jurnal->ref_tabel ? "{$jurnal->ref_tabel} #{$jurnal->ref_id}" : '-' }}</td>
        </tr>
        <tr>
            <td class="label">Keterangan</td>
            <td class="titik">:</td>
            <td colspan="4">{{ $jurnal->keterangan }}</td>
        </tr>
    </table>

    <table class="data-tabel" style="font-size: 8.5pt; margin-top: 10pt;">
        <thead>
            <tr>
                <th style="width: 5%;">No</th>
                <th style="width: 12%;">Kode COA</th>
                <th style="width: 28%;">Nama Akun</th>
                <th style="width: 15%;">Kelompok Dana</th>
                <th style="width: 16%;">Uraian</th>
                <th class="kanan" style="width: 12%;">Debit (Rp)</th>
                <th class="kanan" style="width: 12%;">Kredit (Rp)</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($jurnal->details as $idx => $d)
                <tr>
                    <td>{{ $idx + 1 }}</td>
                    <td><strong>{{ $d->coa?->kode ?? '-' }}</strong></td>
                    <td>{{ $d->coa?->nama ?? '-' }}</td>
                    <td>{{ $d->danaKelompok?->nama ?? 'Umum' }}</td>
                    <td>{{ $d->uraian ?? '-' }}</td>
                    <td class="kanan">{{ $d->debit > 0 ? number_format((int) $d->debit, 0, ',', '.') : '-' }}</td>
                    <td class="kanan">{{ $d->kredit > 0 ? number_format((int) $d->kredit, 0, ',', '.') : '-' }}</td>
                </tr>
            @endforeach
            <tr>
                <td colspan="5" style="text-align: right;"><strong>TOTAL</strong></td>
                <td class="kanan"><strong>{{ number_format((int) $jurnal->total_debit, 0, ',', '.') }}</strong></td>
                <td class="kanan"><strong>{{ number_format((int) $jurnal->total_kredit, 0, ',', '.') }}</strong></td>
            </tr>
        </tbody>
    </table>

    <table class="ttd-tabel" style="margin-top: 18pt;">
        <tr>
            <td class="ttd-kolom">
                <div class="ttd-jabatan">Dibuat Oleh,</div>
                <div class="ttd-ruang"></div>
                <div class="ttd-nama">{{ $jurnal->dibuatOleh?->name ?? '-' }}</div>
            </td>
            <td class="ttd-kolom">
                <div class="ttd-jabatan">Diperiksa dan Di-posting Oleh,</div>
                <div class="ttd-ruang"></div>
                <div class="ttd-nama">{{ $jurnal->dipostingOleh?->name ?? 'Belum Di-posting' }}</div>
            </td>
        </tr>
    </table>
@endsection
