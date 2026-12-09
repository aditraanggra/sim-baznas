<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Stiker Label QR Aset (Batch A4)</title>
    <style>
        @page {
            size: a4 portrait;
            margin: 8mm 7mm;
        }
        * {
            box-sizing: border-box;
        }
        body {
            font-family: 'DejaVu Sans', sans-serif;
            color: #000000;
            margin: 0;
            padding: 0;
        }
        table.halaman-grid {
            width: 100%;
            border-collapse: collapse;
            table-layout: fixed;
        }
        td.sel-stiker {
            width: 33.333%;
            height: 32.5mm;
            border: 0.5pt dashed #666666;
            padding: 1.5mm;
            vertical-align: middle;
        }
        td.sel-kosong {
            width: 33.333%;
            height: 32.5mm;
            border: 0.5pt dashed #dddddd;
        }
        table.isi-stiker {
            width: 100%;
            border-collapse: collapse;
        }
        td.qr-kotak {
            width: 21.5mm;
            vertical-align: middle;
            text-align: center;
        }
        td.qr-kotak img {
            width: 20.5mm;
            height: 20.5mm;
            display: block;
            margin: 0 auto;
        }
        td.teks-kotak {
            vertical-align: middle;
            padding-left: 1.5mm;
        }
        .header-kecil {
            font-size: 5.5pt;
            font-weight: bold;
            text-transform: uppercase;
            border-bottom: 0.4pt solid #000000;
            padding-bottom: 0.6mm;
            margin-bottom: 0.8mm;
        }
        .nomor-aset {
            font-family: 'DejaVu Sans Mono', monospace;
            font-size: 6.4pt;
            font-weight: bold;
            margin-bottom: 0.7mm;
            word-break: break-all;
        }
        .nama-aset {
            font-size: 6.4pt;
            font-weight: bold;
            line-height: 1.2;
            margin-bottom: 0.8mm;
        }
        .meta-aset {
            font-size: 5.6pt;
            line-height: 1.2;
        }
        .info-kosong {
            border: 0.6pt solid #000000;
            padding: 12pt;
            text-align: center;
            font-size: 10pt;
            margin-top: 20pt;
        }
        .pecah-halaman {
            page-break-after: always;
        }
    </style>
</head>
<body>
    @if (empty($items))
        <div class="info-kosong">
            <strong>BAZNAS KABUPATEN CIANJUR</strong><br>
            Tidak ada data aset yang dipilih untuk dicetak sebagai stiker QR.
        </div>
    @else
        @foreach (array_chunk($items, 24) as $halaman)
            <table class="halaman-grid @if (! $loop->last) pecah-halaman @endif">
                @foreach (array_chunk($halaman, 3) as $baris)
                    <tr>
                        @for ($col = 0; $col < 3; $col++)
                            @if (isset($baris[$col]))
                                @php $item = $baris[$col]; @endphp
                                <td class="sel-stiker">
                                    <table class="isi-stiker">
                                        <tr>
                                            <td class="qr-kotak">
                                                <img src="{{ $item['qr_data_uri'] }}" alt="QR {{ $item['nomor_aset'] }}">
                                            </td>
                                            <td class="teks-kotak">
                                                <div class="header-kecil">BAZNAS KAB. CIANJUR</div>
                                                <div class="nomor-aset">{{ $item['nomor_aset'] }}</div>
                                                <div class="nama-aset">{{ \Illuminate\Support\Str::limit($item['nama'], 40) }}</div>
                                                <div class="meta-aset">{{ $item['kode_kategori'] }} · Th. {{ $item['tahun_perolehan'] }}</div>
                                            </td>
                                        </tr>
                                    </table>
                                </td>
                            @else
                                <td class="sel-kosong"></td>
                            @endif
                        @endfor
                    </tr>
                @endforeach
            </table>
        @endforeach
    @endif
</body>
</html>
