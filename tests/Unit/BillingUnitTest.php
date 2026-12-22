<?php

namespace Tests\Unit;

use App\Enums\BillingUnit;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class BillingUnitTest extends TestCase
{
    #[DataProvider('cycleLabels')]
    public function test_cycle_label(BillingUnit $unit, int $interval, string $expected): void
    {
        $this->assertSame($expected, $unit->cycleLabel($interval));
    }

    /** @return array<string, array{BillingUnit, int, string}> */
    public static function cycleLabels(): array
    {
        return [
            'mingguan' => [BillingUnit::Week, 1, 'Mingguan'],
            'bulanan' => [BillingUnit::Month, 1, 'Bulanan'],
            'tahunan' => [BillingUnit::Year, 1, 'Tahunan'],
            'tiap 3 bulan' => [BillingUnit::Month, 3, 'Tiap 3 bulan'],
            'tiap 2 minggu' => [BillingUnit::Week, 2, 'Tiap 2 minggu'],
        ];
    }
}
