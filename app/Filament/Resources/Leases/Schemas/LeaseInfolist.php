<?php

namespace App\Filament\Resources\Leases\Schemas;

use App\Filament\Support\Rupiah;
use App\Models\Lease;
use Filament\Infolists\Components\IconEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class LeaseInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->columns(1)
            ->components([
                Section::make('Lease')
                    ->columns(3)
                    ->schema([
                        TextEntry::make('room.number')->label('Room'),
                        TextEntry::make('tenant.full_name')->label('Tenant'),
                        TextEntry::make('status')->label('Status')->badge(),
                        TextEntry::make('start_date')->label('Start date')->date(),
                        TextEntry::make('end_date')->label('Planned end')->date()->placeholder('Open-ended'),
                        TextEntry::make('ended_at')->label('Ended at')->dateTime()->placeholder('-'),
                    ]),
                Section::make('Invoice')
                    ->columns(3)
                    ->schema([
                        TextEntry::make('billing_cycle')
                            ->label('Cycle')
                            ->state(fn (Lease $record): string => $record->billingCycleLabel()),
                        Rupiah::entry('price_per_period')->label('Price per cycle'),
                        IconEntry::make('electricity_included')->label('Electricity included')->boolean(),
                        IconEntry::make('water_included')->label('Water included')->boolean(),
                    ]),
                Section::make('Deposit')
                    ->columns(3)
                    ->schema([
                        Rupiah::entry('deposit_amount')->label('Deposit'),
                        Rupiah::entry('deposit_refunded_amount')
                            ->label('Refunded')
                            ->placeholder('Not processed yet'),
                    ]),
            ]);
    }
}
