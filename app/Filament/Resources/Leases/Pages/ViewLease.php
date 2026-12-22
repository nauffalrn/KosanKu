<?php

namespace App\Filament\Resources\Leases\Pages;

use App\Actions\Leases\DeleteLease;
use App\Exceptions\LeaseException;
use App\Filament\Resources\Leases\Actions\EndLeaseAction;
use App\Filament\Resources\Leases\LeaseResource;
use App\Models\Lease;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ViewRecord;

class ViewLease extends ViewRecord
{
    protected static string $resource = LeaseResource::class;

    protected function getHeaderActions(): array
    {
        return [
            EditAction::make(),
            EndLeaseAction::make(),
            DeleteAction::make()
                ->modalDescription('Hapus hanya jika kontrak ini salah input. Untuk penyewa yang pindah, gunakan "Akhiri kontrak".')
                ->using(function (Lease $record, DeleteLease $deleteLease): bool {
                    try {
                        $deleteLease->handle($record);
                    } catch (LeaseException $exception) {
                        Notification::make()->danger()->title($exception->getMessage())->send();

                        return false;
                    }

                    return true;
                }),
        ];
    }
}
