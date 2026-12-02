@extends('pdf.layouts.dokumen')

@push('gaya')
<style>
    .judul-disposisi {
        text-align: center;
        font-size: 11pt;
        font-weight: bold;
        text-transform: uppercase;
        letter-spacing: 0.5pt;
        margin: 2pt 0 4pt;
    }
    .subjudul-disposisi {
        text-align: center;
        font-size: 8.5pt;
        margin-bottom: 8pt;
    }
    table.tabel-kotak {
        width: 100%;
        border-collapse: collapse;
        margin-bottom: 6pt;
    }
    table.tabel-kotak td, table.tabel-kotak th {
        border: 0.6pt solid #000000;
        padding: 3pt 5pt;
        font-size: 8pt;
        vertical-align: middle;
    }
    table.tabel-kotak th {
        background-color: #f0f0f0;
        font-weight: bold;
        text-align: left;
    }
    .cb-item {
        display: inline-block;
        margin-right: 12pt;
        font-size: 7.5pt;
        white-space: nowrap;
    }
    .cb-box {
        display: inline-block;
        width: 9pt;
        height: 9pt;
        border: 0.8pt solid #000000;
        text-align: center;
        line-height: 8pt;
        font-size: 7.5pt;
        font-weight: bold;
        margin-right: 3pt;
        vertical-align: middle;
    }
    .cb-box.checked {
        background-color: #000000;
        color: #ffffff;
    }
    table.tabel-pimpinan {
        width: 100%;
        border-collapse: collapse;
        margin: 6pt 0;
    }
    table.tabel-pimpinan th, table.tabel-pimpinan td {
        border: 0.6pt solid #000000;
        padding: 4pt 6pt;
        font-size: 7.5pt;
        vertical-align: top;
    }
    table.tabel-pimpinan th {
        background-color: #f2f2f2;
        text-align: center;
        font-weight: bold;
    }
    .ruang-paraf {
        height: 36pt;
    }
</style>
@endpush

