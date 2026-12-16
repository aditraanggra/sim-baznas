<?php

namespace App\Actions\Keuangan;

use App\Actions\Action;
use App\Models\Coa;
use App\Models\Concerns\MencatatAudit;
use App\Models\PengeluaranKas;
use App\Services\BerkasPrivatService;
use App\Services\Keuangan\AksesKeuanganService;
use App\Services\Keuangan\BkuService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class SimpanPengeluaranKas extends Action
{
    use MencatatAudit;

    public function __construct(
        private readonly AksesKeuanganService $akses,
        private readonly BkuService $bku,
        private readonly BerkasPrivatService $berkas,
    ) {}

    public function jalankan(array $data): PengeluaranKas
    {
        $this->akses->pastikanBolehKelola(Auth::user());

        $id = ! empty($data['id']) ? (int) $data['id'] : null;
        $eksisting = $id ? PengeluaranKas::findOrFail($id) : null;

        if ($eksisting && $eksisting->status !== PengeluaranKas::STATUS_DRAFT) {
            throw ValidationException::withMessages([
                'status' => "Pengeluaran kas berstatus {$eksisting->status} tidak dapat diubah. Batalkan atau buat transaksi baru.",
            ]);
        }

        $tervalidasi = validator($data, [
            'tanggal' => ['required', 'date'],
            'jenis' => ['required', Rule::in(PengeluaranKas::JENIS)],
            'uraian' => ['required', 'string', 'max:2000'],
            'penerima' => ['required', 'string', 'max:160'],
            'dana_kelompok_id' => ['required', 'integer', 'exists:dana_kelompok,id'],
            'sumber_dana_id' => ['nullable', 'integer', 'exists:sumber_dana,id'],
            'metode_bayar_id' => ['required', 'integer', 'exists:metode_bayar,id'],
            'rekening_id' => ['nullable', 'integer', 'exists:rekening_bank,id'],
            'rekening_tujuan_id' => ['nullable', 'integer', 'exists:rekening_bank,id'],
            'coa_kas_id' => ['required', 'integer', 'exists:coa,id'],
            'coa_lawan_id' => ['required', 'integer', 'exists:coa,id', 'different:coa_kas_id'],
            'pos_anggaran_id' => ['nullable', 'integer', 'exists:pos_anggaran,id'],
            'aset_id' => ['nullable', 'integer', 'exists:aset,id'],
            'jumlah' => ['required', 'integer', 'min:1'],
            'catatan' => ['nullable', 'string', 'max:2000'],
            'berkas_bukti' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:10240'],
        ])->validate();

        $this->bku->pastikanPeriodeTerbuka($tervalidasi['tanggal']);

        if (
            $tervalidasi['jenis'] === 'mutasi_kas_bank'
            && ! empty($tervalidasi['rekening_id'])
            && ! empty($tervalidasi['rekening_tujuan_id'])
            && (int) $tervalidasi['rekening_id'] === (int) $tervalidasi['rekening_tujuan_id']
        ) {
            throw ValidationException::withMessages([
                'rekening_tujuan_id' => 'Rekening tujuan mutasi harus berbeda dengan rekening sumber.',
            ]);
        }

        $coaMap = Coa::whereIn('id', [(int) $tervalidasi['coa_kas_id'], (int) $tervalidasi['coa_lawan_id']])
            ->get()
            ->keyBy('id');

        foreach (['coa_kas_id', 'coa_lawan_id'] as $kolomCoa) {
            $coa = $coaMap->get((int) $tervalidasi[$kolomCoa]);
            if (! $coa || ! $coa->aktif || ! $coa->bisa_diposting) {
                throw ValidationException::withMessages([
                    $kolomCoa => 'Akun COA yang dipilih harus berstatus aktif dan bisa diposting.',
                ]);
            }
        }

        $berkasBuktiId = $eksisting?->berkas_bukti_id;
        if (($data['berkas_bukti'] ?? null) instanceof UploadedFile) {
            $berkas = $this->berkas->unggah($data['berkas_bukti'], 'pengeluaran_kas', [
                'entitas_tipe' => PengeluaranKas::class,
                'entitas_id' => $eksisting?->id,
                'bidang_kode' => 'pkp',
            ]);
            $berkasBuktiId = $berkas->id;
        }

        $atribut = [
            'tanggal' => $tervalidasi['tanggal'],
            'jenis' => $tervalidasi['jenis'],
            'uraian' => trim((string) $tervalidasi['uraian']),
            'penerima' => trim((string) $tervalidasi['penerima']),
            'dana_kelompok_id' => (int) $tervalidasi['dana_kelompok_id'],
            'sumber_dana_id' => ! empty($tervalidasi['sumber_dana_id']) ? (int) $tervalidasi['sumber_dana_id'] : null,
            'metode_bayar_id' => (int) $tervalidasi['metode_bayar_id'],
            'rekening_id' => ! empty($tervalidasi['rekening_id']) ? (int) $tervalidasi['rekening_id'] : null,
            'rekening_tujuan_id' => ! empty($tervalidasi['rekening_tujuan_id']) ? (int) $tervalidasi['rekening_tujuan_id'] : null,
            'coa_kas_id' => (int) $tervalidasi['coa_kas_id'],
            'coa_lawan_id' => (int) $tervalidasi['coa_lawan_id'],
            'pos_anggaran_id' => ! empty($tervalidasi['pos_anggaran_id']) ? (int) $tervalidasi['pos_anggaran_id'] : null,
            'aset_id' => ! empty($tervalidasi['aset_id']) ? (int) $tervalidasi['aset_id'] : null,
            'jumlah' => (int) $tervalidasi['jumlah'],
            'berkas_bukti_id' => $berkasBuktiId,
            'catatan' => ! empty($tervalidasi['catatan']) ? trim((string) $tervalidasi['catatan']) : null,
        ];

        return DB::transaction(function () use ($eksisting, $atribut): PengeluaranKas {
            if ($eksisting) {
                $lama = $eksisting->only(array_keys($atribut));
                $lama['tanggal'] = $eksisting->tanggal?->toDateString();
                $eksisting->update($atribut);
                $this->catatAudit('ubah', PengeluaranKas::class, $eksisting->id, $lama, $atribut);

                return $eksisting->fresh();
            }

            $baru = PengeluaranKas::create($this->denganPembuat([
                ...$atribut,
                'status' => PengeluaranKas::STATUS_DRAFT,
            ]));

            if ($baru->berkas_bukti_id && $baru->berkasBukti) {
                $baru->berkasBukti->update(['entitas_id' => $baru->id]);
            }

            $this->catatAudit('buat', PengeluaranKas::class, $baru->id, null, $atribut);

            return $baru->fresh();
        });
    }
}
