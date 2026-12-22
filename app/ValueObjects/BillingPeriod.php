<?php

namespace App\ValueObjects;

use App\Enums\BillingUnit;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;

/**
 * Satu periode tagihan dengan rentang setengah terbuka [start, end):
 * end adalah tanggal awal periode berikutnya.
 */
final readonly class BillingPeriod
{
    public function __construct(
        public CarbonImmutable $start,
        public CarbonImmutable $end,
    ) {}

    /**
     * Hitung periode ke-$index (mulai dari 0) sebuah kontrak.
     *
     * Setiap periode dihitung dari tanggal mulai kontrak (anchor), bukan dari
     * periode sebelumnya. Contoh kontrak mulai 31 Jan: 31 Jan, 28 Feb, 31 Mar.
     * Jika dihitung berantai, hasilnya akan bergeser jadi 28 Mar dan seterusnya.
     */
    public static function nth(CarbonInterface $anchor, BillingUnit $unit, int $interval, int $index): self
    {
        $anchor = CarbonImmutable::instance($anchor)->startOfDay();

        return new self(
            self::shift($anchor, $unit, $index * $interval),
            self::shift($anchor, $unit, ($index + 1) * $interval),
        );
    }

    /**
     * Label untuk manusia memakai tanggal akhir inklusif,
     * contoh: "12 Des 2026 – 11 Jan 2027".
     */
    public function label(): string
    {
        return self::format($this->start).' – '.self::format($this->end->subDay());
    }

    private static function shift(CarbonImmutable $anchor, BillingUnit $unit, int $count): CarbonImmutable
    {
        // "NoOverflow": 31 Jan + 1 bulan = 28/29 Feb, bukan 3 Maret.
        return match ($unit) {
            BillingUnit::Week => $anchor->addWeeks($count),
            BillingUnit::Month => $anchor->addMonthsNoOverflow($count),
            BillingUnit::Year => $anchor->addYearsNoOverflow($count),
        };
    }

    private static function format(CarbonImmutable $date): string
    {
        return $date->locale('id')->translatedFormat('j M Y');
    }
}
