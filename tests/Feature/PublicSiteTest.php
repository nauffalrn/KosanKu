<?php

namespace Tests\Feature;

use App\Enums\RoomStatus;
use App\Models\Room;
use App\Models\Setting;
use Illuminate\Foundation\Testing\RefreshDatabase;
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
            ->assertSee('1 room ready to move into')
            ->assertSee('V01')
            ->assertSee('Rp 1.200.000')
            ->assertDontSee('O01')
            ->assertDontSee('M01');
    }

    public function test_page_explains_when_nothing_is_vacant(): void
    {
        $this->get('/')->assertOk()->assertSee('No vacant rooms right now');
    }

    public function test_whatsapp_button_follows_the_number_in_settings(): void
    {
        Room::factory()->create(['number' => 'V01']);

        $this->get('/')->assertDontSee('wa.me');

        Setting::current()->update(['whatsapp_number' => '081234567890']);

        $this->get('/')->assertSee('https://wa.me/6281234567890?text=Hi%2C%20is%20room%20V01%20still%20available%3F', escape: false);
    }
}
