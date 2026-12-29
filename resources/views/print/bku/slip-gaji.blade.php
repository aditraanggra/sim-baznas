@php
  $f = fn ($n) => number_format((float) $n, 2, ',', '.');
  $b = fn ($n) => ((float) $n > 0) ? number_format((float) $n, 2, ',', '.') : '';
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<title>Slip Gaji — {{ $tanggal_teks }}</title>
<style>
  @page { size: 330mm 215mm; margin: 0; }
  * { box-sizing: border-box; }
  html { background: #e5e7eb; }
  body { margin: 0; font-family: Cambria, "Times New Roman", Times, serif; color: #000; }
  .toolbar-wrap { width: 330mm; margin: 12px auto 0; }
  .no-print { display: flex; gap: 8px; align-items: center; font: 13px Arial, sans-serif; }
  .no-print button { padding: 8px 18px; border-radius: 6px; border: 1px solid #ccc; background: #f3f4f6; cursor: pointer; font-size: 13px; }
  .no-print button.pri { background: #1a7a5f; border-color: #1a7a5f; color: #fff; }
  .sheet { width: 330mm; height: 215mm; margin: 10px auto; padding: 20mm 9mm 0; background: #fff; box-shadow: 0 2px 14px rgba(0,0,0,.18);
           display: grid; grid-template-columns: repeat(3, 1fr); grid-auto-rows: 130mm; gap: 0 10mm; align-content: start; overflow: hidden; page-break-after: always; }
  .sheet:last-child { page-break-after: auto; }
  .slip { border: .35mm solid #000; display: flex; flex-direction: column; height: 130mm; overflow: hidden; font-size: 8.2pt; line-height: 1.35; }
  .slip .hd { height: 20mm; border-bottom: .35mm solid #000; display: flex; align-items: center; justify-content: center; }
  .slip .hd img { max-height: 17mm; max-width: 90%; }
  .slip .hd .fb { text-align: center; font-weight: 700; font-size: 15pt; color: #14513f; line-height: 1.1; display: none; }
  .slip .hd .fb small { display: block; font-size: 6pt; color: #000; margin-top: 1mm; }
  .slip .bd { flex: 1; padding: 3mm 7mm 3mm; display: flex; flex-direction: column; }
  .slip .ttl { text-align: center; font-weight: 700; font-size: 11pt; margin: 0 0 2mm; }
  .slip table { border-collapse: collapse; width: 100%; }
  .slip td { padding: 0; vertical-align: top; font-size: 8.2pt; }
  .slip table.inf td.l { width: 18mm; }
  .slip table.inf td.c { width: 4mm; }
  .slip table.amt td.rp { width: 11mm; white-space: nowrap; }
  .slip table.amt td.n { text-align: right; width: 26mm; }
  .slip table.amt td.n.ul { border-bottom: .2mm solid #000; }
  .slip table.amt tr.bold td { font-weight: 700; }
  .slip .ttd { margin-top: auto; }
  .slip .ttd span { display: block; }
  .slip .ttd .r1, .slip .ttd .r2 { display: flex; justify-content: space-between; }
  .slip .ttd .r2 { margin-top: 12mm; }
  @media print {
    html { background: #fff; }
    .toolbar-wrap { display: none !important; }
    .sheet { margin: 0; box-shadow: none; }
  }
</style>
</head>
<body>
<div class="toolbar-wrap"><div class="no-print">
  <button class="pri" onclick="window.print()">🖨 Cetak / Simpan PDF</button>
  <button onclick="window.close()">✕ Tutup</button>
  <span>Ukuran kertas: F4 landscape (330 × 215 mm), skala 100%, margin None.</span>
</div></div>
@foreach ($chunks as $pg)
<div class="sheet">
  @foreach ($pg as $p)
    @php $ringkas = $p->hitungRingkasan(); @endphp
    <div class="slip">
      <div class="hd">
        <img src="{{ $logo_url }}" alt="BAZNAS" onerror="this.style.display='none';this.nextElementSibling.style.display='block'">
        <div class="fb">BAZNAS<small>Badan Amil Zakat Nasional<br>Kabupaten Cianjur</small></div>
      </div>
      <div class="bd">
        <div class="ttl">SLIP GAJI</div>
        <table class="inf">
          <tr><td class="l">Tanggal</td><td class="c">:</td><td>{{ $tanggal_teks }}</td></tr>
          <tr><td class="l">Nama</td><td class="c">:</td><td>{{ $p->nama }}</td></tr>
          <tr><td class="l">Jabatan</td><td class="c">:</td><td>{{ $p->jabatan }}</td></tr>
          <tr><td class="l">Divisi</td><td class="c">:</td><td>{{ $p->divisi }}</td></tr>
        </table>
        <table class="amt" style="margin-top:3mm">
          <tr><td>Gaji Pokok</td><td class="rp">: Rp</td><td class="n">{{ $f($p->gaji_pokok) }}</td></tr>
          <tr><td>Tunjangan Pensiunan</td><td class="rp">: Rp</td><td class="n">{{ $b($p->tunj_pensiun) }}</td></tr>
          <tr><td>Tunjangan Kesehatan</td><td class="rp">: Rp</td><td class="n">{{ $b($p->tunj_kes) }}</td></tr>
          <tr><td>Tunjangan Ketenagakerjaan</td><td class="rp">: Rp</td><td class="n ul">{{ $b($p->tunj_tkn) }}</td></tr>
          <tr class="bold"><td>Jumlah Kotor</td><td class="rp">: Rp</td><td class="n">{{ $f($ringkas['jumlah_kotor']) }}</td></tr>
          <tr><td colspan="3">Potongan</td></tr>
          <tr><td>BPJS Kesehatan</td><td class="rp">: Rp</td><td class="n">{{ $b($p->bpjs_kes) }}</td></tr>
          <tr><td>BPJS Ketenagakerjaan</td><td class="rp">: Rp</td><td class="n">{{ $b($p->bpjs_tkn) }}</td></tr>
          <tr><td>Zakat (2,5%)</td><td class="rp">: Rp</td><td class="n">{{ $b($p->zakat) }}</td></tr>
          <tr><td>Koperasi</td><td class="rp">: Rp</td><td class="n">{{ $b($p->koperasi) }}</td></tr>
          <tr><td>Pensiun</td><td class="rp">: Rp</td><td class="n{{ $p->pembiayaan_bjbs > 0 ? '' : ' ul' }}">{{ $b($p->pensiun) }}</td></tr>
          @if ($p->pembiayaan_bjbs > 0)
          <tr><td>Pembiayaan BJBS</td><td class="rp">: Rp</td><td class="n ul">{{ $b($p->pembiayaan_bjbs) }}</td></tr>
          @endif
          <tr class="bold"><td>Jumlah yang diterima</td><td class="rp">: Rp</td><td class="n">{{ $f($ringkas['diterima']) }}</td></tr>
        </table>
        <div class="ttd">
          <div class="r1"><span>Penerima,</span><span>Kabag PKP</span></div>
          <div class="r2"><span>{{ $p->nama }}</span><span>{{ $kabag }}</span></div>
        </div>
      </div>
    </div>
  @endforeach
</div>
@endforeach
</body>
</html>
