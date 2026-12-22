<?php

namespace Tests\Unit;

use App\Enums\BillingUnit;
use App\Models\Room;
use PHPUnit\Framework\TestCase;

class RoomSuggestedPriceTest extends TestCase
{
    public function test_monthly_price_is_multiplied_by_interval(): void
    {
        $room = new Room(['monthly_price' => 1_500_000]);

        $this->assertSame(1_500_000, $room->suggestedPricePerPeriod(BillingUnit::Month, 1));
        $this->assertSame(4_500_000, $room->suggestedPricePerPeriod(BillingUnit::Month, 3));
    }

    public function test_weekly_and_yearly_have_no_suggestion(): void
    {
        $room = new Room(['monthly_price' => 1_500_000]);

        $this->assertNull($room->suggestedPricePerPeriod(BillingUnit::Week, 1));
        $this->assertNull($room->suggestedPricePerPeriod(BillingUnit::Year, 1));
    }
}
