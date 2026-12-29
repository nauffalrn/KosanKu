<?php

namespace App\Actions\Invoices;

use App\Models\Invoice;
use Dompdf\Dompdf;
use Dompdf\Options;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;

/**
 * Membuat surat tagihan (PDF). Diunduh admin, lalu dikirim sendiri ke penyewa.
 */
class RenderInvoicePdf
{
    private const FONT = 'Plus Jakarta Sans';

    public function handle(Invoice $invoice): string
    {
        $invoice->loadMissing(['items', 'payments', 'lease.room', 'lease.tenant']);

        $pdf = $this->newDocument();
        $pdf->loadHtml(view('pdf.invoice', ['invoice' => $invoice, 'font' => self::FONT])->render());
        $pdf->render();

        return (string) $pdf->output();
    }

    public function filename(Invoice $invoice): string
    {
        $lease = $invoice->lease;

        return 'invoice-'.Str::slug("{$lease->room->number} {$lease->tenant->full_name} {$invoice->period_start->toDateString()}").'.pdf';
    }

    private function newDocument(): Dompdf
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
