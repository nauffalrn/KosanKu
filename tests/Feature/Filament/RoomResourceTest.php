<?php

namespace Tests\Feature\Filament;

use App\Enums\RoomStatus;
use App\Filament\Resources\Rooms\Pages\CreateRoom;
use App\Filament\Resources\Rooms\Pages\EditRoom;
use App\Filament\Resources\Rooms\Pages\ListRooms;
use App\Models\Room;
use App\Models\User;
use App\Support\PrivateFile;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class RoomResourceTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->actingAs(User::factory()->create());
    }

    public function test_list_page_shows_rooms(): void
    {
        $rooms = Room::factory()->count(3)->create();

        Livewire::test(ListRooms::class)
            ->assertOk()
            ->assertCanSeeTableRecords($rooms);
    }

    public function test_admin_can_create_a_room(): void
    {
        Livewire::test(CreateRoom::class)
            ->fillForm([
                'number' => 'A01',
                'monthly_price' => 1_500_000,
                'status' => RoomStatus::Available->value,
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $this->assertDatabaseHas(Room::class, [
            'number' => 'A01',
            'monthly_price' => 1_500_000,
            'status' => 'available',
        ]);
    }

    public function test_admin_can_add_photos_and_facilities(): void
    {
        Storage::fake(PrivateFile::DISK);
        $room = Room::factory()->create();

        Livewire::test(EditRoom::class, ['record' => $room->getRouteKey()])
            ->fillForm(['facilities' => ['AC', 'Desk'], 'photos' => [UploadedFile::fake()->image('room.jpg')]])
            ->call('save')
            ->assertHasNoFormErrors();

        $room->refresh();
        $this->assertSame(['AC', 'Desk'], $room->facilities);
        $this->assertCount(1, $room->photos);
        Storage::disk(PrivateFile::DISK)->assertExists($room->photos[0]);
    }

    public function test_photos_are_deleted_from_disk_with_the_room(): void
    {
        $disk = Storage::fake(PrivateFile::DISK);
        $disk->put('room-photos/a.jpg', 'a');
        $disk->put('room-photos/b.jpg', 'b');
        $room = Room::factory()->create(['photos' => ['room-photos/a.jpg', 'room-photos/b.jpg']]);

        $room->update(['photos' => ['room-photos/b.jpg']]);
        $disk->assertMissing('room-photos/a.jpg')->assertExists('room-photos/b.jpg');

        $room->delete();
        $disk->assertMissing('room-photos/b.jpg');
    }

    public function test_room_number_must_be_unique(): void
    {
        Room::factory()->create(['number' => 'A01']);

        Livewire::test(CreateRoom::class)
            ->fillForm(['number' => 'A01', 'monthly_price' => 1_000_000])
            ->call('create')
            ->assertHasFormErrors(['number' => 'unique']);
    }

    public function test_monthly_price_must_be_positive(): void
    {
        Livewire::test(CreateRoom::class)
            ->fillForm(['number' => 'A01', 'monthly_price' => 0])
            ->call('create')
            ->assertHasFormErrors(['monthly_price' => 'min']);
    }

    public function test_occupied_status_cannot_be_chosen_manually(): void
    {
        Livewire::test(CreateRoom::class)
            ->fillForm([
                'number' => 'A01',
                'monthly_price' => 1_000_000,
                'status' => RoomStatus::Occupied->value,
            ])
            ->call('create')
            ->assertHasFormErrors(['status' => 'in']);
    }

    public function test_status_field_is_hidden_for_occupied_room(): void
    {
        $room = Room::factory()->create(['status' => RoomStatus::Occupied]);

        Livewire::test(EditRoom::class, ['record' => $room->getRouteKey()])
            ->assertFormFieldHidden('status');
    }
}
