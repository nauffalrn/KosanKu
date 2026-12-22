<?php

namespace Tests\Feature\Leases;

use App\Actions\Leases\CreateLease;
use App\Enums\BillingUnit;
use App\Enums\LeaseStatus;
use App\Enums\RoomStatus;
use App\Exceptions\LeaseException;
use App\Models\Room;
use App\Models\Tenant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class CreateLeaseTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_creates_an_active_lease_and_marks_the_room_occupied(): void
    {
        $room = Room::factory()->create();

        $lease = app(CreateLease::class)->handle($this->leaseData($room));

        $this->assertSame(LeaseStatus::Active, $lease->status);
        $this->assertSame(1_500_000, $lease->price_per_period);
        $this->assertSame(RoomStatus::Occupied, $room->fresh()->status);
    }

    #[DataProvider('unavailableStatuses')]
    public function test_it_rejects_a_room_that_is_not_available(RoomStatus $status): void
    {
        $room = Room::factory()->create(['status' => $status]);

        try {
            app(CreateLease::class)->handle($this->leaseData($room));
            $this->fail('LeaseException tidak dilempar.');
        } catch (LeaseException $exception) {
            $this->assertStringContainsString($room->number, $exception->getMessage());
        }

        $this->assertSame(0, $room->leases()->count());
        $this->assertSame($status, $room->fresh()->status);
    }

    /** @return array<string, array{RoomStatus}> */
    public static function unavailableStatuses(): array
    {
        return [
            'terisi' => [RoomStatus::Occupied],
            'perbaikan' => [RoomStatus::Maintenance],
        ];
    }

    /** @return array<string, mixed> */
    private function leaseData(Room $room): array
    {
        return [
            'room_id' => $room->id,
            'tenant_id' => Tenant::factory()->create()->id,
            'start_date' => '2026-12-12',
            'billing_unit' => BillingUnit::Month,
            'billing_interval' => 1,
            'price_per_period' => 1_500_000,
            'deposit_amount' => 500_000,
            'electricity_included' => false,
            'water_included' => true,
        ];
    }
}
