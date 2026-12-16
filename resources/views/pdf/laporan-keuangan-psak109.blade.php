@extends('pdf.layouts.dokumen')

@section('konten')
    <div class="judul-dokumen">{{ $laporan->judul }}</div>
    <div class="nomor-dokumen">
        Nomor: {{ $laporan->nomor }} | Periode: {{ $laporan->periode_label }}
        | Status: {{ strtoupper($laporan->status_audit) }} | Versi {{ $laporan->versi }}
    </div>

    <table class="meta-tabel" style="font-size: 8.5pt; margin-top: 8pt;">
        <tr>
            <td class="label" style="width: 22%;">Mode Penyajian Dana</td>
            <td class="titik">:</td>
            <td style="width: 30%;">{{ $laporan->mode_kelompok === 'ringkas_psak_4' ? 'Ringkas PSAK 109/409 (4 Kelompok)' : 'Lengkap BAZNAS (6 Kelompok)' }}</td>
            <td class="label" style="width: 20%;">Status Dokumen</td>
            <td class="titik">:</td>
            <td><strong>{{ strtoupper($laporan->status) }}</strong></td>
        </tr>
        <tr>
            <td class="label">Tanggal Pengesahan</td>
            <td class="titik">:</td>
            <td>{{ $laporan->disahkan_at ? $laporan->disahkan_at->timezone('Asia/Jakarta')->format('d/m/Y H:i').' WIB' : 'Belum disahkan (Draft)' }}</td>
            <td class="label">Disahkan Oleh</td>
            <td class="titik">:</td>
            <td>{{ $laporan->disahkanOleh?->name ?? '-' }}</td>
        </tr>
    </table>

    {{-- 1. LAPORAN POSISI KEUANGAN --}}
    <div style="font-weight: bold; font-size: 10pt; margin-top: 12pt; margin-bottom: 4pt; border-bottom: 1pt solid #000000; padding-bottom: 2pt;">
        1. LAPORAN POSISI KEUANGAN (NERACA)
    </div>
    <table class="data-tabel" style="font-size: 8pt;">
        <thead>
            <tr>
                <th style="width: 14%;">Kode COA</th>
                <th style="width: 46%;">Uraian Pos</th>
                <th class="kanan" style="width: 20%;">Periode Berjalan (Rp)</th>
                <th class="kanan" style="width: 20%;">Pembanding {{ $data['meta']['tahun_pembanding'] }} (Rp)</th>
            </tr>
        </thead>
        <tbody>
            <tr><td colspan="4"><strong>ASET LANCAR</strong></td></tr>
            @foreach ($data['posisi_keuangan']['aset_lancar']['kas_setara_kas'] as $baris)
                <tr>
                    <td>{{ $baris['kode'] }}</td>
                    <td>{{ $baris['nama'] }}</td>
                    <td class="kanan">{{ number_format((int) $baris['berjalan'], 0, ',', '.') }}</td>
                    <td class="kanan">{{ number_format((int) $baris['pembanding'], 0, ',', '.') }}</td>
                </tr>
            @endforeach
            @foreach ($data['posisi_keuangan']['aset_lancar']['piutang_dan_uang_muka'] as $baris)
                <tr>
                    <td>{{ $baris['kode'] }}</td>
                    <td>{{ $baris['nama'] }}</td>
                    <td class="kanan">{{ number_format((int) $baris['berjalan'], 0, ',', '.') }}</td>
                    <td class="kanan">{{ number_format((int) $baris['pembanding'], 0, ',', '.') }}</td>
                </tr>
            @endforeach
            <tr>
                <td colspan="2"><strong>Jumlah Aset Lancar</strong></td>
                <td class="kanan"><strong>{{ number_format((int) $data['posisi_keuangan']['aset_lancar']['total'], 0, ',', '.') }}</strong></td>
                <td class="kanan"><strong>{{ number_format((int) $data['posisi_keuangan']['aset_lancar']['total_pembanding'], 0, ',', '.') }}</strong></td>
            </tr>
            <tr><td colspan="4"><strong>ASET TIDAK LANCAR / ASET KELOLAAN</strong></td></tr>
            @foreach ($data['posisi_keuangan']['aset_tidak_lancar']['aset_tetap_bruto'] as $baris)
                <tr>
                    <td>{{ $baris['kode'] }}</td>
                    <td>{{ $baris['nama'] }}</td>
                    <td class="kanan">{{ number_format((int) $baris['berjalan'], 0, ',', '.') }}</td>
                    <td class="kanan">{{ number_format((int) $baris['pembanding'], 0, ',', '.') }}</td>
                </tr>
            @endforeach
            @foreach ($data['posisi_keuangan']['aset_tidak_lancar']['akumulasi_penyusutan'] as $baris)
                <tr>
                    <td>{{ $baris['kode'] }}</td>
                    <td>({{ $baris['nama'] }})</td>
                    <td class="kanan">({{ number_format((int) $baris['berjalan'], 0, ',', '.') }})</td>
                    <td class="kanan">({{ number_format((int) $baris['pembanding'], 0, ',', '.') }})</td>
                </tr>
            @endforeach
            <tr>
                <td colspan="2"><strong>Nilai Buku Aset Tetap Neto</strong></td>
                <td class="kanan"><strong>{{ number_format((int) $data['posisi_keuangan']['aset_tidak_lancar']['total_neto'], 0, ',', '.') }}</strong></td>
                <td class="kanan"><strong>{{ number_format((int) $data['posisi_keuangan']['aset_tidak_lancar']['total_neto_pembanding'], 0, ',', '.') }}</strong></td>
            </tr>
            <tr style="background: #f0f0f0;">
                <td colspan="2"><strong>TOTAL ASET</strong></td>
                <td class="kanan"><strong>{{ number_format((int) $data['posisi_keuangan']['total_aset'], 0, ',', '.') }}</strong></td>
                <td class="kanan"><strong>{{ number_format((int) $data['posisi_keuangan']['total_aset_pembanding'], 0, ',', '.') }}</strong></td>
            </tr>

            <tr><td colspan="4"><strong>LIABILITAS</strong></td></tr>
            @forelse ($data['posisi_keuangan']['liabilitas']['baris'] as $baris)
                <tr>
                    <td>{{ $baris['kode'] }}</td>
                    <td>{{ $baris['nama'] }}</td>
                    <td class="kanan">{{ number_format((int) $baris['berjalan'], 0, ',', '.') }}</td>
                    <td class="kanan">{{ number_format((int) $baris['pembanding'], 0, ',', '.') }}</td>
                </tr>
            @empty
                <tr><td colspan="4">Tidak ada saldo liabilitas.</td></tr>
            @endforelse
            <tr>
                <td colspan="2"><strong>Jumlah Liabilitas</strong></td>
                <td class="kanan"><strong>{{ number_format((int) $data['posisi_keuangan']['liabilitas']['total'], 0, ',', '.') }}</strong></td>
                <td class="kanan"><strong>{{ number_format((int) $data['posisi_keuangan']['liabilitas']['total_pembanding'], 0, ',', '.') }}</strong></td>
            </tr>

            <tr><td colspan="4"><strong>SALDO DANA</strong></td></tr>
            @foreach ($data['posisi_keuangan']['saldo_dana']['baris'] as $baris)
                <tr>
                    <td>{{ $baris['kode'] }}</td>
                    <td>{{ $baris['nama'] }}</td>
                    <td class="kanan">{{ number_format((int) $baris['berjalan'], 0, ',', '.') }}</td>
                    <td class="kanan">{{ number_format((int) $baris['pembanding'], 0, ',', '.') }}</td>
                </tr>
            @endforeach
            <tr>
                <td colspan="2"><strong>Jumlah Saldo Dana</strong></td>
                <td class="kanan"><strong>{{ number_format((int) $data['posisi_keuangan']['saldo_dana']['total'], 0, ',', '.') }}</strong></td>
                <td class="kanan"><strong>{{ number_format((int) $data['posisi_keuangan']['saldo_dana']['total_pembanding'], 0, ',', '.') }}</strong></td>
            </tr>
            <tr style="background: #f0f0f0;">
                <td colspan="2"><strong>TOTAL LIABILITAS DAN SALDO DANA</strong></td>
                <td class="kanan"><strong>{{ number_format((int) $data['posisi_keuangan']['total_liabilitas_dan_saldo_dana'], 0, ',', '.') }}</strong></td>
                <td class="kanan"><strong>{{ number_format((int) $data['posisi_keuangan']['total_liabilitas_dan_saldo_dana_pembanding'], 0, ',', '.') }}</strong></td>
            </tr>
        </tbody>
    </table>

    {{-- 2. LAPORAN PERUBAHAN DANA --}}
    <div style="font-weight: bold; font-size: 10pt; margin-top: 14pt; margin-bottom: 4pt; border-bottom: 1pt solid #000000; padding-bottom: 2pt;">
        2. LAPORAN PERUBAHAN DANA
    </div>
    <table class="data-tabel" style="font-size: 7.5pt;">
        <thead>
            <tr>
                <th style="width: 24%;">Komponen</th>
                @foreach ($data['perubahan_dana']['kolom'] as $kol)
                    <th class="kanan">{{ $kol['kode'] }}</th>
                @endforeach
                <th class="kanan">Total (Rp)</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td>Saldo Awal Dana</td>
                @foreach ($data['perubahan_dana']['kolom'] as $kol)
                    <td class="kanan">{{ number_format((int) $kol['saldo_awal'], 0, ',', '.') }}</td>
                @endforeach
                <td class="kanan">{{ number_format((int) $data['perubahan_dana']['total']['saldo_awal'], 0, ',', '.') }}</td>
            </tr>
            <tr>
                <td>Penerimaan Dana</td>
                @foreach ($data['perubahan_dana']['kolom'] as $kol)
                    <td class="kanan">{{ number_format((int) $kol['penerimaan'], 0, ',', '.') }}</td>
                @endforeach
                <td class="kanan">{{ number_format((int) $data['perubahan_dana']['total']['penerimaan'], 0, ',', '.') }}</td>
            </tr>
            <tr>
                <td>Bagian Amil Masuk</td>
                @foreach ($data['perubahan_dana']['kolom'] as $kol)
                    <td class="kanan">{{ number_format((int) $kol['bagian_amil_masuk'], 0, ',', '.') }}</td>
                @endforeach
                <td class="kanan">{{ number_format((int) $data['perubahan_dana']['total']['bagian_amil_masuk'], 0, ',', '.') }}</td>
            </tr>
            <tr>
                <td>(Bagian Amil Dipindahkan)</td>
                @foreach ($data['perubahan_dana']['kolom'] as $kol)
                    <td class="kanan">({{ number_format((int) $kol['bagian_amil_keluar'], 0, ',', '.') }})</td>
                @endforeach
                <td class="kanan">({{ number_format((int) $data['perubahan_dana']['total']['bagian_amil_keluar'], 0, ',', '.') }})</td>
            </tr>
            <tr>
                <td>(Penyaluran dan Beban)</td>
                @foreach ($data['perubahan_dana']['kolom'] as $kol)
                    <td class="kanan">({{ number_format((int) $kol['penyaluran_beban'], 0, ',', '.') }})</td>
                @endforeach
                <td class="kanan">({{ number_format((int) $data['perubahan_dana']['total']['penyaluran_beban'], 0, ',', '.') }})</td>
            </tr>
            <tr>
                <td><strong>Surplus / (Defisit) Periode</strong></td>
                @foreach ($data['perubahan_dana']['kolom'] as $kol)
                    <td class="kanan"><strong>{{ number_format((int) $kol['surplus_defisit'], 0, ',', '.') }}</strong></td>
                @endforeach
                <td class="kanan"><strong>{{ number_format((int) $data['perubahan_dana']['total']['surplus_defisit'], 0, ',', '.') }}</strong></td>
            </tr>
            <tr style="background: #f0f0f0;">
                <td><strong>SALDO AKHIR DANA</strong></td>
                @foreach ($data['perubahan_dana']['kolom'] as $kol)
                    <td class="kanan"><strong>{{ number_format((int) $kol['saldo_akhir'], 0, ',', '.') }}</strong></td>
                @endforeach
                <td class="kanan"><strong>{{ number_format((int) $data['perubahan_dana']['total']['saldo_akhir'], 0, ',', '.') }}</strong></td>
            </tr>
        </tbody>
    </table>

    {{-- 3. LAPORAN PERUBAHAN ASET KELOLAAN --}}
    <div style="font-weight: bold; font-size: 10pt; margin-top: 14pt; margin-bottom: 4pt; border-bottom: 1pt solid #000000; padding-bottom: 2pt;">
        3. LAPORAN PERUBAHAN ASET KELOLAAN
    </div>
    <table class="data-tabel" style="font-size: 7.5pt;">
        <thead>
            <tr>
                <th>Akun Aset</th>
                <th class="kanan">Perolehan Awal</th>
                <th class="kanan">Penambahan</th>
                <th class="kanan">Pengurangan</th>
                <th class="kanan">Akum. Awal</th>
                <th class="kanan">Susut Periode</th>
                <th class="kanan">Nilai Buku Akhir</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($data['aset_kelolaan']['baris'] as $b)
                <tr>
                    <td>{{ $b['kode'] }} - {{ $b['nama'] }}</td>
                    <td class="kanan">{{ number_format((int) $b['perolehan_awal'], 0, ',', '.') }}</td>
                    <td class="kanan">{{ number_format((int) $b['penambahan'], 0, ',', '.') }}</td>
                    <td class="kanan">{{ number_format((int) $b['pengurangan'], 0, ',', '.') }}</td>
                    <td class="kanan">{{ number_format((int) $b['akumulasi_awal'], 0, ',', '.') }}</td>
                    <td class="kanan">{{ number_format((int) $b['penyusutan_periode'], 0, ',', '.') }}</td>
                    <td class="kanan"><strong>{{ number_format((int) $b['nilai_buku_akhir'], 0, ',', '.') }}</strong></td>
                </tr>
            @empty
                <tr><td colspan="7">Belum ada mutasi aset kelolaan tercatat pada jurnal posted.</td></tr>
            @endforelse
        </tbody>
    </table>

    {{-- 4. LAPORAN ARUS KAS --}}
    <div style="font-weight: bold; font-size: 10pt; margin-top: 14pt; margin-bottom: 4pt; border-bottom: 1pt solid #000000; padding-bottom: 2pt;">
        4. LAPORAN ARUS KAS (METODE LANGSUNG)
    </div>
    <table class="data-tabel" style="font-size: 8pt;">
        <thead>
            <tr>
                <th style="width: 70%;">Uraian Arus Kas</th>
                <th class="kanan" style="width: 30%;">Jumlah (Rp)</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td>Kas dan Setara Kas Awal Periode</td>
                <td class="kanan">{{ number_format((int) $data['arus_kas']['kas_awal'], 0, ',', '.') }}</td>
            </tr>
            <tr>
                <td><strong>Arus Kas Bersih dari Aktivitas Operasi</strong></td>
                <td class="kanan"><strong>{{ number_format((int) $data['arus_kas']['aktivitas_operasi']['total'], 0, ',', '.') }}</strong></td>
            </tr>
            <tr>
                <td><strong>Arus Kas Bersih dari Aktivitas Investasi</strong></td>
                <td class="kanan"><strong>{{ number_format((int) $data['arus_kas']['aktivitas_investasi']['total'], 0, ',', '.') }}</strong></td>
            </tr>
            <tr>
                <td><strong>Arus Kas Bersih dari Aktivitas Pendanaan</strong></td>
                <td class="kanan"><strong>{{ number_format((int) $data['arus_kas']['aktivitas_pendanaan']['total'], 0, ',', '.') }}</strong></td>
            </tr>
            <tr>
                <td>Kenaikan / (Penurunan) Bersih Kas</td>
                <td class="kanan">{{ number_format((int) $data['arus_kas']['kenaikan_penurunan_kas'], 0, ',', '.') }}</td>
            </tr>
            <tr style="background: #f0f0f0;">
                <td><strong>KAS DAN SETARA KAS AKHIR PERIODE</strong></td>
                <td class="kanan"><strong>{{ number_format((int) $data['arus_kas']['kas_akhir'], 0, ',', '.') }}</strong></td>
            </tr>
        </tbody>
    </table>

    {{-- 5. CATATAN ATAS LAPORAN KEUANGAN (CALK) --}}
    <div style="font-weight: bold; font-size: 10pt; margin-top: 14pt; margin-bottom: 4pt; border-bottom: 1pt solid #000000; padding-bottom: 2pt;">
        5. CATATAN ATAS LAPORAN KEUANGAN (CaLK)
    </div>
    <div style="font-size: 8pt; line-height: 1.45;">
        <p style="margin-bottom: 4pt;"><strong>a. Gambaran Umum Lembaga:</strong> {{ $data['calk']['narasi']['gambaran_umum'] ?? '' }}</p>
        <p style="margin-bottom: 4pt;"><strong>b. Dasar Penyusunan:</strong> {{ $data['calk']['narasi']['dasar_penyusunan'] ?? '' }}</p>
        <p style="margin-bottom: 4pt;"><strong>c. Kebijakan Akuntansi:</strong> {{ $data['calk']['narasi']['kebijakan_akuntansi'] ?? '' }}</p>
        <p style="margin-bottom: 4pt;"><strong>d. Pengungkapan Dana Nonhalal:</strong> {{ $data['calk']['narasi']['pengungkapan_nonhalal'] ?? '' }}</p>
        @if (! empty($data['calk']['narasi']['catatan_tambahan']))
            <p style="margin-bottom: 4pt;"><strong>e. Catatan Tambahan:</strong> {{ $data['calk']['narasi']['catatan_tambahan'] }}</p>
        @endif
    </div>

    <table class="ttd-tabel" style="margin-top: 16pt; font-size: 8.5pt;">
        <tr>
            <td style="width: 50%; text-align: center;">
                Diperiksa & Disiapkan oleh,<br>
                Bagian Keuangan &amp; PKP<br><br><br><br>
                <strong>{{ $laporan->pembuat?->name ?? 'Kepala Bagian PKP' }}</strong>
            </td>
            <td style="width: 50%; text-align: center;">
                Cianjur, {{ ($laporan->disahkan_at ?? now())->timezone('Asia/Jakarta')->locale('id')->translatedFormat('d F Y') }}<br>
                Disahkan oleh,<br><br><br><br>
                <strong>{{ $laporan->disahkanOleh?->name ?? 'Pimpinan BAZNAS Kabupaten Cianjur' }}</strong>
            </td>
        </tr>
    </table>
@endsection
