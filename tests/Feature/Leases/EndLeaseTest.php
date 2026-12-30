<?php

namespace Tests\Feature\Leases;

use App\Actions\Invoices\GenerateNextInvoice;
use App\Actions\Invoices\RecordPayment;
use App\Actions\Leases\EndLease;
use App\Enums\LeaseStatus;
use App\Enums\PaymentMethod;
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
        $lease = $this->leaseWithPayment(1_500_000);

        app(EndLease::class)->handle($lease, 300_000);

        $lease->refresh();
        $this->assertSame(LeaseStatus::Ended, $lease->status);
        $this->assertNotNull($lease->ended_at);
        $this->assertSame(300_000, $lease->deposit_refunded_amount);
        $this->assertSame(RoomStatus::Available, $lease->room->status);
    }

    public function test_it_rejects_a_refund_larger_than_the_deposit(): void
    {
        $lease = $this->leaseWithPayment(1_500_000);

        $this->expectException(LeaseException::class);

        app(EndLease::class)->handle($lease, 500_001);
    }

    public function test_it_rejects_a_lease_that_already_ended(): void
    {
        $lease = Lease::factory()->ended()->create();

        $this->expectException(LeaseException::class);

        app(EndLease::class)->handle($lease, 0);
    }

    public function test_an_unpaid_deposit_cannot_be_refunded(): void
    {
        $lease = Lease::factory()->create(['deposit_amount' => 500_000]);
        app(GenerateNextInvoice::class)->handle($lease);

        $this->assertSame(0, $lease->refundableDeposit());
        $this->expectException(LeaseException::class);

        app(EndLease::class)->handle($lease, 1);
    }

    public function test_a_partial_payment_covers_the_rent_before_the_deposit(): void
    {
        $this->assertSame(0, $this->leaseWithPayment(900_000)->refundableDeposit());
        $this->assertSame(200_000, $this->leaseWithPayment(1_200_000)->refundableDeposit());
    }

    /** Kontrak yang tagihan pertamanya (sewa 1.000.000 + deposit 500.000) dibayar sebesar $paid. */
    private function leaseWithPayment(int $paid): Lease
    {
        $lease = Lease::factory()->create(['price_per_period' => 1_000_000, 'deposit_amount' => 500_000]);
        $invoice = app(GenerateNextInvoice::class)->handle($lease);
        app(RecordPayment::class)->handle($invoice, $paid, PaymentMethod::Cash, now());

        return $lease;
    }
}
