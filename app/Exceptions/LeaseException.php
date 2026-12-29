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

    public static function refundExceedsDeposit(int $deposit): self
    {
        return new self('The refund cannot exceed the original deposit ('.Money::rupiah($deposit).').');
    }

    public static function hasInvoices(): self
    {
        return new self('A lease with invoices cannot be deleted. End the lease instead.');
    }
}
