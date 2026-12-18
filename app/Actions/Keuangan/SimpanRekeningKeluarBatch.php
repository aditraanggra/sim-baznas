<?php

namespace App\Actions\Keuangan;

use App\Actions\Action;
use App\Models\Concerns\MencatatAudit;
use App\Models\RekeningBank;
use App\Models\RekeningBankSaldoAwal;
use App\Models\RekeningTransaksi;
use App\Services\BerkasPrivatService;
use App\Services\Keuangan\AksesKeuanganService;
use App\Services\Keuangan\BkuService;
use App\Services\Keuangan\RekapRekeningService;
use Carbon\Carbon;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class SimpanRekeningKeluarBatch extends Action
{
    use MencatatAudit;

    public function __construct(
        private readonly AksesKeuanganService $akses,
        private readonly BkuService $bku,
        private readonly BerkasPrivatService $berkas,
        private readonly RekapRekeningService $rekap,
        private readonly FinalkanRekeningTransaksi $finalkan,
    ) {}

    /**
     * @return array{transaksi: list<RekeningTransaksi>, peringatan: list<string>}
     */
    public function jalankan(array $data): array
    {
        $this->akses->pastikanBolehKelola(Auth::user());

        $id = ! empty($data['id']) ? (int) $data['id'] : null;

        if ($id !== null) {
            return $this->ubahSatuDraft($id, $data);
        }

        $tervalidasi = validator($data, [
            'items' => ['required', 'array', 'min:1'],
            'items.*.tanggal' => ['required', 'date'],
            'items.*.rekening_bank_id' => ['required', 'integer', 'exists:rekening_bank,id'],
            'items.*.kategori' => ['required', Rule::in(RekeningTransaksi::KATEGORI_KELUAR)],
            'items.*.rekening_tujuan_id' => ['nullable', 'integer', 'exists:rekening_bank,id'],
            'items.*.nominal' => ['required', 'integer', 'min:1'],
            'items.*.no_referensi' => ['nullable', 'string', 'max:100'],
            'items.*.keterangan' => ['required', 'string', 'max:1000'],
            'berkas_bukti' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:10240'],
            'langsung_final' => ['nullable', 'boolean'],
        ], [
            'items.required' => 'Tambahkan minimal satu baris transaksi Rekening Keluar.',
            'items.min' => 'Tambahkan minimal satu baris transaksi Rekening Keluar.',
            'items.*.nominal.min' => 'Nominal Rekening Keluar harus lebih dari Rp 0.',
            'items.*.keterangan.required' => 'Keterangan transaksi wajib diisi.',
        ])->validate();

        foreach ($tervalidasi['items'] as $idx => $item) {
            $this->validasiBarisKeluar($item, "items.{$idx}");
        }

        $berkasBuktiId = null;
        if (($data['berkas_bukti'] ?? null) instanceof UploadedFile) {
            $berkas = $this->berkas->unggah($data['berkas_bukti'], 'rekap_rekening', [
                'entitas_tipe' => RekeningTransaksi::class,
                'bidang_kode' => 'pkp',
            ]);
            $berkasBuktiId = $berkas->id;
        }

        $hasil = DB::transaction(function () use ($tervalidasi, $berkasBuktiId): array {
            $daftarTransaksi = [];

            foreach ($tervalidasi['items'] as $item) {
                $tanggal = Carbon::parse($item['tanggal'])->toDateString();
                $rekeningId = (int) $item['rekening_bank_id'];
                $kategori = (string) $item['kategori'];
                $nominal = (int) $item['nominal'];
                $noRef = ! empty($item['no_referensi']) ? trim((string) $item['no_referensi']) : null;
                $keterangan = trim((string) $item['keterangan']);

                $trxKeluar = RekeningTransaksi::create($this->denganPembuat([
                    'tanggal' => $tanggal,
                    'rekening_bank_id' => $rekeningId,
                    'arah' => RekeningTransaksi::ARAH_KELUAR,
                    'sumber_masuk' => null,
                    'kategori' => $kategori,
                    'nominal' => $nominal,
                    'no_referensi' => $noRef,
                    'keterangan' => $keterangan,
                    'berkas_bukti_id' => $berkasBuktiId,
                    'status' => RekeningTransaksi::STATUS_DRAFT,
                ]));

                if ($kategori === 'pindah_buku_keluar') {
                    $tujuanId = (int) $item['rekening_tujuan_id'];
                    $bankAsal = RekeningBank::find($rekeningId);
                    $trxMasuk = RekeningTransaksi::create($this->denganPembuat([
                        'tanggal' => $tanggal,
                        'rekening_bank_id' => $tujuanId,
                        'arah' => RekeningTransaksi::ARAH_MASUK,
                        'sumber_masuk' => RekeningTransaksi::SUMBER_PINDAH_BUKU,
                        'kategori' => 'pindah_buku_masuk',
                        'nominal' => $nominal,
                        'no_referensi' => $noRef,
                        'keterangan' => "Pindah buku dari {$bankAsal?->bank} ({$bankAsal?->no_rekening}): {$keterangan}",
                        'berkas_bukti_id' => $berkasBuktiId,
                        'pasangan_transaksi_id' => $trxKeluar->id,
                        'status' => RekeningTransaksi::STATUS_DRAFT,
                    ]));

                    $trxKeluar->forceFill(['pasangan_transaksi_id' => $trxMasuk->id])->save();

                    $this->catatAudit(
                        'tambah_pindah_buku_rekening',
                        RekeningTransaksi::class,
                        $trxMasuk->id,
                        null,
                        $trxMasuk->only(['tanggal', 'rekening_bank_id', 'arah', 'kategori', 'nominal', 'pasangan_transaksi_id']),
                    );
                }

                $this->catatAudit(
                    'tambah_rekening_keluar',
                    RekeningTransaksi::class,
                    $trxKeluar->id,
                    null,
                    $trxKeluar->only(['tanggal', 'rekening_bank_id', 'arah', 'kategori', 'nominal', 'pasangan_transaksi_id']),
                );

                $daftarTransaksi[] = $trxKeluar->fresh(['rekeningBank', 'pasanganTransaksi.rekeningBank', 'berkasBukti']);
            }

            return $daftarTransaksi;
        });

        if (! empty($tervalidasi['langsung_final'])) {
            $ids = array_map(fn (RekeningTransaksi $t) => $t->id, $hasil);

            return $this->finalkan->jalankan(['ids' => $ids]);
        }

        $peringatan = $this->peringatanUntukBatch($hasil);

        return [
            'transaksi' => $hasil,
            'peringatan' => $peringatan,
        ];
    }

    /**
     * @return array{transaksi: list<RekeningTransaksi>, peringatan: list<string>}
     */
    private function ubahSatuDraft(int $id, array $data): array
    {
        $eksisting = RekeningTransaksi::with('pasanganTransaksi')->findOrFail($id);

        if ($eksisting->status !== RekeningTransaksi::STATUS_DRAFT) {
            throw ValidationException::withMessages([
                'status' => "Transaksi Rekening Keluar berstatus {$eksisting->status} sudah terkunci dan tidak dapat diubah.",
            ]);
        }

        if ($eksisting->arah !== RekeningTransaksi::ARAH_KELUAR) {
            throw ValidationException::withMessages([
                'arah' => 'Hanya transaksi Rekening Keluar yang dapat diubah melalui formulir ini.',
            ]);
        }

        $tervalidasi = validator($data, [
            'tanggal' => ['required', 'date'],
            'rekening_bank_id' => ['required', 'integer', 'exists:rekening_bank,id'],
            'kategori' => ['required', Rule::in(RekeningTransaksi::KATEGORI_KELUAR)],
            'rekening_tujuan_id' => ['nullable', 'integer', 'exists:rekening_bank,id'],
            'nominal' => ['required', 'integer', 'min:1'],
            'no_referensi' => ['nullable', 'string', 'max:100'],
            'keterangan' => ['required', 'string', 'max:1000'],
            'berkas_bukti' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:10240'],
            'langsung_final' => ['nullable', 'boolean'],
        ])->validate();

        $this->validasiBarisKeluar($tervalidasi, '');

        $berkasBuktiId = $eksisting->berkas_bukti_id;
        if (($data['berkas_bukti'] ?? null) instanceof UploadedFile) {
            $berkas = $this->berkas->unggah($data['berkas_bukti'], 'rekap_rekening', [
                'entitas_tipe' => RekeningTransaksi::class,
                'entitas_id' => $eksisting->id,
                'bidang_kode' => 'pkp',
            ]);
            $berkasBuktiId = $berkas->id;
        }

        $trx = DB::transaction(function () use ($eksisting, $tervalidasi, $berkasBuktiId): RekeningTransaksi {
            $tanggal = Carbon::parse($tervalidasi['tanggal'])->toDateString();
            $rekeningId = (int) $tervalidasi['rekening_bank_id'];
            $kategori = (string) $tervalidasi['kategori'];
            $nominal = (int) $tervalidasi['nominal'];
            $noRef = ! empty($tervalidasi['no_referensi']) ? trim((string) $tervalidasi['no_referensi']) : null;
            $keterangan = trim((string) $tervalidasi['keterangan']);

            $lama = $eksisting->only(['tanggal', 'rekening_bank_id', 'kategori', 'nominal', 'no_referensi', 'keterangan', 'pasangan_transaksi_id']);
            $lama['tanggal'] = $eksisting->tanggal?->toDateString();

            $pasanganId = $eksisting->pasangan_transaksi_id;

            if ($kategori === 'pindah_buku_keluar') {
                $tujuanId = (int) $tervalidasi['rekening_tujuan_id'];
                $bankAsal = RekeningBank::find($rekeningId);
                $atributPasangan = [
                    'tanggal' => $tanggal,
                    'rekening_bank_id' => $tujuanId,
                    'arah' => RekeningTransaksi::ARAH_MASUK,
                    'sumber_masuk' => RekeningTransaksi::SUMBER_PINDAH_BUKU,
                    'kategori' => 'pindah_buku_masuk',
                    'nominal' => $nominal,
                    'no_referensi' => $noRef,
                    'keterangan' => "Pindah buku dari {$bankAsal?->bank} ({$bankAsal?->no_rekening}): {$keterangan}",
                    'berkas_bukti_id' => $berkasBuktiId,
                ];

                if ($pasanganId && $pasangan = RekeningTransaksi::find($pasanganId)) {
                    $pasangan->update($atributPasangan);
                } else {
                    $pasangan = RekeningTransaksi::create($this->denganPembuat([
                        ...$atributPasangan,
                        'pasangan_transaksi_id' => $eksisting->id,
                        'status' => RekeningTransaksi::STATUS_DRAFT,
                    ]));
                    $pasanganId = $pasangan->id;
                }
            } elseif ($pasanganId) {
                $pasangan = RekeningTransaksi::find($pasanganId);
                if ($pasangan && $pasangan->status === RekeningTransaksi::STATUS_DRAFT) {
                    $pasangan->forceFill([
                        'status' => RekeningTransaksi::STATUS_BATAL,
                        'dibatalkan_oleh' => Auth::id(),
                        'dibatalkan_at' => now(),
                        'alasan_batal' => 'Diubah dari Pindah Buku Antar-Bank saat draf',
                        'pasangan_transaksi_id' => null,
                    ])->save();
                }
                $pasanganId = null;
            }

            $eksisting->update([
                'tanggal' => $tanggal,
                'rekening_bank_id' => $rekeningId,
                'kategori' => $kategori,
                'nominal' => $nominal,
                'no_referensi' => $noRef,
                'keterangan' => $keterangan,
                'berkas_bukti_id' => $berkasBuktiId,
                'pasangan_transaksi_id' => $pasanganId,
            ]);

            $this->catatAudit(
                'ubah_rekening_keluar',
                RekeningTransaksi::class,
                $eksisting->id,
                $lama,
                $eksisting->only(['tanggal', 'rekening_bank_id', 'kategori', 'nominal', 'no_referensi', 'keterangan', 'pasangan_transaksi_id']),
            );

            return $eksisting->fresh(['rekeningBank', 'pasanganTransaksi.rekeningBank', 'berkasBukti']);
        });

        if (! empty($tervalidasi['langsung_final'])) {
            return $this->finalkan->jalankan(['id' => $trx->id]);
        }

        return [
            'transaksi' => [$trx],
            'peringatan' => $this->peringatanUntukBatch([$trx]),
        ];
    }

    /**
     * @param  array<string, mixed>  $item
     */
    private function validasiBarisKeluar(array $item, string $prefix): void
    {
        $key = fn (string $field): string => $prefix === '' ? $field : "{$prefix}.{$field}";

        $tanggal = Carbon::parse($item['tanggal'])->toDateString();
        $this->bku->pastikanPeriodeTerbuka($tanggal);

        $rekeningId = (int) $item['rekening_bank_id'];
        $saldoAwal = RekeningBankSaldoAwal::where('rekening_bank_id', $rekeningId)->first();
        if ($saldoAwal && $tanggal < $saldoAwal->tanggal_mulai->toDateString()) {
            $tglMulai = $saldoAwal->tanggal_mulai->format('d/m/Y');
            throw ValidationException::withMessages([
                $key('tanggal') => "Tanggal transaksi tidak boleh mendahului tanggal mulai saldo awal rekening ({$tglMulai}).",
            ]);
        }

        if ($item['kategori'] === 'pindah_buku_keluar') {
            $tujuanId = ! empty($item['rekening_tujuan_id']) ? (int) $item['rekening_tujuan_id'] : null;
            if (! $tujuanId) {
                throw ValidationException::withMessages([
                    $key('rekening_tujuan_id') => 'Rekening tujuan wajib dipilih untuk Pindah Buku Antar-Bank.',
                ]);
            }
            if ($tujuanId === $rekeningId) {
                throw ValidationException::withMessages([
                    $key('rekening_tujuan_id') => 'Rekening tujuan tidak boleh sama dengan rekening asal.',
                ]);
            }

            $saldoAwalTujuan = RekeningBankSaldoAwal::where('rekening_bank_id', $tujuanId)->first();
            if ($saldoAwalTujuan && $tanggal < $saldoAwalTujuan->tanggal_mulai->toDateString()) {
                $tglMulaiTujuan = $saldoAwalTujuan->tanggal_mulai->format('d/m/Y');
                throw ValidationException::withMessages([
                    $key('tanggal') => "Tanggal pindah buku mendahului tanggal mulai saldo awal rekening tujuan ({$tglMulaiTujuan}).",
                ]);
            }
        }
    }

    /**
     * @param  list<RekeningTransaksi>  $daftarTransaksi
     * @return list<string>
     */
    private function peringatanUntukBatch(array $daftarTransaksi): array
    {
        $akumulasi = [];
        foreach ($daftarTransaksi as $trx) {
            $tgl = $trx->tanggal->toDateString();
            $kunci = $trx->rekening_bank_id.'|'.$tgl;
            if (! isset($akumulasi[$kunci])) {
                $akumulasi[$kunci] = [
                    'rekening_bank_id' => $trx->rekening_bank_id,
                    'tanggal' => $tgl,
                    'nominal' => 0,
                ];
            }
            $akumulasi[$kunci]['nominal'] += (int) $trx->nominal;
        }

        $peringatan = [];
        foreach ($akumulasi as $item) {
            $pesan = $this->rekap->hitungPeringatanSaldoNegatif(
                $item['rekening_bank_id'],
                $item['tanggal'],
                $item['nominal'],
            );
            if ($pesan !== null) {
                $peringatan[] = $pesan;
            }
        }

        return $peringatan;
    }
}
