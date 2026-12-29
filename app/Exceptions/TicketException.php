<?php

namespace App\Exceptions;

use App\Enums\TicketStatus;
use DomainException;

/**
 * Perpindahan status keluhan yang tidak valid. Pesannya aman ditampilkan ke admin.
 */
class TicketException extends DomainException
{
    public static function invalidTransition(TicketStatus $from, TicketStatus $to): self
    {
        return new self("A complaint with status \"{$from->getLabel()}\" cannot be changed to \"{$to->getLabel()}\".");
    }

    public static function costNotChargeable(): self
    {
        return new self('The cost can only be charged to a reporter who is renting this room.');
    }

    public static function costAlreadyPaid(): self
    {
        return new self('This cost is on an invoice that already has a payment.');
    }

    public static function reporterNotRecognised(): self
    {
        return new self('The room and phone number do not match. Use the number you gave to the owner.');
    }

    public static function resolutionRequired(): self
    {
        return new self('A resolution note is required.');
    }
}
