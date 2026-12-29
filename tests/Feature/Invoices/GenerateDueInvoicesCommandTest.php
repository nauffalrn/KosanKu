<?php

namespace Tests\Feature\Invoices;

use App\Models\Lease;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class GenerateDueInvoicesCommandTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_catches_up_on_missed_periods_and_is_idempotent(): void
    {
        $this->travelTo('2027-03-01');
        // Periode mulai 12 Des, 12 Jan, 12 Feb sudah lewat; 12 Mar masih 11 hari lagi.
        $lease = Lease::factory()->create(['start_date' => '2026-12-12']);
        $ended = Lease::factory()->ended()->create(['start_date' => '2026-12-12']);

        $this->artisan('invoices:generate')->expectsOutput('3 invoices created.')->assertSuccessful();
        $this->artisan('invoices:generate')->expectsOutput('0 invoices created.')->assertSuccessful();

        $this->assertSame(3, $lease->invoices()->count());
        $this->assertSame(0, $ended->invoices()->count());
    }

    public function test_it_creates_invoices_starting_within_the_lead_time(): void
    {
        $this->travelTo('2027-03-05');
        $lease = Lease::factory()->create(['start_date' => '2027-03-12']);

        $this->artisan('invoices:generate', ['--days' => 7])->expectsOutput('1 invoices created.');

        $this->assertSame('2027-03-12', $lease->invoices()->sole()->period_start->toDateString());
    }
}
