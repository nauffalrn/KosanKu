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
        return new self("Keluhan berstatus \"{$from->getLabel()}\" tidak bisa diubah menjadi \"{$to->getLabel()}\".");
    }

    public static function resolutionRequired(): self
    {
        return new self('Catatan penyelesaian wajib diisi.');
    }
}
