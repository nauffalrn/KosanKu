<?php

namespace App\Filament\Support;

use Filament\Forms\Components\TextInput;
use Filament\Infolists\Components\TextEntry;
use Filament\Support\RawJs;
use Filament\Tables\Columns\TextColumn;

/**
 * Komponen Filament untuk nominal rupiah. Semua nominal disimpan sebagai
 * bilangan bulat rupiah, jadi format dan validasinya cukup ditulis di sini (DRY).
 */
final class Rupiah
{
    public static function column(string $name): TextColumn
    {
        return TextColumn::make($name)->money('IDR', locale: 'id', decimalPlaces: 0);
    }

    public static function entry(string $name): TextEntry
    {
        return TextEntry::make($name)->money('IDR', locale: 'id', decimalPlaces: 0);
    }

    public static function input(string $name): TextInput
    {
        return TextInput::make($name)
            ->integer()
            ->prefix('Rp')
            // Titik ribuan muncul saat mengetik, lalu dibuang lagi sebelum divalidasi dan disimpan.
            ->mask(RawJs::make("\$money(\$input, ',', '.', 0)"))
            ->stripCharacters('.');
    }
}
