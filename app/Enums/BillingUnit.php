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

    /**
     * Label siklus tagihan yang mudah dibaca, contoh: "Bulanan", "Tiap 3 bulan".
     */
    public function cycleLabel(int $interval): string
    {
        if ($interval === 1) {
            return match ($this) {
                self::Week => 'Mingguan',
                self::Month => 'Bulanan',
                self::Year => 'Tahunan',
            };
        }

        return "Tiap {$interval} ".strtolower($this->getLabel());
    }
}
