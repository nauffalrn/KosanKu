<?php

namespace Tests\Feature\Invoices;

use App\Actions\Invoices\GenerateNextInvoice;
use App\Actions\Invoices\VoidInvoice;
use App\Enums\BillingUnit;
use App\Enums\InvoiceItemKind;
use App\Enums\InvoiceStatus;
use App\Exceptions\InvoiceException;
use App\Models\Lease;
use App\Models\Setting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class GenerateNextInvoiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_first_invoice_contains_rent_and_deposit(): void
    {
        $lease = Lease::factory()->create([
            'start_date' => '2026-12-12',
            'price_per_period' => 1_500_000,
            'deposit_amount' => 500_000,
        ]);

        $invoice = app(GenerateNextInvoice::class)->handle($lease);

        $this->assertSame('2026-12-12', $invoice->period_start->toDateString());
        $this->assertSame('2027-01-12', $invoice->period_end->toDateString());
        $this->assertSame('2026-12-12', $invoice->due_date->toDateString());
        $this->assertSame(InvoiceStatus::Unpaid, $invoice->status);
        $this->assertSame(2_000_000, $invoice->totalAmount());
        $this->assertEqualsCanonicalizing(
            [InvoiceItemKind::Rent, InvoiceItemKind::Deposit],
            $invoice->items->pluck('kind')->all(),
        );
    }

    public function test_next_invoice_continues_the_period_without_deposit(): void
    {
        $lease = Lease::factory()->create(['start_date' => '2026-12-12', 'price_per_period' => 1_500_000]);
        $action = app(GenerateNextInvoice::class);

        $action->handle($lease);
        $second = $action->handle($lease);

        $this->assertSame('2027-01-12', $second->period_start->toDateString());
        $this->assertSame(1_500_000, $second->totalAmount());
        $this->assertCount(1, $second->items);
    }

    public function test_no_deposit_item_when_deposit_is_zero(): void
    {
        $lease = Lease::factory()->create(['deposit_amount' => 0]);

        $invoice = app(GenerateNextInvoice::class)->handle($lease);

        $this->assertCount(1, $invoice->items);
    }

    public function test_it_rejects_an_ended_lease(): void
    {
        $this->expectException(InvoiceException::class);

        app(GenerateNextInvoice::class)->handle(Lease::factory()->ended()->create());
    }

    public function test_it_stops_at_the_planned_end_date(): void
    {
        $lease = Lease::factory()->create(['start_date' => '2026-12-12', 'end_date' => '2027-02-12']);
        $action = app(GenerateNextInvoice::class);

        $action->handle($lease);
        $action->handle($lease);

        $this->assertNull($lease->nextBillingPeriod());
        $this->expectException(InvoiceException::class);

        $action->handle($lease);
    }

    public function test_custom_fees_are_added_and_scaled_to_the_billing_cycle(): void
    {
        Setting::current()->update(['extra_fees' => [['name' => 'Sampah', 'monthly_amount' => 26_000]]]);

        $cases = [
            [BillingUnit::Month, 1, 26_000],
            [BillingUnit::Month, 3, 78_000],
            [BillingUnit::Year, 1, 312_000],
            [BillingUnit::Week, 1, 6_000],
        ];

        foreach ($cases as [$unit, $interval, $expected]) {
            $lease = Lease::factory()->create(['billing_unit' => $unit, 'billing_interval' => $interval]);
            $fee = app(GenerateNextInvoice::class)->handle($lease)->items()->where('kind', InvoiceItemKind::Other)->sole();

            $this->assertSame('Sampah', $fee->description);
            $this->assertSame($expected, $fee->amount);
        }
    }

    public function test_changing_custom_fees_does_not_change_existing_invoices(): void
    {
        Setting::current()->update(['extra_fees' => [['name' => 'Sampah', 'monthly_amount' => 25_000]]]);
        $invoice = app(GenerateNextInvoice::class)->handle(Lease::factory()->create());
        $total = $invoice->totalAmount();

        Setting::current()->update(['extra_fees' => []]);

        $this->assertSame($total, $invoice->fresh()->totalAmount());
    }

    public function test_deposit_of_a_void_invoice_is_billed_again_once(): void
    {
        $lease = Lease::factory()->create(['deposit_amount' => 500_000]);
        $action = app(GenerateNextInvoice::class);
        app(VoidInvoice::class)->handle($action->handle($lease));

        $second = $action->handle($lease);
        $third = $action->handle($lease);

        $this->assertSame(500_000, $second->items()->where('kind', InvoiceItemKind::Deposit)->sole()->amount);
        $this->assertFalse($third->items()->where('kind', InvoiceItemKind::Deposit)->exists());
    }
}
