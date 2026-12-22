<?php

namespace App\Actions\Invoices;

use App\Enums\InvoiceStatus;
use App\Exceptions\InvoiceException;
use App\Models\Invoice;
use Illuminate\Support\Facades\DB;

/**
 * Membatalkan tagihan yang tidak berlaku, misalnya karena penyewa pindah lebih awal.
 * Tagihan tidak dihapus supaya urutan periode dan jejak audit tetap utuh.
 */
class VoidInvoice
{
    /**
     * @throws InvoiceException
     */
    public function handle(Invoice $invoice): Invoice
    {
        return DB::transaction(function () use ($invoice): Invoice {
            $invoice = Invoice::query()->lockForUpdate()->findOrFail($invoice->getKey());

            if ($invoice->status !== InvoiceStatus::Unpaid) {
                throw $invoice->status === InvoiceStatus::Void
                    ? InvoiceException::notPayable()
                    : InvoiceException::hasPayments();
            }

            $invoice->update(['status' => InvoiceStatus::Void]);

            return $invoice;
        });
    }
}
