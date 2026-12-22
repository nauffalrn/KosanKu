<?php

namespace Tests\Feature;

use App\Enums\BillingUnit;
use App\Enums\LeaseStatus;
use App\Models\Lease;
use App\Models\Room;
use App\Models\Setting;
use App\Models\Tenant;
use Illuminate\Database\QueryException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Aturan bisnis penting dijaga di database. Test ini memastikan aturan itu
 * tetap ada walaupun kode aplikasi lupa memvalidasinya.
 */
class DatabaseConstraintsTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_room_cannot_have_two_active_leases(): void
    {
        $room = Room::factory()->create();
        $this->createLease($room);

        $this->expectException(UniqueConstraintViolationException::class);

        $this->createLease($room);
    }

    public function test_a_room_can_have_a_new_lease_after_the_old_one_ended(): void
    {
        $room = Room::factory()->create();
        $this->createLease($room, ['status' => LeaseStatus::Ended, 'ended_at' => now()]);

        $this->createLease($room);

        $this->assertSame(2, $room->leases()->count());
    }

    public function test_deposit_refund_cannot_exceed_deposit(): void
    {
        $this->expectException(QueryException::class);
        $this->expectExceptionMessage('leases_refund_within_deposit');

        $this->createLease(Room::factory()->create(), [
            'deposit_amount' => 500_000,
            'deposit_refunded_amount' => 600_000,
        ]);
    }

    public function test_settings_table_only_allows_one_row(): void
    {
        $this->assertTrue(Setting::current()->default_water_included);

        $this->expectException(QueryException::class);

        Setting::query()->insert(['id' => 2]);
    }

    /**
     * @param  array<string, mixed>  $overrides
     */
    private function createLease(Room $room, array $overrides = []): Lease
    {
        return Lease::query()->create([
            'room_id' => $room->id,
            'tenant_id' => Tenant::factory()->create()->id,
            'start_date' => '2026-01-12',
            'billing_unit' => BillingUnit::Month,
            'billing_interval' => 1,
            'price_per_period' => 1_500_000,
            'electricity_included' => false,
            'water_included' => true,
            'status' => LeaseStatus::Active,
            ...$overrides,
        ]);
    }
}
