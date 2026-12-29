<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<title>&nbsp;</title>
<style>
*{margin:0;padding:0;box-sizing:border-box}
@page{size:328mm 183mm;margin:0mm}
html{margin:0}
html,body{width:100%;height:auto;font-family:"Times New Roman",serif;font-size:13pt;background:#fff;-webkit-print-color-adjust:exact;print-color-adjust:exact;overflow:visible}
.no-print-bar{display:flex;gap:8px;padding:12px 18px;background:#f3f4f6;border-bottom:1px solid #d1d5db;font-family:Arial,sans-serif}
.no-print-bar button{padding:8px 18px;border-radius:6px;border:1px solid #ccc;background:#fff;cursor:pointer;font-size:13px;font-weight:600}
.no-print-bar button.pri{background:#1a7a5f;border-color:#1a7a5f;color:#fff}
.pg{display:flex;justify-content:center;align-items:flex-start;width:328mm;height:183mm;overflow:hidden;page-break-after:always;break-after:page}
.pg:last-child{page-break-after:auto;break-after:auto}
.kw{border:2pt solid #111;width:284mm;height:calc(152mm - 54px);zoom:1.15;display:flex;flex-direction:column;page-break-inside:avoid;break-inside:avoid;flex-shrink:0}

/* Header */
.kh{display:flex;align-items:center;padding:6px 18px;border-bottom:2pt solid #333;gap:12px;flex-shrink:0}
.khl{display:flex;align-items:center;gap:10px}
.klogo{width:74px;height:74px;object-fit:contain;margin-left:45px}
.korg{font-size:17px;line-height:1.4}
.korg strong{font-size:21px;display:block;font-weight:900}
.ktitle{flex:1;text-align:center;position:relative;left:80px}
.ktitle h1{font-size:40pt;font-weight:900;letter-spacing:6pt;color:#1a56db;margin:0;font-family:"Arial Black",Arial,sans-serif}
.kno{border:1.5pt solid #333;padding:6px 16px;min-width:290px;font-size:21px;flex-shrink:0;line-height:1.5;display:flex;align-items:center;gap:6px}

/* Isi */
.kb{flex:1;padding:5px 22px 4px;display:flex;flex-direction:column;justify-content:center;gap:16px;position:relative;top:-13px}
.kr{display:flex;align-items:flex-start;font-size:22px;margin-bottom:3px}
.krl{width:280px;flex-shrink:0}
.krl .id{font-weight:700;font-size:23px}
.krl .en{font-style:italic;font-size:16px;color:#444;text-decoration:underline}
.kc{width:20px;text-align:center;flex-shrink:0;font-weight:700}
.kv{flex:1;border-bottom:1pt dashed #666;padding-bottom:2px;min-height:30px;font-size:22px;line-height:1.4}
.kv.amt{background:#e5e7eb;border-bottom:none;padding:3px 12px;font-weight:700;font-style:italic;text-align:center;border-radius:2px}

/* Footer */
.kf{display:flex;justify-content:space-between;align-items:flex-end;padding:4px 22px 6px;flex-shrink:0;position:relative;top:-10px}
.knw{display:flex;align-items:center;gap:8px;position:relative;top:-10px}
.krp{font-style:italic;font-weight:700;font-size:24px}
.knb{border:1.5pt solid #555;background:#e5e7eb;padding:4px 20px;font-weight:700;font-size:24px;min-width:210px;text-align:center}
.koi{font-size:15.5px;margin-top:4px;line-height:1.5}
.koi strong{font-size:16.5px}
.krt{text-align:right}
.kpl{font-size:21px;margin-bottom:4px;position:relative;top:-48px}
.ks{display:flex;gap:110px;justify-content:flex-end}
.ksg{display:flex;flex-direction:column;align-items:center;min-width:165px}
.ksl{height:36px;width:100%;border-bottom:1.5pt solid #333;margin-bottom:3px}
.ksn{font-weight:700;font-size:21px}
.ksr{color:#1a56db;font-weight:700;font-size:18px}
.kwb{background:#f3f4f6;border-top:1pt solid #bbb;padding:4px 22px;font-style:italic;font-size:16.5px;color:#374151;flex-shrink:0}
@media print{.no-print-bar{display:none !important}}
</style>
</head>
<body>
<div class="no-print-bar">
  <button class="pri" onclick="window.print()">🖨 Cetak / Simpan PDF</button>
  <button onclick="window.close()">✕ Tutup</button>
</div>
@foreach ($halaman as $k)
<div class="pg"><div class="kw">
  <div class="kh">
    <div class="khl">
      <img src="{{ $logo_url }}" class="klogo" alt="BAZNAS" onerror="this.style.display='none'">
    </div>
    <div class="ktitle"><h1>KWITANSI</h1></div>
    <div class="kno"><span style="font-weight:700;font-size:23px;white-space:nowrap;">NO/KEU :</span><span>&nbsp;</span></div>
  </div>
  <div class="kb">
    <div class="kr">
      <div class="krl"><div class="id">Dibayarkan Kepada</div><div class="en">paid to</div></div>
      <div class="kc">:</div>
      <div class="kv">{{ $k['penerima'] }}</div>
    </div>
    <div class="kr">
      <div class="krl"><div class="id">Jumlah</div><div class="en">amount</div></div>
      <div class="kc">:</div>
      <div class="kv amt">{{ ucfirst($k['terbilang']) }}</div>
    </div>
    <div class="kr">
      <div class="krl"><div class="id">Untuk Pembayaran</div><div class="en">payment for</div></div>
      <div class="kc">:</div>
      <div class="kv">{{ $k['untuk'] }}</div>
    </div>
  </div>
  <div class="kf">
    <div>
      <div class="knw"><span class="krp">Rp</span><div class="knb">{{ $k['kredit_fmt'] }}</div></div>
      <div class="koi"><strong>BADAN AMIL ZAKAT NASIONAL</strong><br><strong>Kabupaten Cianjur</strong><br>Jl. Raya Bandung Sadewata no. 108B Cianjur<br>Telp. 0263264847</div>
    </div>
    <div class="krt">
      <div class="kpl">Cianjur, {{ $k['tanggal_indo'] }}</div>
      <div class="ks">
        <div class="ksg"><div class="ksl"></div><div class="ksn">{{ $k['penerima'] }}</div><div class="ksr">Penerima</div></div>
        <div class="ksg"><div class="ksl"></div><div class="ksn">{{ $petugas }}</div><div class="ksr">Petugas</div></div>
      </div>
    </div>
  </div>
  <div class="kwb">http://baznascianjur.org</div>
</div></div>
@endforeach
<script>window.onload=function(){if(window.opener){setTimeout(function(){window.print();},400);}};</script>
</body>
</html>
