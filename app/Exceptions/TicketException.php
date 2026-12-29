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

    public static function resolutionRequired(): self
    {
        return new self('A resolution note is required.');
    }
}
