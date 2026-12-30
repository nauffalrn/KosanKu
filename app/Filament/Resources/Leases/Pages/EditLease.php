<?php

namespace App\Filament\Resources\Leases\Pages;

use App\Actions\Leases\UpdateLease;
use App\Exceptions\LeaseException;
use App\Filament\Resources\Leases\LeaseResource;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Database\Eloquent\Model;

class EditLease extends EditRecord
{
    protected static string $resource = LeaseResource::class;

    /** Simpan lewat action supaya siklus dan deposit yang sudah ditagih tidak bisa berubah. */
    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        try {
            return app(UpdateLease::class)->handle($record, $data);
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
