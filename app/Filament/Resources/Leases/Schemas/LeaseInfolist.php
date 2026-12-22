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
                Section::make('Kontrak')
                    ->columns(3)
                    ->schema([
                        TextEntry::make('room.number')->label('Kamar'),
                        TextEntry::make('tenant.full_name')->label('Penyewa'),
                        TextEntry::make('status')->label('Status')->badge(),
                        TextEntry::make('start_date')->label('Tanggal mulai')->date(),
                        TextEntry::make('end_date')->label('Rencana selesai')->date()->placeholder('Berjalan terus'),
                        TextEntry::make('ended_at')->label('Diakhiri pada')->dateTime()->placeholder('-'),
                    ]),
                Section::make('Tagihan')
                    ->columns(3)
                    ->schema([
                        TextEntry::make('billing_cycle')
                            ->label('Siklus')
                            ->state(fn (Lease $record): string => $record->billingCycleLabel()),
                        Rupiah::entry('price_per_period')->label('Harga per siklus'),
                        IconEntry::make('electricity_included')->label('Listrik termasuk')->boolean(),
                        IconEntry::make('water_included')->label('Air termasuk')->boolean(),
                    ]),
                Section::make('Deposit')
                    ->columns(3)
                    ->schema([
                        Rupiah::entry('deposit_amount')->label('Deposit'),
                        Rupiah::entry('deposit_refunded_amount')
                            ->label('Dikembalikan')
                            ->placeholder('Belum diproses'),
                    ]),
            ]);
    }
}
