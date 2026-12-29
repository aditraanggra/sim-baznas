<?php

namespace App\Actions\Keuangan\Bku;

use App\Actions\Action;
use App\Models\BkuDebit;
use App\Models\BkuPencairan;
use App\Models\BkuPencairanBank;
use App\Models\BkuPencairanItem;
use App\Models\Concerns\MencatatAudit;
use App\Services\Keuangan\AksesKeuanganService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class SimpanBkuPencairan extends Action
{
    use MencatatAudit;

    public function __construct(
        private readonly AksesKeuanganService $akses,
    ) {}

    public function jalankan(array $data): BkuPencairan
    {
        $this->akses->pastikanBolehKelola(Auth::user());

        $id = ! empty($data['id']) ? (int) $data['id'] : null;
        $eksisting = $id ? BkuPencairan::findOrFail($id) : null;

        $tanggal = trim((string) ($data['tanggal'] ?? ''));
        if (! preg_match('/^\d{4}-\d{2}-\d{2}$/', $tanggal)) {
            throw ValidationException::withMessages([
                'tanggal' => 'Tanggal penarikan wajib diisi dengan format YYYY-MM-DD.',
            ]);
        }

        $itemsRaw = $data['items'] ?? [];
        if (is_string($itemsRaw)) {
            $itemsRaw = json_decode($itemsRaw, true) ?? [];
        }

        $items = [];
        $totalNominal = 0;
        if (is_array($itemsRaw)) {
            foreach ($itemsRaw as $it) {
                $ket = trim((string) ($it['keterangan'] ?? ''));
                $nom = (int) preg_replace('/[^0-9]/', '', (string) ($it['nominal'] ?? '0'));
                $sumber = trim((string) ($it['sumber_dana'] ?? ''));
                if ($ket === '' && $nom === 0) {
                    continue;
                }
                if ($ket === '' || $nom <= 0) {
                    throw ValidationException::withMessages([
                        'items' => 'Setiap rincian penggunaan wajib memiliki keterangan dan nominal lebih dari 0.',
                    ]);
                }
                $items[] = [
                    'keterangan' => mb_substr($ket, 0, 255),
                    'nominal' => $nom,
                    'sumber_dana' => mb_substr($sumber, 0, 100),
                ];
                $totalNominal += $nom;
            }
        }

        if (empty($items) || $totalNominal <= 0) {
            throw ValidationException::withMessages([
                'items' => 'Minimal satu rincian penggunaan dana wajib diisi.',
            ]);
        }

        $banksRaw = $data['banks'] ?? [];
        if (is_string($banksRaw)) {
            $banksRaw = json_decode($banksRaw, true) ?? [];
        }

        $banks = [];
        $seenBanks = [];
        if (is_array($banksRaw)) {
            foreach ($banksRaw as $b) {
                $namaBank = trim((string) ($b['nama_bank'] ?? ''));
                $nom = (int) preg_replace('/[^0-9]/', '', (string) ($b['nominal'] ?? '0'));
                if ($namaBank === '') {
                    continue;
                }
                $kunci = mb_strtolower($namaBank);
                if (isset($seenBanks[$kunci])) {
                    throw ValidationException::withMessages([
                        'banks' => 'Bank penarikan yang sama tidak boleh dipilih lebih dari satu kali.',
                    ]);
                }
                $seenBanks[$kunci] = true;
                $banks[] = [
                    'nama_bank' => mb_substr($namaBank, 0, 150),
                    'nominal' => $nom,
                ];
            }
        }

        if (empty($banks)) {
            throw ValidationException::withMessages([
                'banks' => 'Minimal satu bank penarikan wajib dipilih.',
            ]);
        }

        if (count($banks) === 1) {
            $banks[0]['nominal'] = $totalNominal;
        } else {
            $sumBank = 0;
            foreach ($banks as $b) {
                if ($b['nominal'] <= 0) {
                    throw ValidationException::withMessages([
                        'banks' => 'Nominal setiap bank penarikan wajib lebih dari 0 saat memakai lebih dari satu bank.',
                    ]);
                }
                $sumBank += $b['nominal'];
            }
            if ($sumBank !== $totalNominal) {
                throw ValidationException::withMessages([
                    'banks' => 'Total pembagian nominal bank penarikan harus sama persis dengan total rincian penggunaan.',
                ]);
            }
        }

        $atribut = [
            'tanggal' => $tanggal,
            'nota' => mb_substr(trim((string) ($data['nota'] ?? '')), 0, 100),
            'untuk' => mb_substr(trim((string) ($data['untuk'] ?? '')), 0, 255),
            'dari' => mb_substr(trim((string) ($data['dari'] ?? '')), 0, 255),
            'lampiran' => trim((string) ($data['lampiran'] ?? '')),
            'perihal' => mb_substr(trim((string) ($data['perihal'] ?? '')), 0, 255),
            'nama_bank' => $banks[0]['nama_bank'],
            'nominal' => $totalNominal,
            'catatan' => trim((string) ($data['catatan'] ?? '')),
            'diajukan_oleh' => mb_substr(trim((string) ($data['diajukan_oleh'] ?? '')), 0, 150),
            'diperiksa' => mb_substr(trim((string) ($data['diperiksa'] ?? '')), 0, 150),
            'diketahui' => mb_substr(trim((string) ($data['diketahui'] ?? '')), 0, 150),
            'disetujui' => mb_substr(trim((string) ($data['disetujui'] ?? '')), 0, 150),
        ];

        $sumberUnik = array_values(array_unique(array_filter(array_column($items, 'sumber_dana'))));
        $jenisDanaSync = ! empty($sumberUnik) ? mb_substr(implode(', ', $sumberUnik), 0, 100) : 'Dana Infaq';
        $uraianSync = 'Penarikan dana'.($atribut['perihal'] !== '' ? ' — '.$atribut['perihal'] : '');
        $ketSync = 'Otomatis dari Pencairan Dana'.($atribut['nota'] !== '' ? ' (Nota: '.$atribut['nota'].')' : '');

        return DB::transaction(function () use ($eksisting, $atribut, $items, $banks, $jenisDanaSync, $uraianSync, $ketSync): BkuPencairan {
            if ($eksisting) {
                $lama = $eksisting->only(['tanggal', 'nota', 'perihal', 'nama_bank', 'nominal']);
                $lama['tanggal'] = $eksisting->tanggal?->toDateString();

                $eksisting->update($atribut);
                $eksisting->items()->delete();
                $eksisting->banks()->delete();

                $pencairan = $eksisting;
                $aksiAudit = 'ubah';
            } else {
                $lama = null;
                $pencairan = BkuPencairan::create($this->denganPembuat($atribut));
                $aksiAudit = 'buat';
            }

            foreach ($items as $it) {
                BkuPencairanItem::create([
                    'pencairan_id' => $pencairan->id,
                    ...$it,
                ]);
            }

            foreach ($banks as $b) {
                BkuPencairanBank::create([
                    'pencairan_id' => $pencairan->id,
                    ...$b,
                ]);
            }

            // Sinkronisasi otomatis ke bku_debit (soft-delete lama, buat baris baru 1 per bank)
            BkuDebit::query()->where('pencairan_id', $pencairan->id)->delete();

            foreach ($banks as $b) {
                BkuDebit::create($this->denganPembuat([
                    'tanggal' => $atribut['tanggal'],
                    'nama' => 'Pencairan Dana',
                    'nama_bank' => $b['nama_bank'],
                    'uraian' => $uraianSync,
                    'debit' => $b['nominal'],
                    'jenis_dana' => $jenisDanaSync,
                    'keterangan' => $ketSync,
                    'pencairan_id' => $pencairan->id,
                ]));
            }

            $this->catatAudit($aksiAudit, BkuPencairan::class, $pencairan->id, $lama, [
                ...$atribut,
                'jumlah_item' => count($items),
                'jumlah_bank' => count($banks),
            ]);

            return $pencairan->fresh(['items', 'banks']);
        });
    }
}
