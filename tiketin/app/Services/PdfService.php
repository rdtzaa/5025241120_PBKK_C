<?php

namespace App\Services;

use Dompdf\Dompdf;
use Dompdf\Options;

/** Render HTML ke PDF dengan Dompdf (e-ticket, bukti transaksi, laporan). */
class PdfService
{
    public function render(string $html, string $paper = 'A4', string $orientation = 'portrait'): string
    {
        $options = new Options();
        $options->set('isRemoteEnabled', false);      // tidak memuat resource eksternal
        $options->set('isHtml5ParserEnabled', true);
        $options->set('defaultFont', 'DejaVu Sans');
        $options->set('tempDir', WRITEPATH . 'cache');
        $options->set('fontCache', WRITEPATH . 'cache');
        $options->setChroot([FCPATH, WRITEPATH]);

        $dompdf = new Dompdf($options);
        $dompdf->loadHtml($html, 'UTF-8');
        $dompdf->setPaper($paper, $orientation);
        $dompdf->render();

        return (string) $dompdf->output();
    }
}
