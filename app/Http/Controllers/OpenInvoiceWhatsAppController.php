<?php

namespace App\Http\Controllers;

use App\Actions\Invoices\ComposeInvoiceMessage;
use App\Models\Invoice;
use Illuminate\Http\RedirectResponse;

/**
 * Membuka chat WhatsApp penyewa dengan pesan tagihan yang sudah terisi.
 * Pesannya baru terkirim setelah admin menekan kirim di WhatsApp.
 */
class OpenInvoiceWhatsAppController
{
    public function __invoke(Invoice $invoice, ComposeInvoiceMessage $composeMessage): RedirectResponse
    {
        abort_unless($invoice->isOutstanding(), 404);

        $number = $invoice->lease->tenant->whatsAppNumber();

        return redirect()->away("https://wa.me/{$number}?text=".rawurlencode($composeMessage->handle($invoice)));
    }
}
