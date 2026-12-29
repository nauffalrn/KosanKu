<?php

namespace App\Filament\Resources\Tickets\Schemas;

use App\Models\Ticket;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\View;
use Filament\Schemas\Schema;

class TicketInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->columns(1)
            ->components([
                Section::make('Complaint')
                    ->columns(3)
                    ->schema([
                        TextEntry::make('room.number')->label('Room'),
                        TextEntry::make('tenant.full_name')->label('Reported by')->placeholder('-'),
                        TextEntry::make('created_at')->label('Reported')->dateTime(),
                        TextEntry::make('status')->label('Status')->badge(),
                        TextEntry::make('priority')->label('Priority')->badge(),
                        TextEntry::make('description')->label('Details')->placeholder('-')->columnSpanFull(),
                    ]),
                Section::make('Photo evidence')
                    ->visible(fn (Ticket $record): bool => filled($record->attachments))
                    ->schema([
                        View::make('filament.tickets.attachments')
                            ->viewData(fn (Ticket $record): array => ['urls' => $record->attachmentUrls()]),
                    ]),
                Section::make('Resolution')
                    ->columns(3)
                    ->visible(fn (Ticket $record): bool => filled($record->resolution))
                    ->schema([
                        TextEntry::make('resolved_at')->label('Resolved at')->dateTime()->placeholder('Reopened'),
                        TextEntry::make('resolution')->label('Notes')->columnSpan(2),
                    ]),
            ]);
    }
}
