@php
  $themeColors = [
      'semua' => ['head1' => '#3b5573', 'head2bg' => '#eaf0f6', 'head2color' => '#3b5573', 'totalbg' => '#dce6f0', 'totalborder' => '#8aa5c2'],
      'zakat' => ['head1' => '#8a6d44', 'head2bg' => '#f7f1e5', 'head2color' => '#7a5f3a', 'totalbg' => '#efe4cf', 'totalborder' => '#c9ad7f'],
      'infak' => ['head1' => '#46705f', 'head2bg' => '#e8f1ed', 'head2color' => '#3f6656', 'totalbg' => '#d8e8e0', 'totalborder' => '#86b3a0'],
      'amil'  => ['head1' => '#5d5685', 'head2bg' => '#eeedf5', 'head2color' => '#564f7c', 'totalbg' => '#dfdcee', 'totalborder' => '#a39bc9'],
  ];
  $jenis = $filter['jenis_dana'] ?? 'semua';
  $theme = $themeColors[$jenis] ?? $themeColors['semua'];
  $labelFilter = ['semua' => 'Semua Dana', 'zakat' => 'Zakat', 'infak' => 'Infak/Sedekah', 'amil' => 'Amil'];
  $printPage = $single_mode ? 'A4 landscape' : 'A3 landscape';
  $printFont = $single_mode ? '9px' : '5.5px';
  $fmt = fn ($n) => ((int) $n === 0) ? '<span class="zero">-</span>' : number_format((int) $n, 0, ',', '.');
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <title>Laporan Penyaluran Bulanan — BKU BAZNAS</title>
  <style>
    :root {
      --c1: {{ $theme['head1'] }};
      --c2bg: {{ $theme['head2bg'] }};
      --c2fg: {{ $theme['head2color'] }};
      --tbg: {{ $theme['totalbg'] }};
      --tborder: {{ $theme['totalborder'] }};
    }
    *, *::before, *::after { box-sizing: border-box; -webkit-print-color-adjust: exact !important; print-color-adjust: exact !important; }
    @page { size: {{ $printPage }}; margin: 10mm 8mm 12mm 8mm; }
    html, body { width: 100%; background: #fff; margin: 0; padding: 12px; color: #111; font-family: Arial, sans-serif; }
    .no-print { display: flex; gap: 8px; margin-bottom: 14px; }
    .no-print button { padding: 8px 18px; border-radius: 6px; border: 1px solid #d1d5db; background: #f3f4f6; cursor: pointer; font-size: 13px; }
    .no-print button.pri { background: #1a7a5f; border-color: #1a7a5f; color: #fff; }
    #print-header { text-align: center; padding-bottom: 6mm; margin-bottom: 6mm; border-bottom: 2px solid var(--c1); }
    #print-header .ph-org      { font-size: 8px; color: #64748b; letter-spacing: 2px; text-transform: uppercase; margin: 0 0 1px; }
    #print-header .ph-logo     { font-size: 24px; font-weight: 900; color: var(--c1); letter-spacing: 6px; margin: 0; line-height: 1.1; }
    #print-header .ph-tagline  { font-size: 8px; color: #64748b; font-style: italic; margin: 1px 0 5px; }
    #print-header .ph-divider  { width: 40px; height: 2px; background: var(--c1); margin: 0 auto 5px; }
    #print-header .ph-title    { font-size: 14px; font-weight: 700; color: var(--c1); text-transform: uppercase; letter-spacing: 1px; margin: 0 0 2px; }
    #print-header .ph-subtitle { font-size: 9px; color: #475569; margin: 0 0 5px; }
    #print-header .ph-meta     { font-size: 8px; color: #64748b; margin: 0; }
    #print-header .ph-meta strong { color: var(--c1); }

    .lap-card { margin: 0 0 10mm 0; page-break-inside: avoid; }
    .lap-title { font-size: 10px; font-weight: 700; color: var(--c1); border-bottom: 2px solid var(--c1); padding: 0 0 5px; margin-bottom: 8px; text-transform: uppercase; letter-spacing: .5px; display: flex; align-items: center; gap: 8px; }
    .lap-badge { font-size: 7px; font-weight: 600; padding: 2px 7px; border-radius: 999px; background: var(--c2bg); color: var(--c2fg); text-transform: none; }

    table.lap { border-collapse: collapse; width: 100%; font-size: {{ $printFont }}; }
    table.lap thead { display: table-header-group; }
    table.lap th, table.lap td { padding: 3px 3px; border: .5px solid #cfd6df; white-space: nowrap; vertical-align: middle; }
    table.lap thead th { background: var(--c1); color: #fff; text-align: center; font-weight: 700; }
    table.lap thead tr.row-sub th { background: var(--c2bg); color: var(--c2fg); text-align: right; }
    table.lap thead tr.row-sub th.tot-m, table.lap thead tr.row-sub th.tot-d { background: var(--tbg); color: var(--c1); }
    table.lap tbody td { background: #fff; color: #111; }
    table.lap tbody td.col-no { width: 16px; text-align: center; color: #64748b; }
    table.lap tbody td.col-jenis { width: {{ $single_mode ? '160px' : '90px' }}; font-weight: 600; text-align: left; }
    table.lap tbody td.num { text-align: right; font-variant-numeric: tabular-nums; }
    table.lap tbody td.tot-m, table.lap tbody td.tot-d { background: #f6f8fb; font-weight: 700; }
    table.lap tbody tr { page-break-inside: avoid; }
    table.lap tbody tr.row-total td { background: var(--tbg); color: var(--c1); font-weight: 700; border-top: 1.5px solid var(--tborder); }
    .zero { color: #cbd3dd; font-weight: 400; }
    @media print {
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

  <div id="print-header">
    <p class="ph-org">Badan Amil Zakat Nasional</p>
    <h1 class="ph-logo">BAZNAS</h1>
    <p class="ph-tagline">Kabupaten Cianjur</p>
    <div class="ph-divider"></div>
    <h2 class="ph-title">Laporan Penyaluran Bulanan</h2>
    <p class="ph-subtitle">Buku Kas Umum &mdash; Rekapitulasi Per-Asnaf &amp; Per-Program</p>
    <p class="ph-meta">
      Periode: <strong>{{ $periode_label }}</strong> &nbsp;|&nbsp;
      Filter Dana: <strong>{{ $labelFilter[$jenis] ?? $jenis_label }}</strong> &nbsp;|&nbsp;
      Tanggal Cetak: <strong>{{ $tanggal_cetak }}</strong>
    </p>
  </div>

  @foreach ([
    ['judul' => 'Laporan Penyaluran Per-Asnaf', 'kolom' => 'Asnaf', 'rows' => $per_asnaf, 'totBulan' => $total_asnaf_per_bulan, 'grand' => $grand_asnaf],
    ['judul' => 'Laporan Penyaluran Per-Program', 'kolom' => 'Program', 'rows' => $per_program, 'totBulan' => $total_program_per_bulan, 'grand' => $grand_program],
  ] as $blok)
  <div class="lap-card">
    <div class="lap-title">
      <span>{{ $blok['judul'] }}</span>
      <span class="lap-badge">{{ $periode_label }}</span>
      <span class="lap-badge">{{ $labelFilter[$jenis] ?? $jenis_label }}</span>
    </div>
    <table class="lap">
      <thead>
        <tr>
          <th rowspan="2" class="col-no">No</th>
          <th rowspan="2" class="col-jenis" style="text-align:left">{{ $blok['kolom'] }}</th>
          @foreach ($bulan_list as $b)
            <th colspan="2">{{ $bulan_nama[$b] }}</th>
          @endforeach
          @if (! $single_mode)
            <th colspan="2">TOTAL</th>
          @endif
        </tr>
        <tr class="row-sub">
          @foreach ($bulan_list as $b)
            <th>Mustahik</th>
            <th>Dana (Rp)</th>
          @endforeach
          @if (! $single_mode)
            <th class="tot-m">Mustahik</th>
            <th class="tot-d">Dana (Rp)</th>
          @endif
        </tr>
      </thead>
      <tbody>
        @foreach ($blok['rows'] as $i => $row)
        <tr>
          <td class="col-no">{{ $i + 1 }}</td>
          <td class="col-jenis">{{ $row['label'] }}</td>
          @foreach ($bulan_list as $b)
            <td class="num">{!! $fmt($row['bulan'][$b]['mustahik']) !!}</td>
            <td class="num">{!! $fmt($row['bulan'][$b]['dana']) !!}</td>
          @endforeach
          @if (! $single_mode)
            <td class="num tot-m">{!! $fmt($row['total_mustahik']) !!}</td>
            <td class="num tot-d">{!! $fmt($row['total_dana']) !!}</td>
          @endif
        </tr>
        @endforeach
        <tr class="row-total">
          <td class="col-no"></td>
          <td class="col-jenis">JUMLAH</td>
          @foreach ($bulan_list as $b)
            <td class="num">{!! $fmt($blok['totBulan'][$b]['mustahik']) !!}</td>
            <td class="num">{!! $fmt($blok['totBulan'][$b]['dana']) !!}</td>
          @endforeach
          @if (! $single_mode)
            <td class="num tot-m">{!! $fmt($blok['grand']['mustahik']) !!}</td>
            <td class="num tot-d">{!! $fmt($blok['grand']['dana']) !!}</td>
          @endif
        </tr>
      </tbody>
    </table>
  </div>
  @endforeach

  <script>window.onload=function(){if(window.opener){setTimeout(function(){window.print();},350);}};</script>
</body>
</html>
