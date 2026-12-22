<?php

namespace Tests\Feature\Leases;

use App\Actions\Leases\EndLease;
use App\Enums\LeaseStatus;
use App\Enums\RoomStatus;
use App\Exceptions\LeaseException;
use App\Models\Lease;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EndLeaseTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_ends_the_lease_records_the_refund_and_frees_the_room(): void
    {
        $lease = Lease::factory()->create(['deposit_amount' => 500_000]);

        app(EndLease::class)->handle($lease, 300_000);

        $lease->refresh();
        $this->assertSame(LeaseStatus::Ended, $lease->status);
        $this->assertNotNull($lease->ended_at);
        $this->assertSame(300_000, $lease->deposit_refunded_amount);
        $this->assertSame(RoomStatus::Available, $lease->room->status);
    }

    public function test_it_rejects_a_refund_larger_than_the_deposit(): void
    {
        $lease = Lease::factory()->create(['deposit_amount' => 500_000]);

        $this->expectException(LeaseException::class);

        app(EndLease::class)->handle($lease, 500_001);
    }

    public function test_it_rejects_a_lease_that_already_ended(): void
    {
        $lease = Lease::factory()->ended()->create();

        $this->expectException(LeaseException::class);

        app(EndLease::class)->handle($lease, 0);
    }
}
