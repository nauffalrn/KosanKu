<?php

namespace Tests\Feature\Tickets;

use App\Actions\Invoices\GenerateNextInvoice;
use App\Actions\Invoices\RecordPayment;
use App\Actions\Invoices\VoidInvoice;
use App\Actions\Tickets\RemoveTicketCost;
use App\Actions\Tickets\ResolveTicket;
use App\Enums\CostBearer;
use App\Enums\InvoiceItemKind;
use App\Enums\PaymentMethod;
use App\Exceptions\TicketException;
use App\Filament\Resources\Invoices\Pages\EditInvoice;
use App\Models\Invoice;
use App\Models\Lease;
use App\Models\Ticket;
use App\Models\TicketCost;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class RepairCostTest extends TestCase
{
    use RefreshDatabase;

    private Lease $lease;

    private Ticket $ticket;

    protected function setUp(): void
    {
        parent::setUp();

        $this->lease = Lease::factory()->create(['deposit_amount' => 0, 'price_per_period' => 1_000_000]);
        $this->ticket = Ticket::factory()->create([
            'room_id' => $this->lease->room_id,
            'tenant_id' => $this->lease->tenant_id,
            'title' => 'Remote AC rusak',
        ]);
    }

    public function test_resolving_without_a_cost_records_nothing(): void
    {
        $this->resolve(0, CostBearer::Tenant);

        $this->assertFalse($this->ticket->fresh()->isActive());
        $this->assertSame(0, TicketCost::query()->count());
    }

    public function test_owner_cost_never_reaches_the_tenants_invoice(): void
    {
        $invoice = $this->nextInvoice();

        $this->resolve(90_000, CostBearer::Owner);

        $this->assertSame(CostBearer::Owner, TicketCost::query()->sole()->bearer());
        $this->assertSame(1_000_000, $invoice->totalAmount());
        $this->assertSame(1_000_000, $this->nextInvoice()->totalAmount());
    }

    public function test_tenant_cost_is_added_to_the_unpaid_invoice(): void
    {
        $invoice = $this->nextInvoice();

        $this->resolve(90_000, CostBearer::Tenant);

        $this->assertSame(1_090_000, $invoice->totalAmount());
        $item = $invoice->items()->where('kind', InvoiceItemKind::Repair)->sole();
        $this->assertSame('Repair: Remote AC rusak', $item->description);
        // Tidak ditagihkan dua kali.
        $this->assertSame(1_000_000, $this->nextInvoice()->totalAmount());
    }

    public function test_tenant_cost_waits_for_the_next_invoice_when_nothing_is_unpaid(): void
    {
        $paid = $this->nextInvoice();
        app(RecordPayment::class)->handle($paid, 1_000_000, PaymentMethod::Cash, now());

        $this->resolve(90_000, CostBearer::Tenant);

        $this->assertSame(1_000_000, $paid->totalAmount());
        $this->assertSame(90_000, $this->lease->unbilledRepairCost());
        $this->assertSame(1_090_000, $this->nextInvoice()->totalAmount());
        $this->assertSame(0, $this->lease->unbilledRepairCost());
    }

    public function test_cost_on_a_voided_invoice_is_billed_again(): void
    {
        $invoice = $this->nextInvoice();
        $this->resolve(90_000, CostBearer::Tenant);

        app(VoidInvoice::class)->handle($invoice);

        $this->assertSame(1_090_000, $this->nextInvoice()->totalAmount());
    }

    public function test_reopened_complaint_can_cost_money_again(): void
    {
        $this->resolve(50_000, CostBearer::Owner);
        $this->ticket->refresh()->reopen();
        $this->resolve(70_000, CostBearer::Owner);

        $this->assertSame(120_000, (int) $this->ticket->costs()->sum('amount'));
    }

    public function test_cost_cannot_be_charged_when_the_reporter_no_longer_rents_the_room(): void
    {
        $this->ticket->update(['tenant_id' => null]);

        try {
            $this->resolve(90_000, CostBearer::Tenant);
            $this->fail('Biaya seharusnya ditolak.');
        } catch (TicketException) {
            // Semua batal: keluhan tetap terbuka dan tidak ada biaya.
            $this->assertTrue($this->ticket->fresh()->isActive());
            $this->assertSame(0, TicketCost::query()->count());
        }
    }

    public function test_wrong_cost_can_be_removed_until_the_invoice_is_paid(): void
    {
        $invoice = $this->nextInvoice();
        $this->resolve(900_000, CostBearer::Tenant);

        app(RemoveTicketCost::class)->handle(TicketCost::query()->sole());
        $this->assertSame(1_000_000, $invoice->totalAmount());
        $this->assertSame(0, TicketCost::query()->count());

        $this->ticket->refresh()->reopen();
        $this->resolve(90_000, CostBearer::Tenant);
        app(RecordPayment::class)->handle($invoice, 1_090_000, PaymentMethod::Cash, now());

        $this->expectException(TicketException::class);
        app(RemoveTicketCost::class)->handle(TicketCost::query()->sole());
    }

    private function resolve(int $cost, CostBearer $bearer): void
    {
        app(ResolveTicket::class)->handle($this->ticket, 'Diganti', $cost, $bearer);
    }

    private function nextInvoice(): Invoice
    {
        return app(GenerateNextInvoice::class)->handle($this->lease);
    }

    public function test_editing_the_invoice_items_keeps_the_repair_cost(): void
    {
        $invoice = $this->nextInvoice();
        $this->resolve(90_000, CostBearer::Tenant);
        $this->actingAs(User::factory()->create());

        $page = Livewire::test(EditInvoice::class, ['record' => $invoice->id])->assertSee('Repair: Remote AC rusak');
        $this->assertCount(1, $page->get('data.items'));
        $page->call('save')->assertHasNoFormErrors();

        $this->assertSame(1_090_000, $invoice->totalAmount());
    }
}
