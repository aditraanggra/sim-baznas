<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Bukti Setoran ZIS - {{ $kwitansi->nomor }}</title>
    <style>
        @page {
            size: a5 portrait;
            margin: 8mm 6mm 6mm 6mm;
        }
        body {
            font-family: 'DejaVu Sans', sans-serif;
            font-size: 7.5pt;
            color: #000000;
            line-height: 1.3;
            margin: 0;
            padding: 0;
        }
        .mono {
            font-family: 'DejaVu Sans Mono', 'Courier New', monospace;
        }
        .halaman {
            page-break-after: always;
            position: relative;
        }
        .halaman:last-child {
            page-break-after: avoid;
        }
        .cetak-ulang-bar {
            text-align: right;
            margin-bottom: 2pt;
        }
        .badge-cetak-ulang {
            display: inline-block;
            border: 0.6pt solid #000000;
            padding: 1pt 4pt;
            font-size: 6pt;
            font-weight: bold;
            letter-spacing: 0.3pt;
        }
        .bingkai-kwitansi {
            border: 0.9pt solid #000000;
            width: 100%;
            box-sizing: border-box;
        }
        table.kop-kwitansi {
            width: 100%;
            border-collapse: collapse;
            border-bottom: 0.9pt solid #000000;
        }
        table.kop-kwitansi > tbody > tr > td {
            vertical-align: middle;
            padding: 4pt 5pt;
        }
        td.kop-kolom-logo {
            width: 28%;
            text-align: center;
            border-right: 0.9pt solid #000000;
        }
        td.kop-kolom-logo img {
            width: 64pt;
            height: auto;
        }
        td.kop-kolom-alamat {
            width: 37%;
            text-align: center;
            border-right: 0.9pt solid #000000;
            font-size: 6.7pt;
            line-height: 1.3;
        }
        .kop-lembaga {
            font-size: 6.8pt;
            font-weight: bold;
            white-space: nowrap;
        }
        td.kop-kolom-lembar {
            width: 35%;
            text-align: center;
            padding: 5pt 6pt;
        }
        table.lembar-atas {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 8pt;
        }
        table.lembar-atas td {
            vertical-align: middle;
            border: none;
            padding: 0;
        }
        .lembar-label {
            font-size: 9pt;
            font-weight: bold;
            text-align: left;
            padding-left: 4pt;
        }
        table.lembar-kotak-tbl {
            width: 26pt;
            height: 24pt;
            border-collapse: collapse;
            margin: 0 auto;
        }
        table.lembar-kotak-tbl td {
            border: 0.9pt solid #000000;
            text-align: center;
            vertical-align: middle;
            font-size: 12.5pt;
            font-weight: bold;
            height: 24pt;
        }
        .lembar-arsip {
            font-size: 7.5pt;
            text-align: center;
        }
        .blok-judul {
            padding: 6pt 7pt 6pt 7pt;
            border-bottom: 0.9pt solid #000000;
        }
        .judul-kwitansi {
            text-align: center;
            font-size: 10.5pt;
            font-weight: bold;
            color: #222222;
            margin-bottom: 5pt;
        }
        table.tabel-meta {
            width: 100%;
            border-collapse: collapse;
        }
        table.tabel-meta td {
            padding: 1.5pt 1pt;
            vertical-align: top;
            font-size: 7.5pt;
        }
        td.meta-label {
            width: 24%;
        }
        td.meta-titik {
            width: 3%;
        }
        .blok-muzakki {
            padding: 6pt 7pt 6pt 7pt;
            border-bottom: 0.9pt solid #000000;
        }
        .muzakki-pengantar {
            margin-bottom: 4pt;
            font-size: 7.5pt;
        }
        table.tabel-rincian {
            width: 100%;
            border-collapse: collapse;
            border-bottom: 0.9pt solid #000000;
        }
        table.tabel-rincian th {
            border-bottom: 0.9pt solid #000000;
            border-right: 0.9pt solid #000000;
            padding: 4pt 4pt;
            font-size: 7.5pt;
            font-weight: bold;
            text-align: center;
            background-color: #ffffff;
        }
        table.tabel-rincian th:last-child {
            border-right: none;
        }
        table.tabel-rincian td {
            border-right: 0.9pt solid #000000;
            padding: 5pt 5pt;
            font-size: 7.5pt;
            vertical-align: top;
        }
        table.tabel-rincian td:last-child {
            border-right: none;
        }
        table.tabel-rincian tbody tr + tr td {
            border-top: 0.5pt solid #cccccc;
        }
        table.tabel-rincian tfoot th {
            border-top: 0.8pt solid #000000;
            border-bottom: none;
            padding: 3.5pt 5pt;
        }
        .kanan {
            text-align: right;
        }
        .blok-terbilang {
            padding: 5pt 7pt;
            border-bottom: 0.9pt solid #000000;
            min-height: 22pt;
            font-size: 7.5pt;
        }
        .blok-catatan {
            padding: 5pt 7pt;
            border-bottom: 0.9pt solid #000000;
            min-height: 36pt;
            font-size: 7.5pt;
        }
        .blok-doa {
            padding: 7pt 10pt;
            border-bottom: 0.9pt solid #000000;
            text-align: center;
            font-size: 7.5pt;
            line-height: 1.35;
        }
        table.tabel-ttd {
            width: 100%;
            border-collapse: collapse;
        }
        table.tabel-ttd td {
            width: 50%;
            vertical-align: top;
            padding: 4pt 7pt 5pt 7pt;
            font-size: 7.5pt;
        }
        table.tabel-ttd td:first-child {
            border-right: 0.9pt solid #000000;
        }
        .ttd-atas {
            text-align: center;
            line-height: 1.45;
        }
        .ttd-ruang {
            height: 26pt;
        }
        .ttd-bawah {
            text-align: left;
            font-size: 7.3pt;
        }
        .catatan-kaki {
            margin-top: 3pt;
            font-size: 4.6pt;
            color: #111111;
            line-height: 1.25;
        }
        .watermark-draft {
            position: fixed;
            top: 40%;
            left: 15%;
            width: 70%;
            text-align: center;
            font-size: 40pt;
            font-weight: bold;
            color: rgba(0, 0, 0, 0.08);
            border: 2pt solid rgba(0, 0, 0, 0.08);
            transform: rotate(-30deg);
            z-index: -1;
        }
    </style>
