<?php

namespace App\Actions\Keuangan\Bku;

use App\Actions\Action;
use App\Models\BkuKredit;
use App\Models\Concerns\MencatatAudit;
use App\Services\Keuangan\AksesKeuanganService;
use App\Services\Keuangan\Bku\BkuReferensi;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class SimpanBkuKredit extends Action
{
    use MencatatAudit;

    public function __construct(
        private readonly AksesKeuanganService $akses,
    ) {}

    public function jalankan(array $data): BkuKredit
    {
        $this->akses->pastikanBolehKelola(Auth::user());

        $id = ! empty($data['id']) ? (int) $data['id'] : null;
        $eksisting = $id ? BkuKredit::findOrFail($id) : null;

        $program = trim((string) ($data['program'] ?? ''));
        $isPindahBuku = strtoupper($program) === 'PINDAH BUKU';
        $akun = trim((string) ($data['akun_keuangan'] ?? ''));
        $isDinas = ! $isPindahBuku && stripos($akun, 'perjalanan dinas') !== false;

        $kredit = (int) preg_replace('/[^0-9]/', '', (string) ($data['kredit'] ?? '0'));
        $histori = (int) preg_replace('/[^0-9]/', '', (string) ($data['histori_nominal'] ?? '0'));
        $pmOrang = (int) preg_replace('/[^0-9]/', '', (string) ($data['pm_orang'] ?? '0'));
        $pmLembaga = trim((string) ($data['pm_lembaga'] ?? '0'));
        if ($pmLembaga === '') {
            $pmLembaga = '0';
        }

        $tanggal = trim((string) ($data['tanggal'] ?? ''));
        if (! preg_match('/^\d{4}-\d{2}-\d{2}$/', $tanggal)) {
            $tanggal = now('Asia/Jakarta')->toDateString();
        }

        $pemohon = trim((string) ($data['pemohon'] ?? ''));
        $penerima = trim((string) ($data['penerima'] ?? ''));
        $uraian = trim((string) ($data['uraian'] ?? ''));

        $errors = [];
        if ($pemohon === '') {
            $errors['pemohon'] = 'Pemohon wajib diisi.';
        }
        if ($penerima === '') {
            $errors['penerima'] = 'Penerima wajib diisi.';
        }
        if ($uraian === '') {
            $errors['uraian'] = 'Uraian wajib diisi.';
        }
        if ($program === '') {
            $errors['program'] = 'Program wajib dipilih.';
        }

        $namaBank = '';
        $jenisDana = trim((string) ($data['jenis_dana'] ?? ''));
        $bidang = trim((string) ($data['bidang'] ?? ''));
        $asnaf = trim((string) ($data['asnaf'] ?? ''));
        $rincianDinas = null;
        $keterangan = trim((string) ($data['keterangan'] ?? ''));

        if ($isPindahBuku) {
            $namaBank = trim((string) ($data['nama_bank'] ?? ''));
            if ($namaBank === '') {
                $errors['nama_bank'] = 'Nama bank wajib dipilih untuk transaksi Pindah Buku.';
            }
            $akun = '';
            $jenisDana = '';
            $bidang = '';
            $asnaf = '';
            $pmOrang = 0;
            $pmLembaga = '0';
            $histori = 0;
            $rincianDinas = null;
        } else {
            if ($akun === '') {
                $errors['akun_keuangan'] = 'Akun keuangan wajib dipilih.';
            }
            if ($jenisDana === '') {
                $errors['jenis_dana'] = 'Jenis dana wajib dipilih.';
            }
            if ($bidang === '') {
                $errors['bidang'] = 'Bidang wajib dipilih.';
            }

            // Kondisi Infak wajib Asnaf
            $isInfak = in_array(mb_strtolower($jenisDana), ['infak terikat', 'infak/sedekah'], true)
                || stripos($akun, 'infak terikat') !== false
                || stripos($akun, 'infak tidak terikat') !== false;

            if ($isInfak) {
                if (! in_array($asnaf, BkuReferensi::ASNAF_LIST, true)) {
                    $errors['asnaf'] = 'Jenis Asnaf wajib dipilih untuk transaksi Infak.';
                }
            } else {
                $asnaf = '';
            }

            // Rincian Perjalanan Dinas
            if ($isDinas) {
                $rawDinas = $data['rincian_dinas'] ?? null;
                if (is_string($rawDinas)) {
                    $rawDinas = json_decode($rawDinas, true);
                }

                $items = is_array($rawDinas) ? ($rawDinas['items'] ?? $rawDinas) : [];
                $bersih = [];
                $totalDinas = 0;

                if (is_array($items)) {
                    foreach ($items as $item) {
                        $namaOrang = trim((string) ($item['nama'] ?? ''));
                        $jenisBiaya = ($item['jenis'] ?? '') === 'Akomodasi' ? 'Akomodasi' : 'Uang Saku';
                        $nom = (int) preg_replace('/[^0-9]/', '', (string) ($item['nominal'] ?? '0'));

                        if ($namaOrang === '' && $nom === 0) {
                            continue;
                        }
                        if ($namaOrang === '') {
                            $errors['rincian_dinas'] = 'Nama pada setiap baris rincian perjalanan dinas wajib diisi.';
                            break;
                        }
                        if ($nom <= 0) {
                            continue;
                        }
                        $bersih[] = [
                            'nama' => $namaOrang,
                            'jenis' => $jenisBiaya,
                            'nominal' => $nom,
                        ];
                        $totalDinas += $nom;
                    }
                }

                if ($totalDinas <= 0 || empty($bersih)) {
                    $errors['rincian_dinas'] = 'Minimal satu baris rincian perjalanan dinas dengan nominal lebih dari 0 wajib diisi.';
                } else {
                    $kredit = $totalDinas;
                    $rincianDinas = ['items' => $bersih];
                }
            }

            // Legacy Jenis Pendidikan ditempel ke keterangan bila ada
            $jenjang = trim((string) ($data['jenjang'] ?? ''));
            if (strtoupper($program) === 'PENDIDIKAN' && $jenjang !== '') {
                $keterangan = (string) preg_replace('/\s*\|\s*Jenis Pendidikan:.*$/i', '', $keterangan);
                $keterangan = trim($keterangan);
                $keterangan = $keterangan !== '' ? "{$keterangan} | Jenis Pendidikan: {$jenjang}" : "Jenis Pendidikan: {$jenjang}";
            }
        }

        if ($kredit <= 0) {
            $errors['kredit'] = 'Nominal kredit harus lebih dari 0.';
        }

        if (! empty($errors)) {
            throw ValidationException::withMessages($errors);
        }

        $atribut = [
            'tanggal' => $tanggal,
            'pemohon' => mb_substr($pemohon, 0, 150),
            'penerima' => mb_substr($penerima, 0, 150),
            'uraian' => $uraian,
            'kredit' => $kredit,
            'akun_keuangan' => mb_substr($akun, 0, 150),
            'jenis_dana' => mb_substr($jenisDana, 0, 50),
            'program' => mb_substr($program, 0, 100),
            'nama_bank' => mb_substr($namaBank, 0, 150),
            'asnaf' => mb_substr($asnaf, 0, 30),
            'rincian_dinas' => $rincianDinas,
            'bidang' => mb_substr($bidang, 0, 100),
            'pm_orang' => $pmOrang,
            'pm_lembaga' => mb_substr($pmLembaga, 0, 50),
            'histori_nominal' => $histori,
            'keterangan' => $keterangan !== '' ? $keterangan : null,
        ];

        return DB::transaction(function () use ($eksisting, $atribut, $data): BkuKredit {
            if ($eksisting) {
                $lama = $eksisting->only(['tanggal', 'pemohon', 'penerima', 'uraian', 'kredit', 'akun_keuangan', 'jenis_dana', 'program', 'nama_bank', 'asnaf']);
                $lama['tanggal'] = $eksisting->tanggal?->toDateString();

                // Sengaja tidak menimpa kolom verifikasi saat update (persis kredit.php)
                $eksisting->update($atribut);
                $this->catatAudit('ubah', BkuKredit::class, $eksisting->id, $lama, $atribut);

                return $eksisting->fresh();
            }

            $verifikasi = trim((string) ($data['verifikasi'] ?? ''));
            if ($verifikasi === '') {
                $verifikasi = 'Belum Diverifikasi';
            }

            $baru = BkuKredit::create($this->denganPembuat([
                ...$atribut,
                'verifikasi' => mb_substr($verifikasi, 0, 50),
            ]));
            $this->catatAudit('buat', BkuKredit::class, $baru->id, null, $atribut);

            return $baru;
        });
    }
}
