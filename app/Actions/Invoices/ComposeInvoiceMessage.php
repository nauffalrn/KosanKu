<?php

namespace App\Actions\Invoices;

use App\Models\Invoice;
use App\Models\Setting;
use App\Support\Money;

/**
 * Mengisi template pesan tagihan (diatur di Settings) dengan data satu tagihan.
 */
class ComposeInvoiceMessage
{
    public const PLACEHOLDERS = ['{tenant}', '{room}', '{period}', '{amount}', '{due_date}'];

    public function handle(Invoice $invoice): string
    {
        $lease = $invoice->lease;

        return strtr(Setting::current()->invoice_message, array_combine(self::PLACEHOLDERS, [
            $lease->tenant->full_name,
            $lease->room->number,
            $invoice->period()->label(),
            Money::rupiah($invoice->outstandingAmount()),
            $invoice->due_date->format('j F Y'),
        ]));
    }
}
