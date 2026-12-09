@extends('pdf.layouts.dokumen')

@push('gaya')
<style>
    .bab-judul {
        font-size: 10.5pt;
        font-weight: bold;
        margin: 12pt 0 5pt;
        border-bottom: 0.6pt solid #000000;
        padding-bottom: 2pt;
        page-break-after: avoid;
    }
    .narasi-blok {
        font-size: 9.5pt;
        line-height: 1.5;
        text-align: justify;
        margin: 4pt 0 8pt;
    }
    .sub-tabel-judul {
        font-weight: bold;
        font-size: 9.5pt;
        margin: 8pt 0 3pt;
        page-break-after: avoid;
    }
    .angka-ringkas-tabel {
        width: 100%;
        border-collapse: collapse;
        margin: 6pt 0 10pt;
    }
    .angka-ringkas-tabel td {
        width: 25%;
        border: 0.6pt solid #000000;
        padding: 5pt 6pt;
        vertical-align: top;
    }
    .angka-ringkas-label {
        font-size: 7.5pt;
        text-transform: uppercase;
        color: #333333;
    }
    .angka-ringkas-nilai {
        font-size: 10pt;
        font-weight: bold;
        margin-top: 2pt;
    }
    .angka-ringkas-sub {
        font-size: 7.5pt;
        color: #333333;
        margin-top: 1pt;
    }
</style>
@endpush

