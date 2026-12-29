<?php

namespace App\Actions\Invoices;

use App\Models\Invoice;
use App\Support\PdfDocument;
use Illuminate\Support\Str;

/**
 * Membuat surat tagihan (PDF). Diunduh admin, lalu dikirim sendiri ke penyewa.
 */
class RenderInvoicePdf
{
    public function handle(Invoice $invoice): string
    {
        $invoice->loadMissing(['items', 'payments', 'lease.room', 'lease.tenant']);

        return PdfDocument::render('pdf.invoice', ['invoice' => $invoice]);
    }

    public function filename(Invoice $invoice): string
    {
        $lease = $invoice->lease;

        return 'invoice-'.Str::slug("{$lease->room->number} {$lease->tenant->full_name} {$invoice->period_start->toDateString()}").'.pdf';
    }
}
