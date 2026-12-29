@php
  $adalahKredit = $tipe === 'kredit';
  $judul = $adalahKredit ? 'LAPORAN KREDIT MATERAI — BKU BAZNAS' : 'LAPORAN DEBIT MATERAI — BKU BAZNAS';
  $labelTotal = $adalahKredit ? 'TOTAL KREDIT MATERAI' : 'TOTAL DEBIT MATERAI';
  $kolomPihak = $adalahKredit ? 'Pemohon' : 'Sumber';
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <title>{{ $judul }}</title>
  <style>
    * { box-sizing: border-box; margin: 0; padding: 0; }
    @page { margin: 8mm; size: A4 landscape; }
    body { font-family: Arial, sans-serif; color: #000; background: #fff; padding: 14px; }
    .no-print { display: flex; gap: 8px; margin-bottom: 14px; }
    .no-print button { padding: 8px 18px; border-radius: 6px; border: 1px solid #d1d5db; background: #f3f4f6; cursor: pointer; font-size: 13px; }
    .no-print button.pri { background: #1a7a5f; border-color: #1a7a5f; color: #fff; }
    .print-header { text-align: center; margin-bottom: 10px; }
    .print-header h2 { font-size: 13px; font-weight: 700; margin: 0 0 2px; }
    .print-header p { font-size: 10px; color: #444; margin: 0; }
    table { width: 100%; border-collapse: collapse; font-size: 10px; }
    thead { display: table-header-group; }
    tr { page-break-inside: avoid; break-inside: avoid; }
    th, td { border: 1px solid #000; padding: 4px 6px; vertical-align: top; }
    thead th { background: #1e293b; color: #fff; text-align: center; font-weight: 700; }
    .r { text-align: right; white-space: nowrap; }
    .c { text-align: center; }
    tr.row-total td { background: #f1f5f9; font-weight: 700; }
    @media print {
      * { -webkit-print-color-adjust: exact !important; print-color-adjust: exact !important; }
      body { padding: 0; }
      .no-print { display: none !important; }
    }
  </style>
</head>
<body>
  <div class="no-print">
    <button class="pri" onclick="window.print()">🖨 Cetak / Simpan PDF</button>
    <button onclick="window.close()">✕ Tutup</button>
  </div>
  <div class="print-header">
    <h2>{{ $judul }}</h2>
    <p>{{ $subjudul }}</p>
  </div>
  <table>
    <thead>
      <tr>
        <th style="width:36px">No</th>
        <th style="width:90px">Tanggal</th>
        <th>Uraian</th>
        <th style="width:160px">{{ $kolomPihak }}</th>
        <th style="width:70px">Lembar</th>
        <th style="width:120px">Harga Satuan (Rp)</th>
        <th style="width:130px">Total (Rp)</th>
      </tr>
    </thead>
    <tbody>
      @forelse ($rows as $i => $r)
        @php $pihak = $adalahKredit ? ($r->pemohon ?? '') : ($r->sumber ?? ''); @endphp
        <tr>
          <td class="c">{{ $i + 1 }}</td>
          <td class="c">{{ $r->tanggal?->format('d/m/Y') ?? '—' }}</td>
          <td>{{ $r->uraian }}</td>
          <td>{{ $pihak !== '' ? $pihak : '-' }}</td>
          <td class="c">{{ number_format((int) $r->jumlah_lembar, 0, ',', '.') }}</td>
          <td class="r">Rp {{ number_format((int) $r->harga_satuan, 0, ',', '.') }}</td>
          <td class="r">Rp {{ number_format((int) $r->total, 0, ',', '.') }}</td>
        </tr>
      @empty
        <tr><td colspan="7" class="c" style="padding:12px">Tidak ada data.</td></tr>
      @endforelse
      <tr class="row-total">
        <td colspan="4" class="r">{{ $labelTotal }}</td>
        <td class="c">{{ number_format((int) $total_lembar, 0, ',', '.') }}</td>
        <td></td>
        <td class="r">Rp {{ number_format((int) $total_rp, 0, ',', '.') }}</td>
      </tr>
    </tbody>
  </table>
  <script>window.onload=function(){if(window.opener){setTimeout(function(){window.print();},350);}};</script>
</body>
</html>
