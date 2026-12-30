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

    public function test_admin_can_fill_the_public_page_details(): void
    {
        $this->actingAs(User::factory()->create());

        Livewire::test(ManageSettings::class)
            ->fillForm([
                'address' => 'Jl. Contoh No. 12',
                'facilities' => ['Wifi', 'Parking'],
                'house_rules' => [['rule' => 'No pets'], ['rule' => 'Guests leave by 10 PM']],
            ])
            ->call('save')
            ->assertHasNoFormErrors();

        $settings = Setting::current();
        $this->assertSame('Jl. Contoh No. 12', $settings->address);
        $this->assertSame(['Wifi', 'Parking'], $settings->facilities);
        $this->assertSame(['No pets', 'Guests leave by 10 PM'], $settings->house_rules);
    }

    public function test_admin_can_add_custom_fees(): void
    {
        $this->actingAs(User::factory()->create());

        Livewire::test(ManageSettings::class)
            ->fillForm(['extra_fees' => [
                ['name' => 'Sampah', 'monthly_amount' => 25_000],
                ['name' => 'Wifi', 'monthly_amount' => 50_000],
            ]])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertEquals([
            ['name' => 'Sampah', 'monthly_amount' => 25_000],
            ['name' => 'Wifi', 'monthly_amount' => 50_000],
        ], Setting::current()->extra_fees);
    }

    public function test_custom_fee_requires_a_name_and_amount(): void
    {
        $this->actingAs(User::factory()->create());

        Livewire::test(ManageSettings::class)
            ->fillForm(['extra_fees' => [['name' => '', 'monthly_amount' => null]]])
            ->call('save')
            ->assertHasFormErrors(['extra_fees.0.name' => 'required', 'extra_fees.0.monthly_amount' => 'required']);
    }

    public function test_guest_is_redirected_to_login(): void
    {
        $this->get('/admin/settings')->assertRedirect('/admin/login');
    }
}
