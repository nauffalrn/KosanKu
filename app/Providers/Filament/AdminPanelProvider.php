<?php

namespace App\Providers\Filament;

use App\Http\Controllers\OpenInvoiceWhatsAppController;
use Filament\Actions\Action;
use Filament\Auth\Http\Controllers\LogoutController;
use Filament\Auth\MultiFactor\App\AppAuthentication;
use Filament\Facades\Filament;
use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Pages\Dashboard;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Support\Colors\Color;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\Support\Facades\Route;
use Illuminate\View\Middleware\ShareErrorsFromSession;
use Livewire\Component;

class AdminPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->default()
            ->id('admin')
            ->path('admin')
            ->login()
            // Halaman profil: ganti password dan atur verifikasi dua langkah.
            ->profile()
            // Wajib di production, karena password yang bocor membuka semua data penyewa.
            ->multiFactorAuthentication(
                [AppAuthentication::make()->recoverable()],
                isRequired: fn (): bool => app()->isProduction(),
            )
            ->brandName(config('app.name'))
            ->brandLogo(fn (): string => asset('images/logo.svg'))
            ->darkModeBrandLogo(fn (): string => asset('images/logo-white.svg'))
            ->brandLogoHeight('1.75rem')
            ->favicon(fn (): string => asset('images/icon.svg'))
            ->globalSearch(false)
            ->sidebarWidth('14rem')
            ->userMenuItems([
                // Bawaan Filament langsung logout saat diklik; di sini minta konfirmasi dulu.
                'logout' => fn (Action $action): Action => $action
                    ->url(null)
                    ->postToUrl(false)
                    ->requiresConfirmation()
                    ->modalHeading('Sign out?')
                    ->modalDescription('You need to sign in again to manage your boarding house.')
                    ->modalSubmitActionLabel('Sign out')
                    ->color('danger')
                    ->action(function (Component $livewire): void {
                        app(LogoutController::class)();

                        $livewire->redirect(Filament::getLoginUrl());
                    }),
            ])
            ->colors([
                'primary' => Color::Teal,
            ])
            ->discoverResources(in: app_path('Filament/Resources'), for: 'App\Filament\Resources')
            ->discoverPages(in: app_path('Filament/Pages'), for: 'App\Filament\Pages')
            ->pages([
                Dashboard::class,
            ])
            ->discoverWidgets(in: app_path('Filament/Widgets'), for: 'App\Filament\Widgets')
            // Widget dasbor ditemukan otomatis dari app/Filament/Widgets.
            ->widgets([])
            ->middleware([
                DisableBladeIconComponents::class,
                EncryptCookies::class,
                AddQueuedCookiesToResponse::class,
                StartSession::class,
                ShareErrorsFromSession::class,
                PreventRequestForgery::class,
                AuthenticateSession::class,
                SubstituteBindings::class,
                DispatchServingFilamentEvent::class,
            ])
            ->authenticatedRoutes(fn () => Route::get('/invoices/{invoice}/whatsapp', OpenInvoiceWhatsAppController::class)
                ->name('invoices.whatsapp'))
            ->authMiddleware([
                Authenticate::class,
            ]);
    }
}
