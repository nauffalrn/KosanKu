<?php

namespace App\Filament\Resources\Rooms\Pages;

use App\Filament\Resources\Rooms\RoomResource;
use App\Models\Room;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditRoom extends EditRecord
{
    protected static string $resource = RoomResource::class;

    protected function getHeaderActions(): array
    {
        return [
            // Kamar yang punya riwayat kontrak tidak boleh dihapus (database juga menolaknya).
            DeleteAction::make()
                ->hidden(fn (Room $record): bool => $record->leases()->exists()),
        ];
    }
}
