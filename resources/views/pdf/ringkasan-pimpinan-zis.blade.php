@extends('pdf.layouts.dokumen')

@section('konten')
    @php
        $periode = $kinerja['periode'] ?? [];
        $labelPeriode = $periode['label_periode'] ?? "Tahun {$tahun}";
        $pk = $kinerja['posisi_keuangan'] ?? [];
        $laporanFinal = $pk['laporan_final'] ?? null;
        $rekapRekening = $pk['rekap_rekening'] ?? ['rincian_bank' => [], 'total_kas_bank' => 0, 'tanggal_cutoff' => '-'];
        $saldoKelompok = $pk['saldo_dana_kelompok'] ?? [];

        $kp = $kinerja['kinerja_pengumpulan'] ?? [];
        $kd = $kinerja['kinerja_distribusi'] ?? [];
        $ko = $kinerja['kinerja_operasional'] ?? [];
        $ku = $kinerja['kinerja_upz'] ?? [];
        $ringkasUpz = $ku['ringkasan'] ?? [];
        $lampiran = $kinerja['ringkasan_lampiran'] ?? [];

        $rupiah = fn (int|float $v) => 'Rp '.number_format((int) $v, 0, ',', '.');
        $angka = fn (int|float $v) => number_format((int) $v, 0, ',', '.');
        $seksiJudul = 'font-weight: bold; font-size: 10.5pt; margin: 12pt 0 4pt; border-bottom: 1pt solid #000000; padding-bottom: 2pt;';
        $subJudul = 'font-weight: bold; margin: 8pt 0 3pt;';
    @endphp

    <div class="judul-dokumen">LAPORAN PENGELOLAAN ZIS BAZNAS KABUPATEN CIANJUR</div>
    <div class="nomor-dokumen">
        Periode: {{ $labelPeriode }} · Data agregat non-pribadi · Diperbarui per {{ $kinerja['diperbarui_pada'] ?? '-' }}
    </div>

    <table class="meta-tabel">
        <tr>
            <td class="label">Periode Laporan</td>
            <td class="titik">:</td>
            <td>{{ $labelPeriode }}</td>
            <td class="label">Versi Acuan RKAT</td>
            <td class="titik">:</td>
            <td>{{ $kinerja['versi_rkat'] ?? 'Belum ada versi disahkan' }}</td>
        </tr>
        <tr>
            <td class="label">Total Penerimaan Final</td>
            <td class="titik">:</td>
            <td><strong>{{ $rupiah($kp['total_penerimaan'] ?? 0) }}</strong> ({{ $angka($kp['jumlah_transaksi'] ?? 0) }} transaksi)</td>
            <td class="label">Total Penyaluran Dicairkan</td>
            <td class="titik">:</td>
            <td><strong>{{ $rupiah($kd['total_penyaluran'] ?? 0) }}</strong> ({{ $angka($kd['mustahik_terbantu'] ?? 0) }} mustahik)</td>
        </tr>
        <tr>
            <td class="label">Belanja Operasional (L7)</td>
            <td class="titik">:</td>
            <td><strong>{{ $rupiah($ko['realisasi_l7'] ?? 0) }}</strong> (Serapan {{ $ko['persen_serapan_l7_label'] ?? '-' }})</td>
            <td class="label">UPZ Aktif Menyetor</td>
            <td class="titik">:</td>
            <td>{{ $angka($ringkasUpz['upz_menyetor'] ?? 0) }} dari {{ $angka($ringkasUpz['total_upz_aktif'] ?? 0) }} UPZ ({{ $ringkasUpz['persen_partisipasi_label'] ?? '-' }})</td>
        </tr>
    </table>

    {{-- BAGIAN 1: POSISI KEUANGAN --}}
    <div style="{{ $seksiJudul }}">1. Posisi Keuangan</div>
    @if ($laporanFinal)
        <p style="{{ $subJudul }}">1.1 Ringkasan Posisi Keuangan Final ({{ $laporanFinal['periode_label'] }} · Cut-off {{ $laporanFinal['cutoff_label_upper'] }})</p>
        <table class="data-tabel">
            <thead>
                <tr>
                    <th>Uraian</th>
                    <th class="kanan" style="width: 28%">Nominal</th>
                </tr>
            </thead>
            <tbody>
                <tr style="font-weight: bold; background: #f4f4f4;">
                    <td>Saldo Awal</td>
                    <td class="kanan">{{ $rupiah($laporanFinal['saldo_awal'] ?? 0) }}</td>
                </tr>
                @foreach ($laporanFinal['penerimaan_items'] ?? [] as $item)
                    <tr>
                        <td style="padding-left: 14pt;">(+) {{ $item['uraian'] }}</td>
                        <td class="kanan">{{ $rupiah($item['nominal'] ?? 0) }}</td>
                    </tr>
                @endforeach
                <tr style="font-weight: bold;">
                    <td>Jumlah Penerimaan</td>
                    <td class="kanan">{{ $rupiah($laporanFinal['jumlah_penerimaan'] ?? 0) }}</td>
                </tr>
                <tr style="font-weight: bold; background: #f4f4f4;">
                    <td>Jumlah Posisi Keuangan (Saldo Awal + Penerimaan)</td>
                    <td class="kanan">{{ $rupiah($laporanFinal['jumlah_posisi_keuangan'] ?? 0) }}</td>
                </tr>
                @foreach ($laporanFinal['pengeluaran_items'] ?? [] as $item)
                    <tr>
                        <td style="padding-left: 14pt;">(-) {{ $item['uraian'] }}</td>
                        <td class="kanan">{{ $rupiah($item['nominal'] ?? 0) }}</td>
                    </tr>
                @endforeach
                <tr style="font-weight: bold;">
                    <td>Jumlah Pengeluaran</td>
                    <td class="kanan">{{ $rupiah($laporanFinal['jumlah_pengeluaran'] ?? 0) }}</td>
                </tr>
                <tr style="font-weight: bold; background: #f4f4f4;">
                    <td>Saldo Akhir Seharusnya</td>
                    <td class="kanan">{{ $rupiah($laporanFinal['saldo_seharusnya'] ?? 0) }}</td>
                </tr>
                <tr>
                    <td style="padding-left: 14pt;">Kas Bank</td>
                    <td class="kanan">{{ $rupiah($laporanFinal['kas_bank'] ?? 0) }}</td>
                </tr>
                <tr>
                    <td style="padding-left: 14pt;">Kas Tunai</td>
                    <td class="kanan">{{ $rupiah($laporanFinal['kas_tunai'] ?? 0) }}</td>
                </tr>
                <tr style="font-weight: bold;">
                    <td>Jumlah Saldo Dana (Bank + Tunai) · Status: {{ ($laporanFinal['seimbang'] ?? false) ? 'Seimbang' : 'Selisih '.$rupiah($laporanFinal['selisih'] ?? 0) }}</td>
                    <td class="kanan">{{ $rupiah($laporanFinal['jumlah_saldo_dana'] ?? 0) }}</td>
                </tr>
            </tbody>
        </table>
    @else
        <p style="margin: 4pt 0 8pt;">Belum ada Laporan Posisi Keuangan berstatus final pada periode ini.</p>
    @endif

    <p style="{{ $subJudul }}">1.2 Saldo Akhir per Rekening Bank (per {{ $rekapRekening['tanggal_cutoff'] ?? '-' }})</p>
    <table class="data-tabel">
        <thead>
            <tr>
                <th>Bank</th>
                <th style="width: 24%">No. Rekening</th>
                <th style="width: 20%">Jenis Dana</th>
                <th class="kanan" style="width: 24%">Saldo Akhir</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($rekapRekening['rincian_bank'] ?? [] as $bank)
                <tr>
                    <td>{{ $bank['bank'] }}</td>
                    <td>{{ $bank['no_rekening'] }}</td>
                    <td>{{ $bank['jenis_dana'] ?? '-' }}</td>
                    <td class="kanan">{{ $rupiah($bank['saldo_akhir'] ?? 0) }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="4">Belum ada rekening bank aktif tercatat.</td>
                </tr>
            @endforelse
            <tr style="font-weight: bold; background: #f4f4f4;">
                <td colspan="3">TOTAL SALDO KAS BANK</td>
                <td class="kanan">{{ $rupiah($rekapRekening['total_kas_bank'] ?? 0) }}</td>
            </tr>
        </tbody>
    </table>

    <p style="{{ $subJudul }}">1.3 Ringkasan Saldo Dana per Kelompok (Jurnal Posted PSAK 109)</p>
    <table class="data-tabel">
        <thead>
            <tr>
                <th>Kelompok Dana</th>
                <th class="kanan" style="width: 22%">Penerimaan</th>
                <th class="kanan" style="width: 22%">Penyaluran / Beban</th>
                <th class="kanan" style="width: 22%">Saldo Akhir</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($saldoKelompok as $sk)
                <tr>
                    <td>{{ $sk['nama'] }}</td>
                    <td class="kanan">{{ $rupiah($sk['penerimaan'] ?? 0) }}</td>
                    <td class="kanan">{{ $rupiah($sk['penyaluran_beban'] ?? 0) }}</td>
                    <td class="kanan">{{ $rupiah($sk['saldo_akhir'] ?? 0) }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    {{-- BAGIAN 2: KINERJA PENGUMPULAN --}}
    <div style="{{ $seksiJudul }}">2. Kinerja Pengumpulan</div>
    <table class="meta-tabel">
        <tr>
            <td class="label">Total Penerimaan</td>
            <td class="titik">:</td>
            <td><strong>{{ $rupiah($kp['total_penerimaan'] ?? 0) }}</strong> (Target RKAT L2: {{ $rupiah($lampiran['L2']['target_rkat'] ?? 0) }} · {{ $lampiran['L2']['persen_label'] ?? '-' }})</td>
            <td class="label">Muzakki Menyetor</td>
            <td class="titik">:</td>
            <td>{{ $angka($kp['muzakki_menyetor'] ?? 0) }} (Perorangan: {{ $angka($kp['muzakki_perorangan_menyetor'] ?? 0) }}, Lembaga: {{ $angka($kp['muzakki_lembaga_menyetor'] ?? 0) }}) · Aktif: {{ $angka($kp['total_muzakki_aktif'] ?? 0) }}</td>
        </tr>
        <tr>
            <td class="label">Langsung BAZNAS</td>
            <td class="titik">:</td>
            <td>{{ $rupiah($kp['total_langsung'] ?? 0) }}</td>
            <td class="label">Melalui UPZ</td>
            <td class="titik">:</td>
            <td>{{ $rupiah($kp['total_upz'] ?? 0) }} ({{ $angka($kp['upz_menyetor'] ?? 0) }}/{{ $angka($kp['total_upz_aktif'] ?? 0) }} UPZ)</td>
        </tr>
    </table>

    <p style="{{ $subJudul }}">2.1 Pengumpulan per Jenis &amp; Sumber Dana</p>
    <table class="data-tabel">
        <thead>
            <tr>
                <th style="width: 14%">Kode</th>
                <th style="width: 24%">Jenis Dana</th>
                <th>Sumber Dana</th>
                <th class="kanan" style="width: 24%">Nominal</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($kp['per_sumber_dana'] ?? [] as $sd)
                <tr>
                    <td>{{ $sd['kode'] }}</td>
                    <td>{{ $sd['jenis_dana'] }}</td>
                    <td>{{ $sd['label'] }}</td>
                    <td class="kanan">{{ $rupiah($sd['nilai'] ?? 0) }}</td>
                </tr>
            @endforeach
            <tr style="font-weight: bold; background: #f4f4f4;">
                <td colspan="3">TOTAL PENGUMPULAN</td>
                <td class="kanan">{{ $rupiah($kp['total_penerimaan'] ?? 0) }}</td>
            </tr>
        </tbody>
    </table>

    @if (!empty($kp['penerimaan_posisi_keuangan']))
        <p style="{{ $subJudul }}">2.2 Rincian Penerimaan pada Posisi Keuangan Final ({{ $kp['penerimaan_posisi_keuangan']['periode_label'] }})</p>
        <table class="data-tabel">
            <thead>
                <tr>
                    <th>Kategori Penerimaan</th>
                    <th class="kanan" style="width: 24%">Nominal</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($kp['penerimaan_posisi_keuangan']['items'] ?? [] as $item)
                    <tr>
                        <td>{{ $item['uraian'] }}</td>
                        <td class="kanan">{{ $rupiah($item['nominal'] ?? 0) }}</td>
                    </tr>
                @endforeach
                <tr style="font-weight: bold; background: #f4f4f4;">
                    <td>JUMLAH PENERIMAAN POSISI KEUANGAN</td>
                    <td class="kanan">{{ $rupiah($kp['penerimaan_posisi_keuangan']['jumlah_penerimaan'] ?? 0) }}</td>
                </tr>
            </tbody>
        </table>
    @endif

    <p style="{{ $subJudul }}">2.3 Pengumpulan per Kecamatan</p>
    <table class="data-tabel">
        <thead>
            <tr>
                <th>Kecamatan</th>
                <th class="kanan" style="width: 16%">Transaksi</th>
                <th class="kanan" style="width: 16%">Muzakki</th>
                <th class="kanan" style="width: 24%">Nominal</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($kp['per_kecamatan'] ?? [] as $kec)
                <tr>
                    <td>{{ $kec['kecamatan'] }}</td>
                    <td class="kanan">{{ $angka($kec['jumlah_transaksi'] ?? 0) }}</td>
                    <td class="kanan">{{ $angka($kec['jumlah_muzakki'] ?? 0) }}</td>
                    <td class="kanan">{{ $rupiah($kec['nilai'] ?? 0) }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="4">Belum ada penerimaan final pada periode ini.</td>
                </tr>
            @endforelse
        </tbody>
    </table>

    {{-- BAGIAN 3: KINERJA PENYALURAN --}}
    <div style="{{ $seksiJudul }}">3. Kinerja Penyaluran</div>
    <table class="meta-tabel">
        <tr>
            <td class="label">Total Penyaluran Dicairkan</td>
            <td class="titik">:</td>
            <td><strong>{{ $rupiah($kd['total_penyaluran'] ?? 0) }}</strong> (Target RKAT L3: {{ $rupiah($lampiran['L3']['target_rkat'] ?? 0) }} · {{ $lampiran['L3']['persen_label'] ?? '-' }})</td>
            <td class="label">Rasio Penyaluran</td>
            <td class="titik">:</td>
            <td><strong>{{ $kd['rasio_penyaluran_label'] ?? '-' }}</strong></td>
        </tr>
        <tr>
            <td class="label">Pendistribusian</td>
            <td class="titik">:</td>
            <td>{{ $rupiah($kd['total_pendistribusian'] ?? 0) }}</td>
            <td class="label">Pendayagunaan</td>
            <td class="titik">:</td>
            <td>{{ $rupiah($kd['total_pendayagunaan'] ?? 0) }}</td>
        </tr>
    </table>

    <p style="{{ $subJudul }}">3.1 Penyaluran per Program &amp; Asnaf</p>
    <table class="data-tabel">
        <thead>
            <tr>
                <th style="width: 50%">Per Program</th>
                <th style="width: 50%">Per Asnaf / Non-Zakat</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td>
                    @forelse ($kd['penyaluran_per_program'] ?? [] as $pr)
                        <div>{{ $pr['label'] }}: <strong>{{ $rupiah($pr['nilai']) }}</strong></div>
                    @empty
                        <div>Belum ada penyaluran dicairkan pada periode ini.</div>
                    @endforelse
                </td>
                <td>
                    @forelse ($kd['penyaluran_per_asnaf'] ?? [] as $a)
                        <div>{{ $a['label'] }}: <strong>{{ $rupiah($a['nilai']) }}</strong></div>
                    @empty
                        <div>Belum ada penyaluran dicairkan pada periode ini.</div>
                    @endforelse
                </td>
            </tr>
        </tbody>
    </table>

    <p style="{{ $subJudul }}">3.2 Penyaluran per Kecamatan</p>
    <table class="data-tabel">
        <thead>
            <tr>
                <th>Kecamatan</th>
                <th class="kanan" style="width: 16%">Transaksi</th>
                <th class="kanan" style="width: 16%">Mustahik</th>
                <th class="kanan" style="width: 24%">Nominal</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($kd['penyaluran_per_kecamatan'] ?? [] as $kec)
                <tr>
                    <td>{{ $kec['kecamatan'] }}</td>
                    <td class="kanan">{{ $angka($kec['jumlah_transaksi'] ?? 0) }}</td>
                    <td class="kanan">{{ $angka($kec['mustahik_terbantu'] ?? 0) }}</td>
                    <td class="kanan">{{ $rupiah($kec['nilai'] ?? 0) }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="4">Belum ada penyaluran dicairkan pada periode ini.</td>
                </tr>
            @endforelse
        </tbody>
    </table>

    {{-- BAGIAN 4: KINERJA OPERASIONAL --}}
    <div style="{{ $seksiJudul }}">4. Kinerja Operasional</div>
    <table class="meta-tabel">
        <tr>
            <td class="label">Target RKAT L7</td>
            <td class="titik">:</td>
            <td>{{ $rupiah($ko['target_rkat_l7'] ?? 0) }}</td>
            <td class="label">Realisasi Operasional</td>
            <td class="titik">:</td>
            <td><strong>{{ $rupiah($ko['realisasi_l7'] ?? 0) }}</strong> (Serapan {{ $ko['persen_serapan_l7_label'] ?? '-' }})</td>
        </tr>
        <tr>
            <td class="label">Estimasi Hak Amil</td>
            <td class="titik">:</td>
            <td>{{ $rupiah($ko['estimasi_hak_amil'] ?? 0) }}</td>
            <td class="label">Rasio terhadap Hak Amil</td>
            <td class="titik">:</td>
            <td><strong>{{ $ko['rasio_terhadap_hak_amil_label'] ?? '-' }}</strong> (vs Penerimaan: {{ $ko['rasio_terhadap_penerimaan_label'] ?? '-' }})</td>
        </tr>
    </table>

    <p style="{{ $subJudul }}">4.1 Realisasi Belanja Operasional per Pos RKAT L7</p>
    <table class="data-tabel">
        <thead>
            <tr>
                <th style="width: 14%">Kode</th>
                <th>Uraian Pos Anggaran L7</th>
                <th class="kanan" style="width: 20%">Target RKAT</th>
                <th class="kanan" style="width: 20%">Realisasi</th>
                <th class="kanan" style="width: 12%">Serapan</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($ko['per_pos_l7'] ?? [] as $pos)
                <tr>
                    <td>{{ $pos['kode'] }}</td>
                    <td>{{ $pos['nama'] }}</td>
                    <td class="kanan">{{ $rupiah($pos['target_rkat'] ?? 0) }}</td>
                    <td class="kanan">{{ $rupiah($pos['realisasi'] ?? 0) }}</td>
                    <td class="kanan">{{ $pos['persen_label'] ?? '-' }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="5">Belum ada pos L7 dengan target atau realisasi pada periode ini.</td>
                </tr>
            @endforelse
        </tbody>
    </table>

    @if (!empty($ko['pengeluaran_posisi_keuangan']))
        <p style="{{ $subJudul }}">4.2 Rincian Pengeluaran Operasional pada Posisi Keuangan Final ({{ $ko['pengeluaran_posisi_keuangan']['periode_label'] }})</p>
        <table class="data-tabel">
            <thead>
                <tr>
                    <th>Uraian Belanja Operasional</th>
                    <th class="kanan" style="width: 24%">Nominal</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($ko['pengeluaran_posisi_keuangan']['items'] ?? [] as $item)
                    <tr>
                        <td>{{ $item['uraian'] }}</td>
                        <td class="kanan">{{ $rupiah($item['nominal'] ?? 0) }}</td>
                    </tr>
                @endforeach
                <tr style="font-weight: bold; background: #f4f4f4;">
                    <td>TOTAL BELANJA OPERASIONAL POSISI KEUANGAN</td>
                    <td class="kanan">{{ $rupiah($ko['pengeluaran_posisi_keuangan']['total_operasional_posisi'] ?? 0) }}</td>
                </tr>
            </tbody>
        </table>
    @endif

    {{-- BAGIAN 5: KINERJA UPZ --}}
    <div style="{{ $seksiJudul }}">5. Kinerja UPZ</div>
    <table class="meta-tabel">
        <tr>
            <td class="label">Total UPZ Aktif</td>
            <td class="titik">:</td>
            <td>{{ $angka($ringkasUpz['total_upz_aktif'] ?? 0) }} lembaga</td>
            <td class="label">UPZ Menyetor / Belum</td>
            <td class="titik">:</td>
            <td>{{ $angka($ringkasUpz['upz_menyetor'] ?? 0) }} menyetor · {{ $angka($ringkasUpz['upz_belum_menyetor'] ?? 0) }} belum ({{ $ringkasUpz['persen_partisipasi_label'] ?? '-' }})</td>
        </tr>
        <tr>
            <td class="label">Total Setoran UPZ</td>
            <td class="titik">:</td>
            <td><strong>{{ $rupiah($ringkasUpz['total_setoran_upz'] ?? 0) }}</strong> ({{ $angka($ringkasUpz['jumlah_transaksi_upz'] ?? 0) }} transaksi)</td>
            <td class="label">Porsi terhadap Pengumpulan</td>
            <td class="titik">:</td>
            <td>{{ $ringkasUpz['porsi_terhadap_pengumpulan_label'] ?? '-' }}</td>
        </tr>
    </table>

    <p style="{{ $subJudul }}">5.1 Rekap Setoran per Jenis UPZ</p>
    <table class="data-tabel">
        <thead>
            <tr>
                <th>Jenis UPZ</th>
                <th class="kanan" style="width: 14%">UPZ Aktif</th>
                <th class="kanan" style="width: 14%">Menyetor</th>
                <th class="kanan" style="width: 14%">Transaksi</th>
                <th class="kanan" style="width: 22%">Total Setoran</th>
                <th class="kanan" style="width: 12%">Porsi</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($ku['per_jenis_upz'] ?? [] as $ju)
                <tr>
                    <td>{{ $ju['nama'] }}</td>
                    <td class="kanan">{{ $angka($ju['total_upz_aktif'] ?? 0) }}</td>
                    <td class="kanan">{{ $angka($ju['upz_menyetor'] ?? 0) }}</td>
                    <td class="kanan">{{ $angka($ju['jumlah_transaksi'] ?? 0) }}</td>
                    <td class="kanan">{{ $rupiah($ju['total_setoran'] ?? 0) }}</td>
                    <td class="kanan">{{ $ju['porsi_label'] ?? '-' }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="6">Belum ada data jenis UPZ aktif.</td>
                </tr>
            @endforelse
        </tbody>
    </table>

    <p style="{{ $subJudul }}">5.2 Rekap Setoran UPZ per Kecamatan</p>
    <table class="data-tabel">
        <thead>
            <tr>
                <th>Kecamatan</th>
                <th class="kanan" style="width: 15%">UPZ Aktif</th>
                <th class="kanan" style="width: 15%">Menyetor</th>
                <th class="kanan" style="width: 15%">Transaksi</th>
                <th class="kanan" style="width: 24%">Total Setoran</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($ku['per_kecamatan'] ?? [] as $kec)
                <tr>
                    <td>{{ $kec['kecamatan'] }}</td>
                    <td class="kanan">{{ $angka($kec['total_upz_aktif'] ?? 0) }}</td>
                    <td class="kanan">{{ $angka($kec['upz_menyetor'] ?? 0) }}</td>
                    <td class="kanan">{{ $angka($kec['jumlah_transaksi'] ?? 0) }}</td>
                    <td class="kanan">{{ $rupiah($kec['total_setoran'] ?? 0) }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="5">Belum ada data UPZ per kecamatan.</td>
                </tr>
            @endforelse
        </tbody>
    </table>
@endsection
