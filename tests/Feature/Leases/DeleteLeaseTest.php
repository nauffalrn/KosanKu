<?php

namespace Tests\Feature\Leases;

use App\Actions\Leases\DeleteLease;
use App\Enums\RoomStatus;
use App\Exceptions\LeaseException;
use App\Models\Invoice;
use App\Models\Lease;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DeleteLeaseTest extends TestCase
{
    use RefreshDatabase;

    public function test_deleting_an_active_lease_frees_the_room(): void
    {
        $lease = Lease::factory()->create();

        app(DeleteLease::class)->handle($lease);

        $this->assertModelMissing($lease);
        $this->assertSame(RoomStatus::Available, $lease->room->fresh()->status);
    }

    public function test_a_lease_with_invoices_cannot_be_deleted(): void
    {
        $lease = Lease::factory()->create();
        Invoice::query()->create([
            'lease_id' => $lease->id,
            'period_start' => '2026-12-01',
            'period_end' => '2027-01-01',
            'due_date' => '2026-12-01',
        ]);

        $this->expectException(LeaseException::class);

        app(DeleteLease::class)->handle($lease);
    }
}
