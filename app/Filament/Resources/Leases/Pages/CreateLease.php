<?php

namespace App\Filament\Resources\Leases\Pages;

use App\Actions\Leases\CreateLease as CreateLeaseAction;
use App\Exceptions\LeaseException;
use App\Filament\Resources\Leases\LeaseResource;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;

class CreateLease extends CreateRecord
{
    protected static string $resource = LeaseResource::class;

    /**
     * Simpan lewat action supaya aturan bisnis (kamar harus kosong, status kamar
     * berubah jadi terisi) berlaku sama di mana pun kontrak dibuat.
     */
    protected function handleRecordCreation(array $data): Model
    {
        try {
            return app(CreateLeaseAction::class)->handle($data);
        } catch (LeaseException $exception) {
            Notification::make()->danger()->title($exception->getMessage())->send();
            $this->halt();
        }
    }

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('view', ['record' => $this->getRecord()]);
    }
}
