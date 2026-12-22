<?php

namespace App\Filament\Resources\Rooms\Schemas;

use App\Enums\RoomStatus;
use App\Models\Room;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class RoomForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('number')
                    ->label('Nomor kamar')
                    ->required()
                    ->maxLength(20)
                    ->unique(ignoreRecord: true),
                TextInput::make('monthly_price')
                    ->label('Harga per bulan')
                    ->required()
                    ->integer()
                    ->minValue(1)
                    ->prefix('Rp'),
                Select::make('status')
                    ->label('Status')
                    ->options(self::manualStatusOptions())
                    ->default(RoomStatus::Available->value)
                    ->required()
                    // Kamar terisi statusnya dikelola kontrak sewa, jadi tidak bisa diubah manual.
                    ->hidden(fn (?Room $record): bool => $record?->status === RoomStatus::Occupied),
            ]);
    }

    /**
     * @return array<string, string>
     */
    private static function manualStatusOptions(): array
    {
        return collect(RoomStatus::manuallySettable())
            ->mapWithKeys(fn (RoomStatus $status): array => [$status->value => $status->getLabel()])
            ->all();
    }
}
