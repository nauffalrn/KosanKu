<?php

namespace App\Support;

use Dompdf\Dompdf;
use Dompdf\Options;
use Illuminate\Support\Facades\File;

/**
 * Mengubah view Blade menjadi PDF A4 dengan huruf Biliku.
 */
final class PdfDocument
{
    private const FONT = 'Plus Jakarta Sans';

    /** @param  array<string, mixed>  $data */
    public static function render(string $view, array $data): string
    {
        $pdf = self::newDocument();
        $pdf->loadHtml(view($view, [...$data, 'font' => self::FONT])->render());
        $pdf->render();

        return (string) $pdf->output();
    }

    private static function newDocument(): Dompdf
    {
        // Dompdf menyimpan ukuran huruf hasil olahan di sini supaya PDF berikutnya lebih cepat.
        $fontCache = storage_path('framework/cache/pdf-fonts');
        File::ensureDirectoryExists($fontCache);

        // Hanya folder font yang boleh dibaca; tidak ada yang dimuat dari internet.
        $pdf = new Dompdf(new Options([
            'isRemoteEnabled' => false,
            'chroot' => resource_path('fonts'),
            'fontDir' => $fontCache,
            'fontCache' => $fontCache,
        ]));
        $pdf->setPaper('A4');

        foreach (['normal' => 'Regular', 'bold' => 'Bold'] as $weight => $file) {
            $pdf->getFontMetrics()->registerFont(
                ['family' => self::FONT, 'style' => 'normal', 'weight' => $weight],
                resource_path("fonts/PlusJakartaSans-{$file}.ttf"),
            );
        }

        return $pdf;
    }
}
