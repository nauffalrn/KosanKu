<?php

namespace App\Filament\Resources\Tickets\Schemas;

use App\Enums\TicketPriority;
use App\Filament\Support\PrivateUpload;
use App\Models\Room;
use App\Models\Ticket;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\ToggleButtons;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;

class TicketForm
{
    private const MAX_FILES = 5;

    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->columns(2)
            ->components([
                Select::make('room_id')
                    ->label('Room')
                    ->relationship('room', 'number')
                    ->required()
                    ->live()
                    // Penyewa aktif kamar itu diisi otomatis sebagai pelapor; admin tetap bisa mengubahnya.
                    ->afterStateUpdated(fn (?string $state, Set $set) => $set(
                        'tenant_id',
                        Room::query()->find($state)?->activeLease?->tenant_id,
                    )),
                Select::make('tenant_id')
                    ->label('Reported by')
                    ->relationship('tenant', 'full_name')
                    ->searchable()
                    ->preload()
                    ->helperText('Optional. Filled in from the room\'s current tenant.'),
                TextInput::make('title')
                    ->label('Title')
                    ->placeholder('Example: AC not cooling')
                    ->required()
                    ->maxLength(150)
                    ->columnSpanFull(),
                Textarea::make('description')
                    ->label('Details')
                    ->rows(4)
                    ->columnSpanFull(),
                PrivateUpload::make('attachments', Ticket::ATTACHMENT_DIRECTORY)
                    ->label('Photo evidence')
                    ->helperText(fn (): string => 'Up to '.self::MAX_FILES.' photos (JPG, PNG, WebP), each up to '.PrivateUpload::maxFileSizeLabel().'.')
                    ->multiple()
                    ->appendFiles()
                    ->maxFiles(self::MAX_FILES)
                    ->columnSpanFull(),
                ToggleButtons::make('priority')
                    ->label('Priority')
                    ->options(TicketPriority::class)
                    ->default(TicketPriority::Normal)
                    ->inline()
                    ->required(),
            ]);
    }
}
