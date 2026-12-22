<?php

namespace App\Filament\Resources\Tickets\Schemas;

use App\Models\Ticket;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class TicketInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->columns(1)
            ->components([
                Section::make('Keluhan')
                    ->columns(3)
                    ->schema([
                        TextEntry::make('room.number')->label('Kamar'),
                        TextEntry::make('tenant.full_name')->label('Pelapor')->placeholder('-'),
                        TextEntry::make('created_at')->label('Dilaporkan')->dateTime(),
                        TextEntry::make('status')->label('Status')->badge(),
                        TextEntry::make('priority')->label('Prioritas')->badge(),
                        TextEntry::make('description')->label('Detail')->placeholder('-')->columnSpanFull(),
                    ]),
                Section::make('Penyelesaian')
                    ->columns(3)
                    ->visible(fn (Ticket $record): bool => filled($record->resolution))
                    ->schema([
                        TextEntry::make('resolved_at')->label('Selesai pada')->dateTime()->placeholder('Dibuka lagi'),
                        TextEntry::make('resolution')->label('Catatan')->columnSpan(2),
                    ]),
            ]);
    }
}
