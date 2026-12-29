<?php

namespace App\Filament\Resources\Tickets\Schemas;

use App\Enums\CostBearer;
use App\Filament\Resources\Invoices\InvoiceResource;
use App\Filament\Resources\Tickets\Actions\RemoveCostAction;
use App\Filament\Support\Rupiah;
use App\Models\Ticket;
use App\Models\TicketCost;
use Filament\Infolists\Components\RepeatableEntry;
use Filament\Infolists\Components\RepeatableEntry\TableColumn;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Actions;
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
                self::costs(),
            ]);
    }

    private static function costs(): Section
    {
        return Section::make('Repair costs')
            ->visible(fn (Ticket $record): bool => $record->costs()->exists())
            ->schema([
                RepeatableEntry::make('costs')
                    ->hiddenLabel()
                    ->table([
                        TableColumn::make('Date'),
                        TableColumn::make('Amount'),
                        TableColumn::make('Paid by'),
                        TableColumn::make('Invoice'),
                        TableColumn::make('')->hiddenHeaderLabel(),
                    ])
                    ->schema([
                        TextEntry::make('created_at')->date(),
                        Rupiah::entry('amount'),
                        TextEntry::make('bearer')->state(fn (TicketCost $record): CostBearer => $record->bearer()),
                        TextEntry::make('invoice')
                            ->state(fn (TicketCost $record): ?string => $record->invoice?->period()->label()
                                ?? ($record->bearer() === CostBearer::Tenant ? 'On the next invoice' : null))
                            ->url(fn (TicketCost $record): ?string => $record->invoice_id
                                ? InvoiceResource::getUrl('view', ['record' => $record->invoice_id])
                                : null)
                            ->placeholder('-'),
                        // Baris dikenali dari urutannya, yang bisa bergeser jika admin lain menghapus
                        // biaya. Jadi id biaya yang diklik ikut dikirim.
                        Actions::make(fn (TicketCost $record): array => [
                            RemoveCostAction::make()->arguments(['cost' => $record->id]),
                        ])->key('actions'),
                    ]),
            ]);
    }
}
