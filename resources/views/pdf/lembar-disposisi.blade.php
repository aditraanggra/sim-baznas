<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Lembar Registrasi Permohonan Bantuan - {{ $permohonan->nomor }}</title>
    <style>
        @page {
            size: a4 portrait;
            margin: 5mm 6mm 5mm 6mm;
        }
        body {
            font-family: 'DejaVu Serif', serif;
            font-size: 9pt;
            color: #000000;
            line-height: 1.25;
            margin: 0;
            padding: 0;
        }
        .kop-atas {
            text-align: center;
            margin-bottom: 2pt;
        }
        .kop-atas img {
            width: 74pt;
            height: auto;
        }
        .judul-utama {
            text-align: center;
            font-family: 'DejaVu Serif', serif;
            font-size: 13pt;
            font-weight: bold;
            text-transform: uppercase;
            letter-spacing: 0.2pt;
            margin: 1pt 0 4pt 0;
        }
        .pemisah-ganda {
            border-top: 1.8pt solid #000000;
            border-bottom: 0.8pt solid #000000;
            height: 1.5pt;
        }
        .bingkai-form {
            border-left: 0.9pt solid #000000;
            border-right: 0.9pt solid #000000;
            border-bottom: 0.9pt solid #000000;
            width: 100%;
            box-sizing: border-box;
        }
        .blok-identitas {
            padding: 4pt 7pt 5pt 7pt;
            border-bottom: 0.9pt solid #000000;
        }
        table.tabel-identitas {
            width: 100%;
            border-collapse: collapse;
        }
        table.tabel-identitas td {
            font-size: 8.2pt;
            padding: 2pt 1pt;
            vertical-align: bottom;
        }
        .lbl-id {
            font-weight: bold;
            white-space: nowrap;
        }
        .titik-id {
            width: 7pt;
            text-align: center;
            font-weight: bold;
        }
        .isian-garis {
            border-bottom: 0.8pt dotted #000000;
            min-height: 11pt;
            padding-bottom: 1pt;
            font-size: 8pt;
        }
        .blok-klasifikasi {
            padding: 4pt 7pt 5pt 7pt;
            border-bottom: 0.9pt solid #000000;
        }
        table.tabel-klasifikasi {
            width: 100%;
            border-collapse: collapse;
        }
        table.tabel-klasifikasi td {
            font-size: 7.8pt;
            padding: 1.5pt 1pt;
            vertical-align: top;
        }
        td.kl-label {
            width: 15.5%;
            font-weight: bold;
            white-space: nowrap;
            padding-top: 2.5pt;
        }
        td.kl-titik {
            width: 2%;
            font-weight: bold;
            text-align: center;
            padding-top: 2.5pt;
        }
        table.grid-cb {
            width: 100%;
            border-collapse: collapse;
        }
        table.grid-cb td {
            padding: 1.5pt 2pt 1.5pt 0;
            vertical-align: middle;
            font-size: 7.8pt;
            white-space: nowrap;
        }
        .cb-box {
            display: inline-block;
            width: 10pt;
            height: 10pt;
            border: 0.9pt solid #000000;
            text-align: center;
            line-height: 9.5pt;
            font-size: 10.5pt;
            font-family: 'DejaVu Sans', sans-serif;
            font-weight: normal;
            vertical-align: middle;
            margin-right: 3pt;
            background-color: #ffffff;
            color: #000000;
        }
        .cb-teks {
            vertical-align: middle;
        }
        .garis-lainnya {
            display: inline-block;
            border-bottom: 0.8pt dotted #000000;
            min-width: 72pt;
            padding: 0 2pt;
            font-size: 7.8pt;
        }
        .kotak-disposisi {
            border-bottom: 0.9pt solid #000000;
            padding: 3.5pt 8pt;
        }
        .kotak-persetujuan {
            padding: 3.5pt 8pt;
        }
        .strip-pemisah {
            height: 3mm;
            border-bottom: 0.9pt solid #000000;
        }
        .judul-kotak-underline {
            text-align: center;
            font-weight: bold;
            text-decoration: underline;
            font-size: 8.5pt;
            margin-bottom: 3pt;
        }
        .judul-kotak {
            text-align: center;
            font-weight: bold;
            font-size: 8.5pt;
            margin-bottom: 3pt;
        }
        .isi-catatan-kotak {
            font-size: 8pt;
            line-height: 1.3;
            color: #111111;
            padding: 2pt 4pt;
        }
        table.tabel-kotak-ttd {
            width: 100%;
            border-collapse: collapse;
        }
        table.tabel-kotak-ttd td {
            padding: 0;
        }
        .ttd-pejabat {
            text-align: center;
            font-size: 8.5pt;
            line-height: 1.25;
            padding-bottom: 2pt;
        }
        .ttd-pejabat-nama {
            font-weight: bold;
            text-decoration: underline;
        }
        .ttd-pejabat-jabatan {
            font-weight: bold;
        }
        .footer-baznas {
            margin-top: 4pt;
            text-align: center;
            font-family: 'DejaVu Sans', sans-serif;
            font-size: 7.5pt;
            line-height: 1.3;
            color: #000000;
        }
        .footer-surel {
            color: #1155cc;
            text-decoration: underline;
        }
    </style>
