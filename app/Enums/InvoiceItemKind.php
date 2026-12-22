<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

enum InvoiceItemKind: string implements HasLabel
{
    case Rent = 'rent';
    case Deposit = 'deposit';
    case Electricity = 'electricity';
    case Water = 'water';
    case Penalty = 'penalty';
    case Other = 'other';

    public function getLabel(): string
    {
        return match ($this) {
            self::Rent => 'Sewa',
            self::Deposit => 'Deposit',
            self::Electricity => 'Listrik',
            self::Water => 'Air',
            self::Penalty => 'Denda',
            self::Other => 'Lain-lain',
        };
    }
}
