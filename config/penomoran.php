<?php

return [
    'lembaga' => env('PENOMORAN_LEMBAGA', 'BAZNAS-CJR'),

    'kode_jenis' => [
        'kwitansi' => 'KW',
        'penerimaan' => 'PNR',
        'ba_penerimaan' => 'BA-PNR',
        'permohonan' => 'PRM',
        'penyaluran' => 'PNY',
        'ba_penyaluran' => 'BA-PNY',
        'disposisi' => 'DSP',
        'surat_masuk' => 'AGD',
        'surat_keluar' => 'SKL',
        'aset' => 'AST',
        'laporan_kinerja' => 'LKP',
        'muzakki' => 'MZK',
        'mustahik' => 'MST',
        'pemohon' => 'PMH',
        'upz' => 'UPZ',
    ],

    // Format nomor dapat diganti sewaktu-waktu tanpa mengubah kode Action atau database (K15).
    // Token: {urut}, {urut:N}, {jenis}, {lembaga}, {tahun}, {tahun_pendek}, {tahun_hijriyah}, {bulan}, {romawi_bulan}, {tanggal}, {bidang}, {kode}
    'format' => [
        'kwitansi' => 'KW/{lembaga}/{tahun}/{romawi_bulan}/{urut:5}',
        'penerimaan' => 'PNR/{lembaga}/{tahun}/{romawi_bulan}/{urut:5}',
        'ba_penerimaan' => 'BA-PNR/{lembaga}/{tahun}/{romawi_bulan}/{urut:4}',
        'permohonan' => '{urut:4}',
        'penyaluran' => 'PNY/{lembaga}/{tahun}/{romawi_bulan}/{urut:4}',
        'ba_penyaluran' => 'BA-PNY/{lembaga}/{tahun}/{romawi_bulan}/{urut:4}',
        'disposisi' => 'DSP/{lembaga}/{tahun}/{romawi_bulan}/{urut:4}',
        'surat_masuk' => 'AGD/{lembaga}/{tahun}/{romawi_bulan}/{urut:4}',
        'surat_keluar' => '{urut:3}/{kode}/{lembaga}/{romawi_bulan}/{tahun}',
        'aset' => 'AST/{kode}/{tahun}/{urut:4}',
        'laporan_kinerja' => 'LKP/{lembaga}/{tahun}/{urut:3}',
        'muzakki' => 'MZK-{tahun}-{urut:5}',
        'mustahik' => 'MST-{tahun}-{urut:5}',
        'pemohon' => 'PMH-{tahun}-{urut:5}',
        'upz' => 'UPZ-{tahun}-{urut:4}',
        'default' => '{jenis}/{lembaga}/{tahun}/{romawi_bulan}/{urut:4}',
    ],
];
