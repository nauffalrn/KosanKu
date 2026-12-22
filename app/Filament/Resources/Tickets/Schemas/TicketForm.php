<?php

namespace App\Filament\Resources\Tickets\Schemas;

use App\Enums\TicketPriority;
use App\Models\Room;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\ToggleButtons;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;

class TicketForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->columns(2)
            ->components([
                Select::make('room_id')
                    ->label('Kamar')
                    ->relationship('room', 'number')
                    ->required()
                    ->live()
                    // Penyewa aktif kamar itu diisi otomatis sebagai pelapor; admin tetap bisa mengubahnya.
                    ->afterStateUpdated(fn (?string $state, Set $set) => $set(
                        'tenant_id',
                        Room::query()->find($state)?->activeLease?->tenant_id,
                    )),
                Select::make('tenant_id')
                    ->label('Pelapor')
                    ->relationship('tenant', 'full_name')
                    ->searchable()
                    ->preload()
                    ->helperText('Opsional. Terisi otomatis dari penyewa aktif kamar.'),
                TextInput::make('title')
                    ->label('Judul')
                    ->placeholder('Contoh: AC tidak dingin')
                    ->required()
                    ->maxLength(150)
                    ->columnSpanFull(),
                Textarea::make('description')
                    ->label('Detail')
                    ->rows(4)
                    ->columnSpanFull(),
                ToggleButtons::make('priority')
                    ->label('Prioritas')
                    ->options(TicketPriority::class)
                    ->default(TicketPriority::Normal)
                    ->inline()
                    ->required(),
            ]);
    }
}
