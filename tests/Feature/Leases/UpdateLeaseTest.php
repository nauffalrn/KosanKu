<?php

namespace Tests\Feature\Leases;

use App\Actions\Invoices\GenerateNextInvoice;
use App\Actions\Invoices\VoidInvoice;
use App\Actions\Leases\UpdateLease;
use App\Exceptions\LeaseException;
use App\Models\Lease;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class UpdateLeaseTest extends TestCase
{
    use RefreshDatabase;

    public function test_everything_can_change_before_the_first_invoice(): void
    {
        $lease = app(UpdateLease::class)->handle(Lease::factory()->create(), [
            'start_date' => '2026-11-15',
            'billing_interval' => 3,
            'deposit_amount' => 750_000,
        ]);

        $this->assertSame('2026-11-15', $lease->fresh()->start_date->toDateString());
        $this->assertSame(3, $lease->fresh()->billing_interval);
        $this->assertSame(750_000, $lease->fresh()->deposit_amount);
    }

    #[TestWith(['start_date', '2020-01-15'])]
    #[TestWith(['billing_unit', 'year'])]
    #[TestWith(['billing_interval', 3])]
    #[TestWith(['deposit_amount', 750_000])]
    public function test_invoiced_terms_cannot_change(string $field, mixed $value): void
    {
        $lease = Lease::factory()->create();
        app(GenerateNextInvoice::class)->handle($lease);

        $this->expectException(LeaseException::class);

        app(UpdateLease::class)->handle($lease, [$field => $value]);
    }

    public function test_deposit_can_change_after_its_invoice_is_void(): void
    {
        $lease = Lease::factory()->create();
        app(VoidInvoice::class)->handle(app(GenerateNextInvoice::class)->handle($lease));

        app(UpdateLease::class)->handle($lease, ['deposit_amount' => 750_000]);

        $this->assertSame(750_000, $lease->fresh()->deposit_amount);
    }
}
