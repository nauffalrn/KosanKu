<?php

namespace Tests\Feature\Filament;

use App\Models\User;
use Filament\Auth\MultiFactor\App\AppAuthentication;
use Filament\Auth\Pages\Login;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use Tests\TestCase;

class TwoFactorTest extends TestCase
{
    use RefreshDatabase;

    public function test_password_alone_is_not_enough_once_two_factor_is_on(): void
    {
        $user = User::factory()->create();
        $secret = app(AppAuthentication::class)->generateSecret();
        $user->saveAppAuthenticationSecret($secret);

        $this->assertNotSame($secret, DB::table('users')->value('app_authentication_secret'));

        Livewire::test(Login::class)
            ->fillForm(['email' => $user->email, 'password' => 'password'])
            ->call('authenticate');

        $this->assertGuest();
    }

    public function test_two_factor_is_required_only_in_production(): void
    {
        $panel = Filament::getPanel('admin');

        $this->assertFalse($panel->isMultiFactorAuthenticationRequired());

        $this->app['env'] = 'production';

        $this->assertTrue($panel->isMultiFactorAuthenticationRequired());
    }

    public function test_admin_can_open_the_profile_page_to_set_it_up(): void
    {
        $this->actingAs(User::factory()->create())->get(Filament::getPanel('admin')->getProfileUrl())
            ->assertOk()
            ->assertSee('Authenticator app');
    }
}
