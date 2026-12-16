<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class KategoriDokumen extends Model
{
    public const KELOMPOK_RENSTRA = 'renstra';

    public const KELOMPOK_RKAT = 'rkat';

    public const KELOMPOK_LAPORAN_KINERJA = 'laporan_kinerja';

    public const KELOMPOK_LAPORAN_KEUANGAN = 'laporan_keuangan';

    public const KELOMPOK_REGULASI = 'regulasi';

    protected $table = 'kategori_dokumen';

    protected $fillable = [
        'kode',
        'nama',
        'kelompok',
        'urutan',
        'aktif',
    ];

    protected function casts(): array
    {
        return [
            'urutan' => 'integer',
            'aktif' => 'boolean',
        ];
    }

    /**
     * @return list<array{kode: string, slug: string, nama: string, pakai_chip: bool, deskripsi: string}>
     */
    public static function definisiKelompok(): array
    {
        return [
            [
                'kode' => self::KELOMPOK_RENSTRA,
                'slug' => 'renstra',
                'nama' => 'RENSTRA',
                'pakai_chip' => false,
                'deskripsi' => 'Rencana Strategis (RENSTRA) BAZNAS Kabupaten Cianjur yang telah disahkan.',
            ],
            [
                'kode' => self::KELOMPOK_RKAT,
                'slug' => 'rkat',
                'nama' => 'RKAT',
                'pakai_chip' => false,
                'deskripsi' => 'Rencana Kerja dan Anggaran Tahunan (RKAT) resmi per tahun anggaran.',
            ],
            [
                'kode' => self::KELOMPOK_LAPORAN_KINERJA,
                'slug' => 'laporan-kinerja',
                'nama' => 'Laporan Kinerja',
                'pakai_chip' => false,
                'deskripsi' => 'Laporan kinerja tahunan dan lima tahunan pengelolaan ZIS.',
            ],
            [
                'kode' => self::KELOMPOK_LAPORAN_KEUANGAN,
                'slug' => 'laporan-keuangan',
                'nama' => 'Laporan Keuangan',
                'pakai_chip' => false,
                'deskripsi' => 'Laporan keuangan resmi (audited dan unaudited) sesuai PSAK 109/409.',
            ],
            [
                'kode' => self::KELOMPOK_REGULASI,
                'slug' => 'regulasi',
                'nama' => 'Regulasi',
                'pakai_chip' => true,
                'deskripsi' => 'SOP, peraturan, juklak & juknis, SK / keputusan, dan pedoman operasional resmi.',
            ],
        ];
    }

    /**
     * @return array{kode: string, slug: string, nama: string, pakai_chip: bool, deskripsi: string}|null
     */
    public static function dariSlug(string $slug): ?array
    {
        $kunci = strtolower(trim($slug));
        foreach (self::definisiKelompok() as $item) {
            if ($item['slug'] === $kunci || $item['kode'] === $kunci) {
                return $item;
            }
        }

        return null;
    }

    /**
     * @return list<string>
     */
    public static function kodeKelompokValid(): array
    {
        return array_column(self::definisiKelompok(), 'kode');
    }

    /**
     * @return list<string>
     */
    public static function slugKelompokValid(): array
    {
        return array_column(self::definisiKelompok(), 'slug');
    }

    public function dokumenArsip(): HasMany
    {
        return $this->hasMany(DokumenArsip::class, 'kategori_dokumen_id');
    }
}