@section('konten')
    <div class="judul-disposisi">LEMBAR DISPOSISI PERMOHONAN BANTUAN</div>
    <div class="subjudul-disposisi">No. Agenda: <strong>{{ $permohonan->nomor }}</strong> | Tanggal: {{ $permohonan->tanggal?->translatedFormat('d F Y') }}</div>

    @php
        $progNama = strtolower($permohonan->program?->nama ?? '');
        $asnafKode = strtoupper($permohonan->asnaf?->kode ?? '');
        $sumberKode = strtoupper($permohonan->sumberDana?->kode ?? '');
        $jenisDana = strtoupper($permohonan->jenisDana?->nama ?? '');

        $isMakmur = str_contains($progNama, 'ekonomi') || str_contains($progNama, 'makmur');
        $isCerdas = str_contains($progNama, 'pendidikan') || str_contains($progNama, 'cerdas');
        $isTakwa = str_contains($progNama, 'dakwah') || str_contains($progNama, 'takwa') || str_contains($progNama, 'advokasi');
        $isSehat = str_contains($progNama, 'kesehatan') || str_contains($progNama, 'sehat');
        $isPeduli = str_contains($progNama, 'kemanusiaan') || str_contains($progNama, 'peduli');

        $jumlahPm = (int) ($permohonan->jumlah_pm ?? 1);
    @endphp

    <table class="tabel-kotak">
        <tr>
            <th colspan="4" style="background-color: #e8e8e8; font-size: 8.5pt;">I. PENERIMA MANFAAT &amp; DATA PEMOHON</th>
        </tr>
        <tr>
            <td style="width: 22%;"><strong>Nama Penerima Manfaat</strong></td>
            <td style="width: 38%;">
                <strong>{{ $permohonan->mustahik?->nama }}</strong> ({{ $permohonan->mustahik?->kode }})
                @if ($jumlahPm > 1)
                    <br><span style="font-size: 7pt;">Total: <strong>{{ $jumlahPm }} PM</strong> (lihat daftar terlampir)</span>
                @endif
            </td>
            <td style="width: 18%;"><strong>Telp. Penerima</strong></td>
            <td style="width: 22%;">{{ $permohonan->mustahik?->telepon ?: '-' }}</td>
        </tr>
        <tr>
            <td><strong>Alamat Penerima Manfaat</strong></td>
            <td colspan="3">
                {{ $permohonan->mustahik?->alamat ?: '-' }}
                @if ($permohonan->mustahik?->desa)
                    , Desa {{ $permohonan->mustahik->desa->nama }}
                @endif
                @if ($permohonan->mustahik?->kecamatan)
                    , Kec. {{ $permohonan->mustahik->kecamatan->nama }}
                @endif
            </td>
        </tr>
        <tr>
            <td><strong>Pemohon ({{ ($permohonan->jenis_pemohon ?? 'perorangan') === 'lembaga' ? 'Lembaga' : 'Perorangan' }})</strong></td>
            <td>
                @if ($permohonan->pemohon_sama_mustahik)
                    <em>Sama dengan Penerima Manfaat ({{ $permohonan->mustahik?->nama }})</em>
                @else
                    <strong>{{ $permohonan->namaPemohonEfektif() ?: '-' }}</strong>
                    ({{ $permohonan->pemohon_hubungan ?: 'Perwakilan' }})
                    @if ($permohonan->pemohon_alamat)
                        <div style="font-size: 7pt; color: #333;">{{ $permohonan->pemohon_alamat }}</div>
                    @endif
                @endif
            </td>
            <td><strong>Telp. Pemohon</strong></td>
            <td>{{ $permohonan->teleponPemohonEfektif() ?: '-' }}</td>
        </tr>
        <tr>
            <td><strong>Perihal Permohonan</strong></td>
            <td colspan="3">
                <strong>{{ $permohonan->perihal ?: ($permohonan->program?->nama ?? 'Bantuan ZIS') }}</strong>
                @if ($permohonan->uraian)
                    <div style="font-size: 7pt; color: #333; margin-top: 2pt;">{{ $permohonan->uraian }}</div>
                @endif
            </td>
        </tr>
        <tr>
            <td><strong>Program &amp; Kegiatan</strong></td>
            <td>{{ $permohonan->program?->nama ?? '-' }} @if ($permohonan->kegiatan) - {{ $permohonan->kegiatan->nama }} @endif</td>
            <td><strong>Jumlah PM</strong></td>
            <td><strong>{{ number_format($jumlahPm, 0, ',', '.') }} PM</strong></td>
        </tr>
        <tr>
            <td><strong>Nominal Permohonan</strong></td>
            <td>
                @if ($permohonan->nominal_diajukan)
                    <strong>Rp {{ number_format((int) $permohonan->nominal_diajukan, 0, ',', '.') }}</strong>
                @else
                    <em>Tidak dicantumkan</em>
                @endif
            </td>
            <td><strong>Nominal ACC / Realisasi</strong></td>
            <td>
                @if ($permohonan->nominal_realisasi)
                    <strong style="color: #0b6b32;">Rp {{ number_format((int) $permohonan->nominal_realisasi, 0, ',', '.') }}</strong>
                @elseif ($permohonan->nominal_disetujui)
                    <strong style="color: #0b6b32;">Rp {{ number_format((int) $permohonan->nominal_disetujui, 0, ',', '.') }}</strong>
                @else
                    <em>Dalam proses</em>
                @endif
            </td>
        </tr>
    </table>

    <table class="tabel-kotak">
        <tr>
            <th colspan="2" style="background-color: #e8e8e8; font-size: 8.5pt;">II. KLASIFIKASI PROGRAM, SUMBER DANA &amp; ASNAF</th>
        </tr>
        <tr>
            <td style="width: 24%;"><strong>5 Pilar Program</strong></td>
            <td>
                <span class="cb-item"><span class="cb-box {{ $isMakmur ? 'checked' : '' }}">{!! $isMakmur ? '&#10003;' : '' !!}</span> <strong>Cianjur Makmur</strong> (Ekonomi)</span>
                <span class="cb-item"><span class="cb-box {{ $isCerdas ? 'checked' : '' }}">{!! $isCerdas ? '&#10003;' : '' !!}</span> <strong>Cianjur Cerdas</strong> (Pendidikan)</span>
                <span class="cb-item"><span class="cb-box {{ $isTakwa ? 'checked' : '' }}">{!! $isTakwa ? '&#10003;' : '' !!}</span> <strong>Cianjur Takwa</strong> (Dakwah)</span><br>
                <span class="cb-item"><span class="cb-box {{ $isSehat ? 'checked' : '' }}">{!! $isSehat ? '&#10003;' : '' !!}</span> <strong>Cianjur Sehat</strong> (Kesehatan)</span>
                <span class="cb-item"><span class="cb-box {{ $isPeduli ? 'checked' : '' }}">{!! $isPeduli ? '&#10003;' : '' !!}</span> <strong>Cianjur Peduli</strong> (Kemanusiaan)</span>
            </td>
        </tr>
        <tr>
            <td><strong>Sumber Dana</strong></td>
            <td>
                <strong>{{ $permohonan->sumberDana?->nama ?? ($permohonan->jenisDana?->nama ?? 'Belum ditentukan') }}</strong>
                <div style="margin-top: 2pt;">
                    <span class="cb-item"><span class="cb-box {{ in_array($sumberKode, ['ZF', 'ZM'], true) || str_contains($jenisDana, 'ZAKAT') ? 'checked' : '' }}">{!! in_array($sumberKode, ['ZF', 'ZM'], true) || str_contains($jenisDana, 'ZAKAT') ? '&#10003;' : '' !!}</span> Zakat (Fitrah/Mal)</span>
                    <span class="cb-item"><span class="cb-box {{ $sumberKode === 'IFT' ? 'checked' : '' }}">{!! $sumberKode === 'IFT' ? '&#10003;' : '' !!}</span> Infak Terikat</span>
                    <span class="cb-item"><span class="cb-box {{ $sumberKode === 'IFTT' ? 'checked' : '' }}">{!! $sumberKode === 'IFTT' ? '&#10003;' : '' !!}</span> Infak Tidak Terikat</span>
                    <span class="cb-item"><span class="cb-box {{ in_array($sumberKode, ['FDY', 'KRB', 'KA', 'KFT'], true) || str_contains($jenisDana, 'DSKL') ? 'checked' : '' }}">{!! in_array($sumberKode, ['FDY', 'KRB', 'KA', 'KFT'], true) || str_contains($jenisDana, 'DSKL') ? '&#10003;' : '' !!}</span> DSKL</span>
                    <span class="cb-item"><span class="cb-box {{ $sumberKode === 'CSR' || str_contains($jenisDana, 'CSR') ? 'checked' : '' }}">{!! $sumberKode === 'CSR' || str_contains($jenisDana, 'CSR') ? '&#10003;' : '' !!}</span> CSR</span>
                </div>
            </td>
        </tr>
        <tr>
            <td><strong>Asnaf Penerima</strong></td>
            <td>
                <span class="cb-item"><span class="cb-box {{ $asnafKode === 'FAKIR' ? 'checked' : '' }}">{!! $asnafKode === 'FAKIR' ? '&#10003;' : '' !!}</span> Fakir</span>
                <span class="cb-item"><span class="cb-box {{ $asnafKode === 'MISKIN' ? 'checked' : '' }}">{!! $asnafKode === 'MISKIN' ? '&#10003;' : '' !!}</span> Miskin</span>
                <span class="cb-item"><span class="cb-box {{ $asnafKode === 'AMIL' ? 'checked' : '' }}">{!! $asnafKode === 'AMIL' ? '&#10003;' : '' !!}</span> Amil</span>
                <span class="cb-item"><span class="cb-box {{ $asnafKode === 'MUALAF' ? 'checked' : '' }}">{!! $asnafKode === 'MUALAF' ? '&#10003;' : '' !!}</span> Mualaf</span>
                <span class="cb-item"><span class="cb-box {{ $asnafKode === 'RIQOB' ? 'checked' : '' }}">{!! $asnafKode === 'RIQOB' ? '&#10003;' : '' !!}</span> Riqab</span>
                <span class="cb-item"><span class="cb-box {{ $asnafKode === 'GHARIMIN' ? 'checked' : '' }}">{!! $asnafKode === 'GHARIMIN' ? '&#10003;' : '' !!}</span> Gharimin</span>
                <span class="cb-item"><span class="cb-box {{ $asnafKode === 'FISABILILLAH' ? 'checked' : '' }}">{!! $asnafKode === 'FISABILILLAH' ? '&#10003;' : '' !!}</span> Fisabilillah</span>
                <span class="cb-item"><span class="cb-box {{ $asnafKode === 'IBNU_SABIL' ? 'checked' : '' }}">{!! $asnafKode === 'IBNU_SABIL' ? '&#10003;' : '' !!}</span> Ibnu Sabil</span>
            </td>
        </tr>
    </table>

    <table class="tabel-pimpinan">
        <thead>
            <tr>
                <th colspan="3" style="background-color: #e8e8e8; font-size: 8.5pt;">III. LEMBAR DISPOSISI &amp; PERSETUJUAN BESARAN BANTUAN</th>
            </tr>
            <tr>
                <th style="width: 33.3%;">1. KEPALA BAGIAN PENDIS PENDAG<br><span style="font-size: 6.5pt; font-weight: normal;">(Penentuan Sumber Dana &amp; Telaah)</span></th>
                <th style="width: 33.3%;">2. WAKIL KETUA<br><span style="font-size: 6.5pt; font-weight: normal;">(Disposisi &amp; Usulan Besaran)</span></th>
                <th style="width: 33.4%;">3. KETUA BAZNAS<br><span style="font-size: 6.5pt; font-weight: normal;">(ACC &amp; Keputusan Besaran)</span></th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td>
                    <div><strong>Sumber Dana:</strong> {{ $permohonan->sumberDana?->nama ?? '-' }}</div>
                    <div style="margin-top: 3pt;"><strong>Catatan Telaah:</strong></div>
                    <div style="min-height: 24pt; font-size: 7pt; color: #333;">
                        {{ $permohonan->catatan_asesmen ?: '-' }}
                    </div>
                    <div class="ruang-paraf"></div>
                    <div style="text-align: center; border-top: 0.5pt solid #000; padding-top: 2pt;">
                        <strong>Kabag Pendis &amp; Pendag</strong><br>
                        <span style="font-size: 6.5pt;">Tanggal: ................................</span>
                    </div>
                </td>
                <td>
                    <div><strong>Usulan Besaran Bantuan:</strong></div>
                    <div style="font-size: 8.5pt; margin: 2pt 0;">
                        @if ($permohonan->nominal_disetujui)
                            Rp {{ number_format((int) $permohonan->nominal_disetujui, 0, ',', '.') }}
                        @else
                            Rp ........................................
                        @endif
                    </div>
                    <div style="margin-top: 4pt;"><strong>Catatan / Disposisi:</strong></div>
                    <div style="min-height: 24pt; font-size: 7pt; color: #333;">
                        Diajukan untuk persetujuan Ketua.
                    </div>
                    <div class="ruang-paraf"></div>
                    <div style="text-align: center; border-top: 0.5pt solid #000; padding-top: 2pt;">
                        <strong>{{ config("sisfozis.peran.".($permohonan->waka_tujuan_peran ?: 'waka_2').".nama", 'Wakil Ketua II') }}</strong><br>
                        <span style="font-size: 6.5pt;">Tanggal: ................................</span>
                    </div>
                </td>
                <td>
                    <div><strong>ACC Besaran Bantuan:</strong></div>
                    <div style="font-size: 8.5pt; margin: 2pt 0; color: #0b6b32;">
                        @if ($permohonan->nominal_disetujui)
                            <strong>Rp {{ number_format((int) $permohonan->nominal_disetujui, 0, ',', '.') }}</strong>
                        @else
                            Rp ........................................
                        @endif
                    </div>
                    <div style="margin-top: 4pt;"><strong>Instruksi Ketua:</strong></div>
                    <div style="min-height: 24pt; font-size: 7pt; color: #333;">
                        Disetujui untuk diproses Staff Pendis/Pendag.
                    </div>
                    <div class="ruang-paraf"></div>
                    <div style="text-align: center; border-top: 0.5pt solid #000; padding-top: 2pt;">
                        <strong>Ketua BAZNAS</strong><br>
                        <span style="font-size: 6.5pt;">Tanggal: ................................</span>
                    </div>
                </td>
            </tr>
        </tbody>
    </table>

    <table class="data-tabel" style="margin-top: 4pt;">
        <thead>
            <tr>
                <th style="width: 5%">No</th>
                <th style="width: 15%">No. Disposisi</th>
                <th style="width: 18%">Dari</th>
                <th style="width: 18%">Kepada</th>
                <th style="width: 16%">Waktu</th>
                <th>Instruksi / Catatan</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($disposisi as $idx => $d)
                <tr>
                    <td class="tengah">{{ $idx + 1 }}</td>
                    <td>{{ $d->nomor }}</td>
                    <td>{{ $d->dariUser?->name ?? '-' }}</td>
                    <td>{{ $d->keUser?->name ?? ($d->ke_peran ? config("sisfozis.peran.{$d->ke_peran}.nama", $d->ke_peran) : '-') }}</td>
                    <td>{{ $d->waktu_tindak_lanjut?->format('d/m/Y H:i') ?? $d->created_at?->format('d/m/Y H:i') }}</td>
                    <td>{{ $d->instruksi ?: ($d->catatan ?: '-') }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="6" class="tengah">Belum ada riwayat disposisi tercatat.</td>
                </tr>
            @endforelse
        </tbody>
    </table>
@endsection
