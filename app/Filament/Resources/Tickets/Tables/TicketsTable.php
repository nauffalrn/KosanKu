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
                    ->label('Title')
                    ->searchable()
                    ->wrap(),
                TextColumn::make('room.number')
                    ->label('Room')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('tenant.full_name')
                    ->label('Reported by')
                    ->placeholder('-')
                    ->toggleable(),
                TextColumn::make('priority')
                    ->label('Priority')
                    ->badge(),
                TextColumn::make('status')
                    ->label('Status')
                    ->badge(),
                TextColumn::make('created_at')
                    ->label('Reported')
                    ->since()
                    ->dateTimeTooltip()
                    ->sortable(),
            ])
            ->filters([
                SelectFilter::make('priority')
                    ->label('Priority')
                    ->options(TicketPriority::class),
            ])
            ->recordActions([
                ViewAction::make(),
            ]);
    }
}
