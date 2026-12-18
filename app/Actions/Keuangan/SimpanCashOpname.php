<?php

namespace App\Actions\Keuangan;

use App\Actions\Action;
use App\Models\CashOpname;
use App\Models\CashOpnameDetail;
use App\Models\Coa;
use App\Models\Concerns\MencatatAudit;
use App\Models\KeuanganPengaturan;
use App\Services\FiturService;
use App\Services\Keuangan\AksesKeuanganService;
use App\Services\Keuangan\BkuService;
use App\Services\PenomoranService;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class SimpanCashOpname extends Action
{
    use MencatatAudit;

    public function __construct(
        private readonly AksesKeuanganService $akses,
        private readonly BkuService $bku,
        private readonly PenomoranService $penomoran,
    ) {}

    public function jalankan(array $data): CashOpname
    {
        $this->akses->pastikanBolehKelola(Auth::user());

        $id = ! empty($data['id']) ? (int) $data['id'] : null;
        $eksisting = $id ? CashOpname::findOrFail($id) : null;

        if ($eksisting && $eksisting->status !== CashOpname::STATUS_DRAFT) {
            throw ValidationException::withMessages([
                'status' => "Cash opname berstatus {$eksisting->status} tidak dapat diubah.",
            ]);
        }

        $akuntansiAktif = FiturService::akuntansiAktif();

        $tervalidasi = validator($data, [
            'tanggal' => ['required', 'date'],
            'jenis_kas' => ['required', Rule::in(CashOpname::JENIS_KAS)],
            'coa_kas_id' => [Rule::requiredIf($akuntansiAktif), 'nullable', 'integer', 'exists:coa,id'],
            'petugas_id' => ['required', 'integer', 'exists:users,id'],
            'saksi_id' => ['required', 'integer', 'exists:users,id', 'different:petugas_id'],
            'catatan' => ['nullable', 'string', 'max:2000'],
            'pecahan' => ['required', 'array', 'min:1'],
            'pecahan.*.pecahan' => ['required', 'integer', 'in:100000,50000,20000,10000,5000,2000,1000,500,200,100'],
            'pecahan.*.jenis_uang' => ['required', 'in:kertas,logam'],
            'pecahan.*.jumlah_lembar' => ['required', 'integer', 'min:0', 'max:10000000'],
        ])->validate();

        $this->bku->pastikanPeriodeTerbuka($tervalidasi['tanggal']);

        if (empty($tervalidasi['coa_kas_id'])) {
            $coaDefaultId = KeuanganPengaturan::aktif()?->coa_kas_tunai_id
                ?? Coa::where('kode', '1101.01')->where('aktif', true)->where('bisa_diposting', true)->value('id')
                ?? Coa::where('sub_tipe', 'kas')->where('aktif', true)->where('bisa_diposting', true)->value('id');

            if (! $coaDefaultId) {
                throw ValidationException::withMessages([
                    'coa_kas_id' => 'Akun kas default belum tersedia di sistem.',
                ]);
            }

            $tervalidasi['coa_kas_id'] = (int) $coaDefaultId;
        }

        $coa = Coa::findOrFail((int) $tervalidasi['coa_kas_id']);
        if (! $coa->aktif || ! $coa->bisa_diposting) {
            throw ValidationException::withMessages([
                'coa_kas_id' => 'Akun kas opname harus berstatus aktif dan bisa diposting.',
            ]);
        }

        // Gabungkan input pecahan agar unik per (pecahan, jenis_uang)
        $petaInput = [];
        foreach ($tervalidasi['pecahan'] as $item) {
            $key = ((int) $item['pecahan']).'|'.$item['jenis_uang'];
            $petaInput[$key] = ($petaInput[$key] ?? 0) + (int) $item['jumlah_lembar'];
        }

        $detailSimpan = [];
        $saldoFisik = 0;
        foreach (CashOpname::PECAHAN_STANDAR as $std) {
            $key = $std['pecahan'].'|'.$std['jenis_uang'];
            $jumlahLembar = $petaInput[$key] ?? 0;
            $subtotal = $std['pecahan'] * $jumlahLembar;
            $saldoFisik += $subtotal;

            $detailSimpan[] = [
                'pecahan' => $std['pecahan'],
                'jenis_uang' => $std['jenis_uang'],
                'jumlah_lembar' => $jumlahLembar,
                'subtotal' => $subtotal,
            ];
        }

        $saldoBuku = $this->bku->hitungSaldoBukuKas((int) $tervalidasi['coa_kas_id'], $tervalidasi['tanggal']);
        $selisih = $saldoFisik - $saldoBuku;

        $atribut = [
            'tanggal' => $tervalidasi['tanggal'],
            'jenis_kas' => $tervalidasi['jenis_kas'],
            'coa_kas_id' => (int) $tervalidasi['coa_kas_id'],
            'saldo_buku' => $saldoBuku,
            'saldo_fisik' => $saldoFisik,
            'selisih' => $selisih,
            'petugas_id' => (int) $tervalidasi['petugas_id'],
            'saksi_id' => (int) $tervalidasi['saksi_id'],
            'catatan' => ! empty($tervalidasi['catatan']) ? trim((string) $tervalidasi['catatan']) : null,
        ];

        return DB::transaction(function () use ($eksisting, $atribut, $detailSimpan): CashOpname {
            if ($eksisting) {
                $lama = $eksisting->only(['tanggal', 'jenis_kas', 'coa_kas_id', 'saldo_buku', 'saldo_fisik', 'selisih']);
                $lama['tanggal'] = $eksisting->tanggal?->toDateString();

                $eksisting->update($atribut);
                $eksisting->details()->delete();
                foreach ($detailSimpan as $d) {
                    CashOpnameDetail::create(['cash_opname_id' => $eksisting->id, ...$d]);
                }

                $this->catatAudit('ubah', CashOpname::class, $eksisting->id, $lama, $atribut);

                return $eksisting->fresh('details');
            }

            $nomor = $this->penomoran->berikutnyaTersedia(
                'cash_opname',
                fn (string $kandidat) => CashOpname::where('nomor', $kandidat)->exists(),
                Carbon::parse($atribut['tanggal']),
            );

            $opname = CashOpname::create($this->denganPembuat([
                ...$atribut,
                'nomor' => $nomor,
                'status' => CashOpname::STATUS_DRAFT,
            ]));

            foreach ($detailSimpan as $d) {
                CashOpnameDetail::create(['cash_opname_id' => $opname->id, ...$d]);
            }

            $this->catatAudit('buat', CashOpname::class, $opname->id, null, [...$atribut, 'nomor' => $nomor]);

            return $opname->fresh('details');
        });
    }
}
