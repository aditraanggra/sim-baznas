<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>{{ $judul ?? 'LAPORAN PENGELOLAAN DAN SALDO DANA (POSISI KEUANGAN)' }}</title>
    <style>
        @page {
            margin: 14mm 15mm;
        }
        body {
            font-family: 'DejaVu Sans', sans-serif;
            font-size: 9pt;
            color: #111827;
            line-height: 1.35;
            margin: 0;
        }
        .watermark-draft {
            position: fixed;
            top: 38%;
            left: 16%;
            width: 68%;
            text-align: center;
            font-size: 56pt;
            font-weight: bold;
            letter-spacing: 6pt;
            color: rgba(0, 88, 38, 0.10);
            border: 2pt solid rgba(0, 88, 38, 0.12);
            padding: 8pt 0;
            transform: rotate(-35deg);
            z-index: -1;
        }
        .header-tabel {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 10pt;
        }
        .header-tabel td {
            vertical-align: middle;
            border: none;
            padding: 0;
        }
        .header-logo {
            width: 72pt;
            text-align: left;
        }
        .header-logo img {
            width: 58pt;
            height: auto;
        }
        .header-judul-blok {
            text-align: center;
            padding-right: 40pt;
        }
        .judul-utama {
            font-size: 12pt;
            font-weight: bold;
            color: #005826;
            letter-spacing: 0.2pt;
            text-transform: uppercase;
        }
        .subjudul-periode {
            font-size: 9pt;
            color: #1F2937;
            margin-top: 3pt;
        }
        table.laporan-tabel {
            width: 100%;
            border-collapse: collapse;
        }
        table.laporan-tabel tr.seksi-bar td {
            background-color: #004E22;
            color: #FFFFFF;
            font-weight: bold;
            font-size: 8.5pt;
            padding: 5pt 8pt;
            text-transform: uppercase;
            border: none;
        }
        table.laporan-tabel tr.baris-item td {
            padding: 5.5pt 8pt;
            border-bottom: 0.6pt solid #E2E8F0;
            vertical-align: top;
        }
        table.laporan-tabel tr.baris-subtotal td {
            padding: 6pt 8pt;
            font-weight: bold;
            border-top: 1.5pt solid #005826;
            border-bottom: 0.8pt solid #94A3B8;
            background-color: #FFFFFF;
        }
        table.laporan-tabel tr.baris-total-hijau td {
            padding: 6.5pt 8pt;
            font-weight: bold;
            background-color: #DCEFD9;
            border-top: 1.2pt solid #005826;
            border-bottom: 1.2pt solid #005826;
        }
        table.laporan-tabel tr.jeda td {
            height: 10pt;
            border: none;
            padding: 0;
        }
        .kol-no {
            width: 10%;
            text-align: center;
        }
        .kol-uraian {
            width: 63%;
            text-align: left;
        }
        .kol-rp {
            width: 5%;
            text-align: left;
            white-space: nowrap;
        }
        .kol-nilai {
            width: 22%;
            text-align: right;
            white-space: nowrap;
        }
        .teks-total {
            text-transform: uppercase;
        }
    </style>
</head>
<body>
@if (! empty($draft))
    <div class="watermark-draft">DRAFT</div>
@endif

@php
    $formatAngka = function (int $nilai): string {
        if ($nilai === 0) {
            return '-';
        }
        if ($nilai < 0) {
            return '(' . number_format(abs($nilai), 0, ',', '.') . ')';
        }
        return number_format($nilai, 0, ',', '.');
    };
@endphp

<table class="header-tabel">
    <tr>
        <td class="header-logo">
            <img src="{{ $kop['logo_data_uri'] }}" alt="Logo BAZNAS">
        </td>
        <td class="header-judul-blok">
            <div class="judul-utama">LAPORAN PENGELOLAAN DAN SALDO DANA (POSISI KEUANGAN)</div>
            <div class="subjudul-periode">{{ $data['periode_label'] }}</div>
        </td>
    </tr>
</table>

