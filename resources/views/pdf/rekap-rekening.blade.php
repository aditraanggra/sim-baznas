@extends('pdf.layouts.dokumen')

@section('konten')
    <div class="judul-dokumen">{{ $judul }}</div>
    <div class="nomor-dokumen">
        Periode: {{ $periode_label }} | Dicetak: {{ now()->timezone('Asia/Jakarta')->translatedFormat('d F Y H:i') }} WIB
    </div>

    @if ($mode === 'mutasi_bank')
        @php
            $rek = $buku['rekening'];
        @endphp
        <table class="meta-tabel" style="font-size: 9pt; margin-top: 6pt;">
            <tr>
                <td class="label" style="width: 18%;">Bank &amp; Rekening</td>
                <td class="titik">:</td>
                <td style="width: 32%;"><strong>{{ $rek['bank'] }}</strong> ({{ $rek['no_rekening'] }})</td>
                <td class="label" style="width: 18%;">Saldo Awal</td>
                <td class="titik">:</td>
                <td><strong>Rp {{ number_format((int) $buku['saldo_awal'], 0, ',', '.') }}</strong></td>
            </tr>
            <tr>
                <td class="label">Atas Nama</td>
                <td class="titik">:</td>
                <td>{{ $rek['atas_nama'] }}{{ $rek['jenis_dana'] ? ' - '.$rek['jenis_dana'] : '' }}</td>
                <td class="label">Rekening Masuk</td>
                <td class="titik">:</td>
                <td>Rp {{ number_format((int) $buku['total_masuk'], 0, ',', '.') }}</td>
            </tr>
            <tr>
                <td class="label">Cut-off Saldo Awal</td>
                <td class="titik">:</td>
                <td>{{ $rek['tanggal_mulai'] ? \Carbon\Carbon::parse($rek['tanggal_mulai'])->format('d/m/Y') : 'Belum disetel' }}</td>
                <td class="label">Rekening Keluar</td>
                <td class="titik">:</td>
                <td>Rp {{ number_format((int) $buku['total_keluar'], 0, ',', '.') }}</td>
            </tr>
            <tr>
                <td class="label">Jumlah Baris</td>
                <td class="titik">:</td>
                <td>{{ number_format(count($buku['mutasi']), 0, ',', '.') }} transaksi final</td>
                <td class="label">Saldo Akhir</td>
                <td class="titik">:</td>
                <td><strong>Rp {{ number_format((int) $buku['saldo_akhir'], 0, ',', '.') }}</strong></td>
            </tr>
        </table>

        <table class="data-tabel" style="font-size: 8pt; margin-top: 8pt;">
            <thead>
                <tr>
                    <th style="width: 4%;">No</th>
                    <th style="width: 9%;">Tanggal</th>
                    <th style="width: 15%;">Nomor</th>
                    <th style="width: 16%;">Kategori</th>
                    <th style="width: 24%;">Keterangan / Rincian BA</th>
                    <th class="kanan" style="width: 10%;">Masuk (Rp)</th>
                    <th class="kanan" style="width: 10%;">Keluar (Rp)</th>
                    <th class="kanan" style="width: 12%;">Saldo (Rp)</th>
                </tr>
            </thead>
            <tbody>
                <tr>
                    <td>-</td>
                    <td>{{ \Carbon\Carbon::parse($buku['tanggal_awal'])->format('d/m/Y') }}</td>
                    <td>-</td>
                    <td>Saldo Awal Periode</td>
                    <td>Saldo terbawa sebelum periode dimulai</td>
                    <td class="kanan">-</td>
                    <td class="kanan">-</td>
                    <td class="kanan"><strong>{{ number_format((int) $buku['saldo_awal'], 0, ',', '.') }}</strong></td>
                </tr>
                @forelse ($buku['mutasi'] as $idx => $row)
                    <tr>
                        <td>{{ $idx + 1 }}</td>
                        <td>{{ $row['tanggal_tampil'] }}</td>
                        <td>{{ $row['nomor'] ?? '-' }}</td>
                        <td>{{ $row['kategori_label'] }}</td>
                        <td>
                            {{ $row['keterangan'] }}
                            @if (! empty($row['daftar_ba']))
                                <br><span style="font-size: 7pt;">BA: {{ collect($row['daftar_ba'])->pluck('nomor')->implode(', ') }}</span>
                            @endif
                        </td>
                        <td class="kanan">{{ $row['masuk'] > 0 ? number_format((int) $row['masuk'], 0, ',', '.') : '-' }}</td>
                        <td class="kanan">{{ $row['keluar'] > 0 ? number_format((int) $row['keluar'], 0, ',', '.') : '-' }}</td>
                        <td class="kanan"><strong>{{ number_format((int) $row['saldo_berjalan'], 0, ',', '.') }}</strong></td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="8" style="text-align: center; padding: 10pt;">Belum ada transaksi final pada rentang tanggal ini.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    @else
        <table class="data-tabel" style="font-size: 8.5pt; margin-top: 8pt;">
            <thead>
                <tr>
                    <th style="width: 4%;">No</th>
                    <th style="width: 18%;">Bank</th>
                    <th style="width: 15%;">No. Rekening</th>
                    <th style="width: 13%;">Jenis Dana</th>
                    <th class="kanan" style="width: 12%;">Saldo Awal (Rp)</th>
                    <th class="kanan" style="width: 12%;">Rekening Masuk (Rp)</th>
                    <th class="kanan" style="width: 12%;">Rekening Keluar (Rp)</th>
                    <th class="kanan" style="width: 14%;">Saldo Akhir (Rp)</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($ringkasan['daftar_bank'] as $idx => $bank)
                    <tr>
                        <td>{{ $idx + 1 }}</td>
                        <td>
                            <strong>{{ $bank['bank'] }}</strong>
                            @if (! $bank['aktif'])
                                (Nonaktif)
                            @endif
                        </td>
                        <td>{{ $bank['no_rekening'] }}</td>
                        <td>{{ $bank['jenis_dana'] ?? 'Umum' }}</td>
                        <td class="kanan">{{ number_format((int) $bank['saldo_awal'], 0, ',', '.') }}</td>
                        <td class="kanan">{{ number_format((int) $bank['total_masuk'], 0, ',', '.') }}</td>
                        <td class="kanan">{{ number_format((int) $bank['total_keluar'], 0, ',', '.') }}</td>
                        <td class="kanan"><strong>{{ number_format((int) $bank['saldo_akhir'], 0, ',', '.') }}</strong></td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="8" style="text-align: center; padding: 10pt;">Belum ada rekening bank terdaftar.</td>
                    </tr>
                @endforelse
                <tr style="background-color: #f3f4f6;">
                    <td colspan="4"><strong>TOTAL SELURUH BANK</strong></td>
                    <td class="kanan"><strong>{{ number_format((int) $ringkasan['grand_total']['saldo_awal'], 0, ',', '.') }}</strong></td>
                    <td class="kanan"><strong>{{ number_format((int) $ringkasan['grand_total']['total_masuk'], 0, ',', '.') }}</strong></td>
                    <td class="kanan"><strong>{{ number_format((int) $ringkasan['grand_total']['total_keluar'], 0, ',', '.') }}</strong></td>
                    <td class="kanan"><strong>{{ number_format((int) $ringkasan['grand_total']['saldo_akhir'], 0, ',', '.') }}</strong></td>
                </tr>
            </tbody>
        </table>

        <div style="font-weight: bold; font-size: 9.5pt; margin: 10pt 0 4pt;">Rincian Transaksi Final Periode Terpilih ({{ count($transaksi) }} transaksi)</div>
        <table class="data-tabel" style="font-size: 7.5pt; margin-top: 4pt;">
            <thead>
                <tr>
                    <th style="width: 4%;">No</th>
                    <th style="width: 9%;">Tanggal</th>
                    <th style="width: 15%;">Nomor</th>
                    <th style="width: 16%;">Rekening Bank</th>
                    <th style="width: 9%;">Arah</th>
                    <th style="width: 15%;">Kategori</th>
                    <th style="width: 20%;">Keterangan / BA</th>
                    <th class="kanan" style="width: 12%;">Nominal (Rp)</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($transaksi as $idx => $trx)
                    <tr>
                        <td>{{ $idx + 1 }}</td>
                        <td>{{ $trx->tanggal?->format('d/m/Y') }}</td>
                        <td>{{ $trx->nomor ?? '-' }}</td>
                        <td>{{ $trx->rekeningBank ? $trx->rekeningBank->bank.' ('.$trx->rekeningBank->no_rekening.')' : '-' }}</td>
                        <td>{{ $trx->arah === 'masuk' ? 'Rekening Masuk' : 'Rekening Keluar' }}</td>
                        <td>{{ $trx->labelKategori() }}</td>
                        <td>
                            {{ $trx->keterangan }}
                            @if ($trx->alokasiBa->isNotEmpty())
                                <br><span>BA: {{ $trx->alokasiBa->map(fn ($a) => $a->beritaAcara?->nomor)->filter()->implode(', ') }}</span>
                            @endif
                        </td>
                        <td class="kanan"><strong>{{ number_format((int) $trx->nominal, 0, ',', '.') }}</strong></td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="8" style="text-align: center; padding: 10pt;">Belum ada transaksi final pada periode ini.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    @endif
@endsection
