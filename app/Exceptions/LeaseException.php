<?php

namespace App\Exceptions;

use App\Models\Room;
use App\Support\Money;
use DomainException;

/**
 * Pelanggaran aturan bisnis kontrak sewa. Pesannya aman ditampilkan ke admin.
 */
class LeaseException extends DomainException
{
    public static function roomNotAvailable(Room $room): self
    {
        return new self("Room {$room->number} is not available for rent.");
    }

    public static function alreadyEnded(): self
    {
        return new self('This lease has already ended.');
    }

    public static function refundExceedsPaidDeposit(int $refundable): self
    {
        return new self('The refund cannot exceed the deposit the tenant has paid ('.Money::rupiah($refundable).').');
    }

    public static function billingCycleLocked(): self
    {
        return new self('The start date and billing cycle cannot change once a lease has invoices. End the lease and create a new one.');
    }

    public static function depositLocked(): self
    {
        return new self('The deposit is already on an invoice. Void that invoice first to change it.');
    }

    public static function hasInvoices(): self
    {
        return new self('A lease with invoices cannot be deleted. End the lease instead.');
    }
}