</head>
<body>
    @php
        $pejabat = config('sisfozis.pejabat_disposisi', []);
        $wakaNama = $pejabat['waka_2_nama'] ?? 'H. Muhammad Toha, S. Ag., M. Pd. I';
        $wakaJabatan = $pejabat['waka_2_jabatan'] ?? 'Wakil Ketua II';
        $wakaBidang = $pejabat['waka_2_bidang'] ?? 'Bidang Pendistribusian dan Pendayagunaan';
        $ketuaNama = $pejabat['ketua_nama'] ?? 'KH. Deny Saeful Rohman';
        $ketuaJabatan = $pejabat['ketua_jabatan'] ?? 'Ketua';

        $noTglRegister = trim(($permohonan->nomor ?? '').($permohonan->tanggal ? ' / '.$permohonan->tanggal->format('d/m/Y') : ''));
        $tglPermohonan = $permohonan->tanggal_permohonan?->format('d/m/Y') ?? '';

        $namaPemohon = trim((string) ($permohonan->namaPemohonEfektif() ?? ''));
        $namaMustahik = trim((string) ($permohonan->mustahik?->nama ?? ''));
        if ($namaPemohon !== '' && $namaMustahik !== '' && strcasecmp($namaPemohon, $namaMustahik) !== 0) {
            $namaTampil = $namaPemohon.' / '.$namaMustahik;
        } else {
            $namaTampil = $namaPemohon ?: $namaMustahik;
        }

        $noHp = $permohonan->teleponPemohonEfektif() ?: ($permohonan->mustahik?->telepon ?? '');

        $bagianAlamat = array_filter([
            $permohonan->mustahik?->alamat ?: $permohonan->pemohon_alamat,
            $permohonan->mustahik?->desa ? 'Desa '.$permohonan->mustahik->desa->nama : null,
            $permohonan->mustahik?->kecamatan ? 'Kec. '.$permohonan->mustahik->kecamatan->nama : null,
        ]);
        $alamatTampil = implode(', ', $bagianAlamat);

        $mataPencaharian = strtolower(trim((string) ($permohonan->mata_pencaharian ?: ($permohonan->mustahik?->mata_pencaharian ?? ''))));
        $mataPencaharianLainnya = trim((string) ($permohonan->mata_pencaharian_lainnya ?: ($permohonan->mustahik?->mata_pencaharian_lainnya ?? '')));
        $isMpLainnya = $mataPencaharian === 'lainnya' || ($mataPencaharian !== '' && ! in_array($mataPencaharian, [
            'karyawan', 'petani', 'nelayan', 'penyedia jasa', 'pedagang', 'peternak', 'buruh harian lepas',
        ], true));
        $teksMpLainnya = $mataPencaharian === 'lainnya'
            ? $mataPencaharianLainnya
            : ($isMpLainnya ? ($permohonan->mata_pencaharian ?: ($permohonan->mustahik?->mata_pencaharian ?? '')) : '');

        $progNama = strtolower((string) ($permohonan->program?->nama ?? ''));
        $isMakmur = str_contains($progNama, 'ekonomi') || str_contains($progNama, 'makmur');
        $isCerdas = str_contains($progNama, 'pendidikan') || str_contains($progNama, 'cerdas');
        $isTakwa = str_contains($progNama, 'dakwah') || str_contains($progNama, 'takwa') || str_contains($progNama, 'advokasi');
        $isSehat = str_contains($progNama, 'kesehatan') || str_contains($progNama, 'sehat');
        $isPeduli = str_contains($progNama, 'kemanusiaan') || str_contains($progNama, 'peduli');

        $sumberKode = strtoupper((string) ($permohonan->sumberDana?->kode ?? ''));
        $jenisKode = strtoupper((string) ($permohonan->sumberDana?->jenisDana?->kode ?? ($permohonan->jenisDana?->kode ?? '')));
        $jenisNama = strtoupper((string) ($permohonan->sumberDana?->jenisDana?->nama ?? ($permohonan->jenisDana?->nama ?? '')));
        $viaUpz = (bool) ($permohonan->via_upz ?? false);

        $isZakatBase = in_array($sumberKode, ['ZF', 'ZM'], true) || $jenisKode === 'ZAKAT' || str_contains($jenisNama, 'ZAKAT');
        $isDsklBase = in_array($sumberKode, ['FDY', 'KRB', 'KA', 'KFT'], true) || $jenisKode === 'DSKL' || str_contains($jenisNama, 'DSKL');
        $isCsr = $sumberKode === 'CSR' || $jenisKode === 'CSR' || str_contains($jenisNama, 'CSR');
        $isInfakTerikat = $sumberKode === 'IFT';
        $isInfakTidakTerikat = $sumberKode === 'IFTT';
        $isInfakGeneric = ! $isInfakTerikat && ! $isInfakTidakTerikat && ($jenisKode === 'INFAK' || str_contains($jenisNama, 'INFAK'));

        $cbZakat = $isZakatBase && ! $viaUpz;
        $cbZakatUpz = $isZakatBase && $viaUpz;
        $cbCsr = $isCsr;
        $cbDskl = $isDsklBase && ! $viaUpz;
        $cbDsklUpz = $isDsklBase && $viaUpz;
        $cbInfakTerikat = $isInfakTerikat && ! $viaUpz;
        $cbInfakUpz = ($isInfakTerikat || $isInfakTidakTerikat || $isInfakGeneric) && $viaUpz;
        $cbInfakTidakTerikat = ($isInfakTidakTerikat || $isInfakGeneric) && ! $viaUpz;

        $asnafKode = strtoupper((string) ($permohonan->asnaf?->kode ?? ''));

        // Isi otomatis kotak 1-3 hanya bila tahap terkait sudah diproses di sistem.
        $dispKabag = $disposisi->where('langkah', 2)->where('status', 'selesai')->last();
        $catatanKabag = trim((string) ($dispKabag?->catatan ?? ''));
        $sudahAsesmen = ($permohonan->langkah_sekarang >= 4 || $permohonan->adalahDicairkan()) && ! empty($permohonan->catatan_asesmen);

        $dispWakaSelesai = $disposisi->where('langkah', 4)->where('status', 'selesai')->last();
        $usulanWakaNominal = $disposisi->where('langkah', 5)->where('status_dari', 'disposisi_waka')->last()?->nominal_usulan
            ?? $dispWakaSelesai?->nominal_usulan;
        $catatanWaka = trim((string) ($dispWakaSelesai?->catatan ?? ''));
        $sudahWaka = $dispWakaSelesai !== null && ($permohonan->langkah_sekarang >= 5 || $permohonan->adalahDicairkan());

        $dispKetuaSelesai = $disposisi->where('langkah', 5)->where('status', 'selesai')->last();
        $sudahKetua = $permohonan->nominal_disetujui !== null && ($permohonan->langkah_sekarang >= 6 || $permohonan->adalahDicairkan());
        $catatanKetua = trim((string) ($dispKetuaSelesai?->catatan ?? ''));

        $ceklis = static fn (bool $aktif): string => $aktif ? '&#10004;' : '';
    @endphp

    <div class="kop-atas">
        <img src="{{ $kop['logo_data_uri'] }}" alt="Logo BAZNAS">
    </div>
    <div class="judul-utama">LEMBAR REGISTRASI PERMOHONAN BANTUAN</div>

    <div class="pemisah-ganda"></div>
    <div class="bingkai-form">
        <div class="blok-identitas">
            <table class="tabel-identitas">
                <tr>
                    <td class="lbl-id" style="width: 18%;">No./Tanggal Register</td>
                    <td class="titik-id">:</td>
                    <td style="width: 37%; padding-right: 6pt;">
                        <div class="isian-garis" style="white-space: nowrap;">{{ $noTglRegister }}</div>
                    </td>
                    <td class="lbl-id" style="width: 17%;">Tanggal Permohonan</td>
                    <td class="titik-id">:</td>
                    <td style="width: 24%;">
                        <div class="isian-garis" style="white-space: nowrap;">{{ $tglPermohonan }}</div>
                    </td>
                </tr>
                <tr>
                    <td class="lbl-id">Nama Pemohon/Mustahik</td>
                    <td class="titik-id">:</td>
                    <td colspan="4">
                        <div class="isian-garis">{{ $namaTampil }}</div>
                    </td>
                </tr>
                <tr>
                    <td class="lbl-id">Rekomendasi</td>
                    <td class="titik-id">:</td>
                    <td colspan="4">
                        <div class="isian-garis">{{ $permohonan->rekomendasi ?? '' }}</div>
                    </td>
                </tr>
                <tr>
                    <td class="lbl-id">No HP</td>
                    <td class="titik-id">:</td>
                    <td colspan="4">
                        <div class="isian-garis">{{ $noHp }}</div>
                    </td>
                </tr>
                <tr>
                    <td class="lbl-id">Alamat</td>
                    <td class="titik-id">:</td>
                    <td colspan="4">
                        <div class="isian-garis">{{ $alamatTampil }}</div>
                    </td>
                </tr>
                <tr>
                    <td class="lbl-id">Perihal</td>
                    <td class="titik-id">:</td>
                    <td colspan="4">
                        <div class="isian-garis">{{ $permohonan->perihal ?? '' }}</div>
                    </td>
                </tr>
            </table>
        </div>

        <div class="blok-klasifikasi">
            <table class="tabel-klasifikasi">
                <tr>
                    <td class="kl-label">Mata Pencaharian</td>
                    <td class="kl-titik">:</td>
                    <td>
                        <table class="grid-cb">
                            <tr>
                                <td style="width: 19%;"><span class="cb-box">{!! $ceklis($mataPencaharian === 'karyawan') !!}</span><span class="cb-teks">Karyawan</span></td>
                                <td style="width: 19%;"><span class="cb-box">{!! $ceklis($mataPencaharian === 'petani') !!}</span><span class="cb-teks">Petani</span></td>
                                <td style="width: 24%;"><span class="cb-box">{!! $ceklis($mataPencaharian === 'nelayan') !!}</span><span class="cb-teks">Nelayan</span></td>
                                <td style="width: 38%;" colspan="2"><span class="cb-box">{!! $ceklis($mataPencaharian === 'penyedia jasa') !!}</span><span class="cb-teks">Penyedia Jasa</span></td>
                            </tr>
                            <tr>
                                <td><span class="cb-box">{!! $ceklis($mataPencaharian === 'pedagang') !!}</span><span class="cb-teks">Pedagang</span></td>
                                <td><span class="cb-box">{!! $ceklis($mataPencaharian === 'peternak') !!}</span><span class="cb-teks">Peternak</span></td>
                                <td><span class="cb-box">{!! $ceklis($mataPencaharian === 'buruh harian lepas') !!}</span><span class="cb-teks">Buruh Harian Lepas</span></td>
                                <td colspan="2"><span class="cb-box">{!! $ceklis($isMpLainnya) !!}</span><span class="cb-teks">Lainnya</span><span class="garis-lainnya">{{ $teksMpLainnya }}</span></td>
                            </tr>
                        </table>
                    </td>
                </tr>
                <tr>
                    <td class="kl-label">Program</td>
                    <td class="kl-titik">:</td>
                    <td>
                        <table class="grid-cb">
                            <tr>
                                <td style="width: 19%;"><span class="cb-box">{!! $ceklis($isMakmur) !!}</span><span class="cb-teks">Cianjur Makmur</span></td>
                                <td style="width: 19%;"><span class="cb-box">{!! $ceklis($isCerdas) !!}</span><span class="cb-teks">Cianjur Cerdas</span></td>
                                <td style="width: 24%;"><span class="cb-box">{!! $ceklis($isTakwa) !!}</span><span class="cb-teks">Cianjur Takwa</span></td>
                                <td style="width: 19%;"><span class="cb-box">{!! $ceklis($isSehat) !!}</span><span class="cb-teks">Cianjur Sehat</span></td>
                                <td style="width: 19%;"><span class="cb-box">{!! $ceklis($isPeduli) !!}</span><span class="cb-teks">Cianjur Peduli</span></td>
                            </tr>
                        </table>
                    </td>
                </tr>
                <tr>
                    <td class="kl-label">Sumber Dana</td>
                    <td class="kl-titik">:</td>
                    <td>
                        <table class="grid-cb">
                            <tr>
                                <td style="width: 19%;"><span class="cb-box">{!! $ceklis($cbZakat) !!}</span><span class="cb-teks">Zakat</span></td>
                                <td style="width: 19%;"><span class="cb-box">{!! $ceklis($cbZakatUpz) !!}</span><span class="cb-teks">Zakat Via UPZ</span></td>
                                <td style="width: 24%;"><span class="cb-box">{!! $ceklis($cbCsr) !!}</span><span class="cb-teks">CSR</span></td>
                                <td style="width: 19%;"><span class="cb-box">{!! $ceklis($cbDskl) !!}</span><span class="cb-teks">DSKL</span></td>
                                <td style="width: 19%;"><span class="cb-box">{!! $ceklis($cbDsklUpz) !!}</span><span class="cb-teks">DSKL via UPZ</span></td>
                            </tr>
                            <tr>
                                <td><span class="cb-box">{!! $ceklis($cbInfakTerikat) !!}</span><span class="cb-teks">Infak Terikat</span></td>
                                <td><span class="cb-box">{!! $ceklis($cbInfakUpz) !!}</span><span class="cb-teks">Infak Via UPZ</span></td>
                                <td colspan="3"><span class="cb-box">{!! $ceklis($cbInfakTidakTerikat) !!}</span><span class="cb-teks">Infak Tidak Terikat</span></td>
                            </tr>
                        </table>
                    </td>
                </tr>
                <tr>
                    <td class="kl-label">Asnaf</td>
                    <td class="kl-titik">:</td>
                    <td>
                        <table class="grid-cb">
                            <tr>
                                <td style="width: 19%;"><span class="cb-box">{!! $ceklis($asnafKode === 'FAKIR') !!}</span><span class="cb-teks">Fakir</span></td>
                                <td style="width: 19%;"><span class="cb-box">{!! $ceklis($asnafKode === 'MISKIN') !!}</span><span class="cb-teks">Miskin</span></td>
                                <td style="width: 24%;"><span class="cb-box">{!! $ceklis($asnafKode === 'AMIL') !!}</span><span class="cb-teks">Amil</span></td>
                                <td style="width: 19%;"><span class="cb-box">{!! $ceklis(in_array($asnafKode, ['MUALAF', 'MUALLAF'], true)) !!}</span><span class="cb-teks">Muallaf</span></td>
                                <td style="width: 19%;"><span class="cb-box">{!! $ceklis(in_array($asnafKode, ['RIQOB', 'RIQAB'], true)) !!}</span><span class="cb-teks">Riqab</span></td>
                            </tr>
                            <tr>
                                <td><span class="cb-box">{!! $ceklis($asnafKode === 'GHARIMIN') !!}</span><span class="cb-teks">Gharimin</span></td>
                                <td><span class="cb-box">{!! $ceklis($asnafKode === 'FISABILILLAH') !!}</span><span class="cb-teks">Fisabilillah</span></td>
                                <td colspan="3"><span class="cb-box">{!! $ceklis($asnafKode === 'IBNU_SABIL') !!}</span><span class="cb-teks">Ibnu Sabil</span></td>
                            </tr>
                        </table>
                    </td>
                </tr>
            </table>
        </div>

        <div class="kotak-disposisi">
            <table class="tabel-kotak-ttd">
                <tr>
                    <td style="vertical-align: top; height: 24mm;">
                        <div class="judul-kotak-underline">Kepala Bagian:</div>
                        @if ($catatanKabag !== '' || $sudahAsesmen)
                            <div class="isi-catatan-kotak">
                                @if ($catatanKabag !== '')
                                    <div><strong>Telaah Kepala Bagian:</strong> {{ $catatanKabag }}</div>
                                @endif
                                @if ($sudahAsesmen)
                                    <div><strong>Hasil Asesmen:</strong> {{ $permohonan->catatan_asesmen }}</div>
                                @endif
                            </div>
                        @endif
                    </td>
                </tr>
            </table>
        </div>

        <div class="strip-pemisah"></div>

        <div class="kotak-disposisi">
            <table class="tabel-kotak-ttd">
                <tr>
                    <td style="vertical-align: top; height: 36mm;">
                        <div class="judul-kotak">Lembar Disposisi/Persetujuan Besaran Bantuan</div>
                        @if ($sudahWaka)
                            <div class="isi-catatan-kotak">
                                @if ($usulanWakaNominal)
                                    <div><strong>Usulan Besaran Bantuan:</strong> Rp {{ number_format((int) $usulanWakaNominal, 0, ',', '.') }}</div>
                                @endif
                                @if ($catatanWaka !== '')
                                    <div><strong>Catatan Disposisi:</strong> {{ $catatanWaka }}</div>
                                @endif
                            </div>
                        @endif
                    </td>
                </tr>
                <tr>
                    <td style="vertical-align: bottom; padding-top: 2pt;">
                        <div class="ttd-pejabat">
                            <div class="ttd-pejabat-nama">{{ $wakaNama }}</div>
                            <div class="ttd-pejabat-jabatan">{{ $wakaJabatan }}</div>
                            <div class="ttd-pejabat-jabatan">{{ $wakaBidang }}</div>
                        </div>
                    </td>
                </tr>
            </table>
        </div>

        <div class="kotak-persetujuan">
            <table class="tabel-kotak-ttd">
                <tr>
                    <td style="vertical-align: top; height: 28mm;">
                        <div class="judul-kotak">Lembar Persetujuan</div>
                        @if ($sudahKetua)
                            <div class="isi-catatan-kotak">
                                <div><strong>ACC Besaran Bantuan:</strong> Rp {{ number_format((int) $permohonan->nominal_disetujui, 0, ',', '.') }}</div>
                                @if ($catatanKetua !== '')
                                    <div><strong>Instruksi Ketua:</strong> {{ $catatanKetua }}</div>
                                @endif
                            </div>
                        @endif
                    </td>
                </tr>
                <tr>
                    <td style="vertical-align: bottom; padding-top: 2pt;">
                        <div class="ttd-pejabat">
                            <div class="ttd-pejabat-nama">{{ $ketuaNama }}</div>
                            <div class="ttd-pejabat-jabatan">{{ $ketuaJabatan }}</div>
                        </div>
                    </td>
                </tr>
            </table>
        </div>
    </div>

    <div class="footer-baznas">
        <div><strong>BADAN AMIL ZAKAT NASIONAL (BAZNAS) KABUPATEN CIANJUR</strong></div>
        <div>{{ $kop['footer_disposisi_alamat'] ?? 'Jl. Raya Bandung No.108B, Karangtengah, Cianjur, 43281' }}</div>
        <div>
            Telepon: {{ $kop['footer_disposisi_telepon'] ?? '(0263) 264 847' }},
            Surel: <span class="footer-surel">{{ $kop['email'] ?? 'baznaskab.cianjur@baznas.go.id' }}</span>,
            {{ $kop['footer_disposisi_website'] ?? 'www.kabcianjur.baznas.go.id' }}
        </div>
    </div>
</body>
</html>
