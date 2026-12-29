<?php

namespace App\Actions\Invoices;

use App\Enums\InvoiceStatus;
use App\Enums\PaymentMethod;
use App\Exceptions\InvoiceException;
use App\Models\Invoice;
use App\Models\Payment;
use App\Models\Setting;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;

/**
 * Mencatat pembayaran tagihan dan memperbarui status tagihan
 * di dalam transaksi yang sama.
 */
class RecordPayment
{
    /**
     * @throws InvoiceException
     */
    public function handle(
        Invoice $invoice,
        int $amount,
        PaymentMethod $method,
        CarbonInterface $paidAt,
        ?string $notes = null,
        ?string $proofPath = null,
    ): Payment {
        return DB::transaction(function () use ($invoice, $amount, $method, $paidAt, $notes, $proofPath): Payment {
            // Kunci tagihan supaya dua pembayaran bersamaan tidak membuat total melebihi tagihan.
            $invoice = Invoice::query()->lockForUpdate()->findOrFail($invoice->getKey());

            if (! $invoice->isOutstanding()) {
                throw InvoiceException::notPayable();
            }

            $outstanding = $invoice->outstandingAmount();

            if ($amount > $outstanding) {
                throw InvoiceException::amountExceedsOutstanding($outstanding);
            }

            if ($amount < $outstanding && ! Setting::current()->allow_partial_payment) {
                throw InvoiceException::partialPaymentNotAllowed($outstanding);
            }

            $payment = $invoice->payments()->create([
                'amount' => $amount,
                'method' => $method,
                'paid_at' => $paidAt,
                'notes' => $notes,
                'proof_path' => $proofPath,
            ]);

            $invoice->update([
                'status' => $amount === $outstanding ? InvoiceStatus::Paid : InvoiceStatus::PartiallyPaid,
            ]);

            return $payment;
        });
    }
}
