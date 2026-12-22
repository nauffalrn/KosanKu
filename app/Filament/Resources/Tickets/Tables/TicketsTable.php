<?php

namespace App\Filament\Resources\Tickets\Tables;

use App\Enums\TicketPriority;
use Filament\Actions\ViewAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class TicketsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->with(['room', 'tenant']))
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('title')
                    ->label('Judul')
                    ->searchable()
                    ->wrap(),
                TextColumn::make('room.number')
                    ->label('Kamar')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('tenant.full_name')
                    ->label('Pelapor')
                    ->placeholder('-')
                    ->toggleable(),
                TextColumn::make('priority')
                    ->label('Prioritas')
                    ->badge(),
                TextColumn::make('status')
                    ->label('Status')
                    ->badge(),
                TextColumn::make('created_at')
                    ->label('Dilaporkan')
                    ->since()
                    ->dateTimeTooltip()
                    ->sortable(),
            ])
            ->filters([
                SelectFilter::make('priority')
                    ->label('Prioritas')
                    ->options(TicketPriority::class),
            ])
            ->recordActions([
                ViewAction::make(),
            ]);
    }
}
