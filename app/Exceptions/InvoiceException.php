<?php

namespace App\Exceptions;

use App\Support\Money;
use DomainException;

/**
 * Pelanggaran aturan bisnis tagihan dan pembayaran. Pesannya aman ditampilkan ke admin.
 */
class InvoiceException extends DomainException
{
    public static function leaseNotActive(): self
    {
        return new self('Invoices can only be created for active leases.');
    }

    public static function leaseEndReached(): self
    {
        return new self('Every period up to the planned end date has already been invoiced.');
    }

    public static function notPayable(): self
    {
        return new self('This invoice is already paid or void.');
    }

    public static function amountExceedsOutstanding(int $outstanding): self
    {
        return new self('The payment exceeds the outstanding amount ('.Money::rupiah($outstanding).').');
    }

    public static function partialPaymentNotAllowed(int $outstanding): self
    {
        return new self('Partial payments are not allowed. Record the full amount of '.Money::rupiah($outstanding).', or change this in Settings.');
    }

    public static function hasPayments(): self
    {
        return new self('An invoice with payments cannot be voided.');
    }
}
