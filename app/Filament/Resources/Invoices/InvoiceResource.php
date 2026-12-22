<?php

namespace App\Filament\Resources\Invoices;

use App\Enums\InvoiceStatus;
use App\Filament\Resources\Invoices\Pages\EditInvoice;
use App\Filament\Resources\Invoices\Pages\ListInvoices;
use App\Filament\Resources\Invoices\Pages\ViewInvoice;
use App\Filament\Resources\Invoices\Schemas\InvoiceForm;
use App\Filament\Resources\Invoices\Schemas\InvoiceInfolist;
use App\Filament\Resources\Invoices\Tables\InvoicesTable;
use App\Models\Invoice;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;

class InvoiceResource extends Resource
{
    protected static ?string $model = Invoice::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBanknotes;

    protected static ?string $modelLabel = 'tagihan';

    protected static ?string $pluralModelLabel = 'tagihan';

    protected static ?int $navigationSort = 4;

    public static function getRecordTitle(?Model $record): string
    {
        /** @var Invoice|null $record */
        return $record ? "Tagihan kamar {$record->lease->room->number}, {$record->period()->label()}" : static::getModelLabel();
    }

    /** Jumlah tagihan lewat jatuh tempo ditampilkan sebagai badge di menu. */
    public static function getNavigationBadge(): ?string
    {
        $count = Invoice::query()->outstanding()->whereDate('due_date', '<', today())->count();

        return $count > 0 ? (string) $count : null;
    }

    public static function getNavigationBadgeColor(): string
    {
        return 'danger';
    }

    /** Tagihan dibuat dari kontrak sewa (tombol atau scheduler), bukan diisi manual. */
    public static function canCreate(): bool
    {
        return false;
    }

    /**
     * Rincian hanya boleh diubah sebelum ada pembayaran, supaya jumlah yang
     * sudah dibayar penyewa selalu cocok dengan isi tagihannya.
     */
    public static function canEdit(Model $record): bool
    {
        /** @var Invoice $record */
        return $record->status === InvoiceStatus::Unpaid && parent::canEdit($record);
    }

    /** Tagihan tidak pernah dihapus; gunakan "Batalkan tagihan". */
    public static function canDelete(Model $record): bool
    {
        return false;
    }

    public static function form(Schema $schema): Schema
    {
        return InvoiceForm::configure($schema);
    }

    public static function infolist(Schema $schema): Schema
    {
        return InvoiceInfolist::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return InvoicesTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListInvoices::route('/'),
            'view' => ViewInvoice::route('/{record}'),
            'edit' => EditInvoice::route('/{record}/edit'),
        ];
    }
}
