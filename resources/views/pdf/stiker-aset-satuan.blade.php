<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Stiker Aset {{ $aset['nomor_aset'] }}</title>
    <style>
        @page {
            size: 70mm 40mm;
            margin: 2mm;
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
        .kartu {
            width: 100%;
            height: 35.5mm;
            border: 0.8pt solid #000000;
            padding: 1.5mm;
        }
        table.stiker-grid {
            width: 100%;
            height: 100%;
            border-collapse: collapse;
        }
        td.kolom-qr {
            width: 26mm;
            text-align: center;
            vertical-align: middle;
            border-right: 0.5pt solid #000000;
            padding-right: 1.5mm;
        }
        td.kolom-qr img {
            width: 24mm;
            height: 24mm;
            display: block;
            margin: 0 auto;
        }
        td.kolom-info {
            vertical-align: middle;
            padding-left: 2mm;
        }
        .lembaga {
            font-size: 6pt;
            font-weight: bold;
            letter-spacing: 0.2pt;
            text-transform: uppercase;
            border-bottom: 0.5pt solid #000000;
            padding-bottom: 1mm;
            margin-bottom: 1.2mm;
        }
        .nomor {
            font-family: 'DejaVu Sans Mono', monospace;
            font-size: 7.5pt;
            font-weight: bold;
            margin-bottom: 1mm;
            word-break: break-all;
        }
        .nama {
            font-size: 7.5pt;
            font-weight: bold;
            line-height: 1.25;
            margin-bottom: 1.2mm;
        }
        .meta {
            font-size: 6.2pt;
            line-height: 1.25;
        }
    </style>
</head>
<body>
    <div class="kartu">
        <table class="stiker-grid">
            <tr>
                <td class="kolom-qr">
                    <img src="{{ $qr_data_uri }}" alt="QR Aset {{ $aset['nomor_aset'] }}">
                </td>
                <td class="kolom-info">
                    <div class="lembaga">BAZNAS KAB. CIANJUR</div>
                    <div class="nomor">{{ $aset['nomor_aset'] }}</div>
                    <div class="nama">{{ \Illuminate\Support\Str::limit($aset['nama'], 46) }}</div>
                    <div class="meta">
                        {{ $aset['kategori'] }} · Th. {{ $aset['tahun_perolehan'] }}
                        @if (! empty($aset['bidang']))
                            <br>{{ $aset['bidang'] }}
                        @endif
                    </div>
                </td>
            </tr>
        </table>
    </div>
</body>
</html>
