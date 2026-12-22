<?php

namespace App\Providers;

use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\DateTimePicker;
use Filament\Schemas\Schema;
use Filament\Tables\Table;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    private const DATE_FORMAT = 'j M Y';

    private const DATE_TIME_FORMAT = 'j M Y H:i';

    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        $this->configureFilamentDateFormats();
    }

    /**
     * Format tanggal ala Indonesia ("22 Des 2026") untuk semua tabel dan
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
