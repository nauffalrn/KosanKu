<?php

namespace Tests\Feature\Filament;

use App\Enums\TicketPriority;
use App\Enums\TicketStatus;
use App\Filament\Resources\Rooms\Pages\EditRoom;
use App\Filament\Resources\Tickets\Pages\CreateTicket;
use App\Filament\Resources\Tickets\Pages\ListTickets;
use App\Filament\Resources\Tickets\Pages\ViewTicket;
use App\Filament\Resources\Tickets\TicketResource;
use App\Models\Lease;
use App\Models\Room;
use App\Models\Ticket;
use App\Models\User;
use Filament\Actions\DeleteAction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class TicketResourceTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->actingAs(User::factory()->create());
    }

    public function test_reporter_defaults_to_the_rooms_active_tenant(): void
    {
        $lease = Lease::factory()->create();

        Livewire::test(CreateTicket::class)
            ->fillForm(['room_id' => $lease->room_id])
            ->assertSchemaStateSet(['tenant_id' => $lease->tenant_id])
            ->fillForm(['title' => 'AC tidak dingin', 'priority' => TicketPriority::High->value])
            ->call('create')
            ->assertHasNoFormErrors();

        $ticket = Ticket::query()->sole();
        $this->assertSame($lease->tenant_id, $ticket->tenant_id);
        $this->assertSame(TicketPriority::High, $ticket->priority);
        $this->assertSame(TicketStatus::Open, $ticket->status);
    }

    public function test_ticket_for_an_empty_room_has_no_reporter(): void
    {
        $room = Room::factory()->create();

        Livewire::test(CreateTicket::class)
            ->fillForm(['room_id' => $room->id, 'title' => 'Cat dinding mengelupas'])
            ->assertSchemaStateSet(['tenant_id' => null])
            ->call('create')
            ->assertHasNoFormErrors();

        $this->assertNull(Ticket::query()->sole()->tenant_id);
    }

    public function test_active_tab_hides_resolved_tickets(): void
    {
        $open = Ticket::factory()->create();
        $resolved = Ticket::factory()->create();
        $resolved->resolve('Beres');

        Livewire::test(ListTickets::class)
            ->assertCanSeeTableRecords([$open])
            ->assertCanNotSeeTableRecords([$resolved]);
    }

    public function test_admin_can_start_resolve_and_reopen_a_ticket(): void
    {
        $ticket = Ticket::factory()->create();

        Livewire::test(ViewTicket::class, ['record' => $ticket->getRouteKey()])
            ->callAction('start')
            ->assertNotified('Keluhan sedang dikerjakan')
            ->assertActionHidden('start')
            ->callAction('resolve', data: ['resolution' => 'Keran diganti'])
            ->assertHasNoActionErrors()
            ->assertNotified('Keluhan selesai')
            ->assertActionVisible('reopen')
            ->assertActionHidden('edit');

        $this->assertSame('Keran diganti', $ticket->fresh()->resolution);

        Livewire::test(ViewTicket::class, ['record' => $ticket->getRouteKey()])
            ->callAction('reopen');

        $this->assertSame(TicketStatus::Open, $ticket->fresh()->status);
    }

    public function test_resolve_requires_a_resolution_note(): void
    {
        $ticket = Ticket::factory()->create();

        Livewire::test(ViewTicket::class, ['record' => $ticket->getRouteKey()])
            ->callAction('resolve', data: ['resolution' => ''])
            ->assertHasActionErrors(['resolution' => 'required']);

        $this->assertTrue($ticket->fresh()->isActive());
    }

    public function test_resolved_ticket_cannot_be_edited(): void
    {
        $ticket = Ticket::factory()->create();
        $ticket->resolve('Beres');

        $this->get(TicketResource::getUrl('edit', ['record' => $ticket]))->assertForbidden();
    }

    public function test_room_with_tickets_cannot_be_deleted(): void
    {
        $ticket = Ticket::factory()->create();

        Livewire::test(EditRoom::class, ['record' => $ticket->room->getRouteKey()])
            ->assertActionHidden(DeleteAction::class);
    }
}
