<?php

namespace App\Services;

use chillerlan\QRCode\Common\EccLevel;
use chillerlan\QRCode\Common\Mode;
use chillerlan\QRCode\Common\Version;
use chillerlan\QRCode\QRCode;
use chillerlan\QRCode\QROptions;

class QrCodeSvg
{
    public static function svg(string $payload, int $ukuranPx = 180): string
    {
        $isiPayload = trim($payload) !== '' ? $payload : 'BAZNAS-CIANJUR';
        $ukuranPx = max(64, $ukuranPx);

        $opsi = new QROptions([
            'version' => Version::AUTO,
            'eccLevel' => EccLevel::M,
            'addQuietzone' => true,
            'quietzoneSize' => 2,
        ]);

        $qr = new QRCode($opsi);
        foreach (Mode::INTERFACES as $dataInterface) {
            if ($dataInterface::validateString($isiPayload)) {
                $qr->addSegment(new $dataInterface($isiPayload));
                break;
            }
        }

        $matrix = $qr->getQRMatrix();
        $jumlahModul = $matrix->getSize();
        $skala = max(4, (int) ceil($ukuranPx / $jumlahModul));
        $totalPx = $jumlahModul * $skala;

        $segmen = [];
        foreach ($matrix->getMatrix() as $y => $baris) {
            foreach ($baris as $x => $tipe) {
                if ($matrix->isDark($tipe)) {
                    $px = $x * $skala;
                    $py = $y * $skala;
                    $segmen[] = "M{$px} {$py} h{$skala} v{$skala} h-{$skala}Z";
                }
            }
        }

        $pathD = implode(' ', $segmen);

        return "<svg xmlns=\"http://www.w3.org/2000/svg\" width=\"{$totalPx}\" height=\"{$totalPx}\" viewBox=\"0 0 {$totalPx} {$totalPx}\" shape-rendering=\"crispEdges\"><rect x=\"0\" y=\"0\" width=\"{$totalPx}\" height=\"{$totalPx}\" fill=\"#ffffff\"/><path fill=\"#000000\" d=\"{$pathD}\"/></svg>";
    }

    public static function dataUri(string $payload, int $ukuranPx = 180): string
    {
        return 'data:image/svg+xml;base64,'.base64_encode(self::svg($payload, $ukuranPx));
    }
}
