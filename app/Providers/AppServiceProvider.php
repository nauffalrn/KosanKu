<?php

namespace App\Providers;

use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\DateTimePicker;
use Filament\Schemas\Schema;
use Filament\Support\Assets\Css;
use Filament\Support\Assets\Font;
use Filament\Support\Assets\Js;
use Filament\Support\Facades\FilamentAsset;
use Filament\Support\Facades\FilamentView;
use Filament\Tables\Table;
use Filament\Tables\View\TablesRenderHook;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Livewire\Livewire;

class AppServiceProvider extends ServiceProvider
{
    private const DATE_FORMAT = 'j M Y';

    private const DATE_TIME_FORMAT = 'j M Y H:i';

    public function boot(): void
    {
        $this->configureFilamentDateFormats();
        $this->configureFilamentTables();
        $this->limitComplaints();
    }

    /**
     * Form keluhan terbuka tanpa login. Batas ini mencegah spam dan tebak-tebakan nomor HP,
     * tetapi cukup longgar untuk beberapa penghuni di wifi yang sama.
     */
    private function limitComplaints(): void
    {
        $response = fn (Request $request): RedirectResponse => redirect()->route('complaints.create')
            ->withInput($request->except('photos'))
            ->withErrors(['phone' => 'Too many attempts. Please try again later.']);

        RateLimiter::for('complaints', fn (Request $request): array => [
            Limit::perMinute(5)->by("minute:{$request->ip()}")->response($response),
            Limit::perHour(30)->by("hour:{$request->ip()}")->response($response),
        ]);
    }

    /**
     * Semua tabel: selalu 10 baris per halaman, dan tab, filter aktif, serta
     * pencarian ada di satu baris toolbar.
     */
    private function configureFilamentTables(): void
    {
        Table::configureUsing(fn (Table $table) => $table
            ->paginated([10])
            // Abaikan pilihan lama (misalnya 25) yang masih tersimpan di session.
            ->enforcePaginationPageOptions());

        FilamentView::registerRenderHook(
            TablesRenderHook::TOOLBAR_START,
            fn (): View => view('filament.tables.toolbar-filters', ['livewire' => Livewire::current()]),
        );

        // Filter aktif sudah ditampilkan di toolbar, jadi baris bawaannya dikosongkan.
        FilamentView::registerRenderHook(
            TablesRenderHook::FILTER_INDICATORS,
            fn (): string => '<!-- lihat filament.tables.toolbar-filters -->',
        );

        FilamentAsset::register([
            Css::make('kosanku', resource_path('css/filament.css')),
            // Hanya dipakai halaman publik, jadi tidak dimuat di dalam panel.
            Css::make('site', resource_path('css/site.css'))->loadedOnRequest(),
            Js::make('site', resource_path('js/site.js'))->loadedOnRequest(),
            Font::make('plus-jakarta-sans', resource_path('fonts')),
        ]);
    }

    /**
     * Satu format tanggal ("22 Dec 2026") untuk semua tabel dan
     * halaman detail, supaya tidak perlu ditulis ulang di tiap kolom.
     */
    private function configureFilamentDateFormats(): void
    {
        Table::configureUsing(fn (Table $table) => $table
            ->defaultDateDisplayFormat(self::DATE_FORMAT)
            ->defaultDateTimeDisplayFormat(self::DATE_TIME_FORMAT));

        Schema::configureUsing(fn (Schema $schema) => $schema
            ->defaultDateDisplayFormat(self::DATE_FORMAT)
            ->defaultDateTimeDisplayFormat(self::DATE_TIME_FORMAT));

        // Date picker bawaan browser mengikuti bahasa browser (bisa mm/dd/yyyy).
        // Picker Filament menampilkan format yang sama untuk semua admin.
        // Konfigurasi induk (DateTimePicker) dijalankan dulu, lalu DatePicker menimpanya.
        DateTimePicker::configureUsing(fn (DateTimePicker $picker) => $picker
            ->native(false)
            ->displayFormat(self::DATE_TIME_FORMAT));

        DatePicker::configureUsing(fn (DatePicker $picker) => $picker
            ->native(false)
            ->displayFormat(self::DATE_FORMAT));
    }
}
