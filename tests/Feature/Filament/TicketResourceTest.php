<?php

namespace Tests\Feature\Filament;

use App\Enums\CostBearer;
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
use App\Support\PrivateFile;
use Filament\Actions\DeleteAction;
use Filament\Actions\Testing\TestAction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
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
            ->assertNotified('Complaint in progress')
            ->assertActionHidden('start')
            ->callAction('resolve', data: ['resolution' => 'Keran diganti'])
            ->assertHasNoActionErrors()
            ->assertNotified('Complaint resolved')
            ->assertActionVisible('reopen')
            ->assertActionHidden('edit');

        $this->assertSame('Keran diganti', $ticket->fresh()->resolution);

        Livewire::test(ViewTicket::class, ['record' => $ticket->getRouteKey()])
            ->callAction('reopen');

        $this->assertSame(TicketStatus::Open, $ticket->fresh()->status);
    }

    public function test_admin_records_and_removes_a_repair_cost(): void
    {
        $lease = Lease::factory()->create();
        $ticket = Ticket::factory()->create(['room_id' => $lease->room_id, 'tenant_id' => $lease->tenant_id]);

        Livewire::test(ViewTicket::class, ['record' => $ticket->getRouteKey()])
            ->callAction('resolve', data: ['resolution' => 'Remote diganti', 'cost' => '90.000', 'bearer' => CostBearer::Tenant->value])
            ->assertHasNoActionErrors()
            ->assertSee('Repair costs')
            ->assertSee('On the next invoice');

        $cost = $ticket->costs()->sole();
        $this->assertSame(90_000, $cost->amount);
        $this->assertSame($lease->id, $cost->lease_id);

        Livewire::test(ViewTicket::class, ['record' => $ticket->getRouteKey()])
            ->callAction(TestAction::make('removeCost')->arguments(['cost' => $cost->id])->schemaComponent('costs.0.actions', schema: 'infolist'))
            ->assertNotified('Cost removed');

        $this->assertModelMissing($cost);
    }

    public function test_admin_must_choose_who_pays_when_there_is_a_cost(): void
    {
        $lease = Lease::factory()->create();
        $ticket = Ticket::factory()->create(['room_id' => $lease->room_id, 'tenant_id' => $lease->tenant_id]);

        Livewire::test(ViewTicket::class, ['record' => $ticket->getRouteKey()])
            ->mountAction('resolve')
            ->assertFormFieldHidden('bearer')
            ->fillForm(['resolution' => 'Remote diganti', 'cost' => '90.000'])
            ->assertFormFieldVisible('bearer')
            ->callMountedAction()
            ->assertHasActionErrors(['bearer' => 'required'])
            ->fillForm(['bearer' => CostBearer::Owner->value])
            ->callMountedAction()
            ->assertHasNoActionErrors();

        $this->assertSame(CostBearer::Owner, $ticket->costs()->sole()->bearer());
    }

    public function test_vacant_room_cannot_charge_a_tenant(): void
    {
        $ticket = Ticket::factory()->create();

        Livewire::test(ViewTicket::class, ['record' => $ticket->getRouteKey()])
            ->mountAction('resolve')
            ->assertFormFieldHidden('bearer')
            ->fillForm(['resolution' => 'Dicat ulang', 'cost' => 50_000])
            ->callMountedAction()
            ->assertHasNoActionErrors();

        $this->assertNull($ticket->costs()->sole()->lease_id);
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

    public function test_admin_can_attach_photo_evidence(): void
    {
        Storage::fake(PrivateFile::DISK);

        Livewire::test(CreateTicket::class)
            ->fillForm([
                'room_id' => Room::factory()->create()->id,
                'title' => 'Keran bocor',
                'attachments' => [
                    UploadedFile::fake()->image('keran.jpg'),
                    UploadedFile::fake()->image('lantai.png'),
                ],
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $ticket = Ticket::query()->sole();
        $this->assertCount(2, $ticket->attachments);
        Storage::disk(PrivateFile::DISK)->assertExists($ticket->attachments);

        $this->get(TicketResource::getUrl('view', ['record' => $ticket]))
            ->assertOk()
            ->assertSee('Photo evidence 1')
            ->assertSee('Photo evidence 2');
    }

    public function test_evidence_must_be_a_photo(): void
    {
        Storage::fake(PrivateFile::DISK);
        $room = Room::factory()->create();

        foreach (['laporan.pdf' => 'application/pdf', 'keran.mp4' => 'video/mp4'] as $name => $mimeType) {
            Livewire::test(CreateTicket::class)
                ->fillForm([
                    'room_id' => $room->id,
                    'title' => 'Keran bocor',
                    'attachments' => [UploadedFile::fake()->create($name, 10, $mimeType)],
                ])
                ->call('create')
                ->assertHasFormErrors(['attachments']);
        }
    }

    public function test_removed_evidence_is_deleted_from_disk(): void
    {
        $disk = Storage::fake(PrivateFile::DISK);
        $disk->put('ticket-attachments/a.jpg', 'a');
        $disk->put('ticket-attachments/b.jpg', 'b');
        $ticket = Ticket::factory()->create(['attachments' => ['ticket-attachments/a.jpg', 'ticket-attachments/b.jpg']]);

        $ticket->update(['attachments' => ['ticket-attachments/b.jpg']]);

        $disk->assertMissing('ticket-attachments/a.jpg');
        $disk->assertExists('ticket-attachments/b.jpg');
    }

    public function test_evidence_is_private(): void
    {
        $disk = Storage::disk(PrivateFile::DISK);
        $path = Ticket::ATTACHMENT_DIRECTORY.'/test-'.Str::uuid().'.jpg';
        $disk->put($path, '0123456789');

        try {
            $url = Ticket::factory()->create(['attachments' => [$path]])->attachmentUrls()[0];

            $this->get(strtok($url, '?'))->assertForbidden();
            $this->get($url)->assertOk();
        } finally {
            $disk->delete($path);
        }
    }
}
