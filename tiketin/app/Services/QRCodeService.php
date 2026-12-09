<?php

namespace App\Services;

use chillerlan\QRCode\Common\EccLevel;
use chillerlan\QRCode\Output\QRGdImagePNG;
use chillerlan\QRCode\Output\QRMarkupSVG;
use chillerlan\QRCode\QRCode;
use chillerlan\QRCode\QROptions;

/**
 * Pembuatan QR Code e-ticket. QR hanya berisi qr_token acak, bukan nomor urut tiket (PRD 11.4).
 */
class QRCodeService
{
    public function svg(string $data, bool $faded = false): string
    {
        $options = new QROptions([
            'outputInterface'  => QRMarkupSVG::class,
            'outputBase64'     => false,
            'eccLevel'         => EccLevel::M,
            'addQuietzone'     => true,
            'quietzoneSize'    => 2,
            'svgAddXmlHeader'  => false,
            'drawLightModules' => false,
            'connectPaths'     => true,
            'cssClass'         => 'tk-qr-svg',
        ]);

        $svg  = (new QRCode($options))->render($data);
        $ink  = $faded ? '#CECECE' : '#172029';

        // Warna modul gelap sesuai token "ink" design system.
        return preg_replace('/<svg /', '<svg role="img" aria-label="QR Code tiket" style="--qr-ink:' . $ink . '" ', $svg, 1);
    }

    /** PNG base64 data URI — dipakai di PDF (Dompdf). */
    public function pngDataUri(string $data, int $scale = 8): string
    {
        $options = new QROptions([
            'outputInterface' => QRGdImagePNG::class,
            'outputBase64'    => true,
            'eccLevel'        => EccLevel::M,
            'scale'           => $scale,
            'addQuietzone'    => true,
            'quietzoneSize'   => 2,
        ]);

        return (new QRCode($options))->render($data);
    }
}
