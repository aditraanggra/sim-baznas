<?php

namespace App\Actions\Keuangan\Bku;

use App\Actions\Action;
use App\Models\BkuNota;
use App\Models\BkuNotaItem;
use App\Models\Concerns\MencatatAudit;
use App\Services\Keuangan\AksesKeuanganService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class SimpanBkuNota extends Action
{
    use MencatatAudit;

    public function __construct(
        private readonly AksesKeuanganService $akses,
    ) {}

    public function jalankan(array $data): BkuNota
    {
        $this->akses->pastikanBolehKelola(Auth::user());

        $tervalidasi = validator($data, [
            'id' => ['nullable', 'integer', 'min:1'],
            'jenis' => ['required', Rule::in(BkuNota::JENIS_VALID)],
            'no_resi' => ['nullable', 'string', 'max:100'],
            'tanggal' => ['required', 'date'],
            'nama' => ['nullable', 'string', 'max:150'],
            'jabatan' => ['nullable', 'string', 'max:150'],
            'divisi' => ['nullable', 'string', 'max:150'],
            'asnaf' => ['nullable', 'string', 'max:100'],
            'kegiatan' => ['nullable', 'string', 'max:255'],
            'waktu' => ['nullable', 'string', 'max:150'],
            'sumber_dana' => ['nullable', 'string', 'max:100'],
            'diperiksa_nama' => ['nullable', 'string', 'max:150'],
            'diperiksa_jabatan' => ['nullable', 'string', 'max:100'],
            'mengetahui1_nama' => ['nullable', 'string', 'max:150'],
            'mengetahui1_jabatan' => ['nullable', 'string', 'max:100'],
            'mengetahui2_nama' => ['nullable', 'string', 'max:150'],
            'mengetahui2_jabatan' => ['nullable', 'string', 'max:100'],
            'disetujui_nama' => ['nullable', 'string', 'max:150'],
            'disetujui_jabatan' => ['nullable', 'string', 'max:100'],
            'pengaju_nama' => ['nullable', 'string', 'max:150'],
            'pengaju_jabatan' => ['nullable', 'string', 'max:100'],
            'items' => ['required'],
        ])->validate();

        $rawItems = $tervalidasi['items'];
        if (is_string($rawItems)) {
            $rawItems = json_decode($rawItems, true) ?? [];
        }

        $items = [];
        $total = 0.0;
        if (is_array($rawItems)) {
            foreach ($rawItems as $idx => $it) {
                $namaPerkiraan = trim((string) ($it['nama_perkiraan'] ?? ''));
                $harga = $this->parseDesimal($it['harga_satuan'] ?? 0);
                $jumlah = $this->parseDesimal($it['jumlah'] ?? 0);
                $satuan = trim((string) ($it['satuan'] ?? ''));

                if ($namaPerkiraan === '' && $harga <= 0) {
                    continue;
                }
                if ($namaPerkiraan === '' || $harga <= 0 || $jumlah <= 0) {
                    throw ValidationException::withMessages([
                        'items' => 'Setiap baris rincian wajib memiliki nama perkiraan, harga satuan (> 0), dan jumlah (> 0).',
                    ]);
                }

                $items[] = [
                    'urut' => $idx + 1,
                    'nama_perkiraan' => mb_substr($namaPerkiraan, 0, 200),
                    'harga_satuan' => round($harga, 2),
                    'jumlah' => round($jumlah, 2),
                    'satuan' => mb_substr($satuan, 0, 50),
                ];
                $total += round($harga * $jumlah, 2);
            }
        }

        if (empty($items)) {
            throw ValidationException::withMessages([
                'items' => 'Minimal satu baris rincian perkiraan wajib diisi.',
            ]);
        }

        $id = ! empty($tervalidasi['id']) ? (int) $tervalidasi['id'] : null;
        $eksisting = $id
            ? BkuNota::query()->where('jenis', $tervalidasi['jenis'])->findOrFail($id)
            : null;

        $atribut = [
            'jenis' => $tervalidasi['jenis'],
            'no_resi' => trim((string) ($tervalidasi['no_resi'] ?? '')),
            'tanggal' => $tervalidasi['tanggal'],
            'nama' => trim((string) ($tervalidasi['nama'] ?? '')),
            'jabatan' => trim((string) ($tervalidasi['jabatan'] ?? '')),
            'divisi' => trim((string) ($tervalidasi['divisi'] ?? '')),
            'asnaf' => trim((string) ($tervalidasi['asnaf'] ?? '')),
            'kegiatan' => trim((string) ($tervalidasi['kegiatan'] ?? '')),
            'waktu' => trim((string) ($tervalidasi['waktu'] ?? '')),
            'sumber_dana' => trim((string) ($tervalidasi['sumber_dana'] ?? '')),
            'total' => round($total, 2),
            'diperiksa_nama' => trim((string) ($tervalidasi['diperiksa_nama'] ?? '')),
            'diperiksa_jabatan' => trim((string) ($tervalidasi['diperiksa_jabatan'] ?? '')),
            'mengetahui1_nama' => trim((string) ($tervalidasi['mengetahui1_nama'] ?? '')),
            'mengetahui1_jabatan' => trim((string) ($tervalidasi['mengetahui1_jabatan'] ?? '')),
            'mengetahui2_nama' => trim((string) ($tervalidasi['mengetahui2_nama'] ?? '')),
            'mengetahui2_jabatan' => trim((string) ($tervalidasi['mengetahui2_jabatan'] ?? '')),
            'disetujui_nama' => trim((string) ($tervalidasi['disetujui_nama'] ?? '')),
            'disetujui_jabatan' => trim((string) ($tervalidasi['disetujui_jabatan'] ?? '')),
            'pengaju_nama' => trim((string) ($tervalidasi['pengaju_nama'] ?? '')),
            'pengaju_jabatan' => trim((string) ($tervalidasi['pengaju_jabatan'] ?? '')),
        ];

        return DB::transaction(function () use ($eksisting, $atribut, $items): BkuNota {
            if ($eksisting) {
                $lama = $eksisting->only(['jenis', 'no_resi', 'tanggal', 'nama', 'kegiatan', 'total']);
                $lama['tanggal'] = $eksisting->tanggal?->toDateString();

                $eksisting->update($atribut);
                $eksisting->items()->delete();

                $nota = $eksisting;
                $aksiAudit = 'ubah';
            } else {
                $lama = null;
                $nota = BkuNota::create($this->denganPembuat($atribut));
                $aksiAudit = 'buat';
            }

            foreach ($items as $it) {
                BkuNotaItem::create([
                    'nota_id' => $nota->id,
                    ...$it,
                ]);
            }

            $this->catatAudit($aksiAudit, BkuNota::class, $nota->id, $lama, [
                ...$atribut,
                'jumlah_item' => count($items),
            ]);

            return $nota->fresh('items');
        });
    }

    private function parseDesimal(mixed $raw): float
    {
        if (is_int($raw) || is_float($raw)) {
            return (float) $raw;
        }

        $s = trim((string) $raw);
        if ($s === '') {
            return 0.0;
        }

        $s = preg_replace('/[^0-9,.\-]/', '', $s) ?? '0';
        if (str_contains($s, ',') && str_contains($s, '.')) {
            if (strrpos($s, ',') > strrpos($s, '.')) {
                $s = str_replace('.', '', $s);
                $s = str_replace(',', '.', $s);
            } else {
                $s = str_replace(',', '', $s);
            }
        } elseif (str_contains($s, ',')) {
            $s = str_replace(',', '.', $s);
        } elseif (preg_match('/^\-?\d{1,3}(\.\d{3})+$/', $s)) {
            $s = str_replace('.', '', $s);
        }

        return (float) $s;
    }
}
