<?php

namespace App\Filament\Resources\Invoices\Tables;

use App\Enums\InvoiceStatus;
use App\Filament\Resources\Invoices\Actions\DownloadInvoiceAction;
use App\Filament\Resources\Invoices\Actions\SendInvoiceAction;
use App\Filament\Support\Rupiah;
use App\Models\Invoice;
use App\Support\Money;
use Filament\Actions\ViewAction;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

/**
 * Dipakai di daftar tagihan dan di tab tagihan pada halaman kontrak sewa.
 */
class InvoicesTable
{
    public static function configure(Table $table): Table
    {
        // Di halaman kontrak, kolom kamar dan penyewa tidak perlu ditampilkan lagi.
        $isInsideLease = fn ($livewire): bool => $livewire instanceof RelationManager;

        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query
                ->with(['lease.room', 'lease.tenant'])
                ->withAmounts())
            ->defaultSort('due_date')
            ->columns([
                TextColumn::make('lease.room.number')
                    ->label('Room')
                    ->searchable()
                    ->hidden($isInsideLease),
                TextColumn::make('lease.tenant.full_name')
                    ->label('Tenant')
                    ->searchable()
                    ->wrap()
                    ->hidden($isInsideLease),
                TextColumn::make('period')
                    ->label('Period')
                    ->state(fn (Invoice $record): string => $record->period()->label()),
                TextColumn::make('due_date')
                    ->label('Due date')
                    ->date()
                    ->sortable()
                    ->color(fn (Invoice $record): ?string => $record->isOverdue() ? 'danger' : null),
                Rupiah::column('total_amount')
                    ->label('Total')
                    ->description(fn (Invoice $record): ?string => $record->status === InvoiceStatus::PartiallyPaid
                        ? 'Paid '.Money::rupiah((int) $record->paid_amount)
                        : null),
                TextColumn::make('status')
                    ->label('Status')
                    ->badge(),
            ])
            ->recordActions([
                SendInvoiceAction::make()->label('WhatsApp'),
                DownloadInvoiceAction::make()->label('PDF'),
                ViewAction::make(),
            ]);
    }
}
