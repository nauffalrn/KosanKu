<?php

namespace App\Filament\Resources\Leases;

use App\Filament\Resources\Leases\Pages\CreateLease;
use App\Filament\Resources\Leases\Pages\EditLease;
use App\Filament\Resources\Leases\Pages\ListLeases;
use App\Filament\Resources\Leases\Pages\ViewLease;
use App\Filament\Resources\Leases\RelationManagers\InvoicesRelationManager;
use App\Filament\Resources\Leases\Schemas\LeaseForm;
use App\Filament\Resources\Leases\Schemas\LeaseInfolist;
use App\Filament\Resources\Leases\Tables\LeasesTable;
use App\Models\Lease;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;

class LeaseResource extends Resource
{
    protected static ?string $model = Lease::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedDocumentText;

    protected static ?string $modelLabel = 'kontrak sewa';

    protected static ?string $pluralModelLabel = 'kontrak sewa';

    protected static ?int $navigationSort = 3;

    public static function getRecordTitle(?Model $record): string
    {
        /** @var Lease|null $record */
        return $record ? "Kamar {$record->room->number} – {$record->tenant->full_name}" : static::getModelLabel();
    }

    /**
     * Kontrak yang sudah selesai adalah catatan sejarah, jadi tidak bisa diubah lagi.
     */
    public static function canEdit(Model $record): bool
    {
        /** @var Lease $record */
        return $record->isActive() && parent::canEdit($record);
    }

    /**
     * Hanya kontrak salah input (belum punya tagihan) yang boleh dihapus.
     */
    public static function canDelete(Model $record): bool
    {
        /** @var Lease $record */
        return ! $record->invoices()->exists() && parent::canDelete($record);
    }

    public static function form(Schema $schema): Schema
    {
        return LeaseForm::configure($schema);
    }

    public static function infolist(Schema $schema): Schema
    {
        return LeaseInfolist::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return LeasesTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [
            InvoicesRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListLeases::route('/'),
            'create' => CreateLease::route('/create'),
            'view' => ViewLease::route('/{record}'),
            'edit' => EditLease::route('/{record}/edit'),
        ];
    }
}
