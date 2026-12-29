<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <title>Laporan Transaksi Kredit — BKU BAZNAS</title>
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
    table { width: 100%; border-collapse: collapse; font-size: 9px; }
    thead { display: table-header-group; }
    tr { page-break-inside: avoid; break-inside: avoid; }
    th, td { border: 1px solid #000; padding: 3px 5px; vertical-align: top; }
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
    <h2>LAPORAN TRANSAKSI KREDIT — BKU BAZNAS</h2>
    <p>{{ $subjudul }}</p>
  </div>
  <table>
    <thead>
      <tr>
        <th>No</th>
        <th>Tanggal</th>
        <th>Pemohon</th>
        <th>Penerima</th>
        <th>Uraian</th>
        <th>Kredit (Rp)</th>
        <th>Jenis Dana</th>
        <th>Program</th>
        <th>Akun Keuangan</th>
        <th>PM Org</th>
        <th>PM Lbg</th>
      </tr>
    </thead>
    <tbody>
      @forelse ($rows as $i => $r)
        @php
          $isPindah = strtoupper(trim((string) $r->program)) === 'PINDAH BUKU';
          $akun = $isPindah ? ('Bank: '.$r->nama_bank) : $r->akun_keuangan;
        @endphp
        <tr>
          <td class="c">{{ $i + 1 }}</td>
          <td class="c">{{ $r->tanggal?->format('d/m/Y') ?? '—' }}</td>
          <td>{{ $r->pemohon }}</td>
          <td>{{ $r->penerima }}</td>
          <td>{{ $r->uraian }}</td>
          <td class="r">Rp {{ number_format((int) $r->kredit, 0, ',', '.') }}</td>
          <td>{{ $isPindah ? 'Pindah Buku' : $r->jenis_dana }}</td>
          <td>{{ $r->program }}</td>
          <td>{{ $akun }}</td>
          <td class="c">{{ $r->pm_orang > 0 ? $r->pm_orang : '-' }}</td>
          <td class="c">{{ ($r->pm_lembaga !== '' && $r->pm_lembaga !== '0') ? $r->pm_lembaga : '-' }}</td>
        </tr>
      @empty
        <tr><td colspan="11" class="c" style="padding:12px">Tidak ada data.</td></tr>
      @endforelse
      <tr class="row-total">
        <td colspan="5" class="r">TOTAL KREDIT</td>
        <td class="r">Rp {{ number_format((int) $total_kredit, 0, ',', '.') }}</td>
        <td colspan="5"></td>
      </tr>
    </tbody>
  </table>
  <script>window.onload=function(){if(window.opener){setTimeout(function(){window.print();},350);}};</script>
</body>
</html>
