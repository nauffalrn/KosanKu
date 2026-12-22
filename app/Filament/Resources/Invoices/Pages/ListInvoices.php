<?php

namespace App\Filament\Resources\Invoices\Pages;

use App\Filament\Resources\Invoices\InvoiceResource;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Illuminate\Database\Eloquent\Builder;

class ListInvoices extends ListRecords
{
    protected static string $resource = InvoiceResource::class;

    public function getTabs(): array
    {
        return [
            'outstanding' => Tab::make('Belum lunas')
                ->modifyQueryUsing(fn (Builder $query) => $query->outstanding()),
            'overdue' => Tab::make('Lewat jatuh tempo')
                ->modifyQueryUsing(fn (Builder $query) => $query->outstanding()->whereDate('due_date', '<', today())),
            'all' => Tab::make('Semua'),
        ];
    }
}
