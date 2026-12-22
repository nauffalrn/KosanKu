<?php

namespace App\Filament\Resources\Leases\Pages;

use App\Actions\Invoices\GenerateNextInvoice;
use App\Actions\Leases\DeleteLease;
use App\Exceptions\InvoiceException;
use App\Exceptions\LeaseException;
use App\Filament\Resources\Invoices\InvoiceResource;
use App\Filament\Resources\Leases\Actions\EndLeaseAction;
use App\Filament\Resources\Leases\LeaseResource;
use App\Models\Lease;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ViewRecord;
use Filament\Support\Icons\Heroicon;

class ViewLease extends ViewRecord
{
    protected static string $resource = LeaseResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('generateNextInvoice')
                ->label('Buat tagihan berikutnya')
                ->icon(Heroicon::OutlinedDocumentPlus)
                ->visible(fn (Lease $record): bool => $record->isActive() && $record->nextBillingPeriod() !== null)
                ->requiresConfirmation()
                ->modalDescription(fn (Lease $record): string => 'Periode: '.$record->nextBillingPeriod()?->label().'. Tagihan juga dibuat otomatis setiap hari, 7 hari sebelum periode dimulai.')
                ->action(function (Lease $record, GenerateNextInvoice $generateNextInvoice, Action $action): void {
                    try {
                        $invoice = $generateNextInvoice->handle($record);
                    } catch (InvoiceException $exception) {
                        Notification::make()->danger()->title($exception->getMessage())->send();
                        $action->halt();
                    }

                    Notification::make()->success()->title('Tagihan dibuat')->send();
                    $this->redirect(InvoiceResource::getUrl('view', ['record' => $invoice]));
                }),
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
