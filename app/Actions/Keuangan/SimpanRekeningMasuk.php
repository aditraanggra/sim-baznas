<?php

namespace App\Actions\Keuangan;

use App\Actions\Action;
use App\Models\BeritaAcaraPenerimaan;
use App\Models\Concerns\MencatatAudit;
use App\Models\RekeningBankSaldoAwal;
use App\Models\RekeningTransaksi;
use App\Models\RekeningTransaksiBa;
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

class SimpanRekeningMasuk extends Action
{
    use MencatatAudit;

    public function __construct(
        private readonly AksesKeuanganService $akses,
        private readonly BkuService $bku,
        private readonly BerkasPrivatService $berkas,
        private readonly RekapRekeningService $rekap,
        private readonly FinalkanRekeningTransaksi $finalkan,
    ) {}

    public function jalankan(array $data): RekeningTransaksi
    {
        $this->akses->pastikanBolehKelola(Auth::user());

        $id = ! empty($data['id']) ? (int) $data['id'] : null;
        $eksisting = $id ? RekeningTransaksi::with('alokasiBa')->findOrFail($id) : null;

        if ($eksisting) {
            if ($eksisting->status !== RekeningTransaksi::STATUS_DRAFT) {
                throw ValidationException::withMessages([
                    'status' => "Transaksi Rekening Masuk berstatus {$eksisting->status} sudah terkunci dan tidak dapat diubah.",
                ]);
            }
            if ($eksisting->arah !== RekeningTransaksi::ARAH_MASUK || $eksisting->sumber_masuk === RekeningTransaksi::SUMBER_PINDAH_BUKU) {
                throw ValidationException::withMessages([
                    'arah' => 'Transaksi Pindah Buku Antar-Bank diubah melalui sisi Rekening Keluar atau dibatalkan.',
                ]);
            }
        }

        $tervalidasi = validator($data, [
            'tanggal' => ['required', 'date'],
            'rekening_bank_id' => ['required', 'integer', 'exists:rekening_bank,id'],
            'sumber_masuk' => ['required', Rule::in([RekeningTransaksi::SUMBER_BERITA_ACARA, RekeningTransaksi::SUMBER_NON_BA])],
            'kategori' => [
                Rule::requiredIf(($data['sumber_masuk'] ?? '') === RekeningTransaksi::SUMBER_NON_BA),
                'nullable',
                Rule::in(RekeningTransaksi::KATEGORI_MASUK_NON_BA),
            ],
            'nominal' => [
                Rule::requiredIf(($data['sumber_masuk'] ?? '') === RekeningTransaksi::SUMBER_NON_BA),
                'nullable',
                'integer',
                'min:1',
            ],
            'alokasi_ba' => [
                Rule::requiredIf(($data['sumber_masuk'] ?? '') === RekeningTransaksi::SUMBER_BERITA_ACARA),
                'nullable',
                'array',
                'min:1',
            ],
            'alokasi_ba.*.berita_acara_penerimaan_id' => ['required', 'integer', 'distinct', 'exists:berita_acara_penerimaan,id'],
            'alokasi_ba.*.nominal_alokasi' => ['required', 'integer', 'min:1'],
            'alokasi_ba.*.catatan' => ['nullable', 'string', 'max:255'],
            'no_referensi' => ['nullable', 'string', 'max:100'],
            'keterangan' => [
                Rule::requiredIf(($data['sumber_masuk'] ?? '') === RekeningTransaksi::SUMBER_NON_BA),
                'nullable',
                'string',
                'max:1000',
            ],
            'berkas_bukti' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:10240'],
            'langsung_final' => ['nullable', 'boolean'],
        ], [
            'rekening_bank_id.required' => 'Rekening bank tujuan wajib dipilih.',
            'alokasi_ba.required' => 'Pilih minimal satu Berita Acara Pengumpulan untuk disetor ke bank.',
            'alokasi_ba.min' => 'Pilih minimal satu Berita Acara Pengumpulan untuk disetor ke bank.',
            'alokasi_ba.*.berita_acara_penerimaan_id.distinct' => 'Setiap Berita Acara hanya boleh dipilih satu kali per transaksi.',
            'alokasi_ba.*.nominal_alokasi.min' => 'Nominal setoran per Berita Acara harus lebih dari Rp 0.',
            'nominal.min' => 'Nominal Rekening Masuk harus lebih dari Rp 0.',
        ])->validate();

        $tanggal = Carbon::parse($tervalidasi['tanggal'])->toDateString();
        $this->bku->pastikanPeriodeTerbuka($tanggal);

        $saldoAwal = RekeningBankSaldoAwal::where('rekening_bank_id', (int) $tervalidasi['rekening_bank_id'])->first();
        if ($saldoAwal && $tanggal < $saldoAwal->tanggal_mulai->toDateString()) {
            $tglMulai = $saldoAwal->tanggal_mulai->format('d/m/Y');
            throw ValidationException::withMessages([
                'tanggal' => "Tanggal transaksi tidak boleh mendahului tanggal mulai saldo awal rekening ({$tglMulai}).",
            ]);
        }

        $berkasBuktiId = $eksisting?->berkas_bukti_id;
        if (($data['berkas_bukti'] ?? null) instanceof UploadedFile) {
            $berkas = $this->berkas->unggah($data['berkas_bukti'], 'rekap_rekening', [
                'entitas_tipe' => RekeningTransaksi::class,
                'entitas_id' => $eksisting?->id,
                'bidang_kode' => 'pkp',
            ]);
            $berkasBuktiId = $berkas->id;
        }

        $trx = DB::transaction(function () use ($eksisting, $tervalidasi, $tanggal, $berkasBuktiId): RekeningTransaksi {
            $sumber = $tervalidasi['sumber_masuk'];
            $alokasiInput = [];
            $totalNominal = 0;
            $daftarNomorBa = [];

            if ($sumber === RekeningTransaksi::SUMBER_BERITA_ACARA) {
                $kategori = 'setor_ba';
                $baIds = array_map(fn ($item) => (int) $item['berita_acara_penerimaan_id'], $tervalidasi['alokasi_ba']);
                $baMap = BeritaAcaraPenerimaan::whereIn('id', $baIds)->lockForUpdate()->get()->keyBy('id');

                foreach ($tervalidasi['alokasi_ba'] as $idx => $item) {
                    $baId = (int) $item['berita_acara_penerimaan_id'];
                    $nominalAlokasi = (int) $item['nominal_alokasi'];
                    $ba = $baMap->get($baId);

                    if (! $ba || $ba->status !== 'final') {
                        throw ValidationException::withMessages([
                            "alokasi_ba.{$idx}.berita_acara_penerimaan_id" => 'Hanya Berita Acara Pengumpulan berstatus Final yang dapat disetor ke bank.',
                        ]);
                    }

                    $terpakaiLain = $this->rekap->totalAlokasiBaTerpakai($baId, $eksisting?->id);
                    $sisa = max(0, (int) $ba->total_rupiah - $terpakaiLain);

                    if ($nominalAlokasi > $sisa) {
                        throw ValidationException::withMessages([
                            "alokasi_ba.{$idx}.nominal_alokasi" => "Nominal setor {$ba->nomor} (Rp ".number_format($nominalAlokasi, 0, ',', '.').') melebihi sisa belum disetor (Rp '.number_format($sisa, 0, ',', '.').').',
                        ]);
                    }

                    $totalNominal += $nominalAlokasi;
                    $daftarNomorBa[] = $ba->nomor;
                    $alokasiInput[] = [
                        'berita_acara_penerimaan_id' => $baId,
                        'nominal_alokasi' => $nominalAlokasi,
                        'catatan' => ! empty($item['catatan']) ? trim((string) $item['catatan']) : null,
                    ];
                }

                $keterangan = trim((string) ($tervalidasi['keterangan'] ?? ''));
                if ($keterangan === '') {
                    $keterangan = 'Setor ke Bank dari Berita Acara: '.implode(', ', $daftarNomorBa);
                }
            } else {
                $kategori = (string) $tervalidasi['kategori'];
                $totalNominal = (int) $tervalidasi['nominal'];
                $keterangan = trim((string) $tervalidasi['keterangan']);
            }

            $atribut = [
                'tanggal' => $tanggal,
                'rekening_bank_id' => (int) $tervalidasi['rekening_bank_id'],
                'arah' => RekeningTransaksi::ARAH_MASUK,
                'sumber_masuk' => $sumber,
                'kategori' => $kategori,
                'nominal' => $totalNominal,
                'no_referensi' => ! empty($tervalidasi['no_referensi']) ? trim((string) $tervalidasi['no_referensi']) : null,
                'keterangan' => $keterangan,
                'berkas_bukti_id' => $berkasBuktiId,
                'perlu_penyesuaian_ba' => false,
                'catatan_penyesuaian_ba' => null,
            ];

            if ($eksisting) {
                $lama = $eksisting->only(array_keys($atribut));
                $lama['tanggal'] = $eksisting->tanggal?->toDateString();
                $eksisting->update($atribut);
                $trx = $eksisting;
                $trx->alokasiBa()->delete();
                $aksiAudit = 'ubah_rekening_masuk';
            } else {
                $lama = null;
                $trx = RekeningTransaksi::create($this->denganPembuat([
                    ...$atribut,
                    'status' => RekeningTransaksi::STATUS_DRAFT,
                ]));
                $aksiAudit = 'tambah_rekening_masuk';
            }

            foreach ($alokasiInput as $baris) {
                RekeningTransaksiBa::create([
                    'rekening_transaksi_id' => $trx->id,
                    'berita_acara_penerimaan_id' => $baris['berita_acara_penerimaan_id'],
                    'nominal_alokasi' => $baris['nominal_alokasi'],
                    'catatan' => $baris['catatan'],
                ]);
            }

            $this->catatAudit(
                $aksiAudit,
                RekeningTransaksi::class,
                $trx->id,
                $lama,
                [...$atribut, 'alokasi_ba' => $alokasiInput],
            );

            return $trx->fresh(['rekeningBank', 'alokasiBa.beritaAcara', 'berkasBukti']);
        });

        if (! empty($tervalidasi['langsung_final'])) {
            $hasilFinal = $this->finalkan->jalankan(['id' => $trx->id]);

            return $hasilFinal['transaksi'][0];
        }

        return $trx;
    }
}