<table class="laporan-tabel">
    {{-- A. SALDO AWAL --}}
    <tr class="seksi-bar">
        <td colspan="4">A. SALDO AWAL</td>
    </tr>
    <tr class="baris-item">
        <td class="kol-no">1</td>
        <td class="kol-uraian">Saldo Awal</td>
        <td class="kol-rp"><strong>Rp</strong></td>
        <td class="kol-nilai"><strong>{{ $formatAngka((int) $data['saldo_awal']) }}</strong></td>
    </tr>

    {{-- B. PENERIMAAN --}}
    <tr class="seksi-bar">
        <td colspan="4">B. PENERIMAAN PER {{ $data['cutoff_label_upper'] }}</td>
    </tr>
    @foreach ($data['penerimaan_items'] as $idx => $item)
        <tr class="baris-item">
            <td class="kol-no">{{ $idx + 1 }}</td>
            <td class="kol-uraian">{{ $item['uraian'] }}</td>
            <td class="kol-rp">Rp</td>
            <td class="kol-nilai">{{ $formatAngka((int) $item['nominal']) }}</td>
        </tr>
    @endforeach
    <tr class="baris-subtotal">
        <td class="kol-no"></td>
        <td class="kol-uraian teks-total">JUMLAH PENERIMAAN</td>
        <td class="kol-rp">Rp</td>
        <td class="kol-nilai">{{ $formatAngka((int) $data['jumlah_penerimaan']) }}</td>
    </tr>
    <tr class="baris-total-hijau">
        <td class="kol-no"></td>
        <td class="kol-uraian teks-total">JUMLAH POSISI KEUANGAN (A+B)</td>
        <td class="kol-rp">Rp</td>
        <td class="kol-nilai">{{ $formatAngka((int) $data['jumlah_posisi_keuangan']) }}</td>
    </tr>

    <tr class="jeda"><td colspan="4"></td></tr>

    {{-- C. PENGELUARAN --}}
    <tr class="seksi-bar">
        <td colspan="4">C. PENGELUARAN PER {{ $data['cutoff_label_upper'] }}</td>
    </tr>
    @foreach ($data['pengeluaran_items'] as $idx => $item)
        <tr class="baris-item">
            <td class="kol-no">{{ $idx + 1 }}</td>
            <td class="kol-uraian">{{ $item['uraian'] }}</td>
            <td class="kol-rp">Rp</td>
            <td class="kol-nilai">{{ $formatAngka((int) $item['nominal']) }}</td>
        </tr>
    @endforeach
    <tr class="baris-total-hijau">
        <td class="kol-no"></td>
        <td class="kol-uraian teks-total">JUMLAH PENGELUARAN</td>
        <td class="kol-rp">Rp</td>
        <td class="kol-nilai">{{ $formatAngka((int) $data['jumlah_pengeluaran']) }}</td>
    </tr>

    <tr class="jeda"><td colspan="4"></td></tr>

    {{-- D. SALDO DANA (POSISI KEUANGAN) --}}
    <tr class="seksi-bar">
        <td colspan="4">D. SALDO DANA (POSISI KEUANGAN)</td>
    </tr>
    <tr class="baris-item">
        <td class="kol-no">1</td>
        <td class="kol-uraian">Kas Bank</td>
        <td class="kol-rp">Rp</td>
        <td class="kol-nilai">{{ $formatAngka((int) $data['kas_bank']) }}</td>
    </tr>
    <tr class="baris-item">
        <td class="kol-no">2</td>
        <td class="kol-uraian">Kas Tunai</td>
        <td class="kol-rp">Rp</td>
        <td class="kol-nilai">{{ $formatAngka((int) $data['kas_tunai']) }}</td>
    </tr>
    <tr class="baris-total-hijau">
        <td class="kol-no"></td>
        <td class="kol-uraian teks-total">JUMLAH SALDO DANA (POSISI KEUANGAN)</td>
        <td class="kol-rp">Rp</td>
        <td class="kol-nilai">{{ $formatAngka((int) $data['jumlah_saldo_dana']) }}</td>
    </tr>
</table>
</body>
</html>
