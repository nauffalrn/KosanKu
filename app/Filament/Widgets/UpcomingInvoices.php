<?php

namespace App\Filament\Widgets;

use App\Filament\Resources\Invoices\InvoiceResource;
use App\Filament\Resources\Invoices\Tables\InvoicesTable;
use App\Models\Invoice;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;

/**
 * Tagihan yang perlu ditagih: sudah lewat jatuh tempo atau jatuh tempo
 * dalam 7 hari ke depan. Kolomnya memakai ulang tabel tagihan (DRY).
 */
class UpcomingInvoices extends TableWidget
{
    private const DAYS_AHEAD = 7;

    protected static ?int $sort = 2;

    protected int|string|array $columnSpan = 'full';

    public function table(Table $table): Table
    {
        return InvoicesTable::configure($table)
            ->query(Invoice::query()
                ->outstanding()
                ->whereDate('due_date', '<=', today()->addDays(self::DAYS_AHEAD)))
            ->heading('Perlu ditagih (sampai '.self::DAYS_AHEAD.' hari ke depan)')
            ->emptyStateHeading('Tidak ada tagihan yang perlu ditagih')
            ->recordActions([])
            ->recordUrl(fn (Invoice $record): string => InvoiceResource::getUrl('view', ['record' => $record]))
            ->paginated([5]);
    }
}
