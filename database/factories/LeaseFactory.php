<?php

namespace Database\Factories;

use App\Enums\BillingUnit;
use App\Enums\LeaseStatus;
use App\Enums\RoomStatus;
use App\Models\Lease;
use App\Models\Room;
use App\Models\Tenant;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Factory ini menulis langsung ke database tanpa lewat action CreateLease,
 * jadi untuk kontrak aktif status kamarnya ikut di-set "Terisi" di sini.
 *
 * @extends Factory<Lease>
 */
class LeaseFactory extends Factory
{
    public function definition(): array
    {
        return [
            'room_id' => Room::factory()->state(['status' => RoomStatus::Occupied]),
            'tenant_id' => Tenant::factory(),
            'start_date' => today()->subMonths(2),
            'end_date' => null,
            'billing_unit' => BillingUnit::Month,
            'billing_interval' => 1,
            'price_per_period' => 1_500_000,
            'deposit_amount' => 500_000,
            'deposit_refunded_amount' => null,
            'electricity_included' => false,
            'water_included' => true,
            'status' => LeaseStatus::Active,
            'ended_at' => null,
        ];
    }

    public function ended(): static
    {
        return $this->state([
            'room_id' => Room::factory(),
            'status' => LeaseStatus::Ended,
            'ended_at' => now(),
            'deposit_refunded_amount' => 500_000,
        ]);
    }
}
