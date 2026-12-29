<?php

namespace App\Actions\Keuangan\Bku;

use App\Actions\Action;
use App\Models\BkuVerifikasiData;
use App\Models\Concerns\MencatatAudit;
use App\Services\Keuangan\AksesKeuanganService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class UbahBkuVerifikasi extends Action
{
    use MencatatAudit;

    public function __construct(
        private readonly AksesKeuanganService $akses,
    ) {}

    public function jalankan(array $data): BkuVerifikasiData
    {
        $this->akses->pastikanBolehKelola(Auth::user());

        $data['kredit'] = is_numeric($data['kredit'] ?? null)
            ? (float) $data['kredit']
            : (float) str_replace(',', '.', str_replace('.', '', preg_replace('/[^0-9,.]/', '', (string) ($data['kredit'] ?? '0')) ?? '0'));

        $data['histori_nominal'] = is_numeric($data['histori_nominal'] ?? null)
            ? (float) $data['histori_nominal']
            : (float) str_replace(',', '.', str_replace('.', '', preg_replace('/[^0-9,.]/', '', (string) ($data['histori_nominal'] ?? '0')) ?? '0'));

        $tervalidasi = validator($data, [
            'id' => ['required', 'integer', 'min:1', 'exists:bku_verifikasi_data,id'],
            'tanggal' => ['required', 'date'],
            'pemohon' => ['required', 'string', 'max:255'],
            'penerima' => ['required', 'string', 'max:255'],
            'uraian' => ['nullable', 'string', 'max:5000'],
            'kredit' => ['required', 'numeric', 'gt:0'],
            'akun_keuangan' => ['nullable', 'string', 'max:150'],
            'jenis_dana' => ['nullable', 'string', 'max:50'],
            'program' => ['nullable', 'string', 'max:100'],
            'bidang' => ['nullable', 'string', 'max:100'],
            'pm_orang' => ['nullable', 'integer', 'min:0'],
            'pm_lembaga' => ['nullable', 'string', 'max:50'],
            'histori_nominal' => ['nullable', 'numeric', 'min:0'],
            'keterangan' => ['nullable', 'string', 'max:5000'],
        ])->validate();

        $eksisting = BkuVerifikasiData::findOrFail((int) $tervalidasi['id']);

        $atribut = [
            'tanggal' => $tervalidasi['tanggal'],
            'pemohon' => trim($tervalidasi['pemohon']),
            'penerima' => trim($tervalidasi['penerima']),
            'uraian' => trim((string) ($tervalidasi['uraian'] ?? '')),
            'kredit' => round((float) $tervalidasi['kredit'], 2),
            'akun_keuangan' => trim((string) ($tervalidasi['akun_keuangan'] ?? '')),
            'jenis_dana' => trim((string) ($tervalidasi['jenis_dana'] ?? '')),
            'program' => trim((string) ($tervalidasi['program'] ?? '')),
            'bidang' => trim((string) ($tervalidasi['bidang'] ?? '')),
            'pm_orang' => (int) ($tervalidasi['pm_orang'] ?? 0),
            'pm_lembaga' => trim((string) ($tervalidasi['pm_lembaga'] ?? '')),
            'histori_nominal' => round((float) ($tervalidasi['histori_nominal'] ?? 0), 2),
            'keterangan' => isset($tervalidasi['keterangan']) && trim((string) $tervalidasi['keterangan']) !== ''
                ? trim((string) $tervalidasi['keterangan'])
                : null,
        ];

        return DB::transaction(function () use ($eksisting, $atribut): BkuVerifikasiData {
            $lama = $eksisting->only(['tanggal', 'pemohon', 'penerima', 'uraian', 'kredit', 'jenis_dana', 'program']);
            $lama['tanggal'] = $eksisting->tanggal?->toDateString();

            $eksisting->update($atribut);
            $this->catatAudit('ubah', BkuVerifikasiData::class, $eksisting->id, $lama, $atribut);

            return $eksisting->fresh();
        });
    }
}
