<?php

namespace Tests\Feature\Filament;

use App\Filament\Resources\Leases\LeaseResource;
use App\Filament\Resources\Rooms\Pages\CreateRoom;
use App\Filament\Resources\Tenants\Pages\CreateTenant;
use App\Models\Lease;
use App\Models\Room;
use App\Models\User;
use Filament\Facades\Filament;
use Filament\Livewire\Topbar;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class PanelTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->actingAs(User::factory()->create());
        // Topbar membaca menu dari panel aktif, yang di luar request HTTP belum terisi.
        Filament::setCurrentPanel('admin');
    }

    public function test_logout_asks_for_confirmation(): void
    {
        Livewire::test(Topbar::class)
            ->mountAction('logout')
            ->assertActionMounted('logout')
            ->assertMountedActionModalSee('Sign out?');

        $this->assertAuthenticated();
    }

    public function test_confirming_logs_the_admin_out(): void
    {
        Livewire::test(Topbar::class)
            ->callAction('logout')
            ->assertRedirect(Filament::getLoginUrl());

        $this->assertGuest();
    }

    public function test_panel_shows_the_brand_logo(): void
    {
        foreach (['logo.svg', 'logo-white.svg', 'icon.svg'] as $file) {
            $this->assertFileExists(public_path("images/{$file}"));
            $this->get(LeaseResource::getUrl('index'))->assertSee("images/{$file}");
        }
    }

    public function test_page_titles_do_not_repeat_the_operation(): void
    {
        $lease = Lease::factory()->create();

        foreach (['view', 'edit'] as $page) {
            $this->get(LeaseResource::getUrl($page, ['record' => $lease]))
                ->assertOk()
                ->assertDontSee('View Lease')
                ->assertDontSee('Edit Lease');
        }

        $this->get(LeaseResource::getUrl('create'))->assertOk()->assertDontSee('Create Lease');
    }

    public function test_rooms_and_tenants_have_no_create_another_button(): void
    {
        foreach ([CreateRoom::class, CreateTenant::class] as $page) {
            Livewire::test($page)->assertDontSee('create another');
        }
    }

    public function test_money_fields_accept_thousand_separators(): void
    {
        Livewire::test(CreateRoom::class)
            ->fillForm(['number' => 'A01'])
            ->set('data.monthly_price', '1.000.000')
            ->call('create')
            ->assertHasNoFormErrors();

        $this->assertSame(1_000_000, Room::query()->sole()->monthly_price);
    }
}
