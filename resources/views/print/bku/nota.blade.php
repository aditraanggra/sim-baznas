@php
  $ngUang = fn ($n) => number_format((float) $n, 2, ',', '.');
  $ngQty = function ($q) {
      $s = rtrim(rtrim(number_format((float) $q, 2, ',', '.'), '0'), ',');
      return $s === '' ? '0' : $s;
  };
  $adalahPendamping = $jenis === 'pendamping';
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<title>Form Pengajuan Permohonan Dana — {{ $tanggal_indo }}</title>
<style>
  @page { size: 210mm 297mm; margin: 0; }
  * { box-sizing: border-box; }
  html { background: #e5e7eb; }
  body { margin: 0; font-family: Cambria, "Times New Roman", Times, serif; font-size: 10pt; color: #000; }
  .toolbar-wrap { width: 210mm; margin: 12px auto 0; }
  .no-print { display: flex; gap: 8px; font: 13px Arial, sans-serif; }
  .no-print button { padding: 8px 18px; border-radius: 6px; border: 1px solid #ccc; background: #f3f4f6; cursor: pointer; font-size: 13px; }
  .no-print button.pri { background: #1a7a5f; border-color: #1a7a5f; color: #fff; }
  .no-print a.back { padding: 8px 18px; border-radius: 6px; border: 1px solid #ccc; background: #f3f4f6; color: #111; text-decoration: none; font-size: 13px; }
  .paper { width: 210mm; min-height: 297mm; margin: 10px auto 24px; background: #fff; padding: 14mm 16mm; box-shadow: 0 2px 14px rgba(0,0,0,.18); }
  .top { display: flex; justify-content: space-between; align-items: flex-start; }
  .top .logo img { height: 24mm; }
  .top .logo .fb { font-weight: 700; font-size: 14pt; color: #14513f; display: none; }
  table.resi { border-collapse: collapse; width: 78mm; margin-top: 3mm; }
  table.resi td { border: .3mm solid #000; padding: .6mm 1.5mm; font-size: 9.5pt; }
  table.resi td.l { width: 33mm; border-right: none; }
  table.resi td.v { border-left: none; }
  h1 { text-align: center; font-size: 11.5pt; font-weight: 700; margin: 9mm 0 6mm; letter-spacing: .1mm; }
  table.info { border-collapse: collapse; width: 100%; }
  table.info td { padding: .6mm 0; vertical-align: top; font-size: 10pt; }
  table.info td.l { width: 53mm; }
  table.info td.c { width: 2mm; }
  table.grid { border-collapse: collapse; width: 100%; margin-top: 6mm; }
  table.grid th, table.grid td { border: .3mm solid #000; padding: 1.2mm 1.6mm; font-size: 9pt; }
  table.grid th { text-align: center; font-weight: 700; line-height: 1.15; }
  table.grid td.nb { border: none; }
  table.grid td.c { text-align: center; }
  table.grid td.r { text-align: right; white-space: nowrap; }
  table.grid td.q { white-space: nowrap; }
  table.grid td.q .qq { display: flex; justify-content: space-between; gap: 2mm; }
  table.grid tr.tot td { font-weight: 700; }
  .sumber { margin-top: 6mm; display: flex; }
  .sumber .l { width: 53mm; }
  table.sign { border-collapse: collapse; width: 100%; table-layout: fixed; margin-top: 10mm; }
  @if ($adalahPendamping)
  table.sign td { border: .3mm solid #000; text-align: center; vertical-align: top; padding: 1mm .3mm; height: 25mm; font-size: 9pt; }
  @else
  table.sign td { border: .3mm solid #000; text-align: center; vertical-align: top; padding: 1mm 1mm 1mm; height: 25mm; }
  @endif
  table.sign td .hd { height: 15.5mm; }
  table.sign td .nm { text-decoration: underline; }
  table.aju { border-collapse: collapse; width: 25%; margin-top: 4mm; }
  table.aju td { border: .3mm solid #000; text-align: center; vertical-align: top; padding: 1mm; height: 25mm; }
  table.aju td .hd { height: 15.5mm; }
  table.aju td .nm { text-decoration: underline; }
  @media print {
    html { background: #fff; }
    .toolbar-wrap { display: none !important; }
    .paper { margin: 0; box-shadow: none; width: 210mm; height: 297mm; min-height: 0; overflow: hidden; page-break-after: avoid; }
  }
</style>
</head>
<body>
<div class="toolbar-wrap"><div class="no-print">
  @if ($adalahPendamping)
    <a class="back" href="{{ $url_kembali }}" onclick="if (document.referrer.indexOf('/nota/pendamping') > -1) { history.back(); return false; }">← Kembali</a>
    <button class="pri" onclick="window.print()">🖨 Cetak / Simpan PDF</button>
    @if ($boleh_kelola)
      <a class="back" href="{{ $url_edit }}">✎ Ubah</a>
    @endif
  @else
    <button class="pri" onclick="window.print()">🖨 Cetak / Simpan PDF</button>
    <button onclick="window.close()">✕ Tutup</button>
  @endif
</div></div>
<div class="paper">

<div class="top">
  <div class="logo">
    <img src="{{ $logo_url }}" alt="BAZNAS Kabupaten Cianjur" onerror="this.style.display='none';this.nextElementSibling.style.display='block'">
    <div class="fb">BAZNAS Kabupaten Cianjur</div>
  </div>
  <table class="resi">
    <tr><td class="l">No. Resi Ajuan</td><td class="v">: {{ $nota->no_resi }}</td></tr>
    <tr><td class="l">Tanggal</td><td class="v">: {{ $tanggal_indo }}</td></tr>
  </table>
</div>

<h1>FORM PENGAJUAN PERMOHONAN DANA</h1>

<table class="info">
  <tr><td class="l">Nama</td><td class="c">:</td><td>{{ $nota->nama }}</td></tr>
  <tr><td class="l">Jabatan</td><td class="c">:</td><td>{{ $nota->jabatan }}</td></tr>
  <tr><td class="l">Divisi/ Departemen</td><td class="c">:</td><td>{{ $nota->divisi }}</td></tr>
  <tr><td class="l">Asnaf</td><td class="c">:</td><td>{{ $nota->asnaf }}</td></tr>
  <tr><td class="l">Kegiatan</td><td class="c">:</td><td>{{ $nota->kegiatan }}</td></tr>
  <tr><td class="l">Waktu Pelaksanaan</td><td class="c">:</td><td>{{ $nota->waktu }}</td></tr>
</table>

<table class="grid">
  <thead>
    <tr>
      <th style="width:9mm">No</th><th>Nama Perkiraan</th><th style="width:27mm">Harga Satuan</th><th style="width:22mm">Jumlah</th>
      <th style="width:27mm">Total</th><th style="width:16mm">Nominal ACC</th><th style="width:21mm">Tanggal Cair</th><th style="width:22mm">Keterangan</th>
    </tr>
  </thead>
  <tbody>
    @foreach ($nota->items as $i => $it)
    <tr>
      <td class="c">{{ $i + 1 }}</td>
      <td>{{ $it->nama_perkiraan }}</td>
      <td class="r">{{ $ngUang($it->harga_satuan) }}</td>
      <td class="q"><div class="qq"><span>{{ $ngQty($it->jumlah) }}</span><span>{{ $it->satuan }}</span></div></td>
      <td class="r">{{ $ngUang(round((float) $it->harga_satuan * (float) $it->jumlah, 2)) }}</td>
      <td></td><td></td><td></td>
    </tr>
    @endforeach
    <tr class="tot">
      <td colspan="2" class="nb c">Total</td>
      <td></td><td></td>
      <td class="r">{{ $ngUang($nota->total) }}</td>
      <td></td>
      <td class="nb"></td><td class="nb"></td>
    </tr>
  </tbody>
</table>

<div class="sumber"><span class="l">Sumber Dana</span><span>: {{ $nota->sumber_dana }}</span></div>

<table class="sign">
  @if ($adalahPendamping)
  <colgroup><col style="width:23%"><col style="width:30%"><col style="width:22%"><col style="width:25%"></colgroup>
  @endif
  <tr>
    <td><div class="hd">Diperiksa</div><div class="nm">{{ $nota->diperiksa_nama }}</div><div>{{ $nota->diperiksa_jabatan }}</div></td>
    <td><div class="hd">Mengetahui</div><div class="nm">{{ $nota->mengetahui1_nama }}</div><div>{{ $nota->mengetahui1_jabatan }}</div></td>
    <td><div class="hd">Mengetahui</div><div class="nm">{{ $nota->mengetahui2_nama }}</div><div>{{ $nota->mengetahui2_jabatan }}</div></td>
    <td><div class="hd">Disetujui</div><div class="nm">{{ $nota->disetujui_nama }}</div><div>{{ $nota->disetujui_jabatan }}</div></td>
  </tr>
</table>
<table class="aju">
  <tr><td><div class="hd">Yang mengajukan</div><div class="nm">{{ $nota->pengaju_nama }}</div><div>{{ $nota->pengaju_jabatan }}</div></td></tr>
</table>

</div>
</body>
</html>
