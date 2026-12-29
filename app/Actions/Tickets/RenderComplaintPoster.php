<?php

namespace App\Actions\Tickets;

use App\Support\PdfDocument;
use chillerlan\QRCode\Common\EccLevel;
use chillerlan\QRCode\Output\QRGdImagePNG;
use chillerlan\QRCode\QRCode;
use chillerlan\QRCode\QROptions;

/**
 * Membuat poster A4 berisi QR ke halaman keluhan, untuk dicetak dan ditempel di area kos.
 */
class RenderComplaintPoster
{
    public function handle(): string
    {
        $url = route('complaints.create');

        return PdfDocument::render('pdf.complaint-poster', ['url' => $url, 'qrCode' => $this->qrCode($url)]);
    }

    /** @return string Gambar PNG dalam bentuk data URI. */
    private function qrCode(string $url): string
    {
        return (new QRCode(new QROptions([
            'outputInterface' => QRGdImagePNG::class,
            // Tetap terbaca walaupun sebagian poster kotor atau sobek.
            'eccLevel' => EccLevel::Q,
            'scale' => 20,
        ])))->render($url);
    }
}
