<?php

namespace App\Services;

class FiturService
{
    public static function aktif(string $kode): bool
    {
        return (bool) config("sisfozis.fitur.{$kode}", false);
    }

    public static function akuntansiAktif(): bool
    {
        return self::aktif('akuntansi_psak109');
    }

    public static function penyusutanAsetAktif(): bool
    {
        return self::aktif('penyusutan_aset');
    }

    /**
     * @return array{akuntansi_psak109: bool, penyusutan_aset: bool}
     */
    public static function semua(): array
    {
        return [
            'akuntansi_psak109' => self::akuntansiAktif(),
            'penyusutan_aset' => self::penyusutanAsetAktif(),
        ];
    }
}
