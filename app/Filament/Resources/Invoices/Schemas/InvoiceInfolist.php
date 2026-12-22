<?php

namespace App\Filament\Resources\Invoices\Schemas;

use App\Filament\Support\Rupiah;
use App\Models\Invoice;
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
                Section::make('Tagihan')
                    ->columns(3)
                    ->schema([
                        TextEntry::make('lease.room.number')->label('Kamar'),
                        TextEntry::make('lease.tenant.full_name')->label('Penyewa'),
                        TextEntry::make('status')->label('Status')->badge(),
                        TextEntry::make('period')
                            ->label('Periode')
                            ->state(fn (Invoice $record): string => $record->period()->label()),
                        TextEntry::make('due_date')
                            ->label('Jatuh tempo')
                            ->date()
                            ->color(fn (Invoice $record): ?string => $record->isOverdue() ? 'danger' : null),
                        TextEntry::make('notes')->label('Catatan')->placeholder('-'),
                    ]),
                Section::make('Ringkasan')
                    ->columns(3)
                    ->schema([
                        Rupiah::entry('total')
                            ->label('Total')
                            ->state(fn (Invoice $record): int => $record->totalAmount()),
                        Rupiah::entry('paid')
                            ->label('Sudah dibayar')
                            ->state(fn (Invoice $record): int => $record->paidAmount()),
                        Rupiah::entry('outstanding')
                            ->label('Sisa')
                            ->weight('bold')
                            ->state(fn (Invoice $record): int => $record->outstandingAmount()),
                    ]),
                Section::make('Rincian')
                    ->schema([
                        RepeatableEntry::make('items')
                            ->hiddenLabel()
                            ->table([
                                TableColumn::make('Jenis'),
                                TableColumn::make('Keterangan'),
                                TableColumn::make('Jumlah'),
                            ])
                            ->schema([
                                TextEntry::make('kind'),
                                TextEntry::make('description'),
                                Rupiah::entry('amount'),
                            ]),
                    ]),
                Section::make('Pembayaran')
                    ->schema([
                        RepeatableEntry::make('payments')
                            ->hiddenLabel()
                            ->placeholder('Belum ada pembayaran.')
                            ->table([
                                TableColumn::make('Tanggal'),
                                TableColumn::make('Metode'),
                                TableColumn::make('Jumlah'),
                                TableColumn::make('Catatan'),
                            ])
                            ->schema([
                                TextEntry::make('paid_at')->dateTime(),
                                TextEntry::make('method'),
                                Rupiah::entry('amount'),
                                TextEntry::make('notes')->placeholder('-'),
                            ]),
                    ]),
            ]);
    }
}
