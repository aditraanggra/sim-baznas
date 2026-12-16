@extends('pdf.layouts.dokumen')

@section('konten')
    @php
        $labelBagian = [
            'L2' => 'Rencana Penerimaan ZIS',
            'L2/LN' => 'Penerimaan Luar Neraca',
            'L3' => 'Rencana Penyaluran Berdasarkan Asnaf',
            'L4' => 'Rencana Penyaluran Berdasarkan Program',
            'L5' => 'Rencana Penggalangan Muzakki dan Mustahik',
            'L6' => 'Rencana Penerimaan Dana Operasional',
            'L7' => 'Rencana Penggunaan Dana Operasional',
        ];
        $labelBagianRingkas = [
            'L2' => 'Penerimaan ZIS',
            'L2/LN' => 'Luar Neraca',
            'L3' => 'Penyaluran Asnaf',
            'L4' => 'Penyaluran Program',
            'L5' => 'Muzakki & Mustahik',
            'L6' => 'Terima Operasional',
            'L7' => 'Guna Operasional',
        ];
    @endphp

    <div class="judul-dokumen">{{ $judul }}</div>
    <div class="nomor-dokumen">
        Periode: {{ $periode }}
        @if (! empty($lampiran))
            · {{ $labelBagian[$lampiran] ?? $lampiran }}
        @endif
    </div>

    <table class="meta-tabel">
        <tr>
            <td class="label">Tahun Anggaran</td>
            <td class="titik">:</td>
            <td>{{ $tahun }} ({{ strtoupper($hasil['status_tahun']) }})</td>
            <td class="label">Sifat Data</td>
            <td class="titik">:</td>
            <td>Plotting Pengendalian (Independen dari RKAT)</td>
        </tr>
    </table>

    @if ($mode === 'evaluasi')
        <table class="data-tabel">
            <thead>
                <tr>
                    <th style="width: 10%">Kode Pos</th>
                    <th style="width: 14%">Bagian</th>
                    <th>Uraian Pos Anggaran</th>
                    <th class="kanan" style="width: 16%">Plotting</th>
                    <th class="kanan" style="width: 16%">Realisasi Aktual</th>
                    <th class="kanan" style="width: 15%">Selisih</th>
                    <th class="kanan" style="width: 9%">Capaian</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($hasil['baris'] as $b)
                    @php
                        $isInduk = $b['agregasi'] === 'jumlah_anak';
                        $satuan = $b['tipe_nilai'] === 'rupiah' ? '' : ' ' . $b['tipe_nilai'];
                    @endphp
                    <tr @if ($isInduk) style="background: #f4f4f4; font-weight: bold;" @endif>
                        <td>{{ preg_replace('#^L\d(/LN)?/#', '', (string) $b['kode']) }}</td>
                        <td>{{ $labelBagianRingkas[$b['grup']] ?? $b['grup'] }}</td>
                        <td style="padding-left: {{ 6 + max(0, $b['tingkat'] - 1) * 10 }}pt;">{{ $b['nama'] }}</td>
                        <td class="kanan">{{ number_format((int) $b['plotting'], 0, ',', '.') }}{{ $satuan }}</td>
                        <td class="kanan">{{ number_format((int) $b['realisasi'], 0, ',', '.') }}{{ $satuan }}</td>
                        <td class="kanan">{{ number_format((int) $b['selisih'], 0, ',', '.') }}{{ $satuan }}</td>
                        <td class="kanan">{{ $b['persen_label'] }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" style="text-align: center;">Tidak ada data pos anggaran untuk filter yang dipilih.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    @else
        <table class="data-tabel" style="font-size: 7pt;">
            <thead>
                <tr>
                    <th style="width: 7%">Kode</th>
                    <th style="width: 22%">Uraian Pos</th>
                    @foreach (['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'] as $nmBln)
                        <th class="kanan">{{ $nmBln }}</th>
                    @endforeach
                    <th class="kanan" style="width: 8%">Total</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($hasil['baris'] as $b)
                    @php
                        $isInduk = $b['agregasi'] === 'jumlah_anak';
                    @endphp
                    <tr @if ($isInduk) style="background: #f4f4f4; font-weight: bold;" @endif>
                        <td>{{ preg_replace('#^L\d(/LN)?/#', '', (string) $b['kode']) }}</td>
                        <td style="padding-left: {{ 4 + max(0, $b['tingkat'] - 1) * 8 }}pt;">{{ $b['nama'] }}</td>
                        @for ($m = 1; $m <= 12; $m++)
                            <td class="kanan">{{ number_format((int) ($b['bulanan'][$m] ?? 0), 0, ',', '.') }}</td>
                        @endfor
                        <td class="kanan"><strong>{{ number_format((int) $b['total_tahun'], 0, ',', '.') }}</strong></td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="15" style="text-align: center;">Tidak ada data pos anggaran untuk filter yang dipilih.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    @endif
@endsection
