<?php

namespace App\Filament\Resources\Tenants\Pages;

use App\Filament\Resources\Tenants\TenantResource;
use App\Models\Tenant;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditTenant extends EditRecord
{
    protected static string $resource = TenantResource::class;

    protected function getHeaderActions(): array
    {
        return [
            // Penyewa yang punya riwayat kontrak tidak boleh dihapus (database juga menolaknya).
            DeleteAction::make()
                ->hidden(fn (Tenant $record): bool => $record->leases()->exists()),
        ];
    }
}
