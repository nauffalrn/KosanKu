<?php

namespace App\Filament\Resources\Invoices\Schemas;

use App\Enums\InvoiceItemKind;
use App\Filament\Support\Rupiah;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Repeater\TableColumn;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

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
                    ->relationship()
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
                Textarea::make('notes')
                    ->label('Notes'),
            ]);
    }
}