</head>
<body>
    @if (! empty($draft))
        <div class="watermark-draft">DRAFT</div>
    @endif

    @php
        $lembar = [
            [
                'nomor' => '1',
                'arsip' => 'Untuk Arsip Wajib Zakat',
            ],
            [
                'nomor' => '2',
                'arsip' => 'Untuk Arsip BAZNAS',
            ],
        ];

        $kodeJenisUnik = $penerimaan->items
            ->map(fn ($item) => strtoupper((string) ($item->sumberDana?->jenisDana?->kode ?? '')))
            ->filter()
            ->unique()
            ->values();

        if ($kodeJenisUnik->count() === 1) {
            $judulBukti = match ($kodeJenisUnik->first()) {
                'ZAKAT' => 'Bukti Setoran Zakat',
                'INFAK' => 'Bukti Setoran Infak/Sedekah',
                'DSKL' => 'Bukti Setoran DSKL',
                'CSR' => 'Bukti Setoran CSR',
                default => 'Bukti Setoran ZIS',
            };
        } else {
            $judulBukti = 'Bukti Setoran ZIS';
        }

        $viaBayar = $penerimaan->metodeBayar?->nama ?? 'Kas';
        if ($penerimaan->rekening) {
            $viaBayar .= ' (' . $penerimaan->rekening->bank . ')';
        }

        $periode = $penerimaan->tanggal
            ? $penerimaan->tanggal->copy()->locale('id')->translatedFormat('F Y')
            : now()->locale('id')->translatedFormat('F Y');
        $tanggalSlash = $penerimaan->tanggal?->format('d/m/Y') ?? now()->format('d/m/Y');

        $npwpMuzakki = trim((string) ($penerimaan->muzakki?->npwp ?? ''));
        $nikMasked = trim((string) ($penerimaan->muzakki?->nik_masked ?? ''));
        $npwpNikGabung = $npwpMuzakki . ' / ' . $nikMasked;

        $catatanGabung = collect([
            trim((string) ($penerimaan->catatan ?? '')),
            $penerimaan->upz ? 'Melalui UPZ ' . $penerimaan->upz->nama . ($penerimaan->upz->kode ? ' (' . $penerimaan->upz->kode . ')' : '') : '',
        ])->filter()->implode(' | ');

        $banyakItem = $penerimaan->items->count();
    @endphp

    @foreach ($lembar as $l)
        <div class="halaman">
            @if (($cetak_ulang_ke ?? null) !== null && $cetak_ulang_ke > 1)
                <div class="cetak-ulang-bar">
                    <span class="badge-cetak-ulang">CETAK ULANG KE-{{ $cetak_ulang_ke }}</span>
                </div>
            @endif

            <div class="bingkai-kwitansi">
                <table class="kop-kwitansi">
                    <tr>
                        <td class="kop-kolom-logo">
                            <img src="{{ $kop['logo_data_uri'] }}" alt="Logo BAZNAS">
                        </td>
                        <td class="kop-kolom-alamat">
                            <div class="kop-lembaga">BADAN AMIL ZAKAT NASIONAL</div>
                            <div>Kabupaten Cianjur</div>
                            <div style="margin-top: 4pt;">Jl. Raya Bandung Sadewata<br>No.108B Cianjur</div>
                            <div style="margin-top: 4pt;">Whatsapp: {{ $kop['whatsapp_kwitansi'] ?? '6287771345995' }}</div>
                        </td>
                        <td class="kop-kolom-lembar">
                            <table class="lembar-atas">
                                <tr>
                                    <td class="lembar-label">Lembar</td>
                                    <td style="text-align: center;">
                                        <table class="lembar-kotak-tbl">
                                            <tr>
                                                <td>{{ $l['nomor'] }}</td>
                                            </tr>
                                        </table>
                                    </td>
                                </tr>
                            </table>
                            <div class="lembar-arsip">{{ $l['arsip'] }}</div>
                        </td>
                    </tr>
                </table>

                <div class="blok-judul">
                    <div class="judul-kwitansi">{{ $judulBukti }}</div>
                    <table class="tabel-meta">
                        <tr>
                            <td class="meta-label">Nomor</td>
                            <td class="meta-titik">:</td>
                            <td class="mono">{{ $kwitansi->nomor }}</td>
                        </tr>
                        <tr>
                            <td class="meta-label">Periode</td>
                            <td class="meta-titik">:</td>
                            <td class="mono">{{ $periode }}</td>
                        </tr>
                    </table>
                </div>

                <div class="blok-muzakki">
                    <div class="muzakki-pengantar">Telah terima dari</div>
                    <table class="tabel-meta">
                        <tr>
                            <td class="meta-label">Nama</td>
                            <td class="meta-titik">:</td>
                            <td class="mono">{{ $penerimaan->muzakki?->nama ?? '-' }}</td>
                        </tr>
                        <tr>
                            <td class="meta-label">NPWZ</td>
                            <td class="meta-titik">:</td>
                            <td class="mono">{{ $penerimaan->muzakki?->npwz ?? '' }}</td>
                        </tr>
                        <tr>
                            <td class="meta-label">NPWP/NIK</td>
                            <td class="meta-titik">:</td>
                            <td class="mono">{{ $npwpNikGabung }}</td>
                        </tr>
                    </table>
                </div>

                <table class="tabel-rincian">
                    <thead>
                        <tr>
                            <th style="width: 23%;">Objek ZIS</th>
                            <th style="width: 33%;">Uraian</th>
                            <th style="width: 20%;">Via</th>
                            <th style="width: 24%;">Jumlah (Rp)</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($penerimaan->items as $item)
                            @php
                                $jenisKodeItem = strtoupper((string) ($item->sumberDana?->jenisDana?->kode ?? ''));
                                $objekLabel = match ($jenisKodeItem) {
                                    'ZAKAT' => 'Zakat',
                                    'INFAK' => 'Infak / Sedekah',
                                    'DSKL' => 'DSKL',
                                    'CSR' => 'CSR',
                                    default => $item->sumberDana?->jenisDana?->nama ?? '-',
                                };
                                $jenisUraian = match ($jenisKodeItem) {
                                    'ZAKAT' => 'Zakat',
                                    'INFAK' => 'Infak dan Sedekah',
                                    'DSKL' => 'DSKL',
                                    'CSR' => 'CSR',
                                    default => $item->sumberDana?->jenisDana?->nama ?? 'ZIS',
                                };
                                $sumberNama = $item->sumberDana?->nama ?? '-';
                                $metodeNama = $penerimaan->metodeBayar?->nama ?? 'Kas';
                                $uraianTeks = 'Penerimaan | ' . $jenisUraian . ' | ' . $sumberNama . ' | ' . $metodeNama;
                                $ketItem = trim((string) ($item->keterangan ?? ''));
                                if ($ketItem !== '' && mb_strtolower($ketItem) !== mb_strtolower(trim($sumberNama))) {
                                    $uraianTeks .= ' | ' . $ketItem;
                                }
                            @endphp
                            <tr>
                                <td class="mono" @if ($banyakItem === 1) style="height: 44pt;" @endif>{{ $objekLabel }}</td>
                                <td class="mono">{{ $uraianTeks }}</td>
                                <td class="mono">{{ $viaBayar }}</td>
                                <td class="mono kanan">{{ number_format((int) $item->jumlah, 0, ',', '.') }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                    @if ($banyakItem > 1)
                        <tfoot>
                            <tr>
                                <th colspan="3" class="kanan">Total</th>
                                <th class="mono kanan">{{ number_format((int) $nominal, 0, ',', '.') }}</th>
                            </tr>
                        </tfoot>
                    @endif
                </table>

                <div class="blok-terbilang">
                    <strong>Terbilang :</strong> <span class="mono">{{ $terbilang ?? '-' }}</span>
                </div>

                <div class="blok-catatan">
                    <strong>Catatan :</strong>
                    @if ($catatanGabung !== '')
                        <span class="mono">{{ $catatanGabung }}</span>
                    @endif
                </div>

                <div class="blok-doa">
                    Semoga Allah SWT memberikan pahala kepada <span class="mono">{{ $penerimaan->muzakki?->nama ?? 'Bapak/Ibu' }}</span> atas harta yang telah dikeluarkan dan menjadi berkah dan suci atas harta yang lainnya.
                </div>

                <table class="tabel-ttd">
                    <tr>
                        <td>
                            <div class="ttd-atas">
                                <div>Pengesahan Petugas Amil</div>
                                <div><span class="mono">Cianjur</span> &nbsp;&nbsp; Tgl <span class="mono">{{ $tanggalSlash }}</span></div>
                            </div>
                            <div class="ttd-ruang"></div>
                            <div class="ttd-bawah">
                                Petugas : &nbsp; <span class="mono">BAZNAS Kab. Cianjur</span>
                            </div>
                        </td>
                        <td>
                            <div class="ttd-atas">
                                <div>Penyetor / Wajib Zakat</div>
                                <div><span class="mono">Cianjur</span> &nbsp;&nbsp; Tgl <span class="mono">{{ $tanggalSlash }}</span></div>
                            </div>
                            <div class="ttd-ruang"></div>
                            <div class="ttd-bawah">
                                Nama : &nbsp;&nbsp;&nbsp; <span class="mono">{{ $penerimaan->muzakki?->nama ?? '-' }}</span>
                            </div>
                        </td>
                    </tr>
                </table>
            </div>

            <div class="catatan-kaki">
                <div>* Nilai donasi natura ditaksir dalam jumlah rupiah oleh petugas yang mengesahkan bukti setoran.</div>
                <div>** BAZNAS Cianjur hanya menerima donasi dari sumber yang halal, tidak bertentangan dengan peraturan yang berlaku, dan bukan merupakan pencucian uang.</div>
            </div>
        </div>
    @endforeach
</body>
</html>
