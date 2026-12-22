<?php

namespace App\Filament\Resources\Leases\Tables;

use App\Enums\LeaseStatus;
use App\Filament\Resources\Leases\Actions\EndLeaseAction;
use App\Filament\Support\Rupiah;
use App\Models\Lease;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class LeasesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            // Eager load supaya tidak terjadi N+1 query saat menampilkan kamar dan penyewa.
            ->modifyQueryUsing(fn (Builder $query) => $query->with(['room', 'tenant']))
            ->defaultSort('start_date', 'desc')
            ->columns([
                TextColumn::make('room.number')
                    ->label('Kamar')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('tenant.full_name')
                    ->label('Penyewa')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('start_date')
                    ->label('Mulai')
                    ->date()
                    ->sortable(),
                TextColumn::make('billing_cycle')
                    ->label('Siklus')
                    ->state(fn (Lease $record): string => $record->billingCycleLabel()),
                Rupiah::column('price_per_period')
                    ->label('Harga per siklus')
                    ->sortable(),
                TextColumn::make('status')
                    ->label('Status')
                    ->badge(),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->label('Status')
                    ->options(LeaseStatus::class)
                    ->default(LeaseStatus::Active->value),
            ])
            ->recordActions([
                ViewAction::make(),
                EditAction::make(),
                EndLeaseAction::make(),
            ]);
    }
}
