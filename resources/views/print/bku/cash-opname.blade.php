@php
  $kertas = [
      ['nom' => 1000,   'qty' => (int) $opname->kertas_1000],
      ['nom' => 2000,   'qty' => (int) $opname->kertas_2000],
      ['nom' => 5000,   'qty' => (int) $opname->kertas_5000],
      ['nom' => 10000,  'qty' => (int) $opname->kertas_10000],
      ['nom' => 20000,  'qty' => (int) $opname->kertas_20000],
      ['nom' => 50000,  'qty' => (int) $opname->kertas_50000],
      ['nom' => 75000,  'qty' => 0],
      ['nom' => 100000, 'qty' => (int) $opname->kertas_100000],
  ];
  $logam = [
      ['nom' => 1000, 'qty' => (int) $opname->logam_1000],
      ['nom' => 500,  'qty' => (int) $opname->logam_500],
      ['nom' => 200,  'qty' => (int) $opname->logam_200],
      ['nom' => 100,  'qty' => (int) $opname->logam_100],
  ];
  $totalKertas = (int) $opname->total_kertas;
  $totalLogam  = (int) $opname->total_logam;
  $totalTunai  = (int) $opname->total_tunai;
  $saldoAkhir  = (int) $opname->saldo_accounting;
  $selisih     = (int) $opname->selisih;
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <title>Cetak Cash Opname</title>
  <style>
    * { margin: 0; padding: 0; box-sizing: border-box; }

    body {
      font-family: Arial, sans-serif;
      font-size: 11px;
      color: #000;
      background: #fff;
    }

    .page {
      width: 210mm;
      min-height: 297mm;
      margin: 0 auto;
      padding: 14mm 14mm 20mm 14mm;
    }

    .header {
      text-align: center;
      margin-bottom: 22px;
    }
    .header .logo {
      display: block;
      margin: 0 auto 4px;
      height: 60px;
      width: auto;
    }
    .header .org {
      font-size: 14px;
      font-weight: bold;
      letter-spacing: 0.5px;
    }
    .header .tanggal {
      font-size: 11px;
    }

    table {
      width: 100%;
      border-collapse: collapse;
      margin-top: 8px;
    }

    th, td {
      border: 1px solid #000;
      padding: 3px 6px;
      vertical-align: middle;
    }

    thead th {
      background: #fff;
      font-weight: bold;
      text-align: center;
    }

    .col-no    { width: 7%; text-align: center; }
    .col-nom   { width: 38%; }
    .col-qty   { width: 20%; text-align: center; }
    .col-total { width: 25%; text-align: right; }

    td.indent  { padding-left: 20px; }
    td.right   { text-align: right; }
    td.center  { text-align: center; }
    td.bold    { font-weight: bold; }

    tr.group-header td {
      font-weight: bold;
      background: #fff;
    }

    tr.subtotal td {
      font-weight: bold;
      border-top: 1px solid #000;
    }

    tr.grand-total td {
      font-weight: bold;
      font-size: 12px;
    }

    tr.selisih td {
      font-weight: bold;
      font-size: 12px;
      color: {{ $selisih >= 0 ? '#000' : '#c00' }};
    }

    .no-border { border: none !important; }

    .ttd-section {
      margin-top: 24px;
      width: 100%;
    }

    .ttd-date {
      text-align: right;
      margin-bottom: 6px;
      font-size: 11px;
    }

    .ttd-grid {
      display: flex;
      justify-content: space-between;
      gap: 12px;
    }

    .ttd-box {
      flex: 1;
      text-align: center;
    }

    .ttd-label {
      font-size: 11px;
      margin-bottom: 48px;
    }

    .ttd-name {
      font-weight: bold;
      font-size: 11px;
      border-top: 1px solid #000;
      padding-top: 2px;
      margin-top: 2px;
    }

    .ttd-box .ttd-name {
      width: 55%;
      min-width: 150px;
      margin: 2px auto 0;
    }

    .ttd-jabatan {
      font-size: 10px;
    }

    .ttd-mengetahui {
      text-align: center;
      margin-top: 16px;
    }

    .ttd-mengetahui .ttd-label {
      margin-bottom: 48px;
    }

    .print-btn {
      display: block;
      margin: 16px auto;
      padding: 8px 24px;
      background: #1d4ed8;
      color: #fff;
      border: none;
      border-radius: 4px;
      font-size: 13px;
      cursor: pointer;
    }

    @media print {
      * { -webkit-print-color-adjust: exact; print-color-adjust: exact; }
      .no-print { display: none !important; }
      body { background: #fff; }
      .page {
        width: 100%;
        min-height: unset;
        padding: 10mm 12mm 16mm 12mm;
        margin: 0;
      }
      table { page-break-inside: auto; }
      tr { page-break-inside: avoid; }
    }
  </style>
</head>
<body>

<div class="no-print" style="text-align:center;padding:12px;">
  <button class="print-btn" onclick="window.print()">&#128438; Cetak</button>
</div>

<div class="page">

  <div class="header">
    <img src="{{ $logo_url }}" alt="Logo BAZNAS Cianjur" class="logo" onerror="this.style.display='none'">
    <div class="org">BAZNAS KABUPATEN CIANJUR</div>
    <div class="tanggal">{{ $tanggal_lengkap }}</div>
  </div>

  <table>
    <thead>
      <tr>
        <th class="col-no">No.</th>
        <th class="col-nom">Nominal / Pecahan</th>
        <th class="col-qty">Jumlah</th>
        <th class="col-total">Total</th>
      </tr>
    </thead>
    <tbody>

      <tr class="group-header">
        <td class="center bold">1</td>
        <td class="bold">Uang Kertas</td>
        <td></td>
        <td></td>
      </tr>
      @foreach ($kertas as $k)
        @php $sub = $k['nom'] * $k['qty']; @endphp
        <tr>
          <td></td>
          <td class="indent">{{ number_format($k['nom'], 1, '.', '') }}</td>
          <td class="center">{{ $k['qty'] > 0 ? $k['qty'] : ($k['qty'] === 0 ? '0' : '') }}</td>
          <td class="right">{{ $k['qty'] > 0 ? number_format($sub, 0, ',', '.') : '-' }}</td>
        </tr>
      @endforeach
      <tr class="subtotal">
        <td></td>
        <td class="bold">Jumlah Uang Kertas</td>
        <td></td>
        <td class="right bold">{{ number_format($totalKertas, 0, ',', '.') }}</td>
      </tr>

      <tr class="group-header">
        <td class="center bold">2</td>
        <td class="bold">Uang Logam</td>
        <td></td>
        <td></td>
      </tr>
      @foreach ($logam as $l)
        @php $sub = $l['nom'] * $l['qty']; @endphp
        <tr>
          <td></td>
          <td class="indent">{{ number_format($l['nom'], 1, '.', '') }}</td>
          <td class="center">{{ $l['qty'] > 0 ? $l['qty'] : '0' }}</td>
          <td class="right">{{ $l['qty'] > 0 ? number_format($sub, 0, ',', '.') : '-' }}</td>
        </tr>
      @endforeach
      <tr class="subtotal">
        <td></td>
        <td class="bold">Jumlah Uang Logam</td>
        <td></td>
        <td class="right bold">{{ $totalLogam > 0 ? number_format($totalLogam, 0, ',', '.') : '-' }}</td>
      </tr>

      <tr class="grand-total" style="background:#f0f0f0;">
        <td class="center bold">3</td>
        <td class="bold">Total Uang Kas</td>
        <td></td>
        <td class="right bold">{{ number_format($totalTunai, 2, ',', '.') }}</td>
      </tr>

      <tr class="grand-total" style="background:#f0f0f0;">
        <td class="center bold">4</td>
        <td class="bold">Total Uang Versi Accounting</td>
        <td></td>
        <td class="right bold">{{ number_format($saldoAkhir, 2, ',', '.') }}</td>
      </tr>

      <tr class="selisih" style="background:#f0f0f0;">
        <td class="center bold">5</td>
        <td class="bold">SELISIH</td>
        <td></td>
        <td class="right bold" style="color:{{ $selisih >= 0 ? '#000' : '#c00' }}">
          {{ number_format(abs($selisih), 0, ',', '.') }}
        </td>
      </tr>

    </tbody>
  </table>

  <div class="ttd-section">
    <div class="ttd-date">{{ $tanggal_lengkap }}</div>

    <div class="ttd-grid">
      <div class="ttd-box">
        <div class="ttd-label">Diperiksa Oleh</div>
        <div class="ttd-name">{{ $penandatangan['diperiksa_nama'] }}</div>
        <div class="ttd-jabatan">{{ $penandatangan['diperiksa_jabatan'] }}</div>
      </div>
      <div class="ttd-box">
        <div class="ttd-label">Dibuat Oleh</div>
        <div class="ttd-name">{{ $penandatangan['dibuat_nama'] }}</div>
        <div class="ttd-jabatan">{{ $penandatangan['dibuat_jabatan'] }}</div>
      </div>
    </div>

    <div class="ttd-mengetahui">
      <div class="ttd-label">Mengetahui</div>
      <div style="display:inline-block;text-align:center;">
        <div class="ttd-name">{{ $penandatangan['mengetahui_nama'] }}</div>
        <div class="ttd-jabatan">{{ $penandatangan['mengetahui_jabatan'] }}</div>
      </div>
    </div>
  </div>

</div>

<script>
  if (window.opener) {
    window.onload = function() {
      setTimeout(function() { window.print(); }, 500);
    };
  }
</script>
</body>
</html>
