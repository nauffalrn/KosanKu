<?php

namespace Tests\Feature;

use App\Enums\RoomStatus;
use App\Models\Room;
use App\Models\Setting;
use App\Support\PrivateFile;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PublicSiteTest extends TestCase
{
    use RefreshDatabase;

    public function test_only_vacant_rooms_are_listed(): void
    {
        Room::factory()->create(['number' => 'V01', 'monthly_price' => 1_200_000]);
        Room::factory()->create(['number' => 'O01', 'status' => RoomStatus::Occupied]);
        Room::factory()->create(['number' => 'M01', 'status' => RoomStatus::Maintenance]);

        $this->get('/')
            ->assertOk()
            ->assertSee('1 room available')
            ->assertSee('V01')
            ->assertSee('Rp 1.200.000')
            ->assertDontSee('O01')
            ->assertDontSee('M01');
    }

    public function test_page_explains_when_nothing_is_vacant(): void
    {
        $this->get('/')->assertOk()->assertSee('No rooms available');
    }

    public function test_whatsapp_button_follows_the_number_in_settings(): void
    {
        Room::factory()->create(['number' => 'V01']);

        $this->get('/')->assertDontSee('wa.me');

        Setting::current()->update(['whatsapp_number' => '081234567890']);

        $this->get('/')->assertSee('https://wa.me/6281234567890?text=Hi%2C%20is%20room%20V01%20still%20available%3F', escape: false);
    }

    public function test_owner_number_is_written_on_the_page(): void
    {
        Setting::current()->update(['whatsapp_number' => '+6281234567890']);

        $this->get('/')->assertSee('0812-3456-7890')->assertSee('tel:+6281234567890', escape: false);
    }

    public function test_every_photo_is_reachable(): void
    {
        $photos = array_map(fn (int $number): string => "room-photos/{$number}.jpg", range(1, 6));
        $room = Room::factory()->create(['photos' => $photos]);

        $this->get('/')->assertSeeInOrder($room->photoUrls())->assertSee('See all 6');
    }

    public function test_page_shows_room_and_house_details(): void
    {
        $room = Room::factory()->create(['facilities' => ['Water heater'], 'photos' => ['room-photos/cover.jpg']]);
        Setting::current()->update([
            'address' => 'Jl. Contoh No. 12',
            'facilities' => ['Shared kitchen'],
            'house_rules' => ['No pets'],
        ]);

        $this->get('/')
            ->assertSee('Water heater')
            ->assertSee("/rooms/{$room->id}/photos/cover.jpg")
            ->assertSee('Jl. Contoh No. 12')
            ->assertSee('https://maps.google.com/maps?q=Jl.%20Contoh%20No.%2012', escape: false)
            ->assertSee('Shared kitchen')
            ->assertSee('No pets');
    }

    public function test_empty_house_details_are_hidden(): void
    {
        Room::factory()->create();

        $this->get('/')
            ->assertSee('No photos yet')
            ->assertDontSee('Google Maps')
            ->assertDontSee('Shared facilities')
            ->assertDontSee('House rules');
    }

    public function test_room_photo_is_public_only_while_the_room_is_vacant(): void
    {
        Storage::fake(PrivateFile::DISK)->put('room-photos/cover.jpg', 'photo');
        $room = Room::factory()->create(['photos' => ['room-photos/cover.jpg']]);

        $this->get($room->photoUrls()[0])->assertOk()->assertStreamedContent('photo');

        $room->update(['status' => RoomStatus::Occupied]);

        $this->get($room->photoUrls()[0])->assertNotFound();
    }

    public function test_page_loads_small_versions_of_the_photos(): void
    {
        $disk = Storage::fake(PrivateFile::DISK);
        $disk->putFileAs('room-photos', UploadedFile::fake()->image('cover.jpg', 1600, 1200), 'cover.jpg');
        $room = Room::factory()->create(['photos' => ['room-photos/cover.jpg']]);

        $this->get('/')->assertSee($room->photoUrls()[0].'?thumb=1');
        $this->get($room->photoUrls()[0].'?thumb=1')->assertOk()->assertHeader('Content-Type', 'image/webp');

        $this->assertSame([800, 600], array_slice(getimagesize($disk->path('room-photos/thumbs/cover.jpg.webp')), 0, 2));

        $room->update(['photos' => []]);
        $this->assertSame([], $disk->allFiles());
    }

    public function test_photo_that_cannot_be_shrunk_is_served_as_is(): void
    {
        Storage::fake(PrivateFile::DISK)->put('room-photos/cover.jpg', 'not an image');
        $room = Room::factory()->create(['photos' => ['room-photos/cover.jpg']]);

        $this->get($room->photoUrls()[0].'?thumb=1')->assertOk()->assertStreamedContent('not an image');
    }

    public function test_photos_do_not_start_a_session(): void
    {
        Storage::fake(PrivateFile::DISK)->put('room-photos/cover.jpg', 'photo');
        $room = Room::factory()->create(['photos' => ['room-photos/cover.jpg']]);

        $this->assertSame([], $this->get($room->photoUrls()[0])->headers->getCookies());
    }

    public function test_photo_url_cannot_open_other_private_files(): void
    {
        Storage::fake(PrivateFile::DISK)->put('payment-proofs/secret.jpg', 'secret');
        $room = Room::factory()->create(['photos' => ['room-photos/cover.jpg']]);

        $this->get("/rooms/{$room->id}/photos/secret.jpg")->assertNotFound();
        $this->get("/rooms/{$room->id}/photos/..%2Fpayment-proofs%2Fsecret.jpg")->assertNotFound();
    }

    public function test_page_does_not_link_to_the_admin_panel(): void
    {
        $this->get('/')->assertOk()->assertDontSee('/admin');
    }
}
