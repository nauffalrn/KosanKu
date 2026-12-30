<?php

namespace App\Filament\Resources\Invoices\Schemas;

use App\Enums\InvoiceItemKind;
use App\Filament\Support\Rupiah;
use App\Models\Invoice;
use App\Models\InvoiceItem;
use App\Support\Money;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Repeater\TableColumn;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Schema;
use Illuminate\Database\Eloquent\Builder;

class InvoiceForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->columns(1)
            ->components([
                DatePicker::make('due_date')
                    ->label('Due date')
                    ->required(),
                Repeater::make('items')
                    ->label('Invoice items')
                    // Biaya dari keluhan tidak ikut: jika barisnya dihapus di sini, biayanya tetap
                    // tercatat sudah ditagih dan tidak pernah masuk tagihan berikutnya.
                    ->relationship(modifyQueryUsing: fn (Builder $query) => $query->whereNull('ticket_cost_id'))
                    ->table([
                        TableColumn::make('Type'),
                        TableColumn::make('Description'),
                        TableColumn::make('Amount'),
                    ])
                    ->schema([
                        Select::make('kind')
                            ->options(InvoiceItemKind::class)
                            ->default(InvoiceItemKind::Other)
                            ->required(),
                        TextInput::make('description')
                            ->placeholder('Example: Key replacement')
                            ->maxLength(200)
                            ->required(),
                        Rupiah::input('amount')
                            ->minValue(1)
                            ->required(),
                    ])
                    ->addActionLabel('Add fee')
                    ->minItems(1)
                    ->reorderable(false),
                TextEntry::make('repair_costs')
                    ->label('Repair costs from complaints')
                    ->state(fn (Invoice $record): array => self::repairCosts($record))
                    ->listWithLineBreaks()
                    ->helperText('Also on this invoice. To remove one, open its complaint.')
                    ->visible(fn (Invoice $record): bool => self::repairCosts($record) !== []),
                Textarea::make('notes')
                    ->label('Notes'),
            ]);
    }

    /** @return list<string> */
    private static function repairCosts(Invoice $invoice): array
    {
        return $invoice->items()
            ->whereNotNull('ticket_cost_id')
            ->get()
            ->map(fn (InvoiceItem $item): string => "{$item->description}, ".Money::rupiah($item->amount))
            ->all();
    }
}
