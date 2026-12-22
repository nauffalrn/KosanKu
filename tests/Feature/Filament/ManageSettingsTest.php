<?php

namespace Tests\Feature\Filament;

use App\Filament\Pages\ManageSettings;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class ManageSettingsTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_update_settings(): void
    {
        $this->actingAs(User::factory()->create());

        Livewire::test(ManageSettings::class)
            ->assertSchemaStateSet(['default_water_included' => true], 'form')
            ->fillForm([
                'allow_partial_payment' => false,
                'default_electricity_included' => true,
                'default_water_included' => false,
            ])
            ->call('save')
            ->assertHasNoFormErrors()
            ->assertNotified();

        $settings = Setting::current();
        $this->assertFalse($settings->allow_partial_payment);
        $this->assertTrue($settings->default_electricity_included);
        $this->assertFalse($settings->default_water_included);
    }

    public function test_guest_is_redirected_to_login(): void
    {
        $this->get('/admin/settings')->assertRedirect('/admin/login');
    }
}
