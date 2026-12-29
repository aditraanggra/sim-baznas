@php
  $tglLabel = $pencairan->tanggal ? $pencairan->tanggal->format('d/m/Y') : '—';
  $rp = fn ($n) => number_format((int) $n, 0, ',', '.');
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<title>Pencairan Dana — {{ $tglLabel }}</title>
<style>
  @page { size: 210mm 297mm; margin: 0; }
  * { box-sizing: border-box; }
  html { background: #e5e7eb; }
  body { font-family: Calibri, Carlito, Arial, sans-serif; font-size: 11pt; color: #000; margin: 0; }
  table, td, th { font-size: 11pt; }
  .bank-row { display: grid; grid-template-columns: 70px 165px 26px auto; align-items: baseline; justify-content: start; white-space: nowrap; }
  .bank-row .amt { text-align: left; }
  .toolbar-wrap { width: 210mm; margin: 12px auto 0; }
  .no-print { display: flex; gap: 8px; }
  .no-print button { padding: 8px 18px; border-radius: 6px; border: 1px solid #ccc; background: #f3f4f6; cursor: pointer; font-size: 13px; }
  .no-print button.pri { background: #1a7a5f; border-color: #1a7a5f; color: #fff; }
  .paper { width: 210mm; min-height: 297mm; margin: 10px auto 24px; background: #fff; padding: 14mm 16mm; box-shadow: 0 2px 14px rgba(0,0,0,.18); }
  .logo { text-align: center; margin: 4px 0 18px; }
  .logo img { height: 78px; }
  .logo .fb { font-weight: 700; font-size: 16pt; color: #14513f; display: none; }
  table.info { border-collapse: collapse; width: 100%; }
  table.info td { padding: 2.5px 0; vertical-align: top; }
  table.info td.l { width: 120px; }
  table.info td.c { width: 14px; }
  .gap { height: 14px; }
  table.grid { border-collapse: collapse; width: 100%; }
  table.grid th, table.grid td { border: 1px solid #000; padding: 3px 7px; }
  table.grid th { text-align: center; font-weight: 600; }
  .t-r { text-align: right; } .t-c { text-align: center; }
  .rp { display: flex; justify-content: space-between; gap: 14px; }
  table.sign { border-collapse: collapse; width: 100%; margin-top: 8px; table-layout: fixed; font-family: "Times New Roman", serif; }
  table.sign td { border: 1px solid #000; text-align: center; padding: 2px 4px; }
  table.sign td.sp { height: 78px; }
  @media print {
    html { background: #fff; }
    .toolbar-wrap { display: none !important; }
    .paper { margin: 0; box-shadow: none; width: 210mm; height: 297mm; min-height: 0; overflow: hidden; page-break-after: avoid; }
  }
</style>
</head>
<body>
<div class="toolbar-wrap"><div class="no-print">
  <button class="pri" onclick="window.print()">🖨 Cetak / Simpan PDF</button>
  <button onclick="window.close()">✕ Tutup</button>
</div></div>
<div class="paper">

<div class="logo">
  <img src="{{ $logo_url }}" alt="BAZNAS Kabupaten Cianjur" onerror="this.style.display='none';this.nextElementSibling.style.display='block'">
  <div class="fb">BAZNAS Kabupaten Cianjur</div>
</div>

<table class="info">
  <tr><td class="l">Nota</td><td class="c">:</td><td>{{ $pencairan->nota }}</td></tr>
  <tr><td class="l">Untuk</td><td class="c">:</td><td>{{ $pencairan->untuk }}</td></tr>
  <tr><td class="l">Dari</td><td class="c">:</td><td>{{ $pencairan->dari }}</td></tr>
  <tr><td class="l">Lampiran</td><td class="c">:</td><td>{!! nl2br(e($pencairan->lampiran ?? '')) !!}</td></tr>
  <tr><td class="l">Perihal</td><td class="c">:</td><td>{{ $pencairan->perihal }}</td></tr>
</table>

<div class="gap"></div>

<table class="info">
  <tr>
    <td class="l">Bank</td><td class="c">:</td>
    <td>
      @foreach ($banks as $bk)
        @php
          $parts = explode(' - ', (string) $bk['nama_bank'], 2);
          $bName = $parts[0];
          $bNo = $parts[1] ?? '';
        @endphp
        <div class="bank-row">
          <span>{{ $bName }}</span>
          <span>{{ $bNo }}</span>
          <span>Rp</span>
          <span class="amt">{{ $rp($bk['nominal']) }}</span>
        </div>
      @endforeach
    </td>
  </tr>
</table>

<div class="gap"></div>

<table class="info">
  <tr><td class="l">Tanggal Penarikan</td><td class="c">:</td><td>{{ $tglLabel }}</td></tr>
  <tr><td class="l">Sebesar</td><td class="c">:</td><td><strong>Rp{{ $rp($pencairan->nominal) }},00</strong></td></tr>
</table>

<div class="gap"></div>

<table class="info">
  <tr>
    <td class="l" style="vertical-align:top">Untuk</td><td class="c" style="vertical-align:top">:</td>
    <td>
      <table class="grid">
        <thead>
          <tr><th style="width:34px">No</th><th>Keterangan</th><th style="width:150px">Nominal</th><th style="width:100px">Sumber Dana</th></tr>
        </thead>
        <tbody>
          @foreach ($pencairan->items as $i => $it)
          <tr>
            <td class="t-c">{{ $i + 1 }}</td>
            <td>{{ $it->keterangan }}</td>
            <td><div class="rp"><span>Rp</span><span>{{ $rp($it->nominal) }}</span></div></td>
            <td>{{ $it->sumber_dana }}</td>
          </tr>
          @endforeach
          <tr>
            <td colspan="2" class="t-c"><strong>TOTAL</strong></td>
            <td><div class="rp"><strong>Rp</strong><strong>{{ $rp($pencairan->nominal) }}</strong></div></td>
            <td></td>
          </tr>
        </tbody>
      </table>
    </td>
  </tr>
</table>

<div class="gap"></div>

<table class="info">
  <tr><td class="l">Catatan</td><td class="c">:</td><td>{!! nl2br(e($pencairan->catatan ?? '')) !!}</td></tr>
</table>

<div class="gap"></div>

<table class="sign">
  <tr><td>Diajukan Oleh</td><td>Diperiksa</td><td>Diketahui</td><td>Disetujui</td></tr>
  <tr><td class="sp"></td><td class="sp"></td><td class="sp"></td><td class="sp"></td></tr>
  <tr><td>{{ $pencairan->diajukan_oleh }}</td><td>{{ $pencairan->diperiksa }}</td><td>{{ $pencairan->diketahui }}</td><td>{{ $pencairan->disetujui }}</td></tr>
</table>
</div>
</body>
</html>
