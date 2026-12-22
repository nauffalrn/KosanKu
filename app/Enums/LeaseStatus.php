<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

enum LeaseStatus: string implements HasColor, HasLabel
{
    case Active = 'active';
    case Ended = 'ended';

    public function getLabel(): string
    {
        return match ($this) {
            self::Active => 'Aktif',
            self::Ended => 'Selesai',
        };
    }

    public function getColor(): string
    {
        return match ($this) {
            self::Active => 'success',
            self::Ended => 'gray',
        };
    }
}
