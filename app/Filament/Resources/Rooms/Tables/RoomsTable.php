<?php

namespace App\Filament\Resources\Rooms\Tables;

use App\Enums\RoomStatus;
use App\Filament\Support\Rupiah;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class RoomsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->with('activeLease.tenant'))
            ->defaultSort('number')
            ->columns([
                TextColumn::make('number')
                    ->label('Nomor kamar')
                    ->searchable()
                    ->sortable(),
                Rupiah::column('monthly_price')
                    ->label('Harga per bulan')
                    ->sortable(),
                TextColumn::make('status')
                    ->label('Status')
                    ->badge(),
                TextColumn::make('activeLease.tenant.full_name')
                    ->label('Penyewa saat ini')
                    ->placeholder('-'),
                TextColumn::make('updated_at')
                    ->label('Diperbarui')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->label('Status')
                    ->options(RoomStatus::class),
            ])
            ->recordActions([
                EditAction::make(),
            ]);
    }
}
