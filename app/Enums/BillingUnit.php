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
            self::Week => 'Week',
            self::Month => 'Month',
            self::Year => 'Year',
        };
    }

    /**
     * Panjang siklus dalam bulan, untuk mengubah biaya per bulan menjadi biaya per siklus.
     * Contoh: tiap 3 bulan = 3, tahunan = 12, mingguan = 12/52.
     */
    public function inMonths(int $interval): float
    {
        return $interval * match ($this) {
            self::Week => 12 / 52,
            self::Month => 1,
            self::Year => 12,
        };
    }

    /**
     * Label siklus tagihan yang mudah dibaca, contoh: "Bulanan", "Tiap 3 bulan".
     */
    public function cycleLabel(int $interval): string
    {
        if ($interval === 1) {
            return match ($this) {
                self::Week => 'Weekly',
                self::Month => 'Monthly',
                self::Year => 'Yearly',
            };
        }

        return "Every {$interval} ".strtolower($this->getLabel()).'s';
    }
}
