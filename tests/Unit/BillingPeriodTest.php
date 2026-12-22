<?php

namespace Tests\Unit;

use App\Enums\BillingUnit;
use App\ValueObjects\BillingPeriod;
use Carbon\CarbonImmutable;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class BillingPeriodTest extends TestCase
{
    /**
     * @param  array{string, string}  $expected  [start, end] periode ke-$index
     */
    #[DataProvider('periods')]
    public function test_nth_period(string $anchor, BillingUnit $unit, int $interval, int $index, array $expected): void
    {
        $period = BillingPeriod::nth(CarbonImmutable::parse($anchor), $unit, $interval, $index);

        $this->assertSame($expected, [$period->start->toDateString(), $period->end->toDateString()]);
    }

    /** @return array<string, array{string, BillingUnit, int, int, array{string, string}}> */
    public static function periods(): array
    {
        return [
            'bulanan, periode pertama' => ['2026-12-12', BillingUnit::Month, 1, 0, ['2026-12-12', '2027-01-12']],
            'bulanan, periode kedua' => ['2026-12-12', BillingUnit::Month, 1, 1, ['2027-01-12', '2027-02-12']],
            'mulai tgl 31, Februari dipotong' => ['2027-01-31', BillingUnit::Month, 1, 1, ['2027-02-28', '2027-03-31']],
            'mulai tgl 31, Maret kembali ke 31' => ['2027-01-31', BillingUnit::Month, 1, 2, ['2027-03-31', '2027-04-30']],
            'tahun kabisat' => ['2028-01-31', BillingUnit::Month, 1, 1, ['2028-02-29', '2028-03-31']],
            'tiap 3 bulan' => ['2026-12-12', BillingUnit::Month, 3, 1, ['2027-03-12', '2027-06-12']],
            'mingguan' => ['2026-12-12', BillingUnit::Week, 1, 2, ['2026-12-26', '2027-01-02']],
            'tahunan dari 29 Feb' => ['2028-02-29', BillingUnit::Year, 1, 1, ['2029-02-28', '2030-02-28']],
        ];
    }

    public function test_label_uses_inclusive_end_date_in_indonesian(): void
    {
        $period = BillingPeriod::nth(CarbonImmutable::parse('2026-12-12'), BillingUnit::Month, 1, 0);

        $this->assertSame('12 Des 2026 – 11 Jan 2027', $period->label());
    }
}