@section('konten')
    @php
        $mode = $data_kinerja['mode'] ?? $laporan->jenis;
        $rupiah = fn (int|float $v) => 'Rp '.number_format((int) $v, 0, ',', '.');
        $angka = fn (int|float $v) => number_format((int) $v, 0, ',', '.');
        $daftarLampiran = [
            'L2' => 'Rencana Penerimaan ZIS',
            'L2/LN' => 'Penerimaan Luar Neraca',
            'L3' => 'Rencana Penyaluran Berdasarkan Asnaf',
            'L4' => 'Rencana Penyaluran Berdasarkan Program',
            'L5' => 'Rencana Penggalangan Muzakki dan Mustahik',
            'L6' => 'Rencana Penerimaan Dana Operasional',
            'L7' => 'Rencana Penggunaan Dana Operasional',
        ];
        $statusTeks = match ($laporan->status) {
            'disahkan' => 'DISAHKAN',
            'digantikan' => 'DIGANTIKAN',
            'diarsipkan' => 'DIARSIPKAN',
            default => 'DRAF (BELUM DISAHKAN)',
        };
    @endphp

    <div class="judul-dokumen">{{ $laporan->judul }}</div>
    <div class="nomor-dokumen">
        Nomor: {{ $laporan->nomor ?? 'DRAF - BELUM BERNOMOR RESMI' }} · Versi {{ $laporan->versi }}
    </div>

    <table class="meta-tabel">
        <tr>
            <td class="label">Jenis Laporan</td>
            <td class="titik">:</td>
            <td>{{ $laporan->jenisLabel() }} ({{ $laporan->periodeLabel() }})</td>
            <td class="label">Status Dokumen</td>
            <td class="titik">:</td>
            <td><strong>{{ $statusTeks }}</strong></td>
        </tr>
        <tr>
            <td class="label">Tanggal Pengesahan</td>
            <td class="titik">:</td>
            <td>{{ $laporan->tanggal_pengesahan ? $laporan->tanggal_pengesahan->translatedFormat('d F Y') : 'Belum disahkan' }}</td>
            <td class="label">Pemutakhiran Data</td>
            <td class="titik">:</td>
            <td>{{ $data_kinerja['diperbarui_pada'] ?? '-' }}</td>
        </tr>
        @if ($mode === 'tahunan')
            <tr>
                <td class="label">Status Tahun Anggaran</td>
                <td class="titik">:</td>
                <td>{{ ($data_kinerja['status_tahun'] ?? 'draft') === 'draft' ? 'DRAF' : strtoupper((string) $data_kinerja['status_tahun']) }}</td>
                <td class="label">Versi Acuan RKAT</td>
                <td class="titik">:</td>
                <td>{{ $data_kinerja['versi_rkat'] ?? 'Belum ada versi disahkan' }}</td>
            </tr>
        @endif
    </table>

    <div class="bab-judul">BAB I: RINGKASAN EKSEKUTIF &amp; INDIKATOR UTAMA</div>

    @if (! empty($laporan->ringkasan_eksekutif))
        <div class="narasi-blok">{!! nl2br(e($laporan->ringkasan_eksekutif)) !!}</div>
    @else
        <div class="narasi-blok" style="color: #444444; font-style: italic;">Belum ada narasi ringkasan eksekutif yang dituliskan.</div>
    @endif

    @if ($mode === 'tahunan')
        @php
            $kp = $data_kinerja['kinerja_pengumpulan'] ?? [];
            $kd = $data_kinerja['kinerja_distribusi'] ?? [];
            $lampiran = $data_kinerja['ringkasan_lampiran'] ?? [];
            $rekap = $data_kinerja['rekap_bulanan'] ?? [];
            $komposisiDana = $kp['komposisi_dana'] ?? [];
            $perSumberDana = $kp['per_sumber_dana'] ?? [];
            $perAsnaf = $kd['penyaluran_per_asnaf'] ?? [];
            $perProgram = $kd['penyaluran_per_program'] ?? [];
            $l2 = $lampiran['L2'] ?? ['target_rkat' => 0, 'realisasi' => 0, 'persen_label' => '-'];
        @endphp

        <table class="angka-ringkas-tabel">
            <tr>
                <td>
                    <div class="angka-ringkas-label">Target Penerimaan RKAT</div>
                    <div class="angka-ringkas-nilai">{{ $rupiah($l2['target_rkat'] ?? 0) }}</div>
                    <div class="angka-ringkas-sub">Capaian target: {{ $l2['persen_label'] ?? '-' }}</div>
                </td>
                <td>
                    <div class="angka-ringkas-label">Penerimaan Final</div>
                    <div class="angka-ringkas-nilai">{{ $rupiah($kp['total_penerimaan'] ?? 0) }}</div>
                    <div class="angka-ringkas-sub">{{ $angka($kp['jumlah_transaksi'] ?? 0) }} transaksi · {{ $angka($kp['muzakki_menyetor'] ?? 0) }} muzakki</div>
                </td>
                <td>
                    <div class="angka-ringkas-label">Penyaluran Dicairkan</div>
                    <div class="angka-ringkas-nilai">{{ $rupiah($kd['total_penyaluran'] ?? 0) }}</div>
                    <div class="angka-ringkas-sub">{{ $angka($kd['jumlah_transaksi'] ?? 0) }} transaksi · {{ $angka($kd['mustahik_terbantu'] ?? 0) }} orang</div>
                </td>
                <td>
                    <div class="angka-ringkas-label">Rasio Penyaluran</div>
                    <div class="angka-ringkas-nilai">{{ $kd['rasio_penyaluran_label'] ?? '-' }}</div>
                    <div class="angka-ringkas-sub">UPZ setor: {{ $angka($kp['upz_menyetor'] ?? 0) }}/{{ $angka($kp['total_upz_aktif'] ?? 0) }}</div>
                </td>
            </tr>
        </table>

        <div class="bab-judul">BAB II: CAPAIAN RKAT &amp; REALISASI BULANAN</div>

        <div class="sub-tabel-judul">2.1 Ringkasan Capaian RKAT Tahun {{ $laporan->tahun_mulai }}</div>
        <table class="data-tabel">
            <thead>
                <tr>
                    <th>Bagian RKAT</th>
                    <th class="kanan" style="width: 23%">Target RKAT</th>
                    <th class="kanan" style="width: 23%">Realisasi</th>
                    <th class="kanan" style="width: 14%">Capaian</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($daftarLampiran as $kode => $nama)
                    @php
                        $row = $lampiran[$kode] ?? ['target_rkat' => 0, 'realisasi' => 0, 'persen_label' => '-'];
                        $adalahOrang = ($row['tipe_nilai'] ?? ($kode === 'L5' ? 'orang' : 'rupiah')) !== 'rupiah';
                    @endphp
                    <tr>
                        <td>{{ $nama }}</td>
                        <td class="kanan">{{ $adalahOrang ? $angka($row['target_rkat'] ?? 0).' orang' : $rupiah($row['target_rkat'] ?? 0) }}</td>
                        <td class="kanan">{{ $adalahOrang ? $angka($row['realisasi'] ?? 0).' orang' : $rupiah($row['realisasi'] ?? 0) }}</td>
                        <td class="kanan">{{ $row['persen_label'] ?? '-' }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>

        <div class="sub-tabel-judul">2.2 Rekapitulasi Transaksi Bulanan (Januari - Desember {{ $laporan->tahun_mulai }})</div>
        <table class="data-tabel">
            <thead>
                <tr>
                    <th style="width: 22%">Bulan</th>
                    <th class="kanan" style="width: 15%">Transaksi Terima</th>
                    <th class="kanan" style="width: 21%">Penerimaan Final</th>
                    <th class="kanan" style="width: 15%">Transaksi Salur</th>
                    <th class="kanan" style="width: 21%">Penyaluran Dicairkan</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($rekap as $baris)
                    <tr>
                        <td>{{ $baris['label'] }}</td>
                        <td class="kanan">{{ $angka($baris['transaksi_terima'] ?? 0) }}</td>
                        <td class="kanan">{{ $rupiah($baris['penerimaan'] ?? 0) }}</td>
                        <td class="kanan">{{ $angka($baris['transaksi_salur'] ?? 0) }}</td>
                        <td class="kanan">{{ $rupiah($baris['penyaluran'] ?? 0) }}</td>
                    </tr>
                @endforeach
                <tr style="background: #f2f2f2; font-weight: bold;">
                    <td>TOTAL TAHUN {{ $laporan->tahun_mulai }}</td>
                    <td class="kanan">{{ $angka($kp['jumlah_transaksi'] ?? 0) }}</td>
                    <td class="kanan">{{ $rupiah($kp['total_penerimaan'] ?? 0) }}</td>
                    <td class="kanan">{{ $angka($kd['jumlah_transaksi'] ?? 0) }}</td>
                    <td class="kanan">{{ $rupiah($kd['total_penyaluran'] ?? 0) }}</td>
                </tr>
            </tbody>
        </table>
    @else
        @php
            $perTahun = $data_kinerja['per_tahun'] ?? [];
            $ak = $data_kinerja['akumulasi'] ?? [];
            $komposisiDana = $data_kinerja['komposisi_dana'] ?? [];
            $perSumberDana = $data_kinerja['per_sumber_dana'] ?? [];
            $perAsnaf = $data_kinerja['penyaluran_per_asnaf'] ?? [];
            $perProgram = $data_kinerja['penyaluran_per_program'] ?? [];
        @endphp

        <table class="angka-ringkas-tabel">
            <tr>
                <td>
                    <div class="angka-ringkas-label">Akumulasi Penerimaan</div>
                    <div class="angka-ringkas-nilai">{{ $rupiah($ak['total_penerimaan'] ?? 0) }}</div>
                    <div class="angka-ringkas-sub">Pertumbuhan: {{ $ak['pertumbuhan_penerimaan_persen_label'] ?? '-' }}</div>
                </td>
                <td>
                    <div class="angka-ringkas-label">Akumulasi Penyaluran</div>
                    <div class="angka-ringkas-nilai">{{ $rupiah($ak['total_penyaluran'] ?? 0) }}</div>
                    <div class="angka-ringkas-sub">Rasio Penyaluran: {{ $ak['rasio_penyaluran_label'] ?? '-' }}</div>
                </td>
                <td>
                    <div class="angka-ringkas-label">Capaian Penerimaan RKAT (5 Thn)</div>
                    <div class="angka-ringkas-nilai">{{ $ak['persen_l2_label'] ?? '-' }}</div>
                    <div class="angka-ringkas-sub">Target: {{ $rupiah($ak['total_target_l2'] ?? 0) }}</div>
                </td>
                <td>
                    <div class="angka-ringkas-label">Jangkauan Unik 5 Tahun</div>
                    <div class="angka-ringkas-nilai">{{ $angka($ak['muzakki_unik_5_tahun'] ?? 0) }} / {{ $angka($ak['mustahik_unik_5_tahun'] ?? 0) }}</div>
                    <div class="angka-ringkas-sub">Muzakki / Mustahik terbantu</div>
                </td>
            </tr>
        </table>

        <div class="bab-judul">BAB II: TREN KINERJA 5 TAHUNAN ({{ $laporan->tahun_mulai }}-{{ $laporan->tahun_selesai }})</div>

        <table class="data-tabel">
            <thead>
                <tr>
                    <th style="width: 9%">Tahun</th>
                    <th class="kanan" style="width: 19%">Target Penerimaan</th>
                    <th class="kanan" style="width: 19%">Penerimaan Final</th>
                    <th class="kanan" style="width: 10%">Capaian</th>
                    <th class="kanan" style="width: 19%">Penyaluran</th>
                    <th class="kanan" style="width: 10%">Rasio</th>
                    <th class="kanan" style="width: 14%">Muzakki / Mustahik</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($perTahun as $baris)
                    <tr>
                        <td><strong>{{ $baris['tahun'] }}</strong></td>
                        <td class="kanan">{{ $rupiah($baris['target_rkat_l2'] ?? 0) }}</td>
                        <td class="kanan">{{ $rupiah($baris['total_penerimaan'] ?? 0) }}</td>
                        <td class="kanan">{{ $baris['persen_l2_label'] ?? '-' }}</td>
                        <td class="kanan">{{ $rupiah($baris['total_penyaluran'] ?? 0) }}</td>
                        <td class="kanan">{{ $baris['rasio_penyaluran_label'] ?? '-' }}</td>
                        <td class="kanan">{{ $angka($baris['muzakki_menyetor'] ?? 0) }} / {{ $angka($baris['mustahik_terbantu'] ?? 0) }}</td>
                    </tr>
                @endforeach
                <tr style="background: #f2f2f2; font-weight: bold;">
                    <td>AKUM.</td>
                    <td class="kanan">{{ $rupiah($ak['total_target_l2'] ?? 0) }}</td>
                    <td class="kanan">{{ $rupiah($ak['total_penerimaan'] ?? 0) }}</td>
                    <td class="kanan">{{ $ak['persen_l2_label'] ?? '-' }}</td>
                    <td class="kanan">{{ $rupiah($ak['total_penyaluran'] ?? 0) }}</td>
                    <td class="kanan">{{ $ak['rasio_penyaluran_label'] ?? '-' }}</td>
                    <td class="kanan">{{ $angka($ak['muzakki_unik_5_tahun'] ?? 0) }} / {{ $angka($ak['mustahik_unik_5_tahun'] ?? 0) }}</td>
                </tr>
            </tbody>
        </table>
    @endif

    <div class="bab-judul">BAB III: KOMPOSISI DANA &amp; PENYALURAN</div>

    <div class="sub-tabel-judul">3.1 Komposisi Penerimaan per Jenis &amp; Sumber Dana</div>
    <table class="data-tabel">
        <thead>
            <tr>
                <th style="width: 14%">Kode</th>
                <th style="width: 24%">Jenis Dana</th>
                <th>Sumber Dana</th>
                <th class="kanan" style="width: 26%">Nominal</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($perSumberDana as $sd)
                <tr>
                    <td>{{ $sd['kode'] }}</td>
                    <td>{{ $sd['jenis_dana'] }}</td>
                    <td>{{ $sd['label'] }}</td>
                    <td class="kanan">{{ $rupiah($sd['nilai'] ?? 0) }}</td>
                </tr>
            @endforeach
            <tr style="background: #f2f2f2; font-weight: bold;">
                <td colspan="3">
                    Ringkasan Jenis Dana:
                    @foreach ($komposisiDana as $kdItem)
                        {{ $kdItem['label'] }} {{ $rupiah($kdItem['nilai'] ?? 0) }}@if (! $loop->last) · @endif
                    @endforeach
                </td>
                <td class="kanan">{{ $rupiah(collect($komposisiDana)->sum('nilai')) }}</td>
            </tr>
        </tbody>
    </table>

    <div class="sub-tabel-judul">3.2 Penyaluran per Asnaf &amp; Program</div>
    <table class="data-tabel">
        <thead>
            <tr>
                <th style="width: 50%">Distribusi per Asnaf / Non-Zakat</th>
                <th style="width: 50%">Distribusi per Program</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td>
                    @forelse ($perAsnaf as $a)
                        <div>{{ $a['label'] }}: <strong>{{ $rupiah($a['nilai']) }}</strong></div>
                    @empty
                        <div>Belum ada penyaluran dicairkan pada periode ini.</div>
                    @endforelse
                </td>
                <td>
                    @forelse ($perProgram as $pr)
                        <div>{{ $pr['label'] }}: <strong>{{ $rupiah($pr['nilai']) }}</strong></div>
                    @empty
                        <div>Belum ada penyaluran dicairkan pada periode ini.</div>
                    @endforelse
                </td>
            </tr>
        </tbody>
    </table>

    <div class="bab-judul">BAB IV: ANALISIS CAPAIAN, KENDALA &amp; TINDAK LANJUT</div>

    <div class="sub-tabel-judul">4.1 Analisis Capaian</div>
    @if (! empty($laporan->analisis_capaian))
        <div class="narasi-blok">{!! nl2br(e($laporan->analisis_capaian)) !!}</div>
    @else
        <div class="narasi-blok" style="color: #444444; font-style: italic;">Belum ada catatan analisis capaian.</div>
    @endif

    <div class="sub-tabel-judul">4.2 Kendala &amp; Rencana Tindak Lanjut</div>
    @if (! empty($laporan->kendala_tindak_lanjut))
        <div class="narasi-blok">{!! nl2br(e($laporan->kendala_tindak_lanjut)) !!}</div>
    @else
        <div class="narasi-blok" style="color: #444444; font-style: italic;">Belum ada catatan kendala dan tindak lanjut.</div>
    @endif

    @if (! empty($laporan->catatan_pengesahan))
        <div class="sub-tabel-judul">4.3 Catatan Pengesahan</div>
        <div class="narasi-blok">{{ $laporan->catatan_pengesahan }}</div>
    @endif

    @include('pdf.partials.tanda-tangan')
@endsection
