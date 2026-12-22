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
                    ->label('Jatuh tempo')
                    ->required(),
                Repeater::make('items')
                    ->label('Rincian tagihan')
                    ->relationship()
                    ->table([
                        TableColumn::make('Jenis'),
                        TableColumn::make('Keterangan'),
                        TableColumn::make('Jumlah'),
                    ])
                    ->schema([
                        Select::make('kind')
                            ->options(InvoiceItemKind::class)
                            ->default(InvoiceItemKind::Electricity)
                            ->required(),
                        TextInput::make('description')
                            ->placeholder('Contoh: Listrik 120 kWh')
                            ->maxLength(200)
                            ->required(),
                        Rupiah::input('amount')
                            ->minValue(1)
                            ->required(),
                    ])
                    ->addActionLabel('Tambah biaya')
                    ->minItems(1)
                    ->reorderable(false),
                Textarea::make('notes')
                    ->label('Catatan'),
            ]);
    }
}
