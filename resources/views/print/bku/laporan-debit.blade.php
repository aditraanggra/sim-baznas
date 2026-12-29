<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <title>Cetak Laporan Debit — BKU Baznas</title>
  <style>
    * { box-sizing: border-box; margin: 0; padding: 0; }
    body { font-family: Arial, sans-serif; font-size: 11pt; color: #111; padding: 24px 32px; }
    .print-header { text-align: center; margin-bottom: 20px; border-bottom: 2px solid #1a7a5f; padding-bottom: 12px; }
    .print-header h1 { font-size: 16pt; color: #14513f; }
    .print-header p  { font-size: 10pt; color: #6b7280; margin-top: 4px; }
    table { width: 100%; border-collapse: collapse; margin-top: 8px; font-size: 10pt; }
    th, td { border: 1px solid #d1d5db; padding: 6px 8px; text-align: left; }
    thead tr th {
      background: #f1f5f9; color: #374151;
      text-transform: uppercase; font-size: 11.5px; letter-spacing: .6px;
    }
    tbody tr:nth-child(even) { background: #f9fafb; }
    .total-row { background: #f0fdf4 !important; font-weight: bold; }
    .amount { color: #059669; font-weight: bold; }
    .no-print { margin-bottom: 16px; }
    @media print {
      * { -webkit-print-color-adjust: exact; print-color-adjust: exact; }
      .no-print { display: none !important; }
      body { padding: 12px; }
    }
  </style>
</head>
<body>
  <div class="no-print" style="display:flex;gap:8px">
    <button onclick="window.print()"
      style="padding:8px 20px;background:#1a7a5f;color:#fff;border:none;border-radius:6px;cursor:pointer;font-size:13px">
      🖨 Cetak / Simpan PDF
    </button>
    <button onclick="window.close()"
      style="padding:8px 16px;background:#f3f4f6;border:1px solid #d1d5db;border-radius:6px;cursor:pointer;font-size:13px">
      ✕ Tutup
    </button>
  </div>
  <div class="print-header">
    <h1>Laporan Transaksi Debit</h1>
    <p>BKU Baznas &nbsp;|&nbsp; Dicetak: {{ $dicetak_pada }}
      @if ($search !== '') &nbsp;|&nbsp; Filter: {{ $search }} @endif
      @if ($date !== '') &nbsp;|&nbsp; Tanggal: {{ $date }} @endif
    </p>
  </div>
  <table>
    <thead>
      <tr>
        <th style="width:36px">No</th>
        <th style="width:90px">Tanggal</th>
        <th style="min-width:180px">Nama</th>
        <th>Uraian</th>
        <th style="width:130px">Debit (Rp)</th>
        <th style="width:100px">Jenis Dana</th>
        <th>Keterangan</th>
      </tr>
    </thead>
    <tbody>
      @if ($rows->isEmpty())
        <tr><td colspan="7" style="text-align:center;padding:20px;color:#6b7280">Tidak ada data.</td></tr>
      @else
        @foreach ($rows as $i => $r)
        <tr>
          <td style="text-align:center">{{ $i + 1 }}</td>
          <td>{{ $r->tanggal?->format('Y-m-d') ?? '' }}</td>
          <td>{{ $r->nama }}</td>
          <td>{{ $r->uraian }}</td>
          <td class="amount">Rp {{ number_format((int) $r->debit, 0, ',', '.') }}</td>
          <td>{{ $r->jenis_dana }}</td>
          <td>{{ $r->keterangan ?: '-' }}</td>
        </tr>
        @endforeach
        <tr class="total-row">
          <td colspan="4" style="text-align:right">TOTAL</td>
          <td class="amount">Rp {{ number_format((int) $total_debit, 0, ',', '.') }}</td>
          <td colspan="2"></td>
        </tr>
      @endif
    </tbody>
  </table>
  <p style="margin-top:12px;font-size:9.5pt;color:#6b7280;text-align:right">Total {{ number_format($rows->count()) }} transaksi</p>
</body>
</html>
