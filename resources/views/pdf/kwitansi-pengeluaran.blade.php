@extends('pdf.layouts.dokumen')

@section('konten')
    <div class="judul-dokumen">KWITANSI PENGELUARAN KAS / BANK</div>
    <div class="nomor-dokumen">
        Nomor: {{ $pengeluaran->nomor ?? 'DRAFT (Belum Disetujui)' }}
        | Tanggal: {{ $pengeluaran->tanggal?->locale('id')->translatedFormat('d F Y') }}
    </div>

    <table class="meta-tabel" style="font-size: 9pt; margin-top: 8pt;">
        <tr>
            <td class="label" style="width: 24%;">Jenis Pengeluaran</td>
            <td class="titik">:</td>
            <td style="width: 28%;">{{ ucfirst(str_replace('_', ' ', $pengeluaran->jenis)) }}</td>
            <td class="label" style="width: 20%;">Kelompok Dana</td>
            <td class="titik">:</td>
            <td>{{ $pengeluaran->danaKelompok?->nama ?? '-' }}</td>
        </tr>
        <tr>
            <td class="label">Dibayarkan Kepada</td>
            <td class="titik">:</td>
            <td><strong>{{ $pengeluaran->penerima }}</strong></td>
            <td class="label">Metode Pembayaran</td>
            <td class="titik">:</td>
            <td>{{ $pengeluaran->metodeBayar?->nama ?? '-' }}</td>
        </tr>
        @if (\App\Services\FiturService::akuntansiAktif())
            <tr>
                <td class="label">Akun Kas / Bank Keluar</td>
                <td class="titik">:</td>
                <td>{{ $pengeluaran->coaKas?->kode }} - {{ $pengeluaran->coaKas?->nama }}</td>
                <td class="label">Akun Lawan / Tujuan</td>
                <td class="titik">:</td>
                <td>{{ $pengeluaran->coaLawan?->kode }} - {{ $pengeluaran->coaLawan?->nama }}</td>
            </tr>
        @else
            <tr>
                <td class="label">Sumber Kas / Bank</td>
                <td class="titik">:</td>
                <td>
                    {{ $pengeluaran->rekening ? "{$pengeluaran->rekening->bank} ({$pengeluaran->rekening->no_rekening})" : 'Kas Tunai Bendahara' }}
                </td>
                @if ($pengeluaran->jenis === 'mutasi_kas_bank')
                    <td class="label">Tujuan Mutasi</td>
                    <td class="titik">:</td>
                    <td>
                        {{ $pengeluaran->rekeningTujuan ? "{$pengeluaran->rekeningTujuan->bank} ({$pengeluaran->rekeningTujuan->no_rekening})" : 'Kas Tunai Bendahara' }}
                    </td>
                @else
                    <td class="label">Sumber Dana</td>
                    <td class="titik">:</td>
                    <td>{{ $pengeluaran->sumberDana?->nama ?? '-' }}</td>
                @endif
            </tr>
        @endif
        @if ($pengeluaran->posAnggaran)
            <tr>
                <td class="label">Pos Anggaran RKAT</td>
                <td class="titik">:</td>
                <td colspan="4">{{ $pengeluaran->posAnggaran->kode }} - {{ $pengeluaran->posAnggaran->nama }}</td>
            </tr>
        @endif
        @if ($pengeluaran->permohonan)
            <tr>
                <td class="label">Permohonan Bantuan</td>
                <td class="titik">:</td>
                <td colspan="4">
                    {{ $pengeluaran->permohonan->nomor }} ({{ $pengeluaran->permohonan->mustahik?->nama ?? '-' }})
                    @if ($pengeluaran->tambahanDana)
                        , Tambahan Dana (Adendum ke-{{ $pengeluaran->tambahanDana->urutan }})
                    @endif
                </td>
            </tr>
        @endif
        <tr>
            <td class="label">Uraian / Keperluan</td>
            <td class="titik">:</td>
            <td colspan="4">{{ $pengeluaran->uraian }}</td>
        </tr>
    </table>

    <table style="width: 100%; border-collapse: collapse; margin: 10pt 0; border: 1pt solid #000;">
        <tr>
            <td style="padding: 8pt 10pt; width: 32%; background: #f3f5f9; font-weight: bold; font-size: 11pt;">
                Rp {{ number_format((int) $pengeluaran->jumlah, 0, ',', '.') }}
            </td>
            <td style="padding: 8pt 10pt; font-size: 9pt; font-style: italic;">
                Terbilang: {{ $terbilang ?? \App\Services\Terbilang::rupiah((int) $pengeluaran->jumlah) }}
            </td>
        </tr>
    </table>

    <table class="ttd-tabel" style="margin-top: 12pt;">
        <tr>
            <td class="ttd-kolom">
                <div class="ttd-jabatan">Dibuat Oleh,</div>
                <div class="ttd-ruang"></div>
                <div class="ttd-nama">{{ $pengeluaran->pembuat?->name ?? '-' }}</div>
                <div class="ttd-nip">Pembuat Transaksi</div>
            </td>
            <td class="ttd-kolom">
                <div class="ttd-jabatan">Disetujui Oleh,</div>
                <div class="ttd-ruang"></div>
                <div class="ttd-nama">{{ $pengeluaran->disetujuiOleh?->name ?? 'Menunggu Persetujuan' }}</div>
                <div class="ttd-nip">Pejabat Penyetuju</div>
            </td>
            <td class="ttd-kolom">
                <div class="ttd-jabatan">{{ $kop['kota'] ?? 'Cianjur' }}, {{ $pengeluaran->tanggal?->locale('id')->translatedFormat('d F Y') }}</div>
                <div class="ttd-jabatan">Penerima,</div>
                <div class="ttd-ruang"></div>
                <div class="ttd-nama">{{ $pengeluaran->penerima }}</div>
            </td>
        </tr>
    </table>
@endsection
