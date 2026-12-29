<?php

namespace App\Filament\Resources\Invoices\Schemas;

use App\Filament\Support\Rupiah;
use App\Models\Invoice;
use App\Models\Payment;
use App\Support\PrivateFile;
use Filament\Infolists\Components\ImageEntry;
use Filament\Infolists\Components\RepeatableEntry;
use Filament\Infolists\Components\RepeatableEntry\TableColumn;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class InvoiceInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->columns(1)
            ->components([
                Section::make('Invoice')
                    ->columns(3)
                    ->schema([
                        TextEntry::make('lease.room.number')->label('Room'),
                        TextEntry::make('lease.tenant.full_name')->label('Tenant'),
                        TextEntry::make('status')->label('Status')->badge(),
                        TextEntry::make('period')
                            ->label('Period')
                            ->state(fn (Invoice $record): string => $record->period()->label()),
                        TextEntry::make('due_date')
                            ->label('Due date')
                            ->date()
                            ->color(fn (Invoice $record): ?string => $record->isOverdue() ? 'danger' : null),
                        TextEntry::make('notes')->label('Notes')->placeholder('-'),
                    ]),
                Section::make('Summary')
                    ->columns(3)
                    ->schema([
                        Rupiah::entry('total')
                            ->label('Total')
                            ->state(fn (Invoice $record): int => $record->totalAmount()),
                        Rupiah::entry('paid')
                            ->label('Paid')
                            ->state(fn (Invoice $record): int => $record->paidAmount()),
                        Rupiah::entry('outstanding')
                            ->label('Outstanding')
                            ->weight('bold')
                            ->state(fn (Invoice $record): int => $record->outstandingAmount()),
                    ]),
                Section::make('Items')
                    ->schema([
                        RepeatableEntry::make('items')
                            ->hiddenLabel()
                            ->table([
                                TableColumn::make('Type'),
                                TableColumn::make('Description'),
                                TableColumn::make('Amount'),
                            ])
                            ->schema([
                                TextEntry::make('kind')->label('Type'),
                                TextEntry::make('description'),
                                Rupiah::entry('amount'),
                            ]),
                    ]),
                Section::make('Payments')
                    ->schema([
                        RepeatableEntry::make('payments')
                            ->hiddenLabel()
                            ->placeholder('No payments yet.')
                            ->table([
                                TableColumn::make('Date'),
                                TableColumn::make('Method'),
                                TableColumn::make('Amount'),
                                TableColumn::make('Transfer proof'),
                                TableColumn::make('Notes'),
                            ])
                            ->schema([
                                TextEntry::make('paid_at')->label('Date')->dateTime(),
                                TextEntry::make('method'),
                                Rupiah::entry('amount'),
                                ImageEntry::make('proof_path')
                                    ->label('Transfer proof')
                                    ->disk(PrivateFile::DISK)
                                    ->visibility('private')
                                    ->imageHeight(48)
                                    ->url(fn (Payment $record): ?string => $record->proof_path ? PrivateFile::temporaryUrl($record->proof_path) : null)
                                    ->openUrlInNewTab()
                                    ->extraImgAttributes(['alt' => 'Transfer proof'])
                                    ->placeholder('-'),
                                TextEntry::make('notes')->placeholder('-'),
                            ]),
                    ]),
            ]);
    }
}
