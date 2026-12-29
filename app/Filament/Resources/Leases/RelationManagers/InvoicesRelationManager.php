<?php

namespace App\Filament\Resources\Leases\RelationManagers;

use App\Filament\Resources\Invoices\InvoiceResource;
use Filament\Resources\RelationManagers\RelationManager;

/**
 * Daftar tagihan di halaman detail kontrak. Tabelnya memakai ulang
 * definisi dari InvoiceResource (DRY).
 */
class InvoicesRelationManager extends RelationManager
{
    protected static string $relationship = 'invoices';

    protected static ?string $relatedResource = InvoiceResource::class;

    protected static ?string $title = 'Invoices';
}
