<?php

namespace App\Filament\Resources\Tenants\Tables;

use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class TenantsTable
{
    public static function configure(Table $table): Table
    {
        // Nomor KTP sengaja tidak ditampilkan di tabel (data sensitif).
        return $table
            ->defaultSort('full_name')
            ->columns([
                TextColumn::make('full_name')
                    ->label('Full name')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('phone')
                    ->label('Phone number')
                    ->searchable()
                    ->copyable(),
                TextColumn::make('emergency_contact_name')
                    ->label('Emergency contact')
                    ->toggleable(),
                TextColumn::make('created_at')
                    ->label('Registered')
                    ->date()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->recordActions([
                EditAction::make(),
            ]);
    }
}
