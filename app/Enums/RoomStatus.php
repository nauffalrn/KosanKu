<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

enum RoomStatus: string implements HasColor, HasLabel
{
    case Available = 'available';
    case Occupied = 'occupied';
    case Maintenance = 'maintenance';

    public function getLabel(): string
    {
        return match ($this) {
            self::Available => 'Kosong',
            self::Occupied => 'Terisi',
            self::Maintenance => 'Perbaikan',
        };
    }

    public function getColor(): string
    {
        return match ($this) {
            self::Available => 'success',
            self::Occupied => 'info',
            self::Maintenance => 'warning',
        };
    }

    /**
     * Status "Terisi" hanya diatur oleh kontrak sewa, bukan diubah manual oleh admin.
     *
     * @return list<self>
     */
    public static function manuallySettable(): array
    {
        return [self::Available, self::Maintenance];
    }
}
