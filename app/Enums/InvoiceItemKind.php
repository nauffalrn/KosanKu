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
    case Repair = 'repair';
    case Other = 'other';

    public function getLabel(): string
    {
        return match ($this) {
            self::Rent => 'Rent',
            self::Deposit => 'Deposit',
            self::Electricity => 'Electricity',
            self::Water => 'Water',
            self::Penalty => 'Penalty',
            self::Repair => 'Repair',
            self::Other => 'Other',
        };
    }
}
