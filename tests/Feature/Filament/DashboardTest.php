<?php

namespace Tests\Feature\Filament;

use App\Actions\Invoices\GenerateNextInvoice;
use App\Actions\Invoices\RecordPayment;
use App\Actions\Tickets\ResolveTicket;
use App\Enums\CostBearer;
use App\Enums\PaymentMethod;
use App\Enums\RoomStatus;
use App\Filament\Widgets\KosOverview;
use App\Filament\Widgets\MonthlyIncomeChart;
use App\Filament\Widgets\UpcomingInvoices;
use App\Models\Invoice;
use App\Models\Lease;
use App\Models\Room;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo('2027-03-15 10:00');
        $this->actingAs(User::factory()->create());
    }

    public function test_dashboard_page_loads(): void
    {
        $this->get('/admin')->assertOk();
    }

    public function test_balance_of_subtracts_payments_from_items(): void
    {
        $invoice = $this->invoiceFor('2027-03-01', rent: 1_500_000);
        $this->invoiceFor('2027-03-10', rent: 1_000_000);
        app(RecordPayment::class)->handle($invoice, 600_000, PaymentMethod::Cash, now());

        $this->assertSame(1_900_000, Invoice::balanceOf(Invoice::query()->outstanding()));
    }

    public function test_overview_shows_occupancy_outstanding_and_income(): void
    {
        Room::factory()->create(['status' => RoomStatus::Available]);
        Room::factory()->create(['status' => RoomStatus::Maintenance]);
        $overdue = $this->invoiceFor('2027-03-01', rent: 1_500_000);
        $this->invoiceFor('2027-03-20', rent: 1_000_000);
        app(RecordPayment::class)->handle($overdue, 500_000, PaymentMethod::Cash, now());

        Livewire::test(KosOverview::class)
            ->assertSee('2 / 4')
            ->assertSee('1 vacant, 1 maintenance')
            ->assertSee('Rp 2.000.000')   // belum lunas: 1.000.000 + 1.000.000
            ->assertSee('Rp 1.000.000')   // lewat jatuh tempo
            ->assertSee('Rp 500.000')     // pemasukan bulan ini
            ->assertSee('1 to collect');
    }

    public function test_repair_costs_reduce_net_income(): void
    {
        $invoice = $this->invoiceFor('2027-03-01', rent: 1_500_000);
        app(RecordPayment::class)->handle($invoice, 1_500_000, PaymentMethod::Cash, now());
        $ticket = Ticket::factory()->create();
        app(ResolveTicket::class)->handle($ticket, 'Diganti', 275_000);

        Livewire::test(KosOverview::class)
            ->assertSee('Rp 1.500.000')
            ->assertSee('Rp 275.000')
            ->assertSee('Rp 1.225.000');

        $data = (new \ReflectionMethod(MonthlyIncomeChart::class, 'getData'))
            ->invoke(Livewire::test(MonthlyIncomeChart::class)->instance());

        $this->assertSame('Repair expenses', $data['datasets'][1]['label']);
        $this->assertSame([0, 0, 0, 0, 0, 275_000], $data['datasets'][1]['data']);
    }

    public function test_repair_charged_to_the_tenant_comes_back_as_income(): void
    {
        $invoice = $this->invoiceFor('2027-03-01', rent: 1_500_000);
        $ticket = Ticket::factory()->create(['room_id' => $invoice->lease->room_id, 'tenant_id' => $invoice->lease->tenant_id]);
        app(ResolveTicket::class)->handle($ticket, 'Diganti', 100_000, CostBearer::Tenant);
        app(RecordPayment::class)->handle($invoice, 1_600_000, PaymentMethod::Cash, now());

        // Pemasukan 1.600.000 - pengeluaran 100.000: pemilik tidak untung dan tidak rugi dari perbaikan.
        Livewire::test(KosOverview::class)
            ->assertSee('Rp 1.600.000')
            ->assertSee('Rp 100.000')
            ->assertSee('Rp 1.500.000');
    }

    public function test_upcoming_invoices_lists_overdue_and_soon_due_only(): void
    {
        $overdue = $this->invoiceFor('2027-03-01');
        $soon = $this->invoiceFor('2027-03-20');
        $later = $this->invoiceFor('2027-04-10');

        Livewire::test(UpcomingInvoices::class)
            ->assertCanSeeTableRecords([$overdue, $soon])
            ->assertCanNotSeeTableRecords([$later]);
    }

    public function test_income_chart_groups_payments_by_month(): void
    {
        $invoice = $this->invoiceFor('2027-01-01', rent: 3_000_000);
        app(RecordPayment::class)->handle($invoice, 1_000_000, PaymentMethod::Cash, now()->subMonths(2));
        app(RecordPayment::class)->handle($invoice, 2_000_000, PaymentMethod::Cash, now());

        // getData() protected; dipanggil lewat reflection supaya kode produksi tidak
        // perlu dibuka hanya demi test.
        $data = (new \ReflectionMethod(MonthlyIncomeChart::class, 'getData'))
            ->invoke(Livewire::test(MonthlyIncomeChart::class)->assertOk()->instance());

        $this->assertSame(['Oct 2026', 'Nov 2026', 'Dec 2026', 'Jan 2027', 'Feb 2027', 'Mar 2027'], $data['labels']);
        $this->assertSame([0, 0, 0, 1_000_000, 0, 2_000_000], $data['datasets'][0]['data']);
    }

    private function invoiceFor(string $startDate, int $rent = 1_000_000): Invoice
    {
        $lease = Lease::factory()->create([
            'start_date' => $startDate,
            'price_per_period' => $rent,
            'deposit_amount' => 0,
        ]);

        return app(GenerateNextInvoice::class)->handle($lease);
    }

    public function test_income_chart_can_show_a_full_year(): void
    {
        $invoice = $this->invoiceFor('2026-12-01', rent: 3_000_000);
        app(RecordPayment::class)->handle($invoice, 1_000_000, PaymentMethod::Cash, now()->setDate(2026, 12, 31));
        app(RecordPayment::class)->handle($invoice, 2_000_000, PaymentMethod::Cash, now());

        $chart = Livewire::test(MonthlyIncomeChart::class)->assertSee('Last 6 months')->set('filter', '2026')->instance();
        $data = (new \ReflectionMethod(MonthlyIncomeChart::class, 'getData'))->invoke($chart);

        $this->assertCount(12, $data['labels']);
        $this->assertSame('Jan 2026', $data['labels'][0]);
        $this->assertSame([...array_fill(0, 11, 0), 1_000_000], $data['datasets'][0]['data']);
    }
}
