<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

enum BillingUnit: string implements HasLabel
{
    case Week = 'week';
    case Month = 'month';
    case Year = 'year';

    public function getLabel(): string
    {
        return match ($this) {
            self::Week => 'Minggu',
            self::Month => 'Bulan',
            self::Year => 'Tahun',
        };
    }
}
