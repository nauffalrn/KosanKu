<?php

namespace Tests\Feature;

use App\Enums\TicketStatus;
use App\Exceptions\TicketException;
use App\Models\Ticket;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class TicketTest extends TestCase
{
    use RefreshDatabase;

    public function test_full_lifecycle(): void
    {
        $ticket = Ticket::factory()->create();
        $this->assertSame(TicketStatus::Open, $ticket->status);

        $ticket->start();
        $this->assertSame(TicketStatus::InProgress, $ticket->fresh()->status);

        $ticket->resolve('Freon diisi ulang');
        $ticket->refresh();
        $this->assertSame(TicketStatus::Resolved, $ticket->status);
        $this->assertSame('Freon diisi ulang', $ticket->resolution);
        $this->assertNotNull($ticket->resolved_at);

        $ticket->reopen();
        $ticket->refresh();
        $this->assertSame(TicketStatus::Open, $ticket->status);
        $this->assertNull($ticket->resolved_at);
        $this->assertSame('Freon diisi ulang', $ticket->resolution);
    }

    public function test_open_ticket_can_be_resolved_directly(): void
    {
        $ticket = Ticket::factory()->create();

        $ticket->resolve('Lampu diganti');

        $this->assertSame(TicketStatus::Resolved, $ticket->fresh()->status);
    }

    public function test_resolution_is_required(): void
    {
        $this->expectException(TicketException::class);

        Ticket::factory()->create()->resolve('   ');
    }

    public function test_resolved_ticket_cannot_be_started(): void
    {
        $ticket = Ticket::factory()->create();
        $ticket->resolve('Resolved');

        $this->expectException(TicketException::class);

        $ticket->start();
    }

    public function test_open_ticket_cannot_be_reopened(): void
    {
        $this->expectException(TicketException::class);

        Ticket::factory()->create()->reopen();
    }

    public function test_status_is_not_mass_assignable(): void
    {
        $ticket = Ticket::factory()->create();

        $ticket->update(['status' => TicketStatus::Resolved->value]);

        $this->assertSame(TicketStatus::Open, $ticket->fresh()->status);
    }

    public function test_database_requires_resolved_at_for_resolved_tickets(): void
    {
        $ticket = Ticket::factory()->create();

        $this->expectException(QueryException::class);
        $this->expectExceptionMessage('tickets_resolved_has_timestamp');

        DB::table('tickets')->where('id', $ticket->id)->update(['status' => 'resolved']);
    }
}
